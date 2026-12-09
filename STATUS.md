# Smaily Connect — Current Status

**Single source of "where we are now."**

> ## Keeping this current — NOT optional
> A handoff doc that goes stale is worse than none: it hands the next agent
> false confidence. This file MUST be updated as part of the same commit that
> changes reality — never "later."
>
> **Update this file in the SAME commit when you:**
> - finish a sub-PR (move it to done, add the commit hash)
> - sync the contract (record the engine commit + what changed)
> - hit, resolve, or newly defer a lock condition / blocker
> - reach a milestone or change the roadmap
>
> **The rule:** if a change makes this file wrong, the change isn't done until
> this file is fixed in the same commit. Stale status is a defect — treat it
> like a failing test. If you (an agent) notice this file disagrees with the
> repo, fixing it is in-scope right now, not a separate task. Also bump
> _Last updated_ below.
>
> This already bit us once: the README roadmap table said Customers/Orders were
> "Pending / Awaiting W4/W5" long after they shipped, because it was written
> once and never refreshed. Don't let this file become that.

If this file and your memory disagree, trust this file and fix it. The roadmap
table in README is a high-level view; this is the working register.

_Last updated: 2026-12-09 (bump), **3.29.0 bump prepared, not released; release gate green** — the version is 3.29.0 in the ten places the release reads it and `readme.txt` carries the 3.29.0 changelog and upgrade notice (bump commit `c4555bf`, branch `erkki/release-3.29.0`, PR #455 open, not merged); both pre-3.29.0 audit reports and the INDEX row carry Erkki's dispositions; the local gate on the bump commit: VERIFY OK (43 checks), Plugin Check 2.2.0 0 ERRORS / 17 WARNINGS, `ci:strict` exit 0; the #451 audit bullet says merged, bullets for #453, #452, #454 and the bump added, the handoff rewritten; before that, 2026-12-09 (later), after #448 and #449 merged on main after 3.28.0, unreleased (the CON-511 and CON-510 bullets after the CON-72 bullet; the handoff of the same day updated in place); before that, 2026-12-09, after #443–#446 merged on main after 3.28.0, unreleased (the five bullets after the CON-509 bullet, the handoff rewritten); before that, 2026-12-08 (night), after #435–#441 merged on main after the 3.28.0 publish, unreleased (the seven bullets after the "3.28.0 — LIVE" bullet, the handoff rewritten); before that, after the 3.28.0 publish (**3.28.0 LIVE on wordpress.org** — PR #433 merged as main `f3dee1c`, tag `3.28.0`, GitHub release with the CI-built ZIP (release.yml run 48147313301 green, 1 150 450 B, re-verified after download: VERIFY OK), `./release.sh -u sendsmaily` by Erkki (SVN r3853424; the plugin API 1.2 returns 3.28.0, active installs 2000), docs site published over FTPS (md5 `0d35bde7025ee8e57c604c569bcb5b59` = main); Erkki approved the release on Linear CON-508 after the release gate was green and every Estonian text was approved; the bump bullet becomes the 3.28.0 live bullet, the bullets of #411–#432 say shipped in 3.28.0, the wordpress.org trend carries the reading after the publish, the handoff rewritten); before that, later that night (**3.28.0 release gate green, integration suite green on WordPress 7.2** — the two 7.2 failures were test-only (not merchant-facing: 7.2's `wp_kses()` attribute order/case and `add_inline_script()` dropping 7.1's leading `false`), fixed in `3199a68`; the suite on a fresh 7.2 env 905 / 0 failures; the INDEX row, the audit report, the bump bullet and the handoff say so); before that (**3.28.0 release gate green after two fixes; two WordPress 7.2 test failures open** — Plugin Check's 1 ERROR / 18 WARNINGS fixed on the branch (`cb8d619` a `phpcs:ignore` on the Discount Rules filter, `ed3de29` WordPress 7.2 as `Tested up to` and the integration baseline); the rebuilt ZIP: VERIFY OK, Plugin Check 0 ERRORS / 17 WARNINGS; the integration suite on 7.2 has 2 failures that pass on 7.1; the INDEX row, the audit reports, the bump bullet and the handoff say so); before that the same night (**3.28.0 bump prepared, not released; release gate NOT green** — the version is 3.28.0 in the ten places the release reads it and `readme.txt` carries the 3.28.0 changelog and upgrade notice (bump commit `31be6f7`, branch `erkki/release-3.28.0`, PR open, not merged); both pre-3.28.0 audit reports and the INDEX row carry Erkki's dispositions; the local gate on the bump commit: VERIFY OK (43 checks), `ci:strict` exit 0, Plugin Check 2.2.0 1 ERROR / 18 WARNINGS (`Tested up to: 7.1 < 7.2`, and a new `NonPrefixedHooknameFound` at `CartPayloadBuilder.php:359`) — recorded, not fixed; the #429 audit bullet says merged, bullets for #430, #431, #432 and the bump added, Erkki's approval of every Estonian text of 3.28.0 recorded, the handoff rewritten); earlier the same evening (**record of six later merges and the pre-3.28.0 audit, unreleased** — #423 (CON-505, the back-in-stock fields in the merge-tag reference), #424 (CON-506, fee lines and line-summed totals), #425 (CON-504, the engine's minimum cooldown), #426 (CON-503, §16 for a refused account-mismatch link), #427 (CON-478, the newsletter forms post through the store and start its welcome) and #428 (the snapshot guard refuses a mock connection) are merged on main and the next release carries them; the pre-3.28.0 security + code-quality delta audit is recorded (security 0 / 0 / 0 / 4 Low / 6 Info, code quality 0 High / 1 Medium / 2 Low / 8 Info, dispositions pending); this record adds their bullets and rewrites the handoff); earlier the same day (**record of three later merges, unreleased** — #419 (CON-502, one confirmation for an On hold order: WooCommerce's "Order on hold" email is suppressed while the Smaily confirmation is on), #420 (the integration wrapper, the snapshot guard and `bin/build-i18n.sh` pick the wp-env that mounts this checkout) and #421 (CON-495, Smaily's common email parameters in every automated email) are merged on main and the next release carries them; this record adds their bullets and rewrites the handoff); earlier the same day (**batch record of six merges, unreleased** — #415 (the CI memory limit), #413 (the contract sync to v1.40.3), #414 (CON-500, the order confirmation once the order is paid), #411 (CON-324, the approved admin notice text), #412 (CON-476, the TranslatePress profile language) and #416 (CON-501, extra order fields for the transactional emails) are merged on main and the next release carries them; this record adds their bullets, appends the 2026-12-08 wordpress.org reading to the gauge trend and rewrites the handoff); before that 2026-11-27 (**3.27.0 LIVE on wordpress.org** — PR #409 merged as main `46f47ef`, tag `3.27.0`, GitHub release with the CI-built ZIP (release.yml run 46018207456 green, 1 125 819 B), `./release.sh -u sendsmaily` by Erkki (SVN r3829848; the plugin API 1.2 returns 3.27.0, active installs 2000), docs site published over FTPS (md5 `1dbd102a2c017609f31bc6f619acacf5` = main); Erkki approved the release on CON-483 after the gate was green and every Estonian text of 3.27.0 was approved; the bump bullet becomes the "3.27.0 — LIVE" bullet, the #395–#408 bullets say shipped in 3.27.0, the outcome gauges carry the new gauge and the after-publish wordpress.org reading, and the handoff is rewritten); before that 2026-11-27 (**3.27.0 bump prepared, not released** — the version is 3.27.0 in the ten places the release reads it, `readme.txt` carries the 3.27.0 changelog and upgrade notice, and the release gate is green on the bump commit `5e6a7bd`: VERIFY OK (43 checks), Plugin Check 2.2.0 0 ERRORS / 17 WARNINGS; branch `release/3.27.0`, PR #409 open, not merged; bullet below; in the same edit the pre-3.27.0 audit bullet says merged #407 as main `4f64d01`, the audit report's release-gate section records the run and the handoff is rewritten; then Erkki approved every Estonian text of 3.27.0 on 2026-11-27 and the bullets and handoff step (0) say so, leaving only his release approval on CON-483); before that 2026-11-27 (**pre-3.27.0 audit — PR #408 merged** — the Disposition of both audit reports and the INDEX row say M1 is fixed in PR #408 (CON-480 + CON-482) and CQ L1 + L2 in PR #408 (CON-481), merged #408 as main `3f27555`; the INDEX verdict reads "3.27.0 may proceed once its release gate (Plugin Check on the built ZIP) is green"; branch `docs/audit-3.27.0`, PR #407 open, not merged; in the same edit the CON-480 / CON-481 / CON-482 bullets say merged #408 and the handoff names the 3.27.0 bump and release gate next); before that 2026-11-27 (**pre-3.27.0 security + code-quality delta audit** over `3.26.0..54e057f`, PR #407; bullet below); before that 2026-11-27 (**CON-482** — in the account-per-language mode a first-order email or a cart reminder skips a contact who unsubscribed in another Smaily account; same branch, merged #408 as main `3f27555`; bullet below; in the same edit CON-480's Estonian docs sentence is approved (with „ostja“) and the handoff names CON-482 done); before that 2026-11-27 (**CON-480** — in the account-per-language mode a store opt-out reaches every Smaily account, a contact sent without a status to an account that lacks it carries an unsubscribe made in another account, and a profiling objection in another account holds; same branch, merged #408 as main `3f27555`; bullet below; in the same edit the handoff names the audit Disposition and the 3.27.0 bump next); before that 2026-11-27 (**CON-481** — a Smaily queue row whose client cannot be built fails alone instead of stopping every later flush, and uninstall removes the network index; branch `erkki/con-480-a-contacts-unsubscribe-and-profiling-objection`, merged #408 as main `3f27555`; bullet below); before that 2026-11-27 (**CON-475** — on a finished setup whose main Smaily account's saved credentials are incomplete, the profiling-consent check answers its usual fallback instead of stopping the shopper's request with an error, and the My Account opt-out still sticks; branch `erkki/con-475-the-profiling-consent-check-fails-instead-of`, PR #404 open, not merged; bullet below; in the same edit the CON-467 bullet says merged #403 as main `7ec749a` and the handoff is rewritten); before that 2026-11-27 (**CON-467** — on a WordPress multisite network the contacts step of setup and Settings warns when another site of the network sends contacts to the same Smaily account with a different contact sync mode (a network index, each site writes its own entry); branch `erkki/con-467-setup-warns-when-sites-of-one-network-share-a`, PR #403 open, not merged; bullet below; the handoff names it done; in the same edit the CON-464 bullet says merged #402 as main `d6d3d19`); before that 2026-11-27 (**CON-464** — the plugin opens on a Dashboard after setup, in the order and words of Magento's and PrestaShop's, with PrestaShop's Background tasks card and a new Automations card, and the Event Log is its own Log page; the menu reads Dashboard, Initial setup, Settings, Log; branch `erkki/con-464-a-store-owner-sees-the-plugins-state-at-a`, draft PR #402 open, not merged; bullet below; in the same edit the CON-471 / CON-472 bullets say merged #401 as main `b9a16e3`, and the handoff is rewritten); before that 2026-11-27 (**CON-471 + CON-472** — in the account-per-language mode the daily tick mirrors unsubscribes from every language's Smaily account (a cursor per account; a failing account stops none of the others), and the profiling-consent read goes to the contact's own account; branch `erkki/con-471-an-unsubscribe-made-in-a-languages-smaily`, PR #401 open, not merged; bullets below; in the same edit the CON-446 bullet says merged #400 as main `e96ac1e` and the handoff is rewritten); before that 2026-11-27 (**CON-446** — in the account-per-language mode (Mode A) the live contact sync and the contact import send each contact to the Smaily account of its language, else to the fallback (main) account, and the screens show each language's saved account after a reload; branch `erkki/con-446-in-the-account-per-language-mode-each-contact`, PR #400 open, not merged; bullet below; in the same edit the CON-457 bullet says merged #399 as main `e1c4de0` and the handoff is rewritten); before that 2026-11-27 (**CON-457** — a customer's latest-order language is also read where TranslatePress (`trp_language`) and the paid Polylang for WooCommerce add-on (its `PLLWC_Data_Store` API, Erkki's option a of 2026-11-27) store it, so on those stores a customer with no preferred language takes the language they last ordered in; free Polylang stores none; branch `erkki/con-457-on-a-polylang-or-translatepress-store-a`, PR #399 open, not merged; bullet below; in the same edit the CON-442 bullet says merged #395 as main `f89807f`, the bullets of CON-463 (#396), CON-418 (#397) and CON-456 (#398) are recorded as a batch, the handoff is rewritten and records Erkki's outcome-gauge change of 2026-11-27); before that 2026-11-27 (**CON-442** — under "All customers (legitimate interest)" a ticked checkout box sends the contact to Smaily as subscribed, so a shopper who unsubscribed earlier becomes a subscriber again; branch `erkki/con-442-a-shopper-who-ticks-the-newsletter-box-again`, PR #395 open, not merged; bullet below; the handoff names CON-457 next); before that 2026-11-26 (**3.26.0 LIVE on wordpress.org** — PR #393 merged as main `4595667`, tag `3.26.0`, GitHub release with the CI-built ZIP (release.yml run 45889577778 green, 1 099 883 B), `./release.sh -u sendsmaily` by Erkki (SVN r3828144; the plugin API 1.2 returns 3.26.0, active installs 2000), docs site published over FTPS (md5 `1fee4299155f07d155e5ba0cbc21af4d` = main); Erkki approved the release (CON-468) and every Estonian text of 3.26.0 as written; the bump bullet becomes the "3.26.0 — LIVE" bullet, the #378–#392 bullets say shipped in 3.26.0, the outcome gauges carry the after-publish reading and the handoff is rewritten); before that 2026-11-26 (**3.26.0 bump prepared, not released** — the version is 3.26.0 in the ten places the release reads it, `readme.txt` carries the 3.26.0 changelog and upgrade notice, and the release gate is green on the bump commit `612cf17`: VERIFY OK (43 checks), Plugin Check 2.2.0 0 ERRORS / 17 WARNINGS; branch `release/3.26.0`, PR #393 open, not merged; bullet below; in the same edit the audit L1 + L2 bullet says merged #392 as main `88edc60`, the outcome gauges carry the 2026-11-26 reading and the handoff is rewritten); before that 2026-11-26 (**pre-3.26.0 audit L1 + L2** — the `/relay` reads the shopper's session once per request, not once per cart event, and the connection test reuses the stored password of a subdomain saved with a capital; branch `fix/audit-3.26.0-l1-l2`, PR #392 open, not merged; bullet below; in the same edit the audit bullet says merged #391 as main `212d57a`); before that 2026-11-26 (**pre-3.26.0 security + code-quality delta audit** over `3.25.0..54599ea` (#378–#390) — 0 Critical / 0 High / 0 Medium / 2 Low / 8 Info, "3.26.0 may proceed once its release gate is green"; local ZIP built and verified, Plugin Check NOT run (the dev wp-env was stopped); branch `docs/audit-3.26.0`, PR open, not merged; bullet below; in the same edit the CON-431 part A bullet says merged #388 as main `372297f`, and #390 is recorded as merged as main `54599ea`); before that 2026-11-26 (**CON-431 part A** — the engine's §9 deletions and §10 opt-outs are queued and sent from the background within the engine's limit of 10 privacy requests a minute; a 429 waits the engine's time, a failure is sent again, never dropped, and a 401 / 403 holds them until a new connection (Erkki, 2026-11-26); branch `erkki/con-431-gdpr-rate-limit`, PR #388 open, not merged; bullet below; in the same edit the CON-431 (settings) bullet says merged #389 as main `91d3551`, unreleased); before that 2026-11-26 (**CON-431 (settings)** — a Connection save that puts another Smaily account in a saved one's place (or leaves the account-per-language mode) asks first and removes that account's workflows, which then send nothing until chosen again (Event Log: no workflow); Settings tabs stay open while the connection test fails, with a top notice; a subdomain that is not one plain name is refused and a pasted account address is reduced to it; the contact import says how many contacts Smaily refused and the Event Log keeps a row with the reason for each one; branch `erkki/con-431-settings-decisions`, PR #389 open, not merged; bullet below; in the same edit the CON-427 bullet says merged #387 as main `074d925`, unreleased; PR #388 (CON-431 part A, privacy requests) is open, not merged); before that 2026-11-26 (**CON-427** — a variable product's page view is keyed on its default variation (else the first published one), and a cart event that names only the parent on the variation the cart took, so both join a catalog row, branch `erkki/con-427-variation-event-keys`, PR #387 open, not merged; bullet below; in the same edit the CON-386 bullet says merged #386 as main `b57f887`, unreleased); before that 2026-11-26 (**CON-386** — the first-order email follows the abandoned-cart reminder's consent rule, extracted into the shared `AutomationConsent`, branch `erkki/con-386-first-order-consent`, PR #386 open, not merged; bullet below; in the same edit the CON-455 bullet says merged #385 as main `41d2f6c`); before that 2026-11-26 (**CON-455** — the store owner sends a test email of a Campaign Intelligence email (§19) and turns its test mode off, with a confirmation, and back on (§20) from the plugin; "Activate for real…" and its waiting state are gone, branch `erkki/con-455-test-send-and-test-mode-switch`, PR #385 open, not merged; bullet below; in the same edit the CON-354 bullet says merged #384 as main `a03a62e`, unreleased, Estonian approved); before that 2026-11-26 (**CON-354** — the engine customer row (§4) takes its `language` from `ContactLanguageResolver`, the Smaily contact sync's rule, never the WordPress profile locale, branch `erkki/con-354-engine-customer-language`, PR #384 open, not merged; bullet below; in the same edit the v1.37.2 contract sync bullet says merged #383 as main `3a49126`); before that 2026-11-26 (**contract sync v1.37.1 → v1.37.2**, engine `09bebd7`, status only — §19 test send and §20 go-live are live; the integration mock returns their endpoints-map keys, branch `docs/contract-sync-09bebd7`, PR open, not merged; bullet below; in the same edit the CON-449 bullet says merged #382 as main `6ae70e4`, unreleased, Estonian approved); before that 2026-11-26 (**CON-449** — the storefront recommendation cards bring a default grid stylesheet and an add-to-cart button whose purchase is credited like the card's, branch `erkki/con-449-recommendations-grid-button`, PR #382 open, not merged; bullet below; in the same edit the CON-395 bullet says merged #381 as main `f3fa5c4`, unreleased, Estonian approved); before that 2026-11-26 (**CON-395** — a retried contact sync never marks a contact subscribed after a newer delivered subscription change, and the Event Log's Retry refuses such a row, branch `erkki/con-395-stale-contact-retry`, PR #381 open, not merged; bullet below; in the same edit the #378 / #379 / #380 bullets say merged, unreleased, and CON-441's Estonian is approved); before that 2026-11-26 (**CON-441** — in the account-per-language mode a passed test of the fallback account unlocks the setup's Continue and is saved as the main account, branch `erkki/con-441-connect-step-fallback-account`, PR open, not merged; bullet below); before that 2026-11-26 (**CON-439** — a guest who ticks the checkout newsletter box reaches Smaily in every contact sync mode, branch `erkki/con-439-checkout-tick-always-syncs`, PR #379 open, not merged; bullet below); before that 2026-11-26 (**contract sync v1.34.0 → v1.37.1**, engine `63c02d1`, the personal-data export lists the two new engine arrays, branch `docs/contract-sync-63c02d1`, PR #378 open, not merged; bullet below; the WordPress.org re-review of 3.24.1 / 3.25.0 is finished (Erkki, 2026-11-26), so it left the handoff); before that 2026-11-20 (**3.25.0 LIVE on wordpress.org** (SVN r3813383) and on the docs site; the "PR open, not merged" bullets of #362–#375 now say "shipped in 3.25.0"; bullet below); before that 2026-11-20 (**3.25.0 bump prepared, not released**: branch `release/3.25.0`, PR open, not merged, no tag; pre-3.25.0 security delta audit 0 Critical / 0 High / 0 Medium / 0 Low / 6 Info; bullet below); before that 2026-11-20 (**CON-353**: the product RSS feed sends descriptions as HTML and titles as plain text, branch `erkki/rss-plain-text`, PR open, not merged; bullet below); before that 2026-11-20 (**review fixes after the banners and self-onboarding**: security fixes + simplification, branch `chore/review-fixes-banners-onboarding`, PR open, not merged; bullet below); before that 2026-11-20 (**CON-175**: "Try Intelligence free" starts Campaign Intelligence from the plugin (contract §21), branch `erkki/con-175-self-onboarding`, PR open, not merged; bullet below); before that 2026-11-20 (**contract sync v1.33.0 → v1.34.0**, engine `de3578b`, docs only, branch `docs/contract-sync-de3578b`, PR open, not merged; bullet below); before that 2026-11-20 (**CON-350 follow-up**: the Campaign Intelligence banner's Contact Smaily button opens `https://smaily.com/consultation/`, branch `erkki/con-350-consultation-link`, PR open, not merged; bullet below); before that 2026-11-19 (**CON-350 + CON-351**: the Campaign Intelligence and Smaily invitation banners, branch `erkki/con-350-351-banners`, PR open, not merged; bullet below); before that 2026-11-19 (**after-CON-314 tidy-up**: four small follow-ups, branch `chore/after-con-314-tidy-up`, PR open, not merged; bullet below); before that 2026-11-19 (**CON-314**: the admin bundle uses WordPress core's React — Plugin Check 2.2.0 gives 0 ERRORS / 17 WARNINGS, branch `erkki/con-314-wordpress-react`, PR open, not merged; bullet below); before that 2026-11-19 (**CON-348**: the newsletter forms' default return address keeps a percent-encoded path, and the RSS Limit field never shows more than 100, PR open, not merged; bullet below; I1 of the 3.24.1 security delta audit resolved by it); before that 2026-11-19 (**CON-68**: fields shown at My Account registration are saved, PR open, not merged; bullet below); before that 2026-11-19 (**CON-349**: the legacy order-date index stores and logs an error code, never the database's text, branch `erkki/con-349-index-error-code`, PR open, not merged; bullet below); before that 2026-11-19 (the dev-site snapshot guard also restores the Smaily settings, branch `tooling/snapshot-guard-smaily-settings`, not merged; bullet below); before that 2026-11-19 (**CON-347**: the Campaign Intelligence tab says how to show recommendations in the store, PR open, not merged; bullet below); before that 2026-11-19 (**3.24.1 LIVE on wordpress.org** (STATUS-only record): PR #360 merged as main `9e73615`, tag `3.24.1`, release.yml run 44484911842 green, CI asset `smaily-connect.zip` 1 098 461 B VERIFY OK; Erkki ran `./release.sh -u sendsmaily` (SVN r3810955, `trunk/readme.txt` Stable tag 3.24.1, `tags/3.24.1` present); Erkki approved the CON-345 Estonian sentence and the docs site published over FTPS (live md5 `6ccd6e62…` = `docs/site/index.html` on main); the bump bullet below turned into the 3.24.1 LIVE bullet (with the WordPress.org deadline record), the CON-343..346 bullets now say "shipped in 3.24.1 (2026-11-19)"; gauges 3.24.1 / 2000; the handoff below rewritten (WordPress.org re-review first, then CON-347)); before that 2026-11-19 (3.24.1 bump prepared on PR #360: branch `release/3.24.1`, the security delta audit over `3.24.0..bd9955f` — 0 Critical / 0 High / 0 Medium / 0 Low / 5 Info, `docs/audits/SECURITY_DELTA_AUDIT_2026-11-19_3.24.1.md` — and the release-gate row in `docs/audits/INDEX.md`; bullet below); before that 2026-11-19 (CON-344/345/346 pre-3.24.1 security review fixes, merged #359 as main `bd9955f`, not released); before that 2026-11-19 (CON-343 profile fields show only the edited user's values, merged #358 as main `2648219`, not released); before that 2026-11-18, **3.24.0 LIVE on wordpress.org** (session close after the 3.24.0 publish; STATUS-only record): PR #355 merged as main `94a4559`, tag `3.24.0`, release.yml run 44194783928 green, CI asset VERIFY OK; Erkki ran `./release.sh -u sendsmaily` (SVN r3808255), the plugin API (1.2) returns 3.24.0; Erkki approved all 38 Estonian texts of 3.24.0 unchanged, the docs site published over FTPS (live md5 `b64bfb5e…` = `docs/site/index.html` on main `94a4559`); Linear CON-331 closed; the bump bullet below turned into the 3.24.0 LIVE bullet, the post-3.23.0 bullets now say "shipped in 3.24.0 (2026-11-18)", their Estonian texts recorded as approved and published; nothing merged after 3.24.0; gauges 3.24.0 / 2000; the handoff below rewritten (CON-324, CON-339 / CON-340 / CON-341, INT-289, INT-235, INT-283 waiting on others; CON-329, CON-337 in the backlog)); before that 2026-11-18 (**3.24.0 bump prepared** on PR #355, branch `chore/release-3.24.0`, not merged, no tag, no GitHub release; Erkki approved a 3.24.0 release 2026-11-17, Linear CON-331: version 3.23.0 → 3.24.0 in ten files, `readme.txt` changelog + upgrade notice, the release gate (dry-run run 44193673201 on `23b17fa` after merging main `17310a0` (#356, CON-335), VERIFY OK, Plugin Check 2.2.0 exactly the accepted 3 ERRORS / 17 WARNINGS) — bullet below; #353 and #354 recorded as merged; the bullets after 3.23.0 say "ships in 3.24.0"; the handoff below rewritten for after 3.24.0); before that 2026-11-18 (CON-335 queue janitor drain, merged #356 as main `17310a0` — bullet below)); before that 2026-11-17 (pre-3.24.0 audit fixes L1–L4, I2, I7, I9, branch `fix/pre-3.24.0-audit`, PR open, not merged — bullet below; every PR after 3.23.0, #341 and #343–#352, now recorded as merged); before that 2026-11-17 (pre-3.24.0 security + code-quality audit, PR open, not merged — bullet below); before that 2026-11-17 (CON-330 order without an email skipped, merged #351 as main `3d0497a` — bullet below); before that 2026-11-17 (CON-328 payment reminder, merged #350 as main `7d3c2fc` — bullet below); before that 2026-11-17 (PRO-4263 + CON-325, merged #348 as main `acdeef9`: the block checkout's newsletter box and the classic billing email reach the cart tracker before the order — bullet below); before that 2026-11-17 (CON-327 + CON-326 abandoned-cart fixes, merged #347 as main `c800332` — bullets below); before that 2026-11-17 (CON-321, merged #344 as main `5b5b467`: the invitation to a store with no connected Smaily account — bullet below); before that 2026-11-17, **CON-323 connection prefix** merged #345 as main `746e589` (unreleased): the plugin applies the contract v1.33.0 connection prefix to every key it sends — bullet below; the contract sync v1.33.0 merged as #343 (main `9b60af6`); before that 2026-11-17, contract sync v1.32.0 → v1.33.0 merged #343 as main `9b60af6` (engine `0fc9d05`, INT-285; docs only, unreleased): the contract copy is byte-identical to engine `0fc9d05` (md5 `88bc1a52…`), which ends the red `Contract staleness` run on main (red since 2026-11-14) — bullet below; before that 2026-11-13, **3.23.0 LIVE on wordpress.org** (session close after the 3.23.0 publish; STATUS-only record): PR #340 merged as main `ea79fdb`, tag `3.23.0`, release.yml run 43488918944 green, CI asset VERIFY OK; Erkki ran `./release.sh -u sendsmaily` (SVN r3801068), the plugin API (1.2) returns 3.23.0; the docs site published over FTPS (live md5 `11de56f6…` = `docs/site/index.html` on main `26fad76`); Linear CON-313 closed; the bump bullet below turned into the 3.23.0 LIVE bullet, the post-3.22.0 bullets now say "shipped in 3.23.0 (2026-11-13)", the Estonian texts of #331 / #332 / #334 / #336 / #337 recorded as published; **merged after 3.23.0, unreleased:** #341 as main `26fad76` (contract sync v1.31.0 → v1.32.0, engine `0fc11e5`, INT-259; the personal-data exporter exports the §8 `outcome_events` array) — bullet below; the contract copy is v1.32.0 at engine `0fc11e5` (the engine changed the contract four times on 2026-11-13) and `Contract staleness` is green on main `26fad76` (run 43490299069); gauges 3.23.0 / 2000; the handoff below rewritten); before that 2026-11-13, **3.23.0 bump prepared** on branch `chore/release-3.23.0` (PR #340), not merged, no tag: Erkki approved releasing main as 3.23.0 on 2026-11-13 (Linear CON-313) after the after-3.22.0 audit (#339; its M1 accepted by Erkki, follow-up CON-314); version 3.22.0 → 3.23.0 in ten files (13 spots), the `= 3.23.0 =` changelog + upgrade notice, `docs/INSTALL.md`, DECISIONS "Plugin Check 2.2.0 inlined-React errors accepted for 3.23.0", CLAUDE.md (the dev wp-env now runs from `connect-woo`; the PCP gate expects 3 ERRORS / 17 WARNINGS under Plugin Check 2.2.0); bullets for #336 / #337 / #338 / #339 and the 3.23.0 bump bullet below, the post-3.22.0 bullets now say "ships in 3.23.0", Erkki's approval of the Estonian texts of #336 / #337 recorded; release gate on `6bf02e0`: release.yml dry-run run 43487318862 green, ZIP 1 079 913 B, VERIFY OK, Plugin Check 2.2.0 3 ERRORS / 17 WARNINGS — exactly the accepted set, recorded in `docs/audits/INDEX.md`; the handoff below rewritten); before that 2026-11-13, after 3.22.0 (batch STATUS record: **six PRs merged after 3.22.0, unreleased**: #330 as main `3e0279e` (contract sync v1.29.0 → v1.31.0, engine `227d0d9`), #329 as main `832e383` (CON-304 — a product the catalog import cannot load fails alone), #331 as main `b7c64a8` (CON-291 — a background upgrade error stays out of the queue run; the schema gate reads the column), #333 as main `c7e90bb` (contract sync to engine `e91335f`, still v1.31.0, §21 wording only), #332 as main `6c9fd25` (CON-203 — per-language workflows found under a locale code; TranslatePress carts record the shopper's language), #334 as main `552035b` (CON-286 + CON-305 — an unreadable import state is an error; unreadable contacts counted apart); one bullet each below under "Merged after 3.22.0, unreleased"; Erkki approved every new Estonian text of #331 / #332 / #334 unchanged, the docs site is not yet published with them; the contract copy is v1.31.0 at engine `e91335f` and `Contract staleness` is green again; the handoff below rewritten (CON-311 added, the next release with #329–#334, today's backlog additions)); before that 2026-11-13, session close after the 3.22.0 publish (**3.22.0 released and LIVE on wordpress.org**: PR #327 merged as main `2084d8d`, tag `3.22.0`, release.yml run 43434527412 green, CI asset `smaily-connect.zip` 1 073 147 B, `verify-release-zip.sh … 3.22.0` VERIFY OK; `release.sh` run (SVN revision r3800487), the plugin API returns 3.22.0 / 2000 installs; docs site published over FTPS from `2084d8d`, live md5 `319801d6…`; Linear CON-310 closed; the bump bullet is now the 3.22.0 LIVE bullet, the post-3.21.1 bullets now say "shipped in 3.22.0 (2026-11-13)", the three Estonian texts are marked approved and published; the gauges and the handoff below refreshed, the pre-3.22.0 audit's open Info items I3 / I4 / I5 / I7 / I8 added to the backlog); before that 2026-11-13, **3.22.0 bump prepared** on branch `chore/release-3.22.0` (PR #327), not merged, no tag: version 3.21.1 → 3.22.0 in ten files (13 spots: the nine of earlier bumps plus `tests/Unit/Report/ReportBuilderTest.php`'s `product_version` pin, now listed in CLAUDE.md), `readme.txt` `= 3.22.0 =` changelog + upgrade notice (the 3.20.0 entry and notice dropped; Changelog 4 654 / 5 000 characters), `docs/INSTALL.md`; bullets added for the pre-3.22.0 audit #325 and its fixes #326, the post-3.21.1 bullets now say "ships in 3.22.0", Erkki's approval of the three Estonian texts recorded, the handoff item (1) rewritten; the release gate (CI-built ZIP + Plugin Check) is in the bump bullet below and in `docs/audits/INDEX.md`); before that 2026-11-13, batch STATUS record (**six PRs merged after 3.21.1, unreleased**: #319 as main `b73f625` (CON-284 — a stopped history import's final §25 report carries `stop_reason`; with the contract sync v1.25.0 → v1.29.0, engine `d856e2e`; CON-284 closed), #320 as main `bff453f` (PRO-4253 — an abandoned-cart reminder goes out in the storefront language of the last cart change), #321 as main `21cd1f7` (CON-290 — the installation report to Smaily's subscription service), #318 as main `0d10ee0` (PRO-4252 — the storefront forms get only the newsletter box), #322 as main `2087093` (CON-309 — a stored Female gender reaches Smaily as Female), #323 as main `afbac7f` (simplification refactor, no behaviour change); one bullet each below, the CON-284 interim bullet and the PRO-1683 gender note point to the new work; three Estonian texts await Erkki's proofread; the handoff below rewritten for 3.22.0; gauges 3.21.1 / 2000, flat for seven weeks; README's WordPress "Tested up to" corrected to 7.1); before that 2026-11-04, session close after #315 / #311 / #316 (**three more PRs merged after 3.21.1, unreleased**: #315 as main `0782d5b` (CON-284 interim final §25 report; CON-284 stays open, blocked by INT-225), #311 as main `cb7e3ce` (CON-302 Magento parity, all Estonian texts approved 2026-11-04), #316 as main `93f9d5c` (simplification refactor, no behaviour change); the CON-284 and CON-302 bullets say merged, a #316 bullet added; the handoff below rewritten for the next release (suggested 3.22.0, delta audit first) and the dev wp-env note; gauges 3.21.1 / 2000, flat since late September); before that 2026-11-04, session close (**3.21.1 released and LIVE on wordpress.org**: PR #307 merged as main `65fc009`, tag `3.21.1`, release.yml run 41879884671 green, CI asset `smaily-connect.zip` 1 050 200 B, `verify-release-zip.sh` VERIFY OK; `release.sh` run (SVN revision r3784676, `tags/3.21.1`, trunk Stable tag 3.21.1), the plugin API returns 3.21.1 / 2000 installs; Plugin Check not run, accepted by Erkki; the Estonian proofread approved; docs site published over FTPS from `65fc009`, live md5 `ff8cad2a…`; the CON-282 and audit bullets now say shipped in 3.21.1, the #308 / #309 / #310 / #312 / #313 bullets say merged after 3.21.1, unreleased (main `234a726` merged in; #312's Estonian approved); the gauges and the handoff below refreshed); before that 2026-11-04 (**3.21.1 bump prepared** on branch `chore/release-3.21.1` (on top of the audit PR #306), not merged, no tag: version 3.21.0 → 3.21.1 in the nine files (12 spots incl. the `.pot` `Project-Id-Version`), `readme.txt` `= 3.21.1 =` changelog + upgrade notice (the 3.19.0 entry and notice dropped for the 5 000-character limit), the CON-282 bullet says "ships in 3.21.1", the handoff below rewritten); before that 2026-11-04 (pre-3.21.1 audit of CON-282 recorded — `docs/audits/SECURITY_CODE_QUALITY_DELTA_AUDIT_2026-11-04_PRE_3.21.1.md`, 0 Critical / 0 High / 0 Medium / 2 Low / 6 Info, "3.21.1 may proceed", Plugin Check not run; the CON-282 bullet now says merged #305); before that 2026-11-04 (CON-282, Urgent — the history import loop of 3.21.0 on a schema without migration 013: a batch walks only a running import, a failed start or state read is never taken as ended, the background imports wait for the schema, the upgrade also runs from Action Scheduler, migration 012 defers instead of blocking 013, and a one-time re-run of the history import (Erkki approved 2026-11-04); PR #305 open, not merged, ships in 3.21.1; see its bullet below and the handoff); before that 2026-11-03, session close (**3.21.0 released and LIVE on wordpress.org**: PR #302 merged as main `fa61174`, tag `3.21.0`, release.yml run 41629802246 green, CI asset `smaily-connect.zip` 1 047 234 B, `verify-release-zip.sh` VERIFY OK; `release.sh` run (SVN revision r3781731, `tags/3.21.0`, trunk Stable tag 3.21.0), the plugin API returns 3.21.0 / 2000 installs; the Estonian proofread approved with no corrections; docs site published over FTPS, live md5 `6e284eba…` = `docs/site/index.html` on main; the post-3.20.0 bullets now say "shipped in 3.21.0 (2026-11-03)", the gauges and the handoff below refreshed); before that 2026-11-03 (main `0976715` — the pre-3.21.0 audit #301 and CON-275 #303 — merged into the bump PR #302; both now have bullets marked "ships in 3.21.0", the readme 3.21.0 changelog has a Privacy line for CON-275, and the handoff names the release gate issue CON-278); before that 2026-11-03 (**3.21.0 bump prepared** on PR #302, branch `chore/release-3.21.0`, not merged, no tag: version 3.20.0 → 3.21.0 in the nine files (12 spots), readme External services / description / `= 3.21.0 =` changelog + upgrade notice (2026-11-02 audit L4, now fixed; the audit report and its register row say so), docs-site EN + ET pairs for the consenting-login customer send and the posts-table index, the post-3.20.0 bullets now say "ships in 3.21.0", the handoff below rewritten. Remaining: Erkki's release approval → GitHub release → `release.sh` → Estonian proofread → docs publish); before that 2026-11-03 (main (with #298 CON-267 and the contract sync v1.24.0 #300) merged into the CON-268 PR #299; the audit report, its register row and its STATUS bullet now record M1 as fixed in #299 (CON-268)); before that 2026-11-03 (CON-268 — a login sends nothing to Campaign Intelligence: it sets the visitor-token cookie and queues one Action Scheduler action (`smly_rec_login_merge`, group `smaily-rec-login-merge`) that sends the customer (§4, with marketing consent, contract v1.23.0 group c) and then the §7 merge, retrying a `404 customer_not_found` once after the customer is sent; PR #299, see its bullet below. Also corrected here: the contract sync v1.23.0 is merged #297 — its bullet and the unreleased list said "PR #297"); before that 2026-11-03 (main (with the audit #296 and the contract sync v1.23.0 #297) merged into the CON-267 PR #298; the audit report, its register row and its STATUS bullet now record L1 as fixed by #298 (CON-267)); before that 2026-11-02 (CON-267 — the legacy posts-table index is added online or not at all: no plain `ADD INDEX` fallback, a refused online clause is a permanent failure, audit L1; PR #298, see its bullet below); before that 2026-11-03 (main (with the contract sync v1.23.0, #297) merged into the audit PR #296; the audit's dispositions recorded: M1 is being fixed in CON-268 (the login merge moves to a background job; in progress, not merged), L1 → CON-267 (the index is added only by an online build and never retried after a refusal; PR #298, not merged), the contract-sync blocker is resolved by #297. Also corrected here: #297 is merged — its bullet and the unreleased list said "PR #297"); before that 2026-11-02 (pre-release security + code-quality re-audit of `3.20.0..cf48442` recorded — 0 Critical / 0 High / 1 Medium / 6 Low / 12 Info; report `docs/audits/SECURITY_CODE_QUALITY_DELTA_AUDIT_2026-11-02_POST_3.20.0.md` + its register row; L5–L7 fixed in the same PR #296; see its bullet below. Also corrected here: CON-251 is merged #295 — the unreleased list said "PR #295"); before that 2026-11-02 (contract sync v1.22.0 → v1.23.0 — engine `a35a94d`, INT-195, PR #297, a customer who logs in with marketing consent is a third group of the §4 customer scope, sent at that login before the §7 merge, and a merge that answers `404 customer_not_found` may be retried once after the customer is sent; no shape change, so no plugin code or mock change; the plugin does neither yet, an optional step left to a Story; see its bullet below. Also corrected here: CON-251 is merged #295 — its bullet and the unreleased list said "PR #295"); before that 2026-11-02 (CON-251 — a customer with marketing consent gets a store `vs_` visitor token at login, set by the server and sent in the §7 merge; every login with a token calls the merge once; the cookie stays after logout; PR #295, unreleased; see its bullet below. Also corrected here: CON-259 is merged #294 — its bullet and the unreleased list said "PR #294"); before that 2026-11-02 (CON-259 — a store connected to Campaign Intelligence on legacy order storage gets the index `smaily_connect_order_date` `(post_type, post_date_gmt, ID)` on the posts table, added once in a background Action Scheduler action with online DDL; Erkki approved the core-table schema change 2026-11-02 and decided the same day that only a connected store gets it; PR #294, see its bullet below. Also corrected here: the contract sync v1.22.0 is merged #293 — its bullet and the unreleased list said "PR #293"); before that 2026-11-02 (contract sync v1.21.0 → v1.22.0 — engine `d5cd2a6`, INT-194, PR #293, an identity merge binds a store-created `vs_` token with the same rules as an order (§7), and a merge renews the token (§5, §15); no shape change, so no plugin code or mock change; the plugin does not yet create a token at login, an optional new step left to a Story; see its bullet below. Also corrected here: the contract sync v1.21.0 is merged #291 — its bullet and the next-session block said "PR #291"); before that 2026-11-02 (CON-236 — a Campaign Intelligence import run now sends at 5 requests a second for up to 40 s and stops on a 429; merged #292, unreleased; see its bullet below); before that 2026-11-02 (contract sync v1.20.0 → v1.21.0 — engine `63d5b84`, INT-171, merged #291, several websites in one engine store; every new field is optional and a single-website store sends none, so no plugin code or mock change; a unit test pins that the setup exchange sends no `store_config`; see its bullet below. Also corrected here: CON-248 (#290) is merged on main and unreleased — its bullet and the unreleased list said "PR #290"); before that 2026-11-02 (CON-248 — the plugin reports the history import's progress to Campaign Intelligence (§25) and counts the rows the engine accepted in the new column `smly_plus_backfill_job.sent_count`, **schema migration 013** (schema version 13, approved by Erkki 2026-10-29); the Orders card shows one bar for the part being sent; PR #290, see its bullet below. Also corrected here: the contract sync (#281), CON-245 (#283), CON-218 (#284), CON-228 (#286), CON-246 (#287), CON-247 (#288) and CON-255 (#289) are merged on main and unreleased — their bullets and this chain said "PR open"); before that 2026-11-02 (CON-247 — connecting starts the catalog, customers and orders imports one after another, and a store connected before the release starts them once after the update, merged #288, unreleased; see its bullet below); before that 2026-11-02 (CON-255 — an automation card that is off shows only its switch, the discount block sits last and needs its automation on, merged #289, unreleased; see its bullet below); before that 2026-10-30 (CON-246 — only customers in the §4 scope reach the engine, and a registered buyer's order sends the buyer, merged #287, unreleased; see its bullet below); before that 2026-10-30 (CON-228 — "Open Campaign Intelligence" through a one-time §24 console link, merged #286, unreleased; see its bullet below); before that 2026-10-29 (CON-218 — a pushed workflow only on the Smaily account the engine names and in the default language, merged #284, unreleased; see its bullet below); before that 2026-10-29 (CON-245, the orders import newest first inside the history window (merged #283), and CON-250, the email-click cookies set by the store's server (merged #282, follow-up #285) — both unreleased, see their bullets below; earlier the same day the contract sync v1.18.0 → v1.20.0, CON-228, merged #281); before that 2026-10-23, session close (**3.20.0 released and LIVE on wordpress.org**: PR #278 merged as main `c82e53c`, tag `3.20.0`, release.yml run 40008800820 green, CI asset 996 402 B VERIFY OK; Erkki ran `release.sh` (SVN revision 3762279), the plugin API (1.2) returns 3.20.0 / 2000 installs; docs site published over FTPS, live md5 `91cc27c4…` = `docs/site/index.html` at tag `3.20.0` and on main; the "ships in 3.20.0" bullets of #268–#275 now say "in 3.20.0"; bullets for #276, #277 (CON-207) and #279 (CON-206), merged and unreleased; the Linear housekeeping of 2026-10-23 as pointers (CON-222 holds the human checks); gauges and handoff below); before that 2026-10-23, night (**3.20.0 bump prepared** on PR #278, branch `release/3-20-0`, not merged, no tag: version 3.19.0 → 3.20.0 in the nine files (12 spots), readme description / privacy / Smaily-trigger lines and `= 3.20.0 =` changelog + upgrade notice (audit L2), the `AutomationDiscount.php` Plugin Check fixes (audit L1), the 3.20.0 re-audit's disposition + post-audit addendum, the release gate in the 3.20.0 bullet below; #268–#275 now say merged and "ships in 3.20.0"; Erkki's Estonian approval of every text changed since 3.19.0 recorded (relayed by the session orchestrator); the handoff below rewritten. Remaining: Erkki's release approval → GitHub release → `release.sh` → FTPS docs publish); before that 2026-10-23, session close (**3.19.0 released and LIVE on wordpress.org**: PR #266 merged as main `9c62e4f`, tag `3.19.0`, release.yml run 39963931761 green, CI asset 980 340 B VERIFY OK; Erkki ran `release.sh` (SVN revision 3761775), the plugin API (1.2) returns 3.19.0 / 2000 installs; docs site published over FTPS, live md5 `ccc7c652…` = main `9c62e4f`; the "unreleased" bullets of #251–#265 now say "in 3.19.0"; the 3.19.0 audit's L2 / L4 / L5 point to CON-206 / CON-207 / CON-208; gauges and handoff below); before that 2026-10-23, evening (**3.19.0 bump prepared** on PR branch `release/3-19-0`, not merged, no tag: version 3.18.0 → 3.19.0 in the nine files (12 spots), readme `= 3.19.0 =` changelog + upgrade notice (audit L6), the `RetiredTables.php` Plugin Check suppression (audit L1), the 3.19.0 re-audit's disposition + post-audit addendum, the release gate in the 3.19.0 bullet below; #263 and #265 now say merged; the handoff below rewritten. Remaining: Erkki's release approval → GitHub release → `release.sh` → FTPS docs publish); before that 2026-10-23 (**#257–#261 merged on main, all unreleased after 3.18.0**: CON-2 (#257), CON-182 schema migration 012 (#258 — Erkki approved the migration 2026-10-23), CON-57 Vite 6 / Vitest 4 (#259 — the 6 root-lockfile Dependabot alerts closed, 5 remain, all in `blocks/` → CON-56), CON-196 abandoned-cart consent gate (#260), CON-202 classic-checkout tick refreshes the order review (#261); their bullets now say merged; Erkki's decisions of 2026-10-23 as pointers; gauges and handoff below); before that 2026-10-22, evening (**#251–#255 merged on main, all unreleased after 3.18.0**: CON-180 (#251), CON-170 (#252), CON-171 (#253), CON-173 Edit design (#254), the CON-173 simplification refactor (#255); their bullets now say merged; Erkki's email setup flow decision as a pointer (CON-191, engine asks INT-147 / INT-146); handoff below rewritten); before that 2026-10-22, session close (**3.18.0 released and LIVE on wordpress.org**: PR #249 merged as main `d3209da`, tag `3.18.0`, release.yml run 39812680069 green, CI asset 971 885 B VERIFY OK; Erkki ran `release.sh`, the plugin API (1.2) returns 3.18.0 / 2000 installs; docs site published over FTPS, live md5 `427bab5c…` = main `d3209da`; the "unreleased" bullets of #226–#248 now say "in 3.18.0"; Erkki's decisions of the day as pointers, gauges and handoff below; CLAUDE.md: guarded merge scripts run under `bash`, and the Mac wp-env mounts an older checkout); before that 2026-10-22 (**3.18.0 bump prepared** on PR #249, branch `erkki/con-183-one-way-door-release-3180-to-wordpressorg-follow-up-email`, not merged, no tag (CON-183): version 3.17.1 → 3.18.0 in the nine files, readme `= 3.18.0 =` changelog + upgrade notice, audit L1 + L3 fixed, the 3.18.0 re-audit's disposition + post-audit addendum recorded (it was left out of #243); release gate in the 3.18.0 bullet below. Remaining: Erkki's release approval → GitHub release → `release.sh` → FTPS docs publish); before that 2026-10-22 (**contract re-synced byte-identical to engine `bbd2be691a63` (md5 `8ff8c9f3…`) — v1.13.0 → v1.17.0, CC-8 pass, CON-166 / CON-51.** Ends the red `Contract staleness` run (red since 2026-10-20). v1.14.0: retention 14 months for browse/email events and visitor tokens (14 months from the token's last activity), new §8 export key `data_retention_purpose`, new §16 `POST /api/v1/store/uninstall` (map key `store_uninstall`). v1.15.0: §11 catalogue entries gain `engine_backed`, `started_by`, `go_live`, `editable_settings[]`, `engine_rules[]`; §12 gains a top-level `setup[]`; §13 `automation_map`, `test_mode`, `test_emails` become optional (an omitted key keeps the stored value) and `test_mode: false` never starts real sends; new §17 setup link, §18 brand kit, §19 test send, §20 go-live. v1.16.0: new unauthenticated §21 `POST /api/v1/onboarding/start` (paid Smaily package required, Base context). v1.17.0: the engine-less parts of v1.15.0 (never live) leave §11–§13, §17, §19, §20; new §22 design link and §23 design read-back for every email (`plugin.*` / `transactional.*` keys too). **Follow-through:** no plugin code changed. The plugin still sends all eight §13 keys on every row, which stays valid ("nothing changes for that plugin"); it proxies §11/§12 bodies as-is and reads only `triggers` / `configs`; the GDPR exporter does not read `export_metadata`; no code reads a token lifetime. The setup-exchange endpoints map the plugin reads gains five live keys (`store_uninstall`, `automations_setup_link`, `store_branding`, `emails_design_link`, `emails_designs`; §19/§20 keys come once live) with `{key}` / `{email_key}` placeholders: the map stores any key and `SetupExchange::is_allowed_engine_url()` accepts them — pinned in `SetupExchangeTest::allowed_urls`; the mock exchange map now returns the five keys. The new endpoints (§16–§23) are separate work (CON-51, CON-166). No user-visible change, docs site untouched); before that 2026-10-17, session close (**#236–#241 merged on main, all unreleased** (the merges ran 2026-10-16 evening to 2026-10-17): PRO-4095 simplification follow-up (#236), PRO-4100 merchant guide matches the switch, consent record and ET confirmation names (#237), PRO-4098 every skipped row reads skipped and the Sent filter leaves it out (#238), PRO-4097 block checkout hides the opt-in box from a subscribed customer (#239), PRO-4101 code leftovers (#240), contract sync to v1.13.0 (#241, docs only — entry below); new lesson LESSONS §2.29 "Two PRs green on their own can be red together" + a pointer in CLAUDE.md; handoff below rewritten); before that 2026-10-16, session close (**#226–#234 merged on main, all unreleased** — wordpress.org and the GitHub latest release stay 3.17.1: PRO-4051 contract 1.12.1 (#226), PRO-4092 a saved inactive workflow shows as `#<id> — inactive` (#227), PRO-4049 context cookie only with a rec id (#228), PRO-4093 the welcome starts on the shopper's own marketing opt-in (#229, follow-up #231), PRO-4091 transactional status line + Event Log skipped rows (#230, follow-up #232), PRO-4099 + PRO-4068 portable translation build + complete ET catalogue (#233), PRO-4095 follow-up email with a delay (#234); PRO-3858 Done (Erkki dismissed the 6 no-fix Dependabot alerts, 6 Vite/Vitest alerts left under PRO-4003); Erkki approved every Estonian string of these PRs; handoff, gauges and the unreleased list below); before that 2026-10-17 (**contract re-synced byte-identical to engine `bcc107b` (md5 `d7717a7a…`) — v1.12.1 → v1.13.0, CC-8 pass, PRO-4088, PRO-4108.** v1.13.0: §8's export `data_retention_policy` lists twelve kinds of data (ten new keys; `orders` now spells out `indefinite: …`); the Base context gives the exact token formats (`vt_` + exactly 10 `[a-z0-9]`, `vs_` + exactly 22 `[A-Za-z0-9]`) and says to treat a token as an opaque string of up to 64 characters; §15 has one token-lifetime rule (90 days from issue for an email-link token, 365 days from the latest order for a token carried on an order); §5's attribution run is every 15 minutes. **Follow-through:** no plugin code changed. Every valid 1.13.0 token passes our checks — `AttributionShape` accepts `vt_` + 1–64 alphanumerics and `vs_` + exactly 22 (the TS `VISITOR_TOKEN_PATTERN` is the same `vt_` rule) — and the `vs_` token `LandingCapture::issue_visitor_token()` creates is 25 characters. The link rule (PRO-3857: a link carries only a `vt_` token) stays. The GDPR exporter does not read `export_metadata`, so the new retention keys are not shown in the WordPress export; no code reads the token lifetime or the attribution interval. Mock unchanged (no wire shape we send or read changed). No user-visible change, docs site untouched); before that 2026-10-16 (**contract re-synced byte-identical to engine `4e2c2db` (md5 `d14cf751…`) — v1.12.0 → v1.12.1, CC-8 pass, PRO-4051.** Ends the red `Contract staleness` run (red since 2026-10-16). v1.12.1 is wording only in §5: a later sync of the same order keeps an attribution field it omits (`smaily_rec_id`, `smaily_rec_ctx`, `smaily_visitor_token`, `session_id`), a sent value replaces the stored one, `null` on any of the four rejects the order (the old "null is safe" line was wrong) and `""` rejects it (`smaily_rec_id`) or overwrites the stored value (the other three). **Follow-through:** the plugin already omits all four when blank — `OrderPayloadBuilder` (the one chokepoint for the live hook, flusher retries and the backfill) sets each only when its shape check passes, and every shape needs ≥ 1 character; no plugin code changed. Pinned: `OrderPayloadBuilderTest::test_blank_attribution_meta_is_omitted_never_sent_as_null_or_empty` (`""`, whitespace, null meta). Mock moved to the new rule: `router.php` rejects an order with `null` on any of the four per order (D6, `Expected string, received null`); `RecEngineOrdersTest::test_mock_rejects_a_null_attribution_field_like_the_live_engine` (4 cases, red before the mock change). No user-visible change, docs site untouched); before that 2026-10-09 (**ET proofread done + docs site published**: Erkki proofread every pending Estonian text and approved it unchanged; `docs/site/index.html` published over FTPS — live `https://smaily.com/connect-woo/` md5 `8d87b4e6aa0824d336efd70e52054e64` = main `7b8932f`; PRO-4001 closed; the FTPS credentials file now lives permanently at `~/smaily_ftp_woo`, CLAUDE.md); before that 2026-10-09 (**3.17.1 is LIVE on wordpress.org**: Erkki ran `./release.sh -u sendsmaily` from the separate clone `~/smaily-release`; the plugin API (1.2) returns version 3.17.1, active installs 2000; PRO-4001's last open criterion is the ET proofread → FTPS docs publish); before that 2026-10-09 (**3.17.1 released on GitHub**: PR #222 merged as main `fa8674b`; [release 3.17.1](https://github.com/sendsmaily/smaily-wordpress-plugin/releases/tag/3.17.1) on tag `3.17.1` (target main); release.yml run 37893543466 green; CI asset `smaily-connect.zip` 955 348 B, SHA256 `79e88bc00d2fe983c1a00a66d132a6d10d2a05394c4b648699114c6f3c843e0a`, `verify-release-zip.sh … 3.17.1` → VERIFY OK. `./release.sh` NOT run yet: **wordpress.org stays on 3.16.0** until Erkki publishes 3.17.1, PRO-4001; remaining: `release.sh`, gauge, ET proofread, FTPS); before that 2026-10-09 (3.17.1 prepared on PR #222, branch `release/3.17.1`; release gate VERIFY OK, PCP 0 errors / 17 warnings, all accepted (15 earlier + 2 new accepted by Erkki 2026-10-09); Erkki approved the release 2026-10-09); before that 2026-10-09 (3.17.1 security + code-quality delta re-audit recorded with dispositions; PRO-4004 — the cart tracker's address removals go through `idx_email` — as open PR #221, with the audit's L1); before that 2026-10-09, session close (#215–#219 merged on main after the 3.17.0 tag — unreleased; Erkki: 3.17.0 stays GitHub-only, wordpress.org gets 3.17.1 with them; handoff, gauges and the unreleased list below); before that 2026-10-09 (PRO-3996 #218, PRO-3858 #219, PRO-3989 #217 and PRO-3435 #215 as open PRs; PRO-3435: CI runs the integration suite on legacy AND HPOS order storage, 408 tests each leg green in run 37847363394); before that 2026-10-08, session end (**3.17.0 released on GitHub**, [release 3.17.0](https://github.com/sendsmaily/smaily-wordpress-plugin/releases/tag/3.17.0), tag `3.17.0` on main `400de4f` (PR #213), release.yml run 37836964046 green; CI asset `smaily-connect.zip` 951 520 B, SHA256 `c8a16a8f7c572d532096cec82cb8b148a6a8fbd6f3083511c6021c4287d79bb5`, `verify-release-zip.sh … 3.17.0` → VERIFY OK. `./release.sh` NOT run yet: **wordpress.org stays on 3.16.0** until Erkki publishes, PRO-4001); before that 2026-10-08 (3.17.0 bump prepared on `release/3.17.0`, PR #213, not merged, no tag; Plugin Check on the CI-built ZIP: 0 errors / 15 warnings, all accepted); before that 2026-10-08 (PRO-3995 PR #211, merged); before that 2026-10-08 (3.17.0 security + code-quality re-audits recorded with dispositions; IngestQueue `UnfinishedPrepare` sniff + docs-site unpublished-products sentence); before that 2026-10-08 (PRO-3993 PR #210; PRO-3986 #207, PRO-3987 #208 and PRO-3988 #209 merged); before that 2026-10-08 (PRO-3988 PR #209); before that 2026-10-08 (PRO-3986 PR #207); before that 2026-10-08 (PRO-3987 PR; PRO-3982 #205 merged); before that 2026-10-08 (PRO-3982 PR; PRO-3907 #203, PRO-3908 #204, PRO-3981 #206 merged); before that 2026-10-08 (PRO-3907 PR, PRO-3908 in a PR); before that 2026-10-06, session end (3.16.1 released on GitHub only; #183–#199 merged on main after it, unreleased; #200 open). 3.16.1 stays a GitHub-only release (see its entry below)._
- **3.16.1 — released on GitHub only** (Erkki 2026-10-06, DECISIONS "PRO-3872 — 3.16.1 ships as a GitHub release only"): the CI-built ZIP is for a customer who installs it by hand. **The next wordpress.org release must carry a version higher than 3.16.1** (e.g. 3.17.0) and keep the `= 3.16.1 =` changelog entry. It carries everything merged after 3.16.0: PR #176 (docs only: CI connected in Step 4, import button names, import-card copy), #177 (PRO-3818 mock records hints only when sent; PRO-3821 a cancelled import stays cancelled when a batch already started), #178 (PRO-3862 every Smaily refusing body code: 225 retried, all others fail at once with Smaily's message; PRO-3863 pinning test), #180 (PRO-3872, below), #181 (PRO-3873, below) and the bump #182. Merchant-facing list: the `= 3.16.1 =` changelog in `readme.txt` (the 3.15.0 changelog and upgrade notice were dropped to keep the changelog under 5 000 characters).
- **PRO-3872 (Elementor Pro form):** the "Other fields" repeater's row fields had no `default`, so "Add Item" threw `ReferenceError: smaily_field is not defined` in the editor and a saved broken row blanked the whole Smaily section (customer report on Elementor 4.3.3). Both row fields now default to `''`, `prevent_empty` is off. Unit-pinned in `FormActionTest`; not walked in a real Elementor Pro editor (no Pro in wp-env). **Acceptance still open:** the customer installs the 3.16.1 ZIP and adds a row under "Other fields" in their Elementor editor. PRO-3806 (the action itself) is closed: the same customer's real signup on a licensed Elementor Pro reached Smaily.
- **PRO-3873 (admin menu, customer feedback):** once setup is finished, the top-level "Smaily Connect" menu opens Settings (Settings first, then "Run setup again" = the wizard); before that the menu is unchanged. Both page slugs stay registered. `AdminMenuTest` (integration) pins both states. Docs site: the stale "Dashboard" section (it described a "Setup incomplete" / "Resume setup" screen that does not exist) is rewritten as "Finding your way around" / "Menüü", EN+ET — the ET sentences need the Estonian proofread before the next docs publish.
- **PRO-3868 (in 3.17.0):** a contact import whose Smaily call fails now stays `failed` (the batch used to overwrite it with `running`/`completed`) and stops at the failing page instead of moving its cursor past the customers it never sent; a tick that reads a failed import sends nothing, like a cancelled one (PRO-3821). Retry is **Start import** — a new run from the first user, which re-sends everyone (the contact upsert is idempotent per email). Unit (`BackfillJobTest`) + integration (`ContactBackfillAudienceTest`: a 500 mid-page → status failed, cursor before the page, no further tick; Start import → every customer of that page reaches the fake transport). Docs site unchanged: its "Stopped … before an error" row already describes a halted import. LESSONS §2.28.
- **PRO-3817 (in 3.17.0, merged #185):** a background engine call (flusher, backfill, health probe, GDPR call) now waits at most `Client::MAX_RETRY_AFTER_SECONDS` = 60 s on an engine Retry-After before its next attempt (it used to wait as long as the engine asked, holding an Action Scheduler worker); attempt counts and back-off are unchanged, and the browse relay keeps its single attempt with no wait (PRO-3620). Unit-pinned (`ClientRetryAfterCapTest`: Retry-After 600 → four 60 s waits, 5 → unchanged; `ClientBrowseRelayTest` unchanged and green). No integration assertion: the integration client really sleeps, so a capped 600 s answer would add 4 × 60 s to the suite. DECISIONS PRO-3817.
- **PRO-3859 (in 3.17.0, contract 1.12.0 §3c):** once a night at 03:00 store time a recurring Action Scheduler job (`smly_rec_catalog_manifest`, cancelled on deactivation) sends the store's complete product list — `{sku, in_stock}` only, one request — to `POST /api/v1/ingest/catalog/manifest`, so the engine tombstones products the store no longer has and corrects stock a lost event left wrong. The list is the products import's own enumeration (published + trashed as out of stock; drafts, private and pending left out) keyed through SkuResolver. Nothing is sent while the engine refuses the store, the import runs or waits, catalog changes wait in the queue, or the list fails to build; over 50,000 items sends nothing and writes a failed `catalog.manifest` Event Log row saying why. Each send is one Event Log row with the engine's counts under Details. No merchant setting. Unit (`CatalogManifestTest`, `CatalogPayloadBuilderTest`) + integration against the mock (`RecEngineCatalogManifestTest`: every acceptance criterion, incl. a lost delete healed). **Live-walk approved by Erkki (2026-10-06) but BLOCKED:** `bin/walk-pro3859-manifest.php` against "Beauty Synthetic (live-walk)" → HTTP 401 `unauthorised` ("Valid API key required"); a plain ping with the same connection answers 401 too, so the engine no longer accepts the dev connection's API key (the stored key is unchanged since the 08:24 UTC exchange). Nothing was applied on the engine. Re-run after a fresh SANDBOX setup token (`bin/exchange-setup-token.php`). Two failed `catalog.manifest` rows (401) sit in the dev Event Log. The schedule stays a 24 h interval: Action Scheduler's cron schedule evaluates in UTC (verified), so it cannot pin 03:00 store time across daylight saving. DECISIONS PRO-3859.
- **PRO-3890 + PRO-3886 (in 3.17.0, merged #190):** a Products/Customers/Orders import batch that throws anything but an engine error (a database error, a product that cannot be built) now marks the import `failed` (compare-and-set on `running`, reason = error class + file:line, never the message) and schedules no further batch; it used to stay `running` forever. A `running` import with no batch queued or running in Action Scheduler that started over 10 min ago (`AbstractBackfillJob::STALL_GRACE_SECONDS`) counts as stalled: `is_running()` is false, so the nightly manifest no longer skips for it, and `/backfill/status` reports it `failed`, so the panel shows it stopped with **Import now**. Nothing restarts it automatically. The approved 2 h progress bound was dropped: the job row stores no progress time and a schema change was not wanted (Erkki chose the Action Scheduler signal, 2026-10-06). Unit (`AbstractBackfillJobTest`) + integration (`RecEngineImportStopTest`: a throwing batch through the real tick → failed, no tick, Import now completes the import; a stalled row → manifest sent against the mock, status `failed`). Docs site: one sentence under "Reading the progress", EN+ET (needs the Estonian proofread). DECISIONS PRO-3890 / PRO-3886.
- **PRO-3824 (in 3.17.0):** the Contact Form 7 workflow trigger now sends `force_opt_in = true` explicitly instead of relying on the legacy client's default, which was already `true` — no behaviour change. Erkki's decision (2026-10-06): a Contact Form 7 signup is new consent and may mark a contact who unsubscribed as subscribed again, like the Elementor Pro action (PRO-3806); PRO-1716's automation triggers still never resubscribe. Unit-pinned (`tests/Unit/Integrations/CF7/PublicBaseTest.php`, a client whose own default is `false`; the first unit test of the CF7 integration). Docs site: an "Important / Oluline" note under Contact Form 7, EN+ET — the ET sentence needs the Estonian proofread before the next docs publish. DECISIONS PRO-3824.
- **PRO-3889 (in 3.17.0, merged #191):** the legacy `Smaily_Client::trigger_automation()` now defaults `force_opt_in` to `false`, like the newer `Client` (PRO-1716), so a future caller that leaves it out never resubscribes a contact who unsubscribed. No behaviour change: both callers pass it explicitly (Contact Form 7 `true`, PRO-3824; the legacy abandoned-cart cron `false`). Unit-pinned (`tests/Unit/LegacySmailyClientTest.php`: no third argument → the POST body carries `force_opt_in` `false`). Docs site unchanged. DECISIONS PRO-3824 addendum.
- **PRO-3884 (in 3.17.0, merged #188; the PRO-3859 tidy-up merged as #189):** the live catalog sync now treats only a **published** product as recommendable, like the catalog import (publish + trash) and the nightly manifest (PRO-3859). Saving a draft, private or pending product — a never-published one included — sends it as the same `catalog.delete` (`in_stock=false`) removal a trashed product gets, also on a stock change and on a translation re-sync; a variable product's status decides for its variations; publishing again sends a normal upsert. A published translation of a draft default-language product still stands in, as in the import. Unit (`CatalogHookHandlerTest`) + integration (`RecEngineCatalogTest::test_unpublished_product_is_never_recommendable_and_republish_restores`: real WC saves → mock engine, draft/private/pending/republish + a variable product). Docs site unchanged: it never said which product statuses reach Campaign Intelligence. DECISIONS PRO-3884.
- **PRO-3897 (in 3.17.0, #193):** the engine send queue (`IngestQueue::pending()`) now orders due rows by `created_at, id`. `created_at` is stored to the second, so a removal and a re-publish of one product in the same second tied, and the server could return them in either order — the engine then kept the older state (e.g. a re-published product stayed unavailable). The auto-increment id is creation order. The Smaily-side `EventQueue::pending()` had the same `ORDER BY created_at` and got the same tie-break. No schema change. Integration (`RecEngineCatalogTest::test_two_rows_for_one_product_in_the_same_second_are_sent_in_creation_order`: removal then upsert with equal `created_at` → pending() returns them in id order, its query orders by `created_at ASC, id ASC`, the mock ends with the product in stock). The red-before is the query assertion: MariaDB 12.3 here returns this tie in id order by chance (filesort by row id because of the LONGTEXT `payload`; the same plan without `payload` returned the newer row first). Docs site unchanged.
- **PRO-3881 + PRO-3882 (in 3.17.0, #194):** a failed import now says why on the Settings screen. `/backfill/status` returns `error` for a `failed` import: the stored reason (Smaily's answer for the contact import, e.g. "Smaily API returned HTTP 500 for POST contact"; error class + file:line for a Products/Customers/Orders import, PRO-3890) with anything shaped like an email address replaced by `[email]`, or "The import stopped running in the background." for a stalled Campaign Intelligence import (PRO-3886); null otherwise. Both panels already rendered `progress.error` as "Backfill failed: <reason>"; the hook now fills it. Unit (`BackfillEndpointTest`: masking, stalled reason, null while running) + vitest (`BackfillPanel.test`, `Step2Subscribers.backfillCopy.test`) + integration (`ContactBackfillAudienceTest`, `RecEngineImportStopTest`: the route returns the real reasons). Docs site: the "Reading the progress" table now lists only status lines the panels really show, and says Start import / Import now retries a failed import, EN+ET — the ET text needs the Estonian proofread before the next docs publish. Follow-up PRO-3907 (#203, below) strips the internal `permanent_envelope_<code>:` prefix.
- **PRO-3907 (in 3.17.0, merged #203):** `/backfill/status` now drops the queue's internal `permanent_envelope_<code>:` prefix from a contact import's stored Smaily refusal (PRO-3904), so the Settings screen reads "Backfill failed: Smaily API returned code 203: <Smaily's message>". The stored row and the Event Log keep the prefix. Unit-pinned (`BackfillEndpointTest`, the stored reason built by `RetryPolicy::permanent_envelope()`; red before, green after). Docs site unchanged: it already calls the reason Smaily's answer.
- **PRO-2384 (in 3.17.0, #195):** the WordPress personal-data eraser now deletes the Campaign Intelligence ingest queue rows (`smly_rec_event_queue`) whose stored copy of what was sent (`sent_payload`, F3-44) carries the requester's address — a customer update's email, an order's customer fields. Text match, no schema change (Erkki 2026-10-06): the address as a whole JSON string, as typed and JSON-escaped (a non-ASCII address is stored as `\uXXXX`, the PRO-2448 trap), lowercased like the payload builders, compared binary so an accent-blind collation cannot delete a neighbour's row. Runs whatever the engine connection state. Integration (`RecEngineQueuePrivacyTest`: ASCII + non-ASCII subject deleted, a longer address / a bystander / the accented neighbour / a catalog row untouched; red before the change, and red again with the binary comparison removed) + unit (`GdprHandlerTest`). Docs site: one sentence under "Deletion & GDPR", EN+ET (needs the Estonian proofread). DATA_MODEL_GDPR "Still open" closed. DECISIONS PRO-2384.
- **PRO-2448 (in 3.17.0, #196):** the personal-data eraser's fallback for a Smaily queue row without a `contact_key` (pre-migration-011 rows, every transactional row) now matches the exact address as a whole JSON string, as typed and as `wp_json_encode()` stores it, compared binary and lowercased on both sides. A non-ASCII recipient (`\uXXXX` in the stored JSON) is now deleted/redacted like an ASCII one, and an erasure no longer hits a key-less row of an address that differs only by accents (a longer address containing the erased one was already left alone, and is now pinned too). The `contact_key` path is unchanged (a sha256 hex string). Implemented inside `EventQueue` only, because #195 (PRO-2384, the same matching in `IngestQueue`) was still open when it was written — one shared helper for both queues is a follow-up now that both are merged. Integration-pinned (`SmailyQueuePrivacyTest`: non-ASCII delete + redact, neighbour addresses untouched; red before, green after). Docs site unchanged: it never stated the limitation. DECISIONS PRO-2383 (PRO-2448 addendum).
- **PRO-3904 (in 3.17.0, #197):** the contact import now reads Smaily's body code in an HTTP 200 answer the way the queued sends do (PRO-3862's `RetryPolicy::throw_if_refused_envelope`). A refused contact is no longer marked or counted as synced, and the import stops `failed` with Smaily's message (the PRO-3868 path; Start import retries). 225 also fails it, as a 500 already does. Integration-pinned (`ContactBackfillAudienceTest`, codes 203 and 225). Docs site unchanged. DECISIONS PRO-3904.
- **PRO-3899 (in 3.17.0, #198):** the nightly product list (PRO-3859) now releases the products it loaded after each batch of 100 — `wp_cache_flush_runtime()` where the object cache supports it, else only that batch's post and post-meta cache entries are deleted (never a full flush) — so a store near 50,000 products no longer risks running out of memory before the send. Measured on 600 products: 8.1 MB stayed in memory after the walk before, 0.45 MB now. The integration cleanup (`EnvScrub`) now keeps `smly_plus_schema_version`: `SchemaMigrationTest` had passed only on a stale cached copy of it. Unit-pinned (`CatalogBackfillJobTest`). DECISIONS PRO-3859 addendum, LESSONS §2.25.
- **PRO-3906 (in 3.17.0, #199):** a WordPress personal-data erasure now also deletes the customer's Campaign Intelligence updates that can still be sent — `customer.upsert` rows of the WP user with that address and `order.upsert` rows of orders billed to it, in `pending` (due or retry-parked) or `failed` (Retry would revive it) — before the engine is asked to delete the customer, so no waiting row re-creates them. Sent rows, catalog rows and other customers' rows stay; a later order or profile save is a new action and may send the customer again (no lasting record of the erasure, Erkki 2026-10-06). Unit (`GdprHandlerTest`) + integration (`RecEngineGdprTest`). Docs site EN+ET (ET proofread pending). DECISIONS PRO-3906. The PRO-3908 gap (orders with a custom status or a differently cased billing email were missed) is closed by the entry below.
- **PRO-3908 (in 3.17.0, merged #204):** the personal-data eraser and exporter find the requester's orders in every status — a custom status (also one no plugin registers any more) and the trash included — and with the billing address in any letter case: `GdprHandler::orders_for()` reads the ids straight from the active order table (`wc_orders.billing_email` / legacy `_billing_email` meta, `LOWER()` on both sides) instead of `wc_get_orders()`, which sees only registered statuses. What happens to each order is unchanged. Integration (`RecEngineGdprTest`, legacy storage on the dev wp-env) + unit (`GdprHandlerTest`, the query for both storage modes — HPOS is unit-only). Docs site unchanged (it does not describe which orders are found); `DATA_MODEL_GDPR.md` updated. DECISIONS PRO-3908.
- **PRO-3986 (in 3.17.0, merged #207; audit 2026-10-08 code quality M1 + security L1):** (1) WooCommerce's customer eraser runs after ours and saves the profile; the save fired `profile_update`, which queued a new `customer.upsert` that sent the erased customer back to the engine. `GdprHandler::after_erasure()` now runs the same PRO-3906 drop again on `wp_privacy_personal_data_erased`, which WordPress fires after the last eraser. (2) The PRO-3908 order lookup compared `LOWER( col ) = LOWER( %s )` under the column's accent-insensitive collation, so `jane@…` found `jäne@…`'s orders, and `get_user_by( 'email' )` that person's account: it now compares `CAST( LOWER( … ) AS BINARY )` on both sides, and the WP user is used only when its address matches after `strtolower()`. Integration (`RecEngineGdprTest`: WordPress's real erasure sequence with every registered eraser incl. WooCommerce's → no waiting customer update and nothing sent; an accented neighbour's orders, user, marker and waiting updates untouched by export and erase) — both red on CI before the change (run 37821797223) — + unit (`GdprHandlerTest`). Docs site unchanged (it already promised that waiting updates cannot add the customer back). Not covered: the Smaily `contact.sync` the same profile save queues (closed by PRO-3995, below; the cart-session store's `email = %s` match is closed by PRO-3993, below). DECISIONS PRO-3986 (and the corrected PRO-3908 rationale).
- **PRO-3993 (in 3.17.0, merged #210):** the personal-data exporter and eraser match the requester's abandoned-cart session rows (`CartSessionStore::privacy_request_where()`) with PRO-3986's `CAST( LOWER( email ) AS BINARY ) = CAST( LOWER( %s ) AS BINARY )` instead of `email = %s` under the accent-blind collation, so a request for `jane@…` no longer exports or deletes `jäne@…`'s cart; letter case still does not matter. The legacy abandoned-cart table is not read by the exporter or the eraser, so it needs no change. Integration (`RecEngineGdprTest::test_a_cart_session_of_an_accented_address_belongs_to_someone_else`, red on CI before the fix — run 37824531529 — green after, run 37825207231). Docs site unchanged; `DATA_MODEL_GDPR.md` updated. DECISIONS PRO-3993.
- **PRO-3902 (in 3.17.0, merged #200):** a contact import batch that hits any error other than a Smaily answer now marks the import `failed` (compare-and-set on `running`, reason = error class + file:line, never the message, no further batch); it used to stay `running` forever. `/backfill/status` applies the PRO-3886 stall check to the contact import too (no batch queued or running, started over 10 min ago → `failed` with "The import stopped running in the background."). Start import runs it again, and since PRO-3981 the daily contact refresh does too. Integration-pinned (`ContactBackfillAudienceTest`). Docs site EN+ET (ET proofread pending). DECISIONS PRO-3902.
- **PRO-3981 (in 3.17.0, merged #206):** the daily contact refresh now restarts a stalled contact import the way it restarts a failed one (Erkki 2026-10-08): `BackfillJob::should_start_refresh()` answers a `running` row with the existing `AbstractBackfillJob::is_stalled()`, so an import with a batch queued or started within `STALL_GRACE_SECONDS` is never started twice. The restart is the refresh's usual `start( false )` (only contacts outside the freshness window are re-sent). Campaign Intelligence imports unchanged. Unit (`BackfillJobTest`: stalled → restart, red before the change; batch queued / within the grace period → no restart; failed → restart) + integration (`ContactBackfillAudienceTest::test_the_daily_contact_refresh_restarts_a_stalled_import_but_not_a_running_one`, through the real `smly_plus_contact_sync` hook). Docs site: one sentence under "Reading the progress", EN+ET (ET proofread pending). DECISIONS PRO-3981.
- **PRO-3988 (in 3.17.0, merged #209; Erkki: fix before 3.17.0):** one contact Smaily refuses for good no longer stops the contact import at the same place every day (audit 2026-10-08 finding M3). The import sends one contact per request, so Smaily's answer names the refused contact. A permanent refusing body code in an HTTP 200 answer (`TerminalDispatchException`, PRO-3862/PRO-3904) now skips that contact: not marked or counted as synced, recorded in the option `smly_plus_contact_import_refused` (autoload off; user id + Smaily's reason with addresses masked, total count + up to 20 listed; cleared by every `start()`), and the walk goes on. A page whose every sent contact — two or more — is refused counts as a request-level refusal and stops the import `failed` as before (PRO-3868); a single refused contact on a page is that contact's (on the daily refresh a page often sends one contact). HTTP errors, transport errors and code 225 stop the import as before. `/backfill/status` returns `refused` {count, contacts: user id, masked address `j***@domain`, profile link, reason without the `permanent_envelope_<code>:` prefix}; the Settings/wizard contact import panel lists them ("Smaily refused N customers, so they were not imported…", "User ID (j***@…): reason", "…and N more."). Unit (`BackfillJobTest`: red before; `BackfillEndpointTest`) + vitest (`Step2Subscribers.backfillCopy.test`) + integration (`ContactBackfillAudienceTest`: one 204 among five over pages of two → completed, every other customer sent, listed on the route; every contact 203 → failed, no list; 225 → failed) — integration evidence is the PR's CI job, not run locally. How Smaily really answers a bad contact is still unverified live (PRO-1734). Docs site: one paragraph under "Reading the progress" + the "Backfill failed" row, EN+ET. **ET proofread pending:** that paragraph and the three new `-et.po` strings. DECISIONS PRO-3988.
- **PRO-3987 (in 3.17.0, merged #208):** the nightly product list (PRO-3859) now writes its `catalog.manifest` Event Log row before it walks the catalog, so a run the host's PHP time limit kills leaves a `pending` row (reused the next night) instead of nothing, and it raises its own PHP time limit to 600 s before the walk where the host allows it (never when the limit is off, e.g. WP-CLI). A list that fails to build, or any unexpected error during the send, now marks that row failed with a plain reason (error class + file:line, never the message); a build failure used to reach the debug log only. Skipped nights still write no row; the over-50,000 path is unchanged in meaning. Unit (`CatalogManifestTest`: row and time limit before the walk, red before; build and send failures) + integration (`RecEngineCatalogManifestTest`: a build failure through the real hook → failed row with the reason; CI only). New ET strings in `smaily-connect-et.po` need the Estonian proofread. Docs site unchanged: it states nothing the change makes wrong. DECISIONS PRO-3987.
- **PRO-3989 (after 3.17.0, merged #217):** while the nightly product list (PRO-3859) works on its `catalog.manifest` row, a WordPress `shutdown` hook marks that row failed if PHP stops the run — "Not sent: the run was stopped while it built the product list (PHP time limit at <file>:<line>)." or, during the send, "The run was stopped while it sent the product list (…). The engine may not have received it." (kinds: PHP time limit / PHP memory limit / PHP fatal error / exit without a PHP error; never the message). A process the host kills outright still leaves the row `pending`. Unit-pinned (`CatalogManifestTest`). **Walk time measured once** in that PR's CI (run 37847888284, temporary step, removed before merge) with `bin/measure-manifest-walk.php`: 10,000 simple products 7.1 s, 50,000 35.6 s (+22.8 MB, 1.8 MB body) — ~17× headroom under the 600 s limit on a CI runner; variable products, translations and slow shared hosts not measured. Docs site EN+ET sentence added under the nightly product list. **Estonian proofread needed:** the two `-et.po` strings "Saatmata: töö peatati tooteloendi koostamise ajal (%s).", "Töö peatati tooteloendi saatmise ajal (%s). Mootor ei pruukinud seda kätte saada." and the docs-site sentence "Kui server peatab töö enne lõppu …". DECISIONS PRO-3989.
- **3.17.0 — released on GitHub (2026-10-08); stays GitHub-only (Erkki 2026-10-09, DECISIONS PRO-4001: wordpress.org gets 3.17.1 with #215–#219 instead).** The rest of this entry is the 2026-10-08 record. PR #213 merged as main `400de4f`; [release 3.17.0](https://github.com/sendsmaily/smaily-wordpress-plugin/releases/tag/3.17.0) on tag `3.17.0` (target main); release.yml run 37836964046 green; CI asset `smaily-connect.zip` 951 520 B, SHA256 `c8a16a8f7c572d532096cec82cb8b148a6a8fbd6f3083511c6021c4287d79bb5`, `verify-release-zip.sh … 3.17.0` → VERIFY OK. wordpress.org shows 3.16.0 until Erkki runs `./release.sh -u sendsmaily` in a separate clone (first `git remote -v` and `git fetch origin --tags`) — one-way door, PRO-4001. Bump details: The bump sets 3.17.0 in the nine places CLAUDE.md lists. `readme.txt` has the `= 3.17.0 =` changelog entry and Upgrade Notice, and keeps `= 3.16.1 =`. The 3.16.0 entry was condensed (same items, fewer words), so the Changelog section is 4 573 characters, under the 5 000-character limit. "External services" now names the nightly product list (product identifiers + stock status, once a night) and the storefront recommendations request (browser → store route → engine, logged-in user id or visitor cookie value, only with marketing consent) — audit I3. PR #213. Release dry-run run 37831372866 on `5af09cd` green; ZIP 951 448 B, SHA256 `0fd40bae…d7cfe66`, VERIFY OK (42 checks). **Plugin Check 2.1.0 on that ZIP: 0 ERRORS / 15 WARNINGS, all accepted.** The first dry-run (run 37829518013) showed 3 `ExceptionNotEscaped` errors at `RetryPolicy.php:139`/`:142` (the multi-line `throw new ApiException(` from #178; its `phpcs:ignore` covered the `throw` line only); `5af09cd` wraps the statement in a `phpcs:disable`/`enable` pair (Erkki 2026-10-08: fix, no `esc_html()` — the message is plain text, escaping would double-encode it). The five new warnings are ACCEPTED (Erkki 2026-10-08): `DirectQuery` + `NoCaching` at `IngestQueue.php:405`/`:434` (own-table queries in the GDPR queue erasure, like the accepted `QueueJanitor`/`EventsEndpoint`/`BackfillJob` set) and `UnescapedDBParameter` at `GdprHandler.php:602` (`orders_for()`: table names only, the address is a prepared placeholder); the other ten are the 3.16.0 accepted set at shifted lines. Details in the 3.17.0 release-gate row of `docs/audits/INDEX.md`. **What remains:** Erkki runs `./release.sh -u sendsmaily` for wordpress.org (one-way door); Erkki's Estonian proofread of the docs-site and `-et.po` strings listed under "Human items" below; then the FTPS publish of `docs/site/index.html`. (All three done 2026-10-09: wordpress.org got 3.17.1 instead, the proofread and the docs publish are recorded below.)
- **3.17.0 re-audit done (2026-10-08):** security delta audit (0 Critical / 0 High / 0 Medium / 1 Low / 11 Info) and code-quality delta audit (0 High / 3 Medium / 5 Low / 9 Info) over `e0e5f71..91d1c9b` (3.16.0 → main at audit time), recorded in `docs/audits/INDEX.md` with reports `SECURITY_DELTA_AUDIT_2026-10-08_3.17.0.md` and `CODE_QUALITY_DELTA_AUDIT_2026-10-08_3.17.0.md`, each with a Disposition section. Fixed: security L1 + code-quality M1 (PRO-3986 #207; the cart-session match PRO-3993 #210), M2 + L5 (PRO-3987 #208), M3 (PRO-3988 #209), and in the PR that records the audits L1 (`WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare` added to the `phpcs:disable`/`enable` pair in `IngestQueue::delete_for_privacy_request()`, SQL unchanged) and L3 (docs site, Step 4 catalog-import paragraph: only published products are recommended; a draft, private, pending or trashed product is removed and comes back when published again — EN+ET, ET proofread pending). Backlog: PRO-3989 (manifest: killed run stays `pending`, walk time unmeasured), PRO-3898 (L2), PRO-3996 (cart tracker non-privacy matches), PRO-3997 (L4, eraser paging). Info items accepted. **Left for the 3.17.0 gate** (all done by the 2026-10-08 GitHub release except Erkki's proofread and the wordpress.org publish): PRO-3995 (the Smaily contact re-send after an erasure) merged; the version bump in the nine places + `= 3.17.0 =` changelog and Upgrade Notice within the 5 000-character budget (keep `= 3.16.1 =`); PCP against the CI-built ZIP (watch `IngestQueue.php:405` and `GdprHandler.php` `orders_for()`); Erkki's Estonian proofread; Erkki's wordpress.org publish decision (`./release.sh`).
- **PRO-3995 (in 3.17.0, merged #211; Erkki: option a, fix before 3.17.0; spike PRO-3994):** a WordPress personal-data erasure no longer sends the customer to the merchant's Smaily. WooCommerce's customer eraser saves the profile after ours; that `profile_update` queued an ordinary `contact.sync` under the unchanged `user_email`, which recreated a contact the merchant had deleted in Smaily as subscribed and left a new Event Log row with the name and address. `HookHandler::on_customer_erasure()` on WooCommerce's `woocommerce_privacy_erase_customer_personal_data_props` filter (same request, before the save; present unchanged in WooCommerce 6.9.4 and 10.7) marks the user for the request and `on_profile_update()` skips it; `GdprHandler::after_erasure()` also runs the PRO-2383 `EventQueue::erase_for_privacy_request()` once more as a backstop. Our eraser's result adds "This request does not remove the contact from your Smaily account. Remove it in Smaily too if needed.", and the eraser removes the requester's entries from `smly_plus_contact_import_refused` (count lowered by as many). The Smaily contact itself is not deleted or unsubscribed; a later save, order or the weekly refresh may sync it again. Unit (`GdprHandlerTest`) + integration (`RecEngineGdprTest`: WooCommerce's eraser alone queues nothing, the full WordPress sequence leaves nothing and shows the message, a waiting row is removed on completion, a normal save still queues, the refused list) — CI only: red before the change (run 37826124557), green after (run 37827038941). Docs site: one paragraph under "Deletion & GDPR", EN+ET. **ET proofread pending:** that paragraph and the one new `-et.po` string. DATA_MODEL_GDPR, DECISIONS PRO-3995.
- **PRO-3982 (merged #205):** every job of `lint_and_test.yml`, `release.yml` and `contract-staleness.yml` runs on the explicit `ubuntu-26.04` runner instead of `ubuntu-latest`, which GitHub moves from 24.04 to 26.04 between 2026-10-19 and 2026-11-19 (actions/runner-images#14748). Green on 26.04 before the switch: the PR's lint-and-test run 37816409159 (all 7 jobs, integration 398 tests OK), a `release.yml` dispatch 37816353207 (VERIFY OK, workflow artifact only), contract staleness 37816357804. What the workflows build and test is unchanged. CLAUDE.md CI section records the image and the `ubuntu-24.04` fallback.
- **PRO-3909 + PRO-3997 (after 3.17.0, merged #216):** the personal-data exporter's and eraser's address match lives once, in `Privacy\AddressMatch` — `column_equals()` for the order lookup and the cart tracker, `json_string()` for the Smaily and Campaign Intelligence queues; every store keeps its exact SQL (no result change). The exporter and eraser now take the requester's orders ten a page (`GdprHandler::ORDERS_PER_PAGE`, WordPress's `$page`, `done` on the last page); everything not about one order runs once on page 1, where the eraser also drops every order's waiting update before the engine call. Integration-pinned with 21 orders through WordPress's page-by-page flow. DECISIONS PRO-3909, PRO-3997.
- **PRO-3858 (after 3.17.0, merged #219; dev tools only, nothing ships in the ZIP; Done 2026-10-16 — Erkki dismissed the 6 no-fix alerts, see the 2026-10-16 Dependabot bullet below):** Dependabot had 157 open alerts (5 critical / 70 high / 66 medium / 16 low, re-read 2026-10-09). In-range updates of the three lockfiles plus `overrides` (DECISIONS "PRO-3858") close 145; **12 are expected to stay open after the merge (0 critical / 3 high / 9 medium / 0 low):** Vite 5 (`vite` ×3 incl. the high Windows-only `server.fs.deny` bypass, `esbuild` ×1 — all dev-server advisories; fix = Vite 6+, a major of the admin build tool) and Vitest 3 (`vitest` + `@vitest/mocker`, the redirect-mock file read; fix = Vitest 4) in `package-lock.json`; `extract-zip` ×2 (high), `showdown` ×3 and `sprintf-js` ×1 in `blocks/package-lock.json`, which have **no patched release** (`@wordpress/scripts`' unused browser download, and `@wordpress/blocks`/`i18n`, which the block build never bundles — WordPress provides them). Dismissal of the 6 `blocks/` alerts with no patched release is proposed to Erkki — **not decided, nothing dismissed**; the Vite 6 / Vitest 4 majors are PRO-4003. Re-read the live count after GitHub's re-scan. Admin, storefront and CSS bundles build byte-identical; block bundles keep their code and dependency lists, only the webpack 5.111 runtime changed (`Object.hasOwn`, shorter chunk loader; checkout editor 3969 → 3807 B, landing page 7419 → 7392 B, newsletter 10321 → 10147 B, checkout frontend 1301 → 1299 B). Integration not run locally (CI runs it).
- **PRO-3996 (after 3.17.0, merged #218):** a completed order (`CartSessionStore::delete_by_email()`) and a login (`delete_other_rows_for_email()`, the guest remnant) removed every abandoned-cart record whose `email` matched under the accent-blind collation, so `jane@…`'s order or login also removed `jäne@…`'s cart and that shopper got no reminder. Both now use `AddressMatch::column_equals( 'email' )` (PRO-3909); letter case still does not matter. Integration (`CartPipelineTest`: an order and a login through `CartHookHandler` with real rows — own rows in any letter case removed, the accented row kept), red on CI before the fix in both order-storage legs (run 37850073941), green after (run 37850560512, 412 tests each leg). Docs site unchanged. DECISIONS PRO-3996.
- **PRO-3435 (after 3.17.0, merged #215):** CI's "Integration suite" job runs twice — order storage `legacy` and `hpos` — and each leg switches WooCommerce's storage before the suite; the bootstrap prints the active storage and refuses a run on the wrong one (`SMAILY_CONNECT_TEST_ORDER_STORAGE`). A fresh CI wp-env starts legacy, so before this CI covered legacy only (the eraser's HPOS path included). 408 tests each leg green (run 37847363394). CLAUDE.md "Order storage" section.
- **3.17.1 re-audit done (2026-10-09):** security + code-quality delta audit over `3.17.0..feb168b` (0 Critical / 0 High / 1 Medium / 2 Low / 9 Info), recorded in `docs/audits/INDEX.md` with report `SECURITY_CODE_QUALITY_DELTA_AUDIT_2026-10-09_3.17.1.md` and its Disposition section: M1 and L1 fixed in PRO-4004 (below), L2 → backlog PRO-4005, Info accepted.
- **PRO-4004 (merged #221, in 3.17.1; audit 2026-10-09 M1 + L1):** since PRO-3996 the cart tracker's two address removals (`CartSessionStore::delete_by_email()` at order completion, `delete_other_rows_for_email()` on every tracked cart update with a known address) wrapped `email` in `CAST( LOWER() … )`, which `idx_email` cannot serve, so each one read and locked the whole tracker table. Both now use the new `AddressMatch::column_equals_indexed()` — `( email = %s AND <the binary match> )` — so the index narrows the rows first; the result is unchanged (an accented address is another person, letter case does not matter). `CartPipelineTest` runs `EXPLAIN` on the DELETE each removal sends and requires `key = idx_email`; `AddressMatchTest` pins the SQL. The two false-positive `PreparedSQLPlaceholders` warnings are suppressed with a reason. The privacy export / erasure matches are unchanged. DECISIONS PRO-4004; the PRO-3996 wording corrected.
- **3.17.1 — LIVE on wordpress.org (2026-10-09).** Erkki ran `./release.sh -u sendsmaily` from the separate clone `~/smaily-release`; the wordpress.org plugin API (1.2) returns version 3.17.1. Released on GitHub the same day: PR #222 merged as main `fa8674b`; [release 3.17.1](https://github.com/sendsmaily/smaily-wordpress-plugin/releases/tag/3.17.1) on tag `3.17.1` (target main); release.yml run 37893543466 green; CI asset `smaily-connect.zip` 955 348 B, SHA256 `79e88bc00d2fe983c1a00a66d132a6d10d2a05394c4b648699114c6f3c843e0a`, `verify-release-zip.sh … 3.17.1` → VERIFY OK. Bump details: version 3.17.0 → 3.17.1 in the nine files (12 spots), readme `= 3.17.1 =` changelog + an upgrade notice that says 3.17.1 includes all of 3.17.0 (wordpress.org stores jump 3.16.0 → 3.17.1). Changelog section 4 989 characters incl. its heading (5 000 budget), `= 3.17.0 =`, `= 3.16.1 =` and `= 3.16.0 =` kept. It carries everything merged after the 3.17.0 tag: #215 (PRO-3435, CI only), #216 (PRO-3909 + PRO-3997), #217 (PRO-3989), #218 (PRO-3996), #219 (PRO-3858, dev tools only), #220 (docs), #221 (PRO-4004). Release gate (row in `docs/audits/INDEX.md`): dry-run run 37891992733 on `832e40e`, ZIP 955 358 B, SHA256 `cec6d8ce…a901`, VERIFY OK; **PCP 0 errors / 17 warnings, all accepted (15 earlier + 2 new accepted by Erkki 2026-10-09)** — the 2 new are `PluginCheck.Security.DirectDB.UnescapedDBParameter` at `CartSessionStore.php:193` and `:217` (PRO-4004's `$match[0]` WHERE fragment, the same kind as the accepted `GdprHandler` one). Erkki approved the 3.17.1 release on 2026-10-09 (PRO-4001). **Not done, moved to the next session:** the manual check that a PHP-stopped nightly product list really ends `failed` in a real wp-env (audit I5), and inserting the three blocks (sign-up, landing page, recommendations) in the editor after the webpack update (audit I6). **Done 2026-10-09:** Erkki's Estonian proofread (every pending ET text approved unchanged) and the FTPS publish of the docs site — live `https://smaily.com/connect-woo/` md5 `8d87b4e6aa0824d336efd70e52054e64` equals `docs/site/index.html` on main `7b8932f`. PRO-4001 is closed.
- **ET proofread + docs-site publish done (2026-10-09):** Erkki proofread all pending Estonian texts listed in this file (docs-site sentences and `-et.po` strings, incl. this session's and the earlier list) and approved them unchanged. `docs/site/index.html` was published over FTPS; the live page's md5 `8d87b4e6aa0824d336efd70e52054e64` equals the file on main `7b8932f`. The FTPS credentials file now lives permanently at `~/smaily_ftp_woo` (CLAUDE.md "Publishing it live (FTPS)"). PRO-4001 closed.
- **Merged after 3.17.1, shipped in 3.18.0 on 2026-10-22** (list written 2026-10-16 over `3.17.1..e07e2ce`): #223–#225 (docs only), #226–#240 below (#235 is this STATUS record) and #241 (docs only: contract synced byte-identical to v1.13.0, engine `bcc107b`, no plugin code or mock change — see the contract line under "3.16.0 — what it carries"; no release-note item). On 2026-10-16 the wordpress.org version and the GitHub latest release were both 3.17.1; both are 3.18.0 since 2026-10-22. Every PR's CI (9 checks) was green; integration evidence is each PR's CI run (legacy + HPOS legs). **Release-note items:** creating an account no longer starts the Welcome by itself — it starts when the shopper subscribes to marketing at checkout or in My Account, and only when contact sync sends them (newsletter block signups: choose the welcome workflow in the block's own settings) (PRO-4093); a trigger saved with a workflow that is no longer active shows `#<id> — inactive` and sends nothing until an active workflow is chosen and saved (PRO-4092); each confirmation card says why it does not send, and the Event Log shows skipped sends (PRO-4091); a new follow-up email a set number of days after a ticked order status (PRO-4095); the Estonian admin catalogue is complete (PRO-4068); the block checkout no longer shows the opt-in box to a logged-in customer who already subscribed, like the classic checkout (PRO-4097); every Event Log row that sent nothing reads skipped and the Sent filter leaves it out (PRO-4098). Developer-facing: `smaily_connect_welcome_eligible` now defaults to `true` and receives the storefront act (`checkout` / `block_checkout` / `registration` / `my_account`) instead of the account hook.
- **PRO-4051 (merged #226, in 3.18.0):** contract synced byte-identical to engine `4e2c2db` (v1.12.1, §5 wording) — recorded in the _Last updated_ entry and the contract line of "3.16.0 — what it carries"; no plugin code changed, unit pin in `OrderPayloadBuilderTest`, the mock rejects `null` on the four order attribution fields.
- **PRO-4092 (merged #227, in 3.18.0):** the automation workflow menus list only workflows that are active in Smaily, so a trigger saved with an inactive workflow showed the first active one as chosen while the store kept the inactive id and sent nothing (and choosing the shown entry fired no change, so a save stored nothing new). Every automation menu (welcome, first order, abandoned cart, order and shipping confirmation, every per-language row) now shows such a saved workflow as its own entry `#<id> — inactive` (ET `#<id> — mitteaktiivne`) and keeps the id until the merchant picks another; an unsaved menu still shows "— pick a workflow —". Vitest (`AutomationSection.test.tsx`). Docs site EN+ET sentence under the workflow menus. No DECISIONS entry.
- **PRO-4049 (merged #228, in 3.18.0):** both attribution writers (`LandingCapture::resolve()` and `attribution.ts`) now take a `smaily_ctx` only from a landing that writes the rec id cookie in the same request; a context on a landing with no rec id (only `smaily_vt` + `smaily_ctx`, or a refused non-UUID `smaily_rec`) leaves `smaily_rec_ctx` as it is (contract 1.9.0 "same landing" rule). A valid `smaily_rec` without a valid `smaily_ctx` still clears the context; the server writer's guarded `utm_content` fallback counts as writing the rec id, so it takes a `smaily_ctx` on the same link and still never clears. Unit + integration `LandingCaptureTest`, vitest `attribution.test.ts`. CLAUDE.md context-cookie rule updated. Docs site unchanged. DECISIONS PRO-4049.
- **PRO-4093 (merged #229, in 3.18.0; follow-up #231; Erkki's decisions 2026-10-16):** the welcome no longer starts on account creation (which checked neither consent nor contact sync, and Smaily subscribes an unknown address an automation is triggered for). It starts on the shopper's own marketing opt-in in the store — newsletter box at classic or block checkout, the My Account registration form, My Account → Account details — and only where contact sync sends that contact (switch + the mode's audience, `ContactAudience`). **Consent mode:** it follows the subscribe when a storefront writer changes `user_newsletter` to 1 (`HookHandler::run_as_storefront_optin()`); a staff edit in wp-admin, an import or the reconciler changes the record without starting it. **Without a store consent record** (legitimate interest, checkout opt-in only, guests in every mode): every ticked checkout that contact sync sends starts it. **Repeats allowed** — a re-subscription starts it again; at most one welcome per address per request. The newsletter block, shortcode and widget keep posting straight to Smaily and start the workflow set in their own settings (Erkki). `force_opt_in` stays `false`. #231 (no behaviour change): the checkout and noted-opt-in paths read the Welcome toggle first and return when it is off, and the duplicate setup-gate check is gone. Integration `WelcomeTriggerAudienceTest` (real hooks, queue and flusher) + the PRO-4093 section of `HookHandlerTest`. Docs site EN+ET, readme feature line, wizard copy, ET `.po`. CLAUDE.md updated. DECISIONS PRO-4093 (partly supersedes PRO-1682 and PRO-1742).
- **PRO-4091 (merged #230, in 3.18.0; follow-up #232):** an order or shipping confirmation that could not go out left no trace (and the Smaily workflow shows no runs for transactional sending). `TransactionalGate::closed_reason()` now names the first closed condition (master switch off, email switched off, no workflow, incomplete transactional account — incl. a stored password that no longer decrypts, `Credentials::password_unreadable()` — or no billing email). Each confirmation card in Settings shows a status line from it: the reason (or, from the workflow list the screen already loads, that the chosen workflow is not active in Smaily), else when Smaily last accepted a send (queue sent rows, last 30 days), plus a shipping warning when no recent order reached a status ticked under "Counts as shipped" (reads the newest 200 orders of the last 30 days through `OrderBackfillJob::table_spec()`, legacy + HPOS). The card says workflow delays don't apply and it shows no runs; the pill no longer says "Active" with the master switch off. When an order reaches a counting point for a switched-on confirmation that cannot send, `EventQueue::record_skipped()` writes ONE finished row (status `sent` + a `skipped` exchange, the established terminal-skip pair) that the Event Log shows as skipped — order id + reason code only, nothing personal; it does not use up the order's one attempt. New REST payload field: `transactionalStatus` (Settings boot payload and every Settings save answer). #232: the gate returns reason + workflow from one evaluation and owns the skipped-row rule; the last send of both confirmations is read in one grouped query, built only for Settings; a `workflowResolved` flag replaces the screen's copy of the gate's order; one shared UTC date helper. Unit (`TransactionalGateTest`, `TransactionalStatusTest`, `EventQueueTest`, `CredentialsTest`, …) + vitest (`TransactionalTriggersSection`, `EventLog`) + integration (`TransactionalStatusTest`, `TransactionalEmailsPipelineTest`). Docs site EN+ET section "Is it sending? The status line" + the Event Log skipped row. DECISIONS PRO-4091.
- **PRO-4099 + PRO-4068 (merged #233, in 3.18.0):** on macOS `bin/build-i18n.sh` left build-only `_i18n-src/…js` references in the `.pot` and `-et.po` and still reported OK (BSD `sed` rejected the GNU in-place flag, the error was ignored). The script now rewrites the references with `perl`, keeps each source's real `.ts`/`.tsx` extension, and exits non-zero when a reference is left or the admin catalogue is missing. `languages/smaily-connect.pot` regenerated from the current code; `-et.po` has a translation for every string (six admin/privacy strings were missing, incl. the note on where to set up the confirmation triggers). CLAUDE.md i18n note updated.
- **PRO-4095 (merged #234, in 3.18.0):** a third transactional email, the **follow-up email**, with its own switch, workflow rows, counting statuses (default `completed`) and a delay in days (integer 1–90, default 7; the Settings save answers 400 and writes nothing for any other value). On a status change into a ticked status (gate open, once-per-order guard `_smly_plus_transactional_follow_up_status` empty) `TransactionalFlusher::schedule_follow_up()` sets the guard and writes ONE `transactional.follow_up` row through `EventQueue::enqueue_scheduled()` — `pending` with `next_retry_at` = now + delay; the transactional flusher's recurring 60-second pass sends it once due. No schema change, no new Action Scheduler action. At due time the order and the gate are read again: switched off, order gone, cancelled/refunded/failed/trashed, no longer at a ticked status or no billing email → nothing sent, the row reads skipped with the reason (`EventQueue::mark_skipped()`). A refused follow-up fails without a WooCommerce fallback and stays retryable; the one-hour retry ceiling counts from `due_at`. The card shows the PRO-4091 status line; the Event Log shows a waiting row as scheduled with its send time (`scheduled_for`). The row carries the recipient (Art 17 erasure finds it) but no merge tags. Unit (`TransactionalFlusherTest`, `SettingsEndpointTest`, `EventQueueTest`, …) + vitest + integration (`TransactionalEmailsPipelineTest` real WC status transitions, `SettingsRoundTripTest`). Docs site EN+ET. DECISIONS PRO-4095.
- **PRO-4095 simplification follow-up (merged #236, in 3.18.0, `b23bc95`; no behaviour change):** the follow-up email had copies of code the shipping confirmation already had (status-option reader, saved-status-list cleanup, admin status toggle, the flusher's order lookup, a skipped row's stored reply), and the admin screen wrote the delay range and default as literals apart from the server's values. Every trigger now names its status option in the gate's trigger map with one reader for all; `TransactionalGate` owns the rules that stop a due follow-up for a closed order or one that left a ticked status, and the flusher asks it after the gate opens; the settings save, the queue and the admin reducer each share one helper; the boot payload carries the delay range and default from `TransactionalGate`, and the "Days to wait" field reads them. Unit `TransactionalFlusherTest`.
- **PRO-4100 (merged #237, in 3.18.0; docs site only; Erkki's wording 2026-10-16):** the merchant guide disagreed with the plugin in three places. It now names the master switch as the Settings screen does — "Send transactional emails" / "Saada tehingulisi kirju"; it says the store's consent record is one subscribed-or-not mark on the customer's account (the Shopify app's level + timestamp do not apply here); and the Estonian guide uses the Estonian screen names "Ostu kinnituskiri" / "Tarne kinnituskiri" everywhere. The cart reminders are "meeldetuletus", so "Järelkiri" means only the follow-up email. EN+ET.
- **PRO-4098 (merged #238, in 3.18.0):** rows finished without a send are stored `sent` with a `skipped` outcome, but only the PRO-4091 confirmation rows read "skipped" — every other skipped row (an order no longer a sale, a record with nothing left to send, in either queue) read "sent", and the Sent filter returned it, so a merchant was told a record reached Smaily or the engine when nothing was sent. The Event Log list now reads the stored outcome of every `sent` row in BOTH queues and labels a skipped row "skipped", with its reason where it has one (`EventsEndpoint::is_skipped()`); the Sent filter leaves out rows whose stored outcome is `skipped` (its SQL twin in `branch()`) and keeps rows with no stored response; skipped rows show under "All statuses". Unit `EventsEndpointTest`, vitest `EventLog.test`, integration `RecEngineEventsTest` + `TransactionalEmailsPipelineTest` (its skipped-row lookups moved off the Sent filter). Docs site EN+ET. CLAUDE.md F3-44 note updated. The combined-CI failure this PR exposed is LESSONS §2.29.
- **PRO-4097 (merged #239, in 3.18.0):** the block checkout showed the newsletter opt-in box to a logged-in customer who had already subscribed (the classic checkout leaves it out), asking again for consent already given — and a ticked box can start the welcome (PRO-4093). The block now leaves the box out when its integration data reports the logged-in customer as subscribed; both checkouts take that answer from one check on `user_newsletter`, `Profile_Settings::current_user_subscribed()`. A guest or an unsubscribed customer still sees it. Block test `blocks/checkout-optin/__tests__/block.test.js` + integration `CheckoutOptinBlockSubscribedTest`.
- **PRO-4101 (merged #240, in 3.18.0; no behaviour change):** two pieces of order logic had four copies each — the `wc-` prefix strip and the active order-storage check — now `OrderBackfillJob::bare_status()` and `OrderBackfillJob::uses_hpos()` next to the order-table mapping, called with the same expression as before. Stale comments fixed (`OrderPayloadBuilder` still called on-hold a sale; `Client` described an inactive-workflow warning whose only code was an unreachable hint branch, now removed). The single-row automation card no longer puts a bare table row inside a `div` (React's invalid-markup warning); the workflow menu keeps its size and position.
- **CON-169 (merged #244, in 3.18.0; 3.18.0 re-audit M1):** a follow-up email row (PRO-4095) kept `created_at` from the day it was queued, up to 90 days before the send, and three readers take `created_at` as the send time: the Settings "Last sent" line (`TransactionalStatus::last_sent_at()`), the Event Log's order and date, and the janitor's 30-day `sent` retention — with a delay over 30 days every sent or skipped follow-up row was deleted at the next daily cleanup. `TransactionalFlusher::process()` now re-dates a follow-up row to now (`EventQueue::restart_age()`) when it finishes it — sent, skipped or failed; a waiting row, or one retried after a transient failure, keeps its queue time, and `scheduled_for` (its `next_retry_at`) still says when it goes out. Other transactional rows are unchanged (sent within the hour they are queued). Unit-pinned in `TransactionalFlusherTest`; integration-pinned in `TransactionalEmailsPipelineTest` (a 60-day follow-up shows its send time in the row, the Event Log and "Last sent" and survives `QueueJanitor::run()`; a refused and a skipped one show when they finished; a waiting one keeps its times and goes out when due).
- **CON-170 (merged #252, in 3.19.0; 3.18.0 re-audit L2):** the transactional "Last sent" line (`TransactionalStatus::last_sent_at()`) took `MAX( created_at )` over every sent Smaily-queue row of the three email types in one `GROUP BY`, on each Settings load and each save. It now runs one `ORDER BY created_at DESC LIMIT 1` query per email type on the existing `idx_status_created` (status, created_at) index, which stops at the type's newest real send; no schema change. The values shown are unchanged (a skipped row with no `sent_payload` is still no send). Pinned by `TransactionalStatusTest` (unit: one `LIMIT 1` query per type, no result set read) and the integration `TransactionalStatusTest` (newest real send per type among sent, skipped, failed, pending and other-type rows). No user-visible change, docs site untouched.
- **CON-172 (merged #245 + refactor #247, in 3.18.0):** a save of the Campaign Intelligence automation settings sent all eight §13 keys on every row, so it overwrote the workflow, test mode and test addresses the store set on the engine's setup page (§17, live 2026-10-22), and its `test_mode: true` would switch off real sends switched on outside the plugin (§20 go-live, not live yet). Contract v1.15.0 made `automation_map` / `test_mode` / `test_emails` optional (a left-out key keeps the stored value). The settings screen now records per trigger which of the three the merchant changed (`engineAutomations.changedFields`) and `toPutRow()` sends the five required keys plus only those — the workflow map also when the screen converted a stored map to the store's language mode — and `test_mode` only as `true` (the merchant's "Back to test mode"). `AutomationsEndpoint::put_config()` also drops `test_mode: false` from every row, so the plugin never sends it; "Activate for real…" stays a request on the plugin's screen (the engine never acted on `false`, v1.8.2), and its confirm dialog no longer says the request goes to Smaily. The integration mock keeps a left-out key's stored value, gives a new row `test_mode: true` / `test_emails: []`, checks the stored-or-sent map on an enabled row, and keeps a stored live row live on a sent `false` (the `automations_real_sends_on` seed is gone; tests seed rows with `set_automations_configs()`). DECISIONS "CON-172" (supersedes F3-52 rule 4 and PRO-3707 in part). Pinned by `toPutRow` / `mapConvertedTriggers` / save tests in `engine-automations.test.ts`, the reducer tests, the Settings save tests, `AutomationsEndpointTest` and `RecEngineAutomationsTest` (integration). **ET approved by Erkki 2026-10-22:** the docs-site sentence "märgib salvestamisel sinu taotluse sellel lehel; plugin ei saada seda Smailyle" and the shortened `-et.po` confirm string ("…päris saatmist? Automaatika jääb testrežiimi, …" — a sentence removed, nothing new). `bin/build-i18n.sh` not run (no wp-env of this checkout; a host run with `WP_CLI_BIN=vendor/bin/wp` reorders the whole `-et.po`): the msgid was edited by hand in `.pot` and `-et.po`.
- **CON-51 + CON-52 (merged #246, in 3.18.0; Erkki's decisions 2026-10-22, DECISIONS "CON-51" / "CON-52"):** (1) *Superseded by CON-219 (below):* the plugin never sends the contract §16 store-deletion request (`POST /api/v1/store/uninstall`, v1.14.0) — not on uninstall, not on Disconnect; both only remove the plugin's own `smly_rec_*` connection options, because a merchant may only be changing platform and the store's engine data is deleted when the Smaily account is closed. Already true in the code (no engine call in `uninstall.php` or `RecEngineSettings::disconnect()`); the stale "no such endpoint" comments now cite the decision and `tests/Unit/Settings/NoStoreDeletionRequestTest.php` pins it (Disconnect sends no HTTP request, `uninstall.php` makes none, no shipped code names the endpoint). (2) The docs site's privacy-policy template (`#pr-policy`, EN+ET) states every §8 `data_retention_policy` period with its `data_retention_purpose` (browse and email events 14 months from the event, visitor tokens 14 months from their last activity, recommendations/attribution/engagement history 730 days, replaced recommendations 180 days, the short technical records, customers/orders/catalog while the store uses the service), and `#faq-uninstall` says the plugin never asks Campaign Intelligence to delete the store's data. The plugin adds no text to WordPress's Privacy Policy Guide; the docs-site template is its suggested text. (3) No cookie lifetime changed: every attribution cookie TTL comes from the engine's setup `config` and the plugin's fallbacks (365 / 30 / 30 / 30 days) equal the contract's cookie table. Operational retention (janitor 30/90 days, cart tracker 24 h, caches, the opt-out registry) is unchanged — Erkki's next decision. The new Estonian docs-site sentences were approved by Erkki on 2026-10-22.
- **CON-180 (merged #251, in 3.19.0):** a workflow the merchant cleared in the plugin went to the engine as `"automation_map": []` — WP REST decodes the browser's `{}` into an empty PHP array, which re-encodes as a JSON list — where §13 types the map as an object, and the mock accepted both. `AutomationsEndpoint::put_config()` now sends an empty map as `{}`; a picked map and a left-out key are unchanged. The mock refuses a map sent as a JSON list (422, `field: automation_map`, `Expected object, received array` — the contract states the object type, the message is Zod's default). Pinned by `AutomationsEndpointTest` (the outgoing JSON) and `RecEngineAutomationsTest` (a cleared workflow saves; a direct list is refused). Live probe not done (the dev tenant's key is refused). No user-visible change, docs site untouched.
- **CON-178 (merged #248, in 3.18.0; ask from Magento):** the plugin accepted an engine `vt_` visitor token of `vt_` + 1–64 alphanumerics — up to 67 characters — where the contract's Base context (since v1.13.0) bounds a token at 64 characters in all. Now `vt_` + 1–61 in all three places that encode it, kept in lockstep: `AttributionShape::is_engine_visitor_token()` (so also `is_visitor_token()`), the TS `VISITOR_TOKEN_PATTERN` in `public/js/lib/attribution.ts`, and the `_smaily_visitor_token` order-meta cap in `HookHandler` (67 → 64). Store `vs_` tokens unchanged. Pinned at the boundary (64 accepted, 65 refused, `vt_` + 1 accepted) by `AttributionShapeTest`, `HookHandlerTest`'s length-cap pair and `attribution.test.ts`. No user-visible change, docs site untouched.
- **3.18.0 re-audit done (2026-10-22, recorded in #243; disposition and addendum in the bump PR #249):** security + code-quality delta audit over `3.17.1..82db055` (0 Critical / 0 High / 1 Medium / 4 Low / 9 Info), report `docs/audits/SECURITY_CODE_QUALITY_DELTA_AUDIT_2026-10-22_3.18.0.md` + its row in `docs/audits/INDEX.md`. **Disposition:** M1 (a follow-up row dated from its queueing) fixed in CON-169 (#244); L1 (Plugin Check false positive `UnescapedDBParameter` at `TransactionalStatus.php:154`) fixed in the bump — the sniff is in the file's `phpcs:disable` list; L2 (the "Last sent" query reads every sent Smaily-queue row) → backlog CON-170; L3 (readme did not name the follow-up email and stated a fallback it lacks) fixed in the bump; L4 (`composer run package` fails on macOS `sed -i`) → backlog CON-171; Info accepted. **Addendum** over `b9ee014..ef1fe3d` (#244–#248: CON-169, CON-172 incl. `AutomationsEndpoint::put_config()` dropping `test_mode: false`, CON-51/52, CON-178, the #247 refactor): REST route, SQL and stored data read — no new finding.
- **CON-171 (merged #253, in 3.19.0; 3.18.0 re-audit L4):** `composer run package` stopped on macOS at `package:strip-map-refs` (BSD `sed` rejects the GNU `sed -i` form: "bad flag in substitute command") and built no ZIP. The step now drops the `//# sourceMappingURL=` line from the staged bundles with `perl -ni`, as `bin/build-i18n.sh` does (PRO-4099). Proved on the Mac after `npm run build:admin`: `composer run package` exit 0, and no `sourceMappingURL` line in the ZIP's `smaily-connect/dist/admin/admin.js` or in any `*.js` of the ZIP; CI's release builder runs the same command on Linux. CLAUDE.md's ZIP check now names the `smaily-connect/` prefix (without it `unzip -p` matches nothing and the count is 0 regardless). No user-visible change, docs site untouched.
- **3.18.0 — LIVE on wordpress.org (2026-10-22).** Erkki ran `./release.sh -u sendsmaily` from the separate clone `~/smaily-release`; the wordpress.org plugin API (1.2) returns version 3.18.0, active installs 2000, last_updated 2026-10-22 4:22pm GMT. Released on GitHub the same day: PR #249 (CON-183) merged as main `d3209da`; [release 3.18.0](https://github.com/sendsmaily/smaily-wordpress-plugin/releases/tag/3.18.0) on tag `3.18.0` (target main); release.yml run 39812680069 green; CI asset `smaily-connect.zip` 971 885 B, SHA256 `9ac4656d9a8a8a1beab9501053af9ce70c5843cf85957170f9016b8c5e581490`, `verify-release-zip.sh … 3.18.0` → VERIFY OK. Docs site published over FTPS the same day: live `https://smaily.com/connect-woo/` md5 `427bab5c71ba2e421a8ed7a3fdf0462f` equals `docs/site/index.html` on main `d3209da` (Erkki approved all 11 Estonian texts of 2026-10-22 unchanged). **Not done, moved to the next session:** the human checks after the release (see "Next session opens with"). Bump details: version 3.17.1 → 3.18.0 in the nine files (12 spots). `readme.txt`: a `= 3.18.0 =` changelog entry (follow-up email; welcome on the shopper's own opt-in; confirmation status line + skipped rows; every skipped Event Log row reads skipped; complete Estonian; inactive-workflow menu; block checkout box hidden from a subscriber; automations save sends only what changed; context cookie only with a rec id and the 64-character visitor token; privacy: no store-deletion request, retention periods in the docs template; a developer line on the `smaily_connect_welcome_eligible` filter; contract v1.17.0) and a 3.18.0 upgrade notice (250 characters); the follow-up email named in the description, external-services list, FAQ and screenshot 4, with no WooCommerce fallback (audit L3); `= 3.16.0 =` dropped from Changelog and Upgrade Notice. Changelog section **4 760 characters** incl. its heading (5 000 budget). `TransactionalStatus.php` suppression (audit L1). It carries everything merged after the 3.17.1 tag: #223–#248. Translations: no new string since #233 except CON-172's hand-edited `msgid`; `.pot` and `-et.po` consistent (`msgcmp` OK, 681 translated); CI builds the `.mo`/`.json`. `npm run ci:strict` exit 0 (unit 1296, vitest 413). Release gate: release.yml `workflow_dispatch` dry-run run 39809820739 on `f60f4f8` (green; artifact only), ZIP 972 022 B, SHA256 `d146b962858f1d9016fef57f853e6f64d0cd35f6dca12c577730f45a371f802b`, build-hash `f60f4f8`, `verify-release-zip.sh … 3.18.0` VERIFY OK (42 checks); **Plugin Check 2.1.0 on that ZIP: 0 errors / 17 warnings — exactly the 17 accepted at 3.17.1**, three at shifted lines (`EventsEndpoint.php:784`, `HookHandler.php:311`, `GdprHandler.php:654`); the audit's L1 warning at `TransactionalStatus.php` is gone. Row in `docs/audits/INDEX.md`.
- **CON-173 (merged #254, in 3.19.0; contract v1.17.0 §22–§23; DECISIONS "CON-173"):** every email card in the setup wizard Step 3 and on the Settings automations tab (welcome, first order, abandoned cart, follow-up, order and shipping confirmation, and each engine email) shows **Edit design** when the engine's design list (§23) names its key (`plugin.<trigger>` / `transactional.<trigger>` / the §11 key). The button asks `POST /rec-engine/emails/design-link` (new `REST\EmailDesignsEndpoint`, manage_options + nonce, `sending_allowed()` gate, one attempt) for a one-time link and opens it in a new tab — the tab opens blank in the click itself (pop-up blockers), its `opener` is cut, and it goes to the link when it arrives; `return_url` = the admin page only when https on the `get_site_url()` host, `language` = the admin locale's two-letter code. `GET /rec-engine/emails/designs` is read when the cards open and once more when the store comes back to the tab; the card shows the design state and subject. Each read stores the six plugin emails' `smaily_workflow_id` (`smly_rec_email_workflows`, autoload=false, cleared on Disconnect / a new connection, kept on a failed read), and `Multilingual\Router::resolve_workflow()` starts each email with it in place of the mapped workflow (same account and language; no mapped workflow → still no send); no send reads the engine. `smaily_template_id` is ignored (INT-146). Today every §23 item is `not_available` with null ids, so no send changes. Mock: §22/§23 routes (incl. the 422 `return_url` host rule; exchange records `plugin_info.site_url`). Not live-walked (the dev tenant key is refused). **Open:** which Smaily account holds a pushed workflow (DECISIONS "CON-173" Open). **Estonian approved by Erkki (2026-10-23):** the 8 new `-et.po` strings and the docs-site wizard + automations sentences; the docs-site paragraphs will change again with CON-191's modal.
- **CON-173 refactor (merged #255, in 3.19.0; no behaviour change):** after the simplification review the email designs proxy and the automations proxy share one `REST\RecEngineProxy` trait (capability check + engine client; each keeps its own availability gate and error mapping), and one `Client::templated_url()` substitutes the path placeholder for the GDPR customer URLs and the §22 design link (replaces `customer_url()`; only the customer URLs keep the legacy `%s` fallback).
- **CON-2 (merged #257, in 3.19.0; follow-up of PRO-4098):** an abandoned-cart reminder withdrawn before it went out (stored `sent` with a `cancelled` outcome, PRO-2372) still showed under the Event Log's Sent filter, and the Details panel of a skipped or cancelled row showed the stored status "sent" while the row read "skipped" / "cancelled". The Sent filter now leaves out every `sent` row whose stored outcome is `skipped` or `cancelled` — one list, `EventsEndpoint::NOTHING_SENT_OUTCOMES`, read by the PHP rule `EventsEndpoint::sent_nothing()` and its SQL twin in `branch()`; `is_skipped()` (the "skipped" label) is unchanged. Details shows the row's own status word (`statusLabel()` in `EventLog.tsx`, shared with the pill — a cancelled row keeps its existing "cancelled" label, no new state). Unit `EventsEndpointTest`, vitest `EventLog.test`, integration `RecEngineEventsTest::test_sent_filter_leaves_out_a_withdrawn_cart_reminder` (written through the real `withdraw_pending_for()`). Docs site EN+ET: the Sent-filter sentence names cancelled rows too. No new translatable string. **Estonian approved by Erkki (2026-10-23):** the docs-site sentence "Filter Saadetud jätab vahele jäetud ja tühistatud read välja; nende nägemiseks vali Kõik olekud."
- **CON-182 (merged #258, in 3.19.0; one-way door — Erkki approved the migration 2026-10-23; DECISIONS "CON-182"):** schema migration 012 (`migrations/012-drop-retired-tables.php` → `Migration\RetiredTables`, the first `.php` migration — `dbDelta()` ignores `DROP TABLE`) runs the legacy cart drain first (1.x / 2.0.0 stores never ran it; wordpress.org still offers them), then drops `smaily_connect_abandoned_carts` and `smly_rec_visitor` and deletes the drain stamp; a legacy table it cannot read is never dropped — the migration retries on the next update. A fresh install creates neither table (migration 005 and the legacy table DDL removed); the legacy `Cart` class and the `Cron` abandoned-cart passes are gone; uninstall drops both tables for a store deleted before 012 ran. The exporter and eraser never read either table (integration-pinned: same answer before and after).
- **Dependabot (2026-10-16):** Erkki dismissed the 6 `blocks/` alerts with no patched release (`extract-zip` ×2, `showdown` ×3, `sprintf-js` ×1) — PRO-3858 Done. **6 alerts stay open** (re-read 2026-10-16: `vite` ×3 — 1 high, 2 medium — `esbuild`, `vitest`, `@vitest/mocker`; all dev-server/test-runner, nothing ships in the ZIP), fix = the Vite 6 / Vitest 4 majors, PRO-4003. **Update 2026-10-23:** CON-57 (#259) closed those 6 root-lockfile alerts; **5 alerts remain, all in `blocks/`** — the `blocks/` build tool major, CON-56.
- **CON-57 (merged #259, in 3.19.0; dev tools only, nothing in the ZIP changes behaviour; DECISIONS "CON-57"):** the root lockfile moves to Vite 6.4.5 (`esbuild` 0.25.12) and Vitest 4.1.12 + `@vitest/coverage-v8` 4.1.12, the lowest majors that close the 6 open alerts above; the 6 alerts closed on GitHub with the merge (5 remain, all in `blocks/` → CON-56). `npm audit` on the root lockfile after the change lists no `vite`/`esbuild`/`vitest` entry (it still lists the new no-fix `braces` advisory under Tailwind 3 / `@typescript-eslint` 7, not a Dependabot alert). The `tinypool` override is removed (Vitest 4 dropped the package); `postcss-selector-parser` stays. No config change: all four IIFE passes build, `check-bundle-scope` OK, `admin.css` still emitted. Storefront bundles byte-identical; `admin.js` gzip 89 898 → 90 621 B (Vite 6's `strictRequires` default). Release dry-run on the branch: run 39834646365 green, `verify-release-zip.sh` on its artifact VERIFY OK.
- **CON-196 (merged #260, in 3.19.0; consent; Erkki's design 2026-10-23; DECISIONS "CON-196"):** an abandoned-cart reminder went to every cart with an email in all three contact-sync modes, and Smaily creates an unknown address an automation is triggered for as subscribed. `CartFlusher` now reads the contact from Smaily (`get_contact_consent`, "default" account) for every cart just before the trigger: Smaily unsubscribed → skipped `unsubscribed` in every mode; "All customers" sends everything else; "Subscribers only" sends only with `user_newsletter=1` on the cart's WP user, a newsletter tick in this unfinished classic checkout, or a subscribed Smaily contact; "Checkout opt-in only" the same without the store record — else skipped `no_marketing_consent` (`mark_skipped`: Event Log "skipped" + reason, out of the Sent filter). A failed read is retried, never a blind send; independent of the contact-sync switch. The classic tick is stored in the tracker's own `cart_content` JSON (`{"items":[…],"newsletter_optin":true}` while ticked, the plain list otherwise; no migration); the block checkout's box cannot count. Rule 3 pinned by unit tests: no `is_unsubscribed` on the account, import/refresh, purchase-marker, profiling and trigger payloads. Pinned by `AbandonedCartConsentTest` (3 modes × 6 shoppers + tick-vs-unsubscribe, untick, switch off, Event Log). **Estonian approved by Erkki (2026-10-23):** the two Event Log reasons in `-et.po` and the "Kes saab pooleli jäänud korvi meeldetuletuse" note + two sentences in `docs/site/index.html` (CON-196) — all CON-196 Estonian texts.
- **CON-202 (merged #261, in 3.19.0; follow-up of CON-196):** the classic checkout reports the newsletter box only in an order review, which WooCommerce posts after an address or shipping change — so a shopper who ticked the box last and left was recorded as not ticked and got no reminder in the two consent modes. The checkout copy of the box now carries WooCommerce's `update_totals_on_change` class (`Profile_Settings::add_checkout_subscription_checkbox()`; a class from the `smaily_connect_account_fields` filter is kept), so a change of the box posts an order review at once; label, place and default unchanged, the account/registration box and the block checkout untouched. `CartHookHandler` already recorded any posted tick, so the server path needed no change: the fix is the markup, pinned by `ProfileSettingsCheckoutFieldTest` (unit, red before) and the rendered `<p class="form-row … update_totals_on_change">` in `SubscriberFieldFormsTest`; `AbandonedCartConsentTest::test_a_tick_made_last_gets_a_reminder` (both consent modes) pins the review-with-only-the-tick → sweep → flush → sent path. No docs-site change (it does not say when the tick counts).
- **3.19.0 audit M1 + L3 + M2 (merged #265, in 3.19.0; Erkki's decision 2026-10-23 — both before 3.19.0; DECISIONS "CON-173" interim rule, "CON-196" addendum):** M1 — a pushed Smaily workflow id (CON-173) now replaces the mapped workflow ONLY when the mapped row is on the `default` account in the store's default language (`Router::takes_pushed_workflow()`); the follow-up email and both confirmations (`transactional` account), Mode A language accounts and Mode B rows of another language keep the mapped workflow until the engine names a push's account and language (INT-146). L3 — `EmailDesignWorkflows::remember()` keeps an id only for `sent_through: "workflow"`. M2 — no behaviour change: the contacts that pre-3.19.0 reminders created as subscribed count as consent (accepted); the docs site ("Who gets an abandoned-cart reminder", EN+ET) names the fields that mark them (`is_abandoned_cart`, `abandoned_cart_automation_at`) and the pushed-workflow paragraph now states the rule. **Estonian approved by Erkki (2026-10-23):** the changed docs-site paragraphs.
- **CON-56 (merged #263, in 3.19.0; dev tools only, nothing in the ZIP changes; DECISIONS "CON-56"):** the five open `blocks/package-lock.json` alerts (`markdown-it` ×2, `launch-editor` ×3) close without the `@wordpress/scripts` major: the `markdownlint@0.25` override moves to `markdown-it ^14.3.3`, and `launch-editor` 2.14.2 comes in range under `webpack-dev-server`. No `@wordpress/*` package moves; all four blocks build byte-identical. `npm audit` in `blocks/` no longer lists either package (108 findings remain, each an auto-dismissed or dismissed alert). The alerts close on GitHub with the merge. `@wordpress/scripts` 37 stays a separate decision (PRO-3444).
- **3.19.0 re-audit done (2026-10-23, recorded in #264; disposition and addendum in the bump PR #266):** security + code-quality delta audit over `3.18.0..a165e70` (0 Critical / 0 High / 2 Medium / 6 Low / 8 Info), report `docs/audits/SECURITY_CODE_QUALITY_DELTA_AUDIT_2026-10-23_3.19.0.md` + its row in `docs/audits/INDEX.md`. **Disposition:** M1 (the pushed workflow kept the mapped account and language) and L3 (ids kept for non-workflow emails) fixed in #265; M2 (contacts that earlier reminders created as subscribed count as consent) accepted by Erkki 2026-10-23 — DECISIONS "CON-196" addendum + docs site; L1 (Plugin Check false positive `UnescapedDBParameter` at `RetiredTables.php:67`) and L6 (readme) fixed in the bump; L2 (`return_url` check: backslash, user info, port), L4 (the legacy drain trusts its tracker writes before the drop) and L5 ("Last sent" walks every sent row for a type that never sent) → backlog, filed as CON-206 (L2), CON-207 (L4) and CON-208 (L5, a one-way door); Info accepted (the I2 liveness notice, the I5 `DATA_MODEL_GDPR.md` clause and the I7 `allowed_classes` change stay backlog candidates). **Addendum** over `a165e70..01138dc` (#262–#265): the #265 `Router` / `EmailDesignWorkflows` change only narrows where the pushed id is used and fails closed on the language check — no new finding.
- **3.19.0 — LIVE on wordpress.org (2026-10-23).** Erkki ran `./release.sh -u sendsmaily` from the separate clone `~/smaily-release` (SVN revision 3761775); the wordpress.org plugin API (1.2) returns version 3.19.0, active installs 2000, last_updated 2026-10-23 1:50pm GMT. Released on GitHub the same day: PR #266 merged as main `9c62e4f`; [release 3.19.0](https://github.com/sendsmaily/smaily-wordpress-plugin/releases/tag/3.19.0) on tag `3.19.0` (target main); release.yml run 39963931761 green; CI asset `smaily-connect.zip` 980 340 B, SHA256 `73cf1df7bfdc47ac5d5928246ed32ae65dfe3fc46ce3fe0cf32905d5d03507df`, `verify-release-zip.sh … 3.19.0` → VERIFY OK. Docs site published over FTPS the same day: live `https://smaily.com/connect-woo/` md5 `ccc7c6520a8f9b3fa14c87b03763c76c` equals `docs/site/index.html` on main `9c62e4f` (Erkki approved every Estonian text of 3.19.0 on 2026-10-23). **Not done, moved to the next session:** the human checks after the release (see "Next session opens with"); CON-205 (the release gate) stayed open only for them until 2026-10-23, when it closed and its checks moved to CON-222. Bump details: version 3.18.0 → 3.19.0 in the nine files (12 spots incl. the `.pot` `Project-Id-Version`). `readme.txt` (audit L6): the description and FAQ state the reminder's consent rule; the Smaily Public API list names the subscription-status read before a reminder; Edit design is named in the description and in the Campaign Intelligence data list (the design-list and one-time-link requests, with the admin return address); a `= 3.19.0 =` changelog entry (consent rule for reminders, CON-196; the classic-checkout tick counts at once, CON-202; Edit design, CON-173; a pushed workflow only on the main account and default language, M1; the 1.x/2.0.0 table removal, CON-182, cannot be undone; Event Log Sent filter + Details status, CON-2; "Last sent" reads less, CON-170; a cleared workflow saves, CON-180) and an upgrade notice (235 characters) naming the consent rule and the irreversible table removal; `= 3.16.1 =` and `= 3.17.0 =` dropped from Changelog and Upgrade Notice. Changelog section **3 798 characters** incl. its heading (5 000 budget; with 3.17.0 kept it was 5 411). `RetiredTables.php` suppression (audit L1). It carries everything merged after the 3.18.0 tag: #250–#265. Translations: no string change; `.pot` and `-et.po` consistent (`msgcmp` OK, 691 translated); CI builds the `.mo`/`.json`. `npm run ci:strict` exit 0 (unit 1361, vitest 429). Release gate: release.yml `workflow_dispatch` dry-run run 39946265779 on `a2fd114` (green; artifact only), ZIP 980 348 B, SHA256 `da1b75fd33a459c55d5d0dfb919c0015cb9e7fb0aeefa8abc67820cf9ac58ee4`, build-hash `a2fd114`, `verify-release-zip.sh … 3.19.0` VERIFY OK (42 checks); **Plugin Check 2.1.0 on that ZIP: 0 errors / 17 warnings — exactly the 17 accepted at 3.18.0**, at the 3.19.0 audit's lines; the audit's L1 warning is gone. Row in `docs/audits/INDEX.md`.
- **CON-199 (merged #268, in 3.20.0; ask from Magento CON-198; Erkki's design 2026-10-23; DECISIONS "CON-199"):** the welcome, first-order and abandoned-cart cards get "Send a discount code", a picker of the store's WooCommerce coupons (published, one of WooCommerce's own three discount types, not expired, not plugin-made; at most 200 listed; none → "Create the discount in WooCommerce first" + steps + the add-coupon link) and "Valid for (days)" (1–365, default 7), stored in `smly_plus_automation_discounts`. Just before the post — once a workflow is found and after the CON-196 gate, so a skipped send makes none — `AutomationDiscount::issue()` clones the coupon into one new coupon: random 10-character code, one use, one per user, the shopper's address only, expiring 23:59:59 N days ahead in the store timezone (never after the template's own expiry), meta `_smaily_connect_generated_from`; the code is written into the queue row's payload first, so a retry sends the same code. Fields `welcome_` / `first_order_` / `abandoned_cart_` + `coupon_code` / `coupon_expires_at` (`Y-m-d`, store timezone). A template that cannot give a code sends the email without one, with the reason as the Event Log exchange `note`. WooCommerce itself refuses an expired, used or foreign code (pinned, no own check). The daily `QueueJanitor` tick deletes unused plugin codes 30 days after expiry. Pinned by `AutomationDiscountCodeTest` (integration, real coupons) + unit (`AutomationDiscountTest`, Flusher/CartFlusher/AutomationRouter/SettingsEndpoint/EnvDetector) + vitest. Docs site EN+ET (the Automations note, merge tags, the data list). Estonian proofread (14 `-et.po` strings + the docs-site pairs): approved unchanged by Erkki on 2026-10-23 (relayed by the session orchestrator). Follow-ups in the PR: the personal-data eraser leaves the shopper's coupons (→ CON-213, below); re-audit (a new store of personal data).
- **CON-213 (merged #269, in 3.20.0; privacy; Erkki approved 2026-10-23; DECISIONS "CON-213"):** WordPress's personal-data export and erasure did not read the CON-199 coupons, so an erased shopper's address stayed in the store's coupons. `AutomationDiscount::codes_for_address()` finds the plugin's codes (meta `_smaily_connect_generated_from`, any post status) whose allowed emails hold the address — `AddressMatch::json_string()` over `LOWER( customer_email )`, rechecked per entry in PHP: any letter case, an accent is another address; a merchant's coupon is never one. The exporter (page 1) lists each as "Discount codes" (code, created, expires, used yes/no). The eraser (page 1, and again on `wp_privacy_personal_data_erased`) deletes an unused code and keeps a used one with its order, removing the address from `_used_by` and from `customer_email` (WordPress's anonymised `deleted@site.invalid` when no other address is left, so the code never becomes usable by anyone). Pinned by `AutomationDiscountPrivacyTest` (integration: real coupons from `issue()`, a used code on a real order, an accented / longer / other-address neighbour and a merchant coupon, through WordPress's real export/erase sequence; red before) + `AutomationDiscountTest` (unit). Docs site EN+ET (the data list + "Deletion & GDPR") and `DATA_MODEL_GDPR.md`. Estonian proofread (the two docs-site sentences/paragraph; no `.po` change): approved unchanged by Erkki on 2026-10-23 (relayed by the session orchestrator).
- **CON-214 (merged #270, in 3.20.0; bug in CON-199; DECISIONS "CON-199" addendum):** WooCommerce passes a coupon's allowed emails through `sanitize_email()`, which drops non-ASCII letters, so a code for `jäne@example.test` was restricted to `jne@example.test` (someone else), and an address with no letters left made a code anyone could use. `AutomationDiscount::create()` now checks the stored allowed emails (`restricts_to_exactly()`: exactly the lowercased address, alone, no `*` wildcard) before the save; otherwise no code, the email goes without one, and the Event Log note says "WooCommerce cannot restrict a code to exactly this email address". Pinned by `AutomationDiscountCodeTest` (integration, real coupons, 4 addresses; red before) + `AutomationDiscountTest` (unit). Docs site EN+ET: one sentence in the discount-code notes. Estonian proofread (that one sentence): approved unchanged by Erkki on 2026-10-23 (relayed by the session orchestrator).
- **3.20.0 audit M1 + M2 (merged #273, in 3.20.0; Erkki's decision 2026-10-23, both before 3.20.0; DECISIONS "CON-199" addendum):** (M1) an email no longer makes a new code while the address already has an unused, published, unexpired code the same automation made from the same template — `AutomationDiscount::unused_code()` (over `codes_for_address()`, CON-213's match) returns that code and its own last day again and no coupon is made; a used, expired or trashed code does not count. Every code now carries meta `_smaily_connect_trigger`; a code made before this change has none and is never sent again. (M2) the code copies WooCommerce's own brand restriction, coupon meta `product_brands` / `exclude_product_brands` (core since WooCommerce 9.6), when the template has it. Pinned by `AutomationDiscountCodeTest` (integration, real coupons and a real `product_brand` term; red before) + `AutomationDiscountTest` (unit). Docs site EN+ET: the discount-code note. Estonian proofread (the changed sentences): approved unchanged by Erkki on 2026-10-23 (relayed by the session orchestrator).
- **Contract sync v1.17.0 → v1.18.0 (merged #274, in 3.20.0; docs and comments only):** `docs/RECENGINE_API_CONTRACT.md` is byte-identical to engine `00320ba7` (md5 `c3076d31e114a67014a340972d096280`); ends the red `Contract staleness` run. Changes: **§16** becomes "disconnect" (live): it revokes the calling key, a store with no connection left is paused (data kept, `rec_*` fields kept, no writes to Smaily), a new setup exchange resumes it; response `store_paused` replaces `deletion_scheduled` (`deletion_requested_at` / `delete_by` leave); deletion happens only when the merchant closes the Smaily account (§8 and §21 follow). **§11/§12** (live): `real_send_switch` / `ramp` labels; blockers `no_test_send` and the three `sender_*` leave, stop reason `sender_check_failed` leaves, `sender_state` / `sender_tested_at` are informational; new `notice` (`starts_when_sender_verified`, not served yet). **§17** a setup link is never framed. **§19** (not live) a test send is a button, not a go-live condition; the address joins the store's Smaily list as a test contact; new `not_ready` reason `workflow_not_active`; `sender_refused` is information only. **§20** (not live) go-live needs no test send and no verified sender; the ramp counts from the first real send; a stop ends only with an operator review (INT-150); test emails do not count toward the stop. **§22** (embedding not live) the design page may be framed by the `opener_origin` origins and posts `{type: "smaily_intelligence_design", event: "saved"|"closed", email_key, version?}` to the parent. **§23** (additions not live) `smaily_workflow_id` for every email incl. transactional; `smaily_template_id` informational; new `smaily_subdomain` and `created_by`; use a workflow id only on the account `smaily_subdomain` names. **Follow-through:** no wire shape the plugin sends or reads changed in a live way. At this sync the plugin did not call §16 (CON-51 stood — DECISIONS addendum; CON-219, #275, superseded it the same day), §17/§19/§20 or reads §12 blockers; §11/§12 bodies are proxied as-is. §23: the plugin keeps ids only for `sent_through: "workflow"` (a transactional id is ignored, which 1.18.0 allows: "keeps its current workflow"), and the engine serves null ids until the push is live, so `Router::takes_pushed_workflow()` is dormant; before the engine announces `smaily_subdomain`, the interim rule should become the subdomain check (DECISIONS "CON-173" addendum). Mock unchanged (it serves no `smaily_subdomain` / `created_by`, like the engine). Stale comments fixed in `RecEngineSettings::disconnect()`, `EmailDesignWorkflows`, `Router` and `NoStoreDeletionRequestTest`. No user-visible change; docs site untouched (`#faq-uninstall` stays true).
- **CON-219 (merged #275, in 3.20.0; Erkki's decision 2026-10-23; DECISIONS "CON-219", supersedes CON-51):** Disconnect (`RecEngineSettings::disconnect()` behind `POST /rec-engine/disconnect`) and `uninstall.php` now send contract §16 "disconnect" (`Client::store_uninstall()`, endpoints-map key `store_uninstall`, fallback `Client::PATH_STORE_UNINSTALL`) through `RecEngineSettings::end_engine_connection()` BEFORE they delete the stored key; `store_paused` / `connection_removed` count as done. One attempt, at most 3 s for the whole request (`Client::BROWSE_TIMEOUT_SECONDS`, the single-attempt mode), no redirect, no retry. A refused key, an unreachable engine or any error is swallowed (WP_DEBUG log only) and the key is deleted anyway. Gate: `is_connected()` with a stored key, not `sending_allowed()` — a refused account is still called once (§16 lets a suspended store disconnect). `uninstall.php` loads the Composer autoloader and the Cypher class itself (the plugin is not loaded there). The Disconnect confirm no longer says engine campaigns keep working (EN + `-et.po`); docs site EN+ET (`#faq-uninstall`, `#faq-disconnect`, the Campaign Intelligence tab's Disconnect line) and `readme.txt` (External services, uninstall FAQ) say what Disconnect and uninstall do in the engine. Mock: §16 route (auth, no body, `store_paused` / `connection_removed`, a failing switch, exempt from `tenant_inactive`). Pinned by `RecEngineDisconnectTest` (unit + integration; red before), replacing `NoStoreDeletionRequestTest`. Estonian proofread: approved unchanged by Erkki on 2026-10-23 (relayed by the session orchestrator; see the 3.20.0 bump bullet below).
- **3.20.0 re-audit done (2026-10-23, recorded in #272; disposition and addendum in the bump PR #278):** security + code-quality delta audit over `3.19.0..bf8e9bd` (0 Critical / 0 High / 2 Medium / 4 Low / 8 Info), report `docs/audits/SECURITY_CODE_QUALITY_DELTA_AUDIT_2026-10-23_3.20.0.md` + its row in `docs/audits/INDEX.md`. **Disposition:** M1 (a new code per email, no limit per address) fixed in #273 with Erkki's reuse rule (the address's unused, valid code of the same automation and template is sent again; DECISIONS "CON-199" addendum); M2 (WooCommerce's Brands restriction not copied) fixed in #273; L1 (three Plugin Check warnings in `AutomationDiscount.php`: two `phpcs:ignore` comments named `slow_query_meta_query` instead of `slow_db_query_meta_query`, confirmed with phpcs; one `UnescapedDBParameter` false positive, confirmed and suppressed) and L2 (readme) fixed in the bump; L3 (cleanup ceiling) and L4 (picker window) → CON-217; I1 = CON-216, accepted by Erkki; other Info accepted. **Addendum** over `def155e..2273c24` (#273 reuse + brand copy, #274 contract 1.18.0 with comment-only code changes, #275 the §16 call on Disconnect and during uninstall — one 3 s attempt, no redirect, the key only in the header, only status / error code / exception class logged, the key always deleted, `uninstall.php` loads only the plugin's own autoloader and `Cypher`): no new finding.
- **3.20.0 — LIVE on wordpress.org (2026-10-23).** Erkki ran `./release.sh -u sendsmaily` from the separate clone `~/smaily-release` (SVN revision 3762279); the wordpress.org plugin API (1.2) returns version 3.20.0, active installs 2000, last_updated 2026-10-23 7:13pm GMT. Released on GitHub the same day: PR #278 merged as main `c82e53c`; [release 3.20.0](https://github.com/sendsmaily/smaily-wordpress-plugin/releases/tag/3.20.0) on tag `3.20.0` (target main); release.yml run 40008800820 green; CI asset `smaily-connect.zip` 996 402 B, SHA256 `503cbba748ad2e5def672b184952cd163668fe27df31f9e8c8226baff0985e17`, `verify-release-zip.sh … 3.20.0` → VERIFY OK. Docs site published over FTPS the same day: live `https://smaily.com/connect-woo/` md5 `91cc27c49c9c184a1b39ca65cc1ceec7` equals `docs/site/index.html` at tag `3.20.0` and on main (Erkki approved every Estonian text of 3.20.0 on 2026-10-23). **Not done, moved to the next session:** the human checks after the release, consolidated in CON-222 (see "Next session opens with"). Bump details: version 3.19.0 → 3.20.0 in the nine files (12 spots incl. the `.pot` `Project-Id-Version`). `readme.txt` (audit L2): a description paragraph on the discount codes under "Automate key WooCommerce moments"; a "Privacy and control" line (the codes are WooCommerce coupons that hold the shopper's address, covered by export and erasure, an unused code deleted 30 days after expiry); the Smaily Public API trigger line names the code and its last valid day; a `= 3.20.0 =` changelog entry (discount codes with reuse, brand copy and the exact-address rule, CON-199 / CON-214 / #273; the 30-day cleanup; export and erasure of the codes, CON-213; Disconnect and uninstall end the Campaign Intelligence connection, which pauses a store with no other connection and keeps its data, CON-219; contract 1.18.0) and an upgrade notice (253 characters) naming the codes and the Disconnect / uninstall change. The §16 External-services line and the uninstall FAQ came with #275 and are not repeated. `= 3.17.1 =` dropped from Changelog and Upgrade Notice; Changelog section **4 586 bytes (4 582 characters)** incl. its heading (5 000 budget; with 3.17.1 kept it was 4 976 bytes). `AutomationDiscount.php` Plugin Check fixes (audit L1). It carries everything merged after the 3.19.0 tag: #267–#275. **Estonian:** Erkki approved, unchanged, every Estonian text changed since 3.19.0 on 2026-10-23 (relayed by the session orchestrator) — the Disconnect confirm string and all docs-site ET units: the CON-199 discount note and merge-tag rows, CON-213 GDPR, CON-214, and the CON-219 Disconnect / uninstall / Campaign Intelligence tab texts; so the docs-site FTPS publish followed the release with no proofread wait. Translations: `bin/build-i18n.sh` (host wp-cli) changes no msgid — #268 and #275 already updated the `.pot` / `-et.po`; `msgcmp` OK, 705 translated; CI builds the `.mo`/`.json`. `npm run ci:strict` exit 0 (unit 1396, vitest 436). Release gate: release.yml `workflow_dispatch` dry-run run 40007391998 on `e03d970` (green; artifact only), ZIP 996 414 B, SHA256 `956dc4088a85c565f987dfe0e9811e5edbbe8937c9396244f4525dba631d4551`, build-hash `e03d970`, 409 entries, `verify-release-zip.sh … 3.20.0` VERIFY OK (42 checks); **Plugin Check 2.1.0 on that ZIP: 0 errors / 17 warnings — exactly the 17 accepted**, at the 3.20.0 audit's lines; the three L1 warnings are gone. Row in `docs/audits/INDEX.md`.
- **CON-182 follow-up (merged #276, shipped in 3.21.0 (2026-11-03); refactor, no behaviour change):** the legacy `Cron` class loses the seven helpers only its removed abandoned-cart passes called (the contact and product field builders, the price and image formatters, the automation router lookup — about 230 lines), their unused imports and the PHPCS exemptions the class no longer needs. `Cron` keeps the `smaily_connect_15_minutes` schedule filter and the unregistered `smaily_sync_subscribers` method. Ships in the next release.
- **Pre-release re-audit after 3.20.0 done (2026-11-02, merged #296; disposition recorded, L4 fixed in the 3.21.0 bump PR #302):** security + code-quality delta audit over `3.20.0..cf48442` (#276–#295; 0 Critical / 0 High / 1 Medium / 6 Low / 12 Info), report `docs/audits/SECURITY_CODE_QUALITY_DELTA_AUDIT_2026-11-02_POST_3.20.0.md` + its row in `docs/audits/INDEX.md`. **Disposition (Erkki, 2026-11-03):** M1 — a customer's login waits on the §7 identity merge, which uses the retrying client (2 × 15 s, Retry-After up to 60 s), and CON-251 makes every consenting login call it — **fixed in #299 (CON-268)** (the merge moves to a background job); L1 — the `wp_posts` index's fallback `ADD INDEX` without `ALGORITHM=INPLACE, LOCK=NONE` may block writes to the posts table during the build — **fixed in #298 (CON-267)** (the index is added only by an online build and never retried after a refusal); the contract-sync blocker (I10) is **resolved by #297** (v1.23.0). L4 — readme at the bump — **fixed in #302 (3.21.0 bump)** (External services: §24 sends the signed-in admin's email, the login merge and its token, the customer scope, the §25 counts; changelog; an upgrade notice naming the customers / orders imports a connected store starts after the update, CON-247; the `= 3.19.0 =` "main Smaily account" line is superseded by CON-218). **Backlog:** L2 (the §24 link check accepts any https host), L3 (the scope count on every Settings load). **Fixed in #296:** L5 (five Plugin Check `UnescapedDBParameter` false positives in `CustomerBackfillJob` / `LegacyOrderDateIndex` suppressed, comment-only), L6 (`docs/DATA_MODEL_GDPR.md` policy template EN + ET and register row now name the login token, copied from the docs site), L7 (an `UnfinishedPrepare` false positive in `OrderBackfillJob::count_orders()`, an alignment, the misplaced `LandingCapture::send_cookie()` docblock and its stale `HttpOnly` reason). Release gate (reference build, version still 3.20.0): ZIP 1 041 543 B, SHA256 `f7e44c00…f5c2`, build-hash `941287f`, VERIFY OK; Plugin Check 2.1.0 on the built ZIP 0 errors / 17 warnings, all accepted at 3.20.0 (22 before L5). `npm run ci:strict` exit 0 (unit 1 587, vitest 483). The `.pot` / `-et.po` are current (0 msgids added or gone; no empty or fuzzy ET entry).
- **CON-207 (merged #277, shipped in 3.21.0 (2026-11-03); 3.19.0 audit L4; schema migration 012):** the drain before migration 012 drops the legacy cart table counted each cart as copied without checking the write, and the migration did not check that the cart tracker table exists — a missing or refusing tracker table lost those carts' reminders for good. The cart tracker now reports whether it stored a row; the drain stops at the first unstored cart, and migration 012 checks first that the tracker table exists. In both cases it drops nothing and is not recorded, so the next update runs it again (a cart copied before the failure is updated in place). Ships in the next release; it touches a migration, so a re-audit is due before that release.
- **CON-206 (merged #279, shipped in 3.21.0 (2026-11-03); 3.19.0 audit L2):** the design-link `return_url` (the engine design page's "Back to your store" link) passed when PHP read it as https on the store's host — but PHP reads `https://evil.example\@shop.example/` as the store's host while a browser goes to `evil.example`, and an address with user info or a port passed too. The check now also leaves out an address with a backslash, a space or a control character, user info, or a port; the store's own https admin address still passes. Ships in the next release.
- **Contract sync v1.18.0 → v1.20.0 (CON-228, merged #281, shipped in 3.21.0 (2026-11-03)):** `docs/RECENGINE_API_CONTRACT.md` is byte-identical to engine `b23e330` (md5 `8193973ce9c53f8316f57b47c32293d1`; `bin/check-contract-staleness.sh` green against engine main). Changes: **v1.19.0** new **§24** `POST /api/v1/console/entry` — the shop backend sends the API key + the signed-in admin's email and gets a one-time 5-minute console link (endpoints-map key `console_entry` only while the engine switch is on; until then `404`, not live). **v1.19.1** §8: the engine keeps orders 60 months from the order date (`data_retention_policy.orders` / `data_retention_purpose.orders`). **v1.20.0** the history import in two parts: §1 exchange and §2 ping return `config.history` (`start_months` 18, `horizon_months` 60, `order` `newest_first`), §1 key `ingest_history_progress`; §4 sends only the customers the plugin's own contact sync puts into Smaily plus every customer with an order inside 60 months; §5 an order older than 60 months gets 200, is not stored, and is listed in the new `skipped` / `skipped_orders[]` (invariant `processed + deduplicated + skipped + errors == total`); new **§25** `POST /api/v1/ingest/history/progress` (`started` → `start_part_complete` → `complete`); rate-limit rows for `/api/v1/ingest/history`, `/api/v1/console/entry`, `/api/console-entry/...`; §22 Embedding is live. **Code:** the shared D6 invariant (`AbstractD6Flusher`) counts `skipped`, so an order backfill that reaches an order older than 60 months no longer logs a false "invariant violation" (the row is marked sent, as before — the contract says do not retry it); unit-pinned in `OrderFlusherTest`. **Mock:** the exchange returns `ingest_history_progress` and `config.history`, the ping returns `config.history`, and orders older than 60 months come back in `skipped_orders[]` (`RecEngineOrdersTest`). Integration covered by CI's two legs, not run locally; not live-walked. **Follow-ups (all optional for the engine — a plugin that does none keeps working):** §24 "Open Campaign Intelligence" button (built: CON-228, #286); v1.20 history import (newest first, start part first, no order older than 60 months — built: CON-245, #283; §4 customer scope — built: CON-246, #287; §25 progress calls — built: CON-248, #290); the docs-site privacy template still says purchase history is kept while the store uses the service — now 60 months (legal text, EN+ET, needs Erkki's decision and Estonian proofread).
- **Contract sync v1.20.0 → v1.21.0 (merged #291, shipped in 3.21.0 (2026-11-03)):** `docs/RECENGINE_API_CONTRACT.md` is byte-identical to engine `63d5b84` (md5 `b22f383bd5c5c627598432ac1fb3e912`; `bin/check-contract-staleness.sh` green against engine main). **v1.21.0** (2026-11-02, INT-171) lets one engine store serve several websites of one platform installation (Magento). Changes: glossary — website code; **§1** optional `store_config.customer_account_scope` (`global` | `website`, absent = `global`, an unknown value is stored as absent); **§25** the same `store_config`, optional, on `started` only; **§3** optional `websites` (`{code: {product_url}}`, absent or `null` = sold on every website, `{}` = on none; omission clears it, "send the whole row" names it); **§3c** the manifest covers every website, no field change; **§4** optional `website`, one row per account; **§5** optional `website`; **§15** optional request `website`, and the plugin's cache key adds the website (empty when none). No new endpoint, no endpoints-map key, no required field, no enum change, nothing removed. **Follow-through: no plugin code or mock change.** A WordPress site is one website: one WooCommerce store, one account per email (= `global`), one connection per site (a multisite subsite keeps its own `smly_rec_*` options). The plugin sends none of the new fields, which the contract defines as the single-website case: §1/§25 without `store_config` = `global`; §3 rows without `websites` = sold on every website, and since we never send the field the "omission clears it" rule changes nothing; §4/§5 rows without `website` write `external_id` and `language` as before 1.21.0; §15 without `website` matches `customer_external_id` as before, and our cache key (tenant + md5 of type|id) equals the new key with an empty website. The mock needs no change: nothing the plugin sends carries the new fields. **Pinned:** `SetupExchangeTest::test_the_exchange_sends_only_the_token_and_the_plugin_info` (the §1 body is `setup_token` + `plugin_info`, no `store_config`); the §15 body was already pinned exactly (`ClientCustomerRecommendationsTest`). **User-visible change: none.** Not live-walked (nothing on the wire changed).
- **Contract sync v1.21.0 → v1.22.0 (merged #293, shipped in 3.21.0 (2026-11-03)):** `docs/RECENGINE_API_CONTRACT.md` is byte-identical to engine `d5cd2a6` (md5 `5df077dccdf95fda973fefe855059af1`; `bin/check-contract-staleness.sh` green against engine main). **v1.22.0** (2026-11-02, INT-194) lets the store create a visitor token at login. Changes: glossary — a `vs_` token is also created at login (§7), same format; **§5** a token lives 14 months from its last activity, and an identity merge that carries it counts as activity; **§7** `smaily_visitor_token` may carry a `vs_` token the store created at checkout or at this login, and the engine matches `customer_email` without regard to letter case; new block "Store-created token at login": only for a shopper with marketing consent, server-set cookie, keep an existing cookie, call the merge at each login; the engine creates an unknown `vs_` token for the merge's customer, renews a token of the same customer to 14 months from receipt, never moves a token of another customer, creates nothing for an unknown `vt_` or a malformed `vs_`, and `visitor_tokens_bound` is `1` when the token is bound after the call; **§15** a token's lifetime counts from its latest order or merge. No request or response shape change, no new endpoint, no endpoints-map key, no required field, no enum change, nothing removed; §2 (rate limits) and §25 are unchanged, and no import pace is named. **Follow-through: no plugin code or mock change.** `IdentityHookHandler::on_login()` already sends the cookie's token on `smaily_visitor_token`, a `vs_` one only with `MarketingConsent::given()` (PRO-3860) — what §7 now requires — and lowercases the email. It does not create a `vs_` token at login; the contract makes that step optional ("a plugin that does none of this keeps working unchanged"), and it is new consent-relevant behaviour, so it is left to a Story for Erkki (CON-251, bullet below). The mock already accepts any token on the merge, records token → email and answers `visitor_tokens_bound: 1`. **User-visible change: none.** Not live-walked (nothing on the wire changed).
- **CON-251 (merged #295, shipped in 3.21.0 (2026-11-03); DECISIONS "CON-251"; contract v1.22.0 §7; Erkki 2026-11-02: keep the token after logout):** a customer who only ever logged in had no visitor token, so after logout the Recommendations block could not recognise the browser. At `wp_login`, `IdentityHookHandler::on_login()` now creates a store `vs_` token through `LandingCapture::issue_visitor_token()` (server `Set-Cookie`, the engine config's cookie name and lifetime) when the browser has no token in either shape, the shopper gave a marketing yes (`MarketingConsent::given()`, fail-closed), the request is not cron / WP-CLI, sending is allowed and the profiling gate passes, and sends it in the §7 merge. Every login that carries a token calls the merge once (the engine renews the token's 14 months): the already-merged anon session is left out of the body instead of skipping the call. Without consent nothing is created and no `vs_` is sent; a `vt_` token keeps today's rules. Logout leaves the cookie (shared-browser trade-off in DECISIONS). With consent, a login that carries an existing `vs_` or `vt_` token also writes the cookie again with the same value and a fresh engine-config lifetime (`LandingCapture::renew_visitor_token()`; Erkki 2026-11-02); without consent nothing is renewed. The mock now binds a merged token like §7 (`visitor_token_bindings`, renewals counted, `merge_count`, `visitor_tokens_bound` 0 for an unbindable value) and answers a §15 request by a bound token with that customer's slots. Proven by `IdentityHookHandlerTest` (unit) and `RecEngineLoginVisitorTokenTest` (integration: login → merge → logged-out recommendations by the token; no consent → nothing). Docs site (EN + ET, privacy and consent sections, the privacy-policy template) updated — the Estonian text was approved with no corrections on 2026-11-03; no new `__()` strings. Magento parity: the extension creates no token at login yet. **It touches consent and a stored identifier, so it falls under the pre-release re-audit.**
- **Contract sync v1.22.0 → v1.23.0 (merged #297, shipped in 3.21.0 (2026-11-03)):** `docs/RECENGINE_API_CONTRACT.md` is byte-identical to engine `a35a94d` (md5 `0f1c090d6c1a3e7effb995ddfb33d949`; `bin/check-contract-staleness.sh` green against engine main, whose head `ca023f0` does not touch the contract). **v1.23.0** (2026-11-02, INT-195) closes the gap where a consenting shopper's store token never bound: a customer who logs in with marketing consent, is not in the contact sync and never bought was outside the §4 scope, so the §7 merge answered `404 customer_not_found`. Changes: **§4** a third group of customers to send — every customer who logs in and has given marketing consent in the store (at that login or earlier, not withdrawn), sent at that login before the merge; groups (a) and (b) are unchanged; **§7** "Retry after 404": a merge that answers `404 customer_not_found` may be retried once, only after §4 has answered `200` for that customer; the "Store-created token at login" block adds "send the customer first"; **§25** sender rule 4 says a group (c) customer is sent at the login, not in the history import. No request or response shape change, no new endpoint, no endpoints-map key, no required field, no enum change, nothing removed; §2 (rate limits), §3, §5, §24 and the §25 shapes are unchanged, and no import pace is named, so the 5 requests a second of CON-236 stands. **Follow-through: no plugin code or mock change.** The contract makes both new steps optional ("a plugin that does none of this keeps working unchanged"). Today `IdentityHookHandler::on_login()` calls the merge without sending the customer first and logs a `404` without a retry, and `CustomerScope` holds groups (a) and (b) only; the history import already leaves group (c) out, as rule 4 asks. Sending a consenting login's customer widens what reaches the engine on a consent signal, and the login merge is about to change for an audit finding, so the step is left to a Story for Erkki. The mock already answers `404 customer_not_found` for a customer it has not ingested and finds one it has, so a later retry needs no mock change. **User-visible change: none.** Not live-walked (nothing on the wire changed).
- **Contract sync v1.23.0 → v1.24.0 (merged #300, shipped in 3.21.0 (2026-11-03)):** `docs/RECENGINE_API_CONTRACT.md` is byte-identical to engine `0b2f429` (md5 `034055b57353f4d8537af4b8a2583d22`; `bin/check-contract-staleness.sh` green against engine main). **v1.24.0** (2026-11-03, INT-193) makes the contract state what the engine already does, in eight places: every missing, unknown or revoked key answers one `401 unauthorised` (`api_key_revoked` and its `regenerate_url` were never sent and are removed; Authentication, §§17, 19, 20, 22, 24, 25); catalog (§3) and browse (§6) accept 1–1000 items, 100 recommended, and the setup exchange's `config.batch_size_max` is now `100` (§1); `event_id` examples are plain UUIDs (§3–§6); browse `sku` / `category_path` / `search_query` are SHOULD (§6); the engine maps known `raw_attributes` keys into `tags` and every catalog `200` carries `unmapped_attributes` (§3); `merge_ts` is optional (§7); the request timestamps also accept a UTC offset. No request or response shape change, nothing the plugin sends is now refused; §4 and §7's group (c) / "Retry after 404" text are unchanged. **Follow-through: no plugin code change.** The plugin's 401 branches key on the status, not the error code; `event_id` is `wp_generate_uuid4()`; the batch caps (catalog 100, customers 100, orders 50, browse 100) are constants within the route limits, and `config.batch_size_max` is not read; the D6 parser ignores the extra `unmapped_attributes`; `IsoDate` keeps the `Z` form; the merge still sends `merge_ts`. **Mock follow-ups (no behaviour depends on them):** the mock's 401 answers say `api_key_revoked` / `unauthorized`, not `unauthorised`; it requires `merge_ts` and rejects an offset `returned_at`; it sends no `unmapped_attributes`. **User-visible change: none.** Not live-walked (nothing on the wire changed).
- **CON-268 (merged #299, shipped in 3.21.0 (2026-11-03); DECISIONS "CON-268"; contract v1.23.0 §4 group c and §7 "Retry after 404"; 2026-11-02 audit finding M1):** `IdentityHookHandler::on_login()` sent the §7 merge inside the login request through the retrying client (2 × 15 s plus a Retry-After wait of up to 60 s), so a slow engine could hold a customer's login for over a minute. Now the login makes no engine call: it sets or renews the visitor-token cookie as before (CON-251) and queues one Action Scheduler action, `RecEngine\LoginMerge` (hook `smly_rec_login_merge`, group `smaily-rec-login-merge`, added to `Deactivation::AS_GROUPS`), with the user id, token, anon session id, consent and run number — no email. A login with the same values while one waits queues nothing. The action, while `sending_allowed()`, checks the user, the token shape and the full profiling gate, sends the customer with §4 when the login had marketing consent (the customer import's payload builder; `CustomerScope` is not asked — group c), then the merge; a `404 customer_not_found` after a §4 200 is retried once, at once. No answer / 429 / 5xx queues the action again after 60 s, then 300 s (three runs in all); any other 4xx ends it. One attempt of at most 10 s per request. The login's profiling gate is the new `ProfilingConsent::known_opt_out()` (stored state only). The contract sync bullet above said the mock already answered 404 for a customer it had not ingested — it only did for a `notfound@` email; it now plays the live rule behind `set_merge_requires_customer( true )`, records the request order (`request_paths()`), and a `notfound-once@` email answers 404 to its first merge. Proven by `LoginMergeTest` + `IdentityHookHandlerTest` + `ProfilingConsentTest` (unit) and `RecEngineLoginMergeActionTest` (integration: the login makes zero engine requests and sets the cookie; the action sends §4 then §7; one 404 retry; no consent → no §4 and no `vs_` merge; sending stopped → nothing). Not covered: the import cannot list group (c) and the live customer hooks still apply `CustomerScope` (DECISIONS). **User-visible change: none** (a login is faster when the engine is slow); docs site untouched. Integration tests not run locally — CI's legacy + HPOS legs. It changes what reaches the engine on a consent signal, so it falls under the pre-release re-audit.
- **CON-250 (merged #282, follow-up #285, shipped in 3.21.0 (2026-11-03); Magento PR #205 parity; DECISIONS "CON-250"):** behind a full-page cache the storefront scripts wrote the email-click cookies from JavaScript, which Safari keeps 7 days at most (24 h after a tracking link), so the 365-day visitor token was gone by the next visit. Both `sc-landing.js` and `sc-runtime.js` (through `attribution.ts`) now post the checked values to the new public `POST /wp-json/smaily-connect/v1/land` (`REST\LandEndpoint`), which sets the cookies with `Set-Cookie` through `LandingCapture::store()` (the same `resolve()` rules, names, lifetimes, gates); a script writes the cookies itself only when the request fails. Guards: 404 disconnected, `RequestThrottle` 30/min per `REMOTE_ADDR`, 403 + no cookie unless `Sec-Fetch-Site: same-origin`, 400 when nothing has its shape, `Cache-Control: no-store, private` on every answer. Consent rules unchanged (F3-46). Gates: `ci:strict` green, `build:admin` + bundle-scope OK (`sc-landing.js` 1.9 kB minified); the integration tests (`tests/Integration/LandEndpointTest.php`, StorefrontBeacon boot-blob asserts) rely on CI's two legs — the Mac's wp-env mounts the older checkout. Human acceptance: the real-browser Safari lifetime and the real-store end-to-end (email click → later visit sees recommendations). A new public route is a security-sensitive surface: it falls under the re-audit already due before the next release. The docs site's EN+ET pair changed — Estonian proofread before publishing.
- **CON-245 (merged #283, shipped in 3.21.0 (2026-11-03); DECISIONS "CON-245", Magento parity; contract v1.20.0 §1/§2/§5/§25):** the Orders import no longer walks every sale order oldest first. `start()` reads the engine's history window (`RecEngine\HistoryConfig`: the ping's `config.history`, else the setup exchange's stored block, else 18 / 60 months, logged under WP_DEBUG) and fixes it: orders placed after the start are left to the live sync, and the walk goes newest first by order date (HPOS `date_created_gmt`, legacy `post_date_gmt`, then id) — the last 18 months, then older orders down to 60 months back; no older order is read or sent, and the Orders card's total is the sale orders inside the window. The window, the `date|id` position and `start_part_queued_to` (for CON-248's progress report) live as JSON in the existing `cursor_value` — no schema change; the catalog and customer imports keep their id cursor. An import still running under the old id cursor after the update restarts from the newest order. Integration tests (`RecEngineOrderBackfillTest`, mock ping window) were not run locally — CI's legacy + HPOS legs. Docs site EN+ET changed in two places (the Orders tip box and the "fewer orders" FAQ): the Estonian was approved with no corrections on 2026-11-03 and published. Siblings: CON-246 (merged #287), CON-247 (merged #288), CON-248 (PR #290), CON-236 (not built).
- **CON-218 (merged #284, shipped in 3.21.0 (2026-11-03); contract v1.18.0 §23; DECISIONS "CON-218", supersedes the account half of the CON-173 interim rule and the 3.19.0 audit M1/L3 restriction; the default-language half stays — Erkki, 2026-10-29):** each §23 read keeps a pushed `smaily_workflow_id` together with the Smaily account the engine names for it (`smaily_subdomain`; `smly_rec_email_workflows` now holds `{workflow_id, subdomain}` per email key), for plugin AND transactional items (`sent_through` `workflow` or `transactional`). An id with no account, or with a value that is not a §23 subdomain, is not kept; an entry stored by an earlier version (a bare number) reads as "no account". `Multilingual\Router::resolve_workflow()` takes the pushed id only when the mapped row's account (`Credentials::get( account_key )->subdomain`, compared trimmed and case-insensitive) is the named account AND the mapped row is the store's default language (`Router::is_default_language()`, the interim rule's detector check) — the follow-up and both confirmations on the transactional account included; any other account, another language (a Mode B language on the named account, a Mode A account of another language), or no named account keeps the mapped workflow. Why the language stays: a pushed design may be written in one language; open pending INT-146. The interim `default`-account condition (`Router::takes_pushed_workflow()`) is gone. **No behaviour change today:** the engine serves null ids and no `smaily_subdomain`. Mock: §23 items carry `smaily_subdomain: null` (a test patches it). Pinned in `EmailDesignWorkflowsTest`, `RouterTest`, `EmailDesignsEndpointTest` and `EmailDesignsTest` (integration — the six emails, another account, no named account, Mode A, Mode B, the transactional gate, a first-order send reaching Smaily); integration covered by CI's two legs, not run locally; not live-walked (the engine does not push). Docs site: the "Edit an email's design" pushed-workflow paragraph (EN+ET) states the rule (the named account, the store's default language) — Estonian approved with no corrections on 2026-11-03.
- **CON-228 (merged #286, shipped in 3.21.0 (2026-11-03); contract v1.19.0 §24; DECISIONS "CON-228"):** the Settings engine connection card (Settings only, not the wizard) has an "Open Campaign Intelligence" button while `is_connected()`. The click opens a blank tab at once (`opener = null`), then `POST /rec-engine/console-entry` (`REST\ConsoleEntryEndpoint`: signed-in user + `wp_rest` nonce checked in the route + `manage_options`, POST only, engine call only when `sending_allowed()`) calls §24 through the new `Client::console_entry()` (map key `console_entry`, fallback `Client::PATH_CONSOLE_ENTRY`; single-attempt mode, one engine call per click) with the CURRENT WP user's own email, and the tab goes to the one-time link; on a failure the tab closes and the card shows the message. The link and the email are never stored, logged or cached (no option/transient/queue row/F3-44 exchange; `Cache-Control: no-store, private` on every answer). Engine 404 (today: §24 is switched off) → the button goes away for the page view and the console address (stored engine origin + `/login`) is shown; 401 → the reconnect path (Disconnect, new setup link); 403 `tenant_inactive` → "no longer active" (still recorded centrally by `Client`); 429 → "try again in N seconds" from the engine's `Retry-After` (new `ApiException::retry_after()`). Mock: §24 route (auth, email check, `console_entry_status` switch for 404/401/403/429, every call recorded); the setup exchange still leaves the `console_entry` map key out. Pinned by `ClientConsoleEntryTest`, `ConsoleEntryEndpointTest` (unit), `ConsoleEntryTest` (integration — capability, nonce, GET, each status, no storage; CI's two legs, not run locally) and `OpenConsoleButton.test.tsx`. New `.po` strings (9) and the docs site EN+ET (the Campaign Intelligence tab) — Estonian approved with no corrections on 2026-11-03. Not live-walked: the engine has §24 off. New admin REST route = security-sensitive surface: falls under the re-audit already due before the next release.
- **CON-246 (merged #287, shipped in 3.21.0 (2026-11-03); DECISIONS "CON-246", supersedes F3-20; contract v1.20.0 §4; Erkki 2026-10-29: the scope applies to the import and the live sync, Magento `EngineCustomerScope` parity):** only customers in scope reach Campaign Intelligence. `RecEngine\CustomerScope` is the one rule: a registered user is in scope when the plugin's own contact sync puts them into Smaily (`ContactAudience::should_sync_user()` — mode and the "Sync contacts" switch included; the checkout-only mode syncs no accounts) OR they have a sale order (F3-42 denylist) placed inside the history horizon (`HistoryConfig::stored()`: the setup exchange's stored `config.history`, else 60 months — no ping). The Customers import applies it in its page query and count (a semi-join against the active order table: HPOS `wc_orders.customer_id`, legacy `_customer_user` postmeta; `ContactAudience::user_id_sql()` is the SQL twin), and the Customers panel's "N customers to import" is that count (`storeTotals.engineCustomers`; `storeTotals.customers` stays the WordPress user total of the contact step). The live customer sync checks the same rule per user before it queues; a `user_newsletter` meta write is a new trigger, so a sign-up opt-in queues the account. An order of a registered buyer queues that buyer's `customer.upsert` once per order (order meta `_smly_rec_buyer_queued`; none when a pending customer row already waits, for a guest, or out of scope). An admin account with no order and no subscription is never sent. Customers already sent are not deleted from the engine (out of scope). No schema change. Unit: `CustomerScopeTest`, `CustomerHookHandlerTest`, `OrderHookHandlerBuyerTest`, `ContactAudienceTest`, `HistoryConfigTest`; integration (`RecEngineCustomerBackfillTest`, `RecEngineCustomersTest`, `RecEngineOrderBuyerCustomerTest`) not run locally — CI's legacy + HPOS legs. Docs site EN+ET: the import section's new "Which customers are sent" tip and the privacy list's Campaign Intelligence line — the Estonian was approved with no corrections on 2026-11-03 and published. Siblings: CON-247 (merged #288), CON-248 (PR #290).
- **CON-247 (merged #288, shipped in 3.21.0 (2026-11-03); DECISIONS "CON-247", supersedes PRO-3743's "customers and orders start only by hand"; Erkki 2026-10-29: follow the Magento extension's `ImportsOnConnect`):** a successful setup exchange starts the products import as before (held back 3 min, Hold back) and stores the sequence `products, customers, orders` (`RecEngine\Backfill\ImportsOnConnect`, option `smly_rec_import_sequence`); each import starts when the one before it has ended — moved on by the backfill tick when an import ends and by the single AS action `smly_rec_import_sequence_check` (group `smaily-connect`, every 15 min while a sequence waits) that catches a stalled part. Completed, failed or stalled → the next part starts (Magento parity); a cancel (Hold back, a card's Cancel) ends the sequence; a part already running is waited for; Import now runs that import only; disconnect deletes the sequence; nothing moves while `sending_allowed()` is false. A store connected before this release starts the sequence once after the update (`start_after_update()`, marker `smly_rec_import_sequence_update_checked`): only when sending is allowed, from the first part that never completed; a part the merchant cancelled is left untouched, and a held-back catalog import starts nothing at all (Erkki 2026-11-02, "Respect Hold back"); a failed or stalled part runs again. Settings (the hold-back notice and the "Import existing data" card) and the docs site (EN + ET) say the imports start by themselves; 5 Estonian strings replaced in `-et.po` + `.pot`, approved with no corrections on 2026-11-03 with the docs-site pairs. **Release-notes line for the next bump:** "Connecting Campaign Intelligence now imports your catalog, then your customers, then your orders by itself, one after another. After this update, a store that is already connected and never finished its customers or orders import starts them once by itself — its history is sent to Campaign Intelligence without a click. An import you held back or cancelled stays stopped." Unit `ImportsOnConnectTest` (+ BackfillEndpoint, disconnect, Bootstrap registration); integration `RecEngineImportsOnConnectTest` (order, Hold back + Import now single, after-update once, refused) on CI's two legs.
- **CON-248 (merged #290, shipped in 3.21.0 (2026-11-03); DECISIONS "CON-248"; contract v1.20.0 §5/§25; Erkki 2026-10-29: the accepted counts in a new column, as the Magento extension does — the schema migration is approved):** **schema migration 013** (`migrations/013-add-backfill-sent-count.sql`, schema version **13**) adds `smly_plus_backfill_job.sent_count INT UNSIGNED DEFAULT NULL` — the rows of an import run the engine accepted; `start()` sets it to 0, NULL is a run from before the column (the report then uses `processed_count`). Every row an import queues carries its run's mark in the payload (`{import, run}`, `Backfill\ImportRows`); the D6 flushers add each accepted marked row to its run — not a D6 `errors[]` row, not a §5 `skipped_orders[]` order, not a terminal skip — whichever flush sends it, so a retried row counts when it goes through. `Backfill\HistoryProgress` (option `smly_rec_history_import`, AS hook `smly_rec_history_progress`, new group `smaily-rec-history-progress` in `Deactivation::AS_GROUPS`) reports §25 through `Client::history_progress()` (map key `ingest_history_progress`, fallback path; single attempt, 3 s): `started` (before the catalog; a connection's first report waits for the hold-back window), `start_part_complete` (the start part's order rows and the latest catalog and customers imports delivered), `complete` (the orders import completed, none of its rows waiting); a phase change at once, the counts at most every 5 minutes, a failed report retried 5 minutes later, never stopping or slowing the import; gated on `sending_allowed()`; nothing sent for a held-back or cancelled import. Import ids: one per connection sequence (CON-247), a new one on the Orders card's Import now; Products/Customers Import now start none. Body: catalogue / customers / orders `sent` = accepted rows, `expected` = the in-scope customers and the window's sale orders (catalogue `expected` null: its total counts parent products, the engine gets one row per variation), `orders.oldest_sent_at`, `buyers.expected` = distinct billing emails of completed/processing orders in the window, `horizon_start`. The Orders card shows one bar for the part being sent ("Sending the orders of the last 18 months first…", then "The last 18 months are in: … back to 60 months, follow in the background…"); every Campaign Intelligence card's synced number now reads `sent_count`. Mock: the §25 route validates the body, records every call, keeps the phase per import (stale) and plays a failure (`history_progress_status`). Unit: `HistoryProgressTest`, `ImportsOnConnectTest`, `AbstractBackfillJobTest`, `OrderFlusherTest`, `ClientHistoryProgressTest`, `BackfillEndpointTest`, `BackfillPanel.test.tsx`; integration (`RecEngineHistoryProgressTest` — phases in order with the accepted counts, a failed report retried while the import finishes, Import now = a new import, D6-rejected and horizon-skipped rows not counted; `SchemaMigrationTest` — the column) not run locally — CI's legacy + HPOS legs. 2 new `.po` strings (`-et.po` + `.pot`) and the docs site EN+ET ("Reading the progress") — the Estonian was approved with no corrections on 2026-11-03 and published. Not live-walked. A new engine call + custom-table SQL + a schema migration: falls under the re-audit already due before the next release.
- **CON-255 (merged #289, shipped in 3.21.0 (2026-11-03); DECISIONS "CON-255"; Erkki 2026-11-02: turning an automation off keeps its workflows and discount setting):** every automation card — welcome, first order, abandoned cart, the three transactional cards and each Campaign Intelligence engine card — shows only its title, description and switch while it is off (the workflow table used to be only dimmed, the engine card stayed clickable, and the discount block sat above the workflow, ungated). Switched on, a card shows the workflow (per language or one), "Edit design", the automation's own settings, and the discount code block last (`AutomationSection` `extras` / `discount`). Hidden values are kept, not cleared: they live in the reducer state and both saves are built from it. `DiscountCodeSetting` renders nothing while its automation is off, and `AutomationDiscount::issue()` makes no code for an automation that is off (`HookHandler::automation_enabled()`, `Options::abandoned_cart_status()`). An engine card with a field to fix stays open. No new strings, no schema change. Unit: vitest (the five component suites + `Step3WooCommerce.cardDisclosure.test.tsx`), `AutomationDiscountTest`; integration (`AutomationDiscountCodeTest`, `AutomationDiscountPrivacyTest` now switches the automations on) not run locally — CI's legacy + HPOS legs. Docs site EN+ET: the new "A card opens when you switch it on" note, the discount and "Edit design" wording — the Estonian was approved with no corrections on 2026-11-03 and published.
- **CON-236 (merged #292, shipped in 3.21.0 (2026-11-03); DECISIONS "CON-236"; Erkki 2026-10-29: 5 requests a second, 40 s budget, 2,000-row backlog guard, stop on 429 and honour the engine's wait; Magento CON-232 parity):** a Products/Customers/Orders import no longer sends one batch a tick with 30 s between ticks (about two requests a minute; 80,000 orders took 13+ hours). Each tick is one run (`AbstractBackfillJob::process_run()`): batch after batch at `Backfill\ImportPace::REQUESTS_PER_SECOND` = 5 (the one pace setting; the contract names only the 100/s ceiling), until the import ends, the 40 s budget is spent, a request fails as a whole (a 429 schedules the next tick after the body's `retry_after_seconds`, else `Retry-After`, else 60 s, max 1 h; any other failure keeps the 30 s gap), sending is not allowed, or 2,000 rows of the import's kind wait in the queue (the backlog guard). Import requests are one attempt of at most 10 s (`Bootstrap::import_rec_client()`, the imports' own flusher instances); the run raises PHP's time limit to 90 s (worst case 40 + 10 s + the last batch's build). `Client` reads the 429 body's `retry_after_seconds` before the header (in-request wait and `ApiException::retry_after()`); a 429'd row is parked at least that long. A live row of the import's kind goes out in the same run; §25 progress, the CON-247 sequence, Hold back and the stall check are unchanged. **Measured (legacy `wp_posts` walk, throwaway MariaDB 12.3, WP schema):** 50,000 orders 73 ms a page (p95 118), 100,000 orders 105 ms a page (p95 216) — a filesort per page; an index on `(post_type, post_date_gmt, ID)` takes it to ~1–4 ms but is a core-table schema change, **not added — Erkki's call** (since added on connected stores: CON-259, bullet below); `bin/measure-order-walk.php` measures it in wp-env. Docs site: one sentence in "When does data sync?" (EN + ET) — the ET sentence was approved with no corrections on 2026-11-03; no `.po` string changed. Mock: `ingest_throttle` switch (429 with the wait in the body, no header). Ships in the next release.
- **CON-259 (merged #294, shipped in 3.21.0 (2026-11-03); DECISIONS "CON-259"; Erkki approved the schema change of a core WordPress table on 2026-11-02, and decided the same day that only a store connected to Campaign Intelligence gets it):** a store **connected to Campaign Intelligence** (`is_connected()`) with WooCommerce on **legacy** order storage gets ONE index on the posts table, `smaily_connect_order_date` `(post_type, post_date_gmt, ID)` (`DB\LegacyOrderDateIndex`), so the orders import's newest-first page query reads an index range instead of sorting every order in the window (CON-236: 105 ms a page at 100,000 orders → ~1–4 ms). The hourly recurring-jobs check (`register_action_scheduler_jobs()`) and a successful connect (so it lands inside the 3-minute products hold-back, before the orders import — CON-247) schedule one Action Scheduler action (`smly_plus_order_date_index`, group `smaily-connect-order-date-index`, in `Deactivation::AS_GROUPS`); the ALTER runs only there — never in the update or an admin request. `SHOW INDEX` first (ours, or any index led by `post_type, post_date_gmt`, counts as present); `ALGORITHM=INPLACE, LOCK=NONE` only — no plain `ADD INDEX` fallback since CON-267 (bullet below); the session `lock_wait_timeout` is 5 s for the statement. A failure is a debug-log line and the state option `smly_plus_order_date_index` (error with its quoted parts removed), tried again a day later, at most 3 attempts, then never; the import works the same without it. Stores not connected, HPOS stores and stores without WooCommerce get nothing and nothing is recorded, so a later connect gets the index at once and a later switch to legacy storage within the hour; legacy → HPOS and a disconnect keep it. Uninstall drops it (existence-checked), deactivation leaves it. **EXPLAIN** (throwaway `mariadb:lts` 12.3, WP 7.1 `wp_posts` schema, 200–50,000 orders): with the index `key = smaily_connect_order_date`, `range`, no filesort; without it `type_status_date` + filesort — pinned on CI's legacy leg by `tests/Integration/LegacyOrderDateIndexTest.php` (same page before and after). HPOS finding (no change): WooCommerce 10.7's `wc_orders` has `KEY date_created (date_created_gmt)` and the HPOS page query reads it with no filesort. No user-visible change, docs site untouched; the release changelog should say the plugin adds (and on uninstall removes) an index on the posts table for legacy order storage. Integration tests not run locally — CI's legacy + HPOS legs.
- **CON-267 (merged #298, shipped in 3.21.0 (2026-11-03); DECISIONS "CON-259" update 2026-11-02; audit 2026-11-02 L1; Erkki decided 2026-11-02 to drop the fallback):** `DB\LegacyOrderDateIndex` no longer runs a plain `ADD INDEX` when the server refuses `ALGORITHM=INPLACE, LOCK=NONE` (error 1845/1846 or a syntax error) — that build could block writes to `wp_posts`, where a legacy-storage store writes its orders. The index is then not added: the state is `failed` with `permanent: true` and it is never tried again (a server that refuses today refuses tomorrow); any other failure keeps the day-later retry, at most 3 attempts. The import works without the index. No user-visible change, docs site untouched; unit tests only (the integration test never reached the fallback).
- **3.21.0 pre-release audit (merged #301, shipped in 3.21.0 (2026-11-03); docs only):** security + code-quality delta audit of #298 / #299 over `0613c64..c6b8df7` (0 Critical / 0 High / 0 Medium / 1 Low / 5 Info, "3.21.0 may proceed") with Plugin Check against the ZIP of a `release.yml` dry run (0 errors / the 17 accepted warnings) and `bin/verify-release-zip.sh` OK; report `docs/audits/SECURITY_CODE_QUALITY_DELTA_AUDIT_2026-11-03_PRE_3.21.0.md` + its row in `docs/audits/INDEX.md`. **Disposition:** L1 (the personal-data eraser did not cancel a waiting `smly_rec_login_merge` action) fixed in #303 (CON-275); Info accepted.
- **CON-275 (merged #303, shipped in 3.21.0 (2026-11-03); the pre-3.21.0 audit L1; DECISIONS "CON-275"):** a login's background job (CON-268) could run after the personal-data eraser's §9 engine delete — an erasure keeps the WordPress user — and put the erased customer back in the engine with the visitor token bound to them. The eraser now cancels every waiting `smly_rec_login_merge` action of the user with that address (any token, any run number) before the §9 delete, in the same step as the PRO-3906 queue drop; a job for a deleted user still sends nothing. Unit (`GdprHandlerTest`, `LoginMergeTest`) + integration (`RecEngineLoginMergeActionTest`) on CI's two legs. `readme.txt` 3.21.0 changelog has a Privacy line for it (added in #302).
- **3.21.0 — LIVE on wordpress.org (2026-11-03).** `./release.sh -u sendsmaily` ran from the separate clone `~/smaily-release`: SVN revision r3781731, `tags/3.21.0` present, trunk Stable tag 3.21.0; the wordpress.org plugin API (1.2) returns version 3.21.0, active installs 2000. Released on GitHub the same day: PR #302 merged as main `fa61174`; [release 3.21.0](https://github.com/sendsmaily/smaily-wordpress-plugin/releases/tag/3.21.0) on tag `3.21.0` (target main); release.yml run 41629802246 green; CI asset `smaily-connect.zip` 1 047 234 B, a local `verify-release-zip.sh … 3.21.0` → VERIFY OK. **Estonian:** every Estonian text changed since 3.20.0 (the docs-site pairs and the `-et.po` strings) was approved with no corrections, so the docs-site FTPS publish followed: live `https://smaily.com/connect-woo/` md5 `6e284ebace3285270c95e48fd05155ba` equals `docs/site/index.html` on main. Release gate CON-278 and docs publish CON-280 are Done. It carries everything merged after the 3.20.0 tag: #276–#303. Bump details (PR #302, branch `chore/release-3.21.0`; main `0976715` (#301, #303) merged in before the merge): version 3.20.0 → 3.21.0 in the nine files (12 spots incl. the `.pot` `Project-Id-Version`). `readme.txt` (2026-11-02 audit L4, now fixed): the Campaign Intelligence description says connecting imports the existing products, customers and orders one after another; External services — the customer-records line names the §4 scope (contact-sync audience, a sale order inside the history window, a customer who logs in with marketing consent), new lines for the login (from a background job: email, store user ID, the visitor cookie value and browsing session ID; a profiling opt-out left out; the `vs_` cookie set at a consenting login, 365 days by default, kept after logout, renewed at each consenting login), the §25 progress (phase, dates, counts, no customer details) and §24 (the signed-in admin's email for the one-time console link); a `= 3.21.0 =` changelog entry (CON-247 sequence + the after-update start, CON-228, CON-236 + CON-245, CON-248, CON-259/CON-267, CON-246, CON-251 + CON-268, CON-250, CON-255, a "Changed:" line superseding the 3.19.0 "main Smaily account" rule per CON-218, CON-207, CON-206, CON-275's Privacy line, contract v1.24.0) and upgrade notice (a connected store starts the imports it never finished — products, customers, orders — once after the update unless held back; on legacy order storage one posts-table index in the background, only where it builds online); the 3.18.0 changelog entry and upgrade notice dropped (Changelog 4 933 / 5 000 characters). Docs site (EN + ET): the "Which customers are sent" note adds the customer sent at a consenting login (CON-268), and Step 4 gets a paragraph on the legacy-storage posts-table index (CON-259/CON-267) — both Estonian texts were approved with no corrections on 2026-11-03 with the rest of the delta's ET texts. The audit report's L4 disposition and its `docs/audits/INDEX.md` row say fixed in #302. `npm run ci:strict` exit 0.
- **CON-282 (Urgent; merged #305 as main `79d3802` — shipped in 3.21.1 (2026-11-04); DECISIONS "CON-282 — The history imports wait for the schema they write…" and "CON-282 — one-time re-run in 3.21.1"; LESSONS 2.31):** 3.21.0 ran on stores whose schema lacked migration 013 (`sent_count`) — after a background auto-update the upgrade waited for a wp-admin visit, and on stores whose migration 012 could not finish 013 never ran. Every query naming the column failed silently: the import start left the row as it was, the state read looked like "never ran", the after-update start was spent and the sequence forgotten, and a stray tick re-sent one page to the engine every 30 s (a live pet store). Fix: (1) a batch walks only a `running` row and ends the run when its cursor write matches no row; (2) `AbstractBackfillJob::start()` returns 0 on a failed write (no tick scheduled by `ImportsOnConnect`, `CatalogImportOnConnect` or `/backfill/start`, which answers 500 `start_failed` with a new ET-translated message), `read_state()` returns false on a database error, and `ImportsOnConnect` / `HistoryProgress` wait on it; (3) `Migrator::REQUIRED_VERSION` (13) + `Migrator::schema_ready()` gate the import tick, the sequence check and the progress check, `Bootstrap::maybe_run_upgrade` also runs on `action_scheduler_before_process_queue`, and migration 012 answers `Migrator::DEFERRED` (later migrations run, 012 is retried on every update, `smly_plus_schema_deferred`); (4) `ImportsOnConnect::rerun_once()` starts the whole sequence once more on a connected store 3.21.0 ran on whose history import never completed (no `completed` orders run with a `sent_count`), never beside a running import and never over a cancel (`smly_rec_import_sequence_rerun_checked`). Tests: unit (`AbstractBackfillJobTest`, `ImportsOnConnectTest`, `HistoryProgressTest`, `MigratorTest`, `BackfillEndpointTest`) and integration (`RecEngineSchemaGateTest`, `RetiredTablesMigrationTest` updated) — the integration suite ran in CI only (the Mac's wp-env mounts another checkout). Docs site EN + ET: the after-update paragraph names the one-time re-run. Estonian proofread approved 2026-11-04: the new `.po` string unchanged, the docs-site re-run sentence reworded (EN + ET) in the bump #307. Follow-ups are listed on CON-282; **CON-282 stays open in Linear until the engine confirms both affected stores reach `complete`.**
- **3.21.1 pre-release audit (2026-11-04; merged #306 as main `fb1dcd1`, shipped in 3.21.1 (2026-11-04); docs only):** security + code-quality delta audit of #305 over `3.21.0..79d3802` — **0 Critical / 0 High / 0 Medium / 2 Low / 6 Info, "3.21.1 may proceed"**; report `docs/audits/SECURITY_CODE_QUALITY_DELTA_AUDIT_2026-11-04_PRE_3.21.1.md` + its row in `docs/audits/INDEX.md`. L1 and L2 → Linear CON-291. L1: an exception from `Activation::run()` on the new Action Scheduler path ends the site's whole queue run until the upgrade succeeds (backlog: catch `Throwable` there). L2: `schema_ready()` trusts the recorded version, so a `dbDelta()` that cannot add `sent_count` leaves the checks waiting forever, nothing sent (backlog). Info: I4 (`rerun_once()` does not re-read its marker inside the lock) and I5 (a failed products start on connect skips the catalog part) → Linear CON-292, fixed in #313 after 3.21.1; I1–I3 and I6 accepted — I3 is a wording note on the re-run's reach for the Estonian proofread. **Plugin Check was not run for 3.21.1** (the Mac's wp-env mounts another checkout and its dev site is connected to a real tenant); Erkki accepted that — 3.21.0 was PCP-clean and the delta is small.
- **3.21.1 — LIVE on wordpress.org (2026-11-04).** `./release.sh -u sendsmaily` ran from the separate clone `~/smaily-release`: SVN revision r3784676, `tags/3.21.1` present, trunk Stable tag 3.21.1; the wordpress.org plugin API (1.2) returns version 3.21.1, active installs 2000, last_updated 2026-11-04 7:52pm GMT. Released on GitHub the same day: PR #307 merged as main `65fc009`; [release 3.21.1](https://github.com/sendsmaily/smaily-wordpress-plugin/releases/tag/3.21.1) on tag `3.21.1` (target main); release.yml run 41879884671 green; CI asset `smaily-connect.zip` 1 050 200 B, `verify-release-zip.sh` (run from the repo root on the downloaded asset) → VERIFY OK. Plugin Check not run — accepted by Erkki (audit bullet above). **Estonian:** approved 2026-11-04 — the `.po` string "Importi ei õnnestunud käivitada. Proovi mõne minuti pärast uuesti." unchanged; the docs-site 3.21.1 re-run sentence reworded (EN + ET) and the `readme.txt` 3.21.1 changelog and upgrade notice aligned to "whose order history has not been sent in full with 3.21". The docs-site FTPS publish followed from main `65fc009`: live `https://smaily.com/connect-woo/` md5 `ff8cad2ad64ab5f89a0f5a2eed8a882c` equals `docs/site/index.html` at `65fc009`. Main has moved since (#308, #309, #310, #312 change `docs/site/index.html`), so the live page is the 3.21.1 text; the next publish waits for the next release's proofread. It carries #305 (CON-282) and the audit #306. Bump details (PR #307, branch `chore/release-3.21.1`): version 3.21.0 → 3.21.1 in the nine files (12 spots: `smaily-connect.php` ×3, `package.json`, `package-lock.json` ×2, `readme.txt` Stable tag, `docs/INSTALL.md`, `tests/Unit/ConstantsTest.php`, `tests/bootstrap.php`, `tests/phpstan-bootstrap.php`, the `.pot` `Project-Id-Version`). `readme.txt`: a `= 3.21.1 =` changelog (the history import that could repeat itself or stop after it started on a background update; the one-time re-run on a connected store that ran 3.21.0; Import now saying an import could not be started) and upgrade notice; the 3.19.0 changelog entry and upgrade notice dropped (Changelog 4 113 / 5 000 characters). The docs-site EN + ET re-run sentences were reworded after the proofread to match the changelog; no `.po` change in the bump. `npm run ci:strict` exit 0.
- **CON-289 (merged #308 as main `ccd33e8` after 3.21.1 — shipped in 3.22.0 (2026-11-13); with the contract sync v1.24.0 → v1.25.0, engine `fe1728a`; contract v1.25.0 §1; DECISIONS "CON-289"):** a setup link whose engine store belongs to another Smaily account is refused: `SetupExchange::exchange()` answers `account_mismatch` when the §1 `smaily_subdomain` (trimmed, lower case) is none of the store's own Smaily accounts (`Credentials::subdomains()`: the default, each Mode A language and the transactional account), so the REST route (`400 smaily_account_mismatch`, a message that names the link's account and says the link is used up) and `bin/exchange-setup-token.php` store nothing and start no import. No account in the answer (null, or an engine before v1.25.0) or no Smaily account in the store: connects as before. Mode A is the difference from Magento's rule (one account per website): a WPML/Polylang store's engine store may hold any of its language accounts. The mock answers `smaily_subdomain: null` unless a test sets one (`set_setup_smaily_subdomain()`). Tests: unit (`SetupExchangeTest`, `CredentialsTest`), integration (`RecEngineSetupExchangeTest`, CI only — the Mac's wp-env mounts another checkout). Docs site EN + ET (`#err-ci`) and two new `.po` strings — Estonian proofread approved (Erkki, 2026-11-04).
- **CON-288 (merged #309 as main `d98c82b` after 3.21.1 — shipped in 3.22.0 (2026-11-13); DECISIONS "CON-288"; port of the Magento CON-257 under CON-231 rule 1; contract v1.18.0 §22 Embedding):** "Edit design" opens the engine's design page in a window over the darkened admin when the site URL is https and on the admin's origin (`EmailDesignsEndpoint::frameable( get_site_url(), admin_url() )`, boot key `designFrameable`); otherwise the CON-173 new tab stays. The window opens at once with a loading state; Esc, Close and a click on the darkened page close it and read §23 again; focus stays inside it; "Open in a new tab" (a fresh link) is always in its header, and a hint points at it after 8 s without a load. The design-link answer adds `engine_origin` (the base URL's origin, never the key); a link (frame or tab) opens only on that origin, and a `message` counts only from it with `type: 'smaily_intelligence_design'` — `saved` reads §23 again, `closed` closes the window. Tests: vitest `EmailDesigns.test.tsx`, PHP unit `EmailDesignsEndpointTest`, integration `EmailDesignsTest` (CI only). Docs site EN + ET (Step 3 + Automations) and three new `.po` strings — Estonian proofread approved (Erkki, 2026-11-04; "Close" is now "Sulge"). Human acceptance (in CON-222): a real https WooCommerce admin against the live engine.
- **CON-277 (merged #310 as main `217ed11` after 3.21.1 — shipped in 3.22.0 (2026-11-13); pre-3.21.0 audit I4; DECISIONS "CON-277"; LESSONS 2.32; Magento CON-233/CON-215 parity):** a debug-log line about a failed remote call no longer carries the remote message, which can name the customer (an engine 404 echoes the address) — debug logs are often shared with support. `ProfilingConsent` logs `http=<status> error=<code>` for a failed engine opt-out / opt-in and the error type, code and `file:line` for a failed Smaily write (`describe()`); `GdprHandler`'s export and erase lines log `http=<status> error=<code>`. Pinned by `ProfilingConsentTest::test_a_failed_opt_out_logs_where_it_failed_but_never_the_remote_message` (its own process — the unit suite does not define `WP_DEBUG`). The Event Log's stored engine message (F3-44 `last_response.message`, D6 `errors[].message`) is unchanged — a design question, listed on CON-277 with the other places found.
- **CON-300 + CON-301 (merged #312 as main `18f7e02` after 3.21.1 — shipped in 3.22.0 (2026-11-13); Estonian texts approved by Erkki 2026-11-04; DECISIONS "CON-301"; LESSONS 2.32 rule 3; CLAUDE.md rule extended from "log" to "stored or shown"; Erkki's decision 2026-11-04; Magento CON-233/CON-215 parity):** a stored or shown error keeps the code and where it failed, never the engine's or Smaily's message text. The public `/relay` answers a refused batch `502 {ok:false, error:<code>}` and per-event refusals as `{index, field}` (CON-300). The Event Log row keeps `{http, outcome, error_code}` and `d6_item_error field=<field>`; the Smaily `ApiException` message is plugin-built only (Smaily's body code, a transport error's WP_Error code) and the recorded Smaily reply drops `message`, so the Smaily queues, the contact import's reason and the Elementor form inherit it; a Throwable on a cart / transactional send, the contact reconcile and the nightly manifest log type + `file:line`; the admin ping / automations / email-design proxies answer the code (ping: "The connection check failed (error code: %s)." + ET). Docs site EN+ET updated (Event Log Details, Last error, import reason). Rows stored earlier keep their text until the janitor prunes them. Nothing sent to the engine or Smaily changes.
- **CON-285 / CON-292 + part of CON-284 (merged #313 as main `234a726` after 3.21.1 — shipped in 3.22.0 (2026-11-13); DECISIONS "CON-285"):** "Import now" no longer adds a second tick chain — it replaces a waiting tick with one that runs now and adds none beside a running one; the sequence check and the §25 progress check re-arm only when no copy is PENDING (`AbstractBackfillJob::action_pending()`; `as_next_scheduled_action()` answers `true` for the running copy); a progress check that throws comes back 300 s later; the CON-282 re-run reads its marker again inside the lock (audit I4); a catalog import the connect could not start is started by the next check, not skipped (`smly_rec_import_sequence_start_due`, audit I5). **CON-284's other half — in progress:** a cancelled / failed / stalled orders import has no §25 phase. Erkki decided 2026-11-04 that the engine adds a §25 way to report a stopped import (asked in Linear INT-225); until then the plugin sends one last report with the phase reached and its final counts.
- **CON-284 (merged #315 as main `0782d5b` after 3.21.1 — shipped in 3.22.0 (2026-11-13); an interim: CON-284 stays open in Linear, blocked by the engine ask INT-225; DECISIONS "CON-284"; Erkki's decision 2026-11-04; completed by #319, the `stop_reason` bullet below, and CON-284 closed 2026-11-13):** an orders import of a history import that ends cancelled, failed or stalled gets ONE final §25 report with the phase it reached (`started` when it stopped inside the start part, else `start_part_complete`; never `complete`) and its final counts — sent once no order row queued before the stop still waits, a failed one retried after 300 s — and then the progress check ends and unschedules itself. §25 has no "stopped" state; the engine is asked for one (INT-225). Closes the "Open" item of the CON-285 bullet above.
- **CON-302 (merged #311 as main `cb7e3ce` after 3.21.1 — shipped in 3.22.0 (2026-11-13); Magento parity; DECISIONS "CON-302"):** (1) CI runs the integration suite on a third leg, the oldest supported stack — WordPress 6.6.11, WooCommerce 6.9.4, PHP 8.0, legacy order storage (`.wp-env.override.json` written by the job; Polylang 3.8.11). A raised floor in the plugin header moves these pins. Its first run found two tests written against newer WooCommerce APIs (`AutomationDiscountCodeTest`: a draft coupon fixture, the allowed-email check) — both now hold on 6.9, no test skipped. (2) The bottom of Settings names the installed version, "Smaily Connect <version>" (`SMAILY_CONNECT_VERSION` in the boot payload's `version`; vitest `Settings.version.test.tsx`; one new `.po` string, docs site EN + ET under "Finding your way around"). (3) The personal-data exporter and eraser also take the orders of the customer account with the address, found by user id, so an account order placed under an older address loses its visitor token, session id and rec markers too (DECISIONS "CON-302 — The personal-data eraser also clears the account's orders"; unit `GdprHandlerTest`, integration `RecEngineGdprTest` on CI's legacy + HPOS legs; docs site EN + ET under "Deletion & GDPR"). (4) Docs site EN + ET "Before you start" names the three public store routes a security plugin, firewall or CDN rule must let through (`POST …/land`, `POST …/relay`, `GET …/recommendations` under `/wp-json/smaily-connect/v1/`) — the Campaign Intelligence section already named them (CON-250). (5) A record whose payload cannot be built fails alone instead of stopping its batch: `AbstractD6Flusher::flush()` marks that queue row failed (`<Class> at file:line`, `{outcome: "not_built"}`) and sends the rest, so the import goes on and the live flush of that event type is never blocked by it; the contact import skips such a contact and lists it like a refused one (DECISIONS "CON-302 — A record that cannot be built fails alone"; unit `CustomerFlusherTest`, `BackfillJobTest`, integration `RecEngineCustomerBackfillTest`; docs site EN + ET, Contacts import + Event Log). An error in the catalog import's own product load still fails the import (PRO-3890). Estonian texts of (1)–(5) approved by Erkki (2026-11-04).
- **Simplification refactor (merged #316 as main `93f9d5c` after 3.21.1 — shipped in 3.22.0 (2026-11-13); no behaviour change):** today's import, error and origin helpers tightened after the orchestrator's review — `ApiException::summary()`, `DebugLog::where()` / `where_with_code()`, `Credentials::option_keys()`, `HistoryProgress` reads each part once per check, `AbstractBackfillJob::is_live()`, `Support\Url::origin()` + `RecEngineSettings::engine_origin()`, one `Bootstrap` tick branch; review items 4 / 5 / 8 / 11 skipped, and item 7 too, because DECISIONS "CON-285" keeps `ensure_check_scheduled()`'s guard.
- **CON-284 `stop_reason` (merged #319 as main `b73f625` after 3.21.1 — shipped in 3.22.0 (2026-11-13); with the contract sync v1.25.0 → v1.29.0, engine `d856e2e` (v1.26.0 and v1.27.0 were engine drafts); contract v1.28.0 §25, the answer to INT-225; DECISIONS "CON-284 — The final report of a stopped import carries `stop_reason`"):** every history import that has sent at least one §25 report and then stops before `complete` sends ONE final report with the phase it reached, its final counts and `stop_reason`, and nothing after it for that import. The orders part gives `cancelled`, `failed` or `stalled` (phase `started` or `start_part_complete`, as in #315); a sequence that ends before the orders part began gives `cancelled` when the products or customers run was cancelled (Cancel or Hold back), else `failed`, phase `started`. The report waits while a row of the stopped part queued before the stop still waits; an import with no report in yet (Hold back inside the hold-back window) still ends silently; an import that completes never sends the key (left out, not `null`). The mock rejects an unknown `stop_reason` or one sent with `complete` and treats a stop as final, as the live engine does. Unit `HistoryProgressTest`, integration `RecEngineHistoryProgressTest`. The contract copy is v1.29.0 and `Contract staleness` is green on main. v1.29.0's §21 "Try Intelligence free" (the start window in a modal, `admin_email`, `language`, the welcome step, the history import started after the exchange) is not built: the engine keeps it off until its terms text is published, so CON-175 stays waiting. Docs site unchanged. **Open:** human acceptance — how the engine's onboarding shows a stopped import (not live-walked). **Known gaps, not fixed:** the catalog `expected` count is sent as `null`, so the engine shows no catalogue percentage; "Import now" on Products or Customers between a cancel and the next 60 s check reports `failed` instead of `cancelled` (a small race).
- **PRO-4253 (merged #320 as main `bff453f` after 3.21.1 — shipped in 3.22.0 (2026-11-13); DECISIONS "PRO-4253"; Erkki's decision 2026-11-13):** an abandoned-cart reminder goes out in the storefront language of the shopper's last cart change. Every tracked cart change (`CartHookHandler::on_cart_updated()`, guests and registered shoppers) records the current language the store's multilingual plugin reports for that request, read through `DetectorFactory`, inside the tracker's `cart_content` beside the CON-196 newsletter tick (`CartSessionStore::encode_content()` / `decode_content()`) — no column, no migration; a change where no language is known keeps the recorded one. `ContactLanguageResolver::for_user()` / `for_guest()` take it as their first source; the normalisation, the clamp to the active languages and the `smaily_connect_contact_language` filter apply as before, and the resolver still reads nothing from the request (F3-47). A cart with no recorded language (one saved before the update included) uses the old order of sources. Unit `CartSessionStoreTest`, `CartHookHandlerTest`, `ContactLanguageResolverTest`, `CartPayloadBuilderTest`; integration `CartPipelineTest`. Docs site EN + ET, a new paragraph under "Language routing" (Estonian approved by Erkki 2026-11-13). **Not captured:** on TranslatePress (its adapter returns the default language, not the visitor's) and on a store without a multilingual plugin (nothing is recorded; the old order applies). **Unverified assumption:** WPML and Polylang report the shopper's language inside the Store API / wc-ajax requests that save the cart. **Open:** the client-store check — a guest cart abandoned from each storefront reaches its language's workflow.
- **CON-290 (merged #321 as main `21cd1f7` after 3.21.1 — shipped in 3.22.0 (2026-11-13); DECISIONS "CON-290"; the subscription service's contract installation-report-v1 (v1.0.1); Erkki approved the full v1 for WooCommerce 2026-11-13):** the plugin reports the installation to Smaily's subscription service (`https://subscription.smaily.com`, `Report\InstallationReport::ENDPOINT`), only while a Smaily marketing account is connected, with the main account's API credentials as Basic auth in the header (a Transactional account alone never authenticates). The body (`Report\ReportBuilder`): the site address, the versions, the default, Mode A language and Transactional accounts, the switched-on features (the automations only after the wizard's Finish and when mapped to a workflow; the Campaign Intelligence features while the engine is connected — never its API key or tenant name) and each connection's status as an error code with its last sync time (`Report\ConnectionHealth`, option `smly_plus_connection_health`, fed by a result hook on each of the two HTTP clients) — never customer, order or admin data. An Action Scheduler action (`smly_plus_installation_report`, group `smaily-connect-installation-report`, in `Deactivation::AS_GROUPS`) sends a snapshot 5 minutes after a settings save or a Campaign Intelligence connect and once a day; it retries only on 429 / 5xx / timeout / network (60 / 120 / 240 s, a longer Retry-After wins), total timeout 5 s, no redirect, no queue, no admin notice. A Campaign Intelligence disconnect and a settings save that clears a language or Transactional account send a `disconnected` event before the credentials go, deactivation a `deactivated` event — inline, once, never blocking; uninstall sends nothing. Unit `tests/Unit/Report/*`, `SettingsEndpointTest`, `RecEngineDisconnectTest` and the two client tests; integration `InstallationReportTest`. `readme.txt` "External services" and the docs site EN + ET (Data & privacy → What data the plugin uses; Estonian approved by Erkki 2026-11-13) name it. **Dev / test:** `.wp-env.json` and `.wp-env.min.json` now mount `tests/Integration/Fixtures/mu-plugins` as `wp-content/mu-plugins` — a must-use guard that blocks every request to subscription.smaily.com, also loaded by the integration bootstrap; the Mac's running wp-env needs `wp-env start --update` from `connect-woo` to get it. **Open:** the first real report reaching subscription.smaily.com after the release.
- **PRO-4252 (merged #318 as main `0d10ee0` after 3.21.1 — shipped in 3.22.0 (2026-11-13); DECISIONS "PRO-4252"; Erkki's decision 2026-11-13; narrows PRO-1743):** the contact sync's field selection no longer adds inputs to the store's own forms: Gender and Birthday left the classic checkout's billing section, and Phone, Gender and Birthday the My Account registration and account details forms, which now get only the newsletter box. The three fields default to `hide_in_checkout`, `hide_in_account` and `hide_in_registration` true; the wp-admin user profile still shows the selected ones. An account details save no longer writes the three, so a stored value is kept and still syncs. A developer brings a field back on a storefront form through `smaily_connect_account_fields` (its `hide_in_*` flag false). Unit `ProfileSettingsStorefrontFieldsTest`, integration `SubscriberFieldFormsTest`. Docs site EN + ET, a new paragraph under "Fields to sync" (Estonian approved by Erkki 2026-11-13). **Pre-existing, not fixed:** Phone, Gender and Birthday entered at checkout or registration were never saved (Linear CON-68); an account details save writes `''` for `user_newsletter` when the box is not posted (the existing unsubscribe behaviour). **Open:** the check on a store upgraded from a version that showed the fields at checkout.
- **CON-309 (merged #322 as main `2087093` after 3.21.1 — shipped in 3.22.0 (2026-11-13); DECISIONS "CON-309"):** the Gender input stores `user_gender` 1 = Male, 2 = Female, but the contact sync (`SubscriberPayloadBuilder`) read `'0'` as Female and every other value as Male, so a shopper who chose Female reached Smaily as Male, while the older sync (`Data_Handler`) read it right. Both now read it through `SubscriberPayloadBuilder::gender_label()`: `'1'` → `Male`, `'2'` → `Female`, any other value → no `user_gender` key, so Smaily keeps what it has. The wire key and the two strings are unchanged (F2-7); `spec/FIELD_MAPPING.md` §2 corrected. Unit `SubscriberPayloadBuilderTest`, integration `SubscriberSyncFieldSelectionTest`. Docs site unchanged. **Not corrected by the update:** contacts already in Smaily with the wrong gender — a contact import re-run after the update fixes them; the release notes must say so.
- **Simplification refactor (merged #323 as main `afbac7f` after 3.21.1 — shipped in 3.22.0 (2026-11-13); no behaviour change):** 13 review items over #319–#322. The installation report reuses the existing helpers (`AbstractBackfillJob::action_pending()` with args, the Smaily client's Retry-After parser, one error-code pattern on `ConnectionHealth`, the option-name constants of `BeaconEndpoint` / `HookHandler`, `TransactionalGate::any_enabled()`), runs on one report object per request from `Bootstrap::installation_report()`, walks the connected accounts once and reads the workflow mappings in one query on the multilingual router. Each HTTP client owns its result hook (same hook names) and passes only the method and the Smaily endpoint name or the engine's ingest path, so neither the engine nor the Smaily result hook ever carries a customer identifier (the GDPR customer URLs, which hold the email, never reach it). **Pre-existing, noted only:** an engine non-2xx answer with `"error": ""` is recorded as connection status `ok`; `ReportBuilder` builds `new Router()` twice per report.
- **3.22.0 pre-release audit (2026-11-13; merged #325 as main `34f4c2a`, shipped in 3.22.0 (2026-11-13); docs only):** security + code-quality delta audit over `3.21.1..afbac7f` — **0 Critical / 0 High / 0 Medium / 3 Low / 8 Info, "3.22.0 may proceed"**; report `docs/audits/SECURITY_CODE_QUALITY_DELTA_AUDIT_2026-11-13_PRE_3.22.0.md` + its row in `docs/audits/INDEX.md` (`release.yml` dry-run 43427330476 on `afbac7f`, VERIFY OK, Plugin Check 0 errors / 19 warnings: the 17 accepted + L1's two). L1 (two new `DynamicHooknameFound` warnings on the result hooks), L2 (a Smaily 2xx refused write recorded as a healthy sync) and I6 (the public hooks carried the internal `smly_plus_` prefix) fixed in #326; L3 (no off switch for the installation report) decided by Erkki: none (DECISIONS "CON-290"). Erkki approved the 3.22.0 release on 2026-11-13 after this audit (Linear CON-310).
- **Pre-3.22.0 audit fixes (merged #326 as main `d08862a`, shipped in 3.22.0 (2026-11-13); DECISIONS "CON-290" updated; audit L1 / L2 / I6 / L3):** the two result hooks the HTTP clients fire after every answer are renamed public — `smaily_connect_smaily_api_result` / `smaily_connect_engine_api_result` (were `smly_plus_…`; `docs/API.md` documents them) — and each `do_action()` carries the justified `WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound` `phpcs:ignore` the plugin's other constant-named hooks carry, so Plugin Check is back to the 17 accepted warnings. A Smaily POST answered 2xx whose body code refuses the write now announces a code read the way the queue flushers read it (227 `plan_blocked`, 225 `unreachable`, any other `permanent_envelope_<code>`, never Smaily's message), so `Report\ConnectionHealth` reads that connection failing and keeps its last real sync time; a GET's body code (206 unknown contact) still announces success, and the caller and its retries are unchanged. DECISIONS "CON-290" records that the installation report has no off switch — connecting the Smaily account is the consent (Erkki, 2026-11-13). Unit `ClientTest`, `ConnectionHealthTest`.
- **3.22.0 — LIVE on wordpress.org (2026-11-13).** Erkki ran `./release.sh -u sendsmaily` from the separate clone `~/smaily-release` (SVN revision r3800487); the wordpress.org plugin API (1.2) returns version 3.22.0, active installs 2000, last_updated 2026-11-13 1:38pm GMT. Released on GitHub the same day: PR #327 merged as main `2084d8d`; [release 3.22.0](https://github.com/sendsmaily/smaily-wordpress-plugin/releases/tag/3.22.0) on tag `3.22.0` (target main); release.yml run 43434527412 green; CI asset `smaily-connect.zip` 1 073 147 B, SHA256 `ac6ed3d6e1c081faa34edc054d2bea8a1d48929447eac433d29abc916ccb1aea`, `verify-release-zip.sh … 3.22.0` on the downloaded asset → VERIFY OK. **Estonian:** the three texts of #320 / #321 / #318 were approved unchanged before the release (bullet below), so the docs-site FTPS publish followed the same day: live `https://smaily.com/connect-woo/` md5 `319801d69af13f7483e5c73ca8336684` equals `docs/site/index.html` on main `2084d8d`. Erkki approved the release 2026-11-13; Linear CON-310 is closed. It carries everything merged after 3.21.1: #308–#313, #315, #316, #318–#323, the audit #325 and its fixes #326. Bump details (PR #327, branch `chore/release-3.22.0`): version 3.21.1 → 3.22.0 in ten files (13 spots: `smaily-connect.php` ×3, `package.json`, `package-lock.json` ×2, `readme.txt` Stable tag, `docs/INSTALL.md`, `tests/Unit/ConstantsTest.php`, `tests/bootstrap.php`, `tests/phpstan-bootstrap.php`, `tests/Unit/Report/ReportBuilderTest.php` (`product_version` reads `Constants::version()` — new pin since #321, added to CLAUDE.md's bump list), the `.pot` `Project-Id-Version`). `readme.txt`: a `= 3.22.0 =` changelog (cart reminder in the storefront language of the last cart change incl. guests; storefront forms get only the newsletter box; the installation report; the version line in Settings; Edit design in a window; the stop reason to Campaign Intelligence; one run per import; a record that cannot be built fails alone; the other account's setup link refused; the Female gender fix; codes only in logs and stored errors; the GDPR order scope by account; the two public hooks; contract v1.29.0) and upgrade notice (235 characters; per Erkki 2026-11-13 it does NOT ask stores to re-run the contact import for the gender fix); the 3.20.0 entry and notice dropped (Changelog 4 654 / 5 000 characters). The External services section already describes the installation report (#321). Release gate: `release.yml` `workflow_dispatch` dry-run on the bump branch (run 43433109732 on `45d37c9`, green; artifact only) → ZIP 1 073 162 B, SHA256 `7a988556a2cacd0c98cf00d24267e3e61b575df47ba10b1dd42ac2128f271380`, build-hash `45d37c9`, 425 entries; `bin/verify-release-zip.sh … 3.22.0` from the repo root → VERIFY OK (42 checks) → Plugin Check 2.1.0 against the BUILT ZIP in the running dev wp-env (unzipped to `smaily-connect-pkg`, `--slug=smaily-connect --exclude-directories=vendor`; the copy and the copied ZIP removed afterwards, the mounted plugin untouched): **0 ERRORS / 17 WARNINGS — exactly the 17 accepted, at moved lines; the audit's two hook warnings are gone after #326**; row in `docs/audits/INDEX.md`. `npm run ci:strict` exit 0 (PHPUnit unit 1774, vitest 501).
- **Estonian texts of #320 / #321 / #318 — approved by Erkki unchanged on 2026-11-13 (PRO-4253, CON-290, PRO-4252); published on the docs site with 3.22.0 on 2026-11-13 (live md5 `319801d6…` = `docs/site/index.html` on main `2084d8d`):** #320 (PRO-4253), the new paragraph under "Keele suunamine": "<strong>Pooleli jäänud korvi meeldetuletusel</strong> on veel üks allikas, mis tuleb esimesena: kui su pood kasutab WPML‑i või Polylangi, salvestab plugin iga kord, kui ostleja korvi midagi lisab või seda muudab, poe keele, mida ta parajasti kasutab, ja meeldetuletus läheb välja tema viimase korvimuudatuse keeles — nii külalistele kui ka sisse logitud ostlejatele. Kui korvil pole keelt salvestatud, kehtib ülaltoodud järjekord. Keel, mida su pood enam ei paku, asendatakse vaikekeelega." · #321 (CON-290), the two sentences under "Andmed & privaatsus" → "Mis andmeid plugin kasutab": "<strong>Paigalduse aruanne</strong> — kui Smaily konto on ühendatud, saadab plugin Smailyle paigalduse aruande, kui salvestad seaded, kord päevas ning kui eemaldad ühenduse või deaktiveerid plugina: saidi aadressi, WordPressi, WooCommerce'i, PHP ja plugina versioonid, ühendatud Smaily kontod, sisselülitatud funktsioonid, kas iga ühendus töötab (ainult veakoodid) ja viimase õnnestunud sünkroonimise aja — mitte kunagi kliendi‑, tellija‑ ega tellimusandmeid. Aruanne autenditakse ühendatud Smaily konto API‑mandaatidega, mida Smaily ainult kontrollib ega salvesta kunagi." · #318 (PRO-4252), the new paragraph under "Sünkroonitavad väljad": "Välja märkimine ei lisa seda ühelegi su poe vormile: kassas ja „Minu konto“ vormidel lisab plugin ainult uudiskirja märkeruudu. Kui sünkrood telefoni, sugu või sünnipäeva, näeb ja muudab poe töötaja seda kliendi profiilil WordPressi halduses jaotises <strong>Kasutajad</strong>."
- **Merged after 3.22.0 — shipped in 3.23.0 (2026-11-13):** ten PRs — #330, #329, #331, #333, #332, #334, #336, #337, #338, #339 (and the STATUS record #335), one bullet each below in merge order. The security + code-quality delta audit over `3.22.0..45b6b49` is #339 (verdict: may proceed once M1 is decided; Erkki accepted M1); the 3.23.0 bump is PR #340 (bullet below).
- **Contract sync v1.29.0 → v1.31.0 (merged #330 as main `3e0279e` after 3.22.0 — shipped in 3.23.0 (2026-11-13); engine `227d0d9`):** `docs/RECENGINE_API_CONTRACT.md` was byte-identical to engine `227d0d9` (md5 `2fe64920968d839d62ce458fda70c1b9`) — superseded the same day by #333. v1.30.0 adds an optional order `channel` (`online` or `in_store`; a missing value means `online`) and the §5 rules for a second order source (a store's tills sending with their own key); v1.31.0 adds an optional `display` and `frame_origin` to the §22 design-link request, a session kept in the page for a link minted with `display: "frame"`, and two new messages the design page posts to its parent in every frame, `ready` and `changes`. No required field, enum the plugin sends, endpoint or response shape the plugin reads changes, so the plugin code and the mock are unchanged: the plugin sends no `channel` (its orders stay `online`) and mints the design link without `display`. `admin/src/components/steps/EmailDesigns.test.tsx` now pins that the design window ignores `ready` and `changes` (it acts only on `saved` and `closed`). Docs site unchanged. **Not built:** the §22 frame mode — new Story CON-311 (handoff item 2).
- **CON-304 (merged #329 as main `832e383` after 3.22.0 — shipped in 3.23.0 (2026-11-13); DECISIONS "CON-304"; closes CON-302's "Not covered" gap):** the catalog import loads each product while it queues it, and any error there failed the whole import (PRO-3890), so one product that throws on load (for example when the plugin that defined its product type is gone) stopped every run at the same place. `CatalogBackfillJob::enqueue_record()` now catches a Throwable per parent post: that product gets ONE queue row (`catalog.delete` when trashed, else `catalog.upsert`, no captured object, the run's mark) marked failed with `<Class> at file:line` (never the message, CON-301) and `last_response {outcome: "not_built"}` — the CON-302 shape, shown in the Event Log — and the import goes on; the row does not count in `sent_count` (CON-248). A Throwable after a failed query (`$wpdb->last_error` set) is a database error and still stops the import; the queue writes run outside the catch, so a broken variable product queues no partial set. Unit `CatalogBackfillJobTest`, integration `RecEngineImportStopTest`. Docs site unchanged. **Limit:** an Event Log Retry of a published variable product's row builds the parent, not its variations — Import now, once the product loads again, is the full fix.
- **CON-291 (merged #331 as main `b7c64a8` after 3.22.0 — shipped in 3.23.0 (2026-11-13); DECISIONS "CON-291"; the pre-3.21.1 audit L1 / L2):** (1) since CON-282 the upgrade also runs at the start of every Action Scheduler queue run, and an error from it there ended the whole run — every plugin's background actions, WooCommerce's included — on every run until the upgrade succeeded. On a queue run it now goes through `Bootstrap::maybe_run_upgrade_in_background()`, which catches the error and logs its class and file:line, never its message; the lock is still released and the version is not stamped, so the next run retries. An upgrade on `admin_init` still throws, where the site owner sees it. (2) `Migrator::schema_ready()` now also reads the `sent_count` column itself (one `SHOW COLUMNS` per request): on a database that refused migration 013's `ALTER` (a database user without `ALTER` rights) the version was recorded without the column, the imports could not start and their checks re-armed about 1 500 times a day with nothing shown. When the version is recorded but the column is missing (`schema_failed()`), the import tick ends its chain, the sequence and history-progress checks stop re-arming until the column exists, and the Products, Customers and Orders cards and Import now (500 `schema_incomplete`) say "This import cannot run: the plugin did not finish its database update. Contact Smaily support." Unit `MigratorTest`, `BootstrapTest`, `ImportsOnConnectTest`, `HistoryProgressTest`, `BackfillEndpointTest`; integration `RecEngineSchemaGateTest`. Docs site EN + ET, a new paragraph under "Reading the progress" (Estonian approved by Erkki 2026-11-13, bullet below). **Not covered:** the Contacts card (it reads the same row; follow-up). **Open:** the new merchant string seen in a real admin; the docs-site publish with the next release.
- **Contract sync to engine `e91335f`, still v1.31.0 (merged #333 as main `c7e90bb` after 3.22.0 — shipped in 3.23.0 (2026-11-13)):** after #330 the engine changed its copy again: the v1.29.0 parts of §21 "Try Intelligence free" (the frame mode, the pre-filled admin email, the window's language, the welcome step) now read built and switched off in production, where they read "specified, engine side in progress". §21 wording only — no field, enum, endpoint or response shape changes. `docs/RECENGINE_API_CONTRACT.md` is byte-identical to engine `e91335f` (md5 `461fe5b3c78a412fa164bca2508c260b`); the plugin code and the mock are unchanged (the plugin does not call the start-window endpoint); `Contract staleness` is green on main `552035b`. CON-175 still waits: §21 is off in production.
- **CON-203 (merged #332 as main `6c9fd25` after 3.22.0 — shipped in 3.23.0 (2026-11-13); DECISIONS "CON-203"; completes PRO-4253 on TranslatePress):** on a TranslatePress store the workflow mapping holds each language as a locale (`en_GB`) while every send path looks the row up with the short code (`en`), so a per-language welcome, first-order, abandoned-cart or order email went through the fallback workflow or was not sent; and TranslatePress carts recorded no storefront language, because the adapter returned the store's default. `Router::find_mapping()` keeps its exact query and, when it finds nothing, takes the trigger's first row in saved order whose code has the same short form through `ContactLanguageResolver::normalize()` (now public static), then the fallback row as before; stored rows keep their codes, no migration. `TranslatePressAdapter::get_current_language()` returns TranslatePress's own request language, the `$TRP_LANGUAGE` global (else the store default), and `CartHookHandler` records it like WPML's and Polylang's (the PRO-4253 exclusion is removed); the resolver stays context-independent (F3-47). Two rows of one language (`en_GB`, `en_US`): the first saved wins; a WPML `pt-br` now also matches `pt`. Unit `RouterTest`, `TranslatePressAdapterTest`, `CartHookHandlerTest`; integration `CartPipelineTest`. Docs site EN + ET: the cart-reminder paragraph under "Language routing" names TranslatePress beside WPML and Polylang (Estonian approved by Erkki 2026-11-13, bullet below). **Known limit:** a TranslatePress cart request (AJAX or REST) whose URL carries no language slug records the default language — TranslatePress's own answer for that request. **Open:** on a real TranslatePress store, a guest cart abandoned on a non-default storefront reaches that language's workflow; and a live check that the cart requests without a language slug in the URL record the default.
- **CON-286 + CON-305 (merged #334 as main `552035b` after 3.22.0 — shipped in 3.23.0 (2026-11-13); DECISIONS "CON-286" and "CON-305"):** CON-286 — an import state row the database cannot read (`read_state()` false) is no longer taken for an answer. The status route answered 500 on every card whose row did not read (a TypeError); it now answers 200 `status: failed` with "The import status could not be read from the database. Try again in a few minutes." on all four cards and writes nothing. The nightly product list (`CatalogManifest::import_active()`) skips the night for an unreadable products row, as it does for a running import. The contact import's `BackfillJob::start()` returns 0 when its INSERT fails, so the route answers `start_failed` and the daily refresh schedules no batch. The orders import asks the engine for its history window only in `start()`; a cursor that is not a window now fails the run (`UnexpectedValueException`, PRO-3890) instead of a new ping per batch, and Import now starts it again. CON-305 — the contact import keeps the customers it could not read (CON-302) in a list of their own, `BackfillJob::OPTION_UNREADABLE` (`smly_plus_contact_import_unreadable`, the shape and 20-entry cap of `OPTION_REFUSED`; `start()` clears both), returned as `unreadable` beside `refused`; the Contacts panel shows them on a separate line, "N customers could not be read from your store, so they were not imported:", so "Smaily refused N customers" counts only Smaily's refusals. The personal-data eraser clears both lists; `EnvScrub` flushes both. Unit `BackfillEndpointTest`, `BackfillJobTest`, `CatalogManifestTest`, `OrderBackfillJobTest`, `Step2Subscribers.backfillCopy.test.tsx`; integration `RecEngineGdprTest`, `RecEngineSchemaGateTest`. Docs site EN + ET under "Reading the progress" (Estonian approved by Erkki 2026-11-13, bullet below). **Out of scope:** `ImportsOnConnect::start()` / `CatalogImportOnConnect` still read `is_running()`, which treats an unreadable state as not running (backlog); a list stored by 3.22.0 keeps its mixed entries until the next run's `start()` clears it; a 3.20 orders run still running with a bare-id cursor fails on an update straight to this release and is started again by the one-time after-update start (CON-247) or Import now. **Open:** the new merchant strings seen in a real admin; the docs-site publish with the next release.
- **CON-311 (merged #336 as main `c172b18` after 3.22.0 — shipped in 3.23.0 (2026-11-13); DECISIONS "CON-311"; contract v1.31.0 §22 frame mode; Erkki approved the design 2026-11-13):** "Edit design" showed the engine's design page with a link whose session lives in a cookie, and a browser that blocks third-party cookies (Safari by default) may refuse that cookie inside the window — the merchant saw only a pointer to a new tab, the window could not tell a refused page from a slow one, and it closed at once over unsaved changes. Each opening of the window now mints a §22 `display: "frame"` link (the session lives in the page; the frame's `src` is never reloaded), and "Open in a new tab" mints a `tab` link (the design-link route takes `display` = `frame` | `tab`, anything else 400). The window shows its loading state until the page posts `ready`; 20 seconds without it, it says "The design page did not open." and offers "Open in a new tab". While the page reports unsaved changes, Esc, the close button and a click outside ask "Close without saving?" first. The window covers the admin with a 16 px margin; the iframe allows clipboard and full screen, sends no referrer, carries no `sandbox` (Embedding rule 6). Whether a design saves inside the window in Safari is a human check (handoff item 1).
- **CON-312 (merged #337 as main `d90d912` after 3.22.0 — shipped in 3.23.0 (2026-11-13); DECISIONS "CON-312"; closes the 3.22.0 backlog item "the nightly catalog manifest has no per-product catch"):** one product that threw while the nightly product list (§3c manifest) was built stopped the whole list on every night, and a published product or a variation that WooCommerce loaded as nothing was left out, so the engine tombstoned it every night. Such a product is now listed `in_stock=false` under the `woo-<id>` code worked out from its database id (a variable product as its published and private variations, read from the database); a debug line names its id with the error type and place, and the rest of the list is sent. **The 20% guard (Erkki's decision 2026-11-13):** when more than 20% of the products the list covers cannot be loaded, the night's list is not sent and its `catalog.manifest` Event Log row is marked failed with the counts (`CatalogManifest::MAX_UNLOADABLE_PERCENT` = 20, the same figure as the engine's own truncation guard). A throw after a failed database query, a failed read in the fallback, or a throwing multilingual lookup still fails the night.
- **Simplification refactor (merged #338 as main `45b6b49` after 3.22.0 — shipped in 3.23.0 (2026-11-13); no behaviour change):** the nightly product list fails its row through one helper (mark failed + store the exchange) and tests the unloadable share in one named method; the catalog import checks the collapsed translation inline before it loads the post's units (a one-caller wrapper removed); the design window declares the "Open in a new tab" button once.
- **After-3.22.0 audit (merged #339 as main `57e11d0`, shipped in 3.23.0 (2026-11-13); docs only):** security + code-quality delta audit over `3.22.0..45b6b49` (11 commits) — **0 Critical / 0 High / 1 Medium / 2 Low / 7 Info, "the next release may proceed once M1 is decided"**; report `docs/audits/SECURITY_CODE_QUALITY_DELTA_AUDIT_2026-11-13_AFTER_3.22.0.md`, row in `docs/audits/INDEX.md`. M1: Plugin Check 2.2.0's new inlined-React check reports 3 ERRORs (`inlined_react`, `inlined_react_dom`, `inlined_react_jsx_runtime`) on `dist/admin/admin.js` — the released 3.22.0 asset gives the same three. **Erkki accepted M1 on 2026-11-13** (DECISIONS "Plugin Check 2.2.0 inlined-React errors accepted for 3.23.0"); the follow-up Story is CON-314 "The admin screens use WordPress's own React instead of bundling a copy". L1 and L2 and the Info items are in the backlog (handoff item 5). Its gate: CI-built ZIP from main (run 43484026712, 1 080 242 B), VERIFY OK, Plugin Check 2.2.0 3 ERRORS / 17 WARNINGS.
- **3.23.0 — LIVE on wordpress.org (2026-11-13).** Erkki ran `./release.sh -u sendsmaily` from the separate clone `~/smaily-release` (SVN revision r3801068); the wordpress.org plugin API (1.2) returns version 3.23.0, active installs 2000, last_updated 2026-11-13 7:31pm GMT. Released on GitHub the same day: PR #340 merged as main `ea79fdb`; [release 3.23.0](https://github.com/sendsmaily/smaily-wordpress-plugin/releases/tag/3.23.0) on tag `3.23.0` (target main); release.yml run 43488918944 green; CI asset `smaily-connect.zip` 1 079 903 B, SHA256 `f29b24e0cabcd900535c0dc0a79e649246e4910e742ff4304e61e2aa1e4aeea4`, `verify-release-zip.sh … 3.23.0` on the downloaded asset → VERIFY OK. **Estonian:** every text of #331 / #332 / #334 / #336 / #337 was approved unchanged before the release (bullets below), so the docs-site FTPS publish followed the same day: live `https://smaily.com/connect-woo/` md5 `11de56f67db7d6cc6e95e40a2be58e96` equals `docs/site/index.html` on main `26fad76` (identical to the tag `3.23.0`). Erkki approved the release 2026-11-13; Linear CON-313 is closed. It carries everything merged after 3.22.0: #329–#334, #336–#339. Bump details (PR #340, branch `chore/release-3.23.0`): version 3.22.0 → 3.23.0 in ten files (13 spots: `smaily-connect.php` ×3, `package.json`, `package-lock.json` ×2, `readme.txt` Stable tag, `docs/INSTALL.md`, `tests/Unit/ConstantsTest.php`, `tests/bootstrap.php`, `tests/phpstan-bootstrap.php`, `tests/Unit/Report/ReportBuilderTest.php`, the `.pot` `Project-Id-Version`); the `3.22.0` strings left are audit names in code comments ("pre-3.22.0 audit L2") and `@wordpress/*` package versions in `blocks/package-lock.json`, not pins. `readme.txt`: a `= 3.23.0 =` changelog (one product that cannot be loaded no longer stops the products import; the nightly product list lists such a product out of stock, and over 20% unloadable sends nothing that night with the reason in the Event Log; a failing background database update no longer stops other plugins' background jobs, the import cards say when it is incomplete; TranslatePress per-language workflows and cart-reminder language; an import card shows an error when its state cannot be read; unreadable customers listed apart from refused; Edit design where third-party cookies are blocked, and the unsaved-changes question; contract v1.31.0) and upgrade notice (257 characters); the 3.21.0 entry and notice dropped (Changelog 3 490 / 5 000 characters incl. the heading). DECISIONS "Plugin Check 2.2.0 inlined-React errors accepted for 3.23.0"; CLAUDE.md: the dev wp-env note (runs from `connect-woo` since 2026-11-13, the old checkout's containers stopped, the stored engine key refused, Plugin Check 2.2.0 installed) and the PCP expectations (3 ERRORS / 17 WARNINGS). Release gate: `release.yml` `workflow_dispatch` dry-run on the bump branch (run 43487318862 on `6bf02e0`, green; artifact only) → ZIP 1 079 913 B, SHA256 `af55bf10ba493ec8bb0cc2c6d04636078b70ba08c49d96f445ffbb76d9e071db`, build-hash `6bf02e0`, 425 entries; `bin/verify-release-zip.sh … 3.23.0` from the repo root → VERIFY OK (42 checks) → Plugin Check 2.2.0 against the BUILT ZIP in the dev wp-env (`wp-env-connect-woo-5fca6546-cli-1`; unzipped to `smaily-connect-pkg`, not activated, `--slug=smaily-connect --exclude-directories=vendor`; the copy and the copied ZIP removed afterwards, the mounted plugin untouched): **3 ERRORS / 17 WARNINGS — exactly the accepted set**: the three inlined-React ERRORs on `dist/admin/admin.js:9` (accepted, DECISIONS) and the 17 accepted WARNINGs at the after-3.22.0 audit's lines; row in `docs/audits/INDEX.md`. `npm run ci:strict` exit 0 (PHPUnit unit 1813, vitest 510).
- **Estonian texts of #331 / #332 / #334 — approved by Erkki unchanged on 2026-11-13 (CON-291, CON-203, CON-286 + CON-305); published on the docs site with 3.23.0 on 2026-11-13 (live md5 `11de56f6…` = `docs/site/index.html` on main `26fad76`):** #331 (CON-291), the new paragraph under "Edenemise lugemine": "Kui plugina uuendus ei saanud oma andmebaasi tabelit muuta (näiteks kui andmebaasi kasutaja ei tohi tabeleid muuta), näitavad Products, Customers ja Orders read teadet <strong>Import ebaõnnestus:</strong> põhjusega <em>Seda importi ei saa käivitada: plugin ei lõpetanud oma andmebaasi uuendust. Võta ühendust Smaily toega.</em> Midagi ei saadeta ja taustal ei proovita uuesti, kuni tabel on korras."; the same reason in `languages/smaily-connect-et.po`: "Seda importi ei saa käivitada: plugin ei lõpetanud oma andmebaasi uuendust. Võta ühendust Smaily toega." · #332 (CON-203), the changed sentence under "Keele suunamine" (the rest of the paragraph unchanged): "<strong>Pooleli jäänud korvi meeldetuletusel</strong> on veel üks allikas, mis tuleb esimesena: kui su pood kasutab WPML‑i, Polylangi või TranslatePressi, salvestab plugin iga kord, kui ostleja korvi midagi lisab või seda muudab, poe keele, mida ta parajasti kasutab, ja meeldetuletus läheb välja tema viimase korvimuudatuse keeles — nii külalistele kui ka sisse logitud ostlejatele." · #334 (CON-286 + CON-305), under "Edenemise lugemine" the changed sentence of the refused-customers paragraph: "Klient, kelle salvestatud andmeid plugin lugeda ei saa, ei jõua Smailysse: import jätab ta vahele, jätkab ja loeb ta eraldi reale <em>N kliendi andmeid ei õnnestunud sinu poest lugeda, seetõttu neid ei imporditud:</em>, loetelus samamoodi, Smaily koodi asemel viga ja koht, kus see tekkis." and the new paragraph: "Kui andmebaas ei saa impordi olekut lugeda, näitab selle rida teadet <strong>Import ebaõnnestus:</strong> põhjusega <em>Impordi olekut ei õnnestunud andmebaasist lugeda. Proovi mõne minuti pärast uuesti.</em>; seda ei näidata kunagi importina, mida pole veel käivitatud. Laadi leht mõne minuti pärast uuesti; oleku lugemine importi ei muuda."; in `languages/smaily-connect-et.po` the status reason "Impordi olekut ei õnnestunud andmebaasist lugeda. Proovi mõne minuti pärast uuesti." and the Contacts panel line "%d kliendi andmeid ei õnnestunud sinu poest lugeda, seetõttu teda ei imporditud:" (one) / "%d kliendi andmeid ei õnnestunud sinu poest lugeda, seetõttu neid ei imporditud:" (many).
- **Estonian texts of #336 / #337 — approved by Erkki unchanged on 2026-11-13 (CON-311, CON-312); published on the docs site with 3.23.0 on 2026-11-13 (live md5 `11de56f6…` = `docs/site/index.html` on main `26fad76`, together with #331 / #332 / #334's).** #336 (CON-311), in `languages/smaily-connect-et.po`: "Kas sulgeda salvestamata?" and "Kujunduse leht ei avanenud."; in `docs/site/index.html` (the "Edit design" paragraph) the new sentence "Kui kujunduses on salvestamata muudatusi, küsib aken enne sulgemist, kas sulgeda see salvestamata." and the changed sentence "Aknas on alati nupp <strong>Open in a new tab</strong> („Ava uuel vahekaardil“); kui leht pole 20 sekundi jooksul avanenud, ütleb aken seda ja pakub sama nuppu uuesti." · #337 (CON-312), in `docs/site/index.html` (the nightly product list paragraph) the two new sentences "Toode, mida plugin laadida ei suuda, on loendis laost otsas olevana, nii et seda ei eemaldata, ja ülejäänud toodete loend saadetakse ikka." and "Kui laadida ei õnnestu üle 20% toodetest, sel ööl loendit ei saadeta: rida märgitakse ebaõnnestunuks ja see ütleb, mitut toodet ei õnnestunud laadida."; in `languages/smaily-connect-et.po` the Event Log reason "Saatmata: %2$s tootest %1$s ei õnnestunud laadida — üle %3$s%%. Loend oleks märkinud need kõik laost otsas olevaks."
- **Merged after 3.24.1 — shipped in 3.25.0 (2026-11-20):** #361 (`7b82917`), #362 (`8036602`), #363 (`2e8d8ac`), #364 (`914adbc`), #365 (`9d0e691`), #366 (`f931884`), #367 (`4d226b5`), #368 (`fbc6f5e`), #369 (`a81c740`), #370 (`4eeb169`), #371 (`c77b97c`), #372 (`a731311`), #373 (`ca3862e`), #374 (`5219029`), #375 (`e8c6464`) — one bullet each below (CON-337, CON-347, CON-349, CON-348, CON-314 + its tidy-up, CON-353, the banners/onboarding review fixes, CON-175, CON-350 / CON-351 + the consultation link, the snapshot guard, CON-68 and the v1.34.0 contract sync). The 3.25.0 bump (PR #376, main `15082ad`; the release is the "3.25.0 — LIVE" bullet below) sets the version in the ten places, adds the `= 3.25.0 =` changelog and upgrade notice; `Tested up to` stays 7.1 (the newest WordPress is 7.1.5). Pre-3.25.0 security delta audit over `3.24.1..e8c6464`: **0 Critical / 0 High / 0 Medium / 0 Low / 6 Info**, report `docs/audits/SECURITY_DELTA_AUDIT_2026-11-20_3.25.0.md`; release gate (local ZIP from the bump commit `326fa51`): VERIFY OK (42 checks), Plugin Check 2.2.0 **0 ERRORS / 17 WARNINGS** (the accepted set, unchanged), `npm run ci:strict` exit 0 — row in `docs/audits/INDEX.md`.
- **Merged after 3.24.0 — shipped in 3.24.1 (2026-11-19):** #357 (STATUS only), #358 (main `2648219`, CON-343), #359 (main `bd9955f`, CON-344 / CON-345 / CON-346); the 3.24.1 bump is PR #360 (main `9e73615`, bullet below).
- **Merged after 3.23.0 — shipped in 3.24.0 (2026-11-18):** #341 (main `26fad76`), #343 (`9b60af6`), #344 (`5b5b467`), #345 (`746e589`), #346 (`8c8c451`), #347 (`c800332`), #348 (`acdeef9`), #349 (`dca3819`), #350 (`7d3c2fc`), #351 (`3d0497a`) #352 (`6911625`), #353 (`3679214`), #354 (`5416da0`) and #356 (`17310a0`) — bullets below; the 3.24.0 bump is PR #355 (bullet below).
- **CON-323 — every key starts with the connection prefix (merged #345 as main `746e589` after 3.23.0 — shipped in 3.24.0 (2026-11-18); contract v1.33.0, engine INT-285):** the setup exchange declares `capabilities: ["connection_prefix"]` and reports the last connection's prefix as `connection.previous_prefix`; `config.connection.prefix` is stored in `smly_rec_connection_prefix` (a value other than `""` / `c<N>-` refuses the exchange), every ping moves it, Disconnect keeps it, uninstall deletes it. `RecEngineSettings::connection_prefix()` goes in front of every key from the existing builders (`SkuResolver`: catalog `sku`, `tags.product_id`, order lines incl. `woo-oi-`, the §3c list, browse; `OrderPayloadBuilder`: `external_order_id`); stored `catalog.delete` / `catalog.remove` keys and a cached page's browse `sku` are put under the current prefix at send (`SkuResolver::reprefix()`, never twice); a §3b `errors[]` id is marked failed; storefront slots render by `external_id` only and skip another shop's slot. Customers are not prefixed. With `""` every payload is unchanged. The mock plays the connection scope (per-row `connection_prefix_mismatch`, §3c whole-list 400, sku limit 72) and `RecEngineConnectionPrefixTest` (integration) shows two prefixes with the same product and order ids kept apart and one shop's §3c list leaving the other's rows alone. Live proof is human acceptance (the engine's assignment flag is off). DECISIONS "CON-323", CLAUDE.md "Every key is `<prefix>woo-<id>`". Docs site unchanged (nothing merchant-visible).
- **CON-323 follow-up — connection prefix code tightened (merged #346 as main `8c8c451`, shipped in 3.24.0 (2026-11-18); no behaviour change):** the prefix shape lives once as `RecEngineSettings::CONNECTION_PREFIX_SHAPE` (`CONNECTION_PREFIX_PATTERN` and `SkuResolver::reprefix()` build from it, same regexes), `connection_prefix()` reads through `previous_prefix()`, `CatalogRemoveFlusher` stores a refused id through `AbstractD6Flusher::item_error_message()` / `response_json()` (now `protected`, same stored text), and `SkuResolver::is_own_key()` replaces the inline check in `StorefrontRecommendations::product_id()` (unit test added).
- **Contract sync v1.31.0 → v1.32.0 + bookings in the personal-data export (merged #341 as main `26fad76` after 3.23.0 — shipped in 3.24.0 (2026-11-18); engine `0fc11e5`, INT-259):** `docs/RECENGINE_API_CONTRACT.md` is byte-identical to engine `0fc11e5` (md5 `10c00e1d684c776e392ef70386365020`); the engine changed the contract four times on 2026-11-13, and `Contract staleness` was red on the 3.23.0 bump (`ea79fdb`) and is green again on `26fad76` (run 43490299069). v1.32.0 adds §6b outcome ingest — a booking system sends a customer's bookings and visits to the engine store — recorded only: the plugin sends no bookings. The §8 export answer gains an `outcome_events` array: the WordPress personal-data exporter (`Privacy\GdprHandler`) lists the engine arrays it knows by name, so it now exports each `outcome_events` row as its own item in the group "Bookings and visits (Campaign Intelligence)"; the mock engine (`tests/Integration/Fixtures/mock-rec-engine/router.php`) returns one booking and counts it in the delete answer, `RecEngineGdprTest::test_export_includes_the_outcome_events_a_booking_system_sent` pins the export, and `docs/DATA_MODEL_GDPR.md` lists the new data. The §9 delete answer's `records_removed.outcome_events` is recorded only — the eraser needs no change, the engine's delete removes the bookings with the rest. Docs site unchanged.
- **Contract sync v1.33.0 → v1.34.0 (merged #372 as main `a731311`, shipped in 3.25.0 (2026-11-20); engine `de3578b`, INT-298; docs only):** `docs/RECENGINE_API_CONTRACT.md` is byte-identical to engine `de3578b` (md5 `f752dd1809b04bd13c87bfeda39e2754`; engine main `ca2a211` carries the same file); `Contract staleness` went red on main on 2026-11-20. v1.34.0 adds one §21 endpoint: `GET /api/v1/onboarding/status` — no API key, no input, always `200 {"start_open": true|false}`, `Cache-Control: public, max-age=300`, outside the `/api/v1/onboarding/...` rate-limit bucket; a plugin shows "Try Intelligence free" only on `start_open: true` and reads any other answer, an error or a timeout as `false`. **Follow-through:** the plugin builds no §21 button and calls no onboarding endpoint, so no plugin code or mock change. This is the INT-298 signal CON-175 waits for: wiring it replaces the `ciStartOpen()` stub (always `false`) in `admin/src/components/banners/CampaignIntelligenceBanner.tsx` (CON-350). Docs site unchanged.
- **Contract sync v1.32.0 → v1.33.0 (merged #343 as main `9b60af6`, shipped in 3.24.0 (2026-11-18); engine `0fc9d05`, INT-285; docs only):** `docs/RECENGINE_API_CONTRACT.md` is byte-identical to engine `0fc9d05` (md5 `88bc1a52505d949ab0df2b6e1ea3fc14`); `Contract staleness` was red on main since 2026-11-14. Two engine commits: `5a17680` (2026-11-13) marks the v1.29.0 §21 frame mode built (wording only); `0fc9d05` (2026-11-17) publishes v1.33.0 — one code prefix per shop connection: an optional `capabilities: ["connection_prefix"]` and `connection.previous_prefix` at the §1 exchange, `config.connection.prefix` in the exchange and §2 ping answers, the prefix in front of every key (§3 `sku` / `tags.product_id`, §3b, §3c, §5 `external_order_id`, §6 `sku`; `sku` max 64 → 72), `connection_prefix_mismatch` refusals, §3b / §3c / §25 scoped per connection, and a `409 plugin_update_required` for an exchange without the capability. The engine side is switched off: every connection gets prefix `""` and the 409 is not sent until announced. **Follow-through:** no wire shape the plugin sends or reads changed for a connection without the capability, so no plugin code or mock change in that PR. Implementing the prefix is CON-323 (bullet above), which declares the capability. Docs site unchanged.
- **CON-321 (merged #344 as main `5b5b467`, shipped in 3.24.0 (2026-11-18); DECISIONS "CON-321"; Erkki's decisions 2026-11-17; text approved by Erkki 2026-11-17, EN + ET):** a store whose plugin has no connected Smaily marketing account — `ReportBuilder::main_credentials()` null, the installation report's rule (a Transactional account alone does not count) — now shows administrators (`manage_options`) one dismissible `notice-info` on every WordPress admin screen, the plugin's Settings and the setup wizard included: "Smaily Connect: no Smaily account is connected. Connect one to sync your customers to Smaily and send automated emails, whether you are new to Smaily or coming back to it." with three links — "Connect your Smaily account" (`admin.php?page=smaily-connect-settings#connection`; Settings sends an unfinished setup to the wizard), "Create a Smaily account" (`Constants::SIGNUP_URL` = `https://www.sendsmaily.net`, Erkki's URL "for now" — a one-line change) and "User guide to create API credentials" (the wizard's existing label, `Constants::docs_url()#step1`) — and Dismiss. A dismissal is per site (the existing `smly_notice_dismissed` map) and lasts 90 days (`NotificationManager::INVITE_DISMISS_COOLDOWN`; the other notices keep 24 h); connecting an account removes it at once. Nothing is sent to Smaily. Unit (`NotificationManagerTest`: shown with all three links, connected, no capability, dismissed 89 days, back after 90) + integration (`SmailyInviteNoticeTest`: no account, Transactional only, connected, 90-day dismissal — proven by the PR's CI). ET strings added to `-et.po` + `.pot` by hand (the host wp-cli rewrites the whole catalog); two link labels reuse existing translations. Docs site, EN+ET: a paragraph in "Finding your way around" / "Menüü"; and where the API credentials are now reads "settings (gear icon) → Integrations" / "Hammasratas → Liidestused" in "Before you start", Step 1 and the 401 error row — it said `Settings → API`, which disagreed with the wizard ("the “Integrations” tab") and Erkki's description. The Estonian of the new docs-site sentences: approved by Erkki unchanged on 2026-11-18 and published with 3.24.0.
- **PRO-4263 + CON-325 (merged #348 as main `acdeef9`, shipped in 3.24.0 (2026-11-18); DECISIONS "PRO-4263 + CON-325"; design approved by Erkki 2026-11-17):** (1) the block checkout's Smaily newsletter box now sends its value to the store when the shopper ticks or unticks it (`extensionCartUpdate`, namespace `smaily-checkout-optin` → `woocommerce_store_api_register_update_callback` → `CartHookHandler::on_store_api_newsletter_update()`), recorded in the cart tracker's `cart_content` like the classic tick (CON-196) — so in "Subscribers only" / "Checkout opt-in only" a guest who ticks the box on the block checkout and leaves now gets the reminder; unticking clears it; nothing goes to Smaily at tick time, no `user_newsletter`, no welcome — the subscription still comes with the order. (2) The classic billing email carries `update_totals_on_change` (`CartHookHandler::on_checkout_fields()`, only while cart tracking is on), so typing or correcting it posts an order review ~1 s after the last key and the tracker holds the current address; because WooCommerce's checkout script skips that refresh while a required address field is empty, one inline IIFE on `wc-checkout` (`CartHookHandler::on_enqueue_scripts()`, Erkki 2026-11-17) also triggers `update_checkout` when the email field changes (on blur), so a guest who types only the email and leaves is identified too. A block tick made before a page reload stays until the shopper changes the box (Erkki: no on-load sync). Walked on the dev site (WooCommerce 10.7, legacy storage, guest `guest1@example.test`/`guest2@example.test`, no order placed, everything removed after). Unit (`CartHookHandlerTest`), block (`blocks/checkout-optin/__tests__/block.test.js`) and integration (`AbandonedCartConsentTest`: a block tick through the real `/wc/store/v1/cart/extensions` route gets the reminder in both consent modes, an untick does not, the tick writes nothing but the cart, the billing email wrapper class, the email-change line on `wc-checkout`). Docs site EN + ET ("Who gets an abandoned‑cart reminder"): the box counts on both checkout types; a shopper who places the order and leaves at the payment step gets no cart reminder. **Estonian approved by Erkki unchanged on 2026-11-18 and published with 3.24.0** (the new ET sentences in that note).
- **CON-321 + PRO-4263 follow-up — invitation notice and checkout opt-in code tightened (merged #349 as main `dca3819`, shipped in 3.24.0 (2026-11-18); no behaviour change):** the checkout opt-in Store API namespace lives once as `Constants::CHECKOUT_OPTIN_NAMESPACE` (replaces `CartHookHandler::CHECKOUT_OPTIN_NAMESPACE`; read by `Extend_Store_Endpoint::IDENTIFIER`, `Bootstrap` and `HookHandler::on_checkout_block_optin()`) and once as `NAMESPACE` in the block's `block.js`; `ReportBuilder::main_credentials()` returns the complete default account without listing the language accounts; `NotificationManager`'s three Settings links are one `settings_link( $anchor, $label )` with the same markup.
- **CON-327 (merged #347 as main `c800332`, shipped in 3.24.0 (2026-11-18)):** the abandoned-cart sweep's per-row backstop logged the error's message text for a cart that throws (`CartAbandonmentSweeper::sweep()`), which can carry the shopper's address. The line now names the error's type and place only, through `DebugLog::where()` like the other per-row backstops (CLAUDE.md "Never log, store or show a remote message text"). Unit (`CartAbandonmentSweeperTest::test_a_throwing_row_logs_where_it_failed_but_never_the_message`, own process with `WP_DEBUG`: an address in the exception message is absent from the log line; red before the fix). Docs site unchanged.
- **CON-326 (merged #347 as main `c800332`, shipped in 3.24.0 (2026-11-18); with CON-327; DECISIONS "CON-326"; amended by the pre-3.24.0 audit fixes, L1 — the refusal applies only while the reminder is on):** the abandoned-cart "Cutoff time" had a 10-minute minimum and no maximum, while the sweep deletes a cart with no reminder after its lifetime (24 h, filter `smaily_connect_abandoned_cart_max_age_seconds`) — so a cutoff of 1440 minutes or more silently sent no reminder (and one within 15 minutes of it could miss its only sweep). The lifetime is now read in one place, `CartAbandonmentSweeper::max_age_seconds()`, and `max_cutoff_minutes()` derives the longest cutoff sure to send from it: the lifetime minus one sweep interval (`CartAbandonmentSweeper::SWEEP_INTERVAL_SECONDS`, 15 min, now also the interval both schedulers of `smly_plus_abandoned_cart` use — `Activation` and `Bootstrap::register_action_scheduler_jobs()`), so 1425 minutes by default; it follows the filter. A cutoff in the last 15 minutes before the lifetime could miss its only sweep, so it is refused too (orchestrator's decision 2026-11-17). The WooCommerce tab save (`SettingsEndpoint::save_woocommerce()`) answers 400 `abandonedCartCutoffMinutes` and writes nothing on the tab for a longer cutoff; a value under 10 is still raised to 10 as before. `EnvDetector::snapshot()` sends the limit as `abandonedCartCutoffMaxMinutes`; the admin field gets it as its `max`, the reducer clamps to it like it clamps to 10, and the hint reads "From 10 to 1425 minutes. …". A store that already holds a cutoff of 1426 or more keeps it until the next save of that tab, which is refused with the message until the cutoff is lowered (the form has no load-time validation). New strings in `.pot` + `-et.po` (Estonian approved by Erkki unchanged on 2026-11-18); docs site "Abandoned cart" key-term line updated in EN + ET. Unit (`SettingsEndpointTest`: 1425 saved, 1426 refused with nothing written, a 2 h filtered lifetime refuses 106; the 10-minute clamp test unchanged; `EnvDetectorTest`: the snapshot carries 1425) + vitest (reducer clamp at the fallback and at a filtered max; the field's `max` and hint).
- **CON-328 — payment reminder (merged #350 as main `7d3c2fc`, shipped in 3.24.0 (2026-11-18); DECISIONS "CON-328"; design decided by Erkki 2026-11-17, incl. the wait held in Action Scheduler; Estonian texts approved by Erkki unchanged on 2026-11-18 and published with 3.24.0):** a fourth transactional email, "Payment reminder" (ET "Maksemeeldetuletus"), from the Transactional Smaily account behind the same gate, no marketing consent, no discount code. An order placed at the store's own checkout (`created_via` checkout / store-api; not `bacs`/`cheque`/`cod`) schedules ONE Action Scheduler action (`PaymentReminderCheck`, hook `smly_plus_payment_reminder_check`, group `smaily-connect-payment-reminder` in `Deactivation::AS_GROUPS`) on both checkout hooks and a change into `failed`, after the card's delay in minutes (5–1440, default 20; the save refuses any other value with a 400), once per order (`_smly_plus_transactional_payment_reminder_status`). Nothing reaches the Event Log while it waits. When it runs, only an order still `pending`/`failed` + `needs_payment()` gets a `transactional.payment_reminder` row, due now, sent by `TransactionalFlusher` (a closed gate leaves the usual skipped row); a paid, on-hold, processing, cancelled or anonymized order leaves no row. The send-time `payment_not_awaited` skip stays as a safety net. The context adds `payment_url` (`get_checkout_payment_url()`). The follow-up email's send path is shared (`TransactionalFlusher::schedule()` / `scheduled_at_due()`, `SCHEDULED_EVENT_TYPES`). The card has the design key `transactional.payment_reminder`, so "Edit design" appears by itself once the engine's §23 list names it (no starter yet, INT-289). Rec-engine order sync and the installation report unchanged. Docs site EN + ET updated, not published. Unit + integration tests (the action runs through Action Scheduler's runner, `Support\PaymentReminderQueue`); real sends to Smaily are human acceptance.
- **CON-328 follow-up — payment reminder code tightened (merged #352 as main `6911625`, shipped in 3.24.0 (2026-11-18); no behaviour change):** `PaymentReminderCheck::is_candidate()` (placed at the checkout and not an offline payment method; `OFFLINE_PAYMENT_METHODS` moved beside `CHECKOUT_CREATED_VIA`) replaces the hook handler's inline test, and the end-of-wait check reads `created_via` through the same helper; `SettingsEndpoint::field_error()` builds both delays' 400 (same body, still before any write); the Settings card's two delay inputs share one `DelayField`, and `TransactionalStatusLine` picks its explanation in an `explanation()` switch (same markup and strings).
- **CON-330 (merged #351 as main `3d0497a`, shipped in 3.24.0 (2026-11-18); DECISIONS "CON-330"):** an order with no billing email is no longer sent to Campaign Intelligence, which refuses an empty `customer_email` (contract §5) on every retry. `OrderFlusher::row_to_object()` skips it as its fourth terminal skip: the row is marked sent, nothing is POSTed, and `last_response` is `{outcome: "skipped", reason: "no_billing_email"}` — the Event Log row reads **skipped** with the existing reason text "The order has no billing email address." (no new strings). The reason travels through the new `AbstractD6Flusher::$skip_reason` (cleared before each row; the other terminal skips still record none). The history import keeps queueing such orders and the flusher skips them; a skipped row is not counted in the import's `sent_count`. Orders with an email are unchanged. Unit (`OrderFlusherTest`: no email → skipped with the reason and no POST; the reason stays on its own row; an order with an email is sent unchanged) and integration (`RecEngineOrdersTest::test_an_order_without_an_email_is_skipped_and_the_event_log_says_why` — no mock call, the Event Log route lists it skipped with the reason). Docs site Event Log paragraph updated EN + ET (Estonian approved by Erkki unchanged on 2026-11-18, published with 3.24.0).
- **Pre-3.24.0 audit (merged #353 as main `3679214`; docs only):** security + code-quality delta audit over `3.23.0..3d0497a` (#341–#351) — **0 Critical / 0 High / 0 Medium / 4 Low / 9 Info, "3.24.0 may proceed once its release gate is green"**, recorded in `docs/audits/INDEX.md` with report `SECURITY_CODE_QUALITY_DELTA_AUDIT_2026-11-17_PRE_3.24.0.md`. L1 (small fix recommended before or soon after the cut): the abandoned-cart cutoff ceiling is checked on every WooCommerce-tab save, also with the cart card off, whose cutoff field is hidden — a store with a stored cutoff ≥ 1426 cannot save the tab until it switches the card on. Backlog: L2 an erasure does not stop a waiting payment reminder when WooCommerce keeps order data; L3 a change into `failed` reminds any pre-3.24.0 checkout order; L4 an unprefixed connection would render another shop's §15 slot as its own product (before the engine assigns prefixes). Not run here: integration, the CI-built ZIP, VERIFY and Plugin Check — the 3.24.0 release gate does those (bump bullet below: 3 ERRORS / 17 WARNINGS, exactly the accepted set). PR #352 (payment-reminder refactor, no behaviour change) was open and is not in the audited commit.
- **Pre-3.24.0 audit fixes (merged #354 as main `5416da0`, shipped in 3.24.0 (2026-11-18); Erkki's decision 2026-11-17 to fix before the cut):** **L1** — `SettingsEndpoint::save_woocommerce()` refuses an abandoned-cart cutoff over `CartAbandonmentSweeper::max_cutoff_minutes()` only when the save has the cart reminder on; with it off the rest of the tab saves and the stored cutoff is left untouched (not clamped); `max_cutoff_minutes()` never returns under 10 (DECISIONS "CON-326"). **L2** — the personal-data eraser cancels each of the customer's orders' waiting payment-reminder action (`PaymentReminderCheck::forget_orders()`, `as_unschedule_action( HOOK, [order_id], AS_GROUP )`, from `GdprHandler::drop_waiting_updates()`). **L3** — a status change into `failed` starts the reminder's wait only for an order created in the last 24 hours (`TransactionalEmailHookHandler::PAYMENT_REMINDER_FAILED_MAX_ORDER_AGE_SECONDS`) whose change WooCommerce did not mark manual (`woocommerce_order_edit_status`, fired by the order screen, the bulk edit and status buttons of both order lists, in WC 6.9.4 too); the checkout-time wait is unchanged (DECISIONS "CON-328" amended). **L4** — `SkuResolver::is_own_key()` on a connection without a prefix accepts only a `woo-` key (DECISIONS "CON-323" amended). **I7** — the `prefix_invalid` message is wrapped in `__()`, with an Estonian string in `.pot` + `-et.po` (approved by Erkki unchanged on 2026-11-18). **I2** — the `Credentials::option_keys()` scan comment names the invitation notice. **I9** — this file and DECISIONS "CON-326". Docs site: the payment-reminder and erase-request paragraphs updated in EN + ET. Unit + integration tests (`SettingsEndpointTest`, `GdprHandlerTest`, `TransactionalEmailHookHandlerTest`, `SkuResolverTest`, `TransactionalEmailsPipelineTest`); local `ci:strict` green, integration evidence from the PR's CI legs.
- **CON-335 — queue janitor drains a backlog (merged #356 as main `17310a0`, shipped in 3.24.0 (2026-11-18), Erkki 2026-11-17; DECISIONS "CON-335"):** the pilot's Campaign Intelligence queue holds about 2.1 million rows (2.6 GB, mostly the 4–5 Nov CON-282 import loop), and `QueueJanitor` removed at most 20 000 rows per status a day (20 batches of 1000) — over 100 days to clear. One run (both queues + the PRO-2438 scheduler history) now deletes 1000-row batches 50 ms apart until nothing past retention is left or its 20 s budget (`RUN_BUDGET_SECONDS`) is spent; a run that stops with rows left schedules ONE follow-up of the same hook a minute later (args `QueueJanitor::FOLLOW_UP_ARGS`, skipped while one is pending — CON-285's pending-only check). `MAX_BATCHES_PER_RUN` is now a 500-per-status safety cap. A `sent` row an import queued in `smly_rec_event_queue` now goes after 7 days instead of 30 (`DEFAULT_IMPORT_SENT_RETENTION_DAYS`, filter `smaily_connect_janitor_import_sent_retention_days`; Erkki 2026-11-17): the pilot's 3.3 million loop rows are all import rows, so they clear right after the update, not in December. Import rows are found by two SQL `LIKE` patterns on the ImportRows mark (`{"import":…,"run":…}` alone, or after a catalog removal's `object`); live `sent` rows keep 30 days, `failed` rows 90, `pending` is never deleted. The merchant docs site states no queue retention, so no docs-site text changed. A failed DELETE stops that status for the run with a `delete_failed` debug line (no database text, CON-277) — the history pass used to select the same ids again after one. Unit tests on a fake clock (`tests/Unit/DB/QueueJanitorTest.php`); `tests/Integration/QueueJanitorTest.php` drains a 3,700-row backlog in one run, pins one follow-up, and pins the 7-day import / 30-day live split with the plugin's real payload shapes. Not walked on the pilot; one run removes at most about 400 000 rows (the pause allows 400 batches in 20 s; fewer on a slow database), so the pilot's backlog should clear within hours of 3.24.0, not months.
- **3.24.0 — LIVE on wordpress.org (2026-11-18).** Erkki ran `./release.sh -u sendsmaily` from the separate clone `~/smaily-release` on 2026-11-18 (SVN revision 3808255); the wordpress.org plugin API (1.2) returns version 3.24.0, active installs 2000, last_updated "2026-11-17 10:59pm GMT". Released on GitHub just before: PR #355 merged as main `94a4559`; [release 3.24.0](https://github.com/sendsmaily/smaily-wordpress-plugin/releases/tag/3.24.0) on tag `3.24.0` (target main `94a4559`); release.yml run 44194783928 green; CI asset `smaily-connect.zip` 1 096 531 B, SHA256 `b40e67b95364f774fad002fe4b6576a089dee38114e8ecbe8bff3aeeaf6f638a`, `verify-release-zip.sh … 3.24.0` on the downloaded asset → VERIFY OK. **Estonian:** Erkki approved all 38 Estonian texts of 3.24.0 (12 catalog strings, 26 docs-site units) unchanged on 2026-11-18, so the docs-site FTPS publish followed: live `https://smaily.com/connect-woo/` md5 `b64bfb5e1007f6f0838ae085b0f68556` equals `docs/site/index.html` on main `94a4559`. Erkki approved the release 2026-11-17; Linear CON-331 (the release gate) is closed; INT-285 and CON-323 have been told 3.24.0 is live. It carries everything merged after the 3.23.0 tag: #341, #343–#354 and #356 (CON-335, merged into the branch from main `17310a0`). Bump details (PR #355, branch `chore/release-3.24.0`): version 3.23.0 → 3.24.0 in ten files (13 spots: `smaily-connect.php` ×3, `package.json`, `package-lock.json` ×2, `readme.txt` Stable tag, `docs/INSTALL.md`, `tests/Unit/ConstantsTest.php`, `tests/bootstrap.php`, `tests/phpstan-bootstrap.php`, `tests/Unit/Report/ReportBuilderTest.php`, the `.pot` `Project-Id-Version`); a grep finds no other `3.23.0` pin (what is left are audit and release names in docs). `readme.txt`: a `= 3.24.0 =` changelog (several shops in one Campaign Intelligence store with a code prefix per connection, existing stores unchanged, and a shop joining a store with several shops must run 3.24.0 before its setup link is used — the engine team's ask; the payment reminder; the invitation to connect a Smaily account; the block checkout's newsletter box counts for the cart reminder at once; the classic checkout's typed or corrected email; the cutoff limit; an order with no billing email skipped; bookings and visits in the personal-data export; the queue clean-up in steps, import records kept 7 days, the table the 3.21.0 import loop left oversized emptied soon after the update (#356); contract v1.33.0) and an upgrade notice (265 characters) that repeats the setup-link rule; the payment reminder named in the description, the Smaily Public API list and the transactional FAQ, with no WooCommerce fallback; the 3.21.1 entry and notice dropped once #356's line pushed the section to 5 077 (Changelog 4 531 / 5 000 characters incl. the heading). Translations: `bin/build-i18n.sh` (host wp-cli) found one difference — the `.pot` lacked "The connection check failed (error code: %s)." (`RecEngineEndpoint::ping()`, #312), which `-et.po` already translated; added to the `.pot` by hand, the host wp-cli rewrite of both catalogs not committed. `npm run ci:strict` exit 0 on `43a7f3a` (PHPUnit unit 1934, vitest 515); on `23b17fa` the PR's CI. #356 adds no string. Release gate (re-run after #356): release.yml `workflow_dispatch` dry-run run 44193673201 on `23b17fa` (green; artifact only), ZIP 1 096 539 B, SHA256 `3ce1c89d61300caa6624d9ad74187827124db545475d8099dd87178e3df688dc`, build-hash `23b17fa`, 426 entries, `verify-release-zip.sh … 3.24.0` VERIFY OK (42 checks); the ZIP reproduced locally from the same commit (1 096 530 B), VERIFY OK; the first run 44186899758 on `43a7f3a` was green and VERIFY OK too; **Plugin Check 2.2.0 on the local ZIP: 3 ERRORS / 17 WARNINGS — exactly the accepted set** (inlined React ×3 on `dist/admin/admin.js`; the seventeen at shifted lines `QueueJanitor.php:298` (same query, moved by #356), `EventsEndpoint.php:806`, `TransactionalPayloadBuilder.php:165` / `:236`, `HookHandler.php:312`, `GdprHandler.php:719`). Row in `docs/audits/INDEX.md`.
- **CON-343 — profile fields show only the edited user's values (Urgent; merged #358 as main `2648219`, shipped in 3.24.1 (2026-11-19); DECISIONS "CON-343", LESSONS 2.34):** a reported information-disclosure issue. `Profile_Settings` chose whose values to print from `$_GET['user_id']` with no check. **Reachable in 3.24.0:** on My Account → Account details a logged-in shopper with another user's id in the address got that user's newsletter status (the only plugin field on that form since PRO-4252, and only where the checkout opt-in is on; Phone / Gender / Birthday too where a developer shows them through `smaily_connect_account_fields`, and on every store before 3.22.0). On wp-admin, `profile.php?user_id=<other>` is refused by WordPress (and WooCommerce keeps customers out of wp-admin), but a POST to that address with the user's own id in the body passed WordPress's check while the plugin read the query — a contributor got another user's Phone and newsletter status (seen on the dev site, 2026-11-19). Now the account details form always reads `get_current_user_id()`, and the wp-admin profile prints the `WP_User` WordPress passes to `show_user_profile` / `edit_user_profile`, and nothing unless the viewer `current_user_can( 'edit_user', … )`; `smaily_get_edit_user_id()` is removed. The save paths were already safe (hook-argument user + nonce). No other plugin page picks a user from the request. Integration `ProfileFieldsOwnerTest` (6 tests; 4 fail on the old code): shopper with an admin's id in the request sees only their own newsletter box and fields, own wp-admin profile, an administrator still sees and saves another user's values, a viewer who may not edit the user gets nothing; unit `ProfileSettingsStorefrontFieldsTest` +2. HTTP check on the dev site with throwaway users, before/after: Account details `?user_id=<other>` newsletter box ticked → unticked; the contributor POST leak → own values only; an administrator on `user-edit.php?user_id=<other>` still sees that user's values; throwaway users deleted. Plugin Check deferred to the release gate. Docs site unchanged (no merchant-visible change).
- **CON-344 — Elementor Pro form "Other fields" title escaped (High, pre-3.24.1 security review; merged #359 as main `bd9955f`, shipped in 3.24.1 (2026-11-19); LESSONS 2.35):** the form action's "Other fields" repeater titled each row with `{{{ smaily_field }}}`, which Elementor's template syntax prints as raw HTML — a field name typed by anyone allowed to edit the form ran as markup in the browser of every editor who opened it. The title is now `{{ smaily_field }}` (escaped, as the newsletter widget's repeater already did); the row fields keep PRO-3872's `'default' => ''`, so existing forms and "Add Item" work as before. No other `{{{` in the plugin. Unit-pinned in `FormActionTest` (escaped form, no `{{{`); seeing a name with markup in it shown as plain text in a real Elementor Pro editor is human acceptance (Elementor Pro is not in wp-env). Docs site unchanged.
- **CON-345 — public product RSS feed capped and password-protected products left out (High, pre-3.24.1 security review; merged #359 as main `bd9955f`, shipped in 3.24.1 (2026-11-19); DECISIONS "CON-345"):** the feed (`/smaily-rss-feed`, anyone can open it) took its `limit` from the address with no ceiling (`-1` = every product) and listed password-protected products. The query now asks for `has_password => false`, and `Rss::feed_limit()` decides the limit in one place: 1–100 as asked, a missing or 0 limit keeps the default 50, a negative or larger number gives 100 (`Rss::MAX_FEED_ITEMS`; the maximum is Erkki's decision, 2026-11-19). Category, order_by, order and tax_rate are unchanged, so newsletter addresses in use keep working. The Integrations step's Limit field goes up to 100 (was 250). Integration `RssFeedItemsTest` (2 tests, both fail on the old code): a protected product is absent at limits -1 / 0 / 500; 101 products give 100 at -1, 500 and 100, 50 with no limit, 7 at 7. Docs site "Product RSS feed" updated EN + ET (1–100, the 100 maximum, no password-protected products) — Estonian sentence approved by Erkki and published on the docs site with 3.24.1 on 2026-11-19.
- **CON-346 — three Low gaps of the pre-3.24.1 security review (merged #359 as main `bd9955f`, shipped in 3.24.1 (2026-11-19); DECISIONS "CON-346"):** (1) the newsletter-signup block's button colours, width and corner radius went into the wrapper's `style` through `esc_attr()` only, which does not filter CSS; now a colour takes only a hex colour or `var(--name[, #hex])` (what the editor saves: custom picker, editor defaults, theme presets), the width `auto` or a number with a unit, the radius a non-negative number — anything else gets the default — and a block with no radius raises no warning (default 0). (2) The admin-notice dismiss AJAX action dismisses only a notice id in the registry, for a user with that notice's capability; anything else is answered with an error and nothing is stored. (3) `Helper::get_current_url()` (the default return address of the newsletter shortcode, widget, block and Elementor widget) uses the store's own address (`home_url()` origin) with the request's path and query, never the client's `Host` header. Integration `NewsletterBlockButtonStyleTest` (4), `NoticeDismissTest` (3), `CurrentUrlTest` (2) — 6 fail on the old code. Docs site unchanged (no documented behaviour changed).
- **3.24.1 — LIVE on wordpress.org (2026-11-19); the security release.** Erkki ran `./release.sh -u sendsmaily` from the separate clone `~/smaily-release` on 2026-11-19 (SVN revision 3810955; `trunk/readme.txt` carries Stable tag 3.24.1 and `tags/3.24.1` is present — the plugin info API may show 3.24.0 for a while, its cache). Released on GitHub just before: PR #360 merged as main `9e73615`; [release 3.24.1](https://github.com/sendsmaily/smaily-wordpress-plugin/releases/tag/3.24.1) on tag `3.24.1`; release.yml run 44484911842 green; CI asset `smaily-connect.zip` 1 098 461 B, VERIFY OK. It ships #358 (CON-343, the information disclosure Wordfence reported in the profile fields, CVE-2026-111315) and #359 (CON-344 Elementor "Other fields" title escaping; CON-345 RSS feed: no password-protected products, at most 100; CON-346 newsletter block style validation, the notice dismissal capability check, the return address from `home_url()`). **WordPress.org deadline record:** their email arrived 3 Nov; our reply went 19 Nov — overdue, the 14-day reply deadline was 17 Nov; the patched release was due 3 Dec and shipped 19 Nov. Still open: Erkki's re-review request to the plugin team, and CON-344's human check in a real Elementor Pro editor. **Docs site:** Erkki approved the CON-345 Estonian RSS sentence, and the docs site published over FTPS on 2026-11-19: live `https://smaily.com/connect-woo/` md5 `6ccd6e6226072f8583d0704888df4a51` equals `docs/site/index.html` on main. Bump details (PR #360, branch `release/3.24.1`): Version 3.24.1 in the ten places; `readme.txt` changelog leads with the security fixes and names the RSS feed's new maximum of 100 products; `Tested up to` stays 7.1. Security delta audit over `3.24.0..bd9955f`: 0 Critical / 0 High / 0 Medium / 0 Low / 5 Info (`docs/audits/SECURITY_DELTA_AUDIT_2026-11-19_3.24.1.md`; I1 — `get_current_url()` still strips percent-encoded octets, pre-existing — is resolved by CON-348, PR #367). Release gate (2026-11-19, `1c52ca3`): local ZIP 1 118 666 B, 426 entries, VERIFY OK (42 checks); Plugin Check 2.2.0 on the built ZIP 3 ERRORS / 17 WARNINGS — exactly the accepted set; `npm run ci:strict` exit 0 (unit 1945, vitest 515); the row in `docs/audits/INDEX.md`. No admin string changed, so the CON-345 docs-site sentence was the only Estonian text of this release (approved, published).
- **CON-337 (Low; found during CON-335; merged #362 as main `8036602`, shipped in 3.25.0 (2026-11-20)):** the contact import's `[smaily-connect backfill.start]` debug line wrote the database's own error text (`wpdb_last_error=<$wpdb->last_error>`), which the CON-277 / CON-301 rule forbids — a database error can quote data. It now says only `database_error=yes|no` beside the place (`backfill.start`, `row_id`). Pinned by `BackfillJobTest::test_start_logs_a_failed_query_without_the_database_text` (a failing row-id read whose error quotes an address; the line keeps neither). Nothing stored, shown or sent changes.
- **CON-347 — the Campaign Intelligence tab says how to show recommendations in the store (merged #363 as main `2e8d8ac`, shipped in 3.25.0 (2026-11-20)):** Erkki looked for the Smaily Recommendations block and could not find it — only the online guide named it. While Campaign Intelligence is connected, the Settings tab now shows a card "Show recommendations in your store" / "Näita soovitusi oma poes" under the engine connection card (after the imports notice when one shows): the block (search "Smaily" in the block editor) or the shortcode `[smaily_recommendations]` (shown as code, kept inside the one translatable sentence), who sees the products, and "How to add it →" to `Constants::docs_url()` + `#set-recommendations`. Settings only, not the wizard step. Texts and the Estonian translations are Erkki's approved wording (2026-11-19). The three strings were added to `languages/smaily-connect.pot` and `-et.po` by hand (CON-321: the worktree is not mounted by the dev container); the next container run of `bin/build-i18n.sh` reorders them. vitest `Settings.recommendationsHint.test.tsx` (3): shown with the shortcode as `<code>` when connected, the link's `href` ends in `#set-recommendations`, absent when not connected. **Docs site:** the Recommendations block section had no anchor of its own (it was an `h3` inside `#set-integrations`), so it moved — text unchanged — into its own section `#set-recommendations` ("Recommendations block" / "Soovituste plokk") right after Integrations, with a table-of-contents entry; the four links that named the block (`#set-ci` attribution EN + ET, the privacy list EN + ET) now point there; `#set-ci` lists the new card first, EN + ET. **Estonian docs-site text approved by Erkki on 2026-11-19** (the `#set-ci` item reworded to his text; the "Soovituste plokk" heading and table-of-contents entry as they were), so the docs site can be published after the merge. How the card looks on a real screen is human acceptance.
- **CON-349 (Low; merged #365 as main `9d0e691`, shipped in 3.25.0 (2026-11-20)):** when the legacy posts-table index (CON-259) could not be added, the debug line and the stored state (`smly_plus_order_date_index` → `error`) carried the database's error text with its quoted parts masked — the CON-277 / CON-301 rule allows only the kind and the place. `LegacyOrderDateIndex::error_code()` now classifies the raw error before it is dropped: `clause_refused` (still permanent, `is_clause_refused()` unchanged), `lock_wait_timeout` or `alter_failed` (both retried a day later); the line ends `error=<code>` and the state stores the code. `redact()` is removed (no other caller); nothing else read the stored text. Unit-pinned in `tests/Unit/DB/LegacyOrderDateIndexTest.php` (a denial quoting an address leaves neither the text nor the value in the line or the state); `LegacyOrderDateIndexTest` (integration) asserts no error text, unchanged.
- **CON-348 — two Low defects (merged #367 as main `4d226b5`, shipped in 3.25.0 (2026-11-20)):** (1) `Helper::get_current_url()` (the default return address of the newsletter shortcode, widget, block and Elementor widget) cleaned the request path with `sanitize_text_field()`, which strips percent-encoded octets — a page whose address holds spaces or Estonian letters (`/%C3%BC…`) sent the shopper back to a wrong address (I1 of the 3.24.1 security delta audit). It now cleans it with `esc_url_raw()`; the origin still comes from `home_url()` only, and every caller still escapes the result with `esc_url()`. Integration `CurrentUrlTest` +1 (an encoded path and query come back unchanged; the forged-Host and absolute-target tests unchanged). Docs site unchanged (it says "Current page"). (2) The Integrations step's product RSS feed Limit field showed a saved legacy limit above 100 (e.g. 150), though the feed gives at most 100 since CON-345; a saved or typed larger limit now shows as 100, so the generated feed URL says `limit=100`. The `RssFeedSection.tsx` docblock no longer names the removed legacy settings file. vitest `RssFeedSection.test.tsx` +2 (saved 150 → 100; typed 250 → 100). Docs site unchanged (it already says 1–100). Local `npm run ci:strict` exit 0 (PHPUnit unit 1946, vitest 520); integration evidence from the PR's CI legs.
- **CON-314 — the admin screens use WordPress core's React (merged #368 as main `fbc6f5e`, shipped in 3.25.0 (2026-11-20); DECISIONS "CON-314", which supersedes the 3.23.0 inlined-React acceptance):** `dist/admin/admin.js` no longer carries React 18.3: the admin Vite pass reads `react` / `react-dom` / `react/jsx-runtime` from the globals of core's `react`, `react-dom`, `react-jsx-runtime` handles, and `admin/wizard.php` enqueues the bundle after them. admin.js 329 958 → 186 224 B raw, 94 998 → 48 959 B gzip; release ZIP 1 073 689 B (3.24.1 gate: 1 118 666 B). Plugin Check 2.2.0 on the built ZIP: **0 ERRORS / 17 WARNINGS** (the accepted set; `docs/audits/INDEX.md` row), so the release gate expects 0 ERRORS from now on (CLAUDE.md). `bin/check-bundle-scope.sh` loads admin.js against the real React globals and fails it if React is inlined again; `AdminBundleReactTest` (integration) pins the three dependencies and that core registers them (every CI leg, the WordPress 6.6.11 one included). Found on the way: where `SCRIPT_DEBUG` is on, core serves React's development build, whose `<StrictMode>` double mount left the workflow picker on "Loading workflows…" and hid the stored import run — `useWorkflows` / `useBackfillProgress` fixed and pinned under `StrictMode` (LESSONS 2.36). Walked by hand (headless browser, nothing sent: every off-site request and every plugin REST write was stopped or answered in the browser) on WordPress 7.1.5 (dev site) and 6.6.11 (WooCommerce 6.9.4, PHP 8.0, a throwaway wp-env, destroyed): wizard steps 1–6, all six Settings tabs, the "Edit design" window, English and Estonian — screen text identical to the old bundle with core's development and production React. Only difference: on 6.6 with `SCRIPT_DEBUG`, a development-build console warning about importing `createRoot` from `react-dom` (none on 7.1, none without `SCRIPT_DEBUG`).
- **After-CON-314 tidy-up (merged #369 as main `a81c740`, shipped in 3.25.0 (2026-11-20)):** (1) `admin/wizard.php` no longer tags the admin bundle `type="module"` — it is an IIFE, printed as a classic script in the footer (after its mount node; `index.tsx` also waits for `DOMContentLoaded`); `AdminBundleReactTest` +1 (footer group, no module attribute). (2) CI's gzip budget for `dist/admin/admin.js` is 75 KB (was 250 KB; the bundle is ~49 KB without React, so a bundled React coming back fails the Admin bundle job). (3) `bin/build-i18n.sh` runs in the wp-env cli container whose plugin mount is this checkout (or the one `WP_ENV_CLI_CONTAINER` names) and otherwise stops, listing the running cli containers; it used to take the first `wp-env*-cli-1` it found, which with a second wp-env running could be another checkout's. Checked with a stub `docker` (match, no match, override); not run against a real container. (4) A second `useWorkflows` instance that waited on another instance's fetch stayed `idle` when that fetch failed (pre-existing; the coalescing path kept only a success): every waiting instance now shows what the shared fetch ended with — the same error or the same list. vitest `useWorkflows.test.ts` +3 (two instances, thrown error / server error string / success; the two failures red on the old code). Local `npm run ci:strict` exit 0 (PHPUnit unit 1947, vitest 526), `npm run build:admin` incl. the bundle scope check OK; integration evidence from the PR's CI legs.
- **CON-353 — the product RSS feed sends descriptions as HTML and titles as plain text (customer report, Erkki 20 Nov; merged #375 as main `e8c6464`, shipped in 3.25.0 (2026-11-20); DECISIONS "CON-353"):** the feed (`public/template/smaily-rss-feed.php`) ran every value through `esc_html()` inside CDATA, so a description reached the Smaily email as visible tags (`<strong> Üldinfo</strong> <ul> …`) and a title as `&quot;`. The description is again the store's HTML, as up to 2a7210b (Jan 2025): `wp_kses_post( do_shortcode() )`, unescaped inside CDATA through `Rss::cdata()` (splits a `]]>`); the title is plain text (`Rss::plain_text()`: tags stripped, entities decoded, whitespace collapsed); link/guid use `esc_url_raw()` (`esc_url()` put `&#038;` into the CDATA); `lastBuildDate` is `gmdate( DATE_RSS )` (was the localized `wp_date()` with no zone) and `pubDate` `DATE_RSS` (4-digit year). Pinned by `RssFeedItemsTest` (parses the rendered feed). Open: how Smaily's 100/500-character description modes treat HTML — check in Smaily's RSS tool after release.
- **Review fixes after the banners and self-onboarding (merged #374 as main `5219029`, shipped in 3.25.0 (2026-11-20); refs CON-175, CON-350, CON-351):** security fixes from a read-only review of `a81c740..ca3862e`: (1) `readme.txt` "External services" names the two calls to intelligence.smaily.com before a connection exists — the §21 status read when an admin opens Settings or setup step 4 (at most once per 5 minutes, no personal data) and "Try Intelligence free" (shop address, the main Smaily account's subdomain, API username and password, the admin's email and language, only on the press) — and says Campaign Intelligence can also start from the plugin; (2) the §21 start request follows no redirect (`redirection` 0 — its body carries the Smaily password); (3) the Dashboard banner's static SVG logo and icons go through `wp_kses()` with a minimal SVG allowlist instead of an unescaped echo (same DOM: core's kses lower-cases `viewBox` and spaces the self-closing slash, which the HTML parser reads back identically); (4) the two key-less §21 calls no longer fire `smaily_connect_engine_api_result`, so ConnectionHealth stores nothing for the engine before a connection exists. Unit-pinned in `ClientOnboardingTest`; the kses output is asserted in `InvitationBannersTest` (integration, CI). Simplification after review, no behaviour change: one `REST\AdminSession` trait holds `admin_check()` and `admin_email()` for the console-entry, onboarding and notices routes (the notices route keeps its own no-capability text); `banner_boot()` drops a subdomain check `main_credentials()` already makes; the invitation checks the plugin's own screens before it asks whether it is due, and decides that once per request (the Dashboard's enqueue and render both asked); the admin bundle reads the banner boot once per page load (`bannerBoot()` memoised, `_resetBannerBoot()` for tests), drops the test-only `startOpen` prop and the unused `ciStartStatus` re-export, and Step 4 handles a setup exchange's success in one function for the field and the banner, with Settings passing its tab router for "Open the Smaily connection settings".
- **CON-175 — "Try Intelligence free" (merged #373 as main `ca3862e`, shipped in 3.25.0 (2026-11-20); DECISIONS "CON-175"; contract §21 v1.16.0/v1.29.0/v1.34.0):** while a store has no engine connection and a Smaily marketing account, the Campaign Intelligence banner asks `GET /rec-engine/onboarding/status` (`REST\OnboardingEndpoint`) after the page loads; the server reads the engine's §21 status (3 s, one attempt, kept 5 minutes in the transient `smly_rec_onboarding_open`) and anything but `start_open: true` keeps **Contact Smaily**. On `true` the button is **Try Intelligence free**: `POST /rec-engine/onboarding/start` calls §21 from the server with the main Smaily account's login (`ReportBuilder::main_credentials()`; the password never reaches the browser, an option, a queue row or a log line), opens the engine's start window in a frame over the admin (https admin on the shop's origin) or a new window, and takes the setup link the window posts — engine origin only — to the existing setup-exchange route, so the host allow-list, `account_mismatch`, the connection prefix and the imports on connect apply unchanged. Refusals show in the banner with §21's texts (401 login, 403 → the upsell, 404 → Contact Smaily, 409 → Open console, 502/429/no answer → try again shortly). **Tests:** mock engine `GET /api/v1/onboarding/status` + `POST /api/v1/onboarding/start` (setters `set_onboarding_open()`, `set_onboarding_start_status()`, `set_onboarding_console_url()`, `set_onboarding_frame()`), `tests/Integration/OnboardingTest.php`, unit `OnboardingEndpointTest` + `ClientOnboardingTest`, vitest `IntelligenceStart.test.tsx`. **Live:** the start is switched off in production, so no walk; the one read-only status call from the dev cli container (2026-11-20) answered `200 {"start_open": false}`, `Cache-Control: public, max-age=300`. Merchant docs (step 4, EN + ET) updated; 14 new admin strings with Estonian; the ET texts not taken from §21 await Erkki's proofread before the docs publish.
- **CON-350 follow-up — the Contact Smaily button books a consultation (Erkki 20 Nov; merged #371 as main `c77b97c`, shipped in 3.25.0 (2026-11-20); DECISIONS "CON-350 / CON-351" update):** the Campaign Intelligence banner's button opens `https://smaily.com/consultation/` (`SMAILY_CONSULTATION_URL` in `admin/src/lib/links.ts`); every other support link keeps `https://smaily.com/help/`. Merchant docs (EN + ET) updated; the ET sentence awaits the usual proofread before the live publish.
- **CON-350 + CON-351 — the invitation banners (marketing's design, GMS-52; merged #370 as main `4eeb169`, shipped in 3.25.0 (2026-11-20); DECISIONS "CON-350 / CON-351"):** one HTML/CSS banner (`admin/src/components/banners/PromoBanner.tsx`; the Dashboard copy is PHP + `admin/css/smaily-connect-banner.css`), every word a translatable string, EN + ET. **Campaign Intelligence (CON-350):** replaces the "€250 a month … Contact Smaily to activate it" introduction; on wizard step 4 and the Campaign Intelligence tab (always, above the setup link field) and on top of the other Settings tabs (Dismiss → back in 30 days, `NotificationManager::CI_BANNER_KEY`, closed through the new admin route `POST /notices/dismiss`, nonce + `manage_options`). Invitation button **Contact Smaily** → `https://smaily.com/help/` (the plugin's existing support link; the old intro had no link); "Try Intelligence free" is translated but shows only when `ciStartOpen()` returns true — false until the engine's INT-298 signal exists (CON-175 wires it). A store whose Smaily account's last answer was 227 (`ConnectionHealth`) sees the upsell instead: "Requires a paid Smaily plan" + **Log in to Smaily** → `https://<subdomain>.sendsmaily.net/`. Connected to Campaign Intelligence → no banner. **Smaily invitation (CON-351):** on the WordPress Dashboard a full banner (on `admin_notices`, screen `dashboard`, classed `notice`) replaces the one-line notice; closing either dismisses both for 90 days (`INVITE_KEY`); on the plugin's own screens the one-line notice is not printed and wizard step 1 (and Settings → Connection) shows the React banner, which cannot be closed; other admin screens keep the one-line notice, now with Tanel's text. ET: "Connect your Smaily account" now reads "Ühenda oma Smaily konto" everywhere (also the step 1 heading). `InvitationBannersTest` (integration) + vitest pin the states. Screenshots EN/ET: `~/Downloads/smaily/connect-woo-screens-con350/`. **Not done:** the Estonian docs sentences need Erkki's proofread before the docs site is published.
- **Done (2026-11-19; merged #364 as main `914adbc` before 3.25.0 — dev tooling, nothing in the ZIP):** the snapshot guard (`bin/lib-smly-snapshot.sh`) now also saves and restores the dev site's Smaily settings that `EnvScrub::reset()` deletes (credentials, setup flag, sync and cart options), beside `smly_rec_*`, after every wrapper run and on `--restore-only` (CLAUDE.md, the `smly_rec_*` guard note). The dev site currently holds the suite's fixture Smaily credentials, so no settings snapshot exists until a real Smaily account is entered there.
- **CON-68 — fields shown at My Account registration are saved (merged #366 as main `f931884`, shipped in 3.25.0 (2026-11-20)):** since PRO-4252 Gender, Phone and Birthday are hidden at registration unless a developer shows them through `smaily_connect_account_fields`, and when shown they were never saved: `smaily_save_wc_account_fields()` checks the account-details nonce, which the registration form does not carry. New `Profile_Settings::smaily_save_registration_fields()` on `woocommerce_created_customer` checks the `woocommerce-register` nonce (as the PRO-3406 newsletter path does) and saves, for the new customer, only the filled fields whose `hide_in_registration` is false — never the newsletter box, which keeps its own path, so no new opt-in or welcome. By default (no filter) registration saves what it saved before. The account-details path is unchanged. Evidence: three `SubscriberFieldFormsTest` cases (saved + later account-details edit; empty and registration-hidden fields write nothing; default saves nothing) — red on the old code.
  - **CON-68 follow-ups (not done):** the contact-sync row that `user_register` queues is built before `smaily_save_registration_fields()` stores the fields, so where a registration is synced without a newsletter tick Smaily gets phone/gender/birthday only at the customer's next update; the comment in `tests/Unit/Integrations/WooCommerce/ProfileSettingsStorefrontFieldsTest.php` (~:225) says "the merchant docs" name the filter, but only `docs/API.md` does; and the `smaily_connect_account_fields` row in `docs/API.md` does not say which storefront forms save a field that is shown again (checkout saving not checked).
- **3.25.0 — LIVE on wordpress.org (2026-11-20).** Erkki ran `./release.sh -u sendsmaily` from the separate clone `~/smaily-release` on 2026-11-20 (SVN revision r3813383; `trunk/readme.txt` carries Stable tag 3.25.0 and `tags/3.25.0` is present; the wordpress.org plugin API (1.2) returns version 3.25.0). Released on GitHub just before: PR #376 merged as main `15082ad`; [release 3.25.0](https://github.com/sendsmaily/smaily-wordpress-plugin/releases/tag/3.25.0) on tag `3.25.0`; release.yml run 44713319474 green; CI asset `smaily-connect.zip` 1 074 278 B, VERIFY OK. It ships #361–#375 (bullets above): CON-337 and CON-349 (no database error text in a log line or stored state), CON-347 (the "Show recommendations in your store" card), the #364 snapshot guard (dev tooling), CON-68 (registration fields saved), CON-348 (encoded return path; RSS Limit field capped at 100), CON-314 (the admin bundle on core's React) and the #369 tidy-up, CON-350 / CON-351 (the invitation banners) and #371 (the consultation link), #372 (contract v1.34.0), CON-175 ("Try Intelligence free" self-onboarding — hidden until the engine's §21 status says open; production answers `start_open: false` today), #374 (the review fixes) and CON-353 (the RSS feed sends descriptions as HTML again, titles as plain text, RSS dates). **Gate:** security delta audit over `3.24.1..e8c6464` 0 Critical / 0 High / 0 Medium / 0 Low / 6 Info (`docs/audits/SECURITY_DELTA_AUDIT_2026-11-20_3.25.0.md`; I3 — a control character breaks the feed XML — is a backlog candidate); Plugin Check 2.2.0 **0 ERRORS / 17 WARNINGS** — the first 0-error gate under Plugin Check 2.2.0, since CON-314 removed the inlined React. **Docs site:** published over FTPS on 2026-11-20: live `https://smaily.com/connect-woo/` md5 `d9a1a5db61777e7a4a6f1b6798020dff` equals `docs/site/index.html` on main.
- **Contract sync v1.34.0 → v1.37.1 (2026-11-26; merged #378 as main `2956661`, shipped in 3.26.0 (2026-11-26); engine `63c02d1`, INT-282 / INT-307 / INT-283):** `docs/RECENGINE_API_CONTRACT.md` is byte-identical to engine `63c02d1` (md5 `d8b1537830a435f2ca17820668056f83`; engine main `12748cd` carries the same file, `bin/check-contract-staleness.sh` OK against engine main); `Contract staleness` was red daily on main since 2026-11-21. Five engine versions: v1.35.0 — §6c `POST /api/v1/ingest/stock-alerts` (a shopper's back-in-stock request, switched on 2026-11-20), the endpoints-map key `ingest_stock_alerts`, §8 `stock_alert_requests`, §9 `records_removed.stock_alert_requests`; v1.36.0 — price groups, §3 `group_prices` and §4 `price_group` (switched off, accepted and ignored); v1.36.1 (wording) — every §5 amount is in the store's default currency, an order in another currency is converted at its own rate; v1.37.0 — a customer without an email (§4 `external_id` / new `loyalty_id`, §5 `customer_external_id` / `customer_loyalty_id`, §7 by `customer_external_id`; switched off), new §8b–§10b `POST /api/v1/gdpr/{export,delete,opt-out}` with endpoints-map keys `gdpr_export` / `gdpr_delete` / `gdpr_opt_out` (§8–§10 keep working, deprecated), §8 `identifiers` and `export_metadata.identifier_kind`, §9 `records_removed.identifiers`; v1.37.1 (wording) — a reconnect reuses a prefix by the shop's origin and path, one GDPR limit of 10 requests per 60 s. **Follow-through:** every field the plugin sends stays valid and every answer it parses keeps its shape (new endpoints-map keys are on `intelligence.smaily.com`, so the setup exchange's host check passes them; the new error-object fields are additive; the plugin's §10 opt-out is one call per shopper action, under the GDPR limit). The one change the plugin reads today is the §8 export answer: the WordPress personal-data exporter (`Privacy\GdprHandler`) lists the engine arrays by name, so it now exports each `stock_alert_requests` row ("Back-in-stock requests (Campaign Intelligence)") and each `identifiers` row ("Customer identifiers (Campaign Intelligence)"); the mock answers one row of each and counts them in the delete answer, `RecEngineGdprTest::test_export_includes_back_in_stock_requests_and_customer_identifiers` pins the export, `docs/DATA_MODEL_GDPR.md` lists the data; `customer.price_group` rides the customer record unchanged. **Not built here (recorded only):** price groups (CON-382), one currency per store — the plugin sends each order's own `get_currency()` and amounts, so a multi-currency store diverges from v1.36.1 (CON-422), customers without an email / `loyalty_id` / §8b–§10b (CON-411), the back-in-stock button and §6c relay. Docs site unchanged.
- **CON-439 — a guest's checkout tick always reaches Smaily (2026-11-26; merged #379 as main `932865f`, shipped in 3.26.0 (2026-11-26); DECISIONS "CON-439"; Erkki 2026-11-26):** the "Sync guest-order contacts too" switch (`smly_plus_contact_sync_include_guests`) no longer stands in front of the newsletter box. `ContactAudience::should_sync_order_email()` sends a guest who ticked the box in every mode (consent and checkout-only as subscribed, `is_unsubscribed = 0`; legitimate interest without a status, as before); the switch adds only guests who did not tick, under legitimate interest alone — `ContactSyncMode::include_guests()` answers false outside legitimate interest (the stored value is kept), and Settings / the wizard show the switch only for "All customers", labelled "Also sync guest buyers who did not tick the newsletter box" (new `.pot` / `-et.po` entry). **Estonian approved by Erkki on 2026-11-26**, with one change: the ET docs-site halves name the switch by its Estonian label ("Sünkroniseeri ka need külalisostjad, kes ei märkinud kassas uudiskirja linnukest") instead of the English one. The block checkout syncs the order contact in the processed hook (tick read from `_smaily_newsletter_optin`), so an account created at that checkout is not sent a second time as a guest. Checkout-only and registered customers unchanged; the welcome follows (a ticking guest now gets it with the switch off — approved). Ticks made before the change are not re-sent (the classic checkout stores no tick on the order; neither the contact import nor the daily refresh walks guest orders). Evidence: `GuestCheckoutTickTest` (integration, 11 cases, classic + block, red on the old code for the switch-off ticks), `WelcomeTriggerAudienceTest` (guest tick welcomed in every mode), unit `ContactAudienceTest` / `ContactSyncModeTest` / `HookHandlerTest`, vitest `Step2Subscribers.guestSwitch`. Merchant docs (EN + ET), `docs/CONTACT_SYNC_MODES.md` and `readme.txt` updated. Integration run on legacy storage locally; HPOS is the CI leg.
- **CON-441 — the setup's Connect step counts the fallback account in Mode A (2026-11-26; merged #380 as main `2ff4d99`, shipped in 3.26.0 (2026-11-26); DECISIONS "CON-441"; Magento's question after CON-417):** reproduced — in the account-per-language mode (Mode A, more than one language) the step shows no shared account, and Continue looked only at the shared account's test (`smailyConnection`), so a passed test of the fallback language account left the step locked unless a main account was saved and verified earlier; the save route would also have refused it (no main account). `Wizard.tsx`'s new `mainAccount()` is, in Mode A, the fallback account once its test passed, else the shared account: its test unlocks Continue, the step rail and Finish, and the Connect save sends its credentials as `smailyCredentials` (stored as the main account). Single account, Modes B/C and a Mode A store with a verified saved account are unchanged; another language account's test alone does not unlock. Evidence: vitest `Wizard.connectGate.test.tsx` (single account, Mode A with a verified saved account, Mode A with the fallback account, Mode A with a non-fallback account) — the fallback case red on the old code. Docs site Step 1 (EN + ET): one new paragraph, **Estonian approved by Erkki on 2026-11-26**. No `.pot` change (no new UI string).
- **CON-395 — a retried contact sync never undoes a newer delivered subscription change (2026-11-26; merged #381 as main `f3fa5c4`, shipped in 3.26.0 (2026-11-26); Erkki approved its Estonian 2026-11-26; DECISIONS "CON-395"; part of CON-431, PrestaShop parity with its fork commit 588d40e):** reproduced — a subscribe (`is_unsubscribed` 0) whose delivery failed and waited for its retry, then an unsubscribe that was delivered: the retry marked the shopper subscribed in Smaily again (`StaleContactSyncTest`, red on the old code). New `Smaily\StaleSubscription::is_stale()` — the one rule: a `contact.sync` that subscribes is stale once a later row (higher id) of the same contact (`contact_key`) carrying a status of its own was delivered (`sent` with a `sent_payload`, read by the new `EventQueue::later_delivered_payloads()`); queue data only, no call to Smaily. The Flusher asks it at every attempt and closes a stale row as skipped (reason `stale_subscription`; the Event Log reads it skipped with the sentence "The shopper has since changed their newsletter subscription, and the newer choice already reached Smaily.", the Sent filter leaves it out); the Event Log's Retry of such a failed row answers 409 `contact_sync_retry_refused` with a plain message, and the list hides its Retry (`retry_refusal`); "Retry all failed" revives it and the Flusher skips it. An unsubscribe is always sent; a data sync and the purchase marker are never stale; other rows unchanged. Evidence: `StaleContactSyncTest` (integration, real hooks + queue + Flusher + Event Log routes: the skip, the refusal, a late unsubscribe still delivered, a subscribe with no newer delivered change still sent), `FlusherTest` (3 cases), vitest `EventLog` (the sentence). Two new strings in `.pot` / `-et.po`; merchant docs (EN + ET, "Failed events & retry") — **Estonian approved by Erkki on 2026-11-26**, with one change: "ostja" instead of "ostleja" in the `-et.po` strings and the ET docs-site paragraph. Integration run on legacy storage locally; HPOS is the CI leg.
- **Contract sync v1.37.1 → v1.37.2 (2026-11-26; merged #383 as main `3a49126`, shipped in 3.26.0 (2026-11-26); engine `09bebd7`, INT-154):** `docs/RECENGINE_API_CONTRACT.md` is byte-identical to engine `09bebd7` (md5 `1a34ceae90cc2d23b56f5782126ce56f`, the latest engine main commit touching the file; `bin/check-contract-staleness.sh` OK); `Contract staleness` went red again after the v1.37.1 sync. A PATCH, status only: the store's own test send (§19 `POST /api/v1/automations/{key}/test-send`) and its real-sends switch (§20 `POST /api/v1/automations/{key}/go-live`) are live since 2026-11-26, the setup exchange returns their endpoints-map keys `automations_test_send` / `automations_go_live` (§1), §12 `notice` (`starts_when_sender_verified`) is served, and §22's design-page test send is live for engine emails. **Follow-through:** no shape change. The two new map keys are `https://intelligence.smaily.com/…/{key}/…` URLs, which `SetupExchange::is_allowed_engine_url()` accepts as it accepts `automations_setup_link`, so a connect stores them; the plugin calls neither endpoint and does not read `notice`. The integration mock's setup-exchange answer now returns both keys, as the live engine does. **The go-live conflict question:** none since CON-172. The settings save never sends `test_mode: false` (and the engine never acts on it, §13), and it sends `test_mode` only as `true` when the merchant presses "Back to test mode" — which per §13 switches real sends off also after a §20 go-live, as the merchant asked; `test_emails` and `automation_map` go only when the merchant changed them (or the screen converted the map). So a save never undoes a go-live made on the engine's setup page. **Not built here (recorded only):** a "Send test email" button (§19) and a "Go live" / "Stop real sends" switch (§20) on the Campaign Intelligence automations screen; until then "Activate for real…" stays a request on the plugin's screen and real sends start through a Smaily operator, as the docs site says, or on the engine's setup page (§17), which the docs site does not mention yet.
- **CON-449 — storefront recommendations show as a product grid with a button on any theme (2026-11-26; merged #382 as main `6ae70e4`, shipped in 3.26.0 (2026-11-26); DECISIONS "CON-449", which supersedes PRO-3788's "no plugin stylesheet"; Erkki's decision 2026-11-26):** on MiuMjau (Avada) the cart page's "Recommended for you" showed one card per row, a ~210 px image and no button. (1) `StorefrontRecommendations::placeholder()` also enqueues the static `public/css/smaily-connect-recommendations.css` (plugin version as `ver`), every selector inside `:where()` under `.smaily-connect-recommendations` — zero specificity, so a theme's product-grid rules win; floats as WooCommerce's own grid: four across, two at 768 px and below, image filling the card; the cards carry WooCommerce's `first` / `last` row classes. (2) Each card has a button: a product WooCommerce adds straight from a list (`supports( 'ajax_add_to_cart' )`, purchasable, in stock) links to the cart page with `add-to-cart=<id>` + the card's `smaily_rec` / `smaily_ctx=storefront`; any other product gets the card's attributed product-page link; WooCommerce's own text and label (`add_to_cart_text()` / `add_to_cart_description()`), so no new strings; a plain link, without WooCommerce's AJAX classes and data attributes. (3) `LandingCapture` also captures on `woocommerce_add_to_cart` (once per request), because WooCommerce's redirect-after-add exits on `wp_loaded`, before `template_redirect`. `bin/verify-release-zip.sh` requires the stylesheet. Integration `StorefrontRecommendationsRenderTest` +4 (stylesheet enqueued with the plugin version; button = cart-page add with the attribution, no `ajax_add_to_cart`; out-of-stock product → the card's link; WooCommerce's own `WC_Form_Handler::add_to_cart_action()` with the button's query writes the same cookies as the card link's landing before the redirect point; red with the new hook removed). Local `npm run ci:strict` exit 0 (PHPUnit unit 1967, vitest 562); full integration suite in a throwaway wp-env 739 tests OK, 1 skipped (the HPOS-only test), legacy order storage — the HPOS leg is CI's. Docs site EN + ET: a "What it looks like" / "Välimus" paragraph in the Recommendations block section; Erkki approved its Estonian paragraph on 2026-11-26 with one change (the sentence on the button's purchase now reads "Nupu kaudu tehtud ost loetakse soovituse ostuks samamoodi nagu kaardi kaudu tehtud ost."). Human check after release: MiuMjau's cart page shows the grid and the buttons, and a purchase from the button is credited to the recommendation.
- **CON-354 — the engine customer row carries the Smaily contact's language (High; 2026-11-26; merged #384 as main `a03a62e`, shipped in 3.26.0 (2026-11-26); Erkki approved its Estonian 2026-11-26; DECISIONS "CON-354"):** the §4 customer row took `language` from `get_user_locale()` (the WordPress profile locale — the admin-UI language), so on multilingual stores few customers had a language in the engine (2026-11-20: MiuMjau 5 of 6,252, Nanomaxi 405 of 9,048) and Russian- or Latvian-speaking customers got recommendations in the store default. `CustomerPayloadBuilder` now reads it only through `ContactLanguageResolver::for_user()` — the contact sync's rule (preferred-language meta → latest order's `wpml_language` → multilingual default → site locale; two-letter code; clamped to the active languages) — and leaves the field out when the resolver returns `''`. Every §4 path (live hook, a buyer's order, the customers import, the login job) builds through it at send time. **What a store runs:** nothing new — existing customers get their language on the next Customers import ("Import now" on the Customers row, the only way to reach everyone at once) or on their own next re-send (an order, an account change, a login with consent); no readme.txt entry yet, the changelog is written at the release bump. **Guests:** the plugin sends no §4 row for a guest buyer (the customer scope, the live hook and the import walk WordPress users only; §4 says "Guest buyers arrive with their orders"), and §5 defines no order-level language field, so a guest's language cannot reach the engine — an engine ask, not built. Unit `CustomerPayloadBuilderTest` (preferred language `en_GB` → `en`; latest order language; store default; an inactive language → the default; `get_user_locale` never called; omitted when nothing resolves); integration `RecEngineCustomersTest` +2 (a buyer's order re-sends the customer with the order's `lv`; the language is left out when the resolver answers `''`), `RecEngineCustomerBackfillTest` +1 (the import sends `ru` from the preferred language, `lv` from the order and the store default `et` for a user whose profile locale is `en_US`). Red without the fix: with the old builder the three new integration tests fail. Local `npm run ci:strict` exit 0 (PHPUnit unit 1970, vitest 562). Full integration suite in a throwaway wp-env from this worktree, legacy order storage: 742 tests, 7 failures + 7 skipped, all in the block / bundle render tests whose gitignored builds this checkout does not have (CLAUDE.md, the Mac wp-env note) — none touches the customer path; the touched classes' tests (customers, customers import, login merge, GDPR, import pace) 59 tests OK. The HPOS leg is CI's. Docs site EN + ET: one paragraph under "Language routing" / "Keele suunamine" — **Estonian approved by Erkki on 2026-11-26**. Human check after release: on MiuMjau and Nanomaxi, after one Customers import, the engine's customers carry their languages.
- **CON-455 — the store owner sends a test email and turns test mode off and on from the plugin (High; 2026-11-26; merged #385 as main `41d2f6c`, shipped in 3.26.0 (2026-11-26); DECISIONS "CON-455", which supersedes the request flow of CON-172 and PRO-3707; Erkki's design 2026-11-26):** contract v1.37.2 made §19 (test send) and §20 (the real-sends switch) live; the automations screen only recorded a request ("Activate for real…") that never left the plugin. Each Campaign Intelligence email card (Settings / setup → WooCommerce → Campaign Intelligence automation workflows) keeps its on/off tick and now has a **Test mode** switch, on by default and worded as test mode on/off, never as starting the automation. While it is on: "The email goes to test addresses only.", the test-address list as before, and **Send test email** with an address field (the signed-in admin's own email by default, from the new boot key `adminEmail`) and the note "This address is added to the Smaily list as a test contact." — one §19 call with the typed address and the store's default language (`ContactLanguageResolver::for_guest()`). Turning it off opens a dialog ("Turn off test mode?", the email's name, up to 10, then 25 and 50 emails a day; "Turn off test mode" / "Cancel"); confirming sends §20 `{live: true, confirmed: true, switched_by: "<WordPress user id>"}` (§20 types `switched_by` as a string); a 409 `go_live_blocked` lists the blockers in the plugin's words and test mode stays on. Turning it back on sends `{live: false}` at once, no dialog. After every call the card re-reads §12 and shows the `setup[]` state: "Sending to real customers · up to N emails today" (`daily_limit`), "Stopped" with "Smaily reviews this stop before the email can send again.", and the `starts_when_sender_verified` notice; an unknown blocker or reason reads "Setup is not complete.". Refused test sends (409 `not_ready` with its reasons, 409 `sender_refused`, 429, 502 `smaily_unavailable`) are worded by the plugin, and nothing retries by itself. Removed: "Activate for real…", the "Waiting for Smaily's confirmation" state, `realSendsRequested`, and `test_mode` from the save (the save never sends it now). Server: `REST\AutomationSendsEndpoint` — `POST /rec-engine/automations/test-send` and `/rec-engine/automations/go-live` (signed-in admin, `wp_rest` nonce, `manage_options`, gated on `sending_allowed()`; `live: true` refused without `confirmed: true`; the address checked with `is_email`, never stored or logged; the engine's codes only, never its message text, CON-301) on `Client::automation_test_send()` / `automation_go_live()` — map keys `automations_test_send` / `automations_go_live` with `{key}` substituted, fallback `/api/v1/automations/{key}/test-send|go-live` for a connection made before 2026-11-26; ONE attempt (a retried §19 502 could send a second email). Plugin and transactional emails have neither control (the section lists §11 catalogue emails only; the engine answers 404 `unknown_automation` otherwise). The mock plays §19 / §20 (`set_automation_send_answer()`, `set_automation_setup()`, `automation_send_requests()`) and §12 `setup[]`. Evidence: integration `AutomationSendsTest` (13 cases: one call with the typed address and the store language, nothing keeps it; each refusal; 502 and 429 after one call; 404 for `plugin.welcome`; `not_confirmed`; the go-live body with the user id and the §12 re-read; `live: false`; blockers; fallback paths; `tenant_inactive`), unit `ClientAutomationsTest` +2, vitest `EngineAutomationsSection` "test mode and the test email" (9 cases under StrictMode), `engine-automations` / `wizard-reducer` / `Settings.engineAutomations` updated. Integration in a throwaway wp-env from this worktree, legacy order storage: `AutomationSendsTest` with `RecEngineAutomationsTest`, `EmailDesignsTest` and `ConsoleEntryTest`, 53 tests OK; the no-retry case goes red with a two-attempt client. Local `npm run ci:strict` exit 0 (PHPUnit unit 1972, vitest 565). The HPOS leg is CI's. The screen was also checked on that env with the engine routes answered in the browser (test mode, the dialog, the live state, a blocked switch). Docs site EN + ET: the "Real sends are switched on by Smaily" note is replaced by "Send a test email and turn test mode off" / "Saada testkiri ja lülita testrežiim välja", and the Test mode bullet — **the Estonian paragraphs and the 29 new `-et.po` strings: approved by Erkki as written on 2026-11-26, published on the docs site the same day** (added to `.pot` / `-et.po` by hand, CON-321; 10 obsolete entries removed; `msgcmp` OK). `readme.txt`: one external-services line (the typed test address, the store language and the admin's WordPress user id). Not walked against the real engine (the dev site is connected to a real tenant). **Follow-up (Erkki's cross-connector decision, 2026-11-26; branch `erkki/con-455-test-design-note`):** under the test-contact note the card also says "The test shows the design your Smaily workflow holds." (same styling; ET "Test näitab kujundust, mis on sinu Smaily töövoos.", added to `.pot` / `-et.po` by hand; the docs-site paragraph EN + ET has the same sentence; vitest asserts it) — **the Estonian: approved by Erkki as written on 2026-11-26, published on the docs site the same day.** Human check after release: on the sandbox tenant, a real test send reaches the typed inbox and the address appears in the Smaily list as a test contact; turning test mode off and back on shows the live state with its daily limit, and the engine's audit has the switch.
- **CON-386 — the first-order email follows the contact-sync mode's consent rule (High; 2026-11-26; merged #386 as main `b57f887`, shipped in 3.26.0 (2026-11-26); DECISIONS "CON-386"; Erkki's cross-connector decision CON-381, 2026-11-20):** the first-order email went out for every registered customer's first order in all three modes with no consent check, and Smaily created a non-contact buyer as a subscribed contact. The abandoned-cart reminder's rule (CON-196) is now one class, `Smaily\AutomationConsent::refusal()`, which `CartFlusher` and the main `Flusher` both call (`CartFlusher::REASON_*` are aliases of it): Smaily's contact is read from the "default" account before every first-order email; unsubscribed in Smaily → nothing in any mode (`unsubscribed`); "All customers" → otherwise sent; "Subscribers only" / "Checkout opt-in only" → sent only with the account's `user_newsletter = 1` (consent mode only), the newsletter box ticked at this order's checkout, or a subscribed Smaily contact, else `no_marketing_consent`. The gate runs before the workflow is found, so a stopped email makes no discount code. A stopped row closes as skipped with the reason (Event Log "skipped" with the reminder's two sentences, out of the Sent filter); a failed read waits and is retried. The first-order row carries `user_id` and, when ticked, `newsletter_optin` (classic from the posted box, block from `_smaily_newsletter_optin` — the block processed hook now reads the tick before it queues the email). Welcome and reminder behaviour unchanged; independent of the "Sync contacts to Smaily" switch. Evidence: integration `FirstOrderAutomationPipelineTest` +15 (real hooks + queue + Flusher + Event Log route, Smaily answered at `pre_http_request`: all customers sends to an unknown address; an unsubscribed contact gets nothing in each mode; each consent mode skips a buyer with no consent, sends on a classic tick, a block tick and a subscribed Smaily contact; consent mode sends on the store record, checkout-only does not; a 503 read leaves the row pending with one attempt, the retry sends) — the 7 skip / retry cases are red with the gate removed; `AutomationMarkerPipelineTest` / `AutomationDiscountCodeTest` answer the contact read now. Unit `FlusherTest` +14, `HookHandlerTest` +2. Local `npm run ci:strict` exit 0 (PHPUnit unit 1986, vitest 562); touched integration classes (first order, automation marker, discount code, cart consent, cart pipeline, stale contact sync) 97 tests OK in a throwaway wp-env, legacy order storage — the HPOS leg is CI's. No new UI strings. Docs: `CONTACT_SYNC_MODES.md` § 6.2; docs site EN + ET — the Step 3 "First order" line and a new "Who gets the first‑order email" / "Kes saab esimese tellimuse kirja" note under Automations; **the Estonian text: approved by Erkki as written on 2026-11-26, published on the docs site the same day.** Human check after release: on a consent-mode store, a new customer's first order without the box ticked shows a skipped first-order row in the Event Log and no new Smaily contact.
- **CON-427 — a variable product's browse and cart events name a key that has a catalog row (Medium; 2026-11-26; merged #387 as main `074d925`, shipped in 3.26.0 (2026-11-26); DECISIONS "CON-427"):** the catalog sends a row per variation and none for a variable product's parent, but the product page view and a cart event whose button names only the parent were keyed `woo-<parent_id>`, so they joined nothing (contract §3 "Same key from every path"; §6 has no parent-level key). WooCommerce's own mini-cart remove link names the parent for every variation line. (1) `StorefrontBeacon::product_context()` keys a variable product on its default variation — the published one WooCommerce's `find_matching_product_variation()` returns for the default attributes — else the first published variation in the catalog's order (menu order, then id); a disabled (private) variation is never chosen; no published variation → the parent key as before. (2) `BeaconEndpoint` keys a `cart_add` / `cart_remove` that names a variable parent on the last line of that product in the shopper's cart (`cart_add`) or in the lines WooCommerce keeps after a removal (`cart_remove`), read from the shopper's WooCommerce session row (`WC_Session_Handler::get_session_cookie()` + `get_session()`) — never by starting a WooCommerce session in the relay, which would delete a logged-in shopper's session (no REST nonce there); nothing found → the parent key as before. A simple product or a variation id keeps its key; every key goes through `SkuResolver`. No JS change, no contract change, no user-visible string. Evidence: unit `StorefrontBeaconTest` +4 (default variation; first published with a private one skipped; no published variation keeps the parent; a variation keeps its key); integration `StorefrontBeaconTest` +2 (real variable product: default attributes → that variation; no default and the first variation private → the second), `RecEngineBrowseProxyTest` +3 (a real session row and signed cookie: `cart_add` naming the parent → the last cart line's variation; `cart_remove` → the removed line's variation; no session → the parent key). Local `npm run ci:strict` exit 0 after merging main (PHPUnit unit 1992, vitest 577); `RecEngineBrowseProxyTest` + `StorefrontBeaconTest` 43 tests OK (3 skipped: storefront bundles not built) in a throwaway wp-env from this worktree, legacy order storage — the HPOS leg is CI's. Not walked in a real browser. Human check after release: on a store with variable products, the engine receives `product_view` and mini-cart `cart_remove` events keyed `woo-<variation_id>`.
- **CON-431 (settings) — an account change removes its workflows, Settings stays open, a subdomain is one plain name, refused contacts are kept in the Event Log (Medium; 2026-11-26; merged #389 as main `91d3551`, shipped in 3.26.0 (2026-11-26); DECISIONS "CON-431 (settings)"; Erkki's cross-connector rule CON-397; part A, privacy requests, is PR #388, open):** (1) `SettingsEndpoint::save_connection()` removes the automation-mapping rows of every account key whose stored subdomain the save replaces (`default`, a language account, `transactional`; another API user of the same subdomain keeps them) and, when the save leaves Mode A, the rows of every language account; a replaced default account also clears the abandoned-cart reminder's legacy autoresponder id. The answer names the account keys (`workflowsRemoved`), the page drops those rows from its state and forgets the replaced accounts' workflow lists. Settings (Connection Save) and the wizard (Connect step Continue) ask first with a confirm naming the automations; Cancel saves nothing. A welcome / first-order / abandoned-cart row with no workflow now closes as skipped with reason `no_workflow` ("No workflow is chosen for this email."). (2) Settings no longer disables the Contacts / WooCommerce / Campaign Intelligence tabs: a failed connection test shows "The Smaily connection does not work: <reason>" on top, with **Fix the connection** off the Connection tab; the wizard's gate is unchanged. (3) New `Settings\Subdomain` (PrestaShop's rule): `https://x.sendsmaily.net/…` / `x.sendsmaily.net` → `x`; anything that is not one DNS label is refused on save (field errors `subdomain`, `perLanguageAccounts.<key>.subdomain`, `transactionalCredentials.subdomain`, shown under the field) and on the connection test. (4) The contact import writes one Event Log row per contact Smaily refused (`contact.import`, user id, skipped `import_refused`, the plugin's text with Smaily's code as note — no address); the panel says "N contacts were refused by Smaily — see the Event Log for the reasons." with a link and keeps its list of 20. (5) Multisite shops sharing an account with different consent modes: not built — returned as a follow-up (needs a lookup across every network site's options). Evidence: unit (`SettingsEndpointTest`, `TestConnectionEndpointTest`, `BackfillJobTest`, `FlusherTest`, `CartFlusherTest`), vitest (`workflow-removal.test.ts`, `Settings.workflowRemoval.test.tsx` under StrictMode, `Wizard.workflowRemoval.test.tsx`, `Settings.integration.test.tsx`, `Step2Subscribers.backfillCopy.test.tsx`), integration (`SettingsAccountChangeTest`, `ContactBackfillAudienceTest`). **Estonian approved by Erkki as written on 2026-11-26, published on the docs site the same day:** 8 new `-et.po` strings and the three docs-site Connection paragraphs + the contact-import sentence (EN+ET); 4 obsolete strings removed from `.pot` / `-et.po` by hand (CON-321), full regeneration left to a container run. Engine-run (Campaign Intelligence) automations keep their workflow ids in the engine's config — not touched.
- **CON-431 part A — the engine's privacy requests stay within its limit and are never dropped (Medium; 2026-11-26; merged #388 as main `372297f`, shipped in 3.26.0 (2026-11-26); DECISIONS "CON-431 (privacy requests)"; Erkki's cross-connector rule CON-397, 2026-11-26):** the eraser's §9 delete and ProfilingConsent's §10 opt-out / opt-in were sent inside the request that made them (an admin's erasure, a shopper's My Account save, any request whose profiling read-back said "opted out"), with an in-request retry that waited out a Retry-After, and a failure was dropped with a debug line; the engine takes 10 privacy requests per 60 s per store (contract v1.37.1). Now both are rows in the existing Campaign Intelligence queue (`privacy.delete` / `privacy.opt_out`, no schema change), sent by `RecEngine\PrivacyRequests::run()` on its own recurring action (`smly_rec_flush_privacy`, every 60 s, group `smaily-rec-privacy`, added to `Deactivation::AS_GROUPS`) with a one-attempt client: at most 10 in any 60 s (option `smly_rec_privacy_pace`; the §8 export, which stays in the exporter's request, counts one); a 429 holds every row for the engine's `retry_after_seconds` (else 60 s) without spending an attempt; no answer or a 5xx parks the row for 60 / 300 / 900 / 3600 s, the last step repeating; a 401 or 403 (revoked key, deactivated or suspended account) keeps every row, spends no attempt and holds them until a new setup exchange stores another key (a keyed hash of the refusing key in the pace option; Erkki's decision on the PR review, 2026-11-26 — opt-outs take the same path); Disconnect keeps the rows, uninstall drops them; any other 4xx ends it (404 = nothing to delete, as before). The row's `entity_id` is a keyed hash of the address (`anonymous_id()`), shown in the Event Log and every debug line; only `payload` holds the address, until the request ends (`{}` then); the Event Log Details never return a privacy row's payload; a new request for an address replaces its waiting ones (latest choice wins; a deletion replaces both kinds). Queuing gates on `is_connected()`, sending on `sending_allowed()`. The eraser's result gains one message (EN + ET). Evidence: integration `RecEnginePrivacyRequestsTest` (13 cases against the mock, fake clock: a 401 on a delete keeps it pending with its address and no attempt, nothing is sent again under that key an hour later, a new connection sends it once; a `403 tenant_inactive` likewise, nothing sent while sending is not allowed; Disconnect keeps a waiting delete and the next connection sends it; 12 opt-outs → 10, still 10 at +59 s, 12 at +60 s; a 429 with a 120 s wait is not resent at +119 s, is at +120 s, and the run returns at once; 503 / 502 → kept, back-off 60 s then 300 s, then sent; no answer → kept, then sent; a 404 ends it; the export takes one of the ten; a later choice replaces the waiting one; the debug lines carry the kind and anonymous id, never the address; the eraser queues the delete, replaces a waiting opt-out, the Event Log Details carry no address, and once sent no queue column names it; the group is in `AS_GROUPS`); the mock plays 429 / 5xx on §9 / §10 and counts them (`set_privacy_answers()`, `privacy_request_count()`); `ProfilingConsentAccountTest`, `RecEngineLoginMergeActionTest`, `RecEngineIdentityMergeTest` and `DeactivationTest` follow the queue; unit `ProfilingConsentTest` (the opt-out now queues), `BootstrapTest` (13 recurring jobs). Local `npm run ci:strict` exit 0 (PHPUnit unit 1988, vitest 577). Full integration suite in a throwaway wp-env from this worktree, legacy order storage: 780 tests, 7 failures + 7 skipped, all in the block / bundle render tests whose gitignored builds this checkout does not have (CLAUDE.md, the Mac wp-env note); the touched classes (privacy requests, GDPR, both queue-privacy tests, profiling account, login merge, identity merge, deactivation, Event Log) 94 tests OK after the one fix that run found (`RecEngineGdprTest` now runs the queue before it counts the delete). After the 401 / 403 change the touched classes (incl. the tenant-inactive and settings tests) ran again: 131 tests OK. The HPOS leg is CI's. Docs site EN + ET: one paragraph under "Deletion & GDPR" / "Kustutamine & GDPR" — **the Estonian paragraph (with the refused-connection sentence added for Erkki's 2026-11-26 decision) and the one new `-et.po` string: approved by Erkki as written on 2026-11-26, published on the docs site the same day** (added to `.pot` / `-et.po` by hand, CON-321). Not walked against the real engine. Human check after release: on the sandbox tenant, an erasure shows a `privacy.delete` row that turns `sent` within about a minute.
- **#390 — the test-send form says which design the test shows (merged as main `54599ea`, shipped in 3.26.0 (2026-11-26); contract §19's required notice):** under "Send test email" the form adds "The test shows the design your Smaily workflow holds." (one new string, EN + ET in `.pot` / `-et.po`; docs site EN + ET; the Estonian approved by Erkki as written on 2026-11-26, published on the docs site the same day).
- **Pre-3.26.0 security + code-quality delta audit (2026-11-26; merged #391 as main `212d57a`; docs only):** over `3.25.0..54599ea` (#378–#390; 14 commits, shipped code 49 files, +2 723 / −509) — **0 Critical / 0 High / 0 Medium / 2 Low / 8 Info, "3.26.0 may proceed once its release gate is green"**, report `docs/audits/SECURITY_CODE_QUALITY_DELTA_AUDIT_2026-11-26_3.26.0.md` + its register row in `docs/audits/INDEX.md`. **L1** — the public `/relay` reads and unserializes the shopper's WooCommerce session row once per cart event of a variable product (up to 100 per request, 120 requests a minute per address), not once per request (`BeaconEndpoint::cart_variation_id()`, CON-427); fix: read the session once per batch. **L2** — the connection test normalizes the typed subdomain but compares it with the stored one as written, so a stored subdomain with a capital no longer reuses the stored password and the test asks for it (`TestConnectionEndpoint`, CON-431 settings); fix: compare normalized values. I1–I8 accepted (I5 — a subdomain stored before `Settings\Subdomain` is not re-checked where a Smaily client is built — a backlog candidate). Local ZIP from `54599ea`: 1 098 813 B, 438 entries, VERIFY OK (43 checks, version 3.25.0, no bump yet). **Plugin Check NOT run** — the dev wp-env stack was stopped; the 3.26.0 release gate must run it on the bump branch (expected from the code: 0 ERRORS / 17 WARNINGS, the accepted set with five lines moved — listed in the report). Whether L1 / L2 are fixed before the cut is open.
- **Pre-3.26.0 audit L1 + L2 fixed (Low; 2026-11-26; merged #392 as main `88edc60`, shipped in 3.26.0 (2026-11-26); recorded in the Disposition of `docs/audits/SECURITY_CODE_QUALITY_DELTA_AUDIT_2026-11-26_3.26.0.md`):** (L1) the public `/relay` read the shopper's WooCommerce session once per cart event that named a variable product (a new `WC_Session_Handler`, the session row and a `maybe_unserialize()` of the whole cart each time, up to 100 per request). `BeaconEndpoint::resolve_cart_product_skus()` now reads it once per request, on the first such event, through `cart_session_lines()`, and `cart_variation_id()` looks in those lines; a batch with no variable product reads nothing, and the CON-427 keys and the no-session rule are unchanged. `RecEngineBrowseProxyTest::test_a_batch_of_variable_parent_cart_events_reads_the_session_once` counts the reads through the `woocommerce_cookie` filter, which each handler's constructor applies (10 before, 1 after) — not the `SELECT`: on WooCommerce 10.7 the handler takes the expiry from the cookie and the object cache answers the repeats. (L2) `CredentialSet::matches()` now compares both subdomains through `Subdomain::normalize()`, so "Test connection" with no password typed reuses the stored password of a subdomain saved before CON-431 with a capital (`Demo`); the username stays an exact match. Unit tests in `CredentialsTest` and `TestConnectionEndpointTest`. No user-visible text changed. Gates: `npm run ci:strict` exit 0; the touched integration classes green in a throwaway wp-env (WC 10.7, legacy storage).
- **3.26.0 — LIVE on wordpress.org (2026-11-26).** Erkki approved the release (Linear CON-468) and every Estonian text of 3.26.0 as written on 2026-11-26, then ran `./release.sh -u sendsmaily` from the separate clone `~/smaily-release` (SVN revision r3828144; the wordpress.org plugin API (1.2) returns version 3.26.0, active installs 2000). Released on GitHub just before: PR #393 merged as main `4595667`; [release 3.26.0](https://github.com/sendsmaily/smaily-wordpress-plugin/releases/tag/3.26.0) on tag `3.26.0`; release.yml run 45889577778 green; CI asset `smaily-connect.zip` 1 099 883 B — the same size as the locally verified gate ZIP. It ships #378–#392 (bullets above): contract v1.37.2 (#378, #383), CON-439 (a guest's checkout tick always reaches Smaily), CON-441 (the Mode A Connect step), CON-395 (a retried contact sync never undoes a newer subscription change), CON-449 (the recommendation grid with buttons), CON-354 (customer languages to Campaign Intelligence), CON-455 (Send test email + the Test mode switch) and #390 (the test-design sentence), CON-386 (the first-order email follows the consent mode), CON-427 (variation keys on browse and cart events), CON-431 (settings) and CON-431 part A (queued privacy requests), and the pre-3.26.0 audit L1 + L2 fixes (#392). **Gate** (the bump commit `612cf17`): pre-3.26.0 security + code-quality delta audit 0 Critical / 0 High / 0 Medium / 2 Low (both fixed in #392) / 8 Info; local ZIP 1 099 883 B, SHA256 `b29587d7d9ee685e1046b5a3df0be2f26f5c7ac0955b205d43912170c30fbdde`, `bin/verify-release-zip.sh … 3.26.0` VERIFY OK (43 checks); Plugin Check 2.2.0 **0 ERRORS / 17 WARNINGS** (the accepted set); `npm run ci:strict` exit 0 — row in `docs/audits/INDEX.md`. Bump: the version is 3.26.0 in the ten places the release reads it; `readme.txt` carries the `= 3.26.0 =` changelog and a 250-character upgrade notice (run the Customers import once; the Test mode switch; the first-order email follows the consent mode); `Tested up to` stays 7.1 and `WC tested up to` stays 10.7 (wordpress.org's newest WooCommerce is 11.3.1, not run here). **Docs site:** published over FTPS on 2026-11-26: live `https://smaily.com/connect-woo/` md5 `1fee4299155f07d155e5ba0cbc21af4d` equals `docs/site/index.html` on main. **Not done, moved to the next session:** the human checks after the release (see "Next session opens with").
- **CON-442 — a checkout tick makes the shopper a subscriber again under legitimate interest (2026-11-27; merged #395 as main `f89807f`; shipped in 3.27.0 (2026-11-27); DECISIONS "CON-442"; Erkki decided 2026-11-26, design approved 2026-11-27):** "All customers (legitimate interest)" sent its contacts without a subscription status, and Smaily keeps an existing contact's status when none is sent, so a shopper who had unsubscribed and ticked the newsletter box at checkout stayed unsubscribed — a guest (sent since CON-439) and a registered customer alike (only the account hooks sent that one, without a status). `HookHandler::sync_order_contact()` now sets `is_unsubscribed = 0` for every ticked checkout it sends, in every mode, and under legitimate interest also sends a registered buyer's tick as its own `order:<id>` row (classic and block checkout). An unticked checkout still sends no status; consent and checkout-only modes, the My Account registration box, the welcome and `ContactAudience` are unchanged; no `user_newsletter` record is written outside consent mode. The subscribe row is a "subscribing" row for CON-395's `StaleSubscription` (event type `contact.sync`, `is_unsubscribed` 0), so a stale retry of it is still closed. Evidence: integration `CheckoutTickResubscribeTest` (16 cases: real classic and block checkout hooks, guest and registered, the real queue and Flusher, each contact write applied to a model of Smaily's contact store — a contact unsubscribed in Smaily is subscribed after a tick under legitimate interest (the 4 cases red on the old code), stays unsubscribed without a tick, and consent / checkout-only behave as before), `GuestCheckoutTickTest` (the legitimate-interest tick now asserts the status), unit `HookHandlerTest` +3 (guest and registered tick red on the old code). Local `npm run ci:strict` exit 0 (PHPUnit unit 2003, vitest 589); full integration suite 809 tests OK (6 skipped: legacy-leg and environment skips) on **HPOS** order storage — the legacy leg is CI's. Docs: `CONTACT_SYNC_MODES.md` § 3 preset 1 + § 5; docs site Contacts (EN + ET) — one sentence each after the soft opt-in sentence; **Erkki approved every Estonian text of 3.27.0 on 2026-11-27** — this sentence as quoted ("Erand on kassa uudiskirja linnuke: ostja, kes selle märgib, saab tellijaks ka siis, kui ta on varem tellimusest loobunud."). No new UI string. Human check after release: on an "All customers" store, a contact unsubscribed in Smaily who ticks the box at checkout is subscribed again.
- **CON-457 — a customer's language comes from their latest order on a TranslatePress or Polylang for WooCommerce store too (2026-11-27; merged #399 as main `e1c4de0`; shipped in 3.27.0 (2026-11-27); DECISIONS "CON-457"):** a customer with no preferred language takes the language of their latest order (F3-47; the engine customer row too since CON-354), but `ContactLanguageResolver` read an order's language only from WPML's `wpml_language`, so on a TranslatePress or Polylang store that customer got the store default. It now reads `wpml_language`, else TranslatePress's `trp_language` (a locale, `lv_LV` → `lv`), else Polylang for WooCommerce's order language, in `for_user` (latest order) and `for_order` alike — normalised and clamped to the active languages as before; no detector change (the WPML read never went through the detector). **Where the plugins store it (from their source):** TranslatePress 3.4.1 core writes `trp_language` = the checkout language on every classic and block checkout (`TRP_WooCommerce_Emails::save_language_on_checkout()` / `…_store_api()`), as order meta on HPOS and post meta on legacy storage (`trp_woo_hpos_manipulate_post_meta()`), both read by `WC_Order::get_meta()`. Polylang 3.9.2 (free) stores no order language; only the paid Polylang for WooCommerce does — a `language` taxonomy term behind `PLLWC_Data_Store::load( 'order_language' )->get_language( $order_id )` per its vendor stubs (`polylang/polylang-wc-stubs`); its code is not available here. **Erkki chose option a on 2026-11-27: built on that vendor API, not run against a real copy** — the resolver calls it only when `PLLWC_Data_Store` exists, after both meta keys, inside a catch of any `Throwable` (logged as class + file:line, then the next source); free Polylang alone is unchanged. Unit `ContactLanguageResolverPolylangWcTest` (4; a double shaped like the vendor stubs, declared in a separate process per case so no other test sees the class): a Latvian order → `lv` for the order and the customer's latest order; `get_language()` false → the next source; a throwing add-on → the next source, and the log line names the class and file:line, never the message; class absent → as before. The 2 red-without-the-read cases fail when the read is taken out. After the Polylang part: `npm run ci:strict` exit 0 (PHPUnit unit 2010, vitest 589); integration filtered to `ContactLanguageOrderSourceTest`, `RecEngineCustomersTest`, `RecEngineCustomerBackfillTest`, `FirstOrderAutomationPipelineTest` and `StaleContactSyncTest` — 51 tests OK on HPOS. A WPML store reads exactly as before; an order with no stored language leaves the next source. Evidence: unit `ContactLanguageResolverTest` +3 (TranslatePress order language `lv_LV` → `lv`; WPML before TranslatePress; no stored language → the customer's preferred language); integration `ContactLanguageOrderSourceTest` (4: real orders through `wc_get_orders()` and the real `TranslatePressAdapter` over a `trp_settings` option — latest order `lv`, the order itself `lv`, a WPML order as before, no stored language → the store default, then the preferred language first) and `RecEngineCustomersTest` +1 (a buyer's order on a TranslatePress store sends the engine customer row with `lv`; the store default before it). Red without the fix: the 3 TranslatePress integration cases fail on the old resolver. TranslatePress itself is not installed in wp-env; the tests stand in the order meta it writes. Local `npm run ci:strict` exit 0 (PHPUnit unit 2006, vitest 589); full integration suite 814 tests OK (6 skipped: legacy-leg and environment skips) on **HPOS** order storage — the legacy leg is CI's. Docs: docs site "Language routing" / "Keele suunamine" — one sentence each; Erkki approved the first Estonian sentence, which changed with the Polylang part — **Erkki approved every Estonian text of 3.27.0 on 2026-11-27** — the new one, as quoted ("Tellimuse keel on see, mille WPML, TranslatePress või Polylang for WooCommerce lisa tellimusega salvestab. Tasuta Polylang üksi tellimusele keelt ei salvesta, nii et sellises poes see samm jäetakse vahele."). No new UI string. Human check after release: on a TranslatePress store and on a store with Polylang for WooCommerce, a customer with no preferred language whose latest order was placed in another language gets that language in Smaily and, after a Customers import, in Campaign Intelligence.
- **CON-463 (PR #396; recorded here by the CON-457 batch record; shipped in 3.27.0 (2026-11-27)):** The Settings header links to the merchant guide — "User Guide" / „Kasutusjuhend“, new tab, from `Constants::docs_url()` through the boot payload's `docsUrl`. The PHP "Documentation" line above the page now shows on the wizard only. The Plugins-list links are unchanged.
- **CON-418 (PR #397; recorded here by the CON-457 batch record; shipped in 3.27.0 (2026-11-27)):** The Estonian cookie-banner term is „küpsiste bänner“ in the 4 admin msgstrs and the ET docs site, replacing nõusolekubänner / nõusolekuriba / küpsisebänner. WooCommerce has no merchant cookie-banner checkbox and no order/cart attribution field, so those two agreed wordings do not apply here.
- **CON-456 (PR #398; recorded here by the CON-457 batch record; shipped in 3.27.0 (2026-11-27)):** The wordpress.org icons (`assets/icon-256x256.png`, `assets/icon-128x128.png`) draw the "S" in opaque white instead of a see-through cut-out, matching Magento and PrestaShop. They went live on wordpress.org with the 3.27.0 `release.sh` (SVN revision 3829848).
- **CON-446 — in the account-per-language mode each contact reaches its own language's Smaily account (2026-11-27; merged #400 as main `e96ac1e`; shipped in 3.27.0 (2026-11-27); DECISIONS "CON-446"; Erkki decided 2026-11-26, design approved 2026-11-27):** in Mode A the live contact sync and the contact import sent every contact to the `default` account. Now one rule, `Smaily\ContactAccount::for_language()`: the language account whose language equals the contact's (ContactLanguageResolver's, compared in the short form like CON-203) when it holds complete credentials, else the chosen fallback language account, else `default` (the main account; since CON-441 the setup saves the fallback there). A `contact.sync` row records `account_key` (absent = `default`; single / B / C rows unchanged), so a retry goes to the same account; a removed language account fails the row `account_not_configured: <key>`; CON-395's stale rule, the eraser and the Event Log are unchanged (Details shows the key in the payload). The first-order email's and the cart reminder's consent read ask the contact's account too. Screens: the boot payload carries each language's saved account (no password) and the fallback key in the blocks' spelling; one `mainAccount()` drives Continue, the summary's "Smaily connected", the Step 1 and Campaign Intelligence invitations and the Connection save in setup and Settings; an empty main password in Mode A keeps the fallback language account's stored password. Not built (Erkki): contacts already in `default` stay there; a changed language leaves the old copy. Still `default` only: the consent sync-back and the profiling-consent read (follow-ups — done in CON-471 / CON-472, below). Evidence: integration `AccountPerLanguageContactSyncTest` (8 — live sync, retry, removed account, stale rule, first-order consent read, import, no fallback chosen, Mode B unchanged; 6 red on the old code) and `SettingsRoundTripTest` (language accounts round-trip, main keeps the fallback's password); unit `FlusherTest`, `EnvDetectorTest`; vitest `ModeA.reload.test.tsx` (7). Docs site Step 1: one new paragraph EN + ET — **Erkki approved every Estonian text of 3.27.0 on 2026-11-27**. No `.pot` change (no new UI string).
- **CON-471 — in the account-per-language mode an unsubscribe made in a language's Smaily account reaches WordPress (2026-11-27; branch `erkki/con-471-an-unsubscribe-made-in-a-languages-smaily`, merged #401 with CON-472 as main `b9a16e3`; shipped in 3.27.0 (2026-11-27); DECISIONS "CON-471"):** the daily contact-sync tick mirrored unsubscribes from the `default` account only, so in Mode A an unsubscribe in a language account never reached WordPress and, in consent mode, the store kept the contact as subscribed. Now `Bootstrap::run_contact_reconcile()` reads every account `ContactAccount::distinct_accounts()` lists — `default`, then in Mode A each complete language account, each Smaily account (subdomain) once — each with its own cursor (the main account keeps `smly_plus_contact_reconcile_seq`; language accounts share `smly_plus_contact_reconcile_seq_accounts`, account key => seq id) and its own try/catch, so a failing account stops none of the others; each walk keeps `MAX_PAGES`. Single account / one account for all languages: unchanged (main account only). Evidence: integration `AccountPerLanguageConsentReadTest` (4 — the language account's unsubscribe reaches WordPress and each account is read once with its own cursor, a later profile change sends nothing for the contact, a failing main account stops nothing, Mode B reads the main account only; 3 red on the old code); unit `ContactReconcilerTest` (a language account's own cursor). Docs site Step 1: one sentence EN + ET — **Erkki approved every Estonian text of 3.27.0 on 2026-11-27**.
- **CON-472 — in the account-per-language mode a Campaign Intelligence profiling opt-out is read from the contact's own Smaily account (2026-11-27; merged #401 with CON-471 as main `b9a16e3`; shipped in 3.27.0 (2026-11-27); DECISIONS "CON-472"):** `ProfilingConsent` read the `default` account only, so a Mode A contact who objected in their language's account could still be profiled. Now Bootstrap gives it `ContactAccount::for_email()` (the language the resolver gives the store's user of that address, else a contact known only by email → `for_language()`; other modes `default` without a read) and a client factory that takes the account key; the read, the My Account opt-out / opt-in write and the PRO-3191 carry-over all go to that account. The daily and stale caches key on the address alone for `default` (unchanged keys, nothing lost on update) and on account + address for a language account; TTLs unchanged; the durable opt-out registry stays per address. Single account / one account for all languages: unchanged. Evidence: integration `AccountPerLanguageConsentReadTest` (+2 — the language account's objection is honoured and only that account is read (red on the old wiring); Mode B reads the main account); unit `ProfilingConsentTest` (read and cached under the contact's account, the main account's cached answer not served). Docs site Step 1: one more sentence EN + ET — **Erkki approved every Estonian text of 3.27.0 on 2026-11-27**.
- **CON-464 — a Dashboard and a Log page, as in Magento and PrestaShop (2026-11-27; branch `erkki/con-464-a-store-owner-sees-the-plugins-state-at-a`, merged #402 as main `d6d3d19`; shipped in 3.27.0 (2026-11-27); DECISIONS "CON-464"; design agreed by Erkki 2026-11-27):** the menu reads Dashboard, Initial setup, Settings, Log (`smaily-connect-dashboard` / `-wizard` / `-settings` / `-log`); the top-level item opens the Dashboard, and until setup is finished the Dashboard, Settings and the Log redirect to the Initial setup from their `load-` hook (Settings' redirect moved there from its render callback). The setup's Finish opens the Dashboard; "Run setup again" is gone. The Dashboard shows, top to bottom: the Smaily and Campaign Intelligence invitations, the failed-in-24-hours and missing-nightly-product-list warnings (hidden while Smaily is not connected), one verdict (Magento's order, PrestaShop's background-tasks sentence after "not connected"), cards for Smaily, Campaign Intelligence, Browse tracking and Background tasks (Action Scheduler: "Running" while one of our `smly_plus_*` / `smly_rec_*` actions ran in the last 15 minutes, else "Not running" naming `DISABLE_WP_CRON` when set), the four tiles, a new Automations card (the seven Smaily automations from the saved settings; the Campaign Intelligence emails read through the existing automations proxy after the page shows — "not available right now" when the engine does not answer), the last 10 events and the quick links (Settings, Log, Initial setup, User Guide — the CON-463 link moved here from the Settings header), and the version line. A Campaign Intelligence key the engine refuses (the latest answer `Report\ConnectionHealth` stored is `unauthorised` / `http_401` / `http_403`, the connection not refused) shows PrestaShop's "Key rejected" on the card, and the verdict says so right after "Smaily not connected", with "Open Settings" (found on the dev site, coordinator 2026-11-27). One new admin route, `GET /dashboard` (`REST\DashboardEndpoint`): local queue counts, `NotificationManager::failed_last_24h()` (now public static and the one definition of failed-in-24-hours over both queues — the Log page's banner (`EventsEndpoint`, its private copy removed), the health notice and the Dashboard read it), the health check's stored notices, the newest sent nightly list, the newest run of our actions; no engine or Smaily call. The Event Log is the Log page (`?status=failed` opens it filtered); Settings lost its Event Log tab and an old `#events` bookmark opens the Log; the "View Event Log" notice and the contact import's link go to the Log. Not built: the reason a skipped night's list was not sent (the nightly run records no row for a skip). Evidence: unit `DashboardEndpointTest` (7), `EndpointRegistryTest` (26 routes); vitest `Dashboard.test.tsx` (14 — every card incl. Key rejected, warnings, verdicts, failed Campaign Intelligence rows, automations, engine down, invitation, and every Dashboard text has an Estonian msgstr), `verdict.test.ts` (8), `LogPage.test.tsx` (3), `Settings.movedToDashboard.test.tsx` (2); integration `DashboardEndpointTest` (6 green in PR #402's CI, the integration legs included; +3 after the dev-site check, not yet run: 29 failed catalog rows count alike on the Dashboard, the Log page and the health notice; a rejected key; no rejected key) and `AdminMenuTest` (3, rewritten, green in CI). Local `npm run ci:strict` exit 0 (PHPUnit unit 2022, vitest 623); `npm run build:admin` incl. the bundle scope check OK, `admin.js` 61.6 KB gzip. Strings: 62 new `.pot` / `-et.po` entries added by hand (no wp-env from the worktree) — the Estonian taken from Magento's and PrestaShop's catalogs where they had the same English ("Key rejected" and its sentences from PrestaShop's), 6 written new; docs site "Finding your way around" (ET "Menüü ja töölaud"), Step 6 and the Event Log paths, EN + ET — **Erkki approved every Estonian text of 3.27.0 on 2026-11-27**. Plugin Check not run on this change (one new file with direct queries, under the same `phpcs:disable` blocks as the queue code).
- **CON-467 — setup and Settings warn when another site of a multisite network shares the Smaily account with another contact sync mode (2026-11-27; branch `erkki/con-467-setup-warns-when-sites-of-one-network-share-a`, merged #403 as main `7ec749a`; shipped in 3.27.0 (2026-11-27); DECISIONS "CON-467"; Erkki's cross-connector decision 2026-11-26, the last criterion of CON-431):** each site of a network keeps its own settings, so two sites could send contacts to one Smaily account under contradicting modes with nobody told. Now `Smaily\NetworkAccounts` keeps one network option, `smly_plus_network_accounts` (blog id => the normalised subdomains of the accounts its contact sync can keep a contact in — `ContactAccount::distinct_accounts()`: the main account plus, in Mode A, each complete language account; never the transactional account — and its mode). Each site writes only its own entry: at `shutdown` after a tracked option changes (main or per-account credentials, mode, contact sync switch, multilingual mode), on every update (`Activation::run()`), and when its setup or Settings screen opens; deactivation removes it; contact sync off or no complete account = no entry. The boot payload's `networkSites` lists the sharing sites (name, home URL, mode — never credentials), at most 10, a removed / archived / spam site skipped; the contacts step (one component in setup and Settings) shows a warning naming each site whose mode differs from the one selected. Informational only: nothing is blocked or changed. Not multisite: nothing is hooked, read or written. Evidence: unit `NetworkAccountsTest` (11: a sharing site named with its mode and no credential in the index or answer; a site on another account not looked up; single site reads and writes nothing; removed / archived / spam skipped; the cap of 10; a Mode A language account counts; an unchanged entry is not rewritten; contact sync off or no account removes the entry; forget; a tracked option refreshes at shutdown); vitest `Step2Subscribers.networkSites.test.tsx` (5: names a site with another mode, leaves out one with the same mode, nothing when every sharing site has the chosen mode, nothing on a single site or an old boot payload). **No integration test:** wp-env is not multisite, so one would only skip; the network behaviour is unit-pinned and a human check. Local `npm run ci:strict` exit 0 after merging main with CON-464 (PHPUnit unit 2033, vitest 628). Docs: docs site Contacts (EN + ET) — one sentence each after the preset list; **Erkki proofread the Estonian on 2026-11-27** — the two `-et.po` strings and the sentence use „kontaktide sünkroonimise valik“ (the sentence: „WordPressi mitme saidi võrgus nimetab siin hoiatus iga teist sama võrgu saiti, mis saadab kontakte samasse Smaily kontosse teistsuguse kontaktide sünkroonimise valikuga, sest nende reeglid on siis ühes kontaktinimekirjas vastuolus; hoiatus ei takista ega muuda midagi.“). Human check after release: on a multisite network, two sites connected to one Smaily account with different contact sync modes each show the other in the warning on the contacts step; with the same mode, nothing.
- **CON-475 — the profiling-consent check falls back when the main Smaily account is incomplete (2026-11-27; branch `erkki/con-475-the-profiling-consent-check-fails-instead-of`, merged #404 as main `54e057f`; shipped in 3.27.0 (2026-11-27); found while building CON-472):** with the setup finished, `Bootstrap::smaily_client()` throws `RuntimeException` for an account whose saved credentials are incomplete, and `ProfilingConsent::refresh_in()` and `write()` called the client factory outside their `try` — so a cache miss in `may_profile()` (the `/relay`, the storefront recommendations, the login job, My Account) stopped with that error. Now one private `client()` turns a factory that throws into no client, the same branch as an unfinished setup: the check answers `fallback_on_error()` (the durable opt-out, else the last read, else fail-open — F3-31 / PRO-1194) and caches it for the day; the My Account opt-out / opt-in writes nothing to Smaily, keeps the store-side record and still queues the engine's §10 request. Nothing is logged for it (the no-client branch logs nothing either). In the account-per-language mode `ContactAccount` returns a language or fallback account only when its credentials are complete, so only `default` can throw; the same `client()` covers every key. Evidence: unit `ProfilingConsentTest` (+2: the gate falls back and caches, a durable opt-out still wins; the opt-out sticks and reaches the engine — both red before the change); integration `AccountPerLanguageConsentReadTest` (+1, through the real Bootstrap factory with an incomplete main account: fail-open, the opt-out kept, no Smaily request — red before the change with the reported `RuntimeException`); the filtered run of `AccountPerLanguageConsentReadTest|ProfilingConsentAccountTest|RecEngineIdentityMergeTest|RecEngineBrowseProxyTest` OK (59 tests, HPOS). No user-visible text or docs-site change.
- **CON-480 — in the account-per-language mode a contact's unsubscribe and profiling objection hold in every Smaily account (2026-11-27; branch `erkki/con-480-a-contacts-unsubscribe-and-profiling-objection`, merged #408 as main `3f27555` with CON-481 and CON-482; shipped in 3.27.0 (2026-11-27); DECISIONS "CON-480"; Erkki decided 2026-11-27; fixes the pre-3.27.0 security audit's M1):** since CON-446 a Mode A contact is routed by its language now, but a contact synced before CON-446 is in the main account and one whose language changed stays in the old one — so a store opt-out reached only the current account, a status-less sync or import under legitimate interest created the contact SUBSCRIBED in its language account although it had unsubscribed in the old one, and a profiling objection held only there was not read. Now (a) a newsletter change to unsubscribed (consent mode) queues the routed row plus one row per other account `ContactAccount::other_accounts()` lists (`distinct_accounts()` minus the routed account's subdomain; entity id `<user>:consent:<account_key>`); (b) `Smaily\UnsubscribeCarryOver` — asked by the Flusher and the contact import before a send without a status — reads the target account and, when it lacks the contact, every other account, and the send carries `is_unsubscribed = 1` when one has the contact unsubscribed (an account that holds the contact keeps its own status; an opt-in is never carried); (c) `ProfilingConsent` reads the other accounts when the own account lacks the contact and honours an objection there. **Extra Smaily reads, Mode A only** (none in single / one account for all languages, none when every language shares one Smaily account): one GET of the target account per contact, plus one GET per other account for a contact the target does not hold; "held" is remembered per account + address for 30 days (`smly_held_*` transient, non-autoloaded, swept on uninstall), so the import's weekly refresh reads a known contact at most once a month; the profiling read adds the other accounts' GETs only on a daily-cache miss for a contact its own account lacks. **Fail toward not subscribing:** a read that fails (error, non-2xx, or an answer without a contact that is not Smaily's 206) sends nothing — the live row retries (a 4xx other than 429 fails it) and keeps the failed read for the Event Log; the import stops failed as on any Smaily error; a failed profiling read answers the usual fallback. The first-order email and the cart reminder: covered by CON-482 (next bullet). Evidence: integration `AccountPerLanguageConsentCarryTest` (9 — the opt-out reaches each of the three Smaily accounts once; an unsubscribe in the main account carries into the Estonian account and the next change reads nothing; an account that holds the contact keeps its status with one read; a contact unsubscribed nowhere is sent as it is after one read per account; a failed read (HTTP 500, then a 203 body) sends nothing and the row waits; the contact import carries it; a profiling objection in the main account holds; single and one-account modes read nothing extra, opt out in the main account only and read profiling there — 7 red on the old code); `AccountPerLanguageContactSyncTest`'s stale-subscribe case now expects the opt-out in every account; unit `ProfilingConsentTest` (+2), `UninstallCleanupTest` (+1). Docs site Step 1: one sentence EN + ET — **Estonian approved by Erkki 2026-11-27** with „ostja“ for „ostleja“ (applied). No `.pot` change (no new UI string).
- **CON-482 — in the account-per-language mode a first-order email or a cart reminder skips a contact who unsubscribed in another Smaily account (2026-11-27; same branch, merged #408 as main `3f27555` with CON-480 / CON-481; shipped in 3.27.0 (2026-11-27); DECISIONS "CON-480" (its former "Not covered" note); Erkki decided 2026-11-27, before 3.27.0):** `AutomationConsent::refusal()` — the one rule the Flusher (first-order) and the CartFlusher (reminder) ask — read only the contact's own account, so under legitimate interest (or with a checkout tick) an email went to a contact its language account did not hold although it had unsubscribed in the main account. Now, when the own account does not hold the contact, the rule asks `UnsubscribeCarryOver::unsubscribed_in_other_accounts()` (the CON-480 reads, `ContactAccount::other_accounts()` and the 206 rule — no second copy) and an unsubscribe in any other account skips the email with the existing `unsubscribed` reason. The held cache is not consulted: the own account is read anyway, and an account that holds the contact decides alone. **Extra reads, Mode A only:** one GET per other Smaily account, only for a contact the own account lacks. **A failed read** throws `ApiException`: the row takes the normal retry path (a 4xx other than 429 fails it, the rest retry up to 5 attempts, then fail) and keeps the failed read for the Event Log — the email never goes out on doubt. The welcome is out of scope. Evidence: integration `AccountPerLanguageConsentCarryTest` (+4, through the real Flusher and CartFlusher hooks: each email is skipped `unsubscribed` after reading eestisub then mainsub with nothing POSTed; with mainsub answering HTTP 500 each row waits `pending` — all 4 red on the old code; the single / one-account case reads the main account only for both emails). Docs site Automations: one sentence EN + ET in the reminder and the first-order paragraphs — **Erkki approved every Estonian text of 3.27.0 on 2026-11-27**. No `.pot` change.
- **CON-481 — one contact sync that cannot reach its Smaily account no longer stops the whole queue, and uninstall removes the network index (2026-11-27; branch `erkki/con-480-a-contacts-unsubscribe-and-profiling-objection`, merged #408 as main `3f27555` with CON-480; shipped in 3.27.0 (2026-11-27); the pre-3.27.0 code-quality audit's L1 + L2):** `Flusher::flush()` caught only `TerminalDispatchException` and `ApiException`, so a row whose Smaily client cannot be built (a `default` contact sync, a first-order email's consent read, a welcome or first-order workflow's account — `Bootstrap::smaily_client()` throws `RuntimeException` for incomplete saved credentials) escaped the flush, stayed `pending` with its attempts unchanged and stopped every later flush at the same row. Now a final `catch ( \Throwable )` fails that row alone with `DebugLog::where()` (error class + file:line, never the message), as `CartFlusher` and `TransactionalFlusher` do; `AutomationRouter` is unchanged (its throw reaches that catch, and `CartFlusher` already catches it). `uninstall.php` deletes the network option `smly_plus_network_accounts` with `delete_site_option()` on a multisite network (the `smly_plus_%` sweep reads `wp_options` only). Evidence: unit `FlusherTest` (+1: a throwing `default` factory and a throwing router each fail their row alone, the third row is sent — red before), `UninstallCleanupTest` (+1, the line pinned — red before); integration `AccountPerLanguageContactSyncTest` (+1: an incomplete main account through the real Bootstrap factory — that row `failed` with `RuntimeException at Bootstrap.php:<line>`, the Estonian row behind it sent — red before). No user-visible text or docs-site change.
- **Pre-3.27.0 security + code-quality delta audit (2026-11-27; branch `docs/audit-3.27.0`, merged #407 as main `4f64d01`; docs only):** over `3.26.0..54e057f` (#394–#404; 11 commits, shipped code 40 files, +2 232 / −264) — **security 0 Critical / 0 High / 1 Medium / 0 Low / 6 Info; code quality 0 High / 0 Medium / 2 Low / 8 Info; "3.27.0 may proceed once M1 is fixed or Erkki accepts it in DECISIONS (CON-446), and its release gate is green"**, reports `docs/audits/SECURITY_DELTA_AUDIT_2026-11-27_3.27.0.md` and `docs/audits/CODE_QUALITY_DELTA_AUDIT_2026-11-27_3.27.0.md` + their register row in `docs/audits/INDEX.md`. **M1** — in the account-per-language mode (CON-446) a contact is routed by its current language only, while every contact synced before 3.27.0 (and any whose language changes, e.g. through CON-457's order language) stays in another account: a My Account opt-out goes only to the current account, so the account that holds the contact keeps it subscribed; under legitimate interest the weekly contact refresh sends the contact status-less to its language account, where Smaily creates it subscribed even if it unsubscribed in the old one; a profiling objection held only in the old account is not read. Fix options in the report (opt-out to every distinct account; check the target account and carry an unsubscribe across; read profiling in the other accounts) or accept it in DECISIONS. **CQ L1** — a `RuntimeException` from the Smaily client factory (the `default` account, or an automation's mapped account) escapes `Flusher::flush()`, so that row stays pending and stops every later run of the Smaily queue (pre-existing; #400 makes only the language-account contact-sync path terminal); fix: a final `catch ( \Throwable )` as in `CartFlusher`. **CQ L2** — `uninstall.php` leaves the network option `smly_plus_network_accounts`. Info accepted or backlog (I8, this bullet's CON-475 fix, done here). Local ZIP from `54e057f`: 1 120 150 B, 441 entries, VERIFY OK (version 3.26.0, no bump yet). **Plugin Check NOT run** (needs the wp-env container) — the 3.27.0 release gate runs it (expected 0 ERRORS / 17 WARNINGS with three lines moved, listed in the report). **Dispositions recorded (Erkki, 2026-11-27)** in both reports and the INDEX row: M1 fixed in PR #408, merged as main `3f27555` (Linear CON-480 + CON-482), CQ L1 + L2 fixed in PR #408, merged as main `3f27555` (CON-481); every Info accepted with no change for 3.27.0, except CQ I6 (already fixed on main by #405) and CQ I8 (fixed in #407); CQ I7 (`NotificationManager::probe_smaily()` calls the Smaily client factory outside its `try`, so an incomplete `default` account fails the health-check run) is a follow-up. The INDEX verdict now reads "3.27.0 may proceed once its release gate (Plugin Check on the built ZIP) is green".
- **3.27.0 — LIVE on wordpress.org (2026-11-27).** Erkki approved the release on Linear CON-483 ("Jah, release 3.27.0") after the release gate was green and he had approved every Estonian text of 3.27.0, then ran `./release.sh -u sendsmaily` from the separate clone `~/smaily-release` (SVN revision 3829848; the wordpress.org plugin API (1.2) returns version 3.27.0, active installs 2000). Released on GitHub just before: PR #409 merged as main `46f47ef`; [release 3.27.0](https://github.com/sendsmaily/smaily-wordpress-plugin/releases/tag/3.27.0) on tag `3.27.0`; release.yml run 46018207456 green (it runs `bin/verify-release-zip.sh` on the asset); CI asset `smaily-connect.zip` 1 125 819 B (the local gate ZIP was 1 150 471 B). It ships #395–#408 (bullets above): CON-442 (the checkout tick under "All customers"), CON-463 (the User Guide link), CON-418 (the Estonian cookie-banner term), CON-456 (the solid white S in the wordpress.org icons, live with this publish), CON-457 (the latest-order language on TranslatePress and Polylang for WooCommerce), CON-446 / CON-471 / CON-472 (contacts, unsubscribes and profiling objections per language account), CON-464 (the Dashboard and the Log page), CON-467 (the multisite warning), CON-475 (the profiling-consent fallback), CON-480 / CON-481 / CON-482 (an unsubscribe and an objection hold in every language account, one unreachable account no longer stops the queue, such a contact gets no first-order email or cart reminder), the translation regeneration and the build-i18n guard (#405, #406) and the pre-3.27.0 audit (#407). **Gate** (the bump commit `5e6a7bd`): pre-3.27.0 security + code-quality delta audit — security 0 Critical / 0 High / 1 Medium (M1, fixed by CON-480 + CON-482) / 0 Low / 6 Info, code quality 0 High / 0 Medium / 2 Low (fixed by CON-481) / 8 Info; local ZIP 1 150 471 B, SHA256 `d56233133a3d554c3d80b6295cc3e8044933aa2653cc33316f6f5224b0fcdb83`, `bin/verify-release-zip.sh … 3.27.0` VERIFY OK (43 checks); Plugin Check 2.2.0 **0 ERRORS / 17 WARNINGS** (the accepted set); `npm run ci:strict` exit 0 (PHPUnit unit 2040, vitest 628) — row in `docs/audits/INDEX.md`. Bump: the version is 3.27.0 in the ten places the release reads it; `readme.txt` carries the `= 3.27.0 =` changelog and a 239-character upgrade notice (the Dashboard and the Log page; contacts go to their language's account and an unsubscribe holds in every account); no contract line (still v1.37.2); `Tested up to` stays 7.1 and `WC tested up to` stays 10.7. **Docs site:** published over FTPS on 2026-11-27: live `https://smaily.com/connect-woo/` md5 `1dbd102a2c017609f31bc6f619acacf5` equals `docs/site/index.html` on main. **Not done, moved to the next session:** the human checks after the release (see "Next session opens with").
- **CON-500 — the transactional order confirmation goes out once the order is paid (2026-12-08; merged #414 as main `c71f37b`; shipped in 3.28.0 (2026-12-08); DECISIONS "CON-500"; Erkki decided 2026-12-08):** the confirmation no longer goes out when the shopper presses "Place order". It goes out on the order's first status change into Processing, Completed or On hold — On hold covers bank transfer and cheque, with no second confirmation when the order is paid later — so an unpaid or failed order gets none, and the email carries the order's values at that status. Only checkout and Store API orders get one (`created_via`, as the payment reminder). The existing once-per-order marker keeps it to one, also for an order confirmed at checkout before the update. Integration suite green on both order storages in CI. Docs site EN + ET updated; the ET text waits for Erkki's proofread before the publish. Human check: on a pilot store, a real payment provider confirms a payment after the shopper closed the browser. Unblocks Prike's move off the Nocode flow (NOC-226).
- **CON-324 — the admin notice opens with the approved Smaily Connect text (2026-12-08; merged #411 as main `ffc0905`; shipped in 3.28.0 (2026-12-08); Erkki decided 1 Dec and 8 Dec; Tanel Rand's text, as in the Shopify app):** the one-line admin notice now opens with "Smaily Connect: connect your store to Smaily …" (ET "Smaily Connect: ühenda oma pood, …"). The Dashboard banner and the wizard banner keep the sentence without the prefix, because their "Smaily" title already names it (Erkki, 8 Dec). The labels, Dismiss, the API-credentials line, the links and the look are unchanged. `.pot` / `-et.po` edited by hand. Docs site EN + ET; the new ET docs clause waits for Erkki's proofread before the publish.
- **CON-476 — a TranslatePress profile language becomes the contact's preferred language (2026-12-08; merged #412 as main `a2e2c09`; shipped in 3.28.0 (2026-12-08)):** `ContactLanguageResolver` reads TranslatePress's `trp_language` user meta (TranslatePress 3.4.2 core writes it on each logged-in page, at checkout and from the profile) after `_user_preferred_language` and before the latest order — only when the detector is TranslatePress; normalised and clamped like every other source. Known limit (TranslatePress's own): an admin who saves a profile without the field set stores the store default there. Human check after the release on a real TranslatePress store. One ET docs paragraph waits for Erkki's proofread.
- **Contract sync v1.37.2 → v1.40.3 (2026-12-08; merged #413 as main `47e4672`; engine `cdc4112`, md5 `0eb63475dc13e7bd25de71fd9702b233`):** no change to what the plugin sends or reads — no code or mock change; the Contract staleness check is green again. Follow-up Stories filed: CON-503 (§16 after an account-mismatch refusal), CON-504 (show the engine's `min_cooldown`), CON-505 (the `rec_bis_*` fields in the merchant guide).
- **CI — WordPress's memory limit is 256M in the dev and test envs (2026-12-08; merged #415 as main `d0305a9`):** the newest integration legs went red on 2026-12-08 when the unpinned `wordpress:cli-php8.3` image moved to WP-CLI 3.0.1, which no longer forces `memory_limit=-1` — `wp wc hpos status` peaked at ~126–129 MB with WP 7.1 + WC 10.7 + the plugin under PHP's 128M. `.wp-env.json` now sets `WP_MEMORY_LIMIT` to 256M; all legs green. Not merchant-facing: the plugin adds ~5 MB and a storefront render is ~80 MB.
- **CON-501 — the merchant picks extra order fields for the transactional emails (2026-12-08; merged #416 as main `83a02fa`; shipped in 3.28.0 (2026-12-08); DECISIONS "CON-501"; Erkki decided 2026-12-08):** in the transactional email settings a new "Order fields" card lists the fields the shop's last 50 checkout orders carry (order meta, plus the billing and the delivery company). The merchant ticks them one by one (all off by default); each shows an example value and its merge tag (`order_meta_<key>`, `order_billing_company`, `order_shipping_company`) with a copy button. A ticked field goes out in all four transactional emails, empty when an order lacks it. A field with a secret or payment name, an HTML value, a value over 500 characters or a nested structure is never offered, and the save checks this again. Option `smly_plus_transactional_order_fields`; admin route `GET /transactional/order-fields`. CI green on all legs. The installation-report part waits for SUB-253 (follow-up Story). The new ET strings and the docs-site section "Tellimuse väljad" wait for Erkki's proofread before the publish.
- **CON-502 — one confirmation for an On hold order (2026-12-08; merged #419 as main `3255b96`; shipped in 3.28.0 (2026-12-08); DECISIONS "CON-500" addendum, Erkki decided 2026-12-08):** while the Smaily order confirmation is on, WooCommerce's own "Order on hold" email is suppressed like its "Processing order" email, so a bank-transfer or cheque shopper gets one confirmation. A failed confirmation queued at On hold falls back to WooCommerce's "Order on hold" email once; one queued at Processing or Completed falls back to "Processing order". The status comes from the queue row's `to_status` (a pre-CON-500 row without one keeps the Processing fallback). Integration suite (HPOS) 871 green; CI all legs green. Two ET docs sentences wait for Erkki's proofread before the publish.
- **Integration wrapper finds its own wp-env (2026-12-08; merged #420 as main `e528b63`):** `bin/run-integration-tests.sh`, the snapshot guard and `bin/build-i18n.sh` share `smly_find_cli_container()` (`bin/lib-smly-snapshot.sh`): the dev `wp-env*-cli-1` container whose plugin mount is this checkout; `WP_ENV_CLI_CONTAINER` overrides it. With none, the wrapper exits 2 and lists the cli containers; a phpunit run that exits 0 with no tests now fails. Scar: on 2026-12-08 two parallel workers' runs went into each other's env (one a silent false green). CI ran 871 tests through it.
- **CON-495 — Smaily's common email parameters in every automated email (2026-12-08; merged #421 as main `a362e62`; shipped in 3.28.0 (2026-12-08); DECISIONS "CON-495"; Erkki decided 3 Dec and 8 Dec 2026):** the welcome, first-order, abandoned-cart and transactional emails carry Smaily's common email parameters (`store_name`, `store_url`, the names, the coupon fields, `is_first_order`, `order_number`, `currency`, `abandoned_cart_url` as '', `product_url_N`). Amounts read `99.99 EUR` (the store's decimals, a dot, the ISO code; cart prices with tax, per unit) — **this changes how amounts read in emails merchants already send: the release notes must say so.** An email-only field goes out '' when empty; a field kept on the Smaily contact (names, language, the purchase marker) is LEFT OUT when unknown, so Smaily keeps its value (Erkki 8 Dec; reverses CON-199's omit-to-keep-an-earlier-coupon). The transactional currency falls back to the store currency, else ''. Text stays HTML-escaped (the PRO-1537 security fix — a deliberate deviation from "text is plain"). The old names (`store`, `order_id`, `order_currency`, `site_title`) keep their values. Integration suite (HPOS) 876 green; CI all legs green. The ET changes to the merge-tag reference wait for Erkki's proofread before the publish.
- **CON-505 — the merge-tag reference lists the back-in-stock fields (2026-12-08; merged #423 as main `1b52035`; docs only):** the docs site's email field reference gets a back-in-stock table, EN + ET, with the six `rec_bis_*` fields the engine contract names (`rec_bis_link_path` of contract v1.40.3 included). Gap left: the guide lists no `rec_N_*` (recommendation slot) and no `rec_rep_*` (replenishment) fields either. The ET table waits for Erkki's proofread before the publish.
- **CON-506 — fee lines in the transactional emails, totals added up from the lines (2026-12-08; merged #424 as main `82235b0`; shipped in 3.28.0 (2026-12-08)):** the transactional emails send each fee line (a bottle deposit, a payment fee, free shipping as a negative fee) as `order_fee_name_N` / `order_fee_N` (N = 1..10, with tax, its sign kept, unused slots ''), plus `order_fees_total` and `over_10_fees`. `order_tax` and `order_shipping` are now added up from the order's product, fee and shipping lines, each line rounded to the store's decimals first, so subtotal + fees + shipping = total (the stored tax was wrong in 447 of 540 paid orders of a pilot shop). Fixes a one-cent subtotal error on shops that enter prices with tax (two 10.00 lines read 20.01). The ET merge-tag rows wait for Erkki's proofread.
- **CON-504 — the engine's minimum wait under an email's cooldown (2026-12-08; merged #425 as main `8355dd6`; shipped in 3.28.0 (2026-12-08)):** the Campaign Intelligence email settings read the catalogue's `min_cooldown` rule (§11, contract v1.38.0) and show "Campaign Intelligence waits at least N days …" under the cooldown field; a stored cooldown below it reads "Not applied: … so Campaign Intelligence waits N days" (the lower value is still saved — the engine accepts it); a never-configured email starts at the longer of 7 days and the minimum. The integration mock serves the rule on `winback_rescue`, the contract's key. The two ET strings wait for Erkki's proofread.
- **CON-503 — a refused account-mismatch link releases the engine's new connection (2026-12-08; merged #426 as main `e6dcf42`; shipped in 3.28.0 (2026-12-08); DECISIONS "CON-503", supersedes CON-289's "not revoked"):** when the setup exchange refuses a link to another Smaily account's engine store, it calls §16 once with the reply's own key — only after the host check passed, one attempt of at most 3 s, no redirect, no `RESULT_HOOK` announcement (it is not the store's connection), the key never stored; a failure is swallowed and logged by code only, and the merchant sees the same refusal. Other refusals still send nothing.
- **CON-478 — the newsletter forms post through the store and start its welcome (2026-12-08; merged #427 as main `bcce482`; shipped in 3.28.0 (2026-12-08); DECISIONS "CON-478", supersedes PRO-4093's forms carve-out; Erkki decided 2026-12-08):** the block, the `[smaily_connect_newsletter_form]` shortcode, the classic widget and the Elementor widget post to the new public route `POST /wp-json/smaily-connect/v1/signup` (404 without an account, 5 posts per 60 s per address, same-origin only, the form's settings signed with the site salt, a honeypot) and get a 303 back to their page with the code they already read. A signup subscribes the contact in Smaily whatever the contact sync setting — again after an unsubscribe — and, with the welcome on, starts the store's welcome (`force_opt_in` true), at most one per address per 24 h. The forms lost their own workflow choice (a saved one is ignored). A one-time Action Scheduler step adopts the forms' workflow as the welcome's (and switches the welcome on) when they used exactly one and the welcome has none; with several it lists them; an admin notice says which until dismissed. **This changes every store's form flow: the release notes must say so.** ET strings and docs-site texts wait for Erkki's proofread. Human checks: a no-JS form post and an old Safari (no Fetch Metadata) post on a real store; the adoption step on a store whose forms used a workflow.
- **Snapshot guard refuses a mock connection (2026-12-08; merged #428 as main `f47e571`; dev tooling only):** `bin/lib-smly-snapshot.sh` now classifies a state as FIXTURE when its engine base URL fails the setup exchange's host rule (https, exactly `intelligence.smaily.com`, no port, no user info) or its tenant name is a quoted literal in `tests/Integration`; a FIXTURE is never saved and is refused on restore. Scar: the mock's `http://127.0.0.1` connection, left in a worktree's env, had been saved over both durable snapshot files. **The durable snapshot files currently hold that mock and are refused** — the dev connection needs a fresh SANDBOX setup token (`bin/exchange-setup-token.php`), then `bash bin/lib-smly-snapshot.sh snapshot`.
- **Pre-3.28.0 security + code-quality delta audit (2026-12-08; merged #429 as main `018fc80`; `docs/audits/SECURITY_DELTA_AUDIT_2026-12-08_3.28.0.md` + `docs/audits/CODE_QUALITY_DELTA_AUDIT_2026-12-08_3.28.0.md`, row in `docs/audits/INDEX.md`):** delta `100421e..bcce482` (#411–#428), shipped code 43 files +2 041 / −388. **Security 0 Critical / 0 High / 0 Medium / 4 Low / 6 Info; code quality 0 High / 1 Medium / 2 Low / 8 Info.** Security L1 — the site signs whatever a block, shortcode or Elementor widget renders, so a Contributor (in a preview) can mint form settings with any contact field and return page; L2 — a configured welcome discount code now goes to every form signup; L3 — a form row's `entity_id` is an unkeyed hash prefix of the address and outlives the erasure; L4 — the throttle's sliding window can close the form for every shopper of a store behind a proxy that hides `REMOTE_ADDR`. CQ M1 — WooCommerce's On hold (new) and Processing emails are suppressed for every order while the Smaily confirmation covers only checkout orders, so an order made in wp-admin or via REST that goes On hold gets no email; CQ L1 — the one-time form-workflow step retries hourly without limit; CQ L2 — those paths have no test. No ZIP built and Plugin Check not run — both belong to the release gate (expectation: 0 ERRORS / 17 WARNINGS, three lines moved). **Dispositions (Erkki, 2026-12-08; recorded in both reports and the INDEX row by the 3.28.0 bump PR):** CQ M1 fixed by #431; security L1, L3, L4 and CQ L1 fixed by #432; L2 — form signups keep the welcome code, capped at 3 per posting address per 24 h (#432 + the 3.28.0 release note); CQ L2 fixed by #431 + #432; CQ I2 / I3 fixed by #432; CQ I5 / I6 in the release notes; security I3 accepted as Info; the other Infos accepted, their follow-ups in the handoff. The audit no longer holds the release; the release gate does (the 3.28.0 bullet below).
- **Dev-tool security updates (2026-12-08; merged #430 as main `8707848`; dev tooling only, nothing ships):** 19 Dependabot alerts (7 high) on the build, lint and test tools of the admin bundle and the blocks cleared — `cross-spawn`, `undici`, `minimatch`, `terser`, `http-proxy-middleware`, `basic-ftp`, `follow-redirects`, `qs`, `serialize-javascript`, `fast-uri` — moved in-range to their patched releases; two parents pin an unpatched release, so `overrides` force the patched child: `minimatch` `^11.0.1` under `@typescript-eslint/typescript-estree` (root and blocks) and `basic-ftp` `^6.2.4` under `get-uri` 6 (blocks). The built admin, storefront and block bundles are byte-identical.
- **CQ M1 — WooCommerce keeps its own confirmation for a non-checkout order (2026-12-08; merged #431 as main `fdcadce`; shipped in 3.28.0 (2026-12-08); DECISIONS "CON-500" addendum):** while the Smaily order confirmation is on, `TransactionalSuppression` now returns WooCommerce's own setting for an order `PaymentReminderCheck::placed_at_checkout()` does not accept — an order made in wp-admin or through the REST API keeps WooCommerce's "Processing order" and "Order on hold" emails (a bank-transfer shopper keeps the bank details); a checkout order gets the Smaily confirmation only, as before. Unit + integration tests pin both; docs site EN + ET.
- **Pre-3.28.0 audit fixes on the signup route (2026-12-08; merged #432 as main `da62d1a`; shipped in 3.28.0 (2026-12-08); DECISIONS "CON-478" addendum, Erkki approved all):** the route drops every hidden field the plugin owns on the contact and keeps the return pages on the store (S-L1); a form row's name is a keyed hash (S-L3); `RequestThrottle` keeps a FIXED window for every caller — `/relay`, `/recommendations`, `/land`, `/signup`, the onboarding start — and every refusal past the account check answers the form post with a 303 to its failure page (S-L4, CQ I3); a form welcome carries the welcome's discount code at most 3 times per posting address (`REMOTE_ADDR`) in 24 h, later welcomes go out without a code with `discount_code_withheld` (S-L2, Erkki's decision); the one-time workflow step stops after 3 attempts and reads the Elementor data 20 values a query (CQ L1). Tests: `RequestThrottleTest`, `SignupEndpointTest`, `NewsletterSignupTest`, `FormWorkflowAdoptionTest`.
- **3.28.0 — LIVE on wordpress.org (2026-12-08).** Erkki approved the release on Linear CON-508 after the release gate was green and he had approved every Estonian text of 3.28.0, then ran `./release.sh -u sendsmaily` from the separate clone `~/smaily-release` (SVN revision 3853424; the wordpress.org plugin API (1.2) returns version 3.28.0, active installs 2000, last_updated 2026-12-08 7:59pm GMT). Released on GitHub just before: PR #433 merged as main `f3dee1c` (bump `31be6f7`, gate commit `ed3de29`, test fixes `3199a68` / `db9a774`); [release 3.28.0](https://github.com/sendsmaily/smaily-wordpress-plugin/releases/tag/3.28.0) on tag `3.28.0`; release.yml run 48147313301 green (it runs `bin/verify-release-zip.sh` on the asset); CI asset `smaily-connect.zip` 1 150 450 B, SHA256 `886ca5e9ff9b3cb7e92c0022f08f490f4c2b801932123088d8b9f4e92649a95e`, downloaded and re-checked with `bin/verify-release-zip.sh … 3.28.0` → VERIFY OK (the local gate ZIP was 1 150 453 B). It ships #411–#432 (bullets above): CON-324 (the approved invitation text in the admin notice), CON-476 (the TranslatePress profile language), the contract v1.40.3 line (#413), CON-500 (the order confirmation once the order is paid), CON-501 (extra order fields in the transactional emails), CON-502 (one confirmation for an On hold order), CON-495 (Smaily's common email parameters in every automated email), CON-506 (fee lines and totals added up from the lines), CON-504 (the engine's minimum wait beside a cooldown), CON-503 (a refused account-mismatch link releases the engine's connection), CON-478 (the newsletter forms post through the store and start its welcome), CQ M1 (#431, WooCommerce keeps its own confirmation for a non-checkout order) and the signup route's audit fixes (#432). Bump and gate: the version is 3.28.0 in the ten places the release reads it; `readme.txt` carries the `= 3.28.0 =` changelog (the confirmation once the order is paid or on hold, the On hold email taken over for checkout orders, the "24.90 EUR" amounts and the first-order `order_total` as text, the forms through the store and the adopted welcome for every signup source, the 3-a-day code cap, the common email fields, fee lines and line-summed totals, extra order fields, the invitation notice, the TranslatePress profile language, the engine's minimum wait, the contract v1.40.3 line) and a 238-character upgrade notice (confirmation timing, amount format, the forms' workflow); `WC tested up to` stays 10.7. **Erkki approved every Estonian text of 3.28.0 on 2026-12-08.** **Gate:** pre-3.28.0 audit dispositioned (bullet above). The first Plugin Check run on `31be6f7` showed 1 ERROR / 18 WARNINGS — `outdated_tested_upto_header` ("Tested up to: 7.1 < 7.2": WordPress 7.2 shipped after the 3.27.0 gate) and a new `NonPrefixedHooknameFound` at `CartPayloadBuilder.php:359` (the Discount Rules filter #421 copied) — fixed on the branch: `cb8d619` (a `phpcs:ignore` with the reason) and `ed3de29` (`Tested up to: 7.2`; `.wp-env.json` core 7.2; README, INSTALL and the docs site EN + ET say 7.2; CLAUDE.md "Integration baseline is WP 7.2"; `.wp-env.min.json` untouched). On `ed3de29`: ZIP 1 150 453 B, SHA256 `62f9b262d6f2d3c3e0a42450e3369fc09a70649c8b5df383050428122c266dd3`, `bin/verify-release-zip.sh … 3.28.0` VERIFY OK (43 checks); **Plugin Check 2.2.0 0 ERRORS / 17 WARNINGS** (the accepted set, `HookHandler.php` moved to 402); `npm run ci:strict` exit 0 (PHPUnit unit 2164, vitest 642). **Integration suite on WordPress 7.2** (HPOS): first 2 failures that passed on 7.1 — test-only, not merchant-facing (7.2's `wp_kses()` writes the banner SVG's attributes sorted and lower-cased; 7.2's `add_inline_script()` no longer stores 7.1's leading `false`, so the landing boot blob sits at `before[0]` and still prints before `sc-landing.js`); `3199a68` makes both tests read the printed output, green on 7.1 and 7.2, and `db9a774` reads the landing tags with `WP_HTML_Tag_Processor` because WordPress 6.6 (the oldest CI leg) writes `src` before `id` — 6.6 prints the boot blob before the bundle too; then **905 tests, 0 failures, 5 skipped** (on `db9a774`) as the first run of a fresh 7.2 env (an earlier 223-failure first run on an env updated in place did not reproduce). Row in `docs/audits/INDEX.md`. **Docs site:** published over FTPS on 2026-12-08: live `https://smaily.com/connect-woo/` md5 `0d35bde7025ee8e57c604c569bcb5b59` equals `docs/site/index.html` on main. **Not done, moved to the next session:** Prike's switch (NOC-226) and the human checks after the release (see "Next session opens with").
- **Dev-tool alerts, second batch (2026-12-08; merged #435 as main `ace80ad`; dev tooling only, unreleased, nothing ships):** Dependabot alerts #311, #314, #319 and #323 closed by three `overrides` — in `blocks/`, `cross-spawn@5` → `^6.0.8` under `@wordpress/scripts` 27 and `websocket-driver` `^0.8.0` under `sockjs` 0.3; in the root, `rimraf` `^6.1.4` under `flat-cache` 3 (→ `glob` 14). The shipped bundles are byte-identical. #320 (`glob` 7 in `blocks/`) stays open until PRO-3444 (Erkki, 2026-12-08: do not dismiss it).
- **Guide: the recommendation fields in the merge-tag reference (2026-12-08; merged #436 as main `466fdd6`; docs site only, unreleased, not published):** the `#set-merge-tags` reference lists the recommendation slots `rec_N_*` (N = 1–9; 7 of the contract's 11 fields per slot are named, and the page says so) and `rec_engine_version`, and the replenishment fields `rec_rep_*` and `rec_replenish_sku`, EN + ET. The ET text waits for Erkki's proofread before the next docs publish.
- **CON-272 — the console link opens only on the Campaign Intelligence host (2026-12-08; merged #437 as main `8fedcda`; unreleased):** the "Open Campaign Intelligence" link opens only when it passes `SetupExchange::is_allowed_engine_url()`; any other link answers 502 `invalid_engine_response` with the plugin's own message. Audit 2026-11-02 L2 fixed. One new ET string waits for Erkki's proofread.
- **CON-273 — the store totals are kept for five minutes (2026-12-08; merged #438 as main `d7737d7`; unreleased):** the Smaily Connect pages keep the store totals in the transient `smly_plus_store_totals` for 300 s; a change of the contact-sync switch or mode, or of `smly_rec_config`, clears it. Other admin pages never ran the counts. Audit 2026-11-02 L3 fixed.
- **Form-workflow adoption reads in batches (2026-12-08; merged #439 as main `7d51b0e`; unreleased):** the one-time adoption step reads the forms' post content 50 posts per query (ids first), like the Elementor rows.
- **CON-71 — the backfill-progress polling test on fake timers (2026-12-08; merged #440 as main `606a519`; test only):** the test runs on fake timers under StrictMode, 50 / 50 runs green.
- **CON-509 — an import started before the stored-run read stays running (2026-12-08; merged #441 as main `7cf6004`; unreleased):** an import started before the panel's stored-run read answers stays running and is polled; the late read is dropped.
- **CON-329 — a cancelled order that was never paid stays out of Campaign Intelligence (2026-12-09; merged #443 as main `a4fc410`; unreleased; DECISIONS "CON-329", engine ask of 17 Nov, Erkki 8 Dec):** a cancelled order with no WooCommerce payment date (`get_date_paid()` null) is not sent to Campaign Intelligence — the live hook queues nothing; an import or retry row becomes the existing status terminal skip (`{outcome:"skipped"}`, not counted in `sent_count`); an order cancelled or refunded after payment is sent as before. `CustomerScope::buyers_sql()` (the live check and the customer import) also leaves such orders out (HPOS `wc_order_operational_data.date_paid_gmt`, legacy `_date_paid` / `_paid_date`). Known limit: a virtual-only order that a staff member moves to Processing by hand gets no payment date, so if it is cancelled later it is treated as never paid. The orders-import progress total still counts these orders. The ET docs sentence waits for Erkki's proofread.
- **CON-56 — the block build on `@wordpress/scripts` 37 (2026-12-09; merged #444 as main `c5ced3f`; dev tools, unreleased; the shipped block builds changed slightly):** `blocks/` builds with `@wordpress/scripts` 37 (Node ^22.22.2, CI on 22); ESLint 10 flat config, Jest through `test-unit-jest`. Every block's `*.asset.php` now depends on core's `react-jsx-runtime` (WordPress 6.6+) instead of `react`; the checkout opt-in block maps `react/jsx-runtime` to that handle by hand, because WooCommerce's dependency-extraction plugin 3.1 would bundle React 19's runtime (caught before the merge). The old-chain overrides are removed, `uuid` is kept, and `npm-packlist@3 → glob ^14.0.6` is added; no `glob` 7 is left (Dependabot #320 closed). `npm audit` in `blocks/`: 0 high / critical (31 moderate, 3 low). The render tests are green on WordPress 7.2 and on the oldest stack. The next release's audit must include the changed block builds.
- **CON-70 — a stale upgrade lock is taken over by one conditional update (2026-12-09; merged #446 as main `cb5401b`; unreleased):** a stale `UpgradeLock` is taken over by one conditional UPDATE on the value that was read, so exactly one of two takers wins. Known limit (DECISIONS): `release()` deletes the lock whoever holds it.
- **CON-63 — the storefront's Smaily consent reads are bounded and pause during an outage (2026-12-09; merged #445 as main `474b064`; unreleased; DECISIONS "CON-63", Erkki 9 Dec option (c)):** the storefront's Smaily consent reads — the recommendation cards, My Account, the browse relay — use `ProfilingConsent::may_profile_on_storefront()`: 3 s, one attempt; a timeout, network failure or 5xx pauses those reads of that Smaily account for 2 min (`smly_profiling_paused_<account>`); consent then counts as not given and nothing is stored (the cards stay empty, relay events go anonymous). The page render never calls the engine or Smaily (measured). Other consent reads keep the 30 s wait; only the login merge's background action still uses `may_profile()`.
- **CON-72 — the two erasure strings in Estonian (2026-12-09; no code change):** the two erasure strings already had Estonian since #233; Erkki approved them on 2026-12-09.
- **CON-511 — the Smaily unsubscribe sync-back runs every 15 minutes on its own action (2026-12-09; merged #448 as main `960245d`; unreleased; DECISIONS "CON-511"):** the sync-back of Smaily unsubscribes runs on its own recurring Action Scheduler action every 15 min (hook `smly_plus_contact_reconcile`, group `smaily-connect-contact-reconcile`, in `Deactivation::AS_GROUPS`), not in the daily tick. Each account keeps its own cursor and its own try/catch; a second running copy reads nothing. New gate: nothing is read while contact sync is switched off (as in Magento). The ET docs and the admin string wait for Erkki's proofread.
- **CON-510 — every newsletter tick in the store starts the welcome (2026-12-09; merged #449 as main `f393cb8`; unreleased; DECISIONS "CON-510", Erkki 9 Dec — supersedes PRO-4093's contact-sync gate):** a shopper's own newsletter tick (classic or block checkout, registration, My Account) starts the welcome whatever the contact sync switch and mode. Where contact sync does not send that contact, the tick first queues a minimal `contact.sync` (email, language, `is_unsubscribed` 0, routed by `ContactAccount`). `force_opt_in` is true on every tick welcome (Erkki: a tick resubscribes, sync on or off). In "Checkout opt-in only" mode a registration or My Account tick is written and welcomed too (Erkki). Staff, import and sync-back opt-ins still start no welcome. The ET docs and the admin string wait for Erkki's proofread. A cross-connector note is posted on CON-397 (Magento's welcome does not resubscribe yet).
- **Pre-3.29.0 security + code-quality delta audit (2026-12-09; merged #451 as main `69753b3`; `docs/audits/SECURITY_DELTA_AUDIT_2026-12-09_3.29.0.md` + `docs/audits/CODE_QUALITY_DELTA_AUDIT_2026-12-09_3.29.0.md`, row in `docs/audits/INDEX.md`):** delta `f3dee1c..28c9e6c` (#434–#450), shipped code 39 files +607 / −187. **Security 0 Critical / 0 High / 0 Medium / 1 Low / 3 Info; code quality 0 High / 0 Medium / 3 Low / 5 Info.** Security L1 — a scripted guest checkout (a pending order, no payment) or registration subscribes any address and starts a `force_opt_in` welcome with its discount code, without the form route's cooldown and code cap (CON-510 extends it to stores with contact sync off). CQ L1 — a cancellation of an order sent as a sale without a payment date (custom status from pending / on hold, a virtual-only order moved to Processing by hand) is no longer sent, so the engine keeps it as a purchase; CQ L2 — the upgrade lock's free path relies on `add_option()`, an upsert behind a non-atomic pre-check; CQ L3 — with contact sync off in consent mode a Smaily unsubscribe no longer clears `user_newsletter`, so the shopper cannot re-tick at the checkout (CON-511 × CON-510). Block builds checked: IIFE, no React inlined, `react-jsx-runtime` deps. **Verdict: 3.29.0 may proceed once Erkki has dispositioned security L1 and CQ L1–L3 and the release gate (Plugin Check on the built ZIP; expected 0 ERRORS / 17 WARNINGS with `HookHandler.php:405`) is green.** **Dispositions (Erkki, 2026-12-09; recorded in both reports and the INDEX row by the 3.29.0 bump PR):** security L1 fixed by #453; CQ L1 fixed by #454 (orders sent as sales before it and cancelled later stay purchases — accepted, DECISIONS "CON-329"); CQ L2 fixed by #452; CQ L3 fixed by #453 (Erkki: the sync-back also reads with the welcome on); security I1–I3 and CQ I2–I4 accepted; CQ I1 and I2 are handoff follow-ups; CQ I5 in the 3.29.0 release notes. The audit no longer holds the release; the release gate does (the 3.29.0 bullet below).
- **Pre-3.29.0 audit fixes S-L1 + CQ-L3 — tick welcomes get the form's limits; the sync-back reads with the welcome on (2026-12-09; merged #453 as main `19127d9`; unreleased; DECISIONS "CON-510" and "CON-511" addenda, Erkki approved):** every tick welcome (checkout, registration, My Account) goes through the form path's limits via `HookHandler::enqueue_limited_welcome()` — one welcome per address per 24 h and at most 3 welcome codes per posting address (`REMOTE_ADDR`) per 24 h, form signups and ticks counted together (the same `smly_form_welcome_*` / `smly_form_codes_*` transients); a later welcome goes without a code (`discount_code_withheld`); the tick's contact write is still queued every time. The 15-minute sync-back now runs in the "Subscribers only" mode when contact sync OR the welcome is on, so a shopper who unsubscribed in Smaily gets the checkout box back. Tests: `NewsletterSignupTest`, `WelcomeTriggerAudienceTest`, `ContactReconcileScheduleTest`, `BootstrapTest`. The docs-site texts (EN + ET) changed; the ET waits for Erkki's proofread.
- **Pre-3.29.0 audit fix CQ-L2 — a free upgrade lock is one INSERT IGNORE (2026-12-09; merged #452 as main `200fce6`; unreleased; DECISIONS "CON-70" addendum):** `UpgradeLock` takes a free lock with one `INSERT IGNORE` of the option row (exactly one inserted row = held) instead of `add_option()` (a read, then an upsert, so two requests could both hold it), and clears the key's cache and `notoptions` after the insert; the "released meanwhile" retry uses the same statement. Pinned by `UpgradeLockTakeoverTest::test_two_requests_that_both_find_the_lock_free_leave_one_holder`. The squash commit on main carries #454's description by mistake; its title and the DECISIONS addendum are the record.
- **Pre-3.29.0 audit fix CQ-L1 — the cancellation of an order sent as a sale is sent (2026-12-09; merged #454 as main `d73fb76`; unreleased; DECISIONS "CON-329" addendum):** when the engine stores an order as `processing` / `completed` and the order has no payment date, the order flusher writes the order meta `_smly_rec_sent_as_sale` through the order API; a cancelled order with that mark is sent as `cancelled`, a never-paid order never sent as a sale is still left out. Orders sent as sales before #454 carry no mark: cancelled later, they stay purchases in the engine (accepted). Tests: `OrderPayloadBuilderTest`, `OrderFlusherTest`, `RecEngineOrdersTest`. The docs-site sentence (EN + ET) changed; the ET waits for Erkki's proofread.
- **3.29.0 — bump prepared, NOT released; release gate green (2026-12-09; branch `erkki/release-3.29.0`, PR #455 open, not merged; bump `c4555bf`):** the version is 3.29.0 in the ten places the release reads it; `readme.txt` carries the `= 3.29.0 =` changelog (ten lines: every newsletter tick in the store starts the welcome whatever contact sync says, adds a shopper contact sync does not send to Smaily as a subscriber and resubscribes an earlier unsubscriber; one welcome per address a day and three welcome codes per connection address a day, forms and ticks together; Smaily unsubscribes every 15 minutes with contact sync or the welcome on; a never-paid cancelled order no longer sent to Campaign Intelligence, a paid one or one already sent as a sale still sent; the storefront consent read's 3-second limit and 2-minute pause; the console button opens only Campaign Intelligence links; the current block tools on WordPress 6.6; faster admin pages (store totals kept 5 minutes); the import panel fix; the guide's recommendation, replenishment and back-in-stock fields) and a 203-character upgrade notice (the tick welcome and the 15-minute unsubscribe sync); `Tested up to` stays 7.2 and `WC tested up to` 10.7. **Gate:** pre-3.29.0 audit dispositioned (bullet above). On `c4555bf`: ZIP 1 157 131 B, SHA256 `9efb22642b3541a3e211e5eef819bde758fb059d184c18bc039dc0a52b4ead88`, 448 entries, `bin/verify-release-zip.sh … 3.29.0` VERIFY OK (43 checks); every block `*.asset.php` lists `react-jsx-runtime`; **Plugin Check 2.2.0 0 ERRORS / 17 WARNINGS** (the accepted set, `HookHandler.php` moved to 427; `UpgradeLock.php`'s two queries under their `phpcs:ignore` add none); translations built on the host, the regenerated `.pot` / `-et.po` (874 msgids against the committed 877) reverted — no catalog change committed; `npm run ci:strict` exit 0 (PHPUnit unit 2217, vitest 644). The integration suite was not run locally for the bump (no shipped code changed; CI runs it on the PR). Row in `docs/audits/INDEX.md`. **Not done:** Erkki's release approval, the tag, the GitHub release, `./release.sh`, the docs-site publish (after Erkki's ET proofread).
- **Linear housekeeping (2026-11-03, session close; recorded in Linear, pointers only):** CON-278 (release gate) and CON-280 (docs publish) Done; CON-267, CON-268 and CON-275 Done. New backlog: CON-269, CON-271, CON-272 (console link host check), CON-273 (EnvDetector counts cache), CON-274 (dev-tool alerts `undici` / `fast-uri`), CON-276 (login job retry details), CON-277 (the debug log may carry the engine's opt-out message text; Medium).
- **Linear housekeeping (2026-10-23, session close; recorded in Linear, pointers only):** the open human checks of released Stories are consolidated in CON-222 (9 checks); CON-40…CON-49, CON-183, CON-205 and CON-221 closed. New backlog: CON-217 (the code cleanup limit and the picker window of 200), CON-218 (account-scoped pushed workflow ids — must ship before the engine starts pushing them), CON-223 (the dead legacy uninstall routine), CON-216 (the WooCommerce coupon email regex — accepted by Erkki; a bug report is drafted, not filed).
- **Estonian approved (2026-10-16), docs site published 2026-10-22:** Erkki approved every Estonian string of #226–#240 (the docs-site pairs changed in #227, #229, #230, #234, #237 and #238, and the `-et.po` strings incl. #233's). `docs/site/index.html` on main described behaviour that was unreleased until 3.18.0, so it waited for that release (CLAUDE.md "Publishing it live (FTPS)") and was published over FTPS on 2026-10-22 — live `https://smaily.com/connect-woo/` md5 `427bab5c71ba2e421a8ed7a3fdf0462f` equals `docs/site/index.html` on main `d3209da`. Erkki approved all 11 Estonian texts of 2026-10-22 unchanged.
- **Outcome gauges (2026-12-08, after the 3.28.0 publish):** **Erkki changed the gauges on 2026-11-27** (CLAUDE.md "Outcome gauges"): (1) WooCommerce installs connected to a Smaily account — 212 connected / 211 reported in 7 days (2026-11-26, the subscription receiver; the baseline, not re-read this session); (2) of them, the installs with Campaign Intelligence connected — not measured this session (Erkki runs the count-only SQL in CLAUDE.md). Context only: wordpress.org version 3.28.0 (plugin API 1.2 returns 3.28.0, last_updated 2026-12-08 7:59pm GMT; SVN r3853424), active installs 2000 (bucketed). Releases: 3.28.0 (2026-12-08, Latest), 3.27.0 (2026-11-27), 3.26.0 (2026-11-26), 3.25.0 (2026-11-20), 3.24.1 (2026-11-19). wordpress.org trend: 2026-09-29 3.15.0 / 2000 → 2026-10-06 3.15.0 / 2000 → 2026-10-09 3.17.1 / 2000 → 2026-10-16 3.17.1 / 2000 → 2026-10-22 3.18.0 / 2000 → 2026-10-23 3.18.0 / 2000 → 2026-10-23 (after publish) 3.19.0 / 2000 → 2026-10-23 (after the 3.20.0 publish) 3.20.0 / 2000 → 2026-11-03 (after the 3.21.0 publish) 3.21.0 / 2000 → 2026-11-04 (after the 3.21.1 publish) 3.21.1 / 2000 → 2026-11-13 3.21.1 / 2000 → 2026-11-13 (after the 3.22.0 publish) 3.22.0 / 2000 → 2026-11-13 (after the 3.23.0 publish) 3.23.0 / 2000 → 2026-11-18 (after the 3.24.0 publish) 3.24.0 / 2000 → 2026-11-19 (after the 3.24.1 publish) 3.24.1 / 2000 → 2026-11-20 (after the 3.25.0 publish) 3.25.0 / 2000 → 2026-11-26 (3.26.0 bump prepared) 3.25.0 / 2000 → 2026-11-26 (after the 3.26.0 publish) 3.26.0 / 2000 → 2026-11-27 (after the 3.27.0 publish) 3.27.0 / 2000 → 2026-12-08 3.27.0 / 2000 → 2026-12-08 (after the 3.28.0 publish) 3.28.0 / 2000. **wordpress.org installs flat at 2000 in every reading since the 2026-09-29 baseline — about ten weeks now, through fourteen wordpress.org releases (3.17.1, 3.18.0, 3.19.0, 3.20.0, 3.21.0, 3.21.1, 3.22.0, 3.23.0, 3.24.0, 3.24.1, 3.25.0, 3.26.0, 3.27.0, 3.28.0). wordpress.org buckets the figure, so a change inside the bucket does not show; the Smaily-connected count is the gauge now.**
- **Erkki's decisions of 2026-10-22** (recorded in Linear; pointers only): the plugin never sends the §16 store-deletion request (CON-51; engine ask INT-145); no WordPress Privacy Policy Guide text — the docs-site template is enough; drop the legacy abandoned-cart table and the unused `smly_rec_visitor` table as a one-way-door Story (CON-182); CON-166 is cut into CON-172 (done, in 3.18.0), CON-173 (Edit design), CON-174 (engine-email setup + brand kit) and CON-175 (start-CI button).
- **Erkki's email setup flow decision (2026-10-22, evening; recorded in Linear, pointer only):** each email's workflow menu ends with "Add new", which opens a modal (explanation, From address, From name, subject, "Edit template" opening the engine's editor inside the modal); with no edit the email gets a starter design; on save the automation is created in Smaily and selected at once; an edit button next to the menu opens engine-created automations. This replaces CON-173's card button. Story CON-191, blocked by engine ask INT-147 (create endpoint, iframe embedding, save/close signal); INT-146 asks §23 for a workflow id per plugin email and the Smaily account it is pushed to.
- **Erkki's decisions of 2026-10-23** (recorded in Linear / DECISIONS; pointers only): the CON-196 rule — consent per contact-sync mode, Smaily is read before every reminder, and a deliberate consent-field change by staff or an import IS sent (DECISIONS "CON-196"); in legitimate-interest mode a guest order's email goes to Smaily only with "include guests" on — that toggle stays the deciding factor (superseded 2026-11-26 by CON-439 for a guest who ticks the box: the tick always reaches Smaily; the toggle now decides only for guests who did not tick); the Woo Story CON-199 (single-use discount code) waits for Magento's CON-198 field names; the CON-182 migration is approved (merged #258).
- **Next session opens with** (2026-12-09, after the 3.29.0 bump and its local release gate; **3.28.0 LIVE on wordpress.org** (SVN r3853424) and on the docs site (md5 `0d35bde7025ee8e57c604c569bcb5b59`); main `d73fb76` carries everything 3.29.0 ships; the engine contract copy is v1.40.3 at engine `cdc4112`). In this order:
  (0) **3.29.0 bump PR #455 open (branch `erkki/release-3.29.0`, bump `c4555bf`), not merged.** Audit dispositioned (Erkki, 2026-12-09: security L1 and CQ L3 fixed by #453, CQ L1 by #454, CQ L2 by #452); on `c4555bf` VERIFY OK (43 checks), ZIP 1 157 131 B, SHA256 `9efb2264…4ead88`, **Plugin Check 0 ERRORS / 17 WARNINGS** (the accepted set; `HookHandler.php:427`; #452's `phpcs:ignore` adds no warning), `ci:strict` exit 0; no `.pot` / `.po` change committed. Merged on main since the last record: #450 (the STATUS record of #448 / #449), #451 (the audit), #453, #452, #454 (the audit fixes) — bullets above.
  (1) **Next:** a green PR CI, then Erkki's release approval on the Linear gate issue (the orchestrator creates it) → merge the bump PR, tag `3.29.0`, `gh release create 3.29.0 --repo sendsmaily/smaily-wordpress-plugin --target main` (no ZIP argument), release.yml builds and verifies the ZIP, `./release.sh -u sendsmaily` (Erkki, from `~/smaily-release` after `git fetch origin --tags`), then the docs-site FTPS publish with the md5 check after Erkki's Estonian proofread (the #436 guide sections, the CON-272 string, the CON-329 sentence, the CON-511 and CON-510 texts, and the docs-site texts #453 and #454 changed). Then Prike's switch off the Nocode flow (NOC-226). CON-507 waits for SUB-253.
  (2) **Human checks (carried):** CON-500 (a real payment provider confirms a payment after the shopper closed the browser, on a pilot store), CON-476 (a real TranslatePress store), CON-502 (a bank-transfer order gets exactly one email), CON-501 (Prike's store data), CON-478 (a form post with JavaScript off and from an old Safari on a real store; the adoption step on a store whose forms used a workflow), plus the 2026-11-27 list by reference.
  (3) **Technical follow-ups (no Linear issue):** carried from the previous handoff's (2), (3) and (5) (kept in full below: the follow-up list, the Connect parity matrix, the dev wp-env steps), plus: the `FORM_WELCOME_*` constants and the `smly_form_*` transient prefixes now also cover ticks (#453) — the misleading name is kept so the live 24 h windows are not reset; orders sent as sales before #454 and cancelled later stay purchases in the engine (accepted, DECISIONS "CON-329"); from the audit: a static block-build check in `bin/verify-release-zip.sh` — the block scripts are IIFEs, carry no React internals, and each `*.asset.php` lists `react-jsx-runtime` (CQ I1; the 3.29.0 gate checked the asset files by hand), the storefront carry write still waits 30 s and ignores the pause (CQ I2, the same item as the carried "CON-63 left the durable opt-out WRITE on the 30 s POST"), uninstall leaves the `smly_plus_store_totals` transient (CQ I3, it expires in 5 minutes); #452's squash commit message on main carries #454's description (its title and DECISIONS "CON-70" are the record).
  (4) **Gauge:** not measured this session (Erkki runs `npm run gauge` in the subscription repo); wordpress.org context 3.28.0 / 2000 (2026-12-08, after the 3.28.0 publish).
  Linear: not updated by this record (no Linear access in this pass).

_Previous handoff (2026-12-09, after the record of #443–#449): (0) carried into (0) above, with #450–#454 merged after it and the 3.29.0 bump prepared; (1) next — the release replaces "the next release when enough has gathered"; the proofreads, Prike's switch and CON-507 carried into (1) above, the human checks into (2); (2) follow-ups, (3) the Connect parity matrix and (5) dev wp-env — carried by reference into (3) above; (4) gauge — (4) above. Full text as it stood:_
  **Next session opens with** (2026-12-09, after the record of #443–#449; **3.28.0 LIVE on wordpress.org** (SVN r3853424) and on the docs site (md5 `0d35bde7025ee8e57c604c569bcb5b59`); fourteen PRs merged on main after it are unreleased; the engine contract copy is v1.40.3 at engine `cdc4112`). In this order:
  (0) **3.28.0 LIVE:** PR #433 merged as main `f3dee1c`, tag `3.28.0`, GitHub release with the CI-built ZIP (release.yml run 48147313301 green, 1 150 450 B, VERIFY OK after download), `./release.sh -u sendsmaily` by Erkki (SVN r3853424; plugin API 1.2: 3.28.0, active installs 2000), docs site published over FTPS (md5 `0d35bde7025ee8e57c604c569bcb5b59` = main) — the "3.28.0 — LIVE" bullet above. **Merged after it, unreleased:** #435 (dev-tool alerts, second batch), #436 (the recommendation fields in the guide), #437 (CON-272), #438 (CON-273), #439 (form-workflow adoption in batches), #440 (CON-71), #441 (CON-509), #443 (CON-329), #444 (CON-56), #445 (CON-63), #446 (CON-70), #447 (the STATUS record of #443–#446), #448 (CON-511), #449 (CON-510) — the bullets after the "3.28.0 — LIVE" bullet. Merchant-visible: CON-272's refusal message, CON-273's faster pages, CON-509's panel fix, CON-329 (fewer orders and customers reach Campaign Intelligence), CON-63 (bounded storefront consent reads), CON-56 (the block builds' dependencies), CON-511 (Smaily unsubscribes reach the store within 15 min; none are read while contact sync is off), CON-510 (every newsletter tick in the store starts the welcome and resubscribes).
  (1) **Next:** Prike's switch off the Nocode flow (NOC-226, on the Nocode side). Erkki's proofreads before the next docs publish: the #436 guide sections (ET), the CON-272 string, the CON-329 sentence, and the CON-511 and CON-510 texts (ET docs and admin strings). **Human checks after the release (carried):** CON-500 (a real payment provider confirms a payment after the shopper closed the browser, on a pilot store), CON-476 (a real TranslatePress store), CON-502 (a bank-transfer order gets exactly one email), CON-501 (Prike's store data), CON-478 (a form post with JavaScript off and from an old Safari on a real store; the adoption step on a store whose forms used a workflow), plus the 2026-11-27 list by reference. CON-507 waits for SUB-253. The next release when enough has gathered: its delta audit must cover #435–#449, the changed block builds included, and the Plugin Check run must still read 0 ERRORS / 17 WARNINGS (#446 added a `phpcs:ignore`).
  (2) **Technical follow-ups (no Linear issue):** carried from the previous handoff's (2) (kept in full below): the lists of the earlier 8 Dec handoffs; the `/signup` throttle key uses `md5( REMOTE_ADDR )` like `/relay` and `/land`; the local `npm audit` findings beyond the Dependabot alerts #430 and #435 cleared; parallel workers collide in the shared scratchpad — give each its own temp dir (`mktemp -d`); from the audit: the national-ID key names for the order-fields secret rule (S-I4), removing `GET /smaily/v1/autoresponders` (S-I5) and a container `bin/build-i18n.sh` run for the removed form strings (CQ I8), one shared Discount Rules price helper (CQ I1, also the Plugin Check warning `cb8d619` silenced), one store-origin builder (CQ I7); CON-273 still runs `wc_get_orders( limit -1 )` on a cache miss — a COUNT query would be cheaper; the Log page still builds `envSnapshot`, which it may not need; PHPCS warnings already on main in `StorefrontBeacon.php`, `QueueJanitor.php`, `AbstractD6Flusher.php`, `ContactReconciler.php` and `bin/restore-smly-rec-options.php`; the mock's orphan docblock above `set_console_entry_status()`. Dropped as fixed: the 30 s storefront consent reads (CON-63, #445), Dependabot #320 / PRO-3444's `glob` 7 (CON-56, #444), the `FormWorkflowAdoption` batching (#439) and CON-71 (#440). New: CON-63 left the durable opt-out WRITE on the 30 s POST, and two account keys that share one subdomain pause separately; CON-56 left the checkout opt-in editor script enqueued twice on WordPress 6.6 ("already registered", pre-existing), `@woocommerce/dependency-extraction-webpack-plugin` on 3.1 (it wants Node ^20; 4.x / 5.x need `next` / Node 24), no `start` script at the blocks root, and 3 `jsdoc/reject-function-type` lint warnings; CON-70's `release()` has no ownership token; `RecEngineCustomersTest` failed once in a local full run and passed 3× after — watch it for flakiness; `NoticeDismissTest::test_a_user_who_can_see_the_notice_dismisses_it` fails in a full integration run in a fresh worktree env but passes alone (test-order dependence, also on main); the `Smaily\Client::trigger_automation()` docblock still says "Both callers pass false" (wrong since CON-478); `Activation`'s daily-tick docblock still names `smaily_connect_cron_sync_subscribers` (stale).
  (3) **Connect parity matrix:** a private Claude artifact for Erkki (https://claude.ai/artifact/3Y4Q4e8Ub6nMtN86c8KVQ8, 81 rows, as of 2026-12-09) — refresh it when a plugin's behaviour changes. Updated after #449 for the welcome and unsubscribe rows (WooCommerce column now at main `f393cb8`); the two WooCommerce gaps it found are closed by CON-510 and CON-511.
  (4) **Gauge:** not measured this session (Erkki runs `npm run gauge` in the subscription repo); wordpress.org context 3.28.0 / 2000 (2026-12-08, after the 3.28.0 publish).
  (5) **Dev wp-env:** `npx @wordpress/env start --update` (WordPress 7.2, WP-CLI 3, the 256M memory line), then a fresh SANDBOX setup token — the stored engine key is refused (401) and the durable snapshot holds a mock, which the guard refuses (#428); after the exchange, `bash bin/lib-smly-snapshot.sh snapshot`.
  Linear: not updated by this record (no Linear access in this pass).

_Previous handoff (2026-12-08, night, after the record of #435–#441): (0) carried into (0) above, with #443–#446 merged after it; (1) next — Prike's switch, the proofreads, the human checks, CON-507 and the next release carried into (1) above, which gains the two parity-matrix gaps and the CON-329 sentence; (2) follow-ups — (2) above, CON-63's 30 s reads, #320, the `FormWorkflowAdoption` batching and CON-71 dropped as fixed; (3) gauge — now (4) above; (4) dev wp-env — now (5) above. Full text as it stood:_
  **Next session opens with** (2026-12-08, night, after the record of #435–#441; **3.28.0 LIVE on wordpress.org** (SVN r3853424) and on the docs site (md5 `0d35bde7025ee8e57c604c569bcb5b59`); seven PRs merged on main after it are unreleased; the engine contract copy is v1.40.3 at engine `cdc4112`). In this order:
  (0) **3.28.0 LIVE:** PR #433 merged as main `f3dee1c`, tag `3.28.0`, GitHub release with the CI-built ZIP (release.yml run 48147313301 green, 1 150 450 B, VERIFY OK after download), `./release.sh -u sendsmaily` by Erkki (SVN r3853424; plugin API 1.2: 3.28.0, active installs 2000), docs site published over FTPS (md5 `0d35bde7025ee8e57c604c569bcb5b59` = main) — the "3.28.0 — LIVE" bullet above. **Merged after it, unreleased:** #435 (dev-tool alerts, second batch), #436 (the recommendation fields in the guide), #437 (CON-272), #438 (CON-273), #439 (form-workflow adoption in batches), #440 (CON-71), #441 (CON-509) — the bullets after the "3.28.0 — LIVE" bullet. No merchant-visible behaviour change except CON-272's refusal message, CON-273's faster pages and CON-509's panel fix.
  (1) **Next:** Prike's switch off the Nocode flow (NOC-226, on the Nocode side). Erkki's proofreads before the next docs publish: the #436 guide sections (ET) and the CON-272 string. **Human checks after the release:** CON-500 (a real payment provider confirms a payment after the shopper closed the browser, on a pilot store), CON-476 (a real TranslatePress store), CON-502 (a bank-transfer order gets exactly one email), CON-501 (Prike's store data), CON-478 (a form post with JavaScript off and from an old Safari on a real store; the adoption step on a store whose forms used a workflow), plus the 2026-11-27 list by reference. CON-507 waits for SUB-253. The next release when enough has gathered, with the usual delta audit and release gate.
  (2) **Technical follow-ups (no Linear issue):** carried from the previous handoff's (2) (kept in full below): the lists of the earlier 8 Dec handoffs; the `/signup` throttle key uses `md5( REMOTE_ADDR )` like `/relay` and `/land`; the local `npm audit` findings beyond the Dependabot alerts #430 and #435 cleared (#320 waits for PRO-3444); parallel workers collide in the shared scratchpad — give each its own temp dir (`mktemp -d`); from the audit: the national-ID key names for the order-fields secret rule (S-I4), removing `GET /smaily/v1/autoresponders` (S-I5) and a container `bin/build-i18n.sh` run for the removed form strings (CQ I8), one shared Discount Rules price helper (CQ I1, also the Plugin Check warning `cb8d619` silenced), one store-origin builder (CQ I7). Dropped as fixed: the `FormWorkflowAdoption` `post_content` read with its 1,000-post note (#439) and CON-71 (#440). New: CON-273 still runs `wc_get_orders( limit -1 )` on a cache miss — a COUNT query would be cheaper; the Log page still builds `envSnapshot`, which it may not need; PHPCS warnings already on main in `StorefrontBeacon.php`, `QueueJanitor.php`, `AbstractD6Flusher.php`, `ContactReconciler.php` and `bin/restore-smly-rec-options.php`; the mock's orphan docblock above `set_console_entry_status()`.
  (3) **Gauge:** not measured this session (Erkki runs `npm run gauge` in the subscription repo); wordpress.org context 3.28.0 / 2000 (2026-12-08, after the 3.28.0 publish).
  (4) **Dev wp-env:** `npx @wordpress/env start --update` (WordPress 7.2, WP-CLI 3, the 256M memory line), then a fresh SANDBOX setup token — the stored engine key is refused (401) and the durable snapshot holds a mock, which the guard refuses (#428); after the exchange, `bash bin/lib-smly-snapshot.sh snapshot`.
  Linear: not updated by this record (no Linear access in this pass).

_Previous handoff (2026-12-08, after the 3.28.0 publish): (0) carried into (0) above, with #435–#441 merged after it; (1) next — Prike's switch, the human checks and CON-507 carried into (1) above; (2) follow-ups — (2) above, the `FormWorkflowAdoption` note dropped as fixed by #439; (3) gauge — (3) above; (4) dev wp-env — (4) above. Full text as it stood:_
  **Next session opens with** (2026-12-08, after the 3.28.0 publish; **3.28.0 LIVE on wordpress.org** (SVN r3853424) and on the docs site (md5 `0d35bde7025ee8e57c604c569bcb5b59`); nothing merged on main is unreleased; the engine contract copy is v1.40.3 at engine `cdc4112`). In this order:
  (0) **3.28.0 LIVE:** PR #433 merged as main `f3dee1c`, tag `3.28.0`, GitHub release with the CI-built ZIP (release.yml run 48147313301 green, 1 150 450 B, VERIFY OK after download), `./release.sh -u sendsmaily` by Erkki (SVN r3853424; plugin API 1.2: 3.28.0, active installs 2000), docs site published over FTPS (md5 `0d35bde7025ee8e57c604c569bcb5b59` = main) — the "3.28.0 — LIVE" bullet above. Nothing merged on main is unreleased.
  (1) **Next:** Prike's switch off the Nocode flow (NOC-226, on the Nocode side: the templates move to the common fields; amounts now read "24.90 EUR"; fees arrive as `order_fee_*`). **Human checks after the release:** CON-500 (a real payment provider confirms a payment after the shopper closed the browser, on a pilot store), CON-476 (a real TranslatePress store), CON-502 (a bank-transfer order gets exactly one email), CON-501 (Prike's store data), CON-478 (a form post with JavaScript off and from an old Safari on a real store; the adoption step on a store whose forms used a workflow), plus the 2026-11-27 list by reference. CON-507 waits for SUB-253.
  (2) **Technical follow-ups (no Linear issue):** carried from the previous handoff's (3) (kept in full below): the lists of the earlier 8 Dec handoffs; `FormWorkflowAdoption` still loads up to 1,000 `post_content` values through an unindexed `LIKE` (only the Elementor data is batched); the `/signup` throttle key uses `md5( REMOTE_ADDR )` like `/relay` and `/land`; the local `npm audit` findings beyond the Dependabot alerts #430 cleared; parallel workers collide in the shared scratchpad — give each its own temp dir (`mktemp -d`); from the audit: the national-ID key names for the order-fields secret rule (S-I4), removing `GET /smaily/v1/autoresponders` (S-I5) and a container `bin/build-i18n.sh` run for the removed form strings (CQ I8), one shared Discount Rules price helper (CQ I1, also the Plugin Check warning `cb8d619` silenced), one store-origin builder (CQ I7).
  (3) **Gauge:** not measured this session (Erkki runs `npm run gauge` in the subscription repo); wordpress.org context 3.28.0 / 2000 (2026-12-08, after the 3.28.0 publish).
  (4) **Dev wp-env:** `npx @wordpress/env start --update` (WordPress 7.2, WP-CLI 3, the 256M memory line), then a fresh SANDBOX setup token — the stored engine key is refused (401) and the durable snapshot holds a mock, which the guard refuses (#428); after the exchange, `bash bin/lib-smly-snapshot.sh snapshot`.
  Linear: not updated by this record (no Linear access in this pass); the orchestrator records the release on CON-508.

_Previous handoff (2026-12-08, night, after the 3.28.0 bump and its local release gate): (0) done — PR #433 merged as main `f3dee1c`; (1) the release done (a green PR CI, Erkki's approval on CON-508, tag, GitHub release, `release.sh` SVN r3853424, the docs-site publish — the "3.28.0 — LIVE" bullet above), Prike's switch and CON-507 carried into (1) above; (2) human checks — (1) above; (3) follow-ups — (2) above, its dev wp-env note into (4) above; (4) gauge — (3) above. Full text as it stood:_
  **Next session opens with** (2026-12-08, night, after the 3.28.0 bump and its local release gate; **3.27.0 LIVE on wordpress.org**; main `da62d1a` carries everything 3.28.0 ships; the engine contract copy is v1.40.3 at engine `cdc4112`). In this order:
  (0) **3.28.0 bump PR #433 open (branch `erkki/release-3.28.0`, gate commit `ed3de29`), not merged.** Audit dispositioned (Erkki, 2026-12-08); Plugin Check's first-run findings fixed (`cb8d619`, `ed3de29` — WordPress 7.2 is now `Tested up to` and the integration baseline); on `ed3de29` VERIFY OK (43 checks), ZIP 1 150 453 B, SHA256 `62f9b262…266dd3`, **Plugin Check 0 ERRORS / 17 WARNINGS**, `ci:strict` exit 0. Integration suite on WordPress 7.2 905 / 0 failures after `3199a68` (two tests read internals 7.2 reshaped; test-only, not merchant-facing). Merged on main since the last record: #429 (audit), #430 (dev tools), #431 (CQ M1), #432 (the audit fixes) — bullets above.
  (1) **Next:** a green PR CI (the newest legs now run WordPress 7.2), then Erkki's release approval on the Linear gate issue → merge the bump PR, tag `3.28.0`, `gh release create 3.28.0 --repo sendsmaily/smaily-wordpress-plugin --target main` (no ZIP argument), release.yml builds and verifies the ZIP, `./release.sh -u sendsmaily` (Erkki, from `~/smaily-release` after `git fetch origin --tags`), the docs-site FTPS publish (the Estonian texts are approved) with the md5 check, then Prike's switch off the Nocode flow (NOC-226). The release notes must keep the three store-wide changes: the confirmation timing, the amount format, the forms' workflow and welcome. CON-507 waits for SUB-253.
  (2) **Human checks:** carried from the previous handoff (below) — CON-500 (a real payment provider confirms a payment after the shopper closed the browser, on a pilot store), CON-476 (a real TranslatePress store), CON-502 (a bank-transfer order gets exactly one email), CON-501 (Prike's store data), CON-478 (a form post with JavaScript off and from an old Safari on a real store; the adoption step on a store whose forms used a workflow), plus the 2026-11-27 list by reference.
  (3) **Technical follow-ups (no Linear issue):** the lists of the earlier 8 Dec handoffs (kept in full below), plus: `FormWorkflowAdoption` still loads up to 1,000 `post_content` values through an unindexed `LIKE` (only the Elementor data is batched); the `/signup` throttle key uses `md5( REMOTE_ADDR )` like `/relay` and `/land`; the local `npm audit` findings beyond the Dependabot alerts #430 cleared; parallel workers collide in the shared scratchpad — give each its own temp dir (`mktemp -d`); from the audit: the national-ID key names for the order-fields secret rule (S-I4), removing `GET /smaily/v1/autoresponders` (S-I5) and a container `bin/build-i18n.sh` run for the removed form strings (CQ I8), one shared Discount Rules price helper (CQ I1, also the new Plugin Check warning), one store-origin builder (CQ I7). Dev wp-env: `npx @wordpress/env start --update`, then a fresh SANDBOX setup token and `bash bin/lib-smly-snapshot.sh snapshot` (carried).
  (4) **Gauge:** not measured this session (Erkki runs `npm run gauge` in the subscription repo); wordpress.org context 3.27.0 / 2000 (2026-12-08).
  Linear: not updated by this record (no Linear access in this pass).

_Previous handoff (2026-12-08, evening, after the record of #423–#428 and the pre-3.28.0 audit): (0) carried into (0) above, #429 merged; (1) next — the dispositions done (Erkki, 2026-12-08: #431, #432), the ET proofreads done (Erkki approved every Estonian text of 3.28.0), the bump and its release gate done (bump PR open, gate not green — (0) above), the release carried into (1) above; (2) human checks — (2) above; (3) follow-ups — (3) above; (4) gauge — (4) above; (5) dev wp-env — carried into (3) above. Full text as it stood:_
  **Next session opens with** (2026-12-08, evening, after the record of #423–#428 and the pre-3.28.0 audit; **3.27.0 LIVE on wordpress.org**; eighteen PRs merged on main are unreleased; the engine contract copy is v1.40.3 at engine `cdc4112`). In this order:
  (0) **Merged today, unreleased:** #411 (CON-324), #412 (CON-476), #413 (the contract sync to v1.40.3), #414 (CON-500), #415 (the CI memory limit), #416 (CON-501), #417 (STATUS), #418 (the CON-501 tidy-up), #419 (CON-502), #420 (the integration wrapper), #421 (CON-495), #422 (STATUS), #423 (CON-505), #424 (CON-506), #425 (CON-504), #426 (CON-503), #427 (CON-478), #428 (the snapshot guard) — bullets above; plus the audit PR #429 (open).
  (1) **Next:** Erkki's dispositions of the pre-3.28.0 audit's findings (he decides what blocks: security L1–L4, CQ M1 / L1 / L2, the Infos); Erkki's ET proofreads before the docs site is published, by Story — CON-500 (the "Ostu kinnituskiri" paragraph, the skipped-rows clause, the admin card string), CON-502 (two sentences), CON-324 (the notice clause), CON-476 (the TranslatePress paragraph), CON-501 (the "Tellimuse väljad" strings and docs section), CON-495 (the `#set-merge-tags` rows and intro), CON-506 (the fee rows), CON-505 (the back-in-stock table), CON-504 (the two cooldown strings), CON-478 (the form strings, the adoption notice and the docs texts); then the 3.28.0 bump and its release gate (Plugin Check on the built ZIP) — a one-way gate: it changes when the order confirmation goes out, how amounts read in emails, and the newsletter forms' workflow and welcome, for every store; **the release notes must say all three.** Prike's switch off the Nocode flow (NOC-226) waits for that release. CON-507 waits for SUB-253.
  (2) **Human checks:** the list carried from the 2026-11-27 handoff by reference, plus CON-500 — a real payment provider confirms a payment after the shopper closed the browser, on a pilot store; CON-476 on a real TranslatePress store; CON-502 — a bank-transfer order gets exactly one email with the Smaily confirmation on; CON-501 on Prike's store data; CON-478 — a form post with JavaScript off and from an old Safari (no Fetch Metadata) on a real store, and the adoption step on a store whose forms used a workflow.
  (3) **Technical follow-ups (no Linear issue):** the lists of the earlier 8 Dec handoffs (kept in full below), plus: the snapshot files under `~/.local/state/smaily-connect/` are shared by every worktree; the engine host is written twice — `SetupExchange::ENGINE_HOST` in PHP and the snapshot guard's rule in bash; no automated test covers the `bin/` guard scripts; `GET /smaily/v1/autoresponders` has no caller since the newsletter block lost its workflow menu (audit I5); a theme's own copy of `smaily/smaily-public-basic.php` keeps posting straight to Smaily until the theme updates it; the `.pot` / `-et.po` still carry the removed form strings ("Autoresponder ID", "Select an autoresponder …") until a container `bin/build-i18n.sh` run.
  (4) **Gauge:** not measured this session (Erkki runs `npm run gauge` in the subscription repo); wordpress.org context 3.27.0 / 2000 (2026-12-08).
  (5) **Dev wp-env:** `npx @wordpress/env start --update` (WP-CLI 3 and the 256M memory line), then a fresh SANDBOX setup token — the stored engine key is refused (401) and the durable snapshots hold a mock that the guard now refuses (#428); after the exchange, `bash bin/lib-smly-snapshot.sh snapshot`.
  Linear: not updated by this record (no Linear access in this pass).

_Previous handoff (2026-12-08, later, after the record of #419–#421): (0) carried into (0) above; (1) next work — the pre-release audit done (the audit bullet above, dispositions pending), the proofreads and the release gate carried into (1) above, CON-503 / CON-504 / CON-505 / CON-478 done (#426, #425, #423, #427), CON-507 still waits for SUB-253; (2) proofreads — carried into (1) above; (3) human checks — carried into (2) above; (4) follow-ups — carried into (3) above; (5) gauge — (4) above; (6) dev wp-env — (5) above. Full text as it stood:_
  **Next session opens with** (2026-12-08, later, after the record of #419–#421; **3.27.0 LIVE on wordpress.org**; ten PRs merged on main are unreleased; the engine contract copy is v1.40.3 at engine `cdc4112`). In this order:
  (0) **Merged today, unreleased:** #415 (the CI memory limit), #413 (the contract sync to v1.40.3), #414 (CON-500), #411 (CON-324), #412 (CON-476), #416 (CON-501), #418 (the CON-501 tidy-up), #419 (CON-502), #420 (the integration wrapper), #421 (CON-495) — plus #417 (STATUS) and this record. Bullets above.
  (1) **Next work:** the pre-release security + code-quality delta audit over `100421e..a362e62` (a new admin REST route, `GET /transactional/order-fields`, and changed email payloads — CLAUDE.md "Re-audit policy"); Erkki's ET proofreads, (2); then the 3.28.0 bump and its release gate — a one-way gate: it changes when the order confirmation goes out and how amounts read in emails, for every store. Prike's switch off the Nocode flow (NOC-226) waits for that release. After it: CON-507 (waits for SUB-253), CON-503, CON-504, CON-505 (low), CON-478 (needs Erkki's answer on the newsletter-block route).
  (2) **Erkki's ET proofreads before the docs site is published:** CON-500 (the "Ostu kinnituskiri" paragraph, the skipped-rows clause, the admin card string); CON-502 (two sentences); CON-324 (the notice clause); CON-476 (the TranslatePress paragraph); CON-501 (the "Tellimuse väljad" strings and docs section); CON-495 (the `#set-merge-tags` rows and intro).
  (3) **Human checks:** the list carried from the 2026-11-27 handoff by reference, plus CON-500 — a real payment provider confirms a payment after the shopper closed the browser, on a pilot store; CON-476 on a real TranslatePress store; CON-502 — a bank-transfer order gets exactly one email with the Smaily confirmation on; CON-501 on Prike's store data.
  (4) **Technical follow-ups (no Linear issue):** the list of the earlier 8 Dec handoff (kept in full below), plus: the docs page has 136 EN vs 134 ET `data-lang` blocks (already so before today — a pairing drift to find); the snapshot files under `~/.local/state/smaily-connect/` are shared by every worktree, so parallel guarded runs can still overwrite each other's snapshot; `bin/lib-smly-snapshot.cjs` (walk scripts) passes no container override; the copy-to-clipboard logic exists three times in the admin bundle (RssFeedSection, Step5Integrations, TransactionalOrderFieldsCard) — a shared hook is a candidate; an order that reaches On hold from a status WooCommerce sends no On hold email for is now covered by the fallback only when Smaily fails.
  (5) **Gauge:** not measured this session (Erkki runs `npm run gauge` in the subscription repo); wordpress.org context 3.27.0 / 2000 (2026-12-08).
  (6) **Dev wp-env:** needs `npx @wordpress/env start --update` for WP-CLI 3 and the 256M memory line; the stored engine key is refused (401) — a walk needs a fresh SANDBOX setup token.
  Linear: not updated by this record (no Linear access in this pass).

_Previous handoff (2026-12-08, after the batch record of #411–#416): (0) carried into (0) above; (1) next work — the simplify review of CON-501 done (#418, merged as main `4adcc5d`), CON-502 done (#419), CON-495 done (#421); the CON-501 installation-report follow-up (CON-507) still waits for SUB-253; the release gate is (1) above; (2) proofreads — carried into (2) above; (3) human checks — carried into (3) above; (4) follow-ups — carried by reference; (5) gauge — (5) above; (6) dev wp-env — (6) above. Full text as it stood:_
  **Next session opens with** (2026-12-08, after the batch record of #411–#416; **3.27.0 LIVE on wordpress.org**; six PRs merged on main are unreleased; the engine contract copy is v1.40.3 at engine `cdc4112`). In this order:
  (0) **Merged today, unreleased:** #415 (the CI memory limit), #413 (the contract sync to v1.40.3), #414 (CON-500), #411 (CON-324), #412 (CON-476), #416 (CON-501, extra order fields for the transactional emails; its installation-report part waits for SUB-253) — bullets above.
  (1) **Next work:** the simplify review of CON-501; CON-502 (an On-hold order whose Smaily confirmation fails falls back to WooCommerce's "Processing order" email instead of "Order on hold"); CON-495 (common email parameters, Nocode's ask, Erkki 3 Dec); the CON-501 installation-report follow-up once SUB-253 lands; then the release gate for the next release — a one-way gate: it carries CON-500's changed confirmation timing to every store. Prike's move off the Nocode flow (NOC-226) needs that release.
  (2) **Erkki's proofreads before the docs site is published:** the CON-500 "Ostu kinnituskiri" paragraph, "(makstud või ootel tellimus või märgitud staatus)" and the admin card string "Saadetakse, kui tellimus on makstud või pangaülekande või tšeki puhul ootele pandud."; the CON-324 notice clause; the CON-476 TranslatePress paragraph; the CON-501 ET strings and the docs-site section "Tellimuse väljad".
  (3) **Human checks:** the list carried from the 2026-11-27 handoff (its (1), kept in full below), plus CON-500 — a real payment provider confirms a payment after the shopper closed the browser, on a pilot store — and CON-476 on a real TranslatePress store after the release.
  (4) **Technical follow-ups (no Linear issue):** `.wp-env.min.json` has no `WP_MEMORY_LIMIT` (safe while its `cli-php8.0` image stays on WP-CLI 2.x); npx fetches `@wordpress/env` unpinned; under WP-CLI 3.0.1 `wp plugin list` printed nothing on a local env (not investigated); CLAUDE.md's `ciStartOpen()` note (CON-175) may be stale — the gate no longer appears in `admin/src` and §21 is open in production; the `#:` references of the hand-edited `.pot` / `-et.po` entries refresh on the next container `bin/build-i18n.sh` run; the docs' developer note omits `payment_reminder` from the filter's email values (an existing gap); CON-501's field discovery reads order-level meta only (a field stored on the shipping line item is out of scope). Plus the 2026-11-27 carried lists (its (2)–(5) below) by reference.
  (5) **Gauge:** not measured this session (Erkki runs `npm run gauge` in the subscription repo); wordpress.org context 3.27.0 / 2000 (2026-12-08), still flat since 2026-09-29.
  (6) **Dev wp-env:** the Mac's dev site gets WP-CLI 3 and the new memory line only after `npx @wordpress/env start --update`; the stored engine key is refused (401) — a walk needs a fresh SANDBOX setup token.
  Linear: not updated by this record (no Linear access in this pass).

_Previous handoff (2026-11-27, after the 3.27.0 publish): (1) human checks after the release — carried, (3) above; (2) next work — CON-476 done (#412, merged as main `a2e2c09`), the follow-ups carried by reference in (4) above; (3) waiting on others — carried; (4) gauge — not measured, (5) above; (5) carried by reference — CON-324 done (#411, merged as main `ffc0905`), the rest carried. Full text as it stood:_
  **Next session opens with** (2026-11-27, after the 3.27.0 publish; **3.27.0 LIVE on wordpress.org** (SVN r3829848) and on the docs site (md5 `1dbd102a2c017609f31bc6f619acacf5`); nothing merged on main is unreleased; gauges: WooCommerce installs connected to a Smaily account 212 connected / 211 reported in 7 days (2026-11-26), Campaign Intelligence-connected not measured yet; wordpress.org context 3.27.0 / 2000, flat since 2026-09-29; the engine contract copy is v1.37.2 at engine `09bebd7`). In this order:
  (1) **Human checks after the release:** on an "All customers" store a contact unsubscribed in Smaily who ticks the box at checkout is subscribed again (CON-442); on a TranslatePress store and on a store with Polylang for WooCommerce (built on its vendor API, never run against a real copy) a customer with no preferred language takes the language of their latest order in Smaily and, after a Customers import, in Campaign Intelligence (CON-457); on a store with a separate Smaily account per language a new contact reaches its language's account and the import sends each contact there (CON-446), an unsubscribe made in a language's account turns the store's newsletter mark off within a day (CON-471), a profiling objection made in that account stops the shopper's recommendations (CON-472), a contact unsubscribed in the main account before the update is added to their language's account as unsubscribed while an opt-out under My Account reaches every account (CON-480), and such a contact gets no first-order email or cart reminder (CON-482); the Smaily Connect menu opens the Dashboard on a finished store and the Initial setup on an unfinished one, and the Dashboard's cards match the store (on a store whose WP-Cron is switched off with no server cron the Background tasks card says Not running) (CON-464); on a multisite network two sites on one Smaily account with different contact sync modes each name the other in the contacts step's warning (CON-467). Still open from the 3.26.0 handoff and the earlier ones, as worded there: CON-354, CON-439, CON-449, CON-455, CON-386, CON-427, CON-431 and CON-431 (settings), CON-353, CON-344, GMS-52, CON-175, and the post-release live checks CON-335, CON-323, CON-328, PRO-4252 / PRO-4253, CON-311, CON-222.
  (2) **Next work:** CON-476 (a TranslatePress profile language becomes the preferred language — Erkki decided yes). CON-473 / CON-474 are the Magento and PrestaShop Automations card Stories (other repos, not this one). Follow-ups carried: the pre-3.27.0 audit's CQ I7 (the health check's `probe_smaily()` calls the client factory outside its `try`); `Credentials::subdomains()` and `distinct_accounts()` do not use `Subdomain::normalize()`; a network deactivation leaves the other sites' entries; the `AutomationRouter` docblock drift; CON-71 (the flaky backfill-progress test, seen again on 2026-11-27); PHPCS scans the `.claude/worktrees` copies. Carried from the earlier handoffs: RSS description consistency across connectors, the 3.25.0 audit's I3 (a control character breaks the feed XML), the stale "useWorkflows idle while waiting" note, one FrameDialog for StartWindow / DesignWindow, CON-175's 403 and "Imports started" gaps, and the 3.26.0 audit's I5 (a stored subdomain is not re-checked where a Smaily client is built).
  (3) **Waiting on others:** CON-382 / CON-422 (Erkki asks the alcohol store which pricing and multi-currency plugins it runs), CON-411 (the engine switching it on), CON-250 (Erkki's Safari check, then close), CON-226 (MiuMjau and the surface-care store run the Customers import once). Carried: CON-354's guest language (the engine's answer, option a or b).
  (4) **Gauge:** Erkki runs the count-only SQL in CLAUDE.md "Outcome gauges" for the Campaign Intelligence-connected count (and a fresh Smaily-connected count); the next record carries it.
  (5) **Carried by reference from the previous handoffs:** **waiting on others** (CON-324, CON-339 / CON-340 / CON-341, INT-289, INT-235, INT-283, CON-174 / CON-191), the **low-priority backlog** and the **dev wp-env** note (stored engine key refused, 401 — a walk needs a fresh SANDBOX setup token; Plugin Check 2.2.0 installed; the stack was left running at the 3.27.0 gate). `WC tested up to` is 10.7, the suite's WooCommerce, while wordpress.org's newest WooCommerce is 11.3.1.
  Linear: not updated by this record (no Linear access in this pass); the orchestrator records the release on CON-483.

_Previous handoff (2026-11-27, after the 3.27.0 bump): (0) Release 3.27.0 — done: Erkki approved the release on CON-483 after approving every Estonian text, PR #409 merged as main `46f47ef`, tag + GitHub release, `release.sh` (SVN r3829848), docs-site publish (the "3.27.0 — LIVE" bullet above); (1) its after-the-next-release checks are (1) above, the 3.26.0 checks carried there by reference; (2) next work and (3) waiting are (2) and (3) above; the carried lists are (5) above._

_Previous handoff (2026-11-27, after CON-480 / CON-481 / CON-482 and the audit dispositions): (2) next work — the 3.27.0 bump and its release gate: done, PR #409 (bullet above), and the release itself is (0) above; the audit PR #407 merged as main `4f64d01`; the rest of (1)–(4) carried above unchanged._

_Previous handoff (2026-11-27, after CON-475): (2) next work — the translations were regenerated (#405, #406) and the pre-3.27.0 audit was done (PR #407, open); CON-475 merged #404 as main `54e057f`; the rest of (1)–(4) carried above unchanged._

_Previous handoff (2026-11-27, after CON-467): (2) next work — CON-467 done (PR #403, merged as main `7ec749a` later the same day); CON-464 merged #402 as main `d6d3d19`; (1) gained the CON-467 human check; the rest of (1)–(4) carried above unchanged._

_Previous handoff (2026-11-27, after CON-464): (2) next work — CON-467 done (PR #403, open, not merged); CON-464 merged #402 as main `d6d3d19`; (1) gains the CON-467 human check (its Estonian proofread by Erkki the same day); the rest of (1)–(4) carried above unchanged._

_Previous handoff (2026-11-27, after CON-471 / CON-472): (2) next work — CON-464 built (draft PR #402, not merged); CON-471 + CON-472 merged #401 as main `b9a16e3`; (1) gains CON-464's human check; the rest of (1)–(4) carried above unchanged._

_Previous handoff (2026-11-27, after CON-446): (2) next work — CON-446's follow-ups CON-471 / CON-472 done (PR #401, open, not merged); the CON-464 Dashboard now comes before CON-467; (1) gains the CON-471 / CON-472 human checks; the rest of (1)–(4) carried above unchanged._

_Previous handoff (2026-11-27, after CON-442): (2) next work — CON-457 done (PR #399, open, not merged), its Polylang part built on Erkki's option a the same day; CON-463 done (#396, batch record); (1) gains CON-457's human check; the gauge line changed per Erkki; the rest of (1)–(4) carried above unchanged._

_Previous handoff (2026-11-26, after the 3.26.0 publish): (2) next work — CON-442 done (PR #395, open, not merged); CON-457 is next; (1) gains CON-442's human check; the rest of (1)–(4) carried above unchanged._

_Previous handoff (2026-11-26, after the 3.26.0 bump): (1) Release 3.26.0 — done: Erkki approved the release (CON-468) and every Estonian text as written, PR #393 merged as main `4595667`, tag + GitHub release, `release.sh` (SVN r3828144), docs-site publish (the "3.26.0 — LIVE" bullet above); (2) the human checks are (1) above; (3) next work and waiting are (2) and (3) above; the carried lists are (4) above._

_Previous handoff (2026-11-26, after CON-431 part A): (1) CON-431 part A PR #388 — done, merged as main `372297f`; CON-442, CON-446 and CON-457 were next and the 3.26.0 release prep after them — the release prep came first (the pre-3.26.0 audit #391, its L1 / L2 fixes #392, this bump), and the three are carried in (3) above; the human checks of (1) are in (2) above; (2)–(4) carried above._

_Previous handoff (2026-11-26, after CON-431 (settings)): (1) CON-431 (settings) PR #389 — done, merged as main `91d3551`; CON-431 part A (this PR) was next; the rest of (1) and (2)–(4) carried above unchanged._

_Previous handoff (2026-11-26, after CON-427): (1) CON-427 PR #387 — done, merged as main `074d925`; the rest of CON-431 was next (this PR); the rest of (1) and (2)–(4) carried above unchanged._

_Previous handoff (2026-11-26, after CON-386): (1) CON-386 PR #386 — done, merged as main `b57f887`; CON-427 was next (this PR); the rest of (1) and (2)–(4) carried above unchanged._

_Previous handoff (2026-11-26, after CON-455): (1) CON-455 PR #385 — done, merged as main `41d2f6c`; CON-386 was next (this PR); the rest of (1) and (2)–(4) carried above unchanged._

_Previous handoff (2026-11-26, after CON-354): (1) CON-354 PR #384 — done, merged as main `a03a62e`, Estonian approved; CON-455 was next (this PR); the rest of (1) and (2)–(4) carried above unchanged._

_Previous handoff (2026-11-26, after the contract sync to v1.37.2): (1) the contract sync PR — done, merged #383 as main `3a49126`; CON-354 was next (this PR); (2)–(4) carried above unchanged._

_Previous handoff (2026-11-26, after CON-449): (1) CON-449 PR #382 — done, merged as main `6ae70e4`, Estonian approved; the rest of (1) carried above; (2)–(4) carried above unchanged._

_Previous handoff (2026-11-26, after CON-395): (1) CON-395 PR #381 — done, merged as main `f3fa5c4`, Estonian approved; CON-449 was next (this PR); (2)–(4) carried above unchanged._

_Previous handoff (2026-11-26, after CON-441): (1) the contract sync PR #378 and (1a) CON-439 #379 and CON-441 #380 — done, merged on main; CON-395 was next (this PR); (2)–(4) carried above unchanged._

_Previous handoff (2026-11-19, after the 3.24.1 publish): queue was the WordPress.org re-review (carried, item 1) → CON-347 (done: #363, shipped in 3.25.0) → the snapshot guard for `smaily_connect_*` (done: #364) → CON-344's Elementor Pro check (carried, item 2) → the earlier post-release live checks (carried, item 4); the waiting-on-others, backlog and dev wp-env notes carried by reference (CON-314, CON-337 and the 3.24.1 audit's I1 shipped in 3.25.0 through #368, #362 and #367). Full text as it stood:_
  **Next session opens with** (2026-11-19, after the 3.24.1 publish; **3.24.1 LIVE on wordpress.org** (SVN r3810955) and on the docs site; nothing merged after it; gauges 3.24.1 / 2000, flat for seven weeks; the engine contract copy is v1.33.0 at engine `0fc9d05`). In this order:
  (1) **WordPress.org re-review:** confirm the plugin team's re-review (Erkki's request) passes, and answer any new finding at once — our first reply was two days past the 14-day deadline.
  (2) **CON-347:** a hint in the Campaign Intelligence settings on how to add the Smaily Recommendations block / shortcode to a page (Erkki approved, after 3.24.1).
  (3) **Snapshot guard for `smaily_connect_*`:** extend the integration-suite snapshot guard (`bin/lib-smly-snapshot.sh`) to the dev site's `smaily_connect_*` settings, which `EnvScrub::reset()` deletes (technical note above).
  (4) **CON-344 human check:** in a real Elementor Pro editor, a field name with markup in it shows as plain text in the "Other fields" rows (Elementor Pro is not in wp-env).
  (5) **Earlier post-release live checks:** CON-335 — confirm MiuMjau's oversized queue table emptied after the 3.24.0 update; CON-323 — once the engine switches prefix assignment on, connect a sandbox shop through a fresh setup link and check its keys carry the prefix and a second shop's same ids stay apart; CON-328 — a real payment-reminder send on a test store (unpaid order → email after the set minutes with a working `payment_url`, a paid order gets none); PRO-4252 / PRO-4253 on the client store. Carried with them: CON-311 and CON-222 (incl. the CON-288 real-browser check).
  Carried unchanged from the 2026-11-18 handoff: **waiting on others** (CON-324, CON-339 / CON-340 / CON-341, INT-289, INT-235, INT-283, CON-174 / CON-191, CON-175), the **low-priority backlog** (CON-314, CON-329, CON-337, the after-3.22.0 audit's L1 / L2, the 3.24.1 security audit's I1 — `get_current_url()` strips percent-encoded octets — and the rest of that list) and the **dev wp-env** note (stored engine key refused, 401 — a walk needs a fresh SANDBOX setup token; Plugin Check 2.2.0 installed) — the full text is in the previous handoff below.
  Linear: not updated by this record (no Linear access in this pass); the orchestrator records 3.24.1 live in Linear.

_Previous handoff (2026-11-18, session close after the 3.24.0 publish): queue was human checks after the release (carried, item 5; CON-344's Elementor Pro check added as item 4) → waiting on others → backlog → dev wp-env (all carried, by reference). Full text as it stood:_
  **Next session opens with** (2026-11-18, session closed after the 3.24.0 publish; **3.24.0 LIVE on wordpress.org** and on the docs site; nothing merged after it; gauges 3.24.0 / 2000, flat for seven weeks; the engine contract copy is v1.33.0 at engine `0fc9d05`). In this order:
  (1) **Human checks after the release:** CON-323 — once the engine switches prefix assignment on, connect a sandbox shop through a fresh setup link and check on the live engine that its catalog, order and browse keys carry the prefix, that a second shop's same ids stay apart, and that one shop's nightly list leaves the other's products alone; CON-328 — a real payment-reminder send on a test store: an order placed at the checkout and left unpaid at a bank-link or card payment page gets the email from the Transactional account after the set minutes, with a working `payment_url`, and a paid order gets none; CON-335 — confirm that MiuMjau's oversized queue table emptied after the 3.24.0 update; carried: CON-311 ("Edit design" in Safari with third-party cookies blocked, on a real https admin against the live engine) and CON-222 (incl. the CON-288 real-browser check); PRO-4253 on the client store (a guest cart abandoned from each storefront reaches its language's workflow); PRO-4252 on a store upgraded from a version that showed the fields at checkout.
  (2) **Waiting on others:** CON-324 — Tanel writes the invitation text (3.24.0 shipped the placeholder text); CON-339 — Jane's answer on how a help-centre article is made; CON-340 (the Shopify app guide) and CON-341 (the Magento extension guide) are new Stories blocked by CON-339: once Jane answers, the same guide work is done for those two plugins (Erkki, 2026-11-18); INT-289 — the engine's design starter for the payment reminder (a §23 design for `transactional.payment_reminder`, after which "Edit design" appears on the card by itself); INT-235 — the web push contract draft is requested (Erkki's rules are on INT-234); INT-283 — the customer identity analysis: the Woo input is posted, decisions D1–D10 are Erkki's (until the engine accepts an order with no billing email, CON-330's skip stays); CON-174 / CON-191 when the engine switches §19 / §20 and the embedded design page on (CON-191's create-automation still waits for Smaily's automations API); CON-175 when §21 "Try Intelligence free" is switched on in production.
  (3) **Backlog (low priority):** CON-314 — in review (PR open, bullet above); CON-329 — a cancelled order that was never paid is not sent to the engine; CON-337 — the contact import's log line; the after-3.22.0 audit's L1 (a Retry of a variable product's `not_built` catalog row sends only the parent, none of its variations). Carried: the after-3.22.0 audit's L2 (TranslatePress default language on a slug-less AJAX / Store API cart change); the stale `spec/RECENGINE_API_CONTRACT.md` copy; the untranslated `GdprHandler` export group labels; the 3.22.0 carry-overs (`IngestQueue::enqueue()` null ignored by the import, `is_running()` on an unreadable state in `ImportsOnConnect::start()` / `CatalogImportOnConnect`, TranslatePress `translation-languages` vs `publish-languages`, an engine non-2xx with `"error": ""` recorded as `ok`, the catalog `expected` count sent as `null` in §25); CON-269, CON-271, CON-272, CON-273, CON-274, CON-276, CON-208 (a one-way door), CON-217, CON-223, CON-56; candidates PRO-4102, PRO-4128, PRO-4002, PRO-4003, PRO-3444, PRO-4005.
  (4) **Dev wp-env:** it runs from `connect-woo` (`wp-env-connect-woo-5fca6546-*`, ports 8888 / 8889, the plugin mounted from the main checkout, the installation-report mu-plugins guard mounted), but the dev site's stored engine key is refused (401): a walk needs a fresh SANDBOX setup token first (check the tenant is the sandbox, never the production tenant). Plugin Check 2.2.0 is installed there.
  Linear: not updated by this record (no Linear access in this pass); CON-331 (the 3.24.0 release gate) is closed; CON-323, CON-328 and CON-335 stay open for their human checks (item 1); INT-285 and CON-323 have been told 3.24.0 is live.

_Previous handoff (2026-11-18, 3.24.0 bump prepared): queue was finish 3.24.0 (done: Erkki's proofread of the 38 Estonian texts, merge #355, tag, release.yml, wordpress.org, docs-site publish — recorded above, CON-331 closed) → human checks after the release (carried, item 1, with CON-335's queue check added) → waiting on others (carried, item 2; CON-324 moved there from the backlog; CON-339 / CON-340 / CON-341 added) → backlog (carried, item 3; CON-329 and CON-337 added) → dev wp-env (carried, item 4)._

_Previous handoff (2026-11-13, session close after the 3.23.0 publish): queue was human checks after the release (carried, item 1; CON-203's TranslatePress check folded into the backlog's L2; CON-290 (the first real installation report) and CON-284 (how the engine shows a stopped import) not carried in the 2026-11-18 list) → waiting on others (carried, item 2) → CON-314 and the backlog (carried, item 3) → dev wp-env (carried, item 4); after it merged #341, #343–#354 (contract v1.33.0, CON-323, CON-321, CON-326 / CON-327, PRO-4263 + CON-325, CON-328, CON-330, the pre-3.24.0 audit and its fixes) and #356 (CON-335), all in the 3.24.0 bump PR #355._

_Previous handoff (2026-11-13, 3.23.0 bump prepared): queue was the 3.23.0 release (done: merge #340, tag, release.yml, wordpress.org, docs-site publish — recorded above, CON-313 closed) → human checks after the release (carried, item 1) → waiting on others (carried, item 2) → CON-314 (carried, item 3) → backlog (carried, item 3) → dev wp-env (carried, item 4); the contract sync to v1.32.0 (#341) merged on top._

_Previous handoff (2026-11-13, after 3.22.0, batch STATUS record): queue was human checks after the release (carried, item 2) → CON-311 (done: #336, ships in 3.23.0) → the next release (in progress: the after-3.22.0 audit #339, the 3.23.0 bump PR #340, item 1) → waiting on others (carried, item 3) → backlog (carried, item 5; the nightly manifest per-product catch done: #337) → dev wp-env restart (done 2026-11-13, item 6)._

_Previous handoff (2026-11-13, session close after the 3.22.0 publish): queue was the CC-8 contract sync (done: #330 to v1.31.0, then #333 to engine `e91335f`) → human checks after the release (carried, item 1) → CON-174 / CON-191 / CON-175 (carried, item 4) → backlog (carried, item 5; CON-203, CON-286, CON-291, CON-304 and CON-305 done: merged #332, #334, #331, #329) → dev wp-env restart (carried, item 6)._

_Previous handoff (2026-11-13, 3.22.0 bump prepared (PR #327)): queue was the 3.22.0 release (done: merge, tag, release.yml, wordpress.org, docs-site publish — recorded above, CON-310 closed) → human checks after the release (carried, item 1) → CON-174 / CON-191 / CON-175 (carried) → backlog (carried, the pre-3.22.0 audit's open Info items added) → dev wp-env restart (carried)._

_Previous handoff (2026-11-04, session close after #315 / #311 / #316): queue was CON-282 store watch (done: CON-282 closed 2026-11-13) → the next release, suggested 3.22.0 (carried, item 1, now with #319–#323) → human checks in CON-222 (carried) → INT-225 (done: contract v1.28.0, #319, CON-284 closed), CON-290 (done, #321), CON-174 / CON-191 / CON-175 (carried) → backlog (carried) → dev wp-env restart (carried)._

_Previous handoff (2026-11-04, session close after the 3.21.1 publish): queue was CON-282 store watch (carried, item 1) → in flight #311 CON-302 and the CON-284 final report (done: merged #311, #315) → Estonian proofread of the in-flight texts (done, all approved) → human checks in CON-222 (carried) → CON-174 / CON-191 / CON-175, CON-290 (carried) → backlog (carried)._

_Previous handoff (2026-11-03, session close; revised 2026-11-04 for the 3.21.1 bump): queue was CON-282 / release gate CON-287 (done: #305, the audit #306, the bump #307, GitHub release, wordpress.org, Estonian proofread, docs publish — recorded above) → the product owner's store update (carried, folded into item 1) → CON-277 (done, #310, unreleased) → human checks in CON-222 (carried) → CON-174 / CON-191 / CON-175 (carried) → backlog (carried)._

_Previous handoff (2026-11-03, 3.21.0 bump prepared): queue was the 3.21.0 release (done: GitHub release, wordpress.org — recorded above) → the Estonian proofread and the docs-site publish (done, approved with no corrections) → human checks in CON-222 (carried) → CON-174 / CON-191 / CON-175 (carried) → backlog (carried, with the new CON-269…CON-277 items)._

_Previous handoff (2026-10-23, session close, 3.20.0 LIVE; carried to 2026-11-03): queue was the human checks in CON-222 (carried) → CON-218 (done, #284) → CON-174 / CON-191 / CON-175 (carried) → backlog (carried); CON-207, CON-206, CON-250, CON-245, CON-228, CON-246, CON-247, CON-255, CON-248, CON-236, CON-259, CON-251, CON-267, CON-268, the contract syncs v1.20.0–v1.24.0 and the pre-release re-audit (#296) merged on top._

_Previous handoff (2026-10-23, night, 3.20.0 bump prepared): queue was the 3.20.0 release (done: GitHub release, wordpress.org, docs publish — recorded above) → human checks (carried, now CON-222) → CON-218 (carried) → CON-174 / CON-191 / CON-175 (carried) → backlog CON-203 / CON-208 / CON-217 (carried), CON-206 (merged #279), CON-207 (merged #277), the dead `Cron` helpers (merged #276)._

_Previous handoff (2026-10-23, session close, 3.19.0 LIVE): queue was the human checks (carried) → CON-199 (done: #268–#271, #273) → CON-174 / CON-191 / CON-175 (carried) → backlog CON-203 / CON-206 / CON-207 / CON-208 (carried); CON-213, CON-214, the contract 1.18.0 sync (#274) and CON-219 (#275) merged on top._

_Previous handoff (2026-10-23, evening, 3.19.0 bump prepared): queue was the 3.19.0 release (done: GitHub release, wordpress.org, docs publish — recorded above) → human checks (carried) → CON-174 / CON-191 / CON-175 / CON-199 / CON-203 (carried) → the 3.19.0 audit's L2, L4, L5 (filed as CON-206, CON-207, CON-208) → backlog (carried)._

_Previous handoff (2026-10-23, #257–#261 merged): queue was the 3.19.0 re-audit (done, #264; disposition in the bump PR) → the 3.19.0 release (prepared, see above) → human checks (carried) → CON-174 / CON-191 / CON-175 / CON-199 (carried) → backlog CON-56 (done, #263)._

_Previous handoff (2026-10-22, evening, #251–#255 unreleased): queue was the human checks after 3.18.0 (carried into the block above) → CON-174 / CON-175 / CON-191 (carried) → CON-182 (done, #258) → backlog CON-2 (done, #257) / CON-57 (done, #259); CON-196 (#260) and CON-202 (#261) merged on top._

_Previous handoff (2026-10-22, session close, 3.18.0 LIVE): queue was the human checks after 3.18.0 (carried into the block above) → CON-173 (done, #254 + #255) / CON-174 / CON-175 → CON-182 → backlog CON-171 (done, #253) / CON-2 / CON-57._

_Previous handoff (2026-10-22, 3.18.0 bump prepared): queue was the 3.18.0 release (done: GitHub release, wordpress.org, docs publish — recorded above) → CON-173 / CON-174 / CON-175 / CON-182 → backlog CON-170 / CON-171 / CON-180; the rest carried into the block above._
- Dev wp-env (main checkout) is still connected to the synthetic test tenant "Beauty Synthetic (live-walk)" (Erkki approved 2026-10-06), but **the engine refuses its API key (401, since 2026-10-06)** — a fresh SANDBOX setup token is needed for any walk. The durable snapshot (`~/.local/state/smaily-connect/`) holds the same refused key: it was saved before PRO-3888's ping check existed, so after the new token's exchange run `bash bin/lib-smly-snapshot.sh snapshot` to replace it. Residue on that tenant: one test order (external id 11) + its test customer. With the PRO-3859 code checked out, the dev site's Action Scheduler tries a real nightly manifest to that tenant (approved 2026-10-06; it answers 401 until the reconnect). **On the Mac, wp-env runs on 8898/8899** (`WP_ENV_PORT=8898 WP_ENV_TESTS_PORT=8899`) because port 8888 is taken — pass the same variables to every later `wp-env run`/`stop`.

_Previous handoff (2026-10-17, session close): queue was the re-audit → release → docs publish (re-audit done 2026-10-22, #243; release prepared in the block above), human items and backlog (carried into the block above); done before the bump: the contract sync to v1.17.0, CON-169 (#244), CON-172 (#245)._

_Previous handoff (2026-10-16, session close, PR #235 first version): queue was the re-audit → release → docs publish, the #234 follow-up (merged as #236), human items, backlog with PRO-4097 / PRO-4098 / PRO-4100 / PRO-4101 (all merged #237–#240); the rest carried into the block above._

_Previous handoff (2026-10-09, session close): queue was the Dependabot dismissals → human items → backlog (PRO-4002, PRO-4003, PRO-3444, PRO-3898, PRO-3892 / PRO-3891); the dismissals were done 2026-10-16 (PRO-3858 Done), the human items and PRO-4002 / PRO-4003 / PRO-3444 carried into the block above._

_Previous handoff (2026-10-08, session end): #202–#213 merged and 3.17.0 released on GitHub; queue was the wordpress.org publish → ET proofread → human items → PRO-3989/3996/3997 — the code items merged (#216–#218), the rest carried into the block above._

_Earlier handoff (2026-10-06, session end): #183–#200 merged after 3.16.1; queue was the 3.17.0 re-audit → PRO-3908 → PRO-3907 → PRO-3981 → human items — all done or carried into the block above._

_Previous entry (2026-10-06, mid-session, PR #192): #183–#191 merged on main after
3.16.1; #192 (PRO-3888) and #193 (PRO-3897) open; queue PRO-3881 + PRO-3882 →
PRO-2384 → PRO-3899 → PRO-3902; the dev connection's key refused (401)._

_Earlier entry (2026-10-06, 3.16.1 bump prepared on `release/3.16.1`):
**3.16.0 went LIVE on wordpress.org** 2026-10-06 (GitHub release 3.16.0, CI asset
932 500 B, SHA256 `470d42bc…23feaf3b`, verified). Merchant docs site published the
same day (smaily.com/connect-woo/, md5 matched main at `6022d58`) incl. the
Elementor Pro guide and the consent-scenarios section. The 3.16.0 release-gate
details (PCP 0 errors / 10 accepted warnings, gates) are in the 3.16.0 row of
`docs/audits/INDEX.md`._

**3.16.0 — what it carries** (everything merged after 3.15.0, `3afff33..e1dcc18`;
the merchant-facing list is the `= 3.16.0 =` changelog in `readme.txt`; the
why of each item is in DECISIONS under the named issue):
- **Storefront recommendations** (contract §15, v1.9.0 → v1.11.0): block
  `smaily/recommendations` + `[smaily_recommendations]` shortcode (PRO-3788).
  The page prints one empty, cacheable container; `sc-recs.js` (its own IIFE
  pass) fetches the cards after load from the public
  `GET /wp-json/smaily-connect/v1/recommendations` route, only with marketing
  consent (PRO-3835). The route names a logged-in shopper by user id
  (profiling-gated) and a guest by the visitor-token cookie; `no-store,
  private`; `Sec-Fetch-Site` guard; 10 s engine timeout; answer cached 1 h,
  failure 10 min; an engine timeout/5xx pauses every shopper's calls for
  2 min (`smly_rec_storefront_paused`, PRO-3857). Context-cookie clear rule on
  a `smaily_rec` landing without `smaily_ctx` (both writers).
- **Guest visitor token** (PRO-3845, contract v1.11.0 §5): a guest buyer with
  marketing consent and no token gets a store-created `vs_` + 22 token at
  checkout (cookie + `_smaily_visitor_token` order meta).
- **Marketing consent = explicit yes** (PRO-3849): `Support\MarketingConsent`
  + `public/js/lib/marketing-consent.ts` — the WP Consent API consent cookie
  for the category is `allow` AND `wp_has_consent()`. Behaviour change: a store
  with the API but no banner storing consent stops sending browse events.
- **Visitor-token hardening** (security audit parts 2–3, PRO-3857/PRO-3860): a
  link takes only the engine `vt_` token; every send path (order, route, login
  merge, `/relay`) reads the shape-checked cookie on the server and sends a
  `vs_` token only with consent; `/relay` strips a body token.
- **Elementor Pro "Smaily" form action** (PRO-3806; host check on
  `elementor_form_url`, PRO-3831) + a step-by-step docs guide.
- **Catalog import on connect** with a Hold back notice (PRO-3743);
  **automations show the engine's stored state** — Off / Test mode / Waiting /
  Live (PRO-3707); **soft opt-in requirements** named in the All-customers
  warning (PRO-3609); **browse-toggle consent line** (PRO-3673).
- **Smaily writes:** profiling choice + purchase marker only to an existing
  contact (PRO-3627); code 203 fails the row at once (PRO-3750);
  `over_10_products` written on every cart reminder (PRO-3796).
- **Security:** new connections only on `https://intelligence.smaily.com`
  (PRO-3623); `/relay` hardening — `external_id` stripped, one 3 s attempt,
  per-IP limit always on (PRO-3620).
- **Contract** synced byte-identical through v1.9.1 (engine `41fe5cb87f41`),
  v1.10.0 (`967287f541fa`), v1.11.0 (`5d66cce797a8`) and **v1.12.0**
  (`15785a08a5db`, md5 `d4a98e3d…`). v1.12.0 adds the §3c nightly catalog
  manifest — not built (PRO-3859, after 3.16.0); no wire shape we send changed.
  Since then **v1.12.1** (`4e2c2db`, md5 `d14cf751…`, 2026-10-16, PRO-4051):
  §5 wording — an omitted order attribution field keeps the stored value,
  `null` rejects the order; the plugin already omits them, the mock now
  rejects `null`.
  Since then **v1.13.0** (`bcc107b`, md5 `d7717a7a…`, 2026-10-17, PRO-4088,
  PRO-4108): §8 export retention block lists twelve kinds of data, exact
  `vt_`/`vs_` token formats + "opaque, up to 64 characters", one §15 token
  lifetime rule, attribution every 15 minutes; no plugin code or mock change.
  Since then **v1.17.0** (`bbd2be691a63`, md5 `8ff8c9f3…`, 2026-10-22,
  CON-166 / CON-51), via v1.14.0–v1.16.0: 14-month retention + §16 store
  uninstall; §11–§13 setup fields + §17–§20; §21 onboarding start; §22/§23
  email designs. No plugin code change; the mock exchange map returns the new
  live endpoint keys.
  Since then **v1.18.0** (`00320ba7`, md5 `c3076d31…`, 2026-10-23, INT-145 /
  INT-151 / INT-150 / INT-147 / INT-146): §16 disconnect pauses, never
  deletes; §19 test send is a button; §20 go-live waits for nothing; §12
  `notice`; §22 embedding; §23 workflow id for every email + `smaily_subdomain`
  / `created_by`. No plugin code or mock change.
  Since then **v1.20.0** (`b23e330`, md5 `8193973c…`, 2026-10-28, INT-180 /
  INT-185), via v1.19.0–v1.19.1: §24 console entry (not live); orders kept 60
  months; `config.history`, §4 customer scope, §5 history horizon with
  `skipped` / `skipped_orders`, §25 history progress. The D6 invariant counts
  `skipped`; the mock follows (CON-228).
  Since then **v1.21.0** (`63d5b84`, md5 `b22f383b…`, 2026-11-02, INT-171):
  several websites in one engine store — optional `store_config` (§1, §25),
  `websites` (§3), `website` (§4, §5, §15). A single-website store sends none;
  no plugin code or mock change.
  Since then **v1.22.0** (`d5cd2a6`, md5 `5df077dc…`, 2026-11-02, INT-194):
  an identity merge binds a store-created `vs_` token like an order (§7) and
  renews a token's 14 months (§5, §15); no shape change. CON-251 then made the
  plugin create a token at login for a consenting customer (mock follows §7).
  Since then **v1.23.0** (`a35a94d`, md5 `0f1c090d…`, 2026-11-02, INT-195):
  a customer who logs in with marketing consent is a third §4 group, sent at
  that login before the merge; a §7 `404 customer_not_found` may be retried
  once after the customer is sent; no shape change. CON-268 then made the
  plugin do both, from a background action queued at login.
  Since then **v1.24.0** (`0b2f429`, md5 `034055b5…`, 2026-11-03, INT-193):
  the contract states what the engine does — one `401 unauthorised` for every
  bad key (`api_key_revoked` removed), catalog/browse 1–1000 items (100
  recommended, `config.batch_size_max` now 100), UUID `event_id` examples,
  `unmapped_attributes` on every catalog `200`, optional `merge_ts`, UTC
  offsets accepted; no shape change, no plugin code change (mock follow-ups
  listed in the bullet).
  Since then **v1.25.0** (`fe1728a`, md5 `7c88b708…`, 2026-11-03, INT-207,
  INT-209; engine main `54360b2` does not change it again): the §1 setup
  exchange names the engine store's Smaily account (`smaily_subdomain`) — the
  plugin and the mock follow (CON-289, bullet below); §18 brand kit gains
  `accent_colour`, `button_radius`, `heading_font_family` and the PUT answer
  `designs_updated`, and saved designs follow a kit change with a new §23
  `version` — the plugin calls no §18 and acts on no `version`, so no change.

**Security delta audits for 3.16.0** (all in `docs/audits/`, rows in
`INDEX.md`): part 1 `3afff33..066724d` — 0 Medium+, 2 Low (both fixed,
PRO-3831/3832); part 2 `066724d..1fcae5d` — 1 Medium + 2 Low (all fixed,
PRO-3857); part 3 `1fcae5d..e1dcc18` — **0 Medium+, 1 Low, 5 Info; 3.16.0
may proceed.** Part 3's Low is engine-side and pre-existing (an invented `vt_`
link token can still collect an attacker's browsing through retro-binding;
fix proposed to the engine team); it also answers part 2's open question —
the engine creates a token binding from an order only for `vs_`.

**Owed after 3.16.0 ships:**
- **MiuMjau needs a Customers re-import** (Import existing data → Customers);
  only a handful of engine customers carry a store id, so most logged-in
  shoppers see no cards until then. The readme Upgrade Notice says the same to
  every store.
- **Estonian proofread** of this cycle's new ET strings and docs-site text
  before the docs site is published (PRO-1520 gate).
- **Human acceptance:** a real Elementor Pro submission (no licensed Elementor
  Pro in wp-env); one sandbox §15 guest request (expect 200 `{slots: []}` for a
  made-up `vt_…`) — not live-checked, the dev wp-env had no engine connection;
  cards for a returning guest buyer on a real store.
- Follow-up candidates: PRO-3859 nightly manifest.

**On branch `fix/smaily-refusals-and-checkout-token`, after the 3.16.0 cut:**
- PRO-3862: every non-101 Smaily body code now fails the row as
  `permanent_envelope_<code>` with Smaily's message, or (225 only) is retried;
  none is marked sent. DECISIONS PRO-3862.
- PRO-3863: a fresh guest token wins over a malformed visitor cookie in either
  checkout-hook order — verified it cannot happen today; a unit test pins it.

Also 2026-10-06 (**PRO-3822 docs + copy, on a PR branch:** the merchant docs
say Campaign Intelligence is connected in Step 4 (not Step 1) and name the
import buttons as shown — Start import (Contacts), Import now (CI imports);
the Import existing data card says the catalog import starts on connect. ET
docs + `-et.po` await the proofread.)

**PRO-3821 (after 3.16.0):** an import tick that runs after Cancel / Hold back
sends nothing and leaves the import cancelled (rec-engine and contacts).
**PRO-3818:** the mock engine records a browse event's `smaily_rec_id` /
`smaily_ctx` / `smaily_visitor_token` only when sent, so the PRO-1712 test can fail.

**Outcome gauges (2026-10-06, before the 3.16.0 publish):** wordpress.org
version 3.15.0, active installs 2000 (bucketed; flat since 2026-09-24 — two
weeks flat, say so at the scribe pass); releases 3.15.0 (2026-09-29), 3.14.0
(2026-09-24), 3.13.0 (2026-09-10), 3.12.1 (2026-09-08), 3.12.0 (2026-09-07).

Prior: 2026-09-29 (**3.15.0 is LIVE on wordpress.org** — published
2026-09-29: GitHub release `3.15.0` → `8ca7678` (PR #149, release.yml run
36626797184 green), CI asset verified (verify-release-zip exit=0, 905193 B,
SHA256 `f3e67f9d5cf8a643bdf55b9d4048a5763eaa6849411fbb74a4fd976f5ef338e4`);
`./release.sh -u sendsmaily` run by Erkki on 2026-09-29 from his release
clone on his other machine. Confirmed: the wordpress.org API
(`…/plugins/info/1.0/smaily-connect.json`) returns version **3.15.0**
(last_updated 2026-09-29), the SVN trunk `Stable tag` is 3.15.0 and
`tags/3.15.0/` exists. **Unreleased on main after 3.15.0:** nothing — the
only commits after `8ca7678` are docs (`15ec93d` audit: record the 3.15.0
release gate, and this one). **Outcome gauges (2026-09-29, after publish):**
wordpress.org version 3.15.0, active installs 2000 (bucketed, flat vs the
same-day 3.14.0 baseline); releases 3.15.0 (2026-09-29), 3.14.0 (2026-09-24),
3.13.0 (2026-09-10), 3.12.1 (2026-09-08), 3.12.0 (2026-09-07). Next session
opens with: human acceptance on real stores — PRO-3406 checkout newsletter
tick, PRO-3335 product link from a real email, PRO-3190 with Prike's adapted
template; CLIPRO-205 live-store check by Erkki (due 02.10); PRO-2393 closes
once GitHub's Dependabot re-scan shows zero open alerts (lockfile already
patched); then backlog candidates PRO-3435, PRO-3427, PRO-3408 (needs Erkki's
decision), PRO-3405 (human ET proofread).)

Prior: 2026-09-29 (**3.15.0 GitHub release published 2026-09-29
(tag `3.15.0` → `8ca7678`, release.yml run 36626797184 green, asset verified:
verify-release-zip exit=0, 905193 B, SHA256
`f3e67f9d5cf8a643bdf55b9d4048a5763eaa6849411fbb74a4fd976f5ef338e4`);
wordpress.org publish PENDING — Erkki runs `./release.sh -u sendsmaily` from
his release clone on the Linux machine.** Release gate: PCP on the CI-built
ZIP of dry-run 36625836258 — 0 ERRORS / 9 WARNINGS: the 3.14.0 accepted seven
(`QueueJanitor.php:225`, `EventsEndpoint.php:728`, `BackfillJob.php:513` —
`DirectQuery` + `NoCaching` each; `HookHandler.php:266` `DynamicHooknameFound`)
plus two new `DynamicHooknameFound` false positives, one each at
`TransactionalPayloadBuilder.php:159` and `:230` (class-constant hook names
PCP cannot resolve), accepted by Erkki (`docs/audits/INDEX.md` 3.15.0 row). The bump
commit (`Bump to 3.15.0`, PR #149) sets the version in the eight files CLAUDE.md step 1
names, adds the `= 3.15.0 =` changelog + Upgrade Notice to `readme.txt`, and
the `.pot` Project-Id-Version (i18n by hand: `bin/build-i18n.sh` on macOS
reshuffles the `.po` and fails in its `sed` step; the new admin strings were
already in the `.pot`/`-et.po`, and CI's `release.yml` rebuilds the shipped
`.mo`/`.json` on Linux). **In 3.15.0 (unreleased on wordpress.org until the
SVN publish): PRO-3335,
PRO-3192, PRO-3434, PRO-3410, PRO-3407, PRO-3406, PRO-3426, PRO-3190, PRO-3411; CI fixed by PRO-1708 + PRO-3428** — first session on the MacBook, orchestrated.
**3.15.0 security delta audit (PRO-3431, `3d5643f..5661b4a`): 0 Blocking/Critical/High/Medium, 2 Low, 10 Info — 3.15.0 may proceed;** PCP ran at the release gate (above); Low 1 (new-account newsletter tick overrides a prior Smaily unsubscribe) accepted by Erkki (PRO-3433), Low 2 (lenient/unbounded profiling timestamp parse) fixed before release (PRO-3434) — `docs/audits/SECURITY_DELTA_AUDIT_2026-09-29_3.15.0.md`.
**PRO-3406** — in consent mode a registered buyer's newsletter tick now
reaches Smaily: it is saved as the store's consent record `user_newsletter = 1`
by one writer, `HookHandler::record_newsletter_optin()` (consent mode after the
wizard only; only ever 1, never on an unticked box), and the existing
meta-transition handler sends `is_unsubscribed = 0`. Fed by the classic
checkout (`woocommerce_checkout_update_user_meta`, logged in or new account),
My Account registration (`woocommerce_created_customer` + the
`woocommerce-register` nonce) and the block checkout (order meta
`_smaily_newsletter_optin` from the request hook → recorded on
`…_checkout_order_processed`, when a new account's id exists; an unticked
resubmission deletes the order meta). `ContactAudience` unchanged; merchant
docs already promised this, so no site edit. DECISIONS PRO-3406. Unit-proven
per flow in `HookHandlerTest`; `tests/Integration/CheckoutNewsletterOptinTest`
written, NOT run; each flow on a running store is human acceptance. Consent
surface → include in the next focused security re-audit. Readme changelog
line belongs to the next bump.
**PRO-3426** — that order meta is now in the WP Privacy tools: the exporter
lists one item per marked order (order number + "Newsletter consent given at
checkout: Yes", group "Newsletter consent (order meta)"), the eraser removes it
from every order of the requester (`GdprHandler`; `orders_for()` became a
protected unit-test seam). `DATA_MODEL_GDPR.md` lists it; DECISIONS PRO-3426.
Unit-proven in `GdprHandlerTest`; `RecEngineGdprTest::
test_newsletter_consent_marker_is_exported_and_erased` green on a local
wp-env (Colima) in BOTH legacy and HPOS order storage (filtered run, 9/9). Merchant
docs already say export/erase cover the plugin's data — no site edit.
**PRO-3190** — order and shipping confirmations carry what a real
confirmation template shows (`TransactionalPayloadBuilder`, DECISIONS
PRO-3190): `order_subtotal`/`order_tax`/`order_shipping` formatted like
`order_total` plus `_raw` copies of all four, `order_status` +
`order_status_id`, `payment_method_id` + `shipping_method_id`,
`product_discount_percent_N`; addresses, delivery name, phone and
`customer_note` only behind the new WooCommerce-tab switch **Customer details
→ Include addresses, phone and order note** (default OFF,
`smly_plus_transactional_personal_data_enabled`); two extras filters
(`smaily_connect_transactional_email_fields` / `…_product_fields`, guarded:
built-ins win, key/scalar/length/20-key rules, Throwable-safe); `build()`
takes the trigger (also from "Send again"). Existing fields unchanged; GDPR
erasure blanks the new keys (allowlist redaction, pinned by a unit test).
Merchant docs (EN+ET) list the fields, the switch and how to move a template;
ET admin strings added to the `.po` by hand. Per-send field count grows by up to 35
— see PRO-3409 (resolved: Smaily has no per-send field limit, confirmed by
Erkki 2026-09-29; `docs/API.md` §6).
**PRO-3335** — new merge tag `product_url_1..10` beside the existing seven
product fields, same name in order confirmation, shipping confirmation and the
abandoned-cart reminder (`TransactionalPayloadBuilder`, `CartPayloadBuilder`,
shared `ProductMatrixBuilder::product_url()`): a plain permalink, no tracking
parameters; a variation links with the bought options (confirmation) or the
cart's variation (reminder); empty when the product is gone or not published.
Existing fields unchanged; merchant docs Merge-tags tables (EN+ET) and the
legacy `readme.md` list updated (that file was then removed from git in PRO-3411 —
the email field list now lives only in the docs site). Per-send field limit
was unverified (PRO-3409) — now confirmed: there is none (Erkki, 2026-09-29).
**PRO-3192** — the newest profiling choice wins over an older opt-in on the
Smaily contact: the registry value is now the opt-out's moment (Unix time of a
store-side opt-out; `0` for one mirrored from a Smaily read-back; `true` =
recorded before PRO-3192); `refresh()` lets a `'1'` lift it only when
`smaily_rec_profiling_ts` (now returned by `Client::get_contact_consent()`) is
newer — an older `'1'`, one with no timestamp, or any `'1'` against a
pre-PRO-3192 entry keeps the shopper opted out and writes the opt-out again.
DECISIONS PRO-3192 + `DATA_MODEL_GDPR.md` registry row. **PRO-3434** — that timestamp counts only in the exact `IsoDate` Z form (`IsoDate::parse_z()`) and at most 5 minutes in the future; "tomorrow", other formats or a future date count as older (DECISIONS PRO-3434). **PRO-3410** — the unit
`WP_User` test doubles declare their properties, so `ci:strict` is green on
Homebrew PHP 8.3/8.5 too (21 risky tests were a PHP-display-deprecations
artifact). **PRO-3407** — FAQ (EN+ET) now says the customer import covers
registered accounts, not guest-only buyers. **PRO-3411** — the old upstream
`readme.md` is no longer tracked (it collided with `README.md` on a
case-insensitive Mac disk); `README.md` now points to the docs site's Merge
tags section, the only email field reference. **PRO-2393** — the ten Dependabot
alerts in `blocks/package-lock.json` (dev-only, never in the ZIP) are cleared by
in-range updates plus `overrides` in `blocks/package.json`; block builds are
byte-identical, but `wp-scripts start --hot` (unused) no longer starts under the
forced webpack-dev-server 5. ET wording of all of the above
awaits the PRO-3405 proofread. **Integration NOT run locally** for any of these except
PRO-3426's filtered `RecEngineGdprTest` (Docker now runs on the MacBook via
Colima; the full suite there is still unproven); the full suite ran GREEN in
CI on the bump PR #149 ("Integration suite (wp-env)", run 36624032175), and
the focused security re-audit is done (above). Next session opens
with: confirm wordpress.org shows 3.15.0
(`https://api.wordpress.org/plugins/info/1.0/smaily-connect.json` → `version`);
then human acceptance — PRO-3406 on a real store, PRO-3335 with a link from a
real email, PRO-3190 with Prike's adapted template; CLIPRO-205 live-store
check by Erkki (due 02.10).)

Prior: 2026-09-24 (**3.14.0 is LIVE on wordpress.org** — published
2026-09-24: bump commit `3d5643f` pushed to `sendsmaily/smaily-wordpress-plugin`
main, GitHub release `3.14.0` targeting that full SHA, `release.yml` run
35996975422 green; the CI asset re-verified locally with
`bin/verify-release-zip.sh … 3.14.0` exit=0 (build-hash `3d5643f`; NB the
script must run from the repo root — run elsewhere, its bundle-scope check
can't find jsdom and reports a false FAIL); `./release.sh -u sendsmaily` run
by Erkki (SVN r3711242); the wordpress.org API and the SVN trunk Stable tag
both confirm **3.14.0**. A dedicated release clone now lives at
`~/Allalaadimised/smaily-release`. The merchant docs site was published over
FTPS twice today at Erkki's explicit request WITHOUT the usual ET proofread
(PRO-1520 gate) — the live copy is byte-identical to `docs/site/index.html`
at this commit. **Unreleased on main after 3.14.0:** nothing. Next up:
PRO-3190 (order-confirmation fields for real templates, design playback
first), PRO-3192 (newer-choice-wins opt-out timestamp).)

Prior: 2026-09-24 (**3.14.0 bumped + built locally — commit
`3d5643f` (`release: 3.14.0`), NOT pushed; publication by the orchestrator.**
First the focused re-audit of `3b0ede0..7cbdc75` (PRO-3189 + PRO-3191, the
consent surface) — **0 Blocking / 0 Critical / 0 High / 0 Medium / 0 Low, 5
Info; both Lows of the morning gate RESOLVED; 3.14.0 may proceed** (commit
`6edfa6c`, addendum in `docs/audits/SECURITY_DELTA_AUDIT_2026-09-24_3.14.0.md`,
register row in `docs/audits/INDEX.md` extended). Then the bump in the eight
places (header ×3, `package.json`, `package-lock.json` ×2, `readme.txt` Stable
tag + `= 3.14.0 =` changelog + Upgrade Notice, `docs/INSTALL.md`, the three
test pins) and `bin/build-i18n.sh` (`.pot` Project-Id-Version + line
references only; the PRO-3189 button string already translated). Local build
from the clean bump commit: **`bin/verify-release-zip.sh smaily-connect.zip
3.14.0` exit=0** (build-hash `3d5643f`, 383 entries); **Plugin Check on the
BUILT ZIP 0 ERRORS / 7 WARNINGS** — the same seven accepted warnings as the
morning gate, nothing new; `ci:strict` exit=0 after the bump (PHPUnit unit
**843 / 2 372 assertions**, vitest **318 / 42 files**, PHPStan OK, PHPCS 0
errors). The CI release ZIP is the shipped artifact; this local build is the
reference.
**Unreleased on main after 3.13.0:** PRO-2449, PRO-3187, PRO-2513, PRO-3189 and
PRO-3191 — all in the 3.14.0 bump, which is committed locally but NOT yet
pushed, tagged or published.)

Prior: 2026-09-24 (**PRO-3191 — a durable store-side profiling
opt-out now holds until an EXPLICIT opt-in.** A successful Smaily read of a
contact with no `smaily_rec_profiling` value (or no contact at all) used to
clear the opt-out registry — so an opt-out made while the Smaily write was
impossible (wizard unfinished, reachable since PRO-3189, or a failed write) was
silently wiped at the next read after the daily cache expired, and profiling
resumed. `ProfilingConsent::refresh()` now keeps the shopper opted out unless
the contact carries `'1'` (or they opt back in from My Account, unchanged),
and writes the opt-out (`smaily_rec_profiling` 0 + `_ts`, the existing upsert)
to a FOUND contact that lacks the field; never to a not-found one (the upsert
would create a contact). Explicit `'0'` / unsubscribed unchanged. Also unifies
the ET label of the PRO-3189 button to "Loobu personaalsetest soovitustest".
Merchant docs (EN+ET), `DATA_MODEL_GDPR.md` registry row and DECISIONS
PRO-3191 updated. Gates: `ci:strict` exit=0 (PHPUnit unit 843, vitest 318);
integration **OK (306 tests / 1 818 assertions)**, sandbox tenant "Smaily
Connect test" restored. **The focused re-audit before the 3.14.0 bump must
cover PRO-3189 + PRO-3191** (both consent surface).
**PRO-3189 — fixes the two Low findings of the
3.14.0 gate's delta security audit on the PRO-2513 section.** (1) The gate is
now `RecEngineSettings::sending_allowed()` ALONE (render + POST) — the section
shows whenever Campaign Intelligence is connected and active, wizard finished
or not, because engine ingest doesn't wait for the wizard. (2) The "couldn't
load" state keeps its notice and adds one "Opt out of personalised
recommendations" button (ET "Loobu personaalsetest soovitustest" since PRO-3191; no checkbox,
nothing pre-ticked) — same nonce + logged-in checks, a distinct
`ProfilingConsentAccount::OPT_OUT_FIELD` the handler treats as opt-out only
(a crafted checkbox field alongside cannot opt in). Without a Smaily client the
opt-out still lands in the durable registry (`may_profile()` /
`known_preference()` → false, next load shows the box unticked) and reaches the
engine. Merchant docs (EN+ET) updated; DECISIONS PRO-2513 amended ("Superseded
in part by PRO-3189"). Gates: `ci:strict` exit=0 (PHPUnit unit 837, vitest
318); integration **OK (305 tests / 1 806 assertions)**, sandbox tenant "Smaily
Connect test" restored. **A focused re-audit of this delta follows before the
3.14.0 bump** (consent surface).
**PRO-2513 — the My Account "Smaily Campaign
Intelligence" section shows only where Campaign Intelligence is live.** It used
to render on every store, even one that never connected the engine — an untrue
data-processing claim to shoppers. `ProfilingConsentAccount::is_shown()` =
`SetupState::completed() && RecEngineSettings::sending_allowed()` now gates both
`render()` and `handle_post()` at call time (hooks stay registered, so connect
/ disconnect take effect on the next page load; a hidden section keeps every
stored preference and accepts no submit). When shown, the checkbox reflects the
new display accessor `ProfilingConsent::known_preference()` (?bool: durable
opt-out → last successful read → `null`); on `null` the section shows "We
couldn't load your preference right now. Please try again later." (ET
translated) and no form. `may_profile()` and its caches are unchanged —
`fallback_on_error()` reads the same `stored_preference()`. Merchant docs (EN+ET)
name the section as shoppers see it and say when it shows. **This touches a
consent surface — covered by the 3.14.0 gate's delta security audit below:
no Medium or higher; 2 Low follow-ups on when the opt-out control is
unavailable (engine connected before the wizard's Finish; the "couldn't load"
state).**
Gates: `ci:strict` exit=0 (PHPUnit unit 831, vitest 318); integration **OK (304
tests / 1 793 assertions)**, sandbox tenant "Smaily Connect test" restored.
DECISIONS PRO-2513.
**Unreleased on main after 3.13.0** at that point: PRO-2449 (header
description), PRO-3187, PRO-2513, PRO-3189 and PRO-3191.
**3.14.0 release gate RAN (2026-09-24, pre-bump):** the delta security audit
over `3.13.0..8c26eed` came back **0 Blocking / 0 Critical / 0 High / 0 Medium,
2 Low, 6 Info — 3.14.0 may proceed** (both Lows are on the PRO-2513 opt-out
control's availability: hidden while the engine is connected but the wizard is
unfinished; withheld in the "couldn't load" state while the gate fails open).
Plugin Check against the built ZIP is **0 ERRORS, 7 WARNINGS** (0/9 at the
3.13.0 gate; no new ERROR and no new warning class — the −2 are the classes
`f110dab` fixed at the 3.13.0 bump), with `bin/verify-release-zip.sh …
3.13.0` exit=0 (pre-bump, clean build-hash), `ci:strict` exit=0 (PHPUnit unit
831, vitest 318) and integration **OK (304 tests / 1 790 assertions, 1
pre-existing skip)**, sandbox tenant "Smaily Connect test" restored. Report:
`docs/audits/SECURITY_DELTA_AUDIT_2026-09-24_3.14.0.md`, register row in
`docs/audits/INDEX.md`.)

Prior: 2026-09-24 (**PRO-3187 — transactional emails pick their
Smaily workflow by the order's language on a multilingual store.** Until now
the order and shipping confirmations always went through one workflow: the gate
asked for the workflow with no language, and Settings showed one row per
trigger. A transactional workflow must be single-section, so routing by
language inside Smaily was never an option either. Now, whenever the store has
more than one detected language, both transactional sections show one workflow
row per language (all on the transactional account), whatever the multilingual
mode — Mode C's in-Smaily branching can't apply here. `TransactionalGate::
resolve_if_open()` takes the order and resolves its language through
`ContactLanguageResolver::for_order()`. The Router resolves transactional
triggers without the mode collapse: exact language → default-fallback row →
the `default` row, so a store's existing single row keeps sending after the
upgrade. The native-WC-email suppression filters now take the email's order
(2nd filter arg), so suppression always matches the send decision for that
order; the Event Log "Send again" path passes the order too. The merchant docs
gained the per-language note in Transactional emails and a new **Merge tags**
section (`#set-merge-tags`, EN+ET) that lists every field the Welcome / First
order / Abandoned cart / Order confirmation / Shipping confirmation emails
carry. Known limits (not in scope): `for_order` reads only WPML's
`wpml_language` order meta, so on Polylang a guest order resolves to the
default language; TranslatePress / site-locale codes (`et_EE`) vs the
resolver's short codes mismatch the same way they already do for the A/B
automations. Gates: `ci:strict` exit=0 (vitest 318); integration **OK (300 tests /
1 781 assertions, 1 pre-existing skip)**, sandbox tenant "Smaily Connect test"
restored. DECISIONS PRO-3187.
**Unreleased on main after 3.13.0** at that point: PRO-2449 and PRO-3187.)

Prior: 2026-09-10 (**3.13.0 is LIVE on wordpress.org** — released
2026-09-10, 10:26 GMT. Version bumped to **3.13.0** in the eight places
CLAUDE.md lists (`smaily-connect.php` ×3, `package.json`, `package-lock.json`
×2, `readme.txt` Stable tag + Changelog + Upgrade Notice, `docs/INSTALL.md`,
and the three test pins `ConstantsTest` / `tests/bootstrap.php` /
`tests/phpstan-bootstrap.php`); the readme changelog now carries the nine
merchant-facing 3.13.0 lines (page-builder landing page, the Campaign
Intelligence tab copy, deactivation stopping the background jobs, the single
locked upgrade run, the autoloaded profiling-cache purge, the hourly schedule
check + AS history prune, the queue erasure, the checkout-block console
warning, the migration guide). Riding the bump: the three PCP suppressions the
gate audit named (`QueueJanitor::table_exists()` wrapped in
`phpcs:disable`/`enable` — PCP does not honour the line-level ignore there;
`UnfinishedPrepare` added to the erasure DELETE's disable list in
`Smaily\EventQueue`; `set_time_limit( 300 )` annotated with
`Squiz.PHP.DiscouragedFunctions.Discouraged` + its reason), `UpgradeLock::
OPTION` added to `EnvScrub`'s `$keys_to_flush` (the autoload=false object-cache
trap), and **`CHANGELOG.md` retired to a pointer** at `readme.txt` + the GitHub
releases (PRO-2394; it had stopped at 3.5.0 while readme.txt kept moving —
DECISIONS PRO-2394, `docs/INDEX.md` row updated). i18n catalogs rebuilt for
3.13.0 with `bin/build-i18n.sh`. Local pre-flight on a clean tree:
`bin/verify-release-zip.sh smaily-connect.zip 3.13.0` **exit=0** with a clean
(non-`-dirty`) `build-hash.txt` in the ZIP, and `ci:strict` **exit=0**.
**Release state: 3.13.0 is LIVE on wordpress.org (2026-09-10, 10:26 GMT).**
GH release `3.13.0` on `fbb3608`; CI run 34465806559 green; the attached asset
(895 134 B) re-verified locally — `bin/verify-release-zip.sh smaily-connect.zip
3.13.0` exit=0, build-hash `fbb3608`; `./release.sh -u sendsmaily` run by Erkki;
the wordpress.org API and the SVN tag both confirm **3.13.0**. The merchant docs
site was published over FTPS at 09:58 UTC — the live copy at
`https://smaily.com/connect-woo/` is byte-identical to `docs/site/index.html`.
**Unreleased on main after 3.13.0:** PRO-2449 — the plugin header
`Description:` no longer carries the `(BETA: extended e-commerce sync …)`
parenthetical (the `.pot`/`.po` msgid + Estonian msgstr updated with it); ships
with the next bump.)

Prior: 2026-09-10 (**PRO-2438 — the daily janitor now clears the
plugin's own finished background jobs.** Action Scheduler's own cleaner purges
only completed and cancelled actions; failed ones are kept forever, with their
log rows. On the pilot store that left 6 880 failed abandoned-cart actions from
June inside a 466 148-row table, and with seven recurring jobs on a 60-second
cadence the plugin is that store's heaviest producer of those rows. The daily
janitor tick gained a second pass: actions on our own hooks (`smly_plus_%` /
`smly_rec_%`) in complete/failed/cancelled state, scheduled more than seven days
ago, are deleted together with their `actionscheduler_logs` rows, in the same
bounded batches (1 000 rows per statement, 20 statements per run) the queue
prune already uses — the remainder waits for the next tick. Pending and
in-progress actions are never touched, another plugin's hooks are never touched,
and a store without the scheduler tables is a silent no-op. Gates: `ci:strict`
exit=0 (unit / PHPCS / PHPStan / vitest 316); integration **OK (300 tests /
1 781 assertions, 1 pre-existing skip)**, sandbox tenant "Smaily Connect test"
restored. New test: `tests/Integration/SchedulerHistoryJanitorTest.php` (the
prune with its logs; pending / in-progress / recent / foreign rows kept; a run
stops at its ceiling and the next takes the remainder; missing tables are a
no-op). DECISIONS PRO-2438, CLAUDE.md "Deactivation cancels our AS groups",
ARCHITECTURE recurring-jobs table.
**Unreleased on main** (readme changelog lines belong to the next bump).
**Release state unchanged: 3.12.1 is LIVE on wordpress.org.**
**3.13.0 release gate RAN (2026-09-10, pre-bump):** the delta audit over
`a348b10..f5f865c` came back **0 Blocking / 0 Critical / 0 High / 0 Medium,
2 Low, 7 Info — 3.13.0 may proceed**, and Plugin Check against the built ZIP is
**0 ERRORS, 9 WARNINGS** (0/5 at the 3.12.0 baseline; no new ERROR, one new
warning class — the deliberate `set_time_limit( 300 )` — the rest suppression
hygiene), with `bin/verify-release-zip.sh … 3.12.1` exit=0 and `ci:strict`
exit=0. Report: `docs/audits/2026-09-10-delta-audit-3.13.0.md`, register row in
`docs/audits/INDEX.md`.)

**Next session opens with (2026-09-10 session close):**

- **Shipped to main today, all RELEASED in 3.13.0** (live on wordpress.org since
  2026-09-10, 10:26 GMT): PRO-2433/2434/2435/2436
  (deactivation cancels our AS groups; `UpgradeLock` on the inline upgrade;
  `ProfilingConsent` stale-cache TTL + purge; the checkout opt-in block's footer
  script — a duplicate of PRO-2395), PRO-2440 (landing-page shortcode +
  Elementor widget, simplified in 79b656c), PRO-1725 (Campaign Intelligence copy
  on the Settings tab until connected), PRO-2437 (hourly AS re-arm marker),
  PRO-2438 (the janitor prunes our own AS rows — 7 days, 20k rows per run).
- **Awaiting humans.** Jane: the Elementor widget + shortcode on Woocakes —
  unblocked now that 3.13.0 is out (PRO-2440 criterion 6, PRO-2346) — and the
  Settings-tab copy placement (PRO-1725). MiuMjau: the update to 3.13.0, after
  which its Action Scheduler table drains at 20 000 rows/day.
- **Queue for next session, in order:** PRO-2384 (personal-data eraser for the
  rec-engine ingest queue — privacy, design nod first), PRO-2393 (Dependabot
  alerts in `blocks/package-lock.json`), PRO-2441 (the two ET translations for
  the PRO-2383 strings — still untranslated in the 3.13.0 catalogs), PRO-2442
  (the flaky `useBackfillProgress` test), PRO-2447 and PRO-2448 (the two Low
  findings from the 3.13.0 delta audit: `UpgradeLock` stale-takeover atomicity;
  the non-ASCII address match in the erasure). The **3.13.0 release gate is
  DONE** — delta audit, PCP against the built ZIP, readme changelog, push, tag,
  CI ZIP and the wordpress.org publish all completed.
- **Decisions today.** Event Log retention stays 30 days sent / 90 days failed
  (Erkki, 2026-09-10; filterable). The pushed commit `81521bf` keeps its
  AI-attribution trailers (Erkki: history is not rewritten); no trailers on any
  later commit.
- **MiuMjau.** The store's baseline slowness (1.5–2.3 s uncached TTFB with the
  plugin off *and* on; 15.7 MB pages, slow static images) is not the plugin's;
  the 500s remain unexplained without the host's error log. Its 466k-row Action
  Scheduler table drains at 20k rows/day once 3.13.0 is installed (2–3 weeks)
  unless a one-off manual purge is chosen.

Prior: 2026-09-10 (**PRO-2437 — the recurring background jobs are
verified once an hour, not once a request.** The `init` registration that keeps
the plugin's eleven recurring Action Scheduler jobs armed asked Action Scheduler
eleven times per request whether each one exists — eleven SELECTs with a group
JOIN on a table holding 466 148 rows on the pilot store, on every page view,
admin screen and admin-ajax call. The answer is now cached in a timestamp option
(`smly_plus_as_jobs_verified`, autoload=false, one hour); while it is fresh the
registration returns before the first query. Activation — which is also the
upgrade path — and deactivation delete the marker, so a set that actually
changed is re-armed on the very next request, and a job cancelled by anything
else heals within the hour. Gates: `ci:strict` exit=0 (unit 809 tests / PHPCS /
PHPStan / vitest 316); integration **OK (297 tests / 1 762 assertions)**,
sandbox tenant "Smaily Connect test" restored. New
tests: `tests/Integration/ActionSchedulerJobMarkerTest.php` plus two cases in
`tests/Unit/BootstrapTest.php` (a fresh marker makes no Action Scheduler call at
all; a stale one re-verifies all eleven and re-stamps). DECISIONS PRO-2437.
**Unreleased on main** (readme changelog lines belong to the next bump).
**Release state unchanged: 3.12.1 is LIVE on wordpress.org.**)_

Prior: 2026-09-10 (**PRO-1725 — the Campaign Intelligence Settings tab
states what the feature is, and its price.** A merchant who finished the wizard
without connecting the engine never saw the introduction again: the tab opened
straight onto a setup field. The same two paragraphs the wizard step has carried
since 3.11.2 (PRO-2298) now render at the top of Settings → Campaign
Intelligence, above the connection controls, and only while the engine is NOT
connected — once it is, the tab is a management screen. One source (`IntroCopy`
in `Step4Recommendations.tsx`, used by both surfaces), so there is no second
string and no second translation to drift; the Estonian already in the catalog
serves both. Gates: `ci:strict` exit=0 (unit / PHPCS / PHPStan / vitest 316).
No PHP touched, so no integration run. New tests: `admin/src/components/
settings/Settings.campaignIntelligenceIntro.test.tsx` (shown when not
connected, in Estonian through the shipped catalog, gone when connected) plus
two cases in `Step4Recommendations.test.tsx`. **Human acceptance outstanding:**
copy and placement are Jane's approval. DECISIONS PRO-1725. **Unreleased on
main** (readme changelog lines belong to the next bump). **Release state
unchanged: 3.12.1 is LIVE on wordpress.org.**)

Prior: 2026-09-10 (**PRO-2440 — the landing page reaches
page-builder pages.** The landing-page block is delivered only through
`the_content` → `do_blocks()`, and every page builder replaces that string
first — Elementor swaps the whole content on any page it owns — so merchants
on a builder place the block, see it in the editor and publish an empty page.
Two new surfaces, one render path: a `[smaily_landing_page url="…"
height="…" width="…"]` shortcode, and a native Elementor widget "Smaily
Landing Page" in the existing Smaily category. Both validate the pasted
address SERVER-side against the store's own Smaily account
(`Integration::landing_page_key()`, the twin of the block editor's URL
parser) and then call the block's own renderer, so escaping, wrapper markup
and the constructed URL cannot drift; a refused address renders nothing.
Sizes now also accept a percentage, which is how a builder column is filled.
The widget is loaded only behind `Helper::is_elementor_active()`. Gates:
`ci:strict` exit=0 (unit 807 tests / PHPCS / PHPStan / vitest 312);
integration **OK (295 tests / 1 753 assertions)**, sandbox tenant "Smaily
Connect test" restored. New tests: `tests/Integration/
LandingPageShortcodeRenderTest.php`, `…/LandingPageElementorWidgetTest.php`,
`tests/Unit/Blocks/LandingPageUrlTest.php`,
`…/LandingPageDefaultSizeTest.php`. **Human acceptance outstanding:**
there is no Elementor in wp-env, so the widget's editor and published-page
behaviour is a human check on a real store. Also fixed on the way: the
integration bootstrap now binds `$shortcode_tags`, because PHPUnit's file
loader was overwriting the real global with the empty local WordPress leaves
behind — no shortcode at all existed by the time a test ran (CLAUDE.md has
the note). The Estonian docs-site paragraphs need Erkki's proofread before
the site is published. A simplification pass then tightened the same work: the
Elementor widget asks for the block stylesheet itself (so it loads only where
the widget is), the two widget registrations became one, the shortcode is
registered beside the block it mirrors, the address check is a single pattern
match, and a new unit test pins the embed-size defaults to `block.json`.
DECISIONS PRO-2440. **Unreleased on main** (readme
changelog lines belong to the next bump). **Release state unchanged: 3.12.1
is LIVE on wordpress.org.**)_

Prior: 2026-09-10 (**PRO-2433 / PRO-2434 / PRO-2435 / PRO-2436 —
four residues from the MiuMjau "deactivated, still slow" investigation.**
The store reported slowness + intermittent 500 after 3.12.1 and deactivated
the plugin; outside curl timings put the uncached baseline at 1.5–2.3 s TTFB
with the plugin off AND on (a 15.7 MB page, slow static images, WC's own
`get_customer_location`), so the plugin was not the driver of that — but the
request-path audit found what it leaves behind. (1) `Deactivation::run()`
now cancels every action in the plugin's Action Scheduler groups: AS re-arms
recurring actions regardless of listeners, so the deactivated store kept
running ~10k empty actions/day (466 148 rows on the Scheduled Actions
screen). (2) `Bootstrap::maybe_run_upgrade` runs behind `Support\UpgradeLock`
(`add_option`-atomic, 15-min stale takeover, `set_time_limit( 300 )`, stamp
still LAST) so migration 011's `ALTER TABLE` cannot be started N times in
parallel by admin-ajax. (3) ProfilingConsent's stale cache was a no-expiry
transient = one autoloaded option per contact forever; now `YEAR_IN_SECONDS`,
and `Activation` purges the old rows on upgrade. (4) The checkout opt-in
block's editor script is marked a footer script, ending the WC "registered
to load in the header" console warning. Gates: `ci:strict` exit=0 (unit + PHPCS + PHPStan + vitest 312);
integration **OK (289 tests / 1 741 assertions)**, sandbox tenant "Smaily
Connect test" restored. New
tests: `tests/Unit/Support/UpgradeLockTest.php`, `tests/Integration/
DeactivationTest.php`, `…/CheckoutOptinBlockScriptTest.php`, three cases in
`BackwardCompatTest`. Follow-ups filed: PRO-2437 (cache the per-request AS
checks), PRO-2438 (janitor prunes our own old AS rows). DECISIONS
PRO-2433..2436, LESSONS §2.27, CLAUDE.md "Deactivation cancels our AS
groups". **Unreleased on main** (readme changelog lines belong to the next
bump). **Release state unchanged: 3.12.1 is LIVE on wordpress.org.**)_

Prior: 2026-09-08 (**PRO-2391 — hotfix 3.12.1: every shipped bundle
is an IIFE.** MiuMjau reported variable products unsellable with the plugin
active: `sc-runtime.js` was `es`-format output loaded as a classic script, its
top-level `const … _=/^vt_…/` shadowed Underscore for `wp-util`
(`_.memoize is not a function`), and WooCommerce's variation form died. The
bundle was byte-identical 3.11.1→3.12.0 (release ZIPs diffed); it surfaces on
any store with browse tracking on + a variable-product page. Fix: one Vite pass
per entry with `output.format: 'iife'` (+ `cssCodeSplit: false` so
`admin.css` stays a real file), and `bin/check-bundle-scope.sh` — a jsdom
"second script" probe that runs after every `build:admin` and inside
`bin/verify-release-zip.sh` (fails the 3.12.0 ZIP, passes the rebuilt one).
Mitigation on MiuMjau until the update: browse tracking OFF (applied, working).
Gates: see the release note below. Details: DECISIONS PRO-2391, LESSONS §2.26,
CLAUDE.md "Every shipped bundle is an IIFE". **Release state: 3.12.1 is LIVE
on wordpress.org (2026-09-08) — GH release `3.12.1` on `8143764`, CI asset
896 251 B re-verified locally (exit=0, 9 scope checks), `release.sh` run by
Erkki; MiuMjau updated, browse tracking switched back ON, variable products
confirmed working with the runtime loaded.**)_

Prior: 2026-09-07 (**PRO-2379 + PRO-2364 — two doc corrections, no
code.** PRO-2379: the merchant docs site's Event Log section promised that a
failed order or shipping confirmation "keeps Retry". Most do not —
`TransactionalRetryGuard` refuses a retry whenever the shopper already has a
confirmation, which is a failed ORDER confirmation (WooCommerce's own email went
out in its place, PRO-1733) and, since PRO-2368, a failed RE-SEND (the first
confirmation stands); only a shipping confirmation on a merchant-defined shipped
status stays retryable, which the paragraph above already stated correctly. The
false parenthetical is gone and the failed re-send is named in the "Send again"
paragraph, in BOTH languages. PRO-2364: `docs/MIGRATION.md` named 3.11.2 as the
upgrade target in fourteen places, so every release left it stale — it is now
written as `2.0.0 → the current 3.x release`, pointing at the directory page /
`INSTALL.md` for the number, with historical version facts (2.0.0, the
2.1.0-beta.1 credential format) untouched and the upgrade steps unchanged;
`docs/INDEX.md`'s scope sentence follows. `grep '3\.11' docs/MIGRATION.md` is
empty. The rollback section also gained one sentence from the PRO-2295
rehearsal: restoring the plugin files from a pre-upgrade backup cannot undo the
re-encrypted password in the database, so it lands in the same silent
half-connected 2.0.0 and takes the same fix. Docs-only, no gates run.
**Unreleased on main** (docs, no readme changelog line). **Release state
unchanged: 3.12.0 is LIVE on wordpress.org**; the docs site now carries TWO
proofread-pending Estonian changes — the PRO-2383 privacy paragraph (already
approved by Erkki) and this PRO-2379 sentence — to publish over FTPS with the
next release.)_

Prior: 2026-09-07 (**PRO-2383 — the WordPress personal-data eraser
now covers the Smaily event queue.** It covered the rec-engine, the plugin's
`_smaily_*` markers and the abandoned-cart tracker, but not the queue — the
third local store holding a contact's address, and the only one holding a copy
of what the store SENT them (F3-44's `sent_payload` is the literal body POSTed
to Smaily). So a row still `pending` for an erased address was a message the
store would go on to send, and every `sent` row kept the address until the
QueueJanitor's 30/90-day retention came round. Erkki's split, implemented as
`EventQueue::erase_for_privacy_request()`: **a row that could still send is
DELETED** — stated as "not `STATUS_SENT`", so `failed` is on the delete side
deliberately (the Event Log's Retry revives it) — and **a row that already sent
is REDACTED in place**, keeping `event_type` / `created_at` / `status` / id so
the Event Log keeps the merchant's record of the send, while `payload`,
`sent_payload` and `last_response` are rewritten and `contact_key` set NULL.
Redaction is an **allowlist**: every scalar becomes `[erased]`, keys and
structure kept, and only `http` / `outcome` / `note` / `workflow_id` /
`account_key` / `to_status` survive — so a payload field added later is
redacted by default rather than leaking. Rows are found by PRO-1723's
`contact_key`, falling back to a payload match on `"email"` / `"to"` for the
two key-less classes: rows enqueued before migration 011, and **every
transactional row** (its recipient rides `to`, and `enqueue()` keys only on
`email`) — the same search PRO-1723 rightly refused on the checkout path, which
is fine for an admin-triggered one-off. The exporter lists the same rows,
`event_type` + `created_at` only, and the eraser reports the deleted and the
anonymised counts as two separate messages. Gates: `ci:strict` **exit=0** (unit
OK 792 tests / 2 251 assertions, vitest 312); integration **OK (284 tests /
1 721 assertions)**, sandbox tenant "Smaily Connect test" restored (not
MiuMjau). New `tests/Integration/SmailyQueuePrivacyTest.php` (7 tests) drives
the real callbacks off `wp_privacy_personal_data_erasers` / `…_exporters`.
DECISIONS PRO-2383; `docs/DATA_MODEL_GDPR.md` gained the queue's inventory row +
erasure rules; merchant docs site updated in BOTH languages — **the Estonian
paragraph needs Erkki's proofread before the site is published**. **Unreleased
on main:** this change (no readme changelog line yet — it belongs to the next
version bump, along with a `bin/build-i18n.sh` pass for the two new plural
strings, whose Estonian still needs writing). **Release state unchanged: 3.12.0
is LIVE on wordpress.org**; the docs-site edits in this commit and in PRO-2295
are both newer than what is live.)_

Prior: 2026-09-07 (**PRO-2295 — the rollback direction was
rehearsed, and the migration guide now states what actually happens.**
PRO-2285 walked 2.0.0 → v3 only, so `docs/MIGRATION.md` hedged the other way
("if 2.0.0 reports a credential error, re-enter the password"). Rehearsed on a
throwaway wp-env — WP 7.1 / WC 11.1 / PHP 8.1, ports 8977/8978, the repo NOT
mapped in, destroyed afterwards: the real wordpress.org 2.0.0 package,
credentials written in 2.0.0's own `Cypher::encrypt()` format (fake account),
then `wp plugin install --force` onto the **3.12.0 CI release ZIP**, then
`--force` back onto the 2.0.0 ZIP. **Outcome: the password must be re-entered,
and 2.0.0 says nothing.** The upgrade rewrites the blob to the `smy2:` GCM
format (F3-35) — 3.12.0 hydrates `smailyHasStoredPassword: true` — and 2.0.0's
CBC-only `decrypt()` then returns `''` with **no exception, no PHP warning and
not one new line in `debug.log`**. `has_credentials()` goes false while
subdomain and username survive, so the legacy settings page shows them filled
and disabled, **hides the API Password field entirely** (its partial is inside
`if ( ! $connected )`), flips the button to "Make a connection", drops the
Getting started / Subscriber Synchronization / Abandoned Cart tabs, and raises
no notice (`are_credentials_valid()` short-circuits true when
`has_credentials()` is false). Submitting that form was rehearsed too: the
surviving hidden `enabled=1` makes "Make a connection" perform a **disconnect**
("API credentials disconnected!"), which clears the three fields and brings the
password input back — that is the documented one-click fix, followed by
retyping subdomain + username + password. `docs/MIGRATION.md`'s rollback
section and its summary bullet now say this outright; `docs/site/index.html`'s
"Upgrading from an older Smaily plugin?" note gained the same fact in BOTH
languages (**the Estonian clause is new and needs Erkki's proofread before the
site is re-published**). No plugin code — the 2.0.0 line is frozen and teaching
v3 to write the old format back would undo the fix `smy2:` exists for.
DECISIONS PRO-2295. Docs-only, no gates run. **Release state: 3.12.0 is LIVE on
wordpress.org** (tagged on `a348b10`, CI asset verified, `release.sh` ran
~17:00 UTC 2026-09-07 — SVN `tags/3.12.0` present, trunk Stable tag 3.12.0, six
screenshots in `assets/`) **and the merchant docs site was published over FTPS
~16:47 UTC** (live copy byte-identical to `docs/site/index.html` at `6a3b328`)
— so the docs-site edit in THIS commit is newer than what is live.)_

Prior: 2026-09-07 (**3.12.0 bump on main at `a348b10` — gates green,
awaiting Erkki's tag + `release.sh`.** Four commits on top of the pre-release
audit: `5da620f` restored the two `DirectDatabaseQuery` suppressions
`EventsEndpoint::fetch_row()` lost when it was extracted in d302050 (the audit's
Info finding — PCP is back to the 3.11.3 baseline of **0 ERRORS / 5 WARNINGS**);
`8d42f1e` re-ran `bin/build-i18n.sh`, bringing the `.pot` up to the delta's five
new msgids — **all five already carry Estonian translations** in the committed
`-et.po`, so the audit's "still need writing" note was pessimistic, but **Erkki's
proofread of the new Estonian sentences is still outstanding**, as is the
merchant docs-site publish; `a348b10` bumped all eight version files to **3.12.0**
with the readme changelog + Upgrade Notice (258 B) covering PRO-1723, PRO-2324,
PRO-2323, PRO-2372/2368/2369 and PRO-2318 — the merchant docs site states no
version number, so it needed no edit. Built and verified per CLAUDE.md steps 2-6:
`bin/verify-release-zip.sh smaily-connect.zip 3.12.0` **exit=0** (907 386 B, clean
non-dirty build-hash `a348b10`, both storefront bundles + all three
`blocks/*/build/*` + the ET `.mo` + the admin-bundle JSON present, no
`sourceMappingURL` trailer). `ci:strict` **exit=0** (PHPCS 0 errors, PHPStan `[OK]
No errors`, unit 787 / 2 231 assertions, vitest 312); integration **OK 277 tests /
1 667 assertions**, sandbox tenant "Smaily Connect test" restored (not MiuMjau).
Register: a **3.12.0 release gate** row in `docs/audits/INDEX.md`. Local-packaging
gotcha recorded there: `composer install --no-dev` leaves an EMPTY `vendor/bin/`
that rsync ships and the verifier rightly fails on — `rmdir vendor/bin` before
`composer run package`; CI builds into a fresh tree and never hits it. **Not
pushed, not tagged, no GH release — those are the orchestrator's and Erkki's.**)_

Prior: 2026-09-07 (**3.12.0 pre-release security-delta audit + PCP, and
the audit register's missing 3.11.2 row.** The re-audit policy fires on the
`3.11.3..HEAD` delta by point 2 — it adds an admin REST route (`POST
/events/resend`), custom-table SQL (migration 011's `contact_key` +
`idx_type_contact_status`, `withdraw_pending_for()`, the new list projection)
and a new contact field on the Smaily wire — so the delta was read file by file:
**0 Blocking / 0 Critical / 0 High / 0 Medium, 1 Low, 5 Info; 3.12.0 may
proceed.** The Low: the purchase marker keys on the checkout-supplied billing
address, so an order created with a third party's address withdraws that
address's pending reminder and stamps `abandoned_cart_purchased_at` on their
contact — write-only from the actor's side (no oracle), the marker can only
reach a contact the store already emailed, and the suppression half is inherited
from the pre-existing ungated `clear_for_order()`; left as a follow-up, no code
changed. **PCP against the BUILT ZIP: 0 ERRORS, 7 WARNINGS** vs the 3.11.3
baseline's 0/5 — no new ERROR and no new warning class; the +2 are
`EventsEndpoint.php:654` `DirectQuery` + `.NoCaching` from the extracted
`fetch_row()`, which kept only the `PreparedSQL` suppression the inline block
carried (restore it at the bump). `bin/verify-release-zip.sh smaily-connect.zip
3.11.3` **exit=0** (3.11.3 is expected — this is a pre-bump build; 906 972 B).
`ci:strict` **exit=0** (PHPCS 0 errors, PHPStan `[OK] No errors`, unit 787 /
2 231 assertions, vitest 312). Noted for the bump: the committed `.pot`/`-et.po`
are 5 msgids behind (four PHP refusal sentences + the JS `cancelled` label) and
the ET translations still need writing + proofreading. Also closed here:
**PRO-2361** — the register jumped from 3.11.1 to the 2026-09-07 PRO-2350 pass,
so the **3.11.2 release gate now has a row** saying plainly what ran: the ZIP
verification twice (local pre-flight at the bump, then `release.yml` run
`33855031096` which runs `verify-release-zip.sh`), **no PCP and no re-audit**,
and no judgement row written at the time — with the one uncovered
security-sensitive surface in that delta named (PRO-2286's stored-password
fallback on `TestConnectionEndpoint`). Report:
`docs/audits/SECURITY_DELTA_AUDIT_2026-09-07_3.12.0.md`; two new rows in
`docs/audits/INDEX.md`. Audit pass — no product code changed, integration not
re-run.)_

Prior: 2026-09-07 (**Four Event Log polish items — PRO-2372, PRO-2368,
PRO-2369, PRO-2367.** (1) **PRO-2372:** a reminder withdrawn because the shopper
bought first (PRO-1723) is marked terminal through the flushers' own skip pair,
so the queue row is `sent` and the LIST showed it exactly like a delivered
reminder — only Details revealed it. The list now reads the stored outcome and
says **cancelled** on the row; no new queue status, and a flusher's ordinary
terminal skip (`skipped`) is deliberately NOT relabelled. (2) **PRO-2368:** a
failed "Send again" row (PRO-2324) was shown PRO-1733's sentence — "already sent
as the standard WooCommerce email" — although a re-send never fails open and
nothing was sent; it now says the second confirmation could not be sent and the
first one stands (`resend_failed`). Which rows keep a Retry is unchanged,
including the merchant-status shipping confirmation that must stay retryable.
(3) **PRO-2369:** a refused Retry or Send again reached the merchant as
"POST /events/retry → 409". Every refusal now answers with a server-worded
`message` (the resend route gained one for all three of its codes) and the admin
client shows that sentence, falling back to its own rather than ever leaking the
request line. (4) **PRO-2367:** comment-only — the queues' enqueue/schedule
helpers said the flush fires "ASAP"; they now say the next scheduled pass
(PRO-2323 wording). Gates: `ci:strict` exit=0 (unit OK 787 tests, vitest 312);
integration OK (277 tests, full suite green). DECISIONS: PRO-2372 and a joint
PRO-2368/PRO-2369 entry. Merchant docs site updated in both languages (the
cancelled row + refusals explain themselves) — **the Estonian additions need
Erkki's proofread before the site is published**.)

Prior: 2026-09-07 (**PRO-1723 — a purchase is marked on the contact, so
the abandoned-cart follow-ups can stop.** Recorded first, as the issue asked:
today a purchase already deletes the tracker row on both checkouts and the
thank-you page, so no LATER reminder can be swept for that cart — but a reminder
already sitting in the queue still went out (the CartFlusher drains up to a
minute after the sweep), and nothing about the purchase reached the Smaily
contact, so the merchant's follow-up letters ran to the end regardless. Both are
closed. The plugin now writes `abandoned_cart_purchased_at` (UTC `Y-m-d H:i:s`,
`AutomationMarker::purchase_stamp()`) onto the contact at the order-placed
moment used by the first-order automation — classic and block checkout, guest
and registered, no wait for payment status — as a plain `contact.sync` row
carrying the email and that field ONLY (no automation triggered; the reminder's
PRO-1680 product matrix is left exactly as the reminder wrote it), enqueued
through the same queue + flusher as every other Smaily write. The merchant's
workflow reads it as the exit condition of the follow-up steps
(`abandoned_cart_purchased_at` later than `abandoned_cart_automation_at`), which
is why it carries the PRO-1681 marker format. **Scope guard = the reminder
itself:** the marker is written only when the queue still proves a reminder was
actually DELIVERED to that address (`sent` AND a `sent_payload` — a terminal
skip is `sent` too and POSTed nothing), so an ordinary purchase writes nothing
and this feature can never create a contact; the contact-sync switch and the
audience modes are deliberately not consulted (PRO-1678, as with the PRO-1681
markers). `EventQueue::withdraw_pending_for()` answers that and withdraws a
reminder still pending for the shopper in ONE keyed read, marking the withdrawn
row terminal through the flushers' own skip pair so the Event Log shows it as
cancelled. **After review** the lookup no longer searches the payload text:
**migration 011** (unreleased, rewritten in place) adds `contact_key CHAR(64)`
— a sha256 of the normalised address, stamped at enqueue, never the address
itself — indexed as `idx_type_contact_status (event_type, contact_key, status)`;
rows enqueued before the upgrade have a NULL key, so a reminder sent before it
is not detectable (accepted). The tracker was rejected as the evidence source — a
reminded row is pruned once the cart is 24h stale, so a purchase on day 3 of a
series would find nothing. Gates: `ci:strict` exit=0; integration OK (full suite
green, 275 tests). DECISIONS PRO-1723. Merchant docs site updated in both
languages — **the Estonian paragraph needs Erkki's proofread before the site is
published**. Session closed 2026-09-07 ~14:10 UTC; handoff below refreshed.)

Prior: 2026-09-07 (**PRO-2318 — the wordpress.org listing now carries
marketing's copy and marketing's six screenshots.** The listing text had grown
out of the v3 release notes: the short description and `== Description ==` sold
the plugin in engineering's wording, `== Installation ==` opened with the manual
`/wp-content/plugins/` upload, there was no `== Frequently Asked Questions ==`
section at all, and `== Screenshots ==` captioned the eight July images. The
marketing lead's final package replaces the short description (138 chars) and
the Description / Installation / Screenshots sections verbatim, and adds the
eleven-question FAQ after Installation. The Description now names WPML, Polylang
and TranslatePress as the multilingual sources and says Campaign Intelligence is
an optional paid add-on billed separately by Smaily, with **no fixed price** —
marketing's explicit requirement, so the listing stays true when pricing moves.
The header block, the compatibility fields and the whole `== Changelog ==` are
untouched. **Upgrade Notice:** marketing supplied ONE per-version entry keyed
`= 3.11.2 =`, not generic prose, so all 25 existing per-version entries stay and
its text replaced the body of the existing 3.11.2 entry rather than being added
above it (a second `= 3.11.2 =` heading would be a duplicate key); every entry
is under 300 chars. `assets/screenshot-1..6.png` are marketing's six (1278×910,
captions verified against the images one by one); `screenshot-7.png` and
`screenshot-8.png` are `git rm`-ed because the new caption list has six entries.
**The wordpress.org SVN side still holds screenshot-7/8** — `release.sh` copies
`assets/` but never deletes, so Erkki's assets commit needs an explicit
`svn rm`. Gate: PCP `--checks=plugin_readme` against the working tree = "No
errors found"; `ci:strict` does not read `readme.txt` or `assets/`, so it was
not re-run. This reaches merchants with the next release, or earlier if Erkki
commits `readme.txt` + `assets/` to SVN by hand — updating the listing does not
require a new ZIP. **Two later corrections from the marketing lead:** the
`= Contribute =` subsection is restored at the end of `== Description ==`, and
screenshot caption 6 now reads "Campaign Intelligence connection — manage the
engine connection and import existing products, customers and orders.")

Prior: 2026-09-07 (**PRO-2324 — the Event Log can send a confirmation
again, on purpose.** A merchant who wants the customer to get a second order or
shipping confirmation (a corrected tracking number is the real case) had no way
to ask: the once-per-order-per-type marker silently ignores a status flip out of
and back into the shipped set, and PRO-1733's Retry covers only a FAILED send the
shopper never received. Erkki's decision: an explicit **"Send again"** button on
the Event Log row, never a weakened guard. The row it names is left alone and a
NEW queue row is enqueued for the same order + type — own id, so the log shows
both sends — rebuilt from the order as it is NOW, and sent on the transactional
flusher's next scheduled pass (PRO-2323 wording, within about a minute).
Eligibility is one server-owned rule, `TransactionalRetryGuard::resendable()` (a
transactional event type, status `sent`, order still exists), read by both the
list projection's new `can_send_again` field and the new `POST /events/resend`
route, so the button and the route can't drift; a failed row keeps Retry, and an
ingest / contact-sync / cart row offers neither. The re-send row carries
`TransactionalFlusher::PAYLOAD_KEY_RESEND` and therefore does two things a first
send does not: it never writes the order-meta marker (the bypass is scoped to
that one enqueue — the status path is untouched) and it never fails open (the
shopper already has a confirmation; a failure must not mail them WooCommerce's
own copy on top). The UI asks first ("This sends the customer a second
confirmation.") and reports success with the PRO-2323 banner wording. **Four new
Estonian strings need Erkki's proofread** (quoted in the session report); the
merchant docs site gained the once-per-order fact + the action in BOTH languages
and is NOT yet published. Gates: `npm run ci:strict` exit 0, full
`composer run test:integration` green. DECISIONS PRO-2324.)

Prior: 2026-09-07 (**3.11.3 is RELEASED and the merchant docs site is
published live — the release chain ran end to end.** The GitHub release
[`3.11.3`](https://github.com/sendsmaily/smaily-wordpress-plugin/releases/tag/3.11.3)
was created from official `main` at `82dc053`; `release.yml` run
[`34121548108`](https://github.com/sendsmaily/smaily-wordpress-plugin/actions/runs/34121548108)
built and verified the ZIP, and the downloaded asset passed `bash
bin/verify-release-zip.sh smaily-connect.zip 3.11.3` locally as well. Erkki then
ran `./release.sh -u sendsmaily`, and
`https://api.wordpress.org/plugins/info/1.0/smaily-connect.json` now reports
**version 3.11.3, tested 7.1, last_updated 2026-09-07 12:36 GMT** — it is live
for every install. Immediately after, the **merchant docs site was published
live** at `https://smaily.com/connect-woo/`: the live copy's md5
(`b96785b1d4119e398b7a20a3194b1189`) equals `docs/site/index.html` at `82dc053`,
which is byte-identical to the file at the current HEAD — so the live page
carries the PRO-2357 install rewrite, the PRO-2346 landing-page FAQ sentence and
the WP 7.1 requirements number, and **nothing in the repo is newer than what is
live**. Done and on `main` this session: PRO-1680 (closed on human acceptance),
PRO-2346 (admin-half fix + a simplification pass), PRO-2357, PRO-2350 (security
pass + register row), PRO-2363 (the 3.11.3 release itself, including the WP 7.1
pass) and PRO-2323. New Low issues filed: PRO-2358, PRO-2359, PRO-2360 (block
follow-ups), PRO-2361 (no 3.11.2 register row), PRO-2362 (autoresponders cache),
PRO-2364 (`MIGRATION.md` version-neutral), PRO-2367 (enqueue-path "ASAP"
wording). Two design decisions are recorded on Linear with the build queued:
**PRO-1723** — the plugin writes an `abandoned_cart_purchased_at` timestamp
marker on purchase; **PRO-2324** — an explicit "Send again" action in the Event
Log. Two runbook lessons from the release were folded into CLAUDE.md: the
`release.sh` clone needs `git remote -v` + `git fetch origin --tags` before it
can `git checkout <tag>`, and the version bump touches EIGHT files, not the
"four" the runbook claimed. Docs-only commit; no code changed, so no gates run.)
(handoff refreshed 2026-09-07)_

Prior: 2026-09-07 (**PRO-2323 — a Retry no longer implies an
immediate send: the code and the Event Log now say "next scheduled pass".**
Erkki's decision: promptness does not matter, so the behaviour is unchanged —
the "run now" one-off both the abandoned-cart sweeper (PRO-1195) and the
transactional retry path (PRO-1733) ask for is deduplicated against whatever is
already scheduled on that hook, and the flusher's recurring action always is, so
the send happens on the flusher's next scheduled pass, within about a minute.
Only the words moved: `CartAbandonmentSweeper::kick_cart_flush()` →
`ensure_cart_flush_scheduled()` and `EventsEndpoint::kick_flush()` →
`ensure_flush_scheduled()` (both private, one call site each), and the docblocks
on those two plus `TransactionalFlusher::revive()`, `EventsEndpoint::retry()`,
`EventQueue::schedule_flush()` and `retryEvents()` in `admin/src/api/events.ts`
now state the next-scheduled-pass truth instead of "promptly"/"ASAP". The Event
Log gained the one merchant-facing sentence it was missing: after a successful
Retry it shows an info banner — *"N record(s) are back in the queue — they will
be sent at the next scheduled pass, within about a minute."* (new plural string,
ET translated, catalogs rebuilt with `bin/build-i18n.sh`; **the Estonian needs
Erkki's proofread**, though the docs site was NOT touched — its Retry paragraph
already says "then sent within about a minute" in both languages, which is
true). Tests pin the behaviour: the new EN sentence is asserted in
`EventLog.test.tsx`'s PRO-1733 retry test, and two new unit tests prove the
one-off is a no-op when a pass is already scheduled
(`CartAbandonmentSweeperTest`, `TransactionalFlusherTest::
test_revive_leaves_the_send_to_the_next_scheduled_pass`). Gates: `npm run
ci:strict` **exit=0** (PHPUnit unit **772/772 · 2 166 assertions**, vitest
**306/306 across 41 files**) and `sg docker -c "bash bin/run-integration-tests.sh
--filter 'RecEngineEventsTest|TransactionalEmailsPipelineTest'"` **OK 23 tests /
129 assertions**, sandbox tenant "Smaily Connect test" restored. Pushed to
official `main`.)_

Prior: 2026-09-07 (**PRO-2363 — 3.11.3 is gated on WordPress 7.1 and
the last Plugin Check ERROR is gone; it is ready for the orchestrator to
publish.** The 3.11.3 gate had stopped on one PCP ERROR,
`outdated_tested_upto_header` (`Tested up to: 7.0 < 7.1`), and Erkki chose
decision A: run the suite against 7.1 and raise the declared version honestly,
rather than edit the number. `.wp-env.json` now pins
`https://wordpress.org/wordpress-7.1.zip` (`9be5611`) and both wp-env sites
report **WP 7.1** (WooCommerce unchanged at **10.7.0**, PHP 8.3). On that
env: `npm run ci:strict` **exit=0** (PHPCS 0 errors, PHPStan `[OK] No errors`,
PHPUnit unit **770/770 · 2 162 assertions**, vitest **306/306 across 41
files**) and `sg docker -c "composer run test:integration"` **OK 270 tests /
1 574 assertions, 1 pre-existing skip** (`BackwardCompatTest`, unchanged) —
**no 7.1 incompatibility surfaced**, and the sandbox tenant "Smaily Connect
test" was restored by the wrapper. Both Gutenberg blocks were smoke-checked in
the real WP 7.1 block editor as an Administrator: both registered at Block API
v3, both editor scripts (`blocks/landingpage/build/index.js`,
`blocks/newsletter-signup/build/index.js`) enqueued on the loaded editor page,
both blocks render server-side (iframe + form) and survive a `parse_blocks`
round trip, `/smaily/v1/configuration` and `/smaily/v1/autoresponders` both
200 for the admin, and the editor page carries no PHP notice, warning or
fatal; the drive post was deleted afterwards. `Tested up to: 7.1` is now
declared in `readme.txt` (plus one merchant changelog bullet), the
`docs/INSTALL.md` requirements table and the merchant docs site's requirements
table in **both languages** (`dd48079`); the **`Requires at least: 6.6` floor is
unchanged**, and CLAUDE.md's baseline note now says 7.1. Re-verified: the ZIP
was rebuilt the way CI builds it and `bin/verify-release-zip.sh
smaily-connect.zip 3.11.3` **exits 0** (894 913 B, clean non-dirty build-hash
`dd48079`), and **PCP against the BUILT ZIP is 0 ERRORS, 5 WARNINGS** — the 3
long-accepted ones plus the 2 of the same accepted class from PRO-2326
(`EventsEndpoint.php:568` `DirectQuery` + `NoCaching`). The register row in
`docs/audits/INDEX.md` is updated to the passing result (`de5bec1`). **Nothing
was pushed, tagged or released — that is the orchestrator's step.**)_

Prior: 2026-09-07 (**3.11.3 is bumped and gated locally, ready for the
orchestrator to publish — with ONE finding that needs Erkki's call first.** The
41-commit delta since the `3.11.2` tag is bumped in all eight places the runbook
lists plus `package-lock.json` and the `docs/INSTALL.md` current-release line
(`b608264`), the catalogs are restamped with `bin/build-i18n.sh` — `admin/src`
and `languages/` both moved, and the ET catalog gained no new untranslated
string (`b1b727e`) — and the register row is in `docs/audits/INDEX.md`
(`c55ddb8`). `readme.txt` carries seven merchant-language changelog bullets
(both PRO-2346 landing-page fixes, PRO-2347, PRO-2326, PRO-1733, PRO-1893, the
"What's new in version 3" wording) and a 270-byte Upgrade Notice, under PCP's
300-byte ceiling. **Gates:** `npm run ci:strict` **exit=0** (PHPCS 0 errors,
PHPStan `[OK] No errors`, PHPUnit unit 770/770 · 2 162 assertions, vitest
306/306 across 41 files); the ZIP was reproduced the way CI builds it and
`bin/verify-release-zip.sh smaily-connect.zip 3.11.3` **exits 0** (894 890 B,
clean non-dirty build-hash `b1b727e`). The integration suite was not re-run —
this pass changed only version strings and i18n line references. **PCP against
the BUILT ZIP: 1 ERROR, 5 WARNINGS.** The ERROR is `outdated_tested_upto_header`
— `Tested up to: 7.0 < 7.1`. It is environmental, not a code defect: WordPress
7.1 shipped after the 3.11.1 gate, and `readme.txt` + `.wp-env.json` both still
pin 7.0. Raising the header is a **compatibility claim**, so it wants a real WP
7.1 integration pass behind it, not a one-line edit — **Erkki's call, and the
reason publication is held.** The warnings are the 3 known accepted ones plus 2
of the same accepted class (`EventsEndpoint.php:568` `DirectQuery` +
`NoCaching`, the PRO-2326 status-blind legacy-order read — a deliberate
`$wpdb->prepare()`d lookup on the table shape `OrderBackfillJob::table_spec()`
already owns); no new finding class. **Nothing was pushed, tagged or released —
that is the orchestrator's step.**)
(handoff refreshed 2026-09-07)_

Prior: 2026-09-07 (**PRO-2350 — the two block-editor routes widened to
`edit_posts` today have their security pass and their register row.** A
capability change on a REST route triggers the re-audit policy no matter how
few lines it is, and nothing recorded what `/smaily/v1/configuration`
(PRO-2346) and `/smaily/v1/autoresponders` (PRO-2347) actually hand back, or to
whom. **Verdict: PASS — 0 Critical/High/Medium/Low, 1 Info.** `/configuration`
returns exactly `subdomain` + `settings_url`: the handler builds a literal
two-key array, so the decrypted password `Options::get_api_credentials()` hands
it cannot leak through, and the subdomain is already public in the storefront's
sign-up form `action` URL and the landing-page block's `<iframe src>`.
`/autoresponders` returns exactly `{value, label}` per enabled automation — the
upstream row is never spread, so nothing Smaily adds to `workflows.php` later
rides along. Both GET-only with no state change; the Smaily call runs
server-side with the stored credentials, the Basic `Authorization` header never
leaves `Smaily_Client::request()`, nothing in the path logs, and BOTH error
shapes (a `WP_Error` carrying a hostname-bearing cURL message, an upstream 401
body naming the API username) surface as a bare `[]`. **Access matrix exercised
on the running wp-env** (real dispatch on the tests site + `curl` on both
sites): anonymous **401**, Subscriber **403**, Editor **200**, Administrator
**200** on both routes — and a logged-in Editor cookie WITHOUT `X-WP-Nonce`
also **401**, so no third-party page can ride an editor's session to read
either. `show_in_index` left at its default; the anonymous route listing shows
two paths, one `GET` each and an empty `args` map, nothing more. **Residual
exposure, accepted and stated:** any content author can now learn the store's
Smaily subdomain (already public in storefront markup) and the enabled
automations' names (their ids are already public in a placed block's hidden
`autoresponder` input; the titles are merchant-authored marketing labels, not
customer data). 1 Info, no action: the route drives one uncached, unrate-limited
upstream Smaily GET per call, now reachable by more authenticated users — a
transient would be a responsiveness fix, not a security one. Probe users,
credentials and scripts all cleaned up; no product code changed, so docs-only,
no gates. Report
`docs/audits/2026-09-07-SECURITY_PASS_REST_PERMISSION_WIDENING_PRO2350.md`,
register row in `docs/audits/INDEX.md`.)
(handoff refreshed 2026-09-07)_

Prior: 2026-09-07 (**PRO-2357 — the merchant docs site installs the
plugin from wordpress.org.** The site's install step still opened with
"Download the latest release ZIP from the Smaily Connect releases page", which
has not been the normal path since 3.11.2 went live on wordpress.org
(2026-09-04). The section now opens with the ordinary path in BOTH languages —
`Plugins → Add New Plugin`, search **Smaily Connect**, `Install Now`,
`Activate`, and a sentence saying later versions arrive as ordinary WordPress
plugin updates — and the tagged `smaily-connect.zip` is demoted to a closing
note for a staging site or any environment that installs from a file (upload via
`Plugins → Add New Plugin → Upload Plugin`), consistent with `docs/INSTALL.md`
as corrected in PRO-2296. It is the only place on the site that carried that
instruction; the admin labels stay in English in the Estonian text, as
everywhere else on the page. Docs-only, no gates. **The Estonian needs Erkki's
proofread before the site is published** — and so does PRO-2346's landing-page
sentence, so the two ride out in one publish.)

Prior: 2026-09-07 (**PRO-2346 reopened — the landing page stays on the
page after it is saved.** Jane confirmed her recording was made **as an
administrator**, so the `edit_posts` fix earlier today closed only the Editor's
half of the report. The administrator half is a second, independent defect,
reproduced in the WP 7.0 editor: the block wrote its `<iframe>` into
`post_content` from the JavaScript `save`, and WordPress strips `<iframe>` from
post content for **every author who lacks `unfiltered_html`** — an administrator
on a multisite, on a host or `wp-config` that defines
`DISALLOW_UNFILTERED_HTML`, or behind a hardening plugin. The result is Jane's
words exactly: the landing page renders while you paste the URL, the published
page is then an empty box, and reopening the post says "Block contains
unexpected or invalid content". The block is **rendered on the server** now —
`save` returns `null`, post content carries the attributes only, and
`Smaily_Connect\Blocks\Landing_Page\Integration::render()` builds the embed at
render time from a subdomain that must be a DNS label and a key that must be a
UUID. This is the pattern the sign-up block always used, which is why it never
had the defect. One `deprecated` entry keeps blocks saved by the old version
valid; they re-serialize into the new shape on the next save. A block whose
content was **already** stripped cannot self-heal — the merchant re-adds it
once. Also user-visible: a block with no landing page chosen used to publish the
editor's setup instructions to visitors, and now publishes nothing.
**Demonstrated in a running store**, not only by tests: driven in the WP 7.0
block editor as an Administrator with `unfiltered_html` denied by a temporary
mu-plugin — before the fix the published page was empty and the reopened post
was invalid; after it the post reopens valid and the published page carries the
iframe. A post saved with the OLD markup was reopened after the fix and is still
valid. The dev site was restored as found (probe mu-plugin removed, drive posts
deleted, `unfiltered_html` back). Gates: `npm run ci:strict` **exit=0** (PHPUnit
unit **770 tests / 2162 assertions**, vitest **306**, PHPCS 0 errors, PHPStan
`[OK] No errors`; block jest **8**, block eslint clean) and `sg docker -c
"composer run test:integration"` **270 tests / 1574 assertions, 1 pre-existing
skip**, dev sandbox tenant "Smaily Connect test" restored. New pin:
`tests/Integration/LandingPageBlockRenderTest` (red before the fix on the two
render cases, green after). DECISIONS "PRO-2346 (reopened)". Merchant docs site
updated in BOTH languages — the landing-page block's notice paragraph now names
this symptom and says updating the plugin fixes it; **the Estonian needs Erkki's
proofread before the site is published**. **No version bump** — lands with the
next release. Checked and ruled out along the way: the released 3.11.2 ZIP does
ship a current landing-page block build (its `index.js` is byte-identical to the
local one), and the canonical URL shapes — with and without the trailing
`/html/` — are both accepted.)
(handoff refreshed 2026-09-07 at the close of the session)_

Prior: 2026-09-07 (**PRO-2296 — the install guide names the
wordpress.org install path.** Found while closing PRO-2291: the migration guide
sends fresh installs to `docs/INSTALL.md`, which had not been read in that pass.
It carried no pre-3.x instruction and its requirements table already matched
`readme.txt` (WP 6.6/7.0, WC 6.9/10.7, PHP 8.0) — but it never said where the
plugin comes from, so a fresh installer arriving from `MIGRATION.md` was handed
straight on to the merchant docs site. It now names the normal path first
(wordpress.org, slug `smaily-connect`, current release **3.11.2**, with the
WP-CLI one-liner) and the tagged ZIP in `sendsmaily/smaily-wordpress-plugin` as
the same package for staging installs; the "where to look" row for `MIGRATION.md`
says "upgrading an existing site from 2.0.0 (the previous plugin line)" instead
of "the legacy 1.x plugin", which is the name the migration guide itself uses and
the version a merchant sees in their plugin list; and the docs-site pointer names
the live URL `https://smaily.com/connect-woo/`, not only the local file. Left
alone: the merchant docs site's own install step still says "download the latest
release ZIP from the releases page" in BOTH languages — a real pre-wordpress.org
instruction, but a bilingual change gated on the Estonian proofread, so it is
reported rather than made here (filed as PRO-2357). Docs-only; no gates run.)_

Prior: 2026-09-07 (**PRO-2347 — the Smaily sign-up block works for
the people who build pages.** The sibling of PRO-2346, in the other Gutenberg
block. The newsletter-signup block fills its **Autoresponder** dropdown from
`GET /smaily/v1/autoresponders` on every mount and shows nothing but a loading
spinner until that list arrives — and the route was gated on `manage_options`.
An **Editor**, the usual marketing role, does not have it, so the fetch 403'd,
the `Promise.all` rejected with nobody listening, and the block sat on its
spinner forever: an empty box in the editor, no dropdown, no error. Reproduced
in the WP 7.0 editor before the fix (two `403 /smaily/v1/autoresponders` in the
network log, empty block canvas, spinner still up). The route is now gated on
`edit_posts`, the same capability PRO-2346 settled on for `/configuration` — the
response carries the automations' **names and ids only** (`[{value, label}]`,
enabled ones per PRO-1277); the store's Smaily credentials stay server-side and
the API call still runs there. No cache layer, no new capability. This
supersedes the "`/autoresponders` keeps `manage_options`" half of PRO-2346:
that reading was true of the call, not of the response body. **Demonstrated in a
running store**, not only by tests: driven in the WP 7.0 block editor as an
Editor — insert the block, the dropdown lists the account's automations, pick
one, publish, and the storefront form carries `<input type="hidden"
name="autoresponder" value="…">`; the same drive as an Administrator produces the
identical result. The dev site's placeholder credentials cannot reach Smaily, so
the workflow list came from a temporary `pre_http_request` stub installed as an
mu-plugin for the drive and removed afterwards — that "the list is the store's
real automations" step is met at route level plus human acceptance on a real
store. The dev site was restored as found (demo Editor, demo posts, auto-drafts
and the stub removed; the credentials fixture back). Gates: `npm run ci:strict`
**exit=0** (PHPUnit unit **770 tests / 2162 assertions**, vitest **306**, PHPCS
0 errors, PHPStan `[OK] No errors`) and `sg docker -c "composer run
test:integration"` **OK 267 tests / 1567 assertions**, dev sandbox tenant
"Smaily Connect test" restored. New pin:
`tests/Integration/NewsletterBlockAutorespondersRouteTest` (red before the fix,
green after). DECISIONS PRO-2347. Merchant docs site updated in BOTH languages —
the "Gutenberg block" section now says the dropdown lists the account's
automations and that the Editor role and above can use the block, mirroring the
landing-page block's wording, and it **IS published live** at
`https://smaily.com/connect-woo/` (2026-09-07, after Erkki's Estonian
proofread). **No version bump** — lands with the next release.)_

Prior: 2026-09-07 (**PRO-2326 — the Event Log no longer refuses a
retry as "order no longer exists" on legacy order storage.** PRO-1733 keeps
Retry on exactly one kind of failed transactional row: a shipping confirmation
on a merchant-defined shipped status, which WooCommerce has no email for, so
the shopper got nothing. The read model refuses Retry when the row's order can
no longer be loaded, and under HPOS that lookup asks for status `all` — so an
order on a status no plugin registers any more is still found. Legacy storage
(what the pilot stores run) had no equivalent switch: `wc_get_orders()` falls
back to WP_Query and its default status list is built from the REGISTERED order
statuses, so an order parked on `shipped` after the status plugin was
deactivated came back missing and the one retry that should be allowed was
refused. `EventsEndpoint::existing_orders()` now reads the legacy orders table
directly and status-blind (the shape `OrderBackfillJob::table_spec()` already
defines for that path, filtered to `shop_order`); HPOS is untouched, the guard
stays pure, still one batched lookup per request, and a genuinely deleted order
is still reported gone. **Demonstrated on the real legacy path**, which the
default env cannot show: the dev site was switched off HPOS by writing
`woocommerce_custom_orders_table_enabled=no` straight to `wp_options` (WC
refuses the supported switch while orders are out of sync) — the new test is RED
there before the fix (`order_missing`) and GREEN after, the whole
`TransactionalEmailsPipelineTest` (13 tests) passes on legacy, no order rows
leaked into `wp_posts`, and the option was restored to `yes`
(`custom_orders_table_usage_is_enabled()` = 1 again). Gates in the restored HPOS
env: `npm run ci:strict` **exit=0** (PHPUnit unit **770 tests / 2162
assertions**, vitest **306**, PHPCS 0 errors, PHPStan `[OK] No errors`) and `sg
docker -c "composer run test:integration"` **OK 265 tests / 1562 assertions**,
dev sandbox tenant "Smaily Connect test" restored. DECISIONS PRO-2326. Merchant
docs site NOT touched — the user-visible wording and which rows offer Retry are
unchanged; the site already describes the rule this fix restores. **No version
bump** — lands with the next release.)_

Prior: 2026-09-07 (**Merchant docs site: TranslatePress named, and the
landing-page block documented.** Two documentation-only items, no plugin code
touched. (1) PRO-2318 drift — the plugin resolves a contact's language through
WPML, Polylang **or TranslatePress** (`Multilingual\DetectorFactory`), and
`readme.txt` has said so for a while, but `docs/site/index.html` named only the
first two in all three places it lists multilingual support. All three now name
TranslatePress, EN and ET (`9e67f8e`). (2) PRO-2349 — the Smaily **landing-page
block** was not documented at all. Settings -> Integrations now carries a
"Landing page block" section next to the Gutenberg sign-up block, in both
languages: what it embeds, where it sits in the inserter, that it needs a
connected Smaily account and accepts only that account's landing pages, that
anyone who may edit content (Editor and above, since `0057ed6`) can use it, and
what the two notices mean (`547b213`). Verified by rendering the file in headless
Chrome in both languages — the ET toggle flips `data-lang`, each language's new
text is visible and the other is hidden, and the HTML parses with no unbalanced
tags. **The site IS published live** at `https://smaily.com/connect-woo/`
(2026-09-07, after Erkki's Estonian proofread of the new ET text).)_

Prior: 2026-09-07 (**PRO-2346 — the Smaily landing-page block works for
the people who build pages.** Marketing reported the block "does nothing": you
insert it, paste the landing-page URL, and no page appears or is saved. Root
cause: the block reads the account subdomain from the legacy `GET
/smaily/v1/configuration` route on every mount and only shows its URL field once
a subdomain arrives — and that route was gated on `manage_options`. An **Editor**
(the usual marketing role) does not have it, so the fetch 403'd silently, the
subdomain stayed empty, and the block showed "Please configure the plugin first"
**on a fully connected store**, with no URL field at all. That one read-only
route is now gated on `edit_posts`; `/smaily/v1/autoresponders` (an authenticated
Smaily API call) deliberately keeps `manage_options`. The response carries no
secret — the subdomain is already public in the signup form's action URL.
**Demonstrated in a running store**, not only by tests: driven in the WP 7.0
block editor against a real Smaily landing page — as an Editor, insert block →
paste URL → the landing page renders in the editor, publishes, and the published
post shows the embed; an off-Smaily URL says "Invalid Landing Page URL!" and
embeds nothing; with the subdomain cleared the block says "Please configure the
plugin first". For an Administrator the whole flow already worked before the fix
(also demonstrated) — the defect was role-scoped. Gates: `npm run ci:strict`
**exit=0** (PHPUnit unit **770**, vitest **306**, PHPCS 0 errors, PHPStan `[OK]`)
and `sg docker -c "composer run test:integration"` **OK 264 tests / 1548
assertions**, dev sandbox tenant "Smaily Connect test" restored. New pin:
`tests/Integration/LandingPageBlockConfigRouteTest`. DECISIONS PRO-2346. **No
version bump** — lands with the next release. Found but NOT fixed (out of
scope, see the report): the newsletter-signup block also calls
`/smaily/v1/autoresponders`, so it stays administrator-only for now.)_

Prior: 2026-09-04 (**readme: the "What's new" section now says version
3, not 2.0.** The wordpress.org description still opened with `= What's new in
2.0 =` and "Version 2.0 is a major update built alongside the proven 1.x
feature set" — leftovers from the 2.1.0-beta era when this rewrite was still
numbered 2.x, and a factual error live on the plugin page as of 3.11.2. The
heading is now `= What's new in version 3 =` with a lead line naming the 1.x/2.0
feature set version 3 keeps (subscriber sync, abandoned cart, RSS feed, signup
forms) and the setup wizard carrying existing settings over. The bullets were
already describing the v3 plugin and stay; browse-tracking consent now names the
free WP Consent API plugin the signal actually comes from (CookieYes/Complianz/
Real Cookie Banner register into it) instead of implying CookieYes compatibility
directly, and one bullet was added for the optional transactional emails (order
+ shipping confirmations through a separate Smaily account, off by default, WC
email suppressed while on and fired as a fallback when Smaily is unreachable) —
scoped against `docs/site/index.html`. No other readme section, and no version
or `Stable tag` change; this reaches wordpress.org with the next release. No
gate applies — CI lints no readme.)_

Prior: 2026-09-04 (**PRO-1733 simplification pass — the same rules,
one home each.** A review of the PRO-1733 commits produced a closed fix list,
applied as one commit with no merchant-visible change (which rows offer Retry,
what Details say, what the 409 says are all unchanged, pinned by the existing
tests). "Which event types are transactional" is now
`TransactionalFlusher::EVENT_TYPES`, read by the flusher's own pull + ceiling,
the main Flusher's exclusion, the Event Log's two SQL fragments and
`TransactionalRetryGuard`. The guard does no I/O any more: it takes order
existence as an argument, and `EventsEndpoint` resolves it ONCE per request
with a batched `wc_get_orders()` (`post__in`, and status `all` under HPOS —
`include` is silently ignored, and HPOS's status filter hides an order whose
merchant-defined status was never registered as a post status, which is exactly
the retryable case). The read model calls the guard only for FAILED
transactional rows, and now ships the Details sentence with the row
(`retry_refusal_message`, from `TransactionalRetryGuard::message()`) so the
wording has one home — the TS reason→string map is gone. Bulk retry stopped
growing a `NOT IN` id list: `reset_failed()` takes `$exclude_event_types`
(the `$exclude_ids` parameter is gone) and the cleared transactional ids are
reset by their own call, and the PRO-1519 recovery recipe moved into
`TransactionalFlusher::revive()`. Gates: `npm run ci:strict` **exit=0**
(PHPUnit unit **770**, vitest **306**, PHPCS 0 errors + no new warnings,
PHPStan `[OK] No errors`) and `sg docker -c "composer run test:integration"`
**OK 262 tests / 1543 assertions**, dev sandbox tenant "Smaily Connect test"
restored. i18n rebuilt: the two retry msgids are unchanged in the `.po`/`.pot`
(PHP-side now), the admin bundle catalog just loses its two JS copies. **No
version bump** — still lands with PRO-1893 in the next release after 3.11.2.)_

Prior: 2026-09-04 (**PRO-1733 — the Event Log's Retry on a
transactional row now tells the truth: it is offered only where the shopper
got nothing.** Reviving a failed `transactional.*` row did nothing useful —
`EventsEndpoint::retry()` kicks the main flush hook and CartFlusher's, never
`TransactionalFlusher::FLUSH_HOOK`, and a revived row was already past the
PRO-1519 one-hour ceiling (measured from `created_at`, untouched by a revive)
so the next tick terminal-failed it again. **The premise check changed the
shape of the fix:** every terminal transactional failure runs `fail_open()`,
but fail-open only re-fires a native WooCommerce email when one exists —
order confirmations and shipping confirmations into `completed`. A shipping
confirmation on a MERCHANT-DEFINED shipped status (`shipped`,
`label-printed`, …) has no native WC email at all, so nothing was suppressed,
nothing was re-fired and the shopper got NOTHING; there a retry is the only
route to the email, not a double-send. Erkki's decision (option b): case 1
(the WC email went out) → no Retry action, the route refuses with
`transactional_retry_refused` / reason `wc_email_sent` / HTTP 409 and does
not re-queue, Details says the confirmation went out as the standard
WooCommerce email; case 2 (nothing was sent) → Retry STAYS and becomes a real
re-attempt (the route revives the row, **restarts the age clock** via
`EventQueue::restart_age()` and kicks `TransactionalFlusher::FLUSH_HOOK`);
case 3 (the order no longer loads) → refused with reason `order_missing`.
Marketing rows are untouched. **No new stored field** — new
`Smaily\TransactionalRetryGuard` reads the event type plus the enqueued
payload's `to_status` (there since PRO-1504 Stage 2) and is the single
classifier for both the read model (`retry_refusal` on every event row; the
list projection carries a payload only for FAILED transactional rows, via a
`CASE`) and the route; a row that cannot prove nothing was sent (no
`to_status`) is treated as case 1 — never risk a second confirmation.
`reset_failed()` grew `$exclude_ids` so "Retry all failed" cannot bulk-revive
what the single-row route refuses; the age clock restarts by re-dating
`created_at` rather than adding a column the ceiling would have to honour.
Gates: `npm run ci:strict` **exit=0** (PHPUnit unit **770**, vitest **306**,
PHPCS 0 errors + no new warnings, PHPStan `[OK] No errors`) and `sg docker -c
"composer run test:integration"` **OK 262 tests / 1543 assertions**, dev
sandbox tenant "Smaily Connect test" restored. The browser look at the Event
Log is human acceptance. DECISIONS PRO-1733; merchant docs site updated in
EN + ET; ET strings await Erkki's proofread. **No version bump** — lands with
PRO-1893 in the next release after 3.11.2.)_

Prior: 2026-09-04 (**PRO-1893 simplification pass — the same
behaviour, less machinery.** A review of the five PRO-1893 commits produced a
closed fix list, applied as one commit with no behaviour change. Settings: the
refusal is now ONE option — `smly_rec_refused_error`, `refused_error()` and
`mark_refused()`'s parameter are gone (only `tenant_inactive` ever reaches the
writer), and `smly_rec_refused_at` moves to **autoload=true** (a bare int, no
secret, read on every `/relay` request, admin boot payload and sending path).
Gates: `AutomationsEndpoint` falls through to `is_connected()` after its own
refused branch and answers with `Client::ERROR_TENANT_INACTIVE`;
`BeaconEndpoint::is_enabled()` reads the autoloaded browse toggle first.
Notices: the stale-`engine_down` suppression moves from the render loop into
`active_notices()` (every reader gets the corrected set), the dismissal-cooldown
check becomes one `is_dismissed()` helper for all five notices, and the consent
advisory is handed the gate `render()` already computed. `Client` takes its
`RecEngineSettings` as an optional constructor collaborator instead of
constructing one inside the transport class; `AbstractBackfillJob` builds its
result shape once. Tests: two ClientTenantInactiveTest cases dropped (a 2xx
body carrying the code is unreachable — the branch is inside the >=400 path —
and the 401 case adds nothing over the non-tenant-inactive 403; the reassuring
`tenant_status` case STAYS, it is the acceptance evidence); the integration test
drops the option-write case the unit tests own and an endpoints re-point the
exchange already does, and asserts the rendered notice instead of the persisted
option shape; six per-test settings doubles become
`tests/Unit/Support/FakeRecEngineSettings`; the mock's state-file path is
hoisted. Docs: the "connected but refused" note is stated once (WizardState),
CLAUDE.md names the backfill carve-out (`AbstractBackfillJob::process_batch()`
gates on `sending_allowed()` because an import inline-drains, so it SENDS), and
the docs site's ET/EN "only Smaily can reactivate" sentence no longer
contradicts the connection card (a new setup link IS the way back once the
account is active). Gates: `npm run ci:strict` **exit=0** (PHPUnit unit **763**,
vitest **303**, PHPCS 0 errors + no new warnings, PHPStan `[OK] No errors`) and
`sg docker -c "composer run test:integration"` **OK 260 tests / 1512
assertions, 1 pre-existing skip**, dev sandbox tenant "Smaily Connect test"
restored. **No version bump** — lands with PRO-1893 in the next release after
3.11.2.)_

Prior: 2026-09-04 (**PRO-1893 — a deactivated Campaign
Intelligence account stops scheduled sends and is told to the merchant
plainly.** Contract §2's `403 tenant_inactive` was half-implemented: the batch
that met it was terminal (the shared flusher treats any non-429 4xx that way),
but nothing stopped the NEXT one — every scheduled flush kept burning requests
against a tenant that will refuse forever — and the merchant was shown the
generic `engine_down` notice ("unreachable … will resume automatically"), which
is false in all three clauses. Now: **`Client::request_url()`** — the one
chokepoint every engine call passes through — records a persistent local
refusal when a 403 carries error code `tenant_inactive`, in two new
`smly_rec_*` options (`smly_rec_refused_at` + `smly_rec_refused_error`, so the
existing prefix sweeps in `uninstall.php` and the snapshot guard cover them
with no new line). The gate is **`RecEngineSettings::sending_allowed()`**
(= `is_connected() && ! is_refused()`), consulted by every path that SENDS:
`AbstractD6Flusher::flush()` (all four D6 flushers), `AbstractBackfillJob::
process_batch()` (via `AbstractD6Flusher::sending_allowed()` — the three
imports stop enqueueing too, cursor and `running` status untouched so a tick
resumes them), `BeaconEndpoint::is_enabled()` (the `/relay` proxy 404s the
browser, forwards nothing), `AutomationsEndpoint::not_ready_response()` (with
its own message, not "finish setup first"), `NotificationManager::
probe_engine()` (no re-probe — the engine's answer will not change on its own),
`IdentityHookHandler::on_login()`, both `GdprHandler` engine calls and both
`ProfilingConsent` ones. **`is_connected()` deliberately stays the gate for
everything that only enqueues, reads or displays** — queued rows are kept, not
mass-failed, and resume on a new connection. Two deliberate exceptions:
"Test connection" (`RecEngineEndpoint::ping()`) still reaches the engine — a
merchant asking a direct question gets the engine's direct answer — and
attribution capture (no engine request). Admin: a live-rendered
`notice-error` (`NotificationManager::TENANT_INACTIVE_KEY`, same dismiss +
24h-cooldown semantics as the health-check notices) naming the one action that
helps; `engine_down` and the consent advisory are suppressed while it shows;
the wizard/Settings connection card swaps the green "Connected as …" tick for
an "Account deactivated" banner with no dead-end reconnect button (the
new-setup-link path stays reachable through Disconnect). Clears on exactly two
events: a successful setup exchange (`store()`) or `disconnect()`. **The
decision reads the `error` CODE only** — §2 forbids branching on
`tenant_status`, and the unit tests send the same misleading value on a body
that must be recorded and one that must not. Gates: `npm run ci:strict`
**exit=0** (PHPUnit unit **765**, vitest **303**, PHPCS 0 errors + no new
warnings, PHPStan `[OK] No errors`) and `sg docker -c "composer run
test:integration"` **OK 261 tests / 1514 assertions, 1 pre-existing skip**, dev
sandbox tenant "Smaily Connect test" restored. **No live-walk is possible** —
the sandbox tenant cannot be deactivated, so the real-engine half of "a live
403 is recognised" is human acceptance with the engine team. Caught along the
way and fixed in the test commit: `EnvScrub` LIKE-swept the notice options'
ROWS but left their values in the object cache, so a later `update_option()`
wrote nothing and a test read an earlier test's notices (the PRO-1943 class,
now listed there). **No version bump** — lands in the next release after
3.11.2 (3.11.2 was published to wordpress.org at 09:25 GMT the same day, before
this landed). DECISIONS PRO-1893;
merchant docs site updated in EN + ET; ET strings await Erkki's proofread.)_

Prior: 2026-09-04 (**PRO-1709 — the CI vitest coverage gate is green
again, with the threshold untouched.** The "Admin bundle" job's coverage step
failed at `admin/src/api/**/*.ts`: **67.64 % lines / 65 % functions** against the
70/70 threshold, dragged under by two wrappers that had no test at all —
`admin/src/api/recEngine.ts` (4.08 % lines, 0 % functions) and
`admin/src/api/saveSettings.ts` (9.09 % lines, 0 % functions). Fixed by **adding
tests, not by lowering or re-scoping the threshold** (`vitest.config.ts` is
unchanged): two new sibling test files mirroring the existing
`admin/src/api/*.test.ts` pattern (`_resetApiClient` + `configureApiClient` +
a `vi.spyOn(global, 'fetch')` stub). `recEngine.test.ts` (10 tests) covers all
three exported functions on the success path, the endpoint's typed 4xx/502
failure body, an error reply with no JSON body, and a transport rejection;
`saveSettings.test.ts` (3 tests) covers the saved reply, the validation reply
(which surfaces as an `ApiError` carrying the body — `apiRequest` throws on
non-2xx, so the wrapper does NOT unwrap it, contrary to its own docblock; noted
as a follow-up, production code deliberately untouched), and a transport
failure. **No production code changed.** After: `admin/src/api` = **88.97 %
lines / 85 % functions**, both target files 100 %; `npm run test:coverage` (the
exact command `.github/workflows/lint_and_test.yml` runs) **exit=0** with no
threshold ERROR line. Gates: `npm run ci:strict` **exit=0** (vitest **301**
tests, 41 files; tsc and eslint clean). No PHP touched, so no integration run.
Context: this repo is now the official `sendsmaily/smaily-wordpress-plugin`
`main` — PR #135 was squash-merged 2026-09-04 as `be00bb6` and release 3.11.2
created. No version bump.)_

Prior: 2026-09-04 (**PRO-2288 — the translation template's slug is
pinned, not read off the checkout directory.** `wp i18n make-pot` derives the
plugin slug (and from it the `Report-Msgid-Bugs-To` address) from the directory
name it runs in. Inside the wp-env container that directory IS `smaily-connect`,
so the committed header was right — but on the HOST path (`WP_CLI_BIN=vendor/bin/
wp`, which is what `release.yml` takes since PRO-2277) this clone is called
`connect`, and the header regenerated as
`https://wordpress.org/support/plugin/connect`. `bin/build-i18n.sh` now passes
`--slug=smaily-connect` to `make-pot`; reproduced before the fix and both paths
verified after it — the two headers differ only in `POT-Creation-Date`, and both
extract the same **571** msgids. The template does not ship and no catalog was
affected, so this is header hygiene, not a merchant-visible bug. Committed with
it: the catalog refresh this makes honest — `Project-Id-Version` 3.11.1 → 3.11.2
and the `#:` line references that drifted with the PRO-2286/PRO-2287/PRO-2298
edits (`SettingsEndpoint`, `TestConnectionEndpoint`); **no msgid or msgstr moved**
(570 entries before and after, 0 added, 0 removed, 0 changed translations) — and
`package-lock.json`'s two `version` fields, still on `2.1.0-beta.2`, set to
3.11.2. Gates: `npm run ci:strict` **exit=0**. No PHP touched, so no integration
run. Known, out of scope: the container's and the host's wp-cli disagree on
whether the plugin-header references carry a line number (`smaily-connect.php`
vs `…:13`) and on `update-po`'s entry ORDER, so a host regeneration still
produces a large no-op reordering diff; the committed files stay container-built.
No version bump — ships in 3.11.2.)_

Prior: 2026-09-04 (**PRO-2292 — the setup-completed flag is read
through one accessor.** `smly_plus_setup_completed` gated six things and every
one of them read the option raw with its own spelling; `HookHandler` kept the key
in a *private* const, so nothing else could reuse it. That is the PRO-1742 bug
shape (a gate reading a key nothing ever wrote), so the key now has one
definition — `Settings\SetupState::OPTION_SETUP_COMPLETED` — and one reader,
`SetupState::completed()`. Callers: `HookHandler::gate_closed()`,
`CartHookHandler::tracking_enabled()`, `CartAbandonmentSweeper::enabled()`, four
`Bootstrap` sites (the NotificationManager Smaily probe, `on_contact_sync_tick()`
incl. the PRO-2287 gate, the LegacyHookBridge strip, the ProfilingConsent client
factory), `EnvDetector`'s `setupCompleted` hydration and `admin/wizard.php`'s
Settings redirect; the wizard's Finish route (`SettingsEndpoint::save_finish()`)
writes through the same constant. **No behaviour change** — all six sites already
ran the identical `(bool) get_option( …, false )`, so nothing had to be unified
and no existing test expectation moved; the once-per-request gate log stays in
`gate_closed()` where it was. New `tests/Unit/Settings/SetupStateTest.php` pins
the accessor's truthiness (unset/on-shapes/off-shapes) and the key string. Gates:
`npm run ci:strict` **exit=0** (PHPUnit unit **754**, vitest **288**, PHPCS 0
errors, PHPStan `[OK] No errors`) and `sg docker -c "composer run
test:integration"` **OK 256 tests / 1492 assertions, 1 pre-existing skip**, dev
sandbox tenant "Smaily Connect test" restored. **No version bump** — ships in
3.11.2, which is still untagged. DECISIONS PRO-2292; CLAUDE.md's PRO-1742 note
names the twin.)_

Prior: 2026-09-04 (**PRO-2298 — the wizard's Campaign Intelligence
step now carries marketing's final introduction (GMS-11).** The two sentences
the step opened with ("Sync product, customer and order data to Smaily Campaign
Intelligence…" + "Contact Smaily to activate Campaign Intelligence tool and more
automation workflows.") are replaced by Tanel's final copy, verbatim per Erkki's
2026-09-04 decision — one paragraph on what Campaign Intelligence does for the
merchant, one on what it costs (€250/month on top of the regular Smaily monthly
payment) and how to activate it. Estonian is Erkki's draft in this commit and
**still awaits his proofread before the release**; the product name stays
untranslated, matching the heading's existing ET msgstr. Wizard-only: the
`inSettings` branch of `Step4Recommendations` is untouched, so the Settings tab
gains no introduction. Catalogs: both msgids replaced in
`languages/smaily-connect.pot` + `…-et.po` (nothing else used the old strings)
and the gitignored `.mo`/`.json` rebuilt with `bin/build-i18n.sh` — the admin
catalog `smaily-connect-et-464ceaab21588225a35cae9f83dfa47d.json` carries both
ET strings. New `Step4Recommendations.test.tsx` pins all three acceptance
criteria (both paragraphs render in the wizard, the old sentence is gone, the
header block is absent under `inSettings`). `readme.txt` gains one merchant
line in the existing `= 3.11.2 =` block; **no version number changes** — this
ships in 3.11.2, which is still untagged. Gates: `npm run ci:strict` exit 0 (288
JS tests); no PHP changed, so no integration run. Browser-rendered ET remains
human acceptance — `playwright-core` is not installed in this checkout, so the
evidence is the built bundle (EN msgid present) plus the ET catalog under WP's
expected `md5('dist/admin/admin.js')` filename.)_

Prior: 2026-09-04 (**3.11.2 version bump — the tree is release-ready;
nothing is tagged.** Version `3.11.2` in the four places plus the three test
pins (`smaily-connect.php` header + both constants, `package.json`,
`readme.txt` Stable tag, `tests/Unit/ConstantsTest.php`, `tests/bootstrap.php`,
`tests/phpstan-bootstrap.php`) — the same file set the 3.11.1 bump touched.
`readme.txt` gains a merchant-language `= 3.11.2 =` changelog block (the two
attribution fixes, PRO-2286's stored-password connection test, PRO-2287's
wizard-gated daily catch-up, the CI-built and source-map-free package,
PRO-2291's rewritten migration guide) and a 296-character Upgrade Notice
written for a 2.0.0 store taking this through the wordpress.org updater.
Gates: `npm run ci:strict` exit 0; integration suite green; and the full local
ZIP pre-flight (admin + landing bundles, blocks, i18n, `--no-dev` vendor,
`composer run package`) verified with `bin/verify-release-zip.sh
smaily-connect.zip 3.11.2` before the ZIP was deleted — the released asset is
still CI's, this only proves the tree builds it.)_

Prior: 2026-09-04 (**PRO-2291 — the migration guide now describes the
upgrade merchants actually take.** `docs/MIGRATION.md` was still a 1.x → 2.0
document: it named `smaily-connect-2.0.0.zip` as the NEW package, told the
merchant to upload it by hand and to "verify Smaily Connect shows version
2.0.x". The ~2,000 stores on the directory's 2.0.0 will take
`2.0.0 → 3.11.2` through WordPress's own updater instead. Rewritten to that
path, structure and voice kept: the recommended route is `Dashboard → Updates`
/ auto-update (`wp plugin update smaily-connect` for CLI), with the manual-ZIP
+ `--force` route kept as the agency/staging alternative; every version,
package and "verify it shows X" mention is now 2.0.0 → 3.11.2. The steps were
read back against the PRO-2285 rehearsal record and now state what it observed:
which settings carry over (credentials silently re-encrypted and still
decrypting, subscriber-sync options incl. the optional fields, checkout opt-in,
abandoned-cart status + cutoff, RSS values), the three legacy WP-Cron events
cleared and the recurring Action Scheduler jobs armed, the legacy admin page
gone with the old Settings URL redirecting into the wizard, the legacy
abandoned-cart table kept with its un-sent rows drained once into
`smly_plus_cart_session`, and deactivate/reactivate being safe. The wizard step
list is the real six (Create a connection / Contacts / Automated letters /
Campaign Intelligence / Subscription forms and RSS / Overview). PRO-2286's
pre-filled-fields wording and PRO-2287's live-vs-daily split are kept, with
Step 3 now saying explicitly that the live sync is the ONLY sync until the
wizard is confirmed. Rollback restated as 2.0.0 from the directory's Advanced
View → Previous versions, with an honest note that the rollback direction was
not rehearsed and the re-encrypted password may need re-entering. Also
corrected in passing because they were false in the same document: the
WooCommerce floor (said 10.0, the plugin requires 6.9) and the wizard URL
(`admin.php?page=smaily-connect` — a 403 in the rehearsal; the page is
`smaily-connect-wizard`); the `smly_plus_cart_session` table was missing from
the verify + cleanup lists. `README.md` and `docs/INDEX.md` describe the guide
by its new subject. No plugin code, no `docs/site/index.html` change (its
upgrade note does not contradict the rewrite); the repo has no Markdown lint,
so no gates run.)_

Prior: 2026-09-04 (**PRO-2287 — an upgraded store makes no scheduled
call to Smaily before the merchant confirms setup.** The PRO-2285 rehearsal
found the daily `smly_plus_contact_sync` tick running its reconcile +
contact-refresh against the carried-over legacy credentials on a store whose
wizard was not finished — while the live checkout/registration path is gated on
`smly_plus_setup_completed` and the legacy daily mass-send is retired on upgrade
(F3-53/F3-48.3), leaving the daily tick as the one scheduled outbound caller on
an unconfirmed store. Decision A (Erkki, 2026-09-03):
`Bootstrap::on_contact_sync_tick()` now returns early — logging `[smaily-connect
contact.sync] skipped: setup not completed` — while that option is false, so
BOTH steps are skipped (no Smaily call, no contact-refresh scheduling) and the
daily catch-up resumes on the next tick after the wizard is confirmed. The gate
sits at the tick, NOT inside `ContactReconciler`/`BackfillJob` — those are also
driven by the wizard's own Backfill UI and REST route, where the merchant has
explicitly asked for the work. Live syncing is untouched (the legacy hooks own
it until Finish; `HookHandler::gate_closed()` and the `LegacyHookBridge`
integration test are unchanged). Proven on the dev wp-env by firing the real AS
hook: with the option false the debug log carries only the skip line and no
contacts tick is scheduled; with it true the same call reconciles (a real
outbound Smaily request) and starts the refresh (`nothing_to_sync`) — the option
was restored to its prior value. Docs: `docs/MIGRATION.md`'s "contact sync
continues uninterrupted" is now split into the two truths (live syncing
continues; the daily catch-up pauses and resumes after the wizard), and the
"Don't skip the wizard indefinitely" paragraph follows; `docs/site/index.html`'s
upgrade note says the same in BOTH languages. DECISIONS PRO-2287. Gates: `npm
run ci:strict` exit 0 (751 unit + 285 JS tests), integration 256 tests OK via
`sg docker`, dev connection restored to the sandbox tenant.)_

Prior: 2026-09-04 (**PRO-2286 — an upgrading store can verify its
Smaily connection without retyping the API password.** The wizard's Step 1
blocked Steps 2-6 until "Test connection" succeeded, and the test endpoint
rejected an empty password — so a store upgraded from the wordpress.org 2.0.0
package, whose credentials work but whose password never reaches the browser,
could only get past Step 1 by minting a new Smaily API user (the save path has
always treated an empty password as "keep the stored one"; only the test did
not). `TestConnectionEndpoint` now takes `password` as optional and, when it
arrives empty, tests with the password stored for the default account — but
ONLY when the submitted subdomain + username still equal that stored set, so
typing a different account can never be vouched for by the old one; everything
else answers exactly as before. `EnvDetector::saved_settings()` publishes one
new boolean, `smailyHasStoredPassword` (the value never leaves the server);
`CredentialBlock` enables the Test button with an empty password while that
flag holds and the account on screen is still the hydrated one, marks the
password field not-required and shows "Leave empty to keep using the stored
password." (EN + ET, catalogs rebuilt). The save path was NOT changed — a
Continue after a stored-password test goes through the existing
`persist_credentials()` empty-password preserve branch and flips
`smly_plus_default_connection_verified`, so Steps 2-6 unlock as they do today.
Proven live on the dev wp-env through the real REST route with a synthetic
credential set (only the Smaily network hop stubbed): empty password →
`connected=true` with the STORED password on the wire; the same call with
Smaily refusing → `connected=false` "Smaily did not accept those credentials.";
a different subdomain typed → the unchanged "Subdomain, username, and password
are required." Docs: `docs/MIGRATION.md` now describes the pre-filled fields
and the verify step truthfully and names the 2.0.0 → 3.11.2 upgrade merchants
will see; `docs/site/index.html` Step 1 gained the same note in BOTH languages.
Also fixed in passing because it blocked the gate: `bin/lib-smly-snapshot.sh`'s
container lookup relied on `docker ps` ORDER — docker ORs repeated `--filter
name=` values, so the helper could hand back `…-tests-mysql-1` ("php: not
found") instead of the dev cli container; it now keeps only `*-wordpress-1`
candidates. Gates: `npm run ci:strict` exit 0 (748 unit + 285 JS tests),
integration 256 tests OK via `sg docker`, dev connection restored to the
sandbox tenant.)_

Prior: 2026-09-03 (**PRO-2285 — the wordpress.org upgrade path was
rehearsed end to end: real 2.0.0 package → the v3 package built from `main`.**
A throwaway wp-env (WP 7.0 / PHP 8.3 / WC 11.1, its own ports, the repo NOT
mapped in) ran the directory's real `smaily-connect` 2.0.0, configured as a
legacy merchant would be (synthetic credentials, subscriber sync on with
optional fields, checkout opt-in on, abandoned cart on with a 45-min cutoff,
RSS values, a product + a customer + one un-sent legacy cart row, all three
legacy WP-Cron events armed), then took `wp plugin install <zip> --force` —
the wordpress.org updater's effective path — onto the 3.11.1 ZIP built with the
runbook sequence and passed by `bin/verify-release-zip.sh`. **All six acceptance
criteria passed**: no fatal (the only debug.log lines are the plugin's own audit
/ drain logs), `smly_plus_plugin_version=3.11.1`; every legacy option kept its
2.0.0 value and is read by the new code (`ContactSyncMode::sync_enabled()`
true, `effective_selection()` = the three optional fields, normalised cart
status, cutoff 45), and the credential blob was silently re-encrypted CBC →
`smy2:` GCM and still decrypts; all three legacy WP-Cron events cleared with
the audit logged and the twelve `smly_*` recurring AS actions armed; the legacy
`admin.php?page=smaily-connect` surface is gone (403) while the wizard renders
200 and Settings redirects to it; the legacy abandoned-cart table survived
untouched and the new tables came up at schema version 10, with the one-time
legacy-cart drain moving the un-sent row into `smly_plus_cart_session`;
deactivate → reactivate (and a WooCommerce reactivation — the F3-53 scar)
duplicated no AS row, re-ran no one-time migration and resurrected no legacy
cron. **Two merchant-visible findings, filed as their own issues, no plugin
code touched:** (1) the wizard's Step-1 "already connected" shortcut cannot fire
on an upgraded legacy store — `smly_plus_default_connection_verified` is only
ever written by a new-code save, so `smailyConnected` hydrates false and the
merchant must retype the Smaily API password (a hard gate: Steps 2–6 stay
locked until Test connection succeeds, and `TestConnectionEndpoint` rejects an
empty password), which `docs/MIGRATION.md` still describes as "pre-filled; just
verify and continue"; (2) before the wizard is finished the daily
`smly_plus_contact_sync` tick already runs the new reconcile + contact-refresh
against the carried-over legacy credentials (observed: an outbound Smaily API
call, then `nothing_to_sync` under the default consent audience), while the
legacy daily mass-send is retired by design (F3-48.3) — so the "sync continues
uninterrupted" promise in `docs/MIGRATION.md` needs re-stating. Repo change:
`TESTING.md`'s wp-env commands corrected to `npx @wordpress/env …` (the bare
`npx wp-env` alias was confirmed live to print a deprecation notice and exit
without starting — README and DEVELOPER.md already said so). The throwaway env
was destroyed; the repo's own wp-env containers were never started.) (handoff
refreshed 2026-09-03 after the PRO-2287 decision)_

Prior: 2026-09-03 (**PRO-2281 — the developer docs and the release
runbook now name the official repository.** Erkki's decision today: once PR #135
merges, `sendsmaily/smaily-wordpress-plugin`'s `main` IS the working repository
and the fork is archived read-only as history; releases are cut there under a
**plain** version tag (`3.11.2`, no `v` — PRO-2277), the release workflow builds,
verifies and attaches the ZIP, and `./release.sh -u sendsmaily` publishes it to
wordpress.org. Docs brought to that truth: `README.md` (clone address,
distribution sentence, and the "Relationship to upstream" section rewritten as
"Relationship to the 1.x line" — README ships in the ZIP, so it is
merchant-visible too), the CLAUDE.md release runbook (step 7 is now push → `gh
release create <plain-version> --repo sendsmaily/… ` with **no** local ZIP
argument → wait for CI → `release.sh`; steps 1–6 stay as the way to REPRODUCE or
COMPARE a ZIP; the fork flow is marked HISTORY, and so is the `upstream/main`
merge section — one repository, no fork split), and `docs/DEVELOPER.md`. The
runbook also states the expectation that the working checkout's `origin` is the
official repo (**the local remotes were NOT changed** — that is Erkki's
one-time action, as are the merge, the bump, the release and the GitHub archive).
`docs/UPSTREAM_MERGE_PROPOSAL.md`'s open question 2 (which repo is the working
one / who owns the SVN publish) is answered in place. DECISIONS PRO-2281.
Docs-only; no code, so no gates run.)_

**Next session opens with:**

- **3.12.0 is LIVE on wordpress.org.** `release.sh` ran ~17:00 UTC 2026-09-07:
  SVN `tags/3.12.0` present, trunk Stable tag 3.12.0, six screenshots in
  `assets/`. The tag `3.12.0` sits on the bump commit `a348b10`, CI release run
  `34144379264` built the asset, and the downloaded asset passed
  `bin/verify-release-zip.sh` (build-hash `a348b10`). The public
  `api.wordpress.org` payload can lag a few minutes behind the SVN commit — the
  remaining human check is a 3.11.3 store actually being offered the update.
- **The listing banner was replaced too** — marketing's 2026 banner, a PNG pair
  replacing the JPG pair (repo `c0ad316`, SVN `assets/` r3685306).
- **The merchant docs site was published twice today after the release**, last
  ~16:47 UTC, byte-identical to `docs/site/index.html` at `6a5d247`. Since that
  publish the file has gained TWO proofread-and-APPROVED changes — the PRO-2383
  privacy paragraph and the PRO-2379 Event Log sentence — so the live site is
  again behind the file. Publish it over FTPS with the next release (recipe in
  CLAUDE.md; credentials live in `~/.local/state/smaily-connect/`).
- **Unreleased on `main` since 3.12.0** — the candidates for **3.12.1**:
  PRO-2383 (the WP personal-data eraser now deletes pending / redacts sent
  Smaily queue rows and the exporter lists them, including the simplification
  pass `e536124`), PRO-2295 (the rollback rehearsal — `docs/MIGRATION.md` now
  states that the API password is lost), PRO-2379 + PRO-2364 (docs) and the
  banner.
- **Before the next bump:** run `bash bin/build-i18n.sh` — PRO-2383 added two
  `_n()` strings whose Estonian is still unwritten in the `.po` — and expect the
  delta audit to fire again, since PRO-2383 touches the GDPR surface (repo
  re-audit policy).
- **Decisions waiting on Erkki:** PRO-2384 (Medium — the rec-engine ingest
  queue's stored sent objects hold email addresses; how should rows be matched
  for erasure), PRO-2381 (Low — the purchase marker is keyed on the checkout
  billing email), and the design proposals PRO-1721 and PRO-1722.
- **Human checks outstanding:** Jane's answer on PRO-2346 (is her test store a
  multisite, does it run a security plugin); confirmation from a store that has
  updated that the sign-up block's Autoresponder dropdown lists real automations
  (PRO-2347); and the engine team's answer on PRO-1878, open since 2026-08-10.
- **Queue, in order:** PRO-2358 (subdomain case-sensitivity in the landing-page
  block — cheap), then PRO-2385 ("Send again" on an erased row), PRO-2377,
  PRO-2378, PRO-2382, then the Low tail: PRO-2321, PRO-2320, PRO-2317, PRO-2348,
  PRO-2356, PRO-2351, PRO-2352, PRO-2355, PRO-2359, PRO-2360, PRO-2362 and
  PRO-2370.
- **For the next orchestrator:** worker commits may arrive carrying
  `Co-Authored-By: Claude …` / `Claude-Session:` trailers injected by the
  harness. Strip them from the unpushed range before every push (Erkki's
  standing no-attribution preference); the 15 such commits from 2026-09-07 stay
  in history by his decision.

Prior: 2026-09-03 (**PRO-2280 — pre-merge tidy ahead of PR #135.**
Three things go stale the moment the upstream merge lands, fixed now. (1)
`readme.txt`'s changelog note pointed merchants at the FORK's releases page for
the 1.x/2.x history — that history lives upstream, and the Contribute section
already names `sendsmaily/smaily-wordpress-plugin`; the version-history line now
does too, so the shipped readme carries one canonical address. No other shipped
metadata points at the fork as the plugin's home (`Plugin URI` is the smaily.com
user manual; `composer.json`/`package.json` carry no repository/homepage URL) —
the remaining `erkkimarkus` mentions are `README.md`'s clone line and dev/history
docs (DEVELOPER.md, DECISIONS, this file), left alone deliberately. (2) PR #135's
title and body still described the branch at **v3.10.0**; a refreshed description
is drafted (current version 3.11.1 + the unreleased packaging work, what shipped
since v3.10.0 in merchant language, the agreed publish path, the 2026-09-02
maintainer-access fact) — **drafted only, the PR is untouched** until Erkki nods.
(3) This file gained the handoff block below. `docs/UPSTREAM_MERGE_PROPOSAL.md`
remains the reference document and is unchanged apart from one current-state
line. Docs-only; no code, no gates run (nothing `ci:strict` lints was touched).)_

Prior: 2026-09-03 (**PRO-2277 — the release workflow now builds the
shippable ZIP, and refuses a wrong one.** The ZIP is a six-step build; the old
`release.yml` ran three of them — no vite pass at all (so no `dist/admin/*` and
neither storefront bundle), a `compile-translations` calling a bare `wp` that is
not on PATH (wp-cli is `vendor/bin/wp`) and that would not produce the
admin-bundle JSON name WordPress requests anyway, and the **dev** vendor tree
(phpunit, phpstan, wp-cli shipped to merchants). That was survivable while every
release was hand-cut locally; it is not, now that PRO-1196's publish path on the
official `sendsmaily` repo is "create a release → CI attaches
`smaily-connect.zip` → `./release.sh -u sendsmaily` pushes that asset to the
wordpress.org SVN". The workflow now runs the documented local sequence end to
end (`npm ci` → `npm run build:admin` → blocks → `bin/build-i18n.sh` →
`--no-dev` composer → `composer run package`) and gates the result with the new
**`bin/verify-release-zip.sh`** (also runnable locally against any ZIP): required
outputs present, dev-only material absent, no `sourceMappingURL` trailer in the
three shipped bundles, archive root `smaily-connect/` (what `release.sh` copies
into the SVN trunk), version consistent across header/constant/Stable tag.
**A release tag that does not equal the plugin header version fails the run
before anything is uploaded**; the tag convention on the official repo is the
**PLAIN version** (`3.11.2`, no `v` — that is what `release.sh` builds its
download URL from), with a leading `v` tolerated. `workflow_dispatch` builds and
verifies the same ZIP but uploads it only as a workflow **artifact** — a dispatch
never writes to a release. `bin/build-i18n.sh` gained a `WP_CLI_BIN` escape hatch
so the wp-cli steps can run on the host (no Docker on the runner; the wp-env
container stays the local default), plus two newer-wp-cli fixes (the dropped
`--purge` flag; `--use-map` already naming the catalog after the mapped path, so
the rename is a no-op). **Evidence:** fork dry run
[33742934146](https://github.com/erkkimarkus/smaily-wordpress-plugin/actions/runs/33742934146)
green on the first try; its artifact and a locally built ZIP from the same commit
(`ac1a8c9`) have **identical 376-entry file lists** and the same build stamp, both
pass the verifier, and the only content differences are two embedded
`PO-Revision-Date` timestamps and `vendor/composer/InstalledVersions.php`/`LICENSE`
(the runner's composer version) — the `.mo`/`.json` translation payloads are
byte-identical in content (177 / 361 entries). The refusal path was demonstrated
locally (`verify-release-zip.sh smaily-connect.zip 3.11.2` → exit 1). NB the host
wp-cli's `make-mo` keeps JS-only strings **out** of the `.mo` (they live in the
JSON catalog the admin bundle loads), so the `.mo` is ~40 kB smaller than the
container-built one and the ZIP is ~866 kB — strings referenced from PHP are
unaffected (verified: every dual-referenced string is still in the `.mo`).
**No version bump — ships with the next release cut.** DECISIONS PRO-2277.)_

Prior: 2026-08-10 (**PRO-1949 — the release ZIP no longer ships source
maps.** Erkki's call today: strip them. A vite map embeds the whole TypeScript
tree via `sourcesContent`, so `dist/admin/admin.js.map` alone was ~966 kB of a
~1.14 MB ZIP and quietly undid the fresh PRO-1781 source exclusions — **this
supersedes that entry's "the readable source stays in the bundles' source
maps"**; the readable source is the public GitHub repo. Two-part fix, both at
packaging so nothing can be forgotten at build time: `.zipignore` excludes
`*.map`, and `composer run package` runs the new `package:strip-map-refs`
(a `sed` deleting the `//# sourceMappingURL=` trailer from every staged `*.js`)
so no shipped bundle points at a file that isn't there. `vite.config.ts` keeps
`sourcemap: true` — local builds are untouched and still debuggable. Folded in
from the same issue: the `build:client` npm script was a byte-for-byte
duplicate of `build:admin` (there is no `client` vite mode) and is **removed** —
`npm run build:admin` alone builds admin + both storefront bundles; and the dead
`dist/client` references are gone (`.zipignore` line, the `test -f
dist/client/rec-engine-client.js` check in `lint_and_test.yml`, the vite header
comment, the CLAUDE.md release checklist, DEVELOPER.md, the StorefrontBeaconTest
skip hint). Gates: `npm run ci:strict` **exit=0** (PHPCS 0 errors, PHPStan
`[OK] No errors`, PHPUnit unit **743/743**, eslint/tsc clean, vitest
**282/282**) and `sg docker -c "composer run test:integration"` **OK (256 tests,
1492 assertions, 1 pre-existing skip)**, dev sandbox tenant "Smaily Connect test"
restored. ZIP built once and verified, then deleted (dev vendor restored):
**880 144 B / 376 files vs. the 1 145 287 B of the PRO-1781 build — 265 kB
smaller**; zero `*.map` entries, zero `sourceMappingURL` occurrences in the three
shipped bundles, all three still parse (`node --check`), required files present,
tests/docs/`*.ts`/dev-vendor absent. DECISIONS PRO-1949. **No version bump —
ships with the next release cut** (v3.11.1 is already published).)_

Prior: 2026-08-10 (**PRO-1781 + PRO-1902 — build-output hygiene and the
last hardcoded attribution cookie names.** **PRO-1781 (dist hygiene, two
pre-existing items):** (1) vite's `publicDir` default treated `public/` as a
static-asset folder and copied it verbatim into `dist/`, so the ZIP shipped the
raw TypeScript sources of the very bundles it builds (`*.test.ts` included), a
second copy of `smaily-public.class.php` and the partials/template PHP —
`publicDir: false` (the copy step serves nothing; no bundle references an asset
in `public/`) plus a `.zipignore` line for `public/js*`, the counterpart of the
`admin/src*` exclusion the public side never got. ZIP now carries **zero**
`*.ts`/`*.tsx`; the readable source a wp.org reviewer would look for stays in
the bundles' source maps. (2) The build stamp moved from `dist/build-hash.txt`
to the plugin ROOT `build-hash.txt` — inside the out-dir every vite build wiped
it and the next integration run failed `BuildHashTest` on a missing build
artifact rather than on the change under test (three sessions lost a cycle to
it, two of them today). `package:hash`, `admin/wizard.php`, the test, `.gitignore`
and the CLAUDE.md notes follow; **the post-build `package:hash` ritual is retired**
(proven: `npm run build` then `BuildHashTest` green with no regeneration).
**PRO-1902:** `HookHandler`'s order stamping was the only reader of the four
attribution cookies still hardcoding their names, while `StorefrontBeacon`,
`LandingCapture`, `IdentityHookHandler` and `BeaconEndpoint` all resolve them
from the tenant's engine config — on a tenant with overridden names the cookies
were written under one name and looked up under another, so **no** order carried
a rec id, context, visitor token or session id. `ORDER_META_KEYS` becomes
`ORDER_META_COOKIES` (meta key => config key + shipped default) resolved through
`RecEngineSettings::config()`; the order META keys are our own schema and are
unchanged. MiuMjau is on defaults — latent, no live impact. Tests: 1 new unit
case pinning that tenant-renamed cookies still land on the order (verified it
fails on the old code). Gates: `npm run ci:strict` **exit=0** (PHPCS 0 errors,
PHPStan `[OK]`, PHPUnit unit **743/743**, eslint/tsc clean, vitest **282/282**)
and `sg docker -c "composer run test:integration"` **OK (256 tests, 1492
assertions, 1 pre-existing skip)**; release ZIP built once and verified (1 145 287
B, no `*.ts`, `build-hash.txt` at the root, required files present, dev artifacts
absent) — **not published**. **No version bump — ships with the next release
cut.**)_

Prior: 2026-08-10 (**PRO-1942 — the orders wire now shape-checks all
four attribution signals at send time, not just the rec id.**
`OrderPayloadBuilder` validated `smaily_rec_id` (PRO-1710) and forwarded
`smaily_visitor_token` / `smaily_rec_ctx` / `session_id` on a bare non-empty
check. PRO-1896 (published hours earlier in v3.11.1) bounds what can be STAMPED
onto an order from now on, but a value stamped before it can already be sitting
on orders that retry through the flusher for the queue's lifetime — so the send
side needs the same rule, exactly as PRO-1710 argued for the rec id. **Fix:** the
visitor-token / context regexes move out of `LandingCapture` into a shared
`Smaily\RecEngine\Support\AttributionShape` (the `RecId` pattern — one definition,
capture and send both call it), which `OrderPayloadBuilder` now applies to all
three; `session_id` keeps PRO-1896's deliberately generous bound (the context
charset, 64 chars) rather than the UUID its producers emit, since nothing has ever
enforced a shape on it. An off-shape value is OMITTED (never truncated — a trimmed
token is a plausible-looking wrong value on the §5 wire) with a shape-only
DebugLog line; the order ships normally and the meta stays on the order. Also
**PRO-1943** (test-harness only): `tests/Integration/Support/EnvScrub.php` flushed
the per-key object cache for an explicit list that omitted the autoload=false
`smly_plus_plugin_version` stamp, so after a scrub `get_option()` served the
pre-scrub value and re-arming `Bootstrap::maybe_run_upgrade()` mid-suite was
impossible (the row is gone, so `update_option()` writes nothing and leaves the
cache); `Activation::OPTION_PLUGIN_VERSION` is now on the flush list and
`BackwardCompatTest` drives the full `maybe_run_upgrade()` path (verified both
ways: the converted test FAILS on the old EnvScrub in a filtered class run, passes
with the flush). That work also **explained the 2026-08-10 transient
`AutomationMarkerPipelineTest` triple failure** — nothing to do with the aborted
run's DB state: `wp_delete_user()` lives in `wp-admin/includes/user.php`, which no
front-end request loads, and that class's tearDown reached it only because some
earlier test in the run happened to pull it in (directly, or via dbDelta's
`upgrade.php`). Integration suite order is FILESYSTEM order, so any edit that
reshuffles the directory can move the incidental loader after it and all three
cases die in tearDown — reproduced exactly while doing this work. Fixed with the
one-line `require_once` guard its five siblings already carry. Tests: 1 new unit
case (all three off-shape signals dropped, the order still ships) + the
BackwardCompat upgrade case above. Gates: `npm run ci:strict` **exit=0** (PHPCS 0
errors, PHPStan `[OK] No errors`, PHPUnit unit **742/742**, eslint/tsc clean,
vitest **282/282**) and `sg docker -c "composer run test:integration"` **OK (256
tests, 1492 assertions, 1 pre-existing skip)** — run twice, stable, dev sandbox
tenant "Smaily Connect test" restored. DECISIONS PRO-1942. **No version bump —
ships with the next release cut** (v3.11.1 is already published)._

Prior: 2026-08-10 (**v3.11.1 — PUBLISHED**:
https://github.com/erkkimarkus/smaily-wordpress-plugin/releases/tag/v3.11.1,
tag on the bump commit `e6413e5`, asset SHA256 `fc8ea222…aa5c08a9` verified at
publish. PATCH
cut, fixes only: the three "No version bump — ships with the next release cut"
entries below (PRO-1878 capture side, PRO-1896 attribution hardening, PRO-1897
retired-option cleanup) plus doc hygiene — 9 commits since the v3.11.0 tag,
`ed49abc..HEAD`. **Also in this cut, PRO-1900 (wordpress.org readme prep):** the
two cosmetic readme warnings the v3.11.0 PCP gate left standing are fixed —
`== Changelog ==` now carries the 3.x line only (1.x/2.x history linked to the
GitHub releases page; **the real parser limit is 5 000 WORDS, not characters** —
the 3.11.0 gate row's "32 927 chars vs 5 000" was a chars/words mix-up, the
section was ~5 077 words, barely over; it is now ~3 300 words with ~35 %
headroom) and the 3.11.0 upgrade notice is re-worded to 298 bytes (PCP's
`strlen` limit is 300). Version bumped in all four places + the three test pins,
committed first: `e6413e52254e0f7964960c34e599396c81d410b8`. Builds:
`npm run build:admin && npm run build:client` (`dist/admin/admin.js`,
`dist/public/js/sc-runtime.js` 6.97 kB **and** `dist/public/js/sc-landing.js`
1.29 kB — separate vite passes, neither with a top-level `import`), then
`composer run package:hash` to restore the build-hash artifact vite had wiped;
all three `blocks/*/build/*` rebuilt. **i18n rebuild SKIPPED, justified:**
`git diff ed49abc..HEAD` is empty for `languages/` and `admin/src/`, and the
`includes/` delta adds/changes no translatable string, so the `.mo` + the
admin-bundle et JSON on disk (2026-08-07, from the 3.11.0 restamp) are current.
`composer install --no-dev --optimize-autoloader` → `composer run package` →
`composer install` (dev vendor restored). **ZIP verified**: 3.11.1 in the plugin
header, both constants and the readme Stable tag; clean non-dirty build-hash
`e6413e5`; required present (`dist/admin/admin.js`, both storefront bundles,
all three `blocks/*/build/*`, `vendor/autoload.php`,
`languages/smaily-connect-et.mo` + the admin-bundle et JSON, `composer.json`);
tests/docs/node_modules/`admin/src`/`dist/client`/dev-vendor absent (the only
shipped vendor package is `woocommerce/action-scheduler`); 400 files,
**1 191 727 B** (vs. v3.11.0's 1 191 528 B). **PCP against the built ZIP**
(`docker cp` into the wp-env `…-cli-1` container, unzipped to
`smaily-connect-pkg` — never the bind-mounted `smaily-connect` dir —
`--slug=smaily-connect --exclude-directories=vendor`, temp copies removed
after): **0 ERRORS, 3 WARNINGS** — down from 3.11.0's 5, with **both readme
warnings gone**; what remains is exactly the known accepted set (the
`BackfillJob.php` direct-DB-query pair + the `DynamicHooknameFound`
false-positive on `self::FILTER_WELCOME_ELIGIBLE`). Gates: `npm run ci:strict`
**exit=0** (PHPCS 0 errors, PHPStan `[OK] No errors`, PHPUnit unit **741/741**,
eslint/tsc clean, vitest **282/282** across 37 files) and `sg docker -c
"composer run test:integration"` **OK (256 tests, 1491 assertions)**, 1
pre-existing environment skip (`BackwardCompatTest`), dev sandbox tenant "Smaily
Connect test" correctly restored post-run (not MiuMjau, `connected=1`).
**No new full audit for this cut, deliberately and per policy:** the delta is
9 commits / ~250 changed plugin lines, far under the ~2 000-line rule of thumb,
and its only security-sensitive content **is** the fast-follow the 2026-08-07
v3.11.0 delta security audit itself prescribed (its one Medium → PRO-1896, its
one Low → PRO-1897), already re-verified by that audit's own reasoning; no REST
route, `/relay` field set, capability, crypto, SQL, secret/PII or consent
surface changed. **Publication (tag + GH release) is the orchestrator's step —
not performed by this pass.** Register row in `docs/audits/INDEX.md`._

Prior: 2026-08-10 (**PRO-1896 — the browser attribution writer now
refuses what its server twin refuses, and an oversized cookie can no longer ride
an order.** The one Medium of the 2026-08-07 v3.11.0 gate delta security audit
(§1), agreed as a fast-follow. `public/js/lib/attribution.ts` had ported only
the rec-id UUID rule (PRO-1710) and accepted `smaily_vt` / `smaily_ctx` at any
value and any length, while its PHP twin `LandingCapture::resolve()` shape-checks
all three — and PRO-1767 newly hands that permissive writer to browse-OFF stores,
whose only writer used to be the strict PHP one. **Fix, both ends:** (a) the
writer gets `VISITOR_TOKEN_PATTERN` / `CONTEXT_PATTERN` mirroring the PHP regexes
verbatim (`/^vt_[A-Za-z0-9]{1,64}$/`, `/^[A-Za-z0-9._-]{1,64}$/`), applied
through the same per-slot `isValid` hook the rec-id already used — junk is never
cookied, though the param is still stripped from the URL; (b)
`HookHandler::save_attribution_cookies_to_order()` caps each cookie at the
longest value its shape can hold (`ORDER_META_MAX_LENGTH` — rec_id 36, visitor
67, context 64, session 64) and DROPS anything longer, because the capture fix
cannot reach a cookie already in a browser (it outlives the fixed bundle by its
30/365-day TTL) and a trimmed token would be a plausible-looking wrong value on
the §5 wire. Both storefront bundles rebuilt in their separate vite passes
(`sc-runtime.js` 6.97 kB, `sc-landing.js` 1.29 kB — still no top-level import,
so both still load as classic scripts). Tests: 2 new vitest cases (off-shape and
oversized vt/ctx refused) + the pre-existing fixtures that used off-shape tokens
(`vt1`/`vt9`/`vt-order`) corrected to real `vt_…` shapes; 2 new unit cases (over
the cap dropped, exactly at the cap still stamped) + 1 integration case (a
planted 200-char `smaily_rec_ctx` cookie is not stamped and the order ingests
without the field). Gates: `npm run ci:strict` **exit=0** (PHPCS 0 errors,
PHPStan `[OK] No errors`, PHPUnit unit **741/741**, eslint/tsc clean, vitest
**282/282**) and `composer run test:integration` **exit=0, 255 tests / 1490
assertions / 1 pre-existing skip**. DECISIONS
PRO-1896. No version bump — ships with the next release cut._

Prior: 2026-08-07 (**PRO-1878 (capture side) — `checkout_complete`
no longer waits for the 30s batch window.** Browse events buffer for 30s or
until `pagehide` (`sendBeacon`), which is fine for every page a shopper stays
on — but `checkout_complete` fires on the order-received page, closed within
seconds, so the event depended almost entirely on the best-effort unload path.
The engine measured only ~52% of orders producing a `checkout_complete`, and
that asymmetry against `checkout_start` (unaffected — shoppers linger on
checkout past the timer) is the one genuine plugin-side loss in the PRO-1878
investigation. **Fix:** `RecEngineClient.track()` calls the existing `flush()`
immediately when the event is `checkout_complete` (`IMMEDIATE_FLUSH_EVENT`);
every other type keeps the window untouched. Reusing `flush()` — rather than a
second transport — keeps the **consent gate identical** (no consent still drops
the buffer and sends nothing) and rules out a double-send: `flush()` clears the
pending timer and takes the buffer synchronously before its first `await`, so a
`pagehide` landing mid-flight finds it empty, and the in-flight request is
`keepalive` so unload doesn't kill it. **JS-only — no PHP touched**, so no
integration run; `/relay` and the engine wire shape are unchanged. Tests: five
new vitest cases pin the immediate POST, that it carries the whole buffer, that
nothing re-sends on pagehide or the timer, that `checkout_start` still waits the
full 30s, and that a consent-less `checkout_complete` still sends nothing.
Gates: `npm run ci:strict` **exit=0** (PHPCS 0 errors, PHPStan `[OK] No
errors`, PHPUnit unit **739/739**, eslint/tsc clean, vitest **280/280**).
DECISIONS PRO-1878. **PRO-1878 stays OPEN** — this is the capture-side half; the
remaining question (how the engine counts/joins these events) is engine-side.
No version bump — ships with the next release cut._

Prior: 2026-08-07 (**v3.11.0 — PUBLISHED.** MINOR bump shipping the
sendsmaily upstream merge plus the whole PRO-16xx/17xx defect sweep — 100
commits since the v3.10.0 tag. User-facing headline (see the `readme.txt`
3.11.0 entry): the ticked contact fields (Phone/Gender included) now actually
reach Smaily and are actually asked for at checkout; contact import no longer
stops after the first hundred; turning "Sync contacts to Smaily" off really
stops it; the first-order automation also fires on the block/Store-API
checkout; contacts carry a per-automation "last run" field to segment on;
fully-returned order lines are reported to Campaign Intelligence as returns;
and the "force opt-in" choice on automation triggers is retired (an automation
never overrides an unsubscribe made in Smaily). **This is the "next release
cut" that every `No version bump — ships with the next release cut` entry
below was waiting for** — everything from the v3.10.0 tag to `5b3dbbc` is now
shipped. Version bumped in all four places + the three test pins, committed
first (`c73b7b9007554e484a4935ffdc93384d249f9e21`), then the i18n restamp
(`ed49abc79767854487cfb04a14df412d99c02942`) — both pushed to `origin/main`.
Builds: `npm run build:admin && npm run build:client` (`dist/admin/admin.js`,
`dist/public/js/sc-runtime.js` **and** `dist/public/js/sc-landing.js` — the
PRO-1767 second storefront bundle, built by its own vite pass); blocks rebuilt
(all three); **i18n rebuild RUN** (`bin/build-i18n.sh` — `.mo` + the
admin-bundle et JSON). `composer install --no-dev --optimize-autoloader` →
`composer run package` → `composer install` (dev vendor restored, verified).
**ZIP verified**: 3.11.0 in the plugin header, both version constants and the
readme Stable tag; required present (`dist/admin/admin.js`,
`dist/public/js/sc-runtime.js`, `dist/public/js/sc-landing.js`,
`blocks/*/build/*` all three, `vendor/autoload.php`,
`languages/smaily-connect-et.mo` + the admin-bundle et JSON, `composer.json`,
clean non-dirty build-hash `ed49abc`); tests/docs/node_modules/admin-src/
`dist/client`/dev-vendor absent (grep-verified, the only shipped vendor package
is `woocommerce/action-scheduler`); 401 files, **1 191 528 B** (vs. v3.10.0's
1 148 878 B — consistent with the 100-commit feature delta + refreshed i18n).
**PCP against the built ZIP** (`docker cp` into the wp-env `…-cli-1` container,
unzipped to `smaily-connect-pkg` — never the bind-mounted `smaily-connect` dir
— `--slug=smaily-connect --exclude-directories=vendor`, temp copies removed
after): **0 ERRORS, 5 warnings — the first fully error-free PCP release gate,
and the new baseline future gates compare against.** The
`plugin_updater_detected` ERROR every gate from 3.2.0 onward carried is
confirmed GONE (the `Update URI` header was removed in v3.9.0 ahead of the
upstream merge, F3-35). Four warnings are the known accepted set (direct-DB
query + no-caching on `BackfillJob`'s custom table; `DynamicHooknameFound` on a
prefixed `self::FILTER_*` constant — the register's documented false-positive
class). The fifth is real but **deliberately shipped as-is**:
`upgrade_notice_limit` — the 3.11.0 upgrade notice is 636 chars against PCP's
300 (earlier gates tightened the wording at the cut; Erkki's call this time is
to leave it and fold it into the **wordpress.org readme-prep** item together
with the changelog trim — the Changelog section is 32 927 chars against the
wordpress.org parser's 5 000, so everything below ~3.10.0 would be silently
truncated on a wp.org listing). Neither matters for a GH-fork release; both
matter for the upstream/wordpress.org submission (PR #135). **`ci:strict`
exit=0** (PHPCS 0 errors, PHPStan `[OK] No errors`, PHPUnit unit **739/739**,
vitest **275/275** across 37 files, tsc/eslint clean). **Integration suite
RE-RUN in full**: `sg docker -c "composer run test:integration"` **OK (254
tests, 1485 assertions)**, 1 pre-existing environment skip
(`BackwardCompatTest` — the legacy double-sync premise doesn't apply in this
env), dev sandbox tenant "Smaily Connect test" correctly restored post-run
(not MiuMjau, `connected=1`). Gated by the delta security audit of the same
day (`SECURITY_DELTA_AUDIT_2026-08-07.md`, 0 Blocking/Critical/High; its 1
Medium is the `attribution.ts` validation asymmetry, explicitly a fast-follow).
**PUBLISHED 2026-08-07**: tag `v3.11.0` on
`ed49abc79767854487cfb04a14df412d99c02942` (HEAD, **not** the bump commit — the
i18n restamp landed after it, so tagging HEAD keeps the tagged tree consistent
with the ZIP's embedded build-hash), GH release
https://github.com/erkkimarkus/smaily-wordpress-plugin/releases/tag/v3.11.0,
ZIP SHA256
`a8c1c6800fb0f1dcf08394e09b54b73df87a9e73933540887f2912b136ba449d`._

Prior: 2026-08-07 (**v3.11.0 release gate — delta security audit
`v3.10.0..HEAD` done; 0 blocking findings, the release may proceed.** The
re-audit policy fires on both grounds here (release boundary + a delta far
over the 2 000-line threshold: **100 commits, 157 files, +12 080 / −2 166**,
the sendsmaily upstream merge plus the whole PRO-16xx/17xx defect sweep), and
on nearly every named high-risk surface — the public `/relay` route, a new
storefront JS bundle that writes cookies pre-consent, custom-table SQL,
REST admin routes, consent/GDPR posture. Full file-by-file read of the
production delta: **0 Blocking / 0 Critical / 0 High, 1 Medium (should-fix,
non-blocking), 1 Low, 4 Info**. The **Medium** is a validation asymmetry the
delta *widens* rather than creates: `public/js/lib/attribution.ts` ports the
PRO-1710 UUID check for `smaily_rec` but not the `vt_…` / slug shape+length
checks its PHP twin `LandingCapture::resolve()` applies to `smaily_vt` /
`smaily_ctx`, and PRO-1767's `sc-landing.js` newly hands that permissive
writer to browse-OFF stores whose only writer used to be the strict PHP one —
a crafted landing URL can plant an arbitrary/oversized value in a 30/365-day
cookie that rides to order meta and onto the §5 orders wire. No privilege
boundary, no data exposure, and the same path has been live on every
browse-enabled store since 3.4 → **fast-follow, not a blocker**. The **Low**
is the retired `smly_plus_contact_sync_automation_force_opt_in` option left
on disk unread. Everything else came back clean, and the delta's net effect
is **positive**: PRO-1712 removes surface from the only public route (verified
as a pure whitelist narrowing with no case/alias/nesting bypass), PRO-1710 /
PRO-1716 / PRO-1682 / PRO-1742 all tighten validation or consent, RetryPolicy
clamps a Smaily-supplied `Retry-After` and ends the infinite 60 s re-POST of
permanent 4xx refusals, and the upstream merge corrected three legacy SQL
statements that mis-`prepare()`d a table name. `sc-landing.js` was inspected
as built: 1 194 bytes, **zero** `fetch`/`XHR`/`sendBeacon`/top-level `import`,
boot blob carries no `beaconUrl`/tenant/key. Report
`docs/audits/SECURITY_DELTA_AUDIT_2026-08-07.md` + register row in
`docs/audits/INDEX.md`. Gate for this pass: `npm run ci:strict` **exit=0**
(PHPCS 0 errors, PHPStan `[OK] No errors`, PHPUnit unit **739/739**,
eslint/tsc clean, vitest **275/275**); no product code changed. PCP against
the built ZIP belongs to the release-build pass. **Also truth-fixed:**
`docs/audits/MOCK_DIVERGENCE_AUDIT.md` §3 still said the PRO-1633
return-signals live-walk had "not yet run to completion" — it ran 2026-08-05
(**LIVE OK, 12/12**, already recorded above); §3 now says so. Re-probed today:
the dev wp-env's sandbox key is **401 again**, so the NEXT live-walk needs a
fresh "Smaily Connect test" setup token through
`bin/exchange-setup-token.php`; the 2026-08-05 result stands for this tree
(nothing on the `OrderPayloadBuilder` return path has changed since)._

Prior: 2026-08-07 (**PRO-1712 — a spoofed recommendation id can no
longer ride a browse event to the engine.** Contract v1.7.0 deprecated
`smaily_rec_id` / `smaily_ctx` on §6 browse to accept-and-ignore: the engine
dropped both columns and deleted the 4th-priority attribution fallback they
fed (it had never matched a purchase in production). Both are client-supplied
— read from the campaign cookies — so `BeaconEndpoint::EVENT_FIELDS`
whitelisting them left exactly the spoofing surface PRO-1486 closed for
`customer_email`, now for zero benefit. **Fix:** both keys leave
`EVENT_FIELDS`, so `validate_batch()` drops a client-supplied value before the
batch is forwarded. **Normal browse traffic is byte-identical on the wire** —
our JS client never sent them (`rec-engine-client.ts` `enrich()`, F3-49) — and
**real rec attribution is untouched**: it rides the ORDER path (`smaily_rec_id`
on §5, from the cookies `LandingCapture` writes), never the browse event. Tests:
unit `BeaconEndpointTest::test_deprecated_attribution_hints_are_stripped` pins
the strip; integration
`RecEngineBrowseProxyTest::test_deprecated_attribution_hints_never_reach_the_engine`
proves over the real `/relay` path that neither field reaches the mock engine
while the event still forwards with its legitimate `smaily_visitor_token`.
Mock unchanged (it never inspected either field) and no live-walk — this is
server-side FILTERING, nothing new is emitted. DECISIONS PRO-1712 (+ the
PRO-1486 follow-up marked closed, and the mock-divergence register's browse
caveat retired). Gates: `npm run ci:strict` **exit=0** (PHPCS 0 errors, PHPStan
`[OK] No errors`, PHPUnit unit **739/739**, eslint/tsc clean, vitest
**275/275**); `sg docker -c "composer run test:integration"` **254 tests, 1485
assertions**, no failures, 1 pre-existing skip, dev sandbox tenant "Smaily
Connect test" restored post-run.
No version bump — ships with the next release cut._

Prior: 2026-08-07 (**PRO-1779 / PRO-1804 / PRO-1843 — contract
re-synced byte-identical to engine `bfebf942` (md5 `39afc210…`) — v1.8.0 →
v1.8.1, CC-8 pass.** Three engine doc commits since our `547ad4d6` sync:
`4104659` (§2 `403 tenant_inactive` is now reachable), `8c2f043` (§5 — a
partly-refunded line still counts as kept), `bfebf94` (v1.8.1 — the same
`tenant_inactive` response now also covers purged/offboarded tenants).
**What changed, and the follow-through call on each:**
  1. **§2 `403 tenant_inactive` is real, applies to EVERY API-key endpoint
     (§2–§14), and is now emitted for a suspended OR a GDPR-purged tenant.**
     The body is byte-identical in both cases, `"tenant_status": "suspended"`
     literal included — a fixed string, **never** a state discriminator, so a
     sender must not branch on it. Sender rule: non-retryable like `401` —
     stop sending, surface an admin notice. **Today we half-comply**:
     `AbstractD6Flusher::is_terminal()` treats any non-429 4xx as terminal, so
     a 403 marks those rows failed with no retry, and the health-check ping
     failure raises the generic `engine_down` notice after its grace window.
     What is missing is the *specific* signal — nothing stops the next batch
     from being attempted, and the merchant is told "engine unreachable"
     rather than "this account is deactivated". A dedicated notice is a
     user-visible surface needing a design call → **follow-up, not built here**.
  2. **§5 — a partially-refunded quantity stays KEPT** (Erkki decision
     2026-08-05, PRO-1597): `returned_at` marks the whole LINE, there is no
     per-unit field, so 1 of 3 refunded is not a return. **Already exactly what
     we send** — `OrderPayloadBuilder::items()` flags a line only when the
     accumulated refunded quantity reaches the full line quantity
     (`returns_by_item()`'s docblock says so in the same words). No change.
  3. **§5/§6 errata — `smaily_rec_id` is a UUID, not a free string**, and a
     malformed value rejects the WHOLE order (not just its attribution).
     Already implemented (PRO-1710): `LandingCapture` cookies only a
     well-formed UUID and `OrderPayloadBuilder` omits the field otherwise;
     the mock mirrors the live Zod check. No change.
  4. **v1.7.0 §6 deprecation follow-through — PRO-1712 done in the next
     commit** (the previous sync flagged it): `smaily_rec_id` / `smaily_ctx`
     leave `BeaconEndpoint::EVENT_FIELDS`.
  5. **§3 catalog `currency` stays OPTIONAL** (engine default `EUR`) and we
     still don't send it — unchanged from the previous sync's call; still a
     follow-up for a non-EUR store, not a sync obligation.
**Mock follow-through: none required.** No wire shape changed — v1.8.1 is a
PATCH documenting which engine states emit an already-specified response, and
the two errata document validation that has been live (and mock-mirrored)
since PRO-1710. No live-walk required for the same reason. Gate: `bash
bin/check-contract-staleness.sh` **green** (`OK: … byte-identical … engine
commit bfebf942…`)._

Prior: 2026-08-05 (**PRO-1772 — a registered customer's contact update
no longer reaches Smaily empty on a wizard-configured store.** The fourth and
last known reader of the merchant's field selection that still iterated it as a
MAP: `Data_Handler::get_user_data()`, the builder behind
`Subscriber_Synchronization::update_subscriber()`. On a wizard-configured store
(the selection is a LIST of names there) every `switch` case missed, so the
contact POSTed to Smaily carried **no email address and no fields at all** — an
API error in the log and nothing updated. Reachable from the WordPress profile
save, the WooCommerce account-details save, customer-created, and the
registered-user branch of the checkout opt-in — the same pre-wizard-Finish
window as the readers PRO-1743 fixed (LegacyHookBridge strips those hooks at
Finish), plus the retired legacy cron's sync helper. **Fix:** the same one-line
bridge as PRO-1743 — read `SubscriberPayloadBuilder::
effective_selection_legacy_keys()`, the shared interpreter's answer in the
legacy key names this reader speaks — so there is no fifth translation table to
drift. `store_url`/`user_email`/`language` are always in that answer (PRO-1743
semantics, unchanged). **A store configured before the wizard is unchanged.**
Gates: `npm run ci:strict` **exit=0** (PHPCS 0 errors, PHPStan `[OK] No
errors`, PHPUnit unit **738/738**, eslint/tsc clean, vitest **275/275**);
integration full suite **OK (253 tests, 1483 assertions)**, no failures, incl.
`SubscriberFieldFormsTest` (**OK, 8 tests**) — two new cases drive the REAL
registered-customer opt-in on the running store with only the Smaily transport
faked, against both stored shapes, and the wizard-shaped one **fails against
the pre-fix code** (`email` is null, the payload is empty). Merchant docs
`docs/site/index.html` **unchanged** — it already describes ticking additional
fields, which is what now happens. DECISIONS PRO-1743 (PRO-1772 addendum). The
shape-drift class is now closed: every known reader of the selection goes
through the one interpreter. No version bump — ships with the next release cut._

Prior: 2026-08-05 (**PRO-1767 — a connected store now captures campaign
attribution in the browser even with browse tracking OFF.** The browser-side
writer exists because a full-page cache serves a campaign landing without ever
running PHP, so the server-side `LandingCapture` is blind on exactly the hit
that matters. But that writer lived inside the full browse runtime
(`sc-runtime.js`), which is only enqueued when browse tracking is on — so a
connected store with the toggle off (the default) plus a page cache had **no
attribution writer at all**, and every campaign click landing there was lost.
Both sibling plugins (Shopify, Magento) write these cookies client-side
unconditionally for this reason; this is the reverse-parity fix from the
2026-08-04 cross-plugin assessment. **Fix:** a second, deliberately tiny
storefront bundle — `public/js/landing.ts` → `dist/public/js/sc-landing.js`
(~1.2 kB) — enqueued by `StorefrontBeacon` whenever the engine is connected and
the full runtime is NOT. It reads the campaign params, writes the three
first-party cookies, strips the params, and does nothing else: no transport, no
consent surface, no session cookie, not even the `/relay` URL in its boot blob
(`window.smailyConnectLanding` = cookie names + param names + TTLs). The two
bundles are **mutually exclusive** at enqueue time, so the cookies are never
written twice, and browse telemetry keeps its unchanged gate (browse toggle +
marketing consent, F3-50). The capture itself moved into
`public/js/lib/attribution.ts`, shared by both bundles — one implementation,
so the PRO-1710 UUID check can't drift between them. The new script's gate is
`LandingCapture`'s, not the beacon's: connected + the
`smaily_connect_capture_attribution` master switch (a merchant who turned
attribution capture off does not get a new writer from an update), and no
WooCommerce check. **Build trap, now documented in CLAUDE.md:** the two storefront
bundles must be built in SEPARATE vite passes (`--mode landing`, chained from
every `build*` npm script) — verified 2026-08-05 that a single pass hoists the
shared module into `dist/shared/attribution-<hash>.js` and gives BOTH bundles a
top-level `import`, at which point neither loads as the classic `<script>`
`StorefrontBeacon` enqueues (it would have broken browse tracking too). Gates:
`npm run ci:strict` **exit=0** (PHPCS 0 errors, PHPStan `[OK] No errors`,
PHPUnit unit **738/738**, eslint/tsc clean, vitest **275/275**); integration
`StorefrontBeaconTest` **11 tests, 32 assertions**, 0 failures; full suite
**251 tests, 1464 assertions** with only the known `BuildHashTest` artifact
failure (a vite build with `emptyOutDir` removes `dist/build-hash.txt`; green
again after `composer run package:hash`). **Demonstrated on the running
store** — the dev wp-env site (connected, browse tracking off) returns
`sc-landing.js` + the `window.smailyConnectLanding` blob on a storefront request
and no `sc-runtime.js`; the integration suite pins the whole enqueue matrix
(off+connected → writer only; on+connected → runtime only; disconnected →
neither; master switch off → neither) and vitest covers the shared capture
standalone incl. the junk-rec-id refusal. Merchant docs `docs/site/index.html`:
the Campaign Intelligence attribution bullet now says the capture runs in the
browser as well, so it survives a page cache and a browse-tracking-off store
(EN + ET) — **not published** (the Estonian proofread gate). DECISIONS PRO-1767.
No version bump — ships with the next release cut._

Prior: 2026-08-05 (**PRO-1633 — a PARTIAL WooCommerce refund now reaches
the engine as a line-level RETURN.** Contract v1.8.0 §5 (synced 2026-08-04) adds
`items[].returned_at` + `return_reason_standardised` / `return_reason_raw`, and
the engine derives a FULL refund itself from `status: "refunded"` — so the only
case needing us is the PARTIAL refund, which fires no webhook and **does not
change the order status at all**, making a returned line indistinguishable from
a kept one. **Fix, two parts.** (1) One new binding —
`woocommerce_order_partially_refunded` → an `order.upsert` row
(`OrderHookHandler::on_order_partially_refunded`); a full refund still rides the
existing status hook. (2) The return fields are **DERIVED from the order's own
refunds on every build** (`OrderPayloadBuilder::returns_by_item()` reads
`get_refunds()` fresh), never carried on the event. That is the load-bearing
choice: §5 warns that items are **fully replaced on re-ingest**, so a later sync
omitting `returned_at` ERASES the return silently — deriving at send time means
the live hook, a flusher retry AND the order backfill all re-send it for free
(they all build through this class), and a store switching this on later carries
its historical returns on each order's next sync, with no refund backfill
written or needed. **Semantics:** a line is returned only when its FULL quantity
has come back (quantities accumulate across refunds; the refund that completes
it supplies the date via `IsoDate` and the reason) — the contract types
`returned_at` per LINE with no per-quantity mechanism and its consumers read it
as "the customer does not have this", so 1-of-3 stays *kept* (conservative,
under-reports rather than lies; a widening question for the engine team, filed,
non-blocking). An **amount-only** refund marks nothing. `return_reason_raw` is
WooCommerce's merchant-side refund reason (trimmed, capped at 500, omitted when
blank); `return_reason_standardised` is **never sent** — Woo has no return
taxonomy and §5 forbids guessing one from free text. Best-effort by design:
stores refunding off-platform send nothing, and NULL means "kept". A refund
DELETED in the admin leaves its return standing until the order's next sync
re-derives it (accepted; no `woocommerce_refund_deleted` binding). The **mock
now rejects a non-`Z` `returned_at` per order** (`field: items.returned_at`) —
the first datetime we put on a LINE, and the F3-21 scar says only the live
engine ever caught that class; the two REASON fields are deliberately NOT
validated (§5: never rejected). Gates: `npm run ci:strict` **exit=0** (PHPCS 0
errors, PHPStan `[OK] No errors`, PHPUnit unit **738/738**, eslint/tsc clean,
vitest **271/271**); integration full suite **246 tests, 1448 assertions**, 0
failures. **Demonstrated on the running
store** — `RecEngineOrdersTest` drives the real chain (real `wc_create_refund()`
partial refund → the real hook → the real flusher → the mock): the order status
is asserted unchanged, the refunded line arrives with a `Z`-form `returned_at` +
reason, the untouched line arrives clean, and **a later status-driven sync still
carries the same `returned_at`** (the erase case — the assertion the whole
design exists for). **LIVE-WALK COMPLETED 2026-08-05** (truth-fix: this entry
first shipped saying it had not been). The dev wp-env's stored SANDBOX API key
had been **rejected by the engine (401 `Valid API key required`)** — a
pre-existing connection problem, reproduced on a bare `ping()`, unrelated to
this change — so the walk aborted cleanly on its new health gate (nothing
created, no residue). The connection was restored by exchanging a **fresh
"Smaily Connect test" SANDBOX setup token** through the real
`SetupExchange`→`store()` path, using the new reusable secret-safe helper
`bin/exchange-setup-token.php` (token piped over STDIN into the wp-env cli
container per the CC.3 mechanic; it prints only kind/tenant_name/host/connected
and hard-aborts on tenant `MiuMjau`). Post-exchange: `ping()` healthy
(`engine_version 1.2.0`, tenant "Smaily Connect test"), the durable
`smly_rec_*` snapshot refreshed (PRO-1240/PRO-1256) so a suite run preserves
it. `RECENGINE_LIVE=1 node bin/walk-pro1633-return-signals.cjs` → **LIVE OK,
12/12 checks**: the partial refund leaves the status untouched yet enqueues a
resync, the **live engine ACCEPTS the returned line** (`{"http":200,"outcome":
"accepted"}`, `sent:1 failed:0`), `returned_at` arrives in the IsoDate `Z` form,
`return_reason_raw` carries the merchant reason with no
`return_reason_standardised`, the untouched line stays kept, a later unrelated
sync still carries the return, and 1-of-3 refunded is still kept. Engine-side
residue: two ingested sandbox orders (+ their auto-created customers);
store-side residue none (orders deleted HPOS-correctly, verified 0 rows).
Merchant docs `docs/site/index.html`:
the privacy template's "what data is used" bullet now names returns (EN + ET) —
**not published** (the Estonian proofread gate). DECISIONS PRO-1633, LESSONS
§2.24, `docs/audits/MOCK_DIVERGENCE_AUDIT.md` §3. No version bump — ships with
the next release cut._

Prior: 2026-08-04 (**PRO-1710 — a junk `?smaily_rec=` in a landing URL
no longer costs the shopper's whole order.** The engine validates an order's
`smaily_rec_id` as `z.string().uuid()` and orders validate **per order** (D6),
so ONE order carrying anything else is rejected permanently while its batch
mates go through. Our landing capture accepted any bounded token
(`^[A-Za-z0-9._-]{1,64}$`, F3-46's deliberate leniency) and the mock never
inspected the field — so a visitor arriving with a hand-typed, truncated or
crafted rec param got it cookied, stamped onto their order at checkout, and
**that order was silently lost to ingest**, with every gate green. **Fix:** one
definition of the shape (`Smaily\RecEngine\Support\RecId`, the engine's zod
regex verbatim) enforced at BOTH ends of the cookie's life — **capture**
(`LandingCapture` + its JS twin `captureUrlParams`, which writes the SAME
cookie) refuses to cookie a non-UUID, and **send** (`OrderPayloadBuilder`) drops
a non-UUID already stored on order meta and ships the order un-attributed. The
send-side half is what heals a live store: a cookie already in a shopper's
browser can't be reached by a release. The stored order meta is left untouched
(only the wire object omits the field); `smaily_vt` is deliberately NOT
uuid-typed (opaque engine token). The **mock now returns the same per-order D6
error the live route does** (`field: smaily_rec_id`, `message: "Invalid uuid"`),
closing the divergence — `docs/audits/MOCK_DIVERGENCE_AUDIT.md` §3 marked
RESOLVED. Gates: `npm run ci:strict` **exit=0** (PHPCS 0 errors, PHPStan `[OK]
No errors`, PHPUnit unit **729/729**, eslint/tsc clean, vitest **271/271**);
integration full suite **244 tests, 1417 assertions**, 0 failures.
**Demonstrated on the running store** — `RecEngineOrdersTest` drives the real
chain (server-side landing capture → real WC order → real classic-checkout
stamping → real flush against the mock): a junk landing leaves no meta and the
order ingests un-attributed, a genuine UUID rides through to the wire exactly as
before, and a junk value already on order meta is dropped at send; the two junk
cases **were confirmed to fail against the pre-fix code** (the meta case coming
back `failed` — the now-honest mock D6-rejecting the order, exactly the
production symptom). Merchant docs `docs/site/index.html` **unchanged** — no
user-visible surface (the rec params are engine-generated link internals).
DECISIONS PRO-1710, LESSONS §2.23. Contract §5 still types the field as a plain
`string`; typing it as a UUID there is the engine ask **PRO-1713** — not waited
on, validated against the observed live shape. §6 browse carries the same engine
constraint and is out of scope (see FOLLOW-UPS in the issue). No version bump —
ships with the next release cut._

Prior: 2026-08-04 (**PRO-1729 — the abandoned-cart reminder now carries
the shopper's NAME, so a template's first-name merge tag renders.** PRO-1680
found the reminder's product details gated on a selection option
(`smaily_connect_abandoned_cart_fields`) whose keys default to FALSE and which
**no UI has ever written**, and retired that gate for the products. The SAME
dead gate also covered `first_name`/`last_name` — likewise defaulting to false —
so a fresh install's reminder still went out with no name at all, and a Smaily
template greeting the shopper by name rendered nothing. **Owner decision (Erkki,
same rule as the products): the names always ride the reminder, with no
merchant-facing choice**; a stored selection from a version that had the
selector is ignored rather than migrated. **The one deliberate difference from
the products:** a `product_*` slot is CART state and is sent EMPTY on purpose
(overwriting all ten is what clears the previous cart from the contact), while
the names are CONTACT state, where the F3-47 omit rule governs — an ABSENT field
leaves the Smaily contact's value intact, an EMPTY one WIPES it. So a name we
don't have is **omitted, never sent as `''`**: a nameless shopper's reminder must
not erase a name the contact already carries. The source is unchanged (WP profile
name for a known user, else the checkout-captured columns on the tracker row —
so guests are covered, which the legacy pass never did). `store`/`language` keep
reading the option and were deliberately left alone: unlike the names they
default to TRUE, so they are neither unreachable nor broken on a fresh install.
Gates: `npm run ci:strict` **exit=0** (PHPCS 0 errors, PHPStan `[OK] No errors`,
PHPUnit unit **727/727**, eslint/tsc clean, vitest **270/270**); integration full
suite **240 tests, 1394 assertions**, 0 failures (only the known
`BackwardCompatTest` suite-order skip, PRO-1771). **Demonstrated on the running
store** — `CartPipelineTest` drives the real pipeline (real cart → tracker → the
15-min sweep → CartFlusher) with only the Smaily transport faked and **no stored
selection**: a named shopper's reminder carries the name, a nameless one's omits
both fields, and a guest's checkout-typed name rides too; the two send cases were
**confirmed to fail against the pre-fix code** (`null` where the name belongs),
as were 3 of the unit cases. Merchant docs `docs/site/index.html` **unchanged** —
it already describes the reminder as carrying the shopper's name, and there is no
field-selector UI documented. DECISIONS PRO-1729 (addendum to PRO-1195/PRO-1680),
LESSONS §2.21 extended (retiring a dead switch means auditing every field it
gated; "always send" is not one uniform rule — re-derive empty-vs-omit per
field). No version bump — ships with the next release cut._

Prior: 2026-08-04 (**PRO-1686 — a freemium Smaily account is now told
that the PACKAGE is the cause, instead of being told two things it is not.**
When an account moves to a package without API access, the health notice used to
say *"the Smaily API has been unreachable for over an hour — … paused until the
connection recovers"* and the connection test said *"Smaily did not accept those
credentials"*. Both false: Smaily is up, the credentials are fine, waiting
changes nothing. **Probed live on a real freemium account (2026-08-04):** every
endpoint the plugin uses (`autoresponder.php`, `contact.php` read + `list=1`,
`history.php`) answers `HTTP 403 {"code":227,"message":"A paid package is
required."}` — Smaily's documented *Paid Plan Required* code, a POSITIVE signal
nothing else produces — and answers it identically for the correct credentials, a
wrong password, a wrong username and no `Authorization` header at all, because
the package check runs BEFORE authentication (so while the package blocks, the
credentials cannot be checked at all — the message says so). A wrong subdomain
answers `404` with an empty body. **Fix:** one classifier
(`Smaily\RefusalReason`) reads a failed request and names the cause —
`plan_blocked` (code 227) / `credentials_rejected` (any other 4xx bar 429,
incl. the 404) / `unreachable` (429, 5xx, transport); `ApiException` carries
Smaily's own body code, `Client::test_connection(): bool` became
`check_connection(): string`, and both merchant surfaces phrase per cause: the
Test-connection error string and the notice keys `smaily_plan_blocked` /
`smaily_credentials_rejected` / `smaily_down`. A refusal Smaily states outright
is raised at the NEXT health check rather than after the hour's grace; only the
"might be a blip" case still waits. Nothing is stored — the cause is recomputed
every run, so a restored package clears the notice by itself with nothing
re-entered. RetryPolicy (PRO-1685) is untouched: a plan-blocked 403 is already
correctly permanent there. **Demonstrated LIVE** through the real plugin path
(`bin/walk-pro1686-plan-block.php`, credentials piped over STDIN inside wp-env):
`connection_check: plan_blocked`, the Test-connection answer, and the rendered
admin notice naming the package. Gates: `npm run ci:strict` **exit=0** (PHPCS 0
errors, PHPStan `[OK] No errors`, PHPUnit unit **725/725**, eslint/tsc clean,
vitest **270/270**); new `tests/Integration/SmailyPlanBlockedNoticeTest.php`
**OK, 4 tests** — **3 of its 4 cases fail against the pre-fix code**. Merchant
docs `docs/site/index.html` updated in BOTH languages (a package bullet in the
Smaily connection errors list, the proactive-health-notices note, and the Event
Log bullet — a failed row's reason now carries `(Smaily code 227)`). `.pot` /
`-et.po` rebuilt via `bin/build-i18n.sh` with Estonian translations for the four
new strings. DECISIONS PRO-1686. **Open: human acceptance** — restoring the plan
on the live account and re-running the walk (the plugin half is proven by the
restore test). No version bump — ships with the next release cut._

Prior: 2026-08-04 (**PRO-1743 — a wizard-configured store can COLLECT
the contact fields it ticked again.** PRO-1683/PRO-1684 taught the sync to read
the merchant's field selection in both stored shapes; two readers in the legacy
tree were left doing `array_keys( array_filter( $option ) )`, which on a
wizard-configured store (the selection is a LIST of names there) matches
nothing. Consequences: `Profile_Settings::filter_enabled_fields()` printed **no
Phone / Gender / Birthday input at all** on the WordPress profile, the
WooCommerce account form and the checkout — so the store could not collect the
very meta the sync had just been fixed to send (live whenever WooCommerce is
active and credentials are saved) — and
`Subscriber_Synchronization::order_optin_subscriber()` sent a guest who ticked
the checkout newsletter box to Smaily **without an email address** (reachable
until the wizard finishes; LegacyHookBridge strips those hooks afterwards).
**Fix:** both read `SubscriberPayloadBuilder::effective_selection_legacy_keys()`
— the SAME interpreter, re-expressed in the legacy key names those readers speak
(`user_dob`, not the contact field's `birthday`), so a third shape drift cannot
split them again. `store_url`/`user_email`/`language` are always in that answer:
the legacy settings page forced all three on, and in the new namespace they are
not a merchant choice (email + store unconditional, language via
ContactLanguageResolver). The legacy namespace calling into the new one is the
existing bridge pattern (`Cron` → `ContactLanguageResolver`/`AutomationRouter`),
not a new mechanism. **A store configured before the wizard is unchanged**,
including that an unticked box stays unticked. Gates: `npm run ci:strict`
**exit=0** (PHPCS 0 errors, PHPStan `[OK] No errors`, PHPUnit unit **714/714**,
eslint/tsc clean, vitest **270/270**); integration full suite **234 tests, 1367
assertions** with the only failure `BuildHashTest` (the gitignored
`dist/build-hash.txt` artifact was missing — green after `composer run
package:hash`), incl. the new `tests/Integration/SubscriberFieldFormsTest.php`
(**OK, 6 tests**) which renders the REAL form hooks (`show_user_profile`,
`woocommerce_edit_account_form`, `woocommerce_checkout_fields`) and drives the
REAL guest opt-in on the running store with only the Smaily transport faked —
**2 of its 6 cases fail against the pre-fix code** (no inputs printed; a POST
with no email). Not covered server-side: the checkout page's own conditional
tags (the documented harness limit), so "the input renders on a real checkout
screen" stays a manual pilot check. Merchant docs `docs/site/index.html`
**unchanged** — it already describes ticking additional fields, which is what
now happens. DECISIONS PRO-1743. Follow-up left open at the time: `Data_Handler::
get_user_data()` still read the option as a map (registered-user opt-in,
pre-wizard window only) — closed by PRO-1772, above. No version bump — ships
with the next release cut._

Prior: 2026-08-04 (**PRO-1769 — the contact import stopped after its
first 100 contacts and reported success; it now walks the whole user table.**
`BackfillJob::fetch_users_after()` asked `get_users()` for the FIRST batch every
tick and pruned `ID > cursor` in PHP, so tick 2 re-read page one, filtered it
empty, and the empty page (the walk's "no users left" signal) marked the job
`completed`. **Reproduced on the dev store first**, through the real REST
`/backfill/start` + real Action Scheduler ticks with the Smaily transport faked:
151 users / 150 opted in → 99 contacts POSTed, row `completed`,
`/backfill/status` = `{"status":"completed","percent":66,"synced":99,
"audience_estimate":150}`. **Why upgraded stores looked fine:** a store whose
user table fits in one batch (most of them — and every test we had, the
integration walk used `process_batch( 200 )` on ~10 users) is correct, because
its first page is also its last; on a bigger store the loss is silent — the
panel says completed, the first 100 contacts do arrive, and later signups arrive
via the live hooks. It never healed itself either: the daily refresh restarts at
cursor NULL and re-walks the same page. **Fix:** page in SQL like the rec-engine
backfills (`SELECT ID FROM wp_users WHERE ID > %d ORDER BY ID ASC LIMIT %d`, the
`CustomerBackfillJob::fetch_ids_after()` template) and hydrate that id page via
`get_users( include )`; cursor / walked count / last-page test all read the id
page. Audience semantics unchanged (PRO-1742 switch + F3-48 presets via
`ContactAudience`, PRO-1715's empty-audience fast path). **Re-demonstrated on the
dev store:** 150/150 opt-ins POSTed (`pro1769_001..150`), `processed 151/151`,
`percent 100`, 2 ticks; a single-page store (6 users) still finishes in one tick
with `6/6` walked, `5` synced. Gates: `npm run ci:strict` **exit=0** (PHPCS 0
errors, PHPStan `[OK] No errors`, PHPUnit unit **711/711**, eslint/tsc clean,
vitest **270/270**); integration **228 tests, 1329 assertions**, incl. the new
`ContactBackfillAudienceTest::test_a_store_with_several_pages_of_users_syncs_every_audience_member`
(fails on the pre-fix code) — the one failure in the full-suite run
(`BackwardCompatTest::test_legacy_subscriber_sync_is_stripped_after_wizard_finish`)
is **pre-existing suite-order noise**: it fails identically on the unmodified
tree and passes when run alone. Merchant docs `docs/site/index.html`
**unchanged** — it never described the paging, so nothing there became false.
DECISIONS PRO-1769. No version bump — ships with the next release cut._

Prior: 2026-08-04 (**PRO-1717 / PRO-1718 / PRO-1720 — three approved
wizard trims (Jane's PRO-1645 review, approved by Erkki).** UI only, no PHP
touched. **PRO-1717:** step 3 no longer pitches the Campaign Intelligence
automations to a store that hasn't connected Campaign Intelligence —
`EngineAutomationsSection` renders nothing when the engine is not connected in
the wizard, because the very next step IS the Campaign Intelligence overview
plus connection form. A connected store's section is unchanged; **Settings keeps
its upsell** (no "next step" there — its CTA is the pointer to the tab).
**PRO-1718:** the "Open Smaily dashboard →" link (ET *"Ava oma Smaily konto →"*,
PRO-1746's wording, unchanged) moved from the last step to **step 1**, where the
merchant is told to go create the API user; it is **removed from the last step**
and renders once a subdomain is known, since that subdomain IS the account
address. The overview's "Open dashboards" card had only the Campaign
Intelligence button left, so it now appears only when that dashboard exists.
**PRO-1720:** the Event Log advisory paragraph is gone from the last step — a
failing event raises its own admin notice linking to the log, so nothing there
needs watching by hand. `.pot`/`-et.po` rebuilt via `bin/build-i18n.sh` (the two
Event Log msgids dropped, the moved link's Estonian translation preserved).
Gates: `npm run ci:strict` **exit=0** (PHPCS 0 errors, PHPStan `[OK] No errors`,
PHPUnit unit **710/710**, eslint/tsc clean, vitest **270/270** — 6 new/rewritten
component tests covering each surface both ways); admin bundle rebuilds clean.
**Integration NOT run** — no PHP changed. Merchant docs `docs/site/index.html`
**unchanged**: it describes neither step 3's Campaign Intelligence section, nor
the last step's dashboard link, nor the Event Log advisory, so nothing there
became false. DECISIONS PRO-1717/1718/1720. No version bump — ships with the
next release cut._

Prior: 2026-08-04 (**PRO-1715 — a contact import with nothing to sync
finishes on its own instead of spinning.** On a store where nobody is in the
sync audience (fresh install with only the administrator, consent mode with no
opt-ins, or the PRO-1742 "Sync contacts to Smaily" switch off), **Start import**
left the progress panel loading until the merchant cancelled by hand — Jane's
PRO-1645 point 1. **Reproduced on the running dev store first**: the job is fine
(it completes as soon as a batch runs), but the only exit from `running` was an
Action Scheduler tick, and on a quiet store that tick is minutes away (five were
queued unprocessed) with nothing to show meanwhile. **Fixed by deciding it up
front**: `BackfillJob::start()` asks `has_empty_audience()` (the existing
`ContactAudience::count_audience()`, the same definition the walk filters on)
and closes the row as `completed` immediately — `processed_count = total_count`
(with an empty audience every user would have been skipped anyway),
`synced_count = 0` — and leaves the freshness markers alone; the REST
`/backfill/start` and the daily refresh schedule the first tick **only while the
row is still running**, so nothing reopens a finished job. The admin panel stops
assuming a start means "running" (it adopts the response status and pulls the
real payload when terminal) and Step 2 names the outcome: *"Nothing to import —
no contacts match your synchronization settings."* (ET *"Pole midagi importida —
…"*, `.pot`/`-et.po` rebuilt via `bin/build-i18n.sh`). **A store with contacts is
untouched** — verified live on the same store: with one opted-in user the route
still answers `running` with one tick scheduled. Gates: `npm run ci:strict`
**exit=0** (PHPCS 0 errors, PHPStan `[OK] No errors`, PHPUnit unit **710/710**,
eslint/tsc clean, vitest **264/264**); integration **OK (227 tests, 1318
assertions)**, incl. the new
`ContactBackfillAudienceTest::test_starting_with_an_empty_audience_finishes_the_run_without_a_tick`
(fails on the pre-fix code). Merchant docs `docs/site/index.html`: the import
status table gains the new outcome line in BOTH languages — **needs an ET
proofread + re-publish over FTPS by the orchestrator**. DECISIONS PRO-1715. No
version bump — ships with the next release cut._

Prior: 2026-08-04 (**PRO-1716 — the "Force opt-in on automation
triggers" setting is retired; automation triggers behave uniformly.** The
advanced Step-2 toggle (F3-48.4, visible only under the legitimate-interest
preset, default OFF) let a store send `force_opt_in=true`, so a welcome /
first-order / abandoned-cart trigger would override an unsubscribe the contact
had made in Smaily. Jane's PRO-1645 review asked for it to go on the PRO-1678
ground rule — a trigger may enrol someone Smaily has never seen, but never
overrides an opt-out. **The surviving behaviour is the default state's**, so a
store that never touched the toggle sees NO change; **the one behaviour change
is for a store that had it ON** — its triggers stop re-subscribing
unsubscribed contacts, which is the point of the work. Removed: the
`ContactSyncMode::automation_force_opt_in()` policy + its option constant
(`AutomationRouter` now passes `false` outright), the `SettingsEndpoint` write,
the `EnvDetector` boot field, and the Step 2 `Toggle` with its two strings
(`.pot`/`-et.po` rebuilt via `bin/build-i18n.sh`). The stored option is left in
place as a harmless orphan — no migration, and `uninstall.php` already sweeps
every `smly_plus_*` row by prefix. The REST route stays tolerant: a cached
pre-PRO-1716 admin bundle still posting `automationForceOptIn` saves fine
(unknown keys are simply not read) and never rewrites the option.
`Client::trigger_automation()`'s default flipped `true` → `false` to match its
two callers. Gates: `npm run ci:strict` **exit=0** (PHPCS 0 errors, PHPStan
`[OK] No errors`, PHPUnit unit **708/708**, eslint/tsc clean, vitest
**262/262**); integration **226 tests, 1305 assertions**, the only failure a
missing `dist/build-hash.txt` build artifact (regenerated with `composer run
package:hash` → `BuildHashTest` green). Merchant docs `docs/site/index.html`
needed NO change — it never documented the setting. DECISIONS PRO-1716;
`docs/CONTACT_SYNC_MODES.md` + the Shopify parity doc amended. No version bump
— ships with the next release cut._

Prior: 2026-08-04 (**PRO-1746 — the wizard and Settings speak Jane's
approved copy, in both languages.** A strings-only pass over the admin UI
against the approved "Copy and translations" document: the menu item is
**Initial setup** (ET *Algseadistus*), **Subscribers → Contacts** everywhere it
names an audience (step rail, Settings tab, Step 6 summary, the ET *tellijad →
kontaktid* canon), **Field mapping + backfill → Synchronization settings**, the
platform-neutral **Automated letters** for step 3 (ET *Automaatikad* — no
"WooCommerce'i" prefix), **Integrations → Forms and RSS feed** (rail
"Subscription forms and RSS", ET *Vormid ja RSS*) and **Done → Overview**, plus
per-step clarity rewrites: the API-credential instructions now say where in
Smaily to create the API user (with a docs link), the sync-mode descriptions are
written in contact/consent language, the abandoned-cart trigger states the
15-minute check, the transactional section emphasises the separate account
(support@smaily.com to get one), the CI step points at the connection URL, and
the "Initial backfill / Start backfill" pair became "Initial contact import /
Start import". Estonian is carried in `languages/smaily-connect-et.po` (97
msgstr set or updated, incl. the previously untranslated PRO-1504 transactional
strings); `bin/build-i18n.sh` rebuilt the `.pot`, `.mo` and the admin-bundle
JSON catalog. **Deliberately NOT touched** (owned elsewhere, landed change
wins): the welcome-trigger description (PRO-1682 — the doc still quotes the
pre-PRO-1682 wording), the Campaign Intelligence section's existence (PRO-1717
copy-edited only, not removed) and Step 6's Event Log paragraph (PRO-1720).
**No behaviour change** — labels, descriptions and translations only; no logic,
option keys or REST fields moved. Merchant docs `docs/site/index.html` follows
in BOTH languages (step/tab names, the Initial setup menu item, Start import).
Gates: `npm run ci:strict` **exit=0** (PHPCS 0 errors, PHPStan `[OK] No
errors`, PHPUnit unit **708/708**, eslint/tsc clean, vitest **261/261**);
integration suite not re-run — the only PHP touched is the two menu-label
strings in `admin/wizard.php`. Verified on the running store: the built ET
catalog resolves all six step titles + the Settings heading, and the rebuilt
`.mo` resolves the menu item to *Algseadistus*. **Estonian proofread gate
PASSED (Erkki accepted the copy as-is, 2026-08-04)** and the merchant docs
site was **published over FTPS the same day** (live at
`https://smaily.com/connect-woo/`, verified carrying the day's changes —
marker field names + new terminology; FTPS credentials now live durably at
`~/.local/state/smaily-connect/ftp-smaily-connect-woo`, mode 600, so the
`/tmp` hand-off is only a fallback). No version bump — the plugin-side
strings ship with the next release cut._

Prior: 2026-08-04 (**PRO-1742 — switching "Sync contacts to Smaily"
off actually stops the sync.** The wizard/Settings switch has always been
stored as `smaily_connect_subscriber_sync_enabled`, but the live sync gated on
`smly_plus_subscriber_sync_enabled` — a key **no version of this plugin has
ever written** (checked across the whole git history). Both default to on, so
nothing looked wrong day to day; a merchant who switched contact sync off kept
sending. **Reproduced first on the running store**: the switch saved off
through the real REST settings route, then a new account + opt-in + profile
edit still POSTed two contact rows, and the contact backfill POSTed too.
**Fixed by making the legacy key canonical** — it is the one every version has
written, so an upgraded store's stored choice is honoured with no migration —
**read everywhere through one accessor**, `ContactSyncMode::sync_enabled()`:
the four live `HookHandler` gates, `ContactAudience`, and the wizard's
hydration; `SettingsEndpoint`'s constant is now defined AS
`ContactSyncMode::OPTION_SYNC_ENABLED`, so the key has one spelling in the
plugin, and the dead `smly_plus_` constant is gone. **The backfill honours it
via `ContactAudience`** (switched off ⇒ empty audience whatever the mode says,
so the mass walk sends nothing and the "about N will be synced" estimate says
0) — which is also what the legacy daily cron did with this same option.
**A second layer surfaced while fixing it:** `update_option( $key, false )` on
a never-saved option concludes "nothing changed" and writes NOTHING, so a
merchant switching the sync off during the initial wizard lost the answer
entirely against a default of ON; the save route now stores `'1'`/`''`, the
legacy on-disk shape. **Automations stay decoupled** (welcome / first-order /
abandoned cart keep their own toggles) — exactly what the merchant docs
already promise, so `docs/site/index.html` needed no change. **The
demonstration** (`tests/Integration/ContactSyncToggleTest.php`) drives the REAL
settings route, the REAL account hooks and the REAL backfill on the running
store with only the Smaily transport faked, both ways, plus a legacy fixture
written by `Support\LegacySettingsPage`; 3 of its 5 cases fail against the
pre-fix code. Gates: `npm run ci:strict` **exit=0** (PHPCS 0 errors, PHPStan
`[OK] No errors`, PHPUnit unit **708/708**, eslint/tsc clean, vitest
**261/261**); `sg docker -c "composer run test:integration"` **OK (222 tests,
1294 assertions)** with 1 pre-existing skip, dev sandbox tenant "Smaily Connect
test" restored post-run. Human acceptance still open: a merchant-visible pass
on a real store (switch off, change a customer, confirm nothing arrives in
Smaily). No version bump — ships with the next release cut._

Prior: 2026-08-04 (**PRO-1682 — only a shopper's account triggers
the welcome automation.** The trigger fired on ANY `user_register`: a staff
account added in wp-admin, an account a membership/forum plugin created —
all of them became opted-in marketing contacts, with no customer
relationship for a legitimate-interest basis to rest on, and enrolment
can't be undone once a trigger fires. **The welcome now fires from
`woocommerce_created_customer` only** — WooCommerce's own "a shopper got an
account" signal, which every shopper flow raises (classic checkout, block
checkout, My Account registration, the order-confirmation create-account
block all go through `wc_create_new_customer()`), and which wp-admin's Add
New User and a plain `wp_insert_user()` never raise. **The signal is the
FLOW, not the role:** a role allowlist was rejected — `customer`-only drops
a store's wholesale/VIP roles and widening it to `subscriber` re-admits the
very accounts this is about — and because `woocommerce_new_customer_data`
lets a plugin swap the role while still firing the hook, custom shopper
roles keep working precisely because no role is ever consulted. Both hooks
fire in one request for a WooCommerce-created account; the existing
per-request dedupe collapses them to exactly one enrolment. Contact sync is
UNCHANGED (still `ContactAudience`'s mode-aware decision, F3-48), and
F3-20's rec-engine A-filter is deliberately untouched — that decision is
about training-data noise, not marketing lists. Documented escape hatch
`smaily_connect_welcome_eligible` ( $eligible, $user_id, $source ) widens or
narrows it per store. Known limit, stated not engineered around: a plugin
that creates accounts THROUGH `wc_create_new_customer()` is
indistinguishable from a shopper and still triggers. **The demonstration**
(`tests/Integration/WelcomeTriggerAudienceTest.php`) creates REAL users
through the REAL paths on the running store — `wc_create_new_customer()`
plain, with checkout's argument shape, and with a custom `wholesale` role
swapped in; `wp_insert_user()` as `administrator`/`editor`; `wp_insert_user()`
with the default role — and asserts which reach the Smaily transport on the
welcome workflow, with only the transport faked. Confirmed to pin the change
by restoring the `user_register` default to eligible (2/6 integration + 2
unit fail). Wizard trigger description + merchant docs `docs/site/index.html`
corrected in BOTH languages (the Welcome bullet said "a new customer opts
in"). Gates: `npm run ci:strict` **exit=0** (PHPCS 0 errors, PHPStan `[OK] No
errors`, PHPUnit unit **705/705**, eslint/tsc clean, vitest **261/261**);
`sg docker -c "composer run test:integration"` **OK (217 tests, 1275
assertions)** with 1 pre-existing skip, dev sandbox tenant "Smaily Connect
test" restored post-run. Human acceptance still open: a non-shopper account
type demonstrated on a real running store. No version bump — ships with the
next release cut._

Prior: 2026-08-04 (**PRO-1684 — a store upgraded from an older
Connect version syncs the fields it always did, and the wizard shows them.**
The legacy settings page stored the merchant's selection as a MAP
(`Options::SUBSCRIBER_SYNC_DEFAULT_FIELDS` keys → bool, written by
`Sanitizer::sanitize_subscriber_sync_fields()` — deleted with the legacy
view layer at F3-45, 9a02618); `SubscriberPayloadBuilder` reads a LIST of
enabled names, so on an upgraded store the map's `'1'`/`''` values matched
nothing and every optional field silently vanished — while the wizard showed
the OPPOSITE, because that map reaches the browser as a JS object whose
missing `.length` made `hydrate.ts` fall back to "all ten boxes ticked".
**Fixed read-side, like PRO-1683** (no write-migration, so it heals however
the plugin was updated and the original stored value is never destroyed):
`SubscriberPayloadBuilder::interpret_selection()` understands both shapes,
and `effective_selection()` is now the single source for BOTH readers — the
payload builders AND `EnvDetector::saved_settings()` — so a tick the merchant
sees always means the field is being sent. **The map's VALUES are honoured**
(a legacy `false` is a real "don't send this", the same answer the legacy
sync gave); the legacy→current key map is documented in DECISIONS —
`user_dob`→`birthday` is the one real rename, and `store_url`/`user_email`/
`language` map to nothing because they were never optional (§1 / F3-47).
**An unreadable selection is admitted, not guessed**: neither shape ⇒ the
documented default (every cross-channel field on, NOT the bare minimum) plus
a dismissible `notice-warning` telling the merchant to re-save
(`NotificationManager::SYNC_FIELDS_ADVISORY_KEY`, the F3-50 advisory
pattern); a never-saved option is a fresh install and is never nagged.
`hydrate.ts` now treats an empty list as an answer (`Array.isArray`, not
`.length > 0`) — the legacy default of nothing ticked IS an empty selection.
Nothing on the wire changed (field names and value forms untouched, PRO-1678
ground rule; a field with no source value is still OMITTED, never empty).
**The demonstration** (`tests/Integration/SubscriberSyncFieldSelectionTest
.php`, six new cases) seeds the option through the REAL legacy writer —
`Support\LegacySettingsPage`, its method body copied verbatim from
`9a02618^` and verified to return arrays identical to the historical class
over every shape a merchant could post — then drives the real sync pipeline
and the real wizard hydration with only the Smaily transport faked; plus a
new `admin/src/state/hydrate.test.ts` for the browser half. Confirmed to pin
the change by disabling the legacy branch (4/11 integration fail) and by
restoring the `.length` check (2/3 vitest fail). Merchant docs
`docs/site/index.html` updated in BOTH languages (Settings → Subscribers →
Fields to sync: upgrades keep the old selection; the notice when it can't be
read). Gates: `npm run ci:strict` **exit=0** (PHPCS 0 errors, PHPStan `[OK]
No errors`, PHPUnit unit **702/702**, eslint/tsc clean, vitest **261/261**);
`sg docker -c "composer run test:integration"` **OK (211 tests, 1251
assertions)** with 1 pre-existing skip, dev sandbox tenant "Smaily Connect
test" restored post-run. Human acceptance still open: confirming the
interpretation against a genuine production store's stored option value. No
version bump — ships with the next release cut._

Prior: 2026-08-04 (**PRO-1683 — ticking Phone and Gender in the
setup wizard now actually syncs them.** The wizard saved the merchant's
selection under `phone` / `gender` while the sync has always read
`user_phone` / `user_gender` (spec/FIELD_MAPPING.md §2), so
`SubscriberPayloadBuilder`'s supported-fields intersection dropped both
before a payload was ever built — no error, no notice, the checkbox simply
did nothing, in every contact sync mode and on both the live and backfill
paths. **Fixed on the WIZARD side** (`DEFAULT_SYNC_FIELDS` +
`Step2Subscribers` labels now use the canonical names): the names the sync
expects are the field-naming standard AND what merchants' existing Smaily
segments and templates reference, so renaming them on the wire is a
one-way door (the PRO-1678 sweep ground rule). **The upgrade path is a
read-side alias, not a migration** (`SubscriberPayloadBuilder::
canonical_fields()`, `phone`→`user_phone`, `gender`→`user_gender`): a
store that saved its selection pre-fix keeps sending the same fields
without re-saving, and it heals however the plugin was updated instead of
depending on an upgrade hook a ZIP install may never fire. `EnvDetector::
saved_settings()` canonicalises the same way so the checkbox shows ticked
— otherwise the merchant could never turn the field back OFF. Only string
VALUES are aliased and keys are preserved, so the legacy associative
option shape passes through byte-identical (PRO-1684 is untouched, neither
fixed nor worsened). Also dropped the per-instance memo of the selection —
a handler registered at `init` outlives a settings save, and it was making
one test pass for the wrong reason. Nothing on the wire changed: values
still ship as `user_phone` and the legacy `Female`/`Male` gender enum
(which stored value maps to which string was wrong until CON-309, #322), and
a field with no source value is still OMITTED (absent preserves what
Smaily holds, empty would wipe it). **The demonstration**
(`tests/Integration/SubscriberSyncFieldSelectionTest.php`) drives the real
`POST /settings` save route + the real pipelines (live contact sync and
`BackfillJob`) with only the transport faked, and READS the wizard's
checkbox list from `admin/src/state/types.ts` rather than copying it — a
copy would keep passing while the shipped wizard saved discarded names.
`SubscriberPayloadBuilderTest` adds the same cross-file pin to the unit
gate. Confirmed to pin the change by reverting each half (wizard half 3/5
fail, upgrade half 1/5). Merchant docs unchanged — `docs/site/index.html`
never claimed these fields were unavailable; its "tick any additional
fields (name, phone…)" line simply becomes true. Gates: `npm run
ci:strict` **exit=0** (PHPCS 0 errors, PHPStan `[OK] No errors`, PHPUnit
unit **688/688**, eslint/tsc clean, vitest **258/258**); `sg docker -c
"composer run test:integration"` **OK (205 tests, 1221 assertions)** with
1 pre-existing skip, dev sandbox tenant "Smaily Connect test" restored
post-run. No version bump — ships with the next release cut._

Prior: 2026-08-04 (**PRO-1681 — every automation trigger now marks
the contact it enrols.** A contact Smaily holds only because a store
automation enrolled them was indistinguishable from someone who subscribed
themselves: of the three store-run triggers only abandoned cart sent anything
(`is_abandoned_cart` — a legacy TEMPLATE flag, not a record that the
automation ran), welcome and first order sent nothing, so a merchant could
neither target nor exclude the automation-touched group in a Smaily segment.
**Decided by Erkki (2026-08-04) and built exactly so:** each trigger writes
its OWN contact field carrying WHEN that automation last ran —
`welcome_automation_at`, `first_order_automation_at`,
`abandoned_cart_automation_at` — value `Y-m-d H:i:s` in **UTC**, from the one
place that decides it, new `Smaily\AutomationMarker`. Format chosen to match
the only other date+time already on the Smaily contact wire
(`first_registered`, raw `user_registered`) and because it sorts
lexicographically, which is what lets a Smaily segment compare it to a date —
deliberately NOT the rec-engine's `IsoDate` Z-form (a different wire, F3-21).
**Written on EVERY run, last-writer-wins** — the semantics are "this
automation ran, most recently at T", NOT entry origin; an already-subscribed
contact gets it too (accepted, the issue's entry-origin wording was waived).
Stamped when the trigger FIRES (payloads build at enqueue), so a retry
resends the moment the store event happened. **Nothing existing changed:**
`is_abandoned_cart` keeps its exact name/meaning and the marker rides
alongside it in the same payload; the `product_<field>_1..10` matrix is
untouched; a trigger writes only its own field and an automation that didn't
fire sends nothing at all (absent preserves whatever Smaily holds, `''` would
wipe — F3-47 rule 2). A plain `contact.sync` carries no marker. The
transactional triggers deliberately have none (a receipt, not an enrolment).
**The demonstration** (`tests/Integration/AutomationMarkerPipelineTest.php`)
drives the three REAL pipelines on the running store — `user_register` →
welcome, `woocommerce_store_api_checkout_order_processed` → first order, cart
tracker → sweep → `CartFlusher` → abandoned cart — with only the Smaily
transport faked, asserting each marker's exact name and UTC format ON THE
WIRE, that `is_abandoned_cart` + the product matrix are unchanged, and that
the contact syncs in the same flush carry NO marker. Confirmed to pin the
change by reverting the three call sites (3/3 fail). `AutomationMarkerTest`
asserts the three names literally, so a rename is a failing test rather than
a merchant's silently broken segment. Merchant docs `docs/site/index.html`
updated in BOTH languages (the field names + "last run, UTC" semantics under
Settings → Automations → store-run triggers). Gates: `npm run ci:strict`
**exit=0** (PHPCS 0 errors, PHPStan `[OK] No errors`, PHPUnit unit
**686/686**, eslint/tsc clean, vitest **258/258**); `sg docker -c "composer
run test:integration"` **OK (200 tests, 1189 assertions)** with 1 pre-existing
skip, dev sandbox tenant "Smaily Connect test" restored post-run. Human
acceptance still open: building an actual segment on these fields in a real
Smaily account. No version bump — ships with the next release cut._

Prior: 2026-08-04 (**PRO-1685 — a Smaily refusal that can never
succeed now stops being retried, and the merchant is told.** `Flusher` /
`CartFlusher` caught EVERY `ApiException` as transient and called
`record_attempt()` on a counter nobody read, so a permanent refusal (401
revoked credentials, 403, 404 deleted workflow, 422 rejected address) was
re-POSTed every 60s forever: the queue grew for as long as the condition
lasted, the oldest-first drain kept handing those rows the batch slots ahead
of fresher work, and since the "N sync events failed" notice counts only
`status = 'failed'`, the merchant was never told. **The policy was already
written** — `ApiException`/`Client` docblocks ("4xx no-retry, 429 honour
Retry-After, 5xx exponential backoff"), `EventQueue::record_attempt()` ("when
attempts reaches the policy ceiling the caller flips the row to
STATUS_FAILED"), spec `PLUGIN.md` §8 ("max 5 attempts") — and simply never
applied on the Smaily side (the rec-engine side has applied its half since
F3-18). **New `Smaily\RetryPolicy`** is the one place that decides: 4xx bar
429 → `mark_failed` at once (`permanent_http_<code>: …`); everything else
(5xx, 429, transport error) → retried on the rec queue's ladder (1m, 5m, 15m,
1h, 6h) or for exactly the `Retry-After` Smaily sent (capped 6h), to 5
attempts, then `mark_failed` (`retry_limit_exceeded after 5 attempts: …`).
`Client::request()` now parses `Retry-After` onto the exception (delta-seconds
only); migration **010** adds `next_retry_at` + `idx_status_retry` to
`smly_plus_event_queue`, mirroring the rec queue (NULL = due now, so existing
rows are unaffected). **Deliberately marketing rows only:**
`TransactionalFlusher` keeps its PRO-1519 time ceiling and passes no backoff
(a pending transactional row suppresses the customer's native WC email while
it waits), which is why the backoff argument defaults to 0. **Bias on
purpose:** anything not recognisably a permanent refusal — including a
transport error with no status — counts as temporary; mis-classifying
recoverable work as permanent is the worse mistake, and either way the Event
Log recovery path bounds it (`reset_failed()` now clears status + attempts +
the retry park for ANY row in this queue; `QueueJanitor` prunes a failed row
only after 90 days, `pending` never). **The demonstration**
(`tests/Integration/SmailyRetryPolicyTest.php`) drives the real queue + the
real flush hook with only the transport faked: a 401 fails once and is never
re-POSTed; the failed row reaches the health check's `failed_events` notice; a
500 is parked ~60s and the immediate next tick skips it, the following failure
waits 300s; a 429 waits the 900s it was asked to; a row behind a doomed one
still sends; a ceiling row reads `retry_limit_exceeded` through the Event Log
REST route; Retry revives it to `pending`/attempts 0/no park and it then
sends. Confirmed to pin the fix by reverting both halves (7/7 fail). Merchant
docs `docs/site/index.html` updated in BOTH languages (the new `Last error`
values + "retried a few times with growing gaps, not every minute forever";
the stale "a Smaily contact send can't be replayed" line corrected — it can,
the payload is stored). Gates: `npm run ci:strict` **exit=0** (PHPCS 0 errors,
PHPStan `[OK] No errors`, PHPUnit unit **683/683**, eslint/tsc clean, vitest
**258/258**); `sg docker -c "composer run test:integration"` **OK (197 tests,
1166 assertions)** with 1 pre-existing skip, dev sandbox tenant "Smaily Connect
test" restored post-run. No version bump — ships with the next release cut._

Prior: 2026-08-04 (**PRO-1680 — an abandoned-cart reminder now always
carries the cart's products.** `CartPayloadBuilder` read the
`product_<field>_1..10` slots out of the merchant field-selection option
(`smaily_connect_abandoned_cart_fields`) whose `product_*` keys ALL default to
false and which **no UI writes** — so on a fresh install the reminder went out
with an empty product matrix (an abandoned-cart email with no cart in it); only
a store carrying a value forward from a version that had the selector sent
anything. **Owner decision (Erkki, recorded in the issue):** product details are
always sent, no merchant-facing choice — `product_fields()` now fills every
`PRODUCT_KEYS` entry unconditionally and never reads the selection, so a stored
selection from an older version is ignored rather than migrated. Adding a
selector UI was explicitly rejected. The address fields (`store`, `language`,
`first_name`, `last_name`) still read the option — untouched. This aligns the
cart builder with `TransactionalPayloadBuilder`, which already sent its whole
matrix unconditionally. **What did NOT change, deliberately:** the wire still
carries all 10 slots with the unused ones as `''`. That is load-bearing — the
Smaily contact keeps whatever the last send wrote, so overwriting every slot is
what CLEARS the previous cart's details; "don't render empty rows" is the Smaily
template's job, not the wire's (template design is out of scope per the issue,
as are the delay setting and a selector UI). **The "running store"
demonstration** is `tests/Integration/CartPipelineTest.php`, now running on
FRESH-INSTALL defaults (it used to seed the fields option with
`product_name`/`product_quantity` enabled, which is exactly what masked the
defect): the existing E2E case asserts every product detail reaches the mocked
Smaily transport, plus two new cases — 11 products flag `over_10_products` on
the wire with slots capped at 10, and the same shopper abandoning a SECOND
different cart gets a reminder whose slots 2..10 are all overwritten empty with
the earlier cart's products appearing nowhere. The suite was confirmed to
actually pin the fix by reverting it (3 failures). Merchant docs unchanged —
`docs/site/index.html` never described a product-details choice. Gates:
`npm run ci:strict` **exit=0** (PHPCS 0 errors, PHPStan `[OK] No errors`,
PHPUnit unit **659/659**, eslint/tsc clean, vitest **258/258**);
`sg docker -c "composer run test:integration"` **OK (190 tests, 1111
assertions)** with 1 pre-existing skip, dev sandbox tenant "Smaily Connect test"
restored post-run. No version bump — ships with the next release cut._

Prior: 2026-08-04 (**PRO-1679 — the first-order automation now also
fires on the BLOCK checkout.** The trigger hung off
`woocommerce_checkout_order_processed` alone, so on a block/Store-API checkout
store — the WooCommerce default — it never fired for anyone; attribution
capture (F3-46) and order-confirmation (PRO-1518) had already been carried
across to `woocommerce_store_api_checkout_order_processed`, first-order was
missed. **Fix:** the first-order enqueue moved out of
`HookHandler::on_checkout_order_processed()` into a shared private
`maybe_enqueue_first_order( \WC_Order )` that BOTH callbacks call;
`on_block_checkout_order_processed()` now stamps attribution AND enqueues the
automation. **Contact sync is deliberately NOT repeated on the block path** —
block checkout syncs the contact from `on_checkout_block_optin`
(`woocommerce_store_api_checkout_update_order_from_request`), the only place
the Store-API opt-in flag is readable. **Double-fire guard:** both hooks fire
in the SAME request, so the existing per-request `maybe_enqueue()` dedupe on
`automation.first_order:{order_id}` caps a store where both run at one row
(pinned by a unit case AND an integration case). No gating change — the wizard
gate, the `smly_plus_first_order_enabled` toggle, the `is_first_order()`
(registered-customer-only) rule and the workflow mapping are evaluated exactly
as on the classic path: guests still never trigger, a second order still never
triggers, and a disabled/unmapped automation still sends nothing with no
shopper-visible error. Out of scope per the issue and untouched: guests ever
receiving first-order, miscounted first orders, consent logic (automation
triggers run on legitimate-interest basis). **The "running store"
demonstration** is the new integration suite
`tests/Integration/FirstOrderAutomationPipelineTest.php` (7 cases): it fires
the REAL Store-API hook with WC's own 1-arg tuple (`$order`) — the exact shape
`StoreApi\Routes\V1\Checkout::process_order_and_payment()` fires, verified
against the WooCommerce source installed in wp-env, not from memory — plus the
real 3-arg classic hook, against real WP + WC + HPOS orders, and drains the
real queue/`Flusher` into a mocked Smaily transport asserting the mapped
workflow id and the order fields on the wire. The tests were confirmed to
actually pin the fix by temporarily reverting it (2 failures, both on the block
path). Merchant docs unchanged — `docs/site/index.html` describes First order
generically ("a customer's first order"), never checkout-type-scoped, so
nothing there became false. Gates: `npm run ci:strict` **exit=0** (PHPCS 0
errors, PHPStan `[OK] No errors`, PHPUnit unit **658/658**, eslint/tsc clean,
vitest **258/258**); `sg docker -c "composer run test:integration"` **OK (188
tests, 950 assertions)** with 1 pre-existing skip, dev sandbox tenant "Smaily
Connect test" restored post-run. No version bump — ships with the next release
cut.

Prior: 2026-08-04 (**Contract re-synced byte-identical to engine
`547ad4d6` (md5 `3cebdcae…`) — v1.6.0 → v1.8.0, CC-8 pass.** The daily
`Contract staleness` workflow went red ~2026-08-01; three engine doc commits
had landed since our last sync (`21d5c0c`): `42b5386` (§2 URL example errata),
`6d7bb22` + `547ad4d` (v1.8.0 return signals). **Everything that changed, and
the follow-through call on each:**
  1. **v1.7.0 — §3 new OPTIONAL catalog field `currency`** (ISO 4217, loose
     3-uppercase-letter check, engine default `EUR`, mirrors `orders.currency`).
     We do NOT send it (`CatalogPayloadBuilder` has no currency field;
     `OrderPayloadBuilder` sends the order-level one). Additive optional field →
     no plugin change in this pass; **flagged as a follow-up** because a
     non-EUR store's catalog rows silently land as `EUR`.
  2. **v1.7.0 — §6 `smaily_rec_id` / `smaily_ctx` are now DEPRECATED,
     accept-and-ignore** (engine migrations `0080`/`0081` drop the columns; the
     4th-priority browse-attribution fallback they fed is deleted). The wire
     still accepts both without error, and our beacon client never sends them
     (F3-49 data-minimization) — `BeaconEndpoint::EVENT_FIELDS` merely
     whitelists them if a client supplies them. **Nothing breaks, so no code
     change now**; dropping the two keys from `EVENT_FIELDS` is a follow-up
     (it also retires the residual PRO-1486 spoofing surface at zero cost —
     the engine no longer reads either field).
  3. **v1.7.0 errata — §5 attribution ladder + `session_id`.** The matching
     steps now document the real 3-mechanism ladder (rec_id → visitor_token →
     email-click within a 30-day, tenant-overridable window) instead of the
     removed `session_id`/`browse_events` step, and `session_id` is described as
     accept-and-ignore (still stored on the order, no longer read by the
     matcher). `OrderPayloadBuilder` keeps sending it — the contract explicitly
     keeps accepting it "so senders don't need a plugin update". No change.
  4. **v1.7.0 errata — §2 URL-parameters example** (`utm_campaign` dropped,
     the real `utm_medium=email` added, `smaily_rec` placeholder → a
     format-valid UUID) and the matching §5/§6 example values. Doc examples
     only; `LandingCapture` reads none of the utm_* params it changed.
  5. **v1.8.0 — §5 return signals** (PRO-1633 territory): `items[].returned_at`
     documented as official (accepted since the first release, never sent by
     anyone), plus two NEW optional line fields `return_reason_standardised`
     (7-value vocabulary, never-reject — an unknown value stores as `other`,
     senders must NOT validate against a closed copy) and `return_reason_raw`
     (≤500 chars, diagnostic-only, merchant/system note — never buyer free
     text). Engine-side behavior change with no wire change: a `status:
     "refunded"` order has every line stamped returned at its own `ordered_at`,
     so full refunds need nothing from us; partial refunds (which don't change
     the WC order status at all) would need per-line `returned_at`. ⚠️ Sender
     obligation to carry into PRO-1633: items are fully REPLACED on re-ingest,
     so a later sync that omits these fields ERASES the return. **Deliberately
     not implemented in this pass** — additive optional fields, PRO-1633 owns
     the sending side.
**Mock follow-through: none required, and that is not a shortcut.** The mock
(`tests/Integration/Fixtures/mock-rec-engine/router.php`) validates the
wrapper key + the specific required fields per endpoint; it does not enforce a
closed field whitelist, and it stores each order/product verbatim
(`last_orders_payload`, `last_catalog_tags`), so the three new optional fields
pass through today exactly as the live engine takes them. Nothing this sync
changed the shape of anything we already send or receive, so **no live-walk is
required** either. **Verified follow-through the hard way**: grepped the
plugin for every renamed/deprecated field (`session_id`, `smaily_rec_id`,
`smaily_ctx`, `currency`, `utm_*`) rather than assuming — that check is what
surfaced the follow-up items above. One genuine divergence found and RECORDED
(not fixed — pre-existing, out of this pass's scope) in
`docs/audits/MOCK_DIVERGENCE_AUDIT.md` §3: the live orders route validates
`smaily_rec_id` as `z.string().uuid()` per-order (D6), while the contract types
it as a plain string, the mock never inspects it, and
`LandingCapture::is_rec_id()` accepts any bounded token — so a visitor
arriving with a junk `?smaily_rec=` value gets it cookied onto their order and
that ONE order is D6-rejected permanently. Gates: `bash
bin/check-contract-staleness.sh` **green** (`OK: … byte-identical … engine
commit 547ad4d6…`); `npm run ci:strict` **exit=0** (PHPCS 0 errors, PHPStan
`[OK] No errors`, PHPUnit unit **653/653**, eslint/tsc clean, vitest
**258/258**). Integration suite deliberately NOT re-run — the delta is
`.md`-only (contract + this file + the divergence register), no mock or plugin
code touched; judgement recorded here per the 3.3.x lesson.

Prior: 2026-08-04 (**Upstream PR #135 unblocked — `sendsmaily/main`
merged into our `main`.** The sendsmaily maintainer (kaittodesk, 2026-07-27)
reported merge conflicts blocking
https://github.com/sendsmaily/smaily-wordpress-plugin/pull/135. Erkki's call
(2026-08-04): resolve by **merging** upstream into our main — never rebase,
never force-push. Merge commit `4a3d979` (parents `4acbd80` + upstream
`87fdae9`) folds in the 17 upstream commits landed since our fork point
`a7e9f65` (#118–#134), all of them maintenance on the LEGACY plugin our
rewrite replaces. **Conflict rule: ours wins on every contested file** — the
legacy admin UI (`admin/smaily-admin*.class.php`, its partials, `admin/css`,
`admin/js`) stays deleted, `phpcs.xml` stays superseded by
`phpcs.xml.dist`, and the plugin header, `readme.txt` header,
`composer.json`/`composer.lock`, `.wp-env.json`, `.zipignore` and both
translation catalogs keep our values (our WP 6.6 / PHP 8.0 floors already
exceed the #128 bump to 6.5 / 7.4). **Upstream substance kept where it
doesn't collide:** the legacy-class quality + PHPStan fixes (#118/#119/
#129/#133), the checkout-optin / Elementor / cron / profile-field bug fixes
(#121–#126), the `release.sh` HTTP-429 recovery (#132), the wp-env dev
environment + rewritten `contributing.md` (#134 — `Dockerfile`,
`compose*.yaml`, `user.sh` accordingly deleted), and upstream's 1.6.2 /
2.0.0 changelog entries in `readme.txt` + `readme.md`. **Deliberately NOT
taken:** upstream's `phpstan.neon` (PHPStan prefers it over our
`phpstan.neon.dist` when no `-c` is passed, and it analyses the legacy tree
at level 5 against stubs we don't install → would break `composer run
analyze`); `.wp-env.min.json` was taken but raised to WP 6.6 / PHP 8.0 to
match this plugin's real floors, and the `start`/`start:min`/`stop` scripts
`contributing.md` documents were added to `composer.json`. One merge-hazard
caught by hand: `includes/smaily-helper.class.php` came out of the merge
with a DUPLICATE `namespace` declaration (upstream moved it to the top of
the file, we keep it after the docblock) — a PHP fatal that no conflict
marker flagged; fixed in the merge commit. **Gates:** `npm run ci:strict`
exit=0 (PHPCS clean, PHPStan `[OK] No errors`, PHPUnit unit **653/653**,
eslint/tsc clean, vitest **258/258**) and `sg docker -c "composer run
test:integration"` **OK (181 tests, 916 assertions)** with the dev sandbox
tenant "Smaily Connect test" restored post-run. No plugin version bump —
the merge changes no shipped behavior of the v3 tree beyond the legacy-class
maintenance listed above.

Prior: 2026-07-23 (**v3.10.0 — PUBLISHED.** MINOR bump — the pilot-driven
Transactional-emails Settings UI restructure (PRO-1540: account connection
moved to the Connection tab with its own connection test, Order/Shipping
trigger sections gated onto the WooCommerce tab only once that account is
connected, "separate Smaily account" wording, docs-site rewrite), the Event
Log "Retry all failed" reachability fix for aged failures with no fresh
24h failures (PRO-1539), PCP false-positive `slow_db_query_meta_key`
suppressions on `TransactionalGate` (PRO-1538), the contract §7
`identity/merge` errata re-sync (PRO-1534, doc/mock-only, no plugin code
touched the removed field), the PRO-1537 live-escape-probe walk script
(tooling, no shipped-code change), and doc-only upstream-merge-prep /
delta-security-audit work. No option-key or REST-field-name changes in
PRO-1540 — a store already configured on v3.9.0 keeps working, only the tab
it edits from changed. Version bumped in all four places
(`smaily-connect.php` header + `SMAILY_CONNECT_VERSION` +
`SMAILY_CONNECT_PLUGIN_VERSION`, `package.json`, `readme.txt` Stable
tag/Changelog/Upgrade Notice) plus the three test pins (`ConstantsTest.php`,
`tests/bootstrap.php`, `tests/phpstan-bootstrap.php`), committed first
(`36977dee2e364ec9af2a006896a2ad108112bbfd`, on `main`, not pushed — the
orchestrator pushes + tags). Two user-facing changelog items (see
`readme.txt` 3.10.0 entry): the transactional-emails settings relocation for
discoverability, and the aged-failure Event-Log bulk-retry fix. Builds:
`npm run build:admin && npm run build:client` (`dist/admin/admin.js`
291.70 kB, `dist/public/js/sc-runtime.js` 6.47 kB); blocks rebuilt
(`composer run install-block-modules && composer run build`); **i18n
rebuild RUN** (`sg docker -c "bash bin/build-i18n.sh"`, required this cut —
PRO-1540's new admin strings, e.g. "Use transactional emails" / "A separate
Smaily account used only for transactional sends." / the two
Connection↔WooCommerce forward-pointer strings, needed extraction into
`languages/smaily-connect.pot` + `-et.po` and the admin-bundle JSON catalog
`smaily-connect-et-464ceaab21588225a35cae9f83dfa47d.json`). `composer
install --no-dev --optimize-autoloader` → `composer run package` →
`composer install` (dev vendor restored immediately after packaging,
verified via `vendor/bin/phpunit` present). **ZIP verified**: 3.10.0 in both
version strings present in the shipped tree (plugin header, readme Stable
tag — `package.json` is a dev source file, not shipped, by design);
required present (`dist/admin/admin.js`, `dist/public/js/sc-runtime.js`,
`blocks/*/build/*` all three blocks, `vendor/autoload.php`,
`languages/smaily-connect-et.mo` + the admin-bundle et JSON,
`composer.json`); dev artifacts/tests/docs/node_modules/admin-src/dev-vendor
absent (grep-verified); **1 148 878 B** (vs. v3.9.0's 1 147 215 B — the
small delta is consistent with the two-tab UI restructure + one new admin
component). **PCP against the built ZIP** (`docker cp` into the wp-env
`…-cli-1` container, unzipped to `smaily-connect-pkg` — never the
bind-mounted `smaily-connect` dir — `--slug=smaily-connect
--exclude-directories=vendor`, temp copies cleaned up after): **0 findings**
("Success: Checks complete. No errors found.") — the two
`slow_db_query_meta_key` warnings the v3.9.0 gate carried are now
suppressed by PRO-1538, as intended. **`ci:strict` exit=0** (PHPCS 0 errors
[only pre-existing warnings], PHPStan clean, PHPUnit unit **653/653**,
vitest **258/258** across 33 files, tsc/eslint clean). **Integration suite
RE-RUN in full**: `sg docker -c "composer run test:integration"` **OK (181
tests, 916 assertions)**, dev sandbox tenant "Smaily Connect test" correctly
restored post-run (not MiuMjau, `connected=1`). **PUBLISHED 2026-07-23**: tag
`v3.10.0` on bump commit `36977dee2e364ec9af2a006896a2ad108112bbfd`, GH release
https://github.com/erkkimarkus/smaily-wordpress-plugin/releases/tag/v3.10.0,
ZIP SHA256
`45f25d315092e87f4258084eb00d8185529a22f94396bf071914c52c8306e774`. The
upstream merge PR is now OPEN against the official repo —
https://github.com/sendsmaily/smaily-wordpress-plugin/pull/135 (v3.10.0
wholesale replacement per `docs/UPSTREAM_MERGE_PROPOSAL.md`; PRO-1196
mechanics step done; awaiting sendsmaily review + the "working repo
afterwards" answer).

Prior: 2026-07-23 (**Pre-v3.10.0 delta security audit (docs-only,
audit-and-record) + CLAUDE.md docs-site publish-mechanism note.**
- **Security audit** — addendum appended to
  `docs/audits/SECURITY_DELTA_2026-07-23.md` ("Addendum: pre-v3.10.0 delta
  `69a83b8..HEAD`") covering everything landed since this morning's v3.9.0
  gate audit: PRO-1537's escaping fix (already that file's resolved
  Should-fix, re-confirmed unchanged); the v3.9.0 release-mechanics commits;
  PRO-1540's `SettingsEndpoint` handler split
  (`save_transactional_account()`/`save_transactional_triggers()`) — capability
  check, REST-core nonce, `persist_credentials()` semantics, and
  `shippedOrderStatuses` sanitization all confirmed byte-for-byte preserved
  across the split, test-verified from both directions
  (`SettingsEndpointTest`); PRO-1534's contract/mock field-name correction
  (doc/test-only, no plugin code touches the removed field); PRO-1539's new
  "Retry all failed" button (calls the pre-existing `/events/retry` route,
  no new endpoint); PRO-1538's `phpcs:ignore` comments (comment-only). **0
  Blocker/Critical/High/Medium/Low. 0 new findings — v3.10.0 may proceed.**
  New `docs/audits/INDEX.md` row added (no gates re-run in this pass; per-
  commit `ci:strict`/integration results already recorded in this file).
- **CLAUDE.md** — documented the previously-undocumented docs-site publish
  mechanism (learned today): the live copy at
  `https://smaily.com/connect-woo/` is published over FTPS via a curl
  recipe (`--ssl-reqd -k --disable-epsv -K <cfg>`, credentials from a
  runtime-built `-K` config file, never the command line), chrooted account,
  credentials placed on request at `/tmp/smaily-connect-woo-ftp`; publish
  only after the Estonian proofread gate.

Prior: 2026-07-23 (**Three small independent fixes: PRO-1539 (Event Log
aged-failure bulk retry), PRO-1538 (PCP false-positive suppressions), PRO-1541
(merchant-docs workflow-dropdown note).**
- **PRO-1539** — `admin/src/components/settings/EventLog.tsx`'s "Retry all
  failed" control used to live only inside the 24h-failure Banner
  (`failed24h > 0`), so a store with old failed rows and no fresh failures
  (found live on MiuMjau) had no bulk-retry path at all. Added a second
  "Retry all failed" `Button` next to the status filter, shown whenever
  `failed24h === 0` but the currently-loaded rows include a failed one —
  reuses the existing `handleRetry({})` call, so the two controls never
  render simultaneously (no duplicate-button risk) and the 24h banner is
  untouched. New vitest case pins the aged path (`failed_24h: 0` + a failed
  row → control visible and calls `retryEvents({})`); the existing
  `failed24h > 0` test now also asserts exactly one "Retry all failed" button
  renders.
- **PRO-1538** — `includes/Smaily/TransactionalGate.php`'s two `'meta_key'`
  array-config entries (order/shipping confirmation per-order guard keys)
  trip PCP's `WordPress.DB.SlowDBQuery.slow_db_query_meta_key` sniff, which
  pattern-matches any `meta_key` array key regardless of context — these are
  config values consumed as a per-order-id meta guard
  (`get_meta`/`update_meta_data` by order id), never a `WP_Query`
  `meta_query`. Added `phpcs:ignore` comments mirroring the PRO-1436 cart-code
  suppression idiom (standalone comment line, `sniff -- justification`).
  Comment-only, no behavior change.
- **PRO-1541** — `docs/site/index.html` Settings → Automations section gained
  a bilingual (EN/ET) note covering three workflow-dropdown facts: the
  dropdowns read the list live from the merchant's Smaily account on every
  settings-page load (no cache/refresh interval — reload after a Smaily-side
  change); only **active** Smaily workflows are listed (a deactivated one
  disappears); and each dropdown lists the workflows of the account its
  section uses (transactional-email sections list the separate transactional
  account's workflows, not the main account's).

Gates: `npm run ci:strict` exit=0 (PHPCS 0 errors, PHPStan clean, PHPUnit unit
653/653, vitest 258/258 incl. the 2 new/updated EventLog cases, eslint/tsc
clean). Integration suite (`sg docker -c "composer run test:integration"`)
**not re-run** — no PHP behavior change (Task 2 is phpcs-comment-only; Tasks 1
and 3 are React/docs-only).

Prior: 2026-07-23 (**PRO-1196 prep — upstream-merge proposal refreshed
to current truth, doc-only.** `docs/UPSTREAM_MERGE_PROPOSAL.md`'s narrative
still described the fork as shipping behind the `Update URI` guard in three
places (Status line, the PCP-finding table row, the "Distribution flips"
mechanics bullet) even though the guard was removed this morning ahead of
v3.9.0 (see the F3-35 entry below) — corrected all three to the current state
(guard gone, GitHub-Releases-only for now, stores transition onto the
wordpress.org update channel automatically once sendsmaily publishes a
version ≥ installed, no separate cutover step). Added a "Current state
(2026-07-23)" note near the top: fork at v3.9.0, GA line stable since 3.0.0,
MiuMjau pilot running, code-side punch-list complete except the two
Smaily-owned items (#6 submission mechanics, #7 pilot sign-off). **Wrote
fork-side dispositions for the three open upstream issues** (item 5,
new "Item 5 dispositions" subsection): **#120** (`.pot` manual merge) —
obsoleted by the fork's own `bin/build-i18n.sh` pipeline, its `.pot`/`.po`
become canonical at takeover, recommend closing as obsolete; **#128** (WP7 /
min-version bump) — checked against the fork's actual current floors
(`readme.txt`/`smaily-connect.php`: PHP 8.0, WP 6.6, tested to 7.0, WC 6.9)
and found they already meet or exceed #128's ask (PHP 7.4, WP 6.5) with no
real conflict, recommend closing as satisfied, flagged one confirmation point
(the fork's PHP-8.0 floor is stricter than #128's ask — Smaily should
sanity-check it against the install base); **#132** (`release.sh` HTTP-429) —
the fork carries the file unmodified since the fork point but its own release
process (the local sequence in CLAUDE.md) never invokes it, recommend it
closes as obsolete IF Smaily adopts the fork's release process, else the
patch applies cleanly and should be cherry-picked. Risks/open-questions
sections updated to match (both #120 and #128 marked resolved, open question
3 reworded to the one remaining PHP-floor confirmation). No code changed;
`.md`-only. Prior:

2026-07-23 (**PRO-1534 — contract re-synced byte-identical
(engine `21d5c0c`, md5 `2857d7cf…`).** Doc-only errata since the last sync:
§7 `identity/merge`'s response example listed a `browse_events_already_bound`
field the route never returns — the actual `merged` trio is
`browse_events_updated` / `visitor_tokens_bound` / `session_history_days`; the
field explanation and idempotency note were corrected (a repeat merge reports
`browse_events_updated: 0`, not a separate already-bound count) and an
Appendix E entry added. **Code follow-through (CC-8):** `grep`'d
`includes/`/`admin/src/` for the removed field name — no hits;
`IdentityHookHandler::on_login()` calls `Client::merge_identity()` and never
reads the response at all (fire-and-log-on-exception only), so no plugin
behavior depended on the wrong field. **Mock follow-through:** the mock's
`identity_merge` handler (`tests/Integration/Fixtures/mock-rec-engine/
router.php`) DID emit `browse_events_already_bound` alongside the correct
trio — removed it in the same commit so the mock can't mask the same drift
for a future reader. No wire-shape change on anything the plugin SENDS, so
no live-walk required. Gates: `bash bin/check-contract-staleness.sh` green
(`OK: … byte-identical …, engine commit 21d5c0c…`); mock-only PHP touch, ran
`npm run ci:strict`. Prior:

2026-07-23 (**PRO-1540 — transactional-emails Settings UI
restructured: undiscoverability fix, unreleased on main.** The pilot found
the v3.9.0 "Transactional emails" card (buried as a fourth section under
WooCommerce automations) undiscoverable. Design settled with Erkki
2026-07-23; superseded that placement, code unchanged in behavior/storage.
Split the ONE combined section into TWO, on two tabs:
  1. **Connection tab** (`Step1Connect.tsx`) — the account itself is now an
     OPTIONAL capability under the main Smaily connection:
     `TransactionalEmailsSection.tsx` (moved here from the WooCommerce
     step/tab) renders the "Use transactional emails" toggle → the same
     `CredentialBlock` (subdomain/username/password + Test connection +
     green "✓ Connected" checkmark) the main connection uses, unchanged
     component reused as-is.
  2. **WooCommerce tab** (`Step3WooCommerce.tsx`) — a NEW
     `TransactionalTriggersSection.tsx` renders the Order-confirmation /
     Shipping-confirmation `AutomationSection`s + the "counts as shipped"
     picker under their own subheading, styled like
     `EngineAutomationsSection`'s sub-section pattern — but ONLY when
     `state.transactionalConnection.kind === 'success'`; otherwise it
     renders `null` (Erkki's explicit call: no placeholder, no pointer).
Wiring: `action-to-tab.ts` moved `SET_TRANSACTIONAL_EMAILS_ENABLED`/
`SET_TRANSACTIONAL_CREDENTIALS` from the woocommerce arm to the connection
arm; `buildTabPayload.ts` moved the same two fields from the `woocommerce`
case to the `connection` case. `SettingsEndpoint::save_transactional_emails()`
split into `save_transactional_account()` (called from `save_connection()`
— toggle + credentials + the `smly_plus_transactional_connection_verified`
flag) and `save_transactional_triggers()` (called from `save_woocommerce()`
— the two trigger toggles + `smly_plus_shipped_order_statuses`). **No
option-key rename, no field-name rename** — every `smly_plus_*` option and
every REST field name (`transactionalEmailsEnabled`,
`orderConfirmationEnabled`, `shippingConfirmationEnabled`,
`shippedOrderStatuses`, `transactionalCredentials`) is byte-identical to
v3.9.0; a store already configured on v3.9.0 keeps working, only the tab
it's edited from changed. `hydrate.ts`/`EnvDetector::saved_settings()`
needed NO changes — `transactionalConnected` already fed
`deriveCredentialConnection()` the same way the main account's
`smailyConnected` does, so the Connection tab's green-checkmark state was
already server-truth-driven before this change. **Copy fix (Erkki
flagged):** the "(or sub-account)" phrasing implying a Smaily sub-account
concept (Smaily has none) is gone from `TransactionalEmailsSection.tsx`'s
credential-block description; "separate Smaily account" is now the only
phrasing used, everywhere including `docs/site/index.html`. **Docs-site**:
rewrote `#set-transactional` (EN+ET pair) to describe the new flow and name
the concrete locations (Connection tab → toggle → credentials → test →
checkmark; WooCommerce tab → Order/Shipping sections, gated), plus a
forward-pointer line each in `#set-connection` and `#set-automations` so a
reader lands on the right tab from either direction. **Tests:** component
— rewrote `TransactionalEmailsSection.test.tsx` (Connection-tab
credential-toggle behavior only now) + new
`TransactionalTriggersSection.test.tsx` (absent when not connected /
present + fetches the `'transactional'` workflow list when connected) +
new `Settings.transactionalPlacement.test.tsx` (tab-placement wiring in
the real Settings shell). Unit — split
`SettingsEndpointTest`'s combined woocommerce-tab transactional test into
a connection-tab test (account) + a woocommerce-tab test (triggers, and
asserts the woocommerce tab does NOT touch the transactional-account
options). Integration — split
`SettingsRoundTripTest`'s combined round-trip test the same way; updated
`TransactionalEmailsPipelineTest::configure()` to POST the account via
`tab: 'connection'` and the triggers via `tab: 'woocommerce'` (was a
single `tab: 'woocommerce'` POST — the account fields would otherwise
silently no-op under the new routing). **Gates**: `npm run ci:strict`
exit=0 (PHPCS 0 new findings, PHPStan clean, PHPUnit unit 653/653, vitest
257/257 across 33 files, tsc/eslint clean); `sg docker -c "composer run
test:integration"` **OK (181 tests, 916 assertions)**, dev sandbox tenant
"Smaily Connect test" correctly restored post-run (not MiuMjau,
`connected=1`) — unrelated to this change (no `smly_rec_*` option was
touched). **Not done as part of this pass:** no version bump / release cut
(task scope was the UI restructure on `main`, not a release); i18n
`.pot`/`.po` regeneration is a release-time step
(`bin/build-i18n.sh`), not part of `ci:strict`, so left untouched here —
the next release cut must run it to pick up the new/changed admin strings
("Use transactional emails", the WooCommerce-tab subheading copy, etc.).
See `docs/DECISIONS.md` PRO-1540 for the full design record.

Prior: 2026-07-23 (**v3.9.0 — build/verify/gate sequence RUN, gates
green, and PUBLISHED.** Tag `v3.9.0` on the bump commit
`1f0c0f1cbddfc938ffc3ec9dc4a9fe261c5ce7cd`, GitHub release at
https://github.com/erkkimarkus/smaily-wordpress-plugin/releases/tag/v3.9.0,
ZIP SHA256 `121e5ab79a7a0ae2209e23c004cb93ce617f555c401ec88c69fbf398dfb14c1c`
(unchanged from the build below — confirms the published asset matches what
was gated). MINOR bump — Transactional emails v1
lands (PRO-1504, off by default), the F3-35 `Update URI` clobber-guard
removed ahead of the sendsmaily upstream merge. Version bumped in all four
places (`smaily-connect.php` header + `SMAILY_CONNECT_VERSION` +
`SMAILY_CONNECT_PLUGIN_VERSION`, `package.json`, `readme.txt` Stable
tag/Changelog/Upgrade Notice) plus the three test pins (`ConstantsTest.php`,
`tests/bootstrap.php`, `tests/phpstan-bootstrap.php`), committed first
(`1f0c0f1cbddfc938ffc3ec9dc4a9fe261c5ce7cd`, on `main`, pushed and tagged
`v3.9.0` by the orchestrator). Content since the v3.8.1 tip (`123d479`):
PRO-1504 Stages 1+2 (transactional order/shipping-confirmation emails via a
dedicated Smaily account, native-WC-email suppression, fail-open fallback),
PRO-1518 (order confirmation also fires on WooCommerce Blocks / Store-API
checkout), PRO-1519 (a 1-hour retry ceiling closes the fail-open gap on a
persistent transient failure), PRO-1506 (`catalog.delete` tombstone repair
now also runs at flush time, healing a pre-3.8.1 stuck row on Retry),
PRO-1517 (mock-only rec-engine GDPR-path fidelity fixes, test-only, no
version-bump-worthy change on its own), the F3-35 `Update URI` header
removal, and PRO-1537 (transactional `context` merge-tag fields —
`first_name`/`last_name`/`order_number`/`payment_method`/`shipping_method`/
`product_name`/`product_description` — now `htmlspecialchars()`-escaped
before reaching `message/send.php`, closing the Should-fix the v3.9.0 gate
delta security audit flagged). Five user-facing changelog items (see
`readme.txt` 3.9.0 entry): the new opt-in Transactional emails feature, the
Store-API checkout-confirmation fix, the catalog-removal retry-repair fix,
the retry-ceiling hardening, and the merge-tag escaping hardening.
**PRO-1537 live-probe outcome (run today, 2026-07-23, `bin/walk-
pro1537-escape-probe.cjs` against the smailydemo sandbox):** Smaily's own
`message/send.php` merge-tag substitution does **NOT** escape `context`
values itself — a raw `<b>probe-bold</b>` `first_name` rendered as live
unescaped HTML in the received email, and a pre-escaped `&lt;i&gt;…&lt;/i&gt;`
`shipping_method` literal displayed as plain `<i>…</i>` text (single decode
on display, confirming no double-escaping risk). This confirms the
plugin-side `TransactionalPayloadBuilder::escape()` fix (PRO-1537, already
landed) is the **only** escaping layer in the pipeline — not a double-escape
risk, and not optional. **Second finding, same probe run: the SUBJECT line
substitutes `context` merge tags exactly like the body.** With the workflow
subject set to the bare `{{subject}}` tag and `context.subject = "Probe-
subject <b>subj</b> & Co"`, the received email's subject was that literal
string verbatim — raw passthrough, no stripping or escaping. A sender can
therefore take over the entire subject line per-send via a `{{subject}}`
merge tag; HTML isn't stripped there either (harmless in a text header, but
user-controlled HTML/markup should stay out of it). This is a new
observation, not a code change — no plugin surface currently feeds a
merchant/customer-controlled value into a transactional subject. Builds:
`npm run build:admin && npm run build:client`
(`dist/admin/admin.js` 290.62 kB, `dist/public/js/sc-runtime.js` 6.47 kB);
blocks rebuilt (`composer run install-block-modules && composer run
build`); **i18n rebuild RUN** (`sg docker -c "bash bin/build-i18n.sh"`,
required this cut — the new Transactional-emails admin strings, e.g.
"Enable transactional emails" / "Counts as shipped", needed extraction into
`languages/smaily-connect.pot` + `-et.po` and the admin-bundle JSON
catalog `smaily-connect-et-464ceaab21588225a35cae9f83dfa47d.json`).
`composer install --no-dev --optimize-autoloader` → `composer run package`
→ `composer install` (dev vendor restored immediately after packaging,
verified via `vendor/bin/phpunit` present). **ZIP verified**: 3.9.0 in both
version strings present in the shipped tree (plugin header, readme Stable
tag — `package.json` is a dev source file, not shipped, by design);
required present (`dist/admin/admin.js`, `dist/public/js/sc-runtime.js`,
`blocks/*/build/*` all three blocks, `vendor/autoload.php`,
`languages/smaily-connect-et.mo` + the admin-bundle et JSON,
`composer.json`); dev artifacts/tests/docs/node_modules/admin-src/dev-vendor
absent (grep-verified); **1 147 215 B** (vs. v3.8.1's 1 122 412 B — the
delta is consistent with the new transactional admin UI + backend code).
**PCP against the built ZIP** (`docker cp` into the wp-env `…-cli-1`
container, unzipped to `smaily-connect-pkg` — never the bind-mounted
`smaily-connect` dir — `--slug=smaily-connect --exclude-directories=vendor`,
temp copies cleaned up after): **`plugin_updater_detected` is GONE** (F3-35
removal confirmed working — the long-carried intentional finding is
retired), `mismatched_plugin_name` stays gone. Exactly **2 new WARNING
findings**, both `WordPress.DB.SlowDBQuery.slow_db_query_meta_key` in
`includes/Smaily/TransactionalGate.php` (lines 66, 71 — `get_post_meta`/
`update_post_meta` calls on the new order-meta gate guard). Reported, not
fixed, per this task's scope (new transactional-code warnings are a
follow-up, not a release blocker — low-severity WPCS style warning, common
across WP plugins doing per-order meta reads). **`ci:strict` exit=0**
(PHPCS 0 errors [only pre-existing warnings], PHPStan clean, PHPUnit unit
**652/652** — was 650, +2 from PRO-1537's escaping tests; vitest 251/251,
tsc/eslint clean). **Integration suite RE-RUN in full**: `sg docker -c
"composer run test:integration"` **OK (180 tests, 907 assertions)** —
unchanged count from the PRO-1517 mock-fidelity pass (no new integration
tests landed since), dev sandbox tenant "Smaily Connect test" correctly
restored post-run (not MiuMjau, `connected=1`). **Published 2026-07-23**: tag `v3.9.0` on bump commit
`1f0c0f1cbddfc938ffc3ec9dc4a9fe261c5ce7cd`,
https://github.com/erkkimarkus/smaily-wordpress-plugin/releases/tag/v3.9.0,
ZIP SHA256 `121e5ab79a7a0ae2209e23c004cb93ce617f555c401ec88c69fbf398dfb14c1c`
(published by the orchestrator, as scoped to this pass at build time).

Prior: 2026-07-23 (**PRO-1537 — the v3.9.0 security audit's
Should-fix (Medium) fixed same-day.** `TransactionalPayloadBuilder`'s
`context` merge-tag fields — `first_name`, `last_name`, `order_number`,
`payment_method`, `shipping_method`, `product_name`, `product_description`
— now route through a new private `escape()` helper
(`htmlspecialchars( $value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401 )`),
mirroring `CartPayloadBuilder::product_fields()`'s exact idiom byte-for-byte
(same flags). `product_sku`/`product_quantity`/prices left untouched, as
the audit recommended (SKUs are merchant-controlled, prices already go
through `price_display()`'s strip-tags treatment). **Tests:** +2 unit
(`TransactionalPayloadBuilderTest` — order-level fields with `<script>`/
`<b onmouseover=…>`/`&`/quote-bearing input assert the exact
`htmlspecialchars`-encoded output; product-line `product_name`/
`product_description` likewise). **Gates:** `npm run ci:strict` exit=0
(PHPCS 0 errors, PHPStan clean, PHPUnit unit 652/652 — was 650, +2; vitest
251/251 unchanged, tsc/eslint clean). Integration suite not run (unit-level
payload-builder change; the release worker runs full gates as part of the
v3.9.0 cut). Docs: `docs/audits/SECURITY_DELTA_2026-07-23.md` gets a
Resolution note on the finding (finding text itself left intact) +
`docs/audits/INDEX.md`'s v3.9.0 register row gets the same-day-fixed note.
**Not released** — code landed on `main`, rides the v3.9.0 cut the
orchestrator controls.)

Prior: 2026-07-23 (**v3.9.0 release-gate delta SECURITY audit
(PRO-1520 acceptance criterion 1) — 0 Blocker/Critical/High, 1 Should-fix
(Medium), recorded, not fixed (audit-and-record scope).** Delta
`123d479..69a83b8` (v3.8.1-publication tip to the pre-cut main tip; 5255/153
lines, 46 files — over the >2,000-line policy threshold, and independently a
release boundary): full read + adversarial pass on the new transactional-
email sender (PRO-1504 Stages 1+2), the PRO-1518 Store-API checkout twin,
the PRO-1519 retry ceiling, the PRO-1506 flush-time tombstone repair, the
PRO-1517 mock-only fixes, and the F3-35 `Update URI` removal. **Should-fix**:
`TransactionalPayloadBuilder`'s `context` merge-tag fields (`first_name`,
`last_name`, `order_number`, `payment_method`, `shipping_method`,
`product_name`, `product_description`) reach `message/send.php` without the
`htmlspecialchars()` treatment the sibling `CartPayloadBuilder` already
applies to the same-purpose fields for the same delivery mechanism —
`first_name`/`last_name` are attacker-controlled via WC checkout and the
recipient email is attacker-chosen too, so this is a plausible content-
injection path into a transactional email IF Smaily's own merge-tag
substitution doesn't already escape (external, unverified either way); not a
release blocker (default-off feature, narrow mechanical fix, no proven local
vulnerability) but flagged as a fast-follow before the feature reaches a
pilot store. **Confirmed clean**: transactional credential storage reuses
the existing `encrypt_password()`/`Credentials` path (zero new crypto,
password never in the boot payload); `Client::send_message()`/
`TransactionalFlusher` never capture the Authorization header (F3-44 rule
holds, directly tested); the send gate is genuinely default-off and every
new WC hook binding is internal/unauthenticated-unreachable; fail-open + the
once-per-order-per-type meta guard make a double-send structurally
impossible across sync+retry and across the PRO-1518 twin hooks; the
PRO-1519 ceiling is type-scoped and time-bounded; no new REST route (the
new `trigger_type` allowlist genuinely closes the gap named in the Stage 1
record); PRO-1506 reuses two pre-existing, already-audited
`CatalogPayloadBuilder` methods at a new call site; PRO-1517 touches only
`tests/`/`docs/`, nothing shipped; the `Update URI` removal is header-only
and correctly retires the long-carried intentional PCP
`plugin_updater_detected` finding (the v3.9.0 PCP run should come back
clean — a reappearance would be a regression signal, not the old baseline).
**PCP against the built ZIP explicitly deferred to the release-build worker
running the v3.9.0 cut later today** (out of scope for this pass). No
`ci:strict`/integration re-run in this pass (docs-only audit-and-record
task; STATUS.md already records green gates per code-touching commit in the
delta). Docs: `docs/audits/SECURITY_DELTA_2026-07-23.md` (new report),
`docs/audits/INDEX.md` new register row.)

Prior: 2026-07-23 (**Upstream-merge prep — the F3-35 `Update URI`
clobber-guard header removed from `smaily-connect.php`**, ahead of the
sendsmaily upstream merge (Erkki's direction). WP core never offers a
LOWER version than what's installed, so the wordpress.org listing (frozen
at 2.0.0) could never clobber this fork (3.8.1+) regardless of the header;
removing it now is the intended migration mechanic — stores transition
automatically onto the wordpress.org update channel the moment sendsmaily
publishes a release ≥ the installed version, with no separate cutover step
later. Docs updated in the same commit: DECISIONS.md F3-35 gets a
superseded note (the renumbering half of that decision stands; only the
header guard is retired); `docs/UPSTREAM_MERGE_PROPOSAL.md` checklist item
2 marked done, plus items 3 (React admin i18n) and 4 (inline-script →
enqueue) corrected from stale "deferred" to done (both shipped earlier,
W-7/W-5); CLAUDE.md's PCP note updated (`plugin_updater_detected` is no
longer an intentional finding). **Rides the v3.9.0 cut** a later worker
runs today (PRO-1520) — this change does not bump the version itself.
Gates: `npm run ci:strict` exit=0 (doc + header-only change, no test
behaviour affected; confirmed no test asserts on the `Update URI` header).
Integration suite not run for this change (release worker runs it as part
of the v3.9.0 cut).)

Prior: 2026-07-22 (**PRO-1517 — two mock rec-engine GDPR-path
fidelity gaps closed (cross-repo note, Shopify mock fix `cb262c4`).** The
integration mock (`tests/Integration/Fixtures/mock-rec-engine/router.php`)
simulated the real engine's own server-side GDPR/opt-out behaviour too
loosely on two paths — a plugin test exercising either would false-green:
(1) `POST /customer/{email}/opt-out` always returned 200, never the
contract's 404 for an unknown customer; (2) browse ingest (§6) didn't apply
the §10 Art 21 engine-side binding gate to a `smaily_visitor_token`-only
event (no `customer_email` on the event) — in fact the mock had **no**
opt-out state tracking at all before this (broader than the Shopify mock's
starting point, which already gated the email path). Fixed: the opt-out
route now persists an `opted_out_emails` registry and 404s a `notfound`-
prefixed email (same trigger convention + response shape as the sibling
§8/§9 routes); `identity_merge` now records `smaily_visitor_token →
customer_email`; browse ingest checks both the direct email and the
token-resolved email against the opt-out registry before counting an event
`with_customer_match` vs `anonymous`. `external_id` resolution stays
unmodeled (no registry — same limitation the Shopify reference carries).
**Tests:** +5 integration (`tests/Integration/RecEngineMockFidelityTest.php`,
new file, calls `Client` directly against the mock — this pins the mock's
simulated engine behaviour, not a plugin code path): unknown-customer 404,
known-customer opt-out success, a token bound via identity-merge to an
opted-out customer is forced anonymous, an unbound token still resolves as
identified, an email-carrying opted-out event is forced anonymous (this last
one is new *coverage*, not new *behaviour* pinning — see above, the email
path had no gate to pin before either). **Gates:** `npm run ci:strict`
exit=0 (PHPUnit unit 650/650 unchanged — no plugin/production code touched,
only the mock + integration tests; vitest 251/251 unchanged, tsc clean);
`sg docker -c "composer run test:integration"` OK (180 tests, 907
assertions — was 175, +5), sandbox tenant "Smaily Connect test" correctly
restored post-run. Docs: `docs/audits/MOCK_DIVERGENCE_AUDIT.md` gets a new
§5 registering + closing both gaps. **Not released** — mock/test-only
change, no plugin code or version bump; nothing to release.)

Prior: 2026-07-22 (**PRO-1519 — bounded retry ceiling closes the
fail-open gap on a persistent transient failure.** The recorded PRO-1504
fail-open decision assumed a queued transactional row eventually hits either
success or a TERMINAL Smaily rejection; it missed that a run of purely
TRANSIENT failures (broken credentials, a prolonged Smaily outage) never
produces a terminal response, so under the Smaily EventQueue's normal
unbounded-retry-until-manual-review convention the row (and the native WC
email `TransactionalSuppression` keeps suppressed the whole time) would
retry forever — the customer never gets ANY confirmation email. Fixed with a
TIME-based ceiling scoped to the two transactional event types only:
`TransactionalFlusher::RETRY_CEILING_SECONDS` = `HOUR_IN_SECONDS`, checked
against the row's `created_at` at the top of the retry path
(`enforce_retry_ceiling()`) — once exceeded it throws the SAME
`TerminalDispatchException` a deterministic Smaily rejection throws, so the
row flows through the EXISTING `mark_failed` + fail-open path with zero new
fallback logic. The synchronous first attempt (`send_now()`) is unaffected
(a fresh row's age is always 0); the main `Flusher` / `CartFlusher`
(marketing-side rows — `contact.sync`, `automation.*`, abandoned cart) are
untouched, no shared code path. **Tests:** +3 unit
(`TransactionalFlusherTest` — past-ceiling fails open without an API call;
still-within-ceiling keeps retrying normally; a non-transactional-type row
is never force-failed even when ancient) +2 integration
(`TransactionalEmailsPipelineTest` — a row stuck on repeated 5xx fails open
once backdated past the ceiling and the next AS tick runs, timestamp
manipulation not `sleep()`; a backdated `contact.sync` row proves the
ceiling doesn't leak into the shared marketing `Flusher`). **Gates:**
`npm run ci:strict` exit=0 (PHPUnit unit 650/650, was 647, +3; vitest
251/251 unchanged, tsc clean); `sg docker -c "composer run
test:integration"` OK (175 tests, 893 assertions — was 173, +2), sandbox
tenant "Smaily Connect test" correctly restored post-run. Docs:
`docs/DECISIONS.md` PRO-1504 Stage 2's "Alternatives considered" (which
rejected a retry ceiling) is marked superseded with a forward-pointer, and a
full PRO-1519 addendum records the reversal + why time-based, why one hour;
merchant docs site (`docs/site/index.html`, EN+ET) — the transactional-
emails section's fail-open sentence now names the ~1-hour bound so it no
longer implies an untimed guarantee. **Not released** — code landed on
`main`, no version bump; the release cut is the orchestrator's call.)

Prior: 2026-07-22 (**PRO-1518 — order-confirmation now also fires on
WooCommerce Blocks / Store-API checkout.** PRO-1504 Stage 2 (below) wired
order confirmation to `woocommerce_checkout_order_processed` only — that hook
NEVER fires for a Store-API/block checkout (WC default since 8.3), so a
block-checkout store got no order-confirmation send at all. Fixed by mirroring
the exact F3-46 precedent (`HookHandler::on_block_checkout_order_processed`):
`TransactionalEmailHookHandler::on_block_checkout_order_processed( \WC_Order
$order )` bound to `woocommerce_store_api_checkout_order_processed` (1-arg
Store-API shape, unlike the classic 3-arg hook) in `Bootstrap::init_hooks()`
right after the classic binding. No new logic — both hooks call the same
`attempt()`, which already once-per-order-per-type meta-guards on
`_smly_plus_transactional_order_confirmation_status`, so a store that somehow
fired both hooks for one order still sends exactly once. Classic-checkout
behaviour is untouched. **Tests:** +2 unit
(`TransactionalEmailHookHandlerTest` — Store-API hook calls the flusher when
the gate is open; idempotence across both hooks, with a flusher double that
now stamps the meta guard like the real `TransactionalFlusher::send_now()`
does, so the guard is actually exercised) +2 integration
(`TransactionalEmailsPipelineTest` — the Store-API hook sends once end-to-end
against the mocked `message/send.php`; firing both hooks for the same order
still sends exactly once). **Gates:** `npm run ci:strict` exit=0 (PHPUnit unit
647/647, was 645, +2; vitest 251/251 unchanged, tsc clean); `sg docker -c
"composer run test:integration"` OK (173 tests, 883 assertions — was 171, +2),
sandbox tenant "Smaily Connect test" correctly restored post-run. Docs:
`docs/DECISIONS.md` PRO-1504 Stage 2 entry extended with a short addendum;
merchant docs site unchanged (its Transactional-emails section never claimed
classic-only, so nothing there was stale). **Not released** — code landed on
`main`, no version bump; the release cut is the orchestrator's call.)

Prior: 2026-07-22 (**PRO-1504 Stage 2 — Transactional emails: the
sender, native-email suppression, and fail-open fallback landed.** Builds on
Stage 1's config surface (below) exactly per Erkki's 2026-07-22 design
approval — no redesign. What shipped:
(1) **`Smaily\Client::send_message()`** — a new `POST /api/message/send.php`
call on the transactional account's subdomain (JSON body `{autoresponder_id,
to, context}`, unlike every other Client method's form encoding; a new
`$json` flag on the private `request()` helper carries this). Success = HTTP
200 + body `{code:101}`; ANY other body code (203 validation, 221 invalid
autoresponder, or unlisted) is TERMINAL; network/5xx/429 throw `ApiException`
(transient), matching the existing Smaily response-codes convention.
(2) **`TransactionalGate`** — the single source of truth for "is a
transactional send allowed right now" (all four: master toggle, per-trigger
toggle, a mapping row resolves, the mapped account's credentials are
complete), shared verbatim by the WC hook handler AND the native-email
suppression filters so they can't drift apart. Deliberately NO consent/
opt-out check (platform answer Q7, PRO-1380 — transactional overrides
marketing opt-out).
(3) **`TransactionalPayloadBuilder`** — builds the `context` merge-tag object
from a WC_Order: order-level fields (order_number, order_total — already
GROSS via `get_total()`, currency, payment_method, shipping_method, first/
last name) + the SAME `product_<field>_1..10` + `over_10_products`
template-parity matrix CartPayloadBuilder established, sourced from the
frozen order-item snapshot (survives a since-deleted product) with gross
per-unit pricing (PRO-1241: `get_total()+get_total_tax()` basis, not the
product's live price).
(4) **`TransactionalFlusher`** — one dispatcher for BOTH the synchronous
first attempt (`send_now()`, called inline from the WC hook) and the queued
retry (`flush()`, its own AS action `smly_plus_flush_transactional_events`,
`transactional.order_confirmation` / `transactional.shipping_confirmation`
event types on the shared Smaily `EventQueue`). `send_now()` ALWAYS enqueues
the row first — even on an immediate synchronous success — so every attempt
lands in the Event Log (F3-44 exchange capture), not just failures. The main
`Flusher` and `CartFlusher` both exclude the two new event types (event-type
scoping, same discipline as the rec-engine flushers) — `Flusher::flush()`'s
exclude list now carries three entries.
(5) **`TransactionalEmailHookHandler`** — `woocommerce_checkout_order_
processed` (order_confirmation, one-shot, deliberately NOT
`woocommerce_thank_you`) and `woocommerce_order_status_changed` (shipping_
confirmation, fires when the bare-slug new status is in `smly_plus_shipped_
order_statuses`). Both are gated by an order-meta guard
(`_smly_plus_transactional_{type}_status`, values `queued`/`sent`/
`failed_open`) checked BEFORE calling the gate — once-per-order-per-type,
survives repeated status flips into the shipped set.
(6) **`TransactionalSuppression`** — `woocommerce_email_enabled_customer_
processing_order` / `_customer_completed_order` filters force `false` ONLY
while `TransactionalGate::resolve_if_open()` holds for that trigger (never
touches admin emails); completed-order suppression additionally requires
`'completed'` to be one of the merchant's chosen shipped statuses (a custom
status like "Shipped" has no native email to suppress). A request-scoped
static bypass flag lets fail-open re-fire the very email this class
suppresses without re-triggering its own filter.
(7) **Fail-open** (Erkki decision 2026-07-22): a TERMINAL failure — on the
sync attempt or a later queued retry — re-fires the corresponding native WC
email (bypassing suppression for that one call) and is itself guarded by the
SAME order-meta value (`failed_open`) so a manually-retried failed row can't
double-fire it; when no native email was ever suppressed for that trigger
(the custom-shipped-status case), fail-open just leaves the `mark_failed`
row as the record.
**Tests:** +40 unit across 6 files (`ClientTest` +3 for `send_message()`
JSON body/auth/5xx; `TransactionalPayloadBuilderTest` — order-level fields,
gross pricing, deleted-product-line survival, the 10-slot matrix + overflow;
`TransactionalGateTest` — all four gate conditions independently, resolver
queried with `language=null`; `TransactionalSuppressionTest` — suppress-
only-while-open, completed-order's extra shipped-status condition, the
bypass mechanic; `TransactionalFlusherTest` — success/terminal/transient/
fail-open/meta-guard/queue-scoping; `TransactionalEmailHookHandlerTest` —
gate-closed no-op, meta guard, shipped-status membership + `wc-` prefix
normalisation, repeated-flip no-resend) +1 fixed pre-existing test
(`FlusherTest`'s exclude-list assertion now expects three event types).
+6 integration (`TransactionalEmailsPipelineTest`, new file) against a real
wp-env WC order + the Smaily API mocked at `pre_http_request` (the
established CartPipelineTest pattern — NOT the rec-engine mock, a different
API): order confirmation sends once with the mapped workflow + product
matrix; shipping confirmation sends once and a flip-away-then-back doesn't
resend; native processing-order suppression toggles live with the master
switch; everything-off is a verified zero-behavior-change no-op; a terminal
203 marks the queue row failed + sets the fail-open meta (the actual WC
mailer re-fire logic is unit-covered per the task's own allowance; this run
DID observe the container attempt a real `sendmail` call and fail
harmlessly — confirms the wiring reaches the real WC trigger); a 5xx lands
the row `pending`, the main flusher's own hook leaves it untouched, and
`TransactionalFlusher`'s dedicated hook drains it to `sent`.
**Gates:** `npm run ci:strict` exit=0 (PHPCS 0 errors, PHPStan clean, PHPUnit
unit 645/645 — was 605, +40 new across the six files above, plus one
pre-existing `FlusherTest` assertion updated for the wider exclude-list;
vitest 251/251 unchanged, tsc clean); `sg docker -c "composer run
test:integration"` OK (171 tests, 875 assertions — was 165, +6 new), sandbox tenant "Smaily
Connect test" correctly restored post-run (not MiuMjau). Docs:
`docs/DECISIONS.md` PRO-1504 Stage 2 entry; merchant docs site
(`docs/site/index.html`) new "Transactional emails" section in BOTH
languages (Settings tab TOC + body), covering the account/toggles, the two
triggers, the suppression behaviour, the fail-open fallback, and the two
merchant-facing template caveats (single-section workflow; subject line
must be a merge tag). **Not released** — code landed on `main`, no version
bump; the release cut is the orchestrator's call.)

Prior: 2026-07-22 (**PRO-1504 Stage 1 — Transactional emails:
settings + mapping UI landed, NO send path.** Option B (a separate Smaily
account bound purely for transactional sends, isolated from marketing
deliverability — approved by Erkki 2026-07-22) built as pure configuration:
(1) a second Smaily account under `Settings\Credentials` account_key
`'transactional'` (reuses the existing multi-account mechanism — no new
storage class), behind an enablement toggle (`smly_plus_transactional_emails_
enabled`, default OFF); (2) two new automation-mapping trigger types,
`order_confirmation` + `shipping_confirmation`, stored as ordinary rows in
the EXISTING `smly_plus_automation_mapping` table (no schema change) —
`AutomationSection` gained one prop (`accountKeyOverride`) so the mapping row
pins to the transactional account instead of the site's multilingual mode;
(3) a "counts as shipped" order-status multi-select (`smly_plus_shipped_
order_statuses`, default `['completed']`), choices from `wc_get_order_
statuses()` via a new `EnvDetector::order_statuses()` env field; (4)
`SettingsEndpoint::replace_automation_mappings()` gained an explicit
trigger_type allowlist (previously any string reached an INSERT). With the
toggle off (default) nothing new renders and no customer-facing behavior
differs — deliberately NO send path, NO WC-email suppression, NO order/
shipment hook binding this stage; that's a later, separately-approved stage.
**Tests:** +7 unit (`EnvDetectorTest` — orderStatuses snapshot + bare-slug
stripping + transactional saved-settings defaults/read-back; `SettingsEndpointTest`
— transactional credential persistence/verified-flag, new-toggle persistence,
trigger_type allowlist accept/reject) +1 integration (`SettingsRoundTripTest`
— writer/reader key symmetry for the whole transactional slice) +3 vitest
component (`TransactionalEmailsSection.test.tsx` — off renders nothing beyond
the toggle and fires no `/workflows` call; on reveals the credential block +
both trigger sections whose dropdowns fetch the `'transactional'` account_key,
never `'default'`; shipped-status checkboxes read/toggle `env.orderStatuses`).
**Gates:** `npm run ci:strict` exit=0 (PHPCS 0 errors, PHPStan clean, PHPUnit
unit 605/605, vitest 251/251, tsc clean); `sg docker -c "composer run
test:integration"` OK (165 tests, 842 assertions), sandbox tenant "Smaily
Connect test" correctly restored post-run (not MiuMjau). Docs:
`docs/DECISIONS.md` new PRO-1504 entry (design + stage split rationale).
Merchant docs site (`docs/site/index.html`) update deliberately DEFERRED to
the stage that actually ships/releases this (orchestrator decision — stage 1
alone is never released, so there's no user-visible behavior yet to
document). **Not released** — code landed on `main`, no version bump; stage 2
(the sender, native-email suppression, fail-open fallback) is a separate
future task/decision.)

Prior: 2026-07-22 (**PRO-1506 — `catalog.delete` force-fill now ALSO
runs at FLUSH time, so a pre-3.8.1 stuck row heals on Retry.** MiuMjau update
+ a Retry of the 52 stuck `catalog.delete` rows (the v3.8.1 entry's assumed
"last checkbox") FAILED AGAIN with the identical errors (51× empty
`product_url`, 1× empty `category_path`) — PRO-1498's
`ensure_valid_removal()`/`build_unresolvable()` ran only at ENQUEUE time
(`CatalogHookHandler`/`CatalogBackfillJob`); `IngestFlusher::row_to_object()`
sent a `catalog.delete` row's STORED captured object verbatim, so a row
captured BEFORE the PRO-1498 fix just resent the same stored blank forever —
the enqueue-time fix cannot retroactively heal a row already sitting in the
queue. **Fix:** the flusher's `catalog.delete` branch now also calls
`ensure_valid_removal()` on the stored object before send (idempotent — a
no-op on an already-valid post-3.8.1 capture, so enqueue-time behaviour and
the flag semantics are unchanged), and falls back to
`build_unresolvable( entity_id, event_uuid )` when the row carries no
captured object at all (corrupt/missing payload) instead of a terminal skip
with nothing POSTed. Single chokepoint, no new logic — reuses the two
PRO-1498 builder methods from a second call site. **Test consequence:**
`RecEngineCatalogTest::test_mock_rejects_empty_product_url_on_a_delete_row_
like_the_live_engine` used to prove mock/live parity by enqueueing-then-
flushing a blank-`product_url` delete row and asserting the engine rejected
it — that path can no longer reach the mock with a blank value now that the
flusher repairs it first, so the test now posts the raw blank payload
directly through `Client::ingest_catalog()` to keep the same parity proof.
**Tests:** +2 unit (`IngestFlusherTest` — a stored-blank row is repaired and
sent, not skipped/failed; a row with no captured object falls back to
`build_unresolvable()` and is sent, not terminal-skipped) +1 integration
(`RecEngineCatalogTest` — a directly-enqueued row simulating the pre-3.8.1
stored-blank shape drains successfully on flush, `tags.category_defaulted`
reaches the engine) +1 rewritten integration (the mock-parity test above).
**Gates:** `npm run ci:strict` exit=0 (PHPCS 0 errors, PHPStan clean, PHPUnit
unit 597/597, vitest 248/248); `sg docker -c "composer run test:integration"`
OK (164 tests, 830 assertions), sandbox tenant "Smaily Connect test"
correctly restored post-run (not MiuMjau). Docs: `docs/DECISIONS.md` new
PRO-1506 entry, `CLAUDE.md`'s PRO-1498 section extended with the flush-time
addendum. **Not yet released** — code landed on `main`; MiuMjau's 52 rows
still need one more live Retry once this ships in a release (the fix makes
the NEXT retry succeed, it doesn't resend anything by itself).)

Prior: 2026-07-21 (**v3.8.1 — RELEASED** (gates green; built/gated by
the worker pass, published by the orchestrator the same session — see the
publication note at the end of this entry). PATCH bump (fixes + hardening, no new
merchant-facing functionality). Version bumped in all four places
(`smaily-connect.php` header + `SMAILY_CONNECT_VERSION` +
`SMAILY_CONNECT_PLUGIN_VERSION`, `package.json`, `readme.txt` Stable
tag/Changelog/Upgrade Notice) plus the three test pins (`ConstantsTest.php`,
`tests/bootstrap.php`, `tests/phpstan-bootstrap.php`), committed first
(`251a29f`, pushed to `main`). Content since the v3.8.0 release record
(`9cd41be`): PRO-1498 catalog tombstone force-fill
(`5fe4811`/`296377c`/`33a2f35`/`c816d89` — a catalog.delete row for a
deleted/unresolvable product is now always sent instead of being silently
skipped when its captured category_path/product_url come back blank, or the
product no longer resolves to a `WC_Product` at all), PRO-1486 (`3a47eb3` —
the `/relay` browse proxy no longer accepts a client-supplied
`customer_email`, closing the spoofable whitelist entry the v3.8.0 delta
audit flagged as Info), PRO-1499 (`1303abc`/`0910b06`/`45cf1f3`/`8c5e5b6` —
contract synced to v1.6.0, `tags.category_defaulted` implemented +
live-walked). Three user-facing changelog items: removal of a deleted
product from recommendations is now reliable even when its underlying
WooCommerce data is gone; products rescued under the store's default
category (3.8.0) are now marked so recommendations categorize them
correctly; the browse-tracking endpoint hardened so identity comes only
from the shopper's real login, never a browser-supplied value.
`npm run build:admin && npm run build:client`; blocks rebuilt (`composer run
install-block-modules && composer run build`); i18n rebuild SKIPPED
(confirmed via `git log aea32bb..HEAD -- admin/src languages/` — zero hits).
`composer install --no-dev --optimize-autoloader` → `composer run package` →
`composer install` (dev restored). ZIP verified: v3.8.1 in all three version
strings, required present (`dist/admin/admin.js`, `dist/public/js/
sc-runtime.js`, `blocks/*/build/*`, `vendor/autoload.php`,
`languages/smaily-connect-et.mo` + admin-bundle et JSON, `composer.json`),
dev artifacts/tests/docs/node_modules/admin-src absent, **1 122 412 B** (vs.
v3.8.0's 1 119 339 B). **PCP against the built ZIP** (unzipped to
`smaily-connect-pkg` in the wp-env `…-cli-1` container, never the
bind-mounted `smaily-connect` dir; `--slug=smaily-connect`): exactly the
expected `plugin_updater_detected` ERROR (F3-35), nothing else — no
`upgrade_notice_limit` this time (267 chars, under the 300 limit).
Container temp copies cleaned up afterward. **`ci:strict` exit=0** (PHPCS 0
errors, PHPStan clean, PHPUnit unit 595/595, vitest 248/248, tsc/eslint
clean). **Integration suite RE-RUN in full**: `sg docker -c "composer run
test:integration"` OK (163 tests, 826 assertions), dev sandbox tenant
"Smaily Connect test" correctly restored post-run (not MiuMjau). **Delta
security audit**: full re-audit at the release boundary (delta
`9cd41be..251a29f`) — adversarial pass on the PRO-1486 `/relay` strip (the
pure-narrowing verification the same-day register note deferred to this
pass: confirmed no bypass via case/nesting/type confusion, injection
ordering unchanged) plus a new-input-surface check on the PRO-1498/1499
catalog commits (none found — internal WP post ids + already-built catalog
objects only, no new route/external HTTP/SQL). Verdict PASS, 0 findings.
Full report `docs/audits/2026-07-21-SECURITY_DELTA_AUDIT_V381_GATE.md` +
register row in `docs/audits/INDEX.md`. **Published (orchestrator step, same
session):** `gh release create v3.8.1` on `erkkimarkus/smaily-wordpress-plugin`
— asset verified byte-identical (1 122 412 B), Latest, non-prerelease, tag on
the bump commit `251a29f`. Post-release: MiuMjau update → final Retry of the
52 stuck `catalog.delete` rows (PRO-1498's last checkbox).

Prior: 2026-07-21 (**PRO-1499 — contract synced to v1.6.0 (engine
commit `06266a8`); `tags.category_defaulted` implemented + live-walked.**
`docs/RECENGINE_API_CONTRACT.md` byte-identically synced from the engine's
main (`bin/check-contract-staleness.sh` confirms in-sync). Two additions: (1)
optional catalog tag `tags.category_defaulted` (`"true"`, omit-on-false) —
marks a row whose `category_path` is a sender-substituted placeholder (the
PRO-1491 store-default-category fallback, or a PRO-1498 delete-tombstone
force-fill) rather than real taxonomy, so the engine skips category-slug-keyed
derivation for it (engine-side skip already deployed, PRO-1500); (2) a
wording-only §6 deprecation notice for client-originated `customer_email` on
browse events — verified already fully covered by the same-day PRO-1486 strip
(`BeaconEndpoint::EVENT_FIELDS`), no further code change needed. **Plugin
follow-through (CC-8):** `CatalogPayloadBuilder::primary_category_path()`
gained an optional by-ref `$defaulted` out-param; `build()`'s `tags()` stamps
the flag only when a real (non-empty) placeholder value was actually
substituted (an unresolvable-default empty `category_path` stays unflagged —
that row fails the engine's REQUIRED-field check regardless, nothing to
flag); `ensure_valid_removal()` stamps it exactly when it force-fills a still-
blank `category_path`; `build_unresolvable()` always carries it (every field
on that tombstone is definitionally a placeholder). **Mock:** no change
needed — `tests/Integration/Fixtures/mock-rec-engine/router.php` already
captures the whole `tags` object per-SKU with no keys allowlist (PRO-1224
precedent). **Tests:** +unit assertions across the existing
`CatalogPayloadBuilderTest` fallback/removal/tombstone cases (flag present on
substituted rows, absent everywhere else — including the existing real-
category test's unchanged exact-array assertion proving omission); +assertions
in `RecEngineCatalogTest`'s PRO-1491 no-term-product upsert test and PRO-1498
force-filled-removal test, both now also checking the flag reached the wire
via `last_catalog_tags` mock introspection. **Live-walk:**
`bin/walk-pro1499-category-defaulted.cjs` (new) proves the real sandbox engine
("Smaily Connect test" tenant, confirmed not MiuMjau) accepts a no-
product_cat-term product's catalog.upsert carrying
`tags.category_defaulted:"true"` — `{"processed":1,"sent":1,"failed":0}`,
`{"http":200,"outcome":"accepted"}`. **Gates:** `npm run ci:strict` exit=0
(PHPUnit unit 595/595, vitest 248/248); `sg docker -c "composer run
test:integration"` OK (163 tests, 826 assertions — 3 more assertions than the
PRO-1486 baseline, no new test methods, only added assertions within existing
tests), sandbox tenant "Smaily Connect test" correctly restored post-run (not
MiuMjau).)

Prior: 2026-07-21 (**PRO-1486 — the `/relay` browse proxy no longer
accepts a client-supplied `customer_email`.** Linear decision recorded
2026-07-21, engine-confirmed via PRO-1490: `BeaconEndpoint::EVENT_FIELDS`
previously whitelisted `customer_email` straight through from the client POST
body with no origin check — spoofable (attach an arbitrary email to anonymous
browsing; probe another contact's profiling opt-out state by guessing
emails). No legitimate producer sends it client-side (F3-49; the JS
`enrich()` never has), and the contract explicitly supports senders omitting
identity hints, so nothing engine-side breaks. **Fix:** `customer_email`
removed from `EVENT_FIELDS` — a client-supplied value is now silently
whitelist-dropped before `attach_logged_in_identity()` (PRO-1389, the ONLY
remaining source, unchanged) or `filter_by_profiling()` ever run, so
server-side injection semantics are identical to before. **Scope caveat**
(engine team, honored in code + docs): the strip is specific to the
browse-event POST shape `/relay` handles today; a future storefront-
recommendations GET proxy that legitimately takes a `customer_email` query
param must not inherit `EVENT_FIELDS`/`validate_batch()` unmodified — flagged
in the `EVENT_FIELDS` docblock + class docblock + `docs/DECISIONS.md`
(PRO-1486 entry). **Dead-code cleanup:** `filter_by_profiling()`'s per-event
re-check for a client-supplied email DIFFERING from the server-resolved one
is removed (unreachable once the client-supplied value is stripped
upstream); the loop/counter/log structure is kept as defense-in-depth against
a hypothetical future `customer_email` producer, though it can't actually
trigger a drop in the current single-producer graph.
`attach_logged_in_identity()`'s now-unused `verified_email` return key is also
dropped. **Follow-up, not fixed here (recorded in DECISIONS + FOLLOW-UPS):**
`smaily_rec_id`/`smaily_ctx` remain in `EVENT_FIELDS` and are
client-suppliable via the same whitelist-pass-through mechanism, contrary to
F3-49's client-side-omission intent — the JS client never sends them today,
but the whitelist doesn't enforce that; a follow-up issue should evaluate
closing it the same way. **Tests:** +1 unit
(`BeaconEndpointTest::test_client_supplied_customer_email_is_stripped`), 1
unit test rewritten
(`BeaconEndpointIdentityTest::test_client_supplied_customer_email_is_stripped_and_never_checked`,
replacing the now-impossible "differing client-supplied email" scenario), 1
integration test rewritten
(`RecEngineBrowseProxyTest::test_client_supplied_customer_email_is_stripped_and_not_used_for_profiling`,
replacing the two old client-supplied-email profiling-opt-out tests — the
real opt-out path stays covered by the existing PRO-1389 logged-in-cookie
tests). **Security audit:** a register note was added to
`docs/audits/INDEX.md` for the narrowed `/relay` surface — a full re-audit
was judged not required for a narrowing (input-rejecting) change. **Gates:**
`npm run ci:strict` exit=0 (PHPCS 0 errors, PHPStan clean, PHPUnit unit
595/595, vitest 248/248, tsc/eslint clean); `sg docker -c "composer run
test:integration"` OK (163 tests, 823 assertions — one net fewer test than
the v3.8.0 baseline: two old client-supplied-email profiling tests replaced
by one new strip-proof test), sandbox tenant "Smaily Connect test" correctly
restored post-run (not MiuMjau).)

Prior: 2026-07-21 (**PRO-1498 — `catalog.delete` tombstones are now
ALWAYS force-filled and sent, never silently skipped.** MiuMjau live evidence:
51 `catalog.delete` rows failing engine validation with empty `product_url`,
+1 with empty `category_path` — a synced-then-removed product left stuck
`in_stock=true` forever (the engine has no delete-by-key; F3-39/F3-40's
original skip-on-blank-field guard was correct for a never-published
auto-draft but wrong for an already-synced product). Fix:
`CatalogPayloadBuilder::ensure_valid_removal()` force-fills a still-blank
`category_path`/`product_url` with a generic placeholder
(`'uncategorized'` / a synthetic `home_url('/?smaily_connect_removed_product=
{id}')` URL) instead of leaving it blank; `CatalogPayloadBuilder::
build_unresolvable()` builds a whole minimal tombstone from the bare id when
`wc_get_product()` fails completely (e.g. a since-deactivated gift-card
plugin's `product_type`) — wired into `CatalogHookHandler::
enqueue_delete_unresolvable()` and `CatalogBackfillJob::
enqueue_unavailable_unresolvable()`. `CatalogHookHandler::is_removable()` (the
old skip-gate) is retired. New `SkuResolver::resolve_id()` canonicalizes a bare
id (mirrors the F3-43 `woo-oi-{item_id}` order-item fallback). Delete-only,
deliberately — the live `catalog.upsert` path keeps failing loud on the same
gap (F3-39's original intent, unchanged); §3b `catalog.remove` (PRO-1230, a
hard-deleted PARENT) is a different mechanism, untouched. **Mock strictness
(folds in PRO-1492):** `tests/Integration/Fixtures/mock-rec-engine/router.php`
now rejects an empty `product_url` the same way it already rejected
`category_path` (PRO-1491/e98e092) — `docs/audits/MOCK_DIVERGENCE_AUDIT.md`
updated. Full DECISIONS.md entry (PRO-1498). **Tests:** +9 unit (2
`CatalogPayloadBuilderTest` on `build_unresolvable`, 3 on `ensure_valid_removal`,
2 rewritten `CatalogHookHandlerTest` fallback assertions + 2 new
unresolvable-product cases, 2 rewritten + 2 new `CatalogBackfillJobTest`
cases) + 2 integration (`RecEngineCatalogTest::
test_uncategorized_product_removal_is_force_filled_and_sent_not_dropped` —
real trash hook → mock engine round trip, asserts `sent=1, failed=0` for a
genuinely category-less/unresolvable-default product, mirroring the existing
upsert-side fail-loud test's fixture; and
`test_mock_rejects_empty_product_url_on_a_delete_row_like_the_live_engine` —
proves the mock's new product_url check independent of whether the plugin's
own fallback ever actually produces such a row). The deeper
"`wc_get_product()` returns null entirely" case stays unit-tested only
(mirrors the project's existing "fragile to reproduce live" judgment for the
category-less-trashed-product edge) — reproducing it live would need
corrupting a real product's WC classification, which isn't a reliable
integration fixture. **Gates:** `npm run ci:strict` exit=0 (PHPCS 0 errors,
PHPStan clean, PHPUnit unit 594/594, vitest 248/248, tsc/eslint clean);
`sg docker -c "composer run test:integration"` OK (164 tests, 822
assertions), sandbox tenant "Smaily Connect test" correctly restored post-run
(not MiuMjau). **Not released as a
version bump in this pass** — landed as plain commits on `main`, to be
bundled into a future release like the rest of the PRO-1491 catalog work was.
**Post-release follow-up (not done here):** MiuMjau's existing 52 stuck rows
were captured under the OLD blank shape before this fix shipped — the code
fix does not retroactively repair them; they need a re-drive (re-touch the
affected products, or a targeted re-backfill) once a release carrying this
fix reaches the pilot.

Prior: 2026-07-21 (**v3.8.0 — RELEASED** (gates green; built/gated by
the worker pass, published by the orchestrator the same session — see the
publication note at the end of this entry). Version bumped in all four places
(`smaily-connect.php` header + `SMAILY_CONNECT_VERSION` +
`SMAILY_CONNECT_PLUGIN_VERSION`, `package.json`, `readme.txt` Stable
tag/Changelog/Upgrade Notice) plus the three test pins (`ConstantsTest.php`,
`tests/bootstrap.php`, `tests/phpstan-bootstrap.php`), committed first
(`aea32bb`, pushed to `main`). Content since the v3.7.2 release record
(`bc7bcc9`): the PRO-1389 ongoing-session identity injection on `/relay`
(`90e2712`/`34d8c3d`/`895c7da`) and its consent-lookup dedup follow-up, a
PRO-1402 decision record, a docs refresh (`ef1b911`, PRO-1197), and the
PRO-1491 catalog fixes (default-category fallback for no-term published
products + auto-draft-skip, `e98e092`/`642eae3`/`7d3c799`/`07e4f0c`/
`04789b8`) — a MINOR bump (new functionality, not just a fix). Three
user-facing changelog items: logged-in shoppers' browsing is now linked to
their account for the whole session (resolved server-side, email never
exposed to the browser, opt-outs respected); products with no category now
sync under the store's own default category instead of being skipped; empty
"Add new product" auto-draft placeholders no longer enqueue doomed sync rows.
`npm run build:admin && npm run build:client` (client entry `dist/public/js/
sc-runtime.js`); blocks rebuilt (`composer run install-block-modules &&
composer run build`); i18n rebuild SKIPPED (confirmed via `git log
bc7bcc9..HEAD -- admin/src languages/` — zero hits; on-disk `.mo`/admin-bundle
`-et-…json` unchanged from the 3.7.2-era build). `composer install --no-dev
--optimize-autoloader` → `composer run package` → `composer install` (dev
restored). **Gate-time PCP finding, fixed same session:** the first ZIP's
`readme.txt` 3.8.0 Upgrade Notice was 368 chars, over PCP's 300-char limit
(`upgrade_notice_limit` WARNING) — same class of fix as the v3.6.0 gate;
tightened to 290 chars, content unchanged (`9cd41be`), ZIP rebuilt. Final ZIP
verified: v3.8.0 in all three version strings, required present
(`dist/admin/admin.js`, `dist/public/js/sc-runtime.js`, `blocks/*/build/*`,
`vendor/autoload.php`, `languages/smaily-connect-et.mo` + admin-bundle et
JSON, `composer.json`), dev artifacts/tests/docs/node_modules/admin-src
absent, **1 119 339 B** (vs. v3.7.2's 1 116 466 B — a ~2.7 KB increase in
line with the delta's new identity-injection + catalog-fallback code).
**PCP against the built ZIP** (unzipped to `smaily-connect-pkg` in the
wp-env `…-cli-1` container, never the bind-mounted `smaily-connect` dir;
`--slug=smaily-connect`): re-run after the upgrade-notice fix, exactly the
expected set — only the intentional `plugin_updater_detected` ERROR
(F3-35), nothing else. Container temp copies cleaned up afterward.
**`ci:strict` exit=0** (PHPCS 0 errors, PHPStan clean, PHPUnit unit
585/585, vitest 248/248, tsc/eslint clean). **Integration suite RE-RUN in
full**: `sg docker -c "composer run test:integration"` OK (162 tests, 814
assertions), dev sandbox tenant "Smaily Connect test" correctly restored
post-run (not MiuMjau). **Delta security audit**: the three PRO-1389
identity-injection commits (the auth/consent surface) were adversarially
reviewed against the release brief's explicit questions — injection gates
exclusively on WordPress core's own `wp_validate_auth_cookie()` (a forged or
expired cookie resolves to anonymous, never an attached email), the
opted-out path forwards events byte-for-byte unmodified (never dropped), the
resolved email is absent from every response/error path, and the
consent-lookup dedup narrows rather than widens the pre-existing (and
out-of-scope for this delta) `may_profile()` timing surface; PRO-1491's
catalog commits confirmed to carry no new user-input surface. Verdict PASS,
0 findings. Full report
`docs/audits/2026-07-21-SECURITY_DELTA_AUDIT_V380_GATE.md` + register row
in `docs/audits/INDEX.md`. **Published (orchestrator step, same session):**
`gh release create v3.8.0` on `erkkimarkus/smaily-wordpress-plugin` — asset
verified byte-identical (1 119 339 B), Latest, non-prerelease, tag on the
bump commit `aea32bb` per the release-tag convention. Post-release steps
tracked on the issues: MiuMjau update → PRO-1491 Retry of the old failed
catalog rows + PRO-1389 live identity verification; PRO-1481 identified-
session re-measurement window runs on post-v3.7.2 traffic.

Prior: 2026-07-21 (**PRO-1491 continuation — F3-39 REVISION (approved
by Erkki): published no-term products now get the store's own default
category name; auto-draft saves no longer enqueue catalog rows.** Two fixes
on top of the same-day root-cause investigation below (which stands
unchanged as the evidence trail). **Fix A** —
`CatalogPayloadBuilder::primary_category_path()` now falls back, when a
PUBLISHED product has zero `product_cat` terms, to the store's OWN
`default_product_cat` option: resolves that term and uses its actual NAME at
build time (never a hardcoded English literal — a localized/renamed store
gets its own term name). This is WooCommerce's own "uncategorized"
semantics, not an invented bucket, so it doesn't reverse the "connector
never makes a business-model call" principle — it forwards a value the store
itself already designates. If even the default term is unresolvable (a
genuinely broken store), the fail-loud `''` → engine-rejects behavior is
UNCHANGED — this only narrows the empirically-confirmed real case (the
MiuMjau 253 rows), it doesn't remove the guard. **Fix B** — a second,
independent root cause found during the same investigation:
`CatalogHookHandler::on_save_product()` now skips `auto-draft` status posts
(mirroring the existing `trash` early-return) — opening the WordPress "Add
product" screen creates an auto-draft placeholder (empty name/category/
price) that fires `save_post` before the merchant enters anything, which was
enqueuing a doomed catalog row every time. Plain `draft` is unchanged
(out of scope; see FOLLOW-UPS). The mock's strict empty-`category_path`
rejection (same-day earlier fix, unchanged) now guards the narrower
unresolvable-default edge instead of every no-term product.
**Tests**: unit — `CatalogPayloadBuilderTest` gained
`test_category_path_falls_back_to_store_default_category_when_product_has_
no_categories` (asserts the resolved term NAME, not "uncategorized") and
renamed the old no-fallback test to
`test_category_path_is_empty_string_when_default_category_is_unresolvable`
(same assertion, narrower scope); `CatalogHookHandlerTest` gained
`test_save_of_auto_draft_is_skipped`. Integration —
`RecEngineCatalogTest::test_uncategorized_product_upsert_is_rejected_by_the_
engine_and_marked_failed` renamed to
`test_uncategorized_product_upsert_uses_store_default_category_and_is_sent`
(now asserts `sent=1/failed=0` with `category_path==='Uncategorized'`, the
wp-env test site's real default term name) plus a new
`test_uncategorized_product_upsert_is_rejected_when_store_default_category_
is_unresolvable` (temporarily corrupts `default_product_cat` via
`update_option`/restores in a `finally`, proving the fail-loud edge still
works end-to-end against the mock). Gates: `npm run ci:strict` exit=0
(PHPCS 0 errors, PHPStan clean, PHPUnit unit `585/585` — was 583, +2; vitest
`248/248` unchanged). Integration:
`sg docker -c "composer run test:integration"` `OK (162 tests, 814
assertions)` — was 161/809, +1 test; dev sandbox tenant "Smaily Connect
test" correctly restored post-run (not MiuMjau).
Files: `includes/Smaily/RecEngine/CatalogPayloadBuilder.php`,
`includes/Integrations/WooCommerce/CatalogHookHandler.php`,
`tests/Unit/Smaily/RecEngine/CatalogPayloadBuilderTest.php`,
`tests/Unit/Integrations/WooCommerce/CatalogHookHandlerTest.php`,
`tests/Integration/RecEngineCatalogTest.php`, `docs/DECISIONS.md`,
`STATUS.md`. **Remaining**: the MiuMjau repair (retry of the 253 real
failed rows once this ships) is a human/orchestrator step, not part of this
change — see the ADDENDUM below for the mechanics (Event Log "Retry",
F3-44).)

Prior: 2026-07-21 (**PRO-1491 — MiuMjau's 253 failed `catalog.upsert`
rows (`d6_item_error field=category_path`) root-caused; mock divergence
closed, no CatalogPayloadBuilder change.** Live evidence: every failed row
had an empty `category_path`. Root cause, confirmed empirically (not just
read from code): `CatalogPayloadBuilder::primary_category_path()` returns ''
only when `get_the_terms( $id, 'product_cat' )` is genuinely empty for the
canonical product — and WooCommerce's OWN `WC_Post_Data::force_default_term()`
(hooked on the `set_object_terms` action, `class-wc-post-data.php`) re-asserts
the store's `default_product_cat` ("Uncategorized") on ANY `wp_set_object_
terms( …, array(), 'product_cat' )` clear attempt, confirmed live in wp-env
(a `WC_Product::save()` + explicit clear still healed back to
"uncategorized"). So an empty category_path is NOT "a merchant removed the
category" (that self-heals) — it only happens for a post whose `product_cat`
relationship was **never established through any `wp_set_object_terms` call
at all** (the self-heal hook never fires), e.g. a bulk-import / migration
tool that writes `wp_posts` + product meta directly, or a WPML/WCML
translation "stand-in" row created outside WC's normal product-save path.
Contract check (§3, `category_path` | YES | non-empty) confirms this is a
REQUIRED field with NO omit-on-empty allowance, matching the plugin's own
pre-existing, deliberate decision (F3-39, 2026-06-14; `primary_category_
path()`'s docblock): the builder must never invent a fallback category —
the engine's 400 is the intended merchant-data-gap signal, not a bug. That
decision stands unchanged; **no code change to CatalogPayloadBuilder**.
**Mock-divergence closed** (LESSONS §2.3/§2.4 — a real one): the integration
mock (`tests/Integration/Fixtures/mock-rec-engine/router.php`,
`/api/v1/ingest/catalog`) used to silently ACCEPT an empty/blank
`category_path`, hiding exactly the failure MiuMjau hit 253 times. It now
per-item-rejects it (`errors: [{field: 'category_path', message: 'String
must contain at least 1 character(s)'}]`), matching the live engine's D6
response byte-for-byte (message text taken from the live evidence).
`docs/audits/MOCK_DIVERGENCE_AUDIT.md`'s catalog row updated ("Mock now:
enforced (PRO-1491)"). **Tests**: 1 new unit test
(`CatalogPayloadBuilderTest::test_category_path_is_empty_string_with_no_
fallback_when_product_has_no_categories` — pins '' stays '', never a
fallback); 1 new integration test
(`RecEngineCatalogTest::test_uncategorized_product_upsert_is_rejected_by_
the_engine_and_marked_failed` — a fixture built via raw `wp_insert_post()` +
meta, bypassing `WC_Product::save()` on purpose so the self-heal never
fires, reproducing the real MiuMjau shape; asserts the flusher marks it
`failed`, never silently `sent` nor silently dropped). **Recovery path for
the 253 MiuMjau rows** (code-verified, not yet executed — a post-release
human/orchestrator step): `IngestFlusher::row_to_object()` loads the product
FRESH via `wc_get_product()` and rebuilds the payload at EVERY send,
including a retry (F3-44 holds for catalog rows) — so once each affected
product is given a real `product_cat` term in wp-admin, using the Event Log's
existing "Retry" on the failed rows is sufficient; a full catalog re-backfill
is NOT required (though it would also work). Identifying which 253 products
need a category (via the stored `sent_payload`/sku on each failed row,
F3-44) and assigning one is the merchant/human step this doesn't automate.
Gates: `ci:strict` exit=0 (PHPCS 0 errors, PHPStan clean, PHPUnit unit
583/583 incl. the 1 new, vitest 248/248 unchanged). Integration:
`sg docker -c "composer run test:integration"` OK (161 tests, 809 assertions,
up from 160/804 — the 1 new PRO-1491 case), dev sandbox tenant "Smaily
Connect test" correctly restored post-run.
Files: `tests/Integration/Fixtures/mock-rec-engine/router.php`,
`tests/Integration/RecEngineCatalogTest.php`,
`tests/Unit/Smaily/RecEngine/CatalogPayloadBuilderTest.php`,
`docs/audits/MOCK_DIVERGENCE_AUDIT.md`, `docs/DECISIONS.md`, `STATUS.md`.)

Prior: 2026-07-21 (**PRO-1197 — docs currency refresh: ARCHITECTURE.md
/ API.md brought current with everything that landed since the 2026-07-13
DEVELOPER.md touch-up** (`git log 700d870..HEAD`). No rewrite — a targeted
pass fixing every claim the delta made stale, per Erkki's scope correction
(the three docs already exist; FAQ/TROUBLESHOOTING stays deliberately
deferred, untouched). Changes: ARCHITECTURE.md §4 "Storefront pieces" —
point 1 (browse beacon) now notes `cart_add`/`cart_remove` resolve their sku
server-side via `Support\SkuResolver` from a proxy-internal `product_id`
(PRO-1390, closing the raw-merchant-SKU collision gap); point 2 (attribution
capture) now describes BOTH the pre-existing server-side `LandingCapture` AND
the browser-side `RecEngineClient.captureUrlParams()` added consent-
independently by PRO-1388 (the MiuMjau full-page-cache case where PHP never
runs on a landing hit); point 3 (identity merge) now covers BOTH the
pre-existing `wp_login` `/identity/merge` call AND the PRO-1389 ongoing-
session server-side `customer_email` injection in `BeaconEndpoint`. API.md
§1.1's `/relay` defense-layer list reordered/expanded to match the real code
path (PRO-1446's batch-cap-before-resolve ordering, PRO-1390's cart-sku
resolution step, PRO-1389's identity-injection step before the profiling
gate); §4's consent-order paragraph now notes `captureUrlParams()` runs
before consent resolution; §6's contract pointer now names the v1.5.0 §14
notifications-ingest addition (PRO-1447, no plugin caller yet). DEVELOPER.md
reviewed against the same delta — no edit needed (only a version bump touched
build/test/release-relevant files in the window). `docs/INDEX.md` rows +
"Last reviewed" note updated to record the refresh. Verified every touched
claim against the actual code (`BeaconEndpoint.php`, `beacon-core.ts`,
`rec-engine-client.ts`, `StorefrontBeacon.php`), not just the commit messages.
`ci:strict` exit=0 (docs-only change; no code touched). Files:
`docs/ARCHITECTURE.md`, `docs/API.md`, `docs/INDEX.md`, `STATUS.md`.)

Prior: 2026-07-21 (**PRO-1389 — ongoing-session browse identity:
server-side email injection in the `/relay` proxy** (design approved by
Erkki 2026-07-21). `IdentityHookHandler` only binds identity on `wp_login`,
so a customer who stays logged in browsing forever never got identity
attached to their browse events — `StorefrontBeacon`'s own docblock flagged
this as a deferred enhancement. `BeaconEndpoint::attach_logged_in_identity()`
now closes it: after the abuse/rate-limit filtering and before the D6 send,
it resolves the visitor server-side via `resolve_logged_in_email()` —
`wp_validate_auth_cookie( '', 'logged_in' )` against the real WP `logged_in`
auth cookie, deliberately NOT a page-embedded REST nonce (the beacon sends
none, and a page-embedded nonce breaks under full-page caching — the
MiuMjau reality, PRO-1388) — and attaches `customer_email` (contract §6) to
every event in the batch actually forwarded. The client (`enrich()`) still
NEVER sends `customer_email` (F3-49's data-minimization is unchanged — this
is the one sanctioned server-side exception); the email never reaches the
JS blob or the `/relay` response. Consent does not weaken: event existence
stays gated on the JS marketing-consent gate alone; injection additionally
checks the (a).1 `ProfilingConsent` gate for the resolved email BEFORE
attaching it — an opted-out contact's event forwards unchanged (still
anonymous), never dropped. Wire-shape verified before coding: contract §6
already lists `customer_email` ("Identity hint (if user is logged in)") and
`BeaconEndpoint::EVENT_FIELDS` already whitelisted it (unused until now); the
mock's `has_identity`/D6 sub-count logic already read it too. One mock gap
found and fixed in the same pass (CC-8): the mock's `last_browse_events` test
introspection projection only carried `event_id`/`smaily_visitor_token`/`sku`
— `customer_email` was silently dropped from that projection (though it WAS
read for the `with_customer_match` sub-count), which masked the new field in
a first integration run; added it (omitted entirely when absent, not as an
empty string, so `assertArrayNotHasKey` stays meaningful).
Tests: 6 new unit tests (`tests/Unit/REST/BeaconEndpointIdentityTest.php`,
Brain\Monkey + a protected `resolve_logged_in_email()` seam mirroring
`LandingCaptureTest`'s `headers_already_sent()` pattern) covering
logged-in+consenting attach, anonymous no-attach, opted-out
forward-unchanged-not-dropped, a gate-present-but-not-opted-out control, the
response never carrying the email, and a multi-event batch all getting the
same email. 3 new integration tests in `RecEngineBrowseProxyTest.php` drive
the REAL cookie-validation path end-to-end (no doubled seam): a real WP user
+ a real `logged_in`-scheme auth cookie value captured via the
`set_logged_in_cookie` action (fired before any header write) and installed
into `$_COOKIE`, exactly as a browser would present it. `ci:strict` exit=0
(PHPCS 0 errors, PHPStan clean, PHPUnit unit 580/580 incl. the 6 new, vitest
248/248, tsc/eslint clean — JS untouched). Integration: `sg docker -c "bash
bin/run-integration-tests.sh"` OK (160 tests, 804 assertions, up from 157/791
— the 3 new PRO-1389 cases), dev sandbox tenant "Smaily Connect test"
correctly restored post-run. Docs updated in the same pass: DECISIONS.md
(new PRO-1389 entry, explicit ADDENDUM to F3-49 — F3-49 not reversed),
CLAUDE.md (F3-49 section addendum), `docs/DATA_MODEL_GDPR.md` +
`docs/site/index.html` (EN+ET both) — the "browse carries no email" claim
updated to note the logged-in, non-opted-out exception. Live end-to-end
verification on a real store/engine (does a real logged-in shopper's browse
event actually reach the live engine with `customer_email`) is a human
acceptance item — not yet done. Files: `includes/REST/BeaconEndpoint.php`,
`includes/Integrations/WooCommerce/StorefrontBeacon.php`,
`tests/Unit/REST/BeaconEndpointIdentityTest.php` (new),
`tests/Integration/RecEngineBrowseProxyTest.php`,
`tests/Integration/Fixtures/mock-rec-engine/router.php`, `docs/DECISIONS.md`,
`CLAUDE.md`, `docs/DATA_MODEL_GDPR.md`, `docs/site/index.html`.)
**Follow-up (quality-review efficiency finding, same day):** `attach_logged_in_
identity()` now returns the resolved email's already-checked `may_profile()`
decision, and `filter_by_profiling()` reuses it for matching events instead of
re-checking each one — up to 101 consent-transient lookups per batch collapses
to 1 (differing client-supplied emails still get their own per-event check,
unchanged); 2 new unit tests pin the call count, `ci:strict` + the
`RecEngineBrowseProxyTest` integration filter stayed green, no behavior change.

Prior: 2026-07-21 (**PRO-1445 — StorefrontBeacon product-page `sku`
resolution now unit-tested** (closes the pre-existing gap called out in the
PRO-1390 record below). Investigation: the integration-harness limitation
(plain `TestCase`, no `WP_UnitTestCase`/`go_to()`, can't drive `is_product()`)
only blocks testing WHICH page type fires — the product→canonical-key
resolution itself (`Support\SkuResolver::resolve()` + `CatalogPayloadBuilder::
primary_category_path()`) is a pure function of a `WC_Product` object and
doesn't touch any conditional tag, so it's a legitimate unit-test seam.
Extracted `StorefrontBeacon::page_context()`'s product branch into a new
public `product_context( \WC_Product $product ): array` method (behavior-
identical — `page_context()` now calls it via `array_merge`), and added
`tests/Unit/Integrations/WooCommerce/StorefrontBeaconTest.php` (3 tests,
`fake_product`/`WC_Product` shim pattern mirroring
`CatalogPayloadBuilderTest`) asserting the returned `sku` is always
`woo-{id}` even when the fake product carries a merchant SKU shaped like the
PRO-1390 live evidence (an EAN) — the exact bug class a regression here would
reproduce. Updated the CLAUDE.md "Browse browser-timing is NOT live-walk-
covered" note to record the split (conditional-tag branching still manual/
pilot-only; the key-resolution part is now unit-covered). `ci:strict`
exit=0 (PHPCS 0 errors, PHPStan clean, PHPUnit unit 574/574 incl. the 3 new,
vitest 248/248, tsc/eslint clean). Integration suite re-run: `sg docker -c
"bash bin/run-integration-tests.sh"` OK (157 tests, 791 assertions), dev
sandbox tenant "Smaily Connect test" correctly restored post-run (not
MiuMjau) — unaffected, since the existing `StorefrontBeaconTest` integration
test (the `other`-default case) is unchanged. Files:
`includes/Integrations/WooCommerce/StorefrontBeacon.php`,
`tests/Unit/Integrations/WooCommerce/StorefrontBeaconTest.php`, `CLAUDE.md`.)

Prior: 2026-07-21 (**v3.7.2 — RELEASED** (gates green; built/gated by the
worker pass, published by the orchestrator the same session — see the
publication note at the end of this entry). Version bumped in all four places
(`smaily-connect.php` header + `SMAILY_CONNECT_VERSION` +
`SMAILY_CONNECT_PLUGIN_VERSION`, `package.json`, `readme.txt` Stable
tag/Changelog/Upgrade Notice) plus the three test pins (`ConstantsTest.php`,
`tests/bootstrap.php`, `tests/phpstan-bootstrap.php`), committed first
(`bc7bcc9`, pushed to `main`). Content since the v3.7.1 release record
(`f470faf`): the PRO-1388 consent-independent browser-side attribution
capture fix + its tests (`6d8bd6d`/`f2ffd50`), the PRO-1447 contract sync to
v1.5.0 (`ea76f8d`, doc-only), and the PRO-1436 PCP-suppression comments
(`5f9b031`, comment-only) — the only user-facing changelog item is the
attribution-capture fix. `npm run build:admin && npm run build:client`
(client entry `dist/public/js/sc-runtime.js`); blocks built (`composer run
install-block-modules && composer run build`); i18n rebuild SKIPPED (no
`admin/src`/`.po` changes since v3.7.1, and the on-disk `.mo`/admin-bundle
`-et-…json` confirmed still current from the 3.7.1 build). `composer install
--no-dev --optimize-autoloader` → `composer run package` → `composer
install` (dev restored). ZIP verified: v3.7.2 in all three version strings,
required present (`dist/admin/admin.js`, `dist/public/js/sc-runtime.js`,
`blocks/*/build/*`, `vendor/autoload.php`, `languages/smaily-connect-et.mo`
+ the admin-bundle et JSON), dev artifacts/tests/docs/node_modules/admin-src
absent, `composer.json` present, **1 116 466 B** (vs. v3.7.1's 1 114 299 B —
a ~2.2 KB increase in line with the delta's new beacon-core/rec-engine-client
code + contract doc). **PCP against the built ZIP** (unzipped to
`smaily-connect-pkg` in the wp-env `…-cli-1` container, never the
bind-mounted `smaily-connect` dir; `--slug=smaily-connect`): exactly the
expected set — only the intentional `plugin_updater_detected` ERROR (F3-35),
nothing else. The `due_rows()` method in `CartSessionStore.php` (same
`{$this->table_name()}` interpolation pattern as the sites PRO-1436
suppressed) was specifically checked and did NOT get flagged by PCP.
Container temp copies cleaned up afterward. **`ci:strict` exit=0** (PHPCS 0
errors, PHPStan clean, PHPUnit unit 571/571, vitest 248/248, tsc/eslint
clean). **Integration suite RE-RUN in full**: `sg docker -c "composer run
test:integration"` OK (157 tests, 791 assertions), dev sandbox tenant
"Smaily Connect test" correctly restored post-run (not MiuMjau). **Delta
security audit**: the two PRO-1388 beacon commits (the consent surface) were
adversarially reviewed — `captureUrlParams()` still writes only the three
attribution cookies, creates no session and sends nothing pre-consent, no new
injection/XSS surface, cookie flags sane; verdict PASS, 0 findings. Full
report `docs/audits/2026-07-21-SECURITY_DELTA_AUDIT_V372_GATE.md` + register
row in `docs/audits/INDEX.md`. **Published (orchestrator step, same
session):** `gh release create v3.7.2` on `erkkimarkus/smaily-wordpress-plugin`
— asset verified (1 116 466 B), Latest, non-prerelease, tag on the bump commit
`bc7bcc9` per the v3.7.1 convention. **PRO-1450 resolved in the same pass:**
the `v3.7.0` tag force-repointed `742f3b8` → `367c304` (its bump commit,
matching the convention); the v3.7.0 GH release re-verified intact afterwards
(asset present, still public, not draft/prerelease). MiuMjau updated to
v3.7.2 the same day (Erkki) — the PRO-1388 identified-session re-measurement
awaits post-release traffic.

Prior: 2026-07-21 (**PRO-1436 — suppressed the 4 false-positive PCP
warnings from the PRO-1195 abandoned-cart code, gate-reviewed at v3.7.0/
v3.7.1.** `CartAbandonmentSweeper.php:78` (`self::FILTER_MAX_AGE` —
`DynamicHooknameFound`, PCP can't resolve a class-constant hook name) got the
same `phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.
DynamicHooknameFound` comment already used at the 3.2.0 gate
(`ContactLanguageResolver.php`). `CartSessionStore.php:83,302,321`
(`UnescapedDBParameter` — PCP's `PluginCheck.Security.DirectDB.
UnescapedDBParameter` sniff) each got a narrow `phpcs:ignore` stating the
table name is `$this->table_name()`, a hardcoded internal constant (never
user input), and every real value is `$wpdb->prepare()`d. No behavior change,
comment-only diff; `phpcbf` re-aligned one unrelated assignment the comment
insertion displaced. Verified against a freshly built ZIP in the wp-env
`…-cli-1` container (`smaily-connect-pkg`, `--slug=smaily-connect`): PCP now
shows **only** the intentional `plugin_updater_detected` (F3-35) — the 4
PRO-1436 warnings are gone, nothing new appeared. `ci:strict` exit=0 (PHPCS 0
errors, PHPStan clean, PHPUnit unit 571/571, vitest 248/248, tsc/eslint
clean). Integration suite not re-run (comment-only PHP diff, no behavior
change).

Prior: 2026-07-17 (**PRO-1447 — contract re-synced byte-identical to
v1.5.0 (engine `3316261`, md5 `5c2aafa8…`).** Doc-only delta since our
`945b7ad`/v1.4.1 sync: MINOR bump (PRO-1438 Phase 2) adds §14 `POST
/api/v1/notifications/ingest` — the external HTTP ingest path for
Notifications 2.0 (Connect plugin / Smaily core / future services push
events into the merchant console notification drawer), plus the matching
TOC entry, rate-limit table row, and a new `notifications_ingest` key on the
setup-exchange endpoints map. CC-8 conformance verified: purely **additive**
— no existing wrapper key, required field, enum, or field was removed or
changed shape; confirmed via `diff` against the prior copy before syncing.
No plugin code or mock change made or needed — §14 has no caller yet (no
plugin/Smaily-core producer exists at lock time per the engine's own
changelog entry); this is a "documented ahead of any integration" sync.
Gates: `bash bin/check-contract-staleness.sh` green (`OK: … byte-identical
with engine main … engine commit 331626188a47b841bb4321aa511d8037baa838e2`).
Prior:
**PRO-1388 — browser-side attribution capture made
consent-INDEPENDENT.** Follow-up to the same-day audit below: a live probe of
a `?smaily_vt=...` MiuMjau landing showed no `Set-Cookie` at all, because
MiuMjau serves storefront pages from a full-page cache — PHP (and
`LandingCapture`) never runs on most landing hits, so the server-side fix
audited earlier today doesn't reach those requests. `RecEngineClient.
captureUrlParams()` (`public/js/lib/rec-engine-client.ts`) no longer gates on
consent — it now runs unconditionally, called from `beacon-core.ts`'s
`init()` BEFORE consent is resolved. Scope stayed narrow: this method writes
only the three attribution cookies (visitor/rec_id/context) and never creates
the anonymous session cookie or sends anything — `ensureSession()`,
`track()`/`flush()`, and cart-listener attachment are unchanged and remain
fully consent-gated. `LandingCapture` (F3-46) is untouched — it stays as
defense-in-depth for JS-disabled visitors on a cache-miss hit. New vitest
cases: capture-without-consent still writes the cookie + strips the URL
(`rec-engine-client.test.ts`), and end-to-end through `init()` — captured
pre-consent with no session/send, then a later consent grant sends an event
carrying the pre-consent `smaily_visitor_token` (`beacon-core.test.ts`). Full
decision + rationale in `docs/DECISIONS.md` PRO-1388 (updated in the same
commit); merchant docs site (`docs/site/index.html`, EN+ET) tweaked — the
Campaign Intelligence attribution bullet no longer claims "server-side" as
the sole mechanism. `ci:strict` green (JS-only diff; no PHP touched, so
`test:integration` not re-run).

Prior: 2026-07-17 (**PRO-1388 — AUDITED, no code change needed:
the `smaily_vt` capture-timing race is already closed.** The engine team
(PRO-1382) reported that `beacon-core.ts`'s client-side, consent-gated
`captureUrlParams()` loses the `?smaily_vt=...` param when a visitor decides
the cookie-consent banner on a later page than the landing (MiuMjau: 373
email clicks → 7 identified customers). Erkki's decision was to capture
`smaily_vt` server-side, consent-independent, in `LandingCapture`. Code
audit found this was **already implemented** by F3-46 (`211395a`,
2026-06-26, shipped v3.1.0+) — `LandingCapture::resolve()`/`capture()`
already writes `smaily_vt` into the `smaily_rec_uid` cookie on
`template_redirect`, gated only on `is_connected()` +
`smaily_connect_capture_attribution`, never on consent; the JS
`RecEngineClient.enrich()` reads that cookie at `track()`-time regardless of
when consent was granted. Existing tests already cover exactly this
scenario (`LandingCaptureTest::test_captures_full_link_into_config_named_cookies`,
`rec-engine-client.test.ts`'s `'carries smaily_visitor_token from the
visitor cookie when present'`). No plugin diff — superseded same day by the
entry above once the "open question" was live-probed and answered.
`ci:strict` / integration not re-run (no code touched).

Prior: 2026-07-17 (**PRO-1341 — v3.7.1 RELEASED.** Full local
build/verify/release sequence run after the version-bump commit `c25a4bb`
(pushed to `main`): `npm run build:admin && npm run build:client` (client
entry confirmed `dist/public/js/sc-runtime.js`); blocks built (`composer run
install-block-modules && composer run build`); i18n rebuild SKIPPED (no
`admin/src`/`languages` changes in the `a2326df..HEAD` delta, and the
`.mo`/admin-bundle `-et-…json` on disk were still the ones built for the
3.7.0 cut hours earlier); `composer install --no-dev --optimize-autoloader` →
`composer run package` → `composer install` (dev restored). ZIP verified:
v3.7.1 in all three version strings, required present (`dist/admin/admin.js`,
`dist/public/js/sc-runtime.js`, `blocks/*/build/*`, `vendor/autoload.php`,
`languages/smaily-connect-et.mo` + the admin-bundle et JSON), dev artifacts/
tests/docs/node_modules/admin-src absent, `composer.json` present,
1 114 299 B (vs. v3.7.0's 1 110 616 B — a ~3.7 KB increase in line with the
delta's new `RecEngineBrowseProxyTest` fixtures/code, no `blocks/node_modules`
leak). **PCP against the built ZIP** (unzipped to `smaily-connect-pkg` in the
wp-env `…-cli-1` container via `/tmp`, never the bind-mounted `smaily-connect`
dir; `--slug=smaily-connect`): exactly the expected set — the intentional
`plugin_updater_detected` ERROR (F3-35) + the same 4 PRO-1436 false-positive
WARNINGs from the cart code (`CartAbandonmentSweeper.php:78`
`DynamicHooknameFound`, `CartSessionStore.php:83,302,321`
`UnescapedDBParameter` ×3) — nothing new. Container temp copies cleaned up
afterward. **`ci:strict` exit=0** (PHPCS 0 errors, PHPStan no errors, PHPUnit
unit 571/571, vitest 245/245, tsc/eslint clean) run after the bump commit to
confirm the pins. Integration suite not re-run for this gate specifically —
the `RecEngineBrowseProxyTest`/`BeaconEndpointTest` changes in this delta were
already integration-proven the same day at the PRO-1446 fix commit
(`sg docker -c "composer run test:integration"` 157/157, sandbox tenant
correctly restored). **Released via `gh release create v3.7.1
smaily-connect.zip --repo erkkimarkus/smaily-wordpress-plugin --target main
--title "v3.7.1"`** — non-prerelease, confirmed **Latest**; asset
byte-verified (1 114 299 B, matches the local build exactly).
[Release](https://github.com/erkkimarkus/smaily-wordpress-plugin/releases/tag/v3.7.1).

Prior: 2026-07-17 (**PRO-1341 — v3.7.1 version bump PREPARED**
(`smaily-connect.php`, `package.json`, `readme.txt` Stable tag/Changelog/
Upgrade Notice, the three test version-pins). Content since the v3.7.0 release
(effective baseline `a2326df`, the last commit of the 3.7.0 release — the
published `v3.7.0` git tag itself points one commit earlier at `742f3b8`, a
pre-existing tag-placement anomaly from that cut; not touched here, see
FOLLOW-UPS): PRO-1390 browse `cart_add`/`cart_remove` now key on the canonical
`woo-<id>` instead of the raw merchant SKU (`674c04c`) + its live-walk
verification (`d091e72`); PRO-1342 removed a bogus uninstall.php legacy-option
entry that was actually the cart table-name suffix, a harmless no-op
(`bd72c58`); a docs-wording correction on an earlier audit's overstated
closure claim (`a0a86ac`); the v3.7.1 gate delta security audit — 1 HIGH,
release-blocking (`490792e`) — and its fix, `PRO-1446`: `/relay`'s
`resolve_cart_product_skus()` now runs after a pure size-cap check
(`size_guard()`) so an oversized batch is rejected before any
`wc_get_product()` lookup, closing the DoS path (`5ee1366`), independently
re-verified adversarially (`76e9736`, `0ea25d9`). i18n: no admin/src or
languages changes in this delta (`git diff a2326df..HEAD -- admin/src
languages` empty) and the `.mo`/`-et-…json` artifacts on disk are still the
ones built for the 3.7.0 cut this morning — `bin/build-i18n.sh` SKIPPED per
the CLAUDE.md rule (nothing to regenerate). Build/package/PCP/ci:strict/
GH-release steps follow; this note is updated again once the release is
actually cut and verified.

Prior: 2026-07-17 (**PRO-1446 — FIXED the v3.7.1 gate's release-blocking
HIGH finding: `/relay` cart-sku resolution ran unbounded before the batch-size
cap.** `BeaconEndpoint::handle()` (`5ee1366`) now runs a cheap, pure size check
(`size_guard()`, extracted out of `validate_batch()`, which now delegates to
it) on the raw `events` array **before** `resolve_cart_product_skus()`'s
per-event `wc_get_product()` loop — so an oversized batch is rejected with the
same `400`/`"Batch exceeds the 100-event cap."` it always got, but before any
DB-backed lookup runs; the resolve loop can never execute over more than the
100-event cap. Valid (≤100-event) `cart_add`/`cart_remove` batches are
unaffected — resolution still runs before `validate_batch()`'s field whitelist
strips the proxy-internal `product_id`, so `woo-<id>` resolution is unchanged
(existing PRO-1390 unit/integration tests stayed green). New regression test
`RecEngineBrowseProxyTest::test_oversized_batch_is_rejected_before_any_product_lookup`
sends a 101-event batch and asserts, via a `woocommerce_product_class` filter
counter, zero `wc_get_product()` calls and a 400 with the engine never
contacted. `ci:strict` green (PHPCS 0 errors, PHPStan clean, PHPUnit unit 571,
vitest 245) and `sg docker -c "composer run test:integration"` green (157/157,
sandbox tenant `Smaily Connect test` correctly restored, not MiuMjau). Audit
report disposition + `docs/audits/INDEX.md` row updated to FIXED. **v3.7.1 may
now proceed** once the rest of the release-gate checklist (PCP against the
built ZIP, etc.) is run. **Independently re-verified (adversarial pass,
2026-07-17, Claude/Fable 5): no bypass of the cap, no remaining disproportionate
per-event cost under it, the regression test would genuinely fail on a
reverted ordering, and no error-shape drift from the refactor — Finding 1 holds
fixed.** Full detail:
[`docs/audits/2026-07-17-SECURITY_DELTA_AUDIT_V371_GATE.md`](docs/audits/2026-07-17-SECURITY_DELTA_AUDIT_V371_GATE.md).)

Prior: 2026-07-17 (**v3.7.1 gate delta security audit — 1 HIGH,
release-blocking.** Scope: `a2326df..HEAD` (the v3.7.0 tag to now — PRO-1390
`/relay` cart-sku fix + 3 trivial doc/cleanup commits). Finding: in
`BeaconEndpoint::handle()`, the new `resolve_cart_product_skus()` (added by
`674c04c`) calls `wc_get_product()` per event over the FULL raw `events`
array **before** `validate_batch()`'s `MAX_EVENTS=100` cap runs — on the
plugin's one public, unauthenticated route. A single crafted POST with a
large `events` array (well within default body-size limits; the fixed-window
rate limiter only throttles request count, not events-per-request, and does
nothing on the FIRST request) forces tens of thousands of DB-backed lookups
before the batch is rejected as oversized — a real, cheap, unauthenticated
DoS/resource-exhaustion path that did not exist before PRO-1390. **Do not tag
v3.7.1 until this is fixed** (reorder so the size/shape cap runs before the
per-event resolve loop) and re-verified. Everything else in the delta
(PRO-1342 `uninstall.php` cleanup, the live-walk record, the docs-wording
correction) is clean/trivial. Full detail:
[`docs/audits/2026-07-17-SECURITY_DELTA_AUDIT_V371_GATE.md`](docs/audits/2026-07-17-SECURITY_DELTA_AUDIT_V371_GATE.md).
No code changed by this audit — it is a finding, not a fix.)

Prior: 2026-07-17 (**docs correction — the 2026-07-16 delta-audit
report (item 14) and its `docs/audits/INDEX.md` row overstated closure: only
Info finding #2 (cart-PII docs gap) from the 2026-07-13 audit was closed by
that delta (PRO-1343/PRO-1194/PRO-1405); finding #1 (the bogus `uninstall.php`
legacy-options entry, see the PRO-1342 entry directly below) was fixed
separately. Wording corrected in both docs; no code change.)

Prior: 2026-07-17 (**PRO-1342 — removed the bogus `uninstall.php`
legacy-options entry.** The 2026-07-13 delta audit's Info finding #1: `$legacy_
options` (deleted via `delete_option()`) contained `'smaily_connect_abandoned_
carts'`, which is actually the legacy CART **TABLE** suffix
(`integrations/woocommerce/cart.class.php::ABANDONED_CART_TABLE_NAME` /
`Migration\LegacyCartDrain::LEGACY_TABLE_SUFFIX`), not an option name —
`delete_option()` on it was a harmless no-op (grep-confirmed: no code ever
writes an option by that name). Fix: removed the entry from `uninstall.php`'s
`$legacy_options`; no replacement was needed since no such option exists — the
real abandoned-cart options (`smaily_connect_abandoned_cart_cutoff`/`_status`)
were already listed separately. **Table-drop behavior is unchanged by design**
(DECISIONS.md PRO-1195: the legacy cart table is deliberately kept, not
dropped, at uninstall — "safe rollback; schema removal is a later one-way
door") — this fix touches only the dead option-list entry. No test previously
pinned the full `$legacy_options` array content (`UninstallCleanupTest` only
source-pins specific option/prefix constants), so none was added — matches
existing test-coverage pattern. `ci:strict` exit=0 (PHPUnit unit 571, vitest
245); integration suite not re-run (delta is `uninstall.php` + docs only, no
runtime path affected). Updated the 2026-07-13 audit report's finding-1
disposition to FIXED and the `docs/audits/INDEX.md` register row's inline
outcome text to match. Files: `uninstall.php`,
`docs/audits/2026-07-13-SECURITY_QUALITY_RE_AUDIT_PRO1195_CART_REWRITE.md`,
`docs/audits/INDEX.md`.)

Prior: 2026-07-17 (**PRO-1390 live-walk verification — CONFIRMED against
the real sandbox engine.** The dev wp-env held a live connection to the
"Smaily Connect test" sandbox tenant (restored earlier by the integration-test
snapshot guard) — checked non-secret options (`base_url=intelligence.smaily.com`,
`tenant_name=Smaily Connect test`, `is_connected=1`) before sending anything;
tenant was NOT MiuMjau, so the hard safety gate cleared. Ran the full
`RECENGINE_LIVE=1 node bin/walk-3.4-browse.cjs` — all 14 checks PASS (LIVE OK)
— proving the browse pipeline still works end-to-end live; this walk predates
PRO-1390 so it sends `sku` directly and doesn't exercise the new
`product_id`-resolution path. Added one targeted live check (temp `wp
eval-file`, not committed) that dispatches a `cart_add` event through the real
`/relay` proxy carrying `product_id` (no `sku`, mirroring the real JS) for an
EXISTING dev-site product (id 4334) whose merchant SKU
(`GDPR-f213d142-…`) is deliberately NOT in `woo-<id>` shape, and captured the
exact JSON POSTed to the engine's `ingest/browse` endpoint via the
`http_api_debug` hook. Result: the engine-bound event carried
`sku = "woo-4334"` (not the merchant SKU), and the engine accepted it
(`200 {"processed":1,"errors":[]}`). Confirms the PRO-1390 fix
(`BeaconEndpoint::resolve_cart_product_skus`) end-to-end against the real
sandbox — not just the mock. Residue: the walk's + targeted check's browse
events (+1 seeded customer `walk-browse-*@example.test`) landed in the
sandbox tenant only — expected/fine per the walk's own convention; no WC
entities created or left behind (used an existing product, read-only). No
code changed by this verification pass.)

Prior: 2026-07-17 (**PRO-1390 — browse cart_add/cart_remove now key on
the canonical `woo-<id>`, not the merchant SKU.** Engine prod evidence
(MiuMjau) showed `browse_events.sku` arriving raw for `product_view`/
`cart_add` (e.g. `aatc-20-1`, an EAN `4022858617724`) — only 6% of
`product_view` rows joined to the catalog. Investigation found `product_view`
already resolves correctly (`StorefrontBeacon::page_context()` has called
`Support\SkuResolver::resolve()` since PRO-1224, 8fa04f5) — the live bug was
`cart_add`/`cart_remove` only: `beacon-core.ts`'s `attachCartListeners` read
the WC AJAX button's `data-product_sku` (WooCommerce's own raw merchant-SKU
attribute). Fix: the JS now reads `data-product_id` instead (WC's
add-to-cart.js won't even fire the AJAX call without one, so it's always
present) and sends it as a new **proxy-internal** `product_id` field — never
forwarded to the engine (not in `BeaconEndpoint::EVENT_FIELDS`). A new
`BeaconEndpoint::resolve_cart_product_skus()` resolves it server-side via
`wc_get_product()` + `Support\SkuResolver::resolve()` (same resolver as
catalog/orders, incl. multilingual canonicalization — a variation keys on its
own id, matching catalog) into `sku`, called before `validate_batch()` in
`handle()`. An unresolvable `product_id` (e.g. a deleted product) drops `sku`
rather than forwarding a guessed value — logged once per batch via
`DebugLog`, never a silent wrong-key send. Tests: +1 PHP unit
(`product_id` dropped by the whitelist even on a hand-crafted request), +6
PHP integration (`RecEngineBrowseProxyTest` — cart_add/cart_remove resolve to
`woo-<id>` and NOT the merchant SKU seeded on the test product, a variation
keys on its own id not the parent, an unresolvable id drops `sku`,
`product_view` is unaffected/unchanged), +3 vitest (`beacon-core.test.ts`
cart listeners now assert `product_id` not `sku`, incl. the jQuery
number-vs-string `.data()` coercion case; `rec-engine-client.test.ts`
`product_id` passthrough). `ci:strict` exit=0 (PHPUnit unit 571, vitest 245).
Integration green: `sg docker -c "bash bin/run-integration-tests.sh --filter
RecEngineBrowseProxyTest"` 15/15, then the full
`sg docker -c "composer run test:integration"` 156/156 (snapshot guard
restored the sandbox `Smaily Connect test` tenant afterward). **No live-walk
run** — `bin/walk-3.4-browse.cjs` needs `RECENGINE_LIVE=1` + a fresh SANDBOX
setup-token, which this pass didn't have; the mock-engine integration proof
above covers the wire shape (mock now also projects `sku` in
`last_browse_events` for this). Human acceptance / next live-walk: confirm
against the real sandbox engine that a `cart_add` sent from a live storefront
carries `sku = woo-<id>`. Out of scope (unchanged, pre-existing): `wishlist_*`
events have no JS producer yet; `StorefrontBeaconTest` still doesn't assert
the product_view `sku` branch (a pre-existing gap, not introduced here).
Files: `includes/REST/BeaconEndpoint.php`, `public/js/beacon-core.ts`,
`public/js/lib/rec-engine-client.ts`,
`tests/Integration/Fixtures/mock-rec-engine/router.php` (added `sku` to the
`last_browse_events` projection), `tests/Unit/REST/BeaconEndpointTest.php`,
`tests/Integration/RecEngineBrowseProxyTest.php`,
`public/js/beacon-core.test.ts`, `public/js/lib/rec-engine-client.test.ts`.)

Prior: 2026-07-17 (**PRO-1341 — v3.7.0 RELEASED.** Full local
build/verify/release sequence run end-to-end after the version bump (below):
`npm run build:admin && npm run build:client` (confirms the client entry name
is `dist/public/js/sc-runtime.js`, not `beacon.js`); blocks built
(`composer run install-block-modules && composer run build`); i18n rebuilt via
`bash bin/build-i18n.sh` inside the wp-env CLI container (PRO-1430 signup-guide
strings — only `#:` reference-line refresh landed in `.pot`/`-et.po`, no
msgid/msgstr change, committed separately as `39c606a` so `package:hash`
stamped clean); `composer install --no-dev --optimize-autoloader` →
`composer run package` → `composer install` (dev restored). **ci:strict
exit=0** (PHPCS 0 errors, PHPStan clean, PHPUnit unit 570, vitest 244,
tsc/eslint clean) run once after the version-bump commit to confirm the pins.
ZIP verified: clean build-hash `39c606a`, v3.7.0 in all three version strings,
required present (`dist/admin/admin.js`, `dist/public/js/sc-runtime.js`,
`blocks/*/build/*`, `vendor/autoload.php`, `languages/smaily-connect-et.mo` +
the admin-bundle et JSON), dev artifacts/tests/docs/node_modules/admin-src
absent (grep-confirmed zero matches), 1 110 616 B (in line with recent
releases, no `blocks/node_modules` leak). **PCP against the built ZIP**
(unzipped to `smaily-connect-pkg` in the wp-env `…-cli-1` container, never the
bind-mounted `smaily-connect` dir): the single intentional
`plugin_updater_detected` ERROR (F3-35, stays until upstream merge) + 4 NEW
WARNINGs from the PRO-1195 cart code, both reviewed and confirmed false
positives, no fix applied — `CartAbandonmentSweeper.php:78`
`DynamicHooknameFound` on `self::FILTER_MAX_AGE` (PCP can't resolve a
class-constant reference to its literal value; the constant itself is
correctly `smaily_connect_`-prefixed — same false-positive class as the
3.2.0-gate `self::FILTER_*` findings, which WERE suppressed with
`phpcs:ignore` there; not done here — **follow-up**, see below) and
`CartSessionStore.php:83,302,321` `UnescapedDBParameter` ×3 on
`{$this->table_name()}` interpolation (the table name is a hardcoded internal
constant, not user input; every actual value goes through `$wpdb->prepare()`
with `%s`/`%d` — the same SQL already reviewed clean in the 2026-07-13
cart-rewrite security audit). Full detail + the release-gate row:
`docs/audits/INDEX.md` "3.7.0 release gate". **Released via `gh release
create v3.7.0 smaily-connect.zip --repo erkkimarkus/smaily-wordpress-plugin
--target main --title "v3.7.0"`** — non-prerelease, confirmed **Latest**;
asset byte-verified (1 110 616 B, matches the local build exactly). Prior:
2026-07-17 (**PRO-1341 — v3.7.0 version bump PREPARED**
(`smaily-connect.php`, `package.json`, `readme.txt` Stable tag/Changelog/
Upgrade Notice, the three test version-pins). Content since v3.6.1: PRO-1195
abandoned-cart rewrite onto the v3 pipeline (retires the legacy pass), PRO-1277/
PRO-1334 disabled-workflow dropdown filtering + preserve-and-flag across all 4
autoresponder surfaces (CF7, classic Widget, Gutenberg, Elementor), PRO-1194
fail-open GDPR window hardening (durable profiling opt-out registry + stale-
cache fallback before ever failing open), PRO-1336/PRO-1337 uninstall sweeps
(rec-engine connection state + the opt-out registry), PRO-1343/PRO-1405 WP
Privacy exporter/eraser now covers `smly_plus_cart_session` + friendly-name
rename to "Smaily Connect data", PRO-1430 the Integrations page "How to add a
Smaily signup form" guide (+ wording pass 742f3b8). Release-gate delta audit
already PASS at `c2d79a7` (0 Crit/High/Med/Low, 1 Info accepted — see the entry
below, unchanged). Build/package/PCP/ci:strict/GH-release steps follow;
this note is updated again once the release is actually cut and verified.
Prior: 2026-07-17 (**PRO-1341 — v3.7.0 gate delta re-audit
(post-PRO-1195) DONE: PASS, 0 Critical/High/Medium/Low, 1 Info.** Per the
re-audit policy (`docs/audits/INDEX.md`), a delta pass was required since the
2026-07-13 audit's baseline (`af9b52f`) because the intervening commits touch
the GDPR surface. Scope: `af9b52f..HEAD` (`bc5d6bc`, 8 commits) —
`GdprHandler`/`CartSessionStore` WP Privacy coverage for the abandoned-cart
tracker (PRO-1343) + the exporter/eraser friendly-name rename (PRO-1405) +
the privacy-policy template sign-off/port (PRO-1194, docs-only), plus the
unrelated PRO-1430 "How to add a Smaily signup form" guide (new `docsUrl`
boot-payload field + admin React UI + docs-site HTML). Verdict: the new
`rows_for_privacy_request()`/`delete_rows_for_privacy_request()` share one
prepared-SQL WHERE builder so export/erase can never target different row
sets; export drops the internal `id` + empty/null columns; the new `docsUrl`
field renders only as an auto-escaped JSX `href` sourced from the existing
filterable `Constants::docs_url()`; the new clipboard-copy button copies a
hardcoded constant only (no injection surface); docs-site additions are
static HTML with EN/ET parity, no external deps added. Confirms this delta
CLOSES both Info findings from the 2026-07-13 audit (cart tracker now has
real WP Privacy coverage and is documented in `DATA_MODEL_GDPR.md` + the
now-signed-off privacy-policy template). 1 new Info, accepted (no fix
needed at the current trust level): the `docsUrl` anchor has no scheme
allowlist unlike the T2-audit `isHttpUrl()` guard on an engine-origin URL —
but the source here is a developer-only PHP filter over a hardcoded https
default, not third-party network input; revisit if `docs_url()` ever
becomes admin-settings-writable. No `ci:strict`/PCP/live-walk run in this
pass — STATUS.md already records green gates per code-touching commit in
the delta (below); those remain separate v3.7.0 release-gate steps not yet
run. Report:
[`docs/audits/2026-07-16-SECURITY_QUALITY_DELTA_AUDIT_V370_GATE.md`](docs/audits/2026-07-16-SECURITY_QUALITY_DELTA_AUDIT_V370_GATE.md).
Prior: 2026-07-17 (**PRO-1430 — DONE: "How to add a Smaily signup
form" guide on the Integrations page (wizard Step 5 + Settings tab, both
render the same component).** Erkki (product owner) found no in-product
guidance for where a merchant actually places a Smaily signup form on each
supported surface. `Step5Integrations.tsx` gained a new
`SignupFormGuide` block below the existing install-status cards, one
card per surface, facts verified against the real source: **Shortcode**
(`[smaily_connect_newsletter_form]`, code block + one-click copy button
mirroring RssFeedSection's clipboard/fallback pattern, plus a "See all
attributes" link to the merchant docs site); **Gutenberg block** (real
title "Smaily Sign-Up Form", `blocks/newsletter-signup/src/block.json`);
**Elementor widget** ("Smaily Opt-In Form" under the "Smaily" category,
`integrations/elementor/newsletter-widget.class.php` +
`admin.class.php`); **Classic Widget** ("Smaily Classic Subscription
Widget", `includes/smaily-widget.class.php`); **Contact Form 7** (the
"Smaily for Contact Form 7" tab, `integrations/cf7/admin.class.php`).
Elementor/CF7 cards reuse the SAME `state.env.elementorPresent` /
`cf7Present` detection the existing CARDS grid already had — when the
host plugin is absent the card just says so in plain text (no dead
pointer). The docs link needed a NEW boot-payload field: `EnvDetector::
snapshot()` now emits `docsUrl` (= `Constants::docs_url()`, so the
`smaily_connect_docs_url` filter still governs it) — threaded through
`hydrate.ts` / `settings-reducer.ts` / `wizard-reducer.ts` /
`WizardState.env.docsUrl` (optional, empty-string default; the React
link renders only when non-empty, same gating style as `env.rss`).
`docs/site/index.html` `#set-integrations` gained sibling how-to
paragraphs (EN+ET) for the four non-shortcode surfaces — the shortcode
itself was already documented there since PRO-1338; sidebar nav
untouched (it doesn't itemize below `#set-integrations`). New msgids
added to `languages/smaily-connect.pot` + Estonian translations in
`-et.po` (`.mo`/JSON NOT rebuilt — gitignored, rebuilt at release time
per `bin/build-i18n.sh`). Tests: new
`admin/src/components/steps/Step5Integrations.test.tsx` (shortcode copy,
docs-link presence/absence, Elementor/CF7 presence branching, block/
widget names) + a new `EnvDetectorTest::
test_snapshot_carries_docs_url_from_constants` case. `ci:strict` green
(PHPCS 0 errors, PHPStan clean, PHPUnit unit 570 tests OK, JS 244 tests
+ typecheck OK); `sg docker -c "bash bin/run-integration-tests.sh"`
green (151 tests, 770 assertions), dev-site `smly_rec_*` snapshot
restored to the sandbox tenant ("Smaily Connect test", not MiuMjau)
afterwards. Human acceptance (Erkki using the real page to locate each
surface + the PRO-1334-style visual check) is OUTSTANDING — not
claimed here.
Prior: 2026-07-14 (**PRO-1194 — RESOLVED (docs-only): privacy-policy
template signed off + ported to the merchant docs site.** Erkki decided
(2026-07-14) the three items blocking sign-off: Smaily legal entity =
**Sendsmaily OÜ**; Smaily privacy-policy URL =
**https://connect.smaily.com/privacy** (cross-team issue PRO-1406 makes this
URL platform-agnostic separately — it's stable, so this doesn't wait on that);
lawful-basis framing (legitimate interest, Art 6(1)(f) GDPR, + Art 21
opt-out) **confirmed as drafted** — the merchant-legal-review caveat stays,
each merchant still needs their own counsel. `docs/DATA_MODEL_GDPR.md`: the
DRAFT banner flipped to SIGNED OFF, both template language blocks (EN+ET)
have the two placeholders replaced with the real values, and the "Open
placeholders" list is marked resolved (item 4 keeps the merchant-legal-review
caveat text unchanged, per Erkki). The signed-off template is now also
PORTED into `docs/site/index.html` (merchant-facing docs) as a new
"Privacy‑policy text for your store" subsection under Data & privacy — EN+ET
sibling blocks, same commit, nav updated to match; existing page structure
otherwise untouched. `docs/DECISIONS.md` gained a short PRO-1194 (sign-off)
entry recording the decision. Docs-only; `ci:strict` not required (no
PHP/JS/tests touched). Only the cross-team URL-platform-agnostic rework
(PRO-1406) rides separately — not blocking, PRO-1194 itself is closed. Prior:
2026-07-14 (**PRO-1405 — GdprHandler friendly name renamed
to "Smaily Connect data" DONE.** Erkki decided (2026-07-14) to rename the WP
Privacy exporter/eraser friendly name away from "Smaily Campaign Intelligence
data" — since PRO-1343 it also covers the `smly_plus_cart_session`
abandoned-cart tracker, which works independently of the rec-engine
connection, so the old name overclaimed scope. Both `register_exporter()`
and `register_eraser()` in `includes/Privacy/GdprHandler.php` now register
`__( 'Smaily Connect data', 'smaily-connect' )`. `languages/
smaily-connect.pot` + `-et.po` msgid/msgstr updated to match (Estonian:
"Smaily Connect andmed"); `.mo`/JSON artifacts NOT rebuilt here (gitignored,
rebuilt at release time per `bin/build-i18n.sh`). No test asserted the old
string literal, so none needed changing. `docs/site/index.html` and
`docs/DATA_MODEL_GDPR.md` don't name this exact label — re-grepped, no
changes needed. `ci:strict` green.
Prior: 2026-07-14 (**PRO-1343 — GdprHandler now covers the
`smly_plus_cart_session` abandoned-cart tracker DONE.** Erkki decided
(2026-07-14) to register real WP Privacy exporter/eraser coverage for this
table rather than rely on the ~24h auto-purge (the PRO-1194 follow-up below).
`GdprHandler::export()`/`erase()` now also call into
`CartSessionStore::rows_for_privacy_request()` /
`delete_rows_for_privacy_request()` (new store methods): matched by the
`email` column, plus (belt-and-suspenders) a row keyed to the requester's WP
user id in case its `email` column were ever empty — current write paths
always populate both together, so this is defensive, not the primary path.
Export surfaces one "Abandoned-cart session" item per row (all populated
columns except the internal `id`); erase deletes the same row set and
reports `items_removed` truthfully. `GdprHandler`'s constructor gained a
`CartSessionStore` parameter (`Bootstrap` wires it via the existing
`cart_session_store()` accessor). Tests: a new
`tests/Unit/Privacy/GdprHandlerTest.php` isolates the cart-session logic
with a fake-store double (mirrors `CartAbandonmentSweeperTest`'s pattern,
no WP/WC runtime needed); `tests/Integration/RecEngineGdprTest.php` gained
three cases against the real DB (export surfaces a row, erase deletes it,
erase matches via user_id when the email column is drifted).
`docs/DATA_MODEL_GDPR.md` updated in the same commit (table + prose no
longer say "not registered"). `docs/site/index.html` (merchant docs)
made no claim about WP Privacy export/erase scope that this touches —
left unchanged. `ci:strict` + `sg docker -c "composer run
test:integration"` both green.
Prior: 2026-07-13 (**PRO-1194 — GDPR-doc follow-up on the PRO-1341
re-audit's Info finding 2 DONE (docs only).** `docs/DATA_MODEL_GDPR.md`'s
scope note previously limited the whole document to "rec-engine personal
data only", so the PRO-1195 cart-session tracker (`smly_plus_cart_session`,
migration 009) went undocumented even though it stores local PII (email,
first/last name, cart contents) in the merchant's own WordPress DB. Scope
note widened + a new "local WordPress data" subsection added under Data
element inventory, code-derived (read `CartHookHandler`/
`CartAbandonmentSweeper`/`CartSessionStore` directly, not assumed): fields =
`cart_token`/`user_id`/`email`/`first_name`/`last_name`/`cart_content`
(product_id/variation_id/quantity per line)/`cart_updated`/
`reminder_enqueued_at`/`created_at`; purpose = abandoned-cart reminder email
via Smaily, independent of the rec-engine connection; retention = every row
deleted once `cart_updated` is older than ~24h (`DAY_IN_SECONDS`, filterable
via `smaily_connect_abandoned_cart_max_age_seconds`), whether or not a
reminder fired, on every 15-min sweep tick even while the feature is gated
off — plus immediate deletion on cart-empty, order completion, or a
guest→login session migration. Also recorded as fact: `GdprHandler`'s WP
Privacy exporter/eraser (`includes/Privacy/GdprHandler.php`) does **not**
cover this table — a subject-access/erasure request today neither surfaces
nor removes an in-flight cart-session row (mitigated by the ~24h auto-purge,
not eliminated). The merchant privacy-policy template (same doc, EN+ET
siblings) didn't mention abandoned-cart local data at all — added one
minimal "What data is used" bullet + one retention sentence to BOTH language
blocks (no restructuring), plus a template↔code fact-map row. No code
changed; `ci:strict` not run (docs-only). ~~Follow-up (not done here):
register a WP Privacy exporter/eraser for `smly_plus_cart_session`, or
explicitly decide the ~24h auto-purge is sufficient mitigation and record
that decision.~~ **RESOLVED PRO-1343 (2026-07-14, see above)** — an
exporter/eraser is now registered.
Prior:
**PRO-1341 — v3.7.0 release-gate delta security +
code-quality re-audit DONE, verdict PASS.** Scope = `aa86c9a..HEAD` (the
v3.6.1→now delta: the PRO-1195 abandoned-cart rewrite onto the namespaced
pipeline (biggest piece, +7115/-1100 lines total across 16 commits), the
disabled-workflow dropdown filter (PRO-1277/1334), the ProfilingConsent
fail-open hardening (PRO-1194), the uninstall.php `smly_profiling_*`/
`smly_rec_*` sweeps (PRO-1336/1337), `/events` route test-pinning (PRO-1258),
contract sync, new dev docs). Read the full diff file-by-file (clean-context
agent, no involvement writing the delta) against every high-risk surface the
task named: the new `smly_plus_cart_session` tracker's SQL (all `$wpdb->
prepare()`d, no raw interpolation of request input), the checkout-input
capture hooks (classic `checkout_update_order_review` + Store API
`cart_update_customer_from_request` — both sanitize+validate before storage,
no superglobal read directly), `ProfilingConsent`'s durable opt-out registry
(hashed-email keys, autoload=false, no email in any log line), `uninstall.php`
(both new LIKE-sweeps prepared+esc_like'd, new table correctly wired into the
drop list + EnvScrub + SchemaMigrationTest), and the two-flusher event-type
queue scoping (holds both directions, unit-pinned). Confirmed NOT touched:
REST route surface (grep for `register_rest_route(` across the whole delta
found zero new calls — EndpointRegistry's change is test-pinning only), the
`/relay` beacon, auth/nonce paths, crypto. **Verdict: PASS — 0 Critical/High/
Medium/Low, 2 Info** (both pre-existing/docs-scope, not delta regressions: a
dead `uninstall.php` `$legacy_options` entry that's actually a leftover
table-suffix string, harmless no-op; the new cart tracker's local PII isn't
mentioned in `DATA_MODEL_GDPR.md`, which is consistent with that doc's own
stated "rec-engine data only" scope note). Every F3-37/F3-44/F3-53 discipline
point named in CLAUDE.md was checked against the actual delta code, not just
assumed, and holds. Full report:
[`docs/audits/2026-07-13-SECURITY_QUALITY_RE_AUDIT_PRO1195_CART_REWRITE.md`](docs/audits/2026-07-13-SECURITY_QUALITY_RE_AUDIT_PRO1195_CART_REWRITE.md),
register row added to `docs/audits/INDEX.md`. This was a read-only analysis
pass (no code touched); `ci:strict`/PCP-against-ZIP/live-walk are separate
steps still needed before the v3.7.0 tag — STATUS already records green
per-commit gates for every commit in this delta individually (see the
PRO-1337/1336/1334/1277/1194/1258/1195/1197/1256/1250 entries below). Prior:
**PRO-1337 DONE — uninstall.php now sweeps
`smly_rec_*` (rec-engine connection state), closing the gap PRO-1336 flagged.**
Approved design: full irrecoverable local delete, no engine-side revoke call.
Three additions, all mirroring `uninstall.php`'s existing `smly_plus_*`
conventions rather than a new one: (1) a `LIKE 'smly_rec_%'` option sweep —
catches all 9 `Settings\RecEngineSettings` options (api_key, base_url, tenant
id/name, endpoints, config, connected, issued_at) plus
`NotificationManager::OPTION_DOWN_SINCE` (`smly_rec_health_down_since`, a
`smly_rec_*` option that lives outside RecEngineSettings) — prefix sweep
chosen over an explicit key list (mirrors `smly_plus_%`) so a future
`smly_rec_*` option needs no new uninstall.php line; (2) the Action Scheduler
purge gained an `OR hook LIKE 'smly_rec_%'` clause — the four rec-engine
recurring flush hooks (`smly_rec_flush_ingest/_customers/_orders/
_catalog_remove`, `Bootstrap.php`) were previously never unscheduled, so
they'd keep firing on a class that no longer exists after an uninstall; (3)
the custom-tables list (`smly_rec_event_queue`, `smly_rec_visitor`) was
**already correct pre-PRO-1337** — verified against the migrations, no
duplicate/change made there. `docs/ARCHITECTURE.md` §7 corrected in the same
commit (it already claimed "uninstall.php removes all of it" — now true,
with the engine-side-revoke note added: the api_key stays valid on the engine
until rotated/revoked in the engine admin, per-connection keys since engine
migration 0036 so no other store is affected, and a re-install needs a fresh
setup token). `tests/Unit/UninstallCleanupTest.php` extended with two new
source-level pins (reflection against `RecEngineSettings`/`NotificationManager`
option constants and the four Flusher/IngestQueue `FLUSH_HOOK` constants) —
`uninstall.php` itself is still never executed by the suite (destructive,
same rationale as PRO-1336). Gates: `ci:strict` exit=0 (phpcs 0 errors/phpstan
no errors/unit 563 tests incl. +2 new/lint/typecheck/vitest 236); integration
148 OK (`sg docker`, sandbox tenant `Smaily Connect test` snapshot/restored
cleanly, `smly_rec_*` unaffected by the suite run itself since uninstall.php
isn't executed). Prior:
**PRO-1338 DONE — merchant docs site
(`docs/site/index.html`) now documents the `[smaily_connect_newsletter_form]`
shortcode**, in both EN/ET. Added a "Shortcode" subsection under
Settings → Integrations (alongside the existing newsletter-block/CF7/Elementor
copy): what it renders, an attributes table (`success_url`, `failure_url`,
`show_name`, `autoresponder_id` — names/defaults read straight from
`Public_Base::smaily_shortcode_render()`'s `shortcode_atts()` call and the
`smaily-public-basic.php` partial), a copy-paste example, and the
theme-override note (`smaily/smaily-public-basic.php` via `locate_template()`).
Plus a one-line pointer bullet in the Step 5 wizard summary. **Limitation
documented, no code change:** unlike the CF7/Widget/Elementor/Gutenberg
dropdowns (PRO-1277/PRO-1334), `autoresponder_id` here is hand-typed with no
list to validate against — a workflow later disabled/deleted in Smaily leaves
the form rendering and submitting normally with no automation firing, and
nothing in WordPress flags it. Verified structurally (no browser available
here): Python `html.parser` tag-balance walk over the whole file reports zero
mismatches/unclosed tags; `data-lang="en"`/`"et"` block counts (121/119) are
unchanged from HEAD — this change added zero new `data-lang` blocks, only
content inside existing paired blocks. Docs-only change; `ci:strict` not run
(nothing else touched). Prior:
**PRO-1334 DONE — preserve-and-flag (PRO-1277)
extended to the classic Widget, Elementor widget, and Gutenberg block
autoresponder dropdowns.** Classic Widget (`includes/smaily-widget.class.php`)
mirrors CF7 exactly, reusing `Helper::is_autoresponder_unavailable()` unchanged:
a saved-but-now-disabled `autoresponder_id` gets a selected, labeled
"Workflow #N (disabled in Smaily)" option plus the same warning notice text
(reused verbatim — no new string needed there). Gutenberg block
(`blocks/newsletter-signup/src/edit.js`) does the equivalent purely
client-side: `autoresponders` (already the filtered enabled list from
`/smaily/v1/autoresponders`) plus the saved `autoresponderId` attribute are
enough to detect unavailability in the editor, so the REST endpoint
(`includes/smaily-api.class.php`) needed NO change — reuses the same two
msgids via `sprintf`/`__` from `@wordpress/i18n` (already flowed into the .pot,
confirmed: unlike the admin TS bundle, `wp i18n make-pot` parses this block's
plain `.js` directly, no esbuild-transpile workaround needed). Elementor
(`integrations/elementor/newsletter-widget.class.php`) got a **reduced,
non-dynamic fix, and here's why**: Elementor's SELECT `options` are a
per-widget-TYPE schema cached once via `Controls_Manager::get_element_stack()`
and shared across every instance/document — confirmed via Elementor's own
source + developer docs, including a filed core issue where reading a
widget's own raw settings during `register_controls()` is documented to
error ("widget doesn't exist on stage"). There is no reliable per-instance
hook to inject a flagged option there without either a sitewide postmeta scan
or client-side JS overrides of Elementor's own panel — disproportionate
machinery for a dropdown cosmetic gap. Separately, the CF7/Widget *mechanical*
silent-wipe risk doesn't actually apply to Elementor: its settings are a
persistent client-side model, not re-derived from the rendered `<select>`'s
value on save, so an untouched saved id survives a save regardless. Shipped
instead: one additional sentence appended (not replacing) the control's
existing, already-translated `description`, telling the merchant a missing
entry means "disabled in Smaily, your selection is kept" rather than "gone."
Tests: no new Helper logic was added (Widget/block both reuse PRO-1277's
already-tested `filter_enabled_autoresponders()` / `is_autoresponder_unavailable()`
unchanged), so no new unit tests; `LegacyHelperAutorespondersTest.php` still
covers the shared logic. One new PHP string (the Elementor description
addendum) added to `.pot`/`-et.po` (ET translated) via `bin/build-i18n.sh`;
the two reused strings' locations were merged in, translations intact
(spot-checked: msgstr count 523→524, empty-msgstr count unchanged at 1). No
merchant-docs-site change (re-verified: still doesn't document per-row
dropdown filtering, per PRO-1277's own conclusion). Gates: `ci:strict` exit=0
(phpcs 0 errors/phpstan no errors/unit 561 tests unchanged/lint/typecheck/
vitest 236 unchanged); `composer run build` — all blocks incl.
newsletter-signup compile clean; integration 148 OK (`sg docker`, sandbox
tenant `Smaily Connect test` snapshot/restored cleanly). **Human acceptance
needed (not verifiable here):** visually confirm the flagged option +
Estonian translation actually render in the WP Widgets screen, the Gutenberg
block inspector, and — for the Elementor description text — the Elementor
panel; none of the three has an Elementor instance available in this
environment to render against. Prior:
**PRO-1336 DONE — uninstall.php now removes the
PRO-1194 profiling-consent state.** The durable opt-out registry option
(`smly_profiling_optouts`, autoload=false, hashed-email keys) and its two
per-contact transients (`smly_profiling_<hash>` daily-TTL fresh cache,
`smly_profiling_stale_<hash>` no-expiry stale cache — both from
`ProfilingConsent`, commit 31a8c0d) were not covered by `uninstall.php`'s
existing cleanup: its LIKE-prefix sweep only matches `smly_plus_*`, and its
explicit legacy-options list is `smaily_connect_*`-scoped — neither shape
matched `smly_profiling_*`. Fix follows the file's own two established
conventions rather than inventing a third: the single known option key
(`smly_profiling_optouts`) joins the explicit `$legacy_options` array
(delete_option + the existing per-key cache-flush loop already iterates it);
the two per-contact, unbounded-count transients get a new LIKE-prefix sweep
(`_transient_smly_profiling_%` / `_transient_timeout_smly_profiling_%`),
mirroring the existing `smly_plus_%` sweep — the stale-cache prefix nests
inside the fresh-cache prefix so one pair of LIKEs catches both. No existing
test executes uninstall.php (it DROPs tables + bulk-deletes options, which
`tests/Integration/Support/EnvScrub.php`'s own docblock calls out as too
destructive to run inside the shared test process — that's why EnvScrub
exists as a non-destructive sibling instead of piggybacking on the real
file); added `tests/Unit/UninstallCleanupTest.php` instead, a cheap
source-level pin against `ProfilingConsent`'s actual constants (via
Reflection) so a future prefix rename or a stripped cleanup line fails
loudly without executing the destructive script. Gates: `ci:strict` exit=0
(phpcs 0 errors/phpstan no errors/unit 561 tests, +2 new/lint/typecheck/
vitest 236); integration 148 OK (`sg docker`, sandbox tenant `Smaily Connect
test` snapshot/restored cleanly — unaffected, this change doesn't touch
`smly_rec_*`). **Related finding, NOT fixed here (scope was PRO-1336 only):**
`uninstall.php`'s LIKE sweep also does not cover `smly_rec_*` (the rec-engine
connection: API key, tenant, endpoints map — `Settings\RecEngineSettings`),
despite `docs/ARCHITECTURE.md` §7 claiming uninstall "removes all of it
(options, tables, AS actions)" — that doc line is stale/inaccurate for the
options piece. Left as a follow-up (separate scope, pre-existing, not
introduced by this change) — worth its own Linear issue given it's a
real data-retention gap on uninstall. Prior:
**PRO-1194 fail-open GDPR window — hardened
(serve-stale-on-error + durable opt-out registry).** Design approved by Erkki;
implements options B+C from the `docs/DATA_MODEL_GDPR.md` fail-open review
(commit 47897a0). `ProfilingConsent` (`includes/Privacy/ProfilingConsent.php`)
now resolves a profiling decision through four layers instead of one: (1) the
existing fresh per-email transient (1-day TTL, unchanged); (2) a new **durable
opt-out registry** — a single `smly_profiling_optouts` option (autoload=false,
keyed by hashed email, opt-outs only) that a read error can never override,
cleared only by a later successful engine read-back showing opt-in; (3) a new
**stale cache** — a second per-email transient with no TTL, holding the last
successfully fetched answer, served on a read error instead of defaulting to
allowed; (4) true fail-open, now residual — only fires for a contact the
plugin has never resolved either way (never-seen + engine down). Every
successful read (and every WP-side `opt_out()`/`opt_in()`) writes all three
stores together via a new `remember()` helper. This is a privacy-POSITIVE-only
change — it never allows more profiling than before; it only closes cases
where the old code defaulted to "allowed" and now correctly denies. No
user-visible change (no merchant-docs-site edit — verified the site doesn't
describe the fail-open window). `docs/DATA_MODEL_GDPR.md`'s fail-open review
section is updated in the same commit: status flipped from "DRAFT" to
"IMPLEMENTED 2026-07-13", the B/C alternatives-table rows marked implemented,
and a new "Implemented behavior" matrix documents the four layers. Tests:
`tests/Unit/Privacy/ProfilingConsentTest.php` gained 4 new cases (stale served
on error, durable opt-out wins over an error, a successful opt-in read clears
the durable entry, an opt-out read persists it durably) plus stub updates to
4 existing cases (`get_option`/`update_option` now touched by every
success-path write). No integration test added — `ProfilingConsent` had none
to extend. Gates: `ci:strict` exit=0 (phpcs 0 errors/phpstan no errors/unit
559 tests incl. ProfilingConsentTest's 10 methods expanding to 16 tests via
the `is_allowed` data provider (24 assertions)/lint/typecheck/vitest 236);
integration 148 OK (`sg docker`, sandbox tenant `Smaily Connect test`
snapshot/restored cleanly). ~~PRO-1194 overall **stays OPEN** — legal sign-off (entity name, URL,
lawful-basis framing) still pending; only the fail-open hardening sub-item is
done.~~ **RESOLVED 2026-07-14 — see top of file.** Prior:
**PRO-1277 DONE — legacy Autoresponder dropdown
(CF7 / Elementor / Gutenberg newsletter block) stops offering `is_enabled=false`
Smaily workflows.** `Helper::get_autoresponders_list()` (`workflows.php?
trigger_type=form_submitted`, `includes/smaily-helper.class.php`) shapes rows
through the new `Helper::filter_enabled_autoresponders()`, which drops any row
whose `is_enabled` coerces false (`FILTER_VALIDATE_BOOLEAN`, so a bool/int/string
"false"/"0" wire value is all read the same way — a row missing the key is kept,
since we can't classify it). This is the single fetch point behind all four
consumers (CF7 admin tab, the classic Widget, the Elementor widget, the Gutenberg
block's `/smaily/v1/autoresponders` REST route) so the fix applies uniformly.
Preserve-and-flag (same pattern as Magento's PRO-1268): in the CF7 admin tab, if
a form's saved `autoresponder_id` is no longer in the filtered enabled list
(`Helper::is_autoresponder_unavailable()`), the dropdown keeps it as a selectable,
flagged option ("Workflow #N (disabled in Smaily)") plus a warning notice, instead
of silently reverting the binding to "No autoresponder" on the next save. Only CF7
got the flag treatment — the classic Widget has the identical native-`<select>`
shape and risk but wasn't touched (follow-up below); Elementor/Gutenberg use their
own control rendering and weren't in scope. Tests: `tests/Unit/
LegacyHelperAutorespondersTest.php` (16 cases: bool/int/string `is_enabled` wire
shapes, junk/incomplete rows, missing-key kept, the 4 preserve-and-flag states).
`languages/smaily-connect.pot` + `-et.po` gained the two new CF7-partial strings
(ET translated). No merchant-docs-site change — the site doesn't document
per-row dropdown filtering or a disabled-workflow marker. Gates: `ci:strict`
exit=0 (phpcs/phpstan/unit 555/lint/typecheck/vitest 236); integration 148 OK
(`sg docker`, sandbox tenant `Smaily Connect test` snapshot/restored cleanly).
Follow-up filed: extend preserve-and-flag to the classic Widget
(`includes/smaily-widget.class.php`) — same helper, same bug shape, not done
here. Prior:
**PRO-1194 retention finalized —
`docs/DATA_MODEL_GDPR.md` merchant privacy-policy template.** Engine team answered
the retention question + Erkki decided the orders/customers wording (2026-07-12):
browse events (incl. `smaily_visitor_token` rows) and visitor-token↔customer
bindings — 90-day TTL from creation, engine daily `cleanup-expired-data` cron
hard-deletes; order & customer ingest rows — **no fixed calendar period**, retained
for the duration of the merchant relationship, individual control is the Art 17
erase (`DELETE /api/v1/customer/{email}`), natural upper bound is merchant
offboarding (engine-side tenant purge — tracked as an engine-backlog follow-up, not
yet built); recommendations 730 days from issue (pending never aged out early),
rec_attribution 730 days, email_events 365 days, decision_log 30 days
(engine-internal, not a customer-facing element in the inventory). The
`[CONFIRM WITH ENGINE TEAM]` retention placeholder in BOTH template languages
(EN+ET, content-identical siblings) is replaced with concrete plain-language
retention text; the template↔code fact map gained a row and the open-placeholders
list marks item 3 RESOLVED. Other placeholders (Smaily legal entity name, Smaily
privacy-policy URL, merchant-legal-review caveat, lawful-basis framing) untouched;
the fail-open GDPR window review section untouched (it had no retention
cross-reference); nothing published to the merchant docs site. **PRO-1194 stays
OPEN** — legal sign-off (entity name, URL, lawful-basis framing) still pending.
Docs-only, no code change. Prior:
**Contract re-synced byte-identical (engine `945b7ad`, md5
`3dbe029b…`) — PRO-1279.** Doc-only delta since our `2dec424` sync (v1.4.0 → v1.4.1,
PATCH bump): §3 `tags` example gains `"product_id": "7620134"`, and the identity bullet
now states cross-variant grouping by `tags.product_id` is **live** (engine PRO-1227,
was "future" in v1.3.0); §3 also gains an explicit Magento-only carve-out (Magento's
catalog `sku` field IS its platform-canonical key — does not apply to Shopify/Woo).
CC-8 conformance verified: no wire-shape change for Woo — `CatalogPayloadBuilder::tags()`
already emits `tags.product_id` via `SkuResolver::product_group_id()` since PRO-1224/
PRO-1230, pinned by `CatalogPayloadBuilderTest` and mirrored in the mock router. No code
change, no live-walk needed (prose clarify + an already-shipped field's example gains
a value). Gates: `bin/check-contract-staleness.sh` green. Prior:
**PRO-1258 DONE — `EndpointRegistry::expected_routes()`
now lists the `/events` triple** (GET `/events`, GET `/events/detail`, POST
`/events/retry`) — the PRO-1197 follow-up below. The route surface is confirmed
against every `register_rest_route()` call in `includes/REST/`: 16
method+path pairs total, matching `docs/API.md` §1 exactly (the legacy
`smaily/*` namespace in `smaily-api.class.php` is out of this list's scope on
purpose). `RestRouteRegistrationTest` now pins all 16 against the live
`rest_get_server()`, and `EndpointRegistryTest` asserts every pair plus
`assertCount(16)` so a route can't silently drop out again. Code-only test-coverage
fix, no wire/behavior change. Gates: ci:strict exit=0 + integration suite green
via the wrapper. Prior:
**PRO-1195 DONE — abandoned cart REWRITTEN onto the
namespaced pipeline; legacy pass RETIRED. Landed on main, UNRELEASED** (rides a
later cut AFTER the 2026-07-14 MiuMjau window — no version bump, readme.txt
untouched). Erkki-approved design: `CartHookHandler` (WC cart hooks; **guest
carts included** — session-token rows; identity = logged-in user / session
billing email / checkout-entered email via classic
`checkout_update_order_review` + Store API `cart_update_customer_from_request`;
a cart syncs only once an email is known) → new `smly_plus_cart_session`
tracker (migration 009; own scalar JSON `[{product_id, variation_id,
quantity}]`, never `serialize(get_cart())` — the F3-53 poison class is
structurally gone) → `CartAbandonmentSweeper` on the EXISTING 15-min
`smly_plus_abandoned_cart` AS tick (same cutoff option; F3-37 backlog guard
carried over, same filter name; expiry/prune housekeeping runs even while
gated) → `automation.abandoned_cart` rows in the Smaily EventQueue
(`pending()` grew only/exclude event-type scoping; the main Flusher excludes
the cart type) → new `CartFlusher` on its own AS action
`smly_plus_flush_cart_events` (60 s): F3-54 router-first → legacy
`autoresponder_id` fallback (force_opt_in=false) → observable terminal skip;
a non-101 fallback body code is terminal FAILED (Event-Log-retryable, never an
eternal loop); F3-44 exchange stored per row (never the Authorization header);
the Events retry endpoint kicks the cart flush hook too. Wire fields keep
EXACT legacy template parity (`is_abandoned_cart`, store/names, prefilled
`product_<field>_1..10`, `over_10_products`); language via
ContactLanguageResolver only (`for_user` + new `for_guest()`), omit-on-empty.
**Upgrade continuity (definition of done) proven:** the new code reads the
SAME options (normalized status incl. the carried-over autoresponder_id,
cutoff, fields — zero reconfiguration); one-time READ-ONLY `LegacyCartDrain`
on `Activation::run` (stamp `smly_plus_cart_legacy_drained`) migrates
`mail_sent IS NULL` legacy rows with their ORIGINAL `cart_updated` (recent →
reminds via the new pipeline; stale → F3-37 expiry without emailing; poison
rows logged+skipped with a per-row Throwable backstop; schedules NOTHING per
F3-53); the legacy table is NOT dropped (rollback-safe; drop = a later
one-way door). Retirement: legacy `Cart` tracker + the Cron abandoned-cart
add_actions deregistered (methods kept for the upstream diff) so a stray
surviving legacy WP-Cron event finds nothing to fire; Bootstrap's tick no
longer bridges the legacy hook names. Tests: +36 unit
(CartFlusher/CartAbandonmentSweeper/CartPayloadBuilder/CartHookHandler +
EventQueue scoping + main-Flusher exclusion); integration reworked — new
`CartPipelineTest` (logged-in E2E to the mocked Smaily transport incl. F3-44
exchange asserts, guest checkout-email capture, legacy-autoresponder fallback
carry-over, backlog guard, order-clears, Bootstrap hook registration) + new
`LegacyCartDrainTest` (both F3-53 poison classes, read-only + one-time +
original-timestamp semantics, drained-recent-reminds vs stale-expires);
`AbandonedCartGuardTest` retired WITH the pass it drove (its bug classes
re-pinned against the new code), `AbandonedCartSettingsSeamTest` re-pointed at
the new consumers, `LegacyCronScheduleTest` extended (cart callbacks
uninvocable). Gates: **ci:strict exit=0** (unit 539, vitest 236, PHPCS 0
errors, PHPStan clean) + **integration FULL OK (148 tests, 756 assertions)**
via the wrapper (sandbox connection auto-restored, tenant verified
'Smaily Connect test'). NO live Smaily/engine traffic. Merchant docs site
UNCHANGED — behavioral parity; every abandoned-cart statement on it stays true
(guest coverage extends, contradicts nothing). Docs same commit: DECISIONS
PRO-1195 (+ F3-37/F3-53/F3-54 pointer notes), CLAUDE.md coexistence map +
scar-note rewrite, ARCHITECTURE/API dev-doc tables refreshed (new AS jobs +
table + retired hook pair), BACKLOG row closed. Prior:
**PRO-1197 — developer docs written: `docs/ARCHITECTURE.md`,
`docs/DEVELOPER.md`, `docs/API.md`** (docs-only). The three long-TODO developer-facing
docs now exist, written from the actual repo (EndpointRegistry route surface incl. the
`/events` triple + the public `/relay` defense layers; all 11 `smaily_connect_*` filters
enumerated from code; the `window.smailyConnectBeacon` boot shape from
`StorefrontBeacon::beacon_config()`/`page_context()`; the AS job table from
`Bootstrap::register_action_scheduler_jobs()`; custom tables from `migrations/`).
They LINK to the deep docs (contract, DATA_MODEL_GDPR, DECISIONS, CLAUDE.md) instead
of duplicating them. `FAQ.md`/`TROUBLESHOOTING.md` stays **deliberately deferred**
until pilot support traffic supplies real symptom→cause→fix questions (recorded in
INDEX.md; the PRO-1197 issue stays open for that part). docs/INDEX.md rows moved
TODO→Written in the same commit. Gate: ci:strict as the docs-only sanity gate.
Noticed, not fixed at the time: `EndpointRegistry::expected_routes()` did not list
the three `/events` routes the registry registers — the route-registration test
under-covered them (FIXED as PRO-1258, see the entry above). Prior:
**PRO-1256 DONE — shared `smly_rec_*` snapshot/restore
guard + `--restore-only`** (dev tooling, follow-up to PRO-1240). The guard logic
moved out of `bin/run-integration-tests.sh` into `bin/lib-smly-snapshot.sh` —
sourced by the wrapper (NO behavior change: EXIT-trap restore,
fixture/production/empty never clobbers a good snapshot, secret-safe STDIN
restore, tenant_name verification with loud MiuMjau/fixture warnings, guard
problems never fail the run) and also executable (`snapshot`/`restore`
subcommands, always exit 0; the pre/post decision now persists via a
pending-decision file so it survives across processes). Walk scripts opt in
via the Node wrapper `bin/lib-smly-snapshot.cjs` — `guardSmlyRec()` snapshots
up front and restores on process exit (crash/SIGINT included); wired into
`bin/walk-3.1.cjs`, the ONLY existing walk that writes/deletes `smly_rec_*`
connection options (the others only read the connection or truncate the
queue table — decision recorded in CLAUDE.md; any future connection-writing
walk must call it). New `bash bin/run-integration-tests.sh --restore-only`
restores the dev connection from the durable snapshot without running the
suite (non-secret output only; exit 3 when no usable snapshot). Proof:
integration suite via the wrapper **OK (146 tests, 721 assertions)** with
restore verified `tenant_name='Smaily Connect test'`; `--restore-only`
demonstrated (real restore, 9 options, tenant verified; exit-3 path with the
snapshot absent); standalone `snapshot`→`restore` round-trip green; NO
live-walk run (host-side tooling only). ci:strict exit=0. Docs same commit:
CLAUDE.md (filtered-runs + live-walk + TENANT-scoped notes now point at the
shared lib + `--restore-only`), LESSONS §2.17 addendum. Prior:
**PRO-1194 DRAFT DELIVERED — merchant privacy-policy
template (EN+ET) + fail-open GDPR window review, in `docs/DATA_MODEL_GDPR.md`**
(docs-only; the issue stays OPEN for Erkki/legal sign-off — nothing published to
any user-visible surface, merchant docs site untouched). Two new sections: (1) a
clearly-marked DRAFT privacy-policy template block, EN + ET siblings, written
from verified plugin behavior (profiling = purchase history + consented browse;
customer/order payload fields; F3-49 visitor-token-only browse identity; F3-46
consent-ungated attribution cookies `smaily_rec_id`/`smaily_rec_ctx` 30 d +
`smaily_rec_uid` 365 d defaults; My Account opt-out via `ProfilingConsentAccount`;
WP Privacy export/erase via `GdprHandler`; ≤24 h opt-out propagation from the
`ProfilingConsent` daily-TTL cache), with a template↔code fact map and explicit
placeholders — Smaily legal entity name, Smaily privacy-policy URL, engine-side
retention period (`[CONFIRM WITH ENGINE TEAM]`), and the lawful-basis framing
(legitimate interest + Art 21 opt-out per F3-31) all need Erkki/legal
confirmation; (2) a fail-open GDPR window decision review (behavior restated
from `ProfilingConsent.php`, risk analysis incl. the transient-eviction
sharpening F3-31 didn't cover, 5 alternatives) — **recommendation: keep the
F3-31 fail-open default but harden with serve-stale-on-error + durably persisted
known opt-outs (options B+C, follow-up sub-PR)**; no code/behavior change in
this pass. Gate: ci:strict as the docs-only sanity gate. Prior:
**PRO-1250 DONE — contract-staleness CI guard**
(Decision A on PRO-1247): new standalone workflow
`.github/workflows/contract-staleness.yml` (push to main / PR / daily 05:17 UTC
schedule — the schedule is the real guard — / dispatch) runs
`bin/check-contract-staleness.sh`, which md5-compares our vendored
`docs/RECENGINE_API_CONTRACT.md` against the engine repo's main
(`erkkimarkus/smaily-recommendations`, PRIVATE) and fails "CONTRACT COPY STALE —
sync from engine@<sha>" (exit 1) with local+engine md5 + the CC-8 instruction;
a missing/expired secret fails with a DISTINCT "CANNOT CHECK" (exit 2). Script
verified locally in all modes: in-sync via local checkout arg, no-arg fallback,
and the real GitHub-API CI path (all OK, md5 `b285ded8…`, engine commit
`2dec424`); simulated-stale temp copy → exit 1 with the full message;
no-source → exit 2. **Pending from Erkki: mint a fine-grained PAT
(contents:read on `smaily-recommendations` only) and add it as repo secret
`ENGINE_CONTRACT_READ_TOKEN`** — until then the scheduled run is red with
"CANNOT CHECK" (deliberately loud, not silent). Per-bump contract-sync issues
are RETIRED for this repo (CLAUDE.md CC-8 note updated); the sync discipline
itself (byte-identical + mock + code follow-through) is unchanged. Prior:
**v3.6.1 RELEASED** — patch release per Erkki's call
(PRO-1241 is a bugfix). Full GH release on the fork, tag `v3.6.1`, target main,
**Latest** (non-prerelease); asset `smaily-connect.zip` is the locally-built verified
ZIP (clean build-hash `aa86c9a`, 1 076 060 B — re-verified un-clobbered after the
expected harmless `release.yml` failure). Contents since 3.6.0: PRO-1241 gross
(tax-inclusive) order amounts per contract v1.4.0 §5 + the PRO-1240 dev-only
snapshot tooling (`bin/`, not shipped). Changelog + upgrade notice state that
already-connected stores' HISTORICAL order rows are corrected by the
engine-coordinated re-sync (rides PRO-1233, ~2026-07-14) — nothing merchant-side;
new orders are gross immediately on update. Gates (3.6.1 release-gate row in
`docs/audits/INDEX.md`): PCP on the built ZIP clean except the intentional
`Update URI` (F3-35); ci:strict exit=0 (unit 503, vitest 236); integration not
re-run (delta past the integration-green `b249887` is version/readme/`.pot`-header
only); no security re-audit (below policy threshold — no new
REST/auth/crypto/SQL/PII/external-HTTP surface; judgement recorded in the row).
**Gate-time incident, recovered:** a container-side `rm -rf` on the bind-mounted
`plugins/smaily-connect` PCP path wiped the host working tree incl. `.git`;
recovered by a full re-clone from `origin/main` (everything was pushed; only the
local version-bump commit needed recreating) + full rebuild — CLAUDE.md PCP
section now carries the never-touch-the-mount rule. Prior:
**PRO-1241 DONE — all order money fields GROSS (tax-inclusive)
per contract v1.4.0 §5.** MiuMjau prod verification (PRO-1202)
showed line items serialized ex-tax (bare `get_total()`) under a gross `total_amount` —
per-SKU revenue understated ~24% (median `unit_price/catalog.price` ≈ 1/1.24, Estonian
VAT). Contract synced byte-identical to **v1.4.0** (engine `2dec424`, md5 `b285ded8…`,
commit `434ffee`): §5 "Amount semantics" (all order money gross), §6 `plugin_magento`
source constant (no code change for us) + profiling opt-out enforcement documented (our
F3-49 sender-side omission already conforms). Code (`150e04e`): `OrderPayloadBuilder` —
the single money chokepoint (live hook, flusher retries, order backfill all build through
it at send time) — now wires `line_total = get_total() + get_total_tax()`, `unit_price =
gross line ÷ qty` (post-discount basis per §5, no longer `subtotal/qty`), line
`discount_amount` = the gross subtotal-vs-total delta, order `discount_amount =
get_total_discount(false)`; `total_amount` unchanged (already gross incl. shipping). No
wire-SHAPE change, values change basis. §5 sender invariant `Σ line_total + shipping ≈
total_amount` pinned in unit tests (taxed multi-line + discounted, zero-tax, rounding
edge, gross-discount arg pin) and integration (REAL WC tax engine: 24% rate + fixed-cart
coupon + taxed shipping; zero-tax case). Mock deliberately does NOT reject on tax basis
(live doesn't either — §5 invariant is monitoring, not a 4xx; documented at the route).
Docs: DECISIONS PRO-1241 (supersedes F3-22's amount serialization, banner added),
CLAUDE.md gross-money note. Gates: **ci:strict exit=0**; **integration OK (146 tests,
721 assertions, +2)** via the PRO-1240 auto-snapshot path (restore verified
`tenant_name='Smaily Connect test'`). **Live-walk `bin/walk-pro1241-gross-orders.cjs`
LIVE OK 9/9** against the sandbox: gross line_total/unit_price/discount on the wire,
invariant exact (55.80 + 6.20 = 62.00), engine accepted (processed=1, zero errors[]),
F3-44 stored exchange confirms; residue = ONE sandbox order row (external_order_id 2852)
+ auto-created customer `pro1241-gross@example.com`; store-side fully cleaned (order via
`wc_get_order()->delete(true)`, tax rate/options restored). **Deployment dependency:**
the one-time historical MiuMjau order re-sync (net→gross correction) rides the
engine-side PRO-1233 purge + re-backfill window (~2026-07-14), engine-coordinated —
release this (human-gated, separate step) before the MiuMjau flip so live+backfill
orders go gross. Prior: **PRO-1240 DONE — automatic `smly_rec_*` snapshot/restore
around integration runs.** `bin/run-integration-tests.sh` (= `composer run
test:integration`) now snapshots the DEV site's `smly_rec_*` options to
`~/.local/state/smaily-connect/smly_rec_snapshot.json` (mode 600, outside the repo,
`.prev.json` rotation) before the suite and — even on suite failure, via an EXIT
trap — restores them secret-safely afterwards (JSON over STDIN into `docker exec -i …
wp eval-file bin/restore-smly-rec-options.php`, never on a command line) and verifies
the restored `tenant_name` (loud warning on `MiuMjau`/fixture). A fixture/empty state
never overwrites a good snapshot; an intentionally disconnected dev site is not
auto-reconnected. Closes the F3-53 / LESSONS §2.17 memory-based-discipline gap that
twice killed the dev sandbox connection. Proof run: integration 144 OK (697
assertions) via the new path, restore verified `tenant_name='Smaily Connect test'`;
ci:strict exit=0. Docs updated same commit: CLAUDE.md (live-walk + filtered-runs +
TENANT-scoped notes), LESSONS §2.17 mechanical-guard addendum. Prior:
**v3.6.0 RELEASED.** Full GH release on the fork, tag
`v3.6.0`, target main, **Latest** (non-prerelease); asset `smaily-connect.zip` is the
locally-built verified ZIP (clean build-hash `f8903ce`, 1 075 310 B — re-verified
byte-identical AFTER `release.yml` fired on publish and failed harmlessly as expected
(no wp-cli in the runner); the asset was NOT clobbered, per the CLAUDE.md release
note). Contents: PRO-1224 canonical `woo-<id>` identity + `tags.product_id`, PRO-1230
§3b `catalog/remove` on hard delete, merchant docs site + in-plugin Documentation
links. Gates were green at prep (3.6.0 release-gate row in `docs/audits/INDEX.md`):
delta security+quality re-audit **0 Crit/High/Med**, PCP on the built ZIP clean except
the intentional `Update URI` (F3-35), ci:strict exit=0, integration 144 OK,
PRO-1224/1230 live-walk LIVE OK 20/20. **Deployment dependency:** MiuMjau's update to
3.6.0 must ride the coordinated engine-side purge + full re-backfill (engine PRO-1233,
week of 2026-07-14) — do not update the pilot store before the engine flip. Prior same
day: **Contract re-synced byte-identical (engine `2ff57e8`, md5
`1777746b…`) — PRO-1234.** Doc-only delta since our `8a0749f` sync, two engine commits:
`2ff57e8` (§3 identity clarify: a merchant-entered SKU, if ever sent, goes in
`tags.merchant_sku` — NEVER in `external_id`, which carries the platform variant id and
drives collision detection; engine consumes `tags.merchant_sku` nowhere today) and
`6b225fb` (setup-exchange endpoints map now carries `ingest_catalog_remove`). CC-8
conformance verified: plugin already conforms — merchant SKU appears on NO rec-engine
wire path (PRO-1224 dropped it entirely; `CatalogPayloadBuilder` `external_id` = raw
`get_id()`), and `Client::catalog_remove()` already resolves
`endpoints[ingest_catalog_remove]` with the absolute-path fallback (the fallback is now
for pre-`6b225fb` stored maps, no longer load-bearing for fresh connections). Mock moved
in the same sync: setup-exchange map now serves `ingest_catalog_remove` (14 keys); stale
"speculative key" Client docblock fixed. **No wire-SHAPE change → no live-walk needed**
(prose clarify + map addition already exercised by ClientTest both ways). Gates:
ci:strict exit=0; integration not run (doc + mock-map + comment delta only). Prior:
**v3.6.0 RELEASE PREPARED** (published later the same day — see
the head of this note; the release is the prerequisite for the MiuMjau key-migration,
engine PRO-1233, week of 2026-07-14). Version bumped 3.5.0→3.6.0 in all pinned spots
(`e1d20e5`); changelog + upgrade notice call out that already-connected stores need the
coordinated engine-side purge + full re-backfill (keys change to `woo-<id>`) BEFORE the
pilot flip. Re-audit policy TRIGGERED (REST retry-kick change + new outbound
`Client::catalog_remove()` + new `before_delete_post` surface, ~3.4k lines) → delta
security + code-quality re-audit run by a clean-context agent: **0 Crit/High/Med, 1 Low
(cross-flusher tombstone ordering race, accepted — follow-up: ask the engine whether a
plain upsert clears a tombstone's `recommendable=false`), 4 Info accepted** —
`docs/audits/2026-07-10-SECURITY_QUALITY_RE_AUDIT_PRO1224_PRO1230.md` + two INDEX rows.
Gates: ci:strict exit=0 (unit 500, vitest 236); integration not re-run (delta past the
integration-green feature commits is version/readme/i18n-refs only; sandbox connection
untouched). Full local build sequence run (admin+client JS, blocks, `bin/build-i18n.sh`
— new "Documentation" string now in the `.mo` — prod-vendor package, dev vendor
restored). **PCP on the built ZIP: clean except the intentional `Update URI`** (one
gate-time fix: upgrade notice shortened under the 300-char limit). ZIP verified: clean
build-hash `f8903ce`, v3.6.0, required present, dev artifacts absent, ~1.07 MB —
`smaily-connect.zip` at the repo root, release notes drafted (scratchpad
`release-notes-3.6.0.md`). The `gh release create` / tag followed the same day —
RELEASED, see the head of this note.
Prior: **PRO-1224 + PRO-1230 LIVE-WALK DONE against the "Smaily
Connect test" sandbox** — `bin/walk-pro1224-1230.cjs`, LIVE OK, 20 checks. Proven on the
REAL engine: catalog rows key `sku=woo-<id>` + `tags.product_id` = RAW canonical parent
id (simple AND variable — variation rows key `woo-<variation_id>`, group to the parent);
a product WITH a merchant WC SKU still keys `woo-<id>` and the merchant SKU appears
NOWHERE in any wire payload; an order's `items[]` join on the same `woo-<id>` keys —
all accepted (processed, no errors[]; F3-44 exchanges stored). §3b live proof
(PRO-1230): trash enqueues ONLY the soft in_stock=false row (zero `catalog.remove`);
a hard-deleted PARENT flushes ONE `catalog/remove` → live engine `outcome=removed`
(variable parent: removed_products=1, rows_tombstoned=2; simple: removed_products=1)
— a REAL removal, not a not_found, because the §3b match hit the walk's own freshly
synced `tags.product_id`. Dev wp-env re-connected to the sandbox via a fresh setup
token (secret-safe STDIN exchange; token consumed + file deleted); `smly_rec_*`
snapshot saved host-side for post-suite restore (LESSONS §2.17). Still pending: the
one-time engine-side purge + full re-backfill of already-synced stores (coordinate
with the engine before the pilot flip). Prior: **PRO-1230 DONE — hard-delete → §3b `catalog/remove`;
landed on main, UNRELEASED.** A permanently deleted PARENT product (incl. purge-from-
trash — `before_delete_post` fires for both) now enqueues ONE `catalog.remove` row via
`CatalogHookHandler::on_hard_delete_product` (Bootstrap rebind; `wp_trash_post` keeps
the F3-40 in_stock=false soft path untouched). Payload = the RAW un-prefixed CANONICAL
parent id (`SkuResolver::product_group_id()` = `tags.product_id`; engine confirmed
2026-07-10 the §3b match is that exact string — NOT `woo-<id>`). Routing: single
VARIATION delete keeps the per-SKU soft path (§3b would tombstone surviving siblings);
translation delete re-syncs the canonical (P4); auto-draft GC skipped; per-variation
soft rows from WC's cascade delete are pre-claimed into the one remove. New
`CatalogRemoveFlusher` (own AS hook `smly_rec_flush_catalog_remove`, 60s tick, added to
the Event-Log retry kick list) drains the new `catalog.remove` event type from the
shared queue — §3b is NOT D6 ({ok, removed_products, rows_tombstoned, not_found}, no
errors[]), so `AbstractD6Flusher` grew a protected `apply_response()` seam; on 2xx every
row is SENT with the per-row outcome (`removed`/`not_found` — a not_found is contract-
success, never a retry) stored per F3-44. `Client::catalog_remove()` resolves
`endpoints[ingest_catalog_remove]` w/ fallback `PATH_INGEST_CATALOG_REMOVE` (the v1.3.0
map doesn't carry the key — fallback is load-bearing). Mock moved in the same pass
(CC-8): §3b route w/ wrapper validation + exact-string `tags.product_id` matching.
Docs: DECISIONS PRO-1230 (+ F3-40 gap-closed note), CLAUDE.md trash/hard-delete note
rewritten; merchant docs site unchanged (background ingest detail, no user-visible
behavior change). Gates: **ci:strict exit=0** + **integration OK** (`sg docker`; new
E2E: hard-delete→§3b wire w/ tombstone match, trash-no-remove + purge-removes,
variation-delete soft path, variable-parent family remove). The §3b live-walk is DONE
(2026-07-10, see the head of this note); pre-PRO-1224 rows lack `tags.product_id` →
§3b not_found until the coordinated purge + re-backfill. Prior: **PRO-1224 CORE DONE —
canonical `woo-<id>` key everywhere +
`tags.product_id`; landed on main, UNRELEASED.** `Support\SkuResolver::resolve()` now ALWAYS
emits `woo-<canonical_id>` (the platform id; prefix `woo-`, not `wc-`) and NEVER the merchant
WC SKU field — reversing F3-36's "real SKU else `wc-{id}`" (the resolver PATTERN — one
chokepoint for catalog+order+browse, canonicalization, never-drop deleted-line fallback now
`woo-oi-<id>` — is unchanged). `CatalogPayloadBuilder` now emits `tags.product_id` = the RAW
canonical PARENT id (`SkuResolver::product_group_id()`) — grouping (PRO-1227) + removal
(§3b/PRO-1230) key; RAW, not `woo-`-prefixed, for **Shopify parity** (`tags.product_id =
product.id`) + the §3b example `["7620134"]` (caught by reading the shipped Shopify code +
contract, NOT PRO-1230's looser `woo-<product_id>` prose — LESSONS §2.20). Merchant SKU
**dropped entirely** (engine answer PRO-1225: consumed nowhere; never in `external_id` —
that's the raw platform id + collision key). Docs: F3-36 SUPERSEDED banner + full PRO-1224
entry in DECISIONS; CLAUDE.md SkuResolver note rewritten; LESSONS §2.20. Mock moved to the new
shape (records `tags`; scenario triggers re-keyed sku→`event_id` since `sku` is no longer
test-controllable). Gates: **ci:strict exit=0** (PHPCS clean, PHPStan OK, unit 483, tsc,
vitest 236) + **integration 140 OK** (`sg docker`). The PRO-1224 **live-walk** is DONE
(2026-07-10, see the head of this note); still NOT done: the **one-time engine-side purge +
full re-backfill** of already-synced stores (every key changes `wc-<id>`→`woo-<id>`) — must be
coordinated with the engine before the pilot flip. **PRO-1230** (hard-delete → §3b) now
unblocked on the contract + `tags.product_id`. `external_id` decision resolved (omit merchant
SKU). Prior: **Contract synced to v1.3.0 (engine `8a0749f`, md5 `1886669e…`)** — additive MINOR
(PRO-1229/1228): §3b `catalog/remove`, sharpened `sku` identity rule, `tags.product_id`,
soft-removal lifecycle. Prior: **Merchant documentation site + in-plugin docs links —
landed on main, UNRELEASED.** New `docs/site/index.html`: a single self-contained
**bilingual (EN/ET)** HTML page (7 sections — Overview, Getting started/wizard,
Settings, Importing, Error messages, FAQ, Data & privacy) built to look and work like
the Shopify docs at `connect.smaily.com/docs`; content written from real plugin
behavior (no Shopify-isms — no OAuth prompts, no 60-day order window, WP Consent API
companion, Action Scheduler, WP Privacy tools). No build step, no external deps; hosted
separately, **live at https://smaily.com/connect-woo/**, excluded from the ZIP via
`.zipignore`. `docs/INSTALL.md` → thin pointer; CLAUDE.md/INDEX.md carry the keep-current
rule (update the site in BOTH languages in the same commit user-visible behavior
changes). Plugin now links to the docs from the **wizard + Settings screens** (a visible
"Documentation" link at the top of `admin/wizard.php`'s mount — help material one click
away on install) and the **Plugins page** (action link + row meta); every UI link
resolves through `Constants::docs_url()` (const `DOCS_URL`, filter
`smaily_connect_docs_url`) — one line to change when Smaily docs move to
`connect.smaily.com` (the long-term plan: each plugin its own home there). New string
"Documentation"/"Dokumentatsioon" in `.pot`+`-et.po` (`.mo`/`.json` regenerate at
package time). Commits `e57bcea` (site+doc updates), `df8a9c0` (in-plugin links),
`5db99cd` (CLAUDE note). Gates: **ci:strict exit=0** (PHPCS 0 errors, PHPStan OK, unit
480, vitest 236); PHPCS clean on the 3 touched PHP files. Integration NOT run (wp-env
down; change touches no ingest/queue/REST data path the suite covers — admin-UI-only,
ci:strict is the relevant gate). No release cut. Prior: **F3-55 — backfill progress:
users WALKED vs contacts SYNCED;
v3.5.0 RELEASED.** Prike: "contact sync shows 30k contacts going to Smaily, we have 16k
opt-ins" — the WIRE was correct (F3-48 audience filter POSTs only the mode's audience),
but `total_count=count_users()`, `processed_count` counts rows walked, and the UI
labelled that walk count "contacts synced" (`Step2Subscribers` + `Step6Done`). Fix
(`5104950`): migration 008 adds cumulative `synced_count` (audience members handled =
POSTed + already-fresh; the walk keeps driving percent/ETA — an audience-based
denominator would freeze through opted-out ID ranges); `ContactAudience::
count_audience()` = mode-aware SQL count NEXT TO `should_sync_user()`, integration test
pins the two halves agree in every mode; `/backfill/status` carries `synced` +
`audience_estimate` (contacts only, estimate only on non-running polls); UI copy —
pre-start "about N of them will be synced to Smaily as contacts" (only when the mode
narrows), running "Checked X of Y users — Z contacts synced", done "Done — Z contacts
synced (X users checked)"; et translations, i18n rebuilt (build-i18n ×2, admin-bundle
JSON verified). Engine backfills untouched. Also STABILIZED the recurring
`EngineAutomationsSection` dropdown vitest flake (`f92e4ef` — await the option, not the
select; failed 2× today under loaded parallel runs). Gates: ci:strict exit=0 (unit 480,
vitest 236); integration FULL 139/674 (+2); connection snapshot/restored. **v3.5.0
RELEASED** per recipe (build-hash `ea5bce0`, ZIP ~1.07 MB verified incl. migration 008,
PCP clean except intentional F3-35, audits-register row, GH release Latest). Prike saab
öelda: andmevoog oli kogu aeg õige — 3.5.0 näitab seda ausalt. Prior same day:
**F3-54 — the REAL Prike fatal found and fixed; v3.4.3 RELEASED
(critical).** Martin's correction (fatal at the option guard, line 166; admin off-toggle
didn't stop it) invalidated the F3-53 poison-row theory: the crash is OUR seam —
`SettingsEndpoint::save_woocommerce` wrote `smaily_connect_abandoned_cart_status` as a
BARE BOOLEAN (WP stores `'1'`/`''`) while THREE consumers offset into it as an array
(legacy email pass; `Options::get_woocommerce_settings_from_db`; inverted in
`EnvDetector`, where `(bool)` on a disabled array read as ENABLED). PHP 8 repro'd:
`'1'['enabled']` and `''['enabled']` both throw "Cannot access offset of type string on
string". Every store that saves the WooCommerce tab / wizard Step 3 corrupts the option —
Prike crashed loudly; the dev env never saved that tab (option absent), and the guard
test seeded the option ITSELF in the array shape, so the seam was structurally invisible
(LESSONS §2.19). Fix (`8c1c9d2`): (1) `Options::abandoned_cart_status()` +
pure `normalize_abandoned_cart_status()` — ONE shape gate, all consumers read through it,
corrupted stores heal automatically; (2) the legacy email pass dispatches ROUTER-FIRST
(`AutomationRouter::trigger_automation('abandoned_cart', …)` — wizard mapping row is the
workflow source; multilingual + F3-48 force_opt_in + F3-44 exchange capture; ApiException
= transient → retry) with fallback to the legacy `autoresponder_id` for pre-wizard
stores; enabled-with-neither-source logs once per pass, carts stay pending; (3)
`save_woocommerce` writes the ARRAY shape and PRESERVES `autoresponder_id` (3.4.x
destroyed it); (4) hydrate reads via the normalizer. Tests: +6 unit (normalizer), +5
integration (`AbandonedCartSettingsSeamTest` — REAL writer + REAL reader in one
scenario). Gates: ci:strict exit=0 (unit 480, vitest 232 — one pre-existing FLAKY:
`EngineAutomationsSection` "filters INACTIVE workflows" failed once under the parallel
full run, passes isolated ×2 + on rerun; T2.4 surface, untouched here); integration FULL
137/652; sandbox connection snapshot/restored (tenant verified). **v3.4.3 RELEASED** per
recipe (clean build-hash `597ae8f`, ZIP verified ~1.06 MB, PCP-on-ZIP clean except the
intentional F3-35 finding, audits-register row added, GH release Latest). **Prike:
install v3.4.3 as a proper update — no manual option cleanup needed** (the normalizer
heals the corrupt value; the interim `wp option delete
smaily_connect_abandoned_cart_status` remains valid until then; the v3.4.2 legacy-cron
cleanup is included). Prior same day:
**F3-53 — Prike abandoned-cart PHP 8 fatal loop + legacy WP-Cron
resurrection fixed.** Prike (installed the new module over the old one, no in-place upgrade)
hit a 15-minute fatal loop on `smly_plus_abandoned_cart`: old-writer `cart_content` rows
deserialize to string items, `prepare_products_data()` read `$cart_item['product_id']`
unguarded (PHP 8 fatal, cart stayed `mail_sent NULL`, whole pass aborted every tick) — and
the legacy WP-Cron events were alive because `Lifecycle::activate()`/`check_for_dependency`
re-scheduled them after WPCronAuditor's one-time clear, with `Cron::smaily_sync_subscribers`
still add_action-registered (= the F3-47 language clobber runnable daily, on Prike of all
stores). Fixes: (1) poison-row hardening in the legacy email pass — non-array cart_content
terminal-marked + logged, non-array/keyless items skipped, per-cart `try/catch (Throwable)`
backstop terminal-marks a throwing cart (deterministic ⇒ would recur forever); (2)
`Lifecycle::set_scheduled_actions()` + both call sites REMOVED (AS owns scheduling;
deactivate clears stay); (3) the `smaily_connect_cron_sync_subscribers` add_action removed —
the mass-send is uninvocable (method kept for the upstream diff). Tests: +2
AbandonedCartGuardTest (poison shapes incl. the exact Prike string-items case + the
Throwable backstop via a throwing `pre_http_request`), +3 new LegacyCronScheduleTest
(no callback registered; WC activation doesn't re-arm; scheduler method gone);
EnvScrub now also clears `smaily_connect_abandoned_cart_fields`. Gates: ci:strict exit=0
(PHPUnit unit 474, PHPCS 0 errors, PHPStan clean, vitest 232, tsc/eslint clean);
integration full suite OK (131 tests, 620 assertions; +5 new). NB the full suite
OVERWROTE the dev-site sandbox connection with fixture values (`re-fixture.test` /
"MiuMjau"-named fixture) — snapshotted before, restored after, verified
`tenant=Smaily Connect test, connected=1`; §2.17's "scrub touches only the tests site"
does NOT hold for the connection options, follow the CLAUDE.md snapshot/restore rule.
Docs: DECISIONS F3-53, LESSONS §2.18 (+ restored the `## 3` header §2.17's commit
accidentally ate). Client-side mitigation sent to Prike's dev meanwhile: abandoned cart
OFF in settings + `wp cron event delete` × 3 legacy events. Same day, Erkki's call
("teeme kohe korda ja siis release"): **F3-53 addendum — abandoned-cart `language` now
routes through ContactLanguageResolver** (`0014d76`; the legacy helper's cron fallback
sent `language:''` = wipes the contact's stored language — the F3-47 class at
abandoned-cart scale; key omitted when unresolved, integration test captures the real
wire body at the `pre_http_request` seam and pins `language='en'`). Then
**v3.4.2 RELEASED** per the CLAUDE.md recipe: bump in all six places + CHANGELOG.md
backfilled 3.2.0–3.4.1 (it had stalled at 3.1.0), committed BEFORE the build → clean
build-hash `d6fb061`; ci:strict exit=0 (re-run after bump); integration FULL suite OK
(132 tests, 627 assertions; connection snapshot/restored); admin+client+blocks rebuilt;
i18n skip per recipe (no admin-string/.po changes, artifacts current); prod-vendor ZIP
built + verified (v3.4.2 everywhere, required present, dev artifacts absent, ~1.06 MB);
PCP on the BUILT ZIP clean except the intentional `plugin_updater_detected` (F3-35);
audits-register 3.4.2 gate row added. GH release `v3.4.2` on the fork (normal release,
Latest), ZIP attached. **Prike next step: install v3.4.2 as a proper plugin update** —
the update itself clears the legacy WP-Cron residue (`maybe_run_upgrade → Activation::run
→ WPCronAuditor`); then abandoned cart can be re-enabled (poison rows will terminal-mark
+ log on the first tick). **Open (BACKLOG): rewrite abandoned-cart onto the new
namespaced pipeline** (own store shape instead of `serialize(get_cart())`, guest
capture, Event Log observability) — deferred, legacy path is hardened; separate sub-PR
with its own plan/checkpoint. Prior:
**v3.4.1 RELEASED — T2.4 pilot-feedback UI fixes + contract
v1.2.0 sync (`recipe_en`).** Patch release per the CLAUDE.md recipe: version bumped in all
six places, committed BEFORE the build → clean build-hash `ae3bc3d`; ci:strict exit=0
(PHPUnit unit 474, PHPCS 0 errors, PHPStan clean, vitest 232, tsc/eslint clean);
admin+client+blocks rebuilt; i18n artifacts current from the same-day T2.4 build-i18n run
(no admin-string changes since — skip per CLAUDE.md); prod-vendor ZIP built + verified
(v3.4.1 everywhere, required present incl. `dist/admin/admin.js`,
`dist/public/js/sc-runtime.js`, `blocks/*/build`, `vendor/autoload.php`, `composer.json`,
`languages/*.mo` + admin-bundle JSON; tests/docs/node_modules/admin-src/dev-vendor absent;
~1.06 MB); **PCP against the BUILT ZIP clean except the single intentional
`plugin_updater_detected`** (F3-35). No security re-audit — delta is React-admin-only
(shipped-PHP delta = version-bump lines; re-audit policy not triggered; judgement recorded
as the 3.4.1 row in `docs/audits/INDEX.md` per the 3.3.x lesson). No integration full-suite
run (PHP delta mock/test-only; sandbox connection preserved; the T2.4 automations-suite run
was OK 6). GH release `v3.4.1` on the fork (normal release, Latest), ZIP attached. Prior
same day:
**T2.4 — engine-automations UI feedback fixes (Erkki's real-store
test of v3.4.0; F3-52 addendum).** Five fixes, all React admin — PHP untouched. (1) **Language
mode is STORE-GLOBAL** (F3-52 addendum): the display mode derives ALWAYS from the store's
structure (`deriveLanguageMode`), uniformly for every row; a server row's stored
`language_mode` is a wire fact only and is never honoured for display (the sandbox's
walk-saved `single` `replenish_due` row rendered one dropdown while its neighbours got the
per-language table). New pure `convertAutomationMap` translates stored maps at hydrate —
single `{id}` → per_language `{fallback:id}` (languages unpicked); per_language → single
`{id:fallback}` (no fallback → `{}`, merchant re-picks) — and the PUT sends the derived mode.
(2) **Cooldown input UX:** a local typing draft (empty allowed — no snap-to-0, no "0…"
prefix), commit clamped to 1–365 on blur, an empty/garbage draft reverts to the previous
value; implemented as a section-local `CooldownField`, the shared NumberInput primitive's
immediate-commit behaviour untouched (other call sites). (3) **Empty test-address warning:**
an `enabled && test_mode && test_emails=[]` row gets an inline warning-tone note (the engine's
test fire path sends ONLY to the listed addresses — an empty list means nobody ever gets an
email, silently); a warning, not an error — saving stays allowed. (4) **Human generic error
banner:** `classifyAutomationsFailure`'s generic branch now leads with a human message
("Connecting to Smaily Campaign Intelligence failed (HTTP nnn). Check the connection on the
Campaign Intelligence tab and try again.") and demotes the raw technical error (the old
"GET /… → 401" headline, Erkki's deleted-key case) to a new `AutomationsFailure.detail`
rendered as a small detail line; the save path appends the detail in parentheses; the
key_rejected banner already pointed to the Campaign Intelligence tab — unchanged.
(5) **Forward-compatible `recipe_en?`:** the catalog type gained the optional field; non-et
admin locales show it when present, else `recipe_et` (`pickRecipe` — consistent with the
name/description locale logic). Mock + contract deliberately NOT touched — they sync in
their own pass after the engine deploy lands (do not depend on it). i18n: 3 new strings,
et translations complete (build-i18n run twice — extract then compile; 0 untranslated;
translations verified in the admin-bundle JSON). Tests: +24 vitest (conversion both
directions + uniform-mode buildRows, pickRecipe, save-path detail, classifier messages/detail
×6, cooldown draft/revert/clamp ×3, empty-address warning, recipe_en render ×2, banner detail
line; the Settings save-helper now blur-commits like the real flow). Gates: ci:strict exit=0
(PHPUnit unit 474, PHPCS 0 errors, PHPStan clean, vitest 232, eslint/tsc clean); PHP delta
zero — no integration run (would scrub the sandbox connection). Prior same day:
**v3.4.0 RELEASED — engine-run automations settings (T2) GA.**
Release gate on top of the T2.3 live-walk + T2 security re-audit (both below, same day):
version bumped in all six places (plugin header/constants, package.json, readme.txt stable
tag + changelog + upgrade notice, ConstantsTest, both test bootstraps), committed BEFORE the
build → clean build-hash `aa42ce6`; ci:strict exit=0 (PHPUnit unit 474, PHPCS 0 errors,
PHPStan clean, vitest 208, tsc/eslint clean); admin+client+blocks rebuilt; i18n artifacts
current from the T2.2 build-i18n run (no admin-string changes since — skip per CLAUDE.md);
prod-vendor ZIP built + verified (v3.4.0 everywhere, required files present incl.
`dist/admin/admin.js`, `dist/public/js/sc-runtime.js`, `blocks/*/build`, `vendor/autoload.php`,
`composer.json`, `languages/*.mo` + admin-bundle JSON; tests/docs/node_modules/admin-src/
dev-vendor absent; ~1.05 MB); **PCP against the BUILT ZIP clean except the single intentional
`plugin_updater_detected`** (Update URI clobber-guard, F3-35 — note the old `(BETA)` name
finding is gone since GA). GH release `v3.4.0` on the fork (normal release, no prerelease),
ZIP attached. No integration full-suite run in this pass (would scrub the sandbox connection;
PHP delta since the T2.1-gated suite is zero). Prior same day:
**T2.3 — automations live-walk GREEN against the real engine
(sandbox).** Dev wp-env re-connected via secret-safe STDIN exchange — the stale connection
still pointed at PRODUCTION MiuMjau (the exact CLAUDE.md trap); now `tenant_name="Smaily
Connect test"`, verified before any traffic. New `bin/walk-t2-automations.cjs` (tenant
hard-gate `sandbox_tenant_not_production`, all calls through the plugin's
`Client::automations_*` methods, not curl): **15/15 checks PASS** — §11 catalog 200 with the
4 pet-sector triggers (`replenish_due, winback_rescue, life_stage, post_purchase`), all 6
fields + `language_modes=["single","per_language"]` + `docs` URL; §12 initial config 200
(0 rows, fresh tenant = fail-closed); §13 valid PUT (all 8 fields, test_mode=true) →
`{ok:true, upserted:1}`; GET round-trip returns every value unchanged **and
`configured_via='plugin'` (the brief's acceptance criterion)**; invalid PUT A (enabled
without `automation_map.id`) → 422 with the v1.1.0 INDEXED `errors[]`
(`{index:0, trigger_key, field:"automation_map", message:"automation_map.id on nõutav"}` —
live proof the indexed shape is deployed); invalid PUT B (`per_language` without
`fallback`) → 422; invalid key → 401 `unauthorised`; fail-closed cleanup PUT
(`enabled=false, test_mode=true`) verified by GET — no enabled placeholder row left in the
sandbox. **QA checklist (brief) coverage:** (1) catalog renders from the API/new trigger
without a release — walk `catalog_get_200` + vitest "renders an unknown catalog trigger
dynamically" (browser render = manual pilot check); (2) no cross-store catalog cache — code
fact: the proxy/UI cache NOTHING (F3-51 rule 1), every GET hits the engine; (3) enabled
without workflow-id → 422 at the field — walk `put_invalid_missing_id_422_indexed` + vitest
`issuesByTrigger` binding + pre-validation tests (in-browser field render = manual pilot
check); (4) per_language without fallback → 422 — walk `put_invalid_no_fallback_422` +
vitest; (5) reopen shows GET state — walk round-trip + F3-52 rule 4 (fetch on every open,
no cache) + vitest dirty-draft tests (browser reopen = manual pilot check); (6) test_mode
default true + separate confirmed go-live — vitest fail-closed default row + "requires a
confirm before switching test mode off"; walk proves the test_mode=true round-trip
(confirm dialog in browser = manual pilot check); (7) missing/bad key → clear error — walk
`invalid_key_401` + unit 401→502 `api_key_rejected` mapping + vitest key-rejected banner.
The brief's final acceptance leg — test address receives the email on the nightly engine
run — is engine-side, NOT plugin-provable: manual pilot check. **Security re-audit on the
T2 surface run same day** (`docs/audits/2026-07-07-SECURITY_RE_AUDIT_T2_AUTOMATIONS.md` +
INDEX row): 0 Critical/High/Medium; 1 Low FIXED in the pass (engine-origin `docs` URL now
scheme-guarded `isHttpUrl()` before rendering as an anchor href); 3 Info accepted; also
swept the un-registered F3-49/F3-50 delta — clean. Prior same day:
**OrderBackfill full-suite flake RESOLVED — stale live-walk
order residue, NOT cross-test state.** The 3 recurring `RecEngineOrderBackfillTest` count
failures (+1 on every order count) were caused by ONE order sitting in the dev wp-env
`wc_orders` table since 2026-06-19: the F3-43 live-walk's `wc-label-printed` custom-status
order. Its cleanup used `wp_delete_post()` — a silent NO-OP for HPOS orders — and the
test's own `delete_all_orders()` swept via `wc_get_orders` + registered statuses, which
cannot see an unregistered custom status, while the backfill's F3-42 denylist SQL counts
it as a sale. Once probed (raw wc_orders dump at assert time) the failure was
deterministic, isolation included — the earlier "green in isolation" reads reflected
different env state, not test ordering. Fix: `delete_all_orders()` now sweeps STATUS-BLIND
off the active order table (reuses `OrderBackfillJob::table_spec()`); order cleanup in
`RecEngineOrdersTest::tearDown()` + `bin/walk-f3-43-orders.cjs` + `bin/walk-3.3-orders.cjs`
switched to `wc_get_order()->delete(true)`; bonus one-liner — `RecEngineMockServer::
terminate()` uses `defined('SIGTERM') ? SIGTERM : 15` (pcntl absent in the wp-env CLI →
end-of-run fatal gone). Asserts untouched. Gates: full integration suite green TWICE in a
row (`OK (126 tests, 594 assertions)` both runs, no shutdown fatal), ci:strict exit=0.
LESSONS §2.16. Prior same day: **T2.2 — engine-triggered automations config, React UI (F3-52)**.
The "Engine-run recommendation automations" sub-section renders UNDER the store-run
WooCommerce automations (Step 3 / WooCommerce tab): catalog-driven trigger cards (§11 —
no hardcoded keys, a new engine trigger appears without a plugin release; `_et`/`_en` copy
by admin locale, `recipe_et` + catalog `docs` link always), per trigger enable-toggle +
workflow picker (useWorkflows; per-language rows + fallback radio on multilingual A/B sites
→ `language_mode:"per_language"`, else `single`), cooldown 1–365 (default 7), and the
fail-closed test-mode block (`test_mode` default ON, up-to-50 test addresses, "Activate for
real…" as a SEPARATE confirmed action — never the enable toggle). ONE Save, TWO parallel
requests: the engine slice joins the WooCommerce tab's sticky-footer Save (and the wizard
Step-3 Continue) but keeps its OWN dirty bit — on partial failure (local POST ok, engine PUT
failed) only the engine section stays dirty with its error in-section; §13 all-or-nothing ⇒
a 422 keeps the whole slice dirty, errors[] bound to rows/fields by trigger_key/index.
Round-trip: GET on every open is the truth (dirty draft survives a tab switch), PUT sends
every rendered row with all 8 fields, `daily_cap` passes through GET→PUT untouched, §12
read-only fields stripped at hydrate; a config row missing from the catalog is neither
rendered nor sent. Not connected → upsell banner (Settings: CTA to the Campaign Intelligence
tab; wizard: next-step hint + a post-connect "back to Step 3" banner in Step 4). Errors: 503
→ upsell state; 502 api_key_rejected → reconnect banner; other → retry banner; skeleton on
load. New: api/automations.ts, state/engine-automations.ts (pure rows/validation/save-orch),
hooks/useAutomationsData.ts, components/steps/EngineAutomationsSection.tsx; slice + 5 actions
in the shared reducer. i18n: bin/build-i18n.sh run, all new strings translated in
smaily-connect-et.po (0 untranslated). Tests: 44 new vitest (engine-automations logic 28,
reducer slice 4, section component 9, Settings save-orchestration/partial-failure 3).
DECISIONS F3-52. Gates: ci:strict exit=0 (PHPUnit unit 474, PHPCS 0 errors, PHPStan clean,
vitest 208, tsc/eslint clean); PHP untouched — no integration run required for this UI
sub-PR. **Next:** T2 live-walk against the sandbox when the engine side is ready (the
OrderBackfill full-suite flake is RESOLVED — see the top entry). Prior same day: **T2.1 —
the PHP layer** below.)_

_(T2.1 record follows — same day:_ **T2.1 — engine-triggered automations config, PHP layer (F3-51)**.
Contract synced to **v1.1.0** (commit 9ec2ff8, engine c16377e+7b5b922, byte-identical md5
`7e41726bcd17fab163586b7f97093e0d`): §11 GET /automations/catalog, §12 GET /automations/config,
§13 PUT /automations/config — the engine-run automations (replenishment/win-back enrolment into
merchant-built Smaily workflows) get their plugin-side CONFIGURATION surface; execution never
touches the plugin. T2.1 ships the PHP layer in the same pass as the sync (LESSONS §2.7 — mock
+ code move with the doc): `Client::automations_catalog()/automations_config()/
put_automations_config()` (map keys `automations_catalog`/`automations_config` + new
`PATH_AUTOMATIONS_*` fallbacks — load-bearing for every pre-v1.1.0 connection, "Map age" §1;
first PUT verb in the Client, wire-pinned), mock-engine routes with strict §11–§13 validation
(all-or-nothing indexed 422, Estonian custom-check messages, engine-stamped
`configured_via`/`updated_at`) + `automations_*` endpoints-map keys, and the admin REST proxy
`REST\AutomationsEndpoint` (GET catalog / GET config / PUT config; `is_connected()` gate 503;
**no cache, no wp_options copy — the engine's GET is the source of truth**; PUT forwards
`configs` as-is, engine 422 passes through verbatim, engine 401 → 502 `api_key_rejected`; wired
via EndpointRegistry + expected_routes). Tests: ClientAutomationsTest (8) +
AutomationsEndpointTest (9) unit; RecEngineAutomationsTest integration (catalog shape, PUT→GET
round-trip, all-or-nothing 422 with row/field binding, wrapper-422 without index, 401, gate).
DECISIONS F3-51. Gates: ci:strict exit=0 (PHPUnit unit 474, PHPCS 0 errors, PHPStan clean,
vitest 164, tsc/eslint clean); integration — RecEngineAutomationsTest `OK (6 tests, 83
assertions)` in isolation; full suite 126 tests / 590 assertions with **3 pre-existing
RecEngineOrderBackfillTest failures that reproduce IDENTICALLY on clean main** (stash-verified,
same env/day: 120 tests, the same 3 failures without any T2.1 code — NOT a T2.1 regression;
**RESOLVED 2026-07-07, see the top entry**: the cause was a stale custom-status order the
2026-06-19 F3-43 live-walk left in the dev DB, not cross-test state). Next: T2.2 — the React
settings UI (**shipped, see the T2.2 entry above**).
Prior: 2026-07-03 —)_

**v3.3.2 — browse 0-events on CookieYes RESOLVED the RIGHT way (F3-50)**: root cause was the missing free `wp-consent-api` companion plugin, NOT a CookieYes incompatibility (CookieYes registers into the WP Consent API once it's installed). The 3.3.1 CookieYes cookie-parser was a mis-fix (Erkki caught it — per-vendor code + CookieYes docs prove standard support) and is **reverted**; 3.3.2 keeps browse consent on the standard WP Consent API + adds a `NotificationManager` admin advisory guiding merchants to install `wp-consent-api`. MiuMjau fix = install that plugin (wp-admin). Prior same day: **v3.3.1** (reverted) and **F3-49 DONE — browse events carry `smaily_visitor_token` (cold-start), NOT rec_id/email; browse attribution stays order-signal-driven** — resolves the browse-identity gap Erkki raised 2026-07-01. The beacon sent only `session_id`, so contract §6 per-event identity-resolution + retroactive-binding never fired and the async order-attribution path-3 was inert. Engine-team answer (2026-07-03): browse does NOT feed attribution (order `smaily_rec_id` + email-click drive `direct`/`exact_later`/`indirect_*`; browse would at best give the soft `assisted_view`) — so we DON'T add rec_id/email to browse, but DO add the opaque `smaily_visitor_token` for future cold-start personalization (the engine binds the browse row via it; ingest already accepts the field). Profiling opt-out on the token path is engine-side (server-enforced 2026-07-03); guest-browse-session-only = accepted v1 limitation. Wired into `enrich()` (omit-on-empty) + JS/integration/live-walk coverage; DECISIONS F3-49. Prior: 2026-06-30 — **F3-47 SP-A DONE — contact-sync language via `ContactLanguageResolver`**.
Managed (non-pilot) client Prike: ~1000 Smaily contacts drifted to language `en`. Root cause —
the upstream plugin's daily "sync all subscribers" cron derives language from the cron-unsafe
`Helper::get_current_language_code()`, which in a cron tick returns `get_locale()` = the WP
**site** locale; Prike's WP locale is `en` but its WPML content default is `et`, so the cron
mass-pushed `en` daily and out-raced the merchant's (correct) Make automations
(`_user_preferred_language`/`wpml_language`, default `et`). Our own new live path had a sibling
latent bug (`get_user_locale()` + always-set `language` key). Fix (SP-A): one shared
`Support\ContactLanguageResolver` — context-independent, mirrors the Make sources
(`_user_preferred_language` → latest order `wpml_language` → WPML default via `DetectorFactory`
→ site-locale short code), normalises to `et`/`en`, and **omits `language` on empty** (absent
preserves Smaily's value, empty wipes). Wired into `HookHandler` (`for_user`/`for_order`,
omit-when-empty on all three payloads). Robust **without a live-store data check** (Erkki has no
direct shop access — we ship only the plugin): the latest-order tier preserves the non-`et`
minority. Decisions (Erkki): sync **all** registered customers regardless of consent; **no
guests**; **never send `is_unsubscribed`** (Smaily owns consent — the legacy path reset it,
another reason to migrate Prike off it). Contact sync is `setup_completed`-gated, independent of
the rec-engine → ships before Prike goes on the engine. Gates: ci:strict exit=0 (PHPUnit 404
+13, JS 158, PHPStan clean, PHPCS 0 errors); integration OK 119. **SP-B DONE** — `BackfillJob::build_subscriber_payload` adds `language` via the same resolver
(omit-on-empty), so a one-off backfill run = the corrective mass re-sync of the ~1000 (re-sends
each contact with the resolver's language, not the cron's stale `en`). **Pending sub-PRs:** SP-D
(replace legacy daily-cron bridge `on_contact_sync_tick` so the `en`-clobber stops — until then
the backfill fixes contacts but the daily cron can re-drift them), SP-E (lock `is_unsubscribed`
out of the payload), SP-G (cutover: Connect plugin → wizard → Make data-sync off). **NOTE: the
ad-hoc SP-D/SP-E plan is now SUPERSEDED by the F3-48 contact-sync mode engine** (below) — the
cron takeover + `is_unsubscribed`/`force_opt_in` handling fold into that engine.

**RELEASED v3.3.1 (2026-07-03)** — full GH release on the fork (`erkkimarkus/smaily-wordpress-plugin`,
build `8af6bc1`, ZIP ~1000 KB attached, tag `v3.3.1`, Latest, NOT a pre-release). Headline:
**CookieYes consent bridge** — browse tracking sent 0 events on CookieYes stores because the
beacon is fail-closed on the WP Consent API (`window.wp_has_consent`), which CookieYes doesn't
expose (confirmed live on MiuMjau). `detectConsent()` now falls back to CookieYes's own
`cookieyes-consent` cookie (grant on `action:yes` + `advertisement`, filterable), WP Consent API
keeps precedence, `cookieyes_consent_update` re-triggers mid-session. Once browse fires it carries
the 3.3.0 `smaily_visitor_token`. Gates: ci:strict exit=0 (PHPUnit 456, vitest 170 incl. 6 new
CookieYes cases, static clean); integration OK (120 tests, 499 assertions). **No PCP re-run /
security re-audit** — PHP surface delta is two `apply_filters` lines in the boot blob (no
REST/auth/SQL/crypto); substantive change is JS. **MiuMjau gets the fix via the normal plugin
update** (wp-admin — Erkki has no server file access, so the mu-plugin unblock was ruled out).
DECISIONS F3-49 / LESSONS §2.15.

**RELEASED v3.3.0 (2026-07-03)** — full GH release on the fork (`erkkimarkus/smaily-wordpress-plugin`,
build `16a530f`, ZIP ~996 KB attached, tag `v3.3.0`, marked Latest, NOT a pre-release). Headline:
**F3-49** — browse events now carry the opaque `smaily_visitor_token` (identity for the engine's
future cold-start personalization binding, NOT attribution), while `smaily_rec_id`/email stay OFF
browse (data-minimization, client-side). Resolves the browse-identity gap Erkki raised 2026-07-01;
the engine team confirmed (2026-07-03) browse does NOT feed attribution (order signals drive the
`direct`/`exact_later`/`indirect_*` mix) and asked only for the visitor token. Gates: ci:strict
exit=0 (PHPUnit 456, vitest 164, PHPStan/PHPCS/tsc/eslint clean); integration OK (120 tests, 499
assertions); **browse live-walk 14/14 green** vs the SANDBOX ("Smaily Connect test", NOT MiuMjau),
incl. `engine_accepts_browse_visitor_token`. **No PCP re-run / security re-audit** — the shipped PHP
surface is unchanged from 3.2.1 (JS + tests only, version strings aside; no REST/auth/SQL/crypto
surface touched); 3.2.1 PCP was clean except the intentional `Update URI`. DECISIONS F3-49. **MiuMjau
+ Prike get this via their next deploy** (browse bundle `sc-runtime.js` rebuilt in the ZIP).

**RELEASED v3.2.1 (2026-07-01)** — full GH release on the fork (`erkkimarkus/smaily-wordpress-plugin`,
build `4b6fd3f`, ZIP ~992 KB attached). Headline: the **F3-48.5a contact-sync mode-selector UI
refinement** (mode card visible only when sync enabled + below the sync toggle; "Checkout opt-in only"
disabled until the checkout checkbox is on; homepage radio-card style) + doc-accuracy fixes (the
"ships dormant" wording). Admin-UI-only, no functional/data change. Gated by the **F3-48 Smaily
contact-API live-walk 12/12 green** (`bin/walk-f3-48-contact-sync.cjs`, sandbox); PCP on the ZIP clean
except the intentional `Update URI`; ci:strict exit=0 (PHPUnit 456, vitest 161); ET i18n complete.
No security/code-quality re-audit (TSX-only delta, no security surface). **Next gate: Prike cutover.**

**RELEASED v3.2.0 (2026-06-30)** — full GH release on the fork (`erkkimarkus/smaily-wordpress-plugin`,
build `5034cc9`, ZIP ~991 KB attached). Headline: the **block-checkout rec-attribution fix** (the
MiuMjau `smaily_rec_id`-empty regression — MiuMjau runs block checkout, so the cookie was captured
but never stamped onto the order; now stamped via `woocommerce_store_api_checkout_order_processed`)
+ the **F3-48 contact-sync mode engine** (the *mode selector* — consent presets — is configured in
the wizard/Settings; on an already-set-up install (`smly_plus_setup_completed=true`, e.g. MiuMjau)
the cron-safe contact-language + consent sync go live immediately on upgrade, same credentials, no
re-wizard. The legacy daily mass-sync behind the `en`-drift is cleared by `WPCronAuditor` on
upgrade **regardless** of wizard state — only the *live per-event* sync ownership and the mode
selector are gated by `setup_completed`). Both re-audits'
findings fixed; PCP on the ZIP clean except the intentional `Update URI`. **MiuMjau needs this build
deployed** to fix attribution; then the manual live block-checkout acceptance test.

**F3-48 Smaily contact-API live-walk — DONE & GREEN (2026-07-01, `bin/walk-f3-48-contact-sync.cjs`,
12/12 against the `smailydemo` SANDBOX).** Drives the real `Smaily\Connect\Smaily\Client` over live
Smaily: contact upsert code 101 with a SHORT `language` (`et`) + custom fields; `is_unsubscribed`
0→1→0 round-trip (F3-48.6) read back via `contact.php?email=`; absent-language upsert accepted
(omit=keep); `history.php` (reconcile delta) + `list=1` (rebaseline) + autoresponder-list shapes;
`autoresponder.php` accepts the `force_opt_in` param. Two LIVE divergences the mock hid, both now
handled in the walk (NOT plugin bugs — the form-encoded batch the Client sends returns 101 with a
valid domain): (1) live Smaily rejects RFC-6761 **reserved-TLD** emails (`.test`/`.example`/
`.invalid`) with code **203** "invalid data" — the walk uses `@example.com`; (2) `contact.php` is
**async** — an immediate readback after a 101 upsert misses (`206`), so the walk **polls**. Both
documented: LESSONS §2.14 + `re/docs/smaily-api/guides/gotchas.md` ("Reserved-TLD emails"). **Next
gate: Prike cutover** (Erkki installs Connect → wizard → preset 1 → Make off).
Pending follow-up: a Shopify-Connect feature-parity doc for the platform-agnostic changes (Erkki).

**F3-48 contact-sync mode engine — DESIGN APPROVED (Erkki, 2026-06-30); F3-48.1–.6 DONE (engine feature-complete).**
F3-48.5a (post-v3.2.0 UI refinement, Erkki 2026-06-30): in Step2Subscribers the mode-selector Card
is now gated on `state.subscriberSyncEnabled` and rendered **below** the "Contact synchronisation"
sync toggle (hidden when sync is off — the who-gets-synced question is moot then). The
"Checkout opt-in only" preset radio is `disabled` until the checkout subscription checkbox toggle is
on (`!state.checkoutSubscriptionCheckbox` → disabled + a hint line). Radio cards now use the shared
`Radio` primitive + the homepage card style (`border-brand bg-brand-soft-bg` when selected), matching
MultilingualModePicker instead of the hand-rolled `<input type=radio>`. TSX-only; ci:strict exit=0
(PHPUnit 456, vitest 161, tsc/eslint clean). Ships in the next release (after the F3-48 live-walk).
F3-48.6: consent opt-in/opt-out propagation (WP→Smaily) — a `user_newsletter` meta-transition
handler (consent mode) enqueues a separate `:consent` row (opt-in → is_unsubscribed=0, opt-out →
=1); routine data sync never sends is_unsubscribed. Fixed a latent bug found here: the Flusher
dropped the live contact-sync `language` (only the backfill sent it) — now forwarded. Regression
locks added. Gates: ci:strict exit=0 (PHPUnit 448, vitest 161), integration OK 119. **Remaining:
.7 — Prike cutover (Erkki installs the plugin, sets preset 1, Make off) + thorough end testing
(full gates + live-walk sandbox + security/code-quality re-audit + PCP against built ZIP + i18n
.pot/.po regen).**
F3-48.5: Settings/wizard UI — "Contact sync mode" Card in Step2Subscribers (3 radio presets +
legitimate-interest warning Banner + include_guests checkbox + preset-1-only force-opt-in toggle),
wired through the wizard reducer → buildTabPayload/hydrate/settings-reducer →
SettingsEndpoint::save_subscribers (validated) + EnvDetector::saved_settings (boot). New English
`__()` strings — .pot/-et.po regen + ET translation is a packaging step (bin/build-i18n.sh). Gates:
ci:strict exit=0 (PHPUnit 442, vitest 161, tsc/eslint clean), integration OK 119. Remaining: .6
is_unsubscribed opt-out + regression locks → .7 Prike cutover + thorough end testing.
F3-48.4: `AutomationRouter::trigger_automation` passes `ContactSyncMode::automation_force_opt_in()`
(consent/checkout → never re-subscribe on trigger; legitimate interest → only with the advanced
toggle) instead of the hard-coded `true`. Gates: ci:strict exit=0 (PHPUnit 442), integration OK 119.
Remaining: .5 UI (preset selector) → .6 is_unsubscribed opt-out + regression locks → .7 Prike
cutover (+ thorough end testing per Erkki: full gates + live-walk + security/code-quality re-audit
+ PCP against the built ZIP).
F3-48.3 (cron takeover): `on_contact_sync_tick` no longer fires the legacy buggy mass-send (the
F3-47 site-locale clobber — now orphaned); it runs `ContactReconciler::reconcile()` (consent) +
a mode-aware refresh via non-clearing `BackfillJob::start(false)`, guarded by
`should_start_refresh()` (skip while running / re-arm once per freshness window). Gates:
ci:strict exit=0 (PHPUnit 441), integration OK 119. Remaining: automation force_opt_in → UI →
is_unsubscribed+locks → Prike cutover.
F3-48.2: `ContactReconciler` (Smaily→WP marketing-consent mirror, consent mode) + `Client::
get_action_log()`/`list_contacts()`. Delta-first — standing reconcile polls the Smaily action-log
(`history.php` + `since_seq_id`) for optin/optout/delete/complaint deltas (O(changes), light on
shared hosting); full `list=1` pull only as an occasional re-baseline. Marketing-only (never
profiling). New cross-team doc `docs/CONSENT_STRATEGY_COMPARISON.md` (engine vs plugin consent
layers). Not yet wired — cron takeover next. Gates: ci:strict exit=0 (PHPUnit 436), integration
OK 119.
F3-48.1: `ContactSyncMode` (preset→policy) + `ContactAudience` (mode-aware audience) wired into
the HookHandler live `contact.sync` gate + BackfillJob audience filter; default `consent`
narrows the new path to `user_newsletter=1` (matches legacy), legit-interest syncs all. Gates:
ci:strict exit=0 (PHPUnit 425, PHPStan clean, PHPCS 0 errors); integration OK 119. Remaining
sub-PRs below. Different stores need
different sync behaviour by lawful basis: Prike wants ALL customers (legitimate interest;
legacy only synced `user_newsletter=1` → the missing-contacts root cause); Client 2 wants
consent + Smaily↔WP reconcile; Client 3 wants checkout-opt-in-only/guests. Decision (Erkki):
named **presets** (not a toggle matrix), default = consent (lawful-safe AND matches legacy's
opt-in filter, so upgrades never silently broaden). Three presets: All customers (legit
interest) / Subscribers only (consent, default) / Checkout opt-in only. `include_guests`
checkbox default off; bidirectional reconcile; **automation `force_opt_in` is mode-driven**
(unifies the AutomationRouter-always-true vs legacy-abandoned-false inconsistency;
`force_opt_in` is an undocumented Smaily param being added to `../re/docs` by a separate
agent). UI = radio-card presets in Step2Subscribers + warning Banner for legit-interest.
Full design: `docs/CONTACT_SYNC_MODES.md`; DECISIONS F3-48. Both open questions resolved
(preset-1 `force_opt_in` defaults `false` + advanced preset-1-only toggle; preset labels kept).
Implementation sequence: mode core → reconciler + cron takeover → automation force_opt_in → UI
→ regression locks → Prike cutover. Builds on the shipped F3-47 language resolver
(mode-independent). Interim mitigation while
Prike is still on the old plugin: uncheck "Language" in its Subscriber Synchronization (stops the
daily `en` overwrite — omitted field preserves the existing value). DECISIONS F3-47). Prior — 2026-06-26 (**F3-46 DONE — server-side rec-attribution landing capture**.
Engine brief `PLUGIN_BRIEF_woo_rec_link_redirect.md` (rev 2): prod shows 374 orders/30d, 0
with `smaily_rec_id` — attribution empty. Root cause: the capture→stamp→send chain already
existed end-to-end (`HookHandler` reads cookie `smaily_rec_id` → order meta → `OrderPayloadBuilder`),
but the ONLY cookie producer was client-side JS (`StorefrontBeacon`/`captureUrlParams`), gated
behind browse-tracking + marketing consent + not-ad-blocked → it never fired on the pilot. Fix:
new `Integrations\WooCommerce\LandingCapture` on `template_redirect` writes the SAME cookies
server-side, ungated by the beacon path (DECISIONS F3-46). **Two decisions (Erkki):** (1)
**follow the contract, not the brief** — capture `smaily_rec`→`smaily_rec_id`/`smaily_vt`→`smaily_rec_uid`/`smaily_ctx`→`smaily_rec_ctx`
(the brief's `smre_*`/`utm_content`/90d diverge from the byte-synced §"Cookie names"); accept
`utm_content` only as a fallback guarded by `utm_source=smaily`+uuid; **feedback sent to the
engine team** to realign their brief; (2) **capture unconditionally when connected** — rec
attribution is a first-party functional signal (rec_id uuid + opaque visitor token, no PII),
decoupled from the browse beacon; browse/Layer-2 consent stays separate; `smaily_connect_capture_attribution`
filter is the escape-hatch. Zero downstream change (no HookHandler/builder edit). Out of scope:
the brief's optional redirect endpoint (§3.4, YAGNI), Layer-2 site-wide vid, the pre-existing
block-checkout stamping gap. Gates: ci:strict exit=0 (unit 391 +17, JS 158); integration OK 119
(+5). **The real click→land→buy→attribute round-trip is a manual pilot check** (server path is
unit+integration-proven; the browser moment is not walk-coverable). **Released `v3.1.0`** — full
GitHub release on the fork (`erkkimarkus/smaily-wordpress-plugin`, build `904f4ab`, ZIP ~994 KB
attached) — the pilot needs this to fix the empty attribution; after install, do the manual
rec-link round-trip check. Release gate: PCP against the BUILT ZIP clean except the intentional
`Update URI` (F3-35); a focused security pass on the new `$_GET`/cookie surface found no new
findings (audit register row added). Prior: **`v3.0.1` RELEASED** — full GitHub release on the fork
(`erkkimarkus/smaily-wordpress-plugin`, build `a34ed40`, ZIP 966 KB attached): the React
admin UI internationalization (W-7) + the W-5 enqueue refactor + a **complete Estonian
translation** (all 275 strings; admin UI + blocks + PHP). Translation-only, no functional
change. `bin/build-i18n.sh` rebuilds `languages/*.mo`/`*.json` (incl. the admin-bundle
catalog `…-et-464ceaab….json`) reproducibly. Gates: ci:strict exit=0 (unit 374, JS 158);
integration OK 114; Playwright-verified full-wizard Estonian render (0 console errors); PCP
against the ZIP clean bar the intentional `Update URI`. These are the fork-side
upstream-readiness items (see `docs/UPSTREAM_MERGE_PROPOSAL.md`); **W-3** (remove `Update
URI`) stays until the actual wp.org merge, and the full-ET review by a native speaker +
upstream #119/#120/#128/#132 + the Smaily go/no-go remain. Prior: **Pre-3.0 GA audit pass**
— three read-only audits on the
`906cf3d..HEAD` delta (~151 files / +10.4k lines since the 2026-06-11 Fable audit):
Security, Code-quality + wordpress.org-readiness (incl. `wp plugin check` PCP 2.0.0),
relocated with the existing audit docs into a new **`docs/audits/`** folder + register
(`docs/audits/INDEX.md`) + a **re-audit policy** (CLAUDE.md). **Result: no
release-blockers; codebase well-built.** Security 0 Critical / 0 High (2 Low: admin-gated
SSRF on engine base_url, Event Log PII-at-rest cleartext; deps clean). Code-quality
GA/upstream-ready. Punch-list for the 3.0 cut: ABSPATH guard on ~29 shipped legacy files
(`includes/smaily-*`, `integrations/**`, `blocks/**`, …), drop "(BETA)" from the plugin
`Name` header, gate ~21 unconditional `error_log()` behind WP_DEBUG, `esc_html`/phpcs
the ~9 `ExceptionNotEscaped` throws, PCP polish, re-run PCP against the built ZIP. At
upstream merge: **remove the `Update URI` header** (F3-35 fork-only guard, not allowed on
wp.org). **Punch-list NOW APPLIED (full PCP-clean, Erkki's call):** ABSPATH guard on the
~29 legacy files, `error_log` → new `Support\DebugLog` (WP_DEBUG-gated, ~23 sites), file-level
`phpcs:disable` on the custom-table DAOs + justified ignores (DB/nonce/hookname/textdomain/
ExceptionNotEscaped), readme Upgrade-Notice trimmed, blocks `apiVersion` 2→3 (⚠️ needs an
editor smoke-test), `.zipignore` drops stale `dist/partials`+`dist/template` / `BACKLOG.md` /
`blocks/.eslintrc.cjs` and ships `composer.json`. **`wp plugin check` against the BUILT ZIP is
clean except the 2 intentional** (`Update URI`=fork guard, `(BETA)`=3.0 cut). ci:strict exit=0
(unit 374, JS 158). Lesson: run PCP against the ZIP with `--slug` (the dev-tree run hid `dist/`
+ blocks; a wrong unzip-dir name caused 255 false TextDomainMismatch) — CLAUDE.md updated.
**Then the 3.0.0 GA cut STARTED:** all tests green first (ci:strict unit 374 / JS 158;
integration 114; **a Playwright browser smoke-test confirmed the apiVersion-2→3 blocks
render in the WP 7.0 iframe editor with 0 console errors**); version bumped **2.1.0-beta.10
→ 3.0.0** across the header / both constants / package.json / readme Stable-tag+changelog
+upgrade-notice / the 3 test pins, and **"(BETA)" dropped** from the plugin Name (clears
PCP `mismatched_plugin_name`). **`v3.0.0` GA RELEASED** — built the `--no-dev` ZIP (974 KB,
no dev cruft, no `-dirty`, from commit `910f632`); **final `wp plugin check` against the prod
ZIP = 1 finding, the intentional `Update URI`** (`mismatched_plugin_name` cleared by the BETA
drop); published as a **full (non-pre-) GitHub release** on the fork
(`erkkimarkus/smaily-wordpress-plugin`, tag `v3.0.0`, ZIP attached) — `release.yml` fires but
fails harmlessly (no wp-cli) and does not clobber the asset. Then the
**upstream-merge prep started** (the technical items the fork can do before Smaily
greenlights the takeover; see `docs/UPSTREAM_MERGE_PROPOSAL.md`): **W-5 DONE** — the
admin-notice dismiss moved from an inline `<script>` to an enqueued
`admin/js/notice-dismiss.js` (E2E-verified); **W-7 DONE** — the React admin UI is now
**fully internationalized** (~244 strings across 24 files wrapped with a `wp.i18n` shim
`admin/src/lib/i18n.ts`; `wizard.php` enqueues `wp-i18n` + `wp_set_script_translations`;
`bin/build-i18n.sh` reproducibly rebuilds `languages/*.mo`/`*.json` incl. the admin-bundle
catalog — make-pot can't read `.tsx` so it esbuild-transpiles first, and the catalog is
renamed to WP's expected `…-et-464ceaab….json`; a Playwright check confirms Estonian
renders end-to-end with 0 console errors; 21 representative ET strings translated, the
rest of the `.po` ready to fill). ci:strict exit=0 (unit 374, JS 158); integration OK 114.
**Still NEXT:** **W-3** remove `Update URI` (at the merge, not before — it's the fork
clobber-guard), reconcile upstream #119/#120/#128/#132, full ET translation of the `.po`,
and the Smaily go/no-go on the takeover. See `docs/audits/`. Prior:
**Faas 2: legacy admin settings-page removed (F3-45)** — the
redundant legacy `Admin` settings page + `Settings`/`Renderer`/`Sanitizer` + partials +
`smaily-admin.css/js` deleted; the subscription **widget** and Plugins-page **Settings
link** relocated (100% preserved); `Notices`/`Notice_Registry` KEPT (1.3.0 upgrade notice).
Hard constraint honoured: must not break the ~2000 installs — new UI owns the same option
keys, kept integrations unchanged. ci:strict exit=0; integration OK 114. Prior:
**Event Log stores the real request + engine response
(Problem 3 / F3-44)** — Details showed `Payload: []`; now order/catalog/Smaily rows store
the exact JSON sent + the engine reply (`sent_payload` / `last_response`, migration 007,
both queues), never the auth header; a terminal-skip records `outcome:"skipped"` (exposes
the silent "sent"). ci:strict exit=0 (unit 377, JS 158); integration OK 114. Prior:
**Order sync data-loss fixes (F3-42/F3-43)** — engine brief
order #58922: a guest order with a deleted product was marked "sent" but never POSTed.
F3-43: a deleted-product line is never dropped (keys `wc-oi-{item_id}`) so the order isn't
lost; F3-42: custom WC statuses (label-printed/shipped) default through as a sale
(denylist), on-hold now non-sale (reverses F3-22). ci:strict exit=0; integration OK 113;
live-walk 7/7 (`bin/walk-f3-43-orders.cjs`). The brief's Problem 2 (errors[]→FAILED) was
already built (F3-18); Problem 3 (store request/response in Event Log) is a deferred
follow-up. Prior: **F3-40 trash fix now live-walked 7/7 against the sandbox**
(`bin/walk-f3-40-trash.cjs`) — trash → `catalog.delete` with the clobber guard live
(`delete=1 upsert=0`), the engine ACCEPTS `in_stock=false`, untrash → `in_stock=true`
accepted, backfill trashed → delete accepted. Closes the mock-only gap F3-40 shipped
with, and confirms the 2026-06-18 pilot log errors were pre-existing orphan rows
cleared on retry, not a bug in the fix. ci:strict exit=0 (unit 359, JS 158). Also:
the Plugins-list **"Settings" link repointed from the legacy view to the new UI**
(`smaily-connect-settings`; Task 2 Faas 1) — the legacy view-layer teardown is a
separate pending sub-PR. Prior:
**Browse beacon renamed off "beacon" → `/relay` +
`sc-runtime.js` (F3-41)** — engine-team brief Teema 3: zero real browse events. After
the two-gate config was fixed (toggle on + CookieYes marketing consent), Erkki found
the storefront POST only succeeded with the **ad-blocker off** — the word "beacon" is
on EasyPrivacy filter lists and blocked both browser-visible names: the script
`dist/public/js/beacon.js` and the route `/wp-json/smaily-connect/v1/beacon`. Fix:
neutral names — script `dist/public/js/sc-runtime.js` (vite entry key only; source
`public/js/beacon.ts` unchanged), route `/relay` (`BeaconEndpoint::ROUTE`,
`StorefrontBeacon` beaconUrl, `EndpointRegistry`, browse live-walk, integration tests),
handle `smaily-connect-runtime`. **Consent unchanged** — first-party + WP-Consent-API
marketing-gated; only the filter-tripping name is neutral, not the consent. Internal
names (classes, `beacon.ts`, `window.smailyConnectBeacon`, `beaconUrl` key) keep
"beacon" on purpose (not browser-visible). Whether a blocker still catches `/relay` is
a **manual browser check** (200 with blocker on); the integration test only proves the
server dispatches `/relay`. Gates: ci:strict exit=0 (unit 359, JS 158); integration OK
113. DECISIONS F3-41; CLAUDE.md beacon-naming note. **Released `v2.1.0-beta.8-rc.1`**
(GH pre-release on the fork, build `e85bb2a`, ZIP attached; cumulative — includes the
F3-40 trash fix). Pilot: install → product re-import → confirm `POST …/v1/relay` = 200
with an ad-blocker on. Prior: **Trashed products kept in catalog as `in_stock=false`
(F3-40)** — engine-team 2026-06-17 brief, Teema 2: ~4% of pilot order lines had no
`catalog.sku` match (~567 rows / ~265 customers) → species un-inferable from
purchases. Erkki traced them to the WordPress **trash** (not permanent delete).
Root cause: trashing fires NO catalog hook (`before_delete_post` is
permanent-delete-only; trashing routes via `wp_update_post`), and the backfill was
`publish`-only → trashed-but-once-bought products go missing/stale and orphan the
`order_items.sku ↔ catalog.sku` join. Fix (A+B, the engine's "send `in_stock=false`,
don't drop" rule): `Bootstrap` binds `wp_trash_post → on_delete_product` +
`untrashed_post → on_save_product`; `CatalogBackfillJob` enumerates `publish`+`trash`,
sending trashed products as `in_stock=false` (kept for the join/training, not
recommended — the engine has no delete-by-key, so a `catalog.delete` row IS an
`in_stock=false` upsert). `is_removable` extracted to a shared static (F3-39 guard
reused on both paths). **Caught + guarded a real clobber bug** (live-hook integration
test, not review): `wp_trash_post()` also fires `save_post_product` → `on_save_product`,
which re-upserted `in_stock=true` and undid the removal — `on_save_product` now
early-returns on a `trash`-status save. Permanently-deleted products remain
unrecoverable (no WC data) — accepted. Gates: **ci:strict exit=0 (unit 359, JS 158);
integration OK 113**. DECISIONS F3-40; CLAUDE.md trash note. **Released
`v2.1.0-beta.7-rc.1`** (GH pre-release on the fork, build `bd8b9cb`, ZIP attached);
pilot still needs a **catalog re-backfill after install** to populate the trashed rows.
Brief's Teema 1 (order statuses: custom `label printed`/`shipped` etc. dropped by the
5-key `STATUS_MAP`) = client fixes WC-side, no plugin change; Teema 3 (browse beacon
0 events) = pilot config (toggle now on + CookieYes installed + marketing consent
given), watching for engine browse traffic. Prior: **`2.1.0-beta.6-rc.1` RELEASED** — GH pre-release on
the fork (build `b99eb15`, ZIP attached): engine **default URL →
`https://intelligence.smaily.com`** (migrated off the `*.vercel.app` preview
host). Static-reference-only change — the `Constants::SETUP_BASE_URL` default,
the connection-screen setup-URL placeholder, contract
base/setup/`engine_base_url`/curl examples, and the integration
connectivity-test base. **No contract/data/field/header (`X-Engine-Version`)
change**; the runtime path self-adapts (engine returns its live
`engine_base_url`, plugin derives the host from the pasted setup URL) and the
old `*.vercel.app` alias still resolves — existing installs need no action.
Prior: **`2.1.0-beta.5-rc.1` RELEASED** — display-name change only, the
rec-engine product renamed **Smaily Campaign Intelligence** across user-facing
surfaces (internal identifiers, REST routes, contract, endpoints unchanged; ET
translations updated). Prior: **`2.1.0-beta.4-rc.1` RELEASED** — GH pre-release
on the fork, bundles three fixes on top of beta.3: **CC.5 catalog.delete
auto-draft-burst fix** (skip never-published artifacts whose removal object the
engine 400s, F3-39 / LESSONS §2.12), Event Log actions column pinned right
(Retry/Details stay reachable), and backfill progress showing the honest
synced-product count instead of the misleading multilingual sent/raw-total
fraction. Awaiting Erkki's install to MiuMjau. — Prior: **catalog-correctness
CC.1–CC.4 DONE + RELEASED + DEPLOYED**;
multilingual fix, model **(B) {lang:value}** + structural signal
(NOT a filter, engine owns `recommendable`, F3-38). Released
**`v2.1.0-beta.3-rc.1`** (GH pre-release on the fork); Erkki DEPLOYED to MiuMjau;
**canonical re-sync running; engine team confirmed the data arrives in the correct
shape.** Go-live sequence: deploy ✓ → engine wipes MiuMjau SKU-graph → full
re-backfill (signal + customers.language ride along) → engine recompute (in the
wipe/rebackfill phase, continuing engine-side). CC.1 canonical adapter primitive;
CC.2 canonical SKU (catalog+orders+browse, via SkuResolver) + collapse + P4; CC.3
{lang:value} payload (500-char/lang); CC.4 product_type/is_virtual/is_downloadable
signal. Live-walk **9/9** (`bin/walk-cc3-multilingual.cjs`, sandbox). MiuMjau =
WPML + WCML (variations auto-resolve). OPEN: language-switcher `wc-49143` classify
(its product_type from the re-backfill / post-49143 inspection); MiuMjau gift-card
type string (self-heals on re-backfill); CI "Lint and test" PRE-EXISTING red
(integration-without-WC, not ours); dev wp-env sandbox conn scrubbed by the last
integration run (fresh token for future walks). Release/CI notes in CLAUDE.md. See
the catalog-correctness section below. Earlier 2026-06-12 late:
**engine go-live sync done** — results in
docs/ENGINE_TEAM_PILOT_SYNC_RESULTS.md; MiuMjau IS the pilot tenant (walks →
sandbox from now on, CLAUDE.md updated); engine fixed 2 catalog-ingest bugs
(the 91% retry-error rate was theirs); pilot needs: connection check after
the key-rotation window + Retry-all-failed again + browse enable + joint
GDPR run. Earlier: **P8 pilot day-1 fix: SkuResolver / F3-36** — the
pilot store has NO SKUs + old orders reference deleted products; catalog was
silently empty (pre-enqueue drop, no Event Log trace), orders D6-failed on
empty `items[]` (the 50 red rows), browse events rejected. Fix: synthetic
`wc-{id}` keys on all three surfaces + empty-items terminal skip + mock now
enforces items min-1; **2.1.0-beta.2**; LESSONS §2.11. Same day, P9: pilot
mass-email incident (sender = third-party CartBounty Pro, NOT us — but our
legacy pipeline had the same unbounded-backlog flaw, enabled) → F3-37
backlog guard + per-cart errors, rc.2. Live-walks ALL GREEN
(catalog 15/15 w/ new lock-proof lever, orders 12/12, browse 13/13); GH
pre-release **v2.1.0-beta.2-rc.1** published with the pilot ZIP. Next: pilot
redeploy + catalog re-backfill + Retry all failed. Also: health-notice
placement fix (wp-header-end). Earlier same day: **P7 upstream auto-update clobber guard** — upstream's
w.org 2.0.0 would have been offered/auto-applied OVER the fork; fixed with
`Update URI` header + renumber to **2.1.0-beta.1**; first GH pre-release
v2.1.0-beta.1-rc.1 with pilot ZIP. Same day, earlier: **P6 RSS feed URL builder** — pilot-prep finding:
old 1.6 RSS tab had no new-UI home (2.H.3 side-effect; the feed itself never
broke). Rebuilt stateless on Integrations step/tab; EnvDetector emits the
boot-payload `rss` block; DECISIONS F3-34. Previous day 2026-06-11: THREE update groups. **Upstream-merge prep
sub-PR (latest):** README feature-complete refresh; CHANGELOG.md created;
DECISIONS_DRAFT finalized as `docs/DECISIONS.md` (single-file log chosen over
ADR split); .pot regenerated + et.po updated with 39 new-string Estonian
translations (+ compiled .mo/.json now ship in the ZIP — upstream #120
reconciled: nothing to merge, fork already carried those); phase-4
cron-interval TODO decided (keep — public API); WP 7.0 is now the integration
BASELINE (suite 99/99, pre-pilot pin closed; pilot-repro recipe in CLAUDE.md);
fresh pilot ZIP cut. BACKLOG doc-drift row closed in full. **Audit + fixes:** full codebase audit (`docs/audits/FABLE_AUDIT.md`) → fix series F1–F6 all landed: F1 removed the 2.H.16 diagnostics that logged the Smaily password to debug.log (CRITICAL); F2 dead-ajax cleanup + audit corrections; F3 Cypher v2 AES-256-GCM + upgrade re-encryption (closes BACKLOG GCM, F3-32); F4 readme.txt rewritten for 2.0.0-beta.1 incl. the rec-engine external-services disclosure; F5 INSTALL.md profiling-opt-out section; F6 queue janitor + created_at index (BACKLOG item pulled forward, F3-33). Integration now OK 99. **Earlier:** `docs/TESTING.md` pilot-acceptance plan written from Erkki's business input — the "Erkki / business: TESTING.md" go-live item is closed; see the milestone section. Previous 2026-06-09: 3.9 Step-4 activation COMPLETE — locked design: connecting the rec-engine syncs ALL domains (system-decides), the four per-domain sync toggles (orders/customers/products/cart) were cosmetic/write-only and are REMOVED; browse-tracking is the only Step-4 toggle (legal-consent gate, opt-in default-off). Disconnect clears only the connection options and PRESERVES `smly_plus_rec_track_browsing`, so re-connect restores the toggle — which required a mandatory hydration fix (EnvDetector emits the saved value, hydrate reads it instead of hardcoding false; also fixes a plain-reload blanking bug). Dead option keys cleaned up idempotently on upgrade-detect. PLUGIN.md §Step-4-4a/§6 revised to match the vision; DECISIONS F3-29. Then a pre-3.9 task: PLUGIN.md translated ET→EN. Next: Phase 3 done; Smaily profiling-consent wiring + beacon two-gate stop is the remaining separate piece. POST-3.9: (i) **legacy-WC order-backfill verified** — WC 6.9.4 + PHP 8.1 env, real `wp_posts` traversal, full integration 75/75 on legacy (pilot precondition RESOLVED, see go-live checklist); (ii) a production-readiness audit surfaced two NEW pilot-blockers beyond features — failed-queue-row invisibility/no-re-drive (P1) and no surfaced diagnostic trail (P2) — plus a WC-version-header mismatch (header says 7.0, pilot is 6.9.4) and a missing pilot-onboarding doc; tracked for prioritisation. Then pilot-hardening began: **P5** version-floors reconciled (WC 6.9/WP 6.2/PHP 8.0); **3.10.0** Event Log visibility shipped — `/events` UNION read-model + Settings tab + sticky failed-banner + backfill progress now engine-confirmed sent/failed (no more "1400/1400 while failed"). Sequence ahead: 3.10.1 recovery → 3.10.2 notice → P4 onboarding doc; then Smaily-consent (awaits its spec). See pilot-hardening sequence below. **🎯 ALL of that now DONE — 2026-06-09: pilot-hardening complete (P5/3.10.0-2/P4) + (a) Smaily profiling-consent complete ((a).0 enforcement + (a).1 beacon two-gate + (a).2 My-Account opt-out UX + 9/10 live-walk, §10 accepted as 3.8-proven). PLUGIN-SIDE PILOT-FEATURE-COMPLETE; feature-complete ZIP cut. Remaining for go-live is non-plugin-code: TESTING.md (business), engine-frontend (engine team), manual/pilot verifications, the (a) TODOs. See the milestone section below.**)_

---

## The two-team picture

Two repos, one byte-identical contract (`docs/RECENGINE_API_CONTRACT.md`):

- **Plugin** (this repo) — WordPress plugin. Sends WooCommerce data (catalog,
  customers, orders, browse) to the recommendation engine via API; syncs
  contacts to Smaily. Consumes the contract.
- **Engine** (separate repo, the "engine team") — multi-tenant recommendation
  engine. Receives ingest, computes recommendations, runs Smaily sync/poll,
  attribution, learning. Owns the contract; the plugin tracks it.

Coordination is via the shared contract + escalation of edge cases. Routine
plugin work builds against the stable contract **without** per-step sign-off
from the engine team. Sync only when the engine changes the contract (bugfix,
new field, semantics). Escalate edge cases (these have found real engine bugs).

---

## Engine side (the contract the plugin builds against)

**Route A core: COMPLETE.** All five ingest/order endpoints aligned — batch,
D6 per-item `errors[]`, email identity, `compare_price` semantics. Contract
synced byte-identical across both repos (8 syncs, latest engine commit
`3dd5d16`).

| Engine work item | What it delivered | Status |
|---|---|---|
| W1 | per-item Layer-2 dedup canonical | synced |
| W2 | product_url/in_stock required (F3-17) | synced |
| W3 | compare_price/on_sale_until canonical (D2 Variant 1) | synced |
| W4 | email-first identity (no smaily_contact_id), batch customers, D6 reference | synced |
| W5 | batch orders, status/currency/items, D6; Bug 1 + Bug 2 fixed | synced |
| N-6 | browse §6: 9 event types, checkout_* valid, source optional | synced |
| N-7 | catalog + browse retrofit all-or-nothing -> D6 | synced |
| Final pass | request_id setup-only, §8 GDPR export cleanup | synced |

**Engine backend: ~90-95% real.** Narrow gaps, almost all engine-internal:
browse signal unconsumed (intentional, §14.2 Variant-A, post-MVP — beacon data
accumulates, influences recommendations later), mass/transactional playbooks
deferred, lift_global placeholder, one bad AI model ID. **None of these change
the contract the plugin consumes.**

**Engine frontend: ~40-50% real.** Functional: dashboards, tenant CRUD, CSV
upload wizards, integrations. **Stub: Customers browse, Orders browse,
Recommendations, Settings, Decision-log, Cron-status** — UI-only gaps over
working backends. Engine team is building these UI-first. Pilot-debug relevance:
see "Pilot go-live" below.

---

## Plugin side (our work)

### Done

- **catalog-end** — ZIP'd, live-walked. PayloadBuilder + Client + IngestQueue +
  IngestFlusher + CatalogHookHandler. (F3-16 canonical pattern.)
- **customers-end** — ZIP'd (791c00b), live-walked 10/10 against MiuMjau engine.
  CustomerPayloadBuilder + Client::ingest_customers + ApiException D6 +
  CustomerFlusher (D6 reference) + CustomerHookHandler. (F3-19 milestone.)
  Commit chain: 0fcbcd0 -> 9fabcf7 -> db3a0da -> 26a6e44 -> e4dfb91 -> 791c00b.
- **orders-end** — ZIP'd, live-walked 12/12 against MiuMjau engine. **No format
  surprises** — ordered_at Z-form (IsoDate F3-21 carried over) and the WC→enum
  status mapping both validated live (the engine rejects a raw WC status, so the
  mapping is necessary AND correct). OrderPayloadBuilder + Client::ingest_orders
  (batch 50) + OrderFlusher (D6) + OrderHookHandler (status-change wiring).
  Commit chain: 29edfe4 -> 652e16c -> 4d036cf -> a8bde99 (.3) -> this commit (.4,
  + ZIP; the .4 build-hash is this commit).
- **plugin-side N-7** — catalog-flusher D6 consolidation (the lock, now RESOLVED).
  N-7.0 extracted `AbstractD6Flusher` (shared D6 flush + errors[].index split +
  invariant) and refactored Customer/OrderFlusher onto it (byte-identical
  behavior, regression green). N-7.1 moved the catalog IngestFlusher onto the base
  (catalog all-or-nothing -> D6), updated the mock + tests to D6, and live-walked
  catalog 15/15 against MiuMjau — including `flusher_d6_split_lock_proof` (a no-SKU
  product is D6-rejected per-item and marked FAILED, the valid one SENT). The
  N-7.1 live-walk also **caught the W2 `items`->`products` wrapper drift** (the
  sync had updated the doc, not the code; the mock hid it) — fixed in Client +
  mock + ClientTest. (DECISIONS F3-22 + N-7; LESSONS §2.7.)

### Done — 3.4 browse-beacon (complete, live-walked + ZIP'd)

- **3.4 browse-beacon** — storefront telemetry → server proxy → engine
  `/api/v1/ingest/browse`. Differs from the ingest domains: client-buffered
  best-effort telemetry, NOT the Queue/Flusher pattern (intentional, F3-16
  deviation). **3.4.0 DONE** (server side): `Client::ingest_browse` (`events`
  wrapper), public `POST /beacon` proxy (`BeaconEndpoint`) with the abuse model
  — hard-404 gate (connected + `track_browsing`), per-IP + per-session
  rate-limit, server-side §6 event_type/event_id validation + field-whitelist.
  Mock browse route (D6) + unit (validate_batch, ingest_browse) + integration
  (7 proxy tests). Gates green. **NOTE/deviation to confirm:** the route is
  registered *unconditionally* and the handler 404s when disabled (not
  conditional registration) — same attack surface, but testable without
  rebuilding the REST server (which segfaults wp-env). (DECISIONS F3-24.)
  **3.4.1 DONE** (client transport): filled `RecEngineClient.track/flush/destroy`
  in `rec-engine-client.ts` — in-memory buffer, 30s batch window, consent-gated
  flush (no consent ⇒ buffer dropped, nothing sent), `navigator.sendBeacon` on
  pagehide, fetch keepalive otherwise. EventType union 8→9 (added
  `wishlist_remove`, the §2.7 drift). `captureUrlParams` (3.4.2) + `mergeIdentity`
  (3.7) still throw. 11 vitest tests. Gates green (ci:strict exit=0).
  **3.4.2 DONE** (cookies — closes the attribution loop, the cookie PRODUCER
  the 3.4.0 audit found missing): `captureUrlParams()` (campaign URL params
  smaily_vt/rec/ctx → first-party cookies, then strip the URL — cookie SAVED
  before `history.replaceState` strip so attribution can't be lost) +
  `ensureSession()` (generates the `smaily_anon_sid` v4 cookie). Cookie names +
  TTLs + URL-param names come from the engine config; cookies are SameSite=Lax,
  Secure on https, Path=/. **Cookie writes are consent-gated** (no tracking
  cookie without consent — same principle as 3.4.1 no-send; the WP Consent API
  *wiring* is 3.4.3). 7 more vitest tests (18 total). `mergeIdentity` (3.7)
  still throws.
  **3.4.3a DONE** (WP-wrapper + storefront wiring, first PHP+JS sub-PR): PHP
  `StorefrontBeacon` (wp_enqueue_scripts, gated on connected + track_browsing +
  WC active) enqueues the beacon + prints `window.smailyConnectBeacon` (config
  from engine config + page context from WC conditional tags); `beacon.ts` entry
  + `beacon-core.ts` logic wire consent to the **WP Consent API** (CookieYes etc.;
  fail-safe DENY; native `wp_listen_for_consent_change` re-run) with an
  escape-hatch (`smaily_connect_beacon_consent` PHP filter +
  `consentOverride` JS, documented in README) for non-compatible plugins, then
  on consent: ensureSession + captureUrlParams + page-view track
  (product_view/category_view/search/checkout_start/checkout_complete). Build:
  beacon bundles RecEngineClient inline → self-contained classic-loadable
  `dist/public/js/beacon.js` (no top-level import/export; vite entry swap +
  beacon-core/entry split). category_path reuses `CatalogPayloadBuilder::
  primary_category_path` (made public) so browse↔catalog correlate. Tooling
  globs broadened lib→public/js. 10 vitest + 6 integration. Gates green.
  **3.4.3b DONE** (WC cart events, JS-only): `attachCartListeners()` wires
  WC's jQuery `added_to_cart` → `cart_add` and `removed_from_cart` →
  `cart_remove`, SKU from the button's `data-product_sku`. Attached in start()
  so cart tracking is consent-gated too; no-op when jQuery is absent. Known gap:
  the single-product form-POST add-to-cart fires no JS event, so its cart_add
  isn't tracked, and a SKU-less event is skipped (best-effort, §14.2). 5 more
  vitest tests (33 client + beacon-core total). Gates green. **3.4.3 complete.**
  **3.4.4 DONE** (live-walk + ZIP): `bin/walk-3.4-browse.cjs` — **13/13 against
  the real MiuMjau engine**. Two paths: in-process REST dispatch to `/beacon`
  (full proxy→engine chain + the abuse filter on the live endpoint) + direct
  `Client::ingest_browse` (the §6 per-item behaviours the proxy 400s first).
  Proven live: all **9 event types processed** (EventType 8→9 §2.7 fix confirmed
  against the engine), anonymous vs `with_customer_match`, missing-event_id +
  invalid-event_type → engine per-item `errors[]`, dedup, and **`retroactive_bound=2`**
  (anon session events rebound to a customer once an email resolves — browse's
  hardest engine behaviour, end-to-end). Abuse on the live `/beacon`:
  101-events→400, bad-type→400, missing-id→400, rate-limit→429. ZIP includes
  `dist/public/js/beacon.js` (self-contained). **3.4 browse-beacon COMPLETE.**
  Browser render-timing (when checkout_start/complete fire) is a manual pilot
  check, NOT live-walk-covered (CLAUDE.md + below).

### Done — 3.5 backfill (complete, live-walked + ZIP'd)

- **3.5 backfill** — traverse EXISTING WC records into the engine (the live
  hooks only ingest CHANGES). One ingest path, two triggers: backfill enqueues
  into the SAME IngestQueue + AbstractD6Flusher the hooks use (DECISIONS F3-25).
  **3.5.0 DONE** (base + infra + catalog): `AbstractBackfillJob` (cursor/state/
  AS-tick/progress, resumable `WHERE id > cursor`) + `CatalogBackfillJob`
  (products → catalog.upsert, variation fan-out mirrors the hook). Enqueue +
  **inline-flush per batch** (decision (b)): progress = SENT, queue bounded. No
  freshness marker (decision (i), UPSERT-idempotent). Generalised the shared
  infra: `BackfillJobInterface` (legacy contacts BackfillJob implements it too),
  `BackfillEndpoint` SUPPORTED += products + `target_for()` (rec_engine vs
  smaily, coexist under the (job_type,target) UNIQUE key — no schema change),
  `Bootstrap::make_backfill_job()` (single dispatch for endpoint + AS tick,
  contacts gate removed), `backfill.ts` union += products. Tests prove
  resumability (resumes from cursor, not restart) + bounded queue. ci:strict
  exit=0; integration OK 56 (+5 backfill).
  **3.5.1 DONE** (customers): `CustomerBackfillJob` — `WHERE ID > cursor` on
  wp_users → customer.upsert, CustomerFlusher inline-flush. **A-filter (F3-20)
  consistent with CustomerHookHandler**: every registered user, NO role/email
  filter — the consistency is the ABSENCE of a predicate (both unfiltered), so
  neither side sends a different cohort. Test proves a subscriber/editor (non-
  customer role) is backfilled, plus resumability + bounded. Wired:
  make_backfill_job 'customers', SUPPORTED += customers, backfill.ts union.
  ci:strict exit=0; integration OK 60 (+4).
  **3.5.2 DONE** (orders, HPOS-aware): `OrderBackfillJob` — direct
  `WHERE id > cursor` against the active order table (`wc_orders` HPOS /
  `wp_posts` legacy, detected via OrderUtil; `wc_get_orders` only offers
  offset/paged, which shifts under inserts → would break the cursor). **Status
  filter matches the hook**: enumerates only mapped (sale) statuses via SQL
  `status IN (...)`, using `OrderPayloadBuilder::mapped_wc_statuses()` as the
  single source (CC-9 — can't drift from map_status). Progress denominator =
  mapped orders, not all. Test storage split: **wp-env runs WC 10.7 + HPOS, so
  the HPOS path is integration-tested; the legacy path (the pilot's WC 6.9.4
  mode) is unit-tested via the pure `table_spec` — structurally identical but
  not run against real wp_posts orders here** (CLAUDE.md "OrderBackfill"). Tests:
  resumability + bounded + status-filter (unmapped excluded) + full. ci:strict
  exit=0; integration OK 64 (+4 order backfill). **3.5.0-.2 backend complete.**
  **3.5.3a DONE** (admin UI, JS-only): reusable `BackfillPanel` (Import-now
  button + ProgressBar + status, mirrors Step2's contacts panel) — instantiates
  the already-generic `useBackfillProgress({jobType})`; progress lives in the
  hook (no reducer mirror — only contacts feeds the Step6 summary). Three panels
  (products/customers/orders, each disabled at 0 records via
  `state.env.storeTotals`) in a new "Import existing data" Card inside
  Step4Recommendations `ConnectedView` (gated on the rec-engine connection, not
  the Smaily-email one). API + hook needed no changes (3.5.0-.2 wired the job
  types). 3 vitest tests. ci:strict exit=0.
  **3.5.3b DONE** (live-walk + ZIP): `bin/walk-3.5-backfill.cjs` — **7/7 against
  the real MiuMjau engine**, all three backfill domains. Proven live: products
  + customers backfill reach **100%** (processed == total); the **order status
  filter on real HPOS data** (wp-env is WC 10.7 + HPOS) — 4 mapped of 5 orders,
  the pending one excluded (total=4); **multi-batch resumability** against the
  real engine (order job driven at batch 2 → 3 batches, cursor monotonic, never
  restarts); and **bounded queue** (pending empty after every inline flush). ZIP
  includes the new admin BackfillPanel + the storefront beacon. **3.5 backfill
  COMPLETE.** NB: the live-walk runs the HPOS order path; the LEGACY path (the
  pilot's WC 6.9.4 mode) remains unit-tested only — a pilot go-live precondition
  (above + CLAUDE.md).

### Done — 3.7 identity-merge (complete, live-walked + ZIP'd)

- **3.7 identity-merge** — bind an anonymous browse session to a known customer
  on login (§7). NOT a customer↔customer merge (the roadmap one-liner was wrong;
  v1 has no such thing — DECISIONS F3-27). Complementary to the engine's
  automatic browse-event retroactive binding (§6): covers "logs in but generates
  no email-carrying browse event after". **3.7.0 DONE**: `Client::merge_identity`
  (single §7 object, not a batch) + `IdentityHookHandler` (server-side `wp_login`
  → reads the anon-session/visitor-token cookies from $_COOKIE → posts the merge;
  api_key stays server-side, no new proxy). Dedup via user meta
  (`_smaily_rec_merged_anon_sid` — repeat logins same session don't re-hit the
  engine; a new session re-merges). 404 customer_not_found → log + skip
  (retroactive binding is the safety net). **Checkout trigger deferred** — NOT
  redundant (order ingest only stores attribution, doesn't bind history) but the
  guest's customer is auto-created by the async order ingest, absent at checkout
  → would 404; login timing is sound (A-filter ingested the user already). JS
  `mergeIdentity` stub kept (M2 platform-agnostic). Mock merge route + unit
  (Client) + 6 integration tests. ci:strict exit=0; integration OK 70 (+6).
  **3.7.1 DONE** (live-walk + ZIP): `bin/walk-3.7-identity.cjs` — **6/6 against
  the real MiuMjau engine**. Proven live: explicit merge binds an anon session
  (`browse_events_updated=2`); idempotent on repeat (`updated=0` — no
  double-binding; the engine returns `already_bound=0` on a pure repeat, an
  informational field the plugin never consumes); and the distinction from
  retroactive binding — after a browse event with the email retroactively binds
  (`retroactive_bound=2`, 3.4.4 behaviour reconfirmed), the merge is a no-op
  (`updated=0`); plus the 404 path (unknown customer → `customer_not_found`).
  ZIP'd. **3.7 identity-merge COMPLETE.**

### In progress

- **3.8 GDPR** — rec-engine personal-data rights via the WP Privacy API. Scope
  authority: `docs/DATA_MODEL_GDPR.md` (referenced, not re-derived). DECISIONS
  F3-28. **3.8.0 DONE**: `Client::customer_export` (§8 GET) / `customer_delete`
  (§9 DELETE) / `customer_opt_out` (§10 POST) + `GdprHandler` registering a WP
  Privacy **exporter** (Art 15) + **eraser** (Art 17). Export is conservative
  (engine browse_events/visitor_tokens/recommendations/email_events + customer
  record MINUS decision-logic fields like segment/RFM/engagement + plugin
  `_smaily_*` rec-meta; NOT Woo orders/totals — Woo's exporter owns that; NOT
  rec_attribution — silent). Erase is complete (engine §9 CASCADE incl.
  attribution; 404=already-gone=success; + plugin meta removed). **HPOS-safe**:
  order meta via `$order->get_meta`/`delete_meta_data` (NOT get_post_meta — would
  miss wc_orders_meta under HPOS; caught by PHPStan, a real bug). Opt-out = the
  §10 Client method only (the Smaily profiling-consent trigger + beacon two-gate
  stop is a separate later piece). Mock §8/§9/§10 routes + 3 Client unit tests +
  5 integration (incl. the WC-boundary test: `_smaily_rec_id` exported,
  `total_amount`/`line_total` NOT). **3.8.1 DONE** (live-walk + ZIP):
  `bin/walk-3.8-gdpr.cjs` — **10/10 against MiuMjau**: export surfaces engine
  browse-activity + the order `_smaily_rec_id` read from **real `wc_orders_meta`
  (HPOS)**, excludes Woo totals + decision fields + rec_attribution; opt-out
  toggles true→false; erase removes engine records + the HPOS order-meta; a
  second erase is 404-idempotent-success. The walk **caught a latent 3.8.0 bug**:
  the GDPR endpoint URLs use a `{email}` path placeholder but `Client` substituted
  via `sprintf`/`%s`, sending the literal `{email}` to the engine (404). Unit +
  mock endpoints maps had mirrored the wrong `%s`, hiding it through all green
  gates. Fixed to `str_replace('{email}',…)` (fallback templates → `{email}` too);
  mock/unit maps switched to `{email}` + the mock customer routes now **422 on a
  literal-placeholder email** so a regression fails integration. LESSONS §2.9.
  ci:strict exit=0; unit 285; integration OK 75. ZIP'd. **3.8 GDPR COMPLETE.**

### Done — 3.9 Step-4 activation (complete)

- **3.9** Step-4 activation — connect ⇒ sync all (system-decides). The four
  per-domain sync toggles (orders/customers/products/cart) were cosmetic
  (write-only options, no consumer — ingest always gated on `is_connected()`
  alone) and are **removed** from UI + types/reducers/hydrate + the POST writes;
  dead keys cleaned idempotently in `Activation::cleanup_removed_rec_feature_options()`.
  **Browse-tracking is the only Step-4 toggle** (legal-consent gate, opt-in
  default-off). **Disconnect** clears only the `smly_rec_*` connection options and
  preserves `smly_plus_rec_track_browsing`, so **re-connect restores the toggle** —
  enabled by the **mandatory hydration fix** (`EnvDetector::rec_engine_snapshot()`
  emits the saved value independent of connection; `hydrate.ts` reads it, no longer
  hardcoding `false` — also fixes a plain-reload blanking bug). PLUGIN.md
  §Step-4-4a/§6 + §15-test-5 revised; DECISIONS F3-29; README row. ci:strict exit=0
  (unit 285, JS 134); integration OK. **Phase 3 feature work done.**

### Done — 3.10.0 pilot-hardening: Event Log visibility (Layer 1)

- **3.10.0** — the diagnostics-visibility layer (production-readiness audit P2).
  New `EventsEndpoint` (`/events` + `/events/detail`) = a read-only **Event Log**
  (PLUGIN.md §13) UNION-ing both durable queues (`smly_rec_event_queue` +
  `smly_plus_event_queue`) with source/status/type filters, pagination, drill-down
  payload, and a **failed-in-24h count** for the sticky banner. No schema change —
  the queues already carry status/attempts/last_error/created_at. New React
  **Event Log** Settings tab (table + filters + drill-down modal + sticky banner),
  always available (read-only, no Save/Discard). **Backfill progress fixed** to
  report engine-confirmed `sent` + terminal `failed` (read-time count of the job's
  event-types since `started_at`) instead of records *walked* — kills the
  "1400/1400 while rows failed" lie; the panel now shows "N synced" + a failed
  notice pointing to the Event Log. Watch-item confirmed: `last_error` carries the
  HTTP code (`http_4xx`/`http_5xx`, `d6_item_error`), so 3.10.1's auto-transient
  retry can classify 4xx-vs-5xx for free. Gates: ci:strict exit=0 (unit 285, JS
  140 +6); integration OK 82 (+7, `RecEngineEventsTest`).

### Done — P6 RSS feed URL builder in Integrations (2026-06-12)

- **P6** — pilot-prep finding: the old 1.6 plugin's RSS settings tab had no
  home in the new UI. The FEED never broke (legacy `Rss` class registers
  rewrite + template whenever WC is active; all params live in the URL's query
  string — pilot's existing template URLs keep working). The tab vanished as a
  side-effect of the 2.H.3 legacy-menu hide. Rebuilt as `RssFeedSection` on the
  **Integrations** step/tab (wizard Step 5 + Settings, same component),
  **client-side + stateless** — no save path, Integrations stays info-only.
  `EnvDetector::rss_snapshot()` emits base URL (permalink-aware) + product
  categories + legacy-option prefill; null hides the section when WC inactive.
  URL builder mirrors legacy admin.js byte-for-byte. DECISIONS F3-34.
  Gates: ci:strict exit=0; integration +2 (`RssBootSnapshotTest` pins the
  legacy-classes-loaded seam the unit suite must fake). Follow-up same day:
  README.md "What's new in 2.0" + readme.txt 2.0 feature list + CHANGELOG
  gained the RSS-builder line (user-facing feature, worth surfacing); fresh
  pilot ZIP cut.

### Done — P7 upstream auto-update clobber guard: 2.1.0-beta.1 + Update URI (2026-06-12)

- **P7** — release-prep surfaced a **pilot-blocker-class risk**: upstream
  shipped its own **2.0.0** to wordpress.org (2026-06-03, same
  `smaily-connect` slug; verified live). Fork at `2.0.0-beta.1` < 2.0.0 →
  WP would offer (or with auto-updates, silently apply) upstream's 1.x-line
  package OVER the fork mid-pilot. Fix (DECISIONS **F3-35**): (1)
  **`Update URI` header** — core skips w.org updates for the plugin entirely
  (WP 5.8+; primary guard, stays until upstream merge); (2) **renumbered
  2.0.0-beta.1 → 2.1.0-beta.1** (Erkki's call) across all version literals
  (header, PHP constants, Stable tag, package.json+lock, test bootstraps,
  ConstantsTest, CHANGELOG version-note, README, MIGRATION pointer fix).
  UPSTREAM_AUDIT #128 carries the find. First GitHub **pre-release**
  (v2.1.0-beta.1-rc.1) with the pilot ZIP attached — README's Releases
  install link now resolves. NOTE: pilot ZIPs from before this fix
  (≤ db4e1cd) are vulnerable if installed on a site with auto-updates on.

### Done (code+gates) / pending (live-walks) — P8 pilot day-1: SkuResolver (2026-06-12)

- **P8 / F3-36** — pilot connect surfaced that the store has **zero SKUs** and
  old orders reference deleted products. Three surfaces were broken, catalog
  SILENTLY (pre-enqueue drop → engine never saw the store; LESSONS §2.11).
  Fix: `Support\SkuResolver` — real SKU else synthetic `wc-{id}` — used by
  CatalogPayloadBuilder (expand no longer filters; HookHandler guards
  removed), OrderPayloadBuilder, StorefrontBeacon (sku always present).
  OrderFlusher terminal-skips empty-`items[]` orders (3rd skip case).
  Deleted products: WC ZEROES the items' product reference on permanent
  deletion (empirical, WC 10.7 — initial id-survives assumption was wrong,
  the new integration test caught it) → all-deleted orders terminal-skip
  cleanly; id-survives data keys wc-{id} (unit-covered). Mock orders route
  now enforces items min-1 (the divergence that hid this). Version →
  2.1.0-beta.2.
- **Live-walks GREEN (run by Erkki, 2026-06-12 ~15:45): 3.2 catalog 15/15
  (incl. the NEW over-64-char lock-proof lever — live engine D6-rejected it,
  split held: sent 1 / failed 1), 3.3-orders 12/12, 3.4-browse 13/13.**
  Engine-write permission stays human-gated (the agent classifier correctly
  refuses agent-self-granted permission rules; walks run via `!` or a
  user-added rule).
- Also in beta.2: health-notice placement fix — `wp-header-end` marker in the
  admin wrapper, so WP relocates notices above the React app instead of into
  the React header next to the tabs (Erkki's screenshot find).
- GH pre-release **v2.1.0-beta.2-rc.1** published (build `e145607`, ZIP
  attached, deploy steps in the release notes). Supersedes beta.1-rc.1 for
  the pilot.
- Pilot redeploy steps: install the beta.2 ZIP → **catalog backfill re-run**
  (fills the silently-empty catalog) → Event Log **Retry all failed** (flusher
  rebuilds payloads fresh at flush; SKU-less orders heal in place, deleted-
  product orders leave the queue as clean skips).
- NB: wp-env carries a LIVE MiuMjau connection. An integration-suite run
  scrubs it (EnvScrub) — snapshot/restore the `smly_rec_*` options around the
  suite (done once already this way).

### Done — P9 pilot day-1 #2: abandoned-cart backlog guard (F3-37, 2026-06-12)

- **Incident:** mass abandoned-cart emails to customers minutes after the 2.x
  install. **Sender was CartBounty Pro** (third-party plugin on the pilot
  site; `cartbounty-pro` in the email links, no such email in the Smaily
  account) — most plausibly its backlog drained when the plugin swap revived
  the site's dead WP-Cron. NOT our pipeline — but ours has the identical
  flaw and is ENABLED in the pilot DB (real 1.6-era option, wizard displayed
  it honestly), one working autoresponder away from the same flood.
- **Fix:** 24h backlog guard (filterable) on `cart_updated` (epoch compare —
  the Z-form vs MySQL-format string-compare seam is a trap) + per-cart
  log-and-continue instead of abort-unmarked. `AbandonedCartGuardTest`
  (integration; fixture builds the cart table via real Lifecycle DDL).
- **Pilot actions:** (1) decide ONE abandoned-cart system — CartBounty Pro
  was already doing it; if it stays, turn OUR toggle OFF (Settings →
  WooCommerce); double reminders otherwise. (2) Confirm attribution
  on-site: CartBounty's email log timestamps vs install time.

### Done — engine-team go-live sync (2026-06-12 evening; results in docs/ENGINE_TEAM_PILOT_SYNC_RESULTS.md)

- **Tenant correction:** MiuMjau IS the pilot production tenant (no separate
  dev tenant exists). Today's walks ran against production; engine purged the
  residue. **Future walks: "Smaily Connect test" sandbox ONLY** (CLAUDE.md
  updated). Related incident, root-caused engine-side: the wp-env token
  exchange (~12:08 UTC) ROTATED the tenant's single API key → the live pilot
  store's key was silently revoked mid-day; engine migration 0036 (per-
  connection keys) fixes the class.
- **Results:** contract md5 MATCH; orders ✅ (2345 events/24h, dedup holds, the
  6.9% non-catalog item SKUs = deleted-product lines — NB this also proves the
  pilot's WC 6.9.4 does NOT zero item ids on product delete, unlike WC 10.7,
  so the resolver's id-survives path is the live one there); catalog 🟡 5783
  rows and growing (5201 wc-* + ~580 real SKUs — store is MIXED, not uniformly
  SKU-less); browse 🟡 no real traffic yet; engine logs clean post-deploy.
- **Engine fixed two of THEIR catalog-ingest bugs today** (intra-batch SKU
  dedup; emoji-split in description truncation) — the 91% error rate the
  backfill retries hit was engine-side, gone after their 14:24 UTC deploy.
- **Open items (Erkki / pilot admin):** (1) pilot store: verify connection
  alive (the key-rotation window!) — reconnect if Step 4 shows disconnected;
  (2) Event Log → Retry all failed AGAIN (pre-14:24 engine-500 rows now
  succeed; 401 rows from the key window too); (3) compare engine catalog
  count vs store product+variation count; (4) enable/verify browse tracking
  (off by default, consent-gated) — engine sees zero real browse traffic;
  (5) joint GDPR round-trip with an Erkki-issued API key; (6) sandbox setup
  token for wp-env so dev work leaves the production tenant.
- SPEC_DRAFT_BROWSE_ABANDONED_CART: engine answered all 5 open questions
  (cron sweep; 2h–24h window; 1/7d cap; custom-field trigger path; Smaily
  consent authoritative; NO qty needed → v1 needs zero plugin changes).
  Stays 🟡 on both backlogs.

### In progress — catalog-correctness series (CC.1–CC.4, 2026-06-13)

Engine brief `docs/PLUGIN_BRIEF_catalog_correctness.md` (+ design
`docs/MULTILINGUAL_DESIGN.md`, contract sync `RECENGINE_API_CONTRACT.md` §3
multilingual / §4 `language` / §620-624 catalog identity): the MiuMjau pilot
sync emitted **one catalog row per language translation** (WPML/Polylang store
each translation as its own `wp_posts` row) → duplicate synthetic SKUs the
engine can't dedupe → language-mixed recommendations; plus non-products (gift
cards, donation, language-switcher pseudo-product) reached the catalog.

**MiuMjau's actual plugin = WPML + WooCommerce Multilingual (WCML)** (Erkki
confirmed, 2026-06-13 — the brief said "Polylang/WPML" generically; the store is
WPML). `DetectorFactory` picks `WPMLAdapter` via `ICL_SITEPRESS_VERSION`. WCML
registers `product_variation` as translatable, so `wpml_object_id` (hence
`get_canonical_post_id`) resolves variations across languages **automatically** —
no attribute-matching layer needed despite MiuMjau having variable products.

**Engine-coordinated go-live order (engine team, 2026-06-13):** the canonical
SKU must cover the WHOLE SKU graph, not just catalog — **catalog AND order
items** (else the reload leaves a catalog↔orders mismatch). Plan: (1) plugin
canonical scheme to production (catalog + orders both); (2) engine WIPES the
MiuMjau SKU graph — catalog + orders/order_items + recommendations +
cadence_curves_customer + co_purchase_edges + browse_events (NOT customers /
email_events — those are email-keyed and just backfilled 30k events); (3) plugin
full re-backfill — catalog + order history (+ `{lang:value}` + customers.language);
(4) engine nightly recompute + clean re-seed. **No surgical orphan purge** — the
full wipe+re-sync supersedes the §624 manual-purge note.

**Erkki decision (2026-06-13): localization model = (B) `{lang:value}` object.**
Rationale: the expensive part (P1 translation-collapse to a canonical product
with a stable SKU) is shared by A and B; the engine is fully ready for B
(per-customer localization via `customers.language`); single-language stores
degrade gracefully to A (one-key object). Sequence CC.1 → CC.2 → CC.3 with a
checkpoint between each; CC.4 last (blocked — see below).

- **CC.1 DONE (2026-06-13)** — adapter primitive for canonical resolution.
  `DetectorInterface` gains `get_default_language()` + `get_canonical_post_id(int)`;
  implemented across all 4 adapters (Polylang `pll_default_language` +
  `pll_get_post`; WPML `wpml_default_language` + `wpml_object_id`; TranslatePress
  / SiteLocale = passthrough, one record per product). Fallback everywhere:
  unresolvable canonical → return input (**never DROP a product**). No runtime
  path calls it yet — **behaviour unchanged.** New `PolylangAdapterTest` (covers
  the real `wc-59221 LV → wc-59199 ET` shampoo case) + SiteLocale +2. Gates:
  ci:strict exit=0 (331 unit / JS 156), integration OK 108. **Behaviour-neutral.**
- **CC.2 DONE (2026-06-13)** — canonical SKU across the WHOLE graph + catalog
  enumeration collapse (P1 + P4). Scope grew from "catalog only" to "catalog +
  orders + browse" per the engine's whole-SKU-graph correction.
  - **SkuResolver is now canonical-aware** (`resolve` / `resolve_order_item` gain
    an optional `?DetectorInterface`, default lazy `DetectorFactory::create()`):
    a synthetic key collapses its id to the canonical post (`wc-{canonical_id}`);
    a real SKU is the merchant's key, untouched. Because all THREE wire surfaces
    go through SkuResolver (`CatalogPayloadBuilder:95`, `OrderPayloadBuilder:183-4`,
    `StorefrontBeacon:148`), this one change canonicalizes catalog + order items
    + browse with **zero call-site churn** — orders/browse get it for free.
  - **Catalog enumeration collapse**: backfill `enqueue_record` SKIPS a
    translation whose canonical is itself an enumerated published product
    (stateless skip-if-not-self; `processed_count` still counts every post so
    progress reaches 100%, `sent` is lower = the collapse); the live hook
    `on_save/on_stock` re-syncs the canonical; **P4** delete re-syncs the
    canonical on a translation delete (≠ marking the SKU gone), deletes only on
    the canonical's own removal. Never a silent drop (draft-canonical → the
    published post stands in; LESSONS §2.11).
  - **Variations**: WCML links `product_variation` → `get_canonical_post_id`
    resolves them automatically; no special code.
  - Detector injected into CatalogHookHandler + CatalogBackfillJob (Bootstrap
    `multilingual_detector()`); SkuResolver lazy-loads the same factory instance.
  - Tests: SkuResolver +4 (canonical/order-item), CatalogHookHandler +3
    (collapse/P4), `WPMLAdapterTest` +6 (pilot-relevant adapter), integration +2
    (real-queue collapse + draft-canonical-no-drop, stub detector; live-hook
    isolation via queue truncate; mock now records `last_catalog_skus`). Gates:
    ci:strict exit=0 (344 unit / 156 JS), integration OK 110.
  - **Still single-language content** until CC.3 — CC.2 fixes keys + collapse;
    `{lang:value}` payload is CC.3.
- **CC.3 DONE (code+gates+live-walk) (2026-06-14)** — model B
  `{lang:value}` payload. `CatalogPayloadBuilder` takes an optional
  `DetectorInterface` (Bootstrap injects it; lazy factory default).
  `build()` calls `get_translations()` once: **array form → `{lang:value}`**
  for name/description/product_url; **string form (single-language) → the
  product's own scalar fields** (model A, unchanged behaviour). description is
  tag-stripped + **clamped to 500 chars PER LANGUAGE**; empty per-language
  entries dropped; an all-empty REQUIRED field falls back to the scalar so it's
  never sent empty. SkuResolver gets the same detector for the canonical SKU.
  Tests: builder +4 (object form / per-lang clamp / empty-drop / scalar
  fallback), integration +1 (`{lang:value}` name survives the real Client→mock
  JSON round-trip; mock now records `last_catalog_names`). Gates: ci:strict
  exit=0 (348 unit / 156 JS), integration OK 111.
  **CC-8 live-walk DONE (2026-06-14)** — `bin/walk-cc3-multilingual.cjs`, **7/7
  against the "Smaily Connect test" SANDBOX**: the real engine's strict Zod
  **accepts the `{lang:value}` object** form of name/description/product_url
  (processed=1, errors=[]) AND the single-language string form (model A). A stub
  detector feeds the REAL CatalogPayloadBuilder, so it emits the same wire bytes
  the WPML/Polylang path would — the engine can't tell the source, so the wire
  contract is proven regardless of i18n plugin (no need to configure Polylang in
  wp-env). Test SKUs `LIVE-CC3-*` → excluded by the engine's `recommendable`
  flag. **NB: the dev wp-env is now connected to the SANDBOX tenant** (was
  MiuMjau-production — switched via the new token; this is the correct/safe
  state per CLAUDE.md, do not point dev at MiuMjau).
- **CC.4 — DONE: structural signal, not a filter (DECISIONS F3-38, 2026-06-14).**
  No plugin-side non-product filter (business-model decision a connector can't
  make safely; the engine's `recommendable` flag owns exclusion). Engine team
  CONFIRMED the division (commit 37a8f66) + is already consuming the signal
  (contract §3, migration 0040, `classifyRecommendable`). `CatalogPayloadBuilder`
  now always emits three top-level fields: `product_type`
  (`WC_Product::get_type()`, incl. gift-card plugins' custom types — the robust
  non-product signal), `is_virtual`, `is_downloadable` (stored, never
  auto-excluding). Builder +2 unit tests; **live-walk 9/9** (the gift-card
  `product_type: pw-gift-card` send is accepted, `processed=1 errors=[]`). Gates:
  ci:strict exit=0 (350 unit / 156 JS). Two engine return-questions answered in
  `docs/ENGINE_TEAM_recommendable_signal.md` (language-switcher `wc-49143` is NOT
  removed by CC.1–3 — needs its product_type / a post-49143 inspection to decide
  a targeted drop; MiuMjau's gift-card type string — Erkki to confirm or
  self-heal on re-backfill). **Ship the signal with the canonical re-backfill**
  so the post-reload catalog classifies on the first pass.

- **CC.5 — catalog.delete skips never-published artifacts (DECISIONS F3-39,
  2026-06-14).** Pilot Event Log showed a burst of failed `catalog.delete` rows
  (`d6_item_error field=category_path` / `product_url: String must contain at
  least 1 character(s)`) — WordPress's daily auto-draft GC purging `AUTO-DRAFT`
  products fired `before_delete_post` → `catalog.delete` with empty REQUIRED
  fields the engine 400s. Root cause: the backfill is `publish`-only but the
  delete hook filtered nothing (LESSONS §2.12). Fix: `CatalogHookHandler::
  enqueue_delete()` skips a removal whose object has blank `category_path` or
  `product_url` (`removable()` helper). Delete-only by design — the upsert path
  still surfaces an empty `category_path` on a *published* product as an intended
  merchant-data-gap signal. +2 unit tests. Pre-existing failed rows are cleared
  manually (retry can't fix them).

Already done (no work): **P2b `customers.language`** — `CustomerPayloadBuilder`
already sends ISO 639-1 from `get_user_locale()`.

- **F3-40 — trashed products kept in catalog as `in_stock=false` (2026-06-17,
  engine brief Teema 2).** ~4% of pilot order lines had no `catalog.sku` match;
  Erkki traced them to the WordPress **trash**. Trashing fires no catalog hook
  (`before_delete_post` is permanent-delete-only) and the backfill was
  `publish`-only, so trashed-but-bought products orphan the join. Fix (A+B):
  `Bootstrap` binds `wp_trash_post → on_delete_product` + `untrashed_post →
  on_save_product`; `CatalogBackfillJob` enumerates `publish`+`trash`, sending
  trashed products as `in_stock=false` (kept for the join/training; engine has no
  delete-by-key, so `catalog.delete` ≡ `in_stock=false` upsert). `is_removable`
  → shared static (reuses the F3-39 guard on both paths). Guarded a real clobber
  bug: `wp_trash_post()` also fires `save_post_product`, which re-upserted
  `in_stock=true` → `on_save_product` now skips a `trash`-status save (caught by
  the new integration test). Permanently-deleted products stay unrecoverable
  (no WC data). Gates: ci:strict exit=0 (unit 359, JS 158); integration OK 113.
  Released **`v2.1.0-beta.7-rc.1`** (GH pre-release, build `bd8b9cb`, ZIP attached);
  pilot needs a catalog re-backfill after install.
  (Brief Teema 1 = client fixes order statuses WC-side, no plugin change; Teema 3
  browse = pilot config now corrected, watching engine traffic.)
  **Live-walk 7/7 (2026-06-19, `bin/walk-f3-40-trash.cjs`, sandbox)** — closes the
  mock-only gap F3-40 shipped with (it had only ci:strict + mock-integration; per
  CLAUDE.md a catalog wire-shape change isn't done until live-walked). Proven against
  the real engine through the real code: trash → exactly one `catalog.delete` and NO
  upsert (the clobber guard live: `delete=1 upsert=0`), the engine **ACCEPTS
  `in_stock=false`** (`processed=1 errors=[]`); untrash → `catalog.upsert`, engine
  accepts `in_stock=true`; the backfill's trashed-product branch
  (`enqueue_record` → `enqueue_unavailable`) → `catalog.delete` the engine accepts.
  This also confirms the 2026-06-18 pilot log errors were **pre-existing orphan rows
  cleared on retry**, not a wire-shape bug in the fix (the happy path is engine-clean).
  (Not live-covered, by design: the `is_removable` skip of a category-less trashed
  product — WC auto-assigns "Uncategorized", fragile live — is unit-tested.)

### Done — Faas 2: legacy admin settings-page removed (F3-45, 2026-06-19)

Constraint (Erkki): **must not break the ~2000 existing installs** — only remove what's
unneeded under the new plugin or trivially replaceable with 100% functionality preserved.
A per-file audit BEFORE deleting found the legacy `Admin` class is NOT pure views:
- **Removed** (redundant + non-navigable): `admin/smaily-admin.class.php`,
  `smaily-admin-{settings,renderer,sanitizer}.class.php`, the `smaily-admin-*.php`
  settings partials, `admin/css|js/smaily-admin.*`, the credentials hook (a REST no-op),
  and the now-moot hide-legacy-menu shim.
- **Relocated** into `smaily.class.php::init_classes` (merchants lose nothing): the
  subscription widget (`widgets_init`) + the Plugins-page Settings link (→ the new UI).
- **Kept** (live dependents): `Notices` + `Notice_Registry` + `partials/notices/*` (the
  1.3.0 CF7 upgrade notice still calls `Notice_Registry::add_notice`!), `Widget`, the WC
  integrations, `Cypher`, `Options`, `Rss`, `Cart`, CF7 / Elementor.
- **No config stranded:** the new `SettingsEndpoint` reads + writes the SAME legacy option
  keys (credentials / subscriber-sync / abandoned-cart) the old page used, and the kept
  integrations read those keys. Fixed a stale `@param Admin` doc in `smaily-api.class.php`.
- Gates: **ci:strict exit=0 (unit 377, JS 158); integration OK 114** (plugin boots with the
  legacy admin gone). No wire change → no live-walk. DECISIONS F3-45.

### Done — Event Log stores the real request + engine response (Problem 3 / F3-44, 2026-06-19)

**Engine brief 2026-06-19, Problem 3:** the Event Log "Details" showed `Payload: []` —
order/catalog rows enqueue an empty payload (built fresh at send, F3-8) and only a short
`last_error` was kept, so "what did we send / what did the engine reply?" was
un-answerable, and a terminal-skip read a bare "sent" with no trace it never POSTed. Fix
(BOTH queues, per Erkki):
- **Migration 007** adds `sent_payload` + `last_response` (nullable LONGTEXT) to
  `smly_rec_event_queue` AND `smly_plus_event_queue`; a new `store_exchange()` on each
  queue writes them (separate from `mark_*` → no churn to existing overrides).
- **Rec-engine:** `AbstractD6Flusher` (single choke point) records per row
  accepted / rejected{error} / http_error; a terminal-skip → `sent_payload=null,
  last_response={outcome:"skipped"}` (exposes the silent "sent").
- **Smaily:** `Client::last_exchange()` captured in the `request()` chokepoint; the
  `Flusher` reads it via try/finally (captured even when the call throws) and stores it.
- **Never stores the Authorization header**; all rows incl. success; ~10 KB trim;
  janitor-pruned. Details modal now shows **Request sent** + **Engine response**.
- Gates: **ci:strict exit=0 (unit 377, JS 158); integration OK 114**. No wire-contract
  change (stored locally) → no live-walk needed. DECISIONS F3-44; CLAUDE.md note.

### Done — Order sync correctness: custom statuses + deleted-product lines (F3-42/F3-43, 2026-06-19)

**Engine brief 2026-06-19 (order #58922):** a guest order with a DELETED product was
marked "sent" but **never reached the engine** (no POST). Read-only investigation
cross-checked the brief against our docs/contract; two real data-loss fixes, one
already-solved (not rebuilt), one deferred:
- **F3-43 (P1, the #58922 cause):** `OrderPayloadBuilder::items()` DROPPED a line whose
  deleted product had zeroed ids → empty `items[]` → `OrderFlusher` terminal-skip →
  `mark_sent` WITHOUT POSTing (silent loss). Fix: `SkuResolver::resolve_order_item()`
  never returns '' — a zeroed-id line keys on the order-item id (`wc-oi-{item_id}`), so a
  product line is never dropped and the order is never lost. Reverses F3-36's
  drop-for-deleted; the empty-items terminal-skip now only guards a genuinely
  product-less order (shipping/fee only).
- **F3-42 (status mapping):** custom WC statuses (`label-printed`/`shipped`/…) were
  silently dropped by the 5-key allowlist (the order never reached the engine — the
  earlier Teema 1). Flipped to a DENYLIST: custom statuses default through as
  `processing`; the backfill mirrors via `status NOT IN (non_sale_wc_statuses())` (CC-9).
  **on-hold → non-sale** (reverses F3-22, per the engine team — payment not captured;
  sent when it moves to processing/completed).
- **Already solved (NOT rebuilt):** the engine's `200 {errors:[…]}` per-item →
  `mark_failed` path (F3-18 / AbstractD6Flusher). #58922 bypassed it via the terminal-skip
  `mark_sent`; the F3-43 fix makes the order POST so the existing D6 path handles any
  rejection.
- **Deferred (separate follow-up):** the brief's Problem 3 — store the real request
  payload + HTTP response in the Event Log Details (order/catalog rows enqueue an empty
  payload by design → `Payload: []`). Schema + flusher + admin-UI; not in this sub-PR.
- Gates: **ci:strict exit=0 (unit, JS 158); integration OK 113; live-walk 7/7**
  (`bin/walk-f3-43-orders.cjs`, sandbox — a custom-status order → engine accepts as
  `processing`; a deleted-product order on WC 10.7 (zeroes the ids) →
  `items:[{sku:"wc-oi-…"}]` → engine accepts). DECISIONS F3-42/F3-43; CLAUDE.md
  order-status note. Engine-side: the team will log per-item rejects to an
  `import_errors` table; a WC-completed-vs-engine data audit is suggested for other
  silently-missing orders.

### Done — Settings plugin-link opens the new UI, not the legacy view (Task 2 Faas 1, 2026-06-19)

- Pilot-reported bug: the "Settings" action link on the Plugins list opened the
  OLD module's setup view. Root cause: legacy `Smaily_Connect\Admin`
  (`admin/smaily-admin.class.php:386`) linked to `admin.php?page=smaily-connect`
  (its `$this->plugin_name` slug). That legacy menu is hidden (`remove_menu_page`,
  `Bootstrap.php:232`) but its page ROUTE still renders the legacy settings view.
  Fix: repoint to `admin.php?page=smaily-connect-settings` (the new Settings page,
  `admin/wizard.php`), which self-redirects to the wizard when
  `smly_plus_setup_completed` is false (wizard-first gate) — correct in both
  states. PHPCS exit=0; ci:strict exit=0 (unit 359, JS 158).
- **Faas 1 of the legacy cleanup.** **Faas 2 is now DONE (F3-45, below).**

### Done — engine ask #1: attribute term labels (2026-06-12 late)

- Engine's PROMPT_woo_plugin_team.md (in docs/, committed) ask #1 fixed:
  `raw_attributes` now carries term LABELS — taxonomy options (term ids) via
  `wc_get_product_terms(fields=names)`, variation slugs via `get_term_by`;
  custom attributes pass through. Unit tests rewritten (the old fake had
  already-string options — LESSONS §2.4 shape, which is how the id leak
  shipped) + a REAL WC_Product_Attribute integration test. Gates green
  (323 unit / 107 integration). **Ships in the next rc (with tomorrow's
  P10 + variation-stock hook); after deploy the pilot needs ANOTHER catalog
  backfill re-run so existing rows pick up labels.**
- NB: wp-env is now DISCONNECTED by design — the integration run scrubbed
  the MiuMjau (production!) connection and it was deliberately not restored;
  next connection = sandbox token (engine corrections doc).
- Remaining engine asks: #2 retry-queue terminal report (Erkki/pilot DB when
  queue empty), #3 browse beacon sends nothing — needs pilot-side check
  (consent gate? toggle? JS loading?), #4 catalog count compare when
  backfill done, #5 ask merchant about `live-test-cat` (104 products).

### Next — pilot-hardening sequence (in order)

**Pilot-blockers (must close before pilot), in order:**
- [x] **P5** — version-floor reconciliation (WC 6.9 / WP 6.2→6.6 / PHP 8.0; WP
  tested 7.0 restored after a context-dimming slip, LESSONS §2.10).
- [x] **3.10.0** — Event Log visibility (Layer 1, above).
- [x] **3.10.1** — failed-row recovery (Layer 2, P1): `IngestQueue::reset_failed()`
  + `EventQueue::reset_failed()` (FAILED→PENDING, reset attempts/retry-park/error) +
  `POST /events/retry` (single row / all-in-a-queue / all-in-both) that kicks the
  flushers for a prompt re-send + "Retry" (per failed row) / "Retry all failed"
  (banner) buttons in the Event Log. **Manual-only** by design (auto-retry would
  loop on a deterministic 4xx; the `http_NNN` classification is recorded for a
  future guarded auto-transient pass). ci:strict exit=0 (unit 285, JS 144);
  integration OK 85 (+3, `RecEngineEventsTest` retry cases).
- [x] **3.10.2** — proactive admin-notice (Layer 3 base, §13a): `NotificationManager`
  + a 15-min recurring health-check that raises a sticky `notice-error` on **three
  signals covering both of the pilot's sync paths**: (a) failed events > 50 in 24h
  across both queues (filterable threshold); (b) the **rec-engine** unreachable > 1h;
  (c) the **Smaily** API unreachable > 1h (contacts + email automations) — both
  down signals use the same time-based `down_since` + periodic ping, gated so an
  unconfigured store isn't reported "down". Auto-clears when the condition resolves;
  **dismissible with a 24h cooldown** (nonce'd admin-post link, no per-page nag, no
  JS). No email — that's 3.10.3, post-pilot. Pure `evaluate_signals` (10 unit tests);
  `RecEngineHealthCheckTest` (2 integration). ci:strict exit=0 (unit 295, JS 144);
  integration OK 87.
- [x] **P4** — pilot/merchant onboarding doc: `docs/INSTALL.md` (merchant-facing —
  install → setup wizard → verify → troubleshoot, integrating the 3.10.x Event Log
  / Retry / health-notice flows; documents only the *current* browser-cookie consent
  + browse toggle, NOT profiling-consent which ships with (a)). The formal
  pilot-acceptance plan (`TESTING.md`, business pass/fail) is a separate follow-up —
  it needs Erkki's acceptance criteria.

> **Consolidated deferred index: `BACKLOG.md`** — the canonical single view of
> all deferred work (priority + why + location). The sections below remain for
> narrative continuity; `BACKLOG.md` is the list to triage from.

**Post-pilot (deferred):**
- **3.10.3** — email channel (§13a email level + Notifications subpanel) via
  `wp_mail` (admin-notice base already covers proactive-in-wp-admin; email needs
  working server SMTP — recommend an SMTP plugin in the doc).
- ~~Queue janitor (prune `sent`/`failed` rows + index `created_at`)~~ — DONE
  2026-06-11, FABLE_AUDIT fix F6 / DECISIONS F3-33 (pulled forward pre-pilot:
  daily AS prune, sent 30d / failed 90d filterable, pending never; migration
  006 `idx_created_at`). (~~GCM encryption~~ — DONE 2026-06-11, FABLE_AUDIT
  fix F3 / DECISIONS F3-32: Cypher v2 GCM + upgrade re-encryption.)
- ~~**WP 7.0 env-matrix verification**~~ — **RESOLVED 2026-06-11**, with a
  twist: instead of a two-env matrix, Erkki moved the integration BASELINE to
  WP 7.0 (`.wp-env.json` core → `wordpress.org/wordpress-7.0.zip`; the WP 6.9.4
  baseline was an interim step). **Full suite 99/99 green on WP 7.0** (WC 10.7 +
  Polylang). One real 7.0 finding: the heavier core exhausted the 128M phpunit
  memory limit during in-process REST dispatch → the runner now passes
  `-d memory_limit=512M`. The PILOT still runs the old stack — the
  pilot-faithful override recipe (WC 6.9.4 + PHP 8.1) is documented in
  CLAUDE.md ("Integration baseline is WP 7.0…").

**After pilot-hardening — (a) Smaily profiling-consent wiring (in progress):**
Spec: `SMAILY_PROFILING_CONSENT_SPEC.md`; design: DECISIONS F3-31 (OPT-OUT model,
default-on). Sub-PRs:
- [x] **(a).0** — probe-first + Client read/write + enforcement core. A live probe
  against the real Smaily API confirmed write (`upsert_subscribers`, custom fields
  auto-create → `101`) + read-back (`GET /api/contact.php?email=` → `is_unsubscribed`
  + `smaily_rec_profiling`); caught that the spec had *assumed* read-back (the one
  real risk). Built `Client::get_contact_consent` + `write_profiling_consent` +
  `ProfilingConsent` (pure opt-out rule `is_allowed`, cached read-back daily TTL,
  WP opt-out → Smaily write + cache + engine §10 opt-out, fail-open). 12 unit tests.
- [x] **(a).1** — beacon two-gate + retroactive-bind respect. The `BeaconEndpoint`
  proxy now drops browse events carrying an opted-out contact's email before
  forwarding (anon events — no email — pass on the cookie gate alone); all-dropped
  → `processed:0` without calling the engine. Drop is a **conscious drop** (opt-out
  working, not an error): aggregated into a 24h counter (`smly_profiling_dropped_24h`,
  for a future surface) + logged **once per batch** (never per event → no flood).
  Plus: `IdentityHookHandler` **skips `identity.merge` for an opted-out contact** —
  so their anon browse history is NOT retroactively bound to their profile (respect
  the opt-out backwards; the anon events stay unattributed). Wired via
  `Bootstrap::profiling_consent()`. Tests: +2 beacon (drop one / all-dropped) + 1
  identity (no retroactive bind). ci:strict exit=0 (unit 307, JS 144); integration
  OK 90 (+3).
- [x] **(a).2** — WP opt-out UX + live-walk. **WP UX:** `ProfilingConsentAccount`
  adds a **WooCommerce My Account → privacy toggle** ("use my data for personalised
  recommendations") — shopper-facing per spec §10, the working opt-out the model
  requires. The toggle's state mirrors the read-back (shows a Smaily-side opt-out
  too); checked→`opt_in`, unchecked→`opt_out`. **Live-walk** `bin/walk-a-profiling.cjs`
  against real Smaily + the engine, via the WIRED code: **9/10** — write→read-back
  round-trip ✓, enforcement rule ✓, may_profile ✓, opt-out→Smaily=0 ✓, **beacon-stop
  (drop) ✓**, opt-in restore ✓. The **§10 step is env-blocked**: the dev connection
  is the stale integration fixture (`re-fixture.test`, unreachable), not real
  MiuMjau — re-run after a real setup-token re-exchange; §10 itself is already
  3.8-live-walked (10/10) + integration-proven. 3 account unit tests. ci:strict
  exit=0 (unit 310); integration OK 90.
- **TODO** — explicit opt-in if AKI tightens (`is_allowed()` is invertible); privacy
  policy must mention profiling (Erkki / docs).

---

## 🎯 PLUGIN-SIDE PILOT-FEATURE-COMPLETE (2026-06-09)

All plugin-side feature + hardening work for the pilot is done: Phase 3
(catalog/customers/orders/browse ingest + backfill + identity-merge + GDPR +
Step-4 activation), pilot-hardening (P5 version floors, 3.10.0–3.10.2 Event Log /
Retry / health notices, P4 `INSTALL.md`, legacy-WC verification), and (a) Smaily
profiling-consent ((a).0 enforcement + (a).1 beacon two-gate + (a).2 opt-out UX +
live-walk). Feature-complete ZIP cut at this commit.

**What remains before pilot go-live (NOT plugin feature code):**
- **Erkki / business:** ~~`TESTING.md` pilot-acceptance plan~~ — **DONE 2026-06-11**:
  `docs/TESTING.md` written from Erkki's input (two gating dimensions — technical
  stability + merchant experience; business metrics tracked-not-gated; logistics:
  4–6 wk, real data from pilot start, twice-weekly→weekly check-ins, go/no-go at
  pilot end). Remaining business items: the (a) TODOs above (profiling opt-in if
  AKI tightens; privacy-policy profiling mention; the fail-open GDPR-window review).
- **Optional:** §10 profiling live-walk re-run (proven by 3.8 + integration —
  belt-and-suspenders only; needs a fresh real-MiuMjau token).
- **Engine team:** the engine-side frontend debug views (Customers/Orders browse)
  — see Engine side below.
- **Manual / pilot verification (not machine-testable):** the browse render-moment
  (page-view fires on the right page), and live consent gating (CookieYes actually
  suppresses the beacon). See "Known deferred items".
- ~~**Pre-pilot pin:** the WP 7.0 env-matrix verification~~ — DONE 2026-06-11
  (baseline moved to WP 7.0, suite 99/99; see Post-pilot section).

### Waiting / lock conditions

- **catalog-flusher N-7 D6 consolidation — RESOLVED (N-7.1, 2026-06-06).** The
  catalog flusher now extends `AbstractD6Flusher`; an engine per-item rejection
  marks that row FAILED, not SENT (silent-loss class closed). Proven against the
  real engine by the catalog live-walk (`flusher_d6_split_lock_proof`: sent:1,
  failed:1). No remaining lock conditions on the plugin side. (DECISIONS F3-22.)

### Roadmap (Phase 3 remaining)

- ~~**3.4** browse-beacon~~ — DONE (above). NB §14.2: the engine consumes browse
  post-MVP — pilot expectation is "collects data, improves recommendations
  later, not now".
- ~~**3.5** backfill~~ — DONE (above): catalog/customers/orders backfill,
  cursor-resumable, inline-flush bounded, live-walked 7/7. (Legacy order path =
  pilot precondition.)
- ~~**3.6** beacon~~ — REMOVED (not a separate sub-PR). The README feature table
  split "Browse ingest" + "Beacon (browse tracking)" as two items; 3.4
  browse-beacon shipped BOTH (3.4.0 = Client::ingest_browse + /beacon proxy =
  browse ingest; 3.4.1-.3 = the client beacon track/flush/cookies/consent/WC
  events = beacon tracking). So "3.6 beacon" duplicated 3.4. (A storefront
  recommendation-render widget is a separate FUTURE epic — never numbered here.)
- ~~**3.7** identity-merge~~ — DONE (above): anon-session → known-customer
  binding on login (NOT a customer↔customer merge — v1 has none); live-walked
  6/6. (DECISIONS F3-27.)
- ~~**3.8** GDPR (WP Privacy API)~~ — DONE (above): exporter (Art 15) + eraser
  (Art 17) + opt-out (§10), HPOS-safe order-meta; live-walked 10/10. The 3.8.1
  walk caught a latent `{email}`-placeholder substitution bug (DECISIONS F3-28.6,
  LESSONS §2.9).
- ~~**3.9** Step-4 activation~~ — DONE (above): connect ⇒ sync all
  (system-decides); per-domain sync toggles removed, browse-tracking the only
  Step-4 toggle (consent-gated, preserved across disconnect/re-connect via the
  mandatory hydration fix). DECISIONS F3-29. **Phase 3 feature work complete.**

---

## Pilot go-live — both sides must be ready

Pilot does NOT go live until all of these hold. No deadline pressure (D5).

**Plugin side:**
- [x] catalog-end ZIP'd + live-walked
- [x] customers-end ZIP'd + live-walked
- [x] orders-end ZIP'd + live-walked (12/12)
- [x] catalog-flusher N-7 D6-fix (lock RESOLVED — N-7.1, catalog live-walk 15/15)
- [x] **order-backfill LEGACY path verified against a real legacy WC env**
  (RESOLVED 2026-06-09). Stood up a `.wp-env.override.json` pinning **WC 6.9.4 +
  PHP 8.1** (WP core 6.9.4); reset the carried-over HPOS options so
  `is_hpos()=false`, `wc_orders` absent → a faithful WC 6.9.4 legacy store
  (orders in `wp_posts`). `RecEngineOrderBackfillTest` ran the legacy
  `table_spec(false)` path — `WHERE post_type='shop_order' AND post_status IN(…)
  AND ID > cursor` against the real WC 6.x posts schema (4 tests, 14 assertions),
  and the **FULL integration suite passed 75/75 on legacy** (no other path has a
  hidden HPOS assumption). PHP pin to 8.1 was used (WC 6.9.4 on PHP 8.3 risks
  deprecations); `OrderBackfillJob::is_hpos()` is correctly guarded with
  `class_exists(OrderUtil)` so it can't fatal on a pre-HPOS WC. (Harness note: the
  mock-server teardown uses the `SIGTERM` constant, undefined without `pcntl` on
  the PHP 8.1 image → the documented exit-255 wrapper quirk; tests pass.)

**Engine side:**
- [x] backend (90-95%, gaps engine-internal)
- [ ] **frontend debug views** — Customers browse + Orders browse (at minimum)
  functional, so a pilot problem ("X didn't sync") can be seen in the UI rather
  than debugged DB-direct. Engine team building UI-first.

A working backend the team can't see into is debug-blindness in pilot. Both
sides ready = go-live.

---

## Known deferred items (tracked, not blocking)

> Consolidated with priority in `BACKLOG.md` (🟢 / 🔵 tiers).

- N-7 EVENT_* constant location asymmetry (catalog `EVENT_CATALOG_*` on
  CatalogHookHandler, customer/order on their Flusher) — still asymmetric after
  N-7. N-7 chose an **abstract base** (`AbstractD6Flusher`), NOT a monolithic
  dispatcher, so each flusher keeps its own constants/hook/group; the "unify under
  a dispatcher" premise no longer applies. Cosmetic only — defer or drop.
- Flaky useBackfillProgress test (fake-timers race) — fix with deterministic
  timer mocking.
- **Browse browser-timing — manual pilot verification (not live-walk-covered).**
  The 3.4 live-walk proves the engine contract (proxy→engine + abuse + all 9
  types) but a server-side walk can't observe the browser MOMENT a page-view
  fires (checkout_start on the checkout page, checkout_complete on
  order-received, product_view on a product page). The PHP page-type detection
  (`StorefrontBeacon::page_context`) can't be driven in the integration harness
  (no `WP_UnitTestCase`/`go_to()`); JS mapping is vitest-tested. So confirm the
  render moment manually during the pilot (or a future Chromium E2E — not built,
  YAGNI, low risk). See CLAUDE.md "Browse browser-timing".
- **Browse-event identity — RESOLVED (F3-49, 2026-07-03).** The beacon carried only
  `session_id`, so contract §6 per-event identity-resolution + retroactive-binding never
  fired from our stream and the async order-attribution path-3 was inert. Engine team
  confirmed browse does NOT feed attribution — order `smaily_rec_id` + email-click drive
  the `direct`/`exact_later`/`indirect_*` mix; browse would at best give the soft
  `assisted_view`. So the CLIENT still never adds `smaily_rec_id`/`customer_email`
  (data-minimization unchanged — PRO-1389, 2026-07-21, adds the one sanctioned
  SERVER-side exception: `/relay` attaches `customer_email` for a resolved,
  non-opted-out logged-in session, on the outbound engine request only), and browse
  NOW carries the opaque `smaily_visitor_token` (omit-on-empty)
  for the engine's future **cold-start personalization** binding (the engine binds the
  browse row via it; ingest already accepts the field). Profiling opt-out on the
  token/external_id path is engine-side (server-enforced 2026-07-03) — the plugin's
  email `ProfilingConsent` gate stays the first filter. Guest-browse-session-only is an
  accepted v1 limitation. See DECISIONS F3-49 + the "Browse browser-timing" item above.
- GDPR export omits rec_attribution — engine-side Art 15 legal review (not a
  contract issue for the plugin).
- F3-19 guest-customer flusher concern: RESOLVED by W5 — engine auto-creates the
  customer from the order's customer_email; OrderFlusher is order_id-based (guest
  orders have an order_id), so no payload-carried path needed.

---

## Future / backlog (not scheduled)

Feature ideas worth keeping, distinct from "Known deferred items" above (those
are tracked technical debt). These are NOT scheduled — build only when a real
need arrives (YAGNI).

- **Browse 0-events on CookieYes — RESOLVED (v3.3.2, F3-50, 2026-07-03).** The beacon is
  **fail-closed** on the WP Consent API (`detectConsent()` sends only when
  `window.wp_has_consent(category) === true`). MiuMjau saw 0 `/api/v1/ingest/browse` (while
  ping/orders/catalog were fine) because `window.wp_has_consent` was **undefined** live.
  **Root cause (corrected):** CookieYes DOES integrate the WP Consent API — but only when the
  free companion **"WP Consent API" plugin** (`wp-consent-api`) is installed (it defines
  `wp_has_consent`; CookieYes registers into it, `Advertisement`→`marketing`). MiuMjau just
  lacked that plugin. **3.3.1 mis-fix reverted:** it shipped a CookieYes-specific cookie-parser
  on the wrong assumption "CookieYes can't do the API" — Erkki caught it (per-vendor code =
  maintenance debt; CookieYes's docs prove it supports the standard). **3.3.2:** revert the
  vendor code (browse consent stays purely on WP Consent API + `consentOverride` hatch) + a
  `NotificationManager` admin advisory (browse on + connected + no `wp_has_consent` → "install
  the free WP Consent API plugin"). MiuMjau fix = install `wp-consent-api` (wp-admin, no file
  access). DECISIONS F3-50 / LESSONS §2.15. NB: there is NO `smaily_connect_beacon_consent` PHP
  filter (only JS `consentOverride` + `smaily_connect_beacon_consent_category`).
