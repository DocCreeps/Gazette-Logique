<x-layouts::app title="Room {{ $room['code'] }} — Versus">
    <div
        x-data="{{ $isBinairo ? 'binairoGame' : 'sudokuGame' }}($el.dataset.game)"
        data-game="{{ json_encode([
            'puzzle' => $room['puzzle'], 'solution' => $blankSolution, 'difficulty' => $room['difficulty'],
            'difficultyLabel' => \Domain\Shared\ValueObjects\Difficulty::from($room['difficulty'])->label(),
            'cluesCount' => $cluesCount, 'size' => $gridSize, 'sizeLabel' => $room['size_label'] ?? '9×9',
            'maxHints' => 2, 'hintsUsed' => $player['hints_used'],
            'rechargeSeconds' => 60, 'rechargePlacements' => 6, 'versus' => $versusConfig,
        ], JSON_THROW_ON_ERROR) }}"
        x-on:keydown.window="handleKeydown($event)"
        class="space-y-5"
    >
        @include('versus.room.toasts')

        @include('versus.room.header')

        <details class="border border-stone-300 bg-[#fcf9f2] px-4 py-2.5 text-sm text-stone-700">
            <summary class="cursor-pointer text-[11px] font-semibold uppercase tracking-wider text-stone-600">Changer d’appareil ou perdu la connexion ?</summary>
            <div class="mt-2 space-y-1.5 text-xs leading-relaxed">
                <p>Votre progression est conservée. Depuis un autre navigateur, ouvrez le lien de la room, puis « Reprendre ma place » avec votre pseudo <strong>{{ $player['nickname'] }}</strong> et ce code :</p>
                <p><code data-resume-code class="select-all border border-stone-400 bg-white px-2 py-1 font-mono text-sm font-bold tracking-widest text-stone-950">{{ $resumeCode }}</code></p>
                <p class="text-stone-500">Gardez-le pour vous : il donne accès à votre place. Le reprendre ailleurs déconnecte cet appareil.</p>
            </div>
        </details>

        <p x-show="versusOffline" x-cloak role="status" class="border-l-4 border-amber-700 bg-amber-50 px-4 py-3 text-sm text-amber-950">Connexion perdue — reconnexion en cours. Vos coups sont conservés et seront renvoyés dès que le réseau revient.</p>

        @if ($errors->has('room'))
            <p class="border-l-4 border-amber-700 bg-amber-50 px-4 py-3 text-sm text-amber-950">{{ $errors->first('room') }}</p>
        @endif

        <p x-show="versusSyncError" x-cloak x-text="versusSyncError" class="border-l-4 border-amber-700 bg-amber-50 px-4 py-3 text-sm text-amber-950"></p>

        @include('versus.room.lobby')

        @include('versus.room.match')
    </div>
</x-layouts::app>
