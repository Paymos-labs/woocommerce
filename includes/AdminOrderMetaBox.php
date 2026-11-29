<?php

declare(strict_types=1);

namespace PaymosWooCommerce;

defined('ABSPATH') || exit;

final class AdminOrderMetaBox
{
    public static function register($postType = '', $postOrOrderObject = null)
    {
        $screens = array('shop_order');

        if (function_exists('wc_get_page_screen_id')) {
            $screens[] = wc_get_page_screen_id('shop-order');
        }
        $screens = array_unique($screens);

        if ($postType !== '' && !in_array($postType, $screens, true)) {
            return;
        }

        $order = self::order($postOrOrderObject);
        if ($order && !self::shouldDisplay($order)) {
            return;
        }

        foreach ($screens as $screen) {
            add_meta_box(
                'paymos-payment',
                __('Paymos Payment', 'paymos-for-woocommerce'),
                array(__CLASS__, 'render'),
                $screen,
                'side',
                'high'
            );
        }
    }

    public static function render($postOrOrderObject)
    {
        $order = self::order($postOrOrderObject);
        if (!$order || !self::shouldDisplay($order)) {
            return;
        }

        $rows = array(
            __('Invoice ID', 'paymos-for-woocommerce') => self::meta($order, '_paymos_invoice_id'),
            __('External order ID', 'paymos-for-woocommerce') => self::meta($order, '_paymos_external_order_id'),
            __('Amount snapshot', 'paymos-for-woocommerce') => trim(self::meta($order, '_paymos_invoice_amount') . ' ' . self::meta($order, '_paymos_invoice_currency')),
            __('Last event', 'paymos-for-woocommerce') => self::meta($order, '_paymos_last_event_type'),
            __('Last event ID', 'paymos-for-woocommerce') => self::meta($order, '_paymos_last_event_id'),
            __('Last event at', 'paymos-for-woocommerce') => self::meta($order, '_paymos_last_event_at'),
            __('Last status', 'paymos-for-woocommerce') => self::meta($order, '_paymos_last_status'),
            __('Amount mismatch', 'paymos-for-woocommerce') => self::meta($order, '_paymos_amount_mismatch'),
        );

        $visibleRows = array_filter($rows, static function ($value) {
            return $value !== '';
        });

        if (count($visibleRows) > 0) {
            echo '<table class="widefat striped">';
            foreach ($visibleRows as $label => $value) {
                echo '<tr><th style="width:45%;">' . esc_html($label) . '</th><td><code>' . esc_html($value) . '</code></td></tr>';
            }
            echo '</table>';
        } else {
            echo '<p>' . esc_html__('Paymos order data is not available.', 'paymos-for-woocommerce') . '</p>';
        }

        $paymentUrl = self::meta($order, '_paymos_payment_url');
        if (CheckoutUrl::isTrusted($paymentUrl)) {
            echo '<p><a class="button button-secondary" target="_blank" rel="noopener noreferrer" href="' . esc_url($paymentUrl) . '">' . esc_html__('Open Paymos checkout', 'paymos-for-woocommerce') . '</a></p>';
        }
    }

    private static function shouldDisplay($order): bool
    {
        if (!is_object($order)) {
            return false;
        }
        if (method_exists($order, 'get_payment_method') && (string) $order->get_payment_method() === 'paymos') {
            return true;
        }
        return self::meta($order, '_paymos_invoice_id') !== '';
    }

    private static function order($postOrOrderObject)
    {
        if (is_object($postOrOrderObject) && method_exists($postOrOrderObject, 'get_id') && method_exists($postOrOrderObject, 'get_meta')) {
            return $postOrOrderObject;
        }

        if (is_object($postOrOrderObject) && isset($postOrOrderObject->ID) && function_exists('wc_get_order')) {
            return wc_get_order((int) $postOrOrderObject->ID);
        }

        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only order lookup on WooCommerce's nonce-protected admin screen.
        if (isset($_GET['id']) && is_scalar($_GET['id']) && function_exists('wc_get_order')) {
            $rawId = sanitize_text_field(wp_unslash((string) $_GET['id']));
            return wc_get_order(absint($rawId));
        }
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        return null;
    }

    private static function meta($order, $key)
    {
        if (!method_exists($order, 'get_meta')) {
            return '';
        }

        return (string) $order->get_meta($key, true);
    }
}
