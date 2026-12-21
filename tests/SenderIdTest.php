<?php

declare(strict_types=1);

namespace NoorInfotech\DltTemplate\Tests;

use NoorInfotech\DltTemplate\DltCategory;
use NoorInfotech\DltTemplate\Exception\InvalidSenderId;
use NoorInfotech\DltTemplate\SenderId;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SenderIdTest extends TestCase
{
    #[DataProvider('validSenderIds')]
    public function testValidSenderIds(string $input, string $normalised, ?string $prefix, string $header, string $kind): void
    {
        $senderId = SenderId::fromString($input);

        self::assertTrue(SenderId::isValid($input));
        self::assertSame($normalised, (string) $senderId);
        self::assertSame($prefix, $senderId->prefix());
        self::assertSame($header, $senderId->header());
        self::assertSame($kind, $senderId->kind());
    }

    /** @return iterable<string, array{string, string, string|null, string, string}> */
    public static function validSenderIds(): iterable
    {
        yield 'bare alphabetic' => ['NOORIN', 'NOORIN', null, 'NOORIN', 'alphabetic'];
        yield 'lowercase normalised' => ['noorin', 'NOORIN', null, 'NOORIN', 'alphabetic'];
        yield 'prefixed' => ['AD-NOORIN', 'AD-NOORIN', 'AD', 'NOORIN', 'alphabetic'];
        yield 'vm prefix lowercase' => ['vm-sunris', 'VM-SUNRIS', 'VM', 'SUNRIS', 'alphabetic'];
        yield 'bare numeric' => ['612345', '612345', null, '612345', 'numeric'];
        yield 'prefixed numeric' => ['VM-612345', 'VM-612345', 'VM', '612345', 'numeric'];
        yield 'category suffix' => ['AD-NOORIN-S', 'AD-NOORIN-S', 'AD', 'NOORIN', 'alphabetic'];
        yield 'surrounding spaces trimmed' => ['  NOORIN  ', 'NOORIN', null, 'NOORIN', 'alphabetic'];
    }

    public function testSuffixExposed(): void
    {
        self::assertSame('S', SenderId::fromString('AD-NOORIN-S')->suffix());
        self::assertNull(SenderId::fromString('AD-NOORIN')->suffix());
    }

    #[DataProvider('invalidSenderIds')]
    public function testInvalidSenderIdsRejected(string $input): void
    {
        self::assertFalse(SenderId::isValid($input));

        $this->expectException(InvalidSenderId::class);
        SenderId::fromString($input);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidSenderIds(): iterable
    {
        yield 'empty' => [''];
        yield 'five letters' => ['NOORI'];
        yield 'seven letters' => ['NOORINF'];
        yield 'mixed alphanumeric' => ['NOOR1N'];
        yield 'five digits' => ['61234'];
        yield 'seven digits' => ['6123456'];
        yield 'one-letter prefix' => ['A-NOORIN'];
        yield 'three-letter prefix' => ['ADS-NOORIN'];
        yield 'numeric prefix' => ['12-NOORIN'];
        yield 'space instead of hyphen' => ['AD NOORIN'];
        yield 'bad suffix' => ['AD-NOORIN-X'];
        yield 'phone number' => ['9876543210'];
    }

    public function testKindHelpersAndCategoryMatch(): void
    {
        $alpha = SenderId::fromString('AD-NOORIN');
        $numeric = SenderId::fromString('612345');

        self::assertTrue($alpha->isAlphabetic());
        self::assertFalse($alpha->isNumeric());
        self::assertTrue($numeric->isNumeric());

        self::assertTrue($alpha->matchesCategory(DltCategory::Transactional));
        self::assertTrue($alpha->matchesCategory(DltCategory::ServiceImplicit));
        self::assertFalse($alpha->matchesCategory(DltCategory::Promotional));
        self::assertTrue($numeric->matchesCategory(DltCategory::Promotional));
    }
}
