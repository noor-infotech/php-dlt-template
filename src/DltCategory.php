<?php

declare(strict_types=1);

namespace NoorInfotech\DltTemplate;

use NoorInfotech\DltTemplate\Exception\InvalidCategory;

/**
 * A DLT message category.
 *
 * This validates the category name only. It is not compliance advice:
 * which category a message belongs in, consent rules, permitted hours
 * and DND behaviour are decided by TRAI regulation, your operator and
 * your aggregator — confirm with your DLT platform.
 */
enum DltCategory: string
{
    case Promotional = 'promotional';
    case Transactional = 'transactional';
    case ServiceImplicit = 'service-implicit';
    case ServiceExplicit = 'service-explicit';

    /**
     * Parse a category string, tolerating case, spaces and underscores
     * ("Service Implicit", "service_implicit", "SERVICE-EXPLICIT").
     */
    public static function fromString(string $category): self
    {
        $normalised = str_replace(['_', ' '], '-', strtolower(trim($category)));

        return self::tryFrom($normalised)
            ?? throw new InvalidCategory(sprintf(
                'Unknown DLT category "%s"; expected one of: %s.',
                $category,
                implode(', ', array_map(static fn (self $c): string => $c->value, self::cases())),
            ));
    }

    public static function isValid(string $category): bool
    {
        try {
            self::fromString($category);

            return true;
        } catch (InvalidCategory) {
            return false;
        }
    }

    /**
     * The sender-header kind commonly associated with this category:
     * alphabetic for transactional/service, numeric for promotional.
     *
     * Advisory only — header rules have changed over time and vary by
     * operator. Do not treat this as a compliance rule.
     */
    public function commonlyExpectedSenderKind(): string
    {
        return $this === self::Promotional ? 'numeric' : 'alphabetic';
    }
}
