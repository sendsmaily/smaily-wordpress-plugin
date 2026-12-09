# Code-quality delta audit — before 3.30.0 (3.29.0..7fcf8c5)

The code-quality half of the pre-3.30.0 pass. The security half, the delta
description (commits, sizes) and the release-gate note (no ZIP built,
Plugin Check not run) are in
[`SECURITY_DELTA_AUDIT_2026-12-09_3.30.0.md`](SECURITY_DELTA_AUDIT_2026-12-09_3.30.0.md).

- **Date:** 2026-12-09
- **Baseline:** tag `3.29.0` (`1062af5`). Delta `1062af5..7fcf8c5` on `main`
  (#456–#464, #466): 10 commits, 95 files, +8 334 / −170; shipped code 52
  files, +3 326 / −113. #465 (block dev-tool overrides) merged after the
  baseline — see the security report.
- **Auditor:** Claude (Opus 5.5).
- **Method:** read of the shipped diff for correctness, robustness,
  duplication and naming against the codebase's rules (CLAUDE.md
  "Architecture pattern", "Background jobs run the new code before the
  upgrade", "Deactivation cancels our AS groups", "Every shipped bundle is an
  IIFE", "A new Gutenberg block is a new `blocks/` workspace", the
  `sending_allowed()` / `is_connected()` split, CON-301, the i18n rules);
  test coverage of each change and of its risky paths; the docs the change
  should have moved. PHPCS (the project ruleset, and the WordPress DB sniffs
  on the changed files to predict Plugin Check) and PHPStan run in report
  mode: PHPCS 0 errors, PHPStan no errors. The unit tests of the changed
  classes (270 tests) and `public/js/stock-alert-core.test.ts` (8) pass; the
  integration suite was not run. Every new `__()` string of the delta was
  looked up in `languages/smaily-connect.pot` and `…-et.po`.

## Verdict

**0 High, 0 Medium, 4 Low, 7 Info.** Every PR carries its tests — unit and
integration for the route's guards and neutral answer, the flusher's order,
§4-first send, skip handling and guest-row deletion, the store's copy and its
retention, the restock close on a product and a variation, the privacy
export and erasure (`RecEngineStockAlertsTest`, `StockAlertEndpointTest`,
`StockAlertFlusherTest`, `StockAlertsTest`, `StockAlertButtonTest`,
`GdprHandlerTest`); real membership posts and the member query
(`RecEngineMemberPriceGroupsTest`), the hook handler and the builders; the
three currency plugins' rates (`OrderPayloadBuilderTest`,
`RecEngineOrdersTest`); the report's merge tags. The CLAUDE.md checklists
hold (see "Confirmed clean"). The four Lows: the delta adds Plugin Check
warnings outside the accepted 17, which the release gate refuses (L1);
`readme.txt`'s external-services list does not name the two new kinds of
data sent to Campaign Intelligence (L2); a guest request dropped by the
shared per-address limit behind a proxy leaves no trace (L3); and the My
Account tab — the one nonce-guarded write of the feature — has no test (L4).
**RESULT: 3.30.0 may proceed once L1 is fixed (or the new warnings are
accepted in INDEX) and Erkki has dispositioned L2–L4**, and its release gate
(Plugin Check on the built ZIP) is green.

Erkki dispositioned every finding on 2026-12-09 (see "Disposition"): L1–L4,
I1 and I6 are fixed in the audit-fix pull request (branch
`fix/audit-3.30.0`); I2–I5 are accepted and I7 goes into the 3.30.0
release notes.

## Findings

| # | Severity | Where | Summary | Before release? |
|---|---|---|---|---|
| L1 | Low | `includes/Smaily/RecEngine/IngestQueue.php:611` (after `:523`); `includes/Smaily/RecEngine/StockAlertRequests.php:14`, `:52`, `:75`, `:162`, `:187`, `:214`, `:224`; `includes/Smaily/RecEngine/MemberPriceGroups.php:419`–`:420` | Plugin Check will likely report warnings outside the accepted 17: `DirectQuery` + `NoCaching` on `delete_finished()` (certain — PHPCS shows them), and `PluginCheck.Security.DirectDB.UnescapedDBParameter` on the new `{$table}` / `{$status_in}` interpolations (expected) | Yes — "any other WARNING stops the release" |
| L2 | Low | `readme.txt:105`–`:126` | The external-services list does not name the back-in-stock requests (a logged-in shopper's email and user id, a guest's typed address, the §12 setup read) or the membership price groups sent with customers and products | Recommended (wordpress.org guideline 7) |
| L3 | Low | `includes/REST/StockAlertEndpoint.php:104`, `:138`, `:167`–`:169`, `:181`–`:183` | A guest request over a limit is dropped with the success-like neutral answer and no debug line; behind a proxy that does not restore `REMOTE_ADDR`, all but 10 guest requests an hour vanish without trace | Recommended |
| L4 | Low | `includes/Integrations/WooCommerce/StockAlertAccount.php:82`–`:129` | My Account → Stock alerts (the list, its escaping, the nonce-checked cancel, the redirect) has no unit or integration test | Recommended |
| I1 | Info | `includes/Smaily/RecEngine/StockAlertFlusher.php:107`–`:111`; `includes/DB/QueueJanitor.php:411`–`:415` | Waiting guest rows have no age limit (security L1) | See security L1 |
| I2 | Info | `includes/REST/EventsEndpoint.php` (Retry); `includes/Smaily/RecEngine/StockAlertFlusher.php:243`–`:253` | The Event Log's Retry of a failed logged-in request sends a request whose store copy was deleted: the engine holds it, My Account cannot show or cancel it | No |
| I3 | Info | `includes/Smaily/RecEngine/StockAlertFlusher.php:136`–`:143`, `:279`–`:295` | The §4 customers sent before the stock requests do not record `_smly_rec_price_group` (`on_stored()` is not on that path) | No |
| I4 | Info | `includes/Integrations/WooCommerce/MembershipsHookHandler.php:106`–`:116`, `:183`–`:189` | Every change of a purchasing discount rule — also one saved from a product's edit screen — restarts the whole products import from the start | No — documented (DECISIONS CON-382) |
| I5 | Info | `includes/Smaily/RecEngine/StockAlertRequests.php:118`–`:134`; `migrations/014-create-smly-rec-stock-alert.sql` | The restock `UPDATE` filters by `product_id`, which has no index of its own; it reads every open row through `idx_state_requested` | No |
| I6 | Info | `includes/Smaily/RecEngine/OrderPayloadBuilder.php:381`–`:436` | No plausible-range check on a stored exchange rate (security I5) | No |
| I7 | Info | `readme.txt` (at the bump) | Merchant-visible changes that belong in the 3.30.0 release notes | Release notes |

### L1 — new Plugin Check warnings outside the accepted set

CLAUDE.md: with Plugin Check 2.2.0 the gate expects exactly 0 ERRORS /
17 WARNINGS; "any ERROR or any other WARNING stops the release".

- **Certain:** `IngestQueue.php` disables `DirectQuery` / `NoCaching` for
  the whole file (`:16`), but the block at `:503`–`:523` ends with
  `phpcs:enable … DirectDatabaseQuery.DirectQuery, …NoCaching`, which
  re-enables both for the rest of the file — that is why the accepted set
  lists the two queries after it. `delete_finished()` (new, `:611`) sits
  after it and its own `phpcs:disable` (`:610`) names only the
  `PreparedSQL` codes. The project's PHPCS with the WordPress DB sniffs
  reports `DirectQuery` and `NoCaching` at `IngestQueue.php:611` — two new
  warnings. (`has_parked()`, `:270`, is before `:523` and draws none.)
- **Expected (the gate must confirm):** Plugin Check's own
  `PluginCheck.Security.DirectDB.UnescapedDBParameter` flags interpolated
  variables in SQL — `CartSessionStore` carries `phpcs:ignore`s for exactly
  `{$table}`, and the accepted set has three such warnings. The new
  `StockAlertRequests` file-level `phpcs:disable` (`:14`) does not name that
  code, and six queries interpolate `{$table}` (`:52`, `:75`, `:162`,
  `:187`, `:214`, `:224`); `MemberPriceGroups::member_rows()` interpolates
  `{$status_in}` / `{$plan_in}` with a block disable (`:419`) that does not
  name it either. `IngestQueue` and `AbstractBackfillJob` name it at file
  level.

The accepted warnings themselves move: `QueueJanitor.php:298` → `:304`,
`EventsEndpoint.php:848` → `:851`, `IngestQueue.php:523` → `:550`, `:552` →
`:579`, `GdprHandler.php:732` → `:776` (the others' files did not change).

**Recommended fix:** add `WordPress.DB.DirectDatabaseQuery.DirectQuery,
WordPress.DB.DirectDatabaseQuery.NoCaching` to the `delete_finished()`
disable / enable pair with the reason the file header gives; add
`PluginCheck.Security.DirectDB.UnescapedDBParameter` to the
`StockAlertRequests` file disable and to the `member_rows()` block, with a
reason (`$wpdb->prefix` + a constant; placeholder lists). Then run Plugin
Check on the built ZIP and record the set in the 3.30.0 gate row.

### L2 — `readme.txt` does not list the new data sent to Campaign Intelligence

The "Smaily Campaign Intelligence — optional" section lists every kind of
data the plugin sends (wordpress.org guideline 7, the plugin's privacy
disclosure). The delta adds two that it does not name:

- **back-in-stock requests** (only with the merchant's switch on): a
  logged-in shopper's email address, store user id, the product, the time
  and the store's consent record; a guest's typed email address and the
  product; and the store's §12 setup read that decides whether the button
  shows;
- **member price groups** on a WooCommerce Memberships store: with each
  customer record, the key of the set of discount plans they hold (plan
  ids); with each product, the price per such set.

The docs site's privacy paragraph covers the first (EN + ET) and its
Memberships section the second.

**Recommended fix:** two bullets in `readme.txt`, in the section's existing
wording, in the same PR as the 3.30.0 changelog.

### L3 — a dropped guest request leaves no trace

Every guest path returns the same neutral answer (contract §6c rule 4) —
correct for the shopper. But the store's own limits (`:167`, `:181`) drop
the request without a debug line, and so does a logged-in request over its
session limit (`:138`, a 429). With `REMOTE_ADDR` the only address
(PRO-3620), a store behind a CDN or reverse proxy without real-IP
configuration has one guest bucket of 10 posts an hour for all shoppers
and one read bucket of 120 a minute (`:104`): on a busy day most guests are
told "we'll email you" and nothing is queued, the buttons disappear under
429s, and neither the Event Log nor `debug.log` shows why. The pilot store
runs behind a full-page cache; whether its host restores the client address
is not recorded.

**Recommended fix:** a `DebugLog` line per limit that trips, with the limit's
name and no address, IP or user id (the counters are already named by
hashes) — at most one per limit per window, so a flood does not fill the
log; and a sentence on the docs site (EN + ET) that a store behind a proxy
needs the server's real-IP setting, as `/relay` already does. Optionally
count the drops for the Dashboard.

### L4 — the My Account tab has no test

`StockAlertAccount` is the only part of CON-360 without a test file: the
menu item follows the switch, `render()` lists only the current user's open
rows with the name escaped and a nonce per form, and `handle_post()` refuses
a missing or wrong nonce, cancels only `get_current_user_id()`'s row through
`StockAlerts::cancel()` (which queues the §6c cancel), and redirects. A
regression in the nonce check or the user id would be the feature's only
CSRF-relevant write going untested.

**Recommended fix:** a unit test with Brain Monkey for `menu_items()`,
`render()` (escaping, "no alerts", a deleted product) and `handle_post()`
(no nonce → nothing; valid nonce → `cancel( current user, id,
'account' )`); or an integration case in `RecEngineStockAlertsTest` that
posts the form.

### Info notes

- **I1:** see security L1 — the janitor never prunes `pending` rows, so a
  guest row that cannot be sent keeps its address.
- **I2:** a logged-in request the engine refused per item is marked failed
  and its store copy is deleted (`forget()`, so "You will be notified" is
  never untrue). The Event Log's Retry sends it again; if the engine now
  stores it, the shopper has an engine request that neither the product page
  (shows "Notify me" again) nor My Account lists, so it cannot be cancelled
  in the store — it ends when the email goes or after 90 days. A Retry
  refusal for `stock_alert.request`, or re-opening the copy on a stored
  retry, would keep the two in step.
- **I3:** `StockAlertFlusher::requesters()` sends §4 rows built with
  `price_group` and never calls `remember_sent_price_group()`. The same
  customer is normally sent by `CustomerFlusher` too (a membership change
  queues the row), so the marker is set there; only a customer whose sole
  §4 send was this path would later miss the one `null` when they leave
  every plan.
- **I4:** `on_rules_updated()` compares the active purchasing-discount
  rules of the whole option; Memberships writes that option when a product's
  own member-discount rules are saved, so each such product edit restarts
  the products import from the beginning (once per request). A merchant
  editing many products restarts it many times, and each restart resends
  the catalogue. DECISIONS CON-382 records the restart design.
- **I5:** `close_restocked()` runs on every restock of a simple product or
  variation; `WHERE product_id = %d AND state = 'open'` uses
  `idx_state_requested` and reads every open row. Small today (open rows
  expire after 90 days); a `(product_id, state)` key would make it a point
  lookup if the table grows.
- **I6:** see security I5.
- **I7 — release-note items:** (1) the "Notify me when it's back" button —
  off by default, needs Campaign Intelligence and a live back-in-stock
  email; the guest form, My Account → Stock alerts, the block and shortcode,
  the texts under WooCommerce → Settings → Products → Inventory, a new
  public route the firewall must let through, and the rewrite rules flushed
  once after the update (CON-360); (2) an alert closes in My Account once
  the product can be ordered again (CON-516); (3) orders in another currency
  reach Campaign Intelligence in the store's default currency when
  WooPayments, CURCY or Aelia stored the rate, else as charged (CON-422);
  (4) member prices for WooCommerce Memberships stores, products under a
  YITH Dynamic Pricing rule left out, and a discount rule or plan change
  restarting the products (and customers) import (CON-382); (5) the public
  price on a Memberships store is the guest price (CON-513); (6) the
  installation report names the ticked order fields' merge tags (CON-507);
  (7) `vendor/bin` no longer ships (#456).

## Confirmed clean

- **Architecture:** the stock alert follows the ingest pattern — builder
  (`StockAlerts`) → `IngestQueue` (three event types, `event_id` per row) →
  `StockAlertFlusher` on `AbstractD6Flusher` (D6 split kept; `skipped_items`
  handled on top) → hook / route. One rule per decision: the route, the
  button and My Account all ask `StockAlerts`; the signup route and this one
  share `PublicRequest`. The `sku` is built at send time through
  `SkuResolver::resolve_id()` (current prefix); `requested_at` /
  `cancelled_at` go through `IsoDate`. Member prices: one reader
  (`MemberPriceGroups`) shared by both builders; the currency rule is one
  chokepoint in `OrderPayloadBuilder`, used by the live hook, retries and
  the import.
- **Background jobs:** `smaily-rec-stock-alerts` is in
  `Deactivation::AS_GROUPS`; the recurring flush is armed by
  `register_action_scheduler_jobs()`; the janitor's `prune()` and the
  restock close wait for `Migrator::schema_ready()`; `REQUIRED_VERSION` is
  14 = the highest migration file (`MigratorTest`), and
  `RecEngineSchemaGateTest` was moved off `REQUIRED_VERSION - 1` correctly.
  A front-end write before migration 014 fails closed (`open()` false → no
  queue row; `is_open()` 0).
- **`sending_allowed()` vs `is_connected()`:** every engine call —
  the §12 read (`live()`, reached only after `enabled()`), the flush, the
  §4-first send — is behind `sending_allowed()`; the import restarts gate on
  `is_connected()` and send nothing themselves (`process_batch()` gates).
- **Options and test hygiene:** the switch is written with default autoload
  (not the `update_option( …, false )` trap) and defaults off;
  `EnvScrub` truncates `smly_rec_stock_alert`; the integration test deletes
  the §12 cache, the 404 mark and the route's counters in setUp and
  tearDown.
- **New block:** all five places — `blocks/package.json` workspaces,
  `verify-release-zip.sh`, `build-i18n.sh`'s make-pot exclude, the require
  in `smaily.class.php` and the registration in `smaily-blocks.class.php`,
  an `eslint.config.cjs` — plus `lint:css --allow-empty-input`.
- **Bundle:** its own `--mode stockalert` pass, `emptyOutDir` and externals
  set for it, in `build:admin`, `check:bundle-scope`, CI's dist check and
  `verify-release-zip.sh` (presence, source-map trailer, scope).
- **Error texts (CON-301):** no new log line, stored reason or answer
  carries a remote message.
- **i18n:** every new string of the PHP, the admin bundle and the block is
  in `languages/smaily-connect.pot` and `…-et.po`, with no empty Estonian
  `msgstr` added.
- **Docs:** DECISIONS has CON-360, CON-516, CON-382, CON-513, CON-422 and
  CON-507; the docs site changed in EN + ET together (the stock alert
  section, the four public addresses, member prices, several currencies, the
  report's merge tags); STATUS records the merges (#464); CLAUDE.md is
  current for the new event types.
- **Dead code:** none found; PHPStan reports no unused or unreachable code.
  One cosmetic PHPCS warning in a new file (`MembershipsHookHandler.php:39`,
  alignment) — `ci:strict` ignores warnings on exit.

## Disposition (2026-12-09, Erkki)

| # | Disposition |
|---|---|
| L1 (Low) | **Fixed in the audit-fix pull request** (branch `fix/audit-3.30.0`) — `IngestQueue::delete_finished()`'s disable / enable pair names `DirectQuery` and `NoCaching`; `StockAlertRequests`' file-level disable and `MemberPriceGroups::member_rows()`'s block name `PluginCheck.Security.DirectDB.UnescapedDBParameter`, each with its reason. PHPCS with the WordPress DB sniffs then reports only the accepted `DirectQuery` / `NoCaching` pairs on the changed files (`IngestQueue.php:550`, `:579`; `QueueJanitor.php:316`). **Prediction (Plugin Check not run here): 0 ERRORS / 17 WARNINGS — the accepted set, unchanged in number;** the lines move again — `QueueJanitor.php` `:304` → `:316`, `GdprHandler.php` `:776` → `:792` — besides the moves this report lists. The 3.30.0 release gate must confirm it on the built ZIP. |
| L2 (Low) | **Fixed in the audit-fix pull request** — two bullets in `readme.txt`'s Campaign Intelligence list: back-in-stock requests (the product key, when and where the shopper asked; a logged-in shopper's email address, store user ID and the consent the store recorded; a guest's typed address; the read of whether the back-in-stock email is live) and membership price groups (prices per set of plans keyed by plan IDs, the customer's set key; never plan names or discount percentages). |
| L3 (Low) | **Fixed in the audit-fix pull request** — each of the route's four limits that trips writes one debug line per window, naming the limit (`limit_reached limit=…`), never an address, an IP or a user id; the docs site's firewall list (EN + ET) says a store behind a CDN or proxy needs the web server's real-IP setting. Unit test in `StockAlertEndpointTest`; DECISIONS "CON-360" addendum. |
| L4 (Low) | **Fixed in the audit-fix pull request** — integration tests in `RecEngineStockAlertsTest`: the list shows only the shopper's open requests (not a cancelled one, not another user's) with a nonce per form and a deleted product by its label; a cancel with a valid nonce closes the request and queues the `stock_alert.cancel` row (source `account`); a bad or missing nonce changes nothing. |
| I1 | Fixed — see security L1. |
| I2 | Accepted — it needs an engine refusal of a logged-in request followed by a merchant's Retry; the engine's request then ends with its email or after 90 days. |
| I3 | Accepted — only a customer whose sole §4 send was the stock-alert path misses the marker, and the cost is one `price_group: null` not sent when they leave every plan. |
| I4 | Accepted — documented (DECISIONS "CON-382"). |
| I5 | Accepted — open rows expire after 90 days, so the scan stays small; a `(product_id, state)` key is a later change if the table grows. |
| I6 | Fixed — see security I5. |
| I7 | Accepted — the items go into the 3.30.0 release notes at the version bump. |
