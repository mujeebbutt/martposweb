<?php
// php/api/inventory/get_inventory_stats.php
header('Content-Type: application/json');
require_once __DIR__ . '/../../controllers/InventoryController.php';

$controller = new InventoryController();
$response = $controller->getInventoryStats();

echo json_encode($response);
?>