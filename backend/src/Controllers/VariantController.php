<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use PDOException;

/**
 * CRUD and atomic stock adjustment endpoints for product_variants.
 */
final class VariantController
{
    public function indexByProduct(Request $request): void
    {
        $productId = Validator::parsePositiveInt($request->param('productId'));
        if ($productId === null) {
            Response::error('Invalid product id', 422);
        }

        $pdo = Database::getConnection();
        $prodStmt = $pdo->prepare('SELECT id, active FROM products WHERE id = :id LIMIT 1');
        $prodStmt->execute([':id' => $productId]);
        $product = $prodStmt->fetch();

        $isAdmin = ($request->user()['role'] ?? '') === 'ADMIN';
        if (!$product || (!(bool) $product['active'] && !$isAdmin)) {
            Response::error('Product not found', 404);
        }

        $stmt = $pdo->prepare(
            'SELECT id, product_id, size, color, stock
             FROM product_variants
             WHERE product_id = :product_id
             ORDER BY id ASC'
        );
        $stmt->execute([':product_id' => $productId]);

        $variants = array_map(static function (array $row): array {
            return [
                'id' => (int) $row['id'],
                'product_id' => (int) $row['product_id'],
                'size' => $row['size'],
                'color' => $row['color'],
                'stock' => (int) $row['stock'],
            ];
        }, $stmt->fetchAll());

        Response::success($variants);
    }

    public function store(Request $request): void
    {
        $productId = Validator::parsePositiveInt($request->param('productId'));
        if ($productId === null) {
            Response::error('Invalid product id', 422);
        }

        $body = $request->body();
        $errors = [];

        $size = Validator::requireNonEmptyString($body, 'size', 10, $errors, 'Size');
        $color = Validator::requireNonEmptyString($body, 'color', 30, $errors, 'Color');
        $stockRaw = $body['stock'] ?? 0;

        if (!is_numeric($stockRaw) || (int) $stockRaw < 0) {
            $errors['stock'] = 'Stock must be a non-negative integer';
        }
        $stock = is_numeric($stockRaw) ? (int) $stockRaw : 0;

        if ($errors !== []) {
            Response::error('Validation failed', 422, $errors);
        }

        $pdo = Database::getConnection();
        $prodStmt = $pdo->prepare('SELECT id FROM products WHERE id = :id LIMIT 1');
        $prodStmt->execute([':id' => $productId]);
        if (!$prodStmt->fetch()) {
            Response::error('Product not found', 404);
        }

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO product_variants (product_id, size, color, stock)
                 VALUES (:product_id, :size, :color, :stock)'
            );
            $stmt->execute([
                ':product_id' => $productId,
                ':size' => $size,
                ':color' => $color,
                ':stock' => $stock,
            ]);
        } catch (PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                Response::error('Variant with this size and color already exists', 409);
            }
            throw $e;
        }

        $id = (int) $pdo->lastInsertId();
        Response::success([
            'id' => $id,
            'product_id' => $productId,
            'size' => $size,
            'color' => $color,
            'stock' => $stock,
        ], 'Variant created', 201);
    }

    public function update(Request $request): void
    {
        $id = Validator::parsePositiveInt($request->param('id'));
        if ($id === null) {
            Response::error('Invalid variant id', 422);
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM product_variants WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $existing = $stmt->fetch();

        if (!$existing) {
            Response::error('Variant not found', 404);
        }

        $body = $request->body();
        $errors = [];

        $size = array_key_exists('size', $body)
            ? Validator::requireNonEmptyString($body, 'size', 10, $errors, 'Size')
            : $existing['size'];

        $color = array_key_exists('color', $body)
            ? Validator::requireNonEmptyString($body, 'color', 30, $errors, 'Color')
            : $existing['color'];

        $stock = (int) $existing['stock'];
        if (array_key_exists('stock', $body)) {
            if (!is_numeric($body['stock']) || (int) $body['stock'] < 0) {
                $errors['stock'] = 'Stock must be a non-negative integer';
            } else {
                $stock = (int) $body['stock'];
            }
        }

        if ($errors !== []) {
            Response::error('Validation failed', 422, $errors);
        }

        try {
            $update = $pdo->prepare(
                'UPDATE product_variants SET size = :size, color = :color, stock = :stock WHERE id = :id'
            );
            $update->execute([
                ':size' => $size,
                ':color' => $color,
                ':stock' => $stock,
                ':id' => $id,
            ]);
        } catch (PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                Response::error('Variant with this size and color already exists', 409);
            }
            throw $e;
        }

        Response::success([
            'id' => $id,
            'product_id' => (int) $existing['product_id'],
            'size' => $size,
            'color' => $color,
            'stock' => $stock,
        ], 'Variant updated');
    }

    public function updateStock(Request $request): void
    {
        $id = Validator::parsePositiveInt($request->param('id'));
        if ($id === null) {
            Response::error('Invalid variant id', 422);
        }

        $body = $request->body();
        $hasStock = array_key_exists('stock', $body);
        $hasDelta = array_key_exists('delta', $body);

        if (!$hasStock && !$hasDelta) {
            Response::error('Provide either stock (exact) or delta (adjustment)', 422);
        }

        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare('SELECT * FROM product_variants WHERE id = :id LIMIT 1 FOR UPDATE');
            $stmt->execute([':id' => $id]);
            $variant = $stmt->fetch();

            if (!$variant) {
                $pdo->rollBack();
                Response::error('Variant not found', 404);
            }

            $currentStock = (int) $variant['stock'];
            if ($hasStock) {
                if (!is_numeric($body['stock']) || (int) $body['stock'] < 0) {
                    $pdo->rollBack();
                    Response::error('Stock must be a non-negative integer', 422);
                }
                $newStock = (int) $body['stock'];
            } else {
                if (!is_numeric($body['delta'])) {
                    $pdo->rollBack();
                    Response::error('Delta must be an integer', 422);
                }
                $newStock = $currentStock + (int) $body['delta'];
                if ($newStock < 0) {
                    $pdo->rollBack();
                    Response::error("Insufficient stock (current: {$currentStock})", 409);
                }
            }

            $upd = $pdo->prepare('UPDATE product_variants SET stock = :stock WHERE id = :id');
            $upd->execute([':stock' => $newStock, ':id' => $id]);
            $pdo->commit();

            Response::success([
                'id' => $id,
                'product_id' => (int) $variant['product_id'],
                'size' => $variant['size'],
                'color' => $variant['color'],
                'stock' => $newStock,
            ], 'Stock updated');
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function destroy(Request $request): void
    {
        $id = Validator::parsePositiveInt($request->param('id'));
        if ($id === null) {
            Response::error('Invalid variant id', 422);
        }

        $pdo = Database::getConnection();
        $exists = $pdo->prepare('SELECT id FROM product_variants WHERE id = :id LIMIT 1');
        $exists->execute([':id' => $id]);
        if (!$exists->fetch()) {
            Response::error('Variant not found', 404);
        }

        $orderRef = $pdo->prepare('SELECT COUNT(*) FROM order_items WHERE variant_id = :id');
        $orderRef->execute([':id' => $id]);
        if ((int) $orderRef->fetchColumn() > 0) {
            Response::error('Cannot delete variant referenced by existing orders', 409);
        }

        $stmt = $pdo->prepare('DELETE FROM product_variants WHERE id = :id');
        $stmt->execute([':id' => $id]);

        Response::success(null, 'Variant deleted');
    }
}
