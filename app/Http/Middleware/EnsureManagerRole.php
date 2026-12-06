<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureManagerRole
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isManager()) {
            abort(403, 'Akses terbatas: Hanya Manager yang dapat menjalankan perhitungan dan melihat hasil akhir keputusan.');
        }

        return $next($request);
    }
}
