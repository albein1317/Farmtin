<?php
include 'conection.php';
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstname = $_POST['firstname'] ?? '';
    $lastname = $_POST['lastname'] ?? '';
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $gender = $_POST['gender'] ?? '';

    if (empty($firstname) || empty($lastname) || empty($email) || empty($password) || empty($confirmPassword) || empty($gender)) {
        $message = "All fields are required.";
    } elseif ($password !== $confirmPassword) {
        $message = "Passwords do not match.";
    } else {
        // Check if email already exists
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result && $result->num_rows > 0) { // fixed line 19
            $message = "Email already registered.";
            $stmt->close();
        } else {
            $stmt->close();
            // Hash the password
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            // Insert new user
            $stmt = $conn->prepare("INSERT INTO users (firstname, lastname, username, email, password, gender) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssss", $firstname, $lastname, $username, $email, $hashedPassword, $gender);
            if ($stmt->execute()) {
                $message = "Registration successful! You can now <a href='login.php'>login</a>.";
            } else {
                $message = "SORRY THERE IS AN ERROR: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Farmtin</title>
    <link rel="stylesheet" href="design.css">
</head>

<body class="register-page">
<?php include 'menu.php';?>
    <div class="register-box">
        <h2>Register</h2>
        <?php if ($message): ?>
            <div style="color:red; margin-bottom:10px;"> <?= $message ?> </div>
        <?php endif; ?>
        <form method="post" action="register.php">
            <label for="firstname">First Name:</label>
            <input type="text" id="firstname" name="firstname" placeholder="First name" required value="<?= isset($_POST['firstname']) ? htmlspecialchars($_POST['firstname']) : '' ?>">
            <label for="lastname">Last Name:</label>
            <input type="text" id="lastname" name="lastname" placeholder="Last name" required value="<?= isset($_POST['lastname']) ? htmlspecialchars($_POST['lastname']) : '' ?>">
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" placeholder="Email" required value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
            <label for="username">Username:</label>
            <input type="text" id="username" name="username" placeholder="Username" required value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>">
            <label for="password">Password:</label>
            <input type="password" id="password" name="password" placeholder="Password" required>
            <label for="confirm_password">Confirm Password:</label>
            <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm password" required>
            <label>Gender:</label>
            <div style="margin-bottom: 10px;">
                <input type="radio" id="male" name="gender" value="male" required <?= (isset($_POST['gender']) && $_POST['gender'] == 'male') ? 'checked' : '' ?>>
                <label for="male" style="display:inline; margin-right:10px;">Male</label>
                <input type="radio" id="female" name="gender" value="female" <?= (isset($_POST['gender']) && $_POST['gender'] == 'female') ? 'checked' : '' ?>>
                <label for="female" style="display:inline; margin-right:10px;">Female</label>
                <input type="radio" id="other" name="gender" value="other" <?= (isset($_POST['gender']) && $_POST['gender'] == 'other') ? 'checked' : '' ?>>
                <label for="other" style="display:inline;">Other</label>
            </div>
            <input type="submit" value="Register">
        </form>
    </div>
    <script src="passwordValidation.js"></script>
    </body>
</html>