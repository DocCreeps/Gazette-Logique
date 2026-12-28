<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'La Gazette Logique — Jeux de logique' }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="flex min-h-screen flex-col bg-[#f1ecdf] text-stone-900 antialiased selection:bg-amber-200 selection:text-stone-950">
    <header class="border-b-2 border-stone-950 bg-[#fbf8f0]">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            {{-- Bandeau supérieur façon presse --}}
            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 border-b border-stone-300 gz-dateline py-2 text-[10px] font-semibold uppercase tracking-[0.18em] text-stone-600">
                <span>Le cahier des jeux</span>
                <span>{{ now()->locale('fr')->translatedFormat('l j F Y') }}</span>
                <span class="hidden sm:inline">Sudoku · Binairo · Défis</span>
            </div>

            {{-- Titre du journal + navigation --}}
            <div class="flex flex-col items-center justify-between gz-masthead gap-4 py-5 md:flex-row md:gap-8">
                <a href="{{ route('home') }}" wire:navigate class="group text-center md:text-left">
                    <span class="block font-serif text-3xl font-bold leading-none tracking-[-0.04em] text-stone-950 sm:text-4xl">
                        La Gazette Logique
                    </span>
                    <span class="gz-tagline mt-2 block text-[10px] font-semibold uppercase tracking-[0.2em] text-stone-600">
                        Des jeux de logique, à votre rythme
                    </span>
                </a>

                <nav aria-label="Navigation principale" class="gz-nav flex flex-wrap items-center justify-center gap-x-1 gap-y-1 border-y border-stone-300 py-1 md:border-0 md:py-0">
                    <a
                        href="{{ route('sudoku.game') }}"
                        wire:navigate
                        @class([
                            'border-b-2 px-3 py-2 text-[11px] font-semibold uppercase tracking-[0.12em] transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-stone-900',
                            'border-stone-950 text-stone-950' => request()->routeIs('sudoku.*'),
                            'border-transparent text-stone-600 hover:border-stone-400 hover:text-stone-950' => ! request()->routeIs('sudoku.*'),
                        ])
                    >
                        Sudoku
                    </a>

                    <a
                        href="{{ route('binairo.game') }}"
                        wire:navigate
                        @class([
                            'border-b-2 px-3 py-2 text-[11px] font-semibold uppercase tracking-[0.12em] transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-stone-900',
                            'border-stone-950 text-stone-950' => request()->routeIs('binairo.*'),
                            'border-transparent text-stone-600 hover:border-stone-400 hover:text-stone-950' => ! request()->routeIs('binairo.*'),
                        ])
                    >
                        Binairo
                    </a>

                    <a
                        href="{{ route('solver') }}"
                        wire:navigate
                        @class([
                            'border-b-2 px-3 py-2 text-[11px] font-semibold uppercase tracking-[0.12em] transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-stone-900',
                            'border-stone-950 text-stone-950' => request()->routeIs('solver'),
                            'border-transparent text-stone-600 hover:border-stone-400 hover:text-stone-950' => ! request()->routeIs('solver'),
                        ])
                    >
                        Solveurs
                    </a>

                    <a
                        href="{{ route('versus.index') }}"
                        wire:navigate
                        @class([
                            'border-b-2 px-3 py-2 text-[11px] font-semibold uppercase tracking-[0.12em] transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-800',
                            'border-amber-800 text-amber-950' => request()->routeIs('versus.*'),
                            'border-transparent text-stone-600 hover:border-amber-600 hover:text-amber-950' => ! request()->routeIs('versus.*'),
                        ])
                    >
                        Versus
                    </a>

                    <a
                        href="{{ route('stats') }}"
                        wire:navigate
                        @class([
                            'border-b-2 px-3 py-2 text-[11px] font-semibold uppercase tracking-[0.12em] transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-stone-900',
                            'border-stone-950 text-stone-950' => request()->routeIs('stats'),
                            'border-transparent text-stone-600 hover:border-stone-400 hover:text-stone-950' => ! request()->routeIs('stats'),
                        ])
                    >
                        Statistiques
                    </a>
                </nav>
            </div>
        </div>
    </header>

    <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-6 sm:px-6 sm:py-8">
        {{ $slot }}
    </main>

    @livewireScripts

    <footer class="mt-auto border-t border-stone-400 bg-[#fbf8f0]">
        <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-1 px-4 py-4 text-[10px] font-medium uppercase tracking-[0.15em] text-stone-500 sm:flex-row sm:px-6">
            <span>La Gazette Logique</span>
            <span>Sudoku · Binairo · Jeux de logique</span>
            <nav aria-label="Informations légales" class="flex gap-4">
                <a href="{{ route('legal.mentions') }}" wire:navigate class="underline-offset-4 hover:text-stone-950 hover:underline">Mentions légales</a>
                <a href="{{ route('legal.privacy') }}" wire:navigate class="underline-offset-4 hover:text-stone-950 hover:underline">Confidentialité</a>
            </nav>
        </div>
        <p class="mx-auto max-w-6xl border-t border-stone-300 px-4 py-3 text-center text-xs text-stone-600 sm:px-6">
            © 2026 · Ce site a été fait par
            @if (config('gazette.author_url'))
                <a href="{{ config('gazette.author_url') }}" target="_blank" rel="noopener" class="font-semibold underline underline-offset-4 hover:text-stone-950">Dorian Vericel</a>
            @else
                <span class="font-semibold">Dorian Vericel</span>
            @endif
        </p>
    </footer>
</body>
</html>
