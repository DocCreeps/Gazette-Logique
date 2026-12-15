<?php

use App\Support\TrustedProxies;

test('no trusted proxy by default outside production', function () {
    expect(TrustedProxies::parse(null, false))->toBeNull()
        ->and(TrustedProxies::parse('  ', false))->toBeNull()
        ->and(TrustedProxies::parse('none', true))->toBeNull();
});

test('loopback proxies are trusted by default in production', function () {
    expect(TrustedProxies::parse(null, true))->toBe(['127.0.0.1', '::1']);
});

test('explicit lists and wildcard are honoured', function () {
    expect(TrustedProxies::parse('10.0.0.1, 10.0.0.0/24 ,', false))->toBe(['10.0.0.1', '10.0.0.0/24'])
        ->and(TrustedProxies::parse('*', true))->toBe('*');
});

test('the private keyword trusts loopback and private ranges, and mixes with explicit entries', function () {
    $private = TrustedProxies::parse('private', true);

    expect($private)->toContain('127.0.0.0/8', '10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16')
        ->and(TrustedProxies::parse('PRIVATE, 203.0.113.7, 10.0.0.0/8', false))->toContain('203.0.113.7')
        ->and(array_count_values(TrustedProxies::parse('PRIVATE, 10.0.0.0/8', false))['10.0.0.0/8'])->toBe(1);
});
