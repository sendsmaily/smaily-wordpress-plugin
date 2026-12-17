<?php
/**
 * Test-support helper — resets every wp_options row + table content the
 * plugin owns so each integration test starts from a known clean slate.
 *
 * @package Smaily\Connect\Tests\Integration
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Integration\Support;

defined( 'ABSPATH' ) || exit;

use Smaily\Connect\Settings\RecEngineSettings;

/**
 * Mirror of uninstall.php's cleanup but WITHOUT dropping the custom
 * tables (we only TRUNCATE) — the schema must stay so the next test
 * doesn't need to reactivate the plugin. Use this in setUp() of every
 * integration test to avoid cross-test state bleed.
 *
 * Why not piggyback on uninstall.php directly: that file DROPs tables
 * + invalidates the object cache, both of which are expensive and
 * destructive between test cases. EnvScrub is the lighter weight
 * sibling for test-isolation.
 */
final class EnvScrub {

	public static function reset(): void {
		global $wpdb;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared

		// wp_options — every smly_* row (smly_plus_* + smly_rec_*) and the
		// legacy keys this plugin owns. The single LIKE 'smly_%' sweep
		// covers both prefixes; uninstall.php uses the same pattern.
		// Except the schema version (PRO-3899): it describes the tables,
		// which this scrub keeps. Sweeping its row while the object cache
		// still held it let SchemaMigrationTest pass only on that stale
		// cached value; any runtime cache flush in between made it read 0.
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s AND option_name <> %s",
				$wpdb->esc_like( 'smly_' ) . '%',
				\Smaily\Connect\Constants::OPTION_SCHEMA_VERSION
			)
		);
		// CON-478: the newsletter-form welcome window (per address) and the
		// form welcomes' discount-code count (per posting address) are
		// transients (`_transient_smly_form_welcome_*`, `_transient_smly_form_codes_*`),
		// which the sweep above does not match; delete_transient() also drops
		// their cached values. So is the storefront's Smaily read pause per
		// account (CON-63, `_transient_smly_profiling_paused_*`), and so is a
		// built product RSS feed (CON-526, `_transient_smly_plus_rss_feed_*`).
		foreach ( array( \Smaily\Connect\Integrations\WooCommerce\HookHandler::FORM_WELCOME_COOLDOWN_PREFIX, \Smaily\Connect\Integrations\WooCommerce\HookHandler::FORM_WELCOME_CODES_PREFIX, \Smaily\Connect\Privacy\ProfilingConsent::READ_PAUSE_PREFIX, \Smaily_Connect\Integrations\WooCommerce\Rss::FEED_CACHE_PREFIX ) as $prefix ) {
			$form_transients = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
					$wpdb->esc_like( '_transient_' . $prefix ) . '%'
				)
			);
			foreach ( (array) $form_transients as $name ) {
				delete_transient( substr( (string) $name, strlen( '_transient_' ) ) );
			}
		}
		// CON-273: the admin's kept store totals are a transient too.
		delete_transient( \Smaily\Connect\Wizard\EnvDetector::STORE_TOTALS_TRANSIENT );
		$legacy_options = array(
			'smaily_connect_api_credentials',
			'smaily_connect_subscriber_sync_enabled',
			'smaily_connect_subscriber_sync_fields',
			'smaily_connect_checkout_subscription_enabled',
			'smaily_connect_wp_subscription_enabled',
			'smaily_connect_abandoned_cart_cutoff',
			'smaily_connect_abandoned_cart_status',
			'smaily_connect_abandoned_cart_fields',
		);
		foreach ( $legacy_options as $opt ) {
			delete_option( $opt );
		}

		// Custom tables — TRUNCATE only (keep schema).
		$tables = array(
			'smly_plus_event_queue',
			'smly_plus_backfill_job',
			'smly_plus_automation_mapping',
			'smly_plus_cart_session',
			'smly_plus_opt_out',
			'smly_plus_stock_alert_guest',
			'smly_rec_event_queue',
			'smly_rec_stock_alert',
		);
		foreach ( $tables as $suffix ) {
			$table = $wpdb->prefix . $suffix;
			// Defensive: integration suite may run before activation
			// completed the migrator; TRUNCATE on a missing table is
			// fatal, so skip when absent.
			$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
			if ( $exists === $table ) {
				$wpdb->query( "TRUNCATE TABLE {$table}" );
			}
		}
		// phpcs:enable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared

		// Invalidate alloptions so the in-process get_option() reflects
		// the deletes immediately rather than serving the warm cache.
		// LIKE-prefix DELETEs go straight to MariaDB and bypass the
		// per-option cache delete that delete_option() normally fires,
		// so we also have to flush the per-key entries — otherwise
		// autoload=false options (smly_rec_api_key et al.) keep
		// serving their pre-scrub values across tests.
		wp_cache_delete( 'alloptions', 'options' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$leftover_keys = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
				$wpdb->esc_like( 'smly_' ) . '%'
			)
		);
		// phpcs:enable
		// $leftover_keys is what survived the DELETE — usually empty;
		// we also drop the known set we just scrubbed.
		$keys_to_flush = array_merge( $leftover_keys, array(
			RecEngineSettings::OPTION_CONNECTED,
			RecEngineSettings::OPTION_API_KEY,
			RecEngineSettings::OPTION_BASE_URL,
			RecEngineSettings::OPTION_ENGINE_VERSION,
			RecEngineSettings::OPTION_TENANT_ID,
			RecEngineSettings::OPTION_TENANT_NAME,
			RecEngineSettings::OPTION_ENDPOINTS,
			RecEngineSettings::OPTION_CONFIG,
			RecEngineSettings::OPTION_ISSUED_AT,
			RecEngineSettings::OPTION_REFUSED_AT,
			// CON-323: Disconnect keeps it, so only the scrub clears it.
			RecEngineSettings::OPTION_CONNECTION_PREFIX,
			// autoload=false and asserted on through the send paths (CON-173).
			\Smaily\Connect\Settings\EmailDesignWorkflows::OPTION,
			// One-time-stamp options (autoload=false → per-key cache) the
			// LIKE-sweep deletes from the DB but not from the object cache;
			// stale cached values would make re-runnable one-time migrations
			// (e.g. the PRO-1195 legacy cart drain) silently no-op in tests.
			\Smaily\Connect\Migration\LegacyCartDrain::DRAINED_OPTION,
			// Same class of bug, worse symptom (PRO-1943): with the version
			// stamp still cached, update_option() to a NEW value finds the row
			// gone (0 rows affected), writes nothing and leaves the cache — so
			// Bootstrap::maybe_run_upgrade() cannot be re-armed mid-suite and
			// upgrade-detect tests pass or fail by suite order.
			\Smaily\Connect\Activation::OPTION_PLUGIN_VERSION,
			// Same class again (PRO-1893): the notice options are autoload=false
			// and are written by update_option(). With the row LIKE-swept but the
			// value still cached, the next update_option() compares against the
			// stale cache, UPDATEs a row that no longer exists, affects 0 rows —
			// and leaves the cache untouched. A later test then reads another
			// test's notices. delete_option() does not rescue it either: it
			// returns early when the row is already gone.
			\Smaily\Connect\Notifications\NotificationManager::OPTION_NOTICES,
			\Smaily\Connect\Notifications\NotificationManager::OPTION_DOWN_SINCE,
			\Smaily\Connect\Notifications\NotificationManager::OPTION_SMAILY_DOWN_SINCE,
			\Smaily\Connect\Notifications\NotificationManager::OPTION_DISMISSED,
			// Same class again (PRO-2437): the "recurring AS jobs verified"
			// marker is autoload=false, so a cached value would make the init
			// registration skip its checks in a test that just swept it.
			\Smaily\Connect\Bootstrap::OPTION_AS_JOBS_VERIFIED,
			// Same class again (PRO-2434): the upgrade runner's lock is
			// autoload=false, so a cached value would let a swept lock still
			// block the next test's upgrade run.
			\Smaily\Connect\Support\UpgradeLock::OPTION,
			// Same class again (PRO-3189): the durable profiling opt-out
			// registry (ProfilingConsent::OPTION_OPTOUTS, private) is
			// autoload=false and asserted on by ProfilingConsentAccountTest.
			'smly_profiling_optouts',
			// Same class again (PRO-3988): the contact import's refused-contact
			// list is autoload=false and asserted on by ContactBackfillAudienceTest.
			\Smaily\Connect\Smaily\BackfillJob::OPTION_REFUSED,
			// CON-305: its twin, the contacts the import could not read.
			\Smaily\Connect\Smaily\BackfillJob::OPTION_UNREADABLE,
			// CON-521: the run's counts its Event Log summary is written from.
			\Smaily\Connect\Smaily\BackfillJob::OPTION_RUN,
			// Same class again (CON-247): the import sequence a connection
			// starts and its one-time after-update marker are autoload=false
			// and asserted on by RecEngineImportsOnConnectTest; a cached
			// sequence would also let one test's ticks start another's imports.
			\Smaily\Connect\Smaily\RecEngine\Backfill\ImportsOnConnect::OPTION,
			\Smaily\Connect\Smaily\RecEngine\Backfill\ImportsOnConnect::OPTION_UPDATE_CHECKED,
			// CON-282: the one-time re-run marker, asserted on by
			// RecEngineSchemaGateTest.
			\Smaily\Connect\Smaily\RecEngine\Backfill\ImportsOnConnect::OPTION_RERUN_CHECKED,
			// CON-292: the catalog import a connect could not start.
			\Smaily\Connect\Smaily\RecEngine\Backfill\ImportsOnConnect::OPTION_START_DUE,
			// CON-282: the deferred migrations, asserted on by
			// RetiredTablesMigrationTest.
			\Smaily\Connect\DB\Migrator::OPTION_DEFERRED,
			'smly_rec_import_sequence_lock',
			// Same class again (CON-248): the history import's progress state is
			// autoload=false and asserted on by RecEngineHistoryProgressTest.
			\Smaily\Connect\Smaily\RecEngine\Backfill\HistoryProgress::OPTION,
			// Same class again (CON-259): the orders-import index's state is
			// autoload=false and asserted on by LegacyOrderDateIndexTest.
			\Smaily\Connect\DB\LegacyOrderDateIndex::OPTION,
			// Same class again (CON-290): each connection's last answer is
			// autoload=false and read into the installation report that
			// InstallationReportTest asserts on.
			\Smaily\Connect\Report\ConnectionHealth::OPTION,
			// Same class again (CON-431): the privacy requests' window and
			// 429 hold are autoload=false and asserted on by
			// RecEnginePrivacyRequestsTest; a cached window would hold back
			// the next test's requests.
			\Smaily\Connect\Smaily\RecEngine\PrivacyRequests::OPTION_PACE,
			// Same class again (CON-471): the unsubscribe sync-back's cursors
			// are autoload=false and asserted on by
			// AccountPerLanguageConsentReadTest.
			\Smaily\Connect\Smaily\ContactReconciler::OPTION_CURSOR,
			\Smaily\Connect\Smaily\ContactReconciler::OPTION_ACCOUNT_CURSORS,
			// Same class again (CON-520): the addresses remembered as
			// unsubscribed or deleted in Smaily were autoload=false options;
			// since CON-523 they are the table above, and the options stay
			// here for SmailyOptOutTableTest, which seeds them in the 3.31.0
			// shape and moves them.
			\Smaily\Connect\Smaily\OptOutMemory::OPTION,
			\Smaily\Connect\Smaily\OptOutMemory::OPTION_SUPPRESSED,
			// Same class again (CON-478): the forms' workflow step and its
			// notice are autoload=false and asserted on by
			// FormWorkflowAdoptionTest.
			\Smaily\Connect\Migration\FormWorkflowAdoption::OPTION_DONE,
			\Smaily\Connect\Migration\FormWorkflowAdoption::OPTION_NOTICE,
			\Smaily\Connect\Migration\FormWorkflowAdoption::OPTION_ATTEMPTS,
			// Same class again (CON-518): the one-time products import
			// marker is autoload=false and asserted on by
			// RecEngineCatalogPriceBasisTest.
			\Smaily\Connect\Activation::OPTION_PRICE_BASIS_CHECKED,
			// Same again (CON-527): the one-time full catalogue resend.
			\Smaily\Connect\Activation::OPTION_CATALOG_RESENT,
			// Same again (CON-515): the back-in-stock hand-over's marker and
			// its lock, asserted on by StockAlertHandOverTest.
			\Smaily\Connect\Smaily\RecEngine\StockAlertHandOver::OPTION,
			\Smaily\Connect\Smaily\RecEngine\StockAlertHandOver::LOCK,
		) );
		foreach ( $keys_to_flush as $key ) {
			wp_cache_delete( (string) $key, 'options' );
			wp_cache_delete( (string) $key, 'notoptions' );
		}

		// The Smaily account answer is kept for the request; the scrub has
		// just deleted the credentials it was read from.
		\Smaily\Connect\Notifications\NotificationManager::forget_smaily_account();

		// OptOutMemory remembers for the request that migration 016 left no
		// options (CON-523); the scrub has just deleted the deferred list
		// that answer reads, and a test may seed the options again.
		\Smaily\Connect\Smaily\OptOutMemory::forget_options_check();
	}

	private function __construct() {
		// Static-only helper.
	}
}
