<?php
/**
 * REST endpoint persisting Settings tab payloads.
 *
 * @package Smaily\Connect\REST
 */

declare(strict_types=1);

namespace Smaily\Connect\REST;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQLPlaceholders.UnquotedComplexPlaceholder, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin tables: interpolated values are $wpdb->prepare()d (dynamic IN() lists build placeholder strings); object-cache is N/A for a write-through queue / cleanup / DDL path.

use Smaily\Connect\Constants;
use Smaily\Connect\Integrations\WooCommerce\AutomationDiscount;
use Smaily\Connect\Integrations\WooCommerce\LegacyHookBridge;
use Smaily\Connect\Report\InstallationReport;
use Smaily\Connect\Report\ReportBuilder;
use Smaily\Connect\Settings\Credentials;
use Smaily\Connect\Settings\SetupState;
use Smaily\Connect\Settings\Subdomain;
use Smaily\Connect\Smaily\CartAbandonmentSweeper;
use Smaily\Connect\Smaily\ContactSyncMode;
use Smaily\Connect\Smaily\RecEngine\StockAlerts;
use Smaily\Connect\Smaily\TransactionalGate;
use Smaily\Connect\Smaily\TransactionalOrderFields;
use Smaily\Connect\Smaily\TransactionalPayloadBuilder;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

/**
 * `POST /wp-json/smaily-connect/v1/settings`
 *
 * Body:
 *   {
 *     "tab":  "connection" | "subscribers" | "woocommerce" | "recommendations",
 *     "data": { ...tab-specific payload }
 *   }
 *
 * Response:
 *   200 OK
 *   {
 *     "saved":  true,
 *     "errors": []
 *   }
 * — or —
 *   400 Bad Request
 *   {
 *     "saved":  false,
 *     "errors": [ { "field": "subdomain", "message": "Required" } ]
 *   }
 *
 * Each tab has its own validate + persist pair. Connection routes
 * credentials through the legacy Smaily_Connect\Includes\Options
 * writer (which handles encryption) so legacy code paths (CF7, Gutenberg
 * blocks) still see the same values; new BETA options live under the
 * smly_plus_* prefix and write straight via update_option.
 *
 * Auth: nonce + manage_options. Per-tab field sanitisation happens
 * inside each handler — we don't trust WP's args sanitize_callback alone
 * because the payload shape varies per tab.
 */
class SettingsEndpoint {

	public const ROUTE = '/settings';

	private const VALID_TABS = array( 'connection', 'subscribers', 'woocommerce', 'recommendations', 'finish' );

	private const LEGACY_OPTION_API_CREDENTIALS = 'smaily_connect_api_credentials';
	private const LEGACY_OPTION_SYNC_ENABLED    = ContactSyncMode::OPTION_SYNC_ENABLED;
	private const LEGACY_OPTION_SYNC_FIELDS     = 'smaily_connect_subscriber_sync_fields';
	private const LEGACY_OPTION_CHECKOUT_OPTIN  = 'smaily_connect_checkout_subscription_enabled';
	private const LEGACY_OPTION_CART_CUTOFF     = 'smaily_connect_abandoned_cart_cutoff';
	private const LEGACY_OPTION_CART_STATUS     = 'smaily_connect_abandoned_cart_status';

	/** The account key of the transactional Smaily account (PRO-1504). */
	private const TRANSACTIONAL_ACCOUNT_KEY = 'transactional';

	/**
	 * Automation-mapping trigger_type allowlist (PRO-1504). Rows outside
	 * this list are silently dropped from the replace, same as a row
	 * missing a required field — a garbage trigger_type can't otherwise
	 * reach {prefix}smly_plus_automation_mapping.
	 */
	private const VALID_TRIGGER_TYPES = array(
		'welcome',
		'first_order',
		'abandoned_cart',
		'stock_alert',
		'order_confirmation',
		'shipping_confirmation',
		'follow_up',
		'payment_reminder',
	);

	/**
	 * Builds the confirmation cards' status lines (PRO-4091) — null leaves
	 * them out of the answer.
	 *
	 * @var (callable(): array<string, mixed>)|null
	 */
	private $transactional_status;

	/**
	 * The installation report (CON-290), built on demand: a save schedules
	 * a snapshot, and a save that clears a Smaily account sends the
	 * `disconnected` event first. Null sends nothing.
	 *
	 * @var (callable(): InstallationReport)|null
	 */
	private $report_factory;

	/**
	 * @param (callable(): array<string, mixed>)|null $transactional_status See the property.
	 * @param (callable(): InstallationReport)|null   $report_factory       See the property.
	 */
	public function __construct( ?callable $transactional_status = null, ?callable $report_factory = null ) {
		$this->transactional_status = $transactional_status;
		$this->report_factory       = $report_factory;
	}

	public function register(): void {
		register_rest_route(
			Constants::REST_NAMESPACE,
			self::ROUTE,
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'handle' ),
				'permission_callback' => array( $this, 'permission_check' ),
				'args'                => array(
					'tab'  => array(
						'type'     => 'string',
						'required' => true,
					),
					'data' => array(
						'type'     => 'object',
						'required' => true,
					),
				),
			)
		);
	}

	/**
	 * @return bool|WP_Error
	 */
	public function permission_check( WP_REST_Request $request ) {
		if ( ! current_user_can( Constants::CAPABILITY ) ) {
			return new WP_Error(
				'smaily_connect_forbidden',
				__( 'You do not have permission to save Smaily Connect settings.', 'smaily-connect' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}

	public function handle( WP_REST_Request $request ): WP_REST_Response {
		$tab  = is_string( $request->get_param( 'tab' ) ) ? $request->get_param( 'tab' ) : '';
		$data = $request->get_param( 'data' );

		if ( ! in_array( $tab, self::VALID_TABS, true ) ) {
			return $this->error_response(
				array(
					array(
						'field'   => 'tab',
						'message' => __( 'Unknown settings tab.', 'smaily-connect' ),
					),
				),
				400
			);
		}

		if ( ! is_array( $data ) ) {
			return $this->error_response(
				array(
					array(
						'field'   => 'data',
						'message' => __( 'Payload must be an object.', 'smaily-connect' ),
					),
				),
				400
			);
		}

		switch ( $tab ) {
			case 'connection':
				$response = $this->save_connection( $data );
				break;
			case 'subscribers':
				$response = $this->save_subscribers( $data );
				break;
			case 'woocommerce':
				$response = $this->save_woocommerce( $data );
				break;
			case 'recommendations':
				$response = $this->save_recommendations( $data );
				break;
			case 'finish':
				$response = $this->save_finish();
				break;
			default:
				// Defensive — in_array() above forbids reaching here, but the
				// switch needs a terminal arm for return-type narrowing.
				return $this->error_response( array(), 400 );
		}

		// A saved setup is reported in the background, a few minutes on
		// (CON-290) — never from this request.
		if ( $this->report_factory !== null && $response->get_status() === 200 ) {
			( $this->report_factory )()->setup_saved();
		}

		return $response;
	}

	/**
	 * Wizard-only pseudo-tab — flips the setup-completed flag after the
	 * merchant clicks Finish on Step 6.
	 *
	 * Every earlier step already persisted its own slice via Continue
	 * (sub-PR 2.H.18 save-on-Continue flow). This call carries no
	 * payload; the only side-effect is the option write that the React
	 * boot reads next time the merchant lands on /wizard.
	 */
	private function save_finish(): WP_REST_Response {
		update_option( SetupState::OPTION_SETUP_COMPLETED, true );

		// P1 #1: hand contact sync to the new path. The gate (read on every
		// WooCommerce event) opens the moment the option above flips; strip
		// the legacy subscriber-sync hooks now so they're gone for the rest
		// of THIS request too. Bootstrap re-applies the strip on every later
		// request's `init` — the option, not this call, is what makes it
		// persist.
		LegacyHookBridge::deregister_subscriber_sync();

		return $this->success_response();
	}

	/**
	 * @param array<string, mixed> $data
	 */
	private function save_connection( array $data ): WP_REST_Response {
		$errors = array();

		$smaily       = isset( $data['smailyCredentials'] ) && is_array( $data['smailyCredentials'] )
			? $data['smailyCredentials']
			: array();
		$subdomain    = isset( $smaily['subdomain'] ) ? Subdomain::normalize( sanitize_text_field( (string) $smaily['subdomain'] ) ) : '';
		$username     = isset( $smaily['username'] ) ? sanitize_text_field( (string) $smaily['username'] ) : '';
		$password     = isset( $smaily['password'] ) ? (string) $smaily['password'] : '';
		$mode_raw     = isset( $data['multilingualMode'] ) ? (string) $data['multilingualMode'] : 'single';
		$valid_modes  = array( 'single', 'A', 'B', 'C' );
		$multilingual = in_array( $mode_raw, $valid_modes, true ) ? $mode_raw : 'single';

		if ( $subdomain === '' || $username === '' ) {
			$errors[] = array(
				'field'   => 'subdomain',
				'message' => __( 'Subdomain + username are required.', 'smaily-connect' ),
			);
		} elseif ( ! Subdomain::is_plain( $subdomain ) ) {
			$errors[] = array(
				'field'   => 'subdomain',
				'message' => Subdomain::refusal(),
			);
		}

		// Mode A per-language credentials, checked before anything is written.
		$per_language = array();
		$accounts     = isset( $data['perLanguageAccounts'] ) && is_array( $data['perLanguageAccounts'] )
			? $data['perLanguageAccounts']
			: array();
		foreach ( $accounts as $account ) {
			if ( ! is_array( $account ) ) {
				continue;
			}
			$account_key = isset( $account['accountKey'] ) ? sanitize_key( (string) $account['accountKey'] ) : '';
			if ( $account_key === '' ) {
				continue;
			}
			$creds                        = isset( $account['credentials'] ) && is_array( $account['credentials'] )
				? $account['credentials']
				: array();
			$per_language[ $account_key ] = array(
				isset( $creds['subdomain'] ) ? Subdomain::normalize( sanitize_text_field( (string) $creds['subdomain'] ) ) : '',
				isset( $creds['username'] ) ? sanitize_text_field( (string) $creds['username'] ) : '',
				isset( $creds['password'] ) ? (string) $creds['password'] : '',
			);
			if ( $per_language[ $account_key ][0] !== '' && ! Subdomain::is_plain( $per_language[ $account_key ][0] ) ) {
				$errors[] = array(
					'field'   => 'perLanguageAccounts.' . $account_key . '.subdomain',
					'message' => Subdomain::refusal(),
				);
			}
		}

		$transactional           = isset( $data['transactionalCredentials'] ) && is_array( $data['transactionalCredentials'] )
			? $data['transactionalCredentials']
			: array();
		$transactional_subdomain = isset( $transactional['subdomain'] ) ? Subdomain::normalize( sanitize_text_field( (string) $transactional['subdomain'] ) ) : '';
		if ( $transactional_subdomain !== '' && ! Subdomain::is_plain( $transactional_subdomain ) ) {
			$errors[] = array(
				'field'   => 'transactionalCredentials.subdomain',
				'message' => Subdomain::refusal(),
			);
		}

		if ( ! empty( $errors ) ) {
			return $this->error_response( $errors, 400 );
		}

		// CON-431: a workflow belongs to the Smaily account it was picked
		// from. Read what is stored before this save replaces it.
		$replaced = array();
		if ( $this->replaces_account( self::LEGACY_OPTION_API_CREDENTIALS, $subdomain ) ) {
			$replaced[] = Credentials::DEFAULT_ACCOUNT_KEY;
		}
		foreach ( $per_language as $account_key => $creds ) {
			if ( $this->replaces_account( Credentials::PHASE2_OPTION_PREFIX . $account_key, $creds[0] ) ) {
				$replaced[] = (string) $account_key;
			}
		}
		if ( $this->replaces_account( Credentials::PHASE2_OPTION_PREFIX . self::TRANSACTIONAL_ACCOUNT_KEY, $transactional_subdomain ) ) {
			$replaced[] = self::TRANSACTIONAL_ACCOUNT_KEY;
		}
		$leaves_mode_a = get_option( 'smly_plus_multilingual_mode', 'single' ) === 'A' && $multilingual !== 'A';

		$this->report_cleared_accounts( $data );

		$this->persist_credentials( self::LEGACY_OPTION_API_CREDENTIALS, $subdomain, $username, $password, $this->main_password_option( $multilingual, $subdomain, $username, $password, $per_language ) );

		// Sub-PR 2.H.15 — mark the default account as verified.
		//
		// The Settings UI only fires Save after a successful "Test
		// connection" round-trip; reaching this code path implies the
		// merchant just demonstrated that these credentials authenticate.
		// We persist that fact so hydrate.ts can re-render the
		// "✓ Connected" view on next page load and skip the forced
		// password re-entry that previously blocked second wizard
		// passes (Erkki couldn't even complete a re-walkthrough without
		// minting a fresh Smaily API user).
		update_option( 'smly_plus_default_connection_verified', true );

		update_option( 'smly_plus_multilingual_mode', $multilingual );

		foreach ( $per_language as $account_key => $creds ) {
			$this->persist_credentials(
				Credentials::PHASE2_OPTION_PREFIX . $account_key,
				$creds[0],
				$creds[1],
				$creds[2]
			);
		}

		$fallback_key = isset( $data['defaultFallbackAccountKey'] )
			? sanitize_key( (string) $data['defaultFallbackAccountKey'] )
			: 'default';
		update_option( 'smly_plus_default_fallback_account', $fallback_key );

		$this->save_transactional_account( $data, $transactional_subdomain );

		return $this->success_response( array( 'workflowsRemoved' => $this->remove_workflows( $replaced, $leaves_mode_a ) ) );
	}

	/**
	 * Where an empty main-account password is kept from (CON-446). In the
	 * account-per-language mode the main account is the fallback language
	 * account (CON-441), and after a reload that account's password is not
	 * in the browser: the main account then keeps the password stored for
	 * the language account it names, not the one it held before. Otherwise
	 * the main account's own option.
	 *
	 * @param array<string, array{0: string, 1: string, 2: string}> $per_language
	 */
	private function main_password_option( string $mode, string $subdomain, string $username, string $password, array $per_language ): string {
		if ( $password !== '' || $mode !== 'A' ) {
			return self::LEGACY_OPTION_API_CREDENTIALS;
		}

		foreach ( $per_language as $account_key => $creds ) {
			$option = Credentials::PHASE2_OPTION_PREFIX . $account_key;
			$stored = get_option( $option, array() );
			if ( $creds[0] === $subdomain && $creds[1] === $username && $creds[2] === ''
				&& is_array( $stored ) && isset( $stored['password'] ) && (string) $stored['password'] !== '' ) {
				return $option;
			}
		}

		return self::LEGACY_OPTION_API_CREDENTIALS;
	}

	/**
	 * Whether this save puts another Smaily account in the place of the one
	 * stored under $option_key: one with a subdomain is stored, and the new
	 * subdomain is another one (an empty one included). Another API user of
	 * the same subdomain is the same account — it lists the same workflows.
	 */
	private function replaces_account( string $option_key, string $subdomain ): bool {
		$stored = get_option( $option_key, array() );
		$stored = is_array( $stored ) && isset( $stored['subdomain'] ) ? Subdomain::normalize( (string) $stored['subdomain'] ) : '';

		return $stored !== '' && $stored !== $subdomain;
	}

	/**
	 * Removes the workflows picked from a replaced Smaily account (CON-431):
	 * the automation-mapping rows of each replaced account key, and with
	 * $language_accounts (the save left the account-per-language mode) the
	 * rows of every language account. The automations concerned then send
	 * nothing — the send path skips them as `no_workflow` — until the
	 * merchant picks a workflow of the new account. A replaced default
	 * account also drops the abandoned-cart reminder's legacy autoresponder
	 * id, the reminder's fallback workflow from before the mapping table.
	 *
	 * @param string[] $account_keys
	 *
	 * @return string[] The account keys that had a workflow removed.
	 */
	private function remove_workflows( array $account_keys, bool $language_accounts ): array {
		$removed = array();

		if ( in_array( Credentials::DEFAULT_ACCOUNT_KEY, $account_keys, true ) ) {
			$cart = \Smaily_Connect\Includes\Options::abandoned_cart_status();
			if ( $cart['autoresponder_id'] > 0 ) {
				update_option(
					self::LEGACY_OPTION_CART_STATUS,
					array(
						'enabled'          => $cart['enabled'],
						'autoresponder_id' => 0,
					)
				);
				$removed[] = Credentials::DEFAULT_ACCOUNT_KEY;
			}
		}

		if ( $account_keys === array() && ! $language_accounts ) {
			return $removed;
		}

		global $wpdb;
		$table = $wpdb->prefix . 'smly_plus_automation_mapping';

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		foreach ( $account_keys as $account_key ) {
			if ( (int) $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE account_key = %s", $account_key ) ) > 0 ) {
				$removed[] = $account_key;
			}
		}

		if ( $language_accounts ) {
			$keys = $wpdb->get_col(
				$wpdb->prepare( "SELECT DISTINCT account_key FROM {$table} WHERE account_key NOT IN ( %s, %s )", Credentials::DEFAULT_ACCOUNT_KEY, self::TRANSACTIONAL_ACCOUNT_KEY )
			);
			if ( is_array( $keys ) && $keys !== array() ) {
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE account_key NOT IN ( %s, %s )", Credentials::DEFAULT_ACCOUNT_KEY, self::TRANSACTIONAL_ACCOUNT_KEY ) );
				$removed = array_merge( $removed, array_map( 'strval', $keys ) );
			}
		}
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		return array_values( array_unique( $removed ) );
	}

	/**
	 * The `disconnected` installation report (CON-290), sent BEFORE this save
	 * clears a connected Smaily account: a language account or the
	 * Transactional account whose subdomain or username the payload empties.
	 * The default account cannot be cleared here (it is required above).
	 *
	 * @param array<string, mixed> $data
	 */
	private function report_cleared_accounts( array $data ): void {
		if ( $this->report_factory === null ) {
			return;
		}

		$incoming = array();
		$accounts = isset( $data['perLanguageAccounts'] ) && is_array( $data['perLanguageAccounts'] ) ? $data['perLanguageAccounts'] : array();
		foreach ( $accounts as $account ) {
			if ( is_array( $account ) && isset( $account['accountKey'] ) ) {
				$incoming[ sanitize_key( (string) $account['accountKey'] ) ] = isset( $account['credentials'] ) && is_array( $account['credentials'] ) ? $account['credentials'] : array();
			}
		}
		$incoming['transactional'] = isset( $data['transactionalCredentials'] ) && is_array( $data['transactionalCredentials'] ) ? $data['transactionalCredentials'] : array();

		$credentials = new Credentials();
		$cleared     = array();
		foreach ( $incoming as $account_key => $creds ) {
			$stored = $account_key === '' ? null : $credentials->get( (string) $account_key );
			$empty  = ! isset( $creds['subdomain'], $creds['username'] ) || trim( (string) $creds['subdomain'] ) === '' || trim( (string) $creds['username'] ) === '';
			if ( $stored !== null && $stored->is_complete() && $empty ) {
				$cleared[] = (string) $account_key;
			}
		}

		if ( $cleared !== array() ) {
			( $this->report_factory )()->send_event( ReportBuilder::EVENT_DISCONNECTED, $cleared );
		}
	}

	/**
	 * @param array<string, mixed> $data
	 */
	private function save_subscribers( array $data ): WP_REST_Response {
		$sync_enabled   = ! empty( $data['subscriberSyncEnabled'] );
		$fields_raw     = isset( $data['syncFields'] ) && is_array( $data['syncFields'] ) ? $data['syncFields'] : array();
		$fields         = array_values(
			array_filter(
				array_map(
					static fn ( $f ): string => sanitize_key( (string) $f ),
					$fields_raw
				)
			)
		);
		$wp_optin       = ! empty( $data['wordpressSubscriptionCheckbox'] );
		$checkout_optin = ! empty( $data['checkoutSubscriptionCheckbox'] );

		// Contact-sync mode (F3-48) — validate the preset; an unknown value
		// falls back to the lawful-safe default rather than being stored.
		$mode = isset( $data['contactSyncMode'] ) ? sanitize_key( (string) $data['contactSyncMode'] ) : ContactSyncMode::DEFAULT_MODE;
		if ( ! ContactSyncMode::is_valid_mode( $mode ) ) {
			$mode = ContactSyncMode::DEFAULT_MODE;
		}
		$include_guests = ! empty( $data['includeGuests'] );
		// A browser holding a pre-PRO-1716 admin bundle still posts
		// `automationForceOptIn`. Nothing reads it: the save succeeds and the
		// retired option is never written again.

		/*
		 * Stored as '1' / '' — the on-disk shape the legacy settings page left
		 * behind, and the only one that survives being saved OFF on a store
		 * that never saved it before: a missing option reads as false, so
		 * update_option( …, false ) concludes nothing changed and writes
		 * nothing at all, while this switch defaults to ON (PRO-1742). Every
		 * other flag here defaults to off, where losing the write is harmless.
		 */
		update_option( self::LEGACY_OPTION_SYNC_ENABLED, $sync_enabled ? '1' : '' );
		update_option( self::LEGACY_OPTION_SYNC_FIELDS, $fields );
		update_option( 'smly_plus_wordpress_subscription_checkbox', $wp_optin );
		update_option( self::LEGACY_OPTION_CHECKOUT_OPTIN, $checkout_optin );
		update_option( ContactSyncMode::OPTION_MODE, $mode );
		update_option( ContactSyncMode::OPTION_INCLUDE_GUESTS, $include_guests );

		return $this->success_response();
	}

	/**
	 * @param array<string, mixed> $data
	 */
	private function save_woocommerce( array $data ): WP_REST_Response {
		// The follow-up delay (PRO-4095) is checked before anything on the
		// tab is written, so a refused save changes nothing.
		$follow_up_delay = null;
		if ( array_key_exists( 'followUpDelayDays', $data ) ) {
			$follow_up_delay = TransactionalGate::delay_days_or_null( $data['followUpDelayDays'] );
			if ( $follow_up_delay === null ) {
				return $this->field_error(
					'followUpDelayDays',
					sprintf(
						/* translators: 1: the shortest delay in days, 2: the longest. */
						__( 'The follow-up email delay must be a whole number of days from %1$d to %2$d.', 'smaily-connect' ),
						TransactionalGate::FOLLOW_UP_DELAY_MIN,
						TransactionalGate::FOLLOW_UP_DELAY_MAX
					)
				);
			}
		}

		// The payment reminder's delay (CON-328), checked the same way.
		$payment_reminder_delay = null;
		if ( array_key_exists( 'paymentReminderDelayMinutes', $data ) ) {
			$payment_reminder_delay = TransactionalGate::delay_minutes_or_null( $data['paymentReminderDelayMinutes'] );
			if ( $payment_reminder_delay === null ) {
				return $this->field_error(
					'paymentReminderDelayMinutes',
					sprintf(
						/* translators: 1: the shortest delay in minutes, 2: the longest. */
						__( 'The payment reminder delay must be a whole number of minutes from %1$d to %2$d.', 'smaily-connect' ),
						TransactionalGate::PAYMENT_REMINDER_DELAY_MIN,
						TransactionalGate::PAYMENT_REMINDER_DELAY_MAX
					)
				);
			}
		}

		// The automations' discount codes (CON-199), checked the same way.
		$discounts = null;
		if ( array_key_exists( 'automationDiscounts', $data ) ) {
			$discounts = AutomationDiscount::from_request( $data['automationDiscounts'] );
			if ( $discounts === null ) {
				return $this->error_response(
					array(
						array(
							'field'   => 'automationDiscounts',
							'message' => sprintf(
								/* translators: 1: the shortest validity in days, 2: the longest. */
								__( 'A discount code must be valid for a whole number of days from %1$d to %2$d.', 'smaily-connect' ),
								AutomationDiscount::VALID_DAYS_MIN,
								AutomationDiscount::VALID_DAYS_MAX
							),
						),
					),
					400
				);
			}
		}

		// The abandoned-cart cutoff (CON-326): a cutoff as long as the cart's
		// lifetime never sends, so with the reminder on it is refused before
		// anything is written. With the reminder off the field is hidden, so a
		// cutoff over the limit blocks nothing: the stored one is left as it is.
		$cart        = ! empty( $data['abandonedCartEnabled'] );
		$cutoff      = isset( $data['abandonedCartCutoffMinutes'] ) ? (int) $data['abandonedCartCutoffMinutes'] : 30;
		$cutoff      = max( 10, $cutoff );
		$max_cutoff  = CartAbandonmentSweeper::max_cutoff_minutes();
		$cutoff_fits = $cutoff <= $max_cutoff;
		if ( $cart && ! $cutoff_fits ) {
			return $this->error_response(
				array(
					array(
						'field'   => 'abandonedCartCutoffMinutes',
						'message' => sprintf(
							/* translators: 1: the shortest cutoff in minutes, 2: the longest. */
							__( 'The abandoned-cart cutoff time must be from %1$d to %2$d minutes. A longer cutoff would send no reminder.', 'smaily-connect' ),
							10,
							$max_cutoff
						),
					),
				),
				400
			);
		}

		$welcome  = ! empty( $data['welcomeEnabled'] );
		$first    = ! empty( $data['firstOrderEnabled'] );
		$mappings = isset( $data['automationMappings'] ) && is_array( $data['automationMappings'] )
			? $data['automationMappings']
			: array();

		update_option( 'smly_plus_welcome_enabled', $welcome );
		update_option( 'smly_plus_first_order_enabled', $first );
		// The store's own back-in-stock email (CON-515), as '1' / '': an
		// unsaved option written false writes nothing.
		update_option( StockAlerts::OPTION_OWN, ! empty( $data['stockAlertOwnEnabled'] ) ? '1' : '' );
		// The "Notify me when it's back" button with Campaign Intelligence
		// (CON-360), on the engine's back-in-stock card since CON-530 —
		// the same option, written the same way. Only when the payload
		// carries it: a Settings page loaded before the update posts this tab
		// without it, and must not switch the button off.
		if ( array_key_exists( 'stockAlertButtonEnabled', $data ) ) {
			update_option( StockAlerts::OPTION_ENABLED, ! empty( $data['stockAlertButtonEnabled'] ) );
		}
		if ( $discounts !== null ) {
			update_option( AutomationDiscount::OPTION, $discounts );
		}

		/*
		 * The legacy cron pass reads this option as an ARRAY
		 * {enabled, autoresponder_id}. Until 3.4.3 this wrote the bare
		 * boolean — WordPress stores it as the string '1'/'' and every
		 * array-offset consumer fataled on PHP 8, on every 15-minute tick
		 * (F3-54, the Prike crash loop). Write the array shape and keep
		 * whatever autoresponder id an upgraded store still carries — the
		 * legacy pass uses it as the fallback when no automation-mapping
		 * row exists yet.
		 */
		$existing = \Smaily_Connect\Includes\Options::abandoned_cart_status();
		update_option(
			self::LEGACY_OPTION_CART_STATUS,
			array(
				'enabled'          => $cart,
				'autoresponder_id' => $existing['autoresponder_id'],
			)
		);
		if ( $cutoff_fits ) {
			update_option( self::LEGACY_OPTION_CART_CUTOFF, $cutoff );
		}

		$this->save_transactional_triggers( $data );
		$this->save_follow_up( $data, $follow_up_delay );
		$this->save_payment_reminder( $data, $payment_reminder_delay );

		// Replace the mapping table contents in one shot — Settings always
		// sends the full list it wants persisted, no partial updates.
		$this->replace_automation_mappings( $mappings );

		return $this->success_response();
	}

	/**
	 * Transactional emails — the account connection (PRO-1504 stage 1;
	 * relocated to the Connection tab's payload by PRO-1540). A separate
	 * Smaily account bound under account_key='transactional', mirroring how
	 * the default account's credentials are persisted above: empty inbound
	 * password = "leave the stored secret as-is", non-empty = "rotate to
	 * this". The subdomain comes normalized and checked by save_connection().
	 *
	 * @param array<string, mixed> $data
	 */
	private function save_transactional_account( array $data, string $subdomain ): void {
		update_option( 'smly_plus_transactional_emails_enabled', ! empty( $data['transactionalEmailsEnabled'] ) );

		$creds    = isset( $data['transactionalCredentials'] ) && is_array( $data['transactionalCredentials'] )
			? $data['transactionalCredentials']
			: array();
		$username = isset( $creds['username'] ) ? sanitize_text_field( (string) $creds['username'] ) : '';
		$password = isset( $creds['password'] ) ? (string) $creds['password'] : '';

		$this->persist_credentials( Credentials::PHASE2_OPTION_PREFIX . self::TRANSACTIONAL_ACCOUNT_KEY, $subdomain, $username, $password );

		// Mirrors save_connection()'s default-account verified flag, but
		// scoped to whether this save actually carries a usable credential
		// pair — transactional credentials are optional (only relevant once
		// the merchant turns the feature on), so an incomplete/cleared pair
		// must not keep showing a stale "✓ Connected" view.
		update_option( 'smly_plus_transactional_connection_verified', $subdomain !== '' && $username !== '' );
	}

	/**
	 * Transactional emails — the two trigger toggles + the "counts as
	 * shipped" order-status set (PRO-1504 stage 1). Rendered on the
	 * WooCommerce tab (PRO-1540: gated there on the transactional
	 * connection above being established), so persisted alongside the
	 * other WooCommerce-tab automations.
	 *
	 * @param array<string, mixed> $data
	 */
	private function save_transactional_triggers( array $data ): void {
		update_option( 'smly_plus_order_confirmation_enabled', ! empty( $data['orderConfirmationEnabled'] ) );
		update_option( 'smly_plus_shipping_confirmation_enabled', ! empty( $data['shippingConfirmationEnabled'] ) );
		update_option( TransactionalPayloadBuilder::OPTION_PERSONAL_DATA, ! empty( $data['transactionalPersonalData'] ) );

		$statuses_raw = isset( $data['shippedOrderStatuses'] ) && is_array( $data['shippedOrderStatuses'] )
			? $data['shippedOrderStatuses']
			: array();
		update_option( 'smly_plus_shipped_order_statuses', self::sanitize_statuses( $statuses_raw ) );

		// CON-501: the order fields ticked for the emails — left as stored
		// when the payload carries no list.
		if ( isset( $data['transactionalOrderFields'] ) && is_array( $data['transactionalOrderFields'] ) ) {
			update_option( TransactionalOrderFields::OPTION, TransactionalOrderFields::sanitize( $data['transactionalOrderFields'] ) );
		}
	}

	/**
	 * A status list from the payload as bare, non-empty status keys —
	 * the one rule both status sets (shipped, follow-up) are saved by.
	 *
	 * @param array<mixed> $statuses
	 *
	 * @return string[]
	 */
	private static function sanitize_statuses( array $statuses ): array {
		return array_values(
			array_filter(
				array_map(
					static fn ( $s ): string => sanitize_key( (string) $s ),
					$statuses
				)
			)
		);
	}

	/**
	 * The follow-up email (PRO-4095): its switch, the statuses that start
	 * its delay, and the delay — already validated by save_woocommerce(),
	 * null when the payload carried none (left as stored).
	 *
	 * @param array<string, mixed> $data
	 */
	private function save_follow_up( array $data, ?int $delay_days ): void {
		update_option( TransactionalGate::TRIGGERS[ TransactionalGate::TRIGGER_FOLLOW_UP ]['toggle_option'], ! empty( $data['followUpEnabled'] ) );

		if ( isset( $data['followUpOrderStatuses'] ) && is_array( $data['followUpOrderStatuses'] ) ) {
			update_option( TransactionalGate::OPTION_FOLLOW_UP_STATUSES, self::sanitize_statuses( $data['followUpOrderStatuses'] ) );
		}

		if ( $delay_days !== null ) {
			update_option( TransactionalGate::OPTION_FOLLOW_UP_DELAY_DAYS, $delay_days );
		}
	}

	/**
	 * The payment reminder (CON-328): its switch and its delay — already
	 * validated by save_woocommerce(), null when the payload carried none
	 * (left as stored).
	 *
	 * @param array<string, mixed> $data
	 */
	private function save_payment_reminder( array $data, ?int $delay_minutes ): void {
		update_option( TransactionalGate::TRIGGERS[ TransactionalGate::TRIGGER_PAYMENT_REMINDER ]['toggle_option'], ! empty( $data['paymentReminderEnabled'] ) );

		if ( $delay_minutes !== null ) {
			update_option( TransactionalGate::OPTION_PAYMENT_REMINDER_DELAY_MINUTES, $delay_minutes );
		}
	}

	/**
	 * Persist one Smaily credential set (default, per-language, or
	 * transactional account — all three save paths share this rule).
	 *
	 * Preserves the stored password when the inbound payload doesn't carry
	 * one. EnvDetector::saved_settings() deliberately omits the password
	 * from the boot payload (security gate), so on second wizard pass
	 * the React state has password=''. Continue on Step 1 would then
	 * overwrite the encrypted secret with an empty string, and every
	 * downstream API call (Workflows fetch, Backfill push) would fail
	 * with "Credentials not configured" the next time the merchant
	 * loaded the wizard. Empty incoming password === "leave as-is";
	 * a non-empty value === "rotate to this". $kept_from names another
	 * option to keep the password from (main_password_option(), CON-446).
	 */
	private function persist_credentials( string $option_key, string $subdomain, string $username, string $password, string $kept_from = '' ): void {
		if ( $password === '' ) {
			$existing  = get_option( $kept_from !== '' ? $kept_from : $option_key, array() );
			$encrypted = is_array( $existing ) && isset( $existing['password'] ) ? (string) $existing['password'] : '';
		} else {
			$encrypted = $this->encrypt_password( $password );
		}

		update_option(
			$option_key,
			array(
				'subdomain' => $subdomain,
				'username'  => $username,
				'password'  => $encrypted,
			)
		);
	}

	/**
	 * @param array<int, array<string, mixed>> $rows
	 */
	private function replace_automation_mappings( array $rows ): void {
		global $wpdb;
		$table = $wpdb->prefix . 'smly_plus_automation_mapping';

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared
		$wpdb->query( "TRUNCATE TABLE {$table}" );

		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$trigger     = isset( $row['triggerType'] ) ? sanitize_key( (string) $row['triggerType'] ) : '';
			$language    = isset( $row['language'] ) ? sanitize_text_field( (string) $row['language'] ) : '';
			$account_key = isset( $row['accountKey'] ) ? sanitize_key( (string) $row['accountKey'] ) : 'default';
			$workflow_id = isset( $row['workflowId'] ) ? (string) $row['workflowId'] : '';
			$is_fallback = ! empty( $row['isDefaultFallback'] ) ? 1 : 0;

			// The allowlist check subsumes the old `$trigger === ''` guard —
			// '' is never a member of VALID_TRIGGER_TYPES.
			if ( ! in_array( $trigger, self::VALID_TRIGGER_TYPES, true ) ) {
				continue;
			}

			if ( $language === '' || $workflow_id === '' ) {
				continue;
			}

			$wpdb->query(
				$wpdb->prepare(
					"INSERT INTO {$table} (trigger_type, language, account_key, workflow_id, is_default_fallback) VALUES (%s, %s, %s, %s, %d)",
					$trigger,
					$language,
					$account_key,
					$workflow_id,
					$is_fallback
				)
			);
		}
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		// phpcs:enable WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * @param array<string, mixed> $data
	 */
	private function save_recommendations( array $data ): WP_REST_Response {
		$features = isset( $data['recEngineFeatures'] ) && is_array( $data['recEngineFeatures'] )
			? $data['recEngineFeatures']
			: array();

		// 3.9: connecting the rec-engine syncs all domains unconditionally
		// (products/customers/orders fire while is_connected()). The per-domain
		// sync toggles were removed — only the browse-tracking preference (a
		// legal-consent gate, opt-in default-off) is persisted here. The four
		// removed option keys are cleaned up in Activation::cleanup_retired_options().
		update_option( 'smly_plus_rec_track_browsing', ! empty( $features['trackBrowsing'] ) );
		// The "Notify me when it's back" switch is saved with the WooCommerce
		// tab since CON-530; a stale `stockAlerts` here is ignored.

		return $this->success_response();
	}

	private function encrypt_password( string $plain ): string {
		if ( $plain === '' ) {
			return '';
		}
		if ( class_exists( '\\Smaily_Connect\\Includes\\Cypher' ) ) {
			return (string) \Smaily_Connect\Includes\Cypher::encrypt( $plain );
		}
		return $plain; // Defensive fallback — shouldn't happen post-bootstrap.
	}

	/**
	 * @param array<string, mixed> $extra What one tab's save adds to the answer.
	 */
	private function success_response( array $extra = array() ): WP_REST_Response {
		$data = array(
			'saved'  => true,
			'errors' => array(),
		) + $extra;

		// Read after the write, so the card's status line reflects the save.
		if ( $this->transactional_status !== null ) {
			$data['transactionalStatus'] = ( $this->transactional_status )();
		}

		return new WP_REST_Response( $data, 200 );
	}

	/**
	 * @param array<int, array{field: string, message: string}> $errors
	 */
	private function error_response( array $errors, int $status ): WP_REST_Response {
		return new WP_REST_Response(
			array(
				'saved'  => false,
				'errors' => $errors,
			),
			$status
		);
	}

	/**
	 * A 400 that refuses one field's value, before anything is written.
	 */
	private function field_error( string $field, string $message ): WP_REST_Response {
		return $this->error_response(
			array(
				array(
					'field'   => $field,
					'message' => $message,
				),
			),
			400
		);
	}
}
