<?php

declare(strict_types=1);

namespace App\Config;

use PDO;

/**
 * Provides a shared PDO MySQL connection configured for UTF-8 and strict error handling.
 */
final class Database
{
    private static ?PDO $connection = null;

    public static function getConnection(): PDO
    {
        if (self::$connection !== null) {
            return self::$connection;
        }

        $host = Env::get('DB_HOST', '127.0.0.1');
        $port = Env::get('DB_PORT', '3306');
        $dbName = Env::get('DB_NAME', 'clothing_store');
        $user = Env::get('DB_USER', 'root');
        $pass = Env::get('DB_PASS', '123123');

        $dsn = "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4";

        self::$connection = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ]);

        return self::$connection;
    }
}
