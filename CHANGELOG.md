# Changelog

All notable changes to the Paymos for WooCommerce plugin are documented here.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and
this project uses [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

The public release history also lives at [paymos.io/changelog](https://paymos.io/changelog).

## [Unreleased]

## [1.10.11] - 2026-12-30

- fix(cms-plugins): align php-sdk floor to ^1.14.2 and add standalone CI to all 11 Tier-1 CMS repos
- chore: rebuild canonical CMS package

## [1.10.10] - 2026-12-30

- fix(plugins,sdks): harden webhook env parity, retry storms, SSRF, redirects & release scripts (Waves 3-10)
- chore: bundle Paymos PHP SDK v1.14.2
- chore: rebuild canonical CMS package

## [1.10.9] - 2026-12-29

- fix(plugins): bump Woo 11.4 / GF WP 7.2 compatibility, wire LearnPress 20/20 tests and CI, fix a2a homepage

### Changed
- Declared WooCommerce 11.4 compatibility (`WC tested up to: 11.4`) alongside WordPress 7.2.

## [1.10.8] - 2026-12-28

- security(plugins): enforce active-environment isolation and strict boolean is_test across 26 packages
- chore: bundle Paymos PHP SDK v1.14.1

## [1.10.7] - 2026-12-27

- chore: bundle Paymos PHP SDK v1.14.0

## [1.10.6] - 2026-12-26

- chore: bundle Paymos PHP SDK v1.13.4

## [1.10.5] - 2026-12-16

- fix(plugins): sanitize raw exception messages in legacy CMS HTTP controllers and promote addons.ddev.com LIVE

## [1.10.4] - 2026-12-08

- fix(wave4b1): connect poll recovery, SDK redirect/HTTPS/cursor-cycle guards, release provenance & ops docs (BUG-1180, BUG-1215, BUG-1216, BUG-1226)
- chore: bundle Paymos PHP SDK v1.13.3
- chore: rebuild canonical CMS package

## [1.10.3] - 2026-11-30

- chore: rebuild canonical CMS package

## [1.10.2] - 2026-11-30

- chore: bundle Paymos PHP SDK v1.13.2
- chore: rebuild canonical CMS package

## [1.10.1] - 2026-11-29

- fix(wordpress): harden WooCommerce 11.3, EDD 3.7.3, GiveWP 4.20, and PHP SDK for WP 7.2 and PHP 8.6
- chore: bundle Paymos PHP SDK v1.13.1
- chore: rebuild canonical CMS package

## [1.10.0] - 2026-11-29

- feat(wordpress): prepare WooCommerce, EDD, and GiveWP plugins for WordPress 7.2 and PHP 8.6

## [1.9.5] - 2026-11-29

- fix(paymenter,woocommerce): require php-sdk ^1.12.0 for the refund candidate store

### Changed
- `composer.json` now requires `paymos/php-sdk` `^1.12.0`, the first SDK release with the `RefundCandidateStoreInterface` that `RefundIntentStore` implements. The release ZIP already bundles a newer SDK, so installed stores see no change.

## [1.9.4] - 2026-11-28

- fix(woocommerce): report definitive Connect refusals instead of retrying

### Fixed
- **Connect hid a definitive refusal behind "retry" (`ConnectController`):** Any error while polling Paymos Connect, including the server's own refusal (for example the limit of 10 webhook endpoints) or a success without a usable configuration, was answered as `retry`, so the page polled until the request expired and "No active Paymos connection request" replaced the reason. Only network failures, 408, 429 and 5xx are retried now; any other answer ends the request and shows its reason.

## [1.9.3] - 2026-11-27

- chore: rebuild canonical CMS package

## [1.9.2] - 2026-11-26

- docs(plugins): add 6-language READMEs (EN/zh-CN/ru/es/de/tr) and YouTube walkthrough previews across all 25 Paymos-labs repos
- chore: bundle Paymos PHP SDK v1.13.0

## [1.9.1] - 2026-11-25

- chore: rebuild canonical CMS package

## [1.9.0] - 2026-11-25

- fix: close bug batches 11-12 across SDKs, CMS plugins, workers, proxy, backup and admin
- feat(platform): integrate pending main WIP — drop fiat_exchange_rates/VES, blockchain/worker fix batches 1-7, compact auth email layout, status-worker, plugins, forge and docs
- chore: bundle Paymos PHP SDK v1.13.0
- chore: rebuild canonical CMS package

## [1.8.3] - 2026-11-22

- chore: rebuild canonical CMS package

## [1.8.2] - 2026-11-21

- chore: rebuild canonical CMS package

## [1.8.1] - 2026-11-20

- fix(checkout): enforce PHP SDK compatibility across CMS packages
- refactor(checkout): remove product images from invoice products
- chore: bundle Paymos PHP SDK v1.11.1
- chore: rebuild canonical CMS package

## [1.8.0] - 2026-11-16

- feat(plugins): add products[] to WooCommerce and EDD (9.1)
- chore: bundle Paymos PHP SDK v1.11.0
- chore: rebuild canonical CMS package

## [1.7.9] - 2026-11-16

- chore: rebuild canonical CMS package

## [1.7.8] - 2026-11-15

- chore: rebuild canonical CMS package

## [1.7.7] - 2026-11-15

- chore: rebuild canonical CMS package

## [1.7.6] - 2026-11-14

- fix(woocommerce,edd): a network error during Connect keeps the flow alive

## [1.7.5] - 2026-11-14

- chore: rebuild canonical CMS package

## [1.7.4] - 2026-11-14

- chore: rebuild canonical CMS package

## [1.7.3] - 2026-11-13

- chore: bundle Paymos PHP SDK v1.10.2

## [1.7.2] - 2026-11-13

- chore: rebuild canonical CMS package

## [1.7.1] - 2026-11-13

- chore: bundle Paymos PHP SDK v1.10.1
- chore: rebuild canonical CMS package

## [1.7.0] - 2026-11-13

- fix(plugins): unblock WordPress checks and align native recovery tests
- feat(notifications): rewrite all 71 email and 52 Telegram RU templates, lifecycle series, and R01-R34 audit fixes
- chore: bundle Paymos PHP SDK v1.10.0
- chore: rebuild canonical CMS package

## [1.6.5] - 2026-11-08

- chore: rebuild canonical CMS package

## [1.6.4] - 2026-11-08

- chore: rebuild canonical CMS package

## [1.6.3] - 2026-11-07

- chore: rebuild canonical CMS package

## [1.6.2] - 2026-11-06

- fix(cms): align marketplace manifests, refund copy, store links, and release guards
- chore: bundle Paymos PHP SDK v1.9.1
- chore: rebuild canonical CMS package

## [1.6.1] - 2026-11-03

- fix(plugins): use wp_add_inline_script, sanitize nonces before wp_verify_nonce, and guard curl_close on PHP 8+
- chore: bundle Paymos PHP SDK v1.9.1

- Compare amounts as exact decimals and require complete invoice snapshots plus API confirmation before changing payment state.
- Serialize order updates and recover when native payment completion returns `false` from save or status updates.
- Check ownership when updating event reservations, and purge at most 100 expired records per reservation.
- Continue reconciliation in later batches after the first 50 orders, so older pending orders also get checked.

### Fixed
- When the checkout could not replace an order's invoice (BUG-166), the order
  note read "Paymos payment amount needs manual review." although the block
  also follows a mode or project change, and the buyer read "Paymos payment
  error: unable to create invoice." (BUG-181). The note is now "Paymos payment
  needs manual review." followed by the SDK's summary of the old invoice's
  state, and the buyer reads the SDK's buyer message, "The store needs to
  review this order before payment can continue. Please contact the store."
  Both strings are in the `.pot` and translated in every `.po`/`.mo`.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the order total, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the order is put on hold with a note naming the old
  invoice.
- Entries that were present, non-empty and still English — `Connect Paymos` in
  German and Spanish, the plugin name in Turkish, the plugin name and
  `Webhook URL` in Chinese — and one string missing from every catalogue
  (`in the invoice currency`, the fallback in the underpayment notice).
- The reconciler compared amounts as strings. The snapshot is written with two
  decimals and the server echoes a fiat amount at the currency's own scale, so a
  JPY order (`2500.00` against `2500`) never matched and the fallback for a lost
  webhook skipped it on every run. Amounts are now compared numerically.
- The reconciler re-applied final statuses every ten minutes. Cancelled and
  failed orders were fetched and re-noted on each run — thirty cancellations
  meant thousands of identical notes and API calls a day — and, sharing one
  "newest 50" window with them, an order stuck on hold could fall out of reach.
  Orders whose invoice is already final are no longer fetched, an unchanged
  status writes nothing, waiting orders get their own window, and an invoice
  that was simply not paid yet is no longer described as a rolled-back payment.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- Paying again for a failed or re-opened order led to a dead invoice. The
  order kept its `external_order_id`, and the server answers a repeated id with
  the same invoice — underpaid, expired or cancelled — so both checkout and
  **Pay invoice** in My Account sent the buyer to a checkout that could no
  longer be paid. Such an order now gets a fresh invoice, **Pay invoice** is
  offered only while the invoice is still open, and the invoice deadline is
  kept on the order.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- A second invoice could be cut while the first could still be paid. Picking a
  network moves the invoice deadline on the server (`now + PaymentTtl`) and
  sends no webhook, but the order kept the deadline from creation; once that
  passed, paying the order again minted a new `external_order_id` without asking
  the server. The stored id is now always tried first — the server answers it
  with the live invoice — and a new invoice is cut only if the server says the
  old one ended unpaid or was never started. An invoice the server holds open
  (network picked, funds confirming, part paid) is kept, and its status and
  deadline are refreshed on the order. A stored id from another environment or
  project gets a new one, since the server refuses it there.

## [1.6.0] - 2026-11-03

- feat(refunds): finalize clean merchant refunds spec, SDKs, CMS plugins, and targeted test scripts
- wip: snapshot shared working tree before merging main
- fix(merge): keep both sides for 126 conflicting files (union / semantic JSON merge); Balance.razor keeps ClickToCopy ID column
- wip(refunds): merchant refund plugin work (CMS adapters, PHP SDK, tests) - unverified WIP snapshot
- chore: bundle Paymos PHP SDK v1.9.0
- chore: rebuild canonical CMS package

- Compare amounts as exact decimals and require complete invoice snapshots plus API confirmation before changing payment state.
- Serialize order updates and recover when native payment completion returns `false` from save or status updates.
- Check ownership when updating event reservations, and purge at most 100 expired records per reservation.
- Continue reconciliation in later batches after the first 50 orders, so older pending orders also get checked.

### Fixed
- When the checkout could not replace an order's invoice (BUG-166), the order
  note read "Paymos payment amount needs manual review." although the block
  also follows a mode or project change, and the buyer read "Paymos payment
  error: unable to create invoice." (BUG-181). The note is now "Paymos payment
  needs manual review." followed by the SDK's summary of the old invoice's
  state, and the buyer reads the SDK's buyer message, "The store needs to
  review this order before payment can continue. Please contact the store."
  Both strings are in the `.pot` and translated in every `.po`/`.mo`.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the order total, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the order is put on hold with a note naming the old
  invoice.
- Entries that were present, non-empty and still English — `Connect Paymos` in
  German and Spanish, the plugin name in Turkish, the plugin name and
  `Webhook URL` in Chinese — and one string missing from every catalogue
  (`in the invoice currency`, the fallback in the underpayment notice).
- The reconciler compared amounts as strings. The snapshot is written with two
  decimals and the server echoes a fiat amount at the currency's own scale, so a
  JPY order (`2500.00` against `2500`) never matched and the fallback for a lost
  webhook skipped it on every run. Amounts are now compared numerically.
- The reconciler re-applied final statuses every ten minutes. Cancelled and
  failed orders were fetched and re-noted on each run — thirty cancellations
  meant thousands of identical notes and API calls a day — and, sharing one
  "newest 50" window with them, an order stuck on hold could fall out of reach.
  Orders whose invoice is already final are no longer fetched, an unchanged
  status writes nothing, waiting orders get their own window, and an invoice
  that was simply not paid yet is no longer described as a rolled-back payment.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- Paying again for a failed or re-opened order led to a dead invoice. The
  order kept its `external_order_id`, and the server answers a repeated id with
  the same invoice — underpaid, expired or cancelled — so both checkout and
  **Pay invoice** in My Account sent the buyer to a checkout that could no
  longer be paid. Such an order now gets a fresh invoice, **Pay invoice** is
  offered only while the invoice is still open, and the invoice deadline is
  kept on the order.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- A second invoice could be cut while the first could still be paid. Picking a
  network moves the invoice deadline on the server (`now + PaymentTtl`) and
  sends no webhook, but the order kept the deadline from creation; once that
  passed, paying the order again minted a new `external_order_id` without asking
  the server. The stored id is now always tried first — the server answers it
  with the live invoice — and a new invoice is cut only if the server says the
  old one ended unpaid or was never started. An invoice the server holds open
  (network picked, funds confirming, part paid) is kept, and its status and
  deadline are refreshed on the order. A stored id from another environment or
  project gets a new one, since the server refuses it there.

## [1.5.4] - 2026-11-01

- chore: bundle Paymos PHP SDK v1.8.1

- Compare amounts as exact decimals and require complete invoice snapshots plus API confirmation before changing payment state.
- Serialize order updates and recover when native payment completion returns `false` from save or status updates.
- Check ownership when updating event reservations, and purge at most 100 expired records per reservation.
- Continue reconciliation in later batches after the first 50 orders, so older pending orders also get checked.

### Fixed
- When the checkout could not replace an order's invoice (BUG-166), the order
  note read "Paymos payment amount needs manual review." although the block
  also follows a mode or project change, and the buyer read "Paymos payment
  error: unable to create invoice." (BUG-181). The note is now "Paymos payment
  needs manual review." followed by the SDK's summary of the old invoice's
  state, and the buyer reads the SDK's buyer message, "The store needs to
  review this order before payment can continue. Please contact the store."
  Both strings are in the `.pot` and translated in every `.po`/`.mo`.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the order total, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the order is put on hold with a note naming the old
  invoice.
- Entries that were present, non-empty and still English — `Connect Paymos` in
  German and Spanish, the plugin name in Turkish, the plugin name and
  `Webhook URL` in Chinese — and one string missing from every catalogue
  (`in the invoice currency`, the fallback in the underpayment notice).
- The reconciler compared amounts as strings. The snapshot is written with two
  decimals and the server echoes a fiat amount at the currency's own scale, so a
  JPY order (`2500.00` against `2500`) never matched and the fallback for a lost
  webhook skipped it on every run. Amounts are now compared numerically.
- The reconciler re-applied final statuses every ten minutes. Cancelled and
  failed orders were fetched and re-noted on each run — thirty cancellations
  meant thousands of identical notes and API calls a day — and, sharing one
  "newest 50" window with them, an order stuck on hold could fall out of reach.
  Orders whose invoice is already final are no longer fetched, an unchanged
  status writes nothing, waiting orders get their own window, and an invoice
  that was simply not paid yet is no longer described as a rolled-back payment.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- Paying again for a failed or re-opened order led to a dead invoice. The
  order kept its `external_order_id`, and the server answers a repeated id with
  the same invoice — underpaid, expired or cancelled — so both checkout and
  **Pay invoice** in My Account sent the buyer to a checkout that could no
  longer be paid. Such an order now gets a fresh invoice, **Pay invoice** is
  offered only while the invoice is still open, and the invoice deadline is
  kept on the order.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- A second invoice could be cut while the first could still be paid. Picking a
  network moves the invoice deadline on the server (`now + PaymentTtl`) and
  sends no webhook, but the order kept the deadline from creation; once that
  passed, paying the order again minted a new `external_order_id` without asking
  the server. The stored id is now always tried first — the server answers it
  with the live invoice — and a new invoice is cut only if the server says the
  old one ended unpaid or was never started. An invoice the server holds open
  (network picked, funds confirming, part paid) is kept, and its status and
  deadline are refreshed on the order. A stored id from another environment or
  project gets a new one, since the server refuses it there.

## [1.5.3] - 2026-10-30

- chore: rebuild canonical CMS package

- Compare amounts as exact decimals and require complete invoice snapshots plus API confirmation before changing payment state.
- Serialize order updates and recover when native payment completion returns `false` from save or status updates.
- Check ownership when updating event reservations, and purge at most 100 expired records per reservation.
- Continue reconciliation in later batches after the first 50 orders, so older pending orders also get checked.

### Fixed
- When the checkout could not replace an order's invoice (BUG-166), the order
  note read "Paymos payment amount needs manual review." although the block
  also follows a mode or project change, and the buyer read "Paymos payment
  error: unable to create invoice." (BUG-181). The note is now "Paymos payment
  needs manual review." followed by the SDK's summary of the old invoice's
  state, and the buyer reads the SDK's buyer message, "The store needs to
  review this order before payment can continue. Please contact the store."
  Both strings are in the `.pot` and translated in every `.po`/`.mo`.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the order total, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the order is put on hold with a note naming the old
  invoice.
- Entries that were present, non-empty and still English — `Connect Paymos` in
  German and Spanish, the plugin name in Turkish, the plugin name and
  `Webhook URL` in Chinese — and one string missing from every catalogue
  (`in the invoice currency`, the fallback in the underpayment notice).
- The reconciler compared amounts as strings. The snapshot is written with two
  decimals and the server echoes a fiat amount at the currency's own scale, so a
  JPY order (`2500.00` against `2500`) never matched and the fallback for a lost
  webhook skipped it on every run. Amounts are now compared numerically.
- The reconciler re-applied final statuses every ten minutes. Cancelled and
  failed orders were fetched and re-noted on each run — thirty cancellations
  meant thousands of identical notes and API calls a day — and, sharing one
  "newest 50" window with them, an order stuck on hold could fall out of reach.
  Orders whose invoice is already final are no longer fetched, an unchanged
  status writes nothing, waiting orders get their own window, and an invoice
  that was simply not paid yet is no longer described as a rolled-back payment.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- Paying again for a failed or re-opened order led to a dead invoice. The
  order kept its `external_order_id`, and the server answers a repeated id with
  the same invoice — underpaid, expired or cancelled — so both checkout and
  **Pay invoice** in My Account sent the buyer to a checkout that could no
  longer be paid. Such an order now gets a fresh invoice, **Pay invoice** is
  offered only while the invoice is still open, and the invoice deadline is
  kept on the order.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- A second invoice could be cut while the first could still be paid. Picking a
  network moves the invoice deadline on the server (`now + PaymentTtl`) and
  sends no webhook, but the order kept the deadline from creation; once that
  passed, paying the order again minted a new `external_order_id` without asking
  the server. The stored id is now always tried first — the server answers it
  with the live invoice — and a new invoice is cut only if the server says the
  old one ended unpaid or was never started. An invoice the server holds open
  (network picked, funds confirming, part paid) is kept, and its status and
  deadline are refreshed on the order. A stored id from another environment or
  project gets a new one, since the server refuses it there.

## [1.5.2] - 2026-10-30

- fix(plugins): reject invalid Woo refund controls and unblock SDK checks

- Compare amounts as exact decimals and require complete invoice snapshots plus API confirmation before changing payment state.
- Serialize order updates and recover when native payment completion returns `false` from save or status updates.
- Check ownership when updating event reservations, and purge at most 100 expired records per reservation.
- Continue reconciliation in later batches after the first 50 orders, so older pending orders also get checked.

### Fixed
- When the checkout could not replace an order's invoice (BUG-166), the order
  note read "Paymos payment amount needs manual review." although the block
  also follows a mode or project change, and the buyer read "Paymos payment
  error: unable to create invoice." (BUG-181). The note is now "Paymos payment
  needs manual review." followed by the SDK's summary of the old invoice's
  state, and the buyer reads the SDK's buyer message, "The store needs to
  review this order before payment can continue. Please contact the store."
  Both strings are in the `.pot` and translated in every `.po`/`.mo`.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the order total, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the order is put on hold with a note naming the old
  invoice.
- Entries that were present, non-empty and still English — `Connect Paymos` in
  German and Spanish, the plugin name in Turkish, the plugin name and
  `Webhook URL` in Chinese — and one string missing from every catalogue
  (`in the invoice currency`, the fallback in the underpayment notice).
- The reconciler compared amounts as strings. The snapshot is written with two
  decimals and the server echoes a fiat amount at the currency's own scale, so a
  JPY order (`2500.00` against `2500`) never matched and the fallback for a lost
  webhook skipped it on every run. Amounts are now compared numerically.
- The reconciler re-applied final statuses every ten minutes. Cancelled and
  failed orders were fetched and re-noted on each run — thirty cancellations
  meant thousands of identical notes and API calls a day — and, sharing one
  "newest 50" window with them, an order stuck on hold could fall out of reach.
  Orders whose invoice is already final are no longer fetched, an unchanged
  status writes nothing, waiting orders get their own window, and an invoice
  that was simply not paid yet is no longer described as a rolled-back payment.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- Paying again for a failed or re-opened order led to a dead invoice. The
  order kept its `external_order_id`, and the server answers a repeated id with
  the same invoice — underpaid, expired or cancelled — so both checkout and
  **Pay invoice** in My Account sent the buyer to a checkout that could no
  longer be paid. Such an order now gets a fresh invoice, **Pay invoice** is
  offered only while the invoice is still open, and the invoice deadline is
  kept on the order.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- A second invoice could be cut while the first could still be paid. Picking a
  network moves the invoice deadline on the server (`now + PaymentTtl`) and
  sends no webhook, but the order kept the deadline from creation; once that
  passed, paying the order again minted a new `external_order_id` without asking
  the server. The stored id is now always tried first — the server answers it
  with the live invoice — and a new invoice is cut only if the server says the
  old one ended unpaid or was never started. An invoice the server holds open
  (network picked, funds confirming, part paid) is kept, and its status and
  deadline are refreshed on the order. A stored id from another environment or
  project gets a new one, since the server refuses it there.

## [1.5.1] - 2026-10-30

- fix(plugins): require helper-complete PHP SDK for refunds

- Compare amounts as exact decimals and require complete invoice snapshots plus API confirmation before changing payment state.
- Serialize order updates and recover when native payment completion returns `false` from save or status updates.
- Check ownership when updating event reservations, and purge at most 100 expired records per reservation.
- Continue reconciliation in later batches after the first 50 orders, so older pending orders also get checked.

### Fixed
- When the checkout could not replace an order's invoice (BUG-166), the order
  note read "Paymos payment amount needs manual review." although the block
  also follows a mode or project change, and the buyer read "Paymos payment
  error: unable to create invoice." (BUG-181). The note is now "Paymos payment
  needs manual review." followed by the SDK's summary of the old invoice's
  state, and the buyer reads the SDK's buyer message, "The store needs to
  review this order before payment can continue. Please contact the store."
  Both strings are in the `.pot` and translated in every `.po`/`.mo`.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the order total, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the order is put on hold with a note naming the old
  invoice.
- Entries that were present, non-empty and still English — `Connect Paymos` in
  German and Spanish, the plugin name in Turkish, the plugin name and
  `Webhook URL` in Chinese — and one string missing from every catalogue
  (`in the invoice currency`, the fallback in the underpayment notice).
- The reconciler compared amounts as strings. The snapshot is written with two
  decimals and the server echoes a fiat amount at the currency's own scale, so a
  JPY order (`2500.00` against `2500`) never matched and the fallback for a lost
  webhook skipped it on every run. Amounts are now compared numerically.
- The reconciler re-applied final statuses every ten minutes. Cancelled and
  failed orders were fetched and re-noted on each run — thirty cancellations
  meant thousands of identical notes and API calls a day — and, sharing one
  "newest 50" window with them, an order stuck on hold could fall out of reach.
  Orders whose invoice is already final are no longer fetched, an unchanged
  status writes nothing, waiting orders get their own window, and an invoice
  that was simply not paid yet is no longer described as a rolled-back payment.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- Paying again for a failed or re-opened order led to a dead invoice. The
  order kept its `external_order_id`, and the server answers a repeated id with
  the same invoice — underpaid, expired or cancelled — so both checkout and
  **Pay invoice** in My Account sent the buyer to a checkout that could no
  longer be paid. Such an order now gets a fresh invoice, **Pay invoice** is
  offered only while the invoice is still open, and the invoice deadline is
  kept on the order.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- A second invoice could be cut while the first could still be paid. Picking a
  network moves the invoice deadline on the server (`now + PaymentTtl`) and
  sends no webhook, but the order kept the deadline from creation; once that
  passed, paying the order again minted a new `external_order_id` without asking
  the server. The stored id is now always tried first — the server answers it
  with the live invoice — and a new invoice is cut only if the server says the
  old one ended unpaid or was never started. An invoice the server holds open
  (network picked, funds confirming, part paid) is kept, and its status and
  deadline are refreshed on the order. A stored id from another environment or
  project gets a new one, since the server refuses it there.

## [1.5.0] - 2026-10-30

- fix(plugins): complete CMS refund release dependencies
- fix(ton): return friendly addresses with existing webhook schema
- fix(woocommerce): refuse offline refunds and refunded status on Paymos orders
- feat(woocommerce): gate native refunds on the connection's refund capability
- fix(woocommerce): show refund errors on the native button and in the panel
- feat(woocommerce): copy for the native refund panel and its notices
- feat(woocommerce): native refund adapter for full refunds and overpayment notes
- chore: bundle Paymos PHP SDK v1.8.0
- chore: rebuild canonical CMS package

- Compare amounts as exact decimals and require complete invoice snapshots plus API confirmation before changing payment state.
- Serialize order updates and recover when native payment completion returns `false` from save or status updates.
- Check ownership when updating event reservations, and purge at most 100 expired records per reservation.
- Continue reconciliation in later batches after the first 50 orders, so older pending orders also get checked.

### Fixed
- When the checkout could not replace an order's invoice (BUG-166), the order
  note read "Paymos payment amount needs manual review." although the block
  also follows a mode or project change, and the buyer read "Paymos payment
  error: unable to create invoice." (BUG-181). The note is now "Paymos payment
  needs manual review." followed by the SDK's summary of the old invoice's
  state, and the buyer reads the SDK's buyer message, "The store needs to
  review this order before payment can continue. Please contact the store."
  Both strings are in the `.pot` and translated in every `.po`/`.mo`.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the order total, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the order is put on hold with a note naming the old
  invoice.
- Entries that were present, non-empty and still English — `Connect Paymos` in
  German and Spanish, the plugin name in Turkish, the plugin name and
  `Webhook URL` in Chinese — and one string missing from every catalogue
  (`in the invoice currency`, the fallback in the underpayment notice).
- The reconciler compared amounts as strings. The snapshot is written with two
  decimals and the server echoes a fiat amount at the currency's own scale, so a
  JPY order (`2500.00` against `2500`) never matched and the fallback for a lost
  webhook skipped it on every run. Amounts are now compared numerically.
- The reconciler re-applied final statuses every ten minutes. Cancelled and
  failed orders were fetched and re-noted on each run — thirty cancellations
  meant thousands of identical notes and API calls a day — and, sharing one
  "newest 50" window with them, an order stuck on hold could fall out of reach.
  Orders whose invoice is already final are no longer fetched, an unchanged
  status writes nothing, waiting orders get their own window, and an invoice
  that was simply not paid yet is no longer described as a rolled-back payment.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- Paying again for a failed or re-opened order led to a dead invoice. The
  order kept its `external_order_id`, and the server answers a repeated id with
  the same invoice — underpaid, expired or cancelled — so both checkout and
  **Pay invoice** in My Account sent the buyer to a checkout that could no
  longer be paid. Such an order now gets a fresh invoice, **Pay invoice** is
  offered only while the invoice is still open, and the invoice deadline is
  kept on the order.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- A second invoice could be cut while the first could still be paid. Picking a
  network moves the invoice deadline on the server (`now + PaymentTtl`) and
  sends no webhook, but the order kept the deadline from creation; once that
  passed, paying the order again minted a new `external_order_id` without asking
  the server. The stored id is now always tried first — the server answers it
  with the live invoice — and a new invoice is cut only if the server says the
  old one ended unpaid or was never started. An invoice the server holds open
  (network picked, funds confirming, part paid) is kept, and its status and
  deadline are refreshed on the order. A stored id from another environment or
  project gets a new one, since the server refuses it there.

## [1.4.7] - 2026-10-27

- chore: commit pending Forge records, WordPress packaging and social drafts
- chore: rebuild canonical CMS package

- Compare amounts as exact decimals and require complete invoice snapshots plus API confirmation before changing payment state.
- Serialize order updates and recover when native payment completion returns `false` from save or status updates.
- Check ownership when updating event reservations, and purge at most 100 expired records per reservation.
- Continue reconciliation in later batches after the first 50 orders, so older pending orders also get checked.

### Fixed
- When the checkout could not replace an order's invoice (BUG-166), the order
  note read "Paymos payment amount needs manual review." although the block
  also follows a mode or project change, and the buyer read "Paymos payment
  error: unable to create invoice." (BUG-181). The note is now "Paymos payment
  needs manual review." followed by the SDK's summary of the old invoice's
  state, and the buyer reads the SDK's buyer message, "The store needs to
  review this order before payment can continue. Please contact the store."
  Both strings are in the `.pot` and translated in every `.po`/`.mo`.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the order total, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the order is put on hold with a note naming the old
  invoice.
- Entries that were present, non-empty and still English — `Connect Paymos` in
  German and Spanish, the plugin name in Turkish, the plugin name and
  `Webhook URL` in Chinese — and one string missing from every catalogue
  (`in the invoice currency`, the fallback in the underpayment notice).
- The reconciler compared amounts as strings. The snapshot is written with two
  decimals and the server echoes a fiat amount at the currency's own scale, so a
  JPY order (`2500.00` against `2500`) never matched and the fallback for a lost
  webhook skipped it on every run. Amounts are now compared numerically.
- The reconciler re-applied final statuses every ten minutes. Cancelled and
  failed orders were fetched and re-noted on each run — thirty cancellations
  meant thousands of identical notes and API calls a day — and, sharing one
  "newest 50" window with them, an order stuck on hold could fall out of reach.
  Orders whose invoice is already final are no longer fetched, an unchanged
  status writes nothing, waiting orders get their own window, and an invoice
  that was simply not paid yet is no longer described as a rolled-back payment.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- Paying again for a failed or re-opened order led to a dead invoice. The
  order kept its `external_order_id`, and the server answers a repeated id with
  the same invoice — underpaid, expired or cancelled — so both checkout and
  **Pay invoice** in My Account sent the buyer to a checkout that could no
  longer be paid. Such an order now gets a fresh invoice, **Pay invoice** is
  offered only while the invoice is still open, and the invoice deadline is
  kept on the order.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- A second invoice could be cut while the first could still be paid. Picking a
  network moves the invoice deadline on the server (`now + PaymentTtl`) and
  sends no webhook, but the order kept the deadline from creation; once that
  passed, paying the order again minted a new `external_order_id` without asking
  the server. The stored id is now always tried first — the server answers it
  with the live invoice — and a new invoice is cut only if the server says the
  old one ended unpaid or was never started. An invoice the server holds open
  (network picked, funds confirming, part paid) is kept, and its status and
  deadline are refreshed on the order. A stored id from another environment or
  project gets a new one, since the server refuses it there.

## [1.4.6] - 2026-10-26

- chore: rebuild canonical CMS package

- Compare amounts as exact decimals and require complete invoice snapshots plus API confirmation before changing payment state.
- Serialize order updates and recover when native payment completion returns `false` from save or status updates.
- Check ownership when updating event reservations, and purge at most 100 expired records per reservation.
- Continue reconciliation in later batches after the first 50 orders, so older pending orders also get checked.

### Fixed
- When the checkout could not replace an order's invoice (BUG-166), the order
  note read "Paymos payment amount needs manual review." although the block
  also follows a mode or project change, and the buyer read "Paymos payment
  error: unable to create invoice." (BUG-181). The note is now "Paymos payment
  needs manual review." followed by the SDK's summary of the old invoice's
  state, and the buyer reads the SDK's buyer message, "The store needs to
  review this order before payment can continue. Please contact the store."
  Both strings are in the `.pot` and translated in every `.po`/`.mo`.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the order total, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the order is put on hold with a note naming the old
  invoice.
- Entries that were present, non-empty and still English — `Connect Paymos` in
  German and Spanish, the plugin name in Turkish, the plugin name and
  `Webhook URL` in Chinese — and one string missing from every catalogue
  (`in the invoice currency`, the fallback in the underpayment notice).
- The reconciler compared amounts as strings. The snapshot is written with two
  decimals and the server echoes a fiat amount at the currency's own scale, so a
  JPY order (`2500.00` against `2500`) never matched and the fallback for a lost
  webhook skipped it on every run. Amounts are now compared numerically.
- The reconciler re-applied final statuses every ten minutes. Cancelled and
  failed orders were fetched and re-noted on each run — thirty cancellations
  meant thousands of identical notes and API calls a day — and, sharing one
  "newest 50" window with them, an order stuck on hold could fall out of reach.
  Orders whose invoice is already final are no longer fetched, an unchanged
  status writes nothing, waiting orders get their own window, and an invoice
  that was simply not paid yet is no longer described as a rolled-back payment.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- Paying again for a failed or re-opened order led to a dead invoice. The
  order kept its `external_order_id`, and the server answers a repeated id with
  the same invoice — underpaid, expired or cancelled — so both checkout and
  **Pay invoice** in My Account sent the buyer to a checkout that could no
  longer be paid. Such an order now gets a fresh invoice, **Pay invoice** is
  offered only while the invoice is still open, and the invoice deadline is
  kept on the order.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- A second invoice could be cut while the first could still be paid. Picking a
  network moves the invoice deadline on the server (`now + PaymentTtl`) and
  sends no webhook, but the order kept the deadline from creation; once that
  passed, paying the order again minted a new `external_order_id` without asking
  the server. The stored id is now always tried first — the server answers it
  with the live invoice — and a new invoice is cut only if the server says the
  old one ended unpaid or was never started. An invoice the server holds open
  (network picked, funds confirming, part paid) is kept, and its status and
  deadline are refreshed on the order. A stored id from another environment or
  project gets a new one, since the server refuses it there.

## [1.4.5] - 2026-10-24

- chore: rebuild canonical CMS package

- Compare amounts as exact decimals and require complete invoice snapshots plus API confirmation before changing payment state.
- Serialize order updates and recover when native payment completion returns `false` from save or status updates.
- Check ownership when updating event reservations, and purge at most 100 expired records per reservation.
- Continue reconciliation in later batches after the first 50 orders, so older pending orders also get checked.

### Fixed
- When the checkout could not replace an order's invoice (BUG-166), the order
  note read "Paymos payment amount needs manual review." although the block
  also follows a mode or project change, and the buyer read "Paymos payment
  error: unable to create invoice." (BUG-181). The note is now "Paymos payment
  needs manual review." followed by the SDK's summary of the old invoice's
  state, and the buyer reads the SDK's buyer message, "The store needs to
  review this order before payment can continue. Please contact the store."
  Both strings are in the `.pot` and translated in every `.po`/`.mo`.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the order total, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the order is put on hold with a note naming the old
  invoice.
- Entries that were present, non-empty and still English — `Connect Paymos` in
  German and Spanish, the plugin name in Turkish, the plugin name and
  `Webhook URL` in Chinese — and one string missing from every catalogue
  (`in the invoice currency`, the fallback in the underpayment notice).
- The reconciler compared amounts as strings. The snapshot is written with two
  decimals and the server echoes a fiat amount at the currency's own scale, so a
  JPY order (`2500.00` against `2500`) never matched and the fallback for a lost
  webhook skipped it on every run. Amounts are now compared numerically.
- The reconciler re-applied final statuses every ten minutes. Cancelled and
  failed orders were fetched and re-noted on each run — thirty cancellations
  meant thousands of identical notes and API calls a day — and, sharing one
  "newest 50" window with them, an order stuck on hold could fall out of reach.
  Orders whose invoice is already final are no longer fetched, an unchanged
  status writes nothing, waiting orders get their own window, and an invoice
  that was simply not paid yet is no longer described as a rolled-back payment.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- Paying again for a failed or re-opened order led to a dead invoice. The
  order kept its `external_order_id`, and the server answers a repeated id with
  the same invoice — underpaid, expired or cancelled — so both checkout and
  **Pay invoice** in My Account sent the buyer to a checkout that could no
  longer be paid. Such an order now gets a fresh invoice, **Pay invoice** is
  offered only while the invoice is still open, and the invoice deadline is
  kept on the order.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- A second invoice could be cut while the first could still be paid. Picking a
  network moves the invoice deadline on the server (`now + PaymentTtl`) and
  sends no webhook, but the order kept the deadline from creation; once that
  passed, paying the order again minted a new `external_order_id` without asking
  the server. The stored id is now always tried first — the server answers it
  with the live invoice — and a new invoice is cut only if the server says the
  old one ended unpaid or was never started. An invoice the server holds open
  (network picked, funds confirming, part paid) is kept, and its status and
  deadline are refreshed on the order. A stored id from another environment or
  project gets a new one, since the server refuses it there.

## [1.4.4] - 2026-10-24

- fix(wordpress): keep compatibility declaration in readme only

- Compare amounts as exact decimals and require complete invoice snapshots plus API confirmation before changing payment state.
- Serialize order updates and recover when native payment completion returns `false` from save or status updates.
- Check ownership when updating event reservations, and purge at most 100 expired records per reservation.
- Continue reconciliation in later batches after the first 50 orders, so older pending orders also get checked.

### Fixed
- When the checkout could not replace an order's invoice (BUG-166), the order
  note read "Paymos payment amount needs manual review." although the block
  also follows a mode or project change, and the buyer read "Paymos payment
  error: unable to create invoice." (BUG-181). The note is now "Paymos payment
  needs manual review." followed by the SDK's summary of the old invoice's
  state, and the buyer reads the SDK's buyer message, "The store needs to
  review this order before payment can continue. Please contact the store."
  Both strings are in the `.pot` and translated in every `.po`/`.mo`.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the order total, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the order is put on hold with a note naming the old
  invoice.
- Entries that were present, non-empty and still English — `Connect Paymos` in
  German and Spanish, the plugin name in Turkish, the plugin name and
  `Webhook URL` in Chinese — and one string missing from every catalogue
  (`in the invoice currency`, the fallback in the underpayment notice).
- The reconciler compared amounts as strings. The snapshot is written with two
  decimals and the server echoes a fiat amount at the currency's own scale, so a
  JPY order (`2500.00` against `2500`) never matched and the fallback for a lost
  webhook skipped it on every run. Amounts are now compared numerically.
- The reconciler re-applied final statuses every ten minutes. Cancelled and
  failed orders were fetched and re-noted on each run — thirty cancellations
  meant thousands of identical notes and API calls a day — and, sharing one
  "newest 50" window with them, an order stuck on hold could fall out of reach.
  Orders whose invoice is already final are no longer fetched, an unchanged
  status writes nothing, waiting orders get their own window, and an invoice
  that was simply not paid yet is no longer described as a rolled-back payment.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- Paying again for a failed or re-opened order led to a dead invoice. The
  order kept its `external_order_id`, and the server answers a repeated id with
  the same invoice — underpaid, expired or cancelled — so both checkout and
  **Pay invoice** in My Account sent the buyer to a checkout that could no
  longer be paid. Such an order now gets a fresh invoice, **Pay invoice** is
  offered only while the invoice is still open, and the invoice deadline is
  kept on the order.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- A second invoice could be cut while the first could still be paid. Picking a
  network moves the invoice deadline on the server (`now + PaymentTtl`) and
  sends no webhook, but the order kept the deadline from creation; once that
  passed, paying the order again minted a new `external_order_id` without asking
  the server. The stored id is now always tried first — the server answers it
  with the live invoice — and a new invoice is cut only if the server says the
  old one ended unpaid or was never started. An invoice the server holds open
  (network picked, funds confirming, part paid) is kept, and its status and
  deadline are refreshed on the order. A stored id from another environment or
  project gets a new one, since the server refuses it there.

## [1.4.3] - 2026-10-23

- chore: rebuild canonical CMS package

- Compare amounts as exact decimals and require complete invoice snapshots plus API confirmation before changing payment state.
- Serialize order updates and recover when native payment completion returns `false` from save or status updates.
- Check ownership when updating event reservations, and purge at most 100 expired records per reservation.
- Continue reconciliation in later batches after the first 50 orders, so older pending orders also get checked.

### Fixed
- When the checkout could not replace an order's invoice (BUG-166), the order
  note read "Paymos payment amount needs manual review." although the block
  also follows a mode or project change, and the buyer read "Paymos payment
  error: unable to create invoice." (BUG-181). The note is now "Paymos payment
  needs manual review." followed by the SDK's summary of the old invoice's
  state, and the buyer reads the SDK's buyer message, "The store needs to
  review this order before payment can continue. Please contact the store."
  Both strings are in the `.pot` and translated in every `.po`/`.mo`.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the order total, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the order is put on hold with a note naming the old
  invoice.
- Entries that were present, non-empty and still English — `Connect Paymos` in
  German and Spanish, the plugin name in Turkish, the plugin name and
  `Webhook URL` in Chinese — and one string missing from every catalogue
  (`in the invoice currency`, the fallback in the underpayment notice).
- The reconciler compared amounts as strings. The snapshot is written with two
  decimals and the server echoes a fiat amount at the currency's own scale, so a
  JPY order (`2500.00` against `2500`) never matched and the fallback for a lost
  webhook skipped it on every run. Amounts are now compared numerically.
- The reconciler re-applied final statuses every ten minutes. Cancelled and
  failed orders were fetched and re-noted on each run — thirty cancellations
  meant thousands of identical notes and API calls a day — and, sharing one
  "newest 50" window with them, an order stuck on hold could fall out of reach.
  Orders whose invoice is already final are no longer fetched, an unchanged
  status writes nothing, waiting orders get their own window, and an invoice
  that was simply not paid yet is no longer described as a rolled-back payment.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- Paying again for a failed or re-opened order led to a dead invoice. The
  order kept its `external_order_id`, and the server answers a repeated id with
  the same invoice — underpaid, expired or cancelled — so both checkout and
  **Pay invoice** in My Account sent the buyer to a checkout that could no
  longer be paid. Such an order now gets a fresh invoice, **Pay invoice** is
  offered only while the invoice is still open, and the invoice deadline is
  kept on the order.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- A second invoice could be cut while the first could still be paid. Picking a
  network moves the invoice deadline on the server (`now + PaymentTtl`) and
  sends no webhook, but the order kept the deadline from creation; once that
  passed, paying the order again minted a new `external_order_id` without asking
  the server. The stored id is now always tried first — the server answers it
  with the live invoice — and a new invoice is cut only if the server says the
  old one ended unpaid or was never started. An invoice the server holds open
  (network picked, funds confirming, part paid) is kept, and its status and
  deadline are refreshed on the order. A stored id from another environment or
  project gets a new one, since the server refuses it there.

## [1.4.2] - 2026-10-23

- fix(plugins): harden WordPress payment recovery and release packages
- chore: bundle Paymos PHP SDK v1.6.1
- chore: rebuild canonical CMS package

- Compare amounts as exact decimals and require complete invoice snapshots plus API confirmation before changing payment state.
- Serialize order updates and recover when native payment completion returns `false` from save or status updates.
- Check ownership when updating event reservations, and purge at most 100 expired records per reservation.
- Continue reconciliation in later batches after the first 50 orders, so older pending orders also get checked.

### Fixed
- When the checkout could not replace an order's invoice (BUG-166), the order
  note read "Paymos payment amount needs manual review." although the block
  also follows a mode or project change, and the buyer read "Paymos payment
  error: unable to create invoice." (BUG-181). The note is now "Paymos payment
  needs manual review." followed by the SDK's summary of the old invoice's
  state, and the buyer reads the SDK's buyer message, "The store needs to
  review this order before payment can continue. Please contact the store."
  Both strings are in the `.pot` and translated in every `.po`/`.mo`.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the order total, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the order is put on hold with a note naming the old
  invoice.
- Entries that were present, non-empty and still English — `Connect Paymos` in
  German and Spanish, the plugin name in Turkish, the plugin name and
  `Webhook URL` in Chinese — and one string missing from every catalogue
  (`in the invoice currency`, the fallback in the underpayment notice).
- The reconciler compared amounts as strings. The snapshot is written with two
  decimals and the server echoes a fiat amount at the currency's own scale, so a
  JPY order (`2500.00` against `2500`) never matched and the fallback for a lost
  webhook skipped it on every run. Amounts are now compared numerically.
- The reconciler re-applied final statuses every ten minutes. Cancelled and
  failed orders were fetched and re-noted on each run — thirty cancellations
  meant thousands of identical notes and API calls a day — and, sharing one
  "newest 50" window with them, an order stuck on hold could fall out of reach.
  Orders whose invoice is already final are no longer fetched, an unchanged
  status writes nothing, waiting orders get their own window, and an invoice
  that was simply not paid yet is no longer described as a rolled-back payment.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- Paying again for a failed or re-opened order led to a dead invoice. The
  order kept its `external_order_id`, and the server answers a repeated id with
  the same invoice — underpaid, expired or cancelled — so both checkout and
  **Pay invoice** in My Account sent the buyer to a checkout that could no
  longer be paid. Such an order now gets a fresh invoice, **Pay invoice** is
  offered only while the invoice is still open, and the invoice deadline is
  kept on the order.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- A second invoice could be cut while the first could still be paid. Picking a
  network moves the invoice deadline on the server (`now + PaymentTtl`) and
  sends no webhook, but the order kept the deadline from creation; once that
  passed, paying the order again minted a new `external_order_id` without asking
  the server. The stored id is now always tried first — the server answers it
  with the live invoice — and a new invoice is cut only if the server says the
  old one ended unpaid or was never started. An invoice the server holds open
  (network picked, funds confirming, part paid) is kept, and its status and
  deadline are refreshed on the order. A stored id from another environment or
  project gets a new one, since the server refuses it there.

## [1.4.1] - 2026-10-14

- Fix invoice-late-payment audit findings (tasks 4.1-4.8)

### Fixed
- When the checkout could not replace an order's invoice (BUG-166), the order
  note read "Paymos payment amount needs manual review." although the block
  also follows a mode or project change, and the buyer read "Paymos payment
  error: unable to create invoice." (BUG-181). The note is now "Paymos payment
  needs manual review." followed by the SDK's summary of the old invoice's
  state, and the buyer reads the SDK's buyer message, "The store needs to
  review this order before payment can continue. Please contact the store."
  Both strings are in the `.pot` and translated in every `.po`/`.mo`.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the order total, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the order is put on hold with a note naming the old
  invoice.
- Entries that were present, non-empty and still English — `Connect Paymos` in
  German and Spanish, the plugin name in Turkish, the plugin name and
  `Webhook URL` in Chinese — and one string missing from every catalogue
  (`in the invoice currency`, the fallback in the underpayment notice).
- The reconciler compared amounts as strings. The snapshot is written with two
  decimals and the server echoes a fiat amount at the currency's own scale, so a
  JPY order (`2500.00` against `2500`) never matched and the fallback for a lost
  webhook skipped it on every run. Amounts are now compared numerically.
- The reconciler re-applied final statuses every ten minutes. Cancelled and
  failed orders were fetched and re-noted on each run — thirty cancellations
  meant thousands of identical notes and API calls a day — and, sharing one
  "newest 50" window with them, an order stuck on hold could fall out of reach.
  Orders whose invoice is already final are no longer fetched, an unchanged
  status writes nothing, waiting orders get their own window, and an invoice
  that was simply not paid yet is no longer described as a rolled-back payment.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- Paying again for a failed or re-opened order led to a dead invoice. The
  order kept its `external_order_id`, and the server answers a repeated id with
  the same invoice — underpaid, expired or cancelled — so both checkout and
  **Pay invoice** in My Account sent the buyer to a checkout that could no
  longer be paid. Such an order now gets a fresh invoice, **Pay invoice** is
  offered only while the invoice is still open, and the invoice deadline is
  kept on the order.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- A second invoice could be cut while the first could still be paid. Picking a
  network moves the invoice deadline on the server (`now + PaymentTtl`) and
  sends no webhook, but the order kept the deadline from creation; once that
  passed, paying the order again minted a new `external_order_id` without asking
  the server. The stored id is now always tried first — the server answers it
  with the live invoice — and a new invoice is cut only if the server says the
  old one ended unpaid or was never started. An invoice the server holds open
  (network picked, funds confirming, part paid) is kept, and its status and
  deadline are refreshed on the order. A stored id from another environment or
  project gets a new one, since the server refuses it there.

## [1.4.0] - 2026-10-11

- feat(invoices): accept full late payments without reopening invoices
- chore: bundle Paymos PHP SDK v1.6.0

### Fixed
- When the checkout could not replace an order's invoice (BUG-166), the order
  note read "Paymos payment amount needs manual review." although the block
  also follows a mode or project change, and the buyer read "Paymos payment
  error: unable to create invoice." (BUG-181). The note is now "Paymos payment
  needs manual review." followed by the SDK's summary of the old invoice's
  state, and the buyer reads the SDK's buyer message, "The store needs to
  review this order before payment can continue. Please contact the store."
  Both strings are in the `.pot` and translated in every `.po`/`.mo`.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the order total, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the order is put on hold with a note naming the old
  invoice.
- Entries that were present, non-empty and still English — `Connect Paymos` in
  German and Spanish, the plugin name in Turkish, the plugin name and
  `Webhook URL` in Chinese — and one string missing from every catalogue
  (`in the invoice currency`, the fallback in the underpayment notice).
- The reconciler compared amounts as strings. The snapshot is written with two
  decimals and the server echoes a fiat amount at the currency's own scale, so a
  JPY order (`2500.00` against `2500`) never matched and the fallback for a lost
  webhook skipped it on every run. Amounts are now compared numerically.
- The reconciler re-applied final statuses every ten minutes. Cancelled and
  failed orders were fetched and re-noted on each run — thirty cancellations
  meant thousands of identical notes and API calls a day — and, sharing one
  "newest 50" window with them, an order stuck on hold could fall out of reach.
  Orders whose invoice is already final are no longer fetched, an unchanged
  status writes nothing, waiting orders get their own window, and an invoice
  that was simply not paid yet is no longer described as a rolled-back payment.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- Paying again for a failed or re-opened order led to a dead invoice. The
  order kept its `external_order_id`, and the server answers a repeated id with
  the same invoice — underpaid, expired or cancelled — so both checkout and
  **Pay invoice** in My Account sent the buyer to a checkout that could no
  longer be paid. Such an order now gets a fresh invoice, **Pay invoice** is
  offered only while the invoice is still open, and the invoice deadline is
  kept on the order.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- A second invoice could be cut while the first could still be paid. Picking a
  network moves the invoice deadline on the server (`now + PaymentTtl`) and
  sends no webhook, but the order kept the deadline from creation; once that
  passed, paying the order again minted a new `external_order_id` without asking
  the server. The stored id is now always tried first — the server answers it
  with the live invoice — and a new invoice is cut only if the server says the
  old one ended unpaid or was never started. An invoice the server holds open
  (network picked, funds confirming, part paid) is kept, and its status and
  deadline are refreshed on the order. A stored id from another environment or
  project gets a new one, since the server refuses it there.

## [1.3.22] - 2026-10-07

- docs(plugins): переводы сообщения о заблокированной замене счёта и сверка минимальных версий
- fix(plugins): BUG-181 WooCommerce и CS-Cart называют настоящую причину и переводят текст покупателю; минимум PHP для OpenCart — 8.0
- fix(plugins): BUG-166 старый счёт закрывается на сервере до выпуска нового; открытый, оплаченный или 404 — в ручную проверку
- fix(woocommerce): BUG-163 второй счёт не выпускается, пока сервер держит первый открытым
- fix(plugins): BUG-103 вебхук, который ещё обрабатывается, больше не отвечается 200 «duplicate»
- fix(plugins): BUG-090 оплата больше не ведёт на истёкший или проваленный счёт Paymos
- fix(plugins): BUG-135 поздний нефинальный вебхук больше не оживляет проваленный или отменённый заказ
- fix(plugins): BUG-133 BUG-134 реконсилятор WooCommerce сверяет суммы численно и не переигрывает финальные статусы
- chore: bundle Paymos PHP SDK v1.5.0
- chore: rebuild canonical CMS package

### Fixed
- When the checkout could not replace an order's invoice (BUG-166), the order
  note read "Paymos payment amount needs manual review." although the block
  also follows a mode or project change, and the buyer read "Paymos payment
  error: unable to create invoice." (BUG-181). The note is now "Paymos payment
  needs manual review." followed by the SDK's summary of the old invoice's
  state, and the buyer reads the SDK's buyer message, "The store needs to
  review this order before payment can continue. Please contact the store."
  Both strings are in the `.pot` and translated in every `.po`/`.mo`.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the order total, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the order is put on hold with a note naming the old
  invoice.
- Entries that were present, non-empty and still English — `Connect Paymos` in
  German and Spanish, the plugin name in Turkish, the plugin name and
  `Webhook URL` in Chinese — and one string missing from every catalogue
  (`in the invoice currency`, the fallback in the underpayment notice).
- The reconciler compared amounts as strings. The snapshot is written with two
  decimals and the server echoes a fiat amount at the currency's own scale, so a
  JPY order (`2500.00` against `2500`) never matched and the fallback for a lost
  webhook skipped it on every run. Amounts are now compared numerically.
- The reconciler re-applied final statuses every ten minutes. Cancelled and
  failed orders were fetched and re-noted on each run — thirty cancellations
  meant thousands of identical notes and API calls a day — and, sharing one
  "newest 50" window with them, an order stuck on hold could fall out of reach.
  Orders whose invoice is already final are no longer fetched, an unchanged
  status writes nothing, waiting orders get their own window, and an invoice
  that was simply not paid yet is no longer described as a rolled-back payment.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- Paying again for a failed or re-opened order led to a dead invoice. The
  order kept its `external_order_id`, and the server answers a repeated id with
  the same invoice — underpaid, expired or cancelled — so both checkout and
  **Pay invoice** in My Account sent the buyer to a checkout that could no
  longer be paid. Such an order now gets a fresh invoice, **Pay invoice** is
  offered only while the invoice is still open, and the invoice deadline is
  kept on the order.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- A second invoice could be cut while the first could still be paid. Picking a
  network moves the invoice deadline on the server (`now + PaymentTtl`) and
  sends no webhook, but the order kept the deadline from creation; once that
  passed, paying the order again minted a new `external_order_id` without asking
  the server. The stored id is now always tried first — the server answers it
  with the live invoice — and a new invoice is cut only if the server says the
  old one ended unpaid or was never started. An invoice the server holds open
  (network picked, funds confirming, part paid) is kept, and its status and
  deadline are refreshed on the order. A stored id from another environment or
  project gets a new one, since the server refuses it there.

## [1.3.21] - 2026-10-07

- chore: rebuild canonical CMS package

### Fixed
- When the checkout could not replace an order's invoice (BUG-166), the order
  note read "Paymos payment amount needs manual review." although the block
  also follows a mode or project change, and the buyer read "Paymos payment
  error: unable to create invoice." (BUG-181). The note is now "Paymos payment
  needs manual review." followed by the SDK's summary of the old invoice's
  state, and the buyer reads the SDK's buyer message, "The store needs to
  review this order before payment can continue. Please contact the store."
  Both strings are in the `.pot` and translated in every `.po`/`.mo`.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the order total, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the order is put on hold with a note naming the old
  invoice.
- Entries that were present, non-empty and still English — `Connect Paymos` in
  German and Spanish, the plugin name in Turkish, the plugin name and
  `Webhook URL` in Chinese — and one string missing from every catalogue
  (`in the invoice currency`, the fallback in the underpayment notice).
- The reconciler compared amounts as strings. The snapshot is written with two
  decimals and the server echoes a fiat amount at the currency's own scale, so a
  JPY order (`2500.00` against `2500`) never matched and the fallback for a lost
  webhook skipped it on every run. Amounts are now compared numerically.
- The reconciler re-applied final statuses every ten minutes. Cancelled and
  failed orders were fetched and re-noted on each run — thirty cancellations
  meant thousands of identical notes and API calls a day — and, sharing one
  "newest 50" window with them, an order stuck on hold could fall out of reach.
  Orders whose invoice is already final are no longer fetched, an unchanged
  status writes nothing, waiting orders get their own window, and an invoice
  that was simply not paid yet is no longer described as a rolled-back payment.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- Paying again for a failed or re-opened order led to a dead invoice. The
  order kept its `external_order_id`, and the server answers a repeated id with
  the same invoice — underpaid, expired or cancelled — so both checkout and
  **Pay invoice** in My Account sent the buyer to a checkout that could no
  longer be paid. Such an order now gets a fresh invoice, **Pay invoice** is
  offered only while the invoice is still open, and the invoice deadline is
  kept on the order.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- A second invoice could be cut while the first could still be paid. Picking a
  network moves the invoice deadline on the server (`now + PaymentTtl`) and
  sends no webhook, but the order kept the deadline from creation; once that
  passed, paying the order again minted a new `external_order_id` without asking
  the server. The stored id is now always tried first — the server answers it
  with the live invoice — and a new invoice is cut only if the server says the
  old one ended unpaid or was never started. An invoice the server holds open
  (network picked, funds confirming, part paid) is kept, and its status and
  deadline are refreshed on the order. A stored id from another environment or
  project gets a new one, since the server refuses it there.

## [1.3.20] - 2026-10-07

- chore: rebuild canonical CMS package

### Fixed
- When the checkout could not replace an order's invoice (BUG-166), the order
  note read "Paymos payment amount needs manual review." although the block
  also follows a mode or project change, and the buyer read "Paymos payment
  error: unable to create invoice." (BUG-181). The note is now "Paymos payment
  needs manual review." followed by the SDK's summary of the old invoice's
  state, and the buyer reads the SDK's buyer message, "The store needs to
  review this order before payment can continue. Please contact the store."
  Both strings are in the `.pot` and translated in every `.po`/`.mo`.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the order total, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the order is put on hold with a note naming the old
  invoice.
- Entries that were present, non-empty and still English — `Connect Paymos` in
  German and Spanish, the plugin name in Turkish, the plugin name and
  `Webhook URL` in Chinese — and one string missing from every catalogue
  (`in the invoice currency`, the fallback in the underpayment notice).
- The reconciler compared amounts as strings. The snapshot is written with two
  decimals and the server echoes a fiat amount at the currency's own scale, so a
  JPY order (`2500.00` against `2500`) never matched and the fallback for a lost
  webhook skipped it on every run. Amounts are now compared numerically.
- The reconciler re-applied final statuses every ten minutes. Cancelled and
  failed orders were fetched and re-noted on each run — thirty cancellations
  meant thousands of identical notes and API calls a day — and, sharing one
  "newest 50" window with them, an order stuck on hold could fall out of reach.
  Orders whose invoice is already final are no longer fetched, an unchanged
  status writes nothing, waiting orders get their own window, and an invoice
  that was simply not paid yet is no longer described as a rolled-back payment.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- Paying again for a failed or re-opened order led to a dead invoice. The
  order kept its `external_order_id`, and the server answers a repeated id with
  the same invoice — underpaid, expired or cancelled — so both checkout and
  **Pay invoice** in My Account sent the buyer to a checkout that could no
  longer be paid. Such an order now gets a fresh invoice, **Pay invoice** is
  offered only while the invoice is still open, and the invoice deadline is
  kept on the order.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- A second invoice could be cut while the first could still be paid. Picking a
  network moves the invoice deadline on the server (`now + PaymentTtl`) and
  sends no webhook, but the order kept the deadline from creation; once that
  passed, paying the order again minted a new `external_order_id` without asking
  the server. The stored id is now always tried first — the server answers it
  with the live invoice — and a new invoice is cut only if the server says the
  old one ended unpaid or was never started. An invoice the server holds open
  (network picked, funds confirming, part paid) is kept, and its status and
  deadline are refreshed on the order. A stored id from another environment or
  project gets a new one, since the server refuses it there.

## [1.3.19] - 2026-10-07

- chore: rebuild canonical CMS package

### Fixed
- When the checkout could not replace an order's invoice (BUG-166), the order
  note read "Paymos payment amount needs manual review." although the block
  also follows a mode or project change, and the buyer read "Paymos payment
  error: unable to create invoice." (BUG-181). The note is now "Paymos payment
  needs manual review." followed by the SDK's summary of the old invoice's
  state, and the buyer reads the SDK's buyer message, "The store needs to
  review this order before payment can continue. Please contact the store."
  Both strings are in the `.pot` and translated in every `.po`/`.mo`.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the order total, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the order is put on hold with a note naming the old
  invoice.
- Entries that were present, non-empty and still English — `Connect Paymos` in
  German and Spanish, the plugin name in Turkish, the plugin name and
  `Webhook URL` in Chinese — and one string missing from every catalogue
  (`in the invoice currency`, the fallback in the underpayment notice).
- The reconciler compared amounts as strings. The snapshot is written with two
  decimals and the server echoes a fiat amount at the currency's own scale, so a
  JPY order (`2500.00` against `2500`) never matched and the fallback for a lost
  webhook skipped it on every run. Amounts are now compared numerically.
- The reconciler re-applied final statuses every ten minutes. Cancelled and
  failed orders were fetched and re-noted on each run — thirty cancellations
  meant thousands of identical notes and API calls a day — and, sharing one
  "newest 50" window with them, an order stuck on hold could fall out of reach.
  Orders whose invoice is already final are no longer fetched, an unchanged
  status writes nothing, waiting orders get their own window, and an invoice
  that was simply not paid yet is no longer described as a rolled-back payment.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- Paying again for a failed or re-opened order led to a dead invoice. The
  order kept its `external_order_id`, and the server answers a repeated id with
  the same invoice — underpaid, expired or cancelled — so both checkout and
  **Pay invoice** in My Account sent the buyer to a checkout that could no
  longer be paid. Such an order now gets a fresh invoice, **Pay invoice** is
  offered only while the invoice is still open, and the invoice deadline is
  kept on the order.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- A second invoice could be cut while the first could still be paid. Picking a
  network moves the invoice deadline on the server (`now + PaymentTtl`) and
  sends no webhook, but the order kept the deadline from creation; once that
  passed, paying the order again minted a new `external_order_id` without asking
  the server. The stored id is now always tried first — the server answers it
  with the live invoice — and a new invoice is cut only if the server says the
  old one ended unpaid or was never started. An invoice the server holds open
  (network picked, funds confirming, part paid) is kept, and its status and
  deadline are refreshed on the order. A stored id from another environment or
  project gets a new one, since the server refuses it there.

## [1.3.18] - 2026-09-29

- chore: bundle Paymos PHP SDK v1.5.0

### Fixed
- When the checkout could not replace an order's invoice (BUG-166), the order
  note read "Paymos payment amount needs manual review." although the block
  also follows a mode or project change, and the buyer read "Paymos payment
  error: unable to create invoice." (BUG-181). The note is now "Paymos payment
  needs manual review." followed by the SDK's summary of the old invoice's
  state, and the buyer reads the SDK's buyer message, "The store needs to
  review this order before payment can continue. Please contact the store."
  Both strings are in the `.pot` and translated in every `.po`/`.mo`.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the order total, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the order is put on hold with a note naming the old
  invoice.
- Entries that were present, non-empty and still English — `Connect Paymos` in
  German and Spanish, the plugin name in Turkish, the plugin name and
  `Webhook URL` in Chinese — and one string missing from every catalogue
  (`in the invoice currency`, the fallback in the underpayment notice).
- The reconciler compared amounts as strings. The snapshot is written with two
  decimals and the server echoes a fiat amount at the currency's own scale, so a
  JPY order (`2500.00` against `2500`) never matched and the fallback for a lost
  webhook skipped it on every run. Amounts are now compared numerically.
- The reconciler re-applied final statuses every ten minutes. Cancelled and
  failed orders were fetched and re-noted on each run — thirty cancellations
  meant thousands of identical notes and API calls a day — and, sharing one
  "newest 50" window with them, an order stuck on hold could fall out of reach.
  Orders whose invoice is already final are no longer fetched, an unchanged
  status writes nothing, waiting orders get their own window, and an invoice
  that was simply not paid yet is no longer described as a rolled-back payment.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- Paying again for a failed or re-opened order led to a dead invoice. The
  order kept its `external_order_id`, and the server answers a repeated id with
  the same invoice — underpaid, expired or cancelled — so both checkout and
  **Pay invoice** in My Account sent the buyer to a checkout that could no
  longer be paid. Such an order now gets a fresh invoice, **Pay invoice** is
  offered only while the invoice is still open, and the invoice deadline is
  kept on the order.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- A second invoice could be cut while the first could still be paid. Picking a
  network moves the invoice deadline on the server (`now + PaymentTtl`) and
  sends no webhook, but the order kept the deadline from creation; once that
  passed, paying the order again minted a new `external_order_id` without asking
  the server. The stored id is now always tried first — the server answers it
  with the live invoice — and a new invoice is cut only if the server says the
  old one ended unpaid or was never started. An invoice the server holds open
  (network picked, funds confirming, part paid) is kept, and its status and
  deadline are refreshed on the order. A stored id from another environment or
  project gets a new one, since the server refuses it there.

## [1.3.17] - 2026-09-26

- chore: bundle Paymos PHP SDK v1.4.4

### Fixed
- When the checkout could not replace an order's invoice (BUG-166), the order
  note read "Paymos payment amount needs manual review." although the block
  also follows a mode or project change, and the buyer read "Paymos payment
  error: unable to create invoice." (BUG-181). The note is now "Paymos payment
  needs manual review." followed by the SDK's summary of the old invoice's
  state, and the buyer reads the SDK's buyer message, "The store needs to
  review this order before payment can continue. Please contact the store."
  Both strings are in the `.pot` and translated in every `.po`/`.mo`.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the order total, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the order is put on hold with a note naming the old
  invoice.
- Entries that were present, non-empty and still English — `Connect Paymos` in
  German and Spanish, the plugin name in Turkish, the plugin name and
  `Webhook URL` in Chinese — and one string missing from every catalogue
  (`in the invoice currency`, the fallback in the underpayment notice).
- The reconciler compared amounts as strings. The snapshot is written with two
  decimals and the server echoes a fiat amount at the currency's own scale, so a
  JPY order (`2500.00` against `2500`) never matched and the fallback for a lost
  webhook skipped it on every run. Amounts are now compared numerically.
- The reconciler re-applied final statuses every ten minutes. Cancelled and
  failed orders were fetched and re-noted on each run — thirty cancellations
  meant thousands of identical notes and API calls a day — and, sharing one
  "newest 50" window with them, an order stuck on hold could fall out of reach.
  Orders whose invoice is already final are no longer fetched, an unchanged
  status writes nothing, waiting orders get their own window, and an invoice
  that was simply not paid yet is no longer described as a rolled-back payment.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- Paying again for a failed or re-opened order led to a dead invoice. The
  order kept its `external_order_id`, and the server answers a repeated id with
  the same invoice — underpaid, expired or cancelled — so both checkout and
  **Pay invoice** in My Account sent the buyer to a checkout that could no
  longer be paid. Such an order now gets a fresh invoice, **Pay invoice** is
  offered only while the invoice is still open, and the invoice deadline is
  kept on the order.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- A second invoice could be cut while the first could still be paid. Picking a
  network moves the invoice deadline on the server (`now + PaymentTtl`) and
  sends no webhook, but the order kept the deadline from creation; once that
  passed, paying the order again minted a new `external_order_id` without asking
  the server. The stored id is now always tried first — the server answers it
  with the live invoice — and a new invoice is cut only if the server says the
  old one ended unpaid or was never started. An invoice the server holds open
  (network picked, funds confirming, part paid) is kept, and its status and
  deadline are refreshed on the order. A stored id from another environment or
  project gets a new one, since the server refuses it there.

## [1.3.16] - 2026-09-25

- docs(plugins): переводы сообщения о заблокированной замене счёта и сверка минимальных версий
- fix(plugins): BUG-181 WooCommerce и CS-Cart называют настоящую причину и переводят текст покупателю; минимум PHP для OpenCart — 8.0
- chore: rebuild canonical CMS package

### Fixed
- When the checkout could not replace an order's invoice (BUG-166), the order
  note read "Paymos payment amount needs manual review." although the block
  also follows a mode or project change, and the buyer read "Paymos payment
  error: unable to create invoice." (BUG-181). The note is now "Paymos payment
  needs manual review." followed by the SDK's summary of the old invoice's
  state, and the buyer reads the SDK's buyer message, "The store needs to
  review this order before payment can continue. Please contact the store."
  Both strings are in the `.pot` and translated in every `.po`/`.mo`.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the order total, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the order is put on hold with a note naming the old
  invoice.
- Entries that were present, non-empty and still English — `Connect Paymos` in
  German and Spanish, the plugin name in Turkish, the plugin name and
  `Webhook URL` in Chinese — and one string missing from every catalogue
  (`in the invoice currency`, the fallback in the underpayment notice).
- The reconciler compared amounts as strings. The snapshot is written with two
  decimals and the server echoes a fiat amount at the currency's own scale, so a
  JPY order (`2500.00` against `2500`) never matched and the fallback for a lost
  webhook skipped it on every run. Amounts are now compared numerically.
- The reconciler re-applied final statuses every ten minutes. Cancelled and
  failed orders were fetched and re-noted on each run — thirty cancellations
  meant thousands of identical notes and API calls a day — and, sharing one
  "newest 50" window with them, an order stuck on hold could fall out of reach.
  Orders whose invoice is already final are no longer fetched, an unchanged
  status writes nothing, waiting orders get their own window, and an invoice
  that was simply not paid yet is no longer described as a rolled-back payment.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- Paying again for a failed or re-opened order led to a dead invoice. The
  order kept its `external_order_id`, and the server answers a repeated id with
  the same invoice — underpaid, expired or cancelled — so both checkout and
  **Pay invoice** in My Account sent the buyer to a checkout that could no
  longer be paid. Such an order now gets a fresh invoice, **Pay invoice** is
  offered only while the invoice is still open, and the invoice deadline is
  kept on the order.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- A second invoice could be cut while the first could still be paid. Picking a
  network moves the invoice deadline on the server (`now + PaymentTtl`) and
  sends no webhook, but the order kept the deadline from creation; once that
  passed, paying the order again minted a new `external_order_id` without asking
  the server. The stored id is now always tried first — the server answers it
  with the live invoice — and a new invoice is cut only if the server says the
  old one ended unpaid or was never started. An invoice the server holds open
  (network picked, funds confirming, part paid) is kept, and its status and
  deadline are refreshed on the order. A stored id from another environment or
  project gets a new one, since the server refuses it there.

## [1.3.15] - 2026-09-25

- fix(plugins): BUG-166 старый счёт закрывается на сервере до выпуска нового; открытый, оплаченный или 404 — в ручную проверку
- chore: bundle Paymos PHP SDK v1.4.3
- chore: rebuild canonical CMS package

### Fixed
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the order total, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the order is put on hold with a note naming the old
  invoice.
- Entries that were present, non-empty and still English — `Connect Paymos` in
  German and Spanish, the plugin name in Turkish, the plugin name and
  `Webhook URL` in Chinese — and one string missing from every catalogue
  (`in the invoice currency`, the fallback in the underpayment notice).
- The reconciler compared amounts as strings. The snapshot is written with two
  decimals and the server echoes a fiat amount at the currency's own scale, so a
  JPY order (`2500.00` against `2500`) never matched and the fallback for a lost
  webhook skipped it on every run. Amounts are now compared numerically.
- The reconciler re-applied final statuses every ten minutes. Cancelled and
  failed orders were fetched and re-noted on each run — thirty cancellations
  meant thousands of identical notes and API calls a day — and, sharing one
  "newest 50" window with them, an order stuck on hold could fall out of reach.
  Orders whose invoice is already final are no longer fetched, an unchanged
  status writes nothing, waiting orders get their own window, and an invoice
  that was simply not paid yet is no longer described as a rolled-back payment.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- Paying again for a failed or re-opened order led to a dead invoice. The
  order kept its `external_order_id`, and the server answers a repeated id with
  the same invoice — underpaid, expired or cancelled — so both checkout and
  **Pay invoice** in My Account sent the buyer to a checkout that could no
  longer be paid. Such an order now gets a fresh invoice, **Pay invoice** is
  offered only while the invoice is still open, and the invoice deadline is
  kept on the order.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- A second invoice could be cut while the first could still be paid. Picking a
  network moves the invoice deadline on the server (`now + PaymentTtl`) and
  sends no webhook, but the order kept the deadline from creation; once that
  passed, paying the order again minted a new `external_order_id` without asking
  the server. The stored id is now always tried first — the server answers it
  with the live invoice — and a new invoice is cut only if the server says the
  old one ended unpaid or was never started. An invoice the server holds open
  (network picked, funds confirming, part paid) is kept, and its status and
  deadline are refreshed on the order. A stored id from another environment or
  project gets a new one, since the server refuses it there.

## [1.3.14] - 2026-09-25

- fix(woocommerce): BUG-163 второй счёт не выпускается, пока сервер держит первый открытым
- fix(plugins): BUG-103 вебхук, который ещё обрабатывается, больше не отвечается 200 «duplicate»
- fix(plugins): BUG-090 оплата больше не ведёт на истёкший или проваленный счёт Paymos
- fix(plugins): BUG-135 поздний нефинальный вебхук больше не оживляет проваленный или отменённый заказ
- fix(plugins): BUG-133 BUG-134 реконсилятор WooCommerce сверяет суммы численно и не переигрывает финальные статусы
- chore: bundle Paymos PHP SDK v1.4.2

### Fixed
- Entries that were present, non-empty and still English — `Connect Paymos` in
  German and Spanish, the plugin name in Turkish, the plugin name and
  `Webhook URL` in Chinese — and one string missing from every catalogue
  (`in the invoice currency`, the fallback in the underpayment notice).
- The reconciler compared amounts as strings. The snapshot is written with two
  decimals and the server echoes a fiat amount at the currency's own scale, so a
  JPY order (`2500.00` against `2500`) never matched and the fallback for a lost
  webhook skipped it on every run. Amounts are now compared numerically.
- The reconciler re-applied final statuses every ten minutes. Cancelled and
  failed orders were fetched and re-noted on each run — thirty cancellations
  meant thousands of identical notes and API calls a day — and, sharing one
  "newest 50" window with them, an order stuck on hold could fall out of reach.
  Orders whose invoice is already final are no longer fetched, an unchanged
  status writes nothing, waiting orders get their own window, and an invoice
  that was simply not paid yet is no longer described as a rolled-back payment.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- Paying again for a failed or re-opened order led to a dead invoice. The
  order kept its `external_order_id`, and the server answers a repeated id with
  the same invoice — underpaid, expired or cancelled — so both checkout and
  **Pay invoice** in My Account sent the buyer to a checkout that could no
  longer be paid. Such an order now gets a fresh invoice, **Pay invoice** is
  offered only while the invoice is still open, and the invoice deadline is
  kept on the order.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- A second invoice could be cut while the first could still be paid. Picking a
  network moves the invoice deadline on the server (`now + PaymentTtl`) and
  sends no webhook, but the order kept the deadline from creation; once that
  passed, paying the order again minted a new `external_order_id` without asking
  the server. The stored id is now always tried first — the server answers it
  with the live invoice — and a new invoice is cut only if the server says the
  old one ended unpaid or was never started. An invoice the server holds open
  (network picked, funds confirming, part paid) is kept, and its status and
  deadline are refreshed on the order. A stored id from another environment or
  project gets a new one, since the server refuses it there.

## [1.3.13] - 2026-09-23

- chore: rebuild canonical CMS package

### Fixed
- Entries that were present, non-empty and still English — `Connect Paymos` in
  German and Spanish, the plugin name in Turkish, the plugin name and
  `Webhook URL` in Chinese — and one string missing from every catalogue
  (`in the invoice currency`, the fallback in the underpayment notice).

## [1.3.12] - 2026-09-21

- chore: rebuild canonical CMS package

### Fixed
- Entries that were present, non-empty and still English — `Connect Paymos` in
  German and Spanish, the plugin name in Turkish, the plugin name and
  `Webhook URL` in Chinese — and one string missing from every catalogue
  (`in the invoice currency`, the fallback in the underpayment notice).

## [1.3.11] - 2026-09-15

- chore: bundle Paymos PHP SDK v1.4.1

### Fixed
- Entries that were present, non-empty and still English — `Connect Paymos` in
  German and Spanish, the plugin name in Turkish, the plugin name and
  `Webhook URL` in Chinese — and one string missing from every catalogue
  (`in the invoice currency`, the fallback in the underpayment notice).

## [1.3.10] - 2026-08-30

- test(plugins): сьюта WooCommerce впервые прогнана на 7.4 и 8.0 — и не проходила там
- chore: rebuild canonical CMS package

### Fixed
- Entries that were present, non-empty and still English — `Connect Paymos` in
  German and Spanish, the plugin name in Turkish, the plugin name and
  `Webhook URL` in Chinese — and one string missing from every catalogue
  (`in the invoice currency`, the fallback in the underpayment notice).

## [1.3.9] - 2026-08-30

- fix(plugins): CMS marketplace readiness spec, phases 1-3
- chore: rebuild canonical CMS package

### Fixed
- Entries that were present, non-empty and still English — `Connect Paymos` in
  German and Spanish, the plugin name in Turkish, the plugin name and
  `Webhook URL` in Chinese — and one string missing from every catalogue
  (`in the invoice currency`, the fallback in the underpayment notice).

## [1.3.8] - 2026-08-30

- chore: rebuild canonical CMS package

### Fixed
- Entries that were present, non-empty and still English — `Connect Paymos` in
  German and Spanish, the plugin name in Turkish, the plugin name and
  `Webhook URL` in Chinese — and one string missing from every catalogue
  (`in the invoice currency`, the fallback in the underpayment notice).

## [1.3.7] - 2026-08-28

- release: the changelog rot had a cause, and it was not the one I named
- audit: the shipped plugin and SDK docs described a product we stopped shipping
- docs(plugins): eight README stubs become the front pages they already were
- fix(woocommerce): the plugin is not in the WordPress directory
- fix(i18n): unblock the production build — the gate was right, the map was stale
- docs(plugins): the changelogs stopped in June and the audit never reached them
- chore: bundle Paymos PHP SDK v1.4.0
- chore: rebuild canonical CMS package

## [1.3.6] - 2026-08-08

- fix(plugins): make the six shipped locales actually reach the merchant
- chore: rebuild canonical CMS package

## [1.3.5] - 2026-08-08

- chore: bundle Paymos PHP SDK v1.3.2

## [1.3.4] - 2026-08-07

- chore: rebuild canonical CMS package

## [1.3.3] - 2026-08-07

- chore: rebuild canonical CMS package

## [1.3.2] - 2026-08-07

- fix(plugins): tell the merchant an invoice was underpaid, not confirming

## [1.3.1] - 2026-08-07

- fix(cms-connect): open the approval tab and return the merchant to the store
- chore: bundle Paymos PHP SDK v1.3.1

## [1.3.0] - 2026-08-06

- feat(locales): Spanish blog and plugin catalogs
- feat(locales): German blog corpus, plugin catalogs and bot text
- feat(locales): tr + zh-Hans platform rollout — resx, bots, plugins
- chore: bundle Paymos PHP SDK v1.3.0

## [1.2.0] - 2026-08-03

- feat: finalize CMS integration and localization tooling
- Merge remote-tracking branch 'origin/main'
- feat: consolidate BotexV2, Rentron, and ecosystem updates
- chore: bundle Paymos PHP SDK v1.3.0
- chore: rebuild canonical CMS package

## [1.1.2] - 2026-08-02

- chore: rebuild canonical CMS package

## [1.1.1] - 2026-08-02

- fix(ecosystem): recover SDK releases
- chore: bundle Paymos PHP SDK v1.2.1
- chore: rebuild canonical CMS package

## [1.1.0] - 2026-07-21

- feat(docs): make the developer surface consumable by LLM agents
- chore: bundle Paymos PHP SDK v1.2.0
- chore: rebuild canonical CMS package

## [1.0.7] - 2026-07-19

- chore: bundle Paymos PHP SDK v1.1.1

## [1.0.6] - 2026-07-13

- chore: rebuild canonical CMS package

## [1.0.5] - 2026-07-12

- fix(plugins): align CMS guidance with secure Connect

## [1.0.4] - 2026-07-12

- chore: rebuild canonical CMS package

## [1.0.3] - 2026-07-12

- chore: rebuild canonical CMS package

## [1.0.2] - 2026-07-12

- fix(release): align package stamping and webhook fixtures
- chore: rebuild canonical CMS package

## [1.0.1] - 2026-06-22

### Added
- Russian localization: `languages/` with `.pot` + `ru_RU` `.po`/`.mo` (59 strings).
- Localization is now bundled in the dashboard ZIP (was previously omitted from the build).

### Changed
- `load_plugin_textdomain` moved to the `init` hook for WordPress 6.7+ compatibility; JS block strings fall back through `wp.i18n.__`.

### Fixed
- README no longer advertises a non-existent "Status mappings" setting or an admin "force-check" action (neither exists in the code).
- Removed DAI from checkout copy across the gateway, Blocks, and JS — DAI is Ethereum-only and was misrepresented as broadly available.

## [1.0.0] - 2026-05-30

### Added
- Initial release.
- USDT and USDC payments across 13 mainnet networks.
- Hosted Paymos checkout page launched from WooCommerce checkout.
- Classic Checkout and Checkout Blocks support.
- HPOS (High-Performance Order Storage) compatible.
- Pre-registered webhook endpoint with HMAC-SHA256 signature verification.
- 10-minute reconciler that polls unresolved invoices.
- Sandbox / Live mode switch in the WooCommerce admin.
- API credentials and signing secret pre-injected by the dashboard ZIP generator.
