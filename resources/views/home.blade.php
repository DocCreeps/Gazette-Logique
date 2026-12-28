<x-layouts::app title="La Gazette Logique — Jeux de logique">
    <div class="space-y-8">
        {{-- Une de la Gazette --}}
        <section class="border-y-2 border-stone-950 bg-[#fbf8f0] px-5 py-7 sm:px-8 sm:py-9">
            <div class="grid gap-8 lg:grid-cols-[minmax(0,1.5fr)_minmax(220px,0.7fr)] lg:items-center">
                <div class="max-w-3xl">
                    <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-amber-800">
                        Le cahier des jeux · Édition numérique
                    </p>
                    <h1 class="mt-3 font-serif text-3xl font-bold leading-tight tracking-tight text-stone-950 sm:text-4xl lg:text-5xl">
                        Sudoku, Binairo et défis entre joueurs.
                    </h1>
                    <p class="mt-4 max-w-2xl text-sm leading-6 text-stone-700 sm:text-base">
                        Jouez une grille, résolvez vos propres casse-têtes ou retrouvez d’autres joueurs autour du même défi.
                    </p>
                </div>

                <aside aria-label="Au sommaire" class="border-t border-stone-300 pt-4 lg:border-l lg:border-t-0 lg:pl-6 lg:pt-0">
                    <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-stone-500">Au sommaire</p>
                    <ol class="mt-3 grid grid-cols-2 gap-x-4 gap-y-2 text-sm sm:grid-cols-4 lg:grid-cols-2">
                        <li><a href="#jeux" class="inline-flex gap-2 hover:text-amber-900 hover:underline"><span class="font-mono text-xs text-stone-400">01</span>Sudoku</a></li>
                        <li><a href="#jeux" class="inline-flex gap-2 hover:text-amber-900 hover:underline"><span class="font-mono text-xs text-stone-400">02</span>Binairo</a></li>
                        <li><a href="#outils" class="inline-flex gap-2 hover:text-emerald-900 hover:underline"><span class="font-mono text-xs text-stone-400">03</span>Solveurs</a></li>
                        <li><a href="#outils" class="inline-flex gap-2 hover:text-amber-900 hover:underline"><span class="font-mono text-xs text-stone-400">04</span>Versus</a></li>
                        <li><a href="#outils" class="inline-flex gap-2 hover:text-stone-900 hover:underline"><span class="font-mono text-xs text-stone-400">05</span>Statistiques</a></li>
                    </ol>
                </aside>
            </div>
        </section>

        <section x-data="dailyChallengeCards('{{ now()->toDateString() }}')" aria-labelledby="daily-heading" class="border border-stone-400 bg-[#fbf8f0] p-5 sm:p-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-amber-800">À la une · chaque jour</p>
                    <h2 id="daily-heading" class="mt-1 font-serif text-2xl font-bold text-stone-950 sm:text-3xl">Grilles du jour</h2>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-stone-700">Une grille de chaque mode, avec une difficulté tirée au sort. Le défi est identique pour tout le monde et change chaque jour à minuit.</p>
                </div>
                <span class="shrink-0 border-y border-stone-300 py-1.5 font-serif text-sm italic text-stone-500">2 défis · renouvellement quotidien</span>
            </div>
            <div class="mt-5 grid gap-3 sm:grid-cols-2">
                <a href="{{ route('sudoku.daily') }}" :href="completed.sudoku ? null : '{{ route('sudoku.daily') }}'" :aria-disabled="completed.sudoku ? 'true' : 'false'" :tabindex="completed.sudoku ? -1 : 0" @click="guardCompleted('sudoku', $event)" wire:navigate :class="completed.sudoku ? 'cursor-default border-stone-200 bg-stone-100 opacity-60' : 'border-stone-300 bg-white hover:border-stone-900 hover:bg-[#fffdf8]'" class="group flex items-center justify-between gap-4 border px-4 py-3 transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-stone-900">
                    <span><span class="block text-[10px] font-semibold uppercase tracking-[0.16em] text-stone-500" x-text="completed.sudoku ? 'Terminé aujourd’hui' : 'Défi du jour · 9 × 9'">Défi du jour · 9 × 9</span><strong class="mt-1 block font-serif text-xl text-stone-950">Sudoku</strong></span>
                    <span x-show="!completed.sudoku" aria-hidden="true" class="font-serif text-xl text-stone-700 transition-transform group-hover:translate-x-1">→</span>
                    <span x-show="completed.sudoku" x-cloak aria-label="Terminé" class="font-serif text-xl text-stone-500">✓</span>
                </a>
                <a href="{{ route('binairo.daily') }}" :href="completed.binairo ? null : '{{ route('binairo.daily') }}'" :aria-disabled="completed.binairo ? 'true' : 'false'" :tabindex="completed.binairo ? -1 : 0" @click="guardCompleted('binairo', $event)" wire:navigate :class="completed.binairo ? 'cursor-default border-stone-200 bg-stone-100 opacity-60' : 'border-stone-300 bg-white hover:border-stone-900 hover:bg-[#fffdf8]'" class="group flex items-center justify-between gap-4 border px-4 py-3 transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-stone-900">
                    <span><span class="block text-[10px] font-semibold uppercase tracking-[0.16em] text-stone-500" x-text="completed.binairo ? 'Terminé aujourd’hui' : 'Défi du jour · 0 / 1'">Défi du jour · 0 / 1</span><strong class="mt-1 block font-serif text-xl text-stone-950">Binairo</strong></span>
                    <span x-show="!completed.binairo" aria-hidden="true" class="font-serif text-xl text-stone-700 transition-transform group-hover:translate-x-1">→</span>
                    <span x-show="completed.binairo" x-cloak aria-label="Terminé" class="font-serif text-xl text-stone-500">✓</span>
                </a>
            </div>
        </section>

        <div x-data="gameSessions()">
        <section x-show="sessions.length > 0" x-cloak aria-labelledby="saved-games-heading" class="border border-amber-800/50 bg-[#fffaf0] p-5 sm:p-6">
            <div class="flex flex-col gap-2 border-b border-amber-900/20 pb-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-amber-900">Sauvegardées sur cet appareil</p>
                    <h2 id="saved-games-heading" class="mt-1 font-serif text-2xl font-bold text-stone-950">Mes grilles à reprendre</h2>
                </div>
                <span class="text-xs text-stone-600" x-text="sessions.length + (sessions.length > 1 ? ' grilles conservées' : ' grille conservée')"></span>
            </div>

            <ul class="mt-4 grid gap-3 md:grid-cols-2">
                <template x-for="session in sessions" :key="session.id">
                    <li class="border border-stone-300 bg-white p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <span class="text-[10px] font-semibold uppercase tracking-[0.16em] text-amber-900" x-text="statusLabel(session.status)"></span>
                                <h3 class="mt-1 font-serif text-xl font-bold text-stone-950" x-text="session.mode === 'sudoku' ? 'Sudoku' : 'Binairo'"></h3>
                                <p class="mt-1 text-xs text-stone-600">
                                    <span x-text="session.difficultyLabel || 'Partie personnalisée'"></span>
                                    <span x-show="session.mode === 'binairo' && session.sizeLabel" x-text="' · ' + session.sizeLabel"></span>
                                </p>
                            </div>
                            <span class="shrink-0 font-mono text-sm font-semibold tabular-nums text-stone-800" x-text="time(session)"></span>
                        </div>
                        <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-[11px] text-stone-600">
                            <span x-text="progress(session) + '% complété'"></span>
                            <span x-text="session.mistakes + (session.mistakes > 1 ? ' erreurs' : ' erreur')"></span>
                            <span x-text="session.hintsUsed + (session.hintsUsed > 1 ? ' indices' : ' indice')"></span>
                        </div>
                        <div class="mt-2 h-1.5 overflow-hidden bg-stone-200" role="progressbar" :aria-valuenow="progress(session)" aria-valuemin="0" aria-valuemax="100" :aria-label="'Progression : ' + progress(session) + '%'">
                            <div class="h-full bg-amber-800 transition-all" :style="'width: ' + progress(session) + '%' "></div>
                        </div>
                        <div class="mt-3 flex items-center justify-between gap-3 border-t border-stone-200 pt-3">
                            <span class="text-[10px] text-stone-500" x-text="'Sauvegardée le ' + updated(session)"></span>
                            <div class="flex shrink-0 gap-2">
                                <a :href="session.route" @click="resume(session)" class="border border-stone-900 bg-stone-900 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider text-white transition hover:bg-stone-800">Reprendre</a>
                                <button type="button" @click="askRemove(session, $event.currentTarget)" :aria-label="'Supprimer la grille ' + (session.mode === 'sudoku' ? 'Sudoku' : 'Binairo')" class="min-h-10 min-w-10 border border-stone-300 px-2.5 py-1.5 text-xs text-stone-600 transition hover:border-red-800 hover:text-red-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-800">✕</button>
                            </div>
                        </div>
                    </li>
                </template>
            </ul>
            <p class="mt-3 text-[11px] leading-5 text-stone-500">Les parties actives reprennent automatiquement après actualisation. Les grilles mises de côté ou abandonnées se reprennent ici.</p>
        </section>

        <div x-show="confirmingId !== null" x-cloak x-transition.opacity @keydown.escape.window="cancelRemove()" @click.self="cancelRemove()" class="fixed inset-0 z-[90] flex items-end justify-center bg-stone-950/60 p-0 sm:items-center sm:p-4">
            <section role="alertdialog" aria-modal="true" aria-labelledby="delete-grid-title" aria-describedby="delete-grid-description" @keydown.tab="trapDeleteFocus($event)" class="max-h-[calc(100dvh-1rem)] w-full max-w-lg overflow-y-auto border border-stone-300 bg-[#fffaf0] px-5 pt-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] shadow-2xl sm:rounded-sm sm:px-7 sm:py-6">
                <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-red-800" x-text="pendingModeLabel()"></p>
                <h2 id="delete-grid-title" class="mt-2 font-serif text-2xl font-bold text-stone-950">Supprimer cette grille ?</h2>
                <p id="delete-grid-description" class="mt-3 text-sm leading-6 text-stone-700">Cette partie sera supprimée de cet appareil, ajoutée au compteur des grilles abandonnées et ne pourra plus être reprise.</p>
                <div class="mt-6 flex flex-col gap-2 sm:flex-row sm:justify-end">
                    <button id="delete-grid-cancel" type="button" @click="cancelRemove()" class="min-h-12 w-full border border-stone-400 bg-white px-5 text-xs font-bold uppercase tracking-wider text-stone-800 transition hover:bg-stone-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-stone-900 sm:w-auto">Annuler</button>
                    <button type="button" @click="removePending()" class="min-h-12 w-full border border-red-900 bg-red-800 px-5 text-xs font-bold uppercase tracking-wider text-white transition hover:bg-red-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-900 sm:w-auto">Supprimer la grille</button>
                </div>
            </section>
        </div>

        <div x-show="notice" x-cloak x-transition.opacity x-bind:role="noticeType === 'error' ? 'alert' : 'status'" aria-live="polite" class="fixed left-4 right-4 top-[max(1rem,env(safe-area-inset-top))] z-[100] mx-auto flex max-w-lg items-start justify-between gap-3 border px-4 py-3 shadow-lg sm:left-auto sm:right-6 sm:mx-0" :class="noticeType === 'error' ? 'border-red-800 bg-red-50 text-red-950' : 'border-emerald-800 bg-emerald-50 text-emerald-950'">
            <p class="text-sm font-semibold leading-5" x-text="notice"></p>
            <button type="button" @click="dismissNotice()" aria-label="Fermer la notification" class="min-h-8 min-w-8 shrink-0 text-lg leading-none focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-current">×</button>
        </div>
        </div>

        <section id="jeux" class="scroll-mt-6 space-y-3">
            <div class="flex flex-wrap items-end justify-between gap-2 border-b border-stone-400 pb-2">
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-stone-500">À jouer</p>
                    <h2 class="mt-1 font-serif text-2xl font-bold text-stone-950">Choisissez votre grille</h2>
                </div>
                <span class="font-serif text-sm italic text-stone-500">Deux jeux, deux façons de réfléchir.</span>
            </div>

            <div class="grid gap-px border border-stone-300 bg-stone-300 md:grid-cols-2">
                <a href="{{ route('sudoku.game') }}" wire:navigate class="group flex min-h-56 flex-col justify-between bg-[#fbf8f0] p-5 transition hover:bg-white focus-visible:z-10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-stone-900 sm:p-6">
                    <div>
                        <div class="flex items-center justify-between border-b border-stone-300 pb-3">
                            <span class="text-[10px] font-semibold uppercase tracking-[0.18em] text-stone-500">Rubrique 01</span>
                            <span class="font-mono text-xs font-semibold text-stone-700">9 × 9</span>
                        </div>
                        <h3 class="mt-4 font-serif text-3xl font-bold text-stone-950 group-hover:underline decoration-1 underline-offset-4">Sudoku</h3>
                        <p class="mt-2 max-w-md text-sm leading-6 text-stone-700">
                            Choisissez votre niveau, notez des candidats et utilisez les aides à votre rythme.
                        </p>
                    </div>
                    <span class="mt-6 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[0.12em] text-stone-900">Jouer au Sudoku <span aria-hidden="true" class="transition-transform group-hover:translate-x-1">→</span></span>
                </a>

                <a href="{{ route('binairo.game') }}" wire:navigate class="group flex min-h-56 flex-col justify-between bg-[#fbf8f0] p-5 transition hover:bg-white focus-visible:z-10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-stone-900 sm:p-6">
                    <div>
                        <div class="flex items-center justify-between border-b border-stone-300 pb-3">
                            <span class="text-[10px] font-semibold uppercase tracking-[0.18em] text-stone-500">Rubrique 02</span>
                            <span class="font-mono text-xs font-semibold text-stone-700">0 / 1</span>
                        </div>
                        <h3 class="mt-4 font-serif text-3xl font-bold text-stone-950 group-hover:underline decoration-1 underline-offset-4">Binairo</h3>
                        <p class="mt-2 max-w-md text-sm leading-6 text-stone-700">
                            Équilibrez les 0 et les 1, évitez les séries de trois et distinguez chaque ligne.
                        </p>
                    </div>
                    <span class="mt-6 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[0.12em] text-stone-900">Jouer au Binairo <span aria-hidden="true" class="transition-transform group-hover:translate-x-1">→</span></span>
                </a>
            </div>
        </section>

        <section id="outils" class="scroll-mt-6 space-y-3">
            <div class="flex flex-wrap items-end justify-between gap-2 border-b border-stone-400 pb-2">
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-stone-500">Pour aller plus loin</p>
                    <h2 class="mt-1 font-serif text-2xl font-bold text-stone-950">Outils et parties partagées</h2>
                </div>
            </div>

            <div class="grid gap-px border border-stone-300 bg-stone-300 md:grid-cols-2 lg:grid-cols-3">
                <a href="{{ route('solver') }}" wire:navigate class="group flex min-h-48 flex-col justify-between bg-[#fbf8f0] p-5 transition hover:bg-white focus-visible:z-10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-emerald-900 sm:p-6">
                    <div>
                        <div class="flex items-center justify-between border-b border-stone-300 pb-3">
                            <span class="text-[10px] font-semibold uppercase tracking-[0.18em] text-emerald-900">Atelier 01</span>
                            <span class="text-xs text-stone-500">Sudoku · Binairo</span>
                        </div>
                        <h3 class="mt-4 font-serif text-2xl font-bold text-stone-950 group-hover:underline decoration-1 underline-offset-4">Solveurs</h3>
                        <p class="mt-2 text-sm leading-6 text-stone-700">Saisissez une grille et demandez une résolution pas à pas.</p>
                    </div>
                    <span class="mt-5 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[0.12em] text-emerald-900">Ouvrir les solveurs <span aria-hidden="true" class="transition-transform group-hover:translate-x-1">→</span></span>
                </a>

                <a href="{{ route('versus.index') }}" wire:navigate class="group flex min-h-48 flex-col justify-between bg-[#f7f0e2] p-5 transition hover:bg-[#fffaf0] focus-visible:z-10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-amber-800 sm:p-6">
                    <div>
                        <div class="flex items-center justify-between border-b border-amber-900/20 pb-3">
                            <span class="text-[10px] font-semibold uppercase tracking-[0.18em] text-amber-900">Défi partagé</span>
                            <span class="text-xs text-amber-900">Temps réel</span>
                        </div>
                        <h3 class="mt-4 font-serif text-2xl font-bold text-stone-950 group-hover:underline decoration-1 underline-offset-4">Versus</h3>
                        <p class="mt-2 text-sm leading-6 text-stone-700">Jouez la même grille, suivez la progression et comparez vos résultats en direct.</p>
                    </div>
                    <span class="mt-5 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[0.12em] text-amber-950">Créer une room <span aria-hidden="true" class="transition-transform group-hover:translate-x-1">→</span></span>
                </a>

                <a href="{{ route('stats') }}" wire:navigate class="group flex min-h-48 flex-col justify-between bg-[#fbf8f0] p-5 transition hover:bg-white focus-visible:z-10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-stone-900 sm:p-6">
                    <div>
                        <div class="flex items-center justify-between border-b border-stone-300 pb-3">
                            <span class="text-[10px] font-semibold uppercase tracking-[0.18em] text-stone-500">Carnet de scores</span>
                            <span class="text-xs text-stone-500">Personnel</span>
                        </div>
                        <h3 class="mt-4 font-serif text-2xl font-bold text-stone-950 group-hover:underline decoration-1 underline-offset-4">Statistiques</h3>
                        <p class="mt-2 text-sm leading-6 text-stone-700">Retrouvez vos parties terminées, temps, erreurs et indices utilisés.</p>
                    </div>
                    <span class="mt-5 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[0.12em] text-stone-900">Voir mes scores <span aria-hidden="true" class="transition-transform group-hover:translate-x-1">→</span></span>
                </a>
            </div>
        </section>
    </div>
</x-layouts::app>
