<?php

return [

    // Site de l'auteur, lié depuis le pied de page.
    'author_url' => env('GAZETTE_AUTHOR_URL'),

    // Adresse affichée sur la page de confidentialité.
    'contact_email' => env('GAZETTE_CONTACT_EMAIL'),

    'name' => 'La Gazette Logique',

    /*
    | Cache store used for Versus rooms, rate limits and daily puzzles. Null = the application's default store
    | (CACHE_STORE). File is suitable for a single instance; use Redis when running multiple app instances.
    | Expired file-cache entries may remain on disk and should be cleaned periodically.
    */
    'cache_store' => env('GAZETTE_CACHE_STORE'),

    /*
    | Reverse proxies whose X-Forwarded-* headers are trusted. Empty = none in dev, loopback in production.
    | Accepts a comma-separated list of IPs/CIDRs, "private" (loopback + private ranges: Docker, Kubernetes, PaaS),
    | "*" (any proxy: only safe when the app is unreachable except through your proxy) or "none".
    | Run `php artisan gazette:check` after deploying to verify the setup.
    */
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    /*
    | Content-Security-Policy mode for the full policy: "off", "report-only" or "enforce" (default).
    | The baseline directives (base-uri, object-src, form-action, frame-ancestors) are always enforced.
    */
    'csp_mode' => env('CSP_MODE', 'enforce'),

    /*
    | Extra origins allowed in the CSP connect-src directive outside local development (comma-separated, e.g.
    | "wss://ws.example.com:8080"). 'self' already covers a Reverb endpoint on the application's own host and default
    | port; list the WebSocket origin here when it uses another host or port. Invalid entries are ignored.
    */
    'csp_connect_origins' => env('CSP_CONNECT_ORIGINS'),

    // Public WebSocket endpoint. A reverse proxy may expose a different host or port to browsers.
    'reverb_client' => [
        'key' => env('VITE_REVERB_APP_KEY', env('REVERB_APP_KEY')),
        'host' => env('VITE_REVERB_HOST', env('REVERB_HOST')),
        'port' => (int) env('VITE_REVERB_PORT', env('REVERB_PORT', 443)),
        'scheme' => env('VITE_REVERB_SCHEME', env('REVERB_SCHEME', 'https')),
    ],

    /*
    | Days a generated numbered Binairo grid stays cached. Generation is deterministic, so an expired grid is simply
    | regenerated; the TTL only bounds the cache when someone enumerates grid numbers.
    */
    'binairo_grid_ttl_days' => (int) env('BINAIRO_GRID_CACHE_DAYS', 30),

    /*
    | Ceilings shared by every visitor for CPU-bound operations, on top of the per-IP limits: they bound the total
    | cost of adversarial grids. Grids that were already generated are served from the cache and never consume them.
    */
    'limits' => [
        'solve_per_hour' => (int) env('GAZETTE_SOLVES_PER_HOUR', 600),
        'custom_grid_per_hour' => (int) env('GAZETTE_CUSTOM_GRIDS_PER_HOUR', 300),
        // Numbered Binairo grids: CPU time (ms) all visitors together may spend generating new grids per window. It is
        // a time budget, not a request count: cheap grids barely consume it, and once it is used up the block lasts at
        // most one window. 120,000 ms per 600 s is about 20% of one core.
        'seed_generation_budget_ms' => (int) env('GAZETTE_SEED_GENERATION_BUDGET_MS', 120_000),
        'seed_generation_window_seconds' => (int) env('GAZETTE_SEED_GENERATION_WINDOW_SECONDS', 600),
        // One visitor can never trigger more than this many new generations per hour.
        'seed_generation_per_ip_per_hour' => (int) env('GAZETTE_SEED_GENERATIONS_PER_IP_PER_HOUR', 15),
    ],

    'vite_hot_file' => env('VITE_HOT_FILE', public_path('hot')),

];
