<?php
/* ==================================================
   dashboard.php  (LECTURER)
   Summary of consultations by status, the nearest
   upcoming approved consultation, and recent
   notifications.   (SCBS_10_01, SCBS_10_02)
================================================== */

session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "lecturer") {
    header("Location: ../auth/login.php");
    exit;
}

date_default_timezone_set("Asia/Kuala_Lumpur");

// Database connection (config/db.php gives $conn as PDO)
require_once __DIR__ . "/../config/db.php";

$lecturerId = (int)$_SESSION["user_id"];
$userName   = $_SESSION["name"];
$userId     = $_SESSION["university_id"];

$currentPage = "dashboard";

// Small helper: make text safe to print in HTML
function e($text): string
{
    return htmlspecialchars((string)$text, ENT_QUOTES, "UTF-8");
}

// Turns a date into text like "5 min ago"
function timeAgo(string $datetime): string
{
    $ts = strtotime($datetime);
    if ($ts === false) {
        return $datetime;
    }
    $diff = time() - $ts;
    if ($diff < 60)     return "Just now";
    if ($diff < 3600)   return floor($diff / 60) . " min ago";
    if ($diff < 86400)  return floor($diff / 3600) . " hour(s) ago";
    return date("d M Y, g:i A", $ts);
}


/* ==================================================
   1. COUNT REQUESTS BY STATUS
   (only requests made on THIS lecturer's slots)
================================================== */

$counts = [
    "Pending"   => 0,
    "Approved"  => 0,
    "Completed" => 0,
    "Rejected"  => 0,
    "Cancelled" => 0,
];

$stmt = $conn->prepare(
    "SELECT r.status, COUNT(*) AS total
     FROM ConsultationRequests r
     JOIN consultation_slots s ON s.slot_id = r.slot_id
     WHERE s.lecturer_id = :l
     GROUP BY r.status"
);
$stmt->execute([":l" => $lecturerId]);

foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $name = ucfirst(strtolower($row["status"]));
    if (isset($counts[$name])) {
        $counts[$name] = (int)$row["total"];
    }
}


/* ==================================================
   2. NEAREST UPCOMING APPROVED CONSULTATION
================================================== */

$now = date("Y-m-d H:i:s");

$stmt = $conn->prepare(
    "SELECT r.topic, r.purpose,
            s.slot_date, s.start_time, s.end_time,
            s.consultation_type, s.location, s.meeting_link,
            u.full_name AS student_name,
            COALESCE(st.matric_no, u.university_id) AS matric_no
     FROM ConsultationRequests r
     JOIN consultation_slots s ON s.slot_id = r.slot_id
     JOIN users u ON u.user_id = r.student_id
     LEFT JOIN Students st ON st.user_id = r.student_id
     WHERE s.lecturer_id = :l
       AND r.status = 'Approved'
       AND CONCAT(s.slot_date, ' ', s.end_time) >= :now
     ORDER BY s.slot_date ASC, s.start_time ASC
     LIMIT 1"
);
$stmt->execute([":l" => $lecturerId, ":now" => $now]);
$next = $stmt->fetch(PDO::FETCH_ASSOC);


/* ==================================================
   3. LATEST 4 NOTIFICATIONS + UNREAD COUNT
================================================== */

$stmt = $conn->prepare(
    "SELECT message, is_read, created_at FROM Notifications
     WHERE user_id = :l
     ORDER BY created_at DESC, notification_id DESC
     LIMIT 4"
);
$stmt->execute([":l" => $lecturerId]);
$recent = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $conn->prepare("SELECT COUNT(*) FROM Notifications WHERE user_id = :l AND is_read = 0");
$stmt->execute([":l" => $lecturerId]);
$unreadNotifications = (int)$stmt->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <!-- ==================================================
         PAGE SETTINGS
    ================================================== -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ConsultSync - Lecturer Dashboard</title>
    <link rel="stylesheet" href="../assets/css/lecturer.css"> <!-- link to the CSS file for styling the lecturer dashboard -->
    <link rel="stylesheet" href="../assets/css/dashboard.css"> <!-- extra styles for dashboard cards and panels -->
</head>


<body>

<!-- ==================================================
     MAIN APP CONTAINER
================================================== -->

<div class="app">


    <!-- ==================================================
         //--------LEFT SIDEBAR---------------
    ================================================== -->
    <?php include __DIR__ . "/../includes/lecturer_sidebar.php"; ?>
    <!-- ==================================================
         RIGHT SIDE / MAIN CONTENT
    ================================================== -->

    <main class="main">

        <!-- Page heading + shortcut button -->
        <div class="top-row">
            <div>
                <h1 class="page-title">Hello, <?= e($userName) ?></h1>
                <p class="page-sub">Here is a summary of your consultations.</p>
            </div>
            <a href="create_slots.php" class="btn btn-yellow">Create a slot</a>
        </div>

        <!-- Reminder when there are pending requests -->
        <?php if ($counts["Pending"] > 0): ?>
            <p class="notice">
                You have <?= (int)$counts["Pending"] ?> pending request(s).
                <a href="requests.php?status=pending">Review them now</a>
            </p>
        <?php endif; ?>

        <!-- STATUS CARDS -->
        <div class="stat-cards">
            <?php foreach ($counts as $statusName => $total): ?>
                <div class="stat-card status-<?= e(strtolower($statusName)) ?>">
                    <span class="stat-number"><?= (int)$total ?></span>
                    <span class="stat-label"><?= e($statusName) ?></span>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="two-col">

            <!-- NEXT CONSULTATION -->
            <section class="panel">
                <div class="panel-head">
                    <h3>Next consultation</h3>
                    <a href="consultations.php" class="link-small">View all</a>
                </div>

                <?php if (!$next): ?>

                    <p class="empty">You have no upcoming approved consultation.</p>

                <?php else: ?>
                    <?php
                        $isOnline = ($next["consultation_type"] === "Online");
                        $place    = $isOnline ? $next["meeting_link"] : $next["location"];
                    ?>

                    <p class="big-date"><?= e(date("D, j M Y", strtotime($next["slot_date"]))) ?></p>
                    <p class="muted">
                        <?= e(date("g:i A", strtotime($next["start_time"]))) ?> -
                        <?= e(date("g:i A", strtotime($next["end_time"]))) ?>
                    </p>

                    <div class="person-row">
                        <div class="avatar avatar-sm"><?= e(strtoupper(substr($next["student_name"], 0, 1))) ?></div>
                        <div>
                            <strong><?= e($next["student_name"]) ?></strong><br>
                            <small><?= e($next["matric_no"]) ?></small>
                        </div>
                    </div>

                    <dl class="detail-list">
                        <dt>Topic</dt>
                        <dd><?= e($next["topic"] ?: $next["purpose"]) ?></dd>

                        <dt>Type</dt>
                        <dd><?= e($next["consultation_type"]) ?></dd>

                        <dt><?= $isOnline ? "Meeting link" : "Location" ?></dt>
                        <dd>
                            <?php if ($isOnline && preg_match('#^https?://#i', (string)$place)): ?>
                                <a href="<?= e($place) ?>" target="_blank" rel="noopener noreferrer"><?= e($place) ?></a>
                            <?php else: ?>
                                <?= e($place) ?>
                            <?php endif; ?>
                        </dd>
                    </dl>

                    <span class="status approved">Approved</span>

                <?php endif; ?>
            </section>

            <!-- RECENT NOTIFICATIONS -->
            <section class="panel">
                <div class="panel-head">
                    <h3>Recent notifications</h3>
                    <a href="notifications.php" class="link-small">View all</a>
                </div>

                <?php if (!$recent): ?>

                    <p class="empty">No notifications yet.</p>

                <?php else: ?>

                    <ul class="recent-list">
                        <?php foreach ($recent as $n): ?>
                            <li class="recent-item <?= (int)$n["is_read"] === 0 ? 'unread' : '' ?>">
                                <span class="dot"></span>
                                <div>
                                    <p><?= e($n["message"]) ?></p>
                                    <small><?= e(timeAgo($n["created_at"])) ?></small>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                <?php endif; ?>
            </section>

        </div>

    </main>


</div>


<!-- ==================================================
     JAVASCRIPT
================================================== -->

<script>

    // Collapse or expand the sidebar when the menu button is clicked
    function toggleMenu() {

        document.getElementById("sidebar").classList.toggle("collapsed");

    }

</script>

</body>
</html>
