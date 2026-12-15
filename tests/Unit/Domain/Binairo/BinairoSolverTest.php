<?php

use Domain\Binairo\Services\BinairoRules;
use Domain\Binairo\Services\BinairoSolver;
use Domain\Binairo\ValueObjects\BinairoGrid;
use Domain\Binairo\ValueObjects\BinairoSize;
use Domain\Binairo\ValueObjects\BinairoSolveStatus;

beforeEach(function () {
    $this->rules = new BinairoRules;
    $this->solver = new BinairoSolver($this->rules);
});

test('solves a uniquely constrained 6x6 binairo puzzle', function () {
    $puzzle = BinairoGrid::fromString(
        '.1.11.'.
        '1.1.0.'.
        '00..01'.
        '110.1.'.
        '.01.10'.
        '0.01.1',
        BinairoSize::Six,
    );

    $result = $this->solver->solve($puzzle);

    expect($result->status)->toBe(BinairoSolveStatus::Unique)
        ->and($result->solution)->not->toBeNull()
        ->and($this->rules->isSolved($result->solution))->toBeTrue();
});

test('detects unsolvable binairo grid with conflicts', function () {
    $invalid = BinairoGrid::fromString('000...'.str_repeat('.', 30), BinairoSize::Six);

    $result = $this->solver->solve($invalid);

    expect($result->status)->toBe(BinairoSolveStatus::Unsolvable)
        ->and($result->solution)->toBeNull();
});

test('detects multiple solutions on an empty binairo grid', function () {
    $empty = BinairoGrid::empty(BinairoSize::Six);

    $result = $this->solver->solve($empty);

    expect($result->status)->toBe(BinairoSolveStatus::Multiple)
        ->and($result->solutionsFound)->toBe(2)
        ->and($this->rules->isSolved($result->solution))->toBeTrue();
});
