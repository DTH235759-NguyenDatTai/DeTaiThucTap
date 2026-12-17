<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use PDOException;

/**
 * CRUD endpoints for product categories.
 */
final class CategoryController
{
    public function index(Request $request): void
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT c.id, c.name, COUNT(CASE WHEN p.active = 1 THEN 1 END) AS active_product_count,
                       COUNT(p.id) AS total_product_count
                FROM categories c
                LEFT JOIN products p ON p.category_id = c.id
                GROUP BY c.id, c.name
                ORDER BY c.id ASC';

        $rows = $pdo->query($sql)->fetchAll();
        $categories = array_map(static function (array $row): array {
            return [
                'id' => (int) $row['id'],
                'name' => $row['name'],
                'active_product_count' => (int) $row['active_product_count'],
                'total_product_count' => (int) $row['total_product_count'],
            ];
        }, $rows);

        Response::success($categories);
    }

    public function show(Request $request): void
    {
        $id = Validator::parsePositiveInt($request->param('id'));
        if ($id === null) {
            Response::error('Invalid category id', 422);
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT id, name FROM categories WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $category = $stmt->fetch();

        if (!$category) {
            Response::error('Category not found', 404);
        }

        $category['id'] = (int) $category['id'];
        Response::success($category);
    }

    public function store(Request $request): void
    {
        $errors = [];
        $name = Validator::requireNonEmptyString($request->body(), 'name', 100, $errors, 'Category name');
        if ($errors !== []) {
            Response::error('Validation failed', 422, $errors);
        }

        $pdo = Database::getConnection();
        try {
            $stmt = $pdo->prepare('INSERT INTO categories (name) VALUES (:name)');
            $stmt->execute([':name' => $name]);
        } catch (PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                Response::error('Category name already exists', 409, ['name' => 'Duplicate category name']);
            }
            throw $e;
        }

        $id = (int) $pdo->lastInsertId();
        Response::success(['id' => $id, 'name' => $name], 'Category created', 201);
    }

    public function update(Request $request): void
    {
        $id = Validator::parsePositiveInt($request->param('id'));
        if ($id === null) {
            Response::error('Invalid category id', 422);
        }

        $errors = [];
        $name = Validator::requireNonEmptyString($request->body(), 'name', 100, $errors, 'Category name');
        if ($errors !== []) {
            Response::error('Validation failed', 422, $errors);
        }

        $pdo = Database::getConnection();
        $exists = $pdo->prepare('SELECT id FROM categories WHERE id = :id LIMIT 1');
        $exists->execute([':id' => $id]);
        if (!$exists->fetch()) {
            Response::error('Category not found', 404);
        }

        try {
            $stmt = $pdo->prepare('UPDATE categories SET name = :name WHERE id = :id');
            $stmt->execute([':name' => $name, ':id' => $id]);
        } catch (PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                Response::error('Category name already exists', 409, ['name' => 'Duplicate category name']);
            }
            throw $e;
        }

        Response::success(['id' => $id, 'name' => $name], 'Category updated');
    }

    public function destroy(Request $request): void
    {
        $id = Validator::parsePositiveInt($request->param('id'));
        if ($id === null) {
            Response::error('Invalid category id', 422);
        }

        $pdo = Database::getConnection();
        $exists = $pdo->prepare('SELECT id FROM categories WHERE id = :id LIMIT 1');
        $exists->execute([':id' => $id]);
        if (!$exists->fetch()) {
            Response::error('Category not found', 404);
        }

        $prodCountStmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id = :id');
        $prodCountStmt->execute([':id' => $id]);
        if ((int) $prodCountStmt->fetchColumn() > 0) {
            Response::error('Cannot delete category because it still has products', 409);
        }

        $stmt = $pdo->prepare('DELETE FROM categories WHERE id = :id');
        $stmt->execute([':id' => $id]);

        Response::success(null, 'Category deleted');
    }
}
