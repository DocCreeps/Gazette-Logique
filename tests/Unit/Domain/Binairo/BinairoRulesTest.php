<?php

use Domain\Binairo\Services\BinairoRules;
use Domain\Binairo\ValueObjects\BinairoCoordinate;
use Domain\Binairo\ValueObjects\BinairoGrid;
use Domain\Binairo\ValueObjects\BinairoSize;

beforeEach(function () {
    $this->rules = new BinairoRules;
});

test('detects horizontal and vertical triplets', function () {
    $grid = BinairoGrid::empty(BinairoSize::Six)
        ->withCell(new BinairoCoordinate(0, 0, BinairoSize::Six), 0)
        ->withCell(new BinairoCoordinate(0, 1, BinairoSize::Six), 0)
        ->withCell(new BinairoCoordinate(0, 2, BinairoSize::Six), 0)
        ->withCell(new BinairoCoordinate(2, 5, BinairoSize::Six), 1)
        ->withCell(new BinairoCoordinate(3, 5, BinairoSize::Six), 1)
        ->withCell(new BinairoCoordinate(4, 5, BinairoSize::Six), 1);

    expect($this->rules->hasConflicts($grid))->toBeTrue()
        ->and($this->rules->conflictsFor($grid))->toBe([0, 1, 2, 17, 23, 29]);
});

test('detects excess count beyond half in a row or column', function () {
    // 4 zeros in a 6x6 row without forming 3 consecutive (0,0,1,0,1,0)
    $grid = BinairoGrid::fromString('001010'.str_repeat('.', 30), BinairoSize::Six);

    expect($this->rules->hasConflicts($grid))->toBeTrue()
        ->and($this->rules->conflictsFor($grid))->toBe([0, 1, 3, 5]);
});

test('detects duplicate completed rows', function () {
    $row = '010110';
    $grid = BinairoGrid::fromString($row.$row.str_repeat('.', 24), BinairoSize::Six);

    expect($this->rules->hasConflicts($grid))->toBeTrue()
        ->and($this->rules->conflictsFor($grid))->toBe(range(0, 11));
});

test('recognizes a valid completed 6x6 binairo grid', function () {
    // Each row & col has three 0s and three 1s, no triplets, all rows unique, all cols unique
    $solved = BinairoGrid::fromString(
        '010110'.
        '101001'.
        '001101'.
        '110010'.
        '101010'.
        '010101',
        BinairoSize::Six,
    );

    expect($this->rules->hasConflicts($solved))->toBeFalse()
        ->and($this->rules->isSolved($solved))->toBeTrue();
});
