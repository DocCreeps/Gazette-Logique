<?php

test('a healthy production configuration reports nothing', function () {
    config([
        'app.env' => 'production', 'app.debug' => false, 'gazette.cache_store' => 'array', 'cache.limiter' => 'array',
        'gazette.trusted_proxies' => 'private', 'session.secure' => true, 'session.encrypt' => true, 'gazette.csp_mode' => 'enforce', 'broadcasting.default' => 'null',
    ]);
    app()->detectEnvironment(fn () => 'production');

    $this->artisan('gazette:check')->assertExitCode(0)->expectsOutputToContain('rien à signaler');
});

test('debug mode in production is a blocking problem', function () {
    config(['app.debug' => true]);
    app()->detectEnvironment(fn () => 'production');

    $this->artisan('gazette:check')->assertExitCode(1)->expectsOutputToContain('APP_DEBUG');
});

test('weak proxy and cache settings are reported as warnings', function () {
    config(['app.debug' => false, 'session.secure' => true, 'session.encrypt' => true, 'gazette.cache_store' => 'file', 'gazette.trusted_proxies' => '*']);
    app()->detectEnvironment(fn () => 'production');

    $this->artisan('gazette:check')->assertExitCode(0)->expectsOutputToContain('TRUSTED_PROXIES=*')->expectsOutputToContain('Redis');
});

test('a session cookie that is not secure is a blocking problem in production', function () {
    config(['app.debug' => false, 'session.secure' => false, 'session.encrypt' => true]);
    app()->detectEnvironment(fn () => 'production');

    $this->artisan('gazette:check')->assertExitCode(1)->expectsOutputToContain('SESSION_SECURE_COOKIE');
});

test('unencrypted sessions are a blocking problem in production', function () {
    config(['app.debug' => false, 'session.secure' => true, 'session.encrypt' => false]);
    app()->detectEnvironment(fn () => 'production');

    $this->artisan('gazette:check')->assertExitCode(1)->expectsOutputToContain('SESSION_ENCRYPT');
});

test('reverb accepting every origin is blocking in production', function () {
    config([
        'app.debug' => false, 'session.secure' => true, 'session.encrypt' => true,
        'broadcasting.default' => 'reverb', 'reverb.apps.apps.0.allowed_origins' => ['*'],
    ]);
    app()->detectEnvironment(fn () => 'production');

    $this->artisan('gazette:check')->assertExitCode(1)->expectsOutputToContain('allowed_origins');
});

test('reverb accepting every origin is only a warning outside production', function () {
    config(['app.debug' => false, 'broadcasting.default' => 'reverb', 'reverb.apps.apps.0.allowed_origins' => ['*']]);
    app()->detectEnvironment(fn () => 'local');

    $this->artisan('gazette:check')->assertExitCode(0)->expectsOutputToContain('allowed_origins');
});

test('a reverb endpoint on another host or port asks for explicit csp connect origins', function () {
    config([
        'app.debug' => false, 'app.url' => 'https://gazette.example', 'session.secure' => true, 'session.encrypt' => true,
        'broadcasting.default' => 'reverb', 'reverb.apps.apps.0.allowed_origins' => ['gazette.example'],
        'reverb.apps.apps.0.options.host' => 'gazette.example', 'reverb.apps.apps.0.options.port' => 8080,
        'reverb.apps.apps.0.options.scheme' => 'https',
        'gazette.csp_mode' => 'enforce', 'gazette.csp_connect_origins' => null,
    ]);
    app()->detectEnvironment(fn () => 'production');

    $this->artisan('gazette:check')->assertExitCode(0)->expectsOutputToContain('CSP_CONNECT_ORIGINS');
});
