<?php
// php/api/inventory/get_alerts.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../../config/database.php';

try {
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    // Get query parameters
    $type = $_GET['type'] ?? '';
    $severity = $_GET['severity'] ?? '';
    $resolved = isset($_GET['resolved']) ? (bool)$_GET['resolved'] : false;
    $limit = $_GET['limit'] ?? 50;
    
    // Build query
    $sql = "SELECT 
        ia.*,
        p.name as product_name,
        p.sku as product_sku,
        p.stock as current_stock,
        p.reorder_level as reorder_level
    FROM inventory_alerts ia
    LEFT JOIN products p ON ia.product_id = p.id
    WHERE 1=1";
    
    $params = [];
    
    if (!empty($type)) {
        $sql .= " AND ia.alert_type = ?";
        $params[] = $type;
    }
    
    if (!empty($severity)) {
        $sql .= " AND ia.severity = ?";
        $params[] = $severity;
    }
    
    if (!$resolved) {
        $sql .= " AND ia.is_resolved = FALSE";
    } else {
        $sql .= " AND ia.is_resolved = TRUE";
    }
    
    $sql .= " ORDER BY 
        CASE ia.severity
            WHEN 'critical' THEN 1
            WHEN 'high' THEN 2
            WHEN 'medium' THEN 3
            WHEN 'low' THEN 4
            ELSE 5
        END,
        ia.created_at DESC
    LIMIT ?";
    
    $params[] = (int)$limit;
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    
    $alerts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get alert counts
    $countSql = "SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN severity = 'critical' THEN 1 ELSE 0 END) as critical_count,
        SUM(CASE WHEN severity = 'high' THEN 1 ELSE 0 END) as high_count,
        SUM(CASE WHEN severity = 'medium' THEN 1 ELSE 0 END) as medium_count,
        SUM(CASE WHEN severity = 'low' THEN 1 ELSE 0 END) as low_count,
        SUM(CASE WHEN is_resolved = TRUE THEN 1 ELSE 0 END) as resolved_count
    FROM inventory_alerts";
    
    $countStmt = $db->prepare($countSql);
    $countStmt->execute();
    $counts = $countStmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $alerts,
        'counts' => $counts,
        'count' => count($alerts),
        'message' => 'Inventory alerts retrieved successfully'
    ], JSON_PRETTY_PRINT | JSON_NUMERIC_CHECK);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch inventory alerts',
        'error' => $e->getMessage()
    ]);
}
?>