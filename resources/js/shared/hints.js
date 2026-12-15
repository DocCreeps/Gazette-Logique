export function hintHighlights(property) {
    return {
        isHintTarget(index) {
            return this[property]?.index === index;
        },

        isHintHighlighted(index) {
            const hint = this[property];
            return hint?.index !== index && Array.isArray(hint?.highlightIndices) && hint.highlightIndices.includes(index);
        },
    };
}

function versusDelay(game) {
    return Math.max(0, Number(game.versus.hintDelaySeconds ?? 60));
}

function rechargeClock(game) {
    return game.versus ? Math.max(0, game.versusClock - versusDelay(game)) : game.elapsedSeconds;
}

export function gameHints({ showFirstHintCountdown }) {
    return {
        ...hintHighlights('hint'),

        applyHint(detail) {
            this.hint = detail?.hint ?? null;
            if (typeof detail?.hintsUsed === 'number') this.hintsUsed = detail.hintsUsed;
            if (typeof this.hint?.index === 'number') this.selectedIndex = this.hint.index;
            this.scheduleSessionSave?.();
        },

        unlockedHintsTotal() {
            if (this.versus && (this.versusStatus !== 'playing' || this.versusClock < versusDelay(this))) return 0;
            const byTime = Math.floor(rechargeClock(this) / this.rechargeSeconds);
            const byPlacements = Math.floor(this.validPlacementsCount() / this.rechargePlacements);
            const versusFirstHint = this.versus ? 1 : 0;
            return Math.min(this.maxHints, versusFirstHint + byTime + byPlacements);
        },

        hintsAvailable() {
            return Math.max(0, this.unlockedHintsTotal() - this.hintsUsed);
        },

        hasReachedMaxHints() {
            return this.hintsUsed >= this.maxHints;
        },

        secondsUntilNextHint() {
            if (this.versus) {
                const remaining = versusDelay(this) - this.versusClock;
                if (remaining > 0 || (showFirstHintCountdown && this.hintsUsed === 0)) return Math.max(0, remaining);
            }
            return this.rechargeSeconds - (rechargeClock(this) % this.rechargeSeconds);
        },

        placementsUntilNextHint() {
            return this.rechargePlacements - (this.validPlacementsCount() % this.rechargePlacements);
        },

        hintRechargeProgress() {
            if (this.unlockedHintsTotal() >= this.maxHints) return 100;
            if (this.versus) {
                const delay = versusDelay(this);
                const firstHint = showFirstHintCountdown ? this.hintsUsed === 0 : this.versusClock < delay;
                if (firstHint) return delay === 0 ? 100 : Math.min(100, Math.round(this.versusClock / delay * 100));
            }
            const time = (rechargeClock(this) % this.rechargeSeconds) / this.rechargeSeconds;
            const placements = (this.validPlacementsCount() % this.rechargePlacements) / this.rechargePlacements;
            return Math.round(Math.max(time, placements) * 100);
        },

        canRequestHint() {
            return !this.paused && !this.completed && (!this.versus || this.versus.allowHints !== false)
                && !this.hasReachedMaxHints() && this.hintsAvailable() > 0;
        },

        askHint() {
            if (!this.canRequestHint()) return;
            if (this.versus) this.requestVersusHint();
            else this.$wire.requestHint(this.currentGridString());
        },
    };
}
