<?php
session_start();
require 'config.php';

// 1. SECURITY: Must be an organizer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'organizer') {
    header("Location: login.php");
    exit();
}

// 2. SECURITY: Check if an event ID was passed in the URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

$event_id = intval($_GET['id']);
$organizer_id = $_SESSION['user_id'];

// 3. FETCH EVENT DETAILS & VERIFY OWNERSHIP
// This ensures Organizer A cannot view Organizer B's event by guessing the URL ID
$stmt = $conn->prepare("SELECT * FROM events WHERE id = ? AND organizer_id = ?");
$stmt->bind_param("ii", $event_id, $organizer_id);
$stmt->execute();
$event_result = $stmt->get_result();

if ($event_result->num_rows === 0) {
    // Event doesn't exist or doesn't belong to this organizer
    die("<h2 style='text-align:center; padding:50px; color:red;'>Access Denied or Event Not Found. <a href='dashboard.php'>Go Back</a></h2>");
}

$event = $event_result->fetch_assoc();
$stmt->close();

// 4. FETCH ATTENDEES FOR THIS EVENT
$attendees_stmt = $conn->prepare("
    SELECT u.name, u.email, r.registered_at 
    FROM registrations r 
    JOIN users u ON r.participant_id = u.id 
    WHERE r.event_id = ? 
    ORDER BY r.registered_at DESC
");
$attendees_stmt->bind_param("i", $event_id);
$attendees_stmt->execute();
$attendees_result = $attendees_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Event Details - <?php echo htmlspecialchars($event['title']); ?></title>
   <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<div class="header">
    <a href="dashboard.php">← Back to Dashboard</a>
    <h2>Event Management</h2>
</div>

<div class="container">
    <div class="event-info">
        <span class="badge">Total Attendees: <?php echo $attendees_result->num_rows; ?></span>
        <h1><?php echo htmlspecialchars($event['title']); ?></h1>
        <p class="meta"><strong>📅 Date & Time:</strong> <?php echo date("F j, Y, g:i a", strtotime($event['event_date'])); ?></p>
        <p class="meta"><strong>📍 Location:</strong> <?php echo htmlspecialchars($event['location']); ?></p>
        <p><strong>Description:</strong><br> <?php echo nl2br(htmlspecialchars($event['description'])); ?></p>
    </div>

    <h2>Attendee List</h2>
    
    <?php if ($attendees_result->num_rows > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Registration Date</th>
                </tr>
            </thead>
            <tbody>
                <?php while($attendee = $attendees_result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($attendee['name']); ?></td>
                        <td><a href="mailto:<?php echo htmlspecialchars($attendee['email']); ?>"><?php echo htmlspecialchars($attendee['email']); ?></a></td>
                        <td><?php echo date("M j, Y, g:i a", strtotime($attendee['registered_at'])); ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p style="color: #777; font-style: italic;">No participants have registered for this event yet.</p>
    <?php endif; ?>
</div>
<script src="assets/script.js"></script>
</body>
</html>