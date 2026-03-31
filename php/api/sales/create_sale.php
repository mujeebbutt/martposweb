<?php
/* php/api/sales/create_sale.php */
header('Content-Type: application/json');

// Using ob_start to catch any accidental whitespace or PHP warnings 
// that might break the JSON output
ob_start(); 

// 1. Correct Path Logic
$db_path = __DIR__ . '/../../config/database.php';

if (!file_exists($db_path)) {
    ob_clean();
    echo json_encode([
        'success' => false, 
        'message' => 'Config error: Database file not found at ' . $db_path
    ]);
    exit;
}

require_once $db_path;

// 2. Get Input Data
$data = json_decode(file_get_contents('php://input'), true);

if (!$data || empty($data['items'])) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Cart is empty or invalid data received']);
    exit;
}

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    // Set error mode to exception so the catch block actually triggers
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $pdo->beginTransaction();

    // Generate unique invoice number
    $invoice_no = 'INV-' . strtoupper(substr(uniqid(), 7));
    $user_id = 1; // Default admin user

    // 3. Clean numeric values (remove $ and commas)
    // We use ?? 0 to prevent errors if the key is missing
    $subtotal = floatval(str_replace(['$', ','], '', $data['subtotal'] ?? 0));
    $tax = floatval(str_replace(['$', ','], '', $data['tax'] ?? 0));
    $total = floatval(str_replace(['$', ','], '', $data['total'] ?? 0));
    $payment_method = $data['payment_method'] ?? 'cash';

    // 4. Insert into 'sales' table
    $sqlSale = "INSERT INTO sales (invoice_no, user_id, items_count, subtotal, tax_amount, total_amount, amount_paid, payment_method) 
                VALUES (:inv, :uid, :count, :sub, :tax, :total, :paid, :method)";
    
    $stmtSale = $pdo->prepare($sqlSale);
    $stmtSale->execute([
        ':inv'    => $invoice_no,
        ':uid'    => $user_id,
        ':count'  => count($data['items']),
        ':sub'    => $subtotal,
        ':tax'    => $tax,
        ':total'  => $total,
        ':paid'   => $total,
        ':method' => $payment_method
    ]);
    
    $sale_id = $pdo->lastInsertId();

    // 5. Insert items and update stock
    $stmtItem = $pdo->prepare("INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, total_price) 
                               VALUES (:sid, :pid, :qty, :price, :total)");
    
    $stmtStock = $pdo->prepare("UPDATE products SET stock = stock - :qty WHERE id = :pid");

    foreach ($data['items'] as $item) {
        $product_id = $item['id'];
        $price = floatval($item['price']);
        $qty = intval($item['quantity']);
        $lineTotal = $price * $qty;

        // Record the individual item sold
        $stmtItem->execute([
            ':sid'   => $sale_id,
            ':pid'   => $product_id,
            ':qty'   => $qty,
            ':price' => $price,
            ':total' => $lineTotal
        ]);

        // Deduct from inventory
        $stmtStock->execute([
            ':qty' => $qty, 
            ':pid' => $product_id
        ]);
    }

    // If everything succeeded, commit the transaction
    $pdo->commit();
    
    // Clear buffer and send success
    ob_clean();
    echo json_encode([
        'success' => true, 
        'invoice' => $invoice_no,
        'message' => 'Sale completed successfully'
    ]);

} catch (Exception $e) {
    // If anything fails, undo all database changes
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    ob_clean();
    echo json_encode([
        'success' => false, 
        'message' => 'Database Error: ' . $e->getMessage()
    ]);
}
exit;