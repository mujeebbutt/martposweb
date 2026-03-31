<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../../controllers/SaleController.php';

try {
    $controller = new SaleController();
    
    // Get parameters
    $startDate = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
    $endDate = $_GET['end_date'] ?? date('Y-m-d');
    $format = $_GET['format'] ?? 'json';
    
    // Validate dates
    if (!empty($startDate) && !strtotime($startDate)) {
        throw new Exception('Invalid start date format');
    }
    
    if (!empty($endDate) && !strtotime($endDate)) {
        throw new Exception('Invalid end date format');
    }
    
    // Generate report
    $result = $controller->generateReport($startDate, $endDate, $format);
    
    if ($format === 'csv' && $result['success']) {
        // Output CSV
        header('Content-Type: ' . $result['content_type']);
        header('Content-Disposition: attachment; filename="' . $result['filename'] . '"');
        echo $result['data'];
        exit;
    }
    
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_NUMERIC_CHECK);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>