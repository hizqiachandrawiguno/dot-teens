<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mencegah mesin pencari mengindeks halaman login, admin, tiket peserta,
 * dan route setup/instalasi. Pakai header, jadi URL-nya tidak perlu
 * diumumkan di robots.txt.
 */
class NoIndexPrivatePages
{
    private const PATTERNS = [
        'login', 'register', 'logout',
        'admin', 'admin/*',
        'scanner', 'scanner/*',
        'event/*',
        'install-*', 'setup-*', 'reset-admin-password',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->is(...self::PATTERNS)) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
