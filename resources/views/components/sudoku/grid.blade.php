<div class="grid h-full w-full grid-cols-9 grid-rows-9">
    <template x-for="index in 81" :key="index - 1">
        <button
            type="button"
            @click="selectCell(index - 1)"
            :class="{
                'border-r-2 border-r-stone-900': ((index - 1) % 9 === 2 || (index - 1) % 9 === 5),
                'border-r border-r-stone-300': ((index - 1) % 9 !== 2 && (index - 1) % 9 !== 5 && (index - 1) % 9 !== 8),
                'border-b-2 border-b-stone-900': (Math.floor((index - 1) / 9) === 2 || Math.floor((index - 1) / 9) === 5),
                'border-b border-b-stone-300': (Math.floor((index - 1) / 9) !== 2 && Math.floor((index - 1) / 9) !== 5 && Math.floor((index - 1) / 9) !== 8),
                'bg-amber-100/90 ring-2 ring-inset ring-stone-900': selectedIndex === (index - 1),
                'bg-red-100/85': conflicts().has(index - 1) && selectedIndex !== (index - 1),
                'bg-amber-200/80 ring-2 ring-inset ring-amber-700': isHintTarget(index - 1),
                'bg-amber-100/55': isHintHighlighted(index - 1) && selectedIndex !== (index - 1),
                'bg-blue-100/75': isSameDigit(index - 1) && !conflicts().has(index - 1) && selectedIndex !== (index - 1),
                'bg-[#ebe4d3]': isPeer(index - 1) && !isSameDigit(index - 1) && !conflicts().has(index - 1) && !isHintTarget(index - 1) && !isHintHighlighted(index - 1) && selectedIndex !== (index - 1),
                'bg-[#f4efe3]/80': isGiven(index - 1) && selectedIndex !== (index - 1) && !isPeer(index - 1) && !isSameDigit(index - 1) && !conflicts().has(index - 1) && !isHintHighlighted(index - 1),
            }"
            class="relative flex select-none items-center justify-center transition-colors duration-75 focus:outline-none"
        >
            <template x-if="!paused && cells[index - 1] !== 0">
                <span
                    class="text-xl tabular-nums sm:text-2xl"
                    :class="{
                        'font-serif font-bold text-stone-950': isGiven(index - 1) && !conflicts().has(index - 1),
                        'font-sans font-semibold text-blue-800': !isGiven(index - 1) && !conflicts().has(index - 1),
                        'font-bold text-red-700': conflicts().has(index - 1),
                    }"
                    x-text="cells[index - 1]"
                ></span>
            </template>

            <template x-if="!paused && cells[index - 1] === 0 && notes[index - 1] && notes[index - 1].length > 0">
                <div class="grid h-full w-full grid-cols-3 grid-rows-3 p-0.5 text-[9px] leading-none sm:text-[11px]">
                    <template x-for="d in 9" :key="d">
                        <span
                            class="flex items-center justify-center font-medium tabular-nums"
                            :class="notes[index - 1].includes(d)
                                ? (cells[selectedIndex] === d && helpers.highlightSameDigits ? 'font-bold text-blue-800' : 'text-stone-500')
                                : 'text-transparent'"
                            x-text="d"
                        ></span>
                    </template>
                </div>
            </template>
        </button>
    </template>
</div>
