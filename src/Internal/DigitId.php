<?php

declare(strict_types=1);

namespace NoorInfotech\DltTemplate\Internal;

use NoorInfotech\DltTemplate\Exception\InvalidDltId;

/**
 * Shared format check for digit-only DLT identifiers (PE ID, template ID).
 *
 * @internal
 */
final class DigitId
{
    public static function validate(string $id, string $label, int $minLength, int $maxLength): string
    {
        if ($minLength < 1 || $maxLength < $minLength) {
            throw new InvalidDltId(sprintf(
                '%s length range %d-%d is invalid.',
                $label,
                $minLength,
                $maxLength,
            ));
        }

        $id = trim($id);
        $length = strlen($id);
        if (!ctype_digit($id) || $length < $minLength || $length > $maxLength) {
            throw new InvalidDltId(sprintf(
                '%s "%s" must be %s digits (format only; registration is not checked).',
                $label,
                $id,
                $minLength === $maxLength ? (string) $minLength : $minLength . '-' . $maxLength,
            ));
        }

        return $id;
    }

    public static function isValid(string $id, int $minLength, int $maxLength): bool
    {
        try {
            self::validate($id, 'DLT ID', $minLength, $maxLength);

            return true;
        } catch (InvalidDltId) {
            return false;
        }
    }
}
