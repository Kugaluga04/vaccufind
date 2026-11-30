<?php
/*
 * patientInfoTable.php
 * Fills the table on the "Patient List" panel: every registered patient.
 */
require 'connect.php';
require_once 'patient_rows.php';

// All patients, in the order they registered.
$result = $conn->query("SELECT patientID, firstName, lastName, nid, passportNumber FROM patient ORDER BY patientID ASC");
renderPatientRows($result, 'on1()'); // on1() = open the patient-list details pop-up

$conn->close();
?>
