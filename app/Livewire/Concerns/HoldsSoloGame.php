<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use Application\Shared\DTOs\HintDTO;
use Carbon\CarbonImmutable;
use Closure;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;

/**
 * State and flows shared by the Sudoku and Binairo solo components: the game being played (server-owned, locked against
 * client tampering), the shared-challenge banner, and the throttled, progressively unlocked hint flow.
 * Each component keeps what is specific to its game (grid size, how a game is started, the hint use case).
 */
trait HoldsSoloGame
{
    use ProgressiveHints;
    use ThrottlesActions;

    #[Locked]
    public string $puzzle = '';

    #[Locked]
    public string $solution = '';

    #[Locked]
    public string $difficulty = 'easy';

    #[Locked]
    public string $difficultyLabel = 'Facile';

    #[Locked]
    public int $cluesCount = 0;

    #[Locked]
    public int $maxHints = 2;

    #[Locked]
    public int $hintsUsed = 0;

    #[Locked]
    public int $startedAt = 0;

    #[Locked]
    public bool $dailyMode = false;

    #[Locked]
    public string $dailyDate = '';

    #[Url]
    public string $grid = '';

    /** Score to beat, carried by a shared grid link (?defi=seconds-errors-hints-difficulty). */
    #[Url]
    public string $defi = '';

    /**
     * @var array{seconds: int, errors: int, hints: int, difficulty: string, difficultyLabel: string}|null
     */
    #[Locked]
    public ?array $challenge = null;

    /**
     * @var array<string, mixed>|null
     */
    #[Locked]
    public ?array $hint = null;

    #[Locked]
    public ?string $errorMessage = null;

    /** Permanent grid number (see GridReference), null for custom and daily grids. */
    #[Locked]
    public ?int $number = null;

    /** Short reference, the grid's address (e.g. "hard-48213" or "6-easy-123"), null for custom and daily grids. */
    #[Locked]
    public ?string $reference = null;

    /** Loads a game into the component. The daily grid is the same for everyone: its solution stays on the server. */
    private function holdGame(string $puzzle, string $solution, string $difficulty, string $difficultyLabel, int $cluesCount, ?int $number, ?string $reference, int $maxHints): void
    {
        $this->puzzle = $puzzle;
        $this->solution = $this->dailyMode ? '' : $solution;
        $this->difficulty = $difficulty;
        $this->difficultyLabel = $difficultyLabel;
        $this->cluesCount = $cluesCount;
        $this->number = $number;
        // The daily grid has no shareable address: everybody gets it from the daily page.
        $this->reference = $this->dailyMode ? null : $reference;
        $this->maxHints = $maxHints;
        $this->hintsUsed = 0;
        $this->startedAt = CarbonImmutable::now()->timestamp;
        $this->hint = null;
    }

    /** Clears everything tied to the previous grid before a brand new one is dealt. */
    private function forgetCurrentGame(): void
    {
        $this->errorMessage = null;
        $this->grid = '';
        $this->defi = '';
        $this->challenge = null;
        $this->hint = null;
    }

    /**
     * The hint flow: rate limit, per-grid quota, progressive unlocking, then the game-specific computation.
     *
     * @param  Closure(): int  $validPlacements  how many cells the player placed without breaking a rule
     * @param  Closure(): ?HintDTO  $computeHint
     */
    private function grantHint(Closure $validPlacements, Closure $computeHint, string $lockedMessage, string $noHintMessage, string $event): void
    {
        if ($this->isThrottled('hint', maxAttempts: 60)) {
            $this->refuseHint('Trop de demandes d’indice : patientez quelques instants.');

            return;
        }

        if ($this->hintsUsed >= $this->maxHints) {
            $this->refuseHint(sprintf('Nombre maximum d’indices atteint (%d/%d) pour cette grille.', $this->hintsUsed, $this->maxHints));

            return;
        }

        if ($this->remainingHints($validPlacements()) <= 0) {
            $this->refuseHint($lockedMessage);

            return;
        }

        $hint = $computeHint();
        if ($hint === null) {
            $this->refuseHint($noHintMessage);

            return;
        }

        $this->errorMessage = null;
        $this->hintsUsed++;
        $this->hint = $hint->toArray();

        $this->dispatch($event, hint: $this->hint, hintsUsed: $this->hintsUsed);
    }

    private function refuseHint(string $message): void
    {
        $this->hint = null;
        $this->errorMessage = $message;
    }
}
