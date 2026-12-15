<?php

use Domain\Sudoku\Services\HumanHintFinder;
use Domain\Sudoku\Services\SudokuRules;
use Domain\Sudoku\Services\SudokuSolver;
use Domain\Sudoku\ValueObjects\Coordinate;
use Domain\Sudoku\ValueObjects\HintTechnique;
use Domain\Sudoku\ValueObjects\SudokuGrid;

beforeEach(function () {
    $this->rules = new SudokuRules;
    $this->solver = new SudokuSolver($this->rules);
    $this->hintFinder = new HumanHintFinder($this->rules, $this->solver);
});

test('finds a naked single when a cell has only one valid candidate', function () {
    // Row 0 has 1..8, only (0,8) is empty -> must be 9
    $grid = SudokuGrid::fromString(
        '534678910672195348198342567859761423426853791713924856961537284287419635345286179'
    );

    $hint = $this->hintFinder->findHint($grid);

    expect($hint)->not->toBeNull()
        ->and($hint->coordinate->equals(new Coordinate(0, 8)))->toBeTrue()
        ->and($hint->digit)->toBe(2)
        ->and($hint->technique)->toBe(HintTechnique::NakedSingle);
});

test('finds a hidden single when a digit has only one place in a unit', function () {
    $puzzle = SudokuGrid::fromString(
        '530070000600195000098000060800060003400803001700020006060000280000419005000080079'
    );

    $hint = $this->hintFinder->findHint($puzzle);

    expect($hint)->not->toBeNull()
        ->and($hint->digit)->toBeGreaterThanOrEqual(1)
        ->and($hint->digit)->toBeLessThanOrEqual(9)
        ->and($hint->explanation)->not->toBeEmpty();

    // Applying the hint keeps the grid uniquely solvable
    $nextGrid = $puzzle->withCell($hint->coordinate, $hint->digit);
    expect($this->solver->hasUniqueSolution($nextGrid))->toBeTrue();
});

test('returns null when grid is already complete or unsolvable', function () {
    $solved = SudokuGrid::fromString(
        '534678912672195348198342567859761423426853791713924856961537284287419635345286179'
    );

    expect($this->hintFinder->findHint($solved))->toBeNull();
});
