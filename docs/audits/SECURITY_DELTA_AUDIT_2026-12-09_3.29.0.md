# Security delta audit — before 3.29.0 (3.28.0..28c9e6c)

Follows [`SECURITY_DELTA_AUDIT_2026-12-08_3.28.0.md`](SECURITY_DELTA_AUDIT_2026-12-08_3.28.0.md)
and the 3.28.0 release-gate row in [`INDEX.md`](INDEX.md). Both stay valid for
what they covered. This one covers everything that landed on `main` after
the 3.28.0 tag, ahead of the 3.29.0 release. The code-quality half of the
same pass is [`CODE_QUALITY_DELTA_AUDIT_2026-12-09_3.29.0.md`](CODE_QUALITY_DELTA_AUDIT_2026-12-09_3.29.0.md).

- **Date:** 2026-12-09
- **Baseline:** tag `3.28.0` (`f3dee1c`, the 3.28.0 release, #433). Delta
  `f3dee1c..28c9e6c` on `main`: 17 commits (#434–#450), 84 files,
  +14 112 / −9 040 (most of it `blocks/package-lock.json`). The shipped
  code is **39 files, +607 / −187**: PHP under `includes/` 17 files
  +495 / −112; the admin bundle source without its tests 3 files +8 / −3;
  the block workspaces without the lockfile and tests 19 files +104 / −72
  (two source lines; the rest is build, lint and test configuration that
  changes the shipped block builds). The rest is tests, the catalogs,
  DECISIONS / LESSONS / STATUS / CLAUDE.md, the docs site and the root
  lockfile.
  - **#443 (CON-329):** `OrderPayloadBuilder::engine_status()` — a
    cancelled order without a WooCommerce payment date is not sent to
    Campaign Intelligence (live hook, flusher, import);
    `CustomerScope::buyers_sql()` gains a raw `NOT EXISTS` on the payment
    date, on HPOS and legacy storage.
  - **#445 (CON-63):** the storefront's Smaily consent read (the cards
    request, My Account, the browse relay) waits at most 3 s and pauses
    that account's storefront reads for 2 minutes after no answer or a 5xx
    (`ProfilingConsent::may_profile_on_storefront()`,
    `Smaily\Client::get_contact_consent( $email, $timeout )`).
  - **#449 (CON-510):** every storefront newsletter tick starts the welcome
    whatever the contact sync setting, with `force_opt_in` true; where
    contact sync does not send the contact, the tick first queues a minimal
    subscribing contact write.
  - **#448 (CON-511):** the Smaily → store unsubscribe sync-back runs every
    15 minutes on its own Action Scheduler action, with an overlap guard,
    and reads nothing while "Sync contacts to Smaily" is off.
  - **#446 (CON-70):** the upgrade lock's stale takeover is one conditional
    `UPDATE`.
  - **#437 (CON-272):** the console link opens only when
    `SetupExchange::is_allowed_engine_url()` accepts it.
  - **#444 (CON-56):** the blocks build with `@wordpress/scripts` 37; every
    `*.asset.php` depends on `react-jsx-runtime`, and the checkout opt-in
    block maps `react/jsx-runtime` to it by hand.
  - **#438 (CON-273):** the admin store totals are kept in a 5-minute
    transient. **#439:** the one-time form-workflow step reads post content
    in batches of 50 ids. **#441 (CON-509):** an admin import panel race.
  - **#435:** dev-tool `overrides` (not shipped). **#440:** a test.
    **#434, #436, #442, #447, #450:** docs.
- **Auditor:** Claude (Opus 5.5).
- **Method:** static read of the shipped diff and the code it reaches
  (`HookHandler` — every caller of `run_as_storefront_optin()` and
  `record_newsletter_optin()`, `Profile_Settings`, the welcome bounds of the
  form route; `ProfilingConsent` — every caller of the storefront gate,
  `write()`, `fallback_on_error()`; `CustomerScope` and `OrderBackfillJob::
  table_spec()`; `UpgradeLock` against WordPress's `add_option()`;
  `SetupExchange::is_allowed_engine_url()`; `ContactReconciler`;
  `uninstall.php`; `Deactivation::AS_GROUPS`), against DECISIONS CON-329 /
  CON-63 / CON-510 / CON-511 / CON-70 / CON-272 / CON-56 and WooCommerce's
  own sources (`WC_Checkout::process_checkout()`, the Store API checkout
  route, `WC_Order::maybe_set_date_paid()`, the order data stores). The
  block workspaces were built in the audit's worktree (`npm run ci` and
  `npm run build` in `blocks/`) and the five built scripts and their
  `*.asset.php` were inspected. PHPCS / PHPStan / ESLint / TS suppressions
  added in the delta were listed and checked. Every finding below was
  checked against the code at `28c9e6c`.

## Verdict

**0 Critical, 0 High, 0 Medium, 1 Low, 3 Info.** No finding blocks the
release on its own. The new raw SQL is built from `$wpdb->prefix`, the
storage's fixed table spec and placeholders only; the storefront consent
read fails closed and stores nothing on a failure or a pause; the console
link rule refuses every look-alike tried; the lock's takeover is a prepared
compare-and-set; the shipped block scripts carry no React of their own and
are wrapped. The one Low is CON-510's welcome: a guest checkout or a My
Account registration is an anonymous way to subscribe any address in the
store's Smaily account and start a `force_opt_in` welcome (with the
welcome's discount code), and none of the bounds the public form route got
in 3.28.0 apply to it. **RESULT: 3.29.0 may proceed** — Erkki
dispositioned L1 on 2026-12-09 (see "Disposition": fixed by #453, every
tick welcome now has the form route's bounds), and Plugin Check on the
built ZIP shows only the accepted set (see "Release gate").

## Findings

| # | Severity | Where | Summary | Before release? |
|---|---|---|---|---|
| L1 | Low | `includes/Integrations/WooCommerce/HookHandler.php:384`–`:397`, `:420`–`:439`, `:479`, `:502`, `:1043`; bounds only at `:365`–`:377` | A scripted guest checkout (no payment needed) or registration subscribes any address and starts a `force_opt_in` welcome with its discount code; the form route's 24 h per-address cooldown and 3-codes-per-posting-address cap do not apply; since CON-510 also on a store with contact sync off | Erkki decides |
| I1 | Info | `includes/Privacy/ProfilingConsent.php:297`–`:312` | The storefront read pause is account-wide: one unanswered read stops every shopper's storefront reads of that account for 2 minutes — fail-closed, never a consent decision | No — by design (CON-63) |
| I2 | Info | `includes/Integrations/WooCommerce/HookHandler.php:437`; `includes/Smaily/Flusher.php:438`–`:440` | `force_opt_in` on every tick welcome re-subscribes in Smaily a contact who unsubscribed there, also under legitimate interest, where the tick's contact sync sends no status | No — Erkki's decision (CON-510) |
| I3 | Info | `includes/Bootstrap.php:685`–`:688` | With "Sync contacts to Smaily" off, an unsubscribe made in Smaily no longer reaches the store's `user_newsletter` (the daily tick read it whatever the switch said) | No — documented (CON-511, docs site EN + ET); see code-quality L3 |

### L1 — a storefront tick is an unbounded anonymous welcome trigger

CON-478 opened a public route that subscribes an address and starts the
welcome, and the 3.28.0 audit fixes bound it: one form welcome per address
per 24 h (`FORM_WELCOME_COOLDOWN_PREFIX`, `HookHandler.php:365`) and at most
three welcomes with a discount code per posting address (`REMOTE_ADDR`) per
24 h (`:374`). CON-510 makes the storefront tick a second way to the same
outcome — a subscribing contact write (where contact sync does not send the
contact) and a welcome with `force_opt_in` true (`enqueue_tick_welcome()`,
`:420`–`:439`) — and neither bound applies there: the only dedupe is
`self::$welcomed`, one welcome per address per PHP request (`:421`, `:449`).

Who can make a tick:

- **A guest at the classic checkout:** `on_checkout_order_processed()` reads
  `$posted_data['user_newsletter']` and calls `maybe_welcome_checkout_optin()`
  (`:536`). WooCommerce fires `woocommerce_checkout_order_processed`
  *before* it takes the payment (`WC_Checkout::process_checkout()`: the
  action, then `process_order_payment()` only when the cart needs payment),
  so a pending order with any billing address is enough. The checkout nonce
  of a logged-out visitor is the same for every logged-out visitor, so a
  script can post it.
- **A guest at the block checkout:** `on_checkout_block_optin()` takes the
  Store API extension value only when it is `=== true`, from the shopper's
  own request, and stores it in the protected order meta
  `_smaily_newsletter_optin`; `woocommerce_store_api_checkout_order_processed`
  fires before the Store API route's `process_payment()`. Same reach as the
  classic form.
- **A registration on My Account** (when the store allows it):
  `smaily_save_registration_newsletter_optin()` checks the registration
  nonce (public, like the checkout's) and the posted tick, then
  `record_newsletter_optin()` — a welcome in every mode (`:502`, `:1043`).

So with the welcome on, a script can, per address, start a welcome to any
address, as often as it creates orders; resubscribe an address that
unsubscribed in Smaily (`force_opt_in`, I2); and, with a welcome discount
code configured, get one single-use code per new address (plus-addressing
gives an unlimited supply to one inbox) — the farming the 3.28.0 audit's
L2 capped for the forms. Each round costs the script one pending order (or
one account), which the merchant sees in wp-admin.

What is new in the delta: before CON-510 the same held on a store with
contact sync on (a guest tick subscribed in every mode — CON-439 / CON-442 —
and started the welcome, with `force_opt_in` false); CON-510 adds stores with
contact sync off, registration and My Account ticks under checkout-only, and
`force_opt_in` on every tick welcome. Only the storefront's own requests can
make a tick: a staff edit, an import, the WooCommerce REST API and the
sync-back write `user_newsletter` outside `run_as_storefront_optin()` or
never reach the checkout hooks (see "Confirmed clean").

**Recommended (Erkki decides):** apply the form route's bounds to every
guest and registration tick welcome — the per-address cooldown (keyed hash,
24 h) and the per-posting-address code cap (`PAYLOAD_WITHHELD`) — in
`enqueue_tick_welcome()`, so the forms and the ticks do one thing, as
DECISIONS CON-510 intends; or record in DECISIONS CON-510 that the bounds are
deliberately form-only, and say in the 3.29.0 release notes that a
configured welcome code now goes to every tick on a store with contact sync
off.

### Info notes

- **I1:** the pause transient is `smly_profiling_paused_<account key>`;
  any storefront read of that account that times out, fails on the network
  or gets a 5xx sets it, whoever the shopper is. For 2 minutes every
  logged-in shopper's cards request then shows no cards, the relay forwards
  their events anonymous, and My Account shows only what was known. Nothing
  is decided or stored from the pause — it can hide no opt-out — and a
  4xx (429 included) never pauses, so a shopper's own request cannot set it
  with an answer Smaily gives.
- **I2:** the Flusher passes `force_opt_in` only for a `welcome` row whose
  payload has it `=== true` (`Flusher.php:440`); since CON-510 every tick
  welcome has it (`HookHandler.php:437`). In legitimate-interest mode a My
  Account tick's contact sync sends no status, so before CON-510 it left an
  unsubscribed contact unsubscribed; now the welcome re-subscribes it.
  Erkki confirmed this choice on 2026-12-09 (DECISIONS CON-510 (1)).
- **I3:** `on_contact_reconcile()` returns before any read while the switch
  is off. Its stated reason — "with contact sync off the store sends no
  contact" — no longer holds since CON-510 writes a sync-off store's ticks;
  the effect on the welcome is code-quality L3. No send path was found that
  mails a contact on the stale flag: the first-order email and the cart
  reminder read Smaily before every send (`AutomationConsent`, CON-196 /
  CON-386), and contact sync itself is off.

## Confirmed clean

- **`CustomerScope::buyers_sql()` (CON-329):** the added `NOT EXISTS`
  interpolates only `$prefix` (`$wpdb->prefix` at the caller), the alias
  `o` and the column names of `OrderBackfillJob::table_spec()`; the status
  `wc-cancelled` is a `%s` argument; the legacy meta keys are literals; the
  whole string goes through `$wpdb->prepare()` with its `$args` (the
  existing `phpcs:ignore` on that call). The paid read matches how
  WooCommerce stores and reads the date: HPOS
  `wc_order_operational_data.date_paid_gmt` (a `NULL`able `datetime`,
  `OrdersTableDataStore`), legacy `_date_paid` (a timestamp or `''`) then
  `_paid_date` (2.6's local date or `''`), which
  `WC_Order_Data_Store_CPT::read_order_data()` reads in that order. A
  missing operational-data row reads as unpaid on both sides. The live hook,
  the flusher and the import ask the same `engine_status()`; nothing new is
  stored or logged.
- **Storefront consent read (CON-63):** `may_profile_on_storefront()`
  answers the daily cache, else a 3 s read, else `false` (`?? false`); a
  failed or paused read throws inside `read_back()` before `remember()`, so
  no daily cache, stale cache, durable opt-out or engine opt-out is written
  from it — in the account-per-language mode a paused or failed *other*
  account read fails the whole decision closed too. The cards request and
  the relay call it; My Account's `known_preference()` uses the same read
  and then shows only `stored_preference()`. The pause is keyed per account
  key (not per address), finite (autoload off) and swept by uninstall
  (`_transient_smly_profiling_%`). The debug line carries the account key
  and the error class, code and `file:line` (`DebugLog::where_with_code()`),
  never the remote message (CON-301). The timeout reaches only
  `get_contact_consent()`; every other read keeps 30 s.
- **Who starts a tick welcome (CON-510):** `self::$storefront_optin` is set
  only by `run_as_storefront_optin()`, whose callers are
  `record_newsletter_optin()` (classic checkout via
  `woocommerce_checkout_update_user_meta`, block checkout, My Account
  registration with its nonce) and `smaily_save_wc_account_fields()`
  (`woocommerce_save_account_details` — WooCommerce checks that nonce — and
  `woocommerce_created_customer`, where the account-details nonce is absent
  and nothing is saved). The wp-admin profile save
  (`personal_options_update`, `edit_user_profile_update`), imports, the
  WooCommerce REST API and the sync-back (`ContactReconciler::is_applying()`)
  write `user_newsletter` without the flag; with the switch off and no flag,
  `handle_newsletter_change()` returns before any queue write. Orders made in
  wp-admin or through the REST API fire neither checkout hook. The
  subscribing write carries only `email`, `fields: []`, `is_unsubscribed` 0
  and the language, is routed by `maybe_enqueue()` → `with_account()`
  (CON-446), and carries `contact_key`, so the exporter and the eraser find
  it like every other `contact.sync` row.
- **Sync-back on its own action (CON-511):** group
  `smaily-connect-contact-reconcile` is in `Deactivation::AS_GROUPS`; the
  hook (`smly_plus_*`) is swept by uninstall; the gates run before any read;
  the overlap guard counts `in-progress` actions of the hook (the running one
  included), so a second copy reads nothing; the cursor still moves only
  after a read loop that did not throw, and `apply()` is idempotent, so a
  re-read page changes nothing. Load: one action-log read per account per
  15 minutes, paged by the existing `MAX_PAGES` cap.
- **Upgrade lock takeover (CON-70):** one `$wpdb->prepare()`d
  `UPDATE … WHERE option_name = %s AND option_value = %s`, `1 ===` the
  changed rows, the key's cache entry deleted. A stale object-cache value
  makes the `UPDATE` match nothing — no lock, the next request reads the
  database. (The free-lock path's `add_option()` is not atomic: code-quality
  L2.)
- **Console link (CON-272):** `is_allowed_engine_url()` refuses control
  characters, spaces and backslashes before parsing, then requires `https`,
  host exactly `intelligence.smaily.com` (compared lower-cased), no port, no
  user or password. Tried against the rule: `…smaily.com@evil.example`
  (user), `evil.example#@intelligence.smaily.com` (host `evil.example`),
  `intelligence.smaily.com.` (trailing dot), `:443`, a full-width slash, a
  `%40` in the host, `https:/\…` — all refused. No case was found where
  PHP reads the engine host and a browser opens another. The 502 carries
  the plugin's own message and no link (CON-301).
- **Block builds (CON-56):** built in the audit's worktree: all five
  scripts start `(()=>{"use strict"` and end `})();`; none contains React
  internals (`__SECRET_INTERNALS`, `__CLIENT_INTERNALS`, `ReactCurrentOwner`)
  or an element symbol of its own; each reads `ReactJSXRuntime`; the only
  globals they name are webpack's own chunk arrays
  (`webpackChunksmaily_checkout_optin`, `webpackChunksmaily_newsletter_block`),
  as before. Every `*.asset.php` lists `react-jsx-runtime` (core since
  WordPress 6.6, the plugin's floor) beside the `wp-*` / `wc-*` handles it
  had. `.zipignore` drops the new lint and test configs.
- **Store totals (CON-273):** the transient holds four integers, no address
  or name; it is per site, finite (autoload off); `forget_store_totals()`
  runs on any add, update or delete of the contact-sync switch, mode and
  engine config.
- **Form adoption batches (#439):** ids are `intval()`'d and bound as `%d`
  placeholders through `prepare()`; the 1 000-post cap is kept.
- **Admin race (CON-509):** client-side state only; no new request.
- **Error texts (CON-301):** the new debug lines (the consent pause, the
  sync-back's overlap skip) and the console refusal carry codes, account
  keys and plugin-worded text only.
- **Suppressions:** one `phpcs:ignore WordPress.DB.DirectDatabaseQuery.
  DirectQuery, …NoCaching` with its reason on the takeover `UPDATE`
  (`UpgradeLock.php:73`). No `@phpstan-ignore`, `@ts-ignore`,
  `@ts-expect-error` or `eslint-disable` was added to shipped code.

## Release gate — not part of this audit

No ZIP was built and Plugin Check was not run during the audit itself. The
**expectation from the code** was 0 ERRORS / 17 WARNINGS, the accepted set
by file and code, with `DynamicHooknameFound` moved from
`HookHandler.php:402` to `:405` (CON-510 added lines above it); the new
takeover query carries a `phpcs:ignore`, and the files of the other
accepted warnings are unchanged.

**Run on the bump commit `c4555bf` (2026-12-09, branch
`erkki/release-3.29.0`, on top of main `d73fb76`, i.e. this audit #451 and
its fixes #452 / #453 / #454):** local ZIP built per CLAUDE.md steps 2–6 in
a fresh worktree (`npm ci`, `npm run build:admin` — bundle scope OK,
`composer run install-block-modules && composer run build`, translations on
the host with `WP_CLI_BIN=vendor/bin/wp` — the regenerated `.pot` /
`-et.po` (874 msgids against the committed 877) reverted, only the `.mo` /
`.json` build artifacts kept — `composer install --no-dev
--optimize-autoloader`, `composer run package`, dev vendor restored).
**ZIP 1 157 131 B, SHA256
`9efb22642b3541a3e211e5eef819bde758fb059d184c18bc039dc0a52b4ead88`,
build-hash `c4555bf`, 448 entries, `bin/verify-release-zip.sh … 3.29.0`
VERIFY OK (43 checks).** Every block `*.asset.php` lists
`react-jsx-runtime`. Plugin Check 2.2.0 on that ZIP (own worktree wp-env,
WordPress 7.2, `smaily-connect-pkg`, `--slug=smaily-connect
--exclude-directories=vendor`): **0 ERRORS / 17 WARNINGS**, the accepted
set by file and code — `DirectQuery` + `NoCaching` at `BackfillJob.php:790`,
`IngestQueue.php:523` and `:552`, `QueueJanitor.php:298`,
`EventsEndpoint.php:848`; `DynamicHooknameFound` at
`TransactionalPayloadBuilder.php:200`, `:271`, `HookHandler.php:427`
(predicted 405: #453, merged after the audit baseline, added lines above
it), `MarketingConsent.php:42`; `UnescapedDBParameter` at
`CartSessionStore.php:310`, `:334`, `GdprHandler.php:732`. `UpgradeLock.php`
(#446's takeover `UPDATE` and #452's `INSERT IGNORE`, both under a
`phpcs:ignore` with the reason) draws no finding.

## Conclusion

The delta's high-risk surfaces hold: the new SQL is prepared and reads the
payment date where WooCommerce keeps it on both storages, the storefront
consent read fails closed and stores nothing on a failure, the console link
cannot leave the engine host, and the shipped block scripts load React from
WordPress. One Low remains on consent: CON-510 gave the storefront tick the
form's power to subscribe and welcome any address, without the form's
bounds. Erkki decides whether to bound it before 3.29.0.

## Disposition (2026-12-09, Erkki)

| # | Disposition |
|---|---|
| L1 (Low) | **Fixed in PR #453, merged as main `19127d9`** — every tick welcome goes through the form path's limits (`HookHandler::enqueue_limited_welcome()`): one welcome per address per 24 h and at most 3 welcome codes per posting address per 24 h, form signups and ticks counted together; the tick's contact write is unchanged (DECISIONS "CON-510" addendum). The 3.29.0 changelog in `readme.txt` says so. |
| I1 | Accepted — by design (DECISIONS "CON-63"), no change for 3.29.0. |
| I2 | Accepted — Erkki's decision (DECISIONS "CON-510"), no change; the 3.29.0 changelog says a tick resubscribes an earlier unsubscriber. |
| I3 | Accepted as documented (CON-511); its effect on the welcome (code-quality L3) is fixed in PR #453: the sync-back now also reads while the welcome is on (DECISIONS "CON-511" addendum). |
