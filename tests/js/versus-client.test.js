import assert from 'node:assert/strict';
import { afterEach, beforeEach, test } from 'node:test';
import { versusClientMethods, versusClientState } from '../../resources/js/versus-client.js';

const config = {
    code: 'ABCDEFGHIJKL', playerId: 'p1', stateUrl: '/s', progressUrl: '/p', readyUrl: '/r', startUrl: '/st', hintUrl: '/h',
    rematchUrl: '/rematch', rematchJoinUrl: '/rematch/join', initialState: { status: 'playing', players: [], notifications: [] },
};

function component() {
    const calls = { stopTimer: 0, startTimer: 0, stats: [] };
    return {
        calls,
        ...versusClientState({ versus: config }),
        ...versusClientMethods(),
        elapsedSeconds: 0, mistakes: 0, hintsUsed: 0, completed: false, timerHandle: null,
        currentGridString: () => '0'.repeat(81),
        stopTimer() { calls.stopTimer++; },
        startTimer() { calls.startTimer++; },
        recordCompletedGameStats(stats) { calls.stats.push(stats); },
        applyHint() {},
    };
}

let originalFetch;
let originalWindow;
let originalDocument;

beforeEach(() => {
    originalFetch = globalThis.fetch;
    originalWindow = globalThis.window;
    originalDocument = globalThis.document;
    globalThis.window = { Echo: null, location: { assign(url) { globalThis.window.navigatedTo = url; } }, addEventListener() {}, removeEventListener() {} };
    globalThis.document = { querySelector: () => ({ content: 'csrf' }), addEventListener() {}, removeEventListener() {}, visibilityState: 'visible' };
});

afterEach(() => {
    globalThis.fetch = originalFetch;
    globalThis.window = originalWindow;
    globalThis.document = originalDocument;
});

const json = (body, ok = true) => ({ ok, json: async () => body });

test('a late poll cannot roll back a newer broadcast or the host controls', () => {
    const c = component();
    c.applyVersusState({ revision: 3, status: 'playing', players: [{ id: 'p1', isHost: true }] });
    c.applyVersusState({ revision: 2, status: 'waiting', players: [{ id: 'p1', isHost: false }] });
    assert.equal(c.versusStatus, 'playing');
    assert.equal(c.isVersusHost(), true);
});

test('leaving during a poll does not restart polling or the game timer', async (t) => {
    const c = component();
    const timers = [];
    t.mock.method(globalThis, 'setTimeout', (callback) => { timers.push(callback); return 42; });
    let respond;
    globalThis.fetch = () => new Promise((resolve) => { respond = resolve; });
    c.scheduleVersusPoll(1);
    const pending = timers.shift()();
    c.destroyVersus();
    respond(json({ state: { status: 'playing', players: [] } }));
    await pending;
    assert.equal(c.calls.startTimer, 0);
    assert.equal(timers.length, 0);
});

test('automatic polling retries the latest move after the network recovers without an online event', async (t) => {
    const c = component();
    c.versusStatus = 'playing';
    globalThis.fetch = async () => { throw new TypeError('network down'); };
    let grid = 'first';
    c.currentGridString = () => grid;
    c.syncVersus();
    await new Promise(setImmediate);
    grid = 'second';
    c.syncVersus();
    await new Promise(setImmediate);
    assert.equal(c.versusOffline, true);

    const posted = [];
    const timers = [];
    t.mock.method(globalThis, 'setTimeout', (callback) => { timers.push(callback); return timers.length; });
    t.mock.method(globalThis, 'clearTimeout', () => {});
    globalThis.fetch = async (url, options) => {
        if (url === '/p') posted.push(JSON.parse(options.body).grid);
        return json({ state: { status: 'playing', players: [] } });
    };
    c.scheduleVersusPoll(1);
    await timers.shift()();
    await new Promise(setImmediate);
    assert.deepEqual(posted, ['second']);
});

test('applying a state tracks status, rematch availability and the current player', () => {
    const c = component();
    c.applyVersusState({
        status: 'finished', rematchAvailable: true, startedAt: null, notifications: [],
        players: [
            { id: 'p2', nickname: 'B', progress: 100, errors: 0, hintsUsed: 0, elapsedSeconds: 300, completed: true, connected: true },
            { id: 'p1', nickname: 'A', progress: 100, errors: 2, hintsUsed: 1, elapsedSeconds: 321, completed: true, connected: true },
        ],
    });

    assert.equal(c.versusStatus, 'finished');
    assert.equal(c.versusRematchAvailable, true);
    assert.equal(c.completed, true);
    assert.equal(c.elapsedSeconds, 321);
    assert.equal(c.mistakes, 2);
    assert.deepEqual(c.calls.stats, [{
        errors: 2,
        hintsUsed: 1,
        elapsedSeconds: 321,
        versusPlacement: 2,
        versusParticipants: 2,
    }]);
    assert.equal(c.calls.stopTimer, 1);
});

test('the grid address is only known once the server reveals it', () => {
    const c = component();
    assert.equal(c.versusReference, null);

    c.applyVersusState({ status: 'finished', reference: 'medium-31337', players: [], notifications: [] });

    assert.equal(c.versusReference, 'medium-31337');
});

test('toasts are de-duplicated and capped', () => {
    const c = component();
    const notifications = Array.from({ length: 6 }, (_, i) => ({ id: `n${i}`, type: 'row', message: 'm' }));

    c.receiveVersusNotifications(notifications);
    c.receiveVersusNotifications(notifications);

    assert.equal(c.versusToasts.length, 4);
    assert.equal(c.seenVersusNotifications.length, 6);
});

test('a network failure marks the player offline and a later answer brings them back', async () => {
    const c = component();

    globalThis.fetch = async () => { throw new TypeError('network down'); };
    assert.equal(await c.refreshVersusState(), false);
    assert.equal(c.versusOffline, true);

    globalThis.fetch = async () => json({ state: { status: 'playing', players: [], notifications: [] } });
    assert.equal(await c.refreshVersusState(), true);
    assert.equal(c.versusOffline, false);
});

test('resync after reconnecting pushes the current grid again', async () => {
    const c = component();
    c.versusStatus = 'playing';
    const posted = [];
    globalThis.fetch = async (url, options = {}) => {
        if (options.method === 'POST') posted.push({ url, body: JSON.parse(options.body) });
        return json({ state: { status: 'playing', players: [], notifications: [] } });
    };

    await c.resyncVersus();
    await new Promise((resolve) => setTimeout(resolve, 10));

    assert.deepEqual(posted, [{ url: '/p', body: { grid: '0'.repeat(81) } }]);
});

test('a dropped sync keeps playing offline instead of showing a server error', async () => {
    const c = component();
    c.versusStatus = 'playing';
    globalThis.fetch = async () => { throw new TypeError('network down'); };

    c.syncVersus();
    await new Promise((resolve) => setTimeout(resolve, 10));

    assert.equal(c.versusOffline, true);
    assert.equal(c.versusSyncError, '');
    assert.equal(c.versusSyncRunning, false);
});

test('requesting a rematch launches it then moves to the new room', async () => {
    const c = component();
    const seen = [];
    globalThis.fetch = async (url) => {
        seen.push(url);
        return url === '/rematch'
            ? json({ state: { status: 'finished', rematchAvailable: true, players: [], notifications: [] } })
            : json({ url: 'https://gazette.test/versus/NEWROOM12345' });
    };

    await c.requestRematch();

    assert.deepEqual(seen, ['/rematch', '/rematch/join']);
    assert.equal(globalThis.window.navigatedTo, 'https://gazette.test/versus/NEWROOM12345');
    assert.equal(c.versusBusy, false);
});

test('rematch errors are surfaced to the player', async () => {
    const c = component();
    globalThis.fetch = async () => json({ message: 'La revanche n’est possible qu’une fois la partie terminée.' }, false);

    await c.requestRematch();

    assert.match(c.versusSyncError, /revanche/);
    assert.equal(c.versusBusy, false);
});

test('wrong cells come from the server and vanish once the cell is edited again', () => {
    const c = { ...component(), cells: [0, 5, 7] };

    c.applyVersusPayload({ state: { status: 'playing', players: [], notifications: [] }, mistakes: [{ index: 1, value: '5' }, { index: 2, value: '3' }] });

    // index 1 still holds the reported digit; index 2 was edited since the server looked at it
    assert.deepEqual(c.versusMistakeIndices(), [1]);

    // an answer without `mistakes` (broadcast, hint) keeps the last known list
    c.applyVersusPayload({ state: { status: 'playing', players: [], notifications: [], revision: 9 } });
    assert.deepEqual(c.versusMistakeIndices(), [1]);

    c.cells[1] = 6;
    assert.deepEqual(c.versusMistakeIndices(), []);
});

test('the initial wrong cells of the page are available before any request', () => {
    const c = { ...versusClientState({ versus: { ...config, initialMistakes: [{ index: 4, value: '2' }] } }), ...versusClientMethods(), cells: [0, 0, 0, 0, 2] };

    assert.deepEqual(c.versusMistakeIndices(), [4]);
});
