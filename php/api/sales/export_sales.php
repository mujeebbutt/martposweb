<?php
/**
 * export_sales.php - API endpoint for exporting sales data
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../../config/database.php';

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="sales_export_' . date('Y-m-d') . '.csv"');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

try {
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    // Build WHERE conditions from query parameters
    $where = [];
    $queryParams = [];
    
    // Date range filters
    if (!empty($_GET['start_date'])) {
        $where[] = "DATE(s.sale_date) >= :start_date";
        $queryParams[':start_date'] = $_GET['start_date'];
    }
    
    if (!empty($_GET['end_date'])) {
        $where[] = "DATE(s.sale_date) <= :end_date";
        $queryParams[':end_date'] = $_GET['end_date'];
    }
    
    // Status filter
    if (!empty($_GET['status'])) {
        $where[] = "s.sale_status = :status";
        $queryParams[':status'] = $_GET['status'];
    }
    
    // Payment status filter
    if (!empty($_GET['payment_status'])) {
        $where[] = "s.payment_status = :payment_status";
        $queryParams[':payment_status'] = $_GET['payment_status'];
    }
    
    $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
    
    // Query to get sales data
    $sql = "SELECT 
            s.invoice_no,
            s.sale_date,
            c.full_name as customer_name,
            c.phone as customer_phone,
            c.email as customer_email,
            s.items_count,
            s.subtotal,
            s.discount_amount,
            s.tax_amount,
            s.shipping_charge,
            s.total_amount,
            s.amount_paid,
            s.balance_due,
            s.payment_method,
            s.payment_status,
            s.sale_status,
            u.full_name as cashier_name,
            s.notes
            FROM sales s
            LEFT JOIN customers c ON s.customer_id = c.id
            LEFT JOIN users u ON s.user_id = u.id
            $whereClause
            ORDER BY s.sale_date DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($queryParams);
    $sales = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Output CSV headers
    $output = fopen('php://output', 'w');
    
    // Add BOM for Excel compatibility
    fwrite($output, "\xEF\xBB\xBF");
    
    // Add column headers
    fputcsv($output, [
        'Invoice No',
        'Date',
        'Time',
        'Customer Name',
        'Customer Phone',
        'Customer Email',
        'Items Count',
        'Subtotal (₹)',
        'Discount (₹)',
        'Tax (₹)',
        'Shipping (₹)',
        'Total Amount (₹)',
        'Amount Paid (₹)',
        'Balance Due (₹)',
        'Payment Method',
        'Payment Status',
        'Sale Status',
        'Cashier',
        'Notes'
    ]);
    
    // Add data rows
    foreach ($sales as $sale) {
        $saleDate = new DateTime($sale['sale_date']);
        
        fputcsv($output, [
            $sale['invoice_no'],
            $saleDate->format('Y-m-d'),
            $saleDate->format('H:i:s'),
            $sale['customer_name'] ?? 'Walk-in Customer',
            $sale['customer_phone'] ?? '',
            $sale['customer_email'] ?? '',
            $sale['items_count'] ?? 0,
            number_format($sale['subtotal'] ?? 0, 2),
            number_format($sale['discount_amount'] ?? 0, 2),
            number_format($sale['tax_amount'] ?? 0, 2),
            number_format($sale['shipping_charge'] ?? 0, 2),
            number_format($sale['total_amount'] ?? 0, 2),
            number_format($sale['amount_paid'] ?? 0, 2),
            number_format($sale['balance_due'] ?? 0, 2),
            $sale['payment_method'] ?? 'cash',
            $sale['payment_status'] ?? 'pending',
            $sale['sale_status'] ?? 'pending',
            $sale['cashier_name'] ?? 'System',
            $sale['notes'] ?? ''
        ]);
    }
    
    fclose($output);
    
} catch (Exception $e) {
    // Fallback to JSON error if CSV fails
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Export failed: ' . $e->getMessage()
    ]);
}
?>