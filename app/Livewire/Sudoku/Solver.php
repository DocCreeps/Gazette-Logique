<?php

declare(strict_types=1);

namespace App\Livewire\Sudoku;

use App\Livewire\Concerns\HandlesSolverResults;
use Application\Sudoku\UseCases\GetSudokuHint;
use Application\Sudoku\UseCases\SolveSudokuPuzzle;
use Application\Sudoku\UseCases\StartSudokuGame;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::app')]
#[Title('Solveur de Sudoku — La Gazette Logique')]
final class Solver extends Component
{
    use HandlesSolverResults;

    private const string SOLVER_EVENT = 'sudoku-solver';

    public function solveAll(string $gridString, SolveSudokuPuzzle $solvePuzzle): void
    {
        if ($this->rejectIfThrottled()) {
            return;
        }

        $result = $solvePuzzle->execute($gridString);

        $this->applySolveResult($result);
    }

    public function solveStep(
        string $currentGridString,
        SolveSudokuPuzzle $solvePuzzle,
        GetSudokuHint $getHint,
    ): void {
        if ($this->rejectIfThrottled()) {
            return;
        }

        $check = $solvePuzzle->execute($currentGridString);
        if ($this->finishStepIfNeeded($check, $currentGridString)) {
            return;
        }

        $hintDto = $getHint->execute($currentGridString);
        $this->applyStepHint($check->status, $hintDto);
    }

    public function loadSample(string $preset): void
    {
        $samples = [
            'easy' => '530070000600195000098000060800060003400803001700020006060000280000419005000080079',
            'hard' => '000000907000420180000705026100904000050000040000507009920108000034059000507000000',
            'expert' => '100007090030020008009600500005300900010080002600004000300000010040000007007000300',
        ];

        $grid = $samples[$preset] ?? $samples['easy'];
        $this->clearSolverResult();

        $this->dispatch('sudoku-solver-sample', grid: $grid);
    }

    public function playInGame(string $gridString, StartSudokuGame $startGame): void
    {
        if ($this->rejectIfThrottled()) {
            return;
        }

        $game = $startGame->fromCustomGrid($gridString);

        if ($game === null) {
            $this->rejectUnplayableGrid();

            return;
        }

        $this->redirectRoute('sudoku.game', ['grid' => $game->puzzle], navigate: true);
    }

    public function render(): View
    {
        return view('livewire.sudoku.solver');
    }
}
