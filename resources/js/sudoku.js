import * as grid from './sudoku/grid.js';
import { createGame } from './shared/game.js';
export { sudokuSolverComponent } from './sudoku/solver.js';

const DEFAULT_HELPERS = {
    highlightPeers: true,
    highlightSameDigits: true,
    showConflicts: true,
    checkAgainstSolution: false,
    showMistakes: true,
    autoRemoveNotes: true,
    autoNotes: false,
    showRemainingCounts: true,
    showTimer: true,
};

export function sudokuGameComponent(initialConfig) {
    return {
        ...createGame(initialConfig, 'Sudoku', grid, DEFAULT_HELPERS),
        size: 9,
        notes: [],
        noteMode: false,

        loadGameData(payload) {
            this.beforeGameDataLoad();
            this.resetGameData(payload);
            this.notes = Array.from({ length: 81 }, () => []);
            this.noteMode = false;
            this.difficulty = payload.difficulty;
            this.difficultyLabel = payload.difficultyLabel;
            this.cluesCount = payload.cluesCount;
            if (this.helpers.autoNotes) this.refreshAutoNotes();
            this.finishGameDataLoad();
        },

        tickTimer() {
            this.elapsedSeconds++;
            if (this.versus && this.versusStartedAt !== null) {
                this.versusClock = Math.max(0, Math.floor((Date.now() - this.versusStartedAt) / 1000));
            }
            if (this.elapsedSeconds % 5 === 0) this.persistGameSession();
        },

        selectCell(index) {
            if (this.paused) return;
            this.selectedIndex = index;

            if (this.lockedDigit !== null && !this.isGiven(index) && !this.completed) {
                this.inputDigit(this.lockedDigit);
            }
        },

        isPeer(index) {
            return this.helpers.highlightPeers && grid.arePeers(this.selectedIndex, index);
        },

        isSameDigit(index) {
            if (!this.helpers.highlightSameDigits || this.selectedIndex === null) {
                return false;
            }
            const selectedValue = this.cells[this.selectedIndex];
            return selectedValue !== 0 && this.cells[index] === selectedValue && index !== this.selectedIndex;
        },

        inputDigit(digit) {
            if (!this.canEditGrid() || this.paused || this.completed || this.selectedIndex === null) return;
            const idx = this.selectedIndex;
            if (this.isGiven(idx)) return;

            this.hint = null;

            if (this.noteMode) {
                if (this.cells[idx] !== 0) return;
                this.snapshot();
                const current = this.notes[idx];
                if (current.includes(digit)) {
                    this.notes[idx] = current.filter((d) => d !== digit);
                } else {
                    this.notes[idx] = [...current, digit].sort((a, b) => a - b);
                }
                return;
            }

            if (this.cells[idx] === digit) {
                this.eraseCell();
                return;
            }

            this.snapshot();
            this.cells[idx] = digit;
            this.notes[idx] = [];

            const solutionMismatch = digit !== this.solution[idx];
            if (!this.versus) {
                const isMistake = this.useSolution()
                    ? solutionMismatch
                    : grid.conflicts(this.cells).has(idx);

                if (isMistake) this.mistakes++;
            }

            if (!(this.useSolution() && solutionMismatch) && this.helpers.autoRemoveNotes) {
                this.removeNoteFromPeers(idx, digit);
            }

            if (this.helpers.autoNotes) {
                this.refreshAutoNotes();
            }

            this.checkCompletion();
            this.syncVersus();
        },

        removeNoteFromPeers(index, digit) {
            for (let i = 0; i < this.notes.length; i++) {
                if (grid.arePeers(index, i) && this.notes[i].includes(digit)) {
                    this.notes[i] = this.notes[i].filter((value) => value !== digit);
                }
            }
        },

        eraseCell() {
            if (!this.canEditGrid() || this.paused || this.completed || this.selectedIndex === null) return;
            const idx = this.selectedIndex;
            if (this.isGiven(idx)) return;
            if (this.cells[idx] === 0 && this.notes[idx].length === 0) return;

            this.snapshot();
            this.cells[idx] = 0;
            this.notes[idx] = [];
            this.hint = null;

            if (this.helpers.autoNotes) {
                this.refreshAutoNotes();
            }
            this.syncVersus();
        },

        refreshAutoNotes() {
            for (let i = 0; i < 81; i++) {
                if (this.cells[i] === 0) {
                    this.notes[i] = grid.computeCandidates(this.cells, i);
                } else {
                    this.notes[i] = [];
                }
            }
        },

        fillAllCandidates() {
            if (this.paused || this.completed) return;
            this.snapshot();
            this.refreshAutoNotes();
        },

        clearAllNotes() {
            if (this.paused || this.completed) return;
            this.snapshot();
            this.notes = Array.from({ length: 81 }, () => []);
        },

        resetBoard() {
            if (!this.canEditGrid() || this.paused || (this.versus && this.completed)) return;
            this.snapshot();
            this.cells = [...this.puzzle];
            this.notes = Array.from({ length: 81 }, () => []);
            this.completed = false;
            this.hint = null;
            if (this.helpers.autoNotes) {
                this.refreshAutoNotes();
            }
            this.syncVersus();
        },

        validPlacementsCount() {
            const conflictSet = grid.conflicts(this.cells);
            let count = 0;
            for (let i = 0; i < 81; i++) {
                const isValid = this.useSolution()
                    ? this.cells[i] === this.solution[i]
                    : !conflictSet.has(i);
                if (!this.isGiven(i) && this.cells[i] !== 0 && isValid) {
                    count++;
                }
            }
            return count;
        },

        // Alpine's CSP build evaluates no Math / String / template literals in templates: the views call these instead.
        remainingLabel(digit) {
            return `${Math.max(0, this.remainingCount(digit))} rest.`;
        },

        numberLabel() {
            return `#${String(this.number).padStart(6, '0')}`;
        },

        gridRow(index) {
            return Math.floor((index - 1) / this.size);
        },

        remainingCount(digit) {
            let count = 9;
            for (let i = 0; i < 81; i++) {
                if (this.cells[i] === digit) count--;
            }
            return count;
        },

        checkCompletion() {
            if (!this.cells.includes(grid.emptyCell) && grid.conflicts(this.cells).size === 0) this.completeGame();
        },
    };
}
