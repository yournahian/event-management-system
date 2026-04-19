<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'organizer') {
    header("Location: login.php");
    exit();
}

$message = "";
$organizer_id = $_SESSION['user_id'];

// HANDLE EVENT CREATION
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['create_event'])) {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $event_date = $_POST['event_date'];
    $location = $_POST['location'];

    $stmt = $conn->prepare("INSERT INTO events (title, description, event_date, location, organizer_id) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssi", $title, $description, $event_date, $location, $organizer_id);
    if ($stmt->execute()) $message = "Event created successfully!";
    $stmt->close();
}

// HANDLE EVENT DELETION (NEW)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_event'])) {
    $event_id = $_POST['event_id'];
    
    // Security check: ensure the event belongs to this organizer before deleting
    $del_stmt = $conn->prepare("DELETE FROM events WHERE id = ? AND organizer_id = ?");
    $del_stmt->bind_param("ii", $event_id, $organizer_id);
    if ($del_stmt->execute()) {
        $message = "Event successfully cancelled and deleted.";
    }
    $del_stmt->close();
}

// FETCH EXISTING EVENTS
$events_result = $conn->query("SELECT * FROM events WHERE organizer_id = $organizer_id ORDER BY event_date ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Organizer Dashboard</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<div class="header">
    <h2>Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?>! (Organizer)</h2>
    <div>
        <a href="index.php">View Public Catalog</a>
        <a href="logout.php">Logout</a>
    </div>
</div>

<div class="container" style="display: flex; gap: 30px;">
    
    <div class="card" style="flex: 1;">
        <h3>Create New Event</h3>
        <?php if($message != "") echo "<div class='message'>$message</div>"; ?>
        <form method="POST" action="dashboard.php">
            <input type="hidden" name="create_event" value="1">
            <label>Event Title:</label>
            <input type="text" name="title" required>
            <label>Description:</label>
            <textarea name="description" rows="4" required></textarea>
            <label>Date and Time:</label>
            <input type="datetime-local" name="event_date" required>
            <label>Location (or Virtual Link):</label>
            <input type="text" name="location" required>
            <button type="submit">Publish Event</button>
        </form>
    </div>

    <div class="card" style="flex: 1.5;">
        <h3>Your Events</h3>
        <ul class="event-list">
            <?php if ($events_result->num_rows > 0): ?>
                <?php while($row = $events_result->fetch_assoc()): ?>
                    <li class="event-item">
                        <h4 class="event-title"><?php echo htmlspecialchars($row['title']); ?></h4>
                        <small style="color: #94a3b8;">📅 <?php echo date("F j, Y, g:i a", strtotime($row['event_date'])); ?></small><br>
                        <small style="color: #94a3b8;">📍 <?php echo htmlspecialchars($row['location']); ?></small><br>
                        
                        <div style="display: flex; gap: 10px; margin-top: 15px;">
                            <a href="event_details.php?id=<?php echo $row['id']; ?>" class="details-btn" style="flex: 1; margin: 0; box-sizing: border-box;">Manage Attendees</a>
                            
                            <form method="POST" action="dashboard.php" style="flex: 1; margin: 0;" onsubmit="return confirm('Are you sure you want to cancel this event? This will also remove all registered attendees.');">
                                <input type="hidden" name="event_id" value="<?php echo $row['id']; ?>">
                                <input type="hidden" name="delete_event" value="1">
                                <button type="submit" class="danger-btn" style="margin: 0;">Cancel Event</button>
                            </form>
                        </div>
                    </li>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="color: #94a3b8;">You haven't created any events yet.</p>
            <?php endif; ?>
        </ul>
    </div>
</div>
<script src="assets/script.js"></script>
</body>
</html>