<?php

declare(strict_types=1);

namespace Domain\Versus;

use Domain\Binairo\Services\BinairoRules;
use Domain\Binairo\ValueObjects\BinairoGrid;
use Domain\Binairo\ValueObjects\BinairoSize;
use Domain\Shared\ValueObjects\GameMode;
use Domain\Sudoku\Services\SudokuRules;
use Domain\Sudoku\ValueObjects\SudokuGrid;

/**
 * Pure Versus rules: ranking, mistake detection, completed units, progressive hint unlocking.
 */
final class VersusRules
{
    public const int MAX_HINTS = 2;

    public const int PRESENCE_REFRESH_SECONDS = 15;

    public const int PRESENCE_TIMEOUT_SECONDS = 45;

    public const int FORFEIT_AFTER_SECONDS = 120;

    public function __construct(
        private readonly SudokuRules $sudokuRules = new SudokuRules,
        private readonly BinairoRules $binairoRules = new BinairoRules,
    ) {}

    public static function gridSize(GameMode $mode, mixed $size): int
    {
        return $mode === GameMode::Binairo ? (int) ($size ?: 6) : 9;
    }

    public static function blank(GameMode $mode): string
    {
        return $mode === GameMode::Binairo ? '.' : '0';
    }

    /** Regex a submitted grid must match for this room. */
    public static function gridPattern(GameMode $mode, int $size): string
    {
        return $mode === GameMode::Binairo ? '/^[01.]{'.($size * $size).'}$/' : '/^[0-9]{81}$/';
    }

    /**
     * Cells that currently break a rule (duplicate in a row/column/box for Sudoku, Binairo rules otherwise).
     *
     * @return array<int, true>
     */
    public function conflictIndices(GameMode $mode, int $size, string $grid): array
    {
        $indices = $mode === GameMode::Binairo
            ? $this->binairoRules->conflictsFor(BinairoGrid::fromString($grid, BinairoSize::from($size)))
            : $this->sudokuRules->conflictsFor(SudokuGrid::fromString($grid));

        return array_fill_keys($indices, true);
    }

    /**
     * Finished grids first (by finish time, errors, elapsed), then by progress, errors and elapsed time.
     *
     * @param  list<Player>  $players
     * @return list<Player>
     */
    public function rank(array $players): array
    {
        usort($players, static function (Player $a, Player $b): int {
            if ($a->hasCompleted() !== $b->hasCompleted()) {
                return $a->hasCompleted() ? -1 : 1;
            }
            if ($a->hasCompleted() && $b->hasCompleted()) {
                return ($a->completedAt <=> $b->completedAt)
                    ?: ($a->errors <=> $b->errors)
                    ?: ($a->elapsedSeconds <=> $b->elapsedSeconds);
            }

            return ($b->progress <=> $a->progress)
                ?: ($a->errors <=> $b->errors)
                ?: ($a->elapsedSeconds <=> $b->elapsedSeconds);
        });

        return $players;
    }

    /**
     * Number of hints a player has unlocked so far: one after the room delay, then one per minute or six valid placements.
     */
    public function unlockedHints(Room $room, string $grid, int $now): int
    {
        $delay = max(0, $room->settings->hintDelaySeconds);
        $elapsed = max(0, $now - (int) $room->startedAt);

        if ($elapsed < $delay) {
            return 0;
        }

        $puzzle = $room->puzzle;
        $size = $puzzle->gridSize();
        $blank = $puzzle->blank();
        $solutionCheck = $room->settings->checksAgainstSolution();
        $conflicts = $solutionCheck ? [] : $this->conflictIndices($puzzle->mode, $size, $grid);

        $validPlacements = 0;
        for ($index = 0; $index < $size * $size; $index++) {
            if ($puzzle->grid[$index] !== $blank || $grid[$index] === $blank) {
                continue;
            }

            $isValid = $solutionCheck ? $grid[$index] === $puzzle->solution[$index] : ! isset($conflicts[$index]);
            if ($isValid) {
                $validPlacements++;
            }
        }

        return min(self::MAX_HINTS, 1 + intdiv($elapsed - $delay, 60) + intdiv($validPlacements, 6));
    }

    public function hintLockedMessage(Room $room, Player $player, int $now): string
    {
        if ($player->hintsUsed === 0) {
            $delay = max(0, $room->settings->hintDelaySeconds);
            $elapsed = max(0, $now - (int) $room->startedAt);

            return sprintf('Le premier indice sera disponible dans %d s.', max(0, $delay - $elapsed));
        }

        return 'Le prochain indice se débloque après 60 s de plus ou 6 placements corrects.';
    }

    /**
     * Rows / columns / boxes that were incomplete in $oldGrid and are valid in $newGrid.
     *
     * @return list<array{type: string, label: string}>
     */
    public function completedUnits(string $oldGrid, string $newGrid, GameMode $mode, int $size): array
    {
        $completed = [];

        if ($mode === GameMode::Binairo) {
            for ($line = 0; $line < $size; $line++) {
                foreach ([['row', 'une ligne', true], ['column', 'une colonne', false]] as [$type, $label, $isRow]) {
                    if (! $this->isValidBinairoLine($oldGrid, $line, $isRow, $size) && $this->isValidBinairoLine($newGrid, $line, $isRow, $size)) {
                        $completed[] = ['type' => $type, 'label' => $label];
                    }
                }
            }

            return $completed;
        }

        foreach ($this->sudokuUnits() as $unit) {
            if (! $this->isCompleteUnit($oldGrid, $unit['indices']) && $this->isCompleteUnit($newGrid, $unit['indices'])) {
                $completed[] = ['type' => $unit['type'], 'label' => $unit['label']];
            }
        }

        return $completed;
    }

    /** @return list<array{type: string, label: string, indices: list<int>}> */
    private function sudokuUnits(): array
    {
        $units = [];
        for ($row = 0; $row < 9; $row++) {
            $units[] = ['type' => 'row', 'label' => 'une ligne', 'indices' => range($row * 9, $row * 9 + 8)];
            $column = [];
            for ($offset = 0; $offset < 9; $offset++) {
                $column[] = $offset * 9 + $row;
            }
            $units[] = ['type' => 'column', 'label' => 'une colonne', 'indices' => $column];
        }

        for ($boxRow = 0; $boxRow < 3; $boxRow++) {
            for ($boxColumn = 0; $boxColumn < 3; $boxColumn++) {
                $indices = [];
                for ($rowOffset = 0; $rowOffset < 3; $rowOffset++) {
                    for ($columnOffset = 0; $columnOffset < 3; $columnOffset++) {
                        $indices[] = ($boxRow * 3 + $rowOffset) * 9 + ($boxColumn * 3 + $columnOffset);
                    }
                }
                $units[] = ['type' => 'box', 'label' => 'un carré', 'indices' => $indices];
            }
        }

        return $units;
    }

    private function isValidBinairoLine(string $grid, int $line, bool $isRow, int $size): bool
    {
        $values = [];
        $zeros = 0;
        $ones = 0;
        for ($offset = 0; $offset < $size; $offset++) {
            $index = $isRow ? $line * $size + $offset : $offset * $size + $line;
            $value = $grid[$index];
            if ($value === '.') {
                return false;
            }
            $values[] = $value;
            $zeros += $value === '0' ? 1 : 0;
            $ones += $value === '1' ? 1 : 0;
            if ($offset >= 2 && $value === $values[$offset - 1] && $value === $values[$offset - 2]) {
                return false;
            }
        }

        if ($zeros !== intdiv($size, 2) || $ones !== intdiv($size, 2)) {
            return false;
        }

        $signature = implode('', $values);
        for ($other = 0; $other < $size; $other++) {
            if ($other === $line) {
                continue;
            }
            $otherValues = [];
            for ($offset = 0; $offset < $size; $offset++) {
                $index = $isRow ? $other * $size + $offset : $offset * $size + $other;
                if ($grid[$index] === '.') {
                    continue 2;
                }
                $otherValues[] = $grid[$index];
            }
            if (implode('', $otherValues) === $signature) {
                return false;
            }
        }

        return true;
    }

    /** @param list<int> $indices */
    private function isCompleteUnit(string $grid, array $indices): bool
    {
        $digits = [];
        foreach ($indices as $index) {
            $digit = $grid[$index];
            if ($digit === '0' || isset($digits[$digit])) {
                return false;
            }
            $digits[$digit] = true;
        }

        return true;
    }
}
