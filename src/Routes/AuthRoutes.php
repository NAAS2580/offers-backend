<?php

declare(strict_types=1);

namespace App\Routes;

use App\Database;
use App\Jwt;

function registerAuthRoutes(\App\Router $router): void
{
    // POST /api/auth/login
    $router->post('/api/auth/login', function (array $params): array {
        $body  = json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];
        $email = trim($body['email'] ?? '');
        $pass  = $body['password'] ?? '';

        if ($email === '' || $pass === '') {
            http_response_code(400);
            return ['success' => false, 'message' => 'البريد الإلكتروني وكلمة المرور مطلوبان'];
        }

        $pdo  = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? AND status = "active" LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($pass, $user['password'])) {
            http_response_code(401);
            return ['success' => false, 'message' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة'];
        }

        $token = Jwt::encode([
            'id'    => $user['id'],
            'email' => $user['email'],
            'role'  => $user['role'],
        ]);

        unset($user['password']);
        return [
            'success' => true,
            'message' => 'تم تسجيل الدخول بنجاح',
            'data'    => ['user' => $user, 'token' => $token],
        ];
    });

    // POST /api/auth/register
    $router->post('/api/auth/register', function (array $params): array {
        $body  = json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];
        $name  = trim($body['name'] ?? '');
        $email = trim($body['email'] ?? '');
        $pass  = $body['password'] ?? '';
        $role  = in_array($body['role'] ?? '', ['citizen', 'merchant'], true) ? $body['role'] : 'citizen';
        $phone = trim($body['phone'] ?? '');

        if ($name === '' || $email === '' || $pass === '') {
            http_response_code(400);
            return ['success' => false, 'message' => 'الاسم والبريد الإلكتروني وكلمة المرور مطلوبة'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            return ['success' => false, 'message' => 'البريد الإلكتروني غير صالح'];
        }

        $pdo = Database::connection();

        // Check duplicate
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->execute([$email]);
        if ($check->fetch()) {
            http_response_code(409);
            return ['success' => false, 'message' => 'البريد الإلكتروني مسجل مسبقاً'];
        }

        $hashed = password_hash($pass, PASSWORD_BCRYPT);
        $ins    = $pdo->prepare('INSERT INTO users (name, email, password, role, phone, status) VALUES (?, ?, ?, ?, ?, "active")');
        $ins->execute([$name, $email, $hashed, $role, $phone ?: null]);
        $id = (int) $pdo->lastInsertId();

        $token = Jwt::encode(['id' => $id, 'email' => $email, 'role' => $role]);

        return [
            'success' => true,
            'message' => 'تم إنشاء الحساب بنجاح',
            'data'    => [
                'user'  => ['id' => $id, 'name' => $name, 'email' => $email, 'role' => $role, 'phone' => $phone],
                'token' => $token,
            ],
        ];
    });

    // GET /api/auth/profile  (requires token)
    $router->get('/api/auth/profile', function (array $params): array {
        $payload = Jwt::fromRequest();
        if (!$payload) {
            http_response_code(401);
            return ['success' => false, 'message' => 'غير مصرح به'];
        }

        $pdo  = Database::connection();
        $stmt = $pdo->prepare('SELECT id, name, email, role, phone, avatar_url, status, created_at FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$payload['id']]);
        $user = $stmt->fetch();

        if (!$user) {
            http_response_code(404);
            return ['success' => false, 'message' => 'المستخدم غير موجود'];
        }

        return ['success' => true, 'data' => $user];
    });

    // POST /api/auth/logout
    $router->post('/api/auth/logout', function (array $params): array {
        return ['success' => true, 'message' => 'تم تسجيل الخروج'];
    });
}
