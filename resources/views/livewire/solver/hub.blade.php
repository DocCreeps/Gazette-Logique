<div class="space-y-6">
    {{-- En-tête unique pour tous les solveurs --}}
    <div class="flex flex-col gap-4 border-b-2 border-stone-900 bg-[#fcf9f2] p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-stone-500">
                Atelier de logique
            </p>
            <h1 class="font-serif text-2xl font-bold text-stone-950 sm:text-3xl">
                Résoudre une grille
            </h1>
            <p class="mt-1 text-xs text-stone-600">
                Saisissez une grille ou partez d’un exemple. Le solveur vous guide pas à pas.
            </p>
        </div>

        {{-- Sélecteur du jeu à résoudre --}}
        <div class="flex flex-wrap items-center gap-1.5">
            <button
                type="button"
                wire:click="selectGame('sudoku')"
                @class([
                    'border px-3.5 py-2 text-xs font-semibold uppercase tracking-wider transition',
                    'border-stone-900 bg-stone-900 text-[#faf6ed]' => $game === 'sudoku',
                    'border-stone-400 bg-white text-stone-800 hover:border-stone-900' => $game !== 'sudoku',
                ])
            >
                Sudoku 9×9
            </button>

            <button
                type="button"
                wire:click="selectGame('binairo')"
                @class([
                    'border px-3.5 py-2 text-xs font-semibold uppercase tracking-wider transition',
                    'border-stone-900 bg-stone-900 text-[#faf6ed]' => $game === 'binairo',
                    'border-stone-400 bg-white text-stone-800 hover:border-stone-900' => $game !== 'binairo',
                ])
            >
                Binairo 0/1
            </button>
        </div>
    </div>

    @if ($game === 'sudoku')
        <livewire:sudoku.solver />
    @elseif ($game === 'binairo')
        <livewire:binairo.solver />
    @endif
</div>
