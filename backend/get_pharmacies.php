
<?php
header("Content-Type: application/json; charset=UTF-8");

require_once "db.php";

$sql = "
    SELECT
        pharmacy_id,
        pharmacy_name,
        address,
        phone,
        latitude,
        longitude
    FROM pharmacies
    WHERE latitude IS NOT NULL
      AND longitude IS NOT NULL
";

$result = $conn->query($sql);

if (!$result) {
    http_response_code(500);
    echo json_encode([
        "error" => "Could not retrieve pharmacies"
    ]);
    exit;
}

$pharmacies = [];

while ($row = $result->fetch_assoc()) {
    $pharmacies[] = $row;
}

echo json_encode($pharmacies, JSON_UNESCAPED_UNICODE);

$conn->close();
?>
