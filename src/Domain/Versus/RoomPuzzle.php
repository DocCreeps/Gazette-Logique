<?php

declare(strict_types=1);

namespace Domain\Versus;

use Domain\Shared\ValueObjects\GameMode;

/** The grid every player of a room races on. The solution never leaves the server. */
final readonly class RoomPuzzle
{
    public function __construct(
        public GameMode $mode,
        public ?int $size,
        public ?string $sizeLabel,
        public string $difficulty,
        public string $grid,
        public string $solution,
        public ?int $number,
    ) {}

    public function gridSize(): int
    {
        return VersusRules::gridSize($this->mode, $this->size);
    }

    public function totalCells(): int
    {
        return $this->gridSize() ** 2;
    }

    public function blank(): string
    {
        return VersusRules::blank($this->mode);
    }

    public function isBinairo(): bool
    {
        return $this->mode === GameMode::Binairo;
    }
}
