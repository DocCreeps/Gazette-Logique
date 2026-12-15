@props(['challenge', 'gameLabel'])

<section
    role="region"
    aria-label="Classement du défi"
    data-challenge-leaderboard
    x-cloak
    class="border-2 border-amber-900 bg-[#fcf9f2] p-4 shadow-[3px_3px_0px_0px_rgba(120,53,15,0.12)] sm:p-5"
>
    <div class="flex items-start justify-between gap-3 border-b border-amber-900/20 pb-3">
        <div>
            <p class="text-[10px] font-semibold uppercase tracking-[0.17em] text-amber-900">Défi partagé</p>
            <h2 class="mt-1 font-serif text-xl font-bold text-stone-950">Classement du défi</h2>
            <p class="mt-1 text-xs text-stone-600">{{ $gameLabel }} · {{ $challenge['difficultyLabel'] }}</p>
        </div>
        <span class="shrink-0 border border-amber-800 bg-amber-50 px-2 py-1 text-[9px] font-bold uppercase tracking-wider text-amber-950">Même grille</span>
    </div>

    <ol class="mt-3 space-y-2">
        <template x-for="(entry, position) in challengeRanking()" :key="entry.id">
            <li
                data-challenge-rank
                class="border p-3"
                :class="entry.isPlayer && completed ? (challengeResult()?.beaten ? 'border-emerald-800 bg-emerald-50/60' : 'border-red-800 bg-red-50/60') : (position === 0 ? 'border-amber-700 bg-amber-50/70' : 'border-stone-300 bg-white')"
            >
                <div class="flex items-center justify-between gap-2">
                    <div class="flex min-w-0 items-center gap-2">
                        <span class="flex h-7 min-w-7 shrink-0 items-center justify-center border px-1 font-mono text-[10px] font-bold" :class="position === 0 ? 'border-amber-700 bg-amber-100 text-amber-950' : 'border-stone-300 bg-white text-stone-600'" x-text="'#' + (position + 1)">#1</span>
                        <div class="min-w-0">
                            <strong class="block truncate text-xs text-stone-900" x-text="entry.label">Créateur</strong>
                            <span x-show="!entry.isPlayer" class="block text-[9px] font-semibold uppercase tracking-wider text-amber-900">Score à battre</span>
                            <span x-show="entry.isPlayer && !completed" class="block text-[9px] font-semibold uppercase tracking-wider text-stone-500">En cours</span>
                            <span x-show="entry.isPlayer && completed" x-text="challengeResult()?.beaten ? 'Victoire' : 'Défaite'" class="block text-[9px] font-semibold uppercase tracking-wider" :class="challengeResult()?.beaten ? 'text-emerald-900' : 'text-red-900'">Victoire</span>
                        </div>
                    </div>
                    <strong class="shrink-0 font-mono text-xs font-bold tabular-nums text-stone-950" x-text="formattedTime(entry.seconds)">00:00</strong>
                </div>
                <p class="mt-2 text-right text-[10px] tabular-nums text-stone-600" x-text="entry.errors + ' erreur' + (entry.errors === 1 ? '' : 's') + ' · ' + entry.hints + ' indice' + (entry.hints === 1 ? '' : 's')">0 erreur · 0 indice</p>
                <div x-show="entry.isPlayer && !completed" class="mt-2 h-1 overflow-hidden bg-stone-200">
                    <div class="h-full bg-amber-700 transition-all duration-300" :style="'width: ' + filledProgress() + '%' "></div>
                </div>
            </li>
        </template>
    </ol>

    <p class="mt-3 text-[10px] leading-relaxed text-stone-600">À temps égal, les erreurs puis les indices départagent les résultats.</p>
</section>
