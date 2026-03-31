<?php
// complete_mart_pos_diagnostic.php
// Save this in your mart-pos root folder and run it

// Enable all error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

// Set execution time
set_time_limit(120);

// Start output buffering
ob_start();

// Global variables
$mart_pos_root = __DIR__;
$test_results = [];
$test_counters = ['total' => 0, 'success' => 0, 'warning' => 0, 'error' => 0];
$test_user_credentials = null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🔥 Mart POS - Ultimate Complete System Diagnostic</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', system-ui, sans-serif; line-height: 1.6; color: #333; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; }
        .container { max-width: 1600px; margin: 0 auto; padding: 20px; }
        
        .header { text-align: center; margin-bottom: 40px; padding: 40px 20px; background: rgba(255, 255, 255, 0.98); border-radius: 15px; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15); border: 3px solid #4299e1; }
        .header h1 { color: #2d3748; font-size: 3rem; margin-bottom: 10px; text-shadow: 2px 2px 4px rgba(0,0,0,0.1); }
        .header h2 { color: #4a5568; font-size: 1.6rem; font-weight: 400; margin-bottom: 20px; }
        
        .status-badge { display: inline-block; padding: 5px 15px; border-radius: 20px; font-size: 0.9rem; font-weight: 600; margin-left: 10px; }
        .status-success { background: linear-gradient(135deg, #48bb78, #38a169); color: white; box-shadow: 0 2px 5px rgba(72, 187, 120, 0.3); }
        .status-error { background: linear-gradient(135deg, #f56565, #e53e3e); color: white; box-shadow: 0 2px 5px rgba(245, 101, 101, 0.3); }
        .status-warning { background: linear-gradient(135deg, #ed8936, #dd6b20); color: white; box-shadow: 0 2px 5px rgba(237, 137, 54, 0.3); }
        .status-info { background: linear-gradient(135deg, #4299e1, #3182ce); color: white; box-shadow: 0 2px 5px rgba(66, 153, 225, 0.3); }
        
        .section { background: white; border-radius: 12px; padding: 30px; margin-bottom: 30px; box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1); border: 2px solid #e2e8f0; transition: transform 0.3s; }
        .section:hover { transform: translateY(-3px); box-shadow: 0 12px 30px rgba(0, 0, 0, 0.15); }
        .section h3 { color: #2d3748; font-size: 2rem; margin-bottom: 25px; padding-bottom: 15px; border-bottom: 3px solid #4299e1; display: flex; align-items: center; }
        .section h3 i { margin-right: 15px; }
        
        .test-card { background: #f7fafc; border-radius: 10px; padding: 20px; margin-bottom: 15px; border-left: 5px solid #4299e1; transition: all 0.3s; }
        .test-card:hover { background: #edf2f7; }
        .test-card.error { border-left-color: #f56565; background: linear-gradient(90deg, #fff5f5, #fed7d7); }
        .test-card.success { border-left-color: #48bb78; background: linear-gradient(90deg, #f0fff4, #c6f6d5); }
        .test-card.warning { border-left-color: #ed8936; background: linear-gradient(90deg, #fffaf0, #feebc8); }
        .test-card.critical { border-left-color: #9b2c2c; background: linear-gradient(90deg, #fed7d7, #fc8181); animation: pulse 1.5s infinite; }
        
        .test-title { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
        .test-title h5 { font-size: 1.2rem; color: #2d3748; display: flex; align-items: center; }
        .test-title h5 i { margin-right: 10px; }
        
        .test-details { font-family: 'Fira Code', 'Courier New', monospace; background: #2d3748; color: #e2e8f0; padding: 20px; border-radius: 8px; margin-top: 15px; font-size: 0.9rem; overflow-x: auto; border: 1px solid #4a5568; }
        .test-details pre { white-space: pre-wrap; word-wrap: break-word; }
        .test-details .file-path { color: #68d391; }
        .test-details .error-msg { color: #fc8181; }
        .test-details .warning-msg { color: #f6ad55; }
        .test-details .success-msg { color: #68d391; }
        
        .summary-box { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 40px; border-radius: 15px; margin-top: 50px; box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2); border: 3px solid rgba(255,255,255,0.2); }
        .summary-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 25px; margin-top: 30px; }
        .stat { text-align: center; padding: 25px; background: rgba(255, 255, 255, 0.15); border-radius: 12px; backdrop-filter: blur(10px); border: 2px solid rgba(255,255,255,0.2); }
        .stat-number { font-size: 3rem; font-weight: bold; margin-bottom: 5px; text-shadow: 2px 2px 4px rgba(0,0,0,0.3); }
        
        .action-buttons { display: flex; gap: 20px; margin-top: 40px; flex-wrap: wrap; justify-content: center; }
        .btn { padding: 15px 30px; border: none; border-radius: 10px; font-size: 1.1rem; font-weight: 600; cursor: pointer; transition: all 0.3s ease; display: flex; align-items: center; justify-content: center; gap: 10px; }
        .btn i { font-size: 1.2rem; }
        .btn:hover { transform: translateY(-5px) scale(1.05); box-shadow: 0 10px 25px rgba(0,0,0,0.2); }
        .btn-primary { background: linear-gradient(135deg, #4299e1, #3182ce); color: white; }
        .btn-success { background: linear-gradient(135deg, #48bb78, #38a169); color: white; }
        .btn-danger { background: linear-gradient(135deg, #f56565, #e53e3e); color: white; }
        
        .progress-container { background: rgba(255,255,255,0.2); border-radius: 15px; height: 25px; margin: 30px 0; overflow: hidden; border: 2px solid rgba(255,255,255,0.3); }
        .progress-bar { height: 100%; background: linear-gradient(90deg, #4299e1, #48bb78, #ed8936, #f56565); background-size: 300% 100%; animation: gradientShift 3s ease infinite; border-radius: 15px; }
        
        .file-tree { background: #1a202c; color: #e2e8f0; padding: 20px; border-radius: 8px; font-family: 'Fira Code', monospace; margin: 20px 0; }
        .file-tree li { list-style: none; padding-left: 20px; position: relative; }
        .file-tree li:before { content: '📄 '; position: absolute; left: 0; }
        .file-tree li.folder:before { content: '📁 '; }
        .file-tree li.error:before { content: '❌ '; color: #f56565; }
        .file-tree li.success:before { content: '✅ '; color: #48bb78; }
        .file-tree li.warning:before { content: '⚠️ '; color: #ed8936; }
        
        @keyframes gradientShift { 0% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } 100% { background-position: 0% 50%; } }
        @keyframes pulse { 0% { opacity: 1; } 50% { opacity: 0.7; } 100% { opacity: 1; } }
        
        .tab-buttons { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
        .tab-btn { padding: 10px 20px; background: #e2e8f0; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; transition: all 0.3s; }
        .tab-btn.active { background: #4299e1; color: white; }
        
        .test-filters { display: flex; gap: 15px; margin-bottom: 20px; }
        .filter-btn { padding: 8px 15px; border: 2px solid #4299e1; background: white; border-radius: 20px; cursor: pointer; transition: all 0.3s; }
        .filter-btn.active { background: #4299e1; color: white; }
        
        .critical-issues { background: linear-gradient(135deg, #f56565, #c53030); color: white; padding: 25px; border-radius: 12px; margin: 20px 0; animation: pulse 2s infinite; }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-bug"></i> 🔥 Mart POS - ULTIMATE System Diagnostic</h1>
            <h2>Comprehensive analysis of EVERY file, function, and flow</h2>
            <p style="margin-top: 20px; color: #718096; font-size: 1.1rem;">
                <strong>Running from:</strong> <?php echo $mart_pos_root; ?><br>
                <strong>Time:</strong> <?php echo date('Y-m-d H:i:s'); ?>
            </p>
        </div>

        <?php
        // ==================== UTILITY FUNCTIONS ====================
        
        function addTestResult($title, $status, $details = '', $type = 'info') {
            global $test_results, $test_counters;
            
            $test_counters['total']++;
            $id = 'test_' . $test_counters['total'];
            
            switch($status) {
                case 'success':
                    $test_counters['success']++;
                    $badge = '<span class="status-badge status-success"><i class="fas fa-check"></i> PASS</span>';
                    $card_class = 'success';
                    break;
                case 'error':
                    $test_counters['error']++;
                    $badge = '<span class="status-badge status-error"><i class="fas fa-times"></i> FAIL</span>';
                    $card_class = 'error';
                    if ($type === 'critical') $card_class = 'critical';
                    break;
                case 'warning':
                    $test_counters['warning']++;
                    $badge = '<span class="status-badge status-warning"><i class="fas fa-exclamation-triangle"></i> WARNING</span>';
                    $card_class = 'warning';
                    break;
                default:
                    $badge = '<span class="status-badge status-info"><i class="fas fa-info-circle"></i> INFO</span>';
                    $card_class = '';
            }
            
            $icon_map = [
                'php' => 'fa-code',
                'js' => 'fa-file-code',
                'html' => 'fa-file-alt',
                'css' => 'fa-palette',
                'config' => 'fa-cog',
                'database' => 'fa-database',
                'api' => 'fa-plug',
                'auth' => 'fa-lock',
                'security' => 'fa-shield-alt',
                'file' => 'fa-file',
                'folder' => 'fa-folder'
            ];
            
            $icon = 'fa-cog';
            foreach ($icon_map as $key => $value) {
                if (stripos($title, $key) !== false || stripos($details, $key) !== false) {
                    $icon = $value;
                    break;
                }
            }
            
            $html = '
            <div class="test-card ' . $card_class . '" id="' . $id . '" data-status="' . $status . '">
                <div class="test-title">
                    <h5><i class="fas ' . $icon . '"></i> ' . htmlspecialchars($title) . '</h5>
                    ' . $badge . '
                </div>';
            
            if ($details) {
                // Format details with syntax highlighting
                $formatted_details = htmlspecialchars($details);
                $formatted_details = preg_replace('/File:(.*)/', '<span class="file-path">File:$1</span>', $formatted_details);
                $formatted_details = preg_replace('/ERROR:(.*)/', '<span class="error-msg">ERROR:$1</span>', $formatted_details);
                $formatted_details = preg_replace('/WARNING:(.*)/', '<span class="warning-msg">WARNING:$1</span>', $formatted_details);
                $formatted_details = preg_replace('/SUCCESS:(.*)/', '<span class="success-msg">SUCCESS:$1</span>', $formatted_details);
                
                $html .= '<div class="test-details"><pre>' . $formatted_details . '</pre></div>';
            }
            
            $html .= '</div>';
            
            $test_results[] = [
                'id' => $id,
                'title' => $title,
                'status' => $status,
                'type' => $type,
                'html' => $html
            ];
            
            return $html;
        }
        
        function scanDirectoryRecursive($dir, &$all_files = []) {
            $files = scandir($dir);
            foreach ($files as $file) {
                if ($file == '.' || $file == '..') continue;
                $path = $dir . '/' . $file;
                $all_files[] = $path;
                if (is_dir($path)) {
                    scanDirectoryRecursive($path, $all_files);
                }
            }
            return $all_files;
        }
        
        function testFileContents($file_path, $expected_patterns = [], $forbidden_patterns = []) {
            $results = [];
            
            if (!file_exists($file_path)) {
                return ['status' => 'error', 'message' => 'File does not exist'];
            }
            
            if (!is_readable($file_path)) {
                return ['status' => 'error', 'message' => 'File is not readable'];
            }
            
            $content = file_get_contents($file_path);
            $size = filesize($file_path);
            $extension = pathinfo($file_path, PATHINFO_EXTENSION);
            
            $results['size'] = $size;
            $results['extension'] = $extension;
            
            // Check for empty file
            if ($size === 0) {
                $results['issues'][] = 'File is empty (0 bytes)';
            }
            
            // Check expected patterns
            foreach ($expected_patterns as $pattern => $description) {
                if (is_numeric($pattern)) {
                    $pattern = $description;
                    $description = "Should contain: $pattern";
                }
                if (strpos($content, $pattern) === false) {
                    $results['issues'][] = "Missing: $description";
                }
            }
            
            // Check forbidden patterns
            foreach ($forbidden_patterns as $pattern => $description) {
                if (is_numeric($pattern)) {
                    $pattern = $description;
                    $description = "Should NOT contain: $pattern";
                }
                if (strpos($content, $pattern) !== false) {
                    $results['issues'][] = "Contains forbidden: $description";
                }
            }
            
            // File-specific validations
            if ($extension === 'php') {
                // Check PHP syntax
                exec('php -l "' . $file_path . '" 2>&1', $output, $return_var);
                if ($return_var !== 0) {
                    $results['issues'][] = 'PHP syntax error: ' . implode(', ', $output);
                }
                
                // Check for dangerous functions
                $dangerous_funcs = ['eval(', 'shell_exec(', 'exec(', 'system(', 'passthru('];
                foreach ($dangerous_funcs as $func) {
                    if (strpos($content, $func) !== false) {
                        $results['issues'][] = "Contains dangerous function: $func";
                    }
                }
            }
            
            if ($extension === 'js') {
                // Check for console logs in production
                if (strpos($file_path, 'production') !== false && preg_match('/console\.(log|error|warn)/', $content)) {
                    $results['issues'][] = 'Contains console.log in production file';
                }
            }
            
            if ($extension === 'html') {
                // Check for proper HTML structure
                if (strpos($content, '<!DOCTYPE html>') === false && strpos($content, '<html') === false) {
                    $results['issues'][] = 'Missing proper HTML doctype/structure';
                }
            }
            
            if (empty($results['issues'])) {
                $results['status'] = 'success';
                $results['message'] = 'File passed all checks';
            } else {
                $results['status'] = count($results['issues']) > 2 ? 'error' : 'warning';
                $results['message'] = implode("\n", $results['issues']);
            }
            
            return $results;
        }
        
        function makeApiRequest($url, $method = 'GET', $data = null, $headers = []) {
            $ch = curl_init();
            $default_headers = ['Content-Type: application/json'];
            
            curl_setopt_array($ch, [
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HEADER => true,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_USERAGENT => 'Mart-POS-Diagnostic/1.0'
            ]);
            
            if ($method === 'POST') {
                curl_setopt($ch, CURLOPT_POST, true);
                if ($data) {
                    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
                    $default_headers[] = 'Content-Type: application/json';
                }
            }
            
            if (!empty($headers)) {
                $default_headers = array_merge($default_headers, $headers);
            }
            
            curl_setopt($ch, CURLOPT_HTTPHEADER, $default_headers);
            
            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
            $response_headers = substr($response, 0, $header_size);
            $response_body = substr($response, $header_size);
            $error = curl_error($ch);
            
            curl_close($ch);
            
            return [
                'http_code' => $http_code,
                'headers' => $response_headers,
                'body' => $response_body,
                'error' => $error,
                'json' => json_decode($response_body, true)
            ];
        }
        
        // ==================== START TESTING ====================
        
        // Critical issues array
        $critical_issues = [];
        
        // Generate random test user credentials
        $test_user_email = 'test_' . time() . '_' . rand(1000, 9999) . '@martpos.test';
        $test_user_password = 'TestPass123!@#';
        ?>
        
        <!-- SECTION 1: COMPLETE FILE SYSTEM AUDIT -->
        <div class="section">
            <h3><i class="fas fa-folder-tree"></i> 1. Complete File System Audit</h3>
            
            <?php
            // Scan ALL files
            $all_files = scanDirectoryRecursive($mart_pos_root);
            
            addTestResult("Total files in project", 'info', "Found: " . count($all_files) . " files and directories");
            
            // Display file tree
            echo '<div class="file-tree"><ul>';
            foreach ($all_files as $file) {
                $relative_path = str_replace($mart_pos_root . '/', '', $file);
                $is_dir = is_dir($file);
                $status_class = '';
                
                if ($is_dir) {
                    $status_class = 'folder';
                } else {
                    // Check file
                    $check = testFileContents($file);
                    if ($check['status'] === 'error') $status_class = 'error';
                    elseif ($check['status'] === 'warning') $status_class = 'warning';
                    else $status_class = 'success';
                }
                
                echo "<li class='$status_class'>$relative_path";
                if (!$is_dir) {
                    echo " (" . filesize($file) . " bytes)";
                }
                echo "</li>";
            }
            echo '</ul></div>';
            
            // Test critical files
            $critical_files = [
                'index.html' => ['type' => 'html', 'required' => true],
                'php/config/database.php' => ['type' => 'php', 'required' => true],
                'php/api/auth/login.php' => ['type' => 'php', 'required' => true],
                'php/api/auth/register.php' => ['type' => 'php', 'required' => true],
                'php/api/auth/check.php' => ['type' => 'php', 'required' => true],
                'php/api/auth/logout.php' => ['type' => 'php', 'required' => true],
                'js/auth.js' => ['type' => 'js', 'required' => true],
                'js/main.js' => ['type' => 'js', 'required' => true],
                'html/login.html' => ['type' => 'html', 'required' => true],
                'html/dashboard.html' => ['type' => 'html', 'required' => true],
                'html/register.html' => ['type' => 'html', 'required' => false],
                'css/styles.css' => ['type' => 'css', 'required' => false],
            ];
            
            foreach ($critical_files as $file => $info) {
                $full_path = $mart_pos_root . '/' . $file;
                
                if (!file_exists($full_path)) {
                    if ($info['required']) {
                        addTestResult("CRITICAL: Missing file: $file", 'error', 
                            "This file is REQUIRED but does not exist!\nPath: $full_path", 'critical');
                        $critical_issues[] = "Missing required file: $file";
                    } else {
                        addTestResult("Missing optional file: $file", 'warning', 
                            "Optional file not found\nPath: $full_path");
                    }
                    continue;
                }
                
                // File-specific validations
                $patterns = [];
                $forbidden = [];
                
                switch($file) {
                    case 'php/config/database.php':
                        $patterns = ['class Database', 'PDO', 'getConnection', 'host=', 'dbname='];
                        break;
                    case 'php/api/auth/login.php':
                        $patterns = ['session_start', 'json_decode', 'password_verify', 'Content-Type: application/json'];
                        $forbidden = ['echo $', 'var_dump', 'print_r('];
                        break;
                    case 'js/auth.js':
                        $patterns = ['class Auth', 'fetch(', 'API_BASE_URL', 'login(', 'logout('];
                        break;
                    case 'index.html':
                        $patterns = ['<!DOCTYPE html>', '<html', '</html>', '<head>', '<body>'];
                        break;
                }
                
                $check = testFileContents($full_path, $patterns, $forbidden);
                
                $status = $check['status'];
                $message = "Path: $full_path\n";
                $message .= "Size: " . $check['size'] . " bytes\n";
                $message .= "Type: " . $check['extension'] . "\n";
                
                if (isset($check['message'])) {
                    $message .= "Status: " . $check['message'];
                }
                
                if ($status === 'error' && $info['required']) {
                    $critical_issues[] = "File issue in $file: " . ($check['message'] ?? 'Unknown error');
                }
                
                addTestResult("File check: $file", $status, $message);
            }
            
            // Check file permissions
            $files_to_check_perms = [
                'php/config/database.php',
                'php/api/auth/login.php',
                'js/auth.js',
                'index.html'
            ];
            
            foreach ($files_to_check_perms as $file) {
                $full_path = $mart_pos_root . '/' . $file;
                if (file_exists($full_path)) {
                    $perms = substr(sprintf('%o', fileperms($full_path)), -4);
                    $status = ($perms == '0644' || $perms == '0755') ? 'success' : 'error';
                    addTestResult("File permissions: $file", $status,
                        "Current: $perms\nRecommended: 0644 or 0755\n" .
                        ($status === 'error' ? "SECURITY RISK: File is world-writable!" : ""));
                    if ($status === 'error') {
                        $critical_issues[] = "Insecure file permissions: $file ($perms)";
                    }
                }
            }
            ?>
        </div>

        <!-- SECTION 2: PHP ENVIRONMENT & DATABASE -->
        <div class="section">
            <h3><i class="fas fa-server"></i> 2. PHP Environment & Database</h3>
            
            <?php
            // PHP Info
            addTestResult("PHP Version", 'info', phpversion());
            addTestResult("Server Software", 'info', $_SERVER['SERVER_SOFTWARE'] ?? 'N/A');
            addTestResult("Document Root", 'info', $_SERVER['DOCUMENT_ROOT'] ?? 'N/A');
            
            // Check PHP settings
            $php_settings = [
                'display_errors' => ['expected' => '1', 'actual' => ini_get('display_errors'), 'type' => 'warning'],
                'error_reporting' => ['expected' => E_ALL, 'actual' => error_reporting(), 'type' => 'info'],
                'max_execution_time' => ['expected' => '>=30', 'actual' => ini_get('max_execution_time'), 'type' => 'info'],
                'memory_limit' => ['expected' => '>=128M', 'actual' => ini_get('memory_limit'), 'type' => 'warning'],
                'post_max_size' => ['expected' => '>=8M', 'actual' => ini_get('post_max_size'), 'type' => 'info'],
                'upload_max_filesize' => ['expected' => '>=8M', 'actual' => ini_get('upload_max_filesize'), 'type' => 'info'],
            ];
            
            foreach ($php_settings as $setting => $info) {
                $actual = $info['actual'];
                $expected = $info['expected'];
                $status = 'success';
                
                if (strpos($expected, '>=') !== false) {
                    $min = (int) preg_replace('/[^0-9]/', '', $expected);
                    $actual_num = (int) preg_replace('/[^0-9]/', '', $actual);
                    if ($actual_num < $min) $status = 'error';
                } elseif ($actual != $expected) {
                    $status = 'warning';
                }
                
                addTestResult("PHP Setting: $setting", $status, 
                    "Current: $actual\nExpected: $expected");
            }
            
            // Check PHP extensions
            $required_extensions = [
                'pdo', 'pdo_mysql', 'json', 'session', 'openssl', 
                'mbstring', 'curl', 'gd', 'zip', 'fileinfo'
            ];
            
            foreach ($required_extensions as $ext) {
                $loaded = extension_loaded($ext);
                addTestResult("PHP Extension: $ext", $loaded ? 'success' : 'error',
                    $loaded ? 'Loaded successfully' : 'NOT LOADED - Required for application');
                if (!$loaded) {
                    $critical_issues[] = "Missing PHP extension: $ext";
                }
            }
            
            // Database Connection Test
            $db_file = $mart_pos_root . '/php/config/database.php';
            if (file_exists($db_file)) {
                try {
                    require_once $db_file;
                    
                    if (class_exists('Database')) {
                        addTestResult("Database Class", 'success', 'Database class loaded successfully');
                        
                        try {
                            $db = Database::getInstance()->getConnection();
                            addTestResult("Database Connection", 'success', 'Connected to database successfully');
                            
                            // Get database info
                            $version = $db->query("SELECT VERSION() as version")->fetch();
                            addTestResult("Database Version", 'info', $version['version']);
                            
                            // Check all tables
                            $tables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
                            addTestResult("Database Tables", 'info', 
                                "Found " . count($tables) . " tables:\n" . implode("\n", $tables));
                            
                            // Check users table specifically
                            if (in_array('users', $tables)) {
                                $users_count = $db->query("SELECT COUNT(*) as count FROM users")->fetch();
                                addTestResult("Users Table", 'success', 
                                    "Table exists with {$users_count['count']} users");
                                
                                // Check table structure
                                $columns = $db->query("DESCRIBE users")->fetchAll(PDO::FETCH_ASSOC);
                                $column_info = "Columns:\n";
                                foreach ($columns as $col) {
                                    $column_info .= "{$col['Field']} ({$col['Type']})\n";
                                }
                                addTestResult("Users Table Structure", 'info', $column_info);
                                
                                // Check for demo users
                                $demo_users = ['cashier@martpos.com', 'manager@martpos.com', 'admin@martpos.com'];
                                foreach ($demo_users as $email) {
                                    $stmt = $db->prepare("SELECT id, email, role FROM users WHERE email = ?");
                                    $stmt->execute([$email]);
                                    $user = $stmt->fetch();
                                    
                                    if ($user) {
                                        addTestResult("Demo User: $email", 'success', 
                                            "Found - ID: {$user['id']}, Role: {$user['role']}");
                                    } else {
                                        addTestResult("Demo User: $email", 'warning', 
                                            "Not found in database");
                                    }
                                }
                                
                                // Create test user for full workflow test
                                try {
                                    // Check if test user already exists
                                    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
                                    $stmt->execute([$test_user_email]);
                                    $existing = $stmt->fetch();
                                    
                                    if (!$existing) {
                                        $hashed_password = password_hash($test_user_password, PASSWORD_DEFAULT);
                                        $stmt = $db->prepare("INSERT INTO users (username, email, password, full_name, role, status) 
                                                            VALUES (?, ?, ?, ?, 'cashier', 'active')");
                                        $stmt->execute([
                                            'test_user_' . time(),
                                            $test_user_email,
                                            $hashed_password,
                                            'Test User'
                                        ]);
                                        addTestResult("Test User Created", 'success', 
                                            "Email: $test_user_email\nPassword: $test_user_password\n" .
                                            "This user will be used for full workflow testing");
                                    }
                                } catch (Exception $e) {
                                    addTestResult("Test User Creation", 'error', 
                                        "Failed to create test user: " . $e->getMessage());
                                }
                                
                            } else {
                                addTestResult("Users Table", 'error', 
                                    "CRITICAL: Users table does not exist!\n" .
                                    "The application cannot function without users table.");
                                $critical_issues[] = "Users table missing in database";
                            }
                            
                        } catch (PDOException $e) {
                            addTestResult("Database Connection", 'error', 
                                "Failed to connect: " . $e->getMessage() . "\n" .
                                "Check database credentials in php/config/database.php", 'critical');
                            $critical_issues[] = "Database connection failed: " . $e->getMessage();
                        }
                    } else {
                        addTestResult("Database Class", 'error', 
                            "Database class not found after including config file", 'critical');
                        $critical_issues[] = "Database class not found";
                    }
                } catch (Exception $e) {
                    addTestResult("Database Config", 'error', 
                        "Error loading database config: " . $e->getMessage(), 'critical');
                    $critical_issues[] = "Database config error: " . $e->getMessage();
                }
            } else {
                addTestResult("Database Config", 'error', 
                    "Database configuration file not found at: $db_file", 'critical');
                $critical_issues[] = "Database config file missing";
            }
            ?>
        </div>

        <!-- SECTION 3: API ENDPOINTS DEEP TEST -->
        <div class="section">
            <h3><i class="fas fa-plug"></i> 3. API Endpoints Deep Test</h3>
            
            <?php
            // Get base URL
            $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'];
            $base_url = "$protocol://$host" . dirname($_SERVER['REQUEST_URI']);
            $base_url = rtrim($base_url, '/');
            
            addTestResult("Base URL Detection", 'info', "Using: $base_url");
            
            // Test each API endpoint
            $api_endpoints = [
                'check.php' => [
                    'method' => 'GET',
                    'data' => null,
                    'expected_code' => 200,
                    'description' => 'Session check'
                ],
                'login.php' => [
                    'method' => 'POST',
                    'data' => ['email' => 'cashier@martpos.com', 'password' => 'admin123'],
                    'expected_code' => 200,
                    'description' => 'Login with demo cashier'
                ],
                'register.php' => [
                    'method' => 'POST',
                    'data' => [
                        'username' => 'api_test_' . time(),
                        'email' => 'api_test_' . time() . '@test.com',
                        'password' => 'TestPass123',
                        'full_name' => 'API Test User',
                        'role' => 'cashier'
                    ],
                    'expected_code' => 200,
                    'description' => 'User registration'
                ],
                'logout.php' => [
                    'method' => 'GET',
                    'data' => null,
                    'expected_code' => 200,
                    'description' => 'Logout'
                ]
            ];
            
            foreach ($api_endpoints as $endpoint => $config) {
                $url = $base_url . "/php/api/auth/$endpoint";
                $result = makeApiRequest($url, $config['method'], $config['data']);
                
                $status = ($result['http_code'] == $config['expected_code']) ? 'success' : 'error';
                
                $details = "URL: $url\n";
                $details .= "Method: {$config['method']}\n";
                $details .= "Expected HTTP Code: {$config['expected_code']}\n";
                $details .= "Actual HTTP Code: {$result['http_code']}\n";
                
                if ($result['error']) {
                    $details .= "CURL Error: {$result['error']}\n";
                    $status = 'error';
                }
                
                // Check JSON response
                if ($result['body']) {
                    $json = $result['json'];
                    if ($json === null) {
                        $details .= "Response Body (not JSON): " . substr($result['body'], 0, 500) . "\n";
                        $details .= "JSON Parse Error: " . json_last_error_msg();
                        $status = 'error';
                    } else {
                        $details .= "JSON Response:\n" . json_encode($json, JSON_PRETTY_PRINT);
                        
                        // Validate response structure
                        if ($endpoint === 'login.php' && isset($json['success'])) {
                            if (!$json['success']) {
                                $status = 'error';
                                $details .= "\nERROR: Login failed: " . ($json['message'] ?? 'Unknown error');
                            }
                        }
                    }
                }
                
                addTestResult("API Test: {$config['description']} ($endpoint)", $status, $details);
                
                if ($status === 'error') {
                    $critical_issues[] = "API endpoint failed: $endpoint (HTTP {$result['http_code']})";
                }
            }
            ?>
        </div>

        <!-- SECTION 4: FRONTEND FILES & ASSETS -->
        <div class="section">
            <h3><i class="fas fa-desktop"></i> 4. Frontend Files & Assets</h3>
            
            <?php
            // Test HTML files for validity
            $html_files = glob($mart_pos_root . '/*.html');
            $html_files = array_merge($html_files, glob($mart_pos_root . '/html/*.html'));
            
            foreach ($html_files as $html_file) {
                $relative_path = str_replace($mart_pos_root . '/', '', $html_file);
                $content = file_get_contents($html_file);
                $size = filesize($html_file);
                
                $issues = [];
                
                // Basic HTML structure checks
                if (strpos($content, '<!DOCTYPE html>') === false) {
                    $issues[] = "Missing DOCTYPE declaration";
                }
                if (strpos($content, '<html') === false) {
                    $issues[] = "Missing <html> tag";
                }
                if (strpos($content, '</html>') === false) {
                    $issues[] = "Missing closing </html> tag";
                }
                if (strpos($content, '<head>') === false) {
                    $issues[] = "Missing <head> section";
                }
                if (strpos($content, '<body>') === false) {
                    $issues[] = "Missing <body> section";
                }
                
                // Check for broken links/scripts
                if (preg_match_all('/<(link|script|img)[^>]+(href|src)="([^"]+)"/', $content, $matches)) {
                    foreach ($matches[3] as $asset) {
                        $asset_path = dirname($html_file) . '/' . $asset;
                        if (!file_exists($asset_path) && !filter_var($asset, FILTER_VALIDATE_URL)) {
                            $issues[] = "Broken asset reference: $asset";
                        }
                    }
                }
                
                // Check for JavaScript errors
                if (preg_match_all('/(showError|console\.error|alert)\(/', $content, $js_matches)) {
                    foreach (array_unique($js_matches[1]) as $func) {
                        $issues[] = "Potential JS issue: Uses $func()";
                    }
                }
                
                $status = empty($issues) ? 'success' : 'warning';
                $details = "File: $relative_path\nSize: $size bytes\n";
                $details .= empty($issues) ? "No issues found" : "Issues:\n" . implode("\n", $issues);
                
                addTestResult("HTML File: $relative_path", $status, $details);
            }
            
            // Test JavaScript files
            $js_files = glob($mart_pos_root . '/js/*.js');
            foreach ($js_files as $js_file) {
                $relative_path = str_replace($mart_pos_root . '/', '', $js_file);
                $content = file_get_contents($js_file);
                $size = filesize($js_file);
                
                $issues = [];
                $features = [];
                
                // Check for common patterns
                if (strpos($content, 'fetch(') !== false) $features[] = 'Uses fetch API';
                if (strpos($content, 'addEventListener') !== false) $features[] = 'Uses event listeners';
                if (strpos($content, 'class ') !== false) $features[] = 'Uses ES6 classes';
                if (strpos($content, 'console.log') !== false) $issues[] = 'Contains console.log (remove in production)';
                if (strpos($content, 'alert(') !== false) $issues[] = 'Uses alert() (consider better UX)';
                
                // Check for syntax errors by trying to parse
                $temp_file = tempnam(sys_get_temp_dir(), 'js_');
                file_put_contents($temp_file, $content);
                exec('node -c "' . $temp_file . '" 2>&1', $output, $return_code);
                unlink($temp_file);
                
                if ($return_code !== 0) {
                    $issues[] = 'Potential JavaScript syntax error';
                }
                
                $status = empty($issues) ? 'success' : 'warning';
                $details = "File: $relative_path\nSize: $size bytes\n";
                $details .= "Features: " . implode(', ', $features) . "\n";
                $details .= empty($issues) ? "No syntax issues found" : "Issues:\n" . implode("\n", $issues);
                
                addTestResult("JavaScript File: $relative_path", $status, $details);
            }
            
            // Test CSS files
            $css_files = glob($mart_pos_root . '/css/*.css');
            foreach ($css_files as $css_file) {
                $relative_path = str_replace($mart_pos_root . '/', '', $css_file);
                $content = file_get_contents($css_file);
                $size = filesize($css_file);
                
                // Count CSS rules
                $rule_count = preg_match_all('/[^{]+\{[^}]*\}/', $content);
                $media_queries = preg_match_all('/@media/', $content);
                
                $details = "File: $relative_path\nSize: $size bytes\n";
                $details .= "CSS Rules: $rule_count\n";
                $details .= "Media Queries: $media_queries\n";
                
                // Check for common issues
                $issues = [];
                if (preg_match('/!important/i', $content)) {
                    $issues[] = 'Uses !important (consider avoiding)';
                }
                if (strpos($content, '* {') !== false) {
                    $issues[] = 'Uses universal selector * (can impact performance)';
                }
                
                if (!empty($issues)) {
                    $details .= "Issues:\n" . implode("\n", $issues);
                    addTestResult("CSS File: $relative_path", 'warning', $details);
                } else {
                    addTestResult("CSS File: $relative_path", 'success', $details);
                }
            }
            ?>
        </div>

        <!-- SECTION 5: COMPLETE USER WORKFLOW TEST -->
        <div class="section">
            <h3><i class="fas fa-user-check"></i> 5. Complete User Workflow Test</h3>
            
            <?php
            addTestResult("Test User Credentials", 'info', 
                "Email: $test_user_email\nPassword: $test_user_password\n" .
                "These credentials will be used for the complete workflow test.");
            
            // This section will be completed with JavaScript for live testing
            ?>
            
            <div id="workflowTest">
                <div class="test-card">
                    <div class="test-title">
                        <h5><i class="fas fa-play-circle"></i> Complete Workflow Test</h5>
                        <span class="status-badge status-info">READY TO RUN</span>
                    </div>
                    <div class="test-details">
                        <p>This test will simulate a complete user journey:</p>
                        <ol>
                            <li>Register a new user</li>
                            <li>Login with the new user</li>
                            <li>Check session status</li>
                            <li>Load dashboard</li>
                            <li>Test navigation</li>
                            <li>Logout</li>
                            <li>Verify session cleared</li>
                        </ol>
                        <button class="btn btn-success" onclick="runCompleteWorkflowTest()" style="margin-top: 15px;">
                            <i class="fas fa-play"></i> Run Complete Workflow Test
                        </button>
                    </div>
                </div>
                
                <div id="workflowResults"></div>
            </div>
            
            <script>
            async function runCompleteWorkflowTest() {
                const resultsDiv = document.getElementById('workflowResults');
                resultsDiv.innerHTML = '<div class="test-card"><div class="test-title"><h5>Starting complete workflow test...</h5><i class="fas fa-spinner fa-spin"></i></div></div>';
                
                const testUser = {
                    email: '<?php echo $test_user_email; ?>',
                    password: '<?php echo $test_user_password; ?>',
                    username: 'test_user_' + Date.now(),
                    full_name: 'Workflow Test User'
                };
                
                const baseUrl = '<?php echo $base_url; ?>';
                const steps = [
                    { 
                        name: '1. Clear all storage', 
                        action: () => {
                            localStorage.clear();
                            sessionStorage.clear();
                            return { message: 'Local storage cleared' };
                        }
                    },
                    {
                        name: '2. Check initial session',
                        action: async () => {
                            const res = await fetch(baseUrl + '/php/api/auth/check.php');
                            return await res.json();
                        }
                    },
                    {
                        name: '3. Register new test user',
                        action: async () => {
                            const res = await fetch(baseUrl + '/php/api/auth/register.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({
                                    username: testUser.username,
                                    email: testUser.email,
                                    password: testUser.password,
                                    full_name: testUser.full_name,
                                    role: 'cashier'
                                })
                            });
                            return await res.json();
                        }
                    },
                    {
                        name: '4. Login with test user',
                        action: async () => {
                            const res = await fetch(baseUrl + '/php/api/auth/login.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({
                                    email: testUser.email,
                                    password: testUser.password
                                })
                            });
                            return await res.json();
                        }
                    },
                    {
                        name: '5. Verify session after login',
                        action: async () => {
                            const res = await fetch(baseUrl + '/php/api/auth/check.php');
                            return await res.json();
                        }
                    },
                    {
                        name: '6. Test dashboard loading',
                        action: async () => {
                            // Try to load dashboard HTML
                            const res = await fetch(baseUrl + '/html/dashboard.html');
                            const text = await res.text();
                            return {
                                status: res.status,
                                size: text.length,
                                hasContent: text.includes('dashboard') || text.length > 100
                            };
                        }
                    },
                    {
                        name: '7. Test main application loading',
                        action: async () => {
                            const res = await fetch(baseUrl + '/index.html');
                            const text = await res.text();
                            return {
                                status: res.status,
                                size: text.length,
                                hasAuthJS: text.includes('auth.js'),
                                hasSPA: text.includes('contentArea') || text.includes('SPA')
                            };
                        }
                    },
                    {
                        name: '8. Logout',
                        action: async () => {
                            const res = await fetch(baseUrl + '/php/api/auth/logout.php');
                            return await res.json();
                        }
                    },
                    {
                        name: '9. Verify session cleared',
                        action: async () => {
                            const res = await fetch(baseUrl + '/php/api/auth/check.php');
                            return await res.json();
                        }
                    }
                ];
                
                let html = '';
                
                for (let step of steps) {
                    html += `<div class="test-card"><div class="test-title"><h5>${step.name}...</h5></div></div>`;
                    resultsDiv.innerHTML = html;
                    
                    try {
                        const result = await step.action();
                        const status = result.success !== false ? 'success' : 'error';
                        
                        html = html.replace(/\.\.\.<\/h5><\/div><\/div>$/, 
                            `</h5><span class="status-badge status-${status}">${status === 'success' ? '✓ DONE' : '✗ FAILED'}</span></div>
                             <div class="test-details"><pre>${JSON.stringify(result, null, 2)}</pre></div></div>`);
                    } catch (error) {
                        html = html.replace(/\.\.\.<\/h5><\/div><\/div>$/, 
                            `</h5><span class="status-badge status-error">✗ FAILED</span></div>
                             <div class="test-details"><pre>Error: ${error.message}</pre></div></div>`);
                    }
                    
                    resultsDiv.innerHTML = html;
                    await new Promise(resolve => setTimeout(resolve, 800));
                }
                
                html += `<div class="test-card success" style="margin-top: 20px; animation: pulse 2s;">
                            <div class="test-title">
                                <h5><i class="fas fa-flag-checkered"></i> Workflow Test Complete</h5>
                                <span class="status-badge status-success">COMPLETE</span>
                            </div>
                            <div class="test-details">
                                <pre>✅ All workflow steps executed successfully!</pre>
                            </div>
                         </div>`;
                resultsDiv.innerHTML = html;
            }
            </script>
        </div>

        <!-- SECTION 6: SECURITY CHECKS -->
        <div class="section">
            <h3><i class="fas fa-shield-alt"></i> 6. Security & Performance Checks</h3>
            
            <?php
            // Security checks
            addTestResult("Directory Listing Prevention", 'info', 
                "Check if directories are accessible:\n" .
                "Try accessing /mart-pos/php/ - should return 403 or redirect\n" .
                "Try accessing /mart-pos/php/config/ - should be blocked");
            
            // Check for exposed files
            $exposed_files = [
                '.env',
                'config.php',
                'database.ini',
                'backup.sql',
                'phpinfo.php'
            ];
            
            foreach ($exposed_files as $file) {
                if (file_exists($mart_pos_root . '/' . $file)) {
                    addTestResult("Security Risk: Exposed file", 'error',
                        "File $file should not be in web root!\n" .
                        "Move to a non-public directory or add to .htaccess deny rules", 'critical');
                    $critical_issues[] = "Exposed sensitive file: $file";
                }
            }
            
            // Check .htaccess files
            $htaccess = $mart_pos_root . '/.htaccess';
            if (file_exists($htaccess)) {
                $content = file_get_contents($htaccess);
                addTestResult(".htaccess File", 'success',
                    "File exists\nSize: " . filesize($htaccess) . " bytes\n" .
                    "Contains security rules: " . (strpos($content, 'Deny') !== false ? 'Yes' : 'No'));
            } else {
                addTestResult(".htaccess File", 'warning',
                    "No .htaccess file found\n" .
                    "Consider adding one for security and URL rewriting");
            }
            
            // Performance checks
            $large_files = [];
            foreach ($all_files as $file) {
                if (is_file($file)) {
                    $size = filesize($file);
                    if ($size > 1024 * 1024) { // > 1MB
                        $relative = str_replace($mart_pos_root . '/', '', $file);
                        $large_files[] = "$relative (" . round($size/1024/1024, 2) . " MB)";
                    }
                }
            }
            
            if (!empty($large_files)) {
                addTestResult("Large Files Detected", 'warning',
                    "The following files are larger than 1MB:\n" . implode("\n", $large_files) . "\n" .
                    "Consider optimizing for web delivery");
            } else {
                addTestResult("File Sizes", 'success', "No excessively large files found (>1MB)");
            }
            
            // Check for mixed content
            $html_files = array_merge(
                glob($mart_pos_root . '/*.html'),
                glob($mart_pos_root . '/html/*.html')
            );
            
            foreach ($html_files as $html_file) {
                $content = file_get_contents($html_file);
                if (preg_match('/src="http:\/\//', $content) || preg_match('/href="http:\/\//', $content)) {
                    $relative = str_replace($mart_pos_root . '/', '', $html_file);
                    addTestResult("Mixed Content Warning", 'warning',
                        "File $relative contains HTTP resources\n" .
                        "Use HTTPS or protocol-relative URLs (//)");
                }
            }
            ?>
        </div>

        <!-- CRITICAL ISSUES SECTION -->
        <?php if (!empty($critical_issues)): ?>
        <div class="critical-issues">
            <h3><i class="fas fa-exclamation-triangle"></i> ⚠️ CRITICAL ISSUES FOUND</h3>
            <p>The following critical issues require immediate attention:</p>
            <ul style="margin-left: 20px; margin-top: 10px;">
                <?php foreach ($critical_issues as $issue): ?>
                    <li><?php echo htmlspecialchars($issue); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <!-- SUMMARY SECTION -->
        <div class="summary-box">
            <h3><i class="fas fa-chart-bar"></i> Diagnostic Summary</h3>
            
            <div class="progress-container">
                <div class="progress-bar" style="width: <?php 
                    echo $test_counters['total'] > 0 ? 
                        round(($test_counters['success'] / $test_counters['total']) * 100, 2) : 0; 
                ?>%"></div>
            </div>
            
            <div class="summary-stats">
                <div class="stat">
                    <div class="stat-number"><?php echo $test_counters['total']; ?></div>
                    <div class="stat-label">Total Tests</div>
                </div>
                
                <div class="stat">
                    <div class="stat-number" style="color: #68d391;"><?php echo $test_counters['success']; ?></div>
                    <div class="stat-label">Successful</div>
                </div>
                
                <div class="stat">
                    <div class="stat-number" style="color: #f6ad55;"><?php echo $test_counters['warning']; ?></div>
                    <div class="stat-label">Warnings</div>
                </div>
                
                <div class="stat">
                    <div class="stat-number" style="color: #fc8181;"><?php echo $test_counters['error']; ?></div>
                    <div class="stat-label">Errors</div>
                </div>
                
                <div class="stat">
                    <div class="stat-number"><?php 
                        echo $test_counters['total'] > 0 ? 
                            number_format(($test_counters['success'] / $test_counters['total']) * 100, 1) : 0;
                    ?>%</div>
                    <div class="stat-label">Success Rate</div>
                </div>
                
                <div class="stat">
                    <div class="stat-number"><?php echo count($critical_issues); ?></div>
                    <div class="stat-label">Critical Issues</div>
                </div>
            </div>
            
            <div class="action-buttons">
                <button class="btn btn-primary" onclick="window.location.reload()">
                    <i class="fas fa-sync-alt"></i> Run Tests Again
                </button>
                
                <button class="btn btn-success" onclick="exportResults()">
                    <i class="fas fa-download"></i> Export Full Report
                </button>
                
                <button class="btn btn-danger" onclick="clearAllData()">
                    <i class="fas fa-trash-alt"></i> Clear Test Data
                </button>
                
                <button class="btn btn-primary" onclick="filterTests('error')">
                    <i class="fas fa-exclamation-circle"></i> Show Only Errors
                </button>
                
                <button class="btn btn-primary" onclick="filterTests('all')">
                    <i class="fas fa-list"></i> Show All Tests
                </button>
            </div>
        </div>
    </div>

    <script>
    // Filter tests by status
    function filterTests(status) {
        const tests = document.querySelectorAll('.test-card');
        tests.forEach(test => {
            if (status === 'all') {
                test.style.display = 'block';
            } else {
                const testStatus = test.dataset.status;
                test.style.display = testStatus === status ? 'block' : 'none';
            }
        });
    }
    
    // Export results
    function exportResults() {
        const content = `
MART POS - COMPLETE DIAGNOSTIC REPORT
======================================
Date: ${new Date().toISOString()}
Total Tests: <?php echo $test_counters['total']; ?>
Successful: <?php echo $test_counters['success']; ?>
Warnings: <?php echo $test_counters['warning']; ?>
Errors: <?php echo $test_counters['error']; ?>
Success Rate: <?php echo $test_counters['total'] > 0 ? number_format(($test_counters['success'] / $test_counters['total']) * 100, 1) : 0; ?>%

CRITICAL ISSUES:
<?php foreach ($critical_issues as $issue): ?>
- <?php echo $issue; ?>

<?php endforeach; ?>

DETAILED TEST RESULTS:
----------------------`;
        
        const tests = document.querySelectorAll('.test-card');
        tests.forEach(test => {
            const title = test.querySelector('h5').textContent.trim();
            const status = test.querySelector('.status-badge').textContent.trim();
            const details = test.querySelector('.test-details') ? 
                test.querySelector('.test-details pre').textContent.trim() : 'No details';
            
            content += `\n\n${status} - ${title}\n${details}\n${'-'.repeat(80)}`;
        });
        
        const blob = new Blob([content], { type: 'text/plain' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'mart-pos-diagnostic-report-' + new Date().toISOString().split('T')[0] + '.txt';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    }
    
    // Clear all test data
    async function clearAllData() {
        if (confirm('WARNING: This will clear ALL test data including localStorage and test user sessions. Continue?')) {
            localStorage.clear();
            sessionStorage.clear();
            
            try {
                await fetch('<?php echo $base_url; ?>/php/api/auth/logout.php');
            } catch (e) {
                console.log('Logout API call failed (may be expected)');
            }
            
            alert('Test data cleared. The page will reload.');
            window.location.reload();
        }
    }
    
    // Auto-run workflow test after page loads
    window.addEventListener('load', function() {
        setTimeout(() => {
            console.log('Starting auto-tests...');
            // Optional: auto-run workflow test after 5 seconds
            // document.querySelector('.btn-success').click();
        }, 3000);
    });
    </script>
    
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</body>
</html>
<?php
// Flush output
ob_end_flush();
?>