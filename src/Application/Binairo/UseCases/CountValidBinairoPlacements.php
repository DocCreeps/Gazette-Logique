<?php

declare(strict_types=1);

namespace Application\Binairo\UseCases;

use Domain\Binairo\Services\BinairoRules;
use Domain\Binairo\ValueObjects\BinairoGrid;
use Domain\Binairo\ValueObjects\BinairoSize;
use InvalidArgumentException;

/** How many cells the player filled without breaking a rule: the currency that unlocks progressive hints. */
final readonly class CountValidBinairoPlacements
{
    public function __construct(private BinairoRules $rules) {}

    public function execute(string $puzzle, string $currentGrid, BinairoSize $size): int
    {
        try {
            $current = BinairoGrid::fromString($currentGrid, $size);
        } catch (InvalidArgumentException) {
            return 0;
        }

        $conflicts = array_flip($this->rules->conflictsFor($current));
        $currentCells = $current->toFlatArray();
        $total = $size->totalCells();
        $puzzleCells = str_split(str_pad($puzzle, $total, '.'));
        $count = 0;

        for ($i = 0; $i < $total; $i++) {
            if (($puzzleCells[$i] ?? '.') === '.' && $currentCells[$i] !== BinairoGrid::EMPTY && ! isset($conflicts[$i])) {
                $count++;
            }
        }

        return $count;
    }
}
