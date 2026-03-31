<?php
// php/api/inventory/get_inventory.php
header('Content-Type: application/json');
require_once __DIR__ . '/../../controllers/InventoryController.php';

$controller = new InventoryController();

// Get filters from query parameters
$filters = [
    'category_id' => $_GET['category_id'] ?? null,
    'low_stock' => isset($_GET['low_stock']) && $_GET['low_stock'] == 'true',
    'out_of_stock' => isset($_GET['out_of_stock']) && $_GET['out_of_stock'] == 'true',
    'search' => $_GET['search'] ?? null
];

$response = $controller->getInventory($filters);

echo json_encode($response);
?>