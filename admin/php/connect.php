<?php
    /*
     * connect.php
     * Opens the connection to the MySQL database and stores it in $conn.
     * Every file that talks to the database loads this file first.
     * The login details are NOT written here: they come from config.php (copy config.example.php to config.php).
     */
    mysqli_report(MYSQLI_REPORT_OFF); // PHP 8.1+ throws errors by default; this restores the old behaviour (queries return false on failure)

    // Read the private settings. config.php is not shared on GitHub, so each person makes their own.
    $configFile = __DIR__ . '/../../config.php';
    if (!file_exists($configFile)) {
        die("config.php is missing. Copy config.example.php to config.php and fill in your database details.");
    }
    $config = require $configFile; // returns the settings array

    $servername = $config['db_host'];     // where the database lives (the host's own name when online)
    $username   = $config['db_user'];     // database user name
    $password   = $config['db_password']; // database password
    $dbname     = $config['db_name'];     // database name

    // Connect to the database.
    $conn = new mysqli($servername, $username, $password, $dbname);

    // If the connection failed, stop and show why.
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error . " (check the values in config.php)");
    }
?>
