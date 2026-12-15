<?php

use Domain\Shared\Random\SecureRandomizer;
use Domain\Shared\Random\SeededRandomizer;

test('the same key always gives the same sequence', function () {
    $a = new SeededRandomizer('k');
    $b = new SeededRandomizer('k');

    $sequence = fn (SeededRandomizer $r) => [$r->int(1, 1000), $r->int(0, 1), implode('', $r->shuffle(range(1, 9))), $r->int(5, 5)];

    expect($sequence($a))->toBe($sequence($b))
        ->and($sequence(new SeededRandomizer('other')))->not->toBe($sequence(new SeededRandomizer('k')));
});

test('the algorithm is frozen: grid numbers are shared as links and must keep their meaning', function () {
    $r = new SeededRandomizer('gazette-test');

    // If this fails, an existing grid number would now give another grid: bump GridReference::VERSION instead.
    expect([$r->int(1, 1000), $r->int(1, 1000), $r->int(0, 1), implode('', $r->shuffle(range(1, 9)))])
        ->toBe([602, 428, 0, '356987421']);
});

test('integers stay in range and cover it', function () {
    $r = new SeededRandomizer('range');
    $seen = [];
    for ($i = 0; $i < 500; $i++) {
        $value = $r->int(3, 8);
        expect($value)->toBeGreaterThanOrEqual(3)->toBeLessThanOrEqual(8);
        $seen[$value] = true;
    }

    expect(array_keys($seen))->toHaveCount(6);
});

test('a shuffle is a permutation', function () {
    $items = range(1, 30);

    expect((new SeededRandomizer('s'))->shuffle($items))->toHaveCount(30)
        ->and((new SecureRandomizer)->shuffle($items))->toHaveCount(30);

    $shuffled = (new SeededRandomizer('s'))->shuffle($items);
    sort($shuffled);
    expect($shuffled)->toBe($items);
});

test('invalid ranges are rejected', function () {
    expect(fn () => (new SeededRandomizer('x'))->int(5, 1))->toThrow(InvalidArgumentException::class);
});

test('the secure randomizer stays within bounds', function () {
    $r = new SecureRandomizer;
    for ($i = 0; $i < 100; $i++) {
        expect($r->int(1, 3))->toBeGreaterThanOrEqual(1)->toBeLessThanOrEqual(3);
    }
});
