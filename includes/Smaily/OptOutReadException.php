<?php
/**
 * Raised when the store's record of Smaily opt-outs cannot be read.
 *
 * @package Smaily\Connect\Smaily
 */

declare(strict_types=1);

namespace Smaily\Connect\Smaily;

defined( 'ABSPATH' ) || exit;

/**
 * A database error on the opt-out table is not "not remembered" (3.32.0
 * audit L2): a contact sync, an import row or an automation that asks
 * OptOutMemory sends nothing now and is tried again later — the Flusher and
 * the CartFlusher retry the row, the contact import stops failed like a
 * failed Smaily read. A personal-data erasure changes nothing of the record
 * and reports it retained; an export fails (CON-529).
 */
final class OptOutReadException extends \RuntimeException {

	/** The reason a row or an import records. */
	public const REASON = 'opt_out_read_failed';

	public function __construct() {
		parent::__construct( self::REASON );
	}
}
