<?php

declare(strict_types=1);

namespace Domain\Binairo\ValueObjects;

/**
 * Immutable next-step hint for Binairo with explanation and highlighted indices.
 */
final readonly class BinairoHint
{
    /**
     * @param  list<BinairoCoordinate>  $highlightCoordinates
     */
    public function __construct(
        public BinairoCoordinate $coordinate,
        public int $digit,
        public BinairoHintTechnique $technique,
        public string $explanation,
        public array $highlightCoordinates = [],
    ) {}
}
