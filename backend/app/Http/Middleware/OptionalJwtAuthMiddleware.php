<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\JwtService;
use Closure;
use Illuminate\Http\Request;
use Throwable;

class OptionalJwtAuthMiddleware
{
    // Xác thực JWT nếu có; bỏ qua token không hợp lệ.
    public function handle(Request $request, Closure $next)
    {
        $jwt = app(JwtService::class);

        if ($token = $request->bearerToken()) {
            try {
                $claims = $jwt->decode($token);
                $user = User::find($claims->sub ?? null);

                if ($user) {
                    $request->setUserResolver(fn () => $user);
                    $request->attributes->set('jwt_claims', $claims);
                }
            } catch (Throwable) {
                // Token không hợp lệ được bỏ qua trong xác thực tùy chọn.
            }
        }

        return $next($request);
    }
}
