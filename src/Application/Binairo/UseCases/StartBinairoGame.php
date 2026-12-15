<?php

declare(strict_types=1);

namespace Application\Binairo\UseCases;

use Application\Binairo\DTOs\BinairoGameDTO;
use Domain\Binairo\Services\BinairoGenerator;
use Domain\Binairo\Services\BinairoRules;
use Domain\Binairo\Services\BinairoSolver;
use Domain\Binairo\ValueObjects\BinairoGrid;
use Domain\Binairo\ValueObjects\BinairoSize;
use Domain\Binairo\ValueObjects\BinairoSolveStatus;
use Domain\Binairo\ValueObjects\GeneratedBinairo;
use Domain\Shared\Exceptions\GenerationTimedOut;
use Domain\Shared\ValueObjects\Difficulty;
use Domain\Shared\ValueObjects\GridReference;
use InvalidArgumentException;

/**
 * Starts a Binairo game from a deterministic seed or a custom grid.
 */
final class StartBinairoGame
{
    public function __construct(
        private readonly BinairoGenerator $generator,
        private readonly BinairoSolver $solver,
        private readonly BinairoRules $rules,
    ) {}

    /** Seconds a request may spend generating a grid before giving up (a 12×12 expert grid can take ~10 s). */
    private const float GENERATION_BUDGET_SECONDS = 4.0;

    private const int MIN_RANDOM_SEED = 100_000_000;

    /**
     * Every new game receives a fresh random seed. The seed is the grid identity:
     * the same size, difficulty and seed always reproduce the same puzzle.
     *
     * @throws GenerationTimedOut when generation exceeds the request budget
     */
    public function execute(BinairoSize $size, Difficulty $difficulty): BinairoGameDTO
    {
        $seed = random_int(self::MIN_RANDOM_SEED, GridReference::MAX_NUMBER);

        return $this->toDto($this->generateNumbered(
            $size,
            $difficulty,
            $seed,
            self::GENERATION_BUDGET_SECONDS,
        ));
    }

    /**
     * The grid with this seed, always the same one. Null means it could not be generated within the time budget.
     */
    public function fromNumber(BinairoSize $size, Difficulty $difficulty, int $number, float $budgetSeconds = self::GENERATION_BUDGET_SECONDS): ?BinairoGameDTO
    {
        $reference = GridReference::binairo($size, $difficulty, $number);
        try {
            return $this->toDto($this->generateNumbered($size, $difficulty, $reference->number, $budgetSeconds));
        } catch (GenerationTimedOut) {
            return null;
        }
    }

    /** @throws GenerationTimedOut */
    private function generateNumbered(BinairoSize $size, Difficulty $difficulty, int $number, float $budgetSeconds): GeneratedBinairo
    {
        $reference = GridReference::binairo($size, $difficulty, $number);

        return $this->generator->generate($size, $difficulty, $reference->randomizer(), microtime(true) + $budgetSeconds)
            ->withNumber($reference->number);
    }

    private function toDto(GeneratedBinairo $puzzle): BinairoGameDTO
    {
        return new BinairoGameDTO(
            puzzle: $puzzle->puzzle->toString(),
            solution: $puzzle->solution->toString(),
            size: $puzzle->size->value,
            sizeLabel: $puzzle->size->label(),
            difficulty: $puzzle->difficulty->value,
            difficultyLabel: $puzzle->difficulty->label(),
            cluesCount: $puzzle->cluesCount,
            number: $puzzle->number,
            reference: $puzzle->number === null ? null : GridReference::binairo($puzzle->size, $puzzle->difficulty, $puzzle->number)->toString(),
        );
    }

    public function fromCustomGrid(string $gridString, BinairoSize $size): ?BinairoGameDTO
    {
        try {
            $grid = BinairoGrid::fromString($gridString, $size);
        } catch (InvalidArgumentException) {
            return null;
        }

        if ($this->rules->hasConflicts($grid)) {
            return null;
        }

        $result = $this->solver->solveUserGrid($grid);
        if ($result->status !== BinairoSolveStatus::Unique || $result->solution === null) {
            return null;
        }

        return new BinairoGameDTO(
            puzzle: $grid->toString(),
            solution: $result->solution->toString(),
            size: $size->value,
            sizeLabel: $size->label(),
            difficulty: 'custom',
            difficultyLabel: 'Personnalisée',
            cluesCount: $grid->filledCount(),
        );
    }
}
