<?php

declare(strict_types=1);

namespace Application\Binairo\DTOs;

/**
 * Data transfer object describing a playable Binairo session.
 */
final readonly class BinairoGameDTO
{
    public function __construct(
        public string $puzzle,
        public string $solution,
        public int $size,
        public string $sizeLabel,
        public string $difficulty,
        public string $difficultyLabel,
        public int $cluesCount,
        /** Permanent grid number (the generation seed), when it has one. */
        public ?int $number = null,
        /** Short reference such as "6-easy-123", usable in /binairo/grille/{reference}. */
        public ?string $reference = null,
    ) {}
}
