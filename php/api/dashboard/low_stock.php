<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once '../../../config/database.php';

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();

    $stmt = $pdo->prepare("
        SELECT 
            name,
            stock,
            min_stock,
            (min_stock - stock) as needed
        FROM products 
        WHERE stock <= min_stock 
        AND is_active = 1
        ORDER BY (min_stock - stock) DESC 
        LIMIT 10
    ");
    
    $stmt->execute();
    $items = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'items' => $items
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'items' => []
    ]);
}
?>