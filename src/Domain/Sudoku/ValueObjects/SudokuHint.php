<?php

declare(strict_types=1);

namespace Domain\Sudoku\ValueObjects;

/**
 * Immutable next-step hint with explanation and coordinates to highlight.
 */
final readonly class SudokuHint
{
    /**
     * @param  list<Coordinate>  $highlightCoordinates
     */
    public function __construct(
        public Coordinate $coordinate,
        public int $digit,
        public HintTechnique $technique,
        public string $explanation,
        public array $highlightCoordinates = [],
    ) {}
}
