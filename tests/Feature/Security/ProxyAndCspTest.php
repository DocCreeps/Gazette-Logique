<?php

use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Route;

afterEach(fn () => TrustProxies::flushState());

test('client ip comes from X-Forwarded-For only when the proxy is trusted', function () {
    Route::get('/_ip', fn () => request()->ip())->middleware('web');

    $headers = ['X-Forwarded-For' => '203.0.113.9'];

    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->get('/_ip', $headers)->assertSee('127.0.0.1');

    TrustProxies::at(['127.0.0.1']);
    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->get('/_ip', $headers)->assertSee('203.0.113.9');

    // a spoofed header from an untrusted peer is ignored
    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'])->get('/_ip', $headers)->assertSee('198.51.100.7');
});

test('full csp is enforced by default and can be relaxed explicitly', function () {
    $response = $this->get(route('home'));
    expect($response->headers->get('Content-Security-Policy'))->toContain("default-src 'self'")
        ->and($response->headers->has('Content-Security-Policy-Report-Only'))->toBeFalse();

    config(['gazette.csp_mode' => 'report-only']);
    $response = $this->get(route('home'));
    expect($response->headers->get('Content-Security-Policy'))->not->toContain('default-src')
        ->and($response->headers->get('Content-Security-Policy-Report-Only'))->toContain("default-src 'self'");

    config(['gazette.csp_mode' => 'off']);
    $response = $this->get(route('home'));
    expect($response->headers->get('Content-Security-Policy'))->not->toContain('default-src')
        ->and($response->headers->has('Content-Security-Policy-Report-Only'))->toBeFalse();
});

test('local csp allows only a loopback vite dev server', function () {
    $hotFile = tempnam(sys_get_temp_dir(), 'gazette-vite-hot-');
    expect($hotFile)->not->toBeFalse();
    $previousEnvironment = $this->app->environment();

    try {
        $this->app->detectEnvironment(static fn (): string => 'local');
        config([
            'gazette.csp_mode' => 'enforce',
            'gazette.vite_hot_file' => $hotFile,
        ]);
        file_put_contents($hotFile, 'http://127.0.0.1:5173');
        $policy = $this->get(route('home'))->headers->get('Content-Security-Policy');
        expect($policy)->toContain("script-src 'self' http://127.0.0.1:5173")
            ->and($policy)->toContain("style-src 'self' http://127.0.0.1:5173");

        file_put_contents($hotFile, 'https://assets.example:5173');
        $policy = $this->get(route('home'))->headers->get('Content-Security-Policy');
        expect($policy)->not->toContain('https://assets.example:5173');

        file_put_contents($hotFile, 'http://[::1]:5173');
        $policy = $this->get(route('home'))->headers->get('Content-Security-Policy');
        expect($policy)->not->toContain('http://[::1]:5173');
    } finally {
        $this->app->detectEnvironment(static fn (): string => $previousEnvironment);
        @unlink($hotFile);
    }
});

test('connect-src is limited to the app and the configured origins outside local development', function () {
    $policy = $this->get(route('home'))->headers->get('Content-Security-Policy');
    expect($policy)->toContain("connect-src 'self';")
        ->and($policy)->not->toContain(' ws:')
        ->and($policy)->not->toContain(' wss:');

    config(['gazette.csp_connect_origins' => 'wss://ws.example.test:8080, https://api.example.test, wss://bad.example;script-src *, javascript:alert(1), *']);
    $policy = $this->get(route('home'))->headers->get('Content-Security-Policy');
    expect($policy)->toContain("connect-src 'self' wss://ws.example.test:8080 https://api.example.test;")
        ->and($policy)->not->toContain('bad.example')
        ->and($policy)->not->toContain('javascript:');
});

test('local development keeps websocket sources for vite hmr and a local reverb', function () {
    $previousEnvironment = $this->app->environment();

    try {
        $this->app->detectEnvironment(static fn (): string => 'local');
        config(['gazette.csp_mode' => 'enforce']);

        expect($this->get(route('home'))->headers->get('Content-Security-Policy'))->toContain("connect-src 'self' ws: wss:");
    } finally {
        $this->app->detectEnvironment(static fn (): string => $previousEnvironment);
    }
});
