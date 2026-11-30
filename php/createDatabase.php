<?php
/*
 * createDatabase.php
 * Run this ONCE (open it in the browser) to build the database:
 *   - creates the 'vaccufind' database (skipped on shared web hosting, where the host makes it for you)
 *   - creates the 8 tables: essentialworkers, medicalworkers, superadminlogin, vaccine, adminlogin, settings, patient, waiting
 *   - adds the 'root' admin (password from config.php) and the three default settings
 * Each create...() function below builds one table. The text after -- in the SQL explains each column.
 * The root password comes from config.php (initial_admin_password).
 * IMPORTANT when going online: set a strong initial_admin_password first, then DELETE this file from the server.
 */
// Stop with a clear message if the private settings file has not been made yet.
if (!file_exists(__DIR__ . '/../config.php')) {
    die("config.php is missing. Copy config.example.php to config.php and fill in your database details.");
}

// The database itself is only created when this runs on your own computer (localhost).
// Web hosts (like InfinityFree) create the database for you in their control panel and do not allow this step,
// so on a real website it is skipped and only the tables below are built, using the login in connect.php.
$siteName = preg_replace('/:\d+$/', '', isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : ''); // address typed in the browser, without the port
$runningOnLocalComputer = in_array($siteName, array('localhost', '127.0.0.1', '[::1]', '::1'));
if ($runningOnLocalComputer) {
    createDatabase();
}
createEssentialWorkersTable();
createMedicalWorkersTable();

createSuperAdminLoginTable();

createVaccineTable();
createAdminLoginTable();
createSettingsTable();
createPatientTable();
createWaitingListTable();
addRootAdmin();

// Creates the vaccufind database itself.
function createDatabase(){
  mysqli_report(MYSQLI_REPORT_OFF);
  $config = require __DIR__ . '/../config.php'; // private settings (copy config.example.php to config.php)
  $servername = $config['db_host'];
  $username = $config['db_user'];
  $password = $config['db_password'];

  // Create connection
  $conn = new mysqli($servername, $username, $password);
  // Check connection
  if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
  }

  // Create database
  $sql = "CREATE DATABASE IF NOT EXISTS vaccufind";
  if ($conn->query($sql) === TRUE) {
    echo "Database created successfully";
    echo "<br>";
  } 
  else{
    echo "Database already exists";
  }

  $conn->close();
}

// Creates essentialworkers (workers who get priority tag 2).
function createEssentialWorkersTable(){
  
  include "connect.php";
  
  // sql to create table
  $sql = "CREATE TABLE IF NOT EXISTS essentialworkers (
  essentialID INT UNSIGNED AUTO_INCREMENT PRIMARY KEY UNIQUE, -- id of essential worker's record
  essentialWorkerFirstName TEXT DEFAULT NULL, -- first name of the essential worker
  essentialWorkerLastName TEXT DEFAULT NULL, -- last name of the essential worker
  nid TEXT UNIQUE NOT NULL -- Barbados nid of essential worker

  )";

  if ($conn->query($sql) === TRUE) {
    echo "Table essentialWorkers created successfully";
    echo "<br>";
  } else {
    echo "Error creating table: " . $conn->error;
    echo "<br>";
  }


  $conn->close();
}

// Creates medicalworkers (workers who get priority tag 1).
function createMedicalWorkersTable(){
  
  include "connect.php";

  // sql to create table
  $sql = "CREATE TABLE IF NOT EXISTS medicalworkers (
  medicalID INT UNSIGNED AUTO_INCREMENT PRIMARY KEY UNIQUE, -- id of medical worker's record
  MedicalWorkerFirstName TEXT DEFAULT '', -- first name of the medical worker
  MedicalWorkerLastName TEXT DEFAULT '', -- last name of the medical worker
  nid TEXT NOT NULL UNIQUE -- Barbados nid of medical worker

  )";

  if ($conn->query($sql) === TRUE) {
    echo "Table medicalWorkers created successfully";
    echo "<br>";
  } else {
    echo "Error creating table: " . $conn->error;
    echo "<br>";
  }

  $conn->close();
}

// Creates patient (every registered patient).
function createPatientTable(){
  
  include "connect.php";

  // sql to create table
  $sql = "CREATE TABLE IF NOT EXISTS patient (
    patientID INT UNSIGNED AUTO_INCREMENT PRIMARY KEY , -- id of patient record in the table 
    firstName TEXT NOT NULL, -- patient's first name
    lastName TEXT NOT NULL, -- patient's last name
    dob DATE, -- patient's date of birth
    streetAddress TEXT, -- patient's address
    phoneNumber TEXT, -- patient's phone number
    email TEXT, -- patient's email address
    tag INT, -- patient's tag given by the system
    country TEXT, -- patient's country
    vaccineGivenID INT UNSIGNED, -- vaccine id assigned to patient by the system
    noOfDosesRemaining INT, -- number of vaccine doses left to be adminsitered to the patient
    appointmentDate DATE, -- patient's next appointment date
    appointmentTime TIME, -- time of day of the patient's next appointment
    medicalConditions TEXT, -- patient's medical conditions (stores multiple medical conditions seperated by a ,)
    allergies TEXT, -- patient's allergies (stores multiple allergies seperated by a ,)
    nid TEXT UNIQUE, -- patient's Barbados national identification number
    passportNumber TEXT UNIQUE, -- patient's passport number
    
    FOREIGN KEY (vaccineGivenID) REFERENCES vaccine(vaccineID)
    );";

  if ($conn->query($sql) === TRUE) {
    echo "Table patient created successfully";
    echo "<br>";
  } else {
    echo "Error creating table: " . $conn->error;
    echo "<br>";
  }

  $conn->close();
}

// Creates superadminlogin (super admin accounts).
function createSuperAdminLoginTable(){
  
  include "connect.php";

  // sql to create table
  $sql = "CREATE TABLE IF NOT EXISTS superadminlogin (
  superAdminID INT UNSIGNED AUTO_INCREMENT PRIMARY KEY UNIQUE, -- id of superAdmin login record
  superAdminFirstName TEXT DEFAULT NULL, -- first name of the super admin
  superAdminLastName TEXT DEFAULT NULL, -- last name of the super admin 
  username TEXT NOT NULL UNIQUE, -- username of super admin
  passwrd TEXT NOT NULL -- password of the account (several accounts may share one)



  )";

  if ($conn->query($sql) === TRUE) {
    echo "Table superAdminLogin created successfully";
    echo "<br>";
  } else {
    echo "Error creating table: " . $conn->error;
    echo "<br>";
  }

  $conn->close();
}
// Creates adminlogin (admin accounts).
function createAdminLoginTable(){
  
  include "connect.php";

  // sql to create table
  $sql = "CREATE TABLE IF NOT EXISTS adminlogin (
  adminID INT UNSIGNED AUTO_INCREMENT PRIMARY KEY UNIQUE, -- id of admin login record
  adminFirstName TEXT DEFAULT NULL, -- first name of the super admin
  adminLastName TEXT DEFAULT NULL, -- last name of the super admin 
  username TEXT NOT NULL UNIQUE, -- username of super admin
  passwrd TEXT NOT NULL -- password of the account (several accounts may share one)



  )";

  if ($conn->query($sql) === TRUE) {
    echo "Table adminLogin created successfully";
    echo "<br>";
  } else {
    echo "Error creating table: " . $conn->error;
    echo "<br>";
  }

  $conn->close();
}
// Creates vaccine (vaccine types and stock).
function createVaccineTable(){
  
  include "connect.php";

  // sql to create table
  $sql = "CREATE TABLE IF NOT EXISTS vaccine (
  vaccineID INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, -- id of vaccine
  vaccineName TEXT NOT NULL UNIQUE, -- name of the vaccine 
  lengthOfTimeBetweenDoses INT DEFAULT 0 NOT NULL, -- length of time required between each dose administered to the patient
  noOfDosesRequired INT DEFAULT 1, -- number of doses the patient must be adminsitered
  medicalConstraints TEXT DEFAULT NULL, -- vaccine should not be administered to any patient with these medical conditions (stores multiple medical conditions seperated by a ,)
  noOfDosesAvailable INT DEFAULT 0 NOT NULL -- number of doses available 

  )";

  if ($conn->query($sql) === TRUE) {
    echo "Table vaccine created successfully";
    echo "<br>";
  } else {
    echo "Error creating table: " . $conn->error;
    echo "<br>";
  }

  $conn->close();
}

// Creates waiting (the waiting list).
function createWaitingListTable(){
  
  include "connect.php";

  // sql to create table
  $sql = "CREATE TABLE IF NOT EXISTS waiting (
  waitingID INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, -- id of record in the waiting list
  patientID INT UNSIGNED NOT NULL UNIQUE ,  -- id of patient from patient table
  dateAdded DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL, -- date when patient was added to the waiting list

  FOREIGN KEY (patientID) REFERENCES patient(patientID) ON DELETE CASCADE
  
  ) ENGINE = InnoDB;";

  if ($conn->query($sql) === TRUE) {
    echo "Table waiting created successfully";
    echo "<br>";
  } else {
    echo "Error creating table: " . $conn->error;
    echo "<br>";
  }

  $conn->close();
}

// Creates settings (name/value pairs set in the Settings panel).
function createSettingsTable(){
  
  include "connect.php";
  
  
  // sql to create table
  $sql = "CREATE TABLE IF NOT EXISTS settings (
  settingName TEXT UNIQUE NOT NULL, -- name of setting
  settingValue INT NOT NULL -- value of setting

  )";

  if ($conn->query($sql) === TRUE) {
    echo "Table settings created successfully";
    echo "<br>";
  } else {
    echo "Error creating table: " . $conn->error;
    echo "<br>";
  }

  $conn->query("INSERT INTO settings (settingName,settingValue) VALUES ('selectFromWaiting','1')");
  $conn->query("INSERT INTO settings (settingName,settingValue) VALUES ('daysUntilAppointment','1')");
  $conn->query("INSERT INTO settings (settingName,settingValue) VALUES ('elderlyAge','65')");

  $conn->close();
}

// Adds the default root admin account (username root, password root) to both login tables. CHANGE THIS PASSWORD when going online.
function addRootAdmin(){
  include "connect.php";
  // The first admin is called root. Its password comes from config.php (initial_admin_password); 'root' if that is not set.
  $config = require __DIR__ . '/../config.php';
  $rootPassword = isset($config['initial_admin_password']) ? $config['initial_admin_password'] : 'root';
  $stmt = $conn->prepare("INSERT INTO superadminlogin (username,passwrd) VALUES ('root',?)");
  $stmt->bind_param("s", $rootPassword);
  $stmt->execute();
  $stmt = $conn->prepare("INSERT INTO adminlogin (username,passwrd) VALUES ('root',?)");
  $stmt->bind_param("s", $rootPassword);
  $stmt->execute();
}


?> 
