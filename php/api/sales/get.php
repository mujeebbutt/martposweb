<?php
// php/api/sales/get.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// This is a wrapper file that uses your existing get_sales.php
// You can keep this file for compatibility with new code

if (isset($_GET['id'])) {
    // For single sale view
    require_once 'get_sales.php';
    exit;
}

// For sales list with filters, redirect to existing endpoint
$queryString = $_SERVER['QUERY_STRING'];
header("Location: get_sales.php?$queryString");
exit;
?>