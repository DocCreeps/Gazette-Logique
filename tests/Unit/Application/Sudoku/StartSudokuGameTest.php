<?php

use Application\Sudoku\UseCases\StartSudokuGame;
use Domain\Shared\ValueObjects\Difficulty;
use Domain\Sudoku\Repositories\SudokuPuzzleRepository;
use Domain\Sudoku\Services\SudokuRules;
use Domain\Sudoku\Services\SudokuSolver;
use Domain\Sudoku\ValueObjects\GeneratedSudoku;
use Domain\Sudoku\ValueObjects\SudokuGrid;

test('starts a new game from repository pool when available', function () {
    $puzzle = SudokuGrid::fromString('530070000600195000098000060800060003400803001700020006060000280000419005000080079');
    $solution = SudokuGrid::fromString('534678912672195348198342567859761423426853791713924856961537284287419635345286179');

    $repo = new class(new GeneratedSudoku($puzzle, $solution, Difficulty::Medium, 30)) implements SudokuPuzzleRepository
    {
        public function __construct(private GeneratedSudoku $stored) {}

        public function findRandomByDifficulty(Difficulty $difficulty): GeneratedSudoku
        {
            return $this->stored;
        }

        public function findByNumber(Difficulty $difficulty, int $number): GeneratedSudoku
        {
            throw new LogicException('unused');
        }
    };

    $useCase = new StartSudokuGame($repo, new SudokuSolver, new SudokuRules);
    $dto = $useCase->execute(Difficulty::Medium);

    expect($dto->puzzle)->toBe($puzzle->toString())
        ->and($dto->solution)->toBe($solution->toString())
        ->and($dto->difficulty)->toBe('medium')
        ->and($dto->difficultyLabel)->toBe('Moyen')
        ->and($dto->cluesCount)->toBe(30);
});

test('starts a game from a custom uniquely solvable puzzle string', function () {
    $repo = Mockery::mock(SudokuPuzzleRepository::class);
    $useCase = new StartSudokuGame($repo, new SudokuSolver, new SudokuRules);

    $custom = '530070000600195000098000060800060003400803001700020006060000280000419005000080079';
    $dto = $useCase->fromCustomGrid($custom);

    expect($dto)->not->toBeNull()
        ->and($dto->puzzle)->toBe($custom)
        ->and($dto->solution)->toBe('534678912672195348198342567859761423426853791713924856961537284287419635345286179')
        ->and($dto->difficultyLabel)->toBe('Personnalisée');
});
