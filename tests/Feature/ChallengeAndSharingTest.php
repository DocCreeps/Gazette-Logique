<?php

use App\Livewire\Binairo\Game as BinairoGame;
use App\Livewire\Sudoku\Game as SudokuGame;
use Application\Shared\DailyPuzzleStore;
use Livewire\Livewire;

const CHALLENGE_GRID = '530070000600195000098000060800060003400803001700020006060000280000419005000080079';

test('a challenge shared from a custom puzzle retains its target score', function () {
    Livewire::withQueryParams(['grid' => CHALLENGE_GRID, 'defi' => '42-0-1-custom'])
        ->test(SudokuGame::class)
        ->assertSet('challenge.seconds', 42)
        ->assertSet('challenge.difficultyLabel', 'Personnalisée');
});

test('a shared sudoku link reopens the same grid and shows the score to beat', function () {
    $this->get(route('sudoku.game', ['grid' => CHALLENGE_GRID, 'defi' => '523-1-0-hard']))
        ->assertOk()
        ->assertSee('Défi partagé')
        ->assertSee('data-challenge-leaderboard', false)
        ->assertSee('Difficile');

    Livewire::withQueryParams(['grid' => CHALLENGE_GRID, 'defi' => '523-1-0-hard'])
        ->test(SudokuGame::class)
        ->assertSet('puzzle', CHALLENGE_GRID)
        ->assertSet('challenge.seconds', 523)
        ->assertSet('difficulty', 'custom');
});

test('a challenge without a valid grid is ignored', function () {
    $this->get(route('sudoku.game', ['grid' => 'not-a-grid', 'defi' => '523-1-0-hard']))
        ->assertOk()
        ->assertDontSee('data-challenge-leaderboard', false);

    $this->get(route('sudoku.game', ['defi' => '523-1-0-hard']))->assertOk()->assertDontSee('data-challenge-leaderboard', false);
    $this->get(route('sudoku.game', ['grid' => CHALLENGE_GRID, 'defi' => '<script>alert(1)</script>']))->assertOk()->assertDontSee('data-challenge-leaderboard', false);
});

test('starting a new game drops the challenge', function () {
    Livewire::withQueryParams(['grid' => CHALLENGE_GRID, 'defi' => '523-1-0-hard'])
        ->test(SudokuGame::class)
        ->call('startNewGame', 'easy')
        ->assertSet('challenge', null)
        ->assertSet('defi', '')
        ->assertSet('grid', '');
});

test('a shared binairo link keeps its size and score to beat', function () {
    $grid = '.1.11.1.1.0.00..01110.1..01.100.01.1';

    Livewire::withQueryParams(['size' => 6, 'grid' => $grid, 'defi' => '90-0-1-easy'])
        ->test(BinairoGame::class)
        ->assertSet('puzzle', $grid)
        ->assertSet('challenge.hints', 1)
        ->assertSee('Défi partagé')
        ->assertSee('data-challenge-leaderboard', false);
});

test('the daily sudoku component holds no solution', function () {
    // free play still hands the solution to the client (optional "check against solution" helper)
    expect(Livewire::test(SudokuGame::class)->get('solution'))->toHaveLength(81);

    $html = $this->get(route('sudoku.daily'))->getContent();
    $solution = app(DailyPuzzleStore::class)->sudoku()['solution'];

    expect($html)->not->toContain($solution)
        ->and($html)->toContain('Sudoku du jour');

    $binairo = app(DailyPuzzleStore::class)->binairo()['solution'];
    expect($this->get(route('binairo.daily'))->getContent())->not->toContain($binairo);
});

test('custom grids are analysed at a limited rate', function () {
    for ($i = 0; $i < 15; $i++) {
        Livewire::withQueryParams(['grid' => CHALLENGE_GRID])->test(SudokuGame::class)->assertSet('errorMessage', null);
    }

    Livewire::withQueryParams(['grid' => CHALLENGE_GRID])->test(SudokuGame::class)
        ->assertSet('errorMessage', 'Trop de grilles personnalisées analysées : patientez quelques instants.');
});

test('opening the game page is rate limited per ip', function () {
    for ($i = 0; $i < 120; $i++) {
        $this->get(route('sudoku.daily'))->assertOk();
    }

    $this->get(route('sudoku.daily'))->assertStatus(429);
})->group('slow');
