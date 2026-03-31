<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config/database.php';

try {
    if (!isset($_GET['id'])) {
        throw new Exception("Product ID is required");
    }

    $id = (int)$_GET['id'];
    $db = Database::getInstance();
    $conn = $db->getConnection();

    // First check if product exists
    $checkSql = "SELECT id FROM products WHERE id = ?";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->execute([$id]);
    
    if (!$checkStmt->fetch()) {
        throw new Exception("Product not found");
    }

    // Delete the product
    $deleteSql = "DELETE FROM products WHERE id = ?";
    $deleteStmt = $conn->prepare($deleteSql);
    $success = $deleteStmt->execute([$id]);

    echo json_encode([
        "success" => $success,
        "message" => $success ? "Product deleted successfully" : "Failed to delete product"
    ]);
} catch (Exception $e) {
    echo json_encode([
        "success" => false, 
        "message" => $e->getMessage()
    ]);
}
?>