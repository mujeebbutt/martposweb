<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    require_once __DIR__ . '/../../config/database.php';
    
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    // Get request parameters
    $id = $_GET['id'] ?? null;
    $page = intval($_GET['page'] ?? 1);
    $limit = intval($_GET['limit'] ?? 10);
    $offset = ($page - 1) * $limit;
    
    // Get filters (REMOVED status)
    $category = $_GET['category'] ?? '';
    $payment_method = $_GET['payment_method'] ?? '';
    $date_from = $_GET['date_from'] ?? '';
    $date_to = $_GET['date_to'] ?? '';
    
    if ($id) {
        // Get single expense by ID
        $sql = "SELECT e.*, u.username as created_by 
                FROM expenses e 
                LEFT JOIN users u ON e.user_id = u.id 
                WHERE e.id = ?";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([$id]);
        $expense = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($expense) {
            echo json_encode([
                'success' => true,
                'data' => $expense
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Expense not found'
            ]);
        }
        exit;
    }
    
    if (isset($_GET['charts'])) {
        // Get data for charts
        $monthly_trend = [];
        $category_breakdown = [];
        
        // Monthly trend (last 6 months)
        for ($i = 5; $i >= 0; $i--) {
            $month = date('Y-m', strtotime("-$i months"));
            $monthName = date('M', strtotime($month . '-01'));
            
            $sql = "SELECT COALESCE(SUM(amount), 0) as total 
                    FROM expenses 
                    WHERE DATE_FORMAT(expense_date, '%Y-%m') = ?";
            
            $stmt = $db->prepare($sql);
            $stmt->execute([$month]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $monthly_trend[] = [
                'month' => $monthName,
                'total' => floatval($result['total'])
            ];
        }
        
        // Category breakdown
        $sql = "SELECT category, SUM(amount) as total 
                FROM expenses 
                GROUP BY category 
                ORDER BY total DESC";
        
        $stmt = $db->query($sql);
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($categories as $cat) {
            $category_breakdown[] = [
                'category' => $cat['category'],
                'total' => floatval($cat['total'])
            ];
        }
        
        echo json_encode([
            'success' => true,
            'monthly_trend' => $monthly_trend,
            'category_breakdown' => $category_breakdown
        ]);
        exit;
    }
    
    // Build WHERE clause for filters (REMOVED status)
    $whereConditions = [];
    $params = [];
    
    if (!empty($category)) {
        $whereConditions[] = "e.category = ?";
        $params[] = $category;
    }
    
    if (!empty($payment_method)) {
        $whereConditions[] = "e.payment_method = ?";
        $params[] = $payment_method;
    }
    
    if (!empty($date_from)) {
        $whereConditions[] = "e.expense_date >= ?";
        $params[] = $date_from;
    }
    
    if (!empty($date_to)) {
        $whereConditions[] = "e.expense_date <= ?";
        $params[] = $date_to;
    }
    
    $whereClause = empty($whereConditions) ? '' : 'WHERE ' . implode(' AND ', $whereConditions);
    
    // Get total count
    $countSql = "SELECT COUNT(*) as total FROM expenses e $whereClause";
    $countStmt = $db->prepare($countSql);
    $countStmt->execute($params);
    $totalResult = $countStmt->fetch(PDO::FETCH_ASSOC);
    $totalCount = intval($totalResult['total']);
    
    // Get expenses with pagination
    $sql = "SELECT e.*, u.username as created_by 
            FROM expenses e 
            LEFT JOIN users u ON e.user_id = u.id 
            $whereClause 
            ORDER BY e.expense_date DESC, e.id DESC 
            LIMIT ? OFFSET ?";
    
    $stmt = $db->prepare($sql);
    
    // Add limit and offset to params
    $pageParams = array_merge($params, [$limit, $offset]);
    $stmt->execute($pageParams);
    
    $expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get summary statistics
    $summary = [];
    
    // Total expenses
    if (!empty($whereClause)) {
        $totalSql = "SELECT COALESCE(SUM(amount), 0) as total FROM expenses e $whereClause";
        $totalStmt = $db->prepare($totalSql);
        $totalStmt->execute($params);
    } else {
        $totalSql = "SELECT COALESCE(SUM(amount), 0) as total FROM expenses";
        $totalStmt = $db->query($totalSql);
    }
    
    $totalRow = $totalStmt->fetch(PDO::FETCH_ASSOC);
    $summary['total'] = floatval($totalRow['total']);
    
    // Monthly expenses (current month)
    $currentMonth = date('Y-m');
    $monthSql = "SELECT COALESCE(SUM(amount), 0) as monthly 
                FROM expenses 
                WHERE DATE_FORMAT(expense_date, '%Y-%m') = ?";
    
    $monthParams = [$currentMonth];
    if (!empty($category)) {
        $monthSql .= " AND category = ?";
        $monthParams[] = $category;
    }
    
    $monthStmt = $db->prepare($monthSql);
    $monthStmt->execute($monthParams);
    $monthRow = $monthStmt->fetch(PDO::FETCH_ASSOC);
    $summary['monthly'] = floatval($monthRow['monthly']);
    
    // Daily average (last 30 days)
    $thirtyDaysAgo = date('Y-m-d', strtotime('-30 days'));
    $avgSql = "SELECT COALESCE(AVG(daily_total), 0) as daily_avg 
              FROM (
                  SELECT expense_date, SUM(amount) as daily_total 
                  FROM expenses 
                  WHERE expense_date >= ? 
                  GROUP BY expense_date
              ) daily_totals";
    
    $avgStmt = $db->prepare($avgSql);
    $avgStmt->execute([$thirtyDaysAgo]);
    $avgRow = $avgStmt->fetch(PDO::FETCH_ASSOC);
    $summary['daily_avg'] = floatval($avgRow['daily_avg']);
    
    echo json_encode([
        'success' => true,
        'data' => $expenses,
        'total_count' => $totalCount,
        'summary' => $summary
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>