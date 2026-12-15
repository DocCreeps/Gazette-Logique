<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use Illuminate\Support\Facades\RateLimiter;

/**
 * Per-client rate limiting for expensive Livewire actions (puzzle generation, solving, hints).
 *
 * Livewire actions are plain HTTP requests, so a client can replay them as fast as it likes.
 * The generator and the solvers are CPU-bound PHP, which makes them a cheap denial-of-service target.
 */
trait ThrottlesActions
{
    /**
     * Records an attempt and returns true when the client exceeded the allowed rate for this action.
     */
    protected function isThrottled(string $action, int $maxAttempts, int $decaySeconds = 60): bool
    {
        $key = sprintf('livewire:%s:%s:%s', static::class, $action, request()->ip() ?? 'unknown');

        return ! RateLimiter::attempt($key, $maxAttempts, static fn (): bool => true, $decaySeconds);
    }

    /**
     * Same as isThrottled() but shared by every visitor: caps the total amount of an expensive operation.
     */
    protected function isGloballyThrottled(string $action, int $maxAttempts, int $decaySeconds = 3600): bool
    {
        return ! RateLimiter::attempt('livewire:global:'.$action, $maxAttempts, static fn (): bool => true, $decaySeconds);
    }

    /**
     * True while the CPU time spent by every visitor on this operation, over the current window, has used up its
     * budget (in milliseconds). Unlike a count of requests, a cheap request barely consumes it: only expensive
     * generations do, so a handful of clients cannot exhaust it with trivial requests.
     */
    protected function isOverCpuBudget(string $budget, int $maxMilliseconds): bool
    {
        return RateLimiter::tooManyAttempts('livewire:cpu:'.$budget, $maxMilliseconds);
    }

    /** Charges the wall-clock time since $startedAt (an hrtime(true) reading) against the shared budget. */
    protected function chargeCpuBudget(string $budget, int $startedAt, int $windowSeconds): void
    {
        $milliseconds = max(1, intdiv(hrtime(true) - $startedAt, 1_000_000));

        RateLimiter::increment('livewire:cpu:'.$budget, $windowSeconds, $milliseconds);
    }
}
