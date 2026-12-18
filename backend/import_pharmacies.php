
<?php

set_time_limit(600);
ini_set("memory_limit", "512M");

require_once "db.php";

echo "<h1>Pharmora - Pharmacy Import</h1>";

if (!function_exists("curl_init")) {
    die("PHP cURL is not enabled. Enable it in XAMPP.");
}

$servers = [
    "https://overpass-api.de/api/interpreter",
    "https://overpass.private.coffee/api/interpreter",
    "https://overpass.kumi.systems/api/interpreter"
];

// Cairo and Giza divided into 4 areas
$areas = [
    [29.50, 30.70, 29.95, 31.35],
    [29.50, 31.35, 29.95, 32.00],
    [29.95, 30.70, 30.40, 31.35],
    [29.95, 31.35, 30.40, 32.00]
];

// Insert pharmacies and update existing OSM records
$sql = "
    INSERT INTO pharmacies
    (
        pharmacy_name,
        address,
        phone,
        latitude,
        longitude,
        osm_type,
        osm_id,
        source
    )
    VALUES (?, ?, ?, ?, ?, ?, ?, 'openstreetmap')

    ON DUPLICATE KEY UPDATE
        pharmacy_name = VALUES(pharmacy_name),
        address = VALUES(address),
        phone = VALUES(phone),
        latitude = VALUES(latitude),
        longitude = VALUES(longitude),
        source = 'openstreetmap'
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Database error: " . htmlspecialchars($conn->error));
}

$total = 0;
$failedAreas = [];
$seen = [];

foreach ($areas as $index => $area) {

    echo "<hr>";
    echo "<h3>Importing area " . ($index + 1) .
         " of " . count($areas) . "...</h3>";

    [$south, $west, $north, $east] = $area;

    $query = "
        [out:json][timeout:60];

        (
            nwr[\"amenity\"=\"pharmacy\"]($south,$west,$north,$east);
            nwr[\"healthcare\"=\"pharmacy\"]($south,$west,$north,$east);
            nwr[\"shop\"=\"chemist\"]($south,$west,$north,$east);
        );

        out center tags;
    ";

    $data = null;
    $lastError = "";

    foreach ($servers as $server) {

        $ch = curl_init($server);

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                "data" => $query
            ]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 20,
            CURLOPT_TIMEOUT => 100,
            CURLOPT_USERAGENT => "Pharmora/1.0",
            CURLOPT_ENCODING => ""
        ]);

        $response = curl_exec($ch);
        $curlError = curl_error($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);

        if ($response === false) {
            $lastError = $curlError;
            continue;
        }

        $decoded = json_decode($response, true);

        if (
            $status === 200 &&
            json_last_error() === JSON_ERROR_NONE &&
            isset($decoded["elements"]) &&
            is_array($decoded["elements"])
        ) {
            $data = $decoded;
            break;
        }

        $lastError = "HTTP " . $status . " - " .
            substr(strip_tags($response), 0, 250);
    }

    if ($data === null) {
        $failedAreas[] = $index + 1;

        echo "<p>Could not import this area: " .
            htmlspecialchars($lastError) . "</p>";

        continue;
    }

    $elements = $data["elements"];

    echo "<p>Records received: " . count($elements) . "</p>";

    $areaImported = 0;

    foreach ($elements as $item) {

        $type = $item["type"] ?? "";
        $osmId = $item["id"] ?? 0;
        $tags = $item["tags"] ?? [];

        $uniqueKey = $type . "_" . $osmId;

        if (
            $type === "" ||
            !$osmId ||
            isset($seen[$uniqueKey])
        ) {
            continue;
        }

        $seen[$uniqueKey] = true;

        // Get coordinates
        if (isset($item["lat"], $item["lon"])) {

            $latitude = (float)$item["lat"];
            $longitude = (float)$item["lon"];

        } elseif (
            isset($item["center"]["lat"], $item["center"]["lon"])
        ) {

            $latitude = (float)$item["center"]["lat"];
            $longitude = (float)$item["center"]["lon"];

        } else {
            continue;
        }

        // Pharmacy name
        $name = trim($tags["name"] ?? "");

        if ($name === "") {
            $name = "Unnamed Pharmacy #" . $osmId;
        }

        // Address
        $addressParts = [];

        foreach ([
            "addr:housenumber",
            "addr:street",
            "addr:suburb",
            "addr:neighbourhood",
            "addr:city"
        ] as $key) {

            if (!empty($tags[$key])) {
                $addressParts[] = $tags[$key];
            }
        }

        $address = count($addressParts) > 0
            ? implode(", ", $addressParts) . ", Egypt"
            : "Address not available, Egypt";

        // Phone
        $phone = $tags["phone"]
            ?? $tags["contact:phone"]
            ?? "";

        $stmt->bind_param(
            "sssddsi",
            $name,
            $address,
            $phone,
            $latitude,
            $longitude,
            $type,
            $osmId
        );

        if ($stmt->execute()) {
            $total++;
            $areaImported++;
        } else {
            echo "<p>Database record error: " .
                htmlspecialchars($stmt->error) . "</p>";
        }
    }

    echo "<p>Records processed in this area: " .
        $areaImported . "</p>";
}

$stmt->close();
$conn->close();

echo "<hr>";
echo "<h2>Import Finished</h2>";

echo "<p>Total records processed: " . $total . "</p>";

if (count($failedAreas) > 0) {

    echo "<p>Areas that could not be imported: " .
        implode(", ", $failedAreas) . "</p>";

    echo "<p>You can retry later. Existing OSM records will not be duplicated.</p>";

} else {

    echo "<p>All " . count($areas) .
        " areas were processed successfully.</p>";
}

echo "<p>Check your pharmacies table in MySQL Workbench.</p>";

?>
