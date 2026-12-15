<?php

declare(strict_types=1);

namespace Domain\Shared\Random;

/**
 * Source of randomness used by the puzzle generators. Production uses SecureRandomizer; a SeededRandomizer makes a
 * generation reproducible, which is what gives a grid its permanent number.
 */
interface Randomizer
{
    /** Uniform integer in [$min, $max] (inclusive). */
    public function int(int $min, int $max): int;

    /**
     * @template T
     *
     * @param  array<array-key, T>  $items
     * @return list<T>
     */
    public function shuffle(array $items): array;
}
