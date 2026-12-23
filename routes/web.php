<?php

use App\Http\Controllers\VersusController;
use App\Livewire\Binairo\Game as BinairoGame;
use App\Livewire\Solver\Hub;
use App\Livewire\Sudoku\Game as SudokuGame;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

Route::get('/sudoku', SudokuGame::class)->name('sudoku.game');
Route::get('/sudoku/grille/{ref}', SudokuGame::class)->name('sudoku.grid');
Route::view('/sudoku/du-jour', 'daily.sudoku')->name('sudoku.daily');
Route::get('/binairo', BinairoGame::class)->name('binairo.game');
Route::get('/binairo/grille/{ref}', BinairoGame::class)->name('binairo.grid');
Route::view('/binairo/du-jour', 'daily.binairo')->name('binairo.daily');
Route::view('/statistiques', 'stats.index')->name('stats');
Route::view('/mentions-legales', 'legal.mentions')->name('legal.mentions');
Route::view('/confidentialite', 'legal.privacy')->name('legal.privacy');
Route::get('/solveur', Hub::class)->name('solver');
Route::redirect('/sudoku/solveur', '/solveur');

Route::prefix('versus')->name('versus.')->controller(VersusController::class)->group(function (): void {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'create')->middleware('throttle:versus-create')->name('create');
    Route::get('/{code}', 'show')->where('code', '[A-Za-z0-9]{12}')->name('room');
    Route::post('/{code}/join', 'join')->where('code', '[A-Za-z0-9]{12}')->middleware('throttle:versus-join')->name('join');
    Route::get('/{code}/state', 'state')->where('code', '[A-Za-z0-9]{12}')->middleware('throttle:versus-state')->name('state');
    Route::post('/{code}/ready', 'ready')->where('code', '[A-Za-z0-9]{12}')->middleware('throttle:versus-ready')->name('ready');
    Route::post('/{code}/start', 'start')->where('code', '[A-Za-z0-9]{12}')->middleware('throttle:versus-start')->name('start');
    Route::post('/{code}/progress', 'progress')->where('code', '[A-Za-z0-9]{12}')->middleware('throttle:versus-progress')->name('progress');
    Route::post('/{code}/hint', 'hint')->where('code', '[A-Za-z0-9]{12}')->middleware('throttle:versus-hint')->name('hint');
    Route::post('/{code}/resume', 'resume')->where('code', '[A-Za-z0-9]{12}')->middleware('throttle:versus-resume')->name('resume');
    Route::post('/{code}/rematch', 'rematch')->where('code', '[A-Za-z0-9]{12}')->middleware('throttle:versus-rematch')->name('rematch');
    Route::post('/{code}/rematch/join', 'rematchJoin')->where('code', '[A-Za-z0-9]{12}')->middleware('throttle:versus-rematch-join')->name('rematch.join');
});
