<?php

use Domain\Sudoku\ValueObjects\Coordinate;
use Domain\Sudoku\ValueObjects\SudokuGrid;

test('empty grid has 81 zero cells', function () {
    $grid = SudokuGrid::empty();

    expect($grid->toString())->toBe(str_repeat('0', 81))
        ->and($grid->filledCount())->toBe(0)
        ->and($grid->isComplete())->toBeFalse()
        ->and($grid->emptyCoordinates())->toHaveCount(81);
});

test('grid parses 81-character string with dots or zeros', function () {
    $input = '53..7....6..195....98....6.8...6...34..8.3..17...2...6.6....28....419..5....8..79';
    $grid = SudokuGrid::fromString($input);

    expect($grid->get(new Coordinate(0, 0)))->toBe(5)
        ->and($grid->get(new Coordinate(0, 2)))->toBe(0)
        ->and($grid->get(new Coordinate(8, 8)))->toBe(9)
        ->and($grid->filledCount())->toBe(30);
});

test('grid rejects invalid string length or characters', function (string $invalid) {
    expect(fn () => SudokuGrid::fromString($invalid))->toThrow(InvalidArgumentException::class);
})->with([
    'too short' => ['123'],
    'invalid char' => [str_repeat('0', 80).'x'],
]);

test('withCell returns a new immutable grid without mutating the original', function () {
    $grid = SudokuGrid::empty();
    $coord = new Coordinate(2, 3);
    $updated = $grid->withCell($coord, 8);

    expect($grid->get($coord))->toBe(0)
        ->and($updated->get($coord))->toBe(8);
});

test('withCell rejects out-of-range digit values', function (int $value) {
    $grid = SudokuGrid::empty();

    expect(fn () => $grid->withCell(new Coordinate(0, 0), $value))
        ->toThrow(InvalidArgumentException::class);
})->with([-1, 10]);

test('peers returns 20 unique peer coordinates for any cell', function () {
    $grid = SudokuGrid::empty();
    $center = new Coordinate(4, 4);
    $peers = $grid->peers($center);

    expect($peers)->toHaveCount(20);

    foreach ($peers as $peer) {
        expect($peer->equals($center))->toBeFalse();
        $sharesUnit = $peer->row === $center->row
            || $peer->col === $center->col
            || $peer->box() === $center->box();
        expect($sharesUnit)->toBeTrue();
    }
});
