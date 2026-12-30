<?php
// Simple database connection file using mysqli

$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "GlowUp_db";

// Return false instead of throwing an exception on connection error (PHP 8.1+)
mysqli_report(MYSQLI_REPORT_OFF);

// Connect to MySQL database
$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

// Stop and show a clear message if connection fails
if (!$conn) {
    die("Database connection failed. Please make sure MySQL is running in XAMPP and the 'GlowUp_db' database has been imported.");
}

// Use utf8mb4 so special characters display properly
mysqli_set_charset($conn, "utf8mb4");
?>
