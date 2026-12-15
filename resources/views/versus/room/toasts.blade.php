<div x-show="versusToasts.length > 0" x-cloak aria-live="polite" aria-relevant="additions" class="pointer-events-none fixed right-4 top-4 z-[100] flex w-[calc(100vw-2rem)] max-w-sm flex-col items-end gap-2">
    <template x-for="notification in versusToasts" :key="notification.id">
        <div role="status" x-transition class="pointer-events-auto flex w-full items-start gap-3 border bg-[#fcf9f2] px-4 py-3 shadow-lg" :class="{
            'border-sky-700': notification.type === 'row',
            'border-violet-700': notification.type === 'column',
            'border-amber-800': notification.type === 'box',
            'border-emerald-800': notification.type === 'finished',
        }">
            <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-xs font-bold" :class="{
                'bg-sky-100 text-sky-900': notification.type === 'row',
                'bg-violet-100 text-violet-900': notification.type === 'column',
                'bg-amber-100 text-amber-900': notification.type === 'box',
                'bg-emerald-100 text-emerald-900': notification.type === 'finished',
            }" x-text="notification.type === 'row' ? '↔' : (notification.type === 'column' ? '↕' : (notification.type === 'box' ? '▦' : '✓'))"></span>
            <p class="flex-1 text-sm leading-relaxed text-stone-800" x-text="notification.message"></p>
            <button type="button" @click="dismissVersusToast(notification.id)" aria-label="Fermer la notification" class="text-lg leading-none text-stone-500 hover:text-stone-950">×</button>
        </div>
    </template>
</div>
