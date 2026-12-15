function handleGridKey(board, event, grid) {
    const { key } = event;
    if (key.length === 1 && grid.digitKeys.includes(key)) {
        event.preventDefault();
        board.inputDigit(Number(key));
        return;
    }

    if (['Backspace', 'Delete', '0'].includes(key)) {
        event.preventDefault();
        board.eraseCell();
        return;
    }

    const moves = { ArrowUp: [-1, 0], ArrowDown: [1, 0], ArrowLeft: [0, -1], ArrowRight: [0, 1] };
    if (!Object.hasOwn(moves, key)) return;
    event.preventDefault();
    if (board.selectedIndex === null) {
        board.selectedIndex = 0;
        return;
    }

    const { size, selectedIndex } = board;
    const [dy, dx] = moves[key];
    const row = (Math.floor(selectedIndex / size) + dy + size) % size;
    const col = (selectedIndex % size + dx + size) % size;
    board.selectedIndex = row * size + col;
}

export function handleSolverKey(board, event, grid) {
    if (['INPUT', 'TEXTAREA', 'SELECT'].includes(event.target.tagName)) return;
    handleGridKey(board, event, grid);
}

export function handleGameKey(board, event, grid, supportsNotes) {
    if (['INPUT', 'TEXTAREA', 'SELECT'].includes(event.target.tagName)) return;
    const key = event.key.toLowerCase();
    if ((event.ctrlKey || event.metaKey) && (key === 'z' || key === 'y')) {
        event.preventDefault();
        if (key === 'y' || event.shiftKey) board.redo();
        else board.undo();
        return;
    }
    if (key === 'p' || (supportsNotes && key === ' ')) {
        event.preventDefault();
        board.togglePause();
        return;
    }
    if (board.paused) return;
    if (supportsNotes && key === 'n') {
        event.preventDefault();
        board.noteMode = !board.noteMode;
        return;
    }
    handleGridKey(board, event, grid);
}
