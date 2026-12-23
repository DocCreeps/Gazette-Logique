<section class="grid gap-4 border-y-2 border-stone-900 bg-[#fcf9f2] p-4 sm:p-5 lg:grid-cols-[minmax(0,1fr)_minmax(340px,0.9fr)] lg:items-center">
    <div>
        <div class="flex flex-wrap items-center gap-2">
            <h1 class="font-serif text-2xl font-bold text-stone-950 sm:text-3xl">Versus</h1>
            <span class="border border-stone-800 bg-white px-2 py-0.5 font-mono text-xs font-bold">{{ $room['code'] }}</span>
            <span class="border border-amber-800 bg-amber-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-amber-950">{{ $room['visibility'] === 'public' ? 'Publique' : 'Privée' }}</span>
            <span data-versus-room-status class="border border-amber-800 bg-amber-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-amber-950" x-text="versusStatus === 'waiting' ? 'En attente' : (versusStatus === 'playing' ? 'En cours' : 'Terminée')">En attente</span>
        </div>
        <p class="mt-1 text-xs text-stone-600">{{ $isBinairo ? 'Binairo '.$room['size_label'] : 'Sudoku 9×9' }} · {{ \Domain\Shared\ValueObjects\Difficulty::from($room['difficulty'])->label() }} · {{ $room['allow_hints'] ? '2 indices par joueur · premier après '.($room['hint_delay_seconds'] ?? 60).' s' : 'indices désactivés' }} · Partie de {{ $player['nickname'] }}</p>
    </div>
    <div x-show="versusStatus === 'waiting'" x-cloak class="space-y-2">
        <label for="versus-invite-link" class="block text-[10px] font-semibold uppercase tracking-wider text-stone-500">Lien pour inviter des joueurs</label>
        <div class="flex min-w-0 flex-col gap-2 sm:flex-row">
            <input id="versus-invite-link" data-versus-invite readonly value="{{ route('versus.room', $room['code']) }}" class="min-w-0 flex-1 border border-stone-400 bg-white px-2.5 py-2 font-mono text-xs text-stone-700 focus:border-stone-900 focus:outline-none">
            <button type="button" data-copy-room-link class="shrink-0 border border-stone-800 bg-amber-50 px-3 py-2 text-xs font-bold uppercase tracking-wider text-stone-900 transition hover:bg-amber-100 focus:outline-none focus:ring-2 focus:ring-amber-700 focus:ring-offset-2"><span data-copy-label>Copier le lien</span></button>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="text-[10px] text-stone-500">{{ $room['visibility'] === 'public' ? 'Room publique' : 'Room privée · lien réservé aux invités' }}</span>
            <a href="{{ route('versus.index') }}" class="border border-stone-400 bg-white px-3 py-1.5 text-[10px] font-semibold uppercase tracking-wider text-stone-700 hover:border-stone-900">Nouvelle room</a>
        </div>
    </div>
</section>
