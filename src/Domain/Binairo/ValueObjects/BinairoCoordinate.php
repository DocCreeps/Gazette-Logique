<?php

declare(strict_types=1);

namespace Domain\Binairo\ValueObjects;

use InvalidArgumentException;

/**
 * Immutable 0-based (row, col) coordinate on an NxN Binairo board.
 */
final readonly class BinairoCoordinate
{
    public function __construct(
        public int $row,
        public int $col,
        public BinairoSize $size,
    ) {
        $n = $size->value;
        if ($row < 0 || $row >= $n || $col < 0 || $col >= $n) {
            throw new InvalidArgumentException("Invalid Binairo coordinate ({$row}, {$col}) for size {$n}.");
        }
    }

    public static function fromIndex(int $index, BinairoSize $size): self
    {
        $n = $size->value;
        if ($index < 0 || $index >= $size->totalCells()) {
            throw new InvalidArgumentException("Invalid Binairo cell index {$index} for size {$n}.");
        }

        return new self(intdiv($index, $n), $index % $n, $size);
    }

    public function toIndex(): int
    {
        return $this->row * $this->size->value + $this->col;
    }

    public function equals(self $other): bool
    {
        return $this->size === $other->size
            && $this->row === $other->row
            && $this->col === $other->col;
    }

    public function label(): string
    {
        return sprintf('L%dC%d', $this->row + 1, $this->col + 1);
    }
}
