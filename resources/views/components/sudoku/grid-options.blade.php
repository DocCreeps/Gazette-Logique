<section class="border border-stone-400 bg-[#fcf9f2] p-4">
    <button
        type="button"
        @click="showHelpersDrawer = !showHelpersDrawer"
        class="flex w-full items-center justify-between text-left"
    >
        <span class="font-serif text-base font-bold text-stone-950">Options de la grille</span>
        <span class="text-xs font-semibold uppercase tracking-wider text-stone-600" x-text="showHelpersDrawer ? 'Masquer ▲' : 'Configurer ▼'"></span>
    </button>

    <div x-show="showHelpersDrawer" x-transition x-cloak class="mt-4 space-y-2 border-t border-stone-300 pt-3 text-xs sm:text-sm">
        <label class="flex cursor-pointer items-center justify-between gap-3 border border-stone-300 bg-white px-3 py-2">
            <span class="text-stone-800">Compteur de chiffres restants</span>
            <input type="checkbox" :checked="helpers.showRemainingCounts" @change="toggleHelper('showRemainingCounts')" class="h-4 w-4 shrink-0 accent-stone-900">
        </label>

        <label class="flex cursor-pointer items-center justify-between gap-3 border border-stone-300 bg-white px-3 py-2">
            <span class="text-stone-800">Afficher le chronomètre personnel</span>
            <input type="checkbox" :checked="helpers.showTimer" @change="toggleHelper('showTimer')" class="h-4 w-4 shrink-0 accent-stone-900">
        </label>
    </div>
</section>
