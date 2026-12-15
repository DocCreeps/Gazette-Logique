<?php

declare(strict_types=1);

namespace Domain\Binairo\ValueObjects;

use Domain\Shared\ValueObjects\Difficulty;

/**
 * Immutable output of the Binairo puzzle generator.
 */
final readonly class GeneratedBinairo
{
    public function __construct(
        public BinairoGrid $puzzle,
        public BinairoGrid $solution,
        public BinairoSize $size,
        public Difficulty $difficulty,
        public int $cluesCount,
        /** Permanent grid number (the generation seed) when the grid is reproducible from it. */
        public ?int $number = null,
    ) {}

    public function withNumber(int $number): self
    {
        return new self($this->puzzle, $this->solution, $this->size, $this->difficulty, $this->cluesCount, $number);
    }
}
