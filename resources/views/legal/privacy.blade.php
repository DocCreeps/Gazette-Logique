<x-layouts::app title="Confidentialité — La Gazette Logique">
    <article class="mx-auto w-full max-w-3xl space-y-6 border border-stone-400 bg-[#fcf9f2] p-5 text-sm leading-6 text-stone-700 sm:p-8">
        <header class="border-b-2 border-stone-950 pb-3">
            <h1 class="font-serif text-3xl font-bold text-stone-950">Confidentialité</h1>
            <p class="mt-1 text-[10px] font-semibold uppercase tracking-[0.18em] text-stone-500">Dernière mise à jour : décembre 2026</p>
        </header>

        <section class="border-t border-stone-300 pt-4">
            <h2 class="font-serif text-lg font-bold text-stone-950">En bref</h2>
            <div class="mt-2 space-y-2">
                <p>Aucun compte, aucune publicité et aucun outil de mesure d’audience.</p>
            </div>
        </section>

        <section class="border-t border-stone-300 pt-4">
            <h2 class="font-serif text-lg font-bold text-stone-950">Stocké sur votre appareil</h2>
            <div class="mt-2 space-y-2">
                <p>Vos parties en cours, vos statistiques, les défis terminés et vos réglages d’aide sont conservés dans le stockage local de votre navigateur, jusqu’à ce que vous l’effaciez.</p>
            </div>
        </section>

        <section class="border-t border-stone-300 pt-4">
            <h2 class="font-serif text-lg font-bold text-stone-950">Cookies</h2>
            <div class="mt-2 space-y-2">
                <p>Seuls des cookies nécessaires au fonctionnement sont utilisés :</p>
                <ul class="list-disc space-y-1 pl-5">
                    <li>session et protection des formulaires (jeton CSRF) : environ 2 heures d’inactivité ;</li>
                    <li>en mode Versus, un cookie par salon qui vous reconnaît comme joueur : 24 heures.</li>
                </ul>
            </div>
        </section>

        <section class="border-t border-stone-300 pt-4">
            <h2 class="font-serif text-lg font-bold text-stone-950">Mode Versus</h2>
            <div class="mt-2 space-y-2">
                <p>Le pseudo que vous saisissez et l’avancement de la partie sont conservés sur le serveur le temps du salon (24 heures après la dernière activité) et visibles des autres participants. Évitez d’y mettre votre nom réel.</p>
            </div>
        </section>

        <section class="border-t border-stone-300 pt-4">
            <h2 class="font-serif text-lg font-bold text-stone-950">Adresse IP</h2>
            <div class="mt-2 space-y-2">
                <p>Elle est utilisée temporairement pour limiter les abus. L’hébergeur peut aussi l’enregistrer dans ses journaux techniques. Ce traitement repose sur l’intérêt légitime à sécuriser le site.</p>
            </div>
        </section>

        <section class="border-t border-stone-300 pt-4">
            <h2 class="font-serif text-lg font-bold text-stone-950">Vos droits</h2>
            <div class="mt-2 space-y-2">
                @if (config('gazette.contact_email'))
                    <p>Pour toute demande (accès, rectification, effacement, opposition), écrivez à <a href="mailto:{{ config('gazette.contact_email') }}" class="underline">{{ config('gazette.contact_email') }}</a>.</p>
                @else
                    <p>Pour toute demande (accès, rectification, effacement, opposition), l’éditeur peut être contacté par l’intermédiaire de l’hébergeur indiqué dans les mentions légales.</p>
                @endif
                <p>Vous pouvez aussi déposer une réclamation auprès de la <a href="https://www.cnil.fr" rel="noopener" class="underline">CNIL</a>.</p>
            </div>
        </section>
    </article>
</x-layouts::app>
