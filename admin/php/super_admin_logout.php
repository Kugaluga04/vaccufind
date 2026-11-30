<?php
/*
 * super_admin_logout.php
 * Logs a super admin out: forgets the super admin details, then runs the normal logout.
 */
session_start();
unset($_SESSION['superAdminFirstName']);
unset($_SESSION['superAdminLastName']);
unset($_SESSION['isSuper']);
include "admin_logout.php"; // forgets the rest and returns to the login page
?>
