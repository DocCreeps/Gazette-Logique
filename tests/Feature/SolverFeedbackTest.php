<?php

use App\Livewire\Binairo\Solver as BinairoComponent;
use App\Livewire\Sudoku\Solver as SudokuComponent;
use Domain\Binairo\Services\BinairoSolver;
use Domain\Sudoku\Services\SudokuSolver;
use Livewire\Livewire;

test('a step beyond the search budget reports the limit to the board', function (string $component, string $event, string $grid) {
    app()->instance(SudokuSolver::class, new SudokuSolver(maxNodes: 1));
    app()->instance(BinairoSolver::class, new BinairoSolver(maxNodes: 1));

    Livewire::test($component)->call('solveStep', $grid)
        ->assertSet('status', 'too_complex')
        ->assertSet('stepHint', null)
        ->assertDispatched($event, status: 'too_complex', solvedGrid: null);
})->with([
    [SudokuComponent::class, 'sudoku-solver-updated', str_repeat('0', 81)],
    [BinairoComponent::class, 'binairo-solver-updated', str_repeat('.', 36)],
]);

test('a step on an already solved board updates the browser', function (string $component, string $event, string $grid) {
    Livewire::test($component)->call('solveStep', $grid)
        ->assertSet('status', 'unique')
        ->assertDispatched($event, status: 'unique', statusMessage: 'La grille est déjà entièrement résolue !');
})->with([
    [SudokuComponent::class, 'sudoku-solver-updated', '534678912672195348198342567859761423426853791713924856961537284287419635345286179'],
    [BinairoComponent::class, 'binairo-solver-updated', '010110101001001101110010101010010101'],
]);

test('unknown solver links still open a playable solver', function () {
    $this->get(route('solver', ['game' => 'unknown']))->assertOk()->assertSeeLivewire(SudokuComponent::class);
});
