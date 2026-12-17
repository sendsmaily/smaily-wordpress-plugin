# CLAUDE.md — Agent Working Guide (Smaily Connect plugin)

If you are a fresh agent picking up this repo: read this first, then `STATUS.md`
(where we are now), then `docs/RECENGINE_API_CONTRACT.md` (the contract you
build against), `docs/DECISIONS.md` (why things are the way they are), and
`docs/LESSONS.md` (mistakes already made — don't repeat them). README gives the
30-second project orientation.

This file is the operational knowledge that otherwise lives only in agent memory
and commit messages. It exists so you don't re-discover it the painful way.

---

## Keeping the docs current — part of every change

The handoff docs are only worth reading if they're true. Keeping them current is
not a separate chore; it's part of the work that changed them.

- **STATUS.md** — update in the SAME commit that finishes a sub-PR, syncs the
  contract, or changes a lock condition / roadmap. (Its own header states the
  rule.) Stale status = a defect, treat it like a failing test.
- **CLAUDE.md** (this file) — when you learn a new operational fact the hard way
  (a new `sg`-style gotcha, a build-command change, a new scar), add it here in
  the same commit. The whole point is that the next agent doesn't re-discover it.
- **DECISIONS.md** — when a decision is made, changed, or superseded,
  record it (with why, not just what). A reversed decision gets updated, not
  silently dropped.
- **LESSONS.md** — when a class of mistake is caught (especially mock-vs-live,
  context-audit, or seam bugs), add the lesson so it generalizes.
- **README roadmap / INDEX.md** — if you change what's done or which files
  exist, refresh these too. They went stale once (README said Customers/Orders
  were pending after they shipped); don't let it recur.
- **Merchant docs site (`docs/site/index.html`)** — the bilingual (EN/ET)
  user-facing documentation that mirrors `connect.smaily.com/docs`. When a change
  alters **user-visible behavior** — a wizard step, a Settings control, an error
  or notice string, a consent/companion-plugin requirement, an import's behavior,
  a requirement (WP/WC/PHP floor) — update the site **in the same commit, in BOTH
  languages** (the two `data-lang="en"`/`data-lang="et"` blocks are siblings; edit
  the pair together or they drift). It's a single self-contained page — no build
  step; open it in a browser to verify. See the note below.

**The rule across all of them:** if your change makes a doc wrong, your change
isn't finished until the doc is fixed in the same commit. If you notice a doc is
already stale, fixing it is in-scope now, not a future task.

---

## Operational knowledge (the painful-to-rediscover bits)

### Integration tests need `sg docker`
On the Linux machine, the agent sandbox strips the `docker` supplementary group
from the running process, so a bare `docker info` looks like Docker is
unavailable — it isn't.
Docker is installed and the daemon runs; you (the user `erkki`) are in the
`docker` group. Restore it per-command with `sg`:

```
sg docker -c "composer run test:integration"
```

Integration tests run real WP + WooCommerce + MariaDB via wp-env. Do NOT
conclude "Docker unavailable" from a bare `docker info` failure — use `sg`.

**On the MacBook, Docker runs through Colima** (installed with Homebrew, a
2 CPU / 4 GB VM). After a reboot run `colima start` first — until then
`docker` has no daemon to talk to. `sg docker` is not needed there: plain
`docker` works for the user, so drop the `sg docker -c "…"` wrapper from the
commands in this file (`composer run test:integration` directly). The
integration suite runs green on the Mac (316 tests, 2026-10-05, PRO-3623), but
a fresh worktree's wp-env there needed the CI job's prep first — `composer run package:hash`, then
after `start`: `npx @wordpress/env run cli wp plugin activate smaily-connect`
and `npx @wordpress/env run cli wp config set WP_DEBUG_DISPLAY false --raw`.
Without them 78 unrelated tests failed (missing build hash, hooks never
registered). A checkout whose gitignored builds are missing or stale also
fails the render tests (LandingPageBlockRender, LandingPageShortcodeRender,
StorefrontRecommendationsRender, NewsletterBlockButtonStyle — 6 tests, 2026-11-26): run
`composer run install-block-modules && composer run build` and
`npm run build:admin` (it builds `sc-recs.js`) before reading those as yours.
Port 8888 can be held by another local project (a Magento
phpMyAdmin container): `WP_ENV_PORT=8898 WP_ENV_TESTS_PORT=8899` in the
environment moves wp-env without touching `.wp-env.json`. `wp-env start`
fails with "port is already allocated" when the port is taken — don't stop
someone else's container; pass the same variables to every later `wp-env
run`/`stop`. The suite does not depend on the dev port.
Colima shares only the home directory with its VM: a wp-env started from a
checkout outside `/Users/…` (e.g. a worktree under `/private/tmp`) starts,
but its plugin mount is EMPTY ("plugin could not be found") — put a throwaway
worktree under the home directory (CON-314, 2026-11-19). `bin/build-i18n.sh`
runs in the `wp-env*-cli-1` container whose plugin mount is THIS checkout
(`docker inspect`, the mount at `wp-content/plugins/smaily-connect`), so a
second running wp-env no longer matters; `WP_ENV_CLI_CONTAINER=<name>` picks
one explicitly. When none mounts the checkout it stops and lists the running
cli containers (it used to take the first one it found and fail with "Could
not create destination directory").
**Check which checkout the running wp-env mounts** (updated 2026-11-13):
since 2026-11-13 the Mac's dev wp-env runs from `connect-woo` — containers
`wp-env-connect-woo-5fca6546-*`, dev site on 8888, tests site on 8889, the
plugin mounted from `/Users/erkkimarkus/Downloads/smaily/connect-woo` (the
main checkout, never a worktree) plus the installation-report mu-plugins
guard. The older `connect` checkout is gone (an empty directory is left);
its six `wp-env-connect-d0898c10-*` containers are stopped, not removed — don't
start them. A worktree's changes reach the dev site only once they are on
the main checkout. `docker inspect <cli> --format '{{range
.Mounts}}{{.Source}} {{end}}'` shows the source. **The dev site's stored
engine key is refused (401)** — a walk needs a fresh SANDBOX setup token
first (see the setup-token note below). **Plugin Check 2.2.0 is installed
(active) on the dev site** — the PCP gate below uses it as is.

**Filtered/single-test integration runs:** prefer the wrapper — it passes
extra args through to phpunit AND keeps the PRO-1240 smly_rec_* snapshot/
restore guard, which also guards the dev site's Smaily settings (the suite
boots the DEV site's WordPress in the `…-cli-1` container, so even a
filtered run can clobber the dev site's engine connection, and
`EnvScrub::reset()` deletes its Smaily account and settings):

```
sg docker -c "bash bin/run-integration-tests.sh --filter <TestName>"
```

**The wrapper and the snapshot guard run in the wp-env that mounts THIS
checkout** — the dev `…-cli-1` container whose
`wp-content/plugins/smaily-connect` mount source is the checkout's root
(`smly_find_cli_container()` in `bin/lib-smly-snapshot.sh`, which
`bin/build-i18n.sh` uses too); `WP_ENV_CLI_CONTAINER=<name>` overrides it.
When none mounts the checkout the wrapper exits 2 and lists the running cli
containers, and the guard's `snapshot`/`restore` warn and do nothing. The
wrapper also fails a run whose phpunit exits 0 without running a test
("No tests executed!" from a filter that matches nothing). The scar (8 Dec
2026, two parallel workers, CON-502 among them): both took the FIRST
running wp-env, so a filtered run in one worktree ran — snapshot and
restore included — in another worktree's container, printed no test
output and exited 0.

If you must hand-roll a `docker exec`, use `phpunit.integration.xml.dist` —
the default `phpunit.xml.dist` loads the UNIT bootstrap (no wp-load, no
WooCommerce) and the test then fails with `undefined function
update_option()` / "WooCommerce missing" even though the real suite is green.
A hand-rolled run also bypasses the snapshot guard — wrap it in the shared
guard yourself (`bash bin/lib-smly-snapshot.sh snapshot` before, `… restore`
after — PRO-1256), or recover afterwards with
`bash bin/run-integration-tests.sh --restore-only` (restores the dev
connection and Smaily settings from the durable snapshots without running
the suite).
A filter that selects `ContactBackfillAudienceTest` alone errors in its
tearDown with `undefined function wp_delete_user()` (2026-11-26, CON-431):
`wp-admin/includes/user.php` is loaded only by an earlier test of a wider
run. Filter it together with a class that runs earlier and loads it (e.g.
`AutomationDiscountCodeTest`) before reading the errors as yours.

### A WP global assigned at file scope is EMPTY in the integration suite unless the bootstrap binds it
Symptom: shortcodes are silently absent in the integration suite — ours,
WooCommerce's and core's — while an ordinary `wp eval` in the same container
shows them all (2026-09-10, PRO-2440). The rule: `global $shortcode_tags;` at
the top of `tests/Integration/bootstrap.php`, BEFORE requiring wp-load — and
the same for any other WP global created by a bare file-scope assignment. Why
that one line is the fix is explained in the comment beside it in the
bootstrap.

### Live-walk needs a fresh setup-token — from the SANDBOX tenant, never MiuMjau
**MiuMjau IS the pilot's PRODUCTION tenant** (engine-side correction,
2026-06-12 sync: the engine has exactly two tenants — MiuMjau and the
"Smaily Connect test" sandbox; there is no separate dev tenant). The
2026-06-12 walks ran against production and the engine team had to purge the
residue. **All future walks use the "Smaily Connect test" sandbox tenant** —
ask Erkki for a setup token from THAT tenant's Integrations page.

Also learned the hard way: under the engine's pre-0036 single-key model, a
token exchange ROTATED the tenant's only API key — the 2026-06-12 wp-env
exchange silently revoked the live pilot store's key mid-day. The engine now
issues per-connection keys (migration 0036), so this can't recur — but it's
the template for why dev work never touches a production tenant.

Mechanics (unchanged): the setup-token is **one-time** (consumed on
exchange) and connections get scrubbed by integration test runs. Since
PRO-1240 the `test:integration` wrapper snapshots/restores the dev site's
`smly_rec_*` options AUTOMATICALLY around a suite run, and since PRO-1256
the same guard is shared with walk scripts (see the wp-env snapshot note
below) — only a hand-rolled `docker exec` phpunit run bypasses it, and
`bash bin/run-integration-tests.sh --restore-only` recovers from the
durable snapshot even then. When a live-walk reports `is_connected = 0`:
- Ask the user to mint a fresh SANDBOX token (or a full setup URL
  `https://<engine>/setup/<token>`) into a `/tmp/smaily_re_setup_*` file
  (plain token/URL, secret-safe file method).
- Exchange it via the plugin's real SetupExchange + store() path (F3-12).
- Never echo the token; delete temp files after.

**Secret-safe exchange mechanic (used CC.3, 2026-06-14).** The exchange runs
inside the wp-env cli container (`wp eval-file`), which can't read the host
`/tmp`. Bridge the token WITHOUT putting it on any command line: write a
container-visible PHP that reads the URL from STDIN (`trim(fgets(STDIN))`),
calls `SetupExchange::parse_setup_url()` → `exchange()` → `$settings->store()`,
and prints only NON-secret fields (kind, tenant_name, connected). Pipe the file
in: `cat /tmp/smaily_re_setup_url | sg docker -c "docker exec -i <cli> wp
eval-file <script> --allow-root"`. `docker exec -i` forwards stdin; the token
never appears in args/output. **Always print the resulting `tenant_name` and
abort any send if it's `MiuMjau`** — the dev wp-env can be left pointing at
production. `bin/walk-cc3-multilingual.cjs` bakes this safety gate in
(`sandbox_tenant_not_production`); after CC.3 the dev env is connected to the
"Smaily Connect test" SANDBOX — keep it there.

**Don't hand-roll that script any more — it's committed as
`bin/exchange-setup-token.php`** (2026-08-05). It reads the token or full setup
URL from STDIN, runs the real `parse_setup_url()` → `exchange()` → `store()`
path, prints only `kind`/`tenant_name`/`engine_host`/`engine_version`/
`connected`, and exits 2 with `PRODUCTION_TENANT_ABORT` if the tenant comes back
`MiuMjau`. A bare token (no host) reuses the stored engine base URL. Usage:
`cat /tmp/smaily_re_setup_token | sg docker -c "docker exec -i <cli> wp eval-file
wp-content/plugins/smaily-connect/bin/exchange-setup-token.php --allow-root"`,
then `bash bin/lib-smly-snapshot.sh snapshot` so the new connection becomes the
durable one a suite run restores, then delete the temp token file (it is
one-time and now consumed).

### woocommerce-stubs are PHPStan-only
`woocommerce-stubs` is in the PHPStan config, NOT the runtime autoload. In unit
tests, WC objects are built with PHPUnit `createMock` + shared shims (e.g. the
`WC_Order` shim in HookHandlerTest, `WC_Order_Item_Product`). Reuse this pattern
for any new WC-dependent unit test.
**Declare every property a test double sets** (PRO-3410): a dynamic property is a
PHP 8.2+ deprecation, and PHPUnit marks the test risky (= `ci:strict` exit 1) only
where the PHP build displays deprecations — green on the Linux box, red on the
Homebrew PHP Mac. The unit `WP_User` shim declares only `ID`/`user_email`/
`first_name`/`last_name`; a double that also sets e.g. `roles` declares it itself.
**Never declare a global `WC_Customer` shim in the unit suite** (PRO-3995): the
unit run is one process, and `CustomerPayloadBuilderTest` relies on the class
being ABSENT (`class_exists` → no country/phone) — a minimal shim from another
test file broke 8 of its tests. Code that needs a real `WC_Customer` is pinned
by an integration test instead.
**The same goes for a function** (CON-507): a Brain Monkey `Functions\when()` /
`expect()` of `wc_get_orders` defines it for the rest of the unit process, and
`ContactLanguageResolver`'s `function_exists( 'wc_get_orders' )` then turns —
one `expect( 'wc_get_orders' )->never()` in `ReportBuilderTest` broke 9 tests
of `BackfillJobTest` and `CartPayloadBuilderTest`. Don't stub a function that
production code checks with `function_exists()` unless every later test
expects it defined.

### Use SkuResolver for the engine product key — ALWAYS `woo-<id>`, NEVER the merchant SKU (PRO-1224)
The engine keys catalog, order items, AND browse events on `sku`, but the
engine's `sku` is a **join/identity key, not a human SKU** (contract §3, identity
rule sharpened 2026-07-09). Every place that puts a product key on the wire goes
through `Support\SkuResolver`, which ALWAYS emits `woo-<canonical_id>` — the
platform id (variation id for a variable product, product id for a simple one),
namespaced `woo-`, **never the merchant WC SKU field, not even as a fallback**.
Deleted-product order lines key from the ids stored on the line item, else the
order-item id (`woo-oi-<item_id>`); a line is never dropped (F3-43).
- **Why the reversal (PRO-1224 supersedes F3-36's "real SKU else `wc-{id}`"):**
  the merchant SKU is optional, blank, reused, or garbage on real stores (a price
  `"63.00"`, a seq `"12"` shared by dozens of products, an EAN) — keying on it
  collapses distinct products onto one `(tenant, sku)` row and silently destroys
  history (Urban Green 605→330, PRO-1223). The engine is adding fail-loud
  namespace validation that rejects off-scheme keys. Prefix is `woo-`, NOT `wc-`.
- **`tags.product_id` (added PRO-1224):** every catalog row carries the RAW
  (un-prefixed) canonical PARENT product id via `SkuResolver::product_group_id()`
  — the grouping key (cross-variant cadence, PRO-1227) and the product-level
  removal key (`catalog/remove` §3b, PRO-1230). RAW, not `woo-`-prefixed —
  deliberate Shopify parity (`tags.product_id = product.id`) + the §3b example
  (`product_ids: ["7620134"]`). Do not namespace it.
- **Merchant SKU is dropped entirely** (engine answer PRO-1225, 2026-07-10): the
  engine consumes it nowhere (ranking/serving key on `sku`; no console/report/
  export shows it). NEVER put it in `catalog.external_id` (that field is the raw
  platform variant id + drives collision detection). If a future operator-debug
  need appears, it goes in `tags.merchant_sku`, never `external_id`/`sku`.
- **Migration:** a store already synced under the old scheme keeps its stale rows
  (UPSERT-only, no delete-by-absence) — the `woo-<id>` keys make fresh rows.
  Orphan removal is a one-time manual purge coordinated per store with the engine.
- A raw `get_sku()` + empty-check reintroduces the pilot's day-1 breakage (silently
  empty catalog, D6-failed orders, rejected browse events) AND the collision bug.
  If you add a new SKU surface, use the resolver; if a record still can't be keyed,
  make it observable (terminal skip), never a silent pre-enqueue drop (LESSONS §2.11).

### Every key is `<prefix>woo-<id>` — the prefix comes from the connection (CON-323)
Contract v1.33.0: the engine gives each connection a code prefix (`c2-`, or
`""`), so several shops in one engine store can number products and orders
from 1. The key rule above now reads **`<prefix>woo-<id>`**: `c2-woo-101`,
`c2-woo-oi-88`, `tags.product_id` `c2-101`, `external_order_id` `c2-1234`.
- **One accessor:** `RecEngineSettings::connection_prefix()` (read through
  `SkuResolver::prefix()`; `""` when not connected). It goes on only in the
  existing builders — `SkuResolver` and `OrderPayloadBuilder`'s order id —
  never at a call site. Customers carry no prefix.
- **Stored keys are re-keyed at SEND time, never twice:** a `catalog.delete`
  tombstone, a `catalog.remove` id and a browse `sku` from a cached page go
  through `SkuResolver::reprefix()` (flushers, `/relay`). A new path that
  sends a key it stored or received must do the same.
- **Where it lives:** `smly_rec_connection_prefix` — set by the setup exchange
  (which declares `capabilities: ["connection_prefix"]` and sends
  `connection.previous_prefix` when the option exists), moved by every ping,
  KEPT by Disconnect (the next exchange reports it, so a reconnect keeps its
  prefix), deleted by uninstall. A prefix of the wrong shape refuses the
  exchange.
- **Storefront slots render by `external_id` only** (§15: the sku is opaque);
  on a prefixed connection a slot under another prefix is another shop's
  product and is dropped.
- **`""` = byte-identical to before** — every live connection answers `""`
  until the engine switches assignment on. The mock plays the scope:
  `RecEngineMockServer::set_connection_prefix()` /
  `set_setup_connection_prefix()`; a key outside it comes back
  `connection_prefix_mismatch` like the engine's (§3/§5/§6 per row, §3b in
  `errors[]`, §3c a whole-list 400).

### Order status: custom statuses go THROUGH; deleted-product lines are NEVER dropped (F3-42/F3-43)
Two pilot data-loss fixes (engine brief 2026-06-19, order #58922) that flip
earlier decisions — don't re-revert them:
- **Status mapping is a DENYLIST, not an allowlist.** `OrderPayloadBuilder::
  map_status()` sends `''` (skip) ONLY for `pending`/`on-hold`/`failed`/
  `checkout-draft`/`draft`/`auto-draft`/`trash`; **every other status — incl.
  any custom shipping status (`label-printed`, `shipped`, …) — defaults to a
  sale (`processing`)**. The old 5-key allowlist silently dropped custom
  statuses (the orders never reached the engine). `on-hold` is now NON-sale
  (reverses F3-22, per the engine team — payment not captured). The order
  backfill mirrors this: `status NOT IN (non_sale_wc_statuses())` (CC-9 single
  source). Engine `status` is a strict enum (`completed|processing|cancelled|
  refunded`) — a custom status must MAP to one, never pass through raw.
- **A deleted-product order line is never dropped.** `SkuResolver::
  resolve_order_item()` never returns `''` — when current WC has zeroed the
  stored ids it keys on the order-item id (`wc-oi-{item_id}`), so the line (and
  the whole order) is never silently lost (#58922 was marked "sent" with no
  POST because an empty `items[]` terminal-skipped + `mark_sent`). The empty-
  items terminal skip now only fires for a genuinely product-less order
  (shipping/fee only). Reverses F3-36's drop-the-line for the deleted case.

### Order money is GROSS (tax-inclusive) — never a bare `get_total()` on a line (PRO-1241)
Contract v1.4.0 §5: every money field on the orders wire is **gross — what the
customer paid**. In WooCommerce, `WC_Order_Item::get_total()` is **NET (ex-tax)**
— serializing it raw under the gross `total_amount` understated per-SKU revenue
~24% on the pilot (median `unit_price/catalog.price` ≈ 1/1.24, Estonian VAT).
`OrderPayloadBuilder` is the single chokepoint (live hook, flusher retries and
the order backfill all build through it at send time): `line_total =
get_total() + get_total_tax()`, `unit_price = gross line ÷ qty` (post-discount,
NOT `subtotal/qty`), line discount = the gross subtotal-vs-total delta, order
`discount_amount = get_total_discount( false )` (the parameterless default is
ex-tax — an easy re-regression). Sender invariant: `Σ items[].line_total +
shipping ≈ total_amount` (engine monitors, doesn't reject — so the mock doesn't
reject either; the pinning lives in unit + integration payload asserts). If you
add a new order money field, put it on the gross basis and extend the invariant
tests.
**And in the store's default currency (CON-422, contract v1.36.1 §5):** an order
in another currency is converted with the rate its multi-currency plugin
stored on it (WooPayments, CURCY, Aelia — `store_currency_rate()`), else sent
as charged with a debug line. A new money field goes through
`in_store_currency()`. The store currency is the stored `woocommerce_currency`
option — never `get_woocommerce_currency()`, which currency switchers filter
to the shopper's currency. A unit test that calls `build()` stubs `get_option`
(`OrderPayloadBuilderTest::setUp()`).

### A catalogue price is read with WooCommerce Memberships' discounts off (CON-513)
Memberships filters the price getters at priority 999 in a member's own
request, so a catalogue row built there would send the member's price.
`CatalogPayloadBuilder::public_prices()` reads `price` and `compare_price`
between Memberships' `wc_memberships_discounts_disable_price_adjustments` and
`…_enable_price_adjustments` actions (enable in `finally`), only while
`applying_member_discounts()` is true. A new catalogue price field is read
inside `public_prices()`, never beside it. The plugin is paid and not in
wp-env: a unit test answers `applying_member_discounts()` with a builder
subclass — never stub `wc_memberships()` with Brain Monkey (it stays defined
for the rest of the unit process, CON-507).

### A catalogue price is sent as the shop shows it to a guest — with or without VAT (CON-518)
`public_prices()` returns the prices as entered; `build()` sends `price`,
`compare_price` and every `group_prices` entry through
`RecEngine\ShopPriceBasis::shown()`: unchanged when taxes are off, the
product is not taxable or the entered basis (`woocommerce_prices_include_tax`)
is the shown one (`woocommerce_tax_display_shop`), else WooCommerce's
`wc_get_price_including_tax()` / `wc_get_price_excluding_tax()` on the
STORE'S BASE location — it nulls `WC()->customer` and pins
`woocommerce_get_tax_location` for the call (an AS async run carries a
shopper's cookies; never let that shopper's address or VAT exemption decide).
Memberships discounts the ENTERED price; `product_prices()` shows each group
price after it. A new catalogue price field goes through `shown()`. The
update to this code restarts the products import once on a connected store
whose bases differ (`Activation::resend_prices_on_shop_basis()`, marker
`smly_rec_price_basis_checked`, in EnvScrub's flush list) — the nightly
manifest sends no prices. A later change of `woocommerce_calc_taxes`,
`woocommerce_prices_include_tax` or `woocommerce_tax_display_shop` restarts it
too (`TaxSettingsHookHandler`, pre-3.31.0 audit CQ L2): only when the change
moves `ShopPriceBasis::conversion()`, only while connected, only for a user
who can `manage_woocommerce` or WP-CLI, once per request. **Integration-test
trap:** a test that changes those options while connected with such a user
signed in starts the products import — unschedule its tick and call
`TaxSettingsHookHandler::reset_restarted()` in tearDown. `shown()` needs WooCommerce, so the unit suite
never converts (no `wc_tax_enabled()` there — don't stub it, `EnvDetector`
checks it with `function_exists()`, CON-507); a unit test injects a
`ShopPriceBasis` subclass, the real conversion is pinned by
`RecEngineCatalogPriceBasisTest`. **Integration-test trap:** the mock
returns a whole price from its JSON as an int — compare prices with
`assertEquals`.

### Member prices are price groups read from WooCommerce Memberships — one class, background only (CON-382)
Contract v1.36.0: a catalogue row carries `group_prices`, a customer row
`price_group`. `Smaily\RecEngine\MemberPriceGroups` is the only reader of
Memberships for them: a group is the SET of a customer's active discount
plans, keyed `<prefix>wcm-<plan id>.<plan id>` (ascending ids, never a plan
name); its price is `get_discounted_price()` for ONE real member of exactly
that set (the lowest confirmed user id), after Memberships' exclusion and
has-discount checks. Rules a change must keep:
- **Build rows only in Action Scheduler** (the flushers, the imports) —
  never call it in a shopper's request: Memberships reads the current cart
  for a plan the member does not hold (a request with cart items gets no
  group prices — keep that guard). The representative's user id is
  never sent or logged; logs carry counts and `DebugLog::where()` only.
- **Any read failure, a YITH Dynamic Pricing rule on the product (id,
  parent, category with ancestors, tag), or YITH rules that cannot be read
  → no group prices.** Never fall back to computing a percent.
- **Absent, not empty:** no group → no `group_prices` key (a send without
  it clears the engine's), no set → no `price_group` key, except `null`
  while the user meta `_smly_rec_price_group` is set. That meta is written
  only when the engine STORED the row (`CustomerFlusher::on_stored()`, the
  login merge) — a new path that sends §4 rows must call
  `CustomerPayloadBuilder::remember_sent_price_group()` the same way.
- **Resends:** `MembershipsHookHandler` (a membership change queues the
  customer; a discount rule / discount plan / exclude-on-sale change
  restarts the products import through `Bootstrap::restart_rec_import()`,
  and the customers import when the discount plans change).
- **Tests:** play Memberships with `Tests\Unit\Support\PlayedMemberships`
  or a `MemberPriceGroups` subclass — never define `wc_memberships()` or
  `ywdpd_get_price_rules()` globally (CON-507). The integration test stores
  real `wc_user_membership` posts so the member query runs for real; a test
  that writes `wc_memberships_rules` while connected restarts the imports —
  unschedule their ticks in tearDown and call
  `MembershipsHookHandler::reset_restarted()`.

### The order confirmation goes out on the paid status change, never at checkout (CON-500)
`TransactionalEmailHookHandler::on_order_status_changed()` sends it on the
order's first arrival in Processing, Completed or On hold, only for an
order whose `created_via` is `checkout` or `store-api`; the checkout hooks
only start the payment reminder's wait. **Integration-test trap:** firing
`woocommerce_checkout_order_processed` no longer sends a confirmation, and
`wc_create_order()` leaves `created_via` empty, so a status change of such
an order sends none either — a test that needs one sets `created_via` and
pays the order (`payment_complete()`), as `TransactionalEmailsPipelineTest`
does.

### Event Log "Details" shows the real request + engine response (F3-44)
Order/catalog/Smaily queue rows enqueue an EMPTY `payload` (the flusher builds the
wire object fresh at send), so Details used to show `Payload: []`. The flushers now
store the send-time exchange per row via `IngestQueue` / `EventQueue::store_exchange`:
`sent_payload` (the exact JSON POSTed; NULL on a terminal skip) + `last_response`
(`{http, outcome, error?}`). Migration 007 added both columns to BOTH queues. Rules
that must hold: **never store the Authorization header** — the Smaily `Client` captures
the exchange in `request()` from method/endpoint/body + reply, NOT the auth `$args`;
the Smaily `Flusher` reads `Client::last_exchange()` in a `try/finally` so a throwing
call is still captured; fields trim to ~10 KB and are janitor-pruned. A terminal-skip
stores `last_response={outcome:"skipped"}` — that's how you tell a row marked "sent"
that never actually POSTed (the #58922 confusion). Stored for ALL rows, success too.
The Event Log list reads that outcome on a `sent` row of EITHER queue as **skipped**
(`EventsEndpoint::is_skipped()`, PRO-4098) — a new terminal skip must keep the `skipped`
outcome, or it reads "sent" again. The Sent filter leaves out every `sent` row whose
outcome is `skipped` or a withdrawn reminder's `cancelled` (CON-2): one list,
`EventsEndpoint::NOTHING_SENT_OUTCOMES`, read by `sent_nothing()` and its SQL twin in
`branch()` — a new "nothing went out" outcome goes into that list. Details shows the
same status word as the row's pill (`statusLabel()` in `EventLog.tsx`).
**A retried contact sync never undoes a newer one (CON-395):** a `contact.sync`
that subscribes (`is_unsubscribed` 0) is closed as skipped (reason
`stale_subscription`) once a later row of the same contact (`contact_key`) that
carries a status was delivered — `Smaily\StaleSubscription`, the one rule the
Flusher (every attempt) and the Event Log's Retry (409) ask. A new writer of a
subscription status must put it in the payload's `is_unsubscribed`, or the rule
cannot see it.
**A contact refresh or import leaves ONE summary row (CON-521):**
`contact.refresh.summary` / `contact.import.summary`, written straight as
`sent` with a `summary` outcome (`EventQueue::record_summary()`) — never
`pending` or `failed`, which a flusher or Retry would pick up. Its counts
come from the run's option `smly_plus_contact_import_run`, which the summary
deletes (one per run); a new way a contact run ends calls
`BackfillJob::record_summary()`. The log heading's retention is read from
`QueueJanitor` (`GET /events` → `retention`), never written into the UI.

### Trashing a product fires NO catalog hook — it's kept as `in_stock=false`
`before_delete_post` is **permanent-delete-only**; trashing routes through
`wp_update_post`, so a trashed product fires neither the delete nor (usefully)
the save hook. Left alone, a trashed-but-once-bought product silently keeps a
stale engine catalog row or has none — its order lines orphan the
`order_items.sku ↔ catalog.sku` join (the 2026-06-17 pilot ~4% miss, F3-40).
The fix keeps it in the graph as `in_stock=false` (engine has no delete-by-key;
a `catalog.delete` row IS an `in_stock=false` upsert): `Bootstrap` binds
`wp_trash_post → on_delete_product` and `untrashed_post → on_save_product`, and
`CatalogBackfillJob` enumerates `publish` **and** `trash`. **Trap (cost a green→
red integration cycle):** `wp_trash_post()` then calls `wp_update_post(trash)`,
which fires `save_post_product` → `on_save_product` AFTER the removal — re-upserting
`in_stock=true` and undoing it. `on_save_product` early-returns when the saved
post's status is `trash`; don't remove that guard. A *permanently* deleted PARENT
product (incl. a purge-from-trash) now fires the §3b product-level tombstone
(PRO-1230): `before_delete_post → on_hard_delete_product` enqueues ONE
`catalog.remove` row whose payload is the RAW un-prefixed canonical parent id
(`SkuResolver::product_group_id()` = `tags.product_id` — §3b matches that exact
string, never the `woo-` sku), drained by `CatalogRemoveFlusher` on its own AS
hook (NOT D6: response has no per-item errors[]; `not_found` is a success). A
single VARIATION's hard-delete keeps the per-SKU soft path — §3b would tombstone
its surviving siblings — and trash still never fires §3b. After any change here
the pilot needs a catalog re-backfill.
**Draft, private and pending go the same way as trash (PRO-3884):** any parent
status but `publish` is sent as the `catalog.delete` (`in_stock=false`) removal on
save and on a stock change — a never-published draft too — and publishing again
upserts. Only a published product is recommendable, matching the import and the
nightly manifest; don't let a new enqueue path upsert without that check
(`CatalogHookHandler::enqueue_sync()`).
**Every WooCommerce product save queues the row, not only `save_post_product`
(CON-527):** a scheduled sale starting or ending saves only the price, which
fires no `save_post_product`; `woocommerce_update_product` →
`on_update_product()`, which hands the product to `on_save_product()` — the
same trash, auto-draft, canonical and publish-only rules, never a second
enqueue rule. `woocommerce_update_product_variation` →
`on_update_variation()` queues that variation's own row only (3.32.0 audit
CQ L1): the same checks against its variable product, its canonical
variation through the detector, no `expand()`. An admin save fires both
hooks; the static `$seen` dedupe keeps one row per unit. WooCommerce also
saves a product when an order reduces its managed stock, so a sale queues
the sold products' rows — one row per sold variation.
`RecEngineCatalogSaleStateTest` drives `wc_scheduled_sales()` and the trash
path through the registered hooks. A price that only a display filter changes
(no save) is still never sent.

### Each WPML translation's catalogue link and name are read in its own language (CON-527)
WPML and WooCommerce Multilingual build a product's address — the translated
product base (`tuote`/`toode`) and slug — in the CURRENT language, which in an
Action Scheduler run or an admin request is not the translation's: every
language then got the original-language address with only the prefix changed.
`WPMLAdapter` reads each language's permalink and title with WPML switched to
that language (`wpml_switch_language`, the previous language restored in a
`finally`: `in_language()` around one read, once around `get_translations()`'s
loop). A new per-language read in that adapter runs while switched. WPML is paid and not in
wp-env: `WPMLAdapterTest` plays it through Brain Monkey filters and actions.
Polylang needs no switch (it links by the post's language);
`PolylangProductTranslationsTest` proves it on real Polylang. **Integration-test
trap:** with no languages Polylang starts no context in the suite's process
(`PLL()` and the `pll_*` API are undefined there), so that test runs in a
separate process, starts the admin context itself, builds the link filters
Polylang builds only when languages exist at start, and deletes its languages,
products and post-type option in tearDown — the database is the dev site's.
**The update restarted the products import once on every connected store**
(`Activation::resend_catalog_once()`, marker
`smly_rec_catalog_links_sales_resent`, in EnvScrub's flush list): a test that
runs `Activation::run()` while connected starts the import — unschedule its
tick (`LegacyOrderDateIndexTest`, `InstallationReportTest`).

### A `catalog.delete` tombstone is ALWAYS force-filled and sent — never silently skipped (PRO-1498)
F3-39/F3-40 originally SKIPPED a captured removal object whose `category_path`
or `product_url` came back blank (the auto-draft-GC burst, 2026-06-14) — correct
for a never-published artifact (nothing to remove), but the same skip also fired
for a genuinely *synced* product whose removal object happened to come back
blank (MiuMjau: 51 live rows failing engine validation with empty `product_url`,
+1 with empty `category_path`), which left it stuck `in_stock=true` in the engine
forever (the engine has no delete-by-key, so a skipped/rejected removal can't
self-heal). **CatalogPayloadBuilder::ensure_valid_removal()** now force-fills a
still-blank `category_path`/`product_url` with a generic placeholder
(`'uncategorized'` / `home_url('/?smaily_connect_removed_product={id}')`) instead
of leaving it blank, and **CatalogPayloadBuilder::build_unresolvable()** builds a
whole minimal tombstone from the bare id when `wc_get_product()` fails
completely (e.g. a since-deactivated gift-card plugin's `product_type`) —
`CatalogHookHandler::enqueue_delete_unresolvable()` /
`CatalogBackfillJob::enqueue_unavailable_unresolvable()` call it when the
soft-delete path's `get_product()` returns null but the post IS (or was) a
product/variation. **Delete-only, deliberately**: the live `catalog.upsert` path
(`CatalogPayloadBuilder::primary_category_path()`) keeps failing loud on a
genuinely broken store — an empty required field there is still a real
merchant-data-gap signal worth surfacing (F3-39's original intent, unchanged).
`CatalogHookHandler::is_removable()` is retired (superseded by always-send). Out
of scope: §3b `catalog.remove` (PRO-1230) is untouched — a different mechanism
for a hard-deleted PARENT, not conflated with this per-SKU soft tombstone fix.
The mock (`tests/Integration/Fixtures/mock-rec-engine/router.php`) now rejects
an empty `product_url` the same way it already rejected `category_path`
(mirrors the live engine — PRO-1492 folded in here). MiuMjau's existing stuck
rows need a post-release re-drive/re-sync once this ships; the code fix alone
doesn't retroactively repair rows already captured with the old blank shape.

**PRO-1506 — the force-fill above ran ENQUEUE-time only; it now ALSO runs at
FLUSH time, so a pre-3.8.1 stuck row heals on Retry.** Confirmed live on
MiuMjau (2026-07-21): re-driving the 52 stuck rows via Event Log Retry failed
AGAIN with the identical errors — `IngestFlusher::row_to_object()` sends a
`catalog.delete` row's STORED captured object verbatim (only stamps
`event_id`/`in_stock=false`), so a row captured BEFORE the PRO-1498 fix just
resent the same stored blank forever; the enqueue-time fix cannot retroactively
heal a row already in the queue. The flusher's `catalog.delete` branch now ALSO
calls `ensure_valid_removal()` on the stored object before send (idempotent —
a no-op on an already-valid post-3.8.1 capture), and falls back to
`build_unresolvable( entity_id, event_uuid )` when the row has no captured
object at all (corrupt/missing payload) instead of a terminal skip with
nothing sent. This is why `RecEngineCatalogTest::
test_mock_rejects_empty_product_url_on_a_delete_row_like_the_live_engine` now
posts a raw blank payload directly through `Client::ingest_catalog()` instead
of enqueueing-and-flushing — that path can no longer reach the mock with a
blank value once the flusher repairs it first. MiuMjau's 52 rows still need
one more live Retry after this ships; the fix makes the NEXT retry succeed, it
doesn't resend anything by itself.

### A substituted `category_path` is flagged with `tags.category_defaulted` — never on an empty/unresolved one (PRO-1499)
Contract v1.6.0 (engine commit `06266a8`) adds optional catalog tag
`tags.category_defaulted` (`"true"`, omit-on-false): tells the engine a row's
`category_path` is a **placeholder the sender substituted**, not real
taxonomy, so it skips category-**slug**-keyed derivation for that row
(species-from-category, `category_canonical`, replenishable-from-category —
**name**-keyed derivations and any explicit tenant tag still win regardless).
Three call sites in `CatalogPayloadBuilder`, one rule: flag it ONLY when a
real (non-empty) placeholder value actually reached the wire.
- `build()` — `primary_category_path()` now takes an optional by-ref
  `$defaulted` out-param, `true` only on the PRO-1491 empty-terms →
  store-default-fallback branch; `tags()` stamps the flag only when
  `$defaulted` AND the resulting `category_path` is non-empty. An
  unresolvable store default (`category_path` stays `""`) stays UNflagged —
  that row fails the engine's REQUIRED-field check regardless, so there's no
  placeholder value to mark.
- `ensure_valid_removal()` (PRO-1498) — stamps the flag exactly when it
  force-fills a still-blank `category_path` with `PLACEHOLDER_CATEGORY`; a
  `category_path` `build()` already resolved is left untouched (and already
  carries the flag from `build()` if that was itself a store-default
  substitution).
- `build_unresolvable()` (PRO-1498) — ALWAYS carries the flag: there is no
  real product behind it, so `category_path` is definitionally a placeholder.
No mock change was needed — `router.php` already captures the whole `tags`
object per-SKU with no keys allowlist (the PRO-1224 `tags.product_id`
precedent). Live-walked against the sandbox engine
(`bin/walk-pro1499-category-defaulted.cjs`): `{"http":200,"outcome":
"accepted"}` with the flag on the sent payload.

### The nightly catalog manifest reuses the import's enumeration — never a second product query (PRO-3859)
`Smaily\RecEngine\CatalogManifest` runs on the recurring AS hook
`smly_rec_catalog_manifest` (group `smaily-rec-catalog-manifest`, listed in
`Deactivation::AS_GROUPS`; registered in `register_action_scheduler_jobs`,
first run at the next 03:00 site time, then every 24 h — so after a
daylight-saving change it runs an hour off 03:00; don't "fix" it with
`as_schedule_cron_action()`, which evaluates the cron expression in UTC, not
the site timezone, verified in AS 3.9.3) and POSTs the store's
complete `{sku, in_stock}` list to contract §3c in ONE request. The engine
tombstones every sku missing from it, so the list must be exactly what the
catalog sync sends: it comes from `CatalogBackfillJob::manifest_items()` —
the import's own walk (publish + trash; drafts/private/pending left out), its
multilingual collapse and `expand()` — and each item from
`CatalogPayloadBuilder::manifest_item()` (SkuResolver + the builder's
detector, trashed ⇒ `in_stock=false`). A new filter or key rule on the import
therefore changes the manifest too; never build the list from a separate
query. The walk releases each batch's loaded posts before the next batch
(PRO-3899: `wp_cache_flush_runtime()` when `wp_cache_supports(
'flush_runtime' )`, else `wp_cache_delete_multiple()` of the batch's posts +
meta — never `wp_cache_flush()` or `clean_post_cache()`). Skip rules (nothing sent, no row, debug log only): not `sending_allowed()`,
the products import `running` (incl. the import-on-connect wait — but
`AbstractBackfillJob::is_running()` is false for a STALLED import: running,
no batch of it queued or running in Action Scheduler, started over
`STALL_GRACE_SECONDS` = 10 min ago, PRO-3886 — so an import that
deactivation or a crashed batch left `running` no longer skips every night;
the status route reports it `failed` and nothing restarts it) or a products
state row that cannot be read (`read_state()` false — CON-286; never "not
running"), any
pending catalog.* row in the ingest queue (`IngestQueue::has_pending`, parked
retries included). Past those, the night's ONE `catalog.manifest` row is
written BEFORE the walk (PRO-3987 — a run the host kills mid-walk leaves it
`pending`, and the next night reuses it) and the run raises its PHP time
limit to `TIME_LIMIT_SECONDS` (only when the current limit is lower and not
0). **A product that cannot be loaded is never left out (CON-312):** one
that throws while it is loaded or listed, a published one that loads as
nothing (the CC.4 gap) and a variation that loads as nothing are listed
`in_stock=false` from their database ids (`SkuResolver::resolve_id()`; a
variable product — its `product_type` term — as its publish/private
`product_variation` children, the one extra read), with a debug line naming
the id + error class + file:line; the rest is sent — unless more than
`CatalogManifest::MAX_UNLOADABLE_PERCENT` (20, the engine's own §3c guard
figure) of the products the list covers could not be loaded: products are
parent posts (a collapsed translation not counted, a variation that loads as
nothing not counted as one), not skus, counted by `manifest_items()`'s
`$counts`; over it the row is FAILED (`too_many_unloadable` + the counts)
and nothing is sent. Left out, the engine
would tombstone it (`recommendable=false` comes back only with a §3 upsert).
A throw while `$wpdb->last_error` is set (CON-304's rule), a failed read in
that fallback, or a throwing multilingual detector still fails the night.
Over 50,000 items, any other Throwable while building, or a non-API Throwable
while sending: that row is marked FAILED with a plain reason (error class +
file:line, never the message). PHP stopping the run (time/memory limit,
another fatal, exit) is caught by a `shutdown` hook that exists only while
the run works on its row (PRO-3989) and fails the row the same way; a
process the host kills outright still leaves it `pending`. Measured walk
time: 50,000 simple products ≈ 36 s on a CI runner
(`bin/measure-manifest-walk.php <N>`, run with `wp eval-file`; it seeds by
SQL, sends nothing and deletes what it seeded). Otherwise it carries the F3-44 exchange. No flusher drains
that event type — a row the merchant retries waits as pending and the next
night sends under it. **The dev wp-env is connected to a real tenant:** with
this code checked out its AS runner sends a real manifest after 03:00 site
time, which tombstones that tenant's products missing from the dev store —
Erkki approved that and the walk (2026-10-06); tests only ever talk to the
mock. The walk is `bin/walk-pro3859-manifest.php` (run with `wp eval-file`
in the dev cli container, then `bash bin/lib-smly-snapshot.sh snapshot`): it
aborts unless the tenant is "Beauty Synthetic (live-walk)" on
intelligence.smaily.com and prints only the gates and the engine's counts.

### Connecting starts three imports in a row — and an update starts them once (CON-247)
`RecEngine\Backfill\ImportsOnConnect` owns the sequence `products →
customers → orders` (option `smly_rec_import_sequence`, the running part
first). It moves on from two places only: `Bootstrap::on_backfill_tick` when a
batch ends a Campaign Intelligence import, and the single AS action
`smly_rec_import_sequence_check` (group `smaily-connect`), which re-arms itself
every 15 min while a sequence waits and is re-armed by the hourly
`register_action_scheduler_jobs` pass. A cancel ends the sequence
(`BackfillEndpoint` calls `ImportsOnConnect::forget()`), a failure or stall
does not. Rules: a new way to start an import that should NOT chain must not
call `advance()`; a new way that cancels one must call `forget()`.
**Integration-test trap:** a test that connects through the setup-exchange
route now stores a sequence, so a later `do_action( TICK_HOOK, 'products' )`
that completes the import STARTS the customers import (and its tick) in that
test — scrub with `EnvScrub::reset()` (the options are in its flush list) or
`ImportsOnConnect::forget()`. **Dev wp-env:** the first check after this code
is mounted runs the one-time after-update start — on a connected dev site whose
customers/orders imports never completed it sends that history to the
connected tenant (check the tenant is the sandbox, never `MiuMjau`).
**The one-time re-run (CON-282, Erkki 2026-11-04):** the same check then runs
`ImportsOnConnect::rerun_once()` — on a store 3.21.0 ran on (after-update start
already spent), connected and allowed to send, with no sequence stored, nothing
running and no part cancelled, and no `completed` orders run with a
`sent_count`, it starts the whole sequence once more (marker
`smly_rec_import_sequence_rerun_checked`, in EnvScrub's flush list). **Dev
wp-env:** the first check after this code is mounted can send the full history
to the connected tenant — check it is the sandbox, never `MiuMjau`.
A state row that does not read (`read_state()` === false) or a `start()` that
returns 0 is never "ended": nothing moves or is forgotten, the next check tries
again — a connect whose catalog start returned 0 sets
`smly_rec_import_sequence_start_due`, and `advance()` starts that part instead
of moving on (CON-292). **One chain, one pending check (CON-285):** "Import
now" replaces the import's pending tick and adds none while one of its ticks
runs; a check that re-arms itself asks `AbstractBackfillJob::action_pending()`
(pending only) — never `is_int( as_next_scheduled_action() )`, which answers
`true` for the running copy and hid a pending one. A one-time marker decided
under the lock is read again inside it past the request's option cache
(`wp_cache_delete()` of the key and of `notoptions`) — the earlier read is
stale when another process wrote it meanwhile.

### Background jobs run the new code BEFORE the upgrade — gate on the schema (CON-282)
The upgrade (`Bootstrap::maybe_run_upgrade` → `Activation::run()`) ran only on
`admin_init`. After a background auto-update, Action Scheduler runs the NEW
code until someone opens wp-admin — 3.21.0's history import named a column
migration 013 had not added yet, every `$wpdb` call failed silently, and a
stray tick re-sent one page to the engine every 30 s. Now:
- `maybe_run_upgrade` also runs on `action_scheduler_before_process_queue`
  (every AS queue run: WP-Cron, the async runner, WP-CLI) — still behind
  `UpgradeLock`, version stamp last (PRO-2434). Never move it onto a
  shopper's page request. On that hook it runs through
  `maybe_run_upgrade_in_background()`, which catches any `Throwable` and logs
  its class + file:line only (CON-291): thrown there, it ended the whole AS
  run — every plugin's actions — on every run. The lock is released and the
  version stays unstamped, so the next run retries. `admin_init` still lets
  it throw, where the site owner sees it.
- **A background job whose queries name a table or column a migration adds
  must check `Migrator::schema_ready()` first and WAIT (reschedule) while it is
  false — never end, forget or decide a one-time step.** The import tick, the
  sequence check (incl. both one-time starts) and the history-progress check
  do. `Migrator::REQUIRED_VERSION` is pinned to the highest migration file
  (`MigratorTest`) — a new migration bumps it in the same commit.
- **`schema_ready()` checks the version AND the column (CON-291)** — dbDelta
  reports nothing, so a `.sql` step the database refused (no `ALTER` right) is
  recorded as applied. One `SHOW COLUMNS` of `sent_count`, remembered for the
  request (`forget_schema_check()` clears it; `migrate()` calls it); a read
  error is not remembered and decides nothing. `schema_failed()` = version
  recorded, column missing: no later upgrade adds it, so the tick ends its
  chain, the sequence and progress checks stop re-arming (their hourly
  `ensure_*` re-arm skips too, and picks them up once the column is there),
  and the import cards + Import now show `schema_incomplete`. A new migration
  whose column a background job needs moves `REQUIRED_COLUMN` with it.
  **Integration-test trap:** a test that drops the column must call
  `Migrator::forget_schema_check()` after the drop — an earlier check in the
  same process remembered it present.
- A `.php` migration no later one depends on answers `Migrator::DEFERRED` when
  not done (migration 012): later migrations still run, it is retried first on
  every later update (`smly_plus_schema_deferred`). `false` still stops the run.
- An import batch walks only a `running` row, and ends the run when its
  cursor write matches no row (LESSONS 2.31).
- **`read_state()` false is an error to every reader, never "idle", "not
  running" or "never ran" (CON-286).** The status route answers `failed` with
  "The import status could not be read…" for all four cards (it used to pass
  false to `is_stalled()` — a 500); the nightly product list skips the night;
  `start()` of both import kinds returns 0 on a failed INSERT (the contact
  import's too — the REST route answers `start_failed`, the daily refresh
  schedules no batch). A new reader of the state row handles false the same
  way. The orders import asks the engine for its window only in `start()`: a
  cursor that is not a window (a 3.20 bare id) FAILS the run
  (`UnexpectedValueException`), it is never rebuilt per batch.

### An import's queue rows carry their run's mark; the flushers count the accepted ones (CON-248)
The import's rows drain through the same queue and flushers as the live
sync's, so the §25 report and the import cards count the rows the engine
accepted in `smly_plus_backfill_job.sent_count` (migration 013; NULL = a run
from before the column). Every row an import queues carries
`{import: <job type>, run: <started_at>}` in its payload
(`Backfill\ImportRows`); `AbstractD6Flusher` adds each accepted marked row to
its run — not a D6 `errors[]` row, not a §5 `skipped_orders[]` index, not a
terminal skip — whichever flush sends it. Rules: **a new import enqueue goes
through `AbstractBackfillJob::import_payload()`** (a bare `array()` is never
counted, and the phase then waits on nothing it can see); a new D6 outcome
the engine does not store must stay out of the count; never key the count on
the queue's `sent` rows. `Backfill\HistoryProgress` (option
`smly_rec_history_import`, AS hook `smly_rec_history_progress`, group
`smaily-rec-history-progress` in `Deactivation::AS_GROUPS`) reports §25 from a
single self-re-arming action (60 s checks, a phase change at once, counts at
most every 300 s, a failed report or a check that throws retried after 300 s —
CON-284) and unschedules itself once the import ends. An import the engine
has heard of that stops before `complete` gets ONE final report with the
phase it reached (`started` or `start_part_complete`, never `complete`), its
final counts and `stop_reason` (contract v1.28.0 §25 "Stopped import"): its
orders part cancelled / failed / stalled → that word; its sequence ended
before the orders part → `cancelled` when its products or customers run was
cancelled, else `failed`. Then the import ends and nothing more is sent for
that `import_id`. A normal report leaves `stop_reason` out; an import with no
report in yet (Hold back) ends silently (CON-284). The mock answers `400
validation_failed` naming `stop_reason` for a value outside the list or one
sent with `complete`. A connection's sequence begins ONE import id; the Orders
card's Import now begins a new one, Products/Customers Import now none.
**Integration-test trap:** a `do_action( HistoryProgress::HOOK )` run does not
consume the action AS has queued — the import's first check sits at +180 s
after a connect; `HistoryProgress::forget()` in tearDown clears it, and the
option is in `EnvScrub`'s flush list. **Migration-test trap (hit by migration
013, and by 017 in `SmailyOptOutTableTest`):** a test of one migration that
pins the schema version — or the exact list `migrate()` returns — to that
migration's numbers goes red when the next migration lands — assert the
highest migration file, or only the migrations the test is about, instead
(`RetiredTablesMigrationTest`).

### Use the IsoDate helper for datetimes — never raw format
The engine's strict Zod `.datetime()` requires Z-suffix (`Y-m-d\TH:i:s\Z`), NOT
`+00:00`. Raw `gmdate('c')` / `$date->format('c')` produces `+00:00` and the
engine rejects it. This bug shipped twice (customer `first_seen_at`, catalog
`on_sale_until`) before being caught by a live-walk. The fix is the shared
`IsoDate` helper (F3-21) — every builder uses it so the bug can't recur. Any new
datetime field goes through IsoDate.

### An email amount goes through `EmailParameters` — never `wc_price()` (CON-495)
Smaily's four Connect plugins send their automated emails with common
parameters, the same name meaning the same thing, so one Smaily template
serves every shop platform. An amount in a Smaily email payload reads
`99.99 EUR` (`EmailParameters::amount()`: a dot, the store's decimals, the
currency code); the store is `EmailParameters::store()`; an automation's
store, run marker and empty discount code fields are
`EmailParameters::automation()`. An email-only field (a discount code,
a product slot, `abandoned_cart_url`, `over_10_products`) is always sent,
`''` when empty; a field that lives on the Smaily contact (the names —
`EmailParameters::names()` —, `language`, the purchase marker) is left
out when unknown, because Smaily wipes a field sent empty (F3-47). Text
stays HTML-escaped (PRO-1537, a security fix); links are not. A new email
field with a common name keeps that name's meaning; a name that means
something else keeps its value beside the common one (`store`,
`order_currency`, `order_id`). Change a common name or format only with
the other plugins (DECISIONS "CON-495").

### The "Sync contacts to Smaily" switch is `ContactSyncMode::sync_enabled()` — one accessor, one key (PRO-1742)
The master contact-sync switch lives in `smaily_connect_subscriber_sync_enabled`
(the legacy name — the wizard's save route writes it, and the pre-wizard
settings page wrote it before that) and is read ONLY through
`ContactSyncMode::sync_enabled()` (default ON): the four live `HookHandler`
gates, `ContactAudience` (which is how the backfill and the "about N will be
synced" estimate honour it), and `EnvDetector`'s hydration.
`SettingsEndpoint::LEGACY_OPTION_SYNC_ENABLED` is defined AS
`ContactSyncMode::OPTION_SYNC_ENABLED`, so the key has one spelling in the
plugin. The scar: the sync used to gate on `smly_plus_subscriber_sync_enabled`,
which nothing has ever written — both default ON, so it only bit the merchant
who switched contact sync OFF and kept syncing anyway. First-order and
abandoned-cart automations are deliberately NOT gated by it — they have their
own toggles and consent basis, and the merchant docs promise exactly that.
**The welcome is NOT gated by it either since CON-510** (Erkki, 2026-12-09;
it was from PRO-4093 to 3.28.0): it starts on the shopper's own marketing
opt-in in the store, whatever the switch and the mode say. In consent mode
the opt-in is a change of `user_newsletter` to 1 made inside
`HookHandler::run_as_storefront_optin()` (the checkout / registration / My
Account writers set it) — a staff edit, an import or the reconciler write the
meta WITHOUT the flag and start no welcome; keep any new storefront writer
inside it, and never add a welcome on a bare meta change. Where the store
keeps no record (legitimate interest, checkout-only, guests) every ticked
checkout starts it. Every tick's welcome goes through
`HookHandler::enqueue_tick_welcome()`: `force_opt_in` true (a tick is new
consent), and where contact sync does not send the contact with the tick
(switch off, or a mode that leaves it out — `ContactAudience`, never a copy)
it first queues the contact itself, `is_unsubscribed` 0 + language, routed by
`ContactAccount` (entity `<user>:consent` or `order:<id>`), so the workflow
can branch on the language. A new storefront tick path goes through it too.
Its welcome has the form path's limits — one shared rule,
`HookHandler::enqueue_limited_welcome()` (CON-510 audit): one welcome per
address per 24 h, a form signup and a tick counted together, and at most
`FORM_WELCOME_CODES_PER_ADDRESS` codes per posting address (`REMOTE_ADDR`; a
missing one shares one count), past which the welcome carries
`discount_code_withheld`. The contact write is never held. **Integration-test
trap:** a test that ticks one address twice must end the window in between
(`WelcomeTriggerAudienceTest::a_day_passes()`).
**The newsletter forms do the same (CON-478):** the block, the shortcode, the
classic widget and the Elementor widget post to the public `POST /signup`
route (`REST\SignupEndpoint`), which queues a subscribe (`is_unsubscribed` 0)
and the welcome whatever the sync switch and mode say —
`HookHandler::enqueue_form_signup()`, welcome source `newsletter_form`,
`force_opt_in` true. The form's language, return pages and
hidden fields ride signed (`Smaily\SignupForm`, HMAC under the site salt, no
expiry — cache-safe): never take a contact field, language or redirect target
from the request outside that signed value. A new signup form renders
`SignupForm::hidden_inputs()` and posts to `SignupForm::action_url()`.
**Integration-test trap (PRO-4093):** the plugin's registered `HookHandler`
lives for the whole suite process and memoises the contact-sync mode
(`$mode` / `$audience`), so a test that switches the mode through
`update_option()` must clear that memo, and clear it again in tearDown —
`WelcomeTriggerAudienceTest::forget_mode_memo()`. Otherwise the change is
ignored, or leaks into the next test class.
**Related WP trap, same fix:** `update_option( $key, false )` on an option that
was never saved writes NOTHING (WP compares against `get_option()`'s `false` and
concludes nothing changed) — harmless for a flag that defaults to off, silent
data loss for one that defaults to ON. This switch is therefore stored as
`'1'`/`''`. Check this before adding any new default-ON boolean setting.
**Its twin (PRO-2292):** the setup-completed flag `smly_plus_setup_completed` is
defined once as `Settings\SetupState::OPTION_SETUP_COMPLETED` and read ONLY
through `SetupState::completed()` — the live-sync gate, the cart tracker, the
abandoned-cart sweeper, the Settings redirect, `EnvDetector` and the daily
contact-sync tick all call it, and the wizard's Finish route writes through the
same constant. Check this before adding any new gate on either flag: read the
accessor, never the raw key.

### A deactivated engine account is `sending_allowed()`, not `is_connected()` (PRO-1893)
Contract §2's `403 tenant_inactive` (a suspended OR GDPR-purged tenant, from
EVERY API-key endpoint) is recorded ONCE, centrally, in
`Client::request_url()` — the chokepoint every engine call passes through —
into `smly_rec_refused_at`. From then on the gate for anything that SENDS is
**`RecEngineSettings::sending_allowed()`**
(`is_connected() && ! is_refused()`): the four D6 flushers, the three
backfills (via `AbstractD6Flusher::sending_allowed()`), the `/relay` proxy,
the automations config calls, the health probe, identity merge, GDPR +
profiling customer calls. **`is_connected()` deliberately stays the gate for
anything that only enqueues, reads or displays** — hook handlers keep filling
the queue, the Event Log and the Settings card keep reading it, and the rows
resume on a new connection. If you add a new engine call, gate it on
`sending_allowed()`; if you add a new enqueue path, leave it on
`is_connected()` — with one carve-out, `AbstractBackfillJob::process_batch()`,
which gates on `sending_allowed()` because an import does not merely enqueue:
it inline-drains what it enqueued, so it SENDS.
**Never read the 403 body's `tenant_status`** — the contract says it is a fixed
string (`"suspended"` for a purge too), never a state discriminator; the
`error` code is the only signal. The state clears on a
successful `store()` (new setup exchange) or `disconnect()`, never by a
re-probe. Not live-walkable: the sandbox tenant cannot be deactivated, so the
mock (`tests/Integration/Fixtures/mock-rec-engine/router.php`, `tenant_inactive`
state flag + `request_count`) is the only automated proof, and the real
engine's 403 is human acceptance.

**Test trap it exposed:** `EnvScrub::reset()` LIKE-sweeps `smly_%` rows in raw
SQL (except `smly_plus_schema_version`, which it deliberately KEEPS: it
describes the tables the scrub keeps — PRO-3899), which does NOT clear the per-key object cache of an `autoload=false`
option. A later `update_option()` then compares against the stale cache,
UPDATEs a row that no longer exists, affects 0 rows, writes nothing and leaves
the cache — so one test reads another's value, and `delete_option()` does not
rescue it (it returns early when the row is already gone). Any option written
with `update_option( …, false )` that the suite asserts on must be added to
`EnvScrub`'s `$keys_to_flush` list. Cost two green-in-isolation / red-in-suite
cycles here (the NotificationManager notice options); the same class as the
PRO-1943 version stamp already listed there.

### Contact-sync language goes through ContactLanguageResolver — never get_user_locale / get_current_language_code (F3-47)
The Smaily contact `language` code is resolved ONLY by `Support\
ContactLanguageResolver` (`for_user` / `for_order`). It is context-independent
(no `ICL_LANGUAGE_CODE`/`pll_current_language`/`get_user_locale` reads), so it
returns the same answer in a cron tick as an HTTP request. Sources mirror the
merchant's working Make automations: `_user_preferred_language` user meta →
on a TranslatePress store (the detector is `TranslatePressAdapter`) its
`trp_language` USER meta, the language the customer last used or fixed on
their profile (CON-476 — a WPML/Polylang store reads nothing new) →
most-recent order's language (`wpml_language`, else TranslatePress's
`trp_language` locale, else the paid Polylang for WooCommerce add-on's
`PLLWC_Data_Store::load( 'order_language' )->get_language()` behind a
`class_exists` + try/catch — CON-457; free Polylang stores none) → the
multilingual default via
`DetectorFactory` (WPML `wpml_default_language`, e.g. `et`) → site-locale short
code; normalised to the short form (`en_US`→`en`). The scar it routes around
(Prike, F3-47): the legacy cron's `Helper::get_current_language_code()` falls
back to `get_locale()` in cron = the WP **site** locale (`en`), which on an
`et`-content store with an `en` WP locale clobbered ~1000 contacts to `en`
daily. **Abandoned-cart reminders have one more source, FIRST (PRO-4253):**
the storefront language the cart recorded — `CartHookHandler::on_cart_updated()`
reads the multilingual plugin's current language through the detector on the
shopper's own request (nothing on the site-locale fallback; TranslatePress
since CON-203, whose adapter returns its `$TRP_LANGUAGE` request global, the
store default before TranslatePress sets it)
and stores it in `cart_content` (`CartSessionStore::encode_content()`, beside
the CON-196 tick); `CartPayloadBuilder` passes it to `for_user()` /
`for_guest()`, where it is normalised, clamped and filtered like any other
source. The resolver itself still reads nothing from the request — the
language reaches it as data. **The workflow lookup compares languages in the
same short form (CON-203):** a mapping row keeps the code the multilingual
plugin lists (TranslatePress `en_GB`), the send paths look up the resolver's
`en`; `Multilingual\Router::find_mapping()` tries the exact code first (a
WPML/Polylang store's query is unchanged), then a row whose code reads the
same through `ContactLanguageResolver::normalize()` — the one normaliser,
never a second copy — before the fallback row. No migration: stored rows
keep their long codes. **Two rules:** (1) a NEW datetime-style sin — never reintroduce a raw
`get_user_locale()`/`get_locale()` language source on the contact path; route it
through the resolver. (2) **Omit `language` when the resolver returns `''`** —
Smaily treats absent as "leave existing intact", empty as "wipe"; the
HookHandler payload builders add the key only when non-empty. (3) The resolved
code is **clamped to the site's active languages** (`DetectorFactory::
get_detected_languages()`) — a code outside that set (dirty history, e.g. a
stray `ru` on an `et`/`en`-only store) falls to the default, so the sync can't
spawn a list that shouldn't exist; the resolver never invents a language, the
clamp just locks it. Contact sync is gated by `setup_completed` (email wizard),
independent of the rec-engine — so this can ship to a non-engine store. The corrective mass re-sync of an already-
drifted store is the backfill running the SAME resolver (SP-B), not a one-off.

### In the account-per-language mode a contact goes to its language's account — `ContactAccount` (CON-446)
`Smaily\ContactAccount::for_language()` is the one rule: in Mode A the
`account_<language>` account whose language equals the contact's (compared
through `ContactLanguageResolver::normalize()`) when it holds a complete
credential set, else the chosen fallback language account (when complete),
else `default`; every other mode `default`. A new path that
sends a contact to Smaily, or reads Smaily where contact sync keeps the
contact (AutomationConsent), asks it — never a bare `client_factory(
'default' )` for a contact. A `contact.sync` row records the answer as
`account_key` (absent = `default`, so single / B / C payloads are unchanged)
and the Flusher sends it there, a retry too; a removed language account
fails the row `account_not_configured: <key>`. The consent sync-back
(`ContactReconciler`, its own 15-minute action since CON-511 — see below)
reads every account
`ContactAccount::distinct_accounts()` lists — `default`, then in Mode A each
complete language account, one per subdomain — each with its own cursor
(`OPTION_CURSOR` for `default`, `OPTION_ACCOUNT_CURSORS` for the rest) and
its own try/catch (CON-471). The profiling-consent read (`ProfilingConsent`)
asks `ContactAccount::for_email()` and keys its caches on that account when
it is not `default` (CON-472).
**Unsubscribes and profiling objections carry across the accounts
(CON-480):** a store opt-out (`is_unsubscribed` 1 from a newsletter change)
queues one row per account `ContactAccount::other_accounts()` lists beside
the routed one (entity id `<user>:consent:<account_key>`, `account_key`
explicit, `default` included); a contact sync WITHOUT a status asks
`Smaily\UnsubscribeCarryOver` first (the Flusher and the contact import —
one rule, never a copy): the target account is read, and when it lacks the
contact every other account, and the send carries `is_unsubscribed` 1 when
one has the contact unsubscribed; "held" is remembered per account + address
for 30 days (`smly_held_*` transient). A failed read — or a read that finds
no contact without Smaily's 206 — throws: nothing is sent. An opt-in is
never carried. `ProfilingConsent` reads the other accounts when the own
account lacks the contact, and so does `AutomationConsent` (first-order
email, cart reminder — `unsubscribed_in_other_accounts()`, CON-482).
Outside Mode A all of it reads nothing.
**Integration-test trap:** a Mode A test whose contact sync carries no
status now meets contact READS before the POST — the fake transport must
answer them (206 = not found), and the `smly_held_*` transients are not
swept by `EnvScrub` (`AccountPerLanguageConsentCarryTest::forget_caches()`).
**Integration-test trap:** Bootstrap keeps one Smaily client per account key
for the whole process (`smaily_clients`) — a test that changes or removes an
account's credentials clears it (`AccountPerLanguageContactSyncTest::
forget_clients()`). A test gives a user its language through the resolver's
final filter `smaily_connect_contact_language`.

### The unsubscribe sync-back is its own 15-minute action — not the daily tick (CON-511)
`ContactReconciler` runs on `smly_plus_contact_reconcile` (group
`smaily-connect-contact-reconcile`, in `Deactivation::AS_GROUPS`), a
recurring action every 15 minutes armed by `register_action_scheduler_jobs()`
— as Magento, PrestaShop and Shopify read Smaily. `Bootstrap::
on_contact_reconcile()` reads nothing before setup is finished, while contact
sync AND the welcome are both switched off (`ContactSyncMode::sync_enabled()`
/ `HookHandler::automation_enabled( 'welcome' )` — with the welcome on, a
tick still subscribes in Smaily (CON-510), so the store's record must follow
an unsubscribe there; CON-511 addendum), or while a
second copy of the action is `in-progress` (two runs from one cursor could
apply an older opt-in after a newer opt-out). Every mode reads (CON-520). The daily
`smly_plus_contact_sync` tick only starts the contact refresh now — never
call the reconciler from it again. **Integration-test trap:** a test of the
sync-back fires `ContactReconciler::HOOK`, not `smly_plus_contact_sync`
(`ContactReconcileScheduleTest`, `AccountPerLanguageConsentReadTest`).
**The action log read (CON-522):** `actions` goes as ONE comma-separated value
(`optin,optout,…`), as Nocode sends it — never `actions[0]=…`; a `{code}` reply
(203) throws and announces `history_refused_<code>`, the cursor stays. Only a
row whose action is in `RECONCILE_ACTIONS` moves anything — Smaily answers every
type when the filter names none it knows, and a click is no opt-out. A test
fake of `history.php` answers through `Support\SmailyActionLog::answer()`.

### An unsubscribe or delete in Smaily is remembered — `OptOutMemory`, one rule (CON-520)
The sync-back remembers every `optout`, `delete` and `complaint` in every
mode: user meta `_smaily_opted_out_at` on the WP user with the address, else
a row keyed `md5( wp_hash( address ) )` in the table `smly_plus_opt_out`
(never the address; migration 015, CON-523 — `Smaily\OptOutStore`, called
only by `OptOutMemory`). `OptOutMemory::holds_back()`
is the one send rule — a remembered contact sync goes only when it
unsubscribes: the Flusher closes the rest as skipped (`smaily_opt_out`), the
contact import leaves it out, `AutomationConsent` refuses it as
`unsubscribed`. A new path that sends a contact to Smaily asks it. Only the
person's own new consent forgets it: an opt-in in the store (the checkout
tick, `run_as_storefront_optin()`, `record_newsletter_optin()`,
`enqueue_form_signup()`) or an `optin` in Smaily's action log (the last
action of an address in a page wins, `OptOutMemory::record()`) — never a
staff edit or an import; a new storefront opt-in path calls
`OptOutMemory::forget()`. The eraser calls `OptOutMemory::erase()`: the
date and the user meta go, the keyed hash alone stays in the row
(`suppressed` 1, no date), which holds the address back until the same
new consent; the exporter lists both. A customer's record outlives the
account (pre-3.31.0 audit L3): on `delete_user` / `wpmu_delete_user` it is
copied to a hashed row under the user's address, and on
`profile_update` with a changed email the OLD address is added there (the
meta stays on the user) — `OptOutMemory::on_user_deleted()` /
`on_profile_update()`, bound in `Bootstrap::boot()`. A new way a user's
address can change or vanish keeps its address held back the same way.
A salt change (`AUTH_KEY` / `AUTH_SALT`) voids every hashed entry —
accepted (DECISIONS "CON-520" addendum). **Unit-test trap:** it reads
`get_option`, `wp_hash` and `get_user_by` on every contact sync — a unit test
of a flusher, the import or `HookHandler` stubs them (`FlusherTest::setUp()`).
**One row, never the whole list (CON-523):** a page of the action log is one
batched `DELETE … IN ()` and one batched `INSERT … ON DUPLICATE KEY UPDATE`
(2,000 rows a statement, an existing row keeps its date), a check is one
primary-key read. Never load the whole table, and never put the list back
into an option. **The table has its own gate:** `OptOutStore::ready()` =
`Migrator::table_ready( 15, OptOutStore::TABLE_SUFFIX )` (schema ≥ 15 AND
`SHOW TABLES LIKE`, remembered per request and per table, an error not
remembered; `Migrator::forget_schema_check()` clears it). A new table that
code must not query before the update created it uses the same
`Migrator::table_ready()` — Migrator never calls a domain class. Until it is
true the CON-520 options `smly_plus_smaily_opt_outs` /
`smly_plus_smaily_suppressed` are used as before and no query names the
table; migration 016 (`Migration\OptOutTableMove`) copies them in, one
option in memory at a time, and deletes them, `DEFERRED` on a database
error and while `OptOutStore::ready()` — the reader's own test — is false
(the table name is compared without case: `lower_case_table_names=1` lists
a `WP_` prefix in lower case — 3.32.0 audit L1), and while they may exist the reads still look in them and `forget()`
/ `erase()` / an opt-in take the hash out. Once the table is ready AND
`Migrator::applied( 16 )` (recorded, not deferred) OptOutMemory stops
reading the options for the request (`OptOutMemory::forget_options_check()`
clears that; `EnvScrub::reset()` calls it).
The background imports' `schema_ready()` does not wait for this table. A
unit test's `get_option` stub that answers no schema version keeps the
option path — that is the seam; the table path is pinned in integration
(`SmailyOptOutTableTest`). **A failed read is no "not remembered" (3.32.0
audit L2):** `OptOutStore::row()` answers `false` when `$wpdb->last_error`
is set, and `remembers()` / `holds_back()` then throw
`Smaily\OptOutReadException` — the Flusher and the CartFlusher retry the row
through `RetryPolicy` (`opt_out_read_failed`), the contact import stops
failed like a failed Smaily read; nothing is sent. A new caller of
`holds_back()` ends the same way, never in a send or a terminal skip
(`SmailyOptOutReadFailureTest` breaks the read on the `query` filter).
The privacy reads throw the same exception (CON-529): `erase()` throws
before it changes anything, and `GdprHandler::erase()` answers
`items_retained` true with a plugin-worded message (a rerun erases it);
`remembered_at()` / `suppressed()` throw, and `GdprHandler::export()`
page 1 answers a `WP_Error` (`opt_out_read_failed`) before the engine
call, never an export without the record.
**Integration-test trap:** `EnvScrub` TRUNCATEs
the table and keeps the two option names in its flush list for the move
test; a test that drops the table or moves the schema version restores both
in tearDown (`SmailyOptOutTableTest::tearDown()`).

### Deactivation cancels our AS groups; the upgrade runs behind UpgradeLock; never `set_transient( …, 0 )` per entity (PRO-2433..2436)
Three residues found on MiuMjau (2026-09-10, "deactivated the plugin, still
slow"):
- **`Deactivation::run()` cancels every action in `Deactivation::AS_GROUPS`**
  (`as_unschedule_all_actions( '', [], $group )`). AS re-arms a recurring
  action whether or not the hook has a listener, so the old "deliberately
  stay queued" left ~10k empty actions/day running on a deactivated store.
  A new AS group MUST be added to that list. Queue rows are untouched;
  `register_action_scheduler_jobs` (init) re-arms on re-activation — a test
  that cancels actions must call it again in tearDown (`DeactivationTest`).
- **`Bootstrap::maybe_run_upgrade` takes `Support\UpgradeLock` first** —
  `admin_init` also fires for every admin-ajax request, so an unlocked long
  migration (011's `ALTER TABLE`) is started N times in parallel. A free
  lock is one `INSERT IGNORE` of the row, never `add_option()` (a check,
  then an upsert — CQ-L2); 15-min stale takeover — one conditional UPDATE
  on the value read, never delete-then-add (CON-70) — released in `finally`;
  the version stamp stays LAST. A test that pre-seeds the lock must delete
  it in `finally` or every later upgrade-detect test silently no-ops.
- **A no-expiry transient (`set_transient( …, 0 )`) is an AUTOLOADED
  option, forever.** One per contact = `alloptions` grows with the customer
  base. Per-entity caches get a finite TTL (autoload=off, self-expiring);
  the unit test pins every ProfilingConsent cache write to a TTL > 0.
- Cosmetic but merchant-visible: a `block.json` `editorScript` registers in
  the header; if it depends on `wc-settings`, WooCommerce moves it and logs a
  console warning naming us — `wp_script_add_data( handle, 'group', 1 )`.
- **The recurring set is verified at most once an hour** (PRO-2437):
  `register_action_scheduler_jobs` returns before its first
  `as_has_scheduled_action()` while `smly_plus_as_jobs_verified`
  (`Bootstrap::OPTION_AS_JOBS_VERIFIED`, autoload=false) is fresher than
  `Bootstrap::AS_JOBS_VERIFIED_TTL`. `Activation::run()` (= the upgrade path)
  and `Deactivation::run()` delete it, so those re-arm on the next `init`.
  A NEW recurring job added to that method is therefore only picked up within
  the hour on an already-running store — which is fine, because the release
  that adds it runs Activation first; a test that cancels an action and expects
  the registration to bring it back must clear or backdate the marker.
- **The daily janitor prunes our OWN finished AS rows** (PRO-2438):
  `QueueJanitor::prune_scheduler_history()` deletes actions on `smly_plus_%` /
  `smly_rec_%` in `complete`/`failed`/`canceled` older than 7 days
  (`scheduled_date_gmt`, the column AS's own cleaner and its
  `hook_status_scheduled_date_gmt` index use) plus their
  `actionscheduler_logs` rows, in the same 1000-row batches as the queue prune.
  AS's own cleaner never purges `failed` — that is the residue this exists for.
  It NEVER touches `pending`/`in-progress`, and never another plugin's hook;
  a missing AS table is a no-op. Raw `$wpdb` because the AS store API has no
  bulk delete by hook+age. The batch/cap/table-name seams are `protected`
  for the integration test — don't inline them back.
- **The janitor drains a backlog on a time budget (CON-335)**: one run (both
  queues + the AS history) deletes batch after batch, 50 ms apart, until
  nothing past retention is left or `RUN_BUDGET_SECONDS` (20) is spent; a run
  that stops with rows left schedules ONE single action of the same hook a
  minute later with `QueueJanitor::FOLLOW_UP_ARGS`, unless one is pending
  (`action_pending()` with those args — the daily action, args `[]`, is always
  pending, so never check the hook without them). `MAX_BATCHES_PER_RUN` (500
  per status) is only a safety cap. A failed DELETE stops that status for the
  run with a `delete_failed` debug line, no follow-up. A `sent` row of the
  Campaign Intelligence queue that an import queued goes after 7 days, a live
  one after 30: found by two `LIKE` patterns on the ImportRows mark
  (`QueueJanitor::import_payload_patterns()`) — a new import payload shape
  must keep matching one of them. The `now()`/`pause()`
  seams are the fake clock for tests. **Integration-test trap:** a test that
  runs `on_tick()` with rows left schedules a follow-up — unschedule it in
  tearDown (`as_unschedule_all_actions( HOOK, FOLLOW_UP_ARGS, AS_GROUP )`).

### Four admin pages: Dashboard, Initial setup, Settings, Log (CON-464)
`admin/wizard.php` registers them under the top-level `smaily-connect-dashboard`
item; each mounts the one admin bundle with its own `data-view`
(`dashboard` / `wizard` / `settings` / `log`), and the boot `view` follows the
`?page=` slug. Until setup is finished the Dashboard, Settings and the Log
redirect to the wizard from `smaily_connect_require_finished_setup()` on each
page's `load-` hook — never from a render callback, where the admin header
is already sent. The Event Log is the Log page (`?status=failed` opens it
filtered); Settings has no Event Log tab, and an old `#events` bookmark is
sent on to the Log. Admin links use the constants in `admin/src/lib/links.ts`.
The Dashboard's figures come from `GET /dashboard` (`REST\DashboardEndpoint`),
local queries only; a new queue event type that is a contact sync or a
catalog item must be added to its counts deliberately. "The WordPress
Dashboard" below is WordPress's own start screen, not this page.
A fifth item, **AI assistant** (CON-389), is no page: its slug is
`Constants::MCP_URL`, added only while a Smaily marketing account is
connected, and `smaily_connect_print_mcp_menu_script()` (on
`admin_print_footer_scripts`) gives it `target="_blank"` — WordPress has no
target for a menu item.
**Integration-test trap:** `AdminMenuTest` registers the menu more than once
per process — clear the `load-…` actions and the footer-script action with
the menu globals.

### The invitation banners have two copies — the React one and the Dashboard's PHP one (CON-350, CON-351)
`admin/src/components/banners/PromoBanner.tsx` draws the banner in the admin
bundle; the Smaily invitation on the WordPress Dashboard is printed by
`NotificationManager::render_invite_banner()` with
`admin/css/smaily-connect-banner.css` (no React there). Change the look in
both. The Dashboard copy is classed `notice` so core moves it under the page
heading — and core's `.notice a` styles then win over a plain class: every
link rule in that stylesheet is written `.notice.smaily-connect-banner a.…`.
Which banner shows comes from the boot payload's `banners`
(`NotificationManager::banner_boot()`, read through `bannerBoot()`); with no
boot (vitest) the Smaily invitation stays hidden. The Campaign Intelligence
start button is behind `ciStartOpen()` (false until INT-298; CON-175).
Whether a Smaily marketing account is connected is one rule,
`NotificationManager::smaily_account_connected()` — the invitation, the boot
`banners` and the "AI assistant" menu item ask it — read once per request.
**Integration-test trap:** `EnvScrub::reset()` forgets that answer; a test
that stores or removes credentials after it was asked calls
`NotificationManager::forget_smaily_account()`.
**The AI assistant invitation (CON-389) is the one exception to both
rules:** React only (the plugin's Dashboard), and closed PER USER for good —
user meta `smly_dismissed_banners` via `NotificationManager::
record_user_dismissal()`, never the store-wide `smly_notice_dismissed`
option. With no boot it stays hidden too (`mcpBannerDismissed` defaults to
true). Its "Connect" link closes the banner on a `setTimeout`: a link taken
out of the page inside its own click handler opens nothing.
To screenshot a state the dev site is not in, patch `window.smailyConnectBoot`
in the browser (Playwright `addInitScript` with a setter) and stop or answer
the plugin's REST calls there — no option change needed.

### The product RSS feed keeps a built feed 15 minutes — its key holds fixed sets only (CON-526)
The public feed (`/smaily-rss-feed`) lists up to `Rss::MAX_FEED_ITEMS` (250)
and keeps the first 250 products of a category and a sort in a transient
(`smly_plus_rss_feed_<md5>`, `Rss::FEED_CACHE_SECONDS`). The address's limit
and tax rate are applied after the cache (`Helper::prices_on_tax_rate()` on
the cached `Helper::price_parts()`). A new feed parameter that changes the
output is applied after the cache, or goes into the key only once it is
normalised to a fixed set (as the category, sort and order are) — never a
free value, or each new value is a new stored feed and a new build. A
signed-in request neither reads nor stores it. A guest's prices are built
inside `ShopPriceBasis::as_guest()` (no `WC()->customer`, tax on the
store's base location — CON-518's context), and only a request without a
WooCommerce session (`WC()->session->has_session()` false) stores the
feed: a session's cart can meet a Discount Rules condition (3.32.0 audit
L3). **Integration-test trap:**
these transients outlive a run — EnvScrub sweeps them
(`Rss::FEED_CACHE_PREFIX`), so a test that renders the feed calls
`EnvScrub::reset()` in setUp and tearDown, and a product changed after a
render shows only once the stored feed expires (`RssFeedItemsTest` takes
the stored name from the `set_transient` action — `setted_transient`
before WordPress 6.8 — and deletes it).

### Build / test / walk commands
- `npm run ci:strict` — PHPCS + PHPStan + PHPUnit unit + JS (eslint/tsc/vitest).
  Must be `exit=0`.
  **vitest-green ≠ typecheck-green.** vitest runs through esbuild, which STRIPS
  TS types without checking them — a wrongly-typed test (e.g. a mock object with
  the wrong field shape) RUNS fine under `npm run test` but fails `npm run
  typecheck` (tsc). So `npm run test` passing tells you nothing about types.
  Always run the full `ci:strict` chain (it runs tsc after vitest), never just
  `npm run test`. (Scar 3.5.3a: a `getBackfillStatus` mock used camelCase
  `etaSeconds` instead of the API's snake_case `eta_seconds`; vitest green, tsc
  red, ci:strict exit=2.)
- `sg docker -c "composer run test:integration"` — real-environment integration.
  The build stamp lives at the plugin ROOT (`build-hash.txt`, PRO-1781), outside
  the out-dir a `vite build` empties — no post-build `package:hash` ritual is
  needed before an integration run any more.
- Live-walk scripts live in `bin/` (e.g. `bin/walk-3.3.cjs`). Run against the
  connected engine; needs a setup-token (above).
- `composer run package` — produces the distributable ZIP.

(Verify exact paths/scripts against the repo — this list is the working set as
of orders ingest; update if the build evolves.)

### Dev-tool security updates: targeted, then `overrides` — three npm traps (PRO-3858)
Dependabot alerts here are all in dev tools (three lockfiles: root,
`blocks/`, `composer.lock`). Fix them in-range and check the built output
afterwards (DECISIONS "PRO-3858"). Three traps:
- **`npm audit fix` in `blocks/` also moves the `@wordpress/*` editor
  packages** (one run: +88 / −34 lockfile packages, unrelated to any alert).
  Use `npm update <vulnerable-pkg> …` for exactly the flagged packages instead.
- **A new `overrides` entry is not applied by a plain `npm install`** when the
  lockfile already satisfies the parent ("up to date"). Run `npm update
  <overridden-pkg>` to re-resolve it, then confirm with a fresh `npm ci`.
- **CI runs npm 10.9.9 (Node 22); the Mac runs npm 11 — confirm with CI's
  npm** (2026-12-09): a new version-range override key (`glob@<14.0.6`) was
  applied by npm 11, whose `npm ci` passed, while CI's npm 10 ignored it and
  refused the lockfile as out of sync ("Missing: glob@13.0.7 from lock
  file"). Prefer a plain-name key (`"glob": "^14.0.6"`) or a parent-scoped
  one (`"test-exclude@7": {"minimatch": …}`), and run `npx -y npm@10.9.9 ci
  --workspaces --include-workspace-root --prefix blocks` from an empty
  `node_modules` before pushing.

### Merchant docs site lives in `docs/site/index.html` — one bilingual HTML file
The user-facing documentation (install, wizard, settings, imports, errors, FAQ,
privacy) is a **single self-contained HTML page** at `docs/site/index.html`,
built to look and work like the Shopify docs at `connect.smaily.com/docs`. It is
**hosted separately** — live at `https://smaily.com/connect-woo/` — NOT shipped in
the plugin ZIP (`docs/` is excluded by `.zipignore`), so it never bloats the build.
The plugin links to it from the wizard/Settings screens + the Plugins page; every
UI link resolves through `Constants::docs_url()` (const `DOCS_URL`, filter
`smaily_connect_docs_url`) — **one line to change** when Smaily plugin docs move to
`connect.smaily.com` (the long-term plan: each plugin its own home there).

Facts that must stay true when you touch it:
- **Bilingual, one file.** EN and ET are parallel sibling blocks toggled by a
  `data-lang` attribute on `<html>` (JS in the page, choice saved to
  `localStorage`). Every translatable unit exists twice — `data-lang="en"` and
  `data-lang="et"`. Edit the pair together; a lone-language edit is a drift bug.
- **No build step, no external deps.** Inline CSS+JS, system/Inter font stack, no
  CDN/webfont/script src — so it renders identically whether opened as a local
  file, hosted anywhere, or previewed as a Claude Artifact. Keep it dependency-free.
- **Brand:** Smaily pink `#e91e63` (light) / `#ff5c9d` (dark accent for legibility);
  light+dark via `prefers-color-scheme` + a `data-theme` override.
- **Content source of truth is the real plugin**, not the Shopify copy — don't
  paste Shopify-isms that don't hold here (no Shopify OAuth "permission prompts";
  no 60-day order window; consent is the **WP Consent API** companion plugin;
  background work is **Action Scheduler**; GDPR is the **WP Privacy tools**). The
  keep-current rule is in "Keeping the docs current" above.
- **The email field (merge-tag) reference lives ONLY here** — the `#set-merge-tags`
  section, EN+ET. The old upstream `readme.md` copy was untracked (PRO-3411: it
  collided with `README.md` on a case-insensitive Mac disk); a new or renamed
  email field is documented in this page alone.

**Publishing it live (FTPS).** The live copy at `https://smaily.com/connect-woo/`
is published over FTPS. The credentials file lives PERMANENTLY at
`~/smaily_ftp_woo` on Erkki's Mac (3 lines: host / username / password; since
2026-10-09 — the old "`/tmp/smaily-connect-woo-ftp` on request" convention is
retired). Erkki keeps that file: agents use it, never print its contents,
never commit, copy or delete it, and never ask for a new `/tmp` file. The
account is chrooted directly into the connect-woo web root (contains
`index.html` only). Working upload recipe: curl with explicit TLS, cert check
relaxed (the FTP service cert doesn't match the hostname), passive-mode
workaround, and credentials via a `-K` config file built at runtime from
`~/smaily_ftp_woo` in a private temp file (`umask 077` + `mktemp`) — never on
the command line — and deleted right after the upload:
```
curl --ssl-reqd -k --disable-epsv -K <cfg> -T docs/site/index.html ftp://smaily.com/index.html
```
`~/smaily_ftp_woo` has no trailing newline, so a `read`-based config builder
under `set -e` must tolerate `read` returning non-zero on the last line
(`IFS= read -r P || true`) — else the script exits silently before the upload
(seen 2026-11-04).
Verify the publish: the md5 of the live page
(`curl -s https://smaily.com/connect-woo/ | md5`) must equal the md5 of
`docs/site/index.html` on `main` (`git show origin/main:docs/site/index.html | md5`).
**Publish only after the Estonian proofread of changed content** — the
PRO-1520-established human gate; don't push a language pair live unfiltered.

### Audits live in `docs/audits/` — re-run after bigger changes
All audit reports + the register table live in `docs/audits/` (start at
`docs/audits/INDEX.md`): the Fable codebase audit, the Security audit, the
Code-quality + wordpress.org-readiness audit (carries the GA/upstream punch-list),
the upstream audit + comparison, and the mock↔engine divergence register.

An audit is a snapshot of one repo state — it goes stale as code moves (the
2026-06-25 audits exist because ~10k lines landed after the 2026-06-11 one). So
**re-run the security + code-quality audits after a bigger change** — concretely:
before any GA/non-beta tag or wordpress.org submission; after a large delta
(rule of thumb > ~2,000 changed plugin lines); or after any change to a
security-sensitive surface (a REST route, the public `/relay` beacon,
auth/capability/nonce, crypto, custom-table SQL, what gets stored/logged
(secrets/PII), GDPR/consent, external HTTP/file I/O). Scope = the delta since the
last audit's baseline + a security pass on any high-risk surface it touched + PCP
**against the built ZIP** for a release gate. Record the run as a row in
`docs/audits/INDEX.md` + a dated report, and note it in STATUS.md. Skipping the
re-audit on a bigger change is a defect, like a skipped gate. The full policy is
in `docs/audits/INDEX.md` § Re-audit policy.

**Running PCP (WordPress Plugin Check):** in wp-env (PCP plugin installed via
`wp plugin install plugin-check --activate`). **Run it against the BUILT ZIP, not
the dev tree** — `composer run package` → `docker cp` the zip into the `…-cli-1`
container → unzip into `wp-content/plugins/<dir>` → `wp plugin check <dir>
--slug=smaily-connect --format=csv --allow-root --exclude-directories=vendor`.
Two gotchas that cost real time (2026-06-25, the pre-3.0 PCP-clean pass):
- **The dev-tree run UNDER-reports.** `wp plugin check smaily-connect` (the mounted
  working tree) hides `dist/` duplicate templates, the `blocks/` tree, and which files
  actually ship; it reads clean while the ZIP is not. The packaged ZIP is the only
  honest gate. (Conversely it also trips on dev-only `*.zip`/`.github`/`*.md`/configs
  that `.zipignore` excludes — noise, not findings.)
- **Always pass `--slug=smaily-connect`.** PCP infers the expected text domain from
  the plugin DIRECTORY name; unzip to any other dir (`smaily-connect-pkg`, …) and every
  `__( …, 'smaily-connect' )` call becomes a false `TextDomainMismatch` (hundreds of
  them). `--slug` pins the expected domain.
- For the **real release ZIP**, `composer install --no-dev --optimize-autoloader`
  before `composer run package` (else the ZIP ships phpunit et al.); ship `composer.json`
  (PCP flags `missing_composer_json_file` when `vendor/` ships without it).
- **NEVER `rm -rf` (or `mv` over) the container's
  `/var/www/html/wp-content/plugins/smaily-connect` — it is the BIND MOUNT of this
  host repo.** A container-side `rm -rf` on it deletes the entire host working tree
  INCLUDING `.git` (the mount point itself survives with "Resource busy" — that error
  is the tell that you just emptied the real repo). This happened for real at the
  3.6.1 gate (2026-07-11): full re-clone from GitHub required; only unpushed local
  commits + gitignored build artifacts were at stake (all recoverable that day —
  push discipline is what made it survivable). Always unzip the ZIP to a DIFFERENT
  dir (`smaily-connect-pkg`) + pin `--slug=smaily-connect`; never target the mounted
  plugin path with destructive container commands.
**Expected result with Plugin Check 2.2.0 (since CON-314, 2026-11-19):** exactly
**0 ERRORS / 17 WARNINGS**. The 17 WARNINGs are the accepted `DirectQuery` /
`NoCaching` / `DynamicHooknameFound` / `UnescapedDBParameter` set listed in
the last release-gate row of `docs/audits/INDEX.md` (lines move between
releases; compare by file and code). Any ERROR or any other WARNING stops the
release. History: 3.23.0–3.24.1 shipped with 3 accepted ERRORs —
`inlined_react`, `inlined_react_dom`, `inlined_react_jsx_runtime` on
`dist/admin/admin.js`, which carried its own React 18.3 (DECISIONS "Plugin
Check 2.2.0 inlined-React errors accepted for 3.23.0", superseded by
"CON-314"); Plugin Check 2.1.0 (the gates up to 3.22.0) had no inlined-React
check.
The `plugin_updater_detected` finding (the `Update URI` clobber-guard, F3-35) is GONE —
the header was removed 2026-07-23 ahead of the sendsmaily upstream merge (ships in
v3.9.0; see DECISIONS F3-35). The `mismatched_plugin_name` note is history only: it was
the `(BETA)` Name suffix, dropped at the 3.0 GA bump.

### React admin i18n — rebuild with `bin/build-i18n.sh`, never plain `compile-translations`
The React admin UI strings are wrapped with a thin `wp.i18n` shim
(`admin/src/lib/i18n.ts`, called as `__( 'text', 'smaily-connect' )`); the bundle
reads `window.wp.i18n` at runtime (it does NOT bundle `@wordpress/i18n`), and
`admin/wizard.php` enqueues the bundle with a `wp-i18n` dependency (beside
core's React handles, CON-314) +
`wp_set_script_translations`. Two gotchas make the standard `compile-translations`
WRONG for this, so use **`bin/build-i18n.sh`** (it needs the wp-env container):
- **`wp i18n make-pot` cannot parse `.tsx`** (the bundled WP-CLI uses a PHP ES parser
  that chokes on TypeScript → it silently extracts ZERO admin strings). The script
  first **esbuild-transpiles `admin/src/` → a throwaway `_i18n-src/` of plain JS** so
  make-pot can see the `__()` calls.
- **`make-json` hashes its output to its own scheme**, but WordPress loads the
  script-translation JSON by `md5()` of the script path **relative to the plugin dir**
  — `dist/admin/admin.js` → `smaily-connect-et-464ceaab21588225a35cae9f83dfa47d.json`.
  The script builds the combined catalog (via a `--use-map`) and **renames it** to that
  fixed name. (The hash is stable; the path never changes.)
- The **committed** i18n source is `languages/smaily-connect.pot` + `…-et.po`. The
  `*.mo`/`*.json` are gitignored build artifacts (shipped in the ZIP via rsync, NOT
  git) — `bin/build-i18n.sh` regenerates them from the `.po`. Run it before packaging
  whenever admin strings or translations changed; the `.po` translations survive
  (`update-po` preserves `msgstr`). Verify a real render with the Playwright check
  (set the dev site to a locale, confirm `wp.i18n.__()` returns the translation).
- **The script runs the same on the Mac and on Linux and fails loudly** (PRO-4099,
  2026-10-16): the reference tidy-up is `perl -pi`, not `sed -i` (GNU and BSD sed
  disagree on the in-place flag — the old `sed -i -E … || true` silently left
  `_i18n-src/…js` references on the Mac and still printed OK). The script exits
  non-zero if any `_i18n-src` reference is left or the admin catalog JSON is missing.
  A reference keeps its real `.ts`/`.tsx` extension; line numbers point at the
  transpiled JS, not the source.
- **Never pipe a command into `grep -q` under `pipefail` to decide a flag**
  (2026-11-27): `grep -q` exits at the first match, the writer dies of SIGPIPE
  and the test reads false — 9 of 30 runs here. The `make-json --help | grep -q
  -- '--purge'` check then dropped `--no-purge`, and make-json (wp-cli 2.12.0
  purges by default) deleted 601 of 862 `-et.po` entries while the script
  printed OK. The script now reads the help into a variable and stops when it
  cannot read it, and fails — restoring the `.pot`/`.po` — when the `.po` loses
  more than 10% of its msgids in a run.
- **A worktree the dev container does not mount cannot use the default run —
  use the host run there** (CON-321, CON-89): since the dev vendor's
  `wp-cli/wp-cli-bundle` is on `^3.0`, `WP_CLI_BIN=vendor/bin/wp bash
  bin/build-i18n.sh` on the Mac (PHP 8.5) writes catalogs byte-identical to
  the container run's (2026-12-17). Before that the host's WP-CLI 2.12.0
  against the container's older 2.x rewrote them wholesale — ≈5,000 changed
  lines for one new string (2026-11-17).
- **The committed catalogs are WP-CLI 3's output, and the script refuses any
  other major** (CON-89, 2026-12-17): the `wordpress:cli` image moved to
  WP-CLI 3.0.1 (3.31.0 gate), whose run rewrote the `.pot`/`-et.po` wholesale
  (header order, a line number on every reference). That rewrite was taken
  once, in its own commit: 918 → 915 entries, the three dropped ones strings
  of the removed newsletter-form workflow menu, no translation changed. The
  dev vendor moved to WP-CLI 3 with it, so CI's host run (`release.yml`,
  `WP_CLI_BIN=vendor/bin/wp`) is on the same major. `bin/build-i18n.sh` reads
  `wp --version` into a variable and stops before it touches a file when the
  major is not `WP_CLI_MAJOR` (3), naming both versions. When a new major
  arrives: regenerate in its own commit, check that no translation was lost
  (`msgattrib --translated` before and after), and move `WP_CLI_MAJOR` with
  it. A run whose only catalog change is the header's date stamp puts the
  committed file back, so a run with no string change leaves git clean.
- **On the Mac the old admin JSON is deleted inside the container**
  (2026-12-17): a file the container has seen and the host deletes cannot be
  created again from the container for a few seconds on the Colima mount —
  make-json printed "Could not create file" and "Created 0 files" whenever a
  previous run's JSON was there. The script's `in_tree` runs that `rm` where make-json writes.

### Cutting a release ZIP + GH release (official repo; local build = the reference)
**A release is cut in the official repository `sendsmaily/smaily-wordpress-plugin`
and the release ZIP is built by CI there — not on your machine** (PRO-2281,
2026-09-03: after the PR #135 merge the official `main` IS the working
repository; the fork `erkkimarkus/smaily-wordpress-plugin` is archived
read-only history). Your working checkout's `origin` should therefore be
`sendsmaily/smaily-wordpress-plugin` — check with `git remote -v` before
pushing a bump branch; if `origin` is still the fork, fix the remote (that is a
one-time human action, not something a task changes silently).

`composer run package` ALONE is not a release — it rsync+zips the working tree
but does NOT build the JS/blocks/translations, and `dist/`, `vendor/`,
`blocks/*/build/` are gitignored. **Since PRO-2277 `release.yml` runs this whole
sequence in CI**, and that CI ZIP is the artifact merchants get. Steps 1–6 below
stay documented because they are how you REPRODUCE or COMPARE a ZIP locally (a
packaging bug, a PCP run against the built ZIP, a pre-flight before tagging) —
they are no longer how the released asset is produced. Full sequence (verified
2026-06-14, v2.1.0-beta.3-rc.1):
1. Bump the version in TEN files (the 3.11.3 bump, 2026-09-07, counted eight —
   an older note said "four"; the 3.16.1 bump added the `.pot` header; the
   3.22.0 bump added the installation-report test pin):
   `smaily-connect.php` (three spots —
   Version header + `SMAILY_CONNECT_VERSION` + `SMAILY_CONNECT_PLUGIN_VERSION`),
   `package.json`, `package-lock.json` (**two** spots — the root `version` and
   the `packages[""]` one), `readme.txt` (Stable tag + Changelog + Upgrade
   Notice), `docs/INSTALL.md`'s "current release" line, and the four test pins
   `tests/Unit/ConstantsTest.php`, `tests/bootstrap.php`,
   `tests/phpstan-bootstrap.php` (else ConstantsTest fails) and
   `tests/Unit/Report/ReportBuilderTest.php`'s expected `product_version` (it
   reads `Constants::version()`, so it fails with the bootstrap pin moved), and the
   `Project-Id-Version` header of `languages/smaily-connect.pot`. The
   `e.g. 3.x.y` translators comment and `Settings.version.test.tsx` carry an
   example version of their own, not a pin. Commit FIRST so
   `package:hash` stamps a clean (non-`-dirty`) build-hash.
2. `npm run build:admin` → `dist/admin/*`,
   `dist/public/js/sc-runtime.js` + `dist/public/js/sc-landing.js` +
   `dist/public/js/sc-recs.js` + `dist/public/js/sc-stock-alert.js` — FIVE
   chained single-entry IIFE passes (`admin` → `runtime` → `landing` →
   `recs` → `stockalert`, PRO-2391 / PRO-3835 / CON-360)
   followed by `check:bundle-scope`, which fails the build if any bundle is not
   an IIFE or leaks a global (see "Every shipped bundle is an IIFE" above). If a
   bundle is missing from `dist/`, its pass didn't run. ONE command builds all
   five: the old `build:client` was a duplicate of `build:admin` (there is no
   `client` vite mode) and was removed in PRO-1949.
3. `composer run install-block-modules && composer run build` → `blocks/*/build/*`
   (the first installs `blocks/node_modules`; without it `wp-scripts` is missing).
4. Translations: run **`bash bin/build-i18n.sh`** (uses the wp-env container by
   default; set `WP_CLI_BIN=vendor/bin/wp` to run the wp-cli steps on the host
   instead, which is what CI does) to
   rebuild `languages/*.mo` + `*.json` — including the admin-bundle catalog
   `…-et-464ceaab….json` — from the committed `.po`. The plain `compile-translations`
   composer script does NOT produce the correct admin-bundle JSON (see the i18n note
   above). Skip only if no admin strings or `.po` translations changed AND the
   `*.mo`/`*.json` already on disk are current (they are gitignored, shipped from disk).
5. `composer install --no-dev --optimize-autoloader` (prod vendor) →
   `composer run package` → `composer install` (restore dev so tests work again).
6. VERIFY the ZIP before releasing — **`bash bin/verify-release-zip.sh
   smaily-connect.zip [expected-version]`** does every check in this step and
   exits non-zero on any failure (CI runs the same script): version string;
   required present
   (`dist/admin/admin.js`, `dist/public/js/sc-runtime.js`,
   `dist/public/js/sc-landing.js`, `dist/public/js/sc-recs.js`,
   `dist/public/js/sc-stock-alert.js`, `blocks/*/build/*`,
   `vendor/autoload.php`, `languages/*.mo`, `build-hash.txt` at the root);
   NOT present (`tests`, `docs`, any `*.ts` source, any `*.map`,
   `node_modules`, `admin/src`, dev vendor pkgs). `.zipignore`
   excludes `blocks/node_modules` (583M) — a bloated ZIP means it leaked.
   **Source maps are stripped from the ZIP (PRO-1949)** — `.zipignore` drops
   `*.map` and `composer run package` strips the then-dangling
   `//# sourceMappingURL=` trailer out of the staged bundles — with `perl -ni`,
   not `sed -i`, which fails on macOS (BSD sed, CON-171; the same trap as
   `bin/build-i18n.sh`) — so the check is
   two-part: no `*.map` entries AND no trailer left in the shipped JS
   (`unzip -p … smaily-connect/dist/admin/admin.js | grep -c sourceMappingURL`
   ⇒ 0 — the entries sit under `smaily-connect/`; without that prefix unzip
   matches nothing and the count is 0 whatever the bundle holds). Local
   builds still emit maps — nothing about debugging changes, only the ZIP.
   **Run it from the repo root**: from another directory its bundle-scope step cannot load jsdom from the repo's
   `node_modules` and reports "a shipped bundle is not an IIFE or leaks
   globals" with no FAIL line above it — a false alarm (seen 2026-10-06 on the
   3.16.1 asset; the same ZIP passed from the repo root). In a fresh worktree
   run `npm ci` first, for the same reason (jsdom). Then run Plugin Check on
   the same ZIP as "Running PCP" describes (unzip to `smaily-connect-pkg`,
   `--slug=smaily-connect --exclude-directories=vendor`, remove the copy and
   the copied ZIP after); with Plugin Check 2.2.0 the expected result is 0
   ERRORS / 17 WARNINGS (since CON-314).
7. **Release it — merge the bump, tag, let CI build, then publish to wordpress.org.**
   a. Land the bump commit on `main` of `sendsmaily/smaily-wordpress-plugin`
      through a PR (topic branch → PR → squash merge; see "Changes reach `main`
      through pull requests") — `main` refuses a direct push. Tag only after
      the merge, so `--target main` points at the bump.
   b. `gh release create 3.11.2 --repo sendsmaily/smaily-wordpress-plugin
      --target main --title "…" --notes-file …` — **NO local ZIP argument**:
      the workflow attaches the asset. **Tag convention: the PLAIN version, no
      `v` prefix** (`3.11.2` — that is what `release.sh` builds its download URL
      from and what the repo's history uses; the workflow tolerates a leading
      `v`, don't rely on it). A NORMAL release, no `--prerelease`.
   c. `release.yml` builds admin + both storefront bundles + blocks +
      translations + a `--no-dev` vendor tree, runs `bin/verify-release-zip.sh`
      and attaches `smaily-connect.zip`. A tag that doesn't match the plugin
      header version fails the run **before** anything is uploaded. Wait for the
      run (`gh run watch`); optionally download the asset and re-check it with
      `bash bin/verify-release-zip.sh smaily-connect.zip <version>`.
      `composer install --no-dev` sometimes leaves an empty `vendor/bin/`
      (the 3.29.0 run failed once on `FAIL shipped vendor/bin`);
      `.zipignore` now excludes it. A run that fails on it once is re-run,
      not re-tagged.
   d. `./release.sh -u sendsmaily` — pushes that asset to the wordpress.org SVN.
      **One-way door:** it reaches every install; it is Erkki's to run.
      It runs in a SEPARATE clone (never this working tree) and does a
      `git checkout <tag>` in the clone the script itself lives in
      (`GIT_REPO_PATH` = its own dir) **without fetching first**. So in that
      clone, before running it: `git remote -v` (must be
      `sendsmaily/smaily-wordpress-plugin` — the archived fork is a stale
      leftover there; `git remote set-url origin …` if it is) and
      `git fetch origin --tags`. Skip that and it dies with
      `pathspec '<tag>' did not match`, which is harmless — it stops before
      copying anything into SVN, so a re-run after the fetch is safe.
      On Erkki's Mac that separate clone is `~/smaily-release` (remote
      already `sendsmaily`; it needs `git fetch origin --tags` before each run).
      Confirm the publish afterwards via
      `https://api.wordpress.org/plugins/info/1.0/smaily-connect.json` →
      `version`.
   To dry-run the builder without touching a release:
   `gh workflow run release.yml --repo sendsmaily/smaily-wordpress-plugin --ref
   main` — on `workflow_dispatch` the verified ZIP is uploaded as a workflow
   ARTIFACT (`gh run download <id>`), never as a release asset.

**HISTORY — the fork flow (for reading old releases, not for cutting new ones).**
Releases up to and including v3.11.1 were cut on
`erkkimarkus/smaily-wordpress-plugin` with a **`v`-prefixed** tag
(`gh release create v3.3.2 smaily-connect.zip --repo erkkimarkus/… --target main`),
a locally built ZIP uploaded by hand, and a mandatory `--repo` because `gh`
defaulted to the sendsmaily remote we had no write access to. Older beta tags
add an `-rc.<N>` suffix + `--prerelease`. Do NOT copy any of this for a new
release; the fork's pre-PRO-2277 release runs are all red (the old broken
workflow, not a signal about those releases).

### CI "Lint and test the codebase" — what each job runs (green since 2026-09-29)
`lint_and_test.yml` runs on every PR and every push to `main`, in four jobs:
- **PHP 8.0–8.3** (matrix): `composer validate`, PHPCS, PHPStan, then
  `vendor/bin/phpunit --testsuite=unit` — the unit suite only (PRO-1708, PR
  #141). Bare `phpunit` would also run the Integration suite, which errors on a
  runner with no WordPress; that is what kept these jobs red from before the
  catalog-correctness work (e.g. e22a26b, 2026-06-12) until 2026-09-29.
- **Admin bundle**: typecheck, ESLint, vitest + coverage, Vite build, dist
  artefacts, the 75 KB gzip budget for `admin.js` (since the after-CON-314
  tidy-up; it was 250 KB while the bundle carried React — ~62 KB without it,
  so a bundled React coming back fails the job).
- **Integration suite (wp-env, legacy|hpos order storage)** — two legs since
  PRO-3435: builds the admin bundle + build-hash, installs
  and builds the Gutenberg block workspaces (PRO-3428, PR #142 — without the
  block build the landing-page render tests fail), starts wp-env, activates the
  plugin, switches WooCommerce order storage to the leg's value (a fresh env
  starts legacy), runs `composer run test:integration` — the real WP + WC
  suite (313 tests on 2026-09-29; 408 on each leg on 2026-10-08) — which
  refuses to run on the wrong storage (see "Order
  storage: CI runs the integration suite on BOTH legacy and HPOS").
  **A third leg since CON-302, "Integration suite (wp-env, legacy order
  storage, oldest WordPress + WooCommerce)"**, runs the same suite on the
  oldest stack the plugin header supports: WordPress 6.6.11, WooCommerce
  6.9.4, PHP 8.0 (the last patch of "Requires at least" 6.6 / "WC requires
  at least" 6.9, and "Requires PHP"), plus Polylang 3.8.11 (3.9 needs WP
  6.8). The job writes a `.wp-env.override.json` before `wp-env start` and
  skips the storage switch (WC 6.9 has no `wp wc hpos` command and only
  legacy storage). **Raising a floor in the plugin header or `readme.txt`
  means moving this leg's pins in the same commit.** The two newest legs
  keep their check names. A test written against the newest WooCommerce can
  fail there on an API that came later — two found on the first run: WC 6.9
  creates every coupon `publish` whatever `WC_Coupon::set_status()` says (set
  the status with `wp_update_post()` after the save), and its `WC_Discounts`
  does not check a coupon's allowed emails (the checkout does, through
  `WC_Cart::is_coupon_emails_allowed()`, which every supported release has).
- **Gutenberg blocks**: lint + test.

All four jobs (every matrix leg) are expected GREEN. A red job now means something broke — read
it as a real failure of your change (or of `main`), not as background noise;
the old "don't read red as 'I broke something'" advice is retired. The local
gates still run before you open a PR:
`npm run ci:strict` (unit + static + JS) and
`sg docker -c "composer run test:integration"` (real WP+WC via wp-env).

**Runner image: every job of every workflow (`lint_and_test.yml`,
`release.yml`, `contract-staleness.yml`) runs on the explicit `ubuntu-26.04`
label, never `ubuntu-latest`** (PRO-3982, 2026-10-08). GitHub moves
`ubuntu-latest` from 24.04 to 26.04 between 2026-10-19 and 2026-11-19
(actions/runner-images#14748); an explicit label means that switch, and any
later one, never lands on us unannounced — a release day included. The label
comes from the runner-images README, and before the switch the PR checks and a
`release.yml` dispatch ran green on it (PR #205). A new job gets the same
label. If an image update breaks a job and the fix is not quick, pin that
job to `ubuntu-24.04` (still supported) and file the break as its own issue;
moving to a newer image is a deliberate change with its own green run.

**WP-CLI 3 keeps PHP's 128M memory limit — `.wp-env.json` sets
`WP_MEMORY_LIMIT` 256M (2026-12-08).** wp-env builds its cli containers
`FROM wordpress:cli-php<version>`, unpinned; the image rebuilt on 2026-12-08
ships WP-CLI 3.0.1, which no longer forces `memory_limit=-1` (wp-cli#6207).
The two newest legs then died at the first `wp wc hpos status` with "Allowed
memory size of 134217728 bytes exhausted": under WP-CLI that command peaks at
~121 MB with WP 7.1 + WooCommerce 10.7 alone, ~126 MB with this plugin's dev
vendor tree (the plugin adds ~5 MB; a front-page render is ~77 → ~81 MB, far
from the limit). WordPress raises `memory_limit` to `WP_MEMORY_LIMIT` while it
loads, in every PHP process of the env, so the one config line covers every
`wp` command in CI and on the dev site; the suite itself already runs with
`php -d memory_limit=512M`. The oldest leg's `cli-php8.0` image still carries
WP-CLI 2.x. A local env picks up the newer image only after `wp-env start
--update`.

### Browse beacon ships as `sc-runtime.js` + `/relay` — NOT "beacon" (ad-block lists)
The storefront beacon's two browser-visible names are deliberately neutral: the
script is `dist/public/js/sc-runtime.js` (vite entry key `public/js/sc-runtime`,
source file still `public/js/beacon.ts`) and the proxy route is
`/wp-json/smaily-connect/v1/relay` (`BeaconEndpoint::ROUTE`). The word **"beacon"**
is on EasyPrivacy ad-block filter lists and was blocked for real pilot users (the
POST 404'd until the ad-blocker was disabled — F3-41). Do NOT rename these back to
"beacon", and don't introduce new browser-facing tracker-keyword names (track,
collect, analytics, pixel, telemetry…). Internal names (the `StorefrontBeacon` /
`BeaconEndpoint` classes, `beacon.ts`/`beacon-core.ts`, `window.smailyConnectBeacon`,
the `beaconUrl` config key) keep "beacon" on purpose — they're not browser-visible,
so renaming them is churn for no benefit. Whether a blocker still catches `/relay` is
a **manual browser check** (200 with the blocker on); the integration test only proves
the server dispatches `/relay`.

**There are TWO storefront bundles, and never both on one page (PRO-1767).**
`sc-runtime.js` is the full browse runtime (loaded on the `is_enabled()` gate:
connected + browse toggle + WC). `dist/public/js/sc-landing.js` (vite entry key
`public/js/sc-landing`, source `public/js/landing.ts`) is the attribution-ONLY
writer, loaded when the store is connected but the runtime is NOT
(`StorefrontBeacon::is_attribution_only_enabled()` — LandingCapture's gate, incl.
the `smaily_connect_capture_attribution` master switch, not the beacon's). It
exists because a browse-off store behind a full-page cache had NO attribution
writer at all: the cached response never runs PHP, so `LandingCapture` is blind.
Two facts that must stay true when you touch it:
- **Both bundles import `public/js/lib/attribution.ts`** (the one capture
  implementation, incl. the PRO-1710 UUID check) — so they are built in
  **SEPARATE vite passes** (`--mode runtime` / `--mode landing`, chained from
  every `build*` npm script). In ONE pass Rollup hoists the shared module into
  `dist/shared/attribution-<hash>.js` and BOTH bundles get a top-level `import`
  — neither then loads as the classic `<script>` `StorefrontBeacon` enqueues
  (verified 2026-08-05; that would silently break browse tracking too). Since
  PRO-2391 EVERY entry has its own pass anyway (IIFE output needs it — see
  "Every shipped bundle is an IIFE" above); a new storefront entry gets its
  own `--mode`.
- **The tiny bundle stays tiny** (~1.9 kB minified since CON-250): URL params →
  the store's `/land` route (cookies only on its failure) → strip. No engine
  transport, no consent surface, no session cookie, no `/relay` URL in its boot
  blob (`window.smailyConnectLanding` carries cookie names / param names / TTLs
  and the `landUrl`, nothing else) — that minimalism is why it can load
  consent-independently.

### Every shipped bundle is an IIFE — never `es` output for a classic `<script>` (PRO-2391)
`admin.js`, `sc-runtime.js`, `sc-landing.js`, `sc-recs.js` and
`sc-stock-alert.js` are all enqueued as CLASSIC scripts, so each is built in
its OWN Vite pass (`--mode admin` default, `--mode runtime`, `--mode landing`,
`--mode recs`, `--mode stockalert`; `npm run build:admin` chains all five)
with `output.format: 'iife'` — Rollup allows `iife` only for a single-entry
build. The scar (MiuMjau, 2026-09-08): the admin + runtime entries shared one
pass, which forces `es` output = NO wrapper, so the minified top-level
`const m=…,_=/^vt_…/` in `sc-runtime.js` became global LEXICAL bindings. A
top-level `const` in a classic script SHADOWS the same-named `window` property
for every script loaded after it — Underscore still set `window._`, but the
bare `_` that `wp-util` reads resolved to our RegExp (`_.memoize is not a
function`), WooCommerce's variation form depends on wp-util, and every variable
product became unsellable; deactivating the plugin "fixed" it. The bundle had
been byte-identical since 3.11.1 — the bug waits for the right neighbour
(browse tracking on + a variable-product page), so "nothing changed in the
bundle" is not evidence it isn't ours. Rules:
- **Do not put a second entry into an existing pass** — a new bundle gets its
  own `--mode` and its own line in `build:admin` + `check:bundle-scope`.
- **`cssCodeSplit: false` stays** — with a non-ES format Vite would otherwise
  inject the admin CSS from JS instead of emitting `dist/admin/admin.css`,
  which `admin/wizard.php` enqueues as a file.
- **The proof is `bin/check-bundle-scope.sh`** (runs after every build and
  inside `bin/verify-release-zip.sh`): it loads the built file in a jsdom
  window and asks a SECOND script in that context for `typeof _` (+ `$`,
  `jQuery`, `wp`, `wc`, `lodash`, every single-letter name) and diffs the
  window's own properties. Don't weaken it to a static "starts with
  `(function(`" check; a wrapper string round `es` output still leaks a shared
  chunk. If it fails, the config regressed — fix the build, never the check.
- **Merchant-side mitigation** while a broken build is live: browse tracking
  OFF (the runtime bundle then doesn't load; the attribution-only bundle keeps
  attribution working).
- **The admin bundle reads React from WordPress core (CON-314)** — it does not
  carry a copy. The admin pass makes `react`, `react-dom`, `react-dom/client`
  and `react/jsx-runtime` externals mapped to `window.React` /
  `window.ReactDOM` / `window.ReactJSXRuntime`, and `admin/wizard.php`
  enqueues it after the core handles `react`, `react-dom`,
  `react-jsx-runtime` (all on WordPress 6.6+, pinned by
  `AdminBundleReactTest` on every CI leg). `check-bundle-scope.sh` hands the
  admin bundle those globals and fails it if React is inlined again. Two
  consequences: an import from another React path is bundled into
  admin.js — only what a core handle provides can be an external; and
  **where `SCRIPT_DEBUG` is on
  (the dev wp-env, `.wp-env.json`) WordPress serves React's DEVELOPMENT
  build, so `<StrictMode>` mounts, unmounts and mounts every component once**
  — the bundled copy was always the production build, so this never ran
  before. A ref set to `false` in an effect cleanup must be set back to
  `true` in that effect's body (`useWorkflows`, `useBackfillProgress`); test
  such a hook with `renderHook(…, { wrapper: StrictMode })`. Under
  StrictMode a component's first fetch runs twice, so a mock queued with
  `mockResolvedValueOnce` is used up by the discarded mount — answer by
  state with `mockImplementation` (`EngineAutomationsSection.test.tsx`,
  CON-455). To see what a merchant site runs, compare with core's
  `*.min.js` React.

### Browse consent is fail-closed on the WP Consent API — needs the `wp-consent-api` plugin, NOT vendor code (F3-50)
The beacon (`beacon-core.ts` `detectConsent`) and the recommendations fetch
(`recs-core.ts`) send ONLY on an explicit yes (PRO-3849): the JS `consentOverride` hatch
decides when present (beacon only); else consent = the WP Consent API consent cookie
`<prefix>_<category>` (prefix from the API, default `wp_consent`) is exactly `allow` AND
`window.wp_has_consent(category) === true` (category `marketing` via the
`smaily_connect_beacon_consent_category` PHP filter); else fail-closed. One helper per
side, never a second copy: `public/js/lib/marketing-consent.ts` (both bundles) and
`Support\MarketingConsent` (server — the guest visitor token). `wp_has_consent()` alone is
NOT a yes (it is true when no consent type is set and in opt-out regions), and the consent
TYPE is no server signal (CookieYes sets it only in the browser). No signal ⇒
**0 events, no error** — indistinguishable from "feature off".
`window.wp_has_consent` is defined by the free **"WP Consent API" plugin** (`wp-consent-api`),
which CMPs register consent INTO — **CookieYes, Complianz, Real Cookie Banner all support it**
(CookieYes maps its `Advertisement` category → WP Consent API `marketing`). **The MiuMjau
0-events bug (2026-07-03) was the companion plugin simply not being installed** (`typeof
window.wp_has_consent === 'undefined'` live) — NOT a CookieYes incompatibility. **Do NOT write
per-vendor consent code** (3.3.1 shipped a CookieYes cookie-parser on the wrong assumption
"CookieYes can't do the API"; reverted in 3.3.2). The standard covers every compliant CMP; a
bespoke adapter is justified ONLY for a dominant CMP that won't adopt the API — not the long
tail. The fix is a config install (the merchant adds `wp-consent-api`) surfaced by
`NotificationManager::needs_consent_api_notice` (browse on + connected + no `wp_has_consent`
→ a dismissible admin notice pointing to the plugin). When a pilot reports "browse = 0
events", first live-probe `typeof window.wp_has_consent` in the real storefront console
(the server-side live-walk can't see this — browser consent resolution is the documented
uncovered gap); if undefined, the fix is installing `wp-consent-api`, not plugin code. NB:
there is **no** `smaily_connect_beacon_consent` PHP filter (only the JS `consentOverride` +
`smaily_connect_beacon_consent_category`).

### Browse browser-timing is NOT live-walk-covered (manual pilot check)
Browse (3.4) is client-originated telemetry, so unlike catalog/customers/orders
the live-walk (`bin/walk-3.4-browse.cjs`) proves only the server side:
proxy→engine §6 + the abuse filter + the engine accepting all 9 event types.
The **browser MOMENT** a page-view fires — `checkout_start` on the checkout
page, `checkout_complete` on order-received, `product_view` on a product page —
is NOT observable from a server-side proxy walk. Coverage is split:
- engine accepts the types → live-walk (9-types check);
- JS maps `pageType` → event → vitest (`beacon-core.test.ts`);
- PHP picks the `pageType` from WC conditional tags (`StorefrontBeacon::
  page_context`) → only the `other` default is integration-tested. The harness
  is plain `TestCase` (no `WP_UnitTestCase`/`go_to()`), so `is_checkout()` /
  `is_product()` can't be driven to exercise the branches — writing a test that
  faked them would prove nothing. The conditional-tag branching is trivial; the
  real "does it fire on the right page" check is **manual pilot verification**
  (or a future Chromium E2E — not built, YAGNI, low risk). What IS unit-tested
  (PRO-1445), split out on purpose: once on the product page, the product→`sku`
  RESOLUTION doesn't touch any conditional tag — `page_context()` delegates it
  to `StorefrontBeacon::product_context( \WC_Product $product )`, which
  `tests/Unit/Integrations/WooCommerce/StorefrontBeaconTest.php` calls directly
  with a fake `WC_Product` carrying a merchant SKU that looks nothing like the
  canonical key, asserting the result is always `woo-{id}` (SkuResolver,
  PRO-1224) — the exact class of bug PRO-1390 shipped (a browse surface reading
  the merchant SKU instead of the resolver). The untested part stays only "am I
  on a product page", not "what key does that page report".

Do NOT claim the live-walk validates checkout/page-view timing — it validates
the engine contract, not the browser render moment.

### Rec attribution capture is SERVER-SIDE (LandingCapture) — separate from the browse beacon
`Integrations\WooCommerce\LandingCapture` (F3-46) captures the recommendation
attribution params an email rec link carries (`smaily_rec`/`smaily_vt`/`smaily_ctx`,
or `utm_content` guarded by `utm_source=smaily`) into the first-party cookies the
checkout already stamps onto the order — on `template_redirect`, **ungated by the
browse beacon's toggle/consent/ad-block path**. This is the missing piece behind the
pilot's "374 orders / 0 `smaily_rec_id`": the cookie producer used to be JS-only
(`StorefrontBeacon`/`captureUrlParams`), which never ran with browse-tracking off.
Two things that must stay true:
- **It writes the SAME cookies `HookHandler::save_attribution_cookies_to_order()`
  reads** (`smaily_rec_id`/`smaily_rec_uid`/`smaily_rec_ctx`, names+TTLs from the
  engine config — the contract §"Cookie names", NOT the brief's `smre_*`/90d). Do not
  rename to a parallel cookie set; the whole point is zero downstream change.
- **Attribution capture is consent-UNgated (Erkki, F3-46)** — first-party functional
  signal, gated only on `is_connected()` + the `smaily_connect_capture_attribution`
  filter. Browse telemetry (Layer 2) stays consent-gated (StorefrontBeacon). Don't
  fold attribution back behind the browse consent gate.
- **`headers_already_sent()` is a test seam** — PHPUnit's own progress output makes the
  bare `headers_sent()` true mid-suite, so both the unit and integration tests override
  it; never inline `headers_sent()` back or the write-path tests can't run.
- **The browser capture has the SERVER set the cookies: `POST /land` (CON-250).**
  Safari keeps a cookie page JavaScript sets for 7 days at most (24 h after a tracking
  link), so both storefront scripts (`attribution.ts`) post the checked values to
  `/wp-json/smaily-connect/v1/land` (`REST\LandEndpoint`, boot-blob key `landUrl`) and
  write the cookies themselves only when it fails. The route calls
  `LandingCapture::store()` — the same `resolve()` rules, names, lifetimes and gates as
  the landing request; never give it a second rule set. It reads the form body under the
  link's DEFAULT field names (`smaily_rec`/`smaily_vt`/`smaily_ctx`), whatever the engine
  config calls the URL params. Guards: 404 disconnected, `RequestThrottle` 30/min per
  `REMOTE_ADDR` (never a forwarding header), 403 + no cookie unless `Sec-Fetch-Site:
  same-origin` (a missing header is refused too — the script's fallback covers it), 400
  when nothing has its shape, `Cache-Control: no-store, private` always. Neutral name —
  no tracker word (F3-41). Consent-ungated like the rest of attribution (F3-46). A
  real `Set-Cookie` cannot be seen in PHPUnit (headers already sent), so the tests use a
  recorder `LandingCapture`.

The click→land→buy→attribute round-trip (does the cookie set on a real landing, does a
test purchase carry `smaily_rec_id`, does the engine credit it via path-1) is a **manual
pilot check** — like browse timing, the server path is unit+integration-proven but the
browser moment isn't live-walk-coverable.

### Storefront recommendations load AFTER the page, through a store route — never on the render (PRO-3835)
The `smaily/recommendations` block + `[smaily_recommendations]` shortcode
(contract §15) print `StorefrontRecommendations::placeholder()`: one empty
`[data-smaily-connect-recs]` container, the SAME for every visitor, and they
enqueue `dist/public/js/sc-recs.js` (source `public/js/recs.ts` +
`recs-core.ts`, boot blob `window.smailyConnectRecs = {url, consent}`). Never
put an engine call or per-shopper data back into the render — the pilot runs
behind a full-page cache, and PRO-3832's `DONOTCACHEPAGE` marking is gone
because the page no longer needs it. After `load`, and only with
`wp_has_consent(<beacon category>) === true` (fail-closed), the script asks
`GET /wp-json/smaily-connect/v1/recommendations` (`REST\RecommendationsEndpoint`,
public; 404 unless `sending_allowed()`; `RequestThrottle` per-address limit
shared with `/relay`; empty answer on `Sec-Fetch-Site: cross-site|same-site`;
`Cache-Control: no-store, private` on every answer) and injects its `{html}`
(cards built and escaped by `StorefrontRecommendations::cards()`). Who is asked
about comes from SERVER state only: the WP user id from the `logged_in` cookie
(validated directly — no REST nonce, it would be cached), else — only with the
guest's marketing consent, checked on the server too (PRO-3857) — the
visitor token from the `tracking_cookie_name` cookie (`smaily_rec_uid`), else
nobody (no engine call); never a value from the request. An opted-out
logged-in shopper is never asked about, not by the token either. The client is
`Bootstrap::storefront_recommendations()` → `rec_client( 1, 10 )`: one attempt,
10 s (§15 v1.10.0's ceiling for a background request), no Retry-After sleep —
never plain `rec_client()`. Cache: tenant +
md5(type|id), one hour, empty answers included; a FAILED call (error,
timeout, 4xx/5xx) is cached as empty for 10 minutes (`FAILURE_CACHE_TTL`), so
an engine that cannot answer gets one call per shopper per 10 minutes.
**The cards' look and button (CON-449):** `placeholder()` also enqueues
`public/css/smaily-connect-recommendations.css` (static, committed, in
`verify-release-zip.sh`'s required list) — every selector inside `:where()`
under `.smaily-connect-recommendations`, so a theme rule always wins; keep
new rules there. The button of a product WooCommerce adds straight from a
list links to the CART page with `add-to-cart=<id>` + the card's
`smaily_rec`/`smaily_ctx`; never give it WooCommerce's `ajax_add_to_cart` /
`add_to_cart_button` classes or `data-product_id` — a script then adds it in
the background and the attribution is lost. LandingCapture therefore also
captures on `woocommerce_add_to_cart` (WooCommerce's redirect-after-add exits
on `wp_loaded`, before `template_redirect`), once per request.
**Guest wire shape (contract v1.10.0):** `smaily_visitor_token` IN PLACE OF
`customer_external_id` (`Client::visitor_recommendations()`, mock
`storefront_visitor_slots`) — never both; with both the engine uses the
customer id and ignores the token. Not `visitor_token`: that was this change's
first guess, corrected by the sync — the CC-8 lesson again.
**Context cookie rule (v1.9.0):** a landing with a valid `smaily_rec` and no
valid `smaily_ctx` CLEARS `smaily_rec_ctx` — in BOTH writers
(`LandingCapture::resolve()` returns `''` for the context slot = delete;
`attribution.ts` writes it with `Max-Age=0`). A `smaily_ctx` on a landing
that writes no rec id (none, or a refused one) leaves `smaily_rec_ctx` as it
is (PRO-4049). The `utm_content` fallback never clears, but it does take a
`smaily_ctx` on the same link (the server writer only — `attribution.ts` has
no `utm_content` fallback). Change one writer, change the other in the same
commit.

**Visitor-token sources (PRO-3857, security audit M1/L2/L3).** Two shape checks,
never merged: a LINK (`?smaily_vt=`) takes only the engine's `vt_` token —
`AttributionShape::is_engine_visitor_token()` in `LandingCapture::resolve()`,
`VISITOR_TOKEN_PATTERN` in `attribution.ts`; the cookie read, the order meta and
the send paths take `vt_` or the store's `vs_` (`is_visitor_token()`). A `vs_`
in a link is one its sender chose, and the engine binds it to the victim at
their next guest order. A `vs_` value rides an order
(`save_attribution_cookies_to_order()`) and the route passes a guest's token on
only with `MarketingConsent::given()` (both have a `marketing_consent_given()`
test seam); `/relay` and the login merge apply the same rule (PRO-3860);
`vt_` on an order stays consent-ungated (F3-46). An engine
timeout/network failure/5xx on §15 sets `StorefrontRecommendations::PAUSE_KEY`
for `PAUSE_TTL` (2 min): every shopper's cache miss answers empty with no call;
an answer or a 4xx never pauses. An integration test that trips it must
`delete_transient()` it (EnvScrub does not sweep transients).
**The logged-in shopper's Smaily consent read pauses too (CON-63):** the
cards' `identity()` and the relay's `attach_logged_in_identity()` ask
`ProfilingConsent::may_profile_on_storefront()`, and My Account's
`known_preference()` reads the same way: a daily-cache miss reads Smaily with
`STOREFRONT_READ_TIMEOUT_SECONDS` (3 s), and a timeout, network failure or
5xx sets `smly_profiling_paused_<account key>` for `READ_PAUSE_TTL` (2 min) —
no storefront read of that account then, consent not given (no cards; the
relay forwards the events anonymous, never drops them), nothing stored for
the failure. Every other `may_profile()` caller (the login merge's background
action) keeps the client's 30 s read; don't route one through the storefront
read without deciding it. EnvScrub sweeps that prefix.

**Who creates a `vs_` token — two places, one issuer (CON-251).** Only
`LandingCapture::issue_visitor_token()` makes one (server `Set-Cookie`, the
engine config's `tracking_cookie_name` / `cookie_ttl_days`), and only when the
browser has no token in either shape and `MarketingConsent::given()`: a guest's
checkout (`GuestVisitorToken`, PRO-3845) and a login (`IdentityHookHandler::
on_login()`, contract §7 v1.22.0 — never in cron / WP-CLI, never for a contact
who objected to profiling). An existing token is never replaced — with consent a login
writes it again, same value, fresh lifetime (`LandingCapture::
renew_visitor_token()`, `vt_` too; Erkki 2026-11-02) — and logout
leaves the cookie on purpose (Erkki, 2026-11-02 — the shared-browser trade-off
is in DECISIONS "CON-251"): nothing may clear it on `wp_logout`. Every login
that carries a token calls the merge ONCE (each merge renews the token's 14
months); the `_smaily_rec_merged_anon_sid` dedup only drops the already-merged
session from the body — don't turn it back into a skip, and don't add a merge
per request. `IdentityHookHandler` takes the `LandingCapture` as its fourth
constructor argument, so a test passes a cookie recorder.

**The login request never calls Campaign Intelligence (CON-268).** `on_login()`
sets or renews the cookie and queues ONE Action Scheduler action
(`RecEngine\LoginMerge`, hook `smly_rec_login_merge`, group
`smaily-rec-login-merge` in `Deactivation::AS_GROUPS`; args user id + token +
anon session + consent + attempt — never the email). The action sends §4 (the
customer, only with the login's marketing consent — contract v1.23.0 §4 group
(c), so `CustomerScope` is not asked) and then §7; a `404 customer_not_found`
after a §4 200 is retried once, at once; no answer / 429 / 5xx queues the action
again (60 s, then 300 s, three runs in all); any other 4xx ends it. Its client is
`rec_client( 1, LoginMerge::TIMEOUT_SECONDS )`. The login's profiling gate is
`ProfilingConsent::known_opt_out()` (stored state only — `may_profile()` can call
Smaily and §10); the action runs `may_profile()`. Don't move an engine call back
into `on_login()`. **Integration-test trap:** a test that logs in must run the
queued action before it asserts on the mock (`Support\LoginMergeQueue::run_due()`,
which goes through AS's own runner) and clear the group in tearDown
(`LoginMergeQueue::forget()`); the mock's `request_paths()` shows the order and
`set_merge_requires_customer( true )` plays the live 404 rule.
**The personal-data eraser cancels the user's waiting login jobs (CON-275)** —
`LoginMerge::forget_user()`, called beside the PRO-3906 queue drop before the
§9 delete (an erasure keeps the WP user, so the job would send the customer
again). A new AS job that carries a user must be cancelled by the eraser too.

### "Notify me when it's back" — one rule class, an answer that never differs for a guest (CON-360)
Contract §6c, engine-connected stores only (the no-engine fallback is
CON-515). `Smaily\RecEngine\StockAlerts` holds every rule — the switch
(`smly_plus_rec_stock_alerts`, default off), the §12 `back_in_stock` gate
(`live()`, 15-minute cache, a failed read hides the button), which product
may be asked about, who may ask (`user_newsletter` = 1 AND `CustomerScope`)
and the queue items; the storefront (`StockAlertButton`), the public route
(`REST\StockAlertEndpoint`, `/stock-alert`) and My Account
(`StockAlertAccount`) ask it, never a rule of their own. Rules a change keeps:
- **The page HTML is the same for every visitor** — an empty container on the
  stock line (`woocommerce_get_stock_html`) or the block/shortcode slot;
  `sc-stock-alert.js` (its own `--mode stockalert` pass) fills it from the
  route after `load`. Never put the shopper's state into the render.
- **A guest gets one answer for every outcome** — `StockAlertEndpoint::
  neutral()`, status 200, after the queue write, before the engine. A new
  guest refusal returns it too; the engine's `skipped_items[].reason` stays in
  the debug log (counts only). A new limit goes through `over_limit()`, which
  logs the limit's name once per window — never an address or an IP.
  Identity of a logged-in shopper comes from the `logged_in` cookie only.
- **A guest's address lives only in its queue row** — `StockAlertFlusher`
  deletes finished `stock_alert.guest_request` rows after every flush
  (`IngestQueue::delete_finished()`); the Event Log hides its payload and sent
  copy; its entity id is `PrivacyRequests::anonymous_id()` so the eraser finds
  it. A guest row that could not be sent goes after a day in any status — the
  janitor's one status-blind rule, `pending` included (3.30.0 audit L1). A
  throttle counter is named by `md5( wp_hash( address ) )`.
- **Requests and cancels go in order** — one flusher drains the three event
  types together and sends nothing while one is parked (`has_parked()`). The
  `sku` is built at send time from the product id (SkuResolver), never stored.
- **The store's copy follows the engine** — `smly_rec_stock_alert` (migration
  014): a skipped or refused logged-in request deletes its row; the janitor
  expires/deletes (90/30 days, behind `Migrator::schema_ready()`); the
  privacy exporter and eraser cover it. A product's stock-status change to
  orderable closes its open rows as `restocked` and sends nothing (CON-516).
**Integration-test trap:** the §12 cache, the 404 mark and the route's
counters are transients EnvScrub does not sweep, and the counters outlive a
run — `RecEngineStockAlertsTest::forget_transients()`. The mock catalogue has
no `back_in_stock`: `set_automation_setup( 'back_in_stock', … )` adds it to
§12 `setup[]`.
**Without the engine the store sends the email itself (CON-515).** The
branch is `RecEngineSettings::is_connected()` — never `sending_allowed()`,
so a refused engine never restarts the store's own emails — asked inside
`StockAlerts` (`own()`), never at a call site. Not connected: `enabled()`
is the own switch `smly_plus_stock_alert_own` ('1'/'') + a Smaily
marketing account + a workflow mapped for trigger `stock_alert` (local
reads, no remote call); `may_ask()` is `user_newsletter` = 1 + a workflow
for the shopper's language, no `CustomerScope`; `request()`/`cancel()` touch
only the store's copy. A restock with the switch on
schedules ONE `smly_plus_stock_alert_restock` action per product (group in
`Deactivation::AS_GROUPS`) — never a send in the save or checkout request;
`on_restock()` closes each request with `close_one_restocked()` and only
that call queues its `automation.stock_alert` row (Smaily queue, main
Flusher) — at most `StockAlertHandOver::PASS_LIMIT` (500) requests a run,
signed-in first, a full pass queuing the next as a new job inside the lock
(3.33.0 audit CQ L1); a new reader of a product's open requests passes a
limit (`open_for_product( $id, $limit )`). The Flusher re-checks the product (`StockAlertEmail::product()`),
a purchase since the request (`bought_since()`), then the stricter
`AutomationConsent::subscribed_refusal()` — a new subscribed-only email
asks it, never `refusal()`; a consent refusal deletes the request. The
email's product fields come from `CartPayloadBuilder::product_slot()` as
slot 1 — reuse it, never a copy of the cart's field logic.
**Integration-test trap:** a restock in a test schedules a real AS action
— run it with `do_action( StockAlertEmail::RESTOCK_HOOK, $id )` and
unschedule the group in tearDown (`OwnStockAlertsTest`).
**A guest without the engine (CON-515 PR 2):** the guest sees the form;
`request_guest()` queues `stock_alert.own_guest_request` in the SMAILY
queue (entity `PrivacyRequests::anonymous_id()`, the address in `email` so
the row gets a contact key the eraser finds) only when a workflow takes the
page's language — `DetectorFactory::storefront_language()`, read while the
page renders, sent in `window.smailyConnectStockAlert.language` and posted
with the form (the cart tracker reads the same helper; never read the
language in the REST request). The main Flusher keeps it in
`smly_plus_stock_alert_guest` (migration 017, `StockAlertGuests`, keyed by
the salt-free `EventQueue::contact_key()` — never a salted hash: the address
sits beside it in clear, 3.33.0 audit L1) only on `subscribed_refusal()` = ''
and deletes the
finished queue rows after a flush that took one (`EventQueue::delete_finished()`);
the janitor deletes one after a day in any status. Restock queues the guest's
email row with `guest_request_id` (`StockAlertEmail::for_guest()`),
`bought_since()` matches a guest's orders by `billing_email`, and the guest
row is deleted once its email row is done. Retention: open → `expired` after
90 days, deleted 30 days after closing (`prune()` of
`AbstractStockAlertTable`, the signed-in table's rule too; janitor, through
`StockAlertGuests::when_ready()`). The exporter/eraser cover the table with
CON-529's rule (unreadable → export error, failed delete → retained). An
opt-out the sync-back records (`OptOutMemory::record()`) deletes the
address's open guest rows in the same call (3.33.0 audit L2) — a new place
that records an opt-out goes through `record()`. A new
path that reads or writes the table gets it from
`StockAlertGuests::when_ready()` (null before migration 017).
**Dev-site trap (3.33.0 audit L1):** migration 017 changed in place before
release (`address_hash` CHAR(32) → CHAR(64)); a database that ran the first
draft keeps CHAR(32), and `SchemaMigrationTest` fails on it — drop the table
and set `smly_plus_schema_version` to 16, and the next migrator run makes it
again.
**Unit-test trap:** `StockAlerts::guests()` is null in the unit suite (no
table) — a test of the guests' restock overrides it, as
`OwnStockAlertsTest`'s double does. **Integration-test trap:** the guest
route's per-address limit is 3 an hour — a test that asks again clears the
counters (`StockAlertRoute::forget_transients()`), and a flush deletes the
request row it checked, so assert on `smly_plus_stock_alert_guest`, not on
the queue (`OwnStockAlertGuestsTest`).
**Integration-test trap (#498):** `StockAlerts` memoises whether a
`stock_alert` workflow is chosen on the shared Bootstrap instance —
`Bootstrap::instance()->stock_alerts()->forget_workflow_memo()` must follow
any mapping change on it (a settings save in setUp, a test that clears the
mappings) and run again in tearDown.
**One card per email in Settings → WooCommerce (CON-530).** The button
switch `smly_plus_rec_stock_alerts` sits on the ENGINE's `back_in_stock`
card (`EngineAutomationsSection`, only while that card is open), state
`stockAlertButtonEnabled`, saved by the WooCommerce tab POST — only when
the payload carries the key, so a page loaded before the update cannot
switch it off; the Campaign Intelligence tab no longer has a card or
writes it. The store's own `stock_alert` email carries a discount code
like welcome / first order / abandoned cart (`AutomationDiscount::FIELDS`
names `stock_alert_coupon_code` / `…_expires_at`, gated by
`StockAlerts::own_switch_on()`). A transactional email never gets one
(DECISIONS "CON-530").
**Connecting hands the store's own requests to the engine once (CON-515
PR 3, `RecEngine\StockAlertHandOver`).** `RecEngineSettings::store()`
opens it (`smly_rec_stock_alert_hand_over` = `{connected_at}`) only when
the store was not connected; Disconnect deletes it. A COMPLETED products
import (`Bootstrap::on_backfill_tick()`) queues the job
`smly_rec_stock_alert_hand_over`: the open signed-in requests made before
`connected_at` go as `stock_alert.request` (`source: import`), the open
guest rows as `stock_alert.guest_request` and are deleted — at most
`PASS_LIMIT` (500) rows a job, a full pass queuing the next as a new job
and recording the last signed-in id (`handed_over_through`); a request the
queue refuses stops the pass there, so that id is always the last one
queued (3.33.0 audit CQ L2). The guests are paced: at most
`GUESTS_PER_HOUR` (400) in any hour (`guests_sent` in the marker), the next
guest pass waiting until the hour frees some — the engine skips guest
requests beyond 500 per store per hour, and the store has deleted its copy
by then (CQ L4); signed-in requests are not paced. The own switch on
turns the engine's button switch on; the marker gets `handed_over_at`.
Until then a restock still sends the store's email for the requests made
before the connection that no pass handed over —
`StockAlertHandOver::own_until()` and `handed_over_through()` are the one rule
(PHP_INT_MAX not connected, `connected_at` before the hand-over, null
after); never branch on the marker anywhere else. The restock job and the
hand-over share ONE lock (`StockAlertHandOver::lock()`, an `OptionLock` on
its own option row) and re-read the marker inside it, past the option
cache; a job that finds it taken runs again a minute later — keep a new
path that sends a store request inside that lock.
**Integration-test trap:** connecting through the setup-exchange route now
writes the marker (EnvSeed::connect() too, through `store()`), and a
completed products import queues the hand-over job — run it with
`do_action( StockAlertHandOver::HOOK )` and unschedule the
`smaily-connect-stock-alert` group in tearDown (`StockAlertHandOverTest`).
A test of the pacing moves the hand-over's clock (subclass `now()`) and
passes a small `guests_per_hour`; `ScheduledActions` schedules on the real
clock, so assert the delay (`as_next_scheduled_action()` − `time()`).

### An Elementor repeater row field needs an explicit `default` (PRO-3872)
A repeater whose `fields` are raw arrays (not `Elementor\Repeater::add_control()`)
skips the control-type default, so a new row's value is `undefined`. The editor
JSON-clones the row before it renders `title_field`, which drops the key, and a
`{{ name }}` title throws `ReferenceError: name is not defined`: "Add Item" adds
nothing, and once a broken row is saved the whole section renders blank. Give
every raw row field `'default' => ''` (or the type's empty value). A unit test
with a fake widget cannot see this; only a real editor can, and Elementor Pro is
not in wp-env.
**A title (or any template) prints a typed value with `{{ }}`, never `{{{ }}}`
(CON-344):** three braces print raw HTML, so a field name an editor typed runs
as markup in every editor's browser. `FormActionTest` pins the escaped form.

### A new Gutenberg block is a new `blocks/` workspace — touch five places
Adding `blocks/<name>/` (PRO-3788 added `recommendations`): (1) list it in
`blocks/package.json` `workspaces` and run `npm install` in `blocks/` — the
lockfile diff is just the workspace link + its package entry; (2) add it to
`bin/verify-release-zip.sh`'s `for block in …` list; (3) add its `build/` to
`bin/build-i18n.sh`'s make-pot `--exclude`; (4) require its
`smaily-integration.class.php` in `includes/smaily.class.php` and register it
in `includes/smaily-blocks.class.php`; (5) give it an `eslint.config.cjs` that
loads `../eslint.config.cjs` (and a `jest.config.cjs` loading
`../jest.config.cjs` once it has tests) — without one, `wp-scripts lint-js`
lints with its own default config (CON-56). A block with no stylesheet needs
`lint:css` = `wp-scripts lint-style --allow-empty-input`, else stylelint fails
on "no files". Copy a sibling's `.gitignore` too: the root `.gitignore` does not keep a
block's `build/` out of git, each block's own does (CON-360).

### The blocks build with `@wordpress/scripts` 37 — JSX goes through core's `react-jsx-runtime` (CON-56)
Since wp-scripts 28 the blocks compile JSX to `react/jsx-runtime`, which the
build turns into the `react-jsx-runtime` script handle (WordPress 6.6+, our
floor). The checkout opt-in block builds with WooCommerce's dependency
extraction plugin 3.1, which does not know that module and would BUNDLE
React's own runtime — a React 19 copy whose elements the site's React 18
cannot render. Its `webpack.config.js` maps the module to
`ReactJSXRuntime` / `react-jsx-runtime` by hand; keep that while the
WooCommerce plugin is on 3.x. After a block build, check every
`blocks/*/build/*.asset.php` for a handle WordPress 6.6 lacks and every
bundle for `Symbol.for("react` (an inlined React). Lint is ESLint 10 flat
config (`blocks/eslint.config.cjs` — the `.eslintrc` files are gone);
unit tests run Jest through `wp-scripts test-unit-jest` with
`blocks/jest.config.cjs` (wp-scripts' `test-unit-js` is Vitest now). The
shared lint/test tools are `blocks/package.json`'s own devDependencies, so
`npm run ci --prefix blocks` installs the workspace root too
(`--include-workspace-root`). Two placements are pinned there on purpose:
`prettier` as `wp-prettier` (npm otherwise dedupes the `npm:wp-prettier`
alias onto plain prettier, and lint then asks for unspaced parentheses) and
React 18 (else React 19 from the babel preset is hoisted and the checkout
test renders with two React copies).

### Browse events carry `smaily_visitor_token` for cold-start — NOT rec_id/email, NOT attribution (F3-49)
Browse attribution rides ORDER signals, not browse (engine-confirmed 2026-07-03): the
order's `smaily_rec_id` + email-click drive the `direct`/`exact_later`/`indirect_*`
classes; browse would at best give the soft `assisted_view`, which the engine
deprioritized. So `/relay` puts the opaque `smaily_visitor_token` on each browse event
**when the cookie is present** (omit-on-empty; since PRO-3860 read on the SERVER — see
that addendum below; `enrich()` no longer sends it) — its value is future **cold-start
personalization** (the engine
binds the browse row to the customer via the token), NOT attribution. The CLIENT still
NEVER adds `smaily_rec_id` / `smaily_ctx` / `customer_email` to browse events — deliberate
data-minimization enforced CLIENT-side (the omission is `enrich()`'s job) — that discipline
is unchanged. **Since PRO-1486 `customer_email` is ALSO enforced SERVER-side**: it is no
longer in `BeaconEndpoint::EVENT_FIELDS` at all, so a client-supplied value (spoofed
attribution, or probing another contact's opt-out state by guessing emails) is stripped
before forwarding, regardless of whether the JS ever tries to send it — see the PRO-1486
addendum below. `smaily_rec_id`/`smaily_ctx` left the whitelist in PRO-1712 and
`external_id` (the platform user id the engine binds a browse event to) in PRO-3620 — the
browser asserts no identity at all; only the visitor token and the server-side sources
below remain. Profiling
opt-out on the token path is **engine-side** (server-enforced): an opted-out contact's
browse event is never bound to a customer; the plugin's email-based `ProfilingConsent` gate
stays the first filter but can't map `visitor_token`→email (engine-issued token). Guest-browse
binds only via `identity/merge` on login (F3-27) — browse-session-only is an accepted v1
limitation. (DECISIONS F3-49.)

**PRO-1389 addendum — the one sanctioned SERVER-side exception.** `BeaconEndpoint::
attach_logged_in_identity()` (called from `handle()`, after the abuse/rate-limit filtering,
before the D6 send) resolves the current visitor server-side via
`resolve_logged_in_email()` — `wp_validate_auth_cookie( '', 'logged_in' )` against the real
`logged_in` auth cookie, **not** a page-embedded REST nonce (WP's cookie-auth REST
middleware only populates the current user with a valid `X-WP-Nonce`, which the beacon
never sends, and a page-embedded nonce breaks under full-page caching — the MiuMjau
reality, PRO-1388) — and attaches `customer_email` (contract §6) to every event in the
batch. This closes the gap `StorefrontBeacon`'s docblock used to call "a later
enhancement": `IdentityHookHandler` only merges identity on `wp_login`, so a customer who
stays logged in browsing forever previously got no identity attached at all. Consent does
NOT weaken: event existence is still gated solely by the JS marketing-consent gate;
injection additionally checks the (a).1 `ProfilingConsent` gate for the resolved email
BEFORE attaching it — an opted-out contact's event is forwarded **unchanged, still
anonymous**, never dropped (contrast with the pre-existing `filter_by_profiling()` gate,
which DROPS an event that already carries an opted-out email — that gate is never
triggered by this feature, since injection never attaches an email for an opted-out
contact in the first place). The email never reaches the JS blob or the `/relay` response —
injection is purely on the outbound engine request. (DECISIONS PRO-1389, addendum to F3-49.)

**PRO-1486 addendum — `customer_email` is now ALSO stripped server-side.** Erkki flagged
(2026-07-21, engine-confirmed via PRO-1490) that a client-supplied `customer_email` on the
`/relay` POST was previously passed straight through by `EVENT_FIELDS` with no check —
spoofable (attach an arbitrary email to anonymous browsing; probe another contact's
profiling opt-out state by guessing emails). `customer_email` is now REMOVED from
`EVENT_FIELDS`; the only surviving source is `attach_logged_in_identity()`, which runs
AFTER `validate_batch()`'s whitelist and assigns the field directly (bypassing the
whitelist). The strip is scoped to the browse-event POST handler only — see the
`EVENT_FIELDS` docblock and the DECISIONS.md PRO-1486 entry for the caveat a future
storefront-recommendations GET proxy (which would legitimately take a `customer_email`
query param) must not inherit blindly. `filter_by_profiling()`'s per-event branch for a
client-supplied email DIFFERING from the server-resolved one is gone (unreachable once the
client-supplied value is stripped) — the method keeps its loop/counter/logging shape as
defense-in-depth against a future customer_email producer that skips its own consent
check, but in the current single-producer graph it can no longer actually drop anything.

**PRO-3860 addendum — the visitor token is read on the server, a `vs_` one only with
consent.** `smaily_visitor_token` left `EVENT_FIELDS` (a body value is stripped, like
`customer_email`); `BeaconEndpoint::attach_visitor_token()` reads the cookie through
`LandingCapture::current_visitor_token()` after validation and attaches a `vt_` token
always, a store `vs_` token only with `MarketingConsent::given()` (contract §5). The
login merge (`IdentityHookHandler`, sent by its `LoginMerge` action since CON-268)
applies the same rule. Both have a `marketing_consent_given()` test seam.
(DECISIONS PRO-3860.)

**PRO-3620 addendum — the relay never holds a storefront request, and its limit is
header-proof** (Magento's PRO-3575 hardening, mirrored). (1) `Client::ingest_browse()` is
ONE attempt bounded by `Client::BROWSE_TIMEOUT_SECONDS` (3 s, the WHOLE request, connect
included — WP's `timeout` is curl's total timeout), `redirection` 0, no retry, no back-off,
no Retry-After wait — whatever `$max_attempts` the client was built with. It is the only
browse call, and `/relay` its only caller; the only other calls in that single-attempt mode
are `Client::store_uninstall()` (§16 disconnect, CON-219) and `Client::console_entry()`
(§24, the "Open Campaign Intelligence" button, CON-228) — the admin waits on both — and
`Client::history_progress()` (§25, CON-248: its own AS action must never hold up the
import's batches; the caller retries 5 minutes later) — and every
other engine call keeps the retry policy (a history import's sends are built
with `max_attempts` 1 and a 10 s timeout, `Bootstrap::import_rec_client()`,
CON-236 — the row-level retry still applies, the single-attempt mode does not;
a login's §4 + §7 calls likewise, `rec_client( 1, LoginMerge::TIMEOUT_SECONDS )`
in their own AS action, which queues itself again — CON-268)
(don't route a flusher/backfill through `ingest_browse`'s single-attempt mode, and don't
"restore" retries on it). A failure is a 502 and a lost batch — by design. (2) The rate
limit keys on `REMOTE_ADDR` only, never a forwarding header, and the per-IP counter ALWAYS
runs — a missing or non-IP `REMOTE_ADDR` (e.g. `unix:` behind a socket proxy) counts
against one shared bucket instead of skipping it, because the session counter's key is a
cookie the client chooses. A store behind a CDN/reverse proxy that does not restore the
client address in `REMOTE_ADDR` (nginx `real_ip`, Apache `mod_remoteip`) shares one 120/min
bucket per proxy address — the fix is the server's real-IP config, there is deliberately no
trust-this-header filter. (DECISIONS PRO-3620.)

### A variable product's browse and cart key is a variation — never start a WooCommerce session in `/relay` (CON-427)
The catalog has rows for variations only, so a key of a variable PARENT joins
nothing. `StorefrontBeacon::product_context()` keys a variable product's page
view on its default variation, else the first published one
(`default_variation_id()` is the unit-test seam); `BeaconEndpoint` keys a
cart event that names a parent on the variation the shopper's cart took
(`cart_variation_id()`). The relay reads the WooCommerce session ROW
(`WC_Session_Handler::get_session_cookie()` + `get_session()`), never
`wc_load_cart()` / `WC()->initialize_session()`: the relay has no REST
nonce, so WordPress treats a logged-in shopper as logged out there, and
WooCommerce's session init then takes the user's session cookie as invalid
and deletes the session. **Integration-test trap:** the session tests write a
row into `woocommerce_sessions` and sign the cookie the way the running
WooCommerce checks it (`wp_fast_hash()` where WordPress has it, else the
older HMAC — `RecEngineBrowseProxyTest::shopper_session()`); delete the row
and the cookie in tearDown. (DECISIONS "CON-427".)

### Order storage: CI runs the integration suite on BOTH legacy and HPOS (PRO-3435)
OrderBackfillJob (3.5.2) reads orders with a direct keyset query against
whichever table is active — `wc_orders` (HPOS) or `wp_posts` (legacy) —
detected via `OrderUtil::custom_orders_table_usage_is_enabled()`. The table +
column mapping is a pure method (`OrderBackfillJob::table_spec`). Since CON-245
the walk is newest first by order date (`created_col`: `date_created_gmt` /
`post_date_gmt`, then id) inside the history window `start()` fixes from the
engine's `config.history` (`RecEngine\HistoryConfig`: ping, else the stored
setup-exchange block, else 18 / 60): the start part down to `start_from`, then
down to `horizon`, nothing placed after `until`. Its cursor is JSON in
`cursor_value` (window + `date|id` + `start_part_queued_to`), not an id — the
catalog and customer imports keep the int id cursor (`AbstractBackfillJob::
next_page()`'s default). The
personal-data exporter/eraser does the same since PRO-3908/PRO-3986
(`GdprHandler::order_ids_sql()`). The PILOT is WC 6.9.4 → **legacy storage**;
newer stores run HPOS (the default since WC 8.2). Both paths reach real stores.

**Which storage a run covers is set, not inherited.** A fresh wp-env does not
reliably start on one storage (a new worktree's env on the Mac came up legacy,
2026-09-29, PRO-3426; CI's fresh env too — HPOS off and its tables not even
created, run 37847363394, 2026-10-08 — so every CI integration run before
PRO-3435 covered LEGACY only). So:
- **CI** runs the "Integration suite" job twice — matrix `order-storage:
  [legacy, hpos]`, check names "Integration suite (wp-env, legacy order
  storage)" / "… (wp-env, hpos order storage)". Each leg switches storage with
  `wp wc hpos enable --ignore-plugin-compatibility` / `wp wc hpos disable`,
  sets `woocommerce_custom_orders_table_data_sync_enabled` to `no` (via the
  option: `wp wc hpos compatibility-mode disable` errors on a legacy env whose
  HPOS tables were never created), and prints `wp wc hpos status` before and
  after. Both legs must be green — one leg red is a storage-specific bug.
- **The suite bootstrap** (`tests/Integration/bootstrap.php`) prints
  `WooCommerce order storage: legacy|hpos (…), sync on|off` on every run, and
  when `SMAILY_CONNECT_TEST_ORDER_STORAGE=legacy|hpos` is set (CI sets it per
  leg; `bin/run-integration-tests.sh` passes it into the container, exit 4 on
  any other value) it exits 1 unless that is the active storage.
- **A local run** covers ONE storage — whatever the dev site is on; read the
  bootstrap line. To cover the other, switch the dev site (`npx @wordpress/env
  run cli wp wc hpos enable --ignore-plugin-compatibility` or `… disable`; on
  an env WITH orders, WooCommerce refuses until they are synced) and run again
  with the variable set. Don't claim "integration green" for a storage the run
  didn't print.
- `OrderBackfillJobTest::table_spec` still pins both table mappings in the unit
  suite.
The newest legacy CI leg runs on WC 10.7 legacy storage; since CON-302 the
oldest-stack leg runs the pilot's WC 6.9.4 on WordPress 6.6.11 and PHP 8.0
(see the CI section). A bug that needs the pilot's own WordPress still needs
the pilot-stack override (see "Integration baseline is WP 7.2" below).

### A history import tick is one paced run — test it on a fake clock (CON-236)
`Bootstrap::on_backfill_tick()` gives a Products/Customers/Orders import one
`AbstractBackfillJob::process_run()`: batch after batch at
`Backfill\ImportPace::REQUESTS_PER_SECOND` (5, the ONE pace setting) until the
import ends, `RUN_BUDGET_SECONDS` (40) is spent, a request fails as a whole (a
429 sets the next tick after the engine's `retry_after_seconds`), sending is
not allowed, or `BACKLOG_ROWS` (2,000) of its kind wait in the queue.
`process_batch()` is still ONE batch — the integration tests that drive an
import batch by batch keep calling it. Rules:
- **An import's flusher is its own instance on `Bootstrap::import_rec_client()`**
  (one attempt, 10 s). Never hand an import the memoized live flusher: its
  2-attempt client can sleep a Retry-After (up to 60 s) inside the run and
  breaks the "40 s + one 10 s request" arithmetic (DECISIONS "CON-236").
- **A unit test that calls `process_run()` passes a
  `Tests\Unit\Support\FakeClockImportPace`** — the real pace sleeps 200 ms a
  request and runs up to 40 s. Its fake `$wpdb` must APPLY `update()` to the
  state `get_row()` returns: a run re-reads the job row every batch, so a
  static row reads the same page again until the budget ends.
- The method is `process_run()`, not `run()`: `CatalogBackfillJobTest`'s job
  double has its own `run( int $id )` helper, and a base `run()` is a fatal
  signature clash there.
- The mock's `ingest_throttle` switch (`RecEngineMockServer::
  set_ingest_throttle( $after, $wait )`) answers the §2 429 — wait in the
  body, no header, as the live engine does.

### The legacy posts-table index is added in a background action, never in a migration (CON-259)
A store connected to Campaign Intelligence on legacy order storage gets ONE
index on `{$wpdb->posts}`:
`smaily_connect_order_date (post_type, post_date_gmt, ID)`, owned by
`DB\LegacyOrderDateIndex` (Erkki approved the core-table schema change,
2026-11-02). Rules that must hold:
- **The ALTER runs only in its Action Scheduler action**
  (`smly_plus_order_date_index`, group `smaily-connect-order-date-index`, in
  `Deactivation::AS_GROUPS`). `register_action_scheduler_jobs()` only calls
  `ensure_scheduled()`. Never move it into a `migrations/` step or
  `Activation::run()` — both run inside the upgrade request (PRO-2434).
- **Gate: `RecEngineSettings::is_connected()` AND WooCommerce active AND
  `! OrderBackfillJob::uses_hpos()`** (Erkki, 2026-11-02: no core-table
  change on a store that never uses the import). `is_connected()`, not
  `sending_allowed()` — the add sends nothing. Not connected, HPOS or no
  WooCommerce: nothing is touched AND nothing is recorded — that is what
  lets a later connect or HPOS → legacy switch get the index. Don't write a
  "skipped" state there. A disconnect keeps the index.
- **Two schedulers:** the hourly recurring-jobs check and the connect
  callback in `EndpointRegistry` (so the index lands inside the 3-minute
  products hold-back, before the orders import — CON-247).
- **Bounded:** `smly_plus_order_date_index` state, 3 attempts a day apart,
  an attempt counted before the ALTER; `lock_wait_timeout` 5 s around it
  (the metadata-lock pile-up an unbounded wait causes on `wp_posts` takes a
  store down). A new core-table schema step copies this shape.
- **Online DDL or nothing (CON-267, audit L1):** the only statement is
  `ADD INDEX …, ALGORITHM=INPLACE, LOCK=NONE`. Never add back a plain
  `ADD INDEX` for a server that refuses the clause — that build can block
  writes to `wp_posts`, where legacy storage writes orders. A refused clause
  (`is_clause_refused()`) is a permanent failure: state `permanent: true`,
  never tried again; other failures keep the day-later retry.
- **Uninstall drops it by name** (`uninstall.php` requires the class file
  itself — it needs only `$wpdb`); deactivation leaves it.
- **Testing it:** `tests/Integration/LegacyOrderDateIndexTest.php` skips per
  leg (`uses_hpos()`): legacy asserts not-connected-gets-nothing / add-once / no-op / EXPLAIN (seeds 600
  `shop_order` posts by SQL and deletes them by `post_name` prefix), HPOS
  asserts `SHOW INDEX` on the posts table is unchanged. Every test
  connects with `EnvSeed::connect()` and `drop()`s the index in setUp and
  tearDown — the suite's DB is shared. To
  check a query plan locally, use a throwaway `mariadb:lts` container with
  the WP `wp_posts` schema (`docker run --rm --name … mariadb:lts`), not the
  dev wp-env. A static schema read that a method repeats (`present_index()`)
  needs `@phpstan-impure`, or PHPStan treats the second call as the first's
  result.

### A test of a `DebugLog` line points `error_log` at its own file (CON-245)
CI's wp-env writes no `wp-content/debug.log` that `DebugLogReader` can tail: a
test that asserted a `DebugLog::write()` line through it read `''` on both CI
legs. Set `ini_set( 'error_log', <tempnam file> )` around the call, restore it
in `finally`, and read that file (`RecEngineOrderBackfillTest`'s default-window
test). The unit suite does not define `WP_DEBUG`, so `DebugLog` writes nothing
there: a unit test of a line defines it in its own process
(`@runInSeparateProcess` + `@preserveGlobalState disabled`) — never in the
shared process, where it would stay on for every later test
(`ProfilingConsentTest`, CON-277).

### Never log, store or show a remote message text — the code and where it failed (CON-277, CON-301)
An error the plugin logs, stores or shows carries the error CODE and WHERE it
failed, never the engine's or Smaily's message text: the remote message can
name the customer (a customer 404 echoes the address), and it lands in the
database, the admin and debug logs shared with support (Erkki, 2026-11-04 —
the same rule as Magento CON-233 / CON-215). Concretely:
- **A failed engine call**: `http=<status> error=<code>`
  (`ApiException::getCode()` / `error_code()`) in a log line;
  `IngestQueue::http_error_message()` / `http_error_response()` for a queue
  row (`{http, outcome, error_code}` — no `message`); a D6 per-item refusal
  stores `d6_item_error field=<field>` and `{http, outcome, error: {field}}`.
- **The Smaily `ApiException` message is built by the plugin only** — HTTP
  status, method, endpoint, Smaily's numeric code, a transport error's
  WP_Error CODE (`Smaily\Client::request()`, `RetryPolicy`). That invariant
  is what makes the Smaily queues', the contact import's and the Elementor
  form's stored `getMessage()` safe; never put a remote text into it. The
  recorded Smaily reply (`last_exchange()`, the Event Log Details) drops the
  body's `message`.
- **Any other Throwable**: its type and `file:line` (plus its code where a
  log line already has one) — never `getMessage()`.
- **A REST answer** — the public `/relay` and the admin proxies — carries the
  engine's `error` code; where the admin shows a sentence, the plugin words it
  (`RecEngineEndpoint::ping()`), and `/relay`'s per-event refusals are
  `{index, field}`.
Rows stored before CON-301 keep their old text until the janitor prunes them.
Pinned per store by a test that puts an address in the remote message and
asserts it is absent (DECISIONS "CON-301").

### The engine's deletions and opt-outs are queued and paced — never sent in the request (CON-431)
The eraser's §9 delete and ProfilingConsent's §10 opt-out / opt-in are rows
in the Campaign Intelligence queue (`privacy.delete` / `privacy.opt_out`),
sent by `RecEngine\PrivacyRequests::run()` on `smly_rec_flush_privacy`
(group `smaily-rec-privacy`): at most 10 in any 60 s (option
`smly_rec_privacy_pace`, the §8 export counted too), a 429 holds every row
for the engine's wait, no answer / 5xx parks the row on a growing back-off,
a 401 / 403 holds every row until a new setup exchange stores another key
(`refused_key` in the pace option, a keyed hash — Erkki, 2026-11-26), any
other 4xx ends it. Disconnect keeps the rows; uninstall drops them. Rules: a new GDPR call goes through this queue,
never inline; the row's `entity_id` is `PrivacyRequests::anonymous_id()`
and only `payload` holds the address, until the request ends (`{}` then);
the Event Log's Details never return a privacy row's payload.
**Integration-test trap:** an erasure or an opt-out only queues — a test that
asserts the engine got the call runs `Bootstrap::instance()->
privacy_requests()->run()` first (a fake clock: subclass `now()`, as
`RecEnginePrivacyRequestsTest` does). The mock plays 429 / 5xx with
`RecEngineMockServer::set_privacy_answers()` and counts the calls
(`privacy_request_count()`).

### A multisite network shares one index of Smaily accounts and modes (CON-467)
`Smaily\NetworkAccounts` keeps the network option `smly_plus_network_accounts`
(blog id => normalised subdomains + contact sync mode); each site writes only
its own entry, and the contacts step warns about a sharing site with another
mode (boot `networkSites`). The entry refreshes at `shutdown` after a change of
an option in `NetworkAccounts::TRACKED` or any `smly_plus_credentials_*` — a
new option that changes which Smaily account contact sync uses, or its mode,
goes into that list. Every call returns at once when `! is_multisite()`; wp-env
is not multisite, so the unit test (`NetworkAccountsTest`) is the only
automated proof.

### The installation report goes to subscription.smaily.com — tests and dev sites NEVER reach it (CON-290)
`Report\InstallationReport` POSTs contract installation-report-v1 (private
repo `erkkimarkus/subscription`, docs/contracts/installation-report-v1.md) to
`InstallationReport::ENDPOINT` — the one place the URL is written — with the
MAIN Smaily account's API user and password as Basic auth (header only). It
says which site, versions, Smaily accounts and features, each connection's
health as an error CODE and the last sync time; never customer, admin or
order data, never the engine key. Rules:
- **Only while a Smaily marketing account is connected** (guideline 7):
  `ReportBuilder::main_credentials()` null ⇒ nothing is scheduled or sent; a
  Transactional account alone never counts.
- **Snapshots only from Action Scheduler**: hook
  `smly_plus_installation_report` (args `[trigger, attempt]`), group
  `smaily-connect-installation-report` (in `Deactivation::AS_GROUPS`). A
  settings save (`SettingsEndpoint`) or a Campaign Intelligence connect
  schedules `setup_saved` 5 min on (debounced, pending-only check); the
  daily one is armed by the hourly `register_action_scheduler_jobs` pass and
  re-set after each attempt. Retries only for 429/5xx/timeout/network.
- **Events inline, once, never thrown**: `disconnected` BEFORE a credential
  or key is deleted (`RecEngineEndpoint::disconnect()`, and
  `SettingsEndpoint` when a save clears a connected language or Transactional
  account), `deactivated` first in `Deactivation::run()`. A new place that
  deletes Smaily credentials sends `disconnected` first.
- **Health**: `Smaily\Client::request()` and `RecEngine\Client::request_url()`
  fire their own `RESULT_HOOK` — `smaily_connect_smaily_api_result` /
  `smaily_connect_engine_api_result`, public names since 3.22.0 (renaming
  one breaks listeners) — with a code only (plus the method and the
  Smaily endpoint name, or the engine's `/ingest/` path and '' for any other
  path — the GDPR customer URLs hold the email, so the hook never carries a
  customer identifier); `ConnectionHealth` decides which answer is a sync and
  stores them in `smly_plus_connection_health` (in EnvScrub's flush list).
  A Smaily POST answered 2xx whose body code refuses the write announces a
  code too (227 `plan_blocked`, 225 `unreachable`, any other
  `permanent_envelope_<code>`, read through `RetryPolicy::envelope_refusal()`),
  so it never counts as a sync; a GET's body code (206 = no such contact) is
  an answer and announces ''.
- **Never contact the live receiver from a test or a dev site — a report
  there creates a real record.** `.wp-env.json` / `.wp-env.min.json` mount
  `tests/Integration/Fixtures/mu-plugins` as `wp-content/mu-plugins`; its
  guard answers every un-intercepted request to `subscription.smaily.com`
  with a WP_Error in every wp-env process (suite, WP-Cron, AS runner), and the
  integration bootstrap loads it too. A running env started before that
  mapping needs `wp-env start --update`. Tests answer report requests on
  `pre_http_request` (priority below `PHP_INT_MAX`); unit tests stub
  `wp_remote_post`. No walk against the receiver.

### Delete orders via wc_get_order()->delete(true) — wp_delete_post is an HPOS no-op (2026-07-07 flake)
Any test/walk/script that creates a WC order MUST clean it up with
`wc_get_order( $id )->delete( true )`. `wp_delete_post( $order_id, true )` does
NOTHING under HPOS (orders live in `wc_orders`, not `wp_posts`) and fails
silently. The scar: the 2026-06-19 F3-43 live-walk leaked ONE `wc-label-printed`
custom-status order this way; a registered-status sweep (`wc_get_orders` +
`wc_get_order_statuses()`) can't see an unregistered custom status, while the
backfill's F3-42 denylist SQL counts it as a sale — so 18 days later every
`RecEngineOrderBackfillTest` count assert came back +1 and looked like a
cross-test flake. Second rule from the same scar: a test asserting exact counts
over the whole orders table sweeps it STATUS-BLIND off the active table
(`OrderBackfillJob::table_spec()` — see `delete_all_orders()` in that test),
never through a registered-status filter. Live-walks share the dev wp-env DB
with the integration suite — a leaked walk order is a delayed test failure.
(LESSONS §2.16.)

### A test firing a real WC hook must pass its full arg tuple — a short do_action() trips OTHER real listeners
PHP 8 raises `ArgumentCountError` when a registered callback declares a
parameter with no default and the hook was fired with too few args — this
is invisible when you only think about YOUR OWN callback (which usually has
defaults), but `do_action()` calls EVERY listener on that hook with the same
args, including unrelated real code still registered (the legacy
`Subscriber_Synchronization::smaily_checkout_subscribe_customer( $order_id,
$posted_data, $order )` on `woocommerce_checkout_order_processed`, WooCommerce
core's own `PointOfSaleEmailHandler::maybe_suppress_email( $enabled, $order )`
on `woocommerce_email_enabled_*`, and 4.0's own `$enabled` filter passing
`( bool, $order, $email_instance )`). Found while integration-testing PRO-1504
Stage 2: `do_action( 'woocommerce_checkout_order_processed', $order_id )`
(1 arg) and `apply_filters( 'woocommerce_email_enabled_customer_processing_
order', true )` (1 arg) both fatal with `ArgumentCountError`, NOT from any
code this session wrote. Fix: fire the hook with the SAME arg count/shape
real WC would use (`do_action( 'woocommerce_checkout_order_processed',
$order_id, array(), $order )`; `apply_filters( 'woocommerce_email_enabled_…',
$enabled, $order, null )`) — check the real firing call site (`grep -n
"do_action( '<hook>'"` in the WC/plugin source) before hand-rolling a
shortened `do_action()`/`apply_filters()` in a test.

### `REST_REQUEST` stays defined for the rest of the suite once a test uses `RestRequestHelper`
Its `post()`/`put()`/`get()` define the constant, and a constant cannot be
undefined — so every later test runs "inside" a REST request. A test that
reads an admin-ajax answer from `wp_send_json()` then gets a `_doing_it_wrong`
notice printed in front of the JSON (WP_DEBUG display is on): it passes alone
and fails in the full suite. Silence that one notice in the test with the
`doing_it_wrong_trigger_error` filter, as `NoticeDismissTest` does.

### Engine-side automations config is TENANT-scoped — walk residue is visible to real stores
`/api/v1/automations/config` rows live per TENANT, not per store/connection —
every store connected to the same tenant (the sandbox is shared by the dev
wp-env AND real test stores) sees and overwrites the same rows, and PUT never
deletes. The T2.3 walk's leftover `replenish_due` row (`language_mode='single'`,
enabled=false) rendered as a one-dropdown oddity in Erkki's real test store
hours later (→ T2.4 made the display mode store-global). Rules: a walk that
writes engine state must end fail-closed (`enabled=false`, `test_mode=true`)
AND its report must name the residue it leaves; when a store shows a weird
per-trigger inconsistency, first ask what else wrote to that tenant. Related:
the dev wp-env's sandbox connection lives on the DEV site (port 8888 /
`…-cli-1`), the tests site (`…-tests-cli-1`) has its own options — but do NOT
conclude the dev connection is safe from a suite run: the 2026-07-08 (F3-53)
full-suite run overwrote the DEV site's `smly_rec_*` options with fixture
values (`re-fixture.test` base URL, a fixture tenant named "MiuMjau"), and the
2026-07-10 PRO-1224 walk found the connection fixture-dead with no snapshot to
restore from. **Since PRO-1240 this is mechanically guarded:**
`bin/run-integration-tests.sh` (= `composer run test:integration`)
automatically snapshots the dev site's `smly_rec_*` options to
`~/.local/state/smaily-connect/smly_rec_snapshot.json` (mode 600, outside the
repo; a fixture/empty state never overwrites a good snapshot) before the
suite, and after it — even on failure — restores them secret-safely (JSON
piped over STDIN into `docker exec -i … wp eval-file
bin/restore-smly-rec-options.php`, never on a command line) and prints the
restored `tenant_name`, warning loudly on `MiuMjau`/fixture. An intentionally
DISCONNECTED dev site is left alone (no auto-reconnect). **Disconnect revokes the
key in the engine since CON-219** (§16, as does a plugin uninstall): after a
Disconnect of the dev site — or of any site whose key is in the durable snapshot
— that snapshot's key is dead, so a restore brings back a refused connection; the
fix is a fresh SANDBOX setup token. Tests never reach the real engine here:
`EnvScrub::reset()` sweeps the connection before any test disconnects. **Since PRO-1256 the
guard is a shared library, not wrapper-internal:** `bin/lib-smly-snapshot.sh`
(sourced by the wrapper; also executable — `snapshot`/`restore` subcommands,
always exit 0 so a guard problem never fails the guarded run). **Since
PRO-3888 `snapshot` pings the engine before it saves** (`bin/probe-smly-rec-
connection.php`, piped over STDIN into `wp eval-file -`): a key the engine
refuses (401/403) is never saved over the durable snapshot — the guard prints
"tenant '…': connection refused (http=…) — mint a fresh SANDBOX setup token" — while an
unreachable engine still saves, with a note that the key is unverified.
**A mock or fixture connection is never saved or restored (8 Dec 2026):**
`smly_classify_snapshot()` is the one rule — FIXTURE when the engine base
URL fails `SetupExchange::is_allowed_engine_url()`'s rule (https, exactly
`intelligence.smaily.com`, no port, no user info; mirrored in the host
php) or the tenant name is a quoted literal in `tests/Integration` (the
mock's `'Mock Tenant'`; `MiuMjau` stays PRODUCTION). The scar: a filtered
run left the mock's `http://127.0.0.1:<port>` "Mock Tenant" connection in a
worktree's env, the next guarded runs saved it "unverified" (the ping could
not reach it) and both `smly_rec_snapshot.json` and its `.prev.json` ended
up holding it; `--restore-only` now refuses such a file (exit 3, "mint a
fresh SANDBOX setup token"). Walk scripts
opt in via `require('./lib-smly-snapshot.cjs').guardSmlyRec()` at the top —
snapshot now + restore on process exit, crash included. **The wired example
is `bin/walk-3.1.cjs` — the only existing walk that writes/deletes the
`smly_rec_*` connection options** (it seeds a mock connection and scrubs the
options); the other walks only READ the connection or TRUNCATE the
`smly_rec_event_queue` table (queue rows, not the connection) and need no
guard. **Any future walk that writes `smly_rec_*` options must call
`guardSmlyRec()` before touching them.** After any run that still scrubbed
the connection (hand-rolled phpunit, an unguarded walk):
`bash bin/run-integration-tests.sh --restore-only` restores from the durable
snapshot without running the suite (non-secret output only; exit 3 when no
usable snapshot exists — then a fresh SANDBOX setup token is the fix).
(LESSONS §2.17.)
**The same guard covers the dev site's Smaily settings (2026-11-19):**
`EnvScrub::reset()` also deletes every other `smly_*` row (except
`smly_plus_schema_version`) and its list of `smaily_connect_*` keys — the
Smaily API credentials, setup flag, contact-sync mode, sync fields, checkout
and abandoned-cart options — so every run used to leave the dev site with
no Smaily account. The snapshot step saves that set to
`~/.local/state/smaily-connect/smaily_settings_snapshot.json` (mode 600 —
it holds the encrypted API password) BEFORE the `smly_rec_*` step, whose
engine ping writes `smly_plus_connection_health`; the restore (post-run and
`--restore-only`) runs `bin/restore-smly-rec-options.php` with the argument
`settings` and prints counts only. The "good" test: a Smaily account
(`smaily_connect_api_credentials` or `smly_plus_credentials_*`) has a
subdomain, and no subdomain is a quoted literal in `tests/Integration` (the
fixtures write `'testsub'`, `'demostore'`, …) — FIXTURE is never saved and
restores the last good file; no account at all is EMPTY: nothing saved,
nothing restored. `--restore-only` now exits 3 only when neither set has a
usable snapshot. A new `smaily_connect_*` key added to `EnvScrub`'s list
goes into the restore script's list too. The restore script runs from the
MAIN checkout's mount, so a worktree's change to it is live only after it
is on the main checkout.

### Integration baseline is WP 7.2; the pilot stack needs an override to reproduce
Since 2026-12-08 `.wp-env.json` pins `core:
https://wordpress.org/wordpress-7.2.zip`: WordPress 7.2 shipped after the
3.27.0 gate, and the 3.28.0 gate's Plugin Check failed with
`outdated_tested_upto_header` ("Tested up to: 7.1 < 7.2"), so the suite moved
to 7.2 and `readme.txt` declares it — the same move PRO-2363 made to 7.1 on
2026-09-07 (earlier baselines were 7.1, 7.0, and 6.9.4 before that). When a
new WordPress ships, expect the next release gate to fail the same way: move
this pin, `Tested up to` and the "Tested up to" columns (README, INSTALL, the
docs site EN + ET) together, after the suite runs green on it.
The PILOT still runs the OLD stack — WC 6.9.4, legacy order storage, older WP —
so a pilot bug may NOT reproduce on the default env. To stand up a
pilot-faithful env, drop in a `.wp-env.override.json` (gitignored-by-use,
delete after) like the legacy-WC verification used:

```
{ "core": "WordPress/WordPress#6.9.4", "phpVersion": "8.1",
  "plugins": ["https://downloads.wordpress.org/plugin/woocommerce.6.9.4.zip",
               "https://downloads.wordpress.org/plugin/polylang.latest-stable.zip"] }
```

then `npx @wordpress/env start --update` (NOT `npx wp-env` — that alias only
prints a deprecation notice and exits 0 WITHOUT starting, which silently looks
like success), reset the carried-over HPOS options so `OrderBackfillJob::uses_hpos()`
is false, run the suite, and restore the default env afterwards (delete the override +
`start --update` again). See the go-live checklist entry in STATUS.md for the
original WC 6.9.4 walk-through.

### Endpoints-map URL placeholder is `{email}`, not `%s` — substitute, don't sprintf
The engine's endpoints-map advertises the GDPR customer URLs (§8/§9/§10) with a
literal `{email}` token: `…/customer/{email}/export`. The email goes in the URL
**path** (rawurlencoded) and the substitution convention is `{email}`. 3.8.0
shipped `sprintf(resolve_url(…), rawurlencode($email))` — a silent no-op on a
`{email}` URL, so the literal `{email}` was sent and the engine 404'd (`No
customer with email '{email}'`). The unit + mock endpoints maps had used `%s`,
mirroring the bug → all gates green; only the LIVE engine used `{email}`, so only
the 3.8.1 live-walk caught it. Use `Client::templated_url()` (`str_replace`), keep
fallback `PATH_CUSTOMER_*_TMPL` constants on `{email}`, and seed mock/unit maps
with `{email}` (the mock 422s on a literal-placeholder email). General rule: a
URL from the endpoints-map carries the engine's placeholder syntax — confirm it
(`{name}` vs `%s`) before picking a substitution function; a 404 echoing an
un-interpolated token is YOUR request, not an engine bug. (LESSONS §2.9.)

### A new engine connection is accepted only on https://intelligence.smaily.com (PRO-3623)
`SetupExchange::is_allowed_engine_url()` is the one rule: `https`, exactly
`intelligence.smaily.com`, no port, no user info. The setup-exchange route
refuses any other host before a request; `SetupExchange::exchange()` refuses it
too and refuses a REPLY whose `engine_base_url` or any endpoints-map URL fails
the rule (`host_not_allowed`, never stored). A bare token's reused base must
pass as well. It runs at exchange time only — never re-check a stored
connection (connections on a retired preview alias must keep working), and
don't move the check into `RecEngineSettings::store()`: `EnvSeed::connect()`
stores the `https://re-fixture.test` fixture through it. The integration mock
(`http://127.0.0.1:<port>`) gets through only because
`tests/Integration/bootstrap.php` defines `SMAILY_CONNECT_TEST_ENGINE_HOST`;
never define it in a wp-config, and don't turn it into a filter. Moving the
engine to a new host is now a plugin release (`SetupExchange::ENGINE_HOST`).
The same rule decides which §24 console link the admin's browser may follow
(`ConsoleEntryEndpoint`, CON-272) — it reads the link the engine answers,
never the stored connection; any other link answers `502
invalid_engine_response` with the plugin's own message.
**The same exchange refuses a link to another Smaily account's engine store
(CON-289, contract v1.25.0 §1 `smaily_subdomain`)** — kind `account_mismatch`,
checked inside `exchange()` after the host check, against every Smaily account
the store holds (`Credentials::subdomains()`, Mode A languages and the
transactional account included). The mock answers `smaily_subdomain: null`
unless a test calls `RecEngineMockServer::set_setup_smaily_subdomain()`, so a
test that seeds Smaily credentials and connects is never refused by chance.
**The refused link's connection is released (CON-503, contract v1.37.3 §1):**
the engine created it before the plugin refuses, so `exchange()` sends §16
(`Client::store_uninstall()`, single attempt) with the REPLY's key, base URL
and map before it returns `account_mismatch` — only after the host check, the
key never stored, a failure swallowed (code + where), and no `RESULT_HOOK`
result announced (`Client::without_result_announcements()` — not the store's
connection). No other refusal sends anything.

### "Try Intelligence free" — the Smaily password stays on the server; tests build the endpoint on the mock (CON-175)
`REST\OnboardingEndpoint` calls contract §21 (`/api/v1/onboarding/status`,
`/api/v1/onboarding/start`) with a KEY-LESS `RecEngine\Client` (no
`Authorization` header when the key is `''`) on the fixed
`OnboardingEndpoint::ENGINE_BASE_URL` — there is no connection yet, so no
stored base URL. Rules:
- **The start body carries the main Smaily account's API password.** It is
  built and sent in the PHP request only — never put it (or the whole body)
  into a REST answer, an option, a queue row, a debug line or the boot
  payload. The browser gets only `{start_url, display, engine_origin}`.
- **The token handoff has no route of its own.** The start window's
  `smaily_intelligence_setup` message (engine origin only) goes to the
  existing `/rec-engine/setup-exchange`; never add a second exchange path.
- **Integration-test trap:** the REGISTERED routes point at the real
  engine. Build `OnboardingEndpoint` yourself with a client factory on
  `RecEngineMockServer::base_url()` and call `status()` / `start()`
  (`OnboardingTest::endpoint()`); dispatch through the route only for
  refusals that happen before any engine call (no nonce, no session). The
  mock plays §21 with `set_onboarding_open( true|false|'error' )`,
  `set_onboarding_start_status( 400|401|403|404|409|429|502|0 )`,
  `set_onboarding_console_url()` and `set_onboarding_frame( false )`, and
  records each start (`onboarding_start_requests()`). The status answer and
  the plugin's 10-per-minute counter are transients
  (`OnboardingEndpoint::STATUS_TRANSIENT` / `THROTTLE_TRANSIENT`), which
  `EnvScrub` does not sweep — delete them in setUp and tearDown.

### Merging `upstream/main` (sendsmaily) — MERGE, ours wins, and audit the CLEAN hunks
**HISTORY once PR #135 has landed** (PRO-2281): after the merge there is ONE
working repository and no upstream/fork split, so nothing routine merges
`upstream/main` any more — keep this section for reading the merge commits it
produced, and for the CLEAN-hunk hazards below, which generalize to any large
merge.

The upstream PR (#135) folds this rewrite into `sendsmaily/smaily-wordpress-plugin`.
When upstream lands maintenance on the legacy plugin, our PR goes un-mergeable and the
fix is a **merge of `upstream/main` into our `main` — never a rebase, never a
force-push** (Erkki, 2026-08-04). Conflict rule: **our side wins** — the v3 rewrite
replaces the legacy plugin, so files we deleted (the legacy admin UI, `phpcs.xml`)
stay deleted, and the plugin header, `readme.txt` header, `composer.json`/`.lock`,
`.wp-env.json`, `.zipignore` and `languages/*` keep our values.
**The hazard is not the conflicts — it's what merges CLEANLY**, because git never
shows it to you. Two real bites in the 2026-08-04 merge:
- **A moved `namespace`.** Upstream moved `includes/smaily-helper.class.php`'s
  `namespace` to the top of the file; taking "ours" at the ABSPATH-guard conflict
  marker left the file with **two** `namespace` declarations — a PHP fatal no marker
  flagged. After any upstream merge, `php -l` **every** changed PHP file before the
  gates (`for f in $(git diff HEAD --name-only …); do php -l "$f"; done`).
- **An upstream-only config that shadows one of ours.** Upstream's `phpstan.neon` has
  no counterpart here, so it lands clean — and PHPStan prefers `phpstan.neon` over our
  `phpstan.neon.dist`, silently swapping the whole analysis config (their level-5
  legacy scan + stubs we don't install) and breaking `composer run analyze`. Dropped
  deliberately. Check every upstream-only file for the same shadowing before keeping it.
Do keep upstream substance that doesn't collide (their legacy bug/quality fixes,
`release.sh`, the wp-env dev env + `contributing.md`, their changelog entries) — and
if a kept doc references something our tree doesn't have, fix the reference in the same
commit rather than importing a false doc.

---

## How we work (the rhythm)

### Sub-PR rhythm with human checkpoints
Work proceeds in small sub-PRs (e.g. 3.3.0, 3.3.1...). Each one:
1. Plan first — state scope, files, surface edge cases, **report the plan and
   wait for go-ahead before coding.**
2. Code + tests.
3. Gates green: `ci:strict` + integration (`sg docker`) + relevant regression
   (e.g. catalog/customers regression must stay green when shared code changes).
4. Report at the end (results, gate output, anything surfaced) **before** the
   next sub-PR. It reaches `main` as a pull request (below) — never a direct
   push.

Do NOT batch multiple sub-PRs without a checkpoint. The human participates at
edge cases and strategic decisions, not every line — but the checkpoint between
steps is the safety rail.

### Changes reach `main` through pull requests — squash-merged (Erkki, 2026-09-29)
`sendsmaily/smaily-wordpress-plugin` `main` has the branch rule "Changes must
be made through a pull request"; a direct push only gets through on an admin
bypass. So every change — code, docs, a contract sync, a release bump — goes to
`main` as a PR:
1. Work on a topic branch named like Linear's branch name for the issue
   (`erkki/pro-1234-short-slug`).
2. Open a PR whose title and description follow `github:writing-change-records`
   — the description becomes the merge message, so it is the permanent record.
3. The session orchestrator squash-merges it. **Squash is the only merge method
   the repo allows, and its default message is the list of commit messages, NOT
   the PR description** — so the merger passes the description explicitly:
   `gh pr merge <n> --squash --subject "<title>" --body-file <description file>`.

The old "push directly to main" rhythm (and the earlier fork's) is history.

**With several PRs open, merge one at a time and let the next one's CI run
against the new main before merging it** (merge main into it or re-run its
checks) — two PRs green on their own were red together on 2026-10-16
(LESSONS §2.29).

**Run a guarded merge/cleanup script under bash, not the Mac's zsh**
(2026-10-22): on the Mac the Bash tool runs zsh, and a `set -euo pipefail`
merge-then-clean-up script there did NOT stop after a failed `gh pr merge`
(PR #246 had conflicts) — it went on and removed the unmerged PR's local
worktree (nothing was lost only because the branch was pushed). Run such a
script as `bash -euo pipefail <<'EOF' … EOF`, and treat conflict output from
`gh pr update-branch` (or a failed merge) as a stop: no cleanup after it.

**A batch of several open PRs may leave STATUS.md to one batch PR (Erkki,
2026-10-06).** When several feature PRs are open at once, each one that adds
its STATUS bullet at the same spot puts every other one in conflict on each
merge. So in such a batch the feature PRs may leave STATUS.md alone, and one
batch STATUS PR records all their bullets after the merges. That batch PR must
land in the same session — the "same commit" rule above is relaxed only for
the length of that session, never past it.

### Context audit before building (LESSONS §2.5)
Before starting real code on a new area, do a context audit: `git log`, read the
relevant DECISIONS entries + the fresh contract section + the template code you
are mirroring. This is how the queue silent-loss (3.3.0), the topple-enqueue
(3.3.3), and the guest-flusher question were caught **before** coding rather
than in a live-walk.

### Spec sync is byte-identical (CC-8)
When the engine team changes the contract, sync `docs/RECENGINE_API_CONTRACT.md`
byte-for-byte with the engine repo: replace the file, `git diff` + md5 confirm
identical, commit with a message naming the engine commit + what changed, and
land it through a PR (see "Changes reach `main` through pull requests").
The embedded header note records the sync. This discipline has caught real
bugs (products->items drift, datetime Z-form, the seam bugs).

**A sync is NOT code-complete.** Syncing the doc byte-for-byte does NOT mean the
plugin code follows. The W2 catalog wrapper rename (`items`->`products`) synced
into the doc but the code kept sending `items`; the mock (still on `items`) hid
it for five syncs until the first catalog live-walk after W2 (N-7.1) caught the
`400`. So after every sync that changes a **wire shape** (wrapper key, a required
field, an enum, a removed field): (1) check the real plugin code follows in the
same pass; (2) move the **mock to the new shape in the same sync** (else it masks
the drift); (3) run that endpoint's live-walk (or one curl) before calling it
done. Don't let a breaking change wait for an unrelated sub-PR to surface it.
(LESSONS §2.7.)

**Staleness is now CI-guarded (PRO-1250, Decision A on PRO-1247).** The
`Contract staleness` workflow (`.github/workflows/contract-staleness.yml` —
deliberately its OWN workflow, so the staleness signal stays a separate check) runs
`bin/check-contract-staleness.sh` on push/PR/daily-schedule/dispatch and fails
when `docs/RECENGINE_API_CONTRACT.md` is no longer byte-identical with the
engine repo's (`erkkimarkus/smaily-recommendations`, PRIVATE) main branch.
The daily schedule is the real guard — drift usually arrives with no push on
our side. It needs the repo secret `ENGINE_CONTRACT_READ_TOKEN` (fine-grained
PAT, contents:read on the engine repo); a missing/expired secret fails with a
distinct "CANNOT CHECK" message (exit 2), never masquerading as "CONTRACT COPY
STALE" (exit 1). The script also runs locally: no args falls back to the local
engine checkout (`ENGINE_CHECKOUT`, default `…/smaily.app/re`), or pass a
path/URL. This automates DETECTION only — the sync discipline above
(byte-identical + mock + code follow-through in the same pass, live-walk a
wire-shape change) is unchanged. Per-bump sync issues are RETIRED for this
repo: a red staleness run is the signal to sync.

---

## Things NOT to do (each is a scar)

- **Don't assume a wire shape — live-probe it.** Catalog was coded to `products`;
  the live engine wanted `items`; the mock (built to the same wrong assumption)
  hid it until the 3.2.4 live-walk. For customers we probed the wrapper key
  before locking it (3.3.1) and avoided the repeat. If a contract detail could
  diverge, send one live request before committing to it.
- **Don't repeat the datetime bug** — use IsoDate (above).
- **Don't invent real-world facts** — URLs, prices, versions, support links.
  A fabricated `smaily.com/support` URL shipped once (correct is
  `https://smaily.com/help/`). If you don't know, check or ask; don't construct
  a plausible-looking value.
- **Don't trust mocks for format validation.** Mocks validate loosely; the
  engine's Zod is strict. Every formatted field (wrapper key, datetime, enum) is
  a mock-vs-live divergence risk. Live-walk must cover each formatted field, not
  just happy-path structure. (LESSONS §2.3, §2.4.)
- **Catalog-flusher D6 consolidation (lock RESOLVED in N-7.1).** This was a hard
  lock condition: while the catalog flusher was all-or-nothing it would mark
  engine-rejected products SENT (silent loss). N-7.1 moved it onto the shared
  `AbstractD6Flusher`; the catalog live-walk proves the split against the real
  engine (`flusher_d6_split_lock_proof`: a no-SKU product comes back as a D6
  per-item error and is marked FAILED, the valid one SENT). Keep it on the D6
  base — do not reintroduce an all-or-nothing 2xx success path.
- **Don't trust a sync as code-complete** — see the CC-8 note above. A wire-shape
  change in a sync (wrapper key, required field, enum, removed field) must be
  verified against the plugin code AND the mock in the same pass, then live-walked.
  The W2 `items`->`products` drift hid for five syncs because none of these
  happened. (LESSONS §2.7.)
- **Don't re-add legacy WP-Cron scheduling, and don't call a callback "orphaned"
  while anything can still fire it (F3-53, Prike).** Scheduling is owned by the
  AS `smly_plus_*` recurring actions; `Lifecycle::set_scheduled_actions()` was
  removed because its re-arm (activation + any WooCommerce re-activation) ran
  AFTER WPCronAuditor's one-time clear and resurrected the daily legacy
  `smaily_sync_subscribers` mass-send — the F3-47 language clobber — on a real
  client. The legacy abandoned-cart pass is RETIRED (PRO-1195) with its
  callbacks deregistered for the same reason: a stray surviving WP-Cron event
  must find nothing to fire (it would double-remind against the new pipeline).
  The F3-53 guards live on in the new code — a reader of rows another plugin
  version may have written (the legacy-cart drain, tracker `cart_content`,
  queue payloads) treats them as wire input: shape guards + per-row Throwable
  backstop, terminal-mark, never an eternal retry loop.
- **Don't let a request whose body carries a secret follow a redirect.** The
  §21 "Try Intelligence free" start POSTs the Smaily API password, so
  `RecEngine\Client::request_url()` sends it with `redirection` 0 — a
  301/307/308 would resend the body to wherever the answer points. A new
  call that sends a password or a key in its body does the same. The two
  key-less §21 calls also announce no `RESULT_HOOK` result: they run before
  any connection exists, so ConnectionHealth must not record them as the
  engine connection's health.

---

## Coexistence map (legacy vs new)

- Legacy namespace `Smaily_Connect\*` + new `Smaily\Connect\*` coexist.
- Two independent feature flags / gates:
  - `setup_completed` (email wizard) — switches Smaily contact-sync legacy ->
    new. Coordinates the legacy<->new Smaily-sync path.
  - `is_connected()` (rec-engine, Step 4, optional) — gates rec-engine ingest.
    Independent of the email wizard. Rec-engine ingest fires iff the engine is
    connected, regardless of wizard state.
- These target **different destinations** (Smaily contact-API vs rec-engine), so
  there's no double-sync conflict. The CustomerHookHandler (rec-engine) uses
  `is_connected()`; since CON-246 it enqueues only a user in the engine's
  customer scope (contract §4: the contact-sync audience, or a sale order
  inside the history horizon — `RecEngine\CustomerScope`, the same rule the
  customer import's page query applies). The F3-20 "every registered user"
  A-filter is superseded. Neither path filters by role. An order of a
  registered buyer also queues that buyer's `customer` row, once per order
  (order meta `_smly_rec_buyer_queued`, OrderHookHandler).
  **Integration-test trap:** a test that expects the live hook to queue a
  new user must put that user in scope — the default mode is consent, so set
  `legitimate_interest` (or opt the user in), as `RecEngineCustomersTest`
  does. `CustomerScope` builds a fresh `ContactAudience` per check, so a mode
  change through `update_option()` applies at once (no memo to clear).
- **Abandoned cart is fully on the new path (PRO-1195).** The legacy
  `Cart` class and the `Cron` abandoned-cart passes are gone, and schema
  migration 012 drops the legacy table (CON-182 — after running the one-time
  drain, because 1.x / 2.0.0 stores never ran it; an unreadable table is never
  dropped, nor one with a cart the tracker did not store, nor any while the
  tracker table is missing (CON-207) — the migration retries on the next
  update; `CartSessionStore::upsert()` returns whether it stored the row). Pipeline: `CartHookHandler` (guest carts included)
  → `smly_plus_cart_session` tracker (own scalar JSON shape, never
  `serialize(get_cart())`) → `CartAbandonmentSweeper` on the 15-min
  `smly_plus_abandoned_cart` AS tick (cutoff + the F3-37 backlog guard) →
  `automation.abandoned_cart` rows in the Smaily EventQueue → `CartFlusher` on
  `smly_plus_flush_cart_events` (router-first, legacy `autoresponder_id`
  fallback, F3-44 exchanges). Gated by `setup_completed` + the merchant
  toggle; reads the SAME legacy options (status/cutoff/fields — upgrade
  continuity, zero reconfiguration). The Smaily EventQueue is now drained by
  TWO flushers — event-type scoping (`pending()`'s only/exclude args) keeps
  them off each other's rows; a new Smaily-side event type must pick its
  flusher deliberately. The queue payload's field names are LEGACY TEMPLATE
  PARITY (`is_abandoned_cart`, the prefilled `product_<field>_1..10` matrix,
  `over_10_products`) — merchants' Smaily autoresponder templates depend on
  them, don't "clean them up". One-time drain stamp:
  `smly_plus_cart_legacy_drained` (autoload=false — EnvScrub flushes its
  per-key cache explicitly; migration 012 deletes it after the drop).
  **`dbDelta()` silently ignores `DROP TABLE`** — a schema step it cannot run
  is a `migrations/NNN-*.php` file returning a callable (`false` = not done,
  the `Migrator` stops without recording it).
- **The CartFlusher reads Smaily before every reminder (CON-196) — and the
  main Flusher before every first-order email (CON-386).** One rule,
  `Smaily\AutomationConsent::refusal()`, does a `get_contact_consent()` GET
  per row and skips by the contact-sync mode (`no_marketing_consent` /
  `unsubscribed`, DECISIONS "CON-196" / "CON-386"); both flushers call it,
  never a copy. Test trap: an integration test that flushes the cart queue,
  or a main-queue flush that carries a first-order row, must answer that GET
  — in the default consent mode an email to an unknown address is skipped.
  Pass `PipelineFixture::subscribed_contact_read()` to `PipelineFixture::flush()`.
  The checkout's newsletter tick — and the storefront language
  (PRO-4253) — live in the tracker's `cart_content`
  (`CartSessionStore::encode_content()`/`decode_content()` — read them only
  through those). The classic box reports it with the order review; the
  block box sends it as it changes through the Store API cart extension
  route (`extensionCartUpdate`, namespace `smaily-checkout-optin`,
  `CartHookHandler::on_store_api_newsletter_update()`, PRO-4263) — never
  start a subscription, a `user_newsletter` write or a welcome there.
  The classic billing email carries `update_totals_on_change` (CON-325), but
  WooCommerce's checkout script skips a text field's refresh while a required
  address field is empty — so `CartHookHandler::on_enqueue_scripts()` also
  attaches one inline IIFE to `wc-checkout` that triggers `update_checkout`
  on the email's `change`. An inline line, not a `dist/` bundle: a new
  storefront FILE would still need its own Vite pass (PRO-2391).
  **Integration-test trap:** a test that posts to `/wc/store/v1/cart/extensions`
  through `rest_do_request()` needs `woocommerce_store_api_disable_nonce_check`
  for that call (`AbandonedCartConsentTest::block_box()`), and a test that sets
  `WC()->customer`'s billing email clears it in tearDown — a guest cart's
  identity is read from it.

---

## Architecture pattern (every ingest domain follows this)

PayloadBuilder (WC object -> wire shape) -> IngestQueue (generic, carries
event_type + entity_id + payload + event_uuid) -> Flusher (batch flush, D6
errors[] parse, Action Scheduler job) -> HookHandler (WC hooks -> enqueue).
Catalog established it (F3-16); customers mirrored it (F3-19); orders mirrors it
again. The queue is shared and event_type-scoped (each flusher drains only its
own event types — this prevents one flusher consuming another's rows).

D6 contract (F3-18): batch ingest returns `200 {ok, processed, deduplicated,
errors:[{index, <natural_key>?, field, message}]}`. Invariant: `processed +
deduplicated + skipped + errors.length == total` — `skipped` (absent = 0) is
the orders endpoint's count of orders older than the 60-month history horizon,
listed in `skipped_orders[]`, not stored by the engine and marked sent here (contract
v1.20.0 §5, CON-228). The flusher maps `errors[].index ->
batch_rows[index]` (index-aligned parallel arrays), marks errored rows failed,
the rest sent. CustomerFlusher is the reference implementation.
A row whose `row_to_object()` throws (its stored data cannot be built) is
marked failed ALONE — reason `<Class> at file:line`, `last_response`
`{outcome: "not_built"}` — and the rest of the batch is sent (CON-302).
Left pending it would come first in every later flush of its event type and
stop each one, live sync included. The catalog import loads each product
earlier, while it queues them: a product that throws there gets the same
failed `not_built` row at once (its parent id, `catalog.delete` if trashed,
else `catalog.upsert`, no object) and the import goes on (CON-304,
`CatalogBackfillJob::enqueue_record()`). A throw after a failed query
(`$wpdb->last_error` set) is a database error and still fails the import
(PRO-3890) — `$wpdb` itself never throws, so test that path with a filter
that runs a bad query before it throws (`RecEngineImportStopTest`). The
queue writes stay outside that catch.
The Smaily contact import skips a contact whose payload throws the same way
and lists it in `Smaily\BackfillJob::OPTION_UNREADABLE` — apart from the
contacts Smaily refused (`OPTION_REFUSED`, PRO-3988), because Smaily never saw
it (CON-305): the status route returns `unreadable` beside `refused` and the
panel shows two lines. A new skip reason picks its list deliberately, and the
personal-data eraser clears every list (`GdprHandler`); a new list is added
to `EnvScrub`'s flush list.


## Linear discipline (Smaily process bridge)

Track: Growth · product owner: Erkki

This repository is engineering truth — STATUS/DECISIONS/docs stay canonical here. Linear is the coordination and visibility layer. Full process: Outline → Processes → "Agent-Driven Development"; compact guide: Linear document "Linear workflow guide for AI agents" (attached to MGMT-5). Three rules for every agent working here:

1. **Anchor before work.** A Linear project must exist before substantive work starts — create it or link to it (minutes, not hours). This repo's project: [Smaily Connect for WooCommerce — v3 rewrite](https://linear.app/smaily/project/smaily-connect-for-woocommerce-v3-rewrite-c766b8f9e27b), initiatives *Smaily E-Commerce native integrations* + *Campaign Intelligence*.

2. **One-way doors interrupt.** Before any irreversible or expensive-to-undo commitment — persistent data schema, public/integration API contracts (e.g. `RECENGINE_API_CONTRACT.md`), releases reaching real users or stores, anything touching deliverability/reputation, pricing, or legal/consent — halt, file a Linear issue in the project with the evidence and proposed action, and wait for Erkki's approval. Reversible work proceeds at full speed without asking.

3. **Scribe pass at session end.** Before finishing a working session, distill it into Linear: post an honest project status update (onTrack/atRisk/offTrack), promote new backlog items to Linear issues, update the project's SDD document if architecture moved, close completed issues. Use the `/linear-project` skill if available, otherwise the Linear MCP tools directly.

Never duplicate repo documents into Linear — summarize and link. Linear content is written in English.

## Outcome gauges

The session orchestrator reads this at every session start to build the big
picture.

- **Anchor:** legacy form, where one Linear project is the Epic:
  *Smaily Connect for WooCommerce — v3 rewrite* (P-PRO-215).
- **Shape: TREND.** The work is open-ended (pilot stores, merchant requests,
  releases), so there is **no target date and no milestones**. Erkki decided
  this on 2026-09-29: "tähtaega pole — näita progressi ajas", and reconfirmed
  it on 2026-11-27 with the gauge change below. Don't ask for a date unless
  something makes one likely (a client commitment, a vendor deadline).
- **Gauges** (read-only; print only the numbers, never names or payloads).
  Erkki changed them on 2026-11-27: the outcome is WooCommerce installs
  connected to a Smaily account, and of them the ones with Campaign
  Intelligence connected; wordpress.org's active installs stay as context
  only.
  1. WooCommerce installs connected to a Smaily account, and
  2. of them, the installs with Campaign Intelligence connected — both read
     in the private subscription repo's production database (the
     installation-report receiver). **Production reads are Erkki's:** he runs
     `npm run gauge` in that repo, or this count-only SQL:
     ```
     WITH w AS (
       SELECT i.last_report_at > now() - interval '7 days' AS recent,
              i.last_event <> 'deactivated'
                AND EXISTS (SELECT 1 FROM connections c WHERE c.installation_id = i.id) AS smaily,
              EXISTS (SELECT 1 FROM connections c WHERE c.installation_id = i.id AND c.intelligence_connected) AS ci
       FROM installations i
       WHERE i.product = 'connect_woocommerce' AND i.last_report_at IS NOT NULL)
     SELECT count(*) FILTER (WHERE recent) AS reported_7d,
            count(*) FILTER (WHERE recent AND smaily) AS smaily_connected_7d,
            count(*) FILTER (WHERE recent AND smaily AND ci) AS ci_connected_7d
     FROM w;
     ```
  3. Context: live version and active installs on wordpress.org. Use the
     **1.2** endpoint: the 1.0 `…/info/1.0/smaily-connect.json` has no
     `active_installs` field and prints `None`.
     `curl -s "https://api.wordpress.org/plugins/info/1.2/?action=plugin_information&slug=smaily-connect" | python3 -c "import sys,json;d=json.load(sys.stdin);print(d['version'],d.get('active_installs'))"`
  4. Release cadence (tag and date):
     `gh release list --repo sendsmaily/smaily-wordpress-plugin --limit 5`
- **How to read them:** at session end (the scribe pass), record the latest
  gauge values and the date in STATUS.md's handoff header. The next session
  shows the last 3–4 recorded values as a trend. If the numbers stay flat for
  2+ weeks, say so out loud.
- **Baseline of the Smaily-connected gauge (2026-11-26, the subscription
  receiver):** 212 connected / 211 reported in 7 days; Campaign
  Intelligence connected: not yet measured.
- **Baseline of the wordpress.org context (2026-09-29):** version 3.14.0,
  active installs 2000 (wordpress.org buckets this figure). Latest releases:
  3.14.0 (2026-09-24), 3.13.0 (2026-09-10), 3.12.1 (2026-09-08), 3.12.0
  (2026-09-07), 3.11.3 (2026-09-07).
