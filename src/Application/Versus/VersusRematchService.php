<?php

declare(strict_types=1);

namespace Application\Versus;

use Application\Shared\Clock;
use Domain\Binairo\ValueObjects\BinairoSize;
use Domain\Shared\ValueObjects\Difficulty;
use Domain\Versus\Repositories\VersusRoomRepository;
use Domain\Versus\Room;
use Domain\Versus\RoomConflict;
use Domain\Versus\RoomNotFound;

/**
 * Rematches: any player of a finished room prepares a fresh room (new grid, same settings) once, then every player
 * moves into it.
 */
final readonly class VersusRematchService
{
    public function __construct(
        private VersusRoomRepository $rooms,
        private VersusPuzzleSource $puzzles,
        private VersusRoomOpener $opener,
        private Clock $clock,
    ) {}

    /** @return Room the updated old room */
    public function rematch(string $code, string $playerId): Room
    {
        $room = $this->rooms->find(strtoupper($code)) ?? throw new RoomNotFound('Room introuvable.');
        $room->assertRematchable($playerId);
        if ($room->hasRematch()) {
            return $room;
        }

        // Generating a grid can take several seconds (Binairo): it must happen outside the room lock, which only lasts 10 s.
        $puzzle = $room->puzzle;
        $size = $puzzle->isBinairo() ? BinairoSize::from((int) $puzzle->size) : null;
        $game = $this->puzzles->pick($puzzle->mode, $size, Difficulty::from($puzzle->difficulty), $puzzle->grid);

        $next = $this->opener->open($puzzle->mode, $size, $room->settings, $game, null)['room'];

        // Only the first caller links its room; a concurrent loser leaves an empty, unlisted room that simply expires.
        return $this->rooms->update($room->code, static function (Room $current) use ($playerId, $next): void {
            $current->assertRematchable($playerId);
            $current->linkRematch($next->code);
        });
    }

    /**
     * Moves a player of the finished room into the rematch room (first to arrive becomes host).
     *
     * @return array{room: Room, token: string}
     */
    public function joinRematch(string $code, string $playerId): array
    {
        $old = $this->rooms->find(strtoupper($code)) ?? throw new RoomNotFound('Room introuvable.');
        $member = $old->player($playerId);
        $nextCode = $old->rematchCode;

        if ($nextCode === null || $nextCode === '') {
            throw new RoomConflict('Aucune revanche n’a été lancée.');
        }

        $token = $this->opener->newToken();
        $room = $this->rooms->update($nextCode, function (Room $next) use ($member, $playerId, $token): void {
            $existing = $next->playerFromOrigin($playerId);
            if ($existing !== null) {
                $existing->rotateToken(hash('sha256', $token), $this->clock->now());

                return;
            }

            $next->admit($this->opener->newPlayer($next, $member->nickname, $next->playerCount() === 0, $token, $playerId));
        });

        return ['room' => $room, 'token' => $token];
    }
}
