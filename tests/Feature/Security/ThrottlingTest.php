<?php

use App\Livewire\Sudoku\Game as SudokuGame;
use App\Livewire\Sudoku\Solver as SudokuSolver;
use Livewire\Livewire;

test('sudoku solver refuses to be flooded', function () {
    $grid = '530070000600195000098000060800060003400803001700020006060000280000419005000080079';
    $component = Livewire::test(SudokuSolver::class);

    for ($i = 0; $i < 60; $i++) {
        $component->call('solveAll', $grid)->assertSet('status', 'unique');
    }

    $component->call('solveAll', $grid)
        ->assertSet('status', 'unsolvable')
        ->assertSet('solvedGrid', null)
        ->assertDispatched('sudoku-solver-updated', statusMessage: 'Trop de requêtes : patientez quelques instants avant de réessayer.');
});

test('sudoku game throttles new puzzle generation', function () {
    $component = Livewire::test(SudokuGame::class);

    for ($i = 0; $i < 20; $i++) {
        $component->call('startNewGame', 'easy')->assertSet('errorMessage', null);
    }

    $component->call('startNewGame', 'easy')->assertNotSet('errorMessage', null);
});

test('the solver has a ceiling shared by every visitor', function () {
    config(['gazette.limits.solve_per_hour' => 3]);
    $grid = '530070000600195000098000060800060003400803001700020006060000280000419005000080079';

    foreach (range(1, 3) as $_) {
        Livewire::test(SudokuSolver::class)->call('solveAll', $grid)->assertSet('status', 'unique');
    }

    Livewire::test(SudokuSolver::class)->call('solveAll', $grid)
        ->assertSet('status', 'unsolvable')
        ->assertDispatched('sudoku-solver-updated', statusMessage: 'Trop de requêtes : patientez quelques instants avant de réessayer.');
});
