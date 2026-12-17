<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use PDO;

/**
 * Admin endpoints for listing users and managing user roles.
 */
final class UserController
{
    private const ALLOWED_ROLES = ['CUSTOMER', 'ADMIN'];

    public function index(Request $request): void
    {
        [$page, $limit, $offset] = Validator::pagination($request, 20, 100);
        $role = $request->query('role');
        $q = trim((string) ($request->query('q') ?? ''));

        $where = [];
        $params = [];

        if (is_string($role) && $role !== '') {
            $upperRole = strtoupper(trim($role));
            if (!in_array($upperRole, self::ALLOWED_ROLES, true)) {
                Response::error('Invalid role filter', 422, ['role' => 'Must be CUSTOMER or ADMIN']);
            }
            $where[] = 'role = :role';
            $params[':role'] = $upperRole;
        }

        if ($q !== '') {
            $where[] = '(full_name LIKE :q_name OR email LIKE :q_email OR phone LIKE :q_phone)';
            $like = '%' . $q . '%';
            $params[':q_name'] = $like;
            $params[':q_email'] = $like;
            $params[':q_phone'] = $like;
        }

        $whereSql = $where === [] ? '' : ('WHERE ' . implode(' AND ', $where));
        $pdo = Database::getConnection();

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM users {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "SELECT id, full_name, email, phone, role, created_at
                FROM users
                {$whereSql}
                ORDER BY id DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $users = array_map(static function (array $row): array {
            $row['id'] = (int) $row['id'];
            return $row;
        }, $stmt->fetchAll());

        Response::success($users, 'Users retrieved', 200, [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'total_pages' => (int) ceil($total / $limit),
        ]);
    }

    public function show(Request $request): void
    {
        $id = Validator::parsePositiveInt($request->param('id'));
        if ($id === null) {
            Response::error('Invalid user id', 422);
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT id, full_name, email, phone, role, created_at FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $user = $stmt->fetch();

        if (!$user) {
            Response::error('User not found', 404);
        }

        $user['id'] = (int) $user['id'];
        Response::success($user);
    }

    public function updateRole(Request $request): void
    {
        $id = Validator::parsePositiveInt($request->param('id'));
        if ($id === null) {
            Response::error('Invalid user id', 422);
        }

        $role = strtoupper(trim((string) $request->body('role', '')));
        if (!in_array($role, self::ALLOWED_ROLES, true)) {
            Response::error('Validation failed', 422, ['role' => 'Role must be CUSTOMER or ADMIN']);
        }

        $currentUser = $request->user();
        if ((int) $currentUser['id'] === $id && $role !== 'ADMIN') {
            Response::error('You cannot remove your own ADMIN role', 400);
        }

        $pdo = Database::getConnection();
        $check = $pdo->prepare('SELECT id FROM users WHERE id = :id LIMIT 1');
        $check->execute([':id' => $id]);
        if (!$check->fetch()) {
            Response::error('User not found', 404);
        }

        $stmt = $pdo->prepare('UPDATE users SET role = :role WHERE id = :id');
        $stmt->execute([':role' => $role, ':id' => $id]);

        $fetch = $pdo->prepare(
            'SELECT id, full_name, email, phone, role, created_at FROM users WHERE id = :id LIMIT 1'
        );
        $fetch->execute([':id' => $id]);
        $user = $fetch->fetch();
        $user['id'] = (int) $user['id'];

        Response::success($user, 'User role updated');
    }
}
