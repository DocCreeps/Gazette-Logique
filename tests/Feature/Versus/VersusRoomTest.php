<?php

use App\Events\VersusRoomUpdated;
use Application\Versus\VersusRoomGameplayService;
use Application\Versus\VersusRoomService;
use Domain\Versus\Repositories\VersusRoomRepository;
use Domain\Versus\ResumeCode;
use Illuminate\Support\Facades\Event;

function versusService(): VersusRoomService
{
    return app(VersusRoomService::class);
}

/** The persisted shape of a room (plain array), handy for assertions. */
function rawRoom(string $code): array
{
    return app(VersusRoomRepository::class)->find($code)->toArray();
}

/** @return array{0: string, 1: string} room code and host token */
function makeRoom(array $overrides = []): array
{
    $created = versusService()->create(array_merge([
        'nickname' => 'Alice', 'game_mode' => 'sudoku', 'difficulty' => 'easy', 'max_players' => 3,
        'visibility' => 'public', 'allow_hints' => true, 'hint_delay_seconds' => 0, 'helpers' => [],
    ], $overrides));

    return [$created['room']->code, $created['token']];
}

function joinRoom(string $code, string $nickname = 'Bob'): string
{
    return versusService()->join($code, $nickname)['token'];
}

function playerIdFor(string $code, string $token): string
{
    return versusService()->playerForToken(versusService()->find($code), $token)->id;
}

function asStranger($test, string $code)
{
    // the test client keeps cookies between requests: blank the room cookie to act as someone else
    return $test->withCredentials()->withCookie('versus_player_'.$code, '');
}

function asPlayer($test, string $code, string $token)
{
    return $test->withCredentials()->withCookie('versus_player_'.$code, $token);
}

/** A room already started with two players. @return array{0: string, 1: string, 2: string} */
function startedRoom(array $overrides = []): array
{
    [$code, $host] = makeRoom($overrides);
    $guest = joinRoom($code);
    versusService()->start($code, playerIdFor($code, $host));

    return [$code, $host, $guest];
}

/** The player's grid with one extra digit placed on an empty cell, deliberately duplicating a digit of its row. */
function gridWithConflict(string $code): string
{
    $room = rawRoom($code);
    $puzzle = $room['puzzle'];

    for ($row = 0; $row < 9; $row++) {
        $rowDigits = array_filter(str_split(substr($puzzle, $row * 9, 9)), fn ($d) => $d !== '0');
        $empty = null;
        foreach (range($row * 9, $row * 9 + 8) as $index) {
            if ($puzzle[$index] === '0') {
                $empty = $index;
                break;
            }
        }
        if ($empty !== null && $rowDigits !== []) {
            $puzzle[$empty] = reset($rowDigits);

            return $puzzle;
        }
    }

    throw new RuntimeException('No suitable cell found.');
}

// ---------------------------------------------------------------- creation & access

test('creating a room redirects to it, sets the player cookie and keeps the solution private', function () {
    $response = $this->post(route('versus.create'), [
        'nickname' => 'Alice', 'game_mode' => 'sudoku', 'difficulty' => 'easy', 'max_players' => 4,
        'visibility' => 'private', 'hint_delay_seconds' => 60,
    ]);

    $response->assertRedirect();
    $code = basename($response->headers->get('Location'));
    $response->assertCookie('versus_player_'.$code);

    $solution = rawRoom($code)['solution'];
    asPlayer($this, $code, $response->getCookie('versus_player_'.$code)->getValue())
        ->get(route('versus.room', $code))
        ->assertOk()
        ->assertDontSee($solution);
});

test('room creation is validated', function (array $bad, string $errorField) {
    $this->post(route('versus.create'), array_merge([
        'nickname' => 'Alice', 'game_mode' => 'sudoku', 'difficulty' => 'easy', 'max_players' => 4,
        'visibility' => 'private', 'hint_delay_seconds' => 60,
    ], $bad))->assertSessionHasErrors($errorField);
})->with([
    'one player room' => [['max_players' => 1], 'max_players'],
    'unknown difficulty' => [['difficulty' => 'godlike'], 'difficulty'],
    'bad visibility' => [['visibility' => 'friends'], 'visibility'],
    'short nickname' => [['nickname' => 'A'], 'nickname'],
    'binairo needs a size' => [['game_mode' => 'binairo'], 'binairo_size'],
]);

test('creating rooms is rate limited per ip', function () {
    $payload = ['nickname' => 'Alice', 'game_mode' => 'sudoku', 'difficulty' => 'easy', 'max_players' => 2, 'visibility' => 'private', 'hint_delay_seconds' => 60];
    for ($i = 0; $i < 10; $i++) {
        $this->post(route('versus.create'), $payload)->assertRedirect();
    }

    $this->post(route('versus.create'), $payload)->assertStatus(429);
})->group('slow');

test('a stranger sees the join page, never the grid state of the room', function () {
    [$code] = makeRoom();

    $this->get(route('versus.room', $code))
        ->assertOk()
        ->assertSee('Choisissez votre pseudo')
        ->assertDontSee(rawRoom($code)['solution']);
});

test('unknown rooms return 404', function () {
    $this->get(route('versus.room', 'ZZZZZZZZZZZZ'))->assertNotFound();
});

test('joining adds the player and sets a cookie; a started or full room refuses', function () {
    [$code, $host] = makeRoom(['max_players' => 2]);

    $response = $this->post(route('versus.join', $code), ['nickname' => 'Bob']);
    $response->assertRedirect(route('versus.room', $code))->assertCookie('versus_player_'.$code);
    expect(rawRoom($code)['players'])->toHaveCount(2);

    $this->post(route('versus.join', $code), ['nickname' => 'Carol'])->assertStatus(409);

    versusService()->start($code, playerIdFor($code, $host));
    $this->post(route('versus.join', $code), ['nickname' => 'Dave'])->assertSessionHasErrors('nickname');
});

// ---------------------------------------------------------------- ready / start

test('only the host can start, and only with two players', function () {
    [$code, $host] = makeRoom();

    asPlayer($this, $code, $host)->postJson(route('versus.start', $code))->assertStatus(409);

    $guest = joinRoom($code);
    asPlayer($this, $code, $guest)->postJson(route('versus.start', $code))->assertForbidden();
    asStranger($this, $code)->postJson(route('versus.start', $code))->assertForbidden();

    asPlayer($this, $code, $host)->postJson(route('versus.start', $code))
        ->assertOk()->assertJsonPath('state.status', 'playing');
});

test('a player can mark themselves ready while waiting only', function () {
    [$code, $host] = makeRoom();
    $guest = joinRoom($code);

    asPlayer($this, $code, $guest)->postJson(route('versus.ready', $code))->assertOk();
    expect(rawRoom($code)['players'][playerIdFor($code, $guest)]['is_ready'])->toBeTrue();

    versusService()->start($code, playerIdFor($code, $host));
    asPlayer($this, $code, $guest)->postJson(route('versus.ready', $code))->assertStatus(409);
});

// ---------------------------------------------------------------- state

test('the state endpoint needs the room cookie and never leaks solutions or grids', function () {
    [$code, $host] = startedRoom();
    $room = rawRoom($code);

    asStranger($this, $code)->getJson(route('versus.state', $code))->assertForbidden();

    $json = asPlayer($this, $code, $host)->getJson(route('versus.state', $code))->assertOk()->getContent();
    expect($json)->not->toContain($room['solution'])->not->toContain($room['puzzle']);
});

// ---------------------------------------------------------------- progress

test('progress is refused before the game starts and without a cookie', function () {
    [$code, $host] = makeRoom();
    $grid = rawRoom($code)['puzzle'];

    asStranger($this, $code)->postJson(route('versus.progress', $code), ['grid' => $grid])->assertForbidden();
    asPlayer($this, $code, $host)->postJson(route('versus.progress', $code), ['grid' => $grid])->assertStatus(409);
});

test('progress validates the grid format and refuses to change the given digits', function () {
    [$code, $host] = startedRoom();
    $puzzle = rawRoom($code)['puzzle'];

    asPlayer($this, $code, $host)->postJson(route('versus.progress', $code), ['grid' => 'abc'])->assertStatus(422);

    $given = strpos(preg_replace('/0/', '.', $puzzle), '.') === 0 ? strcspn($puzzle, '123456789') : 0;
    $tampered = $puzzle;
    $tampered[$given] = $puzzle[$given] === '9' ? '1' : '9';
    asPlayer($this, $code, $host)->postJson(route('versus.progress', $code), ['grid' => $tampered])
        ->assertStatus(422)->assertJsonPath('message', 'Les chiffres de départ ne peuvent pas être modifiés.');
});

test('a digit that breaks a rule counts as an error, once', function () {
    [$code, $host] = startedRoom();
    $grid = gridWithConflict($code);
    $me = playerIdFor($code, $host);

    $response = asPlayer($this, $code, $host)->postJson(route('versus.progress', $code), ['grid' => $grid])->assertOk();
    expect(collect($response->json('state.players'))->firstWhere('id', $me)['errors'])->toBe(1);

    // re-sending the same grid must not add another error
    asPlayer($this, $code, $host)->postJson(route('versus.progress', $code), ['grid' => $grid])->assertOk();
    expect(rawRoom($code)['players'][$me]['errors'])->toBe(1);
});

test('solving the grid completes the player and the room finishes when everyone is done', function () {
    [$code, $host, $guest] = startedRoom();
    $solution = rawRoom($code)['solution'];

    $first = asPlayer($this, $code, $host)->postJson(route('versus.progress', $code), ['grid' => $solution])->assertOk();
    expect($first->json('state.status'))->toBe('playing')
        ->and(collect($first->json('state.players'))->firstWhere('completed', true)['nickname'])->toBe('Alice');

    asPlayer($this, $code, $host)->postJson(route('versus.progress', $code), ['grid' => $solution])->assertStatus(409);

    $last = asPlayer($this, $code, $guest)->postJson(route('versus.progress', $code), ['grid' => $solution])->assertOk();
    expect($last->json('state.status'))->toBe('finished')
        ->and($last->json('state.players.0.nickname'))->toBe('Alice'); // first to finish is ranked first
});

test('completed rows are announced to the room', function () {
    [$code, $host] = startedRoom();
    $room = rawRoom($code);
    $grid = $room['puzzle'];

    // fill the first row with solution digits
    for ($i = 0; $i < 9; $i++) {
        $grid[$i] = $room['solution'][$i];
    }

    $state = asPlayer($this, $code, $host)->postJson(route('versus.progress', $code), ['grid' => $grid])->assertOk()->json('state');

    expect(collect($state['notifications'])->pluck('message')->implode(' '))->toContain('Alice a complété une ligne');
});

// ---------------------------------------------------------------- hints

test('hints are refused when disabled for the room', function () {
    [$code, $host] = startedRoom(['allow_hints' => false]);

    asPlayer($this, $code, $host)->postJson(route('versus.hint', $code), ['grid' => rawRoom($code)['puzzle']])->assertForbidden();
});

test('the first hint waits for the room delay, then two hints at most', function () {
    [$code, $host] = startedRoom(['hint_delay_seconds' => 60]);
    $grid = rawRoom($code)['puzzle'];

    asPlayer($this, $code, $host)->postJson(route('versus.hint', $code), ['grid' => $grid])->assertStatus(429);

    $this->travel(61)->seconds();
    asPlayer($this, $code, $host)->postJson(route('versus.hint', $code), ['grid' => $grid])
        ->assertOk()->assertJsonStructure(['hint' => ['index', 'digit', 'explanation'], 'state']);

    // second hint unlocks one minute later
    asPlayer($this, $code, $host)->postJson(route('versus.hint', $code), ['grid' => $grid])->assertStatus(429);
    $this->travel(61)->seconds();
    asPlayer($this, $code, $host)->postJson(route('versus.hint', $code), ['grid' => $grid])->assertOk();

    $this->travel(300)->seconds();
    asPlayer($this, $code, $host)->postJson(route('versus.hint', $code), ['grid' => $grid])->assertStatus(409);
});

// ---------------------------------------------------------------- reconnection

test('the room page shows the player their resume code', function () {
    [$code, $host] = makeRoom();
    $player = versusService()->playerForToken(versusService()->find($code), $host);

    asPlayer($this, $code, $host)->get(route('versus.room', $code))
        ->assertOk()->assertSee(ResumeCode::make((string) config('app.key'), $code, $player->id));
});

test('a player can resume from another device with pseudo and resume code', function () {
    [$code, $host, $guest] = startedRoom();
    $player = versusService()->playerForToken(versusService()->find($code), $guest);
    $resume = ResumeCode::make((string) config('app.key'), $code, $player->id);

    // wrong code / wrong pseudo are refused
    $this->post(route('versus.resume', $code), ['nickname' => 'Bob', 'resume_code' => 'AAAA-AAAA'])->assertStatus(403);
    $this->post(route('versus.resume', $code), ['nickname' => 'Mallory', 'resume_code' => $resume])->assertStatus(403);

    // lenient formatting is accepted
    $response = $this->post(route('versus.resume', $code), ['nickname' => 'bob', 'resume_code' => strtolower(str_replace('-', ' ', $resume))]);
    $response->assertRedirect(route('versus.room', $code))->assertCookie('versus_player_'.$code);

    $newToken = $response->getCookie('versus_player_'.$code)->getValue();
    asPlayer($this, $code, $newToken)->getJson(route('versus.state', $code))->assertOk();
    // the previous device is logged out
    asPlayer($this, $code, $guest)->getJson(route('versus.state', $code))->assertForbidden();
    // progress made before the disconnection is kept
    expect(rawRoom($code)['players'][$player->id]['grid'])->toBe(rawRoom($code)['puzzle']);
});

test('resume attempts are rate limited', function () {
    [$code] = makeRoom();

    for ($i = 0; $i < 10; $i++) {
        $this->post(route('versus.resume', $code), ['nickname' => 'Alice', 'resume_code' => 'AAAA-AAAA'])->assertStatus(403);
    }

    $this->post(route('versus.resume', $code), ['nickname' => 'Alice', 'resume_code' => 'AAAA-AAAA'])->assertStatus(429);
});

test('players are reported offline after a while without activity', function () {
    [$code, $host, $guest] = startedRoom();

    $connected = fn (array $state, string $nickname) => collect($state['players'])->firstWhere('nickname', $nickname)['connected'];

    $state = asPlayer($this, $code, $host)->getJson(route('versus.state', $code))->json('state');
    expect($connected($state, 'Bob'))->toBeTrue();

    $this->travel(60)->seconds();
    $state = asPlayer($this, $code, $host)->getJson(route('versus.state', $code))->json('state');

    expect($connected($state, 'Alice'))->toBeTrue()   // the caller just checked in
        ->and($connected($state, 'Bob'))->toBeFalse();

    asPlayer($this, $code, $guest)->getJson(route('versus.state', $code))->assertOk();
    $state = asPlayer($this, $code, $host)->getJson(route('versus.state', $code))->json('state');
    expect($connected($state, 'Bob'))->toBeTrue();
});

// ---------------------------------------------------------------- rematch

test('a rematch is only possible once the game is over, by a member', function () {
    [$code, $host] = startedRoom();

    asStranger($this, $code)->postJson(route('versus.rematch', $code))->assertForbidden();
    asPlayer($this, $code, $host)->postJson(route('versus.rematch', $code))->assertStatus(409);
});

test('players move into a rematch room with a fresh grid and the same settings', function () {
    [$code, $host, $guest] = startedRoom(['visibility' => 'private', 'max_players' => 2, 'hint_delay_seconds' => 30]);
    $solution = rawRoom($code)['solution'];
    foreach ([$host, $guest] as $token) {
        asPlayer($this, $code, $token)->postJson(route('versus.progress', $code), ['grid' => $solution])->assertOk();
    }

    $state = asPlayer($this, $code, $guest)->postJson(route('versus.rematch', $code))->assertOk()->json('state');
    expect($state['rematchAvailable'])->toBeTrue()
        ->and(json_encode($state))->not->toContain(rawRoom($code)['rematch_code']); // the new code is never broadcast

    // idempotent: a second click does not create another room
    $again = asPlayer($this, $code, $host)->postJson(route('versus.rematch', $code))->assertOk();
    $nextCode = rawRoom($code)['rematch_code'];
    expect($again->json('state.rematchAvailable'))->toBeTrue();

    $guestMove = asPlayer($this, $code, $guest)->postJson(route('versus.rematch.join', $code))->assertOk();
    $guestMove->assertCookie('versus_player_'.$nextCode);
    expect($guestMove->json('url'))->toBe(route('versus.room', $nextCode));

    $hostMove = asPlayer($this, $code, $host)->postJson(route('versus.rematch.join', $code))->assertOk();
    $hostMove->assertCookie('versus_player_'.$nextCode);

    $next = rawRoom($nextCode);
    $players = collect($next['players']);
    expect($next['status'])->toBe('waiting')
        ->and($next['visibility'])->toBe('private')
        ->and($next['max_players'])->toBe(2)
        ->and($next['hint_delay_seconds'])->toBe(30)
        ->and($next['puzzle'])->not->toBe(rawRoom($code)['puzzle'])
        ->and($players)->toHaveCount(2)
        ->and($players->firstWhere('is_host', true)['nickname'])->toBe('Bob') // first to arrive hosts
        ->and($players->pluck('nickname')->sort()->values()->all())->toBe(['Alice', 'Bob']);

    // joining twice does not duplicate the player
    asPlayer($this, $code, $guest)->postJson(route('versus.rematch.join', $code))->assertOk();
    expect(rawRoom($nextCode)['players'])->toHaveCount(2);
})->group('slow');

test('only members of the finished room can enter the rematch room', function () {
    [$code, $host, $guest] = startedRoom();
    $solution = rawRoom($code)['solution'];
    foreach ([$host, $guest] as $token) {
        asPlayer($this, $code, $token)->postJson(route('versus.progress', $code), ['grid' => $solution]);
    }
    asPlayer($this, $code, $host)->postJson(route('versus.rematch', $code))->assertOk();

    asStranger($this, $code)->postJson(route('versus.rematch.join', $code))->assertForbidden();
});

// ---------------------------------------------------------------- resilience

test('a broadcasting outage does not turn an action into a server error', function () {
    [$code, $host] = makeRoom();
    joinRoom($code);

    Event::listen(VersusRoomUpdated::class, fn () => throw new RuntimeException('Reverb is down'));

    asPlayer($this, $code, $host)->postJson(route('versus.start', $code))
        ->assertOk()->assertJsonPath('state.status', 'playing');
    expect(rawRoom($code)['status'])->toBe('playing');
});

test('empty rooms are never listed publicly, waiting public rooms are', function () {
    [$code] = makeRoom(['visibility' => 'public']);
    [$privateCode] = makeRoom(['visibility' => 'private']);

    $this->get(route('versus.index'))->assertOk()->assertSee($code)->assertDontSee($privateCode);
});

// ---------------------------------------------------------------- abandoned rooms, index, hints, rematch

test('the host role moves to a connected player when the host leaves the waiting room', function () {
    [$code, $host] = makeRoom();
    $guest = joinRoom($code);
    $guestId = playerIdFor($code, $guest);

    // The guest already has this page open when the host leaves.
    asPlayer($this, $code, $guest)->get(route('versus.room', $code))
        ->assertOk()->assertSee('x-show="isVersusHost()"', false)->assertSeeText('Commencer la partie');

    $this->travel(60)->seconds();
    asPlayer($this, $code, $guest)->getJson(route('versus.state', $code))->assertOk();

    $room = rawRoom($code);
    expect($room['players'][$guestId]['is_host'])->toBeTrue()
        ->and($room['players'][playerIdFor($code, $host)]['is_host'])->toBeFalse();
});

test('room snapshots can be ordered across writes within the same second', function () {
    $this->freezeTime();
    [$code, $host] = makeRoom();
    $before = versusService()->state(versusService()->find($code));
    joinRoom($code);
    $after = versusService()->state(versusService()->find($code));

    expect($after['revision'])->toBeGreaterThan($before['revision']);
    asPlayer($this, $code, $host)->getJson(route('versus.state', $code))
        ->assertJsonPath('state.revision', $after['revision']);
});

test('a round ends once the players who left are past the forfeit delay', function () {
    [$code, $host, $guest] = startedRoom();
    $hostId = playerIdFor($code, $host);

    // the host solves the grid, the guest closes the tab
    app(VersusRoomGameplayService::class)->progress($code, $hostId, rawRoom($code)['solution']);
    expect(rawRoom($code)['status'])->toBe('playing');

    $this->travel(30)->seconds();
    asPlayer($this, $code, $host)->getJson(route('versus.state', $code))->assertOk();
    expect(rawRoom($code)['status'])->toBe('playing');

    $this->travel(150)->seconds();
    asPlayer($this, $code, $host)->getJson(route('versus.state', $code))->assertOk();
    expect(rawRoom($code)['status'])->toBe('finished');
});

test('expired rooms are purged from the public index', function () {
    [$code] = makeRoom(['visibility' => 'public']);
    expect(app(VersusRoomRepository::class)->publicWaitingRooms())->toHaveCount(1);

    cache()->store(config('gazette.cache_store'))->forget('versus:room:'.$code);

    expect(app(VersusRoomRepository::class)->publicWaitingRooms())->toBe([])
        ->and(cache()->store(config('gazette.cache_store'))->get('versus:public:index'))->not->toHaveKey($code);
});

test('hints are unlocked from the stored grid, not from the grid posted by the client', function () {
    [$code, $host] = startedRoom(['hint_delay_seconds' => 0]);
    $hostId = playerIdFor($code, $host);
    $this->travel(5)->seconds();

    // first hint is available, the second one is not unlocked by a forged grid of valid-looking digits
    asPlayer($this, $code, $host)->postJson(route('versus.hint', $code), ['grid' => rawRoom($code)['puzzle']])->assertOk();

    $forged = rawRoom($code)['solution'];
    asPlayer($this, $code, $host)->postJson(route('versus.hint', $code), ['grid' => $forged])->assertStatus(429);
    expect(rawRoom($code)['players'][$hostId]['hints_used'])->toBe(1);
});

test('a rematch is linked once even when requested twice', function () {
    [$code, $host, $guest] = startedRoom(['visibility' => 'private', 'max_players' => 2]);
    app(VersusRoomGameplayService::class)->progress($code, playerIdFor($code, $host), rawRoom($code)['solution']);
    app(VersusRoomGameplayService::class)->progress($code, playerIdFor($code, $guest), rawRoom($code)['solution']);

    asPlayer($this, $code, $host)->postJson(route('versus.rematch', $code))->assertOk();
    $first = rawRoom($code)['rematch_code'];
    asPlayer($this, $code, $guest)->postJson(route('versus.rematch', $code))->assertOk();

    expect(rawRoom($code)['rematch_code'])->toBe($first);
});
