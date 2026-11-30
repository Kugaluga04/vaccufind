<?php
/*
 * vaccineInfoTable.php
 * Fills the table on the "Vaccine List" panel: every vaccine type and how many doses are left.
 */
require 'connect.php';

if ($vaccineRecords = $conn->query("SELECT * FROM vaccine ORDER BY vaccineID ASC")) {
    if ($vaccineRecords->num_rows > 0) {
        while ($v = $vaccineRecords->fetch_object()) {
            echo "<tr>
                    <td>" . (int)$v->vaccineID . "</td>
                    <td>" . htmlspecialchars($v->vaccineName) . "</td>
                    <td>" . (int)$v->lengthOfTimeBetweenDoses . "</td>
                    <td>" . (int)$v->noOfDosesRequired . "</td>
                    <td>" . (int)$v->noOfDosesAvailable . "</td>
                    <td style='word-wrap: break-word'>" . htmlspecialchars((string)$v->medicalConstraints) . "</td>
                  </tr>";
        }
    }
    else {
        echo "No vaccine records stored";
    }
}

$conn->close();
?>
