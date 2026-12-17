<?php
/**
 * Action Scheduler questions several jobs ask.
 *
 * @package Smaily\Connect\Support
 */

declare(strict_types=1);

namespace Smaily\Connect\Support;

defined( 'ABSPATH' ) || exit;

/**
 * "Does a copy wait?" and "run it again later, once" — asked by the import
 * checks, the installation report, the janitor and the back-in-stock jobs.
 */
final class ScheduledActions {

	/**
	 * Whether an action of $hook waits in Action Scheduler — pending, not
	 * the one that runs now (CON-285). A check that re-arms itself asks
	 * this: as_next_scheduled_action() answers `true` both for a running
	 * action and for a pending async one, so it cannot tell "only I run"
	 * from "another copy waits", and a second copy was queued.
	 *
	 * @param array<int|string, mixed>|null $args Only an action with exactly
	 *                                            these args; null = any args.
	 */
	public static function pending( string $hook, string $group, ?array $args = null ): bool {
		if ( ! function_exists( 'as_get_scheduled_actions' ) ) {
			return false;
		}

		$query = array(
			'hook'     => $hook,
			'group'    => $group,
			'status'   => 'pending', // ActionScheduler_Store::STATUS_PENDING.
			'per_page' => 1,
		);
		if ( $args !== null ) {
			$query['args'] = $args;
		}

		$ids = as_get_scheduled_actions( $query, 'ids' );

		return is_array( $ids ) && $ids !== array();
	}

	/**
	 * Run $hook with $args in $delay seconds, unless a copy is pending.
	 * Pending only (pending()): the job that calls this to run itself again
	 * is in progress, and a check that also counted it would never queue
	 * the next run.
	 *
	 * @param array<int|string, mixed> $args
	 */
	public static function schedule_unless_pending( string $hook, string $group, array $args, int $delay ): void {
		if ( ! function_exists( 'as_schedule_single_action' ) || self::pending( $hook, $group, $args ) ) {
			return;
		}
		as_schedule_single_action( time() + $delay, $hook, $args, $group );
	}
}
