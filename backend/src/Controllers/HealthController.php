<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Core\Request;
use App\Core\Response;
use Throwable;

/**
 * Health check endpoint verifying PHP API and MySQL database connectivity.
 */
final class HealthController
{
    public function index(Request $request): void
    {
        try {
            $pdo = Database::getConnection();
            $pdo->query('SELECT 1');
            Response::success([
                'status' => 'ok',
                'database' => 'connected',
                'timestamp' => gmdate('c'),
            ], 'Service is healthy');
        } catch (Throwable $e) {
            Response::error('Database connection failed', 503);
        }
    }
}
