<?php

declare(strict_types=1);

namespace Domain\Binairo\ValueObjects;

/**
 * Reasoning technique used to deduce a Binairo step.
 */
enum BinairoHintTechnique: string
{
    case AdjacentPair = 'adjacent_pair';
    case Sandwich = 'sandwich';
    case LineQuota = 'line_quota';
    case LineUniqueness = 'line_uniqueness';
    case LogicalDeduction = 'logical_deduction';

    public function label(): string
    {
        return match ($this) {
            self::AdjacentPair => 'Paire adjacente',
            self::Sandwich => 'Case encadrée',
            self::LineQuota => 'Quota atteint',
            self::LineUniqueness => 'Unicité de ligne',
            self::LogicalDeduction => 'Déduction avancée',
        };
    }
}
