<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'conection.php';
$user_id = $_SESSION['user_id'] ?? null;

if ($user_id) {
    $stmt = $conn->prepare("SELECT username, is_active FROM users WHERE user_id = ?");
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        if ($row['is_active']) {
            echo "<div style='position:absolute; top:10px; right:20px; color:green;'>
                    Active: " . htmlspecialchars($row['username']) . "
                  </div>";
        } else {
            echo "<div style='position:absolute; top:10px; right:20px; color:red;'>
                    Account Deactivated
                  </div>";
        }
    }
    $stmt->close();
}
?>
<header>
    <h1 class="title">Farmtin</h1>
    <nav>
        <a href="home page.php">Home</a>
        <?php if (isset($_SESSION['firstname']) && $_SESSION['loggedin'] === true) {
            echo '<a href="farmersdashboard.php">Dashboard</a>
            <a href="history.php">Reports / History</a>';

            if ($_SESSION['user_type'] === 'admin') {
                // Admin Panel Dropdown
                echo '
                <div class="dropdown" style="display:inline-block; position:relative;">
                    <a href="#" class="dropdown-toggle" onclick="event.preventDefault();document.getElementById(\'adminDropdown\').classList.toggle(\'show\');" style="cursor:pointer;">
                        Admin Panel &#9662;
                    </a>
                    <div id="adminDropdown" class="dropdown-content" style="display:none; position:absolute; background:#fff; min-width:160px; box-shadow:0 8px 16px rgba(0,0,0,0.2); z-index:1;">
                        <a href ="admin.php">Admin Dashboard</a>
                        <a href="admin_users.php">Users</a>
                        <a href="crop_conditions.php">Crop Conditions</a>
                        <a href ="adminrecommendations.php">Write Recommendations</a>
                        <a href="admin_reports.php">Reports</a>
                    </div>
                </div>
                <script>
                document.addEventListener(\'click\', function(e) {
                    var dropdown = document.getElementById(\'adminDropdown\');
                    if (dropdown && !e.target.closest(\'.dropdown\')) {
                        dropdown.classList.remove(\'show\');
                        dropdown.style.display = "none";
                    }
                });
                document.querySelector(\'.dropdown-toggle\').addEventListener(\'click\', function(e) {
                    var dropdown = document.getElementById(\'adminDropdown\');
                    if (dropdown.classList.contains(\'show\')) {
                        dropdown.style.display = "block";
                    } else {
                        dropdown.style.display = dropdown.style.display === "block" ? "none" : "block";
                    }
                });
                </script>
                ';
            }
            echo '<a href="contact.php">Contact</a>
                  <a href="logout.php">Logout</a>';
        } else {
            echo '<a href="login.php">Login</a>  
                  <a href="register.php">Register</a>';
        }
        ?>
    </nav>
    <style>
        .dropdown-content a {
            color: #333;
            padding: 10px 16px;
            text-decoration: none;
            display: block;
        }
        .dropdown-content a:hover {
            background: #f1f1f1;
        }
        .dropdown-content.show {
            display: block !important;
        }
    </style>
</header>