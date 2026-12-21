<?php

declare(strict_types=1);

namespace NoorInfotech\DltTemplate\Tests;

use NoorInfotech\DltTemplate\DltTemplate;
use NoorInfotech\DltTemplate\Exception\InvalidTemplate;
use NoorInfotech\DltTemplate\Exception\InvalidVariable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DltTemplateTest extends TestCase
{
    public function testCountsAndRendersPlaceholders(): void
    {
        $template = new DltTemplate(
            'Dear Parent, fee of Rs.{#var#} for {#var#} is due on {#var#}. - Sunrise School'
        );

        self::assertSame(3, $template->variableCount());
        self::assertSame(['var', 'var', 'var'], $template->placeholderTypes());
        self::assertSame(
            'Dear Parent, fee of Rs.1500 for Aarav is due on 10 Jan 2027. - Sunrise School',
            $template->render(['1500', 'Aarav', '10 Jan 2027']),
        );
    }

    public function testFixedTextPreservedExactly(): void
    {
        $template = new DltTemplate("  OTP: {#var#}\nDo not share.  ");

        self::assertSame("  OTP: 482913\nDo not share.  ", $template->render(['482913']));
        self::assertSame("  OTP: {#var#}\nDo not share.  ", $template->template());
    }

    public function testZeroVariableTemplate(): void
    {
        $template = new DltTemplate('School will remain closed tomorrow. - Sunrise School');

        self::assertSame(0, $template->variableCount());
        self::assertSame('School will remain closed tomorrow. - Sunrise School', $template->render([]));
    }

    public function testUpperCaseAndTaggedPlaceholdersRecognised(): void
    {
        $template = new DltTemplate('Code {#VAR#} amount {#numeric#} link {#url#}');

        self::assertSame(3, $template->variableCount());
        self::assertSame(['var', 'numeric', 'url'], $template->placeholderTypes());
        self::assertSame('Code 123 amount 500 link example.com', $template->render(['123', '500', 'example.com']));
    }

    public function testIntegerVariablesCastToString(): void
    {
        self::assertSame('Rs.1500', (new DltTemplate('Rs.{#var#}'))->render([1500]));
    }

    public function testAdjacentPlaceholdersRender(): void
    {
        // Rendering works; whether a portal approves adjacent variables is its decision.
        self::assertSame('AB', (new DltTemplate('{#var#}{#var#}'))->render(['A', 'B']));
    }

    #[DataProvider('malformedTemplates')]
    public function testMalformedTemplatesRejected(string $template): void
    {
        $this->expectException(InvalidTemplate::class);
        new DltTemplate($template);
    }

    /** @return iterable<string, array{string}> */
    public static function malformedTemplates(): iterable
    {
        yield 'empty' => [''];
        yield 'whitespace only' => ["  \n "];
        yield 'missing closing hash' => ['OTP {#var}'];
        yield 'unknown placeholder name' => ['Dear {#name#}'];
        yield 'stray closing' => ['Hello #} world'];
        yield 'unclosed' => ['Hello {#var#'];
        yield 'spaced placeholder' => ['Hello {# var #}'];
    }

    #[DataProvider('countMismatches')]
    public function testVariableCountMustMatchExactly(array $variables): void
    {
        $this->expectException(InvalidVariable::class);
        (new DltTemplate('{#var#} and {#var#}'))->render($variables);
    }

    /** @return iterable<string, array{array<int, string>}> */
    public static function countMismatches(): iterable
    {
        yield 'too few' => [['one']];
        yield 'too many' => [['one', 'two', 'three']];
        yield 'none' => [[]];
    }

    #[DataProvider('invalidVariables')]
    public function testInvalidVariablesRejected(mixed $variable): void
    {
        $this->expectException(InvalidVariable::class);
        (new DltTemplate('Value: {#var#}'))->render([$variable]);
    }

    /** @return iterable<string, array{mixed}> */
    public static function invalidVariables(): iterable
    {
        yield 'empty' => [''];
        yield 'whitespace only' => ['   '];
        yield 'newline' => ["line1\nline2"];
        yield 'carriage return' => ["line1\rline2"];
        yield 'placeholder-like open' => ['{#var#}'];
        yield 'placeholder-like close' => ['value #}'];
        yield 'null' => [null];
        yield 'array' => [['nested']];
        yield 'float' => [1.5];
        yield 'bool' => [true];
    }

    public function testConstructorMaxVariableLength(): void
    {
        $template = new DltTemplate('OTP {#var#}', maxVariableLength: 6);

        self::assertSame(6, $template->maxVariableLength());
        self::assertSame('OTP 482913', $template->render(['482913']));

        $this->expectException(InvalidVariable::class);
        $template->render(['4829137']);
    }

    public function testPerVariableMaxLengths(): void
    {
        $template = new DltTemplate('{#var#} {#var#}');

        self::assertSame('Aarav 1500', $template->render(['Aarav', '1500'], [30, 6]));
        self::assertSame('Aarav 1500', $template->render(['Aarav', '1500'], [null, 6]));

        $this->expectException(InvalidVariable::class);
        $template->render(['Aarav', '1500000'], [30, 6]);
    }

    public function testSingleIntMaxLengthAppliesToAll(): void
    {
        $template = new DltTemplate('{#var#} {#var#}');

        self::assertSame('ab cd', $template->render(['ab', 'cd'], 2));

        $this->expectException(InvalidVariable::class);
        $template->render(['ab', 'cde'], 2);
    }

    public function testMaxLengthCountsCharactersNotBytes(): void
    {
        // 4 Devanagari code points, 12 bytes in UTF-8.
        $template = new DltTemplate('नाम: {#var#}', maxVariableLength: 4);

        self::assertSame('नाम: आरव', $template->render(['आरव']));
    }

    public function testInvalidMaxLengthConfigurationRejected(): void
    {
        try {
            new DltTemplate('{#var#}', maxVariableLength: 0);
            self::fail('Expected InvalidTemplate');
        } catch (InvalidTemplate) {
            self::addToAssertionCount(1);
        }

        $this->expectException(InvalidVariable::class);
        (new DltTemplate('{#var#} {#var#}'))->render(['a', 'b'], [5]);
    }

    public function testMessageRendersAndAnalyses(): void
    {
        $message = (new DltTemplate('Your OTP is {#var#}. Do not share it.'))->message(['482913']);

        self::assertSame('Your OTP is 482913. Do not share it.', $message->text());
        self::assertTrue($message->isGsm7());
        self::assertSame(1, $message->segments());
    }

    public function testFromStringFactory(): void
    {
        self::assertSame('Hi Aarav', DltTemplate::fromString('Hi {#var#}')->render(['Aarav']));
    }
}
