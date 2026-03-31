<?php
// php/api/reports/financial_report.php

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
    // Check authentication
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
            'include_comparison' => isset($_GET['include_comparison']) ? 
                filter_var($_GET['include_comparison'], FILTER_VALIDATE_BOOLEAN) : false,
            'detailed' => isset($_GET['detailed']) ? 
                filter_var($_GET['detailed'], FILTER_VALIDATE_BOOLEAN) : false
        ];
        
        $result = $controller->generateFinancialReport($params);
        
    } elseif ($requestMethod === 'POST') {
        // Get parameters from POST data
        $json = file_get_contents('php://input');
        $data = json_decode($json, true);
        
        $params = $data['params'] ?? [];
        $result = $controller->generateFinancialReport($params);
        
    } else {
        http_response_code(405);
        $result = ['success' => false, 'message' => 'Method not allowed'];
    }
    
    echo json_encode($result);
    
} catch (Exception $e) {
    error_log("Financial Report API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Internal server error',
        'error' => $e->getMessage()
    ]);
}
?>