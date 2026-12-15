@props(['challenge', 'gameLabel'])

<section class="w-full max-w-sm">
    <span
        class="inline-block border px-3 py-1 text-[10px] font-bold uppercase tracking-[0.18em]"
        :class="challengeResult()?.beaten ? 'border-emerald-800 bg-emerald-50 text-emerald-900' : 'border-red-800 bg-red-50 text-red-900'"
        x-text="challengeResult()?.beaten ? 'Victoire' : 'Défaite'"
    >Victoire</span>
    <h2
        class="mt-2 font-serif text-xl font-bold leading-tight text-stone-950 sm:text-2xl"
        x-text="challengeResult()?.beaten ? 'Vous avez battu le score !' : 'Le score de référence tient bon'"
    >Vous avez battu le score !</h2>
    <p class="mt-1 text-[10px] font-semibold uppercase tracking-wider text-stone-500">{{ $gameLabel }} · {{ $challenge['difficultyLabel'] }}</p>

    <div class="mt-3 grid grid-cols-2 gap-2 text-left">
        <article class="border border-amber-800/50 bg-amber-50/70 p-2.5">
            <p class="text-[9px] font-bold uppercase tracking-wider text-amber-950">Score du créateur</p>
            <strong class="mt-1 block font-mono text-lg tabular-nums text-stone-950" x-text="formattedTime(challenge.seconds)">00:00</strong>
            <p class="mt-1 text-[9px] leading-relaxed text-stone-600" x-text="challenge.errors + ' erreur' + (challenge.errors === 1 ? '' : 's') + ' · ' + challenge.hints + ' indice' + (challenge.hints === 1 ? '' : 's')">0 erreur · 0 indice</p>
        </article>
        <article class="border p-2.5" :class="challengeResult()?.beaten ? 'border-emerald-800/50 bg-emerald-50/70' : 'border-red-800/50 bg-red-50/70'">
            <p class="text-[9px] font-bold uppercase tracking-wider text-stone-700">Votre résultat</p>
            <strong class="mt-1 block font-mono text-lg tabular-nums text-stone-950" x-text="formattedTime()">00:00</strong>
            <p class="mt-1 text-[9px] leading-relaxed text-stone-600" x-text="mistakes + ' erreur' + (mistakes === 1 ? '' : 's') + ' · ' + hintsUsed + ' indice' + (hintsUsed === 1 ? '' : 's')">0 erreur · 0 indice</p>
        </article>
    </div>

    <p role="status" aria-live="polite" class="mt-2 text-xs font-semibold leading-relaxed" :class="challengeResult()?.beaten ? 'text-emerald-900' : 'text-red-900'" x-text="challengeResult()?.text"></p>
</section>
