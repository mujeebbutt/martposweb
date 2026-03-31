<?php
// php/api/reports/inventory_report.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/ReportController.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    // Check authentication
    session_start();
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $controller = new ReportController();
    $requestMethod = $_SERVER['REQUEST_METHOD'];
    
    if ($requestMethod === 'GET') {
        // Get parameters from query string
        $params = [
            'category' => $_GET['category'] ?? null,
            'low_stock_only' => isset($_GET['low_stock_only']) ? 
                filter_var($_GET['low_stock_only'], FILTER_VALIDATE_BOOLEAN) : false,
            'out_of_stock_only' => isset($_GET['out_of_stock_only']) ? 
                filter_var($_GET['out_of_stock_only'], FILTER_VALIDATE_BOOLEAN) : false,
            'sort_by' => $_GET['sort_by'] ?? 'stock',
            'sort_order' => $_GET['sort_order'] ?? 'asc',
            'limit' => $_GET['limit'] ?? 100
        ];
        
        $result = $controller->generateInventoryReport($params);
        
    } elseif ($requestMethod === 'POST') {
        // Get parameters from POST data
        $json = file_get_contents('php://input');
        $data = json_decode($json, true);
        
        $params = $data['params'] ?? [];
        $action = $data['action'] ?? 'generate_inventory_report';
        
        switch ($action) {
            case 'stock_movement':
                $result = $controller->generateStockMovementReport($params);
                break;
            case 'expiry_report':
                $result = $controller->generateExpiryReport($params);
                break;
            case 'slow_moving':
                $result = $controller->generateSlowMovingReport($params);
                break;
            default:
                $result = $controller->generateInventoryReport($params);
        }
        
    } else {
        http_response_code(405);
        $result = ['success' => false, 'message' => 'Method not allowed'];
    }
    
    echo json_encode($result);
    
} catch (Exception $e) {
    error_log("Inventory Report API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Internal server error',
        'error' => $e->getMessage()
    ]);
}
?>

<?php
// Additional methods for ReportController - Add these to the ReportController class
class ReportController {
    // ... existing code ...
    
    /**
     * Generate daily sales summary
     */
    public function generateDailySalesSummary($params) {
        try {
            $startDate = $params['start_date'] ?? date('Y-m-01');
            $endDate = $params['end_date'] ?? date('Y-m-t');
            
            $sql = "SELECT 
                        DATE(sale_date) as sale_date,
                        COUNT(*) as total_orders,
                        SUM(total_amount) as total_revenue,
                        AVG(total_amount) as avg_order_value,
                        SUM(amount_paid) as total_collected,
                        SUM(balance_due) as total_due,
                        COUNT(DISTINCT customer_id) as unique_customers,
                        COUNT(DISTINCT user_id) as cashiers_count
                    FROM sales
                    WHERE sale_status = 'completed'
                    AND sale_date BETWEEN :start_date AND :end_date
                    GROUP BY DATE(sale_date)
                    ORDER BY sale_date DESC";
            
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->execute([
                ':start_date' => $startDate . ' 00:00:00',
                ':end_date' => $endDate . ' 23:59:59'
            ]);
            
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'success' => true,
                'period' => date('F Y', strtotime($startDate)),
                'data' => $data,
                'summary' => [
                    'total_days' => count($data),
                    'total_orders' => array_sum(array_column($data, 'total_orders')),
                    'total_revenue' => array_sum(array_column($data, 'total_revenue')),
                    'avg_daily_revenue' => count($data) > 0 ? 
                        array_sum(array_column($data, 'total_revenue')) / count($data) : 0
                ]
            ];
            
        } catch (Exception $e) {
            error_log("Daily Sales Summary Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to generate daily summary'];
        }
    }
    
    /**
     * Generate hourly sales trend
     */
    public function generateHourlySalesTrend($params) {
        try {
            $startDate = $params['start_date'] ?? date('Y-m-d');
            $endDate = $params['end_date'] ?? date('Y-m-d');
            
            $sql = "SELECT 
                        HOUR(sale_date) as hour,
                        COUNT(*) as total_orders,
                        SUM(total_amount) as total_revenue,
                        AVG(total_amount) as avg_order_value
                    FROM sales
                    WHERE sale_status = 'completed'
                    AND sale_date BETWEEN :start_date AND :end_date
                    GROUP BY HOUR(sale_date)
                    ORDER BY hour";
            
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->execute([
                ':start_date' => $startDate . ' 00:00:00',
                ':end_date' => $endDate . ' 23:59:59'
            ]);
            
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Fill missing hours with zero values
            $hourlyData = [];
            for ($hour = 0; $hour < 24; $hour++) {
                $found = false;
                foreach ($data as $row) {
                    if ($row['hour'] == $hour) {
                        $hourlyData[] = $row;
                        $found = true;
                        break;
                    }
                }
                if (!$found) {
                    $hourlyData[] = [
                        'hour' => $hour,
                        'total_orders' => 0,
                        'total_revenue' => 0,
                        'avg_order_value' => 0
                    ];
                }
            }
            
            return [
                'success' => true,
                'date' => $startDate,
                'data' => $hourlyData,
                'peak_hour' => $this->findPeakHour($data)
            ];
            
        } catch (Exception $e) {
            error_log("Hourly Trend Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to generate hourly trend'];
        }
    }
    
    /**
     * Generate top products report
     */
    public function generateTopProductsReport($params) {
        try {
            $startDate = $params['start_date'] ?? date('Y-m-01');
            $endDate = $params['end_date'] ?? date('Y-m-t');
            $limit = $params['limit'] ?? 20;
            
            $sql = "SELECT 
                        p.id,
                        p.name,
                        p.barcode,
                        c.name as category,
                        SUM(si.quantity) as total_quantity,
                        SUM(si.total_price) as total_revenue,
                        AVG(si.unit_price) as avg_price,
                        COUNT(DISTINCT s.id) as times_sold
                    FROM products p
                    LEFT JOIN categories c ON p.category_id = c.id
                    LEFT JOIN sale_items si ON p.id = si.product_id
                    LEFT JOIN sales s ON si.sale_id = s.id 
                        AND s.sale_status = 'completed'
                        AND s.sale_date BETWEEN :start_date AND :end_date
                    WHERE p.is_active = TRUE
                    GROUP BY p.id, p.name, p.barcode, c.name
                    HAVING total_quantity > 0
                    ORDER BY total_quantity DESC
                    LIMIT :limit";
            
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $stmt->execute([
                ':start_date' => $startDate . ' 00:00:00',
                ':end_date' => $endDate . ' 23:59:59'
            ]);
            
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'success' => true,
                'period' => date('F Y', strtotime($startDate)),
                'data' => $data,
                'summary' => [
                    'total_items_sold' => array_sum(array_column($data, 'total_quantity')),
                    'total_revenue' => array_sum(array_column($data, 'total_revenue')),
                    'avg_price' => count($data) > 0 ? 
                        array_sum(array_column($data, 'avg_price')) / count($data) : 0
                ]
            ];
            
        } catch (Exception $e) {
            error_log("Top Products Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to generate top products report'];
        }
    }
    
    /**
     * Generate stock movement report
     */
    public function generateStockMovementReport($params) {
        try {
            $startDate = $params['start_date'] ?? date('Y-m-01');
            $endDate = $params['end_date'] ?? date('Y-m-t');
            $productId = $params['product_id'] ?? null;
            
            $sql = "SELECT 
                        il.transaction_date,
                        p.name as product_name,
                        il.transaction_type,
                        il.quantity_change,
                        il.previous_stock,
                        il.new_stock,
                        il.unit_cost,
                        il.total_cost,
                        il.notes,
                        u.username as user,
                        CASE 
                            WHEN il.reference_id IS NOT NULL THEN 
                                CASE il.transaction_type
                                    WHEN 'sale' THEN CONCAT('Sale #', s.invoice_no)
                                    WHEN 'purchase' THEN CONCAT('Purchase #', po.purchase_no)
                                    ELSE CONCAT('Ref: ', il.reference_id)
                                END
                            ELSE 'Manual Adjustment'
                        END as reference
                    FROM inventory_logs il
                    JOIN products p ON il.product_id = p.id
                    JOIN users u ON il.user_id = u.id
                    LEFT JOIN sales s ON il.transaction_type = 'sale' AND il.reference_id = s.id
                    LEFT JOIN purchases po ON il.transaction_type = 'purchase' AND il.reference_id = po.id
                    WHERE il.transaction_date BETWEEN :start_date AND :end_date";
            
            $conditions = [];
            $bindParams = [
                ':start_date' => $startDate . ' 00:00:00',
                ':end_date' => $endDate . ' 23:59:59'
            ];
            
            if ($productId) {
                $conditions[] = "il.product_id = :product_id";
                $bindParams[':product_id'] = $productId;
            }
            
            if (!empty($conditions)) {
                $sql .= " AND " . implode(" AND ", $conditions);
            }
            
            $sql .= " ORDER BY il.transaction_date DESC";
            
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->execute($bindParams);
            
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Summary by transaction type
            $summary = [
                'total_in' => 0,
                'total_out' => 0,
                'transactions' => count($data)
            ];
            
            foreach ($data as $row) {
                if ($row['quantity_change'] > 0) {
                    $summary['total_in'] += $row['quantity_change'];
                } else {
                    $summary['total_out'] += abs($row['quantity_change']);
                }
            }
            
            return [
                'success' => true,
                'period' => date('F Y', strtotime($startDate)),
                'data' => $data,
                'summary' => $summary
            ];
            
        } catch (Exception $e) {
            error_log("Stock Movement Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to generate stock movement report'];
        }
    }
    
    /**
     * Generate expiry report
     */
    public function generateExpiryReport($params) {
        try {
            $daysThreshold = $params['days_threshold'] ?? 30;
            
            $sql = "SELECT 
                        p.id,
                        p.barcode,
                        p.name,
                        c.name as category,
                        p.stock,
                        p.expiry_date,
                        DATEDIFF(p.expiry_date, CURDATE()) as days_until_expiry,
                        p.cost,
                        (p.stock * p.cost) as stock_value,
                        CASE 
                            WHEN DATEDIFF(p.expiry_date, CURDATE()) <= 0 THEN 'Expired'
                            WHEN DATEDIFF(p.expiry_date, CURDATE()) <= 7 THEN 'Critical (7 days)'
                            WHEN DATEDIFF(p.expiry_date, CURDATE()) <= 30 THEN 'Warning (30 days)'
                            ELSE 'Safe'
                        END as expiry_status
                    FROM products p
                    LEFT JOIN categories c ON p.category_id = c.id
                    WHERE p.expiry_date IS NOT NULL
                    AND p.is_active = TRUE
                    AND p.stock > 0
                    AND DATEDIFF(p.expiry_date, CURDATE()) <= :days_threshold
                    ORDER BY p.expiry_date ASC";
            
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->execute([':days_threshold' => $daysThreshold]);
            
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Summary by status
            $summary = [
                'expired' => 0,
                'critical' => 0,
                'warning' => 0,
                'total_value' => 0,
                'total_items' => count($data)
            ];
            
            foreach ($data as $row) {
                $summary['total_value'] += $row['stock_value'];
                
                if ($row['days_until_expiry'] <= 0) {
                    $summary['expired']++;
                } elseif ($row['days_until_expiry'] <= 7) {
                    $summary['critical']++;
                } elseif ($row['days_until_expiry'] <= 30) {
                    $summary['warning']++;
                }
            }
            
            return [
                'success' => true,
                'data' => $data,
                'summary' => $summary,
                'threshold_days' => $daysThreshold
            ];
            
        } catch (Exception $e) {
            error_log("Expiry Report Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to generate expiry report'];
        }
    }
    
    /**
     * Generate slow moving products report
     */
    public function generateSlowMovingReport($params) {
        try {
            $daysThreshold = $params['days_threshold'] ?? 90;
            $minStock = $params['min_stock'] ?? 10;
            
            $sql = "SELECT 
                        p.id,
                        p.barcode,
                        p.name,
                        c.name as category,
                        p.stock,
                        p.min_stock,
                        p.cost,
                        (p.stock * p.cost) as stock_value,
                        COALESCE(MAX(s.sale_date), p.created_at) as last_sale_date,
                        DATEDIFF(CURDATE(), COALESCE(MAX(s.sale_date), p.created_at)) as days_since_last_sale,
                        COALESCE(SUM(si.quantity), 0) as total_sold_last_90_days
                    FROM products p
                    LEFT JOIN categories c ON p.category_id = c.id
                    LEFT JOIN sale_items si ON p.id = si.product_id
                    LEFT JOIN sales s ON si.sale_id = s.id 
                        AND s.sale_status = 'completed'
                        AND s.sale_date >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)
                    WHERE p.is_active = TRUE
                    AND p.stock >= :min_stock
                    GROUP BY p.id, p.barcode, p.name, c.name, p.stock, p.min_stock, p.cost, p.created_at
                    HAVING days_since_last_sale > :days_threshold
                       OR total_sold_last_90_days = 0
                    ORDER BY days_since_last_sale DESC, stock_value DESC";
            
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->execute([
                ':days_threshold' => $daysThreshold,
                ':min_stock' => $minStock
            ]);
            
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'success' => true,
                'data' => $data,
                'summary' => [
                    'total_items' => count($data),
                    'total_stock_value' => array_sum(array_column($data, 'stock_value')),
                    'avg_days_since_sale' => count($data) > 0 ? 
                        array_sum(array_column($data, 'days_since_last_sale')) / count($data) : 0
                ],
                'threshold_days' => $daysThreshold
            ];
            
        } catch (Exception $e) {
            error_log("Slow Moving Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to generate slow moving report'];
        }
    }
    
    /**
     * Helper to find peak hour
     */
    private function findPeakHour($hourlyData) {
        if (empty($hourlyData)) {
            return null;
        }
        
        $peak = null;
        $maxRevenue = 0;
        
        foreach ($hourlyData as $hour) {
            if ($hour['total_revenue'] > $maxRevenue) {
                $maxRevenue = $hour['total_revenue'];
                $peak = $hour;
            }
        }
        
        return $peak;
    }
}
?>