<?php

declare(strict_types=1);

namespace Application\Versus;

use Application\Shared\Clock;
use Domain\Binairo\ValueObjects\BinairoSize;
use Domain\Shared\ValueObjects\Difficulty;
use Domain\Shared\ValueObjects\GameMode;
use Domain\Shared\ValueObjects\GridReference;
use Domain\Versus\Player;
use Domain\Versus\Room;
use Domain\Versus\RoomStatus;
use Domain\Versus\VersusRules;

/**
 * Builds view and broadcast projections without exposing private room data.
 *
 * @phpstan-import-type RoomData from Room
 * @phpstan-import-type RoomNotification from Room
 *
 * @phpstan-type VersusStatePlayer array{
 *     id: string,
 *     nickname: string,
 *     isHost: bool,
 *     isReady: bool,
 *     progress: int,
 *     errors: int,
 *     hintsUsed: int,
 *     elapsedSeconds: int,
 *     completed: bool,
 *     connected: bool
 * }
 * @phpstan-type VersusState array{
 *     code: string,
 *     revision: int,
 *     mode: string,
 *     visibility: string,
 *     status: string,
 *     difficulty: string,
 *     maxPlayers: int,
 *     size: int|null,
 *     sizeLabel: string|null,
 *     allowHints: bool,
 *     rematchAvailable: bool,
 *     reference: string|null,
 *     notifications: list<RoomNotification>,
 *     startedAt: string|null,
 *     players: list<VersusStatePlayer>
 * }
 */
final readonly class VersusRoomStateProjector
{
    private const array SUDOKU_HELPERS = [
        'autoNotes' => false,
        'autoRemoveNotes' => true,
        'highlightPeers' => true,
        'highlightSameDigits' => true,
        'showConflicts' => true,
        'checkAgainstSolution' => false,
        'showMistakes' => true,
        'showTimer' => true,
    ];

    private const array BINAIRO_HELPERS = [
        'highlightLine' => true,
        'showLineBalances' => true,
        'showConflicts' => true,
        'checkAgainstSolution' => false,
        'showMistakes' => true,
        'showTimer' => true,
    ];

    public function __construct(
        private VersusRules $rules,
        private Clock $clock,
    ) {}

    /**
     * Read model handed to the Blade views: the persisted shape without anything secret (solution, token hashes).
     *
     * @return array<string, mixed>
     */
    public function viewRoom(Room $room): array
    {
        $view = $room->toArray();
        $view['helpers'] = $this->normalizeHelpers($view['helpers'], $room->puzzle->mode);
        unset($view['solution']);
        $view['players'] = array_map(static function (array $player): array {
            unset($player['token_hash']);

            return $player;
        }, $view['players']);

        return $view;
    }

    /** @return list<string> */
    public function gridRules(Room $room): array
    {
        $size = $room->puzzle->gridSize();

        return ['required', 'string', 'size:'.($size * $size), 'regex:'.VersusRules::gridPattern($room->puzzle->mode, $size)];
    }

    /** @return VersusState */
    public function state(Room $room): array
    {
        $now = $this->now();
        $finished = $room->status === RoomStatus::Finished;

        return [
            'code' => $room->code,
            'revision' => $room->revision,
            'mode' => $room->puzzle->mode->value,
            'visibility' => $room->settings->visibility,
            'status' => $room->status->value,
            'difficulty' => $room->puzzle->difficulty,
            'maxPlayers' => $room->settings->maxPlayers,
            'size' => $room->puzzle->size,
            'sizeLabel' => $room->puzzle->sizeLabel,
            'allowHints' => $room->settings->allowHints,
            'rematchAvailable' => $room->hasRematch(),
            // The grid's address is only revealed once the round is over (it would give the grid away before).
            'reference' => $finished ? $this->referenceFor($room) : null,
            'notifications' => array_values($room->toArray()['notifications']),
            'startedAt' => $room->startedAt === null ? null : gmdate('c', $room->startedAt),
            'players' => array_map(static fn (Player $player): array => [
                'id' => $player->id,
                'nickname' => $player->nickname,
                'isHost' => $player->isHost,
                'isReady' => $player->isReady,
                'progress' => $player->progress,
                'errors' => $player->errors,
                'hintsUsed' => $player->hintsUsed,
                'elapsedSeconds' => $player->elapsedSeconds,
                'completed' => $player->hasCompleted(),
                'connected' => $player->isConnected($now),
            ], $this->rules->rank(array_values($room->players()))),
        ];
    }

    /**
     * @param  array<string, bool|int|string>  $helpers
     * @return array<string, bool>
     */
    public function normalizeHelpers(array $helpers, GameMode $mode): array
    {
        $defaults = $mode === GameMode::Binairo ? self::BINAIRO_HELPERS : self::SUDOKU_HELPERS;
        $normalized = [];
        foreach ($defaults as $key => $default) {
            $normalized[$key] = (bool) ($helpers[$key] ?? $default);
        }

        return $normalized;
    }

    private function referenceFor(Room $room): ?string
    {
        $puzzle = $room->puzzle;
        if (empty($puzzle->number)) {
            return null;
        }

        $difficulty = Difficulty::tryFrom($puzzle->difficulty);
        if ($difficulty === null) {
            return null;
        }

        return $puzzle->isBinairo()
            ? GridReference::binairo(BinairoSize::from((int) $puzzle->size), $difficulty, $puzzle->number)->toString()
            : GridReference::sudoku($difficulty, $puzzle->number)->toString();
    }

    private function now(): int
    {
        return $this->clock->now();
    }
}
