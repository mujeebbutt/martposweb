<?php
// php/controllers/ReportController.php

require_once __DIR__ . '/../config/database.php';

class ReportController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Generate sales report
     */
    public function generateSalesReport($params) {
        try {
            $startDate = $params['start_date'] ?? date('Y-m-01');
            $endDate = $params['end_date'] ?? date('Y-m-t');
            $category = $params['category'] ?? null;
            $groupBy = $params['group_by'] ?? 'day';
            
            // Build query
            $sql = "SELECT 
                        DATE(s.sale_date) as date,
                        COUNT(s.id) as total_orders,
                        SUM(s.total_amount) as total_sales,
                        AVG(s.total_amount) as average_order,
                        COUNT(DISTINCT s.customer_id) as unique_customers
                    FROM sales s
                    WHERE s.sale_status = 'completed' 
                    AND s.sale_date BETWEEN :start_date AND :end_date";
            
            $conditions = [];
            $bindParams = [
                ':start_date' => $startDate . ' 00:00:00',
                ':end_date' => $endDate . ' 23:59:59'
            ];
            
            // Add category filter if specified
            if ($category) {
                $sql .= " AND EXISTS (
                    SELECT 1 FROM sale_items si
                    JOIN products p ON si.product_id = p.id
                    JOIN categories c ON p.category_id = c.id
                    WHERE si.sale_id = s.id AND c.name = :category
                )";
                $bindParams[':category'] = $category;
            }
            
            // Group by clause
            switch ($groupBy) {
                case 'week':
                    $sql .= " GROUP BY YEARWEEK(s.sale_date)";
                    $sql = str_replace('DATE(s.sale_date) as date', 
                        "CONCAT('Week ', WEEK(s.sale_date), ' - ', YEAR(s.sale_date)) as date", $sql);
                    break;
                case 'month':
                    $sql .= " GROUP BY YEAR(s.sale_date), MONTH(s.sale_date)";
                    $sql = str_replace('DATE(s.sale_date) as date', 
                        "CONCAT(MONTHNAME(s.sale_date), ' ', YEAR(s.sale_date)) as date", $sql);
                    break;
                case 'year':
                    $sql .= " GROUP BY YEAR(s.sale_date)";
                    $sql = str_replace('DATE(s.sale_date) as date', 
                        "YEAR(s.sale_date) as date", $sql);
                    break;
                default: // day
                    $sql .= " GROUP BY DATE(s.sale_date)";
            }
            
            $sql .= " ORDER BY s.sale_date ASC";
            
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->execute($bindParams);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Calculate summary
            $summary = [
                'total_sales' => 0,
                'total_orders' => 0,
                'average_order' => 0,
                'unique_customers' => 0
            ];
            
            foreach ($data as $row) {
                $summary['total_sales'] += $row['total_sales'];
                $summary['total_orders'] += $row['total_orders'];
                $summary['unique_customers'] += $row['unique_customers'];
            }
            
            if ($summary['total_orders'] > 0) {
                $summary['average_order'] = $summary['total_sales'] / $summary['total_orders'];
            }
            
            // Previous period comparison
            $prevPeriod = $this->getPreviousPeriodData($startDate, $endDate, $category);
            $summary['growth_rate'] = $this->calculateGrowthRate($summary['total_sales'], $prevPeriod['total_sales']);
            
            return [
                'success' => true,
                'period' => date('F Y', strtotime($startDate)),
                'start_date' => $startDate,
                'end_date' => $endDate,
                'summary' => $summary,
                'data' => $data,
                'previous_period' => $prevPeriod
            ];
            
        } catch (Exception $e) {
            error_log("Sales Report Error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to generate sales report'
            ];
        }
    }
    
    /**
     * Generate inventory report
     */
    public function generateInventoryReport($params) {
        try {
            $category = $params['category'] ?? null;
            $lowStockOnly = $params['low_stock_only'] ?? false;
            
            $sql = "SELECT 
                        p.id,
                        p.barcode,
                        p.sku,
                        p.name,
                        c.name as category,
                        p.stock,
                        p.min_stock,
                        p.max_stock,
                        p.reorder_level,
                        p.price,
                        p.cost,
                        (p.price - p.cost) as profit_margin,
                        (p.stock * p.cost) as stock_value,
                        CASE 
                            WHEN p.stock <= p.min_stock THEN 'Low'
                            WHEN p.stock <= p.reorder_level THEN 'Reorder'
                            ELSE 'Normal'
                        END as stock_status
                    FROM products p
                    LEFT JOIN categories c ON p.category_id = c.id
                    WHERE p.is_active = TRUE";
            
            $conditions = [];
            $bindParams = [];
            
            if ($category) {
                $conditions[] = "c.name = :category";
                $bindParams[':category'] = $category;
            }
            
            if ($lowStockOnly) {
                $conditions[] = "p.stock <= p.reorder_level";
            }
            
            if (!empty($conditions)) {
                $sql .= " AND " . implode(" AND ", $conditions);
            }
            
            $sql .= " ORDER BY p.stock ASC, p.name ASC";
            
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->execute($bindParams);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Calculate summary
            $summary = [
                'total_items' => count($data),
                'total_value' => 0,
                'low_stock' => 0,
                'out_of_stock' => 0,
                'categories' => []
            ];
            
            foreach ($data as $row) {
                $summary['total_value'] += $row['stock_value'];
                
                if ($row['stock'] <= $row['min_stock']) {
                    $summary['low_stock']++;
                }
                
                if ($row['stock'] == 0) {
                    $summary['out_of_stock']++;
                }
                
                // Category summary
                $category = $row['category'] ?: 'Uncategorized';
                if (!isset($summary['categories'][$category])) {
                    $summary['categories'][$category] = [
                        'items' => 0,
                        'value' => 0
                    ];
                }
                $summary['categories'][$category]['items']++;
                $summary['categories'][$category]['value'] += $row['stock_value'];
            }
            
            // Format categories for chart
            $categoryData = [];
            foreach ($summary['categories'] as $catName => $catData) {
                $categoryData[] = [
                    'category' => $catName,
                    'items' => $catData['items'],
                    'value' => $catData['value']
                ];
            }
            
            return [
                'success' => true,
                'summary' => $summary,
                'data' => $data,
                'category_data' => $categoryData
            ];
            
        } catch (Exception $e) {
            error_log("Inventory Report Error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to generate inventory report'
            ];
        }
    }
    
    /**
     * Generate financial report (Profit & Loss)
     */
    public function generateFinancialReport($params) {
        try {
            $startDate = $params['start_date'] ?? date('Y-m-01');
            $endDate = $params['end_date'] ?? date('Y-m-t');
            
            // Get revenue
            $revenueSql = "SELECT 
                            SUM(total_amount) as total_revenue,
                            SUM(cost_of_goods) as total_cogs,
                            (SUM(total_amount) - SUM(cost_of_goods)) as gross_profit
                        FROM (
                            SELECT 
                                s.id,
                                s.total_amount,
                                COALESCE(SUM(p.cost * si.quantity), 0) as cost_of_goods
                            FROM sales s
                            LEFT JOIN sale_items si ON s.id = si.sale_id
                            LEFT JOIN products p ON si.product_id = p.id
                            WHERE s.sale_status = 'completed'
                            AND s.sale_date BETWEEN :start_date AND :end_date
                            GROUP BY s.id
                        ) as sales_details";
            
            $stmt = $this->db->getConnection()->prepare($revenueSql);
            $stmt->execute([
                ':start_date' => $startDate . ' 00:00:00',
                ':end_date' => $endDate . ' 23:59:59'
            ]);
            $revenueData = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Get expenses
            $expenseSql = "SELECT 
                            category,
                            SUM(amount) as total_amount
                        FROM expenses
                        WHERE expense_date BETWEEN :start_date AND :end_date
                        GROUP BY category
                        ORDER BY total_amount DESC";
            
            $stmt = $this->db->getConnection()->prepare($expenseSql);
            $stmt->execute([
                ':start_date' => $startDate,
                ':end_date' => $endDate
            ]);
            $expenseData = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $totalExpenses = 0;
            foreach ($expenseData as $expense) {
                $totalExpenses += $expense['total_amount'];
            }
            
            // Calculate net profit
            $grossProfit = $revenueData['gross_profit'] ?? 0;
            $netProfit = $grossProfit - $totalExpenses;
            
            // Monthly trend
            $trendSql = "SELECT 
                            DATE_FORMAT(sale_date, '%Y-%m') as month,
                            SUM(total_amount) as revenue,
                            SUM(amount) as expenses
                        FROM (
                            SELECT sale_date, total_amount, 0 as amount FROM sales 
                            WHERE sale_status = 'completed'
                            UNION ALL
                            SELECT expense_date as sale_date, 0 as total_amount, amount FROM expenses
                        ) as combined
                        WHERE sale_date BETWEEN DATE_SUB(:start_date, INTERVAL 6 MONTH) AND :end_date
                        GROUP BY DATE_FORMAT(sale_date, '%Y-%m')
                        ORDER BY month";
            
            $stmt = $this->db->getConnection()->prepare($trendSql);
            $stmt->execute([
                ':start_date' => $startDate,
                ':end_date' => $endDate
            ]);
            $trendData = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'success' => true,
                'period' => date('F Y', strtotime($startDate)),
                'summary' => [
                    'revenue' => $revenueData['total_revenue'] ?? 0,
                    'cogs' => $revenueData['total_cogs'] ?? 0,
                    'gross_profit' => $grossProfit,
                    'expenses' => $totalExpenses,
                    'net_profit' => $netProfit,
                    'profit_margin' => ($revenueData['total_revenue'] > 0) ? 
                        ($netProfit / $revenueData['total_revenue']) * 100 : 0
                ],
                'revenue_details' => $revenueData,
                'expense_details' => $expenseData,
                'trend_data' => $trendData
            ];
            
        } catch (Exception $e) {
            error_log("Financial Report Error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to generate financial report'
            ];
        }
    }
    
    /**
     * Generate customer report
     */
    public function generateCustomerReport($params) {
        try {
            $startDate = $params['start_date'] ?? date('Y-m-01', strtotime('-1 year'));
            $endDate = $params['end_date'] ?? date('Y-m-t');
            
            $sql = "SELECT 
                        c.id,
                        c.customer_code,
                        c.full_name,
                        c.phone,
                        c.email,
                        c.customer_type,
                        c.loyalty_points,
                        c.total_spent,
                        c.balance_due,
                        COUNT(s.id) as total_purchases,
                        MAX(s.sale_date) as last_purchase_date,
                        AVG(s.total_amount) as avg_purchase_value,
                        SUM(s.total_amount) as lifetime_value
                    FROM customers c
                    LEFT JOIN sales s ON c.id = s.customer_id 
                        AND s.sale_status = 'completed'
                        AND s.sale_date BETWEEN :start_date AND :end_date
                    WHERE c.is_active = TRUE
                    GROUP BY c.id, c.customer_code, c.full_name, c.phone, 
                             c.email, c.customer_type, c.loyalty_points,
                             c.total_spent, c.balance_due
                    ORDER BY total_spent DESC";
            
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->execute([
                ':start_date' => $startDate . ' 00:00:00',
                ':end_date' => $endDate . ' 23:59:59'
            ]);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Customer segmentation
            $segments = [
                'new' => 0,
                'regular' => 0,
                'vip' => 0,
                'inactive' => 0
            ];
            
            foreach ($data as $customer) {
                $lastPurchase = strtotime($customer['last_purchase_date'] ?? '');
                $daysSinceLastPurchase = $lastPurchase ? 
                    floor((time() - $lastPurchase) / (60 * 60 * 24)) : 999;
                
                if (!$customer['last_purchase_date']) {
                    $segments['new']++;
                } elseif ($daysSinceLastPurchase > 90) {
                    $segments['inactive']++;
                } elseif ($customer['total_purchases'] >= 10) {
                    $segments['vip']++;
                } else {
                    $segments['regular']++;
                }
            }
            
            // Top customers
            $topCustomers = array_slice($data, 0, 10);
            
            return [
                'success' => true,
                'summary' => [
                    'total_customers' => count($data),
                    'active_customers' => count(array_filter($data, function($c) {
                        return $c['total_purchases'] > 0;
                    })),
                    'total_revenue' => array_sum(array_column($data, 'lifetime_value')),
                    'segments' => $segments
                ],
                'data' => $data,
                'top_customers' => $topCustomers,
                'segment_data' => $segments
            ];
            
        } catch (Exception $e) {
            error_log("Customer Report Error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to generate customer report'
            ];
        }
    }
    
    /**
     * Generate product performance report
     */
    public function generateProductReport($params) {
        try {
            $startDate = $params['start_date'] ?? date('Y-m-01', strtotime('-1 month'));
            $endDate = $params['end_date'] ?? date('Y-m-t');
            $category = $params['category'] ?? null;
            $limit = $params['limit'] ?? 50;
            
            $sql = "SELECT 
                        p.id,
                        p.barcode,
                        p.name,
                        c.name as category,
                        p.stock,
                        p.price,
                        p.cost,
                        (p.price - p.cost) as unit_profit,
                        COALESCE(SUM(si.quantity), 0) as total_sold,
                        COALESCE(SUM(si.total_price), 0) as total_revenue,
                        COALESCE(SUM(si.quantity * p.cost), 0) as total_cost,
                        COALESCE(SUM(si.total_price) - SUM(si.quantity * p.cost), 0) as total_profit,
                        CASE 
                            WHEN COALESCE(SUM(si.quantity), 0) > 0 
                            THEN ((COALESCE(SUM(si.total_price), 0) - COALESCE(SUM(si.quantity * p.cost), 0)) / COALESCE(SUM(si.total_price), 0)) * 100
                            ELSE 0 
                        END as profit_margin
                    FROM products p
                    LEFT JOIN categories c ON p.category_id = c.id
                    LEFT JOIN sale_items si ON p.id = si.product_id
                    LEFT JOIN sales s ON si.sale_id = s.id 
                        AND s.sale_status = 'completed'
                        AND s.sale_date BETWEEN :start_date AND :end_date
                    WHERE p.is_active = TRUE";
            
            $conditions = [];
            $bindParams = [
                ':start_date' => $startDate . ' 00:00:00',
                ':end_date' => $endDate . ' 23:59:59'
            ];
            
            if ($category) {
                $conditions[] = "c.name = :category";
                $bindParams[':category'] = $category;
            }
            
            if (!empty($conditions)) {
                $sql .= " AND " . implode(" AND ", $conditions);
            }
            
            $sql .= " GROUP BY p.id, p.barcode, p.name, c.name, p.stock, p.price, p.cost
                      HAVING total_sold > 0
                      ORDER BY total_sold DESC
                      LIMIT :limit";
            
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            foreach ($bindParams as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Category distribution
            $categorySql = "SELECT 
                                c.name as category,
                                COUNT(p.id) as product_count,
                                COALESCE(SUM(si.quantity), 0) as total_sold,
                                COALESCE(SUM(si.total_price), 0) as total_revenue
                            FROM categories c
                            LEFT JOIN products p ON c.id = p.category_id AND p.is_active = TRUE
                            LEFT JOIN sale_items si ON p.id = si.product_id
                            LEFT JOIN sales s ON si.sale_id = s.id 
                                AND s.sale_status = 'completed'
                                AND s.sale_date BETWEEN :start_date AND :end_date
                            GROUP BY c.id, c.name
                            ORDER BY total_revenue DESC";
            
            $stmt = $this->db->getConnection()->prepare($categorySql);
            $stmt->execute([
                ':start_date' => $startDate . ' 00:00:00',
                ':end_date' => $endDate . ' 23:59:59'
            ]);
            $categoryData = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'success' => true,
                'period' => date('F Y', strtotime($startDate)),
                'data' => $data,
                'category_data' => $categoryData,
                'summary' => [
                    'total_products' => count($data),
                    'total_sold' => array_sum(array_column($data, 'total_sold')),
                    'total_revenue' => array_sum(array_column($data, 'total_revenue')),
                    'total_profit' => array_sum(array_column($data, 'total_profit')),
                    'avg_profit_margin' => count($data) > 0 ? 
                        array_sum(array_column($data, 'profit_margin')) / count($data) : 0
                ]
            ];
            
        } catch (Exception $e) {
            error_log("Product Report Error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to generate product report'
            ];
        }
    }
    
    /**
     * Export report in various formats
     */
    public function exportReport($type, $format, $params) {
        try {
            // Generate report data
            $reportData = $this->generateReport($type, $params);
            
            if (!$reportData['success']) {
                return $reportData;
            }
            
            switch (strtolower($format)) {
                case 'csv':
                    return $this->exportToCSV($type, $reportData);
                case 'excel':
                    return $this->exportToExcel($type, $reportData);
                case 'pdf':
                    return $this->exportToPDF($type, $reportData);
                case 'json':
                    return $this->exportToJSON($type, $reportData);
                default:
                    return [
                        'success' => false,
                        'message' => 'Unsupported export format'
                    ];
            }
            
        } catch (Exception $e) {
            error_log("Export Error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Export failed: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Export to CSV format
     */
    private function exportToCSV($type, $data) {
        $filename = $type . '_report_' . date('Y-m-d_H-i-s') . '.csv';
        
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        $output = fopen('php://output', 'w');
        
        // Write headers
        if (!empty($data['data'])) {
            fputcsv($output, array_keys($data['data'][0]));
            
            // Write data
            foreach ($data['data'] as $row) {
                fputcsv($output, $row);
            }
        }
        
        fclose($output);
        exit;
    }
    
    /**
     * Export to JSON format
     */
    private function exportToJSON($type, $data) {
        $filename = $type . '_report_' . date('Y-m-d_H-i-s') . '.json';
        
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        echo json_encode($data, JSON_PRETTY_PRINT);
        exit;
    }
    
    /**
     * Export to Excel (simple CSV with .xls extension)
     */
    private function exportToExcel($type, $data) {
        $filename = $type . '_report_' . date('Y-m-d_H-i-s') . '.xls';
        
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        echo "<table border='1'>";
        
        // Write headers
        if (!empty($data['data'])) {
            echo "<tr>";
            foreach (array_keys($data['data'][0]) as $header) {
                echo "<th>" . htmlspecialchars($header) . "</th>";
            }
            echo "</tr>";
            
            // Write data
            foreach ($data['data'] as $row) {
                echo "<tr>";
                foreach ($row as $cell) {
                    echo "<td>" . htmlspecialchars($cell) . "</td>";
                }
                echo "</tr>";
            }
        }
        
        echo "</table>";
        exit;
    }
    
    /**
     * Export to PDF (requires TCPDF or similar library)
     */
    private function exportToPDF($type, $data) {
        // This requires TCPDF library
        // For now, return a message to install it
        return [
            'success' => false,
            'message' => 'PDF export requires TCPDF library. Please install via composer: composer require tecnickcom/tcpdf'
        ];
    }
    
    /**
     * Helper method to get previous period data
     */
    private function getPreviousPeriodData($startDate, $endDate, $category = null) {
        $daysDiff = (strtotime($endDate) - strtotime($startDate)) / (60 * 60 * 24);
        $prevStartDate = date('Y-m-d', strtotime($startDate . " -{$daysDiff} days"));
        $prevEndDate = date('Y-m-d', strtotime($endDate . " -{$daysDiff} days"));
        
        $params = [
            'start_date' => $prevStartDate,
            'end_date' => $prevEndDate,
            'category' => $category
        ];
        
        $result = $this->generateSalesReport($params);
        
        if ($result['success']) {
            return [
                'total_sales' => $result['summary']['total_sales'] ?? 0,
                'total_orders' => $result['summary']['total_orders'] ?? 0,
                'period' => date('F Y', strtotime($prevStartDate))
            ];
        }
        
        return ['total_sales' => 0, 'total_orders' => 0, 'period' => ''];
    }
    
    /**
     * Calculate growth rate
     */
    private function calculateGrowthRate($current, $previous) {
        if ($previous == 0) {
            return $current > 0 ? 100 : 0;
        }
        
        return (($current - $previous) / $previous) * 100;
    }
    
    /**
     * Main report generation method
     */
    private function generateReport($type, $params) {
        switch ($type) {
            case 'sales':
                return $this->generateSalesReport($params);
            case 'inventory':
                return $this->generateInventoryReport($params);
            case 'financial':
            case 'profit':
                return $this->generateFinancialReport($params);
            case 'customers':
                return $this->generateCustomerReport($params);
            case 'products':
                return $this->generateProductReport($params);
            default:
                return [
                    'success' => false,
                    'message' => 'Invalid report type'
                ];
        }
    }
}

// API handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $controller = new ReportController();
    $action = $_POST['action'];
    $params = $_POST['params'] ?? [];
    
    switch ($action) {
        case 'generate_sales_report':
            $result = $controller->generateSalesReport($params);
            break;
        case 'generate_inventory_report':
            $result = $controller->generateInventoryReport($params);
            break;
        case 'generate_financial_report':
            $result = $controller->generateFinancialReport($params);
            break;
        case 'generate_customer_report':
            $result = $controller->generateCustomerReport($params);
            break;
        case 'generate_product_report':
            $result = $controller->generateProductReport($params);
            break;
        case 'export_report':
            $result = $controller->exportReport(
                $params['type'] ?? 'sales',
                $params['format'] ?? 'csv',
                $params['filters'] ?? []
            );
            break;
        default:
            $result = ['success' => false, 'message' => 'Invalid action'];
    }
    
    header('Content-Type: application/json');
    echo json_encode($result);
    exit;
}
?>