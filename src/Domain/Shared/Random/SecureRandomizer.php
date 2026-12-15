<?php

declare(strict_types=1);

namespace Domain\Shared\Random;

/**
 * Cryptographically secure, non-reproducible randomness (random_int).
 */
final class SecureRandomizer implements Randomizer
{
    public function int(int $min, int $max): int
    {
        return random_int($min, $max);
    }

    public function shuffle(array $items): array
    {
        $items = array_values($items);

        for ($i = count($items) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
        }

        return $items;
    }
}
