<?php
/**
 * refund_sale.php - API endpoint for processing refunds
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ]);
    exit();
}

try {
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['sale_id']) || !isset($input['refund_amount'])) {
        throw new Exception('Missing required parameters');
    }
    
    $saleId = (int)$input['sale_id'];
    $refundAmount = (float)$input['refund_amount'];
    $reason = $input['reason'] ?? '';
    $paymentMethod = $input['payment_method'] ?? 'cash';
    
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    // Begin transaction
    $db->beginTransaction();
    
    try {
        // 1. Get original sale details
        $saleSql = "SELECT * FROM sales WHERE id = :id FOR UPDATE";
        $saleStmt = $db->prepare($saleSql);
        $saleStmt->execute([':id' => $saleId]);
        $sale = $saleStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$sale) {
            throw new Exception('Sale not found');
        }
        
        // 2. Validate refund
        if ($sale['sale_status'] !== 'completed') {
            throw new Exception('Only completed sales can be refunded');
        }
        
        if ($refundAmount <= 0 || $refundAmount > $sale['total_amount']) {
            throw new Exception('Invalid refund amount');
        }
        
        // 3. Create refund transaction
        $refundInvoiceNo = 'REF-' . $sale['invoice_no'] . '-' . time();
        
        $refundSql = "INSERT INTO sales (
            invoice_no, customer_id, user_id, sale_date,
            items_count, subtotal, total_amount, amount_paid,
            payment_method, payment_status, sale_status, notes
        ) VALUES (
            :invoice_no, :customer_id, :user_id, NOW(),
            0, :subtotal, :total_amount, :amount_paid,
            :payment_method, :payment_status, :sale_status, :notes
        )";
        
        $refundStmt = $db->prepare($refundSql);
        $refundStmt->execute([
            ':invoice_no' => $refundInvoiceNo,
            ':customer_id' => $sale['customer_id'],
            ':user_id' => 1, // Default user, replace with actual user ID
            ':subtotal' => -$refundAmount,
            ':total_amount' => -$refundAmount,
            ':amount_paid' => -$refundAmount,
            ':payment_method' => $paymentMethod,
            ':payment_status' => 'paid',
            ':sale_status' => 'refunded',
            ':notes' => "Refund for invoice {$sale['invoice_no']}. Reason: {$reason}"
        ]);
        
        // 4. Update original sale status if full refund
        if ($refundAmount >= $sale['total_amount']) {
            $updateSql = "UPDATE sales SET 
                         sale_status = 'refunded',
                         notes = CONCAT(IFNULL(notes, ''), '\nFully refunded on ', NOW())
                         WHERE id = :id";
            
            $updateStmt = $db->prepare($updateSql);
            $updateStmt->execute([':id' => $saleId]);
        }
        
        // 5. Restore inventory for full refunds
        if ($refundAmount >= $sale['total_amount']) {
            restoreInventory($db, $saleId);
        }
        
        // Commit transaction
        $db->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Refund processed successfully',
            'data' => [
                'refund_invoice_no' => $refundInvoiceNo,
                'refund_amount' => $refundAmount
            ]
        ]);
        
    } catch (Exception $e) {
        $db->rollBack();
        throw $e;
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Refund failed: ' . $e->getMessage()
    ]);
}

/**
 * Restore inventory after full refund
 */
function restoreInventory($db, $saleId) {
    try {
        // Get sale items
        $itemsSql = "SELECT * FROM sale_items WHERE sale_id = :sale_id";
        $itemsStmt = $db->prepare($itemsSql);
        $itemsStmt->execute([':sale_id' => $saleId]);
        $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($items as $item) {
            // Restore product stock
            $updateSql = "UPDATE products SET stock = stock + :quantity WHERE id = :product_id";
            $updateStmt = $db->prepare($updateSql);
            $updateStmt->execute([
                ':quantity' => $item['quantity'],
                ':product_id' => $item['product_id']
            ]);
            
            // Log inventory movement
            $logSql = "INSERT INTO inventory_logs 
                      (product_id, user_id, transaction_type, reference_id,
                       quantity_change, previous_stock, new_stock, notes)
                      SELECT 
                        :product_id,
                        1,
                        'return',
                        :sale_id,
                        :quantity,
                        stock - :quantity,
                        stock,
                        'Stock restored due to refund'
                      FROM products WHERE id = :product_id";
            
            $logStmt = $db->prepare($logSql);
            $logStmt->execute([
                ':product_id' => $item['product_id'],
                ':sale_id' => $saleId,
                ':quantity' => $item['quantity']
            ]);
        }
        
    } catch (Exception $e) {
        throw new Exception('Failed to restore inventory: ' . $e->getMessage());
    }
}
?>