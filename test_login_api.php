<?php
/**
 * test.php - Test endpoint to verify API is working
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    // Test database connection
    $testQuery = $db->query("SELECT 1 as test");
    $testResult = $testQuery->fetch();
    
    // Test if sales table exists
    $tableQuery = $db->query("SHOW TABLES LIKE 'sales'");
    $hasSalesTable = $tableQuery->rowCount() > 0;
    
    if ($hasSalesTable) {
        // Count sales
        $countQuery = $db->query("SELECT COUNT(*) as total_sales FROM sales");
        $countResult = $countQuery->fetch();
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'API is working!',
        'database' => 'Connected successfully',
        'tables' => [
            'sales' => $hasSalesTable,
            'total_sales' => $hasSalesTable ? $countResult['total_sales'] : 0
        ],
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
?>