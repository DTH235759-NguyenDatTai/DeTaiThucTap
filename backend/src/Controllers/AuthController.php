<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Core\Jwt;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;

/**
 * Handles user registration, login, profile updates, and password changes.
 */
final class AuthController
{
    public function register(Request $request): void
    {
        $body = $request->body();
        $errors = [];

        $fullName = Validator::requireNonEmptyString($body, 'full_name', 100, $errors, 'Full name');
        $email = strtolower(Validator::requireNonEmptyString($body, 'email', 150, $errors, 'Email'));
        $password = $body['password'] ?? '';
        $phone = Validator::optionalString($body, 'phone', 20, $errors);

        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Email format is invalid';
        }

        if (!is_string($password) || strlen($password) < 6) {
            $errors['password'] = 'Password must be at least 6 characters';
        } elseif (strlen($password) > 72) {
            $errors['password'] = 'Password must not exceed 72 characters';
        }

        if ($errors !== []) {
            Response::error('Validation failed', 422, $errors);
        }

        $pdo = Database::getConnection();
        $checkStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $checkStmt->execute([':email' => $email]);
        if ($checkStmt->fetch()) {
            Response::error('Email is already registered', 409, ['email' => 'Email already exists']);
        }

        $passwordHash = password_hash($password, PASSWORD_BCRYPT);

        $insertStmt = $pdo->prepare(
            'INSERT INTO users (full_name, email, password_hash, phone, role)
             VALUES (:full_name, :email, :password_hash, :phone, :role)'
        );
        $insertStmt->execute([
            ':full_name' => $fullName,
            ':email' => $email,
            ':password_hash' => $passwordHash,
            ':phone' => $phone,
            ':role' => 'CUSTOMER',
        ]);

        $userId = (int) $pdo->lastInsertId();
        $user = $this->findUserPublicById($userId);
        $token = $this->issueToken($user);

        Response::success([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $user,
        ], 'Registration successful', 201);
    }

    public function login(Request $request): void
    {
        $body = $request->body();
        $errors = [];

        $email = strtolower(Validator::requireNonEmptyString($body, 'email', 150, $errors, 'Email'));
        $password = $body['password'] ?? '';

        if (!is_string($password) || $password === '') {
            $errors['password'] = 'Password is required';
        }

        if ($errors !== []) {
            Response::error('Validation failed', 422, $errors);
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT id, full_name, email, password_hash, phone, role, created_at
             FROM users WHERE email = :email LIMIT 1'
        );
        $stmt->execute([':email' => $email]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($password, $row['password_hash'])) {
            Response::error('Invalid email or password', 401);
        }

        unset($row['password_hash']);
        $row['id'] = (int) $row['id'];
        $token = $this->issueToken($row);

        Response::success([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $row,
        ], 'Login successful');
    }

    public function me(Request $request): void
    {
        Response::success($request->user());
    }

    public function updateProfile(Request $request): void
    {
        $currentUser = $request->user();
        $body = $request->body();
        $errors = [];

        $fullName = array_key_exists('full_name', $body)
            ? Validator::requireNonEmptyString($body, 'full_name', 100, $errors, 'Full name')
            : $currentUser['full_name'];

        $phone = array_key_exists('phone', $body)
            ? Validator::optionalString($body, 'phone', 20, $errors)
            : $currentUser['phone'];

        if ($errors !== []) {
            Response::error('Validation failed', 422, $errors);
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE users SET full_name = :full_name, phone = :phone WHERE id = :id'
        );
        $stmt->execute([
            ':full_name' => $fullName,
            ':phone' => $phone,
            ':id' => $currentUser['id'],
        ]);

        Response::success($this->findUserPublicById((int) $currentUser['id']), 'Profile updated');
    }

    public function changePassword(Request $request): void
    {
        $currentUser = $request->user();
        $body = $request->body();
        $errors = [];

        $currentPassword = $body['current_password'] ?? '';
        $newPassword = $body['new_password'] ?? '';

        if (!is_string($currentPassword) || $currentPassword === '') {
            $errors['current_password'] = 'Current password is required';
        }

        if (!is_string($newPassword) || strlen($newPassword) < 6) {
            $errors['new_password'] = 'New password must be at least 6 characters';
        } elseif (strlen($newPassword) > 72) {
            $errors['new_password'] = 'New password must not exceed 72 characters';
        }

        if ($errors !== []) {
            Response::error('Validation failed', 422, $errors);
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $currentUser['id']]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($currentPassword, $row['password_hash'])) {
            Response::error('Current password is incorrect', 400);
        }

        $updateStmt = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $updateStmt->execute([
            ':hash' => password_hash($newPassword, PASSWORD_BCRYPT),
            ':id' => $currentUser['id'],
        ]);

        Response::success(null, 'Password changed successfully');
    }

    private function findUserPublicById(int $id): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT id, full_name, email, phone, role, created_at FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $user = $stmt->fetch();
        $user['id'] = (int) $user['id'];
        return $user;
    }

    private function issueToken(array $user): string
    {
        return Jwt::encode([
            'sub' => (int) $user['id'],
            'email' => $user['email'],
            'role' => $user['role'],
        ]);
    }
}
