<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use PDO;
use PDOException;
use Throwable;

/**
 * Endpoints for browsing, searching, creating, updating, and deactivating products.
 */
final class ProductController
{
    private const ALLOWED_GENDERS = ['MEN', 'WOMEN', 'UNISEX'];

    public function index(Request $request): void
    {
        [$page, $limit, $offset] = Validator::pagination($request, 12, 100);
        $user = $request->user();
        $isAdmin = ($user['role'] ?? '') === 'ADMIN';

        $where = [];
        $params = [];

        // Non-admins only see active products
        $activeParam = $request->query('active');
        if ($isAdmin && is_string($activeParam)) {
            $lowerActive = strtolower(trim($activeParam));
            if ($lowerActive === '1' || $lowerActive === 'true') {
                $where[] = 'p.active = 1';
            } elseif ($lowerActive === '0' || $lowerActive === 'false') {
                $where[] = 'p.active = 0';
            }
            // 'all' includes both active and inactive
        } else {
            $where[] = 'p.active = 1';
        }

        $categoryId = $request->query('category_id');
        if ($categoryId !== null && $categoryId !== '') {
            $catInt = Validator::parsePositiveInt($categoryId);
            if ($catInt === null) {
                Response::error('Invalid category_id filter', 422);
            }
            $where[] = 'p.category_id = :category_id';
            $params[':category_id'] = $catInt;
        }

        $gender = $request->query('gender');
        if (is_string($gender) && trim($gender) !== '') {
            $upperGender = strtoupper(trim($gender));
            if (!in_array($upperGender, self::ALLOWED_GENDERS, true)) {
                Response::error('Invalid gender filter', 422, ['gender' => 'Must be MEN, WOMEN, or UNISEX']);
            }
            $where[] = 'p.gender = :gender';
            $params[':gender'] = $upperGender;
        }

        $q = trim((string) ($request->query('q') ?? ''));
        if ($q !== '') {
            $where[] = '(p.name LIKE :q_name OR p.description LIKE :q_desc)';
            $like = '%' . $q . '%';
            $params[':q_name'] = $like;
            $params[':q_desc'] = $like;
        }

        $minPrice = $request->query('min_price');
        if ($minPrice !== null && $minPrice !== '') {
            if (!is_numeric($minPrice) || (float) $minPrice < 0) {
                Response::error('Invalid min_price filter', 422);
            }
            $where[] = 'p.price >= :min_price';
            $params[':min_price'] = (float) $minPrice;
        }

        $maxPrice = $request->query('max_price');
        if ($maxPrice !== null && $maxPrice !== '') {
            if (!is_numeric($maxPrice) || (float) $maxPrice < 0) {
                Response::error('Invalid max_price filter', 422);
            }
            $where[] = 'p.price <= :max_price';
            $params[':max_price'] = (float) $maxPrice;
        }

        $inStock = $request->query('in_stock');
        if ($inStock === '1' || $inStock === 'true') {
            $where[] = 'EXISTS (SELECT 1 FROM product_variants pv_s WHERE pv_s.product_id = p.id AND pv_s.stock > 0)';
        }

        $sortMap = [
            'newest' => 'p.created_at DESC, p.id DESC',
            'oldest' => 'p.created_at ASC, p.id ASC',
            'price_asc' => 'p.price ASC, p.id DESC',
            'price_desc' => 'p.price DESC, p.id DESC',
            'name_asc' => 'p.name ASC, p.id DESC',
        ];
        $sortKey = strtolower(trim((string) ($request->query('sort') ?? 'newest')));
        $orderBy = $sortMap[$sortKey] ?? $sortMap['newest'];

        $whereSql = $where === [] ? '' : ('WHERE ' . implode(' AND ', $where));
        $pdo = Database::getConnection();

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "SELECT p.id, p.category_id, c.name AS category_name, p.name, p.description,
                       p.gender, p.price, p.image_url, p.active, p.created_at
                FROM products p
                INNER JOIN categories c ON c.id = p.category_id
                {$whereSql}
                ORDER BY {$orderBy}
                LIMIT :limit OFFSET :offset";

        $stmt = $pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll();
        $products = $this->hydrateProductsWithVariants($pdo, $rows);

        Response::success($products, 'Products retrieved', 200, [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'total_pages' => $limit > 0 ? (int) ceil($total / $limit) : 0,
        ]);
    }

    public function show(Request $request): void
    {
        $id = Validator::parsePositiveInt($request->param('id'));
        if ($id === null) {
            Response::error('Invalid product id', 422);
        }

        $pdo = Database::getConnection();
        $product = $this->fetchProductById($pdo, $id);
        $isAdmin = ($request->user()['role'] ?? '') === 'ADMIN';

        if (!$product || (!$product['active'] && !$isAdmin)) {
            Response::error('Product not found', 404);
        }

        Response::success($product);
    }

    public function store(Request $request): void
    {
        $body = $request->body();
        $errors = [];

        $categoryId = Validator::parsePositiveInt($body['category_id'] ?? null);
        if ($categoryId === null) {
            $errors['category_id'] = 'Valid category_id is required';
        }

        $name = Validator::requireNonEmptyString($body, 'name', 200, $errors, 'Product name');
        $description = Validator::optionalString($body, 'description', 5000, $errors);
        $imageUrl = Validator::optionalString($body, 'image_url', 500, $errors);

        $gender = strtoupper(trim((string) ($body['gender'] ?? 'UNISEX')));
        if (!in_array($gender, self::ALLOWED_GENDERS, true)) {
            $errors['gender'] = 'Gender must be MEN, WOMEN, or UNISEX';
        }

        $priceRaw = $body['price'] ?? null;
        if (!is_numeric($priceRaw) || (int) $priceRaw < 0) {
            $errors['price'] = 'Price must be a non-negative integer';
        }
        $price = is_numeric($priceRaw) ? (int) round((float) $priceRaw) : 0;

        $active = array_key_exists('active', $body) ? (bool) $body['active'] : true;

        $variantsInput = $body['variants'] ?? [];
        if (!is_array($variantsInput)) {
            $errors['variants'] = 'Variants must be an array';
            $variantsInput = [];
        }

        $parsedVariants = $this->validateInitialVariants($variantsInput, $errors);

        if ($errors !== []) {
            Response::error('Validation failed', 422, $errors);
        }

        $pdo = Database::getConnection();
        $catStmt = $pdo->prepare('SELECT id FROM categories WHERE id = :id LIMIT 1');
        $catStmt->execute([':id' => $categoryId]);
        if (!$catStmt->fetch()) {
            Response::error('Category not found', 404, ['category_id' => 'Category does not exist']);
        }

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'INSERT INTO products (category_id, name, description, gender, price, image_url, active)
                 VALUES (:category_id, :name, :description, :gender, :price, :image_url, :active)'
            );
            $stmt->execute([
                ':category_id' => $categoryId,
                ':name' => $name,
                ':description' => $description,
                ':gender' => $gender,
                ':price' => $price,
                ':image_url' => $imageUrl,
                ':active' => $active ? 1 : 0,
            ]);

            $productId = (int) $pdo->lastInsertId();

            if ($parsedVariants !== []) {
                $varStmt = $pdo->prepare(
                    'INSERT INTO product_variants (product_id, size, color, stock)
                     VALUES (:product_id, :size, :color, :stock)'
                );
                foreach ($parsedVariants as $variant) {
                    $varStmt->execute([
                        ':product_id' => $productId,
                        ':size' => $variant['size'],
                        ':color' => $variant['color'],
                        ':stock' => $variant['stock'],
                    ]);
                }
            }

            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                Response::error('Duplicate size and color in variants', 409);
            }
            throw $e;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        Response::success($this->fetchProductById($pdo, $productId), 'Product created', 201);
    }

    public function update(Request $request): void
    {
        $id = Validator::parsePositiveInt($request->param('id'));
        if ($id === null) {
            Response::error('Invalid product id', 422);
        }

        $pdo = Database::getConnection();
        $existingStmt = $pdo->prepare('SELECT * FROM products WHERE id = :id LIMIT 1');
        $existingStmt->execute([':id' => $id]);
        $existing = $existingStmt->fetch();

        if (!$existing) {
            Response::error('Product not found', 404);
        }

        $body = $request->body();
        $errors = [];

        $categoryId = (int) $existing['category_id'];
        if (array_key_exists('category_id', $body)) {
            $parsedCat = Validator::parsePositiveInt($body['category_id']);
            if ($parsedCat === null) {
                $errors['category_id'] = 'Valid category_id is required';
            } else {
                $categoryId = $parsedCat;
            }
        }

        $name = array_key_exists('name', $body)
            ? Validator::requireNonEmptyString($body, 'name', 200, $errors, 'Product name')
            : $existing['name'];

        $description = array_key_exists('description', $body)
            ? Validator::optionalString($body, 'description', 5000, $errors)
            : $existing['description'];

        $imageUrl = array_key_exists('image_url', $body)
            ? Validator::optionalString($body, 'image_url', 500, $errors)
            : $existing['image_url'];

        $gender = $existing['gender'];
        if (array_key_exists('gender', $body)) {
            $gender = strtoupper(trim((string) $body['gender']));
            if (!in_array($gender, self::ALLOWED_GENDERS, true)) {
                $errors['gender'] = 'Gender must be MEN, WOMEN, or UNISEX';
            }
        }

        $price = (int) $existing['price'];
        if (array_key_exists('price', $body)) {
            if (!is_numeric($body['price']) || (int) $body['price'] < 0) {
                $errors['price'] = 'Price must be a non-negative integer';
            } else {
                $price = (int) round((float) $body['price']);
            }
        }

        $active = array_key_exists('active', $body) ? ((bool) $body['active'] ? 1 : 0) : (int) $existing['active'];

        if ($errors !== []) {
            Response::error('Validation failed', 422, $errors);
        }

        if ($categoryId !== (int) $existing['category_id']) {
            $catStmt = $pdo->prepare('SELECT id FROM categories WHERE id = :id LIMIT 1');
            $catStmt->execute([':id' => $categoryId]);
            if (!$catStmt->fetch()) {
                Response::error('Category not found', 404, ['category_id' => 'Category does not exist']);
            }
        }

        $stmt = $pdo->prepare(
            'UPDATE products
             SET category_id = :category_id, name = :name, description = :description,
                 gender = :gender, price = :price, image_url = :image_url, active = :active
             WHERE id = :id'
        );
        $stmt->execute([
            ':category_id' => $categoryId,
            ':name' => $name,
            ':description' => $description,
            ':gender' => $gender,
            ':price' => $price,
            ':image_url' => $imageUrl,
            ':active' => $active,
            ':id' => $id,
        ]);

        Response::success($this->fetchProductById($pdo, $id), 'Product updated');
    }

    public function destroy(Request $request): void
    {
        $id = Validator::parsePositiveInt($request->param('id'));
        if ($id === null) {
            Response::error('Invalid product id', 422);
        }

        $pdo = Database::getConnection();
        $exists = $pdo->prepare('SELECT id FROM products WHERE id = :id LIMIT 1');
        $exists->execute([':id' => $id]);
        if (!$exists->fetch()) {
            Response::error('Product not found', 404);
        }

        $hard = $request->query('hard') === 'true' || $request->query('hard') === '1';

        if (!$hard) {
            $stmt = $pdo->prepare('UPDATE products SET active = 0 WHERE id = :id');
            $stmt->execute([':id' => $id]);
            Response::success(null, 'Product deactivated');
        }

        $orderCheck = $pdo->prepare(
            'SELECT COUNT(*) FROM order_items oi
             INNER JOIN product_variants pv ON pv.id = oi.variant_id
             WHERE pv.product_id = :product_id'
        );
        $orderCheck->execute([':product_id' => $id]);
        if ((int) $orderCheck->fetchColumn() > 0) {
            Response::error(
                'Cannot permanently delete product with existing orders; deactivate it instead',
                409
            );
        }

        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM product_variants WHERE product_id = :id')->execute([':id' => $id]);
            $pdo->prepare('DELETE FROM products WHERE id = :id')->execute([':id' => $id]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        Response::success(null, 'Product permanently deleted');
    }

    private function validateInitialVariants(array $variantsInput, array &$errors): array
    {
        $parsed = [];
        $seen = [];

        foreach ($variantsInput as $idx => $item) {
            if (!is_array($item)) {
                $errors["variants.{$idx}"] = 'Each variant must be an object';
                continue;
            }

            $size = is_string($item['size'] ?? null) ? trim($item['size']) : '';
            $color = is_string($item['color'] ?? null) ? trim($item['color']) : '';
            $stockRaw = $item['stock'] ?? 0;

            if ($size === '' || mb_strlen($size) > 10) {
                $errors["variants.{$idx}.size"] = 'Size is required (max 10 chars)';
            }
            if ($color === '' || mb_strlen($color) > 30) {
                $errors["variants.{$idx}.color"] = 'Color is required (max 30 chars)';
            }
            if (!is_numeric($stockRaw) || (int) $stockRaw < 0) {
                $errors["variants.{$idx}.stock"] = 'Stock must be a non-negative integer';
            }

            $key = mb_strtolower($size) . '|' . mb_strtolower($color);
            if (isset($seen[$key])) {
                $errors["variants.{$idx}"] = 'Duplicate size and color combination';
                continue;
            }
            $seen[$key] = true;

            $parsed[] = [
                'size' => $size,
                'color' => $color,
                'stock' => (int) $stockRaw,
            ];
        }

        return $parsed;
    }

    private function fetchProductById(PDO $pdo, int $id): ?array
    {
        $stmt = $pdo->prepare(
            'SELECT p.id, p.category_id, c.name AS category_name, p.name, p.description,
                    p.gender, p.price, p.image_url, p.active, p.created_at
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             WHERE p.id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        $hydrated = $this->hydrateProductsWithVariants($pdo, [$row]);
        return $hydrated[0];
    }

    private function hydrateProductsWithVariants(PDO $pdo, array $rows): array
    {
        if ($rows === []) {
            return [];
        }

        $productIds = array_map(static fn (array $r): int => (int) $r['id'], $rows);
        $placeholders = implode(',', array_fill(0, count($productIds), '?'));

        $varStmt = $pdo->prepare(
            "SELECT id, product_id, size, color, stock
             FROM product_variants
             WHERE product_id IN ({$placeholders})
             ORDER BY id ASC"
        );
        $varStmt->execute($productIds);

        $variantsByProduct = [];
        foreach ($varStmt->fetchAll() as $v) {
            $pid = (int) $v['product_id'];
            $variantsByProduct[$pid][] = [
                'id' => (int) $v['id'],
                'product_id' => $pid,
                'size' => $v['size'],
                'color' => $v['color'],
                'stock' => (int) $v['stock'],
            ];
        }

        return array_map(static function (array $row) use ($variantsByProduct): array {
            $pid = (int) $row['id'];
            $variants = $variantsByProduct[$pid] ?? [];
            $totalStock = array_sum(array_column($variants, 'stock'));

            return [
                'id' => $pid,
                'category_id' => (int) $row['category_id'],
                'category_name' => $row['category_name'],
                'name' => $row['name'],
                'description' => $row['description'],
                'gender' => $row['gender'],
                'price' => (int) $row['price'],
                'image_url' => $row['image_url'],
                'active' => (bool) $row['active'],
                'created_at' => $row['created_at'],
                'total_stock' => $totalStock,
                'variants' => $variants,
            ];
        }, $rows);
    }
}
