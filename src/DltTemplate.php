<?php

declare(strict_types=1);

namespace NoorInfotech\DltTemplate;

use NoorInfotech\DltTemplate\Exception\InvalidTemplate;
use NoorInfotech\DltTemplate\Exception\InvalidVariable;

/**
 * An offline renderer for an Indian DLT SMS content template.
 *
 * Placeholders are `{#var#}`. The upper-case form `{#VAR#}` is also
 * recognised, as are the tagged placeholder names some DLT portals use
 * (`{#numeric#}`, `{#alphanumeric#}`, `{#url#}`, `{#email#}`, `{#cbn#}`
 * and the short forms `{#num#}`, `{#alp#}`, `{#urg#}`, `{#uro#}`,
 * `{#eml#}`); tagged types are recorded via placeholderTypes() but the
 * substituted values are not type-checked, because portals differ.
 *
 * Fixed text is preserved exactly. Anything that looks like a broken
 * placeholder (`{#var}`, `{#name#}`, a stray `#}`) is rejected at
 * construction time instead of being sent to an operator scrubber.
 *
 * This class renders and validates locally only. It does not send SMS,
 * register templates, or know whether a template is approved — template
 * approval and matching rules vary by operator and aggregator.
 */
final readonly class DltTemplate
{
    /** Placeholder names recognised inside `{#...#}` (matched case-insensitively, stored lower-case). */
    private const PLACEHOLDER_NAMES = [
        'var',
        'numeric', 'alphanumeric', 'url', 'email', 'cbn',
        'num', 'alp', 'urg', 'uro', 'eml',
    ];

    private const PLACEHOLDER_PATTERN = '/\{#(var|numeric|alphanumeric|url|email|cbn|num|alp|urg|uro|eml)#\}/i';

    /** @var list<string> Fixed text segments; count is variableCount() + 1. */
    private array $parts;

    /** @var list<string> Lower-case placeholder names in order of appearance. */
    private array $types;

    /**
     * @param string   $template          Template text with `{#var#}` placeholders.
     * @param int|null $maxVariableLength Optional maximum length (in characters)
     *                                    allowed for every variable. Many DLT
     *                                    portals cite 30 characters per variable;
     *                                    confirm with your platform. Null = no limit.
     */
    public function __construct(
        private string $template,
        private ?int $maxVariableLength = null,
    ) {
        if ($maxVariableLength !== null && $maxVariableLength < 1) {
            throw new InvalidTemplate('Maximum variable length must be at least 1, or null for no limit.');
        }
        if (trim($template) === '') {
            throw new InvalidTemplate('Template must not be empty.');
        }
        if (!mb_check_encoding($template, 'UTF-8')) {
            throw new InvalidTemplate('Template must be valid UTF-8.');
        }

        preg_match_all(self::PLACEHOLDER_PATTERN, $template, $matches, PREG_OFFSET_CAPTURE);

        // Anything placeholder-like that did not match is a typo, not fixed text.
        $stripped = (string) preg_replace(self::PLACEHOLDER_PATTERN, '', $template);
        if (str_contains($stripped, '{#') || str_contains($stripped, '#}')) {
            throw new InvalidTemplate(
                'Template contains malformed placeholder syntax; use {#var#} (recognised names: '
                . implode(', ', self::PLACEHOLDER_NAMES) . ').'
            );
        }

        $parts = [];
        $types = [];
        $offset = 0;
        foreach ($matches[0] as $i => [$placeholder, $position]) {
            $parts[] = substr($template, $offset, $position - $offset);
            $types[] = strtolower($matches[1][$i][0]);
            $offset = $position + strlen($placeholder);
        }
        $parts[] = substr($template, $offset);

        $this->parts = $parts;
        $this->types = $types;
    }

    public static function fromString(string $template, ?int $maxVariableLength = null): self
    {
        return new self($template, $maxVariableLength);
    }

    /** The original template text, exactly as given. */
    public function template(): string
    {
        return $this->template;
    }

    /** Number of `{#var#}` placeholders. */
    public function variableCount(): int
    {
        return count($this->types);
    }

    /**
     * Lower-case placeholder names in order, e.g. ['var', 'numeric'].
     *
     * @return list<string>
     */
    public function placeholderTypes(): array
    {
        return $this->types;
    }

    /** The configured per-variable maximum length, or null for no limit. */
    public function maxVariableLength(): ?int
    {
        return $this->maxVariableLength;
    }

    /**
     * Substitute variables into the placeholders, in order.
     *
     * The count must match exactly. Each value must be a non-empty string
     * (integers are cast); whitespace-only values, values containing line
     * breaks or placeholder-like text (`{#`, `#}`), and values longer than
     * the configured maximum are rejected. Values are inserted as given —
     * they are not trimmed.
     *
     * @param array<int, string|int>          $variables        Values in placeholder order.
     * @param array<int, int|null>|int|null   $maxVariableLengths Optional per-variable
     *        maximum lengths overriding the constructor limit: a single int applies
     *        to every variable; an array gives a limit (or null) per position and
     *        must have the same count as $variables.
     */
    public function render(array $variables, array|int|null $maxVariableLengths = null): string
    {
        $variables = array_values($variables);
        $expected = $this->variableCount();

        if (count($variables) !== $expected) {
            throw new InvalidVariable(sprintf(
                'Template expects %d variable(s), %d given.',
                $expected,
                count($variables),
            ));
        }

        $limits = $this->resolveLimits($maxVariableLengths, $expected);

        $rendered = $this->parts[0];
        foreach ($variables as $i => $variable) {
            $value = $this->validateVariable($variable, $i, $limits[$i]);
            $rendered .= $value . $this->parts[$i + 1];
        }

        return $rendered;
    }

    /**
     * Render and analyse the result (encoding and SMS segments) in one step.
     *
     * @param array<int, string|int>        $variables
     * @param array<int, int|null>|int|null $maxVariableLengths
     */
    public function message(array $variables, array|int|null $maxVariableLengths = null): SmsMessage
    {
        return SegmentCounter::analyze($this->render($variables, $maxVariableLengths));
    }

    /**
     * @param array<int, int|null>|int|null $maxVariableLengths
     * @return list<int|null>
     */
    private function resolveLimits(array|int|null $maxVariableLengths, int $count): array
    {
        if ($maxVariableLengths === null) {
            return array_fill(0, $count, $this->maxVariableLength);
        }
        if (is_int($maxVariableLengths)) {
            if ($maxVariableLengths < 1) {
                throw new InvalidVariable('Maximum variable length must be at least 1.');
            }

            return array_fill(0, $count, $maxVariableLengths);
        }

        $limits = array_values($maxVariableLengths);
        if (count($limits) !== $count) {
            throw new InvalidVariable(sprintf(
                'Per-variable length limits must have %d entries, %d given.',
                $count,
                count($limits),
            ));
        }
        foreach ($limits as $limit) {
            if ($limit !== null && (!is_int($limit) || $limit < 1)) {
                throw new InvalidVariable('Each maximum variable length must be an integer of at least 1, or null.');
            }
        }

        return $limits;
    }

    private function validateVariable(mixed $variable, int $index, ?int $limit): string
    {
        $position = $index + 1;
        if (is_int($variable)) {
            $variable = (string) $variable;
        }
        if (!is_string($variable)) {
            throw new InvalidVariable(sprintf('Variable %d must be a string or integer.', $position));
        }
        if (!mb_check_encoding($variable, 'UTF-8')) {
            throw new InvalidVariable(sprintf('Variable %d must be valid UTF-8.', $position));
        }
        if (trim($variable) === '') {
            throw new InvalidVariable(sprintf('Variable %d must not be empty.', $position));
        }
        if (str_contains($variable, "\n") || str_contains($variable, "\r")) {
            throw new InvalidVariable(sprintf('Variable %d must not contain line breaks.', $position));
        }
        if (str_contains($variable, '{#') || str_contains($variable, '#}')) {
            throw new InvalidVariable(sprintf('Variable %d must not contain placeholder-like text ({# or #}).', $position));
        }
        if ($limit !== null && mb_strlen($variable, 'UTF-8') > $limit) {
            throw new InvalidVariable(sprintf(
                'Variable %d is %d characters; the maximum allowed is %d.',
                $position,
                mb_strlen($variable, 'UTF-8'),
                $limit,
            ));
        }

        return $variable;
    }
}
