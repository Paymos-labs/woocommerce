<?php
/**
 * Plugin Name: Paymos for WooCommerce
 * Plugin URI: https://paymos.io/docs/cms-woocommerce
 * Description: Accept stablecoin payments in WooCommerce through Paymos.
 * Version: 1.10.10
 * Author: Paymos
 * Author URI: https://paymos.io
 * License: GPL-2.0-or-later
 * Text Domain: paymos-for-woocommerce
 * Domain Path: /languages
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 8.0
 * WC tested up to: 11.4
 */

defined('ABSPATH') || exit;

define('PAYMOS_WC_PLUGIN_FILE', __FILE__);
define('PAYMOS_WC_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('PAYMOS_WC_PLUGIN_VERSION', '1.10.10');

require_once PAYMOS_WC_PLUGIN_DIR . 'includes/Autoloader.php';

PaymosWooCommerce\Autoloader::register();

// PAYMOS_BUNDLED_TRANSLATIONS_BEGIN
// Without this the bundled catalogues are never on WordPress's search path and the
// plugin's ~87 strings stay English whatever language the store runs in.
add_action('init', static function () {
    load_plugin_textdomain(
        'paymos-for-woocommerce',
        false,
        dirname(plugin_basename(PAYMOS_WC_PLUGIN_FILE)) . '/languages'
    );
}, -1);
// PAYMOS_BUNDLED_TRANSLATIONS_END

PaymosWooCommerce\ConnectController::register();
PaymosWooCommerce\RefundAdapter::register();

add_action('admin_init', static function () {
    try {
        PaymosWooCommerce\RefundIntentStore::install();
    } catch (\Throwable $error) {
        PaymosWooCommerce\Logger::error('Paymos refund schema upgrade failed: ' . $error->getMessage());
    }
});

add_action('before_woocommerce_init', static function () {
    if (class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
            'custom_order_tables',
            PAYMOS_WC_PLUGIN_FILE,
            true
        );
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
            'cart_checkout_blocks',
            PAYMOS_WC_PLUGIN_FILE,
            true
        );
    }
});

add_action('plugins_loaded', static function () {
    if (!class_exists('WC_Payment_Gateway')) {
        return;
    }

    add_filter('woocommerce_payment_gateways', static function ($methods) {
        $methods[] = PaymosWooCommerce\Gateway::class;
        return $methods;
    });
});

add_action('woocommerce_blocks_loaded', static function () {
    if (!class_exists('\Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType')) {
        return;
    }

    add_action('woocommerce_blocks_payment_method_type_registration', static function ($registry) {
        $registry->register(new PaymosWooCommerce\Blocks());
    });
});

add_action('add_meta_boxes', static function ($postType = '', $postOrOrderObject = null) {
    PaymosWooCommerce\AdminOrderMetaBox::register($postType, $postOrOrderObject);
}, 10, 2);

PaymosWooCommerce\StorefrontHooks::register();

add_action('rest_api_init', static function () {
    PaymosWooCommerce\WebhookController::register_routes();
});

add_filter('cron_schedules', array(PaymosWooCommerce\Reconciler::class, 'cron_schedules'));
add_action('init', array(PaymosWooCommerce\Reconciler::class, 'maybe_schedule'));
add_action(PaymosWooCommerce\Reconciler::HOOK, array(PaymosWooCommerce\Reconciler::class, 'run'));

register_deactivation_hook(PAYMOS_WC_PLUGIN_FILE, array(PaymosWooCommerce\Reconciler::class, 'unschedule'));
register_deactivation_hook(PAYMOS_WC_PLUGIN_FILE, array(PaymosWooCommerce\RefundAdapter::class, 'unschedule'));
register_activation_hook(PAYMOS_WC_PLUGIN_FILE, static function () {
    PaymosWooCommerce\EventStore::install();
    PaymosWooCommerce\RefundIntentStore::install();
});
