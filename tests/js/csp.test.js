import assert from 'node:assert/strict';
import test from 'node:test';
import { withJsonConfig } from '../../resources/js/csp.js';
import { dailyChallengeCards } from '../../resources/js/daily-challenges.js';

test('a game configuration rendered as a JSON string is decoded before it reaches the component', () => {
    const config = { puzzle: '0'.repeat(81), challenge: { seconds: 30 }, daily: null, sizeLabel: '9×9', versus: { code: 'ABC' } };
    const component = withJsonConfig((received) => received);

    assert.deepEqual(component(JSON.stringify(config)), config);
    assert.deepEqual(component(config), config, 'an object (the previous format) still works');
});

test('a finished daily grid link is blocked while an open one is left alone', () => {
    const cards = dailyChallengeCards('2026-12-16');
    const calls = [];
    const event = { preventDefault: () => calls.push('prevent'), stopPropagation: () => calls.push('stop') };

    cards.guardCompleted('sudoku', event);
    assert.deepEqual(calls, []);

    cards.completed.sudoku = true;
    cards.guardCompleted('sudoku', event);
    assert.deepEqual(calls, ['prevent', 'stop']);

    cards.guardCompleted('binairo', event);
    assert.deepEqual(calls, ['prevent', 'stop'], 'the other game stays open');
});
