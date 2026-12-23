<?php

use App\Livewire\Binairo\Game as BinairoGame;
use App\Livewire\Sudoku\Game as SudokuGame;
use Application\Shared\Clock;
use Application\Shared\DailyPuzzleStore;
use Application\Versus\VersusRematchService;
use Application\Versus\VersusRoomGameplayService;
use Application\Versus\VersusRoomService;
use Domain\Binairo\Services\BinairoGenerator;
use Domain\Shared\ValueObjects\Difficulty;
use Domain\Shared\ValueObjects\GameMode;
use Domain\Sudoku\Services\SudokuPuzzleLibrary;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

/** A clock frozen on the given day, to build services without the container. */
function fixedClock(string $today): Clock
{
    return new class($today) implements Clock
    {
        public function __construct(private readonly string $today) {}

        public function now(): int
        {
            return 0;
        }

        public function today(): string
        {
            return $this->today;
        }
    };
}

const GRID_48213 = '900050001000900340080040700400002000001400060090070020006300007020000036005006400';

// ---------------------------------------------------------------- sudoku

test('a sudoku grid has an address: the same number always opens the same grid', function () {
    $first = Livewire::test(SudokuGame::class, ['ref' => 'hard-48213']);
    $second = Livewire::test(SudokuGame::class, ['ref' => 'hard-48213']);

    $first->assertSet('puzzle', GRID_48213)
        ->assertSet('number', 48213)
        ->assertSet('reference', 'hard-48213')
        ->assertSet('difficulty', 'hard');
    expect($second->get('puzzle'))->toBe(GRID_48213);

    $this->get(route('sudoku.grid', 'hard-48213'))
        ->assertOk()
        ->assertSeeText('Numéro de grille')
        ->assertSee('"number":48213');
});

test('a malformed or out-of-range reference is a 404', function (string $ref) {
    $this->get('/sudoku/grille/'.$ref)->assertNotFound();
})->with(['nope', 'hard', 'hard-0', 'hard-007', 'hard-1000000000', 'EASY-5', 'insane-5', 'hard-5-6']);

test('the address of a numbered grid carries the score to beat', function () {
    Livewire::withQueryParams(['defi' => '523-1-0-hard'])
        ->test(SudokuGame::class, ['ref' => 'hard-48213'])
        ->assertSet('challenge.seconds', 523)
        ->assertSet('challenge.difficultyLabel', 'Difficile');

    $this->get(route('sudoku.grid', ['ref' => 'hard-48213', 'defi' => '523-1-0-hard']))
        ->assertOk()->assertSee('Défi partagé')->assertSee('data-challenge-leaderboard', false);
});

test('the default page and new games get a number, and tell the browser the address to show', function () {
    $component = Livewire::test(SudokuGame::class);
    expect($component->get('number'))->toBeInt()->and($component->get('reference'))->toMatch('/^easy-\d+$/');

    $component->call('startNewGame', 'expert');
    $reference = $component->get('reference');
    expect($reference)->toMatch('/^expert-\d+$/');

    $component->assertDispatched('sudoku-game-loaded',
        number: $component->get('number'),
        refUrl: route('sudoku.grid', $reference),
    );

    // the reference really reproduces what is on screen
    expect(Livewire::test(SudokuGame::class, ['ref' => $reference])->get('puzzle'))->toBe($component->get('puzzle'));
});

test('custom grids have no number', function () {
    Livewire::withQueryParams(['grid' => '530070000600195000098000060800060003400803001700020006060000280000419005000080079'])
        ->test(SudokuGame::class)
        ->assertSet('number', null)
        ->assertSet('reference', null);
});

test('sudoku numbers are generated without persistent storage', function () {
    Livewire::test(SudokuGame::class, ['ref' => 'medium-31337'])->assertSet('number', 31337);
    Livewire::test(SudokuGame::class)->call('startNewGame', 'hard')->assertSet('difficulty', 'hard');
});

// ---------------------------------------------------------------- binairo

test('a binairo seed generates the same grid without persistent storage', function () {
    $first = Livewire::test(BinairoGame::class, ['ref' => '6-easy-123']);

    $first->assertSet('puzzle', '0..1....1.10.10..00..00.10.1....0..1')
        ->assertSet('size', 6)
        ->assertSet('number', 123)
        ->assertSet('reference', '6-easy-123');
    $again = Livewire::test(BinairoGame::class, ['ref' => '6-easy-123']);
    $again->assertSet('puzzle', '0..1....1.10.10..00..00.10.1....0..1');
    $this->get(route('binairo.grid', '6-easy-123'))->assertOk()->assertSee('Seed de grille');
});

test('malformed binairo references are a 404', function (string $ref) {
    $this->get('/binairo/grille/'.$ref)->assertNotFound();
})->with(['easy-5', '7-easy-5', '6-easy', '6-easy-0', '6-nope-3']);

test('generating numbered binairo grids is limited per visitor', function () {
    foreach (range(1, 5) as $n) {
        Livewire::test(BinairoGame::class, ['ref' => "6-easy-$n"])->assertSet('number', $n)->assertSet('errorMessage', null);
    }

    $sixth = Livewire::test(BinairoGame::class, ['ref' => '6-easy-6']);

    expect($sixth->get('errorMessage'))->toContain('Trop de nouvelles grilles')
        ->and($sixth->get('number'))->toBeNull();

})->group('slow');

// ---------------------------------------------------------------- daily

test('the daily grid depends only on the date', function () {
    $store = app(DailyPuzzleStore::class);

    $a = $store->sudoku('2026-12-06');
    $b = (new DailyPuzzleStore(new SudokuPuzzleLibrary, new BinairoGenerator, fixedClock('2026-12-06')))->sudoku('2026-12-06');

    expect($b['puzzle'])->toBe($a['puzzle'])
        ->and($b['difficulty'])->toBe($a['difficulty'])
        ->and($store->sudoku('2026-12-07')['puzzle'])->not->toBe($a['puzzle'])
        ->and($a['number'])->toBe($store->numberFor(GameMode::Sudoku, '2026-12-06'))
        ->and($a['date'])->toBe('2026-12-06');
});

test('the daily binairo is generated deterministically from its seed', function () {
    $store = app(DailyPuzzleStore::class);

    $first = $store->binairo('2026-12-06');
    $second = $store->binairo('2026-12-06');

    expect($second['puzzle'])->toBe($first['puzzle'])
        ->and($first['size'])->toBe(6)
        ->and($first['number'])->toBe($store->numberFor(GameMode::Binairo, '2026-12-06'));
});

test('the daily page follows the calendar day', function () {
    Carbon::setTestNow('2026-12-06 10:00:00');
    $monday = $this->get(route('sudoku.daily'))->assertOk()->getContent();
    Carbon::setTestNow('2026-12-07 10:00:00');
    $tuesday = $this->get(route('sudoku.daily'))->assertOk()->getContent();
    Carbon::setTestNow();

    $a = app(DailyPuzzleStore::class)->sudoku('2026-12-06')['puzzle'];
    $b = app(DailyPuzzleStore::class)->sudoku('2026-12-07')['puzzle'];

    expect($monday)->toContain($a)->not->toContain($b)
        ->and($tuesday)->toContain($b)->not->toContain($a);
});

test('the daily grid has no shareable address or number on screen', function () {
    $component = Livewire::test(SudokuGame::class);
    expect($component->get('reference'))->not->toBeNull(); // sanity: free play has one

    $html = $this->get(route('sudoku.daily'))->getContent();
    expect($html)->not->toContain('sudoku\/grille\/');
});

// ---------------------------------------------------------------- versus

test('versus rooms use numbered grids and only reveal the address once the round is over', function () {
    $service = app(VersusRoomService::class);
    $created = $service->create(['nickname' => 'Alice', 'game_mode' => 'sudoku', 'difficulty' => 'medium', 'max_players' => 2, 'visibility' => 'private', 'allow_hints' => false, 'hint_delay_seconds' => 60]);
    $code = $created['room']->code;
    $guest = $service->join($code, 'Bob');

    $room = $service->find($code);
    $number = $room->puzzle->number;
    expect($number)->toBeInt()
        ->and($room->puzzle->grid)->toBe(app(SudokuPuzzleLibrary::class)->forNumber(Difficulty::Medium, $number)->puzzle->toString());

    $service->start($code, array_key_first($room->players()));
    $running = $service->state($service->find($code));
    expect($running['reference'])->toBeNull()
        ->and(json_encode($running))->not->toContain((string) $number);

    foreach ([$created['token'], $guest['token']] as $token) {
        app(VersusRoomGameplayService::class)->progress($code, $service->playerForToken($service->find($code), $token)->id, $room->puzzle->solution);
    }

    expect($service->state($service->find($code))['reference'])->toBe("medium-$number");
});

test('the room page never contains the grid address before the end of the round', function () {
    $service = app(VersusRoomService::class);
    $created = $service->create(['nickname' => 'Alice', 'game_mode' => 'sudoku', 'difficulty' => 'easy', 'max_players' => 2, 'visibility' => 'private', 'allow_hints' => false, 'hint_delay_seconds' => 60]);
    $code = $created['room']->code;
    $number = $service->find($code)->puzzle->number;

    $html = $this->withCredentials()->withCookie('versus_player_'.$code, $created['token'])->get(route('versus.room', $code))->assertOk()->getContent();

    expect($html)->not->toContain("easy-$number");
});

test('a versus rematch deals a different numbered grid', function () {
    $service = app(VersusRoomService::class);
    $created = $service->create(['nickname' => 'Alice', 'game_mode' => 'sudoku', 'difficulty' => 'easy', 'max_players' => 2, 'visibility' => 'private', 'allow_hints' => false, 'hint_delay_seconds' => 60]);
    $code = $created['room']->code;
    $guest = $service->join($code, 'Bob');
    $service->start($code, array_key_first($service->find($code)->players()));
    $solution = $service->find($code)->puzzle->solution;
    foreach ([$created['token'], $guest['token']] as $token) {
        app(VersusRoomGameplayService::class)->progress($code, $service->playerForToken($service->find($code), $token)->id, $solution);
    }
    $hostId = $service->playerForToken($service->find($code), $created['token'])->id;

    app(VersusRematchService::class)->rematch($code, $hostId);
    $next = app(VersusRematchService::class)->joinRematch($code, $hostId)['room'];

    expect($next->puzzle->number)->toBeInt()->not->toBe($service->find($code)->puzzle->number)
        ->and($next->puzzle->grid)->not->toBe($service->find($code)->puzzle->grid);
});

test('binairo versus rooms get a numbered grid too', function () {
    $service = app(VersusRoomService::class);
    $room = $service->create(['nickname' => 'Alice', 'game_mode' => 'binairo', 'binairo_size' => 6, 'difficulty' => 'easy', 'max_players' => 2, 'visibility' => 'private', 'allow_hints' => false, 'hint_delay_seconds' => 60])['room'];

    expect($room->puzzle->number)->toBeGreaterThanOrEqual(100_000_000)
        ->and($room->puzzle->number)->toBeLessThanOrEqual(999_999_999);
})->group('slow');
