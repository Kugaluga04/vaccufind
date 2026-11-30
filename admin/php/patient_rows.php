<?php
/*
 * patient_rows.php
 * One shared function that turns database rows into the table rows (<tr>) used by the
 * patient list, the waiting list and both search results.
 * Every cell is a link with class "patientID" and id = the patient's ID.
 * The page's JavaScript sees a click on that link, loads the patient's details (handleOverlayID.php)
 * and the onclick function ($openOverlay, like "on1()") shows the details pop-up.
 */

// $result      = the result of a SELECT with patientID, firstName, lastName, nid, passportNumber
// $openOverlay = the JavaScript call that opens the right pop-up (on0() search, on1() list, on2() waiting)
// $emptyText   = what to print when there are no rows
function renderPatientRows($result, $openOverlay, $emptyText = 'No patient records stored') {
    if (!$result || $result->num_rows === 0) {
        echo $emptyText;
        return;
    }
    while ($p = $result->fetch_object()) {
        $id = (int)$p->patientID;
        // htmlspecialchars stops names containing < or & from breaking the page.
        $cells = array($id, $p->firstName, $p->lastName, $p->nid, $p->passportNumber);
        echo "<tr>";
        foreach ($cells as $cell) {
            echo "<td><a class='patientID' id='$id' onclick='$openOverlay'>" . htmlspecialchars((string)$cell) . "</a></td>";
        }
        echo "</tr>";
    }
}
?>
