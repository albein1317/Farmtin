<?php
include 'sessioncontroller.php';
include 'conection.php';
$message = '';

// Require admin (use user_type session key)
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header('HTTP/1.1 403 Forbidden');
    echo 'Access denied.';
    exit();
}

// Ensure CSRF token exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF check
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], (string)$token)) {
        $message = 'Invalid CSRF token.';
    } else {
        $crop = trim($_POST['crop'] ?? '');
        $soil_condition = trim($_POST['soil_condition'] ?? '');
        $temperature = trim($_POST['temperature'] ?? '');
        $rainfall = trim($_POST['rainfall'] ?? '');
        $recommendation = trim($_POST['recommendation'] ?? '');

        if ($crop && $soil_condition && $temperature && $rainfall && $recommendation) {
            $stmt = $conn->prepare("INSERT INTO recommendations (crop, soil_condition, temperature, rainfall, recommendation) VALUES (?, ?, ?, ?, ?)");
            if ($stmt) {
                $stmt->bind_param("sssss", $crop, $soil_condition, $temperature, $rainfall, $recommendation);
                if ($stmt->execute()) {
                    $message = "Recommendation saved successfully!";
                } else {
                    $message = "Error saving recommendation: " . $stmt->error;
                }
                $stmt->close();
            } else {
                $message = "Database error: " . $conn->error;
            }
        } else {
            $message = "Please fill in all fields.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin - Write Recommendations</title>
    <link rel="stylesheet" href="design.css">
</head>
<body class="adminrecommendations-page">
        <?php include 'menu.php'; ?>    

    <div class="container">
        <h2>Write Recommendation</h2>
        <?php if ($message): ?>
            <div style="color:<?= strpos($message, 'success') !== false ? 'green' : 'red' ?>;margin-bottom:10px;">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>
        <form method="post" action="adminrecommendations.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
            <label for="crop">Crop Type</label>
            <select name="crop" id="crop" required>
                <option value="">Select Crop</option>
                <option value="Maize">Maize</option>
                <option value="Beans">Beans</option>
                <option value="Rice">Rice</option>
                <option value="Wheat">Wheat</option>
                <option value="Potato">Potato</option>
                <option value="Soybean">Soybean</option>
                <option value="Tea">Tea</option>
                <option value="Banana">Banana</option>
            </select><br>

            <label for="soil_condition">Soil Condition</label>
            <select name="soil_condition" id="soil_condition" required>
                <option value="">Select</option>
                <option value="dry">Dry</option>
                <option value="moist">Moist</option>
                <option value="wet">Wet</option>
            </select><br>

            <label for="temperature">Temperature</label>
            <select name="temperature" id="temperature" required>
                <option value="">Select</option>
                <option value="hot">Hot</option>
                <option value="warm">Warm</option>
                <option value="moderate">Moderate</option>
                <option value="cool">Cool</option>
                <option value="cold">Cold</option>
            </select><br>

            <label for="rainfall">Recent Rainfall</label>
            <select name="rainfall" id="rainfall" required>
                <option value="">Select</option>
                <option value="high">High</option>
                <option value="moderate">Moderate</option>
                <option value="low">Low</option>
                <option value="none">None</option>
            </select><br>

            <label for="recommendation">Recommendation</label>
            <textarea name="recommendation" id="recommendation" rows="4" required></textarea><br>

            <input type="submit" value="Save Recommendation">
        </form>
    </div>
</body>
</html>