
<?php
session_start();
require_once "../../backend/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "pharmacist") {
    header("Location: ../index.html");
    exit();
}

$user_id = $_SESSION["user_id"];

$stmt = $conn->prepare(
    "SELECT pharmacy_id, pharmacy_name, address
     FROM pharmacies
     WHERE pharmacist_id = ?"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$pharmacy = $result->fetch_assoc();

if (!$pharmacy) {
    die("Pharmacy information not found.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacist Dashboard - Pharmora</title>
    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

<div class="dashboard">

    <header class="dashboard-header">
        <h1>Pharmora</h1>

        <p>
            Welcome,
            <?php echo htmlspecialchars($_SESSION["full_name"]); ?>!
        </p>
    </header>

    <h2>Pharmacist Dashboard</h2>

    <p class="subtitle">
        Manage your pharmacy and medicine inventory.
    </p>

    <div class="dashboard-card">
        <h3>
            <?php echo htmlspecialchars($pharmacy["pharmacy_name"]); ?>
        </h3>

        <p>
            <?php echo htmlspecialchars($pharmacy["address"]); ?>
        </p>
    </div>

    <div class="dashboard-cards">

        <a href="add-medicine.php" class="dashboard-card">
            <h3>Add Medicine</h3>
            <p>Add medicines to your pharmacy.</p>
        </a>

        <a href="manage-medicines.php" class="dashboard-card">
            <h3>Manage Medicines</h3>
            <p>Update prices and available quantities.</p>
        </a>

        <a href="profile.php" class="dashboard-card">
            <h3>Pharmacy Profile</h3>
            <p>View your pharmacy information.</p>
        </a>

        <a href="set-location.php" class="dashboard-card">
            <h3>Set Pharmacy Location</h3>
            <p>Detect and save your pharmacy location.</p>
        </a>

    </div>

</div>

</body>
</html>
