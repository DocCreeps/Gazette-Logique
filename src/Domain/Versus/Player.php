<?php

declare(strict_types=1);

namespace Domain\Versus;

/**
 * A participant of a room. State only changes through the intention-revealing methods below
 * (the properties are readable everywhere, writable only here).
 *
 * @phpstan-type PlayerData array{
 *     id: string,
 *     token_hash: string,
 *     origin_id?: string|null,
 *     nickname: string,
 *     is_host: bool,
 *     is_ready: bool,
 *     grid: string,
 *     progress: int,
 *     errors: int,
 *     hints_used: int,
 *     elapsed_seconds: int,
 *     completed_at: int|null,
 *     last_seen_at?: int
 * }
 */
final class Player
{
    public function __construct(
        public readonly string $id,
        public private(set) string $tokenHash,
        public readonly ?string $originId,
        public readonly string $nickname,
        public private(set) bool $isHost,
        public private(set) bool $isReady,
        public private(set) string $grid,
        public private(set) int $progress = 0,
        public private(set) int $errors = 0,
        public private(set) int $hintsUsed = 0,
        public private(set) int $elapsedSeconds = 0,
        public private(set) ?int $completedAt = null,
        public private(set) int $lastSeenAt = 0,
    ) {}

    /** @param PlayerData $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tokenHash: $data['token_hash'],
            originId: $data['origin_id'] ?? null,
            nickname: $data['nickname'],
            isHost: $data['is_host'],
            isReady: $data['is_ready'],
            grid: $data['grid'],
            progress: $data['progress'],
            errors: $data['errors'],
            hintsUsed: $data['hints_used'],
            elapsedSeconds: $data['elapsed_seconds'],
            completedAt: $data['completed_at'],
            lastSeenAt: $data['last_seen_at'] ?? 0,
        );
    }

    /** @return PlayerData */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'token_hash' => $this->tokenHash,
            'origin_id' => $this->originId,
            'nickname' => $this->nickname,
            'is_host' => $this->isHost,
            'is_ready' => $this->isReady,
            'grid' => $this->grid,
            'progress' => $this->progress,
            'errors' => $this->errors,
            'hints_used' => $this->hintsUsed,
            'elapsed_seconds' => $this->elapsedSeconds,
            'completed_at' => $this->completedAt,
            'last_seen_at' => $this->lastSeenAt,
        ];
    }

    public function matchesToken(string $tokenHash): bool
    {
        return hash_equals($this->tokenHash, $tokenHash);
    }

    public function hasCompleted(): bool
    {
        return $this->completedAt !== null;
    }

    public function isConnected(int $now): bool
    {
        return ($now - $this->lastSeenAt) <= VersusRules::PRESENCE_TIMEOUT_SECONDS;
    }

    public function rotateToken(string $tokenHash, int $now): void
    {
        $this->tokenHash = $tokenHash;
        $this->lastSeenAt = $now;
    }

    public function markSeen(int $now): void
    {
        $this->lastSeenAt = $now;
    }

    public function markReady(): void
    {
        $this->isReady = true;
    }

    public function becomeHost(): void
    {
        $this->isHost = true;
        $this->isReady = true;
    }

    public function stepDown(): void
    {
        $this->isHost = false;
    }

    public function useHint(): void
    {
        $this->hintsUsed++;
    }

    public function recordProgress(string $grid, int $progress, int $errors, int $elapsedSeconds, ?int $completedAt, int $now): void
    {
        $this->grid = $grid;
        $this->progress = $progress;
        $this->errors = $errors;
        $this->elapsedSeconds = $elapsedSeconds;
        $this->completedAt = $completedAt;
        $this->lastSeenAt = $now;
    }
}
