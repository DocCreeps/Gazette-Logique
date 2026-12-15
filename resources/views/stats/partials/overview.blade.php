<div class="grid items-start gap-5 lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1.2fr)]">
    <section class="border border-stone-300 bg-[#fcf9f2] p-4 sm:p-5">
        <div class="border-b border-stone-300 pb-3">
            <p class="text-[10px] font-semibold uppercase tracking-[0.17em] text-stone-600">Records</p>
            <h2 class="mt-1 font-serif text-xl font-bold text-stone-950">Meilleurs temps</h2>
        </div>
        <ol class="mt-2 divide-y divide-stone-200">
            <template x-for="(record, index) in bestRecords()" :key="record.id">
                <li class="flex items-center justify-between gap-3 py-3">
                    <span class="flex min-w-0 items-center gap-3"><span class="font-serif text-lg font-bold text-stone-600" x-text="String(index + 1).padStart(2, '0')">01</span><span class="min-w-0"><strong class="block truncate text-sm text-stone-900" x-text="modeLabel(record.mode) + ' · ' + difficultyLabel(record.difficulty)"></strong><span class="mt-0.5 block text-[10px] text-stone-600" x-text="sessionKind(record) + ' · ' + formatDate(record.completedAt)"></span></span></span>
                    <strong class="shrink-0 font-mono text-sm tabular-nums text-stone-950" x-text="formatTime(record.elapsedSeconds)">0 min 00 s</strong>
                </li>
            </template>
            <li x-show="bestRecords().length === 0" class="py-5 text-sm text-stone-600">Aucune partie dans cette sélection.</li>
        </ol>
    </section>

    <section class="border border-stone-300 bg-[#fcf9f2] p-4 sm:p-5">
        <div class="border-b border-stone-300 pb-3">
            <p class="text-[10px] font-semibold uppercase tracking-[0.17em] text-stone-600">Historique</p>
            <h2 class="mt-1 font-serif text-xl font-bold text-stone-950">Parties récentes</h2>
        </div>
        <div role="region" aria-label="Historique des parties, tableau défilable horizontalement" tabindex="0" class="mt-3 overflow-x-auto focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-stone-900">
            <table class="w-full min-w-[530px] border-collapse text-left text-xs">
                <caption class="sr-only">Parties récentes avec leur durée, leurs erreurs, indices et date.</caption>
                <thead class="text-[11px] uppercase tracking-wider text-stone-600">
                    <tr class="border-b border-stone-300"><th scope="col" class="py-2 pr-2 font-semibold">Partie</th><th scope="col" class="px-2 py-2 text-right font-semibold">Temps</th><th scope="col" class="px-2 py-2 text-right font-semibold">Erreurs</th><th scope="col" class="px-2 py-2 text-right font-semibold">Indices</th><th scope="col" class="py-2 pl-2 text-right font-semibold">Date</th></tr>
                </thead>
                <tbody>
                    <template x-for="record in recentRecords()" :key="record.id">
                        <tr class="border-b border-stone-200 last:border-0">
                            <th scope="row" class="py-3 pr-2"><span class="block font-semibold text-stone-900" x-text="modeLabel(record.mode) + ' · ' + difficultyLabel(record.difficulty)"></span><span class="mt-0.5 block text-[10px] font-normal text-stone-600" x-text="sessionKind(record) + (record.size ? ' · ' + record.size + '×' + record.size : '')"></span></th>
                            <td class="px-2 py-3 text-right font-mono tabular-nums" x-text="formatTime(record.elapsedSeconds)">0 min 00 s</td>
                            <td class="px-2 py-3 text-right tabular-nums text-red-800" x-text="record.errors">0</td>
                            <td class="px-2 py-3 text-right tabular-nums text-amber-900" x-text="record.hintsUsed">0</td>
                            <td class="py-3 pl-2 text-right text-stone-600" x-text="formatDate(record.completedAt)">—</td>
                        </tr>
                    </template>
                    <tr x-show="recentRecords().length === 0"><td colspan="5" class="py-5 text-center text-stone-600">Aucune partie dans cette sélection.</td></tr>
                </tbody>
            </table>
        </div>
    </section>
</div>
