<?php

use App\Livewire\Sudoku\Game;
use Livewire\Livewire;

test('sudoku game page renders cleanly with newspaper layout', function () {
    $this->get(route('sudoku.game'))
        ->assertOk()
        ->assertSee('Sudoku')
        ->assertSee('Aides & options')
        ->assertSee('Vider les notes')
        ->assertDontSee('Remplir les candidats')
        ->assertSeeLivewire(Game::class);
});

test('sudoku game component switches difficulty and starts a new puzzle', function () {
    Livewire::test(Game::class)
        ->assertSet('difficulty', 'easy')
        ->assertSet('maxHints', 2)
        ->assertSet('hintsUsed', 0)
        ->call('startNewGame', 'hard')
        ->assertSet('difficulty', 'hard')
        ->assertSet('difficultyLabel', 'Difficile')
        ->assertSet('maxHints', 4)
        ->assertDispatched('sudoku-game-loaded');
});

test('sudoku game withholds the first hint until it is earned', function () {
    $puzzle = '534678910672195348198342567859761423426853791713924856961537284287419635345286179';

    $component = Livewire::test(Game::class, ['grid' => $puzzle])
        ->assertSet('difficulty', 'custom')
        ->assertSet('hintsUsed', 0)
        ->assertSet('maxHints', 3)
        ->call('requestHint', $puzzle)
        ->assertSet('hintsUsed', 0)
        ->assertSet('hint', null)
        ->assertNotSet('errorMessage', null);

    $this->travel(61)->seconds();

    $component->call('requestHint', $puzzle)
        ->assertSet('hint.index', 8)
        ->assertSet('hint.digit', 2)
        ->assertSet('hintsUsed', 1)
        ->assertDispatched('sudoku-hint-received');

    // Immediate second hint without placing digits or waiting must be refused
    $component->call('requestHint', $puzzle)
        ->assertSet('hintsUsed', 1)
        ->assertSet('hint', null)
        ->assertNotSet('errorMessage', null);
});

test('sudoku game unlocks next hint after recharge interval or digit placements', function () {
    $puzzle = '530070000600195000098000060800060003400803001700020006060000280000419005000080079';

    $component = Livewire::test(Game::class, ['grid' => $puzzle])
        ->call('requestHint', $puzzle)
        ->assertSet('hintsUsed', 0)
        ->assertSet('hint', null);

    // The first hint is earned after one minute; no free hint exists at the start.
    $this->travel(61)->seconds();

    $component->call('requestHint', $puzzle)
        ->assertSet('hintsUsed', 1)
        ->assertNotSet('hint', null);

    // The following hint is not available immediately.
    $component->call('requestHint', $puzzle)
        ->assertSet('hintsUsed', 1)
        ->assertSet('hint', null);

    // Each further minute unlocks one more hint.
    $this->travel(61)->seconds();

    $component->call('requestHint', $puzzle)
        ->assertSet('hintsUsed', 2)
        ->assertNotSet('hint', null);

    // Advance again to recharge 3rd hint
    $this->travel(61)->seconds();

    $component->call('requestHint', $puzzle)
        ->assertSet('hintsUsed', 3);

    // Beyond maxHints (3), even with more time elapsed, no more hints are allowed
    $this->travel(120)->seconds();

    $component->call('requestHint', $puzzle)
        ->assertSet('hintsUsed', 3)
        ->assertSet('hint', null);
});

test('placing enough valid digits unlocks a recharged hint without waiting', function () {
    $puzzle = '530070000600195000098000060800060003400803001700020006060000280000419005000080079';
    // Same puzzle with 6 digits placed in row 0 & row 1 (matching solution 534678912 672195348...)
    $withSixPlacements = '534678912600195000098000060800060003400803001700020006060000280000419005000080079';

    $component = Livewire::test(Game::class, ['grid' => $puzzle])
        ->call('requestHint', $puzzle)
        ->assertSet('hintsUsed', 0)
        ->assertSet('hint', null);

    $component->call('requestHint', $withSixPlacements)
        ->assertSet('hintsUsed', 1)
        ->assertNotSet('hint', null);
});
