<?php

use App\Livewire\Binairo\Game as BinairoGame;
use App\Livewire\Binairo\Solver as BinairoSolver;
use App\Livewire\Sudoku\Game as SudokuGame;
use App\Livewire\Sudoku\Solver as SudokuSolver;
use Livewire\Livewire;

test('sudoku game state cannot be rewritten from the client', function (string $property, mixed $value) {
    expect(fn () => Livewire::test(SudokuGame::class)->set($property, $value))->toThrow(Exception::class);
})->with([
    'hint quota' => ['hintsUsed', 0],
    'max hints' => ['maxHints', 99],
    'timer' => ['startedAt', 0],
    'solution' => ['solution', '534678912672195348198342567859761423426853791713924856961537284287419635345286179'],
    'puzzle' => ['puzzle', ''],
]);

test('binairo game state cannot be rewritten from the client', function (string $property, mixed $value) {
    expect(fn () => Livewire::test(BinairoGame::class)->set($property, $value))->toThrow(Exception::class);
})->with([
    'hint quota' => ['hintsUsed', 0],
    'max hints' => ['maxHints', 99],
    'timer' => ['startedAt', 0],
    'solution' => ['solution', ''],
]);

test('solver results cannot be forged from the client', function () {
    expect(fn () => Livewire::test(SudokuSolver::class)->set('status', 'unique'))->toThrow(Exception::class);
    expect(fn () => Livewire::test(BinairoSolver::class)->set('size', 7))->toThrow(Exception::class);
});

test('binairo game survives a tampered url size', function () {
    $puzzle = '.1.11.1.1.0.00..01110.1..01.100.01.1';

    Livewire::withQueryParams(['size' => 7])
        ->test(BinairoGame::class)
        ->assertSet('size', 6)
        ->call('requestHint', $puzzle)
        ->assertHasNoErrors();
});
