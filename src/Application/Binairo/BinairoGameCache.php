<?php

declare(strict_types=1);

namespace Application\Binairo;

use Application\Binairo\DTOs\BinairoGameDTO;
use Domain\Shared\ValueObjects\GridReference;

/** Port: remembers the Binairo grids already generated for a reference (generation is deterministic but slow). */
interface BinairoGameCache
{
    public function get(GridReference $reference): ?BinairoGameDTO;

    public function put(GridReference $reference, BinairoGameDTO $game): void;
}
