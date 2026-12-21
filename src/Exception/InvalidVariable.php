<?php

declare(strict_types=1);

namespace NoorInfotech\DltTemplate\Exception;

use InvalidArgumentException;

/** Thrown when template variables do not match the placeholder count, or a value is empty, too long or unsafe to substitute. */
final class InvalidVariable extends InvalidArgumentException
{
}
