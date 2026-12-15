<?php

namespace App\Providers;

use App\Support\TrustedProxies;
use App\Support\VersusRateLimits;
use Application\Binairo\BinairoGameCache;
use Application\Shared\Clock;
use Application\Shared\DailyPuzzleStore;
use Application\Versus\VersusRematchService;
use Application\Versus\VersusRoomGameplayService;
use Application\Versus\VersusRoomOpener;
use Application\Versus\VersusRoomPresenceService;
use Application\Versus\VersusRoomService;
use Application\Versus\VersusRoomStateProjector;
use Domain\Sudoku\Repositories\SudokuPuzzleRepository;
use Domain\Versus\Repositories\VersusRoomRepository;
use Domain\Versus\VersusRules;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Infrastructure\Binairo\LaravelBinairoGameCache;
use Infrastructure\Shared\LaravelClock;
use Infrastructure\Sudoku\Repositories\LibrarySudokuPuzzleRepository;
use Infrastructure\Versus\CacheVersusRoomRepository;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(SudokuPuzzleRepository::class, LibrarySudokuPuzzleRepository::class);

        $this->app->singleton(VersusRoomRepository::class, CacheVersusRoomRepository::class);
        $this->app->singleton(BinairoGameCache::class, fn (): BinairoGameCache => new LaravelBinairoGameCache((int) config('gazette.binairo_grid_ttl_days')));
        $this->app->singleton(Clock::class, LaravelClock::class);

        // Everything below is autowired from its constructor types; only the room secret is a scalar.
        $this->app->when(VersusRoomService::class)->needs('$secret')->giveConfig('app.key');
        foreach ([
            DailyPuzzleStore::class,
            VersusRules::class,
            VersusRoomStateProjector::class,
            VersusRoomOpener::class,
            VersusRoomPresenceService::class,
            VersusRoomGameplayService::class,
            VersusRematchService::class,
            VersusRoomService::class,
        ] as $service) {
            $this->app->singleton($service);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $isProduction = $this->app->environment('production');

        VersusRateLimits::register();

        // Tests should exercise the built manifest even if a developer's Vite HMR server is running locally.
        if ($this->app->environment('testing')) {
            Vite::useHotFile(storage_path('framework/testing-vite.hot'));
        }

        // Trust the reverse proxy so request()->ip() / isSecure() reflect the real client (rate limits, HSTS, cookies).
        $proxies = TrustedProxies::parse(config('gazette.trusted_proxies'), $isProduction);
        if ($proxies !== null) {
            TrustProxies::at($proxies);
        }

    }
}
