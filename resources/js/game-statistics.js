const STORAGE_KEY = 'gazette:game-statistics:v1';
const MAX_RECORDS = 5000;
const MODES = ['sudoku', 'binairo'];
const DIFFICULTIES = ['easy', 'medium', 'hard', 'expert', 'custom'];

function readRecords() {
    try {
        const parsed = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');
        if (!Array.isArray(parsed)) return [];

        return parsed.filter((record) => (
            record && typeof record.id === 'string'
            && MODES.includes(record.mode)
            && DIFFICULTIES.includes(record.difficulty)
        ));
    } catch {
        return [];
    }
}

function numberOrZero(value) {
    const number = Number(value);
    return Number.isFinite(number) ? Math.max(0, Math.floor(number)) : 0;
}

export function recordGameCompletion(result) {
    if (!result || !result.id || !MODES.includes(result.mode) || !DIFFICULTIES.includes(result.difficulty)) {
        return false;
    }

    const records = readRecords();
    if (records.some((record) => record.id === result.id)) return false;

    const versusPlacement = numberOrZero(result.versusPlacement);
    const versusParticipants = numberOrZero(result.versusParticipants);
    const challenge = result.challenge && typeof result.challenge === 'object' && typeof result.challenge.won === 'boolean'
        ? {
            won: result.challenge.won,
            targetSeconds: numberOrZero(result.challenge.targetSeconds),
            targetErrors: numberOrZero(result.challenge.targetErrors),
            targetHints: numberOrZero(result.challenge.targetHints),
        }
        : null;

    records.push({
        id: String(result.id),
        mode: result.mode,
        difficulty: result.difficulty,
        errors: numberOrZero(result.errors),
        hintsUsed: numberOrZero(result.hintsUsed),
        elapsedSeconds: numberOrZero(result.elapsedSeconds),
        completedAt: result.completedAt || new Date().toISOString(),
        daily: Boolean(result.daily),
        versus: Boolean(result.versus),
        challenge,
        versusPlacement: result.versus && versusPlacement > 0 ? versusPlacement : null,
        versusParticipants: result.versus && versusParticipants > 0 ? versusParticipants : null,
        size: result.mode === 'binairo' ? numberOrZero(result.size) : null,
    });

    try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(records.slice(-MAX_RECORDS)));
    } catch {
        return false;
    }

    window.dispatchEvent(new CustomEvent('game-statistics-updated'));
    return true;
}

function total(records, key) {
    return records.reduce((sum, record) => sum + numberOrZero(record[key]), 0);
}

function average(records, key) {
    return records.length ? Math.round(total(records, key) / records.length) : 0;
}

export function gameStatistics() {
    return {
        records: [],
        modeFilter: 'all',
        updateListener: null,
        storageListener: null,

        init() {
            this.refresh();
            this.updateListener = () => this.refresh();
            this.storageListener = (event) => {
                if (event.key === STORAGE_KEY) this.refresh();
            };
            window.addEventListener('game-statistics-updated', this.updateListener);
            window.addEventListener('storage', this.storageListener);
        },

        destroy() {
            window.removeEventListener('game-statistics-updated', this.updateListener);
            window.removeEventListener('storage', this.storageListener);
        },

        rankLabel(index) {
            return String(index + 1).padStart(2, '0');
        },

        refresh() {
            this.records = readRecords().sort((a, b) => Date.parse(b.completedAt) - Date.parse(a.completedAt));
        },

        filteredRecords() {
            return this.modeFilter === 'all'
                ? this.records
                : this.records.filter((record) => record.mode === this.modeFilter);
        },

        visibleModes() {
            return (this.modeFilter === 'all' ? MODES : [this.modeFilter])
                .filter((mode) => this.modeStats(mode).games > 0);
        },

        summary() {
            const records = this.filteredRecords();
            return {
                games: records.length,
                errors: total(records, 'errors'),
                hints: total(records, 'hintsUsed'),
                elapsed: total(records, 'elapsedSeconds'),
                averageTime: average(records, 'elapsedSeconds'),
                averageErrors: average(records, 'errors'),
            };
        },

        modeStats(mode) {
            const records = this.records.filter((record) => record.mode === mode);
            const sizes = [...new Set(records.map((record) => record.size).filter(Boolean))].sort((a, b) => a - b);
            return {
                games: records.length,
                errors: total(records, 'errors'),
                hints: total(records, 'hintsUsed'),
                averageTime: average(records, 'elapsedSeconds'),
                averageErrors: average(records, 'errors'),
                sizes: sizes.map((size) => `${size}×${size}`).join(' · '),
            };
        },

        modeDifficultyStats(mode = null) {
            const modes = mode === null ? MODES : [mode];

            return modes.flatMap((currentMode) => DIFFICULTIES.flatMap((difficulty) => {
                const matches = this.records.filter((record) => (
                    record.mode === currentMode && record.difficulty === difficulty
                ));
                if (matches.length === 0) return [];

                return {
                    mode: currentMode,
                    modeLabel: this.modeLabel(currentMode),
                    difficulty,
                    label: this.difficultyLabel(difficulty),
                    games: matches.length,
                    errors: total(matches, 'errors'),
                    hints: total(matches, 'hintsUsed'),
                    averageTime: average(matches, 'elapsedSeconds'),
                    averageErrors: average(matches, 'errors'),
                };
            }));
        },

        globalDifficultyStats() {
            return DIFFICULTIES.flatMap((difficulty) => {
                const matches = this.records.filter((record) => record.difficulty === difficulty);
                if (matches.length === 0) return [];

                return {
                    difficulty,
                    label: this.difficultyLabel(difficulty),
                    games: matches.length,
                    errors: total(matches, 'errors'),
                    hints: total(matches, 'hintsUsed'),
                    averageTime: average(matches, 'elapsedSeconds'),
                    averageErrors: average(matches, 'errors'),
                };
            });
        },

        versusRecords() {
            return this.records.filter((record) => record.versus).slice(0, 8);
        },

        versusStats() {
            const records = this.records.filter((record) => record.versus);
            const ranked = records.filter((record) => Number.isInteger(record.versusPlacement) && record.versusPlacement > 0);
            const totalPlacement = ranked.reduce((sum, record) => sum + record.versusPlacement, 0);

            return {
                games: records.length,
                rankedGames: ranked.length,
                wins: ranked.filter((record) => record.versusPlacement === 1).length,
                podiums: ranked.filter((record) => record.versusPlacement <= 3).length,
                averagePlacement: ranked.length ? Math.round(totalPlacement / ranked.length * 10) / 10 : null,
                averageTime: average(records, 'elapsedSeconds'),
                errors: total(records, 'errors'),
                hints: total(records, 'hintsUsed'),
            };
        },

        challengeRecords() {
            return this.records.filter((record) => record.challenge && typeof record.challenge.won === 'boolean').slice(0, 8);
        },

        challengeStats() {
            const records = this.records.filter((record) => record.challenge && typeof record.challenge.won === 'boolean');
            const wins = records.filter((record) => record.challenge.won).length;

            return {
                games: records.length,
                wins,
                losses: records.length - wins,
                winRate: records.length ? Math.round((wins / records.length) * 100) : 0,
            };
        },

        recentRecords() {
            return this.filteredRecords().slice(0, 8);
        },

        bestRecords() {
            return [...this.filteredRecords()]
                .sort((a, b) => a.elapsedSeconds - b.elapsedSeconds)
                .slice(0, 5);
        },

        difficultyLabel(difficulty) {
            return ({ easy: 'Facile', medium: 'Moyen', hard: 'Difficile', expert: 'Expert', custom: 'Personnalisé' })[difficulty] || difficulty;
        },

        modeLabel(mode) {
            return mode === 'binairo' ? 'Binairo' : 'Sudoku';
        },

        formatTime(seconds) {
            const totalSeconds = numberOrZero(seconds);
            const hours = Math.floor(totalSeconds / 3600);
            const minutes = Math.floor((totalSeconds % 3600) / 60);
            const remainder = totalSeconds % 60;
            return hours > 0
                ? `${hours} h ${String(minutes).padStart(2, '0')} min`
                : `${minutes} min ${String(remainder).padStart(2, '0')} s`;
        },

        formatDate(value) {
            const date = new Date(value);
            if (Number.isNaN(date.getTime())) return '—';
            return new Intl.DateTimeFormat('fr-FR', { dateStyle: 'medium' }).format(date);
        },

        sessionKind(record) {
            if (record.versus) return 'Versus';
            if (record.challenge) return 'Défi partagé';
            return record.daily ? 'Défi du jour' : 'Partie solo';
        },

        placementLabel(placement) {
            const rank = numberOrZero(placement);
            if (rank === 0) return '—';
            return `${rank}${rank === 1 ? 're' : 'e'} place`;
        },
    };
}
