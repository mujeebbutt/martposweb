<?php
// php/api/products/get_categories.php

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
    
    // Get categories from database
    $sql = "SELECT id, name FROM categories ORDER BY name";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // If no categories found, use defaults
    if (empty($categories)) {
        $categories = [
            ['id' => 1, 'name' => 'Grocery'],
            ['id' => 2, 'name' => 'Beverages'],
            ['id' => 3, 'name' => 'Snacks'],
            ['id' => 4, 'name' => 'Dairy'],
            ['id' => 5, 'name' => 'Frozen'],
            ['id' => 6, 'name' => 'Household'],
            ['id' => 7, 'name' => 'Personal Care']
        ];
    }
    
    $response = [
        "success" => true,
        "categories" => $categories,
        "count" => count($categories)
    ];
    
} catch (Exception $e) {
    $response = [
        "success" => false,
        "categories" => [
            ['id' => 'grocery', 'name' => 'Grocery'],
            ['id' => 'beverages', 'name' => 'Beverages'],
            ['id' => 'snacks', 'name' => 'Snacks'],
            ['id' => 'dairy', 'name' => 'Dairy'],
            ['id' => 'frozen', 'name' => 'Frozen'],
            ['id' => 'household', 'name' => 'Household'],
            ['id' => 'personal-care', 'name' => 'Personal Care']
        ],
        "message" => "Using default categories"
    ];
}

// Clear output buffer
ob_clean();

// Output JSON
echo json_encode($response);

// End output buffering
ob_end_flush();
?>