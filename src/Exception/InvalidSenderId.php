<?php

declare(strict_types=1);

namespace NoorInfotech\DltTemplate\Exception;

use InvalidArgumentException;

/** Thrown when a sender ID (header) does not match a recognised DLT header format. Format only — registration is not checked. */
final class InvalidSenderId extends InvalidArgumentException
{
}
