<?php
// php/api/reports/sales_report.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/ReportController.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    // Check authentication (simplified - implement proper auth)
    session_start();
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $controller = new ReportController();
    $requestMethod = $_SERVER['REQUEST_METHOD'];
    
    if ($requestMethod === 'GET') {
        // Get parameters from query string
        $params = [
            'start_date' => $_GET['start_date'] ?? date('Y-m-01'),
            'end_date' => $_GET['end_date'] ?? date('Y-m-t'),
            'category' => $_GET['category'] ?? null,
            'group_by' => $_GET['group_by'] ?? 'day',
            'customer_id' => $_GET['customer_id'] ?? null,
            'payment_method' => $_GET['payment_method'] ?? null,
            'limit' => $_GET['limit'] ?? 100
        ];
        
        $result = $controller->generateSalesReport($params);
        
    } elseif ($requestMethod === 'POST') {
        // Get parameters from POST data
        $json = file_get_contents('php://input');
        $data = json_decode($json, true);
        
        $params = $data['params'] ?? [];
        $action = $data['action'] ?? 'generate_sales_report';
        
        switch ($action) {
            case 'daily_summary':
                $result = $controller->generateDailySalesSummary($params);
                break;
            case 'hourly_trend':
                $result = $controller->generateHourlySalesTrend($params);
                break;
            case 'top_products':
                $result = $controller->generateTopProductsReport($params);
                break;
            default:
                $result = $controller->generateSalesReport($params);
        }
        
    } else {
        http_response_code(405);
        $result = ['success' => false, 'message' => 'Method not allowed'];
    }
    
    echo json_encode($result);
    
} catch (Exception $e) {
    error_log("Sales Report API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Internal server error',
        'error' => $e->getMessage()
    ]);
}
?>