<div
    x-data="sudokuSolver()"
    x-on:sudoku-solver-updated.window="applySolvedResult($event.detail)"
    x-on:sudoku-solver-step.window="applyStep($event.detail)"
    x-on:sudoku-solver-sample.window="applySample($event.detail)"
    x-on:keydown.window="handleKeydown($event)"
    class="space-y-5"
>
    {{-- Sous-barre d'exemples Sudoku --}}
    <div class="flex flex-col gap-3 border border-stone-400 bg-[#fcf9f2] px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-xs text-stone-600">
            En noir vos chiffres saisis, en vert émeraude les réponses calculées. Vous pouvez aussi transférer la grille en mode Jeu.
        </p>

        <div class="flex flex-wrap items-center gap-1.5">
            <span class="mr-1 text-xs font-medium text-stone-500">Exemples :</span>
            <button type="button" wire:click="loadSample('easy')" class="border border-stone-400 bg-white px-2.5 py-1 text-xs font-semibold text-stone-800 transition hover:border-stone-900">
                Classique
            </button>
            <button type="button" wire:click="loadSample('hard')" class="border border-stone-400 bg-white px-2.5 py-1 text-xs font-semibold text-stone-800 transition hover:border-stone-900">
                Difficile
            </button>
            <button type="button" wire:click="loadSample('expert')" class="border border-stone-400 bg-white px-2.5 py-1 text-xs font-semibold text-stone-800 transition hover:border-stone-900">
                AI Escargot
            </button>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,530px)_1fr] lg:items-start">
        {{-- Grille de saisie / solution --}}
        <div class="aspect-square w-full border-2 border-stone-950 bg-[#fcf9f2] shadow-[4px_4px_0px_0px_rgba(28,25,23,0.12)]">
            <div class="grid h-full w-full grid-cols-9 grid-rows-9">
                <template x-for="index in 81" :key="index - 1">
                    <button
                        type="button"
                        @click="selectCell(index - 1)"
                        :class="{
                            'border-r-2 border-r-stone-900': ((index - 1) % 9 === 2 || (index - 1) % 9 === 5),
                            'border-r border-r-stone-300': ((index - 1) % 9 !== 2 && (index - 1) % 9 !== 5 && (index - 1) % 9 !== 8),
                            'border-b-2 border-b-stone-900': (Math.floor((index - 1) / 9) === 2 || Math.floor((index - 1) / 9) === 5),
                            'border-b border-b-stone-300': (Math.floor((index - 1) / 9) !== 2 && Math.floor((index - 1) / 9) !== 5 && Math.floor((index - 1) / 9) !== 8),
                            'bg-amber-100/90 ring-2 ring-inset ring-stone-900': selectedIndex === (index - 1),
                            'bg-red-100/85': conflicts().has(index - 1) && selectedIndex !== (index - 1),
                            'bg-amber-200/80 ring-2 ring-inset ring-amber-700': isHintTarget(index - 1),
                            'bg-amber-100/55': isHintHighlighted(index - 1) && selectedIndex !== (index - 1),
                            'bg-[#ebe4d3]': isPeer(index - 1) && !conflicts().has(index - 1) && !isHintTarget(index - 1) && !isHintHighlighted(index - 1) && selectedIndex !== (index - 1),
                        }"
                        class="relative flex items-center justify-center select-none transition-colors duration-75 focus:outline-none"
                    >
                        <template x-if="cells[index - 1] !== 0">
                            <span
                                class="text-xl sm:text-2xl tabular-nums"
                                :class="{
                                    'font-bold text-red-700': conflicts().has(index - 1),
                                    'font-serif font-bold text-stone-950': isGiven(index - 1) && !conflicts().has(index - 1),
                                    'font-sans font-semibold text-emerald-800': isSolvedCell(index - 1) && !conflicts().has(index - 1),
                                }"
                                x-text="cells[index - 1]"
                            ></span>
                        </template>
                    </button>
                </template>
            </div>
        </div>

        {{-- Panneau de contrôle du solveur --}}
        <div class="space-y-4">
            {{-- Diagnostic / explication --}}
            <div
                x-show="statusMessage !== ''"
                x-cloak
                :class="{
                    'border-emerald-800 bg-emerald-50 text-emerald-950': status === 'unique',
                    'border-amber-700 bg-amber-50 text-amber-950': status === 'multiple',
                    'border-red-700 bg-red-50 text-red-950': status === 'unsolvable',
                }"
                class="border-l-4 p-4 text-sm ring-1 ring-stone-300"
            >
                <p class="font-serif font-bold" x-text="statusMessage"></p>
            </div>

            {{-- Pavé de saisie --}}
            <div class="border border-stone-400 bg-[#fcf9f2] p-4 space-y-3">
                <div class="flex items-center justify-between text-xs text-stone-600">
                    <span>Saisie de la grille (clavier ou pavé)</span>
                    <button
                        type="button"
                        @click="eraseCell()"
                        class="border border-stone-400 bg-white px-2.5 py-1 text-xs font-semibold text-stone-800 hover:border-stone-900"
                    >
                        ⌫ Effacer la case
                    </button>
                </div>

                <div class="grid grid-cols-9 gap-1.5 sm:grid-cols-3 sm:gap-2">
                    <template x-for="digit in 9" :key="digit">
                        <button
                            type="button"
                            @click="inputDigit(digit)"
                            class="border border-stone-400 bg-white py-2.5 font-serif text-lg font-bold tabular-nums text-stone-950 transition hover:border-stone-900 hover:bg-stone-50"
                            x-text="digit"
                        ></button>
                    </template>
                </div>
            </div>

            {{-- Actions de résolution --}}
            <div class="border border-stone-400 bg-[#fcf9f2] p-4 space-y-3">
                <div class="grid gap-2 sm:grid-cols-2">
                    <button
                        type="button"
                        @click="solveAll()"
                        wire:loading.attr="disabled"
                        :disabled="conflicts().size > 0"
                        class="border border-stone-900 bg-stone-900 px-4 py-3 text-xs font-bold uppercase tracking-wider text-[#faf6ed] transition hover:bg-stone-800 disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        ⚡ Tout résoudre
                    </button>

                    <button
                        type="button"
                        @click="solveStep()"
                        wire:loading.attr="disabled"
                        :disabled="conflicts().size > 0"
                        class="border border-amber-800 bg-amber-100 px-4 py-3 text-xs font-bold uppercase tracking-wider text-amber-950 transition hover:bg-amber-200 disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        👣 Étape suivante
                    </button>
                </div>

                <div class="grid grid-cols-3 gap-2">
                    <button
                        type="button"
                        @click="clearSolved()"
                        class="border border-stone-400 bg-white px-3 py-2 text-xs font-semibold text-stone-800 transition hover:border-stone-900"
                    >
                        Effacer réponses
                    </button>

                    <button
                        type="button"
                        @click="clearAll()"
                        class="border border-stone-400 bg-white px-3 py-2 text-xs font-semibold text-red-800 transition hover:border-red-800 hover:bg-red-50"
                    >
                        Tout vider
                    </button>

                    <button
                        type="button"
                        @click="playInGame()"
                        :disabled="conflicts().size > 0"
                        class="border border-blue-900 bg-blue-50 px-3 py-2 text-xs font-bold text-blue-900 transition hover:bg-blue-100 disabled:opacity-40"
                    >
                        ▶ Jouer cette grille
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
