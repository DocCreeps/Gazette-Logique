<?php

use Domain\Shared\ValueObjects\GameMode;
use Domain\Versus\Player;
use Domain\Versus\ResumeCode;
use Domain\Versus\VersusRules;

test('resume codes are stable, formatted and bound to room and player', function () {
    $code = ResumeCode::make('secret', 'ROOM12345678', 'player1');

    expect($code)->toMatch('/^[A-HJKMNP-Z2-9]{4}-[A-HJKMNP-Z2-9]{4}$/')
        ->and(ResumeCode::make('secret', 'ROOM12345678', 'player1'))->toBe($code)
        ->and(ResumeCode::make('secret', 'ROOM12345678', 'player2'))->not->toBe($code)
        ->and(ResumeCode::make('other', 'ROOM12345678', 'player1'))->not->toBe($code)
        ->and(ResumeCode::make('secret', 'room12345678', 'player1'))->toBe($code); // room codes are case-insensitive
});

test('resume codes tolerate lowercase and separators but reject garbage', function () {
    $code = ResumeCode::make('secret', 'ROOM12345678', 'player1');
    $sloppy = strtolower(str_replace('-', ' ', $code));

    expect(ResumeCode::matches('secret', 'ROOM12345678', 'player1', $sloppy))->toBeTrue()
        ->and(ResumeCode::matches('secret', 'ROOM12345678', 'player1', 'AAAA-AAAA'))->toBeFalse()
        ->and(ResumeCode::matches('secret', 'ROOM12345678', 'player1', 'short'))->toBeFalse()
        ->and(ResumeCode::normalize('ab'))->toBeNull();
});

test('ranking puts finished grids first, then progress', function () {
    $player = fn (string $name, ?int $completedAt, int $progress, int $errors = 0, int $elapsed = 0) => new Player(
        id: $name, tokenHash: 'h', originId: null, nickname: $name, isHost: false, isReady: false, grid: '',
        progress: $progress, errors: $errors, elapsedSeconds: $elapsed, completedAt: $completedAt,
    );

    $ranked = (new VersusRules)->rank([
        $player('slow', null, 80),
        $player('late', 200, 100),
        $player('early', 100, 100),
        $player('ahead', null, 90),
    ]);

    expect(array_map(fn (Player $p) => $p->nickname, $ranked))->toBe(['early', 'late', 'ahead', 'slow']);
});

test('completed units are detected for sudoku rows', function () {
    $old = str_repeat('0', 81);
    $new = '123456789'.str_repeat('0', 72);

    $units = (new VersusRules)->completedUnits($old, $new, GameMode::Sudoku, 9);

    expect(array_column($units, 'type'))->toBe(['row']);
});

test('grid patterns match the room mode', function () {
    expect(preg_match(VersusRules::gridPattern(GameMode::Sudoku, 9), str_repeat('0', 81)))->toBe(1)
        ->and(preg_match(VersusRules::gridPattern(GameMode::Binairo, 6), str_repeat('.', 36)))->toBe(1)
        ->and(preg_match(VersusRules::gridPattern(GameMode::Binairo, 6), str_repeat('2', 36)))->toBe(0);
});
