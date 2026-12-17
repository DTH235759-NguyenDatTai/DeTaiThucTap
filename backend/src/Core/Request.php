<?php

declare(strict_types=1);

namespace App\Core;

/**
 * HTTP request wrapper with normalized path, JSON body parsing, query params, and auth context.
 */
final class Request
{
    private string $method;
    private string $path;
    private array $query;
    private array $body;
    private array $headers;
    private array $params = [];
    private ?array $user = null;

    public function __construct()
    {
        $this->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $this->query = $_GET;
        $this->headers = $this->extractHeaders();
        $this->path = $this->normalizePath();
        $this->body = $this->parseJsonBody();
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function query(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->query;
        }

        return $this->query[$key] ?? $default;
    }

    public function body(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->body;
        }

        return $this->body[$key] ?? $default;
    }

    public function setParams(array $params): void
    {
        $this->params = $params;
    }

    public function param(string $key, mixed $default = null): mixed
    {
        return $this->params[$key] ?? $default;
    }

    public function setUser(?array $user): void
    {
        $this->user = $user;
    }

    public function user(): ?array
    {
        return $this->user;
    }

    public function bearerToken(): ?string
    {
        $authHeader = $this->headers['authorization']
            ?? ($_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null));

        if (!is_string($authHeader)) {
            return null;
        }

        if (preg_match('/^\s*Bearer\s+(.+)\s*$/i', $authHeader, $matches) === 1) {
            return trim($matches[1]);
        }

        return null;
    }

    private function extractHeaders(): array
    {
        $normalized = [];

        if (function_exists('getallheaders')) {
            $raw = getallheaders();
            if (is_array($raw)) {
                foreach ($raw as $key => $value) {
                    $normalized[strtolower((string) $key)] = $value;
                }
            }
        }

        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $headerName = strtolower(str_replace('_', '-', substr($key, 5)));
                $normalized[$headerName] ??= $value;
            }
        }

        return $normalized;
    }

    private function normalizePath(): string
    {
        $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        if (!is_string($uriPath) || $uriPath === '') {
            return '/';
        }

        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $baseDir = rtrim(dirname($scriptName), '/');

        if ($baseDir !== '' && $baseDir !== '.') {
            if (str_starts_with($uriPath, $baseDir)) {
                $uriPath = substr($uriPath, strlen($baseDir));
            } elseif (str_ends_with($baseDir, '/public')) {
                $parentBase = substr($baseDir, 0, -strlen('/public'));
                if ($parentBase !== '' && str_starts_with($uriPath, $parentBase)) {
                    $uriPath = substr($uriPath, strlen($parentBase));
                }
            }
        }

        $normalized = '/' . trim($uriPath, '/');
        return $normalized === '/' ? '/' : rtrim($normalized, '/');
    }

    private function parseJsonBody(): array
    {
        if (in_array($this->method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return [];
        }

        $raw = file_get_contents('php://input');
        if (!is_string($raw) || trim($raw) === '') {
            return $_POST ?: [];
        }

        $decoded = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            Response::error('Invalid JSON request body', 400);
        }

        return is_array($decoded) ? $decoded : [];
    }
}
