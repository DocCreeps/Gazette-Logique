<?php

declare(strict_types=1);

namespace Domain\Shared\Exceptions;

use RuntimeException;

/**
 * A generation did not finish before its deadline. The partial work is discarded: a generation either completes with
 * exactly the grid an unlimited run would have produced, or fails.
 */
final class GenerationTimedOut extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Puzzle generation exceeded its time budget.');
    }
}
