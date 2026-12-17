# Security + code-quality delta audit — before 3.32.0 (3.31.0..160646b)

Follows [`SECURITY_DELTA_AUDIT_2026-12-11_3.31.0.md`](SECURITY_DELTA_AUDIT_2026-12-11_3.31.0.md),
[`CODE_QUALITY_DELTA_AUDIT_2026-12-11_3.31.0.md`](CODE_QUALITY_DELTA_AUDIT_2026-12-11_3.31.0.md)
and the 3.31.0 release-gate row in [`INDEX.md`](INDEX.md). They stay valid
for what they covered. This one covers everything that landed on `main`
after the 3.31.0 tag, ahead of the 3.32.0 release. The security half and the
code-quality half are both in this file.

- **Date:** 2026-12-17
- **Baseline:** tag `3.31.0` (`4afa3d1`, the 3.31.0 bump, #479). Delta
  `4afa3d1..160646b` on `main`: 10 commits (#480–#489), 47 files,
  +8 667 / −7 799. Most of that is the translation catalogs (#482: the
  `.pot` / `-et.po` regenerated once with WP-CLI 3, 915 msgids each) and
  `composer.lock` (#482: the dev-only `wp-cli/wp-cli-bundle` ^3.0). The
  shipped code is **17 files, +916 / −148**: PHP under `includes/`,
  `integrations/`, `public/`, `migrations/` and `uninstall.php` 15 files
  +905 / −138; the admin bundle source without tests 2 files +11 / −10.
  The rest is tests (17 files +1 563), DECISIONS / STATUS / CLAUDE.md, the
  contract copy, the docs site, `bin/build-i18n.sh` and the three lockfiles.
  - **#486 (CON-523):** the store's record of Smaily opt-outs moves from the
    two whole-array options CON-520 added (`smly_plus_smaily_opt_outs`,
    `smly_plus_smaily_suppressed`) into a table,
    `{prefix}smly_plus_opt_out` (migration 015: `address_hash` CHAR(32)
    primary key, `opted_out_at`, `suppressed`). Migration 016
    (`Migration\OptOutTableMove`) copies both options in 2,000-row
    statements and deletes them only when every statement succeeded, else
    answers `Migrator::DEFERRED`. `Smaily\OptOutStore` holds every table
    query; `OptOutMemory` uses it once `Migrator::table_ready( 15, … )` is
    true and keeps reading the options until migration 016 has run to the
    end (`Migrator::applied( 16 )`). `Migrator::REQUIRED_VERSION` is 16;
    uninstall drops the table.
  - **#484 (CON-526):** the public product feed (`/smaily-rss-feed`) lists
    up to 250 products (was 100) and keeps a built feed 15 minutes in a
    transient keyed by a known category slug, one of five sorts or none,
    `ASC` / `DESC`, the locale, the currency and the plugin version; the
    address's limit and tax rate are applied after the cache; a signed-in
    request neither reads nor stores it. The Settings card's Limit field
    takes its maximum from the boot payload (`rss.maxLimit`).
  - **#488 / #489 (CON-527):** `woocommerce_update_product` and
    `woocommerce_update_product_variation` queue a catalogue re-sync
    (`CatalogHookHandler::on_update_product()`, a variation as its variable
    product) — a scheduled sale that starts or ends, and every managed-stock
    reduction at checkout; a per-request dedupe stops before `expand()`.
    `WPMLAdapter` reads each translation's permalink and title with WPML
    switched to its language and switches back in a `finally`.
    `Activation::run()` restarts the products import once on every
    connected store (`resend_catalog_once()`, marker
    `smly_rec_catalog_links_sales_resent`), sharing one restart with the
    CON-518 price-basis step.
  - **#482 (CON-89):** `bin/build-i18n.sh` refuses any WP-CLI major but 3;
    the catalogs regenerated once (918 → 915 entries, no translation
    changed). **#481:** contract copy synced to v1.40.6 (wording only).
    **#483 / #485:** `css-what` 8.1.0 in the block tools, `vite` 6.4.6 in the
    admin tools — dev tooling, nothing in the ZIP changes (#485's six built
    files are byte-identical per its record). **#480 / #487:** STATUS only.
- **Auditor:** Claude (Opus 5.5).
- **Method:** static read of the shipped diff and the code it reaches
  (`OptOutStore`, `OptOutMemory`, `OptOutTableMove`, migrations 015 / 016,
  `Migrator::migrate()` / `table_ready()` / `applied()`, `uninstall.php`,
  `ContactReconciler::reconcile()`, `Flusher::dispatch()`,
  `AutomationConsent::refusal()`, `BackfillJob`'s opt-out skip,
  `GdprHandler`'s exporter and eraser, `HookHandler`'s forget paths;
  `Rss`, `Helper::price_parts()` / `prices_on_tax_rate()`,
  `Data_Handler::get_products()`, the feed template, `EnvDetector`,
  `RssFeedSection`; `CatalogHookHandler`, `CatalogPayloadBuilder::expand()`
  / `build()`, `IngestQueue::enqueue()`, `WPMLAdapter`, `Activation`,
  `Bootstrap::restart_rec_import()`), against DECISIONS CON-523 / CON-526 /
  CON-527 / CON-520 / CON-518, CLAUDE.md and the docs site. `npm run
  ci:strict` was run on `160646b`: exit 0 (PHPCS project ruleset 0 errors,
  PHPStan no errors, PHPUnit unit 2 373 tests, vitest 664). PHPCS with the
  WordPress DB, prepared-SQL, escaping, nonce and input sniffs on the changed
  PHP files: 0 errors, 0 warnings (the new `phpcs:ignore` in `Migrator` and
  the file-wide `phpcs:disable` in `OptOutStore` were read and their reasons
  checked). Catalogs: `.pot` and `-et.po` hold the same 915 msgids; the
  delta adds no translatable string. `composer.lock`'s runtime packages are
  unchanged (`woocommerce/action-scheduler` only). **The integration suite
  was not run and the dev wp-env was not touched** (out of this audit's
  scope); CI runs both order-storage legs and the oldest stack on the PR.
  Every finding below was checked against the code at `160646b`.
- **PCP:** to run at the release gate, against the built ZIP.

## Verdict

**Security: 0 Critical, 0 High, 0 Medium, 3 Low, 6 Info. Code quality:
0 High, 0 Medium, 1 Low, 7 Info.** Nothing is release-blocking on its own;
as at 3.31.0, the Lows wait for Erkki's disposition (fix, or accept in
DECISIONS) before the release.

Erkki dispositioned every Low on 2026-12-17 (see "Disposition"): all four
are fixed in PR #491; for L2 he chose "wait and retry".

The new table never holds an address: only the keyed hash
`md5( wp_hash( … ) )`, a time and a flag. Every query goes through
`$wpdb->prepare()`; the only interpolated parts are `$wpdb->prefix` + a
class constant and placeholder groups the code builds itself
(`(%s, %d, %d)` per row, `%s` per `IN` item), never a value. The exporter
and the eraser read and write through the same rules, uninstall drops the
table, and `EnvScrub` truncates it. The feed's cache key holds fixed sets
only, so an address cannot grow it without bound; the password-protected
exclusion, the limit clamp and the output escaping are unchanged. The new
catalogue hooks queue an entity id with an empty payload — nothing about
the shopper. The WPML switch is restored in a `finally`. The one-time import
restart runs only from `Activation::run()`.

The three Lows: on a database server that folds table names to lower case,
a table prefix with an upper-case letter makes migration 016 move every
opt-out record into a table the reader never sees (L1); a failed read of
the table answers "not remembered" (L2); and the feed's 15-minute cache
stores the prices one guest's WooCommerce session produced, for every later
reader (L3). The code-quality Low: a sale of one variation re-queues every
variation of its product in the checkout request (CQ L1).

## Security findings

| # | Severity | Where | Summary | Before release? |
|---|---|---|---|---|
| L1 | Low | `includes/DB/Migrator.php:212`–`:227`; `includes/Migration/OptOutTableMove.php:40`–`:58` | `table_present()` compares the `SHOW TABLES` answer case-sensitively, and migration 016 copies and deletes the options without asking the same test: on `lower_case_table_names=1` with an upper-case prefix, every remembered opt-out and every post-erasure suppression entry goes unread | Recommended (two small changes) |
| L2 | Low | `includes/Smaily/OptOutStore.php:46`–`:62`; `includes/Smaily/OptOutMemory.php:219`–`:245` | `OptOutStore::row()` answers null both for "no row" and for a failed read; `remembers()` / `holds_back()` then let the contact sync, the import row and the automation check through | Needs Erkki's decision (a send rule) |
| L3 | Low | `integrations/woocommerce/rss.class.php:212`–`:241`; `integrations/woocommerce/helper.class.php:21`–`:35` | The cached feed prices are computed in the first guest request of a key, with that guest's WooCommerce session (tax location, a VAT exemption, Discount Rules cart conditions), and served to every reader for 15 minutes | Needs Erkki's decision (extends an accepted DECISIONS point) |
| I1 | Info | `integrations/woocommerce/rss.class.php:225`–`:227`, `:263`–`:264` | A signed-in request builds 250 products on every request, whatever limit it asks | No — accepted in DECISIONS CON-526 |
| I2 | Info | `integrations/woocommerce/rss.class.php:229`–`:239` | The key count is bounded, the stored size is not: an anonymous client can store (categories + 1) × 11 × languages × currencies feeds of up to 250 rendered descriptions each | No |
| I3 | Info | `integrations/woocommerce/rss.class.php:283` | A product description's shortcodes are now rendered once, in a guest request, and that output is served 15 minutes | No — `wp_kses_post()` still applies |
| I4 | Info | `includes/Multilingual/WPMLAdapter.php:92`–`:155` | The WPML language switch runs in Action Scheduler and admin requests (and in the rare checkout of an unpublished product); its side effects beyond the language (cookie, WooCommerce Multilingual's currency) are unverified on real WPML | No — human check with CON-527 |
| I5 | Info | `includes/Migration/OptOutTableMove.php:40`–`:58`; `includes/Smaily/OptOutMemory.php:146`–`:157`, `:386`–`:398` | Migration 016 can race a live opt-in: a forget that lands during the copy can be undone, and a forget's option write can re-create an option the migration just deleted | No — fail-safe direction, a short window |
| I6 | Info | `includes/Activation.php:72`, `:234`–`:262` | Every connected store sends its whole catalogue once after the update | No — Erkki's decision (CON-527) |

### L1 — a case-folding database hides the table from the reader, after the options are gone

`Migrator::table_present()` asks
`SHOW TABLES LIKE <esc_like( $wpdb->prefix . 'smly_plus_opt_out' )>` and
treats the table as there only when the answer is byte-identical to the
name it built (`$found === $table`, `:224`). On a server with
`lower_case_table_names=1` — MySQL on Windows, and the default of Azure
Database for MySQL — table names are stored and listed in lower case, so a
table prefix with an upper-case letter (`WP_`, a mixed-case random prefix)
never matches: `OptOutStore::ready()` answers false for good.

Migration 016 does not ask that test. `OptOutTableMove::run()` writes the
rows (the server folds the name, so the `INSERT`s succeed), and then deletes
both options (`:54`–`:55`). From then on `OptOutMemory` takes the "before
migration 015" path: it reads and writes the two options, which are now
empty. Every address-only opt-out the store remembered (guests, addresses
without a WP user, deleted and re-addressed customers — pre-3.31.0 audit L3)
and every suppression entry an erasure left are in a table nothing reads.
The next status-less contact sync, cart reminder or first-order email to
such an address goes through, and a contact deleted in Smaily is created
again as subscribed — the case CON-520 closes; an erased address is no
longer held back. Nothing logs it. Registered customers keep their user
meta and are not affected.

The likelihood is low (both conditions are uncommon), but the failure is
silent and touches consent and erasure.

**Recommended fix:** (1) compare without case in `table_present()`
(`is_string( $found ) && strcasecmp( $found, $table ) === 0`); and (2) give
the writer and the reader one existence test: in
`OptOutTableMove::run()`, call `Migrator::forget_schema_check()` and answer
`DEFERRED` unless `OptOutStore::ready()` is true, so the options are never
deleted while the reader cannot see the table. A unit test of
`table_present()` with a lower-case answer pins (1).

### L2 — a failed read of the table answers "not remembered"

`OptOutStore::row()` returns null when `get_row()` returns nothing — no
row, or a database error. `OptOutMemory::remembers()` then falls back to
the options (gone once migration 016 has run) and the WP user's meta, and
answers false. So on a failed read:

- `Flusher::dispatch()` sends a contact sync that `holds_back()` should have
  held back (`Flusher.php:253`);
- the contact import includes a remembered user (`BackfillJob.php:524`);
- `AutomationConsent::refusal()` goes on to read Smaily (`:63`) — which still
  refuses an unsubscribed contact, but finds no contact for one deleted in
  Smaily.

The harm is bounded: Smaily keeps an existing contact's status on a
status-less sync, so the exposure is the contact deleted in Smaily (created
again as subscribed) and the post-erasure suppression entry. The same
fail-open existed with CON-520's option read (`get_option()` returns the
default on a database error), but the table makes every check its own query
with no object cache in front, and the plugin's rule elsewhere is that a
read error decides nothing (CON-286).

**Recommended fix (needs Erkki — it changes when a send waits):** let
`row()` tell a failed read apart (return `false`, or throw, when
`$wpdb->last_error` is set after the query), and on a failed read make
`holds_back()` throw a retryable error in the Flusher (the row stays
pending and is asked again), the import skip the user for this run, and
`AutomationConsent` refuse with a read-failure reason. Or accept the
fail-open in DECISIONS CON-523.

### L3 — the feed cache stores one guest's session prices

`Rss::cached_items()` builds the first 250 products of a key in the
request that misses the cache, and stores `Helper::price_parts()` for
every reader: `wc_get_price_to_display()` /
`wc_get_price_excluding_tax()` and the Discount Rules for WooCommerce
percentage (`advanced_woo_discount_rules_get_product_discount_percentage`).
All of them read the current WooCommerce customer and cart. A guest's
session can carry:

- a billing or shipping country for tax — accepted in DECISIONS CON-526 for
  geolocation ("another guest can get that price for up to 15 minutes");
- a VAT exemption, which EU VAT-number plugins set on the guest's customer
  at checkout — `wc_get_price_to_display()` then shows prices without VAT;
- a cart that meets a Discount Rules condition (a subtotal, a quantity) —
  the percentage then lowers every product's current price.

DECISIONS CON-526 keeps signed-in requests out of the cache because "their
prices can be their own (… a VAT exemption, Discount Rules for
WooCommerce), and they must not reach the newsletter". A guest can carry
the same state, and anyone can choose to: add items to a cart, enter a VAT
number, then request the feed address of a key whose cached copy has
expired. The next newsletter that reads the feed within 15 minutes then
shows that price. The key holds the currency, so a currency switcher is
covered. Integrity only: the prices are the store's own, nothing about the
guest is stored or disclosed.

**Recommended fix (needs Erkki — it changes which price an address without
`tax_rate` shows):** build the cached items in a neutral context, the
CON-518 pattern (`ShopPriceBasis::shown()`): set `WC()->customer` to null
and pin `woocommerce_get_tax_location` to the store's base for the length
of `build_items()`, restored in a `finally`; and store only from a request
with no WooCommerce session (`WC()->session->has_session()` false) — a
request with a session reads the cache, and on a miss builds for itself
without storing. Or extend DECISIONS CON-526's "Accepted" to name the VAT
exemption and Discount Rules cases.

### Info notes

- **I1:** a signed-in request (any customer account) builds 250 products on
  every request and slices, also for `limit=1` (before: `limit`, at most 100,
  for anyone). Accepted in DECISIONS CON-526. Passing `feed_limit( $limit )`
  to `build_items()` on the uncached path would cut a small-limit request's
  cost without touching the cached path.
- **I2:** DECISIONS CON-526 bounds the entry count; the size of each is up to
  250 kses-filtered descriptions. An anonymous client that walks every
  category × sort × order can keep that many transients stored (rewritten in
  place, removed by WordPress's daily expired-transient cleanup). On a
  persistent object cache that refuses an item over its size limit (after
  compression), `set_transient()` fails silently and that key builds 250
  products on every request. Not measured; no store-sized feed is known to
  reach it.
- **I3:** `wp_kses_post( do_shortcode( description ) )` now runs once per key
  in a guest request and its output is served 15 minutes. A merchant
  shortcode that prints request data (a URL, a cookie value) would store
  the first requester's output for everyone. `wp_kses_post()` still strips
  scripts.
- **I4:** `WPMLAdapter` switches WPML's language per translation and back.
  The switch is restored in a `finally` on every path, and it runs where
  `CatalogPayloadBuilder::build()` runs: Action Scheduler (flushers,
  imports), admin requests that capture a removal, and — only for an
  unpublished product — a checkout's stock hook. Whether WPML's switch also
  writes its language cookie, or WooCommerce Multilingual moves the
  session's currency with it, depends on their versions; the restore runs
  last, so the request ends on its own language. WPML is not in wp-env;
  the human check on MiuMjau (DECISIONS CON-527) is the proof.
- **I5:** while migration 016 copies (seconds at 300,000 rows; the version is
  already 15, so live writes go to the table), a parallel request is
  possible — `UpgradeLock` keeps out a second upgrade, not the reconciler or
  a storefront opt-in. A `forget()` that deletes a row the copy then
  re-inserts leaves the address held back (the fail-safe direction, as
  3.31.0's CQ I1); a `drop_from_option()` that read the option before the
  migration's `delete_option()` writes it back, as an orphan nothing reads
  or erases once `options_gone()` is true (uninstall's `smly_plus_%` sweep
  still removes it).
- **I6:** `resend_catalog_once()` restarts the products import on every
  connected store at the update, gated on `is_connected()` and the import's
  own `sending_allowed()`; a store whose CON-518 step restarted it in the
  same run does not start it twice. Erkki's decision; the engine receives
  each store's full catalogue in the days the update rolls out.

## Code-quality findings

| # | Severity | Where | Summary | Before release? |
|---|---|---|---|---|
| CQ L1 | Low | `includes/Integrations/WooCommerce/CatalogHookHandler.php:162`–`:168`, `:331`–`:348`; `includes/Smaily/RecEngine/CatalogPayloadBuilder.php:117`–`:127` | A sale of one variation with managed stock loads every variation of its product in the checkout request and queues one catalogue row per variation; DECISIONS CON-527 and CLAUDE.md say one row | Recommended, or correct the docs |
| CQ I1 | Info | `includes/Smaily/OptOutMemory.php:111`–`:120`; `includes/Smaily/ContactReconciler.php:141`–`:147` | `record()` ignores a failed `delete()` / `upsert()`, and the reconciler saves its cursor: the page's records are lost | No — as CON-520's `update_option()` |
| CQ I2 | Info | `includes/Smaily/OptOutMemory.php` (`map()`) | `map()` became public (`@internal`) for migration 016 | No |
| CQ I3 | Info | `includes/Smaily/OptOutStore.php:149`–`:163` | `ON DUPLICATE KEY UPDATE … VALUES( col )` is deprecated from MySQL 8.0.20 (a warning, still supported); MariaDB has no alias form | No — keep for MariaDB |
| CQ I4 | Info | `STATUS.md` (`_Last updated_`, the CON-527 bullet, handoff (1)) | They say CON-527's PR is open and not merged; it is merged (#488 `fe140ce`, #489 `160646b`) | Fix with the release record |
| CQ I5 | Info | `includes/Multilingual/WPMLAdapter.php:92`–`:124` | Each built row switches WPML's language twice per language; the cost per row in an import is unmeasured, and the CON-527 resend runs the full products import on MiuMjau right after the update | Watch the import |
| CQ I6 | Info | (Plugin Check, at the gate) | No accepted-warning file is in the delta, so no line moves; the new direct queries carry `phpcs:ignore` / `phpcs:disable` with reasons — no new warning predicted | Gate row |
| CQ I7 | Info | `readme.txt` (at the bump) | Merchant-visible changes for the 3.32.0 changelog and upgrade notice | Release notes |

### CQ L1 — a variation's sale re-queues every variation

`on_update_product()` turns a variation into its variable product
(`:164`–`:166`) and calls `on_save_product()`, whose `enqueue_sync()` runs
`expand()` — `wc_get_product()` for every child — and queues one
`catalog.upsert` per variation (`IngestQueue::enqueue()` is one
`INSERT IGNORE` each, no merge with a pending row). WooCommerce fires
`woocommerce_update_product_variation` at checkout from
`wc_update_product_stock()`'s `save()` for each sold variation with managed
stock. So a product with V variations costs, per sale, V product loads and
V inserts inside the shopper's checkout request, and V rows the flusher
builds and sends. The per-request dedupe (`:331`–`:340`) stops a second
expansion of the same product in one request, not the first.

DECISIONS CON-527 "Accepted" says "each product sold with managed stock now
queues one catalogue row in that request", and CLAUDE.md says "a sale
queues the sold products' rows"; for a variable product it is every
variation's row.

**Recommended fix:** on `woocommerce_update_product_variation`, queue only
that variation's unit — the same trash, auto-draft and publish checks
against its parent, its canonical variation through the detector — and
keep the whole-product expansion for the parent's own
`woocommerce_update_product`, which a scheduled sale and a parent save
still fire. Or keep the behaviour and correct DECISIONS CON-527 and
CLAUDE.md to say "one row per variation of a sold variable product".

### Code-quality Info notes

- **CQ I1:** `OptOutMemory::record()` drops the boolean `OptOutStore::delete()`
  / `upsert()` return, and `ContactReconciler::reconcile()` saves the cursor
  after the loop, so a failed statement loses that page's records for good.
  CON-520's `update_option()` lost them the same way; the table's 2,000-row
  statements make a failure less likely than one large option write.
  Stopping before `save_cursor()` when a write fails would let the next run
  read the page again.
- **CQ I2:** `OptOutMemory::map()` is public with an `@internal` tag so
  migration 016 can read the options without a second copy of the rule.
  Fine; it can go private again when the options path is removed.
- **CQ I3:** the replacement form (`INSERT … AS new ON DUPLICATE KEY UPDATE
  col = new.col`) needs MySQL 8.0.19 and does not exist in MariaDB, so
  `VALUES()` is the portable choice today; no action.
- **CQ I4:** STATUS.md's `_Last updated_`, its CON-527 bullet and handoff (1)
  still describe CON-527 as an open PR on branch
  `erkki/con-527-multilingual-urls-sale-prices`. The release record should
  move it to merged with both commits.
- **CQ I5:** `get_translations()` switches once per language and restores
  once per call; with WPML hooked into the switch (`switch_to_locale()` and
  its text-domain reload), the cost per product grows with the language
  count. The import's time budget (`ImportPace`) bounds a run, so a slower
  build means more ticks, not a timeout. MiuMjau (four languages) is where
  to look first.
- **CQ I6:** the delta touches none of the files in the accepted Plugin Check
  set (`BackfillJob.php`, `IngestQueue.php`, `QueueJanitor.php`,
  `EventsEndpoint.php`, `TransactionalPayloadBuilder.php`, `HookHandler.php`,
  `MarketingConsent.php`, `CartSessionStore.php`, `GdprHandler.php`). The new
  `Migrator::table_present()` query has a `phpcs:ignore` for `DirectQuery` /
  `NoCaching`; `OptOutStore.php` disables the DB sniffs file-wide with its
  reason. Expected at the gate: 0 ERRORS / 17 WARNINGS, the same lines.
- **CQ I7:** for `readme.txt`: the feed lists up to 250 products and keeps a
  built feed 15 minutes; a scheduled sale start or end reaches Campaign
  Intelligence; each WPML translation's own link and name; the update
  re-sends the product catalogue once on a connected store; the opt-out
  record moves to its own table (migration 015 / 016).

## Confirmed clean

- **Opt-out table SQL:** `row()`, `suppress()`, `delete()` and the batched
  `insert()` all go through `$wpdb->prepare()`. The table name is
  `$wpdb->prefix` + `TABLE_SUFFIX`; the `VALUES` list is built only from
  the literal groups `(%s, %d, %d)` / `(%s, NULL, %d)`, its arguments pushed
  beside them in the same order; `delete()` builds one `%s` per item of a
  `array_chunk()` of at most 2,000. The hashes come from `OptOutMemory::key()`
  or, in the migration, only keys matching `^[0-9a-f]{32}$`.
- **What is stored:** the keyed hash, a Unix time (NULL after an erasure)
  and a flag — never the address. Registered customers stay in the user
  meta. The eraser keeps only the hash with `suppressed = 1`
  (`suppress()` nulls the date); the exporter reads through
  `remembered_at()` / `suppressed()`, which read the row. Uninstall drops
  the table (pinned by `UninstallCleanupTest::test_drops_the_opt_out_table`);
  `EnvScrub` truncates it. No new log line.
- **Migration 016's failure modes:** a failed statement keeps both options
  and answers `DEFERRED` (the next update retries, later migrations still
  run); a re-run after a partial copy adds nothing twice (`COALESCE` keeps a
  date, `GREATEST` only turns the flag on); the options are deleted only
  after both copies succeeded; until 016 is applied, reads consult the
  options beside the table (`options_gone()`). Pinned by
  `SmailyOptOutTableTest` (the 3.31.0 shape kept whole, a cut-off copy
  finishing, a failed copy keeping the options). The only gap is L1.
- **Feed cache key:** the category is `sanitize_title()`d and must be a
  `product_cat` term before anything is stored; the sort is one of five or
  none; the order `ASC` / `DESC`; plus `get_locale()`, the currency and the
  version, hashed with `md5()`. No free value reaches the key, and an
  unknown category stores nothing (`RssFeedItemsTest::test_an_address_outside_the_fixed_sets_stores_nothing_new`).
  The transient has a finite TTL (not autoloaded); `EnvScrub` sweeps its
  prefix.
- **Feed exclusions and output:** `Data_Handler::get_products()` keeps
  `status` `publish` and `has_password` false (unchanged, pinned); the limit
  is clamped to 1–250 (`feed_limit()`), the slice after the cache; the
  signed-in bypass reads `is_user_logged_in()`; titles go through
  `plain_text()`, descriptions through `wp_kses_post()` and `Rss::cdata()`,
  prices through `number_format()` + `esc_html()`. The currency symbol's
  `html_entity_decode()` moved out of the loop unchanged.
- **Catalogue hooks:** `on_update_product()` queues an entity id and an empty
  payload through `on_save_product()`'s gates (connected, not trash, not
  auto-draft, canonical product, publish-only); nothing about the shopper or
  the order is read or stored; the row is built at send time in Action
  Scheduler.
- **WPML restore:** `get_translations()` reads the request's language once,
  switches per translation, and switches back in a `finally` only when it
  switched; `in_language()` restores in a `finally` around one lookup.
  Pinned by `WPMLAdapterTest` (including a throwing lookup).
- **One-time restart:** `resend_products_once()` runs only from
  `Activation::run()` (activation, or `maybe_run_upgrade()` behind
  `UpgradeLock`), after the migrations, only while connected, sets its
  marker only once the import started (or was started by the CON-518 step
  in the same run), and its marker is in uninstall's `smly_rec_%` sweep
  and `EnvScrub`'s flush list. Pinned by `RecEngineCatalogResendOnUpdateTest`.
- **Dependencies:** #483 (`css-what`, blocks) and #485 (`vite`, admin) are
  dev tooling; `composer.lock`'s only runtime package is unchanged; #482's
  WP-CLI 3 is `require-dev`.
- **Suppressions:** the new `phpcs:ignore` (Migrator) and the file-wide
  `phpcs:disable` (OptOutStore) name correct reasons; no new
  `@phpstan-ignore`, `eslint-disable`, `@ts-ignore` or `@ts-expect-error`
  in shipped code.

## Release gate — not part of this audit

No ZIP was built and Plugin Check was not run: PCP runs at the release
gate, against the built ZIP. The integration suite was not run here.

## Conclusion

The delta adds one custom table with prepared SQL and hashed keys only, a
public cache whose key a caller cannot grow without bound, two catalogue
hooks that store nothing about the shopper, and a WPML switch that always
restores. What it does not yet do: survive a case-folding database server
with an upper-case table prefix (L1), treat a failed table read as an error
instead of "not remembered" (L2), keep one guest's session prices out of
the shared feed cache (L3), and keep a variation's sale to one queued row
(CQ L1). Erkki decides whether to close them before 3.32.0.

## Disposition (2026-12-17, Erkki)

| # | Disposition |
|---|---|
| L1 (Low) | **Fixed in `856f913`** (PR #491) — `Migrator::table_present()` compares the name with `strcasecmp()`; `OptOutTableMove::run()` calls `Migrator::forget_schema_check()` and answers false (migration 016 `DEFERRED`, nothing copied or deleted) unless `OptOutStore::ready()` is true. `MigratorTest::test_a_table_listed_in_lower_case_is_found` and `OptOutTableMoveTest::test_nothing_is_moved_while_the_reader_cannot_see_the_table` (both fail without the change). DECISIONS "CON-523" addendum; CLAUDE.md CON-520 / CON-523 note. |
| L2 (Low) | **Fixed in `d21b34c`** (PR #491), Erkki's decision "wait and retry" — `OptOutStore::row()` answers `false` when `$wpdb->last_error` is set; `OptOutMemory::remembers()` / `holds_back()` throw `OptOutReadException` (the CON-480 rule: a failed read sends nothing). The Flusher and the CartFlusher retry the row through `RetryPolicy` (`opt_out_read_failed`: the contact sync, the first-order email, the cart reminder); the contact import stops failed with that reason, as for a failed Smaily read, and Start import or the next daily refresh walks the contact again. The exporter's reads and `erase()` keep reading a failed row as none. `OptOutMemoryTest::test_a_failed_read_of_the_table_throws_instead_of_letting_the_send_through` and integration `SmailyOptOutReadFailureTest` (4 tests; all fail without the change). DECISIONS "CON-523" addendum; CLAUDE.md CON-520 note. |
| L3 (Low) | **Fixed in `c811bac`** (PR #491) — `ShopPriceBasis::as_guest()` (the CON-518 context moved out of `shown()`: no `WC()->customer`, tax location pinned to the store's base) wraps a guest's `Helper::price_parts()` in `Rss::build_items()`, and `Rss::cached_items()` stores the feed only when `WC()->session->has_session()` is false; a signed-in request is unchanged. `RssFeedItemsTest::test_the_stored_feed_carries_the_guest_price_whatever_the_shopper` (a VAT-exempt Finnish shopper, with and without a session; fails without the change). DECISIONS "CON-526" addendum; CLAUDE.md CON-526 note. |
| CQ L1 (Low) | **Fixed in `224dea6`** (PR #491) — `woocommerce_update_product_variation` → `CatalogHookHandler::on_update_variation()`, which queues that variation's own row (the variable product's trash, auto-draft and publish checks; the canonical variation through the detector; no `expand()`); `woocommerce_update_product` of the variable product still queues every variation. `CatalogHookHandlerTest` (a sale run over three variations: three rows, no expand) and `RecEngineCatalogSaleStateTest::test_a_sold_variation_queues_only_its_own_row` (`wc_update_product_stock()`; fails without the change). DECISIONS "CON-527" (the sale-prices bullet edited, an addendum); CLAUDE.md CON-527 note. |
