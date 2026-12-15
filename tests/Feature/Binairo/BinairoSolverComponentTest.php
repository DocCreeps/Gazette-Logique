<?php

use App\Livewire\Binairo\Solver;
use App\Livewire\Solver\Hub;
use Livewire\Livewire;

test('unified solver hub loads binairo solver when game=binairo', function () {
    $this->get(route('solver', ['game' => 'binairo']))
        ->assertOk()
        ->assertSee('Le Coin Solutions')
        ->assertSeeLivewire(Hub::class)
        ->assertSeeLivewire(Solver::class);
});

test('binairo solver changes grid size cleanly', function () {
    Livewire::test(Solver::class)
        ->assertSet('size', 6)
        ->call('changeSize', 10)
        ->assertSet('size', 10)
        ->assertDispatched('binairo-solver-resized');
});

test('binairo solver solves valid 6x6 puzzle and rejects conflicts', function () {
    $puzzle = '.1.11.1.1.0.00..01110.1..01.100.01.1';
    $expected = '010110101001001101110010101010010101';

    Livewire::test(Solver::class)
        ->call('solveAll', $puzzle)
        ->assertSet('status', 'unique')
        ->assertSet('solvedGrid', $expected)
        ->assertDispatched('binairo-solver-updated');

    $invalid = '000...'.str_repeat('.', 30);

    Livewire::test(Solver::class)
        ->call('solveAll', $invalid)
        ->assertSet('status', 'unsolvable')
        ->assertSet('conflicts', [0, 1, 2]);
});

test('binairo solver applies a single step and can launch puzzle into game mode', function () {
    $puzzle = '.1.11.1.1.0.00..01110.1..01.100.01.1';

    Livewire::test(Solver::class)
        ->call('solveStep', $puzzle)
        ->assertNotSet('stepHint', null)
        ->assertDispatched('binairo-solver-step');

    Livewire::test(Solver::class)
        ->call('playInGame', $puzzle)
        ->assertRedirect(route('binairo.game', ['grid' => $puzzle, 'size' => 6]));
});
