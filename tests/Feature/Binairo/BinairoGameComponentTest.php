<?php

use App\Livewire\Binairo\Game;
use Livewire\Livewire;

test('binairo game page renders cleanly with size and difficulty selectors', function () {
    $this->get(route('binairo.game'))
        ->assertOk()
        ->assertSee('Binairo')
        ->assertSee('6×6')
        ->assertSee('8×8')
        ->assertSee('10×10')
        ->assertSee('12×12')
        ->assertSeeLivewire(Game::class);
});

test('binairo game switches grid size and difficulty', function () {
    Livewire::test(Game::class)
        ->assertSet('size', 6)
        ->assertSet('difficulty', 'easy')
        ->call('startNewGame', 10, 'hard')
        ->assertSet('size', 10)
        ->assertSet('sizeLabel', '10×10')
        ->assertSet('difficulty', 'hard')
        ->assertSet('difficultyLabel', 'Difficile')
        ->assertDispatched('binairo-game-loaded');
});

test('binairo game unlocks hints progressively instead of granting one immediately', function () {
    $puzzle = '.1.11.1.1.0.00..01110.1..01.100.01.1';

    $component = Livewire::test(Game::class, ['grid' => $puzzle, 'size' => 6])
        ->assertSet('difficulty', 'custom')
        ->assertSet('hintsUsed', 0)
        ->call('requestHint', $puzzle)
        ->assertSet('hintsUsed', 0)
        ->assertSet('hint', null);

    // The first hint unlocks after one minute.
    $this->travel(61)->seconds();

    $component->call('requestHint', $puzzle)
        ->assertSet('hintsUsed', 1)
        ->assertNotSet('hint', null);

    // A second hint still needs its own recharge.
    $component->call('requestHint', $puzzle)
        ->assertSet('hintsUsed', 1)
        ->assertSet('hint', null);
});
