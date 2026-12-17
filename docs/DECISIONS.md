# DECISIONS.md — Smaily Connect technical decisions

The canonical log of all significant technical design decisions in the Smaily
Connect plugin, with the reasoning behind each. (Maintained through Phase 3 as
`DECISIONS_DRAFT.md`; finalized under this name 2026-06-11 — the single-file
F-numbered log was chosen over an ADR-per-file split.) Purpose: a future developer
(including a future you) can quickly understand **why** the plugin is the way it
is, not just **what** it is.

Each decision follows a short form:
- **Context** — what the situation or problem was
- **Decision** — what was chosen
- **Rationale** — why
- **Alternatives** — what was rejected and why (when relevant)
- **Relationships** — how it influences other decisions (when relevant)

At the end of Phase 3 this is refined into a final `DECISIONS.md` or split into
ADR files (`docs/adr/NNNN-decision-name.md` pattern).

---

## Cross-cutting — project-wide decisions

### CC-1: Single-source-of-truth components (DRY discipline)

**Context:** the same logic in two places drifts — when one side changes, the other
falls behind. Several drift bugs were found at the end of Phase 2 (read/write key
mismatch).

**Decision:** if the same logic or data structure is used in two or more places,
create **one shared component** and delegate to it from each call site.

**Concrete examples:**
- `SubscriberPayloadBuilder.php` — WP user → Smaily payload. Backfill and
  HookHandler delegate to it.
- `buildTabPayload` (TypeScript) — wizard and Settings import the same mapper
- `Client::PATH_*` constants — all plugin↔engine URLs from one place
- `EndpointRegistry.php` — one declarative route list, Bootstrap + tests read the
  same source
- `IngestQueue` — all rec-engine event types share one table/API/idempotency
  mechanism (variant A)

**Rationale:** all the late-Phase-2 drift bugs (syncFields read/write mismatch,
restRoot/restUrl, wp_subscription, automation_mapping) **all** came from duplicated
logic. One source of truth makes drift structurally impossible.

**Consequence:** when adding a new feature, **always ask**: "is this logic already
somewhere? Can I delegate to an existing shared component?"

---

### CC-2: Read/write symmetry rule

**Context:** half the Phase 2 bugs were "writes with key X, reads with key Y" —
subtle, invisible at the unit-test level, surfaces in staging.

**Decision:** every data write must be **tested with a round-trip** — the write
happens with key X, **a test reads back with key X**. If the key names diverge, the
test fails automatically.

**Consequence:** the integration test suite (3.0) `SettingsRoundTripTest` and in
every feature sub-PR (e.g. pinning the `endpoints[ingest_catalog]` key name in
catalog).

---

### CC-3: Sensitive credentials never in code, chat, or reports

**Context:** in Phase 3 sub-PR 3.0 the agent's report leaked the setup token
(`Fey-...`). The token was rotated immediately, but the pattern had to change.

**Decision:** the **values** of setup tokens, api keys, passwords, and crypto keys
must not end up in:
- Code (committed) — use encrypted `wp_options` storage
- Chat / report text — refer to "env variable", "encrypted in DB"
- Commit messages — same
- Log files (including debug.log) — sanitize

**Consequence:** agent discipline: before sending a report, scan for sensitive
values. Credentials are passed in a separate terminal via env variables, not in chat.

---

### CC-4: Encryption via the `Cypher` class (Smaily password + rec-engine api-key)

**Context:** the plugin stores two sensitive credentials: the Smaily password and
the rec-engine api-key. Both must be encrypted at rest.

**Decision:** both are encrypted with the same `Cypher` class, stored in
`wp_options` with the **`autoload=false`** flag (doesn't go into the `alloptions`
cache — perf, and doesn't end up in mass dumps).

**Rationale:** the same pattern for both sensitive credentials means an easier
audit ("check that everything sensitive is Cypher-encrypted and `autoload=false`").
Phase 3 3.1 security checkpoint pins the cipher-string length in the DB.

---

### CC-5: Build marker (`buildHash`) against cache ambiguity

**Context:** the late-Phase-2 staging-bugfix cycle burned several iterations on
"is it a bug or stale cache?". The plugin was reinstalled several times to confirm
that staging was even running the right code.

**Decision:** the boot payload contains `buildHash` (git commit hash, with a
`-dirty` flag if the working tree is modified). A console check
`window.smailyConnectBoot.buildHash === "abc1234"` confirms in a second whether
the right code is running.

**Rationale:** without it all staging debugging is blind. ~5 lines of code, saves
hours.

**Generalization:** every future project (Shopify app, etc.) needs a marker like
this from day one.

---

### CC-6: wp-env + Chromium in the agent's environment (sees real WP)

**Context:** in late Phase 2 the agent fixed things blindly through staging — guessed
a fix, the human tested, broke, repeat. The alignment bug took 5 attempts.

**Decision:** Docker + wp-env (WP 6.9.4 + WC 10.7 + Polylang) + Chromium **in the
agent's environment**. The agent sees real WP itself, reads debug.log, reproduces
bugs.

**Rationale:** the backfill bug (missing DB table) would **never** have been
resolved through the staging cycle — it required real WP for `SHOW TABLES` to
expose what was missing. The first wp-env run resolved it.

**Rule for new projects:** if the agent is building something that runs in
environment X, the agent needs **access to environment X from day one**, not later.
Fixing blind is slow and inaccurate.

---

### CC-7: Mock server by default, live behind env flag (rec engine)

**Context:** the rec-engine setup token is **one-time use** (spec §7.1) — CI can't
run repeatedly with the same token. Every test would burn the token.

**Decision:** `RecEngineMockServer.php` (`php -S` locally) serves a spec-shaped
`/api/setup/exchange` + `/api/v1/ingest/*` mock. By default all integration tests
use the mock. **Live tests** against the real engine run only with the
`RECENGINE_LIVE=1` env flag (local manual confirmation + a Chromium walk before ZIP).

**Rationale:** the mock tests **plugin logic** (deterministic, CI-friendly), the
live call tests **compatibility** (against the contract). Different purposes, not
competing.

**Consequence + lesson:** the 3.1.2 path bug proved that **a mock can hide** a
real-engine mismatch when the mock is built around the same wrong assumption as the
plugin. **A live test is MANDATORY before ZIP** (not just "if we get to it").

---

### CC-8: Two-repo contract sync via embedded header note

**Context:** the API contract (`RECENGINE_API_CONTRACT.md`) lives in both the
plugin repo and the engine repo. The two copies must stay byte-for-byte
synchronized — and drift between them caused integration bugs in 3.1.2 (path
prefix) and 3.2.2 (endpoints-map keys). A separate `CONTRACT_SYNC.md` document
would introduce indirection (someone reads the contract, doesn't know it's
shared, doesn't think to look for a separate sync doc).

**Decision:** the sync process lives **in the contract document itself** — a
~10-line header note right after the title, documenting that the file exists
in two repos and the process for keeping them aligned.

**Rationale:**
- Information is where the reader is already looking (in the contract file).
  No need to know that a separate sync doc exists.
- New contributors on either side see the sync process the first time they
  open the contract — no tribal-knowledge erosion.
- Past drifts (`/api` prefix, `event_id` body coverage) are referenced in the
  note as concrete proof that the process matters.

**Alternatives rejected:**
- Separate `CONTRACT_SYNC.md` document — adds indirection without adding
  content. Reader has to know it exists.
- No formal documentation, "just talk in Slack" — relies on tribal knowledge,
  which the past drifts proved insufficient.
- Git submodule or a separate `smaily-recengine-contracts` repo — over-
  engineering for two consumers. Revisit when a third consumer (Shopify app,
  Milestone 3 on the plugin roadmap) arrives.

**Consequence:** the header note is implemented in both repos in the same work
session — first practical demonstration of the sync process. CI check that
verifies byte-identical content between repos is a backlog item (low priority,
triggered when a third drift occurs).

---

### CC-9: Single canonical path, not "canonical + legacy"

**Context:** when the engine implements a new contract behavior (e.g. W1
per-item Layer-2 dedup in Route A), the temptation is to retain the previous
behavior as "legacy backward-compat" alongside the new canonical path. This
creates two parallel paths in code, schema, and documentation. During W1
implementation, the engine team initially kept wrapper-level `event_id` dedup
as a legacy boolean-shape response alongside the new per-item integer-counts
path.

**Decision:** if there are **no prior clients** depending on the previous
behavior, remove it. Single canonical path is the right state.

**Rationale:**
- Less code to maintain (one Zod schema, one response shape, one dedup
  mechanism)
- Less documentation surface (one canonical path, not "canonical vs legacy"
  split that future readers have to disambiguate)
- Less test coverage spread (one path to validate end-to-end, not two)
- Less audit surface (one security and validation model)
- Less drift risk during ongoing work — when the canonical path evolves across
  Route A work items, only one path needs to keep up
- Less confusion for future developers ("why two shapes? what's the
  difference? when does each apply?")

**Concrete application:** in W1, wrapper-level `event_id` dedup is removed
entirely. Per-item is the only path. The plugin has always sent per-item
(`CatalogPayloadBuilder` places `event_id` inside each product object), so
removing wrapper-level doesn't affect the plugin — plugin is already aligned
with the canonical path.

**When this rule does NOT apply:** if a previous behavior has actual consumers
(existing customer integrations, deployed sister services, public API),
backward-compatibility may justify keeping a legacy path with a documented
deprecation window. Verify "no consumers" before applying this rule.

**Practical check before removing**: confirm with the human owner that no
clients depend on the to-be-removed path. The plugin-engine pair here had no
prior clients of the plugin ingest endpoints (production data flowed through
admin CSV upload, not plugin ingest), so wrapper-level had no consumer to
protect.

---

### CC-10: Upstream sync cadence — quarterly review of fork parent

**Context:** the plugin is a fork of `sendsmaily/smaily-wordpress-plugin`. The
upstream continues to receive commits — bug fixes, compat updates, occasional
security patches. The first upstream audit (`docs/audits/UPSTREAM_AUDIT.md`,
2026-06-03) found 14 commits accumulated since fork point, including 6 bug
fixes confirmed reproducible in our fork. Without a deliberate sync rhythm,
upstream fixes accumulate silently and the fork drifts further from a safe
reference.

**Decision:** review upstream commits on a **quarterly minimum** cadence,
with ad-hoc reviews triggered by:
- Security disclosures (CVE on WordPress / WooCommerce / a dependency)
- Major WordPress or WooCommerce releases (compat-fix likelihood)
- Pilot-client reports that match an upstream-fixed issue

**Process** (documented in `docs/audits/UPSTREAM_AUDIT.md` as a cumulative log):

1. `git fetch upstream`
2. List commits since the previous audit's HEAD: `git log <prev-audit-head>..upstream/main --oneline`
3. Categorize each commit:
   - 🔴 Security → cherry-pick (P0)
   - 🟠 Bug fix → cherry-pick if confirmed present in our fork
   - 🟡 Compat → discuss with project owner (versions, deprecations, etc.)
   - 🟢 Equivalent already in place → ignore, note in audit
   - ⚪ Not relevant → ignore, note in audit
   - 🔵 Style only → ignore (we have our own style)
4. For each 🟠 candidate, **verify the bug is present in our code** at the
   line level before recommending cherry-pick. Don't assume file existence
   means bug presence.
5. Audit document is committed first (pure audit, no code changes). Project
   owner reviews. Approved cherry-picks land in subsequent commits, each
   with `ci:strict` + integration tests passing.

**Rationale:**
- **Upstream bugs continue to affect our fork** until either (a) the affected
  legacy code is replaced, or (b) the fix is cherry-picked. Both are valid
  paths; the choice is per-feature, not blanket.
- **Audit-before-action** keeps the project owner in control of strategic
  drift — some upstream changes (PHP/WP minimum version bumps) intentionally
  conflict with our pilot-compatibility targets and must be rejected even when
  upstream considers them progress.
- **Cumulative log** in `docs/audits/UPSTREAM_AUDIT.md` (rather than ephemeral notes)
  means a new contributor or a future Claude session can read the entire fork
  history of sync decisions in one place.

**Phase 4 strategic question (deferred):** whether to retire the legacy
integration layer entirely (eliminates upstream dependency for those files) or
maintain coexistence (requires continued upstream sync). The Phase 3
architecture intentionally builds alongside legacy rather than replacing it
(F1-1); this question gets revisited when the new architecture is feature-
complete (post-Route-A, post-pilot).

**Consequence:** in the audit log, every cherry-pick decision is traceable to
a categorization and rationale. If a pilot regression later traces to a
known-but-unpicked upstream commit, the audit log shows whether that was an
explicit "ignore" decision or an oversight. Audit-first prevents both blind
adoption and silent omission.

---

## Phase 1 — Smaily-side infrastructure

### F1-1: Coexistence strategy (legacy + new side by side)

**Context:** the existing `sendsmaily/smaily-wordpress-plugin` (legacy
`Smaily_Connect\*` namespace) works and pilot clients use it. A new rewrite would
be **risky** (regressions) and **slow** (can't reuse the legacy WC integration).

**Decision:** the new `Smaily\Connect\*` namespace lives side by side with legacy
**in the same plugin**. Migration is gradual: new code takes features over one by
one, legacy stays for backward compat, gets removed in the Phase 4+ cycle.

**Rationale:** **reduces pilot-client risk** (the legacy path keeps working if the
new one breaks). Lets the new UI (React wizard) be built **in parallel** with the
existing WC integration.

**Alternatives rejected:**
- **Full rewrite as a new plugin** — risky, requires merchant handover
- **In-place refactor** — interrupts pilot-client work, high regression risk

**Consequence:** in late Phase 2 two bugs surfaced (2.H.4, 2.H.5) from the
`pre_update_option_smaily_connect_api_credentials` legacy hook crashing during new
REST saves. Fix: `REST_REQUEST` guard early-skip. **Phase 4 cleanup** replaces it
with a `current_filter()` / context-arg check.

---

### F1-2: DB Migrator + numbered SQL migrations (not one schema file)

**Context:** the plugin needs its own DB schema (event queue, backfill job,
automation mapping, rec event queue, rec visitor). It expands over time.

**Decision:** a `DB Migrator` class + numbered SQL migrations
(`0001_event_queue.sql`, `0002_...`, ...). The activation hook runs any missing
ones. Version stored in `wp_options` (`smly_plus_schema_version`).

**Rationale:** lets the DB schema **expand version by version** without redefining
the whole schema. The activation hook is idempotent (existing migrations are
skipped).

**Consequence + lesson (2.H.7):** `dbDelta` is **sensitive** — comments (`--`)
caused a column-recognition error and the table wasn't created. SchemaMigrationTest
(Phase 3 3.0) now pins table existence after activation.

---

### F1-3: Multilingual adapter pattern (WPML/Polylang/TranslatePress/SiteLocale)

**Context:** the WP ecosystem has **4 different** multilingual plugins, each with
its own API. The plugin must detect the language regardless of which one is active.

**Decision:** a `MultilingualAdapter` interface + 4 concrete adapters
(`WpmlAdapter`, `PolylangAdapter`, `TranslatePressAdapter`, `SiteLocaleAdapter`).
`EnvDetector` picks the active one, the plugin queries language through the adapter
API.

**Rationale:** **a new multilingual plugin only needs a new adapter**, not
`if (is_wpml()) ... elseif (is_polylang()) ...` across the plugin code. The adapter
pattern is the standard solution when runtime polymorphism isn't available natively.

**Alternatives rejected:**
- Support only one (Polylang) — shrinks the client base
- if-elseif at every multilingual touch point — grows the surface area to control

---

### F1-4: Action Scheduler over WP-Cron

**Context:** the plugin needs background processes (backfill, event flush, retries).
WP-Cron is WordPress's built-in, BUT it's **request-driven** (relies on visits) —
slow/irregular on a low-traffic site.

**Decision:** Action Scheduler (already a dependency through WC anyway, small
addition). It gives us:
- Real async (not visit-dependent)
- Retry mechanism built in
- Admin UI (Tools → Scheduled Actions) for observability

**Rationale:** **the dependency is already there** (Smaily Connect requires WC), AS
is production-grade and a debug tool exists.

**Consequence:** Phase 3 IngestFlusher uses an AS callback, retry logic is at the
AS level. Client-level retries are lowered (1-2 attempts) to avoid blocking the
AS worker with a 31-second in-request backoff.

---

### F1-5: Magic-link auth (not a password) for the wizard

**Context:** the plugin wizard needs user authentication against Smaily during
setup.

**Decision:** magic link via email (not a password). The same pattern as
Tuduaeg.ee.

**Rationale:** **UX** — the user doesn't have to remember a password. **Security**
— no password to compromise. **Smaily support** — the Smaily API supports magic-link
generation.

---

## Phase 2 — React wizard + Settings UI

### F2-1: React + Vite + Tailwind, not native WP-admin

**Context:** the wizard and Settings UI need to be modern, mobile-friendly, fast.
Native WP-admin (PHP render + jQuery) is slow to develop, hard to test, has a dated
look.

**Decision:** **React + Vite + TypeScript + Tailwind** for the whole UI. PHP only
renders the mount point + boot payload; React takes over.

**Rationale:**
- **TypeScript** — compile-time error checking, indispensable for a large UI
  codebase
- **Vite** — fast build, hot reload in development
- **Tailwind** — utility-first, consistent style system, no per-component CSS files
- **React** — component-based reuse, state management (reducer), Vitest tests

**Alternatives rejected:**
- Native WP-admin — slow, dated, hard to test
- Vue/Svelte — less common, fewer WP-ecosystem examples

---

### F2-2: Custom 14 primitives, not a UI library (shadcn/ui or similar)

**Context:** the Smaily brand style is its own (pink + dark navy). Third-party UI
libs (Material, Ant, Chakra) don't fit visually.

**Decision:** **14 custom primitive components** (Button, Input, Card, PillTab,
StepRail, etc.) in Tailwind style, matching Smaily brand colors and typography.

**Rationale:** **brand consistency** + **smaller bundle** than shadcn/ui (which
would pull in all of Radix-deps) + **full control** over UX details (animations,
focus states).

**Consequence:** the layered-input pattern (native `<input>` with `opacity:0` plus
a custom span on top) resolved the Phase 2 alignment bug (WP core `load-styles.php`
margin -0.25rem beat Tailwind by specificity).

---

### F2-3: Wizard-first architecture (`setup_completed` flag)

**Context:** Settings and the wizard are **two** edit UIs for the same config. A
user could open Settings directly and skip the wizard — but that assumes they know
what to configure at each step.

**Decision:** Settings is reachable **only** after the wizard's Finish
(`smly_plus_setup_completed = true`). Before Finish: a Settings URL **redirects to
the wizard**.

**Rationale:**
- **Onboarding design** — the user gets a guided experience before "100 settings"
  intimidation
- **Fewer support questions** — the wizard ensures everything required is
  configured, not "why doesn't it work?"
- **Settings = editing after onboarding**, not initial setup

**Alternatives rejected:**
- Settings always open — confuses a new user ("where do I start?")
- Wizard only on first install, hidden later — loses "Re-run wizard"

**Consequence:** `uninstall.php` (sub-PR 2.J) **must** remove
`smly_plus_setup_completed`, otherwise a reinstall doesn't trigger the wizard
(discovered in Erkki's staging test).

---

### F2-4: Progressive disclosure in Settings

**Context:** Settings has 5 tabs (Connection, Subscribers, WooCommerce,
Recommendations, Integrations). Not all are always relevant — Subscribers/WC/Rec
**require a Smaily connection**.

**Decision:**
- **Connection is always visible**
- **Subscribers/WC/Rec are locked** until `smailyConnection === 'success'`, with a
  banner "Smaily connection required"
- **Integrations is always visible** (info-only, doesn't require a connection)
- **Hash deep-link to a locked tab** bounces to Connection

**Rationale:** **reduces confusion** — the user doesn't see locked tabs they have
no context for. Natural flow: connect → configure (tabs unlock).

---

### F2-5: Continue saves every step (not just Finish)

**Context:** originally the wizard Finish was a **stub** — `redirect to Settings`,
no save. We discovered that all wizard flow data was lost, because nothing was
saving.

**Decision:** **every Continue click POSTs its step's payload** before navigating
to the next step. Finish gets simpler: it only sets `setup_completed = true` (all
data is already saved).

**Rationale:**
- **Resilient to interruption** — the user can close in Step 3 → Steps 1-2 are
  saved → on return they continue from Step 3
- **A simple mental model** — "this step is done"
- **Step 1 credentials save immediately** — Step 3 workflows-fetch can use them
  (if saving were on Finish, Step 3 wouldn't see the credentials)

**Alternatives rejected:**
- Save only on Finish — everything is lost on cancel
- Save on every field change — many network requests, bad perf, race conditions

**Consequence:** the wizard and Settings have **different save patterns**: the
wizard does Continue-save (linear onboarding), Settings does Save/Discard per tab
(editing). Both are right in their own context. The shared `buildTabPayload`
keeps the logic in one place.

---

### F2-6: Mode A/B/C multilingual (account mapping)

**Context:** a multilingual WP site can have a **separate Smaily account per
language** (Mode A), **one Smaily account for all languages** (Mode B), or a
**hybrid** (Mode C — a default account plus per-language overrides).

**Decision:** three explicit modes, the user picks one in wizard Step 1. The
backend resolves with an `accountKey` parameter for "which account for this data":
- Mode A: `accountKey = language-code` (`et`, `en`)
- Mode B: `accountKey = 'default'`
- Mode C: `accountKey = 'default'` + per-language override map

**Rationale:** **flexibility** — different Smaily merchants are organized
differently. Estonian market typically Mode A (separate campaigns per language),
larger markets typically Mode B (one brand account).

**Consequence:** `EnvDetector::accountKey($language)` resolves the mode logic, so
backend call sites query it rather than each doing their own if-elseif.
Consolidated in the `Settings\Credentials` value object.

---

### F2-7: Field-mapping standard — Smaily's official convention is canonical

**Context:** the plugin syncs WC user fields to Smaily (First name, Phone, Gender,
etc.). Every Smaily field has a **field name** — this must be **consistent** across
the WC plugin / Shopify app / rec engine, so that the same contact from different
sources doesn't produce duplicated fields.

**Decision:** the **Smaily official WC plugin's
(`sendsmaily/smaily-woocommerce-plugin`) convention is canonical**. We use its
field names: `first_name`, `last_name`, `store`, `user_phone`, `user_gender`,
`birthday`, `customer_id`, `customer_group`, `first_registered`, `site_title`,
`nickname`. Documented in `FIELD_MAPPING.md`.

**Rationale:**
- **Backward compat** — the pilot client's existing Smaily templates
  (`{{ first_name }}`) keep working
- **Cross-platform consistency** — WC + Shopify + rec engine speak the same field
  language
- **Upstream compatibility** — our plugin is a fork of the official one, syncing
  is easier

**One subtle detail:** `user_phone` and `user_gender` keep the `user_*` prefix
(even though `first_name` doesn't) — backward compat with WP-meta names and with
the pilot client's existing segments and templates. Compatibility wins over
consistency.

**Platform-specific fields are namespaced:** `wc_*` (WC-only), `shopify_*`
(future), `rec_*` (rec-engine derived). Cross-channel fields (first_name) are
shared, platform-specific fields are isolated.

---

### F2-8: Mode A "default account" logic

**Context:** in Mode A the user configures language-specific accounts (et, en).
But **what happens** when WC produces a contact without language information (e.g.
through a non-multilingual plugin)?

**Decision:** Mode A always has **one default account** (e.g. the first one
defined), and "language-less" contacts go there. A spec-error discovered through
Erkki's domain walkthrough — initially the agent assumed every contact must end
up in a language-specific account.

**Rationale:** **commercial reality** — WC doesn't always carry language context
(admin-created contacts, imported contacts, non-multilingual scenarios). Without a
fallback, contacts would silently disappear.

---

### F2-9: Layered-input pattern (checkbox/radio alignment)

**Context:** WP core `load-styles.php` sets a rule
`input[type=checkbox],input[type=radio] { margin: -0.25rem }`. This **beat
Tailwind by specificity**, breaking the plugin UI (checkboxes were offset).

**Decision:** the **layered-input pattern** — the native `<input type="checkbox">`
is `opacity:0; position:absolute` (hidden, but functional for accessibility), with
a custom span next to it for the visual checkbox (Tailwind style). A click on the
span triggers the native input's focus + click events.

**Rationale:** to **bypass WP-core CSS specificity** without `!important`.
**Accessibility is preserved** (screen readers see the native input). The visual
is under full control.

**Consequence:** the pattern is documented in `STYLE_MAPPING.md`, used for all
checkboxes/radios in the plugin.

---

### F2-10: Empty sync values are omitted (absent != empty)

**Context:** if a WC user has no `birthday`, how does the plugin send it to
Smaily? An empty string (`birthday: ""`) would erase the existing value in Smaily.
`null` may be ignored by the engine.

**Decision:** an **empty source value is omitted from the body** (the field is
**not** in the payload). Smaily semantics: absent (no field) != empty (the field
is there but blank).

**Rationale:**
- **Preserves existing data in Smaily** on re-sync (if the data disappeared on the
  WC side due to a bug, it isn't erased in Smaily)
- **Smaily's official convention** — the same pattern used by Smaily and other
  plugins

**Consequence:** the same logic carries into Phase 3 rec-engine PayloadBuilders
(CatalogPayloadBuilder omits empty `description`/`image_url`).

---

## Phase 3 — rec-engine integration

### F3-1: Integration test baseline BEFORE features (sub-PR 3.0)

**Context:** the late-Phase-2 staging-bugfix cycle burned ~20 iterations on
integration-boundary bugs (route 404, save/read mismatch, dbDelta crash). Phase 3
adds 10 new REST endpoints = 10× that risk.

**Decision:** **before any rec feature**, build a `tests/Integration/` suite in
real WP wp-env:
- `RestRouteRegistrationTest` — all endpoints register
- `SchemaMigrationTest` — tables + indexes exist
- `SettingsRoundTripTest` — read/write symmetry
- `BuildHashTest` — boot payload is correct
- `DebugLogCleanTest` — no PHP Fatal/Warning from our code
- `RecEngineConnectivityTest` — conditional (env flag)

**Rationale:** **every test references a concrete Phase 2 bug class** — investing
~1 day in 3.0 saves a week in Phase 3.

**Consequence:** must-pass CI gate (not informational) — avoids the "nobody checks
the green light" pattern.

---

### F3-2: EndpointRegistry declarative route list

**Context:** the Phase 2 backfill bug (2.H.7) happened because Bootstrap **forgot**
to register an endpoint. The test didn't catch it (because the test forgot too).

**Decision:** `EndpointRegistry.php` is a declarative route list. **Bootstrap loops
over it**. **The test reads the same list** (RestRouteRegistrationTest).

**Rationale:** **route 404 becomes structurally impossible**, not just "tested for."
One list, two consumers. If someone adds an endpoint to the registry but forgets to
update the Bootstrap code → a **compile-time contradiction**, not a runtime 404.

**Note:** the best architectural step in Phase 3. **Generalizes** to all shared
structures — when two places need to be in sync, **declare in one place** and have
both read from it.

---

### F3-3: Rec engine public + api-key auth (not Vercel SSO)

**Context:** the rec engine is on Vercel, by default behind **Deployment
Protection** (SSO wall). The pilot client can't bypass SSO (a machine client, not
a human).

**Decision:** rec engine production = **No Protection**. Security shifts to the
**api-key layer** (setup token → api-key exchange). Every endpoint requires
`Authorization: Bearer <api_key>`, except `POST /api/setup/exchange` (which uses a
one-time setup token).

**Rationale:** **the correct machine-auth approach** — same pattern as Smaily
(subdomain + username + password). Vercel SSO is a dev-protection (human login),
not a plugin-auth mechanism.

**Consequence:** a critical security ordering — **api-key auth must be enforced
BEFORE No Protection is turned on**, or there's a "public + open" window.
Documented in RECENGINE_TODO.md P0 (engine-team work item).

---

### F3-4: Setup-token UI = full URL, not just the token

**Context:** Step 4 UI needs a setup token. Two variants: the user pastes (a) just
the token or (b) the full URL `https://intelligence.smaily.com/setup/<token>`.

**Decision:** **the full URL**. The plugin parses it: host = base_url, what comes
after `/setup/` = token.

**Rationale:**
- **Less user error** — copying a whole URL is easier than slicing out a token
- **base_url isn't a CONST in code** — staging vs prod URL without a plugin update
- **Flexible** — the engine could one day move (new Vercel project, custom domain)

**Alternative rejected:** just the token + a CONST base_url — a hardcoded base_url
would break staging/prod switching and would require a plugin update on an engine
move.

---

### F3-5: Path constants centralized (Client.php `PATH_*`)

**Context:** sub-PR 3.1.2 path bug — the plugin called `/setup/exchange` (wrong),
the engine expected `/api/setup/exchange`. The ping path was already correct
(`/api/v1/ingest/ping`), but setup-exchange was wrong. **Inconsistency** — paths
weren't centralized.

**Decision:** **10 path constants** in `Client.php` (`PATH_SETUP_EXCHANGE`,
`PATH_PING`, `PATH_INGEST_*`, etc.). All plugin↔engine URLs from one place. No
inline strings.

**Rationale:** **resolves the path-mismatch pattern for good** — everything follows
the same `/api` pattern. 3.2+ ingest endpoints use the constants, not inline strings.

**Lesson (LESSONS.md §2.4):** the mock hid the path bug because the mock was built
around the same wrong assumption as the plugin. **A live test is the only thing
that catches a mock↔engine mismatch.**

---

### F3-6: Endpoints map preferred over constants (engine = source of truth for paths)

**Context:** the plugin gets an `endpoints` map from setup-exchange — engine-returned
URLs for every endpoint. The plugin could ignore it (use hardcoded `PATH_*`) or
prefer it.

**Decision:** the plugin **prefers the engine-returned endpoints map** over
constants. `RecEngineSettings::endpoints()['ingest_catalog']`, falling back to
`Client::PATH_INGEST_CATALOG` only when the map is empty (pre-setup-exchange).

**Rationale:**
- **Engine = source of truth for paths** — the right direction of dependency in a
  two-system design
- **Engine path migrations don't require plugin updates** — if the engine moves
  `/ingest/catalog` elsewhere, the plugin follows automatically
- **Fallback is a safety net** — if the map is empty (an early call before
  exchange), the plugin still works

---

### F3-7: Variant A idempotency (uuid on every ingest endpoint)

**Context:** the plugin event queue (`smly_rec_event_queue`) is **uuid-based
anyway** (migration 004 enforced `event_uuid NOT NULL UNIQUE`). Two options for
engine deduplication:
- (A) uuid on every endpoint (browse + catalog + customers + orders) — uniform
- (B) uuid only on browse, the rest use natural-key UPSERT (sku, email,
  external_order_id)

**Decision:** **Variant A** — uuid everywhere. The wire field name is `event_id`
(per the spec §6 browse pattern), the plugin side is `event_uuid` (queue column);
`PayloadBuilder` converts between them.

**Rationale:**
- **Queue model = wire model** uniformity (B would create a divergence)
- **Engine async pipeline race protection** — natural-key UPSERT races on async
  processing
- **Audit trail** — the engine can trace exactly which plugin event matched which
  engine row
- **Plugin-side genericity** — the same `PayloadBuilder` pattern for
  catalog/customers/orders

**Defensive layer (not XOR):** `event_id` is **an extra layer on top of natural-key
UPSERT**, not a replacement. The plugin sends `event_id` → engine uuid-dedup. The
plugin doesn't send it (old version) → engine natural-key UPSERT. **Both work.
Backward compat.**

**Per-item location in the body:** `{"items":[{"event_id":"...","sku":...}]}`,
not top-level wrapper. **Live-verified** in sub-PR 3.2.4 W/P diagnostic test
against the deployed engine (Variant P retry returned `{"deduplicated": 1,
"deduplicated_all": true}`; Variant W still returns the legacy boolean
`{"deduplicated": true}` until W1 wrapper-level removal completes per CC-9).

**Note on the 6/6 sanity test correction:** the engine team's pre-3.2 "6/6
sanity tests passed" report was retrospectively found to test wrapper-level
event_id (which Zod accepted) rather than per-item (which Zod silently
stripped). The actual per-item Layer-2 implementation arrived in Route A W1
(after the 3.2.4 plugin live test surfaced the silent-strip behavior). This is
why 3.2.4 live testing matters and why mock-vs-deployed must be validated for
spec examples too (LESSONS.md §2.4 applied to specs, not just code).

---

### F3-8: Sub-PR 3.2 scope = variant 3 (infra + catalog end-to-end)

**Context:** 3.2 could have been (1) all 3 endpoints together, (2) split into 3
sub-PRs, (3) only catalog + infra.

**Decision:** **variant 3** — IngestQueue + Flusher + HookHandler + AS jobs +
catalog end-to-end. Customers + orders in 3.3 (same pattern).

**Rationale:**
- **3.2 builds NEW infra** (first rec-engine data-ingest machinery) — first time =
  highest risk
- **Catalog end-to-end exercises the whole machine with ONE endpoint** — if an
  infra bug surfaces, it's isolated to the catalog path
- **Customers + orders are "the same pattern"** — 3.3 lands quickly after the
  catalog confirmation

**Alternative rejected:** all 3 together — would make it harder to isolate an
infra bug (is it in infra or in a specific endpoint?).

---

### F3-9: Mock for determinism, live for compatibility

**Context:** the rec-engine setup token is one-time → CI can't repeatedly run live
tests.

**Decision:** (see CC-7 above — cross-cutting). 3.2-specific: `RecEngineMockServer`
extended to catalog/customers/orders/browse endpoints. The live test
(`RECENGINE_LIVE=1`) uses the real api_key against the MiuMjau tenant.

**Consequence:** the mock server must **match the spec exactly** (same response
shape as the engine). LESSONS.md §2.4 pattern: if the mock diverges, integration
goes green but production breaks.

---

### F3-10: Layered Client retry strategy

**Context:** any HTTP call can fail (429, 5xx, network outage). Where to retry?

**Decision:** **two-layered retry**, each layer with its own context:
- **Setup-exchange + ping** (synchronous, user is waiting): Client does a full
  exponential backoff (1+2+4+8+16=31s, max 5 attempts, honoring Retry-After)
- **Ingest flow** (AS-job context): Client max-attempts **1-2**, row-level retry
  goes through the queue table's `next_retry_at` + AS re-tick

**Rationale:** an AS-job 31s block per failing call would **lock the AS worker**
the whole time → other jobs (email side) wait. The queue table is already a retry
mechanism (`next_retry_at`, `max_attempts`) — a Client-level retry would duplicate.

**Consequence:** retry logic depends on the Client constructor parameter (Flusher
passes `max_attempts=1`, others use the default 5).

---

### F3-11: api-key encrypted + never reaches the browser (proxy ping)

**Context:** the plugin stores the rec-engine api-key. The Step 4 UI needs a
"Test connection" button. Option (a) — React fetches the engine directly (api-key
in localhost). Option (b) — React calls a plugin REST endpoint, the plugin makes
the engine call server-side, React only sees the result.

**Decision:** **proxy ping**. React → `POST /wp-json/smaily-connect/v1/rec-engine/ping`
→ the plugin decrypts the api-key → calls the engine → returns status.

**Rationale:**
- **The api-key DOES NOT leak to the browser** — encrypted in DB, plain only in
  server-side memory
- **The boot payload `recEngine` block contains NO apiKey** — only tenant-display
  (connected, tenantName, engineVersion, etc.). React doesn't need the api-key.

**The security checkpoint** in 3.1 pinned all four: cipher-string in DB, setup
token NOT in `wp_options` after exchange, boot payload contains NO apiKey,
endpoints 403 without capability.

---

### F3-12: EnvSeed goes through the real `store(ExchangeResult::success())` path

**Context:** integration tests need a "connected" state as a fixture. One option —
direct SQL into the DB. Another — use the plugin code itself
(`RecEngineSettings::store()` with mock data).

**Decision:** **the plugin-code path** (`store(ExchangeResult::success(fixture-data))`).

**Rationale:**
- **Read/write symmetry is automatic** — the fixture goes through the same code
  path as the real setup-exchange, so if `store()` ever forgot a key, the
  fixture-test would expose it
- **Wp-env DB wipe protection** — the fixture is regenerated on every test-suite
  run, doesn't depend on persisted DB (LESSONS.md §2.6)

---

### F3-13: Systematic spec drift uncovered in 3.2.4 — Route A selected

**Context:** sub-PR 3.2.4 live testing surfaced a wrapper-key drift
(`products` → `items`), which triggered a broader engine-team audit. The audit
discovered the drift was systematic: the contract document was authored
aspirationally, the engine was scaffolded at commit `4ee73b1` with a narrower
implementation, and the two never converged. 6 drifts confirmed across catalog
(items wrapper, category_path non-empty, event_id location, dedup-not-impl)
and at minimum customers + orders (smaily_contact_id required, single-object
not batch, multiple silent-dropped fields).

**Decision:** **Route A** — engine grows to match spec; plugin design is
preserved. Production data for the MiuMjau pilot flows through admin CSV
upload, not plugin ingest, so engine convergence work doesn't disrupt the
pilot's existing data. After Route A complete, pilot migrates from CSV to
plugin sync (D4 in Route A plan v2).

**Rationale:**
- **Plugin design is built on spec** — variant A idempotency (F3-7), batch
  IngestQueue + Flusher (F3-8), per-item event_id (F3-7) are all aligned to
  spec. Route B (spec shrinks to engine reality) would force a plugin-side
  rewrite of design decisions made carefully across 3.0-3.2.4.
- **Pilot day-one capability matters** — campaign-link attribution requires
  `product_url`; sale-aware recommendations require `compare_price`. Route B
  would strip these from the plugin spec, reducing pilot business value.
- **Spec is the contract** — the spec was always v1.0.0; the engine never
  realized it. Route A "realizes" the contract rather than redefining it.

**Alternatives rejected:**
- **Route B** — spec shrinks to engine — loses pilot business value
- **Route C** — hybrid (pilot-critical engine builds, nice-to-have spec
  shrinks) — adds categorization overhead and creates "spec says X, engine
  does X minus N" ambiguity for future contributors

**Strategic decisions locked** (Route A plan v2):
- D1: Smaily UID = email (no `smaily_contact_id` required)
- D2: Variant 1 price semantics (`price` = current, `compare_price` =
  struck-through reference)
- D3: No feature-flag for W4 (clean one-way migration)
- D4: MiuMjau migrates to plugin sync, CSV retired (post-Route-A)
- D5: No pilot-live deadline pressure (quality before speed)

**Consequence:** plugin pause from 3.3 until W4 + W5 of Route A complete
(~2-3 weeks engine work). Plugin's 3.2.4 catalog-end ZIP is produced
independently (W1 already complete). The 6 contract drifts and their
resolutions become CHANGELOG entries on both repos.

---

### F3-14: Mock-vs-live applies to spec documents, not just code

**Context:** the 3.2.4 audit found that the contract document's example
payloads had never been validated against the deployed engine. The 6/6 sanity
test report from the engine team tested wrapper-level event_id (which Zod
accepted) and read as "Layer-2 works" without verifying per-item (which Zod
silently stripped) — the same pattern as the 3.1.2 mock-server divergence,
but applied to specifications rather than code.

**Decision:** specifications must be **live-validated** with the same
discipline as code. When a spec section is authored or revised:
1. Each example payload is run as `curl` against the deployed engine
2. The actual response (status + body) is pasted into the commit message or
   review report
3. Only after live-validation does the spec change get committed
4. Mock servers are then aligned to the live-validated behavior, not to spec
   text

**Rationale:**
- The LESSONS.md §2.4 pattern ("mocks reflect your assumptions, not reality")
  applies to specs too — they're another form of "writing down what you think
  the system does." Specs can drift from reality the same way mocks can.
- 4 (now 6) instances of mock-vs-real drift demonstrated the cost; the
  contract document drift made it 7. Pattern justifies the discipline.

**Consequence:** Route A's cross-cutting process (in plan v2) includes
"deploy-validate every spec example before commit." Plugin team applies the
same on its side when documenting plugin-internal APIs.

---

### F3-15: Single canonical event_id path — wrapper-level removed (Route A W1)

**Context:** see CC-9. The W1 implementation initially kept wrapper-level
`event_id` dedup as a legacy boolean-shape path alongside the new per-item
integer-counts canonical path. With no prior clients on plugin ingest
endpoints (production flowed through admin CSV upload), backward-compat is not
a constraint.

**Decision:** wrapper-level event_id support is removed entirely. Per-item is
the canonical and only path. Single Zod schema, single response shape, single
dedup mechanism.

**Rationale:** see CC-9 (less code, less docs, less audit surface, less drift
risk). The plugin already sends per-item via `CatalogPayloadBuilder`, so
removing wrapper-level has zero plugin-side impact.

**Live verification (3.2.4 walk):** per-item Variant P retry against deployed
engine returns `{"deduplicated": 1, "deduplicated_all": true}` (W1 working as
designed). The W/P diagnostic test stays in `walk-3.2.cjs` as structural drift
protection — if a future change re-introduces wrapper-only behavior or strips
per-item, the walk catches it immediately.

---

### F3-16: Catalog-end milestone — sub-PR 3.2.4 complete

**Context:** sub-PR 3.2.4 completes Phase 3 catalog-ingest. Plugin and engine
are aligned on catalog-end through the canonical per-item Layer-2 dedup, all
fields the engine accepts are populated correctly by the plugin's
`CatalogPayloadBuilder`, and the variant-product expansion works end-to-end.
Catalog ZIP is produced (`smaily-connect-2.0.0-beta.1-a75f096.zip`).

**Decision:** catalog-end is the **canonical reference** for Phase 3 ingest
implementation. Subsequent ingest sub-PRs (3.3 customers, 3.3 orders, 3.4
browse, 3.5 backfill) follow the same architectural pattern:
1. `PayloadBuilder` maps plugin domain → engine wire shape
2. `Client::ingest_*` sends to the deployed engine endpoint
3. `IngestQueue` carries `event_uuid` per row, dedup-protected
4. `IngestFlusher` AS-job sends batches with per-item event_id
5. Mock server matches deployed engine response shape (after live verification)
6. Walk script proves end-to-end against deployed engine before ZIP

**Live-verified scenarios (14/14):**
- Upsert end-to-end (hook → queue → flusher → engine)
- Resend idempotency (Layer-1 UPSERT + Layer-2 dedup)
- Batch 100 products → `processed: 100`
- Variable product → separate event_uuid per variation (2/2 sent)
- Delete → `catalog.delete` event reaches engine
- Partial-success → engine returns `400` for whole batch (all-or-nothing)
- No event_id → Layer-1 natural-key UPSERT (spec §7 backward compat)
- Wrapper Variant W and per-item Variant P diagnostic (W/P-flip captured)

**Consequence:** 3.3 customers + orders can mechanically follow the catalog
template once Route A W4 + W5 complete. The architectural decisions are
proven; the work is "fill in the per-endpoint mappings, apply the same
pattern, live-verify before ZIP."

---

### F3-17: Required-if-always-sent principle (W2 application)

**Context:** during Route A W2 (catalog field expansion), the engine team
flagged that `product_url` and `in_stock` were marked required in spec §3
but the engine Zod schema was lenient (`optional()` and `default(true)`
respectively). They asked whether plugin always sends these — if yes, tighten
the engine to match the spec; if not, loosen the spec to match the engine.

**Decision:** if the plugin can **always** send a field (no conditional skip
path, no edge case), the engine **should require** it. Defaults hide drift.

**Rationale:**
- **One truth, no silent fallbacks** — sister principle to CC-9 (single
  canonical path). A field that's "required in spec, defaulted in engine" is
  the same anti-pattern as "canonical in spec, legacy in engine": readers
  see two stories.
- **Loud failure over silent guess** — if `product_url` is missing for any
  reason, a 400 surfaces the underlying problem (e.g., a custom plugin broke
  `get_permalink()`); a silent `product_base_url + sku` fallback hides it
  until customer-facing email rendering goes wrong.
- **Plugin verification is cheap** — `CatalogPayloadBuilder` is auditable in
  seconds (unconditional array-literal block, doc-comment states "REQUIRED
  fields are always present"). The "always sent" claim is mechanically
  verifiable, not a hopeful assumption.

**Concrete application (W2):**
- `product_url`: required + non-empty (mirrors `category_path` strictness)
- `in_stock`: required (always a real boolean from `is_in_stock()`)
- Engine commit `967e142` tightened the schema; spec commit `645c4fa` synced
- Live-validated: missing → 400, empty string → 400 (product_url), both
  present → 200

**When this rule does NOT apply:** if the plugin has a legitimate conditional
skip path (e.g., a field that depends on plugin configuration the user can
disable), keep optional. The rule is "can the plugin always send" not
"should the plugin always send."

---

### F3-18: Per-item `errors[]` batch contract (D6) — decided

**Context:** with W2's all-or-nothing catalog validation, a single invalid
product in a 100-row batch fails the whole batch with 400, and the plugin
marks all 100 rows `mark_failed` — conflating 1 poison row with 99 healthy
ones. When the engine team raised the customers batch-error contract (Q1
before W4), this became a cross-team decision: should batch ingest be
all-or-nothing or per-item partial-success?

**Decision:** **per-item `errors[]` is the canonical batch-ingest contract,
unified across all batch endpoints** (engine-side decision D6). The engine
processes the good records, returns 200 with an `errors[]` array listing the
rejected ones. The plugin's flusher parses `errors[]` and splits the batch:
healthy rows → `mark_sent`, rejected rows → `mark_failed` / `record_attempt`.

**Canonical D6 response shape:**
```json
{
  "ok": true,
  "processed": 28,
  "deduplicated": 1,
  "errors": [
    {"index": 3, "email": "bad-email", "field": "email", "message": "Invalid email"}
  ]
}
```
Invariant: `processed + deduplicated + errors.length == total`. Error object:
`{index, <natural_key>?, field, message}` — `index` is batch position
(maps directly to the flusher's index-aligned `batch_rows[index]`), natural
key (`email`/`sku`/`external_order_id`) included when available, omitted for
browse (no Layer-1 natural key). Same shape on every endpoint, so the flusher
logic is identical regardless of endpoint.

**Rationale:**
- **One mental model, one code path** — a developer learns one error contract,
  not "catalog behaves one way, customers another." The flusher handles the
  same `errors[]` shape for every endpoint. Application of CC-9 (single
  canonical path) to error handling.
- **Partial-success serves transactional endpoints** — customers and orders
  are larger, more variable batches (backfill sends thousands; email data has
  more edge cases than product SKUs). One bad record shouldn't block 99 good
  ones.
- **Catalog all-or-nothing was an artefact, not a requirement** — the engine
  team audited it and confirmed: it came from whole-array `safeParse` + the
  W1 dedup transaction, not an atomicity need. No reason to keep it.

**Plugin-side cost (Code audit):**
- `ApiException`: small (~5-10 lines) — the response body is already
  JSON-decoded in `Client::request_url` and passed to the constructor; it
  just discards everything except `request_id`/`error_code`/`message`.
  Preserving `details`/`errors` is a small getter addition. **This is now a
  3.3 requirement, not a future candidate.**
- Flusher: medium — catch the return value, parse `errors[]`, map
  `index → queue-row`, split `mark_sent` vs `mark_failed`. Favorable fact:
  the flusher already builds `$products` and `$batch_rows` as index-aligned
  parallel arrays, so `errors[].index → batch_rows[index]` is a clean mapping.

**Sequencing (engine-side):**
- **W4 customers** is built to D6 from the start — the first endpoint to
  implement per-item `errors[]`, defining the canonical HTTP shape.
- **W5 orders** built to D6 when it lands.
- **Catalog + browse retrofitted together** (engine work item N-7) from
  all-or-nothing → per-item `errors[]` after W4 — proving the shape on a
  fresh build (customers) before touching the already-synced older endpoints.

**Correction to earlier framing:** browse was mis-categorized as "cleanest /
already per-item" in `docs/audits/MOCK_DIVERGENCE_AUDIT.md`; it is also all-or-nothing and
needs the same retrofit as catalog. The only existing partial-success
reference is the admin CSV path (`commitCatalog` → `import_errors`), not the
HTTP endpoints. (Audit doc to be corrected.)

**Alternatives rejected:**
- **All-or-nothing everywhere** (catalog's W2 model) — simpler engine
  validation, but conflates 1 bad row with N in the audit log, and forces a
  degraded per-row-retry fallback (100x HTTP) on the plugin to isolate the
  culprit. Per-item `errors[]` gives precise isolation in one request.
- **Per-endpoint inconsistency** (catalog all-or-nothing, customers per-item)
  — rejected after the consistency question: if per-item is better, apply it
  everywhere; two contracts means two mental models for no benefit.

---

### F3-19: Customers-end milestone — sub-PR 3.3 complete

**Context:** 3.3 customers ingest completes the second Phase-3 ingest endpoint,
following the F3-16 canonical 6-step pattern (PayloadBuilder → Client →
IngestQueue → Flusher → mock → live-walk). It is the first endpoint built to
the D6 per-item contract (F3-18) from the start.

**Decision:** customers-end is the **canonical D6 reference** for orders (W5)
and the catalog + browse N-7 retrofit. The `errors[].index → batch_rows[index]`
split in CustomerFlusher is the pattern those endpoints copy.

**Live-verified (walk-3.3, 10/10 against the real MiuMjau engine):** connected,
upsert end-to-end, Layer-2 `event_id` dedup (`deduplicated_all` on resend), D6
partial success (`{processed:1, errors:[{index:1, field:email}]}`), the
`processed+deduplicated+errors==total` invariant, batch all-sent, the
`customers` wrapper, and the builder's absent-not-empty omission (no nulls on
the wire). The walk caught a real datetime bug (→ F3-21).

**Consequence:** orders (W5) mechanically follows. Customers ZIP produced. The
chain is live-wired (hooks enqueue, AS schedules the flusher). **ZIP ≠
pilot-go-live** — like catalog-end, it's a proven artefact; the pilot installs
after W5.

**Known follow-ups (plugin-side N-7 + housekeeping):**
- **✅ Catalog-flusher D6 consolidation — RESOLVED in N-7.1 (see F3-23).** The
  catalog IngestFlusher now extends `AbstractD6Flusher`; an engine per-item
  rejection marks that row FAILED, not SENT (silent-loss class closed, lock
  lifted). Proven live (`flusher_d6_split_lock_proof`).
- **EVENT_* constant asymmetry (N-7).** Catalog event constants live on
  CatalogHookHandler, customer/order's on their Flusher. **Intentionally kept**
  after N-7 — the chosen abstract-base design (not a monolithic dispatcher) gives
  each flusher its own constants; the "dispatcher" that would have unified them
  didn't happen (F3-23). Cosmetic; defer or drop.
- **Flaky test.** `admin/src/hooks/useBackfillProgress.test.ts` (fake-timers
  race) flakes ~1 in several full ci:strict runs; passes in isolation. Fix
  with deterministic timer mocking.

---

### F3-20: Customer ingest enqueues every registered user (A-filter)

> **Superseded by CON-246 (2026-10-30):** only a user in the contract §4
> customer scope is sent — the contact-sync audience, or a sale order inside
> the history horizon. Kept below as the record of the earlier rule.

**Context:** which WP users should the customer hooks (`user_register`,
`profile_update`, `woocommerce_created_customer`,
`woocommerce_save_account_details`) enqueue as rec-engine customers?

**Decision:** **A-filter** — every registered user, no role check.

**Rationale:** both existing sync paths are broader than a role filter — the
legacy subscriber-sync keys on the newsletter opt-in, and the new email
HookHandler syncs every registered user — so a `customer`-only filter would be
narrower than both AND would drop custom-role shoppers (VIP, wholesale,
member). Guest buyers (no WP user) are captured by the W5 order path. Admin
"noise" is small and self-resolving (a user with no purchase history gets no
recommendations).

**Alternatives rejected:** B-strict (`customer` role only — misses custom
roles); B-broad (staff-role blacklist — a maintenance burden as new staff
roles appear).

---

### F3-21: Datetime on the wire — `Z` form via a shared IsoDate helper

**Context:** the engine validates every timestamp with a strict Zod
`.datetime()` that **rejects a numeric offset** — `2026-01-15T10:30:00+00:00`
(PHP's `'c'` format) fails as "Invalid datetime"; only the `Z`-suffix form
(`...Z`, contract §base) passes.

**Decision:** one `IsoDate::to_z(int $timestamp)` helper is the single source
for wire datetime formatting; every PayloadBuilder routes its datetime fields
through it.

**Rationale:** F3-1 single-source applied to datetime. Two builders formatted
independently (`first_seen_at`, `on_sale_until`) and both hit the `+00:00`
bug; orders (W5) adds several more datetime fields. One helper means the bug
cannot recur.

**Found via:** the 3.3.4 customers live-walk — the mock didn't validate the
datetime format, so integration was green and only the live engine surfaced it
(LESSONS §2.4, the same shape as the catalog products→items divergence).
`first_seen_at` was an active bug; `on_sale_until` a latent sibling — both
fixed.

### F3-22: Orders-end milestone — sub-PR 3.3 orders complete (W5)

> **Partially superseded:** the on-hold→processing mapping was reversed by
> F3-42 (on-hold is NOT a sale), and the amount serialization (net
> `get_total()` lines, `subtotal/qty` unit_price, ex-tax discounts) was
> superseded by PRO-1241 — all order money fields are GROSS per contract
> v1.4.0 §5. The pattern, batch wrapper, and the rest of the status mapping
> stand.

**Context:** the third ingest domain (orders), built on the F3-16 canonical
6-step pattern and the D6 per-item contract (F3-18), against the W5 orders
contract (batch `{orders:[...]}`, `customer_email` identity, required `status`
enum, `currency` default EUR, per-line `discount_amount`, async attribution).

**Decision:** OrderPayloadBuilder (WC_Order → §5 wire) + Client::ingest_orders
(batch 50, `orders` wrapper) + OrderFlusher (D6) + OrderHookHandler
(`woocommerce_order_status_changed` → enqueue iff the mapped status is non-empty
and actually changed). **WC status → engine enum mapping is Variant 2** (F3-22
status mapping): completed/processing/cancelled/refunded map direct; on-hold →
processing; pending/failed/draft/custom → `''` (skip — not ingested). The
mapping is necessary AND correct: the live engine **rejects a raw WC status**,
confirmed by the orders live-walk (12/12).

**Rationale:** mirror the customers/catalog ends so the shared queue + flusher
abstractions hold across all three domains. Status mapping centralizes the
WC↔engine enum translation in one public `map_status()` (reused by the flusher's
`row_to_object` skip-decision and the hook handler's change-gate).

**Alternatives:** Variant 1 (pass WC status raw, let the engine map) — rejected,
the engine's enum is strict and rejects unmapped values. Variant 3 (ingest every
status incl. pending/failed) — rejected, those are not meaningful orders for
recommendations.

**Relationships:** F3-16 (pattern), F3-18 (D6), F3-21 (IsoDate ordered_at),
F3-19 (guest-customer concern, RESOLVED by W5 engine auto-create). No format
surprises on the live-walk — the Z-form datetime + status mapping both validated
live on the first call.

### F3-23: Plugin-side N-7 — `AbstractD6Flusher` consolidation + W2 wrapper drift

**Context:** after three ingest domains each grew a near-identical D6 flusher
(batch flush, `errors[].index → batch_rows[index]` split, invariant check, AS
job). Catalog's flusher was still **all-or-nothing** — on a 200+errors[] it would
mark a per-item-rejected product SENT (silent loss). That was a **hard lock
condition** before pilot catalog go-live (STATUS.md).

**Decision (architecture):** extract a shared **abstract base**
`AbstractD6Flusher` holding the D6 flush skeleton; each domain subclass provides
`event_types()`, `batch_size()`, `endpoint_label()`, `send()`, `row_to_object()`
and keeps its **own** AS hook / group / recurring tick. Catalog's IngestFlusher
moved onto the base (all-or-nothing → D6), closing the lock. Proven against the
real engine by the catalog live-walk `flusher_d6_split_lock_proof` (a no-SKU
product comes back as a D6 per-item error → marked FAILED; the valid one SENT).

**Rationale:** one copy of the D6 logic (less drift surface, CC-9 single-source),
while preserving per-domain scheduling independence — the queue is event_type
scoped so each flusher drains only its own rows.

**Alternatives:** (a) three independent D6 copies — rejected, triplicated the
silent-loss-risk logic. (b) one **monolithic dispatcher-flusher** draining all
event types — rejected, it couples the domains' scheduling/back-off and loses the
event_type isolation. (i-b abstract base) was chosen over both (confirmed with
the human before coding). NOTE: this means the EVENT_* constant asymmetry
(catalog on its HookHandler, customer/order on their Flusher) is **intentionally
kept**, not unified — the "dispatcher" premise that would have unified it didn't
happen (STATUS deferred items).

**The W2 wrapper drift (caught here):** the N-7.1 catalog live-walk — the first
catalog live-request since W2 — `400`d on `products: Required`. The catalog wire
wrapper had flip-flopped: doc said `products`; 3.2.4 live probe found the engine
then wanted `items` (we switched); **W2 (engine `b5b1295`) renamed it back to
`products`** (clean break). The W2 sync updated the doc **but not the code**
(`Client::ingest_catalog` kept sending `items`), and the mock — still on `items`
— hid it for five syncs. Fixed in Client + mock + ClientTest. A full
drift-audit across all eight syncs confirmed the **wrapper was the only
plugin-breaking drift**: customers/orders were live-walked right after their
syncs (so verified), browse/identity/GDPR are not shipped (stub/PATH-consts, no
drift surface), and removed fields (discount_price, smaily_contact_id, consent)
are not sent. New lesson class: **a sync updates the doc, not the code** (LESSONS
§2.7; CLAUDE.md CC-8 note).

**Relationships:** F3-18 (D6 contract), F3-16/F3-19/F3-22 (the three domains
consolidated), CC-9 (single-source), LESSONS §2.4 + §2.7 (mock-vs-live, sync-vs-code).

### F3-24: Browse-beacon architecture (3.4) — server proxy, no queue, always-register + handler-404

**Context:** browse events are client-originated, anonymous, high-volume
storefront telemetry — a different shape from the server-originated ingest
domains (catalog/customers/orders). The contract mandates a server proxy: "the
API key must never appear in client-side code — a plugin-side server proxy is
required for browse events" (§ auth).

**Decisions:**

1. **Server proxy, mandated.** The browser POSTs same-origin to
   `POST /wp-json/smaily-connect/v1/beacon`; `BeaconEndpoint` decrypts the
   tenant api_key server-side and forwards to `/api/v1/ingest/browse`. Direct
   browser→engine is ruled out (api_key leak).

2. **No IngestQueue/Flusher — best-effort telemetry.** Browse does NOT use the
   F3-16 PayloadBuilder→Queue→Flusher pattern. The client buffers in-memory
   (30s window) and the proxy forwards synchronously (the Client's layered
   retry covers transient blips). A lost batch is acceptable; durable delivery
   (AS-backed queue + retry) is over-design for telemetry — unlike an order,
   which is a durable state-change. Deliberate F3-16 deviation.

3. **Abuse model is part of 3.4.0**, not deferred. The `/beacon` route is
   public (anonymous visitors) AND spends the tenant's api_key + engine quota,
   so an unprotected proxy is a real attack surface (spam → polluted engine
   data + cost on the tenant's account). Three layers: a hard gate (404 before
   any work when disabled), per-IP + per-session rate limits (REMOTE_ADDR only
   — XFF is spoofable; the session counter complements IP behind NAT), and
   server-side validation (event_type allowlist, event_id required,
   ≤100 cap, §6 field-whitelist). First violation → whole-batch 400 (our own
   client never emits an invalid event, so a violation is tampering — this is
   the abuse-filter stance, distinct from the engine's lenient per-item D6).

4. **`/beacon` is registered UNCONDITIONALLY; the handler hard-404s when
   disabled** (NOT conditional registration). Rationale: proving "route absent
   when disabled" needs a fresh `WP_REST_Server`, and re-firing `rest_api_init`
   mid-suite to rebuild it **segfaults wp-env** (bisected: BrowseProxyTest +
   RestRouteRegistrationTest together → exit 255 with no PHPUnit summary; each
   alone is green). Conditional registration would therefore be untestable
   (segfault) or need an isolated bare-server route-table check of low value —
   because the **security posture is identical**: a disabled `/beacon` runs one
   `is_enabled()` check then returns 404, doing zero work (no api_key, no engine
   call, no transient). To a client it is indistinguishable from an absent
   route. The only difference is the namespace index lists `/beacon` — a trivial
   info-disclosure (the route name alone, behaving as 404, is not exploitable).
   This is the standard WP-REST pattern (register unconditionally, gate in the
   handler). `/beacon` is therefore in `EndpointRegistry::expected_routes()`.

**Alternatives rejected:** conditional registration (§ point 4 — untestable +
no security gain); a durable browse queue (§ point 2 — over-design); direct
browser→engine (§ point 1 — api_key leak).

**Relationships:** F3-11 (proxy-ping, the api_key-server-side precedent),
F3-16 (the ingest pattern this deviates from), F3-18 (D6, which the engine's
browse response also follows), LESSONS §2.7 (the EventType 8→9 drift caught in
the 3.4.0 context audit).

### F3-25: Rec-engine backfill (3.5) — one ingest path, two triggers; enqueue + inline-flush

**Context:** the live hooks ingest only CHANGED records. A pilot needs the
EXISTING catalog/customers/orders backfilled into the engine once at setup —
traversing thousands of records. The engine has no backfill endpoint or
pagination (Appendix A): backfill uses the SAME ingest endpoints in batches;
cursor traversal is the plugin's job.

**Decisions:**

1. **One ingest path, two triggers.** Backfill does NOT get a parallel ingest
   path — it enqueues into the SAME `IngestQueue` and drains through the SAME
   `AbstractD6Flusher` (per domain) the live hooks use. So D6 error-split, retry
   backoff, and engine `event_id` dedup are reused, not reimplemented. A live
   hook enqueues one changed record; a backfill enqueues every record. Each
   domain's backfill `enqueue_record()` mirrors its HookHandler (catalog fans a
   variable product out to variation units, etc.).

2. **`AbstractBackfillJob` + per-domain subclass** (consistent with the N-7
   `AbstractD6Flusher` shape). The base owns the cursor/state/AS-tick/progress;
   the subclass owns `count_total()`, `fetch_ids_after()`, `enqueue_record()`.
   The legacy contacts `BackfillJob` is NOT refactored into it (it's
   users→Smaily-specific); both implement a shared `BackfillJobInterface` so the
   REST endpoint + AS tick drive them through one path. The
   `smly_plus_backfill_job` table's `(job_type, target)` UNIQUE key lets the
   rec-engine rows (`target = rec_engine`) coexist with the legacy
   `(contacts, smaily)` row — no schema change.

3. **Enqueue + inline-flush per batch** (decision (b), not enqueue-only).
   `process_batch()` enqueues a batch then flushes it inline before advancing
   the cursor. Two reasons: progress reflects records actually SENT (not just
   queued — enqueue-only would show 100% while the recurring flusher still has
   ~100 min of work), and the queue stays BOUNDED (each batch drained before the
   next is enqueued) instead of ballooning to thousands of pending rows. The
   tradeoff — backfill is batch-synchronous, slower than async enqueue-only — is
   fine for a one-time mass setup (true progress > speed). Rejected: (a)
   enqueue-only (misleading progress, unbounded queue); (c) direct Client calls
   (would duplicate the D6/retry logic).

4. **Resumable cursor, no freshness marker.** The cursor (last-seen id) is a
   real `WHERE id > cursor ORDER BY id LIMIT batch` (not offset, which shifts
   under inserts/deletes) saved in the row, so a timed-out/crashed tick resumes
   from the cursor — never restarts (proven:
   RecEngineCatalogBackfillTest::test_resumes_from_cursor_and_does_not_restart).
   No `_smaily_rec_synced_at` freshness skip (decision (i)) — engine ingest is
   an idempotent UPSERT, so re-sending is harmless; a skip-unchanged marker is a
   future re-run optimisation, not correctness (YAGNI).

**Relationships:** F3-16 (the ingest pattern reused), N-7 / `AbstractD6Flusher`
(the abstract-base shape mirrored + the flusher reused), F3-20 (the A-filter the
customers backfill will enumerate by). 3.5.0 ships the base + infra + catalog;
.1 customers, .2 orders, .3 admin UI + live-walk.

### F3-27: Identity merge (3.7) — anon→known on login, server-side, complementary to retroactive binding

**Scope correction (sourced, not assumed).** The roadmap one-liner read "same
person, two emails → two customer records until merge", implying a
customer↔customer merge. Contract §7 + the README say otherwise: identity/merge
is **anonymous-session → known-customer** binding. v1 has NO customer↔customer
merge (email is the natural key — two emails are two customers, full stop). So
3.7 binds an anon session's browse history to a known customer; it does NOT
reconcile two known emails. (F3-14 discipline against a wrong assumption — this
time the plan's, caught by checking the contract before building.)

**Decisions:**

1. **Complementary to retroactive binding, not a duplicate.** The engine binds
   an anon session's earlier browse_events to a customer AUTOMATICALLY when a
   browse event carries the email/visitor-token (§6 retroactive binding). That
   covers "browses after being identified". identity/merge (§7) is the EXPLICIT
   path for "logs in but generates no email-carrying browse event after" — the
   gap retroactive binding leaves.

2. **Server-side `wp_login`, not the client-side JS mergeIdentity.** Login is a
   reliable server signal (vs a JS flag), the api_key stays server-side (no new
   public proxy route — `Client::merge_identity` posts directly), and the
   anon-session / visitor-token cookies are client-set but NOT HttpOnly, so
   $_COOKIE has them on the login request. The JS `mergeIdentity` stub is KEPT
   (still throws) and reserved for the Milestone-2 platform-agnostic client
   (Shopify) — YAGNI on the M2 path in v1.

3. **Checkout (`email_provided_at_checkout`) is NOT a trigger — timing, not
   redundancy.** Checked: order ingest does NOT bind the session's browse
   history — §5 uses `session_id` for attribution matching only ("stores the
   signals; a cron computes rec_attribution"), and the §6 retroactive binding is
   browse-endpoint-only. So a checkout merge would NOT be redundant. BUT a
   guest's customer is auto-created by the ASYNC order ingest, so it isn't in
   the engine yet at checkout — a synchronous merge then 404s. A registered user
   logging in already exists (A-filter ingested them at registration/backfill),
   so login timing is sound. Checkout merge is therefore deferred (the guest's
   history binds via the next email-carrying browse event anyway).

4. **404 customer_not_found → log + skip** (not ingest-then-retry). Rare (the
   A-filter ingests every registered user, so by login the customer exists), and
   retroactive binding is the safety net. Plugin-side **dedup** via user meta
   (`_smaily_rec_merged_anon_sid` = the last anon session merged for a user):
   repeat logins on the same session don't re-hit the engine (the merge is
   idempotent there anyway); a NEW anon session re-merges.

**Relationships:** §6/§7 (retroactive vs explicit binding), F3-20 (the A-filter
that guarantees the customer exists by login), F3-21 (IsoDate for merge_ts),
F3-14 (contract-vs-assumption check). 3.7.0 ships the handler; 3.7.1 the
live-walk + ZIP.

### F3-28: GDPR (3.8) — WP Privacy API, conservative export / complete erase, decision-logic strip

**Scope authority is `docs/DATA_MODEL_GDPR.md`** (a standalone doc) — the code
references it and does NOT re-derive the boundary. Summary of the decisions it
fixes, as applied in 3.8:

1. **Native WP Privacy API integration.** Register a
   `wp_privacy_personal_data_exporters` exporter (Art 15) + a
   `wp_privacy_personal_data_erasers` eraser (Art 17), so the rec data shows up
   in WordPress's own Tools → Export / Erase Personal Data — no bespoke UI.

2. **Export is conservative; erase is complete (asymmetric).** EXPORT surfaces
   only rec-specific PERSONAL data: engine browse_events / visitor_tokens /
   recommendations / email_events, the engine customer record MINUS its
   decision-logic fields (segment / RFM / engagement / inferred_* — the engine's
   classification, a trade secret, like Google/Meta withhold), and the plugin's
   own `_smaily_*` rec-meta. It does NOT re-export WooCommerce order/purchase
   data (Woo's own exporter owns that — the plugin reads rec-meta OFF an order,
   never the order), and NOT `rec_attribution` (the engine omits it from §8 —
   silently, NOT "request separately", because it's decision logic, not a
   subject-access right). ERASE is the opposite — engine §9 deletes everything
   (CASCADE incl. rec_attribution + visitor_tokens) and the plugin removes its
   `_smaily_*` markers.

3. **The WC boundary is the headline guarantee.** The exporter pulls rec-meta
   off an order (`$order->get_meta('_smaily_rec_id')`) but never the order's
   totals / line items. A test proves it: a customer with an order → the export
   contains `_smaily_rec_id` but NOT `total_amount` / `line_total`.

4. **HPOS-safe meta.** The order rec-meta MUST be read/written via the WC_Order
   object (`$order->get_meta` / `delete_meta_data` / `save`), NOT
   `get_post_meta` / `delete_post_meta` — under HPOS (the wp-env + WC-10.7 mode)
   order meta lives in `wc_orders_meta`, so the post-meta calls would silently
   read/erase nothing. (Caught by PHPStan flagging the `wc_get_orders('ids')`
   cast — a real HPOS bug, not just a type nit.)

5. **Opt-out (Art 21) is engine-API only in 3.8.** `Client::customer_opt_out`
   (§10) ships now; the trigger — Smaily profiling-consent withdrawal + the
   beacon's two-gate stop (browser-cookie consent AND Smaily profiling consent)
   — is a SEPARATE later piece, because it depends on the Smaily profiling-consent
   parameter API. 3.8 ships the mechanism the consent wiring will call.

6. **GDPR endpoint URLs use a `{email}` path placeholder — substitute with
   `str_replace`, never `sprintf`** (3.8.1, caught by the live-walk). The engine's
   endpoints-map advertises §8/§9/§10 as `…/customer/{email}/export` etc. The
   email goes in the URL *path* (rawurlencoded), and the substitution token is
   `{email}`, NOT `%s`. 3.8.0 shipped `sprintf(resolve_url(…), rawurlencode($email))`,
   which is a no-op on a `{email}` URL → the literal `{email}` reached the engine
   (404 `No customer with email '{email}'`). The unit + mock endpoints maps had
   used `%s`, mirroring the bug, so every gate was green; only the live engine
   used `{email}`. Fix: `Client::customer_url()` does `str_replace('{email}', …)`
   (fallback `PATH_CUSTOMER_*_TMPL` constants carry `{email}` too); the mock + unit
   maps now use `{email}` and the mock customer routes 422 on a literal-placeholder
   email so a regression fails integration. This is the placeholder-syntax-as-wire-
   shape lesson (LESSONS §2.9), a sibling of the `items`/`products` wrapper drift.

**Relationships:** DATA_MODEL_GDPR.md (the scope authority), F3-20 (the A-filter
customer the export/erase keys on by email), F3-27 (the merge-marker user-meta
the eraser also clears), §8/§9/§10 contract, LESSONS §2.9 (placeholder drift).
3.8.0 ships the handler; 3.8.1 the live-walk (10/10) that caught the placeholder
bug, + ZIP. Smaily profiling-consent wiring + beacon-stop follow separately.

### F3-29: Step 4 activation (3.9) — connect ⇒ sync all (system-decides); per-domain sync toggles removed

**Context:** Step-4 4a (the connected state) shipped five `recEngineFeatures`
checkboxes built faithfully to PLUGIN.md §Step-4-4a (sync orders/customers/products
+ track cart events, default-on; track browsing, default-off). But the backend
**never enforced** four of them — the Catalog/Customer/Order HookHandlers gate on
`is_connected()` alone, and the four option keys (`smly_plus_rec_sync_*`,
`…_track_cart_events`) were write-only with no consumer. Only `track_browsing` was
read (by the beacon). So the toggles were cosmetic, and `hydrate.ts` even hardcoded
them rather than reading the saved values. A spec/vision audit (the research that
preceded 3.9) surfaced the contradiction: PLUGIN.md specced toggles, but Erkki's
product vision had evolved to "activating the engine syncs everything — the system
decides; partial sync just makes a worse engine."

**Decision:** Adopt the vision. Connecting the rec-engine **syncs all domains
unconditionally** (the existing `is_connected()` gate IS the model). Remove the four
sync toggles from the UI + types/reducers/hydrate, stop persisting their options,
and clean up the dead keys (`Activation::cleanup_removed_rec_feature_options()`,
idempotent `delete_option`×4 on upgrade-detect). The **browse-tracking toggle stays**
— it's a legitimate **legal-consent gate** (opt-in, default-off), not a sync
preference, and is layered on top of end-user consent (WP Consent API / CookieYes,
the two-gate model of 3.4.2). Cart events ride the browse beacon (gated by
`track_browsing`), so there is no separate cart toggle. PLUGIN.md §Step-4-4a + §6
revised to follow the vision (the authoritative spec now matches).

**Disconnect / re-connect (Erkki-locked):** `disconnect()` clears only the
connection options (`smly_rec_*`: api_key, base_url, tenant, endpoints, config,
connected) — it does **NOT** delete `smly_plus_rec_track_browsing`. The ConnectedView
(and with it the browse toggle) hides because `is_connected()` is false; on
re-connect the saved browse preference is restored. This **required a hydration
fix** (no longer optional): `EnvDetector::rec_engine_snapshot()` now emits the saved
`track_browsing` (read independent of connection state), and `hydrate.ts` reads it
instead of hardcoding `false`. Without it, re-connect would forget the preference
(and a plain reload blanked a saved-on toggle) — so the hydration fix is the
*precondition* for the disconnect/re-connect decision, not a side cleanup.

**Alternatives rejected:** (a) wire the four toggles to actually gate ingest
(per-domain control) — rejected: contradicts the system-decides vision, and partial
sync degrades the engine; (b) leave the toggles as cosmetic UI — rejected: a UI that
promises a gate it doesn't have is a lie. The placeholder "mode-A → mode-B" label in
the old roadmap stub was never defined in any spec; it is NOT the multilingual
Mode A/B/C (F2-6, a separate email-account axis) nor "Route A" (the engine-convergence
plan) — the audit established this from sources.

**Relationships:** F2-6 (multilingual Mode A/B/C — the unrelated same-named axis),
3.4.2 two-gate consent (browser-cookie consent AND merchant preference), PLUGIN.md
§Step-4-4a + §6 (revised to match), the `is_connected()` ingest gate the
HookHandlers already use. Browse end-user consent (CookieYes / WP Consent API) is
unchanged — remembering the merchant preference does not bypass it.

### F3-30: Pilot-hardening — diagnostics + recovery system (3.10, implements §13/§13a)

**Context:** the production-readiness audit (after Phase-3 feature work) found two
operational pilot-blockers that aren't feature gaps: **P1** — a terminal `failed`
queue row is invisible and never re-driven (the rec queue, unlike the legacy
Smaily queue, has no retry-failed mechanism, and even that only re-drives
`pending`, not terminal `failed`); **P2** — no surfaced diagnostic trail
(`error_log`-only; `last_error` written but never read back; the backfill panel
reports records *walked*, so it read "1400/1400" while rows silently failed). These
are "how do you operate it in a pilot" gaps, more impactful than the (low-risk,
now-closed) legacy-backfill path.

**Decision:** build the spec's already-designed §13 (Event Log) + §13a
(NotificationManager) for the rec queue, **layered** across three audiences
(merchant "is it syncing?", developer "why not?", proactive "something broke"), as
ordered sub-PRs — visibility is the foundation (you can't recover what you can't
see; the "Retry now" button lives inside the Event Log):
1. **3.10.0 — visibility (P2):** read-only `/events` UNION read-model over both
   queues + Event-Log Settings tab + sticky failed-24h banner + backfill progress
   fixed to engine-confirmed sent/failed. No schema change (the columns exist;
   sent/failed counted at read-time from the queue since the run's `started_at`).
2. **3.10.1 — recovery (P1):** `IngestQueue::reset_failed()` (FAILED→PENDING) +
   `/events/retry` + a manual "Retry now / Retry all failed" button. **Manual-only
   base** — auto-retry is deferred because auto-retrying a deterministic 4xx loops
   forever; it needs failure-kind classification, which 3.10.0 already enables
   (`last_error` carries `http_4xx`/`http_5xx`/`d6_item_error`).
3. **3.10.2 — proactive admin-notice (Layer 3 base):** `NotificationManager` notice
   level on health signals (failed-count > N in 24h, engine-down > 1h). No infra.
4. **3.10.3 — email (post-pilot):** §13a email level via **`wp_mail`**, NOT Smaily.

**Email-channel decision (wp_mail over Smaily):** routing the alert through Smaily
couples it to a system that may itself be down — a "Smaily connection failed" alert
can't send via Smaily. `wp_mail` is independent (and is what §13a specs). The
trade-off is server-SMTP reliability, mitigated by the admin-notice base (immune to
mail failure, always visible in wp-admin) + documenting an SMTP-plugin recommendation.

**Relationships:** PLUGIN.md §13 (Event Log) + §13a (NotificationManager) — the
spec authority; F3-18 (the D6 queue's status/attempts/last_error the Event Log
reads); the legacy `smly_plus_retry_failed_events` job (the pattern 3.10.1 fixes —
it re-drives pending, not terminal failed). Pilot-hardening order: P5 → 3.10.0 →
3.10.1 → 3.10.2 → P4 (onboarding doc); 3.10.3 + queue-janitor + GCM are post-pilot.

### F3-31: Profiling consent — opt-out model (default-on), bidirectional Smaily sync

**Context:** the rec-engine profiles Smaily contacts; GDPR requires a consent basis
for profiling. Authority is Smaily (RECENGINE_API_CONTRACT line 722 — consent is NOT
in the rec-engine contract); the plugin writes the consent to a Smaily contact and
reads it back. Spec: `docs/SMAILY_PROFILING_CONSENT_SPEC.md` (the scope authority).

**Decision (Erkki, 2026-06): OPT-OUT model, default-on.** Profile a contact UNLESS
they've explicitly opted out. Enforcement (the inverse of the original opt-in draft):
`profile IF is_unsubscribed != "1" AND smaily_rec_profiling != "0"` — don't-profile
only on the general unsubscribe (stronger) OR an explicit profiling opt-out; a
missing field / contact-not-in-Smaily (206) → profile. Read-back values are Smaily
**strings** ("0"/"1") → string comparison. A read-back error **fails open** (profiles).

**Rationale:** Estonian AKI does not currently require a separate explicit profiling
**opt-in** — it requires a *transparent action* + a *working opt-out*. So default-on
+ a real opt-out path is lawful today. This is a **conscious decision carrying a
small GDPR risk** that Erkki is investigating separately before any opt-in TODO;
mitigated by transparency (privacy policy mentions profiling) + the working opt-out.

**Two consequences:**
- The **WP opt-out UX ((a).2) becomes a GDPR requirement, not a refinement** — the
  opt-out model is only lawful if the shopper can actually opt out.
- **TODO — explicit opt-in if AKI tightens.** `ProfilingConsent::is_allowed()` is
  built pure + invertible: flip to `profile IFF smaily_rec_profiling == "1"`.

**Probe-confirmed mechanism ((a).0):** write via the existing `upsert_subscribers`
(form-encoded, custom fields auto-create) → `{code:101}`; read-back via
`GET /api/contact.php?email=` returns `is_unsubscribed` + `smaily_rec_profiling`
(206 on miss). Smaily rejects `.test` email domains on write — a live-test gotcha,
not a code issue (no latent bug in the contact sync). The probe applied the project
scar "don't assume a wire shape — live-probe it" and caught that my own spec had
*assumed* read-back without verifying — the read-back endpoint was the one real risk.

**Fail-open risk (part of Erkki's separate GDPR review):** a read-back error returns
*profile* (fail-open), consistent with the opt-out/default-on model. The narrow
consent-risk window is: cache-miss **AND** read-error **AND** the contact had
actually opted out — only then is someone profiled briefly without consent. Bounded
by the cache (a WP-side opt-out sets cache `'0'` immediately; a known opt-out stays
cached for the TTL, so the window needs a *cache-expired* opt-out + a *concurrent*
read failure). Narrow + transient, but real — folded into Erkki's separate GDPR
investigation alongside the opt-out-model risk.

**Fail-open window hardened (PRO-1194, 2026-07-13).** The investigation
(`docs/DATA_MODEL_GDPR.md` "Fail-open GDPR window") concluded: keep the
fail-open default, but harden it with serve-stale-on-error + a durable
opt-out registry so a read error can never re-allow a contact whose opt-out
the plugin has already seen. Implemented as-designed; the residual fail-open
now covers only a genuinely never-seen contact whose first-ever read errors.
See that doc's "Implemented behavior" table for the final four-layer shape.

**Enforcement runtime (3.10.x-style):** cached read-back (`smly_profiling_*`
transient, **daily TTL** — a Smaily-side opt-out propagates within a day; profiling
isn't real-time-critical, but a week would be a GDPR problem). WP-side opt-out writes
update the cache immediately. OFF → engine §10 `customer_opt_out` (3.8) + beacon-stop
((a).1). Cookie two-gate: the beacon sends IFF browser-cookie-consent (CookieYes,
ePrivacy) AND `smaily_rec_profiling != "0"` (this gate) — profiling default-on means
the beacon depends mostly on the cookie gate, plus the opt-out check.

**(a).1 — beacon gate placement + two design calls:**
- **Gate placement:** the profiling gate is at the **`BeaconEndpoint` proxy**
  (server-side), filtering events whose `customer_email` resolves to opted-out
  before the forward. Anon events (no email) have no contact to check → only the
  cookie gate applies (until identified). may_profile() reads the cache (one check
  per batch — a batch is one visitor), so a read-back is at most once per
  contact-per-TTL in the proxy path.
- **Drop semantics (Erkki):** a profiling-opt-out drop is a **conscious drop, not
  an error** — aggregated into a 24h counter (`smly_profiling_dropped_24h`, for a
  future surface) and logged **once per batch** (never per event, so a heavy
  opted-out browser can't flood the log). Beacon events aren't durable-queue rows,
  so they don't appear in the Event Log — surfacing the drop count is a possible
  refinement, not built.
- **Anon→known retroactive (Erkki):** when an opted-out shopper logs in,
  `IdentityHookHandler` **skips `identity.merge`** — so the engine never
  retroactively binds their prior anon browse to their identity. The opt-out is
  respected **backwards**; the anon events stay unattributed (not deleted — the
  spec's "do not profile" = engine §10 opt-out + don't-bind, not erase).

**Relationships:** SMAILY_PROFILING_CONSENT_SPEC.md (authority), F3-28.5 (the
deferred piece this is), §10 `customer_opt_out` (3.8, the engine-side enforcement),
3.4.2 two-gate consent (the cookie gate this layers onto). Sub-PRs: (a).0 Client
read/write + `ProfilingConsent` enforcement (this); (a).1 beacon two-gate; (a).2
live-walk + WP opt-out UX.

### F3-32 — Cypher v2: AES-256-GCM, versioned blob, upgrade re-encryption (audit fix)

**Context:** FABLE_AUDIT §4#2 — the legacy AES-256-CBC blob used a STATIC IV
(= a prefix of `AUTH_KEY`) for every encryption and persisted that IV inside the
stored value: every DB dump leaked an AUTH_KEY prefix, and equal plaintexts
produced equal ciphertexts. A CBC→GCM upgrade was already in BACKLOG (post-pilot).

**Decision:** `Cypher::encrypt()` now writes ONLY the v2 format — `smy2:` +
base64(nonce(12) ‖ tag(16) ‖ ct), AES-256-GCM, random per-message nonce, key =
raw-binary sha256(SECURE_AUTH_KEY). `decrypt()` dispatches on the prefix and
keeps a behaviour-identical legacy CBC+HMAC read path (decrypt-only, never
written). `Activation::reencrypt_legacy_secrets()` (runs inside `run()`, so on
activation AND upgrade-detect, idempotent via the prefix check) migrates all
three storage locations: the legacy default credentials array, every
`smly_plus_credentials_*` account, and `smly_rec_api_key` (autoload=false
preserved). An undecryptable blob (rotated salts) is left byte-identical —
overwriting would destroy the "re-enter your credential" evidence.

**Rationale:** any IV fix forces a stored-format migration; going straight to
GCM costs ONE migration instead of two and closes the BACKLOG item. AEAD also
retires the hand-rolled encrypt-then-MAC.

**Alternatives:** random-IV CBC (same migration cost, keeps the hand-rolled
HMAC); lazy re-encrypt-on-save only (leaves leaking blobs in the DB
indefinitely on installs that never re-save).

**Relationships:** FABLE_AUDIT §4#2 + remediation log; BACKLOG GCM item
(closed); `CypherGcmTest` (integration — the REAL class; the unit suite runs a
spy shim, see tests/bootstrap.php).

### F3-33 — Queue janitor: terminal-row retention prune + created_at index (audit fix)

**Context:** both durable queues grew without bound (sent/failed rows never
pruned), and the rec-queue had no index a `created_at` range scan could use —
FABLE_AUDIT §5 watch-item; the BACKLOG "Queue janitor" item was pulled forward
pre-pilot (Erkki: months of pilot rows would make this expensive later).

**Decision:** `DB\QueueJanitor` — a daily Action Scheduler tick
(`smly_plus_queue_janitor`) deletes terminal rows past retention from BOTH
queues: `sent` after 30 days, `failed` after 90 days (both filterable:
`smaily_connect_janitor_{sent,failed}_retention_days`). **`pending` rows are
NEVER pruned regardless of age** — they are work, not history; an old parked
retry must survive until it terminally resolves. DELETEs run in LIMIT-1000
batches, max 20 per status per run (a neglected table drains over consecutive
daily ticks instead of one table-locking statement). Migration 006 restates
both CREATE TABLEs with `KEY idx_created_at` (the dbDelta-supported way to add
an index).

**Rationale:** failed rows keep a long window because they are the Event Log's
diagnostic evidence and stay retryable until pruned; sent rows are
engine-confirmed and only useful as a short audit trail.

**Alternatives:** prune on flush (couples housekeeping to the hot path);
TTL-partitioned tables (overkill at this scale); pruning failed fast (destroys
the recovery story 3.10.1 just built).

**Relationships:** FABLE_AUDIT §5/§7#9 + remediation F6; 3.10.0 Event Log
(failed-in-24h count also benefits from the index); `QueueJanitorTest`
(3 integration tests: retention matrix incl. pending-never, filterability,
index presence).

### F3-34 — RSS feed URL builder relocated to Integrations (client-side, stateless)

**Context:** the pilot's old plugin (1.6) had an RSS settings tab; the new UI
seemed to have dropped the feature. Investigation (2026-06-12): the feed itself
never stopped working — the legacy `Rss` class registers its rewrite + template
whenever WC is active, all parameters travel in the feed URL's query string.
Only the settings UI vanished, as a **side-effect** of the 2.H.3 legacy-menu
hide (the RSS tab lived in the hidden menu); the React UI never got a panel.
Existing template URLs at the pilot keep working unchanged.

**Decision:** rebuild the URL builder as `RssFeedSection` under the
**Integrations** step/tab (Erkki's placement call — not data-sync, not
automations; both wizard Step 5 and Settings, same component). **Purely
client-side and stateless**: the old tab's options were only ever prefill for
a URL generator, so the new section saves nothing — no save-footer, no
dirty-tracking, no REST changes; Integrations stays info-only. Server side,
`EnvDetector::rss_snapshot()` emits a `rss` boot-payload block (permalink-aware
base URL via legacy `Rss::make_rss_feed_url()`, `product_cat` terms, legacy
option values as prefill — a migrated store sees its old configuration); null
when WC is inactive, which hides the section. `buildRssFeedUrl()` mirrors the
legacy admin.js param contract byte-for-byte (incl. the `order_by=none` omits
`order_by`+`order` quirk).

**Rationale:** the URL is the artifact the merchant copies into a Smaily
template; persisting builder inputs adds a save path for zero behavioural
gain. Prefill-from-legacy covers migration continuity.

**Alternatives:** RSS panel with a real save path (rejected — would force
dirty-tracking onto the info-only tab for no benefit); un-hiding the legacy
tab (rejected — reverses 2.H.3); leaving it URL-only/undocumented (rejected —
the pilot merchant can't discover the feature).

**Relationships:** 2.H.3 (legacy-menu hide — the cause); `EnvDetectorTest`
(unit: null-gate + WC-active subclass path), `RssBootSnapshotTest`
(integration: pins that the legacy classes are actually loaded in a real env —
the seam the unit suite must fake), `rss-feed-url.test.ts` +
`RssFeedSection.test.tsx` (vitest).

### F3-35 — Version renumbered 2.0.0-beta.1 → 2.1.0-beta.1 + `Update URI` header (upstream-collision guard)

> **⚠️ `Update URI` header REMOVED 2026-07-23 (Erkki's direction, ships in
> v3.9.0), ahead of the sendsmaily upstream merge.** The renumbering half of
> this decision (2.1.0-beta.1, and the general discipline of staying
> monotonically above upstream's released version) stands unchanged. Only
> the header guard is retired. **Rationale:** WP core never offers a LOWER
> version than what's installed — the wordpress.org listing was frozen at
> 2.0.0 while this fork is 3.8.1+, so the clobber vector the header guarded
> against (§ below) cannot fire regardless of the header's presence; the
> header's only remaining effect was to also block the fork from EVER
> picking up a legitimate wordpress.org update once sendsmaily publishes a
> version ≥ the installed one. Removing it now is the intended migration
> mechanic for the upstream merge: stores transition automatically to the
> wordpress.org update channel the moment sendsmaily publishes a release at
> or above the fork's version, with no separate cutover step needed later.
> See `docs/UPSTREAM_MERGE_PROPOSAL.md` checklist item 2 (now done) and
> STATUS.md for the release this rides in.

**Context:** preparing the first GitHub release surfaced that upstream
(sendsmaily) shipped its own **2.0.0** to wordpress.org on 2026-06-03 (#128 —
a 1.x-line WP-7.0 compatibility bump, ~2000+ active installs; verified live on
w.org). Our fork installs into the same `smaily-connect/` folder, so WP's
update check matches the w.org slug and compares versions:
`2.0.0-beta.1 < 2.0.0` → the pilot site would be OFFERED upstream's package —
or, with per-plugin auto-updates on (likely carried over from the 1.6
install), silently REPLACED by it mid-pilot, deleting the entire rec-engine
codebase from disk. UPSTREAM_AUDIT had tracked #128 only as a min-versions
conflict; the auto-update clobber vector was a new find.

**Decision:** two independent guards, both in the same commit. (1)
**`Update URI: https://github.com/erkkimarkus/smaily-wordpress-plugin`** in
the plugin header — WP 5.8+ core skips wordpress.org updates entirely for a
plugin whose Update URI is non-w.org; this is the primary, version-arithmetic-
independent protection and must stay until the upstream merge. (2)
**Renumber to 2.1.0-beta.1** (Erkki's call) — clears upstream's 2.0.0 for
humans and for any pre-5.8-semantics tooling, makes "which code runs here"
visible at a glance, and the eventual merge-back lands monotonically
(upstream 2.0.0 → rewrite 2.1.0). All version literals moved in one pass
(plugin header, both PHP constants, Stable tag, package.json+lock, test
bootstraps, ConstantsTest, CHANGELOG/README/MIGRATION); CHANGELOG carries a
version-note explaining the renumber.

**Rationale:** the number bump alone is fragile (upstream's next release
re-collides); the header alone leaves the confusing "2.0.0-beta.1 vs
upstream 2.0.0" support story. Together they cover both the machine and the
human failure modes.

**Alternatives:** slug/folder rename (rejected — breaks the 1.x→2.x in-place
upgrade path and all of MIGRATION.md); `site_transient_update_plugins` filter
(rejected — code where a header suffices); leaving 2.0.0-beta.1 + header only
(rejected — support ambiguity, and beta.1 < 2.0.0 reads as "outdated" in
every plugin list).

**Relationships:** UPSTREAM_AUDIT #128 (now also carries the clobber note);
F3-34/P6 (the release-prep that surfaced this); MIGRATION.md §"Class not
found" (version pointer corrected — composer.json never carried a version).

### F3-36 — SkuResolver: synthetic `wc-{id}` product keys for SKU-less stores (pilot find)

> **⚠️ SUPERSEDED by PRO-1224 (2026-07-10).** The "real SKU when set, else
> synthetic `wc-{id}`" rule below is REVERSED: SkuResolver now ALWAYS emits
> `woo-<id>` (the platform id, prefix `woo-` not `wc-`) and NEVER the merchant SKU
> field. The engine's `sku` is a join/identity key, not a human code, and merchant
> SKUs collapse distinct products (PRO-1223). The SkuResolver *pattern* (one
> chokepoint, canonicalization, deleted-line fallback, never-drop) survives intact;
> only the "prefer the merchant SKU" branch and the `wc-` prefix are gone. See the
> PRO-1224 entry at the end of this file. The context below is kept for the history.

**Context:** first day of pilot debugging (2026-06-12). The pilot store has
**no SKUs on any product**, and its older orders reference deleted products.
The engine keys its entire pipeline on `sku` (catalog natural key
`(tenant_id, sku)`; order `items[].sku` required; browse `product_view`/
`cart_*` `sku` required), and the plugin treated "no SKU" as "not ingestable"
on every surface — each failing differently: catalog units were dropped
BEFORE enqueue (silent — zero Event Log trace, engine catalog simply empty),
orders built an empty `items[]` and were D6-rejected (`items: Array must
contain at least 1`) on every retry (the user-visible symptom: 50 failed
order.upserts), and the beacon omitted `sku` so the engine rejected those
browse events. Net effect: the engine could learn nothing from this store.

**Decision:** one shared `Support\SkuResolver` supplies the engine key on all
three surfaces — the real SKU when set, else synthetic **`wc-{product or
variation id}`** (stable, ≤64 chars). CatalogPayloadBuilder/expand no longer
filters SKU-less units (CatalogHookHandler's belt-and-braces guards removed
too); OrderPayloadBuilder keys lines via the resolver (variation id wins,
like catalog treats variations as units); StorefrontBeacon always emits
`sku`. Plus a safety net: an order whose every line drops is a TERMINAL SKIP
in OrderFlusher (third skip case) — never sent, because `items` min-1 can
never pass. The mock orders route now enforces `items` min-1 (it was the
divergence hiding this from integration), and the catalog walk's D6
lock-proof lever moved from empty-sku (now impossible through the builder)
to an over-64-char SKU.

**Deleted products — assumption falsified by the integration env:** the
plan assumed WC line items retain the product id after deletion. WRONG on
current WC: permanent deletion ZEROES the items' `_product_id` (verified
empirically, WC 10.7 wp-env — the new integration test caught it first run).
So all-deleted orders (the pilot's 2219–2227) resolve as unkeyable → empty
items[] → terminal skip: they leave the queue cleanly instead of D6-failing
forever. The id-survives path (older WC / intact data) still keys `wc-{id}`
and ingests — unit-covered. Both outcomes correct, neither send-and-fail.

**Live evidence instead of a new probe:** non-catalog SKUs in orders and
browse are ACCEPTED by the engine — proven by the existing green walks
(walk-3.3-orders sent item SKUs with no catalog row, 12/12; walk-3.4-browse
sent WALK-* SKUs never ingested, 13/13). So synthetic keys are safe even
when their catalog row never existed.

**Trade-off (accepted):** if the merchant later assigns a real SKU to a
product already ingested as `wc-{id}`, the key changes — fresh catalog entry,
history splits between the keys. Accepted over a tenant-level "key mode"
setting (more code; identical output for a fully SKU-less store). Documented
in SkuResolver's docblock.

**Alternatives:** require the pilot to add SKUs (rejected — unrealistic for a
store that never used them, impossible for deleted products); send product_id
in a separate field + engine-side change (rejected — contract change for a
plugin-solvable problem); skip-only fix without synthetic keys (rejected —
fixes the Event Log noise but leaves the engine blind to the whole store).

**Relationships:** F3-16/F3-19 (the builders); F3-18/N-7.1 (D6 split — the
lock-proof lever change); F3-21 (IsoDate — same single-source pattern);
LESSONS §2.10 (the silent-drop lesson). Pilot go-live: after deploy, re-run
catalog backfill + Event Log "Retry all failed" (the flusher rebuilds
payloads fresh at flush, so the failed rows heal in place).

### F3-37 — Abandoned-cart backlog guard + per-cart error handling (pilot mass-email incident)

> **Note (PRO-1195, 2026-07-11):** the legacy email pass this hardened is
> retired; the backlog guard (same filter name, same 24h default, same
> "expire without emailing" semantics) now lives in `CartAbandonmentSweeper`.

**Context:** minutes after the 2.x plugin was installed on the pilot store,
customers received abandoned-cart emails in bulk. **Attribution (corrected
mid-investigation):** the emails came from **CartBounty Pro** — a third-party
abandoned-cart plugin active on the site — NOT from our pipeline. Evidence:
the email links carry `cartbounty-pro` references, and the client's Smaily
account contains no automation and no such email. The first working
hypothesis (our legacy pipeline → Smaily autoresponder) was WRONG and is
recorded here deliberately: it was plausible, code-supported, and falsified
only by looking at the actual email — attribute from the artifact, not the
architecture. The most likely trigger mechanism: the site's WP-Cron had been
effectively dead (which is also why no one remembered abandoned-cart being
on), every cron-based plugin accumulated backlog, and the plugin swap
(deactivating the old 1.6 code / re-arming schedulers) brought cron back to
life — CartBounty's overdue reminders all fired at once. Needs on-site
confirmation (CartBounty's email log timestamps vs install time).

**Why we still fixed OUR pipeline:** it has the IDENTICAL structural flaw,
and the pilot DB has it ENABLED (`smaily_connect_abandoned_cart_status` was
true from the 1.6 era — the wizard toggle honestly displayed it). The legacy
email pass drains `abandoned AND mail_sent IS NULL` with NO time bound, and
aborted the whole loop on the first API error WITHOUT marking anything — so
a dormant period accumulates a backlog, and the first successful tick after
re-arming (e.g. the moment a working autoresponder appears in the Smaily
account) would mass-mail it. On the pilot the flood was one working
autoresponder away.

**Decision (both in `integrations/woocommerce/cron.class.php`):**
1. **Backlog guard:** a reminder is sent only for carts whose `cart_updated`
   is within `smaily_connect_abandoned_cart_max_age_seconds` (filterable,
   default 24h); older carts are expired — marked `mail_sent` without
   emailing, with a summary log line. The age signal is `cart_updated`, NOT
   `cart_abandoned_time`: the status pass stamps the latter NOW() when it
   (re)marks, so after dormancy every historical cart looks freshly
   abandoned by that column. Comparison is epoch-int, not string — MySQL
   reads back `Y-m-d H:i:s` while the writer used the Z-form, and a string
   compare breaks on the separator byte (`' ' < 'T'`) for same-day carts.
2. **Per-cart error handling:** API failures log + `continue` (next cart)
   instead of the upstream `return` (abort loop, mark nothing). A failed
   cart stays unmarked → retried next tick until it sends or ages out of
   the guard window. Bounded retries, no hidden backlog growth.

**Tests:** `AbandonedCartGuardTest` (integration, real table + real hook
wiring; the Smaily client is deliberately unconfigured so any send attempt
fails — a `mail_sent` mark can only come from the guard). Covers: stale
expired even when an earlier cart's send failed (the abort regression);
fresh failed cart stays unmarked; same-day cart not wrongly expired (the
string-compare seam). The tests env never runs activation, so the fixture
creates the cart table via the real Lifecycle DDL (reflection — no schema
duplication).

**Alternatives:** turning the AS job off when the feature is disabled
(insufficient — the pilot has it ENABLED); deleting old cart rows on upgrade
(destructive, loses analytics); time-bounding the SQL query itself (equal
effect but the expiry would be invisible — the guard logs what it expired).

**Relationships:** upstream cherry-pick #123 (same legacy cron file); F3-36
(same day, same lesson family — LESSONS §2.11's silent accumulation, here in
time dimension); STATUS pilot checklist (CartBounty coexistence decision is
the merchant's: two abandoned-cart systems on one store = double-reminder
risk).

### F3-38 — Non-product exclusion is the engine's job (signal, not a connector filter)

**Context:** the catalog-correctness brief (`PLUGIN_BRIEF_catalog_correctness.md`
§P3 / `PROMPT_woo_plugin_team.md` item 6) asked the plugin to filter
non-products (gift cards, donation items, language-switcher pseudo-products) out
of catalog sync — call it "CC.4". CC.1–CC.3 (canonical collapse + `{lang:value}`)
are done and live-walked; this was the last open item.

**Decision (CONFIRMED + implemented, 2026-06-14):** the plugin does **NOT**
build a hard non-product filter. Instead it sends *signal* — `product_type`
(`WC_Product::get_type()`, incl. gift-card plugins' custom types), `is_virtual`,
`is_downloadable` as top-level catalog fields — and the **engine's
`recommendable` flag (migrations 0039/0040) owns the exclusion decision**. Engine
team confirmed the division (commit 37a8f66) and consumes the fields
(`classifyRecommendable`: gift-card types → excluded; virtual/downloadable never
auto-exclude). `CatalogPayloadBuilder` always emits the three fields; builder
unit tests + live-walk 9/9 (`bin/walk-cc3-multilingual.cjs` — the engine accepts
a `pw-gift-card` type). The Q&A + the two engine return-questions
(language-switcher `wc-49143`; MiuMjau's gift-card type string) are in
`docs/ENGINE_TEAM_recommendable_signal.md`. Ship the signal with the canonical
re-backfill so the post-reload catalog classifies first-pass.

**Rationale:** "is this product recommendable?" is a **business-model decision**,
not a structural one a connector can make safely. (1) It's per-client — MiuMjau's
donation is categorised `kassitoit` (same as real food), its gift cards are a
specific plugin's type; the next store looks nothing alike. (2) Any structural
heuristic backfires: a `is_virtual()`/`is_downloadable()`/category filter would
drop the **real products of a legitimate digital-goods store**. (3) The engine
flag is the right layer — centralized, recomputed per upsert, self-healing on
re-sync, tunable without redeploying every connector. Plugin sends signal; engine
decides — not the reverse.

**Alternatives:** a plugin-side filter keyed on the gift-card plugin's product
type (rejected as the default — per-client, needs the merchant's plugin identity,
and only catches gift cards, not the donation case); name/category heuristics
(rejected — fragile, lossy, false-positives). If the engine insists on a
connector-side drop for a specific case, we require a robust per-type rule, never
a name/category guess.

**Relationships:** F3-36 (SkuResolver — the same "engine owns the keying/decision,
plugin supplies clean data" division); engine `recommendable` (migration 0039,
defense-in-depth already shipped); CC.1–CC.3 (the correctness work this closes
out); `ENGINE_TEAM_recommendable_signal.md` (the open question).

### F3-39 — catalog.delete skips objects with empty REQUIRED fields (auto-draft GC burst)

**Context:** the pilot's Event Log showed a burst of failed `catalog.delete` rows
(2026-06-14, all within one second), each `d6_item_error field=category_path` or
`field=product_url: String must contain at least 1 character(s)`. Root cause: the
catalog backfill is `publish`-only (`CatalogBackfillJob`), but `CatalogHookHandler`
fired `catalog.delete` for *any* deleted product post — including the `AUTO-DRAFT`
products WordPress's daily auto-draft GC (`wp_scheduled_auto_draft_delete`) purges
in bulk. Those have an empty `category_path` and were never ingested.

**Decision (implemented, 2026-06-14):** `CatalogHookHandler::enqueue_delete()` skips
a removal whose captured object has a blank `category_path` **or** `product_url`
(`removable()` helper; the multilingual `{lang:value}` empty-array form counts as
blank). The engine has no delete-by-key — removal is an UPSERT with `in_stock=false`
that must pass `ProductSchema` (both fields REQUIRED non-empty, §3) — so such a row
can only ever 400. The skip is silent, mirroring the existing non-product
early-return in `on_delete_product()`.

**Rationale:** a never-published artifact was never sent (backfill is publish-only),
so there is nothing to remove — the `catalog.delete` is a no-op the engine rejects.
The guard is **delete-only by design**: an empty `category_path` on a *published*
product is an intended merchant-data-gap signal the engine surfaces on the upsert
path (`CatalogPayloadBuilder::primary_category_path()` docblock), so a wire-level
guard covering upserts would suppress real signal. See LESSONS §2.12 (the
backfill-vs-incremental eligibility asymmetry) and the §2.11 contrast (this is a
*correct* pre-enqueue drop — the record cannot and should not be sent).

**Alternatives:** (a) a `post_status`-based filter on the delete hook (rejected as
primary — a published-then-trashed product is status `trash` at
`before_delete_post`, needing `_wp_trash_meta_status` archaeology to tell it from a
never-published draft; the required-field check captures the same intent more
directly); (b) a minimal sku-only delete payload (rejected — the engine's
UPSERT-only lifecycle requires the full `ProductSchema` even for removal, §3
"Lifecycle is UPSERT-only"); (c) a wire-level guard in `IngestFlusher::row_to_object`
covering both paths (rejected — would suppress the published-product data-gap
signal, above).

**Relationships:** CC.1–CC.4 / F3-38 (the catalog-correctness work this follows);
F3-36 (LESSONS §2.11 — silent pre-enqueue drops, the contrasting case);
`CatalogBackfillJob` (the publish-only filter the hook now mirrors in spirit).

**ADDENDUM (PRO-1491, 2026-07-21) — the upsert-path non-guard reconfirmed with
253 rows of live evidence; root cause narrowed.** MiuMjau accumulated 253
failed `catalog.upsert` rows, all `d6_item_error field=category_path`
(oldest 2026-06-11, i.e. this has been happening since near go-live).
Investigated whether this was still the right call given the volume — it is;
**no code change to `CatalogPayloadBuilder`**, the "no invented fallback"
decision above stands. What's new: confirmed EMPIRICALLY (not just read from
code) exactly which product shape produces the empty string. WooCommerce's
own `WC_Post_Data::force_default_term()` (hooked on the `set_object_terms`
action) re-asserts the store's `default_product_cat` on ANY
`wp_set_object_terms( …, array(), 'product_cat' )` call that would otherwise
leave a product with zero categories — so "a merchant/tool actively cleared
the category" self-heals to "Uncategorized" (non-empty) and is NOT the
failure mode. The failure mode is a product post whose `product_cat`
relationship was **never established through any `wp_set_object_terms` call
in the first place** — that hook never fires, so there is nothing to heal.
Concretely: a bulk-import/migration tool that writes `wp_posts` + product
meta directly (bypassing `WC_Product::save()`), or a WPML/WCML translation
"stand-in" row created outside WC's normal product-save path. The 253 rows
are real, structurally-missing-category products, exactly the signal F3-39
intended the engine to surface — not a plugin bug. **Mock-divergence closed
in the same pass**: the integration mock had never enforced `category_path`
non-empty (accepted it silently), which is exactly the shape of bug this
repo's mock-vs-live discipline exists to catch (LESSONS §2.3/§2.4) — fixed to
match the live `d6_item_error`. **Recovery for the 253 rows is human, not a
deploy**: `IngestFlusher::row_to_object()` rebuilds catalog.upsert payloads
FRESH from `wc_get_product()` on every send, including a retry (F3-44 holds
here) — so assigning each affected product a real category in wp-admin, then
using the Event Log's "Retry", is sufficient; no re-backfill needed.

**REVISION (PRO-1491, 2026-07-21, approved by Erkki) — the "no invented
fallback" call above is narrowed for the empirically-confirmed case; two
fixes shipped.** The ADDENDUM's live evidence (253 real, PUBLISHED MiuMjau
products silently excluded from the engine catalog) changed the cost-benefit:
these are not abandoned artifacts, they are products a real merchant expects
recommended. **Fix A** — `CatalogPayloadBuilder::primary_category_path()` now
falls back, when a published product has zero `product_cat` terms, to the
**store's own `default_product_cat` option**, resolving that term and using
its actual NAME at build time (never a hardcoded English literal — a
localized/renamed store gets its own term name). This is WooCommerce's own
"uncategorized" semantics, not an invented bucket — the connector still makes
no business-model call, it forwards a value the store itself already
designates. If even the default term is unresolvable (a genuinely broken
store: the option or the term itself is gone), the method still returns `""`
and the engine's REQUIRED-field rejection still fires — the original
fail-loud behavior is preserved for that edge, not removed. **Fix B**
(orthogonal root-cause overlap found during the same investigation) —
`CatalogHookHandler::on_save_product()` now skips `auto-draft` status posts
(mirroring its existing `trash` early-return): opening the WordPress "Add
product" screen creates an auto-draft placeholder (no name, no category, no
price) that fires `save_post` before the merchant has entered anything: this
was a second, independent source of empty-`category_path` catalog rows, one
that Fix A cannot fully help either (the recovery is the row never having been
enqueued, not a fallback name). Plain `draft` status was left unchanged
(out of scope — a merchant explicitly saving a draft is a real action, and
Fix A now covers a draft's possibly-still-empty category too). *(Superseded by
PRO-3884: a draft is now sent as the `in_stock=false` removal, never upserted.)* The mock's
strict empty-`category_path` rejection (the ADDENDUM's mock-divergence fix)
is UNCHANGED and still correct — it now guards the narrower fail-loud edge
Fix A's fallback doesn't reach.

### F3-40 — Trashed products stay in the catalog as `in_stock=false` (pilot orphan-join fix)

**Context:** an engine-team data audit (2026-06-17) found ~4% of pilot order lines
had no matching `catalog.sku` (~567 rows, ~265 customers) → those customers' species
can't be inferred from purchases → they get a balanced (wrong) mix. Erkki traced a
chunk of the missing product ids to the WordPress **trash** (not permanent deletion).
Mechanism: the catalog backfill is `publish`-only, and **trashing fires no catalog
hook** — `before_delete_post` is permanent-delete-only, and trashing routes through
`wp_update_post`, not a delete. So a trashed-but-once-bought product is neither
re-sent nor removed; its engine catalog row goes missing (if it was trashed before
the first ingest) or stale. The engine never deletes-by-absence (contract §3), so the
fix is to *keep* the row, marked unavailable — not to drop it.

**Decision (implemented, 2026-06-17):** a trashed product is kept in the engine
catalog as an `in_stock=false` UPSERT (the engine has no delete-by-key, so a
`catalog.delete` row IS an `in_stock=false` upsert — `IngestFlusher::row_to_object`
stamps it), so its order-history join / model training survives but it can't be
recommended. Two paths, both reusing the existing removal machinery:
- **Live (A+B / hooks):** `Bootstrap` binds `wp_trash_post → on_delete_product`
  (in_stock=false) and `untrashed_post → on_save_product` (re-sync real stock).
- **Backfill (A):** `CatalogBackfillJob` enumerates `publish` **and** `trash`; a
  published post upserts (flusher loads fresh), a trashed post enqueues a
  `catalog.delete` carrying its captured object, guarded by the now-shared
  `CatalogHookHandler::is_removable` (a blank `category_path`/`product_url` removal
  the engine would 400 is skipped, F3-39).

**The clobber guard (the subtle part):** `wp_trash_post()` calls `wp_update_post()`
to set status `trash`, which fires `save_post_product` → `on_save_product` AFTER the
removal was enqueued — re-upserting the product as `in_stock=true` and undoing the
removal. `on_save_product` now early-returns when the saved post's status is `trash`
(the trash/delete path owns a trashed post). Untrash restores the status *first*,
then fires `untrashed_post`, so a restored product is correctly NOT skipped. This was
caught by the new live-hook integration test, not in review — the two hooks firing on
one trash is non-obvious.

**Scope / known limits:** this closes the **trash** gap, not the hard-delete one — a
*permanently* deleted product's data is gone from WC, so no catalog row can be built
(the engine must tolerate such order lines; it already does, it just can't infer from
them). *(The hard-delete gap is closed later by PRO-1230: contract v1.3.0 §3b
`catalog/remove` needs only the parent product id, capturable at before_delete_post —
see the PRO-1230 entry.)* Multilingual: the collapse keys on a *published* canonical only, so a published
translation of a trashed default-language product is kept (stands in as in_stock=true);
a fully-trashed multilingual product may emit a harmless duplicate `in_stock=false`
per language (idempotent on the engine's SKU upsert). After deploy the pilot needs a
**catalog re-backfill** so existing trashed products enter the graph.

**Alternatives:** (a) include all non-publish statuses (draft/private) — rejected,
drafts are not real sales and would add noise; trash is the precise, merchant-driven
"discontinued" signal. *(The import still reads publish + trash only; since PRO-3884
the LIVE sync also sends draft/private/pending as the in_stock=false removal.)* (b) a wire-level `in_stock=false` stamp in the flusher for any
non-publish row — rejected, the `catalog.delete` event already carries that semantics
cleanly. (c) guard `on_save_product` on the canonical product's status instead of the
saved post's — rejected, it drops a published translation whose canonical is trashed.

**Relationships:** F3-39 (the `is_removable` guard this shares + extends to the
backfill); F3-36 / LESSONS §2.11 (never a silent drop — a trashed product is kept,
not dropped); the engine-team 2026-06-17 brief (Teema 2, the orphan-join evidence).

### F3-41 — Browse beacon renamed off "beacon" to dodge ad-block filter lists

**Context:** the engine saw zero real browse events from the pilot (Teema 3). After
the two-gate config was fixed (track-browsing toggle on + CookieYes marketing
consent), Erkki found the storefront request only succeeded with the **ad-blocker
off** — with it on the beacon POST was blocked (surfaced as a 404/failed request).
The cause is the literal word **"beacon"**, which is on EasyPrivacy (and similar)
ad-block filter lists. It appeared in two browser-visible places: the script URL
`dist/public/js/beacon.js` and the proxy route `/wp-json/smaily-connect/v1/beacon`.
Both were blocked by name.

**Decision (implemented, 2026-06-17):** rename the two browser-facing names to neutral
strings — the shipped script is **`dist/public/js/sc-runtime.js`** (vite entry key
`public/js/sc-runtime`, source file `public/js/beacon.ts` unchanged) and the proxy
route is **`/relay`** (`BeaconEndpoint::ROUTE`, `StorefrontBeacon` `beaconUrl`, the
`EndpointRegistry` listing, the browse live-walk, and the integration tests). The
script HANDLE became `smaily-connect-runtime`. **Internal names are deliberately NOT
touched** — the PHP classes (`StorefrontBeacon`, `BeaconEndpoint`), the JS source
files (`beacon.ts`/`beacon-core.ts`), the `window.smailyConnectBeacon` boot global,
and the `beaconUrl` config key all keep their names: they are not browser-visible as
URLs/requests, so renaming them is churn with no ad-block benefit.

**Consent is unchanged — this is not consent evasion.** The beacon stays first-party
(the merchant's own store + recommendation engine) and fully consent-gated (the admin
track-browsing toggle + the WP Consent API `marketing` category). The rename only
removes a filename/path that a *blunt, name-based* filter rule false-flagged; it does
not bypass the user's consent choice, fire without consent, or hide what the beacon
does.

**Scope / limits:** no rename is bulletproof against every list — some aggressive
rules block `/wp-json/` analytics-ish patterns broadly — but it clears the specific
EasyPrivacy match the pilot hit. Confirming the storefront POST now returns 200 with
a blocker enabled is a **manual browser check** (not automatable; the integration
test only proves the server side dispatches `/relay`). The engine contract is
untouched — `/api/v1/ingest/browse` is engine-side; only the plugin's internal WP
proxy name changed.

**Alternatives:** (a) route the POST through `admin-ajax.php` (core, rarely blocked)
— rejected, the tracker-ish `action` param can still be matched and it abandons the
clean REST namespace; (b) inline the script to avoid an external `.js` request —
rejected, larger change, and the POST URL would still need renaming; (c) leave it and
document the ad-blocker caveat — rejected, browse is the cold-start amplifier the
pilot needs working.

**Relationships:** 3.4 browse-beacon (the surface this renames); the engine-team
2026-06-17 brief (Teema 3, the zero-events evidence); CLAUDE.md "Browse" note.

### F3-42 — Order status mapping: custom statuses default THROUGH as a sale; on-hold is not a sale

**Context:** the engine-team 2026-06-19 brief (order #58922 + the earlier Teema 1)
found orders in WooCommerce **custom statuses** never reached the engine. The plugin
mapped WC status → engine enum with a 5-key **allowlist** (`completed`, `processing`,
`on-hold`, `cancelled`, `refunded`); any status absent from it — including every
merchant/shipping-plugin custom status like `label-printed` / `shipped` / `pakikaart-
prinditud` — mapped to `''` and was **silently dropped** (the live hook skipped it AND
the backfill's `status IN (allowlist)` filter excluded it). The engine accepts only the
strict enum `completed|processing|cancelled|refunded`, so a raw custom status can't pass
through verbatim.

**Decision (implemented, 2026-06-19, reverses part of F3-22):** invert the model to a
**denylist**. `map_status()` returns `''` ONLY for an explicit non-sale set
(`pending`, `on-hold`, `failed`, `checkout-draft`, `draft`, `auto-draft`, `trash`);
everything else maps to a sale — the explicit `STATUS_MAP` entries
(`completed`/`processing`/`cancelled`/`refunded`) keep their target, and **any other
(custom/unknown) status defaults to `processing`** (`DEFAULT_SALE_STATUS`). Conservative
default: a confirmed purchase *in progress*, not `completed`, so a custom fulfilment
state isn't over-claimed as finished; if the order later truly completes, the live hook
re-sends it as `completed`. The order backfill's single-source filter flips to
`OrderPayloadBuilder::non_sale_wc_statuses()` and `status NOT IN (denylist)` (CC-9 — the
hook and backfill still can't drift); the flusher's `map_status===''` skip is the safety
net for any non-sale status the SQL prefixing doesn't catch.

**on-hold reversal:** F3-22 mapped `on-hold → processing` ("purchase intent"). The engine
team's brief states on-hold is **not yet a sale** ("pole veel müük" — payment not
captured). Decision (Erkki, 2026-06-19): **follow the engine — on-hold is non-sale**
(moved into the denylist). Safe: an on-hold order that gets paid transitions to
processing/completed and is sent then; one that never pays is correctly never sent.

**Residual risk (accepted):** a FUTURE merchant with a custom **non-sale** status (e.g.
`quote-requested`, `fraud-review`) would have those sent as a sale. MiuMjau's custom
statuses are fulfilment (label-printed/shipped = real paid sales), so it's safe for the
pilot; a small `apply_filters` on the map can tune it later if a real client needs it
(not built now — no added complexity for the pilot).

**Alternatives:** (a) a per-merchant filterable status map — rejected for now as added
complexity the pilot doesn't need (the denylist default covers MiuMjau); (b) keep the
allowlist and tell the merchant to use only standard statuses — that was the prior
"client fixes WC-side" punt (Teema 1), and it kept biting (#58922) because merchants use
custom shipping statuses as terminal states.

**Relationships:** F3-22 (the status mapping this reverses for on-hold + customs); the
engine-team 2026-06-19 brief; CC-9 (the hook↔backfill single-source rule preserved);
F3-43 (the same brief's deleted-product fix, below).

### F3-43 — A deleted-product order line is kept (never dropped) so the order is never lost

**Context:** same 2026-06-19 brief, the #58922 symptom. A guest order with a **deleted**
product was marked **"sent"** by the plugin but **never reached the engine** (no POST at
all). Root cause: `OrderPayloadBuilder::items()` keyed each line via `SkuResolver`; for a
deleted product whose stored ids current WC **zeroes** on permanent deletion,
`resolve_order_item()` returned `''` and the line was **dropped**. Every line dropping →
empty `items[]` → `OrderFlusher::row_to_object` returned `null` → `AbstractD6Flusher`
**`mark_sent()`** the row WITHOUT POSTing (the F3-36 "terminal skip"). So the order
silently vanished AND showed "sent". This is the F3-36 design working as written — but a
"clean skip" is still **silent loss** of the order's RFM/tier value.

**Decision (implemented, 2026-06-19, reverses F3-36 for the deleted-line case):** a
product line is **NEVER dropped**. `SkuResolver::resolve_order_item()` no longer returns
`''`: when both stored ids are zeroed it keys the line on the **order-item id**
(`wc-oi-{item_id}`) — guaranteed non-empty and unique (chosen over the brief's literal
`wc-{product_id}`=`wc-0`, which would collide across deleted lines). The qty / unit_price
/ line_total already come from the line-item **snapshot**, which survives product
deletion, so the line is fully serialisable. The `wc-oi-…` key won't match a catalog row
(no item-level species inference), but the order **ingests** (RFM / tier) — the accepted
trade-off; the order surviving is what matters. `items()` drops its `sku===''` guard.

**Scope:** this closes the *deleted-product line* gap. The flusher's empty-items
terminal-skip REMAINS, but now only fires for a genuinely **product-less** order (only
shipping/fee lines) — the only remaining empty-`items[]` case. Permanently-deleted
products still have no catalog row (F3-36); the order line keys synthetically regardless.

**Silent-"sent" note:** the engine's D6 `errors[]` → `mark_failed` path (F3-18 /
AbstractD6Flusher) was already correct — #58922 never hit it because the terminal skip
`mark_sent` before any POST. Fixing this means the order now POSTs; a genuine engine
rejection is then marked FAILED + retryable, as designed. (Storing the real request
payload + response in the Event Log — the brief's Problem 3 — is a separate follow-up.)

**Relationships:** F3-36 (SkuResolver + the terminal-skip this reverses for deleted
lines); F3-18 (the D6 errors path that already marks FAILED); the engine-team 2026-06-19
brief (#58922); LESSONS §2.11 (never a silent drop — now upheld for orders too).

### F3-44 — Event Log stores the real request payload + engine response per row

**Context:** the engine-team 2026-06-19 brief, Problem 3. The Event Log "Details"
panel showed `Payload: []` for every row — order/catalog rows enqueue an EMPTY
payload (the flusher builds the wire object fresh at send, F3-8), so the stored
`payload` column is empty, and only a short `last_error` code is kept. So a merchant
(or we) couldn't answer "what did we actually send, and what did the engine reply?"
— and the #58922 terminal-skip read a bare "sent" with no trace it never POSTed.

**Decision (implemented, 2026-06-19):** capture the send-time exchange per row, on
BOTH durable queues, and surface it in Details.
- **Schema (migration 007):** two nullable `LONGTEXT` columns on
  `smly_rec_event_queue` AND `smly_plus_event_queue` — `sent_payload` (the exact
  JSON POSTed; null when nothing was sent) and `last_response` (a small JSON
  summary `{http, outcome, error?}`). A new `IngestQueue::store_exchange` /
  `EventQueue::store_exchange` writes them (separate from `mark_*()` so those
  signatures — and the test doubles overriding them — stay unchanged).
- **Rec-engine capture (clean):** `AbstractD6Flusher` is the single choke point —
  after `send($objects)` each row has its sent object + the batch response. It
  stores `accepted` / `rejected{error}` / `http_error` per row, and on a
  terminal-skip stores `sent_payload=null, last_response={outcome:"skipped"}` (the
  visibility fix for the silent "sent").
- **Smaily capture:** the legacy queue is dispatch-based, so the `Smaily\Client`
  records its `last_exchange()` in the single `request()` chokepoint and the
  `Flusher` reads it (via `try/finally`, so a throwing call is still captured) and
  stores it; a no-call event records a skip marker.
- **NEVER stores the Authorization header** — only method/endpoint/body + reply.
- **All rows, success included** (the brief wants "what landed", not just failures),
  each field **trimmed to ~10 KB**; pruned with the row by `QueueJanitor` (sent 30 d
  / failed 90 d), so the table stays bounded.
- **Details UI:** the modal shows **"Request sent to the engine"** + **"Engine
  response"** (pretty-printed) above the enqueued payload; `/events/detail` returns
  the two fields ('' for pre-migration rows / not-yet-flushed rows).

**PII note:** `sent_payload` carries the same data already in WC (email / order
fields); it's transient + janitor-pruned — no new GDPR surface beyond the queue.

**Already solved, NOT rebuilt:** the per-item `errors[]` → `mark_failed` split
(F3-18) was correct; this adds the *visibility* layer on top, it doesn't change the
state machine.

**Relationships:** F3-8 (why order/catalog rows enqueue empty — the build-fresh
decision this works around); F3-18 (the D6 errors path); 3.10.0 (the Event Log this
extends); the engine-team 2026-06-19 brief (Problem 3); F3-43 (the silent-"sent"
the skip marker now exposes).

### F3-45 — Legacy admin settings-PAGE removed; widget + Settings link relocated (Faas 2)

**Context:** the legacy `Smaily_Connect\Admin` settings page is redundant — all
configuration now happens in the new wizard/Settings UI. Removing the legacy view
layer (Faas 2; Faas 1 was the F1 Settings-link repoint). **Hard constraint (Erkki):
must not break the ~2000 existing installs** — only remove what's unneeded under the
new plugin or trivially replaceable with 100% functionality preserved.

**Audit (per-file, before any deletion) — the legacy `Admin` class was NOT pure views:**
- It also registered two LIVE behaviors: the **subscription widget** (a classic
  `WP_Widget` merchants may have placed) and the **Plugins-page "Settings" link**
  (F1 repointed it to the new UI). Deleting `Admin` would silently drop both.
- Its `validate_api_credentials_after_save` hook **early-exits on `REST_REQUEST`**, so
  it did nothing for the new UI's saves — it only served the legacy form. Dead with the page.
- `Notices` + `Notice_Registry` are **NOT dead**: `migrations/upgrade-1-3-0.php` calls
  `Notice_Registry::add_notice()` for the CF7 upgrade notice. Removing them would break
  the 1.3.0 upgrade path. **Kept.**
- **No config is stranded:** the new `SettingsEndpoint` reads AND writes the SAME legacy
  option keys the old page used (`smaily_connect_api_credentials`, `_subscriber_sync_*`,
  `_abandoned_cart_*`), and `EnvDetector` feeds them to the new wizard. The kept legacy
  integrations (`Subscriber_Synchronization` / `Cron` / `Cart`) keep reading those keys —
  now written by the new UI.

**Decision (implemented, 2026-06-19):**
- **Removed** (redundant + non-navigable view layer): `admin/smaily-admin.class.php`,
  `smaily-admin-{settings,renderer,sanitizer}.class.php`, the `smaily-admin-*.php`
  settings partials, `admin/css|js/smaily-admin.*`, the dead `validate_api_credentials`
  hook, and the now-moot hide-legacy-menu shim (2.H.3 — nothing left to hide).
- **Relocated** (so merchants lose nothing) into `smaily.class.php::init_classes`: the
  `widgets_init` → `register_widget(new Widget(...))` and the `plugin_action_links`
  Settings link (→ `admin.php?page=smaily-connect-settings`).
- **Kept** (live dependents): `Notices` + `Notice_Registry` + `partials/notices/*` +
  `smaily-admin-notice.php` (1.3.0 upgrade notice), `Widget`, the WooCommerce integration
  classes, `Cypher`, `Options`, `Rss`, `Cart`, CF7 / Elementor.
- Fixed a stale `@param Admin` docblock in `smaily-api.class.php` (the only other `Admin`
  reference — a doc-only leftover; the constructor never took an Admin).

**Safety:** every removed piece is either unreachable under the new plugin (the legacy
menu is hidden + the Settings link points at the new UI) or redundant (new UI owns the
same option keys). The two live behaviors are preserved verbatim. Gates: ci:strict
exit=0; integration OK 114 (the plugin boots with the legacy admin gone).

**Relationships:** F1 (the Settings-link repoint this completes); 2.H.3 (legacy-menu
hide, now removed as moot); the coexistence model (`setup_completed`) — untouched.

### F3-46 — Server-side landing capture of rec attribution (decoupled from the browse beacon)

**Context:** the engine brief `PLUGIN_BRIEF_woo_rec_link_redirect.md` (rev 2,
2026-06-26): production shows **374 orders / 30 days, 0 carry `smaily_rec_id`** — rec
attribution is empty. The rec link (built by engine `lib/sync/url-builder.ts`) lands on
the merchant's own product page carrying `utm_source=smaily`, `utm_content=<rec_id>`,
**and** the engine's own `smaily_rec` / `smaily_vt` / `smaily_ctx` params. The
capture→stamp→send chain ALREADY existed end-to-end: `HookHandler::
save_attribution_cookies_to_order()` reads cookie `smaily_rec_id` → order meta
`_smaily_rec_id`, and `OrderPayloadBuilder` forwards it. The ONLY missing piece was the
**producer** of that cookie: the sole capture path was client-side JS
(`StorefrontBeacon` → `beacon-core.ts captureUrlParams`), which only runs when
browse-tracking is enabled AND marketing consent is granted AND `sc-runtime.js` isn't
ad-blocked — so on the pilot it never fired and the `rec_id` fell on the floor.

**Decision (implemented, 2026-06-26):** add `Integrations\WooCommerce\LandingCapture`
on `template_redirect` — a server-side producer of the SAME cookies the checkout
stamping already consumes. Zero downstream change (no HookHandler / OrderPayloadBuilder
edit). Specifics:
- **Source param — follow the contract, not the brief literally (Erkki).** The brief
  proposes capturing `utm_content` into new `smre_rec`/`smre_vid` cookies (90d/365d). The
  byte-synced contract (§"Cookie names") instead sources `smaily_rec` → `smaily_rec_id`
  (30d) / `smaily_vt` → `smaily_rec_uid` (365d) / `smaily_ctx` → `smaily_rec_ctx` (30d),
  and even states *"the engine does NOT use `utm_content` for `rec_id`"* (which the engine
  CODE contradicts). We capture **`smaily_rec` primarily** and accept **`utm_content` only
  as a fallback guarded by `utm_source=smaily` + a strict uuid shape** (utm_content is a
  shared GA/ads param). Cookie names + TTLs come from the stored engine config (same
  source `StorefrontBeacon` reads), so the server-set and JS-set cookies are identical.
  **Feedback sent to the engine team** to realign their brief + the §162 contract note
  with `url-builder.ts`. **RESOLVED 2026-06-26:** the engine published brief **rev 3**
  (`re` commit `98b472d`) aligned byte-for-byte to the contract (cookie/param table now
  `smaily_rec`→`smaily_rec_id`/`smaily_vt`→`smaily_rec_uid`/`smaily_ctx`→`smaily_rec_ctx`,
  `utm_source=smaily` guard), and **`utm_content=rec_id` was removed engine-side**
  (`url-builder.ts`: rec_id travels only in `smaily_rec`). Our shipped capture matches it
  exactly; the `utm_content` fallback is now dormant (guarded, harmless — kept as a
  forward-compat safety net). Contract md5 unchanged (the brief moved to the contract).
  Engine also shipped a **domain-less `rec_N_link_path`** (`re`
  `DECISION_rec_link_domainless.md`): the merchant template carries the literal domain +
  `{{rec_N_link_path}}`, so the `smaily_*` params STILL land on the shop on every click —
  **no plugin change** (our capture works across both the old `rec_N_link_url` and new
  `rec_N_link_path` template forms). That decision names the **shop-side plugin path as the
  preferred-accuracy attribution route** (a baked `smaily_rec` is immune to the nightly
  recommendation re-sync that can shift a slot→rec reconstruction).
- **Consent — captured UNCONDITIONALLY when connected (Erkki).** Recommendation
  attribution is a first-party functional signal (a rec_id uuid + an opaque visitor
  token, not PII on their own); tying engine recommendations to real purchases is the
  whole point, and it must not depend on the browse-beacon's toggle/consent/ad-block
  path. **Browse telemetry (Layer 2) stays separately gated** behind the browse-tracking
  toggle + marketing consent (`StorefrontBeacon` unchanged). Escape-hatch: the
  `smaily_connect_capture_attribution` filter (default true) disables it.
- **Gates:** `is_connected()` (rec links exist only for a connected tenant; orders ingest
  only then) + trigger-param presence (fast bail on every ordinary request) +
  `headers_sent()` guard (a `headers_already_sent()` seam so tests can exercise the write
  path past PHPUnit's own output). Cookie attributes mirror the contract: `Path=/`,
  Domain = `COOKIE_DOMAIN`, `SameSite=Lax`, `Secure` on https, `HttpOnly=false` (the
  beacon proxy reads them client-side). `$_COOKIE` is kept coherent within the request.
- **Scope:** Layer 1 only. NOT built: the brief's optional redirect endpoint (§3.4,
  YAGNI), the Layer-2 site-wide `smre_vid` generation, and a fix for the pre-existing
  block-checkout (`woocommerce_store_api_checkout_order_processed`) stamping gap (classic
  checkout only, as today). **UPDATE 2026-06-30 (`e55514d`): the block-checkout stamping gap
  is now FIXED** — it was THE cause of the MiuMjau `smaily_rec_id`-empty regression (MiuMjau
  runs block checkout, so the cookie was captured but never stamped onto the order;
  `is_connected=true`, `order.upsert` 200, but no attribution fields). `HookHandler::
  on_block_checkout_order_processed` (bound to `woocommerce_store_api_checkout_order_processed`)
  now stamps the same cookies on block orders. Past orders can't be plugin-backfilled (the
  checkout cookie is gone) — retroactive attribution is engine-side via the action-log (click
  `value` carries `smaily_rec`, match to order by email+time, ~30-day window). Full write-up:
  `docs/RESPONSE_smaily_rec_capture_regression.md`.

**Gates:** ci:strict exit=0 (unit 391 +17, JS 158, PHPStan clean, PHPCS 0 errors);
integration OK 119 (+5). **Browser-moment verification (does the cookie actually set on a
real rec-link landing, and does a test purchase carry `smaily_rec_id`) is a manual pilot
check** — like the browse render-timing, the server-side path is unit+integration-proven
but the real click→land→buy→attribute round-trip is pilot-verified.

**Relationships:** F3-41 (`StorefrontBeacon` / the JS `captureUrlParams` this complements
server-side); the contract §"Cookie names"; F3-42/F3-43 (the order ingest this feeds);
`PLUGIN_BRIEF_order_sync_reliability.md` (the order-side receiver).

**Addendum — PRO-1679 (2026-08-04): the first-order automation needed the same twin.**
The Store-API callback this section added carried attribution ONLY; PRO-1518 later
carried order-confirmation across on the same hook — but the first-order automation
trigger was left on `woocommerce_checkout_order_processed` alone, so on a block-checkout
store (the WooCommerce default) it never fired for anyone. Fixed by extracting the
enqueue into a shared private `HookHandler::maybe_enqueue_first_order( \WC_Order )` that
both `on_checkout_order_processed()` and `on_block_checkout_order_processed()` call —
same gate, same `smly_plus_first_order_enabled` toggle, same `is_first_order()`
registered-customer-only rule, so guests and second orders behave exactly as before.
**Contact sync is deliberately NOT repeated on the block path**: block checkout syncs the
contact from `on_checkout_block_optin`
(`woocommerce_store_api_checkout_update_order_from_request`), the only place the
Store-API opt-in flag is readable — folding it in here would be a second producer of the
same `contact.sync` row. **No new double-fire guard was needed** (the PRO-1518 shape):
both hooks fire in the SAME request, so the existing per-request `maybe_enqueue()` dedupe
on `automation.first_order:{order_id}` already caps a store where both run at one row.
Out of scope and untouched: guests ever receiving first-order, miscounted first orders,
and consent (automation triggers run on the legitimate-interest basis — settled).

### F3-47 — Contact-sync language goes through `ContactLanguageResolver` (Prike `en`-leak)

**Context:** a managed (non-pilot) client store (Prike) runs the upstream Smaily WP plugin
+ two Make automations as a belt-and-braces contact sync. ~1000 contacts drifted to
language `en`. Root cause: the upstream plugin's "Daily Automatic Subscriber
Synchronization" cron (`Cron::smaily_sync_subscribers` → `Data_Handler::get_user_data` →
`Helper::get_user_language_code`) falls back, for any subscriber lacking a stored
per-user language meta, to `get_current_language_code()` — which the helper's OWN docblock
flags as **cron-unsafe**: in a cron/Action-Scheduler request it returns `get_locale()` =
the **WP site locale**. Prike's WP locale is `en` while its real content default (WPML
`wpml_default_language`) is `et`, so the daily cron mass-pushed `en` and re-clobbered it
every tick, beating the Make automations (whose language logic was actually **correct** —
they read `_user_preferred_language` user meta and `wpml_language` order meta, default
`et`). Our own new live-sync path had a sibling latent bug: `HookHandler::
detect_language_for_user/order` used `get_user_locale()` (admin-UI locale; defaults to the
site locale for front-end customers; emits full `en_US`), and `build_contact_payload`
ALWAYS set the `language` key (empty would wipe the Smaily value).

**Decision (implemented, SP-A 2026-06-30):** one shared `Support\ContactLanguageResolver`
(CC-1) is the single source of the Smaily `language` code for both live-sync and (next
sub-PRs) the backfill / daily refresh. It mirrors the Make automations' (correct) sources
and is **context-independent by construction** (no `ICL_LANGUAGE_CODE` /
`pll_current_language` reads — same answer in a cron tick as an HTTP request):
- `for_user`: `_user_preferred_language` user meta → most-recent order's `wpml_language`
  (injectable provider; `wc_get_orders` limit 1) → the multilingual plugin's configured
  default via `DetectorFactory` (WPML `wpml_default_language` = `et`) → site-locale short
  code. The latest-order tier makes the resolver robust **without a data check on the live
  store** (we can only ship the plugin, not inspect their DB): the non-`et` minority who
  ordered in their language is preserved, not flattened to the `et` default.
- `for_order`: order `wpml_language` → the registered customer's `_user_preferred_language`
  → default → site locale.
- **Normalise to the short code** (`en_US` → `en`); Smaily + Make both key on `et`/`en`.
- **Omit on empty** — resolver returns `''` and the caller drops the `language` key
  (absent leaves Smaily's value intact; empty wipes — never wipe). `HookHandler::
  build_contact_payload/build_automation_payload` + the first-order payload now add
  `language` only when non-empty.
- Filterable: `smaily_connect_contact_language` (final override) +
  `smaily_connect_user_language_meta_key` (redirect the user-meta lookup).
- **Active-language clamp (Erkki):** a resolved code that is NOT one of the site's
  currently-active languages (`DetectorFactory::get_detected_languages()`) is
  clamped to the configured default. The resolver never *invents* a language —
  it only echoes WPML's own values — but this hard-guarantees that dirty history
  (a stray `ru` `_user_preferred_language` / old order `wpml_language` from a
  language the store has since removed) can't spawn a contact list that shouldn't
  exist. No-op when the detector can't enumerate (empty allowlist); the filter
  runs AFTER the clamp, so an explicit override is still the last word.
- **`get_user_locale()` is deliberately NOT a source** — it reintroduces the very
  site-locale leak this fixes.

**Decisions taken (Erkki, 2026-06-30):** (1) keep syncing **all registered customers
regardless of consent** — the new path already does (no opt-in gate); (2) **guests are not
synced** (no account → no contact) — already true; (3) **never send `is_unsubscribed`** —
Smaily owns consent; the new path already omits it (the LEGACY live path sent
`is_unsubscribed=0`, resetting opt-out — a second reason to migrate Prike off it). The
goal is to retire the Make data-sync and let our Connect plugin own the correct contact
sync (contact sync is gated by the email wizard `setup_completed`, independent of the
rec-engine — so it can ship to Prike before they go on the engine).

**Gates:** ci:strict exit=0 (PHPUnit 404 +13, JS 158, PHPStan clean, PHPCS 0 errors);
integration OK 119. The round-trip on the real store (does the corrective backfill move
the ~1000 from `en` to their true language) is a **manual post-deploy check** — we ship
the plugin, the merchant runs it; the resolver is unit-proven.

**Scope:** SP-A (resolver + HookHandler wiring) + SP-B (DONE) — `BackfillJob::
build_subscriber_payload` now adds `language` via the SAME resolver (omit-on-empty), so a
one-off backfill run IS the corrective mass re-sync: every existing contact is re-sent with
the resolver's language instead of the stale `en` the cron pushed. Pending sub-PRs: SP-D
(replace the legacy daily-cron bridge `on_contact_sync_tick` with a correct refresh so the
`en`-clobber stops — until then the backfill fixes contacts but the daily cron can re-drift
them), SP-E (regression test locking `is_unsubscribed` out of the payload), SP-G (cutover:
Connect plugin → wizard → Make data-sync off). Note: at the unit level the backfill resolves
through the single-language SiteLocale detector, so the active-language clamp collapses any
non-site code to the default — the multi-language meta/order priority is proven in
`ContactLanguageResolverTest` (mock detector), not re-tested at the backfill seam.

**Relationships:** CC-1 (single-source-of-truth — joins `SubscriberPayloadBuilder` /
`SkuResolver` / `IsoDate`); the legacy `Helper::get_current_language_code` cron-unsafe
docblock (the bug it routes around); the coexistence map (`setup_completed` email-wizard
gate that owns this path vs the rec-engine `is_connected()` gate).

### F3-48 — Contact-sync mode engine: named presets keyed to lawful basis (DESIGN — approved 2026-06-30)

**Context:** managed/pilot stores want different contact-sync behaviour driven by their
lawful basis for marketing and store shape. Three real cases: Prike wants **all** customers
under *legitimate interest* (legacy couldn't — its cron only synced `user_newsletter=1`,
which is the missing-contacts root cause Make papered over); Client 2 wants **consent**
(opt-in only) with Smaily↔WP reconciliation; Client 3 (MiuMjau-shaped) wants **checkout
opt-in only**, guests, send-only. The F3-47 language fix is mode-independent and already
shipped; the *audience + sync-back + automation-consent* posture is where stores diverge.

**Decision (Erkki, 2026-06-30):** a contact-sync **mode engine** built as a few **named
presets** (not a combinatorial toggle matrix — presets prevent incoherent/unlawful combos
and map to how merchants think). Three presets, internally factored as
`legal_basis` (legitimate_interest | consent) + the `include_guests` sub-option:
1. **All customers (legitimate interest)** — all registered customers, never send
   `is_unsubscribed`, no sync-back, automation `force_opt_in=false` by default
   (an explicit unsubscribe is honoured even here — GDPR Art. 21) + an advanced
   preset-1-only "Force opt-in on automation triggers" toggle to override.
2. **Subscribers only (consent)** — DEFAULT — only `user_newsletter=1`; opt-in → subscribe,
   WP opt-out → `is_unsubscribed=1`; daily Smaily↔WP reconcile **both** directions
   (leavers + returners); automation `force_opt_in=false`.
3. **Checkout opt-in only** — no accounts, checkbox-only (guests), send-only,
   `force_opt_in=false`.

**Rationale / key points:** (a) **Default = consent** is both lawful-safe AND back-compat
(matches legacy's `user_newsletter=1` filter — upgrading never silently broadens audience).
(b) `include_guests` is a checkbox, default OFF (Erkki). (c) Reconcile is **bidirectional**
(Erkki). (d) **Automation `force_opt_in` is mode-driven** — the contact-sync posture also
governs whether a welcome/first_order/abandoned_cart trigger re-subscribes; this unifies a
current inconsistency (new `AutomationRouter` always `true`, legacy abandoned-cart passes
`false`). `force_opt_in` is an undocumented Smaily param — being added to `../re/docs`.
(e) UI = named radio-card presets in `Step2Subscribers` + a `Banner tone="warning"` for the
legitimate-interest preset, matching the existing `Card`/`Toggle`/`Banner` style.
(f) Architecture is CC-1: one `ContactSyncMode` policy core consumed by `HookHandler`,
`BackfillJob`, the SP-D `on_contact_sync_tick` cron takeover, and `AutomationRouter`. The
old unsubscribe-pull is NOT dead — it becomes preset 2's `ContactReconciler`.

**Scope boundary:** does NOT touch rec-engine customer ingest (`CustomerHookHandler`, a
different destination gated by `is_connected()`); abandoned-cart keeps its own enable, only
its automation `force_opt_in` is mode-driven.

**Status:** DESIGN approved (Erkki, 2026-06-30) — full design in `docs/CONTACT_SYNC_MODES.md`;
both open questions resolved (preset-1 `force_opt_in` defaults `false` + advanced toggle;
preset labels kept). **Implementation started: F3-48.1 DONE** — `ContactSyncMode` (preset →
policy) + `ContactAudience` (mode-aware "is this a contact?"), wired into the `HookHandler`
live `contact.sync` gate + the `BackfillJob` audience filter. Default `consent` now narrows
the new path's live + backfill audience to `user_newsletter=1` (matches legacy; legitimate
interest syncs all). **F3-48.2 DONE** — `ContactReconciler` (Smaily→WP marketing-consent
mirror, consent mode only) + `Client::get_action_log()`/`list_contacts()`. Delta-first (Erkki
resource concern): the standing `reconcile()` polls the Smaily action-log (`history.php` +
`since_seq_id` cursor) for `optin`/`optout`/`delete`/`complaint` deltas — O(changes), light on
shared hosting; `rebaseline()` (full `list=1` pull) is the occasional re-baseline only.
Marketing-only (never touches profiling `smaily_rec_profiling`). Mirrors the engine's action-log
approach (`re/docs/CONTACT_RECONCILIATION_DESIGN.md`, `re/docs/smaily-api/reference/action-log.md`);
see `docs/CONSENT_STRATEGY_COMPARISON.md`. **F3-48.3 DONE** — cron takeover:
`Bootstrap::on_contact_sync_tick` no longer fires the legacy buggy
`Cron::smaily_sync_subscribers` mass-send (the F3-47 site-locale clobber, now orphaned/dead);
it runs `ContactReconciler::reconcile()` (consent mode) + a mode-aware refresh via a
non-clearing `BackfillJob::start(false)`, guarded by `BackfillJob::should_start_refresh()`
(skip while a walk runs / re-arm once per freshness window). API errors swallowed so the tick
never fails; abandoned-cart bridge untouched. **F3-48.4 DONE** — `AutomationRouter::
trigger_automation` now passes `ContactSyncMode::automation_force_opt_in()` instead of the
hard-coded `true` default, so welcome/first_order/abandoned_cart honour the mode's consent
posture (consent/checkout → never re-subscribe; legitimate interest → only with the advanced
toggle). **F3-48.5 DONE** — Settings/wizard UI: a "Contact sync mode" Card in `Step2Subscribers`
(3 radio-card presets + legitimate-interest warning Banner + `include_guests` checkbox +
preset-1-only force-opt-in toggle), wired end-to-end (wizard reducer actions →
`buildTabPayload`/`hydrate`/`settings-reducer` → `SettingsEndpoint::save_subscribers` validated +
`EnvDetector::saved_settings` boot). Merchants now pick the preset in the UI (no longer
option-only). **F3-48.6 DONE** — consent opt-in/opt-out propagation (WP → Smaily): a
`user_newsletter` meta-transition handler (consent mode, bound to `update_user_meta` +
`add_user_meta`, reads the pre-write old value) enqueues a separate `:consent` contact-sync row
— opt-in → `is_unsubscribed=0`, opt-out → `is_unsubscribed=1`; the routine data sync never sends
`is_unsubscribed` (so a profile edit can't resurrect a Smaily unsubscribe between reconciles).
Also fixed a **latent bug found here**: the `Flusher` dropped the top-level `language` on the live
contact-sync path (only the backfill ever sent it) — now forwarded into the Smaily row alongside
`is_unsubscribed`. Regression locks added. Remaining: Prike cutover (.7) + thorough end testing.
Supersedes the earlier ad-hoc SP-D/SP-E plan (the cron takeover + `is_unsubscribed` lock fold
into this engine). Builds on F3-47.

**Relationships:** F3-47 (the mode-independent language resolver this builds on); CC-1; the
coexistence map (`setup_completed` wizard gate); the legacy `Cron::smaily_sync_subscribers`
(the buggy mass-send this retires) + its unsubscribe-pull (becomes the reconciler).

### F3-49 — Browse events carry `smaily_visitor_token` (cold-start identity), NOT rec_id/email; browse attribution stays order-signal-driven

**Context:** the browse beacon (`rec-engine-client.ts` `enrich()`) sent per event ONLY `session_id`
— no `smaily_visitor_token`/`smaily_rec_id`/`smaily_ctx`/`customer_email` — although the cookies
hold them, the `/relay` whitelist (`BeaconEndpoint::EVENT_FIELDS`) accepts them, contract §6
identity-resolution + retroactive-binding reference them, and F3-27 pt1 assumed browse carries
identity. Net effect: every browse_event resolved to §6 path-4 (anonymous, session-only); the §6
retroactive-binding-via-browse never fired; the async order-attribution path-3 ("session_id →
browse_events *with a rec_id link*") was inert. Raised by Erkki (2026-07-01) questioning an
over-stated claim that a purchase "loses" rec attribution; the investigation logged it as an open
cross-team question rather than assume.

**Engine-team answer (2026-07-03):** browse does NOT feed attribution. Order-match hierarchy is
order `smaily_rec_id` → visitor_token → email-click → browse; the block-checkout stamping fix
(v3.2.0) means path-1 catches the same case more strongly than browse ever could. The
`direct`/`exact_later`/`indirect_*` classes come from the email click + order `smaily_rec_id`;
browse would at best yield the softest `assisted_view`, and only for an already-identified
customer. Guest-browse non-binding is an accepted v1 limitation — login-merge (§7, F3-27) is the
intended binding path.

**Decisions:**
1. **No browse-level attribution.** Browse attribution rides ORDER signals; `smaily_rec_id` /
   `smaily_ctx` / `customer_email` are deliberately NOT put on browse events (redundant +
   data-minimization). Enforced CLIENT-side (`enrich()` never adds them) — the `/relay` whitelist
   still lists them (a Shopify/other wrapper may send them), so the minimization is the client's.
2. **DO carry `smaily_visitor_token` on browse events** — opaque, low-PII, omit-on-empty (mirrors
   `session_id`; most organic visitors have no token). Value is NOT attribution but future
   **cold-start personalization** (e.g. category inference from browse before the first purchase):
   data accumulates now so a v1.1 feature doesn't start from zero. The engine binds the browse row
   to the customer via the token; ingest already accepts it (whitelist + `with_customer_match`
   sub-count).
3. **Profiling opt-out on the token / external_id path is ENGINE-side** (engine-confirmed,
   server-side enforced from 2026-07-03): an opted-out contact's browse event is never bound to a
   customer on any path (stays anonymous) and identity-merge is a no-op for it. The plugin's
   email-based `ProfilingConsent` gate stays the FIRST filter; the plugin can't map
   visitor_token→email locally (engine-issued), so the token-path opt-out is inherently the
   engine's responsibility, not a plugin blocker.
4. **Guest-browse non-binding + browse-session-only = accepted v1 limitation** (Q3), documented
   here + STATUS "Known deferred items".

**Rationale:** the money question (which rec drove which purchase) is order-attributed and
unaffected; the only thing browse could add is soft assisted-view, which the engine deprioritized.
Sending just the opaque token (not rec_id/email) captures the cold-start value at minimal PII cost,
within the existing consent model.

**Alternatives rejected:** wire rec_id + email onto browse (engine says redundant; data-min);
leave browse identity-blind entirely (forfeits free cold-start data the engine asked for); build
browse-based attribution (engine confirmed no value over order signals).

**Relationships:** F3-24 (browse-beacon architecture — server proxy + whitelist), F3-27
(identity-merge — the intended binding path; §6 retroactive-binding), F3-46 (server-side landing
capture — where ORDER attribution actually originates), the §6 identity-resolution flow, §14.2
("engine consumes browse post-MVP").

### F3-50 — Browse consent stays on the standard WP Consent API; CookieYes is a config fix + an admin advisory, NOT vendor code

**Context:** MiuMjau had browse-tracking on and a healthy connection but the engine got 0
`/api/v1/ingest/browse` requests. The beacon gates fail-closed on the WP Consent API
(`beacon-core.ts` `detectConsent()` sends only when `window.wp_has_consent(category) === true`).
Live probe on the storefront: `typeof window.wp_has_consent === 'undefined'` — no signal ⇒ gate
closed ⇒ 0 events, no error (LESSONS §2.15).

**First (wrong) fix — 3.3.1, reverted.** On the assumption "CookieYes doesn't support the WP
Consent API", 3.3.1 added a CookieYes-specific fallback that read the `cookieyes-consent` cookie
directly. Erkki challenged it on two grounds — (a) per-vendor consent code is a maintenance
treadmill we deliberately avoided by standardising on the WP Consent API, and (b) CookieYes's own
docs say it DOES integrate the WP Consent API. Both correct.

**Root cause (corrected).** CookieYes integrates the WP Consent API, but ONLY when the free
companion **"WP Consent API" plugin** (wordpress.org `wp-consent-api`) is installed + active — that
plugin is what defines `window.wp_has_consent` and the `wp_has_consent()` PHP function; CookieYes
registers consent INTO it (CookieYes `Advertisement` → WP Consent API `marketing`, matching the
beacon's default category). MiuMjau simply lacked the companion plugin. So the gap is a **missing
companion plugin (config), not a CookieYes incompatibility** — and the standard path works once
it's installed, with zero plugin code.

**Decisions:**
1. **Revert the 3.3.1 CookieYes cookie-parse.** Browse consent stays purely on the WP Consent API
   (+ the `consentOverride` JS hatch + fail-closed default). No per-vendor consent code in core.
2. **The line for future CMPs:** WP Consent API is the standard/default (0 per-vendor cost); a
   bespoke adapter is justified ONLY for a dominant CMP or a live client's actual CMP that will not
   adopt the API — NOT the long tail. CookieYes does adopt it, so it needs no adapter at all.
3. **Ship an admin advisory instead** (`NotificationManager::needs_consent_api_notice`): browse on
   + connected + `! function_exists('wp_has_consent')` → a dismissible `notice-warning` telling the
   merchant to install the free WP Consent API plugin. CMP-agnostic, standard-aligned, catches the
   silent-0-events trap for every future client without vendor code.
4. **MiuMjau fix = install the companion plugin** (wp-admin, no server file access — Erkki has
   none). A mu-plugin `consentOverride` unblock was ruled out for the same reason.

**Rationale:** the ecosystem is designed so ONE integration (WP Consent API) covers all compliant
CMPs; parsing a vendor's cookie both duplicates that and takes on its format churn. The advisory
moves the fix to configuration (install a plugin) rather than code we maintain.

**Alternatives rejected:** keep the CookieYes cookie-parse as a fallback (reintroduces the
maintenance debt the revert removes, and can mask the correct config); a merchant-configurable
consent-mapping UI (a larger epic — the long-tail answer if bespoke demand ever grows, not needed
now, YAGNI); tell CookieYes merchants nothing (leaves the silent-0-events trap).

**Relationships:** F3-24 (browse-beacon architecture — the fail-closed WP Consent API gate), F3-49
(the visitor_token this unblocks once browse fires), F3-30 (NotificationManager — the admin-notice
infra reused), LESSONS §2.15 (the assume-vs-live-probe scar, now with the deeper correction that
the standard already covered CookieYes).

### F3-51 — Automations config (T2): the engine is the authority — the plugin is a stateless proxy, no local copy, no duplicate validation

**Context:** the engine can enrol Smaily contacts into merchant-built automations at the right
moment (replenishment due, win-back, …); the plugin's role is CONFIGURATION only (contract
v1.1.0 §11–§13, synced 9ec2ff8). T2.1 is the PHP layer: `Client::automations_catalog()/
automations_config()/put_automations_config()` (+ `PATH_AUTOMATIONS_*` fallbacks) and the
admin REST proxy `AutomationsEndpoint` (GET catalog / GET config / PUT config). The React
settings UI is the next sub-PR (T2.2).

**Decisions:**
1. **The engine's GET is the source of truth — the plugin stores NOTHING.** No wp_options
   copy, no transient, no catalog cache: the UI re-reads via GET on every open. A local copy
   would drift against engine-side operator edits (`configured_via: "admin"`) and against
   catalog changes that ship with engine deploys (§11 says render dynamically — a new trigger
   must not need a plugin release).
2. **No PHP-side duplicate validation on PUT.** The proxy forwards `{configs}` as-is (only a
   minimal is-array check); the engine's Zod schema is the single validator and its **422 is
   passed through verbatim**. Meaning for the UI: §13 validation is ALL-OR-NOTHING — a 422
   means NOTHING was saved (not even the valid rows); the indexed D6-style `errors[]`
   (`{index?, trigger_key?, field, message}`, wrapper-level entries index-less with
   `field:"configs"`) binds each error to its row/field, and the fix is resubmitting the whole
   corrected selection. `ApiException` already carried `errors[]` (F3-18) — no extension needed.
3. **URLs via endpoints-map key + fallback constant, like every engine call.** Map keys
   `automations_catalog`/`automations_config`; fallbacks `PATH_AUTOMATIONS_CATALOG/_CONFIG`.
   The fallbacks are load-bearing for EVERY pre-v1.1.0 connection (a stored map never gains
   keys retroactively — the contract's "Map age" note), so the endpoint factory passes
   `RecEngineSettings::endpoints()` through (the ping factory doesn't need to).
4. **Engine-error mapping in the proxy:** engine 401 → 502 `api_key_rejected` (a clear
   "stored key invalid — reconnect" answer, distinct from WP-side 403 and from unreachable);
   422 → 422 passthrough (above); other 4xx/5xx/network → 502 with the engine's error code
   (same convention as `RecEngineEndpoint::ping`). The api_key never appears in any response.
5. **Fail-closed stays with the merchant:** the plugin must never send `enabled: true`
   without an explicit merchant action and the UI defaults `test_mode` on (§11) — T2.2 UI
   requirements recorded here so the PHP layer's as-is passthrough isn't mistaken for licence
   to auto-enable.

**Rationale:** one authority (engine) + one validator (engine Zod) means zero drift surface —
the exact class of bug (mock/local copy masking the live shape) that cost the most in Phase 3
(LESSONS §2.3/§2.7). The mock engine gained the three routes with strict §11–§13 validation in
the SAME pass as the contract sync, per the sync-is-not-code-complete rule.

**Alternatives rejected:** caching the catalog/config in wp_options (staleness + a second
source of truth; the GET is cheap and admin-only); PHP-side pre-validation for friendlier
errors (duplicate rulebook that drifts — the engine's indexed 422 is already field-precise);
POST with a custom verb param instead of PUT (the contract says PUT; `wp_remote_request`
carries a body on PUT fine, unit-pinned).

**Relationships:** F3-18 (ApiException preserves `errors[]` — reused), CC-1 (URL
single-source via map+constants), F3-28.6/LESSONS §2.9 (endpoints-map placeholder discipline
— no placeholders in these URLs, plain keys), LESSONS §2.7 (mock moved in the same sync).

### F3-52 — Automations config UI (T2.2): joint Save with split dirty state; upsell when unconnected; going live is a confirmed separate act

**Context:** T2.2 renders the F3-51 proxy as the "Engine-run recommendation automations"
sub-section UNDER the store-run WooCommerce automations (Step 3 / WooCommerce tab,
`EngineAutomationsSection`), catalog-driven per §11 (no hardcoded trigger keys — an
engine-deployed trigger appears without a plugin release; docs link from the catalog's
`docs` field; `_et`/`_en` copy picked by the admin locale via `<html lang>`, `recipe_et`
always shown). Design decisions locked by Erkki 2026-07-07.

**Decisions:**
1. **One Save button, TWO parallel requests, SPLIT dirty state.** The engine section joins
   the WooCommerce tab's sticky-footer Save (and the wizard Step-3 Continue): Save fires the
   existing `POST /settings` plus — when the engine slice is dirty — a `PUT` through the
   automations proxy, in parallel. The engine slice keeps its OWN dirty bit
   (`state.engineAutomations.dirty`, deliberately NOT `dirtyTabs.woocommerce`): on a partial
   failure (local POST ok, engine PUT failed) only the engine section stays dirty, its error
   renders inside the section, and Save stays enabled for the corrected resubmit — the
   merchant loses neither half. §13 all-or-nothing means a 422 keeps the WHOLE slice dirty.
   `saveEngineAutomations()` (state/engine-automations.ts) is the single orchestrator both
   save paths call, so Settings and wizard can't drift.
2. **Not connected → modest upsell, context-aware CTA.** In Settings the banner's CTA jumps
   to the Campaign Intelligence tab (hash routing); in the wizard the copy points to the
   NEXT step (connection happens in Step 4), and Step 4 shows a post-connect banner offering
   the way back to Step 3 (`WIZARD_GO_TO_STEP` — the existing navigation). A proxy 503 at
   fetch time renders the same upsell state.
3. **Going live is a separate, confirmed act (fail-closed §11).** `test_mode` defaults ON
   for a never-configured trigger; "Activate for real…" is its own button with a
   `window.confirm` naming the consequence — never the enable toggle. `enabled=true` only
   ever comes from the merchant's explicit toggle click.
4. **The engine's GET is the truth in the UI too.** The section fetches catalog+config on
   every open (unmount on tab switch, no cache); a dirty draft survives the re-fetch, a
   clean slice is replaced. Rows live in state in the EXACT §13 wire shape (snake_case,
   scar 3.5.3a) and the PUT sends every rendered row with all 8 fields — un-edited fields
   (today `daily_cap`) round-trip from GET unchanged (**superseded in part by CON-172**: the
   PUT leaves out `automation_map`, `test_mode` and `test_emails` unless the merchant changed
   them, and never sends `test_mode: false`), the §12 read-only pair is stripped at
   hydrate so it can't leak into the PUT. A config row absent from the catalog is neither
   rendered nor sent (PUT never deletes). Client-side pre-validation at the fields is a UX
   layer only; the engine's indexed 422 is the validator and binds back to rows by
   trigger_key/index (F3-51 rule 2 unchanged).

**Rationale:** one Save keeps the merchant's mental model ("this tab saves together") while
the split dirty bit + section-local errors make the two destinations' independent failure
modes visible instead of averaging them into one banner; the confirm-gated live switch keeps
the §11 fail-closed promise a UI invariant, not a convention.

**Alternatives rejected:** a separate Save button for the engine section (two buttons on one
tab reads as a bug; the partial-failure semantics give the same safety); folding engine dirty
into `dirtyTabs.woocommerce` (can't express "local saved, engine still dirty"); blocking the
local POST when engine pre-validation fails (would hold the store-run automations hostage to
an engine-side field error).

**Relationships:** F3-51 (the proxy + engine-is-authority rules this UI renders), F3-29
(Step-4 connect flow the upsell/back-banner integrates with), scar 3.5.3a (snake_case wire
types end-to-end), LESSONS §2.3 (mock strictness — component tests mock the api module, the
shapes come from the contract).

**Addendum (2026-07-07, T2.4 — Erkki's real-store test): language mode is STORE-GLOBAL;
a server row's `language_mode` is only a wire fact.** The display mode is derived ALWAYS
and ONLY from the store's structure (`deriveLanguageMode`: multilingual A/B → per_language,
else single) and applies uniformly to every row. The stored `language_mode` on a §12 config
row records how that row was last saved — it is never honoured as a display shape. (The bug:
a walk-saved `replenish_due` row with `language_mode='single'` rendered ONE dropdown on the
sandbox while its never-configured neighbours rendered the per-language table — two shapes
on one screen.) At hydrate, `convertAutomationMap` translates a stored map into the derived
mode: single `{id}` → per_language `{fallback: id}` (language fields start unpicked; the
workflow stays reachable and the row valid); per_language → single `{id: fallback}` (the
language split is meaningless on a single-language store; a map without a fallback converts
to `{}` and the merchant re-picks — validation flags it while enabled). The PUT always sends
the derived mode + the converted map, so the engine row converges to the store's shape on
the next save. Alternative rejected: honouring the server row's mode per row (what shipped
in 3.4.0) — it renders an inconsistent mixed UI and lets a stale wire fact override the
store's actual language structure.

### F3-53 — Abandoned-cart poison-row hardening + the legacy WP-Cron scheduler is removed for good (Prike fatal loop)

> **Note (PRO-1195, 2026-07-11):** the "rewrite is a separate decision"
> deferral is now resolved — the legacy abandoned-cart pass is retired and
> the poison-row guards + Throwable backstop carry over into the drain
> (`LegacyCartDrain`), the sweeper and the CartFlusher. Decisions 2–3 here
> (no legacy scheduler, uninvocable mass-send) stand unchanged.

**Context:** Prike (2026-07-08) installed the new module over the old one (no in-place
upgrade). From minutes after their setup wizard: a PHP 8 fatal (`Cannot access offset of
type string on string`) on every 15-minute `smly_plus_abandoned_cart` tick — old-writer
`cart_content` rows deserialize to an array of bare STRINGS, and the legacy
`prepare_products_data()` read `$cart_item['product_id']` unguarded. The failing cart
stayed `mail_sent NULL` (retried forever) and the fatal aborted the whole pass (F3-37's
per-cart `continue` covered API errors, not Throwables). Separately, the legacy WP-Cron
events were alive in their cron option: `Lifecycle::activate()` and `activated_plugin`
(`check_for_dependency`, any WooCommerce re-activation) re-scheduled them AFTER
WPCronAuditor's one-time activation clear — and `Cron::smaily_sync_subscribers` was still
`add_action`-registered, so the surviving daily event ran the F3-47 language-clobber
mass-send that F3-48.3 had declared "orphaned, dead, harmless."

**Decisions:**
1. **Poison rows are terminal-marked, never eternally retried.** Non-array
   `cart_content` → log + `update_mail_sent_status` + continue. Non-array / keyless
   cart ITEMS are skipped item-level (the cart itself still sends). A per-cart
   `try/catch (Throwable)` backstop terminal-marks a throwing cart — a data-shape
   throw is deterministic and would recur every tick. Observable in the log, never
   a silent infinite loop (LESSONS §2.11 spirit).
2. **The legacy WP-Cron scheduler is deleted, not just its events cleared.**
   `Lifecycle::set_scheduled_actions()` and both call sites removed; scheduling is
   owned by the AS `smly_plus_*` recurring actions. `deactivate()`'s clears stay as
   residue defense. A version upgrade heals an already-polluted site
   (`maybe_run_upgrade → Activation::run → WPCronAuditor` clear) and nothing re-arms.
3. **The legacy subscriber mass-send is made UNINVOCABLE.** The
   `add_action('smaily_connect_cron_sync_subscribers', …)` registration is removed
   (method body stays for the upstream diff). F3-48.3's intent becomes structural: no
   scheduler event, stray or future, can fire the cron-unsafe language path again.

**Rationale:** every layer that "should never happen" happened at once on a real client;
each fix removes a whole class (untrusted persisted shape, poison-pill pass abortion,
resurrectable legacy scheduler) rather than the single symptom.

**Alternatives rejected:** rewriting abandoned-cart onto the new namespaced pipeline now
(bigger scope; hardening makes the legacy path safe and the bridge keeps business logic
unchanged — a rewrite is a separate decision); leaving a throwing cart `mail_sent NULL`
for retry (deterministic error ⇒ infinite 15-min loop, the exact bug); keeping
`set_scheduled_actions` as a no-op shell (dead code invites re-wiring; the deactivate
clears document the hook names already).

**Relationships:** F3-37 (backlog guard + per-cart API-error handling this extends),
F3-47/F3-48.3 (the language clobber this permanently de-fangs), sub-PR 5.D /
WPCronAuditor (the migration whose one-time clear the re-arm defeated), LESSONS §2.18.

**Addendum (2026-07-08, same day): the abandoned-cart `language` field routes through
ContactLanguageResolver.** Reviewing the pass for the fix above surfaced the same F3-47
class ON THIS PATH: `prepare_user_data()`'s language case called the legacy
`Helper::get_user_language_code()`, whose fallback is the context-dependent
`get_current_language_code()` — in this cron/AS pass that resolved '' (or the wrong
context), and Smaily treats `language: ''` as "wipe the contact's stored language"
(smaller scale than F3-47 — only abandoned-cart contacts missing per-user meta, but the
same wipe/clobber, every 15-minute tick). Now: `ContactLanguageResolver::for_user()`,
omit the key when it returns '' (F3-47 rule 2). This is the interim fix; the full
abandoned-cart rewrite onto the new namespaced pipeline is a separate future decision.

### F3-54 — Abandoned-cart status option: one normalized shape, router-first dispatch (the REAL Prike fatal)

> **Note (PRO-1195, 2026-07-11):** the legacy email pass that hosted the
> router-first dispatch is retired; the normalized option read, the
> router-first order and the preserved `autoresponder_id` fallback all carry
> over into the new pipeline (`CartFlusher`). Decision 1 and 3 stand as-is.

**Context:** Martin's (Prike dev) correction to the F3-53 diagnosis: the PHP 8 fatal was at
the EMPTY-OPTION GUARD (`$status['enabled']`, cron.class.php:166), not in the cart-item
loop — and turning the feature off in wp-admin didn't stop it. Root cause is OUR seam:
`SettingsEndpoint::save_woocommerce()` wrote `smaily_connect_abandoned_cart_status` as a
BARE BOOLEAN (WP stores `'1'`/`''`), while three consumers offset into it as an ARRAY
(the legacy email pass, `Options::get_woocommerce_settings_from_db()`, and — inverted —
`EnvDetector`'s `(bool)` cast, which read a DISABLED array as enabled). A string offset
with a string key is a PHP 8 TypeError (repro'd: both `'1'['enabled']` and `''['enabled']`
throw "Cannot access offset of type string on string"). Toggling off just wrote the other
string. The old guard test never caught it because it seeded the option ITSELF in the
array shape — the fixture's shape, not the real writer's. The new save also DESTROYED the
legacy `autoresponder_id`, and no producer feeds `automation.abandoned_cart` — so the
legacy email pass is the only abandoned-cart sender, reading a workflow id the new UI no
longer maintains.

**Decisions:**
1. **One normalized read path.** `Options::abandoned_cart_status()` (+ pure
   `normalize_abandoned_cart_status()`) accepts array, bare-boolean-string, and garbage,
   always returning `{enabled: bool, autoresponder_id: int}`. Every consumer (cron pass,
   get_woocommerce_settings_from_db, EnvDetector hydrate) reads through it — never a raw
   `get_option` + offset. Heals already-corrupted stores (Prike) with no manual step.
2. **Router-first dispatch in the legacy email pass.** The pass now tries
   `AutomationRouter::trigger_automation('abandoned_cart', …)` first — the wizard's
   automation-mapping row is the workflow source on new-path stores (multilingual modes,
   the F3-48 force_opt_in policy, F3-44 exchange capture come free; the router docblock
   always claimed this trigger). `ApiException` = transient → cart stays unmarked for
   retry (same semantics as the legacy error-array path). **Fallback:** no mapping row +
   a non-zero legacy `autoresponder_id` → the legacy client path, unchanged — zero
   regression for upgraded-but-unwizarded stores. Enabled with NEITHER source = config
   gap: carts stay pending (they send once the merchant maps a workflow; the backlog
   guard bounds the pile), logged once per pass.
3. **The writer produces the array shape and PRESERVES `autoresponder_id`** — it is the
   no-mapping fallback; destroying it (what 3.4.x did) silently killed upgraded stores'
   abandoned cart even where the shape didn't fatal.

**Rationale:** normalize-at-the-reader alone would have silently disabled the feature on
every new-path store (boolean shape carries no workflow id); router-first makes the
mapping table the id source so the feature actually works post-wizard.

**Alternatives rejected:** keeping the boolean option and porting all consumers to it
(loses the fallback id upgraded stores still need); building the
`automation.abandoned_cart` queue producer now (the right end-state, but a bigger change
than a crash-fix release should carry — folded into the BACKLOG rewrite item).

**Relationships:** F3-53 (the incident; the poison-row hardening stays as defense in
depth), F3-48.4 (force_opt_in policy now applied to abandoned cart via the router),
F3-44 (router sends are exchange-captured), LESSONS §2.19, the BACKLOG abandoned-cart
rewrite item (the queue-producer end-state).

### F3-55 — Backfill progress: users WALKED and contacts SYNCED are different numbers with different labels

**Context:** Prike (2026-07-08): "contact sync shows 30k contacts going to Smaily, we have
16k opt-ins." The wire was correct — the F3-48 audience filter POSTs only the mode's
audience — but `total_count` = `count_users()` (every WP user), `processed_count` counts
rows WALKED, and the UI labelled that walk count "contacts synced"
(`Step2Subscribers`, `Step6Done`). On a consent-mode store the label reads as a consent
violation.

**Decisions:**
1. **Two numbers, both shown, each with its own noun.** The walk (`processed/total`)
   keeps driving percent + ETA — it is monotonic and always completes, where an
   audience-based denominator would freeze through opted-out ID ranges and drift when
   users opt in/out mid-run. A new cumulative `synced_count` (migration 008) counts
   AUDIENCE members handled (POSTed + already-fresh); it is the ONLY number the UI may
   label "contacts synced". Copy: running "Checked X of Y users — Z contacts synced",
   done "Done — Z contacts synced (X users checked)".
2. **The audience definition has one home.** `ContactAudience::count_audience()` (the
   SQL count) lives next to `should_sync_user()` (the per-user predicate) and an
   integration test asserts they agree in every mode — two implementations of one
   definition must not drift (CC-9 spirit).
3. **The estimate is shown BEFORE the run** ("about N of them will be synced to Smaily
   as contacts"), only when the mode actually narrows the audience, and is computed
   only on non-running status polls (no usermeta COUNT per 2-second tick).
4. Engine backfills (products/customers/orders) are untouched — they enqueue everything
   they walk and already show engine-confirmed `sent` (3.10.0); `synced_count` stays 0
   for them and their UI ignores it.

**Rationale:** a count a merchant sees must be denominated in the unit its label claims;
"walked" sold as "synced" made a working consent feature look broken.

**Alternatives rejected:** setting `total_count` to the audience size (percent/ETA freeze
on skip-heavy stretches, completion drift when consent changes mid-run); relabeling the
existing number without adding `synced` (hides the number the merchant actually wants).

**Relationships:** F3-48 (the audience filter whose correctness this makes visible),
3.10.0 engine-confirmed counts (the same walked-vs-confirmed distinction for engine
jobs), migration 008.

### PRO-1224 — Product `sku` is ALWAYS `woo-<id>` (platform id), never the merchant SKU; catalog rows carry `tags.product_id`

**Context (2026-07-10):** the engine sharpened the contract's identity rule
(§3, v1.3.0): the ingest `sku` is a **join/identity key, not a human SKU**. On
Shopify (PRO-1223) the plugin's "fall back to the merchant SKU field" collapsed
Urban Green's catalog 605→330 rows — distinct products sharing a blank/reused/
garbage merchant SKU (`"63.00"`, `"12"`, an EAN) landed on one `(tenant, sku)`
key and silently overwrote each other. Woo had the same defect. The engine is
adding fail-loud namespace validation that rejects off-scheme keys.

**Decision:** `Support\SkuResolver::resolve()` ALWAYS emits `woo-<canonical_id>`
(variation id for a variable product, product id for a simple one), prefix
`woo-`, **never** the merchant WC SKU field — not even as a fallback. This
REVERSES F3-36's "real SKU when set, else `wc-{id}`" (prefix and the merchant-SKU
branch both gone); the resolver *pattern* — one chokepoint for catalog + order +
browse, translation canonicalization (CC.2), the never-drop deleted-line fallback
now `woo-oi-<item_id>` (F3-43) — is unchanged. Additionally, every catalog row
now carries `tags.product_id` = the RAW (un-prefixed) canonical PARENT product id
(`SkuResolver::product_group_id()`): the cross-variant grouping key (PRO-1227) and
the product-level removal key (`catalog/remove` §3b, PRO-1230). The raw platform
id continues to ride in `external_id`.

**Rationale:** the merchant SKU is optional/blank/reused on real stores; keying on
it destroys history. The platform id is stable, unique, and namespaced so `woo-`
and `shp-` never cross-join. `tags.product_id` is RAW (not `woo-`-prefixed) for
deliberate parity with Shopify Connect (which ships `tags.product_id = product.id`,
the raw legacyResourceId) and the §3b contract example (`product_ids: ["7620134"]`)
— caught by reading the shipped Shopify code + contract, NOT trusting PRO-1230's
looser "`woo-<product_id>`" phrasing (LESSONS). The merchant SKU is dropped
ENTIRELY (engine answer PRO-1225, 2026-07-10): the engine consumes it nowhere;
if ever needed it goes in `tags.merchant_sku`, never `external_id` (that field is
the platform variant id + drives collision detection) or `sku`.

**Alternatives rejected:** a tenant-level "key mode" setting (merchant-SKU vs
platform-id) — more code, and there is no case where keying on the merchant SKU is
correct; emitting the merchant SKU in `external_id` for display — the engine
surfaces it nowhere, so it is wire + storage for no consumer (data-minimization).

**Migration:** UPSERT-only means old `wc-<id>`/merchant-SKU rows are NOT
auto-removed — the new `woo-<id>` keys create fresh rows and the old ones linger.
Orphan removal is a one-time manual purge on the engine side, coordinated per
already-synced store (contract §3 "changing the SKU scheme"). The pilot is
SKU-less, so every key changes `wc-<id>`→`woo-<id>` — it needs the purge + a full
re-backfill before/at the flip.

**Relationships:** supersedes F3-36 (the pattern lives on); contract v1.3.0 sync
(commit `a5c3ea6`); PRO-1223 (engine fail-loud namespace validation), PRO-1225
(merchant-SKU/external_id engine answer), PRO-1227 (engine groups by
`tags.product_id`), PRO-1230 (hard-delete → `catalog/remove` §3b, consumes
`tags.product_id`); Shopify PRO-1226 (parity).

### PRO-1230 — Hard-deleted parent product → §3b `catalog/remove` (product-level tombstone); trash and variation deletes keep the soft path

**Context (2026-07-10):** contract v1.3.0 added `POST /api/v1/ingest/catalog/remove`
(§3b): a soft tombstone — `in_stock=false` + `recommendable=false` on every catalog
row whose `tags.product_id` matches; rows are kept (learning corpus), never
hard-deleted. This is the designed path for a platform HARD delete, where the
product's variants/SKUs are no longer enumerable. Until now a permanent delete only
got the F3-40 in_stock=false upsert (captured at before_delete_post) — the product
could still linger recommendable-adjacent, and F3-40 explicitly named the hard-delete
gap as accepted.

**Decision:** `before_delete_post` now routes to `CatalogHookHandler::
on_hard_delete_product` (Bootstrap rebind; `wp_trash_post` stays on the F3-40 path
untouched), which routes by post type:
- **PARENT product** (incl. a purge-from-trash — that also fires before_delete_post):
  ONE `catalog.remove` queue row whose payload `product_id` is `SkuResolver::
  product_group_id()` — the RAW un-prefixed CANONICAL parent id, byte-identical to
  the `tags.product_id` the catalog sync stamps (engine confirmed 2026-07-10:
  removal matches the exact string stored in `catalog.tags.product_id`; the issue's
  original `woo-<product_id>` wording was an error). The per-SKU `catalog.delete`
  rows are NOT also enqueued: §3b is strictly stronger, and an in_stock=false UPSERT
  racing the tombstone across two independent flush cycles is avoidable wire noise.
  The handler also PRE-CLAIMS the per-request `catalog.delete` dedupe slots of the
  product's variations — WC cascade-deletes them right after the parent, each firing
  before_delete_post; without the pre-claim each would enqueue a redundant soft
  removal.
- **Single VARIATION** (parent lives on): keeps the existing per-SKU soft path
  (`on_delete_product` → in_stock=false). §3b is PRODUCT-level — firing it for one
  variation would wrongly tombstone all surviving siblings.
- **TRANSLATION of a surviving canonical**: re-sync the canonical (P4), same as trash.
- **auto-draft**: skipped (the daily GC burst was never ingested; each §3b call would
  be a not_found round-trip for nothing). Other never-ingested statuses may still
  fire a removal — idempotent, `not_found` is a contract-defined success.

**Plumbing:** new event type `catalog.remove` through the shared IngestQueue, drained
ONLY by the new `CatalogRemoveFlusher` (own AS hook `smly_rec_flush_catalog_remove` /
group, 60s recurring tick; IngestFlusher's catalog.upsert/delete scoping is untouched).
§3b is NOT D6 — the response is `{ok, removed_products, rows_tombstoned, not_found}`
with no per-item errors[] — so `AbstractD6Flusher` grew a protected `apply_response()`
seam (default = the D6 split); the remove flusher overrides it to mark every batched
row SENT on 2xx, storing the per-row outcome (`removed` / `not_found`) in the F3-44
exchange. HTTP failures inherit the shared terminal-4xx / transient-retry policy; a
keyless row is an observable terminal skip (LESSONS §2.11). `Client::catalog_remove()`
resolves `endpoints[ingest_catalog_remove]` with fallback
`PATH_INGEST_CATALOG_REMOVE` — the v1.3.0 endpoints map does not advertise the key, so
the fallback serves every current connection ("Map age", contract §1). The mock engine
gained the §3b route in the same pass (CC-8): wrapper validation (1..1000, 400 on
malformed) + exact-string matching against the `tags.product_id` values it ingested.

**Rationale for enqueue-not-inline:** hooks must never block on HTTP (established
architecture); the queue gives durable retry + Event Log observability. Removal is
best-effort by contract ("the periodic full re-sync is the reconciler"), so a lost
fast-path event self-heals.

**Alternatives rejected:** (a) sending BOTH §3b and the per-SKU in_stock=false rows on
hard-delete — redundant, plus the cross-flusher ordering hazard above; (b) firing §3b
for a variation delete with the parent id — tombstones surviving siblings; (c) a
separate queue table — the shared queue's event-type scoping already isolates
flushers.

**Migration note:** §3b matches on `tags.product_id`, which rows synced BEFORE
PRO-1224 don't carry — those return `not_found` until the coordinated purge + full
re-backfill (the PRO-1224 migration) has run. Acceptable: same stores, same window.

**Relationships:** PRO-1224 (`tags.product_id` is the removal key; SkuResolver::
product_group_id), PRO-1229/PRO-1228 (contract v1.3.0 sync `a5c3ea6`), F3-40 (trash
soft path unchanged; its "hard-delete gap accepted" limit is now closed), F3-44
(store_exchange per row), F3-18/N-7 (the D6 base this deliberately deviates from,
via the apply_response seam).

### PRO-1241 — All order money fields are GROSS (tax-inclusive), per contract v1.4.0 §5

**Context:** engine-side read-only verification on MiuMjau (PRO-1202) found the
Woo plugin internally inconsistent within a single order: `total_amount` was the
gross grand total (`WC_Order::get_total()`) while `items[].line_total` used
`$item->get_total()` — which in WooCommerce is **NET (ex-tax)**. Median
`total_amount / Σ line_total` = 1.310; median `unit_price / catalog.price` =
0.806 ≈ 1/1.24 (Estonian VAT) — per-SKU revenue in Insights understated ~24% vs
the order-total revenue on the same page. Contract v1.4.0 (§5 "Amount
semantics", engine `2dec424`, synced `434ffee`) standardizes ALL money fields on
the orders endpoint as **gross/tax-inclusive** — what the customer paid; Shopify
and Magento already conform.

**Decision:** `OrderPayloadBuilder` (the single money chokepoint — live hook,
retry flusher and order backfill all build through it at send time) serializes:
- `items[].line_total` = `get_total() + get_total_tax()` (charged amount incl.
  the line's tax share, after line discounts), rounded to 4 decimals;
- `items[].unit_price` = the same gross line basis ÷ qty (NO LONGER the
  pre-discount `subtotal / qty` — §5 defines unit_price on the post-discount
  gross basis);
- `items[].discount_amount` = `(subtotal + subtotal_tax) − (total + total_tax)`
  (the gross delta), omitted when zero;
- order `discount_amount` = `get_total_discount( false )` (tax-inclusive; the
  parameterless default is ex-tax);
- `total_amount` stays `get_total()` — it was already gross (incl. shipping).
No wire-SHAPE change (same keys); values change basis. Sender invariant
`Σ items[].line_total + shipping ≈ total_amount` is pinned by unit tests
(taxed multi-line + discounted + zero-tax + rounding edge) and an integration
test driving the REAL WC tax engine (24% VAT, coupon, taxed shipping). The mock
deliberately does NOT reject on the tax basis — the live engine doesn't either
(the invariant is an engine-side monitoring signal, not a 4xx); pinning lives in
the payload assertions + the live-walk.

**Rationale:** "gross = what the customer paid" is the only basis consistent
with `total_amount`'s de-facto meaning across all three platforms, and the only
one that makes per-SKU revenue sum to order revenue on the same report.

**Alternatives:** (a) keep net lines and have the engine gross them up —
rejected: the engine stores amounts as sent and never recomputes tax (§5);
(b) send both net and gross — rejected: no consumer for net, wire bloat.

**Migration:** already-ingested MiuMjau orders keep the net basis until the
one-time historical re-sync — engine-coordinated, riding the PRO-1233 window
(~2026-07-14); re-ingest fully replaces line items (§5 idempotency), so the
backfill self-corrects rows. NOT part of the plugin change.

**Supersedes** the amount serialization shipped with F3-22/W5 (net
`get_total()` lines, pre-discount `subtotal/qty` unit_price, ex-tax
discounts). Status mapping and everything else in F3-22 stand.

**Relationships:** F3-22 (orders milestone — amounts part superseded), F3-43
(deleted-line snapshot totals now also gross via the same accessors), CC-8
(contract sync `434ffee`), LESSONS §2.3 (a formatted-field basis is exactly the
mock-vs-live class the live-walk must cover).

### PRO-1195 — Abandoned cart rewritten onto the namespaced pipeline; the legacy pass is retired (design approved by Erkki 2026-07-11)

**Context:** the legacy 1.x abandoned-cart path stored `serialize(get_cart())`
(whole WC objects — the exact F3-53 poison class), tracked only logged-in
users, and had no Event Log observability. F3-53/F3-54 hardened it during the
Prike incident but explicitly deferred the rewrite ("a separate decision").
This is that decision.

**Decision — the pipeline (mirrors the customers-domain shape):**
`CartHookHandler` (WC cart hooks) → `smly_plus_cart_session` tracker
(migration 009; one row per WC SESSION — cart_token = the session customer id,
so GUESTS are tracked; own scalar shape `[{product_id, variation_id,
quantity}]`, never a serialized object) → `CartAbandonmentSweeper` on the
EXISTING `smly_plus_abandoned_cart` AS 15-min tick (same option-driven cutoff
`smaily_connect_abandoned_cart_cutoff` + the F3-37 backlog guard, same filter
name) → ONE `automation.abandoned_cart` event in the Smaily EventQueue →
`CartFlusher` on its own AS action (`smly_plus_flush_cart_events`, 60 s),
event-type-scoped both ways (`EventQueue::pending()` grew only/exclude type
args; the main Flusher excludes the cart type). Dispatch keeps the F3-54
order: AutomationRouter first (wizard mapping, multilingual, force_opt_in),
fallback the legacy option's `autoresponder_id` with `force_opt_in=false`;
neither source = terminal skip with an Event Log "skipped" marker. Every row
stores its F3-44 exchange. Language: `ContactLanguageResolver` only —
`for_user`, or the new `for_guest()` (default-tier, clamped) for guests;
omit-on-empty. Wire fields keep exact legacy parity (`is_abandoned_cart`,
`store`, names, the prefilled `product_<field>_1..10` matrix +
`over_10_products`) — merchants' existing autoresponder templates keep
rendering unchanged.

**Guest carts (new capability):** a cart syncs only once an email identity is
known — the logged-in user, a session-persisted billing email, or a
checkout-entered email (classic `woocommerce_checkout_update_order_review`
POST / Store API `cart_update_customer_from_request`). No browse/visitor-token
identity in this pass (deliberate). Email-less rows are tracked but expire
under the backlog guard; a login that migrates the cart to a new session token
deletes same-email guest remnants (no double reminder).

**Upgrade continuity (definition of done):** zero reconfiguration — the new
code reads the SAME options (status array via the F3-54 normalized read,
cutoff, fields); zero lost carts — `Migration\LegacyCartDrain` runs once from
`Activation::run` (option stamp `smly_plus_cart_legacy_drained`), copying
every `mail_sent IS NULL` legacy row into the tracker with its ORIGINAL
`cart_updated` (recent carts remind, stale ones expire — the F3-37 semantics
the legacy pass would have applied). The drain is READ-ONLY on the legacy
table, treats `cart_content` as untrusted wire input (F3-53 guards + per-row
Throwable backstop) and schedules NOTHING (the F3-53 re-arm scar). The legacy
table is NOT dropped (safe rollback; schema removal is a later one-way door).

**Retirement:** the legacy `Cart` tracker and the Cron abandoned-cart
add_actions are deregistered (methods stay for the upstream diff) — F3-53
discipline: a stray surviving legacy WP-Cron event must find nothing to fire
(it would double-remind against the new pipeline). Bootstrap's
`on_abandoned_cart_tick` no longer bridges to the legacy hook names.
`AbandonedCartGuardTest` (which drove the retired pass) is replaced by
`CartPipelineTest` + `LegacyCartDrainTest` + the CartFlusher/Sweeper unit
suites — every pinned bug class (backlog guard, poison rows, per-cart
continue, the F3-54 writer↔reader seam) is re-pinned against the NEW code.

**Gates:** `setup_completed` (contact-path rule — dispatch needs wizard
credentials; tracking is additionally gated on it so an un-wizarded store
collects no cart PII) AND the merchant's abandoned-cart toggle. Housekeeping
(expiry/prune, order-completion clears) runs ungated.

**Deliberate deltas from legacy behavior (recorded, not user-visible-parity
breaks):** (1) enabled-but-unconfigured carts terminal-skip observably in the
Event Log instead of silently retrying until the age window (consistent with
the pipeline's no-workflow semantics; the config gap is logged once per
flush); (2) a deterministic non-101 Smaily body code on the fallback path is
terminal `failed` (Event Log-retryable) instead of an eternal 15-min retry;
(3) a truly-never-wizarded store's carts no longer send (the F3-54 legacy
fallback kept them working) — accepted per the approved design's
setup_completed gate; all real stores are wizard-based.

**Alternatives rejected:** per-cart AS single actions for abandonment
detection (an unschedule/reschedule per cart update on a hot path; the 15-min
sweep matches legacy granularity); keying the tracker by user/email (loses
guest carts — the whole point); draining legacy rows into the queue directly
(skips cutoff/backlog semantics); dropping the legacy table (one-way door,
blocks rollback).

**Relationships:** supersedes F3-53's "harden, don't rewrite" stance (the
hardening ideas carry over as drain/sweeper/flusher guards); F3-54 (normalized
option read + router-first order + preserved autoresponder_id all carried
over; the legacy email pass it patched is retired); F3-37 (backlog guard —
same filter, now in the sweeper); F3-44 (exchange capture); F3-47 (resolver
language, `for_guest` added); Linear PRO-1195.

**Addendum — PRO-1680 (2026-08-04): product details are ALWAYS sent; the
field selection no longer governs them.** The "upgrade continuity" rule above
had `CartPayloadBuilder` read the product slots out of the same
`smaily_connect_abandoned_cart_fields` option as the address fields. Every
`product_*` key in that option defaults to FALSE and **no UI writes the option
at all** (`Options::get_settings()` exposes it as `cart_options`, nothing
consumes that; the React Settings/wizard never posts it), so on a fresh
install the reminder went out with the whole `product_<field>_1..10` matrix
empty — an abandoned-cart email with no cart in it. Only a store carrying a
value forward from a version that HAD the selector sent anything.
**Owner decision (Erkki):** product details are always sent, with no
merchant-facing choice — so `product_fields()` now fills every
`PRODUCT_KEYS` entry unconditionally and never reads `$sync_fields`; a stored
selection from an older version is ignored rather than migrated. The address
fields (`store`, `language`, `first_name`, `last_name`) keep reading the
option — untouched, out of scope. Adding a selector UI was explicitly rejected
(it is a template concern: the Smaily template decides what to RENDER, the
wire always carries everything). This aligns the cart builder with
`TransactionalPayloadBuilder`, which already sent its whole matrix
unconditionally. **The full-matrix send is load-bearing, not cosmetic:** the
Smaily contact keeps whatever the last send wrote, so writing all 10 slots —
unused ones as `''` — is what clears the PREVIOUS cart's details from the
contact. Empty slots must therefore stay ON the wire; "don't show empty rows"
is the template's job. Demonstrated in `CartPipelineTest` against the real
pipeline (two carts for one shopper; the earlier cart's products appear
nowhere in the second reminder) — confirmed to fail with the fix reverted.
Linear PRO-1680.

**Addendum — PRO-1729 (2026-08-04): the NAMES are always sent too, but
OMITTED when unknown.** The same never-written selection also gated
`first_name`/`last_name`, whose keys likewise default to FALSE — so on a fresh
install the reminder carried no name either, and a Smaily template's
first-name merge tag rendered nothing. **Owner decision (Erkki): the same rule
as the products** — the names always ride the reminder, with no merchant-facing
choice, and a stored selection from an older version is ignored rather than
migrated. **The one deliberate difference from PRO-1680:** a `product_*` slot
is a CART field and is sent EMPTY on purpose (overwriting all ten is what
clears the previous cart from the contact), whereas the names are CONTACT
fields, where the F3-47 omit rule governs — an ABSENT field leaves the Smaily
contact's value intact, an EMPTY one WIPES it. So a name we don't know is
omitted, never sent as `''`: a nameless shopper's reminder must not erase a
name the contact already carries (one the contact sync put there, say). The
source is unchanged — the WP profile name for a known user, else the
checkout-captured `first_name`/`last_name` columns on the tracker row (the
guest path; the legacy pass had registered users only, so this is strictly
more than legacy ever sent). `store`/`language` keep reading the option:
unlike the names they default to TRUE, so they are neither unreachable nor
broken on a fresh install — out of scope, untouched. Demonstrated in
`CartPipelineTest` against the real pipeline with the transport faked and NO
stored selection (a named shopper's reminder carries the name; a nameless
one's omits both fields; a guest's checkout-typed name rides too) — the send
cases confirmed to fail with the fix reverted. Linear PRO-1729.

### PRO-1194 (sign-off) — Privacy-policy template: legal entity, URL, lawful-basis framing confirmed

**Context:** the merchant privacy-policy template in `docs/DATA_MODEL_GDPR.md`
(added PRO-1194, drafted from verified plugin behavior) shipped with three
open items blocking sign-off: the Smaily legal-entity name, the Smaily
privacy-policy URL, and confirmation of the drafted lawful-basis framing.

**Decision (Erkki, 2026-07-14):** entity = **Sendsmaily OÜ**; URL =
**https://connect.smaily.com/privacy** (a separate cross-team issue, PRO-1406,
is making this URL platform-agnostic — it currently reads Shopify-specific —
but the URL itself is stable, so the template does not wait on that rework);
lawful-basis framing = **confirmed as drafted**, legitimate interest
(Art 6(1)(f) GDPR) for profiling/personalisation with the Art 21 right to
object implemented as the opt-out (My Account toggle + engine-side
enforcement). The merchant-legal-review caveat is **not** removed by this
sign-off — every merchant must still have their own counsel review the
adapted text for their store, including documenting a legitimate-interest
balancing test.

**Rationale:** these were the only items an engineering decision couldn't
resolve alone (a real legal-entity name, a real URL, and a lawful-basis
choice all require the business owner, not an inference). With them
resolved, the template is no longer a draft and can be ported to the
merchant-facing docs site.

**Relationships:** finalizes the PRO-1194 draft (see `docs/DATA_MODEL_GDPR.md`
"Merchant privacy-policy template"); the retention-period item of the same
placeholder list was already resolved 2026-07-12 (engine team answer). Ported
to `docs/site/index.html` (EN+ET) in the same commit as this entry.

### PRO-1388 — `smaily_vt` capture-timing race: server-side capture existed (F3-46); browser-side capture made consent-independent too (2026-07-17 update)

**Context:** the engine team flagged (PRO-1382, prod-verified against
MiuMjau) that `beacon-core.ts`'s `init()`/`captureUrlParams()` is
client-side and runs exactly once, gated on marketing consent: a visitor who
decides the cookie-consent banner on a page AFTER the `?smaily_vt=...`
landing loses the URL param, so the visitor-token cookie never gets written
and the browse events eventually sent (once consent is granted) never carry
`smaily_visitor_token`. Reported symptom: MiuMjau, 373 email clicks → 7
identified customers.

**Decision (Erkki, 2026-07-17):** capture `smaily_vt` server-side, in the
existing consent-independent attribution path
(`Integrations\WooCommerce\LandingCapture`), not client-side. Rejected the
engine team's proposed sessionStorage-stash alternative — still client-side,
so it still loses a visitor who navigates before consenting; a client-side
mechanism cannot close a client-side race.

**Finding (code audit before implementing, PRO-1388):** `LandingCapture`
already captures `smaily_vt` → the `smaily_rec_uid` cookie (name/TTL from
the same engine-config keys, `tracking_cookie_name`/`cookie_ttl_days`,
`StorefrontBeacon::beacon_config()` uses for the JS `cookieNames.visitor`/
`cookieTtlDays.visitor`) as of F3-46 (`211395a`, 2026-06-26, shipped in
v3.1.0+) — on `template_redirect`, gated only on `is_connected()` +
`smaily_connect_capture_attribution`, never on consent.
`RecEngineClient.enrich()` reads whatever value sits in that cookie at
`track()`-time, independent of whether/when `captureUrlParams()` ran — so
once `LandingCapture` has written it on the landing request, a consent grant
on any later page still produces browse events carrying
`smaily_visitor_token`. This exact scenario (cookie present via a
server-side write, not via `captureUrlParams()`) is already asserted by
`LandingCaptureTest::test_resolve_captures_a_valid_visitor_token` /
`test_captures_full_link_into_config_named_cookies` (unit + integration) and
`rec-engine-client.test.ts`'s `'carries smaily_visitor_token from the
visitor cookie when present'`. **No plugin code change was required** —
Erkki's decision was already implemented as part of F3-46's broader
attribution capture, before this specific race had a name.

**Open question RESOLVED 2026-07-17:** why MiuMjau's measured 373→7
conversion stayed low despite the fix being live since v3.1.0. Of the two
possibilities named in the original audit, (b) is confirmed: a live probe of
a `?smaily_vt=…` landing on MiuMjau returned no `Set-Cookie` at all — the
store serves that page from a full-page cache, so `template_redirect` (and
`LandingCapture`) never ran on the request. See the decision below.

**JS side originally left unchanged, then revised same-day:** at first
`captureUrlParams()` in `beacon-core.ts` / `rec-engine-client.ts` was kept as
a harmless duplicate best-effort capture, gated on consent like the rest of
the beacon. Live-probing the open question above (why MiuMjau's 373→7 stayed
low despite the server-side fix being live since v3.1.0) found the answer:
**MiuMjau serves storefront pages from a full-page cache**, so on most
landing hits PHP never runs at all — `template_redirect` doesn't fire,
`LandingCapture` never executes, and the consent-gated JS capture was the
only thing that could still see the URL param, but it was waiting on a
consent decision the visitor might make on a different page (or never). A
live probe of a `?smaily_vt=…` landing on MiuMjau confirmed no `Set-Cookie`
at all.

**Decision (Erkki, 2026-07-17, evolves the decision above):** make the
browser-side URL-param → attribution-cookie promotion consent-INDEPENDENT
too — the same class of write `LandingCapture` already does server-side.
`RecEngineClient.captureUrlParams()` (visitor/rec_id/context cookies from
`smaily_vt`/`smaily_rec`/`smaily_ctx`) now runs unconditionally, and
`beacon-core.ts`'s `init()` calls it before consent is resolved rather than
inside the consent-gated `start()`. Scope is deliberately narrow: this method
writes ONLY the three attribution cookies and never creates the anonymous
SESSION cookie and never sends anything — `ensureSession()`, `track()`,
`flush()`, and cart-listener attachment stay exactly as consent-gated as
before. Rationale: a full-page cache is not a MiuMjau-only risk (any cached
storefront is exposed the same way), and the attribution cookies are the same
first-party, non-PII class F3-46 already decided is consent-independent —
extending that decision to the browser closes the last gap in the same
reasoning rather than opening a new one. `LandingCapture` stays as-is
(defense in depth for JS-disabled visitors on a cache-miss hit).

**Relationships:** extends F3-46 (server-side landing capture, now mirrored
browser-side) and F3-49 (browse events carry `smaily_visitor_token` for
cold-start, not attribution) — supersedes neither.

### PRO-1389 — Ongoing-session browse identity: server-side email injection in the `/relay` proxy (ADDENDUM to F3-49, design approved by Erkki 2026-07-21)

**Context:** `IdentityHookHandler` only merges identity on `wp_login` (§7 —
binds pre-login anon history to a customer at the moment of login). A
customer who stays logged in for a long browsing session generates no
`wp_login` event, so nothing attaches their identity to the browse events
their session produces — `StorefrontBeacon`'s own docblock flagged this as a
deferred enhancement: "server-side email injection (in the proxy, from the
auth cookie) is a later enhancement."

**Decision:** `BeaconEndpoint::attach_logged_in_identity()` resolves the
current visitor server-side, in the `/relay` proxy, and attaches
`customer_email` (contract §6, "Identity hint (if user is logged in)") to
every event in the batch actually forwarded — after the abuse/rate-limit
filtering, before the D6 send.

1. **Resolution is a cookie validation, not a REST nonce.** WP's REST
   cookie-auth only populates the current user when a valid `X-WP-Nonce`
   accompanies the request; the beacon sends none, and a page-embedded nonce
   would be stale/shared under full-page caching (the MiuMjau reality,
   PRO-1388). `resolve_logged_in_email()` instead calls
   `wp_validate_auth_cookie( '', 'logged_in' )` directly against the real
   `logged_in`-scheme auth cookie, then `get_userdata()`. An
   anonymous/invalid/expired cookie resolves to `''` — never an error.
2. **This is the one sanctioned server-side exception to F3-49's
   client-side data-minimization — F3-49 is NOT reversed.** The client
   (`enrich()`) still never sends `customer_email`/`smaily_rec_id`/
   `smaily_ctx` on browse events; that discipline is unchanged. Only the
   PROXY, server-side, on the outbound engine request, now injects the
   email for a resolved logged-in session. The JS blob (`StorefrontBeacon`
   config) and the `/relay` response never carry it.
3. **Consent does not weaken.** Event EXISTENCE is still gated solely by
   the JS marketing-consent gate (unchanged — `StorefrontBeacon`/
   `beacon-core.ts`). Injection ADDITIONALLY checks the (a).1
   `ProfilingConsent` gate for the resolved email before attaching it: an
   opted-out contact's event is forwarded **unchanged, still anonymous** —
   never dropped. The pre-existing `filter_by_profiling()` second gate
   (which drops an event carrying an opted-out email) stays as defense in
   depth; since injection itself never attaches an email for an opted-out
   contact, that drop path is never triggered by this feature.
4. **Performance:** one `wp_validate_auth_cookie()` (in-memory HMAC check)
   + a cached `ProfilingConsent::may_profile()` read (1-day transient +
   durable opt-out registry, PRO-1194) per `/relay` POST from a logged-in
   visitor — no new remote call per event.

**Rationale:** the engine already resolves `customer_email` → `customer_id`
at ingest (§6 identity-resolution flow) and retroactively binds same-session
events — the plugin was simply never sending the hint for an ongoing
logged-in session. Server-side cookie validation is the only mechanism that
survives full-page caching, matching the F3-46/PRO-1388 precedent (server-
side capture as the robust path; client-side as best-effort/defense in
depth).

**Alternatives rejected:** a page-embedded REST nonce (breaks under
full-page caching, the exact failure class PRO-1388 diagnosed); relying on
`wp_get_current_user()` via the REST cookie-auth pipeline (requires the
nonce the beacon deliberately doesn't send); sending the email from the JS
blob (would expose it in page source, violating the explicit
`StorefrontBeacon` identity note).

**GDPR docs:** `docs/DATA_MODEL_GDPR.md` and the mirrored privacy-policy
template in `docs/site/index.html` (EN+ET) previously described browse
activity as linked only to "a pseudonymous visitor identifier" — updated in
the same commit to note that a logged-in, non-opted-out session is
additionally linked directly to the account.

**Relationships:** ADDENDUM to F3-49 (client-side data-minimization —
unchanged, this is the one sanctioned server-side exception); F3-31
(`ProfilingConsent` — the (a).1 gate this reuses, no new caching built);
F3-27 (`IdentityHookHandler` — the `wp_login` binding this complements, not
replaces); F3-46/PRO-1388 (server-side-survives-caching precedent).

### PRO-1402 — Multilingual stand-in rows: `external_id` deliberately stays the translation post's own id (engine decision, Erkki-approved 2026-07-21)

**Decision: no change.** On a multilingual stand-in catalog row (default-language
canonical post trashed/draft, a published translation "stands in"), `sku` is
canonicalized to `woo-<canonical_id>` but `external_id` remains the translation
post's OWN id — so the two ids differ on exactly that row shape, and that is
intended semantics, not a bug. Engine rationale (PRO-1329 thread, 2026-07-21):
`sku` is the stable identity/join key; `external_id` is "the raw platform id
that resolves to a live product right now", which is what the storefront
recommendations endpoint needs for render-time resolution and add-to-cart —
aligning it to the canonical id would point at a trashed/draft post in
precisely the case where it matters. The storefront RFC records the same
semantics engine-side (`external_id` = id of the unit actually serialized;
may differ from the id inside `sku` on stand-in rows). Do NOT "fix" this
divergence in a future pass; a change here is a contract question for the
engine first (`CatalogPayloadBuilder` `external_id` vs `SkuResolver`
canonical id).

### PRO-1498 — `catalog.delete` tombstones are ALWAYS force-filled and sent, never silently skipped

**Context:** F3-39/F3-40 skip a captured removal object whose `category_path`
or `product_url` comes back blank, on the theory that a never-published
artifact (auto-draft GC burst) was never synced, so there's nothing to remove.
MiuMjau live evidence (2026-07-21) showed the same skip firing for a genuinely
*synced* product — 51 rows failing engine validation with empty `product_url`,
+1 with empty `category_path` — which is a different case: the SKU already
exists in the engine, so silently skipping (or the engine rejecting) the
removal leaves it stuck `in_stock=true` forever (the engine has no
delete-by-key; a soft removal is the ONLY way to mark a SKU unavailable,
contract §3).

**Decision:** a catalog.delete tombstone must ALWAYS reach the engine.
`CatalogPayloadBuilder::ensure_valid_removal()` force-fills a still-blank
`category_path`/`product_url` with a generic, honest placeholder
(`'uncategorized'`; a synthetic `home_url('/?smaily_connect_removed_product=
{id}')` URL) instead of leaving it blank or skipping the row.
`CatalogPayloadBuilder::build_unresolvable()` covers the deeper case — a
product/variation id that no longer resolves to a `WC_Product` AT ALL (e.g. its
`product_type` came from a since-deactivated plugin) — building a whole minimal
tombstone from the bare id. `CatalogHookHandler::is_removable()` (the old
skip-gate) is retired; `enqueue_delete()` / `CatalogBackfillJob::
enqueue_unavailable()` now always enqueue. `SkuResolver::resolve_id()` (new,
mirrors `resolve_order_item()`'s F3-43 `woo-oi-{item_id}` fallback) canonicalizes
a bare id without needing a loadable product.

**Rationale:** delete-only, deliberately. The live `catalog.upsert` path keeps
failing loud on the same gap (`primary_category_path()`'s "even the store
default is unresolvable" residual case) — there, an empty required field is
still a genuine merchant-data-gap signal worth surfacing (F3-39's original
intent). A tombstone protects no such signal — its only job is "mark this SKU
unavailable" — so correctness requires it always reach the engine, mirroring
F3-43's order-item never-drop principle (a line that can't be keyed still
ingests under a synthetic key rather than vanishing). A hardcoded placeholder
string/URL is honest here because the row is never shown or clicked
(`in_stock=false`, delisted) — its only meaning is "no longer available."

**Alternatives rejected:** keep skipping (rejected — the exact stale-row bug
this closes); reject the row and mark it permanently failed (rejected — same
stuck-`in_stock=true` outcome, just with engine-visible noise instead of
silence); invent a plausible-looking real product URL, e.g. the historical
`product_base_url + sku` shape (rejected — contract explicitly calls this out
as misleading for a *live* product, F3-17; a clearly-synthetic marker avoids
that concern for a tombstone too).

**Scope boundary:** §3b `catalog.remove` (PRO-1230, a hard-deleted PARENT's
product-level tombstone) is a DIFFERENT mechanism and is untouched by this
decision — its own `get_product() === null` branch in
`on_hard_delete_product()` still no-ops, unchanged.

**Mock:** `tests/Integration/Fixtures/mock-rec-engine/router.php` now rejects
an empty `product_url` the same way it already rejected `category_path`
(PRO-1491/e98e092) — folds in PRO-1492's mock-divergence finding.

**Follow-up (not this change):** MiuMjau's existing stuck rows were captured
under the old blank shape before this fix shipped — the code fix does not
retroactively repair them; they need a post-release re-drive (re-touch the
affected products, or a targeted re-backfill) so the fixed builder re-captures
a valid object.

**Relationships:** F3-39 (the original skip-gate + the store-default-category
fallback this fix does NOT touch on the upsert side), F3-40 (trash → soft
`in_stock=false`, the mechanism this hardens), F3-43 (the order-item
never-drop principle this extends to catalog), PRO-1224 (`SkuResolver` —
`resolve_id()` mirrors its `woo-` canonicalization for a bare id), PRO-1491/
PRO-1492 (the category_path mock-strictness precedent this mirrors for
`product_url`).

### PRO-1486 — `customer_email` stripped from client-supplied `/relay` browse events (engine-confirmed via PRO-1490)

**Context:** `BeaconEndpoint::EVENT_FIELDS` — the per-event whitelist
`validate_batch()` applies to a client-supplied browse-event POST — included
`customer_email` with no check on its origin. Since it is client-controlled
input, any caller of the public `/relay` route could attach an arbitrary email
to otherwise-anonymous browsing (spoofed attribution/personalization signal)
or use the endpoint as an oracle to probe whether a guessed email has opted
out of profiling (the `filter_by_profiling()` (a).1 gate's drop-vs-keep
behavior leaked that bit per guess, with no rate-limit-independent cost to an
attacker beyond the existing per-IP/session throttle). No legitimate producer
ever sent it client-side: the JS client (`rec-engine-client.ts` `enrich()`)
never emits `customer_email` (F3-49), and the one sanctioned source is
`BeaconEndpoint::attach_logged_in_identity()` (PRO-1389), which resolves it
server-side from the real `logged_in` auth cookie and attaches it AFTER
`validate_batch()` runs — entirely independent of the whitelist.

**Decision:** `customer_email` is removed from `EVENT_FIELDS`. A
client-supplied `customer_email` on the `/relay` POST body is now silently
dropped by the whitelist, identically to any other unrecognized field —
before `attach_logged_in_identity()` or `filter_by_profiling()` ever run, so
injection semantics (server-resolved email only, opted-out ⇒ forwarded
anonymous not dropped) are completely unchanged. Confirmed with the engine
team (PRO-1490) before shipping: no legitimate producer sends it client-side,
the contract already supports senders omitting identity hints entirely, and
nothing engine-side depends on receiving a client-originated `customer_email`.

**Scope caveat (engine team, honored in code):** the strip applies to the
BROWSE-EVENT POST path only (`BeaconEndpoint::EVENT_FIELDS` /
`validate_batch()`), not to `/relay` as a route in the abstract. `/relay`
today handles only this one POST shape. If a future storefront-
recommendations GET proxy is added to this route (or a sibling route) that
legitimately takes a `customer_email` query param (e.g. "recommendations for
this known customer"), that handler must NOT reuse `EVENT_FIELDS`/
`validate_batch()` unmodified — it needs its own explicit field handling. A
code comment on `EVENT_FIELDS` and the class docblock's abuse-model section
both point here.

**Dead-code cleanup:** `filter_by_profiling()`'s per-event branch that
re-checked a client-supplied email DIFFERING from the server-resolved one
(`may_profile()` called again per non-matching email) is now unreachable — a
differing client-supplied email can no longer exist once `validate_batch()`
strips it before either method runs. That branch is removed (was: a ternary
falling back to a fresh `may_profile()` call; now: a direct use of the
already-computed `$verified_allowed`). The surrounding loop/drop-counter/
logging structure is KEPT as defense-in-depth — cheap, and it protects
against a hypothetical future `customer_email` producer that attaches the
field without its own consent check — even though, in the current
single-producer graph (`attach_logged_in_identity()` is the only source, and
it already gates on `may_profile()` before attaching), that drop path cannot
actually trigger today. `attach_logged_in_identity()`'s return shape also
dropped the now-unused `verified_email` key (only `verified_allowed` is
consumed after the simplification).

**Not done in this pass (follow-up — CLOSED by PRO-1712, 2026-08-07):**
`smaily_rec_id` and `smaily_ctx` remained in `EVENT_FIELDS` and were
client-suppliable on a browse event, contrary to F3-49's client-side-omission
intent, via the same whitelist-pass-through mechanism this decision closed for
`customer_email`. The JS client never sent them, so there was no known live
exploitation, but the whitelist itself did not enforce that. The follow-up
evaluation concluded the same spoofing logic applies and closed it the same
way — see PRO-1712 below.

**Tests:** unit (`BeaconEndpointTest::test_client_supplied_customer_email_is_stripped`,
`BeaconEndpointIdentityTest::test_client_supplied_customer_email_is_stripped_and_never_checked`)
prove the whitelist strip and that no profiling lookup occurs for a stripped
value; integration
(`RecEngineBrowseProxyTest::test_client_supplied_customer_email_is_stripped_and_not_used_for_profiling`)
proves a spoofed email — including one matching a real opted-out contact —
never reaches the mock engine and never causes a drop, over the real `/relay`
POST path.

**Relationships:** F3-49 (client-side data-minimization — this decision adds
the matching SERVER-side enforcement for `customer_email` specifically);
PRO-1389 (the sole surviving source of `customer_email` on a forwarded event,
unchanged by this decision); PRO-1490 (engine-side confirmation this shipped
against).

### PRO-1499 — `tags.category_defaulted` marks a substituted (placeholder) `category_path`, so the engine skips slug-derivation for it

**Context:** contract v1.6.0 (engine commit `06266a8`, engine-side skip logic
already deployed per PRO-1500) adds an optional catalog tag
`tags.category_defaulted` (`"true"`, omit-on-false): a signal that a row's
`category_path` is a **placeholder substituted by the sender**, not real
product taxonomy — the store default-category fallback (F3-39/PRO-1491's
empty-terms branch) or a `catalog.delete` tombstone that has to sync with
*some* category (PRO-1498's `ensure_valid_removal()`/`build_unresolvable()`).
Without the flag the engine's `mapRawAttributes()` derives
species/`category_canonical`/replenishable from the category **slug** as if
it were real taxonomy — on a placeholder row that derivation is noise (a
generic "uncategorized"/store-default term slug carries no product signal).

**Decision:** `CatalogPayloadBuilder` stamps `tags.category_defaulted = "true"`
on exactly the rows where a placeholder was substituted, and omits the key
everywhere else (never `"false"`):
- `build()` — `primary_category_path()` gained an optional by-ref `$defaulted`
  out-param, set `true` only on the empty-terms → store-default-fallback
  branch (PRO-1491). `tags()` stamps the flag only when BOTH `$defaulted` is
  true AND the resulting `category_path` is non-empty — an unresolvable store
  default (category_path stays `""`) is not a substituted *value*, and that
  row fails the engine's REQUIRED-field check regardless, so there is nothing
  to flag.
- `ensure_valid_removal()` — stamps the flag exactly when it force-fills a
  still-blank `category_path` with `PLACEHOLDER_CATEGORY` (the PRO-1498 path).
  A row whose `category_path` `build()` already resolved (real terms, or a
  non-empty store-default already flagged by `tags()`) is left untouched here.
- `build_unresolvable()` — ALWAYS carries the flag (unconditionally, in the
  return array literal): there is no real product to derive a category from,
  so every field including `category_path` is definitionally a placeholder.

**Rationale:** the flag's value is only meaningful when it corresponds to an
actual placeholder STRING reaching the engine — flagging an already-doomed
empty-string row would be dishonest (nothing was actually substituted; the
row never becomes a real catalog entry) and untestable without inventing
behavior the contract doesn't ask for. Gating on "both defaulted AND
non-empty" keeps the semantics exactly what the contract prose says: "the
sender substituted the store's fallback/default category."

**Mock:** no change needed. `tests/Integration/Fixtures/mock-rec-engine/
router.php` already captures the whole `tags` object generically per-SKU
(`last_catalog_tags`, added for PRO-1224's `tags.product_id`) with no
allowlist on tags keys — it already accepts (and lets a test introspect) an
arbitrary new tags key without modification.

**§6 customer_email deprecation (same contract sync, verified no-op for us):**
the contract's v1.6.0 §6 deprecation notice for client-originated
`customer_email` on browse events matches what PRO-1486 already shipped
(2026-07-21, same day) — `BeaconEndpoint::EVENT_FIELDS` already strips a
client-supplied `customer_email` before it ever reaches profiling/injection
logic, and the sole surviving source (`attach_logged_in_identity()`,
PRO-1389, server-side) matches the contract's carved-out "server-side
senders... may continue sending it" exception. No further code change was
needed or made for this contract sync.

**Tests:** unit (`CatalogPayloadBuilderTest`) — the store-default-fallback
upsert row carries the flag; the unresolvable-default (empty `category_path`)
row does NOT; `ensure_valid_removal()`'s force-fill path carries it, its
product_url-only force-fill does NOT; both `build_unresolvable()` cases
(placeholder literal and resolved store-default) always carry it; the
existing real-category test proves omission via its unchanged exact-array
assertion. Integration (`RecEngineCatalogTest`) — the PRO-1491 no-term-product
upsert test and the PRO-1498 force-filled-removal test now also assert the
flag reached the wire via `last_catalog_tags` mock introspection.

**Live-walk:** `bin/walk-pro1499-category-defaulted.cjs` proves the real
sandbox engine ("Smaily Connect test" tenant) accepts a no-product_cat-term
product's catalog.upsert carrying `tags.category_defaulted:"true"`
(`processed:1, sent:1, failed:0`, `{"http":200,"outcome":"accepted"}`) — run
2026-07-21, `RECENGINE_LIVE=1 node bin/walk-pro1499-category-defaulted.cjs`.

**Relationships:** F3-39/PRO-1491 (the store-default-category fallback this
flags), PRO-1498 (the delete-tombstone force-fill paths this flags), PRO-1224
(`tags.product_id` — the prior precedent for the mock's generic tags capture
needing no schema change), PRO-1486 (the §6 customer_email deprecation this
sync also carried, independently verified as already covered).

### PRO-1506 — `catalog.delete` force-fill also runs at FLUSH time, so a pre-3.8.1 stuck row heals on Retry

**Context:** PRO-1498's `ensure_valid_removal()`/`build_unresolvable()` run
ONLY at enqueue time (`CatalogHookHandler::enqueue_delete()`/
`enqueue_delete_unresolvable()`, `CatalogBackfillJob`). `IngestFlusher::
row_to_object()` sends a `catalog.delete` row's STORED captured object
verbatim (only stamping `event_id`/`in_stock=false`) — it never re-derives it.
Confirmed live on MiuMjau (2026-07-21, post-3.8.1): re-driving the 52 rows
stuck under the OLD (pre-fix) blank shape via Event Log Retry failed again
with the identical errors, because the flusher resent the same stored blank
`category_path`/`product_url` unchanged. PRO-1498 prevents new stuck rows but
cannot heal old ones — exactly the "Follow-up" gap that decision's entry
flagged (a targeted re-drive was assumed to be enough; it isn't, because the
re-drive path itself didn't repair anything).

**Decision:** `IngestFlusher::row_to_object()`'s `catalog.delete` branch now
also runs the stored object through `CatalogPayloadBuilder::
ensure_valid_removal()` before stamping `event_id`/`in_stock`, and falls back
to `build_unresolvable( entity_id, event_uuid )` when the row carries no
captured object at all (a corrupt/missing payload) instead of a terminal skip
with nothing sent. Both are idempotent/safe to run unconditionally: on an
already-valid (post-3.8.1) capture they're a no-op (the fields are already
non-blank), so this doesn't change enqueue-time behaviour or double-flag an
already-flagged row.

**Rationale:** single chokepoint, minimum surface — the two builder methods
already exist and already encode "what does a sendable tombstone look like";
the bug is purely that the flush path never called them. Fixing it there (not
by re-deriving at enqueue and re-writing every stuck row in the DB) also heals
FUTURE stuck rows automatically, not just today's 52 — any future edge case
that slips a blank required field into a stored capture self-heals on its next
Retry/backoff tick, not just a one-time manual fix.

**Consequence for the mock-parity test:** `RecEngineCatalogTest::
test_mock_rejects_empty_product_url_on_a_delete_row_like_the_live_engine`
used to enqueue a `catalog.delete` row with a blank `product_url` and assert
the FLUSHER's send got rejected — that path can no longer reach the mock with
a blank value (the flusher repairs it first), so the test now posts the raw
blank payload directly through `Client::ingest_catalog()` instead, keeping the
mock/live parity assertion without depending on now-superseded flusher
behaviour.

**Tests:** unit (`IngestFlusherTest`) — a stored row with blank
`category_path`/`product_url` is repaired (force-filled + `tags.
category_defaulted` stamped) and sent, not skipped/failed; a row with no
captured `object` at all falls back to `build_unresolvable()` and is sent, not
terminal-skipped. Integration (`RecEngineCatalogTest`) — a directly-enqueued
row simulating the pre-3.8.1 stored-blank shape drains successfully on flush
(`sent:1, failed:0`, `tags.category_defaulted` reaches the engine).

**Follow-up (not this change, operational):** MiuMjau's 52 already-stuck rows
still need a live Retry (or a fresh re-drive) once this ships — the code fix
makes the NEXT retry succeed; it doesn't retroactively re-send anything by
itself.

**Relationships:** PRO-1498 (the enqueue-time force-fill this extends to
flush time — same two builder methods, new call site), PRO-1499
(`tags.category_defaulted` — the flush-time force-fill stamps the same flag,
consistent with the enqueue-time one), F3-43 (the order-item never-drop
principle both PRO-1498 and this decision extend to catalog).

### PRO-1504 — Transactional emails, Stage 1: config-only surface (Option B — a separate bound Smaily account), no send path (design approved by Erkki 2026-07-22)

**Context:** Erkki wants order-confirmation and shipping-confirmation emails
sent through Smaily instead of (eventually replacing) WooCommerce's native
transactional emails. Two designs were on the table: Option A (route through
the SAME Smaily account/workflows already used for marketing) vs Option B (a
SEPARATE Smaily account bound purely for transactional sends, isolated from
marketing deliverability/reputation). Erkki approved **Option B**. Building
the sender, the native-WC-email suppression, and the fail-open fallback in
one pass would be a large one-way-doorish surface (customer-facing email
delivery) landing without a checkpoint — so the work is split: **Stage 1**
(this decision) is pure configuration, **zero behavior change**; the sender
is a later, separately-approved stage.

**Decision:** Stage 1 ships:
1. A second Smaily account bound under `Settings\Credentials` account_key
   `'transactional'` (the SAME multi-account mechanism Mode A per-language
   accounts already use — `smly_plus_credentials_transactional`, no new
   storage class). An enablement toggle (`smly_plus_transactional_emails_
   enabled`, default OFF) gates whether the section's fields even render.
2. Two new automation-mapping trigger types, `order_confirmation` and
   `shipping_confirmation`, stored as ordinary rows in the EXISTING
   `smly_plus_automation_mapping` table (migration 003 — `(trigger_type,
   language, account_key, workflow_id, is_default_fallback)` already fits;
   no schema change) with `account_key='transactional'`. The mapping UI
   (`AutomationSection`) gained one prop, `accountKeyOverride`, so it always
   renders a single row pinned to the transactional account instead of
   deriving the row shape from the site's multilingual mode — this account
   has no per-language variant in stage 1.
3. A new setting, `smly_plus_shipped_order_statuses` (array of bare WC
   status slugs, default `['completed']`), populated from
   `wc_get_order_statuses()` (incl. custom-registered statuses) via a new
   `EnvDetector::order_statuses()` env field. Setting only — no order-status
   change listener exists yet.
4. `SettingsEndpoint::replace_automation_mappings()` gained an explicit
   `VALID_TRIGGER_TYPES` allowlist (welcome/first_order/abandoned_cart/
   order_confirmation/shipping_confirmation) — previously any string reached
   an INSERT via a bare `sanitize_key()`. Extending it (rather than adding a
   parallel check) is also a small defense-in-depth fix on the pre-existing
   three triggers.

**What stage 1 deliberately does NOT do:** no send path, no WC email
suppression, no order/shipment hook binding, no `AutomationRouter::
trigger_automation()` call for either new trigger type (confirmed —
`WorkflowResolverInterface`'s docblock now notes the two new trigger_type
values exist in the mapping table but no caller passes them yet). With the
enablement toggle off (default), nothing new renders and no new option
differs from its pre-stage-1 absence — the plugin's behavior toward
customers is unchanged whether or not this ships in a release.

**Rationale (why config-first, not sender-first):** the sender + WC-email
suppression + fail-open fallback is the one-way-door part (a customer-facing
delivery change, CLAUDE.md's interrupt trigger) — building it without a
checkpoint would mean writing untested-in-production send logic before Erkki
has seen the account-binding/mapping UX at all. Stage 1 is fully reversible
(pure config, unreleased-safe) and lets the mapping UI get checkpointed
before the higher-stakes stage lands. Reusing `Credentials`' existing
multi-account mechanism and the existing mapping table means stage 2 is
"wire a new call site," not "invent new storage."

**Alternatives considered:** Option A (reuse the default/marketing account)
was rejected by Erkki specifically to keep transactional deliverability
reputation isolated from marketing sends — a bounce/complaint storm on a
campaign shouldn't threaten order-confirmation delivery, and vice versa.

**Tests:** unit — `EnvDetectorTest` (new `orderStatuses` snapshot field,
bare-slug stripping of the `wc-` prefix, `transactionalCredentials`/
`transactionalConnected`/toggle defaults + password-omitted read-back),
`SettingsEndpointTest` (transactional account persists with the same
empty-password-preserves-existing rule as the default account, the verified
flag tracks credential completeness not the enablement toggle, the two new
trigger types persist, an unknown trigger_type is dropped before any
INSERT). Integration — `SettingsRoundTripTest::
test_woocommerce_tab_round_trip_including_transactional_emails` (writer/
reader key symmetry, the class of bug this file exists to catch per its
header note). Component — `TransactionalEmailsSection.test.tsx` (off =
nothing beyond the toggle renders and no `/workflows` fetch fires; on =
credential block + both trigger sections appear and their dropdowns fetch
the `'transactional'` account_key, never `'default'`; the shipped-status
checkboxes reflect `env.orderStatuses`).

**Relationships:** reuses the Settings\Credentials multi-account mechanism
(sub-PR 5.A) and the `smly_plus_automation_mapping` table (migration 003)
wholesale — no new storage primitive. `AutomationSection`'s
`accountKeyOverride` prop is the one structural addition to a shared
component; stage 2 (the sender) is the natural next decision entry when it
lands.

### PRO-1504 — Transactional emails, Stage 2: the sender, native-email suppression, fail-open fallback (design approved by Erkki 2026-07-22)

**Context:** Stage 1 (above) built the config surface with zero behavior
change. Stage 2 is the one-way-door part CLAUDE.md's interrupt rule exists
for — a customer-facing email delivery change — so every design point below
was fixed by Erkki in the task brief before any code landed; this entry
records the decisions made, not a re-derivation.

**Decision — six pieces, one gate:**

1. **Triggers.** Order confirmation fires on `woocommerce_checkout_order_
   processed` (one-shot; deliberately NOT `woocommerce_thank_you`, which
   re-fires on every thank-you-page revisit). Shipping confirmation fires on
   `woocommerce_order_status_changed` when the bare-slug new status is in
   the merchant's `smly_plus_shipped_order_statuses` set. Both are
   once-per-order-per-email-type via an order-meta guard
   (`_smly_plus_transactional_{type}_status`) checked before the gate even
   runs — cheap, and survives a repeated flip into the shipped set.

2. **Gating — `TransactionalGate`.** A send happens only when ALL hold:
   the master toggle, that trigger's own toggle, a mapping row resolves
   (`WorkflowResolverInterface::resolve_workflow($trigger, null)` —
   language is always `null`, this account has no per-language variant),
   and the mapped account's credentials are complete. Deliberately NO
   consent/opt-out gate (platform answer Q7, PRO-1380) — transactional
   sends override marketing opt-out on purpose. The SAME gate object
   backs both the WC hook handler's decision to send and the suppression
   filters' decision to suppress, so the two can never disagree about
   whether the feature is "on" right now.

3. **Send path — `Client::send_message()` + `TransactionalFlusher`.**
   `POST /api/message/send.php` on the transactional account's subdomain,
   JSON body `{autoresponder_id, to:[email], context}` — the one Client
   method that isn't form-encoded (a new `$json` flag on the private
   `request()` helper). Success = HTTP 200 + body `{code:101}`; ANY other
   body code is TERMINAL (203/221 are the two documented ones, but the rule
   is generic: a deterministic Smaily-side rejection never retries, matching
   the CartFlusher/legacy-API precedent of "non-101 = terminal"); network
   errors/5xx/429 throw `ApiException` = TRANSIENT. `TransactionalFlusher`
   is ONE dispatcher for both paths: `send_now()` (called synchronously from
   the WC hook) ALWAYS enqueues the row first, then dispatches it inline —
   so a successful sync send still lands in the Event Log (F3-44), not just
   failures. A transient failure leaves the row `pending`; the flusher's own
   AS action (`smly_plus_flush_transactional_events`, its own event types
   `transactional.order_confirmation`/`transactional.shipping_confirmation`)
   retries it later. No bounded-attempts ceiling was added — the shared
   Smaily `EventQueue` (unlike the rec-engine `IngestQueue`) has never had
   one; CartFlusher/the main Flusher retry transient failures indefinitely
   too, and a stuck row is still visible + manually retryable in the Event
   Log. Adding a new ceiling mechanism here would have been scope the task
   didn't ask for.

4. **`context` payload — `TransactionalPayloadBuilder`.** Template parity
   with the abandoned-cart merge-tag shape (CartPayloadBuilder): the SAME
   `product_<field>_1..10` + `over_10_products` matrix, plus order-level
   extras (order_number, order_total, currency, payment_method,
   shipping_method, first/last name). Sourced from the frozen
   `WC_Order_Item_Product` snapshot (survives a since-deleted product,
   unlike CartPayloadBuilder which reads a live `wc_get_product()`) with
   gross per-unit pricing — `get_total()+get_total_tax()` ÷ qty (PRO-1241
   basis), not the product's live/current price, since a confirmation email
   must show what the customer actually paid.

5. **Native-email suppression — `TransactionalSuppression`.** Suppresses
   `woocommerce_email_enabled_customer_processing_order` and `_customer_
   completed_order` ONLY while `TransactionalGate::resolve_if_open()` holds
   for that trigger — never admin emails. Completed-order suppression has
   one MORE condition: `'completed'` must itself be in the merchant's
   shipped-status set, because a custom shipped status (e.g. "Shipped") has
   no native WC email to begin with — suppressing it would just delete a
   confirmation with nothing replacing it for that status.

6. **Fail-open (Erkki decision 2026-07-22).** A TERMINAL failure — on the
   sync attempt OR a later queued retry reaching a terminal Smaily response
   — re-fires the corresponding native WC email, bypassing
   `TransactionalSuppression` for that ONE call via a request-scoped static
   flag the suppression filters check first. Guarded by the SAME order-meta
   value (`failed_open`) so a manually-retried failed row (Event Log
   "Retry") can't double-fire the native email. When no native email was
   ever suppressed for that trigger (the custom-shipped-status case),
   fail-open just leaves the `mark_failed` queue row as the incident record
   — there's nothing to re-fire.

**Rationale:** every one of the six pieces above was specified in the task
brief, not derived here — recording WHY each holds (not just what) so a
future change doesn't accidentally re-open the one-way door without
re-checking the reasoning. The "always enqueue, even on sync success"
choice in particular is what makes the Event Log a complete record instead
of only showing failures — a deliberate trade of one extra DB row per send
for full observability, consistent with F3-44's original intent.

**Alternatives considered:** a bounded-retry ceiling on the transactional
queue rows (mirroring the rec-engine `IngestQueue`'s `max_attempts`) was
considered and rejected — the Smaily-marketing `EventQueue` this reuses has
never had one, and inventing a new retry-ceiling mechanism for one event
type would be an inconsistency, not a fix; "queue retries exhausted" in the
design brief is satisfied by a TERMINAL response reached during a retry
(no more retrying to do), not by a manufactured attempt count.
**Superseded by PRO-1519 below** — this reasoning missed that a run of
purely TRANSIENT failures never reaches a terminal response at all, so the
fail-open path this whole decision exists for could never trigger on that
class of failure. A ceiling was added, scoped to this class only.

**Tests:** unit — `ClientTest` (+3, `send_message()` JSON body/headers/
5xx), `TransactionalPayloadBuilderTest` (order-level fields, gross pricing,
deleted-product-line survival via the frozen snapshot, the 10-slot matrix +
`over_10_products` overflow), `TransactionalGateTest` (all four conditions
independently, `language=null` on the resolver call), `TransactionalSuppressionTest`
(suppress-only-while-open, the extra completed-order shipped-status
condition, the bypass mechanic), `TransactionalFlusherTest` (success/
terminal/transient/fail-open/meta-guard/queue-scoping), `TransactionalEmailHookHandlerTest`
(gate-closed no-op, meta guard, `wc-` prefix normalisation, repeated-flip
no-resend). Integration — `TransactionalEmailsPipelineTest` (order
confirmation end-to-end against a mocked `message/send.php`; shipping
confirmation once + no-resend on a flip-away-then-back; suppression toggles
live with the master switch; everything-off is a verified no-op; a terminal
203 marks the row failed + sets the fail-open meta; a 5xx lands the row
`pending`, the main flusher's hook leaves it untouched, the dedicated hook
drains it).

**Relationships:** extends Stage 1's config surface (account, toggles,
mapping rows, shipped-status set) with zero storage changes — no new table,
no schema migration. `Flusher::flush()`'s exclude-list grew from one entry
(`CartFlusher::EVENT_TYPE`) to three; any FUTURE new Smaily-EventQueue event
type must make the same deliberate choice CLAUDE.md calls out.

**Addendum — PRO-1518 (2026-07-22): order confirmation also needs the
Store-API twin.** Point 1 above wired order confirmation to
`woocommerce_checkout_order_processed` only, which never fires for a
WooCommerce Blocks / Store-API checkout (WC default since 8.3) — a
block-checkout store got zero order-confirmation sends. Fixed by mirroring
the exact F3-46 precedent (`HookHandler::on_block_checkout_order_processed`
on `woocommerce_store_api_checkout_order_processed`, 1-arg `$order` shape,
unlike the classic hook's 3 args):
`TransactionalEmailHookHandler::on_block_checkout_order_processed()` calls
the SAME `attempt()` the classic hook uses, so the existing
once-per-order-per-type meta guard (point 1) already makes it safe if a
store somehow fires both hooks for one order — no new guard needed.
Shipping confirmation is untouched (it doesn't hang off a checkout hook).

**Addendum — PRO-1519 (2026-07-22): bounded retry ceiling closes the
fail-open gap on a persistent transient failure.** Stage 2's own
"Alternatives considered" (above) rejected a retry ceiling on the grounds
that fail-open already fires on any TERMINAL response reached during a
retry. That reasoning has a hole: a run of purely TRANSIENT failures
(`ApiException` — broken credentials, a prolonged Smaily outage) never
produces a terminal response, so `record_attempt()` loops the Smaily
EventQueue's normal unbounded-retry-until-manual-review convention forever
— which is the right convention for marketing rows (nothing is suppressed
waiting on a `contact.sync` retry) but wrong here, because
`TransactionalSuppression` keeps the customer's native WC email suppressed
for the entire time a transactional row is pending. An unbounded retry
therefore means: outage persists → customer never gets any email, ever.

**Fix:** `TransactionalFlusher::RETRY_CEILING_SECONDS` = `HOUR_IN_SECONDS`
(3,600s), checked against the row's `created_at` at the top of `process()`
(`enforce_retry_ceiling()`) — once exceeded, throw the SAME
`TerminalDispatchException` a deterministic Smaily rejection throws, so the
row flows through the existing `mark_failed` + fail-open path with zero new
fallback logic (the task's own framing). Scoped to the two transactional
event types ONLY — `enforce_retry_ceiling()` no-ops for any other
`event_type` (defence in depth: this class only ever drains
`transactional.order_confirmation` / `transactional.shipping_confirmation`
rows via `pending()`'s type filter, but the check doesn't rely on that
alone). The main `Flusher` and `CartFlusher` (marketing-side: `contact.sync`,
`automation.*`, abandoned-cart) are untouched — no shared code path, no
option, nothing to configure differently there.

**Why time-based, not attempts-based:** the task allowed either. Time is
what the customer actually experiences (an hour of no confirmation, not "60
attempts"), and the two move together anyway — `TransactionalFlusher::
FLUSH_HOOK` runs every 60s (`Bootstrap::init_hooks()`), so 3,600s ≈ 60
retries at the steady-state cadence; picking time avoids the ceiling
silently tightening or loosening if that cadence ever changes. One hour was
chosen as long enough to ride out a brief blip (a deploy restart, a few
minutes of 5xx) without prematurely undercutting Smaily's own delivery
attempt, but short enough that the customer isn't left waiting overnight
for a confirmation.

**Not touched:** the synchronous first attempt (`send_now()`) — a
freshly-inserted row's `created_at` is "now", so it's never past the
ceiling; the sync path's own terminal/transient split is unchanged. The
`flush()` retry path is the only one this can affect, matching the task's
scope ("purely the queued-retry path").

**Tests:** unit — `TransactionalFlusherTest` (+3: a row past the ceiling
fails open without calling the API; a row still within the ceiling keeps
retrying normally — boundary sanity; a non-transactional-type row is never
force-failed by the ceiling even when ancient). Integration —
`TransactionalEmailsPipelineTest` (+2: a row stuck on repeated 5xx fails
open once its `created_at` is backdated past the ceiling and the next AS
tick runs — timestamp manipulation, not `sleep()`; a marketing-side
`contact.sync` row backdated the same way keeps the EventQueue's ordinary
unbounded-retry convention, proving the ceiling is scoped to
`TransactionalFlusher` and does not leak into the shared `Flusher`).

### PRO-1540 — Transactional emails: Settings UI restructured across two tabs (undiscoverability fix; design settled with Erkki 2026-07-23)

**Context:** v3.9.0 shipped Transactional emails as ONE combined
`TransactionalEmailsSection` card — an enablement toggle, the separate
account's credentials, the connection test, AND both trigger mappings
(order/shipping confirmation) — mounted as a fourth section at the bottom
of the WooCommerce automations tab/step. Erkki found it undiscoverable on
the pilot store: nothing in the Connection tab (where every other Smaily
account lives) hinted that a second, separate account existed, and the
feature was buried below three unrelated store-run automations.

**Decision:** Split the one section into two, matching where a merchant
would actually look:
1. **Connection tab** (`Step1Connect.tsx`) gets the account itself as an
   OPTIONAL capability under the main connection — `TransactionalEmailsSection`
   (same file/component, relocated) renders "Use transactional emails" →
   the existing `CredentialBlock` (subdomain/username/password + Test
   connection + the same green "✓ Connected" state the main account uses)
   reused verbatim, no new validation pattern invented.
2. **WooCommerce tab** (`Step3WooCommerce.tsx`) gets a NEW
   `TransactionalTriggersSection` rendering the Order-confirmation /
   Shipping-confirmation `AutomationSection`s + the shipped-status picker
   under their own subheading, styled like `EngineAutomationsSection`'s
   sub-section — gated on `state.transactionalConnection.kind ===
   'success'`. **Erkki's explicit call:** when not connected, this section
   renders NOTHING — no placeholder card, no "connect on the Connection
   tab" pointer. (Contrast with `EngineAutomationsSection`, which DOES show
   an upsell banner when its own gate is closed — deliberately different
   here per Erkki's instruction, not an oversight.)

**Wiring, not a rename:** every `smly_plus_*` option key and every REST
field name (`transactionalEmailsEnabled`, `transactionalCredentials`,
`orderConfirmationEnabled`, `shippingConfirmationEnabled`,
`shippedOrderStatuses`) is unchanged — only WHICH Settings-tab payload
carries which field moved. `action-to-tab.ts` reassigns the two account
actions (`SET_TRANSACTIONAL_EMAILS_ENABLED`, `SET_TRANSACTIONAL_CREDENTIALS`)
from the woocommerce arm to the connection arm; `buildTabPayload.ts` moves
the same two fields between the `connection`/`woocommerce` cases;
`SettingsEndpoint::save_transactional_emails()` splits into
`save_transactional_account()` (called from `save_connection()`) and
`save_transactional_triggers()` (called from `save_woocommerce()`, same
call site the combined method used). A v3.9.0 store's stored options are
read identically regardless of which handler last wrote them — no
migration needed, no data touched. `hydrate.ts`/`EnvDetector::
saved_settings()` needed zero changes: `transactionalConnected` already
fed the shared `deriveCredentialConnection()` helper the same way the main
account's `smailyConnected` does, so the Connection-tab checkmark was
already server-truth-driven before this ships.

**Copy fix (Erkki flagged in the same review):** `TransactionalEmailsSection`'s
credential-block description said "A separate Smaily account (or
sub-account)" — Smaily has no sub-account concept, and the parenthetical
reads as if it does. Changed to plain "A separate Smaily account…"
everywhere the phrase appears, including `docs/site/index.html` (which was
already correct — the plugin-code string was the only offender).

**Rationale:** this is a placement/discoverability fix, not a feature
change — Erkki was explicit the design was settled and this is
implementation, not exploration (hence no plan-first checkpoint beyond the
brief itself). Reusing `CredentialBlock` and `AutomationSection` unchanged
keeps the fix to wiring + two small new host components, not a rebuild.
The WC-tab "render nothing" choice (vs. an upsell banner) is deliberate:
Erkki judged that a placeholder pointing back to Connection would just be
a second thing to notice-and-ignore for a merchant who hasn't opted into
the feature at all, unlike Campaign Intelligence (an always-relevant
upsell) — different call, not an inconsistency to "fix" later.

**Alternatives considered:** keeping the account fields on the WooCommerce
tab and only moving/duplicating a link — rejected because the credential
block genuinely belongs next to the OTHER Smaily account (Connection tab
is where merchants already know to look for "is my Smaily account
connected"); a single merged tab — rejected, Erkki wanted the trigger
config to stay a WooCommerce-automations concept, mirroring how
engine-run automations already live there.

**Tests:** component — rewrote `TransactionalEmailsSection.test.tsx` down
to the Connection-tab credential/toggle behavior (incl. a regression guard
that the rendered text never contains "sub-account"); new
`TransactionalTriggersSection.test.tsx` (absent — empty render, zero
`/workflows` fetch — when not connected; present + fetches the
`'transactional'` workflow list, never `'default'`, when connected; the
shipped-status checkboxes still read `env.orderStatuses`); new
`Settings.transactionalPlacement.test.tsx` pinning the tab placement in
the real `Settings` shell (toggle+credentials render under `#connection`;
the WC tab renders nothing transactional while disconnected and both
trigger headings once connected). Unit — `SettingsEndpointTest`'s combined
woocommerce-tab transactional test split into a connection-tab test (the
account) and a woocommerce-tab test (the triggers + a regression assertion
that the woocommerce tab does NOT write the transactional-account
options). Integration — `SettingsRoundTripTest`'s combined round-trip test
split the same way; `TransactionalEmailsPipelineTest::configure()` updated
to POST the account via `tab: 'connection'` and the triggers via `tab:
'woocommerce'` (the old single `tab: 'woocommerce'` POST would otherwise
silently no-op the account fields under the new routing — caught by the
full integration run, not by unit tests, since the unit suite doesn't
exercise `TransactionalGate`'s live send path end to end).

**Relationships:** supersedes ONLY the UI placement decided in PRO-1504
Stage 1 (the "config-only surface" and Stage 2 "the sender" decisions
above are otherwise unchanged — same options, same trigger types, same
send pipeline). `AutomationSection`'s `accountKeyOverride` prop (Stage 1)
is reused unchanged by the relocated `TransactionalTriggersSection`.

---

### PRO-1685 — The Smaily queue applies the written retry policy: a permanent refusal stops, a temporary one backs off

**Context:** the Smaily-side flushers (`Flusher`, `CartFlusher`) caught
EVERY `ApiException` as transient and called `record_attempt()`. Nothing
ever read the counter it bumped and outstanding rows are deliberately never
pruned, so a refusal that can never succeed — 401 on revoked credentials,
403, 404 on a deleted workflow, 422 on a rejected address — was re-POSTed
on every 60s tick indefinitely: the queue grew for as long as the condition
lasted, the oldest-first drain kept handing the doomed rows the batch slots
ahead of fresher work, and because `NotificationManager::failed_last_24h()`
counts only `status = 'failed'`, the "N sync events failed" notice never
fired for work that never stopped being retried. The policy was already
WRITTEN — `ApiException`'s and `Client`'s docblocks ("4xx no-retry, 429
honour Retry-After, 5xx exponential backoff"), `EventQueue::record_attempt()`
("when attempts reaches the policy ceiling the caller flips the row to
STATUS_FAILED"), spec `PLUGIN.md` §8 ("…max 5 attempts") — and simply never
applied on this side. The rec-engine queue has applied its half of the same
policy since F3-18 (`AbstractD6Flusher::is_terminal()` + `max_attempts` +
`next_retry_at`).

**Decision:** implement the written policy, in ONE place —
`Smaily\RetryPolicy`, applied by both marketing flushers:
- **Permanent = 4xx except 429.** `mark_failed` immediately, reason
  `permanent_http_<code>: <message>`. No retry attempts consumed.
- **Temporary = everything else** (5xx, 429, and a transport error with
  code 0), retried with `next_retry_at` spacing on the SAME ladder the rec
  queue uses (1m, 5m, 15m, 1h, 6h) — or for exactly the `Retry-After` Smaily
  sent (capped at 6h) — up to `MAX_ATTEMPTS = 5`, then `mark_failed` with
  `retry_limit_exceeded after N attempts: <message>`.
- `Client::request()` now parses the `Retry-After` header (delta-seconds
  form only; an HTTP-date falls back to the ladder) onto the exception —
  that is the only way "honour Retry-After" can reach the queue, since the
  client itself deliberately does not retry (F3-10).
- Schema: migration 010 adds `next_retry_at` + `idx_status_retry` to
  `smly_plus_event_queue`, mirroring the rec queue (migration 004). NULL =
  due now, so every existing row and every fresh enqueue is unaffected.

**Rationale for the bias:** the real risk here is MIS-classification —
treating a recoverable failure as permanent silently drops genuine work,
which is worse than a bounded number of wasted retries. So anything not
recognisably a permanent refusal is temporary, explicitly including a
transport error that never received a status. The blast radius either way is
bounded by the Event Log recovery path: `POST /events/retry` →
`EventQueue::reset_failed()` resets status + attempts + (now) the retry park
for ANY row in this queue, whichever flusher owns it. Marking rows failed
also lets the existing `QueueJanitor` prune them — after 90 days, ten times
the `sent` retention, and only once they are long past diagnosis; `pending`
rows are still never pruned.

**Scope — deliberately marketing rows only.** `TransactionalFlusher` keeps
its own PRO-1519 bound (a time ceiling, not attempts) and passes no backoff,
so it still retries on every tick: a pending transactional row SUPPRESSES the
customer's native WooCommerce email the whole time it waits, so what must be
capped there is elapsed time, and spacing its retries out would only delay
the fail-open. That is why `record_attempt()`'s backoff argument defaults to
0 (due immediately) rather than to the flush cadence.

**Alternatives considered:** (a) deriving due-ness from `created_at` +
cumulative backoff to avoid a schema change — rejected as fragile and
unlike the proven sibling queue; (b) a `max_attempts` COLUMN like the rec
queue — rejected, nothing varies it per row, and it would render as a
misleading "n/5" for the transactional rows sharing the table (the Event Log
keeps projecting NULL for Smaily rows; the reason lives in `last_error`);
(c) classifying by Smaily's in-body `{code}` envelope — out of scope, that is
sibling PRO-1686 (which refusals count as permanent for PLAN reasons); the
non-101 body codes the cart/transactional paths already treat as terminal are
untouched.

**Relationships:** applies F3-10's "row-level retry goes through the queue
table" half on the Smaily side; mirrors F3-18/N-7.1's terminal-4xx split
(`AbstractD6Flusher`); extends F3-53's "a deterministic throw must never
become an eternal retry loop" from Throwables to HTTP refusals; leaves
PRO-1519 (transactional time ceiling) and PRO-1195 (cart flusher ownership)
intact.

---

### PRO-1681 — Each automation trigger marks the contact with its last run time

**Context:** a contact Smaily holds only because a store automation enrolled
them was indistinguishable from someone who subscribed themselves. Of the
three store-run triggers only abandoned cart sent anything at all
(`is_abandoned_cart`), and that is a legacy TEMPLATE flag, not a record that
the automation ran; welcome and first order sent nothing. A merchant could
neither target nor exclude the automation-touched group when building a
Smaily segment.

**Decision (Erkki, 2026-08-04):** each trigger writes its OWN contact field
whose VALUE is when that automation last ran for the contact:

| trigger | field |
| --- | --- |
| `welcome` | `welcome_automation_at` |
| `first_order` | `first_order_automation_at` |
| `abandoned_cart` | `abandoned_cart_automation_at` |

- **Written on EVERY run, last-writer-wins.** The semantics are "this
  automation ran, most recently at T" — deliberately NOT entry origin, so an
  already-subscribed contact gets it too. Accepted with eyes open: "when did
  welcome last touch this contact" is the question a segment can actually be
  built on, and an origin flag would need a state the plugin doesn't hold
  (whether the contact existed in Smaily before the trigger). The value is
  stamped when the trigger FIRES (payloads are built at enqueue), not when
  the row is POSTed — so a retried or delayed send still carries the moment
  the store event happened.
- **Format `Y-m-d H:i:s` in UTC**, from the one place that decides it,
  `Smaily\AutomationMarker`. That is the shape of the only other date+time
  value already on the Smaily contact wire (`first_registered`, passed
  through raw from `user_registered`), and it sorts lexicographically, which
  is what lets a Smaily segment compare it against a date. Deliberately NOT
  the rec-engine's `IsoDate` Z-form — that is the engine's strict Zod
  contract (F3-21), a different wire.
- **Omit, never empty.** A trigger writes only its own field; nothing is sent
  for an automation that didn't fire, so Smaily keeps whatever it holds
  (F3-47 rule 2). A plain `contact.sync` carries no marker at all.
- **Additive only.** `is_abandoned_cart` keeps its exact name and meaning
  (PRO-1195 legacy template parity) and the abandoned-cart marker rides
  alongside it in the same payload; no existing field changed.

**Rationale for the names:** they are permanent, merchant-visible
segment/template identifiers — a merchant builds a Smaily segment on
`welcome_automation_at` and a rename silently breaks it, with no error
anywhere. They follow the wire's existing snake_case, carry the trigger slug
the Settings/router vocabulary already uses (`welcome`, `first_order`,
`abandoned_cart`), and the `_at` suffix says the value is a time, not a flag.
`AutomationMarkerTest` asserts each name literally so a rename is a failing
test, not a support ticket.

**Scope:** the three STORE-run triggers only. The transactional triggers
(`order_confirmation`, `shipping_confirmation`) deliberately have no marker —
they are a receipt for an order, not an enrolment into marketing;
`AutomationMarker::stamp()` returns an empty array for them, which is the
omit path. Whether enrolment should happen at all, and what the merchant may
send to the enrolled group, are out of scope (accepted constraints).

**Demonstration:** `tests/Integration/AutomationMarkerPipelineTest.php`
drives the three REAL pipelines on the running store (`user_register` →
welcome; `woocommerce_store_api_checkout_order_processed` → first order;
cart tracker → sweep → `CartFlusher` → abandoned cart) with only the Smaily
transport faked, asserting each marker's name and UTC format on the wire,
that `is_abandoned_cart` and the product matrix are untouched, and that the
contact syncs in the same flush carry NO marker. Confirmed to pin the change
by reverting the three call sites (3/3 fail).

**Relationships:** additive to PRO-1195 (cart wire parity) and PRO-1680
(product matrix); follows F3-47's omit-vs-empty rule; parallel to but
separate from F3-21's `IsoDate` (rec-engine wire).

### PRO-1684 — The stored field selection is read in BOTH shapes; an unreadable one is told, not guessed

**Context:** a store upgraded from a pre-wizard Connect version synced only
`email` + `store`, silently. The legacy settings page wrote the selection as a
MAP — `Options::SUBSCRIBER_SYNC_DEFAULT_FIELDS` keys → bool, produced by
`Sanitizer::sanitize_subscriber_sync_fields()` (deleted with the legacy view
layer at F3-45, 9a02618) — while `SubscriberPayloadBuilder` reads a LIST of
enabled names. Read as a list, the map yields `'1'`/`''` values, the
SUPPORTED_FIELDS intersection matches nothing, and every optional field
vanishes. The wizard then showed the OPPOSITE: the map reaches the browser as
a JS object whose missing `.length` made `hydrate.ts` fall back to "every box
ticked", so the merchant saw ten fields ticked while none was being sent.

**Decision:** one read-side interpreter,
`SubscriberPayloadBuilder::interpret_selection()`, understands both shapes and
returns the canonical list — or `null` when the value is neither.
`effective_selection()` (option → interpreter → documented default) is the
single source for BOTH readers: the payload builders and the wizard's
hydration (`EnvDetector::saved_settings()`), so a tick the merchant sees always
means the field is being sent.

- **The map's VALUES are honoured** — a legacy `false` is a real "don't send
  this", the same answer the legacy sync itself gave (`array_keys(
  array_filter( $options ) )`). "Same fields as before the upgrade" is the
  values, not the key set.
- **The legacy → current key map** (`LEGACY_SELECTION_KEYS`): `user_dob` →
  `birthday` is the one real rename; `customer_group`, `customer_id`,
  `first_name`, `first_registered`, `last_name`, `nickname`, `site_title`,
  `user_gender`, `user_phone` are unchanged; `store_url`, `user_email` and
  `language` map to nothing — they were never optional (`email`/`store` are
  sent unconditionally per FIELD_MAPPING.md §1, language is resolved by
  `ContactLanguageResolver`, F3-47).
- **Read-side, not a write-migration** — the PRO-1683 precedent, for the same
  reason: it heals however the plugin was updated instead of depending on an
  upgrade hook a ZIP install may never fire. The issue's "take a copy before
  converting" concern is met by never converting: the stored value is left
  exactly as the legacy page wrote it, so an interpretation we got wrong is
  undone by shipping a different interpreter, with nothing to restore.
- **Unreadable is admitted, not guessed.** Neither shape (no known legacy key,
  or values no writer could produce) ⇒ the sync falls back to the documented
  default (every cross-channel field on, the same fallback a never-saved
  option gets — NOT the bare minimum) and a dismissible `notice-warning` tells
  the merchant to re-save their selection (`NotificationManager::
  SYNC_FIELDS_ADVISORY_KEY`, the F3-50 consent-advisory pattern: live, not
  cron-driven, 24h dismiss cooldown). A never-saved option is NOT unreadable —
  a fresh install is not nagged. The advisory deliberately reads no other
  option: gating it on the sync-enabled toggle would entangle it with that
  key's own drift (PRO-1742), and a selection worth fixing is worth fixing
  before sync is switched back on.
- **Unknown NAMES inside a shape we recognise are still dropped**, not
  escalated to unreadable: a stale name says nothing about the rest of the
  merchant's choice, and this is what the list shape already did.
- **`hydrate.ts` now treats an empty list as an answer** (`Array.isArray`, not
  `.length > 0`). The legacy default — nothing optional ticked — is an empty
  selection, and the old length check rendered exactly that case as "all
  ticked".
- **Nothing on the wire changed:** field names and value forms are untouched
  (PRO-1678 ground rule), and a field with no source value is still OMITTED,
  never sent empty (F3-47 rule 2).

**Demonstration:** `tests/Integration/SubscriberSyncFieldSelectionTest.php`
seeds the option through `Support\LegacySettingsPage` — the legacy sanitizer's
method body copied verbatim from `9a02618^`, verified to return arrays
identical to the historical class over every shape a merchant could post — and
drives the REAL sync pipeline and the REAL wizard hydration with only the
Smaily transport faked. Confirmed to pin the change by disabling the legacy
branch (4/11 fail) and by restoring the `.length` check (2/3 vitest fail).
Confirmation against a genuine production store's stored value is human
acceptance.

**Relationships:** same class of bug and the same read-side remedy as PRO-1683
(`phone`/`gender`); the advisory follows F3-50's config-advisory pattern; the
omit-vs-empty rule is F3-47's.

### PRO-1682 — The welcome trigger keys on the WooCommerce account-creation FLOW, never on the role

**Superseded in part by PRO-4093 (2026-10-16):** creating an account no longer
starts the welcome at all — the shopper's own marketing opt-in in the store
does. The flow-not-role reasoning below still explains why a staff account or
another plugin's account is never welcomed. The filter keeps its name, but its
default is now `true` and its `$source` is the storefront act.

**Context:** the welcome automation fired on any `user_register` — a staff
account added in wp-admin, an account a membership or forum plugin created,
anything. Enrolment can't be suppressed once a trigger fires (accepted
constraint), so every such account became a marketing contact of the merchant's
with no customer relationship to rest a legitimate-interest basis on.
Controlling WHO triggers is the only lever.

**Decision:** the welcome fires from **`woocommerce_created_customer`** and no
longer from a bare `user_register`. That hook is WooCommerce's own "a shopper
got an account" signal: `wc_create_new_customer()` fires it, and every shopper
flow goes through that function — classic checkout
(`WC_Checkout::process_customer`), block checkout
(`StoreApi\Routes\V1\Checkout::create_customer_account`), My Account
registration (`WC_Form_Handler::process_registration`), the order-confirmation
"create an account" block, `WC_Customer::save()`. wp-admin's Add New User and a
plain `wp_insert_user()` fire neither.

- **The signal is the flow, not the role.** A role allowlist was rejected: just
  `customer` drops a store's own shopper roles (wholesale, VIP), and widening
  it to `subscriber` re-admits exactly the forum/membership accounts this is
  about. `wc_create_new_customer()` lets a plugin swap the role through
  `woocommerce_new_customer_data` and still fires the hook, so custom shopper
  roles keep working **because the role is never consulted** — and no staff-role
  denylist has to be maintained as new roles appear. This deliberately does NOT
  transfer to F3-20's A-filter: that decision is about rec-engine training data
  ("non-shopper accounts are harmless noise"), where the consequence of a false
  positive is noise; here it is a staff address in a marketing list. The
  rec-engine customer path is untouched.
- **Exactly one trigger.** Both hooks fire in the same request for a
  WooCommerce-created account (`user_register` from inside `wp_insert_user`,
  then `woocommerce_created_customer`); the existing per-request `maybe_enqueue`
  dedupe on `automation.welcome:{user_id}` collapses them, and the integration
  case asserts a single enrolment.
- **Contact sync is unchanged.** Who is synced as a contact is still
  `ContactAudience`'s mode-aware decision (F3-48) on both hooks — only the
  welcome ENROLMENT narrowed.
- **Filter `smaily_connect_welcome_eligible`** ( bool $eligible, int $user_id,
  string $source ) is the documented escape hatch: default `true` for
  `woocommerce_created_customer`, `false` for `user_register`. A store whose
  shopper accounts are created outside WooCommerce's flows widens it on
  `user_register`; a store that wants even less narrows it. The filter is
  consulted only when the welcome toggle is on.
- **Known limit, stated rather than engineered around:** an unrelated plugin
  that creates accounts THROUGH `wc_create_new_customer()` is indistinguishable
  from a shopper registering, and still triggers. The criteria are met by
  flow distinction, not omniscience.

**Demonstration:** `tests/Integration/WelcomeTriggerAudienceTest.php` creates
REAL users through the REAL paths on the running store — `wc_create_new_customer()`
plain, with checkout's argument shape, and with a custom `wholesale` role
swapped in through `woocommerce_new_customer_data`; `wp_insert_user()` with
`administrator` / `editor`; `wp_insert_user()` with the default role — and
asserts which of them reach the Smaily transport on the welcome workflow, with
only the transport faked. Confirmed to pin the change by restoring the
`user_register` default to eligible (2/6 fail; 2 more in the unit gate).

**Relationships:** narrows the trigger PRO-1681 marks (`welcome_automation_at`,
unchanged); deliberately does NOT change F3-20's rec-engine A-filter or F3-48's
contact-sync audience; the wizard's trigger description and the merchant docs'
Welcome bullet were corrected in the same commit (both languages).

### PRO-1742 — One accessor owns the "Sync contacts to Smaily" switch, and an OFF answer is actually stored

**Context:** the switch has always been written as
`smaily_connect_subscriber_sync_enabled` (the wizard's save route today, the
pre-wizard settings page before it), but the live sync gated on
`smly_plus_subscriber_sync_enabled` — a key **no version of this plugin has
ever written** (verified across the whole git history). Both default to on, so
nothing looked wrong day to day; a merchant who switched contact sync OFF kept
sending every account change to Smaily. Reproduced on the running store before
any fix: the switch saved off through the real REST settings route, then a new
account + opt-in + profile edit still POSTed two contact rows, and the contact
backfill POSTed as well. This is the third settings-key drift found in a day
(PRO-1683, PRO-1684).

**Decision:** the legacy key is canonical — it is the one every version has
written, so an upgraded store's stored choice is honoured with no migration —
and every surface reads it through one accessor,
`ContactSyncMode::sync_enabled()` (default on, never memoised).

- **Consumers:** the four live gates in `HookHandler` (new account, profile
  update, order-path contact sync, consent change), `ContactAudience`, and
  the wizard's hydration (`EnvDetector`). `SettingsEndpoint`'s own constant is
  now defined AS `ContactSyncMode::OPTION_SYNC_ENABLED`, so the key has
  exactly one spelling in the plugin. The dead `smly_plus_` constant is gone.
- **`ContactAudience` carries the switch, so the backfill honours it too.**
  Switched off, the audience is empty whatever the mode says — the mass walk
  sends nothing, and the "about N of them will be synced" estimate says 0
  instead of promising a sync that will not happen. This keeps the backfill,
  the live hooks and the wizard's number on one decision, and matches what
  the legacy daily cron did (it gated on this same option).
- **An OFF answer is now storable.** `update_option( $key, false )` on an
  option that has never been saved concludes "nothing changed" and writes
  NOTHING — with a default of ON that silently discarded a merchant who
  switched the sync off during the initial wizard. The save route writes
  `'1'` / `''` instead, the same on-disk shape the legacy settings page left.
  Every other flag on that tab defaults to off, where the lost write is
  invisible; only this one needed it.
- **Automations are NOT coupled to it** *(superseded for Welcome by PRO-4093,
  2026-10-16: the welcome follows the shopper's opt-in only where contact sync
  sends the contact, so it sends nothing with the switch off; first-order and
  abandoned cart are unchanged)*. Welcome / first-order / abandoned
  cart keep their own toggles and their own consent basis, which is what the
  merchant docs already promise ("existing contacts and Smaily automations
  are unaffected") — turning contact sync off must not silently disable an
  automation the merchant enabled separately.
- **Known semantic, unchanged:** on the legacy page "never enabled" and
  "never configured" are the same absent option, and absent reads as ON here.
  A store only reaches the new sync path after finishing the wizard, which
  asks the question again with the switch visible — so the wizard's answer,
  not the legacy absence, is what governs.

**Demonstration:** `tests/Integration/ContactSyncToggleTest.php` saves the
switch through the REAL settings route on the running store, then drives the
REAL account hooks and the REAL contact backfill with only the Smaily
transport faked, asserting nothing reaches it when off and the same changes
still do when on; the legacy fixture is written by `Support\LegacySettingsPage`
(`rest_sanitize_boolean`, as that page registered it) rather than by hand.
Confirmed to pin the change: 3 of the 5 cases fail against the pre-fix code.

**Relationships:** same class of bug as PRO-1683 / PRO-1684 and the same
read-side remedy (translate on read, never migrate the stored value); the
audience gate is additive to F3-48's mode policy; the automation decoupling
follows PRO-1682's reading of what each trigger's consent basis is.

### PRO-1716 — "Force opt-in on automation triggers" is retired; a trigger never re-subscribes, in any preset

**Context:** F3-48.4 made the automation `force_opt_in` flag mode-driven and
added one escape hatch: an advanced Step-2 toggle, visible only under the
legitimate-interest preset, that let a store send `force_opt_in=true` — a
welcome / first-order / abandoned-cart trigger would then override an
unsubscribe the contact had made in Smaily. It shipped default OFF and stayed
off: every store that never touched it — which is every store on a fresh
install — already got `false`. Jane's PRO-1645 review asked for it to go, on
the PRO-1678 ground rule that triggering an automation for a non-contact adds
them as an opted-in contact (an accepted constraint) but never overrides an
existing opt-out. Approved by Erkki (2026-08-04).

**Decision:** remove the setting; `AutomationRouter` passes `false` outright.
The surviving behaviour is exactly the default state's, so a store that never
touched the toggle sees no change at all.

- **A store that had it ON loses the override**, deliberately: its triggers
  stop re-subscribing contacts who unsubscribed in Smaily. This is the only
  behaviour change in this work, and it is the point of it. Nothing else about
  the trigger changes — the same workflows fire for the same people, and a
  contact Smaily has never seen is still enrolled.
- **The stored option is left in place** as a harmless orphan (nothing reads
  it). No migration step, no merchant action; `uninstall.php` already sweeps
  every `smly_plus_*` row by prefix, so it needs no cleanup line of its own.
- **The REST route stays tolerant.** A browser holding a cached pre-PRO-1716
  admin bundle still posts `automationForceOptIn`; unknown keys are simply not
  read, so the save succeeds and the retired option is never written again.
- **`Client::trigger_automation()`'s default flipped to `false`** to match its
  two callers, so a future trigger can't opt into re-subscribing by omission —
  which is how the pre-F3-48.4 code sent `true` everywhere.

**Demonstration:** `tests/Integration/AutomationForceOptInTest.php` drives a
welcome trigger through the real queue + flusher with only the transport faked
and asserts `force_opt_in=false` in the three states a live store can be in
(option never saved, saved on, saved off), plus a settings save carrying the
retired field returning 200 and leaving the orphan untouched;
`AutomationRouterTest` pins the same three states at the unit seam, and
`Step2Subscribers.forceOptIn.test.tsx` pins that the control renders nowhere
under the one preset that ever showed it (the wizard and Settings render the
same component).

**Relationships:** narrows F3-48.4 (mode-driven `force_opt_in`) to a constant;
keeps F3-48's other sub-option (`include_guests`) untouched; follows the
PRO-1678 ground rules and Jane's PRO-1645 point 3. The merchant docs site never
documented the setting, so it needed no change.

### PRO-1715 — A contact import with nothing to sync finishes at start(), it does not wait for a tick

**Context:** on a store where nobody is in the contact-sync audience — a fresh
install whose only user is the administrator, a consent-mode store with no
opt-ins, or (since PRO-1742) a store whose "Sync contacts to Smaily" switch is
off — pressing **Start import** left the panel spinning until the merchant
cancelled by hand (Jane's PRO-1645 point 1). The job itself was never the
problem: it completes the moment a batch runs. The problem was the *only* way
out of the `running` state being an Action Scheduler tick. `/backfill/start`
seeded the row as `running` and enqueued an async tick; on a quiet store that
tick can be minutes away (reproduced on the dev store: five ticks queued and
unprocessed), and the panel has nothing to show in the meantime — 0 walked, 0
synced, a spinner that never moves. A store WITH contacts hides this, because
the first tick that does run produces visible progress.

**Decision:** decide "there is nothing to sync" up front and close the run
synchronously, so no store depends on a background tick to be told nothing
happened.

- **`BackfillJob::start()`** asks `has_empty_audience()` (the existing
  `ContactAudience::count_audience()`, the same definition the walk filters
  on) and, when it is empty, marks the freshly-seeded row `completed` right
  away — `processed_count = total_count` (with an empty audience every user
  would have been audience-skipped, so the walk is genuinely finished),
  `synced_count = 0`, `completed_at` now. It also leaves the `_smaily_synced_at`
  freshness markers alone: a run that syncs no-one has nothing to re-sync.
- **`BackfillEndpoint::start()`** reads the row before scheduling and enqueues
  the first tick **only while the row is still `running`** — a tick on a
  finished job would flip it back to `running` and put the merchant in front of
  the same spinner. `Bootstrap::maybe_start_contact_refresh()` (the daily
  refresh) gets the same guard.
- **The admin panel** stops assuming a start means "running": the hook adopts
  the response's status and, when it is already terminal, pulls the real status
  payload. Step 2 then names the outcome — *"Nothing to import — no contacts
  match your synchronization settings."* — instead of "Done — 0 contacts
  synced", which reads like a failure.

**Why not just disable the button at an audience of 0:** the estimate is a
snapshot the panel fetched on mount, and the daily refresh starts runs with no
button involved. Deciding it server-side at start() covers every caller;
the copy change is what the merchant reads.

**Demonstration:** on the running dev store (1 user, consent mode, audience 0)
`/backfill/start` answers `{"status":"completed"}` in ~5 ms with zero ticks
scheduled, and `/backfill/status` carries `audience_estimate: 0`; with one
opted-in user present the same route answers `running` with one tick scheduled
(behaviour unchanged). Pinned by
`ContactBackfillAudienceTest::test_starting_with_an_empty_audience_finishes_the_run_without_a_tick`
(real REST route + real Action Scheduler — fails on the pre-fix code with
`running`), `BackfillJobTest` / `BackfillEndpointTest` at the unit seam, and
`useBackfillProgress` + `Step2Subscribers.backfillCopy` on the JS side.

**Relationships:** completes PRO-1742 (an OFF switch yields an empty audience —
this is what that case now looks like to the merchant); reuses F3-55's audience
estimate as the UI's "nothing to sync" signal; does not touch the rec-engine
backfills, whose `start()` never returns a terminal status. Merchant docs: the
import status table gains the new outcome line in both languages.

### PRO-1717 / PRO-1718 / PRO-1720 — three wizard trims: no premature Campaign Intelligence pitch, the account link where it is needed, no Event Log homework

**Context:** Jane's PRO-1645 walkthrough of the setup wizard (approved by Erkki
2026-08-04) found three places where a step says something the merchant either
cannot act on yet, or no longer needs.

**Decisions:**

- **PRO-1717 — step 3 shows the Campaign Intelligence automations only to a
  connected store.** A store without Campaign Intelligence used to get an upsell
  banner for engine-run automations on step 3, one step before the step that
  introduces Campaign Intelligence and carries the connection form: the same
  pitch twice, the first time with nothing to click. `EngineAutomationsSection`
  now renders `null` when the engine is not connected AND it is not in Settings.
  A connected store's section is untouched. **Settings keeps its upsell** — it
  has no "next step", and that banner's CTA is the pointer to the Campaign
  Intelligence tab. The banner stays reachable in the wizard through one edge
  only: the `not_connected` load failure (boot said connected, the proxy
  disagrees), where "connect at the next setup step" is still the right advice.
- **PRO-1718 — the Smaily account link moved from the last step to the first.**
  It opens `https://<subdomain>.sendsmaily.net`, which is exactly where step 1
  sends the merchant to create the API user; on the closing overview step it
  arrived after the need had passed. It is **removed from the last step**
  (Jane's ask; no reason found to keep it in both places — the overview is a
  read-only summary and Settings → Connection carries the account details for
  later). It renders **only once a subdomain is known**, because the subdomain
  IS the account address — a permanently disabled button on a fresh install
  would say nothing. Consequence: the overview's "Open dashboards" card had one
  possible occupant left, so it renders only when the Campaign Intelligence
  dashboard exists.
- **PRO-1720 — the Event Log advisory is gone from the last step.** It told the
  merchant to watch the Event Log during the first days of operation; nothing
  there needs watching by hand — the health check raises its own admin notice
  linking to the log when something fails — so it was length on the step that
  should read "you're done".

**Alternatives rejected:** keeping a disabled account link on step 1 for
discoverability (a dead control explains nothing); hiding the step-3 section in
Settings too (Settings has no connection step to point at).

**Demonstration:** component tests render each surface both ways —
`EngineAutomationsSection.test.tsx` (wizard + disconnected → empty DOM, no
catalog fetch; wizard + connected → section and triggers unchanged),
`Step1Connect.smailyLink.test.tsx` (opens the seeded subdomain's account, absent
with no subdomain, absent in Settings), `Step6Done.test.tsx` (no Event Log
mention, no Smaily link, rec-engine card only when connected).

**Relationships:** the moved string keeps its PRO-1746 Estonian wording ("Ava
oma Smaily konto →"); catalogs rebuilt with `bin/build-i18n.sh`. The merchant
docs site describes none of the three surfaces, so nothing there became false.

### PRO-1769 — The contact import pages in SQL (`WHERE ID > cursor`), not in PHP after a first page it re-reads

**Context:** `BackfillJob::fetch_users_after()` asked `get_users()` for the
first `$batch_size` users (`orderby ID ASC`, no offset, no cursor) and then
pruned `ID > cursor` in PHP. Tick 1 walked page one correctly; tick 2 asked for
page one AGAIN, filtered every row away as already-past-the-cursor, and the
empty page satisfied `count( $users ) < $batch_size` — the walk's "no more
users" signal — so the job marked itself `completed`. A store with more than
one page of users imported only its first 100 contacts and reported success.
**Reproduced on the dev store before any fix** (151 users, 150 opted in, the
real REST `/backfill/start` + real Action Scheduler ticks, Smaily transport
faked): two ticks, 99 of 150 opt-ins POSTed (`pro1769_001..099`), row
`completed` with `processed_count=100/151`, `/backfill/status` reporting
`{"status":"completed","percent":66,"synced":99,"audience_estimate":150}`.

**Why nobody reported it:** a store whose whole user table fits in one batch —
which is most WooCommerce stores, and every automated test we had (the
integration walk used `process_batch( 200 )` against ~10 users) — behaves
correctly, because the FIRST page is also the last one. On a bigger store the
failure is silent by construction: the panel says *completed*, the first 100
contacts really do arrive in Smaily, and everyone who registers or orders after
that arrives through the live hooks — so the store looks synced. It never
self-heals either: the daily refresh re-seeds the cursor at NULL, re-walks the
same first page (skipping it as fresh) and completes again.

**Decision:** page the walk the way the rec-engine backfills already do —
`SELECT ID FROM wp_users WHERE ID > %d ORDER BY ID ASC LIMIT %d`
(`CustomerBackfillJob::fetch_ids_after()` is the template), then hydrate that
id list through `get_users( include )`. The cursor, the walked count and the
"was this the last page" test all read the ID page, so a user deleted between
the two queries cannot stall the cursor. Audience semantics are untouched:
`ContactAudience::should_sync_user()` still filters each hydrated user
(PRO-1742's switch, F3-48's presets) and PRO-1715's empty-audience fast path
still closes a run at `start()`.

**Alternatives:** an `offset`-based `WP_User_Query` (rejected — a user deleted
mid-walk shifts the window and silently skips someone; the codebase's own
pattern is an id cursor); leaving `get_users()` to do the paging (it has no
"after id" argument, which is what produced the PHP-side prune in the first
place).

**Relationships:** pinned twice — a unit test asserts the stored cursor reaches
the QUERY (`WHERE ID > %d` with the cursor and the batch size as its args), and
`ContactBackfillAudienceTest::test_a_store_with_several_pages_of_users_syncs_every_audience_member`
runs the real walk with a batch size of 2 and asserts every seeded audience
member was POSTed (it fails on the pre-fix code). Re-demonstrated on the dev
store after the fix: 150/150 opt-ins POSTed, `processed 151/151`, `percent 100`;
a single-page store (6 users) still finishes in one tick, unchanged. Nothing in
the merchant docs site described the paging, so nothing there became false.

### PRO-1743 — The legacy readers of the field selection get the interpreter's answer in their own key names

**Context:** PRO-1683/PRO-1684 taught the SYNC to read the merchant's field
selection in both stored shapes (the wizard's list of names, the pre-wizard
settings page's map of name => on/off). Two readers in the legacy
`Smaily_Connect\*` tree were left behind, both still doing
`array_keys( array_filter( $option ) )`: `Profile_Settings::
filter_enabled_fields()`, which decides whether the plugin's Phone / Gender /
Birthday inputs are printed on the WordPress profile, the WooCommerce account
form and the checkout, and `Subscriber_Synchronization::order_optin_subscriber()`,
which builds the contact for a guest who ticks the checkout newsletter box. On
a wizard-configured store that map read matches nothing, so the store could not
COLLECT the very meta the sync had just been fixed to send, and a guest opt-in
went to Smaily without so much as an email address. The forms reader is live
whenever WooCommerce is active and credentials are saved; the opt-in reader
only until the wizard finishes (LegacyHookBridge then strips its hooks).

**Decision:** both read through `SubscriberPayloadBuilder::
effective_selection_legacy_keys()` — the same interpreter, re-expressed in the
LEGACY option key names those readers speak (`user_dob`, not the contact
field's `birthday`). `store_url` / `user_email` / `language` are always in that
answer: the legacy settings page forced all three on and never let them off,
and in the new namespace they are not a merchant choice at all (email and store
are sent unconditionally, language is resolved by ContactLanguageResolver).

**Rationale:** the legacy namespace already calls into the new one where the
logic is shared (`Cron` uses `ContactLanguageResolver` / `AutomationRouter`), so
there was a pattern to follow rather than a bridge to invent. Handing the
readers canonical names instead would have meant a second translation table
inside the legacy tree — exactly the drift that produced this issue.

**Alternatives:** rewriting the two readers to speak canonical names (rejected —
larger diff in code we keep close to upstream, and `user_dob` is the meta key
the form field itself is named after, so the rename would have to stop halfway);
migrating the stored option to one shape (rejected for the third time, same
reason as PRO-1683/PRO-1684 — a read-side fix heals a store however it was
updated, an upgrade routine only heals the stores that run it).

**Demonstration:** `tests/Integration/SubscriberFieldFormsTest.php` renders the
REAL form hooks (`show_user_profile`, `woocommerce_edit_account_form`,
`woocommerce_checkout_fields`) and drives the REAL guest opt-in path on the
running store with only the Smaily transport faked, against both stored shapes;
2 of its 6 cases fail against the pre-fix code (no inputs printed at all; a POST
with no email). Unchanged for a legacy-configured store, including that an
unticked box stays unticked.

**Superseded in part by PRO-4252 (2026-11-13):** the selection now decides the
inputs on the wp-admin user profile only; the checkout, registration and
account details forms no longer get Phone, Gender or Birthday.

**Relationships:** completes PRO-1683/PRO-1684 (the sync side) — the selection
now has exactly one interpreter with two vocabularies. `Data_Handler::
get_user_data()` still reads the option as a map for the registered-user opt-in
path; same class of bug, same pre-wizard-only window, left as a follow-up rather
than folded in.

**PRO-1772 addendum — the fourth reader, and the last known one.** That
follow-up was the same bug one call deeper: `Data_Handler::get_user_data()`
iterated the selection as `foreach ( $options as $field => $enabled )`, so on a
wizard-shaped (list) selection the loop variable is an integer index and every
`switch` case misses. The array it returns is what
`Subscriber_Synchronization::update_subscriber()` POSTs, so the contact reached
Smaily with **no email address and no fields at all** — an API error in the log
and nothing updated. Its reach is wider than the guest opt-in above: the
WordPress profile save (`personal_options_update` / `edit_user_profile_update`),
the WooCommerce account-details save, `woocommerce_created_customer`, and the
registered-user branch of the very opt-in PRO-1743 fixed for guests — all in the
same pre-wizard-Finish window (LegacyHookBridge strips these hooks at Finish).
The one other caller, `Cron::smaily_sync_subscribers()`, is the retired legacy
mass-send: kept for the upstream diff, deliberately never registered (F3-53),
so it is not a live path — but it reads the same method and is now correct
too. **Same decision, same bridge:** it reads
`effective_selection_legacy_keys()`, which its `switch` already speaks
(`user_dob`, `user_phone`, …), so the fix is the one-line read swap and no fifth
translation table. The always-present trio keeps the meaning established above —
and for this reader it is also literally what a pre-wizard store already had,
since the legacy sanitizer forced `store_url`/`user_email`/`language` true.
**Demonstration:** two cases in `tests/Integration/SubscriberFieldFormsTest.php`
drive the registered-customer branch of the real checkout opt-in on the running
store with only the Smaily transport faked (the order's billing email is
deliberately a DIFFERENT address, so the assertion proves the contact is built
from the user's profile). The wizard-shaped case fails against the pre-fix code
(`email` null, payload empty); the legacy-shaped case passes before and after —
behaviour unchanged. With this, every known reader of the field selection goes
through the one interpreter.

### PRO-1686 — A refusal is reported under the cause Smaily gave: the package, the credentials, or an outage

**Context:** when a Smaily account moves to a freemium package, everything the
plugin does stops being permitted — and the plugin reported it as two things it
was not. After an hour the health notice said *"the Smaily API has been
unreachable … until the connection recovers"* (it was reachable, and nothing
recovers by waiting) and the connection test said *"Smaily did not accept those
credentials"* (they were never wrong). Both surfaces knew only a boolean:
`Client::test_connection()` returned false for every kind of failure.

**Probe (live, 2026-08-04, a real freemium account).** Every endpoint the plugin
uses — `autoresponder.php`, `contact.php` (read and `list=1`), `history.php` —
answers `HTTP 403 {"code":227,"message":"A paid package is required."}`. `227` is
Smaily's documented *Paid Plan Required* code
(https://smaily.com/help/api/general/response-codes/) and nothing else produces
it, so it is a POSITIVE plan signal, not an inference. It is returned identically
for the correct credentials, a wrong password, a wrong username and NO
`Authorization` header at all — the package check runs BEFORE authentication.
Two neighbouring shapes for contrast: a subdomain that does not exist answers
`404` with an empty body; there is no `WWW-Authenticate` header anywhere.

**Decision:** one classifier, `Smaily\RefusalReason::classify()`, reads a failed
request and names the cause — `PLAN_BLOCKED` (Smaily code 227, whatever HTTP
status carries it), `CREDENTIALS_REJECTED` (any other 4xx bar 429, including the
404 a wrong subdomain gives — the subdomain is part of the credential triple the
merchant typed), `UNREACHABLE` (429, 5xx, transport error). `ApiException` now
carries Smaily's own body code alongside the HTTP status, `Client::
test_connection(): bool` became `check_connection(): string`, and both merchant
surfaces phrase their own message per cause: the connection test's `error`
string and the health notice's key (`smaily_plan_blocked` /
`smaily_credentials_rejected` / `smaily_down`). A stated refusal is raised at the
NEXT health check instead of after the hour's grace — Smaily already gave the
answer and it reads the same in an hour; only the "might be a blip" case still
waits. Nothing is stored: the cause is recomputed each run, so the moment Smaily
answers again the stamp and the notice go, with nothing to re-enter.

**Rationale:** the plan case is not indistinguishable from bad credentials, so
the honest-but-vague "one message naming both causes" fallback was not needed —
but the ORDER matters and is stated in the message: while a package blocks the
account the credentials cannot be checked at all, so the plan message never
implies the credentials are known good.

**Alternatives:** teaching RetryPolicy about plan blocks (rejected — a 403 is
already correctly permanent there; this is a messaging layer, and duplicating
the classification into the retry decision would give one fact two owners);
keeping `test_connection(): bool` alongside the new method (rejected — it would
have had no callers left); an extra "wrong subdomain" message for the 404
(rejected — the merchant typed the subdomain in the same credential form).

**Demonstration:** live against the freemium account through the REAL plugin
path (`bin/walk-pro1686-plan-block.php`, run inside wp-env with the credentials
piped over STDIN): `connection_check: plan_blocked`, the Test-connection button's
answer, and the rendered admin notice naming the package.
`tests/Integration/SmailyPlanBlockedNoticeTest.php` replays that exact 403/227
answer through the real health check plus the credentials and outage cases, and
covers the restore half with the transport answering normally again (3 of its 4
cases fail against the pre-fix code). Restoring the plan on the live account is
human acceptance — the plugin half is proven by the restore test.

**Relationships:** sits on top of PRO-1685 (a plan-blocked 4xx lands in that
policy's permanent branch, which stays correct and untouched); the Event Log
reason a failed row carries now includes `(Smaily code 227)` so the same
refusal reads the same way in the log.

### PRO-1710 — A recommendation id is a UUID or it is not attribution: validated where it enters AND where it leaves

**Context:** the engine validates an order's `smaily_rec_id` as
`z.string().uuid()`, **per order** (D6) — one order carrying anything else is
permanently rejected with an `errors[]` entry while its batch mates go through.
The plugin's landing capture deliberately accepted any bounded id token
(`^[A-Za-z0-9._-]{1,64}$`, F3-46: "don't hard-fail if the engine's rec_id shape
ever changes"), and the mock never inspected the field. So a visitor landing
with a hand-typed, truncated or crafted `?smaily_rec=` value got it cookied,
stamped onto their order at checkout, and **that order never reached the
engine** — silent loss of a real purchase, with every gate green.

**Decision:** one definition of the shape (`Smaily\Connect\Smaily\RecEngine\
Support\RecId`, the engine's zod-v3 uuid regex verbatim) enforced at BOTH ends
of the cookie's life:
- **capture** — `LandingCapture` (and its JS twin `RecEngineClient::
  captureUrlParams`, which writes the same cookie) refuses to cookie a non-UUID
  `smaily_rec`; the landing is then simply un-attributed. The `utm_content`
  fallback already required this shape and keeps it, now from the same source.
- **send** — `OrderPayloadBuilder` omits a non-UUID `_smaily_rec_id` from the
  wire object and lets the order ingest un-attributed (a WP_DEBUG line records
  the drop; the F3-44 exchange on the queue row shows what actually went out).
  The stored meta is NOT rewritten — merchant data is left as it is.
The mock now returns the same per-order D6 error the live route does
(`field: smaily_rec_id`, `message: "Invalid uuid"`), so this class of drift
can't hide again. `smaily_vt` is untouched: the visitor token is an opaque
engine string, not a UUID.

**Rationale:** the send-side half is not redundant with the capture-side fix —
a cookie already sitting in a shopper's browser on a live store cannot be
reached by a plugin release, so without it every such shopper's NEXT order
would still be rejected. Between the order and the attribution, the order wins:
attribution is an optimisation, an ingested order is the data the whole product
runs on. And the capture-side half is not redundant with the send-side one
either — it stops the junk value from ever being persisted, so nothing
downstream has to know about it.

**Alternatives:** validating only at capture (rejected — leaves live stores
poisoned indefinitely); validating only at send (rejected — keeps writing
known-bad cookies and shifts the fix onto every future consumer of that
cookie); sending the junk value and letting the engine reject the order
(rejected — that IS the bug); stripping the bad meta off the order (rejected —
rewriting a merchant's order records to work around a wire constraint is a
bigger promise than the problem needs); waiting for the contract to type the
field (PRO-1713 — the live route is the authority, and waiting would leave
orders failing meanwhile).

**Demonstration:** `RecEngineOrdersTest` drives the real chain on the running
store — the server-side landing capture, a real WooCommerce order, the real
classic-checkout stamping and a real flush against the mock: a junk landing
leaves no meta and the order ingests un-attributed, a genuine UUID rides through
to the wire exactly as before, and a junk value ALREADY on order meta is dropped
at send. The two junk cases fail against the pre-fix code (the second one comes
back `failed` — the now-honest mock D6-rejects the order, which is precisely the
production symptom). A fourth test posts the raw shape through `Client::
ingest_orders` to keep the mock pinned to the engine's validation.

**Relationships:** narrows F3-46 (the capture that was deliberately permissive);
mirrors the PRO-1498/PRO-1506 pattern of repairing at BOTH enqueue and flush
time for the same reason (a row/cookie captured before the fix can't heal
itself). §6 browse carries the same engine constraint and is out of scope here —
the plugin's JS never puts a rec id on a browse event, and since PRO-1712 the
`/relay` whitelist strips a client-supplied one too.

### PRO-1633 — A return is a property of the ORDER, re-derived on every send; a line comes back only in full

**Context:** contract v1.8.0 §5 documents three line-level return fields
(`returned_at`, `return_reason_standardised`, `return_reason_raw`) and the
engine derives a FULL refund itself from `status: "refunded"`. A WooCommerce
**partial** refund is the case nothing else covers: it fires no webhook and
does not change the order status at all, so an order with one line sent back
looked identical to one nobody returned. §5 also warns that items are **fully
replaced on re-ingest** — a later sync that omits `returned_at` ERASES the
return, and the engine has no way to notice.

**Decision:**
- **Derive, never carry.** `OrderPayloadBuilder` reads the order's own refunds
  (`WC_Order::get_refunds()`) on every build and stamps the return fields from
  them. The refund event supplies nothing but a nudge — the queue row stays
  payload-less. The sender obligation is then satisfied by construction: the
  live hook, a flusher retry and the order backfill all build through this one
  class at send time, so every future sync re-derives and re-sends the same
  return. It also means a store that switches this on later carries its
  historical returns automatically, on the next sync of each order — no
  backfill of refunds was written, and none is needed.
- **One new binding.** `woocommerce_order_partially_refunded` → an
  `order.upsert` row (`OrderHookHandler::on_order_partially_refunded`,
  registered in Bootstrap). A FULL refund needs nothing: it flips the order to
  `refunded`, which the existing status hook already resyncs, and the engine
  derives all-lines-returned from the status either way.
- **A line is returned only when the WHOLE quantity has come back.** Refunded
  quantities accumulate across several refunds; the refund that completes the
  return supplies the date (IsoDate `Z` — F3-21) and the reason.
- **`return_reason_raw` is WooCommerce's merchant-side refund reason**,
  trimmed, capped at 500 chars, omitted when blank.
  **`return_reason_standardised` is never sent** — WooCommerce has no
  structured return taxonomy anywhere, and §5 is explicit that keyword-guessing
  free text into the enum is worse than sending nothing.

**Rationale:** the alternative — treating the refund event as the source and
storing what we sent — would need its own persistence, would drift from the
merchant's actual refund records, and would break the moment a refund is
edited or deleted in the admin. Reading the order is the only source that
cannot disagree with itself. The cost is one extra `get_refunds()` query per
order built (WC caches it per order); acceptable next to the order + items
reads already happening.

**The one-of-three question, and why it is answered conservatively:** the
contract types `returned_at` per LINE and offers no per-quantity mechanism, so
a line of qty 3 with 1 refunded has no honest representation. Its consumers
(180-day same-SKU suppression, the "was it kept?" trigger preconditions) read
the field as "the customer does not have this" — which is false while the
customer kept 2. So a partly-refunded quantity stays **kept**, and the signal
is under-reported rather than wrong. Whether the engine would rather have the
line flagged (or gain a `returned_qty`) is an open question for the engine
team, filed alongside this work; it is a widening, not a reversal, so it does
not block. An **amount-only** refund (no line quantity — a goodwill or
price-adjustment refund) likewise marks nothing: the money moved, the goods did
not.

**Best-effort, by design:** stores that process refunds outside WooCommerce
send nothing here, and §5 says NULL means "kept", which is the correct default.
A refund DELETED in the admin still leaves its return standing in the engine
until the order's next sync re-derives it — accepted (no
`woocommerce_refund_deleted` binding was added), because the derivation
self-heals on any later sync and a deleted refund is rare.

**Demonstration:** `RecEngineOrdersTest` drives the real chain on the running
store — a real `wc_create_refund()` partial refund, the real
`woocommerce_order_partially_refunded` binding, the real flusher, the mock
engine: the order status is asserted unchanged, the refunded line arrives with
a `Z`-form `returned_at` + the reason, the untouched line arrives clean, and a
LATER status-driven sync still carries the same `returned_at` (the erase case).
The mock now rejects a non-`Z` `returned_at` per order, like every other engine
datetime. `bin/walk-pro1633-return-signals.cjs` mirrors it against the live
sandbox engine.

**Relationships:** implements contract v1.8.0 §5 (PRO-1597); extends the F3-21
IsoDate rule to the first datetime we put on a line; the derive-at-send-time
shape is the same reasoning as F3-42's "read the status fresh at flush".

### PRO-1767 — Attribution capture loads whenever the store is CONNECTED, as its own tiny bundle

**Context:** the browser-side attribution writer is consent-independent
(PRO-1388) and exists precisely because a full-page cache serves a campaign
landing without ever executing PHP, so `LandingCapture` never runs on it. But
the script carrying that writer — the full browse runtime `sc-runtime.js` — is
only enqueued when browse tracking is ON. A connected store with browse
tracking off (the default) plus a page cache therefore had **no attribution
writer at all**: PHP was skipped by the cache, and the JS was never loaded. The
sibling Shopify and Magento plugins write these cookies client-side
unconditionally for exactly this reason (2026-08-04 cross-plugin assessment).

**Decision:**
- **A second, attribution-only storefront bundle** — `public/js/landing.ts` →
  `dist/public/js/sc-landing.js` — enqueued by `StorefrontBeacon` when the
  engine is connected and the full runtime is NOT loaded. It does one thing:
  read the campaign params, write the three first-party cookies, strip the
  params. No transport, no consent surface, no session cookie; its boot blob
  (`window.smailyConnectLanding`) carries cookie names, param names and TTLs and
  not even the `/relay` URL. ~1.2 kB.
- **Mutually exclusive with the runtime**, decided at enqueue time
  (`is_attribution_only_enabled()` returns false whenever `is_enabled()` is
  true). When browse tracking is on, the runtime's own
  `captureUrlParams()` does the capture as before — so the cookies are never
  written twice and neither writer needs to know about the other.
- **One implementation, shared:** `public/js/lib/attribution.ts` holds the
  capture (incl. the PRO-1710 UUID check on the rec id) and the cookie write;
  `RecEngineClient.captureUrlParams()` now delegates to it. Two writers of the
  same cookies must not be able to drift.
- **Its gate is LandingCapture's, not the beacon's:** connected + the
  `smaily_connect_capture_attribution` master switch, and no WooCommerce check
  (a campaign link can land on any page). Browse telemetry keeps its own
  unchanged gate — the browse toggle plus marketing consent.

**Rationale:** the alternative was to load the full runtime on browse-off stores
with a "capture only" flag. Rejected: it ships an event pipeline, a consent
reader and a proxy URL to a store that has switched all of that off, which is
both a bigger ad-block target and a much harder thing to defend when a merchant
asks what the script does. A 1.2 kB writer with no send path is answerable in
one sentence. Honouring the existing master switch (rather than adding a second
one) means a merchant who deliberately turned attribution cookies off does not
silently get a new writer from an update.

**Build consequence (a trap worth naming):** because both bundles import the
shared module, they must be built in SEPARATE vite passes (`--mode landing`,
chained from every `build*` script). Verified 2026-08-05: in one pass Rollup
hoists the shared module into `dist/shared/attribution-<hash>.js` and gives BOTH
bundles a top-level `import` — at which point neither loads as the classic
`<script>` `StorefrontBeacon` enqueues, silently breaking browse tracking too.

**Demonstration:** on the running dev store (connected, browse tracking off) a
storefront request returns the `sc-landing.js` tag and the
`window.smailyConnectLanding` blob, with no `sc-runtime.js`. The integration
suite pins the whole enqueue matrix (off+connected → writer only; on+connected →
runtime only; disconnected → neither; master switch off → neither), and vitest
covers the shared capture standalone, including the junk-rec-id refusal.

**Relationships:** completes F3-46 / PRO-1388 (the server-side capture stays as
the non-cached path — the two are deliberately redundant); keeps PRO-1710's UUID
rule in the one place both bundles read; keeps the F3-41 naming rule (`sc-`
prefix, no tracker keyword) for the new browser-visible file; does not touch
F3-50 browse-consent gating in any way.

### PRO-1712 — the deprecated browse attribution hints leave the `/relay` whitelist

**Context:** contract v1.7.0 deprecated `smaily_rec_id` and `smaily_ctx` on
browse events to accept-and-ignore — the engine dropped both columns
(migrations `0080`/`0081`) and deleted the 4th-priority attribution fallback
they fed, which had never matched a purchase in production. Both are
client-originated (read from the cookies a campaign landing writes) and
therefore spoofable with no server-side verification: exactly the class
PRO-1486 closed for `customer_email`, left open here because the engine still
accepted the fields and nothing was known to break. That was the last argument
for keeping them.

**Decision:** `smaily_rec_id` and `smaily_ctx` are removed from
`BeaconEndpoint::EVENT_FIELDS`. A client-supplied value on the `/relay` POST
is dropped by the whitelist like any other unrecognized field, before the
batch is forwarded.

**Rationale:** the engine no longer persists or consults either field, so
forwarding a client-supplied value buys nothing and keeps a spoofing surface
open for free. Our own JS client never sent them (`rec-engine-client.ts`
`enrich()`, F3-49), so normal browse traffic is byte-identical on the wire —
the strip only removes values a hand-crafted request injected. Rec attribution
is untouched: it rides the ORDER path (`smaily_rec_id` on §5, from the cookies
`LandingCapture` writes and `HookHandler` stamps onto the order), never the
browse event.

**Scope:** the same caveat PRO-1486 records still holds — this whitelist
governs the browse-event POST only; a future recommendations-GET proxy needs
its own field handling rather than reusing `validate_batch()`.

**Tests:** unit
(`BeaconEndpointTest::test_deprecated_attribution_hints_are_stripped`) pins the
whitelist strip; integration
(`RecEngineBrowseProxyTest::test_deprecated_attribution_hints_never_reach_the_engine`)
proves over the real `/relay` path that neither field reaches the mock engine
while the event still forwards with its legitimate `smaily_visitor_token`.

**Relationships:** PRO-1486 (the precedent and the follow-up this closes),
F3-49 (client-side data-minimization — this is its server-side enforcement for
the last two fields), PRO-1524/PRO-1465 (the engine-side deprecation that made
the fields worthless on the wire).

### PRO-1878 — `checkout_complete` flushes immediately, everything else keeps the 30s window

**Context:** browse events buffer in memory for `batchWindowMs` (30s) or until
`pagehide` fires, where `flushOnUnload()` sends them with `sendBeacon`. That is
fine for every page a shopper stays on — but `checkout_complete` fires on the
order-received page, which shoppers close within seconds. The event therefore
depended almost entirely on the pagehide path, which is best-effort (a killed
tab, a blocked/failed `sendBeacon`, a browser that never fires the handler), and
the engine measured only ~52% of orders producing a `checkout_complete`. That
asymmetry against `checkout_start` — which is unaffected, shoppers linger on
checkout past the timer — is the one genuine plugin-side loss in the PRO-1878
investigation.

**Decision:** `RecEngineClient.track()` sends immediately (the existing
`flush()`) when the tracked event is `checkout_complete`
(`IMMEDIATE_FLUSH_EVENT`), instead of scheduling the batch window. All other
event types are untouched.

**Rationale:** the buffer exists to avoid a POST per browse event on a browsing
session; the order-received page is the end of the session and produces exactly
one event, so batching buys nothing there and costs a measurable share of the
conversions. Reusing `flush()` rather than adding a second transport keeps the
consent gate (`flush()` still drops the buffer when consent is absent — no
consent still means the event never leaves the browser) and the retry/in-flight
semantics identical. No double-send: `flush()` clears the pending timer and
takes the buffer synchronously before its first `await`, so a `pagehide` landing
mid-flight finds an empty buffer and sends nothing; the in-flight request is
`keepalive`, so unload does not kill it.

**Alternatives:** (a) `sendBeacon` on `checkout_complete` — same reliability
question we are trying to escape and a second transport to keep consistent; (b)
a shorter window for the whole client — degrades batching on browsing pages for
one event's benefit; (c) covering `checkout_start` too — not needed, shoppers
stay on checkout well past 30s, and it would trade batching away for nothing.

**Tests:** vitest (`rec-engine-client.test.ts`) pins the immediate POST, that it
takes the whole buffer with it, that no second send happens on pagehide or the
timer, that `checkout_start` still waits the full 30s, and that a
consent-less `checkout_complete` still sends nothing.

**Scope:** capture-side only. PRO-1878 stays open — the remaining question (how
the engine counts/joins these events) is engine-side.

**Relationships:** F3-24 (browse-beacon architecture and the batch window this
narrows), F3-50 (the consent gate, unchanged), browse browser-timing is still
not live-walk-coverable (the CLAUDE.md note stands — this changes WHEN the
buffer is sent, not when the browser fires the event).

### PRO-1896 — Both attribution writers accept exactly the same values, and an over-cap cookie is dropped, never trimmed

**Context:** the two writers of the same three first-party attribution cookies
disagreed. `LandingCapture::resolve()` (PHP) shape-checks all three —
`RecId::is_valid()`, `/^vt_[A-Za-z0-9]{1,64}$/`, `/^[A-Za-z0-9._-]{1,64}$/` —
while `public/js/lib/attribution.ts` only ported the rec-id UUID rule
(PRO-1710), taking `smaily_vt` / `smaily_ctx` at any value and any length.
PRO-1767 turned that asymmetry from theoretical into reachable: `sc-landing.js`
now loads on browse-OFF stores, whose only writer used to be the strict PHP
one. A crafted landing URL could plant an arbitrary/oversized value in a
30/365-day cookie that rode to order meta and onto the §5 orders wire (delta
security audit 2026-08-07, Medium §1).

**Decision:** (a) `attribution.ts` gets `VISITOR_TOKEN_PATTERN` /
`CONTEXT_PATTERN` mirroring the PHP regexes verbatim, applied through the same
per-slot `isValid` the rec-id already used — an off-shape value is refused the
cookie while the param is still stripped from the URL. (b)
`HookHandler::save_attribution_cookies_to_order()` caps each cookie at the
longest value its shape can hold (`ORDER_META_MAX_LENGTH`: rec_id 36,
visitor 67, context 64, session 64) and **drops** anything longer.

**Rationale:** the capture fix cannot reach a cookie already in a browser — a
value planted before this ships outlives it by the cookie's 30/365-day TTL, so
the send path needs its own backstop (the same two-ended reasoning as
PRO-1710). Dropping rather than truncating, because a trimmed token is a
plausible-looking wrong value: it would reach the engine as if it were real
attribution, where an absent field is simply an un-attributed order. The
session id gets the generous 64 bound rather than an exact UUID length because
nothing shape-checks it anywhere; the cap is there to bound a planted value,
not to type the field.

**Alternatives:** (a) validate on the send side only — leaves the oversized
`Cookie` header on every subsequent request to the store, the audit's second
impact; (b) truncate to the cap — see above; (c) share one regex source across
PHP and TS — there is no build step joining them, so the pattern is duplicated
with a comment naming its twin, exactly as `RecId` / `REC_ID_PATTERN` already
are.

**Relationships:** PRO-1710 (the rec-id half of the same rule, and the
drop-don't-guess precedent), PRO-1767 (why the gap became reachable), F3-46
(the server-side capture this mirrors).

### PRO-1942 — The orders wire shape-checks all four attribution signals at send time, from one shared definition

**Context:** `OrderPayloadBuilder::build()` validated `smaily_rec_id` (PRO-1710)
and forwarded `smaily_visitor_token` / `smaily_rec_ctx` / `session_id` to the §5
orders wire on a bare non-empty check. PRO-1896 bounded what can be *stamped*
onto an order from now on, but a value stamped before it shipped is already on
orders in the queue, and those retry through the flusher for the queue's
lifetime — the send path had no shape rule of its own for three of the four.

**Decision:** a new `Support\AttributionShape` holds the visitor-token and
context regexes (the LandingCapture definitions, moved not copied — LandingCapture
now calls it), plus `is_session_id()`, and `OrderPayloadBuilder` checks all three
at send time. An off-shape value is **omitted** from the payload, with a
shape-only DebugLog line; the rest of the order sends normally and the meta is
left on the order untouched.

**Rationale:** the exact twin of the PRO-1710 treatment, and the same
one-definition-two-ends move `RecId` already made — the drift this closes existed
precisely because the shapes lived only in the capture path. Omit rather than
truncate for PRO-1896's reason: a trimmed token reaches the engine as if it were
real attribution. `session_id` keeps PRO-1896's deliberately generous bound (the
context charset, 64) rather than the UUID its producers actually emit — nothing
has ever enforced a shape on it, and a rule stricter than the consumer's would
drop values the engine accepts.

**Alternatives:** (a) duplicate the two regexes in the builder — rejected, that
is the drift being fixed (the PHP↔TS duplication in PRO-1896 stands only because
no build step joins those two languages); (b) sanitise/truncate to shape — see
above; (c) rely on the PRO-1896 order-meta cap alone — it is length-only, cannot
reach values already stamped, and length is not shape.

**Relationships:** PRO-1710 (the rec-id half, and the pattern this copies),
PRO-1896 (the capture-side cap and the 64-char session bound), F3-46
(LandingCapture, the capture-side owner of these shapes).

### PRO-1949 — Source maps are stripped from the release ZIP; the readable source is the public GitHub repo (DECIDED by Erkki 2026-08-10)

**Context:** PRO-1781 kept the TypeScript sources out of the ZIP
(`publicDir: false` + `/public/js*`, the counterpart of `/admin/src*`), and
justified it with "the readable source stays in the bundles' source maps". But
a vite map embeds the very same sources via `sourcesContent` —
`dist/admin/admin.js.map` alone is ~966 kB of a ~1.14 MB ZIP — so the
exclusions saved almost nothing and shipped the source anyway, in a shape no
merchant benefits from.

**Decision:** strip them. `.zipignore` excludes `*.map`, and `composer run
package` runs `package:strip-map-refs` over the staging tree (a `sed` that
deletes the `//# sourceMappingURL=` trailer line from every staged `*.js`), so
the shipped bundles carry neither the maps nor a dangling reference to them.
`vite.config.ts` keeps `sourcemap: true` — local builds are unchanged and stay
debuggable; the strip happens only at packaging.

**Rationale:** the wordpress.org expectation of readable source is met by the
public GitHub repo (a link a reviewer can read, diff, and clone), not by a
966 kB blob a merchant downloads with every update. Doing it at packaging
rather than at build time is what makes it unforgettable: no `SMAILY_RELEASE=1`
flag to remember, and a release cut can never accidentally ship maps because it
built the bundles a different way.

**Alternatives:** (a) keep the maps as the reviewer-readable source — rejected
above, it is a ~6× ZIP for an audience of approximately nobody; (b) build the
release with `sourcemap: false` — same ZIP, but it needs a release-only flag
that is exactly the kind of step that gets skipped, and dev builds lose maps if
the flag becomes the default; (c) exclude `*.map` in `.zipignore` only —
leaves every shipped bundle ending in a trailer pointing at a file that is not
there.

**Relationships:** PRO-1781 (the source exclusions this completes, and the
"maps carry the source" claim it supersedes), F3-41 (the shipped bundle names
the strip runs over).

### PRO-2277 — The release workflow builds the shippable ZIP; on the official repo the CI build is the authoritative one, tagged with the plain version (2026-09-03)

**Context:** the plugin ZIP is not `composer run package` — it is a six-step
build (admin vite pass, the chained landing pass, `wp-scripts` blocks, the i18n
catalogs incl. the fixed-name admin-bundle JSON, a `--no-dev` vendor tree,
then the package). `release.yml` ran three of those steps: no vite build at
all, a `compile-translations` that calls a bare `wp` not on PATH (wp-cli is at
`vendor/bin/wp`) and would not produce the admin-bundle JSON name anyway, and
the DEV vendor tree. Every release so far was therefore cut by hand from the
sequence in CLAUDE.md. That was liveable while releases went to a fork; it is
not liveable for the official `sendsmaily` repo, where the publish path is
"create a release → CI attaches `smaily-connect.zip` → `./release.sh -u
sendsmaily` pushes that asset to wordpress.org SVN" — a broken asset there
installs silently broken on merchant stores.

**Decision:** `release.yml` now runs the documented local sequence end to end
and gates the result with `bin/verify-release-zip.sh`, which asserts the
required build outputs are present, the development-only material is absent, no
shipped bundle keeps a `sourceMappingURL` trailer, the archive root is
`smaily-connect/` (what `release.sh` copies into the SVN trunk), and the
version is internally consistent. On the official repo the CI ZIP is the
authoritative artifact. **The release tag there is the PLAIN version
(`3.11.2`), no `v` prefix** — that is what `release.sh` builds its download URL
from and what upstream history uses; a tag that does not equal the plugin
header version fails the run before anything is uploaded. A leading `v` is
tolerated so the fork's own `v3.x` habit cannot break a run, but the plain form
is the convention. `workflow_dispatch` builds and verifies the same ZIP and
uploads it as a workflow ARTIFACT only — a dispatch never writes to a release.

**Rationale:** the failure mode being closed is silent, not loud — a ZIP
missing `dist/admin/admin.js` installs fine and simply has no admin UI, and a
ZIP carrying the dev vendor tree ships phpunit to merchants. A gate that runs
in the same job that produces the artifact is the only place that cannot be
skipped. Keeping the verification in a script rather than inline YAML is what
lets the local sequence be checked with the identical rules, which is how the
CI build is held to the local one.

**Alternatives:** (a) keep building locally and hand the maintainer a ZIP —
rejected, it makes every official release depend on one machine's toolchain and
on remembering six steps in order; (b) inline the checks in the workflow —
rejected, they would then only ever run in CI, and the local sequence (still
the reference build) would have no gate; (c) run `composer run
compile-translations` in CI — rejected, it does not produce the admin-bundle
JSON under the name WordPress requests, so the admin UI would silently fall
back to English.

**Relationships:** PRO-1949 (the `sourceMappingURL` strip the verifier
enforces), PRO-1781 (the source exclusions it enforces), PRO-1196 (the
wordpress.org publish path this unblocks).

### PRO-2281 — The official repository is the working repository; the fork is archived history (2026-09-03)

**Context:** the v3 rewrite was built in the fork
`erkkimarkus/smaily-wordpress-plugin` because there was no write access to
`sendsmaily/smaily-wordpress-plugin`. Maintainer access was granted 2026-09-02
and PR #135 folds the rewrite into the official repository, so from the merge
on there are two addresses for the same plugin with no rule saying which one is
real. That ambiguity has already cost us once at merchant level: `readme.txt`
still pointed at the fork's releases page for the 1.x/2.x version history
(PRO-2280).

**Decision:** after PR #135 merges, the official repository's `main` is the
working repository — development, issues, releases. The fork is archived
read-only as history (its releases stay readable; nothing new is cut there).
Releases are created in the official repo under a **plain** version tag
(`3.11.2`, no `v` — PRO-2277), the release workflow builds and verifies the
ZIP, and `./release.sh -u sendsmaily` publishes it to wordpress.org. The first
official release is a fresh 3.11.2, not a re-tag of the fork's 3.11.1 (main has
behaviour changes since that tag). The developer docs follow: `README.md`'s
clone address and distribution sentence, the CLAUDE.md release runbook and
`docs/DEVELOPER.md` name the official repo, and the fork flow (`v`-prefixed
tag, `--repo erkkimarkus/…`, a hand-uploaded ZIP) is marked HISTORY rather than
offered as an alternative.

**Rationale:** one canonical address. wordpress.org distribution is the goal
(~2,000 existing installs update from there), and the SVN publish reads the
official repo's release asset — a second live address invites exactly the drift
the readme showed, where a merchant or a developer is sent to a repository that
no longer receives the work.

**Alternatives considered:** (a) keep developing in the fork and merge upstream
per release — rejected, it makes every release a merge and keeps two histories
diverging for no benefit now that access exists; (b) delete the fork — rejected,
its releases and issue history are the record of the rewrite, so read-only
archive rather than removal.

**Relationships:** PRO-1196 (the upstream merge this closes the loop on),
PRO-2277 (the CI build + plain tag it depends on), PRO-2280 (the readme address
fix that surfaced the two-address problem), F3-35 (the `Update URI` opt-out that
was removed ahead of the merge).


### PRO-2286 — The connection test reuses the stored password, but only for the account it is stored for (2026-09-04)

**Context:** the PRO-2285 upgrade rehearsal found that a store upgraded from the
wordpress.org 2.0.0 package cannot get past the wizard's Step 1. Its legacy
credentials carry over and keep syncing, but
`smly_plus_default_connection_verified` is only ever written by a new-code
save, so `smailyConnected` hydrates false and the merchant lands on an empty
password field — and the
password is never sent to the browser. Steps 2-6 stay locked until "Test
connection" succeeds, and `TestConnectionEndpoint` rejected an empty password.
The save path had always treated an empty inbound password as "keep the stored
one"; only the test had not, so a merchant without the API password had to mint
a new Smaily API user to finish setup. ~2,000 stores take this path when 3.11.2
reaches wordpress.org.

**Decision:** `password` becomes optional on the test-connection route. When it
arrives empty, the endpoint tests with the password stored for the DEFAULT
account — but only when the submitted subdomain and username still equal that
stored set; otherwise it answers exactly as before ("Subdomain, username, and
password are required."). A stored password Smaily no longer accepts produces
the ordinary rejection response. `EnvDetector::saved_settings()` publishes one
new boolean, `smailyHasStoredPassword`; the wizard enables the Test button with
an empty password only while that flag holds and the account on screen is still
the hydrated one. The upgraded store is NOT auto-marked connected, and the save
path is unchanged.

**Rationale:** the subdomain + username match is what keeps the fallback
honest — a merchant typing a different account into the fields is testing THAT
account, and must never be told it works because the previous one still does.
Auto-marking an upgraded store as "connected" without a test was rejected for
the same reason in reverse: the whole value of Step 1 is that the merchant is
shown, before anything is saved, that the credentials the store will actually
use authenticate today. Legacy credentials can be stale (rotated in Smaily, on
a package that lost API access — PRO-1686), and silently unlocking Steps 2-6 on
their mere presence moves that discovery to the first failed sync.

**Alternatives considered:** (a) mark an upgraded store connected when a
credential set exists — rejected, above: it trades a real check for a guess;
(b) send the stored password to the browser so the field can be pre-filled —
rejected, secrets never reach the browser (CC-3); (c) accept the fallback for
any submitted subdomain/username — rejected, it would report success for an
account that was never tested.

**Relationships:** CC-3 (secrets never leave the server), PRO-2285 (the
rehearsal that found it), PRO-1686 (why a failed test needs its own reason),
PRO-2287 (the other rehearsal finding, the daily sync gate).


### PRO-2287 — The daily contact-sync tick waits for the setup wizard (2026-09-04)

**Context:** the PRO-2285 upgrade rehearsal found that a store upgraded from
2.0.0 makes a real Smaily API call before the merchant has finished the wizard:
the legacy credentials carry over, and the daily `smly_plus_contact_sync` tick
ran its reconcile + contact-refresh against them with no gate. The live
checkout/registration path is gated (`HookHandler::gate_closed()` — the legacy
hooks own live sync until Finish), and the legacy daily mass-send is retired on
upgrade by design (F3-53/F3-48.3), so the daily tick was the one scheduled
outbound caller on an unconfirmed store — and `docs/MIGRATION.md` promised
"contact sync continues uninterrupted" without saying which sync.

**Decision (Erkki, 2026-09-03):** `Bootstrap::on_contact_sync_tick()` returns
early — logging `[smaily-connect contact.sync] skipped: setup not completed` —
while `smly_plus_setup_completed` is false, the same option the live hooks read.
Both steps are skipped, so no Smaily call and no contact-refresh scheduling
happen. The daily catch-up resumes on the next tick after the wizard is
confirmed. `docs/MIGRATION.md` and the merchant docs site now say exactly that:
live syncing continues through the upgrade, the daily catch-up resumes after
setup is confirmed.

**Rationale:** the gate belongs at the tick, not inside `ContactReconciler` or
`BackfillJob` — both are also driven by the wizard's own Backfill UI and the
REST route, where the merchant has explicitly asked for the work. An upgraded
store should make no scheduled outbound call until its operator has seen and
confirmed the settings that call is made under; that is the same promise Step 1
makes about credentials (PRO-2286).

**Alternatives considered:** (b) keep the daily tick running on the carried-over
credentials — rejected: it syncs on settings the merchant has not reviewed and
contradicts the "legacy owns sync until Finish" split; (c) bridge the legacy
daily catch-up for the window — rejected: that is exactly the F3-47 site-locale
language clobber F3-48.3 retired, and it would resurrect a retired code path for
a window measured in days.

**Relationships:** F3-48.3 (the tick stopped bridging the legacy mass-send),
F3-53 (why a retired legacy cron must find nothing to fire), PRO-2285 (the
rehearsal that found it), PRO-2286 (the other rehearsal finding), P1 #1 /
`HookHandler::gate_closed()` (the live-path gate this mirrors).


### PRO-2292 — The setup-completed flag has one accessor, `SetupState::completed()` (2026-09-04)

**Context:** the wizard-completion flag `smly_plus_setup_completed` gated six
things — the live checkout/registration sync (`HookHandler::gate_closed()`), the
cart tracker, the abandoned-cart sweeper, the Settings screen redirect, the
`EnvDetector` hydration and, since PRO-2287, the daily contact-sync tick — and
every one of them read the option raw with its own spelling. `HookHandler` kept
the key in a *private* const, so nothing else could reuse it even if it wanted
to. That is the shape of the PRO-1742 bug: a gate reading a key nothing ever
wrote, invisible until the one merchant it bites reports it.

**Decision:** one public accessor, `Smaily\Connect\Settings\SetupState::
completed()`, with `SetupState::OPTION_SETUP_COMPLETED` as the single definition
of the key. Every gate calls it; the wizard's Finish route
(`SettingsEndpoint::save_finish()`) writes through the same constant.
`HookHandler`'s private const is removed (nothing outside referenced it). No
behaviour change: the accessor is exactly the `(bool) get_option( …, false )`
every site already ran — all six agreed on that truthiness, so nothing had to be
unified.

**Rationale:** the `ContactSyncMode::sync_enabled()` precedent, applied to the
flag's twin. A gate that spells its own key is one typo away from being a gate
that never closes, and the miss is silent in both directions.

**Alternatives considered:** (b) make `HookHandler::OPTION_SETUP_COMPLETED`
public and have the others import it — rejected: a WooCommerce hook handler is
the wrong owner for a wizard-state key, and `Bootstrap`/`EnvDetector` would then
depend on it for no reason; (c) leave it — rejected: PRO-1742 is the cost of
leaving it.

**Relationships:** PRO-1742 (the precedent and the same bug class), PRO-2287
(the newest of the read sites), P1 #1 / `HookHandler::gate_closed()` (the
gate whose const this replaces).


### PRO-1893 — A deactivated engine account is remembered locally, and every sending path asks before it sends (2026-09-04)

**Context:** contract §2 answers `403 tenant_inactive` when a tenant is
deactivated — operator-suspended, or purged and offboarded under GDPR — from
every API-key-authenticated endpoint, and the sender rule is "stop sending,
surface an admin notice; retries will not clear it". We had the first half by
accident: `AbstractD6Flusher::is_terminal()` treats any non-429 4xx as terminal,
so the batch that met the 403 failed without per-row retry. Nothing stopped the
NEXT batch, the next import, the next probe, or the next browse relay, so a
deactivated store kept burning requests indefinitely — and the merchant was told
"Campaign Intelligence has been unreachable for over an hour — sync is queued and
will resume automatically when it recovers", which is false three times over: the
engine answers fine, nothing recovers on its own, and no key, setup token or
regenerate flow revives a purged tenant.

**Decision** (Erkki, 2026-09-04):
1. **Detect centrally, at the Client.** `Client::request_url()` is the single
   chokepoint every engine call passes through; a 403 whose `error` code is
   `tenant_inactive` records the refusal there. No caller recognises the code.
2. **Persist it as connection state.** One `smly_rec_*` option,
   `smly_rec_refused_at` (the FIRST refusal, so the merchant learns when sending
   stopped). The family's existing prefix sweeps (uninstall, the snapshot guard)
   cover it with no new line anywhere. The refusal shipped with a second option
   holding the error code; the 2026-09-04 simplification pass dropped it —
   `tenant_inactive` is the only code that ever reaches the writer, so the
   timestamp alone carries the state.
3. **One new gate, `RecEngineSettings::sending_allowed()`** (`is_connected() &&
   ! is_refused()`), consulted by every path that SENDS: the four D6 flushers,
   the three backfills, the `/relay` proxy, the automations config calls, the
   health probe, identity merge, and the GDPR + profiling customer calls.
   `is_connected()` stays the gate for everything that only enqueues, reads or
   displays.
4. **Queued rows are kept.** Not mass-failed, not dropped — they resume when a
   live connection is set up.
5. **It clears on exactly two events:** a successful setup exchange (`store()`)
   or `disconnect()`. No automatic re-probe.
6. **The discriminator is the error CODE.** §2 states `tenant_status` is a fixed
   string and identical for a suspension and a purge; nothing reads it.

**Release:** this lands in the next release AFTER 3.11.2 — 3.11.2 was published
to wordpress.org on 2026-09-04 at 09:25 GMT, before this work landed on the
official `main`.

**Rationale:** the refusal is a verdict, not an outage, and the two need opposite
handling — an outage is waited out, a verdict is acted on. Recording it locally is
what lets the plugin act without asking again; putting the check at the Client
means a future engine call cannot forget it, and putting the gate on the settings
object means a future scheduler inherits it by using the same accessor everyone
else does. Keeping `is_connected()` true while refused is what preserves the
queue, the Event Log and the Settings card: nothing about the connection is
wrong, only the account.

**Alternatives considered:** (b) treat it as a disconnect (wipe the connection) —
rejected: it destroys the queue and the merchant's context, and a suspension is
often lifted; (c) branch on `tenant_status` to tell suspension from purge —
rejected, the contract forbids it and the plugin's correct reaction is the same
either way; (d) keep probing hourly so recovery is automatic — rejected: an
operator lifting a suspension is not something the plugin can observe cheaply, and
a re-probe an hour is exactly the traffic this issue exists to stop; (e) raise the
notice from the hourly health check like `engine_down` — rejected: the refusal is
known the instant a call meets it, and making the merchant wait up to an hour to
be told why sync stopped is the wrong answer. The notice renders live off the
recorded state instead.

**Two deliberate exceptions to "no requests":** "Test connection"
(`RecEngineEndpoint::ping()`) still reaches the engine — a merchant asking a
direct question should get the engine's direct answer, and it is neither
scheduled nor repeated; and attribution capture, which makes no engine request at
all. The automations endpoint answers a refused account with its own message
rather than the shared "not configured — finish setup first", which would send the
merchant re-running a wizard that cannot help.

**Verification limit:** the sandbox tenant cannot be deactivated, so no live-walk
is possible. The mock reproduces the §2 body exactly (and counts the requests that
arrive, which is the only honest evidence for "nothing was sent"); the real
engine's 403 is human acceptance with the engine team.

**Relationships:** PRO-1843 (the contract sync that named this a follow-up and
described the half-compliance verbatim), PRO-1690 / PRO-1820 (the engine states
that make the response reachable), PRO-1686 (the same "report the cause the other
side gave, not a generic outage" move on the Smaily side), F3-18
(`AbstractD6Flusher`'s terminal/retry policy, unchanged).


### PRO-1733 — A failed transactional row offers Retry only when the shopper got nothing (2026-09-04)

**Context:** the Event Log's Retry on a failed `transactional.*` row was a
silent no-op: `EventsEndpoint::retry()` kicks the main flush hook and the
CartFlusher's, never `TransactionalFlusher::FLUSH_HOOK`, and by the time that
flusher's own 60s tick reached the revived row it was long past the PRO-1519
one-hour ceiling (measured from `created_at`, which a revive does not touch),
so it terminal-failed again immediately. The merchant saw a button that
looked like it worked and could not.

**The premise check that shaped the fix:** every terminal failure of a
transactional row runs `TransactionalFlusher::fail_open()` — but fail-open
only re-fires a native WooCommerce email when there IS one. For an order
confirmation, and for a shipping confirmation whose triggering status is
`completed`, the shopper therefore already HAS a confirmation and a retry
would send a second. For a shipping confirmation on a merchant-defined
shipped status (`shipped`, `label-printed`, …) WooCommerce has no email at
all: nothing was suppressed, fail-open re-fired nothing, and the shopper got
NOTHING. The same is true, differently, when the order can no longer be
loaded — fail-open returns early and sends nothing, but there is also nothing
left to rebuild.

**Decision (Erkki, 2026-09-04) — three cases, one rule per row:**
1. **Fail-open sent the WooCommerce email** → no Retry action in the Event
   Log, the retry route refuses the request (`transactional_retry_refused`,
   reason `wc_email_sent`, HTTP 409) and does not re-queue the row, and
   Details says the confirmation went out as the standard WooCommerce email.
2. **Nothing was sent** (shipping confirmation, merchant-defined status) →
   Retry STAYS and becomes a real re-attempt: the route revives the row,
   **restarts the PRO-1519 age clock** and kicks `TransactionalFlusher::
   FLUSH_HOOK`. The hour then runs afresh from the retry.
3. **The order is gone** → no Retry, refused with reason `order_missing`,
   Details says the order no longer exists.
Marketing rows (welcome / first order / abandoned cart) are untouched.

**Rationale:** the harm is asymmetric. A refused retry costs the merchant a
support question; an allowed one on case 1 sends a real customer a duplicate
confirmation — the one thing the fail-open design exists to avoid. So the
classification is deliberately conservative: `TransactionalRetryGuard` reads
the row's event type plus the enqueued payload's `to_status`, and a row that
cannot prove nothing was sent (no `to_status` — an old row, an undecodable
payload) is treated as case 1.

**Mechanism choices (the smaller change, twice):**
- No new stored field. The `to_status` the guard reads has been in the
  enqueued payload since PRO-1504 Stage 2; the Event Log list projection just
  carries the payload of FAILED transactional rows (a `CASE` expression, so an
  ordinary page still drags no payloads out of the database) and the read
  model computes `retry_refusal` per row.
- The age clock restarts by re-dating `created_at` (`EventQueue::
  restart_age()`), not by adding a retry-stamp column the ceiling would have
  to honour — no migration, no second timestamp to keep consistent. The cost
  is that a retried row's "Created (UTC)" shows the retry, which is arguably
  what a merchant means by it anyway.
- `reset_failed()` grew an `$exclude_event_types` argument so "Retry all
  failed" skips the transactional event types wholesale and the route then
  resets only the ids the guard cleared — it cannot revive in bulk exactly
  the rows the single-row route refuses. (The simplification pass replaced an
  earlier `$exclude_ids` id-list parameter with this predicate.)

**Alternatives considered:** hiding Retry for ALL transactional rows (the
original brief) — rejected once the premise check found case 2, where the
shopper has no email and a retry is the only way to one. Leaving Retry
offered everywhere and making it merely work — rejected: on case 1 it is a
duplicate-send button. Restarting the clock inside the flusher on any revived
row — rejected as a change to the sender, which this issue is not.

**Out of scope:** the transactional sender itself, the ceiling's length, and
retry semantics of marketing rows.

**Tests:** unit — `TransactionalRetryGuardTest` (marketing row never refused;
order confirmation refused; shipping-into-`completed` refused; merchant status
allowed; missing/undecodable `to_status` refused; deleted order refused with
its own reason; both messages). vitest — `EventLog.test.tsx` (no Retry on a
refused row, Details carries the sentence, Retry survives on a case-2 row).
Integration — `TransactionalEmailsPipelineTest` (a `completed` shipping row
driven to terminal failure is refused 409 through the real REST route, stays
`failed`, is skipped by a bulk retry, and reads `retry_refusal=wc_email_sent`
in the list; a merchant-status row driven past the ceiling is revived by the
route and actually re-sent on the next flusher tick — which only passes
because the age clock restarted).

**Relationships:** PRO-1504 Stage 2 design point 7 (fail-open) and PRO-1519
(the ceiling) are the two decisions this reads; 3.10.1 (`/events/retry`) is
the route it narrows; PRO-1195 (CartFlusher's own kick) is the precedent for
kicking a second flusher from the retry route.

### PRO-2346 — The landing-page block's configuration route is gated on `edit_posts` (2026-09-07)

**Context:** marketing reported the Smaily landing-page block "does nothing":
insert it, paste a landing-page URL, no page appears and nothing is saved. The
block reads the account subdomain from the legacy `GET /smaily/v1/configuration`
route on every mount and shows its URL field only once a subdomain comes back.
That route was gated on `manage_options`. An Editor — the usual role for a
marketing user — does not have it, so the fetch 403'd, the `await` rejected
with nobody listening, the subdomain stayed empty, and the block rendered the
"Please configure the plugin first" notice **on a fully connected store**, with
no URL field at all. Silent, and indistinguishable from an unconfigured plugin.

**Decision:** gate that one route on `current_user_can( 'edit_posts' )` — the
capability that means "may use the block editor". `/smaily/v1/autoresponders`,
which performs an authenticated Smaily API call, keeps `manage_options`; only
the read-only configuration route moves. **Superseded in part by PRO-2347**
(2026-09-07): `/autoresponders` moved to `edit_posts` too, once the same defect
was found in the newsletter-signup block. What that route actually returns is
automation names and ids, not credentials — see that entry.

**Rationale:** the response carries no secret. The subdomain is already public
— it is the host in the signup form's `action` URL rendered on the storefront —
and `settings_url` is a static admin URL that an unprivileged user cannot open
anyway. Anyone who can insert the block must be able to read what the block
needs to function, or the block is decoration.

**Alternatives:** (a) leave the gate and teach the block to distinguish "denied"
from "not configured" — a nicer message for a person who still cannot use the
block; the block would still be useless to every non-admin editor. (b) Widen the
whole legacy `smaily/v1` namespace — rejected: `/autoresponders` reaches the
Smaily API with the store's credentials and lists campaign names, which is
administrator business. (b) is what PRO-2347 revisited, and the "administrator
business" reading did not survive contact with the response body.

**Tests:** integration — `LandingPageBlockConfigRouteTest` (an Editor reads the
subdomain; a Subscriber is still refused 403). Demonstrated in the WP 7.0 block
editor with a real Smaily landing page: as an Editor the block now embeds the
page and the published post renders it.

**Relationships:** none of the new `smaily-connect/v1` routes change — they stay
on their own permission checks; this is the legacy `smaily/v1` namespace the
Gutenberg blocks read.

### PRO-2347 — The sign-up block's automation list is gated on `edit_posts` (2026-09-07)

**Context:** the sibling of PRO-2346, in the other Gutenberg block. The
newsletter-signup block fetches `GET /smaily/v1/autoresponders` on every mount
to fill its **Autoresponder** dropdown, and renders a spinner until that list
resolves. The route was gated on `manage_options`, so for an Editor the fetch
403'd, the `Promise.all` rejected with nobody listening, and the block sat on
its loading spinner forever — an empty box in the editor, no dropdown, no error.
Reproduced in the WP 7.0 editor before the fix: two `403 /smaily/v1/
autoresponders` in the network log, an empty block canvas, the spinner still up.

**Decision:** gate it on `current_user_can( 'edit_posts' )`, the same capability
PRO-2346 settled on for `/configuration`. No cache layer, no new capability, and
the Smaily API call still runs server-side with the store's stored credentials.

**Rationale:** PRO-2346 kept this route on `manage_options` on the reading that
it "reaches the Smaily API with the store's credentials", which is true of the
call but not of the response. What crosses the wire is
`[{ value: <workflow id>, label: <workflow title> }]` — the names and ids of the
automations the merchant already picks from a dropdown, filtered to the enabled
ones (PRO-1277). No credentials, no account secrets, nothing about contacts.
Withholding it from the role that builds pages makes the block decoration, which
is exactly the defect.

**Alternatives:** (a) leave the gate and show a "you need an administrator"
message instead of the spinner — honest, but the Editor still cannot configure
the block, which is the whole job. (b) Cache the list in an option an Editor may
read — a stale second copy of Smaily's workflow list, and a new invalidation
problem, to avoid widening a gate that carries no secret.

**Tests:** integration — `NewsletterBlockAutorespondersRouteTest` (an Editor
gets the list and only names/ids come back; a Subscriber is still refused 403);
red before the fix, green after. Demonstrated in the WP 7.0 block editor as an
Editor: insert the block → the dropdown lists the account's automations → pick
one → publish → the storefront form carries
`<input type="hidden" name="autoresponder" value="…">`. The same drive as an
Administrator produces the identical result.

**Relationships:** supersedes the "`/autoresponders` keeps `manage_options`"
half of PRO-2346. Both legacy `smaily/v1` routes are now on `edit_posts`; the
`register_endpoint()` default stays `manage_options` so a future route is not
widened by accident. The new `smaily-connect/v1` routes are untouched.

### PRO-2346 (reopened) — The landing-page block is rendered on the server (2026-09-07)

**Context:** the `edit_posts` fix above closed the Editor's half of the report.
Marketing then confirmed the recording was made **as an administrator**, so the
"nothing happens" they described was a second, independent defect. Reproduced in
the WP 7.0 block editor: the block emitted its `<iframe>` from the JavaScript
`save`, which put the tag into `post_content` — and WordPress strips `<iframe>`
from post content for **every author who lacks `unfiltered_html`**. An
administrator lacks it on a multisite (only a network administrator has it), on
a host or `wp-config` that defines `DISALLOW_UNFILTERED_HTML`, and wherever a
hardening plugin drops the capability. The result is exactly the report: the
landing page appears while you paste the URL, the published page then shows an
empty box, and reopening the post shows "Block contains unexpected or invalid
content" — because the stored markup no longer matches what `save` produces.
Nothing anywhere says why.

**Decision:** render the block on the server. `save` returns `null`, so post
content carries the block's attributes and nothing else — there is no tag for
the content filter to remove and no markup that can fall out of sync. The embed
is built at render time by
`Smaily_Connect\Blocks\Landing_Page\Integration::render()`, registered as the
block's `render_callback`, from the stored `subdomain` + `landingpagePK`. This
is the pattern the sign-up block has always used, which is why that block never
had the defect.

**Rationale:** the alternative — widening KSES so `<iframe>` survives in post
content — buys one block's embed at the price of allowing framed content
site-wide for authors an administrator deliberately restricted. Server rendering
also makes the URL unspoofable from stored content: the renderer accepts a
subdomain that is a DNS label and a key that is a UUID, and builds the address
itself, rather than echoing whatever an editor saved.

**Consequences:** a block saved by the old version keeps its `<div><iframe>`
markup, so the JS carries one `deprecated` entry with the previous `save` — such
posts stay valid, render through the server callback, and re-serialize into the
new shape on the next save. A block whose content was **already** stripped
cannot be recovered automatically: neither the current nor the deprecated save
matches an empty div, so the merchant re-adds the block once. Also user-visible:
a block with no landing page chosen used to publish the editor's setup
instructions to visitors; it now publishes nothing.

**Tests:** integration — `LandingPageBlockRenderTest` (the block renders the
embed; it embeds nothing without a landing page; and the embed survives a save
by an author whose `unfiltered_html` has been taken away). Red on the last two
before the fix. **Demonstrated in a running store**, not only by tests: driven in
the WP 7.0 block editor as an Administrator with `unfiltered_html` denied by an
mu-plugin — before the fix the published page was empty and the reopened post
said "unexpected or invalid content"; after it the post reopens valid and the
published page carries the iframe. A post saved with the old markup was reopened
after the fix and is still valid (the deprecation), and its front end renders
through the new callback.

**Relationships:** supersedes nothing in the `edit_posts` entry above — both
defects were real and both are fixed; that one was role-scoped, this one is
capability-scoped. PRO-2347's sign-up block already renders on the server.

### PRO-2326 — Order existence for the Event Log's Retry is resolved status-blind on legacy storage too (2026-09-07)

**Context:** PRO-1733 keeps Retry on exactly one kind of failed transactional
row — a shipping confirmation on a merchant-defined shipped status, for which
WooCommerce has no email of its own, so fail-open sent nothing and the shopper
has no confirmation at all. The read model refuses Retry when the row's order
can no longer be loaded. Under HPOS the batched lookup asks for status `all`,
so an order whose custom status was never registered as a post status is still
found. Legacy order storage had no equivalent: `wc_get_orders()` falls back to
WP_Query, whose default status list is built from the registered order statuses,
so an order parked on `shipped` after the plugin defining that status was
deactivated came back missing — and the Event Log refused the very retry the
feature exists for.

**Decision:** on legacy storage the existence check reads the orders table
directly and status-blind, on the table/column shape
`OrderBackfillJob::table_spec()` already defines for that path, filtered to
`shop_order` posts and the ids on the page. HPOS behaviour is untouched, the
guard stays pure (it still takes existence as an argument), and there is still
exactly one order lookup per request.

**Rationale:** the question the read model asks is "can a retry rebuild this
message?", and the answer is whether the order row is still there — not whether
its current status is one WooCommerce happens to know about. A status filter can
only produce false "gone" answers here.

**Alternatives:** (a) pass the legacy store an explicit status list built from
`wc_get_order_statuses()` plus whatever the row's payload says — still blind to
a status no longer named anywhere. (b) Ask `wc_get_order()` per row — correct,
but one query per row on a page of 50, which is what PRO-1733 deliberately
collapsed into one batched lookup.

**Tests:** integration — `TransactionalEmailsPipelineTest::
test_a_shipped_status_whose_plugin_is_gone_still_counts_as_an_existing_order`
(two failed shipping confirmations on an unregistered `shipped` status, one
order deleted: the surviving one keeps Retry, the deleted one is still refused
`order_missing`). Demonstrated on legacy storage by switching the dev site off
HPOS: red before the fix (`order_missing`), green after, and the restored HPOS
env is green.

**Relationships:** PRO-1733 (the rule this protects), PRO-1519 (the ceiling that
produces these failed rows), the order backfill's `table_spec()` (the shape
reused). The merchant-facing wording is unchanged, so the docs site is unchanged.


### PRO-2324 — A second confirmation is an explicit Event Log action, never a status flip (2026-09-07)

**Context:** transactional confirmations are once per order and type, enforced by
an order-meta marker (PRO-1504 design point 1). A merchant who genuinely wants the
customer to get another one — a corrected tracking number is the real case — had
no way to ask: moving the order out of the shipped status and back into it is
silently ignored by that marker, and PRO-1733's Retry covers only a FAILED send
the shopper never received.

**Decision (Erkki, 2026-09-07):** add an explicit **"Send again"** action on the
Event Log row of a confirmation Smaily itself sent. It enqueues a NEW queue row
for the same order and type — own row, own id, so the log shows both sends —
bypassing the once-per-order marker for THAT enqueue only, and the row goes out
on the transactional flusher's next scheduled pass (PRO-2323 wording). The
status-transition guard is untouched. Eligibility is one server-owned rule
(`TransactionalRetryGuard::resendable()`: a transactional event type, status
`sent`, order still exists), read both by the list projection's
`can_send_again` and by the `POST /events/resend` route, so the button and the
route cannot drift apart.

**Rationale:** the guard is doing its job — an accidental second confirmation
from a status flip is exactly what it must keep preventing — so the answer is a
deliberate action a human takes, recorded in the log, not a weaker guard. Status
`sent` is the existing signal that Smaily (not WooCommerce's fallback email)
delivered this one: `mark_sent` is written only after a `{code:101}` reply, so a
fail-open row is `failed` and can never offer the action. The payload is rebuilt
from the live order, which is what makes the corrected tracking number reach the
customer.

**Two things the re-send row deliberately does NOT do** (payload flag
`TransactionalFlusher::PAYLOAD_KEY_RESEND`): it never writes the order-meta
marker (the marker already records the first send; the bypass is scoped to the
enqueue), and it never fails open. Fail-open exists so a shopper is never left
without a confirmation; on a re-send they already have one, so a failure must
not mail them WooCommerce's own copy on top — the `mark_failed` row is the
record.

**Alternatives:** (a) let a status flip out of and back into the shipped set send
again — rejected: it re-opens the accidental-double-send hole the marker exists
to close, with no way to tell intent from a routine status correction. (b) Extend
Retry to sent rows — rejected: Retry means "this never reached the customer";
overloading it would make the refusal rules unreadable. (c) A re-send button on
the order edit screen — out of scope here (the Event Log is where the send is
already visible); not ruled out later.

**Tests:** unit — `TransactionalRetryGuardTest` (the eligibility rule: sent
transactional rows yes; failed / pending / ingest / contact-sync / cart rows and
a deleted order no) and `TransactionalFlusherTest` (the enqueue leaves the marker
where it was; a failed re-send neither fails open nor moves the marker).
vitest — `EventLog.test.tsx` (the button appears only on a `can_send_again` row,
the confirm step gates the request, the success banner). Integration —
`TransactionalEmailsPipelineTest::
test_send_again_queues_a_second_confirmation_the_status_path_would_never_send`
(a real WC order: first send, a status flip out and back that sends nothing, then
the REST re-send → two log rows and two Smaily sends) and
`…::test_send_again_is_refused_for_a_row_smaily_never_sent`.

**Relationships:** PRO-1504 (the once-per-order marker this steps around by
request), PRO-1733 (the sibling action for the opposite case — a failed send),
PRO-2323 (the next-scheduled-pass wording reused verbatim). Merchant docs site:
the Event Log section now states the once-per-order fact and the action, in both
languages.


### PRO-1723 — A purchase is marked on the contact so the abandoned-cart follow-ups can stop (2026-09-07)

**What happened before this (recorded first, per the issue).** A shopper who
bought mid-series was handled only on the cart side, and only partly:
(a) the tracker row IS cleared at the order-placed moment —
`CartHookHandler::clear_for_order()` runs ungated on
`woocommerce_checkout_order_processed`, the Store-API twin and
`woocommerce_thankyou`, deleting every row for the session token, the customer
id and the billing email, so the sweeper can never enqueue a LATER reminder for
that cart; (b) a reminder ALREADY enqueued could still go out — the sweeper
stamps `reminder_enqueued_at` and leaves an `automation.abandoned_cart` row in
the Smaily queue that `CartFlusher` drains up to a minute later, and nothing
withdrew it, so a shopper who bought inside that window was reminded about a
cart they had just paid for; (c) nothing about the purchase reached the Smaily
contact at all — the order may enqueue a `contact.sync` and (registered, first
order, toggle on) `automation.first_order`, neither of which says anything
about the reminder. So the merchant's follow-up letters ran to the end
regardless of the purchase.

**Decision (Erkki, 2026-09-07):** the lever is a plugin signal, not a
Smaily-only condition — a Smaily-side "has ordered since" rule cannot see a
repeat buyer's history the way the store can. When a shopper the plugin sent an
abandoned-cart reminder to completes a purchase, the plugin writes
`abandoned_cart_purchased_at` (UTC `Y-m-d H:i:s`, from
`AutomationMarker::purchase_stamp()`) onto their Smaily contact. The merchant's
workflow uses it as the exit condition of the follow-up steps
("`abandoned_cart_purchased_at` later than `abandoned_cart_automation_at`"),
which is why it carries the PRO-1681 marker format: the two values must sort
against each other. The name is a wire commitment, confirmed on the issue and
pinned literally in `AutomationMarkerTest`.

- **Scope guard = the reminder itself.** The marker is written ONLY when the
  Smaily queue still holds proof that a reminder was actually DELIVERED to that
  address — an `automation.abandoned_cart` row that reached `sent` AND carries
  a `sent_payload`. The second half matters:
  a terminal skip (no workflow mapped) also ends as `sent` and POSTed nothing,
  and marking a shopper the store never emailed would create a contact out of an
  ordinary purchase. The contact-sync switch and the audience modes are
  deliberately NOT consulted — automations run on the legitimate-interest basis
  (PRO-1678) exactly like the PRO-1681 markers, and this only ever touches a
  contact the store has already emailed. The window is the QueueJanitor's own
  retention (30 days for `sent`): as long as the proof row is there, the shopper
  counts as reminded, which is what a multi-day follow-up series needs.
- **Where the lookup keys (revised at review).** The queue had no email column,
  so the first cut matched `"email":"…"` inside the stored payload — unindexable
  on a checkout path, and it put knowledge of the payload's JSON shape inside the
  queue. Migration 011 (unreleased, rewritten in place) instead adds
  `contact_key CHAR(64)` — sha256 of the trimmed, lowercased address
  (`EventQueue::contact_key()`), stamped at enqueue for every row that carries
  one, NULL for the rest — with `idx_type_contact_status (event_type,
  contact_key, status)`, so one shopper's rows of one type are found directly
  and the delivered/pending split is answered from the index. It is a HASH,
  never the address: the queue keeps no second copy of a contact's email beyond
  the payload it already stores, and normalising first is what the old payload
  search got for free from the column's collation. **Rows enqueued before the
  upgrade carry a NULL key**, so a reminder sent before it is not detectable —
  accepted, the window is one reminder series. The tracker was rejected as the
  source: `prune_notified()` deletes a reminded row once the cart is 24h stale,
  so a purchase on day 3 of the series would find nothing.
- **(b) is closed here.** `EventQueue::withdraw_pending_for()` is the single
  keyed read — the checkout path asks both questions about one shopper, so the
  delivered answer and the still-pending rows come from one SELECT. A pending
  row is terminally withdrawn by primary key at the order-placed moment through
  the established terminal-skip pair (`mark_sent()` + `store_exchange()`, the
  same shape a flusher's skip records: `sent`, a `cancelled` `last_response`, no
  `sent_payload`), so the Event Log shows it as cancelled, nothing retries it,
  and the delivery check still reads it as never sent.
- **One contact update, nothing else.** The row is a plain `contact.sync`
  (entity id `order:{id}:cart-purchase`, distinct from the order's own sync row
  so the per-request dedupe can't swallow either) carrying the email and the
  marker only — no automation is triggered, and the reminder's product matrix is
  NOT rewritten: PRO-1680's always-overwrite belongs to the reminder send. It
  rides the same queue + flusher as every other Smaily write, so it is retried
  and visible in the Event Log; nothing is called inline on checkout.
- **Trigger** is the order-placed moment the first-order automation uses — both
  `on_checkout_order_processed` and `on_block_checkout_order_processed`, guests
  and registered alike, with no wait for payment status (a reminder must stop as
  soon as the shopper buys). Deliberately NOT `woocommerce_thankyou`, which
  CartHookHandler also listens on: that is a separate request and would enqueue
  the marker a second time.
- **Which address.** The order's billing address first, then — for a registered
  customer whose account address differs — the account address, which is what
  the cart tracker records for a logged-in shopper. The marker goes to the
  address the reminder actually went to; queued reminders are cancelled for
  both.

**Alternatives rejected:** a Smaily-only "has ordered since" condition (blind to
repeat buyers — the owner's reason for choosing the marker); marking the tracker
row purchased instead (the row is gone within the backlog window, so the
evidence outlives it only in the queue); a new event type for the marker (a
`contact.sync` IS what this is — a new type would need a Flusher case, an Event
Log label and its own retry story for no behavioural difference); deleting the
cancelled queue row (the Event Log would lose the fact that a reminder was
withdrawn).

**Demonstration:** `tests/Integration/AbandonedCartPurchaseMarkerTest.php`
drives the REAL pipeline on the running store — cart tracker → sweeper →
CartFlusher reminder → order hook → Flusher — with only the Smaily transport
faked: the marker reaches the contact with the right name, format and address
and no product fields, a re-sweep afterwards sends no further reminder, an
unreminded shopper's purchase writes nothing, and a reminder still queued is
withdrawn (terminal, `cancelled`, nothing POSTed). Confirmed to pin the change
by removing the two call sites (2/3 integration, 4/6 unit fail).

**Relationships:** PRO-1681 (the marker format and the sibling
`abandoned_cart_automation_at` this is compared against); PRO-1195 (the pipeline
whose reminder it stops, and whose order-clearing already covered case (a));
PRO-1680/PRO-1729 (the reminder's own always-send fields, deliberately untouched
here); PRO-1678 (automations are not gated by the contact-sync switch); F3-44
(the exchange fields the delivery check reads). Merchant docs site: the
Automations section now names the field and gives the workflow recipe, in both
languages.

### PRO-2372 — A withdrawn reminder is labelled from what it already stored, not from a new status (2026-09-07)

**Context:** a reminder the shopper's purchase overtook is withdrawn
(PRO-1723) through the flushers' own terminal-skip pair: `mark_sent()` plus a
`cancelled` exchange. So the queue row is `sent` — correct, it is terminal and
must never be retried — and the Event Log list showed it exactly like a
delivered reminder. Only Details revealed the cancellation.

**Decision (2026-09-07):** the list says `cancelled` on the row, derived from
the stored outcome. No new queue status: a status is what the flushers read to
decide what to send, and inventing a fourth one would put the label into the
retry/pending logic of two queues and their janitor for a display concern.
`EventQueue::is_cancelled_response()` owns the shape `cancel()` writes, the
list projection carries the `last_response` of SENT rows only (a withdrawal is
always one; a failed row's response is the big one nobody needs here), and the
read model turns it into a `cancelled` boolean beside `retry_refusal` — the
PRO-1733 precedent for "computed per row, never stored".

**Rationale / what it deliberately does not catch:** only a withdrawal writes
`cancelled`. The flushers' other terminal skips (no workflow mapped, no
recipient) record `skipped` and keep reading as sent — they are ordinary
"nothing to send" rows, not something the merchant asked for and lost.

**Relationships:** PRO-1723 (the withdrawal this makes visible), PRO-1733 (the
computed-not-stored read model), F3-44 (the stored exchange it reads).
Merchant docs site: the Event Log section names the cancelled row, both
languages.


### PRO-2368 / PRO-2369 — Every Event Log refusal is worded by the server, and a failed re-send gets its own sentence (2026-09-07)

**Context:** two halves of the same gap. (a) A deliberate second confirmation
(PRO-2324) never fails open — the customer already has one — but when the
re-send row itself failed, PRO-1733's guard gave it the standard refusal:
"already sent as the standard WooCommerce email", describing something that
never happened. (b) When either route refused, the admin banner showed
`ApiError`'s own text — "POST /events/retry → 409" — because the retry route's
`message` was ignored by the client and the resend route sent no message at
all.

**Decision (2026-09-07):**
- `TransactionalRetryGuard::REASON_RESEND_FAILED` replaces `wc_email_sent`
  **only where that answer was already the verdict** and the payload carries
  `TransactionalFlusher::PAYLOAD_KEY_RESEND`. Which rows keep a Retry does not
  move — in particular a merchant-status shipping confirmation stays
  retryable, re-send or not, because it is still the shopper's only route to a
  confirmation. Only the sentence changes: the second confirmation could not
  be sent, the first one stands.
- Every refusal answers with a merchant-readable `message`, worded beside the
  codes it maps (`TransactionalResend::message()` for the three re-send codes,
  `TransactionalRetryGuard::message()` for the retry ones), and the admin
  client reads it: `errorMessage()` (admin/src/api/client.ts) prefers the
  body's sentence and otherwise falls back to the caller's own, so a request
  path or status code can never reach the banner.

**Rationale:** a refusal is the plugin explaining itself, not a transport
failure — the distinction the old banner erased. The wording lives server-side
for the same reason PRO-1733 put it there: the Details panel, the 409 body and
the banner then cannot drift apart.

**Alternatives:** letting a failed re-send be retried (it is arguably safe —
the merchant asked for the send) — rejected as a behaviour change this issue
did not ask for; a client-side map of error codes to sentences — rejected, it
would duplicate wording the server already owns.

**Relationships:** PRO-2324 (the re-send that can fail), PRO-1733 (the refusal
model and its wording rule), PRO-1686 (report the cause the other side gave).
Merchant docs site: the Event Log section says a refused action explains
itself, both languages.


### PRO-2295 — The rollback to 2.0.0 costs the API password, and the guide says so (2026-09-07)

**Context:** PRO-2285 rehearsed the upgrade direction only. The migration
guide's rollback section therefore hedged — "if 2.0.0 reports a credential or
connection error, re-enter the Smaily API password" — because nobody had
looked. The v3 upgrade re-encrypts the stored password from the legacy CBC blob
into the versioned `smy2:` GCM format (F3-35 / `Activation::
reencrypt_legacy_secrets()`), and the 2.0.0 `Cypher::decrypt()` predates that
format entirely.

**Rehearsed (2026-09-07), throwaway wp-env, WP 7.1 / WC 11.1 / PHP 8.1, own
ports, the repo not mapped in:** real wordpress.org `smaily-connect` 2.0.0 →
credentials written in 2.0.0's own format through its `Cypher::encrypt()`
(synthetic account, its live-validation `pre_update_option` filter removed for
the seed) → `wp plugin install <3.12.0 CI ZIP> --force` → back to the 2.0.0 ZIP
with `--force`. Observed: the blob is silently rewritten `smy2:`-prefixed on
upgrade and 3.12.0 hydrates `smailyHasStoredPassword: true`; after the
rollback, 2.0.0's `Cypher::decrypt()` returns `''` — no exception, no PHP
warning, **not one new line in `debug.log`**. `Options::has_credentials()`
therefore goes false while subdomain and username survive, and the legacy
settings page renders the worst possible combination: subdomain and username
filled and disabled, the API Password field **not rendered at all** (its
partial is inside `if ( ! $connected )`, and `$connected` is subdomain &&
username), the submit button back to "Make a connection", and only the
Connection tab left — Getting started / Subscriber Synchronization / Abandoned
Cart are gated on `has_credentials()`. No notice fires: the page's own stale-
credentials check (`are_credentials_valid()`) short-circuits to *true* when
`has_credentials()` is false. Submitting that form was rehearsed too: the
hidden `enabled=1` (still set from the surviving subdomain/username) makes
"Make a connection" perform a **disconnect** — "API credentials disconnected!"
— which clears all three fields and brings the password input back so the
merchant can retype the set.

**Decision:** state the outcome as fact in `docs/MIGRATION.md` — the password
**must** be re-entered, the page gives no error, the feature tabs disappear,
and the fix is the three-step "click Make a connection (it disconnects), then
retype subdomain + username + password". The docs site's one-clause rollback
promise gains the same fact in both languages. No plugin code changes: the
2.0.0 line is frozen, and teaching v3 to write the old format back on
downgrade would undo the security fix that motivated `smy2:` in the first
place.

**Alternatives considered:** (a) keep the hedge and let merchants discover it —
rejected, the failure is *silent*, so the merchant's most likely reading of
that page is "it is still connected" while syncing has stopped; (b) have v3
leave a plaintext or legacy-format copy of the password for a possible
rollback — rejected outright, it re-creates the leak `smy2:` closed for a case
the guide can handle in one paragraph; (c) add a v3 uninstall/downgrade hook
that wipes the credential option so 2.0.0 shows a clean "not connected" form —
rejected as out of scope and worse: it would also wipe the subdomain and
username on a merchant who never rolls back (WordPress runs no hook on a
`--force` overwrite anyway).

**Relationships:** F3-35 (the `smy2:` GCM format and the re-encryption pass),
PRO-2285 (the upgrade-direction rehearsal this completes), PRO-2286 (why v3
itself does not need the password retyped), PRO-2291 (the guide that carried
the hedge). Merchant docs site: the "Upgrading from an older Smaily plugin?"
note now says the older plugin asks for the API password again, both languages
(the Estonian sentence is new and needs Erkki's proofread).


### PRO-2383 — An erasure request empties the Smaily queue and anonymises what it already sent (2026-09-07)

**Context:** the plugin's WP Privacy eraser covered the rec-engine (F3-28), the
plugin's own `_smaily_*` markers, and the abandoned-cart tracker (PRO-1343) —
but not the Smaily event queue, which is the third local store holding a
contact's address. Two different leaks: a row still `pending` for that address
was a message the store would go on to SEND after the shopper asked to be
forgotten, and every already-`sent` row kept the address inside its stored
`payload` and — since F3-44 — inside `sent_payload`, the literal body POSTed to
Smaily. Both only cleared when the QueueJanitor's retention window came round
(30 days for `sent`, 90 for `failed`).

**Decision (Erkki, 2026-09-07):** an asymmetric pair, not one rule.
- **A row that could still send is DELETED.** Not sending is the point of the
  erasure, so nothing survives that a flusher — or a merchant's Event Log
  Retry — could still put on the wire. The split is stated in the queue's own
  vocabulary as `EventQueue::STATUSES_SENDABLE` — the statuses a row can still
  send from — which puts `failed` on the delete side deliberately:
  `reset_failed()` revives a failed row to `pending`, so it is sendable, not
  history. Naming the set beats negating `sent` (the shape this shipped as, and
  the same rows today, the queue having exactly those three statuses): a status
  added later has to be placed on one side or the other on purpose, rather than
  silently inheriting the delete side.
- **A row that already sent is REDACTED in place.** Deleting it would erase the
  merchant's own record that they emailed this person — the Event Log's
  history, and (PRO-1723) the evidence a reminder was delivered. So the row
  keeps `event_type`, `created_at`, `status` and its id, and loses everything
  else: `payload`, `sent_payload` and `last_response` are rewritten and
  `contact_key` is set NULL.
- **The placeholder is a fixed non-address string** (`EventQueue::
  ERASED_PLACEHOLDER` = `[erased]`), so nothing downstream can read a recipient
  back out of a redacted row and no code path can accidentally treat it as a
  deliverable address.
- **Redaction is an allowlist, not a denylist.** `EventQueue::redact_json()`
  walks the decoded JSON and replaces EVERY scalar with the placeholder,
  keeping the keys and the structure; only `REDACTION_KEEP_KEYS` survive —
  `http` / `outcome` / `note` (the Event Log labels a cancelled row from them,
  PRO-2372) and `workflow_id` / `account_key` / `to_status` (config ids and a
  WC status slug the "Send again" guard reads back). A denylist of "personal"
  keys would have to be extended by every future payload field; this way a new
  field is redacted by default. Nothing in the queue's payloads is safe by
  category — the abandoned-cart reminder alone carries the name and the
  PRO-1680 product matrix, and a transactional row carries the billing name and
  order number. An undecodable blob is replaced wholesale.
- **Where the lookup keys.** `contact_key` (migration 011, PRO-1723) first —
  the indexed hash of the normalised address. It only exists for rows whose
  payload carries an `email`, so TWO classes of row have none: rows enqueued
  before that migration, and EVERY transactional row (its recipient rides `to`,
  and `enqueue()` keys only on `email`). Those fall back to a payload text
  match on `"email":"…"` / `"to":"…"`, case-insensitive via the column's
  collation (superseded — see the PRO-2448 addendum below). PRO-1723
  rejected exactly this search — correctly, for the
  CHECKOUT path, where it is unindexable and runs on every order. An erasure
  request is an admin-triggered one-off where completeness beats speed, so the
  same search is the right answer here. Redaction is idempotent by
  construction: a redacted row carries neither the key nor the address, so a
  second run finds nothing.
- **The exporter lists the same rows** — `event_type` and `created_at` only.
  The queue row's subject-access fact is that the store queued a message for
  this address and when; the payload itself is the store's message, built from
  data WooCommerce and Smaily already own and export.
- **`items_retained` stays false.** What survives is anonymised, so no personal
  data is retained; the counts are reported as two eraser `messages` instead —
  "removed" and "anonymised" are different outcomes and the requester is
  entitled to see them apart.

**Alternatives rejected:** deleting everything (loses the Event Log's record
that the store emailed this person, and PRO-1723's delivery evidence);
redacting everything (a pending row would still be SENT, to a redacted
recipient — the one outcome the erasure exists to prevent); a denylist of
personal field names (fragile — the next payload field leaks by default);
leaving it to the QueueJanitor (a 30/90-day wait is not an Art 17 answer);
touching the rec-engine `IngestQueue` in the same change (its `sent_payload`
has the same exposure but a different mechanism — see below).

**Out of scope, recorded:** the rec-engine queue `smly_rec_event_queue` has the
SAME F3-44 exposure — its rows enqueue an empty `payload`, but the flusher
stores the sent customer/order object in `sent_payload`, which carries the
email (and, for an order, the billing fields). It has no `contact_key`, and the
engine-side erasure (§9 DELETE) does not reach the merchant's own table. Left
untouched here on purpose: it needs its own decision about how rows are matched
without a key.

**Demonstration:** `tests/Integration/SmailyQueuePrivacyTest.php` runs the real
callbacks off `wp_privacy_personal_data_erasers` /
`…_exporters` against the real table — pending and failed rows deleted with the
count reported, a sent reminder surviving with no address, no name and no cart
detail in any of the three stored blobs and a NULL `contact_key`, the redacted
row still listing in `/events` and rendering in its detail drill-down, both
key-less classes (pre-011 and transactional) matched on their payload, another
contact's rows byte-identical afterwards, and the exporter listing only the
subject's rows. `EventQueueTest` pins the redaction rules themselves.

**Relationships:** F3-28 (the exporter/eraser this extends), PRO-1343 (the
cart tracker, the previous addition to the same pair), F3-44 (`sent_payload` /
`last_response`, the exposure that made this urgent), PRO-1723 (`contact_key`
and why the checkout path may not search the payload), PRO-2372 (`outcome`,
which is why it survives redaction), PRO-1680 (the product matrix a reminder
carries). Merchant docs site: the Deletion & GDPR section now says what an
erasure does to queued and sent messages, in both languages.

**PRO-2448 addendum — the payload fallback matches the exact address, also a
non-ASCII one (2026-10-06).** Two flaws in the key-less fallback above, both
found after it shipped (the second confirmed 2026-10-06). (1) `enqueue()`
stores the payload through `wp_json_encode()`, which writes a non-ASCII
character as `\uXXXX`, so the raw address never matched a row whose recipient
had an `ä` or `õ` — that row was neither deleted nor redacted. (2) The match
ran under the column's accent-insensitive collation (`utf8mb4_unicode_520_ci`),
so erasing `jäne@…` also deleted or redacted a key-less row of `jane@…` — a
different person. Now `EventQueue::privacy_request_where()` matches the address as a
whole JSON string after `"email":` / `"to":`, in two forms — as typed and as
`wp_json_encode()` writes it — with `LOWER( payload ) LIKE CAST( %s AS BINARY )`:
binary, so no accent folding; both sides lowercased (`strtolower`, the same
fold `contact_key()` uses), so an address typed in another case
still matches. The same mechanics as PRO-2384's
`IngestQueue::delete_for_privacy_request()`; that PR was still open, so the
match lives in `EventQueue` alone and a shared helper is a follow-up once both
have merged (done: `Privacy\AddressMatch`, PRO-3909). The `contact_key` path is unaffected: it compares a lowercase
sha256 hex string, which no collation folds into another address's hash.
Rejected: `COLLATE utf8mb4_bin` (names a charset a legacy `utf8` table does not
have); `mb_strtolower` (the stored `\uXXXX` escapes cannot be case-folded in
SQL, so it would buy nothing on the escaped form). Pinned in
`SmailyQueuePrivacyTest` (a non-ASCII key-less row deleted and one redacted,
and accent-only and longer neighbours left byte-identical — the longer ones
already were, the quotes on both sides of the address keep them out).

### PRO-2391 — Every shipped bundle is an IIFE, one Vite pass per entry (2026-09-08)

**Context:** MiuMjau (the production pilot) reported that variable products
could no longer be bought or displayed, and that deactivating the plugin fixed
it. The console showed `Uncaught TypeError: _.memoize is not a function` at
`wp-util.min.js:112`; WooCommerce's variation form (`wc-add-to-cart-variation`)
depends on `wp-util`, so the colour/size selects stayed disabled and
"Add to cart" never enabled. The page source gave the mechanism: the admin and
browse-runtime entries shared ONE Vite pass, and a multi-entry Rollup build can
only emit the `es` format — output with NO wrapper. Loaded as a classic
`<script>`, its minified first line `const m=…,_=/^vt_…/` created GLOBAL
LEXICAL bindings, and a top-level `const` in a classic script shadows the
same-named `window` property for every script that loads after it. MiuMjau's
footer order is `sc-runtime.js` → `underscore.min.js` → `wp-util.min.js`:
Underscore still set `window._`, but the bare `_` wp-util reads resolved to our
RegExp. The bundle was byte-identical from 3.11.1 through 3.12.0 (the release
ZIPs were diffed), so 3.12.0 did not introduce it — it surfaces on any store
with the browse runtime loaded (engine connected + browse tracking on) on a
variable-product page. Same class, other bundles: `sc-landing.js` leaked
`u, m, f, w`; `admin.js` started with `var wc={exports:{}}` and leaked lexical
`wp`, `wc` and `$` — one collision away from a SyntaxError against any other
classic script's top-level `let`/`const`, and a clobber of WooCommerce admin's
`window.wc` namespace.

**Decision (Erkki go-ahead, 2026-09-08):**
- **Every bundle is an IIFE.** `vite.config.ts` builds ONE entry per pass
  (`--mode admin` default, `--mode runtime`, `--mode landing`) with
  `output.format: 'iife'` — Rollup allows `iife` only for a single-entry build,
  hence one pass per entry. `preserveEntrySignatures: false` keeps the IIFE
  export-free so it needs no global `name`. `cssCodeSplit: false` keeps
  `dist/admin/admin.css` a real emitted stylesheet: with a non-ES format Vite
  would otherwise inject the CSS from JS, and `admin/wizard.php` enqueues the
  file.
- **The proof runs after every build and inside the release gate.**
  `bin/check-bundle-scope.sh` (a) asserts the first statement is an IIFE and
  there is no top-level `import`/`export`, and (b) evaluates the bundle in a
  fresh jsdom window, then asks a SECOND script in the same context for
  `typeof _` (plus `$`, `jQuery`, `wp`, `wc`, `lodash` and every single-letter
  name) and diffs the window's own properties — the exact way wp-util saw our
  `_`. `npm run build:admin` chains it (`check:bundle-scope`), and
  `bin/verify-release-zip.sh` runs it against the bundles extracted from the
  ZIP, so CI's release run fails before an asset is uploaded. Verified against
  the 3.12.0 ZIP: all three bundles fail it; the rebuilt ones pass, and a jsdom
  boot with the real boot blob writes the same cookies and strips the same URL
  params as the old bundle.
- **Shipped as hotfix 3.12.1.** Merchant-facing mitigation until then: browse
  tracking OFF (the runtime bundle then does not load; the attribution-only
  bundle carries no `_`). MiuMjau applied it the same afternoon and variable
  products worked again; after the update it is safe to switch back on.

**Why not `banner`/`footer` wrapping or a manual IIFE in the source:** a
wrapper string around `es` output is a hack Rollup cannot reason about (a
shared chunk or a top-level `await` would still leak past it), and source-level
wrapping does nothing about what the MINIFIER hoists. The format flag is the
mechanism designed for this; the scope check is the guard that outlives the
next config change.

### PRO-2433 — Deactivation cancels the plugin's Action Scheduler groups (2026-09-10)

**Context:** MiuMjau deactivated the plugin over site slowness and the site
stayed slow. `Deactivation::run()` was empty by design ("AS jobs deliberately
stay queued so pending events resume on re-activation"). But Action Scheduler
re-arms a recurring action after every run whether or not the hook has a
listener, so the seven 60-second flushers kept executing ~10 000 empty actions
a day on the deactivated store, forever — the Scheduled Actions screen showed
466 148 rows. The pending EVENTS were never in AS: they are rows in the
plugin's own tables.
**Decision:** deactivation calls `as_unschedule_all_actions( '', [], $group )`
for every group the plugin schedules into (`Deactivation::AS_GROUPS`).
Re-activation recreates the recurring set (`Bootstrap::
register_action_scheduler_jobs` on init + `Activation::run`) and the flushers
drain the untouched queue rows. Supersedes the "stay queued" rule.
**Accepted loss:** a backfill tick in flight at deactivation is cancelled; it
was lost anyway (its reschedule happens inside our callback, which no longer
runs). The merchant restarts the import.
**Relationships:** PRO-2437 (cache the per-request re-arm check) and PRO-2438
(prune our own old AS rows — AS never purges `failed`) are the follow-ups.

### PRO-2434 — The inline upgrade runs behind a lock, one request at a time (2026-09-10)

**Context:** `Bootstrap::maybe_run_upgrade` (admin_init — which every
admin-ajax request also fires) runs `Activation::run()` inline whenever the
stored version trails the code, and stamps the version only at the END.
Migration 011 (3.12.0) adds a column + composite index to the event queue;
on a large store that `ALTER TABLE` can outlive `max_execution_time`, the
request dies unstamped, and every admin request arriving meanwhile starts the
same DDL again — concurrently, each holding metadata locks on the table every
flusher waits on. Plausible for MiuMjau's "slow + intermittent 500 after the
update"; not confirmed (no server log).
**Decision:** `Support\UpgradeLock` — `add_option()` (INSERT IGNORE on the
unique option_name) as the atomic primitive, a 15-minute stale-lock takeover
for a holder that died mid-DDL, released in `finally`. The runner also raises
`set_time_limit( 300 )`, what core's `WP_Upgrader` allows itself. The version
stamp stays LAST: a failed migration must re-run, never be marked done.
**Alternatives rejected:** stamp-first (hides a failed migration forever);
moving migrations to an AS job (the very next request needs the schema).

### PRO-2435 — The ProfilingConsent stale cache gets a finite TTL; the autoloaded rows are purged on upgrade (2026-09-10)

**Context:** `remember()` wrote the stale fallback with `set_transient( …, 0 )`.
WordPress stores a no-expiry transient as an AUTOLOADED option — one
permanent `alloptions` row per contact whose consent was ever resolved,
loaded into memory on every request, never cleaned up.
**Decision:** `STALE_CACHE_TTL = YEAR_IN_SECONDS` (a timed transient is
autoload=off and self-expiring; a year outlives any outage it serves), and
`Activation::purge_autoloaded_profiling_cache()` drops every
`_transient_smly_profiling_stale_*` row on upgrade — cheap to lose (it only
serves a read error; the durable opt-out registry is untouched).
**Rule:** never `set_transient( …, 0 )` for a per-entity key. Zero expiry is
for a handful of site-wide values, not for anything keyed by user/contact.

### PRO-2436 — The checkout opt-in block's editor script is marked a footer script (2026-09-10)

**Context:** `register_block_type()` registers `block.json`'s `editorScript`
in the header; its `wc-settings`/`wc-blocks-checkout` dependencies must load
in the footer, so WooCommerce moved the handle itself and printed a console
warning naming us on every storefront. Cosmetic, but a warning with our name
on it is what a merchant screenshots.
**Decision:** `wp_script_add_data( 'smaily-checkout-optin-editor-script',
'group', 1 )` right after registration. No block.json change: WordPress has no
footer flag for `editorScript`.

### PRO-2440 — The landing page reaches page-builder pages through a shortcode, on the block's own render path (2026-09-10)

**Context:** the landing-page block is delivered only through `the_content` →
`do_blocks()`. Every page builder replaces that string first — Elementor's
`apply_builder_in_content()` swaps the whole content on any page it owns — so
the block's HTML is discarded and the merchant sees nothing. Elementor's Text
Editor widget runs shortcodes but not blocks, and its HTML widget strips
iframes from anyone without `unfiltered_html`.
**Decision:** a `[smaily_landing_page url="…" height="…" width="…"]` shortcode,
registered next to the block registration, whose only job is to turn the pasted
address into the block's own attributes and call the block's renderer. The
address is parsed SERVER-side by `Integration::landing_page_key()` — https, the
store's OWN Smaily account, a landing-page path, a UUID key — the server-side
twin of the editor's URL parser; a refused address renders nothing at all.
Nothing is ever built from the raw input: the embed URL is still composed from
the validated parts, so escaping, wrapper markup and validation cannot drift
between the two surfaces.
**Rationale:** the failure mode we are fixing is silence — the merchant places
the block, sees it in the editor, and the published page is empty. A second
renderer would be a second place for the escaping rules to rot, which is what
PRO-2346 already cost us once.
**Alternatives:** pointing `add_shortcode` straight at `render()` (rejected — a
shortcode written without attributes receives `''`, not an array, and `render()`
reads its keys unguarded, so it would warn); telling merchants to use a raw HTML
element (rejected — it is exactly the iframe-stripping path PRO-2346 closed).
**Also:** a native Elementor widget ("Smaily Landing Page", in the existing
Smaily category) with the same three fields, because a merchant who builds in
Elementor expects a widget in the panel, not a shortcode pasted into a text
element. It is a third caller of the same `render_embed()`, and it is loaded —
class, category, registration — only behind `Helper::is_elementor_active()`, so
a store without Elementor references no Elementor class at all.
**Human acceptance:** there is no Elementor in wp-env, so the widget's editor
and published-page behaviour is a human check. What is automated is the half
that protects every other store: with Elementor absent, nothing is registered
and no Elementor class is loaded.
**Relationships:** PRO-2346 (server-side block rendering, the same render path);
sizes now also accept a percentage, which is how a builder column is filled —
the block itself still stores numbers and renders identically.

### PRO-1725 — The Campaign Intelligence tab carries the wizard's introduction, until it is connected (2026-09-10)

**Context:** the two-paragraph Campaign Intelligence introduction (what it does,
and that it is an optional paid add-on at €250/month) has been marketing's final
copy in the setup wizard since 3.11.2 (PRO-2298). A merchant who finished the
wizard without connecting the engine never sees it again: the Settings tab
opened straight onto a setup field asking for a link they have no reason to
have, with no statement of what the feature is or that it must be bought.
**Decision:** the same two paragraphs render at the top of the Settings →
Campaign Intelligence tab, above the connection controls, and ONLY while the
engine is not connected. Once connected the tab is a management screen — the
pitch is gone and the connection, imports and toggles stay where they were.
**Rationale:** the tab is where a merchant goes to find out whether the feature
is for them; a price is part of the answer. Repeating it to a store that already
pays for it is noise.
**One source:** the copy lives once, in `IntroCopy` inside
`Step4Recommendations.tsx`, rendered by both the wizard header and the Settings
tab. No second string, so no second `.po` entry that can drift out of step with
the English — the Estonian translation already in the catalog serves both
surfaces (proved by a test that renders the tab through the catalog's own
`msgstr`).
**Human acceptance:** the copy and its placement on the tab are Jane's call
(marketing owns the text); the code change is what makes the same words appear
in both places.
**Relationships:** PRO-2298 (the copy itself, wizard step 4).

### PRO-2437 — The recurring Action Scheduler set is verified once an hour, not once a request (2026-09-10)

**Context:** the `init` registration that keeps the recurring jobs armed ran on
every single request and asked Action Scheduler eleven times whether a job
exists. Each question is a SELECT with a group JOIN on `actionscheduler_actions`,
which on the pilot store holds 466 148 rows — eleven of them on the front page,
every admin screen, every admin-ajax call.
**Decision:** the answer is cached in a timestamp option written after a
successful verification pass; while it is under an hour old the registration
returns before the first Action Scheduler call. Activation (which is also the
upgrade path) and deactivation delete the marker, so the set is re-armed on the
very next request whenever it actually changed.
**Rationale:** the recurring set only changes at those three moments. Anything
else that removes a job — a merchant clearing the Action Scheduler tables, a
crashed run — is rare and not urgent, and heals within the hour.
**Alternatives:** a transient. Rejected: a transient with an expiry is an option
row too, so it saves nothing, and its lifetime is owned by WordPress rather than
by us — activation and deactivation need to invalidate the marker
deterministically, which is a plain `delete_option()` on a plain option. An hour
was chosen over a day because a lost job should not stay lost for a day, and
over a minute because a minute leaves most of the cost in place.
**Relationships:** PRO-2433 (deactivation cancels the groups — the reason
deactivation must clear the marker); PRO-2438 (the janitor pruning our own old
Action Scheduler rows) is a separate reduction of the same table.

### PRO-2438 — The janitor prunes the plugin's own finished Action Scheduler rows (2026-09-10)

**Context:** Action Scheduler's own cleaner only purges `complete` and
`canceled` actions past its retention window; `failed` actions are kept
forever, with their log rows. The pilot store carried 466 148 action rows,
6 880 of them failed abandoned-cart actions from three months earlier. With
seven recurring actions on a 60-second cadence this plugin is that store's
heaviest scheduler producer, so the residue is ours to clear.
**Decision:** the existing daily janitor tick gained a second pass that deletes
actions on OUR hooks (`smly_plus_%` / `smly_rec_%`) in `complete`, `failed` or
`canceled` whose scheduled date is more than seven days old, together with
their log rows — ids selected first in bounded batches, logs deleted for those
ids, then the actions, mirroring the batch size and per-run ceiling the queue
prune already uses.
**Rationale:** seven days, because a finished action is diagnostic evidence
only while someone is still looking at the incident that produced it — the
queue rows behind it keep their own 30/90-day window and are what the Event Log
actually reads. Only our hooks, because another plugin's scheduler history is
not ours to decide about. `pending` and `in-progress` are never touched: they
are work, not history — the same rule the queue prune follows.
**Alternatives:** Action Scheduler's store API. Rejected: it has no bulk delete
by hook and age — it can only page through ids and delete one action at a time,
which is exactly the per-row load this is meant to avoid; hence raw `$wpdb`
SQL, on the column (`scheduled_date_gmt`) that the scheduler's own cleaner and
its `hook_status_scheduled_date_gmt` index use. Also rejected: shortening
Action Scheduler's global retention, which would change every other plugin's
history on the store.
**Relationships:** PRO-2433 (deactivation cancels our groups — stops the
production of new rows) and PRO-2437 (the same table, read side); this closes
the growth side.

### PRO-2394 — `CHANGELOG.md` is retired in favour of readme.txt and GitHub releases (2026-09-10)

**Context:** the repo carried two changelogs. `CHANGELOG.md` was the "fuller
repo-side log", but it stopped at 3.5.0 while `readme.txt` kept being updated
with every bump — so the file that promised more detail was the one that lied.
**Decision:** `readme.txt`'s `== Changelog ==` is the single changelog, with the
GitHub release notes carrying the same text per tag. `CHANGELOG.md` keeps
existing (old links resolve) but holds only a pointer to those two.
**Rationale:** one changelog can be kept true as part of the release recipe;
two cannot, and the second one going stale is worse than not having it. Both
survivors are already mandatory release steps (the readme bump, the GH release),
so nothing new has to be remembered.

### PRO-3187 — Transactional emails pick their workflow by the order's language (2026-09-24)

**Context:** order and shipping confirmations always went through one Smaily
workflow: `TransactionalGate` asked the resolver with no language, and Settings
showed a single row per transactional trigger. The send payload carries no
language, and a transactional workflow must be single-section, so a merchant
with a multilingual store could not route by language inside Smaily either.
**Decision (Erkki):** on a store with more than one detected language, each
transactional trigger gets one workflow row per language, **independent of
the multilingual mode**, all on the one `transactional` account. The gate
resolves the order's language (`ContactLanguageResolver::for_order`) and the
Router looks up exact language → default-fallback row → the `default` row. No
`{{ language }}` merge tag.
**Rationale:** Mode C means "one workflow, branch inside Smaily", which a
single-section transactional workflow can't do, so the mode can't be what
decides. The trailing `default`-row step keeps a store's existing single
mapping sending after the upgrade, before its per-language rows are filled
in. The suppression filters resolve with the email's order, so the WC
native email is suppressed exactly when the Smaily send for that order will
happen, never on the strength of another language's mapping.
**Rejected:** adding a `language` merge tag, which gives content switching
inside one template but no routing; following the site mode, which would
leave Mode C stores with no way to route.
**Limits:** `for_order` reads only WPML's `wpml_language` order meta (Polylang
guest orders resolve to the default language; since CON-457 it also reads
TranslatePress's `trp_language`); non-short language codes
(TranslatePress / site locale) mismatch as they already do for A/B
automations.

### PRO-2513 — The My Account "Smaily Campaign Intelligence" section shows only where Campaign Intelligence is live (2026-09-24)

**Context:** `ProfilingConsentAccount` rendered its explanation + checkbox on
every store's My Account dashboard, including stores that never connected the
rec engine — telling shoppers their data is used for recommendations when it
is not. Separately, the checkbox's state came from `may_profile()`, which on an
unreadable preference (no Smaily client before `SetupState::completed()`, or a
read error) fails open to `true` and caches that for a day — so the box showed
"ticked" when nothing was actually known.
**Decision (Erkki):** (1) one gate, `ProfilingConsentAccount::is_shown()` =
`SetupState::completed() && RecEngineSettings::sending_allowed()`, checked at
call time by BOTH `render()` and `handle_post()`; the hooks stay registered and
nothing stored is touched when hidden. (2) When shown, the box reflects
`ProfilingConsent::known_preference()` (?bool): the durable opt-out, else the
last successful/WP-side state (the stale cache), else `null` → a short notice
and no form. `fallback_on_error()` now reads the same `stored_preference()`
(`?? true`), so the two can't drift.
**Rationale:** `sending_allowed()` (connected AND not refused) is the existing
"the engine is really in use" predicate (PRO-1893) — a deactivated account
profiles nobody, so the claim would be just as untrue there. `completed()` is
the precondition for the Smaily read-back the section is built on. The
unknown-state fix is display-only because the gate's fail-open behaviour is
F3-31/PRO-1194's accepted, separately reasoned trade-off; the defect here was
only that the UI presented a guess as the shopper's answer. No form in the
unknown state because submitting it without the box would read as an opt-out.
**Rejected:** registering the hooks conditionally at boot (a connect/disconnect
would need a re-register; the call-time gate takes effect on the next page
load); gating on `is_connected()` (would keep the section on a deactivated
account); changing `may_profile()`'s return or cache on read failure (out of
scope — changes whether profiling happens); treating the daily cache as known
(it can hold the fail-open value).
**Superseded in part by PRO-3189 (2026-09-24).** Two parts of the above are
reversed after the 3.14.0 gate's delta security audit raised them as Low
findings (`docs/audits/SECURITY_DELTA_AUDIT_2026-09-24_3.14.0.md`):
(a) the gate is now `sending_allowed()` ALONE — `SetupState::completed()` is
dropped from `is_shown()`, for both render and POST. Why: rec-engine ingest
runs whenever the engine is connected, independent of the email wizard, so
hiding the section until the wizard's Finish removed the shopper's opt-out
while their data still flowed. The "precondition for the Smaily read-back"
reasoning above no longer holds as a reason to hide: without a Smaily client
the read-back yields the unknown state, which (b) now handles. (b) The unknown
state keeps the notice AND gets a single "Opt out of personalised
recommendations" button (no checkbox, nothing pre-ticked), in its own form
with the same nonce + logged-in checks. It posts a distinct field
(`ProfilingConsentAccount::OPT_OUT_FIELD`) the handler treats as opt-out only —
any checkbox field sent alongside is ignored, so it can never read as an
opt-in. Why: "no form because submitting it without the box would read as an
opt-out" was correct about the checkbox form, but left the shopper with no way
to say no while profiling fails open — a regression from before PRO-2513. An
explicit opt-out button has no such ambiguity. With no Smaily client the
opt-out still sticks locally (durable opt-out registry, so `may_profile()` and
`known_preference()` read false) and reaches the engine (`sending_allowed()` is
true); only the Smaily write is skipped. Unchanged: the consent wording, the
default state, the storage model, and the rest of the reasoning above.

### PRO-3191 — A durable store-side profiling opt-out holds until an explicit opt-in (2026-09-24)

**Context:** `ProfilingConsent::refresh()` stored every successful Smaily
read-back through `remember()`, and `is_allowed()` treats a contact with no
`smaily_rec_profiling` value as "allowed" (default-on, F3-31) — so any
successful read of such a contact REMOVED the email from the durable opt-out
registry. A shopper who opted out while the Smaily write was impossible (no
client before the email wizard's Finish — reachable since PRO-3189 shows the
button there — or a failed write) had the opt-out silently wiped at the next
read after the daily cache expired, and profiling resumed.
**Decision (Erkki):** a durable opt-out holds until an EXPLICIT opt-in: a
read-back of `smaily_rec_profiling = '1'`, or `opt_in()` from My Account. A
successful read with the field absent/empty, or a not-found contact, resolves
to "do not profile" and keeps the registry entry. When the read FOUND the
contact and it lacks the field, the opt-out is written to it once per refresh
through the existing `write()` (`smaily_rec_profiling = 0` + `_ts`, same
upsert, failures logged). No write for a not-found contact. An explicit '0'
or an unsubscribed contact behaves as before.
**Rationale:** a missing field says only that Smaily never heard the answer,
not that the shopper changed it. The write-back closes the gap at the source,
so Smaily and its later read-backs agree with the store. The upsert omits
`is_unsubscribed`, which preserves the contact's subscription status (the
contact-sync convention), so it cannot subscribe anyone; restricting it to a
found contact means it cannot create one.
**Rejected:** clearing on any successful read (the bug); writing back to a
not-found contact (the upsert would create a Smaily contact just to hold an
opt-out); changing `is_allowed()` for everyone (would turn default-on into
opt-in for contacts that never opted out anywhere — F3-31 is out of scope).

### PRO-3335 — Order, shipping and abandoned-cart emails link each product to its page (2026-09-29)

**Context:** order and shipping confirmations and the abandoned-cart reminder
sent seven attributes per product slot and no link to the product.
**Decision (Erkki):** one new tag, `product_url_1..10`, in the existing
`product_<field>_N` pattern, under the SAME name in all three payloads (the
two builders already share that naming). A plain permalink — no tracking or
campaign parameters (transactional mail goes through a separate Smaily
account, unrelated to Campaign Intelligence). Built once in
`ProductMatrixBuilder::product_url()`: empty unless the product is
published; a variation links through WooCommerce's own
`WC_Product_Variation::get_permalink()` — given the order line on a
confirmation (the options bought), the cart's variation on a reminder.
**Rationale:** empty instead of a trashed/draft product's dead link; the
existing seven fields are untouched, so no template changes meaning.
**Rejected:** tracking parameters (out of scope by decision); linking a
trashed product (its page is gone for the customer).

### PRO-3192 — The newest profiling choice wins over an older opt-in on the contact (2026-09-29)

**Context:** after PRO-3191 an explicit `'1'` on the Smaily contact still
lifted a durable opt-out at the next read. A shopper who opted in earlier and
later opted out in My Account while the Smaily write failed was therefore
switched back on by their OLDER answer.
**Decision (Erkki, 2026-09-29):** the store records WHEN it made the opt-out.
A contact's `'1'` lifts it only when its `smaily_rec_profiling_ts` is NEWER
than that moment; an older `'1'`, or one with no (parseable) timestamp, keeps
the shopper opted out and the opt-out is written to the contact again (same
`write()` upsert). Nothing else changes. The registry value
(`smly_profiling_optouts[hash]`) is now the moment: the Unix time of a
store-side opt-out (My Account `opt_out()`, or the store writing the opt-out to
the contact — so the moment matches what the contact then holds), or `0` for an
entry that only mirrors a Smaily read-back (`'0'` or unsubscribed) — any
timestamped `'1'` is newer than that, which keeps PRO-3191's behaviour for
those entries (e.g. a resubscribed contact whose `'1'` predates the
unsubscribe).
**Entries recorded before this change** hold `true` (no moment) and cannot
tell a My Account opt-out from a mirrored one. They are read the safe way: as
the newest answer, so no `'1'` lifts them; the opt-out is written to the
contact and that write records the moment, after which a genuinely newer
`'1'` is respected again. Cost: an old mirrored entry whose contact now holds
`'1'` gets the opt-out written over it once; the shopper can opt back in from
My Account. Choosing the other reading would leave exactly the case this
issue fixes open for pre-existing opt-outs.
**Rejected:** stamping read-back mirrors with the read time (a resubscribed
contact's older `'1'` would then be overwritten with an opt-out the shopper
never made); treating pre-existing entries like mirrors (reopens the bug for
them); a migration stamping all old entries with the upgrade time (more code
for the same safe outcome).

### PRO-3406 — A registered buyer's newsletter tick is saved as the store's consent record (2026-09-29)

**Context:** in consent mode a registered customer is synced only when
`user_newsletter` is 1 (`ContactAudience`), and the order path deliberately
skips account holders. Nothing wrote that meta at the checkout or at
registration: the classic checkout read the tick and dropped it, the My Account
registration and a checkout-created account failed the account-details nonce
`Profile_Settings` checked, and the block checkout treated a new account as a
guest (the Store API sets its customer id after the request hook). Ticking the
box later in My Account → Account details was the only path that worked.
**Decision (Erkki, 2026-09-29):** an explicit tick is saved as
`user_newsletter = 1`, and the existing meta-transition handler
(`HookHandler::handle_newsletter_change()`) sends the contact with
`is_unsubscribed = 0`. `ContactAudience` is unchanged. One writer,
`HookHandler::record_newsletter_optin()`, fed by:
- classic checkout — `woocommerce_checkout_update_user_meta( $customer_id,
  $data )` (WooCommerce has verified the checkout nonce; covers a logged-in
  buyer and an account created there);
- My Account registration — `woocommerce_created_customer`, checked against
  the `woocommerce-register` nonce and the field being offered;
- block checkout — the request hook keeps the tick as order meta
  `_smaily_newsletter_optin = 1` (an unticked resubmission of the same order
  deletes it, so a failed-payment retry keeps only the final choice), and
  `woocommerce_store_api_checkout_order_processed` records it for the order's
  customer id, which exists by then. The order meta also stays as evidence.
The writer only ever writes 1, only on an explicit tick, and only in consent
mode after the wizard: an unticked box is never an opt-out; legitimate interest
and checkout-only keep their behaviour (a record there would also hide the box
on later checkouts); before the wizard the legacy sync owns the tick. A tick
over an earlier Smaily unsubscribe follows the existing re-grant rule.
**Rejected:** widening `ContactAudience` to let a registered buyer through the
order path (would bypass the store's consent record and the reconcile);
writing 0 for an unticked box (an absent tick is not a withdrawal).

### PRO-3426 — The block-checkout newsletter consent marker is exported and erased (2026-09-29)

**Context:** PRO-3406 keeps order meta `_smaily_newsletter_optin = 1` on a
block-checkout order whose buyer ticked the newsletter box — consent evidence,
and personal data about that buyer. The WP Privacy exporter/eraser
(`GdprHandler`) and `DATA_MODEL_GDPR.md` did not know it, so a subject-access
or erasure request answered incompletely.
**Decision (Erkki, 2026-09-29):** the marker is INCLUDED in the personal-data
export — one item per marked order, in the plugin's existing export group,
giving the order number and "Newsletter consent given at checkout: Yes" — and
REMOVED from every order of the requester on an erasure request (the eraser
reports it as removed; an order without it is not saved). Found through the
same `wc_get_orders`-by-billing-email lookup as the rec markers, read and
deleted through the order API (HPOS and legacy alike).
**Rationale:** the Smaily contact keeps its own consent history, so the store
does not need a WordPress copy of the evidence once the person has asked to be
forgotten.
**Rejected:** keeping the marker after erasure as proof of consent (that
record lives in Smaily).

### PRO-3190 — Order confirmations carry what a real confirmation template shows (2026-09-29)

**Context:** a pilot merchant moving its order-confirmation email from its own
automation to Smaily Connect needs data the transactional `context` did not
carry: subtotal/tax/shipping, the status, the method codes, the line discount,
and the customer's addresses, phone and order note.
**Decision (Erkki, 2026-09-29):** add fields only — no existing field changes
name or format. For every confirmation: `order_subtotal` (product lines after
discounts), `order_tax`, `order_shipping` (with its tax) formatted like
`order_total`, gross; `_raw` copies of those four
(`wc_format_decimal(x, wc_get_price_decimals())`, free shipping = `0.00`);
`order_status` (shown name) + `order_status_id` (bare slug);
`payment_method_id` + `shipping_method_id` (each shipping line's method id,
joined with `", "` exactly like WooCommerce joins the titles into
`shipping_method`, so the two list the lines in the same order); and
`product_discount_percent_N` = `round((1 − price/base_price) × 100)` from the
order line (coupon discounts only — no live product lookup), `"0"` on a filled
slot without discount, `''` on an unused slot.
**Personal data behind a switch, OFF by default** (the WooCommerce tab's
"Include addresses, phone and order note",
`smly_plus_transactional_personal_data_enabled`, stored like the other
default-off transactional flags): `shipping_first_name`/`_last_name`,
`billing_`/`shipping_` `address_1`/`address_2`/`postcode`/`city`/`country`
(the country's WooCommerce name, else the code), `billing_phone` — and
**`customer_note` too**: it is free text a shopper types, so it can hold
anything personal; it is sent only while the switch is on. While on, every
key is present (`''` when unknown, e.g. no delivery address on a pickup
order); while off, none is. Both confirmations share one builder, so the
switch covers both.
**Merchant extras** instead of more built-ins: filter
`smaily_connect_transactional_email_fields` (`$fields = []`, `WC_Order`,
`$trigger`) adds order-level fields, `smaily_connect_transactional_email_product_fields`
(`$fields = []`, `WC_Order_Item_Product`, `WC_Order`) per-line ones (keys
start with `product_`, sent as `<key>_1..10`, every slot prefilled `''`).
`build()` takes the trigger for the first (also from "Send again"). Rules:
a built-in key always wins — and the personal-data keys stay reserved while
the switch is off, so a snippet can't send them past it; key
`^[a-z][a-z0-9_]{0,63}$`; scalar values only, cast to string, cut at 1000
characters, then escaped like every text field; at most 20 keys per filter.
Anything else is dropped and written to the WP_DEBUG log (`DebugLog`); a
throwing filter adds nothing, so a broken snippet cannot break checkout or
the send.
**GDPR erasure:** nothing to add — `EventQueue::redact_json()` keeps an
allowlist of impersonal routing keys and blanks everything else, so the new
personal-data keys are blanked in a stored row's `payload.context` and in its
recorded request by construction (pinned by a unit test through the real
builder).
**Template guidance instead of code changes:** test an empty product slot
with `!= ""` (or `{% if product_name_N %}`); `over_10_products` is absent at
≤10 products, so test `== "true"`; formatted amounts already carry the
currency sign — use the `_raw` fields to format your own.
**Rejected:** sending addresses/phone by default (personal data a template may
not need); renaming or reformatting existing fields to suit the pilot's
template (would break every other merchant's template); a live product lookup
for sale-price discounts (the order line is what the customer paid).

### PRO-3433 — Accept the risk that a newsletter tick on a new account can resubscribe an address (2026-09-29)

**Context:** the 3.15.0 security delta audit (Low 1,
`docs/audits/SECURITY_DELTA_AUDIT_2026-09-29_3.15.0.md`) found that since
PRO-3406 a newsletter tick on an account created in the same request (My
Account registration, or an account created at the classic or block checkout)
subscribes an address WooCommerce never verified, and the transition
handler's `is_unsubscribed = 0` overrides a prior Smaily unsubscribe. Anyone
can register an address that has no account yet and tick the box.
**Decision (Erkki, 2026-09-29):** accept the risk; no code change. A tick on a
new account keeps following the existing re-grant rule (PRO-3406).
**Rationale:** the harm is limited to unwanted marketing email (every message
carries Smaily's unsubscribe link, and an unsubscribe comes back through the
reconciler); it works only for an address with no account on the store yet,
because WooCommerce refuses to register an address that already has one; and
the same class of exposure already exists through public signup forms and the
checkout-only / guest modes, where a guest checkout sends
`is_unsubscribed = 0` for whatever email is typed.
**Rejected (both deferred, not ruled out):** not overriding a prior Smaily
unsubscribe for an account created in the same request (omit
`is_unsubscribed` when the contact is found unsubscribed); sending
new-account ticks through a Smaily double opt-in workflow.
**Relationships:** PRO-3406 (the consent writer); the audit's Low 2 (PRO-3434,
strict profiling-timestamp parsing) is fixed before 3.15.0 instead.

### PRO-3434 — Only a strict, past profiling timestamp can lift a store opt-out (2026-09-29)

**Context:** 3.15.0 security delta audit, Low 2. PRO-3192 compared the
contact's `smaily_rec_profiling_ts` to the opt-out moment through a bare
`strtotime()` with no upper bound, so "tomorrow", a far-future date or any
other string PHP happens to understand counted as newer and lifted the
shopper's newest choice.
**Decision:** the timestamp counts only when it is (1) exactly the form the
plugin writes, `Y-m-d\TH:i:s\Z` (`IsoDate::to_z()`), parsed by its strict
inverse `IsoDate::parse_z()` (`createFromFormat` + round-trip, so no relative
words, offsets, fractions, trailing data or rolled-over dates), and (2) not
more than 5 minutes (`ProfilingConsent::CLOCK_SKEW_ALLOWANCE`) in the future.
Anything else is read like an absent timestamp — older — so the opt-out holds
and is written to the contact again (PRO-3192's rule, unchanged). A valid past
timestamp newer than the opt-out is still respected.
**Rationale:** the plugin is the only known writer of this field and always
writes the Z form; the Smaily read-back returns the stored string as is
(`ClientTest` fixture). Being strict fails toward the shopper's opt-out, and
they can opt back in from My Account. The skew allowance only has to absorb
drift between the servers of one store (the same clock stamps and compares;
NTP keeps drift to seconds) — 5 minutes is generous for that and far too
short to carry a fabricated "later" answer across a real opt-out.
**Rejected:** any ISO-8601 variant (`+00:00`, fractions) — no writer produces
them, and each extra form is another way to lift an opt-out; no allowance at
all (a store behind a load balancer could see its own fresh opt-in a few
seconds "ahead").

### PRO-3623 — A new engine connection is accepted only on https://intelligence.smaily.com (2026-10-05)

**Context:** cross-repo note from the Magento security review (PRO-3575).
`SetupExchange::parse_setup_url()` accepted any host, and the engine's
setup reply (`engine_base_url` + the endpoints map) was stored unchecked, so a
pasted setup link could send the setup token — and from then on the store's
customer and order data — to another server.
**Decision:** `SetupExchange::is_allowed_engine_url()` accepts only `https` on
exactly `intelligence.smaily.com` (no port, no user info; whitespace, control
characters and backslashes refused). The setup-exchange route refuses any
other host with `invalid_setup_url` before a request, and
`SetupExchange::exchange()` refuses the same (defense for every caller, incl.
`bin/exchange-setup-token.php`) and turns a reply whose base URL or ANY
endpoint fails the check into `host_not_allowed`, which is never stored. A bare
token is held to the same rule: the base it reuses (the route's `base_url`
param, or the stored base in the bin script) must itself pass. The check runs
at exchange time only — a connection stored earlier (e.g. on a retired preview
alias) keeps working until it is replaced. Test seam: the PHP constant
`SMAILY_CONNECT_TEST_ENGINE_HOST`, defined only in the integration bootstrap
(the mock engine runs on `http://127.0.0.1:<port>`); it lets that one host
through over http or https on any port. The dev wp-env needs no seam — the
sandbox tenant lives on `intelligence.smaily.com` too.
**Rationale:** parity with Magento; a constant rather than a filter because a
constant cannot be switched on per request by any plugin or theme, is never
defined by this plugin, and is visible in exactly one place.
**Relationships:** narrows F3-4's "flexible — the engine could one day move"
rationale: moving the engine to a new host now needs a plugin release (one
constant). F3-4's paste-the-full-URL decision itself is unchanged.

### PRO-3620 — The browse relay is hardened as in Magento (2026-10-05)

**Context:** the Magento security review (PRO-3575) hardened its browse relay
three ways; the WooCommerce `/relay` (`BeaconEndpoint`) had the same gaps. It
still forwarded a browser-supplied `external_id` — on a browse event the
platform user id the engine binds the event to (§6), so a guessed sequential
WP user id attached anonymous browsing to a real customer. Its engine call ran
with the default retry policy inside a shopper's request: up to 5 attempts of
15 s each, back-off sleeps, and an unbounded engine-requested Retry-After wait.
And the per-IP limit was skipped when REMOTE_ADDR was missing or not an IP
(e.g. `unix:` behind a socket proxy), leaving only the session counter, whose
key is a cookie the client chooses.
**Decision:** (1) `external_id` leaves the `/relay` field whitelist (the
PRO-1486/PRO-1712 pattern); the browser asserts no identity — identity comes
only from the engine-issued visitor token, `attach_logged_in_identity()`
(PRO-1389, unchanged) and the login identity merge. (2)
`Client::ingest_browse()` is ONE attempt bounded by
`Client::BROWSE_TIMEOUT_SECONDS` = 3 s for the whole request (Magento's
bound), no redirect, no retry, no back-off or Retry-After wait — regardless of
the client's retry ceiling; every other engine call keeps its policy. (3) The
per-IP counter always runs: a request with no usable address counts against
one shared bucket. The key stays REMOTE_ADDR only; forwarding headers count
only where the web server is configured to rewrite REMOTE_ADDR from them.
**Rationale:** browse is loss-tolerant telemetry; a slow or throttling engine
must cost the batch, never a storefront PHP worker. The session counter alone
cannot bound a client that discards cookies, so the address counter has to be
the one that always applies.
**Rejected:** a filter to trust a forwarding header for the rate-limit key —
not added speculatively; a store behind a CDN/reverse proxy that does not
restore the client address shares one bucket per proxy address (unchanged
behavior), and the fix there is the server's real-IP configuration.
`smaily_rec_id`/`smaily_ctx` needed nothing: PRO-1712 already removed them.

### PRO-3796 — The abandoned-cart reminder writes `over_10_products` on every send (2026-10-05)

**Context:** the reminder set `over_10_products = true` only past 10 products
and otherwise left the field out. Smaily keeps an absent field and overwrites
an empty one, so a larger cart's `true` stayed on the contact and the next,
smaller cart's reminder still claimed further items.
**Decision:** prefill the flag `''` together with the product slots in
`CartPayloadBuilder`; past 10 products it is `true`, as before. Same rule as
the Magento plugin (PRO-1957). Field name and `true` value unchanged (legacy
template parity). Order and shipping confirmations are unchanged: their
context is per send, not stored on the contact.
**Rejected:** sending `false` — a template tests `== "true"`, and the empty
value is what every unused product slot already carries.

### PRO-3750 — A Smaily "invalid data" answer (code 203) fails the row on the first attempt (2026-10-05)

**Context:** Smaily can answer HTTP 200 with a `{code, message}` body that
refuses the request; code 203 "invalid data" rejects the same data again on
every retry. The Magento plugin retried it five times and fixed that
(PRO-1962). Here the Client throws only on non-2xx, so the main Flusher and
the cart flusher's routed path marked a 203 answer **sent**; only the cart's
legacy-autoresponder fallback failed it (as `smaily_response_code_203`).
**Decision:** both Smaily-queue flushers read the stored exchange after a
dispatch; `RetryPolicy::permanent_envelope()` turns code 203 into a terminal
failure `permanent_envelope_203: Smaily API returned code 203: <message>` —
no attempt spent, Smaily's answer kept, the same class as Magento. Every
other code on HTTP 200 keeps its handling (main flusher and routed cart path:
sent; cart fallback: `smaily_response_code_<n>`). TransactionalFlusher
already fails any non-101 at once and is unchanged. *(Superseded for the other
codes by PRO-3862 below: none is marked sent any more.)*
**Rejected:** making the Client throw on every non-101 envelope — it changes
every other caller (backfill, consent writes) and every other code, which
this issue does not cover.

### PRO-3673 — The browse-tracking toggle says where consent comes from (2026-10-05)

**Context:** without the WP Consent API the browse tracker has no consent
signal and sends nothing (F3-50); only the dismissible admin notice said so,
not the setting itself.
**Decision:** `EnvDetector` emits `consentApiPresent`
(`function_exists( 'wp_has_consent' )`, the notice's own check) in the boot
env; a line under the toggle says either that consent comes from the store's
consent plugin, or that browse tracking sends nothing until a consent source
is connected, with a link to the WP Consent API plugin on wordpress.org.
Shown whatever the toggle state, as in the Magento plugin (PRO-3664). The
admin notice and how consent is decided are unchanged.

### PRO-3788 — Storefront recommendations: a server-rendered block + shortcode, and the context cookie rule (2026-10-05)

> **Changed by PRO-3835 (2026-10-06):** the cards are no longer rendered on
> the page — a consent-gated script asks a store route after the page loads;
> returning guests are asked about by the visitor token; the timeout is 10 s.
> The context cookie rule below is unchanged.
>
> **Changed by CON-449 (2026-11-26):** the cards now bring a default
> stylesheet (zero-specificity rules) and an add-to-cart button; "no plugin
> stylesheet" below is superseded.

**Context:** contract v1.9.0 (§15) lets the store ask the engine for a
logged-in shopper's current recommendations by the store's own customer id,
and makes `smaily_rec_ctx` decide the channel of a purchase (`storefront` =
a store credit). On the pilot, 30 of 75 orders with a `smaily_rec_id` in 90
days carried no `smaily_rec_ctx`. Cause (engine `lib/sync/url-builder.ts`
before engine commit `7e7a6e7`): an email slot without an intent (a
cold-start fill) linked with `smaily_rec` but NO `smaily_ctx`, so no context
cookie was ever written; the plugin's two writers and the order stamping
were already symmetric. The engine now always sends `smaily_ctx`
(`email` for such slots), which fixes new emails; already-sent emails keep
the old links.
**Decision:** (1) both cookie writers (`LandingCapture::resolve()` and
`public/js/lib/attribution.ts`) apply the v1.9.0 rule identically: a landing
with a valid `smaily_rec` and no valid `smaily_ctx` CLEARS `smaily_rec_ctx`;
the guarded `utm_content` fallback (no `smaily_rec`) never clears; a refused
(non-UUID) `smaily_rec` touches neither cookie. (2) The widget is the
`smaily/recommendations` block + `[smaily_recommendations]` shortcode, placed
by the merchant only, rendered server-side (the API key never reaches the
browser) by `StorefrontRecommendations`: logged-in + `sending_allowed()` +
`ProfilingConsent::may_profile()` gate the call; one attempt, 1 s timeout,
no Retry-After wait; the answer (empty included) cached per shopper for
1 hour under tenant + md5(user id), errors not cached; 4 cards built from
the store's own product data (`is_visible()` decides), linked
`?smaily_rec=<rec_id>&smaily_ctx=storefront`.
**Rationale:** the timeout follows §15's hard 1 s. The cache is 1 hour
(Erkki 2026-10-05: 1 h per contract §15) — the first cut used 5 minutes
from the design's "cached briefly"; the engine serves already-issued
recommendations, so a fresher answer buys little and costs engine load and
page-render calls. One constant (`CACHE_TTL`). WooCommerce
loop classes (`ul.products li.product`) let the theme style the cards with no
plugin stylesheet. Local product data keeps price/stock live and the link on
the store's own domain and language.
**Rejected:** client-side rendering (would need a public proxy and leak
per-shopper data to page caches); automatic placement (Erkki: the merchant
decides); defaulting a missing context to `email` on the order (the contract
forwards the cookie, it never invents one).

### PRO-3627 — A profiling choice and the purchase marker go only to a contact Smaily already has (2026-10-05)

**Context:** Smaily creates a contact that is sent without a subscription
status as **subscribed** — its soft opt-in default (Erkki, 2026-10-02, found
in the Magento plugin, PRO-3619). Two writes upserted the contact without a
status: the My Account profiling choice (`ProfilingConsent::opt_out()` /
`opt_in()`), and the abandoned-cart purchase marker
(`abandoned_cart_purchased_at`, PRO-1723). For an address Smaily did not
have, each created a subscribed contact for someone who never subscribed.
The PRO-1723 guard (the marker goes only after a delivered reminder) does
not prove that Smaily has the contact.
**Decision (Erkki, 2026-10-05):** both writes first read the contact
(`Client::get_contact_consent()`, the same `GET contact` the profiling
read-back uses) and write only when Smaily has it.
- **Profiling choice** (synchronous, no queue row): a contact Smaily does not
  have keeps the choice store-side only — the durable opt-out registry, the
  caches and the engine opt-out/opt-in are unchanged. A failed read writes
  nothing; as with a failed write before, it is logged and the next read-back
  reconciles (a durable opt-out is carried to a found contact by the PRO-3191
  path, which already wrote only to a found contact and skips the extra read).
- **Purchase marker** (a `contact.sync` queue row): `Flusher` reads the
  contact before the upsert. A contact Smaily does not have closes the row as
  a terminal skip (`mark_sent` + `last_response` `{outcome: skipped, note}`,
  no `sent_payload`) — never retried. A failed read throws into the normal
  `RetryPolicy` ladder (temporary: 1m/5m/15m/1h, given up after 5 attempts;
  4xx bar 429: failed at once), and the stored exchange shows the read.
- Neither write sends `is_unsubscribed`, and nothing else on the contact
  changes.
**Rationale:** the store must not subscribe a person through a side channel;
a lost marker or a store-only profiling choice costs far less than an
unwanted subscription. One read per write is cheap at these volumes (a My
Account submit; a purchase after a reminder).
**Not done:** sending a status with the write — it would still create a
contact for an unknown address, and the approved design sends no status
change either way; caching the existence answer (Magento caches it for a
day; these writes are rare enough to read each time).
**Relationships:** PRO-1723 (the purchase marker), PRO-3191/PRO-3192 (the
profiling carry-over), Magento PRO-3619 (the same fix).

### PRO-3743 — Connecting Campaign Intelligence starts the catalog import, with a hold-back window (2026-10-05)

> **Partly superseded by CON-247 (2026-11-02):** connecting now starts the
> customers and orders imports too, one after another after the catalog
> import; "customers and orders still start only by hand" below no longer
> holds. The catalog part — the delay, Hold back, a running import left
> alone — is unchanged.

**Context:** Erkki's 2026-10-04 decision for every store plugin (Magento
PRO-3741), contract v1.8.3 §3: the full catalog reaches the engine once, at
setup, then only changes. Before this, a merchant who connected but never
pressed Products "Import now" had a catalog of only the products saved since.
**Decision:** a successful setup exchange (the REST handler's success branch,
right after `RecEngineSettings::store()`) starts the existing products
backfill — same job row, same `smly_plus_backfill_tick` hook and group —
through `CatalogImportOnConnect`, with the first tick scheduled
`DELAY_SECONDS` (180) out. The response carries `catalogImport:
'started'|'unchanged'`; on `started` the Campaign Intelligence screen (wizard
step and Settings tab, same component) shows a "Catalog import started" notice
whose **Hold back** is the existing `/backfill/cancel` — it unschedules the
tick, so held back in time nothing is sent. A products row already `running`
(queued or mid-walk) is left untouched: no second import, the running one
resumes from its cursor. Customers and orders still start only by hand.
**Rationale:** reusing the manual start path keeps one import implementation
and one cancel; the delay is what makes the hold-back real (the manual start
fires its tick at once). Hooking in the REST handler, not in `store()`, keeps
dev tooling (`bin/exchange-setup-token.php`) from starting imports and lets
the response tell the UI. No new AS hook or group, so `Deactivation::AS_GROUPS`
is unchanged.
**Rejected:** deriving the notice from status alone (`running` with nothing
processed) — a manual "Import now" passes through the same state for a few
seconds and would flash the notice.

### PRO-3707 — The automations screen shows what the engine stored; a real-sends request is known from the plugin's own last save (2026-10-05)

> **Superseded in part by CON-455 (2026-11-26):** there is no real-sends
> request any more, so `realSendsRequested` and the "Waiting for Smaily's
> confirmation" label are gone. The card shows the §12 `setup[]` state; the
> re-read after every save, test send and switch stays.

**Context:** contract §13 (v1.8.2, PRO-3705): the engine stores an enabled
row sent with `test_mode: false` in test mode unless a Smaily operator has
switched that trigger's real sends on, and answers the PUT exactly as before.
The settings screen kept its own draft after a save, so "Activate for real…"
plus Save showed the trigger as live while it still sent only to test
addresses.
**Decision:** every successful engine save is followed by a §12 re-read; the
card's status label shows the STORED state (Off / Test mode / Waiting for
Smaily's confirmation / Live — real sends on), not the draft. "Waiting" is
known from the plugin's own last successful save in this page session
(`engineAutomations.realSendsRequested`), because the §12 read has no field
that tells a request apart from plain test mode. While a request stands, the
hydrated draft keeps `test_mode: false`, so a later save repeats the request
instead of silently withdrawing it (**superseded by CON-172**: a save never sends
`test_mode: false`; the request stays on the plugin's screen only). The go-live step says Smaily switches real
sends on after the merchant's confirmation and links Smaily support.
**Rationale:** the engine stays the authority for what is stored (F3-51);
the request is the plugin's own act, not a copy of engine state, so no local
cache of the config is introduced.
**Rejected:** persisting the request in a WordPress option (a local record
F3-51 rules out, and it would drift from an operator decision made
engine-side) — the waiting label therefore disappears on a page reload; the
proper fix is the engine exposing the request in §12 (follow-up).
**Relationships:** F3-51, F3-52 (going live is a confirmed separate act —
now a request).

### PRO-3609 — "All customers" is the EU soft opt-in, and the admin says what it requires (2026-10-05)

**Context:** PRO-3407 recorded as unverified that Smaily creates a brand-new
contact sent without `is_unsubscribed` as subscribed — the behaviour the
legitimate-interest preset relies on (`docs/CONTACT_SYNC_MODES.md` § 5).
**Decision (Erkki, 2026-10-02, across the Smaily plugins):** verified — Smaily
does. The legitimate-interest ("All customers") preset means the EU soft
opt-in: a customer new to Smaily becomes a subscriber, a customer who
unsubscribed stays unsubscribed, for the import and the live sync alike. The
Woo behaviour (omit the status for non-subscribers) is unchanged. Where the
merchant picks the preset (Step 2, wizard and Settings), the warning banner
names what soft opt-in requires: marketing only about products similar to
what the customer bought, a clear way to refuse marketing at purchase, and the
merchant's own responsibility for the legal basis.
**Rationale:** the plugin provides the mechanism; the merchant carries the
legal basis (§ 10). Naming the three conditions once, where the choice is
made, is the least a merchant needs — no further legal advice.
**Relationships:** F3-48 (the presets); PRO-3407 (the assumption); PRO-3408
(decided 2026-10-05: the preset keeps syncing every WordPress user, staff and
admins included — no role filter).

### PRO-3806 — Elementor Pro forms get a native "Smaily" action; a form signup is fresh consent (2026-10-06)

**Context:** a merchant wanted Elementor Pro's Form widget to send signups to
Smaily directly — keeping Elementor's design, consent fields and reCAPTCHA —
without Contact Form 7 or Make. The plugin had Elementor widgets (PRO-2440) but
no action under Elementor Pro's Actions After Submit.
**Decision:** a `smaily` form action (`integrations/elementor/form-action.class.php`,
registered on `elementor_pro/forms/actions/register` only when Elementor Pro's
`Action_Base` exists) that adapts Elementor's record to
`Integrations\Elementor\FormSubscription`, which holds every rule:
- Two modes: **Newsletter signup** (every submission) and **Contact form with
  marketing consent** (only when the configured consent field is ticked; no
  consent field configured = nothing sent). No consent never adds an Elementor
  error, so the form's other actions are unaffected.
- **Only mapped fields are sent:** email (required, trimmed + lowercased,
  `is_email()`), optional name → `name`, and explicit form-field → Smaily-field
  rows (`[a-z0-9_]{1,64}`, reserved names refused, empty values left out).
- **Consent rule (Erkki, 2026-10-05):** a signup through the form is fresh
  explicit consent, so the upsert (`contact.php`) always sends
  `is_unsubscribed = 0` — a contact who unsubscribed earlier is subscribed
  again. The optional workflow is then triggered with `force_opt_in = false`
  and the email only: the upsert already subscribed the contact, and the legacy
  client's `force_opt_in = true` default is not used.
- **Source on the contact:** `elementor_form_name`, `elementor_form_url`,
  `elementor_form_submitted_at` (UTC `Y-m-d H:i:s`, the automation-marker
  shape) — merchant-visible and permanent, documented in the docs site's
  merge-tag section.
- **Envelope check:** an HTTP failure (the client's `ApiException`) and any
  body code other than 101 on HTTP 200 both fail the upsert; the visitor gets a
  generic Elementor error, the editor an admin-only line with the technical
  reason (no credentials — the action has no credential control and uses the
  saved connection).
- **Partial failure:** the subscriber write decides the outcome. A failed
  workflow trigger after a successful write is success for the visitor and is
  logged (`DebugLog`, no email address in the line).
- **Double submit:** a 5-minute transient keyed on form id + form name + email
  stops the workflow firing twice (finite TTL — never `set_transient( …, 0 )`).
  Best effort: two requests in the same instant can both pass.
- The workflow dropdown reuses `Client::list_autoresponders()` (active only),
  cached 5 minutes, and is only fetched for a user who can edit posts in the
  admin — never during a visitor's submission. An exported form drops the
  workflow choice (it belongs to this site's Smaily account).
**Rationale:** Elementor runs actions only after its own validation and spam
protection, so the action needs no spam handling of its own; keeping the logic
out of the class that extends Elementor Pro makes it testable without Elementor
Pro. Multilingual account routing is out of scope: the default account is used.
**Alternatives:** Elementor Pro's `Fields_Map` control (remote field fetch, more
Pro internals) — rejected for plain field-ID controls like Elementor's own
documentation example; sending the whole submission — rejected (data
minimisation, the acceptance criteria).
**Relationships:** sits beside the PRO-2440 widgets (same Elementor admin
class); the opposite of the contact-sync rule (PRO-1716 / F3-48) that never
resubscribes on a routine sync — here the visitor's own form submission is the
consent. A real Elementor Pro submission is human acceptance (no licensed
Elementor Pro in the test environments).

### PRO-3831 — `elementor_form_url` is sent only for a page on the store's own host (2026-10-06)

**Context:** the 3.16.0 security delta audit (Low 1). Elementor Pro takes a
submission's page URL from the form POST, so a visitor can put any `https://`
address into `elementor_form_url`. The field is documented as "the page the
form was sent from"; a merchant who puts it into the welcome workflow as a link
would send an attacker's link from the merchant's own sender.
**Decision:** `FormSubscription` sends the field only when the address is
`http(s)`, has no user info, no whitespace / control characters / backslashes,
and its host equals the host of `home_url()` or `site_url()` (case-insensitive,
exact match — no subdomains). Otherwise the field is left out and the rest of
the signup is sent unchanged (Smaily keeps any earlier value). The docs site
says so (EN+ET).
**Rationale:** keeps the field true to its name without losing the signup.
**Alternatives:** store only the path — rejected: a different shape under a
permanent, merchant-visible field name; accept the risk — rejected by Erkki
(2026-10-06, fix before 3.16.0).
**Relationships:** PRO-3806 (the action); the host rule mirrors
`SetupExchange::is_allowed_engine_url()` (PRO-3623).

### PRO-3832 — A page that shows recommendation cards is marked not to be cached (2026-10-06)

> **SUPERSEDED by PRO-3835 (2026-10-06):** the page no longer carries any
> shopper's cards — it prints the same empty container for every visitor and
> the cards come from a separate `no-store, private` answer — so the
> `DONOTCACHEPAGE` / `nocache_headers()` marking and its `headers_already_sent()`
> seam are removed. Kept below as the record of why it existed.

**Context:** the 3.16.0 security delta audit (Low 2). The recommendations block
and shortcode print one shopper's cards (and their `rec_id`s) into the page
HTML with no do-not-cache signal. A cache that does not skip logged-in visitors
(a CDN "cache everything" rule, a cookie-stripping Varnish) would serve them to
every later visitor and credit their purchases to the first shopper.
**Decision:** when `StorefrontRecommendations::render()` returns cards it calls
`wc_maybe_define_constant( 'DONOTCACHEPAGE', true )` and, while headers are not
yet sent, `nocache_headers()`. A render with nothing in the slot sets neither,
so the page stays cacheable. `headers_already_sent()` is the LandingCapture-style
test seam. The docs site says so (EN+ET).
**Rationale:** `DONOTCACHEPAGE` is honoured by the common WordPress page
caches; the headers cover a proxy or CDN in front. Marking only when cards show
keeps the cost on the pages that need it.
**Alternatives:** client-side rendering — rejected in PRO-3788 (the engine key
stays on the server); accept the risk — rejected by Erkki (2026-10-06, fix
before 3.16.0).
**Relationships:** PRO-3788 (the block); WooCommerce marks its own cart and
checkout pages the same way.

### PRO-3835 — Storefront recommendations load after the page, for logged-in shoppers and returning guests (2026-10-06)

**Context:** the PRO-3788 block asked the engine on the page render and only
for a logged-in shopper. On the pilot almost every buyer checks out as a guest
(a handful of customer accounts), pages already take seconds, and the store
runs behind a full-page cache — so the block showed nothing to almost everyone
while adding up to a second to the render, and PRO-3832 then had to keep the
pages that did show cards out of the cache.
**Decision (design approved by Erkki, 2026-10-06):** (1) the block and the
shortcode print one empty container, the same for every visitor, and enqueue
`sc-recs.js` (its own IIFE Vite pass, `--mode recs`); no engine call and no
per-shopper data during the page render, so the page may be cached and the
PRO-3832 marking is removed. (2) After the `load` event, and only when
`window.wp_has_consent(category) === true` (the browse runtime's category and
filter `smaily_connect_beacon_consent_category`, fail-closed), the script asks
`GET /wp-json/smaily-connect/v1/recommendations` once and puts the returned
`{html}` into the container; empty, error or timeout shows nothing. (3) The
route (`REST\RecommendationsEndpoint`) is public: 404 unless
`sending_allowed()`; a per-address limit through `RequestThrottle` (shared
with `/relay`, 120 per 60 s); an empty answer to a request another site makes
(`Sec-Fetch-Site: cross-site`/`same-site` — WordPress sends credentialed CORS
headers for any origin); `Cache-Control: no-store, private` on every answer.
(4) It names the shopper from server state only: the WP user id from the
`logged_in` cookie (validated directly, like `/relay`), else the engine
visitor token from the `tracking_cookie_name` cookie (`smaily_rec_uid`), else
nobody — then no engine call. A token in the request is ignored. An opted-out
logged-in shopper (ProfilingConsent) is never asked about, not by the token
either; for a guest the engine applies the opt-out on the token path. (5) The
cache key is tenant + md5(identifier type + value), one hour, as before. A
failed engine call (error, timeout, 4xx/5xx) is cached as an empty answer for
10 minutes (`FAILURE_CACHE_TTL`): it bounds load on an engine that cannot answer
yet (an engine before contract v1.10.0) and covers the engine outage PRO-3819
names — one call per shopper per 10 minutes instead of one per page view.
(6) The engine client timeout is 10 s (§15 v1.10.0: at most 10 s from a
background request; the engine ends a request after 10 s), still one attempt
and no Retry-After wait.
**Wire shape (contract v1.10.0, engine `967287f541fa`, PRO-3834):** a guest is
named by `smaily_visitor_token` in place of `customer_external_id` on the same
§15 route and map key; the plugin never sends both (the engine would use the
customer id and ignore the token). The answer and its empty-answer rules are
the customer id's; an unknown, expired (90 days) or other-tenant token gets
the same `{slots: []}`. The first cut of this change assumed the field name
`visitor_token`; the sync corrected it before merge. The mock mirrors v1.10.0
(customer id wins when both are sent; neither = 400 under
`customer_external_id`).
**Rationale:** the card markup stays server-rendered and escaped (the route
returns it as HTML, the same markup as before) — a smaller change than
building cards in the browser. §15's 1 s timeout protected the page render;
the call now runs after the page has loaded, so a slower engine delays only
the cards, and 10 s — the engine's own limit — lets a slow answer still reach
the shopper; the per-address rate limit and the 10-minute failure cache bound
how many PHP workers a slow engine can hold. Consent gates
the request because asking for a guest's recommendations by a tracking
token is a marketing use of that token.
**Alternatives:** keep server rendering and add the token there — rejected:
the page would still wait for the engine and carry per-shopper data, so it
could not be cached; a page-embedded REST nonce — rejected: shared under
full-page caching (PRO-1388); JSON cards built in JS — rejected: duplicates
the markup and its escaping.
**Relationships:** supersedes PRO-3832; changes PRO-3788 (rendering,
timeout, who is asked); engine PRO-3834 / contract v1.10.0 (the
`smaily_visitor_token` request);
`/relay` (BeaconEndpoint) for the auth-cookie and throttle patterns.

### PRO-3845 — A consenting guest buyer gets a store-created visitor token at checkout (2026-10-06)

**Context:** the storefront recommendations ask the engine for a guest by the
visitor-token cookie, and only an email-link landing (LandingCapture / the JS
capture) wrote that cookie. A guest who came any other way could not be
recognised after buying. The engine will bind a store-created token on an order
to that order's customer (engine PRO-3844).
**Decision:** `GuestVisitorToken` listens on both checkout hooks
(`woocommerce_checkout_order_processed`, `woocommerce_store_api_checkout_order_processed`).
It creates a token only when the engine is connected, the request is not cron
or WP-CLI, the buyer is a guest (no account on the order and nobody logged in),
the shopper gave an explicit marketing yes (`Support\MarketingConsent::given()`,
below), and the browser has no token in the engine's shape. It writes the token
through `LandingCapture::issue_visitor_token()` (same cookie name, TTL and
attributes as a landing capture) and onto `_smaily_visitor_token` order meta, so
`OrderPayloadBuilder` sends it as `smaily_visitor_token`. A cookie outside the
token shape is replaced, because the engine would never accept it. Nothing is
stored when the cookie cannot be written (headers sent).
**Token format — contract v1.11.0 §5 (engine PRO-3844, synced in PRO-3849):**
`vs_` + exactly 22 characters `[A-Za-z0-9]`, each drawn with `random_int()`.
`AttributionShape::is_visitor_token()` accepts it beside the engine's `vt_`
shape, so the cookie read, the order sender and the §15 request keep it. (The
first PRO-3845 build minted `vt_` + 32 hex as an assumption; v1.11.0 replaced
it before release.)
**Consent rule — an explicit yes only (Erkki, 2026-10-06; parity with the
Magento plugin's PRO-3664 decision "consent only on an explicit yes"):** the
WP Consent API's `wp_has_consent()` answers true when no consent plugin has set
a consent type (the API treats that as "no consent management") and, in an
opt-out region, until the visitor opts out. Neither is the shopper saying yes,
and a token is a persistent marketing cookie. So `MarketingConsent::given()`
counts consent only when BOTH hold: `wp_get_consent_type()` is a non-empty
string (a consent plugin is active), and `wp_has_consent( category )` is
exactly `true` for `smaily_connect_beacon_consent_category` (default
`marketing`). No API, no type, no consent for the category, or a value of the
wrong type = no consent. The rule lives in one helper (`decide()` is the pure
rule) because browse tracking and the recommendations fetch are to adopt it in
a follow-up — they still read `wp_has_consent()` alone in the browser today.
**Superseded by PRO-3849 (2026-10-06):** the rule moved from "a consent type is
set" to "the WP Consent API consent cookie for the category is `allow`" (plus
`wp_has_consent()` true). CookieYes sets the consent type only in the browser,
so on the server `wp_get_consent_type()` stayed empty and a consenting guest on
a CookieYes store never got a token; and a set type let the opt-out-region
default (no choice stored) count as a yes.
**Rationale:** the checkout is the one moment a guest's order and browser meet.
Logged-in buyers are already named by their account, so they get no token.
**Alternatives:** a token for logged-in buyers too — not built (not asked; the
account identifies them).
**Relationships:** F3-46 / LandingCapture (the other writer of the cookie),
F3-49 (what the token is for), F3-50 (the consent gate), PRO-1942
(`AttributionShape`), `GdprHandler` (already exports and erases the meta).

### PRO-3849 — Browse tracking and storefront recommendations count only a stored marketing yes (2026-10-06)

**Context:** in the browser, browse tracking and the recommendations fetch read
`wp_has_consent( category )` alone. The WP Consent API answers true when no
consent plugin has set a consent type, and in an opt-out region until the
visitor opts out — so a store with the API but no banner using it tracked every
visitor. The PRO-3845 server rule (a consent type is set) had a second gap:
CookieYes sets the type only in the browser (`window.wp_consent_type`), never
through the server `wp_get_consent_type` filter.
**Decision (Erkki, 2026-10-06; parity with Magento PRO-3664 "otherwise there is
no consent"):** consent is given only when the WP Consent API's consent cookie
for the category — the cookie a banner writes through `wp_set_consent()`,
`<prefix>_<category>` with the API's `wp_consent_cookie_prefix` (default
`wp_consent`) — holds exactly `allow`, AND `wp_has_consent( category )` is
true. The consent type is not required. No API, no cookie, `deny`, or an
unreadable value = no consent. One rule on both sides:
`Support\MarketingConsent` (`given()` / `stored_consent()` / `decide()`, used by
`GuestVisitorToken`) and `public/js/lib/marketing-consent.ts` (reads the cookie
with the prefix the API prints in `consent_api.cookie_prefix`, used by both
`sc-runtime.js` and `sc-recs.js`). The beacon's `consentOverride` hatch still
decides when present (F3-50). Both scripts re-check on
`wp_listen_for_consent_change` and on `wp_consent_type_defined`. CookieYes was
verified to store its choice through `wp_set_consent()`, so it keeps working.
The admin check stays "is the WP Consent API installed" (the server cannot see
a browser-only consent type); the notice and the browse-toggle line now state
the rule.
**Behaviour change:** a store with the API but no banner storing consent through
it, and visitors in an opt-out region who never answered, stop sending browse
events and see no recommendation cards until the shopper says yes.
**Relationships:** PRO-3845 (rule superseded, entry annotated), F3-50 (the
fail-closed consent gate), PRO-3673 (the toggle line), PRO-3835 (the
recommendations fetch).

### PRO-3857 — A link carries only the engine visitor token; a store token travels only with consent; an engine outage pauses the storefront calls (2026-10-06)

**Context:** the second 3.16.0 security audit
(`docs/audits/SECURITY_DELTA_AUDIT_2026-10-06_3.16.0_PART2.md`) found one
Medium and two Lows in the PRO-3835/3845 work. M1: widening
`AttributionShape::is_visitor_token()` to the store `vs_` format also widened
the landing-link capture, so a `?smaily_vt=vs_…` link could plant a token its
sender knows; the engine binds it to the victim at their next guest order, and
the sender then reads the victim's recommendations. L2: a `vs_` cookie rode
every later order, and the route asked about a guest token, without a
server-side consent check (contract §5: without consent, send none). L3: a
guest names its own cache key, so under a hanging engine one address could
hold ~20 PHP workers with fresh tokens. Erkki chose to fix all three before
the release.
**Decision:** (1) Two predicates: `is_engine_visitor_token()` (`vt_` only) for
a LINK — `LandingCapture::resolve()`; the JS capture in `attribution.ts`
already accepted `vt_` only and is now pinned — and `is_visitor_token()`
(`vt_` or `vs_`) for the cookie read, order meta and send paths, unchanged.
(2) `HookHandler::save_attribution_cookies_to_order()` stamps a `vs_` value
only when `MarketingConsent::given()`; a `vt_` value stays ungated (F3-46,
attribution). `RecommendationsEndpoint` passes a guest's token on only when
`MarketingConsent::given()`; a logged-in shopper is unchanged (account +
profiling check). (3) `StorefrontRecommendations`: an engine timeout, network
failure or 5xx sets `smly_rec_storefront_paused` for 2 minutes (finite TTL =
autoload off); while it stands, a cache miss of any shopper answers empty
without a call. An answer (empty included) or a 4xx (429 too) does not pause.
**Alternatives:** a lower client timeout or a separate miss ceiling (audit
options 2 and 3) — not built; the pause alone bounds the outage case.
**Open (engine team):** whether an unknown `vt_` value on an order creates a
binding — §5 says so only for `vs_`; if it does, a link could plant an
invented `vt_` the same way.
**Relationships:** PRO-3835 (the route), PRO-3845 (the store token), PRO-3849
(the consent rule), F3-46 (attribution stays consent-ungated), PRO-1942
(`AttributionShape`).

### PRO-3860 — The relay and the login merge send a store token only with consent; the relay reads the token on the server (2026-10-06)

**Context:** PRO-3857 gated the store `vs_` token on the order and the
recommendations route, but two more paths sent it with no server-side consent
check (contract v1.11.0 §5: without marketing consent, send none): the login
identity merge (`IdentityHookHandler`, §7) and the browse relay (`/relay`),
which also forwarded whatever token the request BODY named. Erkki decided it
ships in 3.16.0.
**Decision:** (1) `IdentityHookHandler` reads the token through
`LandingCapture::current_visitor_token()` (shape-checked) and drops a `vs_`
token unless `MarketingConsent::given()`; a `vt_` token is sent as before.
(2) `smaily_visitor_token` leaves `BeaconEndpoint::EVENT_FIELDS` (like
`customer_email`, PRO-1486); `attach_visitor_token()` puts the cookie's token
(same read) on every event after validation — a `vs_` token only with
`MarketingConsent::given()`, a `vt_` token always (F3-46). Without the token
the event still forwards, anonymous. (3) The JS `enrich()` no longer sends the
token. Both classes carry a `marketing_consent_given()` test seam.
**Rationale:** the browser sends browse events only with consent, but the
server does not rely on a client check; and a body-named token is not
necessarily the shopper's. Reading the cookie also drops a malformed value
(neither `vt_` nor `vs_`) on both paths — the old code sent it raw.
**Relationships:** PRO-3857 (same rule on the order + route), PRO-1486 (the
strip-and-attach-on-server pattern), F3-49 (browse identity), F3-46.

### PRO-3862 — Every refusing Smaily body code fails the row or retries it; none is "sent" (2026-10-06)

**Context:** after PRO-3750 only code 203 on an HTTP 200 reply failed a row;
the main Flusher and the cart's routed path marked any other refusing code
**sent**, so the Event Log showed a request Smaily refused as delivered.
**Decision:** `RetryPolicy::throw_if_refused_envelope()` reads every non-101
body code, classified by Smaily's response-code table
(https://smaily.com/help/api/general/response-codes/). 225 "Database insert
failed" (Smaily's own database error) is the one transient code: it throws an
`ApiException` and takes the retry ladder. Every other code — listed or not —
fails at once as `permanent_envelope_<code>: Smaily API returned code <code>:
<message>`. Flusher, CartFlusher (both paths; the fallback's own
`smaily_response_code_<n>` check is gone) and TransactionalFlusher use it; a
transactional reply with no body code at all stays `smaily_response_code_0`.
**Rationale:** the other codes name the request (invalid data or email,
missing fields, an unusable workflow), so a resend is refused again. 221 also
covers "out of credit", which a top-up fixes, but the same code means "no such
workflow"; unclear means permanent with Smaily's message, and the Event Log
retry is the way back.
**Relationships:** supersedes PRO-3750's "every other code keeps its
handling"; PRO-1685 (the retry ladder), PRO-1504 (transactional terminal rule).

### PRO-3904 — The contact import reads Smaily's refusing body code too (2026-10-06)

**Context:** PRO-3862 made the queued sends read the `{code, message}` body
of an HTTP 200 answer. The contact import (`Smaily\BackfillJob`) sends on its
own path: `Client::upsert_subscribers()` throws only on a non-2xx status, so a
contact Smaily refused with a 200 + refusing code was marked synced
(`_smaily_synced_at`), counted in `synced_count`, and skipped by every later
run inside the freshness window.
**Decision:** after each upsert the import calls
`RetryPolicy::throw_if_refused_envelope( $client->last_exchange() )` — the
PRO-3862 helper, no second code table — and catches its
`TerminalDispatchException` next to `ApiException`. Any refusing code then
takes the PRO-3868 failure path: the contact is not marked or counted, the
import stays `failed` with Smaily's message, the cursor stays before the page,
no further batch runs, and **Start import** is the retry. 225 lands on the same
path: the import has no retry ladder and already fails on every error a queued
send would retry (a 500, a 429, a transport error).
**Relationships:** addendum to PRO-3862; PRO-3868 (the import's failed state).
Partly superseded by PRO-3988: a permanent code now skips that one contact
instead of stopping the import; 225 still stops it.

### PRO-3872 — 3.16.1 ships as a GitHub release only (2026-10-06)

**Context:** a customer needs the Elementor Pro form-action fix (PRO-3872)
now, and installs the plugin ZIP by hand. The next wordpress.org release is a
larger feature release that is not ready yet.
**Decision:** 3.16.1 (the fixes merged after 3.16.0: PRO-3821, PRO-3862,
PRO-3872, PRO-3873) is tagged and published as a GitHub release, with the
CI-built ZIP, and is NOT pushed to wordpress.org (`./release.sh` is not run
for it). wordpress.org stays on 3.16.0. The next wordpress.org release carries
a version higher than 3.16.1 (e.g. 3.17.0) and keeps the `= 3.16.1 =`
changelog entry, so stores that update from wordpress.org see these fixes.
**Rationale:** the customer gets the fix at once; the stores on wordpress.org
get it bundled with the larger features in one update. Erkki, 2026-10-06.
**Alternatives:** publish 3.16.1 to wordpress.org as well — not chosen.
**Relationships:** the release checklist in CLAUDE.md ("Cutting a release ZIP
+ GH release"), step 7d is skipped for this version.

### PRO-3817 — A background engine call waits at most 60 seconds on a Retry-After (2026-10-06)

**Context:** `Client::request_url()` waited out the engine's Retry-After on a
429 or 5xx with no upper bound. A background call (a flusher, a backfill, the
health probe, a GDPR call) runs in an Action Scheduler worker, so one long
requested wait held that worker for as long as the engine asked. Found while
hardening the browse relay (PRO-3620); the Magento connector caps the wait at
60 seconds for all calls.
**Decision:** the wait is `min( Retry-After, Client::MAX_RETRY_AFTER_SECONDS )`
with the constant at 60. Attempt counts and the exponential back-off (used when
no Retry-After comes) are unchanged. The browse relay keeps its single attempt
with no wait (PRO-3620). The client still reads only the delta-seconds form of
Retry-After; an HTTP-date value falls back to the back-off, as before.
**Rationale:** the durable queue retries a failed row later (`next_retry_at`),
so a shorter in-request wait loses nothing; the cap matches Magento.
**Relationships:** PRO-3620 (browse relay), `ClientRetryAfterCapTest`.

### PRO-3859 — The store sends its complete product list to the engine once a night (2026-10-06)

**Context:** contract v1.12.0 §3c adds `POST /api/v1/ingest/catalog/manifest`.
A lost stock-change or delete event used to stay wrong in the engine until
that product changed again or the merchant ran a full import.
**Decision (Erkki, 2026-10-06):** a recurring Action Scheduler job
(`smly_rec_catalog_manifest`, group `smaily-rec-catalog-manifest`, in
`Deactivation::AS_GROUPS`) runs daily at 03:00 store time (the site
timezone; a fixed 24 h interval from the first run, so after a
daylight-saving change it runs an hour off 03:00 — Action Scheduler's cron
schedule cannot fix that: its `as_schedule_cron_action()` evaluates the
expression in UTC (`as_get_datetime_object()` at creation and on every
repeat; verified in AS 3.9.3 source and in wp-env, where `0 3 * * *` under
Europe/Tallinn gave 03:00 UTC). No merchant setting: it
sends whenever `sending_allowed()`. The list is exactly what the products
import sends — published products plus trashed ones as `in_stock=false`;
drafts, private and pending products are left out (PRO-3884 aligns the live
hook) — built by `CatalogBackfillJob::manifest_items()` on the import's own
walk, collapse and expansion, keyed through `CatalogPayloadBuilder::
manifest_item()` (SkuResolver, the builder's detector). The night is skipped
(nothing sent, debug log only) when the engine refuses the store, the
products import is running or waits to start, catalog.* rows still wait in
the ingest queue (due or parked), or building the list throws (superseded by
PRO-3987: a build failure now marks the night's row failed). More than
50,000 items sends nothing and writes a FAILED `catalog.manifest` Event Log
row whose error says why in plain words. Every other night is one
`catalog.manifest` row with the F3-44 exchange (request trimmed to ~10 KB,
the engine's counts as the response). A failed send stays failed (no retry
ladder: the next night sends a fresh list); a row the merchant retries waits
as pending and carries the next night's manifest.
**Rationale:** a partial or early list would tombstone real products, so
every doubt means "send nothing tonight". Reusing the import enumeration and
the resolver means a manifest key cannot differ from the catalog key — a
differing key reads to the engine as a deleted product. Only the 50,000 skip
needs the merchant (they cannot fix it, but they must see why); the other
skips clear themselves by the next night.
**Alternatives:** a merchant on/off setting — not chosen; including drafts —
not chosen (the engine would keep products the import never sent); a
per-night retry ladder — not chosen (a retried list would be stale).
**Relationships:** F3-16 (catalog pipeline), F3-44 (stored exchange),
PRO-1230 (the §3b remove flusher this mirrors), PRO-1893 (sending gate),
PRO-2433..2437 (AS groups and the hourly verification), PRO-3884.
**Addendum (PRO-3899, 2026-10-06):** the walk runs in one Action Scheduler
run, and WordPress keeps every post and its meta it loads until the run ends,
so near 50,000 products the run could exhaust memory (the night then fails
safely: nothing is sent, the reason is only in the debug log).
`CatalogBackfillJob::manifest_items()` now releases each batch's posts before
it reads the next one: `wp_cache_flush_runtime()` when the cache reports
`wp_cache_supports( 'flush_runtime' )` (WordPress's own cache and current
persistent drop-ins — it drops only this process's copy). On a drop-in without
that support, WordPress's fallback only reports `_doing_it_wrong`, so the walk
deletes the batch's `posts` and `post_meta` entries (parents and their
expanded variations) instead; a shared cache refills them on the next read.
Rejected: `wp_cache_flush()` (empties a persistent cache for the whole site),
`clean_post_cache()` (announces a changed post, so WooCommerce and other
plugins invalidate their caches for 50,000 unchanged products), doing nothing
on such a drop-in (the memory problem stays there). Measured on 600 simple
products in wp-env: 8.1 MB stays in memory after the walk without the release,
0.45 MB (the list itself) with it. The release exposed a test-harness bug:
`EnvScrub::reset()` swept the `smly_plus_schema_version` row while it keeps
the tables that row describes, and `SchemaMigrationTest` passed only on the
stale cached value; EnvScrub now keeps that row (LESSONS §2.25).

### PRO-3824 — A Contact Form 7 signup may subscribe again a contact who unsubscribed (2026-10-06)

**Context:** the Contact Form 7 integration starts its Smaily workflow through
the legacy `Smaily_Client::trigger_automation()`, whose `force_opt_in`
parameter defaults to `true`. The call passed no value, so it resubscribed by
default. PRO-1716 removed forced opt-in from the store's automation triggers
(welcome / first-order / abandoned cart), but the Contact Form 7 path was not
part of that change, and nothing recorded whether it should resubscribe.
**Decision (Erkki, 2026-10-06):** a Contact Form 7 submission may mark a
contact who unsubscribed as subscribed again. `Public_Base::submit()` now
passes `force_opt_in = true` explicitly. A Contact Form 7 form has no
marketing-consent mode: every submission of an enabled form with a successful
mail send is a signup, unchanged. The docs site says so (EN+ET), as it does for
Elementor.
**Rationale:** a form that the merchant enables for Smaily is a signup form,
and a fresh signup is new consent — the same rule as the Elementor Pro action
(PRO-3806). The automation triggers of PRO-1716 run without any action by the
contact, so they never resubscribe; a form submission is the contact's own
action. The explicit value means a later change of the legacy client's default
cannot silently stop (or start) resubscribing.
**Alternatives:** `force_opt_in = false` (the PRO-1716 rule) — rejected: a
contact who signs up again through the form would stay unsubscribed.
**Relationships:** PRO-3806 (Elementor Pro action, same consent rule — it sends
`is_unsubscribed = 0` on the upsert and then triggers with `false`); PRO-1716
(automation triggers never resubscribe). Pinned by
`tests/Unit/Integrations/CF7/PublicBaseTest.php` with a client whose own
default is `false`.
**Addendum (PRO-3889, 2026-10-06):** the legacy client's `force_opt_in` default
is now `false`, like the newer `Client` (PRO-1716), so a future caller that
omits it never resubscribes. No behaviour change: every caller passes the
value (Contact Form 7 `true`, the legacy abandoned-cart cron `false`). Pinned by
`tests/Unit/LegacySmailyClientTest.php`.

### PRO-3884 — Only a published product is recommendable in the live catalog sync (2026-10-06)

**Context:** the live sync sent every product except trashed ones and auto-drafts,
so a draft, private or pending product reached the engine `in_stock=true` and could
be recommended although a shopper cannot buy it. The catalog import already reads
only `publish` + `trash` (F3-40), and Erkki decided on 2026-10-06 that the nightly
manifest (PRO-3859) leaves those products out — a live sync that kept sending them
would move a product between live and removed every day.
**Decision:** `CatalogHookHandler` sends a product whose PARENT post is not
`publish` through the existing `catalog.delete` removal (`in_stock=false`,
`ensure_valid_removal()` force-fill) — on save, on a stock change and on the
translation re-sync of the delete paths; publishing it again sends a normal upsert.
A never-published draft gets the same tombstone (no "was it sent before" state; a
removal for a SKU the engine never had is harmless). On save, a published saved
post also counts, so a published translation of a draft canonical stands in, as in
the import. The `trash` and `auto-draft` early returns stay.
**Alternatives:** (a) send nothing for an unpublished product — rejected, a product
that moves away from publish must be marked unavailable, and telling the two apart
needs stored send state; (b) a status check in the flusher's upsert branch —
rejected, the removal event already carries this meaning (F3-40 alternative b).
**Relationships:** reverses F3-40 alternative (a) and PRO-1491's "plain draft left
unchanged" for the live path; F3-40 (trash), PRO-1498 (always-sendable removal),
PRO-3859 (manifest).

### PRO-3890 / PRO-3886 — A Campaign Intelligence import that hits an error or has nothing driving it shows as stopped (2026-10-06)

**Context:** `AbstractBackfillJob::process_batch()` handled only the engine's
own errors (inside the flusher). Any other Throwable in a batch — a database
error, a product that cannot be built — ended the Action Scheduler tick before
it scheduled the next one, so the row stayed `running` forever and the panel
never showed a failure. A row can also stay `running` with nothing driving it
after deactivation (which cancels the queued batch, PRO-2433) or a fatal error,
and since PRO-3859 such a row skipped the nightly manifest every night.
**Decision (Erkki, 2026-10-06):** (1) a Throwable inside the batch marks the
import `failed` with compare-and-set on `running` (PRO-3821), stores
`<class> at <file>:<line>` — never the message, which can carry an email — and
ends the tick chain; a stray tick on a failed import sends nothing (as for the
contact import, PRO-3868). (2) A `running` import with no pending or in-progress
tick action for its job_type that started more than `STALL_GRACE_SECONDS`
(10 min) ago is STALLED: `is_running()` is false (so the manifest and
import-on-connect stop waiting for it), and `/backfill/status` reports it
`failed`, so the panel shows it stopped with Import now. Nothing rewrites the
row or restarts the import — Start import does. The contact import was left
as it was here; PRO-3902 applies both rules to it.
**Rationale:** the approved design was "no progress for 2 hours", but the job
row stores no progress time and a schema change was not wanted; the Action
Scheduler queue is the direct signal for "nothing drives it". The grace covers
the moment between start() writing the row and its first batch being queued;
ten minutes keeps a just-started import from ever reading as stopped.
**Alternatives:** a 2 h progress bound on a new `updated_at` column — dropped
(schema change); `started_at` + a bound — rejected, a large import runs for
hours; auto-restarting a stalled import — rejected, the merchant decides.
**Relationships:** PRO-3821 (compare-and-set), PRO-3868 (contact import
failure), PRO-3859 (manifest skip), PRO-2433 (deactivation cancels AS groups).

### PRO-2384 — An erasure request deletes the Campaign Intelligence queue rows that carry the address (2026-10-06)

**Context:** `smly_rec_event_queue` rows enqueue an empty `payload`, but the
F3-44 copy of what was sent (`sent_payload`) carries a customer update's
`email` and an order's `customer_email` plus its customer fields. The table has
no contact key and no email column, the engine-side §9 DELETE reaches only the
engine, and the WP eraser did not touch the table — so only the QueueJanitor's
30/90-day retention removed that copy.
**Decision (Erkki, 2026-10-06):** the eraser DELETES those rows outright, as it
does for the Smaily queue's sendable rows (PRO-2383) — no redaction.
`IngestQueue::delete_for_privacy_request()` deletes every row whose
`sent_payload` holds the address as a whole JSON string, in two forms: as typed
and as `wp_json_encode()` writes it (`\uXXXX` for a non-ASCII character, `\/`
for a slash — the PRO-2448 trap). The quotes bound the match, so erasing
`jane@…` leaves `xjane@…`. The address is lowercased as the payload builders
lowercase it, and the comparison is binary: the column's accent-blind collation
would otherwise count `jane@…` as `jäne@…` and delete another person's row
(an integration test fails without it). It runs whatever the engine connection
state. No new column and no schema change.
**Rationale:** a copy of what was sent is a diagnostic record, not the
merchant's evidence of contact (the Smaily queue's sent rows are kept for
that), so nothing is lost by deleting it. `payload` never carries an address on
this queue, and `last_response` is the reply to the same row's copy, so
matching `sent_payload` and deleting the row covers both.
**Alternatives:** a `contact_key` column like the Smaily queue's (migration
011) — rejected, a schema change for a one-off admin action; redacting in place
— rejected, there is no history worth keeping; a plain collation LIKE — rejected,
it over-matches accented addresses.
**Relationships:** PRO-2383 (Smaily queue eraser), PRO-2448 (the same escaping
gap in the Smaily queue's fallback match — not changed here), F3-44 (stored
exchange), F3-28 (engine erasure).

### PRO-3902 — A contact import that hits an error or has nothing driving it shows as stopped (2026-10-06)

**Context:** PRO-3890 / PRO-3886 covered the Campaign Intelligence imports
only. The contact import (`Smaily\BackfillJob`) caught Smaily's own errors
(PRO-3868, PRO-3904); any other Throwable in a batch — a database error, a
transport that throws — ended the tick before the next one was scheduled, so
the row stayed `running` forever. The status route also skipped the stall check
for the contact import, so a row that deactivation or a fatal error left
`running` read as running forever.
**Decision:** the same two rules, with nothing new. (1) A Throwable inside the
batch marks the import `failed` through the existing `record_error()`, with
compare-and-set on `running`, the reason `<class> at <file>:<line>` (never the
message) and no further tick. (2) `/backfill/status` asks
`AbstractBackfillJob::is_stalled()` for every job_type, the contact import
included — it runs on the same `TICK_HOOK`, keyed by its job_type, so the same
check and `STALL_GRACE_SECONDS` apply unchanged; a stalled contact import
reads `failed` with the existing reason "The import stopped running in the
background." Nothing rewrites the row or restarts the import; Start import
runs it again.
**Rationale:** one rule for every import, so the panel never shows a contact
import as running when nothing drives it. Reusing the check and its constant
keeps the two from drifting.
**Alternatives:** a separate stall check on `BackfillJob` — rejected, it would
duplicate `is_stalled()` and its grace constant.
**Relationships:** PRO-3890 / PRO-3886 (the Campaign Intelligence rules),
PRO-3868 (contact import failure), PRO-3881 (failure reason on screen),
F3-48.3 (the daily contact refresh — its `should_start_refresh()` still read a
stalled `running` row as running; changed by PRO-3981).

### PRO-3906 — An erasure request drops the customer's waiting Campaign Intelligence updates (2026-10-06)

**Context:** customer and order rows in `smly_rec_event_queue` enqueue an empty
`payload`; the flusher builds them from the current WP user or WC order at send
time. A row not yet attempted therefore holds no copy for the PRO-2384 match to
find. Left in the queue after an erasure, it was sent after the engine's §9
DELETE and could create the customer in the engine again (the WP user keeps its
address, and an order keeps its billing address unless WooCommerce's own order
eraser is switched on).
**Decision (Erkki, 2026-10-06):** at erasure the customer's WAITING updates are
dropped from the queue. A later profile save or order is a new action and may
send the customer again; no lasting record of the erasure is kept.
`IngestQueue::delete_unsent()` deletes the `customer.upsert` rows whose
`entity_id` is the WP user with the address and the `order.upsert` rows whose
`entity_id` is an order billed to it. "Waiting" is `pending` (due now, or
parked for a retry) and `failed`, because the Event Log's Retry
(`reset_failed()`) revives a failed row and the flusher then builds it fresh; a
`sent` row is never sent again. The orders come from the
`wc_get_orders( billing_email )` lookup the order-meta erasure already runs, now
run once per erasure and shared; the DELETE runs in chunks of 500 ids on the
`(status, …)` index. The drop runs before the engine call, so no waiting row is
sent after the engine has forgotten the customer. Catalog rows and other
customers' rows are never touched.
**Rationale:** the engine creates a customer from any customer or order it
receives, so a waiting row is a resend of the erased person, not history. The
row holds nothing worth keeping — it is a pointer to data the store still has.
**Alternatives:** a suppression list of erased addresses checked at send time —
rejected by Erkki, it is a lasting record of the erasure and would also block
the customer's own later orders; deleting rows by a text match — impossible, a
waiting row holds no address. Not covered: a batch a flusher has already taken
from the queue when the erasure runs, and an import still running whose cursor
has not reached the customer — it enqueues them as a new row later.
**Relationships:** PRO-2384 (the sent copies), PRO-2383 (the Smaily queue's
sendable rows), F3-28 (engine erasure), 3.10.1 (Event Log Retry).

### PRO-3908 — The eraser finds the customer's orders in every status and any letter case (2026-10-08)

**Context:** the eraser (and the exporter) found the requester's orders through
`wc_get_orders( billing_email )`. That lookup sees only the statuses
WooCommerce has registered, so an order with a store's custom shipping status —
also one no plugin registers any more — or in the trash was not found, and it
kept its rec markers, its newsletter consent marker and its waiting
`order.upsert` row after the erasure. Pilot stores use custom shipping statuses.
The address match depended on the column collation.
**Decision (Erkki, 2026-10-08):** `GdprHandler::orders_for()` (since PRO-3997
`order_ids_for()` + a page of `load_order()`) reads the ids
from the active order table with no status filter —
`wc_orders.billing_email` under HPOS, the `_billing_email` post meta under
legacy storage (`OrderBackfillJob::table_spec()` names the table, OrderUtil
detects the mode) — with `LOWER()` on both sides, and loads each order through
`wc_get_order()`. What the eraser does to each order is unchanged. The query is
`GdprHandler::order_ids_sql()`, pure, unit-pinned for both storage modes.
**Rationale:** an erasure request is about a person, not about an order state;
every order billed to the address carries the same data. A status filter is the
same blind spot as LESSONS §2.16. `LOWER()` on both sides makes the match
ignore letter case on a binary collation too (on the default `_ci` collations
`=` already ignores case). **Corrected by PRO-3986:** `LOWER()` does NOT make
the match independent of the collation — the result keeps the column's
collation, which on the usual databases also ignores accents, so `jane@…` found
`jäne@…`'s orders. The comparison is now bytes after lowering.
**Alternatives:** pass every status to `wc_get_orders()` — rejected, an
unregistered status cannot be named there. Matching on the `_ci` collation
alone — rejected, a store's tables can use a binary one.
Not covered: a guest order billed to a different address.
**Relationships:** PRO-3906 (the waiting updates, dropped by these order ids),
PRO-3426 (newsletter marker), F3-42 (custom statuses go through), LESSONS §2.16.

### PRO-3986 — The waiting updates are dropped again after every eraser, and an accent is another address (2026-10-08)

**Context:** two gaps in PRO-3906 / PRO-3908, found by the 2026-10-08 audits
(code quality M1, security L1). (1) Our eraser runs before WooCommerce's: the
plugin loads first and both register on `wp_privacy_personal_data_erasers` at
priority 10. WooCommerce's customer eraser then blanks the profile and calls
`$customer->save()`, which runs `wp_update_user()` and fires `profile_update`;
`CustomerHookHandler` queued a new `customer.upsert`, and the flusher sent the
erased customer to the engine again after the §9 DELETE — on every erasure of a
registered customer on a connected store. (2) `LOWER( col ) = LOWER( %s )`
still compares under the column's collation (`utf8mb4_unicode_520_ci` and the
other usual ones ignore accents), so an erasure or export for `jane@…` found
`jäne@…`'s orders; `get_user_by( 'email' )` did the same for the WP user. The
export listed the other person's markers, and the erasure removed them and
dropped that person's waiting updates. Integration tests reproduced both
before the change.
**Decision (Erkki, 2026-10-08):** (1) `GdprHandler::after_erasure()` runs on
`wp_privacy_personal_data_erased`, which WordPress fires once the last eraser
of a request has finished, and calls the same `drop_waiting_updates()` for the
request's address — no second matching implementation. Our eraser still drops
them first, before the engine call. (2) The order lookup compares
`CAST( LOWER( col ) AS BINARY ) = CAST( LOWER( %s ) AS BINARY )`: the database
lowercases both sides, then compares bytes (MySQL and MariaDB, both storage
modes; the queue eraser already uses `CAST( … AS BINARY )`, PRO-2384). The WP
user is used only when its `user_email` equals the address after `strtolower()`
(`GdprHandler::user_for()`, for the waiting updates, the cart sessions and the
identity marker).
**Rationale:** the post-erasure hook catches a row WooCommerce's eraser — or
any later eraser — queued, without depending on the plugin load order. Moving
our eraser after WooCommerce's was rejected: WooCommerce's opt-in order eraser
anonymises `billing_email`, after which the order lookup finds nothing. An
erasure request is about one person; an address with an accent is a different
mailbox.
**Not covered:** the Smaily `contact.sync` that the same `profile_update`
queues through `HookHandler` — Smaily is the merchant's own email service,
outside PRO-3906's scope (covered since by PRO-3995). A later profile save or order after the request is a
new action (PRO-3906). The cart-session store still matches its `email` column
under the collation (`email = %s`) — a separate issue, closed by PRO-3993.
**Relationships:** PRO-3906, PRO-3908 (corrected above), PRO-2384 (the same
binary comparison in the queue eraser).

### PRO-3981 — The daily contact refresh restarts a stalled contact import (2026-10-08)

**Context:** since PRO-3902 a contact import that stops on an error reads
`failed`, and one that nothing drives any more (running, no batch queued or
running, started over `STALL_GRACE_SECONDS` ago) reads as stopped. The daily
contact refresh (F3-48.3, `BackfillJob::should_start_refresh()`) already
restarted a `failed` import, but it read a stalled `running` row as running and
left it alone, so the import waited until the merchant pressed Start import.
**Decision (Erkki, 2026-10-08):** the daily contact refresh restarts a stalled
contact import the same way it restarts a failed one. `should_start_refresh()`
answers a `running` row with `AbstractBackfillJob::is_stalled()` — the existing
check and constant, not a second definition — so an import with a batch queued
or running, or one started within the grace period, is never started twice.
The restart is the refresh's usual `start( false )`: it keeps the freshness
markers and re-sends only contacts outside the freshness window.
**Rationale:** re-sending is safe, because Smaily updates a contact by email;
an import that nothing drives would otherwise wait for a merchant who may not
look at the Settings screen for weeks.
**Alternatives:** leave it to the merchant (PRO-3902's state) — rejected by
Erkki. The Campaign Intelligence imports are not covered: nothing restarts them
on a schedule, and PRO-3886's "the merchant decides" still holds for them.
**Relationships:** PRO-3902 (the contact import's stall rule), PRO-3886
(`is_stalled()`), PRO-3868 (failed contact import), F3-48.3 (the daily refresh).

### PRO-3987 — The nightly product list leaves an Event Log row even when its run dies (2026-10-08)

**Context:** the 2026-10-08 code-quality audit (M2, L5): `CatalogManifest::run()`
walks the whole catalog in one Action Scheduler action with no time-limit raise
and wrote its `catalog.manifest` row only after the walk, so a host's PHP time
limit could stop it every night with nothing in the Event Log; a build failure
went to the debug log only, and a non-API Throwable during the send left the row
`pending` with no reason.
**Decision (Erkki, 2026-10-08 — minimal fix before 3.17.0):** once a night
passes the skip rules (which still write no row), its row is written before the
walk. A run the host kills leaves it `pending`; the next night reuses it. Before
the walk the run raises its PHP time limit to `TIME_LIMIT_SECONDS` = 600 with
the guarded `set_time_limit()` the upgrade already uses — only when the current
limit is lower and not 0, so WP-CLI's unlimited run is never limited. A
Throwable while building the list and a non-`ApiException` Throwable while
sending mark the row failed with a plain reason: error class + file:line, never
the message (the PRO-3890 rule). The over-50,000 row is that same row.
**Rationale:** the row is the merchant's only trace; a build failure used to be
invisible to them. 600 s covers a walk of up to 50,000 products plus the 60 s
send where the host lets PHP extend.
**Alternatives:** splitting the walk across several actions — out of scope;
marking the row failed from a shutdown handler when PHP dies — not done (a
killed run's row stays pending, which is already visible). Superseded by PRO-3989: a
shutdown hook now marks that row failed.
**Relationships:** PRO-3859 (the manifest), PRO-3899 (its memory), PRO-3890
(the reason rule).

### PRO-3988 — The contact import skips a contact Smaily refuses for good (2026-10-08)

**Context:** since PRO-3868 and PRO-3904 any refusing body code stopped the
contact import `failed` before the page, and since PRO-3981 the daily refresh
restarts a failed import — which stopped again at the same contact. Customers
after it were never refreshed, and the screen reason (address masked, no user
id) did not say which customer to fix (audit 2026-10-08, M3).
**Decision (Erkki, 2026-10-08: fix before 3.17.0):** the import sends one
contact per `contact.php` request, so a refusal names its contact; no
one-at-a-time re-send is needed. A permanent refusing body code in an HTTP 200
answer (`TerminalDispatchException`) skips that contact — not marked or
counted as synced — and the walk goes on. The skipped contacts are stored in
the option `smly_plus_contact_import_refused` (user id + Smaily's reason with
addresses masked; total + up to 20 listed; autoload off; cleared by
`start()`), and `/backfill/status` returns them with a masked address
(`j***@domain`), a profile link and the reason without the
`permanent_envelope_<code>:` prefix (PRO-3907). The panel lists them. A page
whose every sent contact — two or more — is refused is a request-level
refusal: the import stops `failed` as before. HTTP errors, transport errors
and 225 stop it as before.
**Rationale:** one bad address must not block every later customer in every
run. A request-level refusal hits every contact, so a page with no accepted
contact and more than one refusal is read as one. A single refusal stays the
contact's: on the daily refresh a page often sends only that contact, and
reading it as request-level would bring the bug back.
**Alternatives:** keep the stop and put the user id in the stored reason (M3
option b) — rejected, the import still never passes the contact; a list of
"per-contact" Smaily codes (203/204) — rejected, how Smaily answers a bad
contact is not verified live (PRO-1734); a new table or column — rejected, an
option holds a capped list.
Not covered: a request-level refusal that arrives on pages sending one contact
each is recorded per contact (visible in the list) instead of stopping.
**Relationships:** partly supersedes PRO-3904 (permanent codes); PRO-3868
(failed state), PRO-3981 (daily restart), PRO-3881 / PRO-3907 (reason on
screen), PRO-1734 (live check of Smaily's answers).

### PRO-3993 — The abandoned-cart match treats an accent as another address (2026-10-08)

**Context:** the exporter and eraser find the requester's abandoned-cart
session rows through `CartSessionStore::privacy_request_where()`, which
compared `email = %s` under the column's collation. The usual collations ignore
accents, so a request for `jane@…` also exported and deleted the cart of
`jäne@…` (PRO-3986's "Not covered").
**Decision (Erkki, 2026-10-08 — fix before 3.17.0):** the same comparison as
PRO-3986: `CAST( LOWER( email ) AS BINARY ) = CAST( LOWER( %s ) AS BINARY )`.
Letter case still does not matter. The `user_id` branch is unchanged (the WP
user is already matched strictly, PRO-3986). The legacy abandoned-cart table
needs no change: neither the exporter nor the eraser reads it.
**Rationale:** an erasure request is about one mailbox; one comparison for
every privacy match in the plugin.
**Relationships:** PRO-3986, PRO-3908, PRO-1343 (the cart rows in the
exporter and eraser).

### PRO-3995 — An erasure sends the customer to Smaily no more (2026-10-08)

**Context:** spike PRO-3994. WooCommerce's customer eraser runs after ours,
blanks the billing and shipping data and saves the profile; the save fires
`profile_update` under the unchanged `user_email`, and `HookHandler` queued an
ordinary Smaily `contact.sync`. The values were unchanged, but a contact the
merchant had already deleted in Smaily was created again as subscribed, and a
new Event Log row with the name and address appeared right after our eraser
reported the queue cleared (contradicting the docs site).
**Decision (Erkki, 2026-10-08, option a: fix before 3.17.0):** skip that save.
`HookHandler::on_customer_erasure()` on WooCommerce's
`woocommerce_privacy_erase_customer_personal_data_props` filter — applied in
the same request just before the save, with the `WC_Customer`; the same in
WooCommerce 6.9.4 and 10.7 — marks the user id in a request-scoped static, and
`on_profile_update()` returns early for a marked user. Backstop:
`GdprHandler::after_erasure()` also runs `EventQueue::erase_for_privacy_request()`
(PRO-2383/PRO-2448, no second matching) for the request's address. Our
eraser's result adds one message: the contact in the Smaily account is not
removed; remove it in Smaily too if needed. The eraser also removes the
requester's entries from `smly_plus_contact_import_refused` (PRO-3988) and
lowers its `count` by as many.
**Rationale:** the save carries nothing Smaily needs (the weekly refresh sends
the same data); the filter is same-request and independent of eraser and
plugin load order, and leaves no state behind an abandoned run.
**Alternatives:** checking the admin-ajax action (depends on core's action
name, misses other routes); a flag set by our eraser (load-order dependent,
needs a TTL); the backstop alone (races the async flush); sending an
unsubscribe or deleting the Smaily contact — rejected/out of scope (an erasure
is not an opt-out; the client has no delete call). Not covered: excluding an
erased customer from later syncs — the account survives, so a later save,
order or the weekly refresh may sync it again (a product decision for Erkki).
**Relationships:** PRO-3986 (its "Not covered" closed here), PRO-2383 /
PRO-2448 (the Smaily-queue eraser), PRO-3988 (the refused list), PRO-3994.
**Follow-up decision (Erkki, 2026-10-08):** an erased customer is NOT excluded
from later Smaily syncs. The erasure covers the data held at that moment; a
later order, profile save or the weekly refresh is a new action and may sync
the surviving account again (same reasoning as PRO-3906). No lasting erasure
marker is kept.

### PRO-3909 — One address match for every personal-data lookup (2026-10-09)

**Context:** the exporter's and eraser's address match was written four times:
the JSON-string match in `EventQueue::privacy_request_where()` (PRO-2448) and
`IngestQueue::delete_for_privacy_request()` (PRO-2384), and the column
comparison in `GdprHandler::order_ids_sql()` (PRO-3986) and
`CartSessionStore::privacy_request_where()` (PRO-3993). A later fix to one copy
could miss the others.
**Decision:** `Privacy\AddressMatch` holds the rule, in the two shapes the
stores really have. `column_equals( $column )` returns
`CAST( LOWER( col ) AS BINARY ) = CAST( LOWER( %s ) AS BINARY )` for a column
that holds the address alone (order billing address, cart `email`).
`json_string( $column, $email, $prefixes )` returns the parenthesised
`col LIKE CAST( %s AS BINARY )` chain and its patterns for an address stored as
a whole JSON string — trimmed and lowercased, as typed and as
`wp_json_encode()` writes it, `esc_like()`d, after each prefix (`"email":` /
`"to":` for the Smaily queue, none for the Campaign Intelligence queue); null
for an empty address. The caller passes the column expression, so each store
keeps exactly its old SQL: the Smaily queue lowers its `payload`
(`LOWER( payload )`), the Campaign Intelligence queue matches its
`sent_payload` as written (its payload builders lowercase the address). No
result changes; the existing privacy tests of all four stores pass unchanged
and `tests/Unit/Privacy/AddressMatchTest.php` pins the helper.
**Rationale:** one place to change the rule. Two shapes, not one: a JSON-blob
`LIKE` and a column equality are different SQL, and forcing one onto the other
would change results.
**Alternatives:** one method for both shapes — rejected, see above; lowering
`sent_payload` too — rejected here, it would change what the eraser deletes
(out of scope).
**Relationships:** PRO-2448, PRO-2384, PRO-3986, PRO-3993 (the four copies).

### PRO-3997 — The exporter and eraser take the orders ten a page (2026-10-09)

**Context:** since PRO-3908 the exporter and eraser find the requester's orders
in every status and loaded all of them as `WC_Order` objects in one request,
answering `done` on page 1. WooCommerce's own order eraser takes ten a page. A
customer with very many orders could make that one request slow or run out of
memory on a small host.
**Decision:** both callbacks honour the `$page` WordPress passes.
`GdprHandler::order_ids_for()` reads only the ids (ascending, the PRO-3908
query unchanged); each page loads and handles the next
`GdprHandler::ORDERS_PER_PAGE` = 10 of them (`load_order()`), and the answer is
`done` once the page holds the last one (page 1 with no orders included). The
work that is not about one order runs once, on page 1: the exporter's engine
record (one §8 call), identity marker, cart sessions and Smaily queue rows; the
eraser's drop of waiting updates, engine §9 call, identity marker, cart
sessions, both queues, the refused list and the messages (the PRO-3995 one
included). The eraser drops the waiting `order.upsert` rows of EVERY order on
page 1, from the ids alone, before the engine call — dropping them page by page
would leave later pages' rows sendable after the engine has deleted the
customer (PRO-3906). Later pages only remove order markers;
`after_erasure()` drops the waiting updates again from the ids, so a row an
order save on any page queued is caught (PRO-3986).
**Rationale:** the memory cost is the loaded order objects, not the ids, so the
ids are read once per call and only a page of orders is loaded. Sliced by
position in the ascending id list: an order placed during the request only
joins the last page, and erasing markers does not change the billing address,
so no order moves between pages.
**Alternatives:** `LIMIT`/`OFFSET` in the SQL — rejected, page 1 needs every id
for the drop before the engine call anyway, and the slice keeps
`order_ids_sql()` and its unit pins unchanged; running the non-order work on
the last page — rejected, the drop must precede the engine call.
**Relationships:** PRO-3908 (which orders), PRO-3906 / PRO-3986 (the waiting
updates), PRO-3995 (the message), PRO-3986's `run_wordpress_erasure()` (the
integration test drives 21 orders through it: three pages).

### PRO-3989 — A nightly product list run that PHP stops is marked failed (2026-10-09)

**Context:** since PRO-3987 the night's `catalog.manifest` row is written
before the walk. A run that PHP stopped (the time limit, the memory limit,
another fatal error, an exit) left that row `pending` with no reason, so the
merchant could not tell a stopped run from one still in progress. The walk
time of a large catalog was not measured.
**Decision:** while `CatalogManifest::run()` works on its row it hooks
WordPress's `shutdown` action (a closure, removed in `finally` once the run
returns). If the hook finds the row still open, PHP stopped the run: the row
is marked failed with how and where — `PHP time limit` / `PHP memory limit` /
`PHP fatal error` at basename:line from `error_get_last()`, or `exit without
a PHP error` — never the error message (PRO-3890; the message is read only to
tell the two limits apart). A stop during the send keeps the stored request
and says the engine may not have received the list (`outcome: error`,
`reason: run_stopped`); a stop during the walk stores no request
(`outcome: skipped`). The failed row is not reused; the next night writes a
new one.
**Rationale:** the hook knows its row id and phase directly and runs under
every runner, including the admin "Run" link, which does not attach Action
Scheduler's fatal-error monitor. WordPress's own fatal-error handler runs
first but calls `wp_die()` with `exit => false`, so the `shutdown` action
still fires (checked in WP 7.1 source).
**Measured (CI run 37847888284, ubuntu-26.04 runner, wp-env PHP 8.3,
MariaDB, simple products seeded by `bin/measure-manifest-walk.php`, no
time or memory limit set):** 10,000 products — walk 7.1 s, encode 0.003 s,
body 0.35 MB, peak +5.1 MB; 50,000 — walk 35.6 s, encode 0.013 s, body
1.8 MB, peak +22.8 MB. On that hardware the 600 s limit leaves about 17×
headroom at the cap. Not measured: variable products (each variation is an
item and a product load), translated catalogs, or a slow shared host.
**Alternatives:** Action Scheduler's `action_scheduler_unexpected_shutdown`
— not chosen: it reports only the AS action id, fires only when AS's monitor
is attached, and only on fatal errors; marking a still-pending row failed at
the next night's start — not chosen: a day late, and a killed run's pending
row cannot be told from one the merchant retried. Not covered: a process the
host kills outright (SIGKILL, php-fpm `request_terminate_timeout`) runs no
shutdown code, so its row stays pending as before; a memory-limit stop may
also lack the memory for the write. Splitting the walk — out of scope.
**Relationships:** PRO-3987 (its "shutdown handler — not done" is superseded
here), PRO-3859, PRO-3899, PRO-3890.

### PRO-3435 — CI runs the integration suite on legacy AND HPOS order storage (2026-10-09)

**Context:** the order import (`OrderBackfillJob::table_spec()`) and the
personal-data exporter/eraser (`GdprHandler::order_ids_sql()`) read orders
straight from the active table — `wp_posts` (legacy) or `wc_orders` (HPOS).
CLAUDE.md said the test env runs HPOS; CI's fresh wp-env (WC 10.7) actually
starts legacy, with no HPOS tables at all (run 37847363394), so CI had covered
only legacy, and the HPOS path only on local envs someone had switched.
**Decision:** the "Integration suite (wp-env)" job became a two-leg matrix
(`order-storage: legacy, hpos`); each leg switches with `wp wc hpos enable
--ignore-plugin-compatibility` / `wp wc hpos disable` and sets sync off. The
suite bootstrap prints the active storage on every run and exits 1 when
`SMAILY_CONNECT_TEST_ORDER_STORAGE` names another one (CI sets it; the wrapper
passes it into the container).
**Rationale:** pilot stores run legacy, newer stores HPOS; both reach real
customers, and the storage must be a stated input of a run, not an accident of
how the env started. Sync off keeps each leg on its own table.
**Alternatives:** switching inside the bootstrap (it would rewrite the dev
site's storage on every local run); running the suite twice in one job (one
check name, but twice the job time and one red check for two different
causes); `wp option update` instead of the WooCommerce command (does not create
the HPOS tables on a legacy start).
**Relationships:** PRO-3426 (the local legacy observation), PRO-3908/PRO-3986
(the eraser's table read), CLAUDE.md "Order storage: CI runs the integration
suite on BOTH legacy and HPOS". Check names changed; `main` requires no status
check by name.

### PRO-3858 — npm overrides close the dev-tool security alerts that need no major upgrade (2026-10-09)

**Context:** GitHub's re-scan (PRO-3823) opened 157 Dependabot alerts (5
critical, 70 high, 66 medium, 16 low), all in development tools: the block
build (`blocks/package-lock.json`, `@wordpress/scripts` 27), the admin bundle's
build and tests (`package-lock.json`, Vite 5 / Vitest 3) and the PHP lint tools
(`composer.lock`). None ships in the ZIP. In-range updates closed most of them;
the rest sit under a parent that pins the vulnerable version.
**Decision:** in-range updates first (`npm audit fix` without `--force` at the
root, targeted `npm update <pkg>` in `blocks/`, `composer update <pkg>
--with-dependencies`). Where only the parent's next major would move a child,
an `overrides` entry forces the patched child: root `tinypool ^2.1.2` (Vitest 3
asks for ^1.1.1) and `postcss-selector-parser ^7.1.6` (Tailwind 3 asks for
^6); in `blocks/package.json` `adm-zip ^0.6.1`, `minimatch` under
`@typescript-eslint/typescript-estree@6` and `markdownlint-cli@0.31`,
`markdown-it` under `markdownlint@0.25`, `serialize-javascript` under
`copy-webpack-plugin@10`, `postcss-selector-parser ^7.1.6` and
`uuid@<11.1.1 → ^11.1.1`. Each override was accepted only when the gates
stayed green and the built output kept its behaviour: admin, storefront and
CSS bundles byte-identical; block bundles keep the same literals, properties
and dependency lists (only the webpack 5.111 runtime changed).
**Rationale:** the alternative for these children is `@wordpress/scripts` 36,
Vite 6+ or Vitest 4 — majors that change how the plugin is built (PRO-3444 for
the block tools). An override is a reversible lockfile change.
**Not fixed here (left open, with a reason):** Vite 5 → 6 (`vite`, `esbuild`
dev-server advisories) and Vitest 3 → 4 (`vitest`, `@vitest/mocker`) are
majors of the admin build/test tools; `extract-zip`, `showdown` and
`sprintf-js` have no patched release at all.
**Relationships:** PRO-2393 (the first `blocks/` overrides — `webpack-dev-server
^5.2.1` etc.), PRO-3444 (the `@wordpress/scripts` major; remove the
`blocks/` overrides it makes unnecessary). Overrides go stale silently: when a
parent moves, re-check whether its entry is still needed.
**Addendum (CON-57, 2026-10-22):** the Vite 6 / Vitest 4 majors are done
(entry "CON-57"); the root `tinypool` override is removed with Vitest 4, the
root `postcss-selector-parser` override stays.
**Addendum (CON-56, 2026-10-23):** the `markdownlint@0.25` override now asks
for `markdown-it ^14.3.3` (two new advisories); the `@wordpress/scripts` major
is still not needed (entry "CON-56").
**Addendum (2026-12-08, before 3.28.0):** minimatch is patched only in 11.0.1
(GHSA-g3hv-75wg-m249 covers every 9.x and 10.x), so the
`@typescript-eslint/typescript-estree@6` override in `blocks/` moves from
`^9.0.7` to `^11.0.1`, and the root gets the same entry for
`@typescript-eslint/typescript-estree@7`. `blocks/` adds
`get-uri@6 → basic-ftp ^6.2.4` (get-uri 6 asks for basic-ftp ^5; the next
get-uri is a major under puppeteer's proxy agent). The estree packages call
only the named `minimatch()` export, which 11 keeps; get-uri uses the same
basic-ftp `Client` methods in 6. Admin, storefront and block bundles stayed
byte-identical.
**Addendum (2026-12-08, after 3.28.0):** three more overrides. The root gets
`flat-cache@3 → rimraf ^6.1.4`: glob is patched only in 14.0.6
(GHSA-c6wh-w8c3-cv3g), rimraf 3 asks for glob 7, and rimraf 6 brings glob 14;
flat-cache calls only `require('rimraf').sync( file, { glob: false } )`, which
rimraf 6 keeps. `blocks/` gets `@wordpress/scripts@27 → cross-spawn@5 ^6.0.8`
(two Windows command-injection advisories; wp-scripts asks for `^5.1.0` and
calls only `spawn()` and `.sync()`, which 6 keeps; the `cross-spawn` 7 copies
under ESLint, execa and webpack-cli are already patched) and
`sockjs@0.3 → websocket-driver ^0.8.0` (sockjs asks for `^0.7.4`; its
faye-websocket calls `http()`, `client()`, `isWebSocket()`,
`validateOptions()` and the `driver/headers` module, which 0.8 keeps). Not
fixed: glob 7 in `blocks/` — test-exclude, npm-packlist and three rimraf
copies call glob 7's callback form, which glob 14 removed, and Jest 29,
markdownlint-cli and globby 6 pass glob 7 options; glob 7 builds its ignore
patterns without the root path the advisory is about. Admin, storefront and block bundles stayed byte-identical.
**Addendum (CON-56, 2026-12-09):** `blocks/` moves to `@wordpress/scripts`
37. Every `blocks/` override above except `uuid@<11.1.1` is removed (its
parent is gone or asks for a patched version); `npm-packlist@3 → glob
^14.0.6` is added, so no glob 7 is left (entry "CON-56", 2026-12-09).
**Addendum (2026-12-09, after CON-56):** seven more `blocks/` alerts, none
closable in range. `glob → ^14.0.6` for every copy (Jest 30 asks for glob
^13.0.6, test-exclude 7 for ^10.4.1; both call `glob()`, `glob.sync()` or
`globSync()`, which 14 keeps; it replaces the `npm-packlist@3` entry),
`test-exclude@7 → minimatch ^11.0.8` (named `minimatch()` only),
`katex → ^0.18.2` (its one parent, micromark-extension-math 3.1, the
latest, asks for ^0.16; it calls only `renderToString()`, and markdownlint
loads it for parsing, not rendering), and `markdownlint-cli@0.49 → js-yaml
^5.4.1, minimatch ^11.0.8, smol-toml ^1.9.0` (wp-scripts 37.3 asks for
markdownlint-cli ^0.49.1, which pins `~` ranges; 0.50 takes the same three
versions). glob and katex are plain-name keys, not `glob@<14.0.6`-style
version-range keys: CI's npm 10.9.9 (Node 22) did not apply the range keys,
and its `npm ci` refused the lockfile that npm 11 had written as in sync.
Block lint and tests stay green; block bundles and asset files stayed
byte-identical. Remove the markdownlint-cli entry once `@wordpress/scripts`
asks for markdownlint-cli 0.50.

### PRO-3996 — An order or a login removes the buyer's carts, not an accented address's (2026-10-09)

**Context:** when an order completes, `CartHookHandler::clear_for_order()`
calls `CartSessionStore::delete_by_email()`; every tracked cart update with a
known address calls `delete_other_rows_for_email()` (it removes the guest
remnant a login leaves). Both compared
`email = %s` under the column's accent-blind collation, so `jane@…`'s order or
login also removed `jäne@…`'s cart, and that shopper got no abandoned-cart
reminder. PRO-3993 had fixed the same comparison for the exporter and eraser
only.
**Decision:** both removals use `AddressMatch::column_equals( 'email' )`
(PRO-3909). Letter case still does not matter, as under the collation before.
The other address comparisons on the table are already the helper's
(`privacy_request_where()`, PRO-3993); `due_rows()` checks `email != ''` only.
**Rationale:** an address is one mailbox everywhere the plugin matches it.
**Relationships:** PRO-3993, PRO-3909, PRO-1195 (the tracker).

### PRO-4001 — 3.17.0 ships GitHub-only; wordpress.org gets 3.17.1 with #215–#219 (2026-10-09)

**Context:** 3.17.0 was released on GitHub on 2026-10-08 and was not yet on
wordpress.org. After the tag, #215–#219 merged on main (PRO-3435, PRO-3909 +
PRO-3997, PRO-3989, PRO-3996, PRO-3858).
**Decision:** 3.17.0 stays a GitHub-only release, like 3.16.1. The next
wordpress.org release is 3.17.1, which carries #215–#219 and keeps the
`= 3.17.0 =` changelog entry. `./release.sh` is not run for 3.17.0.
**Rationale:** stores that update from wordpress.org get the post-tag fixes in
the same update. Erkki, 2026-10-09.
**Alternatives:** publish 3.17.0 to wordpress.org first — not chosen.
**Relationships:** PRO-3872 (3.16.1 GitHub-only) is the precedent; PRO-4001
carries the 3.17.1 tag/release approval. CLAUDE.md release checklist step 7d
is skipped for 3.17.0.

### PRO-4004 — The cart tracker's address removals go through `idx_email` (2026-10-09)

**Context:** since PRO-3996 `CartSessionStore::delete_by_email()` and
`delete_other_rows_for_email()` matched with `AddressMatch::column_equals()`
alone. A function on the column keeps MySQL and MariaDB from using
`idx_email`, so each removal read the whole tracker table and, under InnoDB
REPEATABLE READ, locked every row it read. `delete_other_rows_for_email()`
runs on every tracked cart update with a known address (audit 2026-10-09 M1),
so one shopper's checkout field change held up other shoppers' cart writes.
Nothing wrong was deleted.
**Decision:** a new `AddressMatch::column_equals_indexed( $column, $email )`
returns `( col = %s AND <column_equals> )` and both arguments (null for a
blank address). Both cart removals use it. The plain comparison lets the index
narrow the rows; the binary match still decides, so an accented address is
still another person and letter case still does not matter.
`CartPipelineTest` checks the database's own plan (`EXPLAIN` of the DELETE
each removal sends) names `idx_email`.
**Rationale:** under the case- and accent-insensitive collations WordPress
tables use, `col = %s` returns a superset of the binary match, so the result is
unchanged. On a case-sensitive collation (`utf8mb4_bin`) letter case would
matter again, as it did before PRO-3996 — accepted, WordPress does not create
such tables by default.
**Alternatives:** changing `column_equals()` itself — rejected here, the
privacy exporter / eraser and the order lookup use it and are out of scope (the
HPOS order lookup could take the new helper later); a generated lower-case
column with its own index — a schema change for no gain over the prefilter.
**Relationships:** PRO-3996, PRO-3909, PRO-1195 (migration 009's `idx_email`).

### PRO-4049 — A context without a rec id leaves the context cookie alone (2026-10-16)

**Context:** contract v1.9.0 sets `smaily_rec_ctx` only on a landing with
`smaily_rec` — "the two cookies always describe the same landing". Both
writers (`LandingCapture::resolve()`, `attribution.ts`) still wrote a valid
`smaily_ctx` from a landing that wrote no rec id: a link with `smaily_vt` +
`smaily_ctx`, or with a refused (non-UUID) `smaily_rec`. The cookie then
held one landing's context next to another landing's rec id (found by the
Shopify app; the Magento connector fixed the same rule).
**Decision:** both writers take a context only from a landing that writes
the rec id cookie in this request. The server writer's guarded
`utm_content` fallback (`utm_source=smaily` + UUID) counts as writing the
rec id, so a `smaily_ctx` on that link is taken; it still never clears.
**Rationale:** the contract's "same landing" invariant is about the rec id
cookie, and the fallback writes that cookie. Not clearing on the fallback
is the PRO-3788 decision, unchanged.
**Alternatives:** count only `smaily_rec` as a recommendation link (the
fallback then ignores `smaily_ctx`) — rejected: it would leave an older
context standing next to the fallback's new rec id, the mismatch this fixes.
**Relationships:** PRO-3788 (the clear half of the rule), PRO-1710 (refused
rec id), F3-46.

### PRO-4091 — The confirmation cards say why they don't send; the Event Log records a skipped send (2026-10-16)

**Context:** support reported a shipping confirmation that "never triggered".
It worked: these emails go through Smaily's `message/send` (transactional
sending), so the Smaily workflow shows no runs and its delays don't apply —
neither the merchant nor support could tell. And every reason the plugin did
NOT send (master switch off, trigger off, no workflow, incomplete
credentials — including a password that no longer decrypts after
`SECURE_AUTH_KEY` changes — or no billing email) left no trace; the cards'
"Active" pill even showed with the master switch off.
**Decision (Erkki, 2026-10-16):** a status line on each confirmation card plus
an Event Log "skipped" row.
- `TransactionalGate::closed_reason()` returns the FIRST closed condition as a
  `REASON_*` code; `resolve_if_open()` reads the same private evaluation, so
  the screen can't state a rule the send doesn't follow.
  `Credentials::password_unreadable()` tells a stored-but-undecryptable
  password from none.
- `TransactionalStatus::snapshot()` (boot payload `transactionalStatus`, and
  every Settings save's answer) gives per trigger the gate's reason, the last
  send Smaily accepted (`sent` with a `sent_payload`) and, for a ready
  shipping confirmation, the statuses the newest 200 orders changed in the
  last 30 days sit at when none is ticked — read through
  `OrderBackfillJob::table_spec()` (new `modified_col`), so legacy and HPOS
  both work. "The workflow is not active in Smaily" is decided in the browser
  from the workflow list the card's menu already loads — no extra Smaily call.
- When an order reaches a counting point (new order; ticked status) for a
  switched-on trigger and the gate is closed or there is no billing email,
  `TransactionalFlusher::record_skip()` writes ONE row through
  `EventQueue::record_skipped()`: status `sent`, payload `[]`, no
  `contact_key`, `last_response={outcome:"skipped", reason}` — the order id
  and the code, nothing personal. It is inserted finished, so no flusher can
  pick it up, and the order's meta guard is untouched (no attempt burned).
  Deduplicated per order + trigger within one request. "Send again" and the
  Last-sent lookup ignore such rows.
**Rationale:** one source of the rules (the gate) for the send, the card and
the log. No row while the master switch or the trigger is off — every store
that doesn't use the email would get one per order; the card says it's off.
"Last sent" reads the queue, whose sent rows are pruned after 30 days, so its
empty state says "nothing in the last 30 days", not "never".
**Alternatives:** a new `skipped` queue status — rejected, the janitor, the
filters and the erasure split all know only pending/sent/failed, and
`sent` + a `skipped` exchange is the established terminal-skip pair; a
stored last-sent option — a write per send for what the queue already holds;
a server-side workflow check per page load — an extra Smaily call the screen
already makes in the browser.
**Relationships:** PRO-1504 (the gate and the once-per-order guard,
unchanged), F3-44 (the exchange), PRO-2324 (Send again), PRO-4092 (an
inactive saved workflow in the menu).

### PRO-4093 — The welcome starts on the shopper's own marketing opt-in in the store (2026-10-16)

**Context:** the welcome started when WooCommerce created an account
(PRO-1682), with no check of consent or of the contact sync. Smaily adds an
unknown address as a subscribed contact when an automation is triggered for it
(PRO-1678), so every new account became a welcomed marketing contact, whether
or not the shopper asked for marketing. The Shopify (S-66) and Magento
(PRO-3580) plugins start the welcome on the shopper's opt-in.
**Decision (Erkki, 2026-10-16):** the welcome follows the shopper's own
marketing opt-in in the store, within what contact sync sends under the
store's mode. Repeats are allowed; there is no once-per-contact record.
- **Consent mode:** the welcome starts when the consent record
  `user_newsletter` changes to 1 inside a storefront act —
  `HookHandler::run_as_storefront_optin()`, a scoped flag like
  `ContactReconciler::run_suppressed()`, set by `record_newsletter_optin()`
  (checkout, block checkout, My Account registration) and by
  `Profile_Settings::smaily_save_wc_account_fields()` (My Account → Account
  details). `handle_newsletter_change()` queues the welcome after the
  subscribe. A staff edit in wp-admin, an import and the reconciler change the
  record without the flag: the consent reaches Smaily, no welcome starts. A
  shopper who unsubscribed (the reconciler writes 0) and ticks again starts it
  again; a tick by a subscribed customer changes nothing and starts nothing.
- **Where the store keeps no consent record** (legitimate interest and
  checkout-only, PRO-3406; guests in every mode): every ticked checkout that
  contact sync sends (`ContactAudience::should_sync_order_email()` /
  `should_sync_user()`) starts it, so a returning buyer who ticks again gets it
  again. Under legitimate interest a My Account tick (a 0→1 change of the meta)
  and the registration-form tick count too. `record_newsletter_optin()` notes
  an account's tick in these modes for the handler, which reads it later in
  the request; for the registration form that is why
  `on_woocommerce_created_customer` now runs at priority 20.
- **Gates:** setup completed, the Welcome toggle, contact sync sending the
  contact (switch on + the mode's audience — the existing decision, never a
  copy), then `smaily_connect_welcome_eligible` ( `true`, user id or 0 for a
  guest, source `checkout` | `block_checkout` | `registration` | `my_account` ).
  `force_opt_in` stays `false`. One welcome per address per request: an
  account created at a checkout with the box ticked reaches it from two hooks.
  *Superseded by CON-510 (2026-12-09): a storefront tick starts the welcome
  whatever contact sync sends, with `force_opt_in` true.*
- **The newsletter block, shortcode and widget are not covered** (Erkki): they
  post straight to Smaily, the store never sees the signup, and they start the
  workflow chosen in their own settings. The docs say so.
  *Superseded by CON-478 (2026-12-08): the forms post to the store and start
  the store's welcome.*
**Rationale:** only people who asked for marketing get the welcome, and the
three Smaily store plugins treat it the same way.
**Alternatives:** a once-per-contact record (S-66) — not chosen, Erkki allows
repeats; a welcome on any change of the meta — rejected, an import or a staff
edit would welcome; a welcome only on a recorded change — rejected, the
legitimate-interest and checkout-only modes would never welcome.
**Relationships:** partly supersedes PRO-1682 (account creation) and PRO-1742
(Welcome not coupled to the sync switch); builds on PRO-3406 (the record
writer) and PRO-1716 (`force_opt_in=false`). Pinned by
`tests/Integration/WelcomeTriggerAudienceTest.php` (real hooks, real queue and
flusher, transport faked) and the PRO-4093 section of `HookHandlerTest`.

### PRO-4095 — A follow-up email goes out a set number of days after a ticked order status (2026-10-16)

**Context:** merchants want a feedback request a few days after an order is
completed. The confirmations go through Smaily's transactional sending
(`message/send`), so a delay set in the Smaily workflow does not apply — the
plugin has to do the waiting.
**Decision (Erkki, 2026-10-16):** a third transactional trigger,
`follow_up` ("Follow-up email"), with its own switch, workflow rows, counting
statuses (default `completed`) and a delay in days (integer 1–90, default 7;
the Settings save refuses anything else with a 400 and writes nothing). Like
the other two it has no marketing-consent gate. The shipping confirmation
keeps sending at once; one status change can do both.
- **Scheduling:** on `woocommerce_order_status_changed` into a ticked status,
  with the gate open and the once-per-order meta guard
  (`_smly_plus_transactional_follow_up_status`) empty,
  `TransactionalFlusher::schedule_follow_up()` sets the guard to `queued` and
  writes ONE `transactional.follow_up` row through
  `EventQueue::enqueue_scheduled()` — `pending` with `next_retry_at` = now +
  delay, the park `pending()` already honours (PRO-1685). The transactional
  flusher's recurring 60-second pass sends it once due; no extra Action
  Scheduler action and no schema change. The row carries the recipient (so
  the Art 17 erasure still finds and deletes it) and `due_at`, but no merge
  tags.
- **At due time** (`follow_up_at_due()`): the order is re-read and the gate
  re-evaluated. Not sent, and the row is finished as skipped
  (`EventQueue::mark_skipped()`, the PRO-4091 shape) with a plain reason, when
  the order is gone (`order_missing`), the gate is closed (its own reason),
  the order is cancelled/refunded/failed/trashed (`order_closed`), it is no
  longer at a ticked status (`status_not_counting`), or it has no billing
  email. Otherwise the payload is rebuilt from the order and the workflow as
  they are then, and sent. The guard stays set either way: at most one
  follow-up per order.
- **Failures:** handled like the other two (transient → retried, refused →
  `failed`), but with NO WooCommerce fallback — there is no native email to
  re-fire, so `fail_open()` returns early and a failed follow-up stays
  retryable (`TransactionalRetryGuard`). The one-hour retry ceiling
  (PRO-1519) counts from `due_at`, not from the day the row was queued.
- **Admin:** a third card with the PRO-4091 status line (its own "no recent
  order reached a ticked status" warning; `TransactionalGate::
  counting_statuses()` feeds it), and the Event Log shows a waiting row as
  "scheduled" with its due time (`scheduled_for`, from `next_retry_at`).
**Rationale:** the queue already knows how to hold a row until a time and the
transactional flusher already drains it every minute, so the delay needs no
new table, column or scheduler. Re-checking at due time is what makes a
cancelled or refunded order safe: the merchant's settings and the order can
both change over a week.
**Alternatives:** an Action Scheduler single action per follow-up — rejected,
a second mechanism for a row the recurring pass already picks up; storing the
merge tags at schedule time — rejected, they would be a week stale and keep
personal data in the queue longer than needed; a new queue status
`scheduled` — rejected for the reasons PRO-4091 gives.
**Relationships:** PRO-1504 (the gate, the once-per-order guard), PRO-4091
(status line, skipped rows), PRO-1519 (retry ceiling), PRO-1685
(`next_retry_at`), PRO-2383 (erasure). Pinned by the follow-up tests in
`tests/Integration/TransactionalEmailsPipelineTest.php` (real WC status
transitions) and `tests/Unit/Smaily/TransactionalFlusherTest.php`.

### CON-172 — An automations save sends only what the merchant set in the plugin, and never `test_mode: false` (2026-10-22)

> **Superseded in part by CON-455 (Erkki, 2026-11-26):** the save never sends
> `test_mode` at all now — not even `true`. The "Test mode" switch calls §20
> at once, and "Activate for real…" with its request is gone. The rest
> (`automation_map` / `test_emails` only when the merchant changed them) holds.

**Context:** contract v1.15.0 made `automation_map`, `test_mode` and
`test_emails` optional in the §13 PUT; a left-out key keeps the engine's
stored value. The engine's setup page (§17, live 2026-10-22) can set those
three, and a Smaily operator can too. The settings screen sent all eight keys
on every row on every save, so a save overwrote what the store set there, and
its `test_mode: true` would switch off real sends switched on outside the
plugin (go-live §20, not live yet).
**Decision:** every row carries the five required keys (`trigger_key`,
`enabled`, `language_mode`, `cooldown_days`, `daily_cap`). Of the three
optional keys, a row carries `automation_map` and `test_emails` only when the
merchant changed them on the screen since the rows were read, and `test_mode`
only when the merchant switched it back on (always `true`). The screen
records the changes per trigger (`engineAutomations.changedFields`; a save
clears them, a dirty draft keeps them). A stored map that the screen converts
to the store's language mode (F3-52 addendum) counts as changed: the row's
`language_mode` changes with it, and the engine checks the stored-or-sent map
against it. The REST proxy also drops `test_mode: false` from every row, so
no client of the route sends it. "Activate for real…" stays a request on the
plugin's screen; the engine never acted on `test_mode: false` (v1.8.2).
**Rationale:** §13 tells a plugin to leave the three keys out; a value the
merchant did not touch is the engine's, not the plugin's. `test_mode: false`
never switches real sends on, so leaving it out loses nothing, and real sends
start only through §20 or an operator.
**Alternatives:** compare each field with the §12 read and send what differs —
rejected: a dirty draft kept across a re-read would send its stale copy of a
value the setup page changed in between; drop the three fields entirely —
rejected: the screen still edits them, and a store that has not used the setup
page sets its workflow and test addresses only there.
**Relationships:** F3-51, F3-52 rule 4 and PRO-3707 (both superseded in
part), contract §13/§17/§20. Pinned by `toPutRow` tests in
`admin/src/state/engine-automations.test.ts`, the Settings save tests, the
proxy unit test and `tests/Integration/RecEngineAutomationsTest.php` (the mock
keeps a left-out key's stored value).

### CON-51 — The plugin never sends the §16 store-deletion request (2026-10-22)

> **Superseded by CON-219 (Erkki, 2026-10-23):** contract v1.18.0 made §16 a
> disconnect that pauses a store and never deletes it, so the reason for this
> rule is gone. Disconnect and uninstall now call §16 before they delete the
> key. `NoStoreDeletionRequestTest` is replaced by `RecEngineDisconnectTest`.

**Context:** contract v1.14.0 added §16 `POST /api/v1/store/uninstall` and asks
the plugin to call it when the shop admin uninstalls. When the store's last
connection calls it, the engine marks the store for deletion and deletes ALL of
its data (customers, orders, catalog, events, recommendations, attribution,
settings) within 30 days; the store cannot be connected again without the
engine operator.
**Decision (Erkki, 2026-10-22):** the plugin NEVER sends the §16 request — not
on uninstall (`uninstall.php`) and not on Disconnect
(`RecEngineSettings::disconnect()` via the `/rec-engine/disconnect` route).
Both only remove the plugin's own stored engine connection (the API key and
the other `smly_rec_*` options); they make no engine request at all.
**Rationale:** a merchant who uninstalls or disconnects may only be changing
platform (another plugin or shop on the same Smaily account), and a deletion
cannot be undone. The store's engine data is deleted when the merchant closes
the Smaily account. The merchant docs already promised that Campaign
Intelligence data persists after an uninstall.
**Alternatives:** call §16 on uninstall as the contract suggests — rejected for
the reason above.
**Relationships:** contract §16 (v1.14.0), PRO-1337 (uninstall sweeps the
connection options). Pinned by `tests/Unit/Settings/NoStoreDeletionRequestTest.php`
(Disconnect sends no HTTP request; `uninstall.php` makes no request; no shipped
code names the endpoint). The docs site `#faq-uninstall` and the privacy-policy
template say so. Changing this is a one-way-door decision for Erkki.
**Addendum (contract v1.18.0, 2026-10-23, INT-145):** the premise changed. §16
is now "disconnect": it revokes only the calling connection's key, and a store
left with no active connection is paused (no recommendations, no writes to
Smaily, no engine emails), never deleted; a new setup exchange resumes it. The
store's data is deleted only when the merchant closes the Smaily account (an
operator today). The contract asks connectors to call §16 on uninstall and on
disconnect, and says a plugin that does not keeps working. The plugin still
does not call it: the decision above stands until Erkki revisits it.

### CON-52 — Retention follows the contract; the cookie lifetimes stay the engine's (2026-10-22)

**Context:** contract v1.14.0 lengthened the engine's retention (browse and
email events 14 months from the event, visitor tokens 14 months from their
last activity) and added `data_retention_purpose` to the §8 export.
**Decision (Erkki, 2026-10-22):** the plugin follows the contract's periods
exactly; where the contract states no period for something the plugin keeps
about a person, the target is 2 years (Klaviyo up to 2, Bloomreach up to 3,
Shopify 1); where the plugin already keeps something longer, it stays.
- **Privacy text:** the privacy-policy template on the docs site (`#pr-policy`)
  states every §8 `data_retention_policy` period with its
  `data_retention_purpose`. The plugin adds no text to WordPress's Privacy
  Policy Guide; the docs-site template is the plugin's suggested text.
- **Cookies:** no change. Every attribution cookie lifetime (`smaily_rec_uid`,
  `smaily_rec_id`, `smaily_rec_ctx`, `smaily_anon_sid`) comes from the
  engine's setup-exchange `config` (`*_ttl_days`); the plugin's fallbacks in
  `LandingCapture` and `attribution.ts` / `rec-engine-client.ts` (365 / 30 /
  30 / 30 days) equal the contract's cookie table. The store's `vs_` token
  uses the same visitor-cookie lifetime. §15 says the cookie and the token may
  expire at different times, so the 365-day cookie and the 14-month token do
  not conflict. A longer cookie is the engine's change (`cookie_ttl_days`).
- **Operational retention** (queue janitor, cart tracker, caches, the opt-out
  registry) is unchanged here; it is Erkki's next decision.
**Relationships:** contract §5, §8, §15 (v1.14.0); PRO-3845 (`vs_` token);
CON-51.

### CON-173 — "Edit design" on every email card; the pushed Smaily workflow replaces the mapped one (2026-10-22)

**Context:** contract v1.17.0 (§22–§23): the engine keeps a design for every
email the store sends — engine, plugin (`plugin.*`) and transactional
(`transactional.*`) — offers a one-time link to its design page, and will push
each design to Smaily (template + workflow). §23 lists every email the store
can design with its Smaily ids; until the push is live every item is
`not_available` with null ids. Erkki (2026-10-22): every automated email
becomes a Smaily automation that the engine pushes; the plugin opens the
editor and starts the email with the pushed workflow.
**Decision:**
- **Button:** each email card (wizard Step 3 and the Settings tab — the same
  component) shows "Edit design" when the last §23 read names its key:
  welcome / first order / abandoned cart / follow-up → `plugin.<trigger>`,
  order / shipping confirmation → `transactional.<trigger>`, an engine card →
  its §11 key. The card-to-key map is fixed; whether a button shows comes from
  §23 only. §23 is read when the cards open and once more when the store
  returns to the tab after a design-link open (window focus / visibility).
- **Link:** `POST /rec-engine/emails/design-link` (REST\EmailDesignsEndpoint,
  manage_options + nonce, gated on `sending_allowed()`). The browser sends the
  current page as `return_url`; the server passes it on only when it is
  https on the host of `get_site_url()` (what `plugin_info.site_url` carries),
  else leaves it out. `language` is the admin locale's two-letter code. The
  click opens a blank tab at once (pop-up blockers allow a tab only from the
  click), sets its `opener` to null and sends it to the link when it arrives;
  on a failure it closes the tab. One attempt, no Retry-After wait.
  (Since CON-288 this tab is the fallback: where the engine lets the admin
  frame the page, the click opens a window over the admin instead.)
- **Id override:** every §23 read stores the `smaily_workflow_id` of the six
  plugin emails (`smly_rec_email_workflows`, autoload=false; only kinds
  `plugin`/`transactional`, only `sent_through: "workflow"` — 3.19.0 audit
  L3, §23 gives a workflow id to no other item; since CON-218 also
  `transactional`, with the named account — only `smaily_state`
  pending/pushed/failed, numeric ids). `Multilingual\Router::resolve_workflow()` — the one place every
  plugin email resolves its workflow — swaps the mapped workflow id for the
  stored one and keeps the mapped account and language, under the interim
  rule below (default account + default language only). No mapped workflow →
  still no send. A send never calls the engine. The store is cleared on
  Disconnect and on a new connection; a failed read keeps it.
- **Template id ignored:** `smaily_template_id` is not used. §23 says a
  transactional email sends with it, but the plugin sends transactional email
  through a Smaily workflow (`autoresponder_id`), and how a template id goes
  on that call is an open engine question (INT-146).
**Rationale:** §23 forbids a read before a send, so the ids must be stored;
the router is the single chokepoint for all six emails (AutomationRouter and
TransactionalGate both call it), so one rule covers every send path. Keeping
the mapping as the on/off and account decision changes nothing for a store
until the engine pushes.
**Alternatives:** start an email from the pushed workflow even with no mapped
workflow — not taken: it needs a guess at which Smaily account holds the
engine's workflow (see follow-up below); hardcode the button list — rejected
by §23.
**Interim rule (Erkki, 2026-10-23 — 3.19.0 audit M1; replaces the "Open"
item; SUPERSEDED 2026-10-29 by "CON-218" — the account the engine names
replaces the `default`-account condition; the default-language condition
stays):** the override applied ONLY when the mapped row is on the `default`
account AND its language is the store's default language — the
`language='default'` row (single mode, Mode C, a one-row mapping) or the row
whose language equals the active detector's `get_default_language()` (Mode
B; a fallback to that row counts, since the shopper then gets the
default-language email anyway). Everywhere else the mapped workflow stays:
the follow-up email and both confirmations (`transactional` account), every
Mode A language account, and a Mode B row of another language. **Why:** the
engine pushes ONE workflow per email and does not say into which Smaily
account or for which language (§23; the account question is open with the
engine, INT-146). Smaily workflow ids are numbered per account (assumed, not
checked against the Smaily API), so on another account the id fails or names
a different workflow, and one design cannot replace per-language workflows.
The push is not live yet, and when it goes live every 3.19.0 store switches
on its next design-list read with no plugin release in between — so the
plugin takes the override only where its target is known. **Revisit** when
the engine names the account and language of a pushed workflow; widen the
rule then, in `Router::takes_pushed_workflow()`. Pinned by `RouterTest` and
`EmailDesignsTest` (both Mode A / Mode B cases and the transactional
account).
**Addendum (contract v1.18.0, 2026-10-23, INT-146):** §23 now answers part of
this. The template id is informational; every email, transactional included,
starts with `smaily_workflow_id`. New `smaily_subdomain` names the account that
holds the ids, and the rule is: use the id only when that subdomain is the
account the plugin sends the email from, else keep the current workflow. New
`created_by` (`engine` / `other`) decides whether "Edit design" shows (an
`other` card links to Smaily). The engine does not serve `smaily_subdomain` or
`created_by` yet and the push is not live (every id is null), so nothing changed
in the plugin. Before the engine announces them, the interim rule above should
become the subdomain check (which also lets the transactional account and a
Mode A account take a pushed id); the language question stays open.
**Relationships:** contract §1 map keys `emails_design_link` /
`emails_designs`, §17, §22, §23; INT-146. Pinned by
`tests/Integration/EmailDesignsTest.php`, `tests/Unit/REST/EmailDesignsEndpointTest.php`,
`tests/Unit/Settings/EmailDesignWorkflowsTest.php`, `RouterTest` and the
vitest suites `EmailDesigns.test.tsx` / `Step3WooCommerce.emailDesigns.test.tsx`.

### CON-57 — The admin build and test tools move to Vite 6 and Vitest 4 (2026-10-22)

**Context:** PRO-3858 left six Dependabot alerts open on the root lockfile
because only a major closes them: `vite` ×3 (fixed in 6.4.3), `esbuild`
(0.25.0, which Vite 6 depends on), `vitest` + `@vitest/mocker` (4.1.11;
`npm audit` lists a newer `@vitest/mocker` advisory fixed in 4.1.12). All
are development-server and test-runner advisories; none of these tools ships
in the ZIP.
**Decision:** the lowest majors that close every alert: `vite ^6.4.5`,
`vitest ^4.1.12`, `@vitest/coverage-v8 ^4.1.12`. `@vitejs/plugin-react` stays
on 4.7 (it accepts Vite 6), and Vitest 4 accepts Vite 6 as its peer.
`vite.config.ts` and `vitest.config.ts` are unchanged: the four single-entry
IIFE passes, `cssCodeSplit: false` and the coverage thresholds need no new
option. The root `tinypool` override is removed — Vitest 4 no longer depends
on `tinypool`. The `postcss-selector-parser ^7.1.6` override stays: Tailwind
3 still asks for ^6.
**Output:** `sc-runtime.js`, `sc-landing.js` and `sc-recs.js` build
byte-identical. `admin.css` differs only in `@media(...)` whitespace (the
`esbuild` 0.25 minifier). `admin.js` grows 311 710 → 313 379 B (gzip 89 898 →
90 621 B; the 250 KB budget holds): Vite 6 sets the CommonJS plugin's
`strictRequires` to `true` by default, so React's CommonJS modules are
wrapped in functions that run on first import instead of at bundle start, and
the newer `esbuild` writes some bit tests as `(x&y)===0` instead of `!(x&y)`.
The app imports React at its entry, so the order in which code runs does not
change.
**Alternatives:** `build.commonjsOptions.strictRequires: 'auto'` keeps the
Vite 5 shape (tried: only the `esbuild` rewrites remain) — not chosen, it
departs from the upstream default and changes no behaviour. Vite 7 or 8 —
no alert needs it, and Vite 7 also changes the default build target.
**Not fixed here:** `npm audit` now also lists `braces` (GHSA-vfj7-8cjw-p6xm,
no patched release) under Tailwind 3, `micromatch` and `@typescript-eslint`
7; it is not a Dependabot alert at the time of writing.
**Relationships:** PRO-3858 (the overrides; its "not fixed here" list is
closed by this entry), PRO-2391 (the IIFE passes, re-checked by
`bin/check-bundle-scope.sh`), PRO-3444 / CON-56 (the `blocks/` major, not
touched).

### CON-196 — An abandoned-cart reminder follows the contact-sync mode's consent rule (2026-10-23)

**Context:** every cart with an email got a reminder in all three contact-sync
modes; nothing checked consent. `force_opt_in=false` (PRO-1716) keeps an
unsubscribe, but Smaily creates an address it does not have as a
**subscribed** contact when an automation is triggered for it — so in the two
consent modes a reminder to a shopper who never agreed to marketing emails
also subscribed them. Raised from the Magento twin; design approved by Erkki
(2026-10-23).
**Decision:** a gate in `CartFlusher` just before the trigger (not in the
15-minute sweeper). It reads the contact from Smaily for every cart
(`Client::get_contact_consent()`, "default" account). A contact Smaily has as
unsubscribed is skipped in every mode (`unsubscribed`). Under "All customers"
everything else goes out. Under "Subscribers only" and "Checkout opt-in only"
the reminder goes out only with consent — the cart's WP user has
`user_newsletter=1` (consent mode only; checkout-only keeps no store record
for accounts), the newsletter box is ticked in this unfinished classic
checkout, or Smaily has the contact subscribed — else `no_marketing_consent`.
A skip is `EventQueue::mark_skipped()` (Event Log "skipped" + reason, out of
the Sent filter, PRO-4098); a failed read takes the RetryPolicy path.
**Design choices:** the classic checkout reports the box on every order
review, so `CartHookHandler` stores the last report in the tracker row's own
`cart_content` JSON — `{"items": [...], "newsletter_optin": true}` while
ticked, the plain item list otherwise, so an unticked cart is byte-for-byte
the shape every earlier version reads — and `upsert()` carries it across the
cart save that follows the review. The checkout copy of the box carries
WooCommerce's `update_totals_on_change` class, so a change of the box alone
posts an order review — without it a tick made last was never reported
(CON-202). No schema change. The block checkout
reports the box only with the placed order, so a tick there cannot count
(superseded by PRO-4263 below: the block now sends the box as it changes). The
consent inputs ride the queue payload at the top level (`user_id`,
`newsletter_optin`): the tick as it stood when the sweeper queued the
reminder, while the WP record and Smaily are read at send time. The mode is
read afresh each flush.
**Rule 3 refined (Erkki):** a write that changes other fields or triggers an
automation never sends a subscription status (account register / created /
profile update, import and daily refresh, purchase marker, profiling-consent
write, automation triggers) — pinned by unit tests on their payloads. A
deliberate change of the consent field itself (`user_newsletter` 0→1 by
staff, an import, WP-CLI) is a consent act and keeps sending
`is_unsubscribed=0`. Elementor / CF7 / newsletter block, Event Log Retry and
the pre-wizard legacy sync are unchanged.
**Accepted limits:** a contact deleted in Smaily reads as not found, so "All
customers" enrols it again as subscribed. With "include guests" off in
consent mode a guest's earlier tick never reached Smaily, so a returning guest
is reminded only after ticking the box again in the classic checkout (since
CON-439 a guest's tick always reaches Smaily; this holds only for ticks made
before it). One extra Smaily read per reminder.
**Alternatives:** gate in the sweeper — rejected: consent can change between
sweep and send, and a skip there leaves no Event Log row. A new tracker
column for the tick — rejected: a schema migration for one flag. Reading
consent only from the store — rejected: checkout-only keeps no record and a
Smaily-side subscription is consent too.
**Relationships:** narrows PRO-1678 for the two consent modes — triggering an
automation for a non-contact still adds them as subscribed, but the abandoned
cart no longer triggers one without consent there; PRO-1716 (`force_opt_in`
stays `false`); PRO-1742 (independent of the contact-sync switch); PRO-4093
(the same consent sources for the welcome); PRO-3627 (the purchase marker's
has-contact read, the pattern copied); CONTACT_SYNC_MODES.md § 6.1.

**Addendum — the residue of earlier reminders is accepted (Erkki,
2026-10-23; 3.19.0 audit M2).** Before 3.19.0 every reminder went out without
this gate, so every shopper reminded on a consent-mode store who was not yet a
contact is now a SUBSCRIBED Smaily contact — and the gate reads "subscribed in
Smaily" as consent, so they keep getting reminders (and the merchant's
newsletters). A store that ran "All customers" and moved to a consent mode
carries the same residue from the contact sync. The plugin cannot tell these
contacts from real subscribers, and no plugin-side rule can: the contact
record carries no origin. **Decision:** no behaviour change. **Why:** the
cohort is bounded (reminders sent before 3.19.0), Smaily honours an
unsubscribe, and dropping the Smaily-side subscription as a consent source
would stop reminders to shoppers who did subscribe in Smaily (a newsletter
form, an import) — the reason it is a source. The newsletter effect is outside
the gate, so only the merchant can act on it. **What the merchant gets:** the
docs site ("Who gets an abandoned-cart reminder", EN+ET) names the contact
fields every reminder wrote — `is_abandoned_cart` (`true`, every version) and
`abandoned_cart_automation_at` (the last reminder's UTC time, since 3.11.2) —
says they are on already-subscribed contacts too, and leaves the decision
(e.g. a Smaily filter/segment on those fields) to the merchant.

### CON-182 — Drop the legacy abandoned-cart table and the unused visitor table; drain first (2026-10-22)

**Status: one-way door — built in PR #258, ships only after Erkki approves
the migration.**
**Context:** Erkki decided on 2026-10-22 to remove two tables. The legacy
`{prefix}smaily_connect_abandoned_carts` (1.x / 2.0.0) holds customer ids with
their serialized carts, has no retention period, and the personal-data eraser
never read it; PRO-1195 kept it only as the drain source and a rollback net.
`{prefix}smly_rec_visitor` (migration 005) was reserved for a visitor-merge
tracker that was never built — identity merge is engine-side; nothing writes it.
**Decision:**
- **Schema migration 012** (`migrations/012-drop-retired-tables.php` →
  `Migration\RetiredTables`) drops both tables with `DROP TABLE IF EXISTS` and
  deletes the drain stamp `smly_plus_cart_legacy_drained`. It runs through the
  normal upgrade path (`Bootstrap::maybe_run_upgrade` → `UpgradeLock` →
  `Activation::run` → `Migrator`).
- **The drain stays, as step one of migration 012** (it no longer runs from
  `Activation::run` on its own). Evidence that a store can still update from a
  version that never drained: `LegacyCartDrain` first shipped in 3.11.2
  (2026-09-04, the first v3 release in this repository); tags 1.0.0–2.0.0
  write the legacy table and have no drain; wordpress.org still lists every
  one of those versions (plugin API 1.2 `versions`, read 2026-10-22). Removing
  the drain would silently lose the in-flight carts of such a store. A store
  that drained on 3.11.2+ keeps its stamp, so nothing is copied twice.
- **Never drop what was not copied:** a failed check for, or read of, the
  legacy table now THROWS from the drain (it used to stamp as "nothing to
  drain"). Migration 012 then drops nothing and returns false; the
  `Migrator` stops without recording version 12, so the next update retries.
  A failed `DROP` is handled the same way.
- **`.php` migrations:** `Migrator` now also discovers `NNN-*.php` files that
  return a callable (`false` = retry later; nothing after it runs). Needed
  because `dbDelta()` silently ignores `DROP TABLE`.
- **Fresh install creates neither table:** `migrations/005-create-smly-rec-visitor.sql`
  is deleted (a store past 005 never re-runs it; 012 drops the table it made)
  and `Lifecycle::create_woocommerce_tables()` is removed.
- **Code that read or wrote the legacy table is removed:** the legacy `Cart`
  class (unregistered since PRO-1195) and the `Cron` abandoned-cart passes
  (`smaily_abandoned_carts_email` / `_status`, `get_abandoned_carts`,
  `update_mail_sent_status`). The rest of the legacy `Cron` class stays.
  *Addendum (2026-10-23):* the passes' now-uncalled helpers are removed too
  (`prepare_user_data`, `prepare_products_data`, `automation_router`,
  `get_sale_price_with_tax`, `get_base_price_with_tax`, `format_price`,
  `get_product_image_url`; none is a hook callback); `Cron` keeps only the
  `cron_schedules` filter and the unregistered `smaily_sync_subscribers`.
- **Uninstall** still drops both tables (`uninstall.php` now lists the legacy
  cart table too — it never did, PRO-1337's list missed it) for a store deleted
  before 012 ran; the stamp is caught by the `smly_plus_` sweep.
**Rationale:** the legacy table is personal data with no retention and no
reader; keeping a rollback net for a pipeline retired since PRO-1195 does not
justify that. The exporter and eraser never read either table, so a
customer's export and erasure are unchanged (integration-pinned).
**Consequence:** after the update a downgrade to an older version cannot
resume the legacy carts — they were copied into the current tracker first.
**Supersedes:** PRO-1195's "the legacy table is NOT dropped (safe rollback)".
**Relationships:** `tests/Integration/RetiredTablesMigrationTest.php`,
`tests/Unit/Migration/RetiredTablesTest.php`,
`tests/Unit/Migration/LegacyCartDrainTest.php`, `MigratorTest`,
`UninstallCleanupTest`.

### CON-56 — The five `blocks/` alerts close in range; `@wordpress/scripts` stays on 27 (2026-10-23)

**Context:** five Dependabot alerts were open on `blocks/package-lock.json`,
all under `@wordpress/scripts` 27.9.0: `markdown-it` 14.3.2 ×2 (one high;
fixed in 14.3.3, via `markdownlint-cli` 0.31 → `markdownlint` 0.25, which the
PRO-3858 override already lifted from 12.3.2 to 14.x) and `launch-editor`
2.14.1 ×3 (one high; fixed in 2.14.2, via `webpack-dev-server` 5.2.6, which
asks for `^2.14.1`). Neither package ships in the ZIP. `npm audit` names
`@wordpress/scripts` 37 as the fix for `markdown-it`.
**Decision:** no major. The existing `markdownlint@0.25` override moves from
`markdown-it ^14.3.1` to `^14.3.3`, and `npm update launch-editor` takes
2.14.2 inside `webpack-dev-server`'s own range (its `shell-quote ^1.10.0` is
met by the 1.11.0 already locked). The lockfile changes in those two packages
only; no `@wordpress/*` package moves.
**Output:** all four blocks (`checkout-optin`, `landingpage`,
`newsletter-signup`, `recommendations`) build byte-identical — every file in
`blocks/*/build/` — and the blocks' lint + test stay green.
**Rationale:** the smallest reversible change that closes every open alert.
`@wordpress/scripts` 27 → 37 is ten majors of the block build (webpack,
ESLint, Jest, stylelint configs) for two dev-tool children; it gets its own
change (PRO-3444) when a reason other than these alerts needs it.
**Not fixed here:** `npm audit` in `blocks/` still lists 108 findings; each
maps to an alert GitHub auto-dismissed as a development dependency (`ajv`,
`braces`, `basic-ftp`, `colord`, `cross-spawn`, `diff`, `ip-address`, `yaml`,
`@babel/runtime`) or Erkki dismissed (`extract-zip`, `showdown`).
**Relationships:** PRO-3858 (the `blocks/` overrides; this raises one of
them), PRO-3444 (the `@wordpress/scripts` major, still open), CON-57 (the
root-lockfile majors).
**Superseded (2026-12-09):** the blocks move to `@wordpress/scripts` 37 for
Dependabot #320 (entry "CON-56 — The blocks move to `@wordpress/scripts`
37").

### CON-199 — Each automation email can carry the shopper's own single-use WooCommerce discount code (2026-10-23)

**Context:** a merchant who wanted a discount in the welcome, first-order or
abandoned-cart email could only paste one shared coupon code into the Smaily
template — passable to anyone, unlimited, with no tie to the email's date.
The Magento extension built the same feature first (CON-198, its #200); the
contact field names are its, final. Design approved by Erkki (2026-10-23).
**Decision:** per automation a "Send a discount code" switch, a template
coupon and "Valid for (days)" (1–365, default 7), in one option
`smly_plus_automation_discounts` (`{trigger: {enabled, template_id,
valid_days}}`, saved with the WooCommerce tab; an out-of-range day count
refuses the whole tab save, the PRO-4095 pattern).
`Integrations\WooCommerce\AutomationDiscount::issue()` runs from
`AutomationRouter::trigger_automation()`'s new `before_send` callable — only
once a workflow is found — and on the CartFlusher's legacy-autoresponder
path, both after the CON-196 consent gate, so a skipped send makes no code.
It clones the template into one new `WC_Coupon`: discount type, amount,
individual use, products and exclusions, categories and exclusions, sale-item
exclusion, minimum and maximum spend, free shipping, item limit; then a
random 10-character code (upper case and digits, no 0/O/1/I), `usage_limit`
1, `usage_limit_per_user` 1, `email_restrictions` = the shopper's lowercased
address, `date_expires` = 23:59:59 of today + N days in `wp_timezone()`,
capped at the template's own `date_expires`; meta
`_smaily_connect_generated_from` = the template id. The code and its last day
are written into the queue row's `fields` before the post
(`EventQueue::update_payload()`), so a retry finds them and makes no second
coupon. They ride the address as `<trigger>_coupon_code` /
`<trigger>_coupon_expires_at` (`Y-m-d`, the last valid day in the store
timezone) beside the `*_automation_at` markers. A template's last valid day
is the day BEFORE its WooCommerce expiry date, which means 00:00 of that day.
**Template filter:** a published `shop_coupon` whose stored `discount_type`
is one of WooCommerce's own three (`percent`, `fixed_cart`, `fixed_product`),
not expired, without the generated-from meta; the picker lists at most 200.
Read from the post and its meta, not through `WC_Coupon`: WooCommerce reads a
type it does not know as `fixed_cart`, so another plugin's gift-card or
store-credit coupon would clone into a plain cart discount.
**No code:** a template that is unpicked, deleted, trashed, unpublished,
expired, of another type, or that WooCommerce refuses to copy (any
`set_props()` error — never a code without its email restriction) sends the
email WITHOUT a code; the reason is the stored exchange's `note` ("Sent
without a discount code: …", in the Event Log Details, kept through an Art 17
redaction). The row stays `sent`, not skipped. A retry checks again (no
reason is stored in the payload, unlike Magento's `discount_notice`), so a
fixed template gives a retried send its code.
**Expiry enforcement:** none of our own. WooCommerce refuses an expired
coupon (`WC_Discounts::validate_coupon_expiry_date()`, `time() >
date_expires`), a used one (`validate_coupon_usage_limit()`) and a foreign
email (`validate_coupon_allowed_emails()`) — pinned by the integration suite.
Magento had to add its own check: its platform ignores a coupon's end date.
**Cleanup:** the daily `QueueJanitor` tick deletes the plugin's coupons whose
`date_expires` is more than 30 days past and whose `usage_count` is 0
(`AutomationDiscount::delete_expired_unused()`, at most 10 × 200 a day); a
used code stays. No new Action Scheduler group.
**Not copied:** settings another plugin keeps in its own coupon meta
(`woocommerce_coupon_options_save`) — they can be state as well as settings.
**Accepted limits:** ~~a WordPress personal-data erasure does not delete the
shopper's coupons (the docs site's data list says so); an unused one goes 30
days after its expiry.~~ Superseded by CON-213 (below): the exporter lists
the codes and the eraser deletes or anonymises them.
**Relationships:** CON-198 (Magento, the field names); PRO-1681
(`AutomationMarker`, the sibling contact fields); CON-196 (the gate that runs
first); F3-44 (the exchange note); PRO-4095 (the day-count validation shape).

**Addendum CON-214 (2026-10-23) — a code only for exactly the shopper's
address.** WooCommerce cannot hold or match a non-ASCII address:
`WC_Coupon::set_email_restrictions()` runs every allowed email through
`sanitize_email()`, which drops non-ASCII letters (`jäne@example.test` →
`jne@example.test`, someone else's address) and can leave nothing (an empty
list = no restriction), and `WC_Discounts::validate_coupon_allowed_emails()`
sanitises the buyer's addresses the same way (WooCommerce 10.7). Its checkout
and `set_billing_email()` refuse such an address through `is_email()`, so a
code restricted to the exact non-ASCII address could never be used either. So
`create()` checks what WooCommerce stored before the save
(`AutomationDiscount::restricts_to_exactly()`): the allowed emails must be
exactly the lowercased address, alone, with no `*` (WooCommerce reads `*` as
a wildcard). Otherwise no code is made, the email goes without one, and the
note reads "Sent without a discount code: WooCommerce cannot restrict a code
to exactly this email address." The guard is generic — any rewrite of the
address stops the code, not only a non-ASCII one. CON-213's erasure needs no
change: every code that now exists holds the address in the form the eraser
matches.

**Addendum — the 3.20.0 audit's M1 and M2 (2026-10-23, Erkki's decision).**
*M1, one working code per shopper and automation.* Before, every email made a
new code with no limit per address: a guest who ticked the newsletter box at
every checkout got a new welcome code after every order, and every cart
reminder made a new one. Now `issue()` first looks for the address's code
that the SAME automation made from the SAME template and that still works —
published, `usage_count` 0, `date_expires` in the future, allowed emails
exactly the address (`AutomationDiscount::unused_code()`, over
`codes_for_address()`, so the address matches as CON-213 matches it: any
letter case, accents count). When one exists, the email carries that code
and its own last day again (read back from its `date_expires`; a day count
changed since then does not move it) and no coupon is made; with several,
the newest. A used, expired or trashed code does not count: the next email
makes a new one. Every code now records its automation in coupon meta
`_smaily_connect_trigger` (`META_TRIGGER`). A code made before this change
has none and is never sent again — the simplest rule, and those codes expire
within their `valid_days`. The template must match too, so a merchant who
picks another coupon gets the new discount into the next email instead of
the old one. The retry rule is unchanged (a retried row posts the code stored
in its payload), and the Event Log shows the code that went out in the row's
sent payload, a reused one included. A template that cannot give a code
still sends the email without one, before any reuse is looked for.
*M2, the brand restriction is copied.* WooCommerce's Brands (core since 9.6)
keep a coupon's "Brands" / "Exclude brands" restriction in coupon meta
`product_brands` / `exclude_product_brands` (arrays of `product_brand` term
ids), read by `WC_Brands_Coupons` through the `woocommerce_coupon_is_valid`
and `woocommerce_coupon_is_valid_for_product` filters (WooCommerce 10.7) — not
`WC_Coupon` props, so `get_data()` left them out and a "brand X only"
template gave codes valid for any product. `create()` now copies both keys
from the template's meta (`CLONED_META`) when they hold a non-empty list; a
store without them (WooCommerce before 9.6, or a coupon without a brand
restriction) gets codes exactly as before. This is WooCommerce's own
configuration, so the "Not copied" rule above (another plugin's coupon meta)
still stands.

### CON-213 — The personal-data export and erasure cover the plugin's discount codes (2026-10-23)

**Context:** CON-199 makes one WooCommerce coupon per discount code sent, its
allowed emails (`customer_email` meta) = the shopper's lowercased address;
WooCommerce adds the buyer to the coupon's `_used_by` meta when an order uses
it (a guest's billing address, lowercased). WordPress's exporter and eraser
read no coupon, so an erased shopper's address stayed in the store's coupons.
Approved by Erkki (2026-10-23).
**Decision:** `AutomationDiscount::codes_for_address()` finds the plugin's
codes for an address — any post status, only coupons with
`_smaily_connect_generated_from`, the address matched in `customer_email` by
`AddressMatch::json_string()` over `LOWER( meta_value )` (the serialized
array holds it as a quoted string; binary LIKE, so letter case does not
matter and an accent does, PRO-3986/PRO-3993) and checked again entry by
entry in PHP. The exporter (page 1) lists each as "Discount codes": code,
created and expiry time (store time), used yes/no. The eraser (page 1)
deletes an unused code (`usage_count` 0) and keeps a used one, removing the
address from `_used_by` and from `customer_email` — where WordPress's
anonymised address (`wp_privacy_anonymize_data( 'email' )`,
`deleted@site.invalid`) takes its place when no other address is left.
**Rationale:** a used code is part of an order: the order's coupon line
names it, and the coupon is the store's usage record. An empty allowed list
would let anyone use the code again if the order that used it is cancelled
(WooCommerce then lowers `usage_count`), so the list never ends empty. The
meta is written directly, not through `set_email_restrictions()`, which
throws on an address it rejects and rewrites the others through
`sanitize_email()`. The pass runs again on `wp_privacy_personal_data_erased`
(`GdprHandler::after_erasure()`), next to the Smaily queue's second pass: a
code is made only by a send from that queue, and a send already under way
when the eraser ran can still make one.
**Not covered:** WooCommerce's short-lived checkout holds (`_maybe_used_by_*`
meta) — they expire on their own.
**Relationships:** CON-199; PRO-3986/PRO-3993 (the address match);
PRO-2383 (the Smaily queue the codes ride in).

### CON-219 — Disconnect and uninstall send the §16 disconnect before they delete the key (2026-10-23)

**Context:** CON-51 kept the plugin away from contract §16 because, under
v1.14.0, the store's last connection calling it deleted all of the store's
engine data. Contract v1.18.0 (INT-145) made §16 a disconnect: it revokes only
the calling connection's key, a store left with no active connection is paused
(no recommendations, no writes to Smaily, no engine emails; data and the
Smaily `rec_*` fields kept), and a new setup exchange resumes it. Data is
deleted only when the merchant closes the Smaily account. Without the call the
engine never learned the store had left: the key stayed valid and the engine
kept recommending and sending for a store whose plugin was gone.
**Decision (Erkki, 2026-10-23; supersedes CON-51):** Disconnect
(`RecEngineSettings::disconnect()`, called by `POST /rec-engine/disconnect`)
and `uninstall.php` call §16 through `Client::store_uninstall()` —
endpoints-map key `store_uninstall`, fallback `Client::PATH_STORE_UNINSTALL`
— via `RecEngineSettings::end_engine_connection()`, BEFORE they delete the
stored key. `store_paused` and `connection_removed` both count as done.
- **One short attempt:** the admin waits on it, so it uses the Client's
  single-attempt mode — at most `Client::BROWSE_TIMEOUT_SECONDS` (3 s) for the
  whole request, no redirect, no retry, no Retry-After wait.
- **Never blocks:** a refused key (401/403), an unreachable engine or any
  error is logged (WP_DEBUG only) and swallowed; the key is deleted anyway.
- **Gate:** `is_connected()` with a stored key and base URL — not
  `sending_allowed()`. A refused (suspended) account is still called once:
  §16 does not answer `403 tenant_inactive` for a suspended store, and for a
  deleted one the cost is one `401`.
- **Uninstall** runs without the plugin loaded, so `uninstall.php` loads the
  Composer autoloader and the Cypher class itself, and makes the call before
  its `smly_rec_*` sweep.
- **Merchant text:** the plugin never says the store's data will be deleted;
  the Disconnect confirm now says the engine pauses a store with no other
  connection and keeps its data (the old text said engine campaigns go on).
**Rationale:** the premise of CON-51 (a deletion that cannot be undone) is
gone; what remains is a reversible pause, and telling the engine stops it from
serving a store that left.
**Alternatives:** keep not calling it — rejected: the contract asks connectors
to call it, and the engine otherwise keeps working on an abandoned store with
a live key.
**Relationships:** CON-51 (superseded), contract §16 (v1.18.0), PRO-1337
(uninstall sweeps the connection), PRO-1893 (`sending_allowed()`), PRO-3620
(the single-attempt mode). Pinned by `tests/Unit/Settings/
RecEngineDisconnectTest.php` and `tests/Integration/RecEngineDisconnectTest.php`
(the mock's §16 route).

### CON-250 — The store's server sets the email-click cookies through `POST /land` (2026-10-29)

**Context:** behind a full-page cache a landing from a Smaily email never runs
PHP, so `LandingCapture` is blind and the storefront scripts (`sc-landing.js`,
`sc-runtime.js`, both through `public/js/lib/attribution.ts`) wrote the
visitor-token, rec id and context cookies from JavaScript. Safari keeps a
cookie page JavaScript sets for 7 days at most (24 hours after a link with
tracking parameters), so the 365-day visitor token was gone by the next visit:
later visits, guest orders and the Recommendations block no longer knew the
shopper, and the 30-day rec id and context were cut short the same way.
**Decision (Erkki, 2026-10-29):** the scripts post the checked click values
to a store route, `POST /wp-json/smaily-connect/v1/land`
(`REST\LandEndpoint`), which sets the cookies with `Set-Cookie`; a script
writes the cookies itself only when the request fails (non-2xx or network
error), or when its boot blob carries no `landUrl`. Magento parity: the
extension's `smaily/attribution/land` (connect-magento PR #205).
- **One implementation:** the route calls `LandingCapture::store()` — the
  same `resolve()` rules (UUID rec id, the engine's `vt_` token only, the
  context cookie rule), cookie names, lifetimes and attributes, and the same
  gates (connection, the `smaily_connect_capture_attribution` switch) as the
  landing request. The scripts post under the link's default field names
  (`smaily_rec`/`smaily_vt`/`smaily_ctx`), whatever the engine config calls
  the URL params; the route reads the form body only.
- **Guards:** 404 when not connected; a per-address limit
  (`RequestThrottle`, `REMOTE_ADDR` only, 30 a minute — Magento's figure);
  403 and no cookie unless `Sec-Fetch-Site` is `same-origin` — a page
  elsewhere must not plant a visitor token, and a request with no such header
  is refused too (the script then writes the cookies itself, as before); 400
  when nothing posted has its shape; 204 on success. Every answer is
  `Cache-Control: no-store, private`.
- **Consent unchanged:** attribution capture stays consent-ungated (F3-46);
  the marketing-consent rule for the visitor token on `/relay`, the login
  merge and `/recommendations` is untouched.
- **`sc-landing.js` boot blob:** `landUrl` is the one addition to its names
  and TTLs; it still carries no `/relay` URL and sends nothing to the engine.
**Rationale:** a `Set-Cookie` cookie keeps its lifetime in every browser, and
the fallback keeps today's behaviour wherever the route cannot answer.
**Alternatives:** keep the JavaScript write — rejected: Safari's cap defeats
the visitor token's purpose. Accept a request without `Sec-Fetch-Site` when
its `Origin` matches the site — not done: the fallback already covers those
browsers, and an exact rule is easier to reason about.
**Relationships:** F3-46 (consent-ungated attribution), PRO-1767 (the two
storefront bundles), PRO-3857 (`vt_` only from a link), PRO-3620
(`REMOTE_ADDR`-only limit), contract v1.9.0 (context cookie rule). Pinned by
`tests/Unit/REST/LandEndpointTest.php`, `tests/Integration/LandEndpointTest.php`
and `public/js/lib/attribution.test.ts`.

### CON-245 — The orders import sends the history window newest first, like the Magento extension (2026-10-29)

**Context:** `OrderBackfillJob` walked every sale order `id > cursor`,
oldest first, with no date limit. Contract v1.20.0 (§1/§2 `config.history`,
§5 history horizon, §25 sender rules) asks a connector to send the last
`start_months` (18) months first, then older orders newest first down to
`horizon_months` (60), and no older order — the engine does not store one.
An oldest-first sender reaches the engine's start part only after its whole
history has arrived.
**Decision (product owner, 2026-10-29: follow the Magento extension, its
`HistoryConfig` + `HistoryImport`):**
- **Window source:** `RecEngine\HistoryConfig::for_new_import()`, read once
  per `start()` — the ping's `config.history` (one attempt, only when
  `sending_allowed()`), else the setup exchange's stored block
  (`RecEngineSettings::config()['history']`), else 18 / 60 / `newest_first`,
  logged (WP_DEBUG). A block whose months are not whole numbers or whose
  start part exceeds the horizon is not used. The ping's block is not stored.
- **Window:** `until` = the start time (UTC) — an order placed later is the
  live sync's; `start_from` / `horizon` = calendar months back from it.
- **Order:** by order date (`table_spec()`'s new `created_col`: HPOS
  `date_created_gmt`, legacy `post_date_gmt`), then id, both descending — the
  start part (`start_from`..`until`), then the background part
  (`horizon`..`until`); the status denylist (F3-42) is unchanged.
  `total_count` = the sale orders inside the window, the same set the walk
  reads.
- **State:** JSON in the existing `cursor_value` column — no schema change:
  `until`, `start_from`, `horizon`, `after` (`date|id` of the last order read)
  and `start_part_queued_to` (the newest `order.upsert` queue row id once the
  start part is read; null before — for the §25 progress report, CON-248).
  A cursor of an earlier version (a bare order id) gets a new window and
  starts from the newest order again; the engine updates an order it has.
- **Shared base:** `AbstractBackfillJob` gains `initial_cursor()` and
  `next_page()` hooks; their defaults are the int id walk, so the catalog and
  customer imports are unchanged.
**Rationale:** the engine can start on the orders it needs most within the
first pages, and the store never reads or sends an order the engine would
skip. Magento parity keeps one rule across connectors.
**Alternatives:** keep oldest first and only cut at the horizon — rejected:
the start part still arrives last. A separate start-part pass with its own
cursor — rejected: newest first is one walk, the start part is its first
segment. New state columns — rejected: the cursor column is opaque by design
(migration 002) and 255 characters hold the state.
**Relationships:** contract v1.20.0 §1, §2, §5, §25; F3-25 (backfill
architecture), F3-42 (status denylist), PRO-3435 (both order storages in CI).
Siblings not built here: CON-246 (customer scope), CON-247 (imports on
connect), CON-248 (§25 progress), CON-236 (pace). Pinned by
`tests/Unit/Smaily/RecEngine/HistoryConfigTest.php`,
`tests/Unit/Smaily/RecEngine/Backfill/OrderBackfillJobTest.php` and
`tests/Integration/RecEngineOrderBackfillTest.php` (the mock's ping window).

### CON-218 — A pushed workflow is used only on the Smaily account the engine names, in the default language (2026-10-29)

**Context:** contract v1.18.0 §23 (INT-146) gives a `smaily_workflow_id` to
every email the plugin starts, the order and shipping confirmations included
(`sent_through: "transactional"`), and names the Smaily account that holds it
(`smaily_subdomain`). The rule: use the id only when that account is the one
the plugin sends the email from, else keep the current workflow. Until now the
plugin followed the CON-173 interim rule (3.19.0 audit M1): a pushed id only
on the `default` account in the store's default language, and no id kept for
a transactional item (audit L3). The engine does not push and does not serve
`smaily_subdomain` yet; this must ship before it does.
**Decision:** **supersedes the CON-173 interim rule's account condition and
the L3 restriction; its default-language condition stays.**
- `EmailDesignWorkflows::remember()` keeps, per email key, the workflow id
  together with the account the engine names (`{workflow_id, subdomain}` in
  `smly_rec_email_workflows`), for `kind` `plugin`/`transactional` and
  `sent_through` `workflow`/`transactional`. An id with no account — null,
  missing, empty, or not a §23 subdomain (letters, digits, `-`, ≤ 64) after
  trimming and lower-casing — is not kept: it fits no account. An entry stored
  before this change (a bare number) reads as "no account".
- `Multilingual\Router::resolve_workflow()` — still the one chokepoint for all
  six emails (AutomationRouter; TransactionalGate for the follow-up and both
  confirmations) — takes the pushed id only when the mapped row's account
  (`Credentials::get( account_key )->subdomain`) is the named account AND the
  row is the store's default language (`Router::is_default_language()`: the
  `language='default'` row, or the row whose language is the active
  detector's `get_default_language()`; a fallback to that row counts). The
  credentials are read only when the email has a pushed id with an account.
  Account and language stay the mapped ones; no mapped workflow → still no
  send.
- **Comparison:** trimmed and case-insensitive (§21/§23: "case does not
  matter"). The plugin had no subdomain normaliser to reuse; the stored
  credentials hold a bare subdomain (the Smaily client builds
  `https://{subdomain}.sendsmaily.net` from it), so nothing else is stripped.
- **The language condition stays (Erkki, 2026-10-29).** §23's rule names
  only the account, but the engine pushes ONE design per email and does not
  say that it covers every language — it may be written in one. So a Mode B
  store's other languages on the named account keep their mapped workflows,
  and in Mode A only the default language's account takes the id, when it is
  the named account. **The language question stays open** pending INT-146
  (the orchestrator asks the engine whether a pushed design covers every
  language); widen `Router::is_default_language()` when it answers.
**Rationale:** the account is what made the interim rule's account half
necessary (workflow ids are numbered per account); now the engine names it,
so the plugin uses the id where it is valid — transactional account included
— and nowhere else. The language half guards a different risk (a one-language
design sent to shoppers of another language) that the contract does not yet
answer. Keeping both checks in the router keeps one rule for every send path.
**Alternatives:** the account as the whole rule, as §23 states it — not
taken (Erkki, 2026-10-29): it would send one design to every language of a
Mode B store before the engine confirms the design covers them. Store an id
without an account and decide at send time — not taken: it can never pass
the check.
**Behaviour today:** none changes. The engine serves null ids and no
`smaily_subdomain`, so no id is kept.
**Relationships:** supersedes the account half of CON-173's interim rule and the 3.19.0 audit M1/L3
fixes (#265); contract §23 (v1.18.0), INT-146. Pinned by
`tests/Unit/Settings/EmailDesignWorkflowsTest.php`,
`tests/Unit/Multilingual/RouterTest.php` and
`tests/Integration/EmailDesignsTest.php` (the mock serves `smaily_subdomain`).

### CON-228 — "Open Campaign Intelligence" opens the console through a one-time §24 link, asked for per click (2026-10-30)

**Context:** a shop admin had no direct way from the plugin into the store's
Campaign Intelligence console: the person had to know the console address and
sign in with an email link. Contract v1.19.0 §24 (INT-180) gives a one-time
console sign-in: the shop backend calls `POST /api/v1/console/entry` with the
connection's API key and the signed-in admin's email, and the engine answers
`{url, expires_at}` — a link valid 5 minutes, the grant in the URL fragment.
The engine's console page decides who gets in: only an existing console user
whose access is this store only is signed in; anyone else sees the sign-in
page or "ask the store owner to invite you". The engine has §24 switched off
until it announces it, so today every call answers `404`.
**Decision:** the Settings engine connection card (Step 4's connected view in
Settings only, not the wizard) has an "Open Campaign Intelligence" button
(`admin/src/components/steps/OpenConsoleButton.tsx`) while `is_connected()`;
the page itself needs `manage_options`. The click opens a blank tab in the
click handler (pop-up blockers allow it), sets `opener = null`, and calls the
admin-only `POST /smaily-connect/v1/rec-engine/console-entry`
(`REST\ConsoleEntryEndpoint`), then sends the tab to the link; on a failure it
closes the tab and shows the message on the card.
- **The route** checks a signed-in user, a valid `wp_rest` nonce in
  `X-WP-Nonce` (checked in the route itself, not left to cookie auth alone)
  and `manage_options`, answers POST only, and calls the engine only when
  `sending_allowed()`. It sends the CURRENT WP user's own email — the browser
  sends nothing — through `Client::console_entry()` (endpoints-map key
  `console_entry`, fallback `Client::PATH_CONSOLE_ENTRY`).
- **One call per click:** `console_entry()` uses the Client's single-attempt
  mode (3 s for the whole request, no redirect, no retry, no Retry-After wait),
  as §16 disconnect does — the admin waits on it, and §24 allows 10 calls a
  minute per store.
- **Never kept:** no option, transient, queue row, F3-44 exchange or debug log
  of the link or the email; every answer carries `Cache-Control: no-store,
  private`. The JS keeps the link only long enough to set the tab's address.
- **Engine answers:** `404` → the route answers `404 not_available` with
  `console_url` (the stored engine origin + `/login`), and the button goes away
  for the rest of the page view, with the console address in its place (or
  "not available yet" when no origin is stored); `401` → `502
  api_key_rejected`, and the card names the reconnect path (Disconnect, then a
  new setup link); `403 tenant_inactive` → `403 tenant_inactive` ("This store
  is no longer active in Campaign Intelligence."; Client records the refusal
  centrally, as for every call); `429` → `429 rate_limited` with the engine's
  `Retry-After` seconds, used in the message only
  (`ApiException::retry_after()`, new); anything else → `502
  engine_unavailable`.
**Rationale:** the contract's flow, unchanged: the API key stays on the
server, the CSRF and capability checks are the shop's, and the link is opened
top-level in a new tab and never stored. Hiding the button after a `404`
keeps a switched-off engine from offering a button that cannot work, without
probing the engine on page load (§24 forbids calling it without a click).
**Alternatives:** probe §24 on page load to decide whether to show the button
— rejected: §24 says call it only on a click. Open the console in a modal or
an iframe — out of scope: the console does not run in a frame (INT-180).
Create console users from the plugin — out of scope: the link never creates a
user; store owners invite in the console.
**Relationships:** contract §24 (v1.19.0), CON-219 (the single-attempt mode
for an admin-waited call), CON-173 (the same blank-tab pattern for "Edit
design"), PRO-1893 (`sending_allowed()`, the central `tenant_inactive`
record). Pinned by `tests/Unit/Smaily/RecEngine/ClientConsoleEntryTest.php`,
`tests/Unit/REST/ConsoleEntryEndpointTest.php`,
`tests/Integration/ConsoleEntryTest.php` (the mock's §24 route and its
`console_entry_status` switch) and
`admin/src/components/steps/OpenConsoleButton.test.tsx`.

### CON-246 — Only customers in scope reach the engine; a registered buyer's order sends the buyer (2026-10-30)

**Context:** the customer import (`CustomerBackfillJob`) and the live
customer sync (`CustomerHookHandler`) sent every WordPress user (the F3-20
A-filter), admins and never-bought accounts included. Contract v1.20.0 §4
(data minimisation) says: send the customers the connector's own contact
sync puts into Smaily, plus every customer with an order inside
`config.history.horizon_months`; leave out the rest.
**Decision (product owner, 2026-10-29: the scope applies to the import AND
the live sync; the Magento extension's `EngineCustomerScope` is the model):**
**supersedes F3-20.**
- **One rule, `RecEngine\CustomerScope`:** a registered user is in scope
  when (a) `ContactAudience::should_sync_user()` says yes (the audience the
  contact import and its estimate use — `sync_enabled()` and the mode
  included; the checkout-only mode syncs no accounts, so there only (b)
  applies), or (b) the user has a sale order (status NOT IN
  `non_sale_wc_statuses()`, F3-42 / CC-9) placed at or after `now −
  horizon_months`. No role filter.
- **Import:** the scope is part of the page query and the count — `u.ID IN
  (audience)` OR `u.ID IN (buyers)`, a semi-join against the active order
  table (`OrderBackfillJob::table_spec()`: HPOS `wc_orders.customer_id`,
  legacy `_customer_user` postmeta). `ContactAudience::user_id_sql()` is the
  SQL twin of `should_sync_user()`. The Customers panel's "N customers to
  import" reads the same count (`EnvDetector` `storeTotals.engineCustomers`,
  `CustomerBackfillJob::count_in_scope()`); `storeTotals.customers` stays the
  WordPress user total the contact import step shows.
- **Live sync:** the same rule per user before enqueueing. A user is marked
  seen only when a row is queued, and `added_user_meta` / `updated_user_meta`
  on `user_newsletter` is a trigger, so an opt-in written after
  `user_register` still queues the user.
- **Horizon source:** `HistoryConfig::stored()` — the setup exchange's stored
  `config.history`, else 60 months — never a ping (it runs on hooks and once
  per import batch). The orders import keeps reading the ping at its start
  (CON-245); the two differ only while a ping-only change has not reached the
  stored block.
- **Buyer row:** `OrderHookHandler` queues the registered buyer's
  `customer.upsert` (entity = the WP user id, the `external_id` the builder
  sends) right after it queues the order, gated like the order enqueue
  (`is_connected()`, a sale-state change). Once per order: order meta
  `_smly_rec_buyer_queued` is written the first time. No row when a pending
  `customer.upsert` for that user already waits (`IngestQueue::
  has_pending_for()` — the waiting row is built fresh at send), for a guest,
  or for a user out of scope.
**Rationale:** the contract's rule and data minimisation: an account that
never bought and never subscribed (an admin, a staff login) is no customer
of the store, and the engine cannot use it. The scope in the SQL keeps the
import from reading those accounts at all and keeps the progress total true.
Without the buyer row, an account that was out of scope until its first
order would never reach the engine.
**Alternatives:** a per-row PHP check in the import — rejected: it reads and
counts every account, and the total would not match what is sent. A ping on
every hook for the horizon — rejected: a request per profile save. A buyer
row on every status change — rejected: the brief's "once per order", and the
engine already gets the order. A flush-time scope check — not taken: the
brief puts the check before enqueueing.
**Out of scope:** guests (visitor token), deleting already-sent out-of-scope
customers from the engine, the import sequence on connect (CON-247) and §25
progress (CON-248).
**Relationships:** contract v1.20.0 §4, §25; supersedes F3-20; F3-42 (status
denylist), F3-48 (ContactAudience), PRO-1742 (`sync_enabled()`), CON-245
(HistoryConfig, horizon arithmetic), PRO-3435 (both storages in CI). Pinned
by `tests/Unit/Smaily/RecEngine/CustomerScopeTest.php`,
`tests/Unit/Integrations/WooCommerce/CustomerHookHandlerTest.php`,
`tests/Unit/Integrations/WooCommerce/OrderHookHandlerBuyerTest.php`,
`tests/Unit/Smaily/ContactAudienceTest.php`,
`tests/Integration/RecEngineCustomerBackfillTest.php`,
`tests/Integration/RecEngineCustomersTest.php` and
`tests/Integration/RecEngineOrderBuyerCustomerTest.php`.

### CON-247 — Connecting starts the catalog, customers and orders imports one after another; connected stores start them once after the update (2026-11-02)

**Context:** since PRO-3743 a connection started only the products import;
the customers and orders imports waited for the merchant's "Import now", and
the three could run side by side in any order. The Magento extension
(`Model/Backfill/ImportsOnConnect`) queues all three on connect, and its tick
runs them in that order.
**Decision (product owner, 2026-10-29: follow the Magento extension):**
**supersedes PRO-3743's "customers and orders start only by hand".**
- **Sequence:** `RecEngine\Backfill\ImportsOnConnect` stores the import
  types still to run in `smly_rec_import_sequence` (autoload=false; the
  running part first). A successful setup exchange starts the products import
  through `CatalogImportOnConnect` (delay and Hold back unchanged) and stores
  `products, customers, orders`. Each part starts when the one before it has
  ended, its first batch `NEXT_PART_DELAY` (5 s) out. The orders part keeps
  CON-245 (`HistoryConfig::for_new_import()`, newest first), the customers
  part CON-246 (`CustomerScope`) — the sequence calls the same `start()` the
  cards call.
- **What moves it:** the backfill tick, when a batch ends its import
  (`Bootstrap::on_backfill_tick` → `advance()`), and a single AS action
  `smly_rec_import_sequence_check` (group `smaily-connect`, already in
  `Deactivation::AS_GROUPS`) every 15 min while a sequence waits — it finds a
  part that stalled (PRO-3886), which no tick reports. The hourly-verified
  recurring-job registration re-arms the check after a reactivation. An
  `add_option()` lock keeps the tick and the check from starting a part twice.
- **A part ends** completed, failed or stalled → the next part starts: a
  failure does not hold back the imports after it, as in Magento (a failed
  job is no longer active; PRO-3927 sets a stalled one aside so the queue
  behind it runs). The failed card shows its failure and its Import now.
  **Cancelled → the sequence ends** (deliberate difference from Magento,
  whose catalog hold-back does not hold back the other two): Hold back
  promises "nothing is sent", so `/backfill/cancel` of any Campaign
  Intelligence import deletes the sequence at once, and `advance()` ends it
  on a cancelled part it meets. A part already running when its turn comes
  (an Import now) is not restarted; the sequence waits for it.
- **Import now** starts that one import and never starts or extends a
  sequence. **Disconnect** deletes the sequence (`RecEngineSettings::
  disconnect()`); a **new connection** replaces it with all three parts (a
  reconnect re-sends the history, as Magento's queues all three again). While
  `sending_allowed()` is false (a refused tenant, PRO-1893) nothing moves and
  no check is re-armed.
- **After the update (one-time):** the first check on a store runs
  `start_after_update()`: when `sending_allowed()` and no sequence is stored,
  it starts the sequence from the first part whose last run is neither
  `completed` nor `cancelled`. **Respect Hold back (Erkki, 2026-11-02):** a
  part the merchant held back or cancelled is left untouched and is not
  "never completed"; when the products import was held back or cancelled,
  nothing starts at all — Hold back ends the whole sequence and its notice
  promises that nothing is sent, so the update must not send it after all. A
  cancelled customers or orders part is skipped and the others run. A
  `failed`, stalled or never-run part counts as never completed and runs
  again. Nothing starts when neither the customers nor the orders part is
  left. `smly_rec_import_sequence_update_checked` is written before anything
  else, so it decides once, whatever the outcome.
  It sends a connected store's history to its tenant without a merchant
  click — accepted by Erkki (2026-10-29); the release notes say it.
**Rationale:** the engine gets the catalog before the orders that reference
it and the customers before their orders, and a merchant no longer has to
know that two more imports exist. The stored list reuses the existing jobs,
cancel and status routes — no new import machinery and no schema change. A
self-re-arming single action, not a recurring one, leaves no action running
on a store with nothing to import (the PRO-2433 residue lesson).
**Alternatives:** start all three at once (rejected: they run side by side,
not in order — the problem this fixes); a recurring check (rejected: an
action every 15 min forever for a one-time job); stop the sequence on a
failure (rejected: Magento runs the next import); let a cancel continue the
sequence as in Magento (rejected: it breaks Hold back's "nothing is sent").
**Out of scope:** the pace of each import (CON-236), §25 progress reporting
(CON-248); showing "waits for the previous import" on a card.
**Relationships:** supersedes part of PRO-3743; CON-245, CON-246, PRO-3886 /
PRO-3890 (stall and failure), PRO-1893 (`sending_allowed()`), PRO-2433 /
PRO-2437 (AS groups, hourly registration). Pinned by
`tests/Unit/Smaily/RecEngine/Backfill/ImportsOnConnectTest.php`,
`tests/Unit/REST/BackfillEndpointTest.php`,
`tests/Unit/Settings/RecEngineDisconnectTest.php` and
`tests/Integration/RecEngineImportsOnConnectTest.php`.

### CON-255 — An automation card that is off shows only its switch; its values are hidden, not cleared (2026-11-02)

**Context:** an automation card that was switched off still showed its
workflow table (only dimmed), "Edit design", its own settings and the
"Send a discount code" block — and the discount block sat above the
workflow, ungated by the automation. A merchant could switch a discount on
for an automation that sends nothing, and the server made a code whenever
the discount's own switch was on (`AutomationDiscount::issue()` read no
automation flag). The Shopify app and the Magento extension already hide an
off card's controls and put the discount block last.
**Decision (product owner, 2026-11-02: turning an automation off KEEPS its
workflows and discount setting; on again brings them back):**
- **Every automation card** — welcome, first order, abandoned cart, the
  three transactional cards and each Campaign Intelligence engine card —
  shows only its title, description, status pill and switch while it is
  off. Nothing below the switch is rendered.
- **On, in this order:** the workflow (per-language table or one menu),
  "Edit design", the automation's own settings (abandoned-cart cutoff,
  transactional status line, statuses and delay; engine cooldown and test
  mode), and the discount code block last (store-run cards only).
  `AutomationSection` takes the settings as `extras` and the discount as
  `discount`. An engine card shows its recipe (what the Smaily workflow
  must contain) first, right before its workflow.
- **Hide, not clear.** The inputs unmount; the values live in the reducer
  state (`automationMappings`, `automationDiscounts`, the cutoff, the
  transactional statuses and delay, `engineAutomations.rows`), and both
  saves build their payload from that state — the WooCommerce tab POST and
  the engine PUT of every row — never from the DOM. No reducer action runs
  on a switch-off. So nothing hidden is lost, and on again shows it as it
  was.
- **The discount switch is reachable only on an automation that is on:**
  `DiscountCodeSetting` also renders nothing itself while its automation is
  off, wherever it is placed.
- **Server gate:** `AutomationDiscount::issue()` makes no code (and stores
  no note) while the automation is off, read through the switch the
  automation's own sending reads — `HookHandler::automation_enabled()`
  (`smly_plus_welcome_enabled` / `smly_plus_first_order_enabled`) and
  `Options::abandoned_cart_status()['enabled']`. A row queued before the
  switch-off still goes, without a code; the saved discount setting stays.
- **One exception:** an engine card with a field to fix (a local or engine
  validation issue) stays open while off, because the save then says "Fix
  the highlighted fields" and the field must be visible.
**Why it differs from Shopify:** Shopify keeps an engine card's controls
mounted under `display:none`, because its save reads the full row from the
form. Here the engine slice in the reducer holds the full row and the PUT is
built from it, so unmounting loses nothing and a plain conditional render
is enough; the store-run and transactional cards save from state too.
**Alternatives:** clear the workflow and discount on switch-off — rejected
by the product owner (a merchant pausing an automation must not lose its
setup). Keep the dimmed table — rejected: it reads as configured and the
discount block stayed reachable. Gate only in the UI — rejected: a stored
`enabled` discount on an off automation must still make no code.
**Accepted limit:** a hidden discount day count or follow-up delay out of
range still refuses the WooCommerce tab save with its existing message
(PRO-4095 pattern) while its automation is off; the merchant switches the
automation on to see and fix it.
**Relationships:** CON-199 (the discount code), CON-173 ("Edit design"),
PRO-4095 (follow-up settings), T2.2 / F3-51 / F3-52 (engine slice and save).
Pinned by `AutomationSection.test.tsx`, `DiscountCodeSetting.test.tsx`,
`EngineAutomationsSection.test.tsx`, `TransactionalTriggersSection.test.tsx`,
`Step3WooCommerce.cardDisclosure.test.tsx`,
`Step3WooCommerce.emailDesigns.test.tsx`,
`tests/Unit/Integrations/WooCommerce/AutomationDiscountTest.php` and
`tests/Integration/AutomationDiscountCodeTest.php`.

### CON-248 — The plugin reports the history import's progress (§25) and counts the rows the engine accepted, in a new column (2026-11-02)

**Context:** contract v1.20.0 §25 asks the connector to report `started`,
`start_part_complete` and `complete`, with counts per entity, at each phase
change and at most every 5 minutes in between. The plugin reported nothing,
and the import cards counted rows walked (`processed_count`) or every `sent`
queue row of the run's event types since it started — live sync rows and
orders the engine skipped as older than the horizon included. The import's
rows drain through the same queue and flushers as the live sync's, so
neither number is "rows of this import the engine accepted".
**Decision (product owner, 2026-10-29: store the accepted counts in a new
column, as the Magento extension does; the migration is approved):**
- **Schema — migration 013** (`013-add-backfill-sent-count.sql`, schema
  version 13): `smly_plus_backfill_job.sent_count INT UNSIGNED DEFAULT NULL`.
  `start()` sets it to 0; NULL is a run from before the column, which
  reports `processed_count` instead (Magento parity). The contacts import
  never writes it. dbDelta adds the column only when missing (idempotent);
  the table holds no order data, so the step is the same on HPOS and legacy.
- **Counting — no second column:** an import marks every row it queues in
  the payload, `{import: <job type>, run: <started_at>}`
  (`Backfill\ImportRows`, through `AbstractBackfillJob::import_payload()`).
  Upsert rows are built fresh at send and never read their payload; a
  catalog removal keeps its `object` beside the mark. `AbstractD6Flusher`
  adds each accepted marked row to its run's `sent_count`
  (`UPDATE … SET sent_count = sent_count + N WHERE job_type, started_at`):
  not a D6 `errors[]` row, not a §5 `skipped_orders[]` index, not a
  terminal skip. A row retried later counts when it goes through, whichever
  flush sends it; a row of an earlier run matches no run. Magento tags its
  queue rows with a `job_id` column; here the mark rides the payload so the
  approved change stays one column.
- **Import ids:** one history import = one `import_id`
  (`woo-<UTC YYYYMMDDTHHMMSSZ>-<6 hex>`, no personal data). The CON-247
  connect sequence begins ONE before its first part starts (its first report
  waits for the hold-back window); the one-time after-update sequence begins
  one when it includes the orders part. **Import now on the Orders card
  begins a new one** (§25 rule 5, "send history again"); Import now on the
  Products or Customers card does not — it sends no order history, and a
  new id would wait at `started` for orders that never come (Magento: only
  a new orders job begins a history import). The import's orders part is
  the orders run that started at or after the import began; its window
  (CON-245's cursor) is the import's window.
- **Phases** (`Backfill\HistoryProgress`, state in option
  `smly_rec_history_import`, autoload=false): `started` until the orders
  part has begun and its start part is in; `start_part_complete` once no
  order row up to the cursor's `start_part_queued_to` waits, the latest
  catalog and customers imports are not running and none of their rows
  queued before they ended waits (a row refused for good, or a failed
  import, does not hold it back — CON-247); `complete` once the orders run
  completed and none of its rows waits. Reached phases stay reached.
- **Body:** exactly §25's fields. `catalog.expected` is null: the products
  total counts parent products, the engine gets one row per variation, and
  no cheap count matches (§25: omit when too expensive). `customers.expected`
  is the in-scope total (CON-246); `orders.expected` the window's sale
  orders; `orders.oldest_sent_at` the date of the last order read;
  `buyers.expected` = `COUNT(DISTINCT billing email)` of the orders in the
  window that are completed or processing (the sale orders less cancelled
  and refunded — guests count, as in Magento); `horizon_start` the window's
  horizon date. No `platform_oldest_available` (WooCommerce holds every
  order).
- **Delivery:** its own AS action `smly_rec_history_progress`, new group
  `smaily-rec-history-progress` (in `Deactivation::AS_GROUPS`), a single
  action that re-arms itself every 60 s while the import is in progress; a
  phase change goes out at once, the counts at most every 300 s; a failed
  call is logged (error code only) and tried again 300 s later.
  `Client::history_progress()` is one attempt in the single-attempt mode
  (3 s, no redirect, no retry, no Retry-After wait), so a report never
  holds up the import's batches. Gated on `sending_allowed()`. The import
  ends (no reports, no checks) once `complete` is in, when its orders run
  was cancelled, failed or stalled, or when its orders part never began and
  no sequence waits for it (Hold back still sends nothing). The
  hourly-verified registration re-arms the check after a reactivation;
  disconnect deletes the state.
- **Orders card:** while a history import's orders run runs, the status
  route returns `history {part, sent, expected, percent, start_months,
  horizon_months}` and the card shows one bar for the part being sent —
  "Sending the orders of the last 18 months first…", then "The last 18
  months are in: … back to 60 months, follow in the background…" (Magento's
  wording). Every Campaign Intelligence card's `sent` reads `sent_count`
  when the run has one.
**Rationale:** the engine's onboarding step "History imported" and its
console read §25; counts of accepted rows keep the engine's numbers and the
card's honest. The payload mark keeps the count exact across retries without
widening the approved schema change.
**Alternatives:** a `job_id` column on the queue (Magento) — not taken: a
second schema change beyond the approved one. Count in memory per batch —
rejected: a row deferred to a retry would never count. A report inside the
backfill tick — rejected: a slow engine would hold the import. A new
import id on every Import now — rejected (see above).
**Out of scope:** import speed (CON-236).
**Relationships:** contract v1.20.0 §5, §25; CON-245 (window, cursor,
`start_part_queued_to`), CON-246 (customer scope), CON-247 (sequence),
PRO-1893 (`sending_allowed()`), PRO-2433 (AS groups), CON-219 / CON-228
(single-attempt mode). Pinned by
`tests/Unit/Smaily/RecEngine/Backfill/HistoryProgressTest.php`,
`tests/Unit/Smaily/RecEngine/Backfill/ImportsOnConnectTest.php`,
`tests/Unit/Smaily/RecEngine/Backfill/AbstractBackfillJobTest.php`,
`tests/Unit/Smaily/RecEngine/OrderFlusherTest.php`,
`tests/Unit/Smaily/RecEngine/ClientHistoryProgressTest.php`,
`tests/Unit/REST/BackfillEndpointTest.php`,
`admin/src/components/BackfillPanel.test.tsx`,
`tests/Integration/RecEngineHistoryProgressTest.php` (the mock's §25 route)
and `tests/Integration/SchemaMigrationTest.php`.

### CON-236 — A history import run sends at five requests a second for up to 40 seconds, and stops on a 429 (2026-11-02)

**Context:** a Products / Customers / Orders import sent one batch (100
rows, 50 orders) per Action Scheduler tick, and the next tick started 30 s
after the previous one ended: about two requests a minute. A store with
80,000 orders waited 13+ hours for its history. Contract §25 sender rule 11
asks for more than one order request a minute and says the engine accepts
100 requests a second; it names no target pace below that ceiling. The
Magento extension did the same change in CON-232 (`IngestPace`: 5 a second,
40 s budget, 2,000-row import backlog).
**Decision (Erkki, 2026-10-29: 5 requests a second, a 40-second budget, a
2,000-row backlog guard, stop on 429 and honour the engine's wait):**
- **One run per tick.** `Bootstrap::on_backfill_tick()` calls
  `AbstractBackfillJob::process_run()` for a Campaign Intelligence import
  (the contact import keeps its one batch a tick). A run repeats
  `process_batch()`'s batch — read the page, queue it, drain it inline —
  until the import ends, the budget is spent, a request fails as a whole,
  sending is not allowed (PRO-1893), the batch read nothing, or the backlog
  guard stops it. Each batch re-reads the job row, so a cancel, a failure or
  Hold back stops the run at the next page (PRO-3821, PRO-3890).
- **The pace is one setting:** `Backfill\ImportPace::REQUESTS_PER_SECOND` = 5.
  Every import request waits its turn (`await_turn()` in
  `AbstractD6Flusher::flush()`, only when a request is really sent), one
  request at a time. A contract target pace changes this one number.
- **Budget:** a request starts only while `RUN_BUDGET_SECONDS` = 40 lasts
  (`may_send()`, checked before every drain pass); a page the budget cuts
  short keeps its rows queued for the next run or the recurring flusher.
- **429:** the run stops; the next tick is scheduled after the engine's wait
  — the body's `retry_after_seconds` (contract §2: the engine sends no
  `Retry-After` header today), else the `Retry-After` header, else 60 s (the
  row back-off's first step), capped at 3,600 s. `Client` now reads the body
  field first for its in-request wait and for `ApiException::retry_after()`.
  The throttled rows are parked for at least the engine's wait. A 429 on
  the LAST page still ends the walk (the import reads `completed`, as
  before CON-236); its parked rows go out with the recurring flusher.
- **Any other whole-request failure** (5xx, network, timeout, a whole-batch
  4xx) also ends the run, with the usual 30 s gap — a failing engine gets no
  more import requests a minute than before. Per-item D6 errors do not stop
  a run.
- **Time arithmetic (AC 4):** an import request is ONE attempt of at most
  `REQUEST_TIMEOUT_SECONDS` = 10 s (`Bootstrap::import_rec_client()`; the
  imports get their own flusher instances, the live flushers keep their
  2-attempt, 15 s client). A request starts at the latest at 40 s and ends by
  50 s; the build of that last batch adds a few seconds. Action Scheduler
  sets PHP's limit to its 30 s runner limit, so the run raises it to
  `RUN_TIME_LIMIT_SECONDS` = 90 at its start where the host allows (never
  when it is 0, e.g. WP-CLI) — `set_time_limit()` also restarts PHP's count.
  On Linux the limit counts CPU time only; the waits do not count.
- **Backlog guard (AC 3):** before each page the run counts the rows of the
  import's own event types still `pending` in the ingest queue — due now or
  parked for a retry (`AbstractD6Flusher::backlog()`,
  `IngestQueue::pending_count()`). At `BACKLOG_ROWS` = 2,000 or more it reads
  no further page and ends the run (next run in 30 s). It guards two things:
  an import never piles up rows the engine does not take (an outage, a
  throttled engine — the rows wait for their retries instead of growing),
  and a live row of the same kind waits behind at most 2,000 rows (20 to 40
  requests, under 10 s at the pace). While the engine takes the rows the
  queue holds one page, so the guard does not slow a healthy import.
- **Live events (AC 3):** the run's drain reads the queue oldest first
  (PRO-3897), so a live row of the import's kind — a new order during the
  orders import — goes out in the same run, behind at most the page being
  sent. Other kinds keep their own flush actions; nothing locks the queue,
  and one run holds an Action Scheduler runner for at most ~50 s.
- **Stall detection (PRO-3886) is unchanged:** `as_has_scheduled_action()`
  counts the running tick, and every unfinished run schedules the next one.
**Measurement (AC 5, the legacy walk of CON-245):** the orders import's page
query on `wp_posts` (newest first by `post_date_gmt`, then id), the real SQL
on WordPress's real `wp_posts` schema in a throwaway MariaDB 12.3 container
(orders spread over 60 months, 5 % non-sale, plus a third as many other
posts): **50,000 orders — 73 ms a page on average (p95 118 ms), 951 pages,
70 s of query time; 100,000 orders — 105 ms a page (p95 216 ms, max 748 ms),
1,901 pages, 200 s.** The plan is a range on `type_status_date` (or
`type_status_author`) plus a filesort of every order in the window on every
page: WordPress indexes `post_date`, not `post_date_gmt`. An index on
`(post_type, post_date_gmt, ID)` takes a page to about 1 ms (100,000) / 4 ms
(50,000). It is not added: a new index on a core WordPress table is a schema
change, a one-way door for Erkki. Without it a large legacy store's orders
import runs below the pace (each page adds its query time) — still minutes
of run time instead of hours. `bin/measure-order-walk.php` measures the same
on a wp-env site (seeds by SQL, sends nothing, deletes what it seeded).
**Update (CON-259, 2026-11-02):** Erkki approved the index; a legacy-storage
store now gets it in a background action (`DB\LegacyOrderDateIndex`) — see
the CON-259 entry.
**Rationale:** Magento parity (one pace for every connector, INT-185); an
80,000-order history takes about 1,600 order requests, which at the pace is a
few minutes of run time instead of 13+ hours.
**Alternatives:** keep one batch a tick and shorten the gap — rejected: AS
ticks cost a scheduler round each and still cap the pace far below the
engine's. A budget of 50 s — rejected: with a 10 s request it reaches 60 s.
Retry a 429 inside the run — rejected: the engine asked to slow down; the
next run after its wait is the honest answer.
**Relationships:** contract §2 (Rate limiting, 429 body), §25 sender rules
10–11; CON-232 (Magento); CON-245 (newest-first walk), CON-247 (sequence),
CON-248 (§25 progress — unchanged, its own action), PRO-3886 (stall),
PRO-1893 (`sending_allowed()`), PRO-3817 (Retry-After cap), F3-37 (the
abandoned-cart backlog guard — a different guard). Pinned by
`tests/Unit/Smaily/RecEngine/Backfill/ImportPaceTest.php`,
`tests/Unit/Smaily/RecEngine/Backfill/AbstractBackfillJobTest.php` (fake
clock), `tests/Unit/Smaily/RecEngine/CustomerFlusherTest.php`,
`tests/Unit/Smaily/RecEngine/ClientRetryAfterCapTest.php` and
`tests/Integration/RecEngineImportPaceTest.php` (the mock's
`ingest_throttle` switch).

### CON-251 — A consenting customer gets a store visitor token at login, and it stays after logout (2026-11-02)

**Context:** the login merge (`IdentityHookHandler`, F3-27) sent a visitor
token the browser already had, but never created one. A customer who only
logged in — no guest order (PRO-3845), no Smaily email click — had no token,
so after logout the Recommendations block could not ask for their
recommendations: the browser was a stranger. Contract v1.22.0 §7 (engine
`d5cd2a6`, INT-194) adds "Store-created token at login": the store may create
a `vs_` token at login for a shopper with marketing consent and send it in
the merge; the engine binds it like an order's token, and each merge that
carries a token renews its 14 months. The merge also skipped a login on an
anon session it had already merged, even with a token, so a token was not
renewed at later logins.
**Decision:** (1) At `wp_login`, when the browser has no visitor token in
either shape, the shopper gave a marketing yes (`MarketingConsent::given()`,
fail-closed), the request is not cron or WP-CLI, sending is allowed and the
profiling gate passes, the handler creates a token through
`LandingCapture::issue_visitor_token()` — the existing issuer and format
(`vs_` + 22 `[A-Za-z0-9]`), a server `Set-Cookie` under the engine config's
`tracking_cookie_name` and `cookie_ttl_days` — and sends it on
`smaily_visitor_token`. `wp_login` fires before the response, so the cookie
can be set; when the headers are already sent no token is created. A token
the browser already has is never replaced (`vt_` or `vs_`); a cookie outside
both shapes is replaced, as at checkout. (2) Every login that carries a
token calls the merge, once: an anon session already merged is left out of
the body, and a login with neither a new session nor a token makes no call.
No merge per request. (3) Without consent nothing changes: no token is
created and a `vs_` token is not sent (PRO-3860); a `vt_` token is sent
ungated (F3-46). (4) Logout does not clear the cookie — nothing in the
plugin listens on `wp_logout`.
**Keep the token after logout (Erkki, 2026-11-02).** The point of the token
is that the browser stays recognised after logout, so the Recommendations
block can show the customer's recommendations to a logged-out visit (§15
asks by the token when there is no account cookie). **Shared-browser
trade-off, accepted:** on a shared computer the next person sees the
previous customer's recommended products. Only product cards are shown —
the token is opaque and the §15 answer has no name, email or other personal
data — and §15's rule that a logged-in shopper's customer id wins over the
token means the next person's own login shows their own recommendations. A
second customer who logs in on that browser keeps the first customer's
token (the contract's keep-the-cookie rule); the engine does not move a
token bound to another customer, so that merge binds nothing by the token.
**Alternatives:** clear the token at logout — rejected: the browser would be
a stranger again, the problem this Story solves. Replace a token bound to
another customer at login — not possible: the plugin cannot see the
binding, and the contract says to keep the cookie.
**A consenting login renews the cookie (Erkki, 2026-11-02).** When a login
carries an existing token and `MarketingConsent::given()` (fail-closed), the
handler writes the same cookie again through
`LandingCapture::renew_visitor_token()`: the same value, the engine config's
cookie name, and `cookie_ttl_days` counted from now; never in cron or
WP-CLI, never for a contact who objected to profiling, and not when the
headers are already sent (the merge still goes). Without it a
returning customer's 365-day cookie expired on its first date while the
engine kept renewing the token. **A `vt_` cookie is renewed too, but only
with consent:** the merge renews a `vt_` token of the same customer in the
engine as well (§7: "a token (`vs_` or `vt_`) already bound to the same
customer is renewed"; §5 and §15 count every token's lifetime from its
last order or merge), so the browser follows the engine for both shapes.
Sending a `vt_` token stays consent-ungated (F3-46), but a renewal keeps
an identifier in the browser longer than the email click did, which is a
marketing choice — so without consent neither cookie is renewed, and the
`vt_` token is still merged as before.
**Not done:** the Magento extension creates no token at login yet (its
`CustomerLogin` observer sends the cookies it finds).
**Relationships:** F3-27 (the login merge), PRO-3845 (the checkout token,
same issuer), PRO-3857 / PRO-3860 (a `vs_` token only with consent), F3-46
(`vt_` ungated), PRO-3835 (the recommendations route that reads the token),
contract §5, §7, §15. Pinned by
`tests/Unit/Integrations/WooCommerce/IdentityHookHandlerTest.php` and
`tests/Integration/RecEngineLoginVisitorTokenTest.php` (the mock binds a
merged token and answers §15 by it — `visitor_token_bindings`,
`merge_count`). **Superseded in part by CON-268:** the merge described here
is no longer sent in the login request; the login sets the cookie and queues
a background action that sends it.

### CON-259 — A connected legacy-storage store gets one index on the posts table for the orders import, added in the background (2026-11-02)

**Context:** on legacy order storage the orders import (CON-245) reads its
pages from `wp_posts`, newest first by `post_date_gmt`, then `ID`. WordPress
indexes `post_date`, not `post_date_gmt`, so every page sorted every order in
the window: 73 ms a page at 50,000 orders, 105 ms at 100,000 (p95 216 ms), a
filesort each time (CON-236's measurement). An index on
`(post_type, post_date_gmt, ID)` takes a page to about 1–4 ms. A new index on
a core WordPress table is a one-way door; **Erkki approved this schema change
on 2026-11-02.**
**Decision:**
- **The index:** `smaily_connect_order_date` on `{$wpdb->posts}`
  `(post_type, post_date_gmt, ID)` — plugin-prefixed, so uninstall drops ours
  and never another index. `DB\LegacyOrderDateIndex` owns it.
- **Only where it is used (Erkki, 2026-11-02):** a store connected to
  Campaign Intelligence (`RecEngineSettings::is_connected()`), with
  WooCommerce active and NOT on HPOS (`OrderBackfillJob::uses_hpos()`, i.e.
  `OrderUtil::custom_orders_table_usage_is_enabled()`). Erkki's reason: don't
  alter WordPress's core table on a store that never uses the import (an
  email-only store). `is_connected()`, not `sending_allowed()`: adding the
  index sends nothing, and a refused account's rows resume on a new
  connection. A store that is not connected gets nothing scheduled and no
  state written. A store that disconnects keeps the index; uninstall drops it.
- **Never in a request:** `ensure_scheduled()` only schedules ONE single
  Action Scheduler action (`smly_plus_order_date_index`, group
  `smaily-connect-order-date-index`, listed in `Deactivation::AS_GROUPS`).
  Two callers: `Bootstrap::register_action_scheduler_jobs()` (the hourly
  recurring-jobs check, cleared by Activation = the upgrade path), and the
  successful setup exchange, right after it starts the imports
  (`EndpointRegistry`'s connect callback). The ALTER runs in that action —
  never in `admin_init`, never in the upgrade or the connect request
  (PRO-2434's lesson: a long schema step per admin request).
- **Early enough for the import (CON-247):** a connect starts the products
  import held back 3 minutes (`CatalogImportOnConnect::DELAY_SECONDS`), then
  the customers import, and only then the orders import. The hourly check
  alone could land up to an hour after the connect — on a store with a small
  catalogue and customer list the orders import starts within minutes, and a
  large order history could be mostly read by then. So the connect also
  schedules the action at once: Action Scheduler runs it on its next queue
  run (about a minute), inside the 3-minute hold-back, before the orders
  import's first page. If that action fails or is missed, the hourly check
  schedules it again; the import never waits for it.
- **Idempotent:** `SHOW INDEX` first. Our index, or any index whose first two
  columns are `(post_type, post_date_gmt)` (InnoDB appends the primary key),
  counts as present — the state is set to `present` and nothing is added.
- **Online DDL:** `ALTER TABLE … ADD INDEX …, ALGORITHM=INPLACE, LOCK=NONE`
  (reads and writes go on during the build). Only when the server refuses
  that clause (error 1845/1846, or a syntax error from a server that does not
  know it — `is_clause_refused()`) does it try a plain `ADD INDEX`
  (**superseded 2026-11-02 by CON-267, see the update below — there is no
  plain fallback any more**). The session's `lock_wait_timeout` is set to 5 s for the statement and restored
  after: an online ALTER still needs a brief exclusive metadata lock, and with
  the server default (a day in MariaDB, a year in MySQL) one open long
  transaction would make every later query on the posts table queue behind
  the waiting ALTER. With 5 s the attempt fails instead. Database errors are
  suppressed (not printed, not in the PHP log by `$wpdb`) and recorded by the
  class; the run raises PHP's time limit to 900 s where the host allows.
- **Failure:** a failed attempt (permissions, a lock-wait timeout, a host that
  forbids ALTER on core tables) writes a debug-log line and the state
  `smly_plus_order_date_index` (autoload=false) `{status: failed, attempts,
  at, error}`; the error has its quoted parts removed (a denied ALTER names
  the database user and host). It is tried again a day later, **at most 3
  attempts in all**, then never again. An attempt is counted BEFORE the
  ALTER, so a run the host kills (`running` older than an hour) counts as
  failed. The import works exactly as before without the index.
- **HPOS → legacy later:** nothing is recorded for an HPOS store (or one
  without WooCommerce, or one not connected), so a connected store that
  switches to legacy storage gets the index within the hour (the next
  recurring-jobs check). **Legacy → HPOS:**
  the index stays (harmless; the posts table still holds every other post
  type; uninstall drops it).
- **Uninstall drops it, deactivation leaves it.** `uninstall.php` loads the
  class file on its own (it needs only `$wpdb`) and calls
  `LegacyOrderDateIndex::drop()`, which drops `smaily_connect_order_date`
  only when `SHOW INDEX` finds it. The state option goes with the
  `smly_plus_*` sweep.
**Measurement (AC 3):** `EXPLAIN` of the import's real page query on WordPress
7.1's `wp_posts` schema in a throwaway `mariadb:lts` (MariaDB 12.3, the CI
image) — 200, 600, 2,000 and 50,000 orders, and 300 orders among 50,000
other posts: without the index `type_status_date` + "Using filesort" (a full
scan at 200); with it `key = smaily_connect_order_date`, `range`, Extra
"Using where" / "Using index condition; Using where" — **no filesort** in
every case, with or without an `ANALYZE` after the ALTER. The plan is stable,
so `tests/Integration/LegacyOrderDateIndexTest.php` asserts it on CI's legacy
leg (600 seeded orders) and that the page holds the same orders before and
after. The query itself is unchanged. The ALTER took 0.46 s on 266,666 rows
of that table (rows with little content; a real table with post content
takes longer — it reads the whole clustered index).
**HPOS (out of scope, report only):** WooCommerce 10.7's `wc_orders` has
`KEY date_created (date_created_gmt)` (plus `type_status_date (type, status,
date_created_gmt)`, which the `NOT IN` status filter cannot use for the
order). With 50,000 orders the import's HPOS page query reads `date_created`
backwards, Extra "Using where" — no filesort. No change to HPOS tables.
**Rationale:** a large legacy store's orders import ran below the CON-236 pace
because each page's sort cost up to 100+ ms; the index removes that for a
one-time, online, bounded schema change that leaves on uninstall.
**Alternatives:** add it in a migration (Migrator / `dbDelta()`) — rejected:
migrations run inside the upgrade request (`admin_init`), and dbDelta()
would need the whole core `CREATE TABLE` restated. Retry until it succeeds —
rejected: a host that forbids ALTER would retry forever. Add it on every
legacy-storage store, connected or not (the first version of this change) —
rejected by Erkki on 2026-11-02 (see above). Rely on the hourly check alone
after a connect — rejected: it can land after the orders import. Change the query to sort by
`post_date` — rejected: the local date is not monotonic across DST and
timezone changes, CON-245's window is in UTC, and `type_status_date` puts
`post_status` before the date, so the `NOT IN` filter still sorts.
**Relationships:** CON-236 (measurement, `bin/measure-order-walk.php`, which
now prints whether the index is present), CON-245 (the newest-first walk),
PRO-2433 (AS groups cancelled on deactivation), PRO-2434 (no long schema step
per admin request), PRO-2437 (the hourly recurring-jobs check), PRO-3435
(both order storages in CI). Pinned by
`tests/Unit/DB/LegacyOrderDateIndexTest.php` and
`tests/Integration/LegacyOrderDateIndexTest.php`.
**Update 2026-11-02 (CON-267, audit L1):** the plain `ADD INDEX` fallback is
gone (Erkki, 2026-11-02). The 2026-11-02 pre-release audit (L1) found that
the cases which reached it are the ones where the server cannot build the
index without blocking writes — a server that refuses `LOCK=NONE` for the
table (a MyISAM posts table, for example) or one too old to know the clause
(it copies the table) — and on legacy storage `wp_posts` is where orders are
written; `lock_wait_timeout` bounds the wait for the lock, not the build.
Now the only statement is the online one. **A refused clause is a permanent
failure:** `run()` records `{status: failed, attempts, at, error, permanent:
true}` and `due_at()` returns null, so it is never tried again — the refusal
comes from the server's version or the table's engine, so a server that
refuses today refuses tomorrow, and two more attempts would only repeat the
same refusal. Every other failure (a lock-wait timeout, a denied ALTER) keeps
the day-later retry, at most 3 attempts. The import works without the index
at today's speed. Alternative rejected: keep the fallback and document that
it may block writes (the audit's other option) — a blocked order write costs
more than a slower import page.

### CON-268 — A login sends nothing to Campaign Intelligence; a background action sends the customer, then the merge (2026-11-03)

**Context:** `IdentityHookHandler::on_login()` sent the §7 merge inside the
login request through the retrying client (2 × 15 s, plus a Retry-After wait of
up to 60 s). Since CON-251 every login with marketing consent calls it, so a
slow engine could hold a customer's login for over a minute (2026-11-02 audit,
finding M1). Contract v1.23.0 (INT-195) also adds §4 group (c) — a customer
who logs in with marketing consent is sent with §4 at that login, before the
merge — and lets a merge that answers `404 customer_not_found` be retried once
after §4 answered 200.
**Decision (Erkki):** (1) The login request makes no engine call. It reads the
cookies and `MarketingConsent::given()`, creates or renews the visitor-token
cookie as before (CON-251), and queues ONE Action Scheduler action,
`RecEngine\LoginMerge` (hook `smly_rec_login_merge`, group
`smaily-rec-login-merge`, in `Deactivation::AS_GROUPS`). Its args are the user
id, the token, the anon session id, the consent and the run number — no email;
the action reads the email from the user id. A second login with the same
values while one waits (any run) queues nothing. (2) The action, while
`sending_allowed()`: checks the user, the token's shape (a `vs_` token only
with the login's consent) and the full profiling gate (`may_profile()`); with
consent, sends the customer through the customer import's payload builder;
then sends the merge. A `404 customer_not_found` is retried once, at once,
only when §4 answered 200 for the customer in that run (§7 "Retry after 404").
No answer, a 429 or a 5xx queues the action again after 60 s, then 300 s (a
429 waits at least its `retry_after_seconds`), three runs in all; any other
4xx ends it. A §4 failure that may pass later queues the action again before
any merge; a §4 4xx or a per-item error is logged and the merge still goes
(its 404 is then not retried). The client makes one attempt of at most 10 s
per request (`rec_client( 1, LoginMerge::TIMEOUT_SECONDS )`), so a run never
sleeps. (3) A `vt_` token login moves into the same action and keeps its rules
(sent without consent, F3-46).
**Consent and scope.** The §4 send uses the consent that decided the `vs_`
token: the WP Consent API answer read in the login request. The action cannot
ask the browser, so the login passes it on as a flag; the action re-checks
what the server can check (the token shape and the profiling opt-out).
`CustomerScope` (groups a and b, CON-246) is not asked for this send: §4
v1.23.0 names group (c) as its own group, "also when the shopper never
bought". No contradiction with CustomerScope, which still decides the import
and the live hooks.
**The login's profiling gate reads only stored state** —
`ProfilingConsent::known_opt_out()`: the daily cache, the durable opt-out, the
last fetched state. `may_profile()` can read Smaily and, on an opt-out, call
the engine's §10, which a login must not. Trade-off: a contact who opted out
only in Smaily, with nothing cached in the store, gets a cookie at login; the
action's `may_profile()` then sends nothing, so the engine never binds that
token.
**What the action rows keep:** the token and the user id sit in Action
Scheduler's table until the daily janitor prunes finished `smly_rec_%` rows
after 7 days (PRO-2438); an action whose user was deleted in the meantime finds
no user and sends nothing. **Corrected by CON-275:** a personal-data erasure
does not delete the WP user, so the erasure itself cancels the user's waiting
runs.
**Alternatives:** keep the merge in the login with a short single-attempt
client — rejected: still an engine call in the login, and §4 + a 404 retry
would add more. Queue the customer through the ingest queue — rejected: the
merge must follow a §4 200, which the queue's later flush cannot promise.
**Not covered:** the customer import cannot list group (c) — the store keeps
no record of a consenting login — and the live customer hooks still apply
`CustomerScope`, so a later profile change of a group-(c)-only customer is not
sent until their next consenting login.
**Relationships:** CON-251 (the login token, now sent from here), F3-27 (the
login merge), PRO-3860 (a `vs_` token only with consent), PRO-3620 (an
engine call never holds a shopper's request), CON-246 (`CustomerScope`),
contract §4, §7 v1.23.0. Pinned by
`tests/Unit/Smaily/RecEngine/LoginMergeTest.php`,
`tests/Unit/Integrations/WooCommerce/IdentityHookHandlerTest.php` and
`tests/Integration/RecEngineLoginMergeActionTest.php` (the mock counts every
request and records their order — `request_paths()`;
`set_merge_requires_customer()` plays the live 404 rule; a `notfound-once@`
email answers 404 to its first merge).

### CON-275 — An erasure cancels the customer's waiting login jobs (2026-11-03)

**Context:** CON-268 moved the login's engine calls into the
`smly_rec_login_merge` Action Scheduler action, which can wait as a due run or
as a back-off run (60 s, then 300 s). The personal-data eraser never touched
Action Scheduler, and an erasure keeps the WP user, so a run after the eraser's
§9 DELETE read the user's address again, sent the customer (§4) and bound the
token to them (§7) — the erased customer was back in the engine (pre-3.21.0
audit, finding L1).
**Decision:** the eraser cancels every waiting run of the WP user with the
address — any token, session, consent or run number — through
`LoginMerge::forget_user()`, in `GdprHandler::drop_waiting_updates()`, so on
page 1 before the engine call, beside the PRO-3906 queue drop. Action
Scheduler cancels by exact args only, so the method reads the hook's pending
actions in its group (all pages) and cancels each of this user with its own
stored args (`as_unschedule_all_actions( HOOK, args, AS_GROUP )`). A
cancelled job counts as removed in the eraser's answer. Defence in depth stays:
a run for a user who no longer exists finds no user and sends nothing.
**Rationale:** a waiting job is a resend of the erased person, like a waiting
queue row (PRO-3906), and it holds the token. Reading the args is the only way
to find every run: the token, the session and the run number are not known to
the eraser.
**Alternatives:** check at run time whether the user was erased — rejected,
the store keeps no lasting record of an erasure (PRO-3906, Erkki); one
`as_unschedule_all_actions()` by group — rejected, it would cancel every other
customer's login job too.
**Not covered:** a run that has already started when the eraser runs cannot be
cancelled. A login after the erasure is a new action and queues a new job, as a
later order does (PRO-3906).
**Relationships:** CON-268 (the login job, corrected above), PRO-3906 (the
waiting queue rows, the same place and order), PRO-2438 (finished rows pruned
after 7 days). Pinned by `tests/Unit/Smaily/RecEngine/LoginMergeTest.php`,
`tests/Unit/Privacy/GdprHandlerTest.php` and
`tests/Integration/RecEngineLoginMergeActionTest.php`.

### CON-282 — The history imports wait for the schema they write; the upgrade also runs from Action Scheduler; migration 012 defers (2026-11-04)

**Context:** 3.21.0 needs migration 013 (`sent_count` on
`smly_plus_backfill_job`, CON-248), but its code ran on stores without it, in
two ways: (a) the upgrade ran only on `admin_init`, so after a background
auto-update Action Scheduler ran the new code until someone opened wp-admin —
and the CON-247 after-update start fires within the hour; (b) migration 012
answered false (CON-182/CON-207: the legacy carts could not be moved), and the
Migrator stops at a false step, so 013 never ran. Every query naming the
column then failed silently: `start()` left the row as it was, `read_state()`
returned null ("never ran"), and the sequence was forgotten. A stray tick
walked a `completed` row whose cursor write (`WHERE status = 'running'`)
matched nothing, so the same page went to the engine again for the whole 40 s
run, every 30 s, forever (a live pet store). On an orders row of 3.20 (a
bare-id cursor) every batch also built a new window and pinged the engine.
**Decision:**
- **Loop breaker:** a batch walks only a `running` row; any other status sends
  nothing and ends the tick chain (was: only `cancelled`/`failed`). A batch
  whose cursor write matches no row ends the run and the chain — the same page
  is never read twice.
- **Checked start and read:** `AbstractBackfillJob::start()` returns 0 when its
  INSERT fails; `ImportsOnConnect`, `CatalogImportOnConnect` and the
  `/backfill/start` route (500 `start_failed`) then schedule no tick.
  `read_state()` returns false on a database error, null only when the row
  does not exist. `ImportsOnConnect` (advance, start, the after-update start)
  and `HistoryProgress` take false as "cannot tell yet": nothing moves, is
  forgotten or ends, and the next check tries again. A failed start in
  `advance()` keeps the sequence; in the after-update start it un-spends the
  one-time marker.
- **Schema gate:** `Migrator::REQUIRED_VERSION` (13, pinned to the highest
  migration file by `MigratorTest`) and `Migrator::schema_ready()`. Until it
  is true the import tick reschedules itself without sending, the sequence
  check and the history-progress check only come back later, and the
  after-update start is not decided.
- **Upgrade outside wp-admin:** `Bootstrap::maybe_run_upgrade` also runs on
  `action_scheduler_before_process_queue` — every Action Scheduler queue run
  (WP-Cron, the async runner, WP-CLI), before any action of that run.
  Unchanged: `UpgradeLock`, the version stamp last (PRO-2434). A store that
  runs WP-Cron inside visitor requests (`ALTERNATE_WP_CRON`) runs it there —
  that is the store's choice of where background work runs.
- **Migration 012 defers instead of blocking:** a `.php` migration may answer
  `Migrator::DEFERRED`: the Migrator records its version, lists it in
  `smly_plus_schema_deferred` (autoload=false), runs the later migrations, and
  runs it again first on every later `migrate()` (= every update) until it
  answers true. Migration 012 answers DEFERRED when `RetiredTables::run()` is
  not done. A false answer still stops the run, as before.
**Rationale:** the loop needed two independent faults (a row the start could
not reset, a tick that walks it); each fix alone ends it. The gate covers what
the loop breaker does not: an old-schema store must not decide its one-time
start or forget its sequence on reads that cannot succeed. Action Scheduler's
queue run is the one background context every store has (it drives the
plugin's 60 s flushes), so the upgrade lands minutes after an auto-update,
before any import action of that run, and never in a shopper's page request.
Migration 012 only drops two retired tables after moving the legacy carts;
nothing later reads either table or needs them gone, so it is the one step
that can safely let later ones pass. Its retry stays "on the next update", as
CON-182 promised.
**Alternatives:** run the upgrade on `init` in any request (rejected: a
shopper's page would pay for the DDL); make 012 answer true and give up its
retry (rejected: the legacy cart table holds customer data with no retention
period — CON-182); let every failing `.php` step defer (rejected: a later
migration may depend on an earlier one; the deferral is opt-in per step);
leave the Migrator as is and rely on the gate (rejected: a store whose legacy
carts cannot move would wait for the column forever).
**Out of scope:** the follow-ups listed on CON-282 (the duplicate tick on
Import now, the status route showing a read error as idle, HistoryProgress
swallowing errors, the missing final report on a failed import, the double
check scheduling).
**Relationships:** CON-247, CON-248, CON-182 / CON-207 (migration 012),
PRO-2434 (upgrade lock), PRO-3821 / PRO-3890 (stop states). Pinned by
`tests/Unit/Smaily/RecEngine/Backfill/AbstractBackfillJobTest.php`,
`tests/Unit/Smaily/RecEngine/Backfill/ImportsOnConnectTest.php`,
`tests/Unit/Smaily/RecEngine/Backfill/HistoryProgressTest.php`,
`tests/Unit/DB/MigratorTest.php`, `tests/Unit/REST/BackfillEndpointTest.php`,
`tests/Integration/RecEngineSchemaGateTest.php` and
`tests/Integration/RetiredTablesMigrationTest.php`.

### CON-282 — one-time re-run in 3.21.1 (2026-11-04)

**Context:** on the stores CON-282 hit, 3.21.0 spent the one-time after-update
start (CON-247) and forgot the sequence on reads that failed, so their §25
history import never ran. A store whose imports completed under 3.20 is also
skipped by the after-update rule ("only imports that never completed").
**Decision (product owner Erkki, approved 2026-11-04):** the sequence check
runs `ImportsOnConnect::rerun_once()` once per store, after the after-update
start and only past the schema gate. It starts the whole sequence (products →
customers → orders, with a new history import) when all of these hold:
- the after-update start was already spent when the check began — the store
  ran 3.21.0's code. A store that updates from 3.20 straight to 3.21.1 is
  decided by the after-update start of this release instead;
- `sending_allowed()` — never for a store that is not connected or is refused;
- no sequence is stored and no import runs (`running` and not stalled) —
  never a second chain beside a merchant's Import now or a connection's
  sequence;
- every state row reads; no part's last run is `cancelled` (Hold back and
  Cancel are kept, as in CON-247);
- the history import never reached its end: there is no `completed` orders run
  with a `sent_count` — only 3.21.0's schema writes that column, so a 3.20 run
  (NULL) or none counts as not finished, and a 3.21.0 run that completed does
  not re-send.
While a sequence waits, an import runs or a row does not read, nothing is
decided; the check comes back. Otherwise `smly_rec_import_sequence_rerun_checked`
(autoload=false) is written and it never runs again.
**Rationale:** this is the durable state that survives the old-schema failure:
the `sent_count` column exists only from 013 on, and a completed orders run
with it is exactly a history import that reached its end. It also re-sends to
a store whose 3.20 imports completed and whose 3.21.0 after-update start chose
to skip them; that store never sent a §25 history import either, so it gets
one now.
**Alternatives:** read §25 `complete` from `smly_rec_history_import` (rejected
as the only test: on the affected stores the option may be missing or stale);
re-run only failed parts (rejected: the after-update rule already does that,
and it is the rule that skipped these stores).
**Relationships:** CON-247 (the after-update start), CON-248 (§25, `sent_count`).
Pinned by `tests/Unit/Smaily/RecEngine/Backfill/ImportsOnConnectTest.php` and
`tests/Integration/RecEngineSchemaGateTest.php`.

### CON-289 — A setup link to another Smaily account's engine store is refused (2026-11-04)

**Context:** contract v1.25.0 §1 (engine `fe1728a`, INT-209) adds
`smaily_subdomain` to the setup-exchange answer: the Smaily account of the
engine store the link joined, trimmed and lower case, `null` when that store
has none. The contract asks a connector of several websites to refuse a
mismatching link and lets a one-website connector ignore the field. A
WordPress site is one website, but a pasted link of another business's engine
store would send this store's customers and orders into that store, so CON-289
asks for the check here too. The Magento extension decided the rule on
2026-11-03 (INT-208: the engine store follows the store; a setup link whose
`smaily_subdomain` is not the website's account is refused) and has not built
it yet (its CON-237 step 5).
**Decision:** `SetupExchange::exchange()` refuses a 200 answer whose
`smaily_subdomain` is none of the store's own Smaily accounts with the new
kind `account_mismatch`, after the PRO-3623 host check and before the caller
stores anything — so the REST route and `bin/exchange-setup-token.php` both
store nothing and start no import. The route answers `400
smaily_account_mismatch` with a message that names the link's account and says
the link is used up. The rule (`SetupExchange::is_store_account()`):
- both sides are compared trimmed and lower case;
- the store's accounts are every Smaily account it holds credentials for
  (`Credentials::subdomains()`): the default account, each Mode A language
  account and the transactional account;
- the link connects as before when the answer names no account (`null`, an
  empty string, or no field from an engine before v1.25.0) or when the store
  holds no Smaily account yet — there is nothing to compare.
**Difference from Magento, and why:** Magento compares with the one account of
the website being connected. WooCommerce has Mode A (F2-6): with WPML,
Polylang or TranslatePress a store may send each language through its own
Smaily account, and the store is still one engine store (INT-208: one store is
one engine store, also with per-language accounts). Until INT-208 names the
account a link joined per language, the engine store of such a store has one
of those accounts, and it need not be the default one; comparing with the
default account alone would refuse the store's own link. Each of these
accounts is one the merchant entered, so accepting any of them still refuses
another business's store. The transactional account is included for the same
reason.
**The engine key of a refused link is not revoked:** the engine issued a key
for a connection to the other account's store; sending §16 with it could pause
that store when it has no other connection. The key is never stored here, and
the token is used up. *Superseded by CON-503 (2026-12-08): contract v1.37.3
§1 asks the connector to call §16 with that key, and the plugin now does.*
**Mock:** the mock's setup exchange answers `smaily_subdomain: null` unless a
test sets an account (`RecEngineMockServer::set_setup_smaily_subdomain()`), so
a test that seeds Smaily credentials and connects is never refused by chance.
**Not followed (no plugin change needed):** v1.25.0's §18 brand-kit fields
(`accent_colour`, `button_radius`, `heading_font_family`) and the PUT
response's `designs_updated` — the plugin does not call §18; and the §23
`version` that a brand-kit change raises — nothing in the plugin acts on
`version`.
**Relationships:** PRO-3623 (the host check this follows), F2-6 (Mode A),
CON-218 (§23 `smaily_subdomain`, compared the same way). Pinned by
`tests/Unit/Smaily/RecEngine/SetupExchangeTest.php`,
`tests/Unit/Settings/CredentialsTest.php` and
`tests/Integration/RecEngineSetupExchangeTest.php`.

### CON-288 — "Edit design" opens the design page in a window over the admin (2026-11-04)

**Context:** contract v1.18.0 §22 Embedding lets the engine's design page
show in a frame inside the store's admin, but only for the https origin of
the connection's `plugin_info.site_url` (rule 1). The Magento extension
shipped this on 2026-11-02 (CON-257, PR #236); the WooCommerce plugin still
opened a new tab (CON-173). This is a port of CON-257 under CON-231 rule 1.
**Decision:**
- **Frame or tab, decided on the server:** the admin boot blob carries
  `designFrameable` = `EmailDesignsEndpoint::frameable( get_site_url(),
  admin_url() )` — true only when the site URL is https and has the admin's
  origin (scheme, host, port; the scheme's own port left out). Otherwise the
  CON-173 new tab, with its open-blank-in-the-click pattern, stays.
- **The window:** opens at once with a loading state; the server mints the
  link and the frame gets it. Esc, the Close button and a click on the
  darkened page close it and read §23 again; keyboard focus stays inside it
  and returns to the button. The header always offers "Open in a new tab"
  (a fresh link — the frame's is used up); a hint points at it when the frame
  has not loaded after 8 seconds (a refused frame cannot be told apart from a
  slow one). (Superseded by CON-311: a `display: "frame"` link per opening,
  a 20-second wait for the page's `ready`, and a question before closing
  over unsaved changes.)
- **Engine origin only:** the design-link answer adds `engine_origin`, the
  origin of the stored engine base URL — never the key or the base URL's
  path. The admin opens a link (frame or tab) only when it starts with
  `engine_origin + '/'`, and acts on a `message` event only when
  `event.origin === engine_origin` and `data.type ===
  'smaily_intelligence_design'`: `saved` reads §23 again, `closed` closes the
  window (which reads §23 again). Nothing is taken from the message itself.
**Rationale:** the engine decides frame-ancestors from `plugin_info.site_url`,
so a frame anywhere else is refused by the browser; deciding on the server
keeps the tab fallback popup-blocker-safe (the click must already know).
**Alternatives:** always frame and fall back on a load error — rejected: a
refused frame fires no error the parent can read; take the origin from the
link URL — rejected: the origin check would then check the link against
itself.
**Relationships:** CON-173 (the button, §22–§23 proxy; its new tab is now
the fallback), CON-257 (Magento, the reference). Pinned by
`admin/src/components/steps/EmailDesigns.test.tsx` and
`tests/Unit/REST/EmailDesignsEndpointTest.php`.

### CON-277 — A debug-log line says where a remote call failed, never what the remote said (2026-11-04)

**Context:** `ProfilingConsent::engine_opt_out()` wrote the engine's error
message to the debug log, and the engine's message can name the customer (a
customer 404 echoes the address it was asked about). Since CON-268 the login
job reaches that code in the background, and debug logs are often shared with
support (pre-3.21.0 audit, finding I4). `GdprHandler`'s export and erase
lines did the same with the §8 / §9 answers.
**Decision:** a debug-log line about a failed engine call carries the HTTP
status and the engine's error code (`http=%d error=%s`), never
`getMessage()`; any other failed call carries the error type, its code and
`file:line`. Applied to `ProfilingConsent` (engine opt-out, opt-in and the
Smaily write, through `describe()`) and to `GdprHandler`'s two lines.
`LoginMerge::describe()` and `HistoryProgress` already did this.
**Rationale:** the status and code say what went wrong and where; the
message is text the remote controls, and it can carry personal data. The
Magento extension set the same rule (Magento CON-233 / CON-215).
**Not covered:** the Event Log's stored engine message (F3-44
`last_response.message` from `IngestQueue::http_error_response()`, and the
D6 `errors[].message` in a row's `last_error`) — the merchant reads it in
the Event Log, so dropping it is a design question, listed on CON-277. The
same holds for the Smaily queue's stored errors and the admin REST answers.
**Update 2026-11-04:** decided — CON-301 below extends the rule to every
stored or shown error, so "Not covered" no longer holds.
**Relationships:** CON-268 (the login job that now reaches the opt-out),
CON-245 (testing a `DebugLog` line). Pinned by
`tests/Unit/Privacy/ProfilingConsentTest.php`.

### CON-301 — A stored or shown error keeps the code and where it failed, never the remote message (2026-11-04)

**Context:** CON-277 took the remote message out of the debug log, and left
every other place that keeps it open: the Event Log row (F3-44
`last_response.message`, the D6 `errors[].message` in `last_error` and in
`last_response`), the Smaily queues' and the contact import's stored reason
(Smaily's `{code, message}` reply and a transport error's text were part of
the exception message), the recorded Smaily reply in the Event Log Details,
the admin proxies' answers (`ping`, automations, email designs), the public
`/relay` answer (CON-300: a refused batch carried the engine's message to the
browser) and three debug-log lines (contact reconcile, the nightly manifest,
a Throwable on a cart or transactional send). The remote message can carry a
customer's email address, and these places keep it in the database and show
it in the admin.
**Decision (Erkki, 2026-11-04):** a stored or shown error keeps only the
error CODE and WHERE it failed — HTTP status, the engine's error code,
Smaily's numeric code, the D6 field, a WP_Error's code, or a Throwable's type
and `file:line` — never the engine's or Smaily's message text. The same rule
as the Magento extension (Magento CON-233 / CON-215).
- The Smaily `ApiException` message is built by the plugin only (status,
  method, endpoint, Smaily code, transport code): `Smaily\Client::request()`
  and `RetryPolicy` fix it where it enters, so the Smaily `Flusher`,
  `CartFlusher`, `TransactionalFlusher`, `RetryPolicy::apply()`, the contact
  `BackfillJob` and the Elementor form keep storing `getMessage()` safely.
  The recorded Smaily reply drops the body's `message`.
- The engine side: `IngestQueue::http_error_response()` drops `message`; a
  D6 refusal stores `d6_item_error field=<field>` and `error: {field}`;
  `RecEngine\Client` keeps a transport failure's WP_Error code only.
- `/relay` answers `{ok: false, error: <code>}` with 502 and per-event
  refusals as `{index, field}`. The admin automations and email-design proxies
  answer the code; the automations card shows it as its detail line. The
  connection check answers a plugin sentence with the code ("The connection
  check failed (error code: %s).").
- Nothing changes in what is sent to the engine or to Smaily.
**Rationale:** the code says what went wrong and where; the message is text
the remote controls. The merchant loses Smaily's English sentence for a
refusal code — the docs site maps the codes that matter (203, 221, 227) — and
`d6_item_error` keeps the field to fix.
**Existing rows:** a row stored before this change keeps its old text until
the janitor prunes it (sent rows after 30 days, failed after 90 —
`QueueJanitor`); an import's stored reason and its refused-contact list keep
theirs until the next run replaces them, and the import card masks addresses
in them (PRO-3881). Accepted — no migration rewrites them.
**Relationships:** CON-277 (the log), CON-300 (the relay), F3-44 (the Event
Log exchange), PRO-3862 / PRO-3904 (the Smaily body codes). Pinned per store
by a test with an address in the remote message: `BeaconEndpointIdentityTest`,
`CustomerFlusherTest`, `ClientTest` (Smaily), `RetryPolicyTest`,
`FlusherTest`, `CartFlusherTest`, `TransactionalFlusherTest`,
`BackfillJobTest`, `ClientBrowseRelayTest`, `CatalogManifestTest`,
`AutomationsEndpointTest`, `EmailDesignsEndpointTest`,
`RecEngineEndpointPingTest`, `automations.test.ts`.

### CON-285 — One background chain per import, one pending copy per check (2026-11-04)

**Context:** "Import now" queued a new tick for its import whatever was
already queued, so a waiting tick (the chain's next batch, or the catalog's
hold-back batch) and the new one became two chains on one import, and the
rows were sent twice. The sequence check (`ImportsOnConnect`) and the §25
progress check (`HistoryProgress`) re-arm themselves "unless one is queued",
and asked `as_next_scheduled_action()`: Action Scheduler answers `true` for a
RUNNING action before it looks at pending ones, so a check that ran while a
copy already waited queued a second copy. The pre-3.21.1 audit (I4, I5;
CON-292) found two more ways to start twice or not at all.
**Decision:**
- Import now (`BackfillEndpoint::start()`) cancels the import's pending ticks
  and queues one that runs now — unless a tick of that import runs at this
  moment (`as_has_scheduled_action()`, pending or running): that batch reads
  the restarted row on its next batch and queues the next tick itself.
- A self-re-arming check asks `AbstractBackfillJob::action_pending()`
  (`as_get_scheduled_actions()` with `status` pending) — the running copy is
  not counted, a pending one is. `ImportsOnConnect::ensure_check_scheduled()`
  keeps its `!== false` test (it skips while one runs, which is correct for a
  caller that is not the check itself).
- CON-284 (part): a `HistoryProgress` check that throws is logged and comes
  back `REPORT_EVERY_SECONDS` (300 s) later, like a failed report, instead of
  waiting for the hourly re-registration.
- CON-292 / I4: inside the lock, `rerun_once()` reads its marker again past
  the request's option cache (`wp_cache_delete()` of the key and of
  `notoptions`), so two overlapping checks begin one history import. The
  marker is still written only after the products import started — claiming
  it first would lose the one-time re-run to a fatal between claim and start,
  a worse outcome than I4's (a spare import id, nothing sent twice).
- CON-292 / I5: when the connect could not start the catalog import (its
  state row was not written), `ImportsOnConnect::start()` still stores the
  sequence and sets `smly_rec_import_sequence_start_due`; `advance()` then
  starts the sequence's first part (with the catalog's 180 s hold-back)
  instead of reading an earlier run's row as ended and moving on. `forget()`
  and disconnect delete it.
**Rationale:** Action Scheduler cannot cancel a running action, so "one chain"
means: never add a tick beside a running one, and replace a waiting one so
Import now still starts at once. A check is its own running copy; only a
pending copy says "the next one is already there".
**Not covered:** CON-284's final §25 report for an orders import that ends
cancelled, failed or stalled. Contract §25 `phase` allows only `started`,
`start_part_complete` and `complete`, and `complete` says every order since
`horizon_start` is sent — there is no state that says the import stopped. The
check still ends the import without a report; that waits for a decision
(a new §25 state from the engine team, or a rule to report the reached phase
with the last counts) — decided since, see "CON-284" below. Two races stay: an Import now while a tick's batch is
in flight lets that batch write its old cursor onto the restarted row, and a
`HistoryProgress::begin()` while a check runs can be overwritten by that
check's state write.
**Relationships:** CON-247 (the sequence), CON-248 (§25), CON-282 (the
re-run), pre-3.21.1 audit I4 / I5. Pinned by
`tests/Unit/REST/BackfillEndpointTest.php`,
`tests/Unit/Smaily/RecEngine/Backfill/ImportsOnConnectTest.php`,
`tests/Unit/Smaily/RecEngine/Backfill/HistoryProgressTest.php` and
`tests/Integration/RecEngineImportsOnConnectTest.php`.
### CON-302 — The personal-data eraser also clears the account's orders (2026-11-04)

**Context:** the exporter and eraser found the requester's orders by billing
address only. An order keeps the address it was placed with, so an order of the
customer's account placed under an older address kept its visitor token and
session id after an erasure — identifiers that tie the order to the person's
browser. The Magento extension closed the same gap (Magento CON-212).
**Decision:** `GdprHandler::order_ids_for()` also takes the orders of the WP
user with the address, by user id (`wc_orders.customer_id` under HPOS, the
`_customer_user` post meta under legacy). The exporter, the eraser's meta
removal and the waiting-update drop use the same list.
**Rationale:** WooCommerce's own order exporter and eraser take the account's
orders the same way, so the plugin's part of a request covers the same orders.
**Relationships:** PRO-3908 (the status-blind lookup), PRO-3986 (`user_for()`
checks the address). Pinned by `GdprHandlerTest` (both SQL shapes) and
`RecEngineGdprTest` (CI's legacy and HPOS legs).

### CON-302 — CI runs the integration suite on the oldest supported stack too (2026-11-04)

**Context:** the plugin header promises WordPress 6.6, WooCommerce 6.9 and
PHP 8.0, but CI ran the integration suite only on WordPress 7.1, WooCommerce
10.7 and PHP 8.3. A call that exists only in a newer release passed every
check and failed on a store at the floor. The Magento extension added the
same check (Magento CON-210).
**Decision:** one more integration leg, legacy order storage only, on
WordPress 6.6.11, WooCommerce 6.9.4 and PHP 8.0, through a
`.wp-env.override.json` the job writes. Each pin is the last patch release
of the minor the header names. Polylang is pinned to 3.8.11, the last
release that supports WordPress 6.6.
**Rationale:** the last patch carries the security fixes a store at that
minor runs; WooCommerce 6.9.4 is also the pilot's version. One leg, not a
grid: the two newest legs already cover both order storages.
**Alternatives:** the `.0` releases (a store has no reason to stay on them);
a full oldest × storage grid (WooCommerce 6.9 has no usable HPOS).
**Relationships:** PRO-3435 (the two storage legs), the pilot-stack override
in CLAUDE.md. A raised floor moves these pins in the same commit.

### CON-302 — A record that cannot be built fails alone; the import goes on (2026-11-04)

**Context:** the Campaign Intelligence flushers build each queue row's payload
at send time, and nothing caught an error there. One record whose stored data
threw stopped the batch; the import that drained it was marked failed
(PRO-3890) at the same place on every run, and the row stayed pending, so
every later flush of its event type, the live sync included, threw on it
first. The contact import failed the same way on one contact (PRO-3902). The
Magento extension made its imports go on past such a record (Magento CON-227).
**Decision:** `AbstractD6Flusher::flush()` catches a Throwable per row around
`row_to_object()`: the row is marked failed with `<Class> at file:line` and
`last_response {outcome: "not_built"}`, counts as failed, and the rest of the
batch is sent. `Smaily\BackfillJob::walk_batch()` catches it per contact
around `build_subscriber_payload()` and lists the contact in
`OPTION_REFUSED` with the same reason; it never counts toward the
"Smaily refused the whole page" rule (PRO-3988).
**Rationale:** the same data throws again, so a retry loop gains nothing; one
failed row in the Event Log (Retry there runs it again) costs less than a
stopped import and a blocked live queue. Never the error's text (CON-301).
**Not covered:** an error in an import's own enqueue step — the catalog import
loads each product there — still fails the import (PRO-3890): at that point a
broken record cannot be told from a database error. **Closed by CON-304
(2026-11-13)** for the catalog import: a product that throws there fails
alone, and a throw after a failed query still stops the import.
**Relationships:** PRO-3890, PRO-3902, PRO-3988, CON-301. Pinned by
`CustomerFlusherTest`, `BackfillJobTest` and `RecEngineCustomerBackfillTest`.

### CON-284 — A stopped orders import ends with one final §25 report (2026-11-04)

**Superseded in part (2026-11-13)** by "CON-284 — The final report of a
stopped import carries `stop_reason`" below: the final report now carries
`stop_reason`, and an import stopped before its orders part also gets one.
The rest of this entry (the phase, the timing, the retry) stands.

**Context:** When the orders part of a history import was cancelled, failed
or stalled, `HistoryProgress` ended the import without a report, so the
engine kept the last phase and counts it had heard — up to 5 minutes old,
or only `started` with zero orders. Contract §25 (v1.25.0) allows only
`started`, `start_part_complete` and `complete`, and `complete` says every
order since `horizon_start` is sent (or every order the platform holds).
There is no phase that says the import stopped; the engine team is asked to
add one (INT-225).
**Decision (Erkki, 2026-11-04):** until §25 has such a state, a stopped
orders part gets ONE final §25 report with the phase it actually reached
and its final counts, and the import then ends (no more reports, the check
unschedules itself).
- The phase is the one the check computes for that moment: `started` when
  the start part is not in (a store that stopped inside it), else
  `start_part_complete`. Never `complete`: it is reached only by a
  completed orders run whose rows are all sent, and a stopped run is not
  completed. No new phase or field is sent.
- The report goes at once, not after the 5-minute throttle, but it waits
  while an order row queued before the stop still waits (the cancel's
  `completed_at`, else the time the check first saw the stop,
  `stopped_at` in the state), so the counts are final.
- A final report that fails is tried again 300 s later, like any failed
  report; the import ends only once the engine has it.
- Unchanged: an import whose orders part never began (Hold back, a cancel
  of the catalog or customers import) still ends without a report.
**Rationale:** the engine and the store's console then show where the import
really stopped, without a claim §25 does not allow. When INT-225 adds a
"stopped" state, the final report sends it instead.
**Relationships:** CON-248 (§25), CON-285 (the re-arm half of CON-284),
INT-225 (the engine's "stopped" state). Pinned by
`tests/Unit/Smaily/RecEngine/Backfill/HistoryProgressTest.php` and
`tests/Integration/RecEngineHistoryProgressTest.php`.

### CON-284 — The final report of a stopped import carries `stop_reason` (2026-11-13)

**Context:** contract v1.28.0 (INT-225) gives §25 an optional `stop_reason`
(`cancelled`, `failed`, `stalled`) for the last progress call of an import
that stopped before `complete` (§25 "Stopped import", Sender rule 12). The
engine then stops waiting for that import; every later call for its
`import_id` is `stale`. A stop with `complete`, or any other value, is a
`400 validation_failed` naming `stop_reason`. The interim rule above sent the
final report without saying the import stopped, and an import cancelled
during its products or customers part sent nothing at all, so the engine
held it at `started`.
**Decision:** every history import the engine has heard of (at least one
report went in) that stops before `complete` gets ONE final report with the
phase it reached, its final counts and `stop_reason`, and nothing after it:
- orders part cancelled → `cancelled`, failed → `failed`, stalled →
  `stalled` (as before, the phase is `started` or `start_part_complete`);
- the sequence ended before the orders part began: `cancelled` when the
  products or customers run of this import was cancelled (Cancel or Hold
  back), else `failed` (a part that could not start, ImportsOnConnect
  forgot the sequence); the phase is `started`.
The report waits while a row of the stopped part (order rows; catalog and
customer rows before the orders part) queued before the stop still waits. An
import with no report in yet (Hold back inside the hold-back window) still
ends silently: the engine has nothing to stop, and Hold back keeps "nothing
is sent". A normal import never sends `stop_reason`; the key is left out, not
`null`.
**Rationale:** the contract's own state replaces the interim workaround; the
store's onboarding can say the import stopped and ask for a new one.
**Alternatives:** keep silence for a pre-orders cancel (rejected: the engine
would wait at `started` forever); send `stop_reason: null` on every report
(rejected: no gain, and "omit" matches the contract's "optional").
**Relationships:** CON-248, the 2026-11-04 CON-284 entry above, INT-225. The
mock validates `stop_reason` and holds a stop as final. Pinned by
`HistoryProgressTest` and `RecEngineHistoryProgressTest`.

### PRO-4253 — An abandoned-cart reminder goes out in the storefront language of the shopper's last cart change (2026-11-13)

**Context:** A multilingual store with one Smaily workflow per language saw
every guest reminder go out in the default language. The reminder is built
in the scheduled sweep, where the shopper's storefront is gone, and
`ContactLanguageResolver` is context-independent on purpose (F3-47): a guest
has no stored preference and no order, so it always fell to the default. A
registered shopper got their stored preference, whichever storefront the
cart was on.
**Decision (Erkki, 2026-11-13):**
- Every tracked cart change (`CartHookHandler::on_cart_updated()`, guests
  and registered shoppers) records the current language the store's
  multilingual plugin reports for that request, read through the generic
  detector (`DetectorFactory`). A change where no language is known keeps
  the recorded one; a change on another storefront replaces it.
- It is stored inside `cart_content` (`CartSessionStore::encode_content()` /
  `decode_content()`, beside the CON-196 newsletter tick) — no column, no
  migration. A cart saved before this reads with no language.
- `for_user()` / `for_guest()` take it as their first source; normalisation,
  the clamp to the active languages and the `smaily_connect_contact_language`
  filter apply as before, and with no recorded language the old order is
  unchanged. The resolver still reads nothing from the request.
- Nothing is recorded on the site-locale fallback (its "current language" is
  `get_locale()`, never a contact language source — F3-47) or on
  TranslatePress (its adapter reports the default language, not the
  shopper's). *Superseded for TranslatePress by CON-203: the adapter now
  reports the shopper's language and the cart records it.*
**Rationale:** the content column is our own JSON already read as wire input
(F3-53) and already carries a per-cart flag, so the language needs no
schema change, no upgrade step and no background job to wait on a schema.
The detector is how every other part of the plugin asks which multilingual
plugin runs; a WPML-only read would leave Polylang stores where they were.
**Alternatives:** a new tracker column (needs a migration and the schema
gate — rejected); reading the language in the resolver at send time
(impossible in a scheduled run, and breaks F3-47); a WPML-only cookie or
global read (rejected — misses Polylang).
**Relationships:** F3-47 (resolver rules), PRO-1195 (cart tracker), CON-196
(the newsletter tick in the same content). Pinned by
`tests/Unit/Smaily/CartSessionStoreTest.php`, `CartHookHandlerTest`,
`ContactLanguageResolverTest`, `CartPayloadBuilderTest` and
`tests/Integration/CartPipelineTest.php`.

### CON-290 — The store reports its installation to Smaily's subscription service (2026-11-13)

**Context:** Smaily could not see which stores run the plugin, on which
Smaily account and version, with which features, and whether each connection
works. The subscription service's contract installation-report-v1 (v1.0.1,
`erkkimarkus/subscription` docs/contracts/installation-report-v1.md) sets the
shape; Erkki approved the full v1 for WooCommerce on 2026-11-13: snapshots on
a settings save and daily, plus the `disconnected` and `deactivated` events.
**Decision:**
- `Report\ReportBuilder` builds the body: the default account, each Mode A
  language account (with `language`) and the Transactional account
  (`role: transactional`). The MAIN account — the default one, else the
  first other marketing account — authenticates the request (Basic auth with
  its API user and password, in the header only). With no connected Smaily
  marketing account there is no body and nothing is sent (wordpress.org
  guideline 7); a Transactional account alone never authenticates.
- Features: `subscriber_sync` and the three automations only after the
  wizard's Finish, an automation only when switched on AND mapped to a
  workflow of that account (abandoned cart's legacy workflow id counts on the
  default account, as CartFlusher's fallback); `campaign_intelligence`,
  `browse_tracking` and `intelligence` on the main connection while the
  engine is connected (`connected` is `sending_allowed()`); the engine API
  key and tenant name never go in.
- Health: the two HTTP clients fire `smaily_connect_smaily_api_result` /
  `smaily_connect_engine_api_result` with the error CODE only (renamed from
  the internal `smly_plus_` prefix before 3.22.0 shipped them — pre-3.22.0
  audit I6: any plugin can listen, so the documented public prefix; a Smaily
  POST answered 2xx whose body code refuses the write announces that refusal's
  code, never '' — audit L2, so a refused write is no sync);
  `Report\ConnectionHealth` keeps the last status per Smaily subdomain and
  for the engine in `smly_plus_connection_health`, a success written at most
  every 5 minutes (a shopper's `/relay` request passes that chokepoint).
- `Report\InstallationReport` sends: AS hook `smly_plus_installation_report`
  (args `[trigger, attempt]`, group `smaily-connect-installation-report`).
  A settings save (and a Campaign Intelligence connect) schedules
  `setup_saved` 5 minutes on unless one is pending; the daily report is 24 h
  after the last snapshot attempt, the first at a random moment within 24 h
  (the hourly recurring-jobs check arms it on a connected store). 429/5xx/
  timeout/network: retries at 60/120/240 s + 0–30 s, a longer Retry-After
  wins, one over an hour ends the try; any other answer one log line, no
  retry; never a redirect, never a queue, never an admin notice. Total
  timeout 5 s, connect 3 s (an `http_api_curl` callback, the HTTP API has no
  connect timeout).
- Events inline, once, no retry, never thrown: `disconnected` from the
  Campaign Intelligence disconnect route (before the key is deleted; the
  Smaily connections that stay, without `intelligence`) and from a settings
  save that clears a connected language or Transactional account (before the
  credentials are overwritten); `deactivated` first in `Deactivation::run()`.
  Uninstall sends nothing — WordPress deactivates first.
- The endpoint is the constant `InstallationReport::ENDPOINT`; tests and the
  wp-env sites never reach it (a must-use guard mounted by `.wp-env.json`
  and loaded by the integration bootstrap).
**Rationale:** the contract's own rules, applied to what this plugin holds;
recording health at the two chokepoints is the only place that sees every
answer, and an action keeps the extension point free of storage.
**Alternatives:** health derived from the queues and NotificationManager's
probe (rejected — it only covers the default account, keeps no reason and
loses history to the janitor); not reporting a cleared Transactional account
(rejected — the contract says "wherever the plugin deletes a Smaily account's
stored credentials"); a production gate on `wp_get_environment_type()` to
keep dev sites quiet (rejected — the contract counts a staging copy as its own
installation; the dev guard lives in wp-env instead).
No filter or setting to switch the installation report off — connecting the
Smaily account is the consent (wordpress.org guideline 7); Erkki, 2026-11-13,
after the pre-3.22.0 audit L3.
**Relationships:** CON-301 (codes, never message text), PRO-2433 (the new AS
group is in `Deactivation::AS_GROUPS`), PRO-2437 (armed from the hourly
check), CON-285 (pending-only checks). Pinned by `tests/Unit/Report/*`,
`SettingsEndpointTest`, `RecEngineDisconnectTest`, the two client tests and
`tests/Integration/InstallationReportTest.php`.

### PRO-4252 — The plugin adds only the newsletter box to a storefront form (2026-11-13)

**Context:** the contact sync's field selection also decided which inputs
`Profile_Settings` printed: Gender and Birthday went into the classic
checkout's billing section, and Phone, Gender and Birthday onto the My
Account registration and account details forms. No merchant asked for them,
no setting turned them off, and the block checkout never had them. The
checkout and registration copies were never even saved (WooCommerce stores
only `billing_`/`shipping_` keys, and the save callback checks the account
details nonce only).
**Decision (Erkki, 2026-11-13):** the field selection has no bearing on any
storefront form. The three fields default to `hide_in_checkout`,
`hide_in_account` and `hide_in_registration` true; `hide_in_admin` stays
false, so the wp-admin user profile still shows the selected ones. The
newsletter box is unchanged. Because `smaily_is_field_visible()` reads the
same flags, an account details save no longer writes these keys, so a stored
value is kept and still syncs where it is selected.
**Rationale:** what the merchant sends to Smaily is a different question from
what the shopper is asked; the forms are the merchant's own. Flags instead of
removing the fields keep the developer path: `smaily_connect_account_fields`
sets a field's `hide_in_*` flags to false and it is printed again, and
saved from the account details form.
**Alternatives:** a merchant setting for the extra fields (rejected — nobody
asked for one); deleting the field definitions (rejected — the admin profile
and the filter path need them).
**Relationships:** narrows PRO-1743 (its form reader still decides the admin
profile). Pinned by `ProfileSettingsStorefrontFieldsTest` and
`tests/Integration/SubscriberFieldFormsTest.php`.

### CON-309 — A stored gender reaches Smaily as the shopper chose it (2026-11-13)

**Context:** the Gender input stores user meta `user_gender` as 1 = Male,
2 = Female, and it always has. The older sync (`Data_Handler`) has read it
that way since upstream #124. The contact sync (`SubscriberPayloadBuilder`)
kept the pre-#124 rule, `'0'` → Female and anything else → Male, so a
shopper who chose Female reached Smaily as Male. The tests and
`spec/FIELD_MAPPING.md` §2 pinned the same wrong rule.
**Decision:** one mapping, `SubscriberPayloadBuilder::gender_label()`:
`'1'` → `Male`, `'2'` → `Female`, any other value (none stored included) →
no `user_gender` key, so Smaily keeps what it has. Both syncs call it. The
wire key and the `Male`/`Female` strings are unchanged (F2-7).
**Rationale:** the two syncs already sent the same strings; only the
reading of the stored value differed, and the form decides that reading.
**Alternatives:** keep `'0'` → Female for old data (rejected — no version
of the form wrote `0`).
**Relationships:** F2-7, PRO-1683. Contacts already in Smaily with the wrong
value are not corrected. Pinned by `SubscriberPayloadBuilderTest` and
`SubscriberSyncFieldSelectionTest`.

### CON-304 — A product the catalog import cannot load fails alone (2026-11-13)

**Context:** CON-302 left one gap ("Not covered" above): the catalog import
loads each product while it queues it, before the flusher, and a Throwable
there marked the whole import failed (PRO-3890). One broken product therefore
stopped the import at the same place on every run.
**Decision:** `CatalogBackfillJob::enqueue_record()` catches a Throwable per
parent post around loading and building its rows (the multilingual check,
`wc_get_product()`, the variation fan-out, a trashed unit's captured object).
- **A database error is told apart by `$wpdb->last_error`:** `$wpdb` never
  throws — a failed query sets `last_error`, and the next query clears it —
  so a Throwable with `last_error` set comes after a failed query (e.g.
  WooCommerce's "Invalid product." when the read came back empty). It is
  thrown on and stops the import as before (PRO-3890). The queue writes run
  outside the catch, after every row of the post is built, so a broken
  variable product queues no partial set.
- **Otherwise the product fails alone, in the CON-302 shape:** one queue row
  for the parent post id — `catalog.delete` when the post is trashed, else
  `catalog.upsert`, no captured object, the run's mark — marked failed with
  `<Class> at file:line` (never the message, CON-301) and `last_response
  {outcome: "not_built"}`. It shows in the Event Log like a CON-302 row. It
  is never sent on this run, so `sent_count` leaves it out (CON-248);
  `processed_count` counts it like every enumerated post.
**Rationale:** the same product throws again on every run, so stopping the
import gains nothing. A queue row is where support already looks for a
record that did not reach the engine, and reusing the CON-302 row keeps one
reading of "not built". The import's own `error_message` holds one reason
for a stopped import and is not shown for a completed one.
**Limits:** Retry in the Event Log runs the row as the live sync would run
that id: right for a simple or trashed product; for a published variable
product it builds the parent, not its variations — Import now, once the
product loads again, is the full fix. A database error that throws nothing
(a product that loads as `false`) is unchanged: a published one is skipped
(CC.4), a trashed one gets the PRO-1498 tombstone.
**Alternatives:** listing the products on the import's state row, as the
contact import does (`OPTION_REFUSED`, CON-302) — rejected, the catalog
import's panel shows no such list and a new option or column was not asked
for; catching around the whole of `enqueue_record()` — rejected, it would
also swallow a throw from the queue write.
**Relationships:** CON-302, PRO-3890, CON-301, CON-248, PRO-1506. Pinned by
`CatalogBackfillJobTest` and `RecEngineImportStopTest`.

### CON-291 — A background upgrade error stays out of the queue run; the schema gate reads the column (2026-11-13)

**Context:** since CON-282 the upgrade also runs on
`action_scheduler_before_process_queue`. An exception from `Activation::run()`
there escaped into Action Scheduler and ended the whole queue run — every
plugin's actions — on every run until the upgrade succeeded (audit
2026-11-04 L1). And `Migrator::schema_ready()` read only the stored version:
dbDelta reports nothing, so a store whose database refused migration 013's
`ALTER` recorded 13 without `sent_count`; the imports could not start and the
sequence and progress checks re-armed forever, about 1 500 empty actions a
day, with nothing shown (audit L2). Nothing was sent wrongly either way.
**Decision:**
- The queue-run hook calls `Bootstrap::maybe_run_upgrade_in_background()`: it
  catches any `Throwable` and logs its class and file:line, never its message.
  The lock is released in `finally` and the version stamp stays last, so it
  is not written and the next run retries. `admin_init` keeps throwing — that
  request is the site owner's, and a hidden error there would only show in a
  debug log.
- `schema_ready()` = version reached AND the column exists: one
  `SHOW COLUMNS … LIKE 'sent_count'`, remembered for the request (cleared by
  `migrate()`); a read error is not remembered and counts as neither ready
  nor failed. `schema_failed()` = version reached, column missing.
- When it has failed: the import tick ends its chain; the sequence check and
  the history-progress check do not re-arm, and their hourly re-arm
  (`ensure_check_scheduled()` / `ensure_scheduled()`) skips — so the bound is
  zero background actions until the column exists, after which the hourly
  registration re-arms them and the stored sequence goes on. The Products,
  Customers and Orders cards show the failed state with "This import cannot
  run: the plugin did not finish its database update. Contact Smaily
  support.", and Import now answers 500 `schema_incomplete` with the same
  text, before any history import begins.
**Rationale:** the throw was narrow (an Action Scheduler store that cannot
save), but its reach was the whole site's background work. The card is where
the merchant meets the stuck import; an admin notice on every screen would be
louder than a problem that sends nothing wrong. No later upgrade re-runs a
recorded step, so waiting cannot help; the fix is a human one (support adds
the column or grants `ALTER`).
**Alternatives:** catch on `admin_init` too (rejected: hides the error from
the person who can act on it); bound the waits by a count (rejected: still
fires actions for a state no wait can fix); roll the stored version back so
the next update re-runs 013 (rejected: the next update may be weeks away, and
it rewrites the Migrator's bookkeeping for one column); a NotificationManager
notice (rejected above).
**Relationships:** CON-282 (the gate and the hook), PRO-2434 (lock, stamp
last), CON-248 (`sent_count`). The contacts card is not covered (it reads the
same row; follow-up). Pinned by `tests/Unit/DB/MigratorTest.php`,
`tests/Unit/BootstrapTest.php`,
`tests/Unit/Smaily/RecEngine/Backfill/ImportsOnConnectTest.php`,
`tests/Unit/Smaily/RecEngine/Backfill/HistoryProgressTest.php`,
`tests/Unit/REST/BackfillEndpointTest.php` and
`tests/Integration/RecEngineSchemaGateTest.php`.

### CON-203 — A per-language workflow is found whatever form its language code is stored in; TranslatePress carts record the shopper's language (2026-11-13)

**Context:** the workflow mapping stores each row under the code the
multilingual plugin lists (TranslatePress: locales such as `en_GB`); every
send path looks the row up with the short code `ContactLanguageResolver`
returns (`en`). On a TranslatePress store a per-language row never matched,
so the email went through the fallback row or not at all. Separately, the
TranslatePress adapter's `get_current_language()` returned the store's
default language, so PRO-4253 recorded no cart language on TranslatePress.
**Decision:**
- Normalise on lookup only. `Router::find_mapping()` keeps its exact query;
  when it finds nothing (and the code is not `default`), it reads the
  trigger's rows in saved order and takes the first whose code reads the same
  through `ContactLanguageResolver::normalize()`, now public static — the one
  normaliser for both sides. Then the fallback row, as before.
- Nothing is normalised on write and no row is migrated: the settings screen
  matches rows against the plugin's listed codes, and rows on real stores
  keep working as stored.
- `TranslatePressAdapter::get_current_language()` returns TranslatePress's
  `$TRP_LANGUAGE` global (set on `plugins_loaded` from the request URL's
  language slug, the default language when there is none; read by
  TranslatePress's own `locale` filter), else the store default as before.
  `CartHookHandler` records it like WPML's and Polylang's (the PRO-4253
  exclusion is removed). The resolver stays context-independent (F3-47).
**Rationale:** one comparison rule in one place; a short-code store keeps
the same first query, so its behaviour cannot change; existing long-code rows
start matching without an upgrade step.
**Alternatives:** normalise on write (rejected — breaks the settings
screen's row matching and needs a migration of stored rows); a SQL `LIKE`
rule (rejected — a second copy of the normaliser); translate the short code
back to a listed long code through the detector (rejected — depends on the
plugin's language list at send time).
**Relationships:** F3-47, PRO-4253, PRO-3187 (transactional lookup uses the
same `find_mapping()`). Two rows of one language (`en_GB` and `en_US`): the
first saved wins — the resolver cannot tell them apart either. A WPML code
such as `pt-br` now also matches the resolver's `pt`. An AJAX or REST cart
request whose URL has no TranslatePress language slug records the default
language — TranslatePress's own answer for that request. Pinned by
`RouterTest`, `TranslatePressAdapterTest`, `CartHookHandlerTest` and
`tests/Integration/CartPipelineTest.php`.

### CON-286 — An import state the database cannot read is an error; the orders window is asked once (2026-11-13)

**Context:** CON-282 made `AbstractBackfillJob::read_state()` tell a database
error (false) from "never ran" (null), but three readers still took false for
"nothing there". The status route checked only null and passed false to
`is_stalled( string, array )`: a TypeError, a 500 on every card whose row did
not read — the Contacts card even with CON-291's reason, which covers only
the three Campaign Intelligence cards. The nightly product list read the
products import through `is_running()`, which answers false for an unreadable
row, so it could send a list while an import ran. The contact import's
`start()` did not check its INSERT, so a failed write still returned the old
row's id and the daily refresh scheduled a batch for it. And the orders
import built a new history window — one engine ping — for any cursor that did
not read as a window, on every batch whose cursor write did not land.
**Decision:**
- **Status route:** `read_state()` false answers 200 with `status: failed` and
  "The import status could not be read from the database. Try again in a few
  minutes." for all four cards. The cards already show a failed status with
  its reason, so no UI change; the route writes nothing.
- **Nightly product list:** `CatalogManifest::import_active()` answers null for
  an unreadable products row, and the night is skipped with a debug line —
  the existing rule for a running import (no row, nothing sent). Not a failed
  row: the next night reads again, and a failed row would show the merchant a
  database hiccup they cannot act on.
- **Contact import start:** `BackfillJob::start()` returns 0 when its INSERT
  fails, as `AbstractBackfillJob::start()` does since CON-282. The REST route
  already answers 500 `start_failed` on 0; the daily refresh now schedules no
  batch and the next daily tick tries again.
- **Orders window — fail, not rebuild:** `OrderBackfillJob::next_page()`
  throws `UnexpectedValueException` for a cursor that is not a window; the
  batch marks the run failed with the error type and line (PRO-3890) and the
  tick chain ends. Only `start()` asks the engine for the window, once a run.
**Rationale:** an unreadable state is not an answer, so no reader may act as if
it were "idle", "not running" or "started". For the orders cursor, a rebuilt
window would not match the run's `total_count` or its §25 report, and it
restarts from the newest order anyway — the same as Import now, without the
new history import. Since CON-282 a cursor write that does not land ends the
run, so a rebuilt window could only ever be asked once per run; failing makes
that guarantee structural and visible.
**Alternatives:** a new card status for "unreadable" (rejected: two UI paths
for one message; the failed status already carries a reason); fail the
manifest's row (rejected above); persist a rebuilt window at once (rejected:
the window would still differ from the run's total and §25 report).
**Out of scope:** `ImportsOnConnect::start()` and `CatalogImportOnConnect` read
`is_running()` too (unreadable = not running); their start then fails on the
same database and schedules nothing (CON-282), so they are left as they are.
A 3.20 orders run still running with a bare-id cursor on an update straight to
this release now fails; that store's one-time after-update start (CON-247)
starts the orders import again with a new window, and anywhere else Import
now does.
**Relationships:** CON-282, CON-291, PRO-3890, PRO-3886, PRO-3987. Pinned by
`tests/Unit/REST/BackfillEndpointTest.php`,
`tests/Unit/Smaily/BackfillJobTest.php`,
`tests/Unit/Smaily/RecEngine/CatalogManifestTest.php`,
`tests/Unit/Smaily/RecEngine/Backfill/OrderBackfillJobTest.php`,
`admin/src/components/steps/Step2Subscribers.backfillCopy.test.tsx` and
`tests/Integration/RecEngineSchemaGateTest.php`.

### CON-305 — The contact import lists the customers it could not read apart from Smaily's refusals (2026-11-13)

**Context:** since CON-302 the contact import skips a customer whose payload
cannot be built and adds it to `OPTION_REFUSED`, the list of customers Smaily
refused for good (PRO-3988). The panel's "Smaily refused N customers" then
counted customers Smaily never saw, and told the merchant to fix data that
Smaily had not judged.
**Decision:** a second option, `BackfillJob::OPTION_UNREADABLE`
(`smly_plus_contact_import_unreadable`, autoload off), with the same shape,
cap (20 listed, `count` the total) and rules as `OPTION_REFUSED`; `start()`
clears both. The status route returns it as `unreadable` beside `refused`, and
the panel shows two lines, each with its own list and "…and N more.":
"Smaily refused N customers…" and "N customers could not be read from your
store, so they were not imported:". The personal-data eraser removes the user
from both lists; the integration `EnvScrub` flushes both.
**Rationale:** counted apart at the source, the two numbers stay right without
the panel guessing from a reason's text. A second option rather than a `kind`
per entry keeps each list's cap its own, so 20 refusals cannot hide every
unreadable customer, and the eraser and the route read one shape.
**Alternatives:** a `kind` field per entry in one option (rejected: one shared
cap, and every reader filters); tell the two apart by the reason's
`Class at file:line` shape (rejected: a guess on text).
**Out of scope:** a list stored by 3.22.0 keeps its mixed entries until the
next run's `start()` clears it.
**Relationships:** CON-302, PRO-3988, PRO-3906 (eraser). Pinned by
`tests/Unit/Smaily/BackfillJobTest.php`,
`tests/Unit/REST/BackfillEndpointTest.php`,
`admin/src/components/steps/Step2Subscribers.backfillCopy.test.tsx` and
`tests/Integration/RecEngineGdprTest.php`.

### CON-312 — The nightly product list lists a product it cannot load as out of stock (2026-11-13)

**Context:** the §3c manifest (PRO-3859) must name every product the store
has; the engine tombstones each sku missing from it (`in_stock=false`,
`recommendable=false`), and a later manifest corrects only `in_stock` —
`recommendable` is recomputed only on a §3 upsert. §3c forbids a partial list
and has no keep flag. One product that threw while it was loaded failed the
whole night (nothing sent, on every night). A published product that
`wc_get_product()` returned as nothing (the CC.4 gap) and a variation that
loaded as nothing in `expand()` were silently left out, so the engine
tombstoned them every night.
**Decision (Erkki, 2026-11-13, option a):** such a product is listed from
its database ids alone, `in_stock=false`, and the rest of the list is sent.
`CatalogBackfillJob::post_manifest_items()` catches a Throwable per
enumerated parent post; the fallback (`not_loaded_items()`) lists, through
`CatalogPayloadBuilder::manifest_item_unresolvable()` (=
`SkuResolver::resolve_id()`, which needs only the id and the detector), the
post's published and private `product_variation` children when its
`product_type` term is `variable` (what `expand()` would list), else the
post itself. A variation that loads as nothing is listed the same way under
its own id (`CatalogPayloadBuilder::expand_by_id()` keeps it as null;
`expand()` still leaves it out for the import and the live sync). A debug
line names the id with the error class and file:line, never the message
(CON-301). The night the product loads again, the list carries its real
stock. Still a failed night (nothing sent, the PRO-3987 row failed): a
Throwable while `$wpdb->last_error` is set (CON-304's rule), a failed read in
the fallback, and a multilingual detector that throws — without it the
canonical sku cannot be worked out.
**Guard (Erkki, 2026-11-13):** when more than 20% of the products the list
covers went through that fallback, the night's list is not sent: the
`catalog.manifest` row is marked failed with the counts in plain words, its
stored answer is `{outcome: "skipped", reason: "too_many_unloadable",
unloadable, products, limit_percent}`, and a debug line gives the counts. At
or below 20% the list is sent. One constant,
`CatalogManifest::MAX_UNLOADABLE_PERCENT` = 20 — the same figure as the
engine's own §3c truncation guard, which removes nothing when a list would
remove more than 20% of the live catalog. Products are counted, not skus:
enumerated parent posts, a translation collapsed into its canonical not
counted again; a product counts as unloadable when it went through the
fallback (it threw, or a published one loaded as nothing). A variation that
loads as nothing does not make its product unloadable, and a trashed
product that loads as nothing (the PRO-1498 path) is not counted as one.
**Rationale:** `in_stock=false` keeps the row and its `recommendable`; a
tombstone would need a §3 upsert to undo. `in_stock=false` and not the
`_stock_status` meta: the product's state is unknown, and out of stock is
the side that cannot recommend a product a shopper cannot buy. One
enumeration stays (PRO-3859): the fallback runs only for a post the import's
own walk enumerated, and the collapse check runs first, outside the
fallback, so a translation never overrides its canonical's item. The guard:
a few broken products are product faults, but so many failures point at a
fault in the store (a broken plugin or filter) that would otherwise send a
large part of the catalog out of stock — the same reasoning as the engine's
own truncation guard, so the same figure. The variation-children
read (and the `product_type` term read) is the only extra read: the walk
enumerates parent posts, and a variable product's variations exist only as
its children, so without it a broken variable product's variations would be
left out — and tombstoned.
**Limits:** the import is unchanged — a published product that loads as
nothing is still not sent (CC.4), one that throws fails alone (CON-304). A
variable product with one variation that throws (rather than loading as
nothing) is listed whole from the database, all its variations out of
stock. A fault that breaks 20% of the products or fewer still sends them
out of stock for the night.
**Alternatives:** (b) fail the night as before (rejected: one product stops
the list every night); (c) read `_stock_status` for the fallback (rejected:
the product's state is unknown); leaving the product out (rejected: the
engine tombstones it).
**Relationships:** closes the CC.4 gap for the manifest (F3-38); PRO-3859,
PRO-3987, CON-304, CON-301, PRO-1498 (`resolve_id()` tombstone). Pinned by
`tests/Unit/Smaily/RecEngine/Backfill/CatalogBackfillJobTest.php`,
`tests/Unit/Smaily/RecEngine/CatalogPayloadBuilderTest.php` and
`tests/Integration/RecEngineCatalogManifestTest.php`.

### CON-311 — The design window mints a frame link each time and waits for the page's `ready` (2026-11-13)

**Context:** since CON-288 "Edit design" shows the engine's §22 design page in
a window over the admin. That link keeps its session in a cookie, and a
browser that blocks third-party cookies (Safari by default) may refuse it
inside the frame: the page then says so and nothing else. The window could
not tell that from a slow page, so it pointed at "Open in a new tab" after
8 seconds. Contract v1.31.0 §22 adds `display: "frame"` (the session lives in
the page), the `ready` and `changes` (`unsaved`) messages and Embedding
rule 6. Erkki approved this design on 2026-11-13.
**Decision:**
- **One frame link per opening:** the design-link route takes `display`
  (`frame` | `tab`, any other value refused with 400 by the route's schema)
  and passes it on as §22 `display`. The window mints `frame` every time it
  opens; "Open in a new tab" (and the tab used where the window is not
  offered) mints `tab`. The frame's `src` is set once and never reloaded —
  a reload ends a frame link's session.
- **No `frame_origin`:** the window is offered only when `frameable()` holds —
  the site URL is https and has the admin's own origin — which is rule 1 (a),
  the origin the engine already allows. An admin on another origin still
  gets the new tab.
- **`ready`, not `load`:** the loading state lasts until the page posts
  `ready`; 20 seconds after the frame gets its link without one, the window
  says "The design page did not open." and offers "Open in a new tab". A
  later `ready` removes the offer. The iframe's `load` event is not used: it
  fires for an expired link and for the refused-cookie page too.
- **Unsaved changes:** the window keeps the last `changes.unsaved` (false
  until the first). Esc, the close button and a click on the darkened page
  ask "Close without saving?" (`window.confirm`, as elsewhere in the admin)
  while it is true. `closed` closes at once — the page asked its own
  question first; `saved` reads §23 again, as before.
- **Rule 6:** the window covers the admin with a 16 px margin (at least
  1024 × 640 wherever the screen is that large); the iframe carries
  `allow="clipboard-read; clipboard-write; fullscreen"` and
  `referrerpolicy="no-referrer"`, and no `sandbox`. Messages still count only
  from the engine origin.
**Rationale:** a session in the page is the only way the frame works where
third-party cookies are blocked; `ready` is the only signal that tells a
working page from a refused or expired one.
**Not covered:** "Open in a new tab" in the header closes the window without
asking about unsaved changes — a confirm before `window.open()` can outlast
the click's pop-up allowance. Whether the page saves in Safari is human
acceptance (Erkki); the tests prove the mechanics.
**Relationships:** CON-288 (the window; its 8-second hint is replaced),
CON-173 (the tab). Pinned by
`admin/src/components/steps/EmailDesigns.test.tsx`,
`tests/Unit/REST/EmailDesignsEndpointTest.php` and
`tests/Integration/EmailDesignsTest.php`.

### Plugin Check 2.2.0 inlined-React errors accepted for 3.23.0 (Erkki, 2026-11-13)

**SUPERSEDED by "CON-314 — The admin bundle uses WordPress core's React"
(2026-11-19):** the admin bundle no longer carries React, so the three ERRORs
are gone and the gate expects 0 ERRORS again. Kept as the record of why
3.23.0–3.24.1 shipped with them.

**Context:** Plugin Check 2.2.0 adds a check that reports 3 ERRORs on
`dist/admin/admin.js`: `inlined_react`, `inlined_react_dom` and
`inlined_react_jsx_runtime` ("the bundled copy predates React 19 and will
likely break when WordPress upgrades to React 19"). The after-3.22.0 audit
(#339, M1) found them; the released 3.22.0 asset gives the same three under
2.2.0, so they are not from that delta. The gates up to 3.22.0 ran Plugin
Check 2.1.0, which has no such check.
**Decision:** accept the three ERRORs for 3.23.0. The release gate expects
exactly 3 ERRORs (these three, on `dist/admin/admin.js`) and the 17 accepted
WARNINGS; any other finding still stops the release.
**Rationale:** the admin bundle carries its own React 18.3 (`package.json`
`react` / `react-dom` `^18.3.1`) and takes only `wp.i18n` from WordPress
(`admin/wizard.php` enqueues it with the single dependency `wp-i18n`;
`admin/src/lib/i18n.ts` reads `window.wp.i18n`). It shares no component with
WordPress's React, so a WordPress move to React 19 does not change the React
the admin runs on — no clash today. The cost is the review signal (an ERROR
reads as a defect to a reviewer or a merchant who runs Plugin Check) and the
bundle size React takes from the 250 KB gzip budget.
**Alternatives:** build the admin bundle against WordPress's React
(`wp-element`) before 3.23.0 — rejected for this release: it needs its own
compatibility check on the oldest supported stack (WordPress 6.6), so it is
planned work, not a release fix.
**Relationships:** follow-up Story CON-314 "The admin screens use WordPress's
own React instead of bundling a copy" — when it lands, the gate expects
0 ERRORs again. Audit report
`docs/audits/SECURITY_CODE_QUALITY_DELTA_AUDIT_2026-11-13_AFTER_3.22.0.md`
(M1); CLAUDE.md "Running PCP" records the expected counts.

### CON-321 — A store with no connected Smaily account is invited to connect one (2026-11-17)

**Context:** about 2,000 sites run the plugin and about 90 have a connected
Smaily account (installation reports, 2026-11-16). A store with no connected
account heard nothing from the plugin, so no one there was invited to start
using Smaily or to come back to it.
**Decision:** one dismissible `notice-info` admin notice from
`NotificationManager` (key `smaily_not_connected`). Erkki, 2026-11-17: it is
shown on the plugin's own admin pages and as one notice across the WordPress
admin, and a dismissal hides it for 90 days.
- **Condition:** no main Smaily marketing account —
  `ReportBuilder::main_credentials()` is null, the installation report's rule
  (default account, else a Mode A language account; a Transactional account
  alone does not count). The notice calls that method; there is no second
  copy of the rule. The Campaign Intelligence connection plays no part.
- **Who and where:** users with `Constants::CAPABILITY` (`manage_options`),
  on every admin screen, the setup wizard and Settings included (Erkki,
  2026-11-17 — the first draft left the wizard out because its first step is
  the connect form; Erkki wants it there too).
- **Dismissal:** per site, in the same `smly_notice_dismissed` timestamp map
  as the other notices, read with a per-notice cooldown
  (`INVITE_DISMISS_COOLDOWN` = 90 days; the others keep 24 h). A timestamp
  option with `autoload=false`, never a no-expiry transient (PRO-2433).
  Connecting an account removes the notice at once.
- **Links:** "Connect your Smaily account" →
  `admin.php?page=smaily-connect-settings#connection` (Settings sends a store
  whose setup is unfinished to the wizard); "Create a Smaily account" →
  `Constants::SIGNUP_URL` = `https://www.sendsmaily.net` (Erkki's URL "for
  now", 2026-11-17 — one constant, so a later URL is a one-line change); "User
  guide to create API credentials" → `Constants::docs_url()` + `#step1`, the
  label and target the wizard's connect step already uses. The guide says
  where the credentials are: settings (gear icon) → Integrations, the menu
  name the wizard's own help text uses ("the “Integrations” tab"); the docs
  site said `Settings → API` and is corrected with this change.
- Nothing is sent to Smaily for this (guideline 7 — an unconnected store
  sends nothing), and no e-mail goes to the store.
**Rationale:** the existing notice machinery already has the capability
check, the nonce'd dismiss link and the per-site dismissal store, so the
invitation is one more notice there, not a new mechanism. Per site matches
every other notice: the decision belongs to the store, and one administrator
dismissing it for the site is the quiet behaviour the wordpress.org
guidelines ask of admin notices (dismissible, limited, no nag).
**Alternatives:** per-user dismissal (user meta) — rejected, no other notice
here works that way; a notice on the plugin pages only — rejected by Erkki's
decision; leaving the wizard out (the first draft) — reversed by Erkki; a
sentence in the notice on where the credentials are — rejected to keep the
notice short, the guide link carries it.
**Relationships:** CON-290 (installation report, the same "connected" rule),
PRO-2433. Pinned by `NotificationManagerTest` (unit) and
`SmailyInviteNoticeTest` (integration). Erkki approved the EN and ET text
on 2026-11-17.

### CON-323 — Every key starts with the connection's prefix (2026-11-17)

**Context:** a spa connects three WooCommerce shops (and a till) to ONE
Campaign Intelligence store. Each shop numbers products and orders from 1, so
`woo-101` and order `1234` of one shop overwrite another's (`(tenant, sku)`,
`(tenant, external_order_id)`), and each shop's nightly §3c list tombstones the
other shops' products. Contract v1.33.0 (engine INT-285) gives each new
connection a code prefix at the setup exchange (`c<N>-`, `^c[1-9][0-9]{0,3}-$`)
and scopes §3b/§3c to the calling connection; a key outside it is refused as
`connection_prefix_mismatch`.
**Decision (Erkki, 2026-11-17):**
- The exchange sends `capabilities: ["connection_prefix"]` and, when the store
  has one on record, `connection.previous_prefix`. `config.connection.prefix`
  is stored in its own option, `smly_rec_connection_prefix`
  (`RecEngineSettings::OPTION_CONNECTION_PREFIX`, autoloaded). A missing
  `config.connection` is `""`; any other value than `""` or `c<N>-` refuses
  the exchange (`ExchangeResult::KIND_PREFIX_INVALID`, shown as
  `engine_unreachable` with a plain reason) — a garbage prefix is never stored.
- Every ping (`Client::ping()` → `RecEngineSettings::note_ping()`) stores the
  ping's prefix when it differs: the engine's operator may move a key to
  another prefix before its first data. A ping without the block changes
  nothing; a malformed value is ignored with a debug line that names no value.
- Disconnect keeps the option, so the next exchange reports it as
  `previous_prefix` and the engine gives the same prefix back (a wrong "new"
  prefix would duplicate the shop's history). A successful exchange overwrites
  it; uninstall deletes it with every `smly_rec_*` row.
- One accessor, `RecEngineSettings::connection_prefix()` (`""` when not
  connected), read through `SkuResolver::prefix()`. `SkuResolver` puts it in
  front of `resolve()`, `resolve_id()`, both `resolve_order_item()` keys and
  `product_group_id()` (`c2-woo-101`, `c2-woo-oi-88`, `tags.product_id`
  `c2-101`); `OrderPayloadBuilder` in front of `external_order_id`. Catalog,
  manifest, order lines and browse all reach it through those builders.
- A key stored on a queue row (a `catalog.delete` tombstone, a
  `catalog.remove` id) and a browse `sku` from a page a full-page cache kept
  are put under the CURRENT prefix at send time — `SkuResolver::reprefix()`
  drops a leading `c<N>-` before our own key shape (`woo-…` or a bare id) and
  adds today's, so a key is never prefixed twice (`IngestFlusher`,
  `CatalogRemoveFlusher`, `BeaconEndpoint`). Same idea as PRO-1506's
  flush-time repair.
- §3b `errors[]` (v1.33.0, an id outside the connection) marks that row FAILED
  with the field only (`d6_item_error field=product_ids`, CON-301).
- §15: a slot is rendered by its `external_id` only; the sku is opaque and is
  never taken apart (`SkuResolver::product_id_from_key()` is gone). On a
  prefixed connection a slot whose sku is not under the prefix names another
  shop's product — its `external_id` is THAT shop's id — and is dropped. On a
  connection without a prefix only a sku in the plugin's own `woo-` namespace
  is the store's own (`SkuResolver::is_own_key()`, pre-3.24.0 audit L4): a
  prefixed shop of the same engine store sends `c<n>-…` skus, which start with
  `CONNECTION_PREFIX_SHAPE`, never `woo-`.
- Customers carry no prefix (they merge by email); no website code is added.
**Rationale:** the prefix goes on in the existing single builders, so there is
no second copy of the key rule. With `""` (every connection made before 1.33.0,
and every connection until the engine switches assignment on) each wire
payload is byte-identical to before — the whole existing unit and integration
suite runs with `""` and is unchanged.
**Alternatives:** a raw-key capture on queue rows with the prefix added only at
send (rejected: changes the stored shape of every `catalog.delete` row and
needs a no-prefix build mode in the resolver); parsing the prefix out of a
slot sku on the storefront (rejected: §15 says treat the sku as opaque).
**Relationships:** contract v1.33.0 (synced in #343); the mock enforces the
connection scope per route (`connection_scope()` in `router.php`) and its §3c
sku limit is 72. Live proof is human acceptance: the engine's assignment flag
is off, so every live connection answers `""` today.

### CON-273 — The admin's store totals are kept for five minutes and forgotten when their meaning changes (2026-12-08)

**Context:** every Smaily Connect admin page (Initial setup, Settings,
Dashboard, Log) builds the boot payload, and `EnvDetector::store_totals()`
ran four counts for its `storeTotals` on each load: `count_users()`, the
customer-scope count (`CustomerBackfillJob::count_in_scope()` — a `usermeta`
sub-query and an order sub-query, on legacy storage a `postmeta` join over
the history window), `wc_get_orders()` with `limit -1` (every order id
loaded into PHP) and `wp_count_posts( 'product' )`. On a large store that is
seconds of database time per page view (audit 2026-11-02 L3). Other admin
pages never ran them: `smaily_connect_enqueue_admin_bundle()` returns before
the detector unless the hook suffix names a Smaily Connect page.
**Decision:**
- The four figures are kept in the transient `smly_plus_store_totals`
  (`EnvDetector::STORE_TOTALS_TRANSIENT`) for 5 minutes
  (`STORE_TOTALS_TTL` = 300). A miss counts them once and stores them; a hit
  counts nothing. Five minutes keeps them next to the import's own figures:
  the wizard's "about N will be synced" estimate (`BackfillEndpoint`) and the
  imports' `count_total()` are still counted on each request, and a store
  rarely changes by much in five minutes. A finite expiry keeps the
  transient out of autoload.
- A change of an option that changes which users `engineCustomers` counts
  deletes the transient: `ContactSyncMode::OPTION_SYNC_ENABLED`,
  `ContactSyncMode::OPTION_MODE` (the contact audience) and
  `RecEngineSettings::OPTION_CONFIG` (the history horizon of the customer
  scope). `EnvDetector::register()` (from `Bootstrap::boot()`, every request)
  hooks their `add_option_` / `update_option_` / `delete_option_` actions, so
  every writer is covered — the settings route, the setup exchange, a ping,
  a disconnect. A new option that changes what a count means joins
  `STORE_TOTALS_INPUTS`. The other three counts depend on store data only,
  which the expiry covers.
- What each figure counts is unchanged.
**Relationships:** closes audit 2026-11-02 L3 (the audit recommended "only
when connected, or cache it briefly" — caching keeps `engineCustomers` shown
on a store that is not connected). `EnvScrub::reset()` deletes the transient.
Pinned by `tests/Unit/Wizard/EnvDetectorTest.php` and
`tests/Integration/EnvDetectorStoreTotalsTest.php` (no query on a page outside
the plugin, one count then a hit, a mode save and an engine config forget).

## How to keep this document going

For every new significant technical decision (as part of a sub-PR plan or
discovered along the way):

1. Add a **new entry** in the relevant category (F3-22, F3-23, ...)
2. Follow the 5-field form: Context / Decision / Rationale / Alternatives /
   Relationships
3. Keep it **short** (5-15 lines per decision) — a log entry, not a full ADR
4. ~~At the end of Phase 3, refine~~ — DECIDED (2026-06-11): keep the single
   `DECISIONS.md` file; the ADR-per-file split was rejected (the F-numbered
   log is the working format both agents and humans navigate by)

**What's likely to be added later in Phase 3** (F3-19/20/21 the 3.3 customers
milestone, A-filter, datetime; F3-22 orders + status mapping; F3-23 N-7
AbstractD6Flusher + W2 drift; F3-24 browse-beacon architecture; F3-25 backfill
architecture — all above). F3-28 (GDPR) and F3-29 (Step-4 activation) are now
written in full above.

In each sub-PR's planning phase: "is this decision worth adding to DECISIONS?"
Rule of thumb: **if the rationale requires more than one sentence**, add it.

### PRO-4263 + CON-325 — The block checkout's box and the classic billing email reach the cart before the order (2026-11-17)

**Context:** CON-196 counts a newsletter box ticked in the unfinished
checkout as consent for the abandoned-cart reminder, but only the classic
checkout reported it: the block checkout sent the box only with
`POST /wc/store/v1/checkout`, and placing the order clears the cart tracker.
In "Subscribers only" and "Checkout opt-in only" a new guest on the block
checkout could never get a reminder, even after ticking the box (PRO-4263,
verified on the dev site). In the classic checkout the billing email reached
the store only with an order review, which WooCommerce posts after an
address, shipping or box change — a corrected email was missed and the
reminder went to the old address (CON-325).
**Decision (Erkki, 2026-11-17):**
- The block sends the box to the store when the shopper changes it —
  `extensionCartUpdate( { namespace: 'smaily-checkout-optin', data: {
  user_newsletter } } )` — and the server's
  `woocommerce_store_api_register_update_callback` (registered in
  `Bootstrap::register_woocommerce_hooks()` when the function exists) calls
  `CartHookHandler::on_store_api_newsletter_update()`, which writes the same
  `cart_content` flag as the classic tick (`CartSessionStore::
  set_newsletter_optin()`, through `encode_content()`). Only a JSON `true` is
  a tick; unticking clears it. Same gate as the rest of the tracker. Nothing
  is sent to Smaily, no `user_newsletter` is written and no welcome starts:
  the subscription still comes with the order (`setExtensionData`, as
  before). `CartFlusher::consent_refusal()` is unchanged.
- The classic billing email gets WooCommerce's `update_totals_on_change`
  class (`CartHookHandler::on_checkout_fields()`, `woocommerce_checkout_fields`,
  classes already set are kept, only while cart tracking is on), so typing or
  correcting it posts an order review about a second after the last key — no
  blur needed — and the tracker holds the current address.
- **The class alone was not enough (found while building, decided by Erkki
  2026-11-17):** WooCommerce's checkout script (`maybe_update_checkout`) skips
  the refresh of a text field while a required address field in the same
  section is empty, so a guest who typed only the email and left was still
  not identified (walked on the dev site, WooCommerce 10.7). So
  `CartHookHandler::on_enqueue_scripts()` (`wp_enqueue_scripts`, priority 20,
  after WooCommerce registers `wc-checkout`; only while cart tracking is on)
  attaches one line to `wc-checkout` with `wp_add_inline_script()`: on a
  `change` of `#billing_email` it triggers WooCommerce's `update_checkout`,
  the same event the newsletter box's change triggers. It is an IIFE with no
  global of its own and is no file in `dist/`, so it needs no Vite pass and no
  `check:bundle-scope` line. It fires on `change` (the field loses focus); the
  class covers typing (about a second after the last key) once the address is
  complete. With the address complete, leaving the field after an edit posts
  one more order review with the same address — harmless.
- **The block box is not re-sent when the page loads (Erkki, 2026-11-17):** the
  box always renders unticked, while a tick recorded before a reload stays on
  the cart until the shopper changes the box. That is accepted — no on-load
  sync.
**Alternatives:** record the block tick from `setExtensionData` — rejected:
that data reaches the server only with the order. Hook the Store API
`cart/update-customer` route for the box — rejected: the box is not part of
that request.
**Relationships:** CON-196 (the consent rule, unchanged), CON-202 (the
classic box's class), PRO-4097 (a subscribed customer still sees no box),
PRO-4093 (the welcome still starts only inside `run_as_storefront_optin()`).

### CON-328 — A payment reminder for an order placed at the checkout and left unpaid (2026-11-17)

**Context:** on a one-page checkout, "Place order" creates the WooCommerce
order and sends the shopper to a bank-link (or card) payment. A shopper who
leaves there leaves the order `pending` until WooCommerce cancels it after its
"Hold stock" minutes (default 60), or the gateway marks it `failed`. Cart
tracking ends at "Place order" (a queued cart reminder is withdrawn then,
PRO-1723), so nothing reminded the shopper. Offline methods never wait as
pending: bank transfer / cheque go to `on-hold`, cash on delivery to
`processing`.
**Decision (Erkki, 2026-11-17):** a fourth transactional email, the
**payment reminder** (`payment_reminder`, ET "Maksemeeldetuletus"). It is a
service email: sent from the store's Transactional Smaily account behind the
same `TransactionalGate` (its closed reasons, the PRO-4091 status line), with
no marketing-consent check, no discount code and no recommendations.
- **Settings:** its own switch (`smly_plus_payment_reminder_enabled`), workflow
  rows per language like the other three, and a delay in whole minutes
  (`smly_plus_payment_reminder_delay_minutes`, 5–1440, default 20). The save
  route refuses any other value with a 400 and writes nothing on the tab (the
  PRO-4095 pattern); a stored value outside the range reads as the default. The
  card's hint says the payment link works until WooCommerce cancels the unpaid
  order (its "Hold stock" setting), so keep the wait shorter.
- **The wait is held in Action Scheduler, not in the Event Log (Erkki,
  2026-11-17, after the first version queued a "scheduled" row for every
  checkout order):** the Event Log shows a payment-reminder row only when a
  reminder really goes out (or cannot, see below). On
  `woocommerce_checkout_order_processed`,
  `woocommerce_store_api_checkout_order_processed` and a status change into
  `failed` (that one only for an order created in the last 24 hours —
  `TransactionalEmailHookHandler::PAYMENT_REMINDER_FAILED_MAX_ORDER_AGE_SECONDS`
  — and never for a change WooCommerce marks manual, i.e. one a person made in
  wp-admin, which it announces on `woocommerce_order_edit_status` before the
  status-changed hook; pre-3.24.0 audit L3, Erkki 2026-11-17: bulk-marking old
  unpaid orders `failed` reminded every shopper),
  `TransactionalEmailHookHandler` schedules ONE single action
  (`Smaily\PaymentReminderCheck`, hook `smly_plus_payment_reminder_check`,
  group `smaily-connect-payment-reminder`, in `Deactivation::AS_GROUPS`) at
  now + the delay, carrying the order id only — whatever the order's status
  is then (the gateway sets it after the hook; an older block checkout may
  still read `checkout-draft`). Not for an order whose `created_via` is not
  `checkout` / `store-api` (wp-admin, REST), whose payment method is `bacs`,
  `cheque` or `cod`, or while the reminder is switched off (a non-loggable
  closed reason). ONE per order: the order-meta guard
  `_smly_plus_transactional_payment_reminder_status`, set when the action is
  scheduled.
- **When the wait ends** (`PaymentReminderCheck::run()`): the order is read
  again. Gone, not a checkout order, anonymized by WooCommerce's personal-data
  eraser (`_anonymized`), or no longer waiting for payment (`pending` /
  `failed` + `needs_payment()`, `TransactionalGate::awaits_payment_reason()`)
  → nothing is written, only a debug line with the order id and a reason
  code. Otherwise the gate is evaluated: closed → the same Event Log skipped
  row the other transactional emails leave for a loggable reason (PRO-4091),
  nothing for a switched-off one; open → one `transactional.payment_reminder`
  queue row, due now, which `TransactionalFlusher` sends on its next pass.
- **One send path for every delayed email:** the follow-up email's machinery
  is shared, not copied. `TransactionalFlusher::schedule()` (was
  `schedule_follow_up()`) writes the row through `EventQueue::
  enqueue_scheduled()` with the caller's delay (the follow-up's days; 0 for
  the reminder); `scheduled_at_due()` (was `follow_up_at_due()`) re-reads the
  order, re-evaluates the gate and asks `TransactionalGate::due_reason()` —
  the follow-up's status rules or the reminder's "still waits for payment".
  `SCHEDULED_EVENT_TYPES` drives the rest: dating a finished row from its
  send (CON-169), no fail-open, retryable.
- **Safety net at send time:** a reminder row whose order stopped waiting in
  the minute between the action and the flush is finished as skipped with
  reason `payment_not_awaited` ("When the wait ended, the order no longer
  waited for payment…"); a gone order `order_missing`. The PRO-4098 rules
  read it as skipped.
- **Personal-data eraser (the CON-275 rule):** the waiting action carries no
  user and no address, only the order id. The eraser cancels the waiting
  action of each of the customer's orders (`PaymentReminderCheck::
  forget_orders()`, `as_unschedule_action()` with the hook, the order id and
  the group, from `GdprHandler::drop_waiting_updates()`; pre-3.24.0 audit L2,
  Erkki 2026-11-17): WooCommerce keeps the order's address on erasure by
  default, and the action would remind it. An order WooCommerce's eraser
  anonymized is never reminded either (see above); a reminder row already
  queued for the address is deleted by the existing queue erasure (PRO-2383).
- **Merge fields:** the existing transactional order fields plus `payment_url`
  = `$order->get_checkout_payment_url()` — on the payment reminder only, as a
  plain URL like `product_url`.
- **"Edit design":** the card carries the key `transactional.payment_reminder`
  (`EmailDesignWorkflows::EMAIL_KEYS` too). The button shows only when the
  engine's §23 list names that key (CON-173), and no engine starter exists yet
  (engine ask INT-289), so today the card shows none; it appears by itself, and
  a pushed workflow is used, once the engine adds it.
- **Unchanged:** the rec-engine order sync (its denylist already skips
  pending/failed — never-paid cancelled orders are CON-329); the installation
  report (its `transactional_emails` feature is `TransactionalGate::
  any_enabled()`, which reads every trigger in `TRIGGERS`, so the reminder
  counts there with no new field — the report contract has no per-email list).
**Rationale:** most checkout orders are paid within minutes; holding the
wait in Action Scheduler keeps them out of the Event Log, and deciding at the
end of the wait (not at the hook, which fires before the gateway sets the
status) is what tells a paid or offline order from an unpaid one. A cart
reminder is withdrawn at "Place order", so a shopper never gets both for one
purchase.
**Alternatives:** a queue row waiting the delay, like the follow-up — the
first version of this change; rejected by Erkki, every checkout order then
left a "scheduled" and then a "skipped" row; a reminder on a status change
into `pending` — not taken (Erkki named the two checkout hooks and `failed`).
**Relationships:** PRO-4095 (follow-up machinery), PRO-4091 (status line,
skipped rows), PRO-4098 / CON-2 (skipped outcome), PRO-1723 (cart reminder
withdrawn at order), CON-173 (Edit design), CON-290 (installation report),
CON-329 (rec-engine, separate). Pinned by the payment-reminder sections of
`tests/Unit/Smaily/TransactionalFlusherTest.php`,
`tests/Unit/Integrations/WooCommerce/TransactionalEmailHookHandlerTest.php`,
`tests/Unit/Smaily/PaymentReminderCheckTest.php` and
`tests/Integration/TransactionalEmailsPipelineTest.php` (the action runs
through Action Scheduler's own runner, `Support\PaymentReminderQueue`).

### CON-326 — The abandoned-cart cutoff is capped at the cart's lifetime minus one sweep (2026-11-17)

**Context:** the "Cutoff time" had a 10-minute minimum and no maximum, while
the sweep deletes a cart with no reminder after its lifetime (24 h, filter
`smaily_connect_abandoned_cart_max_age_seconds`). A cutoff of 1440 minutes or
more never sent a reminder, and one within 15 minutes of the lifetime could
miss its only sweep.
**Decision (orchestrator, 2026-11-17; merged in #347):** the longest cutoff is
`CartAbandonmentSweeper::max_cutoff_minutes()` = the lifetime minus one sweep
interval (`SWEEP_INTERVAL_SECONDS`, 15 min), 1425 minutes by default; it
follows the filter. The WooCommerce-tab save refuses a longer one with 400
`abandonedCartCutoffMinutes` and writes nothing on the tab; the admin field
takes it as its `max` and its hint. **Amended by the pre-3.24.0 audit (L1,
Erkki 2026-11-17):** the save refuses it only while the cart reminder is
switched on (or switched on by that save). With the reminder off the field is
hidden, so a cutoff over the limit — one stored before 3.24.0, posted back as
hydrated — no longer blocks the rest of the tab; the stored cutoff is then
left as it is (not clamped), and the refusal comes when the reminder is
switched on with it, with the field on screen. The limit never falls under
the 10-minute minimum, whatever the filter returns.
**Rationale:** a cutoff that can never send is a silent failure, so it is
refused where the merchant sets it; a hidden field must not block unrelated
settings. Leaving the stored value untouched changes no setting the merchant
did not see.
**Alternatives:** clamp the stored cutoff on load or on a save with the
reminder off — not taken: it silently rewrites a value the merchant set.
**Relationships:** CON-327 (same PR), CON-255 (a switched-off card hides its
extras). Pinned by `tests/Unit/REST/SettingsEndpointTest.php` (1425 saved,
1426 refused with the reminder on, an over-limit cutoff with the reminder off
saves the rest and is not written, a filtered lifetime's limit, the 10-minute
floor of the limit) and the vitest reducer/field tests.

### CON-330 — An order with no billing email is skipped, not sent to Campaign Intelligence (2026-11-17)

**Context:** an order with no billing email (one staff created by phone) was
sent with `customer_email: ''`; the engine requires the field (contract §5)
and refused it on every retry — a red Event Log row the merchant cannot fix.
**Decision (Erkki, 2026-11-17, until the engine takes email-less buyers,
INT-283):** `OrderFlusher` skips it as its fourth terminal skip — marked sent,
nothing POSTed, `last_response` `{outcome: "skipped", reason:
"no_billing_email"}`. The reason reuses the transactional emails' code, so the
Event Log shows the one existing wording ("The order has no billing email
address." / "Tellimusel puudub arve e-posti aadress.") and no new string is
needed. The flusher is the one place the rule lives: the history import still
queues such an order, and the skipped row is not counted in the import's
`sent_count` (a terminal skip never reaches the accepted-row count, CON-248).
`AbstractD6Flusher` gained `$skip_reason`, which a subclass sets before its
`row_to_object()` returns null; the other skips record no reason, as before.

### CON-335 — The queue janitor drains a backlog on a time budget, with one follow-up run (2026-11-18)

**Context:** the pilot's Campaign Intelligence queue held about 2.1 million
rows (2.6 GB): normal days add 30–200 `sent` rows, but the 3.21.0 import loop
(CON-282) added about 3.3 million on 4–5 Nov. `QueueJanitor` deleted at most
20 batches of 1000 rows per status per daily run — 20 000 rows a day, so the
backlog would take more than 100 days to clear. The scheduler-history pass
(PRO-2438) had the same ceiling.
**Decision (Erkki, 2026-11-17: ships in 3.24.0):** one daily run keeps
deleting in batches of 1000 (`BATCH_SIZE`, unchanged) until nothing past
retention is left or its time budget ends — `RUN_BUDGET_SECONDS` = 20, one
budget for both queues and the scheduler history, measured with
`microtime(true)` through the `now()`/`pause()` seams. A 50 ms pause
separates two batches, so replication and other queries get room. A run that
stops with rows possibly left (its last batch was full, or a pass never got
its turn) schedules ONE single action of the same hook, group and
`FOLLOW_UP_ARGS` (`['follow_up']`) a minute later — unless one is already
pending (`AbstractBackfillJob::action_pending()`, pending-only, CON-285). The
daily recurring action is unchanged. `MAX_BATCHES_PER_RUN` stays as a safety
cap, raised to 500 per status per run: the pause alone allows at most 400
batches in the budget, so it binds only if the clock misbehaves, and it then
also schedules a follow-up. A DELETE that fails stops that status (or the
history pass) for this run without a follow-up — the next daily run tries
again — and writes a debug line with the code `delete_failed`, the table and
the status, never `$wpdb->last_error` (CON-277). The ages and statuses are
unchanged but one; `pending` (and `in-progress` in the scheduler) is never
deleted.
**Import rows keep 7 days (Erkki, 2026-11-17, same release):** a `sent` row
of the Campaign Intelligence queue that an import queued goes after
`DEFAULT_IMPORT_SENT_RETENTION_DAYS` = 7 days (filter
`smaily_connect_janitor_import_sent_retention_days`), through the same
batches and budget; live `sent` rows keep 30 days, `failed` rows 90, and the
Smaily queue has no import rows. The 3.21.0 loop's 3.3 million rows on the
pilot were all import rows: with 7 days they clear right after the update,
not in December. An import row is found in SQL, never by reading payloads
into PHP. The ImportRows mark is appended to what the import queues
(`array_merge( $payload, $mark )`), so it has two shapes, two `LIKE`
patterns: `{"import":"…","run":"…"}` alone (customer, order and catalog
upsert rows, which queue an empty payload) and `{"object":{…},"import":"…",
"run":"…"}` (a catalog removal of a trashed product). No live row matches
either: the live sync queues `[]`, `{"object":{…}}` (ending `}}`) or
`{"product_id":"…"}`, and nothing rewrites a payload after the enqueue. A
new import payload shape, or a live payload with an `import` key, must update
`QueueJanitor::import_payload_patterns()`.
**Rationale:** a time budget bounds the run the way the batch ceiling meant
to (Action Scheduler gives a queue run 30 s), while a fast database clears a
backlog many times faster; small batches keep each statement's lock short.
The follow-up's own args keep it apart from the daily action in both checks:
`action_pending()` with the follow-up args never mistakes the next daily run
(always pending) for a follow-up, and Bootstrap's `as_has_scheduled_action(
HOOK, [] )` never mistakes a follow-up for the daily run.
**Alternatives:** a bigger fixed ceiling (still days for a large backlog,
and no bound on run time on a slow database); bigger batches (longer locks);
a self-rescheduling chain without the pending check (runs could pile up when
the daily run and a follow-up overlap).

### CON-343 — A profile field shows the values of the user being edited, never a user named in the request (2026-11-19)

**Context:** a reported information-disclosure issue. `Profile_Settings` chose
whose Gender / Phone / Birthday / newsletter status to print from
`$_GET['user_id']` (`smaily_get_edit_user_id()`), with no ownership or
capability check. On My Account → Account details a logged-in shopper who put
another user's id in the address got that user's values in their own form —
in 3.22.0–3.24.0 the newsletter box only (where the checkout opt-in is on;
PRO-4252 took the other three off storefront forms), all four before that or
where a developer brings them back through `smaily_connect_account_fields`.
On the wp-admin profile, WordPress itself refuses `profile.php?user_id=<other>`
(it reads `$_REQUEST['user_id']` and checks `edit_user`), and WooCommerce
keeps customers out of wp-admin; but a POST to `profile.php?user_id=<other>`
with the user's own id in the body passed WordPress's check (the body wins in
`$_REQUEST`) while the plugin still read the query, so any wp-admin user who
cannot edit others (a contributor, an author) got the other user's values.
**Decision:** the request is never asked whose data to show. The account
details form always reads `get_current_user_id()`. The `show_user_profile` /
`edit_user_profile` callback takes the `WP_User` WordPress passes (the user
the screen was authorized for) and prints nothing unless the viewer
`current_user_can( 'edit_user', $user->ID )` — defence in depth for a plugin
that fires those hooks elsewhere. `smaily_get_edit_user_id()` is removed;
nothing else read it. The save paths were already safe: they take the user
from the WordPress / WooCommerce hook argument and verify the matching nonce.
**Rationale:** the hook already carries the authorized user; a second,
unchecked source for the same fact can only disagree with it.
**Alternatives:** keep `$_GET['user_id']` behind a capability check (still a
second source; WordPress reads `$_REQUEST`, so the two could still differ).
**Relationships:** PRO-4252 (which fields reach a storefront form);
LESSONS 2.34; `ProfileFieldsOwnerTest` (integration) and
`ProfileSettingsStorefrontFieldsTest` (unit).

### CON-345 — The public product RSS feed lists at most 100 products and no password-protected one (2026-11-19)

**Context:** the pre-3.24.1 security review found that the product RSS feed
(`/smaily-rss-feed`, or `?smaily-rss-feed=true`), which anyone can open, took
its `limit` from the address with no ceiling — `-1` loaded every published
product, descriptions run through `do_shortcode` — and listed
password-protected products with their descriptions.
**Decision:** (1) the feed query asks for `has_password => false`
(`Data_Handler::get_products()`; WooCommerce passes the key to `WP_Query`).
(2) `Rss::feed_limit()`, called by `Rss::list_rss_feed_items()`, is the one
place the limit is decided: 1–100 as asked, a missing or 0 limit keeps the
default 50, a negative or larger number gives 100 (`Rss::MAX_FEED_ITEMS`) —
the maximum is Erkki's decision (2026-11-19). The Integrations step's Limit
field now goes up to 100 instead of 250, and the docs site says so.
**Rationale:** 100 products is more than a newsletter shows; a public address
must not make the store load and render its whole catalog. An existing
newsletter address keeps working — category, order_by, order and tax_rate
are unchanged, and a limit over 100 gives 100 products instead of an error.
**Superseded in part by CON-526 (2026-12-17):** the maximum is 250, and a
built feed is kept 15 minutes; the password-protected rule stands.
**Alternatives:** filter password-protected products out after the query
(`post_password_required()`): rejected, a filtered page then lists fewer
products than asked.
**Relationships:** `RssFeedItemsTest` (integration).

### CON-346 — The newsletter block's button style, the notice dismissal and the forms' return address (2026-11-19)

**Context:** three Low findings of the pre-3.24.1 security review. (1) The
newsletter-signup block put its `subscribeButton*` attributes into the
wrapper's `style` with `esc_attr()`, which does not filter CSS, so a stored
value could add declarations (an overlay over the page); and a block saved
without a corner radius read a missing key. (2) The admin-notice dismiss AJAX
action checked the nonce only, and stored any id string in the caller's user
meta. (3) `Helper::get_current_url()` — the default success/failure address of
the newsletter shortcode, widget, block and Elementor widget — was built from
the client's `Host` header.
**Decision:** (1) a colour attribute takes only what the block's editor saves:
a hex colour (3, 4, 6 or 8 digits — the custom colour picker) or
`var(--name)` with an optional hex fallback (the editor's own defaults and the
theme presets, `var(--wp--preset--color--slug)`); the width takes `auto` or a
number with an optional unit (`px`, `%`, `em`, `rem`, `vw`, `vh`, `ch`; the
editor saves `auto` or `100%`); the radius takes a non-negative number. Any
other value falls back to the default (`#000` / `#fff` / `auto` / `0`), and the
radius has a default of 0 in the render's defaults. `rgb()` / `hsl()` are not
accepted: the editor does not save them, and WordPress drops such a
declaration from the wrapper style anyway. (2) The action dismisses only an
id in the notice registry, and only for a user with that notice's capability
(the one `display_notices()` checks before showing it); otherwise it answers
an error and stores nothing. (3) The address is the origin of `home_url()`
plus the path and query of `REQUEST_URI` (an absolute request target keeps
only its path and query).
**Rationale:** each value now comes from the plugin or from a fixed shape, not
from what a client or a stored attribute claims.
**Relationships:** `NewsletterBlockButtonStyleTest`, `NoticeDismissTest`,
`CurrentUrlTest` (integration).

### CON-314 — The admin bundle uses WordPress core's React (Erkki, 2026-11-19)

**Context:** `dist/admin/admin.js` carried its own React 18.3, and Plugin
Check 2.2.0 reports that as three ERRORs (`inlined_react`,
`inlined_react_dom`, `inlined_react_jsx_runtime`), accepted for 3.23.0 only
(the entry above). Every supported WordPress (6.6–7.1) ships React 18.3 as the
core script handles `react`, `react-dom` and `react-jsx-runtime`.
**Decision:** the admin Vite pass marks `react`, `react-dom`,
`react-dom/client` and `react/jsx-runtime` as externals read from the globals
those handles set (`window.React`, `window.ReactDOM` — core maps
`react-dom/client` onto it too — and `window.ReactJSXRuntime`), and
`admin/wizard.php` enqueues the bundle with those three handles as
dependencies (beside `wp-i18n`). The output stays one IIFE. `react` and
`react-dom` move to `devDependencies` (`~18.3.1`, for the tests and types).
`bin/check-bundle-scope.sh` gives the admin bundle the real React modules as
those globals before it loads it, and fails it if React is inlined again.
**Rationale:** the ERRORs go, the admin download shrinks (admin.js
329 958 → 186 224 B raw, 94 998 → 48 959 B gzip), and the admin runs on the
React WordPress loads for its own screens. The handle `react-jsx-runtime`
exists from WordPress 6.6 on (`AdminBundleReactTest` runs on CI's oldest-stack
leg).
**Consequence found on the way:** where `SCRIPT_DEBUG` is on, WordPress serves
React's development build, so `<StrictMode>` (the admin's root) now mounts,
unmounts and mounts each component once — the bundled React was always the
production build. Two hooks then dropped their answer (`useWorkflows`: the
workflow list stayed "Loading workflows…" or lost its error;
`useBackfillProgress`: the stored import run did not show). Both now set their
mounted flag on every mount, and a fetch already in flight keeps its own
outcome; vitest pins both under `StrictMode`. Also with `SCRIPT_DEBUG` on
WordPress 6.6, React's development build logs "You are importing createRoot
from "react-dom"…" once per page (core's 6.6 `react-dom` has no client entry
point to import; 7.1 logs nothing) — a console warning only, accepted. Without
`SCRIPT_DEBUG` (every merchant site) the screens render exactly as before —
compared screen by screen on WordPress 7.1 and 6.6.11.
**Alternatives:** build with `@wordpress/scripts` and its dependency
extraction — rejected: the Vite build, its IIFE rule (PRO-2391) and the scope
check stay as they are; four externals give the same result. Importing
`@wordpress/element` — rejected: a source change in every component for the
same React.
**Relationships:** supersedes "Plugin Check 2.2.0 inlined-React errors
accepted for 3.23.0"; CLAUDE.md "Running PCP" and release step 6 expect
0 ERRORS / 17 WARNINGS; `docs/audits/INDEX.md` records the PCP run.

### CON-350 / CON-351 — The invitation banners: HTML, a Dashboard banner, and a start button behind INT-298 (Erkki, 2026-11-19)

**Context:** marketing designed two invitation banners (Linear GMS-52): one
for Campaign Intelligence (with an upsell variant for a Smaily plan without
API access) and one for a store with no Smaily account. The wizard's step 4
introduction named a price (€250 a month) and told the merchant to contact
Smaily; the no-account invitation was a one-line notice on every admin screen.
**Decision (Erkki, 19 Nov):**
- The banners are HTML and CSS, not the design's PNGs: every visible word is
  a translatable string (EN + ET), the decorative right-hand panel is hidden
  from assistive technology and from narrow screens. One React component
  serves both banners; the Dashboard copy is printed by PHP with a small
  stylesheet loaded only there and only while it shows.
- Campaign Intelligence banner: wizard step 4 and the Campaign Intelligence
  tab always (above the setup link field, which stays); on top of the other
  Settings tabs, closable for 30 days. It replaces the price text. Its button
  is **Contact Smaily**, opening the plugin's existing support link
  (`https://smaily.com/help/` — the old text had no link of its own), until
  the engine can say the self-service start is open (INT-298). That choice
  sits behind one function, `ciStartOpen()`, returning false; CON-175 wires
  the signal and the start window. "Try Intelligence free" is translated now
  and shown by nothing yet.
- The upsell shows when the Smaily account's last answer was 227 (the code
  `ConnectionHealth` stores for the main account); its button opens the
  account's own Smaily address.
- Smaily invitation: a full banner on the WordPress Dashboard, accepted
  despite the WordPress.org guideline 11 risk (admin nags and dashboard
  advertising draw review attention); it is printed on `admin_notices` for
  the `dashboard` screen only, to administrators, until an account is
  connected, and shares the one-line notice's 90-day dismissal — closing
  either hides both. On the plugin's own screens the one-line notice is not
  printed: wizard step 1 carries the (unclosable) React banner. Every other
  admin screen keeps the one-line notice, with Tanel's text (CON-324).
**Rationale:** real text keeps the banners translatable and readable by
assistive technology; one dismissal per invitation means a merchant who
closed it once is not asked again elsewhere; a single start-button switch
keeps CON-175 to wiring.
**Alternatives:** the `welcome_panel` hook for the Dashboard — rejected: it
replaces WordPress's own welcome panel and follows each user's "show welcome"
setting. Showing the one-line notice beside the banner on the plugin's
screens — rejected: the same invitation twice on one screen.
**Relationships:** CON-321 (the invitation notice), CON-324 (Tanel's text),
INT-298 / CON-175 (the start window), GMS-52 (the design).
**Update (Erkki, 20 Nov):** the Campaign Intelligence banner's **Contact Smaily** button opens Smaily's consultation page, `https://smaily.com/consultation/` (`SMAILY_CONSULTATION_URL`), instead of the support link; every other support link keeps `https://smaily.com/help/`.
**Update (Erkki, 1 Dec; CON-324):** the Smaily invitation carries Tanel Rand's approved copy, the same as the Shopify app: the one-line notice opens with "Smaily Connect:" (ET "Smaily Connect: ühenda oma pood, …"); both titled banners (the Dashboard's PHP copy and the React copy) keep the sentence without the prefix, so the "Smaily" title is not repeated (Erkki, 8 Dec); the action labels, Dismiss and the API-credentials line were already the approved words. Links unchanged: Connect → Settings → Connection, Create → `Constants::SIGNUP_URL` (`https://www.sendsmaily.net`).

### CON-175 — "Try Intelligence free" starts Campaign Intelligence from the plugin (Erkki, 2026-10-26 / 2026-11-20)

**Context:** a store that wanted Campaign Intelligence had to ask Smaily for a
one-time setup link and paste it. Contract §21 (v1.16.0, frame mode v1.29.0)
lets the plugin start the store itself with the Smaily API login it already
holds, and v1.34.0 adds `GET /api/v1/onboarding/status`, which says whether
the start is switched on. In production the start is switched off until the
terms are published, so it answers `404` and the status `start_open: false`.
**Decision:**
- The start is called from the plugin's server only (`OnboardingEndpoint`,
  `POST /rec-engine/onboarding/start`): the body carries the Smaily API
  password, which never reaches the browser, an option, a queue row or a log
  line. A store with several Smaily accounts (Mode A languages) sends its
  MAIN account's login — `ReportBuilder::main_credentials()`, the account the
  installation report uses (Erkki, 20 Nov). `language` is `et` for an
  Estonian admin locale, else `en`; `admin_email` is the signed-in admin's.
  One key-less attempt of at most 10 s on `https://intelligence.smaily.com`
  (the start makes one Smaily call before it answers), plus the plugin's own
  10-per-minute ceiling.
- Whether the button shows is read on the server
  (`GET /rec-engine/onboarding/status`, the engine sends no CORS headers),
  with a 3 s single attempt, kept 5 minutes (the engine's `max-age`) in a
  transient with a TTL. Anything but `200 {"start_open": true}` is false.
  The banner asks this route after the page loads — not the boot payload —
  so an admin page never waits on the engine; one request serves every
  banner on the page. A `404` from the start also writes false.
- A frame over the admin only where the admin is on the shop's https origin
  (the design window's rule); otherwise, and when the engine answers without
  `display`, refuses the frame origin or the frame says no `ready` in 10 s,
  the banner offers **Open in a new window** (a new click, so no pop-up
  blocker stops it). Messages count only from the engine's origin; the setup
  link goes to the existing setup-exchange route — the host allow-list,
  `account_mismatch`, the connection prefix and the imports on connect all
  apply unchanged. A frame's connection is shown when the frame closes, so
  the engine's welcome step stays on screen.
- Every answer is shown in the banner itself, with §21's texts (Erkki,
  26 Oct: no extra dialog): 401 → check the login, with a link to the Smaily
  connection settings; 403 (Smaily code 227) → the existing upsell view, with
  §21's sentence as its note; 404 → the button goes, **Contact Smaily**
  returns; 409 → **Open console** (only a console address on the engine
  host); 502/429/no answer → try again shortly, same button; anything else →
  a generic line. Codes only, never the engine's message (CON-301).
**Rationale:** the password stays on the server; the existing exchange keeps
one path to a connection; reading the status after load keeps admin pages
fast.
**Deviations from §21:** §21's WooCommerce sequence opens the modal first
with "Connecting your shop" and shows refusals in it; the plugin shows
"Connecting your shop" and the refusals in the banner and opens the modal
only for the start window (Erkki's same-block rule). The 403 keeps the
upsell's **Log in to Smaily** button instead of §21's "Sign in to Smaily and
see the packages".
**Not live-accepted:** the start is switched off in production, so the mock
engine is the only automated proof; the first real start is human
acceptance once Smaily switches it on. The live status read answered
`200 {"start_open": false}` with `Cache-Control: public, max-age=300` on
2026-11-20.
**Relationships:** CON-350 (the banner and its `ciStartOpen()` stub, now
`ciStartStatus()`), CON-288 / CON-311 (the design window this copies),
CON-247 (imports on connect), INT-298 (the status signal).

### CON-353 — The product RSS feed sends the description as HTML and the title as plain text (Erkki, 2026-11-20)

**Context:** a customer's Smaily newsletter showed product descriptions as
markup (`<strong> Üldinfo</strong> <ul> …`). The feed template put every
value inside CDATA through `esc_html()`, so the description's own HTML went
out as `&lt;strong&gt;…` text and titles as `Pojeng &quot;…&quot;`. The
`esc_html()` came from the January 2025 late-escaping refactor (2a7210b,
upstream PR #27), with no functional reason; up to then (v1.0.0) the feed
sent the rendered description raw inside CDATA, as the legacy Magento
extension did. Smaily's help page "Adding RSS feed to template" shows an
example feed whose descriptions are HTML inside CDATA, and Smaily renders
a whole description as HTML in the email.
**Decision (Erkki, option A):** (1) the description is
`wp_kses_post( do_shortcode( description ) )`, echoed unescaped inside
CDATA through `Rss::cdata()`, which splits a `]]>`; kses drops scripts and
other tags a post may not carry and keeps valid entities such as `&nbsp;`.
(2) The title is plain text (`Rss::plain_text()`: tags stripped, entities
decoded, whitespace collapsed), also through `Rss::cdata()`. (3) Link and
guid use `esc_url_raw()` — `esc_url()` writes `&` as `&#038;`, which a
CDATA section keeps literally. (4) `lastBuildDate` is `gmdate( DATE_RSS )`
and `pubDate` `DATE_RSS`: RFC 822 with English names, a zone and a
4-digit year (the build date was a localized `wp_date()` with no zone).
**Open:** Smaily's RSS tool can also load the first 100 or 500 characters
of the description. Whether it strips tags before cutting is not
documented; that is Smaily's to handle and is to be confirmed in Smaily's
RSS tool after the release.
**Alternatives:** plain text for the description too — rejected, the whole
description is rendered as HTML and would lose its formatting; HTML plus a
plain-text short field — the Smaily RSS schema has no such field
(only `smly:price`, `old_price`, `discount`, `metadata`).
**Relationships:** CON-345 (the same feed's limit); `RssFeedItemsTest`
(integration, parses the rendered feed). Magento v3 (`strip_tags`) and
Shopify (`description(truncateAt: 500)`) send plain text — making the
connectors consistent is a follow-up.

### CON-439 — A shopper who ticks the newsletter box at checkout always reaches Smaily, guest or not (Erkki, 2026-11-26)

**Context:** the "Sync guest-order contacts too" switch
(`smly_plus_contact_sync_include_guests`) sat in front of the checkout tick:
`ContactAudience::should_sync_order_email()` sent a guest only with the
switch on, in consent mode also only with the tick. With the switch off
(its default) a guest who ticked the newsletter box the store showed was
dropped silently — a client in consent mode with the checkout box on hit
it on 3.25.0.
**Decision (Erkki):** a box the store shows must work. (1) A guest who
ticks the box is synced in every mode, whatever the switch says; in
consent and checkout-only as subscribed (`is_unsubscribed = 0`), under
legitimate interest without a status as before (Smaily creates a new
contact subscribed and keeps an existing contact's status — PRO-3609).
*Superseded for legitimate interest by CON-442: a tick is sent as
subscribed there too.*
(2) The switch only adds guests who did NOT tick, which only legitimate
interest sends: Settings and the wizard show it for that mode alone,
labelled "Also sync guest buyers who did not tick the newsletter box".
(3) Consent never sends a guest who did not tick: `ContactSyncMode::
include_guests()` answers false outside legitimate interest, and the stored
value is kept (not deleted) for a switch back. (4) Checkout-only and registered customers are
unchanged. (5) The block checkout now syncs the order contact in the
processed hook (`on_block_checkout_order_processed`, the tick read from the
order meta the request hook writes), not in the request hook: an account
created at that checkout has no customer id at the request hook, so it went
out as a guest too — once a guest's tick always syncs, a second subscribe
beside the account's own consent change.
**Consequence:** the welcome follows contact sync (PRO-4093), so a ticking
guest now gets the welcome in consent and legitimate-interest mode with the
switch off (Erkki approved). Ticks made before the change are not re-sent:
the classic checkout stores no tick on the order, the block checkout stores
`_smaily_newsletter_optin`, and neither the contact import nor the daily
refresh walks guest orders.
**Relationships:** F3-48 (the presets and `include_guests`), PRO-3406 (the
order meta), PRO-4093 (the welcome), CON-196 (the cart reminder's consent
check, which now finds a ticking guest subscribed in Smaily).

### CON-441 — In the account-per-language mode the setup saves the tested fallback account as the main account (2026-11-26)

**Context:** the setup's Connect step unlocks Continue only after a passed
connection test of the main Smaily account (`smailyConnection`). In Mode A
(a separate Smaily account per language, more than one language detected)
the step shows no shared account since sub-PR 2.H.2 — only one block per
language and the "Default fallback account" choice. A language block's test
never counted, so on a store without a saved, verified main account the
step stayed locked; and the save route requires the main account
(`save_connection()`: subdomain + username), which Mode A gave no field for.
Magento asked (CON-441) after building the same gate (CON-417).
**Decision (the issue's acceptance criteria, Magento parity):** the
wizard's main account (`mainAccount()` in `Wizard.tsx`) is, in Mode A, the
fallback language account once its test has passed; otherwise the shared
account, as before. Its passed test unlocks Continue, the rail and Finish,
and the Connect step's save sends its credentials as `smailyCredentials`, so
it is stored as the main (`default`) account — the account F2-8 says
language-less contacts go to. The other modes and a Mode A store whose main
account was saved and verified earlier are unchanged; a passed test of a
language account that is not the fallback does not unlock Continue.
**Consequence:** on a Mode A store that completes the setup this way, the
contact sync, the contact import and every other `default`-account path use
the fallback account. Settings (outside the wizard) keeps its own gate and
save, unchanged.
**Relationships:** F2-6 / F2-8 (Mode A and its default account), PRO-2286
(the stored password), CON-417 (Magento's gate).

### CON-395 — A retried contact sync never marks a contact subscribed after a newer delivered change (2026-11-26)

**Context:** a `contact.sync` row stores the subscription status the store
saw when it was queued (`is_unsubscribed`, consent mode's opt-in/opt-out
and a ticked checkout box) and sends it as stored. A row that fails waits
for its retry (RetryPolicy, PRO-1685) while later rows of the same contact
go out. A shopper who subscribed (that delivery failed) and then
unsubscribed (that delivery succeeded) was marked subscribed in Smaily
again when the first row's retry ran — reproduced in
`StaleContactSyncTest` before the fix. The PrestaShop connector closed the
same defect on 2026-11-21 (fork commit 588d40e); CON-431 makes the rule
cross-connector.
**Decision (the issue's acceptance criteria, PrestaShop parity):** one rule,
`Smaily\StaleSubscription::is_stale()`: a `contact.sync` row that marks the
contact subscribed (`is_unsubscribed` 0) is stale once a LATER row (higher
id = queued later) of the same event type and the same contact
(`EventQueue::contact_key()`, the queue's own key and index) that carries a
status of its own (0 or 1) was DELIVERED (`sent` with a `sent_payload`, the
meaning `withdraw_pending_for()` already uses). Decided on queue data only,
never on a call to Smaily. (1) The Flusher asks it at every attempt, the
automatic retry included, and closes a stale row as skipped — `sent`, no
`sent_payload`, `last_response` `{outcome: skipped, reason:
stale_subscription}` — so the Event Log reads it as skipped, with a
sentence, and the Sent filter leaves it out (PRO-4098 / CON-2). (2) The
Event Log's Retry of a single failed stale row answers 409
`contact_sync_retry_refused` with the same reason and a plain message, and
the list hides that row's Retry (`retry_refusal`, as PRO-1733 does for
confirmations). "Retry all failed" still revives such a row; the Flusher
then closes it as skipped — the Flusher is the backstop, so the bulk route
needs no second copy of the rule. (3) An unsubscribe (`is_unsubscribed` 1)
is never stale — sent late, it can only narrow who is subscribed — as the
sibling connectors send it. A row without a status (a data sync, the
abandoned-cart purchase marker) is never stale, and a later one of those,
or a later change that has not been delivered, makes nothing stale.
**Consequence:** contact syncs that are not superseded go out exactly as
before; transactional, cart and automation rows are untouched. Rows queued
before migration 011 carry no contact key and are not matched, as for
PRO-1723. Who is synced and when a status is sent are unchanged.
**Relationships:** F3-48.6 (the status a consent change sends), PRO-1685
(the retry), F3-44 / PRO-4098 / CON-2 (skipped rows in the Event Log),
PRO-1733 (a refused Retry), PRO-1723 (`delivered`), CON-431 (the
cross-connector rule).

### CON-449 — Storefront recommendations bring a default grid and an add-to-cart button (Erkki, 2026-11-26)

**Context:** PRO-3788 shipped the recommendation cards with WooCommerce's
product-list classes and no plugin stylesheet, so that the theme would
style them. A theme that styles only its own product-list markup does not:
on MiuMjau (Avada) the cart page's "Recommended for you" showed one card
per row, an image about 210 px wide on the left, and no button — it looked
broken. Erkki decided on 2026-11-26 that the plugin brings a small default
style and an add-to-cart button.
**Decision:** (1) `public/css/smaily-connect-recommendations.css`, a static
file (the same for every visitor, so the page stays cacheable), enqueued by
`StorefrontRecommendations::placeholder()` for the block and the shortcode
with the plugin version. Every selector sits in `:where()`, scoped under
`.smaily-connect-recommendations`, so every rule has zero specificity and a
theme rule wins property by property. The layout is floats, as
WooCommerce's own product grid: four across, two at 768 px and below, the
image filling the card. The cards also carry WooCommerce's `first` /
`last` row classes, so WooCommerce's own grid stylesheet fits four in a
row. (2) Each card has a button under its link. A product that passes
WooCommerce's own product-list test for an add straight from the list
(`supports( 'ajax_add_to_cart' )`, `is_purchasable()`, `is_in_stock()`)
gets a link to the cart page with `add-to-cart=<id>` plus the card's
`smaily_rec` + `smaily_ctx=storefront`; any other product (variable, out
of stock, grouped, external) gets the card's own attributed link to the
product page. Text and label are WooCommerce's own (`add_to_cart_text()`,
`add_to_cart_description()`), so no new strings. (3) LandingCapture
captures on `woocommerce_add_to_cart` as well as on `template_redirect`,
once per request: WooCommerce adds the product on `wp_loaded` and, when the
store sends the shopper to the cart after an add (or a filter names
another target), redirects and exits there, before `template_redirect`.
**Rationale:** a purchase that starts from the button must be credited as
one from the card link. WooCommerce's AJAX add (`ajax_add_to_cart`) posts
to `?wc-ajax=add_to_cart` and never requests a URL with the attribution, so
the button is a plain link without WooCommerce's add-to-cart classes and
data attributes, which WooCommerce's or a theme's script would intercept.
A plain link writes the cookies server-side, on the same request and by
the same `resolve()` rules, with no new storefront script (PRO-2391) and
no second capture path. The cart page as the target: full-page caches never
keep it (WooCommerce also sends no-cache headers on an add), so the add and
the capture always reach PHP, which a cached product page with an unknown
query string does not promise. Floats over a CSS grid: a grid on
`ul.products` would combine with WooCommerce's own float widths (22.05 %
of a grid cell) on every theme that keeps WooCommerce's stylesheet; floats
are simply replaced by them. The integration test drives WooCommerce's own
`WC_Form_Handler::add_to_cart_action()` with the button's query and checks
that the recorded cookies equal the card link's at the point WooCommerce
asks for the redirect target.
**Consequence:** the shopper who uses the button lands on the cart page
with the product in it (a refresh of that URL adds it again — WooCommerce's
own behaviour for a non-AJAX add link). A theme that turns `ul.products`
into a CSS grid and leaves the card width unset shows narrower cards; that,
and the look on real themes, is a human check. Supersedes PRO-3788's "no
plugin stylesheet".
**Rejected:** WooCommerce's AJAX button (drops the attribution); the
`/land` route posted from a click handler in `sc-recs.js` (more script, a
race between the post and the add, and a second way to capture); the
product page as the add target (a page cache may answer it without PHP).
**Relationships:** PRO-3788 (the cards; its no-stylesheet clause is
superseded), PRO-3835 (cards after the page, through a store route —
unchanged), F3-46 (attribution is server-side and consent-ungated),
PRO-2391 (no new storefront bundle).

### CON-354 — The engine customer row takes its language from ContactLanguageResolver (2026-11-26)

**Context:** Campaign Intelligence localizes each customer's recommended
product names, links and copy by the customer's `language` (contract §4)
and uses the store's default language when it is absent. The §4 row took
it from `get_user_locale()` — the WordPress profile locale, the admin-UI
language, which F3-47 had already ruled out for Smaily contacts. On the
multilingual pilots few customers had a language in the engine (counts of
2026-11-20: MiuMjau 5 of 6,252, Nanomaxi 405 of 9,048), so customers who
buy in Russian or Latvian got Estonian recommendations.
**Decision:** `CustomerPayloadBuilder` reads `language` only through
`ContactLanguageResolver::for_user()` — the rule the Smaily contact sync
uses: the preferred-language user meta, else the latest order's
`wpml_language`, else the multilingual default, else the site locale;
normalised to the two-letter code (`en_GB` → `en`) and clamped to the
store's active languages. The builder leaves the field out when the
resolver returns `''` (F2-10, absent ≠ empty). Every §4 send builds
through the builder at send time — the live hook, a buyer's order
(CON-246), the customers import and the login job (CON-268) — so no other
path changes. No second resolver and no new source.
**Consequence:** the engine and the Smaily contact get the same language
code. A customer already in the engine gets it the next time it is sent:
the next Customers import ("Import now") for everyone, or a re-send of
that customer (a new order, an account change, a login with consent).
Guest buyers are unchanged: the plugin sends no §4 row for a guest — the
engine learns a guest only from §5 orders, "Guest buyers arrive with
their orders" (§4), and §5 defines no language field — so a guest's
language cannot reach the engine without a contract change. That is an
engine ask, not plugin work. The resolver reads the order language from
`wpml_language` only; a Polylang or TranslatePress order language is not
read (unchanged by this decision; CON-457 adds TranslatePress's
`trp_language`).
**Relationships:** F3-47 (the resolver and its rules), F2-10 (omit an
empty optional field), CON-246 (which customers reach §4).

### CON-455 — The store owner sends a test email and turns test mode off and on from the plugin (Erkki, 2026-11-26)

**Context:** contract v1.37.2 (INT-154) made two engine calls live on
2026-11-26: a test send of a catalogue email (§19) and the switch that takes
it out of test mode and back (§20). Until then the automations screen only
recorded a request ("Activate for real…", CON-172 / PRO-3707) that never left
the plugin, and a Smaily operator switched real sends on.
**Decision (Erkki, 2026-11-26):** each Campaign Intelligence email card keeps
its on/off tick and gets a **Test mode** switch, on by default, worded as test
mode on/off — never as "go live", because the tick already starts the
automation. While test mode is on the card says "The email goes to test
addresses only." and offers **Send test email** with an address field (the
signed-in admin's own email by default) and the note that the address joins
the Smaily list as a test contact. Turning the switch off opens a dialog that
names the email and says it starts going to the store's real customers at up
to 10, then 25 and 50 emails a day; confirming calls §20 `{live: true,
confirmed: true, switched_by: <WordPress user id>}`. A blocked switch (409
`go_live_blocked`) lists the blockers in the plugin's own words. Turning it
back on calls §20 `{live: false}` at once, with no dialog. After every call
the card re-reads §12 and shows the `setup[]` state: test mode, "Sending to
real customers · up to N emails today" (`daily_limit`), a stop Smaily reviews
(`stopped` / `stopped_needs_review`) and the `notice` code
`starts_when_sender_verified`. "Activate for real…", the waiting state and
`realSendsRequested` are removed; the save never sends `test_mode`.
Implementation: two admin routes, `/rec-engine/automations/test-send` and
`/rec-engine/automations/go-live` (`REST\AutomationSendsEndpoint`: signed-in
admin, `wp_rest` nonce, `manage_options`, gated on `sending_allowed()`),
calling the engine through `Client::automation_test_send()` /
`automation_go_live()` on the `automations_test_send` / `automations_go_live`
map keys with `{key}` substituted (`templated_url()`), falling back to
`/api/v1/automations/{key}/test-send|go-live` for a connection set up before
the keys existed. The client makes ONE attempt: a retried §19 502 could send
a second email. The route refuses `live: true` without `confirmed: true`. The
test address is validated (`is_email`) and never stored or logged. The store's
default language (`ContactLanguageResolver::for_guest()`) goes as §19
`language`. Errors reach the admin as the engine's codes only (reasons,
blockers, sender state), never its message text (CON-301); an unknown code
reads "Setup is not complete.". Plugin and transactional emails have neither
control: the section shows only §11 catalogue emails, and the engine answers
404 `unknown_automation` for any other key.
**Rationale:** the contract makes §20 the only way a plugin starts real
sends, and the merchant's confirmation in the dialog is the go-live consent
record (§20 audit) that replaced the written yes of the pilot rule. Keeping
the switch out of the save makes its effect immediate and keeps a later save
from undoing it (§13: a sent `test_mode: true` switches real sends off).
**Alternatives:** keep the switch in the draft and call §20 on save —
rejected: a save that fails half-way would leave the screen and the engine
disagreeing, and Erkki asked for an immediate switch with a dialog; send
`switched_by` as an integer — not possible, §20 types it as a string, so the
WordPress user id goes as its decimal string and nothing else.
**Relationships:** supersedes the request flow of CON-172 and PRO-3707 (in
part); CON-301 (codes, never message text); contract §12, §13, §19, §20.
Pinned by `tests/Integration/AutomationSendsTest.php` (mock §19/§20 with each
refusal, no retry, fallback paths), `ClientAutomationsTest`, the vitest
`EngineAutomationsSection` "test mode and the test email" cases and the
`engine-automations` state tests.

### CON-386 — The first-order email follows the contact-sync mode's consent rule (Erkki, 2026-11-20 via CON-381)

**Context:** the first-order email went out for every registered customer's
first order in all three contact-sync modes, with no consent check and no
read of the contact in Smaily. Smaily creates an address an automation is
triggered for as a subscribed contact, so in "Subscribers only" a buyer who
never subscribed got a marketing email and became a subscriber. The
abandoned-cart reminder already avoided this (CON-196). Erkki decided on
2026-11-20 (CON-381) that the first-order email depends on consent in every
connector.
**Decision:** the first-order email uses the abandoned-cart reminder's rule,
extracted into one class both flushers call: `Smaily\AutomationConsent::
refusal()`. A contact Smaily has as unsubscribed gets nothing in any mode
(`unsubscribed`); "All customers" sends everything else; "Subscribers only"
and "Checkout opt-in only" send only with consent — the account's
`user_newsletter = 1` (consent mode only), the newsletter box ticked at the
checkout of this order, or a subscribed Smaily contact — else
`no_marketing_consent`. The main `Flusher` asks it for an
`automation.first_order` row before the workflow is found (so a stopped
email makes no discount code), reading the contact from the "default"
account. A stopped row closes as skipped with the reason (`sent`, no
`sent_payload`, `last_response` `{outcome: skipped, note, reason}`), so the
Event Log reads it "skipped" with the same sentences as the reminder's and
the Sent filter leaves it out; a read that fails takes the RetryPolicy path
(waits and is retried, never sent blind). `CartFlusher` keeps its
`REASON_*` constants as aliases of the shared ones.
**Design choices:** the row carries the consent inputs at the top level of
its payload, as the cart row does: `user_id` and, when ticked,
`newsletter_optin`. The order's own tick counts as consent for that order's
email — classic from the posted box, block from the `_smaily_newsletter_
optin` order meta the request hook writes (the block processed hook now reads
the tick before it queues the email). Independent of the "Sync contacts to
Smaily" switch, like the reminder (PRO-1742). The welcome is unchanged: it
starts on the shopper's own opt-in (PRO-4093).
**Accepted limits:** one Smaily read per first-order email. A row queued
before this change carries no `user_id` / tick, so in a consent mode it goes
out only to a contact Smaily has as subscribed. Contacts that earlier
first-order emails added as subscribers stay subscribed and read as consent,
as the reminder's residue does (CON-196 addendum). A contact deleted in
Smaily is enrolled again under "All customers".
**Relationships:** CON-196 (the rule, now shared), CON-381 (the
cross-connector decision; Magento and Shopify got the same ask, PrestaShop
builds it this way), CON-439 (a ticked guest reaches Smaily — a guest order
still never starts the first-order email), PRO-4098 / CON-2 (skipped rows),
CON-199 (the discount code comes after the gate), CONTACT_SYNC_MODES.md
§ 6.2.

### CON-427 — A variable product's browse and cart events are keyed on a variation (2026-11-26)

**Context:** The engine learns from a browse or cart event only when its
`sku` matches a catalog row (contract §3 "Same key from every path"; §6
offers no parent-level key for browse). The catalog sends a row per
variation of a variable product and none for the parent. A variable
product's page view was keyed `woo-<parent_id>`, and so was a cart event
whose button names only the parent — WooCommerce's mini-cart remove link
does that for every variation line (`data-product_id` is the cart line's
`product_id`). Neither joined anything. Found from the PrestaShop
repository (PrestaShop keys such a cart event with the combination its
cart takes).
**Decision:**
- **Page view** (`StorefrontBeacon::product_context()`): the default
  variation — the published one WooCommerce's own
  `find_matching_product_variation()` returns for the product's default
  attributes, the one the page preselects; without a default (or none that
  matches), the first published variation in the catalog's order
  (`get_children()`: menu order, then id). A disabled (private) variation is
  never chosen, though the catalog sends it. Both choices have a catalog
  row. Why not "any variation" or the cheapest: the default is what the
  shopper sees, and the fallback is the same deterministic order the import
  walks.
- **Cart event** (`BeaconEndpoint::resolve_cart_product_skus()`): when the
  id names a variable product, the variation the cart took — the last line
  of that product in the shopper's cart for `cart_add`, in the lines
  WooCommerce keeps after a removal (`removed_cart_contents`, for its undo
  link) for `cart_remove`. The relay reads the shopper's WooCommerce session
  row directly (`WC_Session_Handler::get_session_cookie()` +
  `get_session()`): the REST request has no WooCommerce session, and
  starting one there would delete a logged-in shopper's session, because
  the relay sends no REST nonce and WordPress treats the request as logged
  out. The cookie is checked by WooCommerce's own hash, so only the
  shopper's own session is read.
- A simple product or an id that already names a variation keeps its key.
  When no variation is found (no published variation; no session; a store
  with another session handler; WooCommerce already cleared the removed
  lines on a page load) the event keeps the parent's key, as before. Every
  key still goes through `SkuResolver`.
**Consequence:** a variable product's views and cart events teach the
engine about one of its variations, grouped back to the product by
`tags.product_id`. A page view names the default (or first) variation even
when the shopper later picks another — the cart event and the order line
then name the one bought. Two variations of one product removed on the same
page are both keyed on the last one removed: the remove button also carries
WooCommerce's `cart_item_key`, which would make it exact, but sending it
needs a client change that this decision does not make. No JS change, no
contract change.
**Relationships:** PRO-1224 (the `woo-<id>` key), PRO-1390 (cart events
resolved on the server), PRO-1445 (`product_context()`), CON-323 (the
connection prefix — `resolve_id()` adds it).

### CON-431 (settings) — An account change removes its workflows; Settings stays open; a subdomain is one plain name; refused contacts are kept in the Event Log (Erkki's cross-connector rule CON-397, 2026-11-26)

**Context:** CON-397 set one settings rule for all four connectors; CON-395
and PR #388 (privacy requests) carried its first parts. In WooCommerce: (1)
the automation-mapping rows kept the workflow ids of a Smaily account after
a Connection save put another account in its place, or after the store left
the account-per-language mode, so an automation was posted to an account
with another account's workflow id; (2) Settings disabled the Contacts,
WooCommerce and Campaign Intelligence tabs while the connection test had not
passed, so a merchant with a broken connection could reach no other setting;
(3) a subdomain was saved as typed (`sanitize_text_field` only), so a pasted
`https://demo.sendsmaily.net/` was stored and every call went to a host that
does not exist; (4) the contact import listed at most 20 refused contacts
with their reasons and kept the others nowhere.
**Decision:**
- **Workflows of a replaced account (PrestaShop parity, fork commit
  3b47dda).** `SettingsEndpoint::save_connection()` compares each account
  key the save carries (`default`, each language account, `transactional`)
  with what is stored: a stored subdomain that the save replaces with
  another one (or none) removes the mapping rows of that account key; a
  save that leaves Mode A removes the rows of every language account (keys
  other than `default` / `transactional`). Subdomains are compared after
  normalising, so another API user of the same subdomain is the same
  account and keeps its workflows. A replaced `default` account also sets
  the abandoned-cart reminder's legacy `autoresponder_id` to 0 (it was that
  account's workflow, and CartFlusher falls back to it). The answer carries
  `workflowsRemoved` (the account keys); the page drops those rows from its
  state, so a later WooCommerce save cannot write them back, and forgets
  the cached workflow lists of the replaced accounts. Mode changes among
  single / B / C keep the one account, so nothing is removed.
- **The question before the save.** Settings (Connection Save) and the
  setup wizard (Connect step Continue) predict the same rule in the browser
  (`state/workflow-removal.ts`) and, when automations would lose a
  workflow, ask with `window.confirm()`, naming the automations. Cancel
  saves nothing.
- **Sends nothing until chosen.** With no mapping row the router finds no
  workflow; the main Flusher now closes a welcome / first-order row as
  skipped with reason `no_workflow` (it had no reason), and CartFlusher
  closes a reminder with neither a mapping nor a legacy id the same way
  (`mark_skipped`). The Event Log words it with the transactional emails'
  existing sentence, "No workflow is chosen for this email."
- **Settings stays open.** No tab is disabled and no hash is bounced. A
  failed connection test on the page (the main account or a language
  account) shows a top notice "The Smaily connection does not work: …"
  with the test's reason and, off the Connection tab, a **Fix the
  connection** button. The wizard's own Continue gate is unchanged. A
  stored connection that stops working later is still reported by the
  hourly health notice (PRO-1686), which WordPress prints on the Settings
  page too.
- **Subdomain.** `Settings\Subdomain` (PrestaShop's `normalizeSubdomain` and
  pattern): a pasted `https://x.sendsmaily.net/…` or `x.sendsmaily.net` is
  reduced to `x`, lower case; anything that is not one DNS label
  (`[a-z0-9]`, inner hyphens, 1–63 characters) is refused with a field
  error before anything is written — `subdomain`,
  `perLanguageAccounts.<key>.subdomain`, `transactionalCredentials.subdomain`
  — which the page shows under the field. The connection test applies the
  same rule.
- **Refused contacts.** For each contact Smaily refuses in the contact
  import, `BackfillJob` writes one finished Event Log row
  (`contact.import`, the user id as entity, `skipped` with reason
  `import_refused` and the plugin's own text with Smaily's code as `note`,
  never an address — CON-301). The panel says "N contacts were refused by
  Smaily — see the Event Log for the reasons." with a link, and keeps its
  list of 20 with profile links. A page whose every contact is refused is
  about the request and still fails the import with no per-contact rows.
- **Shops of one network sharing an account with different consent modes:
  not built.** WordPress multisite keeps each site's options apart and the
  plugin has no network-level code; two sites can hold the same subdomain
  with different contact-sync modes, but warning needs a lookup across
  every site's options on each setup or Settings load. Returned as a
  follow-up.
**Consequence:** a merchant who changes accounts re-chooses the workflows of
the automations named in the question; until then those automations send
nothing and say why. Engine-run (Campaign Intelligence) automations keep
their workflow ids in the engine's config and are not touched by this.
**Relationships:** CON-397 (the rule), CON-395 (part one), CON-218
(engine-pushed workflows are already account-scoped by subdomain), PRO-1686
(the health notice), PRO-3988 / CON-305 (the refused list), PRO-4091 (the
`no_workflow` sentence), F3-54 (the legacy autoresponder fallback).

### CON-431 (privacy requests) — The engine's deletions and opt-outs go through a paced queue (Erkki, 2026-11-26 via CON-397)
**Context:** Campaign Intelligence takes 10 privacy requests per 60 seconds
per store (contract rate-limit table, v1.37.1) and answers more with `429`
and `retry_after_seconds`. The eraser's §9 delete and ProfilingConsent's §10
opt-out ran inside the request that made them — an admin's erasure, a
shopper's My Account save, or any request whose profiling read-back
resolved to "opted out" — with the client's in-request retry (up to two
attempts, a Retry-After waited out in that request), and a failure was
dropped with a debug line. A burst of opt-outs met 429s and lost requests.
Erkki decided on 2026-11-26 (CON-397) one rule for every connector: privacy
requests stay within the limit, a 429 waits as long as the engine asks, a
failed delete or opt-out is kept and sent again, never dropped.
**Decision:** both are rows in the existing Campaign Intelligence queue
(`smly_rec_event_queue`, no schema change), event types `privacy.delete` /
`privacy.opt_out`, drained by `RecEngine\PrivacyRequests::run()` on its own
recurring Action Scheduler action (`smly_rec_flush_privacy`, every 60 s,
group `smaily-rec-privacy` in `Deactivation::AS_GROUPS`). One attempt per
request (`rec_client( 1, 10 )`), never a sleep. A run sends at most what
the sliding window leaves (10 in 60 s, option `smly_rec_privacy_pace`). A
429 holds every row until the engine's wait has passed (else 60 s) and
spends no attempt; no answer or a 5xx parks the row for 60 / 300 / 900 /
3600 s (the last step repeating) and stops the run; a 401 or 403 (a revoked
key, a deactivated or suspended account) keeps the row, spends no attempt and
holds every row until the store has another connection (below); any other
4xx ends it as done (404 = nothing to delete, as before). The §8 export stays in the
WordPress exporter's request — it has to answer it — and counts one request
in the window, so the queue leaves it room (an export into a full window
still goes out; the client's in-request retry is unchanged there).
**Personal data:** the row's `entity_id` is a keyed hash of the address
(`PrivacyRequests::anonymous_id()`, `wp_hash`), which the Event Log and the
debug lines show. Only `payload` holds the address, until the request ends;
then it becomes `{}`. `sent_payload` is the wire body, which has no address
(it is in the URL path). The Event Log's Details never return a privacy
row's payload. A new request for an address replaces its waiting ones (a
later opt-out or opt-in replaces the earlier one, so the latest choice wins;
a deletion replaces both kinds). Uninstall drops the table and sweeps the
`smly_rec_*` options and hooks; deactivation cancels the group.
**Gates:** queuing is gated on `is_connected()` (an enqueue path, PRO-1893),
sending on `sending_allowed()`; rows wait while sending is not allowed.
**A refused connection never closes a request (Erkki, 2026-11-26, PR #388
review):** a deletion answered 401 or 403 is not done — the engine never
processed it. The run records a keyed hash of the refusing key in
`smly_rec_privacy_pace` (`refused_key`, never the key) and sends nothing
more while that key is stored; a `403 tenant_inactive` also makes
`sending_allowed()` false (PRO-1893). A new setup exchange stores a new key
(`RecEngineSettings::store()`), so the rows go out under it, once. Opt-outs
and opt-ins take the same path, so they wait the same way. Disconnect
deletes no queue row, so waiting requests survive to the next connection;
uninstall drops the table.
**Accepted limits:** a deletion now reaches the engine within about a minute
instead of at once, longer behind a backlog. A store that never connects
again keeps its waiting requests, with their addresses, until it is
uninstalled. The eraser's result says the deletion goes out in the
background (a new message, EN + ET).
**Relationships:** CON-397 (the cross-connector rule), PrestaShop e02e7ce
(its pace, on its own queue), PRO-1893 (gates), CON-277/CON-301 (codes,
never messages, in logs and stored errors), PRO-3906/CON-275 (the eraser's
other background-job clean-up).

### CON-442 — A checkout tick under legitimate interest makes the shopper a subscriber again (Erkki, 2026-11-26)

**Context:** legitimate interest sent its contacts without a subscription
status (preset 1, PRO-3609), and Smaily keeps an existing contact's status
when none is sent. A shopper who had unsubscribed and then ticked the
newsletter box at checkout therefore stayed unsubscribed in Smaily — the new,
explicit consent was lost. This held for a guest (sent since CON-439) and for
a registered customer, whom only the account hooks sent, without a status.
**Decision (Erkki, 2026-11-26; design approved 2026-11-27):** a tick means
subscribed. Under legitimate interest a ticked checkout — classic and block,
guest and registered — sends the contact with `is_unsubscribed = 0`.
`HookHandler::sync_order_contact()` sets the status for every ticked
checkout it sends, and sends a registered buyer's tick under legitimate
interest as its own `order:<id>` row (the account hooks keep sending the
account without a status). An unticked checkout still sends no status.
Consent and checkout-only modes, the My Account registration box and the
welcome are unchanged; `ContactAudience` is unchanged.
**Consequence:** the subscribe row is a "subscribing" row in the sense of
CON-395, so a retry of it is closed as stale once a newer delivered row of
the same contact carries a status. No consent record (`user_newsletter`) is
written outside consent mode (PRO-3406 unchanged).
**Relationships:** CON-439 (a guest's tick always reaches Smaily — its
"without a status" part is superseded here), PRO-3609 (soft opt-in: the
unticked case), CON-395 (stale subscriptions), PRO-4093 (the welcome).

### CON-457 — An order's language is read where TranslatePress stores it too (2026-11-27)

**Context:** a customer with no preferred language takes the language of
their latest order (F3-47; the engine customer row too since CON-354). The
resolver read an order's language only from WPML's `wpml_language` order
meta, so on a TranslatePress or Polylang store such a customer got the
store default even when they ordered in another language.
**Decision:** `ContactLanguageResolver` reads an order's language from
`wpml_language`, else `trp_language`, in `for_user` (latest order) and
`for_order` alike; the value is normalised (`lv_LV` → `lv`) and clamped to
the active languages as before. The source: TranslatePress 3.4.1 core
(`includes/class-woocommerce-emails.php`, `save_language_on_checkout()` and
`save_language_on_checkout_store_api()`) writes `trp_language` = the
checkout language (`$TRP_LANGUAGE`, a locale) on every classic and block
checkout, through `trp_woo_hpos_manipulate_post_meta()` — order meta on
HPOS, post meta on legacy storage, both read by `WC_Order::get_meta()`. A
plain meta read beside WPML's, not a detector method: the WPML read was
never routed through the detector. **Polylang (Erkki, 2026-11-27, option
a):** Polylang (3.9.2, the suite's) stores no order language; only the
paid add-on Polylang for WooCommerce does, as a `language` taxonomy term
behind `PLLWC_Data_Store::load( 'order_language' )->get_language(
$order_id )` (slug or false, per its vendor stubs,
`polylang/polylang-wc-stubs`). When both meta keys are empty the resolver
calls that API, only where the class exists, inside a catch of any
`Throwable` that logs class + file:line and falls through to the next
source. It is built against the vendor's published API without a running
copy of the add-on, and pinned by a unit double of that shape; the check
on a real store with Polylang for WooCommerce is human acceptance after
release.
**Consequence:** on a TranslatePress store and on a store with Polylang
for WooCommerce a customer's Smaily contact and engine customer row take
the language of their latest order; with free Polylang alone nothing
changes; existing
customers get it on their next re-send or the next import. A WPML store
reads exactly as before (WPML never writes `trp_language`). An order with
no stored language leaves the next source, as before.
**Relationships:** F3-47 (the resolver), CON-354 (the engine customer row),
CON-203 (TranslatePress locale codes compared in the short form).

### CON-446 — In the account-per-language mode each contact reaches its own language's Smaily account (Erkki, 2026-11-26)

**Context:** in Mode A (a separate Smaily account per language) the live
contact sync and the contact import sent every contact to the `default`
account, never to the account of the contact's language; only the
automations were routed per language (the mapping rows carry the account
key). The screens lost the language accounts too: the boot payload never
carried them back, so after a reload the per-language blocks were empty,
and the summary step, the Step 1 invitation and the Campaign Intelligence
invitation read the shared account's test only; Settings' Connection save
sent the shared account as the main account even where the setup saves
the fallback language account (CON-441).
**Decision (Erkki, 2026-11-26):** a contact goes to its own language's
account.
- **One rule, `Smaily\ContactAccount::for_language()`.** In Mode A: the
  language account (`account_<language>`, the per-language blocks' key)
  whose language equals the contact's language — the one
  ContactLanguageResolver gives it — compared through
  `ContactLanguageResolver::normalize()` (CON-203's rule, so a stored
  `account_en_gb` takes `en`), and only when that account holds a complete
  credential set; else the fallback account the merchant chose ("Default
  fallback account"), when it is a complete language account; else
  `default`, the main account (since CON-441 the setup saves the fallback
  there; F2-8). Every other mode answers `default` without a read.
- **The queue row records its account.** HookHandler puts `account_key` on
  a `contact.sync` payload when it is not `default` (the abandoned-cart
  purchase marker takes its order's language); the Flusher sends the row
  to that account, a retry too. A row without the key goes to `default`,
  so single / B / C rows and every row queued before this are unchanged.
  A row whose language account was removed since is failed with
  `account_not_configured: <key>` — nothing goes to another account. The
  Smaily request never carries the key. CON-395's stale rule keys on
  `contact_key` and is unchanged: rows of one contact in different
  accounts still count as one contact's changes (only possible after its
  language changed; the skip only ever withholds a subscribe). The eraser
  and the Event Log find the rows as before; Details shows the key in the
  stored payload — the Event Log adds no column (smallest choice).
- **The contact import** asks the same rule per contact and sends it
  through Bootstrap's client of that account.
- **The consent reads follow the contact.** The first-order email's and the
  abandoned-cart reminder's AutomationConsent read (CON-386, CON-196) asks
  the account contact sync keeps the contact in — otherwise a new
  contact, kept in its language account, read as unknown in `default`.
- **Screens.** `EnvDetector::saved_settings()` carries
  `perLanguageAccounts` (each detected language's saved account, password
  omitted, `connected` = a complete stored set) and the fallback key in
  the blocks' spelling (the save lower-cases it through `sanitize_key()`).
  One `mainAccount()` (`admin/src/state/main-account.ts`, was private to
  Wizard.tsx) is the main account for Continue, the summary's "Smaily
  connected", both invitations, and the Connection save in the setup AND
  Settings. Settings' tabs were already always open (CON-431). An empty
  main-account password in Mode A keeps the password stored for the
  language account the main account names
  (`SettingsEndpoint::main_password_option()`), not the old main account's.
**Not built (Erkki):** contacts that already reached the `default` account
stay there; a contact whose language changes later goes to the new
language's account and the old account keeps its copy. Their unsubscribe
and profiling objection follow them across the accounts since CON-480
(below). Still read from
`default` only: the consent sync-back (`ContactReconciler`) and the
profiling-consent read (`ProfilingConsent`) — follow-ups, since done:
CON-471 (the sync-back) and CON-472 (the profiling read), below.
**Consequence:** a Mode A store's new contact syncs and its next import
reach the language accounts. Single account and one account for all
languages are unchanged.
**Relationships:** F2-6 / F2-8 (Mode A, its default account), CON-441 (the
fallback account is the main account), CON-203 (short-form comparison),
CON-395 (stale rule), CON-386 / CON-196 (consent reads), CON-431 (Settings
stays open).

### CON-471 — In the account-per-language mode an unsubscribe in a language's Smaily account reaches WordPress (2026-11-27)

**Context:** the daily contact-sync tick mirrors unsubscribes made in
Smaily back to WordPress (`ContactReconciler`, F3-48: Smaily's action log
from a stored cursor) from the `default` account only. Since CON-446 a
Mode A contact lives in its language's account, so an unsubscribe made
there never reached WordPress: in "Subscribers only (consent)" the store
kept the contact as subscribed, and a later change could send them to
Smaily as subscribed again.
**Decision:** the tick reads every account contact sync can keep a
contact in — `ContactAccount::distinct_accounts()`: `default` first, then
in Mode A each language account with a complete credential set, each
Smaily account (subdomain) once, so the fallback language account the
setup saved as the main account (CON-441) is read once, as `default`.
Every other mode reads `default` alone, as before.
- **A cursor per account.** The main account's stays in
  `smly_plus_contact_reconcile_seq`, so an update re-reads and loses
  nothing; a language account's is kept in
  `smly_plus_contact_reconcile_seq_accounts` (account key => seq id) —
  one option, not one per account. A language account read for the first
  time starts from 0: the action log's ~30-day window, as the main
  account's first run did.
- **A failing account does not stop the others.** Each account runs in
  its own try/catch in `Bootstrap::run_contact_reconcile()`; a failure is
  logged with the account key and the error's type, code and place
  (CON-301), and that account's cursor stays where it was.
- **Bounded as before:** each account's walk keeps `MAX_PAGES`; the
  number of walks is the number of Smaily accounts the store holds.
- Every account's event applies to the WP user of that address, whichever
  account it came from — an account holds a contact only where contact
  sync (or the merchant) put it.
**Consequence:** a Mode A contact who unsubscribes in their language's
account is recorded as unsubscribed in WordPress, so the consent-mode
audience leaves them out of every later sync. Single account and one
account for all languages read the main account only, as before.
**Relationships:** F3-48 (the sync-back), CON-446 (`ContactAccount`),
CON-441 (the fallback account is the main account), CON-301 (no remote
text in logs).

### CON-472 — In the account-per-language mode a profiling opt-out is read from the contact's own Smaily account (2026-11-27)

**Context:** `ProfilingConsent` reads whether a contact objected to
Campaign Intelligence profiling (`smaily_rec_profiling`, or a general
unsubscribe) from the `default` account only. Since CON-446 a Mode A
contact lives in its language's account, so an objection recorded there
was never seen and the contact could still be profiled.
**Decision:** the read goes to the account contact sync keeps the contact
in — `ContactAccount::for_email()`: the language ContactLanguageResolver
gives the store's user of that address (`for_user()`), else the one it
gives a contact known only by email (`for_guest()`), through
`for_language()`. Every other mode answers `default` without a read.
- **Mirrors `AutomationConsent` (CON-446):** `ProfilingConsent` takes the
  rule as a fourth constructor argument (`$account_for`, null = `default`
  for every contact) and its client factory now takes the account key;
  Bootstrap passes `ContactAccount::for_email()` and
  `smaily_client( $account_key )`. A new `ContactAccount` per call — the
  rule's memo must not outlive a request where hooks keep one
  `ProfilingConsent` for the process.
- **The write follows the read:** a My Account opt-out / opt-in and the
  PRO-3191 carry-over write `smaily_rec_profiling` to the same account.
- **Caches per account where the account changes the answer:** the daily
  and the stale cache key on the address alone for `default` — as before,
  so an update loses no cached answer — and on the account + address for
  a language account, so an answer read in one account is never served
  for another. Every TTL is unchanged (daily, a year; never a no-expiry
  transient). The durable opt-out registry stays per address: it is the
  store's own record of the person's choice, whichever account holds the
  contact.
- In Mode A each decision resolves the contact's language first (a user
  lookup, its meta, at most its latest order) — local reads, before the
  cache.
**Consequence:** a Mode A contact who objected to profiling in their
language's account is treated as opted out — no recommendations, no
login merge, no identity on browse events — and the engine opt-out is
queued. Single account and one account for all languages read the main
account with the same cache keys as before.
**Relationships:** F3-31 / PRO-1194 / PRO-3191 (the profiling gate),
CON-446 (`ContactAccount`, `AutomationConsent`), PRO-2435 (no no-expiry
transient per contact).

### CON-464 — A Dashboard and a Log page, as in Magento and PrestaShop (Erkki, 2026-11-27)

**Context:** the plugin had no page that told the store owner its state.
After setup the menu opened Settings; the Event Log was a Settings tab; a
failed delivery, a Smaily account Smaily refused or an unreachable engine
showed only as admin notices, and nothing said whether Action Scheduler
ran the plugin's background work at all. Magento and PrestaShop open a
Dashboard.
**Decision (Erkki agreed the design 2026-11-27):** copy the Magento /
PrestaShop Dashboard — same order, same words — plus PrestaShop's
Background tasks card, plus an Automations card that neither has yet.
- **Menu:** Dashboard, Initial setup, Settings, Log (`smaily-connect-
  dashboard`, `-wizard`, `-settings`, `-log`); the top-level item opens the
  Dashboard. Until setup is finished the Dashboard, Settings and the Log
  redirect to the Initial setup (Magento's SetupGuard), on each page's
  `load-` hook so the redirect is sent before any output — Settings'
  redirect moved there from its render callback. The setup's Finish opens
  the Dashboard (was Settings, PRO-3873). "Run setup again" is gone: the
  menu always names it Initial setup. The older slugs stay; a bookmark to
  Settings' `#events` tab opens the Log; the "View Event Log" admin notice
  links to the Log.
- **One admin route, `GET /dashboard`** (`REST\DashboardEndpoint`, nonce +
  `manage_options`): failed rows in 24 h (`NotificationManager::
  failed_last_24h()`, now public static, so the Dashboard and the health
  notice count alike), contact syncs and catalog items (`catalog.upsert` /
  `.delete` / `.remove`, not the nightly list) sent in 30 days by
  `created_at` — a skipped or withdrawn row sent nothing and is left out —
  pending rows queued since the site's midnight, Smaily's refusal and
  `engine_down` from the health check's stored notices (so the page and
  the notices agree; a refused engine is never "down"), the nights since
  the last nightly product list went out (else since the connection;
  0 below three, Magento's figure), and the background state. Nothing
  there calls Smaily or the engine.
- **Background tasks (Action Scheduler):** "Running" while one of our
  actions (`smly_plus_*` / `smly_rec_*`, complete or failed) ran in the
  last 15 minutes (PrestaShop's figure) — the flushers recur every minute,
  so a working runner always has one; otherwise "Not running", with
  `DISABLE_WP_CRON` named when it is set, else WP-Cron waiting for visits.
- **A rejected engine key** (PrestaShop's "Key rejected"): the engine's
  latest answer to this connection, as `Report\ConnectionHealth` stores
  it, is `unauthorised` / `http_401` / `http_403` while the connection is
  not refused (403 `tenant_inactive` stays "Not active"). The Campaign
  Intelligence card says "Key rejected", and the verdict says so right
  after "Smaily not connected", with "Open Settings" to reconnect. No
  engine call: the stored answer clears with the engine's next accepted
  call (the 15-minute health ping included).
- **One "failed in 24 hours":** `NotificationManager::failed_last_24h()`
  (both queues) is the only definition — the health check's
  `failed_events` notice (both queues before, unchanged), the Log page's
  banner (`EventsEndpoint`, its private copy removed) and the Dashboard.
- **Verdict order:** Smaily not connected (incl. a package without API
  access) > Campaign Intelligence key rejected > background tasks not
  running (PrestaShop) > Campaign
  Intelligence account not active > failures > engine unreachable > no
  nightly product list > all normal. Magento's "Setup incomplete" cannot
  show: the Dashboard redirects first. The warning banners stay hidden
  while Smaily is not connected (Magento).
- **Automations card:** the Smaily automations from the saved settings
  (a transactional email counts On only with transactional emails on) and
  the Campaign Intelligence emails from the existing automations proxy,
  read after the page shows with the proxy's own timeout; an engine that
  does not answer reads "not available right now".
- **The CON-463 User Guide link** moved from the Settings header to the
  Dashboard's quick links.
**Not built:** the reason a skipped night's product list was not sent —
the nightly run records no row for a skip (only a debug line), so the
banner names the nights, not Magento's reason line. PrestaShop's cron line
has no WooCommerce counterpart.
**Consequence:** a finished store opens on its state; every figure is a
local query, so the page never waits for the engine.
**Relationships:** PRO-3873 (menu after setup), CON-463 (User Guide link),
CON-350 / CON-351 (invitation banners), PRO-3859 (nightly product list),
F3-44 / CON-2 (what a skipped row is).

### CON-467 — Setup and Settings warn when another site of the network keeps contacts in the same Smaily account under another mode (2026-11-27)

**Context:** on a WordPress multisite network each site keeps its own
settings, so two sites can send contacts to one Smaily account under
different contact sync modes (consent / legitimate interest /
checkout-only). Their rules then contradict each other in one contact
list — one site's sync-back unsubscribes, the other's audience sends
everyone. The plugin had no network-wide code. Erkki's cross-connector
decision of 2026-11-26 (the last criterion of CON-431): warn, never
block or change anything.
**Decision:** `Smaily\NetworkAccounts` keeps a network index — one
network option, `smly_plus_network_accounts`, blog id => the accounts the
site's contact sync can keep a contact in (`ContactAccount::
distinct_accounts()`: the main account, plus each complete language
account in the account-per-language mode; never the transactional
account) as `Subdomain::normalize()`d subdomains, and its mode. Reading
another site's options would switch to it once per site per screen, so
the screens read the index instead.
- **Each site writes only its own entry:** when an option that decides
  it changes (the main credentials, any `smly_plus_credentials_*`, the
  mode, the contact sync switch, the multilingual mode — the
  `added_option` / `updated_option` / `deleted_option` hooks, refreshed
  once at `shutdown`), on every update (`Activation::run()`, so a site
  configured before this existed appears after the update without its
  owner), and when its setup or Settings screen opens. Deactivation
  removes it; contact sync off or no complete account means no entry.
  An entry is written only when it changed.
- **Bounded read:** a screen reads the one option and looks up
  (`get_blog_details()`) only the sites that share an account, at most
  `MAX_LISTED` (10); a removed, archived or spam site is skipped. Not
  multisite: nothing is hooked, read or written.
- **The browser gets names, addresses and modes only** — boot payload
  `networkSites`, every site that shares an account; the contacts step
  (setup and Settings, one component) warns about those whose mode differs
  from the one selected, so the warning follows the radio before a save.
  Credentials never enter the index or the payload.
- Two sites saving at the same moment can lose one write of the index;
  that site's next save, update or screen visit puts it back.
**Consequence:** the owner sees which other sites of the network apply
other rules to the same contact list, and decides. A site whose plugin
was network-deactivated keeps its stale entry until it runs again; a
site removed from the network is skipped when read.
**Relationships:** CON-431 (Erkki's cross-connector decision), CON-446 /
CON-471 (`ContactAccount::distinct_accounts()`), PR #392
(`Subdomain::normalize()` for stored subdomains), F3-48 (the modes).

### CON-480 — In the account-per-language mode an unsubscribe and a profiling objection hold in every Smaily account (Erkki, 2026-11-27)

**Context:** the pre-3.27.0 security audit (M1). Since CON-446 a Mode A
contact is routed by its language now, but it can be kept in more than
one Smaily account: every contact synced before CON-446 is in the main
account, and a contact whose language changes stays in the old one. So a
store opt-out reached only the current account; under legitimate
interest a later sync or the import's weekly refresh sent the contact
without a status to its language account, where Smaily creates an
unknown address as SUBSCRIBED — although it unsubscribed in the old one;
and a profiling objection held only in the old account was not read.
**Decision (Erkki, 2026-11-27):** consent carries across the accounts.
Only an unsubscribe and an objection carry — never an opt-in, unless the
shopper's own action asks for it in that account.
- **(a) A store opt-out reaches every account.** A newsletter change to
  unsubscribed (consent mode, as before) queues the routed row plus one
  row per other account `ContactAccount::other_accounts()` lists —
  `distinct_accounts()` minus the routed account's Smaily account
  (subdomain); entity id `<user>:consent:<account_key>`, `account_key`
  explicit (`default` too). Sent to an account that lacks the contact it
  creates an unsubscribed record — harmless, and no read is needed.
- **(b) A send without a status carries an unsubscribe.**
  `Smaily\UnsubscribeCarryOver`, the one rule the Flusher and the contact
  import ask: in Mode A it reads the target account; when that account
  does not hold the contact it reads every other account and sends
  `is_unsubscribed = 1` when one of them has the contact unsubscribed,
  else the row as it is. An account that holds the contact keeps its own
  status — no other account is read. The abandoned-cart purchase marker
  is not asked (it goes only to a contact the account holds, PRO-3627).
- **Cost:** none outside Mode A, nor in Mode A when every language shares
  one Smaily account. Otherwise one read of the target account per
  contact, and one read of each other account for a contact the target
  does not hold; "the account holds the contact" is remembered per
  account + address for 30 days (`smly_held_*`, a non-autoloaded,
  self-expiring transient, written after a read that found it or a send
  Smaily accepted), so the import's weekly refresh reads a known contact
  at most once a month. Uninstall sweeps the prefix.
- **Fail toward not subscribing:** a read that fails — an error, a
  timeout, a non-2xx answer, or an answer without a contact that is not
  Smaily's 206 "no such contact" — throws, so nothing is sent: the live
  row takes the normal retry path (a 4xx other than 429 fails it, the
  rest retry until the attempt limit, then fail) and keeps the failed
  read's request for the Event Log; the import stops failed as on any
  Smaily error, with the contact unsent and unstamped. A subscribed state
  nobody asked for is never sent on doubt.
- **(c) A profiling objection held elsewhere counts.** When the contact's
  own account does not hold it, `ProfilingConsent` reads the other
  accounts and treats an objection (or an unsubscribe) there as an
  opt-out — cached under the own account like any read, the durable
  registry entry and the engine opt-out as before; nothing is written to
  the own account (it would create the contact). A read that fails
  answers `fallback_on_error()`, as any read error (F3-31 / PRO-1194).
**Consequence:** in Mode A a contact who unsubscribed or objected in any
account of the store stays unsubscribed or opted out wherever contact
sync sends it next. Single account and one account for all languages:
unchanged, with no extra read.
**Covered since by CON-482 (Erkki, 2026-11-27):** the first-order email
and the cart reminder are gated by `AutomationConsent`, the one rule both
flushers ask. When the contact's own account does not hold it, the rule
now asks `UnsubscribeCarryOver::unsubscribed_in_other_accounts()` — the
same reads, `ContactAccount::other_accounts()` and 206 rule as (b), never
a second copy — and an unsubscribe in any other account skips the email
with the existing `unsubscribed` reason. The own account is read anyway,
so the held cache saves no read here and is not consulted; an account
that holds the contact decides alone. A read that fails throws: the row
takes the normal retry path (a 4xx other than 429 fails it, the rest
retry up to the attempt limit, then fail) and the email never goes out.
Outside Mode A nothing more is read. Other automations (the welcome)
are out of scope.
**Relationships:** CON-446 (routing), CON-471 / CON-472 (consent reads),
CON-482 (automations), CON-196 / CON-386 (`AutomationConsent`), PRO-3627
(no status-less write to an unknown contact), F3-48 (modes), pre-3.27.0
security audit M1.

### CON-476 — On a TranslatePress store the customer's TranslatePress language is their preferred language (Erkki, 2026-11-27)

**Context:** TranslatePress keeps a language on each customer's profile —
the language they last used in the store, or the one they fixed with
"Always use this language". The resolver's preferred-language source was
only the `_user_preferred_language` user meta (WPML), so on a
TranslatePress store a customer's own choice was never read; their
language came from their latest order (CON-457) or the store default.
**Decision (Erkki, 2026-11-27):** this TranslatePress language counts as
the customer's preferred language. `ContactLanguageResolver::
from_user_meta()` reads `_user_preferred_language` first (unchanged), and
when it is empty and the detector is `TranslatePressAdapter`, the
`trp_language` user meta — normalised (`lv_LV` → `lv`) and clamped to the
active languages like every other source. It is the preferred-language
step, so it applies in `for_user` (before the latest order) and in
`for_order` (after the order's own language) alike. The source:
TranslatePress 3.4.2 core writes the `trp_language` user meta on every
logged-in storefront page (`includes/class-woocommerce-emails.php`,
`save_current_language()`, unless "Always use this language" is on), at
classic and block checkout (`save_language_on_checkout()`,
`save_language_on_checkout_store_api()`) and from the profile form
(`includes/class-preferred-user-language.php`, `update_profile_fields()`).
Gated on the detector, so a WPML or Polylang store reads nothing new — a
leftover `trp_language` meta from an earlier TranslatePress install is
ignored there. The resolver stays context-independent: the meta is stored
data, not the request's `$TRP_LANGUAGE`.
**Consequence:** on a TranslatePress store a registered customer's Smaily
contact and engine customer row take their TranslatePress language;
existing customers get it on their next re-send or the next import.
Guests have no profile and are unchanged. Not run against a real
TranslatePress copy (the suite has none); the check on a real store is
human acceptance after release.
**Relationships:** F3-47 (the resolver), CON-457 (the TranslatePress order
language), CON-354 (the engine customer row).

### CON-500 — The order confirmation goes out once the order is paid, or on hold (Erkki, 2026-12-08)

**Context:** the transactional order confirmation was sent from the two
checkout hooks (`woocommerce_checkout_order_processed` and its Store API
twin, PRO-1518) — the moment the shopper pressed "Place order". WooCommerce
has not taken the payment then; the order is Pending payment. A shopper
who abandoned a bank link or card payment, or whose payment failed, still
got "Thank you for your order"; a template that shows "Paid" for a
Processing order never showed it; a payment method name or tracking code a
provider adds at payment was missing. Found while moving the merchant
Prike's three shops off a Nocode flow that confirms only paid orders
(NOC-226) — that switch waits on this.
**Decision (Erkki, 2026-12-08):**
- **Trigger:** `woocommerce_order_status_changed`, on the order's FIRST
  arrival in Processing, Completed or On hold
  (`TransactionalEmailHookHandler::CONFIRMATION_STATUSES`): the new status
  is one of them and the old one is not. On hold is in the set so a bank
  transfer or cheque order is confirmed when it is placed, and not again
  when it is paid later. The status change is made on the server, so a
  payment the provider confirms after the shopper closed the browser
  counts; a thank-you page is never the trigger. The checkout hooks only
  start the payment reminder's wait now (CON-328).
- **One per order, ever:** the existing once-per-order marker
  (`_smly_plus_transactional_order_confirmation_status`, written through the
  WC order API — HPOS-safe), checked before anything is queued. Moving the
  status back and forth sends nothing more.
- **Orders confirmed under the old rule:** that marker is also the
  migration check. The old checkout-time send wrote it for every order it
  queued a row for (`queued`, then `sent` or `failed_open`), so an order
  placed before the update and paid after it is not confirmed again — no
  queue lookup is needed. A `skipped` Event Log row from the old rule
  (gate closed at checkout) wrote no marker and does not count: nothing
  reached the shopper, and WooCommerce's own processing email is
  suppressed again once the gate is open, so counting it would leave the
  shopper with no confirmation at all.
- **Scope unchanged:** only an order placed at the store's checkout —
  `created_via` `checkout` or `store-api`, the rule the payment reminder
  already uses (`PaymentReminderCheck::placed_at_checkout()`, now public).
  The checkout hooks gave that scope before; a status change fires for
  every order, so the `created_via` check keeps orders made in wp-admin or
  through the REST API out.
- **Values:** the merge tags are built in the status-change request
  (`send_now()`), so the email carries the status, payment method and
  totals the order holds at the triggering status; a retry resends that
  stored payload.
- **Out of scope:** the payment reminder (CON-328), the shipping
  confirmation and the follow-up email (already on a status change), and
  which WooCommerce emails are suppressed (unchanged: Processing order
  only).
**Consequence:** the order confirmation no longer reaches an unpaid
order. A first arrival while the gate is closed (switched off, no
workflow) is not retried when the order moves on, e.g. from Processing to
Completed — as at checkout before.
**Relationships:** PRO-1504 (transactional emails), PRO-1518 (block
checkout hook), CON-328 (payment reminder, `created_via` scope), NOC-226.
**Addendum CON-502 (Erkki, 2026-12-08) — the On hold email is suppressed
too, and is the fallback of a confirmation sent on hold:**
- **Suppression:** while the order confirmation's gate is open, the plugin
  suppresses WooCommerce's own Order on hold email
  (`woocommerce_email_enabled_customer_on_hold_order`), exactly as its
  Processing order email, so a bank-transfer or cheque shopper gets one
  confirmation. This supersedes "Processing order only" above. Closed
  gate: WooCommerce's own email, as before.
- **Fallback:** when Smaily refuses a confirmation queued at On hold,
  fail-open sends WooCommerce's Order on hold email once (bypassing the
  suppression); a confirmation queued at Processing or Completed keeps the
  Processing order email. The Processing email on hold told a shopper who
  had not paid that the order was being processed.
- **Which status:** the queue row's `to_status` (the status the
  confirmation was queued at), not the order's status at the failure: the
  email Smaily refused was the one for that status, and a retry hours
  later may find the order paid. A row from before CON-500 has no
  `to_status` and keeps the Processing order fallback.
- The Event Log's retry refusal (`wc_email_sent`) holds unchanged: a
  failed On hold row also fell back to a WooCommerce email.
- **Scope (pre-3.28.0 code-quality audit M1, Erkki 2026-12-08):** the
  Processing order and Order on hold emails are suppressed only for an
  order `PaymentReminderCheck::placed_at_checkout()` accepts — the orders
  the confirmation goes to; an order made in wp-admin or through the REST
  API keeps WooCommerce's own email.

### CON-501 — The merchant ticks extra order fields for the transactional emails, one by one (Erkki, 2026-12-08)

**Context:** the transactional emails (order confirmation, shipping
confirmation, follow-up, payment reminder) carry a fixed set of order
fields; anything else only through the PHP filter
`smaily_connect_transactional_email_fields` (PRO-3190), which most
merchants cannot write. The pilot merchant Prike needs the delivery time
and the tracking code a delivery plugin keeps on the order, and the
company names.
**Decision (Erkki, 2026-12-08):** the plugin finds which fields the shop's
own orders carry and offers each with its own checkbox; nothing is
switched on in bulk; generic, not built for one shop; each field shows an
example value and its merge tag. Details (`Smaily\TransactionalOrderFields`):
- **Sample:** the last 50 orders with `created_via` `checkout` or
  `store-api`, newest first (date, then id), through `wc_get_orders()` —
  either order storage. Read only by the admin route
  `GET /transactional/order-fields` (admin session, nonce,
  `manage_options`) when the settings card opens, never on a shopper's
  request and never in the boot payload (the examples are customer data,
  shown to the admin only; never logged).
- **Offered:** every order meta key (`get_meta_data()`, which already
  leaves out WooCommerce's internal keys) with a non-empty value in at
  least one sampled order, plus the billing and the delivery company name
  (core props, ids `billing_company` / `shipping_company`). Never offered
  and never saved: a key whose lowercased name contains a secret, payment
  or identity word (`SECRET_PATTERN` — deliberately broad: a field hidden by
  mistake costs one field, one let through could show a secret), the
  bookkeeping of WooCommerce, WordPress and this plugin (`_wc_`, `_wp_`,
  `_edit_`, `_smly`, `_smaily`, … and a list of WooCommerce keys), a copy of
  an order prop the emails already send, and — discovery only — a field
  whose value in any sampled order is HTML, longer than 500 characters, or
  neither a scalar nor a list of scalars.
- **Merge tag:** `order_meta_` + the key lowercased, leading underscores
  stripped, every run of other characters than `a–z0–9` one `_`, trailing
  `_` trimmed; at most 64 characters. Company names: `order_billing_company`,
  `order_shipping_company`. Two keys with one tag: only the more common is
  offered, and the save keeps the first id of a tag. No built-in tag starts
  with these prefixes, and a ticked tag is reserved against the PHP filter.
- **Stored:** option `smly_plus_transactional_order_fields`, the ticked ids
  (`meta:<key>` or the company ids), saved with the WooCommerce tab, empty
  by default; a save without the list leaves it as stored.
- **Sent:** every ticked field in all four emails, escaped and cut at
  1,000 characters like a filter's extras, a list as its non-empty items
  joined with `, `, `''` when the order lacks it or holds another shape —
  the email still goes out. A ticked field the shop stopped using stays
  ticked and listed (count 0, no example) and sends empty.
- **List:** ticked first, then by how many sampled orders carry the
  field, then by name; the 15 most common unticked show at once, the rest
  behind "Show all (N)" (N = every listed field), and a search box filters
  by field name. An example over 60 characters ends in "…".
- **Personal data:** the values ride the transactional queue row's
  `payload.context` and stored exchange like every built-in merge tag, so
  the existing eraser (PRO-2383) deletes a sendable row and blanks a sent
  one — pinned by `SmailyQueuePrivacyTest`.
- **Installation report:** each ticked field's merge tag is named on the
  transactional connection since installation-report 1.4.0 (SUB-253) —
  see CON-507.
- **Out of scope:** product-line fields, customer profile fields, computed
  values (sums, formatted dates).
**Relationships:** PRO-3190 (the filter and Customer details), PRO-2383
(queue erasure), CON-500 (confirmation after payment), SUB-253.

### CON-495 — WooCommerce's automated emails carry Smaily's common email parameters (Erkki, 2026-12-03 and 2026-12-08)

**Context:** the four Smaily Connect plugins sent their automated emails
with different parameters — the same name with another meaning, amounts
in different formats, fields missing — so a Smaily template could not be
written once for every shop platform. Nocode asked for one set; the
Smaily MCP builds lifecycle emails from one template per email kind.
**Decision (Erkki, 2026-12-03; the amount-format change approved again
2026-12-08):** every plugin sends the common parameters of each email
kind, the same name meaning the same thing, a value the platform cannot
give sent as `''`. In WooCommerce (`Smaily\EmailParameters`, the one
place the shared parts live):
- **Amounts** read `99.99 EUR`: `number_format()` with a dot, no
  grouping, `wc_get_price_decimals()` places, a space and the ISO 4217
  code (the order's currency; `get_woocommerce_currency()` for a cart);
  the amount alone when the code is unknown — the transactional emails
  take the order's code, else the store's, else none (they used to fall
  back to `EUR`). Never the store's locale
  separators or a currency symbol. This changes `order_total` (first
  order: was the bare `get_total()`; transactional: was `wc_price()`),
  the transactional `order_subtotal` / `order_tax` / `order_shipping`,
  and `product_price_N` / `product_base_price_N` in the cart reminder and
  the transactional emails — accepted: emails merchants already send read
  the new format, and the release notes say so. The `_raw` fields keep
  their bare-number format.
- **Every automation** (welcome, first order, abandoned cart):
  `store_name` (blog name, plain text), `store_url`
  (`untrailingslashit( home_url() )`), `first_name` / `last_name` whatever
  the contact sync's field selection (left out when unknown — see the
  rule below), `<kind>_automation_at` and
  `<kind>_coupon_code` / `<kind>_coupon_expires_at` — the code fields sent
  `''` until the flusher issues a code (DiscountCodeIssuer overwrites
  them; AutomationDiscount::issue() treats `''` as "no code yet").
  Contact sync itself still sends only the selected fields.
- **First order** adds `is_first_order` (`true`), `order_number`
  (`get_order_number()`), `currency`; `order_id` and `order_currency` stay.
- **Abandoned cart** adds `currency` and `abandoned_cart_url` (always
  `''`: no restore link is built — out of scope, a template links the
  cart page); `product_price_N` / `product_base_price_N` are one unit's
  price with tax, `wc_get_price_including_tax()` of the current and the
  regular price, whatever the shop displays (they were the display price,
  which leaves tax out on a shop set to show prices without it; the
  Discount Rules for WooCommerce reduction keeps the legacy Helper's
  check); `product_description_N` is plain text (tags stripped,
  entities decoded, then escaped like the other product text);
  `product_url_N` / `product_image_url_N` are no longer HTML-escaped.
  `abandoned_cart_purchased_at` is not added to the reminder: it reaches
  the contact through the purchase marker (PRO-1723), and an empty value
  on every reminder would erase it.
- **Transactional** adds `store_name` (escaped like every text field) and
  `store_url`; `product_description_N` is plain text; `over_10_products`
  is sent `''` at ten products or fewer (it was left out).
- **Names that keep another meaning, kept beside the common one:**
  `store` (site URL, `get_site_url()`) beside `store_url` (front page);
  `order_currency` beside `currency`; `order_id` beside `order_number`;
  `site_title` beside `store_name`.
**Contact fields are left out, email-only fields are sent empty (Erkki,
2026-12-08):** this refines the Story's "every parameter is always sent".
A field that lives on the Smaily contact — `first_name`, `last_name`,
`language`, the purchase marker `abandoned_cart_purchased_at` — is left
out when the store does not know it, because Smaily wipes a field sent
empty and keeps one left out (the F3-47 / PRO-1729 omit rule stays;
`EmailParameters::names()`). An email-only field — `<kind>_coupon_code` /
`<kind>_coupon_expires_at`, `abandoned_cart_url`, the product slots,
`over_10_products` — is always sent, `''` when empty, so a stale code from
an earlier email of the automation is cleared. This reverses CON-199's
"left out, so an earlier code stays". The transactional emails are sent
through `message/send.php` and write nothing to the contact, so their
names stay as before (always sent).
**Text stays HTML-escaped — a deliberate deviation from "text is plain":**
the cart and transactional text values (names, product names and
descriptions, methods, the store name) are `htmlspecialchars()`-escaped,
so `&` goes out as `&amp;`. The escaping is a security fix, not
cosmetics: the 2026-07-23 security delta audit found that checkout input
(the billing name, chosen by whoever places the order, who also chooses
the recipient) reached the transactional email unescaped — a content
injection path into the email if Smaily's merge-tag substitution does not
escape — and PRO-1537 escaped it, as the cart payload already did. Plain
text here means no HTML markup in the value (descriptions are stripped of
tags before they are escaped). Links are not escaped.
**Personal data:** the names ride the queue rows like every field; the
eraser blanks them (pinned by `SmailyQueuePrivacyTest`).
**Relationships:** PRO-1681 (run markers), CON-199 (discount codes),
PRO-1729, F3-47, PRO-1537, PRO-3796 (`over_10_products` prefilled).

### CON-506 — The transactional emails' tax and fee rows add up to the order total (Erkki, 2026-12-08)

**Context:** the transactional emails carried `order_subtotal`,
`order_shipping`, `order_tax` and `order_total`, but no fee: a bottle
deposit, a handling or payment fee, or free shipping given as a negative
fee (a WooCommerce fee line) was missing, so the rows fell short of the
total. The tax came from the order's stored `get_total_tax()`, and the
shipping from the stored `get_shipping_total()` + `get_shipping_tax()`,
which a fee or shipping plugin can leave out of step with the order's own
lines: in the pilot shop (1–8 Dec 2026) the stored tax differed from the
lines' taxes in 447 of 540 paid orders (303 missed exactly the shipping
tax), while the total equalled lines + fees + shipping with tax in all
540. The pilot merchant Prike moves its order confirmation off a Nocode
flow only once the rows add up.
**Decision (Erkki, 2026-12-08; fee slots as specified):**
- **Read from the lines, never the stored totals:** `order_subtotal` =
  the product lines, `order_shipping` = the shipping lines
  (`get_shipping_methods()`), each line's `get_total()` +
  `get_total_tax()` (gross, PRO-1241); `order_tax` = the taxes of the
  product, fee and shipping lines. `get_total_tax()`, `get_shipping_total()`
  and `get_shipping_tax()` are no longer read. `order_total` stays the
  stored `get_total()` — what was charged; correcting a shop's stored
  totals is out of scope.
- **Fees:** `order_fee_name_N` (the name, HTML-escaped like every text
  field, PRO-1537) and `order_fee_N` (the fee with its tax, sign kept, in
  the common amount format, `EmailParameters::amount()`), N = 1..10,
  every unused slot `''` and always sent, like the product slots;
  `order_fees_total` (every fee, those past slot 10 included, `0.00 EUR`
  without fees) and `over_10_fees` (`true` or `''`). A negative fee is
  never netted into `order_shipping`. No `_raw` twin for the fees (not
  asked for).
- **Rounding — each line is rounded, then the lines are added:** every
  line's gross amount and its tax are rounded to `wc_get_price_decimals()`
  before they are summed. WooCommerce stores a line's net amount unrounded
  when prices are entered with tax (10.00 at 24 % VAT: 8.06452 + 1.94 tax)
  and charges the rounded line (its cart rounds each line's tax and net
  amount before the total), so rounding the sum read 20.01 for two such
  lines where 20.00 was charged — a cent over the total. This changes
  `order_subtotal` by a cent only on such an order, where it did not add
  up before; an order with no fees and consistent stored totals reads the
  same figures as before.
- **Result:** `order_subtotal` + `order_fees_total` + `order_shipping` =
  `order_total` exactly in the store's decimals whenever the stored total
  equals the lines (as in all 540 pilot orders).
**Relationships:** PRO-3190 (the subtotal, tax and shipping fields),
PRO-1241 (gross money), CON-495 (the amount format), CON-501 (ticked
order fields, out of scope here).

### CON-478 — A newsletter form signup goes through the plugin and starts the store's welcome (Erkki, 2026-12-08)

**Context:** the four shopper signup forms — the newsletter block, the
`[smaily_connect_newsletter_form]` shortcode, the classic widget and the
Elementor newsletter widget — posted straight to Smaily's public opt-in
address, each starting a workflow chosen in its own settings. The store never
saw the signup, so the store's welcome (PRO-4093) did not cover them, and a
store with several forms could run several "welcome" workflows.
**Decision (Erkki, 2026-12-08):** all four forms post to the store and start
the store's one welcome. This supersedes PRO-4093's bullet "the newsletter
block, shortcode and widget are not covered".
- **The route:** `POST /wp-json/smaily-connect/v1/signup`
  (`REST\SignupEndpoint`), a plain HTML form post answered with a 303 back to
  the form's success or failure page carrying the `code` the forms already
  read (101 signup, 204 an address that is not one, 500 not queued). Guards,
  in order: 404 without a main Smaily account (`Credentials::has_default()`
  — not setup_completed: a store that never finished the wizard kept its
  forms working); `RequestThrottle` 5 per 60 s per `REMOTE_ADDR`;
  `Sec-Fetch-Site: same-origin`, else — a browser without Fetch Metadata
  (Safari before 16.4) — an `Origin` equal to the store's own; the form's
  signed settings (`Smaily\SignupForm`); a honeypot (`smaily_connect_hp`,
  answered like a signup, nothing queued); one address of at most 254
  characters that `FILTER_VALIDATE_EMAIL` and `is_email()` both accept. No
  nonce: the forms are served from full-page caches. `Cache-Control:
  no-store, private` on every answer. Verified 2026-12-08 in Chromium: a plain
  same-origin form post sends `Sec-Fetch-Site: same-origin` and `Origin`.
- **Signed form settings:** the language, the two return pages and the
  merchant's hidden fields ride the form as one base64 JSON value with an
  HMAC-SHA256 under `wp_salt( 'nonce' )`. The route uses only what this site
  signed, so a request can neither add a contact field (the plugin's own
  `smaily_rec_profiling`, say) through the store's authenticated API nor send
  the shopper to another site. The signature never expires (cache-safe); a
  changed salt refuses the forms a cache still serves until it is renewed.
- **What is queued** (`HookHandler::enqueue_form_signup()`): one
  `contact.sync` row with `is_unsubscribed` 0, the language, `name` and the
  hidden fields, routed to the language's account (`ContactAccount`,
  CON-446) — whatever the contact sync switch and mode say, as the forms
  always subscribed. With the welcome allowed (`welcome_allowed()`: setup
  completed, the toggle, `smaily_connect_welcome_eligible` with source
  `newsletter_form`) an `automation.welcome` row follows, through the usual
  per-language workflow routing and the per-request one-welcome-per-address
  dedupe. The contact row comes first in the queue, so with contact sync off
  the contact carries the language before the workflow starts and can branch
  on it.
- **`force_opt_in` true on that welcome only** (the row's `force_opt_in`
  key, read by the Flusher for a welcome; `AutomationRouter` passes it): a
  form signup is new consent, like Contact Form 7 (PRO-3824) and the
  Elementor Pro action (PRO-3806). The welcome then reaches a contact who
  unsubscribed earlier even when its subscribe row has not gone through yet.
  Every other trigger keeps PRO-1716's `false`.
- **One form welcome per address per 24 h**, across requests (transient
  `smly_form_welcome_<wp_hash(lower-cased address)>`, finite TTL, never the
  address in clear): the route is public, so a sender with many addresses
  could otherwise make the store's Smaily account mail one person again and
  again. The subscribe is queued on every valid signup.
- **The forms lose their workflow choice:** the block's Autoresponder
  dropdown, the widget's select, the Elementor control and the shortcode's
  `autoresponder_id` are gone; a saved value is ignored. The partial still
  receives `autoresponder_id` (empty) and `subdomain`, so a theme's own copy
  of `smaily/smaily-public-basic.php` raises no warning — it keeps posting
  straight to Smaily until the theme updates it.
- **On the update** (`Migration\FormWorkflowAdoption`, one Action Scheduler
  action from the hourly jobs check, never in the upgrade request): when the
  welcome has no workflow mapped and the forms chose ONE, that workflow
  becomes the welcome's (one `default` row on the main account, the fallback
  of every language) and the welcome is switched on; when they chose several,
  nothing is picked. Either way an admin notice lists the workflow numbers
  until dismissed. A store whose welcome has a workflow keeps it, with no
  notice. Read: post content (published, private, scheduled), Elementor data
  of such posts, the classic widget's options, block and text widgets — at
  most 1,000 posts per query.
**Rationale:** one welcome per store, the same for every signup point, and a
store route the store can guard.
**Alternatives:** keep the forms on Smaily's opt-in and add the welcome there
— not possible, the store never sees the signup; an allow-list of field names
instead of signed settings — rejected, a request could still name another
contact's fields or another site's return page.
**Relationships:** supersedes PRO-4093's forms carve-out; builds on PRO-4093
(the welcome gates), PRO-1716 / PRO-3824 (`force_opt_in`), CON-446 (account
routing), CON-250 (the public-route guards). Pinned by
`tests/Unit/REST/SignupEndpointTest.php`, `tests/Unit/Smaily/SignupFormTest.php`,
`tests/Integration/NewsletterSignupTest.php` and
`tests/Integration/FormWorkflowAdoptionTest.php`.

**CON-478 addendum — pre-3.28.0 audit fixes (Erkki approved all, 2026-12-08).**
The pre-3.28.0 audits
(`docs/audits/SECURITY_DELTA_AUDIT_2026-12-08_3.28.0.md`,
`docs/audits/CODE_QUALITY_DELTA_AUDIT_2026-12-08_3.28.0.md`) found that some
of the guarantees above hold only against anonymous requests. Changes:
- **S-L1 — the route, not the signature, keeps the plugin's fields and the
  return pages.** The site signs whatever a block, shortcode or widget
  renders, a Contributor's preview included, so "signed" means "rendered
  here", not "chosen by an admin". `SignupEndpoint::merchant_fields()` drops,
  compared lower-cased, every hidden field the plugin owns on the contact:
  `email`, `language`, `is_unsubscribed`, every `smaily_rec_*`, the three
  automation date markers (`welcome_automation_at`,
  `first_order_automation_at`, `abandoned_cart_automation_at`) and
  `abandoned_cart_purchased_at` (workflow exit conditions), and the six
  discount code fields (`AutomationDiscount::FIELDS`). The cart template
  fields (`product_*_N`, `is_abandoned_cart`) are content, not state, and
  stay allowed. The return pages pass `wp_validate_redirect()` (so the
  `allowed_redirect_hosts` filter can add a merchant's other domain); a page
  on another host — and every answer for a form whose settings this site did
  not sign — goes to the form's own page (the request's `Referer`, when it
  is on the store), else the front page.
- **S-L3 — the form rows' name is a keyed hash:** `form:` +
  `substr( wp_hash( lower-cased address ), 0, 16 )`, like the cooldown key
  and CON-431's `anonymous_id()`. The eraser still nulls `contact_key` and
  keeps the name, which no longer matches a candidate address. Nothing
  reads the name: the exporter, the eraser, the checkout withdrawal and
  `StaleSubscription` all key on `contact_key`, which is unchanged.
- **S-L4 — a fixed window, for every caller.** `RequestThrottle::exceeded()`
  keeps `{count, start}` and writes each hit with the expiry its window began
  with; it used to re-arm the 60 s on every hit, so a trickle kept a full
  bucket closed. Changed generically: every caller (`/relay`,
  `/recommendations`, `/land`, `/signup`, the onboarding start) already
  documented a fixed window, and a fixed window never lets through less than
  the sliding one did (at most twice the ceiling across a window boundary). A bare count an older version stored starts a new window. Every
  refusal past the account check — the throttle, another site, settings this
  site did not sign, an address that is not one — answers the plain form
  post with a 303 to the failure page this site signed (`code` 500, or 204
  for the address; the forms read any code but 101 as a failure), never a
  page of JSON. The forms post without script, so no JSON answer is kept;
  only the 404 without a Smaily account stays a bare answer.
- **S-L2 — form welcomes keep the welcome's discount code, capped (Erkki's
  decision):** at most `HookHandler::FORM_WELCOME_CODES_PER_ADDRESS` = 3
  form welcomes per posting address (`REMOTE_ADDR` only, never a forwarding
  header) in 24 h carry a code — counted when the welcome is queued, in a
  `RequestThrottle` fixed window under `smly_form_codes_<wp_hash(address)>`
  (finite TTL, so autoload off). A later one is queued with
  `discount_code_withheld` true (`AutomationDiscount::PAYLOAD_WITHHELD`):
  the welcome still goes out, its code fields empty as CON-495 sends them,
  and the Event Log's Details note says why. Plus-addressing therefore
  yields three codes a day per posting address, not one per POST. A store
  behind a proxy that does not restore the shopper's address shares one
  count — the same real-IP setting the signup limit needs.
- **CQ L1 — the one-time adoption step is bounded:** at most
  `FormWorkflowAdoption::MAX_ATTEMPTS` = 3 runs, each counted in
  `smly_plus_form_workflow_attempts` before its work (LegacyOrderDateIndex's
  shape, so a run PHP stops counts too); then never scheduled again. The
  Elementor data is read as ids first and then 20 values a query
  (`ELEMENTOR_BATCH`), never up to 1,000 blobs at once.
- **Post content the same way (after 3.28.0):** ids first (the same `LIKE`
  scan, the same 1,000-post cap), then 50 values a query (`CONTENT_BATCH`).
**Relationships:** pinned by `tests/Unit/REST/RequestThrottleTest.php`,
`tests/Unit/REST/SignupEndpointTest.php`,
`tests/Integration/NewsletterSignupTest.php` (the code cap, the row name after
an erasure, the reserved field, the return pages, the 303 refusals) and
`tests/Integration/FormWorkflowAdoptionTest.php` (three attempts, more
Elementor pages than one batch).

### CON-503 — A refused link to another Smaily account's engine store releases the engine's new connection (2026-12-08)

**Context:** the setup exchange refuses a link whose engine store belongs to
another Smaily account (CON-289). By then the engine has already created the
connection and its key, and the plugin dropped the key, so the engine kept a
connection that nothing uses. Contract v1.37.3 §1 (INT-332/INT-333) says the
connector then calls §16 with the key the exchange returned. CON-289 had
decided not to, because §16 could pause the other account's store. §16 pauses
a store only when the calling connection was its last active one, and this
connection is the one the exchange itself created: releasing it puts the
store back as it was before the link was used (a store with another
connection answers `connection_removed`; a store that was paused, or was
never connected, is so again).
**Decision:** `SetupExchange::exchange()` calls `release_connection()` in the
`account_mismatch` branch, before it returns the refusal:
- one `Client::store_uninstall()` call (§16) with the reply's `api_key`,
  `engine_base_url` and endpoints map — the same single-attempt mode as
  Disconnect (CON-219): one attempt of at most 3 s, no redirect, no retry;
- only for a reply that passed `is_allowed_reply()` — the mismatch check runs
  after the PRO-3623 host check, so no other host is ever called;
- the key lives only in the request's memory: the refusal does not carry it
  and nothing stores it;
- a failure is swallowed with a debug line of the error code (`http=… error=…`)
  or the error class and `file:line`, never a message (CON-301); the merchant
  sees the same refusal whether or not the call succeeds.
- the call announces no result on `Client::RESULT_HOOK`
  (`without_result_announcements()`), like the key-less §21 calls: it is
  not the store's connection, so a failed release never marks a connected
  store's engine connection failing in ConnectionHealth.
Every other refusal of the exchange sends nothing (out of scope).
**Mock:** no change needed — the mock's §16 route already records every call
with its key and plays a failing engine (`set_store_uninstall_fails()`).
**Relationships:** supersedes the "not revoked" paragraph of CON-289; CON-219
(§16 from Disconnect and uninstall). Pinned by
`tests/Unit/Smaily/RecEngine/SetupExchangeTest.php` and
`tests/Integration/RecEngineSetupExchangeTest.php`.

### CON-272 — The admin's browser follows a console link only on the engine host (2026-12-08)

**Context:** the "Open Campaign Intelligence" button (CON-228) asks the engine
for a one-time §24 link and sends the admin's signed-in browser there.
`ConsoleEntryEndpoint::is_engine_link()` accepted any `https://` URL, so a
compromised or misconfigured engine answer could send an admin to any site
(security delta audit 2026-11-02, L2). Contract §24 calls the URL opaque and
shows it on `https://intelligence.smaily.com`; it names no other host.
**Decision:** the endpoint answers a link only when
`SetupExchange::is_allowed_engine_url()` accepts it — the setup exchange's own
rule (PRO-3623: `https`, exactly `intelligence.smaily.com`, no port, no user
info), called, never copied, so the integration suite's
`SMAILY_CONNECT_TEST_ENGINE_HOST` applies the same way. Any other link gets the
route's existing `502 invalid_engine_response`, now with a `message` the plugin
words (never the engine's text or the link, CON-301); the admin's tab is closed
and nothing is opened. `is_engine_link()` is gone.
**What it does not check:** the stored connection. The rule reads only the link
the engine answers, so a connection stored on another host (PRO-3623 keeps it)
still syncs, disconnects and shows its console address on a `404`; only a link
off the engine host is refused. The audit's suggestion (the stored base URL's
host) was not taken: it would trust exactly the stored host PRO-3623 no longer
lets a new connection choose.
**Relationships:** PRO-3623 (the rule), CON-228 (the route), CON-301 (plugin-
worded messages). Pinned by `tests/Unit/REST/ConsoleEntryEndpointTest.php`,
`tests/Integration/ConsoleEntryTest.php` (mock switch
`RecEngineMockServer::set_console_entry_link_base()`) and
`admin/src/components/steps/OpenConsoleButton.test.tsx`.

### CON-63 — The storefront's Smaily consent read waits 3 s and pauses for 2 minutes after Smaily does not answer (Erkki, 2026-12-09)

**Context:** a logged-in shopper's cards request (`GET /recommendations`,
`StorefrontRecommendations::identity()`) and the My Account dashboard
(`ProfilingConsentAccount::render()` → `known_preference()`) read the
shopper's profiling consent from Smaily on a miss in the daily cache. That
read used the Smaily client's 30 s timeout with no store-wide pause, so during
a Smaily outage each logged-in shopper's first such request of the day held a
PHP worker for 30 s. The page itself never waited (the cards load after it,
PRO-3835), and the engine call already pauses (PRO-3857). The browse relay
(`/relay`, `BeaconEndpoint::attach_logged_in_identity()`) made the same read
for a logged-in shopper's browse events, on a storefront request too.
**Decision (Erkki's option (c)):** keep the Smaily read — consent stays
strict — but on these three storefront paths only (the cards request, My
Account, the browse relay):
- the read waits at most `ProfilingConsent::STOREFRONT_READ_TIMEOUT_SECONDS`
  = 3 s (the whole request, as the browse relay's 3 s), one attempt (the
  Smaily client never retries), through `Smaily\Client::get_contact_consent(
  $email, $timeout )`;
- a read Smaily does not answer (timeout, network failure) or answers 5xx
  sets the transient `smly_profiling_paused_<account key>`
  (`READ_PAUSE_PREFIX`) for `READ_PAUSE_TTL` = 2 minutes, finite, so stored
  with autoload off. While it is set no storefront request reads that
  account (`ProfilingConsent::pauses_storefront_reads()` is the rule). An
  answer — 2xx, Smaily's 206 not-found, any 4xx (429 included) — never
  pauses;
- a failed or paused read stores nothing: no guess in the daily cache, no
  last-known state, no durable opt-out. The cards request treats consent as
  NOT given for that request (no recommendations, the engine is not asked);
  My Account shows what the store already knew — a durable opt-out or the
  last read answer — else the "couldn't load your preference" state with
  the opt-out button (PRO-3189), as after a failed read before; the relay
  attaches no `customer_email` and forwards the events anonymous — never
  dropped — as for an opted-out contact (PRO-1389). The relay's own
  single-attempt engine call (PRO-3620) is unchanged.
**Keying:** per Smaily account key, because the read is account-routed
(CON-472): the contact's own account, and in the account-per-language mode
the other accounts read for an objection (CON-480) — each read checks and sets
its own account's pause. Two keys that hold the same subdomain pause
separately.
**Unchanged:** every other read keeps the client's 30 s and the old fallback —
`may_profile()` (the login merge's background action), the contact sync, the
queue flushers, the imports and the admin. A store with no Smaily client for
the account has nothing to wait on and answers as before. A storefront read
that Smaily answers is remembered exactly as before (daily cache, last-known
state, durable opt-out, the engine's §10 opt-out).
**Relationships:** PRO-3857 (the engine's storefront pause this mirrors),
PRO-1194 / F3-31 (the fallback the other reads keep), PRO-2513 / PRO-3189
(My Account's unknown state), CON-472 / CON-480 (account routing). Pinned by
`tests/Unit/Privacy/ProfilingConsentTest.php`, `tests/Unit/Smaily/ClientTest.php`,
`tests/Unit/REST/BeaconEndpointIdentityTest.php`
and `tests/Integration/StorefrontSmailyReadPauseTest.php` (a hanging Smaily
faked at `pre_http_request`, waiting the request's own timeout).

### CON-329 — A cancelled order that was never paid is not sent to Campaign Intelligence (Erkki, 2026-12-08)

**Context:** when a shopper leaves an online payment unfinished (or a bank
transfer never arrives), WooCommerce later cancels the unpaid order, and the
plugin sent it with status `cancelled` — `map_status()` maps `cancelled` to a
sale-side enum, and pending/on-hold → cancelled is an engine-status change.
The engine never counts it as a purchase, but it still fed the customer's
website and the onboarding check: only noise. The engine side asked on
2026-11-17 that such an order is not sent at all; Erkki confirmed on
2026-12-08.
**Decision:** "never paid" is WooCommerce's own payment date:
`$order->get_date_paid()` is null. WooCommerce sets it in `payment_complete()`
and when the order first reaches processing or completed
(`WC_Order::maybe_set_date_paid()`, every release from 3.0, so WC 6.9.4 too),
and keeps it when the order is cancelled or refunded later. `is_paid()` is no
signal: it reads the CURRENT status, which is false for every cancelled
order. The rule is `OrderPayloadBuilder::engine_status( $order )` —
`map_status()` of the current status, and `''` for a `cancelled` order with
no payment date — and every path asks it: the live hook
(`OrderHookHandler`: a transition to cancelled loads the order and queues
nothing, like a pending one — the record was never going to be ingested, so
this is not a LESSONS §2.11 drop), and `OrderFlusher::row_to_object()` (a
retry, and the order import's rows), where it is the existing status
terminal skip: marked sent, nothing POSTed, `last_response`
`{outcome: "skipped"}`, no reason code (the status skip never had one), never
counted in the import's `sent_count` (CON-248). The import's SQL still reads
every cancelled order — the payment date lives in another table on both
storages — so its total counts these orders and the flusher skips them.
**What it does not cover:** only `cancelled`. A custom fulfilment status
reached without processing has no payment date and still goes through as a
sale (F3-42); `refunded` is untouched. A cash-on-delivery order reaches
processing, so WooCommerce stamps a payment date and a later cancel is sent.
An order already sent stays in the engine (no delete). The registered buyer
of such an order is not queued by the live hook (no order row).
**The customer scope follows (same PR):** `CustomerScope::buyers_sql()` — the
live check and the customer import's page query — counts a cancelled order
only with a payment date (HPOS `wc_order_operational_data.date_paid_gmt`,
legacy `_date_paid` / 2.6's `_paid_date` postmeta, as `WC_Order` reads it); the
orders import's own total (`OrderBackfillJob::count_orders()`) is another
query and is left as it is.
**Relationships:** F3-42 (the status denylist), CON-330 (the flusher's terminal
skips), CON-248 (the import's count). Pinned by
`tests/Unit/Smaily/RecEngine/OrderPayloadBuilderTest.php`,
`tests/Unit/Integrations/WooCommerce/OrderHookHandlerTest.php`,
`tests/Unit/Smaily/RecEngine/OrderFlusherTest.php`,
`tests/Integration/RecEngineOrdersTest.php` and
`tests/Integration/RecEngineOrderBackfillTest.php`.

**Addendum — the pre-3.29.0 audit's CQ-L1 (Erkki, 2026-12-09): a
cancellation of an order sent as a sale is sent.** "No payment date" is not
"never sent as a sale": a custom fulfilment status reached from pending or on
hold, or a virtual-only order a staff member moves to Processing by hand, is
sent as `processing` with no payment date, and without its cancellation the
engine keeps it as a purchase. So the order meta
`OrderPayloadBuilder::META_SENT_AS_SALE` (`_smly_rec_sent_as_sale`, `'1'`) is
written when the engine STORED the order as a sale — the D6 answer, not the
enqueue: `AbstractD6Flusher` calls `on_stored()` for each row it marks sent
that is neither in `errors[]` nor in `skipped_orders[]`, and `OrderFlusher`
passes the sent wire status to `OrderPayloadBuilder::remember_sent_as_sale()`.
That writes the mark through the order API (`update_meta_data()` +
`save_meta_data()`, HPOS-safe) only for a `processing`/`completed` send of an
order with no payment date (a paid one is sent when cancelled anyway), once.
`engine_status()` then answers `cancelled` for a cancelled order that has the
mark; a never-paid order the engine never stored as a sale stays unsent, as
above. The enqueue was not the moment: a queued row can still be refused, fail
or be skipped as older than the horizon, and the engine would then have no
sale to cancel. **Orders sent before this change carry no mark:** a
custom-status (or hand-moved virtual) order sent as a sale by 3.28.x or
earlier and cancelled after the update stays a purchase in the engine
(accepted). The only evidence is the queue's `sent` rows, which the janitor
keeps 30 days (import rows 7) and which have no `entity_id` index — a check
there would scan the sent rows for every never-paid cancelled order, the
import meets each one in the store's history, and it would still miss
anything older than a month. Pinned by the sent-as-sale cases of
`OrderPayloadBuilderTest`, `OrderFlusherTest` and `RecEngineOrdersTest`
(a `label-printed` order from pending → sent as `processing` → cancelled →
sent as `cancelled`).

### CON-56 — The blocks move to `@wordpress/scripts` 37 (2026-12-09)

**Context:** Dependabot #320 (`glob` 7 in `blocks/package-lock.json`) could
not close under `@wordpress/scripts` 27: its parents (Jest 29, test-exclude,
rimraf, markdownlint-cli, globby 6) came from that chain, and four `blocks/`
overrides existed only for it. The earlier CON-56 entry kept 27 for want of
another reason; this alert is the reason (PRO-3444).
**Decision:** all four workspaces take `@wordpress/scripts` ^37 (37.3.0;
Node `^22.22.2 || ^24.15.0 || >=26`, CI and release run Node 22, today
22.23.x). What the major changes, and what follows here:
- JSX compiles to `react/jsx-runtime`, loaded from the `react-jsx-runtime`
  handle (WordPress 6.6+, our floor) instead of `react`. Every
  `*.asset.php` swaps `react` for `react-jsx-runtime`; no other handle moves,
  `block.json` files and CSS are byte-identical, bundles keep the same string
  literals. The checkout opt-in block's WooCommerce dependency extraction
  plugin (3.1) does not know the module and bundled React 19's runtime — a
  copy whose elements the site's React 18 cannot render — so its
  `webpack.config.js` maps the module to `ReactJSXRuntime` /
  `react-jsx-runtime` itself. The WooCommerce plugin's 4.x/5.x depend on the
  WordPress plugin's `next` tag (5.x also needs Node 24); not taken.
- ESLint 10 reads only flat config: `blocks/eslint.config.cjs` (loaded by an
  `eslint.config.cjs` in each workspace) keeps the 27 setup's rules — the
  WordPress preset, WordPress/WooCommerce packages treated as runtime
  externals (`import/internal-regex` + `no-unresolved` ignore, which
  `@wordpress/eslint-plugin` 29 dropped), Jest rules for `__tests__`. The two
  `.eslintrc` files go.
- `test-unit-js` is Vitest since 36; the Jest suites stay Jest through
  `test-unit-jest` with the migration guide's legacy set
  (`@wordpress/jest-preset-default` 14.2, `babel-jest` / `jest` 30.5, the
  build's own `@wordpress/babel-preset-default` 10) in `blocks/jest.config.cjs`.
- The shared lint/test tools are `blocks/package.json` devDependencies, so
  `npm run ci` there passes `--include-workspace-root`. It also pins
  `prettier` to `npm:wp-prettier` (a fresh lockfile otherwise dedupes the
  alias onto plain prettier) and React 18 (else the babel preset's React 19
  is hoisted and the checkout test has two React copies).
- The lockfile is regenerated (1703 → 1722 entries), so the checkout block's
  `@wordpress/*` editor devDependencies take their latest in-range releases;
  they are externals and only reach lint and tests.
- Two source lines change for the new lint: an unused `catch` binding
  (`landingpage/src/urlParser.js`) and one indent (`landingpage/src/edit.js`).
**Overrides:** removed — `@puppeteer/browsers` / `puppeteer-core@13` /
`puppeteer-core@20` (tar-fs, ws), `@sentry/node` (cookie),
`@typescript-eslint/typescript-estree@6`, `@wordpress/scripts@27`
(cross-spawn 5), `adm-zip`, `copy-webpack-plugin@10`, `get-uri@6`,
`markdownlint-cli@0.31`, `markdownlint@0.25`, `postcss-selector-parser`,
`sockjs@0.3`, `webpack-dev-server` (it would now force 6 back to 5): each
parent is gone or now asks for a patched version itself. Kept —
`uuid@<11.1.1` (the checkout block's `@wordpress/block-editor` 14 still asks
for uuid 9). Added — `npm-packlist@3 → glob ^14.0.6`: wp-scripts 37 still
lists npm-packlist 3 (for `plugin-zip`, which we never run), which asks for
glob 7; wp-scripts calls only `packlist.sync()`, whose walker calls only
`glob.sync()`, which glob 14 keeps. With it no glob 7 is left (10.5, 13.0.7,
14.0.9 remain) and #320 closes.
**Audit after:** `npm audit` in `blocks/` — 0 critical, 0 high, 31 moderate,
3 low (before: 9 high, 84 moderate, 1 low). The moderates are glob ≤14.0.5
under Jest 30 / test-exclude, the Jest 30.5 family itself, the editor
packages' `@babel/runtime` / `showdown`, and wp-scripts 37's own markdownlint
and npm-packlist chain; npm's only fix for them is a downgrade.
**Checked:** blocks build, lint and test green; the block render integration
tests (56) pass on WordPress 7.2 / WooCommerce 10.7 and on the oldest stack
(6.6.11 / 6.9.4 / PHP 8.0); in both editors the four blocks register and
render with no new console error (the 6.6 editor's "smaily/checkout-optin is
already registered" shows with the old build too), and the checkout opt-in
box renders and ticks on the 7.2 block checkout. `wp-scripts start` and
`start --hot` run.
**Relationships:** PRO-3858 (the overrides), PRO-3444 (this major), the
earlier CON-56 entry (kept 27), CLAUDE.md "The blocks build with
`@wordpress/scripts` 37".

### CON-70 — The upgrade lock's stale takeover is one conditional UPDATE (2026-12-09)

**Context:** `Support\UpgradeLock` (PRO-2434) took a lock older than 15 minutes
by `delete_option()` and then `add_option()`. Two requests that both read the
same stale value could both do that: the second one's delete removed the lock
the first had just added, its add then succeeded, and both requests ran
`Activation::run()` — the parallel migration the lock exists to prevent.
**Decision:** the takeover is one compare-and-set, `UPDATE … SET option_value =
<now> WHERE option_name = <lock> AND option_value = <the value this request
read>`; one changed row means this request holds the lock, and the key's
object cache entry is deleted after it. Of two requests that read the same
stale value, only the first write still matches. Unchanged: `add_option()`
for a free lock (now also when the row disappeared between the failed insert
and the read), the 15-minute rule, an unreadable value treated as abandoned,
release in `finally`, the version stamp last.
**Not covered:** `release()` still deletes the row whoever holds it, so a
holder that outlives the 15 minutes and is taken over removes the new
holder's lock when it finishes.
**Relationships:** PRO-2434 (the lock). Pinned by
`tests/Integration/UpgradeLockTakeoverTest.php` (two takeovers of one stale
value; a second `acquire()` that read the same stale value, which acquired on
the old code) and `tests/Unit/Support/UpgradeLockTest.php`.

**Addendum — a free lock is one INSERT IGNORE (CQ-L2, Erkki, 2026-12-09):**
the "Unchanged: `add_option()` for a free lock" above was not atomic.
WordPress's `add_option()` first reads the option and then runs `INSERT …
ON DUPLICATE KEY UPDATE`, so of two requests that both found no lock, the
second overwrote the first's value in a later second and also got `true`;
the "released meanwhile" retry skipped even the read (the failed
`get_option()` had put the key in `notoptions`). Both requests then ran
`Activation::run()`. Now a free lock is taken by `INSERT IGNORE INTO
options (option_name, option_value, autoload) VALUES (<lock>, <now>,
'no')`; exactly one inserted row means this request holds the lock. The
key's object cache entry and `notoptions` are deleted after the insert, won
or lost, so a lost insert's following read sees the other request's row,
not a cached absence. The retry
uses the same statement. Unchanged: the takeover's conditional UPDATE, the
15-minute rule, release in `finally`, the version stamp last. Pinned by
`UpgradeLockTakeoverTest::test_two_requests_that_both_find_the_lock_free_leave_one_holder`
(the second request runs between the first's free read and its write; both
held the lock on the old code).

### CON-510 — A shopper's own newsletter tick starts the welcome whatever the contact sync setting (Erkki, 2026-12-09)

**Context:** the cross-connector rule of 27 Nov 2026 (CON-397) is that the
welcome follows the shopper's own act of subscribing, not the contact sync
setting. Magento (CON-477) and Shopify follow it, and in WooCommerce the
newsletter forms do since 3.28.0 (CON-478). A tick at checkout (classic or
block), on the My Account registration form or in My Account → Account
details still started the welcome only where contact sync sent that
contact (PRO-4093): never with the switch off, and in the checkout-only
mode never for a registration or My Account tick.
**Decision:** every storefront tick with the welcome allowed (setup
completed, the toggle, `smaily_connect_welcome_eligible`) starts it,
whatever the contact sync switch and mode say. This supersedes PRO-4093's
gate "contact sync sending the contact" and its "`force_opt_in` stays
`false`" for these ticks. All tick welcomes go through
`HookHandler::enqueue_tick_welcome()`:
- **Where contact sync does not send the contact with the tick** — the
  switch off, or a mode whose audience (`ContactAudience`) leaves it out —
  the tick first queues the contact itself, the form path's minimal write:
  email, language, `is_unsubscribed` 0, routed to the language's account
  (`ContactAccount`, CON-446), entity `<user>:consent` for an account,
  `order:<id>` for a guest. It is queued before the welcome, so the contact
  carries the language when the workflow starts and can branch on it.
  Nothing else of the contact is written by it; contact sync itself still
  sends nothing.
- **Where contact sync sends the contact**, it is unchanged: contact sync
  writes the contact (the consent change, CON-442's checkout subscribe) and
  the tick adds only the welcome.
- **`force_opt_in` true on every tick welcome**, as on a form signup
  (CON-478), Contact Form 7 (PRO-3824) and the Elementor Pro action
  (PRO-3806): a tick is new consent. Before this, a checkout tick with the
  switch on already re-subscribed an unsubscribed contact through its contact
  write (consent change; CON-442 for every mode), but a tick with the switch
  off re-subscribed no one, and neither did a My Account or registration
  tick under legitimate interest, whose contact sync sends no status. The
  welcome now re-subscribes in all of them, and reaches a contact whose
  subscribe row has not gone through yet.
- **Unchanged:** an account created or an order placed without a tick
  starts nothing; a staff edit in wp-admin, an import and the consent
  sync-back (`ContactReconciler`) write `user_newsletter` outside
  `run_as_storefront_optin()` and start no welcome — with the switch off they
  reach Smaily not at all. In consent mode the tick is still the consent
  record (`user_newsletter` 1, PRO-3406). One welcome per address per
  request.
**Magento (CON-477) differs in the write:** it sends no separate contact
write; with no contact sync queued the welcome request carries the whole
contact payload, `language` included, and `force_opt_in` stays false — its
STATUS lists "with contact sync off, a contact who unsubscribed in Smaily and
resubscribes in the store gets no welcome" as an open point. WooCommerce
follows its own form path instead, so the forms and the ticks do one thing.
**Rationale:** one rule for every signup point in every Smaily store plugin:
the shopper asked, so the welcome goes.
**Alternatives:** only the switch, not the mode (a checkout-only store's My
Account tick would still get no welcome) — rejected, the rule says "not the
contact sync setting", and the mode is part of it; Magento's welcome-only
request — not chosen, it leaves an unsubscribed contact unsubscribed.
**Erkki's decisions (2026-12-09):** besides the direction (the form path's
write where contact sync does not send the contact), Erkki confirmed two
choices made in the change: (1) `force_opt_in` true on every tick welcome,
with contact sync on or off; (2) in the "Checkout opt-in only" mode a
registration or My Account tick is written to Smaily as a subscriber and
gets the welcome.
**Relationships:** supersedes PRO-4093's contact-sync gate and its
`force_opt_in` bullet for the ticks; builds on CON-478 (the form path),
CON-446 (account routing), CON-442 (the checkout tick's subscribe), CON-395
(a retried subscribe never undoes a newer status). Pinned by
`tests/Integration/WelcomeTriggerAudienceTest.php` (contact sync on and off,
classic and block checkout, My Account, no tick, staff / import / sync-back),
`tests/Integration/ContactSyncToggleTest.php` and the PRO-4093 / CON-510
cases of `tests/Unit/Integrations/WooCommerce/HookHandlerTest.php`.

**CON-510 addendum — pre-3.29.0 audit fix S-L1 (Erkki approved, 2026-12-09).**
The pre-3.29.0 security audit
(`docs/audits/SECURITY_DELTA_AUDIT_2026-12-09_3.29.0.md`, L1) found that a
tick is as open to a script as the form route: WooCommerce fires the
checkout's processed hook before it takes the payment, and the checkout and
registration nonces of a logged-out visitor are the same for every visitor.
So a script could subscribe any address and start a `force_opt_in` welcome
with its discount code, once per pending order or account, without the form
route's limits (CON-478 addendum S-L2). **Decision:** every tick welcome has
the form path's limits, through one helper both paths call,
`HookHandler::enqueue_limited_welcome()`:
- **One welcome per address per 24 h**, the form path's keyed-hash
  transient (`FORM_WELCOME_COOLDOWN_PREFIX` + `wp_hash` of the lower-cased
  address): a form signup and a tick of one address count together,
  whichever comes first. This covers every tick — guest or account,
  checkout, registration or My Account — so a shopper who unsubscribes and
  ticks again the same day is subscribed again but gets no second welcome;
  under legitimate interest, two ticked checkouts in one day start one.
- **At most `FORM_WELCOME_CODES_PER_ADDRESS` = 3 welcome codes per posting
  address per 24 h**, the same `RequestThrottle` count
  (`FORM_WELCOME_CODES_PREFIX`), form signups and ticks together; a later
  welcome is queued with `discount_code_withheld` and goes without a code.
  The Event Log note now says "newsletter signups from one address (forms
  and ticks in the store)".
- **A request without a client address:** `RequestThrottle::client_ip()`
  returns `''` for a missing or non-IP `REMOTE_ADDR`, and such requests share
  one count, as on the form route and the relay (PRO-3620) — never skipped.
  A tick happens only in a storefront request (the checkout hooks,
  `run_as_storefront_optin()`), never in cron or WP-CLI, so an absent
  address there means a socket proxy (`unix:`), and skipping the count would
  give such a store unlimited codes.
- **Unchanged:** the tick's contact write (subscribe, language, account) is
  queued every time, never held; the per-request dedupe stays.
**Relationships:** pinned by `tests/Integration/NewsletterSignupTest.php`
(a tick and a form signup of one address, in either order, start one
welcome; four ticks from one posting address get three codes, then a
welcome without one; another posting address has its own count) and
`tests/Integration/WelcomeTriggerAudienceTest.php` (a second tick the same
day starts no welcome; a day later it does).

### CON-511 — The unsubscribe sync-back runs every 15 minutes on its own action (2026-12-09)

**Context:** `ContactReconciler` (F3-48.2), which mirrors Smaily's
unsubscribes (and re-subscribes) into the store's `user_newsletter` flag in
the "Subscribers only" mode, ran inside the daily `smly_plus_contact_sync`
tick. A contact who unsubscribed in Smaily stayed subscribed in the store for
up to a day. Magento, PrestaShop and Shopify read the same action log every
15 minutes (Magento: `smaily_contact_reconcile`, `*/15 * * * *`).
**Decision:** the sync-back is its own recurring Action Scheduler action,
`smly_plus_contact_reconcile` in group `smaily-connect-contact-reconcile`,
every 15 minutes (`ContactReconciler::HOOK` / `AS_GROUP` /
`INTERVAL_SECONDS`). `register_action_scheduler_jobs()` arms it; an updated
store gets it on the next `init`, because the update runs `Activation::run()`,
which drops the hourly verified marker. The group is in
`Deactivation::AS_GROUPS`. The daily tick no longer calls it, so it never
runs twice; the daily contact refresh stays daily. Unchanged: the
per-account loop over `ContactAccount::distinct_accounts()`, each account's
cursor and try/catch (CON-471), and the cursor rule — it moves only past
rows that were applied, so a read Smaily does not answer is read again on
the next run. No `Migrator::schema_ready()` gate: the run touches options
and user meta only, no table a migration adds.
**Gates:** setup finished, the "Sync contacts to Smaily" switch on, and the
"Subscribers only" mode. The switch is new here: the daily tick read Smaily
whatever the switch said. With contact sync off the store sends no contact,
so nothing is read either — as Magento (`isContactSyncActive`). The cursor
does not move meanwhile; when the switch goes on again the next run reads
from where it stopped, as far back as Smaily's action log keeps (about 30
days). *The mode gate is superseded by CON-520 (2026-12-11): every mode
reads, and every unsubscribe or delete is remembered.*
**Overlap:** Action Scheduler 3.9 schedules a recurring action's next copy
only after the run ends, so the action never overlaps itself. A second copy
(two registrations racing, or a manual run from the Action Scheduler screen)
could: a run that finds more than one `in-progress` action of the hook reads
nothing (two runs from one cursor could apply an older opt-in after a newer
opt-out). Two runs that start at the same moment may both skip; the next one
reads 15 minutes later.
**Relationships:** F3-48.2 / F3-48.3 (the reconciler and its daily wiring),
CON-471 (every account), PRO-2437 (the verified marker). Pinned by
`tests/Integration/ContactReconcileScheduleTest.php` (the action is armed
every 15 minutes; an unsubscribe reaches the store; a failed read keeps the
cursor; sync off, another mode and an unfinished setup read nothing; the
daily tick reads nothing; a second running copy reads nothing),
`tests/Integration/AccountPerLanguageConsentReadTest.php` (each account on
the new action) and `tests/Unit/BootstrapTest.php` (the gates, the overlap
guard, the registration count).

**CON-511 addendum — pre-3.29.0 audit fix CQ-L3 (Erkki's decision, 2026-12-09).**
The pre-3.29.0 code-quality audit
(`docs/audits/CODE_QUALITY_DELTA_AUDIT_2026-12-09_3.29.0.md`, L3) found that
the "contact sync off → read nothing" gate above disagrees with CON-510,
merged after it: with contact sync off a tick still subscribes the shopper
in Smaily and, in consent mode, writes `user_newsletter` 1. After an
unsubscribe in Smaily the store's record stayed 1, so the checkout hid the
box (`Profile_Settings::current_user_subscribed()`) and a My Account save
with the box still ticked was no change — the shopper could not subscribe
again from the store. **Decision (Erkki):** the sync-back runs when setup is
finished, the mode is "Subscribers only", AND contact sync is on OR the
welcome is on (`HookHandler::automation_enabled( 'welcome' )`, the toggle
the welcome's own gate reads). The welcome is the condition because only a
tick with the welcome on reaches Smaily while contact sync is off. The
other gates, the overlap guard, the per-account loop and each account's
cursor are unchanged; with both switches off nothing is read, as before.
**Relationships:** pinned by `tests/Integration/ContactReconcileScheduleTest.php`
(contact sync off and the welcome on: an unsubscribe clears `user_newsletter`
and the checkout shows the box again; both off: nothing is read) and
`tests/Unit/BootstrapTest.php` (the gate rows).

### CON-507 — The installation report names the merge tags of the ticked order fields (2026-12-09)

**Context:** an assistant that writes or checks a transactional email
template through the Smaily MCP cannot see which extra order fields a store
sends (CON-501): only the store's own settings show them. Installation-report
1.4.0 (SUB-253, approved by Erkki 2026-12-09) adds `merge_tags` to a
`transactional` connection: the names, never a value.
**Decision:** the transactional connection carries `merge_tags` in every
report that carries the connection (snapshot and event alike): the merge
tags of the ticked fields in their saved order, an empty list when none is
ticked. The marketing connections never carry it (the service refuses it
there, `not_allowed`).
- **One accessor:** `TransactionalOrderFields::tags()` — `selected()` and
  `tag()`, the same pair `values()` uses for the emails. So the report names
  exactly the tags the emails send, each once, each on the contract's pattern
  (`TransactionalPayloadBuilder::EXTRA_KEY_PATTERN` is that pattern). A stored
  id that may no longer be sent is not named. The builder reads no order.
- **At most 50 names** (`ReportBuilder::MERGE_TAGS_LIMIT`, the contract's
  limit): a longer list would refuse the whole report, so the first 50 in
  saved order are named. The settings set no limit on the ticked fields.
- **Named whatever the email switches say:** the list is the ticked fields;
  whether the emails are on is the connection's `transactional_emails`
  feature.
- **No version field:** the report body declares no contract version, so
  nothing moves to 1.4.0 on the wire.
- **Release order:** the contract says no sender sends `merge_tags` before
  the service release that stores them (migration
  `0041_connections_merge_tags`). A service before it ignores the field.
**Relationships:** CON-501 (the ticked fields), CON-290 (the report),
SUB-253 (the contract). Pinned by `tests/Unit/Report/ReportBuilderTest.php`
(ticked, none, an unsendable or repeated id, no order read, the 50-name
limit, no key outside the contract).

### CON-422 — Every order is sent in the store's default currency (Erkki, 2026-12-09)

**Context:** contract v1.36.1 §5 "One currency per store": every amount of an
order — `total_amount`, `discount_amount` and each line's `unit_price`,
`line_total` and `discount_amount` — is in the store's default currency, an
order placed in another currency converted with that order's own rate at the
time of the order; the engine adds amounts up as the store's currency and
converts nothing. The plugin sent each order in its own currency, as charged,
so a multi-currency store's revenue in Campaign Intelligence mixed units.
WooCommerce core stores no rate on an order — only the multi-currency plugin
that took the order can. Erkki (2026-12-09): research which plugins to
support, support the ones that store the order's rate on the order; an order
whose rate cannot be found is sent unchanged, with a debug line.
**Decision:** `OrderPayloadBuilder` (the one chokepoint: the live hook, the
flusher's retries and the order import all build through it at send time)
asks `store_currency_rate()` for a factor and converts the already-GROSS
figures (PRO-1241) with `in_store_currency()`: total, order discount, each
line's gross subtotal and gross total — the line's `unit_price` and
`discount_amount` follow from those two as before. Converted figures round to
the store's price decimals; `currency` becomes the store currency. No
setting, no filter.
- **The store currency is the stored `woocommerce_currency` option**, never
  `get_woocommerce_currency()`: currency switchers filter `woocommerce_currency`
  to the shopper's currency (CURCY at priority 99 outside wp-admin,
  WooPayments on the storefront), and the order is built in Action Scheduler
  too, where what a filter answers depends on the request. WooPayments itself
  reads `get_option( 'woocommerce_currency' )` for its store currency
  (`includes/class-wc-payment-gateway-wcpay.php:3256`). The price decimals
  are likewise the stored `woocommerce_price_num_decimals` option.
- **An order in the store currency, or a store with no currency set, is
  untouched** — byte-identical payload, whatever meta it carries. So a store
  with no multi-currency plugin sees no change.
- **No usable rate → sent as charged, in its own currency**, and
  `DebugLog` writes `order <id>: placed in <CUR>, the store currency is <CUR>
  and no exchange rate is stored on the order — sent in the order's currency`
  (codes only). "Usable" = a positive number whose factor is finite, taken
  against the store currency where the plugin records which one.
  **2026-12-09 (3.30.0 delta audit, security I5 / CQ I6):** a usable rate
  must also be plausible — the factor (store currency per order currency)
  lies in `1e-7`…`1e7` (`OrderPayloadBuilder::MIN_STORE_CURRENCY_RATE` /
  `MAX_STORE_CURRENCY_RATE`). The widest real pair is about a million
  units to one (the Iranian rial or the Lebanese pound against the euro or
  the dollar); the bound leaves a factor of ten each way, and anything
  beyond it is corrupt order meta, which would send near-zero or huge
  money. And each converted amount must be finite: an amount that
  overflows to INF fails the whole batch's JSON. Either way the order goes
  as charged, with the same debug line naming the reason (`…outside the
  plausible range` / `…a converted amount is not a finite number`).
**The plugins and their order meta** (read 2026-12-09 from public source; each
rate is read the way its own plugin reads it for its reports):

| Plugin | Order meta | Meaning | Store amount | Confidence |
| -- | -- | -- | -- | -- |
| WooPayments multi-currency (`woocommerce-payments`) | `_wcpay_multi_currency_order_exchange_rate` + `_wcpay_multi_currency_order_default_currency` | 1 unit of the default currency in the order currency (`get_price( 1, 'exchange_rate' )`), and that default currency | amount ÷ rate, only when the stored default is the store currency | High — written in `includes/multi-currency/FrontendPrices.php:673-676`; inverted the same way in `includes/multi-currency/Analytics.php:206-215` and `Compatibility.php:303-312` (Automattic/woocommerce-payments `develop` @ 2469f2577b76) |
| CURCY — Multi Currency for WooCommerce (`woo-multi-currency`, VillaTheme) | `wmc_order_info` (array: currency code ⇒ `rate`, `decimals`, …; the main currency marked `is_main` 1) | each currency's rate against the main currency (main = 1; a price in that currency = main price × rate) | amount ÷ `rate` of the order currency, only when the store currency is the one marked `is_main` | High for the shape — written in `frontend/symbol.php:200-208` from `includes/data.php:713-736`; read as `total / rate` in `admin/order.php:149-154` and `admin/analytics.php:246-260` (plugins.svn.wordpress.org/woo-multi-currency/trunk, r3855463). The free plugin forces checkout into the default currency; its paid edition (the one that takes orders in another currency) is not public, and is assumed to write the same meta, which the shared admin code reads |
| Aelia Currency Switcher (premium) | `_base_currency_exchange_rate` | 1 unit of the order currency in the base currency | amount × rate | Medium-high — source not public; two independent public readers agree: Funnel Builder's Aelia compat (`modules/bundles/includes/compat/currency/aelia.php:59, 517-520`, citing Aelia's `definitions.php:111`, WordPressBugBounty/plugins-funnel-builder @ 2d77ae95da33) and Independent Analytics (`IAWP/Ecommerce/WooCommerce_Order.php:83-90`, WordpressPluginDirectory/independent-analytics @ 41ea2d6e089e). Aelia records no base currency beside it; its base currency is the WooCommerce currency |
| WPML WooCommerce Multilingual & Multicurrency (`woocommerce-multilingual`) | none | — | **not supported** | High — it stores the order's currency only (`classes/Orders/Helper.php`, `_order_currency`); its Analytics hooks filter the reports by currency and convert nothing (`classes/Multicurrency/Analytics/Hooks.php`); Independent Analytics falls back to WCML's CURRENT rates (`_wcml_settings`), which is not the order's rate |

An order carries one plugin's meta; the read order is WooPayments, CURCY,
Aelia. A plugin not in the table is not guessed: its orders take the no-rate
path.
**What it does not cover:** orders the engine already stored in another
currency stay as they are until a re-sync (re-ingest replaces the order).
Shipping is not a wire field — it lives inside `total_amount` — so the §5
sender invariant holds within the per-figure rounding. A real
multi-currency store's order reaching the engine in its default currency is
human acceptance.
**Relationships:** PRO-1241 (gross money), F3-44 (the send-time exchange on the
queue row shows what went out). Pinned by
`tests/Unit/Smaily/RecEngine/OrderPayloadBuilderTest.php` (each plugin's
meta, the unusable rates, the store-currency order, the rounding and the
invariant, the debug line) and `tests/Integration/RecEngineOrdersTest.php`
(a real USD order on a EUR store per plugin, legacy and HPOS).

### CON-513 — A catalogue row carries the public price on a WooCommerce Memberships store (2026-12-09)

**Context:** WooCommerce Memberships gives a member's plan its discount by
filtering WooCommerce's price getters — `woocommerce_product_get_price`,
`woocommerce_product_variation_get_price`, the sale-price getters, the
variation-price filters and hash, at priority 999 — for an eligible user,
outside wp-admin screens (the storefront, AJAX, REST and Store API
requests). `CatalogPayloadBuilder::build()` read a bare `get_price()` and
`get_regular_price()`, so a catalogue row built inside a logged-in member's
request (a stock change at the member's checkout, an inline flush) sent the
member's price as the product's `price`, and with it a `compare_price` that
made a member discount read as a sale.
**Decision:** `build()` reads `price` and `compare_price` through
`public_prices()`, which follows Memberships' documented pattern for other
code that needs the undiscounted price: when Memberships is applying
discounts in this request, `do_action(
'wc_memberships_discounts_disable_price_adjustments' )`, read, then
`do_action( 'wc_memberships_discounts_enable_price_adjustments' )` in
`finally`.
- **Gate:** `applying_member_discounts()` — `wc_memberships()` exists, its
  `get_member_discounts_instance()` returns an object, and that object's
  `applying_discounts()` is true. Memberships guards its own disable/enable
  pairs with that flag (`get_product_discount()`). Without the plugin, or
  for a user who gets no discount (cron, wp-admin, a guest), no action fires
  and the row is byte-identical to before.
- **Only the price adjustments.** The builder reads no price HTML and no
  `is_on_sale()`, so the `…_price_html_adjustments` pair is left alone.
  Memberships does not filter `get_date_on_sale_to()`.
- **Every catalogue path builds through `build()`** (the live hook, the
  import, the flusher's send-time build), so the one guard covers them. The
  nightly manifest carries no price.
**Source:** a public copy of WooCommerce Memberships 1.22.9
(github.com/kingfunnel/woocommerce-memberships @ 3256bd36377c):
`src/class-wc-memberships-member-discounts.php` — the `init()` docblock
naming the two actions for third-party code (lines 95-110), the actions
registered outside wp-admin screens only (lines 120-134),
`applying_discounts()` (line 236), `enable_price_adjustments()` /
`disable_price_adjustments()` (lines 2082-2134); `class-wc-memberships.php`
— `get_member_discounts_instance()` (line 592) and `wc_memberships()` (line
1287). The research for this issue read 1.24.0, with the same names.
**Not covered:** the plugin is paid and not in wp-env. A real member's
request on a Memberships store reaching the engine with the public price is
human acceptance.
**Relationships:** PRO-1241 (order money is gross — the order side is what
the member paid, unchanged here). Pinned by
`tests/Unit/Smaily/RecEngine/CatalogPayloadBuilderTest.php` (public price
read with the adjustments off, back on after, back on when a read throws, no
action without the plugin) and
`tests/Integration/RecEngineCatalogMemberPriceTest.php` (a real product and a
priority-999 price filter played the way Memberships adds and removes it).

### CON-382 — Member prices for WooCommerce Memberships stores as price groups (2026-12-09)

**Context:** contract v1.36.0 (INT-307) lets a connector send a customer's
price group (§4 `price_group`) and each product's final price per group
(§3 `group_prices`); the engine then shows a group's customer that price
wherever it shows one. The pilot (Prike) gives member prices with
WooCommerce Memberships 1.29.2 (three plans with purchasing discounts, one
manual plan without) and also runs YITH Dynamic Pricing and Discounts
4.32.0. Erkki decided the shape on 2026-12-09.
**Decision:** `Smaily\RecEngine\MemberPriceGroups` is the one place that
reads Memberships for the engine.
- **A group is a SET of plans.** A member's plan discounts stack by
  default (filter `wc_memberships_allow_cumulative_member_discounts`,
  default true), so a customer's group is the set of published plans with
  an active purchasing discount rule that
  `wc_memberships_is_user_active_member()` confirms for them, keyed by the
  plan post ids ascending: `<prefix>wcm-<id>.<id>` (contract §3 names:
  1–72 characters, `.` and `-` allowed; a longer key is not sent). Ids,
  never plan names.
- **Ask the platform, for one real member.** The member query reads the
  `wc_user_membership` posts (author = user, parent = plan) in the statuses
  `get_active_access_membership_statuses()` lists; per set the
  representative is the lowest user id whose active plans Memberships
  confirms are exactly that set. Each unit's group price is
  `get_discounted_price( price, unit, representative )` after the two
  checks Memberships' own price filter makes first:
  `is_product_excluded_from_member_discounts( unit )` and
  `user_has_member_discount( unit, representative )`. The base is the row's
  public `price` (CON-513), so the tax basis is the same (since CON-518
  the entered price, each group price then shown on the shop's tax basis
  as `price` is). Variations are
  asked per variation row (Memberships applies the parent's and the
  category's rules to a variation). The representative's id never leaves
  the store and is never logged; the debug line carries counts.
- **Only real differences:** a group is sent when its price, rounded to
  cents, is at least 0.01 and below the public price; at most 50 per
  product, the sets with the most members first (ties in key order). No
  group → the field is left out, which clears the product's group prices
  in the engine (§3 "send the whole row").
- **YITH-targeted products carry none.** YITH prices only for the current
  request's user, so the member price there cannot be asked. A product
  that a YITH price rule (modes bulk, discount_whole, category_discount,
  special_offer, bogo, gift_products, read with `ywdpd_get_price_rules()`)
  targets by its id, its parent's id, or a category (ancestors included)
  or tag of the parent carries no group prices. A rule for all products, a
  rule whose target cannot be read, unreadable rules, YITH active without
  that function, or terms that cannot be read: no product carries group
  prices. Validity (`is_valid()`) is not read — it answers for the current
  user — so a scheduled or user-limited rule excludes too (the safe
  direction: the customer sees the public price).
- **`price_group` on every §4 row** of a customer with a set. `null` is
  sent while the user meta `_smly_rec_price_group` (the group the engine
  last stored, written when a row with the field is stored —
  `CustomerFlusher::on_stored()` and the login merge) is set; a stored
  `null` deletes it, so `null` goes once and survives a failed send. A
  customer who never had a group gets no field. Uninstall deletes the meta.
  **2026-12-09 (3.30.0 delta audit, security L2):** the meta says which
  paid membership plans the customer holds, so the WP privacy exporter
  lists it beside the identity marker and the eraser deletes it
  (`GdprHandler`).
- **Background only.** The catalogue and customer rows are built in Action
  Scheduler runs (the flushers and the imports), never in a shopper's
  request: for a plan the representative does not hold, Memberships reads
  the current cart when "apply discounts when purchasing a membership" is
  on. A request whose WooCommerce cart has items gets no group prices (a
  removal captured in such a request is built there). A failure reading
  Memberships or YITH sends no group prices / no
  group (class + where in the debug log) — the public price is never a
  wrong promise.
- **Resend.** `MembershipsHookHandler`: a membership created, saved, moved
  to another status, transferred (both owners) or deleted queues the
  customer again. A change of the purchasing discount part of the option
  `wc_memberships_rules`, a discount plan published, unpublished or
  deleted, or the "exclude on-sale products" setting restarts the products
  import as Import now does (`Bootstrap::restart_rec_import()`), once per
  request; when the set of plans with a discount changes, every customer's
  key changes, so the customers import restarts too. A scheduled sale
  start or end already resends the product (its save). Memberships
  discount rules have no schedules.
**Left out, and why:**
- A set that appears for the first time (a new combination of plans) gets
  product prices with the next products import, not at once — its
  customer sees public prices until then. A set whose last member leaves
  keeps its entries until the product is next sent; nobody holds it.
  Noticing a new set needs stored state the brief asked to avoid; a
  follow-up.
- A restart in the 3 minutes after a connect replaces the products
  import's hold-back wait (PRO-3743) with an immediate batch.
- YITH Membership and other discount plugins are not read; only
  WooCommerce Memberships is (Erkki, 2026-12-09).
**Sources:** WooCommerce Memberships 1.24.0, public copy
github.com/Jimmi08/ganjaking @ d33ff4cf5de7,
`wp-content/plugins/woocommerce-memberships/src/`:
`class-wc-memberships-member-discounts.php` — cumulative filter (line
212), `user_has_member_discount()` (403),
`get_user_product_purchasing_discount_rules()` with its cart branch (498),
`is_product_excluded_from_member_discounts()` (762),
`get_discounted_price()` (1544);
`class-wc-memberships-user-memberships.php` — `get_user_memberships()`
(287, posts by author), `get_active_access_membership_statuses()` (886),
the created / status_changed / saved / deleted actions (266, 1139, 1574,
1637); `class-wc-memberships-user-membership.php` — the plan id from
`post_parent` (121), the transferred action (2035);
`class-wc-memberships-rules.php` — `get_rules()` (140, the option
`wc_memberships_rules`); `class-wc-memberships-membership-plan-rule.php` —
`get_membership_plan_id()` (258), `is_active()` (923, `'yes'`). The pilot
runs 1.29.2. YITH: no public copy of the plugin; the rule API as the
public plugin github.com/Peter74/merineo-product-badges @ 51a443968169
uses it (`inc/Frontend/Renderer.php` lines 1323–1420,
`inc/Common/Yith_Dynamic_Pricing_Helper.php`); the `YITH_YWDPD_VERSION`
constant as YITH's own Membership plugin checks it.
**Not covered:** both plugins are paid and absent from wp-env. A real
Memberships store where the engine shows a member the price the shop
charges them is human acceptance. The engine side is switched off until
the engine announces it (§3 Status) and accepts and ignores both fields
until then.
**Relationships:** CON-513 (the public price), CON-323 (the prefix), the
D6 flusher's `on_stored()` (CON-329 addendum). Pinned by
`tests/Unit/Smaily/RecEngine/MemberPriceGroupsTest.php`,
`CustomerPayloadBuilderTest`, `CustomerFlusherTest`,
`tests/Unit/Integrations/WooCommerce/MembershipsHookHandlerTest.php` and
`tests/Integration/RecEngineMemberPriceGroupsTest.php` (real membership
posts and the member query, the mock validating both fields).

### CON-360 — "Notify me when it's back" for a store connected to Campaign Intelligence (Erkki, 2026-11-20 / 2026-12-09)

**Context:** a store asked for a "Notify me when it's back in stock" button.
Contract v1.35.0 §6c (`POST /api/v1/ingest/stock-alerts`) takes a shopper's
explicit request, and the engine sends the store's back-in-stock email once
when the product is back. Erkki decided the connector rules on 2026-11-20
(§6c "What each connector builds", rules 1–12) and on 2026-12-09 cut the
first version to stores with an engine connection: the plugin's own alert
without the engine (rule 10) is a separate story (CON-515).
**Decision:**
- **The page stays cacheable.** The page carries an empty container that is
  the same for every visitor — on WooCommerce's stock line
  (`woocommerce_get_stock_html`, so the classic single-product template, the
  block theme's add-to-cart form and a variation's stock line in its
  variation data all get it), or where the merchant puts the
  `smaily/stock-alert` block / `[smaily_stock_alert]` shortcode, which moves
  the button there. After `load`, `sc-stock-alert.js` (its own IIFE pass)
  asks `GET /stock-alert?product=<id>` and posts the forms to
  `POST /stock-alert`; both answer `{html}`, built and escaped on the server
  (StockAlertButton). The script is consent-ungated: a cookie-banner choice
  is not marketing email consent (rule 3), and the route sends nothing to
  the engine by itself.
- **Rule 1, the §12 gate:** `StockAlerts::live()` reads §12 on the server
  (one attempt, 5 s), caches `live`/`off` for 15 minutes and a failed read
  for 2 minutes; a §6c 404 sets `smly_rec_stock_alerts_unavailable` for 15
  minutes. `StockAlerts::product()`: a published simple product or variation
  that is out of stock — `is_in_stock()` is true for a product on backorder,
  which can be ordered.
- **Rule 2/3, who may ask:** a logged-in shopper with `user_newsletter` = 1 —
  the consent record the registration, My Account and checkout opt-ins
  write, never inferred from the contact sync mode — whom `CustomerScope`
  puts in §4. Identity from the `logged_in` auth cookie only. A guest gets
  one email field; the typed address, trimmed, with `requester: "guest"` and
  no `external_id`/`marketing_consent`.
- **Rule 4, the route:** 404 while the switch is off or sending is not
  allowed; a guest gets ONE answer (200, the same body and text) for every
  outcome, given after the queue write; limits by `RequestThrottle`: guests
  10/hour per `REMOTE_ADDR`, 3/hour per typed address (the counter is named
  by `md5( wp_hash( address ) )`, never the address), 20/hour per login
  session, reads 120/minute per address; a hidden honeypot; posts only from
  the store's own pages (`Sec-Fetch-Site`, else `Origin`), reads from
  another site answer ''. The engine's `skipped_items[].reason` is counted in
  the debug log (counts only) and never reaches the browser.
  **2026-12-09 (3.30.0 delta audit, CQ L3):** a request over a limit was
  dropped without a trace — behind a proxy that does not restore
  `REMOTE_ADDR`, every guest shares one bucket. Each limit that trips now
  writes one debug line per window naming the limit (`limit_reached
  limit=…`; never an address, an IP or a user id), and the docs site's
  firewall list says a store behind a proxy needs the web server's real-IP
  setting.
- **Rule 5/6, the queue:** three event types on the shared ingest queue —
  `stock_alert.request`, `stock_alert.cancel`, `stock_alert.guest_request` —
  drained together, in order, by `StockAlertFlusher` (AS
  `smly_rec_flush_stock_alerts`, group `smaily-rec-stock-alerts`). While any
  of them waits for a retry, nothing newer is sent, so a cancel never
  overtakes its request. A row carries the product id; the `sku` is built at
  send time (`SkuResolver::resolve_id()`, current prefix). A logged-in row
  carries the user id; the email and `external_id` come from the user at
  send time, and the batch's requesters go to §4 first (the engine refuses
  an unknown logged-in customer).
- **Rule 8, the own copy:** table `smly_rec_stock_alert` (migration 014), one
  row per (user, product), state open/cancelled/expired; the janitor expires
  an open row after 90 days and deletes a closed one 30 days after it closed;
  the WP Privacy exporter and eraser cover it. A logged-in request the engine
  skipped or refused loses its row, so "You will be notified" is never
  untrue. A guest's queue row (the only place the address is) is deleted
  after every flush once the engine answered, whatever the answer; the Event
  Log Details never show its payload or sent copy; the row's entity id is
  the address's keyed hash, so the eraser finds a waiting one.
  **2026-12-09 (3.30.0 delta audit, security L1, Erkki):** a guest row that
  cannot be sent — sending stopped by Disconnect, a refused connection or
  a deactivated plugin — used to wait `pending` with the address and no
  end date. The daily janitor now deletes `stock_alert.guest_request` rows
  older than one day in ANY status (`QueueJanitor::
  GUEST_STOCK_ALERT_RETENTION_DAYS`, not filterable), with a debug line
  that counts them: a request that old is no longer worth sending, and the
  shopper was told only "if this address is on our list". The only
  exception to "the janitor never deletes a pending row".
- **Rule 7, cancel:** a logged-in shopper on the product page ("You will be
  notified" + cancel) and in My Account → Stock alerts (endpoint
  `stock-alerts`, a nonce form; the update flushes the rewrite rules once).
- **Rule 9, text:** defaults in EN and ET (the .po); the store edits them in
  WooCommerce → Settings → Products → Inventory (option
  `smly_plus_stock_alert_texts`), one text for every language, plus the
  newsletter signup address the guest answer links to.
- **The switch** `smly_plus_rec_stock_alerts`, default off, beside browse
  tracking in Settings → Campaign Intelligence.
**Where the contract and the brief differ:** none in substance. The contract
adds `not_offered` and `no_email` to the skip reasons (treated like any
other: no "You will be notified", no copy), and says "the connector may show
the store's newsletter signup" to a logged-in shopper without consent — this
version shows nothing there.
**Not in this version:** the no-engine fallback (CON-515), version C (a
guest address not on the list), a guest cancel, a cancel link in the
email, "any variant" requests, using requests for recommendations, per-
language store texts on a multilingual store, and closing the own copy when
the engine sent the alert (the engine lists no requests; the copy closes by
cancel or after 90 days — and, since CON-516, when the product can be
ordered again).
**Security:** a new public route — a security re-audit is due before the
release that ships it (CLAUDE.md "Audits").
**Relationships:** PRO-3835 (the cacheable container + background route
pattern), PRO-3620 / F3-41 (public route abuse model, neutral names),
PRO-2391 (one IIFE pass per bundle), CON-431 (a privacy row's payload hidden
in the Event Log), PRO-1224 / CON-323 (the key). Pinned by
`tests/Unit/Smaily/RecEngine/StockAlertsTest.php`,
`StockAlertFlusherTest.php`, `tests/Unit/REST/StockAlertEndpointTest.php`,
`tests/Unit/Integrations/WooCommerce/StockAlertButtonTest.php`,
`tests/Unit/Privacy/GdprHandlerTest.php`,
`public/js/stock-alert-core.test.ts` and
`tests/Integration/RecEngineStockAlertsTest.php` (the mock plays §6c:
item validation, `not_subscribed`, a forced skip reason, 404).

### CON-516 — A product that can be ordered again closes its open stock alerts in the store's copy (2026-12-09)

**Context:** the engine tells the store nothing when it sends a
back-in-stock email, so My Account → Stock alerts kept listing an answered
request until the shopper cancelled it or 90 days passed.
**Decision:** `StockAlerts::on_stock_change()` listens to
`woocommerce_product_set_stock_status` and
`woocommerce_variation_set_stock_status` (`$id, $status, $product`, the
catalog sync's hooks). When the product can be ordered again —
`$product->is_in_stock()`, as `StockAlerts::product()` reads it, so a
product on backorder counts — one UPDATE
(`StockAlertRequests::close_restocked()`) sets every open row of that
product id (the simple product or the variation the table stores) to the
new state `restocked` with `closed_at`, so the janitor's 30-day
closed-row retention deletes it. Nothing is queued or sent: the engine
sends its email from its own catalog stock signal, and a §6c cancel would
withdraw a request it may not have answered yet. Gated only on
`Migrator::schema_ready()`, as the janitor's prune is — not on the switch
or `sending_allowed()`, because nothing is sent and an answered request is
answered whatever the switch says.
**Rationale:** the store's stock change is the same signal the engine acts
on, so it is the store's best evidence that the request was answered.
**Alternatives:** an engine callback or a §6c read of the request state —
the contract has neither; reusing `expired` — the export would then say the
request ran out when it was answered.
**Relationships:** CON-360 (rule 8, the own copy). Pinned by
`tests/Unit/Smaily/RecEngine/StockAlertsTest.php` and
`tests/Integration/RecEngineStockAlertsTest.php`.

### CON-518 — A catalogue price reaches the engine on the tax basis the shop shows a guest (2026-12-11)

**Context:** `CatalogPayloadBuilder` sent `price` and `compare_price` as
entered (`get_price()`, `get_regular_price()`), and `MemberPriceGroups`
discounted the same entered price for `group_prices`. A store that enters
prices without VAT (`woocommerce_prices_include_tax` = no) and shows them
with VAT (`woocommerce_tax_display_shop` = incl) sent prices 24 % below
what a shopper sees, and the engine's emails and storefront slots showed
the lower price; the opposite settings sent prices above it. Contract §3
asks group prices on "the same tax display as `price`", as the store shows
prices. Erkki decided on 2026-12-11 that the catalogue price follows what
the shop shows a guest. This supersedes the implicit as-entered basis every
earlier catalogue decision (F3-16, CON-382, CON-513) took for granted.
**Decision:**
- **One converter, `RecEngine\ShopPriceBasis`.** `differs()` is true when
  taxes are on (`wc_tax_enabled()`) and the entered basis
  (`wc_prices_include_tax()`) is not the shown one
  (`woocommerce_tax_display_shop` = incl). `shown( product, price )`
  returns the price unchanged when the bases match, taxes are off or the
  product is not taxable; else it calls WooCommerce's
  `wc_get_price_including_tax()` (entered without VAT) or
  `wc_get_price_excluding_tax()` (entered with VAT) with that price and
  quantity 1, rounded to the store's price decimals. No rate of our own.
- **The store's base location, whoever the current customer is.** Rows are
  built in Action Scheduler — WP-Cron with no shopper, or an async run that
  carries a shopper's cookies, where `WC()->customer` is that shopper. Both
  WooCommerce functions read the current customer (its VAT exemption, its
  taxable address). `shown()` sets `WC()->customer` to null and pins the
  `woocommerce_get_tax_location` filter (priority `PHP_INT_MAX`) to the
  base country, state, postcode and city for the call, and restores both in
  `finally`. Without the pin a store taxing by the customer's address with
  no shopper would match no country rate at all.
- **Read as entered, shown on send.** `public_prices()` still reads both
  prices with Memberships' adjustments off (CON-513) and returns them as
  entered; `build()` shows `price` and `compare_price` (the sale check runs
  on the entered prices — the conversion keeps their order).
- **Group prices: discount, then show.** `MemberPriceGroups::
  product_prices()` takes the entered price and a `$shown` callable; it
  asks Memberships' `get_discounted_price()` for the entered price and
  shows the public price and each group price before it rounds and
  compares them. Memberships discounts the price as entered (it filters the
  price getters, and WooCommerce shows the filtered price on the shop's
  basis), so a fixed-amount discount is on the entered basis; discounting
  the shown price would apply that amount to the wrong basis.
- **One-time resend.** The nightly manifest sends no prices, so rows
  already in the engine keep the old ones. `Activation::
  resend_prices_on_shop_basis()` runs in the upgrade (after the
  migrations, behind `UpgradeLock`, on `admin_init` or an Action Scheduler
  queue run — never a shopper request): on a connected store whose bases
  differ it restarts the products import through
  `Bootstrap::restart_rec_import()` (now returns whether it started), once
  — marker `smly_rec_price_basis_checked` (autoload=false; uninstall sweeps
  `smly_rec_*`). An import that does not start leaves the marker unset, so
  the next update tries again. Not a migration (no schema change), not the
  hourly recurring-jobs check (it runs on `init`, in shopper requests). A
  store that is not connected needs none: connecting starts the import.
**Rationale:** the engine copies the price into emails and storefront
slots; the price a shopper sees in the shop is the only one that reads
right there. The base location is what WooCommerce shows a guest with no
address, and it is the same for every row whatever process builds it.
**Alternatives:** shopper-location prices (the engine has one price per
row); computing the tax ourselves from `WC_Tax` (WooCommerce's functions
already round and filter the way the shop does).
**Out of scope:** order money stays gross (contract §5); YITH rules
(CON-514).
**Relationships:** CON-513 (the public price), CON-382 (group prices),
PRO-3859 (the manifest sends no price). Pinned by
`tests/Unit/Smaily/RecEngine/CatalogPayloadBuilderTest.php` and
`tests/Integration/RecEngineCatalogPriceBasisTest.php` (real WooCommerce
tax rates for the base and another country, a Finnish and a VAT-exempt
shopper, the upgrade restart).

**Addendum — a later tax-setting change (pre-3.31.0 audit CQ L2, Erkki,
2026-12-11): fixed.** The update restarted the products import once; a later
change of "Enable taxes", "Prices entered with tax" or "Display prices in the
shop" left every row the engine held on the old basis. Now
`Integrations\WooCommerce\TaxSettingsHookHandler` on `update_option_<option>`
of those three settings restarts the products import through
`Bootstrap::restart_rec_import( 'products' )` — the Memberships pattern —
when the change moves `ShopPriceBasis::conversion()` (`none` / `add` /
`remove`, read from the stored values before and after), while Campaign
Intelligence is connected, for a user who can `manage_woocommerce` or
WP-CLI (never a shopper's request), at most once per request. WordPress
fires the hook only for a value that changed. The docs site says a later
change imports the products again (EN + ET). Pinned by
`TaxSettingsHookHandlerTest` and `RecEngineCatalogPriceBasisTest`.

### CON-520 — The store remembers an unsubscribe or a delete made in Smaily, in every contact sync mode (Erkki, 2026-12-11)

**Context:** the sync-back (`ContactReconciler`, CON-511) read Smaily's
action log only in "Subscribers only". The weekly refresh, the account hooks
and the guest order path send a contact without a status, and Smaily keeps
an existing contact's status but creates a missing one as SUBSCRIBED
(PRO-3609). So in "All customers" and "Checkout opt-in only" a person who
unsubscribed and was then deleted in Smaily came back as a subscriber with
the store's next sync. `UnsubscribeCarryOver` (CON-480) covers only the
account-per-language mode. Decision on CON-519 (Erkki): the store remembers
an unsubscribe and a delete made in Smaily in every mode, and never creates
or subscribes that contact again until the person opts in again in the
store.
**Decision:**
- **Read:** the sync-back runs in every mode (gates otherwise unchanged:
  setup finished, contact sync or the welcome on, no overlapping run, each
  account's cursor). Every `optout`, `delete` and `complaint` is remembered
  and sets the account's `user_newsletter` to 0 in every mode; an `optin`
  forgets the record in every mode (the last action of an address in a
  page wins) and sets `user_newsletter` to 1 in "Subscribers only" only —
  in the other modes the store's own sync creates contacts subscribed, so
  the flag would gain opt-ins the shopper never gave the store.
- **Memory (`Smaily\OptOutMemory`, one class):** user meta
  `_smaily_opted_out_at` on the WP user with the address; else the address
  under `md5( wp_hash( address ) )` in the non-autoloaded option
  `smly_plus_smaily_opt_outs` (keyed hash => time — the address is never
  stored, and the eraser finds the entry from the address). One option
  write per action-log page. No table, no migration; the
  `smly_profiling_optouts` registry is the precedent. *Superseded by
  CON-523 (2026-12-17): both options moved into the table
  `smly_plus_opt_out`, one row per address.*
- **Send (`OptOutMemory::holds_back()`, the one rule):** a contact sync of a
  remembered address goes only when it unsubscribes it (`is_unsubscribed`
  1). The Flusher closes every other one as skipped (reason
  `smaily_opt_out`, at every attempt, a retry included — so a staff edit's
  or an import's subscribe is held back too); the contact import leaves the
  contact out and does not count it as synced. Held back at send time, not
  dropped before the queue, so the Event Log shows it (LESSONS §2.11).
  `AutomationConsent` refuses the first-order email and the cart reminder to
  a remembered address (`unsubscribed`, without a read): a deleted contact
  reads as not found, and the trigger would create it subscribed — this
  retires the accepted limit of CONTACT_SYNC_MODES § 6.1 for remembered
  contacts.
- **Forget:** only the person's own new consent — a ticked checkout box
  (classic or block, guest or account), the registration or My Account box
  (`run_as_storefront_optin()` / `record_newsletter_optin()`), a newsletter
  form (`enqueue_form_signup()`), or an `optin` in Smaily's action log
  (Erkki, 2026-12-11, on PR #472: it is the person's own new consent).
  Where contact sync sends the account without a status ("All customers"),
  a tick in the store also queues a subscribe, or Smaily would keep the
  unsubscribe. A staff edit and an import never forget it.
- **Erasure (Erkki, 2026-12-11):** the personal-data eraser removes the
  date and the user meta, and keeps only the keyed hash of the address —
  no date, nothing else — in the non-autoloaded option
  `smly_plus_smaily_suppressed` (`OptOutMemory::erase()`). The hash holds
  the address back like the record (a registered user whose meta is erased
  is covered by the hash of the same address) until the same new consent
  clears it. The exporter lists the record ("Smaily unsubscribe", with the
  date) and the suppression entry. Why: a suppression list is the standard
  exception that lets an erasure keep the person out of marketing — erasing
  every trace would let the store's next status-less sync create the
  address in Smaily again as a subscriber, the opposite of what the person
  asked for, and a keyed hash identifies no one by itself.
**Rationale:** one rule at the send chokepoints covers every status-less
path at once (refresh, account hooks, guest orders, the purchase marker) and
every later one.
**Limits (accepted):** a delete older than the action log reports (about 30
days) when the store first reads it after this release is not remembered.
The action log is read in order, so an unsubscribe in Smaily followed by the
subscribe the store sends for a tick ends forgotten; an unsubscribe the
store reads after it remembers again, as the consent-mode flag always did.
An `optin` a system other than the person makes in Smaily clears the record
too.
**Relationships:** CON-511 (the action), CON-480 (the per-account carry-over,
unchanged), CON-395 (`StaleSubscription`, asked before this rule), PRO-3609
(Smaily's subscribed default). Pinned by `tests/Unit/Smaily/OptOutMemoryTest.php`,
`ContactReconcilerTest`, `FlusherTest`, `BackfillJobTest`, `HookHandlerTest`,
`tests/Integration/SmailyOptOutMemoryTest.php` (criteria 1–6 through the real
action, hooks, Flusher, import and privacy tools) and
`tests/Integration/ContactReconcileScheduleTest.php` (every mode reads).
**Addendum — salt rotation (pre-3.31.0 audit security L2, Erkki,
2026-12-11): accepted.** The option entries and the suppression list are
keyed `md5( wp_hash( address ) )`, and `wp_hash()` uses the site's
`AUTH_KEY` / `AUTH_SALT`; changing them makes every address-only record and
every suppression entry unfindable (registered customers' user meta is not
affected). Kept as it is: a salt rotation is rare, and an unkeyed hash (or
one under a key the plugin stores beside the hashes) would be weaker
pseudonymisation — anyone holding the options could test addresses against
it. The docs site says it in the "Unsubscribes and deletes in Smaily"
paragraph (EN + ET).
**Addendum — a deleted or re-addressed customer (pre-3.31.0 audit security
L3, Erkki, 2026-12-11): fixed.** A registered customer's record was only its
user meta, so deleting the WP user dropped it and an email change moved it
to the new address and off the old one. Now `delete_user` /
`wpmu_delete_user` copy the record (with its date) to the hashed option
under the user's address, and `profile_update` with a changed email adds
the OLD address there; the meta stays on the user, so the new address keeps
being held back as before. The same new consent clears either entry, the
exporter and the eraser find them by address, and an erasure keeps its
suppression behaviour (it removes the meta first, so a later deletion moves
nothing). Pinned by `OptOutMemoryTest` and `SmailyOptOutMemoryTest`
(`test_a_deleted_customer_stays_held_back_under_the_address`,
`test_an_email_change_keeps_the_old_address_held_back`).

### CON-389 — A merchant connects the Smaily MCP from the plugin: a link, nothing more (Erkki, 2026-11-21 / 2026-11-24 / 2026-12-11)

**Context:** Smaily runs one MCP, `https://mcp.smaily.com/`, which signs a
person in with Google and reads the Smaily services they reach. Merchants
needed a way to find it from the WooCommerce admin. `docs/WP7_COMPAT.md`
had planned to expose the plugin's own Abilities through WordPress's MCP
Adapter instead.
**Decision:** every Smaily product invites its people the same way, and
this plugin does it with two entries, both shown only while a Smaily
marketing account is connected (`ReportBuilder::main_credentials()`, the
rule the invitation banners use; a transactional account alone does not
count):
- an **AI assistant** item at the end of the plugin's menu, always there
  while the account is;
- an invitation banner on the plugin's own Dashboard, with **Connect** and
  **Not now**.
Both open the MCP's introduction page in a new tab with
`rel="noopener noreferrer"` (`Constants::MCP_URL`; the root URL, as no
more specific introduction path is named anywhere). The plugin hands over
no credentials, makes no pairing call and sends no store data. **Connect**
and **Not now** close the banner for that user for good: user meta
`smly_dismissed_banners` (key => time), written by `POST /notices/dismiss`
with key `mcp_invitation` — per user because each person connects their
own assistant. The banner has no copy on the WordPress Dashboard: the
CON-351 PHP copy exists for the no-account invitation only. The WordPress
MCP Adapter plan is dropped.
**Rationale:** one MCP for all Smaily products keeps sign-in, permissions
and answers in one place; the plugin has nothing to add to it but the way
in. A per-user dismissal fits an invitation one person acts on for
themselves; the store-wide, time-limited dismissal of the other banners
fits invitations about the store.
**Alternatives:** an MCP the plugin runs itself, or the WordPress MCP
Adapter over the plugin's Abilities (dropped — a second MCP per store);
handing the MCP the store's Smaily credentials (rejected — the MCP signs
the person in itself). Pinned by `admin/src/components/banners/
banners.test.tsx`, `Dashboard.test.tsx`, `NotificationManagerTest` and the
integration tests `AdminMenuTest` / `InvitationBannersTest`.

### CON-522 — The store reads Smaily's action log in the form Smaily accepts, and a refused read is not an empty log (2026-12-11)

**Context:** since F3-48 `Smaily\Client::get_action_log()` put the action
filter into the query as an array, so `http_build_query()` sent
`actions%5B0%5D=optin&actions%5B1%5D=optout&…`. Nocode reads the same
endpoint in production with `actions` as ONE comma-separated value without
spaces: `nocode/app/smaily-api.server.ts` (~:1591,
`searchParams.set("actions", … .join(","))`) and the doc comment in
`nocode/app/smaily-operation.ts` (~:333, "comma-separated without spaces");
Prestashop's connector sends the same (`connect-presta`
`tests/Integration/Contacts/ReconcilerTest.php`,
`actions => 'optin,optout,delete,complaint'`). Nocode's Smaily reference
summary (`nocode/docs/guide/smaily-answers.md`, "Read action log (GET
history.php)") says Smaily answers every invalid action log request with
code 203, drops an action type it does not know without a word, and answers
every type where none is left. All three read at nocode `2837ffa5`. The
plugin then took ANY `{code}` body as an empty page: no log line, `''` on
RESULT_HOOK (so ConnectionHealth and the installation report showed the
account healthy), and `ContactReconciler` stopped and saved its unchanged
cursor. A refused read was silent for good — an unsubscribe made in Smaily
would never have reached the store (CON-511, CON-520). If Smaily instead
answered the array form with every action type (the reference: an unknown
type is dropped, and where none is left every type is answered), the
reconciler read every row whose action was not `optin` — a send, a view, a
click — as an opt-out: it cleared `user_newsletter` and, since CON-520,
remembered the address. Which answer the array form gets from live Smaily
is not measured here; a later human probe decides how many stores were
affected and how.
The July F3-48 live walk (`bin/walk-f3-48-contact-sync.cjs`, 12/12 green,
2026-07-01) counted its `action_log_shape` gate green on `$log ===
array()`, and the client turned a 203 into exactly that, so the walk could
not tell a refusal from an empty log. The integration fakes served rows
whatever the query held.
**Decision:**
- **The comma form:** `get_action_log()` sends `actions` as
  `implode( ',', $actions )` (on the wire `actions=optin%2Coptout…`, as
  `URLSearchParams` encodes it). The unit test asserts the exact URL.
- **A refused read throws:** a reply holding a `code` key (a page of rows
  is a list) throws an `ApiException` built by the plugin ("Smaily API
  refused the action log read with code <n>", the HTTP status, Smaily's
  code in `smaily_code()`), never Smaily's message (CON-301). An empty
  list stays an empty log. `ContactReconciler::reconcile()` needs no change:
  the throw leaves before `save_cursor()`, and the per-account try/catch in
  `Bootstrap::on_contact_reconcile()` (CON-471) logs it and goes on with
  the other accounts; the next 15-minute run reads the same deltas again.
  A refusal on a later page re-reads the earlier pages next time — applying
  an action twice changes nothing.
- **Visible to support:** the debug line now carries Smaily's code —
  `skipped account <key>: ApiException code=200 at Client.php:<n>
  smaily_code=203`. `Client::request()` announces a 2xx `history` reply
  with a `{code}` body as `history_refused_<code>` on RESULT_HOOK, so
  ConnectionHealth stores it as the account's last error code (the
  contract's code pattern holds it) and the installation report says the
  connection fails. Every other GET still announces `''` (206 = no such
  contact is an answer, not a refusal).
- **Only the asked-for actions move anything:** `reconcile()` acts only
  on a row whose `action` is in `RECONCILE_ACTIONS` (`optin`, `optout`,
  `delete`, `complaint` — the same list the read asks for, the one
  source). Any other action (send, view, click, bounce, create, modify, a
  type the plugin does not know) changes no flag, is not remembered
  (`OptOutMemory::record()`), does not undo an opt-in earlier in the page,
  and the cursor still moves past it — in every mode and every account of
  the account-per-language mode, which run the same loop. Never read an
  action outside the asked set as an opt-out.
- **The stand-in refuses the old form:** the three integration fakes
  answer through `Tests\Integration\Support\SmailyActionLog::answer()` —
  `{"code":203}` for an `actions` that is not a non-empty string, else the
  rows of the actions it names. With the array form put back, 16 of the 26
  reconcile / opt-out-memory / per-language read tests fail.
- **The walk gate:** `action_log_shape` is red when the raw reply holds a
  `{code}` or the sent `actions` is not one string, and prints both.
**Alternatives:** return `null` for a refused read (rejected — every caller
would need a third case, and the reconciler's existing catch already keeps
the cursor and logs); announce the code from `get_action_log()` after
`request()` had announced `''` (rejected — two health writes per refused
read). `list_contacts()` (the rebaseline) still reads a `{code}` body as an
empty page; nothing calls `rebaseline()`, so it is left as it is.
Pinned by `ClientTest` (exact URL, refused read thrown and announced, empty
log healthy), `ContactReconcilerTest` (refused read; actions outside the
set) and the integration tests
`ContactReconcileScheduleTest::test_a_read_smaily_refuses_keeps_the_cursor_is_reported_and_is_retried`
and `…::test_actions_outside_the_reconcile_set_change_nothing_but_the_cursor`
(both new action tests fail without the guard).

### CON-521 — A contact refresh or import leaves one Event Log summary; the log says how long it keeps events (2026-12-11)

**Context:** in a support case nobody could tell whether contacts reached
Smaily through the weekly contact refresh nine days earlier.
`Smaily\BackfillJob` (the daily `smly_plus_contact_sync` tick's refresh, and
Settings → Contacts → Start import) calls `Client::upsert_subscribers()`
directly and writes no queue row; its job row keeps only the last run, and
Action Scheduler history goes after 7 days. The Event Log heading said "last
7 days of events" while the janitor keeps sent rows 30 days and failed rows
90 (filterable).
**Decision:**
- **One summary row per run, in the Smaily EventQueue.** Event type
  `contact.refresh.summary` (`start( false )`) or `contact.import.summary`
  (`start()`), written straight as `sent` with `last_response`
  `{outcome: "summary", result, started_at, ended_at, sent, refused,
  unreadable, held_back}` (`EventQueue::record_summary()`,
  `run_summary()`). `sent` is terminal: `pending()` never drains it, Retry
  and Retry all failed revive only `failed` rows, and the janitor prunes it
  on the sent retention. Entity id `''`, payload `[]` — no contact, counts
  and times only. The Dashboard counts `contact.sync` only, so a summary is
  never a contact sync there.
- **When it is written:** `BackfillJob::record_summary( result )` — a batch
  whose progress write completes the walk (`completed`), an empty audience
  in `start()` (`completed`), a `record_error()` that applied (`failed`),
  the cancel route on the contact import (`cancelled`), and `start()` over a
  run `AbstractBackfillJob::is_stalled()` finds stalled (`stalled`). A
  restart of a run that is still driven leaves none.
- **The counts:** the run's own option `smly_plus_contact_import_run`
  (`kind`, `started_at`, `sent`, `held_back` — CON-520's held-back
  contacts), written by `start()` after the state row, added to after each
  page, deleted by the summary — so a run leaves one summary, a page that
  lands after a cancel adds nothing, and a run started before this version
  leaves none. `refused` / `unreadable` are the counts of `OPTION_REFUSED` /
  `OPTION_UNREADABLE`. `sent` is the contacts this run POSTed (a refresh
  skips the ones synced within 7 days; the job row's `synced_count` still
  counts those).
- **Retention in the heading:** `GET /events` answers `retention:
  {sent_days, failed_days}` from `QueueJanitor::sent_retention_days()` /
  `failed_retention_days()`, so a filtered value shows as it is.
- **The row reads its result:** the pill says completed / stopped with an
  error / cancelled / stopped running (not `sent`), the reason cell the
  counts, Details the start and end time.
**Rationale:** the Event Log is where support looks; a normal sent row gets
every existing list, filter, Details and janitor rule for free, and one row
per run keeps the table small.
**Alternatives:** one row per contact (out of scope — a refresh can send
thousands); keeping Action Scheduler history longer (out of scope); a
`failed` status for a failed run (Retry all failed would revive it into a
flusher's drain).
**Relationships:** CON-431 (the refused contact's own row), CON-305,
PRO-3988, CON-520, PRO-3981. Pinned by `BackfillJobTest`,
`BackfillEndpointTest`, `EventQueueTest`, `EventLog.test.tsx`,
`tests/Integration/RecEngineEventsTest.php` and
`tests/Integration/ContactBackfillAudienceTest.php`.

### CON-89 — The committed translation catalogs come from one WP-CLI major (2026-12-17)

**Context:** the wp-env cli image (`wordpress:cli`, unpinned) moved to
WP-CLI 3.0.1, and every `bin/build-i18n.sh` run in it rewrote the committed
`languages/smaily-connect.pot` and `-et.po` wholesale: another header order,
a line number on every reference, three entries dropped. The 3.31.0 release
gate threw the rewrite away and shipped only the rebuilt `.mo` / `.json`;
every later run would bring the same noise. CI's release build runs the
script on the host with the dev vendor's WP-CLI, which was 2.12.0.
**Decision:**
- **One regeneration, in its own commit.** The catalogs are taken from a
  WP-CLI 3 run in the dev cli container: 918 → 915 entries, no `msgstr`
  changed; the three dropped msgids are strings of the removed
  newsletter-form workflow menu that no source file uses.
- **The script refuses any other major.** `bin/build-i18n.sh` reads
  `wp --version` (container or `WP_CLI_BIN`) into a variable and stops
  before it touches a file when the major is not `WP_CLI_MAJOR` (3).
  Moving to a new major is a regeneration commit that moves the number.
- **The dev vendor is on WP-CLI 3 too** (`wp-cli/wp-cli-bundle` `^3.0`), so
  `release.yml`'s host run passes the check; on the Mac it wrote catalogs
  byte-identical to the container's.
- **A date-only change is not a change.** A catalog whose only difference
  is the header's `POT-Creation-Date` / `PO-Revision-Date` is put back as
  committed, so a run with no string change leaves git clean.
**Rationale:** the committed catalogs are build inputs that reviewers read
in diffs; a diff should show string changes only, and a tool change should
show up as one deliberate commit, never as noise in an unrelated one.
**Alternatives:** pinning WP-CLI 2.x for the script (the container image is
not pinned and already moved; a pin would be a second WP-CLI to keep);
keeping the old catalogs and restoring them after every run (the 3.31.0
gate's workaround — it keeps the obsolete entries forever).
**Relationships:** CON-321 (the host run that rewrote the catalogs with
another WP-CLI), the 2026-11-27 `grep -q` / `pipefail` fix in the same
script.

### CON-526 — The product RSS feed lists up to 250 products and keeps a built feed 15 minutes (Erkki, 2026-12-17)

**Context:** a store picks the products of a newsletter from the feed in
Smaily's RSS element (support case SUP-556): the element shows the feed as a
picker list, so the list must hold a whole category. Since 3.24.1 the feed
lists at most 100 products (CON-345); the plugin before the rewrite allowed
250. The 100 came from the pre-3.24.1 security review: the address is
public, and a large limit made the store load and render that many products
on every request.
**Decision (Erkki, 17 Dec):** (1) `Rss::MAX_FEED_ITEMS` is 250 — a limit of
1–250 as asked, a missing or 0 limit 50, a negative or larger one 250; the
Settings card's Limit field goes up to 250 and the docs site says so. (2) A
built feed is kept `Rss::FEED_CACHE_SECONDS` (15 minutes) in a transient
(`smly_plus_rss_feed_<md5>`, a finite TTL, so not autoloaded), so the public
address cannot make the store build it more than once in that time, and a
product change shows in the feed within it. (3) Password-protected products
stay out (CON-345).
**How the cache stays bounded:** what a caller can vary freely never reaches
the key. `Rss::cached_items()` builds the first 250 products of a category
and a sort, and `list_rss_feed_items()` applies the address's limit (a slice)
and tax rate (`Helper::prices_on_tax_rate()` on the cached
`Helper::price_parts()`) on every request. The key holds: the category — its
slug (`sanitize_title()`, the form `get_term_by()` looks it up by), which must
be one of the store's product categories (`get_term_by()`, asked on a cache
miss); an unknown one lists nothing, builds nothing and stores nothing; the
sort — one of the Settings card's `modified`, `date`, `id`, `name`, `type`
(case folded) or none; the order — `ASC`, else `DESC` (always `DESC` without
a sort, where it changes nothing); the locale and the currency the store
answers in (`get_locale()`, `get_woocommerce_currency()` — a multilingual
store's language, a currency switcher's currency); and the plugin version, so
an update never reads an older shape. So the entries are at most (categories
+ 1) × 11 × languages × currencies, each rebuilt at most once in 15
minutes; expired ones go with WordPress's daily expired-transient cleanup.
**Not cached:** a signed-in visitor's request neither reads nor stores the
cache — their prices can be their own (a WooCommerce Memberships discount, a
VAT exemption, Discount Rules for WooCommerce), and they must not reach the
newsletter. It builds the 250 and slices, as a guest's cache miss does, so
a signed-in account can still make the store build the feed on every
request (before CON-526: up to 100 products, for anyone).
**Accepted:** for an address without `tax_rate` (the Settings card writes one
unless its Tax rate field is emptied), the cached price is the one the shop showed the guest whose
request built it; on a store whose shown price depends on the visitor's
location (tax by customer address with geolocation) another guest can get
that price for up to 15 minutes. An `order_by` outside the five (for example
`price` or `rand`, never offered in Settings) now lists the products
unsorted instead of passing the value to `WP_Query`. The first request of a
category and sort builds 250 products even when it asks for fewer.
**Alternatives:** the limit and the tax rate in the key — rejected: 250
limits × any number make the key unbounded, and each new value a new build;
deleting the feed on every product save — rejected: 15 minutes is the
agreed freshness, and the TTL alone gives it; one option holding every feed
— rejected: each new feed would rewrite a large row.
**Relationships:** supersedes CON-345's maximum of 100; CON-348 (the Limit
field caps a larger value); CON-353 (the same feed's texts). Pinned by
`RssFeedItemsTest` (integration, renders the feed template) and
`RssFeedSection.test.tsx`.

**Addendum — a guest's session prices (pre-3.32.0 audit security L3,
Erkki, 2026-12-17): fixed.** The stored feed held the prices of the guest
whose request built it, and a guest can carry state of their own: a VAT
exemption an EU VAT-number plugin set at checkout, or a cart that meets a
Discount Rules for WooCommerce condition. Now a guest's prices are built
inside `ShopPriceBasis::as_guest()` (CON-518's context, moved out of
`shown()` so both use it: no `WC()->customer`, tax on the store's base
location), and only a request without a WooCommerce session
(`WC()->session->has_session()` false) stores the feed. A request with a
session reads a stored feed, and on a miss builds its own the same way and
stores nothing. The "Accepted" geolocation case above no longer applies to
a stored feed. A signed-in request is unchanged. The docs site's feed
paragraph says which prices the stored feed keeps (EN + ET, for Erkki's
proofread). Pinned by
`RssFeedItemsTest::test_the_stored_feed_carries_the_guest_price_whatever_the_shopper`
(a VAT-exempt Finnish shopper; fails without the change).

### CON-523 — The store's record of Smaily opt-outs is a table, one row per address (Erkki, 2026-12-17)

**Context:** CON-520 kept the addresses remembered without a WP user in two
non-autoloaded options — `smly_plus_smaily_opt_outs` (keyed hash => time)
and `smly_plus_smaily_suppressed` (keyed hash => true). Every read
unserialized the whole array and every change rewrote it whole. A large
Smaily account reaches about 15 MB at 300,000 opt-outs, and the store read
that on every contact sync, import row and automation check, and rewrote it
on every action-log page (up to 50 a run, every 15 minutes) and on every
storefront opt-in. Risks at that size: a persistent object cache refuses an
item over its limit (Memcached's 1 MB), so every read goes to the database;
one `UPDATE` of the whole value can exceed `max_allowed_packet` and fail
silently, losing the page's records; and the request's memory holds the
whole list.
**Decision (Erkki, 17 Dec — a one-way door, option A, both lists):**
- **Table** `{prefix}smly_plus_opt_out` (migration 015): `address_hash
  CHAR(32)` primary key (the same `md5( wp_hash( address ) )`),
  `opted_out_at INT UNSIGNED NULL`, `suppressed TINYINT(1)`. An erased
  address keeps a row with the hash, `suppressed` 1 and no date — CON-520's
  erasure semantics. A registered customer's record stays in the user meta
  `_smaily_opted_out_at`. One table per site (`$wpdb->prefix`); uninstall
  drops it.
- **Writes** (`Smaily\OptOutStore`, called only by `OptOutMemory`): an
  action-log page is one batched `DELETE … IN ()` for its opt-ins and one
  batched `INSERT … ON DUPLICATE KEY UPDATE` for its opt-outs, 2,000 rows
  a statement; an existing row keeps its date (`COALESCE`, the first time
  the store read it, as before) and the suppression flag only turns on
  (`GREATEST`). The deletes run first, so an address forgotten and then
  remembered in one page ends as the options left it. A single address is
  one row.
- **Reads:** `holds_back()` / `remembers()` is one primary-key read that
  answers both questions (a date or the flag); the exporter and the eraser
  read the same one row.
- **The move** (migration 016, `Migration\OptOutTableMove`): copies both
  options in 2,000-row statements, one option in memory at a time — the
  dated hashes first, then the suppressed ones; a hash in both becomes one
  row — and deletes the options only after every statement succeeded. A re-run adds
  nothing twice (the same upsert). A database error keeps the options and
  answers `Migrator::DEFERRED`, so the next update retries it.
- **Before the table exists:** `OptOutStore::ready()` =
  `Migrator::table_ready( 15, OptOutStore::TABLE_SUFFIX )` — schema
  version ≥ 15 AND `SHOW TABLES LIKE` finds the table, remembered per
  request, a read error not remembered — gates every table query. The
  check lives in Migrator, generic by version and table suffix, so the
  Migrator calls no domain class. Until it
  is true the option code runs unchanged (a background job can run the new
  code before the update, CON-282; dbDelta reports nothing, CON-291). Once
  it is true, writes go to the table; `forget()`, `erase()` and an opt-in in
  `record()` also take the hash out of an option 016 has not copied yet, and
  the reads still look in the options until `Migrator::applied( 16 )`
  (recorded, not deferred) — then OptOutMemory stops reading them for the
  request.
- **The background-import gate is unchanged:** `Migrator::REQUIRED_VERSION`
  moves to 16 (it stays pinned to the highest migration file), but
  `schema_ready()` keeps checking 013's `sent_count` column. The imports
  never touch this table; only `OptOutMemory` waits for it, on its own
  check.
**Why not one option per hash:** it keeps each read small, but every
address checked that is not remembered — most of them — adds an entry to
WordPress's `notoptions` cache, one array that then grows with the customer
base and is read on every `get_option()` miss; and 300,000 extra
`wp_options` rows slow every query on that table.
**Accepted:** a forget (a storefront opt-in) made while migration 016 is
copying can be undone by the copy when 016 read the option before the
forget took the hash out of it — the address stays held back until the
person's next opt-in. The window is the copy itself, once per store. A date
the store recorded in the table while the options still existed shadows an
earlier date for the same hash in the options (only the date, never whether
the address is held back).
**Relationships:** supersedes CON-520's "No table, no migration"; CON-520's
rules (what is remembered, the send rule, what forgets it, the erasure and
its salt addendum) are unchanged. Pinned by `tests/Unit/Smaily/OptOutMemoryTest.php`
(no table query before the table exists), `tests/Integration/SmailyOptOutTableTest.php`
(one-row write and read on 50,000 rows, an address not remembered, the
erased address, the move from 3.31.0's options, a deferred re-run, a failed
copy) and `SmailyOptOutMemoryTest`
(its three asserts on the options now read the table).

**Addendum — a case-folding database server (pre-3.32.0 audit security
L1, Erkki, 2026-12-17): fixed.** `Migrator::table_present()` compared the
`SHOW TABLES` answer byte for byte; a server with `lower_case_table_names=1`
lists a table of an upper-case prefix (`WP_`) in lower case, so
`OptOutStore::ready()` stayed false, while migration 016 copied the rows
and deleted the options — every address-only record and suppression entry
then went unread. Now the name is compared without case, and migration 016
answers `DEFERRED` (copies and deletes nothing) unless `OptOutStore::ready()`
— the reader's own test, asked afresh — is true. Pinned by
`MigratorTest::test_a_table_listed_in_lower_case_is_found` and
`OptOutTableMoveTest`.
**Addendum — a failed read of the table (pre-3.32.0 audit security L2,
Erkki, 2026-12-17: "wait and retry").** `OptOutStore::row()` answered null
for a database error as for no row, so a held-back contact sync, import row
or automation went through. Now `row()` answers `false` when
`$wpdb->last_error` is set, and `OptOutMemory::remembers()` /
`holds_back()` throw `OptOutReadException` — the CON-480 rule ("a failed
read throws: nothing is sent"): the Flusher and the CartFlusher retry the
row through `RetryPolicy` with `opt_out_read_failed` (the contact sync, the
first-order email, the cart reminder), and the contact import stops failed
with that reason, as for a failed Smaily read — Start import, or the next
daily refresh, walks the contact again. A row whose read keeps failing ends
`failed` after `RetryPolicy::MAX_ATTEMPTS`, retryable from the Event Log;
never sent. The exporter's reads (`remembered_at()`, `suppressed()`) and
`erase()` keep reading a failed row as none. The docs site's "Last error"
list names `opt_out_read_failed` (EN + ET, for Erkki's proofread). Pinned by
`OptOutMemoryTest::test_a_failed_read_of_the_table_throws_instead_of_letting_the_send_through`
and `SmailyOptOutReadFailureTest` (all four fail without the change).
**Addendum — the eraser and the exporter on a failed read (CON-529,
2026-12-17).** The L2 fix left `erase()` and the exporter's reads reading
a failed row as none, so an erasure during a database error could leave
the dated row behind while WordPress reported it done, and an export
could leave the record out without a word. Now `erase()` throws
`OptOutReadException` before it changes anything, and
`remembered_at()` / `suppressed()` throw too. The eraser catches it and
answers page 1 with `items_retained` true and a message saying the
record could not be read and to run the erasure again — the shape core's
own comment eraser uses for data it could not erase; WordPress shows the
request as partly erased, and "Force erase personal data" runs it again,
which removes the date as before. **Why not a `WP_Error` from the
eraser:** WordPress then shows only its generic failure line, never the
plugin's message, and stops the erasers after ours in that run. The
exporter answers page 1 with a `WP_Error` (`opt_out_read_failed`, a
plugin-worded message, no address), read before the engine export so a
failed run does not spend one of the engine's privacy requests: the
exporter contract has no message field, and an export without the record
is the silent gap this closes. WordPress stops the export and the admin
runs it again. Accepted: core's export screen prints a `WP_Error`'s data
as `[object Object]` under its own "An error occurred" line (WordPress
7.2 `privacy-tools.js`). Pinned by
`SmailyOptOutReadFailureTest::test_an_erasure_keeps_the_record_and_says_so_until_it_is_run_again`
and `…::test_an_export_fails_instead_of_leaving_the_record_out` (both fail
without the change) and `OptOutMemoryTest`.

### CON-527 — Each translation reaches the engine with its own link and name; a sale that starts or ends on its own is sent; the catalogue is sent again once (Erkki, 2026-12-17)

**Context:** on MiuMjau (WPML Multilingual CMS 5.4.2 and WPML Multilingual
& Multicurrency for WooCommerce 5.9.2, Estonian default, also Finnish,
Latvian and Russian) a catalogue row's language map carried, for every
language, the product's ORIGINAL-language address with only the language
prefix changed: a product first created in Finnish linked to the Finnish
`/tuote/…` page from an Estonian email, although the Estonian translation
has its own `/toode/…` address. About 58% of the recommendation links in
the 17 Dec newsletter opened a non-Estonian page. Separately, shop sale
prices did not reach the engine: a scheduled sale that starts or ends saves
only the price, which fires no `save_post_product`, and the nightly
manifest carries only `sku` + `in_stock` (Ibero 12 kg: €51.43 on sale in
the shop, €60.50 with no compare price in the engine).
**Decision (Erkki, 17 Dec — design approved, "both now"):**
- **WPML:** `WPMLAdapter` reads each language's permalink and title with
  WPML switched to that language (`wpml_switch_language`, the previous
  language read through `wpml_current_language` and switched back in a
  `finally`), in `get_translations()` and `get_translated_permalink()`.
  WPML and WooCommerce Multilingual build the translated product base and
  slug in the CURRENT language, which in an Action Scheduler run or an admin
  request is not the translation's. The `wpml_permalink` call stays: it
  only sets the prefix or domain, which the address already carries.
  **A fix on inference:** WPML is paid and not in wp-env, so the failure was
  not reproduced; the unit test plays WPML (`WPMLAdapterTest`), and the
  store's next newsletter is the proof.
- **Polylang:** unchanged — a real-Polylang integration test
  (`PolylangProductTranslationsTest`, request language Finnish while the
  Estonian product is built) shows each translation's own link and name.
  TranslatePress keeps one post for all languages and is out of scope.
- **Sale prices:** `woocommerce_update_product` and
  `woocommerce_update_product_variation` (fired on every WooCommerce
  product save, also one that writes no post fields) queue a re-sync.
  `woocommerce_update_product` goes to
  `CatalogHookHandler::on_update_product()`, which queues what a save of
  the product queues. `woocommerce_update_product_variation` goes to
  `on_update_variation()`, which queues that variation's own row (the
  pre-3.32.0 audit addendum below). One enqueue rule: the same
  canonical-product, publish-only (PRO-3884) and trash guards as
  `on_save_product()`. An admin save fires both hooks; the per-request
  dedupe keeps it at one row per unit.
- **One full resend:** the update restarts the products import once on
  EVERY connected store, not only multilingual ones
  (`Activation::resend_catalog_once()`, marker
  `smly_rec_catalog_links_sales_resent`, the CON-518 shape: only while
  connected, the marker set only once the import started). The engine then
  re-pushes the store's contacts — its own step.
**Accepted:** the hooks fire on every WooCommerce save, also the one
`wc_update_product_stock()` makes when an order reduces a managed stock, so
each product sold with managed stock now queues one catalogue row in that
request (the row is built at send time; nothing else changes for the
shopper).
**Out of scope:** a price plugin that changes the price only through
display filters without saving the product — no hook fires, so nothing is
sent until the product is saved or the next import.
**Relationships:** CON-518 (the sibling one-time resend), PRO-3884 (only a
published product is recommendable), F3-40 (the trash guard). Pinned by
`WPMLAdapterTest`, `CatalogHookHandlerTest` (unit),
`RecEngineCatalogSaleStateTest`, `RecEngineCatalogResendOnUpdateTest` and
`PolylangProductTranslationsTest` (integration).

**Addendum — a sold variation (pre-3.32.0 audit code-quality L1, Erkki,
2026-12-17): fixed.** A variation's save counted as a save of its variable
product, so a sale of one variation with managed stock loaded every
variation in the checkout request and queued one row per variation — not
the "one catalogue row" accepted above. Now
`woocommerce_update_product_variation` → `on_update_variation()` queues
that variation's own row: nothing while its variable product is trashed or
an auto-draft, the removal while it is not published, the canonical
variation of a translation, no `expand()`. A save of the variable product
itself (`woocommerce_update_product`, `save_post_product`) still queues
every variation. Pinned by `CatalogHookHandlerTest` (a variation update,
a sale run over three variations — three rows, no expand) and
`RecEngineCatalogSaleStateTest::test_a_sold_variation_queues_only_its_own_row`
(`wc_update_product_stock()` on one of two managed-stock variations; fails
without the change).

### CON-515 — A store without Campaign Intelligence sends the back-in-stock email itself, through its own Smaily automation (Erkki, 2026-12-17)

**Context:** CON-360 built "Notify me when it's back" for stores connected
to Campaign Intelligence, where the engine sends the email. Contract §6c
rule 10 says a store without the engine runs its own logic: a marketing
email to subscribed contacts only, through the store's own Smaily
automation (route (b)); on connect it hands its open requests to the
engine once and stops its own alerts. Erkki approved the design on
2026-12-17 and split it into three pull requests: (1) signed-in shoppers,
(2) guests, (3) the hand-over on connect.
**Decision (PR 1 of 3 — signed-in shoppers):**
- **Which branch:** the engine's when `RecEngineSettings::is_connected()`,
  the store's own otherwise — not `sending_allowed()`: a refused or
  deactivated engine account is still connected, so it never quietly
  restarts the store's own emails (the PRO-1893 split). A connected store
  behaves exactly as before.
- **The switch:** a fourth automation card on Settings → WooCommerce,
  "Back-in-stock alert" (`AutomationSection`), shown only while Campaign
  Intelligence is not connected: on/off (`smly_plus_stock_alert_own`,
  `'1'`/`''`) and the Smaily workflow per language as the multilingual mode
  dictates (trigger `stock_alert`). The button texts stay where CON-360 put
  them.
- **The gate, in place of §12:** the switch on, a Smaily marketing account
  connected (`NotificationManager::smaily_account_connected()`) and a
  workflow chosen for `stock_alert` — local reads only. A signed-in shopper
  may ask with `user_newsletter` = 1 and a workflow for their language
  (`ContactLanguageResolver::for_user()` → `Router::resolve_workflow()`);
  `CustomerScope` is an engine rule and is not asked.
- **The store's copy:** the existing `smly_rec_stock_alert` rows (migration
  014), with their retention (open 90 days, closed deleted 30 days later —
  the janitor runs on every store), export and erasure. No migration: the
  language is resolved when the email is queued, not stored with the
  request.
- **Restock:** the stock-status hook schedules ONE Action Scheduler job per
  product with open requests (`smly_plus_stock_alert_restock`, group
  `smaily-connect-stock-alert`) — no email is queued in an admin save or a
  checkout. The job closes each open request as `restocked` and the call
  that closed it queues one `automation.stock_alert` row in the Smaily
  queue (a second run finds nothing open). With the switch off a restock
  closes the requests as before (CON-516), nothing sent.
- **The send (main Flusher):** the product must be in stock and published
  (`product_unavailable`), the shopper must not have bought that product or
  variation in a sale order placed after the request (`bought_since_request`,
  the engine's rule), then the stricter consent rule
  `AutomationConsent::subscribed_refusal()`: never a contact the store
  remembers as unsubscribed or deleted in Smaily (OptOutMemory), and only a
  contact the account `ContactAccount::for_language()` names holds with
  `is_unsubscribed` `'0'` — the store's own consent record is not enough,
  in any contact sync mode. A contact the account does not hold is refused
  (`not_subscribed`), so no other account is read. A failed read retries
  the row. A consent refusal deletes the store's request.
- **The email's fields** (Erkki: this plugin sets them first, the other
  Connect plugins follow — the CON-495 rule): `store_name` and
  `store_url`; the run marker `stock_alert_automation_at`; `currency`; the
  product as slot 1 under the abandoned-cart reminder's names —
  `product_name_1`, `product_url_1`, `product_image_url_1`,
  `product_sku_1`, `product_price_1` (`99.99 EUR`, tax included) — built at
  send time by `CartPayloadBuilder::product_slot()`. No discount code.
- **Guests, until PR 2:** a guest sees no form on a store without the
  engine, and a guest post gets the same neutral answer with nothing
  stored.
**Erkki's answers (2026-12-17) for the later PRs:** a guest's request,
with its email address, is kept for at most 90 days, and only for an
address Smaily holds as subscribed (PR 2); when a store with its own alert
connects Campaign Intelligence, the Campaign Intelligence back-in-stock
button switches on by itself (PR 3); Woo sets the email's name and fields
first and the other plugins follow.
**Relationships:** CON-360 (the engine's path, unchanged), CON-516 (a
restock closes the requests), CON-495 (the common email parameters),
CON-520 (OptOutMemory), CON-446 (ContactAccount). Pinned by
`OwnStockAlertsTest` and `AutomationConsentTest` (unit),
`Step3WooCommerce.stockAlert.test.tsx`, and `OwnStockAlertsTest`
(integration).
**Addendum (PR 2 of 3 — guests; Erkki approved the design 2026-12-17):**
- **The route is unchanged for a guest:** the same neutral answer, status
  200, after the queue write and before any check, whatever the outcome; the
  same limits. While the store's own alert sends, a guest's request goes into
  the Smaily queue as `stock_alert.own_guest_request` — named by
  `PrivacyRequests::anonymous_id()`, its payload and sent copy hidden in the
  Event Log, and its address stamped as the row's contact key so the eraser
  deletes it. **This reverses PR 1's "a guest sees no form":** a guest now
  sees the form while the store's own alert sends.
- **The guest's language** is the page's storefront language, read while
  the product page renders (`DetectorFactory::storefront_language()`, the
  abandoned-cart tracker's reader, moved there), printed in the button's
  boot object and posted with the form; `ContactLanguageResolver::
  for_guest()` resolves it (clamped to the store's languages). A REST
  request cannot tell the storefront language reliably, and the value only
  picks the workflow and the Smaily account. A language with no workflow
  keeps nothing.
- **Subscribed only:** the main Flusher reads the address in the account
  `ContactAccount::for_language()` names and asks
  `AutomationConsent::subscribed_refusal()` — the signed-in shopper's rule,
  OptOutMemory included. A pass keeps the request in a new table; a refusal
  keeps nothing, and the debug log names only the reason; a failed read or a
  failed write retries the row. The finished queue rows are deleted after
  a flush that took one, and the janitor deletes such a row after a day in any status
  (as the engine's guest rows).
- **The table (migration 017, `smly_plus_stock_alert_guest`):** the address
  (to send), its keyed hash (`OptOutMemory::key()`, made public for it: the
  lookup, the eraser and the key), product or variation id, the storefront
  language, requested and closed times, state `open` | `restocked` |
  `expired` (the signed-in table's words); unique per (hash, product) — one
  email per address and product, a request again reopens the row.
  `Migrator::REQUIRED_VERSION` is 17; code that queries the table gets it
  from `StockAlertGuests::when_ready()`.
- **Restock:** the restock job is scheduled when a guest's request is open
  too, closes each one as `restocked` and queues one `automation.stock_alert`
  row (`user_id` 0, `guest_request_id`) with the same fields and discount
  code; the code is limited to the address. At send time the same checks:
  the product buyable, not bought since the request — for a guest, a sale
  order whose billing email is the typed address (`wc_get_orders()`
  `billing_email`, matched by the database's case-insensitive collation) —
  and `subscribed_refusal()`. The guest's row is deleted once its email row
  is done, sent or stopped. With the own alert switched off a restock closes
  the guests' requests as it closes the signed-in shoppers'.
- **Retention (Erkki, 2026-12-17):** a store without Campaign Intelligence
  keeps a guest's data only for an address Smaily holds as subscribed, and
  at most 90 + 30 days: an unanswered request closes after 90 days and is
  deleted 30 days after it closed (the janitor, behind the table check).
- **Privacy:** the exporter lists a guest's requests (product, requested,
  state, closed — no address: it is the key); the eraser deletes them by the
  keyed hash, and the waiting queue rows with the Smaily queue's. CON-529's
  rule: a table that cannot be read fails the export
  (`stock_alert_guests_read_failed`), a failed delete reports them retained.
- **Engine-connected stores are unchanged:** their guest path is the
  engine's. The hand-over of the stored requests on connect is PR 3.
Pinned by `OwnStockAlertsTest`, `FlusherTest`, `GdprHandlerTest`,
`QueueJanitorTest`, `StockAlertEndpointTest` (unit),
`stock-alert-core.test.ts`, and `OwnStockAlertGuestsTest` (integration).
**Addendum (PR 3 of 3 — the hand-over on connect; Erkki approved the design
and decided the open points 2026-12-17):**
- **When:** not at the connect. The products import that the connection
  starts is held back first, and §6c refuses a request for a product the
  engine does not know. A products import that COMPLETES (its tick,
  `Bootstrap::on_backfill_tick()`, whatever started it — the sequence or
  Import now) queues one job (`smly_rec_stock_alert_hand_over`, group
  `smaily-connect-stock-alert`, `StockAlertHandOver::run()`). A failed,
  stalled or held-back import hands nothing over; the store's own email
  keeps the requests until a products import completes.
- **Which requests are the store's own:** those made before the connection.
  `RecEngineSettings::store()` writes `smly_rec_stock_alert_hand_over` =
  `{connected_at}` only when the store was not connected before the
  exchange (a new token over a live connection keeps the hand-over as it
  stands; a store connected before this release has no marker and nothing
  to hand over). Between the connection and the hand-over the storefront
  and the route already go the engine's way (`is_connected()` stays the
  branch key); a restock still sends the store's email for a request made
  before `connected_at` (`StockAlertHandOver::own_until()`), and closes the
  others as CON-516 does.
- **What:** each open signed-in request made before the connection goes as
  a `stock_alert.request` row with its own time, its consent and
  `source: import` (§6c); each open guest request as a
  `stock_alert.guest_request` row, and the guest's row is deleted (rule 8:
  the engine path keeps no copy of a typed address). `StockAlertFlusher`
  sends them as today: the customer first for a signed-in shopper; a request
  the engine skips or refuses deletes the store's copy, counts in the debug
  log only (Erkki: delete quietly). A request that could not be queued keeps
  the marker open and the job runs again a minute later.
- **One way only:** the restock job and the hand-over take one lock —
  `Support\UpgradeLock` on its own option row `smly_rec_stock_alert_lock`
  (5-minute takeover; `Support\OptionLock` since #503, addendum below), the same INSERT-IGNORE / compare-and-set mechanism
  as the upgrade's. Inside the lock the restock job reads the marker past
  the option cache; a job that finds the lock taken runs again a minute
  later. A request closed by the restock job is not open any more, so the
  hand-over does not send it; a request handed over gets no store email.
  Emails already queued before the hand-over still go.
- **The marker:** `{connected_at, handed_over_at}` once done — once per
  connection. Autoload off, in EnvScrub's list, deleted by uninstall (the
  `smly_rec_*` sweep).
- **The button switch:** when the store's own switch is on at the
  hand-over, `smly_plus_rec_stock_alerts` is switched on (Erkki). The
  requests wait in the engine until its back-in-stock email is live.
- **Disconnect (Erkki: the store's own email takes over):** Disconnect
  deletes the marker. Not connected, the store's own branch serves every
  open signed-in row in `smly_rec_stock_alert`, the engine path's included
  (same columns); its send-time checks (product, bought since, the
  subscribed rule) apply as to any request. Guests' requests made while
  connected live only in the engine and are lost — the docs say so. A later
  connection hands over again.
- **Gaps:** a product that comes back between the hand-over and the engine
  storing the request waits for its next restock (§6c: a request made
  while the product is in stock waits for the next change). A guest request
  still waiting for the Smaily subscribed check at the hand-over is kept in
  the guest table afterwards, never handed over or served, and expires
  after 90 days.
Pinned by `OwnStockAlertsTest` (unit) and `StockAlertHandOverTest`
(integration).
**Addendum — the hand-over in passes (#503, after the simplification
review, 2026-12-17).** One pass of the job read every open request and
deleted each handed-over guest row with its own query, so a store with many
requests could hold the lock past its 5-minute lifetime. Now a pass reads at most
`StockAlertHandOver::PASS_LIMIT` (500) open requests — the signed-in ones
first, by id, then guests up to the limit — deletes its guest rows in one
statement, writes the last signed-in id it queued into the marker as
`handed_over_through` and queues the next pass as a new job; only a pass
that finds fewer than the limit switches the button on and stamps
`handed_over_at`. The restock job, inside the same lock, skips a signed-in
request at or below `handed_over_through` (`StockAlerts::restock()`), so a
request a pass already sent gets no store email — "one way only" still
holds between passes. The lock is `Support\OptionLock` (the option-row
lock, `UpgradeLock` now its upgrade subclass), not `UpgradeLock` used as a
general lock. Shared helpers from the same review:
`StockAlertFlusher::request_payload()` / `guest_request_payload()` /
`enqueue_row()` (one shape for the storefront and the hand-over),
`Support\ScheduledActions` (the pending-only check and
`schedule_unless_pending()`), `Support\Options::read_fresh()`. Pinned by
two `StockAlertHandOverTest` tests with a pass limit of 2 (the passes; a
restock between passes — fails without the handed-over check).
**Addendum — the pre-3.33.0 audit's six Lows (Erkki, 2026-12-17: fix all
five, pace the guests).** From `SECURITY_DELTA_AUDIT_2026-12-17_3.33.0.md`:
- **L1 — a salt-free key.** The guests' table was keyed by
  `OptOutMemory::key()` (`md5( wp_hash( … ) )`, salted) beside the address
  in clear, so a salt change hid a guest's rows from the eraser and the
  exporter and let a second row in. `address_hash` is now
  `EventQueue::contact_key()` (sha256 of the lower-cased, trimmed address,
  the Smaily queue's erasure key) for the unique key, the exporter and the
  eraser. Migration 017 was unreleased, so it changed in place (CHAR(64));
  `OptOutMemory::key()` is private again. A dev database that ran the
  first draft needs the table made again (CLAUDE.md).
- **L2 — an opt-out deletes the guest's requests.** The retention rule
  above ("only for an address Smaily holds as subscribed") now holds
  between the two checks too: `OptOutMemory::record()` — the one place the
  sync-back records an unsubscribe, deletion or complaint — deletes the
  address's open guest requests in the same call. The sync-back runs only
  while contact sync or the welcome is on (CON-511 addendum); on a store
  with only the back-in-stock email the send-time check still refuses the
  email and the request goes at its restock or expiry.
- **CQ L1 — the restock job in passes.** A run reads at most `PASS_LIMIT`
  (500) open requests of the product, signed-in first, and a full pass
  queues the next as a new job (`schedule_unless_pending()`, delay 0)
  before it releases the lock; every request read is closed, so the next
  pass reads the next ones. A run the host stops leaves the rest for the
  job already queued.
- **CQ L2 — a pass stops at its first failure.** A request the queue does
  not take ends the pass (the guests are skipped): `handed_over_through` is
  always the last request queued, the retry a minute later starts after
  it, and a restock in between never emails a request the engine holds.
  `delete_open()`'s own failure is not checked (a follow-up).
- **CQ L3:** the card text names guests (EN + ET).
- **CQ L4 — the guests paced.** Contract §6c "Engine limits for guests":
  the engine skips (`limit`) a guest request beyond 500 per store per hour
  or 10 open per customer, `source: import` included, and the store deletes
  its copy as it queues one. A pass now queues at most what is left of
  `StockAlertHandOver::GUESTS_PER_HOUR` (400 — room for the live guest
  requests) in the last hour, recorded in the marker as `guests_sent`
  (`[time, count]` pairs); while guests remain, the next pass waits until
  the oldest pass of the hour is an hour old. Signed-in requests are not
  paced. **Accepted:** the 10-open-per-customer limit — an address with
  more than 10 open requests at the hand-over loses the ones past the
  tenth, quietly, as any skip (the store's own limit is 3 per address per
  hour over 90 days, so it takes a determined guest).
Pinned by `OwnStockAlertGuestsTest` (the salt change; the sync-back's
opt-out), `SchemaMigrationTest` (CHAR(64)), `OwnStockAlertsTest` (unit,
restock passes) and `StockAlertHandOverTest` (restock passes, a forced
queue failure, the pacing on a fake clock).

### CON-530 — One card per automation email: the button switch on the back-in-stock card, a discount code for the store's own back-in-stock alert, "Edit design" only with Campaign Intelligence (Erkki, 2026-12-17)

**Context:** after the 3.32.0 update a merchant saw back-in-stock switches
in two places — the store's own card on Settings → WooCommerce (CON-515)
and a separate "Notify me when it's back" card with one switch on the
Campaign Intelligence tab (CON-360) — while the engine's back-in-stock email
had its own card with the workflow, "Edit design" and test mode on the
WooCommerce tab. The discount code (CON-199) and "Edit design" (CON-173)
were also not checked across every automation card.
**Decision (Erkki, 2026-12-17):**
- **One card for back-in-stock.** The button switch (the same option
  `smly_plus_rec_stock_alerts`, written the same way, no migration) moves
  onto the engine's `back_in_stock` card in "Campaign Intelligence
  automation workflows" on the WooCommerce tab, shown below the workflow
  and "Edit design" while that card is switched on. Hidden, not cleared,
  while the card is off (CON-255) — the button shows only while that email
  is live anyway. The Campaign Intelligence tab's card is removed. The
  WooCommerce tab saves it, and only when its payload carries the key: a
  Settings page loaded before the update posts the tab without it and must
  not switch the button off. The Campaign Intelligence tab's save no
  longer writes it. The boot payload carries it as
  `stockAlertButtonEnabled`.
- **Discount code on the store's own back-in-stock alert.** The `stock_alert`
  card gets the same "Send a discount code" setting as welcome, first order
  and abandoned cart, the code made and sent the same way
  (`AutomationDiscount`, issued by the main Flusher once the consent check
  passed), gated by the card's own switch. Fields
  `stock_alert_coupon_code` / `stock_alert_coupon_expires_at`, sent `''`
  until a code is made (`EmailParameters::automation()`). This plugin sets
  these names first; the other Connect plugins follow (the CON-495 rule).
- **No discount code on the follow-up email or any other transactional
  email (Erkki chose (A), 2026-12-17).** The follow-up email goes through
  the transactional Smaily account with no marketing-consent gate
  (PRO-4095). A discount would make it promotional, and the transactional
  account stays free of marketing content.
- **"Edit design" only with Campaign Intelligence.** Every automation card —
  welcome, first order, abandoned cart, the four transactional cards and
  each engine card — shows it while it is on and §23 lists its email; no
  card shows it without Campaign Intelligence (Erkki: until a general
  editor works without it). The store's own back-in-stock card shows only
  without Campaign Intelligence, so it never has one. No card needed a fix.
**Alternatives:** keep the switch on the Campaign Intelligence tab and
point to it from the card — rejected by Erkki (one place); show the switch
also while the engine card is off — not needed, the button shows only
while the email is live.
**Relationships:** CON-360, CON-515, CON-255 (hide, not clear), CON-199
(discount code), CON-173 (Edit design), CON-495 (common email parameters),
PRO-4095 (follow-up email). Pinned by `Step3WooCommerce.stockAlert.test.tsx`,
`Step3WooCommerce.emailDesigns.test.tsx`, `Step4Recommendations.test.tsx`,
`hydrate.test.ts`, `SettingsEndpointTest`, `AutomationDiscountTest` (unit)
and `OwnStockAlertsTest` (integration).
