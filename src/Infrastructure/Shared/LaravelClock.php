<?php

declare(strict_types=1);

namespace Infrastructure\Shared;

use Application\Shared\Clock;

/** Reads Laravel's clock on every call, so Carbon::setTestNow() and travel() keep working in tests. */
final class LaravelClock implements Clock
{
    public function now(): int
    {
        return now()->getTimestamp();
    }

    public function today(): string
    {
        return now()->toDateString();
    }
}
