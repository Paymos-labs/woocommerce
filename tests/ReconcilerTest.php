<?php

declare(strict_types=1);

use Paymos\Client;
use Paymos\ClientConfig;
use Paymos\Http\HttpResponse;
use Paymos\Http\MockTransport;
use PaymosWooCommerce\Reconciler;

function test_reconciler_completes_unpaid_order_when_api_invoice_is_paid()
{
    if (!class_exists(Reconciler::class)) {
        throw new RuntimeException('Reconciler must exist so Woo orders can recover when webhook delivery is missed.');
    }

    $order = new FakeOrder('100.00', 'USD');
    $order->update_meta_data('_paymos_invoice_id', 'inv_123');
    $order->update_meta_data('_paymos_external_order_id', 'wc_100');
    $order->update_meta_data('_paymos_environment', 'sandbox');
    $order->update_meta_data('_paymos_project_id', 'prj_123');
    $order->update_meta_data('_paymos_invoice_amount', '100.00');
    $order->update_meta_data('_paymos_invoice_currency', 'USD');

    $transport = new MockTransport(array(
        new HttpResponse(200, json_encode(array(
            'invoice_id' => 'inv_123',
            'is_test' => true,
            'project_id' => 'prj_123',
            'status' => 'paid',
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

    $count = Reconciler::reconcile_orders(array($order), static function ($environment = null) use ($client) {
        return $client;
    }, 1709000000);

    assertSameValue(1, $count, 'reconciler must count a recovered paid order.');
    assertSameValue(true, $order->paid, 'reconciler must complete unpaid Woo order when Paymos API status is paid.');
    assertSameValue('inv_123', $order->transactionId, 'reconciler must use invoice id as fallback transaction id.');
    assertSameValue('paid', $order->meta['_paymos_last_status'], 'reconciler must record API status on the order.');
}

/**
 * @param array<int, array<string, mixed>> $responses
 */
function paymos_reconcile_client(array $responses, &$transport = null)
{
    $queued = array();
    foreach ($responses as $response) {
        $queued[] = new HttpResponse(200, json_encode($response), array());
    }
    $transport = new MockTransport($queued);

    return new Client(new ClientConfig('pk_test_key', 'sk_test_secret', 'https://api.paymos.test'), $transport);
}

function paymos_reconcile_order($total = '100.00', $currency = 'USD', $lastStatus = '')
{
    $order = new FakeOrder($total, $currency);
    $order->update_meta_data('_paymos_invoice_id', 'inv_123');
    $order->update_meta_data('_paymos_external_order_id', 'wc_100');
    $order->update_meta_data('_paymos_environment', 'sandbox');
    $order->update_meta_data('_paymos_project_id', 'prj_123');
    $order->update_meta_data('_paymos_invoice_amount', $total);
    $order->update_meta_data('_paymos_invoice_currency', $currency);
    if ($lastStatus !== '') {
        $order->update_meta_data('_paymos_last_status', $lastStatus);
    }

    return $order;
}

function test_reconciler_compares_snapshot_amounts_numerically()
{
    // BUG-133: the snapshot is written with two decimals ("2500.00") while the
    // server echoes a JPY amount at the currency's own scale ("2500").
    $order = paymos_reconcile_order('2500.00', 'JPY');
    $client = paymos_reconcile_client(array(array(
        'invoice_id' => 'inv_123',
            'is_test' => true,
        'project_id' => 'prj_123',
        'status' => 'paid',
        'order' => array('external_id' => 'wc_100', 'amount' => '2500', 'currency' => 'JPY'),
    )));

    $count = Reconciler::reconcile_orders(array($order), static function () use ($client) {
        return $client;
    }, 1709000000);

    assertSameValue(1, $count, '"2500.00" and "2500" are the same amount and must reconcile.');
    assertSameValue(true, $order->paid, 'the missed payment must be applied.');
}

function test_reconciler_leaves_an_invoice_already_final_on_the_order_alone()
{
    // BUG-134: a cancelled order whose Paymos invoice is already recorded as
    // final has nothing left to learn — no API call, no fresh note every 10 min.
    $order = paymos_reconcile_order('100.00', 'USD', 'cancelled');
    $client = paymos_reconcile_client(array(), $transport);

    Reconciler::reconcile_orders(array($order), static function () use ($client) {
        return $client;
    }, 1709000000);

    assertSameValue(0, count($transport->requests()), 'an order whose invoice is already final must not be fetched again.');
    assertSameValue(0, count($order->notes), 'an order whose invoice is already final must not get another note.');
}

function test_reconciler_adds_no_note_when_the_invoice_status_did_not_change()
{
    $order = paymos_reconcile_order('100.00', 'USD', 'confirming');
    $client = paymos_reconcile_client(array(array(
        'invoice_id' => 'inv_123',
            'is_test' => true,
        'project_id' => 'prj_123',
        'status' => 'confirming',
        'order' => array('external_id' => 'wc_100', 'amount' => '100.00', 'currency' => 'USD'),
    )));

    Reconciler::reconcile_orders(array($order), static function () use ($client) {
        return $client;
    }, 1709000000);

    assertSameValue(0, count($order->notes), 'an unchanged status must not write a note.');
    assertSameValue(0, count($order->statusUpdates), 'an unchanged status must not touch the order status.');
}

function test_reconciler_does_not_report_a_rollback_for_an_invoice_that_was_never_paid()
{
    // A buyer who picked a token but has not paid leaves the invoice in
    // awaiting_payment with no payment.paid/remaining. That is not a reorg.
    $order = paymos_reconcile_order('100.00', 'USD', 'awaiting_client');
    $client = paymos_reconcile_client(array(array(
        'invoice_id' => 'inv_123',
            'is_test' => true,
        'project_id' => 'prj_123',
        'status' => 'awaiting_payment',
        'order' => array('external_id' => 'wc_100', 'amount' => '100.00', 'currency' => 'USD'),
        'payment' => array('currency' => 'USDT', 'network' => 'TRC20', 'expected' => '100'),
    )));

    Reconciler::reconcile_orders(array($order), static function () use ($client) {
        return $client;
    }, 1709000000);

    foreach ($order->notes as $note) {
        if (strpos($note, 'rolled back') !== false) {
            throw new RuntimeException('an unpaid invoice must not be reported as a rolled-back payment: ' . $note);
        }
    }
    assertSameValue('Awaiting Paymos payment.', $order->notes[count($order->notes) - 1], 'an unpaid invoice must get the neutral awaiting note.');
}

function test_reconciler_queries_waiting_orders_apart_from_closed_ones()
{
    // BUG-134: one "newest 50" across pending/on-hold/failed/cancelled let a
    // burst of cancellations push a stuck on-hold order out of the window.
    $GLOBALS['paymos_wc_get_orders_calls'] = array();
    Reconciler::run();

    $calls = $GLOBALS['paymos_wc_get_orders_calls'];
    assertSameValue(2, count($calls), 'waiting and closed orders must be fetched in separate windows.');
    assertSameValue(array('pending', 'on-hold'), $calls[0]['status'], 'the first window must be the orders still waiting for payment.');
    assertSameValue(array('failed', 'cancelled'), $calls[1]['status'], 'failed and cancelled orders must get their own window.');
}

if (!class_exists('Automattic\\WooCommerce\\Utilities\\OrderUtil')) {
    class PaymosTestOrderUtilStub
    {
        public static function custom_orders_table_usage_is_enabled(): bool
        {
            return ($GLOBALS['paymos_cursor_backend'] ?? 'hpos') === 'hpos';
        }
    }
    class_alias('PaymosTestOrderUtilStub', 'Automattic\\WooCommerce\\Utilities\\OrderUtil');
}

if (!function_exists('wc_get_orders')) {
    function wc_get_orders(array $args)
    {
        $GLOBALS['paymos_wc_get_orders_calls'][] = $args;
        if (!isset($GLOBALS['paymos_cursor_orders'])) {
            if (!isset($GLOBALS['paymos_test_wc_orders']) || !is_array($GLOBALS['paymos_test_wc_orders'])) {
                return array();
            }
            $backend = $GLOBALS['paymos_cursor_backend'] ?? 'hpos';
            if ($backend === 'cpt') {
                // Mirror real WooCommerce WC_Order_Data_Store_CPT: top-level 'meta_query' in
                // wc_get_orders($args) is silently ignored; only clauses attached via
                // woocommerce_order_data_store_cpt_get_orders_query filter the query.
                $mapped = apply_filters('woocommerce_order_data_store_cpt_get_orders_query', array(), $args);
                $metaQuery = isset($mapped['meta_query']) && is_array($mapped['meta_query']) ? $mapped['meta_query'] : null;
                if ($metaQuery === null) {
                    if (!array_key_exists('meta_query', $args)) {
                        return array();
                    }
                    // Simulate WC_Order_Data_Store_CPT dropping raw top-level 'meta_query'
                    // and returning unfiltered orders up to limit.
                    $matched = array_values(array_filter($GLOBALS['paymos_test_wc_orders'], static function ($order) {
                        return is_object($order) && method_exists($order, 'get_meta');
                    }));
                    if (isset($args['limit']) && (int) $args['limit'] > 0) {
                        $matched = array_slice($matched, 0, (int) $args['limit']);
                    }
                    if (($args['return'] ?? 'objects') === 'ids') {
                        return array_map(static function ($order) { return $order->get_id(); }, $matched);
                    }
                    return $matched;
                }
            } else {
                if (!isset($args['meta_query']) || !is_array($args['meta_query'])) {
                    return array();
                }
                $metaQuery = $args['meta_query'];
            }
            $relation = strtoupper(isset($metaQuery['relation']) && is_string($metaQuery['relation']) ? $metaQuery['relation'] : 'AND');
            $clauses = array();
            foreach ($metaQuery as $clause) {
                if (is_array($clause) && isset($clause['key'])) {
                    $clauses[] = $clause;
                }
            }
            $matched = array();
            foreach ($GLOBALS['paymos_test_wc_orders'] as $order) {
                if (!is_object($order) || !method_exists($order, 'get_meta')) {
                    continue;
                }
                $ok = $relation === 'OR' ? (count($clauses) === 0) : true;
                foreach ($clauses as $clause) {
                    $actual = (string) $order->get_meta((string) $clause['key'], true);
                    $expected = isset($clause['value']) ? (string) $clause['value'] : '';
                    $compare = isset($clause['compare']) ? (string) $clause['compare'] : '=';
                    $hit = $compare === '!=' ? ($actual !== $expected) : ($actual === $expected);
                    if ($relation === 'OR') {
                        if ($hit) {
                            $ok = true;
                            break;
                        }
                    } elseif (!$hit) {
                        $ok = false;
                        break;
                    }
                }
                if ($ok) {
                    $matched[] = $order;
                }
            }
            if (isset($args['limit']) && (int) $args['limit'] > 0) {
                $matched = array_slice($matched, 0, (int) $args['limit']);
            }
            if (($args['return'] ?? 'objects') === 'ids') {
                return array_map(static function ($order) { return $order->get_id(); }, $matched);
            }
            return $matched;
        }
        $cursor = isset($args['paymos_after_id']) ? (int) $args['paymos_after_id'] : 0;
        if (($GLOBALS['paymos_cursor_backend'] ?? 'hpos') === 'hpos') {
            $clauses = apply_filters('woocommerce_orders_table_query_clauses', array('where' => '1=1'), null, $args);
            assertTrueValue(strpos($clauses['where'], 'id > ' . $cursor) !== false, 'HPOS cursor condition must reach WHERE before native LIMIT.');
        } else {
            $mapped = apply_filters('woocommerce_order_data_store_cpt_get_orders_query', array(), $args);
            $q = new class($mapped) {
                private $args;
                public function __construct($args) { $this->args = $args; }
                public function get($key, $default = null) { return $this->args[$key] ?? $default; }
            };
            $where = apply_filters('posts_where', '1=1', $q);
            assertTrueValue(strpos($where, 'id > ' . $cursor) !== false, 'CPT cursor condition must reach WHERE before native LIMIT.');
        }
        $orders = array_filter($GLOBALS['paymos_cursor_orders'], static function ($order) use ($args, $cursor) {
            return $order->get_id() > $cursor && in_array($order->get_status(), $args['status'], true);
        });
        usort($orders, static function ($a, $b) { return $a->get_id() <=> $b->get_id(); });
        return array_slice($orders, 0, $args['limit']);
    }
}

function test_reconciler_cursor_visits_every_order_and_wraps_for_hpos_and_legacy()
{
    foreach (array('hpos', 'cpt') as $backend) {
        paymos_reset_test_state();
        $pool = array();
        for ($i = 1; $i <= 125; $i++) { $pool[] = new FakeOrder('100', 'USD', $i); }
        $GLOBALS['paymos_test_wc_orders'] = $pool;
        $GLOBALS['paymos_cursor_orders'] = $pool;
        $GLOBALS['paymos_cursor_backend'] = $backend;
        Reconciler::run();
        assertSameValue(50, get_option('paymos_woocommerce_reconcile_waiting_cursor'), 'First bounded page advances past skipped/no-invoice orders.');
        Reconciler::run();
        assertSameValue(100, get_option('paymos_woocommerce_reconcile_waiting_cursor'), 'Second tick visits next 50 despite permanent first page.');
        Reconciler::run();
        assertSameValue(125, get_option('paymos_woocommerce_reconcile_waiting_cursor'), 'Oldest and newest each eventually scanned.');
        Reconciler::run();
        assertSameValue(50, get_option('paymos_woocommerce_reconcile_waiting_cursor'), 'Exhausted cursor wraps once and reattempts beginning.');
        unset($GLOBALS['paymos_cursor_orders'], $GLOBALS['paymos_cursor_backend']);
    }
}

function test_reconciler_requires_environment_snapshot_and_uses_canonical_paid_over_event()
{
    paymos_reset_test_state();
    $order = paymos_reconcile_order();
    unset($order->meta['_paymos_environment']);
    $data = array('invoice_id' => 'inv_123', 'project_id' => 'prj_123', 'is_test' => false, 'status' => 'paid_over', 'order' => array('external_id' => 'wc_100', 'amount' => '100', 'currency' => 'USD'));
    $client = paymos_reconcile_client(array($data));
    assertSameValue(0, Reconciler::reconcile_orders(array($order), static function () use ($client) { return $client; }), 'Missing environment never defaults into live completion.');
    assertSameValue(false, $order->paid, 'Missing environment requires manual review.');
    $order->update_meta_data('_paymos_environment', 'sandbox');
    $data['is_test'] = true;
    $client = paymos_reconcile_client(array($data));
    assertSameValue(1, Reconciler::reconcile_orders(array($order), static function () use ($client) { return $client; }), 'Valid paid_over recovers.');
    assertSameValue('invoice.paid_over', $order->get_meta('_paymos_last_event_type'), 'Synthesized event uses canonical server contract.');
}

function test_reconciler_blocks_sandbox_order_when_mode_is_live()
{
    paymos_reset_test_state();
    paymos_set_option(\PaymosWooCommerce\Config::OPTION_KEY, array('mode' => 'live'));
    \PaymosWooCommerce\Config::reset_cache();

    $order = paymos_reconcile_order('100.00', 'USD');
    $client = paymos_reconcile_client(array(array(
        'invoice_id' => 'inv_123',
        'is_test' => true,
        'project_id' => 'prj_123',
        'status' => 'paid',
        'order' => array('external_id' => 'wc_100', 'amount' => '100.00', 'currency' => 'USD'),
    )), $transport);

    $count = Reconciler::reconcile_orders(array($order), static function () use ($client) {
        return $client;
    }, 1709000000);

    assertSameValue(0, $count, 'Reconciler must not count blocked cross-env order as settled.');
    assertSameValue(false, $order->paid, 'Reconciler must NEVER complete sandbox order when mode is live.');
    assertSameValue(0, $order->completionCalls, 'Reconciler must NEVER call payment_complete() on sandbox order in live mode.');
    assertSameValue('on-hold', $order->get_status(), 'Paid sandbox mismatch must put order on-hold for manual review.');
    assertSameValue('yes', $order->get_meta('_paymos_env_mismatch'), 'Order meta must record _paymos_env_mismatch=yes.');
    assertSameValue(1, count($order->notes), 'Reconciler must add one mismatch note.');
    assertTrueValue(strpos($order->notes[0], 'sandbox') !== false && strpos($order->notes[0], 'live') !== false, 'Mismatch note must reference sandbox and live.');

    // Subsequent cron pass must skip re-polling already flagged on-hold mismatch order.
    $client2 = paymos_reconcile_client(array(), $transport2);
    $count2 = Reconciler::reconcile_orders(array($order), static function () use ($client2) {
        return $client2;
    }, 1709000600);
    assertSameValue(0, $count2, 'Second cron run must not settle blocked order.');
    assertSameValue(0, count($transport2->requests()), 'Already-flagged cross-env on-hold order must not be re-polled.');
    assertSameValue(1, count($order->notes), 'Second cron run must not duplicate mismatch note.');
}

function test_reconciler_holds_live_order_when_mode_is_sandbox()
{
    paymos_reset_test_state();
    paymos_set_option(\PaymosWooCommerce\Config::OPTION_KEY, array('mode' => 'sandbox'));
    \PaymosWooCommerce\Config::reset_cache();

    $order = paymos_reconcile_order('100.00', 'USD');
    $order->update_meta_data('_paymos_environment', 'live');
    $client = paymos_reconcile_client(array(array(
        'invoice_id' => 'inv_123',
        'is_test' => false,
        'project_id' => 'prj_123',
        'status' => 'paid',
        'order' => array('external_id' => 'wc_100', 'amount' => '100.00', 'currency' => 'USD'),
    )));

    $count = Reconciler::reconcile_orders(array($order), static function () use ($client) {
        return $client;
    }, 1709000000);

    assertSameValue(0, $count, 'Reconciler must not auto-complete live order while mode is sandbox.');
    assertSameValue(false, $order->paid, 'Live order must stay unpaid while gateway is sandbox.');
    assertSameValue('on-hold', $order->get_status(), 'Live paid mismatch must put order on-hold.');
    assertSameValue(1, count($order->notes), 'Live-in-sandbox mismatch must record one note.');
    assertTrueValue(strpos($order->notes[0], 'live') !== false && strpos($order->notes[0], 'sandbox') !== false, 'Mismatch note must reference live and sandbox.');
}

function test_reconciler_rejects_missing_or_non_boolean_is_test()
{
    foreach (array('missing' => '__omit__', 'null' => null, 'string_true' => 'true', 'int_one' => 1) as $label => $badIsTest) {
        paymos_reset_test_state();
        $order = paymos_reconcile_order('100.00', 'USD');
        $payload = array(
            'invoice_id' => 'inv_123',
            'project_id' => 'prj_123',
            'status' => 'paid',
            'order' => array('external_id' => 'wc_100', 'amount' => '100.00', 'currency' => 'USD'),
        );
        if ($badIsTest !== '__omit__') {
            $payload['is_test'] = $badIsTest;
        }
        $client = paymos_reconcile_client(array($payload));
        $count = Reconciler::reconcile_orders(array($order), static function () use ($client) {
            return $client;
        }, 1709000000);
        assertSameValue(0, $count, 'Reconciler must reject non-boolean/missing is_test (' . $label . ').');
        assertSameValue(false, $order->paid, 'Invalid is_test (' . $label . ') must never complete order.');
    }
}

function test_d807_reconciler_does_not_spam_notes_on_repeated_amount_mismatch_ticks()
{
    paymos_reset_test_state();
    $order = paymos_reconcile_order('100.00', 'USD');
    // Merchant edited order total after invoice creation, causing an amount mismatch.
    $order->set_total('125.00');

    $paidPayload = array(
        'invoice_id' => 'inv_123',
        'is_test' => true,
        'project_id' => 'prj_123',
        'status' => 'paid',
        'order' => array('external_id' => 'wc_100', 'amount' => '100.00', 'currency' => 'USD'),
    );

    for ($tick = 0; $tick < 3; $tick++) {
        $client = paymos_reconcile_client(array($paidPayload));
        $count = Reconciler::reconcile_orders(array($order), static function () use ($client) {
            return $client;
        }, 1709000000 + ($tick * 600));
        assertSameValue(0, $count, 'Mismatched order must not settle on tick ' . $tick);
    }

    assertSameValue(false, $order->paid, 'Mismatched order must remain unpaid.');
    assertSameValue('on-hold', $order->get_status(), 'Mismatched order must be held on-hold.');
    assertSameValue(1, count($order->statusUpdates), 'D8-07: Reconciler ticks must transition to on-hold only once.');
    assertSameValue(1, count($order->notes), 'D8-07: Repeated reconciler ticks must not spam mismatch notes.');
    assertSameValue('inv_123:125.00:USD', $order->get_meta('_paymos_amount_mismatch_noted'), 'D8-07: Marker records invoiceId:total:currency.');
}
