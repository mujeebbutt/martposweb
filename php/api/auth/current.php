<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
session_start();

require_once '../../config/database.php';

$response = ['success' => false, 'user' => null];

try {
    if (!isset($_SESSION['user_id'])) {
        $response['error'] = 'Not authenticated';
        echo json_encode($response);
        exit;
    }
    
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("
        SELECT 
            id, 
            username, 
            full_name, 
            email, 
            phone, 
            role,
            profile_image,
            status,
            DATE_FORMAT(last_login, '%Y-%m-%d %H:%i:%s') as last_login,
            DATE_FORMAT(created_at, '%Y-%m-%d') as joined_date
        FROM users 
        WHERE id = :id AND status = 'active'
    ");
    $stmt->execute([':id' => $_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        // Get additional stats
        $statsStmt = $db->prepare("
            SELECT 
                (SELECT COUNT(*) FROM sales WHERE user_id = :user_id) as total_sales,
                (SELECT COUNT(*) FROM customers WHERE user_id = :user_id) as customers_added,
                (SELECT SUM(total_amount) FROM sales WHERE user_id = :user_id AND sale_status = 'completed') as total_revenue
        ");
        $statsStmt->execute([':user_id' => $_SESSION['user_id']]);
        $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
        
        $user['stats'] = $stats;
        $response['success'] = true;
        $response['user'] = $user;
    } else {
        $response['error'] = 'User not found';
        session_destroy();
    }
} catch (Exception $e) {
    $response['error'] = 'Database error';
    error_log("Current user error: " . $e->getMessage());
}

echo json_encode($response);
?>