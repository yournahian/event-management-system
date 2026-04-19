<?php
// Include the database connection
require 'config.php';

$message = "";

// Check if the form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $role = $_POST['role'];
    
    // Hash the password for security
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // Prepare an SQL statement to insert the data safely
    $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $email, $password, $role);

    if ($stmt->execute()) {
        $message = "Registration successful! You can now <a href='login.php'>Login</a>.";
    } else {
        $message = "Error: Could not register. Email might already exist.";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register - Event Manager</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<div class="container">
    <h2>Create an Account</h2>
    <?php if($message != "") echo "<p class='message'>$message</p>"; ?>
    
    <form method="POST" action="register.php">
        <label>Full Name:</label>
        <input type="text" name="name" required>

        <label>Email Address:</label>
        <input type="email" name="email" required>

        <label>Password:</label>
        <input type="password" name="password" required>

        <label>I am a:</label>
        <select name="role">
            <option value="participant">Participant (Attend Events)</option>
            <option value="organizer">Organizer (Host Events)</option>
        </select>

        <button type="submit">Register</button>
    </form>
    <p>Already have an account? <a href="login.php">Login here</a>.</p>
</div>
<script src="assets/script.js"></script>
</body>
</html>