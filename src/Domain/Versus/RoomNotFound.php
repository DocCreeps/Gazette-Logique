<?php

declare(strict_types=1);

namespace Domain\Versus;

use RuntimeException;

/** The room (or the player) does not exist. */
final class RoomNotFound extends RuntimeException implements VersusException {}
