<?php

declare(strict_types=1);

namespace NoorInfotech\DltTemplate\Exception;

use InvalidArgumentException;

/** Thrown when a DLT template string is empty or contains malformed placeholder syntax. */
final class InvalidTemplate extends InvalidArgumentException
{
}
