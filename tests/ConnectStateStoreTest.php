<?php

declare(strict_types=1);

use PaymosWooCommerce\ConnectStateStore;

function paymos_test_connect_state()
{
    return array(
        'device_code' => 'device-secret-code',
        'user_code' => 'ABCD-EFGH',
        'verification_url' => 'https://app.paymos.io/connect/cms/verify?user_code=ABCD-EFGH',
        'interval' => 5,
        'expires_in' => 600,
        'started_at' => time(),
    );
}

function test_connect_state_is_encrypted_and_round_trips()
{
    paymos_reset_test_state();
    ConnectStateStore::save(paymos_test_connect_state());

    $stored = (string) get_option(ConnectStateStore::OPTION_KEY, '');
    $loaded = ConnectStateStore::load();

    assertTrueValue($stored !== '', 'connect state must be persisted.');
    assertTrueValue(strpos($stored, 'device-secret-code') === false, 'device code must not be stored in plaintext.');
    assertSameValue('device-secret-code', $loaded['device_code'], 'valid encrypted connect state must round-trip.');
}

function test_expired_connect_state_is_deleted()
{
    paymos_reset_test_state();
    $state = paymos_test_connect_state();
    $state['started_at'] = time() - 601;
    ConnectStateStore::save($state);

    assertSameValue(array(), ConnectStateStore::load(), 'expired connect state must not be returned.');
    assertSameValue('', get_option(ConnectStateStore::OPTION_KEY, ''), 'expired connect state must be deleted.');
}

function test_tampered_connect_state_fails_closed()
{
    paymos_reset_test_state();
    ConnectStateStore::save(paymos_test_connect_state());
    $envelope = json_decode((string) get_option(ConnectStateStore::OPTION_KEY, ''), true);
    $envelope['ciphertext'] = base64_encode('tampered');
    update_option(ConnectStateStore::OPTION_KEY, json_encode($envelope), false);
    $threw = false;

    try {
        ConnectStateStore::load();
    } catch (RuntimeException $exception) {
        $threw = true;
    }

    assertTrueValue($threw, 'tampered connect state must not be accepted.');
}

function test_r31_connect_stale_poll_cannot_clear_or_install_credentials()
{
    foreach (array('connected', 'denied', 'transport') as $result) {
        paymos_reset_test_state();
        $original = paymos_test_credentials();
        paymos_store_credentials($original);
        $original = PaymosWooCommerce\CredentialStore::load();
        $flowA = ConnectStateStore::save(paymos_test_connect_state());
        $_POST['flow_id'] = $flowA;
        $flowB = '';
        $GLOBALS['paymos_test_remote_handler'] = static function ($url, $args) use ($result, &$flowB) {
            $stateB = paymos_test_connect_state();
            $stateB['device_code'] = 'device-B';
            $flowB = ConnectStateStore::save($stateB);
            if ($result === 'transport') { throw new RuntimeException('connection lost'); }
            if ($result === 'denied') {
                return array('response' => array('code' => 400), 'body' => '{"error":"access_denied"}', 'headers' => array());
            }
            $credentials = paymos_test_credentials();
            // A valid project ID: the replaced flow, not credential validation, must refuse it.
            $credentials['sandbox']['project_id'] = 'prj_stale';
            return array('response' => array('code' => 200), 'headers' => array(),
                'body' => json_encode(array('paymos_config' => array('plugin' => 'woocommerce',
                    'source_url' => rtrim(home_url('/'), '/'), 'environments' => $credentials))));
        };
        PaymosWooCommerce\ConnectController::poll();
        assertSameValue($flowB, ConnectStateStore::load()['flow_id'], 'A stale poll must preserve flow B.');
        assertSameValue('device-B', ConnectStateStore::load()['device_code'], 'B keeps its device code.');
        assertSameValue($original, PaymosWooCommerce\CredentialStore::load(), 'Stale success must not install A credentials.');
        if ($result === 'transport') {
            assertSameValue(array('success' => true, 'data' => array('status' => 'retry', 'message' => 'Temporary error while checking Paymos connection. Retrying…')),
                $GLOBALS['paymos_test_json_response'], 'A lost connection must ask the page to poll again without leaking raw exception details.');
        } else {
            assertSameValue(false, $GLOBALS['paymos_test_json_response']['success'], 'Stale poll must report failure.');
        }
    }
}

function test_connect_transport_error_keeps_the_flow()
{
    paymos_reset_test_state();
    $flow = ConnectStateStore::save(paymos_test_connect_state());
    $_POST = array('flow_id' => $flow);
    $GLOBALS['paymos_test_remote_handler'] = static function () { throw new RuntimeException('connection lost'); };
    PaymosWooCommerce\ConnectController::poll();
    assertSameValue(1, count($GLOBALS['paymos_test_http_requests']), 'The poll must reach Paymos once.');
    assertSameValue(array('success' => true, 'data' => array('status' => 'retry', 'message' => 'Temporary error while checking Paymos connection. Retrying…')),
        $GLOBALS['paymos_test_json_response'], 'A transport error must ask the page to poll again with a safe retry message.');
    assertSameValue($flow, ConnectStateStore::load()['flow_id'], 'A transport error must keep the connection request.');
    assertSameValue('device-secret-code', ConnectStateStore::load()['device_code'], 'The same device code is polled again.');
}

/**
 * CMSP-53: a poll the server answered for good (an error with its reason, or a
 * success without a usable configuration) is not a transport failure. The page
 * stops polling and shows the reason instead of retrying until the request
 * expires and "No active Paymos connection request" replaces it.
 */
function test_connect_definitive_server_answer_ends_polling_with_its_reason()
{
    foreach (array(
        'webhook_limit' => array(400, '{"error":"invalid_request","error_description":"Maximum 10 webhook endpoints per environment reached."}', 'Maximum 10 webhook endpoints per environment reached.'),
        'no_config' => array(200, '{"access_token":"x"}', 'Paymos returned no CMS configuration.'),
    ) as $case => list($code, $body, $reason)) {
        paymos_reset_test_state();
        $_POST = array('flow_id' => ConnectStateStore::save(paymos_test_connect_state()));
        $GLOBALS['paymos_test_remote_handler'] = static function () use ($code, $body) {
            return array('response' => array('code' => $code), 'body' => $body, 'headers' => array());
        };
        PaymosWooCommerce\ConnectController::poll();
        assertSameValue(false, $GLOBALS['paymos_test_json_response']['success'], $case . ': polling ends.');
        assertTrueValue(strpos($GLOBALS['paymos_test_json_response']['data']['message'], $reason) !== false, $case . ': the merchant reads the reason.');
        assertSameValue(array(), ConnectStateStore::load(), $case . ': the connection request is cleared.');
    }

    // A server that is down for a moment says nothing about the device code.
    paymos_reset_test_state();
    $flow = ConnectStateStore::save(paymos_test_connect_state());
    $_POST = array('flow_id' => $flow);
    $GLOBALS['paymos_test_remote_handler'] = static function () {
        return array('response' => array('code' => 503), 'body' => '<html>Service Unavailable</html>', 'headers' => array());
    };
    PaymosWooCommerce\ConnectController::poll();
    assertSameValue('retry', $GLOBALS['paymos_test_json_response']['data']['status'], '503: the page polls again.');
    assertSameValue($flow, ConnectStateStore::load()['flow_id'], '503: the connection request is kept.');
}

function test_connect_refusal_or_foreign_store_clears_the_flow()
{
    foreach (array(
        'denied' => array(400, '{"error":"access_denied"}', 409),
        'foreign' => array(200, json_encode(array('paymos_config' => array('plugin' => 'woocommerce',
            'source_url' => 'https://other.example.test', 'environments' => paymos_test_credentials()))), 400),
    ) as $case => list($code, $body, $status)) {
        paymos_reset_test_state();
        $_POST = array('flow_id' => ConnectStateStore::save(paymos_test_connect_state()));
        $GLOBALS['paymos_test_remote_handler'] = static function () use ($code, $body) {
            return array('response' => array('code' => $code), 'body' => $body, 'headers' => array());
        };
        PaymosWooCommerce\ConnectController::poll();
        assertSameValue(false, $GLOBALS['paymos_test_json_response']['success'], $case . ': the poll must fail.');
        assertSameValue($status, $GLOBALS['paymos_test_json_status'], $case . ': unexpected HTTP status.');
        assertSameValue(array(), ConnectStateStore::load(), $case . ': the connection request must be cleared.');
    }
}

function test_connect_expired_request_ends_polling()
{
    paymos_reset_test_state();
    $state = paymos_test_connect_state();
    $state['started_at'] = time() - 601;
    $_POST = array('flow_id' => ConnectStateStore::save($state));
    $GLOBALS['paymos_test_remote_handler'] = static function () { throw new RuntimeException('connection lost'); };
    PaymosWooCommerce\ConnectController::poll();
    assertSameValue(array(), $GLOBALS['paymos_test_http_requests'], 'An expired request must not poll Paymos.');
    assertSameValue(false, $GLOBALS['paymos_test_json_response']['success'], 'An expired request must end polling.');
    assertSameValue(400, $GLOBALS['paymos_test_json_status'], 'An expired request must answer 400.');
    assertSameValue('', get_option(ConnectStateStore::OPTION_KEY, ''), 'An expired request must be deleted.');
}

function test_r31_connect_rejects_missing_or_stale_flow_before_http()
{
    paymos_reset_test_state();
    $flow = ConnectStateStore::save(paymos_test_connect_state());
    foreach (array('', 'another-flow') as $requested) {
        $_POST['flow_id'] = $requested;
        PaymosWooCommerce\ConnectController::poll();
        assertSameValue(array(), $GLOBALS['paymos_test_http_requests'], 'Wrong flow must not poll another tab device.');
        assertSameValue($flow, ConnectStateStore::load()['flow_id'], 'Wrong flow cannot clear current state.');
    }
}

function test_r31_connect_mutations_share_the_generation_mutex()
{
    paymos_reset_test_state();
    $flow = ConnectStateStore::save(paymos_test_connect_state());
    $lock = new Paymos\Plugin\WordPressOrderLock('woocommerce-connect', ConnectStateStore::OPTION_KEY);
    assertSameValue(true, $lock->acquire(), 'Test owns the connection mutex.');
    try {
        foreach (array(
            static function () { ConnectStateStore::save(paymos_test_connect_state()); },
            static function () use ($flow) { ConnectStateStore::clear($flow); },
            static function () use ($flow) { ConnectStateStore::complete($flow, paymos_test_credentials()); },
        ) as $mutate) {
            $blocked = false;
            try { $mutate(); } catch (RuntimeException $expected) { $blocked = true; }
            assertSameValue(true, $blocked, 'All state/credential mutations must take the same mutex.');
        }
    } finally { $lock->release(); }
    assertSameValue($flow, ConnectStateStore::load()['flow_id'], 'Blocked mutation leaves original flow.');
}

function test_connect_poll_rejects_noncanonical_flow_without_side_effects()
{
    foreach (array('missing', 'array', 'spaces', 'html', 'uppercase', 'foreign', 'slash') as $case) {
        paymos_reset_test_state();
        PaymosWooCommerce\CredentialStore::save(paymos_test_credentials());
        $original = PaymosWooCommerce\CredentialStore::load();
        $flow = ConnectStateStore::save(paymos_test_connect_state());
        $inputs = array(
            'array' => array($flow),
            'spaces' => ' ' . $flow . ' ',
            'html' => '<b>' . $flow . '</b>',
            'uppercase' => 'A' . substr($flow, 1),
            'foreign' => ($flow[0] === 'a' ? 'b' : 'a') . substr($flow, 1),
            'slash' => chr(92) . $flow,
        );
        $_POST = $case === 'missing' ? array() : array('flow_id' => $inputs[$case]);
        PaymosWooCommerce\ConnectController::poll();
        assertSameValue(array(), $GLOBALS['paymos_test_http_requests'], $case . ': invalid flow must not reach the provider.');
        assertSameValue($flow, ConnectStateStore::load()['flow_id'], $case . ': invalid flow cannot clear the active request.');
        assertSameValue($original, PaymosWooCommerce\CredentialStore::load(), $case . ': credentials must remain unchanged.');
    }
}

function test_connect_ajax_requires_nonce_and_capability_before_side_effects()
{
    foreach (array('start', 'poll') as $handler) {
        foreach (array('nonce', 'capability') as $refusal) {
            paymos_reset_test_state();
            PaymosWooCommerce\CredentialStore::save(paymos_test_credentials());
            $original = PaymosWooCommerce\CredentialStore::load();
            $flow = ConnectStateStore::save(paymos_test_connect_state());
            $_POST = array('flow_id' => $flow);
            $GLOBALS['paymos_test_terminate_json_errors'] = true;
            if ($refusal === 'nonce') {
                $GLOBALS['paymos_test_ajax_nonce_valid'] = false;
            } else {
                $GLOBALS['paymos_test_capabilities']['manage_woocommerce'] = false;
            }
            $status = null;
            try {
                PaymosWooCommerce\ConnectController::$handler();
            } catch (PaymosTestAjaxExit $expected) {
                $status = $expected->getCode();
            }
            assertSameValue(403, $status, $handler . ': authorization refusal must end the request.');
            assertSameValue(array(array('paymos_woocommerce_connect', 'nonce', true)),
                $GLOBALS['paymos_test_ajax_nonce_checks'], $handler . ': exactly one correct nonce check is required.');
            assertSameValue(array(), $GLOBALS['paymos_test_http_requests'], $handler . ': refusal must not reach the provider.');
            assertSameValue($flow, ConnectStateStore::load()['flow_id'], $handler . ': refusal cannot replace or clear a flow.');
            assertSameValue($original, PaymosWooCommerce\CredentialStore::load(), $handler . ': refusal cannot replace credentials.');
        }
    }
    paymos_reset_test_state();
}

function test_connect_lost_connected_response_recovers_via_secret_free_receipt_bug1180()
{
    paymos_reset_test_state();
    $flowA = ConnectStateStore::save(paymos_test_connect_state());
    $_POST = array('flow_id' => $flowA);
    $credentials = paymos_test_credentials();
    $GLOBALS['paymos_test_remote_handler'] = static function () use ($credentials) {
        return array('response' => array('code' => 200), 'headers' => array(),
            'body' => json_encode(array('paymos_config' => array(
                'plugin' => 'woocommerce',
                'source_url' => rtrim(home_url('/'), '/'),
                'environments' => $credentials,
            ))));
    };
    PaymosWooCommerce\ConnectController::poll();
    assertSameValue('connected', $GLOBALS['paymos_test_json_response']['data']['status'], 'First poll completes flow A.');

    // Receipt must be secret-free (only schema/flow_id/completed_at).
    $receipt = get_option(ConnectStateStore::RECEIPT_OPTION_KEY, array());
    assertSameValue($flowA, $receipt['flow_id'], 'Receipt must record exact completed flow_id.');
    assertSameValue(false, isset($receipt['credentials']), 'Receipt must never store credentials.');

    // Retrying poll with the SAME flow_id (simulating browser dropping the first HTTP response) recovers without calling Paymos.
    $GLOBALS['paymos_test_http_requests'] = array();
    $_POST = array('flow_id' => $flowA);
    PaymosWooCommerce\ConnectController::poll();
    assertSameValue(array(), $GLOBALS['paymos_test_http_requests'], 'Receipt recovery must not hit Paymos again.');
    assertSameValue('connected', $GLOBALS['paymos_test_json_response']['data']['status'], 'Retried poll must receive connected.');

    // A different flow_id must NOT be accepted as connected even though credentials exist.
    $_POST = array('flow_id' => str_repeat('b', 32));
    PaymosWooCommerce\ConnectController::poll();
    assertSameValue(false, $GLOBALS['paymos_test_json_response']['success'], 'Foreign flow_id must fail even when credentials exist.');

    // Starting a new flow clears the old completion receipt.
    $flowB = ConnectStateStore::save(paymos_test_connect_state());
    assertSameValue(false, ConnectStateStore::isCompleted($flowA), 'New flow start must clear old receipt.');
    assertSameValue($flowB, ConnectStateStore::load()['flow_id'], 'New flow must be active.');
}
