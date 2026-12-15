<?php

use Domain\Binairo\Services\BinairoDifficultyGrader;
use Domain\Binairo\Services\BinairoGenerator;
use Domain\Binairo\ValueObjects\BinairoGrid;
use Domain\Binairo\ValueObjects\BinairoSize;
use Domain\Shared\ValueObjects\Difficulty;

beforeEach(function () {
    $this->grader = new BinairoDifficultyGrader;
    $this->generator = new BinairoGenerator(grader: $this->grader);
});

test('grader classifies a purely triplet-and-quota solvable grid as easy', function () {
    $easy = $this->generator->generate(BinairoSize::Six, Difficulty::Easy);
    $report = $this->grader->grade($easy->puzzle);

    expect($report->solvableBasic)->toBeTrue()
        ->and($report->backtracksNeeded)->toBe(0)
        ->and($report->difficulty)->toBe(Difficulty::Easy);
});

test('easy binairo puzzles are always solvable with basic rules only across all sizes', function (BinairoSize $size) {
    $generated = $this->generator->generate($size, Difficulty::Easy);
    $report = $this->grader->grade($generated->puzzle);

    expect($report->solvableBasic)->toBeTrue()
        ->and($report->backtracksNeeded)->toBe(0);
})->with([
    BinairoSize::Six,
    BinairoSize::Eight,
    BinairoSize::Ten,
    BinairoSize::Twelve,
]);

test('hard and expert puzzles require deeper reasoning than easy puzzles', function (BinairoSize $size) {
    $easy = $this->generator->generate($size, Difficulty::Easy);
    $hard = $this->generator->generate($size, Difficulty::Hard);
    $expert = $this->generator->generate($size, Difficulty::Expert);

    $easyReport = $this->grader->grade($easy->puzzle);
    $hardReport = $this->grader->grade($hard->puzzle);
    $expertReport = $this->grader->grade($expert->puzzle);

    expect($easyReport->solvableBasic)->toBeTrue()
        ->and($hardReport->solvableBasic)->toBeFalse()
        ->and($expertReport->solvableBasic)->toBeFalse()
        ->and($expert->cluesCount)->toBeLessThan($easy->cluesCount)
        ->and($hard->cluesCount)->toBeLessThan($easy->cluesCount);
})->with([
    BinairoSize::Six,
    BinairoSize::Eight,
    BinairoSize::Ten,
]);

test('grader detects invalid or unsolvable grid gracefully', function () {
    $invalid = BinairoGrid::fromString('000...'.str_repeat('.', 30), BinairoSize::Six);
    $report = $this->grader->grade($invalid);

    expect($report->solvableBasic)->toBeFalse()
        ->and($report->solvableWithoutGuessing)->toBeFalse();
});
