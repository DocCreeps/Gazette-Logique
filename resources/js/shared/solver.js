import { hintHighlights } from './hints.js';
import { handleSolverKey } from './keyboard.js';

export function createSolver(grid, size) {
    return {
        size,
        initialCells: Array(size * size).fill(grid.emptyCell),
        cells: Array(size * size).fill(grid.emptyCell),
        selectedIndex: 0,
        status: null,
        statusMessage: '',
        serverConflicts: [],
        stepHint: null,
        ...hintHighlights('stepHint'),

        totalCells() {
            return this.size * this.size;
        },

        // 1-based template index -> row (Alpine's CSP build cannot call Math in a template).
        gridRow(index) {
            return Math.floor((index - 1) / this.size);
        },

        selectCell(index) {
            this.selectedIndex = index;
        },

        isGiven(index) {
            return this.initialCells[index] !== grid.emptyCell;
        },

        isSolvedCell(index) {
            return !this.isGiven(index) && this.cells[index] !== grid.emptyCell;
        },

        conflicts() {
            const conflicts = grid.conflicts(this.cells, this.size);
            for (const index of this.serverConflicts) conflicts.add(index);
            return conflicts;
        },

        isPeer(index) {
            return grid.arePeers(this.selectedIndex, index, this.size);
        },

        clearStatus() {
            this.status = null;
            this.statusMessage = '';
            this.serverConflicts = [];
            this.stepHint = null;
        },

        inputDigit(digit) {
            if (this.selectedIndex === null) return;
            if (this.initialCells[this.selectedIndex] !== digit) {
                this.initialCells[this.selectedIndex] = digit;
                this.clearSolved();
                return;
            }
            this.cells[this.selectedIndex] = digit;
            this.clearStatus();
        },

        eraseCell() {
            this.inputDigit(grid.emptyCell);
        },

        clearSolved() {
            this.cells = [...this.initialCells];
            this.clearStatus();
        },

        clearAll() {
            this.initialCells = Array(this.totalCells()).fill(grid.emptyCell);
            this.clearSolved();
        },

        applySolvedResult(payload) {
            this.status = payload.status;
            this.statusMessage = payload.statusMessage;
            this.serverConflicts = payload.conflicts || [];
            this.stepHint = null;
            if (payload.solvedGrid) this.cells = grid.parse(payload.solvedGrid, this.size);
        },

        applyStep(payload) {
            this.stepHint = payload.hint;
            this.status = payload.status;
            this.statusMessage = payload.statusMessage;
            if (typeof payload.hint?.index === 'number') {
                this.cells[payload.hint.index] = payload.hint.digit;
                this.selectedIndex = payload.hint.index;
            }
        },

        applySample(payload) {
            this.size = payload.size ?? size;
            this.initialCells = grid.parse(payload.grid, this.size);
            this.clearSolved();
            this.selectedIndex = 0;
        },

        solveAll() {
            this.$wire.solveAll(grid.serialize(this.initialCells));
        },

        solveStep() {
            this.$wire.solveStep(grid.serialize(this.cells));
        },

        playInGame() {
            this.$wire.playInGame(grid.serialize(this.initialCells));
        },

        handleKeydown(event) {
            handleSolverKey(this, event, grid);
        },
    };
}
