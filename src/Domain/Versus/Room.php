<?php

declare(strict_types=1);

namespace Domain\Versus;

use Domain\Shared\ValueObjects\GameMode;

/**
 * Aggregate root of a Versus match: players, lifecycle (waiting → playing → finished) and every rule that changes them.
 * Callers never touch players or the status directly; each business operation lives here and checks its own invariants.
 *
 * @phpstan-import-type PlayerData from Player
 *
 * @phpstan-type RoomNotification array{id: string, type: string, message: string}
 * @phpstan-type RoomData array{
 *     code: string,
 *     mode?: string,
 *     size?: int|null,
 *     size_label?: string|null,
 *     visibility: string,
 *     difficulty: string,
 *     max_players: int,
 *     allow_hints: bool,
 *     hint_delay_seconds?: int,
 *     helpers?: array<string, bool>,
 *     status: string,
 *     notifications?: array<int, RoomNotification>,
 *     puzzle: string,
 *     solution: string,
 *     number?: int|null,
 *     started_at?: int|null,
 *     rematch_code?: string|null,
 *     created_at: int,
 *     updated_at?: int,
 *     players: array<string, PlayerData>,
 *     revision?: int
 * }
 */
final class Room
{
    private const int MAX_NOTIFICATIONS = 20;

    public private(set) RoomStatus $status = RoomStatus::Waiting;

    public private(set) ?int $startedAt = null;

    public private(set) ?string $rematchCode = null;

    public private(set) int $revision = 0;

    public private(set) int $updatedAt;

    /** @var array<string, Player> */
    private array $players = [];

    /** @var list<RoomNotification> */
    public private(set) array $notifications = [];

    private function __construct(
        public readonly string $code,
        public readonly RoomPuzzle $puzzle,
        public readonly RoomSettings $settings,
        public readonly int $createdAt,
    ) {
        $this->updatedAt = $createdAt;
    }

    public static function open(string $code, RoomPuzzle $puzzle, RoomSettings $settings, int $now): self
    {
        return new self(strtoupper($code), $puzzle, $settings, $now);
    }

    /** @param RoomData $data */
    public static function fromArray(array $data): self
    {
        $mode = GameMode::tryFrom((string) ($data['mode'] ?? '')) ?? GameMode::Sudoku;
        $room = new self(
            $data['code'],
            new RoomPuzzle($mode, $data['size'] ?? null, $data['size_label'] ?? null, $data['difficulty'], $data['puzzle'], $data['solution'], $data['number'] ?? null),
            new RoomSettings($data['visibility'], $data['max_players'], $data['allow_hints'], $data['hint_delay_seconds'] ?? 60, $data['helpers'] ?? []),
            $data['created_at'],
        );

        $room->status = RoomStatus::from($data['status']);
        $room->startedAt = $data['started_at'] ?? null;
        $room->rematchCode = $data['rematch_code'] ?? null;
        $room->revision = $data['revision'] ?? 0;
        $room->updatedAt = $data['updated_at'] ?? $data['created_at'];
        $room->notifications = array_values($data['notifications'] ?? []);
        foreach ($data['players'] as $id => $player) {
            $room->players[(string) $id] = Player::fromArray($player);
        }

        return $room;
    }

    /** @return RoomData */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'mode' => $this->puzzle->mode->value,
            'size' => $this->puzzle->size,
            'size_label' => $this->puzzle->sizeLabel,
            'visibility' => $this->settings->visibility,
            'difficulty' => $this->puzzle->difficulty,
            'max_players' => $this->settings->maxPlayers,
            'allow_hints' => $this->settings->allowHints,
            'hint_delay_seconds' => $this->settings->hintDelaySeconds,
            'helpers' => $this->settings->helpers,
            'status' => $this->status->value,
            'notifications' => $this->notifications,
            'puzzle' => $this->puzzle->grid,
            'solution' => $this->puzzle->solution,
            'number' => $this->puzzle->number,
            'started_at' => $this->startedAt,
            'rematch_code' => $this->rematchCode,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
            'players' => array_map(static fn (Player $player): array => $player->toArray(), $this->players),
            'revision' => $this->revision,
        ];
    }

    // ------------------------------------------------------------------ queries

    /** @return array<string, Player> */
    public function players(): array
    {
        return $this->players;
    }

    public function playerCount(): int
    {
        return count($this->players);
    }

    /** @throws ActionNotAllowed */
    public function player(string $playerId): Player
    {
        return $this->players[$playerId] ?? throw new ActionNotAllowed('Joueur inconnu.');
    }

    public function playerForToken(?string $token): ?Player
    {
        if ($token === null || $token === '') {
            return null;
        }

        $hash = hash('sha256', $token);
        foreach ($this->players as $player) {
            if ($player->matchesToken($hash)) {
                return $player;
            }
        }

        return null;
    }

    public function playerFromOrigin(string $originId): ?Player
    {
        foreach ($this->players as $player) {
            if ($player->originId === $originId) {
                return $player;
            }
        }

        return null;
    }

    public function isPublic(): bool
    {
        return $this->settings->visibility === 'public';
    }

    public function isFull(): bool
    {
        return $this->playerCount() >= $this->settings->maxPlayers;
    }

    public function isPublicAndJoinable(): bool
    {
        return $this->isPublic()
            && $this->status === RoomStatus::Waiting
            && $this->playerCount() > 0
            && ! $this->isFull();
    }

    /**
     * Cells of the player's grid that differ from the solution. Computed on the server so the solution is never sent
     * to the browser; empty unless the room checks against the solution. The value is returned with the index so the
     * client can ignore a stale answer once the cell has been edited again.
     *
     * @return list<array{index: int, value: string}>
     */
    public function mistakesFor(string $playerId): array
    {
        if (! $this->settings->checksAgainstSolution()) {
            return [];
        }

        $grid = $this->player($playerId)->grid;
        $blank = $this->puzzle->blank();
        $mistakes = [];
        for ($index = 0; $index < $this->puzzle->totalCells(); $index++) {
            if ($this->puzzle->grid[$index] === $blank && $grid[$index] !== $blank && $grid[$index] !== $this->puzzle->solution[$index]) {
                $mistakes[] = ['index' => $index, 'value' => $grid[$index]];
            }
        }

        return $mistakes;
    }

    // ------------------------------------------------------------------ lifecycle

    /** @throws RoomConflict */
    public function assertJoinable(): void
    {
        if ($this->status !== RoomStatus::Waiting) {
            throw new RoomConflict('Cette partie a déjà commencé.');
        }
        if ($this->isFull()) {
            throw new RoomConflict('Cette room est complète.');
        }
    }

    public function admit(Player $player): void
    {
        $this->assertJoinable();
        $this->players[$player->id] = $player;
    }

    /** Adds the very first player of a freshly opened room (the host), bypassing the join checks. */
    public function seatHost(Player $host): void
    {
        $this->players[$host->id] = $host;
    }

    public function markReady(string $playerId): void
    {
        if ($this->status !== RoomStatus::Waiting) {
            throw new RoomConflict('La partie a déjà commencé.');
        }

        $this->player($playerId)->markReady();
    }

    public function start(string $playerId, int $now): void
    {
        if (! $this->player($playerId)->isHost) {
            throw new ActionNotAllowed('Seul l’hôte peut démarrer la partie.');
        }
        if ($this->status !== RoomStatus::Waiting) {
            throw new RoomConflict('La partie a déjà commencé.');
        }
        if ($this->playerCount() < 2) {
            throw new RoomConflict('Il faut au moins deux joueurs pour démarrer.');
        }

        $this->status = RoomStatus::Playing;
        $this->startedAt = $now;
    }

    /**
     * Validates a submitted grid, scores it and finishes the match when everybody is done.
     * Given digits can never be modified; mistakes are counted when a cell becomes wrong (rule conflict, or
     * mismatch with the solution when the room checks against it).
     *
     * @throws RoomConflict
     * @throws InvalidMove
     */
    public function submitGrid(string $playerId, string $grid, int $now, VersusRules $rules): void
    {
        if ($this->status !== RoomStatus::Playing) {
            throw new RoomConflict('La partie n’est pas en cours.');
        }

        $player = $this->player($playerId);
        if ($player->hasCompleted()) {
            throw new RoomConflict('Votre grille est déjà terminée.');
        }

        $mode = $this->puzzle->mode;
        $size = $this->puzzle->gridSize();
        $total = $this->puzzle->totalCells();
        $blank = $this->puzzle->blank();
        $given = $this->puzzle->grid;
        $oldGrid = $player->grid;

        $checkAgainstSolution = $this->settings->checksAgainstSolution();
        $conflicts = $checkAgainstSolution ? [] : $rules->conflictIndices($mode, $size, $grid);
        $emptyCells = $total - strlen(str_replace($blank, '', $given));
        $filledCells = 0;
        $errors = $player->errors;

        for ($index = 0; $index < $total; $index++) {
            if ($given[$index] !== $blank && $grid[$index] !== $given[$index]) {
                throw new InvalidMove('Les chiffres de départ ne peuvent pas être modifiés.');
            }

            if ($given[$index] === $blank && $grid[$index] !== $blank) {
                $filledCells++;
                $isMistake = $checkAgainstSolution ? $grid[$index] !== $this->puzzle->solution[$index] : isset($conflicts[$index]);
                if ($oldGrid[$index] !== $grid[$index] && $isMistake) {
                    $errors++;
                }
            }
        }

        foreach ($rules->completedUnits($oldGrid, $grid, $mode, $size) as $unit) {
            $this->notify($unit['type'], $player->nickname.' a complété '.$unit['label'].'.');
        }

        $completed = hash_equals($this->puzzle->solution, $grid);
        $elapsed = max(0, $now - (int) $this->startedAt);

        $player->recordProgress(
            $grid,
            (int) round($filledCells / max(1, $emptyCells) * 100),
            $errors,
            $elapsed,
            $completed ? $now : null,
            $now,
        );

        if ($completed) {
            $this->notify('finished', sprintf(
                '%s a terminé en %02d:%02d avec %d %s.',
                $player->nickname,
                intdiv($elapsed, 60),
                $elapsed % 60,
                $errors,
                $errors === 1 ? 'erreur' : 'erreurs',
            ));
        }

        $this->notifications = array_slice($this->notifications, -self::MAX_NOTIFICATIONS);

        if (array_all($this->players, static fn (Player $other): bool => $other->hasCompleted())) {
            $this->status = RoomStatus::Finished;
        }

        $this->reconcile($now);
    }

    // ------------------------------------------------------------------ hints

    /**
     * Pre-flight check done before the (costly) hint is computed.
     *
     * @throws ActionNotAllowed|RoomConflict|HintLocked
     */
    public function assertHintAvailable(string $playerId, int $now, VersusRules $rules): Player
    {
        $player = $this->player($playerId);

        if (! $this->settings->allowHints) {
            throw new ActionNotAllowed('Les indices sont désactivés dans cette room.');
        }
        if ($this->status !== RoomStatus::Playing || $player->hasCompleted()) {
            throw new RoomConflict('Les indices ne sont plus disponibles.');
        }
        if ($player->hintsUsed >= VersusRules::MAX_HINTS) {
            throw new RoomConflict('Vous avez utilisé les deux indices de cette room.');
        }
        // The stored grid is authoritative: a client cannot unlock or steer a hint with an unvalidated grid.
        if ($player->hintsUsed >= $rules->unlockedHints($this, $player->grid, $now)) {
            throw new HintLocked($rules->hintLockedMessage($this, $player, $now));
        }

        return $player;
    }

    /** Spends one hint; re-checks the quota because the room may have changed since the pre-flight check. */
    public function consumeHint(string $playerId, int $now, VersusRules $rules): void
    {
        $player = $this->player($playerId);

        if ($player->hintsUsed >= VersusRules::MAX_HINTS) {
            throw new RoomConflict('Vous avez utilisé les deux indices de cette room.');
        }
        if ($player->hintsUsed >= $rules->unlockedHints($this, $player->grid, $now)) {
            throw new RoomConflict('Cet indice ne s’est pas encore débloqué.');
        }

        $player->useHint();
    }

    // ------------------------------------------------------------------ presence

    public function markSeen(string $playerId, int $now): void
    {
        ($this->players[$playerId] ?? null)?->markSeen($now);
    }

    public function needsPresenceRefresh(string $playerId, int $now): bool
    {
        return $now - ($this->players[$playerId]->lastSeenAt ?? 0) >= VersusRules::PRESENCE_REFRESH_SECONDS;
    }

    /** Whether reconcile() would change anything (cheap read-only probe, used to skip useless writes). */
    public function needsReconciliation(int $now): bool
    {
        if ($this->players === []) {
            return false;
        }

        return match ($this->status) {
            RoomStatus::Waiting => $this->hostSuccessor($now) !== null,
            RoomStatus::Playing => $this->shouldFinish($now),
            default => false,
        };
    }

    /**
     * Repairs rooms whose players went away: a waiting room hands the host role to a connected player, and a playing
     * room ends once someone finished and every other player has been silent for too long.
     */
    public function reconcile(int $now): void
    {
        if ($this->players === []) {
            return;
        }

        if ($this->status === RoomStatus::Waiting) {
            $successor = $this->hostSuccessor($now);
            if ($successor !== null) {
                array_find($this->players, static fn (Player $player): bool => $player->isHost)?->stepDown();
                $successor->becomeHost();
            }

            return;
        }

        if ($this->status === RoomStatus::Playing && $this->shouldFinish($now)) {
            $this->status = RoomStatus::Finished;
        }
    }

    /** The connected player who takes over when the host of a waiting room is gone; null when nothing has to change. */
    private function hostSuccessor(int $now): ?Player
    {
        $host = array_find($this->players, static fn (Player $player): bool => $player->isHost);
        if ($host !== null && $host->isConnected($now)) {
            return null;
        }

        return array_find($this->players, static fn (Player $player): bool => ! $player->isHost && $player->isConnected($now));
    }

    /** A playing room ends once someone finished and every other player has been silent for too long. */
    private function shouldFinish(int $now): bool
    {
        $someoneFinished = false;
        foreach ($this->players as $player) {
            if ($player->hasCompleted()) {
                $someoneFinished = true;

                continue;
            }
            if ($now - $player->lastSeenAt <= VersusRules::FORFEIT_AFTER_SECONDS) {
                return false;
            }
        }

        return $someoneFinished;
    }

    // ------------------------------------------------------------------ rematch

    /** @throws RoomConflict */
    public function assertRematchable(string $playerId): void
    {
        $this->player($playerId);
        if ($this->status !== RoomStatus::Finished) {
            throw new RoomConflict('La revanche n’est possible qu’une fois la partie terminée.');
        }
    }

    /** Only the first caller links its rematch room. */
    public function linkRematch(string $rematchCode): void
    {
        $this->rematchCode ??= $rematchCode;
    }

    public function hasRematch(): bool
    {
        return $this->rematchCode !== null && $this->rematchCode !== '';
    }

    // ------------------------------------------------------------------ persistence bookkeeping

    public function bumpRevision(int $now): void
    {
        $this->revision++;
        $this->updatedAt = $now;
    }

    private function notify(string $type, string $message): void
    {
        $this->notifications[] = ['id' => $this->uuid(), 'type' => $type, 'message' => $message];
    }

    private function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0F) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3F) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
