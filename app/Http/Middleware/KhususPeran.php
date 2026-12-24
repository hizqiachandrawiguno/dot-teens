<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Kunci alamat admin per divisi: ->middleware('peran:div_cell'). Super Admin selalu boleh. */
class KhususPeran
{
    public function handle(Request $request, Closure $next, string ...$peran): Response
    {
        abort_unless(in_array($request->user()?->role, ['super_admin', ...$peran], true), 403);

        return $next($request);
    }
}
