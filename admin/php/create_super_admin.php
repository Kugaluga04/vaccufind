<?php
/*
 * create_super_admin.php
 * Receives the "Create Super Admin" form from the super admin console.
 * All the work is done by createAccount() in account_creator.php.
 */
require_once 'account_creator.php';

// Only run when the form's Create button was pressed.
if (isset($_POST['create_super_admin_btn'])) {
    createAccount(true); // true = super admin (saved in both login tables)
} else {
    // Someone opened this file directly in the browser: send them back.
    header("Location: ../super_admin_console.php");
    exit();
}
