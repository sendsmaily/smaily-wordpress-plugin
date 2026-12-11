# CONTACT_SYNC_MODES.md — Contact-sync mode engine (design)

> **Status: DESIGN — APPROVED (Erkki, 2026-06-30).** Not yet implemented. Both
> open questions resolved (§ 11). This file is the agreed shape before any code.
> DECISIONS F3-48 carries the summary + rationale; this file carries the full
> design. Implementation sub-PRs are listed in § Implementation sequence.
>
> **Amended 2026-08-04 (PRO-1716):** the advanced **"Force opt-in on automation
> triggers"** toggle is RETIRED. Automation `force_opt_in` is now a constant
> `false` in every preset — a trigger enrols a contact Smaily has never seen,
> but never overrides an unsubscribe. The passages below that describe the
> toggle are marked; the rest of the design stands. DECISIONS PRO-1716.

## 1. Why this exists

Different merchants need different contact-sync behaviour, driven by their
**lawful basis for marketing** and their store shape. Three real pilot/managed
stores, three different needs:

- **Client 1 (Prike)** — wants **all** customers in Smaily under *legitimate
  interest*; no consent management in WordPress (consent lives in Smaily).
  Legacy could not do this (its cron only synced `user_newsletter=1`), which is
  exactly why ~contacts went "missing" and a Make double-sync was bolted on.
- **Client 2** — collects **consent** (homepage form → Smaily; checkout/account
  checkbox → our plugin), and wants to email **only** those who opted in. Needs
  the store side kept in sync with Smaily's unsubscribes/returns.
- **Client 3 (MiuMjau-shaped)** — no accounts, only **guest checkout**, wants a
  cart opt-in checkbox; forward a contact **only** when the box is ticked, sync
  nothing back.

Rather than a combinatorial matrix of independent toggles (foot-guns: a merchant
could configure an incoherent / unlawful combination), the plugin exposes a
small set of **named presets** that each map to a lawful basis, plus a couple of
genuinely-orthogonal sub-options and developer filters for the long tail.

This decision was taken with Erkki (2026-06-30): named presets, design the whole
engine before building, default to the consent-safe preset.

## 2. The model

Internally factored as `legal_basis` (legitimate_interest | consent) + a few
sub-options; surfaced in the UI as **three named presets**:

| Surface | **1. All customers** (legitimate interest) | **2. Subscribers only** (consent) — *default* | **3. Checkout opt-in only** |
|---|---|---|---|
| Lawful basis | Legitimate interest | Consent | Consent |
| Live-sync trigger | every registered customer (register / profile / order) | only on opt-in (`user_newsletter=1` via checkbox) | only the checkout checkbox |
| Account (registered) sync | yes | yes | **no** |
| Mass backfill / daily-refresh audience | **all** registered customers | only `user_newsletter=1` | none (event-only) |
| Guests | checkout opt-in always; the rest optional (`include_guests`, default **off**) | guest checkout opt-in only (CON-439) | guest checkout opt-in (the point) |
| `is_unsubscribed` sent on upsert | **never** (Smaily owns suppression) | `0` on opt-in; `1` on WP opt-out | `0` on checkbox |
| Sync-back (Smaily → WP reconcile) | leavers, remembered (CON-520) | **yes** — leavers **and** returners; leavers remembered | leavers, remembered (CON-520) |
| Automation `force_opt_in` | **`false`** (PRO-1716: the advanced toggle is retired) | **`false`** (trigger fires, consent untouched) | **`false`** |

Client 1 = preset 1, Client 2 = preset 2, Client 3 = preset 3. Preset 3 is
"consent, no accounts, guests" — a coherent bundle, not a fourth lawful
basis.

**In every preset the store remembers an unsubscribe, a delete and a
complaint made in Smaily (CON-520, Erkki 2026-12-11).** The sync-back reads
Smaily's action log every 15 minutes in every preset; each such action is
remembered (`OptOutMemory`: user meta on the WP user with that address, else
a keyed hash of the address in one non-autoloaded option). Until the
person's own new consent — an opt-in in the store (the checkout,
registration or My Account box, or a newsletter form) or an `optin` in
Smaily's action log — no contact sync of that address goes to Smaily unless
it unsubscribes (§ 5), and no marketing automation goes to it (§ 6.1). A
staff edit or an import does not end it. The personal-data eraser removes
the dated record but keeps the keyed hash of the address, nothing else, on
a suppression list, which holds the address back the same way until the
same new consent clears it.

## 3. Presets in detail

### Preset 1 — All customers (legitimate interest)
- **Audience:** every registered customer, and every guest who ticks the
  checkout box (CON-439). Guests who did not tick only if `include_guests` is
  on (default off — Erkki).
- **Live:** register / profile-update / order → upsert (no opt-in filter).
- **Mass:** backfill + daily refresh cover **all** registered customers — this is
  what fixes Prike's "missing contacts".
- **Send:** no `is_unsubscribed` (Smaily owns suppression; a plain upsert
  preserves an existing unsubscribe — confirmed by Erkki), except a ticked
  checkout box: classic or block, guest or registered, it is sent with
  `is_unsubscribed=0`, so a shopper who unsubscribed earlier becomes a
  subscriber again (CON-442, Erkki 2026-11-26).
- **Sync-back:** unsubscribes, deletes and complaints only (every 15 minutes,
  CON-520): remembered, and the account's `user_newsletter` set to 0. An
  opt-in in Smaily is not mirrored — the store's own sync creates contacts
  subscribed, so it is no sign of the shopper's consent.
- **Automations:** `force_opt_in=false` (resolved with Erkki) — even under
  legitimate interest an explicit unsubscribe is honoured (GDPR Art. 21: the
  right to object to direct marketing is absolute). The advanced override
  toggle this preset originally exposed was retired in PRO-1716; all three
  presets are always `false`.

### Preset 2 — Subscribers only (consent) — DEFAULT
- **Audience:** only customers with `user_newsletter=1` (set via the
  registration / account / checkout checkbox, persisted to user meta by
  `profile-settings.class.php`; a tick at registration or at the classic or
  block checkout goes through `HookHandler::record_newsletter_optin()` —
  PRO-3406).
- **Live:** on opt-**in** → upsert + subscribe (`is_unsubscribed=0`). On opt-**out**
  (customer unticks in My Account) → send `is_unsubscribed=1` (bidirectional
  consent — Erkki).
- **Mass:** backfill + daily refresh cover only `user_newsletter=1`.
- **Sync-back (reconcile):** a pull from Smaily every 15 minutes (CON-511) —
  **both** directions (Erkki): a Smaily unsubscribe → WP `user_newsletter=0`
  (and remembered, CON-520); a Smaily re-subscribe → WP `user_newsletter=1`.
  Keeps WP a faithful mirror of Smaily.
- **Automations:** `force_opt_in=false` — the trigger fires but Smaily does not
  update the contact's consent, so an unsubscribed contact is not re-subscribed
  or mailed.

### Preset 3 — Checkout opt-in only
- **Audience:** none account-based; only the checkout checkbox produces a
  contact (guests included — the whole point).
- **Live:** only the checkout checkbox → upsert + subscribe.
- **Mass:** no backfill / refresh (event-only).
- **Sync-back:** unsubscribes, deletes and complaints only, as in preset 1
  (CON-520).
- **Automations:** `force_opt_in=false`.

## 4. Sub-options (orthogonal)

- **`include_guests`** (bool, default **off**) — include the emails of guest
  buyers who did NOT tick the checkout box (preset 1 only). A guest who ticks
  is synced in every preset whatever it says (CON-439, Erkki 2026-11-26);
  presets 2 and 3 never send a guest who did not tick, so they ignore the
  stored value (kept, not deleted).
- ~~**"Force opt-in on automation triggers"** (bool, default **off**) — shown
  ONLY for preset 1 (legitimate interest).~~ **RETIRED (PRO-1716)** — every
  preset sends `force_opt_in=false`; there is nothing per-store to choose.
- **Reconcile direction** is derived from the mode (consent → both directions,
  the other presets → unsubscribes only, CON-520), not a user toggle, to keep
  presets coherent.
- Everything else (segment/list routing, role filters) is a **filter**, not UI.

## 5. Consent / send semantics

Single policy object decides, per mode, what an upsert carries:
- `is_unsubscribed` is **omitted** unless the mode + event explicitly set it
  (preset 2 opt-in → `0`, opt-out → `1`; a ticked checkout box → `0` in every
  preset, CON-442). Omission preserves Smaily's value;
  presets never silently flip consent.
- A contact the store remembers as unsubscribed or deleted in Smaily
  (CON-520) is sent only to unsubscribe it: the live sync's rows close as
  skipped (reason `smaily_opt_out`, `Smaily\Flusher`), and the contact import
  leaves it out (`BackfillJob`). Without this, Smaily would create a deleted
  contact again as subscribed (the verified default below).
- **VERIFIED (Erkki, 2026-10-02 — PRO-3609; raised as an assumption in
  PRO-3407):** a **brand-new** contact upserted WITHOUT `is_unsubscribed` (the
  omitted case above — e.g. `HookHandler`'s order path under legitimate
  interest for a checkout without a tick; `Smaily\Flusher` forwards the key only when the payload sets it)
  is created by Smaily as **subscribed** (Smaily's default). The "omission
  preserves" rule above covers an EXISTING contact; together they are the EU
  **soft opt-in** Erkki set as the meaning of preset 1 across the Smaily
  plugins: a customer new to Smaily becomes a subscriber, a customer who
  unsubscribed stays unsubscribed — for the import and the live sync alike.
  The Woo behaviour (omit the status for non-subscribers) is therefore
  correct. The audience stays every WordPress user, staff/admins included —
  no role filter (PRO-3408, 2026-10-05). The admin tells the merchant what
  soft opt-in requires (§ 9).
- The contact **language** comes from `ContactLanguageResolver` (F3-47),
  unchanged and mode-independent.

## 6. Automations + `force_opt_in`

`Client::trigger_automation(workflow_id, addresses, force_opt_in)` sends a
Smaily `force_opt_in` flag; `true` re-subscribes the contact on trigger. When
this design was written it was inconsistent: the new `AutomationRouter`
(welcome / first_order / abandoned_cart) called it **without** the third arg,
whose default was then `true`, while the **legacy** abandoned-cart cron passed
`false` (cron.class.php:217).

The mode engine unified this, and **PRO-1716 made it a constant**: every
automation trigger (welcome, first_order, abandoned_cart) sends
`force_opt_in=false`, in every preset. A trigger enrols a contact Smaily has
never seen, but never re-subscribes one who opted out.

This guarantees automations can't silently re-subscribe anyone, whatever
contact-sync posture the store picked.

`force_opt_in` is an **undocumented** Smaily API parameter; it is being added to
our hand-written Smaily API docs in `../re/docs` (separate task) so the behaviour
relied on here is recorded on the Smaily side too.

### 6.1 Who gets an abandoned-cart reminder (CON-196, Erkki 2026-10-23)

`force_opt_in=false` keeps an unsubscribe, but Smaily still creates an address
it does not have as a **subscribed** contact when an automation is triggered
for it. A reminder to a shopper who never consented therefore subscribed them.
`CartFlusher` now gates every reminder at send time, after it decodes the row
and before the trigger. It reads the contact from Smaily
(`Client::get_contact_consent()`, the "default" account) for every cart:

| Preset | Reminder goes out when |
|---|---|
| 1. All customers | always, unless Smaily has the contact unsubscribed |
| 2. Subscribers only | the cart's WP user has `user_newsletter=1`, OR the box is ticked in this unfinished checkout (classic or block), OR Smaily has the contact subscribed |
| 3. Checkout opt-in only | the box is ticked in this unfinished checkout (classic or block), OR Smaily has the contact subscribed (the preset keeps no store record for accounts) |

- A contact Smaily has as unsubscribed gets no reminder in **any** preset (skip
  reason `unsubscribed`); presets 2/3 otherwise skip with
  `no_marketing_consent`. The row closes through `EventQueue::mark_skipped()`,
  so the Event Log reads it "skipped" with the reason and the Sent filter
  leaves it out.
- The classic checkout reports the box on every order review
  (`woocommerce_checkout_update_order_review`), and the box carries
  `update_totals_on_change`, so a change of the box alone posts one (CON-202); `CartHookHandler` stores the
  last report in the tracker row's own `cart_content` JSON
  (`{"items": [...], "newsletter_optin": true}` while ticked, the plain item
  list otherwise — `CartSessionStore::encode_content()`), no schema change.
  The block checkout sends the box as it changes, through the Store API cart
  extension route (`extensionCartUpdate`, namespace `smaily-checkout-optin`,
  `CartHookHandler::on_store_api_newsletter_update()`), into the same
  `cart_content` flag (PRO-4263); the subscription itself still comes only
  with the placed order. The classic billing email carries
  `update_totals_on_change` too, so a typed or corrected address reaches the
  tracker about a second after the last key once the address is complete;
  because WooCommerce's checkout script skips that refresh while a required
  address field is empty, an inline line on `wc-checkout` also triggers
  `update_checkout` on the email field's `change` (CON-325). A block tick
  recorded before a page reload stays until the shopper changes the box
  (Erkki: no on-load sync).
- A Smaily read that fails takes the normal retry path — never a blind send.
- Independent of the "Sync contacts to Smaily" switch (PRO-1678/PRO-1742).
- A contact the store remembers as unsubscribed or deleted in Smaily
  (CON-520) gets no reminder in any preset (skip reason `unsubscribed`,
  without a read): a deleted contact reads as not found, and the trigger would
  create it as subscribed.
- Accepted limits: a contact deleted in Smaily that the store does not
  remember — deleted before the store first read Smaily's action log after
  CON-520, longer ago than the log reports (about 30 days) — reads as not
  found, so preset 1 enrols it again as subscribed; a guest's tick made
  before CON-439 in preset 2 with `include_guests` off never reached Smaily,
  so such a returning guest is reminded only after ticking the box again at
  checkout.

### 6.2 Who gets the first-order email (CON-386, Erkki 2026-11-20 via CON-381)

The first-order email has the same problem — Smaily creates the buyer as a
subscribed contact — and gets the same rule: the main `Flusher` asks
`AutomationConsent::refusal()`, the one rule `CartFlusher` asks too (the
table in § 6.1 applies, "this checkout" being the checkout of the order).
The row carries the consent inputs at the top level of its payload:
`user_id` (the buyer's account — a guest order never starts the email) and
`newsletter_optin` when the order's own newsletter box was ticked (classic
from the posted fields, block from the `_smaily_newsletter_optin` order
meta). The store record and Smaily are read at send time, before the
workflow is found, so a stopped email makes no discount code. A stopped row
is closed as skipped with the reason (`last_response` `{outcome: skipped,
reason}`, like the stale-subscription skip); a failed read retries. The
welcome is not gated here (it starts on the shopper's own opt-in, PRO-4093).

## 7. Architecture (CC-1 single source)

One decision core, consumed by every surface:

- **`ContactSyncMode`** — reads `smly_plus_contact_sync_mode` + `include_guests`;
  exposes a pure policy: `{ audience, send_semantics, reconcile_direction,
  automation_force_opt_in }`.
- **`ContactAudience`** — "should this user / email be synced?" Used by the live
  `HookHandler` (per-event gate), `BackfillJob` (the `get_users` query filter),
  and the reconcile job.
- **`ContactSyncPolicy`** — `is_unsubscribed` + `force_opt_in` decisions.
- **`ContactReconciler`** — Smaily → WP sync-back, every preset since
  CON-520 (an opt-in sets `user_newsletter` in consent mode only and forgets
  the record in every mode; every unsubscribe,
  delete and complaint is remembered in `OptOutMemory`). The old
  unsubscribe-pull lives here, generalised to both directions. **Delta-first (Erkki, resource concern):** the
  standing reconcile polls the Smaily **action-log** (`GET /api/history.php`,
  `since_seq_id` cursor) for only `optin`/`optout`/`delete`/`complaint` deltas —
  O(changes), a handful of requests, fine on shared hosting even for large bases.
  A full `GET /api/contact.php?list=1` pull is the **occasional re-baseline only**
  (onboarding / manual / stale-or-missing cursor — the action-log's ~30-day
  retention means a long-dormant poller needs a re-baseline to recover the gap).
  Never a full pull on every tick. Cursor persisted in
  `smly_plus_contact_reconcile_seq`. Mirrors the engine's action-log approach
  (`re/docs/CONTACT_RECONCILIATION_DESIGN.md`) and the consent-strategy split in
  `docs/CONSENT_STRATEGY_COMPARISON.md`.

**Integration points:**
- `HookHandler` live gate → `ContactAudience`.
- `BackfillJob` audience filter + the SP-D daily refresh → `ContactAudience` +
  `ContactSyncPolicy`.
- `on_contact_sync_tick` (the SP-D cron takeover) → mode-aware refresh. The
  buggy legacy `Cron::smaily_sync_subscribers` mass-send is no longer fired in
  any mode.
- `on_contact_reconcile` (its own Action Scheduler action every 15 minutes,
  CON-511; it was part of the daily tick before) → (every mode since CON-520,
  contact sync or the welcome on — CON-511 addendum) `ContactReconciler`.
- `AutomationRouter::trigger_automation` → `ContactSyncPolicy::force_opt_in()`.
- `LegacyHookBridge` already strips the legacy live hooks post-wizard; unchanged.

## 8. Storage, default, migration safety

- `smly_plus_contact_sync_mode` — enum, **default `consent`**.
- `smly_plus_contact_sync_include_guests` — bool, default `false`.
- **Default = consent is both lawful-safe and back-compat-safe:** legacy's cron
  already filtered `user_newsletter=1`, so a consent default matches existing
  behaviour — upgrading never silently broadens the audience. Legitimate interest
  is always a deliberate opt-in.
- Prike sets preset 1 explicitly at cutover (which also resolves its missing-
  contacts problem).

## 9. UI / UX

Lives in **`Step2Subscribers`** (wizard) and its **Settings** mirror, matching
the existing `Card` / `Toggle` / `Checkbox` / `Banner` primitives:

- A new **"Contact sync mode"** `Card` above "Contact synchronisation", with the
  three presets as selectable **radio-cards** (title + one-line description each),
  same visual language as the existing cards.
- Selecting **"All customers (legitimate interest)"** reveals a **`Banner`
  tone="warning"`**: *"This sends every customer to Smaily regardless of marketing
  consent. Make sure you have a lawful basis (legitimate interest). Automation
  triggers may re-subscribe contacts — see settings."* (role="alert").
  **As shipped (PRO-3609):** the banner names the soft opt-in requirements —
  marketing only about products similar to what the customer bought, a clear
  way to refuse marketing at purchase, and the merchant's own responsibility
  for the legal basis. (The automation sentence never shipped; PRO-1716.)
- An **`include_guests` `Checkbox`** under the mode card (default off), shown for
  preset 1 only since CON-439 ("Also sync guest buyers who did not tick the
  newsletter box").
- ~~An advanced **"Force opt-in on automation triggers" `Toggle`** shown ONLY
  for preset 1.~~ **RETIRED (PRO-1716)** — no such control renders anywhere.
- Preset 2 shows a short info `Banner` that the store mirrors Smaily's
  unsubscribes/returns daily.
- The existing "Subscription checkboxes" + "Fields to sync" + "Initial backfill"
  cards stay; their relevance follows the mode (e.g. the checkboxes matter for
  presets 2/3).

## 10. GDPR guardrails

- Default consent; legitimate interest is deliberate + warned.
- Audience is never silently broadened on upgrade.
- Every preset sends `force_opt_in=false` (PRO-1716) so automations cannot
  re-subscribe.
- The lawful basis is the **merchant's** responsibility; the plugin provides a
  faithful mechanism for the chosen basis.

## 11. Scope boundaries & open questions

**Out of scope (unaffected by the mode):**
- **Rec-engine customer ingest** (`CustomerHookHandler`) — a different
  destination (the recommendations engine, gated by `is_connected()`), not Smaily
  contacts.
- **Abandoned-cart as a feature** keeps its own enable toggle; who gets a
  reminder follows the preset (§ 6.1, CON-196).

**Resolved decisions (Erkki, 2026-06-30):**
1. Preset 1 automation `force_opt_in`: **default `false`** (honour unsubscribes
   even under legitimate interest — GDPR Art. 21). The advanced override toggle
   this decision also granted was **retired in PRO-1716** — `false` everywhere,
   no override.
2. Preset names: keep **"All customers (legitimate interest)"** / **"Subscribers
   only (consent)"** / **"Checkout opt-in only"**.

## 12. Implementation sequence (after design sign-off)

1. **Mode config + `ContactSyncMode`/`ContactAudience` core** + wiring into
   `HookHandler` (live `contact.sync` gate) + `BackfillJob` (audience filter).
   **DONE (F3-48.1).** Send semantics (`is_unsubscribed` on opt-out) deferred to
   step 5 with the regression locks.
2. **`ContactReconciler`** (Smaily→WP, both directions, consent mode) —
   **action-log delta poll** (`history.php` + `since_seq_id`) as the standing
   reconcile, full `list=1` pull only as an occasional re-baseline. **DONE
   (F3-48.2)** — `Client::get_action_log()` + `Client::list_contacts()` +
   `ContactReconciler::reconcile()`/`rebaseline()`, not yet wired.
3. **SP-D cron takeover** (`on_contact_sync_tick` → `ContactReconciler::reconcile`
   + mode-aware `BackfillJob` refresh via a non-clearing `start(false)`; legacy
   buggy mass-send retired). Wires step 2 in. **DONE (F3-48.3)** —
   `start(bool $reset_freshness)` + `BackfillJob::should_start_refresh()` (re-arm
   guard) + the rewritten tick (reconcile + non-clearing refresh; legacy
   `smaily_connect_cron_sync_subscribers` no longer fired, left orphaned).
4. **`AutomationRouter` `force_opt_in`** made mode-driven (welcome / first_order /
   abandoned_cart unified). **DONE (F3-48.4)** — `trigger_automation` now passes
   `ContactSyncMode::automation_force_opt_in()` (consent/checkout → always `false`;
   legitimate interest → `false` unless the advanced toggle is on). Replaces the
   hard-coded `true` default.
5. **Settings / wizard UI** — mode radio-cards + warning banner + `include_guests`.
   **DONE (F3-48.5)** — "Contact sync mode" Card in `Step2Subscribers` (3 radio
   presets, legitimate-interest warning Banner, `include_guests` checkbox,
   preset-1-only force-opt-in toggle); wired through the wizard reducer
   (`SET_CONTACT_SYNC_MODE`/`SET_INCLUDE_GUESTS`/`SET_AUTOMATION_FORCE_OPT_IN`),
   `buildTabPayload`/`hydrate`/`settings-reducer`, `SettingsEndpoint::
   save_subscribers` (validated) + `EnvDetector::saved_settings` (boot). New
   English `__()` strings — `.pot`/`-et.po` regen + ET translation is a packaging
   step (`bin/build-i18n.sh`).
6. **`is_unsubscribed` opt-out semantics + regression locks** — **DONE (F3-48.6)**.
   A `user_newsletter` meta-transition handler (consent mode) enqueues a separate
   `:consent` contact-sync row: opt-in (→1) → `is_unsubscribed=0`, opt-out (1→0)
   → `is_unsubscribed=1`; the regular data sync never sends `is_unsubscribed`.
   Also fixed a latent bug: the `Flusher` dropped the top-level `language` on the
   live contact-sync path (only the backfill sent it) — now forwarded alongside
   `is_unsubscribed`. Regression locks added.
7. **Cutover (Prike)** — install plugin → wizard → preset 1 → Make data-sync off.

Builds on F3-47 (the language resolver — already shipped, mode-independent).
