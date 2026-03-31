<?php
// php/api/auth/logout.php - FINAL WORKING VERSION
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Credentials: true');

// Turn off error display
error_reporting(0);
ini_set('display_errors', 0);

// Start session
session_start();

$response = ['success' => false, 'message' => ''];

try {
    // Clear session
    session_destroy();
    
    // Clear session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    $response['success'] = true;
    $response['message'] = 'Logged out successfully';
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

// Output JSON
echo json_encode($response);
exit;