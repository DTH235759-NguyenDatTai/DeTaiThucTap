<?php
declare(strict_types=1);
namespace App\Http\Middleware;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
class AdminMiddleware { public function handle(Request $request, Closure $next) { if (!$request->user()) return ApiResponse::error('Unauthenticated', 401); if ($request->user()->role !== 'ADMIN') return ApiResponse::error('Forbidden', 403); return $next($request); } }
