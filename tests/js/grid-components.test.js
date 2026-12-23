import assert from 'node:assert/strict';
import test from 'node:test';
import { binairoGameComponent, binairoSolverComponent } from '../../resources/js/binairo.js';
import { sudokuGameComponent, sudokuSolverComponent } from '../../resources/js/sudoku.js';

function press(component, key, tagName = 'DIV') {
    let prevented = false;
    component.handleKeydown({ key, target: { tagName }, preventDefault() { prevented = true; } });
    return prevented;
}

function useLocalStorage(t, entries = []) {
    const storage = new Map(entries);
    const previous = Object.getOwnPropertyDescriptor(globalThis, 'localStorage');
    Object.defineProperty(globalThis, 'localStorage', {
        configurable: true,
        value: { getItem: (key) => storage.get(key) ?? null, setItem: (key, value) => storage.set(key, value) },
    });
    t.after(() => {
        if (previous) Object.defineProperty(globalThis, 'localStorage', previous);
        else delete globalThis.localStorage;
    });
    return storage;
}

for (const [mode, makeSolver, size, empty] of [
    ['sudoku', sudokuSolverComponent, 9, 0],
    ['binairo', binairoSolverComponent, 8, -1],
]) {
    test(`${mode} solver keeps givens separate from solved cells and sends the current step grid`, () => {
        const solver = makeSolver(size);
        solver.inputDigit(1);
        solver.applyStep({ hint: { index: 1, digit: 1, highlightIndices: [0, 1] }, status: 'unique' });
        assert.equal(solver.isGiven(0), true);
        assert.equal(solver.isSolvedCell(1), true);
        assert.equal(solver.isHintHighlighted(0), true);
        assert.equal(solver.isHintHighlighted(1), false);
        assert.equal(solver.isHintTarget(1), true);
        const calls = [];
        solver.$wire = {
            solveAll: (...args) => calls.push(args),
            solveStep: (...args) => calls.push(args),
        };
        solver.solveAll();
        solver.solveStep();
        const blank = mode === 'sudoku' ? '0' : '.';
        assert.deepEqual(calls, [
            ['1' + blank.repeat(size * size - 1)],
            ['11' + blank.repeat(size * size - 2)],
        ]);
        solver.clearSolved();
        assert.equal(solver.cells[1], empty);
        assert.equal(solver.cells[0], 1);
        assert.equal(solver.stepHint, null);
    });

    test(`${mode} keyboard wraps within the grid and interprets zero correctly`, () => {
        const solver = makeSolver(size);
        press(solver, 'ArrowUp');
        assert.equal(solver.selectedIndex, size * (size - 1));
        press(solver, 'ArrowLeft');
        assert.equal(solver.selectedIndex, size * size - 1);
        press(solver, '1');
        assert.equal(press(solver, 'Delete', 'INPUT'), false);
        assert.equal(solver.isGiven(solver.selectedIndex), true);
        press(solver, '0');
        assert.equal(solver.isGiven(solver.selectedIndex), mode === 'binairo');
    });
}

test('resizing and loading a Binairo sample update the bounds used by the solver', () => {
    const solver = binairoSolverComponent();
    solver.applyResized({ size: 12 });
    assert.equal(solver.cells.length, 144);
    solver.applySample({ size: 8, grid: '0' + '.'.repeat(63) });
    press(solver, 'ArrowLeft');
    assert.equal(solver.selectedIndex, 7);
    assert.equal(solver.isGiven(0), true);
    assert.equal(solver.cells.length, 64);
});

test('Sudoku history restores notes and resetting a versus grid synchronizes once', () => {
    const config = { puzzle: '0'.repeat(81), versus: { code: 'room', playerId: 'player', initialState: { status: 'playing' } } };
    const game = sudokuGameComponent(config);
    game.loadGameData(config);
    let syncs = 0;
    game.syncVersus = () => syncs++;
    game.selectCell(0);
    press(game, 'n');
    press(game, '4');
    press(game, 'n');
    press(game, '1');
    game.undo();
    assert.deepEqual(game.notes[0], [4]);
    assert.equal(game.cells[0], 0);
    game.redo();
    assert.deepEqual(game.notes[0], []);
    assert.equal(game.cells[0], 1);
    const beforeReset = syncs;
    game.resetBoard();
    assert.equal(syncs, beforeReset + 1);
    assert.equal(game.currentGridString(), config.puzzle);
});

for (const [mode, makeGame, blank] of [
    ['sudoku', sudokuGameComponent, '0'.repeat(81)],
    ['binairo', binairoGameComponent, '.'.repeat(36)],
]) {
    test(`${mode} ignores moves before the start and after the round ends`, () => {
        const config = { puzzle: blank, versus: { allowHints: false } };
        const game = makeGame(config);
        game.loadGameData(config);
        for (const status of ['waiting', 'finished']) {
            game.versusStatus = status;
            press(game, 'ArrowRight');
            press(game, '1');
            game.selectCell(0);
            game.inputDigit(1);
            assert.equal(game.currentGridString(), blank);
            assert.equal(game.history.length, 0);
        }
        game.cells[0] = 1;
        game.versusStatus = 'waiting';
        game.resetBoard();
        assert.equal(game.cells[0], 1);
        game.versusStatus = 'playing';
        game.versusClock = 300;
        assert.equal(game.canRequestHint(), false);
    });

    test(`${mode} versus hint credit follows solution checking and a reset is synchronized`, () => {
        const puzzle = blank;
        const config = { puzzle, solution: '1' + blank.slice(1), versus: { initialState: { status: 'playing' } } };
        const game = makeGame(config);
        game.loadGameData(config);
        game.helpers.checkAgainstSolution = true;
        game.cells[0] = mode === 'sudoku' ? 2 : 0;
        assert.equal(game.validPlacementsCount(), 0);
        game.cells[0] = 1;
        assert.equal(game.validPlacementsCount(), 1);
        const sent = [];
        game.syncVersus = () => sent.push(game.currentGridString());
        game.resetBoard();
        assert.deepEqual(sent, [puzzle]);
        game.cells[0] = 1;
        game.completed = true;
        game.resetBoard();
        assert.equal(game.cells[0], 1);
    });
}

for (const [mode, makeGame, size] of [
    ['sudoku', sudokuGameComponent, 9],
    ['binairo', binairoGameComponent, 6],
]) {
    test(`${mode} solo hints must be earned through play or elapsed time`, () => {
        const total = size * size;
        const game = makeGame({ size, difficulty: 'easy' });
        game.puzzle = Array.from({ length: total }, () => mode === 'sudoku' ? 0 : -1);
        game.solution = Array.from({ length: total }, () => 1);
        game.cells = [...game.puzzle];
        game.maxHints = 3;
        game.rechargeSeconds = 60;
        game.rechargePlacements = 6;

        assert.equal(game.unlockedHintsTotal(), 0);
        assert.equal(game.hintsAvailable(), 0);
        assert.equal(game.canRequestHint(), false);

        game.elapsedSeconds = 60;
        assert.equal(game.hintsAvailable(), 1);
        game.hintsUsed = 1;
        assert.equal(game.hintsAvailable(), 0);
        game.elapsedSeconds = 120;
        assert.equal(game.hintsAvailable(), 1);

        game.elapsedSeconds = 0;
        if (mode === 'sudoku') {
            game.cells.splice(0, 6, 1, 2, 3, 4, 5, 6);
        } else {
            game.cells.splice(0, 6, 0, 1, 0, 1, 0, 1);
        }
        game.hintsUsed = 0;
        assert.equal(game.validPlacementsCount(), 6);
        assert.equal(game.hintsAvailable(), 1);
    });
}

for (const makeSolver of [sudokuSolverComponent, binairoSolverComponent]) {
    test(`${makeSolver.name} invalidates derived cells when givens change`, () => {
        const solver = makeSolver();
        const empty = solver.cells[0];
        solver.applyStep({ hint: { index: 1, digit: 1 }, status: 'unique' });
        solver.selectedIndex = 0;
        solver.inputDigit(1);
        assert.equal(solver.cells[1], empty);
        assert.equal(solver.initialCells[0], 1);
        assert.equal(press(solver, 'ArrowDown', 'SELECT'), false);
    });
}

test('helper preferences keep the legacy Sudoku key and isolate the two games', (t) => {
    const storage = useLocalStorage(t, [['logic_arena_sudoku_helpers', '{"showTimer":false}']]);
    const sudoku = sudokuGameComponent({});
    const binairo = binairoGameComponent({});
    sudoku.loadHelpers();
    binairo.loadHelpers();
    assert.equal(sudoku.helpers.showTimer, false);
    assert.equal(binairo.helpers.showTimer, true);
    sudoku.toggleHelper('showTimer');
    assert.equal(JSON.parse(storage.get('gazette_sudoku_helpers')).showTimer, true);
    assert.equal(storage.has('gazette_binairo_helpers'), false);
});

for (const [mode, makeGame, solved, blank] of [
    ['sudoku', sudokuGameComponent, '534678912672195348198342567859761423426853791713924856961537284287419635345286179', '0'],
    ['binairo', binairoGameComponent, '010110101001001101110010101010010101', '.'],
]) {
    test(`${mode} daily game starts, completes once without a client solution, and stops its timer`, (t) => {
        const storage = useLocalStorage(t);
        globalThis.window = new EventTarget();
        t.after(() => { delete globalThis.window; });
        const daily = { date: '2026-01-05', mode };
        let dailyEvents = 0;
        window.addEventListener('daily-grid-completed', () => { dailyEvents++; });
        const game = makeGame({ daily, difficulty: 'easy', puzzle: blank + solved.slice(1), solution: '' });
        game.init();
        t.after(() => game.destroy());
        assert.notEqual(game.timerHandle, null);
        assert.equal(game.hasSolution(), false);
        game.selectCell(0);
        game.inputDigit(Number(solved[0]));
        game.checkCompletion();
        assert.equal(game.completed, true);
        assert.equal(dailyEvents, 1);
        assert.equal(storage.get(`gazette:daily:${daily.date}:${mode}:completed`), '1');
        const records = JSON.parse(storage.get('gazette:game-statistics:v1'));
        assert.deepEqual(records.map((record) => record.id), [`daily:${mode}:${daily.date}`]);
        game.destroy();
        assert.equal(game.timerHandle, null);
    });
}

test('a completed shared challenge records the creator target and a win', (t) => {
    const storage = useLocalStorage(t);
    globalThis.window = new EventTarget();
    t.after(() => { delete globalThis.window; });

    const solved = '534678912672195348198342567859761423426853791713924856961537284287419635345286179';
    const config = {
        puzzle: '0' + solved.slice(1),
        solution: solved,
        difficulty: 'hard',
        challenge: { seconds: 30, errors: 2, hints: 1, difficulty: 'hard', difficultyLabel: 'Difficile' },
    };
    const game = sudokuGameComponent(config);
    game.init();
    t.after(() => game.destroy());

    game.selectCell(0);
    game.inputDigit(Number(solved[0]));
    game.checkCompletion();

    const [recorded] = JSON.parse(storage.get('gazette:game-statistics:v1'));
    assert.deepEqual(recorded.challenge, {
        won: true,
        targetSeconds: 30,
        targetErrors: 2,
        targetHints: 1,
    });
});

test('versus hints respect the start delay, the first hint display and placement recharge', () => {
    for (const factory of [sudokuGameComponent, binairoGameComponent]) {
        const config = { versus: { hintDelaySeconds: 60 } };
        const game = factory(config);
        game.loadGameData(config);
        game.versusClock = 30;
        game.versusStatus = 'playing';
        assert.equal(game.canRequestHint(), false);
        assert.equal(game.secondsUntilNextHint(), 30);
        assert.equal(game.hintRechargeProgress(), 50);
        game.versusClock = 75;
        assert.equal(game.hintsAvailable(), 1);
        assert.equal(game.secondsUntilNextHint(), factory === binairoGameComponent ? 0 : 45);
        game.applyHint({ hint: { index: 4 }, hintsUsed: 1 });
        assert.equal(game.selectedIndex, 4);
        assert.equal(game.hintsAvailable(), 0);
        assert.equal(game.secondsUntilNextHint(), 45);
        assert.equal(game.hintRechargeProgress(), 25);
        game.rechargePlacements = 1;
        game.cells[0] = 1;
        assert.equal(game.hintsAvailable(), 1);
    }
});

test('template helpers replace the Math, String and template-literal expressions the CSP build cannot evaluate', () => {
    const sudoku = sudokuGameComponent({ puzzle: '0'.repeat(81) });
    sudoku.number = 48213;
    sudoku.cells = Array(81).fill(0);
    sudoku.cells[0] = 5;

    assert.equal(sudoku.numberLabel(), '#048213');
    assert.equal(sudoku.remainingLabel(5), '8 rest.');
    for (let index = 1; index < 12; index++) sudoku.cells[index] = 5;
    assert.equal(sudoku.remainingLabel(5), '0 rest.', 'never negative once more than nine are placed');
    assert.deepEqual([1, 9, 10, 81].map((index) => sudoku.gridRow(index)), [0, 0, 1, 8]);

    const binairo = binairoGameComponent({ puzzle: '.'.repeat(36), size: 6 });
    binairo.size = 6;
    binairo.number = 123;
    binairo.cells = Array(36).fill(-1);
    assert.equal(binairo.numberLabel(), '#123');
    assert.deepEqual([1, 6, 7, 36].map((index) => binairo.gridRow(index)), [0, 0, 1, 5]);

    binairo.selectedIndex = null;
    assert.equal(binairo.selectedRowStatsLabel(), '');
    assert.equal(binairo.selectedColStatsLabel(), '');
    binairo.selectedIndex = 0;
    binairo.cells[0] = 0;
    binairo.cells[1] = 1;
    assert.equal(binairo.selectedRowStatsLabel(), '0:1/3 · 1:1/3');
    assert.equal(binairo.selectedColStatsLabel(), '0:1/3 · 1:0/3');

    assert.equal(sudokuSolverComponent().gridRow(10), 1);
    assert.equal(binairoSolverComponent(8).gridRow(9), 1);
});
