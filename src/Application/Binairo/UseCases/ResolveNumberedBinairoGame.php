<?php

declare(strict_types=1);

namespace Application\Binairo\UseCases;

use Application\Binairo\BinairoGameCache;
use Application\Binairo\DTOs\BinairoGameDTO;
use Domain\Binairo\ValueObjects\BinairoSize;
use Domain\Shared\ValueObjects\GridReference;

/**
 * The grid behind a numbered Binairo reference. A grid already generated is served from the cache for free; generating
 * a new one is CPU-bound, so callers check `cached()` first and only call `generate()` once they are allowed to spend CPU.
 */
final readonly class ResolveNumberedBinairoGame
{
    public function __construct(
        private BinairoGameCache $cache,
        private StartBinairoGame $startGame,
    ) {}

    public function cached(GridReference $reference): ?BinairoGameDTO
    {
        return $this->cache->get($reference);
    }

    /** @return BinairoGameDTO|null null when the grid could not be generated within the time budget */
    public function generate(GridReference $reference): ?BinairoGameDTO
    {
        $game = $this->startGame->fromNumber($reference->size ?? BinairoSize::Six, $reference->difficulty, $reference->number);
        if ($game !== null) {
            $this->cache->put($reference, $game);
        }

        return $game;
    }
}
