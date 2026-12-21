<?php

declare(strict_types=1);

namespace NoorInfotech\DltTemplate\Exception;

use InvalidArgumentException;

/** Thrown when a PE ID or template ID is not a digit string of an accepted length. Format only — registration is not checked. */
final class InvalidDltId extends InvalidArgumentException
{
}
