<?php
session_start();
require 'config.php';

$message = "";

// 1. HANDLE EVENT REGISTRATION & UNREGISTRATION
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'participant') {
        header("Location: login.php");
        exit();
    }

    $participant_id = $_SESSION['user_id'];
    $event_id = $_POST['event_id'];

    // Handle Register
    if (isset($_POST['register_event'])) {
        $check_stmt = $conn->prepare("SELECT id FROM registrations WHERE event_id = ? AND participant_id = ?");
        $check_stmt->bind_param("ii", $event_id, $participant_id);
        $check_stmt->execute();
        
        if ($check_stmt->get_result()->num_rows == 0) {
            $insert_stmt = $conn->prepare("INSERT INTO registrations (event_id, participant_id) VALUES (?, ?)");
            $insert_stmt->bind_param("ii", $event_id, $participant_id);
            if ($insert_stmt->execute()) $message = "Success! You are now registered.";
            $insert_stmt->close();
        }
        $check_stmt->close();
    }

    // Handle Unregister (NEW)
    if (isset($_POST['unregister_event'])) {
        $del_stmt = $conn->prepare("DELETE FROM registrations WHERE event_id = ? AND participant_id = ?");
        $del_stmt->bind_param("ii", $event_id, $participant_id);
        if ($del_stmt->execute()) $message = "You have successfully unregistered from the event.";
        $del_stmt->close();
    }
}

// 2. FETCH ALL EVENTS
$query = "SELECT e.*, u.name AS organizer_name FROM events e JOIN users u ON e.organizer_id = u.id ORDER BY e.event_date ASC";
$events_result = $conn->query($query);

// 3. FETCH CURRENT USER'S REGISTRATIONS
$user_registrations = [];
if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'participant') {
    $participant_id = $_SESSION['user_id'];
    $reg_query = $conn->query("SELECT event_id FROM registrations WHERE participant_id = $participant_id");
    while ($reg_row = $reg_query->fetch_assoc()) {
        $user_registrations[] = $reg_row['event_id']; 
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Event Catalog</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<div class="navbar">
    <h2>Event Manager</h2>
    <div>
        <?php if (isset($_SESSION['user_id'])): ?>
            <span style="color: #94a3b8; font-weight:600;">Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?>!</span>
            <?php if ($_SESSION['role'] === 'organizer'): ?>
                <a href="dashboard.php">Dashboard</a>
            <?php endif; ?>
            <a href="logout.php">Logout</a>
        <?php else: ?>
            <a href="login.php">Login</a>
            <a href="register.php">Register</a>
        <?php endif; ?>
    </div>
</div>

<div class="container">
    <h2>Upcoming Events</h2>
    <?php if($message != "") echo "<div class='message'>$message</div>"; ?>

    <div class="event-grid">
        <?php if ($events_result->num_rows > 0): ?>
            <?php while($row = $events_result->fetch_assoc()): ?>
                <div class="event-card">
                    <h3 class="event-title"><?php echo htmlspecialchars($row['title']); ?></h3>
                    <div class="event-meta">
                        <p>📅 <?php echo date("F j, Y, g:i a", strtotime($row['event_date'])); ?></p>
                        <p>📍 <?php echo htmlspecialchars($row['location']); ?></p>
                        <p>👤 Hosted by: <?php echo htmlspecialchars($row['organizer_name']); ?></p>
                    </div>
                    <p><?php echo htmlspecialchars($row['description']); ?></p>
                    
                    <form method="POST" action="index.php">
                        <input type="hidden" name="event_id" value="<?php echo $row['id']; ?>">
                        
                        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'organizer'): ?>
                            <button type="button" class="register-btn disabled-btn" disabled>Organizers cannot register</button>
                        
                        <?php elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'participant' && in_array($row['id'], $user_registrations)): ?>
                            <input type="hidden" name="unregister_event" value="1">
                            <button type="submit" class="register-btn danger-btn">Unregister</button>
                        
                        <?php else: ?>
                            <input type="hidden" name="register_event" value="1">
                            <button type="submit" class="register-btn">Register Now</button>
                        <?php endif; ?>
                    </form>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p>No upcoming events found.</p>
        <?php endif; ?>
    </div>
</div>
<script src="assets/script.js"></script>
</body>
</html>