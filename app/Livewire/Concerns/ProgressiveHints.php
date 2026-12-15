<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use Carbon\CarbonImmutable;
use Domain\Shared\ValueObjects\Difficulty;

/**
 * Progressive hint unlocking shared by the solo game components: hints are earned per minute of play or per six valid
 * placements, capped by the grid's maximum. Requires $maxHints, $hintsUsed and $startedAt.
 */
trait ProgressiveHints
{
    public const int HINT_RECHARGE_SECONDS = 60;

    public const int HINT_RECHARGE_PLACEMENTS = 6;

    private function maxHintsFor(string $difficulty, int $size = 9): int
    {
        $base = match ($difficulty) {
            'easy' => 2,
            'hard' => 4,
            'expert' => 5,
            default => 3,
        };

        return $size >= 10 ? $base + 1 : $base;
    }

    private function remainingHints(int $validPlacements): int
    {
        $elapsedSeconds = max(0, CarbonImmutable::now()->timestamp - $this->startedAt);

        $unlockedTotal = min(
            $this->maxHints,
            intdiv($elapsedSeconds, self::HINT_RECHARGE_SECONDS) + intdiv($validPlacements, self::HINT_RECHARGE_PLACEMENTS),
        );

        return max(0, $unlockedTotal - $this->hintsUsed);
    }

    /**
     * Difficulty choices offered by the game pickers.
     *
     * @return list<array{value: string, label: string, description: string}>
     */
    public function difficulties(): array
    {
        return array_map(
            static fn (Difficulty $d): array => [
                'value' => $d->value,
                'label' => $d->label(),
                'description' => $d->description(),
            ],
            Difficulty::cases(),
        );
    }
}
