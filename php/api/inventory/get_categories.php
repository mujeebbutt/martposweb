<?php
// php/api/inventory/get_categories.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../../config/database.php';

try {
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    // Get query parameters
    $search = $_GET['search'] ?? '';
    $activeOnly = isset($_GET['active']) ? (bool)$_GET['active'] : true;
    
    // Build query
    $sql = "SELECT 
        id,
        name,
        description,
        parent_id,
        is_active,
        created_at,
        updated_at
    FROM categories 
    WHERE 1=1";
    
    $params = [];
    
    if ($activeOnly) {
        $sql .= " AND is_active = TRUE";
    }
    
    if (!empty($search)) {
        $sql .= " AND (name LIKE ? OR description LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    $sql .= " ORDER BY name";
    
    $stmt = $db->prepare($sql);
    
    if (!empty($params)) {
        $stmt->execute($params);
    } else {
        $stmt->execute();
    }
    
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $categories,
        'count' => count($categories),
        'message' => 'Categories retrieved successfully'
    ], JSON_PRETTY_PRINT | JSON_NUMERIC_CHECK);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch categories',
        'error' => $e->getMessage()
    ]);
}
?>