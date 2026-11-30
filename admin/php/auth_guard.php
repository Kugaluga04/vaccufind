<?php
/*
 * auth_guard.php
 * Small helper functions that answer one question: "who is logged in?"
 * Include this file (require_once 'auth_guard.php';) in any page or handler that must be protected.
 */

// Start the session if the calling page has not already started it.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Returns true when ANY admin (normal or super) is logged in.
function isAdminLoggedIn() {
    return !empty($_SESSION['username']) && !empty($_SESSION['passwrd']);
}

// Returns true only when a SUPER admin is logged in.
// 'isSuper' is set to true by super_admin_login_validate.php after the super admin password check passes.
function isSuperAdminLoggedIn() {
    return isAdminLoggedIn() && !empty($_SESSION['isSuper']);
}

// Stops the page and sends the visitor away unless a super admin is logged in.
// $where is the page to send a normal admin to (it shows a "no permission" message).
function requireSuperAdmin($where = '../admin_console.php?denied=1') {
    if (!isSuperAdminLoggedIn()) {
        header("Location: " . $where);
        exit();
    }
}
