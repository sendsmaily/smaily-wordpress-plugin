# Security delta audit — before 3.30.0 (3.29.0..7fcf8c5)

Follows [`SECURITY_DELTA_AUDIT_2026-12-09_3.29.0.md`](SECURITY_DELTA_AUDIT_2026-12-09_3.29.0.md)
and the 3.29.0 release-gate row in [`INDEX.md`](INDEX.md). Both stay valid for
what they covered. This one covers everything that landed on `main` after
the 3.29.0 tag, ahead of the 3.30.0 release. The code-quality half of the
same pass is [`CODE_QUALITY_DELTA_AUDIT_2026-12-09_3.30.0.md`](CODE_QUALITY_DELTA_AUDIT_2026-12-09_3.30.0.md).

- **Date:** 2026-12-09
- **Baseline:** tag `3.29.0` (`1062af5`, the 3.29.0 release, #455). Delta
  `1062af5..7fcf8c5` on `main`: 10 commits (#456–#464, #466), 95 files,
  +8 334 / −170. The shipped code is **52 files, +3 326 / −113**: PHP under
  `includes/`, `uninstall.php` and `migrations/` 36 files +2 970 / −111; the
  storefront bundle source and the admin bundle source without tests 7 files
  +195 / −1; the new block workspace and its registration 9 files +161 / −1.
  The rest is tests (29 files, +4 101), the catalogs, DECISIONS / STATUS /
  CLAUDE.md, the docs site and the release scripts.
  - **#460 (CON-360):** "Notify me when it's back" — a new PUBLIC,
    unauthenticated route `GET` / `POST /wp-json/smaily-connect/v1/stock-alert`
    that takes a typed email address from a guest; table
    `smly_rec_stock_alert` (migration 014); the storefront bundle
    `sc-stock-alert.js` (its own IIFE pass); My Account → Stock alerts; the
    `smaily/stock-alert` block and `[smaily_stock_alert]` shortcode; three
    queue event types drained by `StockAlertFlusher`; the Event Log's
    Details, the privacy exporter and eraser, the janitor's retention and
    uninstall. `REST\PublicRequest` now holds the checks the signup route
    and this route share. **#462** tightened it after a review.
  - **#466 (CON-516):** a product that can be ordered again closes its open
    requests in the store's copy (one `UPDATE`).
  - **#461 (CON-382):** member prices for WooCommerce Memberships stores —
    §3 `group_prices`, §4 `price_group`, a representative member per set of
    plans, the YITH Dynamic Pricing guard, the user meta
    `_smly_rec_price_group`, import restarts on a rule or plan change.
    **#463** tightened it after a review.
  - **#459 (CON-513):** the catalogue row's public price on a Memberships
    store (the plugin's own disable / enable actions around the read).
  - **#458 (CON-422):** every order in the store's default currency, with
    the rate a multi-currency plugin stored on the order (WooPayments,
    CURCY, Aelia).
  - **#457 (CON-507):** the installation report names the merge tags of the
    ticked order fields (names, never values).
  - **#456:** `.zipignore` leaves `vendor/bin` out. **#464:** docs.
  - **#465** (block dev-tool `overrides`, Dependabot) was merged on GitHub as
    `72442a7` at 16:38 UTC, after this audit's baseline; it was read from
    `git diff 7fcf8c5 72442a7` (see "Confirmed clean").
- **Auditor:** Claude (Opus 5.5).
- **Method:** static read of the shipped diff and the code it reaches
  (`StockAlertEndpoint`, `PublicRequest`, `RequestThrottle`, `StockAlerts`,
  `StockAlertFlusher` and `AbstractD6Flusher`, `StockAlertRequests`,
  `StockAlertButton`, `StockAlertAccount`, `IngestQueue::has_parked()` /
  `delete_finished()` / `delete_unsent()` / `delete_for_privacy_request()`,
  `EventsEndpoint::detail()`, `GdprHandler`, `QueueJanitor::prune_table()`,
  `uninstall.php`, `Deactivation::AS_GROUPS`; `MemberPriceGroups`,
  `MembershipsHookHandler`, `CustomerPayloadBuilder`, `CustomerFlusher::
  on_stored()`, `LoginMerge::send_customer()`, `Bootstrap::
  restart_rec_import()`; `OrderPayloadBuilder::store_currency_rate()`;
  `ReportBuilder` / `TransactionalOrderFields::tags()`), against contract
  §6c (rules 1–9, the neutral answer, retention) and DECISIONS CON-360 /
  CON-516 / CON-382 / CON-513 / CON-422 / CON-507. The storefront bundle was
  built into a temporary directory (`vite build --mode stockalert --outDir
  <tmp>`) and passed `bin/check-bundle-scope.sh` (IIFE, no top-level
  import/export, no global leak); it was searched for tracker words. PHPCS
  (WordPress DB, escaping, nonce and input sniffs) and PHPStan were run in
  report mode (PHPStan: no errors); the unit tests of the changed classes
  (270) and the bundle's vitest file (8) pass. PHPCS / PHPStan / ESLint /
  TS suppressions added in the delta were listed and checked. Every finding
  below was checked against the code at `7fcf8c5`.

## Verdict

**0 Critical, 0 High, 0 Medium, 2 Low, 6 Info.** No finding blocks the
release on its own. The public route holds the contract's abuse model: the
logged-in shopper comes only from the `logged_in` auth cookie, a
state-changing post must come from the store's own pages (Fetch Metadata,
else `Origin`), a guest gets one byte-identical answer (status, body,
headers) for every outcome, the limits key on `REMOTE_ADDR` and on a keyed
hash of the typed address, every answer is `no-store, private`, and nothing
the engine answers reaches the browser. All new SQL is prepared; every
string printed into HTML is escaped; the My Account cancel carries a nonce;
the typed address is never logged, is hidden from the Event Log's Details
and is deleted after the engine answers. The member-price code sends plan
ids only — never a representative's id or a plan name — switches no user and
starts no cart or session. The two Lows are data-retention gaps: a guest's
typed address can outlive "until the engine has answered" when sending stops
(L1), and the new price-group user meta is outside the privacy exporter and
eraser (L2). **RESULT: 3.30.0 may proceed once Erkki has dispositioned L1
and L2** (fix, or accept in DECISIONS), and its release gate (Plugin Check
on the built ZIP) is green — see the code-quality report's L1 for the
warnings that gate can expect.

Erkki dispositioned every finding on 2026-12-09 (see "Disposition"): L1,
L2 and I5 are fixed in the audit-fix pull request (branch
`fix/audit-3.30.0`); I1–I4 and I6 are accepted.

## Findings

| # | Severity | Where | Summary | Before release? |
|---|---|---|---|---|
| L1 | Low | `includes/Smaily/RecEngine/StockAlertFlusher.php:107`–`:111`; `includes/Smaily/RecEngine/AbstractD6Flusher.php:140`–`:142`; `includes/Smaily/RecEngine/IngestQueue.php:600`–`:617`; `includes/DB/QueueJanitor.php:411`–`:415` | A guest's typed address stays in a `pending` queue row with no time limit when sending stops (Disconnect, a refused connection, the plugin deactivated): only `sent` / `failed` guest rows are deleted, and the janitor never prunes `pending` rows | Recommended (small), or accept in DECISIONS CON-360 |
| L2 | Low | `includes/Smaily/RecEngine/CustomerPayloadBuilder.php:64`, `:140`–`:149`; `includes/Privacy/GdprHandler.php:440`, `:635` | The new user meta `_smly_rec_price_group` (which set of membership plans the engine holds for the customer) is neither exported nor erased by the WP privacy tools | Recommended (small) |
| I1 | Info | `includes/REST/StockAlertEndpoint.php:104`, `:167`; `includes/REST/RequestThrottle.php:64`–`:71` | Behind a proxy that does not restore the client address, every shopper shares one bucket: 10 guest posts an hour and 120 reads a minute for the whole store, and anyone can use them up | No — the PRO-3620 model; see code-quality L3 |
| I2 | Info | `includes/REST/StockAlertEndpoint.php:166`–`:191` | The guest answer is identical in status, body and headers, not in time: the paths that stop early skip the queue write | No |
| I3 | Info | `includes/Smaily/RecEngine/StockAlerts.php:278`–`:292` | Anyone can ask back-in-stock emails for any address the store's list holds | No — contract §6c design, bounded |
| I4 | Info | `includes/REST/StockAlertEndpoint.php:108`–`:118` | On a browser that sends no Fetch Metadata and still sends the store's cookies cross-site, another site can read a logged-in shopper's button state | No — the PRO-3835 model |
| I5 | Info | `includes/Smaily/RecEngine/OrderPayloadBuilder.php:381`–`:414`, `:431`–`:436` | A stored exchange rate is checked numeric, positive and finite, but not for a plausible range; an absurd rate sends near-zero or huge amounts, and an amount that overflows to INF breaks the batch's JSON | No |
| I6 | Info | `uninstall.php:93`–`:128` | Uninstall leaves the new transients (`smly_rec_stock_alerts_live`, `…_unavailable`, `smly_stock_rl_*`); they expire within an hour | No |

### L1 — a guest's typed address can outlive the engine's answer

Contract §6c rule 8: "the typed address stays only in the queue item until
the engine has answered, and the connector then deletes the item, whatever
the answer". `request_guest()` writes the address into the row's `payload`
(entity id = the address's keyed hash). `StockAlertFlusher::flush()` deletes
the guest rows after every run, but `IngestQueue::delete_finished()` deletes
only `sent` and `failed` rows (`:600`–`:617`). A row stays `pending` when:

- **sending stops** — `AbstractD6Flusher::flush()` returns before reading a
  row when `sending_allowed()` is false (`:140`–`:142`): after Disconnect
  (the queue is kept), after a `403 tenant_inactive`, or while the plugin is
  deactivated (`Deactivation` cancels the flush action; the rows stay);
- the route stops taking new rows in those states (`enabled()` needs
  `sending_allowed()`), so the exposure is the rows that waited at that
  moment — normally at most a minute of guest requests, more while the
  engine answered 429 / 5xx and rows were parked.

The janitor prunes only `sent` and `failed` rows (`QueueJanitor.php:411`–
`:415`), so such a row keeps the address until a reconnect sends it, the
eraser is run for that exact address (`delete_unsent()` by the keyed hash —
it works), or uninstall drops the table. The store keeps, with no end date,
addresses nobody may have checked against the list — what rule 8 rules out.

**Recommended fix:** in `QueueJanitor` (or the stock flusher's own run,
which runs every minute only while sending is allowed — so the janitor),
delete `stock_alert.guest_request` rows older than a short limit (for
example 24 hours) in every status, with a debug line that counts them; or
drop the waiting guest rows on Disconnect and deactivation. Pin it with an
integration test that disconnects with a guest row waiting.

### L2 — the price-group marker is outside the privacy tools

`CustomerPayloadBuilder::remember_sent_price_group()` writes
`_smly_rec_price_group` = the key of the customer's set of WooCommerce
Memberships discount plans (`<prefix>wcm-<plan id>.<plan id>`) whenever the
engine stored a row carrying it (`CustomerFlusher::on_stored()`, the login
merge). The value says which paid membership plans the customer holds. The
WP privacy exporter lists the plugin's other user marker
(`identity_marker_export_items()`, `:440`) and the eraser deletes it
(`erase_identity_marker()`, `:635`); this one is in neither, so an Art 15
export misses it and an Art 17 erasure leaves it (uninstall deletes it,
`uninstall.php:208`). After an erasure the stale marker also makes the next
customer row send `price_group: null` once — harmless, but it is a record of
the erased customer's plans kept on the user.

**Recommended fix:** add the key to the identity-marker export group and
delete it in `erase_identity_marker()` (or a sibling), with a unit test in
`GdprHandlerTest`.

### Info notes

- **I1:** `RequestThrottle::client_ip()` reads only `REMOTE_ADDR` and an
  address that does not validate shares one bucket (PRO-3620: no trusted
  forwarding header, by design). A store behind a CDN or reverse proxy
  without real-IP configuration therefore has ONE guest bucket of 10 posts
  an hour and one read bucket of 120 a minute: a script, or an ordinary busy
  hour, exhausts them, after which every guest gets the neutral answer and
  nothing is queued, and reads get 429 (no button). Availability only — no
  data leaks. The silent loss is code-quality L3.
- **I2:** the invalid-address, over-a-limit, wrong-origin, honeypot and
  not-askable paths return before `request_guest()`'s `INSERT`; the
  difference is a few milliseconds. It tells the caller only what the caller
  knows (its own input, a product's askability, which the `GET` shows
  anyway) or that the typed address's hourly counter is already at 3 — which
  needs the victim to have asked three times that hour, and the probe itself
  counts. Nothing depends on whether the address is a customer or
  subscribed: the store looks nothing up; the engine decides after the
  answer. Contract §6c asks for the same status, body and text, which holds.
- **I3:** a guest request makes the engine send one back-in-stock email per
  product to an address only if it belongs to a subscribed customer (§6c),
  through the store's marketing account with Smaily's unsubscribe link.
  Bounds: 3 posts an hour per typed address and 10 per `REMOTE_ADDR` (store
  side), 10 open guest requests per customer and 500 guest requests per
  store an hour (engine side, `limit`).
- **I4:** WordPress's REST server sends credentialed CORS headers for any
  `Origin`. `state()` answers '' to `Sec-Fetch-Site: cross-site|same-site`;
  a browser that sends no Fetch Metadata (Safari before 16.4, Firefox before
  90) AND still sends the store's `logged_in` cookie on a third-party
  request (Safari blocks third-party cookies; Chrome sends the Lax-default
  cookie only on top-level GETs) could let another site read whether the
  shopper sees the button (that is, has the store's marketing consent and is
  in scope) or has an open request for a product. The posts are not
  affected: they need `same-origin` or a matching `Origin`. Same exposure as
  the recommendations route (PRO-3835).
- **I5:** `store_currency_rate()` takes the WooPayments, CURCY or Aelia
  rate when `is_numeric()` and `> 0`, and the result when `is_finite()`
  (`:402`). There is no plausible range, and `in_store_currency()` does not
  check the converted amount: a corrupt rate in order meta (written by the
  currency plugin or anyone who can edit order meta) sends the order with
  near-zero or huge money, and a product such as `1e300 × 1e10` is INF,
  which `wp_json_encode()` refuses, so the whole order batch fails to
  encode. Writing order meta needs a plugin or a shop manager, so this is
  robustness, not an attack surface. A range check (for example
  `1e-6 < rate < 1e6`) and `is_finite()` on each converted amount would
  close it; the debug line already names the order id and the currency
  codes only.
- **I6:** `uninstall.php` sweeps `smly_rec_%` and `smly_plus_%` options and
  the `_transient_smly_profiling_%` / `_transient_smly_held_%` rows; the new
  `_transient_smly_rec_stock_alerts_*` (15 min) and the route's counters
  `_transient_smly_stock_rl_*` (≤ 1 h, named by md5 of an IP or of a keyed
  hash — no address) match none and expire by themselves.

## Confirmed clean

- **Public route — identity:** `logged_in_user_id()` is
  `wp_validate_auth_cookie( '', 'logged_in' )`; the user id, email and
  customer id never come from the request (`StockAlertFlusher::
  row_to_object()` reads the email and `external_id` from the user at send
  time). The session limit is keyed on md5 of the cookie's session token
  and the user id.
- **Public route — CSRF:** a logged-in `POST` (request or cancel) passes
  only `PublicRequest::from_own_pages()`: `Sec-Fetch-Site: same-origin`, or,
  with no Fetch Metadata, an `Origin` equal to `home_url()`'s origin; a
  missing `Origin` is refused, `Sec-Fetch-Site: none` too. The guest post
  runs the same check (refused → the neutral answer). The `GET` changes
  nothing. My Account's cancel form checks a nonce
  (`wp_verify_nonce( …, 'smly_stock_alert_cancel' )`) and cancels only the
  current user's row (`get_current_user_id()`).
- **Public route — neutral answer:** every guest path returns
  `neutral()` = `StockAlertButton::guest_answer()`: 200, the same `{html}`,
  the same headers; the queue write is the only difference, made before the
  answer and before the engine sees anything. The 404 (switch off or sending
  not allowed) is store-wide, not per address. `skipped_items[]` reasons
  reach only the debug log, as counts.
- **Public route — input:** `PublicRequest::text()` takes only a string;
  `is_address()` = non-empty, ≤ 254 bytes, `FILTER_VALIDATE_EMAIL` and
  `is_email()`; `product` is cast to int and must be a published simple
  product or variation (of a published parent) that is out of stock;
  `action` is compared to fixed words; the honeypot drops silently.
- **Public route — limits and caching:** guests 10/h per `REMOTE_ADDR` and
  3/h per typed address (counter named `md5( wp_hash( strtolower( address
  ) ) )`), logged-in 20/h per session, reads 120/min per address; every
  answer, the 404 and 429 included, carries `Cache-Control: no-store,
  private`; a `GET` with `Sec-Fetch-Site: cross-site|same-site` answers ''.
- **Output escaping:** `StockAlertButton::html()` / `guest_answer()` —
  merchant texts `esc_html()`, the newsletter link `esc_url()`, attributes
  `esc_attr()`, ids `%d`; the honeypot is off-screen and `aria-hidden`.
  `StockAlertAccount::render()` — name `esc_html()`, permalink `esc_url()`,
  the nonce field is WordPress's own markup. The block / shortcode slot
  prints an int id or ''. The bundle puts only the server's `{html}` into
  the container (`innerHTML` of a same-origin answer).
- **SQL:** `StockAlertRequests` — every value through `$wpdb->prepare()` or
  `$wpdb->update()` / `delete()` with formats; the table name is
  `$wpdb->prefix` + a constant. The CON-516 restock close is
  `$wpdb->update()` with `%d` / `%s` formats. `IngestQueue::has_parked()` /
  `delete_finished()` build `%s` placeholder lists for the event types.
  `MemberPriceGroups::member_rows()` binds the statuses (`%s`) and plan ids
  (`%d`); only `{$wpdb->posts}` and the placeholder strings are interpolated.
  Migration 014 is a plain `CREATE TABLE` with a unique `(user_id,
  product_id)` key.
- **What is stored and logged:** the typed address lives only in the guest
  row's `payload` and, after the send, its `sent_payload`; both are deleted
  with the row after the engine's answer (but see L1), and `EventsEndpoint::
  detail()` returns neither for a guest row. A D6 refusal stores
  `d6_item_error field=<field>` and `{http, outcome, error: {field}}`; a
  whole-request failure stores the code (CON-301). The new debug lines carry
  counts, codes, error class + `file:line`, an order id and currency codes —
  never an address, a user id, a product id (stock alerts) or a
  representative's id.
- **GDPR:** export — the store's copy of a user's requests
  (`stock_alert_export_items()`). Erase — the copy (`delete_for_user()`),
  a waiting logged-in request or cancel (`delete_unsent()` by user id), a
  waiting or failed guest request (`delete_unsent()` by the address's keyed
  hash, the same `anonymous_id()` the row was written with, lower-cased),
  and a sent row whose `sent_payload` carries the address
  (`delete_for_privacy_request()`); the §9 deletion is queued as before.
  Retention — open rows expire after 90 days, closed rows go 30 days after
  closing (`prune()`, behind `Migrator::schema_ready()`).
- **Uninstall / deactivation:** the table is in uninstall's drop list; the
  options `smly_plus_rec_stock_alerts` / `smly_plus_stock_alert_texts` match
  the `smly_plus_%` sweep; `_smly_rec_price_group` is deleted for every
  user; the AS group `smaily-rec-stock-alerts` is in
  `Deactivation::AS_GROUPS`, and its hook (`smly_rec_*`) is swept by
  uninstall's Action Scheduler cleanup.
- **Storefront bundle:** `sc-stock-alert.js` is built in its own pass
  (`--mode stockalert`), is an IIFE with no top-level import / export and
  leaks no global (`check-bundle-scope.sh` OK on a build in a temporary
  directory); it contains none of `beacon`, `track`, `collect`, `analytics`,
  `pixel`, `telemetry`; the route is `/stock-alert`. It is in
  `check:bundle-scope`, `verify-release-zip.sh` and CI's dist check. It
  sends `credentials: 'same-origin'` and `cache: 'no-store'`.
- **Member prices (CON-382 / CON-513):** the wire carries the group key —
  the connection prefix, `wcm-` and plan post ids — and prices; the
  representative's id stays in the request's snapshot and is in no log line
  (counts only). No `wp_set_current_user()`; Memberships' own API is asked
  with the representative's id. `request_has_cart_items()` reads the
  `WC()->cart` property only (no `wc_load_cart()`, no session start); in an
  Action Scheduler run it is null. YITH is read only through
  `ywdpd_get_price_rules()`; an unreadable YITH sends no group prices. The
  public-price read fires Memberships' documented disable / enable actions
  only when discounts are applying, and the enable runs in `finally`.
  `restart_rec_import()` restarts an import as "Import now" does, gated on a
  connection; it sends nothing itself.
- **Currency (CON-422):** the store currency is the stored option, never the
  filtered `get_woocommerce_currency()`; every money field (total, order and
  line discounts, line totals, unit price) goes through one conversion; with
  no usable rate the order goes as charged, in its own currency (see I5 for
  the range).
- **Installation report (CON-507):** `merge_tags` are the tags of the ticked
  order fields, at most 50, names only; `readme.txt` says so.
- **Suppressions:** two `phpcs:ignore …EscapeOutput.OutputNotEscaped` with
  reasons in `StockAlertAccount::render()` (escaped above / WordPress's
  nonce markup) — correct; `phpcs:disable` blocks for the prepared custom-
  table SQL. No `@phpstan-ignore`, `@ts-ignore`, `@ts-expect-error` or
  `eslint-disable` was added to shipped code.
- **#465 (after the baseline):** `blocks/package.json` gains `overrides`
  for `glob`, `katex`, `markdownlint-cli`'s `js-yaml` / `minimatch` /
  `smol-toml` and `test-exclude`'s `minimatch` — lint and test tools only;
  none is a runtime dependency of a block build (WordPress packages are
  externals). `git diff 7fcf8c5 72442a7` touches only `blocks/package.json`,
  `blocks/package-lock.json`, CLAUDE.md and DECISIONS, and no
  `node_modules/@wordpress/*` lock entry changes, which matches the PR's
  "the built blocks stay the same"; this audit did not build them.

## Release gate — not part of this audit

No ZIP was built and Plugin Check was not run. The code-quality report's L1
lists the warnings the gate can expect beyond the accepted 17. The gate must
also confirm that the shipped `sc-stock-alert.js` passes the bundle-scope
check inside `bin/verify-release-zip.sh`.

## Conclusion

The new public route is built to the contract's abuse model and holds it:
identity from the session, own-pages posts, one neutral guest answer,
address-free logs and limits, no-store answers. The member-price and
currency code send no identifier beyond plan ids and touch no user or cart
state. Two retention gaps remain, both small to close: a guest's address in
a row that cannot be sent (L1) and the price-group marker outside the
privacy tools (L2). Erkki decides whether to close them before 3.30.0.

## Disposition (2026-12-09, Erkki)

| # | Disposition |
|---|---|
| L1 (Low) | **Fixed in the audit-fix pull request** (branch `fix/audit-3.30.0`) — the daily janitor deletes `stock_alert.guest_request` rows older than one day in ANY status, pending included, with a debug line that counts them (`QueueJanitor::GUEST_STOCK_ALERT_RETENTION_DAYS`, not filterable). Unit + integration tests; DECISIONS "CON-360" addendum; the docs site's privacy paragraph (EN + ET). |
| L2 (Low) | **Fixed in the audit-fix pull request** — the WP privacy exporter lists `_smly_rec_price_group` beside the identity marker ("Recommendation price group") and the eraser deletes it. Unit tests in `GdprHandlerTest`; DECISIONS "CON-382" addendum. |
| I1 | Accepted — the PRO-3620 model (`REMOTE_ADDR` only, no trusted forwarding header). The silent loss is closed by code-quality L3: each limit that trips writes a debug line, and the docs site's firewall list now says a store behind a proxy needs the web server's real-IP setting. |
| I2 | Accepted — the difference is milliseconds and tells the caller only what it already knows; §6c asks for the same status, body and text, which holds. |
| I3 | Accepted — contract §6c design, bounded by the store's and the engine's limits; the email goes only to a subscribed customer, with Smaily's unsubscribe link. |
| I4 | Accepted — the same exposure as the recommendations route (PRO-3835); it needs a browser without Fetch Metadata that still sends the store's cookies cross-site, and the posts are not affected. |
| I5 | **Fixed in the audit-fix pull request** — a stored rate is used only when the factor lies in `1e-7`…`1e7` and every converted amount is finite; otherwise the order goes as charged with the no-rate debug line naming the reason. Unit tests in `OrderPayloadBuilderTest`; DECISIONS "CON-422" addendum (the bound and why); the docs site's currency paragraph (EN + ET). |
| I6 | Accepted — the transients expire within an hour by themselves and hold no address. |
