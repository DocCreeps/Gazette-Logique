<section x-show="versusStatus !== 'waiting'" x-cloak class="grid gap-5 lg:grid-cols-[minmax(0,1.35fr)_minmax(280px,0.9fr)] lg:items-start">
    <section class="lg:col-span-2">
        <div class="mx-auto w-full max-w-lg border border-stone-300 bg-[#fcf9f2] px-3 py-2.5">
            <div class="mb-2 flex flex-wrap items-center justify-center gap-2">
                <p class="text-[9px] font-semibold uppercase tracking-[0.16em] text-stone-500">Votre manche</p>
                <span class="inline-flex items-center gap-1 border border-stone-300 bg-white px-2 py-0.5 text-[8px] font-semibold uppercase tracking-wider" :class="versusConnected ? 'text-emerald-800' : 'text-stone-500'"><span class="h-1.5 w-1.5 rounded-full" :class="versusConnected ? 'bg-emerald-600' : 'bg-stone-400'"></span><span x-text="versusConnected ? 'Temps réel' : 'Synchronisation'">Temps réel</span></span>
            </div>
            <div class="grid divide-x divide-stone-300 border-y border-stone-300 text-center" :class="helpers.showTimer && helpers.showMistakes ? 'grid-cols-3' : (helpers.showTimer || helpers.showMistakes ? 'grid-cols-2' : 'grid-cols-1')">
                <div class="px-1.5 py-1.5 sm:px-3">
                    <span class="block text-[8px] font-semibold uppercase tracking-[0.14em] text-stone-500">Progression</span>
                    <strong class="mt-0.5 block font-serif text-lg tabular-nums text-stone-950 sm:text-xl" x-text="filledProgress() + '%'">0%</strong>
                    <div class="mx-auto mt-1 h-0.5 max-w-16 overflow-hidden bg-stone-200"><div class="h-full bg-amber-700 transition-all duration-300" :style="'width: ' + filledProgress() + '%' "></div></div>
                </div>
                <div x-show="helpers.showMistakes" class="px-1.5 py-1.5 sm:px-3">
                    <span class="block text-[8px] font-semibold uppercase tracking-[0.14em] text-stone-500">Erreurs</span>
                    <strong class="mt-0.5 block font-serif text-lg tabular-nums sm:text-xl" :class="mistakes ? 'text-red-700' : 'text-emerald-800'" x-text="mistakes">0</strong>
                </div>
                <div x-show="helpers.showTimer" class="px-1.5 py-1.5 sm:px-3">
                    <span class="block text-[8px] font-semibold uppercase tracking-[0.14em] text-stone-500">Temps</span>
                    <strong class="mt-0.5 block font-mono text-lg tabular-nums text-stone-950 sm:text-xl" x-text="formattedTime()">00:00</strong>
                </div>
            </div>
        </div>
    </section>
    <div class="space-y-4">
        <div class="relative aspect-square w-full border-2 border-stone-950 bg-[#fcf9f2] shadow-[4px_4px_0px_0px_rgba(28,25,23,0.12)]">
            @if ($isBinairo)
                <x-binairo.grid />
            @else
                <x-sudoku.grid />
            @endif
            <div x-show="completed" x-cloak class="absolute inset-0 z-10 flex flex-col items-center justify-center gap-3 bg-[#fcf9f2]/95 p-6 text-center">
                <span class="border border-emerald-800 bg-emerald-50 px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-emerald-900">Grille résolue</span>
                <h2 class="font-serif text-3xl font-bold">Bien joué !</h2>
                <p class="text-sm text-stone-700">Votre résultat est enregistré dans le classement en direct.</p>
            </div>
        </div>

    </div>

    <aside class="flex flex-col gap-4">
        <section class="order-2 border border-stone-400 bg-[#fcf9f2] p-4">
            <p class="mb-3 text-[11px] font-semibold uppercase tracking-[0.17em] text-stone-500">Commandes de la grille</p>
            @if ($isBinairo)
                <p class="mb-2 flex items-center justify-between gap-2 text-[10px] text-stone-600">
                    <span x-text="helpers.showLineBalances && selectedRowStats() ? 'Ligne : ' + selectedRowStats().zeros + ' zéro(s), ' + selectedRowStats().ones + ' un(s) · Colonne : ' + selectedColStats().zeros + ' zéro(s), ' + selectedColStats().ones + ' un(s)' : 'Choisissez 0 ou 1 pour la case sélectionnée'">Choisissez 0 ou 1 pour la case sélectionnée</span>
                    <span x-show="lockedDigit !== null" class="shrink-0 font-semibold text-blue-800" x-text="'Valeur verrouillée : ' + lockedDigit"></span>
                </p>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" @click="inputDigit(0)" :disabled="completed" class="border border-stone-400 bg-white py-3 font-serif text-xl font-bold text-stone-950 hover:border-stone-900 hover:bg-amber-50 disabled:opacity-50">0</button>
                    <button type="button" @click="inputDigit(1)" :disabled="completed" class="border border-stone-400 bg-white py-3 font-serif text-xl font-bold text-stone-950 hover:border-stone-900 hover:bg-amber-50 disabled:opacity-50">1</button>
                </div>
                <div class="mt-3 grid grid-cols-2 gap-2">
                    <button type="button" @click="eraseCell()" :disabled="completed" class="border border-stone-400 bg-white px-3 py-2 text-xs font-semibold text-stone-700 hover:border-stone-900 disabled:opacity-50">Effacer</button>
                    <button type="button" @click="undo()" :disabled="completed || history.length === 0" class="border border-stone-400 bg-white px-3 py-2 text-xs font-semibold text-stone-700 hover:border-stone-900 disabled:opacity-50">Annuler</button>
                    <button type="button" @click="redo()" :disabled="completed || redoStack.length === 0" class="border border-stone-400 bg-white px-3 py-2 text-xs font-semibold text-stone-700 hover:border-stone-900 disabled:opacity-50">Rétablir</button>
                    @if ($room['allow_hints'])
                        <button type="button" @click="askHint()" :disabled="!canRequestHint()" class="border border-amber-800 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-950 hover:bg-amber-100 disabled:opacity-50">Indice <span x-text="'(' + hintsUsed + '/2)'"></span></button>
                    @endif
                </div>
            @else
            <p class="mb-2 flex items-center justify-between gap-2 text-[10px] text-stone-600">
                <span x-text="noteMode ? 'Mode crayon : annotez la case sélectionnée' : 'Choisissez un chiffre pour la case sélectionnée'">Choisissez un chiffre pour la case sélectionnée</span>
                <span x-show="lockedDigit !== null" class="shrink-0 font-semibold text-blue-800" x-text="'Chiffre verrouillé : ' + lockedDigit"></span>
            </p>
            <div class="grid grid-cols-3 gap-1.5 sm:gap-2">
                <template x-for="digit in 9" :key="digit">
                    <button
                        type="button"
                        @click="inputDigit(digit)"
                        @contextmenu.prevent="toggleLockDigit(digit)"
                        :disabled="completed"
                        :class="{
                            'border-blue-900 bg-blue-50 text-blue-900 ring-1 ring-blue-900': lockedDigit === digit,
                            'border-stone-300 bg-[#f1ece0] text-stone-400': remainingCount(digit) <= 0 && lockedDigit !== digit,
                            'border-stone-400 bg-white text-stone-950 hover:border-stone-900 hover:bg-amber-50': remainingCount(digit) > 0 && lockedDigit !== digit,
                        }"
                        class="flex w-full flex-col items-center justify-center border py-2 transition disabled:opacity-50"
                    >
                        <span class="font-serif text-lg font-bold tabular-nums" x-text="digit"></span>
                        <span x-show="helpers.showRemainingCounts" class="text-[9px] tabular-nums text-stone-500" x-text="Math.max(0, remainingCount(digit)) + ' rest.'"></span>
                    </button>
                </template>
            </div>
            <div class="mt-3 grid grid-cols-2 gap-2">
                <button type="button" @click="eraseCell()" :disabled="completed" class="border border-stone-400 bg-white px-3 py-2 text-xs font-semibold text-stone-700 hover:border-stone-900 disabled:opacity-50">Effacer</button>
                <button type="button" @click="undo()" :disabled="completed || history.length === 0" class="border border-stone-400 bg-white px-3 py-2 text-xs font-semibold text-stone-700 hover:border-stone-900 disabled:opacity-50">Annuler</button>
                <button type="button" @click="redo()" :disabled="completed || redoStack.length === 0" class="border border-stone-400 bg-white px-3 py-2 text-xs font-semibold text-stone-700 hover:border-stone-900 disabled:opacity-50">Rétablir</button>
                <button type="button" @click="noteMode = !noteMode" :disabled="completed" :class="noteMode ? 'border-stone-900 bg-stone-900 text-white' : 'border-stone-400 bg-white text-stone-700'" class="border px-3 py-2 text-xs font-semibold disabled:opacity-50">Crayon : <span x-text="noteMode ? 'actif' : 'inactif'"></span></button>
                @if ($room['allow_hints'])
                    <button type="button" @click="askHint()" :disabled="!canRequestHint()" class="col-span-2 border border-amber-800 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-950 hover:bg-amber-100 disabled:opacity-50">Indice <span x-text="'(' + hintsUsed + '/2)'"></span></button>
                @endif
                @if ($room['allow_hints'])
                    <div x-show="versusStatus === 'playing' && !canRequestHint() && !hasReachedMaxHints()" x-cloak class="col-span-2 space-y-1.5 border border-stone-200 bg-white px-3 py-2">
                        <div class="flex items-center justify-between gap-2 text-[10px] text-stone-600">
                            <span x-show="hintsUsed === 0">Premier indice disponible dans</span>
                            <span x-show="hintsUsed > 0">Prochain indice dans</span>
                            <strong class="font-mono text-stone-800" x-text="secondsUntilNextHint() + ' s'"></strong>
                        </div>
                        <div x-show="hintsUsed > 0" class="text-right text-[10px] text-stone-500" x-text="'ou ' + placementsUntilNextHint() + ' placements corrects'"></div>
                        <div class="h-1 w-full overflow-hidden bg-stone-200"><div class="h-full bg-amber-700 transition-all" :style="'width: ' + hintRechargeProgress() + '%' "></div></div>
                    </div>
                @endif
            </div>
            @endif
            @if ($room['allow_hints'] && $isBinairo)
                <div x-show="versusStatus === 'playing' && !canRequestHint() && !hasReachedMaxHints()" x-cloak class="mt-3 space-y-1.5 border border-stone-200 bg-white px-3 py-2">
                    <div class="flex items-center justify-between gap-2 text-[10px] text-stone-600">
                        <span x-show="hintsUsed === 0">Premier indice disponible dans</span>
                        <span x-show="hintsUsed > 0">Prochain indice dans</span>
                        <strong class="font-mono text-stone-800" x-text="secondsUntilNextHint() + ' s'"></strong>
                    </div>
                    <div x-show="hintsUsed > 0" class="text-right text-[10px] text-stone-500" x-text="'ou ' + placementsUntilNextHint() + ' placements corrects'"></div>
                    <div class="h-1 w-full overflow-hidden bg-stone-200"><div class="h-full bg-amber-700 transition-all" :style="'width: ' + hintRechargeProgress() + '%' "></div></div>
                </div>
            @endif
            <div x-show="hint" x-cloak class="mt-3 border-l-4 border-amber-700 bg-amber-50 p-3 text-sm text-amber-950"><strong x-text="hint?.techniqueLabel"></strong><p class="mt-1" x-text="hint?.explanation"></p></div>
        </section>
        <section data-versus-leaderboard class="order-1 border border-stone-400 bg-[#fcf9f2] p-4 sm:p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.17em] text-stone-500">Classement en direct</p>
                    <div class="mt-1 flex items-center gap-2">
                        <h2 class="font-serif text-xl font-bold text-stone-950">La course à la grille</h2>
                        <span class="group relative inline-flex">
                            <button type="button" aria-label="Comment le rang est calculé" class="flex h-5 w-5 items-center justify-center rounded-full border border-stone-400 bg-white text-[11px] font-bold text-stone-600 hover:border-stone-900 hover:text-stone-950 focus:outline-none focus:ring-2 focus:ring-amber-700">i</button>
                            <span role="tooltip" class="absolute left-0 top-full z-30 mt-2 hidden w-64 max-w-[calc(100vw-3rem)] border border-stone-700 bg-stone-950 p-3 text-xs font-normal leading-relaxed normal-case tracking-normal text-white shadow-lg group-hover:block group-focus-within:block">Les grilles résolues passent en premier, selon l’heure de fin. Sinon, le classement privilégie la progression, puis le moins d’erreurs et le temps de jeu.</span>
                        </span>
                    </div>
                    <p class="mt-1 text-[11px] text-stone-600" x-text="versusPlayers.length > 2 ? 'Suivez la progression du groupe en direct.' : 'Comparez votre progression en direct.'">Comparez votre progression en direct.</p>
                </div>
                <span class="border border-stone-400 bg-white px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-stone-600" x-text="versusPlayers.length + ' joueurs'"></span>
            </div>
            <ol class="mt-4 space-y-3">
                <template x-for="(item, position) in versusPlayers" :key="item.id">
                    <li data-versus-player class="border p-3" :class="item.id === versus.playerId ? 'border-amber-800 bg-amber-50/60 ring-1 ring-amber-800' : 'border-stone-300 bg-white'">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex min-w-0 items-center gap-2">
                                <span class="flex h-7 min-w-7 shrink-0 items-center justify-center border px-1 font-mono text-[10px] font-bold" :class="position === 0 ? 'border-amber-700 bg-amber-100 text-amber-950' : (position === 1 ? 'border-stone-400 bg-stone-100 text-stone-800' : (position === 2 ? 'border-orange-800 bg-orange-50 text-orange-950' : 'border-stone-300 bg-white text-stone-600'))" x-text="'#' + (position + 1)">#1</span>
                                <span class="truncate text-sm font-bold text-stone-900" x-text="item.nickname"></span>
                                <span x-show="item.id === versus.playerId" data-player-self class="shrink-0 border border-amber-700 bg-white px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wider text-amber-950">Vous</span>
                                <span x-show="!item.connected && item.id !== versus.playerId && versusStatus !== 'finished'" x-cloak title="Aucun signal récent : le joueur peut revenir à tout moment" class="border border-stone-300 bg-stone-100 px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wider text-stone-500">hors ligne</span>
                            </div>
                            <span x-show="helpers.showTimer" class="shrink-0 font-mono text-xs font-semibold text-stone-800" x-text="formattedTime(versusElapsedFor(item))"></span>
                        </div>
                        <div class="mt-2 flex items-center justify-between text-[10px] font-semibold uppercase tracking-wider text-stone-500">
                            <span x-text="item.progress + '% complété'"></span>
                            <span class="flex items-center gap-2">
                                <span x-show="helpers.showMistakes" :class="item.errors ? 'text-red-700' : 'text-stone-500'" x-text="item.errors + ' erreur' + (item.errors > 1 ? 's' : '')"></span>
                                <span x-show="item.completed" class="text-emerald-800">Terminé ✓</span>
                                <span x-show="!item.completed && versusStatus === 'playing'" class="text-amber-800">En cours</span>
                            </span>
                        </div>
                        <div class="mt-1.5 h-1.5 overflow-hidden bg-stone-200"><div class="h-full bg-amber-700 transition-all duration-300" :style="'width: ' + item.progress + '%' "></div></div>
                        <div class="mt-1 text-right text-[10px] text-stone-500" x-show="versus.allowHints" x-text="item.hintsUsed + '/2 indices utilisés'"></div>
                    </li>
                </template>
            </ol>
            <div x-show="versusStatus === 'finished'" x-cloak class="mt-4 space-y-3 border-t border-stone-300 pt-3">
                <p class="font-serif text-sm font-bold text-emerald-900">Toutes les grilles sont terminées. Belle manche !</p>
                <div class="flex flex-wrap gap-2">
                    <button type="button" x-show="!versusRematchAvailable" @click="requestRematch()" :disabled="versusBusy" class="border border-stone-900 bg-stone-900 px-3 py-2 text-[11px] font-bold uppercase tracking-wider text-[#faf6ed] transition hover:bg-stone-800 disabled:opacity-60">Lancer une revanche</button>
                    <button type="button" x-show="versusRematchAvailable" x-cloak @click="joinRematch()" :disabled="versusBusy" class="border border-emerald-900 bg-emerald-900 px-3 py-2 text-[11px] font-bold uppercase tracking-wider text-white transition hover:bg-emerald-800 disabled:opacity-60">Rejoindre la revanche →</button>
                    <button type="button" x-show="completed" @click="shareVersusResult()" class="border border-stone-800 bg-amber-50 px-3 py-2 text-[11px] font-bold uppercase tracking-wider text-stone-900 transition hover:bg-amber-100">Partager mon résultat</button>
                </div>
                <p x-show="versusRematchAvailable" x-cloak class="text-xs text-stone-600">Une revanche est prête : nouvelle grille, mêmes réglages. Le premier arrivé en devient l’hôte.</p>
                <p x-show="shareFeedback" x-cloak x-text="shareFeedback" role="status" class="text-xs font-semibold text-emerald-900"></p>
            </div>
        </section>
        <div class="order-3">
            @if ($isBinairo)
                <section class="border border-stone-400 bg-[#fcf9f2] p-4">
                    <p class="font-serif text-base font-bold text-stone-950">Règles Binario</p>
                    <p class="mt-2 text-xs leading-relaxed text-stone-600">Chaque ligne et colonne contient autant de 0 que de 1, sans trois valeurs identiques à la suite et sans ligne identique. Les aides communes ont été choisies à la création de la room.</p>
                </section>
            @else
                <x-sudoku.grid-options />
            @endif
        </div>
    </aside>
</section>
