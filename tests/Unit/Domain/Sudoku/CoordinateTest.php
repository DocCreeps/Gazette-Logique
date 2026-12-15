<?php

use Domain\Sudoku\ValueObjects\Coordinate;

test('coordinate validates bounds between 0 and 8', function (int $row, int $col) {
    expect(fn () => new Coordinate($row, $col))->toThrow(InvalidArgumentException::class);
})->with([
    [-1, 0],
    [0, -1],
    [9, 0],
    [0, 9],
]);

test('coordinate calculates box index and index correctly', function () {
    $coord = new Coordinate(4, 7);

    expect($coord->row)->toBe(4)
        ->and($coord->col)->toBe(7)
        ->and($coord->box())->toBe(5)
        ->and($coord->toIndex())->toBe(43);

    $fromIndex = Coordinate::fromIndex(43);
    expect($fromIndex->equals($coord))->toBeTrue();
});

test('coordinate all returns 81 unique coordinates', function () {
    $all = Coordinate::all();

    expect($all)->toHaveCount(81)
        ->and($all[0]->toIndex())->toBe(0)
        ->and($all[80]->toIndex())->toBe(80);
});
