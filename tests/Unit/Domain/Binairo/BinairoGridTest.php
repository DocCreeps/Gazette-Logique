<?php

use Domain\Binairo\ValueObjects\BinairoCoordinate;
use Domain\Binairo\ValueObjects\BinairoGrid;
use Domain\Binairo\ValueObjects\BinairoSize;

test('empty binairo grid initializes with dots and zero filled count', function () {
    $grid = BinairoGrid::empty(BinairoSize::Six);

    expect($grid->toString())->toBe(str_repeat('.', 36))
        ->and($grid->filledCount())->toBe(0)
        ->and($grid->isComplete())->toBeFalse()
        ->and($grid->size)->toBe(BinairoSize::Six);
});

test('binairo grid parses string and supports immutable cell updates', function () {
    $raw = '01..10'.str_repeat('.', 30);
    $grid = BinairoGrid::fromString($raw, BinairoSize::Six);
    $coord = new BinairoCoordinate(0, 2, BinairoSize::Six);
    $updated = $grid->withCell($coord, 1);

    expect($grid->get(new BinairoCoordinate(0, 0, BinairoSize::Six)))->toBe(0)
        ->and($grid->get(new BinairoCoordinate(0, 1, BinairoSize::Six)))->toBe(1)
        ->and($grid->get($coord))->toBe(-1)
        ->and($updated->get($coord))->toBe(1)
        ->and($grid->filledCount())->toBe(4)
        ->and($updated->filledCount())->toBe(5);
});

test('binairo grid rejects invalid length or invalid characters', function (string $invalid) {
    expect(fn () => BinairoGrid::fromString($invalid, BinairoSize::Six))
        ->toThrow(InvalidArgumentException::class);
})->with([
    'wrong length' => ['0101'],
    'invalid char' => ['2'.str_repeat('.', 35)],
]);
