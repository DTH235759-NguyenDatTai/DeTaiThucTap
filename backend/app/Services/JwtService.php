<?php

declare(strict_types=1);

namespace App\Services;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use stdClass;
use UnexpectedValueException;

final class JwtService
{
    private function secret(): string
    {
        $secret = (string) config('app.jwt_secret', env('JWT_SECRET', ''));
        if (strlen($secret) < 32) throw new UnexpectedValueException('JWT secret must contain at least 32 characters.');
        return $secret;
    }

    public function issue(int|string $userId, string $role): string
    {
        $now = time();
        return JWT::encode(['iss' => config('app.url'), 'iat' => $now, 'exp' => $now + max(1, (int) env('JWT_TTL_SECONDS', 86400)), 'sub' => (string) $userId, 'role' => $role], $this->secret(), 'HS256');
    }

    public function decode(string $token): stdClass
    {
        return JWT::decode($token, new Key($this->secret(), 'HS256'));
    }
}
