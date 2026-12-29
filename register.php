<?php
session_start();
require_once "db.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $fullname = trim($_POST["fullname"] ?? "");
    $email    = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($fullname === "" || $email === "" || $password === "") {
        $message = "እባክዎ ሁሉንም ባዶ ቦታዎች ይሙሉ።";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "እባክዎ ትክክለኛ Email ያስገቡ።";
    } else {
        // Check if email already exists
        $check = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        if ($check) {
            $check->bind_param("s", $email);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {
                $message = "ይህ Email ቀድሞ ተመዝግቧል። እባክዎ Login ይበሉ።";
            } else {
                // Only admin@gmail.com gets admin role; everyone else gets user
                $emailLower = strtolower($email);
                $role = ($emailLower === "admin@gmail.com") ? "admin" : "user";

                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $conn->prepare(
                    "INSERT INTO users (fullname, email, password, role) VALUES (?, ?, ?, ?)"
                );
                if ($stmt) {
                    $stmt->bind_param("ssss", $fullname, $email, $hashedPassword, $role);
                    if ($stmt->execute()) {
                        header("Location: login.php");
                        exit;
                    } else {
                        $message = "ምዝገባ አልተሳካም።";
                    }
                    $stmt->close();
                } else {
                    $message = "Database query ስህተት ተፈጥሯል።";
                }
            }
            $check->close();
        } else {
            $message = "Database query ስህተት ተፈጥሯል።";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Page</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="login-container">
    <h2>Register / ምዝገባ</h2>

    <?php if ($message !== ""): ?>
        <p class="error-msg"><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label for="fullname">Full Name</label>
            <input type="text" id="fullname" name="fullname" required value="<?php echo htmlspecialchars($_POST["fullname"] ?? ""); ?>">
        </div>

        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($_POST["email"] ?? ""); ?>">
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>

        <button type="submit">Register / ተመዝገብ</button>
    </form>

    <p class="register">
        አካውንት አለዎት? <a href="login.php">Login / ይግቡ</a>
    </p>
</div>
</body>
</html>