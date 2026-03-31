<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    // Start session
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Include database
    require_once __DIR__ . '/../../config/database.php';
    
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    // Get action from query parameter
    $action = $_GET['action'] ?? '';
    
    // Get POST data
    $data = $_POST;
    
    if ($action === 'delete') {
        // Delete expense
        $id = $data['id'] ?? 0;
        
        if (empty($id)) {
            throw new Exception('Expense ID is required');
        }
        
        $sql = "DELETE FROM expenses WHERE id = ?";
        $stmt = $db->prepare($sql);
        $success = $stmt->execute([$id]);
        
        if ($success && $stmt->rowCount() > 0) {
            echo json_encode([
                'success' => true,
                'message' => 'Expense deleted successfully'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Expense not found or already deleted'
            ]);
        }
        exit;
    }
    
    // Validate required fields for create/update
    $requiredFields = ['expense_date', 'category', 'description', 'amount'];
    foreach ($requiredFields as $field) {
        if (empty($data[$field])) {
            echo json_encode([
                'success' => false,
                'message' => "Field '$field' is required"
            ]);
            exit;
        }
    }
    
    // Validate category
    $validCategories = ['rent', 'utilities', 'salaries', 'supplies', 'maintenance', 'marketing', 'transport', 'other'];
    if (!in_array($data['category'], $validCategories)) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid category selected'
        ]);
        exit;
    }
    
    // Set default values
    $payment_method = $data['payment_method'] ?? 'cash';
    $vendor = !empty($data['vendor']) ? $data['vendor'] : null;
    $notes = !empty($data['notes']) ? $data['notes'] : null;
    $amount = floatval($data['amount']);
    
    // Get user ID from session or use default
    $user_id = $_SESSION['user_id'] ?? 1;
    
    if ($action === 'update') {
        // Update existing expense
        $id = $data['id'] ?? 0;
        
        if (empty($id)) {
            echo json_encode([
                'success' => false,
                'message' => 'Expense ID is required for update'
            ]);
            exit;
        }
        
        $sql = "UPDATE expenses SET 
                expense_date = ?,
                category = ?,
                description = ?,
                vendor = ?,
                amount = ?,
                payment_method = ?,
                notes = ?,
                user_id = ?,
                updated_at = CURRENT_TIMESTAMP
                WHERE id = ?";
        
        $stmt = $db->prepare($sql);
        
        $params = [
            $data['expense_date'],
            $data['category'],
            $data['description'],
            $vendor,
            $amount,
            $payment_method,
            $notes,
            $user_id,
            $id
        ];
        
        $success = $stmt->execute($params);
        
        if ($success) {
            echo json_encode([
                'success' => true,
                'message' => 'Expense updated successfully'
            ]);
        } else {
            $error = $stmt->errorInfo();
            echo json_encode([
                'success' => false,
                'message' => 'Failed to update expense: ' . ($error[2] ?? 'Unknown error')
            ]);
        }
        
    } else {
        // Create new expense
        $sql = "INSERT INTO expenses 
                (expense_date, category, description, vendor, amount, payment_method, notes, user_id) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $db->prepare($sql);
        
        $params = [
            $data['expense_date'],
            $data['category'],
            $data['description'],
            $vendor,
            $amount,
            $payment_method,
            $notes,
            $user_id
        ];
        
        $success = $stmt->execute($params);
        
        if ($success) {
            echo json_encode([
                'success' => true,
                'message' => 'Expense created successfully',
                'id' => $db->lastInsertId()
            ]);
        } else {
            $error = $stmt->errorInfo();
            echo json_encode([
                'success' => false,
                'message' => 'Failed to create expense: ' . ($error[2] ?? 'Unknown error')
            ]);
        }
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);
}
?>