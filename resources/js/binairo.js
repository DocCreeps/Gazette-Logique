import * as grid from './binairo/grid.js';
import { createGame } from './shared/game.js';
export { binairoSolverComponent } from './binairo/solver.js';

// Laisse le temps de passer de 0 à 1 (second clic) avant de signaler une erreur.
const MISTAKE_DELAY_MS = 1000;

const DEFAULT_HELPERS = {
    highlightLine: true,
    showLineBalances: true,
    showConflicts: true,
    checkAgainstSolution: false,
    showMistakes: true,
    showTimer: true,
};

export function binairoGameComponent(initialConfig) {
    return {
        ...createGame(initialConfig, 'Binairo', grid, DEFAULT_HELPERS),
        size: initialConfig.size || 6,
        sizeLabel: initialConfig.sizeLabel || '6×6',
        pendingCell: null,
        pendingDigit: null,
        pendingTimer: null,

        clearPendingMistake() {
            clearTimeout(this.pendingTimer);
            this.pendingCell = null;
            this.pendingDigit = null;
        },

        commitPendingMistake() {
            const idx = this.pendingCell;
            const digit = this.pendingDigit;
            if (idx === null) return;
            this.clearPendingMistake();
            if (this.cells[idx] !== digit) return;
            this.mistakes++;
            this.syncVersus();
        },

        loadGameData(payload) {
            this.clearPendingMistake();
            this.beforeGameDataLoad();
            this.size = payload.size || 6;
            this.sizeLabel = payload.sizeLabel || `${this.size}×${this.size}`;
            this.difficulty = payload.difficulty || 'easy';
            this.difficultyLabel = payload.difficultyLabel || 'Facile';
            this.cluesCount = payload.cluesCount || 0;
            this.resetGameData(payload);
            this.finishGameDataLoad();
        },

        tickTimer() {
            if (!this.versus) {
                this.elapsedSeconds++;
            } else if (this.versusStartedAt !== null && this.versusStatus === 'playing') {
                this.versusClock = Math.max(0, Math.floor((Date.now() - this.versusStartedAt) / 1000));
                this.elapsedSeconds = this.versusClock;
            }
            if (!this.versus && this.elapsedSeconds % 5 === 0) this.persistGameSession();
        },

        totalCells() {
            return this.size * this.size;
        },

        selectCell(index) {
            if (this.paused) return;

            if (this.lockedDigit !== null && !this.isGiven(index) && !this.completed) {
                this.selectedIndex = index;
                this.inputDigit(this.lockedDigit);
                return;
            }

            if (this.selectedIndex === index && !this.isGiven(index) && !this.completed) {
                // Click again on the already-selected cell to cycle: empty -> 0 -> 1 -> empty
                const current = this.cells[index];
                if (current === -1) {
                    this.inputDigit(0);
                } else if (current === 0) {
                    this.inputDigit(1);
                } else {
                    this.eraseCell();
                }
                return;
            }

            this.selectedIndex = index;
        },

        isPeer(index) {
            return this.helpers.highlightLine && grid.arePeers(this.selectedIndex, index, this.size);
        },

        lineStats(isRow, lineIdx) {
            let zeros = 0;
            let ones = 0;
            for (let offset = 0; offset < this.size; offset++) {
                const idx = isRow ? lineIdx * this.size + offset : offset * this.size + lineIdx;
                if (this.cells[idx] === 0) zeros++;
                if (this.cells[idx] === 1) ones++;
            }
            return { zeros, ones, half: this.size / 2 };
        },

        selectedRowStats() {
            if (this.selectedIndex === null) return null;
            return this.lineStats(true, Math.floor(this.selectedIndex / this.size));
        },

        selectedColStats() {
            if (this.selectedIndex === null) return null;
            return this.lineStats(false, this.selectedIndex % this.size);
        },

        // Alpine's CSP build evaluates neither `?.` nor Math / template literals in templates: the views call these instead.
        statsLabel(stats) {
            return stats ? `0:${stats.zeros}/${stats.half} · 1:${stats.ones}/${stats.half}` : '';
        },

        selectedRowStatsLabel() {
            return this.statsLabel(this.selectedRowStats());
        },

        selectedColStatsLabel() {
            return this.statsLabel(this.selectedColStats());
        },

        numberLabel() {
            return `#${this.number}`;
        },

        gridRow(index) {
            return Math.floor((index - 1) / this.size);
        },

        inputDigit(digit) {
            if (!this.canEditGrid() || this.paused || this.completed || this.selectedIndex === null) return;
            const idx = this.selectedIndex;
            if (this.isGiven(idx)) return;

            this.hint = null;

            // Même case : la saisie précédente n'était qu'une étape. Autre case : on la valide tout de suite.
            if (this.pendingCell === idx) this.clearPendingMistake();
            else this.commitPendingMistake();

            if (this.cells[idx] === digit) {
                this.eraseCell();
                return;
            }

            this.snapshot();
            this.cells[idx] = digit;

            const solutionMismatch = digit !== this.solution[idx];
            const isMistake = this.useSolution()
                ? solutionMismatch
                : grid.conflicts(this.cells, this.size).has(idx);

            if (isMistake) {
                this.pendingCell = idx;
                this.pendingDigit = digit;
                this.pendingTimer = setTimeout(() => this.commitPendingMistake(), MISTAKE_DELAY_MS);
            }

            this.checkCompletion();
            this.syncVersus();
        },

        eraseCell() {
            if (!this.canEditGrid() || this.paused || this.completed || this.selectedIndex === null) return;
            const idx = this.selectedIndex;
            if (this.isGiven(idx) || this.cells[idx] === -1) return;

            this.snapshot();
            this.cells[idx] = -1;
            this.hint = null;
            this.syncVersus();
        },

        resetBoard() {
            if (!this.canEditGrid() || this.paused || (this.versus && this.completed)) return;
            this.snapshot();
            this.cells = [...this.puzzle];
            this.completed = false;
            this.hint = null;
            this.syncVersus();
        },

        validPlacementsCount() {
            const conflictSet = grid.conflicts(this.cells, this.size);
            const total = this.totalCells();
            let count = 0;
            for (let i = 0; i < total; i++) {
                const isCorrect = this.useSolution()
                    ? this.cells[i] === this.solution[i]
                    : !conflictSet.has(i);
                if (!this.isGiven(i) && this.cells[i] !== -1 && isCorrect) {
                    count++;
                }
            }
            return count;
        },

        checkCompletion() {
            if (this.cells.includes(grid.emptyCell)) return;
            const matchesSolution = !this.useSolution() || this.cells.every((cell, index) => cell === this.solution[index]);
            if (matchesSolution && grid.conflicts(this.cells, this.size).size === 0) this.completeGame();
        },
    };
}
