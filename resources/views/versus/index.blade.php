<x-layouts::app title="Versus — La Gazette Logique">
    <div class="mx-auto max-w-6xl space-y-6">
        <section class="border-y-2 border-stone-900 bg-[#fcf9f2] px-6 py-7 sm:px-9">
            <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-amber-900">Défi multijoueur · temps réel</p>
            <h1 class="mt-2 font-serif text-3xl font-bold text-stone-950 sm:text-4xl">Versus</h1>
            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-stone-700">Créez une room publique ou privée et jouez sur la même grille. La progression, les erreurs, le temps et les indices alimentent le classement en direct.</p>
        </section>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1.15fr)_minmax(320px,0.85fr)] lg:items-start">
            <div class="space-y-5">
                <section class="border border-stone-300 bg-[#fcf9f2] p-5 sm:p-7">
                    <h2 class="font-serif text-xl font-bold text-stone-950">Créer une room</h2>
                    <p class="mt-1 text-sm text-stone-600">Choisissez le mode et la difficulté ; les réglages avancés sont facultatifs.</p>

                    @php
                        $sudokuHelperOptions = [
                            ['key' => 'autoNotes', 'title' => 'Auto-notes', 'description' => 'Calculer automatiquement les candidats possibles.', 'default' => false],
                            ['key' => 'autoRemoveNotes', 'title' => 'Effacement automatique des notes', 'description' => 'Retirer les notes qui deviennent impossibles.', 'default' => true],
                            ['key' => 'highlightPeers', 'title' => 'Surbrillance des cases liées', 'description' => 'Mettre en évidence ligne, colonne et carré.', 'default' => true],
                            ['key' => 'highlightSameDigits', 'title' => 'Chiffres identiques', 'description' => 'Repérer les mêmes chiffres dans la grille.', 'default' => true],
                            ['key' => 'showConflicts', 'title' => 'Signaler les doublons', 'description' => 'Marquer les conflits selon les règles Sudoku.', 'default' => true],
                            ['key' => 'checkAgainstSolution', 'title' => 'Vérifier avec la solution', 'description' => 'Compter comme erreur chaque saisie différente de la solution.', 'default' => false],
                            ['key' => 'showMistakes', 'title' => 'Afficher le compteur d’erreurs', 'description' => 'Afficher le nombre d’erreurs saisies au-dessus de la grille.', 'default' => true],
                            ['key' => 'showTimer', 'title' => 'Afficher le chronomètre', 'description' => 'Afficher le temps personnel et celui du classement.', 'default' => true],
                        ];
                        $binairoHelperOptions = [
                            ['key' => 'highlightLine', 'title' => 'Surbrillance de ligne', 'description' => 'Mettre en évidence la ligne et la colonne sélectionnées.', 'default' => true],
                            ['key' => 'showLineBalances', 'title' => 'Équilibre des lignes', 'description' => 'Afficher le nombre de 0 et de 1 dans la ligne et la colonne.', 'default' => true],
                            ['key' => 'showConflicts', 'title' => 'Signaler les conflits', 'description' => 'Marquer les triples, déséquilibres et lignes identiques.', 'default' => true],
                            ['key' => 'checkAgainstSolution', 'title' => 'Vérifier avec la solution', 'description' => 'Compter comme erreur chaque saisie différente de la solution.', 'default' => false],
                            ['key' => 'showMistakes', 'title' => 'Afficher le compteur d’erreurs', 'description' => 'Afficher le nombre d’erreurs saisies au-dessus de la grille.', 'default' => true],
                            ['key' => 'showTimer', 'title' => 'Afficher le chronomètre', 'description' => 'Afficher le temps personnel et celui du classement.', 'default' => true],
                        ];
                    @endphp

                    <form method="POST" action="{{ route('versus.create') }}" class="mt-6 space-y-5" x-data="{ selectedMode: @js(old('game_mode', 'sudoku')), roomOptionsOpen: false, allowHints: @js((bool) old('allow_hints', '1')) }">
                        @csrf

                        <div class="grid gap-4 sm:grid-cols-2">
                            <label class="space-y-1.5 text-sm font-medium text-stone-800">
                                <span>Votre pseudo</span>
                                <input name="nickname" value="{{ old('nickname') }}" required minlength="2" maxlength="24" autocomplete="nickname" placeholder="Ex. Camille" class="w-full border border-stone-400 bg-white px-3 py-2.5 text-sm outline-none focus:border-stone-900 focus:ring-1 focus:ring-stone-900">
                                @error('nickname')<span class="block text-xs text-red-700">{{ $message }}</span>@enderror
                            </label>

                            <label class="space-y-1.5 text-sm font-medium text-stone-800">
                                <span>Mode de jeu</span>
                                <select name="game_mode" x-model="selectedMode" required class="w-full border border-stone-400 bg-white px-3 py-2.5 text-sm outline-none focus:border-stone-900 focus:ring-1 focus:ring-stone-900">
                                    <option value="sudoku" @selected(old('game_mode', 'sudoku') === 'sudoku')>Sudoku</option>
                                    <option value="binairo" @selected(old('game_mode') === 'binairo')>Binairo</option>
                                </select>
                                @error('game_mode')<span class="block text-xs text-red-700">{{ $message }}</span>@enderror
                            </label>

                            <label class="space-y-1.5 text-sm font-medium text-stone-800 sm:col-span-2">
                                <span>Difficulté</span>
                                <select name="difficulty" required class="w-full border border-stone-400 bg-white px-3 py-2.5 text-sm outline-none focus:border-stone-900 focus:ring-1 focus:ring-stone-900">
                                    @foreach ($difficulties as $difficulty)
                                        <option value="{{ $difficulty->value }}" @selected(old('difficulty', 'medium') === $difficulty->value)>{{ $difficulty->label() }}</option>
                                    @endforeach
                                </select>
                                @error('difficulty')<span class="block text-xs text-red-700">{{ $message }}</span>@enderror
                            </label>

                            <label x-show="selectedMode === 'binairo'" x-cloak class="space-y-1.5 text-sm font-medium text-stone-800 sm:col-span-2">
                                <span>Taille de la grille</span>
                                <select name="binairo_size" :required="selectedMode === 'binairo'" class="w-full border border-stone-400 bg-white px-3 py-2.5 text-sm outline-none focus:border-stone-900 focus:ring-1 focus:ring-stone-900">
                                    @foreach ([6, 8, 10, 12] as $size)
                                        <option value="{{ $size }}" @selected((int) old('binairo_size', 6) === $size)>{{ $size }} × {{ $size }}</option>
                                    @endforeach
                                </select>
                                @error('binairo_size')<span class="block text-xs text-red-700">{{ $message }}</span>@enderror
                            </label>

                            <div class="grid gap-4 sm:col-span-2 sm:grid-cols-2">
                                <label class="space-y-1.5 text-sm font-medium text-stone-800">
                                    <span>Nombre de joueurs</span>
                                    <select name="max_players" class="w-full border border-stone-400 bg-white px-3 py-2.5 text-sm outline-none focus:border-stone-900 focus:ring-1 focus:ring-stone-900">
                                        @foreach ([2, 3, 4, 6, 8] as $count)
                                            <option value="{{ $count }}" @selected((int) old('max_players', 4) === $count)>{{ $count }} joueurs maximum</option>
                                        @endforeach
                                    </select>
                                    @error('max_players')<span class="block text-xs text-red-700">{{ $message }}</span>@enderror
                                </label>

                                <label class="space-y-1.5 text-sm font-medium text-stone-800">
                                    <span>Visibilité de la room</span>
                                    <select name="visibility" class="w-full border border-stone-400 bg-white px-3 py-2.5 text-sm outline-none focus:border-stone-900 focus:ring-1 focus:ring-stone-900">
                                        <option value="public" @selected(old('visibility', 'public') === 'public')>Publique · affichée dans le lobby</option>
                                        <option value="private" @selected(old('visibility') === 'private')>Privée · accessible par lien</option>
                                    </select>
                                    @error('visibility')<span class="block text-xs text-red-700">{{ $message }}</span>@enderror
                                </label>
                            </div>
                        </div>

                        <section class="border border-stone-300 bg-white">
                            <button type="button" @click="roomOptionsOpen = !roomOptionsOpen" class="flex w-full items-center justify-between gap-3 p-4 text-left">
                                <span>
                                    <strong class="block font-serif text-base text-stone-950">Options de la room</strong>
                                    <span class="mt-0.5 block text-xs text-stone-500">Délai avant indice et aides communes</span>
                                </span>
                                <span class="shrink-0 text-xs font-semibold uppercase tracking-wider text-stone-600" x-text="roomOptionsOpen ? 'Masquer ▲' : 'Afficher ▼'">Afficher ▼</span>
                            </button>

                            <div x-show="roomOptionsOpen" x-transition x-cloak class="space-y-4 border-t border-stone-300 p-4">
                                <label class="flex cursor-pointer items-start gap-3 border border-stone-300 bg-[#fcf9f2] p-3 text-sm text-stone-800">
                                    <input type="checkbox" name="allow_hints" value="1" x-model="allowHints" @checked(old('allow_hints', '1')) class="mt-0.5 h-4 w-4 accent-amber-800">
                                    <span><strong class="block font-semibold">Indices autorisés</strong><span class="text-xs text-stone-600">Deux indices maximum par joueur ; leur usage est visible au classement.</span></span>
                                </label>

                                <label x-show="allowHints" x-cloak class="block max-w-sm space-y-1.5 text-sm font-medium text-stone-800">
                                    <span>Délai avant le premier indice</span>
                                    <select name="hint_delay_seconds" class="w-full border border-stone-400 bg-white px-3 py-2.5 text-sm outline-none focus:border-stone-900 focus:ring-1 focus:ring-stone-900">
                                        <option value="0" @selected((int) old('hint_delay_seconds', 60) === 0)>Aucun délai</option>
                                        <option value="30" @selected((int) old('hint_delay_seconds', 60) === 30)>30 secondes</option>
                                        <option value="60" @selected((int) old('hint_delay_seconds', 60) === 60)>1 minute</option>
                                        <option value="120" @selected((int) old('hint_delay_seconds', 60) === 120)>2 minutes</option>
                                    </select>
                                    <span class="block text-xs font-normal leading-relaxed text-stone-600">Après ce délai, un autre indice se débloque toutes les 60 secondes ou 6 placements corrects.</span>
                                    @error('hint_delay_seconds')<span class="block text-xs text-red-700">{{ $message }}</span>@enderror
                                </label>

                                <fieldset class="border border-stone-300 bg-[#fcf9f2] p-3 sm:p-4">
                                    <legend class="px-1 font-serif text-base font-bold text-stone-950">Aides communes</legend>
                                    <p class="-mt-1 text-xs text-stone-600">Les mêmes réglages s’appliqueront à tous les participants.</p>
                                    <div class="mt-3 grid gap-2 sm:grid-cols-2">
                                        @foreach ($sudokuHelperOptions as $option)
                                            <label x-show="selectedMode === 'sudoku'" x-cloak class="flex cursor-pointer items-start justify-between gap-3 border border-stone-300 bg-white p-3">
                                                <span>
                                                    <strong class="block text-sm font-semibold text-stone-800">{{ $option['title'] }}</strong>
                                                    <span class="mt-0.5 block text-[11px] leading-relaxed text-stone-600">{{ $option['description'] }}</span>
                                                </span>
                                                <span class="shrink-0">
                                                    <input type="hidden" name="helpers[{{ $option['key'] }}]" value="0" :disabled="selectedMode !== 'sudoku'">
                                                    <input type="checkbox" name="helpers[{{ $option['key'] }}]" value="1" :disabled="selectedMode !== 'sudoku'" @checked((bool) old('helpers.'.$option['key'], $option['default'])) class="mt-0.5 h-4 w-4 accent-amber-800">
                                                </span>
                                            </label>
                                        @endforeach
                                        @foreach ($binairoHelperOptions as $option)
                                            <label x-show="selectedMode === 'binairo'" x-cloak class="flex cursor-pointer items-start justify-between gap-3 border border-stone-300 bg-white p-3">
                                                <span>
                                                    <strong class="block text-sm font-semibold text-stone-800">{{ $option['title'] }}</strong>
                                                    <span class="mt-0.5 block text-[11px] leading-relaxed text-stone-600">{{ $option['description'] }}</span>
                                                </span>
                                                <span class="shrink-0">
                                                    <input type="hidden" name="helpers[{{ $option['key'] }}]" value="0" :disabled="selectedMode !== 'binairo'">
                                                    <input type="checkbox" name="helpers[{{ $option['key'] }}]" value="1" :disabled="selectedMode !== 'binairo'" @checked((bool) old('helpers.'.$option['key'], $option['default'])) class="mt-0.5 h-4 w-4 accent-amber-800">
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                </fieldset>
                            </div>
                        </section>

                        @if ($errors->has('room'))<p class="text-sm text-red-700">{{ $errors->first('room') }}</p>@endif

                        <button type="submit" class="border border-stone-900 bg-stone-900 px-5 py-3 text-xs font-bold uppercase tracking-wider text-[#faf6ed] transition hover:bg-stone-800">Créer la room →</button>
                    </form>
                </section>

                <p class="text-center text-xs text-stone-500">Les rooms sont gardées temporairement dans le cache fichier et expirent après 24 h sans activité.</p>
            </div>

            <aside class="border border-stone-300 bg-[#fcf9f2] p-5 sm:p-6">
                <div class="flex flex-wrap items-end justify-between gap-2">
                    <div><p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-stone-500">Lobby public</p><h2 class="mt-1 font-serif text-xl font-bold text-stone-950">Rooms ouvertes</h2></div>
                    <span class="text-xs text-stone-500">{{ count($publicRooms) }} disponible{{ count($publicRooms) > 1 ? 's' : '' }}</span>
                </div>

                @forelse ($publicRooms as $publicRoom)
                    <article class="mt-4 flex flex-col gap-3 border border-stone-300 bg-white p-4">
                        <div>
                            <h3 class="font-serif font-bold text-stone-950">Room {{ $publicRoom['code'] }}</h3>
                            <p class="mt-1 text-xs text-stone-600">
                                {{ ($publicRoom['mode'] ?? 'sudoku') === 'binairo' ? 'Binairo '.$publicRoom['size_label'] : 'Sudoku' }}
                                · {{ \Domain\Shared\ValueObjects\Difficulty::from($publicRoom['difficulty'])->label() }}
                                · {{ count($publicRoom['players']) }}/{{ $publicRoom['max_players'] }} joueurs
                                · {{ $publicRoom['allow_hints'] ? 'indices autorisés · premier après '.($publicRoom['hint_delay_seconds'] ?? 60).' s' : 'sans indice' }}
                            </p>
                        </div>
                        <a href="{{ route('versus.room', $publicRoom['code']) }}" class="border border-stone-900 bg-stone-900 px-4 py-2 text-center text-xs font-bold uppercase tracking-wider text-white hover:bg-stone-800">Rejoindre →</a>
                    </article>
                @empty
                    <p class="mt-4 border-t border-stone-200 pt-4 text-sm text-stone-600">Aucune room publique ouverte pour l’instant. Créez la première ou rejoignez une room privée avec son lien.</p>
                @endforelse
            </aside>
        </div>
    </div>
</x-layouts::app>
