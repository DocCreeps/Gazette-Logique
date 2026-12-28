const STORAGE_KEY = 'gazette:game-sessions:v1';
const RESUME_KEY = 'gazette:game-sessions:resume';
const MODES = new Set(['sudoku', 'binairo']);
const STATUSES = new Set(['active', 'parked', 'abandoned']);
const MAX_SESSIONS = 100;
const DISCARDED_KEY = 'gazette:game-sessions:discarded';

function safeStorage() {
    try {
        return globalThis.localStorage ?? null;
    } catch {
        return null;
    }
}

function sessionSize(session) {
    return session.mode === 'sudoku' ? 9 : Number(session.size);
}

function isValidSession(session) {
    if (!session || typeof session !== 'object' || Array.isArray(session)) return false;
    if (typeof session.id !== 'string' || !session.id || !MODES.has(session.mode) || !STATUSES.has(session.status)) return false;
    if (typeof session.route !== 'string' || !/^\/(?![\\/])/.test(session.route) || /[\t\n\r]/.test(session.route)) return false;

    const size = sessionSize(session);
    const total = size * size;
    const digits = session.mode === 'sudoku' ? /^[0-9]+$/ : /^[01.]+$/;
    return (session.mode === 'sudoku' || [6, 8, 10, 12].includes(size))
        && ['puzzle', 'solution', 'cells'].every((key) => typeof session[key] === 'string' && session[key].length === total && digits.test(session[key]))
        && Number.isFinite(Number(session.elapsedSeconds))
        && Number.isFinite(Number(session.mistakes))
        && Number.isFinite(Number(session.hintsUsed));
}

function readStoredSessions() {
    const storage = safeStorage();
    if (!storage) return [];

    try {
        const parsed = JSON.parse(storage.getItem(STORAGE_KEY) || '[]');
        return Array.isArray(parsed) ? parsed.filter(isValidSession) : [];
    } catch {
        return [];
    }
}

export function getGameSessions(mode = null) {
    return readStoredSessions()
        .filter((session) => mode === null || session.mode === mode)
        .sort((a, b) => Number(b.updatedAt || 0) - Number(a.updatedAt || 0));
}

export function saveGameSession(session) {
    if (!isValidSession(session)) return false;
    const storage = safeStorage();
    if (!storage) return false;

    try {
        const sessions = readStoredSessions().filter((saved) => saved.id !== session.id);
        sessions.unshift({
            ...session,
            elapsedSeconds: Math.max(0, Math.floor(Number(session.elapsedSeconds))),
            mistakes: Math.max(0, Math.floor(Number(session.mistakes))),
            hintsUsed: Math.max(0, Math.floor(Number(session.hintsUsed))),
            updatedAt: Date.now(),
        });
        storage.setItem(STORAGE_KEY, JSON.stringify(sessions.slice(0, MAX_SESSIONS)));
        return true;
    } catch {
        return false;
    }
}

export function removeGameSession(id) {
    const storage = safeStorage();
    if (!storage || typeof id !== 'string') return false;

    try {
        const sessions = readStoredSessions();
        const remaining = sessions.filter((session) => session.id !== id);
        if (remaining.length === sessions.length) return false;
        storage.setItem(STORAGE_KEY, JSON.stringify(remaining));
        return true;
    } catch {
        return false;
    }
}

function readDiscardedCount() {
    const storage = safeStorage();
    if (!storage) return null;

    try {
        return Math.max(0, Math.floor(Number(storage.getItem(DISCARDED_KEY)) || 0));
    } catch {
        return null;
    }
}

export function getDiscardedCount() {
    return readDiscardedCount() ?? 0;
}

// Supprime une grille à la demande du joueur et la compte parmi les abandonnées.
export function discardGameSession(id) {
    const storage = safeStorage();
    const previousCount = readDiscardedCount();
    if (!storage || previousCount === null || !getGameSessions().some((session) => session.id === id)) return false;

    try {
        storage.setItem(DISCARDED_KEY, String(previousCount + 1));
    } catch {
        return false;
    }

    if (removeGameSession(id)) return true;

    try {
        if (previousCount === 0) storage.removeItem(DISCARDED_KEY);
        else storage.setItem(DISCARDED_KEY, String(previousCount));
    } catch {
        // Keep the original deletion failure as the result; storage may be unavailable.
    }

    return false;
}

export function findGameSessionToResume(mode, route) {
    if (!MODES.has(mode) || typeof route !== 'string') return null;
    return getGameSessions(mode).find((session) => session.status === 'active' && session.route === route) ?? null;
}

export function requestGameSessionResume(id) {
    const storage = safeStorage();
    const session = getGameSessions().find((saved) => saved.id === id);
    if (!storage || !session) return false;

    try {
        storage.setItem(RESUME_KEY, id);
        return true;
    } catch {
        return false;
    }
}

export function takeGameSessionResumeRequest() {
    const storage = safeStorage();
    if (!storage) return null;

    try {
        const id = storage.getItem(RESUME_KEY);
        storage.removeItem(RESUME_KEY);
        return id ? getGameSessions().find((session) => session.id === id) ?? null : null;
    } catch {
        return null;
    }
}

export function gameSessions() {
    return {
        sessions: [],
        discarded: 0,
        confirmingId: null,
        deleteTrigger: null,
        notice: '',
        noticeType: 'success',
        noticeTimer: null,

        init() {
            this.refresh();
        },

        refresh() {
            this.sessions = getGameSessions();
            this.discarded = getDiscardedCount();
        },

        statusCount(status) {
            const count = this.sessions.filter((session) => session.status === status).length;
            return status === 'abandoned' ? count + this.discarded : count;
        },

        resume(session) {
            requestGameSessionResume(session.id);
        },

        askRemove(session, trigger) {
            this.confirmingId = session.id;
            this.deleteTrigger = trigger;
            globalThis.setTimeout(() => {
                if (this.confirmingId === session.id) globalThis.document?.getElementById('delete-grid-cancel')?.focus();
            }, 0);
        },

        cancelRemove() {
            this.confirmingId = null;
            const trigger = this.deleteTrigger;
            this.deleteTrigger = null;
            globalThis.setTimeout(() => {
                if (trigger?.isConnected) trigger.focus();
            }, 0);
        },

        pendingModeLabel() {
            const session = this.sessions.find(({ id }) => id === this.confirmingId);
            return session?.mode === 'sudoku' ? 'Sudoku' : 'Binairo';
        },

        trapDeleteFocus(event) {
            const focusable = [...event.currentTarget.querySelectorAll('button:not([disabled]), a[href], [tabindex]:not([tabindex="-1"])')];
            if (!focusable.length) return;

            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        },

        remove(session) {
            const removed = discardGameSession(session.id);
            this.confirmingId = null;
            this.refresh();
            this.showNotice(
                removed
                    ? 'Grille supprimée et ajoutée aux grilles abandonnées.'
                    : 'La grille n’a pas pu être supprimée. Réessayez.',
                removed ? 'success' : 'error',
            );
            this.deleteTrigger = null;
        },

        removePending() {
            const session = this.sessions.find(({ id }) => id === this.confirmingId);
            if (session) this.remove(session);
        },

        showNotice(message, type = 'success') {
            if (this.noticeTimer !== null) globalThis.clearTimeout(this.noticeTimer);
            this.notice = message;
            this.noticeType = type;
            this.noticeTimer = globalThis.setTimeout(() => {
                this.notice = '';
                this.noticeTimer = null;
            }, 5000);
        },

        dismissNotice() {
            if (this.noticeTimer !== null) globalThis.clearTimeout(this.noticeTimer);
            this.noticeTimer = null;
            this.notice = '';
        },

        statusLabel(status) {
            return status === 'active' ? 'En cours'
                : status === 'parked' ? 'Mis de côté'
                    : 'Abandonnée · reprise possible';
        },

        progress(session) {
            const empty = session.mode === 'binairo' ? '.' : '0';
            const filled = [...session.cells].filter((value) => value !== empty).length;
            const total = session.cells.length;
            return total ? Math.round(filled / total * 100) : 0;
        },

        time(session) {
            const seconds = Math.max(0, Number(session.elapsedSeconds) || 0);
            return `${String(Math.floor(seconds / 60)).padStart(2, '0')}:${String(seconds % 60).padStart(2, '0')}`;
        },

        updated(session) {
            try {
                return new Intl.DateTimeFormat('fr-FR', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(session.updatedAt));
            } catch {
                return '';
            }
        },
    };
}
