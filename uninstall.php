<?php

defined('WP_UNINSTALL_PLUGIN') || exit;

$paymosCleanup = static function () {
    global $wpdb;
    foreach (array(
        'paymos_woocommerce_credentials_v1',
        'paymos_woocommerce_bootstrap_fingerprint',
        'woocommerce_paymos_settings',
        'paymos_woocommerce_connect_state_v1',
        'paymos_woocommerce_connect_receipt_v1',
        'paymos_woocommerce_event_schema',
        'paymos_woocommerce_reconcile_waiting_cursor',
        'paymos_woocommerce_reconcile_closed_cursor',
        'paymos_woocommerce_refund_cursor',
    ) as $option) {
        delete_option($option);
    }
    wp_unschedule_hook('paymos_reconcile_orders');
    wp_unschedule_hook('paymos_woocommerce_refunds_reconcile');
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Remove pre-v2 adapter-owned transient fallback rows during uninstall only.
    $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE option_name LIKE %s OR option_name LIKE %s', $wpdb->options, $wpdb->esc_like('_transient_paymos_evt_') . '%', $wpdb->esc_like('_transient_timeout_paymos_evt_') . '%'));
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Remove adapter-owned external refund discovery cursor options during uninstall only.
    $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE option_name LIKE %s', $wpdb->options, $wpdb->esc_like('paymos_wc_external_cursor_') . '%'));
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Remove only this adapter's runtime deduplication table, never order history.
    $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', $wpdb->prefix . 'paymos_webhook_events'));

    $paymosRefundTable = $wpdb->prefix . 'paymos_refund_intents';
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Check whether this adapter's refund intent table exists before deciding uninstall cleanup.
    $paymosRefundExists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($paymosRefundTable)));
    if (is_string($paymosRefundExists) && strcasecmp($paymosRefundExists, $paymosRefundTable) === 0) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Retain non-empty financial refund history; drop only when empty.
        $paymosRefundCount = $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i', $paymosRefundTable));
        if ($paymosRefundCount !== null && is_numeric($paymosRefundCount) && (int) $paymosRefundCount === 0) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Drop only an empty adapter-owned refund intent table during uninstall.
            $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', $paymosRefundTable));
            delete_option('paymos_woocommerce_refund_schema');
            delete_option('paymos_woocommerce_refund_installation');
        }
    } elseif ($paymosRefundExists === null && empty($wpdb->last_error)) {
        delete_option('paymos_woocommerce_refund_schema');
        delete_option('paymos_woocommerce_refund_installation');
    }
};
if (is_multisite()) {
    foreach (get_sites(array('fields' => 'ids', 'number' => 0, 'network_id' => null)) as $paymosBlogId) {
        switch_to_blog((int) $paymosBlogId);
        try {
            $paymosCleanup();
        } finally {
            restore_current_blog();
        }
    }
} else {
    $paymosCleanup();
}
unset($paymosCleanup, $paymosBlogId);
