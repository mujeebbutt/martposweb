<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../controllers/ProductController.php';

try {
    $db = Database::getInstance()->getConnection();
    $controller = new ProductController($db);

    $success = $controller->updateProduct($_POST);

    echo json_encode([
        "success" => $success,
        "message" => $success ? "Product updated successfully" : "Failed to update product"
    ]);
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}