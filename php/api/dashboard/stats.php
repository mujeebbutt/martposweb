<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

// Include database config
require_once '../../../config/database.php';

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();

    // Get today's sales
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) as today_sales 
                           FROM sales 
                           WHERE DATE(sale_date) = CURDATE() 
                           AND sale_status = 'completed'");
    $stmt->execute();
    $todaySales = $stmt->fetchColumn();

    // Get monthly revenue
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) as monthly_revenue 
                           FROM sales 
                           WHERE MONTH(sale_date) = MONTH(CURRENT_DATE()) 
                           AND YEAR(sale_date) = YEAR(CURRENT_DATE()) 
                           AND sale_status = 'completed'");
    $stmt->execute();
    $monthlyRevenue = $stmt->fetchColumn();

    // Get total customers
    $totalCustomers = $pdo->query("SELECT COUNT(*) FROM customers WHERE is_active = 1")->fetchColumn();
    
    // Get new customers today
    $newCustomers = $pdo->query("SELECT COUNT(*) FROM customers 
                                WHERE DATE(created_at) = CURDATE()")->fetchColumn();

    // Get total products
    $totalProducts = $pdo->query("SELECT COUNT(*) FROM products WHERE is_active = 1")->fetchColumn();

    // Get low stock count
    $lowStock = $pdo->query("SELECT COUNT(*) FROM products 
                            WHERE stock <= min_stock AND is_active = 1")->fetchColumn();

    echo json_encode([
        'success' => true,
        'stats' => [
            'today_sales' => (float)$todaySales,
            'monthly_revenue' => (float)$monthlyRevenue,
            'total_customers' => (int)$totalCustomers,
            'new_customers' => (int)$newCustomers,
            'total_products' => (int)$totalProducts,
            'low_stock' => (int)$lowStock
        ]
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => "Database Error: " . $e->getMessage(),
        'stats' => [
            'today_sales' => 0,
            'monthly_revenue' => 0,
            'total_customers' => 0,
            'new_customers' => 0,
            'total_products' => 0,
            'low_stock' => 0
        ]
    ]);
}
?>