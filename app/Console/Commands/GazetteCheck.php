<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Production readiness report: the settings that silently weaken rate limits, shared state or secrets.
 * Exit code 1 when a blocking problem is found (warnings alone do not fail the command).
 */
final class GazetteCheck extends Command
{
    protected $signature = 'gazette:check';

    protected $description = 'Vérifie la configuration de production (proxies, cache, secrets, Reverb)';

    public function handle(): int
    {
        $production = app()->isProduction();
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
        if ($store === 'file') {
            $warnings[] = 'Le cache `file` convient à une seule instance et n’est jamais purgé des entrées expirées : utilisez Redis (CACHE_STORE=redis) pour les rooms Versus et les limites de débit.';
        }
        if (config('cache.limiter') === null && $store === 'file') {
            $warnings[] = 'Les limites de débit utilisent aussi le cache fichier : CACHE_LIMITER=redis les partage entre instances.';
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

    /**
     * connect-src 'self' only covers the application's own host on the default port of its scheme.
     */
    private function reverbNeedsExplicitConnectSrc(): bool
    {
        $host = (string) config('reverb.apps.apps.0.options.host');
        if ($host === '') {
            return false;
        }

        $defaultPort = config('reverb.apps.apps.0.options.scheme') === 'https' ? 443 : 80;

        return $host !== (string) parse_url((string) config('app.url'), PHP_URL_HOST)
            || (int) config('reverb.apps.apps.0.options.port') !== $defaultPort;
    }
}
