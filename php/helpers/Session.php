<?php
// Session.php - Session management helper

class Session {
    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) {
            session_name(SESSION_NAME);
            session_set_cookie_params([
                'lifetime' => SESSION_LIFETIME,
                'path' => SESSION_PATH,
                'domain' => SESSION_DOMAIN,
                'secure' => SESSION_SECURE,
                'httponly' => SESSION_HTTPONLY,
                'samesite' => SESSION_SAMESITE
            ]);
            session_start();
        }
    }
    
    public function set($key, $value) {
        $_SESSION[$key] = $value;
    }
    
    public function get($key) {
        return $_SESSION[$key] ?? null;
    }
    
    public function has($key) {
        return isset($_SESSION[$key]);
    }
    
    public function remove($key) {
        unset($_SESSION[$key]);
    }
    
    public function destroy() {
        session_destroy();
        $_SESSION = [];
    }
    
    public function regenerate() {
        session_regenerate_id(true);
    }
    
    public function setUser($user) {
        $this->set('user_id', $user['id']);
        $this->set('username', $user['username']);
        $this->set('full_name', $user['full_name']);
        $this->set('role', $user['role']);
        $this->set('logged_in', true);
        $this->set('login_time', time());
    }
    
    public function getUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        return [
            'id' => $this->get('user_id'),
            'username' => $this->get('username'),
            'full_name' => $this->get('full_name'),
            'role' => $this->get('role')
        ];
    }
    
    public function isLoggedIn() {
        return $this->get('logged_in') === true;
    }
    
    public function checkTimeout() {
        if (!$this->isLoggedIn()) {
            return false;
        }
        
        $loginTime = $this->get('login_time');
        $currentTime = time();
        
        if (($currentTime - $loginTime) > SESSION_LIFETIME) {
            $this->destroy();
            return false;
        }
        
        // Update last activity
        $this->set('login_time', $currentTime);
        return true;
    }
    
    public function requireLogin() {
        if (!$this->isLoggedIn() || !$this->checkTimeout()) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'message' => 'Authentication required',
                'redirect' => 'login.html'
            ]);
            exit();
        }
    }
    
    public function requireRole($requiredRole) {
        $this->requireLogin();
        
        $userRole = $this->get('role');
        
        // Role hierarchy: admin > manager > cashier
        $roleHierarchy = [
            'cashier' => 1,
            'manager' => 2,
            'admin' => 3
        ];
        
        if (!isset($roleHierarchy[$userRole]) || 
            $roleHierarchy[$userRole] < $roleHierarchy[$requiredRole]) {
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