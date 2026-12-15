<?php

declare(strict_types=1);

namespace Domain\Versus;

enum RoomStatus: string
{
    case Waiting = 'waiting';
    case Playing = 'playing';
    case Finished = 'finished';
}
