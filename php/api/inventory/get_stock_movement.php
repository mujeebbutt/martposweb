<?php
// php/api/inventory/get_movements.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../../config/database.php';

try {
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    // Get query parameters
    $productId = $_GET['product_id'] ?? '';
    $type = $_GET['type'] ?? '';
    $dateFrom = $_GET['date_from'] ?? '';
    $dateTo = $_GET['date_to'] ?? '';
    $limit = $_GET['limit'] ?? 100;
    $offset = $_GET['offset'] ?? 0;
    
    // Build query
    $sql = "SELECT 
        im.*,
        p.name as product_name,
        p.sku as product_sku,
        p.barcode as product_barcode,
        u.username as user_name,
        u.full_name as user_full_name
    FROM inventory_movements im
    LEFT JOIN products p ON im.product_id = p.id
    LEFT JOIN users u ON im.user_id = u.id
    WHERE 1=1";
    
    $params = [];
    
    if (!empty($productId)) {
        $sql .= " AND im.product_id = ?";
        $params[] = $productId;
    }
    
    if (!empty($type)) {
        $sql .= " AND im.movement_type = ?";
        $params[] = $type;
    }
    
    if (!empty($dateFrom)) {
        $sql .= " AND DATE(im.created_at) >= ?";
        $params[] = $dateFrom;
    }
    
    if (!empty($dateTo)) {
        $sql .= " AND DATE(im.created_at) <= ?";
        $params[] = $dateTo;
    }
    
    $sql .= " ORDER BY im.created_at DESC LIMIT ? OFFSET ?";
    $params[] = (int)$limit;
    $params[] = (int)$offset;
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    
    $movements = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get total count for pagination
    $countSql = "SELECT COUNT(*) as total FROM inventory_movements im WHERE 1=1";
    $countParams = [];
    
    if (!empty($productId)) {
        $countSql .= " AND im.product_id = ?";
        $countParams[] = $productId;
    }
    
    if (!empty($type)) {
        $countSql .= " AND im.movement_type = ?";
        $countParams[] = $type;
    }
    
    if (!empty($dateFrom)) {
        $countSql .= " AND DATE(im.created_at) >= ?";
        $countParams[] = $dateFrom;
    }
    
    if (!empty($dateTo)) {
        $countSql .= " AND DATE(im.created_at) <= ?";
        $countParams[] = $dateTo;
    }
    
    $countStmt = $db->prepare($countSql);
    $countStmt->execute($countParams);
    $total = $countStmt->fetch()['total'];
    
    echo json_encode([
        'success' => true,
        'data' => $movements,
        'pagination' => [
            'total' => $total,
            'limit' => (int)$limit,
            'offset' => (int)$offset,
            'has_more' => ($total > ($offset + $limit))
        ],
        'count' => count($movements),
        'message' => 'Inventory movements retrieved successfully'
    ], JSON_PRETTY_PRINT | JSON_NUMERIC_CHECK);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch inventory movements',
        'error' => $e->getMessage()
    ]);
}
?>