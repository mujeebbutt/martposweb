<?php
// php/api/products/add_product.php

// Turn off error reporting
error_reporting(0);
ini_set('display_errors', 0);

// Start output buffering
ob_start();

// Set JSON header
header('Content-Type: application/json');

try {
    // Get base directory
    $baseDir = dirname(dirname(dirname(__FILE__)));
    
    // Include database config
    require_once $baseDir . '/config/database.php';
    
    // Create database connection
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    // Get POST data
    $postData = $_POST;
    
    // Validate required fields
    if (empty($postData['productName'])) {
        throw new Exception("Product name is required");
    }
    
    if (empty($postData['barcode'])) {
        throw new Exception("Barcode is required");
    }
    
    if (empty($postData['category'])) {
        throw new Exception("Category is required");
    }
    
    // Get or create category ID
    $categoryId = null;
    $categoryStmt = $conn->prepare("SELECT id FROM categories WHERE name = ?");
    $categoryStmt->execute([$postData['category']]);
    $category = $categoryStmt->fetch();
    
    if ($category) {
        $categoryId = $category['id'];
    } else {
        // Create new category
        $createCatStmt = $conn->prepare("INSERT INTO categories (name) VALUES (?)");
        $createCatStmt->execute([$postData['category']]);
        $categoryId = $conn->lastInsertId();
    }
    
    // Prepare SQL query
    $sql = "INSERT INTO products 
            (name, barcode, category_id, price, cost, stock, min_stock, supplier, description) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    
    // Execute query
    $success = $stmt->execute([
        htmlspecialchars(trim($postData['productName'])),
        htmlspecialchars(trim($postData['barcode'])),
        $categoryId,
        floatval($postData['salePrice'] ?? 0),
        floatval($postData['costPrice'] ?? 0),
        intval($postData['stock'] ?? 0),
        intval($postData['minStock'] ?? 10),
        htmlspecialchars(trim($postData['supplier'] ?? '')),
        htmlspecialchars(trim($postData['description'] ?? ''))
    ]);
    
    if ($success) {
        $productId = $conn->lastInsertId();
        
        $response = [
            "success" => true,
            "message" => "Product added successfully",
            "productId" => $productId
        ];
    } else {
        $response = [
            "success" => false,
            "message" => "Failed to add product to database"
        ];
    }
    
} catch (Exception $e) {
    $response = [
        "success" => false,
        "message" => "Error: " . $e->getMessage()
    ];
}

// Clear output buffer
ob_clean();

// Output JSON
echo json_encode($response);

// End output buffering
ob_end_flush();
?>