<?php
/*
 * super_admin_login_validate.php
 * A helper used by admin_login_validate.php, right after an admin's password was accepted.
 * It answers: "is this account ALSO a super admin?"
 * (A super admin has a row in BOTH the adminlogin and the superadminlogin tables.)
 */

// Looks for the username + password in the superadminlogin table.
// Returns the super admin's row (array) or null when the account is a normal admin.
function findSuperAdmin($conn, $username, $password) {
    $stmt = $conn->prepare("SELECT * FROM superadminlogin WHERE username = ? AND passwrd = ?");
    $stmt->bind_param("ss", $username, $password);
    $stmt->execute();
    $result = $stmt->get_result();
    // Exactly one matching row means "yes, this is a super admin".
    return ($result && $result->num_rows === 1) ? $result->fetch_assoc() : null;
}
?>
