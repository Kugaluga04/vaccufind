<?php
/*
 * searchedPatientByName.php
 * "Search by Name": you may type a first name, a last name, or both.
 *   - only first name typed  -> patients whose FIRST name matches
 *   - only last name typed   -> patients whose LAST name matches
 *   - both typed             -> patients where BOTH columns match
 * "Matches" means the typed text appears anywhere in the name and capital letters do not matter,
 * so "ann" finds Ann, Joanne and Shannon.
 * Expects POST searchByFirstName and searchByLastName.
 */
require 'connect.php';
require_once 'patient_rows.php';

// Read what was typed (empty text when the box was left empty). Spaces at the ends are removed.
$first = isset($_POST["searchByFirstName"]) ? trim($_POST["searchByFirstName"]) : '';
$last  = isset($_POST["searchByLastName"])  ? trim($_POST["searchByLastName"])  : '';

// Nothing typed in either box: ask the user to type something.
if ($first === '' && $last === '') {
    echo "Please enter a first name, a last name, or both";
    exit();
}

// % and _ are "wildcards" in LIKE searches. Put a backslash in front of them so they are treated as normal letters.
function likePattern($text) {
    return '%' . str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), $text) . '%';
}

// Build the WHERE part from only the boxes that were filled in.
$conditions = array();
$values = array();
if ($first !== '') {
    $conditions[] = "firstName LIKE ?";
    $values[] = likePattern($first);
}
if ($last !== '') {
    $conditions[] = "lastName LIKE ?";
    $values[] = likePattern($last);
}
$sql = "SELECT patientID, firstName, lastName, nid, passportNumber FROM patient WHERE " . implode(" AND ", $conditions) . " ORDER BY lastName ASC, firstName ASC";

// Prepared statement: every value is bound as text ("s"), one "s" per condition.
$stmt = $conn->prepare($sql);
$stmt->bind_param(str_repeat("s", count($values)), ...$values);
$stmt->execute();
renderPatientRows($stmt->get_result(), 'on0()', 'No patients match that name'); // on0() = search-results details pop-up

$conn->close();
?>
