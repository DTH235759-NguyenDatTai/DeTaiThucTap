<?php

declare(strict_types=1);

use App\Config\Env;
use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\CategoryController;
use App\Controllers\HealthController;
use App\Controllers\OrderController;
use App\Controllers\ProductController;
use App\Controllers\UserController;
use App\Controllers\VariantController;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Middleware\AuthMiddleware;

// Simple PSR-4 autoloader for App\* classes under backend/src/
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR
        . str_replace('\\', DIRECTORY_SEPARATOR, $relative) . '.php';

    if (is_file($file)) {
        require_once $file;
    }
});

// Load environment configuration
$rootDir = dirname(__DIR__);
Env::load($rootDir . DIRECTORY_SEPARATOR . '.env');

// CORS headers for React frontend
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$allowedRaw = Env::get('CORS_ALLOWED_ORIGINS', '*');
$allowedOrigins = array_values(array_filter(array_map('trim', explode(',', (string) $allowedRaw))));

if (in_array('*', $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: *');
} elseif ($origin !== '' && in_array($origin, $allowedOrigins, true)) {
    header("Access-Control-Allow-Origin: {$origin}");
    header('Vary: Origin');
}

header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Max-Age: 86400');

if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Global JSON exception handler
set_exception_handler(static function (Throwable $e): void {
    $isDev = Env::get('APP_ENV', 'production') === 'development';
    $message = $isDev ? $e->getMessage() : 'Internal server error';
    Response::error($message, 500);
});

$router = new Router();

// Health check
$health = new HealthController();
$router->get('/api/health', [$health, 'index']);

$requireAuth = [AuthMiddleware::class, 'requireAuth'];
$optionalAuth = [AuthMiddleware::class, 'optionalAuth'];
$requireAdmin = [AuthMiddleware::class, 'requireAdmin'];

// Auth
$auth = new AuthController();
$router->post('/api/auth/register', [$auth, 'register']);
$router->post('/api/auth/login', [$auth, 'login']);
$router->get('/api/auth/me', [$auth, 'me'], [$requireAuth]);
$router->put('/api/auth/me', [$auth, 'updateProfile'], [$requireAuth]);
$router->put('/api/auth/change-password', [$auth, 'changePassword'], [$requireAuth]);

// Users (Admin)
$users = new UserController();
$router->get('/api/users', [$users, 'index'], [$requireAdmin]);
$router->get('/api/users/{id}', [$users, 'show'], [$requireAdmin]);
$router->patch('/api/users/{id}/role', [$users, 'updateRole'], [$requireAdmin]);

// Categories
$categories = new CategoryController();
$router->get('/api/categories', [$categories, 'index']);
$router->get('/api/categories/{id}', [$categories, 'show']);
$router->post('/api/categories', [$categories, 'store'], [$requireAdmin]);
$router->put('/api/categories/{id}', [$categories, 'update'], [$requireAdmin]);
$router->delete('/api/categories/{id}', [$categories, 'destroy'], [$requireAdmin]);

// Products
$products = new ProductController();
$router->get('/api/products', [$products, 'index'], [$optionalAuth]);
$router->get('/api/products/{id}', [$products, 'show'], [$optionalAuth]);
$router->post('/api/products', [$products, 'store'], [$requireAdmin]);
$router->put('/api/products/{id}', [$products, 'update'], [$requireAdmin]);
$router->delete('/api/products/{id}', [$products, 'destroy'], [$requireAdmin]);

// Product Variants
$variants = new VariantController();
$router->get('/api/products/{productId}/variants', [$variants, 'indexByProduct'], [$optionalAuth]);
$router->post('/api/products/{productId}/variants', [$variants, 'store'], [$requireAdmin]);
$router->put('/api/variants/{id}', [$variants, 'update'], [$requireAdmin]);
$router->patch('/api/variants/{id}/stock', [$variants, 'updateStock'], [$requireAdmin]);
$router->delete('/api/variants/{id}', [$variants, 'destroy'], [$requireAdmin]);

// Orders
$orders = new OrderController();
$router->get('/api/orders', [$orders, 'index'], [$requireAuth]);
$router->get('/api/orders/{id}', [$orders, 'show'], [$requireAuth]);
$router->post('/api/orders', [$orders, 'store'], [$requireAuth]);
$router->patch('/api/orders/{id}/status', [$orders, 'updateStatus'], [$requireAuth]);
$router->post('/api/orders/{id}/cancel', [$orders, 'cancel'], [$requireAuth]);
$router->post('/api/orders/{id}/return-request', [$orders, 'requestReturn'], [$requireAuth]);

// Admin Dashboard Stats
$admin = new AdminController();
$router->get('/api/admin/stats', [$admin, 'stats'], [$requireAdmin]);

$router->dispatch(new Request());
