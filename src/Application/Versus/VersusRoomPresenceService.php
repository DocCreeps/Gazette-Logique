<?php

declare(strict_types=1);

namespace Application\Versus;

use Application\Shared\Clock;
use Domain\Versus\Repositories\VersusRoomRepository;
use Domain\Versus\Room;

/**
 * Updates player presence and reconciles abandoned rooms.
 */
final readonly class VersusRoomPresenceService
{
    public function __construct(
        private VersusRoomRepository $rooms,
        private Clock $clock,
    ) {}

    /** Refreshes the player's "last seen" and repairs the room if needed; writes only when something changed. */
    public function touch(Room $room, string $playerId): Room
    {
        $now = $this->clock->now();
        $needsPresence = $room->needsPresenceRefresh($playerId, $now);

        if (! $needsPresence && ! $room->needsReconciliation($now)) {
            return $room;
        }

        return $this->rooms->update($room->code, function (Room $current) use ($playerId, $needsPresence, $now): void {
            if ($needsPresence) {
                $current->markSeen($playerId, $now);
            }
            $current->reconcile($now);
        });
    }
}
