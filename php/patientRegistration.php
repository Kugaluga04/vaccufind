<?php
/*
 * patientRegistration.php
 * Receives the patient registration form (registration.php) and saves the new patient.
 *
 * Steps:
 *   1. Check every required field. If one is wrong, go back to the form with a red message.
 *   2. Work out the patient's PRIORITY TAG (1 = most urgent ... 5 = everyone else):
 *        1 medical worker | 2 essential worker | 3 elderly | 4 has a medical condition | 5 everyone else
 *      A patient who fits several groups gets the MOST urgent (lowest) tag.
 *   3. Save the patient and add them to the waiting list.
 *   4. Go to the home page.
 * This file is also loaded by admin/admin_console.php, so it only acts when the form's "submit" button was pressed.
 */

$medicalConditionsArr = array();
$allergiesArr = array();

if(isset($_POST['submit'])){

    // ---- Step 1: required fields (each failed check sends the user back with a message) ----
    // First name: required, 3 to 25 characters.
    if (empty($_POST["firstName"])) {
        header("Location: ../registration.php?error=First Name is required");
        exit();
    }
    else if (strlen($_POST["firstName"]) < 3 || strlen($_POST["firstName"]) > 25 )
    {
        header("Location: ../registration.php?error=First Name must be between length of 3-25");
        exit();
    }
    // Last name: required, 3 to 25 characters.
    else if (empty($_POST["lastName"])) {
        header("Location: ../registration.php?error=Last Name is required");
        exit();
    }
    else if (strlen($_POST["lastName"]) < 3 || strlen($_POST["lastName"]) > 25 )
    {
        header("Location: ../registration.php?error=Last Name must be between length of 3-25");
        exit();
    }
    // At least one of National ID or Passport Number.
    else if (empty($_POST["nid"]) and empty($_POST["passportNumber"])) {
        header("Location: ../registration.php?error=National ID or Passport Number is required");
        exit();
    }
    // Date of birth is required and cannot be in the future.
    else if (empty($_POST["dob"])) {
        header("Location: ../registration.php?error=Date of Birth is required");
        exit();
    }
    else if (strtotime($_POST["dob"]) === false || $_POST["dob"] > date("Y-m-d")) {
        header("Location: ../registration.php?error=Date of Birth must be a date in the past");
        exit();
    }
    // At least one of phone number or email.
    else if (empty($_POST["phoneNumber"]) and empty($_POST["email"])) {
        header("Location: ../registration.php?error=Phone Number or Email is required");
        exit();
    }
    // Street address and country are required.
    else if (empty($_POST["streetAddress"])) {
        header("Location: ../registration.php?error=Street Address is required");
        exit();
    }
    else if (empty($_POST["country"])) {
        header("Location: ../registration.php?error=Country is required");
        exit();
    }
    else {
        // All fields are fine: clean the text. (isset checks stop "undefined" warnings for optional fields.)
        $firstName      = modifyInput($_POST["firstName"]);
        $lastName       = modifyInput($_POST["lastName"]);
        $country        = modifyInput($_POST["country"]);
        $phoneNumber    = modifyInput(isset($_POST["phoneNumber"]) ? $_POST["phoneNumber"] : '');
        $email          = modifyInput(isset($_POST["email"]) ? $_POST["email"] : '');
        $streetAddress  = modifyInput($_POST["streetAddress"]);
        $nid            = modifyInput(isset($_POST["nid"]) ? $_POST["nid"] : '');
        $passportNumber = modifyInput(isset($_POST["passportNumber"]) ? $_POST["passportNumber"] : '');
        $dob            = modifyInput($_POST["dob"]);

        // The multi-select boxes send arrays; join them into one text like "Asthma, Diabetes" (or NULL when none chosen).
        $medicalConditions = NULL;
        if(!empty($_POST["medicalConditions"])){
            $medicalConditions = modifyInput(implode(", ", $_POST["medicalConditions"]));
        }
        $allergies = NULL;
        if(!empty($_POST["allergies"])){
            $allergies = modifyInput(implode(", ", $_POST["allergies"]));
        }

        // Steps 2 and 3: tag the patient and save.
        insertPatient($firstName, $lastName, $dob, $streetAddress, $phoneNumber, $email, $country, $medicalConditions, $allergies, $nid, $passportNumber);
    }

    // Step 4: go to the home page.
    header("location: ../index.html");
    exit();
}

// Cleans text from a form: trims spaces, removes backslashes, and turns < > & into safe text.
function modifyInput($input) {
    $input = stripslashes($input); // removes / and \ from the input
    $input = trim($input);         // removes whitespace from the ends
    $input = htmlspecialchars($input); // stops people from typing HTML into the form
    return $input;
}

// Works out the priority tag and saves the patient and their waiting-list entry.
function insertPatient($firstNameInsert, $lastNameInsert, $dobInsert, $streetAddressInsert, $phoneNumberInsert, $emailInsert, $countryInsert, $medicalConditionsInsert, $allergiesInsert, $nidInsert, $passportNumberInsert){
    include __DIR__ . "/connect.php"; // $conn = database connection

    // The age that counts as "elderly" comes from the Settings panel (65 if the setting is missing).
    $elderlyAge = 65;
    if ($setting = $conn->query("SELECT settingValue FROM settings WHERE settingName = 'elderlyAge'")) {
        if ($row = $setting->fetch_assoc()) {
            $elderlyAge = (int)$row['settingValue'];
        }
    }

    // Calculate the patient's age in years.
    $diff = date_diff(date_create($dobInsert), date_create(date("Y/m/d")));
    $age = (int)$diff->format('%y');

    // Collect every tag that applies, then keep the lowest (most urgent). Everyone starts at 5.
    $tags = array(5);

    // Tag 1: the National ID is on the medical workers list.
    if (!empty($nidInsert)) {
        $stmt = $conn->prepare("SELECT 1 FROM medicalworkers WHERE nid = ?");
        $stmt->bind_param("s", $nidInsert);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) { $tags[] = 1; }

        // Tag 2: the National ID is on the essential workers list.
        $stmt = $conn->prepare("SELECT 1 FROM essentialworkers WHERE nid = ?");
        $stmt->bind_param("s", $nidInsert);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) { $tags[] = 2; }
    }
    // Tag 3: old enough to be "elderly".
    if ($age >= $elderlyAge) { $tags[] = 3; }
    // Tag 4: has at least one medical condition.
    if ($medicalConditionsInsert != NULL) { $tags[] = 4; }
    $tagInsert = min($tags);

    // An empty National ID or Passport Number is saved as NULL (these columns are UNIQUE, and "" would clash).
    $nidSave      = empty($nidInsert) ? NULL : $nidInsert;
    $passportSave = empty($passportNumberInsert) ? NULL : $passportNumberInsert;

    // Save the patient (prepared statement: the ? marks are filled in safely).
    $stmt = $conn->prepare("INSERT INTO patient (firstName, lastName, dob, streetAddress, phoneNumber, email, country, medicalConditions, allergies, nid, passportNumber, tag) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssssssssi", $firstNameInsert, $lastNameInsert, $dobInsert, $streetAddressInsert, $phoneNumberInsert, $emailInsert, $countryInsert, $medicalConditionsInsert, $allergiesInsert, $nidSave, $passportSave, $tagInsert);
    if (!$stmt->execute()) {
        // Most likely the National ID or Passport Number is already registered.
        header("Location: ../registration.php?error=Patient has already registered");
        exit();
    }
    $newPatientID = $conn->insert_id; // the ID the database just gave this patient

    // Put the new patient on the waiting list.
    $stmt = $conn->prepare("INSERT INTO waiting (patientID) VALUES (?)");
    $stmt->bind_param("i", $newPatientID);
    $stmt->execute();

    $conn->close();
}

?>
