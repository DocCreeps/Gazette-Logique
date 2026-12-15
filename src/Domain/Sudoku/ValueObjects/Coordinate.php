<?php

declare(strict_types=1);

namespace Domain\Sudoku\ValueObjects;

use InvalidArgumentException;

/**
 * Immutable 0-based (row, col) coordinate on a 9x9 Sudoku board.
 */
final readonly class Coordinate
{
    public function __construct(
        public int $row,
        public int $col,
    ) {
        if ($row < 0 || $row > 8 || $col < 0 || $col > 8) {
            throw new InvalidArgumentException("Invalid Sudoku coordinate ({$row}, {$col}).");
        }
    }

    public static function fromIndex(int $index): self
    {
        if ($index < 0 || $index > 80) {
            throw new InvalidArgumentException("Invalid Sudoku cell index {$index}.");
        }

        return new self(intdiv($index, 9), $index % 9);
    }

    /**
     * @return list<self>
     */
    public static function all(): array
    {
        $coords = [];
        for ($index = 0; $index < 81; $index++) {
            $coords[] = self::fromIndex($index);
        }

        return $coords;
    }

    /**
     * @return list<self>
     */
    public static function rowCoordinates(int $row): array
    {
        $coords = [];
        for ($col = 0; $col < 9; $col++) {
            $coords[] = new self($row, $col);
        }

        return $coords;
    }

    /**
     * @return list<self>
     */
    public static function colCoordinates(int $col): array
    {
        $coords = [];
        for ($row = 0; $row < 9; $row++) {
            $coords[] = new self($row, $col);
        }

        return $coords;
    }

    /**
     * @return list<self>
     */
    public static function boxCoordinates(int $box): array
    {
        if ($box < 0 || $box > 8) {
            throw new InvalidArgumentException("Invalid Sudoku box index {$box}.");
        }

        $startRow = intdiv($box, 3) * 3;
        $startCol = ($box % 3) * 3;
        $coords = [];

        for ($r = 0; $r < 3; $r++) {
            for ($c = 0; $c < 3; $c++) {
                $coords[] = new self($startRow + $r, $startCol + $c);
            }
        }

        return $coords;
    }

    public function box(): int
    {
        return intdiv($this->row, 3) * 3 + intdiv($this->col, 3);
    }

    public function toIndex(): int
    {
        return $this->row * 9 + $this->col;
    }

    public function equals(self $other): bool
    {
        return $this->row === $other->row && $this->col === $other->col;
    }

    public function label(): string
    {
        return sprintf('L%dC%d', $this->row + 1, $this->col + 1);
    }
}
