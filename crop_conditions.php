<?php
include 'sessioncontroller.php';
include 'conection.php';
// Require admin (use user_type session key)
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: farmersdashboard.php');
    exit();
}

// Ensure CSRF token exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle Create
if (isset($_POST['add'])) {
    // CSRF validate
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], (string)$token)) {
        $message = 'Invalid CSRF token.';
    } else {
        $crop = trim($_POST['crop'] ?? '');
        $rainfall = trim($_POST['rainfall'] ?? '');
        $temperature = trim($_POST['temperature'] ?? '');
        $soil_condition = trim($_POST['soil_condition'] ?? '');
        if ($crop && $rainfall && $temperature && $soil_condition) {
            $stmt = $conn->prepare("INSERT INTO crop_conditions (crop, rainfall, temperature, soil_condition) VALUES (?, ?, ?, ?)");
            if ($stmt) {
                $stmt->bind_param("ssss", $crop, $rainfall, $temperature, $soil_condition);
                if ($stmt->execute()) {
                    $message = "Record added successfully!";
                } else {
                    $message = "Insert failed: " . $stmt->error;
                }
                $stmt->close();
            } else {
                $message = 'DB prepare failed: ' . $conn->error;
            }
        } else {
            $message = "Please fill in all fields.";
        }
    }
}

// Handle Delete (POST only)
if (isset($_POST['delete']) && is_numeric($_POST['delete'])) {
    $delete_id = intval($_POST['delete']);
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], (string)$token)) {
        $message = 'Invalid CSRF token for delete.';
    } else {
        $stmt = $conn->prepare("DELETE FROM crop_conditions WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $delete_id);
            if ($stmt->execute()) {
                $message = "Record deleted successfully!";
            } else {
                $message = 'Delete failed: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $message = 'DB prepare failed: ' . $conn->error;
        }
    }
    // redirect to avoid re-POST on refresh
    header('Location: crop_conditions.php');
    exit();
}

// Handle Edit (fetch data) - use prepared statement
$edit_data = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM crop_conditions WHERE condition_id = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('i', $edit_id);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $res->num_rows > 0) {
            $edit_data = $res->fetch_assoc();
        }
        $stmt->close();
    }
}

// Handle Update
if (isset($_POST['update'])) {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], (string)$token)) {
        $message = 'Invalid CSRF token.';
    } else {
        $condition_id = intval($_POST['condition_id'] ?? 0);
        $crop = trim($_POST['crop'] ?? '');
        $rainfall = trim($_POST['rainfall'] ?? '');
        $temperature = trim($_POST['temperature'] ?? '');
        $soil_condition = trim($_POST['soil_condition'] ?? '');
        if ($condition_id && $crop && $rainfall && $temperature && $soil_condition) {
            $stmt = $conn->prepare("UPDATE crop_conditions SET crop=?, rainfall=?, temperature=?, soil_condition=? WHERE id=?");
            if ($stmt) {
                $stmt->bind_param("ssssi", $crop, $rainfall, $temperature, $soil_condition, $condition_id);
                if ($stmt->execute()) {
                    $message = "Record updated successfully!";
                    $edit_data = null;
                } else {
                    $message = 'Update failed: ' . $stmt->error;
                }
                $stmt->close();
            } else {
                $message = 'DB prepare failed: ' . $conn->error;
            }
        } else {
            $message = "Please fill in all fields.";
        }
    }
}

// Fetch all records with search and pagination
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$page = isset($_GET['page']) && is_numeric($_GET['page']) && intval($_GET['page'])>0 ? intval($_GET['page']) : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

$like = '%' . $q . '%';
$stmt = $conn->prepare("SELECT * FROM crop_conditions WHERE crop LIKE ? ORDER BY crop DESC LIMIT ? OFFSET ?");
if ($stmt) {
    $stmt->bind_param('sii', $like, $perPage, $offset);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("SELECT * FROM crop_conditions ORDER BY crop DESC");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Crop Conditions</title>
    <link rel="stylesheet" href="design.css">
    <style>
        .crud-container { max-width: 1600px; width: 98%; margin: 2% auto; padding: 2%; background: rgba(255, 255, 255, 0.14); border-radius: 12px; backdrop-filter: blur(5px); -webkit-backdrop-filter: blur(5px); }
        .crud-form { margin-bottom: 32px; }
        .crud-form input, .crud-form select, .crud-form textarea { margin-bottom: 10px; width: 100%; padding: 8px; }
        .crud-table { width: 100%; border-collapse: collapse; }
        .crud-table th, .crud-table td { border: 1px solid #ccc; padding: 10px 12px; text-align: left; }
        .crud-table th { background: #e0f2f1; }
        .crud-btn { color: #fff; background: #2e7d32; border: none; padding: 6px 14px; border-radius: 4px; cursor: pointer; text-decoration: none; }
        .crud-btn.delete { background: #c62828; }
        .crud-btn.edit { background: #0277bd; }
        .crud-btn:hover { opacity: 0.9; }
        .message { margin: 18px 0; color: #2e7d32; font-weight: bold; }
        .error { color: #c62828; }
        .recommendation-cell { max-width: 300px; white-space: pre-line; word-break: break-word; }
    </style>
</head>
<body class="crop_conditions-page">
<?php include 'menu.php'; ?>
<div class="crud-container">
    <h2>Crop Conditions</h2>
    <?php if (isset($message)): ?>
        <div class="<?= strpos($message, 'success') !== false ? 'message' : 'error' ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <form class="crud-form" method="post" action="">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
        <?php if ($edit_data): ?>
            <input type="hidden" name="id" value="<?= $edit_data['id'] ?>">
        <?php endif; ?>
        <label>Crop</label>
        <input type="text" name="crop" required value="<?= $edit_data ? htmlspecialchars($edit_data['crop']) : '' ?>">
        <label>Rainfall</label>
        <select name="rainfall" required>
            <option value="">Select Rainfall</option>
            <option value="high" <?= ($edit_data && $edit_data['rainfall'] == 'high') ? 'selected' : '' ?>>High</option>
            <option value="moderate" <?= ($edit_data && $edit_data['rainfall'] == 'moderate') ? 'selected' : '' ?>>Moderate</option>
            <option value="low" <?= ($edit_data && $edit_data['rainfall'] == 'low') ? 'selected' : '' ?>>Low</option>
            <option value="none" <?= ($edit_data && $edit_data['rainfall'] == 'none') ? 'selected' : '' ?>>None</option>
        </select>
        <label>Temperature</label>
        <select name="temperature" required>
            <option value="">Select Temperature</option>
            <option value="hot" <?= ($edit_data && $edit_data['temperature'] == 'hot') ? 'selected' : '' ?>>Hot</option>
            <option value="cold" <?= ($edit_data && $edit_data['temperature'] == 'cold') ? 'selected' : '' ?>>Cold</option>
            <option value="moderate" <?= ($edit_data && $edit_data['temperature'] == 'moderate') ? 'selected' : '' ?>>Moderate</option>
            <option value="cool" <?= ($edit_data && $edit_data['temperature'] == 'cool') ? 'selected' : '' ?>>Cool</option>
        </select>
        <label>Soil Condition</label>
        <select name="soil_condition" required>
            <option value="">Select Soil Condition</option>
            <option value="dry" <?= ($edit_data && $edit_data['soil_condition'] == 'dry') ? 'selected' : '' ?>>Dry</option>
            <option value="moist" <?= ($edit_data && $edit_data['soil_condition'] == 'moist') ? 'selected' : '' ?>>Moist</option>
            <option value="wet" <?= ($edit_data && $edit_data['soil_condition'] == 'wet') ? 'selected' : '' ?>>Wet</option>
        </select>
        <!-- Crop age removed from the admin form -->
        <label>Recommendation</label>
        <textarea name="recommendation" rows="3" required><?= $edit_data && isset($edit_data['recommendations']) ? htmlspecialchars($edit_data['recommendations']) : '' ?></textarea>
        <?php if ($edit_data): ?>
            <button class="crud-btn" type="submit" name="update">Update</button>
            <a href="crop_conditions.php" class="crud-btn" style="background:#888;">Cancel</a>
        <?php else: ?>
            <button class="crud-btn" type="submit" name="add">Add</button>
        <?php endif; ?>
    </form>

    <form method="get" style="margin-bottom:12px; display:flex; gap:8px; align-items:center;">
        <input type="text" name="q" placeholder="Search crop" value="<?= htmlspecialchars($q) ?>" style="padding:8px;">
        <button class="button" type="submit">Search</button>
        <a href="crop_conditions.php" style="margin-left:8px;">Reset</a>
    </form>

    <table class="crud-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Crop</th>
                <th>Rainfall</th>
                <th>Temperature</th>
                <th>Soil Condition</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($row['condition_id']) ?></td>
                <td><?= htmlspecialchars($row['crop']) ?></td>
                <td><?= htmlspecialchars($row['rainfall']) ?></td>
                <td><?= htmlspecialchars($row['temperature']) ?></td>
                <td><?= htmlspecialchars($row['soil_condition']) ?></td>
                <?php
                    $fullRec = $row['recommendations'] ?? '';
                    $shortRec = mb_strimwidth($fullRec, 0, 150, '...');
                ?>
                <td class="recommendation-cell" title="<?= htmlspecialchars($fullRec) ?>"><?= htmlspecialchars($shortRec) ?></td>
                <td>
                    <a class="crud-btn edit" href="crop_conditions.php?edit=<?= $row['condition_id'] ?>">Edit</a>
                    <form method="post" action="" style="display:inline; margin:0;">
                        <input type="hidden" name="delete" value="<?= $row['condition_id'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                        <button class="crud-btn delete" type="submit" onclick="return confirm('Delete this record?');">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
        <div style="margin-top:12px;">
            <?php if ($page > 1): ?>
                <a href="?q=<?= urlencode($q) ?>&page=<?= $page-1 ?>">&laquo; Prev</a>
            <?php endif; ?>
            <span style="margin:0 12px;">Page <?= $page ?></span>
            <?php if ($result && $result->num_rows == $perPage): ?>
                <a href="?q=<?= urlencode($q) ?>&page=<?= $page+1 ?>">Next &raquo;</a>
            <?php endif; ?>
        </div>
</div>
</body>
</html>
<?php $conn->close(); ?>