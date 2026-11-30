<?php
/*
 * config.example.php  -  TEMPLATE for your private settings. This file is safe to share.
 *
 * HOW TO USE:
 *   1. Copy this file and name the copy  config.php   (same folder as index.html).
 *   2. Put your own values in config.php.
 *   3. NEVER share config.php. It is listed in .gitignore, so Git will not upload it.
 *
 * Every PHP file that talks to the database reads its login from config.php (through php/connect.php
 * and admin/php/connect.php), so this is the only place you need to edit.
 */
return array(
    // --- Database login ----------------------------------------------------------------------
    // On your own computer (XAMPP) leave host as 127.0.0.1 and use the user you created in phpMyAdmin.
    // On a web host, copy all four values from the host's "MySQL Databases" page (the host name is NOT localhost).
    'db_host'     => '127.0.0.1',
    'db_user'     => 'vaccufind',
    'db_password' => 'change-me',
    'db_name'     => 'vaccufind',

    // --- First admin account -----------------------------------------------------------------
    // php/createDatabase.php creates the admin "root" with this password. Choose a strong one
    // (letters and numbers only; avoid & < > quotes) BEFORE you run createDatabase.php on a live site.
    'initial_admin_password' => 'change-me-too',
);
