<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckApiToken
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $plainTextToken = $request->bearerToken()
            ?? $request->header('X-Api-Token')
            ?? $request->query('api_token');

        if (! is_string($plainTextToken) || trim($plainTextToken) === '') {
            return response()->json([
                'success' => false,
                'message' => 'Se requiere un token válido.',
                'data' => null,
            ], Response::HTTP_UNAUTHORIZED);
        }

        $apiToken = ApiToken::query()
            ->with('user')
            ->where('token_hash', hash('sha256', trim($plainTextToken)))
            ->first();

        if ($apiToken === null || $apiToken->user === null) {
            return response()->json([
                'success' => false,
                'message' => 'El token no es válido.',
                'data' => null,
            ], Response::HTTP_UNAUTHORIZED);
        }

        $apiToken->forceFill(['last_used_at' => now()])->save();
        $request->setUserResolver(fn () => $apiToken->user);
        $request->attributes->set('api_token', $apiToken);

        return $next($request);
    }
}
