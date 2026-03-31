<?php
// php/api/inventory/get_products.php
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
    $categoryId = $_GET['category_id'] ?? '';
    $barcode = $_GET['barcode'] ?? '';
    $lowStock = isset($_GET['low_stock']) ? (bool)$_GET['low_stock'] : false;
    $outOfStock = isset($_GET['out_of_stock']) ? (bool)$_GET['out_of_stock'] : false;
    $activeOnly = isset($_GET['active']) ? (bool)$_GET['active'] : true;
    
    // Build query for inventory
    $sql = "SELECT 
        p.*,
        c.name as category_name,
        c.description as category_description,
        (p.stock <= p.reorder_level) as is_low_stock,
        (p.stock <= 0) as is_out_of_stock,
        (p.stock > p.reorder_level AND p.stock > 0) as is_in_stock,
        (p.price * p.stock) as stock_value,
        (p.cost * p.stock) as cost_value,
        ((p.price - p.cost) * p.stock) as profit_value
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE 1=1";
    
    $params = [];
    
    if ($activeOnly) {
        $sql .= " AND p.is_active = TRUE";
    }
    
    if (!empty($search)) {
        $sql .= " AND (p.name LIKE ? OR p.description LIKE ? OR p.sku LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    if (!empty($categoryId) && is_numeric($categoryId)) {
        $sql .= " AND p.category_id = ?";
        $params[] = $categoryId;
    }
    
    if (!empty($barcode)) {
        $sql .= " AND p.barcode = ?";
        $params[] = $barcode;
    }
    
    if ($lowStock) {
        $sql .= " AND p.stock <= p.reorder_level AND p.stock > 0";
    }
    
    if ($outOfStock) {
        $sql .= " AND p.stock <= 0";
    }
    
    $sql .= " ORDER BY p.stock ASC, p.name";
    
    $stmt = $db->prepare($sql);
    
    if (!empty($params)) {
        $stmt->execute($params);
    } else {
        $stmt->execute();
    }
    
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate inventory statistics
    $stats = [
        'total_items' => 0,
        'total_value' => 0,
        'total_cost' => 0,
        'total_profit' => 0,
        'low_stock_count' => 0,
        'out_of_stock_count' => 0,
        'in_stock_count' => 0
    ];
    
    foreach ($products as &$product) {
        $stats['total_items']++;
        $stats['total_value'] += $product['stock_value'] ?? 0;
        $stats['total_cost'] += $product['cost_value'] ?? 0;
        $stats['total_profit'] += $product['profit_value'] ?? 0;
        
        if ($product['stock'] <= 0) {
            $stats['out_of_stock_count']++;
        } elseif ($product['stock'] <= $product['reorder_level']) {
            $stats['low_stock_count']++;
        } else {
            $stats['in_stock_count']++;
        }
        
        // Add inventory-specific fields
        $product['stock_status'] = $product['stock'] <= 0 ? 'out_of_stock' : 
                                  ($product['stock'] <= $product['reorder_level'] ? 'low_stock' : 'in_stock');
        
        $product['needs_reorder'] = $product['stock'] <= $product['reorder_level'];
        $product['reorder_quantity'] = max(0, $product['max_stock'] - $product['stock']);
    }
    
    echo json_encode([
        'success' => true,
        'data' => $products,
        'stats' => $stats,
        'count' => count($products),
        'message' => 'Inventory products retrieved successfully'
    ], JSON_PRETTY_PRINT | JSON_NUMERIC_CHECK);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch inventory products',
        'error' => $e->getMessage()
    ]);
}
?>