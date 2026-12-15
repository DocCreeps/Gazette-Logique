<?php

declare(strict_types=1);

namespace Application\Shared;

/** The current time, as a port: the application layer reads it here instead of from a framework helper. */
interface Clock
{
    /** The current unix timestamp, in seconds. */
    public function now(): int;

    /** The current date as Y-m-d, in the application timezone. */
    public function today(): string;
}
