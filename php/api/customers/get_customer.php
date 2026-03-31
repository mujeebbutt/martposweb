<?php
require_once __DIR__ . '/../../controllers/CustomerController.php';

header('Content-Type: application/json');

try {
    if (!isset($_GET['id']) || empty($_GET['id'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Customer ID is required'
        ]);
        exit;
    }
    
    $customerId = intval($_GET['id']);
    $controller = new CustomerController();
    $result = $controller->getCustomerById($customerId);
    
    echo json_encode($result);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}
?>