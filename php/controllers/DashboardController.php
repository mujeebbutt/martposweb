<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once __DIR__ . '/../config/database.php';

class DashboardController {
    private $db;
    private $pdo;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->pdo = $this->db->getConnection();
    }
    
    // Main dashboard statistics
    public function getStats() {
        try {
            $today = date('Y-m-d');
            $weekAgo = date('Y-m-d', strtotime('-7 days'));
            $monthAgo = date('Y-m-d', strtotime('-30 days'));
            
            // Today's sales
            $stmt = $this->pdo->prepare("
                SELECT 
                    COUNT(*) as today_sales_count,
                    COALESCE(SUM(total_amount), 0) as today_sales_total,
                    COALESCE(SUM(amount_paid), 0) as today_amount_paid,
                    COALESCE(SUM(balance_due), 0) as today_balance_due
                FROM sales 
                WHERE DATE(sale_date) = ? AND sale_status = 'completed'
            ");
            $stmt->execute([$today]);
            $todayStats = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Week sales
            $stmt = $this->pdo->prepare("
                SELECT 
                    COUNT(*) as week_sales_count,
                    COALESCE(SUM(total_amount), 0) as week_sales_total
                FROM sales 
                WHERE sale_date >= ? AND sale_status = 'completed'
            ");
            $stmt->execute([$weekAgo]);
            $weekStats = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Month sales
            $stmt = $this->pdo->prepare("
                SELECT 
                    COUNT(*) as month_sales_count,
                    COALESCE(SUM(total_amount), 0) as month_sales_total
                FROM sales 
                WHERE sale_date >= ? AND sale_status = 'completed'
            ");
            $stmt->execute([$monthAgo]);
            $monthStats = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Total products
            $stmt = $this->pdo->query("
                SELECT COUNT(*) as total_products FROM products WHERE is_active = 1
            ");
            $products = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Low stock products
            $stmt = $this->pdo->query("
                SELECT COUNT(*) as low_stock_count 
                FROM products 
                WHERE is_active = 1 AND stock <= reorder_level
            ");
            $lowStock = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Total customers
            $stmt = $this->pdo->query("
                SELECT COUNT(*) as total_customers FROM customers WHERE is_active = 1
            ");
            $customers = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Total revenue (all time)
            $stmt = $this->pdo->query("
                SELECT COALESCE(SUM(total_amount), 0) as total_revenue 
                FROM sales WHERE sale_status = 'completed'
            ");
            $revenue = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Today's revenue only (for simple stats)
            $todaySales = $todayStats['today_sales_total'] ?? 0;
            
            // Monthly revenue only (for simple stats)
            $monthlyRevenue = $monthStats['month_sales_total'] ?? 0;
            
            // New customers today
            $newCustomers = $this->pdo->query("
                SELECT COUNT(*) as new_customers 
                FROM customers 
                WHERE DATE(created_at) = CURDATE()
            ")->fetch(PDO::FETCH_ASSOC)['new_customers'] ?? 0;
            
            // Chart data - Sales for last 7 days
            $stmt = $this->pdo->prepare("
                SELECT 
                    DATE(sale_date) as sale_date,
                    COUNT(*) as sales_count,
                    COALESCE(SUM(total_amount), 0) as sales_total
                FROM sales 
                WHERE sale_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) 
                AND sale_status = 'completed'
                GROUP BY DATE(sale_date)
                ORDER BY sale_date ASC
            ");
            $stmt->execute();
            $chartData = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Top selling products (last 30 days)
            $stmt = $this->pdo->query("
                SELECT 
                    p.name,
                    p.barcode,
                    c.name as category_name,
                    SUM(si.quantity) as total_sold,
                    SUM(si.total_price) as revenue
                FROM sale_items si
                JOIN sales s ON si.sale_id = s.id 
                    AND s.sale_status = 'completed'
                    AND s.sale_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                JOIN products p ON si.product_id = p.id
                LEFT JOIN categories c ON p.category_id = c.id
                WHERE p.is_active = 1
                GROUP BY p.id, p.name, p.barcode, c.name
                ORDER BY total_sold DESC
                LIMIT 10
            ");
            $topProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Recent sales (last 10)
            $stmt = $this->pdo->query("
                SELECT 
                    s.invoice_no,
                    c.full_name as customer_name,
                    s.total_amount,
                    s.sale_date,
                    s.payment_method,
                    s.payment_status
                FROM sales s
                LEFT JOIN customers c ON s.customer_id = c.id
                WHERE s.sale_status = 'completed'
                ORDER BY s.sale_date DESC
                LIMIT 10
            ");
            $recentSales = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Low stock items details
            $stmt = $this->pdo->query("
                SELECT 
                    p.name,
                    p.stock,
                    p.min_stock,
                    (p.min_stock - p.stock) as needed
                FROM products p
                WHERE p.stock <= p.min_stock 
                AND p.is_active = 1
                ORDER BY (p.min_stock - p.stock) DESC 
                LIMIT 10
            ");
            $lowStockItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Recent activities
            $stmt = $this->pdo->query("
                SELECT 
                    'sale' as type,
                    CONCAT('Sale #', invoice_no) as description,
                    sale_date as time,
                    'fa-shopping-cart' as icon,
                    total_amount as value
                FROM sales 
                WHERE sale_status = 'completed'
                ORDER BY sale_date DESC 
                LIMIT 5
            ");
            $recentActivities = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'success' => true,
                'stats' => [
                    'today_sales' => (float)$todaySales,
                    'monthly_revenue' => (float)$monthlyRevenue,
                    'total_customers' => (int)$customers['total_customers'] ?? 0,
                    'new_customers' => (int)$newCustomers,
                    'total_products' => (int)$products['total_products'] ?? 0,
                    'low_stock_count' => (int)$lowStock['low_stock_count'] ?? 0,
                    'today' => $todayStats,
                    'week' => $weekStats,
                    'month' => $monthStats,
                    'revenue' => $revenue,
                    'chart_data' => $chartData,
                    'top_products' => $topProducts,
                    'recent_sales' => $recentSales,
                    'low_stock_items' => $lowStockItems,
                    'recent_activities' => $recentActivities
                ]
            ];
            
        } catch (Exception $e) {
            error_log("Dashboard stats error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to fetch dashboard statistics',
                'error' => $e->getMessage(),
                'stats' => [
                    'today_sales' => 0,
                    'monthly_revenue' => 0,
                    'total_customers' => 0,
                    'new_customers' => 0,
                    'total_products' => 0,
                    'low_stock_count' => 0,
                    'today' => ['today_sales_count' => 0, 'today_sales_total' => 0, 'today_amount_paid' => 0],
                    'week' => ['week_sales_count' => 0, 'week_sales_total' => 0],
                    'month' => ['month_sales_count' => 0, 'month_sales_total' => 0],
                    'revenue' => ['total_revenue' => 0],
                    'chart_data' => [],
                    'top_products' => [],
                    'recent_sales' => [],
                    'low_stock_items' => [],
                    'recent_activities' => []
                ]
            ];
        }
    }
    
    // Get low stock products only
    public function getLowStock() {
        try {
            $stmt = $this->pdo->query("
                SELECT 
                    p.id,
                    p.barcode,
                    p.name,
                    p.stock,
                    p.min_stock,
                    p.reorder_level,
                    (p.min_stock - p.stock) as needed,
                    p.price,
                    p.cost,
                    c.name as category_name
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.id
                WHERE p.is_active = 1 
                AND p.stock <= p.reorder_level
                ORDER BY p.stock ASC
                LIMIT 20
            ");
            
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'success' => true,
                'products' => $products,
                'count' => count($products)
            ];
            
        } catch (Exception $e) {
            error_log("Low stock error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to fetch low stock products',
                'products' => [],
                'count' => 0
            ];
        }
    }
    
    // Get recent activities only
    public function getRecentActivities() {
        try {
            $stmt = $this->pdo->query("
                SELECT 
                    'sale' as type,
                    CONCAT('Sale #', invoice_no) as description,
                    sale_date as activity_date,
                    'fa-shopping-cart' as icon,
                    total_amount as amount,
                    CONCAT('Cashier: ', u.username) as user_name
                FROM sales s
                JOIN users u ON s.user_id = u.id
                WHERE s.sale_status = 'completed'
                
                UNION ALL
                
                SELECT 
                    'expense' as type,
                    CONCAT('Expense: ', description) as description,
                    expense_date as activity_date,
                    'fa-money-bill-wave' as icon,
                    amount,
                    CONCAT('Added by: ', u.username) as user_name
                FROM expenses e
                JOIN users u ON e.user_id = u.id
                
                UNION ALL
                
                SELECT 
                    'inventory' as type,
                    CONCAT('Stock ', 
                        CASE WHEN quantity_change > 0 THEN 'Added' ELSE 'Sold' END,
                        ': ', p.name) as description,
                    transaction_date as activity_date,
                    CASE 
                        WHEN quantity_change > 0 THEN 'fa-boxes'
                        ELSE 'fa-shopping-bag'
                    END as icon,
                    ABS(quantity_change * il.unit_cost) as amount,
                    CONCAT('By: ', u.username) as user_name
                FROM inventory_logs il
                JOIN products p ON il.product_id = p.id
                JOIN users u ON il.user_id = u.id
                WHERE il.transaction_type IN ('purchase', 'sale')
                
                ORDER BY activity_date DESC
                LIMIT 15
            ");
            
            $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'success' => true,
                'activities' => $activities
            ];
            
        } catch (Exception $e) {
            error_log("Recent activities error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to fetch recent activities',
                'activities' => []
            ];
        }
    }
    
    // Get simple stats (minimal data for quick load)
    public function getSimpleStats() {
        try {
            // Today's sales
            $todaySales = $this->pdo->query("
                SELECT COALESCE(SUM(total_amount), 0) as today_sales 
                FROM sales 
                WHERE DATE(sale_date) = CURDATE() 
                AND sale_status = 'completed'
            ")->fetchColumn();
            
            // Monthly revenue
            $monthlyRevenue = $this->pdo->query("
                SELECT COALESCE(SUM(total_amount), 0) as monthly_revenue 
                FROM sales 
                WHERE MONTH(sale_date) = MONTH(CURRENT_DATE()) 
                AND YEAR(sale_date) = YEAR(CURRENT_DATE()) 
                AND sale_status = 'completed'
            ")->fetchColumn();
            
            // Total customers
            $totalCustomers = $this->pdo->query("
                SELECT COUNT(*) as total_customers 
                FROM customers WHERE is_active = 1
            ")->fetchColumn();
            
            // New customers today
            $newCustomers = $this->pdo->query("
                SELECT COUNT(*) as new_customers 
                FROM customers 
                WHERE DATE(created_at) = CURDATE()
            ")->fetchColumn();
            
            // Total products
            $totalProducts = $this->pdo->query("
                SELECT COUNT(*) as total_products 
                FROM products WHERE is_active = 1
            ")->fetchColumn();
            
            // Low stock count
            $lowStock = $this->pdo->query("
                SELECT COUNT(*) as low_stock 
                FROM products 
                WHERE stock <= min_stock AND is_active = 1
            ")->fetchColumn();
            
            return [
                'success' => true,
                'stats' => [
                    'today_sales' => (float)$todaySales,
                    'monthly_revenue' => (float)$monthlyRevenue,
                    'total_customers' => (int)$totalCustomers,
                    'new_customers' => (int)$newCustomers,
                    'total_products' => (int)$totalProducts,
                    'low_stock' => (int)$lowStock
                ]
            ];
            
        } catch (Exception $e) {
            error_log("Simple stats error: " . $e->getMessage());
            return [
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
            ];
        }
    }
}

// Handle API requests
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $controller = new DashboardController();
    $action = $_GET['action'] ?? 'stats';
    
    switch ($action) {
        case 'stats':
            echo json_encode($controller->getStats());
            break;
        case 'simple_stats':
            echo json_encode($controller->getSimpleStats());
            break;
        case 'low_stock':
            echo json_encode($controller->getLowStock());
            break;
        case 'recent_activities':
            echo json_encode($controller->getRecentActivities());
            break;
        default:
            echo json_encode([
                'success' => false, 
                'message' => 'Invalid action. Use: stats, simple_stats, low_stock, or recent_activities'
            ]);
    }
} else {
    echo json_encode([
        'success' => false, 
        'message' => 'Method not allowed. Use GET method.'
    ]);
}
?>