<?php

declare(strict_types=1);

namespace Infrastructure\Versus;

use Closure;
use Domain\Versus\Repositories\VersusRoomRepository;
use Domain\Versus\Room;
use Domain\Versus\RoomConflict;
use Domain\Versus\RoomNotFound;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use LogicException;

/**
 * Temporary Versus rooms kept in the configured cache store (config/gazette.php → cache_store).
 * Rooms are stored as plain arrays (Room::toArray) so the cached format does not depend on class definitions.
 * Use Redis in production: the file store is intended for a single instance and is never purged of expired entries.
 */
final class CacheVersusRoomRepository implements VersusRoomRepository
{
    private const int ROOM_TTL_SECONDS = 86400;

    private const string PUBLIC_INDEX_KEY = 'versus:public:index';

    /** The public index never grows past this many rooms: the oldest entries are dropped first. */
    private const int PUBLIC_INDEX_MAX = 200;

    public function create(Room $room): void
    {
        $added = $this->cache()->add($this->roomKey($room->code), $room->toArray(), now()->addSeconds(self::ROOM_TTL_SECONDS));
        if (! $added) {
            throw new RoomConflict('Impossible de réserver le code de cette room.');
        }

        $this->syncPublicIndex($room);
    }

    public function find(string $code): ?Room
    {
        $data = $this->cache()->get($this->roomKey($code));

        return is_array($data) ? Room::fromArray($data) : null;
    }

    public function update(string $code, Closure $mutate): Room
    {
        $room = $this->locks()->lock($this->roomLockKey($code), 10)->block(5, function () use ($code, $mutate): Room {
            $room = $this->find($code) ?? throw new RoomNotFound('Room introuvable.');

            $mutate($room);
            $room->bumpRevision(now()->timestamp);
            $this->cache()->put($this->roomKey($code), $room->toArray(), now()->addSeconds(self::ROOM_TTL_SECONDS));

            return $room;
        });

        $this->syncPublicIndex($room);

        return $room;
    }

    public function publicWaitingRooms(int $limit = self::PUBLIC_LIST_LIMIT): array
    {
        $index = $this->cache()->get(self::PUBLIC_INDEX_KEY, []);
        $index = is_array($index) ? $index : [];
        arsort($index);

        $visible = [];
        $stale = [];

        foreach (array_keys($index) as $code) {
            if (count($visible) >= $limit) {
                break;
            }

            $room = $this->find((string) $code);
            if ($room === null) {
                // Expired by its TTL: no update will ever remove it from the index.
                $stale[] = (string) $code;

                continue;
            }
            if ($room->isPublicAndJoinable()) {
                $visible[] = $room;
            }
        }

        if ($stale !== []) {
            $this->purgeFromPublicIndex($stale);
        }

        usort($visible, static fn (Room $a, Room $b): int => $b->createdAt <=> $a->createdAt);

        return $visible;
    }

    /** @param list<string> $codes */
    private function purgeFromPublicIndex(array $codes): void
    {
        $this->locks()->lock('versus:public:index:lock', 10)->block(5, function () use ($codes): void {
            $index = $this->cache()->get(self::PUBLIC_INDEX_KEY, []);
            if (! is_array($index)) {
                return;
            }

            foreach ($codes as $code) {
                // Re-check under the lock: the room may have been created in between.
                if ($this->find($code) === null) {
                    unset($index[$code]);
                }
            }

            $this->cache()->put(self::PUBLIC_INDEX_KEY, $index, now()->addSeconds(self::ROOM_TTL_SECONDS));
        });
    }

    private function syncPublicIndex(Room $room): void
    {
        if (! $room->isPublic()) {
            return;
        }

        $this->locks()->lock('versus:public:index:lock', 10)->block(5, function () use ($room): void {
            $codes = $this->cache()->get(self::PUBLIC_INDEX_KEY, []);
            $codes = is_array($codes) ? $codes : [];

            if ($room->isPublicAndJoinable()) {
                $codes[$room->code] = $room->updatedAt;
            } else {
                unset($codes[$room->code]);
            }

            if (count($codes) > self::PUBLIC_INDEX_MAX) {
                arsort($codes);
                $codes = array_slice($codes, 0, self::PUBLIC_INDEX_MAX, true);
            }

            $this->cache()->put(self::PUBLIC_INDEX_KEY, $codes, now()->addSeconds(self::ROOM_TTL_SECONDS));
        });
    }

    private function roomKey(string $code): string
    {
        return 'versus:room:'.strtoupper($code);
    }

    private function roomLockKey(string $code): string
    {
        return 'versus:room:lock:'.strtoupper($code);
    }

    private function locks(): LockProvider
    {
        $store = $this->cache()->getStore();
        if (! $store instanceof LockProvider) {
            throw new LogicException('Le cache Versus doit prendre en charge les verrous atomiques.');
        }

        return $store;
    }

    private function cache(): Repository
    {
        return Cache::store(config('gazette.cache_store'));
    }
}
