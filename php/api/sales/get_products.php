<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../../config/database.php';

try {
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    // Get search parameters
    $search = $_GET['search'] ?? '';
    $categoryId = $_GET['category_id'] ?? '';
    $barcode = $_GET['barcode'] ?? '';
    $limit = $_GET['limit'] ?? 50;
    
    // Build query
    $sql = "SELECT 
        p.*,
        c.name as category_name,
        (p.stock <= p.reorder_level) as low_stock,
        (p.stock <= p.min_stock) as critical_stock
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.is_active = TRUE";
    
    $params = [];
    
    if (!empty($search)) {
        $sql .= " AND (p.name LIKE :search OR p.barcode LIKE :search OR p.sku LIKE :search)";
        $params[':search'] = "%$search%";
    }
    
    if (!empty($categoryId) && is_numeric($categoryId)) {
        $sql .= " AND p.category_id = :category_id";
        $params[':category_id'] = $categoryId;
    }
    
    if (!empty($barcode)) {
        $sql .= " AND p.barcode = :barcode";
        $params[':barcode'] = $barcode;
    }
    
    $sql .= " ORDER BY p.name LIMIT :limit";
    $params[':limit'] = (int)$limit;
    
    $stmt = $db->prepare($sql);
    
    foreach ($params as $key => $value) {
        $type = PDO::PARAM_STR;
        if ($key === ':category_id' || $key === ':limit') $type = PDO::PARAM_INT;
        $stmt->bindValue($key, $value, $type);
    }
    
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format response
    foreach ($products as &$product) {
        // Add quick access properties
        $product['available'] = $product['stock'] > 0;
        $product['display_price'] = number_format($product['price'], 2);
        $product['profit_margin'] = $product['price'] - $product['cost'];
    }
    
    echo json_encode([
        'success' => true,
        'count' => count($products),
        'data' => $products
    ], JSON_PRETTY_PRINT | JSON_NUMERIC_CHECK);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch products',
        'error' => $e->getMessage()
    ]);
}
?>