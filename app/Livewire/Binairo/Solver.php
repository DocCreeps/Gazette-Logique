<?php

declare(strict_types=1);

namespace App\Livewire\Binairo;

use App\Livewire\Concerns\HandlesSolverResults;
use Application\Binairo\UseCases\GetBinairoHint;
use Application\Binairo\UseCases\SolveBinairoPuzzle;
use Application\Binairo\UseCases\StartBinairoGame;
use Domain\Binairo\ValueObjects\BinairoSize;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class Solver extends Component
{
    use HandlesSolverResults;

    private const string SOLVER_EVENT = 'binairo-solver';

    #[Locked]
    public int $size = 6;

    public function changeSize(int $size): void
    {
        $boardSize = BinairoSize::tryFrom($size) ?? BinairoSize::Six;
        $this->size = $boardSize->value;
        $this->clearSolverResult();

        $this->dispatch('binairo-solver-resized', size: $this->size);
    }

    public function solveAll(string $gridString, SolveBinairoPuzzle $solvePuzzle): void
    {
        if ($this->rejectIfThrottled()) {
            return;
        }

        $boardSize = $this->boardSize();
        $result = $solvePuzzle->execute($gridString, $boardSize);

        $this->applySolveResult($result);
    }

    public function solveStep(
        string $currentGridString,
        SolveBinairoPuzzle $solvePuzzle,
        GetBinairoHint $getHint,
    ): void {
        if ($this->rejectIfThrottled()) {
            return;
        }

        $boardSize = $this->boardSize();
        $check = $solvePuzzle->execute($currentGridString, $boardSize);

        if ($this->finishStepIfNeeded($check, $currentGridString)) {
            return;
        }

        $hintDto = $getHint->execute($currentGridString, $boardSize);
        $this->applyStepHint($check->status, $hintDto);
    }

    public function loadSample(int $size): void
    {
        $samples = [
            6 => '.1.11.1.1.0.00..01110.1..01.100.01.1',
            8 => '.0.10...1...1..101100.0.1..1.0.00.0.1..1.0.101011..0...0...00.1.',
        ];

        $boardSize = isset($samples[$size]) ? BinairoSize::from($size) : BinairoSize::Six;
        $this->size = $boardSize->value;
        $this->clearSolverResult();

        $this->dispatch('binairo-solver-sample', size: $this->size, grid: $samples[$this->size]);
    }

    public function playInGame(string $gridString, StartBinairoGame $startGame): void
    {
        if ($this->rejectIfThrottled()) {
            return;
        }

        $boardSize = $this->boardSize();
        $game = $startGame->fromCustomGrid($gridString, $boardSize);

        if ($game === null) {
            $this->rejectUnplayableGrid();

            return;
        }

        $this->redirectRoute('binairo.game', ['grid' => $game->puzzle, 'size' => $this->size], navigate: true);
    }

    /**
     * @return list<array{value: int, label: string}>
     */
    public function sizes(): array
    {
        return BinairoSize::options();
    }

    public function render(): View
    {
        return view('livewire.binairo.solver');
    }

    private function boardSize(): BinairoSize
    {
        return BinairoSize::tryFrom($this->size) ?? BinairoSize::Six;
    }
}
