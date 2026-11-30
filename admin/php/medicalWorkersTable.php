<?php
/*
 * medicalWorkersTable.php
 * Fills the table on the "Medical Workers List" panel (workers entered with the Medical Workers Form).
 */
require 'connect.php';
require_once 'worker_list_helper.php';

renderWorkerRows($conn, 'medicalworkers', 'medicalID', 'MedicalWorkerFirstName', 'MedicalWorkerLastName');

$conn->close();
?>
