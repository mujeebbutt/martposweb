-- Stored Procedures and Triggers (Run this separately in phpMyAdmin)

-- Procedure to generate invoice number
DELIMITER $$
CREATE PROCEDURE generate_invoice_number(OUT invoice_no VARCHAR(50))
BEGIN
    DECLARE year_month VARCHAR(6);
    DECLARE last_seq INT;
    
    SET year_month = DATE_FORMAT(NOW(), '%Y%m');
    
    SELECT COALESCE(MAX(CAST(SUBSTRING(invoice_no, 11) AS UNSIGNED)), 0) 
    INTO last_seq
    FROM sales 
    WHERE invoice_no LIKE CONCAT('INV-', year_month, '-%');
    
    SET last_seq = last_seq + 1;
    SET invoice_no = CONCAT('INV-', year_month, '-', LPAD(last_seq, 4, '0'));
END$$
DELIMITER ;

-- Procedure to update stock after sale
DELIMITER $$
CREATE PROCEDURE update_stock_after_sale(
    IN p_product_id INT,
    IN p_quantity INT,
    IN p_sale_id INT,
    IN p_user_id INT
)
BEGIN
    DECLARE v_old_stock INT;
    DECLARE v_new_stock INT;
    
    SELECT stock INTO v_old_stock 
    FROM products 
    WHERE id = p_product_id FOR UPDATE;
    
    SET v_new_stock = v_old_stock - p_quantity;
    
    UPDATE products 
    SET stock = v_new_stock, 
        updated_at = NOW()
    WHERE id = p_product_id;
    
    INSERT INTO inventory_logs (
        product_id, 
        user_id, 
        transaction_type, 
        reference_id, 
        quantity_change, 
        previous_stock, 
        new_stock,
        notes
    ) VALUES (
        p_product_id,
        p_user_id,
        'sale',
        p_sale_id,
        -p_quantity,
        v_old_stock,
        v_new_stock,
        CONCAT('Sale #', p_sale_id)
    );
END$$
DELIMITER ;

-- Trigger to update customer last purchase
DELIMITER $$
CREATE TRIGGER update_customer_last_purchase
AFTER INSERT ON sales
FOR EACH ROW
BEGIN
    IF NEW.customer_id IS NOT NULL AND NEW.sale_status = 'completed' THEN
        UPDATE customers 
        SET last_purchase_date = DATE(NEW.sale_date),
            total_spent = total_spent + NEW.total_amount,
            updated_at = NOW()
        WHERE id = NEW.customer_id;
    END IF;
END$$
DELIMITER ;

-- Trigger to update product stock on sale item insert
DELIMITER $$
CREATE TRIGGER update_product_stock_on_sale
AFTER INSERT ON sale_items
FOR EACH ROW
BEGIN
    UPDATE products 
    SET stock = stock - NEW.quantity,
        updated_at = NOW()
    WHERE id = NEW.product_id;
END$$
DELIMITER ;

-- Trigger to create inventory log on stock update
DELIMITER $$
CREATE TRIGGER inventory_log_on_stock_update
AFTER UPDATE ON products
FOR EACH ROW
BEGIN
    IF OLD.stock != NEW.stock THEN
        INSERT INTO inventory_logs (
            product_id,
            user_id,
            transaction_type,
            quantity_change,
            previous_stock,
            new_stock,
            notes
        ) VALUES (
            NEW.id,
            1, -- System user ID
            'adjustment',
            NEW.stock - OLD.stock,
            OLD.stock,
            NEW.stock,
            'Manual stock adjustment'
        );
    END IF;
END$$
DELIMITER ;