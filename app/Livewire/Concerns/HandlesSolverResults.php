<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use Application\Shared\DTOs\HintDTO;
use Application\Shared\DTOs\SolveResultDTO;
use Livewire\Attributes\Locked;

trait HandlesSolverResults
{
    use ThrottlesActions;

    #[Locked]
    public ?string $status = null;

    #[Locked]
    public string $statusMessage = '';

    #[Locked]
    public ?string $solvedGrid = null;

    /** @var list<int> */
    #[Locked]
    public array $conflicts = [];

    /** @var array<string, mixed>|null */
    #[Locked]
    public ?array $stepHint = null;

    private function clearSolverResult(): void
    {
        $this->status = null;
        $this->statusMessage = '';
        $this->solvedGrid = null;
        $this->conflicts = [];
        $this->stepHint = null;
    }

    private function applySolveResult(SolveResultDTO $result): void
    {
        $this->status = $result->status;
        $this->statusMessage = $result->statusLabel;
        $this->solvedGrid = $result->solution;
        $this->conflicts = $result->conflicts;
        $this->stepHint = null;
        $this->dispatchSolverUpdate($this->solvedGrid, $this->conflicts);
    }

    private function finishStepIfNeeded(SolveResultDTO $check, string $grid): bool
    {
        if ($check->solution === null) {
            $this->applySolveResult($check);

            return true;
        }

        if (preg_replace('/\s+/', '', $grid) !== $check->solution) {
            return false;
        }

        $this->clearSolverResult();
        $this->status = $check->status;
        $this->statusMessage = 'La grille est déjà entièrement résolue !';
        $this->solvedGrid = $check->solution;
        $this->dispatchSolverUpdate($this->solvedGrid, []);

        return true;
    }

    private function applyStepHint(string $status, ?HintDTO $hint): void
    {
        $this->clearSolverResult();
        $this->status = $status;
        if ($hint === null) {
            $this->statusMessage = 'Aucun indice disponible pour cette grille.';
            $this->dispatchSolverUpdate(null, []);

            return;
        }

        $this->statusMessage = sprintf('%s : %s', $hint->techniqueLabel, $hint->explanation);
        $this->stepHint = $hint->toArray();
        unset($this->stepHint['technique']);

        $this->dispatch(self::SOLVER_EVENT.'-step', hint: $this->stepHint, status: $this->status, statusMessage: $this->statusMessage);
    }

    private function rejectUnplayableGrid(): void
    {
        $this->clearSolverResult();
        $this->status = 'unsolvable';
        $this->statusMessage = 'Cette grille doit être valide et posséder une solution unique pour être jouée.';
        $this->dispatchSolverUpdate(null, []);
    }

    private function rejectIfThrottled(): bool
    {
        $throttled = $this->isThrottled('solve', maxAttempts: 60)
            || $this->isGloballyThrottled('solve', maxAttempts: (int) config('gazette.limits.solve_per_hour'));

        if (! $throttled) {
            return false;
        }

        $this->clearSolverResult();
        $this->status = 'unsolvable';
        $this->statusMessage = 'Trop de requêtes : patientez quelques instants avant de réessayer.';
        $this->dispatchSolverUpdate(null, []);

        return true;
    }

    /** @param list<int> $conflicts */
    private function dispatchSolverUpdate(?string $solution, array $conflicts): void
    {
        $this->dispatch(
            self::SOLVER_EVENT.'-updated',
            status: $this->status,
            statusMessage: $this->statusMessage,
            solvedGrid: $solution,
            conflicts: $conflicts,
        );
    }
}
