function capture(board) {
    const state = { cells: [...board.cells] };
    if (board.notes) state.notes = board.notes.map((digits) => [...digits]);
    return state;
}

function restore(board, from, to) {
    if (board.paused || board.completed || !from.length) return;
    to.push(capture(board));
    const state = from.pop();
    board.cells = state.cells;
    if (state.notes) board.notes = state.notes;
    board.hint = null;
    board.syncVersus();
}

export const historyMethods = {
    snapshot() {
        this.history.push(capture(this));
        if (this.history.length > 150) this.history.shift();
        this.redoStack = [];
    },

    undo() {
        restore(this, this.history, this.redoStack);
    },

    redo() {
        restore(this, this.redoStack, this.history);
    },
};
