<div class="gz-extra gz-game-header flex flex-col gap-4 border-b-2 border-stone-900 bg-[#fcf9f2] p-4 sm:p-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            @if ($dailyMode)
                <p class="mb-1 text-[10px] font-semibold uppercase tracking-[0.18em] text-amber-800">Défi du jour · {{ $dailyDate }} · même grille pour tous</p>
            @endif
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="font-serif text-2xl font-bold text-stone-950 sm:text-3xl">{{ $dailyMode ? 'Binairo du jour' : 'Binairo' }}</h1>
                <span class="border border-stone-800 bg-stone-900 px-2.5 py-0.5 text-[11px] font-semibold uppercase tracking-wider text-[#faf6ed]" x-text="sizeLabel"></span>
                <span class="border border-stone-800 px-2.5 py-0.5 text-[11px] font-semibold uppercase tracking-wider text-stone-900" x-text="difficultyLabel"></span>
                <span class="text-xs font-medium text-stone-600" x-text="cluesCount + ' cases données'"></span>
            </div>
            <p class="mt-1 text-xs text-stone-600">
                Règles : autant de 0 que de 1 par ligne/colonne, jamais 3 identiques côte à côte, et aucune ligne ou colonne identique.
            </p>
        </div>

        {{-- Tailles de grille --}}
        @if ($dailyMode)
            <span class="shrink-0 border-y border-stone-300 py-2 text-xs font-semibold uppercase tracking-wider text-stone-600">Prochaine grille à minuit</span>
        @else
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="mr-1 text-[11px] font-semibold uppercase tracking-wider text-stone-500">Format :</span>
                @foreach ($this->sizes() as $gridSize)
                    <button
                        type="button"
                        @click="$wire.startNewGame({{ $gridSize['value'] }}, difficulty === 'custom' ? 'easy' : difficulty)"
                        wire:loading.attr="disabled"
                        :class="size === {{ $gridSize['value'] }}
                            ? 'border-stone-900 bg-stone-900 text-[#faf6ed]'
                            : 'border-stone-400 bg-white text-stone-800 hover:border-stone-900 hover:bg-stone-100'"
                        class="border px-2.5 py-1 text-xs font-semibold transition"
                    >
                        {{ $gridSize['label'] }}
                    </button>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Niveaux de difficulté --}}
        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-stone-300 pt-3">
            <span class="gz-hide-mobile text-xs text-stone-600">
                @if ($dailyMode)
                    Même défi pour tous · renouvellement chaque jour à minuit.
                @else
                    Astuce : recliquez sur la case sélectionnée pour alterner vide → 0 → 1, ou utilisez les touches 0 / 1.
                @endif
            </span>

            @unless ($dailyMode)
                <div class="flex flex-wrap items-center gap-1.5">
                    @foreach ($this->difficulties() as $level)
                        <button
                            type="button"
                            @click="$wire.startNewGame(size, '{{ $level['value'] }}')"
                            wire:loading.attr="disabled"
                            title="{{ $level['description'] }}"
                            :class="difficulty === '{{ $level['value'] }}'
                                ? 'border-stone-900 bg-stone-900 text-[#faf6ed]'
                                : 'border-stone-400 bg-white text-stone-800 hover:border-stone-900 hover:bg-stone-100'"
                            class="border px-3 py-1 text-xs font-semibold uppercase tracking-wider transition"
                        >
                            {{ $level['label'] }}
                        </button>
                    @endforeach
                </div>
            @endunless
    </div>
</div>
