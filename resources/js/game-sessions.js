const STORAGE_KEY = 'gazette:game-sessions:v1';
const RESUME_KEY = 'gazette:game-sessions:resume';
const MODES = new Set(['sudoku', 'binairo']);
const STATUSES = new Set(['active', 'parked', 'abandoned']);
const MAX_SESSIONS = 100;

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

        init() {
            this.refresh();
        },

        refresh() {
            this.sessions = getGameSessions();
        },

        statusCount(status) {
            return this.sessions.filter((session) => session.status === status).length;
        },

        resume(session) {
            requestGameSessionResume(session.id);
        },

        remove(session) {
            removeGameSession(session.id);
            this.refresh();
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
