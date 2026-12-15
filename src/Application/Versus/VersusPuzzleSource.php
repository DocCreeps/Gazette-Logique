<?php

declare(strict_types=1);

namespace Application\Versus;

use Domain\Binairo\Services\BinairoGenerator;
use Domain\Binairo\ValueObjects\BinairoSize;
use Domain\Shared\Exceptions\GenerationTimedOut;
use Domain\Shared\ValueObjects\Difficulty;
use Domain\Shared\ValueObjects\GameMode;
use Domain\Shared\ValueObjects\GridReference;
use Domain\Sudoku\Repositories\SudokuPuzzleRepository;
use Domain\Versus\PuzzleUnavailable;

/**
 * Picks the grid of a Versus room: a numbered Sudoku grid (instant), or a numbered Binairo grid generated from a fresh random seed.
 */
final class VersusPuzzleSource
{
    /** Keep random room seeds visually distinct from small legacy grid numbers. */
    private const int ROOM_NUMBER_FLOOR = 100_000_000;

    private const float GENERATION_BUDGET_SECONDS = 6.0;

    public function __construct(
        private readonly SudokuPuzzleRepository $sudokuPuzzles,
        private readonly BinairoGenerator $binairoGenerator,
    ) {}

    /**
     * @param  string|null  $avoid  puzzle string that must not be returned again (rematch)
     * @return array{puzzle: string, solution: string, difficulty: string, number: int|null}
     */
    public function pick(GameMode $mode, ?BinairoSize $size, Difficulty $difficulty, ?string $avoid = null): array
    {
        return $mode === GameMode::Binairo
            ? $this->pickBinairo($size ?? BinairoSize::Six, $difficulty, $avoid)
            : $this->pickSudoku($difficulty, $avoid);
    }

    /** @return array{puzzle: string, solution: string, difficulty: string, number: int|null} */
    private function pickSudoku(Difficulty $difficulty, ?string $avoid): array
    {
        do {
            $game = $this->sudokuPuzzles->findRandomByDifficulty($difficulty);
        } while ($game->puzzle->toString() === $avoid);

        return ['puzzle' => $game->puzzle->toString(), 'solution' => $game->solution->toString(), 'difficulty' => $game->difficulty->value, 'number' => $game->number];
    }

    /** @return array{puzzle: string, solution: string, difficulty: string, number: int|null} */
    private function pickBinairo(BinairoSize $size, Difficulty $difficulty, ?string $avoid): array
    {
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $number = random_int(self::ROOM_NUMBER_FLOOR, GridReference::MAX_NUMBER);
            $reference = GridReference::binairo($size, $difficulty, $number);

            try {
                $game = $this->binairoGenerator
                    ->generate($size, $difficulty, $reference->randomizer(), microtime(true) + self::GENERATION_BUDGET_SECONDS)
                    ->withNumber($reference->number);
            } catch (GenerationTimedOut $e) {
                throw new PuzzleUnavailable('Cette grille met trop de temps à se préparer : choisissez une taille ou un niveau plus faciles.', previous: $e);
            }

            if ($game->puzzle->toString() !== $avoid) {
                return [
                    'puzzle' => $game->puzzle->toString(),
                    'solution' => $game->solution->toString(),
                    'difficulty' => $game->difficulty->value,
                    'number' => $game->number,
                ];
            }
        }

        throw new PuzzleUnavailable('Impossible de générer une nouvelle grille pour cette revanche. Réessayez.');
    }
}
