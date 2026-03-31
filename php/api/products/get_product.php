<?php
// php/api/products/get_product.php

// Turn off ALL error reporting for clean JSON output
error_reporting(0);
ini_set('display_errors', 0);

// Start output buffering to catch any stray output
ob_start();

// Set JSON header
header('Content-Type: application/json');

try {
    // Get base directory
    $baseDir = dirname(dirname(dirname(__FILE__)));
    
    // Include database config
    $dbConfig = $baseDir . '/config/database.php';
    if (!file_exists($dbConfig)) {
        throw new Exception("Database config not found");
    }
    
    require_once $dbConfig;
    
    // Create database connection
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    // Simple query to get products with category names
    $sql = "
        SELECT 
            p.id, 
            p.name, 
            p.barcode, 
            p.price, 
            p.cost as cost_price,
            p.stock, 
            p.min_stock, 
            p.supplier, 
            p.description, 
            p.image_url,
            c.name as category
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        ORDER BY p.id DESC
    ";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Build response
    $response = [
        "success" => true,
        "products" => $products,
        "count" => count($products),
        "message" => "Successfully loaded " . count($products) . " products"
    ];
    
} catch (Exception $e) {
    // Return error response
    $response = [
        "success" => false,
        "products" => [],
        "count" => 0,
        "message" => "Error: " . $e->getMessage()
    ];
}

// Clear any output that might have been generated
ob_clean();

// Output JSON
echo json_encode($response, JSON_PRETTY_PRINT);

// End output buffering
ob_end_flush();
?>