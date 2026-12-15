<?php

use App\Http\Middleware\SecurityHeaders;
use Domain\Versus\ActionNotAllowed;
use Domain\Versus\HintLocked;
use Domain\Versus\HintUnavailable;
use Domain\Versus\InvalidMove;
use Domain\Versus\PuzzleUnavailable;
use Domain\Versus\RoomConflict;
use Domain\Versus\RoomNotFound;
use Domain\Versus\VersusException;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            SecurityHeaders::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        foreach ([
            ActionNotAllowed::class => 403,
            RoomNotFound::class => 404,
            RoomConflict::class => 409,
            InvalidMove::class => 422,
            HintUnavailable::class => 422,
            HintLocked::class => 429,
            PuzzleUnavailable::class => 503,
        ] as $type => $status) {
            $exceptions->map($type, fn (VersusException $e) => new HttpException($status, $e->getMessage(), $e));
        }

        // A busy room lock is a transient condition, not a server error.
        $exceptions->map(fn (LockTimeoutException $e) => new HttpException(503, 'Le serveur est occupé, réessayez dans un instant.', $e));

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
