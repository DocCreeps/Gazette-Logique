<x-layouts::app title="Statistiques — La Gazette Logique">
    <div x-data="gameStatistics()" class="flex flex-col gap-6">
        @include('stats.partials.header')

        @include('stats._grid-summary')

        @include('stats.partials.empty')

        <template x-if="records.length > 0">
            <div class="space-y-6">
                @include('stats.partials.overview')

                @include('stats.partials.modes')

                @include('stats.partials.difficulties')

                @include('stats.partials.versus')

                @include('stats.partials.challenges')

                <p class="text-center text-[11px] leading-relaxed text-stone-600">Ces statistiques sont personnelles à ce navigateur. Elles sont conservées sur cet appareil et ne sont pas synchronisées entre appareils.</p>
            </div>
        </template>

    </div>
</x-layouts::app>
