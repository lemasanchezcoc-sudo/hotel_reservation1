<?php
// 1. Define BASE_PATH
if (!defined('BASE_PATH')) {
    $script_name = $_SERVER['SCRIPT_NAME'] ?? ''; 
    $common_dirs = ['/auth/', '/admin/','/customer/', '/config/'];
    $base_dir = null;
    
    foreach ($common_dirs as $dir) {
        $pos = strpos($script_name, $dir);
        if ($pos !== false) {
            $base_dir = substr($script_name, 0, $pos);
            break;
        }
    }
    
    if ($base_dir === null || $base_dir === '') {
        $base_dir = dirname($script_name);
    }
    
    $base_dir = str_replace('\\', '/', $base_dir);
    $base_dir = rtrim($base_dir, '/');
    
    if (empty($base_dir)) {
        $base_dir = ''; 
    }
    
    define('BASE_PATH', $base_dir);
}

// 2. Start Session Safely (Only once)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 3. Require dependencies
// Make sure these files actually exist in C:\xampp\htdocs\hotel_reservation1\config\
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';        // This is your database connection
require_once __DIR__ . '/functions.php'; // This is where log_action() should be