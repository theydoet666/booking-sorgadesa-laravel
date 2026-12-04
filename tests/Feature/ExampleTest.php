<?php

test('halaman utama mengembalikan status 200 dan header keamanan', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
    $response->assertSee('Sorga Desa Belega');
    $response->assertHeader('X-Content-Type-Options', 'nosniff');
    $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    $response->assertHeader('X-XSS-Protection', '1; mode=block');
    $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
});
