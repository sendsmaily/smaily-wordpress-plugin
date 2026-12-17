<?php
/**
 * Plugin activation handler for the namespaced Smaily\Connect\* code.
 *
 * @package Smaily\Connect
 */

declare(strict_types=1);

namespace Smaily\Connect;

defined( 'ABSPATH' ) || exit;

use Smaily\Connect\DB\Migrator;
use Smaily\Connect\Migration\WPCronAuditor;
use Smaily\Connect\Smaily\CartAbandonmentSweeper;
use Smaily\Connect\Smaily\EventQueue;
use Smaily\Connect\Smaily\NetworkAccounts;
use Smaily\Connect\Smaily\RecEngine\ShopPriceBasis;

/**
 * Runs on plugin activation.
 *
 * The legacy Lifecycle class (Smaily_Connect\Includes\Lifecycle) handles CF7 /
 * Elementor / WooCommerce table setup for the 1.x feature set. This class
 * complements it by initialising 2.0-only state:
 *
 *   - DB schema for the new event-queue / backfill-job / automation-mapping /
 *     rec-engine tables (via DB\Migrator)
 *   - Default option values for the new BETA features
 *   - Legacy WP-Cron → Action Scheduler migration (via Migration\WPCronAuditor)
 *   - Action Scheduler recurring jobs that drive the queue + cart flows
 *
 * Activation must be idempotent — WordPress runs it on every "activate" click,
 * including after upgrades. The schema migration is keyed on
 * Constants::OPTION_SCHEMA_VERSION so re-runs are no-ops. AS scheduling uses
 * as_has_scheduled_action() so we never enqueue a duplicate recurring row.
 */
final class Activation {

	/**
	 * Stamp of the plugin version this routine last ran for. Bootstrap's
	 * admin_init upgrade-detect compares it to SMAILY_CONNECT_VERSION so a
	 * file-overwrite upgrade (which never fires register_activation_hook)
	 * still triggers the migrations exactly once.
	 */
	public const OPTION_PLUGIN_VERSION = 'smly_plus_plugin_version';

	/**
	 * Set once the update that sends catalogue prices on the shop's tax
	 * basis has decided whether the products import must run again
	 * (CON-518; autoload=false, a smly_rec_* option, so uninstall sweeps it).
	 */
	public const OPTION_PRICE_BASIS_CHECKED = 'smly_rec_price_basis_checked';

	/**
	 * Set once the update that sends each translation's own link and name
	 * and the current sale price has restarted the products import on a
	 * connected store (CON-527; autoload=false, a smly_rec_* option, so
	 * uninstall sweeps it).
	 */
	public const OPTION_CATALOG_RESENT = 'smly_rec_catalog_links_sales_resent';

	/**
	 * Activation callback. WordPress passes a $network_wide boolean we ignore
	 * for now — multisite network-wide activation is in the v1.x backlog
	 * (PLUGIN.md §1 "Selgelt väljas").
	 */
	public static function run(): void {
		self::set_default_options();
		self::run_migrations();
		self::resend_catalog_once( self::resend_prices_on_shop_basis() );
		self::cleanup_retired_options();
		self::purge_autoloaded_profiling_cache();
		self::reencrypt_legacy_secrets();
		self::migrate_wp_cron_to_action_scheduler();
		self::schedule_recurring_action_scheduler_jobs();
		self::clear_action_scheduler_verification();
		// This site's entry in the network index (CON-467), so a site
		// configured before the index existed appears in it after the update.
		NetworkAccounts::refresh();
		// The next request's `init` flushes the rewrite rules, so an account
		// endpoint a release adds (My Account → Stock alerts, CON-360) has
		// its rule (the RSS feed's existing flush, rss.class.php).
		update_option( 'smaily_connect_flush_rewrite_rules', true );
		self::stamp_plugin_version();
	}

	/**
	 * One-time migration of stored secrets from the legacy CBC blob format to
	 * the v2 GCM format (FABLE_AUDIT §4#2: the legacy format used a static IV
	 * taken from AUTH_KEY and persisted it in the blob, leaking an AUTH_KEY
	 * prefix into every DB dump).
	 *
	 * Idempotent: already-migrated blobs are skipped by the `smy2:` prefix
	 * check, and a blob that no longer decrypts (e.g. the WP salts were
	 * rotated since it was written) is left untouched — it is equally
	 * unreadable in either format, and overwriting it would destroy the
	 * evidence the merchant needs to know to re-enter the credential.
	 *
	 * Covers every location that persists a Cypher blob: the legacy default
	 * Smaily credentials array, the per-account Phase-2 credential arrays,
	 * and the rec-engine API key (a raw string option, autoload=false).
	 */
	private static function reencrypt_legacy_secrets(): void {
		if ( ! class_exists( \Smaily_Connect\Includes\Cypher::class ) ) {
			require_once SMAILY_CONNECT_PLUGIN_PATH . 'includes/smaily-cypher.class.php';
		}

		// Array-shaped credential options: the legacy default + per-account.
		foreach ( Settings\Credentials::option_keys() as $key ) {
			$value = get_option( $key );
			if ( ! is_array( $value ) || ! isset( $value['password'] ) ) {
				continue;
			}
			$migrated = self::reencrypted_blob( (string) $value['password'] );
			if ( $migrated !== null ) {
				$value['password'] = $migrated;
				update_option( $key, $value );
			}
		}

		// Raw-string rec-engine API key (keep autoload=false).
		$migrated = self::reencrypted_blob( (string) get_option( Settings\RecEngineSettings::OPTION_API_KEY, '' ) );
		if ( $migrated !== null ) {
			update_option( Settings\RecEngineSettings::OPTION_API_KEY, $migrated, false );
		}
	}

	/**
	 * Re-encrypt a single stored blob, or null when no write is needed
	 * (empty, already v2, or undecryptable — see reencrypt_legacy_secrets).
	 */
	private static function reencrypted_blob( string $blob ): ?string {
		if ( $blob === '' || \Smaily_Connect\Includes\Cypher::is_v2( $blob ) ) {
			return null;
		}
		$plain = \Smaily_Connect\Includes\Cypher::decrypt( $blob );
		if ( $plain === '' ) {
			return null;
		}

		return \Smaily_Connect\Includes\Cypher::encrypt( $plain );
	}

	/**
	 * One-time removal of option keys whose setting has been retired.
	 *
	 * The uninstall sweep already catches these by LIKE-prefix, but that only
	 * runs on delete — an upgraded store keeps the orphan row forever unless
	 * it is removed here. delete_option() is idempotent (a no-op when the key
	 * is absent, as on a fresh install that never saved the setting), so this
	 * is safe to run on every upgrade-detect.
	 *
	 * Retired keys:
	 *
	 *   - The per-domain rec-engine sync toggles (3.9). `sync_orders` /
	 *     `sync_customers` / `sync_products` / `track_cart_events` were
	 *     write-only UI toggles with no consumer — the ingest hook handlers
	 *     always gated on is_connected() alone. 3.9 made that the explicit
	 *     model (connect ⇒ sync all; the system decides) and dropped the
	 *     toggles. The browse-tracking key (smly_plus_rec_track_browsing) is
	 *     the surviving Step-4 preference and is NOT removed.
	 *   - "Force opt-in on automation triggers" (PRO-1716). Every reader is
	 *     gone — AutomationRouter now passes force_opt_in=false
	 *     unconditionally — so a store that once enabled it kept a truthy
	 *     option the merchant can no longer see or change (PRO-1897).
	 */
	private static function cleanup_retired_options(): void {
		$dead_keys = array(
			'smly_plus_rec_sync_orders',
			'smly_plus_rec_sync_customers',
			'smly_plus_rec_sync_products',
			'smly_plus_rec_track_cart_events',
			'smly_plus_contact_sync_automation_force_opt_in',
		);
		foreach ( $dead_keys as $key ) {
			delete_option( $key );
		}
	}

	/**
	 * Before PRO-2435 the ProfilingConsent stale cache was written as a
	 * no-expiry transient — an AUTOLOADED wp_options row per contact that
	 * nothing ever removed (`alloptions` grew with the customer base). Drop
	 * every stale-cache row on upgrade so an affected store recovers; the
	 * rows the fixed code writes are cheap to lose (they only serve a read
	 * error, and the durable opt-out registry is untouched).
	 */
	private static function purge_autoloaded_profiling_cache(): void {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-time prefix sweep on upgrade; per-row delete_transient() would need the full list first.
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_smly_profiling_stale_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_smly_profiling_stale_' ) . '%'
			)
		);
		wp_cache_delete( 'alloptions', 'options' );
	}

	/**
	 * CON-518: before it, a catalogue row carried the price as entered; now
	 * it carries the price the shop shows a guest. On a store whose two tax
	 * bases differ every row in the engine has a stale price, and nothing
	 * but a full send replaces it (the nightly manifest sends no prices) —
	 * so the update restarts the products import, once. Here, not in a
	 * migration (no schema changes) nor the hourly recurring-jobs check
	 * (it runs on `init`, in shopper requests): the upgrade runs once per
	 * version, behind UpgradeLock, after the migrations, on admin_init or an
	 * Action Scheduler queue run. A store that is not connected needs none:
	 * its connect starts the import. An import that did not start leaves the
	 * marker unset, so the next update tries again.
	 */
	public static function resend_prices_on_shop_basis(): bool {
		return self::resend_products_once( self::OPTION_PRICE_BASIS_CHECKED, ( new ShopPriceBasis() )->differs(), false );
	}

	/**
	 * CON-527: before it, a multilingual store sent every translation the
	 * original-language address (WPML), and a sale that started or ended
	 * on its own was never sent. The rows already in the engine stay wrong
	 * until the product changes, and the nightly manifest sends no names,
	 * links or prices — so the update restarts the products import once
	 * on every connected store (Erkki, 2026-12-17). The same shape as
	 * resend_prices_on_shop_basis(): a store that is not connected needs
	 * none, and an import that did not start leaves the marker unset.
	 *
	 * @param bool $restarted Whether an earlier step of this run already
	 *                        restarted the products import.
	 */
	public static function resend_catalog_once( bool $restarted = false ): bool {
		return self::resend_products_once( self::OPTION_CATALOG_RESENT, true, $restarted );
	}

	/**
	 * The one-time products-import restart both updates above share: on a
	 * connected store that $needed it, restart the import and set $marker;
	 * an import that did not start leaves $marker unset, so the next update
	 * tries again. When an earlier step of this run already $restarted it,
	 * a second start() would only reset that import — the one restart
	 * covers this step too, so only its marker is set.
	 *
	 * @return bool Whether the products import was restarted in this run,
	 *              by this step or an earlier one.
	 */
	private static function resend_products_once( string $marker, bool $needed, bool $restarted ): bool {
		if ( get_option( $marker, '' ) !== '' ) {
			return $restarted;
		}
		if ( $needed && ! $restarted && ( new Settings\RecEngineSettings() )->is_connected() ) {
			if ( ! Bootstrap::instance()->restart_rec_import( 'products' ) ) {
				return false;
			}
			$restarted = true;
		}
		update_option( $marker, '1', false );
		return $restarted;
	}

	/**
	 * Record the version this run completed for, so the admin_init
	 * upgrade-detect settles to a single get_option() no-op until the next
	 * version bump.
	 */
	private static function stamp_plugin_version(): void {
		if ( defined( 'SMAILY_CONNECT_VERSION' ) ) {
			update_option( self::OPTION_PLUGIN_VERSION, (string) SMAILY_CONNECT_VERSION, false );
		}
	}

	private static function set_default_options(): void {
		// Placeholder: future sub-commits populate this with defaults for the
		// new Settings keys (multilingual mode, notification preferences, etc.).
		// Kept as an explicit empty hook so the structure is visible to readers.
	}

	private static function run_migrations(): void {
		( new Migrator() )->migrate();
	}

	/**
	 * Three-pass legacy-cron migration (WPCronAuditor):
	 *   1. log what's currently scheduled,
	 *   2. wp_clear_scheduled_hook each known legacy hook,
	 *   3. paranoid re-audit; admin-error if anything survived.
	 *
	 * Legacy hooks: smaily_connect_cron_sync_subscribers,
	 * smaily_connect_cron_abandoned_carts_status,
	 * smaily_connect_cron_abandoned_carts_email.
	 */
	private static function migrate_wp_cron_to_action_scheduler(): void {
		$auditor = new WPCronAuditor();

		$before = $auditor->audit_before_clear();
		if ( ! empty( $before ) ) {
			\Smaily\Connect\Support\DebugLog::write(
				sprintf(
					'[smaily-connect] WP-Cron audit before clear: %s',
					wp_json_encode( $before )
				)
			);
		}

		$auditor->clear_legacy_crons();

		$survivors = $auditor->audit_after_clear();
		if ( ! empty( $survivors ) ) {
			\Smaily\Connect\Support\DebugLog::write(
				sprintf(
					'[smaily-connect] WP-Cron audit AFTER clear still shows %s — investigate (custom plugin re-scheduling?)',
					wp_json_encode( $survivors )
				)
			);
		}
	}

	/**
	 * Replace the legacy WP-Cron schedules with Action Scheduler recurring
	 * actions (Bootstrap registers the actual tick callbacks):
	 *
	 *   smly_plus_contact_sync   — daily,  bridges to smaily_connect_cron_sync_subscribers
	 *   smly_plus_abandoned_cart — 15 min, bridges to the two abandoned_cart_* legacy hooks
	 *
	 * smly_plus_flush_event_queue + smly_plus_retry_failed_events are
	 * scheduled by Bootstrap::register_action_scheduler_jobs on init; the
	 * activation hook only seeds the two cart/sync recurring rows because
	 * those need the daily / 15-min cadence rather than the queue's tight
	 * 60s flush loop.
	 */
	private static function schedule_recurring_action_scheduler_jobs(): void {
		if ( ! function_exists( 'as_has_scheduled_action' ) || ! function_exists( 'as_schedule_recurring_action' ) ) {
			return;
		}

		if ( ! as_has_scheduled_action( 'smly_plus_contact_sync', array(), EventQueue::AS_GROUP ) ) {
			as_schedule_recurring_action(
				time(),
				DAY_IN_SECONDS,
				'smly_plus_contact_sync',
				array(),
				EventQueue::AS_GROUP
			);
		}

		if ( ! as_has_scheduled_action( 'smly_plus_abandoned_cart', array(), EventQueue::AS_GROUP ) ) {
			as_schedule_recurring_action(
				time(),
				CartAbandonmentSweeper::SWEEP_INTERVAL_SECONDS,
				'smly_plus_abandoned_cart',
				array(),
				EventQueue::AS_GROUP
			);
		}
	}

	/**
	 * Drop the "recurring jobs verified" marker so the next `init` re-checks
	 * the whole recurring set instead of trusting an up-to-an-hour-old
	 * verification (PRO-2437). Activation is also the upgrade path, so a
	 * release that adds a recurring job arms it on the very next request.
	 */
	private static function clear_action_scheduler_verification(): void {
		delete_option( Bootstrap::OPTION_AS_JOBS_VERIFIED );
	}

	private function __construct() {
		// Static-only handler.
	}
}
