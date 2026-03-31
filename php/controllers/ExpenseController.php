<?php
require_once __DIR__ . '/../config/database.php';

class ExpenseController {
    private $db;
    
    public function __construct() {
        $database = Database::getInstance();
        $this->db = $database->getConnection();
    }
    
    // Get all expenses with optional filters
    public function getExpenses($filters = []) {
        try {
            $whereConditions = [];
            $params = [];
            
            // Base query
            $sql = "SELECT e.*, u.username as created_by 
                    FROM expenses e 
                    LEFT JOIN users u ON e.user_id = u.id 
                    WHERE 1=1";
            
            // Apply filters
            if (!empty($filters['category'])) {
                $whereConditions[] = "e.category = ?";
                $params[] = $filters['category'];
            }
            
            if (!empty($filters['status'])) {
                $whereConditions[] = "e.status = ?";
                $params[] = $filters['status'];
            }
            
            if (!empty($filters['date_from'])) {
                $whereConditions[] = "e.expense_date >= ?";
                $params[] = $filters['date_from'];
            }
            
            if (!empty($filters['date_to'])) {
                $whereConditions[] = "e.expense_date <= ?";
                $params[] = $filters['date_to'];
            }
            
            if (!empty($whereConditions)) {
                $sql .= " AND " . implode(" AND ", $whereConditions);
            }
            
            $sql .= " ORDER BY e.expense_date DESC, e.id DESC";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Get summary statistics
            $summary = $this->getExpenseSummary($filters);
            
            return [
                'success' => true,
                'data' => $expenses,
                'summary' => $summary,
                'total_count' => count($expenses)
            ];
            
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Database error: ' . $e->getMessage()
            ];
        }
    }
    
    // Get expense summary statistics
    private function getExpenseSummary($filters = []) {
        try {
            $whereConditions = [];
            $params = [];
            
            $summary = [];
            
            // Total expenses
            $sql = "SELECT COALESCE(SUM(amount), 0) as total FROM expenses WHERE 1=1";
            
            if (!empty($filters['category'])) {
                $whereConditions[] = "category = ?";
                $params[] = $filters['category'];
            }
            
            if (!empty($filters['date_from'])) {
                $whereConditions[] = "expense_date >= ?";
                $params[] = $filters['date_from'];
            }
            
            if (!empty($filters['date_to'])) {
                $whereConditions[] = "expense_date <= ?";
                $params[] = $filters['date_to'];
            }
            
            if (!empty($whereConditions)) {
                $sql .= " AND " . implode(" AND ", $whereConditions);
            }
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $summary['total'] = (float)$result['total'];
            
            // Monthly expenses (current month)
            $currentMonth = date('Y-m');
            $monthSql = "SELECT COALESCE(SUM(amount), 0) as monthly 
                        FROM expenses 
                        WHERE DATE_FORMAT(expense_date, '%Y-%m') = ?";
            $monthParams = [$currentMonth];
            
            if (!empty($filters['category'])) {
                $monthSql .= " AND category = ?";
                $monthParams[] = $filters['category'];
            }
            
            $stmt = $this->db->prepare($monthSql);
            $stmt->execute($monthParams);
            $monthResult = $stmt->fetch(PDO::FETCH_ASSOC);
            $summary['monthly'] = (float)$monthResult['monthly'];
            
            // Daily average (last 30 days)
            $thirtyDaysAgo = date('Y-m-d', strtotime('-30 days'));
            $avgSql = "SELECT COALESCE(AVG(daily_total), 0) as daily_avg 
                      FROM (
                          SELECT expense_date, SUM(amount) as daily_total 
                          FROM expenses 
                          WHERE expense_date >= ? 
                          GROUP BY expense_date
                      ) daily_totals";
            
            $stmt = $this->db->prepare($avgSql);
            $stmt->execute([$thirtyDaysAgo]);
            $avgResult = $stmt->fetch(PDO::FETCH_ASSOC);
            $summary['daily_avg'] = (float)$avgResult['daily_avg'];
            
            return $summary;
            
        } catch (PDOException $e) {
            return [
                'total' => 0,
                'monthly' => 0,
                'daily_avg' => 0
            ];
        }
    }
    
    // Get single expense by ID
    public function getExpenseById($id) {
        try {
            $sql = "SELECT e.*, u.username as created_by 
                    FROM expenses e 
                    LEFT JOIN users u ON e.user_id = u.id 
                    WHERE e.id = ?";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$id]);
            $expense = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($expense) {
                return [
                    'success' => true,
                    'data' => $expense
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Expense not found'
                ];
            }
            
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Database error: ' . $e->getMessage()
            ];
        }
    }
    
    // Create new expense
    public function createExpense($data) {
        try {
            // Validate required fields
            $requiredFields = ['expense_date', 'category', 'description', 'amount'];
            foreach ($requiredFields as $field) {
                if (empty($data[$field])) {
                    return [
                        'success' => false,
                        'message' => "Field '$field' is required"
                    ];
                }
            }
            
            // Get user ID from session or default
            $userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 1;
            
            $sql = "INSERT INTO expenses 
                    (expense_date, category, description, vendor, amount, payment_method, status, notes, user_id) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $this->db->prepare($sql);
            $success = $stmt->execute([
                $data['expense_date'],
                $data['category'],
                $data['description'],
                $data['vendor'] ?? null,
                floatval($data['amount']),
                $data['payment_method'] ?? 'cash',
                $data['status'] ?? 'pending',
                $data['notes'] ?? null,
                $userId
            ]);
            
            if ($success) {
                return [
                    'success' => true,
                    'message' => 'Expense created successfully',
                    'id' => $this->db->lastInsertId()
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Failed to create expense'
                ];
            }
            
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Database error: ' . $e->getMessage()
            ];
        }
    }
    
    // Update expense
    public function updateExpense($id, $data) {
        try {
            // Check if expense exists
            $checkSql = "SELECT id FROM expenses WHERE id = ?";
            $checkStmt = $this->db->prepare($checkSql);
            $checkStmt->execute([$id]);
            
            if (!$checkStmt->fetch(PDO::FETCH_ASSOC)) {
                return [
                    'success' => false,
                    'message' => 'Expense not found'
                ];
            }
            
            $sql = "UPDATE expenses SET 
                    expense_date = ?,
                    category = ?,
                    description = ?,
                    vendor = ?,
                    amount = ?,
                    payment_method = ?,
                    status = ?,
                    notes = ?,
                    updated_at = CURRENT_TIMESTAMP
                    WHERE id = ?";
            
            $stmt = $this->db->prepare($sql);
            $success = $stmt->execute([
                $data['expense_date'],
                $data['category'],
                $data['description'],
                $data['vendor'] ?? null,
                floatval($data['amount']),
                $data['payment_method'] ?? 'cash',
                $data['status'] ?? 'pending',
                $data['notes'] ?? null,
                $id
            ]);
            
            if ($success) {
                return [
                    'success' => true,
                    'message' => 'Expense updated successfully'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Failed to update expense'
                ];
            }
            
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Database error: ' . $e->getMessage()
            ];
        }
    }
    
    // Delete expense
    public function deleteExpense($id) {
        try {
            $sql = "DELETE FROM expenses WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $success = $stmt->execute([$id]);
            
            if ($success && $stmt->rowCount() > 0) {
                return [
                    'success' => true,
                    'message' => 'Expense deleted successfully'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Expense not found or already deleted'
                ];
            }
            
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Database error: ' . $e->getMessage()
            ];
        }
    }
    
    // Get expense statistics for charts
    public function getExpenseStats() {
        try {
            $stats = [];
            
            // Monthly trend (last 6 months)
            $monthlyTrend = [];
            for ($i = 5; $i >= 0; $i--) {
                $month = date('Y-m', strtotime("-$i months"));
                $monthName = date('M', strtotime($month . '-01'));
                
                $sql = "SELECT COALESCE(SUM(amount), 0) as total 
                        FROM expenses 
                        WHERE DATE_FORMAT(expense_date, '%Y-%m') = ?";
                
                $stmt = $this->db->prepare($sql);
                $stmt->execute([$month]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                
                $monthlyTrend[] = [
                    'month' => $monthName,
                    'total' => (float)$result['total']
                ];
            }
            $stats['monthly_trend'] = $monthlyTrend;
            
            // Category breakdown
            $categorySql = "SELECT category, SUM(amount) as total 
                           FROM expenses 
                           GROUP BY category 
                           ORDER BY total DESC";
            
            $stmt = $this->db->query($categorySql);
            $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $categoryBreakdown = [];
            foreach ($categories as $cat) {
                $categoryBreakdown[] = [
                    'category' => $cat['category'],
                    'total' => (float)$cat['total']
                ];
            }
            $stats['category_breakdown'] = $categoryBreakdown;
            
            return [
                'success' => true,
                'data' => $stats
            ];
            
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Database error: ' . $e->getMessage()
            ];
        }
    }
}
?>