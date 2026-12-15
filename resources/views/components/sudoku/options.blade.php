<section class="border border-stone-400 bg-[#fcf9f2] p-4">
    <button
        type="button"
        @click="showHelpersDrawer = !showHelpersDrawer"
        class="flex w-full items-center justify-between text-left"
    >
        <span class="font-serif text-base font-bold text-stone-950">⚙️ Aides &amp; options</span>
        <span class="text-xs font-semibold uppercase tracking-wider text-stone-600" x-text="showHelpersDrawer ? 'Masquer ▲' : 'Configurer ▼'"></span>
    </button>

    <div x-show="showHelpersDrawer" x-transition x-cloak class="mt-4 space-y-2 border-t border-stone-300 pt-3 text-xs sm:text-sm">
        <label class="flex cursor-pointer items-center justify-between gap-3 border border-stone-300 bg-white px-3 py-2">
            <span class="text-stone-800">Auto-notes (calculer les candidats automatiquement)</span>
            <input type="checkbox" :checked="helpers.autoNotes" @change="toggleHelper('autoNotes')" class="h-4 w-4 shrink-0 accent-stone-900">
        </label>

        <label class="flex cursor-pointer items-center justify-between gap-3 border border-stone-300 bg-white px-3 py-2">
            <span class="text-stone-800">Effacer automatiquement les notes associées</span>
            <input type="checkbox" :checked="helpers.autoRemoveNotes" @change="toggleHelper('autoRemoveNotes')" class="h-4 w-4 shrink-0 accent-stone-900">
        </label>

        <label class="flex cursor-pointer items-center justify-between gap-3 border border-stone-300 bg-white px-3 py-2">
            <span class="text-stone-800">Surbrillance ligne / colonne / carré</span>
            <input type="checkbox" :checked="helpers.highlightPeers" @change="toggleHelper('highlightPeers')" class="h-4 w-4 shrink-0 accent-stone-900">
        </label>

        <label class="flex cursor-pointer items-center justify-between gap-3 border border-stone-300 bg-white px-3 py-2">
            <span class="text-stone-800">Surbrillance des chiffres identiques</span>
            <input type="checkbox" :checked="helpers.highlightSameDigits" @change="toggleHelper('highlightSameDigits')" class="h-4 w-4 shrink-0 accent-stone-900">
        </label>

        <label class="flex cursor-pointer items-center justify-between gap-3 border border-stone-300 bg-white px-3 py-2">
            <span class="text-stone-800">Signaler les doublons (règles Sudoku)</span>
            <input type="checkbox" :checked="helpers.showConflicts" @change="toggleHelper('showConflicts')" class="h-4 w-4 shrink-0 accent-stone-900">
        </label>

        <label x-show="hasSolution()" class="flex cursor-pointer items-center justify-between gap-3 border border-stone-300 bg-white px-3 py-2">
            <span class="text-stone-800">Vérifier les erreurs contre la solution</span>
            <input type="checkbox" :checked="helpers.checkAgainstSolution" @change="toggleHelper('checkAgainstSolution')" class="h-4 w-4 shrink-0 accent-stone-900">
        </label>

        <label class="flex cursor-pointer items-center justify-between gap-3 border border-stone-300 bg-white px-3 py-2">
            <span class="text-stone-800">Afficher le compteur d’erreurs</span>
            <input type="checkbox" :checked="helpers.showMistakes" @change="toggleHelper('showMistakes')" class="h-4 w-4 shrink-0 accent-stone-900">
        </label>

        <label class="flex cursor-pointer items-center justify-between gap-3 border border-stone-300 bg-white px-3 py-2">
            <span class="text-stone-800">Compteur de chiffres restants</span>
            <input type="checkbox" :checked="helpers.showRemainingCounts" @change="toggleHelper('showRemainingCounts')" class="h-4 w-4 shrink-0 accent-stone-900">
        </label>

        <label class="flex cursor-pointer items-center justify-between gap-3 border border-stone-300 bg-white px-3 py-2">
            <span class="text-stone-800">Afficher le chronomètre</span>
            <input type="checkbox" :checked="helpers.showTimer" @change="toggleHelper('showTimer')" class="h-4 w-4 shrink-0 accent-stone-900">
        </label>
    </div>
</section>
