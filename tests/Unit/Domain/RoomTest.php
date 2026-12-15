<?php

use Domain\Shared\ValueObjects\GameMode;
use Domain\Versus\ActionNotAllowed;
use Domain\Versus\HintLocked;
use Domain\Versus\InvalidMove;
use Domain\Versus\Player;
use Domain\Versus\Room;
use Domain\Versus\RoomConflict;
use Domain\Versus\RoomPuzzle;
use Domain\Versus\RoomSettings;
use Domain\Versus\RoomStatus;
use Domain\Versus\VersusRules;

const ROOM_SOLUTION = '534678912672195348198342567859761423426853791713924856961537284287419635345286179';

/** The solution with its first $blanks cells removed. */
function roomPuzzle(int $blanks = 5): string
{
    return str_repeat('0', $blanks).substr(ROOM_SOLUTION, $blanks);
}

function newRoom(array $helpers = [], int $maxPlayers = 3, int $hintDelay = 0): Room
{
    $room = Room::open('ABCDEFGHIJKL', new RoomPuzzle(GameMode::Sudoku, null, null, 'easy', roomPuzzle(), ROOM_SOLUTION, 42), new RoomSettings('public', $maxPlayers, true, $hintDelay, $helpers), 1000);
    $room->seatHost(roomPlayer('host', host: true));

    return $room;
}

function roomPlayer(string $id, bool $host = false, int $seen = 1000): Player
{
    return new Player($id, hash('sha256', "token-$id"), null, ucfirst($id), $host, $host, roomPuzzle(), lastSeenAt: $seen);
}

function startedRoomWithGuest(array $helpers = []): Room
{
    $room = newRoom($helpers);
    $room->admit(roomPlayer('guest'));
    $room->start('host', 1010);

    return $room;
}

test('a room round-trips through its persisted array form', function () {
    $room = startedRoomWithGuest();
    $room->submitGrid('host', roomPuzzle(3), 1020, new VersusRules);
    $room->bumpRevision(1021);

    $copy = Room::fromArray($room->toArray());

    expect($copy->toArray())->toBe($room->toArray())
        ->and($copy->status)->toBe(RoomStatus::Playing)
        ->and($copy->revision)->toBe(1)
        ->and($copy->player('host')->progress)->toBe($room->player('host')->progress);
});

test('players are admitted while waiting and the room has a capacity', function () {
    $room = newRoom(maxPlayers: 2);
    $room->admit(roomPlayer('guest'));

    expect(fn () => $room->admit(roomPlayer('third')))->toThrow(RoomConflict::class, 'complète')
        ->and($room->playerCount())->toBe(2);
});

test('nobody can join once the round started', function () {
    $room = startedRoomWithGuest();

    expect(fn () => $room->admit(roomPlayer('late')))->toThrow(RoomConflict::class, 'déjà commencé');
});

test('only the host starts, with at least two players', function () {
    $room = newRoom();
    expect(fn () => $room->start('host', 1010))->toThrow(RoomConflict::class, 'deux joueurs');

    $room->admit(roomPlayer('guest'));
    expect(fn () => $room->start('guest', 1010))->toThrow(ActionNotAllowed::class)
        ->and(fn () => $room->start('ghost', 1010))->toThrow(ActionNotAllowed::class, 'Joueur inconnu');

    $room->start('host', 1010);
    expect($room->status)->toBe(RoomStatus::Playing)->and($room->startedAt)->toBe(1010)
        ->and(fn () => $room->start('host', 1011))->toThrow(RoomConflict::class);
});

test('players are found by the hash of their token only', function () {
    $room = newRoom();

    expect($room->playerForToken('token-host')?->id)->toBe('host')
        ->and($room->playerForToken('nope'))->toBeNull()
        ->and($room->playerForToken(null))->toBeNull()
        ->and($room->playerForToken(''))->toBeNull();
});

test('moves are refused outside a running round and given digits are locked', function () {
    $rules = new VersusRules;
    $room = newRoom();
    $room->admit(roomPlayer('guest'));
    expect(fn () => $room->submitGrid('host', roomPuzzle(), 1011, $rules))->toThrow(RoomConflict::class, 'pas en cours');

    $room->start('host', 1010);
    $tampered = ROOM_SOLUTION;
    $tampered[40] = $tampered[40] === '1' ? '2' : '1';

    expect(fn () => $room->submitGrid('host', $tampered, 1020, $rules))->toThrow(InvalidMove::class);
});

test('rule conflicts count as mistakes once per newly typed digit', function () {
    $rules = new VersusRules;
    $room = startedRoomWithGuest();

    $wrong = roomPuzzle();
    $wrong[0] = '6'; // duplicates the 6 of the first row
    $room->submitGrid('host', $wrong, 1020, $rules);
    $room->submitGrid('host', $wrong, 1021, $rules);

    expect($room->player('host')->errors)->toBe(1);
});

test('solving the grid ends the player, and the room once everybody is done', function () {
    $rules = new VersusRules;
    $room = startedRoomWithGuest();

    $room->submitGrid('host', ROOM_SOLUTION, 1050, $rules);
    expect($room->player('host')->hasCompleted())->toBeTrue()
        ->and($room->player('host')->elapsedSeconds)->toBe(40)
        ->and($room->status)->toBe(RoomStatus::Playing)
        ->and(fn () => $room->submitGrid('host', ROOM_SOLUTION, 1051, $rules))->toThrow(RoomConflict::class, 'déjà terminée');

    $room->submitGrid('guest', ROOM_SOLUTION, 1060, $rules);
    expect($room->status)->toBe(RoomStatus::Finished)
        ->and(array_column($room->toArray()['notifications'], 'type'))->toContain('finished');
});

test('the server reports wrong cells only when the room checks against the solution', function () {
    $rules = new VersusRules;
    $wrong = roomPuzzle();
    $wrong[1] = '9'; // valid for the rules, wrong for the solution

    $plain = startedRoomWithGuest();
    $plain->submitGrid('host', $wrong, 1020, $rules);
    expect($plain->mistakesFor('host'))->toBe([]);

    $strict = startedRoomWithGuest(['checkAgainstSolution' => true]);
    $strict->submitGrid('host', $wrong, 1020, $rules);
    expect($strict->mistakesFor('host'))->toBe([['index' => 1, 'value' => '9']])
        ->and($strict->mistakesFor('guest'))->toBe([])
        ->and($strict->player('host')->errors)->toBe(1);
});

test('hints are unlocked progressively and limited per player', function () {
    $rules = new VersusRules;
    $room = startedRoomWithGuest();

    $room->assertHintAvailable('host', 1010, $rules);
    $room->consumeHint('host', 1010, $rules);

    expect(fn () => $room->assertHintAvailable('host', 1011, $rules))->toThrow(HintLocked::class);

    $room->assertHintAvailable('host', 1075, $rules);
    $room->consumeHint('host', 1075, $rules);

    expect(fn () => $room->assertHintAvailable('host', 5000, $rules))->toThrow(RoomConflict::class, 'deux indices');
});

test('hints can be disabled for a room', function () {
    $room = Room::open('ABCDEFGHIJKL', new RoomPuzzle(GameMode::Sudoku, null, null, 'easy', roomPuzzle(), ROOM_SOLUTION, 1), new RoomSettings('private', 2, false, 0, []), 1000);
    $room->seatHost(roomPlayer('host', host: true));
    $room->admit(roomPlayer('guest'));
    $room->start('host', 1010);

    expect(fn () => $room->assertHintAvailable('host', 1100, new VersusRules))->toThrow(ActionNotAllowed::class);
});

test('a waiting room hands the host role to a connected player', function () {
    $room = newRoom();
    $room->admit(roomPlayer('guest', seen: 1100));

    expect($room->needsReconciliation(1100))->toBeTrue();
    $room->reconcile(1100);

    expect($room->player('guest')->isHost)->toBeTrue()
        ->and($room->player('host')->isHost)->toBeFalse()
        ->and($room->needsReconciliation(1100))->toBeFalse();
});

test('a playing room ends when the finisher is alone and the others are gone for too long', function () {
    $rules = new VersusRules;
    $room = startedRoomWithGuest();
    $room->submitGrid('host', ROOM_SOLUTION, 1020, $rules);

    // the guest was last seen at 1000
    $room->reconcile(1000 + VersusRules::FORFEIT_AFTER_SECONDS);
    expect($room->status)->toBe(RoomStatus::Playing);

    $room->reconcile(1000 + VersusRules::FORFEIT_AFTER_SECONDS + 1);
    expect($room->status)->toBe(RoomStatus::Finished);
});

test('a rematch is only possible after the round and is linked once', function () {
    $room = startedRoomWithGuest();
    expect(fn () => $room->assertRematchable('host'))->toThrow(RoomConflict::class);

    $rules = new VersusRules;
    $room->submitGrid('host', ROOM_SOLUTION, 1020, $rules);
    $room->submitGrid('guest', ROOM_SOLUTION, 1021, $rules);
    $room->assertRematchable('host');

    $room->linkRematch('FIRST1234567');
    $room->linkRematch('SECOND123456');

    expect($room->rematchCode)->toBe('FIRST1234567')->and($room->hasRematch())->toBeTrue();
});

test('only public waiting rooms with room left are listed as joinable', function () {
    $room = newRoom(maxPlayers: 2);
    expect($room->isPublicAndJoinable())->toBeTrue();

    $room->admit(roomPlayer('guest'));
    expect($room->isPublicAndJoinable())->toBeFalse();
});
