<div
    class="grid h-full w-full"
    :style="'grid-template-columns: repeat(' + size + ', minmax(0, 1fr)); grid-template-rows: repeat(' + size + ', minmax(0, 1fr));'"
>
    <template x-for="index in totalCells()" :key="size + '-' + (index - 1)">
        <button
            type="button"
            @click="selectCell(index - 1)"
            :class="{
                'border-r border-r-stone-300': ((index - 1) % size !== size - 1),
                'border-b border-b-stone-300': (Math.floor((index - 1) / size) !== size - 1),
                'bg-amber-100/90 ring-2 ring-inset ring-stone-900': selectedIndex === (index - 1),
                'bg-red-100/85': conflicts().has(index - 1) && selectedIndex !== (index - 1),
                'bg-amber-200/80 ring-2 ring-inset ring-amber-700': isHintTarget(index - 1),
                'bg-amber-100/55': isHintHighlighted(index - 1) && selectedIndex !== (index - 1),
                'bg-[#ebe4d3]': isPeer(index - 1) && !conflicts().has(index - 1) && !isHintTarget(index - 1) && !isHintHighlighted(index - 1) && selectedIndex !== (index - 1),
                'bg-[#f4efe3]/85': isGiven(index - 1) && selectedIndex !== (index - 1) && !isPeer(index - 1) && !conflicts().has(index - 1) && !isHintHighlighted(index - 1),
            }"
            class="relative flex select-none items-center justify-center transition-colors duration-75 focus:outline-none"
        >
            <template x-if="!paused && cells[index - 1] !== -1">
                <span
                    :class="[
                        size >= 12 ? 'text-sm sm:text-lg' : (size >= 10 ? 'text-base sm:text-xl' : 'text-xl sm:text-2xl'),
                        conflicts().has(index - 1)
                            ? 'font-bold text-red-700'
                            : (isGiven(index - 1) ? 'font-serif font-bold text-stone-950' : 'font-sans font-bold text-blue-800')
                    ]"
                    class="tabular-nums"
                    x-text="cells[index - 1]"
                ></span>
            </template>
        </button>
    </template>
</div>
