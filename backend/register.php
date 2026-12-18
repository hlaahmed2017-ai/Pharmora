
<?php
require_once "db.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = trim($_POST["full_name"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];
    $confirm_password = $_POST["confirm_password"];
    $role = $_POST["role"];

    $pharmacy_name = trim($_POST["pharmacy_name"] ?? "");
    $address = trim($_POST["address"] ?? "");
    $phone = trim($_POST["phone"] ?? "");

    if (empty($name) || empty($email) || empty($password)) {
        die("Please fill in all required fields.");
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        die("Invalid email address.");
    }

    if (strlen($password) < 8) {
        die("Password must be at least 8 characters.");
    }

    if ($password !== $confirm_password) {
        die("Passwords do not match.");
    }

    if (!in_array($role, ["customer", "pharmacist"])) {
        die("Invalid account type.");
    }

    if ($role == "pharmacist") {
        if (empty($pharmacy_name) || empty($address) || empty($phone)) {
            die("Please enter all pharmacy information.");
        }
    }
    $check = $conn->prepare(
        "SELECT user_id FROM users WHERE email = ?"
    );

    $check->bind_param("s", $email);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        die("Email already exists.");
    }

    $check->close();

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    $conn->begin_transaction();

    try {

        $stmt = $conn->prepare(
            "INSERT INTO users (full_name, email, password, role)
             VALUES (?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "ssss",
            $name,
            $email,
            $hashed_password,
            $role
        );
        $stmt->execute();

        $user_id = $conn->insert_id;

        if ($role == "pharmacist") {

            $pharmacy = $conn->prepare(
                "INSERT INTO pharmacies
                 (pharmacy_name, address, phone, pharmacist_id)
                 VALUES (?, ?, ?, ?)"
            );

            $pharmacy->bind_param(
                "sssi",
                $pharmacy_name,
                $address,
                $phone,
                $user_id
            );

            $pharmacy->execute();
            $pharmacy->close();
        }

        $conn->commit();

        echo "Account created successfully!";

        $stmt->close();

    } catch (mysqli_sql_exception $e) {

        $conn->rollback();

        echo "Registration failed. Please try again.";

    }

    $conn->close();

} else {

    echo "Invalid request.";

}

?>
