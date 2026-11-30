<?php
/*
 * completeAppointment.php
 * Called when an admin presses "Complete Appointment" in a patient's details pop-up.
 * One dose has now been given, so:
 *   - if more doses are needed, the next appointment is booked (days between doses, same time of day);
 *   - if that was the last dose, the patient is marked "Vaccinated" and the appointment is cleared.
 * Expects POST id = the patientID.
 */

require_once 'auth_guard.php';
require 'connect.php';
require 'updateInfo.php';
date_default_timezone_set('America/Barbados'); // Barbados time

// Only a logged-in admin may complete appointments.
if (!isAdminLoggedIn() || !isset($_POST['id'])) {
    echo "Not allowed";
    exit();
}

completeAppointment((int)$_POST['id'], $conn);

function completeAppointment($id, $conn){
    // Load the patient.
    $result = $conn->query("SELECT * FROM patient WHERE patientID = $id");
    if (!$result || $result->num_rows === 0) {
        echo "Patient not found";
        return;
    }
    $patient = $result->fetch_assoc();

    // A patient without an appointment has nothing to complete.
    if ($patient['appointmentDate'] === null || $patient['vaccineGivenID'] === null) {
        echo "This patient has no appointment to complete";
        return;
    }

    // One dose has been given.
    $patient['noOfDosesRemaining'] = $patient['noOfDosesRemaining'] - 1;

    if ($patient['noOfDosesRemaining'] > 0) {
        // More doses needed: book the next one after the vaccine's waiting period.
        $vaccineID = (int)$patient['vaccineGivenID'];
        $vaccine = $conn->query("SELECT * FROM vaccine WHERE vaccineID = $vaccineID")->fetch_assoc();
        $daysBetween = (int)$vaccine['lengthOfTimeBetweenDoses'];
        $patient['appointmentDate'] = date('Y-m-d', strtotime($patient['appointmentDate'] . " + $daysBetween days"));
        // appointmentTime stays the same, so the patient keeps their time of day.
    }
    else {
        // Last dose given: patient is fully vaccinated (-1 means "Vaccinated").
        $patient['appointmentDate'] = null;
        $patient['appointmentTime'] = null;
        $patient['noOfDosesRemaining'] = -1;
    }

    updatePatient($patient);
    echo "Appointment completed";
}
?>
