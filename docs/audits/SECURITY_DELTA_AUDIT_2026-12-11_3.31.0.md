# Security delta audit — before 3.31.0 (3.30.0..cd8d584)

Follows [`SECURITY_DELTA_AUDIT_2026-12-09_3.30.0.md`](SECURITY_DELTA_AUDIT_2026-12-09_3.30.0.md)
and the 3.30.0 release-gate row in [`INDEX.md`](INDEX.md). Both stay valid for
what they covered. This one covers everything that landed on `main` after
the 3.30.0 tag, ahead of the 3.31.0 release. The code-quality half of the
same pass is [`CODE_QUALITY_DELTA_AUDIT_2026-12-11_3.31.0.md`](CODE_QUALITY_DELTA_AUDIT_2026-12-11_3.31.0.md).

- **Date:** 2026-12-11
- **Baseline:** tag `3.30.0` (`f41cc1d`, the 3.30.0 bump, #469). Delta
  `f41cc1d..cd8d584` on `main`: 8 commits (#470–#477), 74 files,
  +4 250 / −298. The shipped code is **33 files, +1 199 / −151**: PHP under
  `includes/`, `uninstall.php` and `admin/wizard.php` 23 files +978 / −108;
  the admin bundle source without tests 10 files +221 / −43. The rest is
  tests (25 PHP files +2 141, 4 admin test files), the catalogs, DECISIONS /
  STATUS / CLAUDE.md / BACKLOG, the docs site and one walk script.
  - **#472 (CON-520):** the store remembers an unsubscribe, delete or
    complaint made in Smaily (`Smaily\OptOutMemory`: user meta
    `_smaily_opted_out_at`, else a keyed hash of the address in the
    non-autoloaded option `smly_plus_smaily_opt_outs`); a contact sync of a
    remembered address goes only when it unsubscribes; the contact import
    leaves it out; `AutomationConsent` refuses the first-order email and the
    cart reminder to it; the person's own opt-in in the store (checkout,
    registration, My Account, a newsletter form) or an `optin` in Smaily
    forgets it. The sync-back (`ContactReconciler`) now runs in every
    contact sync mode. The personal-data eraser keeps only the keyed hash on
    a suppression list (`smly_plus_smaily_suppressed`); the exporter lists
    both.
  - **#474 (CON-389):** an "AI assistant" menu item (an external link to
    `https://mcp.smaily.com/`, given `target=_blank` + `rel` by a footer
    script) and a Dashboard invitation, closed per user through
    `POST /notices/dismiss` key `mcp_invitation` (user meta
    `smly_dismissed_banners`).
  - **#475 (CON-521):** one Event Log summary row per contact refresh or
    import (`contact.refresh.summary` / `contact.import.summary`, counts and
    times only); `GET /events` answers the janitor's retention days.
  - **#476 (CON-522):** the action log is read with `actions` as one
    comma-separated value; a `{code}` reply throws (`history_refused_<code>`
    on the result hook) instead of reading as an empty log; only the
    asked-for action types move anything.
  - **#471 / #473 (CON-518):** catalogue prices on the tax basis the shop
    shows a guest (`ShopPriceBasis`), and a one-time products import restart
    from `Activation::run()` on a connected store whose bases differ.
  - **#477:** simplifications of #472 / #474 / #475, behaviour unchanged.
    **#470:** STATUS only.
- **Auditor:** Claude (Opus 5.5).
- **Method:** static read of the shipped diff and the code it reaches
  (`OptOutMemory`, `ContactReconciler`, `Smaily\Client::request()` /
  `get_action_log()`, `Flusher::dispatch()`, `AutomationConsent`,
  `BackfillJob`, `HookHandler`'s opt-in paths, `GdprHandler`'s exporter and
  eraser, `uninstall.php`, `NoticesEndpoint` / `AdminSession::admin_check()`,
  `NotificationManager`, `admin/wizard.php`, `EventsEndpoint`, `EventQueue`,
  `BackfillEndpoint`'s cancel, `Activation::resend_prices_on_shop_basis()`,
  `Bootstrap::maybe_run_upgrade()` / `restart_rec_import()`,
  `ShopPriceBasis`, `CatalogPayloadBuilder`, `MemberPriceGroups`,
  `ConnectionHealth`), the React components that render the new data
  (`McpInvitationBanner`, `PromoBanner`, `Dashboard`, `EventLog`), against
  DECISIONS CON-520 / CON-389 / CON-521 / CON-522 / CON-518 and the docs
  site's promises. PHPCS (the project ruleset, and the WordPress DB,
  escaping, nonce and input sniffs on the changed files) and PHPStan were
  run (PHPCS 0 errors; PHPStan no errors). PHPCS / PHPStan / ESLint / TS
  suppressions added in the delta were listed and checked. `npm run
  ci:strict` exit 0 (PHPUnit unit 2350, vitest 663); the integration suite
  on HPOS: 994 tests, 0 failures, 5 skipped. Every finding below was checked against the code at
  `cd8d584`.

## Verdict

**0 Critical, 0 High, 0 Medium, 3 Low, 5 Info.** Nothing to fix before the
release on security grounds. The one changed REST route keeps its guards
(signed-in user, `wp_rest` nonce, `manage_options`, a fixed key list) and a
user can close the AI assistant invitation only for themselves. The new
link opens with `rel="noopener noreferrer"` in both places, and the menu
script prints a JSON-encoded constant only. The opt-out memory never
stores an address in clear: user meta on the user, else
`md5( wp_hash( lower-cased address ) )` in non-autoloaded options; it is in
the exporter and the eraser, and the eraser leaves only the hash. No new
SQL beyond `$wpdb->insert()` / `update()` with formats; no new log line
carries an address, a name or a remote message text; the action log read
puts no credential in the URL and the refused read is reported by code
only. The import restart on update runs only in `Activation::run()` —
behind `UpgradeLock` on `admin_init` / an Action Scheduler queue run, or
on the activation request — never in a shopper's request. The three Lows
are gaps in what the opt-out memory keeps or leaves behind: the user meta
survives uninstall (L1), a salt change silently forgets every hashed
record and the post-erasure suppression list (L2), and deleting a WP user
or changing its address drops or moves its record (L3). **RESULT: 3.31.0
may proceed once Erkki has dispositioned L1–L3** (fix, or accept in
DECISIONS CON-520), and its release gate (Plugin Check on the built ZIP)
is green.

Erkki dispositioned every Low on 2026-12-11 (see "Disposition"): L1 and L3
are fixed on this branch (PR #478), L2 is accepted and documented.

## Findings

| # | Severity | Where | Summary | Before release? |
|---|---|---|---|---|
| L1 | Low | `uninstall.php:206`–`:210`; `includes/Smaily/OptOutMemory.php:40`; `tests/Unit/UninstallCleanupTest.php` | Uninstall deletes neither `_smaily_opted_out_at` (when each customer unsubscribed or was deleted in Smaily) nor is it pinned by the uninstall test | Recommended (one line + a pin) |
| L2 | Low | `includes/Smaily/OptOutMemory.php:234`–`:236` | The durable keys are `md5( wp_hash( … ) )`, keyed with the site's auth salt: rotating the salts makes every address-only record and every suppression-list entry unfindable, with no trace — the store then creates those contacts subscribed again | Needs Erkki's decision (stored format) |
| L3 | Low | `includes/Smaily/OptOutMemory.php:76`–`:84`, `:192`–`:200` | A registered customer's record lives only in its user meta: deleting the WP user drops it, and an email change moves it to the new address and off the old one | Needs Erkki's decision |
| I1 | Info | `includes/Integrations/WooCommerce/HookHandler.php:365`–`:366`; `includes/REST/SignupEndpoint.php` | The public newsletter form forgets a remembered unsubscribe and the post-erasure suppression entry of any address typed into it | No — the form's existing power (CON-478) |
| I2 | Info | `includes/Smaily/ContactReconciler.php:121`–`:141`; `includes/Smaily/OptOutMemory.php:59`–`:88` | Every mode now stores a keyed hash of every address the merchant's Smaily account reports as unsubscribed, deleted or complaining — customers of the store or not | No — CON-520's design; scale is code-quality L1 |
| I3 | Info | `includes/Smaily/Client.php:256`–`:283` | Released 3.30.0 and earlier send the array form of `actions`; whether live Smaily refused it (no unsubscribe ever mirrored) or answered every action type (sends / views read as opt-outs) is unmeasured | Release 3.31.0; measure (CON-522) |
| I4 | Info | `admin/wizard.php:99`–`:128` | The menu item's `target` / `rel` come from a footer script; without JavaScript the link opens in the same tab, still a plain external link | No |
| I5 | Info | `includes/Smaily/RecEngine/ShopPriceBasis.php:46`–`:68` | `shown()` sets `WC()->customer` to null while WooCommerce's tax functions and third-party filters run; a filter that dereferences it throws | No — the row then fails as `not_built` (CON-302), nothing wrong is sent |

### L1 — the opt-out user meta survives uninstall

`OptOutMemory::record()` writes `_smaily_opted_out_at` (a Unix time) on the
WP user whose address Smaily reports as unsubscribed, deleted or
complaining. `uninstall.php` deletes the plugin's other user meta by key
(`_smaily_synced_at`, `_smly_rec_price_group`, and the delta's own
`smly_dismissed_banners`, `:206`–`:210`) but not this one, so after the
merchant removes the plugin every such customer keeps a dated record of an
unsubscribe the plugin no longer uses. The options `smly_plus_smaily_opt_outs`
/ `…_suppressed` and `smly_plus_contact_import_run` are covered by the
`smly_plus_%` sweep. `UninstallCleanupTest` pins neither new user meta key.

**Recommended fix:** `delete_metadata( 'user', 0, '_smaily_opted_out_at', '', true );`
beside the others, and a pin in `UninstallCleanupTest` that reads
`OptOutMemory::USER_META` and `NotificationManager::USER_META_DISMISSED`.

### L2 — a salt change forgets the hashed records

`OptOutMemory::key()` is `md5( wp_hash( strtolower( trim( $email ) ) ) )`.
`wp_hash()` uses the `auth` scheme, i.e. `AUTH_KEY` + `AUTH_SALT` from
`wp-config.php`. Rotating them is standard hardening after a compromise, and
some security plugins rotate them on a schedule. After a rotation:

- every address-only record (`smly_plus_smaily_opt_outs` — guests, and any
  address without a WP user) no longer matches its address, so
  `holds_back()` / `remembers()` answer false and the next status-less sync
  (a guest order in "All customers" with guests, the purchase marker) or a
  cart reminder / first-order email creates the contact in Smaily as
  SUBSCRIBED — the exact case CON-520 closes;
- every suppression-list entry an erasure left (`smly_plus_smaily_suppressed`)
  stops holding the erased address back, in every mode;
- the exporter no longer finds them, and the eraser cannot remove them (they
  become orphans until uninstall).

Nothing logs it, and the docs site promises "your store doesn't add that
person to Smaily again". User-meta records (registered customers) are not
affected. The plugin's other `wp_hash()` keys (the stock-alert counters and
`PrivacyRequests::anonymous_id()` queue entity ids) are short-lived, where a
rotation costs nothing.

**Recommended fix (needs Erkki — it changes the stored format):** key the two
options with a plugin-owned secret stored once (for example a random
`smly_plus_opt_out_key` option created on first use, never rotated with the
salts), with a one-time re-key on upgrade of the entries that still match
the current salts; or accept the limit in DECISIONS CON-520 and on the docs
site.

### L3 — a deleted or re-addressed user loses its record

A registered customer's record is only the user meta (`record()` writes the
option entry only when no WP user has the address, `:76`–`:84`; `dated()`
reads the option first, then the user, `:192`–`:200`). So:

- **deleting the WP user** (Users → Delete, a "delete my account" plugin,
  WooCommerce's account removal — anything but the personal-data eraser)
  deletes the meta with it; the address is then remembered nowhere, and a
  later guest checkout or cart reminder can create it subscribed again;
- **changing the user's email** keeps the meta on the user, so the new
  address reads as remembered (its contact sync is held back although it
  never unsubscribed — the fail-safe direction) and the old address, which
  did unsubscribe, is forgotten.

**Recommended fix (needs Erkki — it adds stored entries the decision did not
name):** on `delete_user` move a dated record to the hashed option under the
user's address; on `profile_update` with a changed `user_email` move it to the
old address's hash. Or accept both in DECISIONS CON-520.

### Info notes

- **I1:** `enqueue_form_signup()` (the public `POST /signup` route) calls
  `OptOutMemory::forget( $email )` after it queues the subscribe. Anyone who
  types an address can therefore clear its remembered unsubscribe and its
  post-erasure suppression entry. But the same request already queues
  `is_unsubscribed` 0 for that address, which re-subscribes it in Smaily —
  the form's power before this delta (CON-478, bounded by the form's welcome
  limits and the signed form token), and the reason the forget is consistent.
  Double opt-in on the Smaily side is the mitigation if a merchant needs one.
- **I2:** the reconciler records every `optout` / `delete` / `complaint` the
  account's action log reports, for any address — including subscribers who
  never shopped in the store — and since this delta in every mode (before,
  only "Subscribers only" read the log at all). The store keeps keyed
  hashes, never the addresses, and the exporter / eraser find them from the
  address. A pseudonymous record of third parties is still personal data;
  DECISIONS CON-520 records the design. The size is code-quality L1.
- **I3:** CON-522 (DECISIONS) records that 3.30.0 and earlier send
  `actions[0]=…`, and that the live answer to that form is not measured. The
  July F3-48 walk saw an empty log, which is what a `{code}` refusal turned
  into — consistent with the sync-back never having read an unsubscribe on
  any store, though an empty window reads the same. If live Smaily instead
  answered every action type, consent-mode stores had `user_newsletter`
  cleared by sends and views. The fix is on `main` (#476) and ships with
  3.31.0; the human probe CON-522 names (STATUS handoff (1)) decides whether
  any store needs a repair, which this delta does not contain.
- **I4:** WordPress prints a submenu whose slug is a URL as a plain
  `<a href='https://mcp.smaily.com/'>`; the footer script
  (`smaily_connect_print_mcp_menu_script()`, `wp_print_inline_script_tag()`,
  the URL through `wp_json_encode()`) only adds `target` and `rel`. The
  script runs on every admin page for a user who sees the item. Without
  JavaScript the link opens in the same tab with a referrer — the admin URL
  of the page it was clicked on — which is harmless.
- **I5:** `ShopPriceBasis::shown()` stores the current `WC()->customer`, sets
  it to null, pins the tax location to the store's base with a
  `PHP_INT_MAX` filter, and restores both in `finally`. WooCommerce's own
  tax code checks for an empty customer; a third-party filter on the tax
  path that assumes one throws, which the flusher's `row_to_object()` turns
  into a failed `not_built` row (CON-302). Rows are built in Action
  Scheduler, never in a shopper's render.

## Confirmed clean

- **`POST /notices/dismiss`:** `AdminSession::admin_check()` — signed in, a
  valid `wp_rest` nonce in `X-WP-Nonce`, `manage_options`; the key must be in
  the fixed `KEYS` list (`ci_invitation`, `mcp_invitation`), anything else is
  `400 unknown_key`. `mcp_invitation` writes only the current user's meta
  (`get_current_user_id()`), never another user's; a request without a user
  writes nothing. Pinned by `InvitationBannersTest` (another admin is still
  invited; a non-admin gets 403) and `NotificationManagerTest`.
- **The AI assistant entries:** shown only while a Smaily marketing account
  is connected (`ReportBuilder::main_credentials()`), to `manage_options`.
  The URL is a constant (`Constants::MCP_URL` / `SMAILY_MCP_URL`); no
  credential, token or store data is sent or appended. The banner's
  **Connect** link and the menu item carry `target="_blank"` and
  `rel="noopener noreferrer"` (`banners.test.tsx`, `AdminMenuTest`).
- **Event Log summary rows:** `record_summary()` stores counts, times and a
  fixed result word in `last_response`, entity id `''`, no payload; the
  React list renders them as text (no `dangerouslySetInnerHTML`); an
  unknown result word is printed as text. `GET /events` adds the janitor's
  retention days (two filtered ints); the route's guards are unchanged.
- **Opt-out memory storage:** the address is never stored — user meta on the
  user, else a keyed hash; both options are written with autoload off and
  only on a change; the eraser removes the dated record and the user meta
  and keeps only the hash, the exporter lists both
  (`opt_out_export_items()`); both options are in the `smly_plus_%` uninstall
  sweep and in `EnvScrub`'s flush list. The Event Log's held-back rows carry
  the reason code `smaily_opt_out` and the plugin's own note.
- **Forget paths:** only the person's own act forgets — the storefront
  opt-in flag (`run_as_storefront_optin()`), `record_newsletter_optin()`, a
  ticked checkout box (`sync_order_contact( …, true )`), the newsletter form,
  or an `optin` in Smaily's log. A staff edit or an import does not; its
  subscribe is held back at send time (`Flusher::dispatch()`, at every
  attempt).
- **Action log read:** `GET https://<subdomain>.sendsmaily.net/api/history.php`
  with `since_seq_id`, `limit` and `actions` in the query, credentials only in
  the `Authorization` header; the exchange record never holds the header and
  drops the reply's `message`. A `{code}` reply throws an `ApiException`
  built by the plugin (an integer, CON-301), announced as
  `history_refused_<code>` — `ConnectionHealth::CODE_PATTERN` accepts it and
  maps anything else to `unknown`. The reconcile debug line adds
  `smaily_code=<int>`. Only `optin` / `optout` / `delete` / `complaint` rows
  move a flag or the memory.
- **Logs:** the new debug lines carry counts (`opted_out_in_smaily=`), the
  account key, error class + `file:line` and Smaily's numeric code — never
  an address, a name or a remote text.
- **Upgrade-time import restart:** `resend_prices_on_shop_basis()` runs only
  from `Activation::run()` — `register_activation_hook` (an admin request)
  or `Bootstrap::maybe_run_upgrade()` behind `UpgradeLock` on `admin_init` /
  `action_scheduler_before_process_queue` (the background variant catches
  and logs `Throwable`s) — after the migrations, gated on `is_connected()`,
  WooCommerce taxes and `Migrator::schema_failed()`; it sends nothing itself
  (the import's own gates apply) and runs once per marker
  (`smly_rec_price_basis_checked`, swept by uninstall's `smly_rec_%`).
- **CON-518 price conversion:** WooCommerce's own `wc_get_price_including_tax()`
  / `…_excluding_tax()` at the store's base location; no request data, no
  user switching beyond the temporary `WC()->customer` swap (I5).
- **Suppressions:** one `phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped`
  (an integer in the plugin's own exception text) and one
  `@phpstan-ignore-next-line` (`WC()->customer = null`, stubs say non-null) —
  both with a correct reason. No `eslint-disable`, `@ts-ignore` or
  `@ts-expect-error` added to shipped code.

## Release gate — not part of this audit

No ZIP was built and Plugin Check was not run. The code-quality report lists
the accepted warnings that move and predicts no new ones.

## Conclusion

The delta adds no new public route and no new SQL; its one changed admin
route keeps its guards and its per-user write. The opt-out memory meets the
"never the address" rule and is in the privacy tools. What it does not yet
do is outlive the events that silently void it — a salt rotation (L2), a
user deletion or an email change (L3) — and its user meta is left behind by
uninstall (L1). Erkki decides whether to close them before 3.31.0.

## Disposition (2026-12-11, Erkki)

| # | Disposition |
|---|---|
| L1 (Low) | **Fixed in `49e6af6`** (PR #478) — `uninstall.php` deletes `_smaily_opted_out_at` beside `smly_dismissed_banners`; `UninstallCleanupTest::test_deletes_the_opt_out_and_dismissed_banner_user_meta` pins both keys from their class constants (fails without the line). |
| L2 (Low) | **Accepted and documented in `a87da91`** — a salt rotation is rare, and an unkeyed hash (or one under a key stored beside the hashes) would be weaker pseudonymisation. DECISIONS "CON-520" addendum; one sentence in the docs site's "Unsubscribes and deletes in Smaily" paragraph (EN + ET), for Erkki's proofread. No code change. |
| L3 (Low) | **Fixed in `48068ee`** — `OptOutMemory::on_user_deleted()` (`delete_user`, `wpmu_delete_user`) copies a deleted user's record, with its date, to the hashed option under its address; `on_profile_update()` (`profile_update`) adds the OLD address there when the email changes, the meta staying on the user. The same new consent clears either; the exporter and the eraser find them by address; an erasure keeps its suppression behaviour. Unit `OptOutMemoryTest` (4 tests) and integration `SmailyOptOutMemoryTest::test_a_deleted_customer_stays_held_back_under_the_address` / `…::test_an_email_change_keeps_the_old_address_held_back` (both fail with the hooks unbound). DECISIONS "CON-520" addendum; CLAUDE.md CON-520 note. |
| I1–I5 | Accepted as written (Info). I3's probe stays STATUS handoff (1). |
