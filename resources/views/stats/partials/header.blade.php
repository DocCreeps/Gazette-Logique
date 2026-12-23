<section class="border-y-2 border-stone-950 bg-[#fbf8f0] px-5 py-6 sm:px-8 sm:py-8">
    <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-amber-800">Carnet de scores · bilan personnel</p>
            <h1 class="mt-2 font-serif text-3xl font-bold tracking-tight text-stone-950 sm:text-4xl">Statistiques</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-stone-700">Comparez vos résultats par jeu et difficulté, retrouvez vos meilleurs temps et suivez vos résultats en Versus et en défi.</p>
        </div>
        <label class="block min-w-48 space-y-1.5 text-xs font-semibold uppercase tracking-wider text-stone-600">
            <span>Filtrer les détails</span>
            <select x-model="modeFilter" class="w-full border border-stone-400 bg-white px-3 py-2.5 text-sm font-medium normal-case tracking-normal text-stone-900 outline-none focus:border-stone-900 focus:ring-1 focus:ring-stone-900">
                <option value="all">Tous les modes</option>
                <option value="sudoku">Sudoku</option>
                <option value="binairo">Binairo</option>
            </select>
        </label>
    </div>
</section>
