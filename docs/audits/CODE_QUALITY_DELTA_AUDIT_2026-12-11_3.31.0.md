# Code-quality delta audit — before 3.31.0 (3.30.0..cd8d584)

The code-quality half of the pre-3.31.0 pass. The security half, the delta
description (commits, sizes) and the release-gate note (no ZIP built,
Plugin Check not run) are in
[`SECURITY_DELTA_AUDIT_2026-12-11_3.31.0.md`](SECURITY_DELTA_AUDIT_2026-12-11_3.31.0.md).

- **Date:** 2026-12-11
- **Baseline:** tag `3.30.0` (`f41cc1d`). Delta `f41cc1d..cd8d584` on `main`
  (#470–#477): 8 commits, 74 files, +4 250 / −298; shipped code 33 files,
  +1 199 / −151.
- **Auditor:** Claude (Opus 5.5).
- **Method:** read of the shipped diff for correctness, robustness,
  duplication and naming against the codebase's rules (CLAUDE.md "Keeping
  the docs current", "Background jobs run the new code before the upgrade",
  "Deactivation cancels our AS groups", the EnvScrub `update_option( …,
  false )` trap, CON-301, the i18n rules, "Event Log Details" and its
  outcome lists); test coverage of each change and of its risky paths; the
  docs the change should have moved. PHPCS (the project ruleset, and the
  WordPress DB sniffs on the changed files to predict Plugin Check) and
  PHPStan: PHPCS 0 errors, PHPStan no errors. Every new `__()` string of the
  delta was looked up in `languages/smaily-connect.pot` and `…-et.po`, and
  the two catalogs' msgid sets were compared. `npm run ci:strict` and the
  integration suite were run on this branch: `ci:strict` exit 0 (PHPUnit unit 2350, vitest 663); integration on HPOS 994 tests, 0 failures, 5 skipped.

## Verdict

**0 High, 0 Medium, 2 Low, 7 Info.** Every PR carries its tests: the
opt-out memory's record / forget / erase / hold-back rules and every forget
path (`OptOutMemoryTest`, `HookHandlerTest`, `FlusherTest`,
`BackfillJobTest`, `CartFlusherTest`, and the
integration `SmailyOptOutMemoryTest` through the real action, hooks,
flusher, import and privacy tools); the reconciler in every mode, the
refused read and the action-type guard (`ContactReconcilerTest`,
`ClientTest` with the exact URL, `ContactReconcileScheduleTest`, the fakes
that answer `{"code":203}` to the old form); the summary rows on each way a
run ends (`BackfillJobTest`, `BackfillEndpointTest`, `EventQueueTest`,
`EventLog.test.tsx`, `RecEngineEventsTest`); the menu item, the banner and
the per-user dismissal (`AdminMenuTest`, `InvitationBannersTest`,
`banners.test.tsx`, `Dashboard.test.tsx`); the price basis both ways, the
store base whoever is logged in, the member prices and the once-only
restart (`RecEngineCatalogPriceBasisTest`, `CatalogPayloadBuilderTest`,
`MemberPriceGroupsTest`). The catalogs are in step (910 msgids each, no
empty Estonian `msgstr`), and the docs site moved in EN + ET for every
merchant-visible change. The two Lows: the address-only opt-out option has
no bound and grows with the merchant's whole Smaily account (L1), and a
later change of the shop's tax display leaves the engine's prices on the
old basis (L2). **RESULT: 3.31.0 may proceed once Erkki has dispositioned
L1–L2**, and its release gate (Plugin Check on the built ZIP) is green.

Erkki dispositioned both Lows on 2026-12-11 (see "Disposition"): L2 is
fixed on this branch (PR #478); L1 becomes a separate Story after the
release.

## Findings

| # | Severity | Where | Summary | Before release? |
|---|---|---|---|---|
| L1 | Low | `includes/Smaily/OptOutMemory.php:59`–`:88`, `:220`–`:231`; `includes/Smaily/ContactReconciler.php:121`–`:145` | `smly_plus_smaily_opt_outs` keeps one entry per address the Smaily account ever reports as unsubscribed / deleted / complaining (not only the store's customers), never expires, and is one serialized option rewritten whole per action-log page | Needs Erkki's decision (stored format or behaviour) |
| L2 | Low | `includes/Activation.php:209`–`:219`; `includes/Smaily/RecEngine/ShopPriceBasis.php:35`–`:40` | The price basis is re-sent once, at the update; a later change of "Display prices in the shop", "Prices entered with tax" or "Enable taxes" leaves every catalogue row on the old basis until each product is saved or the merchant runs Import now | Recommended, or document |
| I1 | Info | `includes/Smaily/OptOutMemory.php:59`–`:88`, `:98`–`:108` | `record()` and `forget()` read-modify-write the same options; a storefront opt-in that lands while a reconcile page is written can be undone, and the shopper's fresh subscribe is then held back | No — fail-safe direction, short window |
| I2 | Info | `includes/REST/EventsEndpoint.php:76`; `includes/Smaily/EventQueue.php` (`record_summary()`) | A failed or stalled run's summary is a `sent` row: it lists under the Sent filter, not Failed, and the failed-events notice does not count it | No — DECISIONS CON-521 rejected a `failed` status (Retry all would revive it) |
| I3 | Info | `includes/Smaily/BackfillJob.php:836`–`:847`, `:856`–`:877` | `count_run()` and `record_summary()` race a cancel: a page that finishes after the cancel can re-create `smly_plus_contact_import_run`, which the next `start()` overwrites | No — no second summary, no wrong count shown |
| I4 | Info | `tests/Unit/UninstallCleanupTest.php` | The new user meta keys (`OptOutMemory::USER_META`, `NotificationManager::USER_META_DISMISSED`) are not pinned by the uninstall source test (security L1) | With security L1 |
| I5 | Info | `includes/Smaily/ContactReconciler.php:160`–`:190`; `includes/Smaily/Client.php` (`list_contacts()`) | `rebaseline()` (now gated on `mirrors_optins()`) has no caller, and `list_contacts()` still reads a `{code}` reply as an empty page | No — DECISIONS CON-522 leaves them; remove when next touched |
| I6 | Info | (Plugin Check, at the gate) | Two accepted warnings move: `BackfillJob.php:790` → `:908`, `EventsEndpoint.php:851` → `:872`; PHPCS predicts no new one | Gate row |
| I7 | Info | `readme.txt` (at the bump) | Merchant-visible changes that belong in the 3.31.0 changelog and upgrade notice | Release notes |

### L1 — the address-only opt-out option has no bound

`ContactReconciler::reconcile()` hands `OptOutMemory::record()` every
address in each action-log page whose action is `optout`, `delete` or
`complaint`; an address without a WP user becomes an entry
`md5( wp_hash( … ) ) => time` in `smly_plus_smaily_opt_outs`. The source is
the merchant's whole Smaily account — every form, import and list there —
and since this delta every contact sync mode reads it; in the
account-per-language mode each language account adds its own. Only an
`optin` in the log, the person's opt-in in the store, or the eraser removes
an entry; nothing ages out.

One entry serializes to about 53 bytes. An account that loses 2 000 contacts
a month adds about 1.3 MB a year. The whole array is read on every request
that asks `holds_back()` / `remembers()` (the Smaily flusher every minute,
each contact import page, every cart reminder and first-order email) and
rewritten whole by every reconcile page that changes it. Past about 1 MB a
memcached object cache (default item limit) can no longer hold it, so each
`get_option()` goes to the database; a host with MySQL 5.7's default
4 MB `max_allowed_packet` refuses the write after a few years on a large
account, and then new opt-outs are silently not remembered (`update_option()`
returns false, nothing logs it).

**Recommended fix (needs Erkki — each option changes the stored format or
the behaviour):** (a) record an address without a WP user only when the
store has seen it (a guest order's billing email, a cart session) — behaviour
change for an address that first shops later; (b) move the map into a
custom table keyed by the hash, with an index (a migration — a one-way
door); or (c) keep the option and log a debug line with the count when a
write fails or the map passes a size, as a stopgap. (c) alone fits this
PR's "no stored format change" rule; it does not fix the growth.

### L2 — a later tax-display change does not re-send prices

`Activation::resend_prices_on_shop_basis()` restarts the products import
once, at the update, where `ShopPriceBasis::differs()`. Every later row is
built on the basis in force when it is built, but nothing re-sends the
catalogue when the basis changes: switching **WooCommerce → Settings → Tax →
Display prices in the shop**, **Prices entered with tax** or **Enable
taxes** leaves every product the engine already holds on the old basis —
recommendation emails then show prices with or without VAT, unlike the shop
— until each product is saved again or the merchant presses Import now. The
nightly manifest sends no prices. The docs site says the update imports the
products once; it does not say a later change needs Import now. The
Memberships rule (`MembershipsHookHandler`) is the precedent for restarting
the import on a setting change.

**Recommended fix:** restart the products import (`Bootstrap::
restart_rec_import( 'products' )`, connected stores only) on
`update_option_woocommerce_tax_display_shop`,
`update_option_woocommerce_prices_include_tax` and
`update_option_woocommerce_calc_taxes` when `differs()` changes, with an
integration test; or one sentence on the docs site (EN + ET): after changing
the tax display, press Import now on the Products card.

### Info notes

- **I1:** `record()` reads both options at the start of a page, walks up to
  10 000 addresses (a `get_user_by()` each) and saves at the end; a
  checkout's `forget()` in between is overwritten by the save. The guest's
  subscribe from that tick is then held back as `smaily_opt_out` — the
  store does not mail someone who asked to be mailed, which is the safe
  side; the shopper's next opt-in fixes it. The reverse race (a forget
  undoing a new record) has the same window and the next page re-records.
- **I2:** CON-521 stores every summary `sent` so no flusher drains it and
  Retry never revives it. `NOTHING_SENT_OUTCOMES` lists `skipped` and
  `cancelled`, so a `summary` row also reads under the Sent filter. A
  merchant who filters for failures does not see a refresh that stopped
  with an error; its pill reads "stopped with an error" in the full list.
- **I3:** `count_run()` reads `smly_plus_contact_import_run`, adds the page,
  and writes it back; a cancel between the read and the write deletes it
  and records the summary, then the write re-creates it. The next
  `start()` overwrites it (it does not stall-summarise a cancelled row), so
  the only effect is a stale option between runs.
- **I5:** CON-522's "Alternatives" records that nothing calls
  `rebaseline()`; this delta still edited its gate. Removing both with the
  next reconciler change keeps the class to the paths that run.
- **I6:** `phpcs --standard=WordPress --sniffs=WordPress.DB.…` on the
  changed files reports exactly the two accepted `DirectQuery` /
  `NoCaching` pairs, moved by the new lines above them; the new
  `$wpdb->insert()` in `EventQueue::insert_finished()` sits in the file's
  existing disable block (as `record_skipped()`'s did). `OptOutMemory` uses
  the options API only. The gate must confirm the set on the built ZIP.
- **I7:** for the changelog: unsubscribes, deletes and spam complaints made
  in Smaily are read in every contact sync mode and the store no longer
  adds or re-subscribes those contacts until they opt in again (an erasure
  keeps a hashed suppression entry); catalogue prices go on the shop's tax
  basis and a store whose bases differ imports its products once after the
  update; the "AI assistant" menu item and Dashboard invitation; one Event
  Log summary per contact refresh or import, and the log's heading states
  the retention; the action log is read in the form Smaily accepts and a
  refused read shows as a connection error.

## Confirmed clean

- **One rule per decision:** `OptOutMemory::holds_back()` is the only
  send-time rule (the Flusher; the import uses `remembers()`, the same
  answer for a row without a status); `AutomationConsent::refusal()` asks
  `remembers()` first for both the cart reminder and the first-order email;
  `ShopPriceBasis` is the only price-basis rule and `MemberPriceGroups`
  takes its conversion as a callable instead of a copy;
  `NotificationManager::smaily_account_connected()` is the one "Smaily
  account connected" rule for the invitation, the boot banners and the menu
  item; `EventQueue::decode_response()` decodes a row once for every
  question the Event Log asks.
- **Background jobs and upgrade:** no new Action Scheduler group or hook
  (the reconciler keeps CON-511's), no migration (`Migrator::
  REQUIRED_VERSION` unchanged); the import restart runs in `Activation::
  run()` after the migrations and is gated on `Migrator::schema_failed()`.
- **Options and test hygiene:** every new option written with
  `update_option( …, false )` — `smly_plus_smaily_opt_outs`,
  `smly_plus_smaily_suppressed`, `smly_plus_contact_import_run`,
  `smly_rec_price_basis_checked` — is in `EnvScrub`'s flush list; the
  `NotificationManager` memo has `forget_smaily_account()` for tests.
- **Error texts (CON-301):** the refused read's exception text is the
  plugin's, with an integer; the debug line adds Smaily's numeric code; the
  Event Log's held-back rows carry the plugin's own note.
- **i18n:** every new string of the PHP and the admin bundle is in
  `languages/smaily-connect.pot` and `…-et.po` (910 msgids in each, the
  same set, no empty Estonian `msgstr`); the old "Read-only — last 7 days of
  events." string is gone from both. The privacy exporter's labels stay
  untranslated English, as the file's other groups are.
- **Docs:** DECISIONS has CON-518, CON-520, CON-389, CON-521 and CON-522;
  the docs site changed in EN + ET together (the menu's fifth item and the
  AI assistant, "Unsubscribes and deletes in Smaily", the first-order and
  reminder exceptions, "Product prices", the log's retention, the privacy
  paragraph); STATUS records every merge; CLAUDE.md has the reconciler and
  summary-row notes.
- **Static analysis:** PHPCS 0 errors on the project ruleset; PHPStan no
  errors; the two suppressions added carry correct reasons (security
  report). The union types `string|array` need PHP 8.0, the plugin's floor.

## Disposition (2026-12-11, Erkki)

| # | Disposition |
|---|---|
| L1 (Low) | **No change in this release** — a separate Story after 3.31.0 (the orchestrator files it in Linear); the option's growth and storage are decided there. |
| L2 (Low) | **Fixed in `4cd91e7`** (PR #478) — `Integrations\WooCommerce\TaxSettingsHookHandler` on `update_option_` of `woocommerce_calc_taxes`, `woocommerce_prices_include_tax` and `woocommerce_tax_display_shop` restarts the products import through `Bootstrap::restart_rec_import( 'products' )` when the change moves `ShopPriceBasis::conversion()`, while connected, for a user who can `manage_woocommerce` or WP-CLI (never a shopper), once per request. Unit `TaxSettingsHookHandlerTest` (7 tests) and integration `RecEngineCatalogPriceBasisTest::test_a_tax_display_change_restarts_the_products_import` (fails with the hook unbound) / `…_by_a_shopper_or_while_disconnected_restarts_nothing`. DECISIONS "CON-518" addendum; CLAUDE.md CON-518 note; one sentence on the docs site's "Product prices" paragraph (EN + ET). |
| I4 | Closed with security L1 (`49e6af6`). |
| I1–I3, I5–I7 | Accepted as written (Info); I7 goes into the 3.31.0 release notes. |
