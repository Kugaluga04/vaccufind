<?php
/*
 * account_creator.php
 * Shared code for the "Create Admin" and "Create Super Admin" forms.
 *   create_admin.php        calls createAccount(false)
 *   create_super_admin.php  calls createAccount(true)
 *
 * What happens when a form is sent:
 *   1. Check that a super admin is logged in (nobody else may create accounts).
 *   2. Check every field (length, required, passwords match).
 *   3. Check the username is not already taken.
 *   4. Save the account in the database.
 *   5. Send the user back to the SAME form with a green "created" or red "NOT created" message.
 */

require_once 'auth_guard.php';
require_once 'flash.php';

// Cleans text from a form: removes spaces at the ends, backslashes, and turns < > & into safe text.
// The login pages clean the typed password the same way, so the two always match.
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    return htmlspecialchars($data);
}

// Sends the user back to the console, re-opens the right form, and shows the message.
function finishAccountForm($panel, $type, $message, $old) {
    flashSet($panel, $type, $message, $old);
    header("Location: ../super_admin_console.php?panel=" . $panel);
    exit();
}

// Returns an error sentence, or '' when every field is fine.
function validateAccountFields($first, $last, $user, $pass, $pass2) {
    if ($first === '')                              return 'First Name is required';
    if (strlen($first) < 3 || strlen($first) > 25)  return 'First Name must be between length of 3-25';
    if ($last === '')                               return 'Last Name is required';
    if (strlen($last) < 3 || strlen($last) > 25)    return 'Last Name must be between length of 3-25';
    if ($user === '')                               return 'Username is required';
    if (strlen($user) < 8 || strlen($user) > 30)    return 'Username must be between length of 8-30';
    if ($pass === '')                               return 'Password is required';
    if ($pass2 === '')                              return 'Second Password is required';
    if (strlen($pass) < 8 || strlen($pass) > 15)    return 'Password must be between length of 8-15';
    if ($pass !== $pass2)                           return 'Passwords do not match';
    return '';
}

// Main function. $isSuper = true creates a super admin, false creates a normal admin.
function createAccount($isSuper) {
    // Step 1: only a logged-in super admin may continue.
    requireSuperAdmin();

    // Which form fields and which panel belong to this account type.
    $prefix = $isSuper ? 'super_admin_' : 'admin_';
    $panel  = $isSuper ? 'createSuper'  : 'create';
    $label  = $isSuper ? 'Super admin'  : 'Admin';

    // Read and clean what the user typed.
    $first = cleanInput(isset($_POST[$prefix . 'FirstName']) ? $_POST[$prefix . 'FirstName'] : '');
    $last  = cleanInput(isset($_POST[$prefix . 'LastName'])  ? $_POST[$prefix . 'LastName']  : '');
    $user  = cleanInput(isset($_POST[$prefix . 'Username'])  ? $_POST[$prefix . 'Username']  : '');
    $pass  = cleanInput(isset($_POST[$prefix . 'pass'])      ? $_POST[$prefix . 'pass']      : '');
    $pass2 = cleanInput(isset($_POST[$prefix . 'pass2'])     ? $_POST[$prefix . 'pass2']     : '');

    // Values to put back in the form if something goes wrong (never the passwords).
    $old = array('first' => $first, 'last' => $last, 'user' => $user);

    // Step 2: check the fields.
    $problem = validateAccountFields($first, $last, $user, $pass, $pass2);
    if ($problem !== '') {
        finishAccountForm($panel, 'error', $label . ' account NOT created. ' . $problem . '.', $old);
    }

    require 'connect.php'; // gives us $conn (the database connection)

    // Step 3: is the username already used by any admin or super admin?
    $taken = $conn->prepare("SELECT username FROM adminlogin WHERE username = ?");
    $taken->bind_param("s", $user);
    $taken->execute();
    $taken->store_result();
    if ($taken->num_rows > 0) {
        finishAccountForm($panel, 'error', $label . ' account NOT created. The username "' . $user . '" is already taken. Please choose another one.', $old);
    }
    $taken->close();

    // Step 4: save. A super admin needs a row in BOTH tables (login checks adminlogin first, then superadminlogin).
    // A transaction makes sure both rows are saved, or neither is.
    $conn->begin_transaction();
    $saved = true;

    $stmt = $conn->prepare("INSERT INTO adminlogin (adminFirstName, adminLastName, username, passwrd) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $first, $last, $user, $pass);
    $saved = $stmt->execute();
    $dbError = $stmt->error;
    $stmt->close();

    if ($saved && $isSuper) {
        $stmt = $conn->prepare("INSERT INTO superadminlogin (superAdminFirstName, superAdminLastName, username, passwrd) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $first, $last, $user, $pass);
        $saved = $stmt->execute();
        $dbError = $stmt->error;
        $stmt->close();
    }

    // Step 5: tell the user what happened.
    if ($saved) {
        $conn->commit();
        $conn->close();
        // Success: the form is shown again, empty, with a green message.
        finishAccountForm($panel, 'success', $label . ' account "' . $user . '" was created successfully. They can log in now.', array());
    }

    // Something failed: undo any half-finished save and explain.
    $conn->rollback();
    $conn->close();
    // Older databases made the password column UNIQUE; explain that case in plain words.
    if (stripos($dbError, 'passwrd') !== false) {
        $reason = 'That password is already used by another account. Please choose a different password.';
    } else {
        $reason = 'The database refused the new account (' . $dbError . ').';
    }
    finishAccountForm($panel, 'error', $label . ' account NOT created. ' . $reason, $old);
}
