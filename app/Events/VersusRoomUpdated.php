<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

final class VersusRoomUpdated implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;

    /** @param array<string, mixed> $state */
    public function __construct(public readonly string $roomCode, public readonly array $state) {}

    public function broadcastOn(): array
    {
        return [new Channel('versus.'.$this->roomCode)];
    }

    public function broadcastAs(): string
    {
        return 'versus.room.updated';
    }

    /** @return array{state: array<string, mixed>} */
    public function broadcastWith(): array
    {
        return ['state' => $this->state];
    }
}
