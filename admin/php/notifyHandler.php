<?php
/*
 * notifyHandler.php
 * Builds the list shown in the Notifications Panel: one line per scheduled appointment, soonest first.
 * Example line:  [#12] Jane Doe is scheduled for Mon 30 Nov 2026 at 9:10 AM - Pfizer (dose 1 of 2)
 * The list is rebuilt from the patient table each time, so it is always up to date
 * (for example right after the Schedule Patients pop-up finishes).
 */

require 'connect.php';
date_default_timezone_set('America/Barbados');

// Every patient that has an appointment, with the name of their vaccine. Soonest first.
$sql = "SELECT patient.patientID, patient.firstName, patient.lastName, patient.appointmentDate, patient.appointmentTime,
               patient.noOfDosesRemaining, vaccine.vaccineName, vaccine.noOfDosesRequired
        FROM patient LEFT JOIN vaccine ON patient.vaccineGivenID = vaccine.vaccineID
        WHERE patient.appointmentDate IS NOT NULL
        ORDER BY patient.appointmentDate ASC, patient.appointmentTime ASC, patient.patientID ASC";

$today = date('Y-m-d');

if ($notifyRecords = $conn->query($sql)) {
    if ($notifyRecords->num_rows > 0) {
        while ($w = $notifyRecords->fetch_object()) {
            // Nice date text, and time text only when a time was saved.
            $dateText = date('D j M Y', strtotime($w->appointmentDate));
            $timeText = $w->appointmentTime ? ' at ' . date('g:i A', strtotime($w->appointmentTime)) : '';

            // Which dose is this appointment for? (doses needed - doses remaining + 1)
            $doseText = '';
            if ($w->vaccineName && $w->noOfDosesRequired) {
                $doseNumber = $w->noOfDosesRequired - $w->noOfDosesRemaining + 1;
                $doseText = ' - ' . htmlspecialchars($w->vaccineName) . ' (dose ' . $doseNumber . ' of ' . $w->noOfDosesRequired . ')';
            }

            // A small label so today's and late appointments stand out.
            $label = '';
            if ($w->appointmentDate == $today)      { $label = ' <strong>[TODAY]</strong>'; }
            else if ($w->appointmentDate < $today)  { $label = ' <strong style="color:#b71c1c">[OVERDUE]</strong>'; }

            $name = htmlspecialchars($w->firstName . ' ' . $w->lastName);

            // Clicking the name opens the patient's details pop-up (overlay3).
            echo "<div class='notify_item'>
                    <br><br>
                    <p><a class='patientID' id='$w->patientID' onclick='on3();'>[#$w->patientID] $name</a>
                       is scheduled for $dateText$timeText$doseText$label</p>
                    <br>
                  </div>";
        }
    }
    else {
        echo "No appointments scheduled";
    }
}

$conn->close();
?>
