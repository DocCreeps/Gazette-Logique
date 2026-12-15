<?php

declare(strict_types=1);

namespace Application\Shared\DTOs;

abstract readonly class HintDTO
{
    /**
     * @param  list<int>  $highlightIndices
     */
    public function __construct(
        public int $row,
        public int $col,
        public int $index,
        public int $digit,
        public string $technique,
        public string $techniqueLabel,
        public string $explanation,
        public array $highlightIndices = [],
    ) {}

    /** @return array{row: int, col: int, index: int, digit: int, technique: string, techniqueLabel: string, explanation: string, highlightIndices: list<int>} */
    public function toArray(): array
    {
        return [
            'row' => $this->row,
            'col' => $this->col,
            'index' => $this->index,
            'digit' => $this->digit,
            'technique' => $this->technique,
            'techniqueLabel' => $this->techniqueLabel,
            'explanation' => $this->explanation,
            'highlightIndices' => $this->highlightIndices,
        ];
    }
}
