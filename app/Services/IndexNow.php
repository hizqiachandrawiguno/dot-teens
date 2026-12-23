<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

use function Illuminate\Support\defer;

/**
 * Memberi tahu Bing (dan mesin lain yang ikut IndexNow) bahwa halaman
 * berubah, supaya cepat di-crawl ulang. Dikirim setelah response selesai,
 * jadi admin tidak menunggu. Mati kalau INDEXNOW_KEY kosong.
 */
class IndexNow
{
    public const ENDPOINT = 'https://api.indexnow.org/indexnow';
    public const HOST = 'dotsawangan.com';

    /** @var array<string, true> path yang menunggu dikirim di request ini */
    private static array $pending = [];

    public static function key(): ?string
    {
        $key = config('services.indexnow.key');
        return is_string($key) && preg_match('/^[a-zA-Z0-9-]{8,128}$/', $key) ? $key : null;
    }

    public static function queue(string ...$paths): void
    {
        if (!self::key()) {
            return;
        }

        foreach ($paths as $path) {
            self::$pending[$path] = true;
        }

        // Nama yang sama = satu kiriman per request, berisi semua path.
        defer(fn () => self::flush(), 'indexnow');
    }

    public static function flush(): void
    {
        $paths = array_keys(self::$pending);
        self::$pending = [];
        $key = self::key();

        if (!$key || !$paths) {
            return;
        }

        try {
            Http::timeout(5)->post(self::ENDPOINT, [
                'host' => self::HOST,
                'key' => $key,
                'keyLocation' => 'https://' . self::HOST . '/indexnow-key.txt',
                'urlList' => array_map(fn ($p) => 'https://' . self::HOST . $p, $paths),
            ]);
        } catch (\Throwable $e) {
            Log::warning('IndexNow gagal: ' . $e->getMessage());
        }
    }
}
