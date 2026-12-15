<?php

declare(strict_types=1);

namespace Domain\Versus;

use RuntimeException;

/** The caller is not allowed to perform this action. */
final class ActionNotAllowed extends RuntimeException implements VersusException {}
