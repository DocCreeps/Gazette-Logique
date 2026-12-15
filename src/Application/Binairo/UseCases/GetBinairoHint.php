<?php

declare(strict_types=1);

namespace Application\Binairo\UseCases;

use Application\Binairo\DTOs\BinairoHintDTO;
use Domain\Binairo\Services\BinairoHintFinder;
use Domain\Binairo\ValueObjects\BinairoCoordinate;
use Domain\Binairo\ValueObjects\BinairoGrid;
use Domain\Binairo\ValueObjects\BinairoSize;
use InvalidArgumentException;

/**
 * Finds the next logical Binairo step with explanation.
 */
final class GetBinairoHint
{
    public function __construct(
        private readonly BinairoHintFinder $hintFinder,
    ) {}

    public function execute(string $gridString, BinairoSize $size): ?BinairoHintDTO
    {
        try {
            $grid = BinairoGrid::fromString($gridString, $size);
        } catch (InvalidArgumentException) {
            return null;
        }

        $hint = $this->hintFinder->findHint($grid);

        if ($hint === null) {
            return null;
        }

        return new BinairoHintDTO(
            row: $hint->coordinate->row,
            col: $hint->coordinate->col,
            index: $hint->coordinate->toIndex(),
            digit: $hint->digit,
            technique: $hint->technique->value,
            techniqueLabel: $hint->technique->label(),
            explanation: $hint->explanation,
            highlightIndices: array_map(
                static fn (BinairoCoordinate $coord): int => $coord->toIndex(),
                $hint->highlightCoordinates,
            ),
        );
    }
}
