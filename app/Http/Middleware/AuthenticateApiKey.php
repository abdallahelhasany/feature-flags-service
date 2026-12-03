<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $configured = (string) config('flags.api_key');

        if ($configured === '') {
            return response()->json(['message' => 'The evaluation API is not configured.'], 503);
        }

        $provided = (string) $request->bearerToken();

        if ($provided === '' || ! hash_equals(hash('sha256', $configured), hash('sha256', $provided))) {
            return response()->json(['message' => 'Invalid API key.'], 401, ['WWW-Authenticate' => 'Bearer']);
        }

        return $next($request);
    }
}
