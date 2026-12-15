<?php

declare(strict_types=1);

namespace Domain\Shared\ValueObjects;

/**
 * The two games of the site. The backing value is what crosses the boundaries (HTTP input, cached rooms, JSON sent to
 * the browser, seeds): it must never change, or existing links, cached rooms and daily grids would change with it.
 */
enum GameMode: string
{
    case Sudoku = 'sudoku';
    case Binairo = 'binairo';
}
