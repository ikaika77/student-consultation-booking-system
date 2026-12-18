<?php
session_start();

// Only allow logged-in lecturers
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "lecturer") {
    header("Location: ../auth/login.php");
    exit;
}

// Database connection (config/db.php gives $conn as PDO)
require_once __DIR__ . "/../config/db.php";

// Get logged-in lecturer's information
$lecturerId = (int)$_SESSION["user_id"];
$userName   = $_SESSION["name"] ?? "Lecturer";
$userId     = $_SESSION["university_id"] ?? "";

$currentPage = "requests";


/* ==================================================
   SETTINGS (aligned with consultation_slots ENUM)
================================================== */

const SLOT_WHEN_APPROVED = "booked";
const SLOT_WHEN_REJECTED = "available";

$filters = [
    "all"       => null,
    "pending"   => "Pending",
    "approved"  => "Approved",
    "rejected"  => "Rejected",
    "cancelled" => "Cancelled",
    "completed" => "Completed",
];


/* ==================================================
   DATABASE HELPER (PDO + MySQLi fallback)
================================================== */

function getPdoConnection()
{
    global $pdo, $conn;

    if (isset($pdo) && $pdo instanceof PDO) {
        return $pdo;
    }
    if (isset($conn) && $conn instanceof PDO) {
        return $conn;
    }
    return null;
}

function dbQuery(string $sql, array $params = []): array
{
    global $conn;

    $pdoConn = getPdoConnection();
    if ($pdoConn !== null) {
        $stmt = $pdoConn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    $stmt = $conn->prepare($sql);
    if ($params) {
        $stmt->bind_param(str_repeat("s", count($params)), ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

function dbExec(string $sql, array $params = []): int
{
    global $conn;

    $pdoConn = getPdoConnection();
    if ($pdoConn !== null) {
        $stmt = $pdoConn->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    $stmt = $conn->prepare($sql);
    if ($params) {
        $stmt->bind_param(str_repeat("s", count($params)), ...$params);
    }
    $stmt->execute();
    return $stmt->affected_rows;
}

function e($text): string
{
    return htmlspecialchars((string)$text, ENT_QUOTES, "UTF-8");
}


/* ==================================================
   SECURITY TOKEN
================================================== */

if (empty($_SESSION["csrf"])) {
    $_SESSION["csrf"] = bin2hex(random_bytes(16));
}


/* ==================================================
   HANDLE APPROVE / REJECT
================================================== */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $filterBack = $_POST["filter"] ?? "all";
    if (!array_key_exists($filterBack, $filters)) {
        $filterBack = "all";
    }

    $requestId = (int)($_POST["request_id"] ?? 0);
    $action    = $_POST["action"] ?? "";
    $remark    = mb_substr(trim($_POST["remark"] ?? ""), 0, 255);

    if (!hash_equals($_SESSION["csrf"], $_POST["csrf"] ?? "")) {

        $_SESSION["flash"] = ["error", "Invalid request. Please try again."];

    } elseif ($requestId <= 0 || !in_array($action, ["approve", "reject"], true)) {

        $_SESSION["flash"] = ["error", "Invalid action."];

    } elseif ($action === "reject" && $remark === "") {

        $_SESSION["flash"] = ["error", "Please enter a rejection reason."];

    } else {

        $found = dbQuery(
            "SELECT r.*
             FROM ConsultationRequests r
             JOIN consultation_slots s ON s.slot_id = r.slot_id
             WHERE r.request_id = ?
               AND s.lecturer_id = ?
               AND r.status = 'Pending'",
            [$requestId, $lecturerId]
        );

        if (!$found) {

            $_SESSION["flash"] = ["error", "This request is no longer pending."];

        } else {

            $req = $found[0];
            $isApprove = ($action === "approve");

            if ($isApprove) {
                $changed = dbExec(
                    "UPDATE ConsultationRequests
                     SET status = 'Approved', remarks = ?
                     WHERE request_id = ? AND status = 'Pending'",
                    [$remark !== "" ? $remark : null, $requestId]
                );
            } else {
                $changed = dbExec(
                    "UPDATE ConsultationRequests
                     SET status = 'Rejected', rejection_reason = ?
                     WHERE request_id = ? AND status = 'Pending'",
                    [$remark, $requestId]
                );
            }

            if ($changed > 0) {

                dbExec(
                    "UPDATE consultation_slots SET status = ? WHERE slot_id = ?",
                    [$isApprove ? SLOT_WHEN_APPROVED : SLOT_WHEN_REJECTED, $req["slot_id"]]
                );

                $topic   = !empty($req["topic"]) ? $req["topic"] : $req["purpose"];
                $message = "Your request \"" . $topic . "\" was "
                         . ($isApprove ? "approved" : "rejected")
                         . " by " . $userName . ".";
                if ($remark !== "") {
                    $message .= ($isApprove ? " Remark: " : " Reason: ") . $remark;
                }

                dbExec(
                    "INSERT INTO Notifications (user_id, request_id, message, is_read, created_at)
                     VALUES (?, ?, ?, 0, NOW())",
                    [$req["student_id"], $requestId, mb_substr($message, 0, 255)]
                );

                $_SESSION["flash"] = [
                    "success",
                    "Request " . ($isApprove ? "approved" : "rejected") . " successfully."
                ];

            } else {
                $_SESSION["flash"] = ["error", "This request is no longer pending."];
            }
        }
    }

    header("Location: requests.php?status=" . urlencode($filterBack));
    exit;
}


/* ==================================================
   LOAD DATA FOR THE PAGE
================================================== */

$flash = $_SESSION["flash"] ?? null;
unset($_SESSION["flash"]);

$activeFilter = $_GET["status"] ?? "all";
if (!array_key_exists($activeFilter, $filters)) {
    $activeFilter = "all";
}

$counts = array_fill_keys(array_keys($filters), 0);

$countRows = dbQuery(
    "SELECT r.status, COUNT(*) AS total
     FROM ConsultationRequests r
     JOIN consultation_slots s ON s.slot_id = r.slot_id
     WHERE s.lecturer_id = ?
     GROUP BY r.status",
    [$lecturerId]
);

foreach ($countRows as $row) {
    $key = strtolower($row["status"]);
    if (isset($counts[$key])) {
        $counts[$key] = (int)$row["total"];
    }
    $counts["all"] += (int)$row["total"];
}

$sql = "SELECT r.*,
               u.full_name AS student_name,
               COALESCE(st.matric_no, u.university_id) AS matric_no,
               s.slot_date, s.start_time, s.end_time,
               s.consultation_type AS slot_type, s.location, s.meeting_link
        FROM ConsultationRequests r
        JOIN consultation_slots s ON s.slot_id = r.slot_id
        JOIN users u ON u.user_id = r.student_id
        LEFT JOIN Students st ON st.user_id = r.student_id
        WHERE s.lecturer_id = ?";
$params = [$lecturerId];

if ($filters[$activeFilter] !== null) {
    $sql .= " AND r.status = ?";
    $params[] = $filters[$activeFilter];
}

$sql .= " ORDER BY (r.status = 'Pending') DESC, s.slot_date ASC, s.start_time ASC";

$requests = dbQuery($sql, $params);

$unreadNotifications = 0;
try {
    $unread = dbQuery(
        "SELECT COUNT(*) AS total FROM Notifications WHERE user_id = ? AND is_read = 0",
        [$lecturerId]
    );
    $unreadNotifications = (int)($unread[0]["total"] ?? 0);
} catch (Throwable $ex) {
    $unreadNotifications = 0;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ConsultSync - Student Requests</title>
    <link rel="stylesheet" href="../assets/css/lecturer.css">
    <link rel="stylesheet" href="../assets/css/requests.css">
</head>

<body>

<div class="app">

    <?php include __DIR__ . "/../includes/lecturer_sidebar.php"; ?>

    <main class="main">

        <h1 class="page-title">Student Requests</h1>
        <p class="page-sub">Review each request, then approve or reject it with a remark.</p>

        <?php if ($flash): ?>
            <div class="flash <?= e($flash[0]) ?>" role="status">
                <?= e($flash[1]) ?>
            </div>
        <?php endif; ?>

        <div class="filters">
            <?php foreach ($filters as $key => $statusName): ?>
                <a href="requests.php?status=<?= e($key) ?>"
                   class="pill <?= $activeFilter === $key ? 'active' : '' ?>">
                    <?= $key === "all" ? "All" : e($statusName) ?> (<?= (int)$counts[$key] ?>)
                </a>
            <?php endforeach; ?>
        </div>

        <?php if (!$requests): ?>
            <div class="empty-box">No requests found.</div>
        <?php endif; ?>

        <?php foreach ($requests as $row): ?>

            <?php
                $requestId  = (int)$row["request_id"];
                $status     = ucfirst(strtolower($row["status"]));
                $isPending  = ($status === "Pending");

                $hasTopic   = isset($row["topic"]) && $row["topic"] !== "";
                $cardTitle  = $hasTopic ? $row["topic"] : "Consultation request";
                $cardText   = $row["purpose"];

                $dateText   = date("D, d M Y", strtotime($row["slot_date"]));
                $timeText   = date("g:i A", strtotime($row["start_time"]))
                            . " - " . date("g:i A", strtotime($row["end_time"]));

                $isOnline   = (strtolower($row["slot_type"]) === "online");
            ?>

            <article class="req-card">

                <div class="req-top">
                    <h2 class="req-title"><?= e($cardTitle) ?></h2>
                    <span class="status <?= e(strtolower($status)) ?>"><?= e($status) ?></span>
                </div>

                <div class="student">
                    <div class="student-avatar">
                        <?= e(strtoupper(substr($row["student_name"] ?? "S", 0, 1))) ?>
                    </div>
                    <div>
                        <div class="student-name"><?= e($row["student_name"] ?? "") ?></div>
                        <div class="student-id"><?= e($row["matric_no"] ?? "") ?></div>
                    </div>
                </div>

                <div class="req-meta">
                    <strong><?= e($dateText) ?></strong>
                    <span class="meta-time"><?= e($timeText) ?></span>
                    <span class="type-pill"><?= $isOnline ? "Online" : "Face - to - face" ?></span>

                    <?php if ($isOnline && !empty($row["meeting_link"])): ?>
                        <a class="meta-place link"
                           href="<?= e($row["meeting_link"]) ?>"
                           target="_blank" rel="noopener noreferrer">Meeting link</a>
                    <?php elseif (!$isOnline && !empty($row["location"])): ?>
                        <span class="meta-place"><?= e($row["location"]) ?></span>
                    <?php endif; ?>
                </div>

                <div class="desc-box">
                    <div class="desc-label"><?= $hasTopic ? "PURPOSE" : "STUDENT DESC" ?></div>
                    <div class="desc-text"><?= nl2br(e($cardText)) ?></div>
                </div>

                <?php if ($isPending): ?>

                    <div class="req-actions">
                        <button type="button" class="btn-approve"
                                onclick="openPanel(<?= $requestId ?>, 'approve')">Approve</button>
                        <button type="button" class="btn-reject"
                                onclick="openPanel(<?= $requestId ?>, 'reject')">Reject</button>
                    </div>

                    <form method="post" action="requests.php" class="action-panel"
                          id="panel-<?= $requestId ?>" hidden>

                        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                        <input type="hidden" name="request_id" value="<?= $requestId ?>">
                        <input type="hidden" name="filter" value="<?= e($activeFilter) ?>">
                        <input type="hidden" name="action" value="">

                        <label class="panel-label" for="remark-<?= $requestId ?>"></label>
                        <textarea id="remark-<?= $requestId ?>" name="remark"
                                  rows="2" maxlength="255"></textarea>

                        <div class="panel-buttons">
                            <button type="submit" class="btn-confirm">Confirm</button>
                            <button type="button" class="btn-cancel"
                                    onclick="closePanel(<?= $requestId ?>)">Cancel</button>
                        </div>

                    </form>

                <?php elseif ($status === "Approved" && !empty($row["remarks"])): ?>

                    <p class="lecturer-note"><strong>Your remark:</strong> <?= e($row["remarks"]) ?></p>

                <?php elseif ($status === "Rejected" && !empty($row["rejection_reason"])): ?>

                    <p class="lecturer-note"><strong>Rejection reason:</strong> <?= e($row["rejection_reason"]) ?></p>

                <?php endif; ?>

            </article>

        <?php endforeach; ?>

    </main>

</div>

<script>
    function toggleMenu() {
        document.getElementById("sidebar").classList.toggle("collapsed");
    }

    function openPanel(id, action) {
        var panel    = document.getElementById("panel-" + id);
        var label    = panel.querySelector(".panel-label");
        var textarea = panel.querySelector("textarea");
        var confirm  = panel.querySelector(".btn-confirm");

        panel.querySelector("input[name=action]").value = action;
        panel.classList.remove("is-approve", "is-reject");

        if (action === "approve") {
            label.textContent    = "Remark (optional)";
            textarea.placeholder = "Add a remark for the student...";
            textarea.required    = false;
            confirm.textContent  = "Confirm approve";
            panel.classList.add("is-approve");
        } else {
            label.textContent    = "Rejection reason (required)";
            textarea.placeholder = "Explain why this request is rejected...";
            textarea.required    = true;
            confirm.textContent  = "Confirm reject";
            panel.classList.add("is-reject");
        }

        panel.hidden = false;
        textarea.focus();
    }

    function closePanel(id) {
        var panel = document.getElementById("panel-" + id);
        panel.hidden = true;
        panel.querySelector("textarea").value = "";
    }
</script>

</body>
</html>