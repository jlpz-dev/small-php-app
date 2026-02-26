<?php

function get_assets(PDO $pdo, array $filters = []): array {
    $conditions = [];
    $params = [];
    
    if (!empty($filters['department'])) {
        $conditions[] = 'department = :department';
        $params[':department'] = $filters['department'];
    }

    if (!empty($filters['date_from'])) {
        $conditions[] = 'DATE(created_at) >= :date_from';
        $params[':date_from'] = $filters['date_from'];
    }

    if (!empty($filters['date_to'])) {
        $conditions[] = 'DATE(created_at) >= :date_to';
        $params[':date_to'] = $filters['date_to'];
    }

    $sql = "SELECT * FROM assets";
    if ($conditions) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }
    $sql .= " ORDER BY created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

require_once __DIR__ . '/db.php';

return get_assets($pdo);