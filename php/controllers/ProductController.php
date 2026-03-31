<?php
/**
 * ProductController - Fixed to match YOUR database schema
 */
class ProductController {
    private $conn;
    private $table_name = "products";

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Get all products
     */
    public function getAllProducts() {
        try {
            $query = "SELECT 
                        p.id, 
                        p.name, 
                        p.barcode, 
                        p.price, 
                        p.cost as cost_price,
                        p.stock, 
                        p.min_stock, 
                        p.supplier, 
                        p.description, 
                        p.image_url,
                        c.name as category,
                        p.created_at,
                        p.updated_at
                      FROM " . $this->table_name . " p
                      LEFT JOIN categories c ON p.category_id = c.id
                      ORDER BY p.created_at DESC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return $products;
            
        } catch (PDOException $e) {
            throw new Exception("Error fetching products: " . $e->getMessage());
        }
    }

    /**
     * Get a single product by ID
     */
    public function getProductById($id) {
        try {
            $query = "SELECT 
                        p.id, 
                        p.name, 
                        p.barcode, 
                        p.price, 
                        p.cost as cost_price,
                        p.stock, 
                        p.min_stock, 
                        p.supplier, 
                        p.description, 
                        p.image_url,
                        c.name as category
                      FROM " . $this->table_name . " p
                      LEFT JOIN categories c ON p.category_id = c.id
                      WHERE p.id = ?";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$id]);
            
            $product = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return $product;
            
        } catch (PDOException $e) {
            throw new Exception("Error fetching product: " . $e->getMessage());
        }
    }

    /**
     * Add a new product
     */
    public function addProduct($data) {
        try {
            // Start transaction
            $this->conn->beginTransaction();
            
            // Get category ID from category name
            $category_id = $this->getCategoryId($data['category'] ?? 'Grocery');
            
            $query = "INSERT INTO " . $this->table_name . " 
                      (name, barcode, category_id, price, cost, stock, min_stock, supplier, description) 
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $this->conn->prepare($query);
            
            $success = $stmt->execute([
                $this->sanitizeInput($data['productName'] ?? ''),
                $this->sanitizeInput($data['barcode'] ?? ''),
                $category_id,
                floatval($data['salePrice'] ?? 0),
                floatval($data['costPrice'] ?? 0),
                intval($data['stock'] ?? 0),
                intval($data['minStock'] ?? 10),
                $this->sanitizeInput($data['supplier'] ?? ''),
                $this->sanitizeInput($data['description'] ?? '')
            ]);
            
            if ($success) {
                $productId = $this->conn->lastInsertId();
                $this->conn->commit();
                
                return [
                    "success" => true,
                    "productId" => $productId
                ];
            } else {
                $this->conn->rollBack();
                return ["success" => false];
            }
            
        } catch (PDOException $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw new Exception("Error adding product: " . $e->getMessage());
        }
    }

    /**
     * Update an existing product
     */
    public function updateProduct($data) {
        try {
            // Start transaction
            $this->conn->beginTransaction();
            
            // Get category ID from category name
            $category_id = $this->getCategoryId($data['category'] ?? 'Grocery');
            
            $query = "UPDATE " . $this->table_name . " 
                      SET name = ?, barcode = ?, category_id = ?, 
                          price = ?, cost = ?, stock = ?, 
                          min_stock = ?, supplier = ?, description = ?, 
                          updated_at = NOW()
                      WHERE id = ?";
            
            $stmt = $this->conn->prepare($query);
            
            $success = $stmt->execute([
                $this->sanitizeInput($data['productName'] ?? ''),
                $this->sanitizeInput($data['barcode'] ?? ''),
                $category_id,
                floatval($data['salePrice'] ?? 0),
                floatval($data['costPrice'] ?? 0),
                intval($data['stock'] ?? 0),
                intval($data['minStock'] ?? 10),
                $this->sanitizeInput($data['supplier'] ?? ''),
                $this->sanitizeInput($data['description'] ?? ''),
                intval($data['id'])
            ]);
            
            if ($success) {
                $this->conn->commit();
                return true;
            } else {
                $this->conn->rollBack();
                return false;
            }
            
        } catch (PDOException $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw new Exception("Error updating product: " . $e->getMessage());
        }
    }

    /**
     * Delete a product
     */
    public function deleteProduct($id) {
        try {
            $query = "DELETE FROM " . $this->table_name . " WHERE id = ?";
            $stmt = $this->conn->prepare($query);
            $success = $stmt->execute([$id]);
            
            return $success;
            
        } catch (PDOException $e) {
            throw new Exception("Error deleting product: " . $e->getMessage());
        }
    }

    /**
     * Get category ID from category name
     */
    private function getCategoryId($categoryName) {
        try {
            // First, try to get existing category
            $query = "SELECT id FROM categories WHERE name = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$categoryName]);
            
            $category = $stmt->fetch();
            
            if ($category) {
                return $category['id'];
            }
            
            // If category doesn't exist, create it
            $query = "INSERT INTO categories (name) VALUES (?)";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$categoryName]);
            
            return $this->conn->lastInsertId();
            
        } catch (PDOException $e) {
            // Return default category ID (Grocery = 1)
            return 1;
        }
    }

    /**
     * Sanitize input
     */
    private function sanitizeInput($data) {
        return htmlspecialchars(strip_tags(trim($data)));
    }
}
?>