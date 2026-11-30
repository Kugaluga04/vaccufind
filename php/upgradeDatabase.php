<?php
/*
 * upgradeDatabase.php
 * Run this ONCE (open it in the browser) if you created your database BEFORE the "Schedule Patients" pop-up was added.
 * It adds the missing patient.appointmentTime column so appointments can have a time of day.
 * New databases made by createDatabase.php already have the column, so nothing happens for them.
 * It is safe to run more than once.
 */
require 'connect.php'; // $conn = database connection

// Does the column exist already?
$check = $conn->query("SELECT COUNT(*) AS found FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'patient' AND COLUMN_NAME = 'appointmentTime'");
$found = $check ? (int)$check->fetch_assoc()['found'] : 0;

if ($found > 0) {
    echo "Nothing to do: the appointmentTime column already exists.";
} else if ($conn->query("ALTER TABLE patient ADD COLUMN appointmentTime TIME NULL AFTER appointmentDate")) {
    echo "Done: appointmentTime column added to the patient table.";
} else {
    echo "Error: " . $conn->error;
}
$conn->close();
?>
