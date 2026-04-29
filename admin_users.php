<?php
include 'sessioncontroller.php'; // Only allow logged-in users
include 'conection.php';

// Basic admin check: require session user_type to be 'admin'
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    // Not an admin — redirect to dashboard or show error
    header('Location: farmersdashboard.php');
    exit;
}

// Ensure CSRF token exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle delete request
if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    $token = $_GET['token'] ?? '';
    
    if (!hash_equals($_SESSION['csrf_token'], (string)$token)) {
        $message = 'Invalid CSRF token for delete.';
    } else {
        // Prevent deleting yourself
        if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $delete_id) {
            $message = "You cannot delete your own account.";
        } else {
            $stmt = $conn->prepare("DELETE FROM `users` WHERE user_id = ?");
            $stmt->bind_param("i", $delete_id);
            if ($stmt->execute()) {
                $message = "User deleted successfully.";
            } else {
                $message = "Error deleting user: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}

// Handle deactivate request
if (isset($_GET['deactivate'])) {
    $user_id = intval($_GET['deactivate']);
    $stmt = $conn->prepare("UPDATE `users` SET is_active = 0 WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    if ($stmt->execute()) { 
        $message = "User deactivated successfully.";
    } else {
        $message = "Error deactivating user: " . $stmt->error;
    }
    $stmt->close();
}

// Handle activate request
if (isset($_GET['activate'])) {
    $user_id = intval($_GET['activate']);
    $stmt = $conn->prepare("UPDATE `users` SET is_active = 1 WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    if ($stmt->execute()) { 
        $message = "User activated successfully.";
    } else {
        $message = "Error activating user: " . $stmt->error;
    }
    $stmt->close();
}


// Handle pagination
$page = isset($_GET['page']) && is_numeric($_GET['page']) && intval($_GET['page']) > 0 ? intval($_GET['page']) : 1;
$perPage = 25;
$offset = ($page - 1) * $perPage;

// Get total user count for pagination
$countSql = "SELECT COUNT(*) AS total FROM users";
$countResult = $conn->query($countSql);
$totalUsers = 0;
if ($countResult) {
    $countRow = $countResult->fetch_assoc();
    $totalUsers = (int)$countRow['total'];
}

// Fetch users - simple query first
$sql = "SELECT u.user_id, u.firstname, u.lastname, u.username, u.email, u.gender, u.user_type, u.is_active, u.created_at
        FROM users u
        ORDER BY u.created_at DESC
        LIMIT $perPage OFFSET $offset";
$result = $conn->query($sql);
$users = [];
$resultRows = 0;
if (!$result) {
    $message = 'Error loading users: ' . $conn->error;
} else {
    // Fetch all users into array
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
    $resultRows = count($users);
    
    // Now fetch the counts separately
    $recCounts = [];
    $lastEntries = [];
    $countSql2 = "SELECT user_id, COUNT(*) AS rec_count, MAX(entry_date) AS last_entry FROM farmer_dashboard_data GROUP BY user_id";
    $countResult = $conn->query($countSql2);
    if ($countResult) {
        while ($row = $countResult->fetch_assoc()) {
            $recCounts[$row['user_id']] = $row['rec_count'];
            $lastEntries[$row['user_id']] = $row['last_entry'];
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - User Management</title>
    <link rel="stylesheet" href="design.css">
    <style>
        /* Modern Color Scheme */
        :root {
            --primary: #2d5016;
            --primary-light: #4a7c2c;
            --primary-dark: #1b3110;
            --danger: #dc3545;
            --danger-hover: #c82333;
            --success: #28a745;
            --info: #17a2b8;
            --light: #f8f9fa;
            --gray: #6c757d;
            --border: #e0e0e0;
        }

        body.admin_users-page {
            background: linear-gradient(135deg, #f5f7fa 0%, #f0f2f5 100%);
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .admin-content {
            padding: 40px;
            max-width: 1400px;
            margin: 0 auto;
        }

        .admin-content h2 {
            color: var(--primary-dark);
            font-size: 28px;
            margin-bottom: 30px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .admin-content h2::before {
            content: '👥';
            font-size: 32px;
        }

        /* Alert Messages */
        .message {
            padding: 16px 20px;
            margin: 20px 0;
            border-radius: 8px;
            font-weight: 500;
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            color: #155724;
            border-left: 5px solid #28a745;
            box-shadow: 0 2px 8px rgba(40, 167, 69, 0.1);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .message::before {
            content: '✓';
            font-size: 20px;
            font-weight: bold;
        }

        .error {
            background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
            color: #721c24;
            border-left-color: #dc3545;
            box-shadow: 0 2px 8px rgba(220, 53, 69, 0.1);
        }

        .error::before {
            content: '✕';
        }


        /* User Table */
        .user-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.1);
        }

        .user-table thead {
            background: linear-gradient(135deg, #2d5016 0%, #4a7c2c 100%);
            color: white;
        }

        .user-table th {
            padding: 16px 14px;
            text-align: left;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 3px solid var(--primary-dark);
        }

        .user-table td {
            padding: 14px 14px;
            border-bottom: 1px solid var(--border);
            color: #333;
            font-size: 14px;
        }

        .user-table tbody tr {
            transition: background-color 0.2s ease;
        }

        .user-table tbody tr:hover {
            background: #f8f9fa;
        }

        .user-table tbody tr:last-child td {
            border-bottom: none;
        }

        /* Status Badge */
        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-active {
            background: #d4edda;
            color: #155724;
        }

        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }

        .type-admin {
            background: linear-gradient(135deg, #bfdbfe 0%, #93c5fd 100%);
            color: #1e40af;
        }

        .type-farmer {
            background: linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%);
            color: #166534;
        }

        /* Action Buttons */
        .action-cell {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 6px 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            text-transform: uppercase;
            transition: all 0.3s ease;
            display: inline-block;
            text-align: center;
        }

        .btn-delete {
            background: #dc3545;
            color: white;
        }

        .btn-delete:hover {
            background: #c82333;
            box-shadow: 0 4px 8px rgba(220, 53, 69, 0.3);
            transform: translateY(-1px);
        }

        .btn-disabled {
            background: #b0b0b0;
            color: #fff;
            cursor: default;
            opacity: 0.7;
            padding: 6px 12px;
            border-radius: 5px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-light);
            box-shadow: 0 4px 8px rgba(45, 80, 22, 0.3);
            transform: translateY(-1px);
        }

        .btn-warning {
            background: #ffc107;
            color: #333;
        }

        .btn-warning:hover {
            background: #e0a800;
            box-shadow: 0 4px 8px rgba(255, 193, 7, 0.3);
            transform: translateY(-1px);
        }

        .btn-info {
            background: #17a2b8;
            color: white;
        }

        .btn-info:hover {
            background: #138496;
            box-shadow: 0 4px 8px rgba(23, 162, 184, 0.3);
            transform: translateY(-1px);
        }

        .btn-success {
            background: #28a745;
            color: white;
        }

        .btn-success:hover {
            background: #218838;
            box-shadow: 0 4px 8px rgba(40, 167, 69, 0.3);
            transform: translateY(-1px);
        }

        /* Pagination */
        .pagination {
            margin-top: 30px;
            display: flex;
            gap: 8px;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        .pagination a {
            padding: 10px 16px;
            border: 2px solid var(--primary);
            background: white;
            color: var(--primary);
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .pagination a:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
        }

        .pagination span {
            color: #666;
            font-weight: 600;
            padding: 0 10px;
        }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .user-table {
                font-size: 13px;
            }

            .user-table th, .user-table td {
                padding: 12px 10px;
            }
        }

        @media (max-width: 768px) {
            .admin-content {
                padding: 20px;
            }

            .action-cell {
                flex-direction: column;
            }

            .btn {
                width: 100%;
            }

            .user-table {
                font-size: 12px;
            }

            .user-table th, .user-table td {
                padding: 10px 8px;
            }
        }
    </style>
</head>

<body class="admin_users-page">

<!-- Sidebar -->
<div class="admin-sidebar">
    <?php include 'menu.php'; ?>
</div>

<!-- Content -->
<div class="admin-content">
    <h2>User Management</h2>
    
    <!-- User Stats -->
    <div style="display: flex; gap: 20px; margin-bottom: 25px;">
        <div style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); flex: 1;">
            <div style="color: #666; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px;">Total Users</div>
            <div style="font-size: 28px; font-weight: bold; color: var(--primary);"><?= $totalUsers ?></div>
        </div>
        <div style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); flex: 1;">
            <div style="color: #666; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px;">Current Page</div>
            <div style="font-size: 28px; font-weight: bold; color: #17a2b8;"><?= $page ?></div>
        </div>
    </div>
    
    <?php if (isset($message)): ?>
        <div class="<?= strpos($message, 'success') !== false ? 'message' : 'error' ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <!-- User Table -->
    <div style="margin-bottom: 20px; color: #555; font-size: 14px;">
        Showing all users. Use pagination below to navigate through pages.
    </div>

    <!-- User Table -->
    <table class="user-table">
        <thead>
            <tr>
                <th>User ID</th>
                <th>First Name</th>
                <th>Last Name</th>
                <th>Username</th>
                <th>Email</th>
                <th>Gender</th>
                <th>User Type</th>
                <th>Status</th>
                <th>Registered</th>
                <th># Entries</th>
                <th>Last Activity</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (count($users) > 0): ?>
            <?php foreach ($users as $row): ?>
            <tr>
                <td><strong>#<?= htmlspecialchars($row['user_id']) ?></strong></td>
                <td><?= htmlspecialchars($row['firstname']) ?></td>
                <td><?= htmlspecialchars($row['lastname']) ?></td>
                <td><code><?= htmlspecialchars($row['username']) ?></code></td>
                <td><a href="mailto:<?= htmlspecialchars($row['email']) ?>" style="color: var(--primary); text-decoration: none;"><?= htmlspecialchars($row['email']) ?></a></td>
                <td><?= htmlspecialchars($row['gender'] ?? '-') ?></td>
                <td>
                    <span class="status-badge <?= ($row['user_type'] === 'admin') ? 'type-admin' : 'type-farmer' ?>">
                        <?= htmlspecialchars(ucfirst($row['user_type'] ?? 'user')) ?>
                    </span>
                </td>
                <td>
                    <span class="status-badge <?= ($row['is_active'] == 1) ? 'status-active' : 'status-inactive' ?>">
                        <?= ($row['is_active'] == 1) ? '✓ Active' : '✗ Inactive' ?>
                    </span>
                </td>
                <td><?= date('M d, Y', strtotime($row['created_at'])) ?></td>
                <td><strong><?= htmlspecialchars($recCounts[$row['user_id']] ?? 0) ?></strong></td>
                <td><?= isset($lastEntries[$row['user_id']]) && $lastEntries[$row['user_id']] ? date('M d, Y', strtotime($lastEntries[$row['user_id']])) : '<em>No activity</em>' ?></td>
                <td>
                    <div class="action-cell">
                        <?php if (($recCounts[$row['user_id']] ?? 0) > 0): ?>
                            <a class="btn btn-info" href="history.php?user_id=<?= $row['user_id'] ?>" title="View user history">📋 History</a>
                        <?php else: ?>
                            <span class="btn btn-disabled">No History</span>
                        <?php endif; ?>
                        <?php if ($row['is_active'] == 1): ?>
                            <a class="btn btn-warning" href="admin_users.php?deactivate=<?= $row['user_id'] ?>" onclick="return confirm('Deactivate this user?');" title="Deactivate user">⛔ Deactivate</a>
                        <?php else: ?>
                            <a class="btn btn-success" href="admin_users.php?activate=<?= $row['user_id'] ?>" onclick="return confirm('Activate this user?');" title="Activate user">✓ Activate</a>
                        <?php endif; ?>
                        <a class="btn btn-delete" href="admin_users.php?delete=<?= $row['user_id'] ?>&token=<?= urlencode($_SESSION['csrf_token']) ?>" onclick="return confirm('⚠️ Delete this user permanently?');" title="Delete user">🗑️ Delete</a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr>
                <td colspan="12" style="text-align: center; padding: 40px; color: #999;">
                    <p style="font-size: 18px; margin: 0;">📭 No users found</p>
                    <p style="font-size: 13px; margin-top: 8px; color: #bbb;">There are no users to display.</p>
                </td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>

    <!-- Pagination -->
    <div class="pagination">
      <?php if ($page > 1): ?>
        <a href="?page=1">&laquo; First</a>
        <a href="?page=<?= $page-1 ?>">&lsaquo; Prev</a>
      <?php endif; ?>
      
      <span>Page <strong><?= $page ?></strong> of <strong><?= ceil($totalUsers / $perPage) ?></strong></span>
      
      <?php if ($totalUsers > $offset + $perPage): ?>
        <a href="?page=<?= $page+1 ?>">Next &rsaquo;</a>
      <?php endif; ?>
    </div>
</div>

</body>
</html>
<?php $conn->close(); // Close the database connection ?>