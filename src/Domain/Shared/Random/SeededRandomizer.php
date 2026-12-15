<?php

declare(strict_types=1);

namespace Domain\Shared\Random;

use InvalidArgumentException;

/**
 * Deterministic randomness: the same key always yields the same sequence, on every machine and PHP version.
 *
 * The stream is SHA-256 in counter mode (sha256(key#0), sha256(key#1), …) consumed 32 bits at a time, and the
 * algorithms below (rejection sampling, descending Fisher–Yates) are fixed on purpose: grid numbers are shared as
 * links, so this behaviour must never change. If it has to, bump GridReference::VERSION.
 */
final class SeededRandomizer implements Randomizer
{
    private int $counter = 0;

    private string $buffer = '';

    public function __construct(private readonly string $key) {}

    public function int(int $min, int $max): int
    {
        if ($max < $min) {
            throw new InvalidArgumentException('max must be greater than or equal to min.');
        }

        $span = $max - $min + 1;
        if ($span > 4294967296) {
            throw new InvalidArgumentException('Range too large for a 32-bit draw.');
        }
        if ($span === 1) {
            return $min;
        }

        $limit = intdiv(4294967296, $span) * $span;
        do {
            $value = $this->nextUint32();
        } while ($value >= $limit);

        return $min + $value % $span;
    }

    public function shuffle(array $items): array
    {
        $items = array_values($items);

        for ($i = count($items) - 1; $i > 0; $i--) {
            $j = $this->int(0, $i);
            [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
        }

        return $items;
    }

    private function nextUint32(): int
    {
        if (strlen($this->buffer) < 4) {
            $this->buffer .= hash('sha256', $this->key.'#'.$this->counter++, true);
        }

        $chunk = substr($this->buffer, 0, 4);
        $this->buffer = substr($this->buffer, 4);

        /** @var array{1: int} $unpacked */
        $unpacked = unpack('N', $chunk);

        return $unpacked[1];
    }
}
