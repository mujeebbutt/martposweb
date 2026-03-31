<?php
// php/api/inventory/update_stock.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../../config/database.php';

try {
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Invalid JSON input');
    }
    
    // Validate required fields
    $required = ['product_id', 'adjustment_type', 'quantity', 'new_stock', 'user_id'];
    foreach ($required as $field) {
        if (!isset($input[$field])) {
            throw new Exception("Missing required field: $field");
        }
    }
    
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    // Begin transaction
    $db->beginTransaction();
    
    // 1. Get current product details
    $productSql = "SELECT * FROM products WHERE id = ?";
    $productStmt = $db->prepare($productSql);
    $productStmt->execute([$input['product_id']]);
    $product = $productStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$product) {
        throw new Exception('Product not found');
    }
    
    $oldStock = $product['stock'];
    $newStock = (int)$input['new_stock'];
    
    // 2. Update product stock
    $updateSql = "UPDATE products SET stock = ?, updated_at = NOW() WHERE id = ?";
    $updateStmt = $db->prepare($updateSql);
    $updateStmt->execute([$newStock, $input['product_id']]);
    
    // 3. Record inventory movement
    $movementSql = "INSERT INTO inventory_movements 
                    (product_id, user_id, movement_type, quantity, previous_stock, new_stock, 
                     reference_type, reference_id, notes, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
    
    $movementStmt = $db->prepare($movementSql);
    $movementStmt->execute([
        $input['product_id'],
        $input['user_id'],
        $input['adjustment_type'] . '_adjustment',
        $input['quantity'],
        $oldStock,
        $newStock,
        'manual_adjustment',
        null,
        $input['reason'] ?? ($input['notes'] ?? 'Manual stock adjustment')
    ]);
    
    // 4. Check if we need to create low stock alert
    if ($newStock <= $product['reorder_level'] && $newStock > 0) {
        $alertSql = "INSERT INTO inventory_alerts 
                     (product_id, alert_type, severity, message, is_resolved, created_at)
                     VALUES (?, 'low_stock', 'warning', ?, FALSE, NOW())
                     ON DUPLICATE KEY UPDATE 
                     is_resolved = FALSE, updated_at = NOW()";
        
        $alertStmt = $db->prepare($alertSql);
        $alertMessage = "Product '{$product['name']}' is low on stock. Current: {$newStock}, Minimum: {$product['reorder_level']}";
        $alertStmt->execute([$input['product_id'], $alertMessage]);
    }
    
    // 5. Check if product is now out of stock
    if ($newStock <= 0) {
        $alertSql = "INSERT INTO inventory_alerts 
                     (product_id, alert_type, severity, message, is_resolved, created_at)
                     VALUES (?, 'out_of_stock', 'critical', ?, FALSE, NOW())
                     ON DUPLICATE KEY UPDATE 
                     is_resolved = FALSE, updated_at = NOW()";
        
        $alertStmt = $db->prepare($alertSql);
        $alertMessage = "Product '{$product['name']}' is out of stock.";
        $alertStmt->execute([$input['product_id'], $alertMessage]);
    }
    
    // Commit transaction
    $db->commit();
    
    // Return success
    echo json_encode([
        'success' => true,
        'message' => 'Stock updated successfully',
        'data' => [
            'product_id' => $input['product_id'],
            'product_name' => $product['name'],
            'old_stock' => $oldStock,
            'new_stock' => $newStock,
            'adjustment' => $input['quantity'],
            'adjustment_type' => $input['adjustment_type']
        ]
    ], JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    // Rollback on error
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to update stock',
        'error' => $e->getMessage()
    ]);
}
?>