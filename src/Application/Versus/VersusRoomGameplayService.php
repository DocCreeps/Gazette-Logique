<?php

declare(strict_types=1);

namespace Application\Versus;

use Application\Binairo\UseCases\GetBinairoHint;
use Application\Shared\Clock;
use Application\Shared\DTOs\HintDTO;
use Application\Sudoku\UseCases\GetSudokuHint;
use Domain\Binairo\ValueObjects\BinairoSize;
use Domain\Versus\HintUnavailable;
use Domain\Versus\Repositories\VersusRoomRepository;
use Domain\Versus\Room;
use Domain\Versus\RoomNotFound;
use Domain\Versus\VersusRules;

/**
 * Runs in-game actions (progress, hints). The rules themselves live in the Room aggregate; this service finds the room,
 * runs the (costly) hint computation outside the lock and persists the result.
 */
final readonly class VersusRoomGameplayService
{
    public function __construct(
        private VersusRoomRepository $rooms,
        private VersusRules $rules,
        private GetSudokuHint $sudokuHint,
        private GetBinairoHint $binairoHint,
        private Clock $clock,
    ) {}

    public function progress(string $code, string $playerId, string $grid): Room
    {
        return $this->rooms->update(strtoupper($code), function (Room $room) use ($playerId, $grid): void {
            $room->submitGrid($playerId, $grid, $this->now(), $this->rules);
        });
    }

    /** @return array{room: Room, hint: HintDTO} */
    public function hint(string $code, string $playerId): array
    {
        $room = $this->rooms->find(strtoupper($code)) ?? throw new RoomNotFound('Room introuvable.');
        $player = $room->assertHintAvailable($playerId, $this->now(), $this->rules);

        // The stored grid is authoritative: a client cannot steer a hint with an unvalidated grid.
        $puzzle = $room->puzzle;
        $hint = $puzzle->isBinairo()
            ? $this->binairoHint->execute($player->grid, BinairoSize::from($puzzle->gridSize()))
            : $this->sudokuHint->execute($player->grid);
        if ($hint === null) {
            throw new HintUnavailable('Aucun indice disponible pour cette grille.');
        }

        $room = $this->rooms->update($room->code, function (Room $current) use ($playerId): void {
            $current->consumeHint($playerId, $this->now(), $this->rules);
        });

        return ['room' => $room, 'hint' => $hint];
    }

    private function now(): int
    {
        return $this->clock->now();
    }
}
