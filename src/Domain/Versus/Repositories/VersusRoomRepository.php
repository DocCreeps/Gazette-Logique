<?php

declare(strict_types=1);

namespace Domain\Versus\Repositories;

use Closure;
use Domain\Versus\Room;
use Domain\Versus\RoomConflict;
use Domain\Versus\RoomNotFound;

/**
 * Persistence contract for temporary Versus rooms (expiring after a day without activity).
 * It only stores and retrieves aggregates: rate limiting is an HTTP concern and lives elsewhere.
 */
interface VersusRoomRepository
{
    /** @throws RoomConflict when the code is already taken */
    public function create(Room $room): void;

    public function find(string $code): ?Room;

    /**
     * Runs a mutation under an exclusive lock and persists the result (revision and update time are bumped).
     *
     * @param  Closure(Room): void  $mutate
     *
     * @throws RoomNotFound
     */
    public function update(string $code, Closure $mutate): Room;

    /**
     * The most recent public rooms still waiting for players.
     *
     * @return list<Room>
     */
    public function publicWaitingRooms(int $limit = self::PUBLIC_LIST_LIMIT): array;

    public const int PUBLIC_LIST_LIMIT = 30;
}
