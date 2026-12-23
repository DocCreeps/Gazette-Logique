/**
 * Client side of the Versus mode, shared by the Sudoku and Binairo game components.
 * State and methods are spread into the Alpine component; `this` is the component.
 * The component must provide: currentGridString(), puzzleString(), applyHint(), startTimer(), stopTimer(),
 * recordCompletedGameStats(), elapsedSeconds, mistakes, hintsUsed, completed, timerHandle.
 */

const POLL_WAITING_MS = 3000;
const POLL_PLAYING_MS = 10000;
const POLL_OFFLINE_MS = 4000;

export function versusClientState(initialConfig) {
    return {
        versus: initialConfig.versus ?? null,
        versusStatus: initialConfig.versus?.initialState?.status ?? 'waiting',
        versusPlayers: initialConfig.versus?.initialState?.players ?? [],
        versusRematchAvailable: Boolean(initialConfig.versus?.initialState?.rematchAvailable),
        versusReference: initialConfig.versus?.initialState?.reference ?? null,
        versusToasts: [],
        seenVersusNotifications: [],
        versusProgress: 0,
        versusStartedAt: null,
        versusClock: 0,
        versusConnected: false,
        versusOffline: false,
        versusBusy: false,
        versusPendingGrids: [],
        versusSyncRunning: false,
        versusSyncError: '',
        versusPollHandle: null,
        disconnectRoom: null,
        versusListeners: null,
        versusRevision: initialConfig.versus?.initialState?.revision ?? 0,
        // Cells the server found wrong for this player ({ index, value }): the solution itself never reaches the browser.
        versusMistakes: initialConfig.versus?.initialMistakes ?? [],
        versusDestroyed: false,
    };
}

export function versusClientMethods() {
    return {
        initVersus() {
            this.versusDestroyed = false;
            this.seenVersusNotifications = (this.versus.initialState?.notifications ?? [])
                .map((notification) => notification.id)
                .filter(Boolean);
            this.applyVersusState(this.versus.initialState);

            if (this.versus.reverb?.key) this.connectVersus();

            // Coming back online or to the foreground: resynchronise immediately instead of waiting for the next poll.
            this.versusListeners = {
                online: () => this.resyncVersus(),
                visible: () => { if (document.visibilityState === 'visible') this.resyncVersus(); },
            };
            window.addEventListener('online', this.versusListeners.online);
            document.addEventListener('visibilitychange', this.versusListeners.visible);

            this.scheduleVersusPoll(1000);
        },

        async connectVersus() {
            try {
                const { connectRoom } = await import('./echo.js');
                if (this.versusDestroyed) return;
                this.disconnectRoom = connectRoom(
                    this.versus.reverb,
                    this.versus.code,
                    (state) => { if (!this.versusDestroyed) this.applyVersusState(state); },
                    (connected) => { this.versusConnected = connected; },
                );
            } catch {
                // Polling continues when the WebSocket client cannot be loaded or initialized.
                this.versusConnected = false;
            }
        },

        destroyVersus() {
            this.versusDestroyed = true;
            clearTimeout(this.versusPollHandle);
            this.versusPollHandle = null;
            if (this.versusListeners) {
                window.removeEventListener('online', this.versusListeners.online);
                document.removeEventListener('visibilitychange', this.versusListeners.visible);
                this.versusListeners = null;
            }
            this.disconnectRoom?.();
            this.disconnectRoom = null;
        },

        scheduleVersusPoll(delay) {
            clearTimeout(this.versusPollHandle);
            this.versusPollHandle = setTimeout(async () => {
                const wasOffline = this.versusOffline;
                await this.refreshVersusState();
                if (this.versusDestroyed) return;
                if (wasOffline || this.versusOffline) this.syncVersus();
                this.scheduleVersusPoll(this.versusOffline ? POLL_OFFLINE_MS : (this.versusStatus === 'waiting' ? POLL_WAITING_MS : POLL_PLAYING_MS));
            }, delay);
        },

        /** Fetches the room state. Returns true when the server answered. */
        async refreshVersusState() {
            try {
                const response = await fetch(this.versus.stateUrl, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
                if (this.versusDestroyed) return false;
                if (response.ok) this.applyVersusPayload(await response.json());
                this.versusOffline = false;
                return response.ok;
            } catch {
                this.versusConnected = false;
                this.versusOffline = true;
                return false;
            }
        },

        /** After a network drop or when the tab comes back: refresh the room, then push the current grid again. */
        async resyncVersus() {
            if (!this.versus) return;
            const reachable = await this.refreshVersusState();
            if (reachable && !this.versusDestroyed) {
                this.versusSyncError = '';
                this.syncVersus();
            }
        },

        /** A player-scoped server answer: the public room state plus this player's own wrong cells. */
        applyVersusPayload(payload) {
            if (Array.isArray(payload?.mistakes)) this.versusMistakes = payload.mistakes;
            this.applyVersusState(payload?.state);
        },

        /** Wrong cells reported by the server that still hold the same digit (an edited cell is re-checked on the next sync). */
        versusMistakeIndices() {
            return this.versusMistakes
                .filter(({ index, value }) => String(this.cells[index]) === String(value))
                .map(({ index }) => index);
        },

        applyVersusState(state) {
            if (!state) return;
            if (Number.isInteger(state.revision) && state.revision <= this.versusRevision) return;
            if (Number.isInteger(state.revision)) this.versusRevision = state.revision;
            this.receiveVersusNotifications(state.notifications ?? []);
            this.versusStatus = state.status;
            this.versusRematchAvailable = Boolean(state.rematchAvailable);
            this.versusReference = state.reference ?? null;
            this.versusStartedAt = state.startedAt ? Date.parse(state.startedAt) : null;
            if (this.versusStartedAt !== null && state.status === 'playing') {
                this.versusClock = Math.max(0, Math.floor((Date.now() - this.versusStartedAt) / 1000));
                this.elapsedSeconds = this.versusClock;
            }
            this.versusPlayers = state.players || [];
            const current = this.versusPlayers.find((player) => player.id === this.versus.playerId);
            if (current) {
                this.versusProgress = current.progress;
                this.mistakes = current.errors;
                this.hintsUsed = current.hintsUsed;
                if (current.completed) {
                    this.completed = true;
                    this.elapsedSeconds = current.elapsedSeconds;
                    const placement = this.versusPlayers.findIndex((player) => player.id === this.versus.playerId) + 1;
                    this.recordCompletedGameStats({
                        errors: current.errors,
                        hintsUsed: current.hintsUsed,
                        elapsedSeconds: current.elapsedSeconds,
                        versusPlacement: placement > 0 ? placement : null,
                        versusParticipants: this.versusPlayers.length,
                    });
                } else if (state.status === 'playing') {
                    this.elapsedSeconds = this.versusClock;
                }
            }
            if (state.status === 'waiting' || state.status === 'finished') this.stopTimer();
            else if (this.timerHandle === null) this.startTimer();
        },

        receiveVersusNotifications(notifications) {
            for (const notification of notifications) {
                if (!notification?.id || this.seenVersusNotifications.includes(notification.id)) continue;

                this.seenVersusNotifications.push(notification.id);
                this.versusToasts.push(notification);
                if (this.versusToasts.length > 4) this.versusToasts.shift();
                setTimeout(() => this.dismissVersusToast(notification.id), 7000);
            }

            this.seenVersusNotifications = this.seenVersusNotifications.slice(-100);
        },

        dismissVersusToast(id) {
            this.versusToasts = this.versusToasts.filter((notification) => notification.id !== id);
        },

        versusElapsedFor(player) {
            if (player.completed) return player.elapsedSeconds;
            return this.versusStatus === 'playing' ? this.versusClock : player.elapsedSeconds;
        },

        syncVersus() {
            const currentPlayer = this.versusPlayers.find((player) => player.id === this.versus?.playerId);
            if (!this.versus || this.versusStatus !== 'playing' || currentPlayer?.completed) return;
            this.versusPendingGrids.push(this.currentGridString());
            if (!this.versusSyncRunning) this.flushVersusUpdates();
        },

        isVersusHost() {
            return Boolean(this.versusPlayers.find((player) => player.id === this.versus?.playerId)?.isHost);
        },

        async flushVersusUpdates() {
            if (!this.versus || this.versusSyncRunning) return;
            this.versusSyncRunning = true;
            while (this.versusPendingGrids.length > 0) {
                const grid = this.versusPendingGrids.shift();
                try {
                    const response = await fetch(this.versus.progressUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: this.versusHeaders(),
                        body: JSON.stringify({ grid }),
                    });
                    const payload = await response.json();
                    if (!response.ok) throw new Error(payload.message || 'Impossible de synchroniser la grille.');
                    this.versusOffline = false;
                    this.versusSyncError = '';
                    this.applyVersusPayload(payload);
                } catch (error) {
                    if (error instanceof TypeError) {
                        // network failure: keep playing, the next resync sends the whole grid again
                        this.versusOffline = true;
                    } else {
                        this.versusSyncError = error.message;
                    }
                    this.versusPendingGrids = [];
                    break;
                }
            }
            this.versusSyncRunning = false;
        },

        versusHeaders() {
            return {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
            };
        },

        async postVersusAction(url) {
            const response = await fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: this.versusHeaders(),
            });
            const payload = await response.json();
            if (!response.ok) throw new Error(payload.message || 'Cette action est indisponible.');
            this.applyVersusPayload(payload);
            return payload;
        },

        async markVersusReady() {
            try {
                await this.postVersusAction(this.versus.readyUrl);
            } catch (error) {
                this.versusSyncError = error.message;
            }
        },

        async startVersus() {
            try {
                await this.postVersusAction(this.versus.startUrl);
            } catch (error) {
                this.versusSyncError = error.message;
            }
        },

        /** Any player of a finished room can launch the rematch, then everybody moves to the new room. */
        async requestRematch() {
            if (this.versusBusy) return;
            this.versusBusy = true;
            try {
                await this.postVersusAction(this.versus.rematchUrl);
                await this.enterRematch();
            } catch (error) {
                this.versusSyncError = error.message;
            } finally {
                this.versusBusy = false;
            }
        },

        async joinRematch() {
            if (this.versusBusy) return;
            this.versusBusy = true;
            try {
                await this.enterRematch();
            } catch (error) {
                this.versusSyncError = error.message;
            } finally {
                this.versusBusy = false;
            }
        },

        async enterRematch() {
            const response = await fetch(this.versus.rematchJoinUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: this.versusHeaders(),
            });
            const payload = await response.json();
            if (!response.ok) throw new Error(payload.message || 'Impossible de rejoindre la revanche.');
            window.location.assign(payload.url);
        },

        async requestVersusHint() {
            try {
                const response = await fetch(this.versus.hintUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: this.versusHeaders(),
                    body: JSON.stringify({ grid: this.currentGridString() }),
                });
                const payload = await response.json();
                if (!response.ok) throw new Error(payload.message || 'Aucun indice disponible.');
                const player = payload.state.players.find((item) => item.id === this.versus.playerId);
                this.applyHint({ hint: payload.hint, hintsUsed: player?.hintsUsed });
                this.applyVersusState(payload.state);
            } catch (error) {
                this.versusSyncError = error.message;
            }
        },
    };
}
