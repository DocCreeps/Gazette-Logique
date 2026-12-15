<?php

declare(strict_types=1);

namespace Infrastructure\Binairo;

use Application\Binairo\BinairoGameCache;
use Application\Binairo\DTOs\BinairoGameDTO;
use Domain\Shared\ValueObjects\GridReference;
use Illuminate\Support\Facades\Cache;

/**
 * Generated grids expire: an attacker enumerating references can no longer grow the cache without bound.
 * Grids are stored as plain arrays, never as objects: `cache.serializable_classes` is false, so a cached object comes
 * back as __PHP_Incomplete_Class (and would be regenerated on every visit). Like the Versus rooms, the cached format
 * does not depend on class definitions, and anything that is not a well-formed array is treated as a cache miss.
 */
final readonly class LaravelBinairoGameCache implements BinairoGameCache
{
    public function __construct(private int $ttlDays) {}

    public function get(GridReference $reference): ?BinairoGameDTO
    {
        $cached = Cache::store(config('gazette.cache_store'))->get($this->key($reference));

        return is_array($cached) ? $this->hydrate($cached) : null;
    }

    public function put(GridReference $reference, BinairoGameDTO $game): void
    {
        Cache::store(config('gazette.cache_store'))->put($this->key($reference), $this->dehydrate($game), now()->addDays($this->ttlDays));
    }

    private function key(GridReference $reference): string
    {
        return 'grid:'.$reference->seedKey();
    }

    /** @return array{puzzle: string, solution: string, size: int, size_label: string, difficulty: string, difficulty_label: string, clues_count: int, number: int|null, reference: string|null} */
    private function dehydrate(BinairoGameDTO $game): array
    {
        return [
            'puzzle' => $game->puzzle,
            'solution' => $game->solution,
            'size' => $game->size,
            'size_label' => $game->sizeLabel,
            'difficulty' => $game->difficulty,
            'difficulty_label' => $game->difficultyLabel,
            'clues_count' => $game->cluesCount,
            'number' => $game->number,
            'reference' => $game->reference,
        ];
    }

    /** @param array<mixed> $data */
    private function hydrate(array $data): ?BinairoGameDTO
    {
        $number = $data['number'] ?? null;
        $reference = $data['reference'] ?? null;

        if (! is_string($data['puzzle'] ?? null) || ! is_string($data['solution'] ?? null)
            || ! is_int($data['size'] ?? null) || ! is_string($data['size_label'] ?? null)
            || ! is_string($data['difficulty'] ?? null) || ! is_string($data['difficulty_label'] ?? null)
            || ! is_int($data['clues_count'] ?? null)
            || ($number !== null && ! is_int($number)) || ($reference !== null && ! is_string($reference))) {
            return null;
        }

        return new BinairoGameDTO(
            $data['puzzle'], $data['solution'], $data['size'], $data['size_label'],
            $data['difficulty'], $data['difficulty_label'], $data['clues_count'], $number, $reference,
        );
    }
}
