<div class="gz-controls space-y-4">
    @if ($challenge)
        <div class="gz-extra">
        <x-challenge-scoreboard :challenge="$challenge" game-label="Sudoku" />
        </div>
    @endif

    {{-- Encart d'indice affiché --}}
    <div
        x-show="hint !== null"
        x-cloak
        class="gz-play border-l-4 border-amber-700 bg-[#fcf9f2] p-4 shadow-sm ring-1 ring-stone-300"
    >
        <div class="flex items-start justify-between gap-2">
            <div>
                <span class="inline-block border border-amber-800/40 bg-amber-100 px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wider text-amber-950" x-text="hint && hint.techniqueLabel"></span>
                <p class="mt-2 font-serif text-sm leading-relaxed text-stone-800" x-text="hint && hint.explanation"></p>
            </div>
            <button
                type="button"
                @click="hint = null"
                class="px-2 py-0.5 text-xs font-semibold text-stone-500 hover:text-stone-900"
            >
                ✕
            </button>
        </div>
    </div>

    {{-- Outils d'écriture --}}
    <div class="gz-play gz-tools grid grid-cols-4 gap-2">
        <button
            type="button"
            @click="undo()"
            :disabled="history.length === 0 || paused || completed"
            class="flex flex-col items-center justify-center gap-0.5 border border-stone-400 bg-[#fcf9f2] px-2 py-2.5 text-xs font-semibold text-stone-800 transition hover:border-stone-900 hover:bg-white disabled:opacity-40"
        >
            <span class="text-base">↶</span>
            <span>Annuler</span>
        </button>

        <button
            type="button"
            @click="redo()"
            :disabled="redoStack.length === 0 || paused || completed"
            class="flex flex-col items-center justify-center gap-0.5 border border-stone-400 bg-[#fcf9f2] px-2 py-2.5 text-xs font-semibold text-stone-800 transition hover:border-stone-900 hover:bg-white disabled:opacity-40"
        >
            <span class="text-base">↷</span>
            <span>Rétablir</span>
        </button>

        <button
            type="button"
            @click="eraseCell()"
            :disabled="paused || completed"
            class="flex flex-col items-center justify-center gap-0.5 border border-stone-400 bg-[#fcf9f2] px-2 py-2.5 text-xs font-semibold text-stone-800 transition hover:border-stone-900 hover:bg-white disabled:opacity-40"
        >
            <span class="text-base">⌫</span>
            <span>Gomme</span>
        </button>

        <button
            type="button"
            @click="noteMode = !noteMode"
            :class="noteMode
                ? 'border-stone-900 bg-stone-900 text-[#faf6ed]'
                : 'border-stone-400 bg-[#fcf9f2] text-stone-800 hover:border-stone-900 hover:bg-white'"
            class="flex flex-col items-center justify-center gap-0.5 border px-2 py-2.5 text-xs font-semibold transition"
        >
            <span class="text-base">✎</span>
            <span x-text="noteMode ? 'Crayon ON' : 'Crayon OFF'"></span>
        </button>
    </div>

    {{-- Pavé numérique --}}
    <div class="gz-pad border border-stone-400 bg-[#fcf9f2] p-4 space-y-3">
        <div class="gz-hide-mobile flex items-center justify-between text-xs text-stone-600">
            <span x-text="noteMode ? 'Mode Crayon : annoter la case sélectionnée' : 'Encre bleue : cliquez un chiffre (clic droit pour verrouiller)'"></span>
            <span x-show="lockedDigit !== null" class="font-bold text-blue-800" x-text="'Verrouillé : ' + lockedDigit"></span>
        </div>

        <div class="gz-play grid grid-cols-9 gap-1.5 sm:grid-cols-3 sm:gap-2">
            <template x-for="digit in 9" :key="digit">
                <button
                    type="button"
                    @click="inputDigit(digit)"
                    @contextmenu.prevent="toggleLockDigit(digit)"
                    :disabled="paused || completed"
                    :class="{
                        'border-blue-900 bg-blue-50 text-blue-900 ring-1 ring-blue-900': lockedDigit === digit,
                        'border-stone-300 bg-[#f1ece0] text-stone-400': remainingCount(digit) <= 0 && lockedDigit !== digit,
                        'border-stone-400 bg-white text-stone-950 hover:border-stone-900 hover:bg-stone-50': remainingCount(digit) > 0 && lockedDigit !== digit,
                    }"
                    class="flex w-full flex-col items-center justify-center border py-2 transition disabled:opacity-40"
                >
                    <span class="font-serif text-lg font-bold tabular-nums" x-text="digit"></span>
                    <span
                        x-show="helpers.showRemainingCounts"
                        class="text-[10px] tabular-nums text-stone-500"
                        x-text="remainingLabel(digit)"
                    ></span>
                </button>
            </template>
        </div>

        <div class="gz-extra flex flex-wrap items-center justify-between gap-2 border-t border-stone-300 pt-3">
            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    @click="resetBoard()"
                    class="border border-stone-400 bg-white px-3 py-1.5 text-xs font-semibold text-red-800 transition hover:border-red-800 hover:bg-red-50"
                >
                    Recommencer la grille
                </button>
                <button
                    type="button"
                    @click="clearAllNotes()"
                    class="border border-stone-400 bg-white px-3 py-1.5 text-xs font-semibold text-stone-700 transition hover:border-stone-900"
                >
                    Vider les notes
                </button>
            </div>
            <span class="gz-mouse-only text-[11px] text-stone-500">Clic droit sur un chiffre = saisie en série</span>
        </div>
    </div>

    {{-- Système d'indices à quota & recharge progressive --}}
    <div class="gz-play gz-hints border border-stone-400 bg-[#fcf9f2] p-4 space-y-3">
        <div class="flex items-center justify-between">
            <div>
                <p class="gz-hide-mobile text-[11px] font-semibold uppercase tracking-[0.16em] text-stone-500">Coup de pouce</p>
                <p class="font-serif text-base font-bold text-stone-950">
                    Indices disponibles :
                    <span x-text="hintsAvailable()"></span>
                    <span class="text-xs font-normal text-stone-500" x-text="'(utilisés : ' + hintsUsed + '/' + maxHints + ')'"></span>
                </p>
            </div>

            <button
                type="button"
                @click="askHint()"
                wire:loading.attr="disabled"
                wire:target="requestHint"
                :disabled="!canRequestHint()"
                class="border border-amber-800 bg-amber-100 px-3.5 py-2 text-xs font-bold uppercase tracking-wider text-amber-950 transition hover:bg-amber-200 disabled:cursor-not-allowed disabled:border-stone-300 disabled:bg-stone-100 disabled:text-stone-400"
            >
                💡 Demander un indice
            </button>
        </div>

        <template x-if="!hasReachedMaxHints() && hintsAvailable() === 0 && unlockedHintsTotal() < maxHints">
            <div class="space-y-1.5">
                <div class="flex items-center justify-between text-[11px] text-stone-600">
                    <span x-text="(hintsUsed === 0 ? 'Premier indice' : 'Prochain indice') + ' dans :'">Premier indice dans :</span>
                    <span class="font-medium text-stone-800" x-text="secondsUntilNextHint() + ' s de jeu ou ' + placementsUntilNextHint() + ' placements valides'"></span>
                </div>
                <div class="h-1.5 w-full overflow-hidden bg-stone-200">
                    <div
                        class="h-full bg-amber-700 transition-all duration-300"
                        :style="'width: ' + hintRechargeProgress() + '%'"
                    ></div>
                </div>
            </div>
        </template>

        <template x-if="hasReachedMaxHints()">
            <p class="text-xs text-stone-500">
                Quota maximum d’indices atteint pour cette grille. À vous de jouer !
            </p>
        </template>
    </div>

    <div class="gz-extra"><x-sudoku.options /></div>

    <section x-show="!daily && !versus && !completed" x-cloak aria-label="Gestion de la grille" class="gz-extra border border-stone-400 bg-[#fcf9f2] p-4">
        <p class="font-serif text-base font-bold text-stone-950">Gérer cette grille</p>
        <p class="mt-1 text-xs leading-5 text-stone-600">Votre progression est sauvegardée automatiquement sur cet appareil.</p>
        <div class="mt-3 grid gap-2 sm:grid-cols-2">
            <button type="button" @click="$wire.startNewGame(difficulty === 'custom' ? 'easy' : difficulty)" wire:loading.attr="disabled" class="border border-amber-800 bg-amber-50 px-3 py-2 text-xs font-bold uppercase tracking-wider text-amber-950 transition hover:bg-amber-100 disabled:opacity-50">
                Changer de grille
            </button>
            <button type="button" @click="parkCurrentGame()" class="border border-stone-400 bg-white px-3 py-2 text-xs font-semibold uppercase tracking-wider text-stone-800 transition hover:border-stone-900 hover:bg-stone-100">
                Mettre de côté
            </button>
        </div>
        <p class="mt-2 text-[11px] leading-4 text-stone-500">Changer de grille classe celle-ci comme abandonnée. Vous pourrez la reprendre depuis l’accueil.</p>
    </section>
</div>
