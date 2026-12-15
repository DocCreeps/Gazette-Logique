<?php

arch('the domain is pure PHP: no framework, no outer layer')
    ->expect('Domain')
    ->not->toUse(['Illuminate', 'Livewire', 'Laravel', 'App', 'Application', 'Infrastructure']);

arch('the application layer does not depend on the framework adapters')
    ->expect('Application')
    ->not->toUse(['Illuminate', 'Livewire', 'App', 'Infrastructure']);

arch('infrastructure implements domain contracts and never reaches the UI')
    ->expect('Infrastructure')
    ->not->toUse(['App\Http', 'App\Livewire', 'Livewire']);

arch('concrete Versus domain classes are final')
    ->expect('Domain\Versus')
    ->classes()
    ->toBeFinal()
    ->ignoring('Domain\Versus\Repositories');

arch('strict types everywhere in the business layers')
    ->expect(['Domain', 'Application', 'Infrastructure'])
    ->toUseStrictTypes();

arch('no debugging leftovers in application code')
    ->expect(['dd', 'dump', 'var_dump', 'ray', 'die', 'exit'])
    ->not->toBeUsed();

arch('rate limiting is an HTTP concern: the domain and application layers know nothing about it')
    ->expect(['Domain', 'Application'])
    ->not->toUse(['Illuminate\\Support\\Facades\\RateLimiter', 'Illuminate\\Cache\\RateLimiting']);

arch('the Versus aggregate is the only place that changes players and room status')
    ->expect('Domain\\Versus\\Player')
    ->toBeFinal();

arch('the room aggregate does not leak into the Blade views: they only get the array read model')
    ->expect('Domain\\Versus\\Room')
    ->not->toBeUsedIn('App\\Support\\VersusRoomPage');
