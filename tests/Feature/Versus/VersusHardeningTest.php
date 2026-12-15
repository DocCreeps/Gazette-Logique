<?php

use Application\Binairo\DTOs\BinairoGameDTO;
use Application\Versus\VersusRoomService;
use Domain\Binairo\ValueObjects\BinairoSize;
use Domain\Shared\ValueObjects\Difficulty;
use Domain\Shared\ValueObjects\GridReference;
use Domain\Versus\Repositories\VersusRoomRepository;
use Illuminate\Support\Facades\Cache;
use Infrastructure\Binairo\LaravelBinairoGameCache;

function strictRoom(bool $checkAgainstSolution = true): array
{
    $service = app(VersusRoomService::class);
    $created = $service->create([
        'nickname' => 'Alice', 'game_mode' => 'sudoku', 'difficulty' => 'easy', 'max_players' => 2, 'visibility' => 'private',
        'allow_hints' => false, 'hint_delay_seconds' => 60, 'helpers' => ['checkAgainstSolution' => $checkAgainstSolution],
    ]);
    $guest = $service->join($created['room']->code, 'Bob');
    $service->start($created['room']->code, $service->playerForToken($created['room'], $created['token'])->id);

    return [$created['room']->code, $created['token'], $guest['token']];
}

test('the solution never reaches the browser, even when the room checks against it', function () {
    [$code, $host] = strictRoom();
    $solution = app(VersusRoomRepository::class)->find($code)->puzzle->solution;

    $html = $this->withCredentials()->withCookie('versus_player_'.$code, $host)->get(route('versus.room', $code))->assertOk()->getContent();
    $state = $this->withCredentials()->withCookie('versus_player_'.$code, $host)->getJson(route('versus.state', $code))->assertOk()->getContent();

    expect($html)->not->toContain($solution)->and($state)->not->toContain($solution);
});

test('the server reports a player their own wrong cells, and nobody else', function () {
    [$code, $host, $guest] = strictRoom();
    $room = app(VersusRoomRepository::class)->find($code);
    $index = strpos($room->puzzle->grid, '0');
    $wrong = $room->puzzle->solution[$index] === '9' ? '8' : '9';
    $grid = $room->puzzle->grid;
    $grid[$index] = $wrong;

    $response = $this->withCredentials()->withCookie('versus_player_'.$code, $host)
        ->postJson(route('versus.progress', $code), ['grid' => $grid])->assertOk();

    expect($response->json('mistakes'))->toBe([['index' => $index, 'value' => $wrong]]);

    $other = $this->withCredentials()->withCookie('versus_player_'.$code, $guest)->getJson(route('versus.state', $code))->assertOk();
    expect($other->json('mistakes'))->toBe([])->and(json_encode($other->json('state')))->not->toContain('mistakes');
});

test('rooms that do not check against the solution report no wrong cells', function () {
    [$code, $host] = strictRoom(checkAgainstSolution: false);

    $this->withCredentials()->withCookie('versus_player_'.$code, $host)
        ->getJson(route('versus.state', $code))->assertOk()->assertJsonPath('mistakes', []);
});

test('the public room list is capped to the most recent rooms', function () {
    $service = app(VersusRoomService::class);
    foreach (range(1, VersusRoomRepository::PUBLIC_LIST_LIMIT + 5) as $i) {
        $service->create(['nickname' => "P$i", 'game_mode' => 'sudoku', 'difficulty' => 'easy', 'max_players' => 2, 'visibility' => 'public', 'allow_hints' => false, 'hint_delay_seconds' => 60]);
    }

    expect(app(VersusRoomRepository::class)->publicWaitingRooms())->toHaveCount(VersusRoomRepository::PUBLIC_LIST_LIMIT);
    $this->get(route('versus.index'))->assertOk();
});

test('generated binairo grids expire instead of piling up forever', function () {
    $cache = new LaravelBinairoGameCache(30);
    $reference = GridReference::binairo(BinairoSize::Six, Difficulty::Easy, 4242);
    $game = new BinairoGameDTO('0'.str_repeat('.', 35), str_repeat('0', 36), 6, '6×6', 'easy', 'Facile', 1, 4242);

    $cache->put($reference, $game);
    expect($cache->get($reference))->toBeInstanceOf(BinairoGameDTO::class);

    $this->travel(29)->days();
    expect($cache->get($reference))->not->toBeNull();

    $this->travel(2)->days();
    expect($cache->get($reference))->toBeNull();
});

test('versus endpoints are limited with named throttle middleware and keep their messages', function () {
    [$code, $host] = strictRoom();

    foreach (range(1, 20) as $_) {
        $this->withCredentials()->withCookie('versus_player_'.$code, $host)->postJson(route('versus.hint', $code), ['grid' => str_repeat('0', 81)]);
    }

    $this->withCredentials()->withCookie('versus_player_'.$code, $host)->postJson(route('versus.hint', $code), ['grid' => str_repeat('0', 81)])
        ->assertStatus(429)->assertJsonPath('message', 'Trop de demandes d’indice. Patientez quelques secondes.');

    expect(Cache::getStore())->not->toBeNull();
});
