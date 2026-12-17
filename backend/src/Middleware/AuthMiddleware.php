<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Config\Database;
use App\Core\Jwt;
use App\Core\Request;
use App\Core\Response;
use Throwable;

/**
 * JWT authentication and role-based authorization middlewares.
 */
final class AuthMiddleware
{
    public static function requireAuth(Request $request): void
    {
        $user = self::resolveUserFromToken($request, true);
        $request->setUser($user);
    }

    public static function optionalAuth(Request $request): void
    {
        $user = self::resolveUserFromToken($request, false);
        $request->setUser($user);
    }

    public static function requireAdmin(Request $request): void
    {
        self::requireAuth($request);
        $user = $request->user();

        if (($user['role'] ?? '') !== 'ADMIN') {
            Response::error('Forbidden: Admin access required', 403);
        }
    }

    private static function resolveUserFromToken(Request $request, bool $required): ?array
    {
        $token = $request->bearerToken();
        if ($token === null) {
            if ($required) {
                Response::error('Unauthorized: Missing Bearer token', 401);
            }
            return null;
        }

        try {
            $claims = Jwt::decode($token);
        } catch (Throwable $e) {
            if ($required) {
                Response::error('Unauthorized: ' . $e->getMessage(), 401);
            }
            return null;
        }

        $userId = isset($claims['sub']) ? (int) $claims['sub'] : 0;
        if ($userId <= 0) {
            if ($required) {
                Response::error('Unauthorized: Invalid token subject', 401);
            }
            return null;
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT id, full_name, email, phone, role, created_at FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch();

        if (!$user) {
            if ($required) {
                Response::error('Unauthorized: User no longer exists', 401);
            }
            return null;
        }

        $user['id'] = (int) $user['id'];
        return $user;
    }
}
