<?php
/*
 * handleOverlayID.php
 * Builds the HTML shown inside the "Patient Details" pop-up.
 * Called by the console page's JavaScript when a name/ID cell is clicked. Expects POST id = patientID.
 */
require 'connect.php';
require 'searchPatientID.php';
date_default_timezone_set('America/Barbados');

// Load the patient (null when the ID does not exist).
$patient = searchPatientID(isset($_POST['id']) ? $_POST['id'] : 0);
if ($patient === null) {
    echo "<p>Patient not found.</p>";
    exit();
}

// Shows "NIL" when a value is empty, and makes the text safe to print in the page.
function orNil($value) {
    return ($value === null || $value === '') ? 'NIL' : htmlspecialchars((string)$value);
}

// ---- Prepare each value that is shown --------------------------------------------------------
$id        = (int)$patient['patientID'];
$firstName = htmlspecialchars($patient['firstName']);
$lastName  = htmlspecialchars($patient['lastName']);
$nid       = orNil($patient['nid']);
$passport  = orNil($patient['passportNumber']);
$dob       = orNil($patient['dob']);
$email     = orNil($patient['email']);
$address   = orNil($patient['streetAddress']);
$country   = orNil($patient['country']);
$conditions = orNil($patient['medicalConditions']);
$allergies  = orNil($patient['allergies']);
$vaccine    = orNil($patient['vaccineName']);

// The priority tag number is turned into words.
$tagNames = array(1 => 'Medical Worker', 2 => 'Essential Worker', 3 => 'Elderly', 4 => 'Medically Compromised', 5 => 'Patient');
$tag = isset($tagNames[$patient['tag']]) ? $tagNames[$patient['tag']] : 'NIL';

// Doses remaining: -1 means fully vaccinated, a number above 0 means doses still to be given, empty means not started.
if ($patient['noOfDosesRemaining'] == -1) {
    $dosesRemaining = 'Vaccinated';
} else if ($patient['noOfDosesRemaining'] > 0) {
    $dosesRemaining = (int)$patient['noOfDosesRemaining'];
} else {
    $dosesRemaining = 'Unvaccinated';
}

// Appointment: date plus time when a time was saved, otherwise NIL.
if ($patient['appointmentDate'] === null || $patient['appointmentDate'] == '0000-00-00') {
    $appointment = 'NIL';
} else {
    $appointment = date('D j M Y', strtotime($patient['appointmentDate']));
    if ($patient['appointmentTime']) {
        $appointment .= ' at ' . date('g:i A', strtotime($patient['appointmentTime']));
    }
}

// The Complete Appointment button only makes sense when the patient HAS an appointment.
$completeButton = '';
if ($patient['appointmentDate'] !== null && $patient['appointmentDate'] != '0000-00-00') {
    $completeButton = "<div class='col-md-auto col-12 mbr-section-btn'>
        <button type='button' name='$id' id='completeAppointment' class='btn btn-black display-4'>Complete Appointment</button>
    </div>
    <br>";
}

// ---- Print the pop-up content -----------------------------------------------------------------
echo "
    <div class=\"col-lg-12 col-md-12 col-sm-12\">
        <h2 style=\"text-align: center;\">
            <strong>$firstName</strong>
            <strong>$lastName</strong>
        </h2>
    </div>

    <br>

    <div>
        <label style=\"float: left;\"><strong>National ID:</strong></label>
        <label style=\"margin-left:4em;\"><strong>Passport Number:</strong></label>
        <label style=\"margin-left:4em;\"><strong>Date of Birth:</strong></label>
        <label style=\"margin-left:4em;\"><strong>Email:</strong></label>

        <br>

        <label><p> $nid</p></label>
        <label><p style=\"margin-left:4em;\">  $passport</p></label>
        <label><p style=\"margin-left:8em;\">  $dob</p></label>
        <label><p style=\"margin-left:4.5em;\">  $email</p></label>
    </div>

    <div>
        <label style=\"float: left;\"><strong>Street Address:</strong></label>
        <label style=\"margin-left:12.5em;\"><strong>Country:</strong></label>

        <br>

        <p style=\"float: left;\">  $address</p>
        <p style=\"margin-left:20em;\">  $country</p>
    </div>

    <div>
        <label><strong>Medical Conditions:</strong></label>
        <p>  $conditions</p>

        <label><strong>Allergies:</strong></label>
        <p>  $allergies</p>
    </div>

    <div>
        <label style=\"float: left;\"><strong>Tag:</strong></label>
        <label style=\"margin-left:5em;\"><strong>Vaccine Given:</strong></label>
        <label style=\"margin-left:10em;\"><strong>Doses Remaining:</strong></label>

        <br>

        <label><p> $tag</p></label>
        <label><p style=\"margin-left:5.5em;\">  $vaccine</p></label>
        <label><p style=\"margin-left:15.5em;\">  $dosesRemaining</p></label>
    </div>

    <div>
        <label><strong>Next Appointment:</strong></label>
        <p>  $appointment</p>
    </div>

    $completeButton

    <div class='col-md-auto col-12 mbr-section-btn'>
        <button type='button' class='btn btn-black display-4' onClick='closeOverlays();'>Close</button>
    </div>";
?>
