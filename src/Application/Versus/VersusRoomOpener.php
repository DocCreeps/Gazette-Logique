<?php

declare(strict_types=1);

namespace Application\Versus;

use Application\Shared\Clock;
use Domain\Binairo\ValueObjects\BinairoSize;
use Domain\Shared\ValueObjects\GameMode;
use Domain\Versus\Player;
use Domain\Versus\Repositories\VersusRoomRepository;
use Domain\Versus\Room;
use Domain\Versus\RoomPuzzle;
use Domain\Versus\RoomSettings;

/**
 * Opens rooms and mints players: room codes, player ids and tokens. Used by room creation and by rematches.
 */
final readonly class VersusRoomOpener
{
    private const string CODE_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';

    public function __construct(
        private VersusRoomRepository $rooms,
        private Clock $clock,
    ) {}

    /**
     * @param  array{puzzle: string, solution: string, difficulty: string, number?: int|null}  $game
     * @return array{room: Room, token: string|null} the token is null when no host was seated (rematch rooms)
     */
    public function open(GameMode $mode, ?BinairoSize $size, RoomSettings $settings, array $game, ?string $hostNickname): array
    {
        $now = $this->clock->now();
        $room = Room::open(
            $this->randomString(12, self::CODE_ALPHABET),
            new RoomPuzzle($mode, $size?->value, $size?->label(), $game['difficulty'], $game['puzzle'], $game['solution'], $game['number'] ?? null),
            $settings,
            $now,
        );

        $token = null;
        if ($hostNickname !== null) {
            $token = $this->newToken();
            $room->seatHost($this->newPlayer($room, $hostNickname, true, $token));
        }

        $this->rooms->create($room);

        return ['room' => $room, 'token' => $token];
    }

    public function newPlayer(Room $room, string $nickname, bool $host, string $token, ?string $originId = null): Player
    {
        return new Player(
            id: $this->randomString(12, self::CODE_ALPHABET.'abcdefghijklmnopqrstuvwxyz'),
            tokenHash: hash('sha256', $token),
            originId: $originId,
            nickname: $nickname,
            isHost: $host,
            isReady: $host,
            grid: $room->puzzle->grid,
            lastSeenAt: $this->clock->now(),
        );
    }

    public function newToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    private function randomString(int $length, string $alphabet): string
    {
        $out = '';
        $max = strlen($alphabet) - 1;
        for ($i = 0; $i < $length; $i++) {
            $out .= $alphabet[random_int(0, $max)];
        }

        return $out;
    }
}
