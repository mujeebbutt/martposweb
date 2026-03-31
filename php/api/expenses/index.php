<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Get base path
$basePath = dirname(dirname(dirname(__FILE__)));
require_once $basePath . '/controllers/ExpenseController.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get request method
$method = $_SERVER['REQUEST_METHOD'];

// Parse request data
$data = [];
if ($method === 'GET') {
    $data = $_GET;
} else {
    $input = file_get_contents('php://input');
    if (!empty($input)) {
        $data = json_decode($input, true);
    }
    if (!$data) {
        $data = $_POST;
    }
}

// Create controller instance
$controller = new ExpenseController();

// Route the request
$response = [];

try {
    switch ($method) {
        case 'GET':
            if (isset($data['id'])) {
                $response = $controller->getExpenseById($data['id']);
            } elseif (isset($data['stats'])) {
                $response = $controller->getExpenseStats();
            } else {
                $filters = [
                    'category' => $data['category'] ?? '',
                    'status' => $data['status'] ?? '',
                    'date_from' => $data['date_from'] ?? '',
                    'date_to' => $data['date_to'] ?? ''
                ];
                $response = $controller->getExpenses($filters);
            }
            break;
            
        case 'POST':
            if (isset($data['_method']) && $data['_method'] === 'DELETE') {
                $response = $controller->deleteExpense($data['id'] ?? 0);
            } elseif (isset($data['id']) && !empty($data['id'])) {
                $response = $controller->updateExpense($data['id'], $data);
            } else {
                $response = $controller->createExpense($data);
            }
            break;
            
        default:
            $response = [
                'success' => false,
                'message' => 'Method not allowed'
            ];
            http_response_code(405);
    }
} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ];
    http_response_code(500);
}

// Send response
echo json_encode($response);
exit;
?>