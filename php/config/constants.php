<?php
// config/constants.php - Application Constants

// ==================== DATABASE CONFIGURATION ====================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', ''); // Leave empty for XAMPP default
define('DB_NAME', 'mart_pos');
define('DB_CHARSET', 'utf8mb4');
define('DB_PORT', 3306);
define('DB_BACKUP_PATH', dirname(dirname(__DIR__)) . '/backups/');

// Application Info
define('APP_NAME', 'Mart POS System');
define('APP_VERSION', '1.0.0');
define('APP_DEBUG', true); // Set to false in production

// Session Configuration
define('SESSION_NAME', 'MART_POS_SESSION');
define('SESSION_LIFETIME', 86400); // 24 hours in seconds
define('SESSION_PATH', '/');
define('SESSION_DOMAIN', '');
define('SESSION_SECURE', false);
define('SESSION_HTTPONLY', true);
define('SESSION_SAMESITE', 'Lax');

// User Roles
define('ROLE_ADMIN', 'admin');
define('ROLE_MANAGER', 'manager');
define('ROLE_CASHIER', 'cashier');

// Sale Status
define('SALE_COMPLETED', 'completed');
define('SALE_PENDING', 'pending');
define('SALE_CANCELLED', 'cancelled');
define('SALE_REFUNDED', 'refunded');

// Payment Methods
define('PAYMENT_CASH', 'cash');
define('PAYMENT_CARD', 'card');
define('PAYMENT_UPI', 'upi');
define('PAYMENT_BANK_TRANSFER', 'bank_transfer');
define('PAYMENT_CREDIT', 'credit');
define('PAYMENT_WALLET', 'wallet');

// Payment Status
define('PAYMENT_PAID', 'paid');
define('PAYMENT_PARTIAL', 'partial');
define('PAYMENT_PENDING', 'pending');
define('PAYMENT_REFUNDED', 'refunded');

// Expense Categories
define('EXPENSE_RENT', 'rent');
define('EXPENSE_UTILITIES', 'utilities');
define('EXPENSE_SALARIES', 'salaries');
define('EXPENSE_SUPPLIES', 'supplies');
define('EXPENSE_MAINTENANCE', 'maintenance');
define('EXPENSE_MARKETING', 'marketing');
define('EXPENSE_TRANSPORT', 'transport');
define('EXPENSE_OTHER', 'other');

// Inventory Transaction Types
define('INV_PURCHASE', 'purchase');
define('INV_SALE', 'sale');
define('INV_RETURN', 'return');
define('INV_ADJUSTMENT', 'adjustment');
define('INV_DAMAGE', 'damage');
define('INV_TRANSFER', 'transfer');

// Customer Types
define('CUSTOMER_RETAIL', 'retail');
define('CUSTOMER_WHOLESALE', 'wholesale');
define('CUSTOMER_CORPORATE', 'corporate');

// File Upload Limits (in bytes)
define('MAX_UPLOAD_SIZE', 5242880); // 5MB
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'gif']);
define('ALLOWED_DOC_TYPES', ['pdf', 'csv', 'xlsx', 'xls']);

// API Response Codes
define('API_SUCCESS', 200);
define('API_CREATED', 201);
define('API_BAD_REQUEST', 400);
define('API_UNAUTHORIZED', 401);
define('API_FORBIDDEN', 403);
define('API_NOT_FOUND', 404);
define('API_METHOD_NOT_ALLOWED', 405);
define('API_VALIDATION_ERROR', 422);
define('API_SERVER_ERROR', 500);

// Date Formats
define('DATE_FORMAT', 'Y-m-d');
define('DATETIME_FORMAT', 'Y-m-d H:i:s');
define('TIME_FORMAT', 'H:i:s');
define('DISPLAY_DATE_FORMAT', 'd/m/Y');
define('DISPLAY_DATETIME_FORMAT', 'd/m/Y H:i:s');

// Currency
define('CURRENCY', '₹');
define('CURRENCY_CODE', 'INR');
define('DECIMAL_SEPARATOR', '.');
define('THOUSANDS_SEPARATOR', ',');

// Security
define('PASSWORD_MIN_LENGTH', 6);
define('PASSWORD_MAX_LENGTH', 72);
define('TOKEN_EXPIRY', 3600); // 1 hour
define('CSRF_TOKEN_NAME', 'csrf_token');

// Pagination
define('ITEMS_PER_PAGE', 20);
define('MAX_ITEMS_PER_PAGE', 100);

// Report Settings
define('REPORT_DAYS_RETENTION', 365); // Keep reports for 1 year
define('BACKUP_DAYS_RETENTION', 30); // Keep backups for 30 days

// Paths
define('BASE_URL', (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]");
define('APP_ROOT', dirname(dirname(__DIR__)));
define('UPLOAD_PATH', APP_ROOT . '/uploads/');
define('LOG_PATH', APP_ROOT . '/logs/');
define('TEMP_PATH', APP_ROOT . '/temp/');

// Create necessary directories if they don't exist
$directories = [UPLOAD_PATH, LOG_PATH, DB_BACKUP_PATH, TEMP_PATH];
foreach ($directories as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
}

// Error reporting based on debug mode
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Set default timezone
date_default_timezone_set('Asia/Islamabad');
?>