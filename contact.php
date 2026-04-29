<?php
include 'conection.php';
include 'sessioncontroller.php';

$message_sent = false;

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = $_POST['name'];
    $email = $_POST['email'];
    $message = $_POST['message'];

    $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $name, $email, $message);

    if($stmt->execute()){
        $message_sent = true;
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact - Farmtin Customer Care</title>
    <link rel="stylesheet" href="design.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto&display=swap" rel="stylesheet">
</head>

<body class="contact-page">
<?php include 'menu.php'; ?>
    <main>
    <section class="contact-section">
        <h2>Contact Us</h2>
        <p>If you have any issues, please reach us — we are one call away!</p>

<?php
if($message_sent){
    echo "<p style='color:green;'>Message sent successfully!</p>";
}
?>

    <form method="POST">
        <label>Your Name:</label><br>
        <input type="text" name="name" required><br>

        <label>Your Email:</label><br>
        <input type="email" name="email" required><br>

        <label>Message:</label><br>
        <textarea name="message" rows="4" cols="40" required></textarea><br>

        <button type="submit">Send Message</button>
    </form>
    </section>
</main>

<script src="script.js"></script>
</body>
</html>