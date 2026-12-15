<?php

use App\Livewire\Binairo\Game as BinairoGame;
use Application\Binairo\DTOs\BinairoGameDTO;
use Domain\Binairo\ValueObjects\BinairoSize;
use Domain\Shared\ValueObjects\Difficulty;
use Domain\Shared\ValueObjects\GridReference;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Infrastructure\Binairo\LaravelBinairoGameCache;
use Livewire\Livewire;

/**
 * Selects the cache store used for grids. The `file` store really serializes (unlike `array`) and applies
 * `cache.serializable_classes`, so it is the one that reproduces what happens in production. It writes to a throwaway
 * directory that dropCacheDirectory() removes.
 */
function useCacheStore(string $store): ?string
{
    config(['gazette.cache_store' => $store]);
    if ($store !== 'file') {
        return null;
    }

    $directory = sys_get_temp_dir().'/gazette-cache-'.bin2hex(random_bytes(4));
    mkdir($directory);
    config(['cache.stores.file.path' => $directory]);
    Cache::forgetDriver('file');

    return $directory;
}

function dropCacheDirectory(?string $directory): void
{
    Cache::forgetDriver('file');
    if ($directory !== null) {
        File::deleteDirectory($directory);
    }
}

function cachedBinairoGame(): BinairoGameDTO
{
    return new BinairoGameDTO('0'.str_repeat('.', 35), str_repeat('0', 36), 6, '6×6', 'easy', 'Facile', 1, 4242, '6-easy-4242');
}

test('a generated binairo grid survives the cache round trip', function (string $store) {
    $directory = useCacheStore($store);

    try {
        $cache = new LaravelBinairoGameCache(30);
        $reference = GridReference::binairo(BinairoSize::Six, Difficulty::Easy, 4242);

        expect($cache->get($reference))->toBeNull();

        $cache->put($reference, cachedBinairoGame());

        expect($cache->get($reference))->toEqual(cachedBinairoGame());
    } finally {
        dropCacheDirectory($directory);
    }
})->with(['array', 'file']);

test('a legacy or malformed cache entry is a miss that the next put repairs', function () {
    $directory = useCacheStore('file');

    try {
        $cache = new LaravelBinairoGameCache(30);
        $reference = GridReference::binairo(BinairoSize::Six, Difficulty::Easy, 4242);
        $key = 'grid:'.$reference->seedKey();

        // An object written by an older version comes back as __PHP_Incomplete_Class: it must be ignored, not trusted.
        Cache::store('file')->put($key, cachedBinairoGame(), 60);
        expect($cache->get($reference))->toBeNull();

        Cache::store('file')->put($key, ['puzzle' => 123], 60);
        expect($cache->get($reference))->toBeNull();

        $cache->put($reference, cachedBinairoGame());
        expect($cache->get($reference))->toEqual(cachedBinairoGame());
    } finally {
        dropCacheDirectory($directory);
    }
});

test('a numbered binairo grid is generated once and then served from the cache', function (string $store) {
    $directory = useCacheStore($store);

    try {
        // 1 ms: the first generation uses up the whole shared CPU budget of the window.
        config(['gazette.limits.seed_generation_budget_ms' => 1]);

        Livewire::test(BinairoGame::class, ['ref' => '6-easy-1'])->assertSet('errorMessage', null);

        // Reloading an already generated grid is free: it spends neither the per-visitor nor the global budget.
        foreach (range(1, 8) as $_) {
            Livewire::test(BinairoGame::class, ['ref' => '6-easy-1'])->assertSet('number', 1)->assertSet('errorMessage', null);
        }

        // A new grid has to wait for the shared CPU budget.
        expect(Livewire::test(BinairoGame::class, ['ref' => '6-easy-2'])->get('errorMessage'))->toContain('Trop de nouvelles grilles');
    } finally {
        dropCacheDirectory($directory);
    }
})->with(['array', 'file'])->group('slow');

test('the shared generation budget is renewed when its window ends', function () {
    config(['gazette.limits.seed_generation_budget_ms' => 1, 'gazette.limits.seed_generation_window_seconds' => 600]);

    Livewire::test(BinairoGame::class, ['ref' => '6-easy-1'])->assertSet('errorMessage', null);
    expect(Livewire::test(BinairoGame::class, ['ref' => '6-easy-2'])->get('errorMessage'))->toContain('Trop de nouvelles grilles');

    $this->travel(11)->minutes();

    Livewire::test(BinairoGame::class, ['ref' => '6-easy-2'])->assertSet('errorMessage', null);
})->group('slow');

test('one visitor cannot spend more than their share of the hourly generation budget', function () {
    config(['gazette.limits.seed_generation_per_ip_per_hour' => 6]);

    foreach (range(1, 5) as $n) {
        Livewire::test(BinairoGame::class, ['ref' => "6-easy-$n"])->assertSet('errorMessage', null);
    }

    $this->travel(2)->minutes();

    Livewire::test(BinairoGame::class, ['ref' => '6-easy-6'])->assertSet('errorMessage', null);

    expect(Livewire::test(BinairoGame::class, ['ref' => '6-easy-7'])->get('errorMessage'))->toContain('Trop de nouvelles grilles');
})->group('slow');
