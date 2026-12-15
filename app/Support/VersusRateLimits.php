<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Named rate limiters of the Versus endpoints, applied with the `throttle:<name>` route middleware.
 * They use Laravel's RateLimiter (cache store `cache.limiter`, Redis in production) like every other limiter of the app.
 *
 * Anonymous actions (create / join / resume) are limited per IP (and per room); in-room actions per player,
 * identified by the hash of their room cookie (never the raw token), combined with the room code.
 */
final class VersusRateLimits
{
    /** @var array<string, array{0: int, 1: string, 2: string}> name => [attempts per minute, scope, message] */
    public const array LIMITS = [
        'versus-create' => [10, 'ip', 'Trop de rooms créées. Patientez une minute.'],
        'versus-join' => [20, 'ip+room', 'Trop de tentatives pour rejoindre cette room.'],
        'versus-resume' => [10, 'ip+room', 'Trop de tentatives de reprise. Patientez une minute.'],
        'versus-state' => [180, 'player', ''],
        'versus-ready' => [30, 'player', 'Patientez quelques secondes avant de signaler que vous êtes prêt·e.'],
        'versus-start' => [10, 'player', ''],
        'versus-progress' => [240, 'player', 'Vos mises à jour vont trop vite. Patientez quelques secondes.'],
        'versus-hint' => [20, 'player', 'Trop de demandes d’indice. Patientez quelques secondes.'],
        'versus-rematch' => [10, 'player', ''],
        'versus-rematch-join' => [20, 'player', ''],
    ];

    public static function register(): void
    {
        foreach (self::LIMITS as $name => [$attempts, $scope, $message]) {
            RateLimiter::for($name, static fn (Request $request): Limit => Limit::perMinute($attempts)
                ->by($name.'|'.self::key($request, $scope))
                ->response(static fn (Request $request, array $headers) => throw new HttpException(429, $message, null, $headers)));
        }
    }

    private static function key(Request $request, string $scope): string
    {
        $room = strtoupper((string) $request->route('code'));

        return match ($scope) {
            'ip' => (string) $request->ip(),
            'ip+room' => $request->ip().'|'.$room,
            default => $room.'|'.self::playerFingerprint($request, $room),
        };
    }

    /** Players are told apart by their (hashed) cookie; visitors without one fall back to their IP. */
    private static function playerFingerprint(Request $request, string $room): string
    {
        $token = $request->cookie('versus_player_'.$room);

        return is_string($token) && $token !== '' ? hash('sha256', $token) : 'ip:'.$request->ip();
    }
}
