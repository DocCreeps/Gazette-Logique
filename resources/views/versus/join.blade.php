<x-layouts::app title="Rejoindre une room Versus">
    <div class="mx-auto max-w-xl space-y-5">
        <a href="{{ route('versus.index') }}" class="text-xs font-semibold uppercase tracking-wider text-amber-950 hover:underline">← Toutes les rooms</a>

        <section class="border-y-2 border-stone-900 bg-[#fcf9f2] p-6 sm:p-8">
            <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-stone-500">Invitation Versus</p>
            <h1 class="mt-2 font-serif text-3xl font-bold text-stone-950">Room {{ $room['code'] }}</h1>
            <p class="mt-2 text-sm text-stone-700">{{ $room['visibility'] === 'public' ? 'Publique' : 'Privée' }} · Grille {{ \Domain\Shared\ValueObjects\Difficulty::from($room['difficulty'])->label() }} · {{ count($state['players']) }}/{{ $room['max_players'] }} joueurs · {{ $room['allow_hints'] ? 'premier indice après '.($room['hint_delay_seconds'] ?? 60).' s' : 'sans indice' }}</p>
            <p class="mt-2 text-xs text-stone-500">Les options de confort sont définies par l’hôte et appliquées à tous les joueurs.</p>

            @if ($room['status'] !== 'waiting')
                <div class="mt-6 border-l-4 border-amber-700 bg-amber-50 p-4 text-sm text-amber-950">La partie a déjà commencé. L’hôte peut partager une nouvelle room pour lancer un autre défi.</div>
            @elseif (count($state['players']) >= $room['max_players'])
                <div class="mt-6 border-l-4 border-amber-700 bg-amber-50 p-4 text-sm text-amber-950">Cette room est complète.</div>
            @else
                @if ($errors->any())
                    <div class="mt-5 space-y-1 border-l-4 border-red-700 bg-red-50 p-3 text-sm text-red-900">
                        @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                    </div>
                @endif
                <form method="POST" action="{{ route('versus.join', $room['code']) }}" class="mt-6 space-y-4">
                    @csrf
                    <label class="block space-y-1.5 text-sm font-medium text-stone-800">
                        <span>Choisissez votre pseudo</span>
                        <input name="nickname" value="{{ old('nickname') }}" required minlength="2" maxlength="24" autocomplete="nickname" autofocus placeholder="Ex. Alex" class="w-full border border-stone-400 bg-white px-3 py-2.5 outline-none focus:border-stone-900 focus:ring-1 focus:ring-stone-900">
                    </label>
                    <button class="border border-stone-900 bg-stone-900 px-5 py-3 text-xs font-bold uppercase tracking-wider text-[#faf6ed] hover:bg-stone-800">Rejoindre la room →</button>
                </form>
            @endif
        </section>

        @if (count($state['players']) > 0)
            <section class="border border-stone-300 bg-[#fcf9f2] p-5 sm:p-6">
                <details @if ($errors->has('resume')) open @endif>
                    <summary class="cursor-pointer text-[11px] font-semibold uppercase tracking-wider text-stone-600">Déjà dans cette partie ? Reprendre ma place</summary>
                    <p class="mt-3 text-xs leading-relaxed text-stone-600">Changement d’appareil ou cookies effacés : saisissez votre pseudo et le code de reprise affiché dans la room sur votre ancien appareil. Votre progression est conservée.</p>
                    @if ($errors->has('resume'))
                        <p class="mt-3 border-l-4 border-red-700 bg-red-50 p-3 text-sm text-red-900">{{ $errors->first('resume') }}</p>
                    @endif
                    <form method="POST" action="{{ route('versus.resume', $room['code']) }}" class="mt-4 space-y-3">
                        @csrf
                        <input name="nickname" required minlength="2" maxlength="24" placeholder="Votre pseudo" aria-label="Votre pseudo" class="w-full border border-stone-400 bg-white px-3 py-2.5 outline-none focus:border-stone-900 focus:ring-1 focus:ring-stone-900">
                        <input name="resume_code" required maxlength="20" placeholder="Code de reprise (XXXX-XXXX)" aria-label="Code de reprise" autocomplete="off" class="w-full border border-stone-400 bg-white px-3 py-2.5 font-mono uppercase tracking-widest outline-none focus:border-stone-900 focus:ring-1 focus:ring-stone-900">
                        <button class="border border-stone-900 bg-white px-5 py-2.5 text-xs font-bold uppercase tracking-wider text-stone-900 hover:bg-stone-100">Reprendre ma place</button>
                    </form>
                </details>
            </section>
        @endif
    </div>
</x-layouts::app>
