<?php

declare(strict_types=1);

namespace App\Livewire\Sudoku;

use App\Livewire\Concerns\HoldsSoloGame;
use App\Support\DailyDateLabel;
use Application\Shared\Challenge;
use Application\Shared\DailyPuzzleStore;
use Application\Sudoku\DTOs\SudokuGameDTO;
use Application\Sudoku\UseCases\CountValidSudokuPlacements;
use Application\Sudoku\UseCases\GetSudokuHint;
use Application\Sudoku\UseCases\StartSudokuGame;
use Domain\Shared\ValueObjects\Difficulty;
use Domain\Shared\ValueObjects\GridReference;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::app')]
#[Title('Sudoku — La Gazette Logique')]
final class Game extends Component
{
    use HoldsSoloGame;

    public function mount(StartSudokuGame $startGame, DailyPuzzleStore $dailyPuzzles, ?string $ref = null): void
    {
        abort_if($this->isThrottled('mount', maxAttempts: 120), 429, 'Trop de requêtes : patientez quelques instants.');

        $this->dailyMode = request()->routeIs('sudoku.daily');

        if ($this->dailyMode) {
            $daily = $dailyPuzzles->sudoku();
            $this->dailyDate = DailyDateLabel::for($daily['date']);
            $this->applyGame(new SudokuGameDTO(
                puzzle: $daily['puzzle'],
                solution: $daily['solution'],
                difficulty: $daily['difficulty'],
                difficultyLabel: Difficulty::from($daily['difficulty'])->label(),
                cluesCount: $daily['clues_count'],
                number: $daily['number'],
            ));

            return;
        }

        if ($ref !== null) {
            // /sudoku/grille/hard-48213 : always the very same grid, computed from its number.
            $reference = GridReference::parseSudoku($ref);
            abort_if($reference === null, 404);

            $this->applyGame($startGame->fromNumber($reference->difficulty, $reference->number));
            $this->challenge = Challenge::parse($this->defi);

            return;
        }

        if ($this->grid !== '') {
            if ($this->isThrottled('custom-grid', maxAttempts: 15) || $this->isGloballyThrottled('custom-grid', maxAttempts: (int) config('gazette.limits.custom_grid_per_hour'))) {
                $this->errorMessage = 'Trop de grilles personnalisées analysées : patientez quelques instants.';
            } else {
                $custom = $startGame->fromCustomGrid($this->grid);
                if ($custom !== null) {
                    $this->applyGame($custom);
                    $this->challenge = Challenge::parse($this->defi);

                    return;
                }
                $this->errorMessage = 'La grille fournie est invalide ou ne possède pas une solution unique ; une nouvelle grille a été chargée.';
            }
        }

        $this->applyGame($startGame->execute(Difficulty::Easy));
    }

    public function startNewGame(string $difficulty, StartSudokuGame $startGame): void
    {
        if ($this->dailyMode) {
            return;
        }

        if ($this->isThrottled('start', maxAttempts: 20)) {
            $this->errorMessage = 'Trop de nouvelles grilles demandées : patientez quelques instants.';

            return;
        }

        $this->forgetCurrentGame();

        $level = Difficulty::tryFrom($difficulty) ?? Difficulty::Easy;
        $game = $startGame->execute($level);
        $this->applyGame($game);

        $this->dispatch(
            'sudoku-game-loaded',
            puzzle: $this->puzzle,
            solution: $this->solution,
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

    public function requestHint(string $currentGridString, GetSudokuHint $getHint, CountValidSudokuPlacements $placements): void
    {
        $this->grantHint(
            validPlacements: fn (): int => $placements->execute($this->puzzle, $currentGridString),
            computeHint: fn () => $getHint->execute($currentGridString),
            lockedMessage: sprintf(
                'Aucun indice disponible pour le moment : patientez %d s de jeu ou placez %d chiffres valides pour en débloquer un nouveau.',
                self::HINT_RECHARGE_SECONDS,
                self::HINT_RECHARGE_PLACEMENTS,
            ),
            noHintMessage: 'Aucun indice disponible : vérifiez vos doublons ou si la grille est terminée.',
            event: 'sudoku-hint-received',
        );
    }

    public function render(): View
    {
        return view('livewire.sudoku.game');
    }

    private function refUrl(): ?string
    {
        return $this->reference === null ? null : route('sudoku.grid', ['ref' => $this->reference]);
    }

    private function applyGame(SudokuGameDTO $game): void
    {
        $this->holdGame($game->puzzle, $game->solution, $game->difficulty, $game->difficultyLabel, $game->cluesCount, $game->number, $game->reference, $this->maxHintsFor($game->difficulty));
    }
}
