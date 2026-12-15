<?php

use Application\Binairo\UseCases\GetBinairoHint;
use Application\Binairo\UseCases\SolveBinairoPuzzle;
use Application\Sudoku\UseCases\GetSudokuHint;
use Application\Sudoku\UseCases\SolveSudokuPuzzle;
use Domain\Binairo\Services\BinairoHintFinder;
use Domain\Binairo\Services\BinairoRules;
use Domain\Binairo\Services\BinairoSolver;
use Domain\Binairo\ValueObjects\BinairoSize;
use Domain\Sudoku\Services\HumanHintFinder;
use Domain\Sudoku\Services\SudokuRules;
use Domain\Sudoku\Services\SudokuSolver;

test('sudoku use cases report malformed grids instead of throwing', function () {
    $rules = new SudokuRules;
    $solver = new SudokuSolver($rules);

    $result = (new SolveSudokuPuzzle($rules, $solver))->execute('abc');

    expect($result->status)->toBe('unsolvable')
        ->and($result->solution)->toBeNull()
        ->and($result->conflicts)->toBe([])
        ->and((new GetSudokuHint(new HumanHintFinder($rules, $solver)))->execute('abc'))->toBeNull();
});

test('binairo use cases report malformed grids instead of throwing', function () {
    $rules = new BinairoRules;
    $solver = new BinairoSolver($rules);

    $result = (new SolveBinairoPuzzle($rules, $solver))->execute('abc', BinairoSize::Six);

    expect($result->status)->toBe('unsolvable')
        ->and($result->solution)->toBeNull()
        ->and((new GetBinairoHint(new BinairoHintFinder($rules, $solver)))->execute('abc', BinairoSize::Six))->toBeNull();
});
