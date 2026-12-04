<?php

namespace App\Http\Controllers\Public;

use App\Enums\StatusLapangan;
use App\Http\Controllers\Controller;
use App\Models\Galeri;
use App\Models\Lapangan;
use App\Models\Testimoni;
use App\Services\SettingService;
use App\Support\Rupiah;
use App\Support\UrlSanitizer;
use App\Support\WaLink;
use Illuminate\Http\Response;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(SettingService $settingService): View
    {
        $settings = $settingService->all();

        $settings['google_maps_iframe'] = UrlSanitizer::googleMapsEmbed(
            $settings['google_maps_iframe'] ?? null,
            SettingService::DEFAULTS['google_maps_iframe']
        );
        $settings['sosmed_instagram'] = UrlSanitizer::social(
            $settings['sosmed_instagram'] ?? null,
            ['instagram.com'],
            SettingService::DEFAULTS['sosmed_instagram']
        );
        $settings['sosmed_facebook'] = UrlSanitizer::social(
            $settings['sosmed_facebook'] ?? null,
            ['facebook.com'],
            SettingService::DEFAULTS['sosmed_facebook']
        );
        $settings['sosmed_google_maps'] = UrlSanitizer::social(
            $settings['sosmed_google_maps'] ?? null,
            ['google.com', 'maps.google.com', 'goo.gl'],
            SettingService::DEFAULTS['sosmed_google_maps']
        );

        $lapangan = Lapangan::query()->publik()->orderBy('kode_lapangan')->get();
        $lapanganAktif = $lapangan->where('status', StatusLapangan::Aktif)->values();
        $galeri = Galeri::query()->aktif()->get();
        $testimoni = Testimoni::query()->aktif()->get();

        $prices = $lapanganAktif->pluck('harga_per_jam')->map(fn ($p): float => (float) $p)->filter(fn (float $p): bool => $p > 0);
        $priceRange = $prices->isNotEmpty()
            ? ($prices->min() === $prices->max()
                ? 'Rp '.Rupiah::format($prices->min())
                : 'Rp '.Rupiah::format($prices->min()).' - Rp '.Rupiah::format($prices->max()))
            : 'Rp 50.000';

        $waAdmin = WaLink::normalizeAdminNumber($settings['nomor_wa_admin'] ?? '6281234567890');
        $jsonLd = [
            '@context' => 'https://schema.org',
            '@type' => ['SportsActivityLocation', 'LocalBusiness'],
            'name' => $settings['nama_desa'],
            'description' => $settings['hero_desc'],
            'url' => url('/'),
            'telephone' => '+'.$waAdmin,
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $settings['alamat'],
                'addressLocality' => 'Belega, Blahbatuh',
                'addressRegion' => 'Gianyar, Bali',
                'addressCountry' => 'ID',
            ],
            'openingHours' => $settings['jam_operasional'],
            'priceRange' => $priceRange,
        ];

        $lat = trim($settings['geo_lat'] ?? '');
        $lng = trim($settings['geo_lng'] ?? '');
        if ($lat !== '' && $lng !== '' && is_numeric($lat) && is_numeric($lng)) {
            $jsonLd['geo'] = [
                '@type' => 'GeoCoordinates',
                'latitude' => (float) $lat,
                'longitude' => (float) $lng,
            ];
        }

        return view('landing.index', [
            'settings' => $settings,
            'lapangan' => $lapangan,
            'lapanganAktif' => $lapanganAktif,
            'galeri' => $galeri,
            'testimoni' => $testimoni,
            'waAdmin' => $waAdmin,
            'jsonLd' => $jsonLd,
            'todayWita' => now('Asia/Makassar')->toDateString(),
            'maxDateWita' => ($maxDays = (int) config('sorga.booking_max_days_ahead', 90)) > 0
                ? now('Asia/Makassar')->addDays($maxDays)->toDateString()
                : '',
        ]);
    }

    public function sitemap(): Response
    {
        $xml = view('landing.sitemap', [
            'lastMod' => now('Asia/Makassar')->toAtomString(),
        ])->render();

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }
}
