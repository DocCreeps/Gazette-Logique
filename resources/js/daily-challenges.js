const DAILY_MODES = ['sudoku', 'binairo'];

const storageKey = (date, mode) => `gazette:daily:${date}:${mode}:completed`;

export function recordDailyCompletion(challenge) {
    if (!challenge?.date || !DAILY_MODES.includes(challenge.mode)) return;

    try {
        localStorage.setItem(storageKey(challenge.date, challenge.mode), '1');
    } catch {
        // The in-page event still updates an open home page if storage is unavailable.
    }

    window.dispatchEvent(new CustomEvent('daily-grid-completed', { detail: challenge }));
}

export function dailyChallengeCards(date) {
    return {
        date,
        completed: { sudoku: false, binairo: false },
        completionListener: null,
        storageListener: null,

        init() {
            this.refresh();
            this.completionListener = (event) => {
                if (event.detail?.date === this.date && DAILY_MODES.includes(event.detail?.mode)) {
                    this.completed[event.detail.mode] = true;
                }
            };
            this.storageListener = (event) => {
                if (DAILY_MODES.some((mode) => event.key === storageKey(this.date, mode))) this.refresh();
            };
            window.addEventListener('daily-grid-completed', this.completionListener);
            window.addEventListener('storage', this.storageListener);
        },

        destroy() {
            window.removeEventListener('daily-grid-completed', this.completionListener);
            window.removeEventListener('storage', this.storageListener);
        },

        refresh() {
            for (const mode of DAILY_MODES) {
                try {
                    this.completed[mode] = localStorage.getItem(storageKey(this.date, mode)) === '1';
                } catch {
                    this.completed[mode] = false;
                }
            }
        },
    };
}
