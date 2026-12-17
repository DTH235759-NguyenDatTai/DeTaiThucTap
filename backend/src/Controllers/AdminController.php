<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Core\Request;
use App\Core\Response;

/**
 * Admin dashboard summary metrics derived from clothing_store tables.
 */
final class AdminController
{
    public function stats(Request $request): void
    {
        $pdo = Database::getConnection();

        $totalUsers = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $totalCategories = (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
        $activeProducts = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE active = 1')->fetchColumn();
        $totalOrders = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();

        $revenueSql = "SELECT COALESCE(SUM(oi.quantity * oi.unit_price), 0)
                       FROM order_items oi
                       INNER JOIN orders o ON o.id = oi.order_id
                       WHERE o.status = 'COMPLETED'";
        $completedRevenue = (int) $pdo->query($revenueSql)->fetchColumn();

        $statusRows = $pdo->query(
            'SELECT status, COUNT(*) AS cnt FROM orders GROUP BY status'
        )->fetchAll();

        $ordersByStatus = array_fill_keys(OrderController::ALL_STATUSES, 0);
        foreach ($statusRows as $row) {
            $ordersByStatus[$row['status']] = (int) $row['cnt'];
        }

        $lowStockRows = $pdo->query(
            'SELECT pv.id AS variant_id, pv.product_id, p.name AS product_name,
                    pv.size, pv.color, pv.stock
             FROM product_variants pv
             INNER JOIN products p ON p.id = pv.product_id
             WHERE p.active = 1 AND pv.stock <= 5
             ORDER BY pv.stock ASC, pv.id ASC
             LIMIT 20'
        )->fetchAll();

        $lowStock = array_map(static function (array $row): array {
            return [
                'variant_id' => (int) $row['variant_id'],
                'product_id' => (int) $row['product_id'],
                'product_name' => $row['product_name'],
                'size' => $row['size'],
                'color' => $row['color'],
                'stock' => (int) $row['stock'],
            ];
        }, $lowStockRows);

        Response::success([
            'total_users' => $totalUsers,
            'total_categories' => $totalCategories,
            'active_products' => $activeProducts,
            'total_orders' => $totalOrders,
            'completed_revenue' => $completedRevenue,
            'orders_by_status' => $ordersByStatus,
            'low_stock_variants' => $lowStock,
        ]);
    }
}
