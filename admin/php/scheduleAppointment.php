<?php
/*
 * scheduleAppointment.php
 * Called by the "Schedule Patients" pop-up on the waiting list (see scheduleModal.php).
 * It books appointments for the patients at the top of the waiting list and answers with JSON
 * (a machine-readable summary) that the pop-up displays.
 *
 * Form values it expects (POST):
 *   appointmentDate = the day of the vaccinations, like 2026-12-01
 *   appointmentTime = the time of the FIRST appointment, like 09:00
 *   count           = how many patients to schedule
 *   interval        = minutes between one patient and the next
 *
 * For each patient, from the top of the waiting list (lowest tag number first, then earliest sign-up):
 *   1. find a vaccine with enough doses that does not clash with the patient's conditions or allergies
 *   2. take the doses from that vaccine
 *   3. save the vaccine, date and time on the patient
 *   4. remove the patient from the waiting list
 * Patients for whom no suitable vaccine exists are skipped and reported, and stay on the waiting list.
 */

require_once 'auth_guard.php';
require 'connect.php';       // $conn = database connection
require 'updateInfo.php';    // updatePatient() and updateVaccine()

header('Content-Type: application/json');
date_default_timezone_set('America/Barbados'); // all dates and times use Barbados time

// Sends the JSON answer and stops the script.
function reply($success, $message, $scheduled = array(), $skipped = array()) {
    echo json_encode(array('success' => $success, 'message' => $message, 'scheduled' => $scheduled, 'skipped' => $skipped));
    exit();
}

// ---- 1. Safety checks -------------------------------------------------------------------------
if (!isAdminLoggedIn()) {
    reply(false, 'You must be logged in as an admin to schedule patients.');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    reply(false, 'This page only accepts the scheduling form.');
}

// ---- 2. Read and check the form ---------------------------------------------------------------
$date     = isset($_POST['appointmentDate']) ? trim($_POST['appointmentDate']) : '';
$time     = isset($_POST['appointmentTime']) ? trim($_POST['appointmentTime']) : '';
$count    = isset($_POST['count'])    ? (int)$_POST['count']    : 0;
$interval = isset($_POST['interval']) ? (int)$_POST['interval'] : 0;

// The date must look like YYYY-MM-DD and be a real calendar day.
$dateObject = DateTime::createFromFormat('Y-m-d', $date);
if (!$dateObject || $dateObject->format('Y-m-d') !== $date) {
    reply(false, 'Please choose a valid appointment date.');
}
if ($date < date('Y-m-d')) {
    reply(false, 'The appointment date cannot be in the past.');
}
// The time must look like HH:MM.
if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) {
    reply(false, 'Please choose a valid appointment time.');
}
if ($count < 1 || $count > 500) {
    reply(false, 'Number of patients must be between 1 and 500.');
}
if ($interval < 1 || $interval > 240) {
    reply(false, 'Minutes between patients must be between 1 and 240.');
}

// ---- 3. Schedule the patients ----------------------------------------------------------------
// The waiting list, highest priority first. waitingID is kept so we can remove the patient afterwards.
$waitingList = $conn->query("SELECT patient.*, waiting.waitingID FROM waiting INNER JOIN patient ON patient.patientID = waiting.patientID ORDER BY patient.tag ASC, waiting.dateAdded ASC, waiting.waitingID ASC");
if (!$waitingList || $waitingList->num_rows === 0) {
    reply(false, 'The waiting list is empty, so there is nobody to schedule.');
}

$scheduled = array(); // patients that got an appointment
$skipped   = array(); // patients that could not be scheduled, with the reason
$slot      = 0;       // 0 for the first patient, 1 for the second, ... (decides each patient's time)

while (($patient = $waitingList->fetch_assoc()) && count($scheduled) < $count) {
    // Find a suitable vaccine (or false when none is available).
    $vaccine = selectAppropiateVaccine($conn, $patient['medicalConditions'], $patient['allergies']);
    $fullName = $patient['firstName'] . ' ' . $patient['lastName'];

    if ($vaccine === false) {
        $skipped[] = array('patientID' => $patient['patientID'], 'name' => $fullName,
                           'reason' => 'No suitable vaccine with enough doses available');
        continue; // try the next patient on the list
    }

    // This patient's appointment = chosen date and time + (slot x interval) minutes.
    $appointment = new DateTime($date . ' ' . $time);
    $appointment->modify('+' . ($slot * $interval) . ' minutes');
    $slot++;

    // Take the doses this patient needs out of the vaccine stock and save the vaccine.
    $vaccine['noOfDosesAvailable'] = $vaccine['noOfDosesAvailable'] - $vaccine['noOfDosesRequired'];
    updateVaccine($vaccine);

    // Save the vaccine, number of doses, date and time on the patient.
    $patient['vaccineGivenID']      = $vaccine['vaccineID'];
    $patient['noOfDosesRemaining']  = $vaccine['noOfDosesRequired'];
    $patient['appointmentDate']     = $appointment->format('Y-m-d');
    $patient['appointmentTime']     = $appointment->format('H:i:s');
    updatePatient($patient);

    // The patient is no longer waiting.
    $conn->query("DELETE FROM waiting WHERE waitingID = " . (int)$patient['waitingID']);

    $scheduled[] = array(
        'patientID' => $patient['patientID'],
        'name'      => $fullName,
        'vaccine'   => $vaccine['vaccineName'],
        'date'      => $appointment->format('D j M Y'),
        'time'      => $appointment->format('g:i A')
    );
}

// ---- 4. Answer --------------------------------------------------------------------------------
if (count($scheduled) === 0) {
    reply(false, 'No patients could be scheduled. Check that there are vaccines with enough doses.', array(), $skipped);
}
reply(true, count($scheduled) . ' patient(s) scheduled.', $scheduled, $skipped);


/*
 * Finds the first vaccine that:
 *   - has at least as many doses available as one patient needs, and
 *   - has no "medical constraint" that matches one of the patient's medical conditions or allergies.
 * Returns the vaccine row (array) or false when none fits.
 */
function selectAppropiateVaccine($conn, $medicalConditions, $allergies) {
    // Turn "Asthma, Diabetes" into ['asthma', 'diabetes'] (lower case, no spaces, no empty items).
    $patientProblems = splitList($medicalConditions . ',' . $allergies);

    $vaccines = $conn->query("SELECT * FROM vaccine ORDER BY vaccineID ASC");
    if (!$vaccines) {
        return false;
    }
    while ($vaccine = $vaccines->fetch_assoc()) {
        // Not enough doses left for one patient: try the next vaccine.
        if ($vaccine['noOfDosesAvailable'] < $vaccine['noOfDosesRequired']) {
            continue;
        }
        // Does any of the vaccine's constraints match the patient's conditions or allergies?
        $constraints = splitList($vaccine['medicalConstraints']);
        if (count(array_intersect($constraints, $patientProblems)) === 0) {
            return $vaccine; // safe and in stock
        }
    }
    return false;
}

// Splits "A, B,C" into array('a','b','c'): lower case, trimmed, empty items removed.
function splitList($text) {
    $items = array();
    foreach (explode(',', (string)$text) as $item) {
        $item = strtolower(trim($item));
        if ($item !== '' && $item !== 'none') { // empty or the word None means no condition
            $items[] = $item;
        }
    }
    return $items;
}
?>
