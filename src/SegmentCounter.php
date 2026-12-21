<?php

declare(strict_types=1);

namespace NoorInfotech\DltTemplate;

use NoorInfotech\DltTemplate\Exception\InvalidMessage;

/**
 * Counts SMS segments the way handsets and aggregators do.
 *
 * If every character is in the GSM-7 alphabet (GSM 03.38 basic set, plus
 * the extension set at two septets per character), the message is GSM-7:
 * 160 septets in one segment, 153 per segment when concatenated.
 * Otherwise the whole message is Unicode (UCS-2): 70 UTF-16 code units
 * in one segment, 67 per segment when concatenated.
 *
 * This is a local estimate of segment count only. How an operator or
 * aggregator bills or splits a message can still differ.
 */
final class SegmentCounter
{
    /**
     * GSM 03.38 basic character set (one septet each). Note what is NOT
     * here: the backtick, tab, curly quotes, ₹ and all Indic scripts.
     */
    private const GSM7_BASIC =
        '@£$¥èéùìòÇ' . "\n" . 'Øø' . "\r" . 'ÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ'
        . ' !"#¤%&\'()*+,-./0123456789:;<=>?¡'
        . 'ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿'
        . 'abcdefghijklmnopqrstuvwxyzäöñüà';

    /** GSM 03.38 extension set (escape + character = two septets each). */
    private const GSM7_EXTENSION = "\f" . '^{}\\[~]|€';

    /** Analyse a message text and return encoding, length and segment count. */
    public static function analyze(string $text): SmsMessage
    {
        if (!mb_check_encoding($text, 'UTF-8')) {
            throw new InvalidMessage('Message text must be valid UTF-8.');
        }

        $characters = $text === '' ? [] : mb_str_split($text, 1, 'UTF-8');
        $characterCount = count($characters);

        $septets = 0;
        $isGsm7 = true;
        foreach ($characters as $character) {
            if (str_contains(self::GSM7_BASIC, $character)) {
                $septets++;
            } elseif (str_contains(self::GSM7_EXTENSION, $character)) {
                $septets += 2;
            } else {
                $isGsm7 = false;
                break;
            }
        }

        if ($isGsm7) {
            $encoding = SmsEncoding::Gsm7;
            $units = $septets;
        } else {
            $encoding = SmsEncoding::Unicode;
            $units = 0;
            foreach ($characters as $character) {
                // UTF-16: code points above U+FFFF need a surrogate pair.
                $units += mb_ord($character, 'UTF-8') > 0xFFFF ? 2 : 1;
            }
        }

        return new SmsMessage(
            $text,
            $encoding,
            $characterCount,
            $units,
            self::segmentsFor($units, $encoding),
        );
    }

    /** Just the segment count for a message text. */
    public static function countSegments(string $text): int
    {
        return self::analyze($text)->segments();
    }

    /** Just the encoding a message text would be sent in. */
    public static function encodingFor(string $text): SmsEncoding
    {
        return self::analyze($text)->encoding();
    }

    /** Whether every character fits the GSM-7 alphabet. */
    public static function isGsm7(string $text): bool
    {
        return self::analyze($text)->isGsm7();
    }

    private static function segmentsFor(int $units, SmsEncoding $encoding): int
    {
        if ($units === 0) {
            return 0;
        }
        if ($units <= $encoding->singleSegmentCapacity()) {
            return 1;
        }

        return (int) ceil($units / $encoding->concatenatedSegmentCapacity());
    }
}
