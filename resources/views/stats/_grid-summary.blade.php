<section x-data="gameSessions()" x-show="summary().games > 0 || statusCount('parked') > 0 || statusCount('abandoned') > 0" x-cloak aria-labelledby="grid-summary-heading" class="overflow-hidden border-y-2 border-stone-950 bg-[#fbf8f0]">
    <header class="flex flex-col gap-4 border-b border-stone-300 px-5 py-4 sm:px-7 md:flex-row md:items-center md:justify-between">
        <div class="border-l-2 border-amber-800 pl-3">
            <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-amber-900">Carnet de scores</p>
            <h2 id="grid-summary-heading" class="mt-1 font-serif text-2xl font-bold tracking-tight text-stone-950">Bilan des grilles</h2>
        </div>

        <div x-show="statusCount('parked') > 0 || statusCount('abandoned') > 0" class="flex flex-wrap gap-x-6 gap-y-2 border-t border-stone-300 pt-3 sm:gap-x-8 md:border-l md:border-t-0 md:pl-6 md:pt-0">
            <div x-show="statusCount('parked') > 0" class="flex items-baseline gap-2">
                <strong class="font-serif text-xl tabular-nums text-amber-900" x-text="statusCount('parked')">0</strong>
                <span class="text-[10px] font-semibold uppercase tracking-[0.14em] text-stone-600">En attente</span>
            </div>
            <div x-show="statusCount('abandoned') > 0" class="flex items-baseline gap-2">
                <strong class="font-serif text-xl tabular-nums text-stone-700" x-text="statusCount('abandoned')">0</strong>
                <span class="text-[10px] font-semibold uppercase tracking-[0.14em] text-stone-600">Abandonnées</span>
            </div>
        </div>
    </header>

    <div x-show="summary().games > 0" class="grid md:grid-cols-[minmax(190px,0.8fr)_minmax(0,2fr)]">
        <div class="flex items-center gap-4 border-b border-stone-300 bg-[#f1ecdf] px-5 py-5 sm:px-7 md:border-b-0 md:border-r">
            <strong class="font-serif text-6xl font-bold leading-none tabular-nums tracking-[-0.05em] text-stone-950" x-text="summary().games">0</strong>
            <div>
                <p class="font-serif text-lg font-bold leading-tight text-stone-950">Grilles terminées</p>
            <p class="mt-1 text-[11px] font-semibold uppercase tracking-[0.12em] text-stone-600">Progression totale</p>
            </div>
        </div>

        <dl class="grid grid-cols-2 divide-x divide-y divide-stone-300 sm:grid-cols-3 sm:divide-y-0">
            <div class="px-4 py-4 sm:px-5 sm:py-5">
                <dt class="text-[11px] font-semibold uppercase tracking-[0.12em] text-stone-600">Erreurs saisies</dt>
                <dd class="mt-2 font-serif text-2xl font-bold tabular-nums text-red-800" x-text="summary().errors">0</dd>
                <p class="mt-0.5 text-[11px] text-stone-600">même corrigées</p>
            </div>
            <div class="px-4 py-4 sm:px-5 sm:py-5">
                <dt class="text-[11px] font-semibold uppercase tracking-[0.12em] text-stone-600">Indices utilisés</dt>
                <dd class="mt-2 font-serif text-2xl font-bold tabular-nums text-amber-900" x-text="summary().hints">0</dd>
                <p class="mt-0.5 text-[11px] text-stone-600">toutes parties confondues</p>
            </div>
            <div class="col-span-2 border-t border-stone-300 px-4 py-4 sm:col-span-1 sm:border-l sm:border-t-0 sm:px-5 sm:py-5">
                <dt class="text-[11px] font-semibold uppercase tracking-[0.12em] text-stone-600">Temps moyen</dt>
                <dd class="mt-2 font-mono text-lg font-bold tabular-nums text-stone-950" x-text="formatTime(summary().averageTime)">0 min 00 s</dd>
                <p class="mt-1 text-[11px] text-stone-600" x-text="'Cumulé : ' + formatTime(summary().elapsed)"></p>
            </div>
        </dl>
    </div>

    <p x-show="summary().games === 0" class="border-t border-stone-300 px-5 py-4 text-sm text-stone-600 sm:px-7">Aucune grille terminée pour le moment.</p>
</section>
