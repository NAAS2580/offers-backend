<?php

declare(strict_types=1);

namespace App\Routes;

use App\Database;
use App\Jwt;

function registerProductRoutes(\App\Router $router): void
{
    // GET /api/products  — public, with optional filters
    $router->get('/api/products', function (array $params): array {
        $pdo = Database::connection();

        // Query parameters
        $page     = max(1, (int) ($_GET['page'] ?? 1));
        $limit    = min(50, max(1, (int) ($_GET['limit'] ?? 12)));
        $offset   = ($page - 1) * $limit;
        $category = $_GET['category'] ?? '';
        $search   = $_GET['search'] ?? '';
        $sort     = $_GET['sort'] ?? 'created_at';
        $order    = strtoupper($_GET['order'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';

        $allowedSort = ['created_at', 'discount_price', 'expiry_date', 'name'];
        if (!in_array($sort, $allowedSort, true)) {
            $sort = 'created_at';
        }

        $where  = ['p.approved = 1', 'p.status = "active"', 'p.expiry_date >= CURDATE()'];
        $binds  = [];

        if ($category !== '') {
            $where[] = 'p.category = ?';
            $binds[] = $category;
        }
        if ($search !== '') {
            $where[] = '(p.name LIKE ? OR p.description LIKE ?)';
            $binds[] = "%$search%";
            $binds[] = "%$search%";
        }

        $whereSQL = 'WHERE ' . implode(' AND ', $where);

        // Total count
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p $whereSQL");
        $countStmt->execute($binds);
        $total = (int) $countStmt->fetchColumn();

        // Data
        $stmt = $pdo->prepare(
            "SELECT p.*,
                    DATEDIFF(p.expiry_date, CURDATE()) AS days_remaining,
                    u.name AS merchant_name
             FROM products p
             LEFT JOIN users u ON u.id = p.merchant_id
             $whereSQL
             ORDER BY p.$sort $order
             LIMIT :limit OFFSET :offset"
        );
        foreach ($binds as $i => $val) {
            $stmt->bindValue($i + 1, $val);
        }
        $stmt->bindValue(':limit',  $limit,  \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        $products = $stmt->fetchAll();

        return [
            'success' => true,
            'data'    => [
                'products'   => $products,
                'pagination' => [
                    'total'        => $total,
                    'current_page' => $page,
                    'per_page'     => $limit,
                    'total_pages'  => (int) ceil($total / $limit),
                ],
            ],
        ];
    });

    // GET /api/products/expiring-soon — public
    $router->get('/api/products/expiring-soon', function (array $params): array {
        $pdo  = Database::connection();
        $days = max(1, min(90, (int) ($_GET['days'] ?? 7)));

        $stmt = $pdo->prepare(
            "SELECT p.*,
                    DATEDIFF(p.expiry_date, CURDATE()) AS days_remaining,
                    u.name AS merchant_name
             FROM products p
             LEFT JOIN users u ON u.id = p.merchant_id
             WHERE p.approved = 1
               AND p.status = 'active'
               AND p.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
             ORDER BY p.expiry_date ASC
             LIMIT 20"
        );
        $stmt->execute([$days]);
        return ['success' => true, 'data' => ['products' => $stmt->fetchAll()]];
    });

    // GET /api/products/statistics — public
    $router->get('/api/products/statistics', function (array $params): array {
        $pdo  = Database::connection();
        $row  = $pdo->query(
            "SELECT
                COUNT(*) AS total,
                SUM(approved=1 AND status='active') AS active,
                SUM(approved=0) AS pending,
                SUM(expiry_date < CURDATE()) AS expired
             FROM products"
        )->fetch();
        return ['success' => true, 'data' => $row];
    });

    // GET /api/products/my/products — merchant (requires token)
    $router->get('/api/products/my/products', function (array $params): array {
        $payload = Jwt::fromRequest();
        if (!$payload) {
            http_response_code(401);
            return ['success' => false, 'message' => 'غير مصرح به'];
        }

        $pdo  = Database::connection();
        $page  = max(1, (int) ($_GET['page'] ?? 1));
        $limit = min(50, max(1, (int) ($_GET['limit'] ?? 12)));
        $offset = ($page - 1) * $limit;

        $count = $pdo->prepare('SELECT COUNT(*) FROM products WHERE merchant_id = ?');
        $count->execute([$payload['id']]);
        $total = (int) $count->fetchColumn();

        $stmt = $pdo->prepare(
            'SELECT * FROM products WHERE merchant_id = :mid ORDER BY created_at DESC LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue(':mid',    $payload['id'], \PDO::PARAM_INT);
        $stmt->bindValue(':limit',  $limit,         \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,        \PDO::PARAM_INT);
        $stmt->execute();

        return [
            'success' => true,
            'data'    => [
                'data'       => $stmt->fetchAll(),
                'pagination' => [
                    'total'      => $total,
                    'page'       => $page,
                    'limit'      => $limit,
                    'totalPages' => (int) ceil($total / $limit),
                ],
            ],
        ];
    });

    // GET /api/products/:id — public
    $router->get('/api/products/:id', function (array $params): array {
        $pdo  = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT p.*,
                    DATEDIFF(p.expiry_date, CURDATE()) AS days_remaining,
                    u.name AS merchant_name,
                    u.phone AS merchant_phone
             FROM products p
             LEFT JOIN users u ON u.id = p.merchant_id
             WHERE p.id = ? LIMIT 1'
        );
        $stmt->execute([(int) ($params['id'] ?? 0)]);
        $product = $stmt->fetch();

        if (!$product) {
            http_response_code(404);
            return ['success' => false, 'message' => 'المنتج غير موجود'];
        }

        return ['success' => true, 'data' => $product];
    });

    // POST /api/products — merchant (requires token)
    $router->post('/api/products', function (array $params): array {
        $payload = Jwt::fromRequest();
        if (!$payload) {
            http_response_code(401);
            return ['success' => false, 'message' => 'غير مصرح به'];
        }

        $body = json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];

        $name       = trim($body['name'] ?? '');
        $origPrice  = (float) ($body['original_price'] ?? 0);
        $discPrice  = isset($body['discount_price']) ? (float) $body['discount_price'] : null;
        $expiryDate = $body['expiry_date'] ?? '';
        $category   = $body['category'] ?? '';
        $description = $body['description'] ?? '';
        $qty        = max(0, (int) ($body['quantity_available'] ?? 1));

        if ($name === '' || $origPrice <= 0 || $expiryDate === '') {
            http_response_code(400);
            return ['success' => false, 'message' => 'اسم المنتج والسعر وتاريخ الانتهاء مطلوبة'];
        }

        $pdo  = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO products (name, description, original_price, discount_price, category, expiry_date, quantity_available, merchant_id, approved, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, "pending")'
        );
        $stmt->execute([$name, $description, $origPrice, $discPrice, $category, $expiryDate, $qty, $payload['id']]);
        $id = (int) $pdo->lastInsertId();

        $product = $pdo->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
        $product->execute([$id]);

        http_response_code(201);
        return ['success' => true, 'message' => 'تم إضافة المنتج بنجاح في انتظار الموافقة', 'data' => $product->fetch()];
    });
}
