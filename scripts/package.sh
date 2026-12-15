#!/usr/bin/env bash
# Produit une archive propre du projet (sans .env, vendor, node_modules, .git, logs, caches ni builds locaux).
# Usage : scripts/package.sh [fichier-de-sortie.zip]
set -euo pipefail

cd "$(dirname "$0")/.."
out="${1:-gazette-logique-$(date +%Y%m%d).zip}"

if git rev-parse --is-inside-work-tree >/dev/null 2>&1; then
    # Uniquement ce qui est versionné : .gitignore garde .env, vendor, node_modules, storage/logs… hors de l'archive.
    git archive --format=zip --prefix=gazette-logique/ -o "$out" HEAD
else
    zip -rq "$out" . \
        -x '.env' '.env.*' '!.env.example' '.git/*' 'vendor/*' 'node_modules/*' \
        'storage/logs/*' 'storage/framework/cache/*' 'storage/framework/sessions/*' 'storage/framework/views/*' \
        'bootstrap/cache/*.php' 'public/build/*' 'public/hot' 'test-results/*' '*.log'
fi

echo "Archive créée : $out"
if unzip -l "$out" | grep -qE '(^|/)\.env$'; then
    echo "ERREUR : l'archive contient un fichier .env" >&2
    rm -f "$out"
    exit 1
fi
