{{-- Bandeau du numéro de grille. Variables : $label (libellé), $numberExpression (expression Alpine qui formate `number`). --}}
<div x-show="number" x-cloak class="gz-extra gz-number-bar flex flex-wrap items-center justify-between gap-3 border border-stone-300 bg-[#fcf9f2] px-4 py-3 shadow-sm sm:px-5">
    <div class="flex items-baseline gap-3">
        <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-stone-500">{{ $label }}</span>
        <span class="font-mono text-3xl font-black tracking-tight tabular-nums text-stone-950 sm:text-4xl" x-text="{!! $numberExpression !!}"></span>
    </div>
    <button x-show="refUrl" type="button" @click="copyGridLink()" class="border border-stone-400 bg-white px-3 py-2 text-[10px] font-bold uppercase tracking-wider text-stone-800 transition hover:border-stone-900 hover:bg-stone-100" x-text="gridLinkCopied ? 'Lien copié ✓' : 'Copier le lien'"></button>
    <span x-show="daily" class="text-[10px] font-semibold uppercase tracking-wider text-amber-800">Grille quotidienne</span>
</div>
