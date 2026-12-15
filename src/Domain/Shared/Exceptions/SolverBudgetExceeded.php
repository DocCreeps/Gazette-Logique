<?php

declare(strict_types=1);

namespace Domain\Shared\Exceptions;

use RuntimeException;

/**
 * Thrown when a solver explores more search nodes than its budget allows (adversarial or pathological grids).
 */
final class SolverBudgetExceeded extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Solver search budget exceeded.');
    }
}
