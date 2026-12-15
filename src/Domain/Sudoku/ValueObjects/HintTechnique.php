<?php

declare(strict_types=1);

namespace Domain\Sudoku\ValueObjects;

/**
 * Reasoning technique used to deduce a Sudoku hint step.
 */
enum HintTechnique: string
{
    case NakedSingle = 'naked_single';
    case HiddenSingle = 'hidden_single';
    case NakedPair = 'naked_pair';
    case LogicalDeduction = 'logical_deduction';

    public function label(): string
    {
        return match ($this) {
            self::NakedSingle => 'Singleton nu',
            self::HiddenSingle => 'Singleton caché',
            self::NakedPair => 'Paire nue',
            self::LogicalDeduction => 'Déduction avancée',
        };
    }
}
