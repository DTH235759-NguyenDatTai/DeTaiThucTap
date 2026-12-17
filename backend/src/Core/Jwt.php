<?php

declare(strict_types=1);

namespace App\Core;

use App\Config\Env;
use RuntimeException;

/**
 * Pure PHP HS256 JWT encoder/decoder without external dependencies.
 */
final class Jwt
{
    public static function encode(array $payload, ?int $ttlSeconds = null): string
    {
        $now = time();
        $ttl = $ttlSeconds ?? Env::getInt('JWT_TTL_SECONDS', 86400);

        $claims = array_merge($payload, [
            'iat' => $now,
            'exp' => $now + $ttl,
        ]);

        $header = ['alg' => 'HS256', 'typ' => 'JWT'];

        $segments = [
            self::base64UrlEncode(json_encode($header, JSON_THROW_ON_ERROR)),
            self::base64UrlEncode(json_encode($claims, JSON_THROW_ON_ERROR)),
        ];

        $signingInput = implode('.', $segments);
        $signature = hash_hmac('sha256', $signingInput, self::secret(), true);
        $segments[] = self::base64UrlEncode($signature);

        return implode('.', $segments);
    }

    public static function decode(string $token): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new RuntimeException('Malformed token');
        }

        [$encodedHeader, $encodedPayload, $encodedSignature] = $parts;

        $headerJson = self::base64UrlDecode($encodedHeader);
        $payloadJson = self::base64UrlDecode($encodedPayload);
        $signature = self::base64UrlDecode($encodedSignature);

        $header = json_decode($headerJson, true);
        $payload = json_decode($payloadJson, true);

        if (!is_array($header) || !is_array($payload) || ($header['alg'] ?? '') !== 'HS256') {
            throw new RuntimeException('Invalid token structure');
        }

        $expectedSig = hash_hmac('sha256', "{$encodedHeader}.{$encodedPayload}", self::secret(), true);
        if (!hash_equals($expectedSig, $signature)) {
            throw new RuntimeException('Invalid token signature');
        }

        $exp = $payload['exp'] ?? null;
        if (!is_int($exp) && !is_float($exp)) {
            throw new RuntimeException('Token missing expiration');
        }

        if ($exp < time()) {
            throw new RuntimeException('Token has expired');
        }

        return $payload;
    }

    private static function secret(): string
    {
        $secret = Env::get('JWT_SECRET', '');
        if ($secret === null || strlen($secret) < 16) {
            throw new RuntimeException('JWT_SECRET must be configured with at least 16 characters');
        }

        return $secret;
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($data, '-_', '+/'), true);
        if ($decoded === false) {
            throw new RuntimeException('Invalid base64url encoding');
        }

        return $decoded;
    }
}
