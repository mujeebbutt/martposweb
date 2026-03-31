<?php
// php/api/customers/delete_customer.php
header('Content-Type: application/json');
require_once __DIR__ . '/../../controllers/CustomerController.php';

$controller = new CustomerController();

if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $customerId = isset($_GET['id']) ? (int)$_GET['id'] : null;
    
    if (!$customerId) {
        echo json_encode(['success' => false, 'message' => 'Customer ID is required']);
        exit;
    }
    
    $response = $controller->deleteCustomer($customerId);
    echo json_encode($response);
    
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>