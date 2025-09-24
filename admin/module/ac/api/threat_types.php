<?php
// api/threat_types.php
header("Content-Type: application/json");

// Connect to AC DB
$conn = new mysqli("localhost", "root", "", "ecsdatabase", 3306);

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["error" => "DB connection failed"]);
    exit;
}

$result = $conn->query("SELECT * FROM threat_types");
$threatTypes = [];

while ($row = $result->fetch_assoc()) {
    $threatTypes[] = $row;
}

echo json_encode($threatTypes);
?>
