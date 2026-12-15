<?php

declare(strict_types=1);

namespace Domain\Versus;

/** Options chosen by the host when the room is created. */
final readonly class RoomSettings
{
    /** @param array<string, bool> $helpers */
    public function __construct(
        public string $visibility,
        public int $maxPlayers,
        public bool $allowHints,
        public int $hintDelaySeconds,
        public array $helpers,
    ) {}

    public function checksAgainstSolution(): bool
    {
        return (bool) ($this->helpers['checkAgainstSolution'] ?? false);
    }
}
