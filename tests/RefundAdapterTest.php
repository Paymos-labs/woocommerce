<?php

declare(strict_types=1);

use Paymos\Client;
use Paymos\ClientConfig;
use Paymos\Http\HttpResponse;
use Paymos\Http\TransportInterface;
use Paymos\Plugin\EffectClaim;
use Paymos\Plugin\RefundIntent;
use Paymos\Plugin\RefundStates;
use Paymos\Plugin\VerifiedRefund;
use PaymosWooCommerce\Gateway;
use PaymosWooCommerce\RefundAdapter;
use PaymosWooCommerce\RefundIntentStore;

// Reuse the plugin's runner and platform stubs. These are service tests, not native certification.
require_once __DIR__ . '/run.php';

final class RefundDatabaseFixture extends FakeWpdb
{
    public $last_error = '';
    public $intents = array();
    public $engine = 'InnoDB';
    public $inTransaction = false;
    public $snapshot;
    public $loseProjectionCommit = false;
    public $failWrite = false;
    public $commands = array();
    public $failSchema = false;
    public $tableStatusMap = array();

    public function query($sql)
    {
        if (is_array($sql) && strpos($sql['query'], 'CREATE TABLE') === 0 && $this->failSchema) {
            $this->queries[] = $sql;
            return false;
        }
        return parent::query($sql);
    }


    public function get_row($sql, $output = null)
    {
        $this->last_error = '';
        $q = $sql['query']; $a = $sql['args'];
        if (strpos($q, 'SHOW TABLE STATUS') === 0) {
            $tableName = isset($a[0]) ? (string) $a[0] : '';
            if (array_key_exists($tableName, $this->tableStatusMap)) {
                return $this->tableStatusMap[$tableName];
            }
            return array('Engine' => $this->engine);
        }
        if (strpos($q, 'SELECT payload') !== 0) { return parent::get_row($sql, $output); }
        foreach ($this->intents as $row) {
            if (strpos($q, 'installation_id =') !== false) {
                if ($row['installation_id'] === $a[1] && $row['request_token'] === $a[2]) { return $row; }
            } elseif ($row[$a[1]] === $a[2]) { return $row; }
        }
        return null;
    }

    public function get_results($sql, $output = null)
    {
        $this->last_error = '';
        $q = $sql['query']; $a = $sql['args'];
        if (strpos($q, 'SHOW TABLE STATUS') === 0) { return array(array('Engine' => $this->engine)); }
        if (strpos($q, 'SELECT comment_ID') === 0) {
            $rows = array();
            foreach ($GLOBALS['refund_comments'] as $id => $note) {
                if ((string) $note->comment_post_ID === (string) $a[1] && strpos($note->comment_content, $a[3]) !== false) {
                    $rows[] = array('comment_ID' => $id);
                }
            }
            return $rows;
        }
        $rows = array_values(array_filter($this->intents, static function ($row) use ($q, $a) {
            return strpos($q, 'native_payment_key =') !== false ? $row['native_payment_key'] === $a[1]
                : $row['next_check'] <= $a[1] && strcmp($row['operation_id'], $a[2]) > 0;
        }));
        usort($rows, static function ($left, $right) { return strcmp($left['operation_id'], $right['operation_id']); });
        return isset($a[3]) ? array_slice($rows, 0, $a[3]) : $rows;
    }

    public function insert($table, array $data, array $format = array())
    {
        if ($table !== $this->prefix . 'paymos_refund_intents') { return parent::insert($table, $data, $format); }
        $this->insertSuppressObserved[] = $this->suppressErrors;
        if ($this->failWrite) { return false; }
        foreach ($this->intents as $old) {
            if ($old['operation_id'] === $data['operation_id'] || $old['external_order_id'] === $data['external_order_id']
                || ($old['installation_id'] === $data['installation_id'] && $old['request_token'] === $data['request_token'])) { return false; }
        }
        $this->intents[$data['operation_id']] = $data;
        return 1;
    }

    public function update($table, array $data, array $where, array $format = array(), array $whereFormat = array())
    {
        if ($table !== $this->prefix . 'paymos_refund_intents') { return parent::update($table, $data, $where, $format, $whereFormat); }
        if ($this->failWrite) { return false; }
        $row = $this->intents[$where['operation_id']] ?? null;
        if ($row === null || $row['version'] !== $where['version']) { return 0; }
        if (isset($data['withdrawal_id'])) {
            foreach ($this->intents as $other) {
                if ($other['operation_id'] !== $where['operation_id'] && $other['withdrawal_id'] === $data['withdrawal_id']) { return false; }
            }
        }
        $this->intents[$where['operation_id']] = array_replace($row, $data);
        return 1;
    }

    public function transactionCommand($command, $force)
    {
        assertSameValue(true, $force, 'Native transaction helper must be forced.');
        $this->last_error = '';
        $this->commands[] = $command;
        if ($command === 'start') {
            assertSameValue(false, $this->inTransaction, 'HTTP must never nest a native transaction.');
            $this->inTransaction = true;
            $this->snapshot = serialize(array($this->intents, $GLOBALS['paymos_test_wc_orders'], $GLOBALS['refund_comments'], $GLOBALS['refund_stock']));
        } elseif ($command === 'commit') {
            $this->inTransaction = false;
            $this->snapshot = null;
            if ($this->loseProjectionCommit && $GLOBALS['refund_native_writes'] > 0) {
                $this->loseProjectionCommit = false;
                $this->last_error = 'simulated_commit_ack_lost';
            }
        } elseif ($this->snapshot !== null) {
            list($this->intents, $GLOBALS['paymos_test_wc_orders'], $GLOBALS['refund_comments'], $GLOBALS['refund_stock']) = unserialize($this->snapshot);
            $this->snapshot = null;
            $this->inTransaction = false;
        }
    }
}

final class RefundOrderFixture extends FakeOrder
{
    public $refunds = array();
    public $refunded = '0';
    public $method = 'paymos';
    public $items = array();
    public $savedStatus = 'processing';
    private $pendingStatus;
    private $statusTransition;
    public function get_type() { return 'shop_order'; }
    public function get_payment_method() { return $this->method; }
    public function get_total_refunded() { return $this->refunded; }
    public function get_refunds() { return $this->refunds; }
    public function get_items($types = array()) { return $this->items; }
    public function get_status() { return $this->pendingStatus === null ? $this->savedStatus : $this->pendingStatus; }
    public function get_changes()
    {
        return $this->pendingStatus !== null && $this->pendingStatus !== $this->savedStatus
            ? array('status' => $this->pendingStatus) : array();
    }
    public function set_status($status, $note = '', $manual = false)
    {
        $status = preg_replace('/^wc-/', '', $status);
        if ($status !== $this->get_status()) { $this->statusTransition = $status; }
        $this->pendingStatus = $status;
    }
    public function update_status($status, $note = '', $manual = false)
    {
        $this->set_status($status, $note, $manual);
        $this->save();
        return true;
    }
    public function save()
    {
        try {
            do_action('woocommerce_before_order_object_save', $this, $this->get_data_store());
            $GLOBALS['refund_order_writes']++;
            $this->savedStatus = $this->get_status();
            $this->pendingStatus = null;
        } catch (Exception $error) {
            $this->add_order_note($error->getMessage());
        }
        $transition = $this->statusTransition;
        $this->statusTransition = null;
        if ($transition !== null) {
            $this->paid = in_array($transition, array('processing', 'completed'), true);
            do_action('woocommerce_order_status_' . $transition, $this->get_id(), $this);
        }
        return $this->get_id();
    }
    public function add_order_note($note, $customer = false)
    {
        $id = count($GLOBALS['refund_comments']) + 1;
        $GLOBALS['refund_comments'][$id] = (object) array('comment_post_ID' => $this->get_id(), 'comment_content' => $note);
        $this->notes[] = $note;
        assertSameValue(false, $customer, 'Overpayment note must not send customer notification.');
        return $id;
    }
}

final class RefundDocumentFixture
{
    private $id;
    private $parent;
    private $amount;
    private $currency;
    public $meta = array();
    public $changes = array();
    public function __construct($id, $parent, $amount, $currency) { $this->id = $id; $this->parent = $parent; $this->amount = $amount; $this->currency = $currency; }
    public function get_id() { return $this->id; }
    public function get_parent_id() { return $this->parent; }
    public function get_amount() { return $this->amount; }
    public function get_currency() { return $this->currency; }
    public function get_changes() { return $this->changes; }
    public function set_amount($amount) { $this->changes['amount'] = $amount; $this->amount = $amount; }
    public function set_currency($currency) { $this->changes['currency'] = $currency; $this->currency = $currency; }
    public function set_total($total) { $this->changes['total'] = $total; }
    public function set_parent_id($parent) { $this->changes['parent_id'] = $parent; $this->parent = $parent; }
    public function get_meta($key, $single = true) { return $this->meta[$key] ?? ''; }
    public function update_meta_data($key, $value) { $this->meta[$key] = $value; }
    public function get_data_store() { return new NativeOrderStoreFixture(); }
    public function read_meta_data($force = false) {}
    public function save()
    {
        try {
            do_action('woocommerce_before_order_refund_object_save', $this, $this->get_data_store());
            $GLOBALS['refund_document_saves']++;
            $this->changes = array();
            if (!$this->id) {
                $this->id = 1000 + ++$GLOBALS['refund_native_writes'];
                $GLOBALS['paymos_test_wc_orders'][] = $this;
            }
        } catch (Exception $error) {
            $GLOBALS['refund_save_errors'][] = $error->getMessage();
        }
        return $this->id;
    }
}

final class RefundItemFixture
{
    private $type;
    private $quantity;
    private $total;
    private $taxes;
    public function __construct($quantity = 2, $total = '100', array $taxes = array('total' => array()), $type = 'line_item')
    {
        $this->quantity = $quantity;
        $this->total = (string) $total;
        $this->taxes = $taxes;
        $this->type = (string) $type;
    }
    public function get_type() { return $this->type; }
    public function get_quantity() { return $this->quantity; }
    public function get_total() { return $this->total; }
    public function get_taxes() { return $this->taxes; }
}

final class RefundApiFixture implements TransportInterface
{
    public $requests = array();
    public $refunds = array();
    public $timeout = false;
    public $status = 'created';
    public $loseLockOnPost = false;
    public $replaceGet;
    public $requireCommittedIntent = false;
    public $invoiceFailure = null;
    public $invoice;

    public function __construct()
    {
        $this->invoice = array('invoice_id' => 'inv_123', 'project_id' => 'prj_123', 'is_test' => true, 'status' => 'paid_over',
            'order' => array('external_id' => 'wc_100', 'amount' => '100', 'currency' => 'USD'),
            'refund_summary' => array('can_refund_full' => true, 'can_refund_overpayment' => true,
                'full_refund_amount' => '120', 'overpayment_refund_amount' => '20'));
    }

    public function request($method, $url, array $headers, $body, $timeoutSeconds)
    {
        global $wpdb;
        assertSameValue(false, $wpdb->inTransaction, 'No provider HTTP inside DB transaction.');
        if ($this->requireCommittedIntent) { assertTrueValue(count($wpdb->intents) > 0, 'Committed intent precedes every operation HTTP call, including preflight GET.'); }
        $this->requests[] = array('method' => $method, 'url' => $url, 'body' => $body);
        if ($method === 'POST') {
            $payload = json_decode($body, true);
            assertSameValue(array('invoice_id', 'mode', 'external_order_id'), array_keys($payload), 'SDK mode-only wire contract.');
            $key = $payload['external_order_id'];
            $saved = (new RefundIntentStore())->findByExternalId($key);
            assertSameValue(RefundStates::UNKNOWN, $saved->cashState(), 'Unknown is durably committed before cash POST.');
            if (!isset($this->refunds[$key])) {
                $hasOver = count(array_filter($this->refunds, static function ($r) { return $r['mode'] === 'overpayment' && $r['status'] === 'completed'; })) > 0;
                $this->refunds[$key] = array('withdrawal_id' => 'wd_' . (count($this->refunds) + 1), 'invoice_id' => 'inv_123',
                    'project_id' => 'prj_123', 'is_test' => true, 'mode' => $payload['mode'], 'external_order_id' => $key,
                    'status' => $this->status, 'amount' => $payload['mode'] === 'overpayment' ? '20' : ($hasOver ? '100' : '120'),
                    'currency' => 'USDT', 'network' => 'Tron', 'first_sender' => 'TFirstSender', 'created_at' => time());
            }
            if ($this->loseLockOnPost) { $wpdb->connectionId = '2'; }
            if ($this->timeout) { throw new RuntimeException('simulated_response_lost_after_commit'); }
            $response = array('withdrawal_id' => $this->refunds[$key]['withdrawal_id']);
        } elseif (parse_url($url, PHP_URL_PATH) === '/v1/refunds') {
            $response = array('items' => array_values($this->refunds), 'next_cursor' => null);
        } elseif (strpos($url, '/v1/refunds/') !== false) {
            $response = null;
            foreach ($this->refunds as $refund) { if (substr($url, -strlen($refund['withdrawal_id'])) === $refund['withdrawal_id']) { $response = $refund; } }
            if ($this->replaceGet !== null) { $response = array_replace($response, $this->replaceGet); }
            if ($response === null) { return new HttpResponse(404, '{}', array()); }
        } else {
            if ($this->invoiceFailure instanceof \Throwable) { throw $this->invoiceFailure; }
            if (is_int($this->invoiceFailure)) { return new HttpResponse($this->invoiceFailure, '{}', array()); }
            $response = $this->invoice;
        }
        return new HttpResponse(200, json_encode($response), array('Cache-Control' => 'private, no-store'));
    }

    public function posts(): array { return array_values(array_filter($this->requests, static function ($r) { return $r['method'] === 'POST'; })); }
    public function setStatus($status, $mode = null)
    {
        foreach ($this->refunds as $key => $refund) { if ($mode === null || $refund['mode'] === $mode) { $this->refunds[$key]['status'] = $status; } }
    }
}

function wc_transaction_query($command, $force = false) { $GLOBALS['wpdb']->transactionCommand($command, $force); }
function wc_get_price_decimals() { return $GLOBALS['paymos_test_price_decimals'] ?? 2; }
function wp_generate_uuid4() { return sprintf('00000000-0000-4000-8000-%012d', ++$GLOBALS['refund_uuid']); }
function wp_create_nonce($action) { return 'fixture-nonce'; }
function wp_register_script($handle, $source, $dependencies = array(), $version = false, $footer = false) {}
function wp_enqueue_script($handle, $src = '', $deps = array(), $ver = false, $inFooter = false) { $GLOBALS['paymos_test_enqueued_scripts'][] = array('handle' => $handle, 'src' => $src); }
function wp_add_inline_script($handle, $script, $position = 'after') { $GLOBALS['refund_panel_scripts'][$handle] = $script; }
function wp_json_encode($value) { return json_encode($value); }
function esc_js($text) { return addslashes($text); }
function get_comment($id) { return $GLOBALS['refund_comments'][$id] ?? null; }

function WC()
{
    return new class {
        public $cart;
        public function __construct()
        {
            $this->cart = !empty($GLOBALS['paymos_test_wc_cart_null']) ? null : new class {
                public function empty_cart() { $GLOBALS['paymos_test_empty_cart_calls'] = ($GLOBALS['paymos_test_empty_cart_calls'] ?? 0) + 1; }
            };
        }
        public function mailer() { return $GLOBALS['refund_mailer']; }
    };
}

final class RefundMailFixture
{
    public $refund;
    public $calls = 0;
    public $outcome = true;
    public function get_emails() { return array('WC_Email_Customer_Refunded_Order' => $this); }
    public function trigger_full($orderId, $refundId)
    {
        $this->refund = wc_get_order($refundId);
        $operation = $this->refund->get_meta('_paymos_refund_operation_id');
        $intent = (new RefundIntentStore())->getIntent($operation);
        assertSameValue(false, $GLOBALS['wpdb']->inTransaction, 'Mail is outside native DB transaction.');
        assertSameValue('started', $intent->toArray()['effects']['customer_refund:1'], 'Started is committed before native mail trigger.');
        assertSameValue(true, RefundAdapter::emailEnabled(true, wc_get_order($orderId), $this), 'Exact module dispatch context permits this refund email.');
        $this->calls++;
        if ($this->outcome === 'crash') { throw new RuntimeException('simulated_smtp_ack_lost'); }
        if ($this->outcome !== null) { apply_filters('woocommerce_email_sent', $this->outcome, 'customer_refunded_order', $this); }
    }
}

final class RefundCallbackRequestFixture
{
    private $body;
    private $header;
    public function __construct(array $payload, $secret = 'whsec_test')
    {
        $this->body = json_encode($payload);
        $this->header = paymos_signed_header($secret, $this->body, time());
    }
    public function get_body() { return $this->body; }
    public function get_header($key) { return $this->header; }
    public function get_route() { return '/paymos/v1/webhook'; }
    public function get_method() { return 'POST'; }
}

function wc_create_refund($args)
{
    $args += array('refund_payment' => false, 'restock_items' => false, 'reason' => '', 'line_items' => array());
    $order = wc_get_order($args['order_id']);
    $refund = new RefundDocumentFixture(0, $order->get_id(), $args['amount'], $order->get_currency());
    // Early saves expose guards that only reject at the create-refund action.
    $refund->save();
    $refund->save();
    do_action('woocommerce_create_refund', $refund, $args);
    $refund->save();
    if ($args['refund_payment']) { $GLOBALS['refund_gateway_calls']++; }
    if ($order->get_payment_method() === 'paymos') {
        assertSameValue(false, $args['refund_payment'], 'Native projection must be offline.');
        assertSameValue(true, $GLOBALS['wpdb']->inTransaction, 'Native writes must share the module transaction.');
        assertTrueValue($refund->get_meta('_paymos_refund_operation_id') !== '', 'Authorized projection retains its CRUD marker.');
    }
    $order->refunds[] = $refund;
    $order->refunded = $args['amount'];
    if ($args['restock_items']) { $GLOBALS['refund_stock'] += 2; }
    if ($GLOBALS['refund_fail_native']) { throw new RuntimeException('simulated_native_write_failure'); }
    if ((float) $args['amount'] >= (float) $order->get_total()) { $order->update_status('refunded'); }
    return $refund;
}

function wc_order_fully_refunded($orderId)
{
    $order = wc_get_order($orderId);
    $remaining = (float) $order->get_total() - (float) $order->get_total_refunded();
    if ($remaining > 0) { wc_create_refund(array('order_id' => $orderId, 'amount' => (string) $remaining)); }
}

add_action('woocommerce_order_status_refunded', 'wc_order_fully_refunded');

function refund_setup(&$api = null, &$store = null, &$config = null): RefundAdapter
{
    paymos_reset_test_state();
    $GLOBALS['wpdb'] = new RefundDatabaseFixture();
    $GLOBALS['refund_comments'] = array();
    $GLOBALS['refund_native_writes'] = 0;
    $GLOBALS['refund_document_saves'] = 0;
    $GLOBALS['refund_order_writes'] = 0;
    $GLOBALS['refund_gateway_calls'] = 0;
    $GLOBALS['refund_save_errors'] = array();
    $GLOBALS['paymos_test_die_status'] = null;
    $GLOBALS['refund_stock'] = 8;
    $GLOBALS['refund_uuid'] = 0;
    $GLOBALS['refund_fail_native'] = false;
    $GLOBALS['refund_mailer'] = new RefundMailFixture();
    paymos_set_option('paymos_woocommerce_refund_installation', '11111111-1111-4111-8111-111111111111');
    paymos_set_option('woocommerce_customer_refunded_order_settings', array('enabled' => 'no'));
    $order = new RefundOrderFixture();
    $order->paid = true;
    $order->meta = array('_paymos_invoice_id' => 'inv_123', '_paymos_project_id' => 'prj_123', '_paymos_environment' => 'sandbox',
        '_paymos_external_order_id' => 'wc_100', '_paymos_invoice_amount' => '100', '_paymos_invoice_currency' => 'USD',
        '_paymos_applied_paid_invoice_id' => 'inv_123', '_paymos_last_status' => 'paid_over');
    $api = new RefundApiFixture();
    $store = new RefundIntentStore();
    $config = array('project_id' => 'prj_123', 'capabilities' => array('invoice_refunds_v1'), 'refund_contract_version' => 1, 'refunds_enabled' => true);
    $client = new Client(new ClientConfig('pk_test_key', 'sk_test_secret', 'https://api.paymos.test'), $api);
    return new RefundAdapter($store, static function ($environment) use ($client) {
        assertSameValue('sandbox', $environment, 'Use the saved environment.');
        return $client;
    }, static function () use (&$config) { return $config; });
}

function refund_full_input(): array
{
    return array('api_refund' => 'true', 'refund_amount' => '100.00', 'refunded_amount' => '0', 'refund_reason' => '', 'restock_refunded_items' => 'false');
}

function refund_assert_rejected(callable $action, $reason)
{
    try { $action(); } catch (RuntimeException $error) {
        assertSameValue($reason, $error->getMessage(), 'Precise refusal reason.');
        return;
    }
    throw new RuntimeException('Expected rejection: ' . $reason);
}

function refund_assert_native_refused(callable $action, RefundApiFixture $api)
{
    $refused = false;
    try { $action(); } catch (Throwable $error) {
        assertSameValue('Nothing was refunded. Open the order in WooCommerce admin and refund it there.',
            $error->getMessage(), 'Native refusals reuse the gateway refund message.');
        $refused = true;
    }
    assertSameValue(true, $refused, 'The native operation must stop.');
    assertSameValue(403, $GLOBALS['paymos_test_die_status'], 'The native operation must return an explicit refusal.');
    assertSameValue(array(), $api->requests, 'Refusal must precede provider HTTP.');
    assertSameValue(array(), $GLOBALS['paymos_test_http_requests'], 'Refusal must precede WordPress HTTP.');
    assertSameValue(0, $GLOBALS['refund_gateway_calls'], 'Refusal must precede gateway invocation.');
    assertSameValue(0, $GLOBALS['refund_native_writes'], 'No temporary refund may be inserted.');
    assertSameValue(0, $GLOBALS['refund_document_saves'], 'No refund may be saved.');
    assertSameValue(0, $GLOBALS['refund_order_writes'], 'The order must not be saved.');
    assertSameValue(array(), $GLOBALS['refund_comments'], 'No failure or transition note may be written.');
    assertSameValue(array(), $GLOBALS['wpdb']->intents, 'Native refusal must not create a Paymos intent.');
    assertSameValue(array(), wc_get_order(100)->get_refunds(), 'The order must retain its refund list.');
    assertSameValue('0', wc_get_order(100)->get_total_refunded(), 'The refunded total must stay unchanged.');
    assertSameValue('processing', wc_get_order(100)->savedStatus, 'The persisted status must stay paid.');
    assertSameValue(8, $GLOBALS['refund_stock'], 'Refusal must not restock.');
}

function refund_test_native_refund_api_refuses_offline_and_online_before_first_save()
{
    foreach (array(false, true) as $refundPayment) {
        foreach (array('10', '100') as $amount) {
            refund_setup($api);
            wc_get_order(100)->meta = array();
            refund_assert_native_refused(static function () use ($refundPayment, $amount) {
                wc_create_refund(array('order_id' => 100, 'amount' => $amount,
                    'refund_payment' => $refundPayment, 'restock_items' => true));
            }, $api);
        }
    }
}

function refund_test_native_refund_from_cron_and_direct_crud_is_refused()
{
    refund_setup($api);
    add_action('paymos_test_external_refund_cron', static function () {
        wc_create_refund(array('order_id' => 100, 'amount' => '100', 'refund_payment' => false));
    });
    refund_assert_native_refused(static function () { do_action('paymos_test_external_refund_cron'); }, $api);
    refund_setup($api);
    refund_assert_native_refused(static function () {
        $refund = new RefundDocumentFixture(0, 100, '100', 'USD');
        $refund->save();
    }, $api);
}

function refund_test_native_refund_api_and_crud_preserve_other_gateways()
{
    refund_setup($api);
    wc_get_order(100)->method = 'cod';
    $refund = wc_create_refund(array('order_id' => 100, 'amount' => '100', 'restock_items' => true));
    assertSameValue(1, $GLOBALS['refund_native_writes'], 'An offline refund for another gateway must still be created.');
    assertSameValue('refunded', wc_get_order(100)->savedStatus, 'A full offline refund still changes the order status.');
    assertSameValue('100', wc_get_order(100)->get_total_refunded(), 'Another gateway retains its refunded total.');
    assertSameValue('', $refund->get_meta('_paymos_refund_operation_id'), 'Another gateway must not receive a Paymos marker.');
    assertSameValue(10, $GLOBALS['refund_stock'], 'Another gateway retains requested restocking.');
    $direct = new RefundDocumentFixture(0, 100, '10', 'USD');
    $direct->save();
    assertSameValue(2, $GLOBALS['refund_native_writes'], 'Direct CRUD for another gateway must still save.');
    assertSameValue(array(), $api->requests, 'Other gateways must not contact Paymos.');
}

function refund_test_native_refunded_status_refuses_update_and_set_then_save()
{
    foreach (array('refunded', 'wc-refunded') as $status) {
        refund_setup($api);
        refund_assert_native_refused(static function () use ($status) { wc_get_order(100)->update_status($status); }, $api);
        refund_setup($api);
        refund_assert_native_refused(static function () use ($status) {
            $order = wc_get_order(100);
            $order->set_status($status);
            $order->save();
        }, $api);
    }
}

function refund_test_native_status_guard_preserves_other_gateways_and_paid_transitions()
{
    refund_setup($api);
    wc_get_order(100)->method = 'cod';
    wc_get_order(100)->update_status('refunded');
    assertSameValue('refunded', wc_get_order(100)->savedStatus, 'Another gateway retains its status transition.');
    assertSameValue(1, $GLOBALS['refund_native_writes'], 'The core status callback still creates another gateway refund.');
    assertSameValue('100', wc_get_order(100)->get_total_refunded(), 'The core callback retains its accounting effect.');
    assertSameValue(array(), $api->requests, 'Another gateway status must not contact Paymos.');
    refund_setup($api);
    wc_get_order(100)->update_status('completed');
    assertSameValue('completed', wc_get_order(100)->savedStatus, 'Paymos fulfillment transitions remain allowed.');
    assertSameValue(0, $GLOBALS['refund_native_writes'], 'Fulfillment must not create a refund.');
    assertSameValue(array(), $api->requests, 'Fulfillment must not contact Paymos.');
}

function refund_test_completed_projection_allows_status_and_does_not_leave_native_bypass_open()
{
    $adapter = refund_setup($api);
    $api->status = 'completed';
    $intent = $adapter->request('100', 'full', 'token_native_guards_01', refund_full_input());
    assertSameValue('applied', $intent->projectionState(), 'Verified Paymos completion must still project.');
    assertSameValue('refunded', wc_get_order(100)->savedStatus, 'Paymos completion must still persist the refunded status.');
    assertSameValue(1, $GLOBALS['refund_native_writes'], 'The core status callback must not duplicate the authorized document.');
    wc_get_order(100)->save();
    $adapter->reconcile($intent->operationId());
    assertSameValue(1, $GLOBALS['refund_native_writes'], 'Saving and reconciling a completed refund must remain idempotent.');
    refund_setup($api);
    refund_assert_native_refused(static function () {
        wc_create_refund(array('order_id' => 100, 'amount' => '100'));
    }, $api);
}

function refund_test_saved_intent_cron_can_complete_with_native_guards_enabled()
{
    $adapter = refund_setup($api, $store);
    $credentials = paymos_test_credentials();
    $credentials['sandbox']['project_id'] = 'prj_123';
    paymos_store_credentials($credentials);
    $intent = $adapter->request('100', 'full', 'token_guard_cron_full_01', refund_full_input());
    $GLOBALS['wpdb']->intents[$intent->operationId()]['next_check'] = 0;
    $api->setStatus('completed');
    $GLOBALS['paymos_test_remote_handler'] = static function ($url, array $args) use ($api) {
        $response = $api->request($args['method'], $url, $args['headers'], $args['body'], $args['timeout']);
        return array('response' => array('code' => $response->statusCode()),
            'body' => $response->body(), 'headers' => $response->headers());
    };
    do_action(RefundAdapter::HOOK);
    assertSameValue('applied', $store->getIntent($intent->operationId())->projectionState(), 'Cron must project a verified saved intent.');
    assertSameValue('refunded', wc_get_order(100)->savedStatus, 'Cron must retain its authorized status transition.');
    assertSameValue(1, $GLOBALS['refund_native_writes'], 'Cron must create exactly one native document.');
    assertSameValue(1, count($api->posts()), 'Cron must not repeat the accepted cash request.');
    assertSameValue(null, $GLOBALS['paymos_test_die_status'], 'Saved-intent cron must not enter the native refusal path.');
}

function refund_test_projection_context_cannot_authorize_another_paymos_order()
{
    $adapter = refund_setup($api);
    $order = wc_get_order(100);
    $other = new RefundOrderFixture('100', 'USD', 200);
    $GLOBALS['paymos_test_wc_orders'] = array($order, $other);
    $blocked = array();
    $callback = static function ($refund) use (&$blocked) {
        if ($refund->get_parent_id() !== 100) { return; }
        $before = $GLOBALS['refund_document_saves'];
        try {
            wc_create_refund(array('order_id' => 200, 'amount' => '100'));
        } catch (Error $error) {
            assertSameValue($before, $GLOBALS['refund_document_saves'], 'Another order must be refused before a refund save.');
            $blocked[] = 'refund';
        }
        try {
            wc_get_order(200)->update_status('refunded');
        } catch (Error $error) {
            assertSameValue('processing', wc_get_order(200)->savedStatus, 'Another order must be refused before its status save.');
            $blocked[] = 'status';
        }
    };
    add_action('woocommerce_before_order_refund_object_save', $callback, 1);
    try {
        $api->status = 'completed';
        $intent = $adapter->request('100', 'full', 'token_guard_scope_full_01', refund_full_input());
        assertSameValue('applied', $intent->projectionState(), 'The authorized order must still complete.');
        assertTrueValue(in_array('refund', $blocked, true) && in_array('status', $blocked, true), 'Both other-order native paths must be refused.');
        assertSameValue(array(), $other->get_refunds(), 'Another order must retain its refund list.');
        assertSameValue(1, $GLOBALS['refund_native_writes'], 'Only the authorized order may receive a refund.');
        assertSameValue(1, count($api->posts()), 'Other-order native calls must not initiate cash.');
    } finally {
        unset($GLOBALS['paymos_actions']['woocommerce_before_order_refund_object_save'][1]);
    }
}

function refund_test_ajax_permission_refusals_return_http_200_with_error_text()
{
    // managedAjax returns JSON 200 error for both capabilities.
    foreach (array('edit_shop_orders', 'edit_shop_order') as $capability) {
        refund_setup($api);
        $_POST = array('order_id' => 100);
        $GLOBALS['paymos_test_capabilities'][$capability] = false;
        RefundAdapter::managedAjax();
        assertSameValue(200, $GLOBALS['paymos_test_json_status'], 'managedAjax permission refusal reaches the success callback.');
        assertSameValue(array('success' => false, 'data' => array('error' => 'You do not have permission to refund this order.')),
            $GLOBALS['paymos_test_json_response'], 'managedAjax preserves the permission error envelope and text.');
        assertSameValue(0, count($api->requests), 'Permission refusal never reaches the provider.');
        assertSameValue(0, count($GLOBALS['wpdb']->intents), 'Permission refusal never creates an intent.');
    }

    // nativeAjax checks edit_shop_orders BEFORE wc_get_order() to avoid payment-method enumeration oracle:
    // returning early lets WC_AJAX::refund_line_items() reject Paymos and non-Paymos orders identically.
    refund_setup($api);
    $_POST = array('order_id' => 100);
    $GLOBALS['paymos_test_wc_get_order_calls'] = array();
    $GLOBALS['paymos_test_capabilities']['edit_shop_orders'] = false;
    RefundAdapter::nativeAjax();
    assertSameValue(null, $GLOBALS['paymos_test_json_response'], 'nativeAjax without edit_shop_orders delegates identically to WooCommerce.');
    assertSameValue(array(), $GLOBALS['paymos_test_wc_get_order_calls'], 'nativeAjax must not inspect order before capability check.');
    assertSameValue(0, count($api->requests), 'Permission refusal never reaches the provider.');
    assertSameValue(0, count($GLOBALS['wpdb']->intents), 'Permission refusal never creates an intent.');

    // Once edit_shop_orders passes on a CPT Paymos order, per-order edit_shop_order refusal returns HTTP 200 error.
    refund_setup($api);
    $_POST = array('order_id' => 100);
    $GLOBALS['paymos_test_capabilities']['edit_shop_order'] = false;
    RefundAdapter::nativeAjax();
    assertSameValue(200, $GLOBALS['paymos_test_json_status'], 'nativeAjax per-order permission refusal reaches the success callback.');
    assertSameValue(array('success' => false, 'data' => array('error' => 'You do not have permission to refund this order.')),
        $GLOBALS['paymos_test_json_response'], 'nativeAjax preserves the per-order permission error envelope and text.');
    assertSameValue(0, count($api->requests), 'Permission refusal never reaches the provider.');
    assertSameValue(0, count($GLOBALS['wpdb']->intents), 'Permission refusal never creates an intent.');
}

function refund_test_ajax_nonce_refusals_return_http_200_with_error_text()
{
    refund_setup($api);
    $_POST = array('order_id' => 100);
    $GLOBALS['paymos_test_ajax_nonce_valid'] = false;
    RefundAdapter::managedAjax();
    assertSameValue(200, $GLOBALS['paymos_test_json_status'], 'managedAjax nonce refusal reaches the success callback.');
    assertSameValue(array('success' => false, 'data' => array('error' => 'You do not have permission to refund this order.')),
        $GLOBALS['paymos_test_json_response'], 'managedAjax rejects an invalid nonce with an error envelope.');
    assertSameValue(0, count($api->requests), 'Nonce refusal never reaches the provider.');
    assertSameValue(0, count($GLOBALS['wpdb']->intents), 'Nonce refusal never creates an intent.');

    // nativeAjax checks nonce BEFORE wc_get_order() to eliminate payment-method enumeration oracle.
    foreach (array('paymos', 'cod') as $method) {
        refund_setup($api);
        wc_get_order(100)->method = $method;
        $_POST = array('order_id' => 100);
        $GLOBALS['paymos_test_wc_get_order_calls'] = array();
        $GLOBALS['paymos_test_ajax_nonce_valid'] = false;
        RefundAdapter::nativeAjax();
        assertSameValue(null, $GLOBALS['paymos_test_json_response'], 'nativeAjax nonce refusal is identical for ' . $method . ' orders.');
        assertSameValue(array(), $GLOBALS['paymos_test_wc_get_order_calls'], 'nativeAjax must not call wc_get_order on invalid nonce.');
        assertSameValue(0, count($api->requests), 'Nonce refusal never reaches the provider.');
        assertSameValue(0, count($GLOBALS['wpdb']->intents), 'Nonce refusal never creates an intent.');
    }
}

function refund_test_ajax_request_refusals_return_http_200_with_error_text()
{
    foreach (array('nativeAjax', 'managedAjax') as $handler) {
        refund_setup($api);
        $_POST = array('order_id' => 100, 'paymos_refund_token' => 'invalid');
        RefundAdapter::$handler();
        assertSameValue(200, $GLOBALS['paymos_test_json_status'], $handler . ' request refusal reaches the success callback.');
        assertSameValue(array('success' => false, 'data' => array('error' => 'The refund was not started. With Debug logging on, the reason is written to the WooCommerce logs.')),
            $GLOBALS['paymos_test_json_response'], $handler . ' preserves the request error envelope and text.');
        assertSameValue(0, count($api->requests), 'Invalid token never reaches the provider.');
        assertSameValue(0, count($GLOBALS['wpdb']->intents), 'Invalid token never creates an intent.');
    }
}

function refund_test_120_over20_then_full100_keeps_cash_and_accounting_separate()
{
    $adapter = refund_setup($api, $store);
    $api->status = 'completed';
    $over = $adapter->request('100', 'overpayment', 'token_overpayment_01', array());
    assertSameValue('applied', $over->projectionState(), 'Cash note projected.');
    $order = wc_get_order(100);
    assertSameValue(true, $order->is_paid(), 'Overpayment keeps order paid.');
    assertSameValue('0', $order->get_total_refunded(), 'Overpayment has no native refunded total.');
    assertSameValue(8, $GLOBALS['refund_stock'], 'Overpayment never restocks.');
    assertSameValue(1, count($GLOBALS['refund_comments']), 'One cash note.');
    $adapter->reconcile($over->operationId());
    assertSameValue(1, count($GLOBALS['refund_comments']), 'Replay reuses note.');
    $full = $adapter->request('100', 'full', 'token_full_refund_01', refund_full_input());
    assertSameValue('100', $full->observation()->principalDecimal(), 'Remaining server cash after over20.');
    assertSameValue('100', wc_get_order(100)->get_total_refunded(), 'Native full is original paid total.');
    assertSameValue(1, $GLOBALS['refund_native_writes'], 'Exactly one native financial document.');
    assertSameValue(2, count($api->refunds), 'One Withdrawal for each distinct mode intent.');
    assertSameValue('10000', $full->fullDraft()['amount_minor'], 'Native minor units preserved without FX.');
    $api->setStatus('failed', 'overpayment');
    $adapter->reconcile($over->operationId());
    assertSameValue('completed', $store->getIntent($full->operationId())->cashState(), 'Old mode callback cannot overwrite full state.');
    assertSameValue('native_review', $store->getIntent($over->operationId())->projectionState(), 'Old note retains rewind warning.');
    assertSameValue(1, count($GLOBALS['refund_comments']), 'Reorg keeps note history.');
}

function refund_test_pending_creates_no_native_document_and_fresh_get_completes_full()
{
    $adapter = refund_setup($api, $store);
    $api->requireCommittedIntent = true;
    $intent = $adapter->request('100', 'full', 'token_full_pending_01', refund_full_input());
    assertSameValue('created', $intent->cashState(), 'Accepted cash pending.');
    assertSameValue(0, $GLOBALS['refund_native_writes'], 'No premature financial success.');
    $api->setStatus('completed');
    $adapter->reconcile($intent->operationId());
    $adapter->reconcile($intent->operationId());
    assertSameValue(1, $GLOBALS['refund_native_writes'], 'Verified full cash completion projects once.');
    assertSameValue('120', $store->getIntent($intent->operationId())->observation()->principalDecimal(), 'Server full120 differs from native100.');
    assertSameValue('100', wc_get_order(100)->refunded, 'No crypto/native allocation.');
}

function refund_test_partial_manual_and_ambiguous_native_inputs_never_post()
{
    foreach (array('partial', 'manual', 'refunded', 'unpaid', 'snapshot', 'mapping', 'items') as $case) {
        $adapter = refund_setup($api);
        $input = refund_full_input();
        if ($case === 'partial') { $input['refund_amount'] = '50'; }
        if ($case === 'manual') { $input['api_refund'] = 'false'; }
        if ($case === 'refunded') { wc_get_order(100)->refunded = '1'; }
        if ($case === 'unpaid') { wc_get_order(100)->paid = false; }
        if ($case === 'snapshot') { wc_get_order(100)->set_total('101'); $input['refund_amount'] = '101'; }
        if ($case === 'mapping') { wc_get_order(100)->meta['_paymos_applied_paid_invoice_id'] = ''; }
        if ($case === 'items') { $input['line_item_qtys'] = '{"99":1}'; }
        $failed = false;
        try { $adapter->request('100', 'full', 'token_full_rejected_01', $input); } catch (RuntimeException $error) { $failed = true; }
        assertSameValue(true, $failed, 'Unsafe native input rejected: ' . $case);
        assertSameValue(0, count($api->posts()), 'No cash POST for ' . $case);
    }
}

function refund_test_capability_gate_and_nontransactional_tables_fail_before_http_post()
{
    $adapter = refund_setup($api, $store, $config);
    $config['capabilities'] = array();
    refund_assert_rejected(static function () use ($adapter) { $adapter->request('100', 'overpayment', 'token_over_rejected_01', array()); }, 'refund_reconnect_required');
    assertSameValue(0, count($api->posts()), 'Missing capability cannot send money.');
    $config['capabilities'] = array('invoice_refunds_v1');
    $config['refunds_enabled'] = true;
    $GLOBALS['wpdb']->engine = 'MyISAM';
    refund_assert_rejected(static function () use ($adapter) { $adapter->request('100', 'overpayment', 'token_over_rejected_01', array()); }, 'refund_transactional_tables_required');
    assertSameValue(0, count($api->posts()), 'Nontransactional storage cannot send money.');
}

function refund_test_unknown_replays_same_key_and_mode_even_after_new_gate_disabled()
{
    $adapter = refund_setup($api, $store, $config);
    $api->timeout = true;
    $intent = $adapter->request('100', 'full', 'token_full_unknown_01', refund_full_input());
    assertSameValue('unknown', $intent->cashState(), 'Lost response is unknown, never failed.');
    refund_assert_rejected(static function () use ($adapter) { $adapter->request('100', 'overpayment', 'token_full_unknown_01', array()); }, 'refund_request_conflict');
    refund_assert_rejected(static function () use ($adapter) { $adapter->request('100', 'full', 'token_new_conflict_01', refund_full_input()); }, 'refund_payment_has_unresolved_intent');
    $api->timeout = false;
    $api->setStatus('completed');
    $config['refunds_enabled'] = false;
    $recovered = $adapter->request('100', 'full', 'token_full_unknown_01', refund_full_input());
    assertSameValue($intent->operationId(), $recovered->operationId(), 'Same durable operation after response loss.');
    assertSameValue('applied', $recovered->projectionState(), 'Recovery survives new-create gate disable.');
    $bodies = array_column($api->posts(), 'body');
    assertSameValue(1, count(array_unique($bodies)), 'Every replay has exactly the original key and payload.');
    assertSameValue(1, count($api->refunds), 'No extra provider operation.');
}

function refund_test_write_failure_prevents_post_and_binding_is_write_once()
{
    $adapter = refund_setup($api, $store);
    $GLOBALS['wpdb']->failWrite = true;
    refund_assert_rejected(static function () use ($adapter) { $adapter->request('100', 'overpayment', 'token_over_failed_db_01', array()); }, 'refund_request_conflict');
    assertSameValue(0, count($api->posts()), 'Uncommitted intent never reaches POST.');
    $GLOBALS['wpdb']->failWrite = false;
    $intent = $adapter->request('100', 'overpayment', 'token_over_binding_01', array());
    $store->withPaymentLock('100', static function () use ($store, $intent) {
        assertSameValue('same', $store->bindWithdrawal($intent->operationId(), 'wd_1'), 'Binding replay.');
        assertSameValue('conflict', $store->bindWithdrawal($intent->operationId(), 'wd_foreign'), 'Write-once binding.');
    });
    assertSameValue('wd_1', $store->getIntent($intent->operationId())->withdrawalId(), 'Conflicting binding does not overwrite.');
    assertSameValue('native_review', $store->getIntent($intent->operationId())->projectionState(), 'Conflicting binding blocks projection.');
}

function refund_test_verified_get_rejects_changed_scope_money_and_recipient()
{
    foreach (array('amount' => '999', 'first_sender' => 'TSecondSender', 'network' => 'Ethereum', 'currency' => 'USDC',
        'mode' => 'full', 'project_id' => 'prj_foreign', 'invoice_id' => 'inv_foreign', 'external_order_id' => 'foreign', 'is_test' => false) as $field => $value) {
        $adapter = refund_setup($api, $store);
        $intent = $adapter->request('100', 'overpayment', 'token_over_pinned_01', array());
        $api->replaceGet = array($field => $value, 'status' => 'completed');
        $adapter->reconcile($intent->operationId());
        assertSameValue('native_review', $store->getIntent($intent->operationId())->projectionState(), 'GET mismatch reviews: ' . $field);
        assertSameValue(0, count($GLOBALS['refund_comments']), 'No cash projection on mismatched ' . $field);
    }
}

function refund_test_ton_raw_pin_accepts_friendly_same_account_and_rejects_another()
{
    require_once __DIR__ . '/CmsTonPinContract.php';
    refund_setup($api, $store);
    paymos_cms_ton_pin_contract($store, 'woocommerce', 'fixture-installation', '100');
}

function refund_test_crash_after_native_commit_recovers_marker_without_restock_or_document_replay()
{
    $adapter = refund_setup($api, $store);
    wc_get_order(100)->items = array(10 => new RefundItemFixture());
    $input = array_replace(refund_full_input(), array('restock_refunded_items' => 'true', 'line_item_qtys' => '{"10":2}', 'line_item_totals' => '{"10":"100"}'));
    $intent = $adapter->request('100', 'full', 'token_full_crash_01', $input);
    $api->setStatus('completed');
    $GLOBALS['wpdb']->loseProjectionCommit = true;
    $adapter->reconcile($intent->operationId());
    assertSameValue('native_review', $store->getIntent($intent->operationId())->projectionState(), 'Lost commit acknowledgement is review.');
    $adapter->reconcile($intent->operationId());
    assertSameValue('applied', $store->getIntent($intent->operationId())->projectionState(), 'Exact native marker recovers committed state.');
    assertSameValue(1, $GLOBALS['refund_native_writes'], 'Recovery never writes a second document.');
    assertSameValue(10, $GLOBALS['refund_stock'], 'Restock occurs once.');
    $api->setStatus('signed');
    $adapter->reconcile($intent->operationId());
    assertSameValue('native_review', $store->getIntent($intent->operationId())->projectionState(), 'Cash rewind retains review.');
    $api->setStatus('completed');
    $adapter->reconcile($intent->operationId());
    assertSameValue(1, $GLOBALS['refund_native_writes'], 'Recompletion reuses native document.');
    assertSameValue(10, $GLOBALS['refund_stock'], 'Recompletion never repeats stock effect.');
}

function refund_test_native_write_exception_rolls_back_document_and_stock()
{
    $adapter = refund_setup($api, $store);
    $intent = $adapter->request('100', 'full', 'token_full_rollback_01', refund_full_input());
    $api->setStatus('completed');
    $GLOBALS['refund_fail_native'] = true;
    $adapter->reconcile($intent->operationId());
    assertSameValue(0, count(wc_get_order(100)->get_refunds()), 'Exception rolls back native write.');
    assertSameValue('0', wc_get_order(100)->get_total_refunded(), 'Financial total rolled back.');
    assertSameValue('native_review', $store->getIntent($intent->operationId())->projectionState(), 'Unknown native result remains review.');
    $GLOBALS['refund_fail_native'] = false;
    $adapter->reconcile($intent->operationId());
    assertSameValue(1, count(wc_get_order(100)->get_refunds()), 'Safe absent marker recovers rollback.');
}

function refund_test_native_mutation_before_completion_requires_review()
{
    $adapter = refund_setup($api, $store);
    $intent = $adapter->request('100', 'full', 'token_full_changed_01', refund_full_input());
    wc_get_order(100)->refunded = '10';
    $api->setStatus('completed');
    $adapter->reconcile($intent->operationId());
    assertSameValue('native_review', $store->getIntent($intent->operationId())->projectionState(), 'Manual accounting change cannot be guessed.');
    assertSameValue(0, $GLOBALS['refund_native_writes'], 'No duplicate or partial financial projection.');
}

function refund_test_lost_order_lock_after_post_blocks_binding_and_native_mutations()
{
    $adapter = refund_setup($api, $store);
    $api->loseLockOnPost = true;
    $failed = false;
    try { $adapter->request('100', 'full', 'token_full_lostlock_01', refund_full_input()); } catch (RuntimeException $error) { $failed = true; }
    assertSameValue(true, $failed, 'Lost connection ownership must stop mutation after HTTP.');
    $saved = reset($GLOBALS['wpdb']->intents);
    assertSameValue(null, $saved['withdrawal_id'], 'No binding after lost mutex.');
    assertSameValue(0, $GLOBALS['refund_native_writes'], 'No native effect after lost mutex.');
}

function refund_test_effect_claim_commits_started_and_forbids_automatic_resend()
{
    $adapter = refund_setup($api, $store);
    $intent = $adapter->request('100', 'overpayment', 'token_over_effect_01', array());
    $store->withPaymentLock('100', static function () use ($store, $intent) {
        assertSameValue(EffectClaim::CLAIMED, $store->claimEffect($intent->operationId(), 'mail', 1)->kind(), 'First send attempt claimed.');
        assertSameValue(false, $GLOBALS['wpdb']->inTransaction, 'Started claim committed before caller sends.');
        assertSameValue(EffectClaim::ALREADY_STARTED, $store->claimEffect($intent->operationId(), 'mail', 1)->kind(), 'No automatic resend after crash.');
        $store->recordEffectOutcome($intent->operationId(), 'mail', 1, RefundStates::EFFECT_UNKNOWN);
        assertSameValue(EffectClaim::ALREADY_STARTED, $store->claimEffect($intent->operationId(), 'mail', 1)->kind(), 'Unknown remains at-most-once.');
        assertSameValue(EffectClaim::CLAIMED, $store->claimEffect($intent->operationId(), 'mail', 2)->kind(), 'Explicit new generation is separate from cash.');
    });
    assertSameValue(1, count($api->posts()), 'Effect generations do not create provider refunds.');
}

function refund_test_queued_native_mail_is_suppressed_only_for_marked_refund()
{
    $adapter = refund_setup($api);
    $api->status = 'completed';
    $intent = $adapter->request('100', 'full', 'token_full_email_01', refund_full_input());
    $refund = wc_get_order(100)->get_refunds()[0];
    assertSameValue(false, RefundAdapter::emailEnabled(true, wc_get_order(100), (object) array('refund' => $refund)), 'Queued Paymos mail suppressed outside module effect.');
    $unrelated = new RefundDocumentFixture(9999, 100, '5', 'USD');
    assertSameValue(true, RefundAdapter::emailEnabled(true, wc_get_order(100), (object) array('refund' => $unrelated)), 'Other gateway refund email remains enabled.');
    assertSameValue(true, RefundAdapter::emailEnabled(true, wc_get_order(100), (object) array()), 'Other email remains enabled.');
    assertSameValue('skipped', $intent->toArray()['effects']['customer_refund:1'], 'Saved disabled native mail default is honored.');
}

function refund_test_due_pagination_backoff_and_historical_fairness()
{
    $adapter = refund_setup($api, $store);
    $intent = $adapter->request('100', 'overpayment', 'token_over_due_01', array());
    $store->withPaymentLock('100', static function () use ($store, $intent) { $store->defer($intent->operationId()); });
    assertSameValue(0, count($store->listDue(new DateTimeImmutable('now'), 100, null)->items()), 'Backoff skips immediate poll.');
    $GLOBALS['wpdb']->intents[$intent->operationId()]['next_check'] = 0;
    $page = $store->listDue(new DateTimeImmutable('now'), 1, null);
    assertSameValue($intent->operationId(), $page->items()[0]->operationId(), 'Due intent appears.');
    assertSameValue($intent->operationId(), $page->nextCursor(), 'Cursor visits bounded batches.');
    assertSameValue(0, count($store->listDue(new DateTimeImmutable('now'), 1, $page->nextCursor())->items()), 'Page cursor does not repeat row.');
    $api->setStatus('completed');
    $adapter->reconcile($intent->operationId());
    $store->withPaymentLock('100', static function () use ($store, $intent) { $store->defer($intent->operationId()); });
    $row = $GLOBALS['wpdb']->intents[$intent->operationId()];
    assertTrueValue($row['next_check'] >= time() + 86399, 'Historical completed sweep is scheduled daily.');
}

function refund_test_standalone_gateway_entry_refuses_without_mutating_order()
{
    refund_setup($api);
    assertTrueValue((new Gateway())->process_refund(100, 100, '') instanceof WP_Error, 'Direct gateway call cannot invent durable context.');
    assertSameValue(0, count($api->posts()), 'No provider POST from direct gateway call.');
    assertSameValue(0, count(wc_get_order(100)->notes), 'No misleading manual refund note.');
}

function refund_test_decimal_minor_conversion_uses_strings_without_rounding()
{
    assertSameValue('9007199254740993123', RefundAdapter::minor('9007199254740993.123', 3), 'Precision beyond IEEE double survives.');
    assertSameValue('2500', RefundAdapter::minor('2500', 0), 'Zero-decimal currency.');
    refund_assert_rejected(static function () { RefundAdapter::minor('1.001', 2); }, 'refund_native_amount_invalid');
    refund_assert_rejected(static function () { RefundAdapter::minor('0', 2); }, 'refund_native_amount_invalid');
    refund_assert_rejected(static function () { RefundAdapter::minor('-1', 2); }, 'refund_native_amount_invalid');
}

function refund_callback_event(RefundIntent $intent, array $changes = array()): array
{
    return array('event_id' => 'evt_refund_test', 'event_type' => 'withdrawal.completed', 'version' => 1, 'occurred_at' => time(),
        'data' => array_replace(array('withdrawal_id' => $intent->withdrawalId() ?: 'wd_untrusted', 'invoice_id' => $intent->invoiceId(),
            'is_test' => true, 'external_order_id' => $intent->externalOrderId(),
            'mode' => $intent->mode(), 'status' => 'completed', 'amount' => '999999'), $changes));
}

function refund_callback_credentials()
{
    paymos_store_credentials(array('sandbox' => array('api_key' => 'pk_test_key', 'api_secret' => 'sk_test_secret',
        'project_id' => 'prj_123', 'webhook_secret' => 'whsec_test', 'base_url' => 'https://api.paymos.io')));
}

function refund_test_scoped_callback_uses_get_and_ignores_callback_money_and_status()
{
    $adapter = refund_setup($api, $store);
    refund_callback_credentials();
    $intent = $adapter->request('100', 'overpayment', 'token_over_callback_01', array());
    $request = new RefundCallbackRequestFixture(refund_callback_event($intent));
    assertSameValue(200, $adapter->handleCallback($request)->get_status(), 'Signed matching scope accepted.');
    assertSameValue(0, count($GLOBALS['refund_comments']), 'Callback completed does not override authoritative created GET.');
    assertSameValue(200, $adapter->handleCallback($request)->get_status(), 'Committed event deduplicates.');
    $api->setStatus('completed');
    $event = refund_callback_event($intent);
    $event['event_id'] = 'evt_refund_completed';
    assertSameValue(200, $adapter->handleCallback(new RefundCallbackRequestFixture($event))->get_status(), 'Completed fresh GET projects note.');
    assertSameValue('20', $store->getIntent($intent->operationId())->observation()->principalDecimal(), 'Callback amount never becomes evidence.');
    assertSameValue(1, count($GLOBALS['refund_comments']), 'Verified overpayment creates one note.');
}

function refund_test_callback_scope_signature_and_environment_fail_closed()
{
    foreach (array('invoice_id' => 'inv_other', 'project_id' => 'prj_other', 'is_test' => false,
        'mode' => 'full', 'withdrawal_id' => 'wd_other') as $field => $value) {
        $adapter = refund_setup($api);
        refund_callback_credentials();
        $intent = $adapter->request('100', 'overpayment', 'token_over_scope_01', array());
        $before = count($api->requests);
        $request = new RefundCallbackRequestFixture(refund_callback_event($intent, array($field => $value)));
        assertSameValue(409, $adapter->handleCallback($request)->get_status(), 'Wrong callback scope is retryable: ' . $field);
        assertSameValue($before, count($api->requests), 'Scope rejected before scoped read.');
        assertSameValue(0, count($GLOBALS['refund_comments']), 'No native projection on wrong callback scope.');
    }
    $request = new RefundCallbackRequestFixture(refund_callback_event($intent), 'whsec_wrong');
    assertSameValue(401, $adapter->handleCallback($request)->get_status(), 'Wrong signature rejected.');
}

function refund_test_callback_before_binding_replays_independent_key_instead_of_adopting_event_id()
{
    $adapter = refund_setup($api, $store, $config);
    refund_callback_credentials();
    $api->timeout = true;
    $intent = $adapter->request('100', 'overpayment', 'token_over_earlycb_01', array());
    assertSameValue(null, $intent->withdrawalId(), 'Response loss leaves intent unbound.');
    $api->timeout = false;
    $api->setStatus('completed');
    $config['refunds_enabled'] = false;
    $request = new RefundCallbackRequestFixture(refund_callback_event($intent));
    assertSameValue(200, $adapter->handleCallback($request)->get_status(), 'Independent replay recovers binding.');
    assertSameValue('wd_1', $store->getIntent($intent->operationId())->withdrawalId(), 'Never binds callback wd_untrusted.');
    assertSameValue(1, count($api->refunds), 'Recovered one server Withdrawal.');
    assertSameValue(1, count($GLOBALS['refund_comments']), 'Verified GET projects recovered overpayment.');
}

function refund_test_cash_failed_or_cancelled_allows_only_a_new_explicit_token()
{
    foreach (array('failed', 'cancelled') as $state) {
        $adapter = refund_setup($api, $store);
        $api->status = $state;
        $old = $adapter->request('100', 'full', 'token_full_terminal_01', refund_full_input());
        $again = $adapter->request('100', 'full', 'token_full_terminal_01', refund_full_input());
        assertSameValue($old->operationId(), $again->operationId(), 'Same token preserves terminal intent.');
        assertSameValue(1, count($api->posts()), 'Terminal intent never automatically resubmits.');
        $api->status = 'created';
        $new = $adapter->request('100', 'full', 'token_full_terminal_02', refund_full_input());
        assertTrueValue($new->operationId() !== $old->operationId(), 'Explicit new token creates new immutable intent.');
        assertSameValue($state, $store->getIntent($old->operationId())->cashState(), 'Old terminal history unchanged.');
        assertSameValue(0, $GLOBALS['refund_native_writes'], 'No native refund on cash failure/cancellation/pending.');
    }
}

function refund_test_native_mail_sent_once_and_unknown_is_never_automatically_resent()
{
    foreach (array(true, false, null, 'crash') as $outcome) {
        $adapter = refund_setup($api, $store);
        paymos_set_option('woocommerce_customer_refunded_order_settings', array('enabled' => 'yes'));
        $GLOBALS['refund_mailer']->outcome = $outcome;
        $api->status = 'completed';
        $intent = $adapter->request('100', 'full', 'token_full_mail_once_01', refund_full_input());
        $adapter->reconcile($intent->operationId());
        assertSameValue(1, $GLOBALS['refund_mailer']->calls, 'One external send attempt even on lost acknowledgement.');
        $state = $store->getIntent($intent->operationId());
        assertSameValue($outcome === true ? 'delivered' : 'unknown', $state->toArray()['effects']['customer_refund:1'], 'Delivery only claimed with native send acknowledgement.');
        if ($outcome !== true) { assertSameValue('native_review', $state->projectionState(), 'Unknown mail outcome is visible review.'); }
        assertSameValue(1, count($api->posts()), 'Mail never creates a new cash request.');
        assertSameValue(1, $GLOBALS['refund_native_writes'], 'Mail retry never repeats financial projection.');
    }
}

function refund_test_lost_native_marker_blocks_second_financial_write()
{
    $adapter = refund_setup($api, $store);
    $api->status = 'completed';
    $intent = $adapter->request('100', 'full', 'token_full_missing_01', refund_full_input());
    wc_get_order(100)->refunds = array();
    wc_get_order(100)->refunded = '0';
    wc_get_order(100)->paid = true;
    $adapter->reconcile($intent->operationId());
    assertSameValue('native_review', $store->getIntent($intent->operationId())->projectionState(), 'Previously persisted projection cannot disappear silently.');
    assertSameValue(1, $GLOBALS['refund_native_writes'], 'Missing marker never authorizes a second document.');
}

function refund_test_shared_payment_mutex_rejects_concurrent_action_before_provider_http()
{
    $adapter = refund_setup($api);
    $lock = new \Paymos\Plugin\WordPressOrderLock('woocommerce', 100);
    assertSameValue(true, $lock->acquire(), 'First native payment owner acquires shared mutex.');
    try {
        refund_assert_rejected(static function () use ($adapter) {
            $adapter->request('100', 'full', 'token_full_concurrent_01', refund_full_input());
        }, 'refund_payment_busy');
        assertSameValue(0, count($api->requests), 'Busy payment does not reach provider HTTP.');
    } finally { $lock->release(); }
    $adapter->request('100', 'full', 'token_full_concurrent_01', refund_full_input());
    assertSameValue(1, count($api->posts()), 'Payment recovers after mutex release.');
}

function refund_test_same_token_payload_is_immutable_in_store_and_entry()
{
    $adapter = refund_setup($api, $store);
    $intent = $adapter->request('100', 'full', 'token_full_immutable_01', refund_full_input());
    $store->withPaymentLock('100', static function () use ($store, $intent) {
        $data = $intent->toArray();
        unset($data['external_order_id'], $data['payload_hash']);
        $data['operation_id'] = wp_generate_uuid4();
        $same = new RefundIntent($data);
        assertSameValue($intent->operationId(), $store->createIntent($same)->operationId(), 'Same token and immutable values returns existing operation.');
        $data['full_draft']['reason'] = 'changed merchant reason';
        refund_assert_rejected(static function () use ($store, $data) { $store->createIntent(new RefundIntent($data)); }, 'refund_request_conflict');
    });
    $input = array_replace(refund_full_input(), array('refund_reason' => 'changed merchant reason'));
    refund_assert_rejected(static function () use ($adapter, $input) { $adapter->request('100', 'full', 'token_full_immutable_01', $input); }, 'refund_full_native_input_required');
    assertSameValue(1, count($api->posts()), 'Changed saved draft never sends another cash POST.');
}

function refund_test_summary_disables_both_actions_for_unresolved_and_full_completed()
{
    $adapter = refund_setup($api, $store, $config);
    assertSameValue(true, $adapter->summary('100')['can_refund_overpayment'], 'Authoritative extra amount is initially available.');
    $intent = $adapter->request('100', 'full', 'token_full_summary_01', refund_full_input());
    $summary = $adapter->summary('100');
    assertSameValue(false, $summary['can_refund_full'], 'Unresolved intent disables full action.');
    assertSameValue(false, $summary['can_refund_overpayment'], 'Unresolved intent also disables overpayment action.');
    $api->setStatus('completed');
    $adapter->reconcile($intent->operationId());
    $summary = $adapter->summary('100');
    assertSameValue(false, $summary['can_refund_full'], 'Completed full disables full.');
    assertSameValue(false, $summary['can_refund_overpayment'], 'Completed full disables overpayment.');
    $posts = count($api->posts());
    refund_assert_rejected(static function () use ($adapter) { $adapter->request('100', 'overpayment', 'token_over_afterfull_01', array()); }, 'refund_original_full_paid_required');
    assertSameValue($posts, count($api->posts()), 'No cash request after native full completion.');
}

function refund_test_unresolved_over_24h_is_review_without_losing_unknown_key_recovery()
{
    $adapter = refund_setup($api, $store);
    $api->timeout = true;
    $intent = $adapter->request('100', 'overpayment', 'token_over_aged_01', array());
    $row = &$GLOBALS['wpdb']->intents[$intent->operationId()];
    $data = json_decode($row['payload'], true);
    $data['created_at'] = time() - 86401;
    $row['payload'] = json_encode($data);
    unset($row);
    $store->withPaymentLock('100', static function () use ($store, $intent) { $store->defer($intent->operationId()); });
    $aged = $store->getIntent($intent->operationId());
    assertSameValue('unknown', $aged->cashState(), 'Age does not convert unknown to definitive failed.');
    assertSameValue('native_review', $aged->projectionState(), 'Unresolved cash over 24 hours needs review.');
    $api->timeout = false;
    $adapter->reconcile($intent->operationId());
    assertSameValue('wd_1', $store->getIntent($intent->operationId())->withdrawalId(), 'Same-key recovery still learns the existing Withdrawal.');
    assertSameValue(1, count($api->refunds), 'No extra cash operation after age threshold.');
}

function refund_test_unbound_and_ordinary_withdrawal_callbacks_never_initiate_money()
{
    $adapter = refund_setup($api);
    refund_callback_credentials();
    $intent = $adapter->request('100', 'overpayment', 'token_over_orphan_01', array());
    $before = count($api->posts());
    $unbound = refund_callback_event($intent, array('external_order_id' => 'pmrf:unknown'));
    assertSameValue(409, $adapter->handleCallback(new RefundCallbackRequestFixture($unbound))->get_status(), 'Unbound cash needs review; callback is never adopted as a new refund intent.');
    $ordinary = refund_callback_event($intent);
    $ordinary['event_id'] = 'evt_ordinary';
    unset($ordinary['data']['invoice_id']);
    assertSameValue(200, $adapter->handleCallback(new RefundCallbackRequestFixture($ordinary))->get_status(), 'Ordinary merchant withdrawal is ignored.');
    assertSameValue($before, count($api->posts()), 'Unbound/ordinary events do not initiate money.');
}

function refund_test_cached_disabled_handshake_uses_authoritative_server_eligibility()
{
    $adapter = refund_setup($api, $store, $config);
    $config['refunds_enabled'] = false;
    assertSameValue(true, $adapter->summary('100')['can_refund_overpayment'], 'The server can enable refunds after connection without reconnect.');
    $intent = $adapter->request('100', 'overpayment', 'fresh-server-gate-001', array());
    assertSameValue('created', $intent->cashState(), 'Fresh server eligibility permits one new refund.');
    assertSameValue(1, count($api->posts()), 'One cash POST was made.');
    $adapter = refund_setup($api, $store, $config);
    $api->invoice['refund_summary']['can_refund_overpayment'] = false;
    $disabled = $adapter->request('100', 'overpayment', 'server-disabled-0001', array());
    assertSameValue('review', $disabled->cashState(), 'Fresh unavailable action remains a local review without starting cash.');
    assertSameValue('refund_server_not_eligible', $disabled->toArray()['review_reason'], 'The current server gate is the reason.');
    assertSameValue(0, count($api->posts()), 'A fresh disabled server summary prevents a new cash POST.');
}

function refund_external_wire(array $changes = array()): array
{
    return array_replace(array('type' => 'refund', 'withdrawal_id' => 'wd_external', 'invoice_id' => 'inv_123', 'project_id' => 'prj_123',
        'is_test' => true, 'mode' => 'overpayment', 'external_order_id' => 'dashboard-key', 'status' => 'completed',
        'amount' => '20', 'currency' => 'USDT', 'network' => 'Tron', 'first_sender' => 'TFirstSender'), $changes);
}

function refund_test_external_callback_records_cash_without_a_local_intent_or_provider_post()
{
    $adapter = refund_setup($api, $store);
    refund_callback_credentials();
    $wire = refund_external_wire();
    $api->refunds['dashboard-key'] = $wire;
    $event = array('event_id' => 'evt_external', 'event_type' => 'withdrawal.completed', 'version' => 1, 'occurred_at' => time(), 'data' => $wire);
    $request = new RefundCallbackRequestFixture($event);
    assertSameValue(200, $adapter->handleCallback($request)->get_status(), 'A verified dashboard refund is observed without a CMS intent.');
    assertSameValue(200, $adapter->handleCallback($request)->get_status(), 'Duplicate signed callback is idempotent.');
    assertSameValue(1, count($GLOBALS['refund_comments']), 'Exactly one cash-only note.');
    assertSameValue(array(), $GLOBALS['wpdb']->intents, 'No synthetic refund intent is invented.');
    assertSameValue(0, count($api->posts()), 'Callback processing cannot send cash.');
    assertSameValue('0', wc_get_order(100)->get_total_refunded(), 'External overpayment leaves native refunded total unchanged.');
    assertSameValue(8, $GLOBALS['refund_stock'], 'No stock effects.');
    $api->refunds['dashboard-key']['status'] = 'signed';
    $adapter->observeExternal($wire, 'sandbox');
    $rows = wc_get_order(100)->get_meta('_paymos_external_refunds', true);
    assertSameValue('cash_rewound', $rows['wd_external']['review_reason'], 'Fresh reorg read changes the cash state without changing the note.');
    $api->refunds['dashboard-key']['status'] = 'completed';
    $adapter->observeExternal($wire, 'sandbox');
    assertSameValue(1, count($GLOBALS['refund_comments']), 'Recompletion never duplicates a native note.');
}

function refund_test_external_discovery_recovers_a_missing_callback_and_full_requires_review()
{
    $adapter = refund_setup($api, $store, $config);
    $wire = refund_external_wire(array('mode' => 'full', 'amount' => '120'));
    $api->refunds['dashboard-key'] = $wire;
    $client = new Client(new ClientConfig('pk_test_key', 'sk_test_secret', 'https://api.paymos.test'), $api);
    $adapter = new RefundAdapter($store, static function () use ($client) { return $client; },
        static function ($environment) use ($config) { return $environment === 'sandbox' ? $config : array(); });
    assertSameValue(1, $adapter->discoverExternal(), 'The scoped list discovers cash even when no callback or local intent exists.');
    $rows = wc_get_order(100)->get_meta('_paymos_external_refunds', true);
    assertSameValue('refund_unbound_full_draft_missing', $rows['wd_external']['review_reason'], 'Native full draft cannot be guessed from external cash.');
    assertSameValue(false, $adapter->summary('100')['can_refund_full'], 'A full observation needing review blocks new native actions.');
    assertSameValue(0, count($GLOBALS['refund_comments']), 'Full observation does not make an overpayment note or financial refund.');
    assertSameValue(0, count($api->posts()), 'Discovery performs only signed reads.');
    $api->refunds['dashboard-key']['project_id'] = 'prj_foreign';
    try { $adapter->observeExternal($wire, 'sandbox'); } catch (\UnexpectedValueException $expected) { return; }
    throw new RuntimeException('Changed project must fail before a native write.');
}

function refund_test_ajax_malformed_modes_and_sanitized_tokens_never_start_cash()
{
    foreach (array(array('mode' => 'FULL'), array('mode' => 'overpayment<script>'), array('mode' => array('overpayment')),
        array('paymos_refund_token' => 'valid_token_123456<script>'), array('paymos_refund_token' => array('valid_token_123456'))) as $change) {
        refund_setup($api);
        $credentials = paymos_test_credentials();
        $credentials['sandbox']['project_id'] = 'prj_123';
        $credentials['sandbox'] += array('capabilities' => array('invoice_refunds_v1'), 'refund_contract_version' => 1, 'refunds_enabled' => true);
        paymos_test_connect_credentials($credentials);
        $GLOBALS['paymos_test_remote_handler'] = static function ($url, array $args) use ($api) {
            $response = $api->request($args['method'], $url, $args['headers'], $args['body'], $args['timeout']);
            return array('response' => array('code' => $response->statusCode()), 'body' => $response->body(), 'headers' => $response->headers());
        };
        $_POST = array_replace(array('order_id' => 100, 'mode' => 'overpayment', 'paymos_refund_token' => 'valid_refund_token_01'), $change);
        RefundAdapter::managedAjax();
        assertSameValue(0, count($api->posts()), 'Malformed controls cannot be converted into a valid new refund.');
        assertSameValue(0, count($GLOBALS['wpdb']->intents), 'Malformed controls never persist an intent.');
        assertSameValue(false, $GLOBALS['paymos_test_json_response']['success'], 'Invalid controls return the existing error envelope.');
    }
}

function refund_test_native_ajax_preserves_wire_fields_and_exact_saved_amount()
{
    paymos_test_connected_native_refund(array('capabilities' => array('invoice_refunds_v1'),
        'refund_contract_version' => 1, 'refunds_enabled' => true), $api);
    $before = $_POST;
    RefundAdapter::nativeAjax();
    assertSameValue($before, $_POST, 'Native transport values remain unchanged through validation.');
    assertSameValue(1, count($api->posts()), 'Retry keeps one accepted operation and cash POST.');
    $operationId = $GLOBALS['paymos_test_json_response']['paymos_refund']['operation_id'];
    $intent = (new RefundIntentStore())->getIntent($operationId);
    assertSameValue('100', $intent->fullDraft()['amount_decimal'], 'Native decimal total retains its exact meaning.');
    assertSameValue(0, $GLOBALS['refund_native_writes'], 'Pending cash never books an early native refund.');
}

function refund_test_schema_identifier_is_prepared_and_failed_creation_can_retry()
{
    refund_setup($api);
    unset($GLOBALS['paymos_test_options'][RefundIntentStore::SCHEMA_OPTION]);
    $db = $GLOBALS['wpdb'];
    $db->failSchema = true;
    try { RefundIntentStore::install(); throw new RuntimeException('Schema failure must not be accepted.'); }
    catch (RuntimeException $error) { assertSameValue('refund_schema_unavailable', $error->getMessage(), 'DDL refusal remains explicit.'); }
    assertSameValue('', get_option(RefundIntentStore::SCHEMA_OPTION, ''), 'A failed schema never marks installation ready.');
    $query = end($db->queries);
    assertTrueValue(is_array($query) && strpos($query['query'], 'CREATE TABLE IF NOT EXISTS %i') === 0,
        'Table identifiers use the real prepare boundary, never string interpolation.');
    assertSameValue(array('wp_paymos_refund_intents'), $query['args'], 'Only the canonical table identifier is substituted.');
    $db->failSchema = false;
    RefundIntentStore::install();
    assertSameValue('1', get_option(RefundIntentStore::SCHEMA_OPTION, ''), 'A later successful retry marks the existing schema ready.');
}

function refund_test_invoice_without_refund_summary_keeps_amounts_unknown_and_submits()
{
    $adapter = refund_setup($api, $store, $config);
    unset($api->invoice['refund_summary']);
    $api->invoice['status'] = 'paid_over';
    $api->invoice['payment'] = array('currency' => 'USDT', 'network' => 'Tron', 'paid' => '120', 'expected' => '100');
    $summary = $adapter->summary('100');
    assertSameValue(true, $summary['can_refund_full'], 'Paid-over invoice without refund_summary allows full refund.');
    assertSameValue(true, $summary['can_refund_overpayment'], 'Paid-over invoice without refund_summary allows overpayment refund.');
    assertSameValue(null, $summary['full_refund_amount'], 'Gross cannot establish the remaining full refund without the server summary.');
    assertSameValue(null, $summary['overpayment_refund_amount'], 'Gross must not be shown as the remaining overpayment refund.');
    $intent = $adapter->request('100', 'overpayment', 'no-summary-over-001', array());
    assertSameValue('created', $intent->cashState(), 'Overpayment refund succeeds when invoice omits refund_summary.');
    assertSameValue(1, count($api->posts()), 'POST /v1/refunds was called.');
}

function refund_test_panel_provides_uncertainty_label_for_unknown_refund_amounts()
{
    refund_setup($api);
    $GLOBALS['refund_panel_scripts'] = array();
    ob_start();
    try { RefundAdapter::panel(wc_get_order(100)); } finally { $html = ob_get_clean(); }
    assertTrueValue(strpos($html, 'paymos-refund-summary') !== false, 'The refund panel must render its summary surface.');
    $script = $GLOBALS['refund_panel_scripts']['paymos-woocommerce-refunds'];
    preg_match('/var p=(\{.*?\});/s', $script, $match);
    $settings = json_decode($match[1], true);
    assertSameValue('Calculated by Paymos before the refund is sent.', $settings['calculated'], 'Unknown refund amounts receive an explicit uncertainty label.');
    assertSameValue(array('full', 'overpayment'), array_keys($settings['tokens']), 'Both refund actions retain their durable request tokens.');
}

function refund_test_fallback_after_known_overpayment_refund_disables_repeat_but_keeps_full()
{
    foreach (array('local', 'external') as $origin) {
        $adapter = refund_setup($api, $store);
        $api->status = 'completed';
        if ($origin === 'local') {
            $intent = $adapter->request('100', 'overpayment', 'known-overpayment-local01', array());
            assertSameValue('applied', $intent->projectionState(), 'The known local overpayment must actually complete.');
        } else {
            $wire = refund_external_wire();
            $api->refunds['dashboard-key'] = $wire;
            $adapter->observeExternal($wire, 'sandbox');
            assertSameValue(0, count($api->posts()), 'Observing external completion must not submit cash.');
        }
        unset($api->invoice['refund_summary']);
        $summary = $adapter->summary('100');
        assertSameValue(false, $summary['can_refund_overpayment'], 'A known completed overpayment must not offer another fallback overpayment action.');
        assertSameValue(true, $summary['can_refund_full'], 'The original order can still receive a full refund.');
        assertSameValue(null, $summary['full_refund_amount'], 'Completed cash does not prove the exact remaining refund balance.');
        assertSameValue(null, $summary['overpayment_refund_amount'], 'Fallback must not invent remaining overpayment.');
        $api->invoice['refund_summary'] = array('can_refund_full' => true, 'can_refund_overpayment' => true,
            'full_refund_amount' => '103', 'overpayment_refund_amount' => '3');
        assertSameValue($api->invoice['refund_summary'], $adapter->summary('100'), 'Fresh server eligibility is authoritative even after a previous overpayment refund.');
        unset($api->invoice['refund_summary']);
        $full = $adapter->request('100', 'full', 'remaining-full-refund001', refund_full_input());
        assertSameValue('100', $full->observation()->principalDecimal(), 'The server still calculates and returns the remaining full amount.');
        assertSameValue('100', wc_get_order(100)->get_total_refunded(), 'Full native refund remains the original order total.');
    }
}

function refund_test_transient_preflight_preserves_retryable_intent_and_key()
{
    foreach (array(new RuntimeException('read timeout'), 503, 429) as $failure) {
        $adapter = refund_setup($api, $store);
        $api->invoiceFailure = $failure;
        $intent = $adapter->request('100', 'full', 'preflight-retry-token01', refund_full_input());
        assertSameValue('not_submitted', $intent->cashState(), 'Preflight read failure must be retryable.');
        assertSameValue('none', $intent->projectionState(), 'No native review for unavailable read.');
        assertSameValue(0, count($api->posts()), 'No cash POST before successful read.');
        $api->invoiceFailure = null;
        $recovered = $adapter->request('100', 'full', 'preflight-retry-token01', refund_full_input());
        assertSameValue('created', $recovered->cashState(), 'Same intent succeeds after API recovery.');
        assertSameValue($intent->externalOrderId(), $recovered->externalOrderId(), 'Recovery reuses original key.');
        assertSameValue($intent->operationId(), $recovered->operationId(), 'Recovery reuses saved operation.');
        assertSameValue(1, count($api->posts()), 'Only one cash POST after successful preflight.');
    }
    $adapter = refund_setup($api, $store);
    $api->invoiceFailure = 401;
    $intent = $adapter->request('100', 'full', 'preflight-denied-token01', refund_full_input());
    assertSameValue('review', $intent->cashState(), 'Definitive authorization refusal remains blocked.');
    assertSameValue(0, count($api->posts()), 'Denied preflight cannot send cash.');
}

function refund_test_real_wc_amount_only_payload_with_zero_line_items_and_localized_decimals()
{
    $locales = array(
        'de_DE' => array('dec' => ',', 'thou' => '.', 'total' => '1234.56', 'amount' => '1.234,56', 'refunded' => '0,00'),
        'es_ES' => array('dec' => ',', 'thou' => '.', 'total' => '100.00', 'amount' => '100,00', 'refunded' => '0,00'),
        'ru_RU' => array('dec' => ',', 'thou' => "\xc2\xa0", 'total' => '1234.50', 'amount' => "1\xc2\xa0234,50", 'refunded' => '0,00'),
        'tr_TR' => array('dec' => ',', 'thou' => '.', 'total' => '99.95', 'amount' => '99,95', 'refunded' => '0,00'),
        'en_US' => array('dec' => '.', 'thou' => ',', 'total' => '1234.56', 'amount' => '1,234.56', 'refunded' => '0.00'),
    );
    foreach ($locales as $locale => $spec) {
        $adapter = refund_setup($api, $store);
        $GLOBALS['paymos_test_decimal_separator'] = $spec['dec'];
        $GLOBALS['paymos_test_thousand_separator'] = $spec['thou'];
        $order = wc_get_order(100);
        $order->set_total($spec['total']);
        $order->meta['_paymos_invoice_amount'] = $spec['total'];
        $order->items = array(
            10 => new RefundItemFixture(2, $spec['total'], array('total' => array(1 => '')), 'line_item'),
            11 => new RefundItemFixture(1, '0', array('total' => array()), 'shipping'),
        );
        // Real WooCommerce meta-boxes-order.js payload when admin only enters #refund_amount:
        $input = array(
            'api_refund' => 'true',
            'refund_amount' => $spec['amount'],
            'refunded_amount' => $spec['refunded'],
            'refund_reason' => '',
            'restock_refunded_items' => 'false',
            'line_item_qtys' => '{"10":""}',
            'line_item_totals' => '{"10":0,"11":0}',
            'line_item_tax_totals' => '{"10":{"1":0},"11":{"1":0}}',
        );
        $intent = $adapter->request('100', 'full', 'token_locale_amt_' . $locale . '_01', $input);
        assertSameValue('created', $intent->cashState(), $locale . ': amount-only payload with zero line_item_totals must succeed.');
        assertSameValue(array(), $intent->fullDraft()['line_items'], $locale . ': zero line_item_totals must be treated as amount-only.');
        // Idempotent retry with exact same localized input must succeed without second POST.
        $retry = $adapter->request('100', 'full', 'token_locale_amt_' . $locale . '_01', $input);
        assertSameValue($intent->operationId(), $retry->operationId(), $locale . ': retry must reuse same intent.');
        assertSameValue(1, count($api->posts()), $locale . ': retry must not send a second POST.');
    }
}

function refund_test_real_wc_line_items_with_shipping_fee_and_tax_exempt_rows()
{
    $adapter = refund_setup($api, $store);
    $GLOBALS['paymos_test_decimal_separator'] = ',';
    $GLOBALS['paymos_test_thousand_separator'] = '.';
    $order = wc_get_order(100);
    $order->set_total('113.00');
    $order->meta['_paymos_invoice_amount'] = '113.00';
    $order->items = array(
        10 => new RefundItemFixture(2, '80.00', array('total' => array(1 => '16.00')), 'line_item'),
        11 => new RefundItemFixture(1, '10.00', array('total' => array(1 => '2.00')), 'shipping'),
        12 => new RefundItemFixture(1, '5.00', array('total' => array(1 => '')), 'fee'),
        13 => new RefundItemFixture(1, '0.00', array('total' => array()), 'shipping'),
    );
    // Real WC DOM: shipping (11, 13) and fee (12) have NO input.refund_order_item_qty!
    // Tax-exempt rows (12, 13) submit 0 for tax column 1.
    $input = array(
        'api_refund' => 'true',
        'refund_amount' => '113,00',
        'refunded_amount' => '0,00',
        'refund_reason' => 'Full return',
        'restock_refunded_items' => 'true',
        'line_item_qtys' => '{"10":"2"}',
        'line_item_totals' => '{"10":"80,00","11":"10,00","12":5,"13":0}',
        'line_item_tax_totals' => '{"10":{"1":"16,00"},"11":{"1":2},"12":{"1":0},"13":{"1":0}}',
    );
    $api->status = 'completed';
    $intent = $adapter->request('100', 'full', 'token_shipping_fee_tax_01', $input);
    assertSameValue('applied', $intent->projectionState(), 'Full refund with product+shipping+fee+tax-exempt rows must succeed.');
    assertSameValue(1, $GLOBALS['refund_native_writes'], 'Completed full refund projects once.');
    assertSameValue(10, $GLOBALS['refund_stock'], 'Restock runs for line items.');
    assertSameValue('2', $intent->fullDraft()['line_items'][10]['qty'], 'Product row keeps qty in draft.');
    assertSameValue(false, array_key_exists('qty', $intent->fullDraft()['line_items'][11]), 'Shipping row does not require qty.');
    assertSameValue(false, array_key_exists('qty', $intent->fullDraft()['line_items'][12]), 'Fee row does not require qty.');
    assertSameValue(array(1 => '16.00'), $intent->fullDraft()['line_items'][10]['refund_tax'], 'Non-zero product tax preserved.');
    assertSameValue(array(), $intent->fullDraft()['line_items'][12]['refund_tax'], 'Empty/zero fee tax omitted cleanly.');

    // Idempotent retry on same token must pass assertInput with real WC payload.
    $retry = $adapter->request('100', 'full', 'token_shipping_fee_tax_01', $input);
    assertSameValue($intent->operationId(), $retry->operationId(), 'Retry with shipping/fee/tax payload matches saved draft.');
}

function refund_test_real_wc_rejects_partial_garbage_and_foreign_tax_or_items()
{
    $makeOrder = static function () {
        $adapter = refund_setup($api, $store);
        $GLOBALS['paymos_test_decimal_separator'] = ',';
        $GLOBALS['paymos_test_thousand_separator'] = '.';
        $order = wc_get_order(100);
        $order->set_total('113.00');
        $order->meta['_paymos_invoice_amount'] = '113.00';
        $order->items = array(
            10 => new RefundItemFixture(2, '80.00', array('total' => array(1 => '16.00')), 'line_item'),
            11 => new RefundItemFixture(1, '10.00', array('total' => array(1 => '2.00')), 'shipping'),
            12 => new RefundItemFixture(1, '5.00', array('total' => array(1 => '')), 'fee'),
        );
        return array($adapter, $api);
    };

    $valid = array(
        'api_refund' => 'true',
        'refund_amount' => '113,00',
        'refunded_amount' => '0,00',
        'refund_reason' => '',
        'restock_refunded_items' => 'false',
        'line_item_qtys' => '{"10":2}',
        'line_item_totals' => '{"10":"80,00","11":"10,00","12":"5,00"}',
        'line_item_tax_totals' => '{"10":{"1":"16,00"},"11":{"1":"2,00"},"12":{"1":0}}',
    );

    $cases = array(
        'partial_product_qty' => array(array('line_item_qtys' => '{"10":1}'), 'refund_partial_draft_rejected'),
        'missing_product_qty' => array(array('line_item_qtys' => '{}'), 'refund_partial_draft_rejected'),
        'partial_shipping_total' => array(array('line_item_totals' => '{"10":"80,00","11":"5,00","12":"5,00"}'), 'refund_partial_draft_rejected'),
        'missing_fee_total' => array(array('line_item_totals' => '{"10":"80,00","11":"10,00"}'), 'refund_partial_draft_rejected'),
        'incomplete_nonzero_tax' => array(array('line_item_tax_totals' => '{"10":{"1":"10,00"},"11":{"1":"2,00"}}'), 'refund_partial_tax_rejected'),
        'omitted_nonzero_tax' => array(array('line_item_tax_totals' => '{"10":{},"11":{"1":"2,00"}}'), 'refund_partial_tax_rejected'),
        'foreign_nonzero_tax' => array(array('line_item_tax_totals' => '{"10":{"1":"16,00","99":"1,00"},"11":{"1":"2,00"}}'), 'refund_foreign_tax_rejected'),
        'foreign_item_total' => array(array('line_item_totals' => '{"10":"80,00","11":"10,00","12":"5,00","99":0}'), 'refund_foreign_items_rejected'),
        'garbage_refund_amount' => array(array('refund_amount' => '113,00abc'), 'refund_full_native_input_required'),
        'currency_symbol_amount' => array(array('refund_amount' => '€113,00'), 'refund_full_native_input_required'),
        'scientific_amount' => array(array('refund_amount' => '1.13e2'), 'refund_full_native_input_required'),
        'garbage_line_total' => array(array('line_item_totals' => '{"10":"80,00abc","11":"10,00","12":"5,00"}'), 'refund_native_items_invalid'),
        'garbage_refunded_amount' => array(array('refunded_amount' => '0abc'), 'refund_full_native_input_required'),
    );

    foreach ($cases as $name => $spec) {
        list($adapter, $api) = $makeOrder();
        $input = array_replace($valid, $spec[0]);
        refund_assert_rejected(static function () use ($adapter, $input, $name) {
            $adapter->request('100', 'full', 'token_reject_' . $name . '_01', $input);
        }, $spec[1]);
        assertSameValue(0, count($api->posts()), 'Rejected case ' . $name . ' must not send POST.');
    }

    // en_US store must reject ambiguous comma decimal "100,00".
    $adapter = refund_setup($api);
    $GLOBALS['paymos_test_decimal_separator'] = '.';
    $GLOBALS['paymos_test_thousand_separator'] = ',';
    refund_assert_rejected(static function () use ($adapter) {
        $adapter->request('100', 'full', 'token_en_comma_reject_01', array_replace(refund_full_input(), array('refund_amount' => '100,00')));
    }, 'refund_full_native_input_required');
    assertSameValue(0, count($api->posts()), 'en_US store must reject comma-formatted 100,00.');
}

function refund_test_hpos_capability_allows_edit_shop_orders_without_post_row_pre_10_7()
{
    foreach (array(false, 'shop_order_placehold') as $postType) {
        refund_setup($api);
        $GLOBALS['paymos_test_post_types'][100] = $postType;
        $GLOBALS['paymos_test_capabilities']['edit_shop_orders'] = true;
        $GLOBALS['paymos_test_capabilities']['edit_shop_order'] = false;

        // Panel renders for HPOS order even when edit_shop_order resolves false on pre-10.7 WC.
        $GLOBALS['refund_panel_scripts'] = array();
        ob_start();
        try { RefundAdapter::panel(wc_get_order(100)); } finally { $html = ob_get_clean(); }
        assertTrueValue(strpos($html, 'paymos-refund-summary') !== false, 'HPOS pre-10.7 panel must render with edit_shop_orders.');

        // managedAjax passes capability check (reaches summary/token logic, not permission error).
        $_POST = array('order_id' => 100, 'paymos_refund_token' => 'bad');
        RefundAdapter::managedAjax();
        assertTrueValue($GLOBALS['paymos_test_json_response']['data']['error'] !== 'You do not have permission to refund this order.',
            'HPOS pre-10.7 managedAjax must not fail edit_shop_order when post row is absent.');
    }
}

function refund_test_guard_refund_save_allows_non_financial_resave_of_finalized_refund_only()
{
    $adapter = refund_setup($api);
    $api->status = 'completed';
    $intent = $adapter->request('100', 'full', 'token_resave_guard_01', refund_full_input());
    $refund = wc_get_order(100)->get_refunds()[0];

    // Non-financial metadata update / HPOS sync re-save on finalized Paymos refund must NOT wp_die(403).
    $beforeSaves = $GLOBALS['refund_document_saves'];
    $refund->update_meta_data('_hpos_sync_marker', 'synced');
    $refund->save();
    assertSameValue($beforeSaves + 1, $GLOBALS['refund_document_saves'], 'Non-financial re-save of finalized Paymos refund must succeed.');
    assertSameValue(null, $GLOBALS['paymos_test_die_status'], 'Non-financial re-save must not trigger wp_die.');

    // Financial mutation (amount, currency, total, parent_id) outside finalizing MUST still die 403.
    foreach (array('amount' => '50', 'currency' => 'EUR', 'total' => '-50', 'parent_id' => 100) as $field => $val) {
        $GLOBALS['paymos_test_die_status'] = null;
        $refund->changes = array($field => $val);
        $blocked = false;
        try {
            $refund->save();
        } catch (Error $error) {
            $blocked = true;
        }
        $refund->changes = array();
        assertSameValue(true, $blocked, 'Mutating financial field ' . $field . ' outside finalizing must be blocked.');
        assertSameValue(403, $GLOBALS['paymos_test_die_status'], 'Financial mutation must fail with 403.');
    }

    // Existing refund WITHOUT _paymos_refund_operation_id must still be blocked.
    $GLOBALS['paymos_test_die_status'] = null;
    $unmarked = new RefundDocumentFixture(999, 100, '10', 'USD');
    $blocked = false;
    try {
        $unmarked->save();
    } catch (Error $error) {
        $blocked = true;
    }
    assertSameValue(true, $blocked, 'Unmarked existing refund must still be blocked.');
    assertSameValue(403, $GLOBALS['paymos_test_die_status'], 'Unmarked existing refund must fail with 403.');
}

function refund_test_transactional_tables_skips_views_and_third_party_tables_but_rejects_myisam_core()
{
    $adapter = refund_setup($api, $store);
    // Optional tables missing or SQL VIEW must NOT block refunds.
    $GLOBALS['wpdb']->tableStatusMap = array(
        'wp_wc_order_stats' => null,
        'wp_wc_reserved_stock' => array('Engine' => null, 'Comment' => 'VIEW'),
    );
    $store->assertTransactionalTables();

    // Non-InnoDB core optional table (e.g., MyISAM wp_wc_order_stats) MUST reject.
    $GLOBALS['wpdb']->tableStatusMap = array(
        'wp_wc_order_stats' => array('Engine' => 'MyISAM', 'Comment' => ''),
    );
    refund_assert_rejected(static function () use ($store) {
        $store->assertTransactionalTables();
    }, 'refund_transactional_tables_required');

    // Non-InnoDB ActionScheduler table MUST reject.
    $GLOBALS['wpdb']->tableStatusMap = array(
        'wp_actionscheduler_actions' => array('Engine' => 'MyISAM', 'Comment' => ''),
    );
    refund_assert_rejected(static function () use ($store) {
        $store->assertTransactionalTables();
    }, 'refund_transactional_tables_required');
}

function refund_test_find_installs_schema_automatically_on_upgrade()
{
    refund_setup($api, $store);
    unset($GLOBALS['paymos_test_options'][RefundIntentStore::SCHEMA_OPTION]);
    $GLOBALS['wpdb']->queries = array();
    assertSameValue(null, $store->findByExternalId('pmrf:missing'), 'find() returns null cleanly after auto-installing schema.');
    assertSameValue('1', get_option(RefundIntentStore::SCHEMA_OPTION, ''), 'find() must install schema option when missing.');
    $created = array_filter($GLOBALS['wpdb']->queries, static function ($q) {
        return is_array($q) && strpos($q['query'], 'CREATE TABLE IF NOT EXISTS') === 0;
    });
    assertSameValue(1, count($created), 'find() must create refund intents table when upgrading before wp-admin.');
}

function refund_test_panel_renders_distinct_labels_fail_handlers_and_clean_asset_summary()
{
    $adapter = refund_setup($api);
    $adapter->request('100', 'full', 'token_panel_labels_01', refund_full_input());
    $GLOBALS['refund_panel_scripts'] = array();
    ob_start();
    try { RefundAdapter::panel(wc_get_order(100)); } finally { $html = ob_get_clean(); }

    assertTrueValue(strpos($html, '<dt>Operation ID</dt>') !== false, 'Panel must render distinct Operation ID label.');
    assertTrueValue(strpos($html, '<dt>Mode</dt>') !== false, 'Panel must render distinct Mode label.');
    assertTrueValue(strpos($html, '<dt>Cash status</dt>') !== false, 'Panel must render distinct Cash status label.');
    assertTrueValue(strpos($html, '<dt>Order status</dt>') !== false, 'Panel must render distinct Order status label.');
    assertTrueValue(strpos($html, '<dt>Order amount</dt>') !== false, 'Panel must render distinct Order amount label.');
    assertTrueValue(strpos($html, '<dt>Refund</dt>') === false, 'Panel must not repeat generic Refund label for known keys.');

    $script = $GLOBALS['refund_panel_scripts']['paymos-woocommerce-refunds'];
    assertSameValue(2, substr_count($script, '.fail('), 'Both $.post calls in refund panel must attach .fail() handlers.');
    assertTrueValue(strpos($script, 'full_refund_amount==null') !== false, 'Summary must treat undefined and null amounts equally via ==null.');
    assertTrueValue(strpos($script, 'overpayment_refund_amount==null') !== false, 'Overpayment summary must treat undefined and null via ==null.');
    assertTrueValue(strpos($script, '(a.currency&&a.network)') !== false, 'Asset suffix must only render slash when both currency and network exist.');
}

function refund_test_create_intent_suppresses_and_restores_wpdb_errors()
{
    $adapter = refund_setup($api, $store);
    $GLOBALS['wpdb']->suppressErrors = false;
    $GLOBALS['wpdb']->insertSuppressObserved = array();
    $adapter->request('100', 'overpayment', 'token_suppress_ok_01', array());
    assertSameValue(array(true), $GLOBALS['wpdb']->insertSuppressObserved, 'RefundIntentStore::createIntent must suppress wpdb errors during insert.');
    assertSameValue(false, $GLOBALS['wpdb']->suppressErrors, 'wpdb error suppression must be restored after insert.');

    $adapter = refund_setup($api, $store);
    $GLOBALS['wpdb']->suppressErrors = false;
    $GLOBALS['wpdb']->failWrite = true;
    $GLOBALS['wpdb']->insertSuppressObserved = array();
    refund_assert_rejected(static function () use ($adapter) {
        $adapter->request('100', 'overpayment', 'token_suppress_fail_01', array());
    }, 'refund_request_conflict');
    assertSameValue(array(true), $GLOBALS['wpdb']->insertSuppressObserved, 'Failed duplicate insert must still run under suppressed errors.');
    assertSameValue(false, $GLOBALS['wpdb']->suppressErrors, 'wpdb error suppression must be restored in finally after failure.');
}

function refund_test_foreign_refund_webhook_returns_200_ignored_commits_dedup_and_makes_zero_api_calls()
{
    $adapter = refund_setup($api, $store);
    paymos_store_credentials(array(
        'sandbox' => array('api_key' => 'pk_test_key', 'api_secret' => 'sk_test_secret',
            'project_id' => 'prj_123', 'webhook_secret' => 'whsec_test', 'base_url' => 'https://api.paymos.io'),
        'live' => array('api_key' => 'pk_live_key', 'api_secret' => 'sk_live_secret',
            'project_id' => 'prj_live_123', 'webhook_secret' => 'whsec_live', 'base_url' => 'https://api.paymos.io'),
    ));

    // 1. Foreign invoice_id on shared project -> HTTP 200 ignored, 0 API calls, dedup committed
    $foreignWire = refund_external_wire(array(
        'withdrawal_id' => 'wd_foreign_999',
        'invoice_id' => 'inv_foreign_999',
        'external_order_id' => 'foreign-store-refund-999',
        'mode' => 'full',
        'is_test' => true,
    ));
    $foreignEvent = array(
        'event_id' => 'evt_foreign_refund_wc_1',
        'event_type' => 'withdrawal.completed',
        'version' => 1,
        'occurred_at' => time(),
        'data' => $foreignWire,
    );
    $request = new RefundCallbackRequestFixture($foreignEvent, 'whsec_test');
    $first = $adapter->handleCallback($request);
    assertSameValue(200, $first->get_status(), 'R8-A4-02: foreign refund webhook must return HTTP 200.');
    assertSameValue(array('ok' => true, 'ignored' => true), $first->get_data(), 'R8-A4-02: foreign refund webhook must report ignored=true.');
    assertSameValue(array(), $api->requests, 'R8-A4-02: foreign refund webhook must make 0 API calls.');
    assertSameValue(array(), $GLOBALS['wpdb']->intents, 'R8-A4-02: foreign refund must not create refund intents.');
    assertSameValue(array(), $GLOBALS['refund_comments'], 'R8-A4-02: foreign refund must not write order notes.');
    assertSameValue('', wc_get_order(100)->get_meta('_paymos_external_refunds', true), 'R8-A4-02: foreign refund must not mutate local order external refund meta.');

    // Redelivery of the same foreign event_id proves deduplication was committed
    $second = $adapter->handleCallback($request);
    assertSameValue(200, $second->get_status(), 'R8-A4-02: duplicate foreign refund returns HTTP 200.');
    assertSameValue(array('ok' => true, 'duplicate' => true), $second->get_data(), 'R8-A4-02: committed foreign refund event deduplicates on replay.');
    assertSameValue(array(), $api->requests, 'R8-A4-02: replay must also make 0 API calls.');

    // 2. Same invoice_id as local sandbox order, but arriving on live environment -> ignored (no local live order)
    $liveCrossEvent = array(
        'event_id' => 'evt_foreign_refund_wc_live_env',
        'event_type' => 'withdrawal.completed',
        'version' => 1,
        'occurred_at' => time(),
        'data' => refund_external_wire(array(
            'withdrawal_id' => 'wd_live_foreign_123',
            'invoice_id' => 'inv_123',
            'project_id' => 'prj_live_123',
            'external_order_id' => 'other-live-store-key',
            'is_test' => false,
        )),
    );
    $liveRes = $adapter->handleCallback(new RefundCallbackRequestFixture($liveCrossEvent, 'whsec_live'));
    assertSameValue(200, $liveRes->get_status(), 'R8-A4-02: live refund with no matching local live order must return HTTP 200 ignored.');
    assertSameValue(array('ok' => true, 'ignored' => true), $liveRes->get_data(), 'R8-A4-02: cross-env non-local order must report ignored=true.');
    assertSameValue(array(), $api->requests, 'R8-A4-02: non-local live refund must make 0 API calls.');

    // 3. Malformed / spoofed is_test mismatch (is_test=false signed with sandbox secret) still fails closed with HTTP 409 and 0 API calls
    $badIsTestEvent = array(
        'event_id' => 'evt_foreign_refund_wc_bad_istest',
        'event_type' => 'withdrawal.completed',
        'version' => 1,
        'occurred_at' => time(),
        'data' => refund_external_wire(array(
            'withdrawal_id' => 'wd_bad_istest',
            'invoice_id' => 'inv_foreign_999',
            'external_order_id' => 'bad-istest-key',
            'is_test' => false,
        )),
    );
    $badRes = $adapter->handleCallback(new RefundCallbackRequestFixture($badIsTestEvent, 'whsec_test'));
    assertSameValue(409, $badRes->get_status(), 'R8-A4-02: mismatched is_test must fail closed with HTTP 409.');
    assertSameValue(array(), $api->requests, 'R8-A4-02: mismatched is_test must make 0 API calls.');
}

function refund_test_r9_a5_01_local_order_lookup_honors_both_hpos_and_legacy_cpt_backends()
{
    foreach (array('hpos', 'cpt') as $backend) {
        $GLOBALS['paymos_cursor_backend'] = $backend;
        try {
            assertSameValue(
                $backend === 'hpos',
                \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled(),
                'OrderUtil stub must reflect active backend: ' . $backend
            );

            $adapter = refund_setup($api, $store);
            paymos_store_credentials(array(
                'sandbox' => array('api_key' => 'pk_test_key', 'api_secret' => 'sk_test_secret',
                    'project_id' => 'prj_123', 'webhook_secret' => 'whsec_test', 'base_url' => 'https://api.paymos.io'),
                'live' => array('api_key' => 'pk_live_key', 'api_secret' => 'sk_live_secret',
                    'project_id' => 'prj_live_123', 'webhook_secret' => 'whsec_live', 'base_url' => 'https://api.paymos.io'),
            ));

            if ($backend === 'cpt') {
                // Verify the test oracle itself faithfully reproduces WC_Order_Data_Store_CPT dropping raw meta_query.
                $rawCpt = wc_get_orders(array(
                    'limit' => 1,
                    'return' => 'ids',
                    'meta_query' => array(
                        array('key' => '_paymos_invoice_id', 'value' => 'inv_definitely_foreign', 'compare' => '='),
                    ),
                ));
                assertSameValue(array(100), $rawCpt, 'R9-A5-01 oracle: Legacy CPT stub must drop raw top-level meta_query.');
            }

            // 1. Foreign invoice_id on shared project -> HTTP 200 ignored, 0 API calls, dedup committed
            $GLOBALS['paymos_wc_get_orders_calls'] = array();
            $filtersBefore = count($GLOBALS['paymos_filters']['woocommerce_order_data_store_cpt_get_orders_query'] ?? array());
            $foreignEvent = array(
                'event_id' => 'evt_r9a501_foreign_' . $backend,
                'event_type' => 'withdrawal.completed',
                'version' => 1,
                'occurred_at' => time(),
                'data' => refund_external_wire(array(
                    'withdrawal_id' => 'wd_r9a501_foreign_' . $backend,
                    'invoice_id' => 'inv_foreign_r9a501',
                    'external_order_id' => 'other-store-' . $backend,
                    'mode' => 'full',
                    'is_test' => true,
                )),
            );
            $foreignReq = new RefundCallbackRequestFixture($foreignEvent, 'whsec_test');
            $res = $adapter->handleCallback($foreignReq);
            assertSameValue(200, $res->get_status(), 'R9-A5-01 (' . $backend . '): foreign refund must return HTTP 200.');
            assertSameValue(array('ok' => true, 'ignored' => true), $res->get_data(), 'R9-A5-01 (' . $backend . '): foreign refund must be ignored.');
            assertSameValue(array(), $api->requests, 'R9-A5-01 (' . $backend . '): foreign refund must make 0 API calls.');
            assertSameValue(
                $filtersBefore,
                count($GLOBALS['paymos_filters']['woocommerce_order_data_store_cpt_get_orders_query'] ?? array()),
                'R9-A5-01 (' . $backend . '): temporary CPT filter must be removed in finally.'
            );
            assertTrueValue(count($GLOBALS['paymos_wc_get_orders_calls']) === 1, 'R9-A5-01 (' . $backend . '): single wc_get_orders lookup.');
            $lastCall = $GLOBALS['paymos_wc_get_orders_calls'][0];
            if ($backend === 'cpt') {
                assertSameValue(false, array_key_exists('meta_query', $lastCall), 'R9-A5-01 (cpt): must NOT pass raw meta_query to wc_get_orders.');
                assertSameValue('inv_foreign_r9a501', $lastCall['paymos_lookup_invoice_id'] ?? null, 'R9-A5-01 (cpt): must pass paymos_lookup_invoice_id query var.');
                assertSameValue('sandbox', $lastCall['paymos_lookup_environment'] ?? null, 'R9-A5-01 (cpt): must pass paymos_lookup_environment query var.');
            } else {
                assertSameValue(true, array_key_exists('meta_query', $lastCall), 'R9-A5-01 (hpos): must keep meta_query on HPOS.');
            }

            // Replay proves dedup was committed
            $replay = $adapter->handleCallback($foreignReq);
            assertSameValue(200, $replay->get_status(), 'R9-A5-01 (' . $backend . '): replay returns 200.');
            assertSameValue(array('ok' => true, 'duplicate' => true), $replay->get_data(), 'R9-A5-01 (' . $backend . '): foreign event dedup committed.');
            assertSameValue(array(), $api->requests, 'R9-A5-01 (' . $backend . '): replay makes 0 API calls.');

            // 2. Same invoice_id as local sandbox order, but live environment -> ignored with 0 API calls
            $liveEvent = array(
                'event_id' => 'evt_r9a501_crossenv_' . $backend,
                'event_type' => 'withdrawal.completed',
                'version' => 1,
                'occurred_at' => time(),
                'data' => refund_external_wire(array(
                    'withdrawal_id' => 'wd_r9a501_live_' . $backend,
                    'invoice_id' => 'inv_123',
                    'project_id' => 'prj_live_123',
                    'external_order_id' => 'other-live-' . $backend,
                    'is_test' => false,
                )),
            );
            $liveRes = $adapter->handleCallback(new RefundCallbackRequestFixture($liveEvent, 'whsec_live'));
            assertSameValue(200, $liveRes->get_status(), 'R9-A5-01 (' . $backend . '): cross-env non-local order returns 200.');
            assertSameValue(array('ok' => true, 'ignored' => true), $liveRes->get_data(), 'R9-A5-01 (' . $backend . '): cross-env non-local order is ignored.');
            assertSameValue(array(), $api->requests, 'R9-A5-01 (' . $backend . '): cross-env non-local order makes 0 API calls.');

            // 3. Genuine local dashboard refund (inv_123 + sandbox) MUST still be found and observed on both HPOS and CPT
            $localWire = refund_external_wire(array(
                'withdrawal_id' => 'wd_r9a501_local_' . $backend,
                'external_order_id' => 'dashboard-key-' . $backend,
            ));
            $api->refunds['dashboard-key-' . $backend] = $localWire;
            $localEvent = array(
                'event_id' => 'evt_r9a501_local_' . $backend,
                'event_type' => 'withdrawal.completed',
                'version' => 1,
                'occurred_at' => time(),
                'data' => $localWire,
            );
            $localRes = $adapter->handleCallback(new RefundCallbackRequestFixture($localEvent, 'whsec_test'));
            assertSameValue(200, $localRes->get_status(), 'R9-A5-01 (' . $backend . '): local external refund returns 200.');
            assertSameValue(array('ok' => true), $localRes->get_data(), 'R9-A5-01 (' . $backend . '): local external refund is NOT ignored.');
            assertSameValue(1, count($GLOBALS['refund_comments']), 'R9-A5-01 (' . $backend . '): local external overpayment writes 1 cash note.');
            assertSameValue(
                $filtersBefore,
                count($GLOBALS['paymos_filters']['woocommerce_order_data_store_cpt_get_orders_query'] ?? array()),
                'R9-A5-01 (' . $backend . '): no CPT filter leak after local observation.'
            );
        } finally {
            unset($GLOBALS['paymos_cursor_backend']);
        }
    }
}

$refundCount = 0;
foreach (get_defined_functions()['user'] as $function) {
    if (strpos($function, 'refund_test_') !== 0) { continue; }
    $function();
    $refundCount++;
    echo "PASS {$function} (stub service oracle)\n";
}
echo "OK {$refundCount} refund service tests; native WordPress/WooCommerce not exercised\n";
