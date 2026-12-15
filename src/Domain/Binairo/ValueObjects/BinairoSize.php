<?php

declare(strict_types=1);

namespace Domain\Binairo\ValueObjects;

use Domain\Shared\ValueObjects\Difficulty;

/**
 * Supported even square grid sizes for Binairo / Takuzu.
 */
enum BinairoSize: int
{
    case Six = 6;
    case Eight = 8;
    case Ten = 10;
    case Twelve = 12;

    public function label(): string
    {
        return sprintf('%d×%d', $this->value, $this->value);
    }

    /** @return list<array{value: int, label: string}> */
    public static function options(): array
    {
        return array_map(
            static fn (self $size): array => [
                'value' => $size->value,
                'label' => $size->label(),
            ],
            self::cases(),
        );
    }

    public function half(): int
    {
        return intdiv($this->value, 2);
    }

    public function totalCells(): int
    {
        return $this->value * $this->value;
    }

    /**
     * Target number of given clues for a given difficulty on this board size.
     *
     * @return array{0: int, 1: int}
     */
    public function targetCluesRange(Difficulty $difficulty): array
    {
        $total = $this->totalCells();

        return match ($difficulty) {
            Difficulty::Easy => [(int) round($total * 0.45), (int) round($total * 0.52)],
            Difficulty::Medium => [(int) round($total * 0.36), (int) round($total * 0.42)],
            Difficulty::Hard => [(int) round($total * 0.28), (int) round($total * 0.34)],
            Difficulty::Expert => [(int) round($total * 0.21), (int) round($total * 0.26)],
        };
    }
}
