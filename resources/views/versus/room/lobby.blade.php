<section x-show="versusStatus === 'waiting'" x-cloak class="grid gap-5 lg:grid-cols-[minmax(0,1.3fr)_minmax(250px,0.7fr)]">
    <div class="border border-stone-300 bg-[#fcf9f2] p-5 sm:p-6">
        <div class="flex items-start justify-between gap-4">
            <div><p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-stone-500">Salle d’attente</p><h2 class="mt-1 font-serif text-2xl font-bold">Joueurs dans la room</h2></div>
            <span class="border border-stone-300 bg-white px-2.5 py-1 font-mono text-sm font-bold text-stone-700" x-text="versusPlayers.length + '/{{ $room['max_players'] }} joueurs'">{{ count($state['players']) }}/{{ $room['max_players'] }} joueurs</span>
        </div>
        <p class="mt-2 text-sm leading-relaxed text-stone-600">Signalez que vous êtes prêt·e. L’hôte peut lancer la partie dès qu’au moins deux joueurs sont présents.</p>
        <ul x-show="versusPlayers.length === 0" class="mt-5 space-y-2">
            @foreach ($state['players'] as $waitingPlayer)
                <li class="flex flex-wrap items-center justify-between gap-3 border border-stone-300 bg-white p-3 text-sm">
                    <span class="flex min-w-0 flex-wrap items-center gap-2.5 font-semibold text-stone-900">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-stone-200 font-serif text-sm font-bold text-stone-700">{{ mb_strtoupper(mb_substr($waitingPlayer['nickname'], 0, 1)) }}</span>
                        <span>{{ $waitingPlayer['nickname'] }}</span>
                        @if ($waitingPlayer['isHost']) <span class="border border-amber-700 bg-amber-50 px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wider text-amber-900">Hôte</span>@endif
                        @if ($waitingPlayer['id'] === $player['id'] && ! $waitingPlayer['isHost'] && ! $waitingPlayer['isReady'])
                            <form method="POST" action="{{ route('versus.ready', $room['code']) }}" @submit.prevent="markVersusReady()">
                                @csrf
                                <button type="submit" class="border border-emerald-900 bg-emerald-900 px-2.5 py-1.5 text-[10px] font-bold uppercase tracking-wider text-white hover:bg-emerald-800">Prêt·e ✓</button>
                            </form>
                        @elseif ($waitingPlayer['id'] === $player['id'] && $waitingPlayer['isReady'])
                            <span class="border border-emerald-700 bg-emerald-50 px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-emerald-900">Prêt·e ✓</span>
                        @endif
                    </span>
                    @if ($waitingPlayer['id'] !== $player['id'])
                        <span @class(['border px-2 py-1 text-[10px] font-bold uppercase tracking-wider', 'border-emerald-700 bg-emerald-50 text-emerald-900' => $waitingPlayer['isReady'], 'border-stone-300 bg-stone-50 text-stone-600' => ! $waitingPlayer['isReady']])>{{ $waitingPlayer['isReady'] ? 'Prêt·e ✓' : 'En attente' }}</span>
                    @endif
                </li>
            @endforeach
        </ul>
        <ul x-show="versusPlayers.length > 0" class="mt-5 space-y-2">
            <template x-for="item in versusPlayers" :key="item.id">
                <li class="flex flex-wrap items-center justify-between gap-3 border border-stone-300 bg-white p-3 text-sm">
                    <span class="flex min-w-0 flex-wrap items-center gap-2.5 font-semibold text-stone-900">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-stone-200 font-serif text-sm font-bold text-stone-700" x-text="item.nickname.slice(0, 1).toUpperCase()"></span>
                        <span x-text="item.nickname"></span>
                        <span x-show="item.isHost" class="border border-amber-700 bg-amber-50 px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wider text-amber-900">Hôte</span>
                        <span x-show="!item.connected && item.id !== versus.playerId" x-cloak class="border border-stone-300 bg-stone-100 px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wider text-stone-500">hors ligne</span>
                        <form x-show="item.id === versus.playerId && !item.isHost && !item.isReady" method="POST" action="{{ route('versus.ready', $room['code']) }}" @submit.prevent="markVersusReady()">
                            @csrf
                            <button type="submit" class="border border-emerald-900 bg-emerald-900 px-2.5 py-1.5 text-[10px] font-bold uppercase tracking-wider text-white hover:bg-emerald-800">Prêt·e ✓</button>
                        </form>
                        <span x-show="item.id === versus.playerId && item.isReady" class="border border-emerald-700 bg-emerald-50 px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-emerald-900">Prêt·e ✓</span>
                    </span>
                    <span x-show="item.id !== versus.playerId" class="border px-2 py-1 text-[10px] font-bold uppercase tracking-wider" :class="item.isReady ? 'border-emerald-700 bg-emerald-50 text-emerald-900' : 'border-stone-300 bg-stone-50 text-stone-600'" x-text="item.isReady ? 'Prêt·e ✓' : 'En attente'"></span>
                </li>
            </template>
        </ul>
        <div class="mt-5 flex flex-wrap items-center gap-2">
            <form x-show="isVersusHost()" x-cloak method="POST" action="{{ route('versus.start', $room['code']) }}" @submit.prevent="startVersus()">
                @csrf
                <button type="submit" :disabled="versusPlayers.length < 2" class="border border-stone-900 bg-stone-900 px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-[#faf6ed] hover:bg-stone-800 disabled:cursor-not-allowed disabled:border-stone-300 disabled:bg-stone-200 disabled:text-stone-500">Commencer la partie</button>
            </form>
            <span class="self-center text-xs text-stone-500" x-show="versusPlayers.length < 2">Invitez au moins un joueur pour commencer.</span>
        </div>
    </div>

    <aside class="border border-stone-300 bg-white p-5">
        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-stone-500">Règles de la manche</p>
        <ul class="mt-3 space-y-2 text-sm leading-relaxed text-stone-700">
            <li>• La même grille {{ $isBinairo ? 'Binairo '.$room['size_label'] : 'Sudoku 9×9' }} pour chaque joueur.</li>
            <li>• Le chrono part au même moment pour toute la room.</li>
            <li>• Le classement compare les résolutions, la progression et les erreurs.</li>
            <li>• Chaque nouvelle saisie en erreur est comptée, même après correction{{ $room['helpers']['checkAgainstSolution'] ? ' ; la solution sert de référence' : ' ; seules les règles du jeu sont vérifiées' }}.</li>
            <li>• Les réglages de confort sont définis par l’hôte et communs à tous.</li>
            <li>• Les annotations au crayon restent personnelles.</li>
            <li>• Les modifications sont vérifiées par le serveur.</li>
        </ul>
    </aside>
</section>
