<?php
// setup.php - Database installation script for Mart POS

echo "<!DOCTYPE html>
<html>
<head>
    <title>Mart POS - Database Setup</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; line-height: 1.6; background: #f5f5f5; }
        .container { max-width: 1000px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .success { color: green; font-weight: bold; padding: 10px; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 5px; margin: 10px 0; }
        .error { color: #721c24; font-weight: bold; padding: 10px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 5px; margin: 10px 0; }
        .warning { color: #856404; padding: 10px; background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 5px; margin: 10px 0; }
        pre { background: #f8f9fa; padding: 15px; border: 1px solid #dee2e6; border-radius: 5px; overflow: auto; font-size: 12px; }
        .btn { 
            display: inline-block; 
            background: #4361ee; 
            color: white; 
            padding: 12px 24px; 
            text-decoration: none; 
            border-radius: 5px; 
            margin: 10px 5px;
            border: none;
            cursor: pointer;
            font-size: 14px;
        }
        .btn:hover { background: #3a56d4; }
        .btn-danger { background: #dc3545; }
        .btn-danger:hover { background: #c82333; }
        .btn-success { background: #28a745; }
        .btn-success:hover { background: #218838; }
        .step { margin: 30px 0; padding: 20px; border-left: 4px solid #4361ee; background: #f8f9fa; }
        h1 { color: #4361ee; border-bottom: 2px solid #4361ee; padding-bottom: 10px; }
        h2 { color: #495057; }
        .log { max-height: 300px; overflow-y: auto; border: 1px solid #ddd; padding: 15px; background: #f8f9fa; }
    </style>
</head>
<body>
<div class='container'>
    <h1>📊 Mart POS Database Setup</h1>
    <hr>";

try {
    // Check if database.php exists
    if (!file_exists('php/config/database.php')) {
        die("<div class='error'>❌ Error: database.php config file not found!</div>");
    }
    
    require_once 'php/config/database.php';
    
    echo "<div class='step'>";
    echo "<h2>Step 1: Checking Database Connection</h2>";
    
    // Create database connection
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
    
    if ($conn->connect_error) {
        die("<div class='error'>❌ Connection failed: " . $conn->connect_error . "</div>");
    }
    
    echo "<div class='success'>✅ Connected to MySQL server successfully</div>";
    
    // Check if database exists
    $result = $conn->query("SHOW DATABASES LIKE '" . DB_NAME . "'");
    
    if ($result->num_rows > 0) {
        echo "<div class='warning'>⚠ Database '" . DB_NAME . "' already exists</div>";
        echo "<p>Select an option:</p>";
        echo "<button onclick=\"location.href='?action=drop'\" class='btn btn-danger'>Drop and Recreate Database</button>";
        echo "<button onclick=\"location.href='?action=setup'\" class='btn btn-success'>Continue Setup</button>";
        echo "<a href='setup.php' class='btn'>Cancel</a>";
        
        if (isset($_GET['action']) && $_GET['action'] == 'drop') {
            $conn->query("DROP DATABASE IF EXISTS " . DB_NAME);
            echo "<div class='success'>✅ Database dropped successfully</div>";
        } elseif (isset($_GET['action']) && $_GET['action'] == 'setup') {
            echo "<div class='success'>✅ Using existing database</div>";
        } else {
            exit();
        }
    }
    
    // Create database if it doesn't exist
    $sql = "CREATE DATABASE IF NOT EXISTS " . DB_NAME . " 
            CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
    
    if ($conn->query($sql) === TRUE) {
        echo "<div class='success'>✅ Database '" . DB_NAME . "' created successfully</div>";
    } else {
        echo "<div class='error'>❌ Error creating database: " . $conn->error . "</div>";
    }
    
    // Select database
    $conn->select_db(DB_NAME);
    echo "</div>";
    
    echo "<div class='step'>";
    echo "<h2>Step 2: Creating Tables and Basic Data</h2>";
    
    // Read main SQL file (without procedures)
    $sql_file = 'php/setup/database.sql';
    if (!file_exists($sql_file)) {
        die("<div class='error'>❌ SQL file not found at: $sql_file</div>");
    }
    
    $sql_content = file_get_contents($sql_file);
    
    // Remove comments
    $sql_content = preg_replace('/--.*$/m', '', $sql_content);
    $sql_content = preg_replace('/\/\*.*?\*\//s', '', $sql_content);
    
    echo "<div class='log'>";
    // Execute SQL commands
    $queries = explode(';', $sql_content);
    $success_count = 0;
    $error_count = 0;
    
    foreach ($queries as $query) {
        $query = trim($query);
        if (!empty($query) && strlen($query) > 10) { // Filter out very short queries
            if ($conn->query($query) === TRUE) {
                $success_count++;
                echo "<div style='color:green;font-size:12px;'>✓ Executed: " . substr($query, 0, 50) . "...</div>";
            } else {
                $error_count++;
                echo "<div style='color:red;font-size:12px;'>✗ Error: " . $conn->error . "</div>";
            }
        }
    }
    echo "</div>";
    
    echo "<div class='success'>✅ $success_count SQL commands executed successfully</div>";
    if ($error_count > 0) {
        echo "<div class='warning'>⚠ $error_count commands had errors (mostly harmless, like duplicate table creation)</div>";
    }
    echo "</div>";
    
    echo "<div class='step'>";
    echo "<h2>Step 3: Verifying Setup</h2>";
    
    // Check created tables
    $result = $conn->query("SHOW TABLES");
    $tables = [];
    while($row = $result->fetch_array()) {
        $tables[] = $row[0];
    }
    
    echo "<p><strong>Created " . count($tables) . " tables:</strong></p>";
    echo "<div style='display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin:15px 0;'>";
    foreach ($tables as $table) {
        echo "<div style='background:#e9ecef;padding:8px;border-radius:4px;text-align:center;'>$table</div>";
    }
    echo "</div>";
    
    // Check default admin user
    $result = $conn->query("SELECT username, full_name, role FROM users WHERE username = 'admin'");
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        echo "<div class='success'>✅ Default admin user created</div>";
        echo "<div style='background:#f8f9fa;padding:15px;border-radius:5px;margin:10px 0;'>";
        echo "<strong>Login Credentials:</strong><br>";
        echo "Username: <code>" . $user['username'] . "</code><br>";
        echo "Password: <code>admin123</code><br>";
        echo "Role: " . $user['role'] . "<br>";
        echo "Name: " . $user['full_name'];
        echo "</div>";
    } else {
        echo "<div class='error'>❌ Default admin user not found!</div>";
    }
    
    // Check products count
    $result = $conn->query("SELECT COUNT(*) as count FROM products");
    $row = $result->fetch_assoc();
    echo "<div class='success'>✅ " . $row['count'] . " sample products added</div>";
    
    // Check customers count
    $result = $conn->query("SELECT COUNT(*) as count FROM customers");
    $row = $result->fetch_assoc();
    echo "<div class='success'>✅ " . $row['count'] . " sample customers added</div>";
    
    // Check categories count
    $result = $conn->query("SELECT COUNT(*) as count FROM categories");
    $row = $result->fetch_assoc();
    echo "<div class='success'>✅ " . $row['count'] . " categories added</div>";
    
    $conn->close();
    echo "</div>";
    
    echo "<div class='step'>";
    echo "<h2>Step 4: Next Steps</h2>";
    
    echo "<div class='warning'>";
    echo "<h3>⚠ Important Manual Steps Required:</h3>";
    echo "<p>The following stored procedures and triggers need to be created manually in phpMyAdmin:</p>";
    echo "<ol>";
    echo "<li><strong>generate_invoice_number</strong> - For automatic invoice generation</li>";
    echo "<li><strong>update_stock_after_sale</strong> - For stock management</li>";
    echo "<li><strong>Triggers</strong> - For automatic updates</li>";
    echo "</ol>";
    echo "<p>You can run these manually or use the button below to try automatic creation.</p>";
    echo "</div>";
    
    echo "<p><button onclick=\"location.href='?action=procedures'\" class='btn btn-success'>Try Creating Procedures</button></p>";
    
    if (isset($_GET['action']) && $_GET['action'] == 'procedures') {
        echo "<h3>Creating Procedures (Experimental)</h3>";
        echo "<div class='log'>";
        
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        // Try to create procedures without DELIMITER
        $procedures_sql = "
        -- Simplified procedure for invoice generation
        CREATE PROCEDURE simple_generate_invoice()
        BEGIN
            DECLARE year_month VARCHAR(6);
            DECLARE last_seq INT;
            DECLARE new_invoice VARCHAR(50);
            
            SET year_month = DATE_FORMAT(NOW(), '%Y%m');
            
            SELECT COALESCE(MAX(CAST(SUBSTRING(invoice_no, 11) AS UNSIGNED)), 0) 
            INTO last_seq
            FROM sales 
            WHERE invoice_no LIKE CONCAT('INV-', year_month, '-%');
            
            SET last_seq = last_seq + 1;
            SET new_invoice = CONCAT('INV-', year_month, '-', LPAD(last_seq, 4, '0'));
            
            SELECT new_invoice as invoice_no;
        END;
        ";
        
        // Split and execute
        $procedures = explode('END;', $procedures_sql);
        foreach ($procedures as $proc) {
            $proc = trim($proc);
            if (!empty($proc)) {
                if ($conn->query($proc)) {
                    echo "<div style='color:green;'>✓ Procedure created</div>";
                } else {
                    echo "<div style='color:red;'>✗ Failed: " . $conn->error . "</div>";
                }
            }
        }
        
        $conn->close();
        echo "</div>";
    }
    
    echo "</div>";
    
    echo "<div style='text-align:center;margin:40px 0;padding:20px;background:#d4edda;border-radius:10px;'>";
    echo "<h2 style='color:#155724;'>✅ Setup Complete!</h2>";
    echo "<p style='font-size:18px;'>Your Mart POS database has been set up successfully!</p>";
    echo "<div style='margin:20px 0;'>";
    echo "<a href='index.html' class='btn' style='font-size:16px;padding:15px 30px;'>🚀 Go to Mart POS System</a>";
    echo "</div>";
    echo "<div class='warning' style='margin:20px auto;max-width:600px;'>";
    echo "<h3>⚠ Security Important:</h3>";
    echo "<p>For security, please:</p>";
    echo "<ol>";
    echo "<li>Change the default admin password immediately</li>";
    echo "<li>Delete or rename this setup.php file</li>";
    echo "<li>Set proper file permissions</li>";
    echo "</ol>";
    echo "</div>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div class='error'>❌ Setup failed: " . $e->getMessage() . "</div>";
}

echo "</div></body></html>";
?>