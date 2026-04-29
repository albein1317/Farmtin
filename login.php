<?php
session_start();
include 'conection.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $user_password = $_POST['password'] ?? '';
    if (!empty($email) && !empty($user_password)) {
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            if (password_verify($user_password, $user['password'])) {
                session_start();
                $_SESSION['email'] = $email;
                $_SESSION['user_id'] = $user['user_id']; // Store user_id in session
                $_SESSION['loggedin'] = true;
                $_SESSION['firstname'] = $user['firstname']; // Store firstname in session
                $_SESSION['lastname'] = $user['lastname']; // Store lastname in session
                $_SESSION['username'] = $user['username']; // Store username in session
                $_SESSION['gender'] = $user['gender']; // Store gender in session
                $_SESSION['user_type'] = $user['user_type']; // Store user_type in session
                header('Location: farmersdashboard.php'); // Redirect to a farmer dashboard page
                exit();
            } else {
                $message = "Invalid email or password.";
            }
        } else {
            $message = "No user found with that email.";
        }
        $stmt->close();
    } else {
        $message = "Please enter both email and password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log-in page</title>
    <link rel="stylesheet" href="design.css">
</head>

<body class="login-page">
<?php include 'menu.php';?>
    <div class="login-box">
        <h2>Login</h2>
        <?php if ($message): ?>
            <div style="color:red; margin-bottom:10px;"> <?= htmlspecialchars($message) ?> </div>
        <?php endif; ?>
        <form method="post" action="login.php">
            <label for="email">email:</label>
            <input type="text" id="email" name="email" required value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
            <label for="password">Password:</label>
            <input type="password" id="password" name="password" required>
            <input type="submit" value="Login">
        </form>
        <p>Don't have an account? <a href="register.php">Register here</a></p>
        <p>Silly of you to forget your password 😂? <a href="forgot_password.php">Reset it here</a></p>
    </div>
</body>
</html>