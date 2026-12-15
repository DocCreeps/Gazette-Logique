# La Gazette Logique

Sudoku et Binairo (Takuzu) jouables en ligne, avec indices pédagogiques, solveurs pas à pas, défi du jour, mode Versus
(reprise de partie, revanche) et partage de résultats.
Stack : Laravel 13, Livewire 4, Alpine.js, Laravel Reverb / Echo, Tailwind CSS 4, Pest 5.

## Installation

```bash
composer setup          # dépendances, .env, clé, build front
composer dev            # serveur de développement
php artisan reverb:start   # (autre terminal) WebSocket temps réel pour le Versus
```

Les grilles sont **numérotées** et reproductibles (voir « Grilles numérotées » plus bas). Chaque nouvelle partie Binairo
obtient une seed aléatoire, puis génère sa grille directement à partir de celle-ci. La seed suffit à reproduire exactement
la même grille : aucune banque, base de données ou tâche Cron n'est nécessaire. Le Sudoku fonctionne également sans stockage.

Les rooms Versus, les limites de débit et les défis du jour vivent dans le **cache** Laravel (`CACHE_STORE`, ou
`GAZETTE_CACHE_STORE` pour le cibler seul). Le cache fichier (`file`) est configuré par défaut pour une instance unique ;
utilisez **Redis en production** (`CACHE_STORE=redis`, `CACHE_LIMITER=redis`) : plusieurs instances, compteurs de débit partagés, expiration
réelle des rooms. Les fichiers de cache expirés restent sur disque avec le cache fichier. `php artisan gazette:check` signale les réglages de production
faibles (cache fichier, proxies, Reverb) et échoue (code de sortie 1) sur un `APP_DEBUG` actif, un cookie de session non `Secure`, des sessions non chiffrées
ou des origines Reverb ouvertes à tous : lancez-le avant chaque déploiement (`php artisan gazette:check || exit 1`). Les sessions sont stockées dans des
fichiers (`SESSION_DRIVER=file`) ; en production `SESSION_SECURE_COOKIE` et `SESSION_ENCRYPT` valent `true` par défaut. Hors développement local, la CSP
limite `connect-src` à `'self'` et aux origines de `CSP_CONNECT_ORIGINS` (à renseigner si Reverb est sur un autre hôte ou port).

L'application ne gère pas de comptes et ne requiert aucune base de données. La file d'attente est synchrone
(`QUEUE_CONNECTION=sync`) et aucune donnée métier ou technique n'est stockée en SQL.

## Tests et qualité

```bash
composer test           # Pest (nécessite `npm run build` au moins une fois : les vues utilisent Vite)
composer analyse        # PHPStan (src + app)
composer test:js        # modules JavaScript (Node, sans dépendance)
npm run test:e2e        # parcours navigateur (installer Chromium une fois avec `npx playwright install chromium`)
composer lint           # Pint
composer analyse        # PHPStan niveau 6 sur src/ (les écarts historiques sont dans phpstan-baseline.neon)
```

Le projet ne dépend d'aucun outil d'environnement (Herd, Valet, Sail…) : un PHP 8.5 avec `mbstring`, `intl`, `pdo_sqlite` et `curl` suffit. Les scripts Composer fixent eux-mêmes `memory_limit` et neutralisent un éventuel `auto_prepend_file` du `php.ini` (les environnements qui préchargent un outil de dump, comme Herd, saturaient les 128 Mo par défaut).

La CI GitHub (`.github/workflows/ci.yml`) enchaîne Pint, PHPStan, `composer audit`, `npm audit`, Pest et les tests JS.
Les tests d'architecture (`tests/Arch`) garantissent que `Domain` ne dépend ni de Laravel ni des couches externes.

## Architecture

| Couche | Dossier | Rôle |
| --- | --- | --- |
| Domain | `src/Domain` | Règles pures : grilles, solveurs (avec budget de nœuds), générateurs reproductibles (`Randomizer`), numérotation (`GridReference`, `SudokuPuzzleLibrary`), indices, règles Versus : l'agrégat **`Room`** (avec `Player`, `RoomStatus`) porte toutes les règles et invariants d'une partie (rejoindre, démarrer, valider une grille, indices, présence, revanche) ; `VersusRules` et `ResumeCode` fournissent les calculs purs. Aucune dépendance à Laravel. |
| Application | `src/Application` | Cas d'usage et DTO : `StartSudokuGame`…, Versus découpé par responsabilité : `VersusRoomService` (lecture, création, rejoindre, reprise, prêt, démarrage), `VersusRoomGameplayService` (progression, indices), `VersusRoomPresenceService`, `VersusRematchService`, `VersusRoomOpener` (codes et jetons) ; `ResolveNumberedBinairoGame`, `CountValid*Placements`, `Challenge`, `DailyPuzzleStore`. |
| Infrastructure | `src/Infrastructure` | Rooms Versus (stockées sous forme de tableaux) et grilles Binairo générées (TTL 30 jours) dans le cache Laravel ; aucune persistance SQL. |
| UI | `app/Http`, `app/Livewire`, `resources` | Contrôleur Versus fin (validation, cookies ; débit via les limiteurs nommés `versus-*` de `App\Support\VersusRateLimits`), composants Livewire, Blade, Alpine (`resources/js`). |

Les composants Alpine de Sudoku et de Binairo partagent la gestion des parties, des solveurs, du clavier, des indices
et de l’historique dans `resources/js/shared/`. Les règles de grille propres à chaque jeu se trouvent dans
`resources/js/sudoku/grid.js` et `resources/js/binairo/grid.js`. Le mode Versus utilise `resources/js/versus-client.js`
et le partage de résultat utilise `resources/js/share-result.js`.

## Grilles numérotées

Chaque grille a un numéro permanent et une adresse : `/sudoku/grille/hard-48213`, `/binairo/grille/6-easy-123`. Ouvrir la même
adresse donne toujours la même grille (recharger la page la conserve), et le partage utilise ce lien court plutôt que la grille entière.

- **Sudoku : infini et instantané.** La grille n°N d'un niveau est une grille de base choisie par N parmi un catalogue figé
  (`src/Domain/Sudoku/Data/SudokuBases.php`, 24 par niveau) puis passée dans une symétrie des règles tirée de N : permutation des
  chiffres, des bandes, des lignes et colonnes de chaque bande, transposition. La solution reste unique et la difficulté identique,
  pour environ 1,2 billion de variantes par base. Rien n'est stocké.
- **Binairo : généré à partir de son seed.** Le seed est l'identité de la grille. Chaque nouvelle partie tire un seed
  aléatoire puis génère la grille (budget de 4 s). Ouvrir le même lien numéroté reproduit la même grille, sans lecture ni
  écriture en base. L'ouverture des liens numérotés est limitée en débit (5 générations par minute et par visiteur,
  60 par heure au total). Un grand format difficile (12×12 expert) peut dépasser le budget de génération ; dans ce cas,
  l'application affiche une erreur temporaire et le joueur peut réessayer.
- **Défi du jour.** Le jour fixe le niveau et le numéro (`DailyPuzzleStore`) : aucun stockage ni tâche planifiée, tous les serveurs
  calculent la même grille, et la solution reste côté serveur.
- **Compatibilité.** Les anciens liens `?grid=…` (grille complète) et `?defi=…` fonctionnent toujours.

**Le gel de la numérotation.** Le tirage est un SHA-256 en mode compteur, avec des algorithmes fixés (`SeededRandomizer`) ; des tests
« figés » (`NumberedGridsTest`) échouent si un numéro change de sens. Si le générateur, le catalogue de base ou la transformation
changent volontairement, incrémentez `GridReference::VERSION` : les anciens numéros désigneront alors d'autres grilles.
Modifier le catalogue de base (`src/Domain/Sudoku/Data/SudokuBases.php`) impose ce changement de version.

## Versus : reprise, revanche, partage

- **Reprise.** Le cookie du joueur survit au rechargement. Depuis un autre appareil (ou cookies effacés), la page de la
  room propose « Reprendre ma place » avec le pseudo et un **code de reprise** `XXXX-XXXX` affiché dans la room (HMAC de
  la room et du joueur, rien n'est stocké). Reprendre ailleurs déconnecte l'ancien appareil. La progression est conservée,
  les joueurs sans signal depuis 45 s apparaissent « hors ligne », et le client se resynchronise au retour du réseau.
- **Revanche.** Une fois la manche terminée, n'importe quel joueur lance la revanche : nouvelle grille, mêmes réglages ;
  chacun rejoint la nouvelle room en un clic (le premier arrivé en est l'hôte). Le code de la nouvelle room n'est jamais
  diffusé sur le canal public.
- **Partage.** À la fin d'une grille, le partage natif du navigateur est proposé ; une interface dédiée permet aussi de copier le lien
  ou de l'ouvrir sur WhatsApp, Facebook, X et LinkedIn. Pour une grille numérotée, le lien rouvre **la même grille** (adresse courte)
  avec le score à battre (`?defi=secondes-erreurs-indices-niveau`) ; la comparaison se fait sur le temps, puis les erreurs, puis les indices.
  Une grille personnalisée est partagée avec `?grid=…`. Les grilles du défi du jour partagent un lien vers la même grille quotidienne.

## Sécurité — règles à respecter

- Toute propriété Livewire publique est modifiable par le client : celles qui portent un état de jeu (solution, quotas d'indices, minuteur, résultats, défi) sont `#[Locked]`. Toute nouvelle propriété de ce type doit l'être aussi.
- La solution du défi du jour n'est jamais envoyée au navigateur (l'option « vérifier avec la solution » est alors indisponible). En jeu libre, elle l'est pour cette option. **En Versus, elle ne l'est jamais** : le serveur renvoie à chaque joueur ses seules cellules fautives (`mistakes`).
- Toute entrée utilisateur passe par `SudokuGrid::fromString` / `BinairoGrid::fromString` (taille bornée) ; les paramètres d'URL `grid` et `defi` sont validés strictement.
- Les actions coûteuses sont limitées en débit : ouverture des pages de jeu, grilles personnalisées, génération, résolution, indices (`ThrottlesActions`), et tous les endpoints Versus. Les solveurs ont un budget de nœuds : une grille pathologique renvoie « trop complexe » au lieu de saturer le CPU.
- **Derrière un reverse proxy**, renseignez `TRUSTED_PROXIES` (par défaut : boucle locale en production ; `private` couvre Docker, Kubernetes et la plupart des PaaS). Sans cela les limites par IP sont partagées entre tous les visiteurs. Le débit utilise le `RateLimiter` Laravel et le middleware `throttle` partout, y compris pour Versus (le domaine ne connaît pas le débit).
- En-têtes HTTP : `App\Http\Middleware\SecurityHeaders`. La CSP complète est appliquée par défaut (`CSP_MODE=enforce`) ; `report-only` reste disponible pour diagnostiquer une intégration, et `off` désactive la politique complète. En environnement local, l’origine Vite est autorisée pour les scripts et styles seulement si `public/hot` pointe vers loopback. `script-src` autorise encore `'unsafe-inline'`/`'unsafe-eval'` jusqu'à la migration de Livewire/Alpine vers son build CSP-safe et l'ajout de nonces aux scripts inline.
- Un incident Reverb ne fait jamais échouer une action Versus : la diffusion est tentée, l'erreur est journalisée, les clients retombent sur le polling.
- Production : voir la checklist en bas de `.env.example`. Ne jamais versionner ni archiver `.env` : `scripts/package.sh` produit une archive propre.
