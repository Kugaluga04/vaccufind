<?php
/*
 * admin_login_validate.php
 * Receives the login form from admin_login.php (fields: username, passwrd).
 *   wrong or missing details -> back to the login page with a red message
 *   normal admin             -> admin_console.php
 *   super admin              -> super_admin_console.php
 */

require_once 'auth_guard.php';               // starts the session
include "connect.php";                       // $conn = database connection
require_once 'super_admin_login_validate.php'; // findSuperAdmin()

// Cleans text from a form (the same cleaning is used when accounts are created, so passwords match).
function validate($data)
{
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}


// ---- Login throttling: after 5 wrong attempts from one address, wait 10 minutes ------------------
// Failed attempts are stored in the login_attempts table (created automatically the first time).
$conn->query("CREATE TABLE IF NOT EXISTS login_attempts (ip VARCHAR(45) NOT NULL, attemptTime DATETIME NOT NULL, INDEX (ip))");
$visitorIp = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'unknown';

// How many wrong attempts did this address make in the last 10 minutes?
function recentFailedAttempts($conn, $ip) {
    $stmt = $conn->prepare("SELECT COUNT(*) AS n FROM login_attempts WHERE ip = ? AND attemptTime > (NOW() - INTERVAL 10 MINUTE)");
    $stmt->bind_param("s", $ip);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return (int)$row['n'];
}

// Only continue when the form was really sent.
if (isset($_POST['username']) && isset($_POST['passwrd']))
{
    $aduser = validate($_POST['username']);
    $adpass = validate($_POST['passwrd']);

    // Both boxes must be filled in.
    if (empty($aduser))
    {
        header("Location: ../admin_login.php?error=Admin Username is required");
        exit();
    }
    if (empty($adpass))
    {
        header("Location: ../admin_login.php?error=Password is required");
        exit();
    }

    // Too many wrong attempts recently: refuse without even checking the password.
    if (recentFailedAttempts($conn, $visitorIp) >= 5)
    {
        header("Location: ../admin_login.php?error=Too many failed attempts. Please wait 10 minutes and try again.");
        exit();
    }

    // Too many wrong attempts recently: refuse without even checking the password.
    if (recentFailedAttempts($conn, $visitorIp) >= 5)
    {
        header("Location: ../admin_login.php?error=Too many failed attempts. Please wait 10 minutes and try again.");
        exit();
    }

    // Look for the account (prepared statement: the ? marks are filled in safely).
    $stmt = $conn->prepare("SELECT * FROM adminlogin WHERE username = ? AND passwrd = ?");
    $stmt->bind_param("ss", $aduser, $adpass);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows === 1)
    {
        $row = $result->fetch_assoc();

        // A correct login clears this address's failed attempts.
        $clear = $conn->prepare("DELETE FROM login_attempts WHERE ip = ?");
        $clear->bind_param("s", $visitorIp);
        $clear->execute();

        // A correct login clears this address's failed attempts.
        $clear = $conn->prepare("DELETE FROM login_attempts WHERE ip = ?");
        $clear->bind_param("s", $visitorIp);
        $clear->execute();

        // Start a fresh session id (protects against session theft) and forget any earlier super admin login.
        session_regenerate_id(true);
        unset($_SESSION['isSuper']);

        // Remember who is logged in.
        $_SESSION['username'] = $row['username'];
        $_SESSION['passwrd'] = $row['passwrd'];
        $_SESSION['adminFirstName'] = $row['adminFirstName'];
        $_SESSION['adminLastName'] = $row['adminLastName'];

        // Is this account also a super admin?
        $super = findSuperAdmin($conn, $aduser, $adpass);
        if ($super !== null)
        {
            $_SESSION['superAdminFirstName'] = $super['superAdminFirstName'];
            $_SESSION['superAdminLastName'] = $super['superAdminLastName'];
            $_SESSION['isSuper'] = true; // this flag is what unlocks the super admin page and its forms
            header("Location: ../super_admin_console.php");
            exit();
        }

        // Normal admin.
        header("Location: ../admin_console.php");
        exit();
    }

    // No account matched: remember this failed attempt (for the throttling above).
    $fail = $conn->prepare("INSERT INTO login_attempts (ip, attemptTime) VALUES (?, NOW())");
    $fail->bind_param("s", $visitorIp);
    $fail->execute();

    header("Location: ../admin_login.php?error=Incorrect Admin Username or Password");
    exit();
}
else
{
    // The form was not sent (someone opened this file directly).
    header("Location: ../admin_login.php");
    exit();
}
