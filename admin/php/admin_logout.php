<?php
/*
 * admin_logout.php
 * Logs an admin out: forgets who they are, then returns to the login page.
 */
session_start();
unset($_SESSION['username']);
unset($_SESSION['passwrd']);
unset($_SESSION['adminFirstName']);
unset($_SESSION['adminLastName']);
unset($_SESSION['isSuper']); // also removes super admin access
header("Location: ../admin_login.php");
exit();
?>
