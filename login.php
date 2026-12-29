<?php
session_start();
require_once "db.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {
        $message = "እባክዎ Email እና Password ያስገቡ።";
    } else {
        $stmt = $conn->prepare(
            "SELECT id, fullname, email, password, role
             FROM users
             WHERE email = ?
             LIMIT 1"
        );

        if ($stmt) {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result && $result->num_rows === 1) {
                $user = $result->fetch_assoc();

                if (password_verify($password, $user["password"])) {
                    session_regenerate_id(true);

                    $_SESSION["user_id"]  = $user["id"];
                    $_SESSION["fullname"] = $user["fullname"];
                    $_SESSION["email"]    = $user["email"];
                    $_SESSION["role"]     = $user["role"];

                    $emailLower = strtolower(trim($user["email"] ?? ""));
                    $roleLower  = strtolower(trim($user["role"] ?? ""));

                    if ($emailLower === "admin@gmail.com" && $roleLower === "admin") {
                        header("Location: admin.php");
                        exit;
                    }

                    header("Location: dashboard.php");
                    exit;
                } else {
                    $message = "የተሳሳተ Password ነው።";
                }
            } else {
                $message = "ይህ Email አልተገኘም።";
            }

            $stmt->close();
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
    <title>Login Page</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="login-container">
    <h2>Login / መግቢያ</h2>

    <?php if ($message !== ""): ?>
        <p class="error-msg"><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($_POST["email"] ?? ""); ?>">
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>

        <button type="submit">Login / ግባ</button>
    </form>

    <p class="register">
        አካውንት የለዎትም? <a href="register.php">Register / ይመዝገቡ</a>
    </p>
</div>
</body>
</html>