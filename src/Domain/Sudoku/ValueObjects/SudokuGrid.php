<?php

declare(strict_types=1);

namespace Domain\Sudoku\ValueObjects;

use InvalidArgumentException;

/**
 * Immutable representation of a 9x9 Sudoku board (0 represents an empty cell).
 */
final readonly class SudokuGrid
{
    /**
     * Upper bound on the raw input length (81 cells plus generous whitespace),
     * checked before any regex work so oversized payloads are rejected cheaply.
     */
    public const int MAX_INPUT_LENGTH = 256;

    /**
     * @param  list<int>  $cells
     */
    private function __construct(
        private array $cells,
    ) {
        if (count($cells) !== 81) {
            throw new InvalidArgumentException('Sudoku grid must contain exactly 81 cells.');
        }
    }

    public static function empty(): self
    {
        return new self(array_fill(0, 81, 0));
    }

    public static function fromString(string $grid): self
    {
        if (strlen($grid) > self::MAX_INPUT_LENGTH) {
            throw new InvalidArgumentException('Sudoku string is too long.');
        }

        $normalized = preg_replace('/\s+/', '', $grid) ?? '';
        if (strlen($normalized) !== 81) {
            throw new InvalidArgumentException('Sudoku string must contain exactly 81 cells.');
        }

        $cells = [];
        for ($i = 0; $i < 81; $i++) {
            $char = $normalized[$i];
            if ($char === '.') {
                $cells[] = 0;

                continue;
            }
            if (! ctype_digit($char)) {
                throw new InvalidArgumentException("Invalid Sudoku character '{$char}' at position {$i}.");
            }
            $cells[] = (int) $char;
        }

        return new self($cells);
    }

    /**
     * @param  array<int, array<int, int>>  $rows
     */
    public static function fromArray(array $rows): self
    {
        if (count($rows) !== 9) {
            throw new InvalidArgumentException('Sudoku array must have 9 rows.');
        }

        $cells = [];
        foreach ($rows as $rowIndex => $row) {
            if (! is_array($row) || count($row) !== 9) {
                throw new InvalidArgumentException("Row {$rowIndex} must contain 9 cells.");
            }
            foreach ($row as $value) {
                if (! is_int($value) || $value < 0 || $value > 9) {
                    throw new InvalidArgumentException('Cell values must be integers between 0 and 9.');
                }
                $cells[] = $value;
            }
        }

        return new self($cells);
    }

    public function get(Coordinate $coord): int
    {
        return $this->cells[$coord->toIndex()];
    }

    public function withCell(Coordinate $coord, int $value): self
    {
        if ($value < 0 || $value > 9) {
            throw new InvalidArgumentException("Cell value must be between 0 and 9, got {$value}.");
        }

        $next = $this->cells;
        $next[$coord->toIndex()] = $value;

        return new self($next);
    }

    public function toString(): string
    {
        return implode('', $this->cells);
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
        return ! in_array(0, $this->cells, true);
    }

    public function filledCount(): int
    {
        $count = 0;
        foreach ($this->cells as $value) {
            if ($value !== 0) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * @return list<Coordinate>
     */
    public function emptyCoordinates(): array
    {
        $coords = [];
        foreach ($this->cells as $index => $value) {
            if ($value === 0) {
                $coords[] = Coordinate::fromIndex($index);
            }
        }

        return $coords;
    }

    /**
     * Returns the 20 unique peer coordinates sharing the same row, column, or 3x3 box.
     *
     * @return list<Coordinate>
     */
    public function peers(Coordinate $coord): array
    {
        $seen = [$coord->toIndex() => true];
        $peers = [];

        $units = [
            Coordinate::rowCoordinates($coord->row),
            Coordinate::colCoordinates($coord->col),
            Coordinate::boxCoordinates($coord->box()),
        ];

        foreach ($units as $unit) {
            foreach ($unit as $candidate) {
                $idx = $candidate->toIndex();
                if (! isset($seen[$idx])) {
                    $seen[$idx] = true;
                    $peers[] = $candidate;
                }
            }
        }

        return $peers;
    }
}
