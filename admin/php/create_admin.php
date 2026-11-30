<?php
/*
 * create_admin.php
 * Receives the "Create Admin" form from the super admin console.
 * All the work is done by createAccount() in account_creator.php.
 */
require_once 'account_creator.php';

// Only run when the form's Create button was pressed.
if (isset($_POST['create_admin_btn'])) {
    createAccount(false); // false = normal admin
} else {
    // Someone opened this file directly in the browser: send them back.
    header("Location: ../super_admin_console.php");
    exit();
}
