<?php
/**
 * Schema migration 016 — copy the CON-520 opt-out options into the table
 * migration 015 creates, then delete the options (CON-523).
 *
 * The returned callable answers Migrator::DEFERRED when the copy could not
 * finish (a database error): the options stay, OptOutMemory keeps reading
 * them beside the table, and the step is retried on the next update while
 * later migrations still run (CON-282). The logic lives in
 * Migration\OptOutTableMove.
 *
 * @package Smaily\Connect
 */

defined( 'ABSPATH' ) || exit;

return static function (): bool|string {
	return ( new \Smaily\Connect\Migration\OptOutTableMove() )->run() ? true : \Smaily\Connect\DB\Migrator::DEFERRED;
};
