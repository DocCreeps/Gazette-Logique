<?php

declare(strict_types=1);

namespace Domain\Binairo\ValueObjects;

use Domain\Shared\ValueObjects\Difficulty;

/**
 * Immutable difficulty analysis report for a Binairo puzzle.
 */
final readonly class BinairoDifficultyReport
{
    public function __construct(
        public Difficulty $difficulty,
        public bool $solvableBasic,
        public bool $solvableWithoutGuessing,
        public int $lookaheadSteps,
        public int $backtracksNeeded,
        public int $cluesCount,
    ) {}
}
