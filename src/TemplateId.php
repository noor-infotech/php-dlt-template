<?php

declare(strict_types=1);

namespace NoorInfotech\DltTemplate;

use NoorInfotech\DltTemplate\Internal\DigitId;

/**
 * A DLT content template ID, format-checked only.
 *
 * Template IDs are commonly issued as 19-digit numbers. Because
 * operators and aggregators vary (and some aggregators use their own
 * shorter message IDs, which are not template IDs), the default check
 * accepts 15-19 digits; pass minLength/maxLength (e.g. both 19) to be
 * stricter for your platform. This does not verify that the template
 * is approved or bound to your header.
 */
final readonly class TemplateId
{
    public const DEFAULT_MIN_LENGTH = 15;
    public const DEFAULT_MAX_LENGTH = 19;

    private string $id;

    public function __construct(
        string $id,
        int $minLength = self::DEFAULT_MIN_LENGTH,
        int $maxLength = self::DEFAULT_MAX_LENGTH,
    ) {
        $this->id = DigitId::validate($id, 'Template ID', $minLength, $maxLength);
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
