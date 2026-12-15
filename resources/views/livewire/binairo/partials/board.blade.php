<div class="space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2 border border-stone-400 bg-[#fcf9f2] px-4 py-2.5 text-sm">
        <div class="flex items-center gap-4">
            <div class="flex items-baseline gap-1.5">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Avancement</span>
                <span class="font-serif text-base font-bold tabular-nums text-stone-950" x-text="filledProgress() + '%'"></span>
            </div>

            <div x-show="helpers.showMistakes" class="flex items-baseline gap-1.5">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Erreurs</span>
                <span class="font-serif text-base font-bold tabular-nums" :class="mistakes > 0 ? 'text-red-700' : 'text-emerald-800'" x-text="mistakes"></span>
            </div>

            <div x-show="helpers.showLineBalances && selectedRowStats() !== null" class="hidden items-center gap-2 text-xs text-stone-600 sm:flex">
                <span>Ligne <strong class="text-stone-900" x-text="'0:' + selectedRowStats()?.zeros + '/' + selectedRowStats()?.half + ' · 1:' + selectedRowStats()?.ones + '/' + selectedRowStats()?.half"></strong></span>
                <span class="text-stone-300">|</span>
                <span>Col <strong class="text-stone-900" x-text="'0:' + selectedColStats()?.zeros + '/' + selectedColStats()?.half + ' · 1:' + selectedColStats()?.ones + '/' + selectedColStats()?.half"></strong></span>
            </div>
        </div>

        <div class="flex items-center gap-2.5">
            <span
                x-show="helpers.showTimer"
                class="font-mono text-sm font-semibold tabular-nums text-stone-900"
                x-text="formattedTime()"
            ></span>
            <button
                type="button"
                @click="togglePause()"
                class="border border-stone-400 bg-white px-2.5 py-1 text-xs font-semibold uppercase tracking-wider text-stone-800 transition hover:border-stone-900 hover:bg-stone-100"
                x-text="paused ? 'Reprendre' : 'Pause'"
            ></button>
        </div>
    </div>

    {{-- Plateau N×N imprimé --}}
    <div class="relative aspect-square w-full border-2 border-stone-950 bg-[#fcf9f2] shadow-[4px_4px_0px_0px_rgba(28,25,23,0.12)]">
        <x-binairo.grid />

        {{-- Pause --}}
        <div
            x-show="paused"
            x-cloak
            class="absolute inset-0 z-10 flex flex-col items-center justify-center gap-4 bg-[#f4efe4]/95 p-6 text-center backdrop-blur-[2px]"
        >
            <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-stone-500">Pause café</p>
            <p class="font-serif text-2xl font-bold text-stone-950">Grille masquée</p>
            <p class="text-sm text-stone-600" x-text="'Chronomètre : ' + formattedTime()"></p>
            <button
                type="button"
                @click="togglePause()"
                class="border border-stone-900 bg-stone-900 px-5 py-2.5 text-xs font-semibold uppercase tracking-wider text-[#faf6ed] transition hover:bg-stone-800"
            >
                Reprendre la grille
            </button>
        </div>

        {{-- Victoire --}}
        <div
            x-show="completed"
            x-cloak
            class="absolute inset-0 z-20 flex flex-col items-center justify-center gap-3 overflow-y-auto bg-[#fcf9f2]/95 p-3 text-center sm:p-5"
        >
            @if ($challenge)
                <x-challenge-result :challenge="$challenge" game-label="Binario {{ $sizeLabel }}" />
            @else
                <section class="w-full max-w-sm">
                    <span class="border border-emerald-800 bg-emerald-50 px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.18em] text-emerald-900">Grille complétée</span>
                    <h2 class="mt-2 font-serif text-2xl font-bold text-stone-950">Bravo !</h2>
                    <div class="mt-3 grid grid-cols-2 gap-3 border-y border-stone-300 py-3 text-sm text-stone-700 sm:grid-cols-4">
                        <div><div class="text-[10px] uppercase tracking-wider text-stone-500">Format</div><div class="font-serif font-bold text-stone-950" x-text="sizeLabel + ' · ' + difficultyLabel"></div></div>
                        <div><div class="text-[10px] uppercase tracking-wider text-stone-500">Erreurs</div><div class="font-serif font-bold text-stone-950" x-text="mistakes"></div></div>
                        <div><div class="text-[10px] uppercase tracking-wider text-stone-500">Temps</div><div class="font-mono font-bold text-stone-950" x-text="formattedTime()"></div></div>
                        <div><div class="text-[10px] uppercase tracking-wider text-stone-500">Indices</div><div class="font-serif font-bold text-stone-950" x-text="hintsUsed + '/' + maxHints"></div></div>
                    </div>
                </section>
            @endif
            <div class="flex w-full max-w-sm flex-col items-center gap-2">
                <button type="button" @click="shareResult()" x-text="shareActionLabel()" class="w-full border border-stone-800 bg-amber-50 px-5 py-2.5 text-xs font-semibold uppercase tracking-wider text-stone-900 transition hover:bg-amber-100">Partager le défi</button>
                <p x-show="shareFeedback" x-cloak x-text="shareFeedback" role="status" class="text-xs font-semibold text-emerald-900"></p>
            </div>
            @if ($dailyMode)
                <p class="mt-1 border-t border-stone-300 pt-3 text-xs text-stone-600">Défi du jour terminé. La prochaine grille arrive demain à minuit.</p>
            @else
                <button
                    type="button"
                    @click="$wire.startNewGame(size, difficulty === 'custom' ? 'easy' : difficulty)"
                    class="mt-1 border border-stone-900 bg-stone-900 px-5 py-2.5 text-xs font-semibold uppercase tracking-wider text-[#faf6ed] transition hover:bg-stone-800"
                >
                    Nouvelle grille
                </button>
            @endif
        </div>
    </div>
</div>
