<?php
// php/api/reports/customer_report.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/ReportController.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    session_start();
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $controller = new ReportController();
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $params = [
            'start_date' => $_GET['start_date'] ?? date('Y-m-01', strtotime('-1 year')),
            'end_date' => $_GET['end_date'] ?? date('Y-m-t')
        ];
        
        $result = $controller->generateCustomerReport($params);
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $json = file_get_contents('php://input');
        $data = json_decode($json, true);
        $params = $data['params'] ?? [];
        $result = $controller->generateCustomerReport($params);
        
    } else {
        http_response_code(405);
        $result = ['success' => false, 'message' => 'Method not allowed'];
    }
    
    echo json_encode($result);
    
} catch (Exception $e) {
    error_log("Customer Report API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Internal server error']);
}
?>