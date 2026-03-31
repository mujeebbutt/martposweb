<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once '../../../config/database.php';

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();

    // Get recent sales
    $stmt = $pdo->prepare("
        SELECT 
            'sale' as type,
            CONCAT('Sale #', invoice_no) as description,
            sale_date as time,
            'fa-shopping-cart' as icon
        FROM sales 
        WHERE sale_status = 'completed'
        ORDER BY sale_date DESC 
        LIMIT 5
    ");
    
    $stmt->execute();
    $activities = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'activities' => $activities
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'activities' => []
    ]);
}
?>