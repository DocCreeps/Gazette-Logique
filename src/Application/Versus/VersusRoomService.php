<?php

declare(strict_types=1);

namespace Application\Versus;

use Application\Shared\Clock;
use Domain\Binairo\ValueObjects\BinairoSize;
use Domain\Shared\ValueObjects\Difficulty;
use Domain\Shared\ValueObjects\GameMode;
use Domain\Versus\ActionNotAllowed;
use Domain\Versus\Player;
use Domain\Versus\Repositories\VersusRoomRepository;
use Domain\Versus\ResumeCode;
use Domain\Versus\Room;
use Domain\Versus\RoomNotFound;
use Domain\Versus\RoomSettings;

/**
 * Room queries and the lobby lifecycle: create, join, resume, ready, start.
 * In-game actions live in VersusRoomGameplayService, presence in VersusRoomPresenceService and rematches in
 * VersusRematchService. Business rules are enforced by the Room aggregate; this service only orchestrates.
 * Rate limiting stays in the HTTP layer.
 *
 * @phpstan-import-type VersusState from VersusRoomStateProjector
 *
 * @phpstan-type VersusCreateRoomInput array{
 *     nickname: string,
 *     game_mode: 'sudoku'|'binairo',
 *     difficulty: 'easy'|'medium'|'hard'|'expert',
 *     visibility: 'public'|'private',
 *     max_players: int|numeric-string,
 *     hint_delay_seconds: int|numeric-string,
 *     binairo_size?: int|numeric-string|null,
 *     allow_hints?: bool|int|string,
 *     helpers?: array<string, bool|int|string>
 * }
 */
final readonly class VersusRoomService
{
    public function __construct(
        private VersusRoomRepository $rooms,
        private VersusPuzzleSource $puzzles,
        private VersusRoomOpener $opener,
        private VersusRoomStateProjector $stateProjector,
        private string $secret,
        private Clock $clock,
    ) {}

    // ------------------------------------------------------------------ reading

    public function find(string $code): Room
    {
        return $this->rooms->find(strtoupper($code)) ?? throw new RoomNotFound('Room introuvable.');
    }

    public function playerForToken(Room $room, ?string $token): ?Player
    {
        return $room->playerForToken($token);
    }

    public function resumeCodeFor(Room $room, Player $player): string
    {
        return ResumeCode::make($this->secret, $room->code, $player->id);
    }

    /** @return array<string, mixed> room read model for the views (never contains the solution) */
    public function viewRoom(Room $room): array
    {
        return $this->stateProjector->viewRoom($room);
    }

    /**
     * Validation rules for a submitted grid in this room.
     *
     * @return list<string>
     */
    public function gridRules(Room $room): array
    {
        return $this->stateProjector->gridRules($room);
    }

    /**
     * Public projection of a room: what every player (and the broadcast channel) may see. Never the solution or grids.
     *
     * @return VersusState
     */
    public function state(Room $room): array
    {
        return $this->stateProjector->state($room);
    }

    /**
     * Cells the player got wrong, for rooms that check against the solution. Private to the player.
     *
     * @return list<array{index: int, value: string}>
     */
    public function mistakesFor(Room $room, Player $player): array
    {
        return $room->mistakesFor($player->id);
    }

    // ------------------------------------------------------------------ lobby lifecycle

    /**
     * @param  VersusCreateRoomInput  $input  validated create-room input
     * @return array{room: Room, token: string}
     */
    public function create(array $input): array
    {
        $mode = GameMode::from((string) $input['game_mode']);
        $size = $mode === GameMode::Binairo ? BinairoSize::from((int) $input['binairo_size']) : null;
        $game = $this->puzzles->pick($mode, $size, Difficulty::from((string) $input['difficulty']));

        $settings = new RoomSettings(
            visibility: (string) $input['visibility'],
            maxPlayers: (int) $input['max_players'],
            allowHints: (bool) ($input['allow_hints'] ?? false),
            hintDelaySeconds: (int) $input['hint_delay_seconds'],
            helpers: $this->stateProjector->normalizeHelpers((array) ($input['helpers'] ?? []), $mode),
        );

        $opened = $this->opener->open($mode, $size, $settings, $game, trim((string) $input['nickname']));

        return ['room' => $opened['room'], 'token' => (string) $opened['token']];
    }

    /** @return array{room: Room, token: string} */
    public function join(string $code, string $nickname): array
    {
        $token = $this->opener->newToken();

        $room = $this->rooms->update(strtoupper($code), function (Room $room) use ($nickname, $token): void {
            $room->admit($this->opener->newPlayer($room, trim($nickname), false, $token));
        });

        return ['room' => $room, 'token' => $token];
    }

    /**
     * Get back into a room from another device: pseudo + resume code. A fresh token is issued (the previous device is logged out).
     *
     * @return array{room: Room, token: string}
     */
    public function resume(string $code, string $nickname, string $resumeCode): array
    {
        $room = $this->find($code);
        $wanted = mb_strtolower(trim($nickname));
        $playerId = null;

        foreach ($room->players() as $player) {
            if (mb_strtolower($player->nickname) === $wanted
                && ResumeCode::matches($this->secret, $room->code, $player->id, $resumeCode)) {
                $playerId = $player->id;
                break;
            }
        }

        if ($playerId === null) {
            throw new ActionNotAllowed('Pseudo ou code de reprise incorrect.');
        }

        $token = $this->opener->newToken();
        $room = $this->rooms->update($room->code, function (Room $current) use ($playerId, $token): void {
            $current->player($playerId)->rotateToken(hash('sha256', $token), $this->clock->now());
        });

        return ['room' => $room, 'token' => $token];
    }

    public function markReady(string $code, string $playerId): Room
    {
        return $this->rooms->update(strtoupper($code), static function (Room $room) use ($playerId): void {
            $room->markReady($playerId);
        });
    }

    public function start(string $code, string $playerId): Room
    {
        return $this->rooms->update(strtoupper($code), function (Room $room) use ($playerId): void {
            $room->start($playerId, $this->clock->now());
        });
    }
}
