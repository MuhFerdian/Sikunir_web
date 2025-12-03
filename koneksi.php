<?php

$servername = "127.0.0.1:3306";
$username = "u137138991_sikunir";
$password = "#Sikunir123";
$database = "u137138991_si_kunir";

$conn = new mysqli($servername, $username, $password, $database);

if ($conn->connect_error) {
    die("Koneksi gagal " . $conn->connect_error);   
}else{
}
?>