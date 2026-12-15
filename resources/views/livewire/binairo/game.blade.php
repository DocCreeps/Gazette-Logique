<div
    x-data="binairoGame({
        puzzle: @js($puzzle),
        solution: @js($solution),
        size: @js($size),
        sizeLabel: @js($sizeLabel),
        difficulty: @js($difficulty),
        difficultyLabel: @js($difficultyLabel),
        daily: @js($dailyMode ? ['date' => now()->toDateString(), 'mode' => 'binairo'] : null),
        cluesCount: @js($cluesCount),
        maxHints: @js($maxHints),
        hintsUsed: @js($hintsUsed),
        rechargeSeconds: @js(\App\Livewire\Binairo\Game::HINT_RECHARGE_SECONDS),
        rechargePlacements: @js(\App\Livewire\Binairo\Game::HINT_RECHARGE_PLACEMENTS),
        challenge: @js($challenge),
        number: @js($number),
        refUrl: @js($reference ? route('binairo.grid', $reference) : null),
        homeUrl: @js(route('home')),
    })"
    x-on:binairo-game-loaded.window="loadGameData($event.detail)"
    x-on:binairo-hint-received.window="applyHint($event.detail)"
    x-on:keydown.window="handleKeydown($event)"
    class="space-y-5"
>
    {{-- En-tête éditorial : sélection de taille & difficulté --}}
    @include('livewire.binairo.partials.header')

    @include('livewire.partials.grid-number-bar', ['label' => 'Seed de grille', 'numberExpression' => "'#' + number"])

    @include('livewire.partials.error-alert')

    <div class="grid gap-6 lg:grid-cols-[minmax(0,530px)_1fr] lg:items-start">
        {{-- Colonne gauche : méta-barre + grille N×N --}}
        @include('livewire.binairo.partials.board')

        {{-- Colonne droite : Outils, Pavé 0/1, Indices & Options de confort --}}
        @include('livewire.binairo.partials.sidebar')
    </div>
</div>
