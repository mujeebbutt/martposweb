<?php
// controllers/AuthController.php

require_once '../config/database.php';

class AuthController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Handle user login
     */
    public function login($username, $password, $remember = false) {
        $response = ['success' => false, 'message' => '', 'user' => null];
        
        try {
            $stmt = $this->db->prepare("
                SELECT id, username, password, full_name, email, phone, 
                       role, status, profile_image, last_login
                FROM users 
                WHERE (username = :username OR email = :username) 
                AND status = 'active'
            ");
            $stmt->execute([':username' => $username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && password_verify($password, $user['password'])) {
                // Remove sensitive data
                unset($user['password']);
                
                // Update last login
                $updateStmt = $this->db->prepare("
                    UPDATE users SET last_login = NOW() WHERE id = :id
                ");
                $updateStmt->execute([':id' => $user['id']]);
                
                // Set session
                session_start();
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['logged_in'] = true;
                $_SESSION['last_activity'] = time();
                
                // Set remember me cookie if requested
                if ($remember) {
                    $token = bin2hex(random_bytes(32));
                    $expiry = time() + (30 * 24 * 60 * 60); // 30 days
                    
                    setcookie('remember_token', $token, $expiry, '/', '', false, true);
                    
                    // Store token in database
                    $tokenStmt = $this->db->prepare("
                        INSERT INTO user_tokens (user_id, token, expires_at) 
                        VALUES (:user_id, :token, FROM_UNIXTIME(:expires))
                    ");
                    $tokenStmt->execute([
                        ':user_id' => $user['id'],
                        ':token' => hash('sha256', $token),
                        ':expires' => $expiry
                    ]);
                }
                
                $response['success'] = true;
                $response['message'] = 'Login successful';
                $response['user'] = $user;
                
            } else {
                $response['message'] = 'Invalid username or password';
            }
            
        } catch (Exception $e) {
            error_log("Login error: " . $e->getMessage());
            $response['message'] = 'Server error occurred';
        }
        
        return $response;
    }
    
    /**
     * Handle user registration
     */
    public function register($data) {
        $response = ['success' => false, 'message' => '', 'user_id' => null];
        
        try {
            // Validate data
            $errors = $this->validateRegistration($data);
            if (!empty($errors)) {
                $response['message'] = implode(', ', $errors);
                return $response;
            }
            
            // Check if email exists
            $checkStmt = $this->db->prepare("
                SELECT id FROM users WHERE email = :email
            ");
            $checkStmt->execute([':email' => $data['email']]);
            
            if ($checkStmt->rowCount() > 0) {
                $response['message'] = 'Email already registered';
                return $response;
            }
            
            // Generate unique username
            $username = $this->generateUsername($data['email'], $data['full_name']);
            
            // Hash password
            $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
            
            // Start transaction
            $this->db->beginTransaction();
            
            try {
                // Insert user
                $insertStmt = $this->db->prepare("
                    INSERT INTO users (
                        username, password, full_name, email, phone, role, status
                    ) VALUES (
                        :username, :password, :full_name, :email, :phone, :role, 'active'
                    )
                ");
                
                $insertStmt->execute([
                    ':username' => $username,
                    ':password' => $hashedPassword,
                    ':full_name' => $data['full_name'],
                    ':email' => $data['email'],
                    ':phone' => $data['phone'],
                    ':role' => $data['role'] ?? 'manager'
                ]);
                
                $userId = $this->db->lastInsertId();
                
                // Store additional registration data
                if (isset($data['store_name'])) {
                    $storeInfo = json_encode([
                        'store_name' => $data['store_name'],
                        'store_type' => $data['store_type'] ?? 'grocery',
                        'registered_at' => date('Y-m-d H:i:s')
                    ]);
                    
                    $updateStmt = $this->db->prepare("
                        UPDATE users SET profile_image = :store_info WHERE id = :id
                    ");
                    $updateStmt->execute([
                        ':store_info' => $storeInfo,
                        ':id' => $userId
                    ]);
                }
                
                // Create default settings for new user
                $this->createDefaultSettings($userId);
                
                $this->db->commit();
                
                $response['success'] = true;
                $response['message'] = 'Registration successful!';
                $response['user_id'] = $userId;
                $response['username'] = $username;
                
            } catch (Exception $e) {
                $this->db->rollBack();
                throw $e;
            }
            
        } catch (Exception $e) {
            error_log("Registration error: " . $e->getMessage());
            $response['message'] = 'Registration failed: ' . $e->getMessage();
        }
        
        return $response;
    }
    
    /**
     * Validate registration data
     */
    private function validateRegistration($data) {
        $errors = [];
        
        $required = ['full_name', 'email', 'password', 'phone'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is required';
            }
        }
        
        if (isset($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email address';
        }
        
        if (isset($data['password']) && strlen($data['password']) < 6) {
            $errors[] = 'Password must be at least 6 characters';
        }
        
        if (isset($data['password']) && isset($data['confirm_password']) && 
            $data['password'] !== $data['confirm_password']) {
            $errors[] = 'Passwords do not match';
        }
        
        return $errors;
    }
    
    /**
     * Generate unique username
     */
    private function generateUsername($email, $fullName) {
        // Try email prefix first
        $username = strtolower(explode('@', $email)[0]);
        $username = preg_replace('/[^a-z0-9]/', '', $username);
        
        if (empty($username)) {
            // Use name if email prefix fails
            $username = strtolower(preg_replace('/[^a-z0-9]/', '', $fullName));
        }
        
        // Ensure minimum length
        if (strlen($username) < 3) {
            $username .= 'user';
        }
        
        // Check if username exists
        $baseUsername = $username;
        $counter = 1;
        
        while (true) {
            $checkStmt = $this->db->prepare("
                SELECT id FROM users WHERE username = :username
            ");
            $checkStmt->execute([':username' => $username]);
            
            if ($checkStmt->rowCount() == 0) {
                break;
            }
            $username = $baseUsername . $counter;
            $counter++;
        }
        
        return $username;
    }
    
    /**
     * Create default settings for new user
     */
    private function createDefaultSettings($userId) {
        // You can add default settings here
        // For example: default categories, tax rates, etc.
        
        // Insert default categories if they don't exist
        $defaultCategories = [
            ['name' => 'Grocery', 'description' => 'Food and household items'],
            ['name' => 'Beverages', 'description' => 'Drinks and beverages'],
            ['name' => 'Snacks & Chips', 'description' => 'Snacks and quick bites'],
            ['name' => 'Dairy Products', 'description' => 'Milk, cheese, yogurt'],
            ['name' => 'Bakery', 'description' => 'Bread, cakes, pastries'],
            ['name' => 'Fruits & Vegetables', 'description' => 'Fresh produce']
        ];
        
        foreach ($defaultCategories as $category) {
            $catStmt = $this->db->prepare("
                INSERT INTO categories (name, description) 
                VALUES (:name, :description)
                ON DUPLICATE KEY UPDATE id=id
            ");
            $catStmt->execute([
                ':name' => $category['name'],
                ':description' => $category['description']
            ]);
        }
    }
    
    /**
     * Check if user is authenticated
     */
    public function checkAuth() {
        session_start();
        
        $response = ['authenticated' => false, 'user' => null];
        
        if (isset($_SESSION['user_id']) && isset($_SESSION['logged_in'])) {
            // Check session expiration (30 minutes)
            if (isset($_SESSION['last_activity']) && 
                (time() - $_SESSION['last_activity']) > 1800) {
                // Session expired
                $this->logout();
                return $response;
            }
            
            // Update last activity
            $_SESSION['last_activity'] = time();
            
            // Get user data
            $stmt = $this->db->prepare("
                SELECT id, username, full_name, email, phone, role, 
                       profile_image, status, last_login
                FROM users 
                WHERE id = :id AND status = 'active'
            ");
            $stmt->execute([':id' => $_SESSION['user_id']]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                $response['authenticated'] = true;
                $response['user'] = $user;
            }
        }
        
        return $response;
    }
    
    /**
     * Handle user logout
     */
    public function logout() {
        session_start();
        
        // Clear session data
        $_SESSION = array();
        
        // Destroy session cookie
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        // Destroy session
        session_destroy();
        
        return ['success' => true, 'message' => 'Logged out successfully'];
    }
    
    /**
     * Get current user info
     */
    public function getCurrentUser() {
        $auth = $this->checkAuth();
        
        if (!$auth['authenticated']) {
            return ['success' => false, 'error' => 'Not authenticated'];
        }
        
        return ['success' => true, 'user' => $auth['user']];
    }
    
    /**
     * Reset password request
     */
    public function requestPasswordReset($email) {
        $response = ['success' => false, 'message' => ''];
        
        try {
            $stmt = $this->db->prepare("
                SELECT id, full_name FROM users WHERE email = :email AND status = 'active'
            ");
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                // Generate reset token
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                // Store token in database
                $tokenStmt = $this->db->prepare("
                    INSERT INTO password_resets (user_id, token, expires_at) 
                    VALUES (:user_id, :token, :expires)
                    ON DUPLICATE KEY UPDATE token = :token, expires_at = :expires
                ");
                $tokenStmt->execute([
                    ':user_id' => $user['id'],
                    ':token' => $token,
                    ':expires' => $expires
                ]);
                
                // In a real application, send email with reset link
                // For now, just return the token (in production, send via email)
                $resetLink = "http://yourdomain.com/reset-password?token=$token";
                
                $response['success'] = true;
                $response['message'] = 'Password reset link generated';
                $response['reset_link'] = $resetLink; // Remove in production
                $response['token'] = $token; // Remove in production
                
            } else {
                $response['message'] = 'Email not found';
            }
            
        } catch (Exception $e) {
            error_log("Password reset error: " . $e->getMessage());
            $response['message'] = 'Error processing request';
        }
        
        return $response;
    }
}
?>