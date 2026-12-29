<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\JwtService;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Throwable;

class JwtAuthMiddleware
{
    // Xác thực JWT và gắn người dùng vào request.
    public function handle(Request $request, Closure $next)
    {
        // Xác thực JWT và gắn người dùng vào request.
        $jwt = app(JwtService::class);
        $token = $request->bearerToken();

        if (!$token) {
            return ApiResponse::error('Unauthenticated', 401);
        }

        try {
            $claims = $jwt->decode($token);
            $user = User::find($claims->sub ?? null);

            if (!$user) {
                return ApiResponse::error('Unauthenticated', 401);
            }

            $request->setUserResolver(fn () => $user);
            $request->attributes->set('jwt_claims', $claims);
        } catch (Throwable) {
            return ApiResponse::error('Unauthenticated', 401);
        }

        return $next($request);
    }
}
