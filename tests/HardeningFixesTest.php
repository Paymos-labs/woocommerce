<?php

declare(strict_types=1);

use Paymos\Client;
use Paymos\ClientConfig;
use Paymos\Http\HttpResponse;
use Paymos\Http\MockTransport;
use PaymosWooCommerce\AdminOrderMetaBox;
use PaymosWooCommerce\Blocks;
use PaymosWooCommerce\Config;
use PaymosWooCommerce\ConnectController;
use PaymosWooCommerce\EventStore;
use PaymosWooCommerce\Gateway;
use PaymosWooCommerce\OrderMapper;
use PaymosWooCommerce\Reconciler;
use PaymosWooCommerce\RefundAdapter;
use PaymosWooCommerce\StorefrontHooks;
use PaymosWooCommerce\WebhookController;

function test_gateway_guards_empty_cart_on_order_pay_and_null_cart()
{
    // Normal checkout empties cart once.
    $order = new RenewableFakeOrder();
    paymos_renewal_setup($order, array(
        array('invoice_id' => 'inv_cart_1', 'status' => 'awaiting_client', 'payment_url' => 'https://checkout.paymos.io/inv_cart_1'),
    ), $sent);
    assertSameValue('success', (new Gateway())->process_payment(100)['result'], 'Normal checkout succeeds.');
    assertSameValue(1, $GLOBALS['paymos_test_empty_cart_calls'], 'Normal checkout empties cart.');

    // Paying an existing order via ?pay_for_order=true must NOT empty the customer's cart.
    $order2 = new RenewableFakeOrder();
    paymos_renewal_setup($order2, array(
        array('invoice_id' => 'inv_cart_2', 'status' => 'awaiting_client', 'payment_url' => 'https://checkout.paymos.io/inv_cart_2'),
    ), $sent);
    $_GET['pay_for_order'] = 'true';
    assertSameValue('success', (new Gateway())->process_payment(100)['result'], 'pay_for_order checkout succeeds.');
    assertSameValue(0, $GLOBALS['paymos_test_empty_cart_calls'], 'pay_for_order must not empty active cart.');

    // Paying an existing order on the order-pay endpoint must NOT empty cart.
    $order3 = new RenewableFakeOrder();
    paymos_renewal_setup($order3, array(
        array('invoice_id' => 'inv_cart_3', 'status' => 'awaiting_client', 'payment_url' => 'https://checkout.paymos.io/inv_cart_3'),
    ), $sent);
    $GLOBALS['paymos_test_wc_endpoints']['order-pay'] = true;
    assertSameValue('success', (new Gateway())->process_payment(100)['result'], 'order-pay endpoint checkout succeeds.');
    assertSameValue(0, $GLOBALS['paymos_test_empty_cart_calls'], 'order-pay endpoint must not empty active cart.');

    // Null WC()->cart (REST/CLI context) must not crash.
    $order4 = new RenewableFakeOrder();
    paymos_renewal_setup($order4, array(
        array('invoice_id' => 'inv_cart_4', 'status' => 'awaiting_client', 'payment_url' => 'https://checkout.paymos.io/inv_cart_4'),
    ), $sent);
    $GLOBALS['paymos_test_wc_cart_null'] = true;
    assertSameValue('success', (new Gateway())->process_payment(100)['result'], 'Null cart checkout must not crash.');
    assertSameValue(0, $GLOBALS['paymos_test_empty_cart_calls'], 'Null cart skips empty_cart safely.');
}

function test_uninstall_cleans_refund_cron_cursors_and_respects_refund_table_rows()
{
    global $wpdb;
    if (!defined('WP_UNINSTALL_PLUGIN')) {
        define('WP_UNINSTALL_PLUGIN', true);
    }

    // Case 1: Empty refund intents table -> dropped + schema & installation deleted + network_id => null passed.
    paymos_reset_test_state();
    $wpdb->refundTableExists = true;
    $wpdb->refundTableCount = 0;
    $seed = array(
        'paymos_woocommerce_credentials_v1' => 'secret',
        'paymos_woocommerce_refund_cursor' => 'op_1',
        'paymos_woocommerce_refund_schema' => '1',
        'paymos_woocommerce_refund_installation' => '11111111-1111-4111-8111-111111111111',
        'paymos_edd_credentials_v1' => 'keep',
    );
    $GLOBALS['paymos_multisite'] = true;
    $GLOBALS['paymos_blog_options'] = array(1 => $seed, 2 => $seed);
    $GLOBALS['paymos_current_blog'] = 0;
    require dirname(__DIR__) . '/uninstall.php';

    assertSameValue(array(array('fields' => 'ids', 'number' => 0, 'network_id' => null)), $GLOBALS['paymos_test_get_sites_args'], 'Multisite uninstall must pass network_id => null.');
    assertTrueValue(in_array('paymos_reconcile_orders', $GLOBALS['paymos_cleared_hooks'], true), 'Uninstall must unschedule order reconciler.');
    assertTrueValue(in_array('paymos_woocommerce_refunds_reconcile', $GLOBALS['paymos_cleared_hooks'], true), 'Uninstall must unschedule refund reconciler.');
    foreach (array(1, 2) as $blogId) {
        assertSameValue(array('paymos_edd_credentials_v1' => 'keep'), $GLOBALS['paymos_blog_options'][$blogId], 'Empty refund table uninstall deletes refund cursor, schema, and installation.');
    }
    $drops = array_map(static function ($q) { return $q['args'][0]; }, array_values(array_filter($wpdb->queries, static function ($q) {
        return is_array($q) && strpos($q['query'], 'DROP TABLE') === 0;
    })));
    assertSameValue(array('wp_paymos_webhook_events', 'wp_paymos_refund_intents', 'wp_2_paymos_webhook_events', 'wp_2_paymos_refund_intents'), $drops, 'Empty refund table is dropped per blog.');
    $cursorDeletes = array_values(array_filter($wpdb->queries, static function ($q) {
        return is_array($q) && strpos($q['query'], 'DELETE FROM %i WHERE option_name LIKE %s') === 0
            && isset($q['args'][1]) && strpos((string) $q['args'][1], 'paymos\_wc\_external\_cursor\_') === 0;
    }));
    assertSameValue(2, count($cursorDeletes), 'Dynamic external refund cursors are deleted per blog.');

    // Case 2: Non-empty refund intents table -> retained along with schema & installation, while secrets/cursors/cron are cleared.
    paymos_reset_test_state();
    $wpdb->refundTableExists = true;
    $wpdb->refundTableCount = 3;
    $GLOBALS['paymos_multisite'] = false;
    foreach ($seed as $k => $v) {
        paymos_set_option($k, $v);
    }
    require dirname(__DIR__) . '/uninstall.php';
    assertSameValue(false, array_key_exists('paymos_woocommerce_credentials_v1', $GLOBALS['paymos_test_options']), 'Secrets deleted even when refund rows exist.');
    assertSameValue(false, array_key_exists('paymos_woocommerce_refund_cursor', $GLOBALS['paymos_test_options']), 'Refund cursor deleted even when refund rows exist.');
    assertSameValue('1', $GLOBALS['paymos_test_options']['paymos_woocommerce_refund_schema'], 'Schema marker retained when refund history exists.');
    assertSameValue('11111111-1111-4111-8111-111111111111', $GLOBALS['paymos_test_options']['paymos_woocommerce_refund_installation'], 'Installation marker retained when refund history exists.');
    $dropsNonEmpty = array_map(static function ($q) { return $q['args'][0]; }, array_values(array_filter($wpdb->queries, static function ($q) {
        return is_array($q) && strpos($q['query'], 'DROP TABLE') === 0;
    })));
    assertSameValue(array('wp_paymos_webhook_events'), $dropsNonEmpty, 'Non-empty refund table must never be dropped.');
    unset($GLOBALS['paymos_blog_options'], $GLOBALS['paymos_current_blog'], $GLOBALS['paymos_blog_stack']);
}

function paymos_run_isolated_php(string $phpBody): string
{
    $descriptors = array(
        0 => array('pipe', 'r'),
        1 => array('pipe', 'w'),
        2 => array('pipe', 'w'),
    );
    $proc = proc_open(array(PHP_BINARY), $descriptors, $pipes);
    if (!is_resource($proc)) {
        throw new RuntimeException('Failed to spawn isolated PHP subprocess.');
    }
    fwrite($pipes[0], "<?php\n" . $phpBody);
    fclose($pipes[0]);
    $stdout = (string) stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $stderr = (string) stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    $exit = proc_close($proc);
    assertSameValue(0, $exit, 'Isolated PHP subprocess must exit 0. Stdout: ' . $stdout . ' Stderr: ' . $stderr);
    return trim($stdout);
}

function test_inactive_woocommerce_guards_and_503_webhook_in_isolated_php_process()
{
    $pluginDir = str_replace('\\', '/', dirname(__DIR__));
    $sdkSrc = str_replace('\\', '/', dirname(dirname(__DIR__)) . '/php-sdk/src');
    $script = sprintf(
        <<<'PHP'
define('ABSPATH', __DIR__);
define('PAYMOS_WC_PLUGIN_DIR', %s . '/');
define('PAYMOS_WC_PLUGIN_FILE', PAYMOS_WC_PLUGIN_DIR . 'paymos-woocommerce.php');
define('PAYMOS_WC_PLUGIN_VERSION', '1.0.0');
class WP_REST_Request { public function get_body() { return '{}'; } public function get_header($k) { return ''; } }
class WP_REST_Response { public $data; public $status; public function __construct($d, $s = 200) { $this->data = $d; $this->status = $s; } }
spl_autoload_register(static function ($class) {
    if (strncmp($class, 'Paymos\\', 7) === 0) {
        $file = %s . '/' . str_replace('\\', '/', substr($class, 7)) . '.php';
        if (is_file($file)) { require $file; }
    }
});
require PAYMOS_WC_PLUGIN_DIR . 'includes/Autoloader.php';
PaymosWooCommerce\Autoloader::register();
$res = PaymosWooCommerce\WebhookController::handle(new WP_REST_Request());
if ($res->status !== 503 || ($res->data['error'] ?? '') !== 'service_unavailable') { exit(11); }
$cbRes = (new PaymosWooCommerce\RefundAdapter())->handleCallback(new WP_REST_Request());
if ($cbRes->status !== 503 || ($cbRes->data['error'] ?? '') !== 'service_unavailable') { exit(12); }
PaymosWooCommerce\RefundAdapter::run();
PaymosWooCommerce\RefundAdapter::schedule();
PaymosWooCommerce\RefundAdapter::nativeAjax();
PaymosWooCommerce\RefundAdapter::managedAjax();
PaymosWooCommerce\RefundAdapter::guardRefundSave(new stdClass());
echo 'INACTIVE_WC_OK';
PHP
        ,
        var_export($pluginDir, true),
        var_export($sdkSrc, true)
    );
    assertSameValue('INACTIVE_WC_OK', paymos_run_isolated_php($script), 'All inactive WooCommerce guards must hold and return 503 on webhooks.');
}

function test_hpos_wc_10_7_enforces_edit_shop_order_in_isolated_php_process()
{
    $pluginDir = str_replace('\\', '/', dirname(__DIR__));
    $sdkSrc = str_replace('\\', '/', dirname(dirname(__DIR__)) . '/php-sdk/src');
    $script = sprintf(
        <<<'PHP'
define('ABSPATH', __DIR__);
define('WC_VERSION', '10.7.0');
define('PAYMOS_WC_PLUGIN_DIR', %s . '/');
define('PAYMOS_WC_PLUGIN_FILE', PAYMOS_WC_PLUGIN_DIR . 'paymos-woocommerce.php');
define('PAYMOS_WC_PLUGIN_VERSION', '1.0.0');
function current_user_can($cap, ...$args) { return $cap === 'edit_shop_orders'; }
function get_post_type($id = null) { return false; }
spl_autoload_register(static function ($class) {
    if (strncmp($class, 'Paymos\\', 7) === 0) {
        $file = %s . '/' . str_replace('\\', '/', substr($class, 7)) . '.php';
        if (is_file($file)) { require $file; }
    }
});
require PAYMOS_WC_PLUGIN_DIR . 'includes/Autoloader.php';
PaymosWooCommerce\Autoloader::register();
$ref = new ReflectionMethod(PaymosWooCommerce\RefundAdapter::class, 'canRefundOrder');
if (PHP_VERSION_ID < 80100) { $ref->setAccessible(true); }
if ($ref->invoke(null, 100) !== false) { exit(21); }
echo 'WC_10_7_CAP_OK';
PHP
        ,
        var_export($pluginDir, true),
        var_export($sdkSrc, true)
    );
    assertSameValue('WC_10_7_CAP_OK', paymos_run_isolated_php($script), 'WC >= 10.7 must still require per-order edit_shop_order capability.');
}

function test_cron_schedules_guard_non_array_and_avoid_early_gettext_before_init()
{
    paymos_reset_test_state();
    $GLOBALS['paymos_test_did_actions']['init'] = 0;
    $GLOBALS['paymos_test_gettext_calls'] = array();

    $rec = Reconciler::cron_schedules(null);
    $ref = RefundAdapter::cronSchedules('invalid');
    assertSameValue(600, $rec[Reconciler::INTERVAL]['interval'], 'Reconciler schedule must recover from non-array input.');
    assertSameValue('Every 10 minutes', $rec[Reconciler::INTERVAL]['display'], 'Reconciler pre-init display must remain readable.');
    assertSameValue(60, $ref['paymos_refund_minute']['interval'], 'RefundAdapter schedule must recover from non-array input.');
    assertSameValue('Every minute', $ref['paymos_refund_minute']['display'], 'RefundAdapter pre-init display must remain readable.');
    assertSameValue(array(), $GLOBALS['paymos_test_gettext_calls'], 'Cron schedules must not invoke __() before init.');

    $GLOBALS['paymos_test_did_actions']['init'] = 1;
    Reconciler::cron_schedules(array());
    RefundAdapter::cronSchedules(array());
    assertSameValue(2, count($GLOBALS['paymos_test_gettext_calls']), 'Cron schedules must translate once init has fired.');

    // Entry file must load bundled translations at priority <= 0 inside markers.
    $entry = (string) file_get_contents(dirname(__DIR__) . '/paymos-woocommerce.php');
    assertTrueValue(strpos($entry, '// PAYMOS_BUNDLED_TRANSLATIONS_BEGIN') !== false, 'Bundled translation begin marker intact.');
    assertTrueValue(strpos($entry, '// PAYMOS_BUNDLED_TRANSLATIONS_END') !== false, 'Bundled translation end marker intact.');
    assertTrueValue(preg_match('/add_action\s*\(\s*[\'"]init[\'"]\s*,\s*static function\s*\(\)\s*\{[^}]*load_plugin_textdomain[^}]*\}\s*,\s*(-1|0)\s*\)/s', $entry) === 1,
        'load_plugin_textdomain must be hooked at init priority 0 or -1.');
}

function test_event_store_suppresses_and_restores_wpdb_errors_on_duplicate_insert()
{
    global $wpdb;
    paymos_reset_test_state();
    $wpdb->suppressErrors = false;
    $wpdb->insertSuppressObserved = array();

    $first = new EventStore();
    assertSameValue(true, $first->remember('evt_suppress_1', 3600), 'First remember acquires.');
    assertSameValue(array(true), $wpdb->insertSuppressObserved, 'First insert runs with wpdb error suppression.');
    assertSameValue(false, $wpdb->suppressErrors, 'Suppression restored after first insert.');

    $second = new EventStore();
    assertSameValue(false, $second->remember('evt_suppress_1', 3600), 'Duplicate remember returns false.');
    assertSameValue(array(true, true), $wpdb->insertSuppressObserved, 'Duplicate insert runs with wpdb error suppression.');
    assertSameValue(false, $wpdb->suppressErrors, 'Suppression restored after duplicate insert.');
}

function test_version_headers_and_readmes_are_updated_to_wc_11_3()
{
    $pluginDir = dirname(__DIR__);
    $main = (string) file_get_contents($pluginDir . '/paymos-woocommerce.php');
    assertTrueValue(strpos($main, '* WC tested up to: 11.3') !== false, 'Main PHP header must declare WC tested up to: 11.3.');
    assertTrueValue(preg_match('/^\s*\*\s*Tested up to:/m', $main) === 0, 'WP Tested up to must stay out of main PHP header.');

    foreach (array('README.md', 'README.de.md', 'README.es.md', 'README.ru.md', 'README.tr.md', 'README.zh-CN.md') as $readme) {
        $text = (string) file_get_contents($pluginDir . '/' . $readme);
        assertTrueValue(strpos($text, '11.3') !== false, $readme . ' must mention WooCommerce 11.3.');
        assertTrueValue(strpos($text, '10.9') === false, $readme . ' must not keep stale WooCommerce 10.9.');
    }
}

function test_connect_controller_enqueues_assets_only_on_paymos_settings_section()
{
    paymos_reset_test_state();

    // Wrong hook suffix: must not enqueue.
    $_GET = array('tab' => 'checkout', 'section' => 'paymos');
    ConnectController::enqueue_assets('edit.php');
    assertSameValue(array(), $GLOBALS['paymos_test_enqueued_scripts'], 'Must not enqueue on unrelated admin pages.');

    if (!class_exists('WooCommerce')) {
        eval('class WooCommerce {}');
    }

    // Wrong tab / section: must not enqueue.
    $_GET = array('tab' => 'general', 'section' => 'paymos');
    ConnectController::enqueue_assets('woocommerce_page_wc-settings');
    $_GET = array('tab' => 'checkout', 'section' => 'bacs');
    ConnectController::enqueue_assets('woocommerce_page_wc-settings');
    assertSameValue(array(), $GLOBALS['paymos_test_enqueued_scripts'], 'Must not enqueue outside checkout/paymos section.');

    // Missing manage_woocommerce capability: must not enqueue.
    $_GET = array('tab' => 'checkout', 'section' => 'paymos');
    $GLOBALS['paymos_test_capabilities']['manage_woocommerce'] = false;
    ConnectController::enqueue_assets('woocommerce_page_wc-settings');
    assertSameValue(array(), $GLOBALS['paymos_test_enqueued_scripts'], 'Must not enqueue without manage_woocommerce.');

    // Exact Paymos WooCommerce settings section with capability: enqueues once.
    $GLOBALS['paymos_test_capabilities']['manage_woocommerce'] = true;
    ConnectController::enqueue_assets('woocommerce_page_wc-settings');
    assertSameValue(1, count($GLOBALS['paymos_test_enqueued_scripts']), 'Must enqueue connect.js on exact Paymos settings screen.');
    assertSameValue('paymos-woocommerce-connect', $GLOBALS['paymos_test_enqueued_scripts'][0]['handle'], 'Enqueued handle must match.');
    assertSameValue(true, isset($GLOBALS['paymos_test_localized_scripts']['paymos-woocommerce-connect']), 'Localized config must accompany script.');
}

function test_storefront_hooks_escapes_urls_safely_across_actions_thankyou_and_emails()
{
    paymos_reset_test_state();

    // my_orders_actions must use esc_url_raw (no &#038; entity encoding).
    $order = paymos_renewal_order_with_invoice('awaiting_client', time() + 600);
    $order->meta['_paymos_payment_url'] = 'https://checkout.paymos.io/i/123?a=1&b=2';
    $actions = StorefrontHooks::my_orders_actions(array('pay' => array('url' => '/pay')), $order);
    assertSameValue('https://checkout.paymos.io/i/123?a=1&b=2', $actions['paymos_pay']['url'], 'my_orders_actions must preserve raw query ampersands.');

    // Plain-text email must use esc_url_raw with https-only and no &#038;.
    $paidOrder = new FakeOrder('100.00', 'USD', 200);
    $paidOrder->meta['_paymos_tx_hash'] = '0xdeadbeef';
    $paidOrder->meta['_paymos_explorer_url'] = 'https://etherscan.io/tx/0xdeadbeef?tab=state&view=1';
    ob_start();
    try { StorefrontHooks::email_transaction($paidOrder, false, true, null); } finally { $plain = ob_get_clean(); }
    assertTrueValue(strpos($plain, 'https://etherscan.io/tx/0xdeadbeef?tab=state&view=1') !== false, 'Plain-text email must keep raw & in HTTPS explorer URL.');
    assertTrueValue(strpos($plain, '&#038;') === false, 'Plain-text email must not emit HTML entities.');

    // Disallowed schemes (javascript:, http:) must fall back to tx hash (never <a href="">) and be omitted in plain-text email.
    foreach (array('javascript:alert(1)', 'http://insecure.example/tx/0xdeadbeef') as $badUrl) {
        $paidOrder->meta['_paymos_explorer_url'] = $badUrl;

        ob_start();
        try { StorefrontHooks::thankyou(200); } finally { $thankyou = ob_get_clean(); }
        assertTrueValue(strpos($thankyou, '<a ') === false, 'Thank-you page must not render empty anchor for ' . $badUrl);
        assertTrueValue(strpos($thankyou, '<code>0xdeadbeef</code>') !== false, 'Thank-you page must fall back to tx hash for ' . $badUrl);

        ob_start();
        try { StorefrontHooks::email_transaction($paidOrder, false, false, null); } finally { $htmlEmail = ob_get_clean(); }
        assertTrueValue(strpos($htmlEmail, '<a ') === false, 'HTML email must not render empty anchor for ' . $badUrl);
        assertTrueValue(strpos($htmlEmail, '<code>0xdeadbeef</code>') !== false, 'HTML email must fall back to tx hash for ' . $badUrl);

        ob_start();
        try { StorefrontHooks::email_transaction($paidOrder, false, true, null); } finally { $plainBad = ob_get_clean(); }
        assertTrueValue(strpos($plainBad, 'View on explorer:') === false, 'Plain-text email must omit disallowed explorer scheme ' . $badUrl);
    }
}

function test_blocks_falls_back_on_empty_saved_strings_and_passes_languages_dir()
{
    paymos_reset_test_state();
    paymos_set_option(Config::OPTION_KEY, array('enabled' => 'yes', 'title' => '   ', 'description' => ''));
    Config::reset_cache();

    $blocks = new Blocks();
    $blocks->initialize();
    $data = $blocks->get_payment_method_data();
    assertSameValue('Pay with stablecoins', $data['title'], 'Whitespace title must fall back to default translated title.');
    assertTrueValue(strpos($data['description'], 'USDT or USDC') !== false, 'Empty description must fall back to default description.');

    paymos_set_option(Config::OPTION_KEY, array('enabled' => 'yes', 'title' => 'Custom Paymos', 'description' => 'Custom desc'));
    Config::reset_cache();
    $blocks->initialize();
    $custom = $blocks->get_payment_method_data();
    assertSameValue('Custom Paymos', $custom['title'], 'Non-empty custom title must be preserved.');
    assertSameValue('Custom desc', $custom['description'], 'Non-empty custom description must be preserved.');

    $handles = $blocks->get_payment_method_script_handles();
    assertSameValue(array('paymos-for-woocommerce-blocks'), $handles, 'Blocks script handle registered.');
    assertSameValue(
        PAYMOS_WC_PLUGIN_DIR . 'languages',
        $GLOBALS['paymos_test_script_translations']['paymos-for-woocommerce-blocks']['path'],
        'Blocks must pass plugin languages directory when it exists.'
    );
}

function test_throwable_catches_in_reconciler_and_webhook_cleanup()
{
    // Reconciler continues processing subsequent orders when one throws \Error (not \Exception).
    paymos_reset_test_state();
    $order1 = new FakeOrder('100.00', 'USD', 101);
    $order2 = new FakeOrder('100.00', 'USD', 102);
    foreach (array($order1, $order2) as $ord) {
        $ord->update_meta_data('_paymos_invoice_id', 'inv_' . $ord->get_id());
        $ord->update_meta_data('_paymos_external_order_id', 'wc_' . $ord->get_id());
        $ord->update_meta_data('_paymos_environment', 'sandbox');
        $ord->update_meta_data('_paymos_project_id', 'prj_123');
        $ord->update_meta_data('_paymos_invoice_amount', '100.00');
        $ord->update_meta_data('_paymos_invoice_currency', 'USD');
    }
    $GLOBALS['paymos_test_wc_orders'] = array($order1, $order2);

    $calls = 0;
    $count = Reconciler::reconcile_orders(array($order1, $order2), static function () use (&$calls) {
        $calls++;
        if ($calls === 1) {
            throw new \Error('simulated_type_error');
        }
        $transport = new MockTransport(array(new HttpResponse(200, json_encode(array(
            'invoice_id' => 'inv_102', 'project_id' => 'prj_123', 'is_test' => true, 'status' => 'paid',
            'order' => array('external_id' => 'wc_102', 'amount' => '100.00', 'currency' => 'USD'),
        )), array())));
        return new Client(new ClientConfig('pk_test_key', 'sk_test_secret', 'https://api.paymos.test'), $transport);
    });
    assertSameValue(1, $count, 'Second order must still reconcile after first order throws \\Error.');
    assertSameValue(false, $order1->paid, 'Errored order stays unpaid.');
    assertSameValue(true, $order2->paid, 'Subsequent order completes.');

    // WebhookController preserves 400 retryable response even if EventStore::release() throws \Error.
    paymos_reset_test_state();
    $GLOBALS['wpdb'] = new class extends FakeWpdb {
        public function delete($table, array $where, array $whereFormat = array())
        {
            throw new \Error('simulated_release_error');
        }
    };
    paymos_store_credentials(array('sandbox' => array(
        'api_key' => 'pk_test_key', 'api_secret' => 'sk_test_secret', 'project_id' => 'prj_123',
        'webhook_secret' => 'whsec_test', 'base_url' => 'https://api.paymos.io',
    )));
    $timestamp = time();
    $body = json_encode(array(
        'event_id' => 'evt_release_err', 'event_type' => 'invoice.paid', 'version' => 1, 'occurred_at' => $timestamp,
        'data' => array('invoice_id' => 'inv_missing', 'is_test' => true, 'status' => 'paid', 'order' => array('external_id' => 'wc_999')),
    ));
    $res = WebhookController::handle(new FakeRestRequest($body, array('x-webhook-signature' => paymos_signed_header('whsec_test', $body, $timestamp))));
    assertSameValue(400, $res->get_status(), 'Release \\Error must not crash WebhookController::handle().');
}

function test_connect_js_validates_https_verification_url()
{
    $js = (string) file_get_contents(dirname(__DIR__) . '/assets/js/connect.js');
    assertTrueValue(strpos($js, "new URL(url).protocol === 'https:'") !== false, 'connect.js must enforce https: protocol via URL parser.');
    assertTrueValue(strpos($js, 'isSafeHttpsUrl(verificationUrl)') !== false, 'connect.js must validate verification_url before tab.location.');
    assertTrueValue(strpos($js, 'isSafeHttpsUrl(url)') !== false, 'manualApproval must validate url before link.href.');
}

function test_admin_order_metabox_skips_non_paymos_orders_and_handles_array_get_id()
{
    paymos_reset_test_state();

    // Non-Paymos order without _paymos_invoice_id: skipped in both register() and render().
    $codOrder = new FakeOrder('50.00', 'USD', 301);
    $codOrder->method = 'cod';
    AdminOrderMetaBox::register('shop_order', $codOrder);
    assertSameValue(array(), $GLOBALS['paymos_test_meta_boxes'], 'Must not register metabox for non-Paymos order without invoice meta.');
    ob_start();
    try { AdminOrderMetaBox::render($codOrder); } finally { $emptyHtml = ob_get_clean(); }
    assertSameValue('', $emptyHtml, 'Must not render metabox for non-Paymos order without invoice meta.');

    // Non-Paymos order WITH historical _paymos_invoice_id: shown.
    $codOrder->meta['_paymos_invoice_id'] = 'inv_hist';
    AdminOrderMetaBox::register('shop_order', $codOrder);
    assertSameValue(1, count($GLOBALS['paymos_test_meta_boxes']), 'Order with _paymos_invoice_id meta must register metabox.');
    ob_start();
    try { AdminOrderMetaBox::render($codOrder); } finally { $histHtml = ob_get_clean(); }
    assertTrueValue(strpos($histHtml, 'inv_hist') !== false, 'Order with _paymos_invoice_id must render invoice details.');

    // Paymos order: shown.
    $GLOBALS['paymos_test_meta_boxes'] = array();
    $paymosOrder = new FakeOrder('100.00', 'USD', 302);
    $paymosOrder->meta['_paymos_invoice_id'] = 'inv_paymos';
    AdminOrderMetaBox::register('shop_order', $paymosOrder);
    assertSameValue(1, count($GLOBALS['paymos_test_meta_boxes']), 'Paymos order must register metabox.');

    // Non-scalar $_GET['id'] (array) must not trigger Array to string conversion warning.
    $_GET['id'] = array('302');
    ob_start();
    try { AdminOrderMetaBox::render(null); } finally { $arrayGetHtml = ob_get_clean(); }
    assertSameValue('', $arrayGetHtml, 'Array $_GET[id] must be safely ignored without warning.');
}

function test_order_mapper_does_not_duplicate_notes_on_status_transitions()
{
    $events = array(
        array('event_type' => 'invoice.confirming', 'data' => array('status' => 'confirming')),
        array('event_type' => 'invoice.underpaid_waiting', 'data' => array('status' => 'underpaid_waiting', 'payment' => array('remaining' => '5', 'currency' => 'USDT'))),
        array('event_type' => 'invoice.awaiting_payment', 'data' => array('status' => 'awaiting_payment', 'payment' => array('remaining' => '0'))),
        array('event_type' => 'invoice.underpaid', 'data' => array('status' => 'underpaid')),
        array('event_type' => 'invoice.expired', 'data' => array('status' => 'expired')),
    );
    foreach ($events as $event) {
        paymos_reset_test_state();
        $order = new FakeOrder();
        (new OrderMapper())->apply($order, $event);
        assertSameValue(1, count($order->statusUpdates), $event['event_type'] . ': exactly one status update.');
        assertSameValue('', $order->statusUpdates[0][1], $event['event_type'] . ': update_status must pass empty note to avoid duplicate notes.');
        assertSameValue(1, count($order->notes), $event['event_type'] . ': exactly one order note recorded.');
    }
}

function test_hygiene_pot_bugs_url_and_stray_logs_removed()
{
    $pluginDir = dirname(__DIR__);
    $pot = (string) file_get_contents($pluginDir . '/languages/paymos-for-woocommerce.pot');
    assertTrueValue(strpos($pot, 'https://wordpress.org/support/plugin/html') === false, 'POT must not keep placeholder bugs URL.');
    assertTrueValue(strpos($pot, 'Report-Msgid-Bugs-To: support@paymos.io') !== false, 'POT must point Report-Msgid-Bugs-To to support@paymos.io.');
    assertSameValue(false, file_exists($pluginDir . '/tests/r31-pending-red.log'), 'Stray r31-pending-red.log must be deleted.');
    assertSameValue(false, file_exists($pluginDir . '/tests/r31-results.log'), 'Stray r31-results.log must be deleted.');
}
