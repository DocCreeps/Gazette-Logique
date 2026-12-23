import assert from 'node:assert/strict';
import { afterEach, test } from 'node:test';
import { gameStatistics, recordGameCompletion } from '../../resources/js/game-statistics.js';

const originalLocalStorage = Object.getOwnPropertyDescriptor(globalThis, 'localStorage');
const originalWindow = Object.getOwnPropertyDescriptor(globalThis, 'window');

afterEach(() => {
    if (originalLocalStorage) Object.defineProperty(globalThis, 'localStorage', originalLocalStorage);
    else delete globalThis.localStorage;
    if (originalWindow) Object.defineProperty(globalThis, 'window', originalWindow);
    else delete globalThis.window;
});

function record(id, overrides = {}) {
    return {
        id,
        mode: 'sudoku',
        difficulty: 'easy',
        errors: 0,
        hintsUsed: 0,
        elapsedSeconds: 0,
        completedAt: '2026-01-01T00:00:00.000Z',
        daily: false,
        versus: false,
        size: null,
        ...overrides,
    };
}

test('statistics separate mode and difficulty combinations', () => {
    const stats = gameStatistics();
    stats.records = [
        record('sudoku-easy', { errors: 2, hintsUsed: 1, elapsedSeconds: 120 }),
        record('sudoku-medium', { difficulty: 'medium', errors: 4, elapsedSeconds: 180 }),
        record('binairo-easy', { mode: 'binairo', errors: 1, hintsUsed: 2, elapsedSeconds: 240, size: 8 }),
    ];

    const rows = stats.modeDifficultyStats();

    assert.deepEqual(rows.map(({ mode, difficulty }) => `${mode}/${difficulty}`), [
        'sudoku/easy',
        'sudoku/medium',
        'binairo/easy',
    ]);
    assert.equal(rows[0].games, 1);
    assert.equal(rows[0].averageErrors, 2);
    assert.equal(rows[2].averageTime, 240);
});

test('global difficulty totals combine modes and ignore the mode filter', () => {
    const stats = gameStatistics();
    stats.modeFilter = 'sudoku';
    stats.records = [
        record('sudoku-easy', { errors: 2, hintsUsed: 1, elapsedSeconds: 120 }),
        record('binairo-easy', { mode: 'binairo', errors: 1, hintsUsed: 2, elapsedSeconds: 240 }),
        record('binairo-hard', { mode: 'binairo', difficulty: 'hard', elapsedSeconds: 300 }),
    ];

    const easy = stats.globalDifficultyStats().find((level) => level.difficulty === 'easy');
    const hard = stats.globalDifficultyStats().find((level) => level.difficulty === 'hard');

    assert.equal(easy.games, 2);
    assert.equal(easy.averageTime, 180);
    assert.equal(easy.averageErrors, 2);
    assert.equal(easy.hints, 3);
    assert.equal(hard.games, 1);
});

test('Versus statistics include placements and remain compatible with older records', () => {
    const stats = gameStatistics();
    stats.records = [
        record('solo', { elapsedSeconds: 50 }),
        record('versus-win', { versus: true, versusPlacement: 1, versusParticipants: 4, elapsedSeconds: 100, errors: 1, completedAt: '2026-04-04T00:00:00.000Z' }),
        record('versus-second', { versus: true, versusPlacement: 2, versusParticipants: 3, elapsedSeconds: 200, errors: 2, hintsUsed: 1, completedAt: '2026-04-03T00:00:00.000Z' }),
        record('versus-fourth', { versus: true, versusPlacement: 4, versusParticipants: 4, elapsedSeconds: 300, errors: 3, hintsUsed: 2, completedAt: '2026-04-02T00:00:00.000Z' }),
        record('versus-old', { versus: true, elapsedSeconds: 300, completedAt: '2026-04-01T00:00:00.000Z' }),
    ];

    assert.deepEqual(stats.versusStats(), {
        games: 4,
        rankedGames: 3,
        wins: 1,
        podiums: 2,
        averagePlacement: 2.3,
        averageTime: 225,
        errors: 6,
        hints: 3,
    });
    assert.deepEqual(stats.versusRecords().map(({ id }) => id), [
        'versus-win',
        'versus-second',
        'versus-fourth',
        'versus-old',
    ]);
});

test('challenge statistics split wins and losses and keep the creator score', () => {
    const stats = gameStatistics();
    stats.records = [
        record('challenge-win', {
            elapsedSeconds: 90,
            errors: 1,
            hintsUsed: 0,
            challenge: { won: true, targetSeconds: 100, targetErrors: 2, targetHints: 1 },
        }),
        record('challenge-loss', {
            elapsedSeconds: 120,
            errors: 3,
            hintsUsed: 2,
            challenge: { won: false, targetSeconds: 100, targetErrors: 2, targetHints: 1 },
        }),
        record('solo'),
    ];

    assert.deepEqual(stats.challengeStats(), { games: 2, wins: 1, losses: 1, winRate: 50 });
    assert.deepEqual(stats.challengeRecords().map(({ id }) => id), ['challenge-win', 'challenge-loss']);
});

test('completed shared challenges persist the target and outcome', () => {
    const storage = new Map();
    Object.defineProperty(globalThis, 'localStorage', {
        configurable: true,
        value: {
            getItem: (key) => storage.get(key) ?? null,
            setItem: (key, value) => storage.set(key, value),
        },
    });
    globalThis.window = { dispatchEvent() {} };

    assert.equal(recordGameCompletion({
        id: 'challenge-result',
        mode: 'binairo',
        difficulty: 'hard',
        elapsedSeconds: 90,
        errors: 1,
        hintsUsed: 0,
        challenge: { won: true, targetSeconds: 100, targetErrors: 2, targetHints: 1 },
    }), true);
    assert.deepEqual(JSON.parse(storage.get('gazette:game-statistics:v1'))[0].challenge, {
        won: true,
        targetSeconds: 100,
        targetErrors: 2,
        targetHints: 1,
    });
});

test('completed Versus records persist placement and player count', () => {
    const storage = new Map();
    Object.defineProperty(globalThis, 'localStorage', {
        configurable: true,
        value: {
            getItem: (key) => storage.get(key) ?? null,
            setItem: (key, value) => storage.set(key, value),
        },
    });
    globalThis.window = { dispatchEvent() {} };

    assert.equal(recordGameCompletion({
        id: 'versus-result',
        mode: 'sudoku',
        difficulty: 'hard',
        versus: true,
        versusPlacement: 2,
        versusParticipants: 4,
    }), true);
    assert.equal(JSON.parse(storage.get('gazette:game-statistics:v1'))[0].versusPlacement, 2);
    assert.equal(JSON.parse(storage.get('gazette:game-statistics:v1'))[0].versusParticipants, 4);
});

test('ranking labels are zero-padded for the CSP-build templates', () => {
    const statistics = gameStatistics();

    assert.equal(statistics.rankLabel(0), '01');
    assert.equal(statistics.rankLabel(11), '12');
});
