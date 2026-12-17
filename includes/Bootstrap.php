<?php
/**
 * Plugin bootstrap — wires WordPress lifecycle hooks for the namespaced
 * Smaily\Connect\* code that runs alongside the legacy Smaily_Connect\* tree.
 *
 * @package Smaily\Connect
 */

declare(strict_types=1);

namespace Smaily\Connect;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- internal config exceptions are surfaced to admins / logged, never echoed to a browser.

use Smaily\Connect\Integrations\WooCommerce\AutomationDiscount;
use Smaily\Connect\Integrations\WooCommerce\CartHookHandler;
use Smaily\Connect\Integrations\WooCommerce\CatalogHookHandler;
use Smaily\Connect\Integrations\WooCommerce\CustomerHookHandler;
use Smaily\Connect\Integrations\WooCommerce\GuestVisitorToken;
use Smaily\Connect\Integrations\WooCommerce\HookHandler as WooHookHandler;
use Smaily\Connect\Integrations\WooCommerce\IdentityHookHandler;
use Smaily\Connect\Integrations\WooCommerce\LandingCapture;
use Smaily\Connect\Integrations\WooCommerce\MembershipsHookHandler;
use Smaily\Connect\Integrations\WooCommerce\TaxSettingsHookHandler;
use Smaily\Connect\Integrations\WooCommerce\OrderHookHandler;
use Smaily\Connect\Integrations\WooCommerce\StockAlertAccount;
use Smaily\Connect\Integrations\WooCommerce\StockAlertButton;
use Smaily\Connect\Integrations\WooCommerce\StorefrontBeacon;
use Smaily\Connect\Integrations\WooCommerce\StorefrontRecommendations;
use Smaily\Connect\Integrations\WooCommerce\TransactionalEmailHookHandler;
use Smaily\Connect\DB\LegacyOrderDateIndex;
use Smaily\Connect\DB\Migrator;
use Smaily\Connect\DB\QueueJanitor;
use Smaily\Connect\Migration\FormWorkflowAdoption;
use Smaily\Connect\Notifications\NotificationManager;
use Smaily\Connect\Privacy\GdprHandler;
use Smaily\Connect\Privacy\ProfilingConsent;
use Smaily\Connect\Privacy\ProfilingConsentAccount;
use Smaily\Connect\Integrations\WooCommerce\Hooks as WooHooks;
use Smaily\Connect\Integrations\WooCommerce\LegacyHookBridge;
use Smaily\Connect\Multilingual\DetectorFactory;
use Smaily\Connect\Multilingual\DetectorInterface;
use Smaily\Connect\Multilingual\Router as MultilingualRouter;
use Smaily\Connect\Report\ConnectionHealth;
use Smaily\Connect\Report\InstallationReport;
use Smaily\Connect\REST\EndpointRegistry;
use Smaily\Connect\Settings\Credentials;
use Smaily\Connect\Settings\RecEngineSettings;
use Smaily\Connect\Settings\SetupState;
use Smaily\Connect\Support\UpgradeLock;
use Smaily\Connect\Smaily\AutomationRouter;
use Smaily\Connect\Smaily\CartAbandonmentSweeper;
use Smaily\Connect\Smaily\CartFlusher;
use Smaily\Connect\Smaily\CartPayloadBuilder;
use Smaily\Connect\Smaily\CartSessionStore;
use Smaily\Connect\Smaily\BackfillJob;
use Smaily\Connect\Smaily\BackfillJobInterface;
use Smaily\Connect\Smaily\ContactAccount;
use Smaily\Connect\Smaily\ContactReconciler;
use Smaily\Connect\Smaily\ContactSyncMode;
use Smaily\Connect\Smaily\OptOutMemory;
use Smaily\Connect\Smaily\RecEngine\Backfill\CatalogBackfillJob;
use Smaily\Connect\Smaily\RecEngine\Backfill\CatalogImportOnConnect;
use Smaily\Connect\Smaily\RecEngine\Backfill\CustomerBackfillJob;
use Smaily\Connect\Smaily\RecEngine\Backfill\AbstractBackfillJob;
use Smaily\Connect\Smaily\RecEngine\Backfill\HistoryProgress;
use Smaily\Connect\Smaily\RecEngine\Backfill\ImportPace;
use Smaily\Connect\Smaily\RecEngine\Backfill\ImportsOnConnect;
use Smaily\Connect\Smaily\RecEngine\Backfill\OrderBackfillJob;
use Smaily\Connect\Smaily\Client;
use Smaily\Connect\Smaily\EventQueue;
use Smaily\Connect\Smaily\NetworkAccounts;
use Smaily\Connect\Smaily\Flusher;
use Smaily\Connect\Smaily\PaymentReminderCheck;
use Smaily\Connect\Smaily\RecEngine\CatalogPayloadBuilder;
use Smaily\Connect\Smaily\RecEngine\CatalogManifest;
use Smaily\Connect\Smaily\RecEngine\CatalogRemoveFlusher;
use Smaily\Connect\Smaily\RecEngine\Client as RecEngineClient;
use Smaily\Connect\Smaily\RecEngine\CustomerFlusher;
use Smaily\Connect\Smaily\RecEngine\CustomerPayloadBuilder;
use Smaily\Connect\Smaily\RecEngine\CustomerScope;
use Smaily\Connect\Smaily\RecEngine\HistoryConfig;
use Smaily\Connect\Smaily\RecEngine\IngestFlusher;
use Smaily\Connect\Smaily\RecEngine\IngestQueue;
use Smaily\Connect\Smaily\RecEngine\LoginMerge;
use Smaily\Connect\Smaily\RecEngine\MemberPriceGroups;
use Smaily\Connect\Smaily\RecEngine\OrderFlusher;
use Smaily\Connect\Smaily\RecEngine\OrderPayloadBuilder;
use Smaily\Connect\Smaily\RecEngine\PrivacyRequests;
use Smaily\Connect\Smaily\RecEngine\StockAlertFlusher;
use Smaily\Connect\Smaily\RecEngine\StockAlertHandOver;
use Smaily\Connect\Smaily\RecEngine\StockAlertRequests;
use Smaily\Connect\Smaily\RecEngine\StockAlerts;
use Smaily\Connect\Smaily\StockAlertEmail;
use Smaily\Connect\Smaily\TransactionalFlusher;
use Smaily\Connect\Smaily\TransactionalGate;
use Smaily\Connect\Smaily\TransactionalPayloadBuilder;
use Smaily\Connect\Smaily\UnsubscribeCarryOver;
use Smaily\Connect\Smaily\TransactionalResend;
use Smaily\Connect\Smaily\TransactionalStatus;
use Smaily\Connect\Smaily\TransactionalSuppression;
use Smaily\Connect\Smaily\WorkflowResolverInterface;
use Smaily\Connect\Wizard\EnvDetector;

/**
 * Singleton entry point invoked from smaily-connect.php.
 *
 * Phase 1 responsibilities, in three tiers:
 *
 *   1. Lifecycle wiring (boot()): activation / deactivation callbacks,
 *      WooCommerce HPOS compatibility declaration, text-domain loading.
 *
 *   2. Object graph (lazy-getter cluster below): the namespaced code path
 *      forms a small dependency graph — EventQueue, WorkflowResolver,
 *      Smaily\Client (per account key), AutomationRouter, Credentials.
 *      Bootstrap is the composition root that wires them together and
 *      caches the instances per request. This is deliberately a hand-rolled
 *      lazy-getter pattern rather than a DI container: the graph is tiny,
 *      every dependency is unambiguous, and a container would add a layer
 *      of indirection that future readers would have to learn to navigate.
 *
 *   3. Hook registration for the rest of the namespaced code (REST
 *      controllers, WC hooks, AS job handlers). Those land as later
 *      sub-PRs add the corresponding classes.
 *
 * Tests can override any individual dependency through the set_*() seam
 * methods (used by sub-PR 5.B's HookHandler tests to inject fake event
 * queues etc.) without breaking the per-request caching for production.
 */
final class Bootstrap {

	/**
	 * Timestamp marker (autoload=false): the Unix time at which the recurring
	 * Action Scheduler jobs were last all verified present. Activation,
	 * upgrade and deactivation delete it (PRO-2437).
	 */
	public const OPTION_AS_JOBS_VERIFIED = 'smly_plus_as_jobs_verified';

	/**
	 * How long a verification is trusted. An hour is long enough that the
	 * twelve existence queries stop being a per-request cost, and short
	 * enough that a job lost outside the plugin's own lifecycle comes back
	 * on its own.
	 */
	public const AS_JOBS_VERIFIED_TTL = 3600;

	private static ?self $instance = null;

	private bool $booted = false;

	private ?EventQueue $event_queue              = null;
	private ?WorkflowResolverInterface $resolver  = null;
	private ?Credentials $credentials             = null;
	private ?AutomationRouter $automation_router  = null;
	private ?Flusher $flusher                     = null;
	private ?CartSessionStore $cart_store         = null;
	private ?CartFlusher $cart_flusher            = null;
	private ?CartAbandonmentSweeper $cart_sweeper = null;

	private ?IngestQueue $ingest_queue                    = null;
	private ?CatalogPayloadBuilder $catalog_builder       = null;
	private ?RecEngineSettings $rec_settings              = null;
	private ?IngestFlusher $ingest_flusher                = null;
	private ?CatalogRemoveFlusher $catalog_remove_flusher = null;
	private ?CustomerPayloadBuilder $customer_builder     = null;
	private ?MemberPriceGroups $member_price_groups       = null;
	private ?CustomerFlusher $customer_flusher            = null;
	private ?OrderPayloadBuilder $order_builder           = null;
	private ?OrderFlusher $order_flusher                  = null;

	private ?TransactionalGate $transactional_gate               = null;
	private ?TransactionalSuppression $transactional_suppression = null;
	private ?TransactionalFlusher $transactional_flusher         = null;
	private ?TransactionalResend $transactional_resend           = null;

	private ?InstallationReport $installation_report = null;

	/** @var array<string, Client> */
	private array $smaily_clients = array();

	/** @var array<int, StockAlerts> One per site (blog id). */
	private array $stock_alerts = array();

	public static function instance(): self {
		if ( self::$instance === null ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Wires all WordPress hooks. Safe to call multiple times — only the first
	 * call has effect.
	 */
	public function boot(): void {
		if ( $this->booted ) {
			return;
		}
		$this->booted = true;

		$plugin_file = defined( 'SMAILY_CONNECT_PLUGIN_FILE' )
			? SMAILY_CONNECT_PLUGIN_FILE
			: __FILE__;

		register_activation_hook( $plugin_file, array( Activation::class, 'run' ) );
		register_deactivation_hook( $plugin_file, array( Deactivation::class, 'run' ) );

		// P1 #2: register_activation_hook only fires on an explicit activate.
		// Common upgrade paths (`wp plugin update`, `wp plugin install
		// --force` on an active plugin, auto-update) replace files WITHOUT
		// re-firing it, so the new tables would never be created. A cheap
		// admin_init version-check runs the (idempotent) migrations whenever
		// the stored version trails the code — the upgrade-detect the
		// activation hook can't provide.
		add_action( 'admin_init', array( $this, 'maybe_run_upgrade' ) );
		// CON-282: a background auto-update reaches no admin_init until
		// someone opens wp-admin, while Action Scheduler already runs the new
		// code. Every queue run upgrades first (WP-Cron, the async runner,
		// WP-CLI) — a background request, never a shopper's page.
		add_action( 'action_scheduler_before_process_queue', array( $this, 'maybe_run_upgrade_in_background' ) );

		add_action( 'before_woocommerce_init', array( $this, 'declare_woocommerce_compatibility' ) );
		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
		add_action( 'init', array( $this, 'register_woocommerce_hooks' ) );
		add_action( 'init', array( $this, 'register_action_scheduler_jobs' ) );

		// AS callbacks live at request-level priority so they're available
		// when Action Scheduler's runner cycle fires.
		add_action( EventQueue::FLUSH_HOOK, array( $this, 'on_flush_event_queue' ) );
		add_action( 'smly_plus_retry_failed_events', array( $this, 'on_flush_event_queue' ) );

		// CON-520, pre-3.31.0 audit L3: a deleted or re-addressed customer's
		// Smaily opt-out stays held back under its address.
		add_action( 'delete_user', array( OptOutMemory::class, 'on_user_deleted' ), 10, 1 );
		add_action( 'wpmu_delete_user', array( OptOutMemory::class, 'on_user_deleted' ), 10, 1 );
		add_action( 'profile_update', array( OptOutMemory::class, 'on_profile_update' ), 10, 2 );

		// Rec-engine ingest flush (catalog/customers/orders). IngestQueue
		// enqueues a one-off flush per change; the recurring schedule below
		// re-ticks for row-level retries (next_retry_at).
		add_action( IngestQueue::FLUSH_HOOK, array( $this, 'on_flush_ingest_queue' ) );
		// §3b product-level removals (catalog.remove) drain on their own hook —
		// a different endpoint + response shape than the catalog D6 batch
		// (PRO-1230).
		add_action( CatalogRemoveFlusher::FLUSH_HOOK, array( $this, 'on_flush_catalog_remove_queue' ) );
		// The nightly §3c catalog manifest (PRO-3859).
		add_action( CatalogManifest::HOOK, array( $this, 'on_catalog_manifest' ) );
		// Customers drain on their own hook — the shared queue routes catalog.*
		// and customer.* rows to separate flushers (3.3.3).
		add_action( CustomerFlusher::FLUSH_HOOK, array( $this, 'on_flush_customer_queue' ) );
		// Orders drain on their own hook too (3.3-orders.3).
		add_action( OrderFlusher::FLUSH_HOOK, array( $this, 'on_flush_order_queue' ) );
		// The engine's privacy requests (§9 deletion, §10 opt-out), paced to
		// its limit of 10 a minute (CON-431).
		add_action( PrivacyRequests::FLUSH_HOOK, array( $this, 'on_flush_privacy_requests' ) );
		// Shoppers' back-in-stock requests and cancels (§6c, CON-360).
		add_action( StockAlertFlusher::FLUSH_HOOK, array( $this, 'on_flush_stock_alert_queue' ) );
		// A restocked product's own back-in-stock emails, queued in a job (CON-515).
		add_action( StockAlertEmail::RESTOCK_HOOK, array( $this, 'on_stock_alert_restock' ), 10, 1 );
		// The store's own requests go to Campaign Intelligence once it is connected (CON-515).
		add_action( StockAlertHandOver::HOOK, array( $this, 'on_stock_alert_hand_over' ) );

		// smly_plus_contact_sync is the surviving legacy-bridge tick name
		// (the callback no longer bridges to legacy hooks — F3-48.3).
		// smly_plus_abandoned_cart keeps its NAME (existing recurring AS rows
		// on upgraded stores stay valid) but now drives the namespaced
		// abandonment sweeper — the legacy status/email double pass is
		// retired (PRO-1195). The cart flusher drains on its own hook below.
		add_action( 'smly_plus_contact_sync', array( $this, 'on_contact_sync_tick' ) );
		// The unsubscribe sync-back from Smaily, every 15 minutes (CON-511).
		add_action( ContactReconciler::HOOK, array( $this, 'on_contact_reconcile' ) );
		add_action( 'smly_plus_abandoned_cart', array( $this, 'on_abandoned_cart_tick' ) );
		add_action( CartFlusher::FLUSH_HOOK, array( $this, 'on_flush_cart_queue' ) );

		// Transactional-email queue-retry (PRO-1504 Stage 2) — drains rows a
		// synchronous send_now() attempt left `pending` on its own AS action.
		add_action( TransactionalFlusher::FLUSH_HOOK, array( $this, 'on_flush_transactional_queue' ) );
		// The payment reminder's wait (CON-328): queues the reminder when it
		// ends, only for an order that still waits for payment.
		add_action( PaymentReminderCheck::HOOK, array( $this, 'on_payment_reminder_check' ), 10, 1 );

		// REST endpoints + the AS callback that drives the backfill loop.
		add_action( 'rest_api_init', array( $this, 'register_rest_endpoints' ) );
		add_action( BackfillJobInterface::TICK_HOOK, array( $this, 'on_backfill_tick' ), 10, 1 );
		// The imports a connection starts one after another (CON-247): the
		// check finds a part that stalled, and runs the one-time start after
		// an update.
		add_action( ImportsOnConnect::HOOK, array( $this, 'on_import_sequence_check' ) );
		// The §25 history progress report (CON-248): its own action, so a
		// slow or failed report never holds up an import batch.
		add_action( HistoryProgress::HOOK, array( $this, 'on_history_progress' ) );
		// The orders-import index on a legacy posts table (CON-259): added in
		// this background action, never in the update or an admin request.
		add_action( LegacyOrderDateIndex::HOOK, array( $this, 'on_order_date_index' ) );
		// The newsletter forms' workflow handed to the welcome (CON-478): a
		// one-time background step after the update.
		add_action( FormWorkflowAdoption::HOOK, array( $this, 'on_form_workflow_adoption' ) );
		// A login's §4 + §7 calls (CON-268): queued by the login, sent here.
		add_action( LoginMerge::HOOK, array( $this, 'on_login_merge' ), 10, 5 );
		// The installation report to Smaily's subscription service (CON-290):
		// a snapshot after a settings save and once a day, sent here; the
		// last answer of each connection, which the report carries, is
		// recorded from the two HTTP clients.
		add_action( InstallationReport::HOOK, array( $this, 'on_installation_report' ), 10, 2 );
		( new ConnectionHealth() )->register();

		// The network index of Smaily accounts and contact sync modes
		// (CON-467): kept current when this site's account or mode changes.
		if ( is_multisite() ) {
			NetworkAccounts::register();
		}

		// The admin's kept store totals (CON-273): a change of the contact
		// sync or the engine config deletes them, so the next page counts.
		EnvDetector::register();

		// Storefront browse-beacon enqueue (3.4.3). wp_enqueue_scripts is a
		// front-end-only hook; StorefrontBeacon::enqueue() self-gates on
		// connected + browse-tracking + WooCommerce active — and when browse
		// tracking is off, loads the attribution-only writer instead so a
		// campaign landing is still captured behind a full-page cache
		// (PRO-1767).
		( new StorefrontBeacon( new RecEngineSettings() ) )->register();

		// Server-side recommendation-attribution capture (Layer 1). On
		// template_redirect it reads the `smaily_rec`/`smaily_vt`/`smaily_ctx`
		// (or guarded `utm_content`) the email rec link carries and writes the
		// first-party cookies the checkout stamps onto the order — ungated by the
		// beacon's browse-toggle/consent/ad-block path, so attribution works even
		// when the JS beacon never runs. Self-gates on the engine connection.
		( new LandingCapture( new RecEngineSettings() ) )->register();

		// "Notify me when it's back" (§6c, CON-360): the product page's
		// container and the texts' settings, and the My Account list. Both
		// self-gate on the merchant's switch per request.
		$this->stock_alert_button()->register();
		( new StockAlertAccount( $this->stock_alerts(), new StockAlertRequests() ) )->register();

		// GDPR rights for rec-engine personal data (3.8) — registers a WP
		// Privacy API exporter (Art 15) + eraser (Art 17) so WordPress's own
		// Tools → Export / Erase Personal Data covers the rec data + markers.
		$gdpr_bootstrap = $this;
		( new GdprHandler(
			$this->rec_engine_settings(),
			static function () use ( $gdpr_bootstrap ): RecEngineClient {
				return $gdpr_bootstrap->rec_client();
			},
			$this->cart_session_store(),
			$this->event_queue(),
			$this->ingest_queue(),
			$this->privacy_requests()
		) )->register();

		// Proactive health notifications (3.10.2) — a recurring health-check sets
		// admin notices for "too many failures" / "engine unreachable >1h", so a
		// pilot operator learns something broke without watching the Event Log.
		$notify_bootstrap = $this;
		( new NotificationManager(
			$this->rec_engine_settings(),
			static function () use ( $notify_bootstrap ): RecEngineClient {
				return $notify_bootstrap->rec_client();
			},
			static function () use ( $notify_bootstrap ): ?Client {
				// Only probe Smaily once the email wizard is finished — an
				// un-set-up store isn't "down", just unconfigured.
				if ( ! SetupState::completed() ) {
					return null;
				}
				return $notify_bootstrap->smaily_client();
			}
		) )->register();

		// Shopper-facing profiling-consent opt-out ((a).2) — a My Account privacy
		// toggle. The opt-out the opt-out model legally requires (DECISIONS F3-31).
		( new ProfilingConsentAccount( $this->profiling_consent(), $this->rec_engine_settings() ) )->register();

		// Queue janitor (FABLE_AUDIT F6) — daily retention prune of terminal
		// sent/failed rows in both durable queues, so the tables stay bounded
		// in production. Scheduled in register_action_scheduler_jobs().
		( new QueueJanitor() )->register_hooks();

		// Admin UI (wizard + settings React mount). The two helpers in
		// admin/wizard.php are intentionally loaded only on admin requests
		// — there's no point pulling them in on REST or front-end loads.
		if ( is_admin() ) {
			require_once SMAILY_CONNECT_PLUGIN_PATH . 'admin/wizard.php';
			add_action( 'admin_menu', 'smaily_connect_register_admin_pages' );
			add_action( 'admin_enqueue_scripts', 'smaily_connect_enqueue_admin_bundle' );

			// The legacy "Smaily" top-level menu no longer needs hiding: the
			// legacy admin that registered it was removed (F3-45). The new
			// "Smaily Connect" menu (Setup wizard + Settings) is the only one.
		}
	}

	/**
	 * Register the namespaced /wp-json/smaily-connect/v1/* routes.
	 *
	 * Array-loop registration per Erkki's 2.H.3 spec: every endpoint
	 * sits in one place so a new route can't accidentally skip the
	 * registration line (sub-PR 2.H caught BackfillEndpoint dropping
	 * out of this list earlier because its constructor threw on
	 * unconfigured credentials — fixed now by making the BackfillJob
	 * dependency lazy via a factory). Phase 3 adds rec-engine routes
	 * by appending to this array, never by adding a parallel
	 * ->register() call.
	 */
	public function register_rest_endpoints(): void {
		foreach ( EndpointRegistry::endpoints( $this ) as $endpoint ) {
			$endpoint->register();
		}
	}

	/**
	 * AS callback for BackfillJobInterface::TICK_HOOK. The contact import
	 * processes one batch (≤100 users by default per BackfillJob); a Campaign
	 * Intelligence import makes one run — batch after batch at ImportPace's
	 * pace for up to its budget (CON-236). Either reschedules another tick if
	 * the job hasn't reached its terminal state: 30 s out, or after the wait
	 * an engine 429 asked for.
	 *
	 * @param string $job_type "contacts", "products", "customers" or "orders".
	 */
	public function on_backfill_tick( string $job_type = 'contacts' ): void {
		$job = $this->make_backfill_job( $job_type );
		if ( $job === null ) {
			\Smaily\Connect\Support\DebugLog::write( sprintf( '[smaily-connect backfill.tick] no job for job_type=%s (unconfigured or unknown)', $job_type ) );
			return;
		}

		if ( $job instanceof AbstractBackfillJob ) {
			if ( Migrator::schema_ready() ) {
				$result   = $job->process_run();
				$next_run = $result['next_run_in'];
			} elseif ( Migrator::schema_failed() ) {
				// The update recorded the schema but the column is not there
				// (CON-291): no later upgrade adds it, so the chain ends here.
				// The import card shows why.
				\Smaily\Connect\Support\DebugLog::write( sprintf( '[smaily-connect backfill.tick] job_type=%s ends: the backfill table lacks the column the import writes', $job_type ) );
				return;
			} else {
				// The update has not reached the schema this import writes
				// (CON-282): send nothing and wait — the chain is kept, not ended.
				$result   = array( 'completed' => false );
				$next_run = ImportPace::NEXT_RUN_SECONDS;
			}
		} else {
			$result   = $job->process_batch();
			$next_run = ImportPace::NEXT_RUN_SECONDS;
		}

		// Reschedule until the job reaches its terminal state — each tick
		// resumes from the saved cursor (resumable; never restarts).
		if ( empty( $result['completed'] ) && function_exists( 'as_schedule_single_action' ) ) {
			as_schedule_single_action(
				time() + $next_run,
				BackfillJobInterface::TICK_HOOK,
				array( 'job_type' => $job_type ),
				EventQueue::AS_GROUP
			);
			return;
		}

		// A Campaign Intelligence import ended: the next import of the
		// sequence a connection started begins now (CON-247). A completed
		// products import lets the store's own back-in-stock requests go to
		// the engine (CON-515).
		if ( $job instanceof AbstractBackfillJob ) {
			if ( $job_type === 'products' ) {
				$this->stock_alert_hand_over()->after_products_import();
			}
			$this->imports_on_connect()->advance();
		}
	}

	/**
	 * AS callback for ImportsOnConnect::HOOK (CON-247).
	 */
	public function on_import_sequence_check(): void {
		$this->imports_on_connect()->run_check();
	}

	/**
	 * AS callback for HistoryProgress::HOOK (CON-248).
	 */
	public function on_history_progress(): void {
		$this->history_progress()->run();
	}

	/**
	 * AS callback for LegacyOrderDateIndex::HOOK (CON-259).
	 */
	public function on_order_date_index(): void {
		( new LegacyOrderDateIndex() )->run();
	}

	/**
	 * AS callback for FormWorkflowAdoption::HOOK (CON-478).
	 */
	public function on_form_workflow_adoption(): void {
		( new FormWorkflowAdoption() )->run();
	}

	/**
	 * AS callback for PrivacyRequests::FLUSH_HOOK (CON-431).
	 */
	public function on_flush_privacy_requests(): void {
		$this->privacy_requests()->run();
	}

	/**
	 * AS callback for LoginMerge::HOOK (CON-268). AS passes the args as
	 * positional values (LoginMerge::args()).
	 *
	 * @param mixed $user_id         The WP user id.
	 * @param mixed $token           The visitor token ('' = none).
	 * @param mixed $anon_session_id The anon session id ('' = none).
	 * @param mixed $consent         1 with a marketing yes at the login.
	 * @param mixed $attempt         The run's number, from 1.
	 */
	public function on_login_merge( $user_id = 0, $token = '', $anon_session_id = '', $consent = 0, $attempt = 1 ): void {
		$this->login_merge()->run( $user_id, $token, $anon_session_id, $consent, $attempt );
	}

	/**
	 * Action Scheduler callback for smly_plus_installation_report — one
	 * installation report snapshot (CON-290).
	 *
	 * @param mixed $trigger `setup_saved` or `daily`.
	 * @param mixed $attempt 0 for the first try, 1–3 for a retry.
	 */
	public function on_installation_report( $trigger = '', $attempt = 0 ): void {
		$this->installation_report()->run( $trigger, $attempt );
	}

	/**
	 * Map a job_type to its backfill implementation — the single dispatch
	 * shared by the REST endpoint factory (EndpointRegistry) and the AS tick.
	 * Returns null when the job_type is unknown or its connection is absent.
	 */
	public function make_backfill_job( string $job_type ): ?BackfillJobInterface {
		switch ( $job_type ) {
			case BackfillJob::BACKFILL_TYPE: // 'contacts' — legacy Smaily.
				try {
					$bootstrap = $this;
					return new BackfillJob(
						$this->smaily_client(),
						BackfillJob::DEFAULT_FRESHNESS_SECONDS,
						null,
						static function ( string $account_key ) use ( $bootstrap ): Client {
							return $bootstrap->smaily_client( $account_key );
						}
					);
				} catch ( \RuntimeException $e ) {
					return null;
				}
			case 'products': // 3.5.0 rec-engine catalog backfill.
				return $this->catalog_backfill_job();
			case 'customers': // 3.5.1 rec-engine customer backfill (the §4 customer scope — CON-246).
				// An import's own flusher sends with import_rec_client() (CON-236).
				return new CustomerBackfillJob(
					$this->ingest_queue(),
					new CustomerFlusher(
						$this->ingest_queue(),
						$this->customer_payload_builder(),
						$this->rec_engine_settings(),
						array( $this, 'import_rec_client' )
					),
					$this->customer_scope()
				);
			case 'orders': // 3.5.2 rec-engine order backfill (HPOS-aware, sale states, newest first — CON-245).
				return new OrderBackfillJob(
					$this->ingest_queue(),
					new OrderFlusher(
						$this->ingest_queue(),
						$this->order_payload_builder(),
						$this->rec_engine_settings(),
						array( $this, 'import_rec_client' )
					),
					$this->history_config()
				);
			default:
				return null;
		}
	}

	/**
	 * Which registered users the engine gets as customers (contract §4,
	 * CON-246) — shared by the customer import, the live customer sync and
	 * the order hook's buyer row.
	 */
	public function customer_scope(): CustomerScope {
		return new CustomerScope( $this->rec_engine_settings() );
	}

	/**
	 * The engine's history window for an orders import (CON-245). The ping
	 * makes one attempt: the merchant's Import now waits on it, and the
	 * stored window is the answer when it fails.
	 */
	public function history_config(): HistoryConfig {
		$bootstrap = $this;

		return new HistoryConfig(
			$this->rec_engine_settings(),
			static function () use ( $bootstrap ): RecEngineClient {
				return $bootstrap->rec_client( 1 );
			}
		);
	}

	/**
	 * The imports a successful setup exchange starts, one after another —
	 * products, customers, orders (CON-247) — on the same jobs the "Import
	 * now" buttons start.
	 */
	public function imports_on_connect(): ImportsOnConnect {
		$bootstrap = $this;

		return new ImportsOnConnect(
			$this->rec_engine_settings(),
			static function ( string $job_type ) use ( $bootstrap ): ?AbstractBackfillJob {
				$job = $bootstrap->make_backfill_job( $job_type );

				return $job instanceof AbstractBackfillJob ? $job : null;
			},
			null,
			$this->history_progress()
		);
	}

	/**
	 * Where the history import stands, for the engine's §25 progress report
	 * and the Orders card (CON-248). The report makes one bounded attempt
	 * (Client::history_progress()); a failure is retried 5 minutes later.
	 */
	public function history_progress(): HistoryProgress {
		$bootstrap = $this;

		return new HistoryProgress(
			$this->rec_engine_settings(),
			static function () use ( $bootstrap ): RecEngineClient {
				return $bootstrap->rec_client( 1 );
			},
			$this->ingest_queue()
		);
	}

	/**
	 * The catalog import a successful setup exchange starts first (PRO-3743),
	 * on the same products job the "Import now" button starts.
	 */
	public function catalog_import_on_connect(): CatalogImportOnConnect {
		return new CatalogImportOnConnect( $this->catalog_backfill_job() );
	}

	/**
	 * The products import — also the nightly manifest's enumeration, so the
	 * two can never walk the catalog differently.
	 */
	public function catalog_backfill_job(): CatalogBackfillJob {
		// Its own flusher: the import's requests are one short attempt
		// (import_rec_client(), CON-236); the live catalog sync keeps
		// ingest_flusher() and its retry.
		return new CatalogBackfillJob(
			$this->ingest_queue(),
			new IngestFlusher(
				$this->ingest_queue(),
				$this->catalog_payload_builder(),
				$this->rec_engine_settings(),
				array( $this, 'import_rec_client' )
			),
			$this->catalog_payload_builder(),
			$this->multilingual_detector()
		);
	}

	/**
	 * AS callback for smly_plus_contact_sync (daily). F3-48.3: NO LONGER bridges
	 * the legacy `smaily_connect_cron_sync_subscribers` mass-send — that path
	 * derived contact language from the cron-unsafe site locale and clobbered
	 * ~contacts to `en` daily (F3-47). The legacy callback is left registered but
	 * orphaned (dead, harmless; removed at the upstream merge).
	 *
	 * Instead the daily tick drives a mode-aware, resolver-correct contact
	 * refresh (the audience-filtered BackfillJob from F3-48.1/.2). The
	 * Smaily -> WP marketing-consent mirror left this tick for its own
	 * 15-minute action (on_contact_reconcile, CON-511). The abandoned-cart
	 * bridge (on_abandoned_cart_tick) is unaffected.
	 *
	 * PRO-2287: the refresh waits for the setup wizard, the same gate the live
	 * checkout/registration sync uses (HookHandler::gate_closed). On a store
	 * upgraded from 2.0.0 the legacy credentials carry over, so before the
	 * wizard is confirmed this tick would otherwise call Smaily on a store the
	 * merchant has not yet set up. Live syncing is unaffected — the legacy
	 * hooks own it until Finish — and the daily catch-up resumes on the next
	 * tick after the wizard is confirmed.
	 */
	public function on_contact_sync_tick(): void {
		if ( ! SetupState::completed() ) {
			\Smaily\Connect\Support\DebugLog::write( '[smaily-connect contact.sync] skipped: setup not completed' );
			return;
		}

		$this->maybe_start_contact_refresh();
	}

	/**
	 * AS callback for ContactReconciler::HOOK, every 15 minutes (CON-511):
	 * pull the Smaily action-log deltas and mirror opt-in/opt-out into WP,
	 * from every account contact sync keeps contacts in — in the
	 * account-per-language mode each language's account too (CON-471).
	 * Every contact sync mode reads it: an unsubscribe or delete in Smaily
	 * is remembered in each one (OptOutMemory, CON-520). Reads nothing
	 * before setup is finished, while both contact sync and the welcome are
	 * switched off, or while another run of it is still in progress. With
	 * contact sync off and the welcome on, a newsletter tick still
	 * subscribes the shopper in Smaily (CON-510), so an unsubscribe there
	 * must clear the store's record, or the shopper could not subscribe from
	 * the store again (CON-511 addendum, Erkki's decision). Swallows API/credential errors per
	 * account so neither the run nor the other accounts fail — a missing
	 * connection just means "nothing to reconcile yet"; a failed account
	 * keeps its cursor and is read again on the next run.
	 */
	public function on_contact_reconcile(): void {
		if ( ! SetupState::completed() || ( ! ContactSyncMode::sync_enabled() && ! WooHookHandler::automation_enabled( 'welcome' ) ) ) {
			return;
		}

		if ( $this->contact_reconcile_overlaps() ) {
			return;
		}

		$mode = new ContactSyncMode();

		foreach ( ( new ContactAccount() )->distinct_accounts() as $account_key ) {
			try {
				$changed = ( new ContactReconciler( $this->smaily_client( $account_key ), $mode, $account_key ) )->reconcile();
				if ( $changed > 0 ) {
					\Smaily\Connect\Support\DebugLog::write(
						sprintf( '[smaily-connect contact.reconcile] %d WP opt-in flags updated from Smaily account %s', $changed, $account_key )
					);
				}
			} catch ( \Throwable $e ) {
				// The error type, its code, Smaily's code when it refused the read
				// (CON-522) and where it was thrown — never its text, which can
				// carry a contact's data (CON-301).
				$smaily_code = $e instanceof \Smaily\Connect\Smaily\ApiException ? $e->smaily_code() : null;
				\Smaily\Connect\Support\DebugLog::write(
					'[smaily-connect contact.reconcile] skipped account ' . $account_key . ': ' . \Smaily\Connect\Support\DebugLog::where_with_code( $e )
					. ( $smaily_code !== null ? ' smaily_code=' . $smaily_code : '' )
				);
			}
		}
	}

	/**
	 * True while an earlier run of the sync-back is still in progress beside
	 * this one (a second recurring copy, or a manual run from the Action
	 * Scheduler screen): two runs reading from the same cursor could apply
	 * an older opt-in after a newer opt-out. Action Scheduler sets the
	 * running action to `in-progress`, so this run is one of them.
	 */
	private function contact_reconcile_overlaps(): bool {
		if ( ! function_exists( 'as_get_scheduled_actions' ) ) {
			return false;
		}

		$running = as_get_scheduled_actions(
			array(
				'hook'     => ContactReconciler::HOOK,
				'group'    => ContactReconciler::AS_GROUP,
				'status'   => 'in-progress', // ActionScheduler_Store::STATUS_RUNNING.
				'per_page' => 2,
			),
			'ids'
		);

		if ( is_array( $running ) && count( $running ) > 1 ) {
			\Smaily\Connect\Support\DebugLog::write( '[smaily-connect contact.reconcile] skipped: an earlier run is still in progress' );
			return true;
		}

		return false;
	}

	/**
	 * (Re)start the daily contact refresh unless a walk is already draining or
	 * one completed within the freshness window. Non-clearing (`start(false)`):
	 * the walk re-syncs only stale users, skipping the freshly-synced.
	 */
	private function maybe_start_contact_refresh(): void {
		if ( ! function_exists( 'as_schedule_single_action' ) ) {
			return;
		}

		$job = $this->make_backfill_job( BackfillJob::BACKFILL_TYPE );
		if ( ! $job instanceof BackfillJob || ! $job->should_start_refresh() ) {
			return;
		}

		// The state row could not be written (CON-286): nothing started, so
		// no batch — the next daily tick tries again.
		if ( $job->start( false ) === 0 ) {
			return;
		}

		// PRO-1715: an empty audience means start() already recorded the run as
		// finished — a tick would only walk the user table to reach the same
		// answer, and would reopen a row that is already closed.
		if ( $job->has_empty_audience() ) {
			return;
		}

		as_schedule_single_action(
			time() + 5,
			BackfillJobInterface::TICK_HOOK,
			array( 'job_type' => BackfillJob::BACKFILL_TYPE ),
			EventQueue::AS_GROUP
		);
	}

	/**
	 * AS callback for smly_plus_abandoned_cart (every 15 minutes). PRO-1195:
	 * runs the namespaced abandonment sweeper — cutoff detection + the F3-37
	 * backlog guard + enqueueing `automation.abandoned_cart` events for the
	 * CartFlusher. The legacy status/email double pass this used to bridge to
	 * (`smaily_connect_cron_abandoned_carts_*`) is retired; its callbacks are
	 * gone with the legacy table (CON-182), so a stray surviving WP-Cron event
	 * can't fire the old pipeline either.
	 */
	public function on_abandoned_cart_tick(): void {
		$this->cart_sweeper()->sweep();
	}

	/**
	 * Wire the WC + user hook callbacks into add_action().
	 *
	 * Deferred to `init` so WooCommerce's hook names are guaranteed
	 * registered with WP by the time we call add_action() on them. WC's
	 * own plugin file fires on `plugins_loaded` priority 5, so by `init`
	 * everything is in place.
	 */
	public function register_woocommerce_hooks(): void {
		WooHooks::register( new WooHookHandler( $this->event_queue() ) );

		// A consenting guest buyer gets a visitor token at checkout (PRO-3845),
		// written to the visitor-token cookie and onto the order.
		( new GuestVisitorToken( $this->rec_engine_settings(), new LandingCapture( $this->rec_engine_settings() ) ) )->register();

		// Abandoned-cart tracker (PRO-1195). Replaces the legacy Cart class:
		// guest carts included (session-token rows), own scalar item shape,
		// identity captured at checkout. The handler self-gates on the
		// merchant toggle + setup_completed; order-completion clears run
		// ungated (hygiene).
		$cart = new CartHookHandler( $this->cart_session_store() );
		add_action( 'woocommerce_cart_updated', array( $cart, 'on_cart_updated' ), 10, 0 );
		// Classic checkout posts the typed billing email on every order-review
		// refresh — the earliest moment a GUEST identity is known.
		add_action( 'woocommerce_checkout_update_order_review', array( $cart, 'on_checkout_update_order_review' ), 10, 1 );
		// The billing email posts an order review as it changes (CON-325).
		add_filter( 'woocommerce_checkout_fields', array( $cart, 'on_checkout_fields' ), 10, 1 );
		// …and also while the address is still empty (CON-325). After
		// WooCommerce registers `wc-checkout` (priority 10).
		add_action( 'wp_enqueue_scripts', array( $cart, 'on_enqueue_scripts' ), 20, 0 );
		// Block checkout's Store-API twin (cart/update-customer route).
		add_action( 'woocommerce_store_api_cart_update_customer_from_request', array( $cart, 'on_store_api_update_customer' ), 10, 2 );
		// The block checkout's newsletter box, sent as the shopper changes it
		// (PRO-4263).
		if ( function_exists( 'woocommerce_store_api_register_update_callback' ) ) {
			woocommerce_store_api_register_update_callback(
				array(
					'namespace' => Constants::CHECKOUT_OPTIN_NAMESPACE,
					'callback'  => array( $cart, 'on_store_api_newsletter_update' ),
				)
			);
		}
		// A completed order clears the tracker rows (the legacy hook set:
		// classic + Store API + thank-you).
		add_action( 'woocommerce_checkout_order_processed', array( $cart, 'on_order_processed' ), 10, 1 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $cart, 'on_store_api_order_processed' ), 10, 1 );
		add_action( 'woocommerce_thankyou', array( $cart, 'on_order_processed' ), 10, 1 );

		// Rec-engine catalog ingest (Phase 3.2.3). The handler self-gates on
		// RecEngineSettings::is_connected(), so registering unconditionally is
		// safe — the callbacks no-op until a tenant is connected.
		$catalog = new CatalogHookHandler(
			$this->ingest_queue(),
			$this->catalog_payload_builder(),
			$this->rec_engine_settings(),
			$this->multilingual_detector()
		);
		add_action( 'save_post_product', array( $catalog, 'on_save_product' ), 10, 1 );
		// CON-527: see CatalogHookHandler::on_update_product() / on_update_variation().
		add_action( 'woocommerce_update_product', array( $catalog, 'on_update_product' ), 10, 2 );
		add_action( 'woocommerce_update_product_variation', array( $catalog, 'on_update_variation' ), 10, 2 );
		add_action( 'woocommerce_product_set_stock_status', array( $catalog, 'on_stock_change' ), 10, 3 );
		// Variations fire their OWN stock hook, not the parent's — without
		// this a variation selling out never refreshes its catalog row's
		// in_stock and the engine keeps recommending it (found 2026-06-12).
		// Same ($id, $status, $product) signature; the handler covers both.
		add_action( 'woocommerce_variation_set_stock_status', array( $catalog, 'on_stock_change' ), 10, 3 );
		// A product that can be ordered again closes its open back-in-stock
		// requests in the store's copy, so My Account stops listing them
		// (CON-516). Nothing is sent.
		add_action( 'woocommerce_product_set_stock_status', array( $this->stock_alerts(), 'on_stock_change' ), 10, 3 );
		add_action( 'woocommerce_variation_set_stock_status', array( $this->stock_alerts(), 'on_stock_change' ), 10, 3 );
		// before_delete_post (not delete_post): the product is still loadable,
		// so the handler can capture its removal key before it's gone. A HARD
		// delete of a parent product goes to the engine as a §3b catalog.remove
		// (tombstones every SKU by tags.product_id, PRO-1230); a variation's
		// hard-delete keeps the per-SKU in_stock=false soft path — see
		// on_hard_delete_product for the routing.
		add_action( 'before_delete_post', array( $catalog, 'on_hard_delete_product' ), 10, 1 );
		// Trashing is NOT a delete — before_delete_post never fires for it, so a
		// trashed product would silently keep its stale (in_stock=true) engine row
		// while it can no longer be bought. Route trash through the same removal
		// path: the engine keeps the SKU (no delete-by-key) as an in_stock=false
		// UPSERT, so order-history joins / training survive but it stops being
		// recommended. Untrash re-syncs real stock via the normal upsert path.
		// (Trash disabled, EMPTY_TRASH_DAYS=0 → trashing IS a permanent delete →
		// before_delete_post already covers it.)
		add_action( 'wp_trash_post', array( $catalog, 'on_delete_product' ), 10, 1 );
		add_action( 'untrashed_post', array( $catalog, 'on_save_product' ), 10, 1 );

		// Rec-engine customer ingest (Phase 3.3.3). Self-gates on
		// is_connected() like catalog; enqueues a user in the §4 customer
		// scope (CON-246) on the §488 hook set + an opt-in meta change,
		// routed to the customer flusher.
		$customer = new CustomerHookHandler(
			$this->ingest_queue(),
			$this->rec_engine_settings(),
			$this->customer_scope()
		);
		add_action( 'user_register', array( $customer, 'on_user_register' ), 10, 1 );
		add_action( 'profile_update', array( $customer, 'on_profile_update' ), 10, 1 );
		add_action( 'woocommerce_created_customer', array( $customer, 'on_woocommerce_created_customer' ), 10, 1 );
		add_action( 'woocommerce_save_account_details', array( $customer, 'on_save_account_details' ), 10, 1 );
		add_action( 'added_user_meta', array( $customer, 'on_user_meta_changed' ), 10, 3 );
		add_action( 'updated_user_meta', array( $customer, 'on_user_meta_changed' ), 10, 3 );

		// WooCommerce Memberships price groups (CON-382): a membership change
		// queues the customer again; a discount rule or plan change restarts
		// the products import (and the customers import when the discount
		// plans change). These hooks fire only with Memberships active.
		$memberships = new MembershipsHookHandler( $customer, $this->rec_engine_settings(), array( $this, 'restart_rec_import' ) );
		add_action( 'wc_memberships_user_membership_created', array( $memberships, 'on_membership_saved' ), 10, 2 );
		add_action( 'wc_memberships_user_membership_saved', array( $memberships, 'on_membership_saved' ), 10, 2 );
		add_action( 'wc_memberships_user_membership_status_changed', array( $memberships, 'on_membership_changed' ), 10, 1 );
		add_action( 'wc_memberships_user_membership_deleted', array( $memberships, 'on_membership_changed' ), 10, 1 );
		add_action( 'wc_memberships_user_membership_transferred', array( $memberships, 'on_membership_transferred' ), 10, 3 );
		add_action( 'update_option_' . MembershipsHookHandler::RULES_OPTION, array( $memberships, 'on_rules_updated' ), 10, 2 );
		add_action( 'add_option_' . MembershipsHookHandler::RULES_OPTION, array( $memberships, 'on_rules_added' ), 10, 2 );
		add_action( 'transition_post_status', array( $memberships, 'on_plan_status' ), 10, 3 );
		add_action( 'before_delete_post', array( $memberships, 'on_plan_deleted' ), 10, 1 );
		add_action( 'update_option_wc_memberships_exclude_on_sale_products_from_member_discounts', array( $memberships, 'on_exclude_on_sale_changed' ), 10, 0 );

		// A change of how the shop enters or shows prices, or taxes switched
		// on or off, re-sends every catalogue price on the new basis (CON-518,
		// pre-3.31.0 audit CQ L2).
		$tax_settings = new TaxSettingsHookHandler( $this->rec_engine_settings(), array( $this, 'restart_rec_import' ) );
		foreach ( TaxSettingsHookHandler::OPTIONS as $tax_option ) {
			add_action( 'update_option_' . $tax_option, array( $tax_settings, 'on_tax_option_updated' ), 10, 3 );
		}

		// Rec-engine order ingest (Phase 3.3-orders.3). Self-gates on
		// is_connected(); enqueues on order-status changes whose mapped engine
		// status changes to a confirmed purchase (OrderHookHandler), and the
		// registered buyer's customer row once per order (CON-246).
		$order = new OrderHookHandler(
			$this->ingest_queue(),
			$this->order_payload_builder(),
			$this->rec_engine_settings(),
			$this->customer_scope()
		);
		add_action( 'woocommerce_order_status_changed', array( $order, 'on_order_status_changed' ), 10, 3 );
		// A PARTIAL refund changes no status, so it needs its own hook to reach
		// the engine as a line-level return (PRO-1633); a FULL refund flips the
		// order to `refunded` and rides the status hook above.
		add_action( 'woocommerce_order_partially_refunded', array( $order, 'on_order_partially_refunded' ), 10, 1 );

		// Transactional emails (PRO-1504 Stage 2) — order-confirmation and
		// shipping-confirmation sends through the separate transactional
		// Smaily account. TransactionalGate self-gates every attempt, so
		// registering unconditionally is safe (off by default).
		$this->transactional_suppression()->register();
		$transactional = new TransactionalEmailHookHandler(
			$this->transactional_gate(),
			new TransactionalPayloadBuilder(),
			$this->transactional_flusher()
		);
		add_action( 'woocommerce_checkout_order_processed', array( $transactional, 'on_order_processed' ), 10, 3 );
		// Block checkout (Store API, WC default since 8.3) never fires
		// woocommerce_checkout_order_processed — same F3-46 gap shape
		// (PRO-1518). The checkout hooks start the payment reminder's wait.
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $transactional, 'on_block_checkout_order_processed' ), 10, 1 );
		// The order confirmation goes out once the order is paid or on hold (CON-500).
		add_action( 'woocommerce_order_status_changed', array( $transactional, 'on_order_status_changed' ), 10, 4 );
		// A status change a person made in wp-admin starts no payment reminder (audit L3).
		add_action( 'woocommerce_order_edit_status', array( $transactional, 'on_order_edit_status' ), 10, 2 );

		// Rec-engine identity merge (3.7). On login, explicitly bind the
		// anon-session cookies to the now-known customer (§7) — complementary to
		// the engine's automatic browse-event retroactive binding (§6). The login
		// only queues the LoginMerge action; the action sends §4 and §7
		// (CON-268), so a slow engine never holds a login.
		$identity = new IdentityHookHandler(
			$this->rec_engine_settings(),
			$this->login_merge(),
			// (a).1: don't retroactively bind an opted-out contact's anon browse
			// history — respect the profiling opt-out, even backwards.
			$this->profiling_consent()
		);
		$identity->register();

		// P1 #1: once the wizard is finished the new path owns contact sync,
		// so strip the legacy subscriber-sync hooks (the legacy service
		// re-registers them at every plugin load, so this must run every
		// request — not once at Finish). Before Finish the new HookHandler
		// gate keeps this path dormant and the legacy hooks stay in place.
		if ( SetupState::completed() ) {
			LegacyHookBridge::deregister_subscriber_sync();
		}
	}

	/**
	 * Idempotent upgrade-detect. Runs the activation routine (migrations +
	 * AS scheduling) when the stored schema-owner version trails the running
	 * code — covering the upgrade paths that never fire
	 * register_activation_hook. Activation::run stamps the version, so the
	 * steady state is a single cheap get_option() per admin request.
	 */
	public function maybe_run_upgrade(): void {
		$current = defined( 'SMAILY_CONNECT_VERSION' ) ? (string) SMAILY_CONNECT_VERSION : '';
		if ( $current === '' ) {
			return;
		}

		if ( (string) get_option( Activation::OPTION_PLUGIN_VERSION, '' ) === $current ) {
			return;
		}

		// PRO-2434: one runner at a time — admin_init fires for every
		// admin-ajax request too, and a long migration must not be started
		// N times in parallel by the requests that arrive while it runs.
		$lock = new UpgradeLock();
		if ( ! $lock->acquire() ) {
			return;
		}

		try {
			if ( function_exists( 'set_time_limit' ) ) {
				// phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- What core's WP_Upgrader allows itself.
				set_time_limit( 300 );
			}
			Activation::run();
		} finally {
			$lock->release();
		}
	}

	/**
	 * The upgrade-detect on an Action Scheduler queue run (CON-282). An
	 * error is logged and kept here (CON-291): thrown, it would end the
	 * whole queue run — every plugin's actions — on every run until the
	 * upgrade succeeds. The lock is released and the version is not stamped,
	 * so the next queue run or admin request tries again. On admin_init the
	 * error still surfaces, where the site owner sees it.
	 */
	public function maybe_run_upgrade_in_background(): void {
		try {
			$this->maybe_run_upgrade();
		} catch ( \Throwable $e ) {
			\Smaily\Connect\Support\DebugLog::write( '[smaily-connect upgrade] background upgrade failed: ' . \Smaily\Connect\Support\DebugLog::where( $e ) );
		}
	}

	/**
	 * Schedule the recurring Action Scheduler jobs that drive the queue.
	 *
	 * Idempotent — `as_has_scheduled_action()` skips the schedule call
	 * when a row already exists. Activation seeds the same actions; this
	 * `init` registration re-runs so a deactivation / reactivation that
	 * cancelled the recurring rows restores them without the user having
	 * to re-save Settings.
	 *
	 * Verified at most once an hour (PRO-2437). Each existence check is a
	 * SELECT with a group JOIN on a table that grows into the hundreds of
	 * thousands of rows on a busy store, and the set only changes on
	 * activation, upgrade or deactivation — all of which clear the marker,
	 * so those re-arm on the very next request rather than within the hour.
	 *
	 *   smly_plus_flush_event_queue   — every 60 seconds — Flusher::flush()
	 *   smly_plus_retry_failed_events — every 5 minutes  — same callback,
	 *                                                       handles events
	 *                                                       still in 'pending'
	 *                                                       with attempts > 0
	 */
	public function register_action_scheduler_jobs(): void {
		if ( ! function_exists( 'as_has_scheduled_action' ) || ! function_exists( 'as_schedule_recurring_action' ) ) {
			return;
		}

		$verified_at = (int) get_option( self::OPTION_AS_JOBS_VERIFIED, 0 );
		if ( $verified_at > time() - self::AS_JOBS_VERIFIED_TTL ) {
			return;
		}

		if ( ! as_has_scheduled_action( EventQueue::FLUSH_HOOK, array(), EventQueue::AS_GROUP ) ) {
			as_schedule_recurring_action( time(), 60, EventQueue::FLUSH_HOOK, array(), EventQueue::AS_GROUP );
		}

		if ( ! as_has_scheduled_action( 'smly_plus_retry_failed_events', array(), EventQueue::AS_GROUP ) ) {
			as_schedule_recurring_action( time(), 300, 'smly_plus_retry_failed_events', array(), EventQueue::AS_GROUP );
		}

		// Abandoned-cart event flush (PRO-1195) — its own recurring tick so
		// cart reminders + their retries drain independently of the main
		// Smaily flush cycle.
		if ( ! as_has_scheduled_action( CartFlusher::FLUSH_HOOK, array(), CartFlusher::AS_GROUP ) ) {
			as_schedule_recurring_action( time(), 60, CartFlusher::FLUSH_HOOK, array(), CartFlusher::AS_GROUP );
		}

		// Transactional-email queue-retry (PRO-1504 Stage 2) — its own
		// recurring tick so a row a sync send_now() attempt left `pending`
		// (transient failure) retries without a fresh order event.
		if ( ! as_has_scheduled_action( TransactionalFlusher::FLUSH_HOOK, array(), TransactionalFlusher::AS_GROUP ) ) {
			as_schedule_recurring_action( time(), 60, TransactionalFlusher::FLUSH_HOOK, array(), TransactionalFlusher::AS_GROUP );
		}

		// The unsubscribe sync-back from Smaily (CON-511) — every 15 minutes,
		// as in the other Smaily connectors. A store that updates gets it on
		// the next `init`: the update runs Activation, which drops the
		// verified marker.
		if ( ! as_has_scheduled_action( ContactReconciler::HOOK, array(), ContactReconciler::AS_GROUP ) ) {
			as_schedule_recurring_action( time(), ContactReconciler::INTERVAL_SECONDS, ContactReconciler::HOOK, array(), ContactReconciler::AS_GROUP );
		}

		// Abandonment sweep (PRO-1195) — the 15-min cadence Activation seeds;
		// re-assert on init so a deactivate/reactivate that cancelled the
		// recurring row restores it without a re-activation (the other
		// recurring jobs here follow the same pattern).
		if ( ! as_has_scheduled_action( 'smly_plus_abandoned_cart', array(), EventQueue::AS_GROUP ) ) {
			as_schedule_recurring_action( time(), CartAbandonmentSweeper::SWEEP_INTERVAL_SECONDS, 'smly_plus_abandoned_cart', array(), EventQueue::AS_GROUP );
		}

		// Rec-engine ingest flush — re-ticks every 60s so a row parked with a
		// future next_retry_at is picked up without a fresh product change.
		if ( ! as_has_scheduled_action( IngestQueue::FLUSH_HOOK, array(), IngestQueue::AS_GROUP ) ) {
			as_schedule_recurring_action( time(), 60, IngestQueue::FLUSH_HOOK, array(), IngestQueue::AS_GROUP );
		}

		// Customer ingest flush — its own recurring tick (separate hook/group),
		// so customer retries drain independently of the catalog cycle.
		if ( ! as_has_scheduled_action( CustomerFlusher::FLUSH_HOOK, array(), CustomerFlusher::AS_GROUP ) ) {
			as_schedule_recurring_action( time(), 60, CustomerFlusher::FLUSH_HOOK, array(), CustomerFlusher::AS_GROUP );
		}

		// Order ingest flush — its own recurring tick.
		if ( ! as_has_scheduled_action( OrderFlusher::FLUSH_HOOK, array(), OrderFlusher::AS_GROUP ) ) {
			as_schedule_recurring_action( time(), 60, OrderFlusher::FLUSH_HOOK, array(), OrderFlusher::AS_GROUP );
		}

		// Catalog product-level removal flush (§3b, PRO-1230) — its own
		// recurring tick so parked retries drain without a fresh delete.
		if ( ! as_has_scheduled_action( CatalogRemoveFlusher::FLUSH_HOOK, array(), CatalogRemoveFlusher::AS_GROUP ) ) {
			as_schedule_recurring_action( time(), 60, CatalogRemoveFlusher::FLUSH_HOOK, array(), CatalogRemoveFlusher::AS_GROUP );
		}

		// The engine's privacy requests (CON-431) — every minute, so a request
		// the window or a 429 held back goes out once it may.
		if ( ! as_has_scheduled_action( PrivacyRequests::FLUSH_HOOK, array(), PrivacyRequests::AS_GROUP ) ) {
			as_schedule_recurring_action( time(), 60, PrivacyRequests::FLUSH_HOOK, array(), PrivacyRequests::AS_GROUP );
		}

		// Back-in-stock requests (§6c, CON-360) — every minute, so a parked
		// retry drains and a guest's row is deleted after the answer.
		if ( ! as_has_scheduled_action( StockAlertFlusher::FLUSH_HOOK, array(), StockAlertFlusher::AS_GROUP ) ) {
			as_schedule_recurring_action( time(), 60, StockAlertFlusher::FLUSH_HOOK, array(), StockAlertFlusher::AS_GROUP );
		}

		// Nightly catalog manifest (§3c, PRO-3859) — daily, first run at the
		// next 03:00 store time. A fixed 24 h interval: after a daylight-saving
		// change it runs an hour off 03:00 until the action is re-created.
		if ( ! as_has_scheduled_action( CatalogManifest::HOOK, array(), CatalogManifest::AS_GROUP ) ) {
			as_schedule_recurring_action( CatalogManifest::next_run_timestamp( time() ), DAY_IN_SECONDS, CatalogManifest::HOOK, array(), CatalogManifest::AS_GROUP );
		}

		// Proactive health check (3.10.2) — every 15 min, recompute the admin-notice
		// signals (failed-count > threshold in 24h; engine unreachable > 1h). Slow
		// cadence: it makes a network ping and the signals are coarse-grained.
		if ( ! as_has_scheduled_action( NotificationManager::HEALTH_HOOK, array(), NotificationManager::AS_GROUP ) ) {
			as_schedule_recurring_action( time(), 900, NotificationManager::HEALTH_HOOK, array(), NotificationManager::AS_GROUP );
		}

		// Queue janitor — daily retention prune (sent 30d / failed 90d,
		// filterable) of both durable queues. Daily cadence: retention is
		// measured in days. A run that leaves a backlog schedules its own
		// follow-up a minute later (CON-335), with args of its own, so this
		// check (args `[]`) only ever sees the daily run.
		if ( ! as_has_scheduled_action( QueueJanitor::HOOK, array(), QueueJanitor::AS_GROUP ) ) {
			as_schedule_recurring_action( time(), DAY_IN_SECONDS, QueueJanitor::HOOK, array(), QueueJanitor::AS_GROUP );
		}

		// The imports a connection starts (CON-247): re-arm the sequence
		// check after a reactivation, and arm the one-time start after an
		// update. A single action, not a recurring one — it re-arms itself
		// only while a sequence waits.
		$this->imports_on_connect()->ensure_check_scheduled();

		// The history progress report (CON-248): re-arm its check after a
		// reactivation while an import is in progress. A single action that
		// re-arms itself only while the import runs.
		$this->history_progress()->ensure_scheduled();

		// The orders-import index on a legacy posts table (CON-259): one
		// single action while it is due — on a connected store on legacy
		// storage only, and never again once it is added or has failed
		// MAX_ATTEMPTS times. A store that switches from HPOS to legacy
		// storage gets it within the hour; a connect schedules it at once.
		( new LegacyOrderDateIndex() )->ensure_scheduled();

		// The newsletter forms' workflow handed to the welcome (CON-478): one
		// single action until it has run once.
		( new FormWorkflowAdoption() )->ensure_scheduled();

		// The daily installation report (CON-290): one single action on a
		// store with a connected Smaily marketing account — the first at a
		// random moment within 24 hours; each run sets the next.
		$this->installation_report()->ensure_scheduled();

		update_option( self::OPTION_AS_JOBS_VERIFIED, time(), false );
	}

	/**
	 * Action Scheduler callback for smly_plus_flush_event_queue and
	 * smly_plus_retry_failed_events. Both hooks share Flusher::flush()
	 * since the EventQueue::pending() query already includes retries.
	 */
	public function on_flush_event_queue(): void {
		$this->flusher()->flush();
	}

	/**
	 * Action Scheduler callback for smly_plus_flush_cart_events — drains the
	 * Smaily event queue's automation.abandoned_cart rows (PRO-1195).
	 */
	public function on_flush_cart_queue(): void {
		$this->cart_flusher()->flush();
	}

	/**
	 * Action Scheduler callback for smly_plus_flush_transactional_events —
	 * retries transactional-email rows a sync send_now() attempt left
	 * `pending` (PRO-1504 Stage 2).
	 */
	public function on_flush_transactional_queue(): void {
		$this->transactional_flusher()->flush();
	}

	/**
	 * AS callback for PaymentReminderCheck::HOOK (CON-328).
	 *
	 * @param mixed $order_id
	 */
	public function on_payment_reminder_check( $order_id = 0 ): void {
		( new PaymentReminderCheck( $this->transactional_gate(), $this->transactional_flusher() ) )->run( $order_id );
	}

	/**
	 * Action Scheduler callback for smly_rec_flush_ingest — drains the
	 * rec-engine ingest queue (catalog in 3.2.3; customers/orders later).
	 */
	public function on_flush_ingest_queue(): void {
		$this->ingest_flusher()->flush();
	}

	/**
	 * Action Scheduler callback for smly_rec_flush_catalog_remove — drains the
	 * rec-engine ingest queue's catalog.remove rows to §3b (PRO-1230).
	 */
	public function on_flush_catalog_remove_queue(): void {
		$this->catalog_remove_flusher()->flush();
	}

	/**
	 * Action Scheduler callback for smly_rec_catalog_manifest — the nightly
	 * §3c catalog manifest (PRO-3859).
	 */
	public function on_catalog_manifest(): void {
		$this->catalog_manifest()->run();
	}

	/**
	 * Action Scheduler callback for smly_rec_flush_customers — drains the
	 * rec-engine ingest queue's customer.* rows through the D6 flusher.
	 */
	public function on_flush_customer_queue(): void {
		$this->customer_flusher()->flush();
	}

	/**
	 * Action Scheduler callback for smly_rec_flush_orders — drains the
	 * rec-engine ingest queue's order.* rows through the D6 flusher.
	 */
	public function on_flush_order_queue(): void {
		$this->order_flusher()->flush();
	}

	/**
	 * Action Scheduler callback for smly_rec_flush_stock_alerts (CON-360).
	 */
	public function on_flush_stock_alert_queue(): void {
		$this->stock_alert_flusher()->flush();
	}

	/**
	 * Action Scheduler callback for smly_plus_stock_alert_restock (CON-515).
	 *
	 * @param int|string $product_id
	 */
	public function on_stock_alert_restock( $product_id ): void {
		$this->stock_alerts()->on_restock( $product_id );
	}

	/**
	 * Action Scheduler callback for StockAlertHandOver::HOOK (CON-515).
	 */
	public function on_stock_alert_hand_over(): void {
		$this->stock_alert_hand_over()->run();
	}

	/**
	 * Declare compatibility with WooCommerce High-Performance Order Storage.
	 *
	 * Required because the BETA fork uses wc_get_order() / wc_get_orders() and
	 * is explicitly HPOS-aware; without this declaration WooCommerce 8.2+ shows
	 * the plugin as "unknown" and refuses to enable HPOS.
	 */
	public function declare_woocommerce_compatibility(): void {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'custom_order_tables',
				defined( 'SMAILY_CONNECT_PLUGIN_FILE' ) ? SMAILY_CONNECT_PLUGIN_FILE : __FILE__,
				true
			);
		}
	}

	/**
	 * Load translations from the bundled languages/ directory.
	 *
	 * The legacy Lifecycle class also calls load_plugin_textdomain on the same
	 * text-domain (smaily-connect); WordPress dedupes the call internally, so
	 * the double registration is harmless. We register from the new code path
	 * to keep the namespaced classes self-contained.
	 */
	public function load_textdomain(): void {
		// phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- explicit load retained for the private-ZIP distribution; redundant-but-harmless on wp.org (WP 4.6+ auto-loads).
		load_plugin_textdomain(
			Constants::TEXT_DOMAIN,
			false,
			dirname( plugin_basename( defined( 'SMAILY_CONNECT_PLUGIN_FILE' ) ? SMAILY_CONNECT_PLUGIN_FILE : __FILE__ ) ) . '/languages'
		);
	}

	// ---------------------------------------------------------------
	// Object graph — lazy getters with per-request caching.
	// ---------------------------------------------------------------

	public function event_queue(): EventQueue {
		if ( $this->event_queue === null ) {
			$this->event_queue = new EventQueue();
		}

		return $this->event_queue;
	}

	public function workflow_resolver(): WorkflowResolverInterface {
		if ( $this->resolver === null ) {
			$this->resolver = new MultilingualRouter( null, $this->credentials() );
		}

		return $this->resolver;
	}

	public function credentials(): Credentials {
		if ( $this->credentials === null ) {
			$this->credentials = new Credentials();
		}

		return $this->credentials;
	}

	/**
	 * Returns a Smaily\Client wired to the credential set keyed by
	 * $account_key (defaults to "default" for Mode B/C; Mode A passes
	 * the language code).
	 *
	 * Throws RuntimeException when the requested account hasn't been
	 * configured — callers must check Bootstrap::credentials()->has_default()
	 * or similar before constructing a Client, since an unconfigured
	 * account can't authenticate.
	 */
	public function smaily_client( string $account_key = Credentials::DEFAULT_ACCOUNT_KEY ): Client {
		if ( isset( $this->smaily_clients[ $account_key ] ) ) {
			return $this->smaily_clients[ $account_key ];
		}

		$set = $this->credentials()->get( $account_key );
		if ( $set === null || ! $set->is_complete() ) {
			throw new \RuntimeException(
				sprintf(
					'Smaily credentials are not configured for account "%s"',
					$account_key
				)
			);
		}

		$this->smaily_clients[ $account_key ] = new Client(
			$set->subdomain,
			$set->username,
			$set->password
		);

		return $this->smaily_clients[ $account_key ];
	}

	public function flusher(): Flusher {
		if ( $this->flusher === null ) {
			$bootstrap     = $this;
			$clients       = static function ( string $account_key ) use ( $bootstrap ): Client {
				return $bootstrap->smaily_client( $account_key );
			};
			$this->flusher = new Flusher(
				$this->event_queue(),
				$this->automation_router(),
				$clients,
				new AutomationDiscount(),
				new UnsubscribeCarryOver( $clients )
			);
		}

		return $this->flusher;
	}

	public function cart_session_store(): CartSessionStore {
		if ( $this->cart_store === null ) {
			$this->cart_store = new CartSessionStore();
		}

		return $this->cart_store;
	}

	public function cart_flusher(): CartFlusher {
		if ( $this->cart_flusher === null ) {
			$bootstrap          = $this;
			$clients            = static function ( string $account_key ) use ( $bootstrap ): Client {
				return $bootstrap->smaily_client( $account_key );
			};
			$this->cart_flusher = new CartFlusher(
				$this->event_queue(),
				$this->automation_router(),
				$clients,
				new AutomationDiscount(),
				new UnsubscribeCarryOver( $clients )
			);
		}

		return $this->cart_flusher;
	}

	public function cart_sweeper(): CartAbandonmentSweeper {
		if ( $this->cart_sweeper === null ) {
			$this->cart_sweeper = new CartAbandonmentSweeper(
				$this->cart_session_store(),
				new CartPayloadBuilder(),
				$this->event_queue()
			);
		}

		return $this->cart_sweeper;
	}

	public function ingest_queue(): IngestQueue {
		if ( $this->ingest_queue === null ) {
			$this->ingest_queue = new IngestQueue();
		}

		return $this->ingest_queue;
	}

	/**
	 * Restart a Campaign Intelligence import as the card's "Import now"
	 * does — the state row from the start, its waiting batch replaced by
	 * one that runs now, none added beside one that runs (CON-285). Used
	 * when WooCommerce Memberships' discounts change (CON-382) and once on
	 * the update that sends prices on the shop's tax basis (CON-518).
	 * Whether the import started.
	 */
	public function restart_rec_import( string $job_type ): bool {
		$job = $this->make_backfill_job( $job_type );
		if ( ! $job instanceof AbstractBackfillJob || Migrator::schema_failed() || ! function_exists( 'as_enqueue_async_action' ) || ! function_exists( 'as_has_scheduled_action' ) || ! function_exists( 'as_unschedule_all_actions' ) ) {
			return false;
		}
		if ( $job->start() === 0 ) {
			return false;
		}
		AbstractBackfillJob::replace_tick_chain( $job_type );
		return true;
	}

	public function catalog_payload_builder(): CatalogPayloadBuilder {
		if ( $this->catalog_builder === null ) {
			$this->catalog_builder = new CatalogPayloadBuilder( $this->multilingual_detector(), $this->member_price_groups() );
		}

		return $this->catalog_builder;
	}

	/**
	 * The active multilingual detector (WPML / Polylang / TranslatePress /
	 * single-language fallback). DetectorFactory caches its decision per
	 * request, so this is the one shared instance the catalog enumeration uses
	 * to collapse translations to a canonical product (catalog-correctness P1).
	 * SkuResolver resolves the same instance lazily for the order/browse SKU.
	 */
	public function multilingual_detector(): DetectorInterface {
		return DetectorFactory::create();
	}

	public function rec_engine_settings(): RecEngineSettings {
		if ( $this->rec_settings === null ) {
			$this->rec_settings = new RecEngineSettings();
		}

		return $this->rec_settings;
	}

	/**
	 * Build a rec-engine Client from the stored tenant config. Not cached —
	 * the api_key/endpoints can change on (dis)connect within a request, and
	 * a small max_attempts keeps the flush job from blocking the AS worker on
	 * long backoff (durable retry lives in IngestQueue).
	 */
	public function rec_client( int $max_attempts = 2, int $timeout = RecEngineClient::DEFAULT_TIMEOUT_SECONDS ): RecEngineClient {
		$settings = $this->rec_engine_settings();

		return new RecEngineClient(
			$settings->api_key(),
			$settings->base_url(),
			$settings->endpoints(),
			$max_attempts,
			$settings,
			$timeout
		);
	}

	/**
	 * The engine client of a history import's sends (CON-236): ONE attempt of
	 * at most ImportPace::REQUEST_TIMEOUT_SECONDS, so a run's last request
	 * ends inside the time the run is given. A failed request is retried at
	 * the row level (the queue's back-off), never inside the run.
	 */
	public function import_rec_client(): RecEngineClient {
		return $this->rec_client( 1, ImportPace::REQUEST_TIMEOUT_SECONDS );
	}

	/**
	 * The background action of a login's engine calls (CON-268): §4 with
	 * marketing consent, then §7. Its client makes ONE attempt of at most
	 * LoginMerge::TIMEOUT_SECONDS per request; a failure that may pass later
	 * is queued again by the action itself, never waited out inside it.
	 */
	public function login_merge(): LoginMerge {
		$bootstrap = $this;

		return new LoginMerge(
			$this->rec_engine_settings(),
			static function () use ( $bootstrap ): RecEngineClient {
				return $bootstrap->rec_client( 1, LoginMerge::TIMEOUT_SECONDS );
			},
			$this->customer_payload_builder(),
			$this->profiling_consent()
		);
	}

	/**
	 * The shopper's storefront recommendations (§15). Its engine client makes
	 * ONE attempt with StorefrontRecommendations::TIMEOUT_SECONDS: a shopper
	 * waits for the cards, so the call never waits out a retry or a
	 * Retry-After.
	 */
	public function storefront_recommendations(): StorefrontRecommendations {
		$bootstrap = $this;

		return new StorefrontRecommendations(
			$this->rec_engine_settings(),
			$this->profiling_consent(),
			static function () use ( $bootstrap ): RecEngineClient {
				return $bootstrap->rec_client( 1, StorefrontRecommendations::TIMEOUT_SECONDS );
			}
		);
	}

	/**
	 * "Notify me when it's back" (§6c, CON-360). Its §12 read runs in a
	 * shopper's background request: one attempt, StockAlerts::TIMEOUT_SECONDS.
	 * One per site, shared by the button, the account page and the route.
	 */
	public function stock_alerts(): StockAlerts {
		$site = get_current_blog_id();
		if ( ! isset( $this->stock_alerts[ $site ] ) ) {
			$bootstrap = $this;

			$this->stock_alerts[ $site ] = new StockAlerts(
				$this->rec_engine_settings(),
				$this->ingest_queue(),
				new StockAlertRequests(),
				$this->customer_scope(),
				static function () use ( $bootstrap ): RecEngineClient {
					return $bootstrap->rec_client( 1, StockAlerts::TIMEOUT_SECONDS );
				},
				$this->event_queue()
			);
		}

		return $this->stock_alerts[ $site ];
	}

	/** The hand-over of the store's own back-in-stock requests to Campaign Intelligence (CON-515). */
	public function stock_alert_hand_over(): StockAlertHandOver {
		return new StockAlertHandOver( $this->rec_engine_settings(), $this->ingest_queue(), new StockAlertRequests() );
	}

	public function stock_alert_button(): StockAlertButton {
		return new StockAlertButton( $this->stock_alerts() );
	}

	public function stock_alert_flusher(): StockAlertFlusher {
		$bootstrap = $this;

		return new StockAlertFlusher(
			$this->ingest_queue(),
			$this->customer_payload_builder(),
			new StockAlertRequests(),
			$this->rec_engine_settings(),
			static function () use ( $bootstrap ): RecEngineClient {
				return $bootstrap->rec_client();
			}
		);
	}

	/**
	 * Profiling-consent enforcement ((a).0/.1). The Smaily-client factory returns
	 * a client only once the email wizard is finished — an un-set-up store has
	 * no contact to read consent from. The contact is read in the account
	 * contact sync keeps it in (ContactAccount, CON-472).
	 */
	public function profiling_consent(): ProfilingConsent {
		$bootstrap = $this;

		return new ProfilingConsent(
			$this->rec_engine_settings(),
			static function ( string $account_key ) use ( $bootstrap ): ?Client {
				if ( ! SetupState::completed() ) {
					return null;
				}
				return $bootstrap->smaily_client( $account_key );
			},
			$this->privacy_requests(),
			static function ( string $email ): string {
				return ( new ContactAccount() )->for_email( $email );
			},
			static function ( string $account_key ): array {
				return ( new ContactAccount() )->other_accounts( $account_key );
			}
		);
	}

	/**
	 * The engine's privacy requests (§9, §10), queued and sent from their
	 * own action within the engine's limit (CON-431). Its client makes ONE
	 * attempt of at most PrivacyRequests::TIMEOUT_SECONDS: a 429 or a failure
	 * parks the request in the queue, never a wait inside the run.
	 */
	public function privacy_requests(): PrivacyRequests {
		$bootstrap = $this;

		return new PrivacyRequests(
			$this->ingest_queue(),
			$this->rec_engine_settings(),
			static function () use ( $bootstrap ): RecEngineClient {
				return $bootstrap->rec_client( 1, PrivacyRequests::TIMEOUT_SECONDS );
			}
		);
	}

	public function ingest_flusher(): IngestFlusher {
		if ( $this->ingest_flusher === null ) {
			$bootstrap            = $this;
			$this->ingest_flusher = new IngestFlusher(
				$this->ingest_queue(),
				$this->catalog_payload_builder(),
				$this->rec_engine_settings(),
				static function () use ( $bootstrap ): RecEngineClient {
					return $bootstrap->rec_client();
				}
			);
		}

		return $this->ingest_flusher;
	}

	public function catalog_remove_flusher(): CatalogRemoveFlusher {
		if ( $this->catalog_remove_flusher === null ) {
			$bootstrap                    = $this;
			$this->catalog_remove_flusher = new CatalogRemoveFlusher(
				$this->ingest_queue(),
				$this->rec_engine_settings(),
				static function () use ( $bootstrap ): RecEngineClient {
					return $bootstrap->rec_client();
				}
			);
		}

		return $this->catalog_remove_flusher;
	}

	/**
	 * The nightly §3c manifest, built on the products import's own
	 * enumeration so its keys match the catalog sync's.
	 */
	public function catalog_manifest(): CatalogManifest {
		$bootstrap = $this;

		return new CatalogManifest(
			$this->ingest_queue(),
			$this->rec_engine_settings(),
			static function () use ( $bootstrap ): RecEngineClient {
				return $bootstrap->rec_client( 2, CatalogManifest::TIMEOUT_SECONDS );
			},
			$this->catalog_backfill_job()
		);
	}

	public function customer_payload_builder(): CustomerPayloadBuilder {
		if ( $this->customer_builder === null ) {
			$this->customer_builder = new CustomerPayloadBuilder( null, $this->member_price_groups() );
		}

		return $this->customer_builder;
	}

	/**
	 * The one WooCommerce Memberships price-group reader (CON-382) both
	 * payload builders share, so they read the plans once.
	 */
	public function member_price_groups(): MemberPriceGroups {
		if ( $this->member_price_groups === null ) {
			$this->member_price_groups = new MemberPriceGroups();
		}

		return $this->member_price_groups;
	}

	public function customer_flusher(): CustomerFlusher {
		if ( $this->customer_flusher === null ) {
			$bootstrap              = $this;
			$this->customer_flusher = new CustomerFlusher(
				$this->ingest_queue(),
				$this->customer_payload_builder(),
				$this->rec_engine_settings(),
				static function () use ( $bootstrap ): RecEngineClient {
					return $bootstrap->rec_client();
				}
			);
		}

		return $this->customer_flusher;
	}

	public function order_payload_builder(): OrderPayloadBuilder {
		if ( $this->order_builder === null ) {
			$this->order_builder = new OrderPayloadBuilder();
		}

		return $this->order_builder;
	}

	public function order_flusher(): OrderFlusher {
		if ( $this->order_flusher === null ) {
			$bootstrap           = $this;
			$this->order_flusher = new OrderFlusher(
				$this->ingest_queue(),
				$this->order_payload_builder(),
				$this->rec_engine_settings(),
				static function () use ( $bootstrap ): RecEngineClient {
					return $bootstrap->rec_client();
				}
			);
		}

		return $this->order_flusher;
	}

	public function automation_router(): AutomationRouter {
		if ( $this->automation_router === null ) {
			$bootstrap               = $this;
			$this->automation_router = new AutomationRouter(
				$this->workflow_resolver(),
				static function ( string $account_key ) use ( $bootstrap ): Client {
					return $bootstrap->smaily_client( $account_key );
				}
			);
		}

		return $this->automation_router;
	}

	/**
	 * PRO-1504 Stage 2 — the full send-gate (enablement + per-trigger toggle
	 * + mapping row + transactional-account credentials), shared by the WC
	 * hook handler and the native-WC-email suppression filters.
	 */
	public function transactional_gate(): TransactionalGate {
		if ( $this->transactional_gate === null ) {
			$this->transactional_gate = new TransactionalGate( $this->credentials(), $this->workflow_resolver() );
		}

		return $this->transactional_gate;
	}

	/**
	 * What the order/shipping confirmation cards show (PRO-4091) — read
	 * from the same gate the send uses.
	 */
	public function transactional_status(): TransactionalStatus {
		return new TransactionalStatus( $this->transactional_gate() );
	}

	public function transactional_suppression(): TransactionalSuppression {
		if ( $this->transactional_suppression === null ) {
			$this->transactional_suppression = new TransactionalSuppression( $this->transactional_gate() );
		}

		return $this->transactional_suppression;
	}

	public function transactional_flusher(): TransactionalFlusher {
		if ( $this->transactional_flusher === null ) {
			$bootstrap                   = $this;
			$this->transactional_flusher = new TransactionalFlusher(
				$this->event_queue(),
				static function ( string $account_key ) use ( $bootstrap ): Client {
					return $bootstrap->smaily_client( $account_key );
				},
				$this->transactional_gate(),
				new TransactionalPayloadBuilder()
			);
		}

		return $this->transactional_flusher;
	}

	/**
	 * The Event Log's "Send again" service (PRO-2324) — the same gate,
	 * payload builder and flusher a FIRST confirmation goes through, so the
	 * REST route never has to rebuild that triple itself.
	 */
	public function transactional_resend(): TransactionalResend {
		if ( $this->transactional_resend === null ) {
			$this->transactional_resend = new TransactionalResend(
				$this->transactional_gate(),
				new TransactionalPayloadBuilder(),
				$this->transactional_flusher()
			);
		}

		return $this->transactional_resend;
	}

	/**
	 * The installation report to Smaily's subscription service (CON-290) —
	 * one per request, built on first use.
	 */
	public function installation_report(): InstallationReport {
		if ( $this->installation_report === null ) {
			$this->installation_report = new InstallationReport();
		}

		return $this->installation_report;
	}

	// ---------------------------------------------------------------
	// Test seams — production code never calls set_*() directly. They
	// exist so PHPUnit can inject doubles into the singleton without
	// having to rebuild the entire graph through Reflection.
	// ---------------------------------------------------------------

	public function set_event_queue( EventQueue $queue ): void {
		$this->event_queue  = $queue;
		$this->flusher      = null; // rebuild with the new queue on next call
		$this->cart_flusher = null;
		$this->cart_sweeper = null;
	}

	public function set_cart_session_store( CartSessionStore $store ): void {
		$this->cart_store   = $store;
		$this->cart_sweeper = null; // rebuild with the new store on next call
	}

	public function set_ingest_queue( IngestQueue $queue ): void {
		$this->ingest_queue   = $queue;
		$this->ingest_flusher = null; // rebuild with the new queue on next call
	}

	public function set_rec_engine_settings( RecEngineSettings $settings ): void {
		$this->rec_settings   = $settings;
		$this->ingest_flusher = null;
	}

	public function set_workflow_resolver( WorkflowResolverInterface $resolver ): void {
		$this->resolver          = $resolver;
		$this->automation_router = null; // re-build with new resolver on next call
	}

	public function set_credentials( Credentials $credentials ): void {
		$this->credentials    = $credentials;
		$this->smaily_clients = array();
	}

	/**
	 * Reset the singleton — only intended for tests. Production code keeps
	 * the same Bootstrap instance for the lifetime of a request.
	 */
	public static function reset_for_tests(): void {
		self::$instance = null;
	}

	private function __construct() {
		// Use Bootstrap::instance() instead of constructing directly.
	}
}
