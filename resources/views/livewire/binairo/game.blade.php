<div
    x-data="binairoGame($el.dataset.game)"
    data-game="{{ json_encode([
        'puzzle' => $puzzle,
        'solution' => $solution,
        'size' => $size,
        'sizeLabel' => $sizeLabel,
        'difficulty' => $difficulty,
        'difficultyLabel' => $difficultyLabel,
        'daily' => $dailyMode ? ['date' => now()->toDateString(), 'mode' => 'binairo'] : null,
        'cluesCount' => $cluesCount,
        'maxHints' => $maxHints,
        'hintsUsed' => $hintsUsed,
        'rechargeSeconds' => \App\Livewire\Binairo\Game::HINT_RECHARGE_SECONDS,
        'rechargePlacements' => \App\Livewire\Binairo\Game::HINT_RECHARGE_PLACEMENTS,
        'challenge' => $challenge,
        'number' => $number,
        'refUrl' => $reference ? route('binairo.grid', $reference) : null,
        'homeUrl' => route('home'),
    ], JSON_THROW_ON_ERROR) }}"
    x-on:binairo-game-loaded.window="loadGameData($event.detail)"
    x-on:binairo-hint-received.window="applyHint($event.detail)"
    x-on:keydown.window="handleKeydown($event)"
    class="gz-game space-y-5"
>
    {{-- En-tête éditorial : sélection de taille & difficulté --}}
    @include('livewire.binairo.partials.header')

    @include('livewire.partials.grid-number-bar', ['label' => 'Seed de grille', 'numberExpression' => 'numberLabel()'])

    @include('livewire.partials.error-alert')

    <div class="grid gap-6 lg:grid-cols-[minmax(0,530px)_1fr] lg:items-start">
        {{-- Colonne gauche : méta-barre + grille N×N --}}
        @include('livewire.binairo.partials.board')

        {{-- Colonne droite : Outils, Pavé 0/1, Indices & Options de confort --}}
        @include('livewire.binairo.partials.sidebar')
    </div>
</div>
