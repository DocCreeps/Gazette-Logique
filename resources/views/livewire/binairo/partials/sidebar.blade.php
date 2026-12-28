<div class="gz-controls space-y-4">
    @if ($challenge)
        <div class="gz-extra">
        <x-challenge-scoreboard :challenge="$challenge" game-label="Binairo {{ $sizeLabel }}" />
        </div>
    @endif

    {{-- Encart indice --}}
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

    {{-- Outils --}}
    <div class="gz-play gz-tools grid grid-cols-3 gap-2">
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
    </div>

    {{-- Pavé 0 / 1 --}}
    <div class="gz-pad border border-stone-400 bg-[#fcf9f2] p-4 space-y-3">
        <div class="gz-hide-mobile flex items-center justify-between text-xs text-stone-600">
            <span>Encre bleue : choisissez 0 ou 1<span class="gz-mouse-only"> (clic droit pour verrouiller)</span></span>
            <span x-show="lockedDigit !== null" class="font-bold text-blue-800" x-text="'Verrouillé : ' + lockedDigit"></span>
        </div>

        <div class="gz-play grid grid-cols-2 gap-3">
            <template x-for="digit in [0, 1]" :key="digit">
                <button
                    type="button"
                    @click="inputDigit(digit)"
                    @contextmenu.prevent="toggleLockDigit(digit)"
                    :disabled="paused || completed"
                    :class="lockedDigit === digit
                        ? 'border-blue-900 bg-blue-50 text-blue-900 ring-1 ring-blue-900'
                        : 'border-stone-400 bg-white text-stone-950 hover:border-stone-900 hover:bg-stone-50'"
                    class="border py-3.5 font-serif text-2xl font-bold tabular-nums transition disabled:opacity-40"
                    x-text="digit"
                ></button>
            </template>
        </div>

        <div class="gz-extra flex items-center justify-between gap-2 border-t border-stone-300 pt-3">
            <button
                type="button"
                @click="resetBoard()"
                class="border border-stone-400 bg-white px-3 py-1.5 text-xs font-semibold text-red-800 transition hover:border-red-800 hover:bg-red-50"
            >
                Recommencer la grille
            </button>
            <span class="gz-mouse-only text-[11px] text-stone-500">Clic droit sur 0 ou 1 = saisie en série</span>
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
    </div>

    {{-- Panneau Aides & Options de confort --}}
    <div class="gz-extra border border-stone-400 bg-[#fcf9f2] p-4">
        <button
            type="button"
            @click="showHelpersDrawer = !showHelpersDrawer"
            class="flex w-full items-center justify-between text-left"
        >
            <span class="font-serif text-base font-bold text-stone-950">⚙️ Aides &amp; Options de confort</span>
            <span class="text-xs font-semibold uppercase tracking-wider text-stone-600" x-text="showHelpersDrawer ? 'Masquer ▲' : 'Configurer ▼'"></span>
        </button>

        <div x-show="showHelpersDrawer" x-transition x-cloak class="mt-4 space-y-2 border-t border-stone-300 pt-3 text-xs sm:text-sm">
            <label class="flex cursor-pointer items-center justify-between border border-stone-300 bg-white px-3 py-2">
                <span class="text-stone-800">Surbrillance ligne / colonne</span>
                <input type="checkbox" :checked="helpers.highlightLine" @change="toggleHelper('highlightLine')" class="h-4 w-4 accent-stone-900">
            </label>

            <label class="flex cursor-pointer items-center justify-between border border-stone-300 bg-white px-3 py-2">
                <span class="text-stone-800">Compteur 0 / 1 de la ligne et colonne</span>
                <input type="checkbox" :checked="helpers.showLineBalances" @change="toggleHelper('showLineBalances')" class="h-4 w-4 accent-stone-900">
            </label>

            <label class="flex cursor-pointer items-center justify-between border border-stone-300 bg-white px-3 py-2">
                <span class="text-stone-800">Signaler les erreurs (triplets, quota, doublons)</span>
                <input type="checkbox" :checked="helpers.showConflicts" @change="toggleHelper('showConflicts')" class="h-4 w-4 accent-stone-900">
            </label>

            <label x-show="hasSolution()" class="flex cursor-pointer items-center justify-between border border-stone-300 bg-white px-3 py-2">
                <span class="text-stone-800">Vérifier les erreurs contre la solution</span>
                <input type="checkbox" :checked="helpers.checkAgainstSolution" @change="toggleHelper('checkAgainstSolution')" class="h-4 w-4 accent-stone-900">
            </label>

            <label class="flex cursor-pointer items-center justify-between border border-stone-300 bg-white px-3 py-2">
                <span class="text-stone-800">Afficher le compteur d’erreurs</span>
                <input type="checkbox" :checked="helpers.showMistakes" @change="toggleHelper('showMistakes')" class="h-4 w-4 accent-stone-900">
            </label>

            <label class="flex cursor-pointer items-center justify-between border border-stone-300 bg-white px-3 py-2">
                <span class="text-stone-800">Afficher le chronomètre</span>
                <input type="checkbox" :checked="helpers.showTimer" @change="toggleHelper('showTimer')" class="h-4 w-4 accent-stone-900">
            </label>
        </div>
    </div>

    <section x-show="!daily && !versus && !completed" x-cloak aria-label="Gestion de la grille" class="gz-extra border border-stone-400 bg-[#fcf9f2] p-4">
        <p class="font-serif text-base font-bold text-stone-950">Gérer cette grille</p>
        <p class="mt-1 text-xs leading-5 text-stone-600">Votre progression est sauvegardée automatiquement sur cet appareil.</p>
        <div class="mt-3 grid gap-2 sm:grid-cols-2">
            <button type="button" @click="$wire.startNewGame(size, difficulty === 'custom' ? 'easy' : difficulty)" wire:loading.attr="disabled" class="border border-amber-800 bg-amber-50 px-3 py-2 text-xs font-bold uppercase tracking-wider text-amber-950 transition hover:bg-amber-100 disabled:opacity-50">
                Changer de grille
            </button>
            <button type="button" @click="parkCurrentGame()" class="border border-stone-400 bg-white px-3 py-2 text-xs font-semibold uppercase tracking-wider text-stone-800 transition hover:border-stone-900 hover:bg-stone-100">
                Mettre de côté
            </button>
        </div>
        <p class="mt-2 text-[11px] leading-4 text-stone-500">Changer de grille classe celle-ci comme abandonnée. Vous pourrez la reprendre depuis l’accueil.</p>
    </section>
</div>
