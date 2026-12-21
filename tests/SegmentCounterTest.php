<?php

declare(strict_types=1);

namespace NoorInfotech\DltTemplate\Tests;

use NoorInfotech\DltTemplate\Exception\InvalidMessage;
use NoorInfotech\DltTemplate\SegmentCounter;
use NoorInfotech\DltTemplate\SmsEncoding;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SegmentCounterTest extends TestCase
{
    public function testPlainAsciiIsGsm7SingleSegment(): void
    {
        $message = SegmentCounter::analyze('Your OTP is 482913. Do not share it.');

        self::assertSame(SmsEncoding::Gsm7, $message->encoding());
        self::assertSame('GSM-7', $message->encoding()->label());
        self::assertSame(36, $message->characterCount());
        self::assertSame(36, $message->unitCount());
        self::assertSame(1, $message->segments());
        self::assertFalse($message->isMultipart());
        self::assertSame(160, $message->segmentCapacity());
        self::assertSame(124, $message->remainingInLastSegment());
    }

    public function testEmptyMessageIsZeroSegments(): void
    {
        $message = SegmentCounter::analyze('');

        self::assertSame(0, $message->segments());
        self::assertSame(0, $message->unitCount());
        self::assertSame(160, $message->remainingInLastSegment());
    }

    #[DataProvider('gsm7Boundaries')]
    public function testGsm7SegmentBoundaries(int $length, int $segments, int $capacity, int $remaining): void
    {
        $message = SegmentCounter::analyze(str_repeat('a', $length));

        self::assertTrue($message->isGsm7());
        self::assertSame($segments, $message->segments());
        self::assertSame($capacity, $message->segmentCapacity());
        self::assertSame($remaining, $message->remainingInLastSegment());
    }

    /** @return iterable<string, array{int, int, int, int}> */
    public static function gsm7Boundaries(): iterable
    {
        yield '160 fits one' => [160, 1, 160, 0];
        yield '161 needs two' => [161, 2, 153, 145];
        yield '306 fills two' => [306, 2, 153, 0];
        yield '307 needs three' => [307, 3, 153, 152];
        yield '459 fills three' => [459, 3, 153, 0];
    }

    #[DataProvider('unicodeBoundaries')]
    public function testUnicodeSegmentBoundaries(int $length, int $segments, int $capacity, int $remaining): void
    {
        // 'अ' is one UTF-16 code unit per character.
        $message = SegmentCounter::analyze(str_repeat('अ', $length));

        self::assertTrue($message->isUnicode());
        self::assertSame($length, $message->characterCount());
        self::assertSame($length, $message->unitCount());
        self::assertSame($segments, $message->segments());
        self::assertSame($capacity, $message->segmentCapacity());
        self::assertSame($remaining, $message->remainingInLastSegment());
    }

    /** @return iterable<string, array{int, int, int, int}> */
    public static function unicodeBoundaries(): iterable
    {
        yield '70 fits one' => [70, 1, 70, 0];
        yield '71 needs two' => [71, 2, 67, 63];
        yield '134 fills two' => [134, 2, 67, 0];
        yield '135 needs three' => [135, 3, 67, 66];
    }

    public function testGsm7ExtensionCharactersCountDouble(): void
    {
        foreach (['€', '{', '}', '[', ']', '~', '|', '^', '\\'] as $character) {
            $message = SegmentCounter::analyze($character);
            self::assertTrue($message->isGsm7(), $character);
            self::assertSame(1, $message->characterCount(), $character);
            self::assertSame(2, $message->unitCount(), $character);
        }
    }

    public function testExtensionCharactersAffectBoundaries(): void
    {
        // 159 basic + one extension character (2 septets) = 161 septets.
        $message = SegmentCounter::analyze(str_repeat('a', 159) . '€');

        self::assertSame(160, $message->characterCount());
        self::assertSame(161, $message->unitCount());
        self::assertSame(2, $message->segments());
    }

    public function testGsm7AccentedAndGreekCharactersStayGsm7(): void
    {
        $message = SegmentCounter::analyze('Café Δ £5 ¡Hola! ¿Qué?');

        self::assertTrue($message->isGsm7());
        self::assertSame($message->characterCount(), $message->unitCount());
    }

    #[DataProvider('unicodeTriggers')]
    public function testSingleNonGsmCharacterSwitchesWholeMessage(string $text): void
    {
        $message = SegmentCounter::analyze($text);

        self::assertSame(SmsEncoding::Unicode, $message->encoding());
        self::assertSame('Unicode (UCS-2)', $message->encoding()->label());
    }

    /** @return iterable<string, array{string}> */
    public static function unicodeTriggers(): iterable
    {
        yield 'rupee sign' => ['Fee ₹1500'];
        yield 'curly apostrophe' => ['Don’t share'];
        yield 'hindi' => ['फीस जमा करें'];
        yield 'backtick' => ['Code `482913`'];
        yield 'tab' => ["OTP\t482913"];
    }

    public function testRupeeSignVsRs(): void
    {
        self::assertTrue(SegmentCounter::isGsm7('Fee of Rs.1500 is due.'));
        self::assertFalse(SegmentCounter::isGsm7('Fee of ₹1500 is due.'));
    }

    public function testHindiMessageSegments(): void
    {
        $message = SegmentCounter::analyze('प्रिय अभिभावक, आपके बच्चे की फीस जमा करने की अंतिम तिथि 10 जनवरी है। - Sunrise School');

        self::assertTrue($message->isUnicode());
        self::assertSame(85, $message->unitCount());
        self::assertSame(2, $message->segments());
    }

    public function testEmojiCountsAsTwoUtf16Units(): void
    {
        $message = SegmentCounter::analyze('🎓');

        self::assertTrue($message->isUnicode());
        self::assertSame(1, $message->characterCount());
        self::assertSame(2, $message->unitCount());
        self::assertSame(1, $message->segments());
        self::assertSame(68, $message->remainingInLastSegment());
    }

    public function testEmojiSegmentBoundary(): void
    {
        // 35 emoji = 70 UTF-16 units (one segment); 36 = 72 units (two).
        self::assertSame(1, SegmentCounter::countSegments(str_repeat('🎓', 35)));
        self::assertSame(2, SegmentCounter::countSegments(str_repeat('🎓', 36)));
    }

    public function testNewlineIsGsm7(): void
    {
        self::assertTrue(SegmentCounter::isGsm7("Line one\nLine two"));
    }

    public function testHelpers(): void
    {
        self::assertSame(1, SegmentCounter::countSegments('Hello'));
        self::assertSame(SmsEncoding::Gsm7, SegmentCounter::encodingFor('Hello'));
        self::assertSame(SmsEncoding::Unicode, SegmentCounter::encodingFor('नमस्ते'));
    }

    public function testInvalidUtf8Rejected(): void
    {
        $this->expectException(InvalidMessage::class);
        SegmentCounter::analyze("\xC3\x28");
    }
}
