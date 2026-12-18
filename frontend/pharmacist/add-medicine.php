
<?php
session_start();
require_once "../../backend/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "pharmacist") {
    header("Location: ../index.html");
    exit();
}

$user_id = $_SESSION["user_id"];

// Get pharmacist pharmacy
$stmt = $conn->prepare(
    "SELECT pharmacy_id FROM pharmacies WHERE pharmacist_id = ?"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$pharmacy = $stmt->get_result()->fetch_assoc();

if (!$pharmacy) {
    die("Pharmacy not found.");
}

$pharmacy_id = $pharmacy["pharmacy_id"];

$message = "";

// Get medicines
$medicines = $conn->query(
    "SELECT medicine_id, medicine_name, strength, dosage_form
     FROM medicines
     ORDER BY medicine_name"
);

// Save medicine
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $medicine_id = (int)($_POST["medicine_id"] ?? 0);
    $price = $_POST["price"] ?? "";
    $quantity = $_POST["quantity"] ?? "";

    if (
        $medicine_id <= 0 ||
        !is_numeric($price) ||
        $price < 0 ||
        filter_var($quantity, FILTER_VALIDATE_INT) === false ||
        $quantity < 0
    ) {
        $message = "Please enter valid medicine information.";
    } else {

        $check = $conn->prepare(
            "SELECT medicine_id FROM medicines WHERE medicine_id = ?"
        );
        $check->bind_param("i", $medicine_id);
        $check->execute();

        if ($check->get_result()->num_rows === 0) {

            $message = "Medicine not found.";

        } else {

            $insert = $conn->prepare(
                "INSERT INTO pharmacy_medicines
                (pharmacy_id, medicine_id, price, quantity)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                price = VALUES(price),
                quantity = VALUES(quantity)"
            );

            $insert->bind_param(
                "iidi",
                $pharmacy_id,
                $medicine_id,
                $price,
                $quantity
            );

            if ($insert->execute()) {
                $message = "Medicine added or updated successfully!";
            } else {
                $message = "Something went wrong.";
            }

            $insert->close();
        }

        $check->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Medicine - Pharmora</title>
    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

<div class="dashboard">

    <h1>Add Medicine</h1>
    <p>Add a medicine to your pharmacy inventory.</p>

    <?php if ($message !== ""): ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <div class="dashboard-card">

        <form method="POST">

            <label>Select Medicine</label>

            <select name="medicine_id" required>
                <option value="">Choose a medicine</option>

                <?php while ($row = $medicines->fetch_assoc()): ?>

                    <option value="<?php echo $row["medicine_id"]; ?>">
                        <?php
                        echo htmlspecialchars(
                            $row["medicine_name"] . " - " .
                            ($row["strength"] ?? "") . " - " .
                            ($row["dosage_form"] ?? "")
                        );
                        ?>
                    </option>

                <?php endwhile; ?>

            </select>

            <br><br>

            <label>Price (EGP)</label>

            <input
                type="number"
                name="price"
                min="0"
                step="0.01"
                placeholder="Enter medicine price"
                required
            >

            <br><br>

            <label>Available Quantity</label>

            <input
                type="number"
                name="quantity"
                min="0"
                step="1"
                placeholder="Enter available quantity"
                required
            >

            <br><br>

            <button type="submit">Save Medicine</button>

        </form>

    </div>

    <br>

    <a href="dashboard.php">Back to Dashboard</a>

</div>

</body>
</html>
