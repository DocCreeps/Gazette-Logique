<section x-show="versusStats().games > 0" x-cloak class="border border-stone-300 bg-[#fcf9f2] p-4 sm:p-5">
    <div class="border-b border-stone-300 pb-3">
        <p class="text-[10px] font-semibold uppercase tracking-[0.17em] text-stone-600">Multijoueur</p>
        <h2 class="mt-1 font-serif text-xl font-bold text-stone-950">Statistiques Versus</h2>
        <p class="mt-1 text-xs text-stone-600">Les classements sont enregistrés pour les nouvelles parties terminées.</p>
    </div>
    <div class="mt-4 grid gap-px border border-stone-300 bg-stone-300 sm:grid-cols-2 lg:grid-cols-4">
        <article class="bg-white p-3 sm:p-4">
            <p class="text-[10px] font-semibold uppercase tracking-wider text-stone-600">Parties terminées</p>
            <strong class="mt-1 block font-serif text-2xl tabular-nums text-stone-950" x-text="versusStats().games">0</strong>
        </article>
        <article class="bg-white p-3 sm:p-4">
            <p class="text-[10px] font-semibold uppercase tracking-wider text-stone-600">Victoires</p>
            <strong class="mt-1 block font-serif text-2xl tabular-nums text-emerald-900" x-text="versusStats().wins">0</strong>
        </article>
        <article class="bg-white p-3 sm:p-4">
            <p class="text-[10px] font-semibold uppercase tracking-wider text-stone-600">Podiums</p>
            <strong class="mt-1 block font-serif text-2xl tabular-nums text-amber-900" x-text="versusStats().podiums">0</strong>
        </article>
        <article class="bg-white p-3 sm:p-4">
            <p class="text-[10px] font-semibold uppercase tracking-wider text-stone-600">Place moyenne</p>
            <strong class="mt-1 block font-serif text-2xl tabular-nums text-stone-950" x-text="versusStats().averagePlacement === null ? '—' : versusStats().averagePlacement.toLocaleString('fr-FR')">—</strong>
            <p class="mt-0.5 text-[10px] text-stone-600" x-text="versusStats().rankedGames + ' résultats classés'"></p>
        </article>
    </div>
    <div role="region" aria-label="Historique des parties Versus, tableau défilable horizontalement" tabindex="0" class="mt-4 overflow-x-auto focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-stone-900">
        <table class="w-full min-w-[520px] border-collapse text-left text-xs">
            <caption class="sr-only">Parties Versus terminées, place, nombre de joueurs, temps et erreurs.</caption>
            <thead class="text-[11px] uppercase tracking-wider text-stone-600">
                <tr class="border-b border-stone-300"><th scope="col" class="py-2 pr-3 font-semibold">Partie</th><th scope="col" class="px-2 py-2 text-right font-semibold">Place</th><th scope="col" class="px-2 py-2 text-right font-semibold">Joueurs</th><th scope="col" class="px-2 py-2 text-right font-semibold">Temps</th><th scope="col" class="py-2 pl-2 text-right font-semibold">Erreurs</th></tr>
            </thead>
            <tbody>
                <template x-for="record in versusRecords()" :key="record.id">
                    <tr class="border-b border-stone-200 last:border-0">
                        <th scope="row" class="py-3 pr-3"><span class="block font-semibold text-stone-900" x-text="modeLabel(record.mode) + ' · ' + difficultyLabel(record.difficulty)"></span><span class="mt-0.5 block text-[10px] font-normal text-stone-600" x-text="formatDate(record.completedAt)"></span></th>
                        <td class="px-2 py-3 text-right font-semibold tabular-nums text-amber-900" x-text="placementLabel(record.versusPlacement)">—</td>
                        <td class="px-2 py-3 text-right tabular-nums" x-text="record.versusParticipants ? record.versusParticipants : '—'">—</td>
                        <td class="px-2 py-3 text-right font-mono tabular-nums" x-text="formatTime(record.elapsedSeconds)">0 min 00 s</td>
                        <td class="py-3 pl-2 text-right tabular-nums text-red-800" x-text="record.errors">0</td>
                    </tr>
                </template>
                <tr x-show="versusRecords().length === 0"><td colspan="5" class="py-5 text-center text-stone-600">Aucune partie Versus terminée sur cet appareil.</td></tr>
            </tbody>
        </table>
    </div>
    <p class="mt-3 text-right text-[11px] text-stone-600">Temps moyen Versus : <span class="font-mono font-semibold text-stone-700" x-text="formatTime(versusStats().averageTime)">0 min 00 s</span> · Indices : <span class="font-semibold text-stone-700" x-text="versusStats().hints">0</span></p>
</section>
