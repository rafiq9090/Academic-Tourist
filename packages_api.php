<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $db = get_db();
    $limit = isset($_GET['limit']) ? max(0, (int)$_GET['limit']) : 0;
    $q = isset($_GET['q']) ? trim((string)$_GET['q']) : '';

    $sql = 'SELECT id, title, location, duration_days, group_size, price, image_path, description FROM packages WHERE is_active = 1';
    $params = [];
    if ($q !== '') {
        $sql .= ' AND (title LIKE :q OR location LIKE :q OR description LIKE :q)';
        $params[':q'] = '%' . $q . '%';
    }
    $sql .= ' ORDER BY id DESC';
    if ($limit > 0) {
        $sql .= ' LIMIT ' . $limit;
    }

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'packages' => $rows]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error fetching packages']);
}

