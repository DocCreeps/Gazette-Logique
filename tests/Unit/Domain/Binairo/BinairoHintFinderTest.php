<?php

use Domain\Binairo\Services\BinairoHintFinder;
use Domain\Binairo\Services\BinairoRules;
use Domain\Binairo\Services\BinairoSolver;
use Domain\Binairo\ValueObjects\BinairoCoordinate;
use Domain\Binairo\ValueObjects\BinairoGrid;
use Domain\Binairo\ValueObjects\BinairoHintTechnique;
use Domain\Binairo\ValueObjects\BinairoSize;

beforeEach(function () {
    $this->rules = new BinairoRules;
    $this->solver = new BinairoSolver($this->rules);
    $this->hintFinder = new BinairoHintFinder($this->rules, $this->solver);
});

test('finds adjacent pair hint when two identical digits sit side by side', function () {
    $grid = BinairoGrid::fromString(
        '00....'.
        '......'.
        '......'.
        '......'.
        '......'.
        '......',
        BinairoSize::Six,
    );

    $hint = $this->hintFinder->findHint($grid);

    expect($hint)->not->toBeNull()
        ->and($hint->coordinate->equals(new BinairoCoordinate(0, 2, BinairoSize::Six)))->toBeTrue()
        ->and($hint->digit)->toBe(1)
        ->and($hint->technique)->toBe(BinairoHintTechnique::AdjacentPair);
});

test('finds sandwich hint when an empty cell sits between two identical digits', function () {
    $grid = BinairoGrid::fromString(
        '.1.1..'.
        '......'.
        '......'.
        '......'.
        '......'.
        '......',
        BinairoSize::Six,
    );

    $hint = $this->hintFinder->findHint($grid);

    expect($hint)->not->toBeNull()
        ->and($hint->coordinate->equals(new BinairoCoordinate(0, 2, BinairoSize::Six)))->toBeTrue()
        ->and($hint->digit)->toBe(0)
        ->and($hint->technique)->toBe(BinairoHintTechnique::Sandwich);
});
