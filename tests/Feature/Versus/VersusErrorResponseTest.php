<?php

use Domain\Versus\ActionNotAllowed;
use Domain\Versus\HintLocked;
use Domain\Versus\HintUnavailable;
use Domain\Versus\InvalidMove;
use Domain\Versus\PuzzleUnavailable;
use Domain\Versus\RoomConflict;
use Domain\Versus\RoomNotFound;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;

test('the web adapter translates a versus failure and keeps its message', function (string $type, int $status) {
    $failure = new $type('Manche indisponible.');
    $request = Request::create('/versus', server: ['HTTP_ACCEPT' => 'application/json']);
    $response = app(ExceptionHandler::class)->render($request, $failure);

    expect($response->getStatusCode())->toBe($status)
        ->and(json_decode($response->getContent(), true)['message'])->toBe($failure->getMessage());
})->with([
    [RoomNotFound::class, 404], [RoomConflict::class, 409], [ActionNotAllowed::class, 403],
    [InvalidMove::class, 422], [HintUnavailable::class, 422], [HintLocked::class, 429], [PuzzleUnavailable::class, 503],
]);
