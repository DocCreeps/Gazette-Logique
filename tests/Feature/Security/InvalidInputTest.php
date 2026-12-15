<?php

use App\Livewire\Binairo\Solver as BinairoSolver;
use App\Livewire\Sudoku\Game as SudokuGame;
use App\Livewire\Sudoku\Solver as SudokuSolver;
use Livewire\Livewire;

test('sudoku solver answers gracefully to malformed grids', function (string $payload) {
    Livewire::test(SudokuSolver::class)
        ->call('solveAll', $payload)
        ->assertHasNoErrors()
        ->assertSet('status', 'unsolvable')
        ->assertSet('solvedGrid', null)
        ->call('solveStep', $payload, $payload)
        ->assertHasNoErrors()
        ->assertSet('status', 'unsolvable')
        ->call('playInGame', $payload)
        ->assertHasNoErrors()
        ->assertSet('status', 'unsolvable');
})->with([
    'too short' => ['123'],
    'letters' => [str_repeat('x', 81)],
    'oversized' => [str_repeat('0', 100_000)],
    'empty' => [''],
]);

test('binairo solver answers gracefully to malformed grids', function (string $payload) {
    Livewire::test(BinairoSolver::class)
        ->call('solveAll', $payload)
        ->assertHasNoErrors()
        ->assertSet('status', 'unsolvable')
        ->call('solveStep', $payload)
        ->assertHasNoErrors()
        ->assertSet('status', 'unsolvable');
})->with([
    'too short' => ['01'],
    'wrong alphabet' => [str_repeat('2', 36)],
    'oversized' => [str_repeat('0', 100_000)],
]);

test('sudoku game hint request with a malformed grid does not crash', function () {
    Livewire::test(SudokuGame::class)
        ->call('requestHint', 'not-a-grid')
        ->assertHasNoErrors()
        ->assertSet('hintsUsed', 0)
        ->assertSet('hint', null);
});

test('malformed grid in the url falls back to a fresh puzzle', function () {
    Livewire::withQueryParams(['grid' => str_repeat('9', 100_000)])
        ->test(SudokuGame::class)
        ->assertHasNoErrors()
        ->assertNotSet('errorMessage', null)
        ->assertSet('difficulty', 'easy');
});

test('binairo solver samples are all uniquely solvable', function (int $size) {
    $grid = null;

    $component = Livewire::test(BinairoSolver::class)
        ->call('loadSample', $size)
        ->assertDispatched('binairo-solver-sample', function (string $event, array $params) use (&$grid): bool {
            $grid = $params['grid'] ?? null;

            return true;
        });

    expect($grid)->toBeString();

    $component->call('solveAll', $grid)->assertSet('status', 'unique');
})->with([6, 8]);
