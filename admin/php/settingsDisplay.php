<?php
/*
 * settingsDisplay.php
 * Builds the three input boxes of the Settings panel, filled with the saved values.
 * The page's JavaScript puts this HTML inside the settings form.
 */
require 'connect.php';

// Default values, used only if a setting is missing from the database.
$selectFromWaiting = 1;
$daysUntilAppointment = 1;
$elderlyAge = 65;

// Read the saved settings (one row each: settingName / settingValue).
if ($settings = $conn->query("SELECT settingName, settingValue FROM settings")) {
    while ($s = $settings->fetch_object()) {
        if ($s->settingName == "selectFromWaiting")    { $selectFromWaiting = (int)$s->settingValue; }
        if ($s->settingName == "daysUntilAppointment") { $daysUntilAppointment = (int)$s->settingValue; }
        if ($s->settingName == "elderlyAge")           { $elderlyAge = (int)$s->settingValue; }
    }
}

// Print the three boxes. The ids (selectFromWaiting, daysUntil, elderlyAge) are used by the page's JavaScript.
echo "<div class='col-lg-12 col-md col-sm-12 form-group'>
<label>Number of Patients to Select From Waiting (pre-fills the Schedule Patients pop-up)</label>
<p id='emptySelectFromWaiting'style='color:lightcoral'></p>
<input type='number' id='selectFromWaiting' name='selectFromWaiting' class='form-control' value='$selectFromWaiting' >
<label>Current Value:$selectFromWaiting</label>
</div>
<div class='col-lg-12 col-md col-sm-12 form-group'>
<label>Number of Days Until First Appointment (pre-fills the date in the Schedule Patients pop-up)</label>
<p id='emptyDaysUntil'style='color:lightcoral'></p>
<input type='number' id='daysUntil' name='daysUntil' class='form-control' value='$daysUntilAppointment' >
<label>Current Value:$daysUntilAppointment</label>
</div>
<div class='col-lg-12 col-md col-sm-12 form-group'>
<label>Elderly Age (persons this age or older will be given the elderly tag)</label>
<p id='emptyElderlyAge'style='color:lightcoral'></p>
<input type='number' id='elderlyAge' name='elderlyAge' class='form-control' value='$elderlyAge' >
<label>Current Value:$elderlyAge</label>
</div>";
$conn->close();
?>
