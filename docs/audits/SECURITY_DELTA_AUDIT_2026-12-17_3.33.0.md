# Security + code-quality delta audit — before 3.33.0 (3.32.0..f636f6f)

Follows [`SECURITY_DELTA_AUDIT_2026-12-17_3.32.0.md`](SECURITY_DELTA_AUDIT_2026-12-17_3.32.0.md)
and the 3.32.0 release-gate row in [`INDEX.md`](INDEX.md). They stay valid
for what they covered. This one covers everything that landed on `main`
after the 3.32.0 tag, ahead of the 3.33.0 release. The security half and the
code-quality half are both in this file.

- **Date:** 2026-12-17
- **Baseline:** tag `3.32.0` (`d78f12f`, the 3.32.0 bump, #492). Delta
  `d78f12f..f636f6f` on `main`: 11 commits (#493–#503), 84 files,
  +5 824 / −706. The shipped code is **49 files, +2 252 / −314**: PHP under
  `includes/`, migration 017 and `uninstall.php` 36 files +2 143 / −277; the
  admin bundle source without tests 12 files +99 / −36; the storefront
  `stock-alert-core.ts` 1 file +10 / −1. The rest is tests (29 files
  +2 751 / −72), the catalogs (`.pot` / `-et.po`, 930 → 937 msgids each),
  DECISIONS / STATUS / CLAUDE.md and the docs site.
  - **#496 / #498 (CON-515, 1 of 3):** a store NOT connected to Campaign
    Intelligence (`RecEngineSettings::is_connected()` false) sends the
    back-in-stock email itself, through its own Smaily automation (trigger
    `stock_alert`, switch `smly_plus_stock_alert_own`): a signed-in shopper
    with `user_newsletter` = 1 and a workflow for their language may ask;
    the request is kept in the existing `smly_rec_stock_alert` table. A
    restock schedules one Action Scheduler job per product
    (`smly_plus_stock_alert_restock`, group `smaily-connect-stock-alert`),
    which closes each open request and queues one `automation.stock_alert`
    row in the Smaily queue. The main Flusher sends it after
    `StockAlertEmail::product()` (buyable now), `bought_since()` (no sale
    order since the request) and the new
    `AutomationConsent::subscribed_refusal()` (OptOutMemory, then the
    account `ContactAccount::for_language()` names must hold the contact
    with `is_unsubscribed` `'0'`); a refusal deletes the store's request.
  - **#500 / #501 (CON-515, 2 of 3):** a guest on such a store posts the
    form (with the page's storefront language, now in the button's boot
    object, checked against `^[a-z]{2,3}$`); the request waits in the Smaily
    queue as `stock_alert.own_guest_request` (entity id
    `PrivacyRequests::anonymous_id()`, payload and sent copy hidden in the
    Event Log, the finished rows deleted after every flush that took one,
    any row after a day by the janitor). The Flusher keeps it only when
    `subscribed_refusal()` passes, in the new table
    `{prefix}smly_plus_stock_alert_guest` (migration 017: the address, its
    keyed hash `OptOutMemory::key()` — now public —, product, language,
    times, state; unique per hash and product; open 90 days, deleted 30 days
    after closing; uninstall drops it, `EnvScrub` truncates it). The restock
    job queues the guests' emails too (`guest_request_id`, `user_id` 0);
    `bought_since()` matches a guest's orders by billing email; the guest's
    row is deleted once its email is done. The exporter lists a guest's
    requests, the eraser deletes them by the keyed hash.
  - **#502 / #503 (CON-515, 3 of 3):** a connection made while the store was
    not connected writes `smly_rec_stock_alert_hand_over` = `{connected_at}`
    (`RecEngineSettings::store()`; Disconnect deletes it). A completed
    products import queues `StockAlertHandOver::run()`: passes of at most 500
    open requests — the signed-in ones made before the connection as
    `stock_alert.request` (`source: import`, the last id kept as
    `handed_over_through`), the guests' as `stock_alert.guest_request`, their
    rows deleted in one statement; the pass that finds fewer turns the
    engine's button switch on (when the own switch is on) and stamps
    `handed_over_at`. The restock job and every pass share one
    `Support\OptionLock` (`smly_rec_stock_alert_lock`, 5-minute takeover;
    `UpgradeLock` is now its subclass). New helpers:
    `Support\Options::read_fresh()`, `Support\ScheduledActions`.
  - **#499 (CON-530):** the "Notify me when it's back" button switch
    (`smly_plus_rec_stock_alerts`) moves to the engine's `back_in_stock` card
    on the WooCommerce tab; `SettingsEndpoint` writes it only when the
    payload carries `stockAlertButtonEnabled`, the Campaign Intelligence tab
    no longer writes it. The store's own `stock_alert` card gets "Send a
    discount code" (`stock_alert_coupon_code` /
    `stock_alert_coupon_expires_at`, `AutomationDiscount`).
  - **#495 (CON-529):** `OptOutMemory::erase()`, `remembered_at()` and
    `suppressed()` throw `OptOutReadException` on an unreadable opt-out
    table; the eraser reports the record retained with a message, the
    exporter answers page 1 with a `WP_Error`.
  - **#497:** `NoticeDismissTest` only. **#494:** docs site (RSS card).
    **#493:** STATUS only.
- **Auditor:** Claude (Opus 5.5).
- **Method:** static read of the shipped diff and the code it reaches
  (`StockAlerts`, `StockAlertEmail`, `StockAlertGuests`,
  `AbstractStockAlertTable`, `StockAlertRequests`, `StockAlertHandOver`,
  `StockAlertFlusher`, migration 017, `Migrator`, `QueueJanitor`,
  `EventQueue::enqueue()` / `delete_finished()` /
  `erase_for_privacy_request()`, `Flusher::dispatch()` /
  `dispatch_stock_alert()` / `dispatch_guest_request()` / `read_contact()` /
  `record_exchange()`, `Smaily\Client::request()` /
  `get_contact_consent()`, `AutomationConsent`, `OptOutMemory`,
  `ContactReconciler`, `GdprHandler`'s exporter and eraser,
  `REST\StockAlertEndpoint`, `PublicRequest`, `StockAlertButton`,
  `StockAlertAccount`, `DetectorFactory`, `CartPayloadBuilder`,
  `AutomationDiscount`, `SettingsEndpoint`, `EnvDetector`,
  `RecEngineSettings::store()` / `disconnect()`, `Bootstrap`,
  `OptionLock` / `UpgradeLock` / `Options` / `ScheduledActions`,
  `EventsEndpoint`, `Deactivation`, `uninstall.php`, the admin
  `Step3WooCommerce` card and `stock-alert-core.ts`), against DECISIONS
  CON-515 (all three addenda), CON-530, CON-529, CON-523, CON-520, CON-360,
  CON-516, CLAUDE.md and the docs site. `npm run ci:strict` was run on
  `f636f6f` (fresh worktree, `composer install` + `npm ci`): exit 0 (PHPCS
  project ruleset 0 errors — the warnings it prints are in files this delta
  does not touch —, PHPStan no errors, PHPUnit unit 2 411 tests, vitest
  674). PHPCS with the WordPress DB, prepared-SQL, escaping, nonce and input
  sniffs on the 35 changed PHP files: 0 errors, 4 warnings — the accepted
  `DirectQuery` / `NoCaching` pair at `QueueJanitor.php:323` and
  `EventsEndpoint.php:877`, moved lines of the accepted Plugin Check set
  (the file-wide `phpcs:disable` in `AbstractStockAlertTable.php` and
  `StockAlertGuests.php` and the local one in `EventQueue::delete_finished()`
  were read and their reasons checked). Catalogs: `.pot` and `-et.po` hold
  the same 937 msgids (930 before: 12 added, 5 retired). `composer.lock` and the npm lockfiles are
  unchanged. **The integration suite was not run and the dev wp-env was not
  touched** (out of this audit's scope); CI runs both order-storage legs and
  the oldest stack on the PR. Every finding below was checked against the
  code at `f636f6f`. No real address or customer identifier appears in this
  report; `guest@example.test` stands for a typed address.
- **PCP:** to run at the release gate, against the built ZIP.

## Verdict

**Security: 0 Critical, 0 High, 0 Medium, 2 Low, 7 Info. Code quality:
0 High, 0 Medium, 4 Low, 7 Info.** Nothing is release-blocking on its own;
as at 3.32.0, the Lows wait for Erkki's disposition (fix, or accept in
DECISIONS) before the release.

The public route is unchanged where it matters: a guest gets one neutral
answer, status 200, for every outcome, after the same limits (10 per
connection address per hour, 3 per typed address per hour), the honeypot
and the `Sec-Fetch-Site` check; the new `language` field is
normalised, cut to 16 characters and kept only when it matches
`^[a-z]{2,3}$`; no Smaily or engine call runs in the shopper's request. The
guest's address is stored only after the background check found it
subscribed in Smaily, in a table with prepared SQL, a retention the janitor
enforces, an exporter, an eraser and an uninstall drop. Its queue row is
hidden in the Event Log and deleted once finished; a failed Smaily read
stores the request body only in the hidden `sent_payload`. The discount
code is issued only after the consent check and is restricted to the
address. The hand-over sends the guests' rows to the engine and deletes
them, under one lock shared with the restock job.

The two security Lows: the guests' table is keyed by a SALTED hash beside
the address in clear, so a salt change leaves the eraser and the exporter
unable to find a guest's rows while the address stays stored and can still
be emailed (L1); and an unsubscribe in Smaily does not remove a guest's
stored request, so the store keeps the address of a contact Smaily no
longer holds as subscribed until the product returns or 90 + 30 days pass
(L2). The code-quality Lows: the restock job handles every open request of
a product in one run, inside a 5-minute lock, with no continuation (CQ L1);
a hand-over pass that fails to queue one request goes on queuing the later
ones without recording them, so the next pass sends them again and a
restock in between can email them as well (CQ L2); the store's own card
still tells the merchant the email goes to signed-in shoppers only
(CQ L3); and the hand-over sends the guests' requests at up to 500 a pass
with no pause, while the engine keeps at most 500 guest requests per store
per hour and 10 open ones per customer — and the store deletes its copy as
it queues them, so the excess is lost quietly (CQ L4).

## Security findings

| # | Severity | Where | Summary | Before release? |
|---|---|---|---|---|
| L1 | Low | `includes/Smaily/StockAlertGuests.php:57`–`:77`, `:164`–`:192`; `migrations/017-create-smly-plus-stock-alert-guest.sql:29`–`:30`, `:40`; `includes/Smaily/OptOutMemory.php` (`key()`) | The guests' table is looked up and kept unique by `md5( wp_hash( address ) )`, a salted hash, while the address itself is stored in clear beside it: after a salt change (`AUTH_KEY` / `AUTH_SALT`) the eraser and the exporter find nothing, the request is still emailed, and a new request makes a second row | Recommended — migration 017 is unreleased, so the key can change now without a migration |
| L2 | Low | `includes/Smaily/OptOutMemory.php:81`–`:135` (`record()`); `includes/Smaily/StockAlertGuests.php`; `includes/Smaily/Flusher.php:511`–`:539` | An unsubscribe, delete or complaint in Smaily does not remove the guest's stored request: the address of a contact Smaily no longer holds as subscribed stays until the restock refuses it or 90 + 30 days pass — against DECISIONS CON-515's retention ("only for an address Smaily holds as subscribed") | Needs Erkki's decision (fix, or accept in DECISIONS CON-515) |
| I1 | Info | `includes/REST/StockAlertEndpoint.php:168`–`:192` | Anyone can file a request for any typed address; the store then emails a subscribed contact about a product it did not ask about (with a discount code) — bounded by the limits and the subscribed check | No — the §6c design, as on the engine path |
| I2 | Info | `includes/Smaily/RecEngine/StockAlerts.php:504`–`:526`; `includes/Smaily/Flusher.php:550`–`:567` | Each accepted guest request costs one background Smaily contact read; the route's limits are per connection address | No |
| I3 | Info | `includes/Smaily/RecEngine/StockAlerts.php:504`–`:523` | The posted `language` is the client's choice: it picks the Smaily account (account-per-language mode) and the workflow, within the store's own languages | No |
| I4 | Info | `includes/Smaily/StockAlertEmail.php:100`–`:115`; `includes/REST/EventsEndpoint.php:244`, `:249` | A guest's `automation.stock_alert` email row keeps the address in its payload and sent copy for the Smaily queue's normal retention, and the Event Log's Details show it — unlike the request row | No — as every automation email; the eraser finds it by `contact_key` |
| I5 | Info | `includes/Smaily/Flusher.php:550`–`:567`; `includes/Smaily/RecEngine/StockAlerts.php:374`–`:394` | On a connected store, a `stock_alert.own_guest_request` queued before the connection is still read in Smaily and stored after the hand-over, with no sender until a disconnect or 90 + 30 days | No — the "gap" accepted in DECISIONS CON-515 (PR 3) |
| I6 | Info | `includes/Smaily/CartPayloadBuilder.php:374`–`:376` (`sale_price()`, reached through `product_slot()`) | The own email's `product_price_1` is computed in the Flusher's Action Scheduler request, which can carry a shopper's session (CLAUDE.md CON-518 note) | No — the same as the abandoned-cart reminder's slots |
| I7 | Info | `includes/Privacy/GdprHandler.php:252`–`:266` | On an unreadable opt-out or guest table the export stops with a `WP_Error`; core's export screen prints its data as `[object Object]` | No — accepted in DECISIONS CON-523 (CON-529 addendum) |

### L1 — a salted key beside the address in clear: a salt change hides a guest's rows from the eraser

`StockAlertGuests` writes `address_hash = OptOutMemory::key( $email )` —
`md5( wp_hash( strtolower( trim( $email ) ) ) )`, salted with `AUTH_KEY` /
`AUTH_SALT` — and the trimmed address in `email` (`:63`–`:69`). The eraser
(`delete_for_address()`, `:187`–`:192`), the exporter (`all_for_address()`,
`:164`–`:180`) and the uniqueness key (`uniq_address_product`, migration 017
`:40`) all go by the hash only.

When the site's salts change — after a compromise, by a security plugin's
"change salts" feature, or by a host that rotates them — every existing row
keeps its old hash. From then until the janitor deletes the row (at most
90 + 30 days):

- a WordPress personal-data erasure for `guest@example.test` deletes
  nothing and reports nothing retained, while the address stays in the
  table;
- the export leaves the requests out;
- the next restock still emails the address (the restock reads by product,
  not by hash), and a new request from the same guest adds a second row, so
  one product can send two emails.

CON-520's addendum accepts that a salt change voids the opt-out record's
hashes — there the table holds the hash only, so nothing personal stays
behind. Here the address is in the same row in clear, so the salted hash
protects nothing and only adds the failure.

**Recommended fix (before the release — migration 017 has not shipped, so
no migration is needed):** key the table by a digest that does not depend
on the salts: `EventQueue::contact_key()` (sha256 of the lower-cased,
trimmed address — already the Smaily queue's erasure key), in `open()`,
`all_for_address()` and `delete_for_address()`, and say so in the migration
comment; or match the eraser and the exporter on the address column itself
(`LOWER( TRIM( email ) ) = %s`, with an index). A unit test that changes
the salt between `open()` and `delete_for_address()` pins it.

### L2 — an unsubscribe in Smaily leaves the guest's stored request in place

DECISIONS CON-515 (PR 2) records Erkki's retention rule: "a store without
Campaign Intelligence keeps a guest's data only for an address Smaily holds
as subscribed, and at most 90 + 30 days". The Flusher checks it once, when
the request arrives (`dispatch_guest_request()`), and again when the email
is due (`dispatch_stock_alert()` deletes the row on a refusal). Between the
two nothing looks: when the guest unsubscribes, is deleted or complains in
Smaily, the sync-back records it (`OptOutMemory::record()`) but the guest's
rows in `smly_plus_stock_alert_guest` stay, with the address, until the
product returns or the request expires after 90 days and is deleted 30 days
later. No email goes out (the send-time check refuses it), so the exposure
is the stored address, not a send.

**Recommended fix (needs Erkki — a retention rule):** when `record()`
remembers an address (an unsubscribe, delete or complaint), delete that
address's open guest requests in the same call (one indexed `DELETE … WHERE
address_hash IN (…)`, behind `StockAlertGuests::when_ready()`). The
sync-back runs only while contact sync or the welcome is on (CON-511
addendum), so a store with only the back-in-stock email keeps the gap; the
docs can say so. Or accept it in DECISIONS CON-515: "an unsubscribed
guest's request stays until its restock or its expiry; nothing is sent".

### Info notes

- **I1:** the guest form takes any address. A third party can make the store
  email `guest@example.test` about a product, with a discount code
  restricted to that address — only when Smaily holds it as subscribed, and
  within 3 requests per typed address and 10 per connection address an
  hour (each request may name a different product). This is contract §6c's
  design and the engine path's; no confirmation step is planned.
- **I2:** every accepted guest request queues one `own_guest_request` row,
  and the Flusher reads the contact in Smaily once for it (no read in the
  shopper's request). A client spread over many connection addresses can make
  the store spend Smaily API reads at 10 per connection address per hour; a throttled or failing
  read retries the row and is deleted after a day.
- **I3:** the form's `language` decides the Smaily account read and the
  workflow (`ContactAccount::for_language()`, `Router::resolve_workflow()`).
  It is normalised, matched against `^[a-z]{2,3}$` and clamped to the
  store's languages by `ContactLanguageResolver::for_guest()`; a tampered
  value can at most send the email in another of the store's languages,
  through an account where the address is subscribed.
- **I4:** the request row is hidden in Details (`GUEST_REQUEST_TYPES`), the
  email row is not: its payload and its sent body carry the address, as for
  every welcome, first-order and cart email, for the queue's sent
  retention. The eraser deletes a waiting row and redacts a sent one by
  `contact_key`.
- **I5:** `request_own_guest()` runs only while not connected, but a row
  queued then is flushed whenever the Flusher runs. After the hand-over the
  store keeps such a request with no sender (`on_stock_change()` takes the
  engine branch and leaves the guest rows to expire). DECISIONS CON-515 (PR 3,
  "Gaps") accepts it. Dropping an `own_guest_request` row when
  `is_connected()` is true would keep nothing at all.
- **I6:** `CartPayloadBuilder::sale_price()` calls
  `wc_get_price_including_tax()` in the Flusher's run; an Action Scheduler
  async run carries the cookies of the request that started it, so
  WooCommerce can load a shopper's customer (tax location, a VAT exemption).
  The abandoned-cart reminder has the same exposure today;
  `ShopPriceBasis::as_guest()` (3.32.0 L3) is the existing remedy if wanted.
- **I7:** core's `privacy-tools.js` prints a `WP_Error`'s data under "An
  error occurred"; accepted in the CON-529 addendum.

## Code-quality findings

| # | Severity | Where | Summary | Before release? |
|---|---|---|---|---|
| CQ L1 | Low | `includes/Smaily/RecEngine/StockAlerts.php:412`–`:472`; `includes/Smaily/RecEngine/StockAlertRequests.php:110`; `includes/Smaily/StockAlertGuests.php:94`–`:108` | The restock job reads and queues every open request of the product in one run, inside the 5-minute lock, with no pass limit or continuation; a run the host stops leaves the rest open with no new trigger | Recommended |
| CQ L2 | Low | `includes/Smaily/RecEngine/StockAlertHandOver.php:195`–`:255`; `includes/Smaily/StockAlertGuests.php:135`–`:145` | A pass that fails to queue one signed-in request goes on queuing the later ones but keeps `handed_over_through` before the failure: the next pass queues them again, and a restock in between emails them although the engine has them; a failed guest `delete_open()` is not noticed | Recommended |
| CQ L3 | Low | `admin/src/components/steps/Step3WooCommerce.tsx:174`; `languages/smaily-connect-et.po:3277`–`:3278` | The store's own back-in-stock card says the email is "Sent once to a signed-in shopper"; since #500 guests ask and get it too, and their addresses are stored | Recommended (one EN + ET string) |
| CQ L4 | Low | `includes/Smaily/RecEngine/StockAlertHandOver.php:220`–`:255`; contract §6c "Engine limits for guests" | The hand-over queues up to 500 guest requests a pass and the next pass at once, and deletes each guest row as it queues it; the engine skips (`limit`) guest requests over 500 per store per hour or 10 open per customer, so the excess is lost with nothing left in the store | Needs Erkki's decision (pace the hand-over, or ask the engine to exempt `source: import`) |
| CQ I1 | Info | `includes/Support/OptionLock.php:114`–`:116` | `release()` deletes the row whoever holds it: a holder overtaken after the TTL frees the new holder's lock | No — pre-existing in `UpgradeLock`; now also the 5-minute stock-alert lock |
| CQ I2 | Info | `includes/Smaily/RecEngine/StockAlerts.php:590`–`:597` | `schedule_restock()` asks `as_has_scheduled_action()`, which also counts the running copy; CON-285's rule is `ScheduledActions::pending()` | No |
| CQ I3 | Info | `includes/Smaily/RecEngine/StockAlerts.php:384` | `on_stock_change()` reads every open signed-in row of the product in the admin save or checkout request only to test that one exists | No |
| CQ I4 | Info | `includes/Smaily/StockAlertGuests.php:61`–`:74`; `includes/Smaily/OptOutMemory.php` (`key()`) | `ON DUPLICATE KEY UPDATE … VALUES()` again, and `OptOutMemory::key()` made public — the 3.32.0 CQ I3 / CQ I2 notes extended | No |
| CQ I5 | Info | `STATUS.md` (CON-515 bullets), `docs/DECISIONS.md` (CON-515 PR 3 addendum) | They named `UpgradeLock` as the hand-over lock and recorded neither the passes of 500 nor `handed_over_through` (#503); the CON-515 / CON-529 / CON-530 bullets still said "PR open" | Fixed in this audit's PR |
| CQ I6 | Info | (Plugin Check, at the gate) | No new accepted warning predicted; three lines of the accepted set move | Gate row |
| CQ I7 | Info | `readme.txt`, `languages/` (at the bump) | Merchant-visible changes for the 3.33.0 changelog; 12 new or reworded strings for the Estonian proofread | Release notes |

### CQ L1 — a restock handles every request of the product in one run

`on_restock()` takes the hand-over lock (TTL 5 minutes) and `restock()`
walks `StockAlertRequests::open_for_product()` and
`StockAlertGuests::open_for_product()` — no `LIMIT`. Per request it runs
one `UPDATE` (`close_one_restocked()`), a user load, the contact language
(`ContactLanguageResolver::for_user()`, which can read the shopper's last
order) and one queue `INSERT`. #503 bounded the hand-over to passes of 500
"so a run stays well inside the lock's TTL"; the restock job of a product
with many requests has no such bound. If the host stops the run (a request
time limit, a memory limit), the request being handled may be closed with
no email row, the rest stay open, and nothing runs the job again: the
product is already in stock, so no stock-status change fires until it
sells out and returns. The lock is left for 5 minutes, holding back the
hand-over and other restock jobs.

**Recommended fix:** read at most N open requests per run (the hand-over's
500, or less), and when a run read N, queue itself again with
`ScheduledActions::schedule_unless_pending( RESTOCK_HOOK, AS_GROUP,
array( $product_id ), 0 )` before releasing the lock. An integration test
with a pass limit of 2, as `StockAlertHandOverTest` does, pins it.

### CQ L2 — a failed enqueue in a hand-over pass re-sends the requests after it

In the signed-in loop (`:195`–`:217`) a request that cannot be queued counts
as failed and the loop continues; the later requests are queued, but
`$through` advances only while `$failed === 0`. The pass then records
`handed_over_through` = the id before the failure and schedules a retry in
60 seconds (`:243`–`:255`). The retry reads from that id again and queues the
requests after the failure a second time. In those 60 seconds a restock of
one of their products finds their id above `handed_over_through` and queues
the store's own email for it (`StockAlerts::restock()`, `:445`) — although
the engine already holds the request, so the shopper can get both emails,
against "each request goes one way". The guest loop has a smaller gap: the
rows are deleted by `delete_open()` (`:237`–`:240`), which returns nothing; a
failed delete leaves them open after they were queued, and the next pass
queues them again (or, after the last pass, they stay with no sender — and a
later disconnect would email them from the store too).

**Recommended fix:** stop the pass at the first failed enqueue (`break` in
both loops, and skip the guest loop when a signed-in request failed), so
`handed_over_through` is always the last request queued and nothing after it
is sent; let `delete_open()` return whether its statement succeeded and treat
a failure like a failed enqueue (retry, no `handed_over_at`). The guest rows
already queued in that pass are not queued again (they are deleted), and a
signed-in request queued twice is harmless at the engine — §6c keeps one
request per (store, customer, `sku`) — unlike the store's own email.

### CQ L3 — the card still says signed-in shoppers only

The `stock_alert` card's description (EN and the approved ET pair) says
"Sent once to a signed-in shopper who asked …". Since #500 a guest sees the
form on the same store, the request is kept with the address, and the email
goes to the guest. The docs site was updated in #500 and describes guests;
the card was not. A merchant who reads only Settings does not learn that
the feature now stores guests' addresses — a fact their privacy notice
needs.

**Recommended fix:** reword the description to name guests (e.g. "Sent once
to a shopper — signed in, or a guest who typed an address — who asked …;
a guest's request is kept only for an address your Smaily account holds as
subscribed"), update the `-et.po` pair, and send it to Erkki's Estonian
proofread with the other new strings.

### CQ L4 — the hand-over outruns the engine's guest limits, and the store has already deleted the excess

Contract §6c "Engine limits for guests": the engine skips a `guest` request
with reason `limit` beyond 500 guest requests per store per hour, or beyond
10 open guest requests per customer; `source: import` is not exempt. The
hand-over queues the open guest rows at up to `PASS_LIMIT` (500, less the
signed-in requests of that pass) and queues the next pass at once
(`schedule( 0 )`, `:254`), so a store with more than about 500 open guest
requests at the hand-over sends them faster than the engine takes them —
and the live guest requests that now go the engine's way count against the
same hour. An address that asked about more than 10 products (the store's
own limit is 3 per address per hour, over 90 days) loses the requests past
the tenth. The store deletes each guest row when it queues it
(`delete_open()`, `:237`–`:240`), before the engine answers, and
`StockAlertFlusher` treats a skip as final (DECISIONS CON-515 PR 3: "delete
quietly"). Those shoppers never get an email, from either side, and nothing
says so beyond a debug count. Erkki's "drop them quietly" was decided for a
request the engine refuses (an unknown product), not for one it skips
because of the pace the plugin chose.

**Recommended fix (needs Erkki, maybe the engine team):** pace the guest
part of the hand-over — at most, say, 400 guest rows per pass and the next
pass an hour later when a pass queued that many; leave the per-customer
limit to the engine's word. Or ask the engine team to exempt
`source: import` from the guest limits (a contract change, §6c). Or accept
it in DECISIONS CON-515 with the figures.

### Code-quality Info notes

- **CQ I1:** `OptionLock::release()` is `delete_option()`. A holder that ran
  past the TTL and was taken over deletes the new holder's row when it
  finishes. Releasing with one `DELETE … WHERE option_name = %s AND
  option_value = %s` (its own stamp) would close it. Pre-existing for the
  upgrade lock (15 minutes); with CQ L1 open, the 5-minute stock-alert lock
  is the likelier one to be overtaken.
- **CQ I2:** `schedule_restock()` uses `as_has_scheduled_action()`, which is
  true for an in-progress copy. CLAUDE.md (CON-285) says a re-arming check
  asks pending only; `retry_restock()` already does. A product that sells
  out and returns while its job runs then gets no second job. Rare; use
  `ScheduledActions::schedule_unless_pending()` for both.
- **CQ I3:** the guest side asks `has_open()` (`LIMIT 1`); the signed-in side
  loads all open rows with `open_for_product() !== array()` in the request
  that changed the stock (an admin save, a checkout). A `has_open()` on
  `StockAlertRequests` (or on `AbstractStockAlertTable`) keeps it one row.
- **CQ I4:** `StockAlertGuests::open()` uses `VALUES( col )` in its upsert,
  deprecated from MySQL 8.0.20 and still the portable form for MariaDB
  (3.32.0 CQ I3). `OptOutMemory::key()` is public now for the guest table
  (3.32.0 CQ I2's `map()` pattern); with L1's fix it would not need to be.
- **CQ I5:** fixed in this audit's PR: the CON-515 (3 of 3) bullet in
  STATUS.md names `OptionLock`, one STATUS bullet records #503 (passes of
  500, `handed_over_through`, the restock skipping requests a pass handed
  over, the new helpers), the CON-515 / CON-529 / CON-530 bullets read
  merged with their commits, and DECISIONS CON-515 has a #503 addendum.
- **CQ I6:** the delta touches three files of the accepted Plugin Check set;
  the same warnings move: `QueueJanitor.php:316` → `:323`,
  `EventsEndpoint.php:872` → `:877`, `GdprHandler.php:831` → `:922`. The new
  direct queries carry `phpcs:disable` with reasons (`AbstractStockAlertTable`,
  `StockAlertGuests` file-wide, as `StockAlertRequests`; `OptionLock` keeps
  `UpgradeLock`'s two `phpcs:ignore`). Expected at the gate: 0 ERRORS /
  17 WARNINGS.
- **CQ I7:** for `readme.txt`: the store's own back-in-stock email without
  Campaign Intelligence (signed-in shoppers and guests, subscribed contacts
  only, discount code), the hand-over to Campaign Intelligence on connect,
  the button switch on the WooCommerce tab's back-in-stock card, the eraser
  and exporter on an unreadable opt-out record, migration 017. The catalogs
  gain 12 strings and retire 5 (net +7: the card's title and text, the
  button switch's label and help, three Event Log reasons, four privacy
  messages, the WooCommerce texts' pointer); the new and reworded ones wait
  for the Estonian proofread.

## Confirmed clean

- **Guest table SQL:** `open()`, `has_open()`, `open_for_product()`,
  `open_all()`, `delete_open()`, `delete_closed()`, `all_for_address()`,
  `delete_for_address()` and the shared `close_one_restocked()` /
  `close_restocked()` / `prune()` go through `$wpdb->prepare()` or
  `$wpdb->update()` / `delete()` with formats. The table name is
  `$wpdb->prefix` + a class constant; `delete_open()`'s `IN` list is one
  `%d` per `intval`ed id. `EventQueue::delete_finished()` builds one `%s` per
  event type. The new statements of `StockAlertRequests` (`open_before()`,
  `delete()`) likewise.
- **What is stored and for how long:** the guest's address only after the
  subscribed check (`dispatch_guest_request()`), with product, language,
  times and state; open 90 days, deleted 30 days after closing
  (`AbstractStockAlertTable::prune()`, the daily janitor, behind
  `StockAlertGuests::when_ready()`); deleted once its email is done
  (`StockAlertEmail::forget()` → `delete_closed()`, which spares a reopened
  row). The request's queue row is deleted after the flush that finished it
  and by the janitor after a day in any status (`QueueJanitor.php:434`).
  Uninstall drops the table (`UninstallCleanupTest`); `EnvScrub` truncates
  it; the marker and the lock options are in uninstall's `smly_rec_%` sweep
  and `EnvScrub`'s flush list; `StockAlertEmail::AS_GROUP` is in
  `Deactivation::AS_GROUPS`.
- **The public route:** `submit_guest()` answers `neutral()` on every path;
  the address goes through `PublicRequest::is_address()`; the throttle
  counters are named by `md5( wp_hash( … ) )`, never the address; the
  over-limit debug line names the limit only; identity of a signed-in
  shopper comes from the `logged_in` cookie only; `from_own_pages()` and the
  honeypot are unchanged. The page's boot object adds the storefront
  language only, the same for every visitor of the page (cache-safe).
- **Consent:** `subscribed_refusal()` reads OptOutMemory first (a failed read
  throws and retries the row — 3.32.0 L2's rule), then the contact in the
  account its language names, and refuses anything but
  `is_unsubscribed` `'0'`; a failed Smaily read throws `ApiException` and the
  row retries. The discount code is issued by `dispatch_automation()` only
  after the check, gated by the card's own switch
  (`AutomationDiscount::automation_enabled( 'stock_alert' )`), restricted to
  the address.
- **Logs and the Event Log:** the debug lines carry a reason, counts or a
  limit name — never an address; `ApiException( 'stock_alert_guest_not_stored' )`
  is plugin-worded; on a failed read the stored exchange's request (with the
  address) sits in `sent_payload`, which `EventsEndpoint` hides for both
  guest types, and the reply keeps no `message` (CON-301).
- **Privacy tools:** the exporter lists a guest's requests without the
  address and fails page 1 when the table cannot be read; the eraser deletes
  the rows, the waiting queue rows (`contact_key`, stamped from the payload's
  `email`) and redacts the sent ones, and reports a failed delete as retained.
  CON-529: `erase()` throws before it changes anything; `remembered_at()` /
  `suppressed()` throw; both handled in `GdprHandler`.
- **Settings save:** the WooCommerce tab's save keeps `SettingsEndpoint`'s
  `permission_check()` (capability + REST nonce); the button option is written
  only when the payload carries `stockAlertButtonEnabled`; the own switch is
  stored `'1'` / `''`; `stock_alert` joins the trigger and discount allow-lists.
- **Hand-over and lock:** `begin()` only when the store was not connected
  before the exchange; Disconnect deletes the marker; the job reads the marker
  inside the lock past the option cache (`Options::read_fresh()`); the lock is
  one `INSERT IGNORE` or one compare-and-set takeover (CQ-L2 / CON-70 kept);
  the passes are bounded at 500; a guest's address goes to the engine only in
  a `stock_alert.guest_request` row and its store row is deleted.
- **Suppressions:** the new file-wide `phpcs:disable` lines name correct
  reasons; no new `@phpstan-ignore`, `eslint-disable`, `@ts-ignore` or
  `@ts-expect-error` in shipped code.

## Release gate — not part of this audit

No ZIP was built and Plugin Check was not run: PCP runs at the release
gate, against the built ZIP. The integration suite was not run here.

## Conclusion

The delta adds a store-side back-in-stock email with a public guest path
that answers the same for everyone, stores an address only after Smaily
confirms the subscription, hides it in the Event Log, deletes it when done
and covers it in the privacy tools, uninstall and the janitor; and a
hand-over to Campaign Intelligence behind one shared lock. What it does not
yet do: find a guest's rows after a salt change (L1), drop a guest's request
when the address unsubscribes in Smaily (L2), bound the restock job (CQ L1),
stop a hand-over pass at its first failure (CQ L2), tell the merchant on
the card that guests are included (CQ L3), and hand guests over at a pace
the engine takes (CQ L4). Erkki decides whether to close
them before 3.33.0.

## Disposition (2026-12-17, Erkki: fix all five, pace the guests)

| # | Disposition |
|---|---|
| L1 (Low) | **Fixed in `a5edc90`** (branch `erkki/fix-3-33-0-audit`) — `StockAlertGuests` keys `address_hash` by the salt-free `EventQueue::contact_key()` (sha256 of the lower-cased, trimmed address) in `open()`, `all_for_address()` and `delete_for_address()`; migration 017 changed in place (`CHAR(64)`, unreleased); `OptOutMemory::key()` private again. `OwnStockAlertGuestsTest::test_a_change_of_the_sites_salts_never_hides_a_guests_request_from_the_exporter_or_the_eraser` (fails without the change) and `SchemaMigrationTest::test_the_guest_requests_key_holds_a_salt_free_sha256_digest`. A dev database that ran the first draft of 017 needs the table made again (CLAUDE.md). DECISIONS "CON-515" addendum. |
| L2 (Low) | **Fixed in `a4ebdfc`**, Erkki's decision "delete at once" — `OptOutMemory::record()`, the one place the sync-back records an unsubscribe, deletion or complaint, deletes the address's open guest requests (`StockAlertGuests::delete_open_for_addresses()`, one statement). `OwnStockAlertGuestsTest::test_an_unsubscribe_the_sync_back_reads_deletes_the_guests_open_requests` (through `ContactReconciler::reconcile()`; an opt-in deletes nothing). The sync-back runs only while contact sync or the welcome is on — the docs site says so. DECISIONS "CON-515" addendum. |
| CQ L1 (Low) | **Fixed in `5671d62`** — a restock run reads at most `StockAlertHandOver::PASS_LIMIT` (500) open requests, signed-in first, and a full pass queues the next as a new job (`ScheduledActions::schedule_unless_pending()`, delay 0) inside the lock. `OwnStockAlertsTest::test_a_restock_bigger_than_one_pass_goes_in_passes_each_queuing_the_next` (unit) and `StockAlertHandOverTest::test_a_restock_bigger_than_one_pass_goes_in_passes_and_each_request_gets_one_email` (pass limit 2). |
| CQ L2 (Low) | **Fixed in `860141f`** — a hand-over pass stops at the first request the queue refuses and skips the guests, so `handed_over_through` is the last request queued and the retry resumes after it. `StockAlertHandOverTest::test_a_pass_stops_at_the_first_request_the_queue_does_not_take_and_the_next_resumes_after_the_last_queued` (a forced queue-insert failure; fails without the change). `delete_open()`'s own failure is still not checked — a follow-up. |
| CQ L3 (Low) | **Fixed in `538f155`** — the card text names guests and when the store keeps their address; `.pot` / `-et.po` rebuilt with `bin/build-i18n.sh` (937 msgids each), the ET pair waits for the Estonian proofread. |
| CQ L4 (Low) | **Fixed in `f979794`**, Erkki's decision "pace the guests" — a hand-over pass queues at most what is left of `StockAlertHandOver::GUESTS_PER_HOUR` (400) guest requests in the last hour (`guests_sent` in the marker); while guests remain, the next pass waits until the hour frees some; signed-in requests are not paced. The engine's 10-open-per-customer limit is accepted (DECISIONS "CON-515" addendum). `StockAlertHandOverTest::test_the_guests_are_paced_to_the_hours_budget_and_the_signed_in_requests_are_not` (fake clock, a budget of 1). |
