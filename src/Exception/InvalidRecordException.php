<?php

namespace Avvertix\DmarcReportParser\Exception;

use RuntimeException;
use Throwable;

/**
 * Thrown when a report contains a record that cannot be represented, because a
 * required element is missing or holds a value the specification does not allow.
 *
 * The previous exception tells what was wrong with the record.
 *
 * @see RecordType https://datatracker.ietf.org/doc/html/rfc7489#autoid-87
 * @see Contents of the "record" Element RFC 9990, Section 3.1.1.7
 */
final class InvalidRecordException extends RuntimeException
{
    /**
     * Instantiate a InvalidRecordException
     *
     * @param  int  $position  The position of the record in the report, starting from 1
     */
    public function __construct(public readonly int $position, ?Throwable $previous = null)
    {
        parent::__construct("Invalid record found at position [{$position}] in the report.", 422, $previous);
    }
}
