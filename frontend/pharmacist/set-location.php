
<?php
session_start();
require_once "../../backend/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "pharmacist") {
    header("Location: ../index.html");
    exit();
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $latitude = $_POST["latitude"] ?? "";
    $longitude = $_POST["longitude"] ?? "";

    if (
        !is_numeric($latitude) ||
        !is_numeric($longitude) ||
        $latitude < -90 || $latitude > 90 ||
        $longitude < -180 || $longitude > 180
    ) {
        $message = "Invalid location. Please try again.";
    } else {

        $stmt = $conn->prepare(
            "UPDATE pharmacies
             SET latitude = ?, longitude = ?
             WHERE pharmacist_id = ?"
        );

        $user_id = $_SESSION["user_id"];

        $stmt->bind_param(
            "ddi",
            $latitude,
            $longitude,
            $user_id
        );

        if ($stmt->execute() && $stmt->affected_rows >= 0) {
            $message = "Pharmacy location saved successfully!";
        } else {
            $message = "Could not save location.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Set Pharmacy Location</title>
    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

<div class="dashboard">

    <h1>Set Pharmacy Location</h1>
    <p>Allow Pharmora to detect your pharmacy location.</p>

    <div class="dashboard-card mint-card">

        <?php if ($message !== ""): ?>
            <p><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>

        <form method="POST" id="locationForm">

            <input type="hidden" name="latitude" id="latitude">
            <input type="hidden" name="longitude" id="longitude">

            <p id="locationStatus">Location not detected yet.</p>

            <button type="button" onclick="getLocation()">
                Detect My Pharmacy Location
            </button>

        </form>

        <br>
        <a href="dashboard.php">Back to Dashboard</a>

    </div>

</div>

<script>
function getLocation() {

    if (!navigator.geolocation) {
        alert("Location is not supported by your browser.");
        return;
    }

    document.getElementById("locationStatus").textContent =
        "Detecting location...";

    navigator.geolocation.getCurrentPosition(

        function(position) {

            document.getElementById("latitude").value =
                position.coords.latitude;

            document.getElementById("longitude").value =
                position.coords.longitude;

            document.getElementById("locationStatus").textContent =
                "Location detected successfully!";

            document.getElementById("locationForm").submit();
        },

        function() {
            document.getElementById("locationStatus").textContent =
                "Could not detect location.";

            alert("Please allow location access in your browser.");
        }
    );
}
</script>

</body>
</html>
