
<?php

require_once "db.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    if (empty($email) || empty($password)) {
        die("Please enter email and password.");
    }

    $stmt = $conn->prepare(
        "SELECT user_id, full_name, email, password, role
         FROM users WHERE email = ?"
    );

    $stmt->bind_param("s", $email);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows == 1) {

        $user = $result->fetch_assoc();

        if (password_verify($password, $user["password"])) {

            session_start();

            $_SESSION["user_id"] = $user["user_id"];
            $_SESSION["full_name"] = $user["full_name"];
            $_SESSION["role"] = $user["role"];

           if ($user["role"] == "customer") {

    header("Location: ../frontend/dashboard/customer.php");
    exit();

} elseif ($user["role"] == "pharmacist") {

    header("Location: ../frontend/pharmacist/dashboard.php");
    exit();

}
        } else {
            echo "Incorrect password.";
        }

    } else {
        echo "Email not found.";
    }

    $stmt->close();
    $conn->close();

} else {
    echo "Invalid request.";
}

?>
