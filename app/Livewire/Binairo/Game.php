<?php

declare(strict_types=1);

namespace App\Livewire\Binairo;

use App\Livewire\Concerns\HoldsSoloGame;
use App\Support\DailyDateLabel;
use Application\Binairo\DTOs\BinairoGameDTO;
use Application\Binairo\UseCases\CountValidBinairoPlacements;
use Application\Binairo\UseCases\GetBinairoHint;
use Application\Binairo\UseCases\ResolveNumberedBinairoGame;
use Application\Binairo\UseCases\StartBinairoGame;
use Application\Shared\Challenge;
use Application\Shared\DailyPuzzleStore;
use Domain\Binairo\ValueObjects\BinairoSize;
use Domain\Shared\Exceptions\GenerationTimedOut;
use Domain\Shared\ValueObjects\Difficulty;
use Domain\Shared\ValueObjects\GridReference;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts::app')]
#[Title('Binairo — La Gazette Logique')]
final class Game extends Component
{
    use HoldsSoloGame;

    #[Url]
    public int $size = 6;

    #[Locked]
    public string $sizeLabel = '6×6';

    public function mount(StartBinairoGame $startGame, ResolveNumberedBinairoGame $numbered, DailyPuzzleStore $dailyPuzzles, ?string $ref = null): void
    {
        abort_if($this->isThrottled('mount', maxAttempts: 120), 429, 'Trop de requêtes : patientez quelques instants.');

        $this->dailyMode = request()->routeIs('binairo.daily');

        if ($this->dailyMode) {
            $daily = $dailyPuzzles->binairo();
            $this->dailyDate = DailyDateLabel::for($daily['date']);
            $this->applyGame(new BinairoGameDTO(
                puzzle: $daily['puzzle'],
                solution: $daily['solution'],
                size: $daily['size'],
                sizeLabel: $daily['size_label'],
                difficulty: $daily['difficulty'],
                difficultyLabel: Difficulty::from($daily['difficulty'])->label(),
                cluesCount: $daily['clues_count'],
                number: $daily['number'],
            ));

            return;
        }

        $boardSize = BinairoSize::tryFrom($this->size) ?? BinairoSize::Six;

        if ($ref !== null) {
            // /binairo/grille/6-easy-123 : always the same grid, regenerated deterministically from its seed.
            $reference = GridReference::parseBinairo($ref);
            abort_if($reference === null, 404);

            $game = $this->gameForReference($numbered, $reference);
            if ($game !== null) {
                $this->applyGame($game);
                $this->challenge = Challenge::parse($this->defi);
            }

            // Never replace a failed numbered reference with a different random grid.
            return;
        }

        if ($this->grid !== '') {
            if ($this->isThrottled('custom-grid', maxAttempts: 15) || $this->isGloballyThrottled('custom-grid', maxAttempts: (int) config('gazette.limits.custom_grid_per_hour'))) {
                $this->errorMessage = 'Trop de grilles personnalisées analysées : patientez quelques instants.';
            } else {
                $custom = $startGame->fromCustomGrid($this->grid, $boardSize);
                if ($custom !== null) {
                    $this->applyGame($custom);
                    $this->challenge = Challenge::parse($this->defi);

                    return;
                }
                $this->errorMessage = 'La grille Binairo fournie est invalide ou ne possède pas une solution unique ; une nouvelle grille a été chargée.';
            }
        }

        $this->loadRandomGame($startGame, $boardSize, Difficulty::Easy);
    }

    public function startNewGame(int $size, string $difficulty, StartBinairoGame $startGame): void
    {
        if ($this->dailyMode) {
            return;
        }

        if ($this->isThrottled('start', maxAttempts: 20)) {
            $this->errorMessage = 'Trop de nouvelles grilles demandées : patientez quelques instants.';

            return;
        }

        $this->forgetCurrentGame();

        $boardSize = BinairoSize::tryFrom($size) ?? BinairoSize::Six;
        $level = Difficulty::tryFrom($difficulty) ?? Difficulty::Easy;

        if (! $this->loadRandomGame($startGame, $boardSize, $level)) {
            return;
        }

        $this->dispatch(
            'binairo-game-loaded',
            puzzle: $this->puzzle,
            solution: $this->solution,
            size: $this->size,
            sizeLabel: $this->sizeLabel,
            difficulty: $this->difficulty,
            difficultyLabel: $this->difficultyLabel,
            cluesCount: $this->cluesCount,
            maxHints: $this->maxHints,
            hintsUsed: $this->hintsUsed,
            rechargeSeconds: self::HINT_RECHARGE_SECONDS,
            rechargePlacements: self::HINT_RECHARGE_PLACEMENTS,
            number: $this->number,
            refUrl: $this->refUrl(),
        );
    }

    /** Generate a numbered grid directly from its deterministic seed. */
    private function loadRandomGame(StartBinairoGame $startGame, BinairoSize $size, Difficulty $level): bool
    {
        try {
            $this->applyGame($startGame->execute($size, $level));

            return true;
        } catch (GenerationTimedOut) {
            $this->errorMessage = 'Cette grille met trop de temps à se préparer. Réessayez dans un instant ou choisissez une taille ou un niveau plus faciles.';

            return false;
        }
    }

    /**
     * The grid behind a reference. Grids already generated are served from the cache for free; generating a new one is
     * rate limited (per visitor and globally) to protect CPU resources.
     */
    private function gameForReference(ResolveNumberedBinairoGame $numbered, GridReference $reference): ?BinairoGameDTO
    {
        $cached = $numbered->cached($reference);
        if ($cached !== null) {
            return $cached;
        }

        if ($this->isThrottled('seed-generation', maxAttempts: 5)
            || $this->isThrottled('seed-generation-hourly', maxAttempts: (int) config('gazette.limits.seed_generation_per_ip_per_hour'), decaySeconds: 3600)
            || $this->isOverCpuBudget('seed-generation', (int) config('gazette.limits.seed_generation_budget_ms'))) {
            $this->errorMessage = 'Trop de nouvelles grilles à préparer : patientez quelques instants puis réessayez.';

            return null;
        }

        $startedAt = hrtime(true);
        try {
            $game = $numbered->generate($reference);
        } finally {
            $this->chargeCpuBudget('seed-generation', $startedAt, (int) config('gazette.limits.seed_generation_window_seconds'));
        }

        if ($game === null) {
            $this->errorMessage = 'Cette grille n’a pas pu être préparée dans le temps imparti. Réessayez dans quelques instants.';
        }

        return $game;
    }

    private function refUrl(): ?string
    {
        return $this->reference === null ? null : route('binairo.grid', ['ref' => $this->reference]);
    }

    public function requestHint(string $currentGridString, GetBinairoHint $getHint, CountValidBinairoPlacements $placements): void
    {
        $boardSize = BinairoSize::tryFrom($this->size) ?? BinairoSize::Six;

        $this->grantHint(
            validPlacements: fn (): int => $placements->execute($this->puzzle, $currentGridString, $boardSize),
            computeHint: fn () => $getHint->execute($currentGridString, $boardSize),
            lockedMessage: sprintf(
                'Aucun indice disponible : patientez %d s de jeu ou placez %d chiffres valides.',
                self::HINT_RECHARGE_SECONDS,
                self::HINT_RECHARGE_PLACEMENTS,
            ),
            noHintMessage: 'Aucun indice disponible : vérifiez vos erreurs ou si la grille est terminée.',
            event: 'binairo-hint-received',
        );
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
        return view('livewire.binairo.game');
    }

    private function applyGame(BinairoGameDTO $game): void
    {
        $this->holdGame($game->puzzle, $game->solution, $game->difficulty, $game->difficultyLabel, $game->cluesCount, $game->number, $game->reference, $this->maxHintsFor($game->difficulty, $game->size));
        $this->size = $game->size;
        $this->sizeLabel = $game->sizeLabel;
    }
}
