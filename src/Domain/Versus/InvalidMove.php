<?php

declare(strict_types=1);

namespace Domain\Versus;

use RuntimeException;

final class InvalidMove extends RuntimeException implements VersusException {}
