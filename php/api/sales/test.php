<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/SaleController.php';

$controller = new SaleController();
$result = $controller->getSales(['limit' => 5]);

header('Content-Type: application/json');
echo json_encode($result);
?>