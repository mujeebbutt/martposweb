<?php
// php/api/customers/get_customer_stats.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    require_once '../../controllers/CustomerController.php';
    
    $controller = new CustomerController();
    $result = $controller->getCustomerStats();
    
    // Add debug info
    $result['debug'] = [
        'timestamp' => date('Y-m-d H:i:s'),
        'endpoint' => 'get_customer_stats'
    ];
    
    echo json_encode($result, JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage(),
        'data' => []
    ], JSON_PRETTY_PRINT);
}
?>