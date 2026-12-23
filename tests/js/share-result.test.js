import assert from 'node:assert/strict';
import { test } from 'node:test';
import {
    beatsChallenge, buildChallengeUrl, buildShareText, challengeOutcome, formatDuration, shareMethods, shareText,
} from '../../resources/js/share-result.js';

test('durations are formatted as mm:ss', () => {
    assert.equal(formatDuration(0), '00:00');
    assert.equal(formatDuration(523.9), '08:43');
    assert.equal(formatDuration(3725), '62:05');
    assert.equal(formatDuration(-5), '00:00');
});

test('a sudoku challenge link reopens the same grid with the score to beat', () => {
    const grid = '530070000600195000098000060800060003400803001700020006060000280000419005000080079';
    const url = new URL(buildChallengeUrl({ baseUrl: 'https://gazette.test/sudoku', puzzle: grid, seconds: 523, errors: 1, hints: 0, difficulty: 'hard' }));

    assert.equal(url.pathname, '/sudoku');
    assert.equal(url.searchParams.get('grid'), grid);
    assert.equal(url.searchParams.get('defi'), '523-1-0-hard');
    assert.equal(url.searchParams.has('size'), false);
});

test('a numbered grid is shared through its short address, not its content', () => {
    const url = new URL(buildChallengeUrl({
        baseUrl: 'https://gazette.test/sudoku', refUrl: 'https://gazette.test/sudoku/grille/hard-48213',
        puzzle: '9'.repeat(81), seconds: 523.4, errors: 1, hints: 0, difficulty: 'hard',
    }));

    assert.equal(url.pathname, '/sudoku/grille/hard-48213');
    assert.equal(url.searchParams.has('grid'), false);
    assert.equal(url.searchParams.get('defi'), '523-1-0-hard');
});

test('a binairo challenge link carries the board size and keeps dots intact', () => {
    const url = new URL(buildChallengeUrl({ baseUrl: 'https://gazette.test/binairo', puzzle: '.1.11.1.1.0.00..01110.1..01.100.01.1', size: 6, seconds: 90, errors: 0, hints: 1, difficulty: 'easy' }));

    assert.equal(url.searchParams.get('size'), '6');
    assert.equal(url.searchParams.get('grid'), '.1.11.1.1.0.00..01110.1..01.100.01.1');
});


test('a relative Laravel grid reference is resolved against the application origin', () => {
    const url = new URL(buildChallengeUrl({
        baseUrl: 'https://gazette.test/sudoku', refUrl: '/sudoku/grille/hard-48213',
        puzzle: '9'.repeat(81), seconds: 123, errors: 0, hints: 1, difficulty: 'hard',
    }));

    assert.equal(url.href, 'https://gazette.test/sudoku/grille/hard-48213?defi=123-0-1-hard');
});

test('challenges compare time first, then errors, then hints', () => {
    const target = { seconds: 100, errors: 2, hints: 1 };

    assert.equal(beatsChallenge({ seconds: 99, errors: 9, hints: 9 }, target), true);
    assert.equal(beatsChallenge({ seconds: 100, errors: 1, hints: 5 }, target), true);
    assert.equal(beatsChallenge({ seconds: 100, errors: 2, hints: 0 }, target), true);
    assert.equal(beatsChallenge({ seconds: 100, errors: 2, hints: 1 }, target), false);
    assert.equal(beatsChallenge({ seconds: 101, errors: 0, hints: 0 }, target), false);
});

test('the outcome tells whether the challenge was met', () => {
    const target = { seconds: 100, errors: 0, hints: 0 };

    assert.equal(challengeOutcome({ seconds: 70, errors: 0, hints: 0 }, null), null);
    assert.deepEqual(challengeOutcome({ seconds: 70, errors: 0, hints: 0 }, target).beaten, true);
    assert.match(challengeOutcome({ seconds: 70, errors: 0, hints: 0 }, target).text, /00:30/);
    assert.match(challengeOutcome({ seconds: 70, errors: 0, hints: 0 }, target).text, /Victoire/);
    assert.equal(challengeOutcome({ seconds: 130, errors: 0, hints: 0 }, target).beaten, false);
    assert.match(challengeOutcome({ seconds: 130, errors: 0, hints: 0 }, target).text, /00:30/);
    assert.match(challengeOutcome({ seconds: 130, errors: 0, hints: 0 }, target).text, /Défaite/);
});

test('challenge outcome uses errors and hints to break equal-time results', () => {
    const target = { seconds: 100, errors: 2, hints: 1 };

    assert.match(challengeOutcome({ seconds: 100, errors: 1, hints: 2 }, target).text, /Victoire.*1 erreur de moins/);
    assert.match(challengeOutcome({ seconds: 100, errors: 2, hints: 0 }, target).text, /Victoire.*1 indice de moins/);
    assert.match(challengeOutcome({ seconds: 100, errors: 3, hints: 0 }, target).text, /Défaite.*1 erreur de plus/);
    assert.match(challengeOutcome({ seconds: 100, errors: 2, hints: 2 }, target).text, /Défaite.*1 indice de plus/);
    assert.match(challengeOutcome({ seconds: 100, errors: 2, hints: 1 }, target).text, /Défaite/);
});

test('challenge ranking compares the player with the creator score and orders a winner first', () => {
    const methods = shareMethods({ gameLabel: 'Sudoku' });
    const game = {
        challenge: { seconds: 100, errors: 2, hints: 1 },
        elapsedSeconds: 90,
        mistakes: 1,
        hintsUsed: 0,
        completed: false,
        challengeResult() {
            return this.completed ? challengeOutcome({ seconds: this.elapsedSeconds, errors: this.mistakes, hints: this.hintsUsed }, this.challenge) : null;
        },
    };

    assert.deepEqual(methods.challengeRanking.call(game).map(({ id }) => id), ['creator', 'player']);
    game.completed = true;
    assert.deepEqual(methods.challengeRanking.call(game).map(({ id }) => id), ['player', 'creator']);

    game.elapsedSeconds = 120;
    assert.deepEqual(methods.challengeRanking.call(game).map(({ id }) => id), ['creator', 'player']);
});

test('share text for a solo game includes the challenge link', () => {
    const text = buildShareText({ gameLabel: 'Sudoku', difficultyLabel: 'Difficile', seconds: 523, errors: 1, hints: 0, challengeUrl: 'https://gazette.test/sudoku?grid=1' });

    assert.match(text, /Sudoku Difficile en 08:43, 1 erreur, 0 indice/);
    assert.ok(text.endsWith('\nhttps://gazette.test/sudoku?grid=1'));
});

test('the daily grid is shared as text only, without any link', () => {
    const text = buildShareText({ gameLabel: 'Sudoku', difficultyLabel: 'Moyen', seconds: 600, errors: 0, hints: 2, daily: { date: '2026-12-04' }, challengeUrl: null });

    assert.match(text, /Sudoku du jour \(2026-12-04\) résolu en 10:00/);
    assert.doesNotMatch(text, /https?:\/\//);
});

test('versus results mention the rank', () => {
    const text = buildShareText({ gameLabel: 'Binairo', difficultyLabel: 'Facile', seconds: 90, errors: 0, hints: 0, position: 1, total: 3, challengeUrl: 'https://x/y' });

    assert.match(text, /Versus Binairo Facile .* : 1er sur 3 en 01:30/);
    assert.match(text, /Saurez-vous faire mieux/);
});

test('sharing prefers the native sheet, then the clipboard, and reports a cancel', async () => {
    const calls = [];
    const shared = await shareText({ title: 't', text: 'hello', url: 'https://u' }, { navigator: { share: async (data) => { calls.push(data); } } });
    assert.equal(shared, 'shared');
    assert.deepEqual(calls, [{ title: 't', text: 'hello', url: 'https://u' }]);

    const cancelled = await shareText({ title: 't', text: 'hello' }, { navigator: { share: async () => { throw Object.assign(new Error('x'), { name: 'AbortError' }); } } });
    assert.equal(cancelled, 'cancelled');

    let copied = null;
    const viaClipboard = await shareText({ title: 't', text: 'hello', url: 'https://u' }, { navigator: { clipboard: { writeText: async (value) => { copied = value; } } } });
    assert.equal(viaClipboard, 'copied');
    assert.equal(copied, 'https://u');

    assert.equal(await shareText({ title: 't', text: 'hello' }, { navigator: {} }), 'failed');
});

test('challenge accessors are safe before and after completion', () => {
    const methods = shareMethods({ gameLabel: 'Sudoku' });
    const game = {
        completed: false,
        challengeResult() {
            return this.completed ? { beaten: true, text: 'Bravo' } : null;
        },
    };

    assert.equal(methods.challengeBeaten.call(game), false);
    assert.equal(methods.challengeResultText.call(game), '');

    game.completed = true;
    assert.equal(methods.challengeBeaten.call(game), true);
    assert.equal(methods.challengeResultText.call(game), 'Bravo');
});
