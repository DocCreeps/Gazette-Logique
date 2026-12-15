<div
    x-data="sudokuGame({
        puzzle: @js($puzzle),
        solution: @js($solution),
        difficulty: @js($difficulty),
        difficultyLabel: @js($difficultyLabel),
        daily: @js($dailyMode ? ['date' => now()->toDateString(), 'mode' => 'sudoku'] : null),
        cluesCount: @js($cluesCount),
        maxHints: @js($maxHints),
        hintsUsed: @js($hintsUsed),
        rechargeSeconds: @js(\App\Livewire\Sudoku\Game::HINT_RECHARGE_SECONDS),
        rechargePlacements: @js(\App\Livewire\Sudoku\Game::HINT_RECHARGE_PLACEMENTS),
        challenge: @js($challenge),
        number: @js($number),
        refUrl: @js($reference ? route('sudoku.grid', $reference) : null),
        homeUrl: @js(route('home')),
    })"
    x-on:sudoku-game-loaded.window="loadGameData($event.detail)"
    x-on:sudoku-hint-received.window="applyHint($event.detail)"
    x-on:keydown.window="handleKeydown($event)"
    class="space-y-5"
>
    {{-- En-tête éditorial & choix de difficulté --}}
    @include('livewire.sudoku.partials.header')

    @include('livewire.partials.grid-number-bar', ['label' => 'Numéro de grille', 'numberExpression' => "'#' + String(number).padStart(6, '0')"])

    @include('livewire.partials.error-alert')

    <div class="grid gap-6 lg:grid-cols-[minmax(0,530px)_1fr] lg:items-start">
        {{-- Colonne gauche : méta-barre + grille papier 9x9 --}}
        @include('livewire.sudoku.partials.board')

        {{-- Colonne droite : Outils, Pavé, Indices progressifs & Options de confort --}}
        @include('livewire.sudoku.partials.sidebar')
    </div>
</div>
