import { recordDailyCompletion } from '../daily-challenges.js';
import { recordGameCompletion } from '../game-statistics.js';
import { findGameSessionToResume, removeGameSession, saveGameSession, takeGameSessionResumeRequest } from '../game-sessions.js';
import { formatDuration, shareMethods, shareState } from '../share-result.js';
import { versusClientMethods, versusClientState } from '../versus-client.js';
import { gameHints } from './hints.js';
import { historyMethods } from './history.js';
import { handleGameKey } from './keyboard.js';

function gameId(game, mode) {
    if (game.versus) return `versus:${game.versus.code}:${game.versus.playerId}`;
    if (game.daily) return `daily:${mode}:${game.daily.date}`;
    const id = window.crypto?.randomUUID?.() ?? `${Date.now()}-${Math.random().toString(36).slice(2)}`;
    return `solo:${mode}:${id}`;
}

export function createGame(initialConfig, gameLabel, grid, defaultHelpers) {
    const mode = gameLabel.toLowerCase();
    const isBinairo = mode === 'binairo';
    const helpersKey = `gazette_${mode}_helpers`;
    return {
        puzzle: [],
        solution: [],
        cells: [],
        history: [],
        redoStack: [],
        selectedIndex: null,
        lockedDigit: null,
        paused: false,
        completed: false,
        mistakes: 0,
        elapsedSeconds: 0,
        timerHandle: null,
        difficulty: initialConfig.difficulty || 'easy',
        difficultyLabel: initialConfig.difficultyLabel || 'Facile',
        cluesCount: initialConfig.cluesCount || 0,
        daily: initialConfig.daily ?? null,
        dailyCompletionRecorded: false,
        statsCompletionRecorded: false,
        statsGameId: null,
        sessionReady: false,
        sessionStatus: 'active',
        sessionSaveHandle: null,
        sessionPageHideHandler: null,
        homeUrl: initialConfig.homeUrl || '/',
        maxHints: initialConfig.maxHints ?? 2,
        hintsUsed: initialConfig.hintsUsed ?? 0,
        rechargeSeconds: initialConfig.rechargeSeconds ?? 60,
        rechargePlacements: initialConfig.rechargePlacements ?? 6,
        hint: null,
        showHelpersDrawer: false,
        mobileMenu: false,
        helpers: { ...defaultHelpers },
        ...gameHints({ showFirstHintCountdown: isBinairo }),
        ...historyMethods,
        ...versusClientState(initialConfig),
        ...versusClientMethods(),
        ...shareState(initialConfig),
        ...shareMethods({ gameLabel, isBinairo }),

        init() {
            this.loadHelpers();
            if (this.versus) Object.assign(this.helpers, this.versus.helpers);
            const route = this.currentRoute();
            const requestedSession = this.versus ? null : takeGameSessionResumeRequest();
            const session = requestedSession?.mode === mode && requestedSession.route === route
                ? requestedSession
                : findGameSessionToResume(mode, route);
            if (!this.versus && session && session.daily?.date === initialConfig.daily?.date) {
                this.loadGameData({ ...initialConfig, ...session });
                this.restoreGameSession(session);
                this.sessionStatus = 'active';
            } else {
                this.loadGameData(initialConfig);
            }
            if (this.versus?.initialGrid) {
                this.cells = grid.parse(this.versus.initialGrid, this.size);
                if (!isBinairo && this.helpers.autoNotes) this.refreshAutoNotes();
            }
            this.sessionReady = true;
            if (!this.versus) {
                const fields = ['cells', 'selectedIndex', 'lockedDigit', 'mistakes', 'hintsUsed'];
                if (!isBinairo) fields.push('notes', 'noteMode');
                for (const field of fields) this.$watch?.(field, () => this.scheduleSessionSave());
                this.sessionPageHideHandler = () => this.persistGameSession();
                globalThis.window?.addEventListener?.('pagehide', this.sessionPageHideHandler);
                this.persistGameSession();
            }
            this.startTimer();
            if (this.versus) this.initVersus();
        },

        destroy() {
            this.persistGameSession();
            if (this.sessionSaveHandle !== null) clearTimeout(this.sessionSaveHandle);
            globalThis.window?.removeEventListener?.('pagehide', this.sessionPageHideHandler);
            this.stopTimer();
            this.destroyVersus();
        },

        loadHelpers() {
            try {
                let raw = localStorage.getItem(helpersKey);
                if (raw === null && !isBinairo) raw = localStorage.getItem('logic_arena_sudoku_helpers');
                if (raw) this.helpers = { ...defaultHelpers, ...JSON.parse(raw) };
            } catch {
                this.helpers = { ...defaultHelpers };
            }
        },

        saveHelpers() {
            try {
                localStorage.setItem(helpersKey, JSON.stringify(this.helpers));
            } catch {
                // Preferences still apply for the current session when storage is unavailable.
            }
        },

        toggleHelper(key) {
            this.helpers[key] = !this.helpers[key];
            this.saveHelpers();
            if (!isBinairo && key === 'autoNotes' && this.helpers.autoNotes) this.fillAllCandidates();
        },

        resetGameData(payload) {
            this.puzzle = grid.parse(payload.puzzle, this.size);
            this.solution = grid.parse(payload.solution, this.size);
            this.cells = [...this.puzzle];
            this.history = [];
            this.redoStack = [];
            this.selectedIndex = null;
            this.lockedDigit = null;
            this.paused = false;
            this.completed = false;
            this.mobileMenu = false;
            this.mistakes = 0;
            this.elapsedSeconds = 0;
            this.hint = null;
            this.maxHints = payload.maxHints ?? this.maxHints;
            this.hintsUsed = payload.hintsUsed ?? 0;
            this.rechargeSeconds = payload.rechargeSeconds ?? this.rechargeSeconds;
            this.rechargePlacements = payload.rechargePlacements ?? this.rechargePlacements;
            this.statsCompletionRecorded = false;
            this.statsGameId = gameId(this, mode);
            this.sessionStatus = 'active';
            this.challenge = payload.challenge ?? null;
            this.number = payload.number ?? null;
            this.refUrl = payload.refUrl ?? null;
            this.shareFeedback = '';
            this.syncAddressBar();
        },

        currentRoute() {
            const location = globalThis.window?.location;
            return location ? `${location.pathname}${location.search}` : '/';
        },

        beforeGameDataLoad() {
            if (!this.sessionReady || this.versus || this.completed) return;
            if (this.statsGameId) this.persistGameSession('abandoned');
        },

        finishGameDataLoad() {
            if (!this.sessionReady) return;
            this.sessionStatus = 'active';
            this.persistGameSession();
        },

        restoreGameSession(session) {
            this.cells = grid.parse(session.cells, this.size);
            this.elapsedSeconds = Math.max(0, Number(session.elapsedSeconds) || 0);
            this.mistakes = Math.max(0, Number(session.mistakes) || 0);
            this.hintsUsed = Math.max(0, Number(session.hintsUsed) || 0);
            this.statsGameId = session.id;
            this.statsCompletionRecorded = false;
            this.dailyCompletionRecorded = false;
            this.completed = false;
            this.paused = false;
            const selectedIndex = session.selectedIndex === null ? null : Number(session.selectedIndex);
            this.selectedIndex = Number.isInteger(selectedIndex) && selectedIndex >= 0 && selectedIndex < this.cells.length
                ? selectedIndex
                : null;
            this.lockedDigit = session.lockedDigit !== null && session.lockedDigit !== undefined
                && Number.isInteger(Number(session.lockedDigit)) ? Number(session.lockedDigit) : null;
            this.history = [];
            this.redoStack = [];
            if (!isBinairo) this.noteMode = Boolean(session.noteMode);
            if (!isBinairo && Array.isArray(session.notes) && session.notes.length === this.cells.length) {
                this.notes = session.notes.map((digits) => Array.isArray(digits) ? [...digits] : []);
            }
            if (session.daily) this.daily = session.daily;
            this.challenge = session.challenge ?? null;
            this.number = session.number ?? null;
            this.refUrl = session.refUrl ?? null;
        },

        sessionSnapshot(status = this.sessionStatus) {
            return {
                id: this.statsGameId,
                mode,
                status,
                puzzle: this.puzzleString(),
                solution: grid.serialize(this.solution),
                cells: this.currentGridString(),
                notes: isBinairo ? undefined : this.notes.map((digits) => [...digits]),
                size: this.size,
                sizeLabel: this.sizeLabel ?? null,
                difficulty: this.difficulty,
                difficultyLabel: this.difficultyLabel,
                cluesCount: this.cluesCount,
                elapsedSeconds: this.elapsedSeconds,
                mistakes: this.mistakes,
                hintsUsed: this.hintsUsed,
                selectedIndex: this.selectedIndex,
                lockedDigit: this.lockedDigit,
                noteMode: isBinairo ? undefined : this.noteMode,
                maxHints: this.maxHints,
                rechargeSeconds: this.rechargeSeconds,
                rechargePlacements: this.rechargePlacements,
                daily: this.daily,
                challenge: this.challenge,
                number: this.number,
                refUrl: this.refUrl,
                route: this.currentRoute(),
                updatedAt: Date.now(),
            };
        },

        persistGameSession(status = this.sessionStatus) {
            if (!this.sessionReady || this.completed || this.versus || !this.statsGameId) return false;
            this.sessionStatus = status;
            return saveGameSession(this.sessionSnapshot(status));
        },

        scheduleSessionSave() {
            if (!this.sessionReady || this.completed || this.versus) return;
            if (this.sessionSaveHandle !== null) clearTimeout(this.sessionSaveHandle);
            this.sessionSaveHandle = setTimeout(() => {
                this.sessionSaveHandle = null;
                this.persistGameSession();
            }, 250);
        },

        parkCurrentGame() {
            if (!this.persistGameSession('parked')) return;
            const location = globalThis.window?.location;
            if (location?.assign) location.assign(this.homeUrl);
        },

        startTimer() {
            this.stopTimer();
            this.timerHandle = setInterval(() => {
                if (!this.paused && !this.completed) this.tickTimer();
            }, 1000);
        },

        stopTimer() {
            if (this.timerHandle !== null) clearInterval(this.timerHandle);
            this.timerHandle = null;
        },

        formattedTime(seconds = this.elapsedSeconds) {
            return formatDuration(seconds);
        },

        togglePause() {
            if (!this.completed) this.paused = !this.paused;
        },

        toggleLockDigit(digit) {
            this.lockedDigit = this.lockedDigit === digit ? null : digit;
        },

        isGiven(index) {
            return this.puzzle[index] !== grid.emptyCell;
        },

        canEditGrid() {
            return !this.versus || this.versusStatus === 'playing';
        },

        conflicts() {
            const result = this.helpers.showConflicts ? grid.conflicts(this.cells.map((value, i) => (i === this.pendingCell ? grid.emptyCell : value)), this.size) : new Set();
            if (this.useSolution()) {
                this.cells.forEach((value, i) => {
                    if (value !== grid.emptyCell && !this.isGiven(i) && value !== this.solution[i]) result.add(i);
                });
            } else if (this.versus && this.helpers.checkAgainstSolution) {
                // Versus never ships the solution: the server tells which of our cells are wrong.
                this.versusMistakeIndices().forEach((i) => result.add(i));
            }
            // Une saisie encore en attente n'est pas signalée (Binairo).
            result.delete(this.pendingCell);
            return result;
        },

        filledProgress() {
            if (this.versus) return this.versusProgress;
            const filled = this.cells.filter((value) => value !== grid.emptyCell).length;
            return Math.round(filled / (this.size * this.size) * 100);
        },

        completeGame() {
            const justCompleted = !this.completed;
            this.completed = true;
            this.lockedDigit = null;
            if (!justCompleted) return;
            if (this.statsGameId) removeGameSession(this.statsGameId);
            if (!this.versus) this.recordCompletedGameStats();
            if (this.daily && !this.dailyCompletionRecorded) {
                this.dailyCompletionRecorded = true;
                recordDailyCompletion(this.daily);
            }
        },

        recordCompletedGameStats(overrides = {}) {
            if (this.statsCompletionRecorded || !this.statsGameId) return;
            recordGameCompletion({
                id: this.statsGameId,
                mode,
                difficulty: this.difficulty,
                errors: overrides.errors ?? this.mistakes,
                hintsUsed: overrides.hintsUsed ?? this.hintsUsed,
                elapsedSeconds: overrides.elapsedSeconds ?? this.elapsedSeconds,
                daily: Boolean(this.daily),
                versus: Boolean(this.versus),
                challenge: this.challenge ? {
                    won: this.challengeResult()?.beaten === true,
                    targetSeconds: this.challenge.seconds,
                    targetErrors: this.challenge.errors,
                    targetHints: this.challenge.hints,
                } : null,
                versusPlacement: overrides.versusPlacement,
                versusParticipants: overrides.versusParticipants,
                size: isBinairo ? this.size : null,
                completedAt: overrides.completedAt,
            });
            this.statsCompletionRecorded = true;
        },

        currentGridString() {
            return grid.serialize(this.cells);
        },

        puzzleString() {
            return grid.serialize(this.puzzle);
        },

        syncAddressBar() {
            const browserWindow = globalThis.window;
            if (this.versus || this.daily || this.challenge || !this.refUrl || !browserWindow?.history?.replaceState) return;
            try {
                const target = new URL(this.refUrl);
                if (target.origin === browserWindow.location.origin && target.pathname !== browserWindow.location.pathname) {
                    browserWindow.history.replaceState(browserWindow.history.state, '', target.pathname);
                }
            } catch {
                // Keep the current address.
            }
        },

        hasSolution() {
            return this.solution.some((value) => value !== grid.emptyCell);
        },

        useSolution() {
            return Boolean(this.helpers.checkAgainstSolution) && this.hasSolution();
        },

        handleKeydown(event) {
            if (!this.canEditGrid()) return;
            handleGameKey(this, event, grid, !isBinairo);
        },
    };
}
