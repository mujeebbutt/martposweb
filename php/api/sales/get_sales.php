<?php
/**
 * get_sales.php - API endpoint for retrieving sales data
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    // Check if specific sale ID is requested
    if (isset($_GET['id']) && is_numeric($_GET['id'])) {
        // Get single sale by ID
        getSaleById($db, $_GET['id']);
    } else {
        // Get sales list with filters
        getSalesList($db, $_GET);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error occurred',
        'error' => $e->getMessage()
    ]);
}

/**
 * Get single sale by ID
 */
function getSaleById($db, $id) {
    try {
        // Get sale details
        $sql = "SELECT s.*, 
                c.full_name as customer_name,
                c.phone as customer_phone,
                u.full_name as cashier_name
                FROM sales s
                LEFT JOIN customers c ON s.customer_id = c.id
                LEFT JOIN users u ON s.user_id = u.id
                WHERE s.id = :id";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $sale = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$sale) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Sale not found'
            ]);
            return;
        }
        
        // Get sale items
        $itemsSql = "SELECT si.*, 
                    p.name as product_name,
                    p.barcode as product_barcode
                    FROM sale_items si
                    LEFT JOIN products p ON si.product_id = p.id
                    WHERE si.sale_id = :sale_id";
        
        $itemsStmt = $db->prepare($itemsSql);
        $itemsStmt->execute([':sale_id' => $id]);
        $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
        
        $sale['items'] = $items;
        
        echo json_encode([
            'success' => true,
            'data' => $sale
        ], JSON_NUMERIC_CHECK);
        
    } catch (Exception $e) {
        throw new Exception('Failed to fetch sale: ' . $e->getMessage());
    }
}

/**
 * Get sales list with pagination and filters
 */
function getSalesList($db, $params) {
    try {
        // Pagination parameters
        $page = isset($params['page']) ? max(1, (int)$params['page']) : 1;
        $limit = isset($params['limit']) ? max(1, (int)$params['limit']) : 10;
        $offset = ($page - 1) * $limit;
        
        // Build WHERE conditions
        $where = [];
        $queryParams = [];
        
        // Search filter
        if (!empty($params['search'])) {
            $where[] = "(s.invoice_no LIKE :search OR c.full_name LIKE :search OR c.phone LIKE :search)";
            $queryParams[':search'] = "%{$params['search']}%";
        }
        
        // Status filter
        if (!empty($params['status'])) {
            $where[] = "s.sale_status = :status";
            $queryParams[':status'] = $params['status'];
        }
        
        // Payment status filter
        if (!empty($params['payment_status'])) {
            $where[] = "s.payment_status = :payment_status";
            $queryParams[':payment_status'] = $params['payment_status'];
        }
        
        // Date range filters
        if (!empty($params['start_date'])) {
            $where[] = "DATE(s.sale_date) >= :start_date";
            $queryParams[':start_date'] = $params['start_date'];
        }
        
        if (!empty($params['end_date'])) {
            $where[] = "DATE(s.sale_date) <= :end_date";
            $queryParams[':end_date'] = $params['end_date'];
        }
        
        $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
        
        // Count total records
        $countSql = "SELECT COUNT(*) as total 
                     FROM sales s
                     LEFT JOIN customers c ON s.customer_id = c.id
                     $whereClause";
        
        $countStmt = $db->prepare($countSql);
        $countStmt->execute($queryParams);
        $total = $countStmt->fetch()['total'];
        
        // Get sales data
        $sql = "SELECT s.*, 
                c.full_name as customer_name,
                c.phone as customer_phone,
                u.full_name as cashier_name,
                (SELECT COUNT(*) FROM sale_items si WHERE si.sale_id = s.id) as items_count
                FROM sales s
                LEFT JOIN customers c ON s.customer_id = c.id
                LEFT JOIN users u ON s.user_id = u.id
                $whereClause
                ORDER BY s.sale_date DESC
                LIMIT :limit OFFSET :offset";
        
        $stmt = $db->prepare($sql);
        
        // Bind parameters
        foreach ($queryParams as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        
        $stmt->execute();
        $sales = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get statistics
        $stats = getSalesStats($db, $params);
        
        // Prepare response
        $response = [
            'success' => true,
            'data' => [
                'sales' => $sales,
                'pagination' => [
                    'total' => (int)$total,
                    'page' => $page,
                    'limit' => $limit,
                    'pages' => ceil($total / $limit)
                ],
                'stats' => $stats
            ]
        ];
        
        echo json_encode($response, JSON_NUMERIC_CHECK);
        
    } catch (Exception $e) {
        throw new Exception('Failed to fetch sales list: ' . $e->getMessage());
    }
}

/**
 * Get sales statistics
 */
function getSalesStats($db, $params) {
    $where = [];
    $queryParams = [];
    
    // Date range filters
    if (!empty($params['start_date'])) {
        $where[] = "DATE(sale_date) >= :start_date";
        $queryParams[':start_date'] = $params['start_date'];
    }
    
    if (!empty($params['end_date'])) {
        $where[] = "DATE(sale_date) <= :end_date";
        $queryParams[':end_date'] = $params['end_date'];
    }
    
    $where[] = "sale_status = 'completed'";
    $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
    
    try {
        // Total sales stats
        $statsSql = "SELECT 
                    COUNT(*) as total_sales,
                    SUM(total_amount) as total_revenue,
                    AVG(total_amount) as avg_sale
                    FROM sales 
                    $whereClause";
        
        $statsStmt = $db->prepare($statsSql);
        $statsStmt->execute($queryParams);
        $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
        
        // Today's sales
        $todaySql = "SELECT COUNT(*) as today_sales, 
                    SUM(total_amount) as today_revenue
                    FROM sales 
                    WHERE DATE(sale_date) = CURDATE() 
                    AND sale_status = 'completed'";
        
        $todayStmt = $db->prepare($todaySql);
        $todayStmt->execute();
        $today = $todayStmt->fetch(PDO::FETCH_ASSOC);
        
        $stats['today_sales'] = (int)($today['today_sales'] ?? 0);
        $stats['today_revenue'] = (float)($today['today_revenue'] ?? 0);
        
        // Format numbers
        $stats['total_sales'] = (int)($stats['total_sales'] ?? 0);
        $stats['total_revenue'] = (float)($stats['total_revenue'] ?? 0);
        $stats['avg_sale'] = (float)($stats['avg_sale'] ?? 0);
        
        return $stats;
        
    } catch (Exception $e) {
        // Return default stats on error
        return [
            'total_sales' => 0,
            'total_revenue' => 0,
            'avg_sale' => 0,
            'today_sales' => 0,
            'today_revenue' => 0
        ];
    }
}
?>