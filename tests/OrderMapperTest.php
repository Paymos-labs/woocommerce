<?php

declare(strict_types=1);

use PaymosWooCommerce\OrderMapper;

final class NativeOrderStoreFixture
{
    public function has_callable($method) { return false; }
    public function read($order) {}
}

class FakeOrder
{
    /** @var bool */
    public $paid = false;
    public $completionResult = true;
    public $transitionResult = true;
    public $completionCalls = 0;
    public $saveCalls = 0;
    public $method = 'paymos';
    public function get_payment_method() { return $this->method; }
    private $id;

    /** @var array<int, array<int, string>> */
    public $statusUpdates = array();

    /** @var array<int, string> */
    public $notes = array();

    /** @var string */
    public $transactionId = '';

    /** @var array<string, mixed> */
    public $meta = array();

    /** @var string */
    private $total;

    /** @var string */
    private $currency;

    public function __construct($total = '100.00', $currency = 'USD', $id = 100)
    {
        $this->id = $id;
        $this->total = (string) $total;
        $this->currency = (string) $currency;
        $GLOBALS['paymos_test_wc_orders'] = array($this);
    }

    public function get_data_store() { return new NativeOrderStoreFixture(); }
    public function read_meta_data($force = false) {}

    public function get_order_key() { return 'wc_order_abc123'; }
    public function get_customer_id() { return 7; }
    public function get_id() { return $this->id; }
    public function set_total($total) { $this->total = $total; }
    public function get_status() { return $this->paid ? 'processing' : ($this->statusUpdates ? $this->statusUpdates[count($this->statusUpdates)-1][0] : 'pending'); }

    public function is_paid()
    {
        return $this->paid;
    }

    public function update_status($status, $note)
    {
        if (!$this->transitionResult) { return false; }
        $this->statusUpdates[] = array($status, $note);
        return true;
    }

    public function payment_complete($transactionId = '')
    {
        $this->completionCalls++;
        if (!$this->completionResult) { return false; }
        $this->paid = true;
        $this->transactionId = (string) $transactionId;
        return true;
    }

    public function add_order_note($note)
    {
        $this->notes[] = (string) $note;
    }

    public function get_total()
    {
        return $this->total;
    }

    public function get_currency()
    {
        return $this->currency;
    }

    public function update_meta_data($key, $value)
    {
        $this->meta[(string) $key] = $value;
    }

    public function get_meta($key, $single = true)
    {
        return array_key_exists((string) $key, $this->meta) ? $this->meta[(string) $key] : '';
    }

    public function save()
    {
        $this->saveCalls++;
        return $this->get_id();
    }
}

function test_order_mapper_completes_paid_invoice()
{
    $order = new FakeOrder();
    $order->update_meta_data('_paymos_invoice_amount', '100.00');
    $order->update_meta_data('_paymos_invoice_currency', 'USD');
    $mapper = new OrderMapper();

    $mapper->apply($order, array(
        'event_id' => 'evt_123',
        'event_type' => 'invoice.paid',
        'occurred_at' => 1777975200,
        'data' => array(
            'invoice_id' => 'inv_123',
            'status' => 'paid',
            'order' => array('amount' => '100.00', 'currency' => 'USD'),
            'transfers' => array(
                array('tx_hash' => '0xabc', 'status' => 'confirmed'),
            ),
        ),
    ));

    assertTrueValue($order->paid, 'invoice.paid must complete Woo order.');
    assertSameValue('0xabc', $order->transactionId, 'invoice.paid must use tx hash as transaction id when present.');
    assertSameValue('Paymos payment completed.', $order->notes[0], 'invoice.paid must add a completion order note.');
    assertSameValue('invoice.paid', $order->meta['_paymos_last_event_type'], 'mapper must store last Paymos event type.');
    assertSameValue('evt_123', $order->meta['_paymos_last_event_id'], 'mapper must store last Paymos event id.');
    assertSameValue(gmdate('c', 1777975200), $order->meta['_paymos_last_event_at'], 'mapper must store Paymos event occurrence time as ISO-8601.');
    assertSameValue('paid', $order->meta['_paymos_last_status'], 'mapper must store last Paymos status.');
}

function test_order_mapper_uses_payment_transfers_for_transaction_id()
{
    $order = new FakeOrder();
    $order->update_meta_data('_paymos_invoice_amount', '100.00');
    $order->update_meta_data('_paymos_invoice_currency', 'USD');
    $mapper = new OrderMapper();

    $mapper->apply($order, array(
        'event_id' => 'evt_payment_transfer',
        'event_type' => 'invoice.paid',
        'data' => array(
            'invoice_id' => 'inv_123',
            'status' => 'paid',
            'order' => array('amount' => '100.00', 'currency' => 'USD'),
            'payment' => array(
                'transfers' => array(
                    array('tx_hash' => '0xconfirming', 'status' => 'confirming'),
                    array('tx_hash' => '0xconfirmed', 'status' => 'confirmed', 'explorer_url' => 'https://etherscan.io/tx/0xconfirmed'),
                ),
            ),
        ),
    ));

    assertTrueValue($order->paid, 'invoice.paid must complete Woo order.');
    assertSameValue('0xconfirmed', $order->transactionId, 'transaction id must come from data.payment.transfers[].');
    assertSameValue('0xconfirmed', $order->meta['_paymos_tx_hash'], 'mapper must persist the confirmed tx hash as order meta.');
    assertSameValue('https://etherscan.io/tx/0xconfirmed', $order->meta['_paymos_explorer_url'], 'mapper must persist the confirmed transfer explorer url.');
}

function test_order_mapper_does_not_complete_when_order_amount_changed()
{
    $order = new FakeOrder('120.00', 'USD');
    $order->update_meta_data('_paymos_invoice_amount', '100.00');
    $order->update_meta_data('_paymos_invoice_currency', 'USD');
    $mapper = new OrderMapper();

    $mapper->apply($order, array(
        'event_id' => 'evt_changed_amount',
        'event_type' => 'invoice.paid',
        'occurred_at' => 1777975200,
        'data' => array(
            'invoice_id' => 'inv_123',
            'status' => 'paid',
            'order' => array('amount' => '100.00', 'currency' => 'USD'),
            'transfers' => array(array('tx_hash' => '0xabc', 'status' => 'confirmed')),
        ),
    ));

    assertSameValue(false, $order->paid, 'invoice.paid must not complete Woo order when current order total changed.');
    assertSameValue('on-hold', $order->statusUpdates[0][0], 'amount mismatch must keep order on hold.');
    assertSameValue('yes', $order->meta['_paymos_amount_mismatch'], 'amount mismatch must be visible in order meta.');
}

function test_order_mapper_does_not_complete_when_invoice_currency_differs()
{
    $order = new FakeOrder('100.00', 'USD');
    $order->update_meta_data('_paymos_invoice_amount', '100.00');
    $order->update_meta_data('_paymos_invoice_currency', 'USD');
    $mapper = new OrderMapper();

    $mapper->apply($order, array(
        'event_id' => 'evt_changed_currency',
        'event_type' => 'invoice.paid',
        'occurred_at' => 1777975200,
        'data' => array(
            'invoice_id' => 'inv_123',
            'status' => 'paid',
            'order' => array('amount' => '100.00', 'currency' => 'EUR'),
            'transfers' => array(array('tx_hash' => '0xabc', 'status' => 'confirmed')),
        ),
    ));

    assertSameValue(false, $order->paid, 'invoice.paid must not complete Woo order when paid invoice currency differs.');
    assertSameValue('on-hold', $order->statusUpdates[0][0], 'currency mismatch must keep order on hold.');
    assertSameValue('yes', $order->meta['_paymos_amount_mismatch'], 'currency mismatch must be visible in order meta.');
}

function test_order_mapper_marks_confirming_on_hold()
{
    $order = new FakeOrder();
    $mapper = new OrderMapper();

    $mapper->apply($order, array('event_type' => 'invoice.confirming', 'data' => array()));

    assertSameValue('on-hold', $order->statusUpdates[0][0], 'invoice.confirming must keep order on hold.');
}

function test_order_mapper_names_the_shortfall_on_an_underpaid_invoice()
{
    $order = new FakeOrder();
    $mapper = new OrderMapper();

    $mapper->apply($order, array(
        'event_type' => 'invoice.underpaid_waiting',
        'data' => array(
            'status' => 'underpaid_waiting',
            'payment' => array('currency' => 'USDT', 'paid' => '4.94', 'remaining' => '7.41'),
        ),
    ));

    assertSameValue('on-hold', $order->statusUpdates[0][0], 'An underpaid invoice must hold the order.');

    $note = implode(' ', $order->notes);
    assertTrueValue(strpos($note, '7.41') !== false, 'The outstanding amount must be named in the order note.');
    assertTrueValue(strpos($note, 'USDT') !== false, 'The token must be named in the order note.');
    // "confirming" tells the merchant to wait; an underpayment needs the customer to
    // send more. Borrowing that wording hides the only action that resolves the order.
    assertTrueValue(
        stripos($note, 'confirming') === false,
        'An underpaid invoice must not be reported as a payment that is confirming.'
    );
}

function test_order_mapper_reports_a_rolled_back_payment_without_inventing_a_shortfall()
{
    $order = new FakeOrder();
    $mapper = new OrderMapper();

    // Reorg regression: the same action, but nothing is outstanding for the customer.
    $mapper->apply($order, array(
        'event_type' => 'invoice.awaiting_payment',
        'data' => array('status' => 'awaiting_payment', 'payment' => array('currency' => 'USDT', 'remaining' => '0')),
    ));

    $note = implode(' ', $order->notes);
    assertSameValue('on-hold', $order->statusUpdates[0][0], 'A rolled-back payment must hold the order.');
    assertTrueValue(
        stripos($note, 'outstanding') === false,
        'A reorg rollback must not tell the merchant the customer still owes money.'
    );
}

function test_order_mapper_cancels_expired_invoice()
{
    $order = new FakeOrder();
    $mapper = new OrderMapper();

    $mapper->apply($order, array('event_type' => 'invoice.expired', 'data' => array()));

    assertSameValue('cancelled', $order->statusUpdates[0][0], 'invoice.expired must cancel Woo order.');
}

function test_order_mapper_does_not_roll_back_paid_order_on_late_cancel_event()
{
    $order = new FakeOrder();
    $order->paid = true;
    $mapper = new OrderMapper();

    $mapper->apply($order, array(
        'event_id' => 'evt_late_cancel',
        'event_type' => 'invoice.cancelled',
        'data' => array('status' => 'cancelled'),
    ));

    assertSameValue(array(), $order->statusUpdates, 'late cancel webhook must not roll back an already paid Woo order.');
    assertSameValue(false, isset($order->meta['_paymos_last_event_type']), 'stale event must not replace the last accepted event.');
    assertSameValue(0, $order->saveCalls, 'ignored events must not save the order.');
}

function test_order_mapper_ignores_a_stale_event_after_a_failed_invoice()
{
    // BUG-135: invoice.underpaid (final) failed the order; a delayed
    // invoice.underpaid_waiting for the same invoice arrives afterwards. Nothing
    // leaves a final status on the server, so it must not put the order back on
    // hold (and re-reserve stock) or overwrite the recorded final status.
    $order = new FakeOrder();
    $order->update_meta_data('_paymos_last_status', 'underpaid');
    $mapper = new OrderMapper();

    $mapper->apply($order, array(
        'event_id' => 'evt_stale',
        'event_type' => 'invoice.underpaid_waiting',
        'data' => array(
            'status' => 'underpaid_waiting',
            'payment' => array('currency' => 'USDT', 'paid' => '60', 'remaining' => '40'),
        ),
    ));

    assertSameValue(array(), $order->statusUpdates, 'a stale event after a final status must not move the order.');
    assertSameValue(array(), $order->notes, 'a stale event after a final status must not add a note.');
    assertSameValue('underpaid', $order->meta['_paymos_last_status'], 'the final status must stay recorded.');
}

function test_order_mapper_keeps_the_final_status_when_a_paid_order_gets_a_stale_event()
{
    $order = new FakeOrder();
    $order->paid = true;
    $order->update_meta_data('_paymos_last_status', 'paid');
    $order->update_meta_data('_paymos_last_event_type', 'invoice.paid');
    $order->update_meta_data('_paymos_last_event_id', 'evt_paid');
    $mapper = new OrderMapper();

    $mapper->apply($order, array('event_id' => 'evt_old', 'event_type' => 'invoice.confirming', 'data' => array('status' => 'confirming')));

    assertSameValue('paid', $order->meta['_paymos_last_status'], 'a stale confirming must not overwrite the recorded paid status.');
}

function test_r31_final_woo_order_keeps_event_metadata_and_does_not_save()
{
    foreach (array('paid', 'expired', 'underpaid', 'cancelled') as $final) {
        paymos_reset_test_state();
        $order = new FakeOrder();
        $order->paid = $final === 'paid';
        $order->meta = array('_paymos_last_status' => $final, '_paymos_last_event_type' => 'invoice.' . $final,
            '_paymos_last_event_id' => 'evt_final', '_paymos_last_event_at' => '2026-11-01T00:00:00Z');
        $before = $order->meta;
        (new OrderMapper())->apply($order, array('event_id' => 'evt_old', 'event_type' => 'invoice.confirming',
            'occurred_at' => 1, 'data' => array('status' => 'confirming')));
        assertSameValue($before, $order->meta, 'Stale metadata cannot replace accepted final event.');
        assertSameValue(0, $order->saveCalls, 'Stale events must not fire order save hooks.');
        assertSameValue(array(), $order->notes, 'Stale events remain inert.');
    }
}

function test_r31_paid_retry_repairs_metadata_after_native_completion_save_failure()
{
    paymos_reset_test_state();
    $order = new FakeOrder();
    $order->paid = true;
    $order->meta = array('_paymos_last_status' => 'confirming', '_paymos_invoice_amount' => '100', '_paymos_invoice_currency' => 'USD');
    $event = array('event_id' => 'evt_paid_retry', 'event_type' => 'invoice.paid', 'data' => array(
        'invoice_id' => 'inv_paid', 'status' => 'paid', 'order' => array('amount' => '100', 'currency' => 'USD')));
    (new OrderMapper())->apply($order, $event);
    assertSameValue('paid', $order->meta['_paymos_last_status'], 'Verified retry repairs final projection.');
    assertSameValue('inv_paid', $order->meta['_paymos_applied_paid_invoice_id'], 'Applied invoice is restored.');
    assertSameValue(0, $order->completionCalls, 'Metadata recovery must not complete native payment again.');
    assertSameValue(1, $order->saveCalls, 'Exactly one projection save.');
}

function test_order_mapper_blocks_cross_environment_settlement_and_is_idempotent()
{
    // Sandbox order while active mode is live -> on-hold + idempotent note, never payment_complete().
    paymos_reset_test_state();
    paymos_set_option(\PaymosWooCommerce\Config::OPTION_KEY, array('mode' => 'live'));
    \PaymosWooCommerce\Config::reset_cache();

    $order = new FakeOrder('100.00', 'USD', 601);
    $order->update_meta_data('_paymos_environment', 'sandbox');
    $order->update_meta_data('_paymos_invoice_amount', '100.00');
    $order->update_meta_data('_paymos_invoice_currency', 'USD');

    $paidEvent = array(
        'event_id' => 'evt_om_sbx_live_1',
        'event_type' => 'invoice.paid',
        'data' => array(
            'invoice_id' => 'inv_om_601',
            'status' => 'paid',
            'is_test' => true,
            'order' => array('amount' => '100.00', 'currency' => 'USD'),
        ),
    );
    $mapper = new OrderMapper();
    $mapper->apply($order, $paidEvent);
    $mapper->apply($order, $paidEvent);

    assertSameValue(false, $order->paid, 'OrderMapper must NEVER complete sandbox order when active mode is live.');
    assertSameValue(0, $order->completionCalls, 'OrderMapper must NEVER invoke payment_complete() on mismatch.');
    assertSameValue('on-hold', $order->get_status(), 'Paid environment mismatch must put order on-hold.');
    assertSameValue('yes', $order->get_meta('_paymos_env_mismatch'), 'Order meta must record _paymos_env_mismatch=yes.');
    assertSameValue(1, count($order->notes), 'Repeated delivery must not duplicate environment mismatch note.');
    assertTrueValue(strpos($order->notes[0], 'sandbox') !== false && strpos($order->notes[0], 'live') !== false, 'Mismatch note must identify both environments.');

    // Missing _paymos_environment in live mode also fails closed.
    $unbound = new FakeOrder('100.00', 'USD', 602);
    $unbound->update_meta_data('_paymos_invoice_amount', '100.00');
    $unbound->update_meta_data('_paymos_invoice_currency', 'USD');
    $mapper->apply($unbound, array(
        'event_id' => 'evt_om_unbound',
        'event_type' => 'invoice.paid',
        'data' => array(
            'invoice_id' => 'inv_om_602',
            'status' => 'paid',
            'order' => array('amount' => '100.00', 'currency' => 'USD'),
        ),
    ));
    assertSameValue(false, $unbound->paid, 'Missing environment in live mode must fail closed.');
    assertSameValue(0, $unbound->completionCalls, 'Missing environment in live mode must never call payment_complete().');

    // Non-paid cross-env event must not mutate status.
    $pending = new FakeOrder('100.00', 'USD', 603);
    $pending->update_meta_data('_paymos_environment', 'sandbox');
    $mapper->apply($pending, array(
        'event_id' => 'evt_om_np',
        'event_type' => 'invoice.cancelled',
        'data' => array('invoice_id' => 'inv_om_603', 'status' => 'cancelled', 'is_test' => true),
    ));
    assertSameValue('pending', $pending->get_status(), 'Cross-env non-paid event must not change order status.');
    assertSameValue(array(), $pending->statusUpdates, 'Cross-env non-paid event must perform zero transitions.');
    assertSameValue(array(), $pending->notes, 'Cross-env non-paid event must not add notes.');

    // Live order while active mode is sandbox -> held on-hold without payment_complete().
    paymos_reset_test_state();
    paymos_set_option(\PaymosWooCommerce\Config::OPTION_KEY, array('mode' => 'sandbox'));
    \PaymosWooCommerce\Config::reset_cache();

    $liveOrder = new FakeOrder('100.00', 'USD', 604);
    $liveOrder->update_meta_data('_paymos_environment', 'live');
    $liveOrder->update_meta_data('_paymos_invoice_amount', '100.00');
    $liveOrder->update_meta_data('_paymos_invoice_currency', 'USD');
    $mapper->apply($liveOrder, array(
        'event_id' => 'evt_om_live_sbx',
        'event_type' => 'invoice.paid',
        'data' => array(
            'invoice_id' => 'inv_om_604',
            'status' => 'paid',
            'is_test' => false,
            'order' => array('amount' => '100.00', 'currency' => 'USD'),
        ),
    ));
    assertSameValue(false, $liveOrder->paid, 'Live order must not auto-complete while active mode is sandbox.');
    assertSameValue('on-hold', $liveOrder->get_status(), 'Live order must be held on-hold while mode is sandbox.');
    assertSameValue(1, count($liveOrder->notes), 'Live-in-sandbox must add one review note.');
}
