<?php
// php/api/customers/get_customers.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    require_once '../../controllers/CustomerController.php';
    
    $controller = new CustomerController();
    
    // Get filters from query parameters
    $filters = [];
    if (isset($_GET['search'])) $filters['search'] = $_GET['search'];
    if (isset($_GET['membership'])) $filters['membership'] = $_GET['membership'];
    if (isset($_GET['status'])) $filters['status'] = $_GET['status'];
    
    // Get customers
    $result = $controller->getCustomers($filters);
    
    // Add debug info
    $result['debug'] = [
        'request_method' => $_SERVER['REQUEST_METHOD'],
        'query_params' => $_GET,
        'filters_applied' => $filters,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    echo json_encode($result, JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage(),
        'data' => [],
        'total' => 0
    ], JSON_PRETTY_PRINT);
}
?>