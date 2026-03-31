<?php
// helpers/Session.php - Session management helper

class Session {
    private $timeout = 1800; // 30 minutes in seconds
    private $lastActivityKey = 'last_activity';
    
    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    // Check if user is logged in
    public function isLoggedIn() {
        return isset($_SESSION['user_id']) && isset($_SESSION['username']);
    }
    
    // Check session timeout
    public function checkTimeout() {
        if (isset($_SESSION[$this->lastActivityKey])) {
            $inactive = time() - $_SESSION[$this->lastActivityKey];
            
            if ($inactive > $this->timeout) {
                $this->destroy();
                return false;
            }
        }
        
        $_SESSION[$this->lastActivityKey] = time();
        return true;
    }
    
    // Set user session
    public function setUser($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION[$this->lastActivityKey] = time();
        $_SESSION['full_name'] = $user['full_name'] ?? $user['username'];
        $_SESSION['email'] = $user['email'] ?? '';
    }
    
    // Get user from session
    public function getUser() {
        if ($this->isLoggedIn() && $this->checkTimeout()) {
            return [
                'id' => $_SESSION['user_id'],
                'username' => $_SESSION['username'],
                'role' => $_SESSION['role'],
                'full_name' => $_SESSION['full_name'] ?? $_SESSION['username'],
                'email' => $_SESSION['email'] ?? ''
            ];
        }
        return null;
    }
    
    // Require login (redirect if not logged in)
    public function requireLogin() {
        if (!$this->isLoggedIn() || !$this->checkTimeout()) {
            http_response_code(401);
            echo json_encode([
                'authenticated' => false,
                'message' => 'Authentication required'
            ]);
            exit();
        }
    }
    
    // Get session value
    public function get($key) {
        return $_SESSION[$key] ?? null;
    }
    
    // Set session value
    public function set($key, $value) {
        $_SESSION[$key] = $value;
    }
    
    // Destroy session (logout)
    public function destroy() {
        // Unset all session variables
        $_SESSION = array();
        
        // Delete session cookie
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        // Destroy the session
        session_destroy();
    }
    
    // Set session timeout
    public function setTimeout($seconds) {
        $this->timeout = $seconds;
    }
    
    // Check if user has specific role
    public function hasRole($requiredRole) {
        $user = $this->getUser();
        if (!$user) return false;
        
        $roleHierarchy = [
            'cashier' => 1,
            'manager' => 2,
            'admin' => 3
        ];
        
        $userRoleLevel = $roleHierarchy[$user['role']] ?? 0;
        $requiredRoleLevel = $roleHierarchy[$requiredRole] ?? 0;
        
        return $userRoleLevel >= $requiredRoleLevel;
    }
    
    // Require specific role
    public function requireRole($requiredRole) {
        if (!$this->hasRole($requiredRole)) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'Insufficient permissions'
            ]);
            exit();
        }
    }
}
?>