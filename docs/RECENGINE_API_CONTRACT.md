# Smaily Recommendation Engine — API Contract v1.40

**Version**: 1.40.6
**Published**: 2026-05-19
**Last updated**: 2026-12-16 (v1.40.6 — wording only, no change for senders: the `post_purchase` catalogue description says that, when the daily limit is full, the newest orders go first and the rest up to 3 days later, still only for an order at most 7 days old. PATCH bump: wording only — INT-397. Previous: 2026-12-16, v1.40.5 — wording only, no change for senders: the automated-email automatic stop does not count an opt-out from a customer's first email from the store; the send still counts, and 1 complaint still stops the email. §12 `automatic_stop` label and §20 say so; the `post_purchase` catalogue description says the email goes only for an order at most 7 days old. PATCH bump: wording only. Previous: 2026-12-09, v1.40.4 — wording only, no change for senders: §9 states that the `gdpr_audit_log` row kept after a delete holds a one-way hash of the identifier and of the email, never a readable address. PATCH bump: wording only — INT-380. Previous: 2026-12-03, v1.40.3 — no change for senders: the back-in-stock email also carries `rec_bis_link_path`, the same link as `rec_bis_link_url` without the domain, so a template can write `https://<store>/{{rec_bis_link_path}}` and Smaily tracks the click, as with `rec_N_link_path` and `rec_rep_link_path`. `rec_bis_link_url` does not change. PATCH bump: an additive Smaily contact field, no change to any endpoint — INT-375. Previous: 2026-12-03, v1.40.2 — wording only, no change for senders: §23 states that other Smaily services mirror the slot field names `rec_N_*` and the rules a template uses to show a slot, so the engine announces a change to them to those services before it ships. PATCH bump: wording only. Previous: 2026-12-03, v1.40.1 — wording only, no change for senders: §21 Status states that the start is open in production since 2026-11-23 and that `GET /api/v1/onboarding/status` answers `start_open: true`. The frame mode is available for the shop's own origin and the app hosts the engine lists; the Shopify admin may hold the frame only when `platform` is `shopify` in lower case. A connector keeps the new-window flow as its fallback. PATCH bump: wording only. Previous: 2026-12-02, v1.40.0 — no change for senders: the automated-email automatic stop for opt-outs needs at least 2 opt-outs, besides more than 1% over at least 50 sends in 7 days; 1 complaint still stops the email. §12 `automatic_stop` gets the param `optout_min_count` (2) and a new label; §20 says the same. MINOR bump: an additive param on a read-only rule — INT-331. Previous: 2026-12-02, v1.39.3 — wording only, no change for senders: §18 states that the website fallback also reads the store's homepage with AI, once per store. It picks the logo and a lasting header image from the page's own images and the primary, accent, text and background colours from the page's own colours. A value it picks has source `website` and a `source_setting` that starts with `ai:`; it may replace a value the homepage's fixed rules read, never an email, plugin or store value. PATCH bump: wording only — INT-354. Previous: 2026-12-02, v1.39.2 — wording only, no change for senders: §18 states that the website fallback reads the store's recent Smaily emails, not only the latest one. It reads up to six recent sent campaigns' designs, skips a campaign that marks a time-bound promotion (Black Friday, Christmas, a sale, a discount), and takes for each field the value most of the read emails share. It reads the homepage at the root of the base URL of the store's product links. PATCH bump: wording only — INT-353. Previous: 2026-12-01, v1.39.1 — wording only, no change for senders: §18 states what the website fallback reads. Once, before a store's first design opens, the engine reads the store's latest Smaily email first and its homepage second, also when the plugin already sent a logo, a colour and a font. The email may fill the logo, the primary colour, the button radius, the body and heading fonts, the text colour and the background colour; the homepage may fill the logo, the primary and accent colours, the body and heading fonts and the button radius. A read value fills only an empty field or one the read filled before; a plugin or store value stays. An email value has source `website` and a `source_setting` that starts with `email:`. PATCH bump: wording only. Previous: 2026-12-01, v1.39.0 — announced, not yet in effect: the design page in a modal will stop showing its own "Close". A page opened with `display: "frame"` will show no "Close" and post no `closed`; the plugin's modal carries its own close control, and on that close removes the frame and reads §23 again. Until the engine announces the date both work, so a connector that adds its own close now keeps working before and after (§22 [Embedding](#embedding)). MINOR bump: an announced behaviour change, no shape change — INT-346. Previous: 2026-12-01, v1.38.1 — wording only, no change for senders: §17 and §22 state that `language` sets the page and the email separately. The page speaks `et` or `en`; the starter design, the preview and the test send come in `et`, `en` or `lv`. PATCH bump: wording only. Previous: 2026-11-30, v1.38.0 — the catalogue names an email's minimum pause between emails: a new engine rule `min_cooldown` (§11) carries the fewest days the engine keeps between two sends of the email to one customer, in `params.cooldown_days`. Today only `winback_rescue` has one, 30 days. The engine applies the larger of the store's `cooldown_days` and the minimum; the `cooldown_days` setting keeps its limits 1–365, and §13 still accepts and stores a lower value, never refuses it. A plugin that renders engine rules by their label shows the minimum with no release. MINOR bump: additive only — INT-339. Previous: 2026-11-30, v1.37.3 — wording only, no change for senders: the email address is lower-cased in full Unicode before it is stored or matched, and only ASCII addresses without surrounding spaces are accepted (Base context); §6 matches `customer_email` case-insensitively; §1 says to call §16 after refusing a link; a connector with several websites in separate engine stores keeps its cookies per website (Cookie names); a GDPR request that finds no customer or several writes no audit row (§8b, §10b); §10 says why §10b is preferred. PATCH bump: wording only — INT-332, INT-333. Previous: 2026-11-26, v1.37.2 — status only, no behaviour change: the store's own test send (§19), its real-sends switch (§20) and the §12 `notice` are live since 2026-11-26, and the setup exchange returns the `automations_test_send` and `automations_go_live` keys (§1). PATCH bump: wording only — INT-154. Previous: 2026-11-25, v1.37.1 — clarification only, no behaviour change: §1 states that a reconnect reuses a prefix by the shop's full address (origin and path), not by origin alone; §3 no longer says which connectors send `tags.product_id`; §8b, §9b, §10, §10b and the rate-limit table state the real limit, 10 requests per 60 seconds per store, one limit for every GDPR request (`/api/v1/customer/...` and `/api/v1/gdpr/...`). PATCH bump: wording only. Previous: 2026-11-23, v1.37.0 — a customer without an email address: a store may send a customer it knows by its own customer id (`external_id`) or by a loyalty card number (`loyalty_id`, new), without an email (§4), and an order may name its customer by `customer_email`, `customer_external_id` or `customer_loyalty_id` (§5). Which customers may be sent without an email: §4 "Customers without an email". Such a customer gets no Smaily contact fields and no engine email; a logged-in shopper still gets storefront recommendations (§15). The identity merge finds a customer by `customer_external_id` too (§7). New GDPR requests find a customer by email, store customer id, loyalty number or phone, with the identifier in the body (§8b–§10b); the email-in-path requests (§8–§10) keep working and are deprecated. The phone number is a lookup key for these requests only: it never joins two customers and nothing is sent to it. Readers of §8 and §9 answers: `customer.email` and `customer_email` can be `null` for such a customer. The engine side is switched off until the engine announces it (§4 [Status](#customer-identity-status)); until then a row without an email is refused as before. MINOR bump: additive for senders — INT-283. Previous: 2026-11-23, v1.36.1 — clarification only, no behaviour change: the §25 sender rules name PrestaShop; §3 names PrestaShop's product keys (`ps-<id_product>`, `ps-<id_product>-<id_product_attribute>`, `tags.product_id` = `ps-<id_product>`); §5 states that every amount is in the store's default currency, and a shop that sells in several currencies converts an order in another currency with that order's own rate at order time. PATCH bump: wording only. Previous: 2026-11-20, v1.36.0 — price groups: a customer can carry one price group (§4 `price_group`) and a product its final price for each group (§3 `group_prices`). The store platform computes each price; the engine applies no percent or rule. Where a store sends them, the engine shows a customer of a group the group price wherever it shows a price: the Smaily contact fields `rec_N_price`, the storefront recommendations (§15 `price`) and the automated emails' `rec_bis_price` and `rec_rep_price`. No group, or no price for the group on the product, → the public `price`, as before. A shopper the storefront names only by the visitor token always sees the public price. Ranking keeps the public price; `compare_price` keeps its meaning. The shopper's export (§8) carries the group and delete (§9) removes it. The engine side is built and switched off until the engine announces it (§3 [Status](#price-groups-status)); nothing changes for a store until its connector sends groups. MINOR bump: additive only — INT-307. Previous: 2026-11-20, v1.35.0 — a shopper can ask to be told when a product is back in stock: the connector sends the shopper's request, and a cancel, to the new §6c `POST /api/v1/ingest/stock-alerts`. A logged-in shopper with marketing consent may ask, and a guest may ask with a typed email; the engine keeps a guest's request only when the email belongs to a customer already subscribed to the store's list. The engine sends the alert with its own back-in-stock email (§11 `back_in_stock`) as soon as the product is back, once per customer and product. In a store on the adult-wellness pack the engine stores no request. The connector shows its "Notify me" button only while §12 says that email is live for the store. The shopper's export (§8) and delete (§9) include the requests. The engine side is built and switched on (2026-11-20, same-day status edit, no version change); the engine's guest limits are 10 open guest requests per customer and 500 guest requests per store per hour (§6c [Status](#stock-alerts-status)). MINOR bump: additive only — INT-282. Previous: 2026-11-19, v1.34.0 — a plugin can learn whether "Try Intelligence free" is open before it shows the button: the new `GET /api/v1/onboarding/status` needs no API key and no input and answers `{"start_open": true|false}`; `false` while the start of §21 is switched off. The answer may be cached for 5 minutes, so switching the start on reaches every plugin within 5 minutes with no plugin release. A plugin shows the button only on `true` and treats an error or a timeout as `false` (§21 [Is the start open?](#is-the-start-open)). MINOR bump: additive only — INT-298. Previous: 2026-11-17, v1.33.0 — one code prefix per shop connection: a connector that declares `capabilities: ["connection_prefix"]` at the setup exchange can get a code prefix for its connection (`config.connection.prefix`, for example `c2-`; also on the ping) and puts it in front of every product code, parent product id and order id it sends. Two shops in one engine store can then number their products and orders from 1 without overwriting each other. The nightly list (§3c) and removes (§3b) cover only the calling connection's own products, and the history progress (§25) is kept per connection. A connector without the capability, and every connection made before 1.33.0, has the prefix `""` and changes nothing. The engine side is built and switched off: the engine assigns prefixes only once it is switched on, and the refusal of a connector without the capability (`409 plugin_update_required`) is announced to the connector teams before it is switched on (§1 Status). MINOR bump: additive only — INT-285. Previous: 2026-11-13, v1.32.0 — outcome events: a booking system sends a customer's bookings and their states (`booked`, `cancelled`, `no_show`, `attended`) to the new §6b `POST /api/v1/ingest/outcomes`. An unknown type is stored as `other`, never rejected. A booking holds back the customer's recommendations in a store whose sector reads it. The events are not revenue and teach the engine nothing yet. The shopper's export (§8) and delete (§9) include them. MINOR bump: additive only — INT-259. Previous: 2026-11-13, v1.31.0 — the design page in a modal: a design link minted with `display: "frame"` keeps its session in the page, not in a cookie, so the page works in a frame inside the store admin in every browser; the plugin may name the origin of its admin page (`frame_origin`); the page tells its parent when it is ready and when it has unsaved changes (§22). Drafted as v1.26.0; that number was never published. MINOR bump: additive only — INT-14. Previous: 2026-11-13, v1.30.0 — an order can say where it was made: optional `channel`, `online` or `in_store`; a store's second order system (for example its tills) sends its orders into the same engine store with its own API key, by the sender rules of §5 "A second order source". An in-store order is credited by the same rules as any order, and the store's console shows the credited part made in the store. MINOR bump: one new optional field. Previous: 2026-11-12, v1.29.0 — "Try Intelligence free" from the plugin: the start window of §21 can run in a modal inside the store admin (`display: "frame"`, `frame_origin`); the plugin may pre-fill the console email (`admin_email`) and name the window's language (`language`); every active sector can be picked; the window ends on a welcome step with the history import's progress; the plugin starts the history import after the setup exchange (§1, §25). Published for planning: the frame mode, the two pre-fill fields and the welcome step were specified before the engine side was complete; the engine side was built on 2026-11-13 and is switched off in production with the rest of §21, and a connector keeps the new-window flow as its fallback (§21 Status). MINOR bump: additive only — INT-247. Previous: 2026-11-08, v1.28.0 — a connector can say that its history import stopped, and why: an optional `stop_reason` (`cancelled`, `failed` or `stalled`) on the progress call that names the phase the import reached; the engine stops waiting for that import, and a new `import_id` starts over (§25). MINOR bump: one new optional field and two new response fields — INT-225. Previous: 2026-11-03 (v1.25.0 — the setup exchange names the store's Smaily account (`smaily_subdomain`, §1), so a connector of several websites refuses a link to a store of another account; three optional brand-kit fields (`accent_colour`, `button_radius`, `heading_font_family`), and the store's saved designs follow a brand-kit change: a place that holds the old brand value gets the new one, a value set by hand stays, each updated design gets a new §23 `version`, and the PUT response gains `designs_updated` (§18). MINOR bump: additive only — INT-207, INT-209. Previous: 2026-11-03, v1.24.0 — the contract now states what the engine already does in six places: catalog and browse accept 1–1000 items per request, 100 recommended (§3, §6); every bad API key, also a revoked one, answers one `401 unauthorised` (Authentication, §§17, 19, 20, 22, 24, 25); `event_id` examples are UUIDs (§3–§6); browse `sku` / `category_path` / `search_query` are SHOULD, not required (§6); `raw_attributes` are mapped into tags and every catalog `200` carries `unmapped_attributes` (§3); identity-merge `merge_ts` is optional (§7). Two engine changes: the setup exchange gives `config.batch_size_max` 100 (§1), and timestamps with a UTC offset are accepted and stored in UTC. MINOR bump: no shape change — INT-193. Previous: 2026-11-02, v1.23.0 — a third group of customers to send: a customer who logs in and has given marketing consent is sent at that login, before the identity merge (§4, §25), and a merge that answers `404 customer_not_found` may be retried once after the customer is sent (§7). MINOR bump: no shape change — INT-195. Previous: 2026-11-02, v1.22.0 — an identity merge binds the visitor token it carries with the same rules as an order: the store may create a `vs_` token at login for a shopper who gave marketing consent, and a merge with an unknown `vs_` token creates it for the merge's customer (§7); every merge with a token of the same customer renews it (§5, §15). MINOR bump: no shape change — INT-194. Previous: 2026-11-02, v1.21.0 — one engine store with several websites: the connector reports how the platform shares customer accounts (`store_config.customer_account_scope`, §1 and §25), and customer, order, catalog and storefront rows carry the website (§3, §4, §5, §15); every new field is optional, and a single-website store sends none of them and sees no change. MINOR bump: additive only — INT-171. Previous: 2026-10-28, v1.20.0 — the history import in two parts: the setup exchange and ping give the history window (`config.history`), the connector sends the last 18 months of orders first and the rest newest first down to 60 months, sends no older order, sends the customers its own contact sync puts into Smaily plus every customer with an order inside 60 months, and reports its progress with the new §25. MINOR bump: additive only — INT-185)
**Status**: Stable — basis for plugin implementation

---

## Document location and synchronization

This contract lives in five repositories and must stay byte-for-byte synchronized:
- `connect/docs/RECENGINE_API_CONTRACT.md` (Smaily Connect — WooCommerce plugin)
- `shopify-connect/docs/RECENGINE_API_CONTRACT.md` (Smaily Connect — Shopify app)
- `magento-connect/docs/RECENGINE_API_CONTRACT.md` (Smaily Connect — Magento extension)
- `smaily-prestashop-module/docs/RECENGINE_API_CONTRACT.md` (Smaily Connect — PrestaShop module, branch `v3`; added 2026-11-20)
- `re/docs/RECENGINE_API_CONTRACT.md` (rec engine)

When proposing a change (either side):
1. Discuss in shared channel before implementing
2. Update both repos in the same work session, one commit per repo
3. Verify diffs match before merging either

When you spot a drift (one side has a field, the other doesn't; an endpoint moved; a response shape changed) — fix both copies immediately, don't defer. Past drifts (`/api` path prefix, `event_id` body coverage) caused integration bugs that took days to trace.

Why not git submodule or a separate contracts repo right now: manual byte-sync has held across four consumers so far. Revisit if drift incidents recur at this consumer count.

---

## Overview

This document consolidates the earlier dialogue (`RECENGINE_API_ANALYSIS.md` + `RECENGINE_API_ROUND2.md`) into a clean REST API specification. It is platform-agnostic — the same contract serves WooCommerce, Shopify, Magento, PrestaShop, custom stores, and Make-flow integrations.

**WordPress-specific notes** (Action Scheduler, HPOS, hooks, REST endpoint patterns) live in a separate document, `docs/archive/spec/PLUGIN_IMPLEMENTATION_WP.md` (archived).

---

## Table of contents

1. [Base context](#base-context)
2. [Authentication](#authentication)
3. [Versioning](#versioning)
4. [URL namespace and cookie names](#url-namespace-and-cookie-names)
5. [Error handling](#error-handling)
6. [Rate limiting](#rate-limiting)
7. [Idempotency](#idempotency)
8. [Endpoints](#endpoints)
   - [POST /api/setup/exchange](#1-post-apisetupexchange)
   - [GET /api/v1/ingest/ping](#2-get-apiv1ingestping)
   - [POST /api/v1/ingest/catalog](#3-post-apiv1ingestcatalog)
   - [POST /api/v1/ingest/catalog/remove](#3b-post-apiv1ingestcatalogremove)
   - [POST /api/v1/ingest/catalog/manifest](#3c-post-apiv1ingestcatalogmanifest)
   - [POST /api/v1/ingest/customers](#4-post-apiv1ingestcustomers)
   - [POST /api/v1/ingest/orders](#5-post-apiv1ingestorders)
   - [POST /api/v1/ingest/browse](#6-post-apiv1ingestbrowse)
   - [POST /api/v1/ingest/outcomes](#6b-post-apiv1ingestoutcomes)
   - [POST /api/v1/ingest/stock-alerts](#6c-post-apiv1ingeststock-alerts)
   - [POST /api/v1/identity/merge](#7-post-apiv1identitymerge)
   - [GET /api/v1/customer/{email}/export](#8-get-apiv1customeremailexport)
   - [DELETE /api/v1/customer/{email}](#9-delete-apiv1customeremail)
   - [POST /api/v1/customer/{email}/opt-out](#10-post-apiv1customeremailopt-out)
   - [POST /api/v1/gdpr/export](#8b-post-apiv1gdprexport)
   - [POST /api/v1/gdpr/delete](#9b-post-apiv1gdprdelete)
   - [POST /api/v1/gdpr/opt-out](#10b-post-apiv1gdpropt-out)
   - [GET /api/v1/automations/catalog](#11-get-apiv1automationscatalog)
   - [GET /api/v1/automations/config](#12-get-apiv1automationsconfig)
   - [PUT /api/v1/automations/config](#13-put-apiv1automationsconfig)
   - [POST /api/v1/notifications/ingest](#14-post-apiv1notificationsingest)
   - [POST /api/v1/recommendations/customer](#15-post-apiv1recommendationscustomer)
   - [POST /api/v1/store/uninstall](#16-post-apiv1storeuninstall)
   - [POST /api/v1/automations/{key}/setup-link](#17-post-apiv1automationskeysetup-link)
   - [PUT /api/v1/store/branding](#18-put-apiv1storebranding)
   - [POST /api/v1/automations/{key}/test-send](#19-post-apiv1automationskeytest-send)
   - [POST /api/v1/automations/{key}/go-live](#20-post-apiv1automationskeygo-live)
   - [POST /api/v1/onboarding/start](#21-post-apiv1onboardingstart)
   - [POST /api/v1/emails/{email_key}/design-link](#22-post-apiv1emailsemail_keydesign-link)
   - [GET /api/v1/emails/designs](#23-get-apiv1emailsdesigns)
   - [POST /api/v1/console/entry](#24-post-apiv1consoleentry)
   - [POST /api/v1/ingest/history/progress](#25-post-apiv1ingesthistoryprogress)
9. [Appendices](#appendices)

---

## Base context

**Base URL**: varies by deployment environment, available as `engine_base_url` in the setup-exchange response.

**Production base URL**: `https://intelligence.smaily.com`

> The engine serves from its production domain `https://intelligence.smaily.com`. Earlier pilot preview deploys are retired (the previous alias still resolves for existing installs). The runtime base always comes from `engine_base_url` in the setup-exchange response, so installs auto-adapt to the live host regardless of this static default; all URL examples below use the current production base.

**Path prefix**: ALL plugin-to-engine requests use the `/api` prefix, including setup-exchange itself (`/api/setup/exchange`, NOT `/setup/exchange`). An earlier draft of spec v1.0 documented setup without `/api` — that was a defect fixed in sub-PR 3.1.2. The engine's actual route table serves everything under `/api/*`. The centralized constants list lives on the plugin side at `Smaily\Connect\Smaily\RecEngine\Client::PATH_*`.

**Content-Type**: all requests and responses use `application/json; charset=utf-8`.
- The engine **always** returns `Content-Type: application/json`, including in error responses.
- The engine **always** returns `Cache-Control: no-store` for authenticated endpoint responses (requests carrying an API key).

**Character encoding**: all request and response strings are UTF-8. JSON keys use lowercase + underscore (`first_name`, not `firstName`).

**Timezone**: all timestamp fields use ISO 8601 with a zone. Send UTC with `Z` (`2026-05-19T10:15:23Z`) — the recommended form. Since v1.24.0 the request timestamps of §3 (`on_sale_until`), §4 (`first_seen_at`), §5 (`ordered_at`, `items[].returned_at`), §6 (`event_ts`), §7 (`merge_ts`) and §14 (`occurred_at`) also accept a UTC offset (`2026-05-19T12:15:23+02:00`, `+0200`); the engine normalises the value to UTC before it stores or compares it. A timestamp without a zone (`2026-05-19T10:15:23`) or a date only is rejected. The engine returns UTC and converts internally to the tenant's timezone when needed.

**ID formats**:
- Tenant IDs: UUID v4
- Customer IDs: UUID v4 (generated engine-side from the first customer ingest)
- Recommendation IDs: UUID v4
- Visitor tokens: opaque strings of up to 64 characters — store, forward and compare a token exactly as received; do not depend on its length or characters. Engine-issued (email links, `smaily_vt`): `vt_` + exactly 10 characters `[a-z0-9]`. Store-created at checkout (v1.11.0, [§5](#store-created-visitor-token)) or at login (v1.22.0, [§7](#store-created-token-at-login)): `vs_` + exactly 22 characters `[A-Za-z0-9]`
- Order `external_id`: text, plugin/platform-defined
- SKU: text, max 72 characters (v1.33.0: a 64-character platform key plus a connection prefix of up to 6 characters)
- Connection prefix (v1.33.0, [§1](#connection-prefix)): `c<N>-`, N from 1 to 9999, lower case (for example `c2-`), or `""` for a connection without a prefix. Opaque: never parse it, never show it to the store, never derive it — read it from `config.connection.prefix`
- Email address (customer identity, §4–§10b) (v1.37.3): the engine lower-cases it in full Unicode (like PHP `mb_strtolower`, not only ASCII) before it stores or matches it; send the address as the store holds it, without surrounding spaces, no case-folding needed. A GDPR request (§8–§10b) also trims it. Only ASCII addresses are accepted (an internationalised domain in punycode `xn--…`); an ingest row (§4–§7) whose address has surrounding spaces or other characters is refused for that row (`field: email` / `customer_email`)
- Website code (v1.21.0): the platform's own stable website code (Magento: the website `code`, for example `base`, `lv`), a string of 1–64 characters, compared exactly as sent. The connector always names the website itself; the engine never derives one (a language can exist on several websites)

**Paid Smaily package required.** Connect works only with a paid Smaily package: the engine reads and writes the store's Smaily data through the Smaily API, and Smaily gives API access only to paid packages. An account without one gets Smaily code 227 ("A paid package is required"). When the engine reports `smaily_paid_package_required` (§21), the plugin tells the store that its Smaily package does not include API access and offers the package upgrade instead of onboarding.

---

## Authentication

**Scheme**: HTTP Bearer Token

```
Authorization: Bearer sk_<random_32_chars>
```

The API key is tenant-scoped, obtained via `POST /api/setup/exchange`. **The API key must never appear in client-side code** (JavaScript, mobile app bundle). A plugin-side server proxy is required for browse events.

**Console entry** (v1.19.0). With the API key, a connection can request a one-time console entry link for its own store ([§24](#24-post-apiv1consoleentry)). The link signs in only an existing console user of that store. Treat the API key as a credential that opens the store's console: keep it on the shop's server, and ask the Smaily operator to revoke it when it may have leaked.

The setup endpoint (`POST /api/setup/exchange`) and, since v1.16.0, the onboarding start (`POST /api/v1/onboarding/start`, [§21](#21-post-apiv1onboardingstart)) are the **only** unauthenticated endpoints. The setup endpoint accepts a setup token instead of an API key; the onboarding start accepts the store's Smaily API login.

**Auth failure responses**:
- `401 Unauthorized` with `error: "unauthorised"` for every bad key: the `Authorization` header is missing, the key is unknown, or the key was revoked (by the operator, or by [§16](#16-post-apiv1storeuninstall)). The engine does not say whether a key once existed (v1.24.0). The only exception is §16 itself: a repeat with the key that §16 revoked answers the store's current state.

```json
{
  "error": "unauthorised",
  "message": "Valid API key required (Authorization: Bearer <api_key>)"
}
```

The plugin shows the store an admin notice and a way to reconnect (a new setup link from the Smaily operator or the console). There is no regenerate URL in the response.

---

## Versioning

**Engine version** is sent in every response header:

```
X-Engine-Version: 1.0.0
```

**Versioning rules** (Semantic Versioning 2.0):
- **MAJOR** (`2.0.0`): breaking changes to the API contract. The plugin must update before working with the new major.
- **MINOR** (`1.1.0`): new endpoints or new optional fields. Backward-compatible.
- **PATCH** (`1.0.1`): bug fixes; no contract changes.

**Plugin-side behavior** on version mismatch:
- The plugin declares its `compatible_engine_version_range` (e.g. `>=1.0.0,<2.0.0`)
- After every response, the plugin checks the `X-Engine-Version` header
- On mismatch: **graceful degradation** — the plugin continues operating and displays an admin notice ("Engine version X.Y.Z is newer than this plugin supports")
- The plugin **does not refuse to operate** on a version mismatch — data loss is a larger risk than a compatibility issue

**Setup response includes `engine_version`** so the plugin knows at install time which version it's working with.

**Note on version consistency**: the engine reads `ENGINE_VERSION` from environment configuration. The same value appears in the `X-Engine-Version` HTTP header and in any Smaily contact-sync payload field (`rec_engine_version`). One source of truth — if the env var is `1.0.0`, both surfaces show `1.0.0`.

---

## URL namespace and cookie names

### URL parameters (on campaign links)

The engine renders Smaily contact-field `product_url` values with these parameters appended:

```
https://shop.example.com/product/widget?
  utm_source=smaily&
  utm_medium=email&
  smaily_rec=3fa85f64-5717-4562-b3fc-2c963f66afa6&
  smaily_ctx=cart_abandoned&
  smaily_vt=vt_8f3k2a9xq4
```

**Reserved Smaily-prefixed parameters**:

| Parameter | Content | Use |
|-----------|---------|-----|
| `smaily_vt` | Visitor token (opaque, prefix `vt_`) | Identity resolution (anonymous → customer_id) |
| `smaily_rec` | Recommendation ID (UUID) | Attribution: which recommendation was clicked |
| `smaily_ctx` | Context string (`welcome`, `cart_abandoned`, `cross_sell`, etc.; `email` on an email slot without an intent; `storefront` on a storefront slot link, §15) | Attribution: in which context the click occurred. **Every link that carries `smaily_rec` also carries `smaily_ctx`** (v1.9.0). |

**UTM namespace** is reserved for the client's marketing tools (Google Analytics, ad platforms). The engine does NOT use `utm_content` for `rec_id` — that would pollute GA attribution data.

**Plugin-side capture**: when the plugin sees a URL with `smaily_*` parameters, it stores them in cookies (see below) and forwards them in subsequent API calls to the engine.

### Cookie names (plugin-side management)

The plugin manages four cookies. Names come from the **engine setup-response config** (allowing per-deployment overrides):

| Cookie | Default name | TTL | Content | SameSite/Secure |
|--------|--------------|-----|---------|-----------------|
| Visitor token | `smaily_rec_uid` | 365 days | URL `smaily_vt` value | Lax / Secure |
| Anonymous session ID | `smaily_anon_sid` | 30 days | UUID v4 (plugin-generated on first visit) | Lax / Secure |
| Recommendation ID | `smaily_rec_id` | 30 days | URL `smaily_rec` value (last-touch) | Lax / Secure |
| Context | `smaily_rec_ctx` | 30 days | URL `smaily_ctx` value (last-touch) | Lax / Secure |

**HttpOnly** = `false` — cookies are JavaScript-accessible (the beacon proxy uses them).
**Domain**: `auto` (uses the `Domain=.example.com` pattern so both `www.example.com` and `example.com` are covered).

**Several websites, separate engine stores** (v1.37.3): a connector that connects several websites of one shop to separate engine stores keeps the four cookies separate per website. A visitor token or recommendation id of another engine store is never found and binds or credits nothing; a token string can exist in only one engine store.

**Last-touch overwrite**: each new email click overwrites `smaily_rec_id` and `smaily_rec_ctx`. Last touch wins on the cookie. **The engine retains first-touch info** in the `rec_attribution` table; the cookie carries only last touch.

**Context cookie rule** (v1.9.0): a landing whose URL carries `smaily_rec` sets `smaily_rec_id` to it AND sets `smaily_rec_ctx` to the URL's `smaily_ctx` — or **clears** `smaily_rec_ctx` when the URL has no `smaily_ctx`. The two cookies always describe the same landing. This applies to every landing with `smaily_rec`, storefront slot links (§15) included. Without it, an email click after a storefront click would leave the `storefront` context standing, and the purchase would be credited to the store instead of the email.

---

## Error handling

### HTTP status codes

| Code | Meaning | Plugin retry? |
|------|---------|---------------|
| 200 | OK, success | — |
| 201 | Created (resource created) | — |
| 204 | No Content (success, no body) | — |
| 400 | Bad Request — invalid request body | NO |
| 401 | Unauthorized — API key missing, unknown or revoked (one `unauthorised` answer) | NO (display admin notice) |
| 403 | Forbidden — tenant deactivated or access denied | NO |
| 404 | Not Found — resource does not exist | NO |
| 409 | Conflict — idempotency conflict (rare); (v1.37.0) `identifier_ambiguous` on §8b–§10b | NO |
| 429 | Too Many Requests — rate limit | YES (exponential backoff, honor `Retry-After` / `retry_after_seconds`) |
| 500 | Internal Server Error — engine down | YES (exponential backoff, up to 3 retries) |
| 502/503/504 | Bad Gateway / Service Unavailable / Gateway Timeout | YES (same as 500) |

### Error response format

Every error response contains JSON:

```json
{
  "error": "error_code_snake_case",
  "message": "Human-readable explanation",
  "details": {
    "field": "Optional context (validation errors)",
    "valid_values": ["array of valid values if applicable"]
  },
  "timestamp": "2026-05-19T10:15:23Z"
}
```

> **`request_id` scope**: a `request_id` (`req_…` UUID, useful for support tickets) is currently emitted **only by `/api/setup/exchange`** responses — see §1. The v1 ingest, customer/GDPR, identity, and automations endpoints do **not** emit `request_id`; their error bodies are `{error, message?, details?}` only. Do not depend on `request_id` outside setup/exchange. (Exception on the error-body shape: `PUT /api/v1/automations/config` returns its validation errors in a top-level `errors[]` array instead of `details` — see §13.)

### Validation error example

```json
HTTP 400 Bad Request

{
  "error": "validation_failed",
  "message": "One or more fields failed validation",
  "details": {
    "errors": [
      {
        "field": "products[0].sku",
        "code": "required",
        "message": "SKU is required and cannot be empty"
      },
      {
        "field": "products[2].price",
        "code": "invalid_type",
        "message": "Price must be a positive number",
        "actual_value": -5.99
      }
    ]
  },
  "timestamp": "2026-05-19T10:15:23Z"
}
```

**Plugin behavior**: on 400, parse `details.errors` and surface in an admin notice. **Do not retry** — a bad request will not improve with retries.

---

## Rate limiting

**Default limits**:

| Endpoint prefix | Limit | Window |
|-----------------|-------|--------|
| `/api/v1/ingest/browse` | 500 requests | per 1 second |
| `/api/v1/ingest/catalog` | 100 requests | per 1 second |
| `/api/v1/ingest/customers` | 100 requests | per 1 second |
| `/api/v1/ingest/orders` | 100 requests | per 1 second |
| `/api/v1/ingest/outcomes` | 100 requests | per 1 second |
| `/api/v1/ingest/stock-alerts` | 100 requests | per 1 second |
| `/api/v1/ingest/history` | 100 requests | per 1 second |
| `/api/v1/identity/merge` | 100 requests | per 1 second |
| `/api/v1/automations/{key}/setup-link` | 10 requests | per 60 seconds |
| `/api/v1/automations/{key}/test-send` | 10 requests | per 3600 seconds |
| `/api/v1/automations/{key}/go-live` | 10 requests | per 60 seconds |
| `/api/v1/automations/...` | 100 requests | per 1 second |
| `/api/v1/emails/{email_key}/design-link` | 10 requests | per 60 seconds |
| `/api/v1/emails/...` | 100 requests | per 1 second |
| `/api/v1/notifications/ingest` | 100 requests | per 1 second |
| `/api/v1/recommendations/customer` | 100 requests | per 1 second |
| `/api/v1/store/branding` | 10 requests | per 60 seconds |
| `/api/v1/console/entry` | 10 requests | per 60 seconds |
| `/api/v1/customer/...` and `/api/v1/gdpr/...` (GDPR, one limit for both) | 10 requests | per 60 seconds |
| `/api/setup/exchange` | 10 requests | per 60 seconds (per IP) |
| `/api/v1/onboarding/...` | 10 requests | per 60 seconds (per IP) |
| `/api/console-entry/...` | 10 requests | per 60 seconds (per IP) |

**Identity**: authenticated requests are tracked by `<tenant_id>:<endpoint_prefix>`. The anonymous setup-exchange and onboarding endpoints are tracked by `ip:<ip>`.

A more specific prefix wins: the three `/api/v1/automations/{key}/...` rows come before the `/api/v1/automations/...` row (v1.15.0). For the three `{key}` rows the prefix does not include the key: one limit covers all emails of the store. Test sends from the setup page and the design page (§22), for every email, count toward the same test-send limit. The `/api/v1/emails/{email_key}/design-link` row comes before the `/api/v1/emails/...` row; its prefix does not include the key: one limit covers all emails of the store (v1.17.0). Design links and setup links (§17) count separately. The onboarding start window's own calls (reading its link, submitting the form) share the `/api/v1/onboarding/...` bucket with the start call, per IP (v1.16.0). `GET /api/v1/onboarding/status` is not counted in that bucket and has no limit of its own (v1.34.0). The setup-link, branding and both emails rows are live; the test-send and go-live rows apply once their endpoints are live (§19, §20). The `/api/console-entry/...` row covers the console entry page's own call (redeeming the link). It is the engine page's call, not a plugin call, and it is tracked by `ip:<ip>` (v1.19.0). Both console entry rows apply once §24 is live.

**Storage**: in-memory per Vercel instance (MVP; not shared across instances). Redis-backed global rate limiting is deferred to v2. For the pilot scale (one tenant, single Vercel instance handling traffic), per-instance limits are sufficient.

**429 Too Many Requests response**:

```
HTTP 429 Too Many Requests
X-RateLimit-Limit: 500
X-RateLimit-Remaining: 0
X-RateLimit-Reset: 2026-05-19T10:15:28Z

{
  "error": "rate_limit_exceeded",
  "message": "Rate limit exceeded. Retry after 5 seconds.",
  "retry_after_seconds": 5,
  "timestamp": "2026-05-19T10:15:23Z"
}
```

> **Header note**: the engine emits the `X-RateLimit-*` trio (Limit, Remaining, Reset). The literal `Retry-After` header is not currently emitted — the `retry_after_seconds` field in the JSON body conveys the same information. Plugin should read from the body.

**Plugin behavior**:
- Honor `retry_after_seconds` from the response body (or `X-RateLimit-Reset` timestamp)
- Exponential backoff: 1s, 2s, 4s, 8s, 16s (max 5 retries)
- After 5 retries: log the error, display an admin notice, **do not lose the event** (keep it in the local queue)
- Browse events: **batch mode auto-activates** on 429 (collects events in a 5-second window, sends up to 100 per batch)

---

## Idempotency

Two layers of idempotency protect against duplicate processing:

### Layer 1: Natural-key UPSERT (always active)

Each ingest endpoint has a natural business key that uniquely identifies the record:

| Endpoint | Natural key |
|----------|-------------|
| `/api/v1/ingest/catalog` | `(tenant_id, sku)` |
| `/api/v1/ingest/customers` | `(tenant_id, email)` |
| `/api/v1/ingest/orders` | `(tenant_id, external_order_id)` |
| `/api/v1/ingest/browse` | (none — browse events are not semantically idempotent) |
| `/api/v1/ingest/stock-alerts` | `(tenant_id, customer, sku)` (v1.35.0) |

Sending the same record twice updates (UPSERT) — no duplicates. This protects against any retry, regardless of whether the plugin sends an `event_id`.

### Layer 2: Transport-level deduplication (`event_id`, optional, per-item)

To handle queue-level retries cleanly, the plugin may send an `event_id` field **on each item** — every `products[]` / `customers[]` / `orders[]` / `events[]` object may carry its own `event_id` (string, UUID v4). The engine records `(tenant_id, event_id)` in the `ingest_event_log` table with a 90-day permanent retention window (cleaned by the daily retention cron).

**Behavior** (per-item, integer counts):
- Each item carrying a **new** `event_id` → processed, and that `event_id` is logged.
- Each item whose `event_id` is **already** in `ingest_event_log` → skipped; counted in `deduplicated`.
- The response returns integer counts: `{"processed": N, "deduplicated": M}`, where `M` is the number of items whose `event_id` was already seen. When `M` equals the total item count (a pure no-op retry), the response also includes `"deduplicated_all": true`.
- **Intra-batch duplicates** (the same `event_id` twice in one request): the first occurrence is `processed`, the second is `deduplicated`.
- Items **without** an `event_id` use Layer 1 (natural-key UPSERT) only and count toward `processed` when the row is created/updated.
- **Wrapper-level `event_id` is not supported.** An `event_id` placed at the top level of the request body (outside the item objects) is **silently ignored** — the request proceeds using per-item semantics only. There is no whole-request boolean short-circuit; the response is always the integer-count shape.

The per-item `event_id` field is **optional** on catalog / customers / orders — if omitted, only Layer 1 (natural-key UPSERT) is used. Browse has no Layer-1 fallback, so `event_id` is effectively required there (see the browse endpoint section).

**Endpoints accepting `event_id`**:
- `/api/v1/ingest/catalog` — per product (each `products[]` object)
- `/api/v1/ingest/customers` — per customer (each `customers[]` object)
- `/api/v1/ingest/orders` — per order (each `orders[]` object)
- `/api/v1/ingest/browse` — per event (each `events[]` object)
- `/api/v1/ingest/stock-alerts` — per item (each `requests[]` object); required (v1.35.0)

**Wire field name**: `event_id` (snake_case, string, UUID v4). The plugin's internal queue column may use a different name (the Smaily Connect plugin uses `event_uuid` internally) — the PayloadBuilder maps it to `event_id` on the wire.

**Browse events** are semantically not idempotent: the same customer may view the same SKU three times in a day, producing three legitimate browse events. The `event_id` layer protects against retry duplicates (network errors, queue replays), not against legitimate repeated activity.

### Idempotency examples

**Catalog, two requests with the same `event_id`**:
```bash
# Request 1
POST /api/v1/ingest/catalog
{"products":[{"sku":"ACA-001","event_id":"<uuid-1>","name":"...","price":9.99,...}]}
# → 200 {"ok":true,"processed":1,"deduplicated":0,"errors":[]}

# Request 2 (retry with same per-item event_id)
POST /api/v1/ingest/catalog
{"products":[{"sku":"ACA-001","event_id":"<uuid-1>","name":"...","price":9.99,...}]}
# → 200 {"ok":true,"processed":0,"deduplicated":1,"errors":[],"deduplicated_all":true}
```

**Catalog, two requests with different `event_id` but same SKU**:
```bash
# Request 1
POST /api/v1/ingest/catalog
{"products":[{"sku":"ACA-001","event_id":"<uuid-1>","name":"...","price":9.99,...}]}
# → 200 {"ok":true,"processed":1,"deduplicated":0,"errors":[]}

# Request 2 (legitimate update — different event_id, same SKU)
POST /api/v1/ingest/catalog
{"products":[{"sku":"ACA-001","event_id":"<uuid-2>","name":"...","price":12.99,...}]}
# → 200 {"ok":true,"processed":1,"deduplicated":0,"errors":[]} (Layer 1 UPSERT)
```

---

## Endpoints

### 1. POST /api/setup/exchange

Setup-token exchange. **Unauthenticated endpoint** (one of two, with the onboarding start, [§21](#21-post-apiv1onboardingstart)).

**Use case**: after tenant creation in the admin UI, Erkki gets a setup URL (e.g. `https://intelligence.smaily.com/setup/abc123xyz`). The client pastes this URL into the plugin's Settings; the plugin extracts the token (`abc123xyz`) and calls this endpoint to obtain its technical configuration.

**Where the setup token comes from.** The operator's admin, the store's console (Settings → Connections), or — since v1.16.0 — the start window of a new store (§21), which sends it to the plugin's window in a browser message. The exchange is the same in every case.

**After an exchange with a token from the start window (§21)** (v1.29.0), the plugin starts its history import at once, without another click: it reads `config.history` from the exchange response and follows the [§25 sender rules](#sender-rules-one-list-for-woocommerce-shopify-magento-and-prestashop), beginning with `started`. The shop admin already asked for this by pressing "Try Intelligence free". An exchange with a token that the operator or the console issued keeps the plugin's current behaviour.

**URL**: `POST /api/setup/exchange`

**Auth**: none

**Rate limit**: 10 requests per 60 seconds (per IP)

**Headers**:
```
Content-Type: application/json
User-Agent: <plugin-identifier>/<version>  (e.g. "SmailyRecEngine-WooPlugin/0.1.0")
```

**Request body**:
```json
{
  "setup_token": "abc123xyz",
  "plugin_info": {
    "name": "smaily-rec-woo",
    "version": "0.1.0",
    "platform": "wordpress",
    "platform_version": "6.4.2",
    "ecommerce_platform": "woocommerce",
    "ecommerce_platform_version": "8.5.1",
    "site_url": "https://erkkipood.ee"
  },
  "store_config": { "customer_account_scope": "website" },
  "capabilities": ["connection_prefix"],
  "connection": { "previous_prefix": "c2-" }
}
```

`plugin_info` is recorded in the audit log (`tenant_setup_tokens.used_from_plugin`). This tells Erkki which plugin version the client connected with.

<a id="store-config"></a>
**`store_config`** (v1.21.0, optional) — how the store's platform is set up. A single-website store leaves it out.

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `store_config.customer_account_scope` | `"global"` \| `"website"` | NO | How the platform shares customer accounts between websites. `global`: one account per person (Magento "Share Customer Accounts: Global"). `website`: one account per person per website (Magento "Per Website"), so one email can have a store customer id on each website. Absent = `global`. |

An unknown value is stored as absent (`global`), never a `400`: a failed setup exchange costs the whole connection. When the platform setting changes later, send the new value with the next history import's `started` call ([§25](#25-post-apiv1ingesthistoryprogress)) — a change of the setting moves accounts, so the connector re-sends its customers through a history import anyway. A request without `store_config` leaves the stored value as it is.

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `capabilities` | string[] | NO | (v1.33.0) `connection_prefix`: this connector puts `config.connection.prefix` in front of every key it sends (§3, §3b, §3c, §5, §6). Unknown values are ignored. |
| `connection.previous_prefix` | string | NO | (v1.33.0) On a reconnect: the prefix this connector held before, `""` if it held an unprefixed connection. Omit it on a first connection. A malformed value is ignored, never a `400`. |

<a id="connection-prefix"></a>
**Connection prefix** (v1.33.0, INT-285). The engine gives each new connection of a store a code prefix, and only to a connector that declares the `connection_prefix` capability. A reconnect keeps the prefix it had: the engine reuses the prefix the connector reports as `previous_prefix` when the store assigned it, otherwise the prefix of the store's most recent connection with the same `plugin_info.site_url` address and `ecommerce_platform`, otherwise it assigns a new one. The address is the origin and the path (v1.37.1): the engine ignores the host's letter case, a trailing slash, the query and the fragment, and keeps the path's letter case. Two shops of one installation on one domain (`https://x.example/shop-a`, `https://x.example/shop-b`) are two addresses, and `https://x.example` and `https://x.example/shop` are two addresses: a shop that first reported only its domain and later reports a path gets a new prefix unless it sends `previous_prefix`. A wrong "new" prefix would duplicate the shop's whole catalog and order history, so always send `previous_prefix` when you have one. A connection that existed before 1.33.0, and a connection made without the `connection_prefix` capability, has the prefix `""`. An API key a Smaily operator creates for the store (for example for a second order source, [§5](#second-order-source)) is a connection of its own and gets its own prefix the same way.

<a id="connection-prefix-status"></a>
**Status** (2026-11-17). The engine side is built and switched off:
- **Assigning.** Until the engine switches assignment on, every connection gets `config.connection.prefix: ""`, also a connector that declares the capability. Once it is on, only a connector that declares the capability (and an operator-created key) gets a prefix; a connector without it keeps `""`.
- **Refusing.** Refusing an exchange without the capability (`409 plugin_update_required`, below) is off. It is announced on the connector issues, with its date, before the engine switches it on. Until then a connector without the capability connects as before.
- **What the plugin does.** Declare the capability only once it puts the prefix in front of every key it sends. A plugin built for an earlier version keeps working unchanged while the refusal is off.

**Response 200 OK**:
```json
{
  "tenant_id": "550e8400-e29b-41d4-a716-446655440000",
  "tenant_name": "Erkki Pood",
  "smaily_subdomain": "erkkipood",
  "api_key": "sk_8f3k2a4e1c4d8a9b2f7e3d1a6c8b9e0f",
  "engine_base_url": "https://intelligence.smaily.com",
  "engine_version": "1.0.0",
  "endpoints": {
    "ingest_ping":       "https://intelligence.smaily.com/api/v1/ingest/ping",
    "ingest_catalog":    "https://intelligence.smaily.com/api/v1/ingest/catalog",
    "ingest_catalog_remove": "https://intelligence.smaily.com/api/v1/ingest/catalog/remove",
    "ingest_catalog_manifest": "https://intelligence.smaily.com/api/v1/ingest/catalog/manifest",
    "ingest_customers":  "https://intelligence.smaily.com/api/v1/ingest/customers",
    "ingest_orders":     "https://intelligence.smaily.com/api/v1/ingest/orders",
    "ingest_browse":     "https://intelligence.smaily.com/api/v1/ingest/browse",
    "ingest_history_progress": "https://intelligence.smaily.com/api/v1/ingest/history/progress",
    "identity_merge":    "https://intelligence.smaily.com/api/v1/identity/merge",
    "customer_export":   "https://intelligence.smaily.com/api/v1/customer/{email}/export",
    "customer_delete":   "https://intelligence.smaily.com/api/v1/customer/{email}",
    "customer_opt_out":  "https://intelligence.smaily.com/api/v1/customer/{email}/opt-out",
    "gdpr_export":   "https://intelligence.smaily.com/api/v1/gdpr/export",
    "gdpr_delete":   "https://intelligence.smaily.com/api/v1/gdpr/delete",
    "gdpr_opt_out":  "https://intelligence.smaily.com/api/v1/gdpr/opt-out",
    "recommendations_preview": "https://intelligence.smaily.com/api/v1/recommendations/preview",
    "recommendations_issue":   "https://intelligence.smaily.com/api/v1/recommendations/issue",
    "recommendations_customer": "https://intelligence.smaily.com/api/v1/recommendations/customer",
    "automations_catalog":     "https://intelligence.smaily.com/api/v1/automations/catalog",
    "automations_config":      "https://intelligence.smaily.com/api/v1/automations/config",
    "notifications_ingest":    "https://intelligence.smaily.com/api/v1/notifications/ingest",
    "store_uninstall":         "https://intelligence.smaily.com/api/v1/store/uninstall",
    "automations_setup_link":  "https://intelligence.smaily.com/api/v1/automations/{key}/setup-link",
    "store_branding":          "https://intelligence.smaily.com/api/v1/store/branding",
    "automations_test_send":   "https://intelligence.smaily.com/api/v1/automations/{key}/test-send",
    "automations_go_live":     "https://intelligence.smaily.com/api/v1/automations/{key}/go-live",
    "emails_design_link":      "https://intelligence.smaily.com/api/v1/emails/{email_key}/design-link",
    "emails_designs":          "https://intelligence.smaily.com/api/v1/emails/designs",
    "console_entry":           "https://intelligence.smaily.com/api/v1/console/entry"
  },
  "config": {
    "tracking_cookie_name": "smaily_rec_uid",
    "session_cookie_name": "smaily_anon_sid",
    "rec_id_cookie_name": "smaily_rec_id",
    "context_cookie_name": "smaily_rec_ctx",
    "cookie_ttl_days": 365,
    "session_ttl_days": 30,
    "rec_id_ttl_days": 30,
    "context_ttl_days": 30,
    "rate_limit_browse": 500,
    "rate_limit_other": 100,
    "batch_size_max": 100,
    "supported_languages": ["et", "en"],
    "url_param_visitor_token": "smaily_vt",
    "url_param_rec_id": "smaily_rec",
    "url_param_context": "smaily_ctx",
    "history": {
      "start_months": 18,
      "horizon_months": 60,
      "order": "newest_first"
    },
    "connection": { "prefix": "c2-" }
  },
  "issued_at": "2026-05-19T10:15:23Z"
}
```

**`config.connection.prefix`** (v1.33.0): the connection's code prefix ([Connection prefix](#connection-prefix)). Store it with the connection's other config, as you store `config.history`. Put it in front of every key you send: §3 `sku` and `tags.product_id`, §3b `product_ids`, §3c `sku`, §5 `external_order_id`, §6 `sku`. `""` = send keys as before.

**`smaily_subdomain`** (v1.25.0, INT-209): the Smaily account of the engine store the link joined — the store's Smaily subdomain, trimmed and lower case; `null` when the store has none yet. A connector that connects several websites to separate engine stores compares it, case-insensitively, with the website's own Smaily account and refuses a mismatching link **before it stores the API key or starts an import** (the token is then used up: ask for a new setup link for the right store). A connector with one website may ignore it. A later version (INT-208, several Smaily accounts per store) will also name the account the link joined.

After a refusal, call [§16](#16-post-apiv1storeuninstall) with the key the exchange returned: the exchange has already created that connection (v1.37.3).

**Endpoint map convention**: keys use `ingest_*`, `identity_*`, `customer_*`, `recommendations_*`, `automations_*`, `store_*`, `emails_*`, `console_*` prefixes for the categories. Plugin code should read endpoint URLs from this map (`endpoints[ingest_catalog]`) rather than concatenating base URL + hardcoded paths. This way, future path migrations on the engine side don't require plugin updates — only the setup-response map changes.

> **Deprecated keys** (v1.9.1, PRO-3793): `recommendations_preview` and `recommendations_issue` point at routes that the engine retired on 2026-07-13 (PRO-1295); they answer `404`. The setup response still carries both keys, so the map shape does not change, but plugins must not call them. Contract 2.0 removes both keys. Storefront recommendations use `recommendations_customer` ([§15](#15-post-apiv1recommendationscustomer)).

> **Map age**: a connection keeps the endpoints map it received at exchange time. Connections established before a key existed (e.g. the `automations_*` keys, added v1.1.0) won't have it in their stored map — the plugin ships fallback path constants for exactly this case (the existing `resolve_url()` pattern). New keys serve future path migrations, not retroactive updates.

> **Automation setup keys** (v1.15.0): `automations_setup_link` ([§17](#17-post-apiv1automationskeysetup-link)), `store_branding` ([§18](#18-put-apiv1storebranding)), `automations_test_send` ([§19](#19-post-apiv1automationskeytest-send)) and `automations_go_live` ([§20](#20-post-apiv1automationskeygo-live)). `{key}` is a placeholder, like `{email}` in `customer_export`: the plugin replaces it with a catalogue `key` (URL-encoded). **The engine returns all four keys**: `automations_setup_link` and `store_branding` since 2026-10-22, `automations_test_send` and `automations_go_live` since 2026-11-26. A connection set up before v1.15.0, or before an endpoint went live, has no key and uses the fallback path constant. The plugin treats a `404` from these endpoints as "not available" and keeps its current behaviour.

> **Email design keys** (v1.17.0): `emails_design_link` ([§22](#22-post-apiv1emailsemail_keydesign-link)) and `emails_designs` ([§23](#23-get-apiv1emailsdesigns)). `{email_key}` is a placeholder: the plugin replaces it with an email key (URL-encoded; the dot needs no encoding). **The engine returns both keys now** (since 2026-10-22). A connection set up before the endpoints went live has no key and uses the fallback path constant.

> **Console entry key** (v1.19.0): `console_entry` ([§24](#24-post-apiv1consoleentry)). **The engine returns the key only while console entry is switched on**; until then the key is absent and the endpoint answers `404`. A connection set up before v1.19.0, or before console entry went live, has no key and uses the fallback path constant `/api/v1/console/entry`.

> **Stock alerts** (v1.35.0): `ingest_stock_alerts` ([§6c](#6c-post-apiv1ingeststock-alerts)), `"https://intelligence.smaily.com/api/v1/ingest/stock-alerts"`. **The engine returns the key while §6c is switched on** (since 2026-11-20); while it is off the key is absent and the endpoint answers `404`. A connection set up before the endpoint went live has no key and uses the fallback path constant `/api/v1/ingest/stock-alerts`.

> **History import** (v1.20.0): `config.history` says how much order history to send and in which order — `start_months` 18 (the start part), `horizon_months` 60 (the oldest order to send, the same for every sector pack), `order` `newest_first` ([§25](#25-post-apiv1ingesthistoryprogress)); `ingest_history_progress` is the progress call. A connection set up before v1.20.0 has neither: it reads `config.history` from the ping ([§2](#2-get-apiv1ingestping)) and uses the fallback path constant `/api/v1/ingest/history/progress`. When neither the exchange nor the ping has the block, use 18 / 60 / `newest_first`.

> **Batch size** (v1.24.0): `config.batch_size_max` is the recommended number of items per request, **100** (the exchange answered 1000 before v1.24.0). It is not the route maximum: catalog ([§3](#3-post-apiv1ingestcatalog)) and browse ([§6](#6-post-apiv1ingestbrowse)) accept 1–1000 items, customers ([§4](#4-post-apiv1ingestcustomers)) 1–100 and orders ([§5](#5-post-apiv1ingestorders)) 1–50.

**Response 410 Gone** (token expired or used):
```json
{
  "error": "setup_token_expired_or_used",
  "message": "This setup token has expired or has already been used. Ask the engine administrator to generate a new one.",
  "regenerate_url": "https://intelligence.smaily.com/admin/tenants/{tenant_id}#setup",
  "request_id": "req_..."
}
```

**Response 404 Not Found** (token does not exist):
```json
{
  "error": "setup_token_not_found",
  "message": "Setup token not found. Verify the URL is correct.",
  "request_id": "req_..."
}
```

<a id="plugin-update-required"></a>
**Response 409 Conflict** (v1.33.0; only once the engine requires the capability — off until announced, see [Status](#connection-prefix-status)):
```json
{
  "error": "plugin_update_required",
  "message": "Update the plugin: this engine needs a plugin version that applies the connection prefix.",
  "request_id": "req_..."
}
```

The connector did not send `capabilities: ["connection_prefix"]` and the engine requires it. The setup token is **not** used: update the connector and run the exchange again with the same link.

**Idempotency**: setup tokens are **one-time use**. The first exchange marks `used_at = NOW()`. A subsequent exchange returns 410. The plugin must securely store the API key from the first exchange.

**Plugin-side**: after a successful exchange, the plugin stores `api_key`, `engine_base_url`, and `config` in its WordPress options table (api_key encrypted, `wp_options` with `autoload=false`).

---

### 2. GET /api/v1/ingest/ping

Health-check endpoint. The plugin's "Test Connection" button in Settings calls this.

**URL**: `GET /api/v1/ingest/ping`

**Auth**: `Authorization: Bearer sk_...`

**Headers**:
```
Authorization: Bearer sk_...
User-Agent: SmailyRecEngine-WooPlugin/0.1.0
```

**Response 200 OK**:
```json
{
  "ok": true,
  "pong": true,
  "tenant_id": "550e8400-...",
  "industry": "pet",
  "engine_version": "1.0.0",
  "ts": "2026-05-19T10:15:23Z",
  "config": {
    "history": { "start_months": 18, "horizon_months": 60, "order": "newest_first" },
    "connection": { "prefix": "c2-" }
  }
}
```

`config.history` (v1.20.0) is the same block as in the setup exchange ([§1](#1-post-apisetupexchange)). Read it before each history import ([§25](#25-post-apiv1ingesthistoryprogress)), so a change reaches an installed plugin without reconnecting.

`config.connection.prefix` (v1.33.0): the calling key's connection prefix, the same value as the exchange gave ([Connection prefix](#connection-prefix)); `""` for a connection without a prefix. A connector that lost its stored prefix reads it here.

**Response 401** if the API key is invalid (see Authentication).

**Response 403** if the tenant is deactivated — **suspended or purged/offboarded**:
```json
{
  "error": "tenant_inactive",
  "message": "This tenant is currently deactivated. Contact engine administrator.",
  "tenant_status": "suspended"
}
```

> **This response is live as of 2026-08-04** (PRO-1690) and applies to **every** API-key-authenticated endpoint in this contract (§2–§14), not only to ping — a deactivated tenant is refused at the shared authentication step. The body above is exact and identical in all cases: the engine distinguishes deactivation reasons internally, but never on the wire. `401` still means "this key is not valid"; `403 tenant_inactive` means "this key is valid, this account is not". **Sender rule**: treat `403 tenant_inactive` as non-retryable — stop sending and surface an admin notice, exactly as for `401`. Retries will not clear it; only the engine operator can.

> **Covered states** (v1.8.1, PRO-1820): **operator suspension** (billing or abuse — temporary, an operator can lift it) and **purge/offboarding** (the client relationship ended and the tenant's data was deleted under GDPR — permanent). Both answer with the byte-identical body above, including the literal `"tenant_status": "suspended"`; that value is a fixed string, **not** a state discriminator — do not branch on it. A purged tenant's credentials are permanently invalid: no key, setup token or regenerate flow can revive them, and data sent to a purged tenant after the purge is rejected at the gate, never stored.

**Rate limit**: 100 req/sec (default for non-browse endpoints).

**Idempotency**: not applicable (read-only endpoint).

---

### 3. POST /api/v1/ingest/catalog

Batch upload of the product catalog. The engine UPSERTs each product (same `sku` = update, new `sku` = insert).

**URL**: `POST /api/v1/ingest/catalog`

**Auth**: `Authorization: Bearer sk_...`

**Rate limit**: 100 req/sec. A request carries 1–1000 products; send 100 per request (recommended, `config.batch_size_max`)

**Request body**:
```json
{
  "products": [
    {
      "event_id": "b3f1a2c4-6d1e-4f7a-9b2c-3e5d7f9a1b2c",
      "sku": "ACA-DOG-3KG",
      "name": "Acana Adult Dog 3kg",
      "category_path": "food/dry",
      "price": 22.99,
      "compare_price": 25.99,
      "on_sale_until": "2026-06-01T00:00:00Z",
      "currency": "EUR",
      "in_stock": true,
      "description": "Premium dry food for adult dogs",
      "image_url": "https://erkkipood.ee/wp-content/uploads/aca-dog-3kg.jpg",
      "product_url": "https://erkkipood.ee/product/acana-adult-dog-3kg/",
      "external_id": "12345",
      "tags": {
        "brand": "Acana",
        "category_path": "food/dry",
        "product_id": "7620134"
      },
      "raw_attributes": {
        "pa_species": ["dog"],
        "pa_life_stage": ["adult"],
        "pa_protein": ["chicken"],
        "meta_typical_pack_size": "3kg",
        "_wc_categories": ["Food", "Dry Food", "Acana"]
      }
    }
  ]
}
```

**Multilingual variant** (`name`, `description`, `product_url` accept object form):
```json
{
  "products": [
    {
      "sku": "ACA-DOG-3KG",
      "name": {
        "et": "Acana Täiskasvanud Koer 3kg",
        "en": "Acana Adult Dog 3kg"
      },
      "description": {
        "et": "Premium kuivtoit täiskasvanud koertele",
        "en": "Premium dry food for adult dogs"
      },
      "product_url": {
        "et": "https://erkkipood.ee/et/toode/acana-koer-3kg/",
        "en": "https://erkkipood.ee/en/product/acana-dog-3kg/"
      },
      "price": 22.99,
      "in_stock": true,
      "tags": { "brand": "Acana", "category_path": "food/dry" },
      "raw_attributes": { }
    }
  ]
}
```

The engine accepts both forms — field type is checked at runtime. Storage behavior:
- A single-language `string` is wrapped as `{default: "..."}` in the field's `*_i18n` JSONB column (`name_i18n`, `description_i18n`, `product_url_i18n`), with the string also kept in the plain text column.
- An object (`{et: ..., en: ...}`) is stored verbatim in the `*_i18n` column, plus a representative scalar (`default` → tenant default → `en` → first key) in the plain text column for the non-i18n render fallback.
- `description` is truncated to **500 characters per language** (the row is not rejected).
- `image_url` has no `*_i18n` column — only a representative scalar is stored.

**Field reference**:

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `event_id` | UUID v4 string | NO | Per-product transport-level dedup key. See [Idempotency](#idempotency). |
| `sku` | string (max 72) | YES | **Canonical product-identity token — NOT the merchant's SKU field.** The stable platform product/variant id, namespaced by source (`shp-<variant_id>`, `woo-<id>`, `ps-<id_product>` or `ps-<id_product>-<id_product_attribute>`). Never the merchant-entered SKU string, and never a fallback to it. See [Product identity](#catalog-identity). v1.33.0: the [connection prefix](#connection-prefix) followed by the platform key — `c2-woo-101`, `c1-shp-4471…`, `c3-ABC-123` (a Magento SKU), `c4-ps-12-45` (a PrestaShop combination); without a prefix, the platform key as before. |
| `name` | string \| `{lang: string}` | YES | Product name |
| `category_path` | string | YES | Hierarchical category (`food/dry`, `accessories/leashes`) |
| `price` | number | YES | Customer's current selling price (NOT regular_price) |
| `compare_price` | number | NO | Pre-sale ("was") price. A sale exists **iff `compare_price > price`** (Shopify convention). Null / equal to / less than `price` → no sale. See [Sale semantics](#sale-semantics) below. |
| `on_sale_until` | ISO 8601 string | NO | Informational only — stored but does **not** gate sale display (a sale is driven by `compare_price > price` alone). A UTC offset is accepted and normalised to UTC (v1.24.0). |
| `currency` | string (ISO 4217) | NO | Default `EUR`. Stored **as sent** — not strictly ISO-validated (loose format check: 3 uppercase letters). One currency per tenant remains the assumed model — mirrors `orders.currency` ([§5](#5-post-apiv1ingestorders)). |
| `in_stock` | boolean | YES | Whether the product is available |
| `description` | string \| `{lang: string}` | NO | Short description (max 500 characters) |
| `image_url` | string (URL) \| `{lang: string}` | NO | Product image URL. **Stored as a representative scalar only** — there is no `image_url_i18n` column, so the `{lang}` form is accepted but not stored per-language. |
| `product_url` | string (URL) \| `{lang: string}` | YES | Product page URL. **Required, non-empty** — an empty string `""` is rejected (400), mirroring `category_path`. No silent fallback to `product_base_url + sku`. |
| `group_prices` | object \| `null` | NO | (v1.36.0) The product's final price for each price group: `{"<group>": price}`. See [Price groups](#price-groups). Absent, `null` or `{}` = no group prices. |
| `websites` | object \| `null` | NO | (v1.21.0) The websites that sell the product, with its link on each. See [Several websites](#catalog-websites). Absent or `null` = sold on every website with the row's values. |
| `external_id` | string | NO | Plugin/platform internal ID (for debugging/traceability). |
| `tags` | object | NO | Best-effort mapping (engine uses immediately). Includes the optional `category_defaulted` marker — see [below](#category-defaulted). |
| `raw_attributes` | object | NO | Raw platform data. Stored verbatim, and the engine maps the keys it knows into `tags` on every upsert (v1.24.0 states this; see [Raw attributes](#raw-attributes)). Keys it does not map are reported in `unmapped_attributes`. |
| `product_type` | string | NO | Platform product type — WC `simple`/`variable`/`grouped`/`external` **plus gift-card plugins' custom types** (`pw-gift-card`, `gift-card`, `gift_card`, `wc_gc`, …). The **robust non-product signal**: the engine derives `recommendable` from this (gift-card types → excluded). Send it; do not hard-filter on it yourself. |
| `is_virtual` | boolean | NO | WC virtual flag. **Stored as signal, not auto-excluding** — a legitimate digital/virtual-goods store sells these. Lets the engine distinguish a digital store from a config artifact. |
| `is_downloadable` | boolean | NO | WC downloadable flag. Same semantics as `is_virtual` — stored, not auto-excluding. |

<a name="catalog-websites"></a>
**Several websites** (v1.21.0, INT-171). A store whose platform runs several websites from one installation (Magento) sends, on each product, the websites that sell it:

```json
"websites": {
  "base": { "product_url": { "et": "https://shop.ee/p", "en": "https://shop.ee/en/p", "ru": "https://shop.ee/ru/p" } },
  "lv":   { "product_url": { "lv": "https://shop.lv/p", "en": "https://shop.lv/en/p", "ru": "https://shop.lv/ru/p" } }
}
```

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `websites` | object | NO | Key = website code (string, 1–64). One entry for each website that sells the product, and none for other websites. |
| `websites.<code>.product_url` | string (URL) \| `{lang: string}` | YES, in an entry | The product's link on this website, per store-view language. Same rules as the row's `product_url` (non-empty); a string is stored as `{default: "..."}`. |

- `websites` absent or `null` = the product is sold on every website with the row's values (every row of a single-website store).
- `websites` = `{}` = the product is sold on no website.
- The row's own `name`, `description` and `product_url` stay required and keep their meaning: the per-language text applies on every website.
- **Send the whole row** ([lifecycle](#catalog-sync-lifecycle)) covers `websites`: a later sync that omits the field clears it, and the product reads as sold everywhere again. A multi-website connector sends `websites` on every row of every sync.
- An invalid entry (a key that is empty or longer than 64 characters, a missing or empty `product_url`) fails the product in `errors[]`, as an invalid row `product_url` does.
- What the engine does with it: a customer whose website ([§4](#customer-website)) some product of the store lists is never recommended a product that website does not sell, and every link the engine sends — the Smaily `rec_N_link_url` and the storefront `product_url` ([§15](#15-post-apiv1recommendationscustomer)) — is the link of the customer's website (or of the storefront request's website), in the render language, falling back inside that website's entry (tenant default → `en` → `default` → first). A customer without a website, or whose website no product lists, keeps the row's values.

<a id="price-groups"></a>
**Price groups** (v1.36.0, INT-307). A store can give some customers their own price: a B2B or wholesale group, a staff discount, a loyalty tier, one customer's negotiated price. The engine carries such prices as **price groups**: a customer belongs to one group ([§4 `price_group`](#customer-price-group)), and each product carries its final price for each group.

```json
{
  "products": [
    {
      "sku": "c1-woo-101",
      "name": "Riesling 0.75 l",
      "category_path": "wine/white",
      "price": 14.90,
      "in_stock": true,
      "product_url": "https://shop.example/riesling/",
      "group_prices": { "c1-wholesale": 11.20, "c1-staff": 10.50 }
    }
  ]
}
```

- **The platform computes, the engine copies.** Each price is what the store's checkout charges a logged-in customer of that group for one unit of this product today, as the platform's own pricing computes it (group discounts, group price lists, rounding). The engine never applies a percent, a rule or rounding of its own.
- **Same tax display as `price`** (both with VAT, or both without, as the store shows prices).
- **Only real differences.** Send a group only when its price differs from `price`. A group the product has no entry for shows `price`.
- **Group names.** 1–72 characters: letters, digits and `_ . : -`, starting with a letter or digit. Compared exactly (case-sensitive). Use the platform's stable group key (an id or a slug), never a display name the merchant can rename. In a connection with a [prefix](#connection-prefix), every group name starts with the connection's prefix, as a `sku` does (`c1-wholesale`); a name that does not is refused with `connection_prefix_mismatch`.
- **Prices.** A number of at least `0.01`; stored rounded to cents, as `price`. A zero or negative price is refused.
- **At most 50 groups per product.** A store with more sends the 50 it uses most; a customer of another group sees `price`.
- **One customer, one price.** A store that gives a single customer an individual price uses a group with that one member (for example `c1-cust-67`); it counts towards the 50.
- **Send the whole row.** `group_prices` is replaced as a whole on every catalogue send, like `websites`: a send without it (or with `null` or `{}`) clears the product's group prices. A change of a group price is sent as a catalogue update of that product, as a change of `price` is. [§3c](#3c-post-apiv1ingestcatalogmanifest) and [§3b](#3b-post-apiv1ingestcatalogremove) do not touch group prices.
- **Validation.** An invalid `group_prices` (a bad name, a bad price, more than 50 groups) refuses that product as a per-item error (`field`: `group_prices.<group>` or `group_prices`); the rest of the batch is written.
- **Where the engine shows it.** A customer of a group sees the group price in the Smaily contact fields `rec_N_price` (and in the slot copy), in the storefront recommendations ([§15](#15-post-apiv1recommendationscustomer) `price`) and in the automated emails' `rec_bis_price` and `rec_rep_price`. A test send ([§19](#19-post-apiv1automationskeytest-send)) shows public prices. A customer without a group, or a product without a price for the customer's group, shows `price`. A changed customer group reaches the Smaily contact with the next morning contact sync; a changed product price (public or group) reaches it with the contact's next push, as today.
- **Ranking.** The engine ranks and chooses products by the public `price` only. A group price changes what a customer of that group is shown, never which products they get.
- **`compare_price`** keeps its meaning: the store's own pre-sale price for the product, shown beside a group price as it is (a pack that hides compare prices, alcohol, hides it there too). The engine never shows the public `price` as a "was" price beside a group price.

<a id="price-groups-status"></a>
**Status** (2026-11-20). The engine side is built and **switched off** until the engine announces it. Until then both fields (`group_prices`, [§4](#customer-price-group) `price_group`) are accepted and ignored, as any unknown field: a connector may send them before the switch-on, and nothing changes. After it, nothing changes for a store until its connector sends groups.

<a id="price-groups-connector"></a>
**What each connector builds** (v1.36.0):
1. **Ask the platform, do not compute.** Each group price is what the platform's own pricing gives a logged-in customer of that group for one unit today. A connector that cannot get it from the platform without re-implementing the rules does not send that group.
2. **Send only groups whose price differs**, at most 50 per product; leave out groups with no members.
3. **Stable keys**, prefixed with `config.connection.prefix` in a prefixed connection.
4. **Resend the product** (§3) whenever a group price changes (a rule change, a sale start or end, a group discount edit).
5. **Send `price_group`** with every §4 row of a customer who has a group; send `null` once when a customer leaves their group; leave the field out for customers without one.
6. **Never send** the group's display name or the customer's discount percent. Send a group only for customers the connector already sends (§4 data minimisation).
7. **Platform notes.** WooCommerce: the group is the customer-discount plugin's group or the WordPress user role that carries the price rule; ask that plugin for the price, per variation row. Magento: customer groups (`customer_group_id`) with the price index's final price per group, so tier prices and catalog price rules are included; `NOT LOGGED IN` is never sent. Shopify: only B2B (Plus) catalogs, one group per company-location catalog; prices from discount apps that the connector cannot read per product are not sent. PrestaShop: customer groups (`id_group`) with `Product::getPriceStatic` for that group (specific prices, group reductions and price rules included); `Visitor` and `Guest` are never sent.

<a name="sale-semantics"></a>
**Sale semantics** (D2 Variant 1, Shopify convention):
- `price` is the current selling price; `compare_price` is the pre-sale ("was") price.
- A **sale exists iff `compare_price > price`**. Savings amount = `compare_price - price`; savings percentage = `(compare_price - price) / compare_price`.
- If `compare_price` is **null**, **equal to** `price`, or **less than** `price`, there is **no sale** — no strikethrough price and no negative/zero savings are shown.
- `on_sale_until` is stored as informational metadata only; it does **not** affect whether a sale is displayed (there is no expiry gating). Send a current `compare_price` to express a live sale.

> The engine has no separate "discount price" field. A discounted product is expressed purely as `price` (the discounted price the customer pays) plus `compare_price` (the higher pre-sale price).

<a name="catalog-identity"></a>
**Catalog identity, multilingual & lifecycle** (added 2026-06-13; identity rule sharpened 2026-07-09):

- **`sku` is the platform product/variant id — NEVER the merchant SKU field.** The engine's `sku` is a join/identity key, not a human-facing code. It **must** be the platform's stable internal id, namespaced by source: Shopify → `shp-<variant_id>` (the order line's `variant_id`, **not** `line_item.sku`); WooCommerce → `woo-<variation_id>` for variable products, `woo-<product_id>` for simple; **Magento → the catalog `sku` field itself** (Magento enforces the SKU field as mandatory + store-unique, so it *is* Magento's own canonical identifier — the one platform where the merchant `sku` field is the correct key), with `mag-<entity_id>` as a fallback **only** when the SKU field is empty; **PrestaShop → `ps-<id_product>`** for a product without combinations, `ps-<id_product>-<id_product_attribute>` for each combination (v1.36.1). On every platform the [connection prefix](#connection-prefix) goes in front of the key when the connection has one. The `mag-<entity_id>` fallback must be applied **identically on catalog and order lines** for the same empty-SKU product (see "Same key from every path" below), or the two paths diverge onto different keys. **The "never the merchant SKU field" rule that follows is specific to Shopify/WooCommerce/PrestaShop**, where "SKU" is a free-text, optional, reusable merchant field distinct from the platform id; it does **not** apply to Magento, whose SKU is the platform-canonical key. The merchant-entered "SKU" field on Shopify/Woo is **optional, frequently blank, reused, or garbage** (real-world examples seen: a price `"63.00"`, a sequence number `"12"` shared by dozens of products, an EAN barcode) — using it, **even as a fallback when the platform id is momentarily unavailable**, collapses distinct products onto one `(tenant_id, sku)` key and silently destroys history. If you need the merchant SKU for display/debugging, send it as `tags.merchant_sku` — **never** as `sku`, and **never** in `external_id`. (`catalog.external_id` carries the platform variant id and drives the engine's same-SKU collision detection; putting the reused/blank merchant SKU there would break it. The engine does not consume or surface `tags.merchant_sku` today — send it only if an operator genuinely needs it, per data-minimization.)
  - **Same key from every path.** The identical token must be emitted from catalog **and** order-line **and** browse ingest for the same product. Consistency is required only *within one tenant/source* (one store = one plugin); `shp-`, `woo-` and `ps-` namespaces never cross-join.
  - **Fail-loud enforcement (rolling out — see PRO-1223).** The engine will validate that each `sku` matches the sender's declared namespace pattern and route a non-conforming row to `errors[]` / `import_errors` rather than silently UPSERTing it. Senders must not rely on silent acceptance of off-scheme keys.
- **One row per canonical product — collapse translations.** Send exactly one catalog row per real, purchasable product. Do **NOT** send a separate row per language: a multilingual product (WPML/Polylang) must be a **single `sku`** whose translations are carried in the `{lang: value}` object form of `name` / `description` / `product_url` (see *Multilingual variant* above). Keep the `sku` identical across languages and across syncs. Emitting one row per translation creates duplicate SKUs that the engine **cannot** dedupe (there is no language tag or parent link), producing language-mixed recommendations.
- **Parent product id — `tags.product_id`.** Alongside the variant-level `sku`, emit the platform **parent product id** as `tags.product_id` (Shopify `<product_id>`, Woo `<product_id>`, PrestaShop `ps-<id_product>`). All variants of one product share one `tags.product_id`; v1.33.0: it carries the [connection prefix](#connection-prefix) too (`c2-101`). The engine uses it for **product-level removal** (see [§3b](#3b-post-apiv1ingestcatalogremove)) and for **cross-variant grouping** — it groups catalog variants sharing a `tags.product_id` into one product family for cross-variant cadence and `sample_to_full` (live since PRO-1227). `sku` stays the variant-level key and `external_id` stays the variant id; only the grouping is by parent. Where a sender does not emit it, product-level removal is unavailable and cadence/grouping degrade to per-SKU for that sender (per-SKU `in_stock=false` still works).
- **Real products only.** Do not send non-purchasable artifacts: language-switcher pseudo-products, gift cards, donation items, or virtual config entries. *(The engine additionally derives an internal `recommendable` flag at ingest to defensively exclude such items — see [Engine-internal fields](#engine-internal). The source should still not send them, to avoid catalog bloat.)*
- **Lifecycle is UPSERT-only; removal is soft, never a hard delete.** The engine UPSERTs by `sku` and never removes a `sku` merely because it stopped appearing in a §3 sync or a full import. The one place absence counts is the nightly [manifest (§3c)](#3c-post-apiv1ingestcatalogmanifest), which lists the store's complete catalog. **Removal is explicit and always *soft*:** either re-send the product with `in_stock=false` (per-SKU), or call [`POST /api/v1/ingest/catalog/remove`](#3b-post-apiv1ingestcatalogremove) with the parent `product_id` to tombstone all of a product's SKUs at once (the path for a platform hard-delete, where the webhook gives only the product id). A tombstone sets `in_stock=false` + `recommendable=false` — it drops the product from every recommendation path but **keeps the row**. Catalog rows (like `orders` / `order_items`) are **retained as a learning corpus** and are **never hard-deleted** except on GDPR erasure or tenant offboarding; the engine offers no full-catalog replace and deletes by absence only through the §3c manifest. A product missing from the nightly [manifest (§3c)](#3c-post-apiv1ingestcatalogmanifest) is tombstoned the same way. When to send what is the [catalog sync lifecycle](#catalog-sync-lifecycle) below. **Consequence when changing the SKU scheme:** migrated old SKUs are **not** auto-removed — they linger as stale rows; orphan removal at a SKU-scheme migration is a **one-time manual purge** on the engine side, coordinated with the sender.

<a name="catalog-sync-lifecycle"></a>
**Catalog sync lifecycle** (v1.8.3, PRO-3740):

1. **Full import at setup.** After [setup exchange](#1-post-apisetupexchange), the sender sends the whole catalog once, in §3 batches.
2. **Changes after that.** The sender then sends only what changes, when it changes:
   - **Product save** (any field the sender maps) → re-send that product's rows via §3.
   - **Stock change** → re-send the row via §3 with the new `in_stock`.
   - **Archive / unpublish** → re-send the row via §3 with `in_stock=false`.
   - **Platform hard delete** → [§3b](#3b-post-apiv1ingestcatalogremove) with the parent `product_id`.

   **Send the whole row, not a patch.** The UPSERT replaces every sender-owned column with the value in the request, so an optional field that a change omits (`compare_price`, `description`, `image_url`, `websites`, …) is cleared. Only `tags` is merged (keys the request does not set are kept).
3. **Full import by hand.** The merchant can start a full import at any time. It uses the same §3 batches as the setup import and is safe to repeat (natural-key UPSERT, [Idempotency](#idempotency)). It does **not** remove products that are missing from it — absence counts only in the nightly [manifest (§3c)](#3c-post-apiv1ingestcatalogmanifest).
4. **No scheduled full re-sync.** The engine does not need a periodic full re-sync and does not expect one. A sender that still runs one causes no harm (the UPSERT is idempotent, and back-in-stock detection only reacts to a real stock transition), but it is not part of this contract.
5. **Nightly manifest (v1.12.0).** Once a night the sender sends the store's complete product list — `sku` + `in_stock` only — to [§3c](#3c-post-apiv1ingestcatalogmanifest). It heals lost stock-change and delete events, and tells the operator when a full import is needed.

**What the engine reconciles itself.** Every engine-derived catalog value is computed from data the engine already stores on the row (`name`, `name_i18n`, `category_path`, `product_type`, `raw_attributes`, `tags`) or from other engine data. When the engine changes its own rules, it re-derives the values engine-side, from the stored rows. **No plugin re-sync is needed and the engine never asks for one for this reason.**
- `recommendable` (see [Engine-internal fields](#engine-internal)) — computed on every upsert; after a classifier change the engine re-classifies stored rows with an engine-side backfill.
- Slug / name tag derivation (`lib/ingest/attribute-mapping.ts`) — computed on every upsert; after a lexicon change the engine re-derives stored rows with an engine-side backfill.
- Nightly AI tag sweep (`sweep-catalog-tags`) — classifies the tags the lexicon leaves unset. It marks each row with a tag version; when the engine raises that version, the sweep re-classifies every row once, by itself.
- `popularity_score` — computed nightly from orders, not from the catalog sync.
- Operator per-SKU recommendable override — engine-only; no sync touches it.

**When a full import from the plugin is required.** Only when the engine needs data that it does not store:
- A contract change that adds a catalog field, or changes what a field must hold. The changelog entry for that version says so explicitly (as the v1.4.0 entry did for the order gross-amount re-sync). Without such a note, no re-sync is needed after an engine release.
- A sender-side mapping fix: the sender corrects what it sends (for example attribute labels instead of term ids). The corrected values exist only in the store.
- After the sender knows that it lost change events, or the engine's operator reports that the [manifest (§3c)](#3c-post-apiv1ingestcatalogmanifest) named products the engine does not have.

**Lost change events are healed by the nightly manifest.** A change event that never reaches the engine (a failed webhook, a dropped queue item, an outage longer than the sender's retries) used to stay wrong until that product changed again or the merchant ran a full import. Since v1.12.0 the [manifest (§3c)](#3c-post-apiv1ingestcatalogmanifest) heals the two cases that keep a wrong product in recommendations within a night: a lost stock change (the engine takes the manifest's `in_stock`) and a lost delete (a product missing from the manifest is tombstoned as §3b does). Other lost field changes (name, price, category, …) are not in the manifest and still wait for the next change of that product or a full import; a product the store has and the engine does not is reported to the operator as "full import needed". Senders **SHOULD** still send change events from a durable queue with retries, and show the merchant when events fail.

<a name="engine-internal"></a>
**Engine-internal fields** (not part of the request — do not send): the engine derives some columns at ingest that senders never supply. Notably `recommendable` (boolean): the engine's **exclusion decision** (a per-store/business-model call the connector must NOT make). Derived primarily from the **`product_type` signal** (gift-card types → excluded), with `sku`/`category_path`/`name` heuristics as fallback (test artifacts `LIVE-*`/`live-test`, name-matched gift cards/donations). `is_virtual`/`is_downloadable` are **stored but do NOT auto-exclude** (digital-goods stores sell those). Recomputed on every upsert, so a corrected sync self-heals; tunable engine-side without redeploying connectors. Excluded products are never recommended via any path. **Division of labour: the connector sends structural signal; the engine owns the exclusion.**

<a name="category-defaulted"></a>
**`tags.category_defaulted`** (added v1.6.0, PRO-1500): optional string tag, value `"true"` — **omit-on-false** (send it only when true; there is no `"false"` value, absence means "not defaulted"). Set this when the sender substituted the store's fallback/default category because the product genuinely has none (e.g. WooCommerce's default-category behavior), or on a delete-tombstone row the sender still has to sync with *some* `category_path`. Semantics: on such a row, `category_path` is a **placeholder, not real product taxonomy**. The engine skips every category-**slug**-keyed derivation for it — species-from-category, `category_canonical`, and replenishable-from-category (`lib/ingest/attribute-mapping.ts`) — while **name**-keyed derivations (species/life-stage-from-name, brand lexicon match) are unaffected and still run; an explicit `tags.species` / `tags.replenishable` etc. always wins regardless of this flag. A row left without `category_canonical` this way stays eligible for the nightly AI category sweep (`lib/catalog/category-sweep.ts`), which classifies from the product name when the category axis carries no signal. **Re-sync honesty**: evaluated fresh from each request's own `tags` — omit the flag on a later sync (once a real category is known) and normal slug-derivation resumes for that sync; nothing is "sticky" in the engine's derivation logic.

**Response 200 OK** (all products valid):
```json
{
  "ok": true,
  "processed": 47,
  "deduplicated": 0,
  "errors": [],
  "unmapped_attributes": ["pa_color"]
}
```

`processed` = products UPSERTed; `deduplicated` = products whose per-item `event_id` was already seen (see [Idempotency](#idempotency)); `errors` = products that failed per-item validation (see partial success below). **Invariant:** `processed + deduplicated + errors.length == total products`.

**Response 200 OK (partial success — the D6 contract)**:
```json
{
  "ok": true,
  "processed": 1,
  "deduplicated": 0,
  "errors": [
    {"index": 1, "sku": "ACA-BAD", "field": "product_url", "message": "Invalid input"}
  ],
  "unmapped_attributes": []
}
```

Each product is validated **independently**: a product that fails validation goes to `errors[]` as `{index, sku?, field, message}` (`index` is its position in `products[]`; `sku` is included when present) and is **not** written; valid products in the same batch are still processed. A rejected product's `event_id` is **not** registered, so a corrected retry of that product still processes.

<a id="connection-prefix-mismatch"></a>
**`connection_prefix_mismatch`** (v1.33.0). A key with a [connection prefix](#connection-prefix) may write only rows whose `sku` and `tags.product_id` start with that prefix. A key without a prefix may not write a `sku` or `tags.product_id` that starts with another connection's prefix. Such a row is refused in `errors[]` (`field`: `sku` or `tags.product_id`) and is not stored; the other rows of the request are stored. The store's operator sees it in the import errors. The namespace enforcement of [Product identity](#catalog-identity) applies to connections without a prefix only.

<a name="raw-attributes"></a>
**Raw attributes** (stated in v1.24.0; the engine has done this since 2026-06-08). On every upsert the engine reads `raw_attributes` with a deterministic mapper (`lib/ingest/attribute-mapping.ts`, no AI call). It strips a platform prefix (`pa_`, `meta_`, `attribute_`, `wpcf-`, `_`) from each key, lower-cases it and maps the keys it knows into `tags`:
- `species` / `pet` / `animal` → `tags.species` (`cat`, `dog`); `life_stage` / `lifestage` / `age` → `tags.life_stage` (`kitten`, `puppy`, `adult`, `senior`); `litter_type` → `tags.litter_type`;
- `brand` / `manufacturer` / `kaubamargid` / `kaubamark` → `tags.brand` (casing kept; a bare number, such as a term id, or the shop's own name or domain is not a brand);
- `protein` / `flavour` / `flavor` → `tags.protein`; `sensitivity_flags` / `sensitivity` / `diet` → `tags.sensitivity_flags`;
- `typical_pack_size` / `pack_size` / `weight` / `size` → `tags.pack_size_kg` (when the value is in kg, or the pack's lexicon reads bare numbers as kg) and the `typical_pack_size` column when the product does not send one.

The vocabulary is per sector pack (the tenant's industry lexicon): a key that belongs to another sector's vocabulary is not mapped for this store. The lexicon also derives tags from `category_path` and `name` (for example `tags.category_canonical`, `tags.species`, `replenishable`). Every value the request sends explicitly wins: a key in `tags` overrides the mapped and derived value, and `replenishable` / `typical_pack_size` fall back to the derived value only when the product does not send one. `_wc_categories`, `category_path` and `categories` are recognised and not mapped.

**`unmapped_attributes`** — every catalog `200` response carries it: an array of the `raw_attributes` keys, as sent, that the engine did not map in this request (an unknown key, a known key with a value the engine does not recognise, or another sector's key), each key once. An empty array means every key was mapped. It is informational: the product is still written. Use it to find a sender-side mapping problem (for example brand term ids instead of labels).

**Response 200 OK (deduplicated retry, all items)**:
```json
{
  "ok": true,
  "processed": 0,
  "deduplicated": 5,
  "errors": [],
  "unmapped_attributes": [],
  "deduplicated_all": true
}
```

Returned when every product carrying an `event_id` in the request was already processed (matching `event_id` already in `ingest_event_log`). No catalog row was created or updated. `deduplicated` is the integer count of skipped items, and `deduplicated_all: true` flags a pure no-op retry. Plugin should treat this as a successful no-op — the original request was processed earlier. (A *mixed* batch returns e.g. `{"processed":3,"deduplicated":2,"errors":[]}` with no `deduplicated_all`.)

**Wrapper is all-or-nothing; products are per-item.** Per-product validation failures go to `errors[]` (above) — they do not reject the batch. Only a malformed **wrapper** (a non-array / empty / >1000 `products`) is a hard `400 validation_failed`:
```json
{
  "error": "validation_failed",
  "details": {
    "formErrors": [],
    "fieldErrors": {
      "products": ["Expected array, received object"]
    }
  }
}
```

**Idempotency**: two layers, as described in [Idempotency](#idempotency):
- **Layer 1** (always active): `(tenant_id, sku)` natural-key UPSERT. Same SKU sent twice → second call updates.
- **Layer 2** (optional, per-item `event_id`): an item whose `event_id` was already seen is counted in `deduplicated` and not re-UPSERTed (the whole request is a no-op when `deduplicated_all: true`).

---

### 3b. POST /api/v1/ingest/catalog/remove

**Product-level soft removal (tombstone).** Removes every SKU of one or more products from all recommendation paths in a single call, without the sender needing to know the products' SKUs. This is the path for a platform **hard-delete** (Shopify `products/delete`, Woo product delete, …) where the webhook gives only the product id, not its variants/SKUs. Archive / unpublish / out-of-stock do **not** need this — send those as `in_stock=false` on the normal catalog sync (§3).

**URL**: `POST /api/v1/ingest/catalog/remove`

**Auth**: `Authorization: Bearer sk_...`

**Rate limit**: 100 req/sec, up to 1000 product ids per request

**Request body**:
```json
{
  "product_ids": ["7620134", "7620135"]
}
```

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `product_ids` | string[] | YES | Platform **parent product ids** — the value the sender emits as `tags.product_id` (1–1000 per request). Matched against `catalog.tags.product_id` for the calling tenant. v1.33.0: they carry the [connection prefix](#connection-prefix) (`c2-101`). |

**Per connection** (v1.33.0). The remove covers only the calling connection's own products: an id is matched against `tags.product_id` among the rows of the calling connection. An id of another connection is not removed; it is answered in `errors[]` as `{ "product_id", "field": "product_ids", "error": "connection_prefix_mismatch", "message" }`. `errors` is present only when there is one.

**Semantics**:
- **Soft tombstone, never a row delete.** For every catalog row of the tenant whose `tags.product_id` is in `product_ids`, the engine sets `in_stock=false` **and** `recommendable=false`. The rows — and their attributes, orders and attribution — are kept (see the retention invariant under [Catalog identity & lifecycle](#catalog-identity)). A hard row delete is **never** performed here.
- **All SKUs at once.** A product's variants share one `tags.product_id`, so one id removes the whole product.
- **Idempotent.** Re-removing an already-removed product is a no-op. A product id matching no rows is counted in `not_found`, not an error.
- **Effect on serving.** A tombstoned product is excluded from every recommendation path (hard-gate, tier-0, orchestrator); if it was in a customer's replenishment set, the `stock_status_change` trigger surfaces a substitute.
- **The direct delete signal.** A full import does not remove a product that is missing from it, so this call (or an `in_stock=false` row via §3) is how the engine learns at once that a product is gone. Send it from a durable queue with retries; a lost delete event is healed by the next nightly [manifest (§3c)](#3c-post-apiv1ingestcatalogmanifest), which tombstones each SKU missing from the store's list the same way.

**Response 200 OK**:
```json
{
  "ok": true,
  "removed_products": 2,
  "rows_tombstoned": 7,
  "not_found": []
}
```

`removed_products` = ids that matched ≥1 row; `rows_tombstoned` = catalog rows set to `in_stock=false` + `recommendable=false`; `not_found` = ids that matched no row for this tenant (safe to ignore — already removed, or never sent).

**Errors**: a malformed wrapper (`product_ids` missing / not an array / empty / >1000) → `400 validation_failed` (same shape as §3). Auth and rate-limit behave as the other ingest routes.

---

### 3c. POST /api/v1/ingest/catalog/manifest

**Nightly catalog manifest** (v1.12.0, PRO-3763). Once a night the sender sends the store's **complete** product list — the product code and its stock, nothing else. The engine compares it with its own catalog for the store and heals what lost change events left wrong.

**URL**: `POST /api/v1/ingest/catalog/manifest`

**Auth**: `Authorization: Bearer sk_...`

**Rate limit**: shares the `/api/v1/ingest/catalog` bucket (100 req/sec). One request per night is expected.

**Request body**:
```json
{
  "products": [
    {"sku": "woo-101", "in_stock": true},
    {"sku": "woo-102", "in_stock": false}
  ]
}
```

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `products` | array | YES | The store's **complete** product list, **0–50,000** items, in **one** request. Send every product the store has, in stock or not. |
| `products[].sku` | string (1–72) | YES | The same `sku` value §3 sends for the product (the canonical identity token — see [Product identity](#catalog-identity)). One item per catalog row, variants included. |
| `products[].in_stock` | boolean | YES | The product's stock now, with the same meaning as §3 `in_stock`. |

Send nothing else (no names, prices or descriptions). Unknown keys are ignored. Send compact JSON: the request body must stay under 4.5 MB (the hosting limit; about 50,000 items with typical SKUs).

**When and what to send.**
- Once a night, at a quiet hour. Build the list immediately before sending it.
- The list covers **the calling connection's own products** (v1.33.0): the products whose `sku` starts with its [connection prefix](#connection-prefix), or, for a connection without a prefix, every product that starts with no other connection's prefix. A product of this connection left out is treated as deleted; another connection's products are never touched. Removes, stock fixes, the "missing in engine" count and the 20% guard are all computed within that scope. A list holding an item outside the scope is rejected as a whole: `400 connection_prefix_mismatch`. A store with no prefixed connection keeps the earlier scope: the whole store catalog.
- The list covers **every website of the store** (v1.21.0). It has no website field: a range change on one website is a §3 re-send of the product with its new `websites`.
- A store with more than 50,000 products cannot use this endpoint yet; it must not send a partial list.

**What the engine does** with each difference:

| Case | Engine action |
|------|---------------|
| Product in the engine, **missing** from the list | Tombstoned exactly as [§3b](#3b-post-apiv1ingestcatalogremove) does: `in_stock=false` + `recommendable=false`, row kept. It is no longer recommended. A row that is already tombstoned is left alone. |
| Product in both, `in_stock` **differs** | The engine takes the list's value. The back-in-stock clock is kept as for a §3 stock change, but a product found back in stock **here sends no back-in-stock email** — the real time of the restock is unknown. |
| Product in the list, **missing** in the engine | Not created (the list has no name or price). Counted and reported to the engine's operator as "full import needed". |
| Same `sku` twice in the list | The last occurrence wins. |

**Truncation guard.** If the list is **empty**, or would remove **more than 20%** of the store's live catalog rows (rows not already tombstoned), the engine removes **nothing**. Stock corrections still apply. The engine's operator gets a warning. The guard does not apply when nothing would be removed. Nightly drift is one day of lost delete events — far below 20%; a list cut short by a paging bug or a timeout is usually far above it. When the guard trips on a real cleanup, the engine's operator removes the products by hand.

**Idempotent.** Re-sending the same list changes nothing: removed products are no longer live, corrected stock already matches. Each manifest overwrites the engine's record of the last one.

**Response 200 OK**:
```json
{
  "ok": true,
  "products_in_manifest": 1840,
  "removed": 3,
  "stock_fixed": 12,
  "missing_in_engine": 0,
  "guard_tripped": false,
  "guard_reason": null,
  "would_remove": 3
}
```

`products_in_manifest` = distinct SKUs in the list; `removed` = rows tombstoned; `stock_fixed` = rows whose `in_stock` changed; `missing_in_engine` = SKUs in the list that the engine does not have; `guard_tripped` / `guard_reason` (`"empty_list"` | `"too_many_removals"` | `null`) = whether the guard stopped the removals; `would_remove` = rows the list would remove (equal to `removed` unless the guard tripped). The sender does not need to act on any of these; the engine's operator sees them.

**Errors**: a malformed wrapper or item (`products` missing / not an array / more than 50,000 items; an item without a non-empty `sku` of at most 72 characters or without a boolean `in_stock`) → `400 validation_failed` (same shape as §3). The whole list is rejected: a partly accepted list would read as missing products. Auth and rate limit behave as the other ingest routes.

---

### 4. POST /api/v1/ingest/customers

Batch upload of customers. **Identity** (v1.37.0): a customer is named by its `email`, by the store's own customer id (`external_id`) or by a loyalty card number (`loyalty_id`); a row carries at least one of them. One email is one customer (UPSERT by `(tenant_id, email)`; lowercased on ingest, matched case-insensitively), as before. See [Identity](#customer-identity) for how a row without an email finds its customer. There is no `smaily_contact_id`.

**URL**: `POST /api/v1/ingest/customers`

**Auth**: `Authorization: Bearer sk_...`

**Rate limit**: 100 req/sec, **1..100 customers per request**. The `customers` wrapper must be an array of 1–100 items — a non-array (or empty / >100) `customers` is a `400 validation_failed` (the wrapper is all-or-nothing). Per-**item** validation failures do not fail the batch; they are reported per item in `errors[]` (see the response below).

**Which customers to send** (v1.20.0, data minimisation). Send (a) every customer the connector's own contact sync puts into Smaily, by the sync mode the store chose (for example newsletter subscribers in a consent mode, every registered customer in a legitimate-interest mode), (b) every customer with an order inside `now − config.history.horizon_months` (60 months), and (c) (v1.23.0) every customer who logs in and has given marketing consent in the store — at that login or earlier, and not withdrawn. Send a group (c) customer at that login, before the identity merge ([§7](#store-created-token-at-login)). Leave out every other customer — for example, in a consent mode, a customer account that never bought, never subscribed and never logged in with marketing consent. The rule is what the connector itself syncs, never "is a contact in the Smaily account", which a connector cannot know (Erkki 2026-10-28). In a history import, send every customer in scope **in the start part**, before the background part ([§25](#25-post-apiv1ingesthistoryprogress)): the engine's measurement group is drawn from the customers that exist when the store owner switches it on, and a customer that arrives later is not measured. Guest buyers arrive with their orders, as before.

**Request body**:
```json
{
  "customers": [
    {
      "event_id": "a1b2c3d4-5e6f-4a7b-8c9d-0e1f2a3b4c5d",
      "email": "mari@example.com",
      "first_name": "Mari",
      "last_name": "Tamm",
      "country": "EE",
      "language": "et",
      "phone": "+372...",
      "first_seen_at": "2026-01-15T10:30:00Z",
      "external_id": "67"
    }
  ]
}
```

Customers without an email (v1.37.0, [Status](#customer-identity-status)):
```json
{
  "customers": [
    {
      "event_id": "b2c3d4e5-6f7a-4b8c-9d0e-1f2a3b4c5d6e",
      "external_id": "4021",
      "first_name": "Jaan",
      "phone": "+37255512345",
      "language": "et"
    },
    {
      "event_id": "c3d4e5f6-7a8b-4c9d-8e0f-2a3b4c5d6e7f",
      "loyalty_id": "2001004417",
      "first_name": "Kai",
      "phone": "5551 2345",
      "country": "EE"
    }
  ]
}
```

**Field reference**:

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `event_id` | UUID v4 string | NO | Per-customer transport-level dedup key. See [Idempotency](#idempotency). |
| `email` | string (valid email) | ONE OF (v1.37.0) | At least one of `email`, `external_id`, `loyalty_id`. One email is one customer: the natural key of the `(tenant_id, email)` UPSERT. Lowercased on ingest; matched case-insensitively. Before v1.37.0: required. |
| `first_name` | string | NO | |
| `last_name` | string | NO | |
| `country` | string (ISO 3166-1 alpha-2) | NO | E.g. "EE", "FI", "US". Stored **as sent** — not strictly ISO-validated (N-8). |
| `language` | string (ISO 639-1) | NO | E.g. "et", "en", "ru". Drives **per-customer localization** of the recommendation fields pushed to Smaily — `rec_N_name` / `rec_N_description` / `rec_N_link_url` are resolved from the catalog `*_i18n` columns in this language (fallback: `tenant_settings.default_language` → `en` → `default` → first). Also pushed to the Smaily contact's native `language` field for segmentation — only when sent. When absent, localization and copy use the tenant default, and the Smaily `language` field is left as it is (never overwritten with the default). Stored **as sent** — not strictly ISO-validated (N-8). See `MULTILINGUAL_DESIGN.md`. |
| `phone` | string | NO | Stored as sent, as before. (v1.37.0) The engine also keeps the number in international form (E.164) as a lookup key for GDPR requests ([§8b](#8b-post-apiv1gdprexport)); a national number is read in the row's `country`, else the store's country. A number the engine cannot read is kept as sent and is not an error. A sent number replaces the stored one; an omitted number keeps it. **The engine never joins customers by phone and sends nothing to it.** |
| `first_seen_at` | ISO 8601 | NO | Registration timestamp (if different from row creation). Not overwritten on update (earliest wins). A UTC offset is accepted and normalised to UTC (v1.24.0). |
| `external_id` | string | ONE OF (v1.37.0) | Platform-internal user_id: the store's own customer id. Names the customer without an email (v1.37.0, [Identity](#customer-identity)). |
| `loyalty_id` | string | ONE OF (v1.37.0) | The customer's loyalty card number, 1–100 characters after trimming, compared exactly. One per row; a customer can hold several (a replaced card). See [Loyalty numbers](#loyalty-numbers). |
| `website` | string | NO | (v1.21.0) The code of the website this customer account belongs to (Magento: the website of `customer.website_id`). The row's `external_id` and `language` belong to this website. An invalid value is ignored, never rejected. See [Several websites](#customer-website). |
| `price_group` | string \| `null` | NO | (v1.36.0) The customer's price group, the same name as in [§3 `group_prices`](#price-groups). Absent = the stored group stays; `null` = the customer has no group (public prices). See [Price group](#customer-price-group). |

<a id="customer-website"></a>
**Several websites** (v1.21.0, INT-171).
- **One row per account.** In Per Website mode ([§1 `store_config`](#store-config)) send one row for each account; two rows can carry the same `email` with different `website`, `external_id` and `language`, also in one batch. The engine keeps one customer per email (the Smaily contact is one per email) and keeps the store's customer id and language of each website.
- **The customer's website** is the website of the customer's newest order that names one ([§5](#5-post-apiv1ingestorders) `website`, any status); without such an order, the website of the latest customer row that named one. The engine recomputes it from the orders it holds, so the order in which rows arrive does not matter.
- **The customer's `external_id` and `language`** are those of the account on the customer's website, when the engine has one. A row without `website` writes both as before 1.21.0. A row for another website is kept for that website only.
- Identity stays `(tenant_id, email)`. Nothing else in §4 changes. A customer with no website (data from before 1.21.0, a guest without orders) keeps today's behaviour everywhere.

<a id="customer-price-group"></a>
**Price group** (v1.36.0, INT-307). [Status](#price-groups-status) as §3.
- One group per customer. A customer the platform puts in several groups gets the group whose prices the checkout charges them; send that one.
- `price_group` follows the §4 rule for sparse rows: a row without the field keeps the stored group. Send `null` when the customer leaves their group.
- Same name rules as the §3 group names, including the connection prefix. A `null` from a connection clears only a group of that connection (a name with its prefix, or any name in a store without prefixes); one shop never clears the group another shop gave.
- In a store with several prefixed connections, the customer's group is the one the last connection sent; the customer then sees group prices only on that connection's products.
- An invalid `price_group` refuses that customer as a per-item error (`field`: `price_group`).

<a id="customer-identity"></a>
**Identity** (v1.37.0, INT-283).

- **A row with an email** finds its customer as before: the customer with that email; else, when the email is new, the customer that the row's `external_id` names gets the email (the store id is the person: the customer's history and measurement group stay, and the old address's Smaily contact is emptied once); else a new customer. New in v1.37.0: when the email is new and the row's `loyalty_id` names a customer **without** an email, that customer gets the email.
- **A row without an email** finds the customer its `external_id` names, else the customer its `loyalty_id` names, else the engine creates a new customer without an email.
- **Identifiers sent together stay together.** Every `external_id` and `loyalty_id` of a row is kept for the customer the row found.
- **No merges.** When the row's `external_id` and `loyalty_id` name two different customers, the row is written to the `external_id`'s customer, and the loyalty number is kept for both. An identifier that two customers hold names nobody: the engine uses it for no lookup until it is resolved. The engine never moves an identifier from one customer to another, and never moves a customer's email to another customer.
- **A loyalty number does not rename.** A row with a new email and a `loyalty_id` whose customer already has another email creates a customer for the new email; the card number then names nobody. A card can be lent within a household; a store id cannot.
- **Refused row.** A row without an email whose only identifier names nobody (two customers hold it) is refused as a per-item error (`field`: `customer`): creating a third holder would not help anyone. Its `event_id` is not registered, so a corrected retry is processed.
- **The store id belongs to the connection.** `external_id` names a customer of the calling connection ([Connection prefix](#connection-prefix)), as in [§15](#15-post-apiv1recommendationscustomer). In a Per Website store, the website's account.

<a id="loyalty-numbers"></a>
**Loyalty numbers** (v1.37.0).

- A loyalty number is **store-wide**: every connection of the store (the web plugin and the store's tills) names the same customer with the same number.
- **One loyalty programme per store.** A store whose businesses run separate card programmes that can issue the same number prefixes the numbers itself (for example `spa-100` and `hotel-100`), as a second order source prefixes its order ids. The engine cannot tell two programmes apart: the same number from two programmes would be one customer.
- Send the number the customer shows at the till, trimmed, without spaces you add yourself. The engine compares it exactly (case and leading zeros count).
- A web connector sends `loyalty_id` on the customer's §4 row when the store's web account knows the customer's card. That is how a till customer and a web account meet.

<a id="customers-without-email"></a>
**Customers without an email** (v1.37.0, data minimisation). The rule "Which customers to send" applies unchanged; only the email is no longer required. Send a customer without an email only when it is in one of these groups:

- (b) a customer with an order inside `now − config.history.horizon_months` (60 months), named by `external_id`;
- (c) a customer who logs in and has given marketing consent in the store, at that login or earlier and not withdrawn, named by `external_id` (for example a shop account with a phone number and no email);
- (d) a customer who joined the store's loyalty programme and agreed there that the store may use their purchases to personalise offers, named by `loyalty_id`. The store records that agreement; the engine cannot see it.

Never send a customer that only a phone number names: a phone number is not an identifier the engine finds a customer by.

**What such a customer gets.** Recommendations are computed only when someone can see them: a customer without an email is computed when the store's customer id names it alone (a logged-in shopper sees them on the store's pages, [§15](#15-post-apiv1recommendationscustomer)) or when it holds a live visitor token. It gets no Smaily contact fields, no engine email and no back-in-stock alert. Its orders count in the store's measurement like any order. When an email arrives later for the customer (by the rules above), it gets everything a customer with an email gets.

<a id="customer-identity-status"></a>
**Status** (2026-11-23). The engine side is built and **switched off** until the engine announces it. Until then a row without an email is refused (`field`: `email`) and `loyalty_id` is ignored, as before 1.37.0: a connector may send the new rows only after the switch-on is announced on its connector issue. The GDPR requests [§8b–§10b](#8b-post-apiv1gdprexport) by `email` and `external_id` work now; by `loyalty_id` and `phone` only after the switch-on.

> **Note on consent**: consent is **not part of the customers contract**. The engine does not accept, store, or process any `consent.*` fields — Smaily owns consent (it will not send to a contact without marketing consent regardless of engine data). Do not send consent fields; they are ignored.

**Response 200 OK** (per-item partial success — the D6 contract):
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

**Each item has exactly one fate:**
- **processed** — valid and new → UPSERTed by `(tenant_id, email)`, counted in `processed`.
- **deduplicated** — valid, but its `event_id` was already seen → counted in `deduplicated`, not re-UPSERTed.
- **error** — failed per-item validation → an entry in `errors[]`; **not** processed and **not** dedup-registered (so a corrected retry of that item still processes — its `event_id` was never marked seen).

**Invariant:** `processed + deduplicated + errors.length == total items in the batch`.

`deduplicated_all: true` is added when **every** item was deduplicated (a pure no-op retry), e.g. `{"ok":true,"processed":0,"deduplicated":3,"errors":[],"deduplicated_all":true}`.

**Error object shape**: `{index, email?, external_id?, loyalty_id?, field, message}` — `index` is the item's position in the batch; `email` is included when present (helps map the error to a row); (v1.37.0) `external_id` and `loyalty_id` are included when the item carried them, so the sender can map the error of a row without an email; `field` + `message` describe the failure. (No `request_id` — the engine emits none.) New errors (v1.37.0): `field: "customer"`, "Send at least one of email, external_id or loyalty_id", and `field: "customer"`, "The identifier is held by several customers".

**Idempotency**: two layers, as described in [Idempotency](#idempotency):
- **Layer 1**: `(tenant_id, email)` natural-key UPSERT; a row without an email finds its customer by `external_id`, then `loyalty_id` ([Identity](#customer-identity)).
- **Layer 2**: optional per-item `event_id` for retry deduplication (integer counts).

---

### 5. POST /api/v1/ingest/orders

Batch upload of orders + order items. HPOS-aware payload.

Batch upload of orders + line items. **Order natural key is `(tenant_id, external_order_id)`**; the customer is referenced by `customer_email`, `customer_external_id` or `customer_loyalty_id` (v1.37.0; at least one), and is created when none of them names a customer ([§4 Identity](#customer-identity)).

**URL**: `POST /api/v1/ingest/orders`

**Auth**: `Authorization: Bearer sk_...`

**Rate limit**: 100 req/sec, **1..50 orders per request** (orders + items can be sizable together). The `orders` wrapper must be an array of 1–50 items — a non-array (or empty / >50) `orders` is a `400 validation_failed` (the wrapper is all-or-nothing). Per-**order** validation failures do not fail the batch; they are reported per item in `errors[]` (see the response below).

<a id="history-horizon"></a>
**History horizon** (v1.20.0). Send no order older than `now − config.history.horizon_months` (60 months, [§25](#25-post-apiv1ingesthistoryprogress)). The engine answers such an order with HTTP 200 and does not store it: the order is in `skipped_orders[]` with `reason: "older_than_retention"` (see the response below), not in `errors[]`, no import error is recorded and its `event_id` is not registered. Do not retry it. Live orders are unaffected.

**Request body**:
```json
{
  "orders": [
    {
      "event_id": "c1d2e3f4-a5b6-4c7d-8e9f-a0b1c2d3e4f5",
      "external_order_id": "WC-12345",
      "customer_email": "mari@example.com",
      "ordered_at": "2026-05-15T14:30:00Z",
      "total_amount": 67.50,
      "discount_amount": 5.00,
      "currency": "EUR",
      "status": "completed",
      "smaily_rec_id": "3fa85f64-5717-4562-b3fc-2c963f66afa6",
      "smaily_visitor_token": "vt_8f3k2a9xq4",
      "smaily_rec_ctx": "cart_abandoned",
      "session_id": "wp_sess_abc123",
      "items": [
        {
          "sku": "ACA-DOG-3KG",
          "qty": 1,
          "unit_price": 22.99,
          "line_total": 22.99,
          "discount_amount": 0.00
        },
        {
          "sku": "POC-DENT",
          "qty": 2,
          "unit_price": 22.255,
          "line_total": 44.51,
          "discount_amount": 5.00
        }
      ]
    }
  ]
}
```

**Field reference**:

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `event_id` | UUID v4 string | NO | Per-order transport-level dedup key. See [Idempotency](#idempotency). |
| `external_order_id` | string | YES | Plugin/platform order ID (UNIQUE per tenant — natural key). v1.33.0: starts with the [connection prefix](#connection-prefix) (`c2-1234`). An order of a prefixed key whose id does not start with the prefix is refused in `errors[]` (`field`: `external_order_id`, `connection_prefix_mismatch`). Line `sku`s are references to the store's catalog and are not checked against the connection: a line may name another connection's product. |
| `customer_email` | string | ONE OF (v1.37.0) | At least one of `customer_email`, `customer_external_id`, `customer_loyalty_id`. Engine lowercases on ingest. Before v1.37.0: required. |
| `customer_external_id` | string | ONE OF | (v1.37.0) The store's own customer id of the buyer, as §4 `external_id`, of the calling connection. Leave it out for a guest order. |
| `customer_loyalty_id` | string | ONE OF | (v1.37.0) The buyer's loyalty card number, as §4 `loyalty_id`. Send it only for a customer in §4 group (d). |
| `ordered_at` | ISO 8601 | YES | Order placement timestamp. A UTC offset is accepted and normalised to UTC (v1.24.0). |
| `total_amount` | number | YES | Grand total charged — **gross/tax-inclusive**, incl. shipping, after discounts (see Amount semantics) |
| `discount_amount` | number | NO | Total discount (default 0) |
| `currency` | string (ISO 4217) | NO | Default `EUR`. Stored **as sent** — not strictly ISO-validated. The store's default currency: every amount on the order is in it (v1.36.1, see Amount semantics). |
| `status` | enum | YES | `completed` / `processing` / `cancelled` / `refunded`. **Required** — a missing or out-of-enum `status` is a per-item `errors[]` entry. |
| `smaily_rec_id` | UUID v4 string | NO | Attribution: which recommendation was clicked pre-purchase (from cookie). Stored; consumed by the async attribution cron (see below). **UUID-validated — a malformed value rejects the whole order** (see below). |
| `smaily_visitor_token` | string | NO | Visitor token from the visitor-token cookie: an engine-issued `vt_` token, or a token the store created at checkout (`vs_`, v1.11.0 — [below](#store-created-visitor-token)). Stored; attribution is async. Also binds the token to the order's customer (below). |
| `smaily_rec_ctx` | string | NO | Attribution: context (from the `smaily_rec_ctx` cookie). Never decides *which* recommendation matches. Since v1.9.0 it decides the **channel**: `storefront` with a cookie match = a storefront credit (§15). Forward it on every order that carries `smaily_rec_id`. |
| `website` | string | NO | (v1.21.0) The code of the website the order was placed on (Magento: the website of `order.store_id`). An invalid value is ignored, never rejected; no order is rejected for a missing or unknown website. A later sync of the same order replaces the stored value, as the other order columns (the attribution-field exception does not apply). Sets the customer's website ([§4](#customer-website)). |
| `channel` | enum | NO | (v1.30.0) Where the order was made: `online` or `in_store`. **Missing = `online`**: a plugin that does not send the field needs no change. Any other value (also `null` or `""`) fails per-order validation: the order lands in `errors[]` with `field: "channel"` and is not written. A later sync of the same order replaces the stored value, as the other order columns (the attribution-field exception does not apply): a sync without the field stores `online`. See [Order channel](#order-channel). |
| `session_id` | string | NO | Accept-and-ignore (PRO-1544): stored on the order, but no longer read by the attribution matcher — the browse-event/`session_id` matching step it used to feed was removed in PRO-1524. Kept accepting it so senders don't need a plugin update. |
| `items[]` | array | YES | Order line items |
| `items[].sku` | string | YES | |
| `items[].qty` | integer | YES | Quantity |
| `items[].unit_price` | number | YES | Per-unit price, **gross** (see Amount semantics) |
| `items[].line_total` | number | YES | Line total, **gross**, after line discounts (see Amount semantics) |
| `items[].discount_amount` | number | NO | Line-specific discount |
| `items[].returned_at` | ISO 8601 | NO | When this line came back. See [Return signals](#return-signals). A UTC offset is accepted and normalised to UTC (v1.24.0). |
| `items[].return_reason_standardised` | enum | NO | Why it came back, from the engine's 7-value vocabulary. **An unrecognised value is never rejected** — see [Return signals](#return-signals). |
| `items[].return_reason_raw` | string | NO | The platform's verbatim reason string (Shopify `returnReasonNote` or reason-definition handle, Woo's free-text refund reason). Truncated to 500 chars, never rejected. Diagnostic only. |

**The order's customer** (v1.37.0, [Status](#customer-identity-status)). The order's customer is found and created by the [§4 Identity](#customer-identity) rules, with the order's identifiers as the row. An order that carries none of the three is refused in `errors[]` (`field`: `customer`). The error object gains `customer_external_id?` and `customer_loyalty_id?`.

<a id="return-signals"></a>
**Return signals** (v1.8.0) — all three fields are **optional and nullable**, on the line, not the order:

- **`returned_at`** marks this line as returned. It has been accepted since the first release and is documented here for the first time. It drives returned-item suppression (the same SKU is not recommended back to that customer for 180 days), the fit-anxiety learner, and the "was it kept?" preconditions on several triggers. A *different* SKU (a substitute) always stays recommendable — a return suppresses the item, not the recovery.
- **`return_reason_standardised`** is one of: `size_small`, `size_large`, `not_as_pictured`, `defect`, `wrong_item`, `changed_mind`, `other`. Nothing in the engine consumes it yet; it is stored so the signal accumulates before the rules that need it exist.
- **Known vocabulary divergence (engine-internal, no sender impact).** The fashion sector source document groups return reasons into five families (fit / expectation / quality / damage / remorse) rather than these seven values; a mapping from this enum onto those families will be defined when the fashion return-recovery consumer lands. Senders keep sending the 7-value enum above — nothing on the wire changes.
- **Unrecognised reason values are stored as `other` — never rejected.** A value the engine has not deployed does not fail the item, does not fail the order, and does not produce an `errors[]` entry; the original string is preserved in `return_reason_raw` if the sender did not supply its own. This is deliberate: it means the vocabulary can be widened later with an engine deploy alone, with no plugin release and no coordinated rollout. Senders must therefore **not** validate against a closed copy of this list. (Removing or renaming a value would be breaking, so the list starts narrow.)
- **Do not guess.** Send a standardised value only where the platform's own value maps unambiguously (Shopify's return reasons do; a merchant's free-text RMA note does not). Keyword-guessing free text into `defect` or `size_small` is worse than sending nothing — it feeds invented verdicts into learning. When in doubt: `other` plus the raw string, or omit the reason entirely.
- **`return_reason_raw` is diagnostic only** — never a ranking or gating input, never rendered into an email. Send the merchant/system-side note (Shopify `returnReasonNote`, the definition handle, Woo's refund reason). **Do not send buyer-written free text** (Shopify's `customerNote`): it carries personal data and no analytical value the enum lacks.
- **A fully-refunded order is derived engine-side as all lines returned.** When `status: "refunded"` arrives, every line of that order is stamped returned at the order's `ordered_at` — so **senders need not send `returned_at` for a full refund**. An explicitly sent `returned_at` always wins over the derivation. Senders **SHOULD** still send `returned_at` per line for **partial or line-level returns**, which the order status cannot express (on WooCommerce a partial refund does not even change the order status).
- **A return is whole-line, not per-unit — a partially-refunded quantity stays KEPT.** `returned_at` marks the *line*; there is no per-unit return field. So a line of `qty: 3` with one unit refunded is **not** flagged returned: the customer still owns two of them, and the engine keeps treating that SKU as kept and recommendable. Only send `returned_at` when the line came back in full. This deliberately under-reports returns rather than suppressing a product the customer still has — a wrong suppression costs a real recommendation slot, a missed return costs only a signal the consumers already tolerate as best-effort (above). A `returned_qty` widening is **deferred** until a fashion pilot shows real partial-return volume; nothing on the wire changes until then. (Erkki decision, 2026-08-05, PRO-1597.)
- **Return signals are best-effort.** Smaller stores routinely process refunds off-platform and will send nothing at all here; WooCommerce has no returns concept in core and no structured reason anywhere in its ecosystem. The engine degrades gracefully on NULL — every consumer treats "no return recorded" as "kept", which is the correct default.
- **Forward-only.** No historical backfill of returns is expected or required. Both consumers are windowed (180 days / 365 days), so the signal fully matures within ~6 months of switch-on. Do not read a low return rate in the first months as a real one.
- ⚠️ **Items are fully replaced on order re-ingest** (see below), so a later sync of a returned order that omits these fields **erases the return**. Whoever pushes a return must keep pushing it on every subsequent sync of that order. (The derived full-refund case is self-healing — it is re-derived from `status` on every sync.)

**Amount semantics (tax basis)** (v1.4.0):
- All money fields on this endpoint are **gross amounts — tax-inclusive, in the store's default currency**: what the customer actually paid.
- **One currency per store** (v1.36.1). Every amount — `total_amount`, `discount_amount` and each line's `unit_price`, `line_total` and `discount_amount` — is sent in the store's default currency. A connector whose shop sells in several currencies converts an order placed in another currency with that order's own rate at the time of the order. The engine adds up every amount as the store's currency; it converts nothing.
- `total_amount` = the order's grand total as charged (products + shipping + tax − discounts). This was already every sender's de-facto behavior.
- `items[].line_total` = the line's charged amount **including its share of tax**, after line-level discounts. `items[].unit_price` = the same gross basis ÷ qty. `discount_amount` fields are gross.
- Platform notes: **Shopify** — `taxes_included=true` shops send line prices as-is (already gross); `taxes_included=false` shops add the line's `tax_lines` sum. **WooCommerce** — `$item->get_total() + $item->get_total_tax()` (NOT bare `get_total()`, which is net). **Magento** — `row_total_incl_tax` (current Magento payloads already conform). **PrestaShop** — `total_paid_tax_incl` (order) and `total_price_tax_incl` (line).
- Sender invariant: `Σ items[].line_total + shipping ≈ total_amount` (± rounding). The engine may monitor drift as a data-quality signal; it does not reject on it.
- The engine stores amounts as sent and never recomputes tax. Rows ingested on the wrong basis are corrected by re-syncing the affected orders (re-ingest fully replaces line items — see [Idempotency](#idempotency)).

**Items are fully replaced on update.** Re-ingesting an existing `external_order_id` UPSERTs the order and **fully replaces its line items** (the previous `order_items` are deleted and the new set inserted) — the order is the unit, not the line item. Send the complete item set on every order.

<a id="attribution-fields-on-resync"></a>
**Attribution fields on a later sync** (v1.12.1, PRO-4051). Unlike the items, the order's attribution fields are not cleared by omission. When a later sync of the same `external_order_id` omits `smaily_rec_id`, `smaily_rec_ctx`, `smaily_visitor_token` or `session_id`, the engine keeps the value that an earlier sync stored. A later sync that carries a value replaces the stored value. To keep a stored value, **omit** the field:
- `null` on any of these four fields fails per-order validation: the order lands in `errors[]` and is not written, as for a [malformed `smaily_rec_id`](#rec-id-uuid-validation).
- `""` is a value, not an omission. On `smaily_rec_id` it rejects the order; on `smaily_rec_ctx`, `smaily_visitor_token` and `session_id` it replaces the stored value with an empty string.

A later sync that adds a `smaily_visitor_token` binds it to the order's customer ([below](#store-created-visitor-token)). Purchase credit is computed once per order, by the first attribution run after the order is written (see *Attribution is asynchronous* below): a field that arrives after that run is stored, but it does not change the credit already computed.

**Response 200 OK** (per-order partial success — the D6 contract):
```json
{
  "ok": true,
  "processed": 8,
  "deduplicated": 1,
  "errors": [
    {"index": 4, "external_order_id": "WC-99", "field": "status", "message": "Invalid enum value. Expected 'completed' | 'processing' | 'cancelled' | 'refunded', received 'shipped'"}
  ]
}
```

- `processed` = orders UPSERTed; `deduplicated` = orders whose `event_id` was already seen; `errors` = orders that failed per-item validation, as `{index, external_order_id?, field, message}` (`index` is position in `orders[]`). Each order is validated independently — an invalid order goes to `errors[]` and is not written, while valid orders in the same batch still process. A rejected order's `event_id` is not registered (a corrected retry processes).
- `skipped` and `skipped_orders` (v1.20.0) are present **only** when the batch held an order older than the [history horizon](#history-horizon): `skipped` = the number of such orders; `skipped_orders` = one `{index, external_order_id, reason}` per order, with `reason: "older_than_retention"`. A skipped order is not written and is not an error. When both fields are absent, read `skipped` as 0. Example: `{"ok":true,"processed":49,"deduplicated":0,"errors":[],"skipped":1,"skipped_orders":[{"index":7,"external_order_id":"WC-101","reason":"older_than_retention"}]}`.
- **Invariant:** `processed + deduplicated + skipped + errors.length == total orders`.
- `deduplicated_all: true` is added when every order was deduplicated (pure no-op retry), e.g. `{"ok":true,"processed":0,"deduplicated":1,"errors":[],"deduplicated_all":true}`.
- The response carries **no** `created`/`updated`, no `request_id`, and **no attribution counts** — attribution is computed asynchronously (below).

**Attribution is asynchronous.** The orders ingest route only **stores** the attribution signals (`smaily_rec_id` / `smaily_visitor_token` / `session_id` / `smaily_rec_ctx`) on the order. A separate cron (`process-order-attributions`, every 15 minutes) then computes `rec_attribution` rows via the 4-step matching below — **after** ingest, once browse events and recommendations have settled. Attribution counts are therefore **not** in the ingest response.

Matching steps (run by the cron; PRO-1524, 2026-07-23 — a former 4th-priority
`browse_events`/`session_id` fallback was removed here, see Appendix E):
1. If `smaily_rec_id` is present → look up `recommendations`, verify customer match → `rec_attribution` with `attribution_type` `direct` / `exact_later` / `indirect_*` (by SKU match + time gap).
2. Else if `smaily_visitor_token` is present → `visitor_tokens` → recent recommendations → match.
3. Else → most recent email `click` for this customer with a `recommendations` link, within the match window (default **30 days**; per-tenant override via `tenant_settings.attribution_match_window_days`) → match.
4. No match → `rec_attribution` with `attribution_type='control_purchase'`, `outcome_score=0.0` (a softer `assisted_open` tier may also apply here — see `lib/engine/attribution/match-purchase-to-rec.ts`).

`smaily_rec_ctx` never decides which recommendation matches. Since v1.9.0 it decides the channel of a step-1 (cookie) match: when the order carries `smaily_rec_ctx: "storefront"`, the purchase is credited to the storefront (§15) — no email click time and no email campaign — else to the email. Detailed logic lives in `lib/engine/attribution/`.

<a id="store-created-visitor-token"></a>
**Store-created visitor token** (v1.11.0, PRO-3844). An engine `vt_` token exists only for a shopper who clicked a Smaily email link. So that a **guest buyer** can be recognised on a later visit ([§15](#15-post-apiv1recommendationscustomer)), the store may create a token itself at checkout and send it on this order's existing `smaily_visitor_token` field. There is no new field.

- **Format.** `vs_` followed by exactly 22 characters from `[A-Za-z0-9]`, from a cryptographically secure random source (for example 16 random bytes, base62). The prefix shows in the data that the store created the token.
- **Consent.** Create and send a `vs_` token **only for a shopper who gave marketing consent** at checkout. Without consent, create no token and send none.
- **Cookie.** Store the token in the visitor-token cookie (default name `smaily_rec_uid`, [cookie names](#cookie-names-plugin-side-management)). A cookie the **server sets** (`Set-Cookie` header) is recommended: Safari deletes cookies set by page JavaScript after 7 days. When the shopper already has a visitor-token cookie (an engine `vt_` token from an email link), keep it and send that value — do not replace it with a new token.
- **What the engine does.** When the order is written, the engine binds the token to the order's customer (the `customer_email` customer). An unknown `vs_` token is created for that customer. A token that is already bound to the **same** customer is renewed. A token that is already bound to **another** customer does not move — the [one-customer-per-token rule](#one-customer-per-visitor-token) — and the order is still written. A customer who objected to profiling ([§10](#10-post-apiv1customeremailopt-out)) is not bound.
- **Lifetime** (v1.14.0, PRO-4116; v1.22.0). Every visitor token lives **14 months from its last activity**: its creation, each order that carries it, and each identity merge that carries it ([§7](#store-created-token-at-login)). Every later order or merge that carries the same token for the same customer renews it to 14 months from that order or merge; a token is never shortened. An engine `vt_` token that is never carried on an order or a merge lives 14 months from issue.
- **An invalid value is ignored, never rejected.** A value that starts with `vs_` but does not match the format is stored on the order like any other value and creates no binding; the order is written normally and there is no `errors[]` entry.
- **No credit by itself.** A store-created token names the shopper; it carries no recommendation, so it never makes a purchase an email or storefront credit. Purchase credit still comes from `smaily_rec_id` / `smaily_rec_ctx` and email clicks, as above.
- **Response.** The binding is not reported in the response; the response shape does not change.

<a id="order-channel"></a>
**Order channel** (v1.30.0). `channel: "in_store"` marks an order the customer made in the store's shop, not on its website.

- **Credit.** An in-store order is credited by the same rules as any order ([Attribution is asynchronous](#5-post-apiv1ingestorders)): a recommendation the customer clicked in an email in the match window (default 30 days) before the order. A shop has no cookie, so an in-store order is normally credited through the customer's email click, or it is a `control_purchase`.
- **What the store sees.** The store's console counts an in-store order in the same credited purchases as any order, in one of its three channels, and shows the part made in the store as one line, "of which in store". It is never a fourth channel.
- **Measurement.** The holdout comparison counts every order of the store, in-store orders too, as before.
- **Nothing else reads it.** Recommendations, triggers, return signals and the order counters treat an in-store order like any order.

<a id="second-order-source"></a>
**A second order source** (v1.30.0). A store may send orders from a second system (for example its tills) into the **same** engine store, next to its plugin. The second system:

1. **Uses its own API key**, which a Smaily operator creates for the store. It does not run the setup exchange ([§1](#1-post-apisetupexchange)). Its key is a connection of the store like any other: while it is active, the store is not paused when the plugin disconnects ([§16](#16-post-apiv1storeuninstall)).
2. **Prefixes its order ids** (`external_order_id`), so that no id equals an id of the plugin's orders. The order's natural key is `(store, external_order_id)`: an equal id replaces the other system's order. (v1.33.0) It reads `config.connection.prefix` from the ping ([§2](#2-get-apiv1ingestping)): when its key has a [connection prefix](#connection-prefix), it starts every order id with it (`c4-1234`); when the prefix is `""` (a key created before the engine assigns prefixes), it keeps its own id prefix, for example `POS-1234`.
3. **Sends only orders with a customer email or a loyalty number** (v1.37.0: `customer_email` or `customer_loyalty_id`). An order with neither, an anonymous sale, cannot be sent. Send `customer_loyalty_id` only for a customer who joined the loyalty programme with the agreement of §4 group (d), and send `customer_email` too when the till knows it.
4. **Uses the store's canonical SKUs**: the `sku` values the plugin sends in its catalog ([§3](#3-post-apiv1ingestcatalog)) — the platform's canonical id (for example `woo-<id>`), never the merchant's own SKU field. The engine knows a product only from the catalog; a line with a SKU that is not in it names no product the engine can recommend, and a store with a SKU-identity policy rejects an order whose SKU lacks the store's prefix. With connection prefixes (v1.33.0) the store's SKUs carry the shop's prefix (`c2-woo-101`); copy them from the catalog as they are.
5. **Sends `channel: "in_store"` on every order**, also on every later sync of the same order. A sync without it stores `online`.
6. **Sends no catalog, no catalog list and no history progress**: no call to §3, §3b, §3c or [§25](#25-post-apiv1ingesthistoryprogress). The plugin owns the catalog and the history import.
7. **Sends customer rows only with fields it owns** ([§4](#4-post-apiv1ingestcustomers)). A sent value replaces the stored one; an omitted field keeps it. Do not send `external_id`, `customer_external_id` or `website`: they are the website's customer id and website, which the store's pages use ([§15](#15-post-apiv1recommendationscustomer)). A customer row is optional — an order creates its customer from `customer_email` or `customer_loyalty_id`. A §4 row of the till names its customer by `email` or `loyalty_id`.
8. **Sends no attribution fields** (`smaily_rec_id`, `smaily_visitor_token`, `smaily_rec_ctx`, `session_id`): a shop has no cookie.

All other §5 rules apply unchanged: 1–50 orders per request, the history horizon, `event_id`, full replacement of the lines.

<a id="rec-id-uuid-validation"></a>
**`smaily_rec_id` is UUID-validated, and a bad value costs the order — not just the field.** The value is a `recommendations.rec_id`, so the route types it as a UUID (`z.string().uuid()`). A present-but-malformed value (a truncated cookie, a `rec_abc123`-style placeholder, an empty string) fails per-order validation: that order lands in `errors[]` with `field: "smaily_rec_id"` and is **not written** — the order's revenue is lost to the engine, not merely its attribution. This is the standard per-order rejection path described above: the rest of the batch still processes, the rejected order's `event_id` is not registered, and a corrected retry writes it normally. **Sender rule**: omit the field entirely when there is no cookie or the cookie value is not a well-formed UUID. Omitted is always safe — the order then attributes through the visitor-token or email-click mechanism, or as `control_purchase`. Do not send `""` or `null` ([attribution fields on a later sync](#attribution-fields-on-resync)).

**Idempotency**: two layers, as described in [Idempotency](#idempotency):
- **Layer 1**: `(tenant_id, external_order_id)` natural-key UPSERT (items are fully replaced on update).
- **Layer 2**: optional per-order `event_id` for retry deduplication (integer counts).

---

### 6. POST /api/v1/ingest/browse

Browse events batch. The highest-volume endpoint.

**URL**: `POST /api/v1/ingest/browse`

**Auth**: `Authorization: Bearer sk_...`

**Rate limit**: 500 req/sec (higher than other endpoints). A request carries 1–1000 events; send 100 per request (recommended, `config.batch_size_max`)

**Event types** (the full `event_type` enum — exactly these 9; any other value → a per-item `errors[{field: event_type}]`):
- `product_view` — customer opened a product page
- `category_view` — customer opened a category page
- `search` — customer searched
- `cart_add` — customer added to cart
- `cart_remove` — customer removed from cart
- `wishlist_add` — customer added to wishlist (if the platform supports it)
- `wishlist_remove` — customer removed from wishlist
- `checkout_start` — customer began checkout
- `checkout_complete` — checkout completed (order created) — **in addition to the orders endpoint**

> `checkout_start` / `checkout_complete` are currently **accept + store only** — persisted as ordinary browse events; no checkout-specific logic (abandonment detection, checkout-driven recommendations) is implemented yet.

**Request body**:
```json
{
  "events": [
    {
      "event_id": "7d8f3a2b-4e1c-4d8a-9b2f-7e3d1a6c8b9e",
      "session_id": "wp_sess_abc123",
      "event_type": "product_view",
      "sku": "ACA-DOG-3KG",
      "category_path": "food/dry",
      "dwell_seconds": 45,
      "event_ts": "2026-05-19T10:15:23Z",
      "source": "plugin_woo",
      
      "customer_email": "mari@example.com",
      "smaily_visitor_token": "vt_8f3k2a9xq4",
      "smaily_rec_id": "3fa85f64-5717-4562-b3fc-2c963f66afa6",
      "smaily_ctx": "cart_abandoned",
      "external_id": "67"
    }
  ]
}
```

**Field reference**:

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `event_id` | UUID v4 string | YES | Plugin-generated, transport-level dedup key. Required for browse (no natural key). |
| `session_id` | string | YES | Plugin manages the session cookie (`smaily_anon_sid`) |
| `event_type` | enum | YES | See event types list |
| `sku` | string | NO | SHOULD: send it for `product_view`, `cart_add`, `cart_remove`. An event without it is stored, not rejected (v1.24.0). v1.33.0: carries the [connection prefix](#connection-prefix), as in §3; a prefixed key's event whose `sku` does not start with the prefix is refused in `errors[]` (`field`: `sku`). |
| `category_path` | string | NO | SHOULD: send it for `category_view`. An event without it is stored, not rejected (v1.24.0). |
| `search_query` | string | NO | SHOULD: send it for `search`. An event without it is stored, not rejected (v1.24.0). |
| `dwell_seconds` | integer | NO | Time on page (for `product_view`) |
| `event_ts` | ISO 8601 | YES | Event occurrence timestamp. A UTC offset is accepted and normalised to UTC (v1.24.0). |
| `source` | string | NO | Defaults to `web` if omitted. Constant: `web`, `plugin_woo`, `plugin_shopify`, `plugin_magento`, `make`, `custom`. The engine stores `source` as an opaque label (not enum-validated); senders must use their listed constant so per-source analytics stay clean. |
| `customer_email` | string | NO | Identity hint (if user is logged in). **Deprecated for client-originated senders — see below.** |
| `smaily_visitor_token` | string | NO | Identity hint (from cookie) |
| `smaily_rec_id` | UUID v4 string | NO | **Deprecated, accept-and-ignore as of v1.7.0 — see below.** Accepted on the wire; no longer persisted or consulted. Still **UUID-validated** when present — a malformed value rejects that event. Prefer omitting it. |
| `smaily_ctx` | string | NO | **Deprecated, accept-and-ignore as of v1.7.0 — see below.** Accepted on the wire; no longer persisted or consulted. |
| `external_id` | string | NO | Platform user_id |

> **Deprecated for client-originated senders (2026-07-21 decision, PRO-1500): `customer_email` as a browse-event identity hint.** No legitimate client-side producer for this field exists — a storefront beacon has no verified email of its own to send, and a value handed to client-side JS is trivially spoofable. The supported identity path for a logged-in shopper is the visitor-token cookie (`smaily_visitor_token`, resolved server-side against `visitor_tokens`) plus the explicit [`POST /api/v1/identity/merge`](#7-post-apiv1identitymerge) call on login ([§7](#7-post-apiv1identitymerge)) — not a client-echoed email. **Server-side senders** (a Make-flow-style integration running on the merchant's own server, which already holds a verified email — typically `source: "make"`) **may continue sending `customer_email` on browse events during the grace period.** This release documents the deprecation only: per this contract's additive-MINOR discipline (nothing existing changes shape or behavior on a MINOR), the engine still accepts and resolves `customer_email` from every sender exactly as in the table above — no accept-and-ignore code change ships in v1.6.0. A future contract change will move client-originated `customer_email` to accept-and-ignore semantics (accepted on the wire, no longer consulted by the identity-resolution steps below); that is not yet implemented and is tracked separately.

> **Deprecated, accept-and-ignore effective this release (2026-07-23 decision, PRO-1524 / PRO-1465): `smaily_rec_id` and `smaily_ctx` as browse-event attribution hints.** Both are client-originated — read from the `smaily_rec_id` / `smaily_rec_ctx` cookies the plugin sets from a personalized product-link's `smaily_rec` / `smaily_ctx` [URL parameters](#url-parameters-on-campaign-links) — and, like `customer_email` above, spoofable client-side with no server-side verification. **Unlike `customer_email`, there is no grace period for a legitimate server-side sender to preserve**: rec-link attribution runs on the order-level cookie→order path (`smaily_rec_id` / `smaily_rec_ctx` on [`POST /api/v1/ingest/orders`](#5-post-apiv1ingestorders), §5) and identity resolution on the visitor-token path; the browse-event echo of these two fields only ever fed the 4th-priority (lowest) fallback in the order-attribution matching (`browse_events` row with a `smaily_rec_id` link within the match window), which had never actually matched a purchase in production. **Effective this release, the engine accepts both fields on the wire without error but no longer persists or consults them** — sending them is a harmless no-op, not a rejection, so no sender needs to change anything before their own next release. Server-side detail: both `browse_events.smaily_rec_id` and `browse_events.smaily_ctx` are dropped from the schema entirely (migrations `0080`/`0081`) — the 4th-priority fallback itself was removed from `lib/engine/attribution/match-purchase-to-rec.ts` in the same change (grep-verified zero remaining readers). §5's matching-steps list now reflects the resulting 3-mechanism ladder.

**Identity resolution flow** (engine-side):

For each event, the engine resolves `customer_id` as follows:
1. If `smaily_visitor_token` is present → look up `visitor_tokens` → resolve customer_id
2. Else if `customer_email` is present → look up `customers` by email → resolve customer_id. The match ignores letter case: the engine lower-cases the address as it does on §4 and §5 ([ID formats](#base-context), v1.37.3)
3. Else if `external_id` is present → look up `customers` by external_id → resolve customer_id
4. Otherwise → INSERT browse_event with `customer_id = NULL` (anonymous)

**Retroactive binding**: when `customer_id` is resolved (steps 1–3), the engine UPDATEs all earlier `browse_events` with the same `session_id` where `customer_id IS NULL`. The customer gets full session history even if their first click was anonymous. When the event also carries `smaily_visitor_token`, the engine does the same for earlier anonymous events with the same token (cross-session).

<a name="one-customer-per-visitor-token"></a>
**One customer per visitor token** (v1.8.2, PRO-3649): a link can set the `smaily_vt` cookie, so the token on a device says nothing about who uses that device next. Once a visitor token is bound to a customer, the engine never binds that token's browsing — earlier or later — to a different customer; the first binding wins, with no age limit. A token is bound when the engine issued it for a customer (`visitor_tokens`) or when earlier browse events carrying it already belong to a customer. A token that is not bound yet binds exactly as described above. When the token belongs to someone else, the event itself still resolves by `customer_email` / `external_id` (steps 2–3) and its session still binds; only the token-based retroactive binding is skipped. The response shape does not change (`retroactive_bound` simply excludes the skipped rows). Senders change nothing.

**Profiling opt-out (Art 21) — engine-side enforcement at ingest:** if the resolved customer has opted out ([§10](#10-post-apiv1customeremailopt-out)), the engine does **not** bind the event on any resolution path (visitor token, email, external_id); the event is stored **anonymous** (`customer_id = NULL`) and excluded from retroactive binding. Enforcement is engine-side because the visitor token is engine-issued — a sender cannot know which customer it maps to, so the token path cannot be filtered client-side.

**Sender-side anonymous mode (recommended, complementary):** when the shopper has not granted profiling consent, the beacon should omit the identity hints (`customer_email`, `external_id`, `smaily_visitor_token`) and still send the event with `session_id` + `event_id` (data minimization; anonymous events still feed popularity/co-view signals). Sender omission is a courtesy layer; the engine-side gate is the guarantee.

**Response 200 OK**:
```json
{
  "ok": true,
  "processed": 23,
  "deduplicated": 0,
  "errors": [],
  "with_customer_match": 18,
  "anonymous": 5,
  "retroactive_bound": 3,
  "duplicates_skipped": 0
}
```

- `processed` = events INSERTed (`= with_customer_match + anonymous`).
- `deduplicated` = events whose `event_id` was already in `ingest_event_log`. `duplicates_skipped` is a **backward-compatible alias** of the same count (both fields are always present).
- `with_customer_match` / `anonymous` / `retroactive_bound` = informational sub-counts of `processed`.
- `errors` = events that failed per-item validation (see partial success below).
- **Invariant:** `processed + deduplicated + errors.length == total events`.

**Per-item partial success (D6).** Each event is validated **independently**: an invalid event goes to `errors[]` as `{index, field, message}` (no natural key — browse events aren't natural-key identifiable) and is not INSERTed; valid events in the same batch are still processed. Because browse has **no Layer-1 natural-key fallback**, a **missing `event_id` is a per-item error** (not a silent no-dedup insert). Example — one invalid `event_type`, one missing `event_id`:
```json
{
  "ok": true,
  "processed": 1,
  "deduplicated": 0,
  "errors": [
    {"index": 1, "field": "event_type", "message": "Invalid enum value..."},
    {"index": 2, "field": "event_id", "message": "Required"}
  ],
  "with_customer_match": 0,
  "anonymous": 1,
  "retroactive_bound": 0,
  "duplicates_skipped": 0
}
```
The **wrapper stays all-or-nothing**: a non-array / empty / >1000 `events` → `400 validation_failed`.

**Response 200 OK (deduplicated retry, all events)**:
```json
{
  "ok": true,
  "processed": 0,
  "deduplicated": 5,
  "errors": [],
  "with_customer_match": 0,
  "anonymous": 0,
  "retroactive_bound": 0,
  "duplicates_skipped": 5,
  "deduplicated_all": true
}
```

Returned when every event in the request was already processed (matching `event_id` already in `ingest_event_log`). `deduplicated` is the integer count of skipped events (and `duplicates_skipped` is a backward-compatible alias of the same count). Because browse has no Layer-1 fallback, per-item `event_id` is what prevents a retry from duplicating events — each event deduplicates independently (a 5-event retry yields `deduplicated: 5`, not a single whole-request hit).

**Idempotency**: `event_id` is **required** for browse (unlike other ingest endpoints where it's optional). Browse events have no natural-key UPSERT to fall back on — the same customer may legitimately view the same SKU repeatedly. The `event_id` is the only protection against retry duplicates. Storage: `(tenant_id, event_id)` in `ingest_event_log`, 90-day permanent retention.

**Browse events are NOT semantically idempotent** — the same customer may view the same SKU three times in a day, producing three legitimate events. The `event_id` layer protects against transport-level retries (network errors, queue replays), not against legitimate repeated activity.

---

### 6b. POST /api/v1/ingest/outcomes

(v1.32.0) Outcome events from a store's booking system: a customer booked, cancelled, did not come, or came. A completed, paid visit is **not** an outcome event: it is an order (§5), one per visit, `status: completed`, with the services performed and any products as lines. A deposit, a prepaid booking, a voucher or a no-show is never sent as an order.

**URL**: `POST /api/v1/ingest/outcomes`

**Auth**: `Authorization: Bearer sk_...`

**Request**

```json
{
  "events": [
    {
      "event_id": "0f5e2a8c-3b1d-4c7e-9a2f-6d8b1e4c5a70",
      "customer_email": "jane@example.com",
      "type": "booked",
      "subject_id": "bk-48213",
      "sku": "svc-haircut",
      "value": 35.00,
      "currency": "EUR",
      "occurred_at": "2026-11-13T09:12:00Z",
      "scheduled_for": "2026-11-20T14:00:00Z",
      "source": "booking"
    }
  ]
}
```

1–100 events per request. The wrapper is validated as a whole (`400 validation_failed`); each event is validated on its own, as browse (§6).

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `event_id` | UUID | YES | Transport dedup, as §6: the same `event_id` again within 90 days is counted in `deduplicated` and not written. |
| `customer_email` | string | one of the two | Matched in any letter case. |
| `external_id` | string | one of the two | The store's customer id (§4). Used when no email matches. |
| `type` | string | YES | `booked`, `cancelled`, `no_show` or `attended`. A sector may define its own `x_<pack>_<name>` type. **Any other value is stored as `other` with the value kept, and is never rejected**, so a new type needs no sender change. A new base type is a MINOR contract change. |
| `subject_id` | string | YES for `booked`, `cancelled`, `no_show` | The source's booking id. A later `cancelled`, `no_show` or `attended` with the same `subject_id` (and `source`) closes the `booked`. Optional for `attended` (a walk-in). |
| `sku` | string | NO | The service, as in the catalog (§3). |
| `value`, `currency` | number, ISO 4217 | NO | The booked price. **Never revenue**: revenue comes only from orders. |
| `occurred_at` | ISO 8601 | YES | When it happened. A UTC offset is accepted and stored in UTC. |
| `scheduled_for` | ISO 8601 | YES for `booked` | The appointment time. |
| `source` | string | NO | A label for the sending system (`booking`). Part of the natural key. |

No free text, note, treatment reason or practitioner field exists: the engine stores none.

**Natural key.** One stored event per (store, `source`, `subject_id`, `type`). A re-sent `booked` for the same booking replaces the stored one (a moved appointment is a new `booked` event with the same `subject_id`). An event without `subject_id` is stored as sent.

**Customer.** The customer must exist (§4 or §5); an outcome event never creates one. An unknown customer is an item error. A customer who objected to profiling (§10): the event is not stored and is counted in `skipped`.

**Response `200`**

```json
{ "ok": true, "processed": 1, "deduplicated": 0, "skipped": 0, "errors": [] }
```

`errors[]`: `{index, field, message}` per refused event — `field: "customer"` for an unknown customer, else the field that failed validation (`scheduled_for` for a `booked` without it, `subject_id`, …). A refused event's `event_id` is not registered, so a corrected retry is processed.

**What the engine does with them.**

- In a sector that reads bookings (salons), a customer with a booking whose appointment time plus 2 days has not passed, and that no `cancelled`, `no_show` or `attended` has closed, gets no recommendations: the contact's recommendation fields are emptied at the next run. The next run after the booking ends gives them again. A `cancelled` or `no_show` also makes the customer due for a new invitation to book at once.
- The holdout reading counts a customer with a completed visit order or an `attended` event as a visit (the store's console, "visit rate").
- Nothing learns from the events.

**Retention.** 14 months from `occurred_at`, as browse and email events (§8 `data_retention_policy.outcome_events`).

**Rate limit.** 100 requests per second per store, as the other ingest endpoints.

---

### 6c. POST /api/v1/ingest/stock-alerts

(v1.35.0, INT-282, Erkki's decisions 2026-11-20) A shopper asks on a product page to be told when an out-of-stock product is back in stock, or cancels that request. The connector's server sends the request here. The engine stores it and sends the alert with the store's back-in-stock email ([§11](#11-get-apiv1automationscatalog) `back_in_stock`) when the product comes back in stock.

<a id="stock-alerts-status"></a>
**Status** (2026-11-20). The engine side is built and switched on (2026-11-20): the endpoint takes requests and the endpoint map carries the `ingest_stock_alerts` key. A connector still shows the button only while [§12](#12-get-apiv1automationsconfig) says the store's `back_in_stock` email is `live` (rule 1 under [What each connector builds](#stock-alerts-connector)), so a store whose back-in-stock email is not live shows no button. A connector treats `404` as "not available" and shows no button; the engine answers `404` again only if it is switched off. Two parts are later work and not in this version: the service (transactional) channel (route (a) under [Which account sends the alert](#stock-alerts-routing)) and a guest address that is not on the store's list (version C, under [Who may ask](#stock-alerts-who)).

**When to show the button.** Show the "Notify me" button only when all of these hold:

- the product, or the selected variant, is out of stock and cannot be ordered (no backorders);
- [§12](#12-get-apiv1automationsconfig) `setup[]` has an item with `trigger_key: "back_in_stock"`, `setup_state: "live"` and `notice: null`;
- the shopper may ask, by the rules under [Who may ask](#stock-alerts-who).

In every other case show nothing. With `setup_state` `off`, `set_up`, `test` or `stopped`, or with a `notice`, nobody would get the alert yet, so the button would make a promise that nobody keeps. Read §12 on the server and cache the answer for at most 15 minutes. Do not ask §12 on each page view.

**URL**: `POST /api/v1/ingest/stock-alerts`

**Auth**: `Authorization: Bearer sk_...` — server to server only. The browser never calls the engine: the connector's own route receives the button press and relays it, as for browse events ([§6](#6-post-apiv1ingestbrowse)).

**Endpoint map key**: `ingest_stock_alerts` ([§1](#1-post-apisetupexchange)). The engine returns the key once the endpoint is live. A connection set up before then has no key and uses the fallback path constant `/api/v1/ingest/stock-alerts`.

**Rate limit**: 100 requests per second per store ([Rate limiting](#rate-limiting)). The per-store guest limit below applies in addition.

**Request**

```json
{
  "requests": [
    {
      "event_id": "4c1a7e2b-9d3f-4b8a-a6e1-2f5c8d0b7e93",
      "action": "request",
      "requester": "logged_in",
      "customer_email": "mari@example.com",
      "external_id": "67",
      "sku": "c2-woo-101",
      "requested_at": "2026-11-20T09:12:00Z",
      "marketing_consent": true,
      "source": "product_page"
    },
    {
      "event_id": "9b2d5f10-3e7a-4c61-8f0d-6a1e4b7c2d58",
      "action": "request",
      "requester": "guest",
      "customer_email": "jaan@example.com",
      "sku": "c2-woo-101",
      "requested_at": "2026-11-20T09:14:00Z",
      "source": "product_page"
    }
  ]
}
```

1–100 items per request. The wrapper is validated as a whole (`400 validation_failed`). Each item is validated on its own, as [§6b](#6b-post-apiv1ingestoutcomes).

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `event_id` | UUID v4 string | YES | Transport dedup, as [Idempotency](#idempotency) layer 2: the same `event_id` again within 90 days is counted in `deduplicated` and not written. |
| `action` | `"request"` \| `"cancel"` | YES | `request`: the shopper asks to be told. `cancel`: the shopper no longer wants the alert. Any other value is an item error (`field: action`). A `cancel` needs `requester: "logged_in"`: a `cancel` with `requester: "guest"` is an item error (`field: requester`), so a typed address can never cancel another person's request. |
| `requester` | `"logged_in"` \| `"guest"` | YES | `logged_in`: the connector took the shopper's identity from the store's session. `guest`: the shopper was not logged in and typed the email address on the product page. Any other value is an item error (`field: requester`). |
| `customer_email` | string | `logged_in`: one of the two; `guest`: YES | Matched in any letter case, as [§4](#4-post-apiv1ingestcustomers). For `guest`, the address the shopper typed, trimmed; the engine matches by this email only. |
| `external_id` | string | `logged_in`: one of the two; `guest`: never | The store's customer id, the `external_id` of [§4](#4-post-apiv1ingestcustomers). Used when no email matches. In a Per Website store, the id the engine holds for any website of the store. Send it for a logged-in shopper. A `guest` item with `external_id` is an item error (`field: external_id`). |
| `sku` | string (max 72) | YES | The product the shopper asked about: the variant, exactly as the connector sends it in [§3](#3-post-apiv1ingestcatalog), with the [connection prefix](#connection-prefix). A key with a prefix may name only its own products: another `sku` is an item error (`field: sku`, `connection_prefix_mismatch`). A `sku` the engine's catalog does not hold is an item error (`field: sku`, "unknown product"). |
| `requested_at` | ISO 8601 | YES for `request` | When the shopper pressed the button. A UTC offset is accepted and stored in UTC. |
| `cancelled_at` | ISO 8601 | YES for `cancel` | When the shopper cancelled. |
| `marketing_consent` | boolean | YES for a `logged_in` `request`; never for `guest` | Whether the shopper had given the store marketing email consent at the moment of the request, **as the store records it** (for example a newsletter subscription or the checkout opt-in). The engine stores it as the store's statement. It never grants a send: the send rules and [Which account sends the alert](#stock-alerts-routing) decide. A `guest` item with this field is an item error (`field: marketing_consent`): for a guest, the subscribed Smaily contact is the consent. |
| `source` | string | NO | Where the shopper asked: `product_page`, `account` (the store's account page), `import` (requests the connector held before it was connected, or a platform's own stock-alert list). Another value is stored as sent. Not part of the natural key. |

No free text, note or reason field exists: the engine stores none.

> **Consent field.** [§4](#4-post-apiv1ingestcustomers) says the engine stores no consent. `marketing_consent` is the one exception, and only on this endpoint: it is the store's record of a logged-in shopper's consent at the moment of the request, kept with the request as the store's proof. The engine does not copy it to the customer and does not read it anywhere else.

**Natural key.** One stored request per (store, customer, `sku`), whoever made it. The engine keeps the latest action by its time (`requested_at` or `cancelled_at`):

- A `request` for a product the customer has no request for creates one.
- A `request` again replaces the stored time, requester, consent and source. It reopens a cancelled request, and it reopens a request whose alert was already sent (the product went out of stock again).
- A `cancel` closes the request. A `cancel` for a product with no stored request changes nothing and is counted in `processed`.
- An action older than the stored one (a queue that sends out of order) changes nothing and is counted in `processed`.

<a id="stock-alerts-who"></a>
**Who may ask.**

- **A logged-in shopper** whom the store has sent with §4 and who has given the store marketing email consent. The connector takes the email and the customer id from the store's session, never from the browser.
- **A guest** who types an email address on the product page. The engine stores the request only when the address matches an existing customer whose Smaily contact is subscribed at that moment: the contact is in Smaily, is not unsubscribed, and never complained. Such a person already gave the store marketing consent. For any other address — no customer, a customer without a Smaily contact, an unsubscribed contact, a contact that complained — the engine stores nothing and answers `not_subscribed` for the item (below).
- **A logged-in shopper without marketing consent** sees no button. The connector may show the store's newsletter signup instead.

A typed address that is not on the store's list is a later version (version C): the engine will first send one confirmation email that asks only about this alert, with no newsletter offer, and the request will count only once the person confirms. Version C needs the service channel.

**Adult-wellness store.** In a store on the `adult_wellness` sector pack the engine stores no request, from a logged-in shopper or a guest. Each `request` item is counted in `skipped` with reason `not_offered`, and nothing is written. The connector needs no pack logic: it shows the button by the rules above, and it shows a guest the same neutral message as for every other outcome.

**Customer.** A request never creates a customer.

- `logged_in`: the customer must exist ([§4](#4-post-apiv1ingestcustomers) or [§5](#5-post-apiv1ingestorders)). An unknown customer is an item error (`field: customer`). For a shopper the engine does not know yet, send the customer with §4 first, when the shopper is in the §4 scope, and then the request.
- `guest`: an address that matches no subscribed customer is not an error. It is counted in `skipped` with reason `not_subscribed`.
- A request from a customer who objected to profiling ([§10](#10-post-apiv1customeremailopt-out)) is stored and the alert is sent: the shopper asked, and the request is not profiling.

**Engine limits for guests.** The engine skips a `guest` `request` with reason `limit` when the customer already has too many open requests that `guest` items made, or when the store has received too many `guest` requests in the last hour. The limits (2026-11-20): at most 10 open requests that `guest` items made per customer, and at most 500 `guest` requests per store per hour. A `logged_in` request has no such limit. The connector has its own limits on the shopper's side (rule 4 below).

**Response `200`**

```json
{
  "ok": true, "processed": 1, "deduplicated": 0, "skipped": 1,
  "skipped_items": [ { "index": 1, "reason": "not_subscribed" } ],
  "errors": []
}
```

`skipped_items[]`: `{index, reason}` per item that the engine accepted and did not store. `reason` is `not_subscribed` (a `guest` address that matches no subscribed customer), `limit` (a `guest` request over the engine's limits), `not_offered` (any `request` in a store on the adult-wellness pack) or (v1.37.0) `no_email` (a `logged_in` request of a customer without an email: the alert is an email, so the engine stores no request it cannot send). The engine gives one reason for every unmatched address: it never says whether the address belongs to a customer, has a Smaily contact, unsubscribed or complained. A skipped item's `event_id` is registered, so a retry of the same item is deduplicated. The engine keeps no copy of the typed address: not in a table, not in a log.

`errors[]`: `{index, field, message}` per refused item — `field: "customer"` for an unknown `logged_in` customer, `field: "sku"` for an unknown product or a `connection_prefix_mismatch`, else the field that failed validation. A refused item's `event_id` is not registered, so a corrected retry is processed.

**Invariant:** `processed + deduplicated + skipped + errors.length == total items`, and `skipped == skipped_items.length`.

> **The answer stays on the connector's server.** `skipped_items` tells the connector what the engine did. The connector never passes it to the browser. To a guest, the connector shows one neutral message for every outcome, and it answers the browser before the engine sees the item (rule 4 below). The endpoint therefore shows the typing person nothing about whether an address is a customer or subscribed.

<a id="stock-alerts-routing"></a>
**Which account sends the alert.** A requested alert is a service message, not direct marketing: the shopper asked for it, and it is one email about one product.

| Route | When | Account | Who gets it |
|---|---|---|---|
| (a) | A service (transactional) account is connected, and the shopper asked | Service channel, separate from the marketing list | Everyone who asked, also without marketing consent or after leaving the list. A guest whose address is not on the list only after the confirmation email (version C). **Later work, not in this version.** |
| (b) | No service account, and the shopper asked | Marketing account | Subscribed contacts only. **This version.** The same rule holds for a connector's own alert when the store has no engine connection (rule 10 below). |
| (c) | The engine inferred the interest (bought, viewed, wishlist; no request) | Marketing account | Marketing consent only, as today. An inferred alert is marketing. |
| (a) + (c) | The same customer and product qualify for both | Service channel | One email, sent by route (a). |

**What the engine does with a request.**

- **When.** At the product's next out-of-stock → in-stock change that the catalog reports ([§3](#3-post-apiv1ingestcatalog), [§3c](#3c-post-apiv1ingestcatalogmanifest)). A request made while the product is in stock is stored and waits for the next such change.
- **How.** With the store's back-in-stock email (§11 `back_in_stock`), the same Smaily workflow and the same `rec_bis_*` fields as the engine's own back-in-stock alert. The email names the requested product. In this version the alert goes through the store's marketing account (route (b)).
- **Once.** Once per customer and product: the engine marks the request done when it sends the alert. A new `request` after that opens it again. A guest who types the same address again, or another person who types it, adds no second alert: the natural key holds one request per customer and product.
- **Before the engine's own alert.** A customer who asked and who also bought or viewed the product gets one email, sent as the alert they asked for.
- **Rules that do not apply to a request:** the pause between emails (`cooldown_days`) and the spacing rule (`spacing`: 3 days after another engine email, 24 hours after a newsletter). The shopper asked for this product, and the alert loses value with delay.
- **Rules that always apply** in this version, to a `logged_in` and a `guest` request alike, checked again at the send:
  - the customer has a Smaily contact, is subscribed, has never complained and did not unsubscribe in the last 30 days (`suppression`);
  - the product is in stock, can be recommended, and is sold on the customer's website;
  - the sector pack's never-promote gates (for example a regulated or a safety category);
  - the store's switches: test mode, the daily cap and the ramp (`ramp`), and the Smaily workflow is active.
- **Rules the shopper overrides.** The pack's preference gates (species, life stage, fit and size) and "already owns it" or "recently returned it" do not apply.
- **Daily cap and ramp.** A request counts toward them. An alert held back by the daily cap or the ramp stays open for 24 hours and is sent on the first run with room. After 24 hours the request stays open and waits for the next restock.
- **Bought it meanwhile.** A customer who bought the product after the request and before the send gets no alert, and the request is done.
- **Measurement group.** A customer in the store's holdout group gets the alert too. The alert goes to both groups alike, so it counts the same in both and does not move the holdout comparison. A purchase after the alert is not credited to the engine. The store's console shows it on its own line, "requested by the shopper".
- **Biocides.** The engine adds no sentence to the alert. A store that sells biocides puts this sentence in its back-in-stock email template: "Use biocides safely. Always read the label and product information before use." / „Kasutage biotsiide ohutult. Enne kasutamist lugege alati etiketti ja tooteteavet.“
- **Recommendations.** A request does not change the customer's recommendations, segment or any other engine output. It is used only for the alert.
- **Email not live.** While §12 does not say `live`, the engine stores requests and sends nothing. A restock in that time does not close a request.

**Retention.** A request that is not done or cancelled closes 90 days after `requested_at`. A closed request (done, cancelled or expired) is deleted 30 days after it closed. §8 `data_retention_policy.stock_alert_requests` states the period.

<a id="stock-alerts-connector"></a>
**What each connector builds.**

1. **Show only when live.** Show the button only on an out-of-stock product or variant that cannot be ordered, and only while §12 `setup[]` `back_in_stock` is `setup_state: "live"` with `notice: null`. Read §12 on the server, cache it for at most 15 minutes, and hide the button when the engine answers anything else, an error or a timeout. Show nothing when §6c answers `404`.
2. **Who may ask.**
   - **Logged in.** A shopper the connector sends with §4 and who has given the store marketing email consent: one button, no email field, `requester: "logged_in"`. Never trust an email or a customer id sent by the browser for a logged-in shopper: take them from the server session. A logged-in shopper without marketing consent sees no button; the connector may show the store's newsletter signup instead.
   - **Guest.** A shopper who is not logged in sees the button with one email field. The connector sends the typed address, trimmed, as `customer_email` with `requester: "guest"`, and no `external_id` and no `marketing_consent`. The engine decides whether the address belongs to a subscribed customer.
3. **Consent.** For a logged-in shopper, send `marketing_consent` as the store records it at the moment of the request (newsletter or checkout opt-in), never inferred. For a guest, send no consent field and show no consent checkbox. The store owns the wording near the button; the connector offers editable default text in ET and EN. A cookie-banner choice is not marketing email consent.
4. **Server relay, limits and the neutral answer.** The browser posts to the connector's own route. The route needs no engine key in the browser. The server sends §6c with the store's API key.
   - **Limits.** The route limits guest requests per IP and per typed address, and logged-in requests per session. It has a hidden honeypot field; a filled honeypot is dropped silently.
   - **Neutral answer to a guest.** The route answers a guest at once, after it puts the item in its queue and before the engine sees it, with the same answer for every outcome — stored, `not_subscribed`, `limit`, `not_offered`, over the connector's own limit, honeypot, validation failure of the address, engine error. The browser gets the same status code, body and text in each case, and the answer never waits for the engine. The message always offers the store's newsletter signup (rule 9).
   - **Engine answer.** The engine's `skipped_items[].reason` stays on the connector's server. The connector counts it in its logs (counts only) and never shows it to the browser.
   - A logged-in shopper may see their own real state ("You will be notified"), because it is their own account. After `not_offered` the connector shows no "You will be notified" and keeps no copy.
   - **No pack logic.** The connector does not check the store's sector pack; it treats `not_offered` as any other answer.
5. **Queue and `event_id`.** Every item carries a new UUID v4 `event_id`, kept in the connector's queue, so a retry is deduplicated. Send cancels through the same queue, in order.
6. **Connection prefix.** `sku` is the §3 key with `config.connection.prefix` in front (v1.33.0). Never strip or build a prefix by hand.
7. **Cancel.** Only a logged-in shopper can cancel. They see "You will be notified" on the product page with a cancel action, and the list of their open requests where the platform has an account page. A cancel sends `action: "cancel"` with `requester: "logged_in"`. A guest has no cancel action.
8. **Own copy.** The connector keeps a logged-in shopper's open requests (customer, `sku`, time, consent, state) to show and cancel them. The copy is personal data: it is in the platform's privacy export and erasure, and it is deleted by the same retention as the engine's. The connector keeps no copy of a guest's request: the typed address stays only in the queue item until the engine has answered, and the connector then deletes the item, whatever the answer. The connector never builds a list of typed addresses.
9. **Shopper text** (the store may edit it).
   - Button: "Notify me when it's back" / „Teata, kui toode on tagasi“.
   - Logged in, after the request: "We'll email you once when it's back in stock." / „Saadame sulle ühe e-kirja, kui toode on jälle laos.“
   - Guest field label: "Your email address" / „Sinu e-posti aadress“.
   - Guest, after every submit: "If this address is on our email list, we'll email you once when it's back in stock. Not on our list yet? Subscribe to our newsletter." / „Kui see aadress on meie e-posti listis, saadame sulle ühe e-kirja, kui toode on jälle laos. Pole veel meie listis? Liitu meie uudiskirjaga.“ The last sentence links to the store's newsletter signup.
10. **Not connected to the engine.** When the store has no engine connection, the connector runs its own logic: a marketing email to subscribed contacts only, through the store's own Smaily automation (route (b)). A separate automation on a service Smaily account (route (a)) is later work. When the store connects the engine, the connector sends its open requests once to §6c (`source: "import"`) and stops its own alerts, so a shopper never gets two. Without the engine, a guest request follows the same rule: the connector serves only an address that its own Smaily list holds as subscribed, and shows the same neutral answer.
11. **No logs of identity.** Logs carry counts and error classes, never an email, a typed address, a customer id with a `sku`, or a request body.
12. **Biocides.** The connector's store guide tells the store to put the biocide sentence (above) in its back-in-stock email template. Neither the engine nor the connector adds it to the email.

**Not in this version.**

- A request reaches the engine only through this endpoint, not as a browse event (§6) or an outcome event (§6b).
- No endpoint lists a shopper's requests. A connector that shows a logged-in shopper their open requests keeps its own copy (rule 8).
- A guest's typed address that is not on the store's list (version C, later work).
- A guest cannot cancel. A guest's request ends when the alert is sent, after 90 days, or when the person unsubscribes from the store's list. A request that a guest made does not show in the shopper's account list.
- The service channel (route (a), later work). The alert goes only through the store's marketing workflow.
- No cancel link in the alert email: it is one email, and the request closes when it is sent. A logged-in shopper cancels in the store. Through the marketing account the email carries Smaily's list unsubscribe link, as every marketing email does.
- A request names one variant. A request for "any variant of this product" is not supported.
- No request is stored in an adult-wellness store (`not_offered`).

---

### 7. POST /api/v1/identity/merge

Anonymous visitor → known customer manual merge. The plugin calls this when a customer logs in and we have cookies tied to an anonymous session that we now want to bind to the customer.

**URL**: `POST /api/v1/identity/merge`

**Auth**: `Authorization: Bearer sk_...`

**Rate limit**: 100 req/sec

**Use case**:
1. Mari arrives at the store via a `?smaily_vt=vt_8f3k2a9xq4` link → plugin sets the cookie, starts an anonymous session
2. Mari browses a few pages; the plugin sends browse events with `smaily_visitor_token` — the engine resolves customer_id (Mari) → events are linked to Mari
3. **However, when** the plugin sees Mari is **now logged in** (`is_user_logged_in()` returns true) — but `customer_email` wasn't previously known — the plugin calls `identity/merge` to explicitly preserve the **session-anon-history → known-customer** mapping.

**Request body**:
```json
{
  "anon_session_id": "anon_sess_uuid_v4_from_cookie",
  "smaily_visitor_token": "vt_8f3k2a9xq4",
  "customer_email": "mari@example.com",
  "customer_external_id": "67",
  "merge_ts": "2026-05-19T10:15:23Z",
  "merge_reason": "user_logged_in"
}
```

**Field reference**:

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `anon_session_id` | UUID | NO | Plugin-side anon-session cookie (`smaily_anon_sid`) |
| `smaily_visitor_token` | string | NO | The visitor token from the visitor-token cookie (default name `smaily_rec_uid`): an engine `vt_` token from an email link, or a `vs_` token the store created at checkout ([§5](#store-created-visitor-token)) or at this login ([below](#store-created-token-at-login)). Binds the token to the merge's customer (below). |
| `customer_email` | string | ONE OF (v1.37.0) | At least one of `customer_email` and `customer_external_id`. Before v1.37.0: required. |
| `customer_external_id` | string | ONE OF (v1.37.0) | The store's own customer id, as §4 `external_id`, of the calling connection. (v1.37.0) Finds the customer when `customer_email` is absent or finds nobody. Before v1.37.0 it was accepted and not read. |
| `merge_ts` | ISO 8601 | NO | The time of the login or checkout in the store (v1.24.0: optional, as the engine already treats it). When sent, it must be a valid ISO 8601 timestamp (a UTC offset is accepted), else the merge answers `400 validation_failed`. The engine does not use the value: token lifetimes count from when the engine receives the merge ([below](#store-created-token-at-login)). |
| `merge_reason` | enum | NO | `user_logged_in`, `email_provided_at_checkout`, `manual_admin` |

At least **one** of `anon_session_id` or `smaily_visitor_token` must be present (otherwise there's nothing to merge).

**Response 200 OK**:
```json
{
  "ok": true,
  "customer_id": "550e8400-...",
  "merged": {
    "browse_events_updated": 12,
    "visitor_tokens_bound": 1,
    "session_history_days": 22
  }
}
```

`browse_events_updated` = anonymous events bound to customer_id on this call (already-bound rows are excluded by the `customer_id IS NULL` filter, so a repeat merge reports 0, not a separate already-bound count).
`session_history_days` = how many days the bound events reach back (gives a sense of how much history the customer recovered).

**Response 404 Not Found**:
```json
{
  "error": "customer_not_found",
  "message": "No customer found. Send it via POST /api/v1/ingest/customers first."
}
```

**Which customer** (v1.37.0, [Status](#customer-identity-status)). The merge finds the customer with `customer_email`; when the email is absent or finds nobody, the customer that `customer_external_id` names. An id that several customers hold names nobody. The merge never creates a customer: `404 customer_not_found` when neither finds one, and the "Retry after 404" rule applies unchanged. A customer without an email is merged like any other: send it with §4 first (group c), then merge with `customer_external_id`. (The message no longer repeats the email once the switch-on is announced.)

The engine matches `customer_email` without regard to letter case (v1.22.0), as the customers and orders endpoints do.

**Retry after 404** (v1.23.0, INT-195). A merge that answers `404 customer_not_found` may be retried **once**, after the connector has sent the customer with [§4](#4-post-apiv1ingestcustomers) and §4 has answered `200` for that customer. This covers a merge of a just-registered customer that arrives before the customer row. Do not retry a `404` more than once, and do not retry it before the customer is sent.

**Idempotency**: same merge twice = no-op (events already bound; the second call's `browse_events_updated` reports 0).

<a id="store-created-token-at-login"></a>
**Store-created token at login** (v1.22.0, INT-194). A shopper who logs in but never buys and never clicks a Smaily email link has no visitor token, so after logout the store cannot ask for their recommendations ([§15](#15-post-apiv1recommendationscustomer)). The store may create a token at login and send it in this merge, on the existing `smaily_visitor_token` field. There is no new field.

- **Format.** The same as at checkout ([§5](#store-created-visitor-token)): `vs_` followed by exactly 22 characters from `[A-Za-z0-9]`, from a cryptographically secure random source.
- **Consent.** Create and send a `vs_` token **only for a shopper who has given marketing consent** in the store — at this login or earlier, and not withdrawn. Without consent, create no token and send none. The engine cannot see the consent; the store is responsible for it.
- **Cookie.** Store the token in the visitor-token cookie, set by the server, as at checkout. When the shopper already has a visitor-token cookie, keep it and send that value — do not replace it with a new token.
- **When to call.** Call the merge at each login of a shopper who has given marketing consent, with the visitor-token cookie value. Each merge renews the shopper's own token (below). At least one of `anon_session_id` and `smaily_visitor_token` is still required.
- **Send the customer first** (v1.23.0, INT-195). At that login, send the shopper with [§4](#4-post-apiv1ingestcustomers) before the merge, also when the shopper never bought: a shopper who logs in with marketing consent is in the §4 scope (group c). The merge finds only a customer the engine already has.
- **What the engine does.** The engine binds the token to the merge's customer (the `customer_email` customer), with the same rules as an order ([§5](#store-created-visitor-token)):
  - An unknown `vs_` token is created for that customer, valid for 14 months from the merge.
  - A token (`vs_` or `vt_`) that is already bound to the **same** customer is renewed to 14 months from the merge. A token is never shortened.
  - A token that is already bound to **another** customer does not move — the [one-customer-per-token rule](#one-customer-per-visitor-token).
  - An unknown `vt_` token, and a value that starts with `vs_` but does not match the format, create nothing. The merge is not rejected.
  - A customer who objected to profiling ([§10](#10-post-apiv1customeremailopt-out)) is not bound (the whole merge is a no-op for that customer, as before).
- **The 14 months count from when the engine receives the merge**, not from `merge_ts`.
- **No credit by itself.** A store-created token names the shopper; it carries no recommendation, so it never makes a purchase an email or storefront credit.
- **Response.** The shape does not change. `visitor_tokens_bound` is `1` when the token is bound to the merge's customer after the call (created, renewed, or already bound), else `0`.

After such a merge, a §15 request with the token answers that customer's recommendations, with the §15 rules (a holdout customer, a customer who objected to profiling and a Smaily-unsubscribed customer get the empty answer).

**One customer per visitor token** (v1.8.2, PRO-3649 — same rule as [§6](#one-customer-per-visitor-token)): if `smaily_visitor_token` is already bound to a different customer, the merge binds nothing by the token — no browse events move and the `visitor_tokens` row keeps its customer. The `anon_session_id` part of the same call binds as before. The response is still `200` with the same shape; the token part simply contributes `0` to `browse_events_updated` and `visitor_tokens_bound`. The same customer merging their own token renews it, and a `vs_` token that is not bound yet is created for the merge's customer ([above](#store-created-token-at-login)). Senders change nothing and should not retry.

---

### 8. GET /api/v1/customer/{email}/export

> **Deprecated** (v1.37.0). Use [§8b](#8b-post-apiv1gdprexport): it finds a customer by any identifier and keeps the email out of the URL. This endpoint keeps working unchanged; no removal date is set. It finds only a customer with an email.

GDPR data export. Returns all engine-held data for the customer.

**URL**: `GET /api/v1/customer/{email}/export`

**Auth**: `Authorization: Bearer sk_...`

**Rate limit**: 10 req/60 seconds per tenant (privacy-relevant endpoint)

**URL parameters**:
- `{email}` — URL-encoded email address

**Query parameters**:
- `format` — optional, `json` (default) or `ndjson` (for large datasets)
- `since` — optional, ISO 8601 — filter events from this timestamp forward

> **Consent is not exported.** The engine does not store consent (see §4) — Smaily owns it. The export contains **no `consent` object**; a reader must not assume consent state is recoverable from this endpoint. Identity is **email-only** (no `smaily_contact_id`, dropped in W4).

**Response 200 OK** (`format=json`) — the example below is the **real deployed body** (curl-verified). `customer`, `orders`, and `order_items` are full table rows; the event arrays (`browse_events`, `email_events`, `recommendations`, `visitor_tokens`, `outcome_events`) are returned as `[]` when empty and otherwise carry the full rows of the respective table:
```json
{
  "export_metadata": {
    "exported_at": "2026-06-04T09:43:37.540Z",
    "tenant_id": "550e8400-...",
    "customer_email": "mari@example.com",
    "customer_id": "660f9500-...",
    "data_retention_policy": {
      "browse_events": "14 months",
      "email_events": "14 months",
      "recommendations": "730 days",
      "outcome_events": "14 months from the event",
      "orders": "60 months from the order date; an order still linked to a purchase-attribution record is kept as long as that record",
      "replaced_recommendations": "180 days after the replacement; one still linked to a click or purchase record is kept as long as that record, at most 730 days",
      "decision_log": "30 days",
      "visitor_tokens": "14 months from the token's last activity (its creation, or the latest order or login that carried it)",
      "rec_attribution": "730 days",
      "customer_engagement_history": "730 days",
      "trigger_candidates": "30 days after the engine acted on the signal, or 90 days after detection if it never acted; one still linked to an issued recommendation is kept as long as that recommendation",
      "edge_weights_log": "90 days",
      "ingest_event_log": "90 days",
      "customers": "indefinite: kept as long as the merchant uses the service, or until deleted on request",
      "catalog": "indefinite: kept as long as the merchant uses the service, or until deleted on request"
    },
    "data_retention_purpose": {
      "browse_events": "comparison with the same month last year (seasonal purchases), plus two months of margin",
      "email_events": "comparison with the same month last year (seasonal purchases), plus two months of margin",
      "recommendations": "two-year reporting and purchase look-back",
      "outcome_events": "comparison with the same month last year (seasonal visits), plus two months of margin",
      "orders": "learning buying patterns and timing reminders; purchases older than five years change the recommendations of very few customers. The store keeps its own accounting records itself",
      "replaced_recommendations": "crediting a later click or purchase to the email that showed the product, and not repeating products too soon",
      "decision_log": "explaining why a recommendation was chosen (support and error tracing)",
      "visitor_tokens": "recognising a returning shopper in the store (storefront recommendations, crediting a purchase) across a year of repeat purchases, plus two months of margin",
      "rec_attribution": "two-year reporting and purchase look-back",
      "customer_engagement_history": "two-year reporting and purchase look-back",
      "trigger_candidates": "acting on the signal in the next recommendations; a signal the engine never acted on no longer describes the customer",
      "edge_weights_log": "checking and undoing a wrong change to a rule weight",
      "ingest_event_log": "recognising data the store plugin sends twice, so that it is stored once",
      "customers": "providing the service",
      "catalog": "providing the service"
    }
  },
  "customer": {
    "customer_id": "660f9500-...",
    "tenant_id": "550e8400-...",
    "email": "mari@example.com",
    "first_seen_at": "2026-01-15T10:30:00Z",
    "last_purchase_at": "2026-05-15T14:30:00.000Z",
    "last_email_open_at": null,
    "last_email_click_at": null,
    "last_session_at": null,
    "rfm_recency": null,
    "rfm_frequency": null,
    "rfm_monetary": null,
    "segment": null,
    "segment_confidence": null,
    "engagement_state": null,
    "engagement_state_since": null,
    "engagement_score": null,
    "engagement_trajectory": null,
    "loyalty_signals": {},
    "discount_sensitivity": "0.50",
    "preferred_send_window": null,
    "exploration_credits": 0,
    "exploration_credits_at": null,
    "cold_start_tier": 0,
    "inferred_species": null,
    "inferred_attributes": {},
    "custom_fields": {},
    "first_name": "Mari",
    "opted_out": false,
    "opted_out_at": null,
    "external_id": null,
    "country": "EE",
    "last_name": "Tamm",
    "language": "et",
    "phone": null
  },
  "orders": [
    {
      "order_id": "82f231e1-...",
      "tenant_id": "550e8400-...",
      "customer_id": "660f9500-...",
      "external_order_id": "WC-12345",
      "ordered_at": "2026-05-15T14:30:00.000Z",
      "total_amount": "67.50",
      "discount_amount": "0.00",
      "currency": "EUR",
      "status": "completed",
      "smaily_rec_id": null,
      "smaily_visitor_token": null,
      "session_id": null,
      "smaily_rec_ctx": null
    }
  ],
  "order_items": [
    {
      "item_id": 36857,
      "order_id": "82f231e1-...",
      "tenant_id": "550e8400-...",
      "sku": "ACA-DOG-3KG",
      "qty": 1,
      "unit_price": "67.50",
      "discount_amount": "0.00",
      "line_total": "67.50",
      "returned_at": null,
      "source_rec_id": null
    }
  ],
  "browse_events": [],
  "email_events": [],
  "recommendations": [],
  "visitor_tokens": [],
  "outcome_events": []
}
```

> **`outcome_events`** (v1.32.0) holds the shopper's stored outcome events (§6b), full rows, `[]` when empty. Absent before v1.32.0.

> **`stock_alert_requests`** (v1.35.0) holds the shopper's stored back-in-stock requests (§6c), full rows, `[]` when empty. `data_retention_policy` and `data_retention_purpose` gain the key `stock_alert_requests`: "until the alert is sent, the shopper cancels it, or 90 days pass; then 30 days" and "sending the one alert the shopper asked for, and keeping the store's record of the request". Present since the engine side of §6c was built (2026-11-20, §6c [Status](#stock-alerts-status)).

> **`customer.price_group`** (v1.36.0) is the customer's price group ([§4](#customer-price-group)), `null` when none, with `price_group_changed_at`; both are columns of the `customer` object, which the export returns whole.

> **`data_retention_policy`** (v1.13.0, PRO-4108) lists every kind of data the engine's privacy policy (§4 "How long we keep data") lists, with the period after which the engine's nightly cleanup deletes it. Each value is a human-readable string — show it, do not parse it. `recommendations` is the period for an issued recommendation that was not replaced by a newer one; `replaced_recommendations` is the period for a replaced one. `orders` are deleted 60 months after the order date (v1.19.1, INT-185). `customers` and `catalog` are never deleted automatically while the store uses the service; their values start with `indefinite`. When the merchant closes the store's Smaily account, all of the store's data is deleted; removing the plugin only pauses the store ([§16](#16-post-apiv1storeuninstall)). Keys are only added, never renamed or removed, within contract 1.x.

> **`data_retention_purpose`** (v1.14.0, PRO-4116) has the same keys as `data_retention_policy` and says why each period is as long as it is. Each value is a human-readable string — show it, do not parse it. The three tiers: behavioural signals (`browse_events` for identified and anonymous visitors, `email_events`, and since v1.32.0 `outcome_events`) are kept **14 months from the event**; visitor tokens **14 months from their last activity**; outcomes (`recommendations`, `rec_attribution`, `customer_engagement_history`) **730 days**; orders **60 months from the order date** (v1.19.1); master data (`customers`, `catalog`) while the store uses the service.

> **Note**: `order_items` is a **top-level** array (not nested under `orders`); join on `order_id`. The export does **not** include a `rec_attribution` array (the engine's export omits attribution rows) — if the plugin needs attribution data for a subject-access request, request it separately; it is not part of this endpoint's payload today.

**Response 404 Not Found** if the customer doesn't exist.

**Response 200 OK with empty data** (customer exists but has no data yet):
```json
{
  "export_metadata": { },
  "customer": { },
  "orders": [],
  "order_items": [],
  "browse_events": [],
  "email_events": [],
  "recommendations": [],
  "visitor_tokens": [],
  "outcome_events": []
}
```

**Idempotency**: read-only; all exports are identical (same data state).

> **`identifiers`** (v1.37.0) holds the customer's store customer ids, loyalty numbers and phone number (international form) as `{kind, scope, value, first_seen_at}` — `kind` is `store_id`, `loyalty_id` or `phone`; `scope` is the website code of a Per Website store's id, else `""`. `[]` when none. `export_metadata.identifier_kind` names the identifier the request used (`email` here).

**Audit log**: every export is logged to the `gdpr_audit_log` table — tenant_id, customer_email, action=`'export'`, performed_at, source (`'plugin'` or `'admin_ui'`).

---

### 9. DELETE /api/v1/customer/{email}

> **Deprecated** (v1.37.0). Use [§9b](#9b-post-apiv1gdprdelete): it finds a customer by any identifier and keeps the email out of the URL. This endpoint keeps working unchanged; no removal date is set. It finds only a customer with an email.

GDPR full data deletion.

**URL**: `DELETE /api/v1/customer/{email}`

**Auth**: `Authorization: Bearer sk_...`

**Rate limit**: 10 req/60 seconds per tenant

**URL parameters**:
- `{email}` — URL-encoded email address

**Request body** (optional confirmation):
```json
{
  "confirm": true,
  "reason": "user_request"
}
```

`reason` may be: `user_request`, `admin_action`, `legal_obligation`, `account_closure`.

**Response 200 OK**:
```json
{
  "ok": true,
  "deleted": true,
  "customer_email": "mari@example.com",
  "records_removed": {
    "customer": 1,
    "orders": 5,
    "order_items": 18,
    "browse_events": 247,
    "email_events": 89,
    "outcome_events": 6,
    "recommendations": 145,
    "rec_attribution": 67,
    "visitor_tokens": 3,
    "trigger_candidates": 4
  },
  "audit_log_id": "audit_uuid_...",
  "deleted_at": "2026-05-19T10:15:23Z"
}
```

`records_removed.outcome_events` (v1.32.0): the shopper's outcome events (§6b), deleted with the rest.

`records_removed.stock_alert_requests` (v1.35.0): the shopper's back-in-stock requests (§6c), deleted with the rest. Present since the engine side of §6c was built (2026-11-20).

The customer's price group (v1.36.0, [§4](#customer-price-group)) is a column of the customer row and goes with it; no separate count.

`records_removed.identifiers` (v1.37.0): the customer's store customer ids, loyalty numbers and phone number, deleted with the customer. An id another customer also held stays that customer's.

`audit_log_id` references the `gdpr_audit_log` row that records the deletion fact (not its content) — **required for GDPR compliance as proof**.

**What persists after DELETE**:
- The `gdpr_audit_log` row (date + action + a one-way hash of the identifier and of the email; no content, no readable address)
- Aggregated metrics in `lift_metrics_daily` (anonymized; contains no email/customer_id)

**What is deleted**:
- All tables referencing customer_id (ON DELETE CASCADE)
- `visitor_tokens` (so future email clicks won't re-identify Mari)

**Response 404 Not Found** if the customer doesn't exist.

**Idempotency**: same DELETE twice = the second call returns 404 (customer already deleted). The plugin should treat 404 as a successful operation.

---

### 10. POST /api/v1/customer/{email}/opt-out

> **Deprecated** (v1.37.0). Use [§10b](#10b-post-apiv1gdpropt-out): it finds a customer by any identifier and keeps the email out of the URL. This endpoint keeps working unchanged; no removal date is set. It finds only a customer with an email. §10b is preferred because a §10 path with the email reaches the hosting platform's request log (v1.37.3).

GDPR opt-out: data is retained, but the customer is excluded from future recommendations.

**URL**: `POST /api/v1/customer/{email}/opt-out`

**Auth**: `Authorization: Bearer sk_...`

**Rate limit**: 10 req/60 seconds per tenant, one limit for every GDPR request (§8–§10, §8b–§10b) (v1.37.1)

**Use case**: the customer clicked an "Exclude me from the recommendation system" link in a contact form. The plugin calls this endpoint. The engine flags the customer `opted_out=true` — every future `issue-daily-recommendations` cron run skips this customer.

**URL parameters**:
- `{email}` — URL-encoded email

**Request body**:
```json
{
  "opt_out": true,
  "reason": "user_preference",
  "opted_out_at": "2026-05-19T10:15:23Z"
}
```

**Reverse** (opt back in):
```json
{
  "opt_out": false,
  "reason": "user_preference"
}
```

**Response 200 OK**:
```json
{
  "ok": true,
  "customer_email": "mari@example.com",
  "opt_out_status": true,
  "previous_status": false,
  "effective_at": "2026-05-19T10:15:23Z",
  "next_recommendations_cron": "2026-05-20T05:00:00Z"
}
```

`next_recommendations_cron` tells when the next cron run will skip the customer (useful for audit).

**Response 404 Not Found** if the customer doesn't exist.

**Idempotency**: same opt-out twice = second call returns `previous_status: true, opt_out_status: true` (no-op but successful).

**Audit log**: logged to `gdpr_audit_log` (action=`'opt_out'` or `'opt_in'`).

---

### 8b. POST /api/v1/gdpr/export

(v1.37.0) GDPR data export by any identifier. Returns the same body as [§8](#8-get-apiv1customeremailexport).

**URL**: `POST /api/v1/gdpr/export`

**Auth**: `Authorization: Bearer sk_...`

**Rate limit**: 10 req/60 seconds per tenant, one limit for every GDPR request (§8–§10, §8b–§10b) (v1.37.1).

**Request body**:
```json
{
  "customer": { "loyalty_id": "2001004417" },
  "format": "json",
  "since": null
}
```

`format` and `since` as §8.

<a id="gdpr-customer-identifier"></a>
**The customer object** (shared by §8b, §9b, §10b). Exactly one of:

| Key | Matching |
|---|---|
| `email` | lower case, as §4 |
| `external_id` | the store's customer id of the calling connection, as §4. Optional `website` beside it in a Per Website store: that website's account; without it, any website. |
| `loyalty_id` | the loyalty card number, store-wide, exact after trimming |
| `phone` | read in the store's country when national, and compared in international form |

A customer object with no key, or with two identifiers, is `400 validation_failed` (`field`: `customer`). Send one identifier: when two point at two customers, the store chooses, not the engine. **Status**: `email` and `external_id` work now; `loyalty_id` and `phone` only after the switch-on ([Status](#customer-identity-status)) — until then they are ignored like any unknown key.

**Responses**:
- `200 OK` — the §8 body. `customer.email` and `export_metadata.customer_email` are `null` for a customer without an email; `export_metadata.identifier_kind` names the key the request used.
- `404 customer_not_found` — no customer holds the identifier.
- `409 identifier_ambiguous` — several customers hold it (a phone number a household shares, or an id or card that two customers hold). The body: `{"error": "identifier_ambiguous", "customers": 2}`. The engine acts on nobody; ask the shopper for another identifier (their email, account or card).

**Audit log**: every request that finds its customer is logged to `gdpr_audit_log` (action `export`). A request by email stores the email, as §8; a request by any other identifier stores its kind and a one-way hash of it, never the value. A request that finds no customer (404) or several (409) writes no audit row (v1.37.3).

---

### 9b. POST /api/v1/gdpr/delete

(v1.37.0) GDPR full data deletion by any identifier. Deletes what [§9](#9-delete-apiv1customeremail) deletes.

**URL**: `POST /api/v1/gdpr/delete`

**Auth**: `Authorization: Bearer sk_...`

**Rate limit**: 10 req/60 seconds per tenant, one limit for every GDPR request (§8–§10, §8b–§10b) (v1.37.1).

**Request body**:
```json
{
  "customer": { "external_id": "4021" },
  "confirm": true,
  "reason": "user_request"
}
```

The [customer object](#gdpr-customer-identifier), `confirm` and `reason` as §9.

**Response 200 OK**: the §9 body; `customer_email` is `null` for a customer without an email; `records_removed.identifiers` counts the deleted identifiers. `404 customer_not_found` and `409 identifier_ambiguous` as §8b. Idempotency as §9: a second request answers `404`; treat it as success.

**Audit log**: as §8b, action `delete`.

---

### 10b. POST /api/v1/gdpr/opt-out

(v1.37.0) GDPR opt-out (objection to profiling) by any identifier. Does what [§10](#10-post-apiv1customeremailopt-out) does.

**URL**: `POST /api/v1/gdpr/opt-out`

**Auth**: `Authorization: Bearer sk_...`

**Rate limit**: 10 req/60 seconds per tenant, one limit for every GDPR request (§8–§10, §8b–§10b) (v1.37.1).

**Request body**:
```json
{
  "customer": { "phone": "+37255512345" },
  "opt_out": true,
  "reason": "user_preference",
  "opted_out_at": "2026-11-23T10:15:23Z"
}
```

The [customer object](#gdpr-customer-identifier); `opt_out`, `reason`, `opted_out_at` as §10. **Response 200 OK**: the §10 body; `customer_email` is `null` for a customer without an email. `404` and `409 identifier_ambiguous` as §8b.

**Audit log**: as §8b, action `opt_out` or `opt_in`. A request that finds no customer (404) or several (409) writes no audit row (v1.37.3).

---

### 11. GET /api/v1/automations/catalog

**Automated emails** (added v1.1.0; setup fields added v1.15.0): the catalogue lists the engine's own automated emails for this store — emails whose audience and moment the engine decides. The engine enrols an eligible contact into the email's Smaily workflow. A plugin's own emails (welcome, abandoned cart, first order, follow-up) and the transactional order emails are **not** in this catalogue: the plugin decides when they are sent, with its own settings (v1.17.0). Their design is made in the engine too: see §22 and §23.

The plugin's role is **configuration only**: it renders this list, opens the setup page for an email (§17), shows the state the engine returns (§12), saves the store's choices (§13), and passes on the store's test-send request (§19) and go-live switch (§20). The setup page edits subject, preheader and design; the plugin does not. Execution of a catalogue email never goes through the plugin. **Fail-closed rule**: an email the merchant has not enabled never sends; the plugin must never send `enabled=true` without an explicit merchant action. Real sends start only through the go-live action (§20), after the merchant confirms it; `test_mode: false` in §13 never starts them.

Returns the automated emails available **for this store**. The list is filtered by the tenant's sector (`tenants.industry`) — e.g. `life_stage` is served only to `pet` tenants. **Render the list dynamically**: a new email appears with an engine deploy and must not require a plugin release. Do not hardcode keys, settings, rules or a fixed count.

**URL**: `GET /api/v1/automations/catalog`

**Query parameters**: none. A query parameter is ignored. (v1.15.0 published `include=engine_less`; it was never live and leaves in v1.17.0.)

**Auth**: `Authorization: Bearer sk_...` (the same tenant API key as ingest — no separate credential)

**Rate limit**: 100 req/sec (the `rate_limit_other` default, same as ingest)

**Response 200 OK**:
```json
{
  "triggers": [
    {
      "key": "replenish_due",
      "name_et": "Taastäitumine",
      "name_en": "Replenishment due",
      "description_et": "Käivitub, kui kliendi korduvtoode hakkab ennustuse järgi otsa saama (85% isiklikust ostuintervallist täis).",
      "description_en": "Fires when a customer's recurring product is predicted to run out (85% of their personal purchase interval reached).",
      "recipe_et": "Ehita Smailys \"form submitted\" trigeriga automatsioon. Kiri: \"{{rec_rep_name}} saab otsa\" + toote pilt/hind/link väljadelt rec_rep_sku/rec_rep_name/rec_rep_price/rec_rep_image_url/rec_rep_link_path ja päevad otsasaamiseni väljalt rec_rep_days (0 = otsas või kohe otsas), soovi korral soovitusslotid. Need väljad lisatakse kontaktile ainult SELLE kirja saatmise hetkel (mitte öisel sünkil) — soovitusslot 1 ega rec_replenish_sku ei pruugi olla sama toode. Mootor enrollib kontakti õigel päeval.",
      "recipe_en": "Build a Smaily automation with a \"form submitted\" trigger. Email: \"{{rec_rep_name}} is running out\" + the product picture/price/link from rec_rep_sku/rec_rep_name/rec_rep_price/rec_rep_image_url/rec_rep_link_path and the days until it runs out from rec_rep_days (0 = out or about to run out), optionally followed by the recommendation slots. These fields are added to the contact only at the moment THIS email fires (not the nightly sync) — recommendation slot 1 and rec_replenish_sku may be a different product. The engine enrols the contact on the right day.",
      "engine_backed": true,
      "started_by": "engine",
      "go_live": "store",
      "editable_settings": [
        { "key": "subject", "type": "text", "min_length": 1, "max_length": 150, "required": true, "edited_in": "setup_page" },
        { "key": "preheader", "type": "text", "min_length": 0, "max_length": 150, "required": false, "edited_in": "setup_page" },
        { "key": "cooldown_days", "type": "integer", "min": 1, "max": 365, "default": 30, "unit": "days", "required": true, "edited_in": "plugin_or_setup_page" },
        { "key": "daily_cap", "type": "integer", "min": 1, "max": 100000, "nullable": true, "default": 10, "unit": "emails_per_day", "required": true, "edited_in": "plugin_or_setup_page" },
        { "key": "test_emails", "type": "email_list", "max_items": 50, "required": false, "edited_in": "plugin_or_setup_page" }
      ],
      "engine_rules": [
        { "key": "comparison_group", "label_et": "…", "label_en": "25% of customers get no recommendation emails, so the engine can measure the extra revenue.", "params": { "holdout_percent": 25 } },
        { "key": "suppression", "label_et": "…", "label_en": "No email to a customer who ever complained, unsubscribed in the last 30 days, or bought the product after it was picked.", "params": { "unsub_days": 30 } },
        { "key": "spacing", "label_et": "…", "label_en": "At most one engine email per customer in 3 days, and none within 24 hours of a newsletter.", "params": { "min_gap_days": 3, "newsletter_quiet_hours": 24 } },
        { "key": "automatic_stop", "label_et": "…", "label_en": "Real sends stop after 1 complaint, or when at least 2 recipients and more than 1% unsubscribe over at least 50 sends in 7 days; an unsubscribe from a customer's first email from the store does not count. A Smaily operator reviews the stop before real sends can start again.", "params": { "complaints": 1, "optout_rate": 0.01, "optout_min_sends": 50, "optout_min_count": 2, "window_days": 7 } },
        { "key": "overdue_limit", "label_et": "…", "label_en": "No reminder when the product is more than twice its usual interval overdue.", "params": { "overdue_multiple": 2 } },
        { "key": "real_send_switch", "label_et": "…", "label_en": "Real sends start when you switch them on. If your sender domain is not verified in Smaily yet, they start by themselves once it is.", "params": {} },
        { "key": "ramp", "label_et": "…", "label_en": "From the first real email after you switch real sends on: at most 10 emails a day for 7 days, then 25 a day for 7 days, then 50 a day for 14 days, then your daily cap.", "params": { "steps": [ { "per_day": 10, "days": 7 }, { "per_day": 25, "days": 7 }, { "per_day": 50, "days": 14 } ] } },
        { "key": "discount", "label_et": "…", "label_en": "A discount is shown only when a Smaily operator has switched discounts on for this store.", "params": { "discounts_offered": false } }
      ]
    }
  ],
  "language_modes": ["single", "per_language"],
  "docs": "https://intelligence.smaily.com/docs/en/smaily-templates"
}
```

> **`back_in_stock` and shopper requests** (v1.35.0): since §6c was built (2026-11-20), the `back_in_stock` description also says that the email notifies a customer who asked for it on the product page ([§6c](#6c-post-apiv1ingeststock-alerts)), once, as soon as the product is back. EN: "Also notifies a customer who asked for it on the product page (contract §6c), once, as soon as the product is back." ET: "Teavitab ka klienti, kes soovis seda tootelehel (leping §6c), ühe korra, kohe kui toode on tagasi." The text is engine copy, not a contract value.

> **`back_in_stock` link path** (v1.40.3, INT-375): the `back_in_stock` recipe names `rec_bis_link_path`, the link without the domain, next to the full link `rec_bis_link_url`. The engine adds both fields at the moment the email fires. A template that links as `https://<store>/{{rec_bis_link_path}}` lets Smaily track the click, as for the recommendation slots. The recipe text is engine copy, not a contract value.

**Field reference** (per `triggers[]` item):

| Field | Type | Notes |
|-------|------|-------|
| `key` | string | Stable machine key — the natural key for config rows (§12/§13). |
| `name_et` / `name_en` | string | Localized display name. |
| `description_et` / `description_en` | string | Localized merchant-facing description (when the trigger fires). |
| `recipe_et` / `recipe_en` | string | Localized recipe for the merchant: what the Smaily automation must contain. (`recipe_en` added v1.2.0 — against an older engine the key is absent; treat it as optional and fall back to `recipe_et`.) |

**Top-level fields**:

| Field | Type | Notes |
|-------|------|-------|
| `triggers` | array | Sector-filtered trigger list (may grow/shrink per deploy — render dynamically). |
| `language_modes` | array of strings | The closed set of valid `language_mode` values for §13. Currently `["single", "per_language"]`. |
| `docs` | string (URL) | Help page ("Smaily templates and fields") for the merchant. **This field is stable** — the plugin should link to the URL from the response rather than hardcoding it. |

**New field reference** (per `triggers[]` item, v1.15.0):

| Field | Type | Notes |
| --- | --- | --- |
| `engine_backed` | boolean | Always `true` (v1.17.0): the engine decides audience and moment for every catalogue email. A plugin may ignore the field. |
| `started_by` | `"engine"` | Always `"engine"` (v1.17.0): the engine starts each send. A plugin may ignore the field. An unknown value: do not render the entry. |
| `go_live` | `"store"` \| `"operator"` | Who switches real sends on. `store`: the store switches them with the go-live action (§20), unless a go-live blocker exists (§12). In v1.15.0 every email carries `store`. `operator` is reserved: the engine may serve it when a Smaily operator must switch real sends on for this store (for example, a store under operator review). Then the plugin shows "A Smaily operator switches real sends on" and offers no go-live button; §20 answers `409 go_live_blocked` with `operator_switch_required`. |
| `editable_settings` | array | The settings the store may change for this email, with their limits. See the settings vocabulary below. A setting appears only when the engine applies it for this email. |
| `engine_rules` | array | The engine's send checks for this email, as **read-only labels**. The plugin may show them; it never offers a control for them. `label_*` is display text and may change with any engine deploy; `params` is informational; neither is a contract value to branch on. A rule `key` the plugin does not know is still rendered by its label. |

**`editable_settings[]` item**:

| Field | Type | Notes |
| --- | --- | --- |
| `key` | string | Setting key (vocabulary below). Unknown keys: render by `type` and limits, or hide; never fail. |
| `type` | `"text"` \| `"integer"` \| `"email_list"` | Input type. |
| `min_length`, `max_length` | integer | `text` only. Characters (Unicode code points). |
| `min`, `max` | integer | `integer` only. Inclusive. |
| `max_items` | integer | `email_list` only. |
| `nullable` | boolean | Optional, default `false`. `true`: `null` is a valid value (for `daily_cap`, `null` = no cap). |
| `default` | same as `type` | Optional. The value the setup page and the plugin show for a new email. |
| `unit` | string | Optional display unit: `days`, `emails_per_day`. |
| `required` | boolean | `true`: the email cannot be enabled without a value. |
| `edited_in` | `"setup_page"` \| `"plugin_or_setup_page"` | `setup_page`: only the setup page edits it; the plugin may show the stored value from §12. `plugin_or_setup_page`: the plugin may also edit it as a top-level §13 field (`cooldown_days`, `daily_cap`, `test_emails`); both write the same stored value. |

**Settings vocabulary (v1.15.0)** — the engine stores one value per (store, email, setting); §12 returns it:

| `key` | Type and limits | Default | Used by | `edited_in` |
| --- | --- | --- | --- | --- |
| `subject` | text, 1–150 | per email, engine copy in the store's language | every email | `setup_page` |
| `preheader` | text, 0–150 | empty | every email | `setup_page` |
| `cooldown_days` ("pause between emails") | integer 1–365 | 30 (`post_purchase` 14; see note) | engine-backed | `plugin_or_setup_page` |
| `daily_cap` | integer 1–100,000, or `null` | 10 (ramp start) | engine-backed | `plugin_or_setup_page` |
| `test_emails` | up to 50 addresses, optional | empty | every email | `plugin_or_setup_page` |

Notes:

- **Limits equal the v1.14.0 PUT limits.** `cooldown_days` and `daily_cap` keep the §13 bounds, so a v1.14.0 plugin's saved values stay valid. A tighter per-email floor (for example `post_purchase` ≥ 14 days) is not in v1.15.0: it would reject values that a v1.14.0 plugin sends today, which is a breaking change.
- **`life_stage`** has no `cooldown_days` setting: its detector sets a fixed 365-day cooldown, shown as an engine rule. §13 still requires the key on its row (v1.14.0 shape); the value is stored and not used.
- **Minimum cooldown** (v1.38.0): an email with a `min_cooldown` engine rule keeps its `cooldown_days` setting with the same limits (`min` 1), so a value a plugin saved before stays valid. The engine applies the larger of the stored `cooldown_days` and the rule's `params.cooldown_days`. A plugin shows the rule's label next to the field, or starts a new email at the minimum; it does not present a lower value as the one that applies. An email without a minimum carries no `min_cooldown` rule.
- **Engine-backed timing** (the moment of the send) is decided by the engine and shown as an engine rule. A store-editable send hour is not in v1.15.0.
- **Subject and preheader are part of the email design** (v1.17.0). The engine stores them with the design (§22, §23), not as separate settings. §12 `settings` shows the values of the saved design. §13 has no field for them.
- **Test addresses and test sends**: `test_emails` is optional and the plugin needs no field for it. It is the list that test-mode sends reach (`setup_state` `test` or `stopped`); the setup page may edit it, and a plugin that still has the field may send it. To check an email, the store uses the test send (§19): one email to one address it types. The test send does not read or change `test_emails`.

**Engine rule labels (v1.15.0)** — keys an engine-backed email may carry; `params` show today's values:

| `key` | What the label says | Applies to |
| --- | --- | --- |
| `comparison_group` | A share of the store's customers (holdout, default 25%) gets no recommendation emails, so the engine can measure the extra revenue. `params.holdout_percent` is `0` when the store's holdout is off. | engine-backed |
| `suppression` | No email to a customer who ever complained, unsubscribed in the last 30 days, or bought the named product after it was picked (PRO-3903). | engine-backed |
| `spacing` | At most one engine email per customer in 3 days; none within 24 hours of a newsletter (PRO-3716). | engine-backed |
| `automatic_stop` | Real sends switch back to test after 1 complaint, or at least 2 opt-outs that are above 1% of at least 50 sends in 7 days (PRO-3708; the minimum of 2 opt-outs since v1.39.3, INT-331). An opt-out from the email that was the customer's first email from the store, as far as the engine knows, is not counted; the send still counts, and a complaint stops the email whether or not it was the first (v1.40.5). A Smaily operator reviews the stop before the store can switch real sends on again (§20, blocker `stopped_needs_review`). | engine-backed |
| `overdue_limit` | No reminder when the product is more than 2 × its usual interval overdue (PRO-3702). | `replenish_due` |
| `real_send_switch` | Real sends start when the store switches them on (§20). A test send is not needed (v1.18.0). When the email's Smaily workflow is not active yet (for example, the sender domain is not verified), real sends start by themselves once it is active (§12 `notice`). | every catalogue email |
| `ramp` | From the first real send after the store switches real sends on (§20): at most 10 a day for 7 days, 25 a day for 7 days, 50 a day for 14 days, then the store's `daily_cap`. A lower `daily_cap` wins. An email that waits for its workflow (§12 `notice`) still starts at 10 a day, however long it waited. The ramp starts again at 10 each time the store switches real sends on. | engine-backed |
| `discount` | A discount is shown only when a Smaily operator switched discounts on for the store (PRO-1924); the store cannot raise it. | `replenish_due`, `winback_rescue` |
| `fixed_cooldown` | One email per customer in 365 days. | `life_stage` |
| `min_cooldown` | Two of these emails to one customer are at least `params.cooldown_days` days apart, even when the store's `cooldown_days` is shorter (v1.38.0). | `winback_rescue` (30 days) |

**Plugin and transactional emails are not catalogue entries** (v1.17.0). The plugin keeps them, their settings and their sending. Their design lives in the engine: the plugin opens it with §22 and reads the Smaily ids back with §23.

> **Recipe example** (v1.15.0, documentation only): the example `recipe_*` for `replenish_due` is the live recipe. It names the per-send fields `rec_rep_sku` / `rec_rep_name` / `rec_rep_price` / `rec_rep_image_url` / `rec_rep_link_path` / `rec_rep_days`; the engine has served this recipe since PRO-3701.

> **Compatibility** (v1.15.0, v1.17.0): the response lists only the engine's own emails, with or without a query parameter. Their seven v1.14.0 fields keep their meaning. The five v1.15.0 fields are additive; a plugin that does not read them is unaffected. v1.17.0 removes `include=engine_less`, which was never live: the engine always answered without engine-less entries.

**Error responses**: `401` (invalid/revoked key — see [Authentication](#authentication)), `429` (see [Rate limiting](#rate-limiting)).

**Idempotency**: not applicable (read-only endpoint).

**Curl example**:
```bash
curl -X GET https://intelligence.smaily.com/api/v1/automations/catalog \
  -H "Authorization: Bearer sk_..."
```

---

### 12. GET /api/v1/automations/config

Returns the tenant's current automation configuration rows — whether configured via the plugin (§13) or engine-side by the operator. Used when (re-)opening the plugin's settings UI: **the engine's GET is the source of truth**; the plugin must not treat a local copy as authoritative (a local cache is fine).

Since v1.15.0 the response also has a top-level `setup` array: one setup state per catalogue email (see below). `configs` is unchanged.

**URL**: `GET /api/v1/automations/config`

**Query parameters**: none. `configs` holds the store's rows; `setup` has one item per §11 catalogue email.

**Auth**: `Authorization: Bearer sk_...`

**Rate limit**: 100 req/sec

**Response 200 OK**:
```json
{
  "configs": [
    {
      "trigger_key": "replenish_due",
      "enabled": false,
      "language_mode": "single",
      "automation_map": { "id": "123" },
      "cooldown_days": 7,
      "daily_cap": null,
      "test_mode": true,
      "test_emails": ["owner@shop.example"],
      "configured_via": "plugin",
      "updated_at": "2026-07-07T05:15:00.000Z"
    }
  ],
  "setup": [
    {
      "trigger_key": "replenish_due",
      "setup_state": "test",
      "stop_reason": null,
      "go_live_blockers": [],
      "notice": null,
      "live_since": null,
      "daily_limit": null,
      "last_test_send_at": "2026-10-21T07:55:00.000Z",
      "sender_state": "ok",
      "sender": { "from_name": "Shop Example", "from_address": "news@shop.example" },
      "sender_tested_at": "2026-10-21T07:55:00.000Z",
      "design_state": "edited",
      "settings": {
        "subject": "{{rec_rep_name}} is running out",
        "preheader": "Order again in one click",
        "cooldown_days": 30,
        "daily_cap": 10
      },
      "updated_at": "2026-10-20T08:00:00.000Z"
    }
  ]
}
```

- **Rows exist only for triggers that have been configured at least once.** A catalog trigger with no config row is simply off (fail-closed) — `configs` may be an empty array on a fresh tenant.
- Each row carries the eight §13 fields **plus two read-only informational fields**:
  - `configured_via` (`"plugin"` | `"admin"`) — which surface last wrote the row.
  - `updated_at` (ISO 8601, may carry milliseconds) — when the row was last written.
- **Do not round-trip the read-only fields**: `configured_via` and `updated_at` are set engine-side and are NOT part of the PUT body (§13). They are tolerated if sent (unknown keys are stripped, see the §13 note), but the engine always overwrites them itself.

**`setup[]`**: one item for **every** email in the store's §11 catalogue, configured or not. Every field is read-only; the plugin never sends any of them back.

| Field | Type | Notes |
| --- | --- | --- |
| `trigger_key` | string | Catalogue `key`. |
| `setup_state` | `"off"` \| `"set_up"` \| `"test"` \| `"live"` \| `"stopped"` | See the state table below. |
| `stop_reason` | string \| null | Set only when `setup_state` is `stopped`: `auto_stop_complaint`, `auto_stop_optout_rate`, `operator`. Unknown values: show "Stopped". (`sender_check_failed` leaves in v1.18.0: a workflow that Smaily switches off is shown with `notice`, not as a stop.) |
| `go_live_blockers` | array of strings | Why real sends cannot be switched on now (§20). Empty = nothing blocks. Values: `no_workflow` (no Smaily workflow is bound to this email or submitted for it), `no_design`, `design_check_failed`, `missing_subject`, `stopped_needs_review` (after an automatic or operator stop, until a Smaily operator reviews it), `operator_switch_required` (`go_live: "operator"`, §11). **The test send and the sender are not blockers** (v1.18.0): a store switches real sends on without a test send, and with a sender domain that Smaily has not verified yet. Unknown values: show the generic text "Setup is not complete". |
| `notice` | string \| null | **New in v1.18.0.** Something the store does not need to act on. `null` = no notice. Values: `starts_when_sender_verified` — the email is enabled (`setup_state` `test` or `live`) and its Smaily workflow is not active, as the engine last read it from Smaily. Smaily does not save or switch on a workflow whose sender domain is not verified, so an inactive workflow normally waits for the sender domain. The store does not switch anything again and the engine does not ask it to: the email starts by itself once the workflow is active. Show it as, for example, "Starts when your sender domain is verified in Smaily". Unknown values: show nothing. Served since 2026-11-26; a missing `notice` means `null`. |
| `live_since` | ISO 8601 \| null | When the store last switched real sends on (§20). `null` unless `setup_state` is `live`. Real sends may start later, while the email waits for its workflow (`notice`); the ramp counts from the first real send the engine records for this email after `live_since`, and until then `daily_limit` is the ramp's first step (§20). |
| `daily_limit` | integer \| null | `live` only: the most real sends the engine makes today — the ramp step (§20) or `daily_cap`, whichever is lower. `null` otherwise, and `null` when neither limits (no cap after the ramp). |
| `last_test_send_at` | ISO 8601 \| null | When Smaily last accepted a test send of this email (§19). |
| `sender_state` | `"unknown"` \| `"unverified"` \| `"address_not_allowed"` \| `"records_invalid"` \| `"ok"` | The from-domain state as the engine last read it. `unknown`: the engine cannot read it (no Smaily API access for sender domains yet). Informational: no value blocks go-live (v1.18.0). A test send that Smaily refuses sets `unverified` or `address_not_allowed` (§19). |
| `sender` | object \| null | `from_name`, `from_address` used for this email. `null` when not set. |
| `sender_tested_at` | ISO 8601 \| null | When Smaily last accepted a test send from `sender.from_address`, for any email of this store. Informational: `null` blocks nothing (v1.18.0). A later refused test send from the same address sets it back to `null`. |
| `design_state` | `"none"` \| `"starter"` \| `"edited"` \| `"check_failed"` | `none`: no design saved. `starter`: the engine's starter design, unedited. `edited`: the store changed it. `check_failed`: the engine's design check failed (a required field, slot guard, unsubscribe link or `smaily_rec` parameter is missing). |
| `settings` | object | Current value of each setting in the email's `editable_settings` (§11), by `key`. A setting with no stored value is absent. `cooldown_days` is the stored value; for an email with a §11 `min_cooldown` rule the engine applies at least the rule's minimum (v1.38.0). |
| `updated_at` | ISO 8601 \| null | Last change of any field in this item. |

**`setup_state` values**:

| State | Meaning |
| --- | --- |
| `off` | Not set up and not enabled: `go_live_blockers` contains at least one of `no_workflow`, `no_design`, `missing_subject`, and the config row is absent or `enabled: false`. |
| `set_up` | Setup is complete (no `no_workflow`, `no_design`, `missing_subject` blocker), and the email is not enabled. |
| `test` | Enabled with `test_mode: true`: only `test_emails` receive it (nobody when `test_emails` is empty). |
| `live` | Enabled with `test_mode: false`: real sends are switched on, and real customers receive the email while its Smaily workflow is active. With `notice: "starts_when_sender_verified"`, nobody receives it yet; sends start by themselves once the workflow is active. Only the go-live action (§20) or a Smaily operator reaches this state. |
| `stopped` | Real sends were on and the engine or the operator switched them back to test (`stop_reason`). Test-mode sends continue; the config row reads `test_mode: true`. The state stays `stopped`, with blocker `stopped_needs_review`, until a Smaily operator reviews the stop (INT-150). Nothing else ends it: not the store's go-live switch (§20 `live: false` or `true`), not a §13 save, not `enabled: false` and `true` again. After the review the state is `test`, and the store can switch real sends on again (§20). |

> **Bridge note**: when an operator binds a hand-built Smaily workflow and the design lives in that workflow, `design_state` may be `none`, but `no_design` is not a blocker: the engine accepts the operator's statement that the workflow holds the design. A plugin shows the state as given.

> **Compatibility** (v1.15.0): `setup` is a new top-level key. A v1.14.0 plugin reads `configs` only; `configs` is unchanged. v1.18.0: `notice` is additive; `no_test_send`, `sender_unverified`, `sender_address_not_allowed`, `sender_records_invalid` and the stop reason `sender_check_failed` no longer appear (unknown values were always allowed, so no plugin needed them).

**Error responses**: `401`, `429`.

**Idempotency**: not applicable (read-only endpoint).

**Curl example**:
```bash
curl -X GET https://intelligence.smaily.com/api/v1/automations/config \
  -H "Authorization: Bearer sk_..."
```

---

### 13. PUT /api/v1/automations/config

Saves the merchant's automation configuration. **Full-selection upsert**: the plugin sends every row the user saw/edited in one PUT (the entire settings form, not a delta of the changed toggle).

**URL**: `PUT /api/v1/automations/config`

**Auth**: `Authorization: Bearer sk_...`

**Rate limit**: 100 req/sec

**Request body**:
```json
{
  "configs": [
    {
      "trigger_key": "replenish_due",
      "enabled": true,
      "language_mode": "single",
      "automation_map": { "id": "123" },
      "cooldown_days": 7,
      "daily_cap": null,
      "test_mode": true,
      "test_emails": ["owner@shop.example"]
    }
  ]
}
```

**Wrapper**: `{configs: [...]}`, **1..50 rows** per request. A non-array / empty / >50 `configs` is rejected (422, wrapper-level error — see below).

**Field reference** (per config row). Every key below is required, except `automation_map`, `test_mode` and `test_emails` (optional since v1.15.0). No field has a server-side default, except that an omitted optional key keeps its stored value.

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `trigger_key` | string | YES | A §11 catalogue key. Any other key — also `welcome`, `first_order`, `abandoned_cart`, `follow_up`, `plugin.*` and `transactional.*` — → 422 (`"tundmatu trigger"`), as in v1.14.0. Natural key for the `(tenant_id, trigger_key)` UPSERT. |
| `enabled` | boolean | YES | Fail-closed master switch. The plugin must never send `true` without an explicit merchant action. |
| `language_mode` | `"single"` \| `"per_language"` | YES | Must be one of the catalog's `language_modes` (§11). |
| `automation_map` | object `{string: string}` | NO (v1.15.0) | Smaily workflow/autoresponder ids. **Every value must be a numeric string** (`/^\d+$/`) — e.g. `"123"`, not `123` or `"abc"`. Keys are free-form: `"id"` (single mode), language codes + `"fallback"` (per_language mode). When sent, it replaces the stored map (as in v1.14.0; `{}` is valid on an `enabled=false` row). **When omitted, the stored map is kept** (the operator or the setup page may have set it). When `enabled=true`, the stored-or-sent map must satisfy the v1.14.0 rule (`single` → `id`; `per_language` → `fallback`), or the engine must hold a workflow for this email that it or the operator set up; otherwise 422 (`"automation_map.id on nõutav"` / `"automation_map.fallback on nõutav"`). |
| `cooldown_days` | integer 1–365 | YES | Minimum days between fires per customer per trigger. **Required even on `enabled=false` rows** (no server default — the plugin supplies its UI default, e.g. 7). For an email with a §11 `min_cooldown` engine rule, a lower value is accepted and stored as sent, never refused; the engine applies the rule's minimum instead (v1.38.0). |
| `daily_cap` | integer 1–100000 \| null | YES (nullable) | Max fires per day for this trigger. **Nullable but the key must be present** — `null` = no cap. |
| `test_mode` | boolean | NO (v1.15.0) | When `true`, sends reach only `test_emails` recipients. **When omitted, the stored value is kept**; a new row is stored with `true`. `true` is stored as sent and switches real sends off, as in v1.14.0. `false` **never** switches real sends on (see Semantics below). A plugin without a test-mode control omits the key. |
| `test_emails` | array of email strings, max 50 | NO (v1.15.0) | Each entry must be a valid email. **When omitted, the stored list is kept**; a new row is stored with `[]`. When sent, it replaces the stored list, as in v1.14.0. A plugin without a test-address field omits the key. |

> **Unknown keys are stripped, not rejected** (standard Zod object behavior): extra keys in a row — including round-tripped `configured_via` / `updated_at` from §12, and a `settings` object (published in v1.15.0, never live, removed in v1.17.0) — are silently ignored. Cleaner to not send them.

**Semantics**:
- **UPSERT by `(tenant_id, trigger_key)`** — a row in the body creates or fully replaces that trigger's config. Exceptions: the real-sends rule below, and (v1.15.0) an omitted optional key, which keeps its stored value.
- **PUT never deletes rows**: a trigger absent from the body keeps its stored config unchanged (and if it was never configured, it stays off). There is no delete operation — to disable a trigger, send its row with `enabled: false`.
- `configured_via` is written as `'plugin'` on every row this endpoint touches (the engine-side admin UI writes `'admin'`).
- **Real sends** (rewritten v1.15.0): **`test_mode: false` never switches real sends on.** This holds for every catalogue email and for every plugin version. Existing plugins may already send `test_mode: false`; the engine treats it exactly as in v1.14.0. The only ways to start real sends are the go-live action (§20, also used by the setup page) and a Smaily operator's switch in the engine admin.
  - **Legacy field behaviour** (the v1.14.0 pilot consent rule, unchanged for the `test_mode` field): a row with `enabled: true` and `test_mode: false` is stored with `test_mode: true` unless the email already sends to real customers. Every other field in the row is stored as sent, and the response is the normal `200`. An email whose real sends are already on keeps them when the plugin re-saves it. `enabled: false` and `test_mode: true` are always stored as sent, so both switch real sends off. Under this rule the merchant asks for real sends in writing and a Smaily operator switches them on in the engine admin; that path stays for a store whose plugin has no go-live button (v1.14.0).
  - **New path** (v1.15.0): the store switches real sends on itself with the go-live action (§20). The merchant's confirmation in the go-live dialog replaces the written yes. The engine records who switched (§20 audit).
  - The response shape is unchanged (`200 {ok, upserted}`); read the stored state back with §12.
- Every change of a row's `enabled` / `test_mode` state is recorded engine-side with the authenticating API key.
- **Validation is all-or-nothing** (unlike ingest's per-item D6 partial success): any invalid row → 422 and **nothing** is written. Retry with the whole corrected selection.

> **Compatibility — a plugin that still sends a workflow id** (v1.15.0): a v1.14.0 plugin sends all eight keys with `automation_map` set. The engine stores the row exactly as in v1.14.0: the sent map replaces the stored map, the real-sends rule is the v1.14.0 rule (as in v1.14.0), and the response is the same. **Nothing changes for that plugin.**
>
> Two interactions to know:
>
> - A sent `automation_map` — also `{}` on a disabled row — replaces a workflow id that the operator or the setup page stored. A v1.15.0 plugin therefore omits `automation_map` unless the merchant picks a workflow in the plugin.
> - A sent `test_mode: true` switches real sends off, also when the store switched them on with §20 or on the setup page. A sent `test_emails` replaces the list that the setup page stored. A v1.15.0 plugin therefore omits `test_mode` and `test_emails`. A plugin that still has the fields may keep sending them; the engine keeps storing them.

**Response 200 OK**:
```json
{
  "ok": true,
  "upserted": 4
}
```

`upserted` = number of rows written (equals `configs.length`).

**Response 400** (body is not valid JSON): `{"error": "invalid_json"}` — note: no `message`/`details`.

**Response 422 validation_failed** (indexed, D6-style — added v1.1.0; the earlier Zod-`flatten()` `details` shape is gone):
```json
{
  "error": "validation_failed",
  "errors": [
    {
      "index": 0,
      "trigger_key": "replenish_due",
      "field": "automation_map",
      "message": "automation_map.fallback on nõutav"
    },
    {
      "index": 2,
      "field": "test_emails.1",
      "message": "Invalid email"
    }
  ]
}
```

**Error object shape**: `{index?, trigger_key?, field, message}`:
- `index` — the row's position in `configs[]`.
- `trigger_key` — included when readable from the request body (helps the UI map the error to a row).
- `field` — path **within** the config row: `"automation_map"`, `"automation_map.fallback"`, `"test_emails.2"`, `"cooldown_days"`, … (`"unknown"` if the row itself is not an object).
- `message` — human-readable. **Messages may be Estonian** for the merchant-facing custom checks (`"tundmatu trigger"`, `"automation_map.id on nõutav"`, `"automation_map.fallback on nõutav"`, `"automatsiooni id peab olema number"`); structural Zod messages are English (`"Required"`, `"Invalid email"`).
- **Wrapper-level failures** (non-array / empty / >50 `configs`) use the same 422 shape but the error entry has **no `index`** and `field: "configs"`.

Multiple issues produce multiple entries (one per issue), so the plugin can bind every error to its field. This mirrors the ingest D6 `errors[]` pattern (`{index, <natural_key>?, field, message}`) — but remember the all-or-nothing note above: a 422 here means the whole PUT was rejected, not a partial success.

**Other error responses**: `401`, `429` (with `Retry-After` header + `retry_after_seconds` body field — see [Rate limiting](#rate-limiting)).

**Idempotency**: natural-key UPSERT on `(tenant_id, trigger_key)` (Layer 1 only — there is no `event_id` layer). Repeating the same PUT is a harmless no-op update.

**Curl example**:
```bash
curl -X PUT https://intelligence.smaily.com/api/v1/automations/config \
  -H "Authorization: Bearer sk_..." \
  -H "Content-Type: application/json" \
  -d '{
    "configs": [
      {
        "trigger_key": "replenish_due",
        "enabled": true,
        "language_mode": "single",
        "automation_map": {"id": "123"},
        "cooldown_days": 7,
        "daily_cap": null,
        "test_mode": true,
        "test_emails": ["owner@shop.example"]
      }
    ]
  }'
```

---

### 14. POST /api/v1/notifications/ingest

External producer entry point for Notifications 2.0 (PRO-1438). Lets an
authenticated caller — a Connect plugin, Smaily core, or any future service —
push notification events into the merchant's console notification drawer
(badge, "all caught up" state, dismissible cards). This is a **generic
event-ingest contract**: which `type` values a given caller may actually fire
is controlled by an engine-side registry, not by this endpoint's shape (see
below).

**URL**: `POST /api/v1/notifications/ingest`

**Auth**: `Authorization: Bearer sk_...`

**Rate limit**: 100 req/sec (same tier as catalog/customers/orders — see [Rate limiting](#rate-limiting))

**Request body**:
```json
{
  "events": [
    {
      "type": "job.plugin_backfill_done",
      "severity": "info",
      "dedupe_key": "backfill-42",
      "title": "Backfill finished",
      "body": "4200 orders imported",
      "payload": { "count": 4200 },
      "occurred_at": "2026-07-17T09:00:00Z"
    }
  ]
}
```

**Field reference**:

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `type` | string | YES | Registry key — must already exist in the engine's `notification_types` table with `source_kind` of `external` or `both`. Registering a new type is an engine-side ops task, not something this endpoint does at runtime. |
| `severity` | enum | YES | `info` \| `warning` \| `error` |
| `dedupe_key` | string | YES | The re-fire/idempotency unit for this `(tenant, type)` — see Idempotency below |
| `title` | string | YES | Shown in the drawer card |
| `body` | string | YES | Shown in the drawer card |
| `payload` | object | NO | Free-form (counts, job stats, an action spec). Defaults to `{}` |
| `occurred_at` | ISO 8601 | YES | When the producer says this happened. A UTC offset is accepted and normalised to UTC (v1.24.0). |

Wrapper is **all-or-nothing**: `events` must be an array of 1..50 items — a
non-array / empty / >50 request → `400 validation_failed`. Individual events
within a valid wrapper are validated **independently (D6)** — one malformed
event does not reject the rest of the batch.

**What the caller does NOT control.** `tenant_id` and `audience` are never
read from the request body, even if present — the engine silently ignores
them:
- `tenant_id` is always the tenant that the bearer API key authenticates as. A
  caller can never address another tenant.
- `audience` is always forced to `merchant` server-side. An external caller
  can never create an operator/system-wide notification.
- `source` (shown nowhere on the wire, but recorded internally for
  attribution) is derived from the authenticating connection, not sent by the
  caller: `external:<connection label>` (the label set when the API key was
  issued), or `external:unlabeled` if the connection has no label.

**Response 200 OK**:
```json
{
  "ok": true,
  "processed": 1,
  "errors": []
}
```

**Per-item errors (D6, not all-or-nothing)** — each rejected event goes to
`errors[]`; valid events in the same batch still process:
```json
{
  "ok": true,
  "processed": 0,
  "errors": [
    {
      "index": 0,
      "field": "type",
      "message": "Type 'insight.win_back' is not externally-fireable",
      "error_type": "type_not_externally_allowed",
      "status": 403
    }
  ]
}
```

`errors[]` items carry `error_type` + `status` (in addition to the usual
`index`/`field`/`message`) so a caller can distinguish the failure class
without string-matching `message`:

| `error_type` | `status` | Meaning |
|---|---|---|
| `validation_failed` | 400 | The event didn't match the field reference above (missing/malformed field). |
| `unknown_notification_type` | 400 | `type` is not registered in `notification_types` at all. |
| `type_not_externally_allowed` | 403 | `type` is registered, but its `source_kind` is `internal` — reserved for the engine's own crons/evaluators. |
| `ingest_failed` | 500 | The event passed validation and the registry gate but the write itself failed (rare — a DB-level failure). |

**Unknown/disallowed `type` policy is fail-closed, by design:** a caller can
never spontaneously create UI-affecting notification chrome just by sending
an unrecognized `type` — accept-with-default-config was considered and
rejected. Registering a new externally-fireable type (`source_kind:
'external'` or `'both'`) is an engine-side ops/SQL task, done once per
integration need.

**Idempotency**: **upsert-on-open-dedupe** — a caller may safely retry or
periodically re-send the same `(type, dedupe_key)` for its tenant (e.g.
"backfill job N is still running" → "backfill job N finished") without
spawning duplicate drawer entries. If a matching notification is still open
(undismissed), its `title`/`body`/`payload`/`severity`/`occurred_at` are
updated **in place** rather than superseded; if none is open, a fresh one is
inserted. This is deliberately different from the natural-key-UPSERT Layer 1
/ `event_id` Layer 2 idempotency used by the bulk ingest endpoints
([Idempotency](#idempotency)) — a notification is a **fired instance**, not a
stored business record, so "send it again" means "refresh the still-open
instance," not "create a new one every time."

**Curl example**:
```bash
curl -X POST https://intelligence.smaily.com/api/v1/notifications/ingest \
  -H "Authorization: Bearer sk_..." \
  -H "Content-Type: application/json" \
  -d '{
    "events": [
      {
        "type": "job.plugin_backfill_done",
        "severity": "info",
        "dedupe_key": "backfill-42",
        "title": "Backfill finished",
        "body": "4200 orders imported",
        "payload": {"count": 4200},
        "occurred_at": "2026-07-17T09:00:00Z"
      }
    ]
  }'
```

---

### 15. POST /api/v1/recommendations/customer

Storefront recommendations (v1.9.0, PRO-3781; visitor token v1.10.0, PRO-3834): the current recommendations of one shopper, for the plugin to show in the store (product page, cart, account page). **The same products, in the same order and language, as in that customer's Smaily contact fields** (`rec_N_*`) — the engine serves the recommendations it already issued; nothing is computed on the request.

**URL**: `POST /api/v1/recommendations/customer`

**Auth**: `Authorization: Bearer sk_...`. **Server-side calls only** — the API key never reaches the browser. The plugin's backend calls this endpoint and renders the result.

**Rate limit**: 100 req/sec per tenant.

**Request body** — a logged-in shopper:
```json
{
  "customer_external_id": "1042",
  "limit": 4
}
```

A returning guest shopper (no store customer account), named by the visitor token from the store's cookie (v1.10.0):
```json
{
  "smaily_visitor_token": "vt_8f3k2a9xq4",
  "limit": 4
}
```

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `customer_external_id` | string | ONE OF | The **store's own customer id** of the logged-in shopper — the `external_id` the plugin sends on [`POST /api/v1/ingest/customers`](#4-post-apiv1ingestcustomers) (WooCommerce user id, Shopify customer id, Magento customer id). 1–255 characters. |
| `smaily_visitor_token` | string | ONE OF | The visitor token from the visitor-token cookie (default name `smaily_rec_uid`, [cookie names](#cookie-names-plugin-side-management)) — the `smaily_vt` value of an engine link, or the token the store created at checkout and sent on the order (v1.11.0, [§5](#store-created-visitor-token)) or created at login and sent in the identity merge (v1.22.0, [§7](#store-created-token-at-login)). 1–255 characters. Send it for a shopper who has no store customer id, so a guest shopper can be shown their recommendations. |
| `limit` | integer | NO | Default `9`, max `9`. A value above 9 is clamped, not rejected. |
| `website` | string | NO | (v1.21.0) The code of the website the shopper is on now (the current store's website). A single-website store leaves it out. An invalid value is ignored. |

**At least one of `customer_external_id` and `smaily_visitor_token` is required.** When the request carries both, **`customer_external_id` wins and the token is ignored entirely** — the engine does not fall back to the token when the customer id finds nobody, because on a shared browser the cookie can belong to a different person than the logged-in shopper.

**Which customer a visitor token names** (v1.11.0; one rule since v1.13.0). The customer the token is bound to in this tenant, while the token is valid. An engine email-link token (`vt_`) is bound to the customer the engine issued it for. Every token is valid for **14 months from its last activity** (v1.14.0): its issue, or the latest order or identity merge of its customer that carried it (v1.22.0) — a store-created `vs_` token or a `vt_` token; an order or a merge never shortens a token's lifetime ([§5](#store-created-visitor-token), [§7](#store-created-token-at-login)). The cookie and the token may expire at different times. An expired token, a token of another tenant, and a value the engine does not know are all answered as an unknown shopper (the empty answer below). Send the token only for a shopper who has given marketing consent in the store (Erkki's decision 2026-10-06).

**Several websites** (v1.21.0, INT-171).
- **Which customer the id names.** In a Per Website store ([§1 `store_config`](#store-config)) with a request `website`, `customer_external_id` is matched against the customer id the engine holds for that website ([§4](#customer-website)). In every other case (`global` or no scope, or no `website` in the request) it is matched against the customer's `external_id`, as before. A customer id that the engine does not hold for that website is an unknown shopper (the empty answer below).
- **Which website the slots render.** The request's `website`, else the customer's website. Links are that website's ([§3 Several websites](#catalog-websites)); the language is the customer's language on that website when known, else the customer's language, else the tenant default.
- **A product the request website does not sell** is left out, as a slot without a catalog row is. Without a request `website`, nothing is left out for this reason (the engine already keeps such products out of the customer's recommendations).

**Never send an email address, name or other contact detail** in this request. The shopper is named by the store's id or the visitor token only. Unknown fields are ignored.

**Response 200 OK**:
```json
{
  "slots": [
    {
      "position": 1,
      "rec_id": "3fa85f64-5717-4562-b3fc-2c963f66afa6",
      "sku": "woo-24150",
      "external_id": "24150",
      "name": "Grain-free adult food 3 kg",
      "description": "…",
      "price": 29.99,
      "compare_price": 34.99,
      "in_stock": true,
      "image_url": "https://shop.example.com/img/24150.jpg",
      "product_url": "https://shop.example.com/product/24150?smaily_rec=3fa85f64-5717-4562-b3fc-2c963f66afa6&smaily_ctx=storefront",
      "headline": "…",
      "cta": "…",
      "reason": "…"
    }
  ]
}
```

| Field | Notes |
|-------|-------|
| `slots` | Up to `limit` slots, in the email's order. **Can be empty** (see below). Never padded: a slot whose product is gone from the catalog is left out, as in the email. |
| `position` | 1-based, consecutive. |
| `rec_id` | The recommendation (UUID). The same id is in the customer's email fields. |
| `sku` | The canonical catalog key ([§3](#3-post-apiv1ingestcatalog)) — the stable product identity. |
| `external_id` | The catalog row's `external_id`, **nullable**. When null, use `sku`. Treat `sku` as opaque — never strip a prefix from it to find a product (v1.33.0: a `sku` can carry a [connection prefix](#connection-prefix), for example `c2-woo-101`, and a slot can name another shop's product of the same store); render with `external_id` and `product_url`. On a multilingual stand-in row it can differ from the id in `sku`; render with `external_id`, identify with `sku`. |
| `name`, `description`, `product_url` | Localized in the customer's language (`customers.language`), else the tenant default — as in the email. `description` is not truncated. With several websites (v1.21.0), `product_url` is the render website's link and the language is the customer's on that website (see above). |
| `price`, `compare_price` | Numbers; `compare_price` nullable. Read live from the catalog at request time. No currency — render in the store's own. `price` is the customer's group price when the shopper is named by `customer_external_id` and has one (v1.36.0, [Price groups](#price-groups)); a shopper named only by `smaily_visitor_token` always gets the public price. |
| `in_stock` | Live from the catalog. **Informational** — an out-of-stock slot is not removed. Re-check price and stock locally before rendering. |
| `image_url` | Nullable. |
| `product_url` | `<product url>?smaily_rec=<rec_id>&smaily_ctx=storefront` — **no `utm_*` and no `smaily_vt`** (an on-site click is not email traffic). Null when the product has no valid absolute URL. Capture it like any landing with `smaily_rec` ([context cookie rule](#cookie-names-plugin-side-management)), and forward `smaily_rec_id` + `smaily_rec_ctx` on the order. |
| `headline`, `cta`, `reason` | The slot copy the email renders, in the customer's language. Rendered **without the customer's first name** — a greeting falls back to its default word. Nullable. |

**Price groups** (v1.36.0, INT-307). A shopper named by `customer_external_id` whose customer has a [price group](#customer-price-group) gets the group price in `price` for every product with a price for that group, the public price otherwise. A shopper named only by `smaily_visitor_token` always gets the public price: on a shared browser the cookie can belong to another person. `compare_price` is the catalogue's, unchanged. The plugin keeps re-checking price locally before rendering.

**Empty answer.** `{ "slots": [] }` with status 200 for: an unknown `customer_external_id`; an unknown, expired or other-tenant `smaily_visitor_token`; an id that several customers share in the tenant; a customer in the holdout group of a running measurement; a customer who objected to profiling ([§10](#10-post-apiv1customeremailopt-out)) or whom Smaily reports unsubscribed; a customer with no current recommendations. **The response is the same in every case and does not say which** — render nothing (or your own fallback). Do not retry.

**Attribution.** A purchase whose last landing was a storefront link (order `smaily_rec_ctx: "storefront"`, matched by `smaily_rec_id`) is credited to the **storefront**: it names no email campaign, and an earlier email click on the same `rec_id` does not count. An email click after the storefront click overwrites both cookies, and the purchase is credited to the email. Last touch wins.

**Caching.** The engine answers with `Cache-Control: no-store, private`. Cache in the plugin's own server-side store, keyed by tenant + website (v1.21.0; the `website` the request sent, empty when none) + a **hash** of the identifier the request sent (`customer_external_id`, else `smaily_visitor_token`), for about 1 hour. Never let a shared or CDN cache hold a response across shoppers.

**Timeouts.** Ask from a background request after the page has loaded, so a slower answer does not delay the page. The 1-second client timeout of v1.9.x no longer applies (v1.10.0): the engine ends a request after 10 seconds, so use a client timeout of at most 10 seconds, and render nothing (or the last cached answer) on a timeout or an error.

**Errors**: `400 validation_failed` (neither `customer_external_id` nor `smaily_visitor_token` — reported under `details.customer_external_id`; an empty or over-long identifier; bad `limit`), `400 invalid_json`, `401`, `403 tenant_inactive`, `429` — the standard shapes ([Error handling](#error-handling)).

**Read only.** The call writes nothing in the engine — a visitor-token request does not mark the token as seen either. The engine logs no identifier from the request.

**Endpoint map key**: `recommendations_customer` (setup-exchange response, [§1](#1-post-apisetupexchange)). A connection set up before v1.9.0 does not have the key — use the fallback path constant.

**Curl example**:
```bash
curl -X POST https://intelligence.smaily.com/api/v1/recommendations/customer \
  -H "Authorization: Bearer sk_..." \
  -H "Content-Type: application/json" \
  -d '{"customer_external_id": "1042", "limit": 4}'

# A returning guest shopper, by the visitor token (v1.10.0)
curl -X POST https://intelligence.smaily.com/api/v1/recommendations/customer \
  -H "Authorization: Bearer sk_..." \
  -H "Content-Type: application/json" \
  -d '{"smaily_visitor_token": "vt_8f3k2a9xq4", "limit": 4}'
```

### 16. POST /api/v1/store/uninstall

**Disconnect: remove this connection; a store with no connection left is paused, never deleted** (v1.14.0; changed in v1.18.0, INT-145, Erkki's decision 2026-10-23). Call it when the shop admin uninstalls **or disconnects** the plugin or app, before the plugin deletes its own stored API key. A merchant who removes the plugin may only be moving the store to another platform: the store's data stays in the engine, and a new connection ([§1](#1-post-apisetupexchange)) finds it.

**URL**: `POST /api/v1/store/uninstall`

**Auth**: `Authorization: Bearer sk_...` — the connection's own API key.

**Request body**: none.

**What the engine does**:
1. The engine revokes the **calling** connection's API key. Other connections of the same store keep working. Nothing is deleted and nothing is marked for deletion.
2. When the store has **another active connection** after that (another plugin or shop with its own key), nothing else happens. The response says `connection_removed`.
3. When the calling connection was the store's **last active connection**, the store is **paused**: no recommendations are issued, nothing is written to the store's Smaily account, and no engine automated email is sent. The store's data stays. The store's Smaily contacts keep the `rec_*` fields of the last sync: the engine does not clear them. The engine keeps reading the Smaily events that still arrive, and the store's console stays available. The response says `store_paused`.
4. A paused store resumes **by itself** as soon as it has an active connection again: a new setup exchange ([§1](#1-post-apisetupexchange)) or a key a Smaily operator creates. There is no separate "resume" call.

A store that was never connected (still being set up) is not paused.

**Response 200 OK — another connection remains**:
```json
{
  "ok": true,
  "status": "connection_removed",
  "other_connections_remain": true
}
```

**Response 200 OK — no connection remains, the store is paused**:
```json
{
  "ok": true,
  "status": "store_paused",
  "other_connections_remain": false
}
```

**Idempotency**: a retry with the same key — for example after a network error — changes nothing and answers the store's current state (`connection_removed` or `store_paused`).

**Errors**: `401 unauthorised` (header missing, key unknown, key revoked other than by this endpoint, or the store's data was deleted). A suspended store may still disconnect: the endpoint does not answer `403 tenant_inactive`.

**After the call**: delete the stored API key and stop all calls to the engine. To connect the store again later, run a new setup exchange ([§1](#1-post-apisetupexchange)) — possible as long as the store's deletion was not requested; a store whose data was deleted is set up again by the engine operator.

**Endpoint map key**: `store_uninstall` (setup-exchange response, [§1](#1-post-apisetupexchange)). A connection set up before v1.14.0 does not have the key — use the fallback path constant.

**Audit log**: the engine records every request that changes something (`admin_audit_log`, action `tenant.disconnect`, with the store's tenant id and the API key id, no other identifier). When a store becomes paused, the Smaily operator sees a notice in the engine admin (one open notice per store, closed when a connection returns).

**When the data is deleted**: when the merchant closes the store's Smaily account. Today a Smaily operator starts the deletion by hand. Later Smaily's subscription service sends the signal; the contract names that caller and its credential when it exists.

**What deletion does**: from the request on, the engine stops using the store — no recommendations are issued, nothing is pushed to Smaily, no automated email is sent and no Smaily data is pulled; every key of the store answers `403 tenant_inactive`, and a new setup exchange for the store answers `404 tenant_not_found`. The store's data is deleted **within 30 days of the request** — normally the next night (00:30 UTC). All of it is deleted: customers, orders, catalog, events, recommendations, attribution and the store's settings. The engine keeps only a record that the deletion happened (no shopper data) and the store's monthly usage counts. Data the engine pushed to the store's Smaily contacts (the `rec_*` fields) stays in Smaily; the engine does not write to Smaily after the request. Audit: `tenant.deletion_request` and `tenant.deletion_purge`.

> **Compatibility** (v1.18.0): `store_paused` replaces `deletion_scheduled`; `deletion_requested_at` and `delete_by` leave the response. A plugin built for v1.17.0 keeps working: both answers are `200` and mean "done". It should no longer tell the shop admin that the store's data will be deleted.

**Curl example**:
```bash
curl -X POST https://intelligence.smaily.com/api/v1/store/uninstall \
  -H "Authorization: Bearer sk_..."
```

---

### 17. POST /api/v1/automations/{key}/setup-link

**One-time link to the engine-hosted setup page** (v1.15.0, PRO-4166). The store sets up one automated email on that page: sender check, settings, design in the embedded editor, test send, and go-live (the store's own switch, for every catalogue email). Call it when the shop admin presses "Set up" (or "Edit") on an email in the plugin.

**URL**: `POST /api/v1/automations/{key}/setup-link` — `{key}` is a §11 catalogue key.

**Auth**: `Authorization: Bearer sk_...` — the connection's own API key. The store is the API key's store; the request cannot name another store.

**Rate limit**: 10 requests per 60 seconds per store.

**Request body** (all fields optional; an empty body `{}` is valid):

```json
{
  "return_url": "https://shop.example/wp-admin/admin.php?page=smaily-connect&tab=automations",
  "language": "et"
}
```

| Field | Type | Notes |
| --- | --- | --- |
| `return_url` | string (URL), max 2048 | Where the page's "Back to your store" button goes. Must be `https`. Its host must equal the host of the connection's `plugin_info.site_url` (§1), or be the platform's admin host (`admin.shopify.com` for Shopify). Otherwise → 422. When absent, the page shows no back button. |
| `language` | ISO 639-1 | Language of the setup page and of the email on it. The page speaks Estonian or English: the link's `language` when it is `et` or `en`, else the store's default language when that is `et` or `en`, else English. The email's starter design, preview and test send are in Estonian, English or Latvian: the link's `language` when it is `et`, `en` or `lv`, else the store's default language when that is one of these, else English. |

**Response 200 OK**:

```json
{
  "url": "https://intelligence.smaily.com/setup/automation/sl_9Qe2…",
  "expires_at": "2026-10-20T08:05:00.000Z"
}
```

| Field | Notes |
| --- | --- |
| `url` | Opaque one-time URL. Open it at once in a **new browser tab** (top-level navigation). A setup link is never framed: the engine refuses to show it in a frame. A design link (§22) may be framed under [§22 Embedding](#embedding); mint it with `display: "frame"` for a modal. Do not store, log or send it anywhere else. |
| `expires_at` | Issue time + **5 minutes**. |

**Rules**:

1. **One time.** The first opening redeems the link. A second opening, or an opening after `expires_at`, shows "This link has expired — open the setup again from your store" and nothing else. Mint a new link for each "Set up" press.
2. **Own store only.** The page opens a setup session for the API key's store. The session reaches only that store's automation setup pages and the store's brand kit (§18): the email named in the link opens first, and the store can switch to its other catalogue emails. It gives no access to the merchant console, other stores, customer lists or reports. The same session also reaches the design page of the store's plugin and transactional emails (§22).
3. **Session.** The setup session ends 60 minutes after the last action, or when the tab closes. It names no person: the engine records the connection (API key id), not a user.
4. **What the page writes.** The page shows the email's state, the brand kit (§18) and the design, and saves the subject, preheader, sender and design (stored as HTML in the engine). Settings (timing and frequency within the §11 limits, test addresses), test send and go-live are not on the page yet; when they come, they follow the same rules, limits and audit as §19 and §20, and their audit rows name the setup session and the API key that minted the link.
5. **After the page.** When the store returns to the plugin, the plugin reads §12 again; it does not wait for a callback.

**Errors**:

| Status | `error` | Meaning |
| --- | --- | --- |
| 401 | `unauthorised` | Missing, unknown or revoked key, as in [Authentication](#authentication). |
| 403 | `tenant_inactive` | The store is suspended or marked for deletion (§2, §16). |
| 404 | `unknown_automation` | `{key}` is not in this store's catalogue (another sector, or unknown). |
| 422 | `validation_failed` | `return_url` or `language` is invalid. Body: `{"error":"validation_failed","errors":[{"field":"return_url","message":"…"}]}` (the §13 shape, without `index`). |
| 429 | `rate_limit_exceeded` | See [Rate limiting](#rate-limiting). |

**Idempotency**: none needed. Each call mints a new link; earlier unredeemed links stay valid until they expire.

**Endpoint map key**: `automations_setup_link` (§1). A connection set up before v1.15.0 does not have the key — use the fallback path constant.

**Audit log**: every mint (`admin_audit_log`, action `automation.setup_link.mint`) and every redemption (`automation.setup_link.redeem`), with the store's tenant id, the email key and the API key id; no other identifier.

**Curl example**:

```bash
curl -X POST https://intelligence.smaily.com/api/v1/automations/replenish_due/setup-link \
  -H "Authorization: Bearer sk_..." \
  -H "Content-Type: application/json" \
  -d '{"return_url":"https://shop.example/wp-admin/admin.php?page=smaily-connect","language":"et"}'
```

---

### 18. PUT /api/v1/store/branding

**The store's brand kit** (v1.15.0, PRO-4166). The engine builds the starter design of every email from it — engine, plugin and transactional emails (§22) — (logo, colours, font, footer, sender). The plugin reads the fields from the shop platform's own settings and sends them with their source. Send it after setup exchange, and again when a source setting changes in the shop admin.

**URL**: `PUT /api/v1/store/branding` (write) · `GET /api/v1/store/branding` (read the stored kit)

**Auth**: `Authorization: Bearer sk_...`

**Rate limit**: 10 requests per 60 seconds per store.

**Request body** — every field is optional; each sent field is `{value, source, source_setting?}`:

```json
{
  "fields": {
    "store_name":       { "value": "Shop Example", "source": "platform", "source_setting": "blogname" },
    "store_url":        { "value": "https://shop.example", "source": "platform", "source_setting": "home" },
    "postal_address":   { "value": "Example street 1, 10111 Tallinn, Estonia", "source": "platform", "source_setting": "woocommerce_store_address" },
    "logo_url":         { "value": "https://shop.example/logo.png", "source": "platform", "source_setting": "woocommerce_email_header_image" },
    "primary_colour":   { "value": "#7F54B3", "source": "platform", "source_setting": "woocommerce_email_base_color" },
    "background_colour":{ "value": "#F7F7F7", "source": "platform", "source_setting": "woocommerce_email_background_color" },
    "text_colour":      { "value": "#3C3C3C", "source": "platform", "source_setting": "woocommerce_email_text_color" },
    "font_family":      { "value": "Helvetica", "source": "merchant" },
    "footer_text":      { "value": "Shop Example — thank you for shopping with us.", "source": "platform", "source_setting": "woocommerce_email_footer_text" },
    "sender_name":      { "value": "Shop Example", "source": "platform", "source_setting": "woocommerce_email_from_name" },
    "sender_address":   { "value": "news@shop.example", "source": "platform", "source_setting": "woocommerce_email_from_address" },
    "language":         { "value": "et", "source": "platform", "source_setting": "WPLANG" }
  }
}
```

**Field reference and validation**:

| Field | `value` type and limits |
| --- | --- |
| `store_name` | text, 1–100 characters |
| `store_url` | `https` URL, max 2048 |
| `postal_address` | text, 1–300 characters, line breaks allowed (the legal footer address) |
| `logo_url` | `https` URL, max 2048, path ending `.png`, `.jpg`, `.jpeg`, `.gif` or `.svg`, or a URL that answers with one of those image types. The engine does not copy the file in v1.15.0; it must stay reachable. |
| `primary_colour`, `background_colour`, `text_colour` | `#RRGGBB` (6 hex digits, case-insensitive; stored upper case) |
| `accent_colour` | **New in v1.25.0.** `#RRGGBB`, as the other colours (stored upper case). The colour of light panels and highlights. Absent: the starter uses a light tint of `primary_colour`. |
| `button_radius` | **New in v1.25.0.** Integer, 0–24: the corner radius of buttons in CSS pixels (`0` square, `4` rounded, `24` pill on a starter button). The only §18 value that is a JSON number; a string → 422. Absent: `4`. |
| `font_family` | text, 1–100 characters, a font family name without CSS (letters, digits, spaces, `-`). The starter design adds a safe fallback stack. |
| `heading_font_family` | **New in v1.25.0.** As `font_family`: text, 1–100 characters, letters, digits, spaces and `-`. The font of headings. Absent: `font_family`. |
| `footer_text` | plain text, 0–1000 characters, line breaks allowed; HTML tags are rejected |
| `sender_name` | text, 1–100 characters |
| `sender_address` | email address, max 254 |
| `language` | ISO 639-1 code (two letters) |

| Envelope field | Type and limits |
| --- | --- |
| `source` | `"platform"` (read from the shop platform's settings) \| `"merchant"` (typed by the shop admin in the plugin). Required. |
| `source_setting` | text, max 200 — the platform setting the value came from (e.g. a WooCommerce option name, a Shopify `brand` field path, a Magento config path). Optional; required when `source` is `platform`. Display and support only. |
| `null` instead of the envelope | Clears the stored field. |

**Semantics**:

- **Merge by field.** A sent field replaces the stored field; a field not sent keeps its stored value. An empty `fields: {}` is valid and changes nothing.
- **A store's own edit wins.** A field that the store edited on the setup page (stored source `setup_page`) is **not** replaced by a PUT with `source: "platform"`. It is replaced by a PUT with `source: "merchant"`, or by a later setup-page edit. The response lists such fields in `kept`.
- **Website fallback.** For a field the plugin does not send, the engine may fill a value that it reads from the store's own Smaily email or from its homepage (stored source `website`). A sent field always replaces a `website` value. The read is described below.
- **Validation is all-or-nothing**, as in §13: any invalid field → 422 and nothing is written.
- **Saved designs follow the kit** (v1.25.0). When a stored field changes a value that the starters use (any field except `language`), the engine updates every saved design of the store (§23) in the same way: each place in the design that holds the old brand value gets the new value. A value that the store set by hand in a design — a value that is not the old brand value — stays. A design's sender (§23 `sender`) follows `sender_name` and `sender_address` the same way. Each updated design gets `version` + 1 and a new `updated_at`; its `design_state` does not change; once the Smaily push is live, it is pushed as a save is (§22 rule 2, §23 `smaily_state`). A design that nothing changes keeps its `version`. The plugin observes the change only through §23; there is no callback and no message.
- **What the website fallback reads** (wording updated in v1.39.3). Before the store's first design opens, the engine reads the store's brand once. It reads for every store, also when the plugin already sent a logo, a colour and a font. It reads public pages, in this order:
  1. **The store's own recent Smaily emails.** These are the public preview pages of the designs of up to six of the store's recent sent campaigns, else of its most recently changed Smaily designs. The engine skips an email whose campaign name, design name, or banner file name or description marks a time-bound promotion (for example Black Friday, Christmas, a sale or a discount). For each field it takes the value that most of the read emails share; with two or more emails, a value must be in at least two of them. The engine reads them only when it holds the store's Smaily login. From the emails it may fill `logo_url`, `primary_colour`, `button_radius`, `font_family`, `heading_font_family`, `text_colour` and `background_colour`.
  2. **The store's homepage** (`store_url`, else the root of the base URL of the store's product links). A `robots.txt` that disallows the whole site stops this read. From the homepage it may fill `logo_url`, `primary_colour`, `font_family`, `accent_colour`, `button_radius` and `heading_font_family`.
  3. **The store's homepage, read with AI** (v1.39.3). After the design page has opened, once per store, the engine also reads the homepage with AI: its visible text, the colours its styles use and up to five of its images. From the page's own images it may fill `logo_url` (a PNG, JPEG or GIF; never a campaign or sale banner). From the page's own colours, or a colour that clearly appears in one of its images, it may fill `primary_colour`, `accent_colour`, `text_colour` and `background_colour`. It never fills a URL that the page does not hold. The read runs within the store's AI spending limit; at the limit it fills nothing.

  A read value fills only a field that is empty or that the read filled before. A value from the emails comes before a value from the homepage: it may replace a value read from the homepage, and a value from the homepage never replaces it. A value from the AI read comes after a value from the emails and before a value the homepage's fixed rules read (item 2): it may replace such a value, and such a value never replaces it. A `platform`, `merchant` or `setup_page` value always stays. The GET shows a field that the read filled with `source: "website"`. A value from the email has a `source_setting` that starts with `email:`, and a value from the AI read one that starts with `ai:`; there is no separate source value for either. The engine may read again when it changes its read rules, and when the store or the operator asks for it; the same rules apply. The engine keeps no text of the email or of the page.
- **No shopper data.** The brand kit holds store data only. Do not send customer names, addresses or emails.

**Response 200 OK** (PUT):

```json
{
  "ok": true,
  "stored": ["store_name", "logo_url", "primary_colour"],
  "kept": [{ "field": "footer_text", "reason": "edited_on_setup_page" }],
  "designs_updated": 3
}
```

`designs_updated` (v1.25.0): the number of saved designs the change updated (see *Saved designs follow the kit*). Informational; `0` when no design changed. A plugin built for an earlier version ignores it.

**Response 200 OK** (GET):

```json
{
  "fields": {
    "store_name": { "value": "Shop Example", "source": "platform", "source_setting": "blogname", "updated_at": "2026-10-20T08:00:00.000Z" },
    "footer_text": { "value": "…", "source": "setup_page", "updated_at": "2026-10-20T08:10:00.000Z" },
    "button_radius": { "value": 8, "source": "setup_page", "updated_at": "2026-11-10T09:00:00.000Z" }
  }
}
```

The GET `source` may also be `setup_page` or `website`. A field with no stored value is absent.

**Errors**: `400 invalid_json`; `401`; `403 tenant_inactive`; `422 validation_failed` with `{"error":"validation_failed","errors":[{"field":"fields.primary_colour.value","message":"…"}]}`; `429`.

**Idempotency**: natural-key UPSERT on (store, field). Repeating the same PUT is a no-op update.

**Endpoint map key**: `store_branding` (§1). A connection set up before v1.15.0 does not have the key — use the fallback path constant.

**Where each platform's values come from** (the plugin reads them; the engine does not care which setting it was):

| Field | WooCommerce | Shopify | Magento |
| --- | --- | --- | --- |
| store name, URL | site title, home URL | shop name, primary domain | store name, base URL |
| postal address | store address settings | shop address | store information address |
| logo | email header image | `brand` logo (Admin API) | email logo, else header logo |
| colours | email base / background / text colour | `brand` colours (fields unverified) | none in core — `merchant` or omit |
| font | none in core — `merchant` or omit | none — `merchant` or omit | none in core — `merchant` or omit |
| accent colour | none in core — `merchant` or omit | `brand` secondary colour (fields unverified) | none in core — `merchant` or omit |
| button radius | none — `merchant` or omit | none — `merchant` or omit | none — `merchant` or omit |
| heading font | none — `merchant` or omit | none — `merchant` or omit | none — `merchant` or omit |
| footer | email footer text | none — `merchant` or omit | none in core — `merchant` or omit |
| sender name, address | email "From" name and address | sender email, shop name | store email identity (general contact) |
| language | site language | shop primary locale | store locale |

---

### 19. POST /api/v1/automations/{key}/test-send

> **Live since 2026-11-26** (INT-154). A connection set up before that day has no endpoint map key for it and uses the fallback path constant (§1).

**One test email to one address** (v1.15.0, INT-12; changed in v1.18.0, INT-151). The engine sends one email of one automated email to one address that the store types, with real products and no customer's name or email. Call it when the shop admin presses "Send test email" in the plugin. The setup page and the design page (§22) offer the same action, for every email the store designs.

**A test send is a button, not a condition** (Erkki, 2026-10-23). The store can switch real sends on without one (§20). A test that is refused, fails or is never sent does not stop real sends and does not block go-live.

**The address joins the store's Smaily list.** The test goes through the email's Smaily workflow: the typed address becomes a test contact of the store's Smaily list. Before the send, the plugin and the page say so, for example: "This address joins your Smaily list as a test contact." **Today the test shows the design that the Smaily workflow holds, not the design stored in the engine**: until the Smaily push is live (§23 Smaily dependency), the two can differ. The plugin and the page say so too.

**URL**: `POST /api/v1/automations/{key}/test-send` — `{key}` is a §11 catalogue key. A plugin or transactional email key → `404 unknown_automation`: the plugin does not send their test through this endpoint.

**Auth**: `Authorization: Bearer sk_...` — the connection's own API key. The store is the API key's store.

**Rate limit**: 10 requests per 3600 seconds per store, all emails together, setup page and design page included.

**Request body**:

```json
{
  "email": "owner@shop.example",
  "language": "et"
}
```

| Field | Type | Notes |
| --- | --- | --- |
| `email` | email address, max 254 | Required. Exactly one address. The engine passes it to Smaily for this send. The engine keeps no copy of it in its own records of the send (audit, logs) and does not add it to `test_emails`. Smaily keeps it as a contact of the store's list (see "How the test goes"). |
| `language` | ISO 639-1 | Optional. Language of the copy and the product names, when the store has that language. Otherwise the store's default language. |

**What the engine sends**:

1. The email as its Smaily workflow sends it today: the workflow's design and subject, with the per-send field values below. Once the Smaily push is live, the workflow holds the engine's saved design (§23).
2. **Real products.** Engine-backed email: the current recommendations of one customer of the store who could receive this email (not in the holdout, not opted out, not unsubscribed), chosen by the engine; the per-send fields (for example `rec_rep_*` for `replenish_due`) come from the same customer. Plugin or transactional email (design page only): products from the store's catalogue (best sellers) in place of the cart lines or the order lines; a recommendation block shows products as in an engine email.
3. **No customer's name or email.** Personal fields (for example the first name) are empty. Nothing in the email names or identifies the customer whose products it shows.
4. **Links** go to the real product pages without `smaily_rec`, `smaily_vt` or `smaily_ctx`. A click or a purchase from a test email never credits a recommendation.
5. **Not a send to a customer.** A test send writes no recommendation. It does not count toward `daily_cap`, the ramp, spacing or cooldown. Smaily records the test contact's send, opens and clicks like any contact's, and the engine's action-log poll stores them as email events like any contact's: on the store's customer with that address, if there is one, otherwise on no customer. **The test send and the reactions to that test email do not count toward the automatic stop rules** (§20; Erkki 2026-10-23). The same person's reactions to real emails count like any contact's. The engine keeps no copy of the test address.
6. A test send works in every `setup_state` and does not change it.
7. **No workflow, no test.** A test needs an active Smaily workflow for the email. An engine email without one answers `409 not_ready` with `no_workflow` or `workflow_not_active`. A plugin or transactional email has a test send on the design page only once the engine knows its workflow (§23 `smaily_workflow_id`).

**Sender state** (informational since v1.18.0):

- **Smaily accepts the send** → the engine sets §12 `sender_tested_at` for the from-address (for every email of the store that uses the same address) and `last_test_send_at` for this email.
- **Smaily refuses the send** because the from-domain is not verified or the from-address is not allowed → `409 sender_refused`. The engine sets §12 `sender_state` to `unverified` or `address_not_allowed` and `sender_tested_at` to `null`. **Nothing else changes**: real sends that are on stay on, and go-live is not blocked.
- **Accepted is not delivered.** The engine knows only that Smaily accepted the send. The store checks its inbox.
- A test send of a plugin or transactional email from the design page sets and clears `sender_tested_at` for its from-address in the same way. It changes no §12 `setup[]` item of its own: plugin and transactional emails have none.

**Response 200 OK**:

```json
{
  "ok": true,
  "trigger_key": "replenish_due",
  "accepted_at": "2026-10-21T07:55:00.000Z",
  "sender": { "from_name": "Shop Example", "from_address": "news@shop.example" }
}
```

The response does not repeat the recipient address.

**Errors** (body `{error, message?, details?}`, as in [Error response format](#error-response-format)):

| Status | `error` | Meaning |
| --- | --- | --- |
| 400 | `invalid_json` | The body is not valid JSON. |
| 401 | `unauthorised` | Missing, unknown or revoked key, as in [Authentication](#authentication). |
| 403 | `tenant_inactive` | The store is suspended or marked for deletion (§2, §16). |
| 404 | `unknown_automation` | `{key}` is not in this store's catalogue. |
| 409 | `not_ready` | The email cannot be sent yet. `details.reasons` lists one or more of: `no_workflow`, `workflow_not_active` (new in v1.18.0: the email's Smaily workflow exists and is not active — for example, its sender domain is not verified yet), `no_design`, `design_check_failed` (the design check failed — a required field, slot guard, unsubscribe link or `smaily_rec` parameter is missing), `missing_subject`, `no_sender` (no from-address), `no_products` (no customer of the store has recommendations for this email yet). Unknown values: show "Setup is not complete". |
| 409 | `sender_refused` | Smaily refused a send from this from-address. `details.sender_state` is `unverified` or `address_not_allowed`; `details.from_address` names the store's from-address. Show it as information: the store may fix the sender domain in Smaily. Real sends and go-live are not affected. |
| 422 | `validation_failed` | `email` or `language` is invalid. Body: `{"error":"validation_failed","errors":[{"field":"email","message":"…"}]}` (the §13 shape, without `index`). |
| 429 | `rate_limit_exceeded` | See [Rate limiting](#rate-limiting). |
| 502 | `smaily_unavailable` | Smaily did not answer or failed. Nothing changes. **Do not retry automatically** — a retry can send a second email; let the shop admin press again. |

**Idempotency**: none. Each accepted call sends one email.

**How the test goes** (v1.18.0; today's bridge): the engine adds the typed address to the store's Smaily list as a test contact, with the test field values (real products, empty personal fields), and enrols it into the email's Smaily workflow. Smaily keeps the address as a contact of the store's list after the test; the store removes it in Smaily when it wants to. When Smaily gives the engine a test-send call for the store's account, the engine may use it instead; the contract then says so.

**Endpoint map key**: `automations_test_send` (§1). A connection set up before v1.15.0 does not have the key — use the fallback path constant.

**Audit log**: every call (`admin_audit_log`, action `automation.test_send`) with the store's tenant id, the email key, the API key id or the setup or design session, the result (`accepted`, `sender_refused`, `not_ready`, `smaily_unavailable`) and the from-address domain. The recipient address is not recorded.

**Curl example**:

```bash
curl -X POST https://intelligence.smaily.com/api/v1/automations/replenish_due/test-send \
  -H "Authorization: Bearer sk_..." \
  -H "Content-Type: application/json" \
  -d '{"email":"owner@shop.example","language":"et"}'
```

---

### 20. POST /api/v1/automations/{key}/go-live

> **Live since 2026-11-26** (INT-154). A connection set up before that day has no endpoint map key for it and uses the fallback path constant (§1). A plugin without a go-live button keeps the v1.14.0 path: the merchant asks in writing and a Smaily operator switches real sends on in the engine admin ([§13](#13-put-apiv1automationsconfig)).

**The store switches real sends on or off for one email** (v1.15.0, INT-12). Call it when the shop admin presses "Go live" (and confirms) or "Stop real sends". The setup page offers the same switch. **This is the only way a plugin or the setup page starts real sends.** The store never waits for the engine or for Smaily (v1.18.0): no test send is needed, and an email whose Smaily workflow is not active yet is switched on and starts by itself once the workflow is active. A §13 row with `test_mode: false` never starts them ([§13](#13-put-apiv1automationsconfig)). A Smaily operator can still switch real sends on and off in the engine admin.

**URL**: `POST /api/v1/automations/{key}/go-live` — `{key}` is a §11 catalogue key. A plugin or transactional email key → `404 unknown_automation`.

**Auth**: `Authorization: Bearer sk_...` — the connection's own API key. The store is the API key's store.

**Rate limit**: 10 requests per 60 seconds per store.

**Request body**:

```json
{
  "live": true,
  "confirmed": true,
  "switched_by": "17"
}
```

| Field | Type | Notes |
| --- | --- | --- |
| `live` | boolean | Required. `true`: switch real sends on. `false`: switch real sends off. |
| `confirmed` | boolean | Required and must be `true` when `live` is `true`, otherwise 422. It states that the shop admin confirmed a dialog that names the email and says that the store's customers will receive it. Ignored when `live` is `false`. |
| `switched_by` | string, max 100 | Optional, recommended. The shop admin's user id on the platform (opaque, for example a WordPress user id). Never an email address or a name. The engine stores it only in the audit row. |

**`live: true`**:

1. The engine reads §12 `go_live_blockers` for this email at the moment of the call. **Any blocker** → `409 go_live_blocked`, and nothing changes. The blockers are `no_workflow`, `no_design`, `design_check_failed`, `missing_subject`, `stopped_needs_review` and `operator_switch_required` (§12). A test send, the sender state and a workflow that is not active are **not** blockers.
2. With no blocker, the engine stores `enabled: true` and `test_mode: false`. §12 `setup_state` becomes `live` and `live_since` is set to the moment of the call.
3. When the email's Smaily workflow is active, the engine starts real sends at ramp step 1 (table below). When it is not active, §12 shows `notice: "starts_when_sender_verified"`; the engine does not ask the store to switch again, and real sends start by themselves once the workflow is active, at ramp step 1 — the ramp counts from that first real send. The holdout, suppression, spacing, overdue limit and automatic stop apply as before.
4. An email that is already `live` answers `200` with `changed: false`; the ramp does not restart.

**`live: false`**:

- Always allowed; no confirmation and no blocker check. The engine stores `test_mode: true`; `enabled` is unchanged. A `live` email becomes `test`. An email that is not `live` answers `200` with `changed: false`.
- To stop all sends, including test-mode sends, save the row with `enabled: false` (§13).

**Ramp** (today's values — §11 `engine_rules` `ramp` shows the current values, §12 `daily_limit` today's limit):

| Step | Real sends per day, at most | Length |
| --- | --- | --- |
| 1 | 10 | 7 days |
| 2 | 25 | 7 days |
| 3 | 50 | 14 days |
| after step 3 | the store's `daily_cap` (`null` = no cap) | — |

A lower `daily_cap` wins at every step. The days count from the **first real send after the store switched real sends on**: the engine derives it from the first real send it records for this email after the latest `live_since`. Days while the email waits for its workflow (`notice`) do not count, so an email whose workflow becomes active weeks after the switch-on still starts at 10 a day. Until that first real send, §12 `daily_limit` is step 1. The ramp starts again at step 1 each time the store switches real sends on.

**Automatic stop** (rule PRO-3708; review rule INT-150): after 1 complaint, or when at least 2 recipients opt out and the opt-outs exceed 1% over at least 50 sends in 7 days (the minimum of 2 opt-outs since v1.39.3, INT-331: at 50 sends a single opt-out is 2%), the engine switches real sends back to test mode. An opt-out counts only when the customer got an earlier email from the store before that send, as far as the engine knows; an opt-out from a customer's first email does not count, the send still does, and 1 complaint stops the email whether or not it was the first (v1.40.5). §12 shows `setup_state: stopped`, the `stop_reason` and the blocker `stopped_needs_review`. **Only a Smaily operator's review ends the stop** (audit row `automation.stop_reviewed`). The store's switch does not end it: this action answers `409 go_live_blocked` with `stopped_needs_review` until the review, and `live: false`, a §13 save or `enabled: false` and `true` again change nothing about the stop. After the review the state is `test`, and the store can switch real sends on again with this action; the stop rules then count only sends made at or after the review. A stop by an operator (`stop_reason: operator`) ends the same way. **A test email does not count** (v1.18.0, Erkki 2026-10-23): a §19 test send and the reactions to that test email count toward neither rule — not the complaint, not the opt-outs, not the 50 sends. The same person's reactions to real emails count like any contact's. The engine keeps no copy of the test address.

**Response 200 OK**:

```json
{
  "ok": true,
  "trigger_key": "replenish_due",
  "changed": true,
  "setup_state": "live",
  "live_since": "2026-10-21T08:00:00.000Z",
  "daily_limit": 10
}
```

`setup_state`, `live_since` and `daily_limit` have the §12 meaning.

**Errors** (body `{error, message?, details?}`, as in [Error response format](#error-response-format)):

| Status | `error` | Meaning |
| --- | --- | --- |
| 400 | `invalid_json` | The body is not valid JSON. |
| 401 | `unauthorised` | Missing, unknown or revoked key, as in [Authentication](#authentication). |
| 403 | `tenant_inactive` | The store is suspended or marked for deletion (§2, §16). |
| 404 | `unknown_automation` | `{key}` is not in this store's catalogue. |
| 409 | `go_live_blocked` | Real sends cannot be switched on now. `details.blockers` has the §12 `go_live_blockers` values, for example `{"error":"go_live_blocked","message":"…","details":{"blockers":["stopped_needs_review"]}}`. Show the reasons. For `stopped_needs_review`, say that a Smaily operator reviews the stop first. |
| 422 | `validation_failed` | `live` is missing, or `live` is `true` and `confirmed` is not `true`, or `switched_by` is invalid. Body: `{"error":"validation_failed","errors":[{"field":"confirmed","message":"…"}]}` (the §13 shape, without `index`). |
| 429 | `rate_limit_exceeded` | See [Rate limiting](#rate-limiting). |

**Idempotency**: the request names the target state. Repeating it answers `200` with `changed: false`.

**Endpoint map key**: `automations_go_live` (§1). A connection set up before v1.15.0 does not have the key — use the fallback path constant. A plugin with neither the key nor the constant has no go-live button; a Smaily operator switches real sends on for its store, as in v1.14.0.

**Audit log**: every change (`admin_audit_log`, action `automation.real_sends.on` or `automation.real_sends.off`), every refused `live: true` (`automation.real_sends.refused`, with the blockers) and every operator review of a stop (`automation.stop_reviewed`, with the stop's rule and time). Each row holds the store's tenant id, the email key, the API key id or the setup session (the operator for a review), `switched_by` when sent, and the state before the call. No other identifier. The `automation.real_sends.on` row is the store's go-live consent record, also when real sends start later because the workflow was not active yet; it replaces the merchant's written yes of the pilot rule ([§13](#13-put-apiv1automationsconfig)).

**Curl example**:

```bash
curl -X POST https://intelligence.smaily.com/api/v1/automations/replenish_due/go-live \
  -H "Authorization: Bearer sk_..." \
  -H "Content-Type: application/json" \
  -d '{"live":true,"confirmed":true,"switched_by":"17"}'
```

---

### 21. POST /api/v1/onboarding/start

> **Status (v1.29.0, 2026-11-12; updated in v1.40.1, 2026-12-03).** This section has three parts. Each part below carries its state.
>
> - **Open in production since 2026-11-23** (v1.16.0 flow): start → start link → the start window in a **new window** → store creation → setup token by window message or pasted link. **Every active sector can be picked**, and a store that picks a sector in which no store is live yet gets a check by the Smaily team that holds only switching recommendations on. The engine can switch the start off again. While it is off, this endpoint and the start window answer `404 not_found`. A connector must treat `404` as "not available yet", show no button and keep the operator path (contact Smaily).
> - **Live in production** (v1.34.0): `GET /api/v1/onboarding/status` ([Is the start open?](#is-the-start-open)). It answers `{"start_open": true}` today. It answers `false` while the start is switched off. A connector shows the button only on `true`.
> - **Built and available in production since 2026-11-23** (v1.29.0): the frame mode (`display`, `frame_origin`, the framed `start_url`, the `ready` / `created` / `closed` messages), `admin_email`, `language`, the welcome step with the plugin connection and the history import's progress, and "Open console" in a new tab. The engine frames the start window for the shop's own origin, an `https` origin in the same registrable domain, and the app hosts the engine lists (ask Smaily to add an app host). When `platform` is `shopify`, the engine also lets `https://admin.shopify.com` hold the frame. The engine compares `platform` exactly: send `shopify` in lower case, or the Shopify admin may not frame the window. The engine has not yet announced the frame mode for general use: a manual check in Safari with third-party cookies blocked is still open. **A connector must keep the new-window flow and the paste-link field as its fallback** ([The modal](#the-modal-frame-mode)). An engine without the frame mode ignores the four new request fields and sends no `display` in the response, so the start link opens in a new window as in v1.16.0.
>
> This endpoint has no setup-exchange endpoint map key: the plugin calls it before it has a connection, so it uses its path constant.

**Start Campaign Intelligence for a shop that has no store in the engine** (v1.16.0, INT-134, Erkki's decision 2026-10-21; v1.29.0, INT-247, Erkki's decisions 2026-11-12). Call it when the shop admin presses **"Try Intelligence free"** (Estonian: "Proovi Intelligence'i tasuta"; the button's name since v1.29.0) in the plugin and the plugin has no engine connection yet.

**URL**: `POST /api/v1/onboarding/start`

**Auth**: none. Call it **server-to-server** (from the shop's backend, never from the browser): the body carries the Smaily API password. The engine checks the Smaily API login with one Smaily call (`GET https://{subdomain}.sendsmaily.net/api/list.php`).

**Rate limit**: 10 requests per 60 seconds per IP.

**Request body**:

```json
{
  "shop_url": "https://shop.example",
  "platform": "woocommerce",
  "smaily_subdomain": "myshop",
  "smaily_username": "api-user",
  "smaily_password": "••••••••",
  "opener_origin": "https://admin.shopify.com",
  "display": "frame",
  "frame_origin": "https://admin.shop.example",
  "admin_email": "owner@shop.example",
  "language": "et"
}
```

The example shows every field. A call sends `opener_origin` (new window) or `frame_origin` (frame), not both.

| Field | Type | Notes |
| --- | --- | --- |
| `shop_url` | string (URL), max 2048 | The shop's public address, `http` or `https`. It becomes the store's product link base. Its origin is the default target origin of the window message. |
| `platform` | string, 1–32 | `woocommerce`, `shopify` or `magento`. Recorded with the store creation. |
| `smaily_subdomain` | string, max 64 | Only the subdomain (`myshop`), not `myshop.sendsmaily.net`. Letters, digits and `-`; case does not matter. |
| `smaily_username` | string, 1–255 | Smaily API username. |
| `smaily_password` | string, 1–255 | Smaily API password. |
| `opener_origin` | string, optional, max 2048 | The origin of the plugin's window that opens `start_url` (scheme and host, optional port, no path), for example `https://admin.shopify.com`. The start window sends the setup token to this origin only. Omitted: the origin of `shop_url`. Accepted values: the origin of `shop_url`, `https://admin.shopify.com`, and the app hosts the engine lists (ask Smaily to add a Shopify app host). Any other value: `400 opener_origin_not_allowed`. Not used in frame mode. |
| `display` | `"window"` \| `"frame"`, optional | (v1.29.0; built) How the plugin opens `start_url`. `"window"` (default): a new window, as in v1.16.0. `"frame"`: an iframe in a modal in the store admin ([The modal](#the-modal-frame-mode)). Any other value: `400 validation_failed`. |
| `frame_origin` | string, optional, max 2048 | (v1.29.0; built) The origin (scheme, host, optional port; no path) of the store-admin page that holds the frame. Allowed only with `display: "frame"`. Omitted: the origin of `shop_url`. Accepted: an `https` origin that is the origin of `shop_url`, or is in the same registrable domain as the host of `shop_url` (Public Suffix List; `https://admin.shop.example` for `https://www.shop.example`), or an origin the engine lists (a Shopify app host; ask Smaily). No API key is needed for this (Erkki 2026-11-12). Any other value: `400 frame_origin_not_allowed`, and `message` says why. In frame mode the window posts its messages to this origin. |
| `admin_email` | string (email), optional, max 254 | (v1.29.0; built) The email of the shop admin who pressed the button. The window pre-fills the console email with it; the shop admin can change it. Not a customer's email. **Shopify**: send it only when Shopify marks the staff email as verified. A malformed value is ignored, never a `400`. |
| `language` | ISO 639-1, optional | (v1.29.0; built) The language of the window: `et` or `en`. Absent or not supported: the browser's language, as today. |

**Response 200 OK** — the account has no store yet:

```json
{
  "start_url": "https://intelligence.smaily.com/onboarding/start#t=AQ3f…",
  "expires_at": "2026-10-21T09:05:00.000Z"
}
```

| Field | Notes |
| --- | --- |
| `start_url` | Opaque one-time URL. Open it at once with `window.open(start_url)` from the shop admin page (a new window or tab, top level, not an iframe). Do not store, log or send it anywhere else. The token is in the URL fragment (`#t=…`), which the browser does not send to any server. |
| `expires_at` | Issue time + **5 minutes**. |
| `display` | (v1.29.0; built) `"frame"` when `start_url` may be set as the `src` of an iframe on `frame_origin`; the response then looks like `{"start_url": "https://intelligence.smaily.com/onboarding/start/f/AQx…#t=AQ3f…", "expires_at": "…", "display": "frame"}`. Absent or `"window"`: open `start_url` in a new window. An engine without the frame mode sends no `display`, so a plugin that asked for a frame still opens a window. The path of `start_url` differs between the two modes; the plugin never parses it. |

**Response 409** — the account already has a store (a live or suspended one; a deleted store does not count, see rule 6):

```json
{
  "error": "store_exists",
  "message": "This Smaily account already has a store.",
  "console_url": "https://intelligence.smaily.com/console/<tenant_id>/home"
}
```

Open `console_url` for the shop admin. The console asks the person to sign in. To connect this plugin to the existing store, the store creates a setup link in its console (Settings → Connections) and the plugin uses §1.

**Errors**:

| Status | `error` | Meaning | What the plugin shows |
| --- | --- | --- | --- |
| 400 | `validation_failed` | A field is missing or malformed. | Its own settings error. |
| 400 | `opener_origin_not_allowed` | `opener_origin` is not an origin, or not an accepted one. `message` says why. | Its own error; a plugin bug, not a store problem. |
| 400 | `frame_origin_not_allowed` | (v1.29.0; built) `frame_origin` is not an origin, is not `https`, or is not accepted. `message` says why. | Call §21 again without `display` and open a new window. |
| 401 | `smaily_login_refused` | Smaily refused the API login. | "Check the Smaily API login in the plugin settings." |
| 403 | `smaily_paid_package_required` | Smaily answered code 227: the package has no API access. | "Your Smaily package does not include API access", and the package upgrade. No onboarding. |
| 404 | `not_found` | The self-service path is off. | The operator path (contact Smaily). |
| 409 | `store_exists` | See above. | Open `console_url`. |
| 429 | `rate_limit_exceeded` | See [Rate limiting](#rate-limiting). | Try again later. |
| 502 | `smaily_unavailable` | Smaily did not answer. | Try again shortly. |

The Smaily refusals (`401`, `403`, `409`, `502`) arrive **before** any window exists. The plugin shows them itself, with the texts of [Texts the plugin shows](#texts-the-plugin-shows). No store is created and nothing is sent to Smaily in any of these cases.

**The start window** (engine-hosted; the plugin builds nothing for it):

1. Shows the shop address from the link for confirmation. A wrong address is corrected in the plugin settings and the start is repeated.
2. Asks for three things, and nothing else — the shop address, the Smaily account and the plugin connection come from the plugin:
   - **Terms**: one checkbox, with a link to the terms of service and the data processing agreement. The engine records the terms version and the time.
   - **Sector** ("What does your shop sell?"): **every active sector can be picked** (v1.29.0, Erkki 2026-11-12; built). A sector that is not active says "set up by our team". When no store is live yet in the picked sector, the Smaily team checks the sector's recommendation rules for this store. The check holds only the last step, switching recommendations on; the store can do everything else at once. The check is per store, until the first store of the sector is live. (Built: the window itself says "You are among the first in this sector. Our team reviews the recommendation rules before you switch recommendations on.")
   - **Console email**: the email for the store's console account. (v1.29.0; built) Pre-filled from `admin_email` when the plugin sent it.
3. On submit, the engine creates in one step: the store; a console **editor** account for the email, with a sign-in link sent to it; the Smaily API login, stored encrypted; a record of the terms acceptance. The campaign statistics sync starts at once. Contact sync stays off: **nothing is written to any Smaily contact before recommendations are switched on for the store** (by the store in its console, or by the operator).
4. Sends the setup token to the window that opened it:

   ```js
   window.opener.postMessage(
     { type: 'smaily_intelligence_setup', setup_token: '…', setup_url: 'https://intelligence.smaily.com/setup/…' },
     '<opener_origin>'
   );
   ```

   The target origin is the `opener_origin` of the start request, by default the origin of `shop_url` — never `*`. The window also shows the setup link with a copy button, for the case where the message cannot arrive.

   (v1.29.0; built) In frame mode the same message goes to `window.parent` on `frame_origin`:

   ```js
   window.parent.postMessage(
     { type: 'smaily_intelligence_setup', setup_token: '…', setup_url: 'https://intelligence.smaily.com/setup/…' },
     '<frame_origin>'
   );
   ```

5. (v1.29.0; built) Shows the **welcome step** and stays open ([Welcome step](#welcome-step)).

**What the plugin does with the message**:

```js
window.addEventListener('message', (event) => {
  if (event.origin !== 'https://intelligence.smaily.com') return;
  if (event.data?.type !== 'smaily_intelligence_setup') return;
  // Send event.data.setup_token to the shop backend, which calls §1 POST /api/setup/exchange.
});
```

Check `event.origin` against the engine base URL. Send the token to the shop backend, which runs the §1 exchange and stores the API key as usual. Do not store or log the setup token. When no message arrives, the store pastes the setup link from the window into the plugin's existing setup-link field.

**Rules**:

1. **Five minutes.** The start link stops working at `expires_at`, 5 minutes after it was issued. The window then says "This link has expired or is not valid. Start again from your plugin."
2. **One store.** A start link creates at most one store. A second submit of the same link — or any later start for the same Smaily account while its store exists — answers "this Smaily account already has a store" with the console link, and hands out no setup token.
3. **One Smaily account, one store.** The subdomain identifies the account; case and surrounding spaces do not matter. Stores with several Smaily accounts are not covered: such a store is set up by the operator.
4. **No contact writes before activation.** The new store has contact sync off until recommendations are switched on for it (by the store in its console, or by the operator).
5. **Credentials.** The engine never returns the Smaily API login, and never writes it to a log or an audit record. It is stored encrypted, as when the operator enters it.
6. **A deleted store frees its account** (Erkki 2026-10-21). A store that is purged, or whose deletion was requested (§16 "What deletion does"), no longer holds its Smaily account. A start for that account answers `200` with a start link, and the submit creates a new store; the old store gives up the account at that moment. The new store starts empty: nothing of the deleted store's data comes back. A paused store (§16, no connection left) still holds it: `start` answers `store_exists`, and the store is connected again with a new setup exchange.
7. **Window origin.** The setup token goes only to the origin named by `opener_origin` (default: the shop's origin) — in frame mode, by `frame_origin`. The origin travels inside the encrypted start link; the engine stores it nowhere else.
8. **Sector check.** (v1.29.0, built) A store that picks a sector with no live store can do every step except switching recommendations on, until the Smaily team has checked the sector for it.

#### Welcome step

(v1.29.0; built. The engine window renders it — Erkki 2026-11-12; a connector builds nothing for it.)

After the submit the window shows the welcome step and stays open:

- "Welcome! Your shop is connected", with three short lists: what the engine does by itself, what the store is asked later, and (for a sector without a live store) the team's check.
- **Connection**: "Connecting your plugin…" until the plugin has redeemed the setup token ([§1](#1-post-apisetupexchange)); then "Plugin connected". When no exchange arrives within 60 seconds, the step shows the setup link and "Paste this link into your plugin".
- **History import**: the progress the plugin reports with [§25](#25-post-apiv1ingesthistoryprogress) — "History is arriving, N%" when the plugin sends `expected` counts, else the months that have arrived; "typically 1–3 hours"; and the stopped state of v1.28.0 with its reason. "You can close this window; the import continues in the background."
- **"Open console"**: opens the store's console in a **new browser tab**, signed in as the console email, on the console's onboarding page. The sign-in works one time, for **5 minutes** after the submit (Erkki 2026-11-12: the time stays 5 minutes). After that the button opens the console sign-in page; the invite email has the sign-in link. The plugin's own "Open console" button uses [§24](#24-post-apiv1consoleentry), which gives a fresh link at any time. The console never runs in a frame.
- **"Close"**: posts `closed` (below).

**Console email without a mailbox check** (Erkki 2026-11-12: today's behaviour stays). The person who submits the window gets the editor account and the 5-minute sign-in for the email in the form, pre-filled or typed. The invite email still goes to that mailbox.

**Messages to the parent** (frame mode only), posted to `frame_origin`, never `*`:

```js
{ type: 'smaily_intelligence_onboarding', event: 'ready' }
```

| Field | Type | Notes |
| --- | --- | --- |
| `type` | `"smaily_intelligence_onboarding"` | Fixed. The setup token keeps its own type, `smaily_intelligence_setup`. |
| `event` | `"ready"` \| `"created"` \| `"closed"` | `ready`: the window read its link and shows the form, or shows "this Smaily account already has a store". `created`: the store exists and the welcome step is shown (the setup message was posted just before). `closed`: the shop admin pressed "Close" or "Cancel". Unknown value: ignore the message. |

A window whose link is expired or not valid posts no `ready`. The window accepts no message from the parent.

#### The modal (frame mode)

(v1.29.0; built.) What the plugin builds to hold the window:

- **Size.** At least **560 × 640 CSS pixels**; the window scrolls inside a smaller frame.
- **Iframe attributes.**

  ```html
  <iframe
    src="<start_url>"
    title="Campaign Intelligence"
    referrerpolicy="no-referrer"
    style="width:100%;height:100%;border:0"
  ></iframe>
  ```

  `referrerpolicy="no-referrer"` keeps the admin page's address (for example a Magento admin URL with its secret key) out of the engine's request. Do not set `sandbox`. If the platform requires it, allow at least `allow-scripts allow-same-origin allow-forms allow-popups allow-popups-to-escape-sandbox`; without the two popup values "Open console" cannot open its tab.

- **One modal, one link.** Call §21 when the shop admin presses the button, and set `start_url` as the frame's `src` at once. Never store, log or reuse it. A second press calls §21 again.
- **Only when the response says so.** Set `start_url` as an iframe `src` only when the response carries `display: "frame"`. Without it, open a new window.
- **Wait for `ready`.** Start a 10-second wait when the `src` is set. When no `ready` arrives, remove the frame and show "Open in a new window": call §21 again without `display` and open `start_url` with `window.open`, as in v1.16.0. Do not use the iframe's `load` event: it fires also for an expired link and for a refused frame.
- **Fallback (required).** Three cases lead to the new window of v1.16.0: no `display` in the response, `400 frame_origin_not_allowed`, no `ready` in 10 seconds. The plugin's paste-link field stays.
- **Close.** The plugin's own close control (×, backdrop, Escape) may close the modal at any time after `created`: the store exists and the import continues. Before `created`, closing the modal creates nothing.
- **Check the origin.** Read a message only when `event.origin` equals the origin of the engine base URL.
- **Do not** read the frame's content, inject script into it, or pass the link anywhere else.

The engine lets only the accepted `frame_origin` (for Shopify also `https://admin.shopify.com`) frame the window. The window needs no sign-in and sets no cookie, so a browser that blocks third-party cookies changes nothing.

#### Sequences per connector

Steps marked **(P)** are the plugin's, **(E)** the engine's, **(A)** the shop admin's.

**WooCommerce**

1. **(A)** Presses "Try Intelligence free" on the plugin's page. The button shows only while the plugin holds a working Smaily API login and no engine connection.
2. **(P)** Opens its modal with "Connecting your shop" ([Texts the plugin shows](#texts-the-plugin-shows)). The shop backend calls §21 with `shop_url`, `platform: "woocommerce"`, the stored Smaily login, `display: "frame"`, `admin_email` (the WordPress user's email), `language`. No `frame_origin`: a WordPress admin runs on the site's own origin.
3. **(E)** Checks the Smaily login. A refusal ends here: the plugin shows it in the modal.
4. **(P)** On `200` with `display: "frame"`: sets `start_url` as the iframe's `src` and waits for `ready` (10 seconds). Without `display` in the response, or without `ready`: opens a new window (the v1.16.0 flow; the setup message then arrives from the opened window).
5. **(A)** Accepts the terms, picks the sector, checks the email, presses "Start".
6. **(E)** Creates the store. Posts the setup message, then `created`. Shows the welcome step.
7. **(P)** Sends the setup token to the shop backend, which runs the §1 exchange and stores the API key.
8. **(P)** Starts the history import: §25 `started`, catalogue, customers, orders newest first, `start_part_complete`, `complete`.
9. **(E)** The welcome step shows "Plugin connected" and the import's progress.
10. **(A)** Presses "Open console" (new tab, signed in) or closes the modal. The plugin's page then shows "Connected", the import's progress from its own counts, and its own "Open console" button (§24 when the engine has it switched on, else the console address).

**Magento** — as WooCommerce, with these differences:

- Step 2: `platform: "magento"`. `frame_origin` = the admin's origin when it differs from the storefront's origin (an admin on its own host). `admin_email` = the admin user's email.
- Step 2: an admin on `http`, or on a domain unrelated to the storefront, cannot frame the window: the engine answers `400 frame_origin_not_allowed` and the plugin opens a new window. In a new window the setup message goes to `opener_origin`, which accepts only the storefront's origin or a listed origin; for an unlisted admin host the shop admin pastes the setup link, as today.
- Step 1: a shop with several websites and several Smaily accounts stays on the operator path (rule 3). The button shows only for a shop with one Smaily account.

**Shopify** — an embedded app runs inside `https://admin.shopify.com`; the chain of windows decides what works.

1. **(A)** Presses "Try Intelligence free" in the embedded app.
2. **(P)** The app backend calls §21 with `platform: "shopify"`, `opener_origin: "https://admin.shopify.com"` (as today), and `admin_email` only when Shopify marks the staff email as verified.
3. **Default: a new window and the paste link** (the built flow). The app opens `start_url` top-level. The setup message cannot reach the app from that window, so the window shows the setup link ("Paste this link into your plugin"), and the shop admin pastes it into the app's setup-link field. Steps 7–10 of WooCommerce follow.
4. **Frame mode, only after the Shopify team confirms the chain.** The frame works only when the app's own page (on the app host) holds the iframe directly, and the app host is on the engine's list. Then `frame_origin` = the app host, and the setup message reaches the app page as `window.parent`. A modal that Shopify itself renders from a URL has `admin.shopify.com` as its parent; the message then cannot reach the app. This contract does not state how Shopify's modal API behaves.

#### Is the start open?

(v1.34.0, INT-298, Erkki's decision 2026-11-19; built and live in production.) The plugin asks the engine whether the start is open before it shows the button, so a store never sees a button that answers `404`.

**URL**: `GET /api/v1/onboarding/status`

**Auth**: none. No request body and no query parameters. Like the start, it has no setup-exchange endpoint map key: the plugin uses its path constant. Call it from the shop's backend (the engine sends no CORS headers).

**Rate limit**: none of its own; not counted in the `/api/v1/onboarding/...` bucket ([Rate limiting](#rate-limiting)).

**Response 200 OK** (always):

```json
{ "start_open": true }
```

| Field | Notes |
| --- | --- |
| `start_open` | `true` exactly when `POST /api/v1/onboarding/start` takes a request. `false` while the start is switched off, that is while the start answers `404 not_found`. The answer is the same for every shop: the engine reads no store data. |

**Caching**: the response carries `Cache-Control: public, max-age=300`. The plugin may keep the answer for up to 5 minutes, for example across admin page loads. When the engine switches the start on or off, every plugin sees the new answer within 5 minutes, with no plugin release.

**What the plugin does**:

- Shows the button "Try Intelligence free" only when the answer is `200` with `start_open: true` (and the other conditions of [What each connector builds](#what-each-connector-builds) hold).
- Treats any other answer — `start_open: false`, another status, a body it cannot read, a network error or a timeout — as `false`: no button. Keep the timeout short (a few seconds), so that an admin page load does not wait on the engine.
- Still handles `404` from the start call (the start can be switched off between the check and the press): no button, as before.

**Curl example**:

```bash
curl https://intelligence.smaily.com/api/v1/onboarding/status
```

#### What each connector builds

**All three**

- **Button** "Try Intelligence free" ([Texts the plugin shows](#texts-the-plugin-shows)), shown while the plugin has a working Smaily API login and no engine connection, and only when [the start is open](#is-the-start-open) (`start_open: true`, v1.34.0). Hide it when §21 answers `404` (the path is off).
- **Modal host**: the plugin's own modal with the "Connecting your shop" state, the refusal states, and the iframe ([The modal](#the-modal-frame-mode)).
- **Server-side §21 call** with `display: "frame"`, `admin_email`, `language`; never from the browser.
- **Message listener**: `smaily_intelligence_setup` (send the token to the backend, run §1) and `smaily_intelligence_onboarding` (`ready`, `created`, `closed`), with the `event.origin` check.
- **Fallback**: no `display` in the response, `400 frame_origin_not_allowed`, or no `ready` in 10 seconds → a new window (v1.16.0), and the existing paste-link field stays.
- **Automatic history import** after the §1 exchange with a start-window token, with §25 progress, `expected` counts and `stop_reason` (v1.28.0).
- **After the modal**: the plugin's page shows "Connected", the import's progress, "Open console" (§24) and, optionally, "Show the welcome again" (the plugin's own short welcome, not the engine window — a start link cannot be opened twice).

**WooCommerce**: no `frame_origin`. `admin_email` from the signed-in WordPress user.

**Magento**: `frame_origin` when the admin has its own host; new-window fallback for an `http` or unrelated admin host; the button only for a shop with one Smaily account.

**Shopify**: new window + paste link first. Frame mode only after the team confirms that the app page holds the iframe and Smaily lists the app host.

#### Texts the plugin shows

The plugin renders these states itself, because they happen before the engine window exists. The button wording is Erkki's decision (2026-11-12). The Estonian texts for `smaily_login_refused`, `store_exists` and `smaily_unavailable` were approved by Erkki on 2026-11-12.

| State | English | Estonian |
| --- | --- | --- |
| Button | Try Intelligence free | Proovi Intelligence'i tasuta |
| Card | Personal product recommendations in your Smaily emails. Trying it is free. Setup takes you a few minutes. Your shop address and Smaily account come from the plugin; you copy nothing. | Isiklikud tootesoovitused sinu Smaily kirjadesse. Proovimine on tasuta. Seadistus võtab sinult paar minutit. Sinu poe aadress ja Smaily konto võetakse pluginast, midagi ei pea kopeerima. |
| Connecting | Connecting your shop · Sending your shop address · Checking your Smaily account | Ühendame sinu poe · Saadame poe aadressi · Kontrollime sinu Smaily kontot |
| `smaily_login_refused` | Smaily refused the API login stored in this plugin. Check it in the plugin settings and try again. No store was created. | Smaily ei võtnud pluginas salvestatud API sisselogimist vastu. Kontrolli seda plugina seadetes ja proovi uuesti. Poodi ei loodud. |
| `smaily_paid_package_required` | Intelligence needs a paid Smaily package. Your Smaily account is on the free package. Trying Intelligence is free, but it works only with a paid Smaily package. No store was created and nothing was sent. — button "Sign in to Smaily and see the packages" (`https://<subdomain>.sendsmaily.net/`) | Intelligence vajab Smaily tasulist paketti. Sinu Smaily konto on praegu tasuta paketil. Intelligence'i proovimine on tasuta, aga see töötab ainult tasulise Smaily paketiga. Poodi ei loodud ja midagi ei saadetud. — nupp „Logi Smailysse ja vaata pakette“ |
| `store_exists` | This Smaily account already has a store in Intelligence. — button "Open console" (`console_url`, new tab). To connect this plugin, create a setup link in the console (Settings → Connections) and paste it here. | Sellel Smaily kontol on Intelligence'is juba pood. — nupp „Ava konsool“. Plugina ühendamiseks loo konsoolis seadistuslink (Seaded → Ühendused) ja kleebi see siia. |
| `smaily_unavailable`, `429` | Smaily did not answer. Try again shortly. | Smaily ei vastanud. Proovi varsti uuesti. |
| `start_open: false` (v1.34.0), `404` | (no button) | (nuppu pole) |

**Audit log**: the store creation (`admin_audit_log`, action `tenant.create`, `metadata.via = "self_service"`, with the industry, the platform and the Smaily subdomain) and the terms acceptance (`terms.accept`, with the terms version), both with the console email as the actor. When the account was held by a deleted store (rule 6), one more record: `tenant.smaily_account_released` on the old store, which names the old store only. The setup exchange writes its existing records (§1).

**Curl example**:

```bash
curl -X POST https://intelligence.smaily.com/api/v1/onboarding/start \
  -H "Content-Type: application/json" \
  -d '{"shop_url":"https://shop.example","platform":"woocommerce","smaily_subdomain":"myshop","smaily_username":"api-user","smaily_password":"…"}'
```

---

### 22. POST /api/v1/emails/{email_key}/design-link

> **Live since 2026-10-22; the Smaily push is not live yet.** A design saved on the page is stored in the engine. It reaches Smaily only when Smaily's automations API extension is available ([§23 Smaily dependency](#smaily-dependency)). The page's test send (rule 4) is live for engine emails since 2026-11-26; for plugin and transactional emails it is not built yet.

**One-time link to the engine design page for any email the store sends** (v1.17.0, INT-11). The store edits the email's subject, sender and design in the embedded editor, on a starter built from the brand kit (§18), and sends a test email of it (§19 rules). The engine stores the design and pushes it to Smaily (§23). Call it when the shop admin presses "Edit design" on an email in the plugin — for an engine email, a plugin email (for example the abandoned-cart email) or a transactional email (for example the order confirmation).

**The engine never decides when a plugin or transactional email is sent.** The plugin keeps its own settings and state for those emails. The design page shows no on/off switch, timing, test mode or go-live for them, and the plugin does not ask the engine before a send run. The design page offers a test send for them (rule 4).

**URL**: `POST /api/v1/emails/{email_key}/design-link`

**`{email_key}`** — one of:

| Kind | Form | Accepted when |
| --- | --- | --- |
| Engine email | a §11 catalogue `key`, for example `replenish_due` | The key is in this store's catalogue. The link opens the §17 setup page (design, settings, test send, go-live) for that email. |
| Plugin email | `plugin.<name>` | The engine has a starter for the key (table below). |
| Transactional email | `transactional.<name>` | The engine has a starter for the key (table below). |

`<name>` matches `^[a-z][a-z0-9_]{0,49}$`. The plugin names its own keys from the table below; the engine accepts only keys it has a starter for. §23 lists the keys this store can use; render that list, do not hardcode it.

**Starters in v1.17.0**:

| `email_key` | What it is | Sent through | Locked blocks |
| --- | --- | --- | --- |
| `plugin.welcome` | Welcome email when a contact joins the newsletter | Smaily workflow | unsubscribe link |
| `plugin.first_order` | Email after a customer's first order | Smaily workflow | unsubscribe link |
| `plugin.abandoned_cart` | Email with the products left in a cart | Smaily workflow | unsubscribe link, cart block |
| `plugin.follow_up` | Email some days after an order | Smaily workflow | unsubscribe link |
| `transactional.order_confirmation` | Order confirmation | Smaily transactional sending | order block, recommendation block |
| `transactional.shipping_confirmation` | Shipping confirmation | Smaily transactional sending | order block |

Engine emails keep the v1.15.0 design check: locked recommendation blocks, the unsubscribe link and the `smaily_rec` tracking parameter on every recommendation link. **Recommendation blocks are allowed in plugin and transactional emails** (Erkki, 2026-10-22). A transactional starter may include one: the `transactional.order_confirmation` starter does. In a plugin email the store may add one. A recommendation block in a plugin or transactional design is locked, and its links carry `smaily_rec`. "Locked" means: the store can move the block, not remove it; the design check (§23 `design_state: "check_failed"`) fails when it is missing.

**Auth**: `Authorization: Bearer sk_...` — the connection's own API key. The store is the API key's store.

**Rate limit**: 10 requests per 60 seconds per store.

**Request body** (all fields optional; `{}` is valid) — the fields and rules of §17, and two fields for a frame:

```json
{
  "language": "et",
  "display": "frame",
  "frame_origin": "https://admin.shop.example"
}
```

| Field | Type | Notes |
| --- | --- | --- |
| `return_url` | string (URL), max 2048 | As in §17. A page in a frame shows "Close" and does not use it. |
| `language` | ISO 639-1 | Language of the design page and of the email on it. The page speaks Estonian or English: the link's `language` when it is `et` or `en`, else the store's default language when that is `et` or `en`, else English. The email's starter design, preview and test send are in Estonian, English or Latvian: the link's `language` when it is `et`, `en` or `lv`, else the store's default language when that is one of these, else English. For example, with `"lv"` the starter is in Latvian, and the page speaks the store's default language when that is `et` or `en`, else English. |
| `display` | `"tab"` \| `"frame"` | **New in v1.31.0.** How the plugin opens the link. `"tab"` (default): a new browser tab, as in §17. `"frame"`: an iframe in a modal in the store admin, under [Embedding](#embedding). Any other value → 422. |
| `frame_origin` | string, max 2048 | **New in v1.31.0.** The origin (scheme, host, optional port; no path) of the store-admin page that holds the frame, when it is not one of the origins of [Embedding](#embedding) rule 1 (a)–(c). Allowed only with `display: "frame"`. Accepted under rule 1 (d); otherwise → 422 with `field: "frame_origin"` and the reason. |

**Response 200 OK** — as in §17:

```json
{
  "url": "https://intelligence.smaily.com/design/email/dl_7Hc2…",
  "expires_at": "2026-10-23T08:05:00.000Z"
}
```

**Rules**: §17 rules 1–5 apply unchanged (one time, own store only, a 60-minute session that names no person, read §23 again on return; no callback). In addition:

1. **What the page writes for a plugin or transactional email**: subject, preheader (plugin emails only), sender name and address, and the design. Nothing else. **Subject and preheader are part of the email design**: the engine stores them with the design, not as separate settings, and no §13 field holds them.
2. **Save pushes.** Each save replaces the stored design, raises `version` by 1 and starts the push to Smaily (§23). The page shows the push result. A design that fails the design check is stored and not pushed.
3. **Reopen.** The next link for the same email key opens the stored design source, not a new starter.
4. **Test send.** The page sends one test email of the design to one address the store types, for every email key — engine, plugin and transactional. The §19 rules apply: real products, no customer's name or email, the same rate limit and audit; the sender state is information only (v1.18.0). For a plugin or transactional email, products from the store's catalogue (best sellers) take the place of the cart lines or the order lines.
5. **History.** The engine keeps only the current design and its `version`; it keeps no earlier versions. Smaily's template revisions keep the history of pushed designs.
6. **Embedding.** A design link may be opened in a frame inside the store's admin, under the rules in [Embedding](#embedding) below. A §17 setup link may not.

#### Embedding

**(v1.18.0, INT-147)** The page that a design link opens — the design page, or the setup page for an engine email key — may be shown in a frame (`<iframe>`) inside the store's admin. A new tab (§17) stays allowed.

1. **Who may frame it.** The same origins that §21 `opener_origin` accepts (Erkki 2026-10-23), for the connection whose API key minted the link: (a) the origin of the connection's `plugin_info.site_url` (§1); (b) `https://admin.shopify.com`; (c) the app hosts the engine lists — the same list as for `opener_origin` (ask Smaily to add a Shopify app host). The engine serves the page with `Content-Security-Policy: frame-ancestors <those origins>`, for example `frame-ancestors https://shop.example https://admin.shopify.com`. Scheme, host and port must match exactly; subdomains do not match. Browsers check every ancestor frame, so every page between the top window and the design page must be on one of those origins: an embedded Shopify app (`admin.shopify.com`, then the app host, then the design page) can frame it once its app host is listed. An origin under (a) that is not `https` is not accepted. (d) **New in v1.31.0**: the `frame_origin` of the request ([request body](#22-post-apiv1emailsemail_keydesign-link)), when it is `https` and its host is in the same registrable domain as the host of `plugin_info.site_url` — for example `https://admin.shop.example` for the site `https://www.shop.example`. The registrable domain follows the Public Suffix List (`shop.example.co.uk` is one registrable domain; `example.co.uk` and `other.co.uk` are two). A Magento admin on an unrelated domain still needs (c). The engine stores `frame_origin` with the link only; it does not change the connection. The origins of (a)–(d) are the targets of the messages of rule 4.
2. **Session in a frame.**
   - **`display: "frame"` (v1.31.0).** The page keeps its session **in the page, not in a cookie**, so the browser's third-party cookie rules do not apply. The session follows the §17 rules (one store, no person, 60 minutes after the last action). Every action on the page keeps it: a save, a brand-kit change, a test send, the real-sends switch, a retry of the editor and the editor's own token requests. It ends when the frame is removed or reloaded: a reload of the frame shows "This link has expired — open the setup again from your store". The plugin therefore **mints a new link every time it opens the modal**, and never reuses or reloads the `url`.
   - **No `display`, or `display: "tab"`.** As in v1.18.0: the session is a cookie. When the page runs in a frame and the browser refuses the cookie, the page shows "Your browser does not allow this page inside your store — open it in a new tab" and nothing else, and posts no `ready` (rule 4).
   - **Both.** The plugin keeps an "Open in a new tab" choice next to the frame: it mints a new link with `display: "tab"` (or none) and opens it top-level, as in §17.
   - A `display: "frame"` link opened in a top-level tab also works. The page then shows "Back to your store" when `return_url` was sent, posts no message, and its session also ends on a reload.
3. **Close.** In a frame, the page shows a "Close" button in place of "Back to your store".

   **Announced change (v1.39.0, INT-346).** Status: announced, not yet in effect — the engine announces the date on the connector issues. From that date, a page opened with `display: "frame"` shows no "Close" and posts no `closed` (rule 4): the plugin's modal is the only place to close it. A page opened without `display`, or with `display: "tab"`, keeps "Close" in a frame.

   - **What the plugin does now.** The modal carries its own close control (a close button; a click outside the modal and Escape may close it too). On that close, the plugin asks "Close without saving?" when the last `unsaved` is `true` (rule 5), removes the frame and reads §23 again, as it does after `closed` today.
   - **Until the date.** Both work: the page shows "Close" and posts `closed`, and the modal's own close works. A connector that adds its own close now keeps working before and after the date.
   - **After the date.** A connector without its own close control leaves the shop admin no way to close the modal.
4. **Messages to the parent.** In a frame, the page posts a message to its parent window when it is ready, when its unsaved state changes, when the store saves the design and when the store presses "Close". This holds for every design link in a frame, with or without `display` (v1.31.0):

   ```js
   window.parent.postMessage(
     { type: 'smaily_intelligence_design', event: 'saved', email_key: 'plugin.abandoned_cart', version: 4 },
     'https://shop.example'
   );
   ```

   | Field | Type | Notes |
   | --- | --- | --- |
   | `type` | `"smaily_intelligence_design"` | Fixed. |
   | `event` | `"ready"` \| `"changes"` \| `"saved"` \| `"closed"` | `ready` (v1.31.0): the page has its session and shows the email; the editor may still be loading. `changes` (v1.31.0): the store's unsaved state changed; see `unsaved`. `saved`: a save stored a new `version` (it may still fail the design check or wait for its push — read §23). `closed`: the store pressed "Close" (after the page's own "Leave without saving?" question, when it asked one); once the v1.39.0 change takes effect (rule 3), no longer sent by a page opened with `display: "frame"`. Unknown value: ignore the message. |
   | `email_key` | string | The email key of the link (§22). |
   | `unsaved` | boolean | `changes` only (v1.31.0): `true` when the page holds changes that are not saved (in the editor or in the email's details), `false` after a save. Absent for the other events. |
   | `version` | integer | `saved` only: the stored design version (§23 `version`). Absent for the other events. |

   Example of the new events:

   ```js
   { type: 'smaily_intelligence_design', event: 'ready', email_key: 'plugin.abandoned_cart' }
   { type: 'smaily_intelligence_design', event: 'changes', email_key: 'plugin.abandoned_cart', unsaved: true }
   ```

   **When the page posts each event:**

   - `ready`: once each time the page loads with a session. With `display: "frame"` the page loads once per opening. Without `display`, a save, a brand-kit change and a retry load the page again, so the plugin can get `ready` more than once; a second `ready` changes nothing. A page without a session (an expired link, a refused cookie) posts no `ready`.
   - `changes`: when `unsaved` changes from `false` to `true`, and from `true` to `false`. The page posts no `changes` for each keystroke. Until the first `changes`, `unsaved` is `false`.
   - `saved`: after each stored save. `closed`: when the store presses "Close" (with `display: "frame"`, only until the v1.39.0 change takes effect, rule 3).

   The target origin follows rule 1 — never `*`: the page posts the message once with each origin of rule 1 as the target, and the browser delivers it only where the target matches the parent's origin. The message carries no session token, no link, no name and no email address. A page in a top-level tab posts no message.
5. **What the plugin does with the message**:

   ```js
   window.addEventListener('message', (event) => {
     if (event.origin !== 'https://intelligence.smaily.com') return; // the origin of engine_base_url (§1)
     if (event.data?.type !== 'smaily_intelligence_design') return;
     if (event.data.event === 'saved') { /* read §23 again for event.data.email_key */ }
     if (event.data.event === 'closed') { /* remove the frame, read §23 again */ }
   });
   ```

   The message is a hint, not a callback: the plugin reads §23 for the state and never takes a design state or a Smaily id from the message.

   **v1.31.0 events in the plugin:**

   - Show a loading state until `ready`. When no `ready` arrives within 20 seconds of setting the frame's `src`, show "The design page did not open — Open in a new tab" (a new link, `display: "tab"`). Do not use the iframe's `load` event for this: it fires also for an expired link and for the page that says the browser refused the cookie.
   - After `ready`, the page itself shows the editor's loading state, the editor's 15-second "did not open" message and its Retry button. The plugin shows nothing more for the editor.
   - Keep the last `unsaved` value. When the shop admin closes the modal with the plugin's own control (a close button, a click outside the modal, Escape) while `unsaved` is `true`, ask "Close without saving?" first. On that close, remove the frame and read §23 again. The modal must carry its own close control (v1.39.0, rule 3).
   - After `saved` and after `closed`, read §23 again, as before.

   The page sends no `height`: the modal has a fixed size (rule 6). The page accepts no message from the parent.
6. **The modal** (v1.31.0).
   - **Size.** The design page contains a visual editor. Show the frame in a modal that covers the store admin's window with a small margin, at least **1024 × 640 CSS pixels**. When the frame is smaller, the page shows "Make the window larger, or open the design in a new tab" above the editor; the store can still use the page.
   - **Iframe attributes.**

     ```html
     <iframe src="<url from the response>"
             title="Email design"
             allow="clipboard-read; clipboard-write; fullscreen"
             referrerpolicy="no-referrer"
             style="width:100%;height:100%;border:0"></iframe>
     ```

     `allow` passes the clipboard and full screen on to the editor; a browser ignores a value it does not know. `referrerpolicy="no-referrer"` keeps the admin page's address (for example a Magento admin URL with its secret key) out of the engine's request. Do not set `sandbox`. If the platform requires it, allow at least `allow-scripts allow-same-origin allow-forms allow-popups allow-modals allow-downloads`; without `allow-same-origin` the page and the editor cannot run, and without `allow-modals` the page cannot ask "Leave without saving?".
   - **One modal, one link.** Mint the link with `display: "frame"` when the shop admin presses "Edit design", and set it as the frame's `src` at once (the link expires after 5 minutes, §17 rule 1). On close, remove the frame. On the next "Edit design", mint a new link.
   - **Timing.** Start the 20-second wait for `ready` (rule 4) when the frame's `src` is set.
   - **Shopify.** In an embedded app, open the frame from the app's own page in a large modal. Every page on the chain from the top window to the design page (`admin.shopify.com`, the app host, the design page) must be an origin of rule 1, so the app host must be on the engine's list (rule 1 (c)).
   - **Do not** read the frame's content, inject script into it, or pass the link anywhere else (§17: "Do not store, log or send it anywhere else").

**Not in v1.18.0**: creating a Smaily automation from the plugin (it waits on Smaily's automations API).


**Errors**:

| Status | `error` | Meaning |
| --- | --- | --- |
| 401 | `unauthorised` | Missing, unknown or revoked key, as in [Authentication](#authentication). |
| 403 | `tenant_inactive` | The store is suspended or marked for deletion (§2, §16). |
| 404 | `unknown_email` | `{email_key}` is not a catalogue key of this store and has no starter. |
| 422 | `validation_failed` | `return_url`, `language`, `display` or `frame_origin` is invalid (the §17 shape). |
| 429 | `rate_limit_exceeded` | See [Rate limiting](#rate-limiting). |

**Idempotency**: none needed. Each call mints a new link.

**Endpoint map key**: `emails_design_link` (§1).

**Audit log**: every mint (`admin_audit_log`, action `email.design_link.mint`), every redemption (`email.design_link.redeem`) and every saved version (`email.design.save`), with the store's tenant id, the email key, the API key id or the setup session; no other identifier.

**Curl example**:

```bash
curl -X POST https://intelligence.smaily.com/api/v1/emails/plugin.abandoned_cart/design-link \
  -H "Authorization: Bearer sk_..." \
  -H "Content-Type: application/json" \
  -d '{"return_url":"https://shop.example/wp-admin/admin.php?page=smaily-connect","language":"et"}'
```

---

### 23. GET /api/v1/emails/designs

> **Live since 2026-10-22; the Smaily push is not live yet.** Until Smaily's automations API extension is available, every item carries `smaily_state: "not_available"` and `null` Smaily ids ([Smaily dependency](#smaily-dependency)).
>
> **Not live yet** (v1.18.0 additions, INT-146): until the engine announces them, items omit `smaily_subdomain` and `created_by`, and an engine email's item does not yet name the workflow that an operator bound by hand (`smaily_workflow_id` stays `null` for it). A missing field means `null`. A plugin that implements the v1.18.0 rules below keeps its current workflows while the ids are `null`, so nothing changes until the engine announces it.

**Read back every email design of the store** (v1.17.0, INT-11): the design state and the Smaily ids per email key. Call it when the shop admin opens the plugin's email settings and when the store returns from the design page. **Do not call it before a send run**: the plugin stores the ids it read and uses them until the next read.

**URL**: `GET /api/v1/emails/designs`

**Query parameters**:

| Parameter | Notes |
| --- | --- |
| `email_key` | Optional. Return only this email key. Unknown → `404 unknown_email`. |

**Auth**: `Authorization: Bearer sk_...`

**Rate limit**: 100 req/sec (the `/api/v1/emails/...` row).

**Response 200 OK**:

```json
{
  "emails": [
    {
      "email_key": "plugin.abandoned_cart",
      "kind": "plugin",
      "name_et": "Mahajäetud ostukorv",
      "name_en": "Abandoned cart",
      "sent_through": "workflow",
      "design_state": "edited",
      "subject": "You left something in your cart",
      "sender": { "from_name": "Shop Example", "from_address": "news@shop.example" },
      "version": 3,
      "smaily_state": "pushed",
      "smaily_template_id": "123",
      "smaily_workflow_id": "456",
      "smaily_subdomain": "shopexample",
      "created_by": "engine",
      "smaily_pushed_at": "2026-10-23T08:10:00.000Z",
      "updated_at": "2026-10-23T08:09:58.000Z"
    },
    {
      "email_key": "transactional.order_confirmation",
      "kind": "transactional",
      "name_et": "Tellimuse kinnitus",
      "name_en": "Order confirmation",
      "sent_through": "transactional",
      "design_state": "none",
      "subject": null,
      "sender": null,
      "version": 0,
      "smaily_state": "not_available",
      "smaily_template_id": null,
      "smaily_workflow_id": null,
      "smaily_subdomain": null,
      "created_by": null,
      "smaily_pushed_at": null,
      "updated_at": null
    }
  ]
}
```

One item for **every** email key this store can design: every §11 catalogue email, and every plugin and transactional starter. An item exists before any design is saved (`design_state: "none"`).

**Field reference** (per `emails[]` item):

| Field | Type | Notes |
| --- | --- | --- |
| `email_key` | string | The email key (§22). |
| `kind` | `"engine"` \| `"plugin"` \| `"transactional"` | Engine email (§11), plugin email or transactional email. Unknown value: ignore the item. |
| `name_et` / `name_en` | string | Display name. |
| `sent_through` | `"workflow"` \| `"transactional"` | How the email starts: `workflow` — a contact is enrolled into the workflow (engine and plugin emails); `transactional` — the plugin sends one message through Smaily's transactional sending, naming the workflow (`smaily_workflow_id`). Both use a Smaily workflow (v1.18.0). |
| `design_state` | `"none"` \| `"starter"` \| `"edited"` \| `"check_failed"` | As in §12. `check_failed`: a locked block, the unsubscribe link (not for transactional emails) or the `smaily_rec` parameter on a recommendation link is missing. |
| `subject` | string \| null | The saved subject. `null` when no design is saved. |
| `sender` | object \| null | `from_name`, `from_address`. `null` when not set. |
| `version` | integer | The saved design version; `0` when none. It grows by 1 at each save. The engine keeps only the current version. |
| `smaily_state` | `"not_available"` \| `"pending"` \| `"pushed"` \| `"failed"` | `not_available`: the engine cannot push to Smaily for this store yet. `pending`: a saved version waits for its push. `pushed`: Smaily holds the saved version. `failed`: the last push failed; the ids, when present, belong to the last pushed version. Unknown value: treat as `not_available`. |
| `smaily_template_id` | string \| null | The Smaily template that holds the pushed HTML. Numeric string. `null` until the first push. Informational: the plugin starts every email with `smaily_workflow_id`, not with the template id (v1.18.0). |
| `smaily_workflow_id` | string \| null | **Every kind** (v1.18.0): the Smaily workflow that sends this email — an engine email, a plugin email, or a transactional email such as the order or shipping confirmation. Numeric string. For a plugin or transactional email, `null` until the engine's first push. For an engine email, the workflow the engine enrols contacts into — the same id as §12 `configs[].automation_map`, also when an operator bound a hand-built workflow; `null` when none. |
| `smaily_subdomain` | string \| null | **New in v1.18.0.** The Smaily account that holds `smaily_workflow_id` and `smaily_template_id`: its subdomain, as in `https://{subdomain}.sendsmaily.net`. `null` when both ids are `null`. Smaily numbers workflows per account, so the id is valid only in this account. |
| `created_by` | `"engine"` \| `"other"` \| null | **New in v1.18.0.** Who created the workflow named by `smaily_workflow_id`. `engine`: the engine created it with a push. `other`: the engine uses a workflow it did not create (for example a hand-built workflow that an operator bound to an engine email). `null` when `smaily_workflow_id` is `null`. Unknown value: treat as `other`. |
| `smaily_pushed_at` | ISO 8601 \| null | When the last push succeeded. |
| `updated_at` | ISO 8601 \| null | When the design was last saved. |

**What the plugin does with the ids**:

- **Plugin email and transactional email** (the same rule for both since v1.18.0): when `smaily_workflow_id` is present **and** `smaily_subdomain` is the Smaily account the plugin sends this email from, the plugin starts the email with that workflow, in place of the workflow that the shop admin picked or that the plugin created — for a transactional email, as the workflow of its transactional send. Otherwise the plugin keeps its current workflow; it never uses the id with another account. The plugin's own settings (on/off, timing, cart cutoff, test mode) decide when the email is sent, as before.
- **Engine email**: the plugin does nothing with the ids. The engine enrols contacts into its own workflow; §12 `configs[].automation_map` shows the workflow id the engine uses.
- **Edit button next to an automation.** Where the plugin lists Smaily automations (workflows) — for example in a workflow picker — it shows its "Edit design" button (§22) next to a workflow only when a §23 item names that workflow (`smaily_workflow_id` and `smaily_subdomain`) with `created_by: "engine"`. A workflow with `created_by: "other"`, or one that no item names, is edited in Smaily. The "Edit design" button on an email card stays as in v1.17.0, except when the item has `created_by: "other"`: then the card links to Smaily instead, because the hand-built workflow holds the design.
- An id can change after a save (a new template or workflow). The plugin reads §23 again on return from the design page, or after a `saved` or `closed` message ([§22 Embedding](#embedding)), and uses the ids it read last.

#### Smaily dependency

**The engine starts pushing when Smaily's automations API extension is available.** Until then, `smaily_state` is `not_available`, the ids are `null`, and the design is stored in the engine only.

- **Workflows.** Creating, switching on and updating a workflow come with Smaily's automations API extension.
- **Smaily v1 accounts.** Access for a v1 account comes with the same extension.
- **Contact fields.** A contact field (for example `rec_1_name`) is a Smaily merge tag inside the template HTML. The engine already writes these contact fields to the contact (contact sync). Other Smaily services mirror the slot field names `rec_N_*` (N = 1 to 9, the 11 fields of each slot) and the rules a template uses to show them: `{% if rec_N_sku %}` around each slot, the whole section hidden on `{% if rec_1_sku %}`, and the link fields used unchanged. A change to those names or rules is announced to those services before it ships. The back-in-stock email's own product fields are `rec_bis_sku`, `rec_bis_name`, `rec_bis_price`, `rec_bis_image_url`, `rec_bis_link_path` and `rec_bis_link_url` (v1.40.3): `rec_bis_link_path` is the link without the domain, for `https://<store>/{{rec_bis_link_path}}`, which Smaily tracks.
- **Creating an automation from the plugin** is not in v1.18.0: it waits on Smaily's automations API.

The push is **not live yet**. The contract does not name the Smaily calls; it names only the ids the plugin reads.

**Error responses**: `401`, `403 tenant_inactive`, `404 unknown_email` (with `email_key`), `429`.

**Idempotency**: not applicable (read-only endpoint).

**Endpoint map key**: `emails_designs` (§1).

**Curl example**:

```bash
curl -X GET "https://intelligence.smaily.com/api/v1/emails/designs?email_key=plugin.abandoned_cart" \
  -H "Authorization: Bearer sk_..."
```

---

### 24. POST /api/v1/console/entry

> **Not live yet.** The engine has console entry switched off (an engine flag). Until the engine announces that it switches console entry on for connectors, every call answers `404 not_found`, the console entry page answers `404`, and the setup exchange (§1) does not return the `console_entry` key. The plugin treats `404` as "not available" and hides the "Open Campaign Intelligence" button or shows the console address (`https://intelligence.smaily.com/login`) instead. **The engine announces when it switches console entry on.** (v1.29.0, Erkki's decision 2026-11-12: console entry goes on together with the engine release of the §21 frame mode and welcome step. It is still off today.)

**One-time link that opens the store's Campaign Intelligence console for the shop admin who pressed "Open Campaign Intelligence"** (v1.19.0, INT-180, Erkki's decisions 2026-10-26 and 2026-10-27). Call it when the shop admin presses the button in the plugin. Call it once per press, never on page load and never in the background.

**URL**: `POST /api/v1/console/entry`

**Auth**: `Authorization: Bearer sk_...` — the connection's own API key. The store is the API key's store. Call it **server-to-server** (from the shop's backend): the API key never reaches the browser. A connection that still uses the store's legacy key (a key from before per-connection keys) gets `404`, because the engine cannot re-check or revoke that key's link on its own; a new setup exchange (§1) gives the connection its own key.

**Rate limit**: 10 requests per 60 seconds per store.

**Request body**:

```json
{
  "email": "owner@shop.example"
}
```

| Field | Type | Notes |
| --- | --- | --- |
| `email` | string (email), max 254 | The email of the shop admin who is signed in to the plugin and pressed the button. Not a customer's email. The engine compares it without case and surrounding spaces. **Shopify**: send it only when Shopify marks the staff email as verified. |

**Response 200 OK** — for every valid request, whether or not the email belongs to a console user of this store (`Cache-Control: no-store`):

```json
{
  "url": "https://intelligence.smaily.com/console-entry#g=seg_Qm9v…",
  "expires_at": "2026-10-27T09:05:00.000Z"
}
```

| Field | Notes |
| --- | --- |
| `url` | Opaque one-time URL. Open it at once in a **new browser tab** (top-level navigation, not a frame). Do not change, store, log or send it anywhere else. The grant is in the URL fragment (`#g=…`), which the browser does not send to any server. |
| `expires_at` | Issue time + **5 minutes**. |

The response is the same for a console user and for anyone else. The plugin needs no branch: it opens the link in both cases. The console entry page decides.

**What the console entry page does** (engine-hosted; the plugin builds nothing for it; Estonian or English by the browser's language):

1. Reads the grant from the fragment, removes the fragment from the address bar, and sends the grant to the engine in a POST body.
2. The engine redeems the grant (one time, within 5 minutes). At that moment it checks that the API key that asked for the link is still active and that the store is still active, and then checks the email against the store's console users.
3. **The email belongs to a console user whose access is this store only**: the engine signs the person in and opens the store's console (`/console/<tenant_id>/home`) with the user's own role (`editor` or `viewer`). An editor gets the restricted session of rule 5.
4. **The email belongs to a console user whose access covers more stores, or to an engine operator**: the page opens the console sign-in page (`/login`). The email is not filled in, because the engine puts no email in a URL. The person signs in with the link the engine sends to that mailbox, as today.
5. **Anyone else** — an unknown email, a disabled user, a user of another store only: the invite page. It says: "You do not have access to this store's Campaign Intelligence. Ask the store owner to invite you." It names the store and links to the console sign-in page. It does not say why access is missing.
6. **An expired, used or unknown link, or a link whose API key was revoked or whose store stopped being active after it was issued**: "This link has expired or is not valid. Open the console again from your store." and nothing else.
7. **The engine cannot open the session**: "Campaign Intelligence could not open. Open the console again from your store."

**Rules**:

1. **One time.** The first opening redeems the link. Mint a new link for each press.
2. **Five minutes.** The link stops working at `expires_at`.
3. **Own store only.** The link reaches only the API key's store. It never signs in a person whose console access covers another store (page step 4).
4. **No user creation.** The link never creates a console user, never adds a store to a user, never changes a role, and never re-enables a disabled user. Store owners invite team members in the console (Settings → Team).
5. **Session.** A signed-in person gets a normal console session, the same as after the sign-in email: it lasts until the person signs out or the session expires. It is not the 60-minute setup session of §17. **Restricted editor** (Erkki, 2026-10-27): in a session that a console entry link opened, an editor cannot invite team members, resend an invitation or create a setup link (Settings → Connections). The console hides these controls and the engine refuses these calls. The same user gets them by signing in with the sign-in email. So a leaked API key cannot create access that outlives the key's revocation. Revoking the API key afterwards does not end a session that already exists; disabling the console user does.
6. **Notice to the user.** The first time a given API key signs a console user in, the engine emails that user: "You opened Campaign Intelligence for <store> from your store's plugin at <time>. If this was not you, tell the store owner." Later entries with the same key send no email. The notice is best effort: an email that cannot be sent does not stop the entry.
7. **No email in logs.** The engine never writes the request's `email` or the link to a log. It stores the email on the one-time grant only. Grants are deleted with the store's data.

**Errors**:

| Status | `error` | Meaning | What the plugin shows |
| --- | --- | --- | --- |
| 400 | `validation_failed` | `email` is missing or not an email (`errors[]` names the field `email`). | Its own error; a plugin bug. |
| 401 | `unauthorised` | Missing, unknown or revoked key, see [Authentication](#authentication). | The reconnect path. |
| 403 | `tenant_inactive` | The store is suspended, or its deletion was requested. | "This store is no longer active in Campaign Intelligence." |
| 404 | `not_found` | Console entry is switched off, or the connection uses the store's legacy key. | Hide the button, or show the console address. |
| 429 | `rate_limit_exceeded` | See [Rate limiting](#rate-limiting). | Try again in a minute. |

**Endpoint map key**: `console_entry` ([§1](#1-post-apisetupexchange)), returned only while console entry is switched on. A connection set up before v1.19.0, or before console entry went live, does not have the key — use the fallback path constant `/api/v1/console/entry`.

**Audit log**: every redemption that reaches a decision (page steps 3–5) writes one row (`admin_audit_log`, action `console.entry`), with the store's tenant id, the API key id and the outcome (`signed_in`, `sign_in_page`, `invite_page`). A `signed_in` row names the console user as the actor. The other outcomes name no person (the actor is `plugin:<key_id>`). An invalid link writes no row. The grant itself records the issue time, the issuing IP and the API key id.

**Idempotency**: none. Each call mints a new link; a link that is not opened expires unused.

**How the plugin uses it**:

1. Show an "Open Campaign Intelligence" button in the shop admin, to admins who may manage the plugin, and only while the plugin has an engine connection.
2. On click, the browser opens a blank tab at once (so that no popup blocker stops it), then asks the shop backend for the link.
3. The shop backend checks the admin's own session, permission and CSRF token, and calls §24 with that admin's email.
4. The browser sets the blank tab's location to `url`. When the call fails, the plugin shows its own error.

```js
button.addEventListener('click', async () => {
  const tab = window.open('about:blank', '_blank');
  if (tab) tab.opener = null;
  const res = await fetch('/shop-admin/smaily-intelligence/console-entry', { method: 'POST' }); // the shop backend, admin session + CSRF
  const { url } = await res.json(); // never logged, never stored
  if (tab) tab.location.href = url;
  else window.location.href = url;
});
```

Do not call §24 without an admin's click. Do not store, log, cache or prefetch the URL. Do not open it in a frame: the console does not run in a frame. **Shopify**: the embedded app opens the link top-level, outside the admin iframe.

**Curl example**:

```bash
curl -X POST https://intelligence.smaily.com/api/v1/console/entry \
  -H "Authorization: Bearer sk_..." \
  -H "Content-Type: application/json" \
  -d '{"email":"owner@shop.example"}'
```

---

### 25. POST /api/v1/ingest/history/progress

**The connector reports where its history import stands** (v1.20.0, INT-185). The store's onboarding reads it: step 3 ("History imported") is done once the start part is in, and the console shows how far the rest has come.

**Terms**:

| Term | Meaning |
| --- | --- |
| **start part** | The whole catalogue, every customer in scope ([§4](#4-post-apiv1ingestcustomers)) and the orders of the last `config.history.start_months` (18) months. |
| **background part** | The rest of the orders, newest first, from the start window back to the horizon. |
| **horizon** | `config.history.horizon_months` (60) months back from now, the same for every sector pack. The connector sends no older order ([§5](#history-horizon)). |
| **history import** | One run of the connector's history sending, named by its `import_id`. "Send history again" in the store's admin starts a new import. |

**URL**: `POST /api/v1/ingest/history/progress`

**Auth**: `Authorization: Bearer sk_...` — the connection's own API key. The store is the API key's store.

**Rate limit**: 100 requests per second per store (the ingest tier).

**When to call**: at each phase change (`started`, `start_part_complete`, `complete`), and at most every 5 minutes while the import runs. Each call carries the counts so far. (v1.28.0) When the import stops before `complete`, call once more with `stop_reason` ([Stopped import](#stopped-import)). (v1.29.0) While the welcome step of the start window ([§21](#21-post-apiv1onboardingstart)) is open, the window shows the progress the engine holds for the store; a plugin that reports `expected` counts lets the window show a percentage.

**Request body**:

```json
{
  "import_id": "mag-2026-10-27-1",
  "phase": "start_part_complete",
  "horizon_start": "2021-10-27",
  "platform_oldest_available": "2013-08-30",
  "entities": {
    "catalog":   { "expected": 3100,  "sent": 3100 },
    "customers": { "expected": 21480, "sent": 21480 },
    "orders":    { "expected": 41200, "sent": 15800, "oldest_sent_at": "2025-04-27" },
    "buyers":    { "expected": 14550 }
  }
}
```

| Field | Type | Notes |
| --- | --- | --- |
| `import_id` | string, 1–128, letters, digits and `. _ : -` only | The connector's own id of this import. A new id is a new import (an explicit "send history again"). Never put an address or any personal data in it. |
| `phase` | `started` \| `start_part_complete` \| `complete` | `started`: the import began. `start_part_complete`: the whole catalogue, every customer in scope (§4) and the orders of the last `config.history.start_months` months are sent. `complete`: every order since `horizon_start` is sent, or every order the platform holds if it holds less. |
| `horizon_start` | date (`YYYY-MM-DD` or ISO 8601) | The oldest order date the connector will send: `now − config.history.horizon_months`. |
| `platform_oldest_available` | date or `null`, optional | The oldest order the platform can give (Shopify without `read_all_orders`: 60 days). Lets the engine say "complete to the platform's limit". |
| `entities.catalog`, `entities.customers`, `entities.orders` | object, required | `sent` (integer ≥ 0, required): rows sent and accepted so far in this import. `expected` (integer ≥ 0 or `null`, optional): the number in scope, counted by the platform; omit it when counting is too expensive. |
| `entities.orders.oldest_sent_at` | date or `null`, optional | The oldest order date sent so far. Newest first, so it moves back in time. |
| `store_config` | object, optional | (v1.21.0) Only on `started`: the platform setup as on the setup exchange ([§1 `store_config`](#store-config)). Send it when `customer_account_scope` changed since the setup exchange; the engine stores it as on §1 (an unknown value is stored as absent, never a `400`). Ignored on the other phases. |
| `stop_reason` | `cancelled` \| `failed` \| `stalled` or `null`, optional | (v1.28.0) The import stopped at `phase` and will send nothing more. `cancelled`: the store's admin cancelled it. `failed`: it ended with an error. `stalled`: the connector saw it make no progress and gave up. Not allowed with `complete`. No other value and no free text ([Stopped import](#stopped-import)). |
| `entities.buyers` | object, optional | `expected` (integer ≥ 0 or `null`, optional): the number of distinct customers with a purchase order (`completed` or `processing`) since `horizon_start`, counted by the platform (one `COUNT(DISTINCT customer)`). With it, the engine can show the store owner what share of the customer base it already knows ("we know N% of your customer base"). Without it, the engine shows only the months that have arrived. |

No date may be more than one day ahead of the engine's clock. Counts and dates only — the body never carries a person's data.

**Response 200 OK**:

```json
{
  "ok": true,
  "stale": false,
  "import_id": "mag-2026-10-27-1",
  "phase": "start_part_complete",
  "start_part_complete_at": "2026-10-27T14:02:11.000Z",
  "complete_at": null,
  "stop_reason": null,
  "stopped_at": null,
  "history": { "start_months": 18, "horizon_months": 60, "order": "newest_first" }
}
```

| Field | Notes |
| --- | --- |
| `stale` | `true` when the call named an earlier phase than the engine already holds for this `import_id`, or (v1.28.0) the import already stopped, or the call is a stop for a `complete` import; nothing changed. |
| `import_id`, `phase` | The import and the phase the engine holds for the store after the call. |
| `start_part_complete_at`, `complete_at` | When the engine first received that phase for this import (engine time), or `null`. A `complete` call also sets `start_part_complete_at` when it is not set. |
| `stop_reason`, `stopped_at` | (v1.28.0) The reason and the engine time of the stop the engine holds for this import, or `null`. |
| `history` | The current `config.history` ([§1](#1-post-apisetupexchange)). |

**Rules**:

1. **Idempotent per `import_id`.** Repeating a call changes nothing but the counts. A phase is never moved back: a call with an earlier phase than the stored one is stale and changes nothing. Each phase's time is the time of the first call that reached it.
2. **One import per engine store.** The engine stores the progress per engine store (tenant) and keeps the store's latest import. A call with another `import_id` — from this connection or another connection of the same store — replaces it and starts over at its phase.
3. **A connector with several engine stores reports each one separately.** A connector that serves several engine stores (for example one engine store per Smaily account) reports each store's import to that store's API key. One call never covers two engine stores.
4. **`complete` implies the start part.** A connector may go from `started` to `complete` directly (a small store).
5. **Send again = a new import.** "Send history again" in the store's admin starts a new `import_id` with `started`. Only a new import, `complete` or a stop after the start part makes the engine analyse the history again; the rows of the background part never do.
6. **A stopped import is over.** (v1.28.0) See [Stopped import](#stopped-import).

**Per connection** (v1.33.0). The engine keeps the progress of each connection separately: a call writes only its own connection's import, and a new `import_id` restarts only that connection. Onboarding waits until every connection that reported `started` has reached `start_part_complete` (or `complete`) and none stopped before it; the full history is complete when every connection's is. Shops of one store can import at the same time.

#### Stopped import

(v1.28.0, INT-225.) When an import stops before `complete` — the store's admin cancelled it, it failed, or it stalled — the connector calls progress once more with the phase the import reached, the final counts and `stop_reason`:

```json
{
  "import_id": "woo-2026-11-04-1",
  "phase": "started",
  "stop_reason": "failed",
  "horizon_start": "2021-11-04",
  "entities": {
    "catalog":   { "sent": 1200 },
    "customers": { "sent": 4000 },
    "orders":    { "sent": 900, "oldest_sent_at": "2026-02-11" }
  }
}
```

1. **The engine stops waiting.** A stop before `start_part_complete` leaves the start part not in: the store's onboarding says that the import stopped, and why, and waits for a new import. A stop after `start_part_complete` keeps the start part in; the engine reads what arrived and does not wait for `complete`.
2. **Nothing moves back.** The stored phase and its time stay. A stop that names an earlier phase than the stored one still stops the import; the stored phase and counts stay.
3. **Final.** Every later call with the same `import_id` — a stop, a phase, `complete` — changes nothing (`stale: true`). To send the history again, start a new `import_id` with `started` (rule 5); it replaces the stopped import.
4. **Never after `complete`.** A stop for an import the engine already holds as `complete` is ignored (`stale: true`). A call with `phase: "complete"` and a `stop_reason` is a `400 validation_failed` that names `stop_reason`.
5. **A fixed list.** `stop_reason` is `cancelled`, `failed` or `stalled`. Any other value is a `400 validation_failed` that names `stop_reason`. The call never carries an error message, a person's name or address, or other free text.
6. **Optional.** A connector that never sends `stop_reason` keeps working as before; its stopped import stays at its last phase.

**Errors**:

| Status | `error` | Meaning |
| --- | --- | --- |
| 400 | `invalid_json` | The body is not JSON. |
| 400 | `validation_failed` | A field is missing or out of range (`details` names it), or (v1.28.0) `stop_reason` is not one of the list or comes with `complete`. Fix the call; do not retry it unchanged. |
| 401 | `unauthorised` | Missing, unknown or revoked key, see [Authentication](#authentication). |
| 403 | `tenant_inactive` | The store is suspended or marked for deletion (§2, §16). |
| 429 | `rate_limit_exceeded` | See [Rate limiting](#rate-limiting). |
| 500 | `db_failure` | The engine did not store the call. Retry with backoff; the call is idempotent. |

**Endpoint map key**: `ingest_history_progress` ([§1](#1-post-apisetupexchange)). A connection set up before v1.20.0 uses the fallback path constant `/api/v1/ingest/history/progress`.

#### Sender rules (one list for WooCommerce, Shopify, Magento and PrestaShop)

1. Read `config.history` from the setup exchange or, before each import, from the ping (fallback when absent: 18 / 60 / `newest_first`).
2. Call progress with `started`.
3. Send the whole catalogue (§3).
4. Send every customer in scope (§4): the customers the connector's contact sync puts into Smaily, plus every customer with an order on or after `horizon_start`. Leave out every other customer. A customer who logs in with marketing consent (§4 group c, v1.23.0) is sent at that login, not in the import.
5. Send orders **newest first**, from now back to `now − start_months`.
6. Call progress with `start_part_complete`, the counts and `oldest_sent_at`.
7. Continue orders newest first down to `horizon_start`, or the platform's limit. Call progress at most every 5 minutes.
8. Call progress with `complete`.
9. Never send an order older than `horizon_start`. The engine does not store it ([§5 History horizon](#history-horizon)).
10. Live events (new orders, customer changes, stock) keep flowing during the import, as before.
11. Send more than one order request per minute: at one 50-order request a minute, 80,000 orders take more than a day. The engine accepts 100 requests per second.
12. (v1.28.0) When the import stops before `complete`, call progress once with the phase reached, the final counts and `stop_reason`: `cancelled` when the store's admin cancelled it, `failed` when it ended with an error, `stalled` when it made no progress and the connector gave up. Send no further call for that `import_id`; to send the history again, start a new import.

#### Without the call

A connector that never calls §25 keeps working. The engine then treats the start part as in when the import has settled (fewer than 50 catalogue, customer and order rows in 15 minutes) and every full month of the last `start_months` — from the store's first order inside the horizon — has orders. A store with fewer than 200 orders inside the horizon needs only the import to settle. When some of those months have no orders, the store can confirm in its console that its history is complete, and the confirmation covers those months. The engine never infers `complete`. An oldest-first sender reaches the start part only after its whole history has arrived.

**Curl example**:

```bash
curl -X POST https://intelligence.smaily.com/api/v1/ingest/history/progress \
  -H "Authorization: Bearer sk_..." \
  -H "Content-Type: application/json" \
  -d '{"import_id":"woo-1","phase":"started","horizon_start":"2021-10-28","entities":{"catalog":{"sent":0},"customers":{"sent":0},"orders":{"sent":0}}}'
```

---

## Appendices

### Appendix A: Pagination (future)

v1.0 does **not** support pagination — all batch endpoints are **single-request, max 100 (50 for orders) per call**. The plugin splits larger batches itself.

v2.0 plans cursor-based pagination for GET endpoints (e.g. `GET /api/v1/customers?cursor=...` for admin UI).

### Appendix B: Webhooks (future)

v1.0 does **not** support webhook back-channel. The plugin polls for data.

v2.0 plans registrable webhooks:
```
POST /api/v1/webhooks
{ "url": "https://shop.com/webhook", "events": ["sync.completed", "recs.updated"] }
```

JSON schema (reserved for v2):
```json
{
  "webhook_id": "wh_uuid",
  "event_type": "sync.completed",
  "tenant_id": "tnt_uuid",
  "occurred_at": "2026-05-19T10:15:23Z",
  "data": { }
}
```

HMAC signature in the `X-Smaily-Signature` header.

### Appendix C: Multi-tenant single-WP (future)

v1.0 = **1 plugin = 1 tenant**. The plugin's WordPress options table stores only one `api_key` + `tenant_id`.

v2.0 plans multi-tenant single-WP (agencies + WPMU + WC Multistore). The API design (setup-token + tenant-bound config) already supports this.

### Appendix D: Curl examples

**Test connection**:
```bash
curl -X GET https://intelligence.smaily.com/api/v1/ingest/ping \
  -H "Authorization: Bearer sk_..."
```

**Catalog upload**:
```bash
curl -X POST https://intelligence.smaily.com/api/v1/ingest/catalog \
  -H "Authorization: Bearer sk_..." \
  -H "Content-Type: application/json" \
  -d '{
    "products": [
      {
        "event_id": "b3f1a2c4-4e1c-4d8a-9b2f-7e3d1a6c8b9e",
        "sku": "TEST-001",
        "name": "Test Product",
        "category_path": "test",
        "price": 9.99,
        "in_stock": true,
        "product_url": "https://example.com/test"
      }
    ]
  }'
```

**Browse event**:
```bash
curl -X POST https://intelligence.smaily.com/api/v1/ingest/browse \
  -H "Authorization: Bearer sk_..." \
  -H "Content-Type: application/json" \
  -d '{
    "events": [
      {
        "event_id": "7d8f3a2b-4e1c-4d8a-9b2f-7e3d1a6c8b9e",
        "session_id": "test_session_001",
        "event_type": "product_view",
        "sku": "TEST-001",
        "event_ts": "2026-05-19T10:15:23Z",
        "source": "plugin_woo"
      }
    ]
  }'
```

### Appendix E: Changelog

**v1.0.0** (2026-05-19) — Initial stable release.
- 10 endpoints documented
- URL namespace + cookie names finalized
- Plugin-agent feedback integrated (`event_id` idempotency, `compare_price`, multilingual, GDPR endpoint set, `smaily_rec` parameter, rate limit + `Retry-After`)
- Attribution flow documented (within `/api/v1/ingest/orders`)
- Retroactive session binding documented (within `/api/v1/ingest/browse`)
- GDPR endpoint set (export, delete, opt-out)

**v1.0.0 — 2026-05-22 documentation update** (no breaking changes):
- Translated to English
- Added document-sync header note (this contract lives in two repos)
- Added §7 [Idempotency](#idempotency) covering both natural-key UPSERT (Layer 1) and `event_id` deduplication (Layer 2)
- Extended `event_id` documentation: catalog/customers/orders endpoints now show it explicitly (optional); browse continues to require it
- Corrected dedup window: 90-day permanent (via `ingest_event_log` table), not 60-minute (the earlier draft pre-dated the migration 0025 implementation)
- Added 11th endpoint key to setup-response example: `recommendations_preview`, `recommendations_issue` (previously omitted from the map — the endpoints existed but weren't surfaced)
- Renamed setup-response endpoint map keys to use `ingest_*` / `customer_*` / `recommendations_*` prefixes consistently (e.g. `catalog` → `ingest_catalog`) — the plugin can now read `endpoints[ingest_catalog]` rather than constructing paths
- Added note on engine version consistency (single ENGINE_VERSION env var feeds both HTTP header and Smaily contact-sync payload)
- Added note on consent (Smaily is source of truth; engine accepts but doesn't gate on consent fields)

**v1.0.0 — W1 idempotency contract sync** (no breaking changes for plugin clients; no prior consumers of the removed path):
- **Per-item `event_id` dedup on all four ingest endpoints.** Each `products[]` / `customers[]` / `orders[]` / `events[]` object may carry its own `event_id`; dedup is per item, including intra-batch duplicates (first occurrence `processed`, second `deduplicated`). Engine commit `1c9b4e9`.
- **Integer `processed` / `deduplicated` counts** replace the old boolean `{"deduplicated": true}` retry response, plus an optional `"deduplicated_all": true` flag for a pure no-op retry. §7 and all four endpoints' Layer-2 response examples updated accordingly.
- **Wrapper-level `event_id` removed** (no consumers — plugin ingest had no prior clients; MiuMjau flows through the admin CSV path). A stray top-level `event_id` is now silently ignored (Zod strips it); there is no whole-request boolean short-circuit. Engine commit `01b7950`.
- Added **Implementation status** notes to §4 Customers and §5 Orders: the engine currently accepts single-object payloads; `customers[]` / `orders[]` batch arrays are target state for W4 / W5. (The `products` → `items` catalog wrapper-key correction remains a separate tracked item.)

**v1.0.0 — W2 catalog field expansion** (no breaking changes for the plugin — it already sends the full field set):
- **Catalog ingest expanded to the full §3 field set**, mapped through a shared `ProductSchema` + `toCatalogInsert()` (single source of truth for plugin ingest + admin CSV). Engine commits `b5b1295`, `81b0936`.
- **Wrapper renamed `items[]` → `products[]`** (clean break; an `items[]`-wrapped payload now fails validation). Engine commit `b5b1295`.
- **Multilingual** `name` / `description` / `product_url`: `string | {lang: string}`; string wrapped as `{default}`, object stored in the `*_i18n` JSONB column + a representative plain scalar; `description` truncated to 500/language.
- **`external_id` + `raw_attributes` columns added** (migration `0026`, additive/nullable). `raw_attributes` is raw-store only (the AI wizard / `unmapped_attributes` is not implemented).
- **`compare_price` / `on_sale_until` accepted and stored** (store-only; sale-display math is W3).
- **`product_url` (required + non-empty) and `in_stock` (required) tightened** to match spec §3, per F3-17 (the plugin always sends both). Empty `product_url` fails loud (400) rather than falling back to `product_base_url + sku`. This brief's commits.
- §3 response example corrected to the real shape `{ok, processed, deduplicated, errors}` (removed `created`/`updated`/`skipped`/`unmapped_attributes`/`request_id`); documented all-or-nothing validation and the scalar-only `image_url` limitation.

**v1.0.0 — W3 price rationalization** (no breaking changes for the plugin — it already sends `compare_price`/`on_sale_until`):
- **`discount_price` / `discount_until` removed**; `compare_price` / `on_sale_until` are now the canonical sale fields. Engine commit `2cd7d26` (migration `0028` drops the old columns; `0027` backfilled).
- **Sale semantics = `compare_price > price`** (D2 Variant 1, Shopify): savings = `compare_price - price`; null / equal / less than `price` → no sale (no strikethrough, no negative savings). Engine commit `3aa5707`.
- **`on_sale_until` is informational only** — stored, does not gate sale display.
- **Smaily contact-sync slot renamed** `rec_N_discount_price` → `rec_N_compare_price` (clean rename, no alias; value from `compare_price`). Engine commit `3aa5707`.
- **Admin/plugin validation aligned (N-4a)**: the admin CSV path now also requires `product_url` (non-empty) + `in_stock`, matching `ProductSchema`. Engine commit `852ea04`.
- ⚠️ **Migrating legacy `discount_price` is NOT a literal copy** — see [Appendix F: Migration notes](#appendix-f-migration-notes) (N-6 semantic inversion).

**v1.0.0 — W4 customers email-first identity** (plugin sends batch + email; the 3.3 customers contract):
- **`smaily_contact_id` dropped — `email` is the identity (D1)**. UPSERT by `(tenant_id, email)`; email lowercased on ingest, matched case-insensitively. Engine commits `04ac1ad`, `f8494ea` (migrations `0029` add `(tenant_id,email)` unique + columns; `0030` drops `smaily_contact_id`).
- **Batch wrapper**: `{ customers: [...] }`, 1..100 per request. Non-array / empty / >100 → 400 (wrapper all-or-nothing). Engine commit `76a7a64`.
- **D6 per-item `errors[]`**: each item is processed / deduplicated / error; partial success (valid items written when others fail); a rejected item's `event_id` is not registered (corrected retry processes); response `{ok, processed, deduplicated, errors:[{index,email?,field,message}]}` (+ `deduplicated_all`); invariant `processed + deduplicated + errors.length == total`. Engine commit `76a7a64`. (This is the canonical D6 shape; catalog/browse retrofit is N-7.)
- **Consent removed entirely** — `consent.*` is no longer accepted, stored, or processed (Smaily owns consent).
- **N-8**: `country` / `language` stored as-sent, not strictly ISO-validated.
- This sync commit reconciles §4 with the above.

**v1.0.0 — N-7 catalog + browse D6 retrofit** (catalog: no behavior change beyond per-item errors; browse: `event_id` now required):
- **Catalog + browse converted from all-or-nothing to D6 per-item `errors[]`** — an invalid item goes to `errors[]` (`{index, sku?, field, message}` for catalog; `{index, field, message}` for browse) and the valid items in the same batch still process. The wrapper stays all-or-nothing (non-array → 400). Engine commits `63d0332` (catalog), `731510a` (browse).
- **Browse `event_id` optional → required** — browse has no Layer-1 natural-key fallback, so a missing `event_id` is now a per-item error (was a silent no-dedup insert). The one behavior change in N-7.
- **All four ingest endpoints now share the D6 contract** (`{ok, processed, deduplicated, errors[]}` + `deduplicated_all`, invariant `processed + deduplicated + errors.length == total`). The plugin can consolidate to a single shared D6 flusher.
- This sync commit reconciles §3 + §6 with the above.

**v1.0.0 — §6 browse event-type extension** (additive; no breaking change):
- **`checkout_start` + `checkout_complete` added to the browse `event_type` enum** (Zod + the DB CHECK constraint, migration `0031`). **Accept + store only** — persisted as ordinary browse events; no checkout-specific logic (abandonment detection, checkout-driven recommendations) yet. Unknown event types are still rejected per-item.
- **`source` documented as optional, default `web`** (the engine schema has `.default('web')` — the spec previously marked it required). Doc aligned to the lenient engine.

**v1.0.0 — W5 orders batch + D6 + async attribution** (the 3.3 orders contract):
- **Orders single-object → batch**: `{ orders: [...] }`, 1..50 per request; non-array / empty / >50 → 400 (wrapper all-or-nothing). Engine commit `343773f`.
- **Email customer reference** (W4 identity): `customer_email` required, lowercased, auto-creates the customer (race-safe). Order natural key is `(tenant_id, external_order_id)`.
- **Rich fields**: `status` (required enum), `currency` (default EUR), `smaily_rec_ctx`, per-line `discount_amount` — migration `0032`. Engine commit `328bccb`.
- **D6 per-item `errors[]`** `{index, external_order_id?, field, message}`; response `{ok, processed, deduplicated, errors}` (+ `deduplicated_all`); invariant `processed + deduplicated + errors.length == total`. Removed the stale `created`/`updated`/`skipped`/`request_id`/`{deduplicated:true}` boolean.
- **Items fully replaced** on re-ingest of an existing `external_order_id` (order is the dedup unit).
- **Attribution is async** (N-10): the ingest route stores attribution signals; the `process-order-attributions` cron computes `rec_attribution` afterward via the unchanged 4-step matching. **No attribution counts in the ingest response** (the old inline `attribution_resolved`/`attribution_control` were aspirational). `smaily_rec_ctx` stored + available, not yet consumed by matching. Engine commit `e06a002`.
- **Customer-UPSERT fixes** (plugin path aligned to admin): Bug 1 — sparse guest UPSERT now `COALESCE(EXCLUDED.x, existing)` so it **preserves** the registered profile (was NULL-wiping it); `first_seen_at` → `LEAST`. Bug 2 — orders auto-create uses `ON CONFLICT (tenant_id,email) DO NOTHING` (was select-then-insert → concurrent-first-order 500). Engine commit `984dab0`.
- This sync commit reconciles §5 with the above.

**v1.0.0 — final spec cleanup: `request_id` + GDPR consent** (documentation-only; no code/schema change):
- **`request_id` removed from every response example where the engine does not emit it** — §7 merge (200 + 404), §9 delete, §10 opt-out, and the generic error / 429 / validation examples. Curl-verified: only `/api/setup/exchange` emits a `request_id` (a `req_…` UUID); §1's examples keep it and a scope note now states the v1 ingest/customer/identity endpoints do not. (§3/§4/§5 were already cleaned during their syncs.)
- **§8 GDPR export `consent.*` removed** — the engine does not store consent (W4 dropped it; Smaily owns it); a `consent` object in the export example was misleading for a compliance reader. Added an explicit "consent is not exported" note.
- **§8 export example replaced with the real curl-verified body** — confirmed **email-only identity** (no `smaily_contact_id`); dropped the non-existent `rec_attribution` array and its retention-policy line (the engine's export omits attribution); `order_items` documented as a **top-level** array (not nested under `orders`); added `visitor_tokens`; `customer` shown as the full row. Empty-data example aligned to the real top-level keys.
- After this pass the spec is reconciled doc-wide: no response example shows `request_id` as emitted outside setup/exchange, and no `consent.*` / `smaily_contact_id` survives where it would mislead.

**v1.1.0** (2026-07-07) — **Automations config API (T2)**. MINOR bump per the [Versioning](#versioning) rule (new endpoints; backward-compatible — nothing existing changed shape):
- **Three new endpoints, §11–§13**: `GET /api/v1/automations/catalog` (sector-filtered trigger catalog + `language_modes` + stable `docs` help URL), `GET /api/v1/automations/config` (current rows incl. read-only `configured_via` + `updated_at`), `PUT /api/v1/automations/config` (full-selection UPSERT, 1..50 rows, all 8 row fields required, `configured_via='plugin'`, never deletes rows). Auth = the same tenant API key as ingest; rate limit = 100 req/s (`rate_limit_other`; the `/api/v1/automations/` prefix is now registered in the limiter — previously the routes' limit checks were no-ops because the prefix was missing, so the documented 429 could never fire).
- **Setup-exchange endpoints map gains `automations_catalog` + `automations_config`** (new `automations_*` prefix in the map convention). Existing connections keep their exchange-time map without these keys — the plugin's fallback path constants cover that (see the "Map age" note in §1).
- **PUT 422 shape is now indexed, D6-style**: `{error: "validation_failed", errors: [{index?, trigger_key?, field, message}]}` — replaces the Zod `flatten()` `details` object, which collapsed every row error under one `fieldErrors.configs` key and made field-level display impossible. Wrapper-level failures return `field: "configs"` with no `index`. Unlike ingest D6, validation is **all-or-nothing** (422 = nothing written). Engine commit `c16377e`.
- This resolves the plugin-team T2 gap brief (`CODE_BRIEF_T2_automations_contract_gaps.md`): §11–§13 document live behavior (`app/api/v1/automations/*`, `lib/automations/config-schema.ts`), verified against code, not the plan.

**v1.2.0** (2026-07-07) — **`recipe_en` on §11 catalog triggers**. MINOR bump per the [Versioning](#versioning) rule (new optional field; backward-compatible — nothing existing changed shape):
- **Every `triggers[]` item now carries `recipe_en`** alongside `recipe_et` (pilot feedback 2026-07-07: a WooCommerce store with an English admin locale saw the Estonian-only recipe). Content-equivalent English recipe, same guidance as `recipe_et`; `name_*` / `description_*` were already bilingual.
- Plugin side: treat `recipe_en` as optional and fall back to `recipe_et` when absent (an older engine won't send it).

**v1.3.0** (2026-07-10) — **Product-level soft removal + `tags.product_id`**. MINOR bump per the [Versioning](#versioning) rule (new endpoint + new optional field; backward-compatible — nothing existing changed shape). PRO-1229 / PRO-1228:
- **New endpoint [§3b `POST /api/v1/ingest/catalog/remove`](#3b-post-apiv1ingestcatalogremove)** — tombstones all SKUs of a product (`in_stock=false` + `recommendable=false`) by parent `product_id`, for platform hard-deletes where the webhook gives only the product id. **Soft only:** catalog rows are never hard-deleted (retained as a learning corpus; GDPR / offboarding is the sole hard-delete path). Idempotent; response `{ok, removed_products, rows_tombstoned, not_found}`.
- **`tags.product_id` documented** (§3 identity) — the platform parent product id, shared by a product's variants; consumed by §3b removal and future cross-variant grouping. Shopify emits it (PRO-1226); Woo (PRO-1224) / Magento follow.
- **Lifecycle bullet clarified**: removal is always *soft*; a product-`delete` webhook is a best-effort fast-path; the **periodic full re-sync is the reconciler** (still no delete-by-absence, no full reconcile).
- **Setup-exchange `endpoints` map gains `ingest_catalog_remove`** (§1) — plugins discover the new endpoint via the map; older installs whose exchange-time map predates it use the absolute path.
- **Merchant-SKU placement clarified** (§3 identity): if ever sent, the merchant SKU goes in `tags.merchant_sku` — never in `external_id` (which carries the platform variant id and drives collision detection). Not consumed by the engine today.
- Plugin side: subscribe the platform product-delete webhook and forward the parent product id to §3b — no local SKU map needed. An older engine returns 404 on this path; treat its absence as "not yet available."

**v1.4.0** (2026-07-10) — **Order amount semantics (gross/tax-inclusive) + `plugin_magento` source constant + browse profiling opt-out documented**. MINOR bump per the [Versioning](#versioning) rule (wire shapes unchanged; normative tightening of amount semantics + additive source constant + documenting existing opt-out behavior). PRO-1202:
- **§5 "Amount semantics (tax basis)" block added** — all money fields on the orders endpoint are normatively **gross (tax-inclusive)**, in the order's `currency`: what the customer actually paid. `total_amount` = grand total as charged (products + shipping + tax − discounts); `line_total` / `unit_price` / `discount_amount` on the same gross basis. Per-platform sender rules documented (Shopify `taxes_included` handling, Woo `get_total() + get_total_tax()`, Magento `row_total_incl_tax`). Sender invariant `Σ items[].line_total + shipping ≈ total_amount` (± rounding; engine may monitor drift, does not reject). The engine stores amounts as sent and never recomputes tax; wrong-basis rows are corrected by re-syncing the affected orders (re-ingest fully replaces line items). `total_amount` / `unit_price` / `line_total` field notes updated accordingly.
- ⚠️ **Woo sender remediation + one-time MiuMjau order re-sync required for the gross basis (tracked in Woo Connect PRO-1241)** — bare `get_total()` is net, i.e. the wrong basis.
- **§6 `source` constants gain `plugin_magento`** (after `plugin_shopify`); documented that the engine stores `source` as an opaque label (not enum-validated) — senders must use their listed constant so per-source analytics stay clean.
- **§6 profiling opt-out (Art 21) enforcement documented** (existing engine behavior, now normative): an opted-out (§10) customer is never bound at browse ingest on any resolution path (visitor token, email, external_id) — the event is stored anonymous and excluded from retroactive binding. Enforcement is engine-side because the visitor token is engine-issued. Sender-side anonymous mode (omit identity hints when profiling consent is absent) documented as a recommended, complementary data-minimization layer.
- **Document sync list gains the Magento Connect repo** (`magento-connect/docs/RECENGINE_API_CONTRACT.md`) as the 4th byte-identical consumer.

**v1.4.1** (2026-07-12) — **`tags.product_id` example + live consumption, and Magento product-identity rule**. PATCH bump per the [Versioning](#versioning) rule (documentation-only; no new endpoint and no new wire field — `tags.product_id` was already introduced optional in v1.3.0, and `tags` is free-form). PRO-1228 / PRO-1267:
- **§3 `tags` example gains `product_id`**, and the identity bullet now states cross-variant grouping is **live**: the engine groups catalog variants sharing `tags.product_id` into a product family for cross-variant cadence + `sample_to_full` (PRO-1227, engine commit `d668108`; was documented as "future" in v1.3.0). `sku` stays the variant key, `external_id` the variant id. Shopify (`9a6ca9f`) and Woo now emit `tags.product_id`; Magento follows with its canonical-key work.
- **§3 Product identity gains an explicit Magento rule** — Magento's catalog `sku` field *is* the platform-canonical key (Magento enforces SKU mandatory + store-unique); `mag-<entity_id>` is a fallback only when the SKU field is empty. Clarified that the "never the merchant SKU field" rule is Shopify/Woo-specific. Order lines read `getSku()`; the fallback must be applied identically on catalog + order lines for an empty-SKU product (Magento Connect follow-up, PRO-1267).

**v1.5.0** (2026-07-17) — **`POST /api/v1/notifications/ingest` (Notifications 2.0 external HTTP ingest)**. MINOR bump per the [Versioning](#versioning) rule (new endpoint; backward-compatible — nothing existing changed shape). PRO-1438, contract locked PRO-1444 (2026-07-17):
- **New endpoint [§14](#14-post-apiv1notificationsingest)** — lets an authenticated caller (Connect plugin, Smaily core, any future service) push notification events into the merchant's console notification drawer. Same bearer auth as every other ingest endpoint (`tenant_api_keys`), same 100 req/sec tier, `{events: [...]}` wrapper (1..50, all-or-nothing) with D6 per-item `errors[]` inside.
- **Registry-gated, fail-closed**: a `type` must already exist in the engine's `notification_types` table with `source_kind` `external`/`both` — unknown type → per-item `400 unknown_notification_type`; a registered-but-internal-only type → per-item `403 type_not_externally_allowed`. No accept-with-default-config path. Registering a new externally-fireable type is an engine-side ops/SQL task.
- **`tenant_id` and `audience` are never read from the body** — always the authenticated tenant, always forced to `merchant`. An external caller can never address another tenant or create an operator/system-wide notification.
- **Idempotency is upsert-on-open-dedupe**, not the Layer 1/Layer 2 scheme used by the bulk ingest endpoints ([Idempotency](#idempotency)): resending the same `(type, dedupe_key)` for a tenant updates the still-open notification in place instead of creating a duplicate drawer entry.
- **Setup-exchange endpoints map gains `notifications_ingest`** (§1) — existing connections whose exchange-time map predates this key fall back to the plugin's own path constants, same "map age" behavior as every prior additive key.
- No consumer calls this yet (no plugin/Smaily-core caller exists at lock time) — documented ahead of any integration so the contract, not a specific caller's behavior, is the source of truth from day one.

**v1.6.0** (2026-07-21) — **`tags.category_defaulted` on catalog ingest, and a deprecation notice for browse `customer_email`**. MINOR bump per the [Versioning](#versioning) rule (new optional field + a wording-only deprecation notice; nothing existing changes shape or behavior). PRO-1500, Erkki-approved 2026-07-21:
- **§3 new optional catalog field [`tags.category_defaulted`](#category-defaulted)** — `"true"`, omit-on-false. Marks a row whose `category_path` is a **placeholder** (a store default-category fallback, or a delete-tombstone row synced with *some* category) rather than real taxonomy. Engine behavior: `lib/ingest/attribute-mapping.ts` `mapRawAttributes()` gains a `categoryDefaulted` parameter that skips every category-**slug**-keyed derivation (species-from-category, `category_canonical`, replenishable-from-category) for such a row; **name**-keyed derivations (species/life-stage-from-name, brand) are unaffected, and explicit tenant-sent tags still always win. A row left without `category_canonical` this way stays eligible for the nightly AI category sweep (verified against `lib/catalog/category-sweep.ts` / `lib/catalog/tag-meta.ts` `needsCategorySweep()` — its selection is keyed only on `category_canonical` + `_tag_meta`, so it already includes these rows without any change). Evaluated fresh per upsert from the request's own `tags` — omitting the flag on a later sync (once a real category is known) re-enables normal derivation for that sync, with no stored state to reset.
- **§6 `customer_email` on browse events marked deprecated for client-originated senders** (documentation only in this release — no code change, no accept-and-ignore yet): no legitimate client-side producer exists, the field is spoofable from browser JS, and the supported logged-in-identity path is the visitor-token cookie + [§7 `identity/merge`](#7-post-apiv1identitymerge). Server-side senders (Make-flow style) may keep sending it during the grace period.

**v1.6.0 — §7 merge response example correction** (documentation-only; no code/schema change). PRO-1533:
- **Removed the non-existent `browse_events_already_bound` field** from the §7 `identity/merge` response example and idempotency note — the route (`app/api/v1/identity/merge/route.ts`) only ever returns `browse_events_updated` / `visitor_tokens_bound` / `session_history_days`; a repeat merge reports `browse_events_updated: 0` rather than a separate already-bound count.

**v1.7.0** (2026-07-23) — **§3 optional `currency` catalog field, and §6 `smaily_rec_id`/`smaily_ctx` browse-attribution-hint deprecation shipped as accept-and-ignore**. MINOR bump per the [Versioning](#versioning) rule (new optional field; and a behavior change confined to two fields with a verified-zero-effect fallback, wire-compatible — nothing existing changes shape). PRO-1524, PRO-1465, Erkki-approved 2026-07-23:
- **§3 new optional catalog field `currency`** (ISO 4217, loosely validated — 3 uppercase letters; default `EUR`) — mirrors `orders.currency` (migration `0032`). Stored on `catalog.currency` (migration `0079`, `NOT NULL DEFAULT 'EUR'`, same pattern as orders). One currency per tenant remains the assumed model. `lib/ingest/catalog-schema.ts` `toCatalogInsert()` omits the key entirely when the sender doesn't send it, so the DB default applies and the write stays safe even mid-deploy, before the migration lands.
- **§6 `smaily_rec_id` / `smaily_ctx` marked deprecated, accept-and-ignore, effective immediately (no grace period needed)** — both are client-originated cookie-echoes and the browse-event fallback they fed (`match-purchase-to-rec.ts` step 4) has never fired in production; real rec-link attribution runs on the order-level cookie→order path (§5) and identity on the visitor-token path. `app/api/v1/ingest/browse/route.ts` still accepts both fields (no validation error) but no longer writes them into `browse_events`. `browse_events.smaily_rec_id` is now always inserted `NULL` (column kept — still read by the same dormant fallback); `browse_events.smaily_ctx` is dropped from the schema (migration `0080`) — grep-verified zero readers anywhere in the engine.
- Unlike the v1.6.0 `customer_email` precedent (documentation-only, code deferred), this release ships the code change in the same commit as the doc update — there is no working behavior to preserve during a grace period, so accept-and-ignore is effective for every sender immediately.

**v1.7.0 — errata: §5 attribution ladder + example value fixes** (documentation-only; no code/schema change beyond what PRO-1524's follow-up batch also shipped — see below). PRO-1524:
- **§5 "Matching steps" corrected to match the actual code** — two stale claims fixed: (1) the lookback window was documented as "the last 7 days" but the code (`DEFAULT_MATCH_WINDOW_DAYS`) has been **30 days** since 2026-06-30 (tenant-overridable via `tenant_settings.attribution_match_window_days`); (2) step 3 was mislabeled as a `session_id`-gated `browse_events` lookup — the actual 3rd mechanism is an email **`click`** lookup (`customer_email`/`email_events`), unconditional on `session_id`. The former 4th-priority `browse_events`/`smaily_rec_id` fallback (already documented as permanently dormant in the v1.7.0 entry above) is removed in this same batch (`lib/engine/attribution/match-purchase-to-rec.ts`, migration `0081` — drops `browse_events.smaily_rec_id`); the ladder is now the 3 mechanisms that actually run, plus `control_purchase` / `assisted_open` on no match.
- **§6 request-body example (`"smaily_rec_id": "rec_abc123"`) and the identical §5 example fixed to a format-valid UUID** — the placeholder value would fail both routes' actual `z.string().uuid()` validation.

**v1.7.0 — errata: dead `session_id` field-reference note + URL-parameters example correction** (documentation-only; small internal-only code cleanup alongside — no wire/schema change). PRO-1544:
- **§5 `session_id` field-reference row corrected** — was described as "used for retroactive attribution"; the browse-event/`session_id` matching step it fed was already removed in PRO-1524, so it has been accept-and-ignore (stored on the order, not read by the matcher) since then. The internal-only `ProcessOrderInput.session_id` field that carried it into the now-removed matching step is deleted accordingly (`lib/engine/attribution/types.ts`, and its two callers); the wire field is unchanged — orders ingest still accepts and stores `session_id` on the order.
- **"URL parameters (on campaign links)" example corrected** — showed a stale `utm_campaign=welcome_series` param (removed from `lib/sync/url-builder.ts` before this contract was written) and was missing the real `utm_medium=email` param. Example now matches `buildPersonalizedProductLink()`'s actual output. Also brought the `smaily_rec` placeholder value in line with the same-day §5/§6 fix above (`rec_abc123` → the format-valid UUID `3fa85f64-5717-4562-b3fc-2c963f66afa6`) — the actual field is a `recommendations.rec_id` UUID, and the example should read consistently with every other `smaily_rec_id`/`smaily_rec` example in this document.

**v1.8.0** (2026-07-30) — **§5 return signals: `items[].returned_at` documented, two optional reason fields added, full refunds derived engine-side**. MINOR bump per the [Versioning](#versioning) rule (new optional fields; backward-compatible — nothing existing changes shape). PRO-1597, Erkki-approved 2026-07-30, research `docs/RESEARCH_return_reason_ingest.md`:
- **`items[].returned_at` is now documented** (§5 field reference + the new "Return signals" block). It is not new — the route has accepted it since the first release and it appeared only inside a GDPR-export example — but no sender has ever sent it, so every `returned_at` in production was NULL and its four consumers (180-day same-SKU suppression, the fit-anxiety learner, the `not_returned` trigger anchors) were inert.
- **Two new optional line fields: `return_reason_standardised`** (7-value engine-owned enum: `size_small` / `size_large` / `not_as_pictured` / `defect` / `wrong_item` / `changed_mind` / `other`) **and `return_reason_raw`** (verbatim platform string, ≤500 chars, diagnostic-only, merchant/system note only — never the buyer-written `customerNote`). Stored on `order_items` (migration `0082`, both nullable). **No engine consumer exists yet** — the fashion return-recovery family is separate later work; this release is contract + storage so the signal can start accumulating.
- **Never-reject rule, normative**: an unrecognised `return_reason_standardised` is stored as `other` with the original string preserved in `return_reason_raw` — it does not fail the item, the order, or produce an `errors[]` entry. The wire type is a plain string, not a closed enum, precisely so widening the vocabulary later is an engine deploy with no plugin release. Senders must not validate against a closed copy of the list. An over-long `return_reason_raw` is truncated, not refused.
- **Engine-side full-refund derivation (behavior change, no wire change)**: an order arriving with `status: "refunded"` now has **every line stamped returned** at the order's own `ordered_at`. Senders need not send `returned_at` for a full refund; an explicitly sent `returned_at` always wins. `ordered_at` rather than ingest time is deliberate — items are fully replaced on re-ingest, so a `now()` derivation would move the date on every re-sync and a full historical re-sync would restamp old refunds as fresh returns. Senders **SHOULD** still send per-line `returned_at` for **partial** returns, which order status cannot express (a WooCommerce partial refund does not change the order status at all).
- **Expectation-setting, stated in §5**: return signals are best-effort and **forward-only**. Many stores process refunds off-platform and will send nothing; WooCommerce has no returns concept in core. The engine degrades gracefully on NULL (no return recorded = kept). Both consumers are windowed (180 d / 365 d), so no historical backfill is expected — and an early low return rate should not be read as a real one.
- ⚠️ **Sender obligation**: because items are fully replaced on order re-ingest, a later sync of a returned order that omits these fields erases the return. Only the derived full-refund case is self-healing.

**v1.8.0 — errata: §5/§6 `smaily_rec_id` is a UUID, not a free string** (documentation-only; no code/schema change — the contract is being aligned to validation that has been live since the first release). PRO-1713, raised by the WooCommerce plugin team:
- **§5 and §6 field-reference rows retyped `string` → `UUID v4 string`.** Both routes have always validated the field with `z.string().uuid()` (`app/api/v1/ingest/orders/route.ts`, `app/api/v1/ingest/browse/route.ts`); the contract's plain-`string` typing invited senders to forward whatever the cookie held. Every example value in this document was already a well-formed UUID (fixed in the v1.7.0 errata batch), so the tables were the last place still saying otherwise.
- **§5 gains a normative note on the cost of a bad value** ([`smaily_rec_id` is UUID-validated](#rec-id-uuid-validation)): a malformed value fails per-order validation, so the **whole order** is rejected into `errors[]` and not written — the order's revenue is lost to the engine, not merely its attribution. This is the ordinary per-order rejection path (batch continues, `event_id` not registered, corrected retry writes normally), but it is worth stating because senders reasonably assume an optional attribution hint degrades to "no attribution" rather than "no order". **Sender rule stated explicitly**: omit the field when there is no cookie or the cookie is not a well-formed UUID; never send `""`.
- **§6 row notes that the deprecated field is still validated** — accept-and-ignore (v1.7.0) means the value is never persisted or consulted, but a malformed value still fails that event's validation. Omitting it is the only fully safe option.
- No semantics change and no code change: this errata documents enforced reality. Widening the validation was considered and **not** done — the field is a `recommendations.rec_id` lookup key, and a loose type would only move the failure to a silent no-match.

**v1.8.0 — errata: §2's `403 tenant_inactive` now actually happens** (documentation-only on the wire — the response shape is unchanged from what this contract has always specified; the engine side gained the tenant state that can produce it). PRO-1690:
- **The documented response was, until now, unreachable.** No engine code path emitted `tenant_inactive` and `tenants` had no status column: deactivating a tenant meant revoking its API keys one at a time. The engine now has an operator suspension state, so the response is real.
- **Scope stated explicitly in §2**: it applies to every API-key-authenticated endpoint (§2–§14), because enforcement sits at the shared authentication step rather than per route. The body is byte-identical everywhere.
- **No new error code, field or status.** Suspension reasons (billing vs. abuse) are an engine/merchant-console distinction and are deliberately NOT exposed on the wire — a sender's correct reaction is the same either way.
- **Sender obligation restated**: `403 tenant_inactive` is non-retryable, like `401`. A plugin that backs off and retries will simply keep failing.

**v1.8.1** (2026-08-06) — **§2's `403 tenant_inactive` extends to purged/offboarded tenants**. PATCH bump per the [Versioning](#versioning) rule (no new endpoint, no new field, no shape change — a fix to *which engine states* emit a response this contract already specifies). PRO-1820, Erkki-approved 2026-08-06:
- **The gate read only one of the two deactivation stamps.** A GDPR-purged (offboarded) tenant's API key kept authenticating, so a plugin that outlived its purge re-created customer and order rows inside a tombstoned tenant — observed in production on 2026-08-04 for two tenants purged on 2026-07-30. Both key-resolution paths (per-connection keys and the legacy single-key fallback) now carry the tombstone, and the shared authentication step refuses it.
- **Deliberately the SAME response, not a new one.** A purged tenant answers byte-identically to a suspended one, `"tenant_status": "suspended"` literal included. That field is a fixed string, never a state discriminator — senders must not branch on it. The plugin contract gains no state: a sender's correct reaction (stop sending, surface an admin notice, do not retry) is already the documented one.
- **Nothing to implement plugin-side.** A plugin that already handles `403 tenant_inactive` per the §2 sender rule is correct as-is. The semantics are informational: unlike suspension, a purge is permanent — the credentials cannot be revived by any key, setup token or regenerate flow (PRO-1820 closed those mints on 2026-08-05), and data sent after the purge is rejected at the gate and never stored.

**v1.8.2** (2026-10-02) — **§6/§7: one customer per visitor token**. PATCH bump per the [Versioning](#versioning) rule (no new endpoint, no new field, no shape change — a fix to *which rows* the engine binds). PRO-3649, Erkki's decision 2026-10-02:
- **The gap.** A campaign or other link can set the visitor-token cookie. The identity merge bound the token's browsing history — retroactively too — to whoever logged in next on that device, and the browse ingest did the same whenever an event carrying the token resolved a customer. One person's browsing could land on another customer's profile, and a shared link could push invented browsing onto someone else.
- **The rule.** Once a visitor token is bound to a customer, the engine never binds that token's browsing (past or future) to a different customer. The first binding wins; no age limit. An unbound token binds as before; the same customer with their own token behaves as before.
- **What still binds.** The merge's `anon_session_id` and the browse event's own `customer_email` / `external_id` resolution are unchanged — only the token-based binding is refused.
- **Nothing to implement sender-side.** Request and response shapes are unchanged; a refused token binding reports `0` in the existing counts, not an error.

**v1.8.2 — clarification: §13 cannot switch real sends on** (no new endpoint, field, status or shape). PRO-3705, Erkki's decision 2026-10-02:
- **The rule.** For the pilot, consent for engine-sent emails is the merchant's written yes plus a Smaily operator switching real sends on in the engine admin. A §13 row with `enabled: true` + `test_mode: false` is stored with `test_mode: true` unless the trigger already sends to real customers; the rest of the row is stored as sent and the response stays `200 {ok, upserted}`.
- **What the plugin sees.** §12 returns the stored state, so after such a save the row reads `test_mode: true`. The plugin's UI should show the §12 state, not its own request.

**v1.8.3** (2026-10-05) — **§3/§3b: catalog sync lifecycle**. PATCH bump per the [Versioning](#versioning) rule (no new endpoint, no new field, no shape change — the contract now states the sync pattern the plugins already follow). PRO-3740, Erkki's decision 2026-10-04:
- **The gap.** §3 called a periodic full re-sync "the reconciler" and §3b said to keep sending the full catalog "on your normal cadence". The intended pattern is different, and the WooCommerce plugin already follows it; the Magento connector drops its extra nightly full re-sync (PRO-1968).
- **The rule ([catalog sync lifecycle](#catalog-sync-lifecycle)).** A full import at setup; after that only changes (product save, stock change, archive, delete); a full import by hand whenever the merchant starts one. No scheduled full re-sync. A change re-sends the whole row, because the UPSERT clears an optional field that the request omits (only `tags` is merged) — this was already the engine's behavior, now stated.
- **What the engine reconciles itself.** Every engine-derived value (`recommendable`, lexicon tags, AI-sweep tags, popularity) is re-derived engine-side from stored rows when the engine's own rules change. A plugin full import is required only for a contract change that says so, a sender-side mapping fix, or after lost change events.
- **Known gap, stated honestly.** A lost change event (or a lost delete event, which a full re-sync never healed either) stays wrong until the product changes again or the merchant runs a full import; the engine cannot detect it today. Senders SHOULD queue change events durably with retries and show failures to the merchant.
- **What the plugin does.** Nothing new if it already works this way. A sender that keeps a scheduled full re-sync is not wrong, but it can drop it.

**v1.9.0** (2026-10-05) — **§15 `POST /api/v1/recommendations/customer`: storefront recommendations**. MINOR bump per the [Versioning](#versioning) rule (new endpoint; backward-compatible — nothing existing changes shape). PRO-3781, Erkki's decisions 2026-10-05, design `docs/RFC_storefront_recommendations.md` §10b (spike PRO-3698):
- **The endpoint.** `POST` with `{customer_external_id, limit?}` — the shopper is named by the store's own customer id, never an email. The answer is the products already in the customer's Smaily contact fields, same order and language, with live price and stock. Unknown, holdout, objected-to-profiling and unsubscribed customers all get the same `{"slots": []}`.
- **Storefront links.** `<product url>?smaily_rec=<rec_id>&smaily_ctx=storefront` — no `utm_*`, no `smaily_vt`. This replaces the RFC draft's `smaily_src=store`, which the engine would never have seen.
- **Channel of a purchase.** Derived, no new field: a cookie match whose order carries `smaily_rec_ctx: "storefront"` is a storefront credit (no email campaign, no email click time); everything else is email. §5's `smaily_rec_ctx` is now read for this.
- **Every email link carries `smaily_ctx`.** Email slots without an intent now carry `smaily_ctx=email` (before: no context). Contacts get the new links as their slots are next synced.
- **Context cookie rule.** A landing with `smaily_rec` sets `smaily_rec_ctx` to the URL's `smaily_ctx`, or clears it when the URL has none ([cookie names](#cookie-names-plugin-side-management)).
- **What the plugin does.** To show recommendations: call §15 server-side and render the slots. For correct credit: apply the context cookie rule, and forward `smaily_rec_ctx` on every order that carries `smaily_rec_id`. A plugin that does neither keeps working; its storefront sales then count as email.

**v1.9.1** (2026-10-05) — **§1: `recommendations_preview` and `recommendations_issue` deprecated**. PATCH bump per the [Versioning](#versioning) rule (wording only — no new endpoint, no new field, no shape change; the setup response still carries both keys). PRO-3793, Erkki's decision 2026-10-05:
- **The gap.** The §1 endpoints map lists two keys whose routes the engine retired on 2026-07-13 (PRO-1295). They never served real recommendations, and a call now answers `404`.
- **The rule.** Plugins must not call `recommendations_preview` or `recommendations_issue`. Contract 2.0 removes both keys from the setup response.
- **What the plugin does.** Nothing, if it never calls them. Storefront recommendations use `recommendations_customer` (§15).

**v1.10.0** (2026-10-06) — **§15: a returning guest shopper is named by the visitor token**. MINOR bump per the [Versioning](#versioning) rule (new optional field; backward-compatible — a v1.9.x request is still valid and answers the same). PRO-3834, Erkki's decision 2026-10-06:
- **The gap.** §15 named the shopper only by the store's customer id. At the pilot store nearly every purchase is a guest checkout, so the call answered empty for almost every shopper.
- **The field.** `smaily_visitor_token` — the visitor token from the store's visitor-token cookie. `customer_external_id` is no longer required on its own: a request carries at least one of the two; with neither, the answer is `400 validation_failed` as before.
- **Which identifier wins.** When both are sent, `customer_external_id` wins and the token is ignored entirely, also when the customer id finds nobody: on a shared browser the cookie can belong to someone else.
- **Same answer rules.** A token names the customer the engine issued it for, in this tenant, for 90 days after issue. That customer gets the same slots the customer id gives, under the same empty-answer rules. An expired, other-tenant or unknown token gets the same `{"slots": []}` as an unknown customer id, and the answer does not say which case applies.
- **Timeouts.** Ask from a background request after the page has loaded. The 1-second client timeout no longer applies; use at most 10 seconds (the engine ends a request after 10 seconds).
- **What the plugin does.** For a shopper without a store customer id who has given marketing consent, send `smaily_visitor_token` from the visitor-token cookie. A plugin that sends only `customer_external_id` keeps working unchanged.

**v1.11.0** (2026-10-06) — **§5: a store may create a visitor token at checkout; a guest buyer is recognised on a later visit**. MINOR bump per the [Versioning](#versioning) rule (a new accepted token format on an existing field; no new field, no shape change — a v1.10.x order is still valid and is written the same). PRO-3844, Erkki's decision 2026-10-06:
- **The gap.** v1.10.0 lets §15 name a guest shopper by a visitor token, but the engine issued tokens only on email links. A guest buyer who never clicked a Smaily email had no token, so the store could not show them their recommendations.
- **The format.** `vs_` + exactly 22 characters `[A-Za-z0-9]`, created by the store from a secure random source. Engine tokens keep `vt_`.
- **Where it travels.** On the order's existing `smaily_visitor_token` field ([§5](#store-created-visitor-token)). Create and send it only for a shopper who gave marketing consent. A server-set cookie is recommended (Safari deletes script-set cookies after 7 days); an existing visitor-token cookie is kept, not replaced.
- **What the engine does.** It binds the token to the order's customer: an unknown `vs_` token is created, a token of the same customer is renewed, a token of another customer does not move (one-customer-per-token rule), and the order is written in every case. A customer who objected to profiling is not bound. An invalid `vs_` value is ignored, not rejected.
- **Lifetime.** A token carried on an order lives 365 days from the latest order that carries it. A `vt_` token never carried on an order keeps 90 days from issue.
- **§15.** Unchanged in shape. The token now also names a guest buyer; the customer id still wins when both are sent; the empty-answer rules are unchanged.
- **What the plugin does.** At checkout, for a guest shopper who gave marketing consent and has no visitor-token cookie: create a `vs_` token, set it in the visitor-token cookie (server-set), and send it on the order's `smaily_visitor_token`. On later visits, send the cookie value to §15 as in v1.10.0. A plugin that does none of this keeps working unchanged.

**v1.12.0** (2026-10-06) — **§3c `POST /api/v1/ingest/catalog/manifest`: nightly catalog manifest**. MINOR bump per the [Versioning](#versioning) rule (new endpoint; backward-compatible — nothing existing changes shape). PRO-3763, Erkki's decisions 2026-10-06:
- **The gap.** Since v1.8.3 a sender sends the full catalog once and only changes after that. A lost stock-change or delete event stayed wrong, so an out-of-stock or deleted product could stay in recommendations.
- **The endpoint.** Once a night, the store's complete product list in one request: `{"products":[{"sku","in_stock"}]}`, 0–50,000 items, nothing else. Setup-exchange `endpoints` map gains `ingest_catalog_manifest` (§1).
- **What the engine does.** A product missing from the list is tombstoned exactly as §3b; a stock difference takes the list's value (no back-in-stock email for a restock found this way); a product the engine does not have is counted and reported to the engine's operator as "full import needed".
- **Truncation guard.** An empty list, or one that would remove more than 20% of the live catalog, removes nothing; stock corrections still apply and the operator is warned.
- **One list per store.** The list covers the whole store catalog, however many connections feed the tenant.
- **Lifecycle wording.** §3 "no delete-by-absence" and §3b "the only delete signal" now name the manifest as the one place absence counts; the "known gap" paragraph now says what the manifest heals and what still needs a full import.
- **What the plugin does.** Send the manifest once a night from the store's full product list. A plugin that does not send it keeps working; lost events then stay unhealed as before.

**v1.12.1** (2026-10-15) — **§5: a later sync of the same order keeps the attribution fields it omits**. PATCH bump per the [Versioning](#versioning) rule (wording only — no new endpoint, no new field, no shape change; the contract now states what the engine already does). PRO-4051:
- **The gap.** §5 said that items are fully replaced on re-ingest, but not what happens to the order's attribution fields. A sender that sends an order first and its visit identity later could not know whether a sync without the fields erases them.
- **The rule ([attribution fields on a later sync](#attribution-fields-on-resync)).** An omitted `smaily_rec_id`, `smaily_rec_ctx`, `smaily_visitor_token` or `session_id` keeps the stored value; a sent value replaces it. `null` on any of the four rejects the order. `""` rejects the order on `smaily_rec_id` and replaces the stored value on the other three.
- **Correction.** The `smaily_rec_id` sender rule said that `null` is always safe. It is not: `null` has always rejected the order. Omit the field instead.
- **Credit timing.** Purchase credit is computed once per order, by the first attribution run after the order is written. A field that arrives later is stored and binds a visitor token, but it does not change the credit already computed.
- **What the plugin does.** Omit an attribution field that has no value; never send it as `null`. A plugin that already omits empty fields changes nothing.

**v1.13.0** (2026-10-17) — **§8: the export's retention block lists every kind of data the privacy policy lists; visitor-token and attribution-timing corrections**. MINOR bump per the [Versioning](#versioning) rule (new fields in an existing response; backward-compatible — no key is renamed or removed, no request changes). PRO-4108, PRO-4088:
- **The gap (§8).** `export_metadata.data_retention_policy` listed four kinds of data; the privacy policy §4 lists twelve. A shopper's data export said less about retention than the policy.
- **The block ([§8](#8-get-apiv1customeremailexport)).** Ten keys are added: `replaced_recommendations`, `decision_log`, `visitor_tokens`, `rec_attribution`, `customer_engagement_history`, `trigger_candidates`, `edge_weights_log`, `ingest_event_log`, `customers`, `catalog`. `browse_events`, `email_events` and `recommendations` keep their values; `recommendations` is now explicitly the period for a recommendation that was not replaced. The `orders` value changes from `indefinite` to `indefinite: kept as long as the merchant uses the service, or until deleted on request` — the same meaning, stated in full. No retention period changes.
- **Token formats (Base context).** An engine email-link token is `vt_` + exactly 10 characters `[a-z0-9]` (the contract said 8–12); a store-created token is `vs_` + exactly 22 characters `[A-Za-z0-9]` (unchanged). Connectors treat every token as an opaque string of up to 64 characters. The examples now show a valid `vt_` token.
- **Token lifetime (§15).** One rule replaces two paragraphs that disagreed: an email-link token is valid for 90 days from issue; a token carried on an order is valid for 365 days from the latest order of its customer that carried it, and is never shortened. The engine behaviour is unchanged since v1.11.0.
- **Attribution timing (§5).** The `process-order-attributions` run is every 15 minutes, not ~every 30 minutes.
- **What the plugin does.** Nothing is required. A plugin that shows the export's retention block shows the new keys; a plugin that checks token length accepts up to 64 characters.

**v1.14.0** (2026-10-19) — **Retention periods as long as competitors keep data, with a purpose for each**. MINOR bump per the [Versioning](#versioning) rule (a new field in an existing response; backward-compatible — no key is renamed or removed). PRO-4116, Erkki's decision 2026-10-19:
- **The ask.** Shopify asked that data be kept at least as long as competitors keep it, and that each period state its purpose.
- **Periods.** Browse events (identified and anonymous) and email events: **14 months from the event** (were 90 and 365 days). Visitor tokens: **14 months from their last activity** — the token's creation, or the latest order that carried it (were 90 days from issue, or 365 days from the latest order). Recommendations, attribution and engagement history: 730 days, unchanged. Customers, orders and catalog: while the store uses the service, unchanged. The other periods are unchanged.
- **The block ([§8](#8-get-apiv1customeremailexport)).** `data_retention_policy` carries the new values for `browse_events`, `email_events` and `visitor_tokens`. A new sibling object `export_metadata.data_retention_purpose` has the same keys and states each period's purpose.
- **Token lifetime ([§5](#store-created-visitor-token), [§15](#15-post-apiv1recommendationscustomer)).** One lifetime for every token: 14 months from its last activity. A token issued or renewed before this version keeps its expiry until its next activity (an order that carries it) moves it; the engine does not extend existing tokens.
- **Store deletion ([§16](#16-post-apiv1storeuninstall)).** New endpoint `POST /api/v1/store/uninstall`, endpoint map key `store_uninstall`. It revokes the calling connection's key; when that was the store's last active connection, the engine stops using the store and deletes all of its data within 30 days of the request (normally the next night). The response says which of the two happened, and `delete_by` gives the deadline.
- **What the plugin does.** Call `POST /api/v1/store/uninstall` when the shop admin uninstalls the plugin or app, then delete the stored API key. Nothing else is required. A plugin that shows the export's retention block can show the purpose next to each period.

**v1.15.0** (2026-10-22) — **One setup place for every automated email**. MINOR bump per the [Versioning](#versioning) rule (new endpoints, new optional request fields, new response keys; backward-compatible — a v1.14.0 request is still valid and answers the same). PRO-4166, Erkki's decisions 2026-10-19 and 2026-10-21 (INT-12):
- **Availability.** Published 2026-10-22, before the engine builds it (Erkki's decision). Until each part is built, the engine answers `404` for §17–§20 and omits the new §11 fields and §12 `setup`; §13 keeps the v1.14.0 rules. A connector treats `404` or a missing field as "not available yet" and keeps its current behaviour. The setup-exchange endpoint map returns each new key only once its endpoint is live.
- **The gap.** Each plugin had its own list: engine emails bound to a workflow id, and its own welcome, first-order, abandoned-cart and follow-up settings. No plugin could set subject, sender check or design, and the three plugins showed different states.
- **§11 catalogue.** With `include=engine_less`, the list also has `welcome`, `first_order`, `abandoned_cart` and `follow_up`. Every entry gains `engine_backed`, `started_by`, `go_live`, `editable_settings[]` (subject, preheader, timing, pause between emails, daily cap, test addresses — each with its limits) and `engine_rules[]` (comparison group, suppression, spacing, automatic stop, overdue limit, real-send switch, ramp, discount — read-only labels). Every email has `go_live: "store"`. The example recipe now shows the live `rec_rep_*` recipe (documentation only).
- **§12 config read.** New top-level `setup[]`: one item per catalogue email with `setup_state` (`off`, `set_up`, `test`, `live`, `stopped`), `sender_state`, `sender_tested_at`, `design_state`, `go_live_blockers`, `live_since`, `daily_limit`, `last_test_send_at` and current `settings`.
- **§13 config write.** Engine-less keys are accepted. `automation_map`, `test_mode` and `test_emails` may be omitted (the stored value is kept). Optional `settings` for plugin-editable settings. **`test_mode: false` never switches real sends on**, for any email — it is stored as in v1.14.0 (the pilot consent rule now describes only this legacy field).
- **§17 setup link** (new). `POST /api/v1/automations/{key}/setup-link` returns a one-time URL to the engine-hosted setup page for the API key's store, valid 5 minutes. Endpoint map key `automations_setup_link`.
- **§18 brand kit** (new). `PUT` / `GET /api/v1/store/branding`: store name, URL, postal address, logo, colours, font, footer, sender name and address, language, each with its source. Endpoint map key `store_branding`.
- **§19 test send** (new). `POST /api/v1/automations/{key}/test-send` sends one email to one address the store types, with real products and no customer's name or email. Smaily's acceptance is the sender check. Endpoint map key `automations_test_send`.
- **§20 go-live** (new). `POST /api/v1/automations/{key}/go-live` lets the store switch real sends on (after confirmation, with no blocker) and off for one email, and records who switched it. Engine-backed emails keep the ramp 10 → 25 → 50 per day and the automatic stop; a stop needs an operator's review before the store can switch real sends on again. This replaces the pilot rule that a Smaily operator switches real sends on after the store's written yes (v1.8.2); the operator switch stays for a plugin without the go-live button. Endpoint map key `automations_go_live`.
- **Not in the contract.** What runs an email (a hand-built Smaily workflow today) and which editor the setup page embeds. The engine stores the design as HTML; no Smaily template holds it.
- **What the plugin does.** To use the setup page: ask for `include=engine_less`, render `editable_settings` and `engine_rules`, show `setup[]` state, open §17 links in a new tab, send the brand kit (§18), call §19 for a test email and §20 to go live, omit `test_mode` and `test_emails` from §13, and run engine-less emails by the §12 state and settings. **A plugin that does none of this, and still sends a workflow id, keeps working unchanged.**

**v1.16.0** (2026-10-22) — **A plugin starts Campaign Intelligence for a shop with no store**. MINOR bump per the [Versioning](#versioning) rule (a new endpoint; backward-compatible). INT-134, Erkki's decision 2026-10-21:
- **Availability.** Built; switched off until the terms text is published (INT-2): the engine answers `404 not_found` until then. A connector treats `404` as "not available yet" and keeps its current behaviour.
- **The gap.** A new store needed the operator: create the store, enter the Smaily login, mint a setup link, send it to the store. The plugin already held the Smaily login.
- **§21 start** (new). `POST /api/v1/onboarding/start` with the shop address and the Smaily API login. The engine checks the login with one Smaily call; a refused login (`401 smaily_login_refused`) or a package without API access (`403 smaily_paid_package_required`, Smaily code 227) stops the start. An account with a store gets `409 store_exists` and the console link. Otherwise a one-time start link, 5 minutes.
- **Start window.** Terms, industry (self-service packs only), shop address, console email. One submit creates the store, the editor account, the encrypted Smaily login and the terms record, starts the campaign statistics sync, and sends the setup token to the plugin's window (`postMessage`, type `smaily_intelligence_setup`, target origin = `opener_origin`, by default the shop's origin). No Smaily contact is written before the operator activates the store.
- **Window origin.** Optional `opener_origin` in the start request: the shop's origin (default), `https://admin.shopify.com`, or an app host the engine lists. Any other value: `400 opener_origin_not_allowed`.
- **Deleted store.** A store that is purged or whose deletion was requested (§16) no longer holds its Smaily account: a new start creates a new store.
- **Base context.** Connect works only with a paid Smaily package.
- **Authentication.** §21 is the second unauthenticated endpoint, after the setup exchange (§1).
- **What the plugin does.** To use the start: call §21 from the shop backend, open `start_url` in a new window, listen for the message, run the §1 exchange with its token. **A plugin that does none of this keeps working unchanged.**

**v1.17.0** (2026-10-22) — **One design place for every email; the engine runs only its own emails**. MINOR bump per the [Versioning](#versioning) rule (two new endpoints; the parts that leave were published in v1.15.0 under a "Not live yet" note and never served, so no live behaviour changes). INT-11, Erkki's decision 2026-10-22:
- **Availability.** §22 and §23 are "Not live yet": the engine answers `404` until each is built. Pushing to Smaily waits on Smaily's automations API extension, which brings workflow switch-on and update and access for a v1 account; until then `smaily_state` is `not_available`. Contact fields are Smaily merge tags in the template HTML.
- **The change.** v1.15.0 let the engine hold the plugin's own emails (welcome, first order, abandoned cart, follow-up): their settings, their state, and a rule that the plugin reads the engine's state before each run. Erkki decided to keep it simple: when such an email is sent stays in the plugin. The engine runs and configures only its own emails, and is the one design place for every email.
- **Removed (never live).** §11 `include=engine_less`, the four engine-less entries, the settings `abandoned_cutoff_minutes` and `follow_up_delay_days`, the engine rule `store_plugin_runs`, `started_by: "store_plugin"`. §12 `include` and engine-less `setup[]` items. §13 engine-less keys (refused again as `"tundmatu trigger"`, as in v1.14.0), the `settings` field, and the rule "run engine-less emails by the §12 state". The engine-less parts of §17, §19 and §20.
- **Kept.** §11 `go_live`, `editable_settings`, `engine_rules` (and `engine_backed`, `started_by` with one value each); §12 `setup[]` for catalogue emails; §13 optional `automation_map`, `test_mode`, `test_emails` and the rule that `test_mode: false` never starts real sends; §17 setup link, §18 brand kit, §19 test send, §20 go-live — for catalogue emails.
- **§22 design link** (new). `POST /api/v1/emails/{email_key}/design-link` returns a one-time URL to the engine design page for any email: a catalogue key, or a `plugin.*` / `transactional.*` key the engine has a starter for. Same rules as §17. On the page the store edits subject, sender and design, and sends a test email under the §19 rules, for every email. Subject and preheader are part of the design. Recommendation blocks are allowed in plugin and transactional emails; the order-confirmation starter has one. The engine keeps only the current design; Smaily template revisions keep the history. Endpoint map key `emails_design_link`.
- **§23 design read-back** (new). `GET /api/v1/emails/designs`: per email key the design state, subject, sender, version and the Smaily template and workflow ids. Endpoint map key `emails_designs`.
- **§19 test send.** The endpoint stays for catalogue emails. The design page (§22) offers the same test send for plugin and transactional emails; their test sends count toward the same limit and are the same sender check.
- **What the plugin does.** Keep its own emails, their settings and their sending. Stop any work on the engine-less parts of v1.15.0. Offer "Edit design" on every email (§22) and use the Smaily ids from §23 when they are present. A test of a plugin or transactional email is sent from the design page, not through §19. **A plugin that does none of this keeps working unchanged.**
- 2026-10-22: §11–§13, §17, §18, §22 and §23 are live.

**v1.18.0** (2026-10-23) — **§16 disconnect pauses, never deletes; test send and switch-on without waiting; embedded design page; a workflow id for every plugin email**. MINOR bump per the [Versioning](#versioning) rule (new optional fields and a new permission; the changed parts of §19, §20, §22 Embedding and the §23 additions are not live yet; §16 is the one live behaviour change, and a plugin that calls it still gets `200`). INT-145, INT-151, INT-150, INT-147, INT-146, Erkki's decisions and answers 2026-10-23:
- **§16 disconnect.** Connectors call it on uninstall or disconnect. It revokes the calling connection's key and deletes nothing. When the store has had a connection and none is active any more, the store is paused — no recommendations are issued, nothing is written to its Smaily account, no engine automated email is sent; its data stays and its Smaily contacts keep the `rec_*` fields of the last sync — until a new connection (setup exchange or operator key) ends the pause by itself. The response is `200` with `connection_removed` or the new `store_paused`; `deletion_scheduled`, `deletion_requested_at` and `delete_by` leave. The engine writes an audit row (`tenant.disconnect`) and shows the operator a notice. A store's data is deleted when the merchant closes the Smaily account: today an operator starts it by hand, later Smaily's subscription service sends the signal. §8 and §21 say the same.
- **§19 test send.** A button, not a condition for go-live; a refused test stops nothing. The test goes through the email's Smaily workflow: the typed address joins the store's Smaily list as a test contact, and the test shows the workflow's design until the Smaily push is live. Smaily records the test contact's events like any contact's; the test send and the reactions to that test email do not count toward the automatic stop, the same person's reactions to real emails do. The engine keeps no copy of the test address. New `not_ready` reason `workflow_not_active`. `sender_refused` is information only.
- **§20 go-live.** Blockers: `no_workflow`, `no_design`, `design_check_failed`, `missing_subject`, `stopped_needs_review`, `operator_switch_required`. No test send or sender blocker; a workflow that is not active is not a blocker. The ramp 10 → 25 → 50 per day counts from the first real send after the switch-on (`live_since` is the switch-on), so an email that waits for its workflow still starts at 10 a day. An automatic or operator stop holds until a Smaily operator reviews it (`automation.stop_reviewed`); the store's switch does not end it. A test send and the reactions to that test email do not count toward the stop rules; the same person's reactions to real emails do.
- **§11 and §12.** The `real_send_switch` and `ramp` labels follow §20. New field `notice` (`starts_when_sender_verified`): the email is enabled and its Smaily workflow is not active; it starts by itself once the workflow is active. `no_test_send`, `sender_unverified`, `sender_address_not_allowed`, `sender_records_invalid` and the stop reason `sender_check_failed` leave; `sender_state` and `sender_tested_at` are informational.
- **§22 embedding.** The design page may be framed by the origins that §21 `opener_origin` accepts — the origin of the connection's `plugin_info.site_url`, `https://admin.shopify.com` and the app hosts the engine lists (`frame-ancestors`) — and posts `{type: "smaily_intelligence_design", event: "saved" | "closed", email_key, version?}` to its parent, with those origins as the only targets. §17 setup links stay top-level.
- **§23.** `smaily_workflow_id` for every email kind, order and shipping confirmations included; new `smaily_subdomain` (the account that holds the ids) and `created_by` (`engine` / `other`). The plugin starts plugin and transactional emails with the workflow id, on that account only, and shows its edit button next to an automation only for `created_by: "engine"`. Creating a Smaily automation from the plugin is not in this version.
- **What the plugin does.** Call §16 on uninstall and on disconnect; treat `store_paused` like `connection_removed`, and do not tell the shop admin that the store's data will be deleted. Do not require a test send before go-live; tell the shop admin that a test address joins the Smaily list; show §12 `notice`. Use §23 workflow ids with `smaily_subdomain`, for transactional emails too. Optionally frame the design page and listen for its messages. **A plugin that does none of this keeps working unchanged.**
- 2026-10-23: §16 (disconnect and pause), the §11 labels and the §12 blocker list are live. §12 `notice`, §19, §20, §22 Embedding and the §23 additions are not live yet.
- 2026-10-23: §22 Embedding is live.

**v1.19.0** (2026-10-27) — **The plugin opens the store's console**. MINOR bump per the [Versioning](#versioning) rule (a new endpoint; backward-compatible). §24 is published before it is live: see its availability note. INT-180, Erkki's decisions 2026-10-26 and 2026-10-27:
- **The gap.** A shop admin in the plugin had no direct way into the store's console: the person had to know the console address and sign in with an email link.
- **§24 console entry** (new). `POST /api/v1/console/entry` with the store's API key and the signed-in admin's email. The answer is always `200 { url, expires_at }`, a one-time link valid 5 minutes, with the grant in the URL fragment. Endpoint map key `console_entry`, returned only while console entry is switched on.
- **Who gets in.** An existing console user whose access is this store only is signed in with the user's own role. A user with access to more stores, and an engine operator, get the console sign-in page. Anyone else gets "ask the store owner to invite you". The plugin cannot create console users.
- **Restricted editor.** An editor who enters through the link cannot invite team members or create setup links in that session. Signing in with the sign-in email gives the same user full editor rights.
- **Security.** The link is single-use, checks the requesting API key and the store again at redemption, writes a `console.entry` audit row, and emails the user on the first entry through each API key. A connection with the store's legacy key gets `404`.
- **Authentication.** A connection's API key can now open the store's console for an existing console user. Keep it on the shop's server.
- **What the plugin does.** To use it: add the button, call §24 from the shop backend with the admin's email, open `url` in a new tab; treat `404` as "not available". **A plugin that does none of this keeps working unchanged.**
- 2026-10-27: §24 is not live yet (engine flag off). The engine announces when it switches console entry on.

**v1.19.1** (2026-10-27) — **§8: orders are kept 60 months from the order date**. PATCH bump per the [Versioning](#versioning) rule (a stated retention period changes; no endpoint, field or shape changes). INT-185, Erkki's decision 2026-10-27:
- **The rule.** The engine keeps an order and its items 60 months from the order date; the nightly cleanup deletes older ones. An order that a purchase-attribution record still names is kept as long as that record. Customers and the catalog are kept while the store uses the service, as before. The store keeps its own accounting records itself.
- **§8 export.** `data_retention_policy.orders` and `data_retention_purpose.orders` state the new period and its purpose. No key is added, renamed or removed.
- **What the plugin does.** Nothing is required. The engine does not store an order older than 60 months, so there is no need to send one.

**v1.20.0** (2026-10-28) — **History import in two parts**. MINOR bump per the [Versioning](#versioning) rule (a new endpoint and new response fields; backward-compatible). INT-185, Erkki's decisions 2026-10-27 and 2026-10-28:
- **The gap.** A connector sent its whole history oldest first, and the store's onboarding waited for all of it. A large store waited a day or more.
- **§1 and §2: `config.history`** — `start_months` 18, `horizon_months` 60 (the same for every sector pack), `order` `newest_first`; §1 endpoint map key `ingest_history_progress`.
- **§4: which customers to send.** The customers the connector's own contact sync puts into Smaily (by its sync mode), plus every customer with an order inside 60 months; every other customer is left out. All of them in the start part.
- **§5: the history horizon.** Send no order older than 60 months. Such an order gets `200` and is not stored: the response then carries `skipped` and `skipped_orders: [{index, external_order_id, reason: "older_than_retention"}]`. The invariant is `processed + deduplicated + skipped + errors.length == total orders`. Both fields are absent when nothing was skipped, so every other response keeps its shape.
- **§25 history progress** (new). `POST /api/v1/ingest/history/progress`: `started` → `start_part_complete` → `complete`, idempotent per `import_id`, counts and dates only. Progress is stored per engine store; a connector that serves several engine stores reports each one with that store's API key. The optional `entities.buyers.expected` lets the engine show what share of the customer base it knows.
- **Without the call.** A plugin that never calls §25 keeps working: the engine treats the start part as in when the import has settled and every full month of the last 18 has orders (under 200 orders: settled alone). It never infers `complete`.
- **What the plugin does.** Send newest first, the start part first, customers in scope only, no order older than 60 months, and call §25 at each phase change. **A plugin that does none of this keeps working unchanged.**

**v1.21.0** (2026-11-02) — **One engine store with several websites**. MINOR bump per the [Versioning](#versioning) rule (new optional fields; backward-compatible). INT-171, Erkki's decisions 2026-11-02:
- **The gap.** A Magento installation with several websites feeds one engine store. In Per Website account mode one person has an account, a customer id and a language on each website, and the engine kept only the last ones sent: the storefront found the person on one website only, and the language flipped with each sync. The catalog's links per language came from the first store view, so a customer of one website could get another website's link, or a product that website does not sell.
- **§1 `store_config.customer_account_scope`** (new, optional): `global` | `website`; absent = `global`; an unknown value is stored as absent, never a `400`.
- **§25 `store_config`** (new, optional, on `started` only): a later change of the setting reaches the engine with the next history import.
- **§3 `websites`** (new, optional): `{code: {product_url}}`, one entry per website that sells the product; absent = every website, `{}` = none; omission clears it ("send the whole row"); an invalid entry fails the product.
- **§3c**: the manifest covers every website; no field change.
- **§4 `website`** (new, optional): one row per account; the engine keeps each website's id and language under one customer per email. The customer's website = the newest order's that names one, else the latest customer row's.
- **§5 `website`** (new, optional): the website of the order, replaced on re-sync.
- **§15 `website`** (new, optional request field): in Per Website mode the id is matched per website; slots render the website's links and language and leave out a product it does not sell; the plugin's cache key adds the website.
- **Not in 1.21.0:** per-website price, compare price, currency, stock, `name` and `description` (the row's values apply on every website); a website on browse events (§6) and identity merge (§7) — they match the customer's own website's id, as before; a Smaily payload change.
- **What the plugin does.** A single-website store needs nothing. A multi-website connector sends `store_config` on the setup exchange (or with the next history import's `started`), `website` on every customer and order row and on the storefront call (and in its cache key), and `websites` on every catalog row. After it starts sending: one full catalog import and a history re-send (§25, new `import_id`) of customers and orders. **A plugin that does none of this keeps working unchanged.**

**v1.22.0** (2026-11-02) — **An identity merge binds a store-created token**. MINOR bump per the [Versioning](#versioning) rule (no shape change; backward-compatible). INT-194, Erkki's decisions 2026-11-02:
- **Why.** A shopper who logs in but never buys and never clicks an email link had no visitor token, so after logout the store could not show them their recommendations (§15).
- **What the plugin does.** At login of a shopper who has given marketing consent and has no visitor-token cookie: create a `vs_` token, set it in the visitor-token cookie (server-set), and send it in `POST /api/v1/identity/merge` on `smaily_visitor_token`. At each later login, send the cookie value in the merge. Without consent, create and send no token. **A plugin that does none of this keeps working unchanged.**
- **What the engine does.** The same as for an order (§5): an unknown `vs_` token is created for the merge's customer, a token of the same customer is renewed to 14 months from the merge (receipt time, not `merge_ts`), a token of another customer does not move, a customer who objected to profiling is not bound. An unknown `vt_` token and an invalid `vs_` value create nothing.
- **Also.** The merge matches `customer_email` without regard to letter case.
- **Shapes.** Request and response unchanged. `visitor_tokens_bound` is `1` when the token is bound to the merge's customer after the call.

**v1.23.0** (2026-11-02) — **A consenting login is in the customer scope**. MINOR bump per the [Versioning](#versioning) rule (no shape change; backward-compatible). INT-195, Erkki's decisions 2026-11-02:
- **Why.** A customer who logs in with marketing consent, is not in the connector's contact sync and has never bought was outside the §4 scope. The connector never sent that customer, the §7 merge answered `404 customer_not_found`, and the store's `vs_` token (v1.22.0) never bound.
- **§4: a third group.** Every customer who logs in and has given marketing consent in the store. The connector sends that customer at the login, before the merge. Groups (a) and (b) do not change.
- **§7: one retry.** A merge that answers `404 customer_not_found` may be retried once, after the connector has sent the customer with §4. This covers a just-registered customer whose merge arrives before the customer row.
- **§25.** Sender rule 4 names the third group: it is sent at the login, not in the history import.
- **What the plugin does.** At the login of a shopper who has given marketing consent: send the customer (§4), then call the merge (§7). On `404 customer_not_found`, send the customer and retry the merge once. **A plugin that does none of this keeps working unchanged.**
- **Shapes.** Request and response unchanged.

**v1.24.0** (2026-11-03) — **The contract states what the engine does; batch size 100; timestamps with a UTC offset**. MINOR bump per the [Versioning](#versioning) rule (no shape change; backward-compatible). INT-193, Erkki's decisions 2026-11-03. Eight places where the contract and the engine disagreed:
- **Batch size (§3, §6).** Catalog and browse accept 1–1000 items per request (the contract said up to 100 in one place and 1000 in another). 100 per request is recommended.
- **`config.batch_size_max` (§1) — engine change.** The setup exchange now answers `100`, the recommended batch, as the contract example always showed (it answered `1000`). Customers accept at most 100 and orders at most 50 per request, unchanged.
- **Revoked key (Authentication, §§17, 19, 20, 22, 24, 25).** Every missing, unknown or revoked key answers one `401 unauthorised`; the engine does not say whether a key once existed. The `api_key_revoked` error and its `regenerate_url` were never sent and are removed. (The setup exchange's `410` `regenerate_url` is a different field and stays; its example now shows the real operator page.)
- **`event_id` examples (§3–§6, Appendix).** Every example is a plain UUID v4; the `evt_` prefix in the old examples was never valid (`event_id` must be a UUID).
- **Browse `sku`, `category_path`, `search_query` (§6).** SHOULD, not required: send them for the event types they describe; an event without them is stored, not rejected.
- **Timestamps with a UTC offset — engine change.** `on_sale_until` (§3), `first_seen_at` (§4), `ordered_at` and `items[].returned_at` (§5), `event_ts` (§6), `merge_ts` (§7) and `occurred_at` (§14) accept an offset (`+02:00`, `+0200`) and are normalised to UTC before the engine stores or compares them. `Z` stays the recommended form. A timestamp without a zone is still rejected.
- **`raw_attributes` (§3).** The engine maps the keys it knows into `tags` (per the store's sector lexicon; sent `tags` win), and every catalog `200` carries `unmapped_attributes` (the keys it did not map). The v1.0.0 W2 notes that called both "not implemented" are superseded.
- **`merge_ts` (§7).** Optional, as the engine already treats it. Validated when sent, not used: token lifetimes count from receipt.
- **What the plugin does.** Nothing is required. A plugin that reads `config.batch_size_max` sends batches of 100 after its next setup exchange; one that sends `evt_`-prefixed `event_id`s gets them rejected per item, as before — send a UUID. A plugin that handles `api_key_revoked` can drop that branch: the `unauthorised` branch covers it.
- **Shapes.** Request and response unchanged.

**v1.25.0** (2026-11-03) — **One brand for every email; the setup exchange names the Smaily account**. MINOR bump per the [Versioning](#versioning) rule (new optional fields and new response fields; backward-compatible). INT-207, INT-209, Erkki's decisions 2026-11-03:
- **§18 brand kit.** Three optional fields: `accent_colour`, `button_radius` (a JSON number, 0–24), `heading_font_family`. A change of the kit updates the store's saved designs: a place that holds the old brand value gets the new one, a value set by hand stays; each updated design gets a new §23 `version`. The PUT response gains `designs_updated`.
- **§18 website fallback.** Fills `logo_url`, `primary_colour` and `font_family` from the store's homepage once, for a field with no stored value; never replaces a plugin or store value.
- **§1 `smaily_subdomain`** (INT-209). The setup-exchange answer names the engine store's Smaily account (trimmed, lower case; `null` when the store has none). A connector that connects several websites to separate engine stores compares it case-insensitively with the website's own Smaily account and refuses a mismatching link before storing anything or starting an import. A later version (INT-208, several Smaily accounts per store) will also name the account the link joined.
- **What the plugin does.** Nothing is required. A plugin that sends none of the three fields sees no change in what it sends or reads, except `designs_updated` in the PUT response and new §23 `version` values after a brand change. A connector of several websites should check `smaily_subdomain` before storing a new connection.
- **Shapes.** Request: three optional §18 fields. Response: `designs_updated` (§18) and `smaily_subdomain` (§1).

**v1.28.0** (2026-11-08) — **A connector can say that its history import stopped**. MINOR bump per the [Versioning](#versioning) rule (one new optional request field and two new response fields; backward-compatible). INT-225, Erkki's decisions 2026-11-04 and 2026-11-05. Numbered after the v1.26.0 and v1.27.0 drafts, which touch other sections:
- **The gap.** When a store's history import was cancelled, failed or stalled, the connector could not say so, and the engine held the store at `started` forever.
- **§25 `stop_reason`** (new, optional): `cancelled`, `failed` or `stalled`, on the progress call that names the phase the import reached. A stopped import is final; a new `import_id` starts over; a stop for a `complete` import is ignored; an unknown reason or a stop with `complete` is a `400` that names `stop_reason`. A stop before the start part keeps the start part not in; a stop after it keeps the start part in, and the engine stops waiting for `complete`.
- **What the plugin does.** Send one last progress call with `stop_reason` when an import stops (Sender rule 12). **A plugin that never sends it keeps working unchanged.**
- **Shapes.** Request: optional `stop_reason` (§25). Response: `stop_reason`, `stopped_at` (§25).

**v1.29.0** (2026-11-12) — **"Try Intelligence free" from the plugin, in a modal**. MINOR bump per the [Versioning](#versioning) rule (four new optional request fields, one new optional response field, one new error value, one new window-message type; backward-compatible). INT-247, Erkki's decisions 2026-11-12. Published for planning before the engine side was complete; the engine side was built on 2026-11-13, and §21 Status says what the engine serves:
- **Built (behind the switch that is off until the terms are published).** The v1.16.0 flow in a new window. **Every active sector can be picked**; a sector with no live store gets a check by the Smaily team for that store, which holds only switching recommendations on (INT-248).
- **Specified; built 2026-11-13, switched off in production with the rest of §21.** **§21 `display` and `frame_origin`**: a start link asked with `display: "frame"` opens in an iframe in the store admin; the engine accepts the shop's own origin, an `https` origin in the same registrable domain, or a listed app host; the response says `display: "frame"` when the link may be framed; new error `400 frame_origin_not_allowed`. **§21 `admin_email`, `language`**: the plugin may pre-fill the console email and name the window's language. **§21 welcome step and messages**: the window ends on a welcome step with the plugin connection, the history import's progress and "Open console" (new tab, signed in for 5 minutes); new messages `ready`, `created`, `closed` (type `smaily_intelligence_onboarding`); the setup message is unchanged.
- **Button.** "Try Intelligence free" / "Proovi Intelligence'i tasuta" replaces "Start Campaign Intelligence". The plugin renders the button, the card and the refusals itself (§21 Texts the plugin shows; three Estonian refusal texts may still change).
- **§1.** After an exchange with a token from the start window, the plugin starts the history import by itself. **§25.** The welcome step shows the progress the plugin reports.
- **§24.** Console entry goes on together with the engine release of the frame mode; it is still off.
- **What the plugin does.** Build the button, the modal host, the message listener and the automatic import, and **keep the new-window flow and the paste-link field as the fallback**: an engine without the frame mode ignores the new fields and sends no `display`. **A plugin built for v1.16.0–v1.28.0 keeps working unchanged.**
- **Shapes.** Request: optional `display`, `frame_origin`, `admin_email`, `language` (§21). Response: optional `display` (§21). Error: `frame_origin_not_allowed` (§21). Window message: `smaily_intelligence_onboarding` (§21).

**v1.30.0** (2026-11-13) — **Where an order was made**. MINOR bump per the [Versioning](#versioning) rule (one new optional field; backward-compatible). Erkki's decision 2026-11-13.
- **§5 `channel`** (new, optional): `online` or `in_store`; missing = `online`; another value rejects the order and names `channel`; replaced on a later sync like the other order columns.
- **Credit and console.** An in-store order is credited by the same rules as any order; the console shows the credited part made in the store as "of which in store". The holdout comparison counts every order, as before.
- **A second order source** (§5): its own API key, prefixed order ids, only orders with a customer email, the store's canonical SKUs, `channel: "in_store"` on every sync, no catalog, catalog list or history progress, customer rows only with fields it owns, no attribution fields.
- **What the plugin does.** Nothing. **A plugin that never sends `channel` keeps working unchanged.**

**v1.31.0** (2026-11-13) — **The design page in a modal**. MINOR bump per the [Versioning](#versioning) rule (new optional fields and new message events; backward-compatible). INT-14, Erkki's decisions 2026-11-04; published after the cross-site frame test in Safari passed (Erkki, 2026-11-13). Drafted as v1.26.0 and published as v1.31.0: v1.26.0 was never published, and the numbers 1.27–1.30 were taken meanwhile.
- **§22 `display`.** A design link minted with `display: "frame"` keeps its session in the page, not in a cookie: the page and its editor work in a frame inside the store admin in every browser, also where third-party cookies are blocked. A reload of the frame ends the session; the plugin mints a new link for every opening. Without `display`, a link behaves as in v1.18.0.
- **§22 `frame_origin`.** The plugin may name the origin of its admin page; the engine accepts an `https` origin in the same registrable domain as `plugin_info.site_url` (a Magento admin on its own subdomain). An unrelated domain still needs the engine's list.
- **§22 messages.** New events `ready` and `changes` (`unsaved`), posted in every frame, also for a link without `display`; `saved` and `closed` unchanged. The `email_key` row no longer mentions a switch to another email (the page has none).
- **§22 *Embedding* rule 6.** Modal size (at least 1024 × 640), iframe attributes, one link per opening, 20 seconds for `ready`.
- **What the plugin does.** Nothing is required. **A plugin built for v1.18.0 or later keeps working unchanged**: without `display`, a link behaves as before (cookie session, in a tab or in a frame), and the plugin ignores the new `ready` and `changes` events as rule 4 asks. To show the page in a modal in every browser, mint with `display: "frame"` and follow rules 4–6.

**v1.32.0** (2026-11-13) — **Outcome events**. MINOR bump per the [Versioning](#versioning) rule (one new endpoint, one new export array, one new delete count; backward-compatible). INT-259, Erkki's decisions 2026-11-13.
- **§6b `POST /api/v1/ingest/outcomes`** (new): a booking system sends `booked`, `cancelled`, `no_show` and `attended`; an unknown type is stored as `other` with its value, never rejected; a sector may add `x_<pack>_<name>` types; natural key (store, `source`, `subject_id`, `type`); an event never creates a customer; a customer who objected to profiling is counted in `skipped`. A completed, paid visit is an order (§5). `value` is never revenue. Nothing learns from the events.
- **Salons.** A booking that is still open holds back the customer's recommendations; a cancellation or no-show makes the customer due for a new invitation to book.
- **§8 export** gains `outcome_events` and the `outcome_events` keys of `data_retention_policy` and `data_retention_purpose` (14 months from the event). **§9 delete** gains `records_removed.outcome_events`.
- **What the plugin does.** Nothing. **A plugin built for an earlier version keeps working unchanged.** The reader of §6b is a booking-system bridge.

**v1.33.0** (2026-11-17) — **One code prefix per shop connection**. MINOR bump per the [Versioning](#versioning) rule (new optional request and response fields, one new error value, one new error response that stays off until announced; backward-compatible while it is off). INT-285, Erkki's decisions 2026-11-17.
- **The gap.** Two shops in one engine store number their products and orders from 1 (`woo-101`, order `1234`), so one shop overwrote the other's rows, and one shop's nightly list (§3c) removed the other shop's products.
- **§1 `capabilities` and `connection.previous_prefix`** (new, optional request fields); **`config.connection.prefix`** (new response field, also on the §2 ping). A connector that declares `connection_prefix` gets a prefix for its connection (`c<N>-`); a reconnect keeps it. A connection without the capability, and every connection made before 1.33.0, has `""`.
- **Keys carry the prefix**: §3 `sku` and `tags.product_id`, §3b `product_ids`, §3c `sku`, §5 `external_order_id`, §6 `sku`. `sku` max 72 (was 64). A key outside its connection is refused as `connection_prefix_mismatch` (§3, §3b, §5, §6 per item; §3c the whole list). Order line `sku`s are not checked.
- **Per connection**: §3b and §3c cover only the calling connection's products; §25 progress is kept per connection. §5 "A second order source" starts its order ids with its own prefix when its key has one. §15: treat `sku` as opaque.
- **Status.** The engine side is built and switched off: until the engine switches assignment on, every connection gets `""`, and then only a connector that declares the capability gets a prefix. `409 plugin_update_required` (an exchange without the capability; the token is not used) is off and is announced on the connector issues before it is switched on.
- **What the plugin does.** Send `capabilities: ["connection_prefix"]` and, on a reconnect, `connection.previous_prefix`; store `config.connection.prefix`; put it in front of every key listed above. **A plugin built for an earlier version keeps working unchanged** until the refusal is announced and switched on.

**v1.34.0** (2026-11-19) — **Is "Try Intelligence free" open?** MINOR bump per the [Versioning](#versioning) rule (one new endpoint; backward-compatible). INT-298, Erkki's decision 2026-11-19.
- **The gap.** The start of §21 is switched off in production until the terms of service and the data processing agreement are published. A plugin learned that only by pressing the button and getting `404`, so a store would see a button that does nothing.
- **§21 `GET /api/v1/onboarding/status`** (new): no API key, no input; always `200 {"start_open": true|false}`; `true` exactly when the start takes a request, `false` while it is switched off. `Cache-Control: public, max-age=300`: switching the start on or off reaches every plugin within 5 minutes, with no plugin release. Not counted in the `/api/v1/onboarding/...` rate limit bucket. Live in production.
- **What the plugin does.** Show the button only on `start_open: true`; treat an error, another answer or a timeout as `false`. **A plugin built for an earlier version keeps working unchanged**: it still hides the button on the start's `404`.

**v1.35.0** (2026-11-20) — **A shopper asks to be told when a product is back**. MINOR bump per the [Versioning](#versioning) rule (one new endpoint, one new endpoint-map key, one new export array, one new delete count; backward-compatible). INT-282, Erkki's decisions 2026-11-17 and 2026-11-20.
- **Status.** The contract text is published; the engine side is not built. §6c answers `404`, the endpoint map has no `ingest_stock_alerts` key, and §8 and §9 carry no `stock_alert_requests` until it is. Connectors build behind the §12 `back_in_stock` live check, so nothing shows before the engine is ready. *Status 2026-11-20 (same day, no version change):* the engine side is built and switched on; the guest limits are 10 open guest requests per customer and 500 guest requests per store per hour (§6c). Connectors still show the button only while §12 `back_in_stock` is live.
- **§6c `POST /api/v1/ingest/stock-alerts`** (new): `request` and `cancel` per (customer, sku); the alert goes with the store's back-in-stock email, once, without the pause and spacing rules; suppression, stock, website and never-promote gates always apply; a holdout customer gets it too.
- **Who may ask.** A logged-in shopper with marketing consent; a guest with a typed email, which the engine keeps only when it matches a customer with a subscribed Smaily contact (`skipped_items[].reason: "not_subscribed"` otherwise). A guest cannot cancel. The connector shows a guest one neutral message for every outcome. In a store on the adult-wellness pack the engine stores no request (`not_offered`).
- **Routing.** A requested alert is a service message. This version sends it through the store's marketing account to subscribed contacts only (route (b)). The service channel (route (a)) and a guest address not on the list, confirmed by email (version C), are later work.
- **The connector shows its button** only while §12 `back_in_stock` is `live` with no `notice`.
- **§8 export**: `stock_alert_requests` and its retention keys (90 days open, then 30 days). **§9 delete**: `records_removed.stock_alert_requests`. **§11**: the `back_in_stock` description names shopper requests.

**v1.36.0** (2026-11-20) — **Price groups: a customer's own price**. MINOR bump per the [Versioning](#versioning) rule (two optional fields; backward-compatible). INT-307, Erkki's decisions 2026-11-20.
- **Status.** The engine side is built and switched off until the engine announces it; both fields are accepted and ignored until then. After the switch-on nothing changes for a store until its connector sends groups.
- **§3 `group_prices`** (new, optional): `{"<group>": price}`, the product's final price for each price group, computed by the platform. Names 1–72 characters (`[A-Za-z0-9][A-Za-z0-9_.:-]*`, exact match, connection prefix in a prefixed connection), prices ≥ 0.01, at most 50 groups per product; replaced as a whole on every send.
- **§4 `price_group`** (new, optional): the customer's one group; absent keeps it, `null` clears it (only within the sending connection's scope).
- **Where it shows.** `rec_N_price` (and the slot copy), §15 `price`, `rec_bis_price`, `rec_rep_price`. No group or no price for the group → the public `price`. §15: a shopper named only by `smaily_visitor_token` always sees the public price. Test sends show public prices. Ranking keeps the public price; `compare_price` keeps its meaning.
- **§8 export** carries `customer.price_group`; **§9 delete** removes it with the customer row.
- **Connector rules**: §3 [What each connector builds](#price-groups-connector).

**v1.36.1** (2026-11-23) — **PrestaShop keys and one currency per store**. PATCH bump per the [Versioning](#versioning) rule (clarification only, no behaviour change — no new endpoint, no new field, no shape change). Erkki's approval 2026-11-23:
- **§25 sender rules** name PrestaShop: the one list covers WooCommerce, Shopify, Magento and PrestaShop.
- **§3 product identity** names PrestaShop's keys: `ps-<id_product>` for a product without combinations, `ps-<id_product>-<id_product_attribute>` for each combination, and `tags.product_id` = `ps-<id_product>`. The connection prefix goes in front when the connection has one, as on every platform.
- **§5 amounts**: every amount (order total and each line) is sent in the store's default currency. A connector whose shop sells in several currencies converts an order in another currency with that order's own rate at order time. The engine adds up every amount as the store's currency. The §5 tax-basis platform notes name PrestaShop's tax-inclusive fields: `total_paid_tax_incl` (order) and `total_price_tax_incl` (line).

**v1.37.0** (2026-11-23) — **A customer without an email address**. MINOR bump per the [Versioning](#versioning) rule (optional fields, three new endpoints; backward-compatible for senders: a row with an email behaves exactly as before). INT-283, Erkki's decisions 2026-11-23.
- **Status.** The engine side is built and switched off until the engine announces it. Until then `loyalty_id` and `customer_loyalty_id` are ignored and a row or order without an email is refused as before. §8b–§10b by `email` and `external_id` work now.
- **§4**: `email` is no longer required. A row carries at least one of `email`, `external_id` and `loyalty_id` (new). Which customers may be sent without an email: §4 [Customers without an email](#customers-without-email). `phone` is unchanged on the wire; the engine also keeps it in E.164 form as a lookup key for GDPR requests. The error object can carry `external_id` and `loyalty_id`.
- **§5**: `customer_email` is no longer required. An order carries at least one of `customer_email`, `customer_external_id` (new) and `customer_loyalty_id` (new). A second order source sends orders with a customer email or a loyalty number (rule 3).
- **§6c**: a `logged_in` request of a customer without an email is skipped with reason `no_email`.
- **§7**: `customer_email` is no longer required; the merge finds the customer by `customer_email` or `customer_external_id`.
- **§8b–§10b** (new): export, delete and opt-out by `email`, `external_id` (+ `website`), `loyalty_id` or `phone`, in the request body. `409 identifier_ambiguous` when several customers hold the identifier. §8–§10 keep working and are deprecated. The setup exchange `endpoints` map carries `gdpr_export`, `gdpr_delete` and `gdpr_opt_out`; the old keys stay.
- **Readers**: in §8 and §9 answers, `customer.email`, `export_metadata.customer_email` and `customer_email` are `null` for a customer without an email. §8 gains `identifiers` and `export_metadata.identifier_kind`; §9 gains `records_removed.identifiers`.
- **No merges.** The engine never joins two existing customers. Identifiers that a store sends together are kept together on one customer; an identifier another customer already holds then names nobody until the engine resolves it.

**v1.37.1** (2026-11-25) — **Wording only, no behaviour change**. PATCH bump per the [Versioning](#versioning) rule (clarification only — no new endpoint, no new field, no shape change). The text now says what the engine already does:
- **§1 connection prefix**: a reconnect without `previous_prefix` reuses the prefix of the most recent connection with the same shop address — the origin and the path of `plugin_info.site_url` (host letter case, a trailing slash, the query and the fragment ignored) — and the same `ecommerce_platform`. The text said "origin"; the engine compares the path too since INT-311. A shop that first reported only its domain and later a path gets a new prefix unless it sends `previous_prefix`.
- **§3 `tags.product_id`**: the sentence that named which connectors send it is gone; the rule and the per-SKU fallback stay.
- **GDPR rate limit (§8b, §9b, §10, §10b, rate-limit table)**: 10 requests per 60 seconds per store, one limit for every GDPR request (§8–§10 and §8b–§10b). §10 and §10b said 100 requests per second; §8b and §9b named only one shared endpoint; the table row named only `/api/v1/customer/...` and now names `/api/v1/gdpr/...` too.

**v1.37.2** (2026-11-26) — **Status only, no behaviour change**. PATCH bump per the [Versioning](#versioning) rule (clarification only — no new endpoint, no new field, no shape change). INT-154, Erkki's approval 2026-11-26:
- **§19 test send and §20 go-live** are live: the "Not live yet" notes are gone. A connection set up before 2026-11-26 has no endpoint map key and uses the fallback path constant (§1).
- **§1 endpoint map**: the setup exchange returns `automations_test_send` and `automations_go_live`.
- **§12 `notice`** is served; a missing `notice` still means `null`.
- **§22**: the design page's test send (rule 4) is live for engine emails; for plugin and transactional emails it is not built yet.

**v1.37.3** (2026-11-30) — **Wording only, no change for senders**. PATCH bump per the [Versioning](#versioning) rule (clarification only — no new endpoint, no new field, no shape change). INT-332, INT-333:
- **Base context, ID formats.** New "Email address" item: the engine lower-cases the address in full Unicode before it stores or matches it; send it as the store holds it, without surrounding spaces. Only ASCII addresses are accepted (an internationalised domain in punycode); an ingest row with another address is refused. A GDPR request also trims the address.
- **§6 browse.** `customer_email` is matched case-insensitively. Until this release the browse ingest matched it as sent, so an address with capital letters found no customer and the event was stored anonymous; the engine now does what the contract already said for §4 and §5.
- **§1 setup exchange.** After refusing a link (`smaily_subdomain` mismatch), call §16 with the key the exchange returned: the exchange has already created that connection.
- **Cookie names.** A connector that connects several websites of one shop to separate engine stores keeps the four cookies separate per website. Another engine store's visitor token or recommendation id binds or credits nothing; a token string exists in only one engine store.
- **§8b, §10b audit log.** A request that finds no customer (404) or several (409) writes no audit row.
- **§10.** §10b is preferred because a §10 path with the email reaches the hosting platform's request log.

**v1.38.0** (2026-11-30) — **The minimum pause between emails**. MINOR bump per the [Versioning](#versioning) rule (one new engine rule key; no new endpoint, no new field, no shape change). INT-339, Erkki's approval 2026-11-30:
- **§11 engine rules.** New rule key `min_cooldown`: the fewest days the engine keeps between two sends of the email to one customer, whatever the store's `cooldown_days`, in `params.cooldown_days`. Served for `winback_rescue` (30 days); an email without a minimum carries no such rule. The `cooldown_days` setting keeps its limits 1–365.
- **§12 and §13.** No shape change. §13 accepts and stores a `cooldown_days` below the minimum, as before; the engine applies the larger of the two. §12 `settings.cooldown_days` is the stored value.
- **Plugins.** A plugin that renders unknown engine rules by their label already shows the minimum. A plugin that edits `cooldown_days` shows the minimum next to the field and does not present a lower value as the one that applies.

**v1.38.1** (2026-12-01) — **Wording only, no change for senders**. PATCH bump per the [Versioning](#versioning) rule (clarification only — no new endpoint, no new field, no shape change):
- **§17 and §22 `language`.** The field sets two languages. The setup page and the design page speak Estonian or English (`et`, `en`). The email's starter design, preview and test send are in Estonian, English or Latvian (`et`, `en`, `lv`). Each takes the link's `language` when it is one of its languages, else the store's default language when that is one of them, else English. §17 named only the page, and §22 said that one language sets both the page and the starter copy; since 2026-11-30 a Latvian starter opens on an Estonian or English page.

**v1.39.0** (2026-12-01) — **The design page in a modal stops showing its own "Close" (announced, not yet in effect)**. MINOR bump per the [Versioning](#versioning) rule (an announced behaviour change with a transition; no new endpoint, no new field, no shape change). INT-346, Erkki's decision 2026-12-01:
- **§22 Embedding rule 3.** From a date the engine announces on the connector issues, a page opened with `display: "frame"` shows no "Close" in the frame and posts no `closed`. A page opened without `display`, or with `display: "tab"`, is unchanged.
- **Plugins, now.** The modal carries its own close control. On that close the plugin asks "Close without saving?" when the last `unsaved` is `true`, removes the frame and reads §23 again, as it does after `closed` today. Until the date both work, so a connector that adds its own close now keeps working before and after.
- **Rule 4.** `closed` stays in the event list. Once the change takes effect, a page opened with `display: "frame"` no longer sends it; `ready`, `changes` and `saved` are unchanged.

**v1.39.1** (2026-12-01) — **Wording only, no change for senders**. PATCH bump per the [Versioning](#versioning) rule (clarification only — no new endpoint, no new field, no new value, no shape change):
- **§18 website fallback.** §18 said that the fallback fills only `logo_url`, `primary_colour` and `font_family` from the store's homepage. It now states what the engine does. The engine reads once, before the store's first design opens, for every store. It reads the store's latest Smaily email first and fills `logo_url`, `primary_colour`, `button_radius`, `font_family`, `heading_font_family`, `text_colour` and `background_colour`. It reads the homepage second and fills `logo_url`, `primary_colour`, `font_family`, `accent_colour`, `button_radius` and `heading_font_family`. A read value fills only an empty field or one the read filled before. A `platform`, `merchant` or `setup_page` value always stays.
- **Source.** A value from the email is stored with source `website` and a `source_setting` that starts with `email:`. The GET's source list does not change.

**v1.39.2** (2026-12-02) — **Wording only, no change for senders**. PATCH bump per the [Versioning](#versioning) rule (clarification only — no new endpoint, no new field, no new value, no shape change). INT-353:
- **§18 website fallback, the emails.** §18 said that the engine reads the store's latest Smaily email. It now reads up to six of the store's recent sent campaigns' designs, skips a campaign that marks a time-bound promotion (by its campaign or design name, or its banner's file name or description), and takes for each field the value that most of the read emails share. With two or more emails a value must be in at least two of them; a single email counts only when it is the only one read.
- **§18 website fallback, the homepage.** Without `store_url`, the engine reads the root of the base URL of the store's product links (for example `https://shop.example/` for `https://shop.example/product/`), then the base URL itself.

**v1.39.3** (2026-12-02) — **Wording only, no change for senders**. PATCH bump per the [Versioning](#versioning) rule (clarification only — no new endpoint, no new field, no new value, no shape change). INT-354:
- **§18 website fallback, the AI read.** The engine also reads the store's homepage with AI, once per store, after the design page has opened. From the page's own images it may fill `logo_url` (PNG, JPEG or GIF only; never a campaign or sale banner); from the page's own colours, or a colour that clearly appears in its images, `primary_colour`, `accent_colour`, `text_colour` and `background_colour`. It runs within the store's AI spending limit.
- **Order and source.** An AI value is stored with source `website` and a `source_setting` that starts with `ai:`. It may replace a value the homepage's fixed rules read, and such a value never replaces it; a value from the emails, and a `platform`, `merchant` or `setup_page` value, always stay. The GET's source list does not change.

**v1.40.0** (2026-12-02) — **No change for senders**. MINOR bump per the [Versioning](#versioning) rule: an additive param (`optout_min_count`) on a read-only rule, no new endpoint and no change to how a connector calls the engine. INT-331, Erkki 2026-12-02:
- **The opt-out stop needs at least 2 opt-outs.** At 50 sends one opt-out is 2%, so a single opt-out stopped an email. The automatic stop for opt-outs now needs at least 2 opt-outs in the 7-day window, besides more than 1% of the sends and at least 50 sends. 1 complaint still stops the email.
- **§12 `automatic_stop`.** `params` gets `"optout_min_count": 2`, and `label_et` / `label_en` name the minimum. A connector that shows the label needs no change; one that builds its own text from `params` can read the new param.
- **§20 Automatic stop** states the same rule.

**v1.40.1** (2026-12-03) — **Wording only, no change for senders**. PATCH bump per the [Versioning](#versioning) rule (clarification only — no new endpoint, no new field, no new value, no shape change):
- **§21 Status.** §21 said that the start is switched off in production until the terms are published. The start is open in production since 2026-11-23, and `GET /api/v1/onboarding/status` answers `start_open: true`. The engine can still switch the start off; it then answers `404 not_found` and `start_open: false`, as before.
- **§21 frame mode.** The frame mode is built and available in production. The engine frames the start window for the shop's own origin, an `https` origin in the same registrable domain, and the app hosts the engine lists. When `platform` is `shopify`, the engine also lets `https://admin.shopify.com` hold the frame; it compares `platform` exactly, so send it in lower case. The engine has not yet announced the frame mode for general use. A connector keeps the new-window flow and the paste-link field as its fallback.

**v1.40.2** (2026-12-03) — **Wording only, no change for senders**. PATCH bump per the [Versioning](#versioning) rule (clarification only — no new endpoint, no new field, no new value, no shape change). NOC-197:
- **§23 Contact fields.** Other Smaily services mirror the slot field names `rec_N_*` (N = 1 to 9, 11 fields per slot) and the template rules that show a slot: `{% if rec_N_sku %}` around each slot, the whole section hidden on `{% if rec_1_sku %}`, and the link fields used unchanged. The engine announces a change to those names or rules to those services before it ships.

**v1.40.3** (2026-12-03) — **No change for senders**. PATCH bump: an additive Smaily contact field that the engine writes, no new endpoint and no change to how a connector calls the engine. INT-375, Erkki 2026-12-03:
- **Back-in-stock link path.** The back-in-stock email carries a new contact field `rec_bis_link_path`: the same link as `rec_bis_link_url` (the customer's website link in their language, with the tracking parameters) without the scheme and domain. Smaily tracks a click only on a link that starts with a literal address, so a template writes `https://<store>/{{rec_bis_link_path}}`, as with `rec_N_link_path` and `rec_rep_link_path`. `rec_bis_link_url` does not change, and a template that uses it still works.
- **§11 `back_in_stock` recipe** names `rec_bis_link_path`; **§23 Contact fields** lists the back-in-stock fields.

**v1.40.4** (2026-12-09) — **Wording only, no change for senders**. PATCH bump per the [Versioning](#versioning) rule (clarification only — no new endpoint, no new field, no new value, no shape change). INT-380:
- **§9 What persists after DELETE.** The `gdpr_audit_log` row kept after a delete holds the date, the action and a one-way hash of the identifier and of the email; no content and no readable address. The section said it kept the email.

**v1.40.5** (2026-12-16) — **Wording only, no change for senders**. PATCH bump per the [Versioning](#versioning) rule (clarification only — no new endpoint, no new field, no new value, no shape change). Erkki 2026-12-16:
- **§12 `automatic_stop`, §20 Automatic stop.** An opt-out from the email that was the customer's first email from the store, as far as the engine knows, does not count toward the opt-out stop: contacts opt out of a first email about ten times as often as of later ones, whatever the email says. The send still counts, and 1 complaint still stops the email. The thresholds and `params` do not change; `label_et` / `label_en` say it.
- **§11 `post_purchase`.** `description_et` / `description_en` say that the email goes only for an order at most 7 days old at send time; for an older order the engine skips the send and does not send it later.

**v1.40.6** (2026-12-16) — **Wording only, no change for senders**. PATCH bump per the [Versioning](#versioning) rule (clarification only — no new endpoint, no new field, no new value, no shape change). INT-397, Erkki 2026-12-16:
- **§11 `post_purchase`.** `description_et` / `description_en` say that, when the daily limit is full, the newest orders go first and the rest up to 3 days later. The 7-day order age still applies at send time.

### Appendix F: Migration notes

**N-6 — `discount_price` → `compare_price` is a semantic inversion, not a literal copy.**
The legacy `discount_price` was the *lower* (on-sale) price; `compare_price` is the *higher* (pre-sale, "was") price. A literal `compare_price ← discount_price` copy therefore produces `compare_price < price` for genuinely discounted rows, which the new logic reads as **"no sale"** (sale exists only when `compare_price > price`). A simple value-match verification does **not** catch this — the copy succeeds technically while the meaning is wrong.

Correct migration paths:
- **Preferred:** re-ingest from the plugin, which sends the correct `price` + `compare_price` directly.
- **Alternatively:** a transform that places the old *regular* price into `compare_price` (not the discounted price), so `compare_price > price` holds for actually-discounted items.

(The W3 backfill, migration `0027`, did the literal copy by design — acceptable there because the data was test-only and 0 rows carried `discount_price`; production data arrives fresh from the plugin.)

---

**End of document**
