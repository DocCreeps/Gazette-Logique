/**
 * Result sharing and "beat my time" challenges, shared by the Sudoku and Binairo game components.
 *
 * A challenge link reopens the very same grid (numbered references or a custom `grid` query) and carries the time to beat in `defi`:
 * `defi=<seconds>-<errors>-<hints>-<difficulty>`.
 */

export function formatDuration(totalSeconds) {
    const seconds = Math.max(0, Math.floor(Number(totalSeconds) || 0));
    const minutes = Math.floor(seconds / 60);
    return `${String(minutes).padStart(2, '0')}:${String(seconds % 60).padStart(2, '0')}`;
}

export function plural(count, one, many) {
    return `${count} ${count > 1 ? many : one}`;
}

/**
 * Link reopening a grid with the given result as the score to beat. Numbered grids use their short address
 * (`refUrl`, e.g. /sudoku/grille/hard-48213); other grids (custom ones) carry their whole content in `grid`.
 */
export function buildChallengeUrl({ baseUrl, refUrl = null, puzzle, size = null, seconds, errors, hints, difficulty }) {
    // refUrl is often a Laravel path (/sudoku/grille/...), so always resolve it against an absolute base.
    const url = new URL(refUrl ?? baseUrl, baseUrl);
    if (!refUrl) {
        if (size) url.searchParams.set('size', String(size));
        url.searchParams.set('grid', puzzle);
    }
    url.searchParams.set('defi', [Math.floor(seconds), errors, hints, difficulty].join('-'));
    return url.toString();
}

/** Lexicographic comparison on (time, errors, hints): is `result` strictly better than `target`? */
export function beatsChallenge(result, target) {
    const a = [result.seconds, result.errors, result.hints];
    const b = [target.seconds, target.errors, target.hints];
    for (let i = 0; i < a.length; i++) {
        if (a[i] !== b[i]) return a[i] < b[i];
    }
    return false;
}

export function challengeOutcome(result, target) {
    if (!target) return null;
    if (beatsChallenge(result, target)) {
        const gain = target.seconds - result.seconds;
        if (gain > 0) return { beaten: true, text: `Victoire ! Vous battez le temps de référence de ${formatDuration(gain)}.` };
        if (result.errors < target.errors) return { beaten: true, text: `Victoire ! Même temps, ${target.errors - result.errors} erreur${target.errors - result.errors > 1 ? 's' : ''} de moins.` };
        return { beaten: true, text: `Victoire ! Même temps et mêmes erreurs, ${target.hints - result.hints} indice${target.hints - result.hints > 1 ? 's' : ''} de moins.` };
    }
    if (result.seconds > target.seconds) {
        return { beaten: false, text: `Défaite. Le temps de référence est meilleur de ${formatDuration(result.seconds - target.seconds)}.` };
    }
    if (result.errors > target.errors) {
        return { beaten: false, text: `Défaite à temps égal : ${result.errors - target.errors} erreur${result.errors - target.errors > 1 ? 's' : ''} de plus.` };
    }
    if (result.hints > target.hints) {
        return { beaten: false, text: `Défaite à temps et erreurs égaux : ${result.hints - target.hints} indice${result.hints - target.hints > 1 ? 's' : ''} de plus.` };
    }
    return { beaten: false, text: 'Défaite. Il faut améliorer au moins un critère pour dépasser le score.' };
}

export function buildShareText({ gameLabel, difficultyLabel, seconds, errors, hints, daily = null, position = null, total = null, challengeUrl = null }) {
    const stats = `${formatDuration(seconds)}, ${plural(errors, 'erreur', 'erreurs')}, ${plural(hints, 'indice', 'indices')}`;

    let line;
    if (daily) {
        line = `${gameLabel} du jour (${daily.date}) résolu en ${stats} sur La Gazette Logique. Et vous ?`;
    } else if (position !== null && total !== null && total > 1) {
        line = `Manche Versus ${gameLabel} ${difficultyLabel} sur La Gazette Logique : ${position}${position === 1 ? 'er' : 'e'} sur ${total} en ${stats}.`;
        if (challengeUrl) line += ' Saurez-vous faire mieux ?';
    } else {
        line = `J’ai résolu un ${gameLabel} ${difficultyLabel} en ${stats} sur La Gazette Logique. Saurez-vous faire mieux ?`;
    }

    return challengeUrl ? `${line}\n${challengeUrl}` : line;
}

/**
 * Opens the native share sheet when available, otherwise copies the text to the clipboard.
 * @returns {Promise<'shared'|'copied'|'cancelled'|'failed'>}
 */
export async function shareText({ title, text, url = null }, env = globalThis) {
    const nav = env.navigator ?? {};

    if (typeof nav.share === 'function') {
        try {
            // when the link is already part of `text`, do not pass it twice
            await nav.share({ title, text, ...(url && !text.includes(url) ? { url } : {}) });
            return 'shared';
        } catch (error) {
            if (error?.name === 'AbortError') return 'cancelled';
            // fall through to the clipboard
        }
    }

    try {
        if (nav.clipboard?.writeText) {
            await nav.clipboard.writeText(url ?? text);
            return 'copied';
        }
    } catch {
        // ignore, reported as failed below
    }

    return 'failed';
}

export const SHARE_FEEDBACK = {
    shared: 'Défi partagé ✓',
    copied: 'Lien du défi copié ✓',
    failed: 'Partage impossible. Le lien n’a pas pu être copié.',
    cancelled: '',
};

export function shareState(initialConfig) {
    return {
        challenge: initialConfig.challenge ?? null,
        number: initialConfig.number ?? null,
        refUrl: initialConfig.refUrl ?? null,
        gridLinkCopied: false,
        shareFeedback: '',
    };
}

/**
 * Methods mixed into a game component. The component must provide: difficulty, difficultyLabel, elapsedSeconds,
 * mistakes, hintsUsed, daily, versus, versusPlayers and puzzleString() (+ `size` for Binairo).
 */
export function shareMethods({ gameLabel, isBinairo = false }) {
    const gamePath = isBinairo ? '/binairo' : '/sudoku';

    function shareContent(game) {
        const url = game.challengeLinkFor(window.location.origin + gamePath);
        const text = buildShareText({
            gameLabel,
            difficultyLabel: game.challenge?.difficultyLabel ?? game.difficultyLabel,
            ...game.currentResult(),
            daily: game.daily,
            challengeUrl: url,
        });
        return { text, url };
    }

    return {
        currentResult() {
            return { seconds: this.elapsedSeconds, errors: this.mistakes, hints: this.hintsUsed };
        },

        challengeResult() {
            return this.completed ? challengeOutcome(this.currentResult(), this.challenge) : null;
        },

        // Template-friendly accessors: Alpine's CSP build does not support optional chaining.
        challengeBeaten() {
            return this.challengeResult()?.beaten === true;
        },

        challengeResultText() {
            return this.challengeResult()?.text ?? '';
        },

        challengeRanking() {
            if (!this.challenge) return [];

            const creator = {
                id: 'creator',
                label: 'Créateur',
                seconds: this.challenge.seconds,
                errors: this.challenge.errors,
                hints: this.challenge.hints,
                isPlayer: false,
            };
            const player = {
                id: 'player',
                label: 'Vous',
                seconds: this.elapsedSeconds,
                errors: this.mistakes,
                hints: this.hintsUsed,
                isPlayer: true,
            };

            return this.challengeResult()?.beaten ? [player, creator] : [creator, player];
        },

        challengeLinkFor(baseUrl) {
            return buildChallengeUrl({
                baseUrl,
                refUrl: this.refUrl,
                puzzle: this.puzzleString(),
                size: isBinairo ? this.size : null,
                difficulty: this.challenge?.difficulty ?? this.difficulty,
                ...this.currentResult(),
            });
        },

        shareActionLabel() {
            if (this.daily) {
                return typeof navigator.share === 'function' ? 'Partager le résultat' : 'Copier le résultat';
            }

            return typeof navigator.share === 'function' ? 'Partager le défi' : 'Copier le lien du défi';
        },

        async shareResult() {
            const { text, url } = shareContent(this);
            await this.deliverShare(`${gameLabel} · La Gazette Logique`, text, url);
        },

        async shareVersusResult() {
            const me = this.versusPlayers.find((player) => player.id === this.versus.playerId);
            if (!me) return;
            const result = { seconds: me.elapsedSeconds, errors: me.errors, hints: me.hintsUsed };
            const url = buildChallengeUrl({
                baseUrl: this.versus.challengeUrl,
                refUrl: this.versusReference ? this.versus.gridUrlTemplate.replace('__REF__', this.versusReference) : null,
                puzzle: this.puzzleString(),
                size: isBinairo ? this.size : null,
                difficulty: this.difficulty,
                ...result,
            });
            const text = buildShareText({
                gameLabel,
                difficultyLabel: this.difficultyLabel,
                ...result,
                position: this.versusPlayers.findIndex((player) => player.id === me.id) + 1,
                total: this.versusPlayers.length,
                challengeUrl: url,
            });
            await this.deliverShare(`Versus ${gameLabel} · La Gazette Logique`, text, url);
        },

        /** Copies the grid's short address (e.g. /sudoku/grille/hard-48213) to the clipboard. */
        async copyGridLink() {
            if (!this.refUrl) return;
            try {
                const absoluteUrl = new URL(this.refUrl, window.location.origin).toString();
                await navigator.clipboard.writeText(absoluteUrl);
                this.gridLinkCopied = true;
                setTimeout(() => { this.gridLinkCopied = false; }, 1800);
            } catch {
                window.prompt?.('Copiez le lien de la grille :', new URL(this.refUrl, window.location.origin).toString());
            }
        },

        async deliverShare(title, text, url) {
            const outcome = await shareText({ title, text, url });
            this.shareFeedback = outcome === 'copied' && !url
                ? 'Résultat copié ✓'
                : (SHARE_FEEDBACK[outcome] ?? '');

            if (outcome === 'failed' && url) window.prompt?.('Copiez le lien du défi :', url);
            if (this.shareFeedback) setTimeout(() => { this.shareFeedback = ''; }, 4000);
        },
    };
}
