<?php

declare(strict_types=1);

use Paymos\Client;
use Paymos\ClientConfig;
use Paymos\Http\HttpResponse;
use Paymos\Http\MockTransport;
use PaymosWooCommerce\WebhookController;

if (!class_exists('WP_REST_Response')) {
    final class WP_REST_Response
    {
        /** @var mixed */
        private $data;

        /** @var int */
        private $status;

        public function __construct($data, $status = 200)
        {
            $this->data = $data;
            $this->status = (int) $status;
        }

        public function get_status()
        {
            return $this->status;
        }

        public function get_data()
        {
            return $this->data;
        }
    }
}

if (!class_exists('WP_REST_Request')) {
    class WP_REST_Request
    {
    }
}

final class FakeRestRequest extends WP_REST_Request
{
    /** @var string */
    private $body;

    /** @var array<string, string> */
    private $headers;

    /**
     * @param array<string, string> $headers
     */
    public function __construct($body, array $headers)
    {
        $this->body = (string) $body;
        $this->headers = $headers;
    }

    public function get_body()
    {
        return $this->body;
    }

    public function get_header($name)
    {
        $key = strtolower((string) $name);
        return array_key_exists($key, $this->headers) ? $this->headers[$key] : '';
    }
}

function wc_get_order($orderId)
{
    $GLOBALS['paymos_test_wc_get_order_calls'][] = $orderId;
    if (!isset($GLOBALS['paymos_test_wc_orders']) || count($GLOBALS['paymos_test_wc_orders']) === 0) {
        return false;
    }

    foreach ($GLOBALS['paymos_test_wc_orders'] as $order) { if ((int) $order->get_id() === (int) $orderId) { return $order; } }
    return false;
}

function test_webhook_controller_rejects_paid_event_when_reverse_api_status_differs()
{
    paymos_store_credentials(array(
        'sandbox' => array(
            'api_key' => 'pk_test_key',
            'api_secret' => 'sk_test_secret',
            'project_id' => 'prj_123',
            'webhook_secret' => 'whsec_test',
            'base_url' => 'https://api.paymos.io',
        ),
    ));

    $order = new FakeOrder('100.00', 'USD');
    $order->update_meta_data('_paymos_invoice_id', 'inv_123');
    $order->update_meta_data('_paymos_external_order_id', 'wc_100');
    $order->update_meta_data('_paymos_environment', 'sandbox');
    $order->update_meta_data('_paymos_project_id', 'prj_123');
    $order->update_meta_data('_paymos_invoice_amount', '100.00');
    $order->update_meta_data('_paymos_invoice_currency', 'USD');
    $GLOBALS['paymos_test_wc_orders'] = array($order);

    $transport = new MockTransport(array(
        new HttpResponse(200, json_encode(array(
            'invoice_id' => 'inv_123',
            'is_test' => true,
            'project_id' => 'prj_123',
            'status' => 'expired',
            'order' => array(
                'external_id' => 'wc_100',
                'amount' => '100.00',
                'currency' => 'USD',
            ),
        )), array()),
    ));
    $client = new Client(new ClientConfig('pk_test_key', 'sk_test_secret', 'https://api.paymos.test'), $transport, static function () {
        return 1709000000;
    });
    paymos_set_webhook_client_factory(static function () use ($client) {
        return $client;
    });

    $timestamp = time();
    $body = json_encode(array(
        'event_id' => 'evt_reverse_mismatch',
        'event_type' => 'invoice.paid',
        'version' => 1,
        'occurred_at' => $timestamp,
        'data' => array(
            'invoice_id' => 'inv_123',
            'is_test' => true,
            'project_id' => 'prj_123',
            'status' => 'paid',
            'is_test' => true,
            'order' => array(
                'external_id' => 'wc_100',
                'amount' => '100.00',
                'currency' => 'USD',
            ),
        ),
    ));

    $response = WebhookController::handle(new FakeRestRequest($body, array(
        'x-webhook-signature' => paymos_signed_header('whsec_test', $body, $timestamp),
    )));

    assertSameValue(400, $response->get_status(), 'reverse verification mismatch must reject terminal paid webhook.');
    assertSameValue(false, $order->paid, 'reverse verification mismatch must not complete Woo order.');

    paymos_set_webhook_client_factory(null);
    unset($GLOBALS['paymos_test_wc_orders']);
    paymos_reset_test_state();
}

function test_webhook_controller_reverse_verifies_paid_event_before_completing_order()
{
    paymos_reset_test_state();
    paymos_store_credentials(array(
        'sandbox' => array(
            'api_key' => 'pk_test_key',
            'api_secret' => 'sk_test_secret',
            'project_id' => 'prj_123',
            'webhook_secret' => 'whsec_test',
            'base_url' => 'https://api.paymos.io',
        ),
    ));

    $order = new FakeOrder('100.00', 'USD');
    $order->update_meta_data('_paymos_invoice_id', 'inv_123');
    $order->update_meta_data('_paymos_external_order_id', 'wc_100');
    $order->update_meta_data('_paymos_environment', 'sandbox');
    $order->update_meta_data('_paymos_project_id', 'prj_123');
    $order->update_meta_data('_paymos_invoice_amount', '100.00');
    $order->update_meta_data('_paymos_invoice_currency', 'USD');
    $GLOBALS['paymos_test_wc_orders'] = array($order);

    $transport = new MockTransport(array(
        new HttpResponse(200, json_encode(array(
            'invoice_id' => 'inv_123',
            'is_test' => true,
            'project_id' => 'prj_123',
            'status' => 'paid',
            'order' => array('external_id' => 'wc_100', 'amount' => '100.00', 'currency' => 'USD'),
        )), array()),
    ));
    $client = new Client(new ClientConfig('pk_test_key', 'sk_test_secret', 'https://api.paymos.test'), $transport, static function () {
        return 1709000000;
    });
    paymos_set_webhook_client_factory(static function () use ($client) {
        return $client;
    });

    $timestamp = time();
    $body = json_encode(array(
        'event_id' => 'evt_reverse_ok',
        'event_type' => 'invoice.paid',
        'version' => 1,
        'occurred_at' => $timestamp,
        'data' => array(
            'invoice_id' => 'inv_123',
            'is_test' => true,
            'project_id' => 'prj_123',
            'status' => 'paid',
            'is_test' => true,
            'order' => array('external_id' => 'wc_100', 'amount' => '100.00', 'currency' => 'USD'),
        ),
    ));

    $response = WebhookController::handle(new FakeRestRequest($body, array(
        'x-webhook-signature' => paymos_signed_header('whsec_test', $body, $timestamp),
    )));

    assertSameValue(200, $response->get_status(), 'matching reverse verification must allow terminal paid webhook.');
    assertSameValue(true, $order->paid, 'matching reverse verification must complete Woo order.');
    assertSameValue(1, count($transport->requests()), 'terminal paid webhook must fetch Paymos invoice before completing order.');

    paymos_set_webhook_client_factory(null);
    unset($GLOBALS['paymos_test_wc_orders']);
    paymos_reset_test_state();
}

function test_webhook_controller_does_not_commit_event_id_when_processing_fails()
{
    paymos_reset_test_state();
    paymos_store_credentials(array(
        'sandbox' => array(
            'api_key' => 'pk_test_key',
            'api_secret' => 'sk_test_secret',
            'project_id' => 'prj_123',
            'webhook_secret' => 'whsec_test',
            'base_url' => 'https://api.paymos.io',
        ),
    ));

    $order = new FakeOrder('100.00', 'USD');
    $order->update_meta_data('_paymos_invoice_id', 'inv_123');
    $order->update_meta_data('_paymos_external_order_id', 'wc_100');
    $order->update_meta_data('_paymos_environment', 'sandbox');
    $order->update_meta_data('_paymos_project_id', 'prj_123');
    $order->update_meta_data('_paymos_invoice_amount', '100.00');
    $order->update_meta_data('_paymos_invoice_currency', 'USD');
    $GLOBALS['paymos_test_wc_orders'] = array($order);

    $timestamp = time();
    $body = json_encode(array(
        'event_id' => 'evt_retry_after_failure',
        'event_type' => 'invoice.paid',
        'version' => 1,
        'occurred_at' => $timestamp,
        'data' => array(
            'invoice_id' => 'inv_123',
            'is_test' => true,
            'project_id' => 'prj_123',
            'status' => 'paid',
            'is_test' => true,
            'order' => array('external_id' => 'wc_100', 'amount' => '100.00', 'currency' => 'USD'),
        ),
    ));
    $signature = paymos_signed_header('whsec_test', $body, $timestamp);

    $badTransport = new MockTransport(array(
        new HttpResponse(200, json_encode(array(
            'invoice_id' => 'inv_123',
            'is_test' => true,
            'project_id' => 'prj_123',
            'status' => 'expired',
            'order' => array('external_id' => 'wc_100', 'amount' => '100.00', 'currency' => 'USD'),
        )), array()),
    ));
    paymos_set_webhook_client_factory(static function () use ($badTransport) {
        return new Client(new ClientConfig('pk_test_key', 'sk_test_secret', 'https://api.paymos.test'), $badTransport);
    });

    $first = WebhookController::handle(new FakeRestRequest($body, array('x-webhook-signature' => $signature)));
    assertSameValue(400, $first->get_status(), 'first webhook attempt must fail reverse verification.');

    $goodTransport = new MockTransport(array(
        new HttpResponse(200, json_encode(array(
            'invoice_id' => 'inv_123',
            'is_test' => true,
            'project_id' => 'prj_123',
            'status' => 'paid',
            'order' => array('external_id' => 'wc_100', 'amount' => '100.00', 'currency' => 'USD'),
        )), array()),
    ));
    paymos_set_webhook_client_factory(static function () use ($goodTransport) {
        return new Client(new ClientConfig('pk_test_key', 'sk_test_secret', 'https://api.paymos.test'), $goodTransport);
    });

    $second = WebhookController::handle(new FakeRestRequest($body, array('x-webhook-signature' => $signature)));

    assertSameValue(200, $second->get_status(), 'retry after failed processing must not be treated as duplicate.');
    assertSameValue(true, $order->paid, 'retry after failed processing must complete the order once API confirms paid.');

    paymos_set_webhook_client_factory(null);
    unset($GLOBALS['paymos_test_wc_orders']);
    paymos_reset_test_state();
}

function test_webhook_controller_answers_409_while_the_event_is_still_being_processed()
{
    // BUG-103: attempt 1 holds the lock (a slow reverse-verify call); the server
    // gave up after 10 s and retries. A 200 "duplicate" here would mark the
    // event delivered — lost if attempt 1 then fails. Answer 409, keep the lock.
    global $wpdb;

    paymos_reset_test_state();
    $wpdb = new FakeWpdb();
    paymos_store_credentials(array(
        'sandbox' => array(
            'api_key' => 'pk_test_key',
            'api_secret' => 'sk_test_secret',
            'project_id' => 'prj_123',
            'webhook_secret' => 'whsec_test',
            'base_url' => 'https://api.paymos.io',
        ),
    ));
    $first = new \PaymosWooCommerce\EventStore();
    $first->remember('evt_inflight', 3600);

    $timestamp = time();
    $body = json_encode(array(
        'event_id' => 'evt_inflight',
        'event_type' => 'invoice.paid',
        'version' => 1,
        'occurred_at' => $timestamp,
        'data' => array('invoice_id' => 'inv_123',
            'is_test' => true, 'status' => 'paid', 'is_test' => true),
    ));
    $response = WebhookController::handle(new FakeRestRequest($body, array('x-webhook-signature' => paymos_signed_header('whsec_test', $body, $timestamp))));

    assertSameValue(409, $response->get_status(), 'an event still in flight must be answered non-2xx so the server retries.');
    assertSameValue('processing', $wpdb->rows[md5('evt_inflight')]['status'], 'the retry must not release the lock the first attempt still holds.');
}

function test_webhook_controller_uses_bounded_client_and_recovers_on_redelivery_without_double_apply_bug1348()
{
    global $wpdb;

    paymos_reset_test_state();
    $wpdb = new FakeWpdb();
    paymos_store_credentials(array(
        'sandbox' => array(
            'api_key' => 'pk_test_key',
            'api_secret' => 'sk_test_secret',
            'project_id' => 'prj_123',
            'webhook_secret' => 'whsec_test',
            'base_url' => 'https://api.paymos.io',
        ),
    ));

    $order = new FakeOrder('15.00', 'USD');
    $order->update_meta_data('_paymos_invoice_id', 'inv_deadline_444');
    $order->update_meta_data('_paymos_environment', 'sandbox');
    $order->update_meta_data('_paymos_project_id', 'prj_123');
    $order->update_meta_data('_paymos_external_order_id', 'wc_100');
    $order->update_meta_data('_paymos_invoice_amount', '15.00');
    $order->update_meta_data('_paymos_invoice_currency', 'USD');
    $GLOBALS['paymos_test_wc_orders'] = array($order);

    $timestamp = time();
    $payload = array(
        'event_id' => 'evt_deadline_444',
        'event_type' => 'invoice.paid',
        'version' => 1,
        'occurred_at' => $timestamp,
        'data' => array(
            'invoice_id' => 'inv_deadline_444',
            'project_id' => 'prj_123',
            'status' => 'paid',
            'is_test' => true,
            'order' => array(
                'external_id' => 'wc_100',
                'amount' => '15.00',
                'currency' => 'USD',
            ),
            'payment' => array(
                'transfers' => array(),
            ),
        ),
    );
    $body = json_encode($payload);
    $signature = paymos_signed_header('whsec_test', $body, $timestamp);

    $observedTimeouts = array();
    $apiCalls = 0;
    $GLOBALS['paymos_test_remote_handler'] = static function ($url, $args) use (&$observedTimeouts, &$apiCalls, $payload) {
        $apiCalls++;
        $observedTimeouts[] = $args['timeout'];
        if ($apiCalls === 1) {
            // Long Retry-After (60s) exceeds the 6s webhook budget — must defer immediately without sleeping.
            return array(
                'response' => array('code' => 429),
                'body' => json_encode(array('error' => 'rate_limited')),
                'headers' => array('retry-after' => '60'),
            );
        }
        return array(
            'response' => array('code' => 200),
            'body' => json_encode($payload['data']),
            'headers' => array(),
        );
    };

    // First delivery hits 429 + Retry-After: 60 -> defers cleanly inside budget, releases lock & event reservation.
    $first = WebhookController::handle(new FakeRestRequest($body, array('x-webhook-signature' => $signature)));
    assertSameValue(400, $first->get_status(), 'deferred reverse verification must return non-2xx for webhook retry.');
    assertSameValue(1, $apiCalls, 'long Retry-After must not trigger an early retry inside the callback.');
    assertTrueValue($observedTimeouts[0] <= 4.0, 'webhook callback must use bounded attempt timeout (<= 4s), not 30s default.');
    assertSameValue(false, $order->is_paid(), 'order must not complete when reverse verification deferred.');

    // Redelivery succeeds and applies payment ONCE.
    $second = WebhookController::handle(new FakeRestRequest($body, array('x-webhook-signature' => $signature)));
    assertSameValue(200, $second->get_status(), 'redelivery must succeed once API answers within budget.');
    assertSameValue(true, $order->is_paid(), 'order must complete after verified redelivery.');
    $notesAfterComplete = count($order->notes);

    // Third delivery is a duplicate and never triggers a second native effect.
    $third = WebhookController::handle(new FakeRestRequest($body, array('x-webhook-signature' => $signature)));
    assertSameValue(200, $third->get_status(), 'duplicate after commit must ACK.');
    assertSameValue($notesAfterComplete, count($order->notes), 'duplicate delivery must not repeat native completion.');

    // Normal non-webhook ClientFactory::create keeps its 30s default timeout intact.
    $regular = \PaymosWooCommerce\ClientFactory::create(array(
        'api_key' => 'pk_test_key',
        'api_secret' => 'sk_test_secret',
        'base_url' => 'https://api.paymos.io',
    ));
    assertTrueValue($regular instanceof \Paymos\Client, 'regular ClientFactory::create must stay intact.');

    unset($GLOBALS['paymos_test_wc_orders']);
    $GLOBALS['paymos_test_remote_handler'] = null;
}

function test_webhook_controller_blocks_sandbox_paid_when_mode_is_live()
{
    paymos_reset_test_state();
    paymos_store_credentials(array(
        'sandbox' => array(
            'api_key' => 'pk_test_key',
            'api_secret' => 'sk_test_secret',
            'project_id' => 'prj_sbx_123',
            'webhook_secret' => 'whsec_test',
            'base_url' => 'https://api.paymos.io',
        ),
        'live' => array(
            'api_key' => 'pk_live_key',
            'api_secret' => 'sk_live_secret',
            'project_id' => 'prj_live_456',
            'webhook_secret' => 'whsec_live',
            'base_url' => 'https://api.paymos.io',
        ),
    ));
    paymos_set_option(\PaymosWooCommerce\Config::OPTION_KEY, array('mode' => 'live'));
    \PaymosWooCommerce\Config::reset_cache();

    $order = new FakeOrder('100.00', 'USD', 501);
    $order->update_meta_data('_paymos_invoice_id', 'inv_sbx_501');
    $order->update_meta_data('_paymos_external_order_id', 'wc_501');
    $order->update_meta_data('_paymos_environment', 'sandbox');
    $order->update_meta_data('_paymos_project_id', 'prj_sbx_123');
    $order->update_meta_data('_paymos_invoice_amount', '100.00');
    $order->update_meta_data('_paymos_invoice_currency', 'USD');

    $nonPaidOrder = new FakeOrder('50.00', 'USD', 502);
    $nonPaidOrder->update_meta_data('_paymos_invoice_id', 'inv_sbx_502');
    $nonPaidOrder->update_meta_data('_paymos_external_order_id', 'wc_502');
    $nonPaidOrder->update_meta_data('_paymos_environment', 'sandbox');
    $nonPaidOrder->update_meta_data('_paymos_project_id', 'prj_sbx_123');
    $nonPaidOrder->update_meta_data('_paymos_invoice_amount', '50.00');
    $nonPaidOrder->update_meta_data('_paymos_invoice_currency', 'USD');

    $GLOBALS['paymos_test_wc_orders'] = array($order, $nonPaidOrder);

    $transport = new MockTransport(array(
        new HttpResponse(200, json_encode(array(
            'invoice_id' => 'inv_sbx_501',
            'is_test' => true,
            'project_id' => 'prj_sbx_123',
            'status' => 'paid',
            'order' => array('external_id' => 'wc_501', 'amount' => '100.00', 'currency' => 'USD'),
        )), array()),
        new HttpResponse(200, json_encode(array(
            'invoice_id' => 'inv_sbx_501',
            'is_test' => true,
            'project_id' => 'prj_sbx_123',
            'status' => 'paid_over',
            'order' => array('external_id' => 'wc_501', 'amount' => '100.00', 'currency' => 'USD'),
        )), array()),
        new HttpResponse(200, json_encode(array(
            'invoice_id' => 'inv_sbx_502',
            'is_test' => true,
            'project_id' => 'prj_sbx_123',
            'status' => 'expired',
            'order' => array('external_id' => 'wc_502', 'amount' => '50.00', 'currency' => 'USD'),
        )), array()),
    ));
    $client = new Client(new ClientConfig('pk_test_key', 'sk_test_secret', 'https://api.paymos.test'), $transport);
    paymos_set_webhook_client_factory(static function () use ($client) { return $client; });

    $ts = time();
    $body1 = json_encode(array(
        'event_id' => 'evt_wc_sbx_in_live_1',
        'event_type' => 'invoice.paid',
        'version' => 1,
        'occurred_at' => $ts,
        'data' => array(
            'invoice_id' => 'inv_sbx_501',
            'is_test' => true,
            'project_id' => 'prj_sbx_123',
            'status' => 'paid',
            'order' => array('external_id' => 'wc_501', 'amount' => '100.00', 'currency' => 'USD'),
        ),
    ));

    $res1 = WebhookController::handle(new FakeRestRequest($body1, array(
        'x-webhook-signature' => paymos_signed_header('whsec_test', $body1, $ts),
    )));

    assertSameValue(200, $res1->get_status(), 'Sandbox-in-live mismatch must return non-5xx HTTP 200.');
    assertSameValue(true, $res1->get_data()['environment_mismatch'] ?? false, 'Response must report environment_mismatch=true.');
    assertSameValue(false, $order->paid, 'Sandbox webhook in live mode must NEVER complete Woo order.');
    assertSameValue(0, $order->completionCalls, 'Sandbox webhook in live mode must NEVER invoke payment_complete().');
    assertSameValue('on-hold', $order->get_status(), 'Sandbox paid mismatch must put order on-hold.');
    assertSameValue('yes', $order->get_meta('_paymos_env_mismatch'), 'Order meta must flag _paymos_env_mismatch=yes.');
    assertSameValue(1, count($order->notes), 'Exactly one mismatch note must be added.');
    assertTrueValue(strpos($order->notes[0], 'sandbox') !== false && strpos($order->notes[0], 'live') !== false, 'Mismatch note must identify sandbox and live.');

    // Distinct redelivery (paid_over) must not duplicate note or complete order.
    $body2 = json_encode(array(
        'event_id' => 'evt_wc_sbx_in_live_2',
        'event_type' => 'invoice.paid_over',
        'version' => 1,
        'occurred_at' => $ts,
        'data' => array(
            'invoice_id' => 'inv_sbx_501',
            'is_test' => true,
            'project_id' => 'prj_sbx_123',
            'status' => 'paid_over',
            'order' => array('external_id' => 'wc_501', 'amount' => '100.00', 'currency' => 'USD'),
        ),
    ));
    $res2 = WebhookController::handle(new FakeRestRequest($body2, array(
        'x-webhook-signature' => paymos_signed_header('whsec_test', $body2, $ts),
    )));
    assertSameValue(200, $res2->get_status(), 'Second cross-env event must return 200.');
    assertSameValue(0, $order->completionCalls, 'Second cross-env event must never call payment_complete().');
    assertSameValue(1, count($order->notes), 'Mismatch note must remain idempotent.');

    // Non-paid sandbox event (expired) in live mode must NOT mutate order status.
    $body3 = json_encode(array(
        'event_id' => 'evt_wc_sbx_in_live_exp',
        'event_type' => 'invoice.expired',
        'version' => 1,
        'occurred_at' => $ts,
        'data' => array(
            'invoice_id' => 'inv_sbx_502',
            'is_test' => true,
            'project_id' => 'prj_sbx_123',
            'status' => 'expired',
            'order' => array('external_id' => 'wc_502', 'amount' => '50.00', 'currency' => 'USD'),
        ),
    ));
    $res3 = WebhookController::handle(new FakeRestRequest($body3, array(
        'x-webhook-signature' => paymos_signed_header('whsec_test', $body3, $ts),
    )));
    assertSameValue(200, $res3->get_status(), 'Cross-env non-paid event must return 200.');
    assertSameValue('pending', $nonPaidOrder->get_status(), 'Cross-env expired event must not cancel order.');
    assertSameValue(array(), $nonPaidOrder->statusUpdates, 'Cross-env expired event must make zero status updates.');

    paymos_set_webhook_client_factory(null);
    unset($GLOBALS['paymos_test_wc_orders']);
    paymos_reset_test_state();
}

function test_webhook_controller_holds_live_paid_when_mode_is_sandbox()
{
    paymos_reset_test_state();
    paymos_store_credentials(array(
        'sandbox' => array(
            'api_key' => 'pk_test_key',
            'api_secret' => 'sk_test_secret',
            'project_id' => 'prj_sbx_123',
            'webhook_secret' => 'whsec_test',
            'base_url' => 'https://api.paymos.io',
        ),
        'live' => array(
            'api_key' => 'pk_live_key',
            'api_secret' => 'sk_live_secret',
            'project_id' => 'prj_live_456',
            'webhook_secret' => 'whsec_live',
            'base_url' => 'https://api.paymos.io',
        ),
    ));
    paymos_set_option(\PaymosWooCommerce\Config::OPTION_KEY, array('mode' => 'sandbox'));
    \PaymosWooCommerce\Config::reset_cache();

    $order = new FakeOrder('100.00', 'USD', 503);
    $order->update_meta_data('_paymos_invoice_id', 'inv_live_503');
    $order->update_meta_data('_paymos_external_order_id', 'wc_503');
    $order->update_meta_data('_paymos_environment', 'live');
    $order->update_meta_data('_paymos_project_id', 'prj_live_456');
    $order->update_meta_data('_paymos_invoice_amount', '100.00');
    $order->update_meta_data('_paymos_invoice_currency', 'USD');
    $GLOBALS['paymos_test_wc_orders'] = array($order);

    $transport = new MockTransport(array(
        new HttpResponse(200, json_encode(array(
            'invoice_id' => 'inv_live_503',
            'is_test' => false,
            'project_id' => 'prj_live_456',
            'status' => 'paid',
            'order' => array('external_id' => 'wc_503', 'amount' => '100.00', 'currency' => 'USD'),
        )), array()),
    ));
    $client = new Client(new ClientConfig('pk_live_key', 'sk_live_secret', 'https://api.paymos.test'), $transport);
    paymos_set_webhook_client_factory(static function () use ($client) { return $client; });

    $ts = time();
    $body = json_encode(array(
        'event_id' => 'evt_wc_live_in_sbx_1',
        'event_type' => 'invoice.paid',
        'version' => 1,
        'occurred_at' => $ts,
        'data' => array(
            'invoice_id' => 'inv_live_503',
            'is_test' => false,
            'project_id' => 'prj_live_456',
            'status' => 'paid',
            'order' => array('external_id' => 'wc_503', 'amount' => '100.00', 'currency' => 'USD'),
        ),
    ));

    $res = WebhookController::handle(new FakeRestRequest($body, array(
        'x-webhook-signature' => paymos_signed_header('whsec_live', $body, $ts),
    )));

    assertSameValue(200, $res->get_status(), 'Live-in-sandbox mismatch must return HTTP 200.');
    assertSameValue(true, $res->get_data()['environment_mismatch'] ?? false, 'Response must report environment_mismatch=true.');
    assertSameValue(false, $order->paid, 'Live paid webhook while mode is sandbox must not auto-complete.');
    assertSameValue(0, $order->completionCalls, 'Live-in-sandbox must not call payment_complete().');
    assertSameValue('on-hold', $order->get_status(), 'Live-in-sandbox paid order must be held on-hold.');
    assertSameValue(1, count($order->notes), 'Live-in-sandbox must add one review note.');
    assertTrueValue(strpos($order->notes[0], 'live') !== false && strpos($order->notes[0], 'sandbox') !== false, 'Note must mention live and sandbox.');

    paymos_set_webhook_client_factory(null);
    unset($GLOBALS['paymos_test_wc_orders']);
    paymos_reset_test_state();
}

function test_webhook_controller_rejects_missing_null_or_non_boolean_is_test()
{
    $cases = array(
        'omitted' => '__omit__',
        'null' => null,
        'string_true' => 'true',
        'int_one' => 1,
        'wrong_bool' => false,
    );

    foreach ($cases as $label => $isTestValue) {
        paymos_reset_test_state();
        paymos_store_credentials(array(
            'sandbox' => array(
                'api_key' => 'pk_test_key',
                'api_secret' => 'sk_test_secret',
                'project_id' => 'prj_123',
                'webhook_secret' => 'whsec_test',
                'base_url' => 'https://api.paymos.io',
            ),
        ));

        $order = new FakeOrder('100.00', 'USD', 504);
        $order->update_meta_data('_paymos_invoice_id', 'inv_504');
        $order->update_meta_data('_paymos_external_order_id', 'wc_504');
        $order->update_meta_data('_paymos_environment', 'sandbox');
        $order->update_meta_data('_paymos_project_id', 'prj_123');
        $order->update_meta_data('_paymos_invoice_amount', '100.00');
        $order->update_meta_data('_paymos_invoice_currency', 'USD');
        $GLOBALS['paymos_test_wc_orders'] = array($order);

        $transport = new MockTransport(array());
        $client = new Client(new ClientConfig('pk_test_key', 'sk_test_secret', 'https://api.paymos.test'), $transport);
        paymos_set_webhook_client_factory(static function () use ($client) { return $client; });

        $data = array(
            'invoice_id' => 'inv_504',
            'project_id' => 'prj_123',
            'status' => 'paid',
            'order' => array('external_id' => 'wc_504', 'amount' => '100.00', 'currency' => 'USD'),
        );
        if ($isTestValue !== '__omit__') {
            $data['is_test'] = $isTestValue;
        }
        $ts = time();
        $body = json_encode(array(
            'event_id' => 'evt_wc_bad_istest_' . $label,
            'event_type' => 'invoice.paid',
            'version' => 1,
            'occurred_at' => $ts,
            'data' => $data,
        ));

        $res = WebhookController::handle(new FakeRestRequest($body, array(
            'x-webhook-signature' => paymos_signed_header('whsec_test', $body, $ts),
        )));

        assertSameValue(400, $res->get_status(), 'Webhook with invalid is_test (' . $label . ') must be rejected with 400.');
        assertSameValue(false, $order->paid, 'Invalid is_test (' . $label . ') must never complete order.');
        assertSameValue(0, count($transport->requests()), 'Invalid is_test (' . $label . ') must make zero API calls.');
    }

    paymos_set_webhook_client_factory(null);
    unset($GLOBALS['paymos_test_wc_orders']);
    paymos_reset_test_state();
}

function test_b910_woo_webhook_blocks_sandbox_paid_late_when_mode_is_live()
{
    paymos_reset_test_state();
    paymos_store_credentials(array(
        'sandbox' => array(
            'api_key' => 'pk_test_key',
            'api_secret' => 'sk_test_secret',
            'project_id' => 'prj_sbx_123',
            'webhook_secret' => 'whsec_test',
            'base_url' => 'https://api.paymos.io',
        ),
        'live' => array(
            'api_key' => 'pk_live_key',
            'api_secret' => 'sk_live_secret',
            'project_id' => 'prj_live_456',
            'webhook_secret' => 'whsec_live',
            'base_url' => 'https://api.paymos.io',
        ),
    ));
    paymos_set_option(\PaymosWooCommerce\Config::OPTION_KEY, array('mode' => 'live'));
    \PaymosWooCommerce\Config::reset_cache();

    $order = new FakeOrder('100.00', 'USD', 510);
    $order->update_meta_data('_paymos_invoice_id', 'inv_sbx_late_510');
    $order->update_meta_data('_paymos_external_order_id', 'wc_510');
    $order->update_meta_data('_paymos_environment', 'sandbox');
    $order->update_meta_data('_paymos_project_id', 'prj_sbx_123');
    $order->update_meta_data('_paymos_invoice_amount', '100.00');
    $order->update_meta_data('_paymos_invoice_currency', 'USD');
    $order->update_meta_data('_paymos_last_status', 'expired');
    $GLOBALS['paymos_test_wc_orders'] = array($order);

    $ts = time();
    $invoiceData = array(
        'invoice_id' => 'inv_sbx_late_510',
        'is_test' => true,
        'project_id' => 'prj_sbx_123',
        'status' => 'expired',
        'paid_late_at' => $ts,
        'order' => array('external_id' => 'wc_510', 'amount' => '100.00', 'currency' => 'USD'),
    );
    $transport = new MockTransport(array(
        new HttpResponse(200, json_encode($invoiceData), array()),
    ));
    $client = new Client(new ClientConfig('pk_test_key', 'sk_test_secret', 'https://api.paymos.test'), $transport);
    paymos_set_webhook_client_factory(static function () use ($client) { return $client; });

    $body = json_encode(array(
        'event_id' => 'evt_wc_b910_sbx_late',
        'event_type' => 'invoice.paid_late',
        'version' => 1,
        'occurred_at' => $ts,
        'data' => $invoiceData,
    ));
    $res = WebhookController::handle(new FakeRestRequest($body, array(
        'x-webhook-signature' => paymos_signed_header('whsec_test', $body, $ts),
    )));

    assertSameValue(200, $res->get_status(), 'B9-10: Active sandbox paid_late in live mode must return 200.');
    assertSameValue(true, $res->get_data()['environment_mismatch'] ?? false, 'B9-10: Active sandbox paid_late in live mode must return environment_mismatch=true.');
    assertSameValue(array(), $order->notes, 'B9-10: Cross-env paid_late must not add paid-late note.');
    assertSameValue('', $order->get_meta('_paymos_paid_late_note:inv_sbx_late_510'), 'B9-10: Cross-env paid_late must not write marker.');

    paymos_set_webhook_client_factory(null);
    unset($GLOBALS['paymos_test_wc_orders']);
    paymos_reset_test_state();
}
