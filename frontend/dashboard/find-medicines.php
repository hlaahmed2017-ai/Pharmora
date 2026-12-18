
<?php
session_start();
require_once "../../backend/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "customer") {
    header("Location: ../index.html");
    exit();
}

$areas = [
    "Giza" => [
        "6 October" => ["6 october", "6th of october"],
        "Sheikh Zayed" => ["sheikh zayed", "el sheikh zayed"],
        "Hadayek October" => ["hadayek october", "hdayek october"],
        "Hadayek Al Ahram" => ["hadayek al ahram", "حدائق الاهرام"],
        "Haram" => ["el haram", "al haram", "الهرم"],
        "Faisal" => ["faisal", "فيصل"],
        "Dokki" => ["dokki", "الدقي"],
        "Mohandessin" => ["mohandessin", "المهندسين"],
        "Imbaba" => ["imbaba", "امبابة"]
    ],
    "Cairo" => [
        "Nasr City" => ["nasr city", "مدينة نصر"],
        "Heliopolis" => ["heliopolis", "مصر الجديدة"],
        "Maadi" => ["maadi", "المعادي"],
        "New Cairo" => ["new cairo", "القاهرة الجديدة"],
        "Downtown" => ["downtown", "وسط البلد"],
        "Shubra" => ["shubra", "شبرا"],
        "Ain Shams" => ["ain shams", "عين شمس"],
        "Mokattam" => ["mokattam", "المقطم"],
        "Zamalek" => ["zamalek", "الزمالك"]
    ]
];

$medicine = trim($_GET["medicine"] ?? "");
$governorate = $_GET["governorate"] ?? "";
$area = $_GET["area"] ?? "";

$medicineInfo = null;
$results = null;
$message = "";

if ($medicine !== "" && isset($areas[$governorate][$area])) {

    // Search medicine in the database
    $search = "%" . $medicine . "%";

    $stmt = $conn->prepare("
        SELECT medicine_id, medicine_name, strength, dosage_form
        FROM medicines
        WHERE medicine_name LIKE ?
        LIMIT 1
    ");

    $stmt->bind_param("s", $search);
    $stmt->execute();
    $medicineInfo = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$medicineInfo) {
        $message = "Medicine not found in Pharmora database.";
    } else {

        // Search pharmacies using their saved address
        $patterns = [];

        foreach ($areas[$governorate][$area] as $keyword) {
            $patterns[] = "%" . strtolower($keyword) . "%";
        }

        $conditions = [];

        foreach ($patterns as $pattern) {
            $conditions[] = "LOWER(address) LIKE ?";
        }

        $sql = "
            SELECT pharmacy_name, address, phone
            FROM pharmacies
            WHERE (" . implode(" OR ", $conditions) . ")
            ORDER BY pharmacy_name ASC
        ";

        $stmt = $conn->prepare($sql);
        $stmt->execute($patterns);
        $results = $stmt->get_result();

        if ($results->num_rows === 0) {
            $message = "No pharmacies with matching address information were found in this area.";
        }

        $stmt->close();
    }

} elseif ($medicine !== "") {
    $message = "Please choose a governorate and an area.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find Medicines - Pharmora</title>
    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

<div class="dashboard">

    <h1>Find Medicines</h1>
    <p>Choose your location and search for your medicine.</p>

    <div class="dashboard-card mint-card">

        <form method="GET">

            <label>Governorate</label>
            <select name="governorate" id="governorate" required>
                <option value="">Choose governorate</option>
                <option value="Giza"
                    <?php if ($governorate === "Giza") echo "selected"; ?>>
                    Giza
                </option>
                <option value="Cairo"
                    <?php if ($governorate === "Cairo") echo "selected"; ?>>
                    Cairo
                </option>
            </select>

            <br><br>

            <label>Area</label>
            <select name="area" id="area" required>
                <option value="">Choose area</option>
            </select>

            <br><br>

            <label>Medicine name</label>
            <input
                type="text"
                name="medicine"
                placeholder="Enter medicine name"
                value="<?php echo htmlspecialchars($medicine); ?>"
                required
            >

            <br><br>

            <button type="submit">Search Pharmacies</button>

        </form>

    </div>

    <?php if ($medicineInfo): ?>

        <h2>Medicine Found</h2>

        <div class="dashboard-card mint-card">
            <h3><?php echo htmlspecialchars($medicineInfo["medicine_name"]); ?></h3>
            <p>Strength: <?php echo htmlspecialchars($medicineInfo["strength"] ?? "Not specified"); ?></p>
            <p>Form: <?php echo htmlspecialchars($medicineInfo["dosage_form"] ?? "Not specified"); ?></p>
        </div>

    <?php endif; ?>

    <?php if ($message !== ""): ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <?php if ($results !== null && $results->num_rows > 0): ?>

        <h2>Pharmacies in <?php echo htmlspecialchars($area); ?></h2>

        <p>
            These pharmacies have addresses matching your selected area.
            Please contact them to confirm medicine availability.
        </p>

        <?php while ($row = $results->fetch_assoc()): ?>

            <div class="dashboard-card mint-card">
                <h3><?php echo htmlspecialchars($row["pharmacy_name"]); ?></h3>

                <p>
                    Address:
                    <?php echo htmlspecialchars($row["address"]); ?>
                </p>

                <p>
                    Phone:
                    <?php echo htmlspecialchars($row["phone"] ?: "Not available"); ?>
                </p>
            </div>

        <?php endwhile; ?>

    <?php endif; ?>

</div>

<script>
const areaOptions = {
    Giza: [
        "6 October",
        "Sheikh Zayed",
        "Hadayek October",
        "Hadayek Al Ahram",
        "Haram",
        "Faisal",
        "Dokki",
        "Mohandessin",
        "Imbaba"
    ],
    Cairo: [
        "Nasr City",
        "Heliopolis",
        "Maadi",
        "New Cairo",
        "Downtown",
        "Shubra",
        "Ain Shams",
        "Mokattam",
        "Zamalek"
    ]
};

const governorateSelect = document.getElementById("governorate");
const areaSelect = document.getElementById("area");

function updateAreas(selectedArea = "") {
    const governorate = governorateSelect.value;

    areaSelect.innerHTML = '<option value="">Choose area</option>';

    if (areaOptions[governorate]) {
        areaOptions[governorate].forEach(function(area) {
            const option = document.createElement("option");
            option.value = area;
            option.textContent = area;

            if (area === selectedArea) {
                option.selected = true;
            }

            areaSelect.appendChild(option);
        });
    }
}

governorateSelect.addEventListener("change", function() {
    updateAreas();
});

updateAreas(<?php echo json_encode($area); ?>);
</script>

</body>
</html>
