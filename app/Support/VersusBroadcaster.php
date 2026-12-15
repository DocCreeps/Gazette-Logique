<?php

declare(strict_types=1);

namespace App\Support;

use App\Events\VersusRoomUpdated;
use Application\Versus\VersusRoomService;
use Domain\Versus\Room;
use Throwable;

/**
 * Publishes a room's public state on its WebSocket channel. A broadcasting outage (Reverb down) must never turn an
 * already-persisted action into a 500: clients fall back to polling the state endpoint.
 */
final class VersusBroadcaster
{
    public function __construct(private readonly VersusRoomService $versus) {}

    public function publish(Room $room): void
    {
        try {
            event(new VersusRoomUpdated($room->code, $this->versus->state($room)));
        } catch (Throwable $e) {
            report($e);
        }
    }
}
