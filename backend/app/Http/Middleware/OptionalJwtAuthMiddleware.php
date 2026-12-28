<?php
declare(strict_types=1);
namespace App\Http\Middleware;
use App\Models\User;
use App\Services\JwtService;
use Closure;
use Illuminate\Http\Request;
use Throwable;
class OptionalJwtAuthMiddleware { public function handle(Request $request, Closure $next) { $jwt = app(JwtService::class); if ($token = $request->bearerToken()) { try { $claims = $jwt->decode($token); if ($user = User::find($claims->sub ?? null)) { $request->setUserResolver(fn () => $user); $request->attributes->set('jwt_claims', $claims); } } catch (Throwable) {} } return $next($request); } }
