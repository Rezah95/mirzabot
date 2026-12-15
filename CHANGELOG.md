# Changelog

## 0.12.0 — 2026-12-15

- Update Tetraminator checkout to support four payment link fields, check gateway availability and include the payment ID in the configured report topic. Preserve signed callbacks, amount checks and duplicate payment protection.
- Add administrator controls for minimum and maximum amounts in toman. Review saved limits outside the previous 50,000–10,000,000 range before deployment.
- Clear stale reply keyboards on private `/start` when the inline menu is enabled. Keep the management keyboards for administrators, sellers and support staff.
- No breaking changes or database migration from 0.11.0.

## 0.12.0-dev.1 — 2026-12-15 (prerelease)

- Update Tetraminator from the provider installer. Accept four checkout URL fields, reject disabled checkout and send the payment ID to the configured payments topic. Keep signed callbacks, order matching, amount checks and fulfillment tracking.
- Administrators can edit minimum and maximum amounts in toman. Review saved limits outside the former 50,000–10,000,000 range before deployment. No schema migration or API break. Includes the inline menu fix from 0.11.1-dev.1.

## 0.11.1-dev.1 — 2026-12-15 (prerelease)

- Clear stale reply buttons when a user opens the inline main menu with `/start` in a private chat. The welcome message clears the previous keyboard and a second message shows the current buttons. Administrators, sellers and support staff retain their management keyboards. No breaking changes or migration required.

## 0.11.0 — 2026-12-14

- **Breaking change** Automatic renewal coupons, including existing codes, require the original user and invoice. Manual discounts retain their rules. Renewal preserves the offer message and records the selected service and coupon for direct payment.
- Restore complete trial details and subscription QR delivery. Invite users to renew at trial expiry or quota exhaustion and for three days afterward, with optional separate expiring discounts or wallet gifts. New users without a trial or purchase get one invitation after 72 hours. Messages are editable in four languages.
- Convert renewed trials to paid plans and fix category navigation, delayed receipt processing, x-ui lookups and panel renames.
- **Upgrade** Run `table.php` before cron to add coupon indexes, gift restrictions, reminder settings and trial and start reminder state tables. No new cron jobs are required.

## 0.11.0-dev.6 — 2026-12-14 (prerelease)

- Restore trial account details, connection links and renewal guidance in the main bot when an incomplete saved caption replaces the default. Preserve complete templates and panel delivery settings. Keep individual configs out of subscription QR codes. No database migration or breaking changes.

## 0.11.0-dev.5 — 2026-12-14 (prerelease)

- Invite new main-bot users once 72 hours after a private first /start if they have neither tried nor purchased a service. Includes localized trial and purchase buttons, a separate admin toggle (on by default) and a web-editable message.
- Run `table.php` to add `start_reminder_state` and `renewal_reminder_settings.start_enabled`. The existing configtest job handles delivery. No historical backfill or breaking changes.

## 0.11.0-dev.4 — 2026-12-14 (prerelease)

- Localize trial invitations, purchase buttons, separate coupon messages and trial admin settings in Persian, English, Russian and Chinese. Edit the new trial group in the web text editor. No additional schema changes.

## 0.11.0-dev.3 — 2026-12-14 (prerelease)

- Invite trial users to renew the same account at expiry or quota exhaustion, then daily for three days until purchase. Keep expired trials available through the offer window.
- Administrators can send a separate one-use, expiring code for a trial-specific renewal discount or personal wallet credit in the main bot. Incentives default to off.
- Run the normal table.php bootstrap before enabling cron. It adds trial_reminder_state, trial settings in renewal_reminder_settings and optional recipient and expiry fields in Discount. Existing gift codes retain their terms.

## 0.11.0-dev.2 — 2026-12-14 (prerelease)

- Convert trial invoices to the selected plan after a successful wallet or gateway renewal.
- Distinguish x-ui lookup errors from missing clients and encode usernames in x-ui request paths.
- Rename the panel, its invoices and products atomically when editing a panel through the API.
- Fix auto-confirmation for receipt delays of an hour or longer. Eligible waiting receipts are processed within one hour after the configured delay.
- Fix purchase back buttons and show general categories when selecting a renewal plan. Category and plan buttons carry the invoice ID, and uncategorized plans remain available.
- The five fixes require no additional schema migration.

## 0.11.0-dev.1 — 2026-12-14 (prerelease)

- Breaking change for automatic renewal offers. Existing and new coupons require the original user and invoice for time, volume and post-expiry reminders. Manual discounts retain their rules.
- Preserve the Telegram offer while opening renewal options separately. Save the invoice and coupon on new direct renewal orders.
- Remove redeemed coupons after panel success, retain redemption history and release failed claims. The five-minute reminder job removes expired coupons even when reminders are disabled.
- Run the usual database bootstrap for two coupon lookup indexes. Existing warning and reminder records establish ownership. No new job is required.

## 0.10.2 — 2026-11-17

- Promote the approved v0.10.1-dev.2 Tronado fix (18fb325), retargeted without functional changes as v0.10.2-dev.1 after the 0.10.1 release.
- Match confirmed net TRX against the immutable first status-20 callback using integer sun; discounted Toman values no longer reject full modern payments.
- Route missing baselines and partial TRX to manual review and localized reports. Revalidate queued deliveries; block replay of all 23 manually compensated orders.
- No database migration or historical wallet compensation/replay. Keep all previously approved 0.10.1 fixes.
- Local MySQL/HTTP and payment regression checks; live VPS/provider/Telegram behavior remains unverified. This promotion is local until an explicitly requested push/deployment.

## 0.10.2-dev.1 — 2026-11-17 (prerelease)

- Retarget the existing v0.10.1-dev.2 Tronado reconciliation candidate after production approval of v0.10.1-dev.1 as 0.10.1. No additional functional changes.
- Integrate production release metadata into dev; pending-baseline matching and compensated-order replay protection remain development-only.

## 0.10.1 — 2026-11-17

- Promote only the approved v0.10.1-dev.1 candidate (a609ad9): seven selective upstream fixes for unlimited renewal, XUI metadata, purchase navigation, crontab preservation, missing child-bot products, QR background preservation and atomic cashback/referral updates with Variza gateway matching.
- Preserve the fork database, discounts, payment guards, reporting and location destination rules. No database migration is required.
- The later v0.10.1-dev.2 Tronado net-TRX reconciliation changes are excluded from this production release and remain development work.
- Local candidate checks passed; this promotion does not establish live VPS/provider/Telegram verification or remote publication.

## 0.10.1-dev.2 — 2026-11-17 (prerelease)

- Fix modern Tronado wageFromBusinessPercentage=100 matching using the first authenticated status-20 net TRX amount, as clarified by provider support. Compare status-30 TRX in integer sun; fiat discounts and rounding no longer reject full payments.
- Persist the pending baseline through the existing unique callback event; duplicate pending callbacks cannot replace it. Invalid signatures, wallets and TRX cannot seed the baseline.
- A missing/invalid baseline or short TRX payment is acknowledged into manual review, with localized channel reporting. No proportional credit or automatic release after a late baseline. Recheck queued deliveries before claiming them.
- Permanently exclude the exact 23 administrator-confirmed manually compensated PaymentIds from callback/cron delivery, preventing duplicate compensation.
- No schema migration, historical replay, wallet compensation, production deployment or remote push. Existing reviewed orders need manual reconciliation. Patch candidate; production remains 0.10.0.
- Local validation: real MySQL/HTTP callback tests including discounts, one-sun shortfalls, ten-percent payments, duplicate pending events, missing/late baselines, all 23 compensated orders, queue recovery, concurrency and delivery failures; shared payment, Stars, gateway and report outbox regressions.

## 0.10.1-dev.1 — 2026-11-17 (prerelease)

- Selectively port seven approved fixes from upstream main 0.9.3 (fea8178); retain the fork's database layout, transactional discounts, payment fulfillment guards, location policies and reporting.
- Keep newly purchased unlimited plans unlimited with addTimeConvertVolume; preserve XUI client metadata during modification.
- Return purchase navigation to its previous step and report missing renewal products in child bots through existing localized messages.
- Preserve comments and unmatched cronbot entries during crontab migration; preserve custom QR backgrounds through the staged updater.
- Use atomic cashback/referral increments in remaining cron/miniapp paths; restrict both Variza callback lookup paths to Variza orders.
- No database migration or historical payment replay. Patch target for backward-compatible fixes; production remains 0.10.0 until approval.

## 0.10.0 — 2026-11-17

- Promote the approved v0.10.0-dev.1 candidate: filter location destinations and enforce directional per-panel allowlists at selection and execution.
- Admin: panel feature settings → allowed location destinations. Explicitly select normal destinations for normal source panels; existing NULL policies retain all enabled destinations.
- Upgrade: database bootstrap adds nullable marzban_panel.location_targets. No existing service transfer or automatic price-category inference.
- Validation: local policy regressions, additive migration and persistence on a restored backup, PHP syntax and Graphify refresh. Live VPS/Telegram testing is not established.


## 0.10.0-dev.1 — 2026-11-17 (prerelease)

- Filter location destinations by enabled status, user audience and source-panel allowlist; enforce the same policy before confirmation and before any transfer.
- Add immediate-save destination selection to each panel’s Telegram admin settings. Rules are directional; NULL retains all enabled destinations, [] blocks all destinations.
- Migration: database bootstrap adds nullable marzban_panel.location_targets. Configure explicit normal-panel destinations to prevent transfers to premium/national panels. No automatic price-category inference or existing service changes.


## 0.9.3 — 2026-11-15

- Promote the maintainer-approved v0.9.3-dev.2 candidate: diagnose intermittent Tronado callback rejections without changing acceptance rules, and add the read-only order inspection tool.
- Publish missing payment/cron channel reports, the durable report outbox, TonPays financial reporting, Variza topic fallback and Tronado reporting isolation from gift notification failures. Report retries never re-run payment fulfillment.
- Upgrade: normal database bootstrap must create report_event_outbox; the existing cron dispatcher schedules the report worker automatically. Keep report-channel permissions and /lang overrides. No automatic replay of historical payments or service changes is included.
- Validation: isolated MySQL and local HTTP/cron regressions, acceptance-policy comparison, PHP/shell syntax checks, and refreshed local Graphify artifacts. Production source publication does not establish live VPS or Telegram/provider success.

## 0.9.3-dev.2 — 2026-11-15 (prerelease)

- Connect missing operational reports to the configured report channel: Tronado callback mismatches, cancellations and manual review, payment creation/delivery failures and refunds, and cron/service/reminder failures. Reuse the shared fulfillment marker across hosted gateways and Stars instead of changing acceptance rules.
- Add a durable, deduplicated report outbox processed by the existing dispatcher every minute. Retry rejected/uncertain report delivery with backoff; fall back to the main channel when a report topic is missing or closed. Report retries never re-run payment fulfillment.
- Add TonPays success reports in the financial topic and remove Variza's accidental requirement for a nonzero topic ID. Keep existing successful purchase/service reports. A cashback notification exception can no longer hide Tronado's financial report; failed Tronado report delivery enters the report outbox.
- Localize new event reports under /lang and expose the new reportEvents group in the web text editor. Exclude unauthenticated callback probes and normal user-blocked notifications from channel noise.
- Upgrade: normal database bootstrap must create report_event_outbox before the new worker. No manual crontab registration is required. Queueing/reporting failures do not change payment acceptance or wallet credit. Existing direct reports are not all migrated to the outbox; unavailable DB/Telegram/configuration can still prevent delivery, and a transport timeout may duplicate a report.
- Validation: isolated MySQL outbox retries, deduplication, locks, topic fallback, financial isolation and migrations; real local HTTP/cron callback tests; TonPays success deduplication; renewal, Stars, shared payment and cron regressions. No live server or Telegram integration verification.

## 0.9.3-dev.1 — 2026-11-15 (prerelease)

- Make intermittent Tronado 409 rejections diagnosable: record the internal payment ID, specific mismatch reason, numeric amount evidence and wallet-match boolean without credentials, tokens, raw payload or wallet addresses. Keep acceptance criteria, callback authentication, queueing and delivery policy unchanged.
- Add a CLI-only, read-only order inspection tool using the documented GetStatus or GetStatusByPaymentID endpoint. Correlate provider state with the local payment and saved callback history; incomplete status responses never authorize payment acceptance or fulfillment.
- No schema change, automatic reconciliation, retry/credit of historical orders or changes to cron are included. A real failing order still needs read-only server inspection; these changes do not establish the cause of the previously reported rejections.
- Validation: local HTTP API/callback contracts and isolated MySQL checks cover successful order creation, early response, exactly-once fulfillment, mismatch reasons, redaction, unchanged wallet/payment/history after inspection and HTTP denial for the CLI tool. An additional local comparison matched the old acceptance policy in 1,496 boundary/type/metadata cases. No live provider call or VPS deployment.

## 0.9.2 — 2026-11-15

- Promote the maintainer-approved v0.9.2-dev.2 candidate: reset usage on unlimited-to-finite renewal and repair cron warning delivery bookkeeping and reporting.
- Preserve finite quota carry-over and the configured time policy; do not replay historical notification states. Persist Telegram delivery evidence for future offers/reminders and expose localized report text in the web editor.
- Upgrade: run the normal database bootstrap before the new cron code to add nullable delivery columns. Existing settings, text overrides and historical state remain intact. No Tronado behavior change is included in this release.
- Validation: isolated MySQL offers/reminders and local renewal, notification, dispatcher and Tronado callback regressions. Production publication is not a live VPS/provider verification.

## 0.9.2-dev.2 — 2026-11-15 (prerelease)

- Repair renewal notification delivery bookkeeping: do not mark failed legacy warnings sent, stop multipart sends at the first failure, and prevent an offer backoff/blocked state from bypassing the legacy sender.
- Restore cron-channel reporting for accepted pre-expiry offers and after-expiry reminders; report failures never replay a successful user notification. Localized report texts remain editable in the web dashboard.
- Add nullable Telegram attempt time, destination, message ID and error code to both renewal state tables. Preserve historical states without inventing delivery evidence or replaying them. Run the normal database bootstrap during upgrade before the new cron code.
- Clamp invalid/negative byte displays to zero and isolate per-service monitor failures. Existing unlimited-to-finite renewal correction remains included. No historical delivery or live VPS success is claimed.

## 0.9.2-dev.1 — 2026-11-15 (prerelease)

- Reset previous unlimited-plan usage when switching to finite quota with either additive renewal method. Preserve the chosen time policy and positive finite-plan carry-over.
- Abort renewal when the usage reset fails; no schema change or automatic repair of previously converted services.
- Validate the real shared renewal path with isolated tests for 250 GiB unlimited usage to a 100 GiB plan, finite carry-over, time policy, unlimited renewals and failed resets. No live provider/VPS verification.

## 0.9.1 — 2026-11-06

- Promote the approved 0.9.1-dev.1 updater repair: prepare and validate the replacement before publication, retain the previous tree and attempt rollback on rename failure.
- Preserve configuration, text overrides and child-bot customizations before switching directories. Accept flat and single-root ZIP layouts; never recursively delete the serving bot directory.
- Validation: disposable filesystem regressions reproduce ENOTEMPTY and cover open-directory writers, staging failures, preservation and rename rollback; shell syntax and cron regressions passed. No live VPS upgrade is claimed.

Upgrade: download the updated master installer using the existing command. No additional schema/cron change beyond the selected application release. Keep existing recovery backups; retained previous trees are not automatically deleted. Publication has a short rename gap and does not automatically roll back database migrations.

## 0.9.1-dev.1 — 2026-11-06 (prerelease)

- Stop deleting the serving bot directory during updates. Prepare and validate a replacement first, then rename the old tree into a private retained workspace and publish the prepared tree.
- Abort before publication on failed transfer, configuration/text/child-bot restoration, permissions or critical-file validation. On failed publication, retain concurrent writes and attempt to restore the old installation; print recovery paths if rollback cannot finish.
- Detect project roots in flat hosting bundles and single-root GitHub ZIPs; reject missing or ambiguous roots before touching live files.
- Add disposable filesystem regressions for ENOTEMPTY, open-directory writers, both archive layouts, custom config/text/child-bot preservation, staging failures and rename/rollback failures.

Upgrade: no database or cron change. The existing master installer command is unchanged, but this fix is local to the development candidate until approved for production. Prior backups and the retired installation remain available; publication does not promise uninterrupted requests or automatic database rollback. This is a compatible updater repair after 0.9.0.

## 0.9.0 — 2026-11-06

- Promote the maintainer-approved 0.9.0-dev.2 candidate with upstream 0.9 integration and retained fork payment, discount, audience and cron protections.
- Add opt-in before-expiry renewal offers with a one-click 10% / three-day / five-GiB preset, guided admin controls, previews and web-editable messages in four languages. Preserve after-expiry reminders and existing text overrides.
- Keep coupons personal, single-use and renewal-only across the customer's services. Deduplicate each warning condition, retain codes for rate-limit retries and hold ambiguous deliveries for review.
- Retain mixed wallet/payment refunds, validated Stars delivery, linked gateway orders, compatible payment indexes and safe updater backups/config restoration.
- Validation: isolated MySQL upgrade/recipient/reminder/callback checks and local regressions are recorded under the candidate entries; its hosting-bundle workflow completed successfully. These checks do not certify live Telegram/provider delivery or full PHP 8.5.12 application execution.

Upgrade: PHP 8.5.12+ and normal database bootstrap are required. New offers remain disabled until an administrator enables them; no new cron registration. This publishes source and a hosting bundle; no server deployment is performed.

## 0.9.0-dev.2 — 2026-11-06 (prerelease)

- Add opt-in automatic renewal coupons to the existing pre-expiry service monitor. The one-click preset offers 10% at three days or five GiB remaining, with independently configurable thresholds, percentage and validity.
- Keep after-expiry reminders and their customized settings intact. New coupons are personal, single-use and renewal-only, with no restriction to one service. Each threshold sends once per expiry/quota cycle, including rearming after paid unlimited-time renewals.
- Reserve delivery before sending, retry Telegram rate limits with the same coupon, and hold ambiguous deliveries instead of replaying. Avoid a duplicate ordinary warning for a handled condition.
- Provide guided admin input, Persian/Arabic digit support, previews without real coupons, clear before/after status, delivery counters and a direct web text-editor link. New strings live in four language files under the editable Renewal offers category.
- Add real-MySQL upgrade, coupon, retry and admin-flow regressions plus an actual web-editor save/runtime-load check for Persian, emoji and newlines.

Upgrade: normal schema bootstrap adds warning settings and state without resetting existing messages or discounts. Offers default disabled; no new cron registration. Advance the existing 0.9.0 development target from dev.1 to dev.2. No production promotion, push or deployment.

## 0.9.0-dev.1 — 2026-11-06 (prerelease)

- Integrate upstream 0.9 with fork purchase audiences, transactional discounts, fulfillment status and cron diagnostics; resolve all remaining merge conflicts.
- Link the four fork gateways to pending orders and preserve mixed wallet/online payment refunds. Run validated Stars handlers at early webhook dispatch, retain expected Star amounts, and stop cashback on failed delivery.
- Preserve safe fork update sources, backups, custom files and language overrides alongside PHP upgrade/config compatibility. Keep `migrate-db` and `update-php`; do not add an unconditional full system upgrade to bot updates.
- Combine payment relationship indexes with discount/expiry indexes; use a full unique payment-order index compatible with the incoming 80-character column. Count today's payments using their stored date-string format while retaining fulfilled-payment reporting.
- Add isolated Stars and fresh/legacy MySQL schema regressions; adapt callback fixtures to linked orders. Application runtime now requires PHP 8.5.12+. Local checks on PHP 8.3 do not certify the full supported runtime or external providers.

Upgrade: back up files/database, use a compatible PHP version and run normal schema migration. This is a local development candidate, with no remote publication or production deployment.

## 0.8.0 — 2026-10-16

- Add zero-balance nonbuyers and users with exactly one older successful purchase to broadcast/forward and bulk-credit audiences, with user-group filtering and recipient previews.
- Count successful user renewals as purchases; exclude trials, pending/failed orders, wallet deposits, quota add-ons and admin renewals. Preserve zero-priced non-trial orders and disabled/expired purchase history.
- Accept Persian, Arabic and ASCII day counts from 1 to 3650, use a strict purchase-age cutoff and keep it independent of last bot interaction.
- Add real-MySQL recipient selection checks and admin navigation, preview, queue and credit-flow regression coverage. Update all four interface languages.

Upgrade: use the normal updater; no new schema or cron is required. A compatible feature increments the pre-1.0 minor version from 0.7.1 to 0.8.0. Counts depend on retained purchase history. Local fixtures do not certify production data or live Telegram delivery.

## 0.7.1 — 2026-10-16

- Promote the locally validated 0.7.1-dev.1 integration with maintainer approval: upstream panel drivers and WireGuard delivery retain fork discount, payment, renewal-reminder and cron protections.
- Preserve invoice expiry/depletion cache maintenance and prevent same-minute cron repeats using independent start timestamps. Fix the leftover table.php merge brace.
- Remove unused alireza_single and s_ui panel integrations. Upgrade through the normal updater/db bootstrap after a backup; no live deployment is performed.
- Validation: PHP syntax checks, isolated dispatcher/renewal/gateway/broadcast/bulk tests, and temporary-MySQL callback and reminder integration tests passed. Graphify refreshed locally; generated artifacts remain ignored.

## 0.7.1-dev.1 — 2026-10-16 (prerelease)

- Integrate upstream 0.7.1, including the provider registry, Nexora/WGMate drivers, WireGuard delivery, low-balance alerts and order cleanup.
- Resolve merge conflicts while retaining the fork's safe discount redemption, payment fulfillment, renewal reminders and cron runtime diagnostics.
- Maintain invoice expiry/depletion caches after successful driver operations; preserve zero for unlimited WireGuard expiry. Return an explicit failure for unsupported driver operations.
- Prevent same-minute dispatcher repeats using a separate start timestamp; retain interruption, dependency and lock diagnostics.
- Remove duplicated legacy schema setup from table.php and retain db/bootstrap.php, report-topic synchronization and webhook secrets.
- Adapt renewal and gateway navigation regression fixtures to the integrated driver and explicit-navigation contracts; add dispatcher/cache coverage.

Compatibility: unused alireza_single and s_ui panels are removed. Before 1.0, features or incompatible changes increment the minor line; retain the incoming 0.7.1 target above 0.5.10. Back up and run the normal updater/schema migration. No live deployment or provider verification is included. Local Graphify output remains ignored by repository policy.

## 0.5.10 — 2026-10-01

- Fix cron registration selecting an executable without MySQL support: probe PHP CLI >= 8.2, `mysqli_connect` and `pdo_mysql`, and pin the verified executable. VPS updates register the dispatcher using the migration-compatible CLI as `www-data`.
- Detect missing PHP/MySQL dependencies before bootstrapping jobs, explaining `mysqli_connect()` failures without cascading null-PDO errors.
- Save cron status at startup and before/after every job; record exit/die interruptions, missing scripts, lock contention and status-write failures. Show job errors and running states in the admin health menu.
- Return from the bulk-message worker when its lock is busy instead of terminating all following cron jobs; contain lottery bootstrap errors within normal job handling and use a fixed schedule tick.
- Replace this bot's cron entries in one operation, preserve unrelated entries, keep the prior crontab on failure, and stop reporting false repair success.
- Add isolated tests for absent MySQL extensions, PHP selection, lock contention, interrupted jobs, registration failures and continuation. No database or system crontab is used by these tests.

Upgrade: install/enable MySQL extensions for the PHP CLI used by the VPS and upgrade the bot; refresh cron registration if an old generic PHP path remains. This release is a compatible patch following 0.5.9. Previously compensated Tronado invoices remain subject to the 0.5.9 reconciliation policy.

## 0.5.9 — 2026-09-30

- Fix Tronado callbacks being acknowledged but left queued on PHP handlers without `fastcgi_finish_request`. Attempt immediate delivery on all handlers; retain cron recovery.
- Record callback arrival, acceptance and fulfillment, and log failed Telegram reports. Add read-only callback/order diagnostics to the administrator's Tronado settings.
- Restore the cron dispatcher's working directory and error-log destination after the Tronado job.
- Prevent automatic replay of historical invoices that may have been manually credited during the incident; these require reconciliation (`review`). New invoices use the corrected automatic delivery path.
- Test real HTTP acknowledgement before slow notifications, wallet credit and Tronado reporting without cron, duplicate callbacks, cron recovery and historical-credit protection using isolated MySQL.

### Upgrade and version migration

- The legacy release `0.5.8.17` is followed by SemVer `0.5.9`, tagged `v0.5.9`. Existing tags are immutable. Installer numeric-tag filtering and version sorting accept this transition. Future tags retain the `v` prefix.
- Existing pending invoices must be reconciled with manual wallet credits before manual settlement. No historical orders are automatically replayed by this upgrade. No credential or callback-URL changes are required.
- Published on `dev` and `master` under the maintainer's standing release authorization. No deployment to the live VPS is performed by the repository release.
