<?php

use App\Support\UrlSanitizer;

test('googleMapsEmbed mengekstrak src dari iframe valid', function () {
    $default = 'https://www.google.com/maps/embed?pb=default';
    $iframe = '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12" width="600" height="450"></iframe>';

    expect(UrlSanitizer::googleMapsEmbed($iframe, $default))
        ->toBe('https://www.google.com/maps/embed?pb=!1m18!1m12');
});

test('googleMapsEmbed menolak protokol non-https, host salah, subdomain palsu, dan path tanpa /maps/embed', function () {
    $default = 'https://www.google.com/maps/embed?pb=default';

    expect(UrlSanitizer::googleMapsEmbed('javascript:alert(1)', $default))->toBe($default);
    expect(UrlSanitizer::googleMapsEmbed('http://www.google.com/maps/embed?pb=1', $default))->toBe($default);
    expect(UrlSanitizer::googleMapsEmbed('https://google.com.evil.com/maps/embed?pb=1', $default))->toBe($default);
    expect(UrlSanitizer::googleMapsEmbed('https://www.google.com/maps/place/Belega', $default))->toBe($default);
    expect(UrlSanitizer::googleMapsEmbed('https://evil.com/maps/embed', $default))->toBe($default);
});

test('social menerima host yang diizinkan dan menolak host palsu atau javascript:', function () {
    $default = 'https://instagram.com/sorgadesabelega';

    expect(UrlSanitizer::social('instagram.com/sorgadesa', ['instagram.com'], $default))
        ->toBe('https://instagram.com/sorgadesa');

    expect(UrlSanitizer::social('https://www.instagram.com/sorgadesa', ['instagram.com'], $default))
        ->toBe('https://www.instagram.com/sorgadesa');

    expect(UrlSanitizer::social('https://evil-instagram.com/x', ['instagram.com'], $default))
        ->toBe($default);

    expect(UrlSanitizer::social('javascript:alert(1)', ['instagram.com'], $default))
        ->toBe($default);
});
