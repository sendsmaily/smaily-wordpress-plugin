# Security delta audit — before 3.28.0 (3.27.0..bcce482)

Follows [`SECURITY_DELTA_AUDIT_2026-11-27_3.27.0.md`](SECURITY_DELTA_AUDIT_2026-11-27_3.27.0.md)
and the 3.27.0 release-gate row in [`INDEX.md`](INDEX.md). Both stay valid for
what they covered. This one covers everything that landed on `main` after
3.27.0, ahead of the 3.28.0 release. The code-quality half of the same pass
is [`CODE_QUALITY_DELTA_AUDIT_2026-12-08_3.28.0.md`](CODE_QUALITY_DELTA_AUDIT_2026-12-08_3.28.0.md).

- **Date:** 2026-12-08
- **Baseline:** main `100421e` (the 3.27.0 publish record, #410; the
  3.27.0 tag `46f47ef` ships the same plugin code). Delta `100421e..bcce482`
  on `main`: 18 commits (#411–#428), 94 files, +6 677 / −749. The shipped
  code (PHP under `includes/`, `integrations/`, `public/`, the newsletter
  block's PHP and source, the admin bundle source without its tests) is
  **43 files, +2 041 / −388** (PHP 28 files +1 759 / −312; TypeScript, JS
  and `block.json` 15 files +282 / −76); the rest is tests, the catalogs,
  the contract copy, STATUS / DECISIONS / CLAUDE.md, the docs site and
  `bin/`.
  - **#427 (CON-478):** a new PUBLIC write route `POST /signup`
    (`REST\SignupEndpoint`); the four newsletter forms post there with
    their settings signed (`Smaily\SignupForm`, HMAC-SHA256 under
    `wp_salt( 'nonce' )`); `HookHandler::enqueue_form_signup()` queues a
    subscribing `contact.sync` and, with the welcome on, a welcome with
    `force_opt_in` true, at most one per address per 24 h; a one-time
    Action Scheduler step (`Migration\FormWorkflowAdoption`) reads post
    content, Elementor data and widget options and may adopt the forms'
    workflow as the welcome's.
  - **#416 / #418 (CON-501):** a new admin route
    `GET /transactional/order-fields`; order meta discovery with a
    secret-name rule; the example values (customer data) go to the admin;
    option `smly_plus_transactional_order_fields`; ticked fields ride every
    transactional email.
  - **#426 (CON-503):** the setup exchange calls §16 with the reply's own
    key when it refuses a link to another account's engine store.
  - **#414 (CON-500) / #419 (CON-502):** the order confirmation moves to
    the first status change into Processing, Completed or On hold, for
    checkout orders only; WooCommerce's On hold email is suppressed too.
  - **#421 (CON-495), #424 (CON-506):** the common email parameters, the
    amount format `99.99 EUR`, fee slots, totals summed from the lines.
  - **#425 (CON-504):** the engine's `min_cooldown` shown in the admin.
  - **#412 (CON-476):** TranslatePress's `trp_language` user meta as a
    preferred-language source. **#411 (CON-324):** notice copy.
  - **#413:** contract sync v1.37.2 → v1.40.3 (doc only). **#415, #420,
    #428:** wp-env memory, the integration wrapper's container pick, the
    snapshot guard (dev tooling, not shipped). **#417, #422, #423:** docs.
- **Auditor:** Claude (Opus 5.5).
- **Method:** static read of the shipped diff and the code it reaches
  (`RequestThrottle`, `AdminSession::admin_check()`, the REST route list,
  `EventQueue` enqueue / erasure / redaction, `Flusher` → `AutomationRouter`
  → `DiscountCodeIssuer` / `AutomationDiscount::issue()`, `ProfilingConsent::
  is_allowed()`, `RecEngine\Client::request_url()` and its tenant-refusal
  write, `SetupExchange::exchange()`, `TransactionalSuppression` /
  `TransactionalGate`, `uninstall.php`, `QueueJanitor` retention, the three
  renderers of the forms and `Helper::get_current_url()`), against
  DECISIONS CON-478 / CON-500 (+ CON-502 addendum) / CON-501 / CON-503 /
  CON-495 / CON-506 and the contract's §1 / §16. PHPCS / PHPStan / ESLint /
  TS suppressions added in the delta were listed and checked. Every finding
  below was checked against the code at `bcce482`.

## Verdict

**0 Critical, 0 High, 0 Medium, 4 Low, 6 Info.** No finding blocks the
release on its own. The new public route keeps its stated guards (no account
→ 404, per-address throttle, same-origin check, signed settings, honeypot,
address check, `no-store`), logs and stores nothing beyond its queue rows, and
answers only codes. The four Lows are around that route: the signature binds
the settings to "rendered by this site", not to "chosen by an admin" (L1); a
configured welcome discount code now goes to anyone who posts the form (L2);
the queue rows carry an unkeyed hash of the address that the erasure keeps
(L3); and the throttle's sliding window closes the form for every shopper of
a store whose server does not see the shopper's address (L4). **RESULT: 3.28.0
may proceed** — Erkki dispositioned L1–L4 and the code-quality report's M1 on
2026-12-08 (see "Disposition": all fixed by #431 / #432, L2 capped as he
decided), and Plugin Check on the rebuilt ZIP shows only the accepted set
(see "Release gate"). The integration suite is green on WordPress 7.2, the
new baseline, after two tests stopped reading WordPress internals that 7.2
changed (recorded there; the store's output was right).

## Findings

| # | Severity | Where | Summary | Before release? |
|---|---|---|---|---|
| L1 | Low | `includes/Smaily/SignupForm.php:54`, `:86`; `includes/Integrations/WooCommerce/HookHandler.php:325`; `includes/REST/SignupEndpoint.php:179` | The site signs whatever a block, shortcode or Elementor widget renders, so a Contributor (in a preview) can mint settings with any contact field and any return page, and then write those fields to any address in the store's Smaily account | Erkki decides |
| L2 | Low | `includes/Integrations/WooCommerce/HookHandler.php:349`–`:355`; `includes/Smaily/Flusher.php:438`; `includes/Integrations/WooCommerce/AutomationDiscount.php:312` | A configured welcome discount code now goes to every form signup: one POST per address, so plus-addressing gives one code per POST | Erkki decides (at least a release note) |
| L3 | Low | `includes/Integrations/WooCommerce/HookHandler.php:338`; `includes/Smaily/EventQueue.php:445` | A form row's `entity_id` is `form:` + 16 hex characters of an unkeyed SHA-256 of the address, and the erasure keeps it (it nulls `contact_key` for the same reason) | Recommended (one line) |
| L4 | Low | `includes/REST/SignupEndpoint.php:107`; `includes/REST/RequestThrottle.php:27`–`:31` | Each hit re-arms the 60 s window, so behind a proxy that hides the shopper's address one bucket of 5 serves every shopper and a trickle of posts keeps it closed | Recommended |
| I1 | Info | `includes/Integrations/WooCommerce/HookHandler.php:339`–`:355` | Single opt-in: anyone can subscribe or resubscribe any address and start its welcome with `force_opt_in` once a day | No — product decision (CON-478) |
| I2 | Info | `includes/REST/SignupEndpoint.php:142`–`:150` | The `Sec-Fetch-Site` / `Origin` check stops a browser on another site, not a script; the throttle and the cooldown are the real bounds | No — by design |
| I3 | Info | `includes/Integrations/WooCommerce/HookHandler.php:350`–`:351` | The welcome cooldown is read, then written: parallel posts of one address can start more than one welcome | No |
| I4 | Info | `includes/Smaily/TransactionalOrderFields.php:58`; `includes/REST/TransactionalOrderFieldsEndpoint.php:54` | The secret-name rule is a blocklist; common national-ID key names (`pesel`, `personas_kods`, `asmens_kodas`, `idcode`, `personal_id`, `birth`, `dob`) are not on it | No |
| I5 | Info | `includes/smaily-api.class.php:66`–`:75` | `GET /smaily/v1/autoresponders` (Editors, `edit_posts`) has no caller since the block lost its workflow menu | No — remove later |
| I6 | Info | `includes/Smaily/RecEngine/SetupExchange.php:312`, `:318` | Only the `account_mismatch` refusal releases the engine's new connection; a `prefix_invalid` refusal still leaves one | No — out of scope in DECISIONS CON-503 |

### L1 — the signature binds the settings to "rendered here", not to "chosen by an admin"

DECISIONS CON-478 says the signed settings mean "a request can neither add a
contact field (the plugin's own `smaily_rec_profiling`, say) through the
store's authenticated API nor send the shopper to another site". The route
does take only signed settings (`SignupForm::read()`, `hash_equals`), but the
site signs every form it renders: the block's attributes (`hiddenFields`,
`successURL`, `errorURL`), the shortcode's `success_url` / `failure_url` and the
Elementor widget's settings, all of which live in post content or post meta.
A Contributor can put the block or the shortcode into a draft and open its
preview; WordPress renders it and the page carries a valid signed value with
the hidden fields and return pages the Contributor chose. An Author, a Shop
manager (shortcodes in a product description) or anyone allowed into Elementor
can do the same on a published page.

With that value, a scripted client (it sets `Sec-Fetch-Site: same-origin`
itself, I2) can then write those fields to any address at 5 per minute per
address it posts from. `enqueue_form_signup()` removes only `email`,
`language` and `is_unsubscribed` (`HookHandler.php:325`); every other name is
sent to the contact in the store's Smaily account — `smaily_rec_profiling`
included, so a contact's profiling objection (`'0'`, read by
`ProfilingConsent::is_allowed()`) can be set back to `'1'` in Smaily. The
return pages go through `esc_url_raw()` only (`SignupEndpoint.php:180`), so a
minted value can also send the shopper to another host; that redirect only
fires for a same-origin post, i.e. from a page of the store, so it is of
little use on its own.

Before CON-478 anyone could post any field straight to Smaily's opt-in
address, so this is narrower than before, and the roles involved are
semi-trusted. It is listed because the decision states a guarantee the code
gives only against anonymous requests.

**Recommended fix (route side, so it holds whoever rendered the form):**
drop reserved names from the signed fields — every `smaily_rec_*` name and
`email`, `language`, `is_unsubscribed`, compared lower-cased — and pass the
return pages through `wp_validate_redirect( $url, home_url( '/' ) )` (the
`allowed_redirect_hosts` filter keeps a merchant's other domain possible).
Or record the limit in DECISIONS CON-478.

### L2 — a configured welcome discount code goes to every form signup

Since CON-199 a merchant can attach a discount code to the welcome. Until
CON-478 the welcome started only on a shopper's own opt-in at checkout, at
registration or under My Account. Now `enqueue_form_signup()` starts it for a
form post (`HookHandler.php:349`–`:355`), and the Flusher asks
`DiscountCodeIssuer` for the code of every welcome row (`Flusher.php:438`),
form rows included. `AutomationDiscount::issue()` makes one single-use coupon
restricted to the address, and reuses an unused one for the same address.

So with a welcome code configured, one POST of a new address yields one
working coupon mailed to that address. Plus-addressing (`me+1@…`,
`me+2@…`) gives an unlimited supply to one inbox, at 5 per minute per
posting address; each code is a `shop_coupon` post that the janitor deletes
only 30 days after it expires (up to a year ahead). Newsletter-signup
codes are farmable on most shops, but merchants who set a welcome code before
3.28.0 set it for checkout and registration opt-ins; DECISIONS CON-478 and the
docs do not say that forms now get it.

**Recommended (Erkki decides):** at least say it in the 3.28.0 release notes
and the docs site (EN + ET). Options to narrow it: issue no code for a
`newsletter_form` welcome unless the merchant opts in, or cap form welcomes
per posting address per day.

### L3 — an unkeyed hash of the address outlives the erasure

`enqueue_form_signup()` names both rows `form:` +
`substr( EventQueue::contact_key( $email ), 0, 16 )` (`HookHandler.php:338`),
and `contact_key()` is a plain `sha256( strtolower( trim( $email ) ) )`. The
eraser deletes the pending rows and redacts the sent ones, setting
`contact_key` to NULL (`EventQueue.php:445`) — but `entity_id` stays. So for
up to 30 days (sent) or 90 days (failed, janitor retention) the table keeps a
64-bit unkeyed hash of an erased address, which anyone with the database can
match against a candidate address. CON-431 chose a keyed hash
(`PrivacyRequests::anonymous_id()`, `wp_hash()`) for exactly this reason.

**Recommended fix:** `'form:' . substr( wp_hash( strtolower( trim( $email ) ) ), 0, 16 )`
— the cooldown key already uses `wp_hash()` — or a constant `form` entity id.

### L4 — the throttle's window slides, and one bucket can serve every shopper

`RequestThrottle::exceeded()` reads the count, adds one and writes it back
with `set_transient( $key, $count, 60 )` on every hit, so every hit re-arms
the 60-second expiry: the counter returns to 0 only after a full minute
without a post. The bucket is `md5( REMOTE_ADDR )`, and `''` (a missing or
non-IP address, e.g. `unix:`) is one shared bucket — the PRO-3620 rule, with
no trust-this-header filter. For `/relay` (120 per minute) that was accepted;
at 5 per minute it decides whether a newsletter form works:

- on a store behind a CDN or reverse proxy that does not restore the
  shopper's address in `REMOTE_ADDR`, every shopper shares one bucket of 5:
  after five signups with no quiet minute between them, every signup is
  refused, and anyone can keep it so with one post every 50 seconds;
- the refusal is a JSON `429` body, not the 303 back to the form, so the
  shopper sees `{"ok":false,"error":"rate_limited"}` (code-quality I3).

**Recommended fix:** a fixed window for this route (write the expiry only
when the count is 1, e.g. keep the window start in the value), answer every
refusal past the account check as a 303 to the failure page with a code, and
say in the docs that a proxied store needs its server's real-IP setting.

### Info notes

- **I1:** the route has no confirmation step: any address can be subscribed
  (`is_unsubscribed` 0) or resubscribed after an unsubscribe, and with the
  welcome on it gets the welcome with `force_opt_in` true, once per 24 h per
  address. In consent mode the daily sync-back (CON-471) then reads that
  Smaily opt-in and sets the registered user's `user_newsletter`. The forms
  did the same through Smaily's public opt-in before (and that address stays
  reachable), so DECISIONS CON-478 keeps it. Double opt-in would close it.
- **I2:** `Sec-Fetch-Site: same-origin`, or a matching `Origin` when the
  header is missing, refuses a browser post from another site (CSRF), not a
  script, which sets both headers at will. The real bounds on abuse are the
  throttle (L4) and the per-address welcome cooldown.
- **I3:** `get_transient( $cooldown ) === false && …` then `set_transient()`
  is not atomic; two posts of one address in the same moment can both start a
  welcome. Bounded by the throttle; an `add_option()`-style claim would make
  it exact.
- **I4:** `GET /transactional/order-fields` is behind `admin_check()`
  (signed in, `wp_rest` nonce, `manage_options`) and shows up to 60
  characters of one order's value per field. The secret-name rule refuses
  names with `pass`, `token`, `card`, `iban`, `isikukood`, `personal_code`,
  `ssn`, `national_id` and more; Baltic and other national-ID keys
  (`pesel`, `personas_kods`, `asmens_kodas`, `idcode`, `id_code`,
  `personal_id`, `birth`, `dob`) pass, so such a field is offered — off until
  ticked, and a ticked one goes to the order's own customer and to Smaily.
  Adding those words costs nothing.
- **I5:** the newsletter block no longer reads `/smaily/v1/autoresponders`;
  no admin or block script calls it now. It still answers any Editor with
  the account's workflow names and ids. Removing it removes the surface.
- **I6:** `release_connection()` runs only in the `account_mismatch` branch;
  a reply refused as `prefix_invalid` leaves the engine's new connection in
  place, as before. DECISIONS CON-503 puts the other refusals out of scope.

## Confirmed clean

- **`POST /signup` (CON-478):** registered `__return_true` with every guard
  in the handler, in the documented order — 404 before any work without a
  main account (`Credentials::has_default()`), the throttle, the origin
  check, the signed settings (`hash_equals` over the base64 value, strict
  `base64_decode`, every decoded field type-checked), the honeypot (answered
  like a signup, nothing queued), one address of at most 254 characters that
  both `FILTER_VALIDATE_EMAIL` and `is_email()` accept. The typed name goes
  through `sanitize_text_field()` and is cut to 255 characters; the language
  through `ContactLanguageResolver::normalize()`. Every answer carries
  `Cache-Control: no-store, private`; a POST is not cached by a page cache.
  Answers carry codes only; nothing is logged; the address is stored only in
  the queue rows (`contact_key` set, so the exporter and the eraser find
  them). The return page falls back to `home_url( '/' )` when
  `esc_url_raw()` empties it (a `javascript:` value). The default return page
  comes from `Helper::get_current_url()`, which takes the scheme and host from
  `home_url()`, never from the request's `Host`.
- **The forms:** the hidden inputs are built from `esc_attr()`'d values
  (`SignupForm::hidden_inputs()`), the action is `esc_url()`'d; a form's own
  workflow choice is ignored (`autoresponder_id` forced to ''); the coupon
  fields of a welcome are overwritten with '' after the hidden fields
  (`array_merge` order), so a hidden field cannot pre-set a code.
- **`force_opt_in`:** read by the Flusher only for a `welcome` row whose
  payload has it `=== true`; only `enqueue_form_signup()` writes it; every
  other trigger keeps PRO-1716's `false`.
- **`FormWorkflowAdoption`:** runs only as its Action Scheduler action
  (group in `Deactivation::AS_GROUPS`), never in a request; every query is
  `prepare()`d with `esc_like()` patterns and fixed table names; the insert
  writes typed values; the notice prints `(int)` ids through `esc_html()`;
  the dismissal deletes it. Its two options are `smly_plus_*` (uninstall
  sweeps them). Cost: see the code-quality report, L1.
- **`GET /transactional/order-fields` (CON-501):** `admin_check()`; no
  engine or Smaily call; the examples are rendered as React text; the saved
  list goes through `TransactionalOrderFields::sanitize()` (each id must map
  to a merge tag that passes the name rule and `EXTRA_KEY_PATTERN`) on the
  admin save route; a ticked value is HTML-escaped and cut to 1 000
  characters in the payload and cannot overwrite a built-in key (`??=`). The
  erasure redacts it with the rest of the row (pinned by
  `SmailyQueuePrivacyTest`).
- **§16 release (CON-503):** called only after `is_allowed_reply()` passed
  (the base URL and every endpoints-map URL on `https://intelligence.smaily.com`),
  so the reply's key never goes to another host; one attempt, 3 s, no
  redirect (`store_uninstall()`); the key stays in memory, the refusal does
  not carry it; `without_result_announcements()` keeps it out of
  ConnectionHealth; failures are logged as `http=… error=…` or class +
  `file:line`. The client is built on the store's `RecEngineSettings`, whose
  `mark_refused()` fires on `403 tenant_inactive` — but contract §16 states
  the endpoint never answers `tenant_inactive`, so the store's own
  connection cannot be marked refused by this call.
- **Payload changes (CON-495, CON-506):** every new text value in the
  transactional payload goes through `escape()` (fee names, `store_name`,
  the plain-text description); amounts are built from floats and the
  order's or store's ISO code; URLs stay unescaped as before
  (`product_url`, `store_url`). The automation payloads keep their existing
  escaping (product slots `htmlspecialchars`, links unescaped). Names are
  left out when unknown, so a contact's name is never wiped.
- **Order confirmation (CON-500 / CON-502):** the trigger is a server-side
  status change; the once-per-order marker is written through the order API
  (HPOS-safe); the fallback picks the On hold email from the row's stored
  `to_status`. (Which orders lose WooCommerce's own email: code-quality M1.)
- **CON-476:** `trp_language` is read only when the detector is
  TranslatePress, normalised and clamped like every other source.
- **CON-504:** the minimum is read from the engine's catalogue and shown as
  text; it never blocks a save.
- **Error texts (CON-301):** no new log line, stored reason or REST answer
  carries a remote message.
- **Suppressions:** three `phpcs:ignore EscapeOutput.OutputNotEscaped` on
  `echo` of `SignupForm::hidden_inputs()` (built from `esc_attr()`'d
  values) and one file-level `phpcs:disable` of `DirectQuery` / `NoCaching` /
  `InterpolatedNotPrepared` in `FormWorkflowAdoption.php` (table names from
  `$wpdb` and constants, values prepared). No `@phpstan-ignore`,
  `@ts-ignore`, `@ts-expect-error` or `eslint-disable` was added.
- **Signing key:** `wp_salt( 'nonce' )` with HMAC-SHA256 over the base64
  JSON value. WordPress's own nonces use an MD5 HMAC over a different input
  shape, so no value of one is valid as the other.

## Release gate — not part of this audit

No ZIP was built and Plugin Check was not run during the audit itself. The
**expectation from the code** was 0 ERRORS / 17 WARNINGS, the accepted set,
with `DynamicHooknameFound` moved to `TransactionalPayloadBuilder.php:200`,
`:271` and `HookHandler.php:383`.

**First run, on the bump commit `31be6f7` (2026-12-08):** ZIP 1 150 353 B,
VERIFY OK (43 checks); Plugin Check 2.2.0 **1 ERROR / 18 WARNINGS** —
`outdated_tested_upto_header` on `readme.txt` ("Tested up to: 7.1 < 7.2":
WordPress 7.2 shipped after the 3.27.0 gate) and a new
`NonPrefixedHooknameFound` at `CartPayloadBuilder.php:359` (the Discount
Rules for WooCommerce filter that CON-495 copied, code-quality I1).

**Fixed on the same branch:** `cb8d619` puts a `phpcs:ignore` with its
reason on that call (another plugin's filter keeps that plugin's name —
the line form `MarketingConsent.php:66` already uses); `ed3de29` declares
`Tested up to: 7.2` and moves the integration baseline (`.wp-env.json`) to
WordPress 7.2.

**Second run, on `ed3de29` (2026-12-08, branch `erkki/release-3.28.0`):**
local ZIP built per CLAUDE.md steps 2–6 in the worktree (translations on the
host with `WP_CLI_BIN=vendor/bin/wp`; the regenerated `.pot` / `-et.po` —
873 msgids against the committed 876, the removed form strings of CQ I8 —
reverted, only the `.mo` / `.json` build artifacts kept). **ZIP 1 150 453 B,
SHA256 `62f9b262d6f2d3c3e0a42450e3369fc09a70649c8b5df383050428122c266dd3`,
build-hash `ed3de29`, 448 entries, `bin/verify-release-zip.sh … 3.28.0`
VERIFY OK (43 checks).** Plugin Check 2.2.0 on that ZIP (own worktree
wp-env, WordPress 7.2, `smaily-connect-pkg`, `--slug=smaily-connect
--exclude-directories=vendor`): **0 ERRORS / 17 WARNINGS**, the accepted set
by file and code — `DirectQuery` + `NoCaching` at `BackfillJob.php:790`,
`IngestQueue.php:523` and `:552`, `QueueJanitor.php:298`,
`EventsEndpoint.php:848`; `DynamicHooknameFound` at
`TransactionalPayloadBuilder.php:200`, `:271`, `HookHandler.php:402`
(predicted 383: #432, merged after the audit baseline, added lines above
it), `MarketingConsent.php:42`; `UnescapedDBParameter` at
`CartSessionStore.php:310`, `:334`, `GdprHandler.php:732`.

**Integration suite on WordPress 7.2** (HPOS, 905 tests): first 2
failures that passed on 7.1, both in the tests, not in what a store prints —
`InvitationBannersTest` searched the banner's literal SVG markup, which
7.2's `wp_kses()` writes with its attributes sorted and lower-cased; the
landing test read `get_data( …, 'before' )[1]`, and 7.2's
`WP_Scripts::add_inline_script()` no longer stores 7.1's leading `false`, so
the blob sits at `[0]` and still prints before the `sc-landing.js` tag.
`3199a68` makes both tests read what is printed (tests only); both classes
pass on 7.1 and 7.2. Then **905 tests, 0 failures, 5 skipped** as the first
run of a destroyed-and-recreated 7.2 env. An earlier first run on an env
updated from 7.1 in place failed 223 tests that passed alone and on the
rerun; the fresh env did not reproduce it.

## Conclusion

The new public route, the admin route, the §16 release and the payload
changes are sound as merged: no route widens access, no secret or remote text
reaches a log or an answer, every new query is prepared, and the §16 call
cannot reach another host. The four Lows sit at the edges of the public
signup — who can mint signed settings, the welcome code, an unkeyed hash left
after erasure, and a throttle that can close the form for a proxied store.
None blocks on its own; Erkki decides which to fix before 3.28.0.

## Disposition (2026-12-08, Erkki)

| # | Disposition |
|---|---|
| L1 (Low) | **Fixed in PR #432, merged as main `da62d1a`** — the route drops every hidden field the plugin owns on the contact and keeps the return pages on the store (DECISIONS "CON-478" addendum). |
| L2 (Low) | **Erkki's decision: form signups keep the welcome's discount code, capped at 3 per posting address (`REMOTE_ADDR`) per 24 h** — fixed in PR #432, merged as main `da62d1a`; a later welcome goes out without a code. The 3.28.0 changelog in `readme.txt` says so. |
| L3 (Low) | **Fixed in PR #432, merged as main `da62d1a`** — a form row's name is a keyed hash (`wp_hash`). |
| L4 (Low) | **Fixed in PR #432, merged as main `da62d1a`** — `RequestThrottle` keeps a fixed window for every caller, and every refusal past the account check answers the form post with a 303 to its failure page. |
| I1 | Accepted — product decision (DECISIONS "CON-478"), no change for 3.28.0. |
| I2 | Accepted — by design, no change for 3.28.0. |
| I3 | Accepted as Info — the cooldown's read-then-write race is bounded by the throttle; no change for 3.28.0. |
| I4 | Accepted, no change for 3.28.0; adding the national-ID key names to the secret-name rule is a STATUS follow-up. |
| I5 | Accepted, no change for 3.28.0; removing `GET /smaily/v1/autoresponders` is a STATUS follow-up. |
| I6 | Accepted — out of scope in DECISIONS "CON-503", no change for 3.28.0. |
