<?php

declare(strict_types=1);

namespace Application\Shared\DTOs;

abstract readonly class SolveResultDTO
{
    /**
     * @param  list<int>  $conflicts
     */
    public function __construct(
        public string $status,
        public string $statusLabel,
        public ?string $solution,
        public array $conflicts = [],
    ) {}
}
