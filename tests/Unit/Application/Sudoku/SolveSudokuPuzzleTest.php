<?php

use Application\Sudoku\UseCases\SolveSudokuPuzzle;
use Domain\Sudoku\Services\SudokuRules;
use Domain\Sudoku\Services\SudokuSolver;

test('solves valid puzzle and returns unique status DTO', function () {
    $rules = new SudokuRules;
    $useCase = new SolveSudokuPuzzle($rules, new SudokuSolver($rules));

    $result = $useCase->execute('530070000600195000098000060800060003400803001700020006060000280000419005000080079');

    expect($result->status)->toBe('unique')
        ->and($result->solution)->toBe('534678912672195348198342567859761423426853791713924856961537284287419635345286179')
        ->and($result->conflicts)->toBe([]);
});

test('returns conflicts and unsolvable status when puzzle has duplicate digits', function () {
    $rules = new SudokuRules;
    $useCase = new SolveSudokuPuzzle($rules, new SudokuSolver($rules));

    $result = $useCase->execute('550070000600195000098000060800060003400803001700020006060000280000419005000080079');

    expect($result->status)->toBe('unsolvable')
        ->and($result->solution)->toBeNull()
        ->and($result->conflicts)->toBe([0, 1]);
});
