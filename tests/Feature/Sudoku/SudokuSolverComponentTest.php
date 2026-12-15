<?php

use App\Livewire\Solver\Hub;
use App\Livewire\Sudoku\Solver;
use Livewire\Livewire;

test('unified solver hub page renders cleanly with sudoku solver', function () {
    $this->get(route('solver'))
        ->assertOk()
        ->assertSee('Le Coin Solutions')
        ->assertSeeLivewire(Hub::class)
        ->assertSeeLivewire(Solver::class);
});

test('solver hub can switch between puzzle solvers', function () {
    Livewire::test(Hub::class)
        ->assertSet('game', 'sudoku')
        ->call('selectGame', 'binairo')
        ->assertSet('game', 'binairo')
        ->assertSeeLivewire(App\Livewire\Binairo\Solver::class);
});

test('legacy sudoku solver route redirects to unified solver hub', function () {
    $this->get('/sudoku/solveur')
        ->assertRedirect('/solveur');
});

test('sudoku solver solves a valid grid and distinguishes given vs solved cells', function () {
    $puzzle = '530070000600195000098000060800060003400803001700020006060000280000419005000080079';
    $expectedSolution = '534678912672195348198342567859761423426853791713924856961537284287419635345286179';

    Livewire::test(Solver::class)
        ->call('solveAll', $puzzle)
        ->assertSet('status', 'unique')
        ->assertSet('solvedGrid', $expectedSolution)
        ->assertDispatched('sudoku-solver-updated');
});

test('sudoku solver detects conflicting grid and refuses to solve', function () {
    $invalid = '550070000600195000098000060800060003400803001700020006060000280000419005000080079';

    Livewire::test(Solver::class)
        ->call('solveAll', $invalid)
        ->assertSet('status', 'unsolvable')
        ->assertSet('conflicts', [0, 1]);
});

test('sudoku solver can apply a single logical step', function () {
    $almostDone = '534678910672195348198342567859761423426853791713924856961537284287419635345286179';

    Livewire::test(Solver::class)
        ->call('solveStep', $almostDone)
        ->assertSet('stepHint.index', 8)
        ->assertSet('stepHint.digit', 2)
        ->assertDispatched('sudoku-solver-step');
});

test('sudoku solver can launch a valid custom puzzle into game mode', function () {
    $puzzle = '530070000600195000098000060800060003400803001700020006060000280000419005000080079';

    Livewire::test(Solver::class)
        ->call('playInGame', $puzzle)
        ->assertRedirect(route('sudoku.game', ['grid' => $puzzle]));
});
