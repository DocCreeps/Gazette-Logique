<section x-show="visibleModes().length > 0" x-cloak class="border border-stone-300 bg-[#fcf9f2] p-4 sm:p-5">
    <div class="flex flex-col gap-2 border-b border-stone-300 pb-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[10px] font-semibold uppercase tracking-[0.17em] text-stone-600">Détail des parties</p>
            <h2 class="mt-1 font-serif text-xl font-bold text-stone-950">Par mode et difficulté</h2>
        </div>
        <p class="text-xs text-stone-600" x-text="modeFilter === 'all' ? 'Chaque jeu est détaillé séparément.' : 'Filtré sur ' + modeLabel(modeFilter) + '.'"></p>
    </div>

    <div class="mt-4 grid items-start gap-4 lg:grid-cols-2">
        <template x-for="mode in visibleModes()" :key="mode">
            <article class="border border-stone-300 bg-white p-3 sm:p-4">
                <div class="flex items-center justify-between gap-3 border-b border-stone-200 pb-2">
                    <h3 class="font-serif text-lg font-bold text-stone-900" x-text="modeLabel(mode)">Sudoku</h3>
                    <span class="text-right text-[11px] text-stone-600"><strong class="font-semibold text-stone-800" x-text="modeStats(mode).games">0</strong> parties · <span x-text="formatTime(modeStats(mode).averageTime)">0 min 00 s</span> de moyenne</span>
                </div>
                <div role="region" aria-label="Détail par mode et difficulté, tableau défilable horizontalement" tabindex="0" class="mt-2 overflow-x-auto focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-stone-900">
                    <table class="w-full min-w-[440px] border-collapse text-left text-xs">
                        <caption class="sr-only">Parties, temps moyen, erreurs moyennes et indices par difficulté.</caption>
                        <thead class="text-[11px] uppercase tracking-wider text-stone-600">
                            <tr class="border-b border-stone-300"><th scope="col" class="py-2 pr-2 font-semibold">Difficulté</th><th scope="col" class="px-2 py-2 text-right font-semibold">Parties</th><th scope="col" class="px-2 py-2 text-right font-semibold">Temps moy.</th><th scope="col" class="px-2 py-2 text-right font-semibold">Erreurs moy.</th><th scope="col" class="py-2 pl-2 text-right font-semibold">Indices</th></tr>
                        </thead>
                        <tbody>
                            <template x-for="level in modeDifficultyStats(mode)" :key="level.difficulty">
                                <tr class="border-b border-stone-200 last:border-0">
                                    <th scope="row" class="py-2.5 pr-2 font-serif text-sm font-bold text-stone-900" x-text="level.label">Facile</th>
                                    <td class="px-2 py-2.5 text-right tabular-nums" x-text="level.games">0</td>
                                    <td class="px-2 py-2.5 text-right font-mono tabular-nums" x-text="formatTime(level.averageTime)">0 min 00 s</td>
                                    <td class="px-2 py-2.5 text-right tabular-nums text-red-800" x-text="level.averageErrors">0</td>
                                    <td class="py-2.5 pl-2 text-right tabular-nums text-amber-900" x-text="level.hints">0</td>
                                </tr>
                            </template>
                            <tr x-show="modeDifficultyStats(mode).length === 0"><td colspan="5" class="py-4 text-center text-stone-600">Aucune partie terminée dans ce mode.</td></tr>
                        </tbody>
                    </table>
                </div>
                <p x-show="mode === 'binairo' && modeStats(mode).sizes" x-cloak class="mt-2 border-t border-stone-200 pt-2 text-[11px] text-stone-600">
                    Formats joués : <span class="font-semibold text-stone-700" x-text="modeStats(mode).sizes"></span>
                </p>
            </article>
        </template>
    </div>
</section>
