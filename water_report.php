
<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $user_id = $_SESSION["user_id"];
    $problem_type = trim($_POST["problem_type"]);
    $location = trim($_POST["location"]);
    $description = trim($_POST["description"]);

    $photo_name = null;
    $upload_error = false;

    if (
        $problem_type == "" ||
        $location == "" ||
        $description == ""
    ) {
        $message = "Please complete all required fields.";
        $upload_error = true;

    } elseif (
        strlen($location) > 255 ||
        strlen($description) > 5000
    ) {
        $message = "Your information is too long.";
        $upload_error = true;
    }

    if (
        !$upload_error &&
        isset($_FILES["photo"]) &&
        $_FILES["photo"]["error"] != UPLOAD_ERR_NO_FILE
    ) {

        if ($_FILES["photo"]["error"] != UPLOAD_ERR_OK) {
            $message = "Photo upload failed.";
            $upload_error = true;

        } elseif ($_FILES["photo"]["size"] > 3 * 1024 * 1024) {
            $message = "Photo must be 3MB or smaller.";
            $upload_error = true;

        } else {

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($_FILES["photo"]["tmp_name"]);

            $allowed = [
                "image/jpeg" => "jpg",
                "image/png" => "png",
                "image/webp" => "webp"
            ];

            if (!isset($allowed[$mime])) {
                $message = "Only JPG, PNG and WEBP photos are allowed.";
                $upload_error = true;

            } else {

                $folder = __DIR__ . "/uploads/water/";

                if (!is_dir($folder)) {
                    mkdir($folder, 0755, true);
                }

                $photo_name = bin2hex(random_bytes(16))
                    . "." . $allowed[$mime];

                if (!move_uploaded_file(
                    $_FILES["photo"]["tmp_name"],
                    $folder . $photo_name
                )) {
                    $message = "Photo upload failed.";
                    $upload_error = true;
                }
            }
        }
    }

    if (!$upload_error) {

        $stmt = $conn->prepare(
            "INSERT INTO water_reports
            (user_id, problem_type, location, description, photo)
            VALUES (?, ?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "issss",
            $user_id,
            $problem_type,
            $location,
            $description,
            $photo_name
        );

        if ($stmt->execute()) {
            $message = "Water report submitted successfully!";
        } else {

            if ($photo_name !== null) {
                @unlink(__DIR__ . "/uploads/water/" . $photo_name);
            }

            $message = "Report submission failed.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Water Problem Report</title>

    <link rel="stylesheet" href="css/style.css">
</head>

<body>

<div class="login-container road-container">

    <h1>💧 Water Problem Report</h1>

    <p class="subtitle">
        የውሃ ችግር ሪፖርት ማድረጊያ
    </p>

    <?php if ($message != ""): ?>
        <p class="report-message">
            <?php echo htmlspecialchars($message); ?>
        </p>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <label>Problem Type / የችግር አይነት</label>

        <select name="problem_type" required>

            <option value="">Select Problem</option>

            <option value="Water Leakage">
                Water Leakage / የውሃ መፍሰስ
            </option>

            <option value="No Water Supply">
                No Water Supply / ውሃ አለመኖር
            </option>

            <option value="Broken Pipe">
                Broken Pipe / የተሰበረ ቧንቧ
            </option>

            <option value="Low Water Pressure">
                Low Water Pressure / ዝቅተኛ የውሃ ግፊት
            </option>

            <option value="Dirty Water">
                Dirty Water / የቆሸሸ ውሃ
            </option>

            <option value="Other">
                Other / ሌላ
            </option>

        </select>

        <label>Location / ቦታ</label>

        <input
            type="text"
            name="location"
            placeholder="Enter water problem location"
            maxlength="255"
            required
        >

        <label>Description / የችግሩ መግለጫ</label>

        <textarea
            name="description"
            placeholder="Describe the water problem..."
            maxlength="5000"
            rows="5"
            required
        ></textarea>

        <label>Upload Photo / ፎቶ ጨምር</label>

        <input
            type="file"
            name="photo"
            accept=".jpg,.jpeg,.png,.webp"
        >

        <p class="photo-help">
            Maximum photo size: 3MB.
        </p>

        <button type="submit">
            Submit Report / ሪፖርት ላክ
        </button>

    </form>

    <p class="register">
        <a href="dashboard.php">
            ← Back to Dashboard / ወደ ዋና ገጽ
        </a>
    </p>

</div>

</body>
</html>
