<?php

declare(strict_types=1);

namespace NoorInfotech\DltTemplate;

use NoorInfotech\DltTemplate\Exception\InvalidSenderId;

/**
 * A DLT sender ID (header), format-checked only.
 *
 * Recognised formats (case-insensitive, normalised to upper case):
 *
 *  - `NOORIN`        six letters (transactional / service headers)
 *  - `612345`        six digits (promotional headers)
 *  - `AD-NOORIN`     two-letter operator/circle prefix + six letters
 *  - `VM-612345`     two-letter prefix + six digits
 *  - `AD-NOORIN-S`   optional category suffix letter (P, S, T or G)
 *
 * This checks shape only. It does not know whether the header is
 * registered, approved, or bound to your PE ID and template — that is
 * decided on your DLT platform.
 */
final readonly class SenderId
{
    private const PATTERN = '/^(?:([A-Za-z]{2})-)?([A-Za-z]{6}|[0-9]{6})(?:-([PpSsTtGg]))?$/';

    private function __construct(
        private ?string $prefix,
        private string $header,
        private ?string $suffix,
    ) {
    }

    public static function fromString(string $senderId): self
    {
        if (preg_match(self::PATTERN, trim($senderId), $matches) !== 1) {
            throw new InvalidSenderId(sprintf(
                'Sender ID "%s" is not a recognised DLT header format '
                . '(expected 6 letters or 6 digits, optionally prefixed like AD-NOORIN).',
                $senderId,
            ));
        }

        return new self(
            ($matches[1] ?? '') !== '' ? strtoupper($matches[1]) : null,
            strtoupper($matches[2]),
            ($matches[3] ?? '') !== '' ? strtoupper($matches[3]) : null,
        );
    }

    public static function isValid(string $senderId): bool
    {
        return preg_match(self::PATTERN, trim($senderId)) === 1;
    }

    /** Two-letter operator/circle prefix (e.g. "AD"), or null if none was given. */
    public function prefix(): ?string
    {
        return $this->prefix;
    }

    /** The six-character header itself, e.g. "NOORIN" or "612345". */
    public function header(): string
    {
        return $this->header;
    }

    /** Category suffix letter (P, S, T or G), or null if none was given. */
    public function suffix(): ?string
    {
        return $this->suffix;
    }

    /** "alphabetic" for a six-letter header, "numeric" for six digits. */
    public function kind(): string
    {
        return ctype_alpha($this->header) ? 'alphabetic' : 'numeric';
    }

    public function isAlphabetic(): bool
    {
        return $this->kind() === 'alphabetic';
    }

    public function isNumeric(): bool
    {
        return $this->kind() === 'numeric';
    }

    /**
     * Advisory check against the header kind commonly associated with a
     * category (see DltCategory::commonlyExpectedSenderKind()). Not a
     * compliance rule — header requirements vary and have changed.
     */
    public function matchesCategory(DltCategory $category): bool
    {
        return $this->kind() === $category->commonlyExpectedSenderKind();
    }

    /** Normalised sender ID, e.g. "AD-NOORIN" or "NOORIN". */
    public function __toString(): string
    {
        return ($this->prefix !== null ? $this->prefix . '-' : '')
            . $this->header
            . ($this->suffix !== null ? '-' . $this->suffix : '');
    }
}
