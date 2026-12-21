<?php

declare(strict_types=1);

namespace NoorInfotech\DltTemplate\Exception;

use InvalidArgumentException;

/** Thrown when a message category string is not a known DLT category. */
final class InvalidCategory extends InvalidArgumentException
{
}
