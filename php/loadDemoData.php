<?php
/*
 * loadDemoData.php
 * One-click way to fill the database with FAKE demo data (80 patients, workers, vaccines) or to remove it again.
 *   php/loadDemoData.php               loads demo/demo_data.sql
 *   php/loadDemoData.php?action=clear  runs demo/demo_clear.sql (removes only the demo rows)
 * Only a logged-in SUPER admin may use it. You can also import the .sql files in phpMyAdmin instead.
 *
 * Before running anything it CHECKS that your tables have the columns the demo file uses, and if a statement
 * fails it tells you exactly which one, so you are never left with a vague error.
 */
require_once __DIR__ . '/../admin/php/auth_guard.php'; // isSuperAdminLoggedIn()

// Visitors and normal admins are turned away.
if (!isSuperAdminLoggedIn()) {
    http_response_code(403);
    echo "Only a logged-in super admin can load or clear demo data. <a href='../admin/admin_login.php'>Log in</a>";
    exit();
}

require __DIR__ . '/connect.php'; // $conn = database connection

// Splits an SQL file into single statements. A ; inside quotes ('...') does not end a statement.
function splitSqlStatements($sql) {
    $statements = array();
    $current = '';
    $inQuote = false;
    $length = strlen($sql);
    for ($i = 0; $i < $length; $i++) {
        $char = $sql[$i];
        // Skip whole-line comments that start with -- (only outside quotes).
        if (!$inQuote && $char === '-' && substr($sql, $i, 2) === '--') {
            $end = strpos($sql, "\n", $i);
            $i = ($end === false) ? $length : $end;
            continue;
        }
        if ($char === "'") {
            // '' inside a quoted text is an escaped quote, not the end of the text.
            if ($inQuote && substr($sql, $i, 2) === "''") { $current .= "''"; $i++; continue; }
            $inQuote = !$inQuote;
        }
        if ($char === ';' && !$inQuote) {
            if (trim($current) !== '') { $statements[] = trim($current); }
            $current = '';
        } else {
            $current .= $char;
        }
    }
    if (trim($current) !== '') { $statements[] = trim($current); }
    return $statements;
}

// ---- Check 1: do the tables have the columns the demo file uses? --------------------------------
$needed = array(
    'patient'          => array('firstName','lastName','dob','streetAddress','phoneNumber','email','tag','country','vaccineGivenID','noOfDosesRemaining','appointmentDate','appointmentTime','medicalConditions','allergies','nid','passportNumber'),
    'waiting'          => array('patientID','dateAdded'),
    'vaccine'          => array('vaccineName','lengthOfTimeBetweenDoses','noOfDosesRequired','medicalConstraints','noOfDosesAvailable'),
    'medicalworkers'   => array('MedicalWorkerFirstName','MedicalWorkerLastName','nid'),
    'essentialworkers' => array('essentialWorkerFirstName','essentialWorkerLastName','nid'),
    'adminlogin'       => array('adminFirstName','adminLastName','username','passwrd')
);
$problems = array();
foreach ($needed as $table => $columns) {
    $found = array();
    $result = $conn->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '" . $conn->real_escape_string($table) . "'");
    while ($result && ($row = $result->fetch_assoc())) { $found[] = $row['COLUMN_NAME']; }
    if (count($found) === 0) {
        $problems[] = "Table <b>$table</b> does not exist (run php/createDatabase.php first; table names must be lowercase).";
        continue;
    }
    $missing = array_diff($columns, $found);
    if ($missing) {
        $problems[] = "Table <b>$table</b> is missing column(s): <b>" . htmlspecialchars(implode(', ', $missing)) . "</b>."
                    . ($table === 'patient' && in_array('appointmentTime', $missing) ? " Open <a href='upgradeDatabase.php'>php/upgradeDatabase.php</a> once to add it." : '');
    }
}
if ($problems) {
    echo "<b>Nothing was changed.</b> Your database does not match what the demo file expects:<ul><li>" . implode('</li><li>', $problems) . "</li></ul>";
    exit();
}

// ---- Run the demo file one statement at a time ---------------------------------------------------
$clear = (isset($_GET['action']) && $_GET['action'] === 'clear');
$file  = __DIR__ . '/../demo/' . ($clear ? 'demo_clear.sql' : 'demo_data.sql');
$sql   = file_get_contents($file);
if ($sql === false) {
    die("Could not read " . htmlspecialchars($file));
}

$statements = splitSqlStatements($sql);
$done = 0;
$failed = array();
foreach ($statements as $statement) {
    if ($conn->query($statement) === false) {
        // Remember which statement failed and why (first 160 characters of it).
        $failed[] = "<code>" . htmlspecialchars(substr(preg_replace('/\s+/', ' ', $statement), 0, 160)) . "...</code><br>MySQL says: " . htmlspecialchars($conn->error);
    } else {
        $done++;
    }
}

// ---- Report ---------------------------------------------------------------------------------------
$patients = $conn->query("SELECT COUNT(*) AS n FROM patient")->fetch_assoc()['n'];
$waiting  = $conn->query("SELECT COUNT(*) AS n FROM waiting")->fetch_assoc()['n'];
echo ($clear ? "Demo data removed." : "Demo data loaded.") . " $done statement(s) ran. The database now has $patients patient(s), $waiting waiting.<br>";
if ($failed) {
    echo "<b>" . count($failed) . " statement(s) failed:</b><ul><li>" . implode('</li><li>', array_slice($failed, 0, 5)) . "</li></ul>";
    if (count($failed) > 5) { echo "(only the first 5 are shown)<br>"; }
}
echo "<a href='../admin/super_admin_console.php'>Back to the super admin console</a>";
$conn->close();
?>
