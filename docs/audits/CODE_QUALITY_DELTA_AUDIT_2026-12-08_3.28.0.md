# Code-quality delta audit — before 3.28.0 (3.27.0..bcce482)

The code-quality half of the pre-3.28.0 pass. The security half, the delta
description (commits, sizes) and the release-gate note (no ZIP built,
Plugin Check expectation) are in
[`SECURITY_DELTA_AUDIT_2026-12-08_3.28.0.md`](SECURITY_DELTA_AUDIT_2026-12-08_3.28.0.md).

- **Date:** 2026-12-08
- **Baseline:** main `100421e` (3.27.0). Delta `100421e..bcce482` on `main`
  (#411–#428): 18 commits, 94 files, +6 677 / −749; shipped code 43 files,
  +2 041 / −388.
- **Auditor:** Claude (Opus 5.5).
- **Method:** read of the shipped diff for correctness, robustness,
  duplication and naming against the codebase's rules (CLAUDE.md "Architecture
  pattern", the one-accessor rules, "Background jobs run the new code before
  the upgrade", CON-301), test coverage of each change and of its risky paths,
  and the docs the change should have moved. A focused pass on which orders
  each transactional email and each suppressed WooCommerce email covers after
  CON-500 / CON-502, and on the one-time form-workflow step's cost.

## Verdict

**0 High, 1 Medium, 2 Low, 8 Info.** The delta is well tested — unit and
integration cases for every PR, the public route's guards one by one
(`SignupEndpointTest`), the signed settings (`SignupFormTest`), the form
signup end to end (`NewsletterSignupTest`), the adoption step
(`FormWorkflowAdoptionTest`), the confirmation's new trigger on both order
storages, the fee slots and the line-summed totals, the §16 release against
the mock, and the erasure of ticked order fields. M1 is a gap between two
rules that each look right alone: the Smaily confirmation now covers only
checkout orders (CON-500), while the WooCommerce emails it replaces — now the
On hold email too (CON-502) — are suppressed for every order, so an order made
in wp-admin or through the REST API that goes On hold gets no email at all.
L1 is the one-time adoption step's unbounded retry. **M1 should be fixed (one
condition) or accepted in DECISIONS before 3.28.0.** **RESULT: 3.28.0 may
proceed** — M1 was fixed by #431 and L1 / L2 by #431 / #432 (see
"Disposition", Erkki 2026-12-08), and Plugin Check on the rebuilt ZIP shows
only the accepted set once I1's copied Discount Rules hook carries a
`phpcs:ignore` and `Tested up to` reads 7.2 (the security report's "Release
gate" and the 3.28.0 row of [`INDEX.md`](INDEX.md)).

## Findings

| # | Severity | Where | Summary | Before release? |
|---|---|---|---|---|
| M1 | Medium | `includes/Smaily/TransactionalSuppression.php:54`, `:91`–`:97`; `includes/Integrations/WooCommerce/TransactionalEmailHookHandler.php:138` | WooCommerce's On hold (new) and Processing emails are suppressed for every order while the confirmation's gate is open, but the Smaily confirmation goes only to checkout orders — an admin or REST order gets neither | Fix, or accept in DECISIONS |
| L1 | Low | `includes/Migration/FormWorkflowAdoption.php:71`–`:92`, `:117`–`:135` | The one-time step has no attempt limit: a run that dies (time, memory) or an insert that fails is retried every hour forever, each time with an unindexed scan of the posts table and up to 1 000 Elementor data blobs in memory at once | Recommended |
| L2 | Low | `tests/Integration/TransactionalEmailsPipelineTest.php:285`; `tests/Integration/NewsletterSignupTest.php`; `tests/Integration/SmailyQueuePrivacyTest.php` | The risky paths of the delta that no test pins: WooCommerce's own email for a non-checkout order (M1), the welcome code on a form welcome (security L2), the `entity_id` left after an erasure (security L3) | Recommended with the fixes |
| I1 | Info | `includes/Smaily/CartPayloadBuilder.php:353`–`:361`; `integrations/woocommerce/helper.class.php:17`–`:33` | The Discount Rules for WooCommerce reduction now exists twice | No |
| I2 | Info | `includes/REST/RequestThrottle.php:14`–`:19` | The docblock names two public routes; four use it (relay, recommendations, land, signup) | No |
| I3 | Info | `includes/REST/SignupEndpoint.php:103`–`:119`, `:190` | Every refusal past the form's own codes answers JSON to a plain HTML form post; the shopper sees `{"ok":false,…}` | No — with security L4 |
| I4 | Info | `uninstall.php:104`–`:128` | Uninstall does not sweep the `smly_form_welcome_*` (24 h) and `smly_signup_rl_ip_*` (60 s) transients; both expire by themselves | No |
| I5 | Info | `includes/Integrations/WooCommerce/HookHandler.php:689` | The first-order email's `order_total` changes from `99.99` to `99.99 EUR`; it is also written to the Smaily contact, so a segment on it as a number stops matching | No — release notes |
| I6 | Info | `includes/Migration/FormWorkflowAdoption.php:244` | Adopting the forms' workflow switches the welcome on for every welcome source (checkout tick, registration, My Account), not only the forms | No — release notes |
| I7 | Info | `includes/REST/SignupEndpoint.php:152`–`:159`; `includes/smaily-helper.class.php:400`–`:405` | The store origin is built from `home_url()` in two places | No |
| I8 | Info | `languages/smaily-connect.pot:560`, `:970` (and `-et.po`) | The catalogs still carry the removed form strings ("Autoresponder ID", "Select an autoresponder …") until a container `bin/build-i18n.sh` run | No |

### M1 — an order not placed at the checkout loses WooCommerce's On hold email

CON-500 keeps the Smaily order confirmation to orders placed at the store's
checkout: `on_order_status_changed()` queues it only when
`PaymentReminderCheck::placed_at_checkout( $order )` (`created_via` `checkout`
or `store-api`, `TransactionalEmailHookHandler.php:138`). CON-502 adds
WooCommerce's "Order on hold" email to the suppressed set
(`TransactionalSuppression.php:54`), under the same rule as "Processing
order": `filter_order_confirmation()` (`:91`–`:97`) returns `false` whenever
`TransactionalGate::resolve_if_open( order_confirmation, $order )` finds a
workflow — the switch, the trigger toggle, a mapping and complete credentials.
It never looks at `created_via`.

So, with the Smaily confirmation on:

- an order made in wp-admin (`created_via` `admin`) or through the REST API
  (`rest-api` — a POS, a marketplace connector, a headless checkout) that
  goes to On hold, e.g. a phone order paid by bank transfer, gets no email:
  WooCommerce's On hold email (which carries the bank details) is suppressed,
  and no Smaily confirmation is queued. Before 3.28.0 that customer got
  WooCommerce's On hold email;
- the same holds for "Processing order" on such orders — but that gap is
  older: before CON-500 the confirmation came from the checkout hooks, which
  never fire for those orders, while the Processing email was already
  suppressed.

`test_an_order_not_placed_at_the_checkout_gets_no_confirmation`
(`TransactionalEmailsPipelineTest.php:285`) pins that no Smaily row is
queued, but no test asks whether WooCommerce's own email still goes out for
that order. DECISIONS CON-500 says "Closed gate: WooCommerce's own email, as
before" and the scope "only an order placed at the store's checkout", which
reads as if WooCommerce's email stays for the rest.

**Recommended fix:** in `filter_order_confirmation()`, suppress only when the
order is one the confirmation covers — return `$enabled` when `$order` is a
`WC_Order` and `! PaymentReminderCheck::placed_at_checkout( $order )` (a
null order keeps today's answer). One condition closes both the new On hold
gap and the older Processing one. Pin it with an integration case: an
`admin` order with the gate open moves to On hold → WooCommerce's On hold
email is enabled. Or record the gap in DECISIONS CON-500 and the docs.

### L1 — the one-time adoption step can retry forever

`FormWorkflowAdoption::ensure_scheduled()` runs from the hourly
recurring-jobs check and schedules one action whenever `OPTION_DONE` is not
set and none is pending (`:71`–`:80`). `run()` sets `OPTION_DONE` only at the
end; it returns without it when `adopt()`'s insert fails (`:91`–`:92`), and a
run that PHP stops (time or memory limit) never reaches it either. There is
no attempt count, so such a store retries every hour for good. Each attempt
costs:

- `post_content LIKE '%…%'` over `wp_posts` with `post_type <> 'revision'`
  (`:117`–`:124`) — no index serves it, so the whole table is read; on a
  store with legacy order storage that table also holds every order;
- `get_col()` of up to 1 000 `_elementor_data` values (`:129`–`:135`) held
  in memory together, each decoded with `json_decode()` — Elementor data of
  one page can be hundreds of kilobytes.

On a normal store the step finds a handful of forms and runs once. The shape
to copy is `LegacyOrderDateIndex`'s (CLAUDE.md, CON-259): count an attempt
before the work, stop after three, record the failure. Reading the
Elementor rows by id in small batches (ids first, then one value at a time)
removes the memory peak.

### L2 — the delta's risky paths without a test

Each of these is a path a reviewer would expect pinned; each finding's fix
should bring its case:

- WooCommerce's own On hold / Processing email for an order not placed at
  the checkout (M1);
- whether a form welcome gets the configured welcome discount code (security
  L2) — today it does, and nothing says so;
- the `entity_id` of a form row after an erasure (security L3) —
  `SmailyQueuePrivacyTest` checks the payload, not the entity id.

### Info notes

- **I1:** `CartPayloadBuilder::sale_price()` copies the Discount Rules for
  WooCommerce check and reduction from `Helper::get_current_price_with_tax()`
  (which the RSS feed still uses) instead of calling it: the copy uses
  `wc_get_price_including_tax()` (the email's "tax included whatever the shop
  shows", CON-495), the original `wc_get_price_to_display()`. A shared helper
  with the price function as a parameter would keep one copy.
- **I2:** `RequestThrottle`'s docblock says it is "the throttle the two
  public routes share — the browse relay and the storefront
  recommendations"; `/land` (CON-250) and now `/signup` use it too.
- **I3:** `refuse()` answers `{ok: false, error}` with 404 / 429 / 403 / 400.
  For a plain HTML form post that is a page of raw JSON. Only the code paths
  past the signed settings can 303 back (they need the failure page), but a
  429 and a 403 come after nothing the shopper did wrong; see security L4.
- **I4:** the welcome cooldown and the signup throttle are transients keyed
  by a keyed hash (no address in clear) with finite lifetimes, so the residue
  after an uninstall expires within a day. The `/relay` and `/land` counters
  are left the same way; a `_transient_smly_` sweep would cover all of them.
- **I5:** `maybe_enqueue_first_order()` sends `order_total` as
  `EmailParameters::amount()` (CON-495; the comment above it says only
  `order_id` and `order_currency` keep their values). Automation fields are
  written to the Smaily contact (the reason CON-495 leaves unknown contact
  fields out), so the contact's `order_total` becomes text with a currency
  code. Templates and segments that use it as a number need the release
  notes' warning; the transactional emails keep `order_total_raw`, the
  first-order email has no raw twin.
- **I6:** `adopt()` sets `smly_plus_welcome_enabled`. Before 3.28.0 the
  forms' workflow ran only for form signups; after the adoption the same
  workflow is the welcome of every source the welcome covers, so a store that
  never switched the welcome on starts sending it to checkout and
  registration opt-ins too. DECISIONS CON-478 chose this; the release notes
  and the admin notice should say it (the notice says "the welcome email is
  switched on", not which signups it now covers).
- **I7:** `SignupEndpoint::store_origin()` rebuilds the scheme + host +
  port of `home_url()` that `Helper::get_current_url()` already builds.
- **I8:** the hand-edited catalogs keep the msgids of the removed widget
  and Elementor controls ("Autoresponder ID", "Select an autoresponder if
  you want to target a specific automation workflow.", the Elementor note);
  "No autoresponder" is still used by the Contact Form 7 screen. A container
  `bin/build-i18n.sh` run drops them (CLAUDE.md: never regenerate on the
  host).

## Confirmed clean

- **Tests:** `SignupEndpointTest` (each guard in order, the honeypot, the
  cache header, both origin paths), `SignupFormTest` (tampered value,
  tampered signature, field rows), `NewsletterSignupTest` (contact sync off,
  language branching, the 24 h cooldown, the welcome filter's veto, a cached
  form for another visitor, an old saved workflow ignored, refusals queue
  nothing), `FormWorkflowAdoptionTest`, `TransactionalOrderFieldsTest` (unit
  + integration: the name rules, HTML / long / nested values refused, the
  sample's scope), `TransactionalEmailsPipelineTest` (the confirmation on the
  first paid / on-hold arrival for both checkout kinds, one per order, none
  for admin / REST orders, the On hold fallback), `TransactionalPayloadBuilderTest`
  (fee slots, line rounding, the sums adding up), `EmailParametersTest`,
  `SetupExchangeTest` + `RecEngineSetupExchangeTest` (the §16 call with the
  reply's key, its failure swallowed, no health result), the React tests for
  the order-fields card and the minimum cooldown. New options are in
  `EnvScrub`'s flush list (the two autoload=false adoption options, the cooldown transients).
- **One accessor each:** the common parameters live in `EmailParameters`
  (welcome, first-order, cart, transactional); the merge-tag rule is
  `TransactionalPayloadBuilder::EXTRA_KEY_PATTERN`, shared with
  `TransactionalOrderFields::tag()`; the checkout scope is
  `PaymentReminderCheck::placed_at_checkout()`, made public rather than
  copied.
- **Compatibility:** a confirmation row from before CON-500 has no
  `to_status` and keeps the Processing fallback; the once-per-order marker
  also stops a second confirmation for an order confirmed at checkout before
  the update; old names (`store`, `order_id`, `order_currency`,
  `site_title`) keep their values; a saved form workflow is ignored without a
  warning; a theme's own copy of `smaily-public-basic.php` still gets
  `subdomain` and an empty `autoresponder_id`.
- **Background work:** the adoption step runs only in Action Scheduler and
  reads no table a migration adds (CLAUDE.md "Background jobs run the new
  code before the upgrade"); its group is in `Deactivation::AS_GROUPS`.
- **Docs moved with the code:** DECISIONS (CON-478, CON-500 + CON-502,
  CON-501, CON-503, CON-495, CON-506), CLAUDE.md, the docs site (EN + ET
  pairs, ET waiting for the proofread) and STATUS for every merge.
- **Dev tooling (not shipped):** `bin/run-integration-tests.sh` runs under
  `set -euo pipefail`, so `… | tee … || suite_rc=${PIPESTATUS[0]}` keeps
  phpunit's exit code; the no-test check reads a file, not a `grep -q` pipe.

## Disposition (2026-12-08, Erkki)

| # | Disposition |
|---|---|
| M1 (Medium) | **Fixed in PR #431, merged as main `fdcadce`** — the suppression returns WooCommerce's own setting for an order `PaymentReminderCheck::placed_at_checkout()` does not accept, so an order made in wp-admin or through the REST API keeps WooCommerce's On hold and Processing emails. |
| L1 (Low) | **Fixed in PR #432, merged as main `da62d1a`** — the step stops after 3 attempts and reads the Elementor data 20 values a query. |
| L2 (Low) | **Fixed in PRs #431 and #432** — `TransactionalEmailsPipelineTest` pins WooCommerce's own email for a non-checkout order (#431); `NewsletterSignupTest` pins the code cap and the row name after an erasure (#432). |
| I1 | Accepted, no change for 3.28.0; a shared price helper is a STATUS follow-up. Its copied filter call drew a Plugin Check warning at the release gate; it now carries a `phpcs:ignore` with the reason (`cb8d619`). |
| I2 | Fixed in PR #432: the docblock names every caller. |
| I3 | Fixed in PR #432 with security L4: every refusal past the account check answers with a 303 to the form's failure page. |
| I4 | Accepted, no change for 3.28.0 (both transients expire by themselves). |
| I5 | Accepted — in the 3.28.0 release notes (`readme.txt` changelog: `order_total` is text with a currency code, and a segment that uses it as a number stops matching). |
| I6 | Accepted — in the 3.28.0 release notes (`readme.txt` changelog: the adopted workflow switches the welcome on for every signup it covers). |
| I7 | Accepted, no change for 3.28.0; a STATUS follow-up. |
| I8 | Accepted, no change for 3.28.0; a container `bin/build-i18n.sh` run drops the strings (STATUS follow-up). |
