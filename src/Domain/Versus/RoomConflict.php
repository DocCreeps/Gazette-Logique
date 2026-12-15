<?php

declare(strict_types=1);

namespace Domain\Versus;

use RuntimeException;

/** The action conflicts with the current state of the room. */
final class RoomConflict extends RuntimeException implements VersusException {}
