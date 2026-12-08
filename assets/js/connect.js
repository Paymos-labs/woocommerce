(function () {
  'use strict';

  var config = window.PaymosWooConnect;
  if (!config) return;

  // Set when the browser refused the approval tab and the merchant has to open it
  // themselves. While set, polling must not overwrite the status line: the link and
  // the user code shown there are the only remaining way to finish the connection.
  var awaitingManualApproval = false;
  var activeFlowId = null;
  var MAX_TRANSIENT_POLL_FAILURES = 5;
  var MAX_POLL_BACKOFF_MS = 30000;

  function makePollError(message, transient) {
    var error = new Error(message || config.messages.failed);
    error.transient = !!transient;
    return error;
  }

  function post(action, flowId) {
    var body = new URLSearchParams({ action: action, nonce: config.nonce });
    if (flowId) body.set('flow_id', flowId);
    return fetch(config.ajaxUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
      body: body.toString()
    }).catch(function () {
      throw makePollError(config.messages.failed, true);
    }).then(function (response) {
      var httpStatus = typeof response.status === 'number' ? response.status : 200;
      if (httpStatus >= 500 || httpStatus === 408 || httpStatus === 429) {
        throw makePollError(config.messages.failed, true);
      }
      var readBody = typeof response.text === 'function'
        ? response.text().then(function (raw) {
            var trimmed = String(raw || '').trim();
            // WordPress wp_die(-1) / 0 on invalid nonce or missing ajax action is terminal.
            if (trimmed === '-1' || trimmed === '0') {
              throw makePollError(config.messages.failed, false);
            }
            try {
              return JSON.parse(trimmed);
            } catch (parseError) {
              // Proxy HTML or truncated body on transient outage: retryable unless 4xx client denial.
              var isClientDenial = httpStatus >= 400 && httpStatus < 500;
              throw makePollError(config.messages.failed, !isClientDenial);
            }
          })
        : response.json().catch(function () {
            var isClientDenial = httpStatus >= 400 && httpStatus < 500;
            throw makePollError(config.messages.failed, !isClientDenial);
          });
      return readBody.then(function (payload) {
        if (!payload || typeof payload !== 'object') {
          var isClientDenial = httpStatus >= 400 && httpStatus < 500;
          throw makePollError(config.messages.failed, !isClientDenial);
        }
        return payload;
      });
    });
  }

  function statusNode() {
    return document.getElementById('paymos-connect-status');
  }

  function status(message, failed, force) {
    if (awaitingManualApproval && !force) return;
    var node = statusNode();
    if (!node) return;
    node.textContent = message;
    node.style.color = failed ? '#b91c1c' : '#374151';
  }

  function isSafeHttpsUrl(url) {
    if (typeof url !== 'string' || !url) return false;
    if (typeof URL === 'function') {
      try {
        return new URL(url).protocol === 'https:';
      } catch (error) {
        return false;
      }
    }
    return /^https:\/\/[^\s/@?#]+(?:\/[^\s#]*)?(?:\?[^\s#]*)?$/i.test(url);
  }

  // Renders the recovery path as real markup so the merchant can still reach the
  // approval page after the browser blocked the tab.
  function manualApproval(url, userCode) {
    if (!isSafeHttpsUrl(url)) {
      terminalError(config.messages.failed);
      return;
    }
    var node = statusNode();
    if (!node) return;
    awaitingManualApproval = true;
    node.textContent = '';
    node.style.color = '#b91c1c';

    var reason = document.createTextNode(config.messages.blocked + ' ');
    var link = document.createElement('a');
    link.href = url;
    link.target = '_blank';
    link.rel = 'noopener noreferrer';
    link.textContent = config.messages.openApproval;
    var code = document.createTextNode(' ' + config.messages.code + ' ' + userCode);

    node.appendChild(reason);
    node.appendChild(link);
    node.appendChild(code);
  }

  function terminalError(message) {
    awaitingManualApproval = false;
    status(message, true, true);
    var button = document.getElementById('paymos-connect-button');
    if (button) button.disabled = false;
  }

  function poll(interval, flowId, expiresAtMs) {
    activeFlowId = flowId;
    var transientFailures = 0;
    window.setTimeout(function check() {
      if (activeFlowId !== flowId) return;
      post(config.pollAction, flowId).then(function (response) {
        if (activeFlowId !== flowId) return;
        transientFailures = 0;
        if (!response.success) {
          terminalError((response.data && response.data.message) || config.messages.failed);
          return;
        }
        if (response.data.status === 'connected') {
          awaitingManualApproval = false;
          activeFlowId = null;
          status(config.messages.connected, false, true);
          window.setTimeout(function () { window.location.reload(); }, 700);
          return;
        }
        // retry: Paymos could not be reached this time. The request is kept, so back off like slow_down.
        var retry = response.data.status === 'retry';
        status((retry && response.data.message) || config.messages.waiting, false);
        window.setTimeout(check, retry || response.data.status === 'slow_down' ? interval + 5000 : interval);
      }).catch(function (error) {
        if (activeFlowId !== flowId) return;
        var withinLifetime = !expiresAtMs || Date.now() < expiresAtMs;
        if (error && error.transient && withinLifetime && transientFailures < MAX_TRANSIENT_POLL_FAILURES) {
          transientFailures += 1;
          status(config.messages.waiting, false);
          var delay = Math.min(MAX_POLL_BACKOFF_MS, interval + transientFailures * 5000);
          window.setTimeout(check, delay);
          return;
        }
        activeFlowId = null;
        terminalError((error && error.message) || config.messages.failed);
      });
    }, interval);
  }

  document.addEventListener('click', function (event) {
    var button = event.target.closest('#paymos-connect-button');
    if (!button) return;
    event.preventDefault();
    button.disabled = true;
    awaitingManualApproval = false;
    status(config.messages.starting, false, true);

    // Open the tab now, while the click is still a trusted user activation. Browsers
    // only honour window.open for a few seconds after the gesture, so opening it in
    // the start-request callback is blocked whenever that request is slow. The tab
    // starts blank and is navigated once the verification URL arrives. No feature
    // string is passed: any feature string asks for a popup window, which blockers
    // reject far more often than a plain tab.
    var tab = window.open('', '_blank');
    if (tab) {
      try { tab.opener = null; } catch (error) { /* cross-origin hardening only */ }
    }

    post(config.startAction).then(function (response) {
      if (!response.success) throw new Error((response.data && response.data.message) || config.messages.failed);
      var verificationUrl = response.data && response.data.verification_url;
      if (!isSafeHttpsUrl(verificationUrl)) throw new Error(config.messages.failed);
      if (tab && !tab.closed) {
        tab.location = verificationUrl;
        status(config.messages.waiting + ' ' + config.messages.code + ' ' + response.data.user_code, false, true);
      } else {
        manualApproval(verificationUrl, response.data.user_code);
      }
      var expiresIn = Number(response.data.expires_in || 0);
      var expiresAtMs = expiresIn > 0 ? Date.now() + expiresIn * 1000 : 0;
      poll(Math.max(1, Number(response.data.interval || 5)) * 1000, response.data.flow_id, expiresAtMs);
    }).catch(function (error) {
      if (tab && !tab.closed) tab.close();
      terminalError(error.message || config.messages.failed);
    });
  });
})();
