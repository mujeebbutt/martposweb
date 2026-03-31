<?php
// php/api/customers/get_customer_purchases.php
header('Content-Type: application/json');
require_once __DIR__ . '/../../controllers/CustomerController.php';

$controller = new CustomerController();

$customerId = isset($_GET['id']) ? (int)$_GET['id'] : null;
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;

if (!$customerId) {
    echo json_encode(['success' => false, 'message' => 'Customer ID is required']);
    exit;
}

$response = $controller->getCustomerPurchases($customerId, $limit);

echo json_encode($response);
?>