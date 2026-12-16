<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyAdminOrigin
{
    public function handle(Request $request, Closure $next): Response
    {
        $origin = $request->headers->get('Origin');
        $allowedOrigins = config('cors.allowed_origins', []);

        if ($origin && ! in_array($origin, $allowedOrigins, true)) {
            return response()->json(['error' => 'Invalid request origin.'], 403);
        }

        return $next($request);
    }
}
