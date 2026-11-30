<?php
/*
 * enterEssentialWorker_super.php
 * Same as enterEssentialWorker.php, but sends the user back to the SUPER admin console afterwards.
 */
$returnPage = '../super_admin_console.php'; // tells the shared file where to return to
require 'enterEssentialWorker.php';
?>
