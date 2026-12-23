<?php

beforeEach(function () {
    config([
        'app.env' => 'production', 'app.url' => 'https://gazette.example', 'app.debug' => false,
        'cache.default' => 'redis', 'gazette.cache_store' => null, 'cache.limiter' => null, 'session.driver' => 'file',
        'gazette.trusted_proxies' => 'private', 'session.secure' => true, 'session.encrypt' => true, 'gazette.csp_mode' => 'enforce', 'broadcasting.default' => 'null',
        'broadcasting.connections.reverb.app_id' => 'test', 'broadcasting.connections.reverb.key' => 'test-key',
        'broadcasting.connections.reverb.secret' => 'test-secret', 'broadcasting.connections.reverb.options.host' => 'internal',
        'gazette.reverb_client' => ['scheme' => 'https', 'port' => 443, 'host' => 'gazette.example', 'key' => 'test-key'],
    ]);
    app()->detectEnvironment(fn () => 'production');
});

test('a healthy production configuration reports nothing', function () {
    $this->artisan('gazette:check')->assertExitCode(0)->expectsOutputToContain('rien à signaler');
});

test('a deployment fails when the environment is still local', function () {
    app()->detectEnvironment(fn () => 'local');

    $this->artisan('gazette:check --production')->assertFailed()->expectsOutputToContain('APP_ENV');
});

test('a deployment checks the compiled assets and exercises the room cache and locks', function () {
    config(['cache.default' => 'file']);
    $this->artisan('gazette:check --production')->assertSuccessful();

    app()->usePublicPath(base_path('tests'));
    $this->artisan('gazette:check --production')->assertFailed()->expectsOutputToContain('Build Vite');
});

test('production rejects insecure URLs and non-persistent state', function (string $key, string $value, string $expected) {
    config([$key => $value]);

    $this->artisan('gazette:check')->assertFailed()->expectsOutputToContain($expected);
})->with([
    ['app.url', 'http://gazette.example', 'APP_URL'],
    ['session.driver', 'array', 'SESSION_DRIVER'],
    ['cache.limiter', 'array', 'cache'],
    ['gazette.cache_store', 'missing', 'cache'],
]);

test('production checks both Reverb endpoints without exposing credentials', function () {
    config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.app_id' => '', 'gazette.reverb_client.scheme' => 'http']);

    $this->artisan('gazette:check')->assertFailed()
        ->expectsOutputToContain('REVERB_APP_ID')->expectsOutputToContain('VITE_REVERB')
        ->doesntExpectOutputToContain('test-secret');
});

test('debug mode in production is a blocking problem', function () {
    config(['app.debug' => true]);

    $this->artisan('gazette:check')->assertExitCode(1)->expectsOutputToContain('APP_DEBUG');
});

test('weak proxy and cache settings are reported as warnings', function () {
    config(['gazette.cache_store' => 'file', 'gazette.trusted_proxies' => '*']);

    $this->artisan('gazette:check')->assertExitCode(0)->expectsOutputToContain('TRUSTED_PROXIES=*')->expectsOutputToContain('Redis');
});

test('a session cookie that is not secure is a blocking problem in production', function () {
    config(['session.secure' => false]);

    $this->artisan('gazette:check')->assertExitCode(1)->expectsOutputToContain('SESSION_SECURE_COOKIE');
});

test('unencrypted sessions are a blocking problem in production', function () {
    config(['session.encrypt' => false]);

    $this->artisan('gazette:check')->assertExitCode(1)->expectsOutputToContain('SESSION_ENCRYPT');
});

test('reverb accepting every origin is blocking in production', function () {
    config([
        'broadcasting.default' => 'reverb', 'reverb.apps.apps.0.allowed_origins' => ['*'],
    ]);

    $this->artisan('gazette:check')->assertExitCode(1)->expectsOutputToContain('allowed_origins');
});

test('reverb accepting every origin is only a warning outside production', function () {
    config(['app.debug' => false, 'broadcasting.default' => 'reverb', 'reverb.apps.apps.0.allowed_origins' => ['*']]);
    app()->detectEnvironment(fn () => 'local');

    $this->artisan('gazette:check')->assertExitCode(0)->expectsOutputToContain('allowed_origins');
});

test('a reverb endpoint on another host or port asks for explicit csp connect origins', function () {
    config([
        'broadcasting.default' => 'reverb', 'reverb.apps.apps.0.allowed_origins' => ['gazette.example'],
        'gazette.reverb_client.port' => 8080,
        'gazette.csp_mode' => 'enforce', 'gazette.csp_connect_origins' => null,
    ]);

    $this->artisan('gazette:check')->assertExitCode(0)->expectsOutputToContain('CSP_CONNECT_ORIGINS');
});
