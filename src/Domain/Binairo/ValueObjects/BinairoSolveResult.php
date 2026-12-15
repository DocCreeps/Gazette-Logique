<?php

declare(strict_types=1);

namespace Domain\Binairo\ValueObjects;

/**
 * Immutable result returned by the Binairo solver.
 */
final readonly class BinairoSolveResult
{
    public function __construct(
        public BinairoSolveStatus $status,
        public ?BinairoGrid $solution,
        public int $solutionsFound,
    ) {}
}
