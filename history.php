<?php
include 'sessioncontroller.php';
include 'conection.php';

$message = '';
$recommendation = '';
$rec_row = null;

$session_user = $_SESSION['user_id'] ?? null;
$is_admin = isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';

$selected_user_id = $session_user;
$show_all_users = false;
$target_label = 'Your history';

if ($is_admin) {
    $raw_user_id = $_GET['user_id'] ?? 'all';
    if ($raw_user_id === 'all' || $raw_user_id === '') {
        $show_all_users = true;
        $target_label = 'All users';
    } elseif (is_numeric($raw_user_id)) {
        $selected_user_id = intval($raw_user_id);
    } else {
        $show_all_users = true;
        $target_label = 'All users';
    }

    $users = [];
    $user_stmt = $conn->prepare("SELECT user_id, firstname, lastname, username FROM users ORDER BY firstname, lastname");
    if ($user_stmt) {
        $user_stmt->execute();
        $user_result = $user_stmt->get_result();
        while ($user = $user_result->fetch_assoc()) {
            $users[] = $user;
        }
        $user_stmt->close();
    }

    if (!$show_all_users) {
        foreach ($users as $user) {
            if ($user['user_id'] == $selected_user_id) {
                $name = trim(($user['firstname'] ?? '') . ' ' . ($user['lastname'] ?? ''));
                $target_label = $name !== '' ? 'History for ' . $name : 'History for ' . ($user['username'] ?? 'selected user');
                break;
            }
        }
    }
}

$where_clauses = [];
$params = [];
$types = '';

if (!$is_admin || !$show_all_users) {
    $where_clauses[] = 'user_id = ?';
    $params[] = $selected_user_id;
    $types .= 'i';
}

$crop = trim($_GET['crop'] ?? '');
$start = trim($_GET['start'] ?? '');
$end = trim($_GET['end'] ?? '');

if ($crop !== '') {
    $where_clauses[] = 'crop = ?';
    $params[] = $crop;
    $types .= 's';
}
if ($start !== '') {
    $where_clauses[] = 'entry_date >= ?';
    $params[] = $start;
    $types .= 's';
}
if ($end !== '') {
    $where_clauses[] = 'entry_date <= ?';
    $params[] = $end;
    $types .= 's';
}

$where = '';
if (!empty($where_clauses)) {
    $where = 'WHERE ' . implode(' AND ', $where_clauses);
}

$sql = "SELECT entry_date, crop, soil_condition, rainfall, temperature, recommendation FROM farmer_dashboard_data $where ORDER BY entry_date DESC";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    die('Database error: ' . $conn->error);
}
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$history_rows = [];
while ($row = $result->fetch_assoc()) {
    $history_rows[] = $row;
}
$record_count = count($history_rows);

$want_json = false;
if (isset($_GET['format']) && $_GET['format'] === 'json') {
    $want_json = true;
}
$accept = $_SERVER['HTTP_ACCEPT'] ?? '';
if (!$want_json && stripos($accept, 'application/json') !== false) {
    $want_json = true;
}
$xhr = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
if (!$want_json && strtolower($xhr) === 'xmlhttprequest') {
    $want_json = true;
}

if ($want_json) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => true, 'data' => $history_rows]);
    $stmt->close();
    $conn->close();
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reports / History - Farmtin Farm System</title>
  <link rel="stylesheet" href="design.css">
</head>

<body class="history-page">
<?php include 'menu.php'; ?>

<div class="container">
  <h2>Reports / History Interface</h2>
  <form method="GET" action="history.php" class="history-filter-form">
    <?php if ($is_admin): ?>
      <label>Choose user</label>
      <select name="user_id">
        <option value="all" <?= $show_all_users ? 'selected' : '' ?>>All users</option>
        <?php foreach ($users as $user): ?>
          <?php $name = trim(($user['firstname'] ?? '') . ' ' . ($user['lastname'] ?? '')); ?>
          <option value="<?= $user['user_id'] ?>" <?= (!$show_all_users && $user['user_id'] == $selected_user_id) ? 'selected' : '' ?>>
            <?= htmlspecialchars($name !== '' ? $name : ($user['username'] ?? 'User ' . $user['user_id'])) ?>
          </option>
        <?php endforeach; ?>
      </select>
    <?php else: ?>
      <p><strong><?= htmlspecialchars($target_label) ?></strong></p>
    <?php endif; ?>

    <label>Filter by Crop</label>
    <select name="crop">
      <option value="" <?= $crop === '' ? 'selected' : '' ?>>All</option>
      <option value="Maize" <?= $crop === 'Maize' ? 'selected' : '' ?>>Maize</option>
      <option value="Beans" <?= $crop === 'Beans' ? 'selected' : '' ?>>Beans</option>
      <option value="Rice" <?= $crop === 'Rice' ? 'selected' : '' ?>>Rice</option>
      <option value="Wheat" <?= $crop === 'Wheat' ? 'selected' : '' ?>>Wheat</option>
      <option value="Potato" <?= $crop === 'Potato' ? 'selected' : '' ?>>Potato</option>
      <option value="Soybean" <?= $crop === 'Soybean' ? 'selected' : '' ?>>Soybean</option>
      <option value="Tea" <?= $crop === 'Tea' ? 'selected' : '' ?>>Tea</option>
      <option value="Banana" <?= $crop === 'Banana' ? 'selected' : '' ?>>Banana</option>
    </select>

    <label>Filter by Date Range</label>
    <input type="date" name="start" value="<?= htmlspecialchars($start) ?>"> to <input type="date" name="end" value="<?= htmlspecialchars($end) ?>">

    <button class="button" type="submit">Apply Filter</button>
    <button class="button" type="button" onclick="window.location='history.php';">Reset</button>
  </form>

  <p style="margin-top:18px; font-weight:600;">
    <?= $record_count ?> record<?= $record_count === 1 ? '' : 's' ?> found.
    <?php if ($is_admin): ?>
      <?= $show_all_users ? 'Showing all users.' : 'Showing selected user.' ?>
    <?php else: ?>
      Showing your own history.
    <?php endif; ?>
  </p>

  <?php if ($record_count === 0): ?>
    <div class="recommendation" style="background:#fff9c4; color:#333; margin-top:18px; padding:16px;">
      No history records found for the selected filters.
    </div>
  <?php else: ?>
    <table id="historyTable">
      <thead>
        <tr>
          <th>Date</th>
          <th>Crop</th>
          <th>Soil Condition</th>
          <th>Rainfall</th>
          <th>Temperature</th>
          <th>Recommendation</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($history_rows as $row): ?>
          <tr>
            <td><?= htmlspecialchars($row['entry_date']) ?></td>
            <td><?= htmlspecialchars($row['crop']) ?></td>
            <td><?= htmlspecialchars($row['soil_condition']) ?></td>
            <td><?= htmlspecialchars($row['rainfall']) ?></td>
            <td><?= htmlspecialchars($row['temperature']) ?></td>
            <td><?= htmlspecialchars($row['recommendation']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>
<script src="script.js"></script>
</body>
</html>
