<?php

declare(strict_types=1);

namespace Domain\Shared\ValueObjects;

use Domain\Binairo\ValueObjects\BinairoSize;
use Domain\Shared\Random\SeededRandomizer;

/**
 * Permanent identity of a numbered grid: "hard-48213" (Sudoku) or "6-easy-123" (Binairo 6×6).
 * The number is the seed of the deterministic generation, so the same reference always yields the same grid.
 */
final readonly class GridReference
{
    /** Bump when the generation behaviour changes: every existing number would then mean a different grid. */
    public const int VERSION = 1;

    public const int MAX_NUMBER = 999_999_999;

    private function __construct(
        public GameMode $game,
        public Difficulty $difficulty,
        public int $number,
        public ?BinairoSize $size = null,
    ) {}

    public static function sudoku(Difficulty $difficulty, int $number): self
    {
        return new self(GameMode::Sudoku, $difficulty, self::clamp($number));
    }

    public static function binairo(BinairoSize $size, Difficulty $difficulty, int $number): self
    {
        return new self(GameMode::Binairo, $difficulty, self::clamp($number), $size);
    }

    public static function parseSudoku(string $ref): ?self
    {
        if (preg_match('/^(easy|medium|hard|expert)-([1-9]\d{0,8})$/', $ref, $m) !== 1) {
            return null;
        }

        return self::sudoku(Difficulty::from($m[1]), (int) $m[2]);
    }

    public static function parseBinairo(string $ref): ?self
    {
        if (preg_match('/^(6|8|10|12)-(easy|medium|hard|expert)-([1-9]\d{0,8})$/', $ref, $m) !== 1) {
            return null;
        }

        return self::binairo(BinairoSize::from((int) $m[1]), Difficulty::from($m[2]), (int) $m[3]);
    }

    public function toString(): string
    {
        return $this->size === null
            ? sprintf('%s-%d', $this->difficulty->value, $this->number)
            : sprintf('%d-%s-%d', $this->size->value, $this->difficulty->value, $this->number);
    }

    public function seedKey(): string
    {
        return sprintf('gazette:v%d:%s:%s:%s:%d', self::VERSION, $this->game->value, $this->size->value ?? '-', $this->difficulty->value, $this->number);
    }

    public function randomizer(): SeededRandomizer
    {
        return new SeededRandomizer($this->seedKey());
    }

    /** Keeps any integer inside the valid number range (1…MAX_NUMBER). */
    private static function clamp(int $number): int
    {
        return min(self::MAX_NUMBER, max(1, $number));
    }
}
