<?php
/*
 * essentialWorkersTable.php
 * Fills the table on the "Essential Workers List" panel (workers entered with the Essential Workers Form).
 */
require 'connect.php';
require_once 'worker_list_helper.php';

renderWorkerRows($conn, 'essentialworkers', 'essentialID', 'essentialWorkerFirstName', 'essentialWorkerLastName');

$conn->close();
?>
