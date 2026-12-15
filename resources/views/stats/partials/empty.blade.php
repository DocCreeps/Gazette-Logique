<template x-if="records.length === 0">
    <div class="space-y-6">
        <section class="border border-stone-300 bg-[#fcf9f2] px-5 py-10 text-center sm:px-8">
            <span aria-hidden="true" class="mx-auto flex h-12 w-12 items-center justify-center border border-stone-300 bg-white font-serif text-2xl text-stone-600">∑</span>
            <h2 class="mt-4 font-serif text-2xl font-bold text-stone-950">Votre carnet est encore vierge</h2>
            <p class="mx-auto mt-2 max-w-lg text-sm leading-relaxed text-stone-600">Les résultats des grilles terminées seront enregistrés dans ce navigateur. Les parties commencées avant l’activation de l’historique ne sont pas incluses.</p>
            <div class="mt-5 flex flex-wrap justify-center gap-2">
                <a href="{{ route('sudoku.game') }}" wire:navigate class="border border-stone-900 bg-stone-900 px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-white hover:bg-stone-800">Jouer au Sudoku</a>
                <a href="{{ route('binairo.game') }}" wire:navigate class="border border-stone-500 bg-white px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-stone-800 hover:border-stone-900">Jouer au Binario</a>
            </div>
        </section>
    </div>
</template>
