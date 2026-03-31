<?php
// php/api/auth/check.php - FIXED VERSION
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Credentials: true');

// Configure session cookie
ini_set('session.cookie_samesite', 'None');
ini_set('session.cookie_secure', true);
ini_set('session.cookie_httponly', true);

// Start session
session_start();

$response = ['authenticated' => false, 'user' => null, 'message' => ''];

try {
    // Debug: Log session info
    error_log("Check session - ID: " . session_id() . ", Status: " . session_status());
    error_log("Session data: " . print_r($_SESSION, true));
    
    // Check if user is logged in
    if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true && isset($_SESSION['user_id'])) {
        
        // Load database
        $db_path = __DIR__ . '/../../config/database.php';
        require_once $db_path;
        
        if (!class_exists('Database')) {
            throw new Exception('Database class not found');
        }
        
        $db = Database::getInstance()->getConnection();
        
        // Get user data
        $stmt = $db->prepare("
            SELECT id, username, full_name, email, phone, role, 
                   status, created_at, last_login
            FROM users 
            WHERE id = :id AND status = 'active'
        ");
        
        $stmt->execute([':id' => $_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            // Remove password if exists
            unset($user['password']);
            
            $response['authenticated'] = true;
            $response['user'] = $user;
            $response['message'] = 'Authenticated';
            $response['session_id'] = session_id(); // Debug
            
            // Update last login
            $updateStmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = :id");
            $updateStmt->execute([':id' => $_SESSION['user_id']]);
            
        } else {
            // User not found or inactive
            $response['message'] = 'User account not found or inactive';
            session_destroy();
        }
        
    } else {
        $response['message'] = 'Not logged in';
        $response['session_status'] = session_status();
        $response['session_data'] = $_SESSION; // Debug
    }
    
} catch (Exception $e) {
    $response['message'] = 'Error: ' . $e->getMessage();
}

// Output JSON
echo json_encode($response);
exit;