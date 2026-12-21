<?php

declare(strict_types=1);

namespace NoorInfotech\DltTemplate\Exception;

use InvalidArgumentException;

/** Thrown when message text cannot be analysed, e.g. it is not valid UTF-8. */
final class InvalidMessage extends InvalidArgumentException
{
}
