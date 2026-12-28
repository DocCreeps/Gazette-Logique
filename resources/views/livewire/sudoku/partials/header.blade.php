<div class="gz-extra gz-game-header flex flex-col gap-4 border-b-2 border-stone-900 bg-[#fcf9f2] p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
    <div>
        @if ($dailyMode)
            <p class="mb-1 text-[10px] font-semibold uppercase tracking-[0.18em] text-amber-800">Défi du jour · {{ $dailyDate }} · même grille pour tous</p>
        @endif
        <div class="flex flex-wrap items-center gap-2.5">
            <h1 class="font-serif text-2xl font-bold text-stone-950 sm:text-3xl">{{ $dailyMode ? 'Sudoku du jour' : 'Sudoku' }}</h1>
            <span
                class="border border-stone-800 bg-stone-900 px-2.5 py-0.5 text-[11px] font-semibold uppercase tracking-wider text-[#faf6ed]"
                x-text="difficultyLabel"
            ></span>
            <span class="text-xs font-medium text-stone-600" x-text="cluesCount + ' chiffres donnés'"></span>
        </div>
        <p class="mt-1 text-xs text-stone-600">
            Clavier : flèches pour naviguer · 1–9 pour écrire · <kbd class="border border-stone-300 bg-white px-1 font-mono text-[10px]">N</kbd> pour annoter au crayon · <kbd class="border border-stone-300 bg-white px-1 font-mono text-[10px]">Ctrl+Z</kbd> annuler.
        </p>
    </div>

    @if ($dailyMode)
        <span class="shrink-0 border-y border-stone-300 py-2 text-xs font-semibold uppercase tracking-wider text-stone-600">Prochaine grille à minuit</span>
    @else
        <div class="flex flex-wrap items-center gap-1.5">
            @foreach ($this->difficulties() as $level)
                <button
                    type="button"
                    wire:click="startNewGame('{{ $level['value'] }}')"
                    wire:loading.attr="disabled"
                    title="{{ $level['description'] }}"
                    :class="difficulty === '{{ $level['value'] }}'
                        ? 'border-stone-900 bg-stone-900 text-[#faf6ed]'
                        : 'border-stone-400 bg-white text-stone-800 hover:border-stone-900 hover:bg-stone-100'"
                    class="border px-3 py-1.5 text-xs font-semibold uppercase tracking-wider transition"
                >
                    {{ $level['label'] }}
                </button>
            @endforeach
        </div>
    @endif
</div>
