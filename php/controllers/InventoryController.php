<?php
// php/controllers/InventoryController.php
require_once __DIR__ . '/../config/database.php';

class InventoryController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Get inventory statistics
     */
    public function getInventoryStats() {
        try {
            $query = "
                SELECT 
                    COUNT(*) as total_items,
                    SUM(CASE WHEN stock <= min_stock THEN 1 ELSE 0 END) as low_stock_count,
                    SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END) as out_of_stock_count,
                    SUM(stock * cost) as total_value,
                    SUM(stock) as total_quantity
                FROM products 
                WHERE is_active = 1
            ";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $stats = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Set defaults if null
            $stats['total_items'] = $stats['total_items'] ?? 0;
            $stats['low_stock_count'] = $stats['low_stock_count'] ?? 0;
            $stats['out_of_stock_count'] = $stats['out_of_stock_count'] ?? 0;
            $stats['total_value'] = $stats['total_value'] ?? 0;
            $stats['total_quantity'] = $stats['total_quantity'] ?? 0;
            
            return [
                'success' => true,
                'data' => $stats
            ];
            
        } catch (PDOException $e) {
            error_log("Inventory stats error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to fetch inventory statistics'
            ];
        }
    }
    
    /**
     * Get all inventory items with details
     */
    public function getInventory($filters = []) {
        try {
            $whereConditions = ["p.is_active = 1"];
            $params = [];
            
            // Apply filters
            if (!empty($filters['category_id'])) {
                $whereConditions[] = "p.category_id = :category_id";
                $params[':category_id'] = $filters['category_id'];
            }
            
            if (!empty($filters['low_stock'])) {
                $whereConditions[] = "p.stock <= p.min_stock";
            }
            
            if (!empty($filters['out_of_stock'])) {
                $whereConditions[] = "p.stock = 0";
            }
            
            if (!empty($filters['search'])) {
                $whereConditions[] = "(p.name LIKE :search OR p.barcode LIKE :search OR p.sku LIKE :search)";
                $params[':search'] = "%{$filters['search']}%";
            }
            
            $whereClause = count($whereConditions) > 0 ? "WHERE " . implode(" AND ", $whereConditions) : "";
            
            $query = "
                SELECT 
                    p.id,
                    p.barcode,
                    p.sku,
                    p.name,
                    p.description,
                    p.category_id,
                    c.name as category_name,
                    p.brand,
                    p.unit,
                    p.price,
                    p.cost,
                    p.stock,
                    p.min_stock,
                    p.max_stock,
                    p.reorder_level,
                    p.tax_rate,
                    p.discount_rate,
                    p.supplier,
                    p.expiry_date,
                    (p.stock * p.cost) as stock_value,
                    CASE 
                        WHEN p.stock = 0 THEN 'Out of Stock'
                        WHEN p.stock <= p.min_stock THEN 'Low Stock'
                        WHEN p.stock <= p.reorder_level THEN 'Reorder'
                        ELSE 'In Stock'
                    END as stock_status
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.id
                {$whereClause}
                ORDER BY p.name ASC
            ";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute($params);
            $inventory = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'success' => true,
                'data' => $inventory,
                'total' => count($inventory)
            ];
            
        } catch (PDOException $e) {
            error_log("Get inventory error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to fetch inventory'
            ];
        }
    }
    
    /**
     * Get low stock alerts
     */
    public function getLowStockAlerts($threshold = null) {
        try {
            $thresholdCondition = $threshold ? "p.stock <= :threshold" : "p.stock <= p.min_stock";
            $params = [];
            
            if ($threshold) {
                $params[':threshold'] = $threshold;
            }
            
            $query = "
                SELECT 
                    p.id,
                    p.barcode,
                    p.sku,
                    p.name,
                    p.stock,
                    p.min_stock,
                    p.reorder_level,
                    p.max_stock,
                    c.name as category_name,
                    p.supplier,
                    DATEDIFF(p.expiry_date, CURDATE()) as days_to_expiry
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.id
                WHERE p.is_active = 1 
                AND {$thresholdCondition}
                ORDER BY p.stock ASC, p.name ASC
            ";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute($params);
            $alerts = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'success' => true,
                'data' => $alerts,
                'count' => count($alerts)
            ];
            
        } catch (PDOException $e) {
            error_log("Low stock alerts error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to fetch low stock alerts'
            ];
        }
    }
    
    /**
     * Get stock movement history
     */
    public function getStockMovement($productId = null, $limit = 100) {
        try {
            $whereCondition = "";
            $params = [];
            
            if ($productId) {
                $whereCondition = "WHERE il.product_id = :product_id";
                $params[':product_id'] = $productId;
            }
            
            $query = "
                SELECT 
                    il.id,
                    il.product_id,
                    p.name as product_name,
                    p.barcode,
                    il.user_id,
                    u.username as user_name,
                    il.transaction_type,
                    il.reference_id,
                    il.quantity_change,
                    il.previous_stock,
                    il.new_stock,
                    il.unit_cost,
                    il.total_cost,
                    il.notes,
                    DATE_FORMAT(il.transaction_date, '%Y-%m-%d %H:%i:%s') as transaction_date,
                    DATE_FORMAT(il.created_at, '%Y-%m-%d %H:%i:%s') as created_at
                FROM inventory_logs il
                JOIN products p ON il.product_id = p.id
                LEFT JOIN users u ON il.user_id = u.id
                {$whereCondition}
                ORDER BY il.transaction_date DESC
                LIMIT :limit
            ";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            
            if ($productId) {
                $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
            }
            
            $stmt->execute();
            $movements = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'success' => true,
                'data' => $movements
            ];
            
        } catch (PDOException $e) {
            error_log("Stock movement error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to fetch stock movement history'
            ];
        }
    }
    
    /**
     * Update stock for a product
     */
    public function updateStock($data) {
        $this->db->beginTransaction();
        
        try {
            // Get current product stock
            $productQuery = "SELECT stock, name FROM products WHERE id = :product_id FOR UPDATE";
            $productStmt = $this->db->prepare($productQuery);
            $productStmt->execute([':product_id' => $data['product_id']]);
            $product = $productStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$product) {
                throw new Exception("Product not found");
            }
            
            $currentStock = (int)$product['stock'];
            $quantity = (int)$data['quantity'];
            
            // Calculate new stock based on adjustment type
            switch ($data['adjustment_type']) {
                case 'add':
                    $newStock = $currentStock + $quantity;
                    break;
                case 'remove':
                    $newStock = $currentStock - $quantity;
                    if ($newStock < 0) {
                        throw new Exception("Cannot remove more stock than available. Current: {$currentStock}");
                    }
                    break;
                case 'set':
                    $newStock = $quantity;
                    $quantity = $newStock - $currentStock;
                    break;
                default:
                    throw new Exception("Invalid adjustment type");
            }
            
            // Update product stock
            $updateQuery = "UPDATE products SET stock = :stock, updated_at = NOW() WHERE id = :product_id";
            $updateStmt = $this->db->prepare($updateQuery);
            $updateStmt->execute([
                ':stock' => $newStock,
                ':product_id' => $data['product_id']
            ]);
            
            // Log the transaction
            $logQuery = "
                INSERT INTO inventory_logs (
                    product_id, user_id, transaction_type, reference_id,
                    quantity_change, previous_stock, new_stock, unit_cost,
                    total_cost, notes
                ) VALUES (
                    :product_id, :user_id, :transaction_type, :reference_id,
                    :quantity_change, :previous_stock, :new_stock, :unit_cost,
                    :total_cost, :notes
                )
            ";
            
            // Get user ID from session or default
            session_start();
            $userId = $_SESSION['user_id'] ?? 1; // Default to admin if not logged in
            
            $logStmt = $this->db->prepare($logQuery);
            $logStmt->execute([
                ':product_id' => $data['product_id'],
                ':user_id' => $userId,
                ':transaction_type' => $data['transaction_type'] ?? 'adjustment',
                ':reference_id' => $data['reference_id'] ?? null,
                ':quantity_change' => $quantity,
                ':previous_stock' => $currentStock,
                ':new_stock' => $newStock,
                ':unit_cost' => $data['unit_cost'] ?? 0,
                ':total_cost' => ($data['unit_cost'] ?? 0) * abs($quantity),
                ':notes' => $data['notes'] ?? ($data['reason'] ?? 'Stock adjustment')
            ]);
            
            $this->db->commit();
            
            return [
                'success' => true,
                'message' => 'Stock updated successfully',
                'data' => [
                    'product_id' => $data['product_id'],
                    'previous_stock' => $currentStock,
                    'new_stock' => $newStock,
                    'change' => $quantity
                ]
            ];
            
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Update stock error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Bulk update stock levels
     */
    public function bulkUpdateStock($updates) {
        $this->db->beginTransaction();
        
        try {
            $results = [];
            
            foreach ($updates as $update) {
                $result = $this->updateStock($update);
                if (!$result['success']) {
                    throw new Exception("Failed to update product {$update['product_id']}: " . $result['message']);
                }
                $results[] = $result['data'];
            }
            
            $this->db->commit();
            
            return [
                'success' => true,
                'message' => 'Bulk update completed successfully',
                'data' => $results
            ];
            
        } catch (Exception $e) {
            $this->db->rollBack();
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
}
?>