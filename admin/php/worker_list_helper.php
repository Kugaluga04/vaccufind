<?php
/*
 * worker_list_helper.php
 * Shared code for the "Medical Workers List" and "Essential Workers List" panels.
 * Prints one table row per worker, and says whether that worker has registered as a patient
 * (a worker counts as registered when a patient has the same National ID).
 */

// $table = 'medicalworkers' or 'essentialworkers'; the other three are that table's column names.
// These names come from our own code (never from the user), so they are safe to put into the SQL.
function renderWorkerRows($conn, $table, $idColumn, $firstColumn, $lastColumn) {
    $sql = "SELECT w.$idColumn AS workerID, w.$firstColumn AS firstName, w.$lastColumn AS lastName, w.nid, p.patientID
            FROM $table w LEFT JOIN patient p ON p.nid = w.nid
            ORDER BY w.$lastColumn ASC, w.$firstColumn ASC";
    $result = $conn->query($sql);

    if (!$result || $result->num_rows === 0) {
        echo "No workers stored";
        return;
    }
    while ($w = $result->fetch_object()) {
        $registered = $w->patientID ? 'Yes (patient #' . (int)$w->patientID . ')' : 'No';
        echo "<tr>
                <td>" . (int)$w->workerID . "</td>
                <td>" . htmlspecialchars((string)$w->firstName) . "</td>
                <td>" . htmlspecialchars((string)$w->lastName) . "</td>
                <td>" . htmlspecialchars((string)$w->nid) . "</td>
                <td>$registered</td>
              </tr>";
    }
}
?>
