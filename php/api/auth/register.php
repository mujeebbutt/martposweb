<?php
// php/api/auth/register.php - UPDATED FOR YOUR DATABASE

// Start session first
session_start();

// Set headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Include database
$project_root = dirname(dirname(dirname(__FILE__)));
require_once $project_root . '/config/database.php';

$response = ['success' => false, 'message' => '', 'user' => null];

try {
    // Get JSON data
    $input = file_get_contents('php://input');
    
    if (empty($input)) {
        throw new Exception('No data received');
    }
    
    $data = json_decode($input, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Invalid JSON data');
    }
    
    // Debug - log what we receive
    error_log("Register Data: " . print_r($data, true));
    
    // Check required fields
    $required = ['storeName', 'fullName', 'email', 'password', 'phone'];
    $missing = [];
    
    foreach ($required as $field) {
        if (!isset($data[$field]) || trim($data[$field]) === '') {
            $missing[] = $field;
        }
    }
    
    if (!empty($missing)) {
        throw new Exception('Please fill all required fields: ' . implode(', ', $missing));
    }
    
    // Get and sanitize data
    $storeName = trim($data['storeName']);
    $fullName = trim($data['fullName']);
    $email = trim($data['email']);
    $password = $data['password'];
    $phone = trim($data['phone']);
    $storeType = isset($data['storeType']) ? trim($data['storeType']) : 'grocery';
    
    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Please enter a valid email address');
    }
    
    // Validate password length
    if (strlen($password) < 6) {
        throw new Exception('Password must be at least 6 characters');
    }
    
    // Get database connection
    $db = Database::getInstance()->getConnection();
    
    // Check if email already exists
    $checkSql = "SELECT id FROM users WHERE email = ?";
    $checkStmt = $db->prepare($checkSql);
    $checkStmt->execute([$email]);
    
    if ($checkStmt->rowCount() > 0) {
        throw new Exception('Email already exists. Please use a different email.');
    }
    
    // Hash password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    // Generate username from email
    $username = strtolower(explode('@', $email)[0]);
    $username = preg_replace('/[^a-z0-9]/', '', $username);
    
    // Ensure username is unique
    $counter = 1;
    $baseUsername = $username;
    while (true) {
        $checkUserSql = "SELECT id FROM users WHERE username = ?";
        $checkUserStmt = $db->prepare($checkUserSql);
        $checkUserStmt->execute([$username]);
        
        if ($checkUserStmt->rowCount() == 0) {
            break;
        }
        $username = $baseUsername . $counter;
        $counter++;
    }
    
    // Insert user - USING YOUR EXISTING DATABASE COLUMNS
    // We'll store store info in profile_image field as JSON (temporary solution)
    $storeInfo = json_encode([
        'store_name' => $storeName,
        'store_type' => $storeType,
        'registered_at' => date('Y-m-d H:i:s')
    ]);
    
    $sql = "INSERT INTO users (username, password, full_name, email, phone, role, profile_image) 
            VALUES (?, ?, ?, ?, ?, 'admin', ?)";
    
    $stmt = $db->prepare($sql);
    $result = $stmt->execute([
        $username,
        $hashedPassword,
        $fullName,
        $email,
        $phone,
        $storeInfo  // Store info as JSON in profile_image field
    ]);
    
    if (!$result) {
        throw new Exception('Failed to create account. Please try again.');
    }
    
    // Get user ID
    $userId = $db->lastInsertId();
    
    // Get created user (without password)
    $userSql = "SELECT id, username, full_name, email, phone, role, profile_image, created_at 
               FROM users WHERE id = ?";
    $userStmt = $db->prepare($userSql);
    $userStmt->execute([$userId]);
    $user = $userStmt->fetch(PDO::FETCH_ASSOC);
    
    // Decode store info from profile_image
    if (!empty($user['profile_image'])) {
        $storeData = json_decode($user['profile_image'], true);
        if ($storeData) {
            $user['store_name'] = $storeData['store_name'] ?? '';
            $user['store_type'] = $storeData['store_type'] ?? '';
        }
    }
    
    // Set session for auto-login
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['store_name'] = $storeName;
    $_SESSION['store_type'] = $storeType;
    $_SESSION['logged_in'] = true;
    $_SESSION['login_time'] = time();
    
    // Success response
    $response['success'] = true;
    $response['message'] = 'Account created successfully!';
    $response['user'] = $user;
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log("Register Error: " . $e->getMessage());
}

// Output response
echo json_encode($response);
exit;
?>