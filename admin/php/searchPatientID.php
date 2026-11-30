<?php
/*
 * searchPatientID.php
 * Defines searchPatientID($id): returns one patient's full row (plus the name of their vaccine).
 * Used by handleOverlayID.php to fill the patient details pop-up.
 */
function searchPatientID($id){
    require 'connect.php';
    $id = (int)$id; // make sure it is a whole number (blocks SQL injection)

    // LEFT JOIN: still returns the patient when they have no vaccine yet.
    $result = $conn->query("SELECT patient.*, vaccine.vaccineName FROM patient LEFT JOIN vaccine ON patient.vaccineGivenID = vaccine.vaccineID WHERE patientID = $id");
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    return null; // no patient with that ID
}
?>
