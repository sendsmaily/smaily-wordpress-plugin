<?php
/**
 * Mutual exclusion for the inline upgrade routine (PRO-2434).
 *
 * @package Smaily\Connect\Support
 */

declare(strict_types=1);

namespace Smaily\Connect\Support;

defined( 'ABSPATH' ) || exit;

/**
 * The upgrade's OptionLock: only ONE request runs Activation::run() when
 * the stored plugin version trails the code (Bootstrap::maybe_run_upgrade).
 *
 * Bootstrap::maybe_run_upgrade fires on admin_init — which every
 * admin-ajax.php request (heartbeat, WooCommerce admin AJAX) also fires — and
 * the version is stamped only at the END of the run. Migration 011's
 * `ALTER TABLE` on a large event queue can outlive max_execution_time; the
 * request dies unstamped and, without this lock, the next N admin requests
 * all start the same DDL concurrently, each holding metadata locks on the
 * queue table every flusher then waits on.
 */
class UpgradeLock extends OptionLock {

	public const OPTION = 'smly_plus_upgrade_lock';

	/** Seconds after which an unreleased lock is considered abandoned. */
	public const TTL = 15 * MINUTE_IN_SECONDS;

	public function __construct() {
		parent::__construct( self::OPTION, self::TTL );
	}
}
