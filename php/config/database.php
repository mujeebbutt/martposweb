<?php
// config/database.php - Complete Database configuration

// Define database constants if not already defined
defined('DB_HOST') or define('DB_HOST', 'localhost');
defined('DB_USER') or define('DB_USER', 'root');
defined('DB_PASS') or define('DB_PASS', '');
defined('DB_NAME') or define('DB_NAME', 'mart_pos');
defined('DB_CHARSET') or define('DB_CHARSET', 'utf8mb4');
defined('DB_PORT') or define('DB_PORT', 3306);
defined('DB_OPTIONS') or define('DB_OPTIONS', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false
]);

class Database {
    private $host = DB_HOST;
    private $user = DB_USER;
    private $pass = DB_PASS;
    private $dbname = DB_NAME;
    private $charset = DB_CHARSET;
    private $port = DB_PORT;
    
    private $pdo;
    private $stmt;
    private static $instance = null;
    
    private function __construct() {
        try {
            $dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->dbname};charset={$this->charset}";
            
            $options = DB_OPTIONS;
            
            $this->pdo = new PDO($dsn, $this->user, $this->pass, $options);
            
            // Set timezone if needed
            $this->pdo->exec("SET time_zone = '+00:00'");
            
        } catch (PDOException $e) {
            // Log error but don't expose details to users
            error_log("Database Connection Error: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
            
            // Return a user-friendly error
            throw new Exception("Database connection failed. Please check your configuration.");
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->pdo;
    }
    
    // MySQLi connection for legacy code
    public function getMysqliConnection() {
        try {
            $mysqli = @new mysqli($this->host, $this->user, $this->pass, $this->dbname, $this->port);
            
            if ($mysqli->connect_error) {
                error_log("MySQLi Connection Error: " . $mysqli->connect_error);
                throw new Exception("Database connection failed.");
            }
            
            $mysqli->set_charset($this->charset);
            return $mysqli;
            
        } catch (Exception $e) {
            error_log("MySQLi Error: " . $e->getMessage());
            throw new Exception("Database connection error.");
        }
    }
    
    // Test database connection
    public function testConnection() {
        try {
            $test = $this->pdo->query("SELECT 1");
            return ['success' => true, 'message' => 'Database connected successfully'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database connection failed: ' . $e->getMessage()];
        }
    }
    
    // PDO query methods
    public function query($sql) {
        $this->stmt = $this->pdo->prepare($sql);
        return $this;
    }
    
    public function bind($param, $value, $type = null) {
        if (is_null($type)) {
            switch (true) {
                case is_int($value):
                    $type = PDO::PARAM_INT;
                    break;
                case is_bool($value):
                    $type = PDO::PARAM_BOOL;
                    break;
                case is_null($value):
                    $type = PDO::PARAM_NULL;
                    break;
                default:
                    $type = PDO::PARAM_STR;
            }
        }
        $this->stmt->bindValue($param, $value, $type);
        return $this;
    }
    
    public function execute() {
        try {
            return $this->stmt->execute();
        } catch (PDOException $e) {
            error_log("Query Execution Error: " . $e->getMessage() . " | SQL: " . $this->stmt->queryString);
            throw new Exception("Database query failed.");
        }
    }
    
    public function resultSet() {
        $this->execute();
        return $this->stmt->fetchAll();
    }
    
    public function single() {
        $this->execute();
        return $this->stmt->fetch();
    }
    
    public function rowCount() {
        return $this->stmt->rowCount();
    }
    
    public function lastInsertId() {
        return $this->pdo->lastInsertId();
    }
    
    // Helper method for executing quick queries
    public function executeQuery($sql, $params = []) {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            error_log("Query Error: " . $e->getMessage() . " | SQL: " . $sql);
            return false;
        }
    }
    
    // Begin transaction
    public function beginTransaction() {
        return $this->pdo->beginTransaction();
    }
    
    // Commit transaction
    public function commit() {
        return $this->pdo->commit();
    }
    
    // Rollback transaction
    public function rollBack() {
        return $this->pdo->rollBack();
    }
    
    // Close connection
    public function close() {
        $this->pdo = null;
        self::$instance = null;
    }
}
?>