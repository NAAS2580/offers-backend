<?php

declare(strict_types=1);

namespace App\Routes;

use App\Database;
use App\Jwt;

function registerCategoryRoutes(\App\Router $router): void
{
    // GET /api/categories — public
    $router->get('/api/categories', function (array $params): array {
        $pdo  = Database::connection();
        $stmt = $pdo->query('SELECT * FROM categories WHERE active = 1 ORDER BY name ASC');
        return ['success' => true, 'data' => $stmt->fetchAll()];
    });

    // GET /api/categories/:id — public
    $router->get('/api/categories/:id', function (array $params): array {
        $pdo  = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
        $stmt->execute([(int) ($params['id'] ?? 0)]);
        $cat  = $stmt->fetch();
        if (!$cat) {
            http_response_code(404);
            return ['success' => false, 'message' => 'الفئة غير موجودة'];
        }
        return ['success' => true, 'data' => $cat];
    });

    // POST /api/categories — admin only
    $router->post('/api/categories', function (array $params): array {
        $payload = Jwt::fromRequest();
        if (!$payload || $payload['role'] !== 'admin') {
            http_response_code(403);
            return ['success' => false, 'message' => 'غير مصرح به — يتطلب صلاحية مدير'];
        }

        $body    = json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];
        $name    = trim($body['name'] ?? '');
        $nameAr  = trim($body['name_ar'] ?? $name);
        $nameEn  = trim($body['name_en'] ?? '');
        $icon    = $body['icon'] ?? null;

        if ($name === '') {
            http_response_code(400);
            return ['success' => false, 'message' => 'اسم الفئة مطلوب'];
        }

        $pdo  = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO categories (name, name_ar, name_en, icon, active) VALUES (?, ?, ?, ?, 1)'
        );
        $stmt->execute([$name, $nameAr, $nameEn, $icon]);
        $id = (int) $pdo->lastInsertId();

        $row = $pdo->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
        $row->execute([$id]);

        http_response_code(201);
        return ['success' => true, 'message' => 'تم إنشاء الفئة', 'data' => $row->fetch()];
    });
}
