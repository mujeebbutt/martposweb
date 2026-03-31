<?php
// php/api/inventory/get_low_stock.php
header('Content-Type: application/json');
require_once __DIR__ . '/../../controllers/InventoryController.php';

$controller = new InventoryController();
$threshold = isset($_GET['threshold']) ? (int)$_GET['threshold'] : null;

$response = $controller->getLowStockAlerts($threshold);

echo json_encode($response);
?>