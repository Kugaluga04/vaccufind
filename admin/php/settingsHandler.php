<?php
/*
 * settingsHandler.php
 * Saves the three settings from the Settings panel:
 *   selectFromWaiting = default number of patients the Schedule Patients pop-up offers
 *   daysUntil         = default number of days from today for the first appointment date
 *   elderlyAge        = age at which a new patient gets the "elderly" tag (3)
 */
require_once 'auth_guard.php';
require 'connect.php';

// Only logged-in admins may change settings.
if (!isAdminLoggedIn()) {
    echo "Not allowed";
    exit();
}

// The three values must be whole numbers.
$settings = array(
    'selectFromWaiting'    => isset($_POST["selectFromWaiting"]) ? (int)$_POST["selectFromWaiting"] : 1,
    'daysUntilAppointment' => isset($_POST["daysUntil"])         ? (int)$_POST["daysUntil"]         : 1,
    'elderlyAge'           => isset($_POST["elderlyAge"])        ? (int)$_POST["elderlyAge"]        : 65
);

// Save each setting with a prepared statement.
$stmt = $conn->prepare("UPDATE settings SET settingValue = ? WHERE settingName = ?");
foreach ($settings as $name => $value) {
    $text = (string)$value;
    $stmt->bind_param("ss", $text, $name);
    if (!$stmt->execute()) {
        echo "Error saving " . $name . ": " . $stmt->error;
        exit();
    }
}
echo "Settings saved";
$conn->close();
?>
