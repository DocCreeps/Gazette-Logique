<?php

use Domain\Binairo\Services\BinairoGenerator;
use Domain\Binairo\Services\BinairoRules;
use Domain\Binairo\Services\BinairoSolver;
use Domain\Binairo\ValueObjects\BinairoSize;
use Domain\Shared\ValueObjects\Difficulty;

beforeEach(function () {
    $this->rules = new BinairoRules;
    $this->solver = new BinairoSolver($this->rules);
    $this->generator = new BinairoGenerator($this->rules, $this->solver);
});

test('generates a uniquely solvable binairo puzzle across all supported grid sizes', function (BinairoSize $size) {
    $generated = $this->generator->generate($size, Difficulty::Medium);

    expect($generated->size)->toBe($size)
        ->and($generated->difficulty)->toBe(Difficulty::Medium)
        ->and($this->rules->hasConflicts($generated->puzzle))->toBeFalse()
        ->and($this->rules->isSolved($generated->solution))->toBeTrue()
        ->and($this->solver->hasUniqueSolution($generated->puzzle))->toBeTrue()
        ->and($generated->cluesCount)->toBe($generated->puzzle->filledCount());
})->with([
    BinairoSize::Six,
    BinairoSize::Eight,
    BinairoSize::Ten,
    BinairoSize::Twelve,
]);

test('easier difficulty provides at least as many clues as expert difficulty on 6x6', function () {
    $easy = $this->generator->generate(BinairoSize::Six, Difficulty::Easy);
    $expert = $this->generator->generate(BinairoSize::Six, Difficulty::Expert);

    expect($easy->cluesCount)->toBeGreaterThan($expert->cluesCount);
});
