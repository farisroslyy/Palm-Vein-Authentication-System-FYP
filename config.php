<?php
$host     = "localhost";
$user     = "root";        // XAMPP default
$pass     = "";            // XAMPP default (empty)
$dbname   = "manis_medical_center";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
// echo "Database connected successfully"; // you can test with this
?>
