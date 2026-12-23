import assert from 'node:assert/strict';
import test from 'node:test';
import { binairoGameComponent } from '../../resources/js/binairo.js';

function game() {
    const component = binairoGameComponent({ size: 6, puzzle: '.'.repeat(36), solution: '1'.repeat(36) });
    component.puzzle = Array(36).fill(-1);
    component.cells = Array(36).fill(-1);
    component.solution = Array(36).fill(1);
    component.snapshot = () => {};
    component.useSolution = () => true;
    component.syncVersus = () => {};
    component.selectedIndex = 0;
    return component;
}

test('a wrong binairo digit is only reported after the delay', (t) => {
    t.mock.timers.enable({ apis: ['setTimeout'] });
    const component = game();
    component.inputDigit(0);
    assert.equal(component.conflicts().has(0), false);
    assert.equal(component.mistakes, 0);
    t.mock.timers.tick(1000);
    assert.equal(component.conflicts().has(0), true);
    assert.equal(component.mistakes, 1);
});

test('cycling to the right digit within the delay is not a mistake', (t) => {
    t.mock.timers.enable({ apis: ['setTimeout'] });
    const component = game();
    component.inputDigit(0);
    component.inputDigit(1);
    t.mock.timers.tick(1000);
    assert.equal(component.mistakes, 0);
});
