<?php

declare(strict_types=1);

namespace NoorInfotech\DltTemplate;

/**
 * The encoding an SMS will be sent in.
 *
 * GSM-7 fits 160 characters in one segment (153 per segment when
 * concatenated); Unicode (UCS-2) fits 70 (67 concatenated). A single
 * character outside the GSM-7 alphabet — Hindi text, the ₹ sign, a curly
 * quote, an emoji — switches the whole message to Unicode.
 */
enum SmsEncoding: string
{
    case Gsm7 = 'gsm-7';
    case Unicode = 'unicode';

    /** Human-readable label, e.g. "GSM-7" or "Unicode (UCS-2)". */
    public function label(): string
    {
        return match ($this) {
            self::Gsm7 => 'GSM-7',
            self::Unicode => 'Unicode (UCS-2)',
        };
    }

    /** Units that fit in a single (non-concatenated) segment. */
    public function singleSegmentCapacity(): int
    {
        return match ($this) {
            self::Gsm7 => 160,
            self::Unicode => 70,
        };
    }

    /** Units that fit in each segment of a concatenated (multi-part) message. */
    public function concatenatedSegmentCapacity(): int
    {
        return match ($this) {
            self::Gsm7 => 153,
            self::Unicode => 67,
        };
    }
}
