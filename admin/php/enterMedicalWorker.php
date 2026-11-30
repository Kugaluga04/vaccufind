<?php
/*
 * enterMedicalWorker.php
 * Receives the "Medical Workers Form". Saves the worker, and if a patient with the same National ID
 * is already registered, upgrades that patient's priority tag to 1 (medical worker, the highest priority).
 * Used by both consoles: enterMedicalWorker_super.php sets $returnPage to the super admin console.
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

enterMedicalWorker();

// Checks the form, saves the worker, and sends the user back with a message.
function enterMedicalWorker(){
    global $returnPage;
    $first = isset($_POST["med_first_Name"]) ? $_POST["med_first_Name"] : '';
    $last  = isset($_POST["med_last_Name"])  ? $_POST["med_last_Name"]  : '';
    $nid   = isset($_POST["med_natid"])      ? $_POST["med_natid"]      : '';

    // Each check sends the user back to the form with the matching red message (shown next to the field).
    if (empty($first)) {
        goBack("error2", "First Name is required");
    }
    if (strlen($first) < 3 || strlen($first) > 25) {
        goBack("error2", "First Name must be between length of 3-25");
    }
    if (empty($last)) {
        goBack("error2", "Last Name is required");
    }
    if (strlen($last) < 3 || strlen($last) > 25) {
        goBack("error2", "Last Name must be between length of 3-25");
    }
    if (empty($nid)) {
        goBack("error2", "National ID is required");
    }

    // All good: clean the text and save.
    $result = insertMedical(modifyInput($first), modifyInput($last), modifyInput($nid));
    if ($result === true) {
        flashSet('medical', 'success', 'Medical worker "' . modifyInput($first) . ' ' . modifyInput($last) . '" was saved.');
    } else {
        flashSet('medical', 'error', 'Medical worker NOT saved. ' . $result);
    }
    header("Location: " . $returnPage . "?panel=medical");
    exit();
}

// Redirects back to the form showing one field message.
function goBack($errorKey, $message) {
    global $returnPage;
    header("Location: " . $returnPage . "?panel=medical&" . $errorKey . "=" . urlencode($message));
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
function insertMedical($firstNameInsert, $lastNameInsert, $nidInsert){
    require 'connect.php';

    $stmt = $conn->prepare("INSERT INTO medicalworkers (MedicalWorkerFirstName, MedicalWorkerLastName, nid) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $firstNameInsert, $lastNameInsert, $nidInsert);
    if (!$stmt->execute()) {
        // errno 1062 = duplicate National ID (the nid column is UNIQUE).
        return ($stmt->errno == 1062) ? 'That National ID is already in the medical workers list.' : $stmt->error;
    }

    // If this person is already registered as a patient, raise their priority to tag 1.
    $find = $conn->prepare("SELECT * FROM patient WHERE nid = ? LIMIT 1");
    $find->bind_param("s", $nidInsert);
    $find->execute();
    $patient = $find->get_result()->fetch_assoc();
    if ($patient && $patient['tag'] > 1) {
        $patient['tag'] = 1;
        updatePatient($patient);
    }
    $conn->close();
    return true;
}
?>
