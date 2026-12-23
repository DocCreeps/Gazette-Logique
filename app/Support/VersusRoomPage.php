<?php

declare(strict_types=1);

namespace App\Support;

use Domain\Shared\ValueObjects\GameMode;

/**
 * View model of the Versus room page: everything the Blade view needs to bootstrap the Alpine game component.
 * Keeps URL building and grid metadata out of the template.
 */
final class VersusRoomPage
{
    /**
     * @param  array<string, mixed>  $room  room read model (never contains the solution)
     * @param  array<string, mixed>  $player
     * @param  array<string, mixed>  $state
     * @param  list<array{index: int, value: string}>  $mistakes  cells the server found wrong for this player
     * @return array{isBinairo: bool, gridSize: int, cluesCount: int, blankSolution: string, versusConfig: array<string, mixed>}
     */
    public static function data(array $room, array $player, array $state, array $mistakes = []): array
    {
        $isBinairo = ($room['mode'] ?? GameMode::Sudoku->value) === GameMode::Binairo->value;
        $gridSize = $isBinairo ? (int) ($room['size'] ?? 6) : 9;
        $gridBlank = $isBinairo ? '.' : '0';
        $code = $room['code'];

        return [
            'isBinairo' => $isBinairo,
            'gridSize' => $gridSize,
            'cluesCount' => strlen(str_replace($gridBlank, '', $room['puzzle'])),
            // The solution never reaches the browser, even when the room checks against it: the server returns the
            // player's wrong cells instead (see `mistakes`). The game component only needs a blank placeholder.
            'blankSolution' => str_repeat($gridBlank, $gridSize * $gridSize),
            'versusConfig' => [
                'reverb' => config('broadcasting.default') === 'reverb' ? config('gazette.reverb_client') : null,
                'code' => $code,
                'playerId' => $player['id'],
                'initialState' => $state,
                'initialMistakes' => $mistakes,
                'stateUrl' => route('versus.state', $code),
                'progressUrl' => route('versus.progress', $code),
                'readyUrl' => route('versus.ready', $code),
                'startUrl' => route('versus.start', $code),
                'hintUrl' => route('versus.hint', $code),
                'rematchUrl' => route('versus.rematch', $code),
                'rematchJoinUrl' => route('versus.rematch.join', $code),
                'challengeUrl' => route($isBinairo ? 'binairo.game' : 'sudoku.game'),
                'gridUrlTemplate' => route($isBinairo ? 'binairo.grid' : 'sudoku.grid', '__REF__'),
                'shareUrl' => route('versus.room', $code),
                'allowHints' => $room['allow_hints'],
                'hintDelaySeconds' => $room['hint_delay_seconds'] ?? 60,
                'mode' => ($isBinairo ? GameMode::Binairo : GameMode::Sudoku)->value,
                'size' => $gridSize,
                'initialGrid' => $player['grid'],
                'helpers' => $room['helpers'],
                'visibility' => $room['visibility'],
            ],
        ];
    }
}
