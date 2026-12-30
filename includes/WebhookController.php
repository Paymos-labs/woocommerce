<?php

declare(strict_types=1);

namespace PaymosWooCommerce;

use Paymos\Exception\DuplicateEventException;
use Paymos\Exception\EventInProgressException;
use Paymos\Exception\SignatureMismatchException;
use Paymos\Exception\TimestampSkewException;
use Paymos\Http\RequestDeadline;
use Paymos\Plugin\EnvironmentGuard;
use Paymos\Plugin\InvoiceReverseVerifier;
use Paymos\Plugin\StatusMapper;
use Paymos\Plugin\WordPressOrderLock;
use Paymos\Webhook\MultiEnvironmentWebhookVerifier;
use Paymos\Webhook\WebhookEvent;

defined('ABSPATH') || exit;

final class WebhookController
{
    /** @var callable|null */
    private static $clientFactory;

    public static function register_routes()
    {
        register_rest_route('paymos/v1', '/webhook', array(
            'methods' => 'POST',
            'callback' => array(__CLASS__, 'handle'),
            'permission_callback' => '__return_true',
        ));
    }

    public static function handle(\WP_REST_Request $request)
    {
        if (!function_exists('wc_get_order')) {
            return new \WP_REST_Response(array('error' => 'service_unavailable'), 503);
        }

        $secrets = Config::webhook_secrets();
        if (count($secrets) === 0) {
            Logger::error('Paymos webhook received but webhook secrets are not configured.');
            return new \WP_REST_Response(array('error' => 'not_configured'), 500);
        }

        $rawBody = (string) $request->get_body();
        $signature = $request->get_header('x-webhook-signature');

        $eventStore = new EventStore();

        try {
            $verified = (new MultiEnvironmentWebhookVerifier($secrets, $eventStore))->process($signature, $rawBody);
            $environment = $verified->environment();
            $eventObject = $verified->event();
            $event = $eventObject->toArray();
            Logger::info('Paymos webhook verified.', array(
                'environment' => $environment,
                'event_id' => $eventObject->id(),
                'event_type' => $eventObject->type(),
            ));

            if (!self::isInvoiceEvent($event)) {
                Logger::info('Paymos non-invoice webhook ignored.', array(
                    'environment' => $environment,
                    'event_type' => isset($event['event_type']) && is_scalar($event['event_type']) ? (string) $event['event_type'] : '',
                ));
                $eventStore->commit();
                return new \WP_REST_Response(array('ok' => true, 'ignored' => true), 200);
            }

            self::assertPayloadEnvironment($eventObject, $environment);
            $outcome = self::applyEvent($eventObject, $environment);
            $eventStore->commit();
            if ($outcome === 'environment_mismatch') {
                return new \WP_REST_Response(array('ok' => true, 'environment_mismatch' => true), 200);
            }
        } catch (DuplicateEventException $e) {
            Logger::info('Paymos duplicate webhook ignored.');
            return new \WP_REST_Response(array('ok' => true, 'duplicate' => true), 200);
        } catch (EventInProgressException $e) {
            // Another delivery of this event holds the lock and has not finished.
            // Not a duplicate: a 2xx would mark it delivered even if that delivery
            // then fails. 409 makes the server retry. Release only this delivery's
            // event token if it acquired one before encountering an occupied order mutex.
            $eventStore->release();
            Logger::info('Paymos webhook is still being processed by another delivery.');
            return new \WP_REST_Response(array('error' => 'in_progress'), 409);
        } catch (SignatureMismatchException $e) {
            Logger::error('Paymos webhook signature mismatch.');
            return new \WP_REST_Response(array('error' => 'bad_signature'), 401);
        } catch (TimestampSkewException $e) {
            Logger::error('Paymos webhook timestamp skew.');
            return new \WP_REST_Response(array('error' => 'bad_timestamp'), 401);
        } catch (EventStorageException $e) {
            try { $eventStore->release(); } catch (\Throwable $releaseError) { /* Preserve the storage failure. */ }
            Logger::error('Paymos event storage failed: ' . $e->getMessage());
            return new \WP_REST_Response(array('error' => 'storage_failed'), 500);
        } catch (\Throwable $e) {
            try { $eventStore->release(); } catch (\Throwable $releaseError) { /* Keep the original retryable failure. */ }
            Logger::error('Paymos webhook processing failed: ' . $e->getMessage());
            return new \WP_REST_Response(array('error' => 'processing_failed'), 400);
        }

        return new \WP_REST_Response(array('ok' => true), 200);
    }

    private static function applyEvent(WebhookEvent $eventObject, $environment)
    {
        $event = $eventObject->toArray();
        $externalOrderId = $eventObject->externalOrderId();
        if ($externalOrderId === '') {
            throw new \RuntimeException('Paymos webhook payload is missing data.order.external_id.');
        }

        if (!preg_match('/^wc_([1-9][0-9]*)(?:_|$)/', $externalOrderId, $matches)) {
            throw new \RuntimeException('Paymos external order id has an invalid format.');
        }

        $lock = new WordPressOrderLock('woocommerce', (int) $matches[1]);
        if (!$lock->acquire()) {
            throw new EventInProgressException('Paymos Woo order is busy.');
        }
        // Single callback-wide budget shared across recovery + reverse verification reads (BUG-1348).
        $deadline = RequestDeadline::fromNow(ClientFactory::WEBHOOK_BUDGET_SECONDS);
        try {
            $order = FreshOrder::load((int) $matches[1], $lock);
            if (!$order) {
                throw new \RuntimeException('Woo order for Paymos external order id was not found.');
            }
            // An unbound current intent still needs exact POST recovery below.
            // The durable external ID distinguishes generations, even before their invoice ID is known.
            if ($eventObject->type() === 'invoice.paid_late'
                && self::orderMeta($order, '_paymos_external_order_id') !== $externalOrderId) {
                if ($order->get_payment_method() !== 'paymos') {
                    throw new \RuntimeException('Woo order no longer belongs to Paymos.');
                }
                $binding = CreationIntent::historicalBinding($order, $eventObject->invoiceId());
                if (($binding['environment'] ?? '') !== $environment
                    || ($binding['external_order_id'] ?? '') !== $externalOrderId
                    || !(new InvoiceReverseVerifier(self::client($environment, $deadline)))->verify($eventObject, $binding)->isVerified()) {
                    throw new \RuntimeException('Paymos historical invoice verification failed.');
                }
                $activeMode = Config::mode();
                $orderEnvironment = self::orderMeta($order, '_paymos_environment');
                if (!EnvironmentGuard::isSettlementAllowed((string) ($binding['environment'] ?? ''), $activeMode)
                    || !EnvironmentGuard::isSettlementAllowed($environment, $activeMode)
                    || ($orderEnvironment !== '' && !EnvironmentGuard::isSettlementAllowed($orderEnvironment, $activeMode))) {
                    Logger::info('Paymos historical paid_late webhook blocked due to environment mismatch.', array(
                        'external_order_id' => $externalOrderId,
                        'binding_environment' => (string) ($binding['environment'] ?? ''),
                        'order_environment' => $orderEnvironment,
                        'webhook_environment' => (string) $environment,
                        'active_mode' => $activeMode,
                    ));
                    return 'environment_mismatch';
                }
                $lock->assertOwned();
                (new OrderMapper())->apply($order, $event, false, $lock);
                return 'ok';
            }
            $storedExternalOrderId = method_exists($order, 'get_meta')
                ? (string) $order->get_meta('_paymos_external_order_id', true)
                : '';
            if ($storedExternalOrderId === '' || !hash_equals($storedExternalOrderId, $externalOrderId)) {
                throw new \RuntimeException('Paymos external order id does not match the Woo order.');
            }

            $recovered = self::assertOrderMatchesEvent($order, $event, $environment, $lock, $deadline);
            self::reverseVerifyTerminalEvent($eventObject, $order, $environment, $recovered, $deadline);

            $activeMode = Config::mode();
            $orderEnvironment = self::orderMeta($order, '_paymos_environment');
            $isMismatch = !EnvironmentGuard::isSettlementAllowed($orderEnvironment, $activeMode)
                || !EnvironmentGuard::isSettlementAllowed($environment, $activeMode);

            $mapper = new OrderMapper();
            $lock->assertOwned();
            $mapper->apply($order, $event, false, $lock);

            if ($isMismatch) {
                Logger::info('Paymos webhook blocked due to environment mismatch.', array(
                    'external_order_id' => $externalOrderId,
                    'order_environment' => $orderEnvironment,
                    'webhook_environment' => (string) $environment,
                    'active_mode' => $activeMode,
                    'event_type' => isset($event['event_type']) && is_scalar($event['event_type']) ? (string) $event['event_type'] : '',
                ));
                return 'environment_mismatch';
            }

            Logger::info('Paymos webhook applied to Woo order.', array(
                'external_order_id' => $externalOrderId,
                'environment' => (string) $environment,
                'event_type' => isset($event['event_type']) && is_scalar($event['event_type']) ? (string) $event['event_type'] : '',
            ));
            return 'ok';
        } finally {
            $lock->release();
        }
    }

    /**
     * @param array<string, mixed> $event
     */
    private static function isInvoiceEvent(array $event)
    {
        $eventType = isset($event['event_type']) && is_scalar($event['event_type']) ? strtolower((string) $event['event_type']) : '';
        return strpos($eventType, 'invoice.') === 0;
    }

    private static function assertPayloadEnvironment(WebhookEvent $event, $environment)
    {
        $payload = $event->toArray();
        $rawIsTest = isset($payload['data']) && is_array($payload['data']) && array_key_exists('is_test', $payload['data'])
            ? $payload['data']['is_test']
            : null;

        if (!EnvironmentGuard::matchesIsTest($rawIsTest, $environment)) {
            throw new \RuntimeException('Paymos webhook payload is_test does not strictly match environment.');
        }
    }

    /**
     * @param array<string, mixed> $event
     */
    private static function assertOrderMatchesEvent($order, array $event, $environment, WordPressOrderLock $lock, $deadline = null)
    {
        $orderEnvironment = method_exists($order, 'get_meta') ? (string) $order->get_meta('_paymos_environment', true) : '';
        if ($orderEnvironment === '' || $orderEnvironment !== (string) $environment) {
            throw new \RuntimeException('Paymos webhook environment does not match Woo order environment.');
        }

        $orderProjectId = method_exists($order, 'get_meta') ? (string) $order->get_meta('_paymos_project_id', true) : '';
        $eventProjectId = '';
        if (isset($event['data']['project_id']) && is_scalar($event['data']['project_id'])) {
            $eventProjectId = (string) $event['data']['project_id'];
        }

        if ($orderProjectId === '' || $eventProjectId === '' || $orderProjectId !== $eventProjectId) {
            throw new \RuntimeException('Paymos webhook project does not match Woo order project.');
        }
        $recovered = false;
        if ((string) $order->get_meta('_paymos_creation_intent', true) === 'pending'
            && EnvironmentGuard::isSettlementAllowed($orderEnvironment, Config::mode())) {
            // Independent exact POST learns the ID; the callback ID is never adopted.
            CreationIntent::recover($order, $lock, self::client($environment, $deadline));
            $recovered = true;
        }
        $invoiceId = isset($event['data']['invoice_id']) && is_scalar($event['data']['invoice_id']) ? (string) $event['data']['invoice_id'] : '';
        if ($invoiceId === '' || self::orderMeta($order, '_paymos_invoice_id') !== $invoiceId) {
            throw new \RuntimeException('Paymos invoice does not match Woo order.');
        }
        return $recovered;
    }

    private static function reverseVerifyTerminalEvent(WebhookEvent $event, $order, $environment, $force = false, $deadline = null)
    {
        if (!$force && !self::requiresReverseVerify($event)) {
            return;
        }

        $result = (new InvoiceReverseVerifier(self::client($environment, $deadline)))->verify($event, array(
            'environment' => $environment,
            'project_id' => self::orderMeta($order, '_paymos_project_id'),
            'external_order_id' => $event->externalOrderId(),
            'amount' => self::orderMeta($order, '_paymos_invoice_amount'),
            'currency' => self::orderMeta($order, '_paymos_invoice_currency'),
        ));

        if (!$result->isVerified()) {
            throw new \RuntimeException('Paymos reverse invoice verification failed.');
        }
    }

    private static function requiresReverseVerify(WebhookEvent $event)
    {
        $action = StatusMapper::invoiceAction($event->type(), $event->status());
        return in_array($action, array(
            StatusMapper::ACTION_PAYMENT_COMPLETE,
            StatusMapper::ACTION_FAIL_ORDER,
            StatusMapper::ACTION_CANCEL_ORDER,
            StatusMapper::ACTION_NOTE_PAID_LATE,
        ), true);
    }

    private static function client($environment, $deadline = null)
    {
        if (self::$clientFactory !== null) {
            return call_user_func(self::$clientFactory, $environment, $deadline);
        }

        $config = Config::environment_config($environment);
        foreach (array('api_key', 'api_secret', 'base_url') as $required) {
            if (!isset($config[$required]) || !is_scalar($config[$required]) || trim((string) $config[$required]) === '') {
                throw new \RuntimeException('Paymos credentials are incomplete.');
            }
        }

        return ClientFactory::createForWebhook($config, $deadline);
    }

    private static function orderMeta($order, $key)
    {
        if (!method_exists($order, 'get_meta')) {
            return '';
        }

        return (string) $order->get_meta($key, true);
    }

}
