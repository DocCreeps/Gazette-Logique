<section x-show="globalDifficultyStats().length > 0" x-cloak class="border border-stone-300 bg-[#fcf9f2] p-4 sm:p-5">
    <div class="border-b border-stone-300 pb-3">
        <p class="text-[10px] font-semibold uppercase tracking-[0.17em] text-stone-600">Tous les modes réunis</p>
        <h2 class="mt-1 font-serif text-xl font-bold text-stone-950">Difficulté globale</h2>
        <p class="mt-1 text-xs text-stone-600">Sudoku et Binairo sont agrégés pour comparer vos niveaux.</p>
    </div>
    <div role="region" aria-label="Statistiques globales par difficulté, tableau défilable horizontalement" tabindex="0" class="mt-3 overflow-x-auto focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-stone-900">
        <table class="w-full min-w-[520px] border-collapse text-left text-xs">
            <caption class="sr-only">Statistiques globales par difficulté pour les parties, le temps, les erreurs et les indices.</caption>
            <thead class="text-[11px] uppercase tracking-wider text-stone-600">
                <tr class="border-b border-stone-300"><th scope="col" class="py-2 pr-3 font-semibold">Difficulté</th><th scope="col" class="px-2 py-2 text-right font-semibold">Parties</th><th scope="col" class="px-2 py-2 text-right font-semibold">Temps moy.</th><th scope="col" class="px-2 py-2 text-right font-semibold">Erreurs moy.</th><th scope="col" class="py-2 pl-2 text-right font-semibold">Indices</th></tr>
            </thead>
            <tbody>
                <template x-for="level in globalDifficultyStats()" :key="level.difficulty">
                    <tr class="border-b border-stone-200 last:border-0">
                        <th scope="row" class="py-3 pr-3 font-serif text-sm font-bold text-stone-900" x-text="level.label">Facile</th>
                        <td class="px-2 py-3 text-right tabular-nums" x-text="level.games">0</td>
                        <td class="px-2 py-3 text-right font-mono tabular-nums" x-text="formatTime(level.averageTime)">0 min 00 s</td>
                        <td class="px-2 py-3 text-right tabular-nums text-red-800" x-text="level.averageErrors">0</td>
                        <td class="py-3 pl-2 text-right tabular-nums text-amber-900" x-text="level.hints">0</td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
</section>
