<?php
/* ==================================================
   slots.php  (STUDENT)
   Shows all available consultation slots.
   Students can search / filter by lecturer name,
   date and consultation type.   (SCBS_02_01 - 02_03)
================================================== */

session_start();

// Only allow logged-in students
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "student") {
    header("Location: ../auth/login.php");
    exit;
}

date_default_timezone_set("Asia/Kuala_Lumpur");

// Database connection (config/db.php gives $conn as PDO)
require_once __DIR__ . "/../config/db.php";

// Logged-in student's information (the sidebar needs these)
$studentId = (int)$_SESSION["user_id"];
$userName  = $_SESSION["name"] ?? "Student";
$userId    = $_SESSION["university_id"] ?? "";

$currentPage = "slots";   // highlights "Available slots" in the sidebar


// Small helper: make text safe to print in HTML
function e($text): string
{
    return htmlspecialchars((string)$text, ENT_QUOTES, "UTF-8");
}


/* ==================================================
   UNREAD NOTIFICATION COUNT (for the sidebar badge)
================================================== */

$stmt = $conn->prepare("SELECT COUNT(*) FROM Notifications WHERE user_id = :u AND is_read = 0");
$stmt->execute([":u" => $studentId]);
$unreadNotifications = (int)$stmt->fetchColumn();


/* ==================================================
   READ THE SEARCH / FILTER VALUES FROM THE URL
================================================== */

$searchLecturer = trim($_GET["lecturer"] ?? "");
$searchDate     = trim($_GET["date"] ?? "");
$searchType     = trim($_GET["type"] ?? "");

// Only accept the two real consultation types
if (!in_array($searchType, ["Face-to-Face", "Online"], true)) {
    $searchType = "";
}

// Only accept a proper date like 2026-12-31
if ($searchDate !== "" && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $searchDate)) {
    $searchDate = "";
}

$isFiltering = ($searchLecturer !== "" || $searchDate !== "" || $searchType !== "");


/* ==================================================
   LOAD AVAILABLE SLOTS
   A slot is "available" when:
   1. its status is 'available'
   2. it is in the future
   3. nobody has a Pending or Approved request on it
================================================== */

$today   = date("Y-m-d");
$nowTime = date("H:i:s");

$sql = "SELECT s.slot_id, s.slot_date, s.start_time, s.end_time,
               s.consultation_type, s.location, s.meeting_link,
               u.full_name AS lecturer_name
        FROM consultation_slots s
        JOIN users u ON u.user_id = s.lecturer_id
        WHERE s.status = 'available'
          AND (s.slot_date > :today OR (s.slot_date = :today2 AND s.start_time > :now))
          AND NOT EXISTS (
                SELECT 1 FROM ConsultationRequests r
                WHERE r.slot_id = s.slot_id
                  AND r.status IN ('Pending', 'Approved')
          )";

$params = [
    ":today"  => $today,
    ":today2" => $today,
    ":now"    => $nowTime,
];

// Add the filters the student chose
if ($searchLecturer !== "") {
    $sql .= " AND u.full_name LIKE :lecturer";
    $params[":lecturer"] = "%" . $searchLecturer . "%";
}
if ($searchDate !== "") {
    $sql .= " AND s.slot_date = :sdate";
    $params[":sdate"] = $searchDate;
}
if ($searchType !== "") {
    $sql .= " AND s.consultation_type = :stype";
    $params[":stype"] = $searchType;
}

$sql .= " ORDER BY s.slot_date ASC, s.start_time ASC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$slots = $stmt->fetchAll(PDO::FETCH_ASSOC);

// One-time message (for example "slot already taken")
$flash = $_SESSION["flash"] ?? null;
unset($_SESSION["flash"]);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ConsultSync - Available Slots</title>
    <link rel="stylesheet" href="../assets/css/student.css">
    <link rel="stylesheet" href="../assets/css/student_pages.css">
</head>

<body>

<div class="app">

    <!-- LEFT SIDEBAR -->
    <?php include __DIR__ . "/../includes/student_sidebar.php"; ?>

    <!-- MAIN CONTENT -->
    <main class="main">

        <h1 class="sp-title">Available slots</h1>
        <p class="sp-sub">Choose a slot, then send a consultation request to the lecturer.</p>

        <!-- Message after redirect -->
        <?php if ($flash): ?>
            <div class="flash <?= e($flash[0]) ?>" role="status"><?= e($flash[1]) ?></div>
        <?php endif; ?>

        <!-- SEARCH / FILTER FORM (uses GET so the filter shows in the URL) -->
        <form method="get" action="slots.php" class="filter-bar">

            <div class="filter-field">
                <label for="lecturer">Lecturer name</label>
                <input type="text" id="lecturer" name="lecturer"
                       value="<?= e($searchLecturer) ?>" placeholder="e.g. Dr. Ahmad">
            </div>

            <div class="filter-field">
                <label for="date">Date</label>
                <input type="date" id="date" name="date"
                       min="<?= e($today) ?>" value="<?= e($searchDate) ?>">
            </div>

            <div class="filter-field">
                <label for="type">Consultation type</label>
                <select id="type" name="type">
                    <option value="">All types</option>
                    <option value="Face-to-Face" <?= $searchType === "Face-to-Face" ? "selected" : "" ?>>Face-to-Face</option>
                    <option value="Online" <?= $searchType === "Online" ? "selected" : "" ?>>Online</option>
                </select>
            </div>

            <div class="filter-buttons">
                <button type="submit" class="sp-btn">Search</button>
                <a href="slots.php" class="sp-btn white">Clear</a>
            </div>

        </form>


        <!-- SLOT LIST -->
        <?php if (!$slots): ?>

            <!-- Feedback when nothing matches (SCBS_02_03) -->
            <div class="empty-box">
                <?php if ($isFiltering): ?>
                    No available slots match your search. Try changing or clearing the filters.
                <?php else: ?>
                    There are no available consultation slots right now. Please check again later.
                <?php endif; ?>
            </div>

        <?php else: ?>

            <?php foreach ($slots as $slot): ?>
                <?php
                    $isOnline = ($slot["consultation_type"] === "Online");
                    $place    = $isOnline ? $slot["meeting_link"] : $slot["location"];
                ?>

                <div class="slot-card">

                    <div>
                        <div class="when">
                            <?= e(date("D, j M Y", strtotime($slot["slot_date"]))) ?>
                            &middot;
                            <?= e(date("g:i A", strtotime($slot["start_time"]))) ?>
                            -
                            <?= e(date("g:i A", strtotime($slot["end_time"]))) ?>
                        </div>

                        <div class="who">with <?= e($slot["lecturer_name"]) ?></div>

                        <div class="where">
                            <span class="type-tag"><?= e($slot["consultation_type"]) ?></span>

                            <?php if ($isOnline): ?>
                                Meeting link:
                                <?php if (preg_match('#^https?://#i', (string)$place)): ?>
                                    <a href="<?= e($place) ?>" target="_blank" rel="noopener noreferrer"><?= e($place) ?></a>
                                <?php else: ?>
                                    <?= e($place) ?>
                                <?php endif; ?>
                            <?php else: ?>
                                <?= e($place) ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <a href="request.php?slot_id=<?= (int)$slot["slot_id"] ?>" class="sp-btn small">
                        Request
                    </a>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </main>

</div>

<script>
    // Collapse or expand the sidebar when the menu button is clicked
    function toggleMenu() {
        document.getElementById("sidebar").classList.toggle("collapsed");
    }
</script>

</body>
</html>
