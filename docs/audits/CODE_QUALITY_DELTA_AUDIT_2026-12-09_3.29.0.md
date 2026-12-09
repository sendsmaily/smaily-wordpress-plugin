# Code-quality delta audit — before 3.29.0 (3.28.0..28c9e6c)

The code-quality half of the pre-3.29.0 pass. The security half, the delta
description (commits, sizes) and the release-gate note (no ZIP built,
Plugin Check expectation) are in
[`SECURITY_DELTA_AUDIT_2026-12-09_3.29.0.md`](SECURITY_DELTA_AUDIT_2026-12-09_3.29.0.md).

- **Date:** 2026-12-09
- **Baseline:** tag `3.28.0` (`f3dee1c`). Delta `f3dee1c..28c9e6c` on `main`
  (#434–#450): 17 commits, 84 files, +14 112 / −9 040; shipped code 39
  files, +607 / −187.
- **Auditor:** Claude (Opus 5.5).
- **Method:** read of the shipped diff for correctness, robustness,
  duplication and naming against the codebase's rules (CLAUDE.md
  "Architecture pattern", the one-accessor rules, "Background jobs run the
  new code before the upgrade", "Every shipped bundle is an IIFE", CON-301),
  test coverage of each change and of its risky paths, and the docs the
  change should have moved. Focused passes on which orders CON-329 leaves
  out against what WooCommerce stamps (`WC_Order::maybe_set_date_paid()`),
  on the upgrade lock against WordPress's `add_option()` (WordPress 7.x
  `wp-includes/option.php`), and on how CON-510 and CON-511 — merged the
  same night — meet on a store with contact sync off. The block workspaces
  were built in the audit's worktree.

## Verdict

**0 High, 0 Medium, 3 Low, 5 Info.** Every PR carries its tests — unit and
integration for the never-paid rule on both storages (`RecEngineOrdersTest`,
`RecEngineOrderBackfillTest`, `RecEngineCustomerBackfillTest`), the
storefront read and its pause against a hanging Smaily
(`StorefrontSmailyReadPauseTest`), the tick welcome with contact sync on and
off (`WelcomeTriggerAudienceTest`), the 15-minute action, its gates and its
overlap guard (`ContactReconcileScheduleTest`), two takeovers of one stale
lock (`UpgradeLockTakeoverTest`), the console host rule, the totals cache
and its invalidation (`EnvDetectorStoreTotalsTest`), and the import panel
race under StrictMode. The three Lows sit at edges the tests do not reach:
CON-329 drops the cancellation of an order it earlier sent as a sale (L1);
the lock's free-lock path is still `add_option()`, which WordPress writes as
an upsert (L2); and CON-511's "switch off reads nothing" no longer matches
CON-510's "switch off still writes the tick" (L3). **RESULT: 3.29.0 may
proceed** — L1 was fixed by #454, L2 by #452 and L3 by #453 (see
"Disposition", Erkki 2026-12-09), and Plugin Check on the built ZIP shows
only the accepted set (the security report's "Release gate" and the 3.29.0
row of [`INDEX.md`](INDEX.md)).

## Findings

| # | Severity | Where | Summary | Before release? |
|---|---|---|---|---|
| L1 | Low | `includes/Integrations/WooCommerce/OrderHookHandler.php:105`–`:112`; `includes/Smaily/RecEngine/OrderPayloadBuilder.php:245`–`:261`; `includes/Smaily/RecEngine/OrderFlusher.php:103` | An order the plugin sent as a sale without a payment date — a custom fulfilment status reached from pending or on hold, or a virtual-only order moved to Processing by hand — is no longer updated when it is cancelled: the engine keeps it as a purchase | Recommended, or accept in DECISIONS CON-329 |
| L2 | Low | `includes/Support/UpgradeLock.php:26`–`:27`, `:43`, `:47`–`:51` | `add_option()` is `INSERT … ON DUPLICATE KEY UPDATE` behind a non-atomic pre-check, so the free-lock path is not the atomic primitive the class relies on; the new "released meanwhile" retry skips even the pre-check | Recommended (small) |
| L3 | Low | `includes/Bootstrap.php:685`–`:688`; `integrations/woocommerce/profile-settings.class.php:431`–`:445`; `includes/Integrations/WooCommerce/HookHandler.php:1024` | On a consent-mode store with contact sync off, an unsubscribe in Smaily no longer clears `user_newsletter`, so that shopper's checkout box is hidden and a My Account save with the box still ticked is no change: no CON-510 welcome, no resubscribe from the store | Erkki decides |
| I1 | Info | `bin/check-bundle-scope.sh`; `bin/verify-release-zip.sh:88`–`:89`; `blocks/checkout-optin/webpack.config.js:68`–`:77` | The bundle-scope proof and its inlined-React check cover the admin and storefront bundles only; the block builds — whose JSX runtime is now mapped by hand — are checked for presence only | No |
| I2 | Info | `includes/Privacy/ProfilingConsent.php:272`, `:447`–`:463` | On the storefront path the PRO-3191 carry write still waits Smaily's 30 s and ignores the read pause | No |
| I3 | Info | `includes/Wizard/EnvDetector.php:359`; `uninstall.php:112`–`:128` | Uninstall does not sweep the `smly_plus_store_totals` transient; it expires in 5 minutes | No |
| I4 | Info | `includes/Smaily/RecEngine/Backfill/OrderBackfillJob.php:95` | The orders import's total still counts the never-paid cancelled orders the flusher skips, so a finished run's total stays above its sent count | No — documented (DECISIONS CON-329) |
| I5 | Info | `readme.txt` (at the bump) | Merchant-visible changes that belong in the 3.29.0 release notes | Release notes |

### L1 — a cancellation of an order sent as a sale can be dropped

`engine_status()` returns `''` for every `cancelled` order whose
`get_date_paid()` is null (`OrderPayloadBuilder.php:245`–`:261`); the live
hook then queues nothing (`OrderHookHandler.php:105`–`:112`) and the flusher
turns a queued or imported row into the status terminal skip
(`OrderFlusher.php:103`). The rule assumes "no payment date" means "never
sent as a sale". WooCommerce stamps the date only when the order reaches its
payment-complete status (processing, or completed for an order that needs no
processing) or passes processing to completed (`WC_Order::
maybe_set_date_paid()`), and the plugin sends more than that as a sale:

- **A custom fulfilment status** (`label-printed`, `shipped`, …) maps to
  `processing` (F3-42's denylist). An order moved there from pending or on
  hold — a bank-transfer order the merchant ships straight after the money
  arrives — is sent as a sale with no payment date; DECISIONS CON-329 says
  so ("still goes through as a sale"). If it is cancelled later, the
  transition (`processing` → `cancelled` in engine terms) reaches the new
  check and is dropped.
- **A virtual-only order** a staff member moves to Processing by hand (its
  payment-complete status is completed, so Processing stamps nothing) —
  STATUS lists this as the known limit "treated as never paid".

In both cases the engine received the order as `processing` and, because
the cancellation is no longer sent (UPSERT on the order id), keeps it as a
purchase: the customer's spend, the product's sales and the onboarding check
count an order that was cancelled. Before CON-329 the cancellation was sent.
No test covers a cancelled order that was sent as a sale without a payment
date (`OrderPayloadBuilderTest::test_the_payment_date_decides_only_for_a_
cancelled_order` varies the status, not the history).

**Recommended fix:** make "never paid" mean "never sent as a sale" for an
order that was: stamp an order meta (through the order API, HPOS-safe) when
the flusher sends the order with a sale status, and let `engine_status()`
return `cancelled` when the stamp is there; or, smaller, apply the rule in
the live hook only when the previous status maps to `''`
(`map_status( $from_status ) === ''`: pending, on hold, failed → cancelled),
and accept the import / retry side in DECISIONS CON-329. Add the
custom-status → cancelled case to `RecEngineOrdersTest`.

### L2 — `add_option()` is an upsert, so the free lock is not atomic

The class docblock calls `add_option()` "the atomic primitive (INSERT IGNORE
on the unique option_name)" (`UpgradeLock.php:26`–`:27`), and CON-70 keeps it
"for a free lock". WordPress's `add_option()` is not an `INSERT IGNORE`: it
first asks `get_option()` (skipped when the `notoptions` cache lists the
key) and then runs `INSERT … ON DUPLICATE KEY UPDATE option_value =
VALUES(option_value), …`, returning false only when the query reports no
row changed (WordPress 7.x `wp-includes/option.php`, the `add_option()`
query). MySQL reports 2 for a row the clause updated with a different
value. So:

- **Two requests that find no lock** (the common case at the start of an
  update: an admin page and its admin-ajax calls, or an Action Scheduler
  run, all reach `maybe_run_upgrade()`) both pass the pre-check; if their
  inserts land in different seconds, the second overwrites the first's
  value and also gets `true` (`:43`) — both run `Activation::run()`, the
  parallel migration PRO-2434 exists to prevent.
- **The new retry** (`:47`–`:51`): `get_option()` that finds no row puts the
  key into `notoptions`, so the `add_option()` right after it skips its
  pre-check and upserts unconditionally — if another request took the lock
  between the two calls, this one overwrites it and holds it too.

Both windows are a few milliseconds, which is why no test has met them; the
consequence is the one the lock was built against.

**Recommended fix:** acquire a free lock with the same kind of statement
the takeover uses — `$wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO
{$wpdb->options} ( option_name, option_value, autoload ) VALUES ( %s, %s,
'off' )", … ) )`, holding the lock exactly when it reports 1 row, then
`wp_cache_delete()` of the key and of `notoptions` — and correct the
docblock. The `false === $seen` branch then needs no special case.

### L3 — the 15-minute sync-back and the tick welcome disagree on "switch off"

CON-511 stops the sync-back while "Sync contacts to Smaily" is off
(`Bootstrap.php:685`–`:688`) because "with contact sync off the store sends
no contact" (DECISIONS CON-511). CON-510, merged after it, makes a sync-off
store send every storefront tick to Smaily as a subscribing contact write
plus a `force_opt_in` welcome, and in consent mode the tick still writes
`user_newsletter` 1 (`record_newsletter_optin()`). On such a store:

1. a registered shopper ticks the box: `user_newsletter` 1, subscribed in
   Smaily, welcomed;
2. the shopper unsubscribes in Smaily: the sync-back reads nothing, so
   `user_newsletter` stays 1 (in 3.28.0 the daily tick read Smaily whatever
   the switch said, so the flag dropped to 0 within a day);
3. the shopper wants the newsletter again: the classic checkout hides the
   box for a subscribed user (`current_user_subscribed()`,
   `profile-settings.class.php:431`–`:445`), and in My Account the box is
   already ticked, so saving it is no change — `update_user_meta()` with the
   same value fires no hook, and `handle_newsletter_change()` needs
   `$old_value !== $new_value` (`HookHandler.php:1024`). No welcome, no
   resubscribe; unticking, saving and ticking again works.

The newsletter forms still work for that shopper. Under legitimate interest
and checkout-only the record is not read, so only consent mode is touched.

**Recommended (Erkki decides):** run the sync-back in consent mode whenever
setup is finished and the store can write contacts — with contact sync on,
or with the welcome on (CON-510 writes ticks then) — or accept the corner in
DECISIONS CON-511 and say on the docs site (EN + ET) that a store with
contact sync off keeps its own subscription record as last set in the store.

### Info notes

- **I1:** `bin/check-bundle-scope.sh` runs on `dist/admin/admin.js` and the
  three storefront bundles (`package.json` `check:bundle-scope`,
  `verify-release-zip.sh`); the block builds are only required to exist
  (`verify-release-zip.sh:88`–`:89`). CON-56 moved them to a new external
  (`react-jsx-runtime`), and the checkout block's mapping is hand-written
  (`webpack.config.js`) because WooCommerce's extraction plugin 3.1 would
  bundle React 19's runtime — caught by hand before the merge. Built in the
  audit's worktree they are clean (security report, "Block builds"); a
  later regression would not be caught by CI. A static step in
  `verify-release-zip.sh` — the block scripts start with an IIFE, contain no
  React internals, and each `*.asset.php` lists `react-jsx-runtime` — would
  pin it.
- **I2:** `read_back()` runs the PRO-3191 carry (`write( …, true )`,
  `:272`) after a storefront read Smaily answered within 3 s, when the store
  holds a durable opt-out that the Smaily contact lacks; `write()` calls
  `write_profiling_consent()` with the client's default 30 s and does not
  look at the pause (`:447`–`:463`). Rare (an opt-out whose write never
  landed), and the decision is right either way (`remember( …, false )`);
  only the wait CON-63 set out to bound is not bounded there.
- **I3:** `uninstall.php` sweeps `smly_plus_%` options and the
  `_transient_smly_profiling_%` / `_transient_smly_held_%` transients; the
  new `_transient_smly_plus_store_totals` matches neither and expires on
  its own after 300 s.
- **I4:** `OrderBackfillJob::count_orders()` still counts every cancelled
  order; the flusher skips the never-paid ones (not counted in
  `sent_count`), so a finished Orders import shows a total above what it
  sent. DECISIONS CON-329 records this.
- **I5 — release-note items:** (1) a cancelled order that was never paid is
  no longer sent to Campaign Intelligence, and no longer puts its buyer in
  the customer scope (CON-329); (2) a newsletter tick at checkout, on
  registration or in My Account starts the welcome whatever the contact sync
  setting, re-subscribes the contact in Smaily (`force_opt_in`), and with
  contact sync off writes the ticking contact to Smaily as a subscriber
  (CON-510) — with a welcome discount code configured, every such tick gets
  one; (3) unsubscribes made in Smaily reach the store every 15 minutes,
  and not at all while "Sync contacts to Smaily" is off (CON-511); (4) the
  storefront's Smaily consent read waits at most 3 s and pauses 2 minutes
  after an outage — no recommendations for logged-in shoppers meanwhile
  (CON-63); (5) the "Open Campaign Intelligence" button opens only
  `https://intelligence.smaily.com` links (CON-272); (6) the Smaily Connect
  pages' store totals can be up to 5 minutes old (CON-273); (7) the blocks
  now load core's `react-jsx-runtime` script (WordPress 6.6+, the existing
  floor; CON-56).

## Confirmed clean

- **One rule per decision:** the never-paid rule lives in
  `OrderPayloadBuilder::engine_status()`, asked by the hook and the flusher
  (the import goes through the flusher); `buyers_sql()` is its SQL form,
  pinned on both storages by integration. The storefront gate is one
  method beside `may_profile()`, sharing `read_back()` — no copied consent
  logic. Every tick welcome goes through `enqueue_tick_welcome()`.
- **Background-job rules:** the new action has no table dependency (no
  `Migrator::schema_ready()` gate needed, as DECISIONS CON-511 says), its
  group is in `Deactivation::AS_GROUPS`, it is armed by the hourly
  registration pass, and an updated store gets it on the next `init`
  (Activation drops the verified marker). The daily tick no longer runs the
  sync-back, so it never runs twice.
- **Options and transients:** the pause and the totals are finite
  transients (autoload off); the integration suite's `EnvScrub` sweeps the
  pause prefix; `forget_store_totals()` is hooked for every input option.
- **Batched form scan (#439):** same filter and 1 000-post cap, ids first,
  50 contents a query — memory bounded per batch.
- **Admin (CON-509):** the start counter is a ref, read when the stored-run
  answer arrives; a Start after the answer works as before; the test runs
  under StrictMode on fake timers.
- **Docs:** DECISIONS has CON-329, CON-63, CON-56, CON-70, CON-510, CON-511
  and CON-272; the docs site changed in EN + ET together (welcome, the
  master switch, the 15-minute line, the merge-tag reference); the catalogs
  carry the three new admin strings with Estonian; STATUS records every
  merge (#450 for #448 / #449); CLAUDE.md has the wp-scripts 37 note.
- **Error texts (CON-301):** no new log line, stored reason or answer
  carries a remote message.

## Disposition (2026-12-09, Erkki)

| # | Disposition |
|---|---|
| L1 (Low) | **Fixed in PR #454, merged as main `d73fb76`** — the order flusher marks an order the engine stored as a sale with no payment date (`_smly_rec_sent_as_sale`, through the order API), and a cancelled order with that mark is sent as `cancelled`. Orders sent as sales before #454 carry no mark and stay purchases in the engine when cancelled later — accepted (DECISIONS "CON-329" addendum). |
| L2 (Low) | **Fixed in PR #452, merged as main `200fce6`** — a free lock is one `INSERT IGNORE` of the row, never `add_option()`; the key's cache and `notoptions` are cleared after the insert (DECISIONS "CON-70" addendum). |
| L3 (Low) | **Fixed in PR #453, merged as main `19127d9`** — Erkki's decision: the sync-back runs in the "Subscribers only" mode when contact sync OR the welcome is on (DECISIONS "CON-511" addendum). |
| I1 | Accepted, no change for 3.29.0; a static block-build check in `bin/verify-release-zip.sh` (IIFE, no React internals, `react-jsx-runtime` in every `*.asset.php`) is a STATUS follow-up. The 3.29.0 gate checked the asset files by hand. |
| I2 | Accepted, no change for 3.29.0; bounding the storefront carry write is a STATUS follow-up. |
| I3 | Accepted, no change for 3.29.0 (the transient expires by itself in 5 minutes). |
| I4 | Accepted — documented (DECISIONS "CON-329"), no change. |
| I5 | Accepted — in the 3.29.0 release notes (`readme.txt` changelog: the tick welcome whatever contact sync says, the subscriber write and the resubscribe, the welcome and code limits, the 15-minute unsubscribe sync, the never-paid cancelled order, the storefront consent read and its pause, the console link, the faster admin pages, the block tools on WordPress 6.6). |
