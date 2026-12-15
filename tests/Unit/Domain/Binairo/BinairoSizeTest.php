<?php

use Domain\Binairo\ValueObjects\BinairoSize;

test('binairo sizes expose correct dimensions and halves', function (BinairoSize $size, int $half, int $total) {
    expect($size->half())->toBe($half)
        ->and($size->totalCells())->toBe($total)
        ->and($size->label())->toBe("{$size->value}×{$size->value}");
})->with([
    [BinairoSize::Six, 3, 36],
    [BinairoSize::Eight, 4, 64],
    [BinairoSize::Ten, 5, 100],
    [BinairoSize::Twelve, 6, 144],
]);
