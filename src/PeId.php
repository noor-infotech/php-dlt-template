<?php

declare(strict_types=1);

namespace NoorInfotech\DltTemplate;

use NoorInfotech\DltTemplate\Internal\DigitId;

/**
 * A DLT Principal Entity ID (PE ID / entity ID), format-checked only.
 *
 * PE IDs are commonly issued as 19-digit numbers. Because operators and
 * aggregators vary, the default check accepts 15-19 digits; pass
 * minLength/maxLength (e.g. both 19) to be stricter for your platform.
 * This does not verify that the entity is registered.
 */
final readonly class PeId
{
    public const DEFAULT_MIN_LENGTH = 15;
    public const DEFAULT_MAX_LENGTH = 19;

    private string $id;

    public function __construct(
        string $id,
        int $minLength = self::DEFAULT_MIN_LENGTH,
        int $maxLength = self::DEFAULT_MAX_LENGTH,
    ) {
        $this->id = DigitId::validate($id, 'PE ID', $minLength, $maxLength);
    }

    public static function fromString(
        string $id,
        int $minLength = self::DEFAULT_MIN_LENGTH,
        int $maxLength = self::DEFAULT_MAX_LENGTH,
    ): self {
        return new self($id, $minLength, $maxLength);
    }

    public static function isValid(
        string $id,
        int $minLength = self::DEFAULT_MIN_LENGTH,
        int $maxLength = self::DEFAULT_MAX_LENGTH,
    ): bool {
        return DigitId::isValid($id, $minLength, $maxLength);
    }

    public function __toString(): string
    {
        return $this->id;
    }
}
