<?php
/*
 * enterEssentialWorker.php
 * Receives the "Essential Workers Form". Saves the worker, and if a patient with the same National ID
 * is already registered, upgrades that patient's priority tag to 2 (essential worker).
 * Used by both consoles: enterEssentialWorker_super.php sets $returnPage to the super admin console.
 */

require_once 'auth_guard.php';
require_once 'flash.php';
require_once 'updateInfo.php';

// Which console to go back to. The normal admin console unless the _super file already chose one.
if (!isset($returnPage)) {
    $returnPage = '../admin_console.php';
}
// Only logged-in admins may use this form.
if (!isAdminLoggedIn()) {
    header("Location: ../admin_login.php");
    exit();
}

enterEssentialWorker();

// Checks the form, saves the worker, and sends the user back with a message.
function enterEssentialWorker(){
    global $returnPage;
    $first = isset($_POST["ess_first_Name"]) ? $_POST["ess_first_Name"] : '';
    $last  = isset($_POST["ess_last_Name"])  ? $_POST["ess_last_Name"]  : '';
    $nid   = isset($_POST["ess_natid"])      ? $_POST["ess_natid"]      : '';

    // Each check sends the user back to the form with the matching red message (shown next to the field).
    if (empty($first)) {
        goBack("error", "First Name is required");
    }
    if (strlen($first) < 3 || strlen($first) > 25) {
        goBack("error", "First Name must be between length of 3-25");
    }
    if (empty($last)) {
        goBack("error", "Last Name is required");
    }
    if (strlen($last) < 3 || strlen($last) > 25) {
        goBack("error", "Last Name must be between length of 3-25");
    }
    if (empty($nid)) {
        goBack("error", "National ID is required");
    }

    // All good: clean the text and save.
    $result = insertEssential(modifyInput($first), modifyInput($last), modifyInput($nid));
    if ($result === true) {
        flashSet('essential', 'success', 'Essential worker "' . modifyInput($first) . ' ' . modifyInput($last) . '" was saved.');
    } else {
        flashSet('essential', 'error', 'Essential worker NOT saved. ' . $result);
    }
    header("Location: " . $returnPage . "?panel=essential");
    exit();
}

// Redirects back to the form showing one field message.
function goBack($errorKey, $message) {
    global $returnPage;
    header("Location: " . $returnPage . "?panel=essential&" . $errorKey . "=" . urlencode($message));
    exit();
}

// Cleans text from a form: trims spaces, removes backslashes, makes < > & safe.
function modifyInput($input) {
    $input = stripslashes($input);
    $input = trim($input);
    $input = htmlspecialchars($input);
    return $input;
}

// Saves the worker. Returns true, or a sentence explaining the problem.
function insertEssential($firstNameInsert, $lastNameInsert, $nidInsert){
    require 'connect.php';

    $stmt = $conn->prepare("INSERT INTO essentialworkers (essentialWorkerFirstName, essentialWorkerLastName, nid) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $firstNameInsert, $lastNameInsert, $nidInsert);
    if (!$stmt->execute()) {
        // errno 1062 = duplicate National ID (the nid column is UNIQUE).
        return ($stmt->errno == 1062) ? 'That National ID is already in the essential workers list.' : $stmt->error;
    }

    // If this person is already registered as a patient, raise their priority to tag 2.
    $find = $conn->prepare("SELECT * FROM patient WHERE nid = ? LIMIT 1");
    $find->bind_param("s", $nidInsert);
    $find->execute();
    $patient = $find->get_result()->fetch_assoc();
    // Only upgrade: tag 1 (medical worker) is more urgent than 2 and must stay.
    if ($patient && $patient['tag'] > 2) {
        $patient['tag'] = 2;
        updatePatient($patient);
    }
    $conn->close();
    return true;
}
?>
