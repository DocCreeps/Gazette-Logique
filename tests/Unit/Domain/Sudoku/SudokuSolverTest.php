<?php

use Domain\Sudoku\Services\SudokuRules;
use Domain\Sudoku\Services\SudokuSolver;
use Domain\Sudoku\ValueObjects\SolveStatus;
use Domain\Sudoku\ValueObjects\SudokuGrid;

beforeEach(function () {
    $this->rules = new SudokuRules;
    $this->solver = new SudokuSolver($this->rules);
});

test('solves a standard sudoku with a unique solution', function () {
    $puzzle = SudokuGrid::fromString(
        '530070000600195000098000060800060003400803001700020006060000280000419005000080079'
    );

    $result = $this->solver->solve($puzzle);

    expect($result->status)->toBe(SolveStatus::Unique)
        ->and($result->solutionsFound)->toBe(1)
        ->and($result->solution)->not->toBeNull()
        ->and($result->solution->toString())->toBe(
            '534678912672195348198342567859761423426853791713924856961537284287419635345286179'
        )
        ->and($this->rules->isSolved($result->solution))->toBeTrue();
});

test('solves a very hard sudoku quickly', function () {
    // Classic hard puzzle (AI Escargot)
    $hard = SudokuGrid::fromString(
        '100007090030020008009600500005300900010080002600004000300000010040000007007000300'
    );

    $result = $this->solver->solve($hard);

    expect($result->status)->toBe(SolveStatus::Unique)
        ->and($this->rules->isSolved($result->solution))->toBeTrue();
});

test('detects unsolvable grid when initial constraints conflict', function () {
    $conflicting = SudokuGrid::fromString(
        '550070000600195000098000060800060003400803001700020006060000280000419005000080079'
    );

    $result = $this->solver->solve($conflicting);

    expect($result->status)->toBe(SolveStatus::Unsolvable)
        ->and($result->solutionsFound)->toBe(0)
        ->and($result->solution)->toBeNull();
});

test('detects unsolvable grid with no direct conflicts but dead end', function () {
    // Valid locally, but row 0 needs 9 and col 8 already has 9 in every remaining spot
    $impossible = SudokuGrid::fromString(
        '123456780000000009000000000000000000000000000000000000000000000000000000000000000'
    );

    $result = $this->solver->solve($impossible);

    expect($result->status)->toBe(SolveStatus::Unsolvable)
        ->and($result->solution)->toBeNull();
});

test('detects multiple solutions when puzzle is under-constrained', function () {
    $almostEmpty = SudokuGrid::empty();

    $result = $this->solver->solve($almostEmpty);

    expect($result->status)->toBe(SolveStatus::Multiple)
        ->and($result->solutionsFound)->toBe(2)
        ->and($result->solution)->not->toBeNull()
        ->and($this->rules->isSolved($result->solution))->toBeTrue();
});
