
<?php
session_start();
require_once "../../backend/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "customer") {
    header("Location: ../index.html");
    exit();
}

$conn->set_charset("utf8mb4");

$medicineName = trim($_GET["medicine"] ?? "");
$latitude = isset($_GET["latitude"]) && $_GET["latitude"] !== ""
    ? (float) $_GET["latitude"] : null;
$longitude = isset($_GET["longitude"]) && $_GET["longitude"] !== ""
    ? (float) $_GET["longitude"] : null;

$medicine = null;
$pharmacies = [];
$error = "";

if ($medicineName !== "") {
    $stmt = $conn->prepare("
        SELECT medicine_id, medicine_name, strength, dosage_form
        FROM medicines
        WHERE medicine_name LIKE ?
        LIMIT 1
    ");

    $search = "%" . $medicineName . "%";
    $stmt->bind_param("s", $search);
    $stmt->execute();

    $result = $stmt->get_result();
    $medicine = $result->fetch_assoc();
    $stmt->close();

    if (!$medicine) {
        $error = "Medicine not found. Please try another name.";
    }
}

if ($latitude !== null && $longitude !== null
    && $latitude >= -90 && $latitude <= 90
    && $longitude >= -180 && $longitude <= 180) {

    $sql = "
        SELECT
            pharmacy_id,
            pharmacy_name,
            address,
            phone,
            latitude,
            longitude,
            (
                6371 * ACOS(
                    LEAST(1, GREATEST(-1,
                        COS(RADIANS(?)) *
                        COS(RADIANS(latitude)) *
                        COS(RADIANS(longitude) - RADIANS(?)) +
                        SIN(RADIANS(?)) *
                        SIN(RADIANS(latitude))
                    ))
                )
            ) AS distance_km
        FROM pharmacies
        WHERE latitude IS NOT NULL
          AND longitude IS NOT NULL
        ORDER BY distance_km ASC
        LIMIT 30
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ddd", $latitude, $longitude, $latitude);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $pharmacies[] = $row;
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pharmora - Customer Dashboard</title>

    <link rel="stylesheet" href="../css/style.css">

    <link rel="stylesheet"
          href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

    <style>
        body {
            margin: 0;
            background: #236b57;
            font-family: Arial, sans-serif;
        }

        .customer-page {
            width: 90%;
            max-width: 1050px;
            margin: 30px auto;
            padding: 30px;
            box-sizing: border-box;
            background: transparent;
            border: 3px solid #a8d8c5;
            border-radius: 25px;
            min-height: 100vh;
            box-shadow: 0 0 25px rgba(0,0,0,0.15);
        }

        .dashboard-header {
            padding: 10px 15px 20px;
            margin-bottom: 15px;
        }

        .dashboard-header h1 {
            color: white;
            font-size: 38px;
            margin: 0 0 8px;
        }

        .dashboard-header h2 {
            color: white;
            margin: 0 0 8px;
        }

        .dashboard-header p {
            color: #e4f5ed;
            font-size: 17px;
        }

        .dashboard-card {
            background: rgba(255,255,255,0.08);
            border: 1px solid #a8d8c5;
            color: white;
            padding: 24px;
            border-radius: 18px;
            margin-bottom: 22px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.12);
        }

        .dashboard-card h2 {
            color: white;
            margin-top: 0;
        }

        .dashboard-card h3 {
            color: #d8f5e8;
        }

        .dashboard-card p,
        .dashboard-card strong {
            color: white;
        }

        .search-form {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .search-form input {
            flex: 1;
            min-width: 200px;
            padding: 14px;
            border: 2px solid #a8d8c5;
            border-radius: 9px;
            background: white;
            color: #164b3b;
            font-size: 15px;
            box-sizing: border-box;
        }

        .search-form button,
        .location-button {
            background: #16845d;
            color: white;
            border: none;
            padding: 13px 20px;
            border-radius: 9px;
            cursor: pointer;
            font-weight: bold;
            font-size: 14px;
        }

        .search-form button:hover,
        .location-button:hover {
            background: #0e6446;
        }

        .location-button {
            margin-top: 15px;
        }

        .pharmacy-card {
            cursor: pointer;
            border-left: 5px solid #9be0c1;
            transition: 0.2s;
            background: rgba(255,255,255,0.10);
        }

        .pharmacy-card:hover {
            background: rgba(255,255,255,0.18);
            transform: translateY(-3px);
        }

        .pharmacy-card h3 {
            color: #c4f2dc;
            margin-top: 0;
        }

        .pharmora-map-section h2 {
            color: white;
        }

        #map {
            width: 100%;
            height: 450px;
            border: 3px solid #a8d8c5;
            border-radius: 16px;
            overflow: hidden;
            z-index: 1;
        }

        .message {
            padding: 15px;
            background: #fff0ed;
            color: #a52a2a;
            border-radius: 9px;
            margin-bottom: 20px;
        }

        .empty-message {
            color: #e4f5ed;
        }

        /* Leaflet popup: keep its text visible on white background */
        .leaflet-popup-content-wrapper {
            background: #ffffff !important;
            border-radius: 12px !important;
        }

        .leaflet-popup-content {
            color: #263b34 !important;
            font-size: 14px !important;
            line-height: 1.6 !important;
            min-width: 180px;
        }

        .leaflet-popup-content strong {
            color: #16845d !important;
            display: block;
            font-size: 16px;
        }

        .leaflet-popup-content p {
            color: #333333 !important;
            margin: 6px 0 !important;
        }

        .leaflet-popup-content-wrapper * {
            color: #333333;
        }

        .leaflet-popup-content-wrapper strong {
            color: #16845d !important;
        }

        .leaflet-popup-close-button {
            color: #164b3b !important;
        }

        @media (max-width: 600px) {
            .customer-page {
                width: 94%;
                margin: 15px auto;
                padding: 15px;
            }

            .dashboard-card {
                padding: 17px;
            }

            .search-form {
                flex-direction: column;
            }

            .search-form input,
            .search-form button {
                width: 100%;
            }

            #map {
                height: 350px;
            }
        }
    </style>
</head>

<body>

<div class="customer-page">

    <header class="dashboard-header">
        <h1>Pharmora</h1>

        <h2>
            Welcome,
            <?php echo htmlspecialchars($_SESSION["full_name"] ?? "Customer"); ?>!
        </h2>

        <p>Your health, organized in one place.</p>
    </header>

    <section class="dashboard-card">

        <h2>Customer Dashboard</h2>
        <h3>Find Your Medicine</h3>

        <form method="GET" class="search-form" id="medicineSearchForm">

            <input
                type="text"
                name="medicine"
                id="medicineInput"
                placeholder="Enter medicine name..."
                value="<?php echo htmlspecialchars($medicineName); ?>"
            >

            <input type="hidden" name="latitude" id="latitude"
                   value="<?php echo htmlspecialchars($_GET["latitude"] ?? ""); ?>">

            <input type="hidden" name="longitude" id="longitude"
                   value="<?php echo htmlspecialchars($_GET["longitude"] ?? ""); ?>">

            <button type="submit">Search Medicine</button>
        </form>

        <button type="button"
                class="location-button"
                onclick="findNearbyPharmacies()">
            Find My Location
        </button>

    </section>

    <?php if ($error !== ""): ?>
        <div class="message">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <?php if ($medicine): ?>
        <section class="dashboard-card">
            <h2>Medicine Information</h2>

            <h3><?php echo htmlspecialchars($medicine["medicine_name"]); ?></h3>

            <p>
                <strong>Strength:</strong>
                <?php echo htmlspecialchars($medicine["strength"] ?? "Not available"); ?>
            </p>

            <p>
                <strong>Dosage Form:</strong>
                <?php echo htmlspecialchars($medicine["dosage_form"] ?? "Not available"); ?>
            </p>
        </section>
    <?php endif; ?>

    <section class="dashboard-card">

        <h2>Nearby Pharmacies</h2>

        <?php if ($latitude !== null && $longitude !== null): ?>

            <?php if (count($pharmacies) > 0): ?>

                <p>Pharmacies nearest to your current location:</p>

                <?php foreach ($pharmacies as $row): ?>

                    <div
                        class="dashboard-card pharmacy-card"
                        onclick="focusPharmacy(<?php echo (int)$row["pharmacy_id"]; ?>)"
                        role="button"
                        tabindex="0"
                        onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();focusPharmacy(<?php echo (int)$row["pharmacy_id"]; ?>);}"
                    >

                        <h3>
                            <?php echo htmlspecialchars($row["pharmacy_name"]); ?>
                        </h3>

                        <p>
                            <strong>Address:</strong>
                            <?php echo htmlspecialchars($row["address"] ?? "Not available"); ?>
                        </p>

                        <p>
                            <strong>Phone:</strong>
                            <?php echo htmlspecialchars($row["phone"] ?: "Not available"); ?>
                        </p>

                        <p>
                            <strong>Distance:</strong>
                            <?php echo number_format((float)$row["distance_km"], 2); ?> km
                        </p>

                        <p>Click to show this pharmacy on the map.</p>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <p class="empty-message">
                    No pharmacies with location data were found.
                </p>

            <?php endif; ?>

        <?php else: ?>

            <p class="empty-message">
                Click Find My Location to discover pharmacies near you.
            </p>

        <?php endif; ?>

    </section>

    <section class="dashboard-card pharmora-map-section"
             id="pharmora-map-section">

        <h2>Pharmora Pharmacy Map</h2>

        <p>Explore pharmacies around Cairo and Giza.</p>

        <div id="map"></div>

    </section>

</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="../js/map.js"></script>

<script>
function findNearbyPharmacies() {

    if (!navigator.geolocation) {
        alert("Your browser does not support location.");
        return;
    }

    navigator.geolocation.getCurrentPosition(

        function(position) {

            document.getElementById("latitude").value =
                position.coords.latitude;

            document.getElementById("longitude").value =
                position.coords.longitude;

            document.getElementById("medicineSearchForm").submit();

        },

        function(error) {

            if (error.code === error.PERMISSION_DENIED) {
                alert("Please allow location access.");
            } else {
                alert("Could not get your location. Please try again.");
            }

        },

        {
            enableHighAccuracy: true,
            timeout: 15000,
            maximumAge: 0
        }

    );
}
</script>

</body>
</html>

<?php
$conn->close();
?>
