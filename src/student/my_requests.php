<?php
/* ==================================================
   my_requests.php  (STUDENT)
   Lists every request the student has made, with its
   status and the lecturer's remark / rejection reason.
   The student can also cancel a request here.
   (SCBS_04_01, SCBS_04_02, SCBS_05_01, SCBS_05_02)

   NOTE: the sidebar link goes to "requests.php", so a tiny
   requests.php file just loads this page (see requests.php).
================================================== */

session_start();

// Only allow logged-in students
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "student") {
    header("Location: ../auth/login.php");
    exit;
}

date_default_timezone_set("Asia/Kuala_Lumpur");

require_once __DIR__ . "/../config/db.php";

$studentId = (int)$_SESSION["user_id"];
$userName  = $_SESSION["name"] ?? "Student";
$userId    = $_SESSION["university_id"] ?? "";

$currentPage = "requests";   // highlights "My requests" in the sidebar

function e($text): string
{
    return htmlspecialchars((string)$text, ENT_QUOTES, "UTF-8");
}

// Security token
if (empty($_SESSION["csrf"])) {
    $_SESSION["csrf"] = bin2hex(random_bytes(16));
}

// Filter pills: URL name => status stored in the database
$filters = [
    "all"       => null,
    "pending"   => "Pending",
    "approved"  => "Approved",
    "rejected"  => "Rejected",
    "cancelled" => "Cancelled",
    "completed" => "Completed",
];


/* ==================================================
   HANDLE "CANCEL REQUEST"
================================================== */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $requestId = (int)($_POST["request_id"] ?? 0);
    $action    = $_POST["action"] ?? "";

    if (!hash_equals($_SESSION["csrf"], $_POST["csrf"] ?? "")) {

        $_SESSION["flash"] = ["error", "Invalid request. Please try again."];

    } elseif ($action !== "cancel" || $requestId <= 0) {

        $_SESSION["flash"] = ["error", "Invalid action."];

    } else {

        // Find this student's request (a student can only cancel their own)
        $stmt = $conn->prepare(
            "SELECT r.request_id, r.slot_id, r.topic, r.status,
                    s.lecturer_id, s.slot_date, s.start_time
             FROM ConsultationRequests r
             JOIN consultation_slots s ON s.slot_id = r.slot_id
             WHERE r.request_id = :id AND r.student_id = :student"
        );
        $stmt->execute([":id" => $requestId, ":student" => $studentId]);
        $req = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$req) {

            $_SESSION["flash"] = ["error", "Request not found."];

        } elseif (!in_array($req["status"], ["Pending", "Approved"], true)) {

            $_SESSION["flash"] = ["error", "Only pending or approved requests can be cancelled."];

        } elseif (strtotime($req["slot_date"] . " " . $req["start_time"]) <= time()) {

            // Cancel is only allowed BEFORE the session starts
            $_SESSION["flash"] = ["error", "This session has already started, so it cannot be cancelled."];

        } else {

            // Change the status to Cancelled
            $stmt = $conn->prepare(
                "UPDATE ConsultationRequests SET status = 'Cancelled'
                 WHERE request_id = :id AND status IN ('Pending', 'Approved')"
            );
            $stmt->execute([":id" => $requestId]);

            if ($stmt->rowCount() > 0) {

                // Make the slot available again (SCBS_05_01)
                $stmt = $conn->prepare("UPDATE consultation_slots SET status = 'available' WHERE slot_id = :id");
                $stmt->execute([":id" => $req["slot_id"]]);

                // Tell the lecturer (SCBS_05_02)
                $message = "Request \"" . $req["topic"] . "\" on "
                         . date("d M Y", strtotime($req["slot_date"]))
                         . " was cancelled by " . $userName . ".";

                $stmt = $conn->prepare(
                    "INSERT INTO Notifications (user_id, request_id, message, is_read, created_at)
                     VALUES (:lecturer, :request, :message, 0, NOW())"
                );
                $stmt->execute([
                    ":lecturer" => $req["lecturer_id"],
                    ":request"  => $requestId,
                    ":message"  => mb_substr($message, 0, 255),
                ]);

                $_SESSION["flash"] = ["success", "Your request has been cancelled."];

            } else {
                $_SESSION["flash"] = ["error", "Unable to cancel this request."];
            }
        }
    }

    // Go back to the same filter after cancelling
    $back = $_POST["filter"] ?? "all";
    if (!array_key_exists($back, $filters)) {
        $back = "all";
    }
    header("Location: my_requests.php?status=" . urlencode($back));
    exit;
}


/* ==================================================
   LOAD DATA FOR THE PAGE
================================================== */

$flash = $_SESSION["flash"] ?? null;
unset($_SESSION["flash"]);

// Which filter is selected?
$activeFilter = $_GET["status"] ?? "all";
if (!array_key_exists($activeFilter, $filters)) {
    $activeFilter = "all";
}

// Unread notification count for the sidebar badge
$stmt = $conn->prepare("SELECT COUNT(*) FROM Notifications WHERE user_id = :u AND is_read = 0");
$stmt->execute([":u" => $studentId]);
$unreadNotifications = (int)$stmt->fetchColumn();

// Count requests for each filter pill
$counts = array_fill_keys(array_keys($filters), 0);

$stmt = $conn->prepare(
    "SELECT status, COUNT(*) AS total FROM ConsultationRequests
     WHERE student_id = :u GROUP BY status"
);
$stmt->execute([":u" => $studentId]);

foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $key = strtolower($row["status"]);
    if (isset($counts[$key])) {
        $counts[$key] = (int)$row["total"];
    }
    $counts["all"] += (int)$row["total"];
}

// Load the requests (newest first)
$sql = "SELECT r.*, s.slot_date, s.start_time, s.end_time,
               s.consultation_type, s.location, s.meeting_link,
               u.full_name AS lecturer_name
        FROM ConsultationRequests r
        JOIN consultation_slots s ON s.slot_id = r.slot_id
        JOIN users u ON u.user_id = s.lecturer_id
        WHERE r.student_id = :u";
$params = [":u" => $studentId];

if ($filters[$activeFilter] !== null) {
    $sql .= " AND r.status = :status";
    $params[":status"] = $filters[$activeFilter];
}

$sql .= " ORDER BY r.request_id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ConsultSync - My Requests</title>
    <link rel="stylesheet" href="../assets/css/student.css">
    <link rel="stylesheet" href="../assets/css/student_pages.css">
</head>

<body>

<div class="app">

    <?php include __DIR__ . "/../includes/student_sidebar.php"; ?>

    <main class="main">

        <h1 class="sp-title">My requests</h1>
        <p class="sp-sub">Track the status of your consultation requests and read the lecturer's remarks.</p>

        <?php if ($flash): ?>
            <div class="flash <?= e($flash[0]) ?>" role="status"><?= e($flash[1]) ?></div>
        <?php endif; ?>

        <!-- Filter pills -->
        <div class="filters">
            <?php foreach ($filters as $key => $statusName): ?>
                <a href="my_requests.php?status=<?= e($key) ?>"
                   class="pill <?= $activeFilter === $key ? 'active' : '' ?>">
                    <?= $key === "all" ? "All" : e($statusName) ?> (<?= (int)$counts[$key] ?>)
                </a>
            <?php endforeach; ?>
        </div>

        <?php if (!$requests): ?>
            <div class="empty-box">
                No requests found.
                <a href="slots.php" style="color:#6B5BD2; font-weight:800; text-decoration:underline;">Browse available slots</a>
            </div>
        <?php endif; ?>

        <?php foreach ($requests as $row): ?>
            <?php
                $requestId = (int)$row["request_id"];
                $status    = ucfirst(strtolower($row["status"]));
                $isOnline  = ($row["consultation_type"] === "Online");
                $place     = $isOnline ? $row["meeting_link"] : $row["location"];
                $title     = $row["topic"] !== null && $row["topic"] !== "" ? $row["topic"] : "Consultation request";

                // A request can be cancelled if it is Pending/Approved and has not started yet
                $notStarted = strtotime($row["slot_date"] . " " . $row["start_time"]) > time();
                $canCancel  = in_array($status, ["Pending", "Approved"], true) && $notStarted;
            ?>

            <article class="my-card">

                <div class="my-top">
                    <h2 class="my-title"><?= e($title) ?></h2>
                    <span class="my-status <?= e(strtolower($status)) ?>"><?= e($status) ?></span>
                </div>

                <div class="my-meta">
                    <strong><?= e(date("D, j M Y", strtotime($row["slot_date"]))) ?></strong>
                    <span class="muted-time">
                        <?= e(date("g:i A", strtotime($row["start_time"]))) ?> -
                        <?= e(date("g:i A", strtotime($row["end_time"]))) ?>
                    </span>
                    <span class="type-tag"><?= e($row["consultation_type"]) ?></span>
                    <span>with <?= e($row["lecturer_name"]) ?></span>
                </div>

                <!-- Location for Face-to-Face, meeting link for Online -->
                <div class="my-meta">
                    <?php if ($isOnline): ?>
                        Meeting link:
                        <?php if (preg_match('#^https?://#i', (string)$place)): ?>
                            <a href="<?= e($place) ?>" target="_blank" rel="noopener noreferrer"><?= e($place) ?></a>
                        <?php else: ?>
                            <?= e($place) ?>
                        <?php endif; ?>
                    <?php else: ?>
                        Location: <?= e($place) ?>
                    <?php endif; ?>
                </div>

                <p class="my-purpose"><strong>Purpose:</strong> <?= nl2br(e($row["purpose"])) ?></p>

                <!-- Lecturer's remark or rejection reason (SCBS_04_02) -->
                <?php if ($status === "Approved" && !empty($row["remarks"])): ?>
                    <p class="my-note"><strong>Lecturer's remark:</strong> <?= e($row["remarks"]) ?></p>
                <?php elseif ($status === "Rejected" && !empty($row["rejection_reason"])): ?>
                    <p class="my-note reject"><strong>Rejection reason:</strong> <?= e($row["rejection_reason"]) ?></p>
                <?php endif; ?>

                <!-- Cancel button -->
                <?php if ($canCancel): ?>
                    <form method="post" action="my_requests.php"
                          onsubmit="return confirm('Cancel this consultation request?');">
                        <input type="hidden" name="csrf" value="<?= e($_SESSION["csrf"]) ?>">
                        <input type="hidden" name="request_id" value="<?= $requestId ?>">
                        <input type="hidden" name="filter" value="<?= e($activeFilter) ?>">
                        <input type="hidden" name="action" value="cancel">
                        <button type="submit" class="sp-btn danger small">Cancel request</button>
                    </form>
                <?php endif; ?>

            </article>

        <?php endforeach; ?>

    </main>

</div>

<script>
    function toggleMenu() {
        document.getElementById("sidebar").classList.toggle("collapsed");
    }
</script>

</body>
</html>
