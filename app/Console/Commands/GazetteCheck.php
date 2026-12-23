<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Production readiness report: the settings that silently weaken rate limits, shared state or secrets.
 * Exit code 1 when a blocking problem is found (warnings alone do not fail the command).
 */
final class GazetteCheck extends Command
{
    protected $signature = 'gazette:check {--production : Exiger la production et tester le build, le cache et les verrous}';

    protected $description = 'Vérifie la configuration de production (proxies, cache, secrets, Reverb)';

    public function handle(): int
    {
        $production = app()->isProduction();
        $preflight = (bool) $this->option('production');
        if ($preflight && ! $production) {
            $this->components->error('APP_ENV doit valoir production. Vérifiez aussi le cache de configuration.');

            return self::FAILURE;
        }

        $errors = [];
        $warnings = [];

        if (config('app.key') === null || config('app.key') === '') {
            $errors[] = 'APP_KEY est vide : lancez `php artisan key:generate` (une clé par environnement).';
        }
        if ($production && config('app.debug')) {
            $errors[] = 'APP_DEBUG=true en production expose les traces, les chemins et les variables d’environnement.';
        }
        if (! $production) {
            $warnings[] = 'APP_ENV='.config('app.env').' : les vérifications de production sont indicatives.';
        }

        $store = (string) (config('gazette.cache_store') ?? config('cache.default'));
        $limiter = (string) (config('cache.limiter') ?? config('cache.default'));
        if ($production) {
            $url = (string) config('app.url');
            if (! filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_SCHEME) !== 'https') {
                $errors[] = 'APP_URL doit contenir l’URL publique en HTTPS.';
            }
            if (in_array(config('session.driver'), [null, '', 'array', 'null'], true)) {
                $errors[] = 'SESSION_DRIVER doit conserver les sessions entre deux requêtes.';
            }
            foreach (array_unique([$store, $limiter]) as $name) {
                if (in_array(config("cache.stores.$name.driver"), [null, '', 'array', 'null', 'session'], true)) {
                    $errors[] = "Le cache « $name » est absent ou ne partage pas les données entre les requêtes.";
                } elseif ($preflight && ! $this->cacheWorks($name, $name === $store)) {
                    $errors[] = "Échec du test du cache « $name ». Vérifiez la connexion, les droits et les verrous.";
                }
            }
        }
        if ($preflight && ! $this->buildExists()) {
            $errors[] = 'Build Vite incomplet. Exécutez npm run build et publiez le dossier public/build en entier.';
        }
        if ($store === 'file') {
            $warnings[] = 'Le cache `file` convient à une seule instance et n’est jamais purgé des entrées expirées : utilisez Redis (CACHE_STORE=redis) pour les rooms Versus et les limites de débit.';
        }
        if ($limiter === 'file') {
            $warnings[] = 'Les limites de débit utilisent le cache fichier. CACHE_LIMITER=redis les partage entre instances.';
        }

        $proxies = trim((string) config('gazette.trusted_proxies'));
        if ($proxies === '*') {
            $warnings[] = 'TRUSTED_PROXIES=* : n’importe quel client peut falsifier son IP via X-Forwarded-For si l’application est joignable sans passer par votre proxy.';
        } elseif ($proxies === '' && $production) {
            $warnings[] = 'TRUSTED_PROXIES est vide : seule la boucle locale est de confiance. Derrière Docker, Cloudflare ou un PaaS, tous les visiteurs partageraient la même IP (limites de débit mutualisées). Essayez TRUSTED_PROXIES=private.';
        }

        if ($production && ! config('session.secure')) {
            $errors[] = 'SESSION_SECURE_COOKIE doit être true derrière HTTPS : sinon le cookie de session peut transiter en clair.';
        }
        if ($production && ! config('session.encrypt')) {
            $errors[] = 'SESSION_ENCRYPT doit être true en production : les sessions stockées sur disque ou en cache ne seraient pas chiffrées.';
        }
        if (config('gazette.csp_mode') !== 'enforce') {
            $warnings[] = 'CSP_MODE='.config('gazette.csp_mode').' : la politique complète n’est pas appliquée.';
        }

        if (config('broadcasting.default') === 'reverb') {
            if ($production) {
                foreach (['app_id', 'key', 'secret', 'options.host'] as $setting) {
                    if (blank(config("broadcasting.connections.reverb.$setting"))) {
                        $errors[] = 'Renseignez REVERB_APP_ID, REVERB_APP_KEY, REVERB_APP_SECRET et REVERB_HOST.';
                        break;
                    }
                }
                $port = (int) config('gazette.reverb_client.port');
                if (config('gazette.reverb_client.scheme') !== 'https' || blank(config('gazette.reverb_client.host'))
                    || $port < 1 || $port > 65535
                    || config('gazette.reverb_client.key') !== config('broadcasting.connections.reverb.key')) {
                    $errors[] = 'Vérifiez VITE_REVERB_* pour le navigateur. Reverb doit utiliser HTTPS, un hôte, un port valide et la même clé publique que le serveur.';
                }
            }
            if (! config('reverb.apps.apps.0.rate_limiting.enabled')) {
                $warnings[] = 'Reverb : REVERB_APP_RATE_LIMITING_ENABLED=false, les messages WebSocket ne sont pas limités.';
            }

            $origins = (array) config('reverb.apps.apps.0.allowed_origins');
            if ($origins === [] || in_array('*', $origins, true)) {
                $message = 'Reverb : allowed_origins accepte toutes les origines (définissez REVERB_ALLOWED_ORIGINS, ou APP_URL avec l’URL publique).';
                if ($production) {
                    $errors[] = $message;
                } else {
                    $warnings[] = $message;
                }
            }

            if ($production
                && config('gazette.csp_mode') === 'enforce'
                && trim((string) config('gazette.csp_connect_origins')) === ''
                && $this->reverbNeedsExplicitConnectSrc()) {
                $warnings[] = 'CSP : Reverb semble utiliser un autre hôte ou port que l’application ; sans CSP_CONNECT_ORIGINS (ex. wss://ws.exemple.fr:8080) le navigateur bloquera la connexion WebSocket.';
            }
        }

        foreach ($errors as $error) {
            $this->components->error($error);
        }
        foreach ($warnings as $warning) {
            $this->components->warn($warning);
        }
        if ($errors === [] && $warnings === []) {
            $this->components->info('Configuration de production : rien à signaler.');
        }

        return $errors === [] ? self::SUCCESS : self::FAILURE;
    }

    private function cacheWorks(string $name, bool $needsLock): bool
    {
        try {
            $cache = Cache::store($name);
            $key = 'gazette:check:'.bin2hex(random_bytes(16));
            if (! $cache->put($key, 'ok', 30) || $cache->pull($key) !== 'ok') {
                return false;
            }
            if (! $needsLock) {
                return true;
            }

            $store = $cache->getStore();

            return $store instanceof LockProvider && $store->lock($key, 10)->get(static fn () => true) === true;
        } catch (Throwable) {
            // Connection exceptions can contain credentials. Never write them to the deployment log.
            return false;
        }
    }

    private function buildExists(): bool
    {
        $manifest = public_path('build/manifest.json');
        if (! is_file($manifest) || ! is_file(public_path('build/fonts-manifest.json'))) {
            return false;
        }
        $entries = json_decode((string) file_get_contents($manifest), true);
        if (! is_array($entries) || ! isset($entries['resources/css/app.css'], $entries['resources/js/app.js'])) {
            return false;
        }
        foreach ($entries as $entry) {
            if (! is_string($entry['file'] ?? null) || ! is_file(public_path('build/'.$entry['file']))) {
                return false;
            }
        }

        return true;
    }

    private function reverbNeedsExplicitConnectSrc(): bool
    {
        $url = (string) config('app.url');

        return config('gazette.reverb_client.host') !== parse_url($url, PHP_URL_HOST)
            || (int) config('gazette.reverb_client.port') !== (parse_url($url, PHP_URL_PORT) ?? 443);
    }
}
