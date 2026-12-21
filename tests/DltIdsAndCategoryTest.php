<?php

declare(strict_types=1);

namespace NoorInfotech\DltTemplate\Tests;

use NoorInfotech\DltTemplate\DltCategory;
use NoorInfotech\DltTemplate\Exception\InvalidCategory;
use NoorInfotech\DltTemplate\Exception\InvalidDltId;
use NoorInfotech\DltTemplate\PeId;
use NoorInfotech\DltTemplate\TemplateId;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DltIdsAndCategoryTest extends TestCase
{
    public function testNineteenDigitPeAndTemplateIdsAccepted(): void
    {
        // Fictional IDs, shaped like commonly issued 19-digit values.
        self::assertSame('1001234567890123456', (string) PeId::fromString('1001234567890123456'));
        self::assertSame('1107161234567890123', (string) TemplateId::fromString('1107161234567890123'));
        self::assertTrue(PeId::isValid('1001234567890123456'));
        self::assertTrue(TemplateId::isValid('1107161234567890123'));
    }

    public function testDefaultRangeAcceptsFifteenToNineteenDigits(): void
    {
        self::assertTrue(PeId::isValid(str_repeat('1', 15)));
        self::assertTrue(TemplateId::isValid(str_repeat('1', 17)));
        self::assertFalse(PeId::isValid(str_repeat('1', 14)));
        self::assertFalse(TemplateId::isValid(str_repeat('1', 20)));
    }

    public function testStrictNineteenDigitCheck(): void
    {
        self::assertTrue(PeId::isValid(str_repeat('1', 19), minLength: 19, maxLength: 19));
        self::assertFalse(PeId::isValid(str_repeat('1', 18), minLength: 19, maxLength: 19));

        $this->expectException(InvalidDltId::class);
        TemplateId::fromString(str_repeat('1', 18), minLength: 19, maxLength: 19);
    }

    #[DataProvider('invalidIds')]
    public function testInvalidPeIdsRejected(string $id): void
    {
        self::assertFalse(PeId::isValid($id));

        $this->expectException(InvalidDltId::class);
        PeId::fromString($id);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidIds(): iterable
    {
        yield 'empty' => [''];
        yield 'letters' => ['100123456789012345A'];
        yield 'spaces inside' => ['1001 234567890123456'];
        yield 'hyphens' => ['1001-23456789012345'];
        yield 'too short' => ['12345'];
        yield 'aggregator short id is not a template id' => ['10001'];
    }

    public function testInvalidLengthRangeRejected(): void
    {
        $this->expectException(InvalidDltId::class);
        PeId::fromString('1001234567890123456', minLength: 19, maxLength: 15);
    }

    #[DataProvider('validCategories')]
    public function testValidCategories(string $input, DltCategory $expected): void
    {
        self::assertTrue(DltCategory::isValid($input));
        self::assertSame($expected, DltCategory::fromString($input));
    }

    /** @return iterable<string, array{string, DltCategory}> */
    public static function validCategories(): iterable
    {
        yield 'promotional' => ['promotional', DltCategory::Promotional];
        yield 'transactional' => ['Transactional', DltCategory::Transactional];
        yield 'service implicit spaced' => ['Service Implicit', DltCategory::ServiceImplicit];
        yield 'service explicit underscored' => ['service_explicit', DltCategory::ServiceExplicit];
        yield 'service-implicit hyphenated' => ['service-implicit', DltCategory::ServiceImplicit];
    }

    #[DataProvider('invalidCategories')]
    public function testInvalidCategoriesRejected(string $input): void
    {
        self::assertFalse(DltCategory::isValid($input));

        $this->expectException(InvalidCategory::class);
        DltCategory::fromString($input);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidCategories(): iterable
    {
        yield 'empty' => [''];
        yield 'marketing' => ['marketing'];
        yield 'otp' => ['otp'];
        yield 'service alone' => ['service'];
    }

    public function testCategoryValuesAndCommonSenderKind(): void
    {
        self::assertSame('promotional', DltCategory::Promotional->value);
        self::assertSame('numeric', DltCategory::Promotional->commonlyExpectedSenderKind());
        self::assertSame('alphabetic', DltCategory::Transactional->commonlyExpectedSenderKind());
        self::assertSame('alphabetic', DltCategory::ServiceImplicit->commonlyExpectedSenderKind());
        self::assertSame('alphabetic', DltCategory::ServiceExplicit->commonlyExpectedSenderKind());
    }
}
