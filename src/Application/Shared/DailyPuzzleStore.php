<?php

declare(strict_types=1);

namespace Application\Shared;

use Domain\Binairo\Services\BinairoGenerator;
use Domain\Binairo\ValueObjects\BinairoSize;
use Domain\Shared\ValueObjects\Difficulty;
use Domain\Shared\ValueObjects\GameMode;
use Domain\Shared\ValueObjects\GridReference;
use Domain\Sudoku\Services\SudokuPuzzleLibrary;

/**
 * The shared puzzle of the day, derived from the date alone: the day fixes the difficulty and the grid number, so any
 * server computes the same grid without coordination, and nothing needs to be cached or scheduled.
 * (Both games are generated deterministically from their seed; no puzzle storage is required.)
 */
final class DailyPuzzleStore
{
    public function __construct(
        private readonly SudokuPuzzleLibrary $sudokuLibrary,
        private readonly BinairoGenerator $binairoGenerator,
        private readonly Clock $clock,
    ) {}

    /** @return array{date: string, difficulty: string, puzzle: string, solution: string, clues_count: int, number: int} */
    public function sudoku(?string $date = null): array
    {
        $date ??= $this->today();
        $difficulty = $this->difficultyFor(GameMode::Sudoku, $date);
        $game = $this->sudokuLibrary->forNumber($difficulty, $this->numberFor(GameMode::Sudoku, $date));

        return $this->describe($date, $game->difficulty, $game->puzzle->toString(), $game->solution->toString(), $game->cluesCount, (int) $game->number);
    }

    /** @return array{date: string, difficulty: string, puzzle: string, solution: string, clues_count: int, number: int, size: int, size_label: string} */
    public function binairo(?string $date = null): array
    {
        $date ??= $this->today();
        $size = BinairoSize::Six;
        $difficulty = $this->difficultyFor(GameMode::Binairo, $date);
        $number = $this->numberFor(GameMode::Binairo, $date);

        $game = $this->binairoGenerator
            ->generate($size, $difficulty, GridReference::binairo($size, $difficulty, $number)->randomizer())
            ->withNumber($number);

        return $this->describe($date, $game->difficulty, $game->puzzle->toString(), $game->solution->toString(), $game->cluesCount, $number) + [
            'size' => $game->size->value,
            'size_label' => $game->size->label(),
        ];
    }

    /** Difficulty of the day for a game (stable for a given date). */
    public function difficultyFor(GameMode $mode, string $date): Difficulty
    {
        $cases = Difficulty::cases();

        return $cases[crc32("gazette:daily:difficulty:{$mode->value}:{$date}") % count($cases)];
    }

    /** Grid number of the day for a game (stable for a given date). */
    public function numberFor(GameMode $mode, string $date): int
    {
        return crc32("gazette:daily:number:{$mode->value}:{$date}") % 900_000_000 + 1;
    }

    private function today(): string
    {
        return $this->clock->today();
    }

    /** @return array{date: string, difficulty: string, puzzle: string, solution: string, clues_count: int, number: int} */
    private function describe(string $date, Difficulty $difficulty, string $puzzle, string $solution, int $clues, int $number): array
    {
        return [
            'date' => $date,
            'difficulty' => $difficulty->value,
            'puzzle' => $puzzle,
            'solution' => $solution,
            'clues_count' => $clues,
            'number' => $number,
        ];
    }
}
