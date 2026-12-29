<?php
session_start();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
require_once "db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit;
}

$message = "";
$allowed_statuses = ["Pending", "In Progress", "Resolved"];

// Update water report status
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        http_response_code(403);
        exit("Invalid security token. Please go back and try again.");
    }

    $report_id = filter_input(INPUT_POST, "report_id", FILTER_VALIDATE_INT);
    $status = $_POST["status"] ?? "";

    if ($report_id && in_array($status, $allowed_statuses, true)) {
        $stmt = $conn->prepare(
            "UPDATE water_reports SET status = ? WHERE id = ?"
        );
        $stmt->bind_param("si", $status, $report_id);

        if ($stmt->execute()) {
            $message = "Water report status updated successfully.";
        } else {
            $message = "Could not update report.";
        }
        $stmt->close();
    } else {
        $message = "Invalid report information.";
    }
}

// Get all water reports
$sql = "SELECT r.*, u.fullname, u.email
        FROM water_reports r
        JOIN users u ON r.user_id = u.id
        ORDER BY r.created_at DESC";

$reports = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Water Reports</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .report-card {
            background: white;
            padding: 18px;
            margin: 15px 0;
            border-radius: 10px;
            border-left: 5px solid #0891b2;
        }
        .report-card p { margin: 8px 0; }
        .report-card select,
        .report-card button {
            padding: 9px;
            margin-top: 8px;
        }
    </style>
</head>
<body>

<div class="login-container road-container">
    <h2>Admin Water Reports / የውሃ ሪፖርቶች</h2>

    <?php if ($message !== ""): ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <?php if ($reports && $reports->num_rows > 0): ?>
        <?php while ($report = $reports->fetch_assoc()): ?>
            <div class="report-card">
                <p><strong>Report ID:</strong> <?php echo (int)$report["id"]; ?></p>
                <p><strong>User:</strong> <?php echo htmlspecialchars($report["fullname"]); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($report["email"]); ?></p>
                <p><strong>Problem:</strong> <?php echo htmlspecialchars($report["problem_type"]); ?></p>
                <p><strong>Location:</strong> <?php echo htmlspecialchars($report["location"]); ?></p>
                <p><strong>Description:</strong> <?php echo htmlspecialchars($report["description"]); ?></p>
                <p><strong>Current Status:</strong> <?php echo htmlspecialchars($report["status"]); ?></p>
                <p><strong>Date:</strong> <?php echo htmlspecialchars($report["created_at"]); ?></p>

                <?php if (!empty($report["photo"])): ?>
                    <?php $photoFile = basename($report["photo"]); ?>
                    <p>
                        <a href="<?php echo htmlspecialchars("uploads/water/" . $photoFile); ?>"
                           target="_blank" rel="noopener">
                           View Photo
                        </a>
                    </p>
                <?php endif; ?>

                <form method="POST">
                    <input type="hidden" name="csrf_token"
                           value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                    <input type="hidden" name="report_id"
                           value="<?php echo (int)$report["id"]; ?>">

                    <label>Change Status:</label>
                    <select name="status" required>
                        <?php foreach ($allowed_statuses as $st): ?>
                            <option value="<?php echo $st; ?>" <?php echo (($report["status"] ?? "") === $st) ? "selected" : ""; ?>>
                                <?php echo $st; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <button type="submit">Update Status</button>
                </form>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p>No water reports found.</p>
    <?php endif; ?>

    <p><a href="admin.php">Back to Admin Dashboard</a></p>
</div>

</body>
</html>