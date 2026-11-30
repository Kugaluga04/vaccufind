<?php
/*
 * waitingListTable.php
 * Fills the table on the "Waiting List" panel.
 * Order = priority tag first (1 medical worker ... 5 everyone else), then who joined the list earliest.
 * This is the same order the Schedule Patients pop-up uses.
 */
require 'connect.php';
require_once 'patient_rows.php';

$sql = "SELECT patient.patientID, patient.firstName, patient.lastName, patient.nid, patient.passportNumber
        FROM waiting INNER JOIN patient ON patient.patientID = waiting.patientID
        ORDER BY patient.tag ASC, waiting.dateAdded ASC, waiting.waitingID ASC";
renderPatientRows($conn->query($sql), 'on2()', 'Nobody is on the waiting list'); // on2() = waiting-list details pop-up

$conn->close();
?>
