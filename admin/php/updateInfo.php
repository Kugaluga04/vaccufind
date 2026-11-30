<?php
/*
 * updateInfo.php
 * Two helper functions that save changes to the database.
 * Other files load this file with: require 'updateInfo.php';
 *   updatePatient($row)  saves every field of one patient.
 *   updateVaccine($row)  saves the dose count (and details) of one vaccine.
 */

// Saves a whole patient row. $patientUpdate is an array with the same keys as the patient table columns
// (usually the result of "SELECT * FROM patient" with some values changed).
function updatePatient($patientUpdate){
    require 'connect.php'; // gives us $conn (the database connection)

    // Empty text must be saved as NULL, because nid and passportNumber are UNIQUE columns
    // (two patients cannot both have "" as their passport number) and the date/time columns reject "".
    $nid             = (!isset($patientUpdate["nid"]) || $patientUpdate["nid"] === '')                         ? null : $patientUpdate["nid"];
    $passportNumber  = (!isset($patientUpdate["passportNumber"]) || $patientUpdate["passportNumber"] === '')   ? null : $patientUpdate["passportNumber"];
    $appointmentDate = (!isset($patientUpdate["appointmentDate"]) || $patientUpdate["appointmentDate"] === '') ? null : $patientUpdate["appointmentDate"];
    $appointmentTime = (!isset($patientUpdate["appointmentTime"]) || $patientUpdate["appointmentTime"] === '') ? null : $patientUpdate["appointmentTime"];
    $vaccineGivenID  = empty($patientUpdate["vaccineGivenID"]) ? null : $patientUpdate["vaccineGivenID"];

    // A prepared statement: the ? marks are filled in safely by bind_param (this blocks SQL injection).
    $stmt = $conn->prepare("UPDATE patient SET firstName=?, lastName=?, dob=?, streetAddress=?, phoneNumber=?, email=?, tag=?, country=?, vaccineGivenID=?, noOfDosesRemaining=?, appointmentDate=?, appointmentTime=?, medicalConditions=?, allergies=?, nid=?, passportNumber=? WHERE patientID=?");

    // The letters in the first argument give the type of each value: s = text, i = whole number.
    $stmt->bind_param("ssssssisiissssssi",
        $patientUpdate["firstName"], $patientUpdate["lastName"], $patientUpdate["dob"],
        $patientUpdate["streetAddress"], $patientUpdate["phoneNumber"], $patientUpdate["email"],
        $patientUpdate["tag"], $patientUpdate["country"], $vaccineGivenID,
        $patientUpdate["noOfDosesRemaining"], $appointmentDate, $appointmentTime,
        $patientUpdate["medicalConditions"], $patientUpdate["allergies"],
        $nid, $passportNumber, $patientUpdate["patientID"]);

    // Run the update and report the result (the callers ignore this text; it helps when debugging).
    if($stmt->execute()){
        return true;
    }
    error_log("updatePatient failed: " . $stmt->error); // written to the PHP error log, not shown to visitors
    return false;
}

// Saves one vaccine row (including its new number of doses available).
function updateVaccine($vaccineUpdate){
    require 'connect.php';

    // WHERE vaccineID = ? makes sure ONLY this vaccine changes (without it every vaccine would be overwritten).
    $stmt = $conn->prepare("UPDATE vaccine SET vaccineName=?, lengthOfTimeBetweenDoses=?, noOfDosesRequired=?, medicalConstraints=?, noOfDosesAvailable=? WHERE vaccineID=?");
    $stmt->bind_param("siisii",
        $vaccineUpdate["vaccineName"], $vaccineUpdate["lengthOfTimeBetweenDoses"],
        $vaccineUpdate["noOfDosesRequired"], $vaccineUpdate["medicalConstraints"],
        $vaccineUpdate["noOfDosesAvailable"], $vaccineUpdate["vaccineID"]);

    if($stmt->execute()){
        return true;
    }
    error_log("updateVaccine failed: " . $stmt->error);
    return false;
}
?>
