<section x-show="challengeStats().games > 0" x-cloak class="border border-stone-300 bg-[#fcf9f2] p-4 sm:p-5">
    <div class="border-b border-stone-300 pb-3">
        <p class="text-[10px] font-semibold uppercase tracking-[0.17em] text-stone-600">Défis partagés</p>
        <h2 class="mt-1 font-serif text-xl font-bold text-stone-950">Résultats des défis</h2>
        <p class="mt-1 text-xs text-stone-600">Le temps est comparé en premier, puis les erreurs et les indices en cas d’égalité.</p>
    </div>
    <div class="mt-4 grid gap-px border border-stone-300 bg-stone-300 sm:grid-cols-2 lg:grid-cols-4">
        <article class="bg-white p-3 sm:p-4">
            <p class="text-[10px] font-semibold uppercase tracking-wider text-stone-600">Défis terminés</p>
            <strong class="mt-1 block font-serif text-2xl tabular-nums text-stone-950" x-text="challengeStats().games">0</strong>
        </article>
        <article class="bg-white p-3 sm:p-4">
            <p class="text-[10px] font-semibold uppercase tracking-wider text-stone-600">Victoires</p>
            <strong class="mt-1 block font-serif text-2xl tabular-nums text-emerald-900" x-text="challengeStats().wins">0</strong>
        </article>
        <article class="bg-white p-3 sm:p-4">
            <p class="text-[10px] font-semibold uppercase tracking-wider text-stone-600">Défaites</p>
            <strong class="mt-1 block font-serif text-2xl tabular-nums text-red-800" x-text="challengeStats().losses">0</strong>
        </article>
        <article class="bg-white p-3 sm:p-4">
            <p class="text-[10px] font-semibold uppercase tracking-wider text-stone-600">Taux de victoire</p>
            <strong class="mt-1 block font-serif text-2xl tabular-nums text-stone-950" x-text="challengeStats().winRate + '%'">0%</strong>
        </article>
    </div>
    <div role="region" aria-label="Historique des défis, tableau défilable horizontalement" tabindex="0" class="mt-4 overflow-x-auto focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-stone-900">
        <table class="w-full min-w-[700px] border-collapse text-left text-xs">
            <caption class="sr-only">Résultats des défis et comparaison avec le score de référence.</caption>
            <thead class="text-[11px] uppercase tracking-wider text-stone-600">
                <tr class="border-b border-stone-300"><th scope="col" class="py-2 pr-3 font-semibold">Défi</th><th scope="col" class="px-2 py-2 font-semibold">Résultat</th><th scope="col" class="px-2 py-2 text-right font-semibold">Votre score</th><th scope="col" class="px-2 py-2 text-right font-semibold">Score à battre</th><th scope="col" class="py-2 pl-2 text-right font-semibold">Date</th></tr>
            </thead>
            <tbody>
                <template x-for="record in challengeRecords()" :key="record.id">
                    <tr class="border-b border-stone-200 last:border-0">
                        <th scope="row" class="py-3 pr-3"><span class="block font-semibold text-stone-900" x-text="modeLabel(record.mode) + ' · ' + difficultyLabel(record.difficulty)"></span><span class="mt-0.5 block text-[10px] font-normal text-stone-600" x-text="record.size ? record.size + '×' + record.size : 'Grille 9×9'"></span></th>
                        <td class="px-2 py-3"><span class="border px-2 py-1 text-[10px] font-bold uppercase tracking-wider" :class="record.challenge.won ? 'border-emerald-700 bg-emerald-50 text-emerald-900' : 'border-red-700 bg-red-50 text-red-900'" x-text="record.challenge.won ? 'Victoire' : 'Défaite'">Victoire</span></td>
                        <td class="px-2 py-3 text-right font-mono tabular-nums" x-text="formatTime(record.elapsedSeconds) + ' · ' + record.errors + ' err. · ' + record.hintsUsed + ' ind.'">0 min 00 s · 0 err. · 0 ind.</td>
                        <td class="px-2 py-3 text-right font-mono tabular-nums text-stone-600" x-text="formatTime(record.challenge.targetSeconds) + ' · ' + record.challenge.targetErrors + ' err. · ' + record.challenge.targetHints + ' ind.'">0 min 00 s · 0 err. · 0 ind.</td>
                        <td class="py-3 pl-2 text-right text-stone-600" x-text="formatDate(record.completedAt)">—</td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
</section>
