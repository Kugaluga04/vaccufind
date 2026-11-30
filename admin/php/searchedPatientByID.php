<?php
/*
 * searchedPatientByID.php
 * "Search by ID": shows the one patient whose ID was typed in the search box.
 * Expects POST searchByID.
 */
require 'connect.php';
require_once 'patient_rows.php';

$searchByID = isset($_POST["searchByID"]) ? (int)trim($_POST["searchByID"]) : 0; // (int) makes it a safe whole number

// Prepared statement: the ? is filled in safely.
$stmt = $conn->prepare("SELECT patientID, firstName, lastName, nid, passportNumber FROM patient WHERE patientID = ?");
$stmt->bind_param("i", $searchByID);
$stmt->execute();
renderPatientRows($stmt->get_result(), 'on0()', 'No patient found with that ID'); // on0() = search-results details pop-up

$conn->close();
?>
