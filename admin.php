<?php
include 'sessioncontroller.php';
include 'conection.php';

// Require admin (use user_type session key)
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: farmersdashboard.php');
    exit();
}

// Ensure CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';

// Handle form submission (admin adding raw crop data)
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], (string)$token)) {
        $message = 'Invalid CSRF token.';
    } else {
        $crop = trim($_POST['crop'] ?? '');
        $rainfall = trim($_POST['rainfall'] ?? '');
        $soil = trim($_POST['soil'] ?? '');
        $temperature = trim($_POST['temperature'] ?? '');

        if ($crop && $rainfall && $soil && $temperature) {
            $stmt = $conn->prepare("INSERT INTO farmer_dashboard_data (crop, rainfall, soil_condition, temperature) VALUES (?, ?, ?, ?)");
            if ($stmt) {
                $stmt->bind_param("ssss", $crop, $rainfall, $soil, $temperature);
                if ($stmt->execute()) {
                    $message = 'Data saved.';
                } else {
                    $message = 'Insert failed: ' . $stmt->error;
                }
                $stmt->close();
            } else {
                $message = 'Prepare failed: ' . $conn->error;
            }
        } else {
            $message = 'Please fill all fields.';
        }
    }
}

// Pagination for listing
$page = isset($_GET['page']) && is_numeric($_GET['page']) && intval($_GET['page']) > 0 ? intval($_GET['page']) : 1;
$perPage = 25;
$offset = ($page - 1) * $perPage;

// Fetch paginated data
$stmt = $conn->prepare("SELECT crop, rainfall, soil_condition, temperature, entry_date FROM farmer_dashboard_data ORDER BY entry_date DESC LIMIT ? OFFSET ?");
if ($stmt) {
    $stmt->bind_param('ii', $perPage, $offset);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("SELECT crop, rainfall, soil_condition, temperature, entry_date FROM farmer_dashboard_data ORDER BY entry_date DESC LIMIT $perPage OFFSET $offset");
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        body {
            display: flex;
        }
        .sidebar {
            width: 220px;
            background: #343a40;
            color: white;
            height: 100vh;
            padding: 20px;
        }
        .sidebar h2 {
            color: #fff;
        }
        .sidebar a {
            color: #ccc;
            display: block;
            padding: 10px 0;
            text-decoration: none;
        }
        .sidebar a:hover {
            background: #495057;
            color: white;
        }
        .content {
            flex: 1;
            padding: 20px;
        }
    </style>
</head>

<body class="admin-page">

<!-- Sidebar -->
<div class="sidebar">
    <?php include 'menu.php'; ?>
</div>

<!-- Content -->
<div class="content">
        <h3>Enter Crop Data</h3>
        <?php if ($message): ?>
            <div style="margin-bottom:10px;color:<?= strpos($message,'failed')!==false||strpos($message,'Invalid')!==false ? 'red' : 'green' ?>"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        <form method="POST" class="mb-4">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
        <div class="mb-3">
            <label>CROP TYPE</label>
            <select name="crop" class="form-control" required>
                <option value="">Select Crop</option>
                <option value="Maize">Maize</option>
                <option value="Beans">Beans</option>
                <option value="Rice">Rice</option>
                <option value="Wheat">Wheat</option>
                <option value="Potato">Potato</option>
                <option value="Soybean">Soybean</option>
                <option value="Tea">Tea</option>
                <option value="Banana">Banana</option>
            </select>
        </div>
        <div class="mb-3">
            <label>Did it rain?</label>
            <select name="rainfall" class="form-control" required>
                <option value="">Select</option>
                <option value="high">High</option>
                <option value="moderate">Moderate</option>
                <option value="low">Low</option>
                <option value="none">None</option>
            </select>
        </div>
        <div class="mb-3">
            <label>Soil Condition</label>
            <select name="soil" class="form-control" required>
                <option value="">Select</option>
                <option value="dry">Dry</option>
                <option value="moist">Moist</option>
                <option value="wet">Wet</option>
            </select>
        </div>
        <div class="mb-3">
            <label>How is temperature currently?</label>
            <select name="temperature" class="form-control" required>
                <option value="">Select</option>
                <option value="hot">Hot</option>
                <option value="warm">Warm</option>
                <option value="moderate">Moderate</option>
                <option value="cool">Cool</option>
                <option value="cold">Cold</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Save Data</button>
    </form>
    </form>

    <h3>Stored Crop Data</h3>
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Crop</th>
                <th>Rainfall</th>
                <th>Soil Condition</th>
                <th>Temperature</th>
                <th>Entry Date</th>
            </tr>
        </thead>
        <tbody>
                    <?php while ($row = $result->fetch_assoc()) : ?>
            <tr>
                <td><?= htmlspecialchars($row['crop']); ?></td>
                <td><?= htmlspecialchars($row['rainfall']); ?></td>
                <td><?= htmlspecialchars($row['soil_condition']); ?></td>
                <td><?= htmlspecialchars($row['temperature']); ?></td>
                <td><?= htmlspecialchars($row['entry_date']); ?></td>
            </tr>
                            <?php endwhile; ?>
        </tbody>
    </table>
            <div style="margin-top:12px;">
                <?php if ($page > 1): ?>
                    <a href="?page=<?= $page - 1 ?>">&laquo; Prev</a>
                <?php endif; ?>
                <span style="margin:0 12px;">Page <?= $page ?></span>
                <?php if ($result && $result->num_rows == $perPage): ?>
                    <a href="?page=<?= $page + 1 ?>">Next &raquo;</a>
                <?php endif; ?>
            </div>
</div>

</body>
</html>
<?php $conn->close(); ?>