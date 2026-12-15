<?php

use Application\Sudoku\UseCases\GetSudokuHint;
use Domain\Sudoku\Services\HumanHintFinder;
use Domain\Sudoku\Services\SudokuRules;
use Domain\Sudoku\Services\SudokuSolver;

test('returns a structured hint DTO for a solvable board', function () {
    $rules = new SudokuRules;
    $solver = new SudokuSolver($rules);
    $useCase = new GetSudokuHint(new HumanHintFinder($rules, $solver));

    $hint = $useCase->execute('534678910672195348198342567859761423426853791713924856961537284287419635345286179');

    expect($hint)->not->toBeNull()
        ->and($hint->row)->toBe(0)
        ->and($hint->col)->toBe(8)
        ->and($hint->index)->toBe(8)
        ->and($hint->digit)->toBe(2)
        ->and($hint->techniqueLabel)->toBe('Singleton nu')
        ->and($hint->explanation)->not->toBeEmpty();
});
