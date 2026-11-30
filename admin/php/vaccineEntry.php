<?php
/*
 * vaccineEntry.php
 * Receives the "Vaccine Type Form" and saves a new vaccine.
 * Used by both consoles: vaccineEntry_super.php sets $returnPage to the super admin console.
 * Form fields: vacName, dosesRequired, time (days between doses), dosesAvailable, medicalConstraints[] (optional).
 * "Medical constraints" are conditions/allergies that mean a patient must NOT get this vaccine.
 */

require_once 'auth_guard.php';
require_once 'flash.php';

// Which console to go back to. The normal admin console unless the _super file already chose one.
if (!isset($returnPage)) {
    $returnPage = '../admin_console.php';
}
// Only logged-in admins may use this form.
if (!isAdminLoggedIn()) {
    header("Location: ../admin_login.php");
    exit();
}

enterVaccine();

function enterVaccine(){
    global $returnPage;

    // Each required field must be filled in; otherwise go back and show the red message beside the field.
    if (empty($_POST["vacName"]))        { goBack("Vaccine Name is required"); }
    if (empty($_POST["dosesRequired"]))  { goBack("Number of doses is required"); }
    if (empty($_POST["time"]))           { goBack("Length of time is required"); }
    if (empty($_POST["dosesAvailable"])) { goBack("Number of doses available is required"); }

    // Clean the values. The three numbers are turned into whole numbers.
    $name      = modifyInput($_POST["vacName"]);
    $required  = (int)$_POST["dosesRequired"];
    $time      = (int)$_POST["time"];
    $available = (int)$_POST["dosesAvailable"];

    // The selected constraints are joined into one text like "Asthma,Diabetes" (or empty when none were chosen).
    $constraints = !empty($_POST["medicalConstraints"]) ? implode(",", $_POST["medicalConstraints"]) : '';

    $result = insertVaccine($name, $required, $time, $available, $constraints);
    if ($result === true) {
        flashSet('vac', 'success', 'Vaccine "' . $name . '" was saved.');
    } else {
        flashSet('vac', 'error', 'Vaccine NOT saved. ' . $result);
    }
    header("Location: " . $returnPage . "?panel=vac");
    exit();
}

// Redirects back to the form showing one field message.
function goBack($message) {
    global $returnPage;
    header("Location: " . $returnPage . "?panel=vac&error3=" . urlencode($message));
    exit();
}

// Cleans text from a form: trims spaces, removes backslashes, makes < > & safe.
function modifyInput($input) {
    $input = stripslashes($input);
    $input = trim($input);
    $input = htmlspecialchars($input);
    return $input;
}

// Saves the vaccine. Returns true, or a sentence explaining the problem.
function insertVaccine($vacname, $dosesreq, $time, $dosesavailable, $medConst){
    require 'connect.php';

    $stmt = $conn->prepare("INSERT INTO vaccine (vaccineName, lengthOfTimeBetweenDoses, noOfDosesRequired, medicalConstraints, noOfDosesAvailable) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("siisi", $vacname, $time, $dosesreq, $medConst, $dosesavailable);
    if (!$stmt->execute()) {
        // errno 1062 = duplicate: vaccine names must be unique.
        $reason = ($stmt->errno == 1062) ? 'A vaccine with that name already exists.' : $stmt->error;
        $conn->close();
        return $reason;
    }
    $conn->close();
    return true;
}
?>
