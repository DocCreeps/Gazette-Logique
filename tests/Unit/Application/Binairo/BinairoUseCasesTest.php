<?php

use Application\Binairo\UseCases\SolveBinairoPuzzle;
use Application\Binairo\UseCases\StartBinairoGame;
use Domain\Binairo\Services\BinairoGenerator;
use Domain\Binairo\Services\BinairoRules;
use Domain\Binairo\Services\BinairoSolver;
use Domain\Binairo\ValueObjects\BinairoSize;
use Domain\Shared\ValueObjects\Difficulty;
use Domain\Shared\ValueObjects\GridReference;

test('starts a binairo game with a random reproducible seed', function () {
    $useCase = new StartBinairoGame(new BinairoGenerator, new BinairoSolver, new BinairoRules);
    $dto = $useCase->execute(BinairoSize::Six, Difficulty::Easy);

    expect($dto->size)->toBe(6)
        ->and($dto->sizeLabel)->toBe('6×6')
        ->and($dto->difficulty)->toBe('easy')
        ->and($dto->difficultyLabel)->toBe('Facile')
        ->and(strlen($dto->puzzle))->toBe(36)
        ->and(strlen($dto->solution))->toBe(36)
        ->and($dto->number)->toBeGreaterThanOrEqual(100_000_000)
        ->and($dto->number)->toBeLessThanOrEqual(GridReference::MAX_NUMBER)
        ->and($dto->reference)->toBe("6-easy-{$dto->number}");

    $sameGrid = $useCase->fromNumber(BinairoSize::Six, Difficulty::Easy, $dto->number);

    expect($sameGrid?->puzzle)->toBe($dto->puzzle)
        ->and($sameGrid?->solution)->toBe($dto->solution);
});

test('solves a valid 6x6 binairo grid and reports conflicts on invalid input', function () {
    $rules = new BinairoRules;
    $useCase = new SolveBinairoPuzzle($rules, new BinairoSolver($rules));

    $valid = $useCase->execute(
        '.1.11.1.1.0.00..01110.1..01.100.01.1',
        BinairoSize::Six,
    );

    expect($valid->status)->toBe('unique')
        ->and($valid->solution)->toBe('010110101001001101110010101010010101')
        ->and($valid->conflicts)->toBe([]);

    $invalid = $useCase->execute('000...'.str_repeat('.', 30), BinairoSize::Six);
    expect($invalid->status)->toBe('unsolvable')
        ->and($invalid->conflicts)->toBe([0, 1, 2]);
});
