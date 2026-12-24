<?php

namespace App\Http\Middleware;

use App\Models\Kunjungan;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menghitung kunjungan halaman publik. Yang disimpan hanya jumlah per hari, halaman, dan asal:
 * tanpa alamat IP, nama, atau cookie tambahan. Pengurus yang login dan bot tidak dihitung.
 */
class HitungKunjungan
{
    /** Penanda ?dari=... di link, contoh: dotsawangan.com/datang?dari=ig */
    private const DARI = [
        'ig' => 'Instagram', 'instagram' => 'Instagram', 'wa' => 'WhatsApp', 'whatsapp' => 'WhatsApp',
        'tiktok' => 'TikTok', 'poster' => 'Poster',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($this->dihitung($request, $response)) {
            try {
                $hari = now('Asia/Jakarta')->toDateString();
                $sesi = $request->session()->get('kunjungan');
                $baru = ($sesi['hari'] ?? null) !== $hari;
                if ($baru) {
                    $sesi = ['hari' => $hari, 'asal' => $this->asal($request)];
                    $request->session()->put('kunjungan', $sesi);
                }
                Kunjungan::catat($hari, $request->path(), $sesi['asal'], $baru);
            } catch (\Throwable $e) {
                report($e); // Statistik tidak boleh membuat halaman gagal dibuka
            }
        }

        return $response;
    }

    private function dihitung(Request $request, Response $response): bool
    {
        return $request->isMethod('GET')
            && $response->getStatusCode() === 200
            && isset(Kunjungan::HALAMAN[$request->path()])
            && $request->header('Sec-Fetch-Mode', 'navigate') === 'navigate'
            && ! str_contains((string) $request->header('Sec-Purpose'), 'prefetch')
            && ! auth()->check()
            && preg_match('/Mozilla/i', (string) $request->userAgent())
            && ! preg_match('/bot|crawl|spider|slurp|preview|externalhit|facebookcatalog|headless|lighthouse|monitor/i', $request->userAgent());
    }

    private function asal(Request $request): string
    {
        if (is_string($request->query('ajak'))) return 'Ajakan teman';

        $dari = $request->query('dari', $request->query('utm_source'));
        if (is_string($dari) && isset(self::DARI[strtolower($dari)])) return self::DARI[strtolower($dari)];

        $host = strtolower((string) parse_url((string) $request->headers->get('referer'), PHP_URL_HOST));
        $ua = $request->userAgent();

        return match (true) {
            str_contains($host, 'instagram.') || str_contains($ua, 'Instagram') => 'Instagram',
            str_contains($host, 'tiktok.') || str_contains($ua, 'musical_ly') => 'TikTok',
            str_contains($host, 'whatsapp.') => 'WhatsApp',
            str_contains($host, 'facebook.') || str_contains($ua, 'FBAN') || str_contains($ua, 'FBAV') => 'Facebook',
            (bool) preg_match('/(^|\.)(google|bing|duckduckgo|yahoo)\./', $host) => 'Mesin pencari',
            $host === '' || $host === $request->getHost() => 'Langsung',
            default => 'Website lain',
        };
    }
}
