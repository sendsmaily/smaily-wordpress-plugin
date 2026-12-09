<?php
/**
 * Declarative registry of every REST endpoint the plugin exposes.
 *
 * @package Smaily\Connect\REST
 */

declare(strict_types=1);

namespace Smaily\Connect\REST;

defined( 'ABSPATH' ) || exit;

use Smaily\Connect\Bootstrap;
use Smaily\Connect\DB\LegacyOrderDateIndex;
use Smaily\Connect\Integrations\WooCommerce\HookHandler;
use Smaily\Connect\Integrations\WooCommerce\LandingCapture;
use Smaily\Connect\Integrations\WooCommerce\StorefrontRecommendations;
use Smaily\Connect\Report\InstallationReport;
use Smaily\Connect\Report\ReportBuilder;
use Smaily\Connect\Settings\CredentialSet;
use Smaily\Connect\Settings\EmailDesignWorkflows;
use Smaily\Connect\Settings\RecEngineSettings;
use Smaily\Connect\Smaily\BackfillJobInterface;
use Smaily\Connect\Smaily\Client;
use Smaily\Connect\Smaily\RecEngine\Backfill\ImportsOnConnect;
use Smaily\Connect\Smaily\RecEngine\Client as RecEngineClient;
use Smaily\Connect\Smaily\RecEngine\SetupExchange;
use Smaily\Connect\Smaily\TransactionalResend;

/**
 * One source of truth for the plugin's `/wp-json/smaily-connect/v1/*`
 * route surface. Both Bootstrap::register_rest_endpoints() and the
 * Integration\RestRouteRegistrationTest read from this class — adding
 * an endpoint without wiring it into the loop becomes a structural
 * impossibility (no parallel registration path exists).
 *
 * Why a dedicated class instead of an inline array inside Bootstrap:
 *
 *   1. The integration test needs access to the expected-route list
 *      without booting the full plugin (it asserts what `rest_get_server()`
 *      reports against the SAME list Bootstrap uses to register). Pulling
 *      the list into a small class lets the test import it directly.
 *
 *   2. Faas 3 adds ~9 rec-engine endpoints (RECENGINE_API_CONTRACT.md
 *      §7) — without this consolidation each new endpoint would mean
 *      a new line inside register_rest_endpoints(), a new register()
 *      call, and a separate doc-grep for "did we wire it?" The
 *      sub-PR 2.H backfill regression that Erkki hit on staging was
 *      exactly this class of bug: BackfillEndpoint existed but
 *      Bootstrap had silently dropped it from the array during a
 *      constructor-throws refactor.
 *
 *   3. Endpoint objects build with different constructor signatures
 *      (some take Bootstrap services, some are plain). The factory
 *      below keeps that wiring co-located with the route declaration,
 *      so a reviewer looking at "what does /workflows need?" sees the
 *      `WorkflowsEndpoint(...)` constructor right next to the
 *      `/workflows` route declaration.
 */
final class EndpointRegistry {

	/**
	 * Build every endpoint object the plugin exposes, wired with the
	 * Bootstrap-provided services they need at construction.
	 *
	 * Called once per request from Bootstrap::register_rest_endpoints()
	 * inside the `rest_api_init` hook. Each returned object MUST have
	 * a public `register(): void` method that calls register_rest_route.
	 *
	 * @return array<int, object>
	 */
	public static function endpoints( Bootstrap $bootstrap ): array {
		return array(
			new TestConnectionEndpoint(),
			new BackfillEndpoint(
				static function ( string $job_type ) use ( $bootstrap ): ?BackfillJobInterface {
					// One dispatch for all job types (contacts + rec-engine),
					// shared with Bootstrap::on_backfill_tick.
					return $bootstrap->make_backfill_job( $job_type );
				},
				// A cancelled Campaign Intelligence import ends the imports a
				// connection started one after another (CON-247).
				static function (): void {
					ImportsOnConnect::forget();
				},
				// The Orders card's Import now sends the order history again:
				// a new §25 history import, begun before the run starts
				// (CON-248). Products and Customers start none.
				static function ( string $job_type ) use ( $bootstrap ): void {
					if ( $job_type === 'orders' ) {
						$bootstrap->history_progress()->begin( time() );
					}
				},
				// The Orders card's bar for the part being sent (CON-248).
				static function ( array $row ) use ( $bootstrap ): ?array {
					return $bootstrap->history_progress()->card( $row );
				}
			),
			new WorkflowsEndpoint(
				$bootstrap->credentials(),
				static function ( string $subdomain, string $username, string $password ): Client {
					return new Client( $subdomain, $username, $password );
				}
			),
			new SettingsEndpoint(
				// A save answers with the confirmation cards' fresh status
				// lines (PRO-4091), so the screen doesn't show the old one.
				static function () use ( $bootstrap ): array {
					return $bootstrap->transactional_status()->snapshot();
				},
				// A save is reported to Smaily's subscription service
				// (CON-290). Built on demand, like the resend below.
				static function () use ( $bootstrap ): InstallationReport {
					return $bootstrap->installation_report();
				}
			),
			new EventsEndpoint(
				// "Send again" (PRO-2324) runs the same gate + payload
				// builder a first confirmation does. Built on demand: the
				// Event Log's read routes are the common case and must not
				// pay for the transactional graph on every rest_api_init.
				static function () use ( $bootstrap ): TransactionalResend {
					return $bootstrap->transactional_resend();
				}
			),
			new RecEngineEndpoint(
				new RecEngineSettings(),
				static function (): SetupExchange {
					return new SetupExchange();
				},
				static function ( string $api_key, string $base_url ): RecEngineClient {
					return new RecEngineClient( $api_key, $base_url );
				},
				// Connecting starts the catalog, customers and orders imports,
				// one after another (CON-247; the catalog first, held back —
				// PRO-3743), through the jobs the "Import now" buttons start.
				// It also schedules the legacy posts-table index (CON-259) —
				// only the action; the ALTER runs in the background, usually
				// before the orders import reaches its first page.
				static function () use ( $bootstrap ): bool {
					$started = $bootstrap->imports_on_connect()->start();
					( new LegacyOrderDateIndex() )->ensure_scheduled();
					return $started;
				},
				// Connecting is a setup save the report tells, and a
				// disconnect sends `disconnected` (CON-290). Built on demand.
				static function () use ( $bootstrap ): InstallationReport {
					return $bootstrap->installation_report();
				}
			),
			new AutomationsEndpoint(
				new RecEngineSettings(),
				// Unlike the ping factory above, this one carries the stored
				// ENDPOINTS MAP — the automations URLs prefer the engine's
				// `automations_*` map keys (fallback PATH_* constants cover
				// pre-v1.1.0 connections whose map lacks them).
				static function ( string $api_key, string $base_url, array $endpoints ): RecEngineClient {
					return new RecEngineClient( $api_key, $base_url, $endpoints );
				}
			),
			// An automation's "Send test email" and "Test mode" switch
			// (CON-455, contract §19–§20). One attempt: a retried §19 502
			// could send a second email.
			new AutomationSendsEndpoint(
				new RecEngineSettings(),
				static function ( string $api_key, string $base_url, array $endpoints ): RecEngineClient {
					return new RecEngineClient( $api_key, $base_url, $endpoints, 1 );
				}
			),
			new EmailDesignsEndpoint(
				new RecEngineSettings(),
				new EmailDesignWorkflows(),
				// One attempt: the admin waits on this request, so an engine
				// Retry-After (the design link's 10 per minute) must not hold it.
				static function ( string $api_key, string $base_url, array $endpoints ): RecEngineClient {
					return new RecEngineClient( $api_key, $base_url, $endpoints, 1 );
				}
			),
			// "Open Campaign Intelligence" (CON-228, contract §24). One call
			// per press: console_entry() is the Client's single-attempt mode.
			new ConsoleEntryEndpoint(
				new RecEngineSettings(),
				static function ( string $api_key, string $base_url, array $endpoints ): RecEngineClient {
					return new RecEngineClient( $api_key, $base_url, $endpoints, 1 );
				}
			),
			// "Try Intelligence free" (CON-175, contract §21): the start with
			// the main Smaily account's login, from the server only. One
			// key-less attempt on the engine host; the token it leads to goes
			// through the setup-exchange route above.
			new OnboardingEndpoint(
				new RecEngineSettings(),
				static function (): ?CredentialSet {
					return ( new ReportBuilder() )->main_credentials();
				},
				static function (): RecEngineClient {
					return new RecEngineClient( '', OnboardingEndpoint::ENGINE_BASE_URL, array(), 1, new RecEngineSettings(), OnboardingEndpoint::START_TIMEOUT_SECONDS );
				}
			),
			new BeaconEndpoint(
				new RecEngineSettings(),
				static function ( string $api_key, string $base_url ): RecEngineClient {
					return new RecEngineClient( $api_key, $base_url );
				},
				// (a).1: the beacon's profiling gate — drop browse events for an
				// opted-out known contact before they reach the engine.
				$bootstrap->profiling_consent()
			),
			new RecommendationsEndpoint(
				new RecEngineSettings(),
				static function () use ( $bootstrap ): StorefrontRecommendations {
					return $bootstrap->storefront_recommendations();
				}
			),
			new LandEndpoint(
				new RecEngineSettings(),
				new LandingCapture( new RecEngineSettings() )
			),
			// The public "Notify me when it's back" route (CON-360).
			new StockAlertEndpoint( $bootstrap->stock_alerts(), $bootstrap->stock_alert_button() ),
			// The public newsletter signup the store's forms post to (CON-478).
			new SignupEndpoint(
				static function () use ( $bootstrap ): bool {
					return $bootstrap->credentials()->has_default();
				},
				static function ( string $email, string $name, string $language, array $fields ) use ( $bootstrap ): bool {
					return ( new HookHandler( $bootstrap->event_queue() ) )->enqueue_form_signup( $email, $name, $language, $fields );
				}
			),
			// Closing the Campaign Intelligence banner on top of Settings (CON-350).
			new NoticesEndpoint(),
			// The Dashboard's state (CON-464): local queue counts and the
			// health check's stored state — no engine or Smaily call.
			new DashboardEndpoint( new RecEngineSettings() ),
			// The order fields the transactional emails can carry (CON-501).
			new TransactionalOrderFieldsEndpoint(),
		);
	}

	/**
	 * The route surface this plugin guarantees, expressed as
	 * (HTTP method, namespaced path) pairs.
	 *
	 * Integration\RestRouteRegistrationTest reads this and asserts the
	 * live `rest_get_server()->get_routes()` map exposes every pair.
	 * It is intentional that this list is HAND-WRITTEN rather than
	 * derived from endpoints() — a hand-written list catches the case
	 * where an endpoint class exists but its register() method has a
	 * typo in the route string (a derivation would silently match the
	 * typo'd actual route).
	 *
	 * @return array<int, array{method: string, path: string}>
	 */
	public static function expected_routes(): array {
		return array(
			array(
				'method' => 'POST',
				'path'   => '/test-smaily',
			),
			array(
				'method' => 'POST',
				'path'   => '/backfill/start',
			),
			array(
				'method' => 'GET',
				'path'   => '/backfill/status',
			),
			array(
				'method' => 'POST',
				'path'   => '/backfill/cancel',
			),
			array(
				'method' => 'GET',
				'path'   => '/workflows',
			),
			array(
				'method' => 'POST',
				'path'   => '/settings',
			),
			// Event Log (F3-44). These three shipped with EventsEndpoint but
			// were missing here until PRO-1258 — the registration test
			// under-covered them (an accidental removal wouldn't have failed).
			array(
				'method' => 'GET',
				'path'   => '/events',
			),
			array(
				'method' => 'GET',
				'path'   => '/events/detail',
			),
			array(
				'method' => 'POST',
				'path'   => '/events/retry',
			),
			array(
				'method' => 'POST',
				'path'   => '/events/resend',
			),
			array(
				'method' => 'POST',
				'path'   => '/rec-engine/setup-exchange',
			),
			array(
				'method' => 'POST',
				'path'   => '/rec-engine/ping',
			),
			array(
				'method' => 'POST',
				'path'   => '/rec-engine/disconnect',
			),
			array(
				'method' => 'GET',
				'path'   => '/rec-engine/automations/catalog',
			),
			array(
				'method' => 'GET',
				'path'   => '/rec-engine/automations/config',
			),
			array(
				'method' => 'PUT',
				'path'   => '/rec-engine/automations/config',
			),
			// "Edit design" on the email cards (CON-173, contract §22–§23).
			array(
				'method' => 'GET',
				'path'   => '/rec-engine/emails/designs',
			),
			array(
				'method' => 'POST',
				'path'   => '/rec-engine/emails/design-link',
			),
			// "Open Campaign Intelligence" (CON-228, contract §24). POST only.
			array(
				'method' => 'POST',
				'path'   => '/rec-engine/console-entry',
			),
			array(
				'method' => 'GET',
				'path'   => '/rec-engine/onboarding/status',
			),
			array(
				'method' => 'POST',
				'path'   => '/rec-engine/onboarding/start',
			),
			// The public browse-beacon proxy. Registered unconditionally; the
			// gate (connected + browse-tracking on) lives in the handler, which
			// 404s when disabled (BeaconEndpoint hard-gates before any work).
			// Path is `/relay`, not `/beacon` — the latter trips ad-block filter
			// lists and was blocked for real users (F3-41).
			array(
				'method' => 'POST',
				'path'   => '/relay',
			),
			// The public storefront recommendations the block's script asks
			// for (PRO-3835). Gated in the handler like /relay.
			array(
				'method' => 'GET',
				'path'   => '/recommendations',
			),
			// The public campaign-click landing the storefront scripts post
			// to, so the server sets the attribution cookies (CON-250).
			array(
				'method' => 'POST',
				'path'   => '/land',
			),
			// The public newsletter signup the store's forms post to (CON-478).
			array(
				'method' => 'POST',
				'path'   => '/signup',
			),
			// The public "Notify me when it's back" route (CON-360): the
			// shopper's state, and a request or a cancel. Gated in the handler.
			array(
				'method' => 'GET',
				'path'   => '/stock-alert',
			),
			array(
				'method' => 'POST',
				'path'   => '/stock-alert',
			),
			// Closing the Campaign Intelligence banner on top of Settings (CON-350).
			array(
				'method' => 'POST',
				'path'   => '/notices/dismiss',
			),
			// The Dashboard's state (CON-464).
			array(
				'method' => 'GET',
				'path'   => '/dashboard',
			),
			array(
				'method' => 'GET',
				'path'   => '/transactional/order-fields',
			),
		);
	}

	private function __construct() {
		// Static-only registry.
	}
}
