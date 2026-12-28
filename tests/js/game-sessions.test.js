import assert from 'node:assert/strict';
import { afterEach, test } from 'node:test';
import {
    findGameSessionToResume,
    getGameSessions,
    gameSessions as gameSessionsComponent,
    removeGameSession,
    gameSessions,
    requestGameSessionResume,
    saveGameSession,
    takeGameSessionResumeRequest,
} from '../../resources/js/game-sessions.js';
import { binairoGameComponent } from '../../resources/js/binairo.js';
import { sudokuGameComponent } from '../../resources/js/sudoku.js';

const originalLocalStorage = Object.getOwnPropertyDescriptor(globalThis, 'localStorage');
const originalWindow = Object.getOwnPropertyDescriptor(globalThis, 'window');

afterEach(() => {
    if (originalLocalStorage) Object.defineProperty(globalThis, 'localStorage', originalLocalStorage);
    else delete globalThis.localStorage;
    if (originalWindow) Object.defineProperty(globalThis, 'window', originalWindow);
    else delete globalThis.window;
});

function storage() {
    const values = new Map();
    Object.defineProperty(globalThis, 'localStorage', {
        configurable: true,
        value: {
            getItem: (key) => values.get(key) ?? null,
            setItem: (key, value) => values.set(key, value),
            removeItem: (key) => values.delete(key),
        },
    });
    return values;
}

function session(overrides = {}) {
    return {
        id: 'solo:sudoku:1',
        mode: 'sudoku',
        status: 'active',
        puzzle: '0'.repeat(81),
        solution: '1'.repeat(81),
        cells: '2'.repeat(81),
        notes: Array.from({ length: 81 }, () => []),
        difficulty: 'easy',
        difficultyLabel: 'Facile',
        cluesCount: 0,
        elapsedSeconds: 12,
        mistakes: 1,
        hintsUsed: 0,
        maxHints: 2,
        route: '/sudoku',
        updatedAt: 1,
        ...overrides,
    };
}

test('game sessions are saved, sorted, and removable', () => {
    storage();
    saveGameSession(session());
    saveGameSession(session({ id: 'solo:sudoku:2', updatedAt: 2, status: 'parked' }));

    assert.deepEqual(getGameSessions().map(({ id }) => id), ['solo:sudoku:2', 'solo:sudoku:1']);
    assert.equal(removeGameSession('solo:sudoku:1'), true);
    assert.deepEqual(getGameSessions().map(({ id }) => id), ['solo:sudoku:2']);
});

test('only an active session for the same mode and route resumes automatically', () => {
    storage();
    saveGameSession(session({ id: 'parked', status: 'parked' }));
    saveGameSession(session({ id: 'other-route', route: '/sudoku/grille/123', updatedAt: 3 }));
    assert.equal(saveGameSession(session({
        id: 'binairo', mode: 'binairo', route: '/sudoku', updatedAt: 4, size: 6,
        puzzle: '.'.repeat(36), cells: '.'.repeat(36), solution: '01'.repeat(18),
    })), true);

    assert.equal(findGameSessionToResume('sudoku', '/sudoku'), null);
    saveGameSession(session({ id: 'active', updatedAt: 5 }));
    assert.equal(findGameSessionToResume('sudoku', '/sudoku').id, 'active');
});

test('a session can be explicitly resumed from the saved games list', () => {
    storage();
    saveGameSession(session({ id: 'parked', status: 'parked' }));
    requestGameSessionResume('parked');

    assert.equal(takeGameSessionResumeRequest().id, 'parked');
    assert.equal(takeGameSessionResumeRequest(), null);
});

test('invalid sessions and unavailable storage fail safely', () => {
    const values = storage();
    values.set('gazette:game-sessions:v1', JSON.stringify([{ id: 'bad', mode: 'sudoku' }]));
    assert.deepEqual(getGameSessions(), []);
    assert.equal(saveGameSession({ id: 'bad', mode: 'nope' }), false);
    for (const route of ['//example.com', '/\\example.com', '/\n/example.com', 'https://example.com']) {
        assert.equal(saveGameSession(session({ route })), false);
    }
    assert.equal(saveGameSession(session({ cells: '.'.repeat(81) })), false);
    assert.equal(saveGameSession(session({ cells: '0'.repeat(80) })), false);

    delete globalThis.localStorage;
    assert.deepEqual(getGameSessions(), []);
    assert.equal(removeGameSession('missing'), false);
});

test('only Binairo counts zero as a filled cell', () => {
    const component = gameSessionsComponent();
    assert.equal(component.progress({ mode: 'binairo', cells: '01..' }), 50);
    assert.equal(component.progress({ mode: 'sudoku', cells: '0100' }), 25);
});

test('statistics count parked and abandoned games separately', () => {
    storage();
    saveGameSession(session({ id: 'active', status: 'active' }));
    saveGameSession(session({ id: 'parked', status: 'parked' }));
    saveGameSession(session({ id: 'abandoned', status: 'abandoned' }));

    const component = gameSessionsComponent();
    component.init();

    assert.equal(component.statusCount('abandoned'), 1);
    assert.equal(component.statusCount('parked'), 1);
    assert.equal(component.statusCount('active'), 1);
});

for (const [mode, makeGame, size, empty, changed] of [
    ['sudoku', sudokuGameComponent, 9, '0', '1'],
    ['binairo', binairoGameComponent, 6, '.', '0'],
]) {
    test(`${mode} resumes the same puzzle, progress, notes, errors and timer after refresh`, () => {
        storage();
        globalThis.window = Object.assign(new EventTarget(), {
            location: { pathname: `/${mode}`, search: '', origin: 'http://localhost', assign() {} },
        });
        const total = size * size;
        const firstConfig = { puzzle: empty.repeat(total), solution: changed.repeat(total), size, difficulty: 'easy' };
        const firstGame = makeGame(firstConfig);
        firstGame.init();
        firstGame.cells[0] = mode === 'sudoku' ? 4 : 1;
        if (mode === 'sudoku') firstGame.notes[1] = [2, 3];
        firstGame.mistakes = 2;
        firstGame.elapsedSeconds = 38;
        firstGame.hintsUsed = 1;
        firstGame.selectedIndex = 5;
        if (mode === 'sudoku') firstGame.noteMode = true;
        firstGame.persistGameSession();
        const savedId = firstGame.statsGameId;
        firstGame.destroy();

        const refreshedConfig = { ...firstConfig, puzzle: changed + empty.repeat(total - 1) };
        const refreshedGame = makeGame(refreshedConfig);
        refreshedGame.init();

        assert.equal(refreshedGame.statsGameId, savedId);
        assert.equal(refreshedGame.puzzleString(), empty.repeat(total));
        assert.equal(refreshedGame.cells[0], mode === 'sudoku' ? 4 : 1);
        assert.equal(refreshedGame.mistakes, 2);
        assert.equal(refreshedGame.elapsedSeconds, 38);
        assert.equal(refreshedGame.hintsUsed, 1);
        assert.equal(refreshedGame.selectedIndex, 5);
        if (mode === 'sudoku') assert.equal(refreshedGame.noteMode, true);
        if (mode === 'sudoku') assert.deepEqual(refreshedGame.notes[1], [2, 3]);
        refreshedGame.destroy();
    });

    test(`${mode} marks the replaced grid abandoned and keeps it available to resume`, () => {
        storage();
        globalThis.window = Object.assign(new EventTarget(), {
            location: { pathname: `/${mode}`, search: '', origin: 'http://localhost', assign() {} },
        });
        const total = size * size;
        const config = { puzzle: empty.repeat(total), solution: changed.repeat(total), size };
        const game = makeGame(config);
        game.init();
        const oldId = game.statsGameId;
        game.cells[0] = mode === 'sudoku' ? 4 : 1;
        game.persistGameSession();

        game.loadGameData({ ...config, puzzle: changed + empty.repeat(total - 1) });

        assert.equal(getGameSessions().find(({ id }) => id === oldId).status, 'abandoned');
        assert.equal(getGameSessions().find(({ id }) => id === game.statsGameId).status, 'active');
        assert.equal(getGameSessions().length, 2, 'starting a new grid keeps the previous grid available');
        game.destroy();
    });
}

test('a grid deleted by the player is counted as abandoned', (t) => {
    const values = new Map([['gazette:game-sessions:v1', JSON.stringify([{
        id: 'solo:sudoku:9', mode: 'sudoku', status: 'parked', route: '/sudoku', puzzle: '0'.repeat(81),
        solution: '1'.repeat(81), cells: '0'.repeat(81), elapsedSeconds: 1, mistakes: 0, hintsUsed: 0,
    }, {
        id: 'solo:sudoku:10', mode: 'sudoku', status: 'active', route: '/sudoku', puzzle: '0'.repeat(81),
        solution: '1'.repeat(81), cells: '2'.repeat(81), elapsedSeconds: 5, mistakes: 0, hintsUsed: 0,
    }])]]);
    const previous = Object.getOwnPropertyDescriptor(globalThis, 'localStorage');
    Object.defineProperty(globalThis, 'localStorage', {
        configurable: true,
        value: { getItem: (key) => values.get(key) ?? null, setItem: (key, value) => values.set(key, value) },
    });
    t.after(() => (previous ? Object.defineProperty(globalThis, 'localStorage', previous) : delete globalThis.localStorage));

    const component = gameSessions();
    component.refresh();
    component.askRemove(component.sessions.find(({ id }) => id === 'solo:sudoku:9'), null);
    assert.equal(component.confirmingId, 'solo:sudoku:9');
    assert.equal(component.pendingModeLabel(), 'Sudoku');
    component.removePending();

    assert.deepEqual(component.sessions.map(({ id }) => id), ['solo:sudoku:10']);
    assert.equal(component.statusCount('abandoned'), 1);
    assert.equal(component.notice, 'Grille supprimée et ajoutée aux grilles abandonnées.');
    component.dismissNotice();
    assert.equal(component.notice, '');
});

test('a grid is kept when its abandoned count cannot be saved', (t) => {
    const values = new Map([['gazette:game-sessions:v1', JSON.stringify([{
        id: 'solo:sudoku:11', mode: 'sudoku', status: 'parked', route: '/sudoku', puzzle: '0'.repeat(81),
        solution: '1'.repeat(81), cells: '0'.repeat(81), elapsedSeconds: 1, mistakes: 0, hintsUsed: 0,
    }])]]);
    const previous = Object.getOwnPropertyDescriptor(globalThis, 'localStorage');
    Object.defineProperty(globalThis, 'localStorage', {
        configurable: true,
        value: {
            getItem: (key) => values.get(key) ?? null,
            setItem: (key, value) => {
                if (key === 'gazette:game-sessions:discarded') throw new Error('Storage unavailable');
                values.set(key, value);
            },
            removeItem: (key) => values.delete(key),
        },
    });
    t.after(() => (previous ? Object.defineProperty(globalThis, 'localStorage', previous) : delete globalThis.localStorage));

    const component = gameSessions();
    component.refresh();
    component.askRemove(component.sessions[0], null);
    component.removePending();

    assert.equal(component.sessions.length, 1);
    assert.equal(component.statusCount('abandoned'), 0);
    assert.equal(component.noticeType, 'error');
    component.dismissNotice();
});
