<?php

declare(strict_types=1);

namespace NoorInfotech\DltTemplate;

/**
 * The result of analysing a message text: encoding, length and segments.
 *
 * Length is reported two ways. characterCount() counts Unicode code
 * points (what mb_strlen() returns). unitCount() counts what actually
 * fills segments: GSM-7 septets (extension characters such as €, {, }
 * count double) or UTF-16 code units for Unicode (characters above
 * U+FFFF, such as most emoji, count double). Neither is a grapheme
 * count — a Hindi conjunct or a flag emoji is several code points.
 */
final readonly class SmsMessage
{
    public function __construct(
        private string $text,
        private SmsEncoding $encoding,
        private int $characterCount,
        private int $unitCount,
        private int $segments,
    ) {
    }

    public function text(): string
    {
        return $this->text;
    }

    public function encoding(): SmsEncoding
    {
        return $this->encoding;
    }

    public function isGsm7(): bool
    {
        return $this->encoding === SmsEncoding::Gsm7;
    }

    public function isUnicode(): bool
    {
        return $this->encoding === SmsEncoding::Unicode;
    }

    /** Number of Unicode code points in the text. */
    public function characterCount(): int
    {
        return $this->characterCount;
    }

    /** GSM-7 septets, or UTF-16 code units for Unicode — what fills segments. */
    public function unitCount(): int
    {
        return $this->unitCount;
    }

    /** Number of SMS segments. An empty message is 0 segments. */
    public function segments(): int
    {
        return $this->segments;
    }

    public function isMultipart(): bool
    {
        return $this->segments > 1;
    }

    /**
     * Capacity of each segment of this message: the single-segment
     * capacity (160 GSM-7 / 70 Unicode) when it fits in one segment,
     * otherwise the concatenated capacity (153 / 67).
     */
    public function segmentCapacity(): int
    {
        return $this->segments <= 1
            ? $this->encoding->singleSegmentCapacity()
            : $this->encoding->concatenatedSegmentCapacity();
    }

    /** Units still free in the last segment before another segment is needed. */
    public function remainingInLastSegment(): int
    {
        if ($this->segments === 0) {
            return $this->encoding->singleSegmentCapacity();
        }

        return $this->segments * $this->segmentCapacity() - $this->unitCount;
    }
}
