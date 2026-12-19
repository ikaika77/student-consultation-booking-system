<?php
session_start();

// Only allow logged-in students
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "student") {
    header("Location: ../auth/login.php");
    exit;
}

// Get logged-in student's information
$userName = $_SESSION["name"];
$userId = $_SESSION["university_id"];

$currentPage = "dashboard";

// Database connection, helper functions (h, fmtRange, timeAgo ...), $studentId, $now
// and the real $unreadNotifications count for the sidebar badge
require_once __DIR__ . "/../includes/student_init.php";


// ==================================================
// 1. CONSULTATION COUNTS BY STATUS
// ==================================================
$counts = [
    "Pending"   => 0,
    "Approved"  => 0,
    "Rejected"  => 0,
    "Cancelled" => 0,
    "Completed" => 0,
];

$stmt = $conn->prepare(
    "SELECT status, COUNT(*) AS total
     FROM consultation_requests
     WHERE student_id = :sid
     GROUP BY status"
);
$stmt->execute([":sid" => $studentId]);

foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    if (isset($counts[$row["status"]])) {
        $counts[$row["status"]] = (int) $row["total"];
    }
}


// ==================================================
// 2. NEAREST UPCOMING APPROVED CONSULTATION
// ==================================================
$stmt = $conn->prepare(
    "SELECT r.topic, r.lecturer_remark,
            s.slot_date, s.start_time, s.end_time, s.consultation_type, s.location,
            u.full_name, u.department
     FROM consultation_requests r
     JOIN consultation_slots s ON s.slot_id = r.slot_id
     JOIN users u ON u.user_id = s.lecturer_id
     WHERE r.student_id = :sid
       AND r.status = 'Approved'
       AND CONCAT(s.slot_date, ' ', s.end_time) >= :now
     ORDER BY s.slot_date ASC, s.start_time ASC
     LIMIT 1"
);
$stmt->execute([":sid" => $studentId, ":now" => $now]);
$nearest = $stmt->fetch(PDO::FETCH_ASSOC);


// ==================================================
// 3. THREE MOST RECENT NOTIFICATIONS
// ==================================================
$stmt = $conn->prepare(
    "SELECT title, message, is_read, created_at
     FROM notifications
     WHERE user_id = :u
     ORDER BY created_at DESC, notification_id DESC
     LIMIT 3"
);
$stmt->execute([":u" => $studentId]);
$recent = $stmt->fetchAll(PDO::FETCH_ASSOC);

$firstName = explode(" ", trim($userName))[0];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <!-- ==================================================
         PAGE SETTINGS
    ================================================== -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ConsultSync - Student Dashboard</title>
    <link rel="stylesheet" href="../assets/css/student.css"> <!-- general layout + sidebar -->
    <link rel="stylesheet" href="../assets/css/dashboard.css"> <!-- dashboard cards and panels -->
</head>


<body>

<!-- ==================================================
     MAIN APP CONTAINER
================================================== -->

<div class="app">
    <!--------LEFT SIDEBAR--------------->
    <?php include __DIR__ . "/../includes/student_sidebar.php"; ?>
    <!-- ==================================================
         RIGHT SIDE / MAIN CONTENT
    ================================================== -->

    <main class="main">

        <!-- ---------- WELCOME + BOOK BUTTON ---------- -->
        <div class="top-row">
            <div>
                <h1 class="page-title">Welcome back, <?= h($firstName) ?></h1>
                <p class="page-sub"><?= date("l, j M Y") ?></p>
            </div>
            <a href="slots.php" class="btn btn-yellow">Book a consultation</a>
        </div>

        <!-- ---------- CONSULTATIONS BY STATUS ---------- -->
        <h2 class="section-title">Your consultations by status</h2>

        <div class="stat-cards">
            <?php foreach ($counts as $status => $total): ?>
                <a class="stat-card status-<?= strtolower($status) ?>"
                   href="my_requests.php?status=<?= urlencode($status) ?>">
                    <span class="stat-number"><?= $total ?></span>
                    <span class="stat-label"><?= h($status) ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="two-col">

            <!-- ---------- NEAREST UPCOMING CONSULTATION ---------- -->
            <section class="panel">
                <div class="panel-head">
                    <h3>Nearest upcoming consultation</h3>
                    <?php if ($nearest): ?>
                        <span class="status approved">Approved</span>
                    <?php endif; ?>
                </div>

                <?php if ($nearest): ?>

                    <p class="big-date"><?= h(fmtDate($nearest["slot_date"])) ?></p>
                    <p class="muted"><?= h(fmtRange($nearest["start_time"], $nearest["end_time"])) ?></p>

                    <p class="lecturer-row">
                        <span class="avatar avatar-sm"><?= h(initials($nearest["full_name"])) ?></span>
                        <span>
                            <strong><?= h($nearest["full_name"]) ?></strong><br>
                            <small><?= h($nearest["department"] ?? "") ?></small>
                        </span>
                    </p>

                    <dl class="detail-list">
                        <dt>Topic</dt>
                        <dd><?= h($nearest["topic"]) ?></dd>

                        <dt>Type</dt>
                        <dd><?= h($nearest["consultation_type"]) ?></dd>

                        <dt><?= $nearest["consultation_type"] === "Online" ? "Meeting link" : "Location" ?></dt>
                        <dd><?= $nearest["consultation_type"] === "Online"
                                ? locationHtml("Online", $nearest["location"])
                                : h($nearest["location"]) ?></dd>

                        <?php if (!empty($nearest["lecturer_remark"])): ?>
                            <dt>Lecturer remark</dt>
                            <dd><?= h($nearest["lecturer_remark"]) ?></dd>
                        <?php endif; ?>
                    </dl>

                    <a href="my_requests.php" class="btn btn-white btn-small">View my requests</a>

                <?php else: ?>
                    <p class="empty">No approved consultation coming up. <a href="slots.php">Find a slot</a> to book one.</p>
                <?php endif; ?>
            </section>

            <!-- ---------- RECENT NOTIFICATIONS ---------- -->
            <section class="panel">
                <div class="panel-head">
                    <h3>Recent notifications</h3>
                    <a href="notifications.php" class="link-small">View all</a>
                </div>

                <?php if ($recent): ?>
                    <ul class="recent-list">
                        <?php foreach ($recent as $n): ?>
                            <li class="recent-item <?= $n["is_read"] ? "" : "unread" ?>">
                                <span class="dot"></span>
                                <div>
                                    <strong><?= h($n["title"]) ?></strong>
                                    <p><?= h($n["message"]) ?></p>
                                    <small><?= h(timeAgo($n["created_at"])) ?></small>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="empty">No notifications yet.</p>
                <?php endif; ?>
            </section>

        </div>

    </main>


</div>


<!-- ==================================================
     9. JAVASCRIPT
================================================== -->

<script>

    // Collapse or expand the sidebar when the menu button is clicked
    function toggleMenu() {

        document.getElementById("sidebar").classList.toggle("collapsed");

    }

</script>

</body>
</html>
