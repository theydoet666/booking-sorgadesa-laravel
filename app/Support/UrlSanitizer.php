<?php

namespace App\Support;

final class UrlSanitizer
{
    /**
     * Validasi & ekstrak URL embed Google Maps sesuai BR-33.
     * Hanya menerima https dengan host google.com / *.google.com / *.google.co.id
     * dan path yang memuat /maps/embed.
     */
    public static function googleMapsEmbed(?string $raw, string $default): string
    {
        if ($raw === null) {
            return $default;
        }

        $candidate = trim($raw);
        if ($candidate === '') {
            return $default;
        }

        if (stripos($candidate, '<iframe') !== false) {
            if (preg_match('/\bsrc\s*=\s*(["\'])(.*?)\1/i', $candidate, $matches)) {
                $candidate = trim($matches[2]);
            } else {
                return $default;
            }
        }

        $parts = parse_url($candidate);
        if (! is_array($parts)) {
            return $default;
        }

        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';

        if ($scheme !== 'https' || $host === '') {
            return $default;
        }

        $allowedHost = $host === 'google.com'
            || str_ends_with($host, '.google.com')
            || $host === 'google.co.id'
            || str_ends_with($host, '.google.co.id');

        if (! $allowedHost || ! str_contains($path, '/maps/embed')) {
            return $default;
        }

        return $candidate;
    }

    /**
     * Validasi URL media sosial sesuai BR-34.
     *
     * @param  array<int, string>  $allowedHosts
     */
    public static function social(?string $raw, array $allowedHosts, string $default): string
    {
        if ($raw === null) {
            return $default;
        }

        $candidate = trim($raw);
        if ($candidate === '') {
            return $default;
        }

        if (! preg_match('/^[a-zA-Z][a-zA-Z0-9+.-]*:/', $candidate)) {
            $candidate = 'https://'.ltrim($candidate, '/');
        }

        $parts = parse_url($candidate);
        if (! is_array($parts)) {
            return $default;
        }

        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower($parts['host'] ?? '');

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return $default;
        }

        foreach ($allowedHosts as $allowed) {
            $allowed = strtolower($allowed);
            if ($host === $allowed || str_ends_with($host, '.'.$allowed)) {
                return $candidate;
            }
        }

        return $default;
    }
}
