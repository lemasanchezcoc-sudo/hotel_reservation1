<?php
// --- NAVIGATION FUNCTIONS ---
if (!function_exists('redirect')) {
    function redirect($url) {
        if (defined('BASE_PATH') && strpos($url, '/') === 0) {
            $url = BASE_PATH . $url;
        }
        header("Location: $url");
        exit();
    }
}

// --- SMART FLASH MESSAGE FUNCTIONS ---
if (!function_exists('set_flash')) {
    function set_flash($key, $message) {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $_SESSION['flash'][$key] = $message;
    }
}

if (!function_exists('get_flash')) {
    function get_flash($key) {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (isset($_SESSION['flash'][$key])) {
            $message = $_SESSION['flash'][$key];
            unset($_SESSION['flash'][$key]);
            return $message;
        }
        return null;
    }
}

/**
 * FIXED: The "Smart" Flash function
 * Call with 2 args to SET: flash('message', 'Saved!')
 * Call with 1 arg to GET:  flash('message')
 */
if (!function_exists('flash')) {
    function flash($key, $message = null) {
        if ($message === null) {
            return get_flash($key);
        }
        set_flash($key, $message);
    }
}

// --- SECURITY & USER FUNCTIONS ---
if (!function_exists('safe_output')) {
    function safe_output($text) {
        return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('current_user')) {
    function current_user() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        return $_SESSION['user'] ?? null;
    }
}

if (!function_exists('require_role')) {
    function require_role($allowed_roles) {
        if (!is_array($allowed_roles)) $allowed_roles = [$allowed_roles];
        $user = current_user();
        if (!$user || !in_array($user['role'], $allowed_roles)) {
            flash('error', 'Access denied.');
            redirect('/auth/login.php');
        }
    }
}