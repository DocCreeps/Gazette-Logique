<?php

use Application\Shared\Challenge;

test('a well-formed challenge is parsed with its difficulty', function () {
    expect(Challenge::parse('523-1-0-hard'))->toBe([
        'seconds' => 523, 'errors' => 1, 'hints' => 0, 'difficulty' => 'hard', 'difficultyLabel' => 'Difficile',
    ]);
});

test('the difficulty is optional', function () {
    expect(Challenge::parse('90-0-2'))->toMatchArray(['seconds' => 90, 'difficulty' => 'custom', 'difficultyLabel' => 'Personnalisée']);
});

test('malformed challenges are ignored', function (string $raw) {
    expect(Challenge::parse($raw))->toBeNull();
})->with(['', 'abc', '1-2', '1-2-3-impossible', '-5-1-0', '123456-1-0', '1-1-1-hard-extra', '<script>', "1-1-1\n2"]);

test('a challenge is described for humans', function () {
    expect(Challenge::describe(['seconds' => 523, 'errors' => 1, 'hints' => 0]))->toBe('08:43 · 1 erreur · 0 indice')
        ->and(Challenge::describe(['seconds' => 61, 'errors' => 3, 'hints' => 2]))->toBe('01:01 · 3 erreurs · 2 indices');
});
