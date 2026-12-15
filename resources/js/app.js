import { binairoGameComponent, binairoSolverComponent } from './binairo';
import { dailyChallengeCards } from './daily-challenges';
import { gameSessions } from './game-sessions';
import { gameStatistics } from './game-statistics';
import { sudokuGameComponent, sudokuSolverComponent } from './sudoku';

const registerAlpineComponents = () => {
    if (!window.Alpine) return;
    window.Alpine.data('sudokuGame', sudokuGameComponent);
    window.Alpine.data('sudokuSolver', sudokuSolverComponent);
    window.Alpine.data('binairoGame', binairoGameComponent);
    window.Alpine.data('binairoSolver', binairoSolverComponent);
    window.Alpine.data('dailyChallengeCards', dailyChallengeCards);
    window.Alpine.data('gameSessions', gameSessions);
    window.Alpine.data('gameStatistics', gameStatistics);
};

document.addEventListener('alpine:init', registerAlpineComponents);

document.addEventListener('click', async (event) => {
    if (!(event.target instanceof Element)) return;

    const button = event.target.closest('[data-copy-room-link]');
    if (!button) return;

    const field = document.querySelector('[data-versus-invite]');
    const label = button.querySelector('[data-copy-label]');
    if (!field || !label) return;

    let copied = false;

    try {
        if (navigator.clipboard?.writeText) {
            await navigator.clipboard.writeText(field.value);
            copied = true;
        }
    } catch {
        // Use the selection fallback below when clipboard permissions are unavailable.
    }

    if (!copied) {
        try {
            field.focus();
            field.select();
            copied = document.execCommand('copy');
        } catch {
            copied = false;
        }
    }

    label.textContent = copied ? 'Lien copié ✓' : 'Sélectionné — Ctrl+C';
    button.setAttribute('aria-live', 'polite');
    window.setTimeout(() => {
        label.textContent = 'Copier le lien';
    }, 2200);
});

if (window.Alpine) {
    registerAlpineComponents();
}

/**
 * Echo exposes an expressive API for subscribing to channels and listening
 * for events that are broadcast by Laravel. Echo and event broadcasting
 * allow your team to quickly build robust real-time web applications.
 */

import './echo';
