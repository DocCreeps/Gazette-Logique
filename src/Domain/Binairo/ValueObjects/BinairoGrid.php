<?php

declare(strict_types=1);

namespace Domain\Binairo\ValueObjects;

use InvalidArgumentException;

/**
 * Immutable representation of an NxN Binairo board (-1 = empty, 0 = zero, 1 = one).
 */
final readonly class BinairoGrid
{
    public const int EMPTY = -1;

    /**
     * Upper bound on the raw input length (12×12 = 144 cells plus generous whitespace),
     * checked before any regex work so oversized payloads are rejected cheaply.
     */
    public const int MAX_INPUT_LENGTH = 512;

    /**
     * @param  list<int>  $cells
     */
    private function __construct(
        public BinairoSize $size,
        private array $cells,
    ) {
        if (count($cells) !== $size->totalCells()) {
            throw new InvalidArgumentException(
                sprintf('Binairo grid of size %s must contain %d cells.', $size->label(), $size->totalCells()),
            );
        }
    }

    public static function empty(BinairoSize $size): self
    {
        return new self($size, array_fill(0, $size->totalCells(), self::EMPTY));
    }

    public static function fromString(string $grid, BinairoSize $size): self
    {
        if (strlen($grid) > self::MAX_INPUT_LENGTH) {
            throw new InvalidArgumentException('Binairo string is too long.');
        }

        $normalized = preg_replace('/\s+/', '', $grid) ?? '';
        $expected = $size->totalCells();

        if (strlen($normalized) !== $expected) {
            throw new InvalidArgumentException(
                sprintf('Binairo string must contain %d characters, got %d.', $expected, strlen($normalized)),
            );
        }

        $cells = [];
        for ($i = 0; $i < $expected; $i++) {
            $char = $normalized[$i];
            $cells[] = match ($char) {
                '.', '_' => self::EMPTY,
                '0' => 0,
                '1' => 1,
                default => throw new InvalidArgumentException("Invalid Binairo character '{$char}' at position {$i}."),
            };
        }

        return new self($size, $cells);
    }

    /**
     * @param  array<array-key, mixed>  $cells
     */
    public static function fromFlatArray(array $cells, BinairoSize $size): self
    {
        $validated = [];
        foreach ($cells as $value) {
            if (! is_int($value) || $value < self::EMPTY || $value > 1) {
                throw new InvalidArgumentException('Binairo cell values must be -1, 0, or 1.');
            }
            $validated[] = $value;
        }

        return new self($size, $validated);
    }

    public function get(BinairoCoordinate $coord): int
    {
        return $this->cells[$coord->toIndex()];
    }

    public function withCell(BinairoCoordinate $coord, int $value): self
    {
        if ($value < self::EMPTY || $value > 1) {
            throw new InvalidArgumentException("Invalid Binairo value {$value}.");
        }

        $next = $this->cells;
        $next[$coord->toIndex()] = $value;

        return new self($this->size, $next);
    }

    public function toString(): string
    {
        $chars = '';
        foreach ($this->cells as $value) {
            $chars .= match ($value) {
                0 => '0',
                1 => '1',
                default => '.',
            };
        }

        return $chars;
    }

    /**
     * @return list<int>
     */
    public function toFlatArray(): array
    {
        return $this->cells;
    }

    public function isComplete(): bool
    {
        return ! in_array(self::EMPTY, $this->cells, true);
    }

    public function filledCount(): int
    {
        $count = 0;
        foreach ($this->cells as $value) {
            if ($value !== self::EMPTY) {
                $count++;
            }
        }

        return $count;
    }
}
