<?php
// php/controllers/SaleController.php
require_once __DIR__ . '/../config/database.php';

class SaleController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Get sales with filters and pagination
     */
    public function getSales($params = []) {
        try {
            $page = isset($params['page']) ? (int)$params['page'] : 1;
            $limit = isset($params['limit']) ? (int)$params['limit'] : 10;
            $offset = ($page - 1) * $limit;
            
            // Build WHERE conditions
            $where = [];
            $queryParams = [];
            
            if (!empty($params['search'])) {
                $where[] = "(s.invoice_no LIKE ? OR c.full_name LIKE ? OR p.name LIKE ?)";
                $searchTerm = "%{$params['search']}%";
                $queryParams[] = $searchTerm;
                $queryParams[] = $searchTerm;
                $queryParams[] = $searchTerm;
            }
            
            if (!empty($params['status'])) {
                $where[] = "s.sale_status = ?";
                $queryParams[] = $params['status'];
            }
            
            if (!empty($params['payment_status'])) {
                $where[] = "s.payment_status = ?";
                $queryParams[] = $params['payment_status'];
            }
            
            if (!empty($params['start_date'])) {
                $where[] = "DATE(s.sale_date) >= ?";
                $queryParams[] = $params['start_date'];
            }
            
            if (!empty($params['end_date'])) {
                $where[] = "DATE(s.sale_date) <= ?";
                $queryParams[] = $params['end_date'];
            }
            
            $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
            
            // Count total records
            $countSql = "SELECT COUNT(*) as total 
                         FROM sales s
                         LEFT JOIN customers c ON s.customer_id = c.id
                         $whereClause";
            
            $countStmt = $this->db->executeQuery($countSql, $queryParams);
            $total = $countStmt->fetch()['total'];
            
            // Get sales data
            $salesSql = "SELECT s.*, 
                         c.full_name as customer_name,
                         u.full_name as user_name,
                         (SELECT COUNT(*) FROM sale_items si WHERE si.sale_id = s.id) as items_count
                         FROM sales s
                         LEFT JOIN customers c ON s.customer_id = c.id
                         LEFT JOIN users u ON s.user_id = u.id
                         $whereClause
                         ORDER BY s.sale_date DESC
                         LIMIT ? OFFSET ?";
            
            $queryParams[] = $limit;
            $queryParams[] = $offset;
            
            $salesStmt = $this->db->executeQuery($salesSql, $queryParams);
            $sales = $salesStmt->fetchAll();
            
            // Get sales statistics
            $stats = $this->getSalesStats($params);
            
            return [
                'success' => true,
                'data' => [
                    'sales' => $sales,
                    'pagination' => [
                        'total' => $total,
                        'page' => $page,
                        'limit' => $limit,
                        'pages' => ceil($total / $limit)
                    ],
                    'stats' => $stats
                ]
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to fetch sales data: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Get sale by ID with items
     */
    public function getSaleById($id) {
        try {
            // Get sale info
            $saleSql = "SELECT s.*, 
                       c.full_name as customer_name,
                       u.full_name as user_name
                       FROM sales s
                       LEFT JOIN customers c ON s.customer_id = c.id
                       LEFT JOIN users u ON s.user_id = u.id
                       WHERE s.id = ?";
            
            $saleStmt = $this->db->executeQuery($saleSql, [$id]);
            $sale = $saleStmt->fetch();
            
            if (!$sale) {
                return [
                    'success' => false,
                    'message' => 'Sale not found'
                ];
            }
            
            // Get sale items
            $itemsSql = "SELECT si.*, p.name as product_name, p.barcode
                        FROM sale_items si
                        LEFT JOIN products p ON si.product_id = p.id
                        WHERE si.sale_id = ?";
            
            $itemsStmt = $this->db->executeQuery($itemsSql, [$id]);
            $items = $itemsStmt->fetchAll();
            
            $sale['items'] = $items;
            
            return [
                'success' => true,
                'data' => $sale
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to fetch sale: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Get sales statistics
     */
    private function getSalesStats($params = []) {
        try {
            $where = [];
            $queryParams = [];
            
            if (!empty($params['start_date'])) {
                $where[] = "DATE(sale_date) >= ?";
                $queryParams[] = $params['start_date'];
            }
            
            if (!empty($params['end_date'])) {
                $where[] = "DATE(sale_date) <= ?";
                $queryParams[] = $params['end_date'];
            }
            
            $where[] = "sale_status = 'completed'";
            
            $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
            
            // Total sales
            $totalSalesSql = "SELECT COUNT(*) as total_sales, 
                             SUM(total_amount) as total_revenue,
                             AVG(total_amount) as avg_sale
                             FROM sales $whereClause";
            
            $stmt = $this->db->executeQuery($totalSalesSql, $queryParams);
            $stats = $stmt->fetch();
            
            // Today's sales
            $todaySql = "SELECT COUNT(*) as today_sales FROM sales 
                        WHERE DATE(sale_date) = CURDATE() AND sale_status = 'completed'";
            $todayStmt = $this->db->executeQuery($todaySql);
            $today = $todayStmt->fetch();
            
            $stats['today_sales'] = $today['today_sales'] ?? 0;
            
            return $stats;
            
        } catch (Exception $e) {
            return [
                'total_sales' => 0,
                'total_revenue' => 0,
                'avg_sale' => 0,
                'today_sales' => 0
            ];
        }
    }
    
    /**
     * Process refund
     */
    public function processRefund($data) {
        try {
            $this->db->beginTransaction();
            
            // Get sale details
            $sale = $this->getSaleById($data['sale_id']);
            if (!$sale['success']) {
                throw new Exception('Sale not found');
            }
            
            $saleData = $sale['data'];
            
            // Check if sale can be refunded
            if ($saleData['sale_status'] !== 'completed') {
                throw new Exception('Only completed sales can be refunded');
            }
            
            $refundAmount = (float)$data['refund_amount'];
            if ($refundAmount <= 0 || $refundAmount > $saleData['total_amount']) {
                throw new Exception('Invalid refund amount');
            }
            
            // Update sale status
            $updateSaleSql = "UPDATE sales SET 
                             sale_status = 'refunded',
                             payment_status = 'refunded',
                             notes = CONCAT(IFNULL(notes, ''), ?)
                             WHERE id = ?";
            
            $refundNote = "\nRefunded: " . date('Y-m-d H:i:s') . 
                         " - Amount: " . $refundAmount . 
                         " - Reason: " . $data['reason'];
            
            $this->db->executeQuery($updateSaleSql, [$refundNote, $data['sale_id']]);
            
            // Restore inventory if full refund
            if ($refundAmount >= $saleData['total_amount']) {
                $this->restoreInventory($data['sale_id']);
            }
            
            // Create refund transaction record
            $refundSql = "INSERT INTO sales (
                invoice_no, customer_id, user_id, subtotal, 
                total_amount, amount_paid, balance_due,
                payment_method, payment_status, sale_status, notes
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $refundInvoiceNo = 'REF-' . $saleData['invoice_no'];
            $refundValues = [
                $refundInvoiceNo,
                $saleData['customer_id'],
                $_SESSION['user_id'] ?? 1,
                -$refundAmount,
                -$refundAmount,
                -$refundAmount,
                0,
                $data['payment_method'],
                'paid',
                'refunded',
                'Refund for ' . $saleData['invoice_no'] . '. Reason: ' . $data['reason']
            ];
            
            $this->db->executeQuery($refundSql, $refundValues);
            
            $this->db->commit();
            
            return [
                'success' => true,
                'message' => 'Refund processed successfully'
            ];
            
        } catch (Exception $e) {
            $this->db->rollBack();
            return [
                'success' => false,
                'message' => 'Refund failed: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Restore inventory after refund
     */
    private function restoreInventory($saleId) {
        try {
            // Get sale items
            $itemsSql = "SELECT * FROM sale_items WHERE sale_id = ?";
            $itemsStmt = $this->db->executeQuery($itemsSql, [$saleId]);
            $items = $itemsStmt->fetchAll();
            
            foreach ($items as $item) {
                // Restore stock
                $updateStockSql = "UPDATE products SET stock = stock + ? WHERE id = ?";
                $this->db->executeQuery($updateStockSql, [$item['quantity'], $item['product_id']]);
                
                // Log inventory movement
                $logSql = "INSERT INTO inventory_logs 
                          (product_id, user_id, transaction_type, reference_id, 
                           quantity_change, previous_stock, new_stock, notes)
                          SELECT 
                            ?,
                            ?,
                            'return',
                            ?,
                            ?,
                            stock - ?,
                            stock,
                            'Stock restored due to refund'
                          FROM products WHERE id = ?";
                
                $this->db->executeQuery($logSql, [
                    $item['product_id'],
                    $_SESSION['user_id'] ?? 1,
                    $saleId,
                    $item['quantity'],
                    $item['quantity'],
                    $item['product_id']
                ]);
            }
            
            return true;
            
        } catch (Exception $e) {
            throw new Exception('Failed to restore inventory: ' . $e->getMessage());
        }
    }
    
    /**
     * Export sales to CSV
     */
    public function exportSales($params = []) {
        try {
            $where = [];
            $queryParams = [];
            
            if (!empty($params['start_date'])) {
                $where[] = "DATE(s.sale_date) >= ?";
                $queryParams[] = $params['start_date'];
            }
            
            if (!empty($params['end_date'])) {
                $where[] = "DATE(s.sale_date) <= ?";
                $queryParams[] = $params['end_date'];
            }
            
            if (!empty($params['status'])) {
                $where[] = "s.sale_status = ?";
                $queryParams[] = $params['status'];
            }
            
            $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
            
            $sql = "SELECT 
                    s.invoice_no,
                    s.sale_date,
                    c.full_name as customer,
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
                    u.full_name as cashier
                    FROM sales s
                    LEFT JOIN customers c ON s.customer_id = c.id
                    LEFT JOIN users u ON s.user_id = u.id
                    $whereClause
                    ORDER BY s.sale_date DESC";
            
            $stmt = $this->db->executeQuery($sql, $queryParams);
            $sales = $stmt->fetchAll();
            
            // Generate CSV
            $output = fopen('php://output', 'w');
            
            // Add headers
            fputcsv($output, [
                'Invoice No', 'Date', 'Customer', 'Items', 'Subtotal', 
                'Discount', 'Tax', 'Shipping', 'Total', 'Paid', 'Balance',
                'Payment Method', 'Payment Status', 'Sale Status', 'Cashier'
            ]);
            
            // Add data rows
            foreach ($sales as $sale) {
                fputcsv($output, [
                    $sale['invoice_no'],
                    $sale['sale_date'],
                    $sale['customer'] ?? 'Walk-in',
                    $sale['items_count'],
                    $sale['subtotal'],
                    $sale['discount_amount'],
                    $sale['tax_amount'],
                    $sale['shipping_charge'],
                    $sale['total_amount'],
                    $sale['amount_paid'],
                    $sale['balance_due'],
                    $sale['payment_method'],
                    $sale['payment_status'],
                    $sale['sale_status'],
                    $sale['cashier']
                ]);
            }
            
            fclose($output);
            
            return true;
            
        } catch (Exception $e) {
            return false;
        }
    }
}
?>