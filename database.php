<?php
$secretsFile = __DIR__ . '/api/secrets.php';
$secrets = file_exists($secretsFile) ? require $secretsFile : [];

$servername = $secrets['db_host'] ?? "localhost";
$username = $secrets['db_user'] ?? "root";
$password = $secrets['db_pass'] ?? "";
$dbname = $secrets['db_name'] ?? "techaid2";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);
// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
