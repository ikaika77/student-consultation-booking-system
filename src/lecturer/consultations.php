<?php
session_start();

// Only allow logged-in lecturers
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "lecturer") {
    header("Location: ../auth/login.php");
    exit;
}

// Database connection
require_once __DIR__ . "/../config/db.php";

// Get logged-in lecturer's information
$lecturerId = (int)$_SESSION["user_id"];
$userName   = $_SESSION["name"] ?? "Lecturer";
$userId     = $_SESSION["university_id"] ?? "";

$currentPage = "consultations";

/* ==================================================
   DATABASE HELPER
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
   HANDLE COMPLETE / CANCEL
================================================== */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $requestId    = (int)($_POST["request_id"] ?? 0);
    $action       = $_POST["action"] ?? "";
    $cancelReason = mb_substr(trim($_POST["cancel_reason"] ?? ""), 0, 255);

    if (!hash_equals($_SESSION["csrf"], $_POST["csrf"] ?? "")) {

        $_SESSION["flash"] = ["error", "Invalid request. Please try again."];

    } elseif (!in_array($action, ["complete", "cancel"], true) || $requestId <= 0) {

        $_SESSION["flash"] = ["error", "Invalid action."];

    } else {

        $found = dbQuery(
            "SELECT r.request_id, r.student_id, r.slot_id, r.topic, r.purpose, s.slot_date, s.start_time
             FROM ConsultationRequests r
             JOIN consultation_slots s ON s.slot_id = r.slot_id
             WHERE r.request_id = ?
               AND s.lecturer_id = ?
               AND UPPER(r.status) = 'APPROVED'",
            [$requestId, $lecturerId]
        );

        if (!$found) {

            $_SESSION["flash"] = ["error", "Only approved consultations can be updated."];

        } else {

            $req   = $found[0];
            $label = !empty($req["topic"]) ? $req["topic"] : $req["purpose"];
            $date  = date("d M Y", strtotime($req["slot_date"]));

            if ($action === "complete") {

                $changed = dbExec(
                    "UPDATE ConsultationRequests
                     SET status = 'Completed'
                     WHERE request_id = ? AND UPPER(status) = 'APPROVED'",
                    [$requestId]
                );

                if ($changed > 0) {
                    dbExec(
                        "UPDATE consultation_slots SET status = 'available' WHERE slot_id = ?",
                        [$req["slot_id"]]
                    );

                    $message = "Your consultation \"" . $label . "\" on " . $date
                             . " has been marked as completed by " . $userName . ".";

                    try {
                        dbExec(
                            "INSERT INTO Notifications (user_id, request_id, message, is_read, created_at)
                             VALUES (?, ?, ?, 0, NOW())",
                            [$req["student_id"], $requestId, mb_substr($message, 0, 255)]
                        );
                    } catch (Throwable $ex) {
                        // Ignore notification insert error if table isn't ready
                    }

                    $_SESSION["flash"] = ["success", "Consultation marked as completed."];
                } else {
                    $_SESSION["flash"] = ["error", "Unable to update consultation status."];
                }

            } elseif ($action === "cancel") {

                $changed = dbExec(
                    "UPDATE ConsultationRequests
                     SET status = 'Cancelled'
                     WHERE request_id = ? AND UPPER(status) = 'APPROVED'",
                    [$requestId]
                );

                if ($changed > 0) {
                    dbExec(
                        "UPDATE consultation_slots SET status = 'available' WHERE slot_id = ?",
                        [$req["slot_id"]]
                    );

                    $message = "Your approved consultation \"" . $label . "\" on " . $date
                             . " was cancelled by " . $userName . ".";
                    if ($cancelReason !== "") {
                        $message .= " Reason: " . $cancelReason;
                    }

                    try {
                        dbExec(
                            "INSERT INTO Notifications (user_id, request_id, message, is_read, created_at)
                             VALUES (?, ?, ?, 0, NOW())",
                            [$req["student_id"], $requestId, mb_substr($message, 0, 255)]
                        );
                    } catch (Throwable $ex) {
                        // Ignore notification insert error if table isn't ready
                    }

                    $_SESSION["flash"] = ["success", "Consultation cancelled and slot reopened."];
                } else {
                    $_SESSION["flash"] = ["error", "Unable to cancel consultation."];
                }
            }
        }
    }

    header("Location: consultations.php");
    exit;
}

/* ==================================================
   LOAD APPROVED UPCOMING CONSULTATIONS
================================================== */

$flash = $_SESSION["flash"] ?? null;
unset($_SESSION["flash"]);

$rows = dbQuery(
    "SELECT r.request_id, r.topic, r.purpose, r.status,
            u.full_name AS student_name,
            COALESCE(st.matric_no, u.university_id) AS matric_no,
            s.slot_date, s.start_time, s.end_time,
            s.consultation_type AS slot_type, s.location, s.meeting_link
     FROM ConsultationRequests r
     JOIN consultation_slots s ON s.slot_id = r.slot_id
     JOIN users u ON u.user_id = r.student_id
     LEFT JOIN Students st ON st.user_id = r.student_id
     WHERE s.lecturer_id = ?
       AND UPPER(r.status) = 'APPROVED'
     ORDER BY s.slot_date ASC, s.start_time ASC",
    [$lecturerId]
);

$nowTs      = time();
$todoItems  = [];
$dateGroups = [];

foreach ($rows as $row) {
    $endDateTime = strtotime($row["slot_date"] . " " . $row["end_time"]);
    $hasPassed   = ($endDateTime !== false && $endDateTime < $nowTs);

    $row["has_passed"] = $hasPassed;

    if ($hasPassed) {
        $todoItems[] = $row;
    } else {
        $groupKey = $row["slot_date"];
        if (!isset($dateGroups[$groupKey])) {
            $dateGroups[$groupKey] = [
                "label" => date("D, d M Y", strtotime($row["slot_date"])),
                "items" => [],
            ];
        }
        $dateGroups[$groupKey]["items"][] = $row;
    }
}

$pendingRequestsCount = 0;
try {
    $pRows = dbQuery(
        "SELECT COUNT(*) AS total
         FROM ConsultationRequests r
         JOIN consultation_slots s ON s.slot_id = r.slot_id
         WHERE s.lecturer_id = ? AND UPPER(r.status) = 'PENDING'",
        [$lecturerId]
    );
    $pendingRequestsCount = (int)($pRows[0]["total"] ?? 0);
} catch (Throwable $ex) {
    $pendingRequestsCount = 0;
}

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

function renderConsultationCard(array $item, string $csrfToken): void
{
    $requestId   = (int)$item["request_id"];
    $status      = ucfirst(strtolower($item["status"]));
    $isOnline    = (strtolower((string)$item["slot_type"]) === "online");
    $hasPassed   = !empty($item["has_passed"]);
    $studentName = trim((string)($item["student_name"] ?? "Student"));
    $matricNo    = trim((string)($item["matric_no"] ?? ""));
    $studentLine = $matricNo !== "" ? ($studentName . " - " . $matricNo) : $studentName;

    $shortDate = date("D, d M", strtotime($item["slot_date"]));
    $timeRange = strtoupper(date("g:i A", strtotime($item["start_time"])))
               . " - "
               . strtoupper(date("g:i A", strtotime($item["end_time"])));

    $subLine = !empty($item["topic"]) ? $item["topic"] : $item["purpose"];
    ?>
    <article class="consult-card">
        <div class="consult-main">
            <div class="consult-schedule">
                <div class="consult-day"><?= e($shortDate) ?></div>
                <div class="consult-time"><?= e($timeRange) ?></div>
            </div>

            <div class="consult-info">
                <div class="consult-student"><?= e($studentLine) ?></div>
                <div class="consult-sub"><?= e($subLine) ?></div>

                <div class="consult-type-row">
                    <span class="type-badge"><?= $isOnline ? "Online" : "Face - to - face" ?></span>
                </div>

                <?php if ($isOnline && !empty($item["meeting_link"])): ?>
                    <div class="consult-place">
                        <a href="<?= e($item["meeting_link"]) ?>" target="_blank" rel="noopener noreferrer">
                            <?= e($item["meeting_link"]) ?>
                        </a>
                    </div>
                <?php elseif (!$isOnline && !empty($item["location"])): ?>
                    <div class="consult-place"><?= e($item["location"]) ?></div>
                <?php endif; ?>
            </div>

            <div class="consult-actions">
                <span class="status-pill approved"><?= e($status) ?></span>

                <div class="action-stack">
                    <form method="post" action="consultations.php" class="complete-form">
                        <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="request_id" value="<?= $requestId ?>">
                        <input type="hidden" name="action" value="complete">
                        <button type="submit" class="btn-complete">Mark as completed</button>
                    </form>

                    <button type="button" class="btn-cancel-consult"
                            onclick="toggleCancelPanel(<?= $requestId ?>)">Cancel consultation</button>
                </div>
            </div>
        </div>

        <form method="post" action="consultations.php" class="cancel-panel"
              id="cancel-panel-<?= $requestId ?>" hidden>
            <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="request_id" value="<?= $requestId ?>">
            <input type="hidden" name="action" value="cancel">

            <label class="cancel-label" for="cancel-reason-<?= $requestId ?>">
                Cancellation reason 
            </label>
            <input type="text" id="cancel-reason-<?= $requestId ?>" name="cancel_reason"
                   maxlength="255">

            <div class="cancel-panel-actions">
                <button type="submit" class="btn-cancel-confirm">Confirm cancel</button>
                <button type="button" class="btn-cancel-close"
                        onclick="toggleCancelPanel(<?= $requestId ?>)">Keep session</button>
            </div>
        </form>

        <?php if ($hasPassed): ?>
            <div class="passed-notice" role="note">
                This session's time has passed. Mark it as completed to update the record.
            </div>
        <?php endif; ?>
    </article>
    <?php
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ConsultSync - Upcoming Consultations</title>
    <link rel="stylesheet" href="../assets/css/lecturer.css">
    <link rel="stylesheet" href="../assets/css/consultations.css?v=3">
</head>

<body>

<div class="app">

    <?php include __DIR__ . "/../includes/lecturer_sidebar.php"; ?>

    <main class="main">

        <h1 class="page-title">Upcoming consultations</h1>
        <p class="page-sub">Approved sessions in date order. Mark a session as completed once it has taken place.</p>

        <?php if ($flash): ?>
            <div class="flash <?= e($flash[0]) ?>" role="status">
                <?= e($flash[1]) ?>
            </div>
        <?php endif; ?>

        <?php if (!$todoItems && !$dateGroups): ?>

            <div class="empty-box">No approved upcoming consultations found.</div>

        <?php else: ?>

            <?php if ($todoItems): ?>
                <section class="group-section" aria-label="To do consultations">
                    <div class="group-header">
                        <span class="group-pill">TO DO</span>
                    </div>

                    <?php foreach ($todoItems as $item): ?>
                        <?php renderConsultationCard($item, $_SESSION["csrf"]); ?>
                    <?php endforeach; ?>
                </section>
            <?php endif; ?>

            <?php foreach ($dateGroups as $group): ?>
                <section class="group-section" aria-label="<?= e($group["label"]) ?>">
                    <div class="group-header">
                        <span class="group-pill"><?= e($group["label"]) ?></span>
                    </div>

                    <?php foreach ($group["items"] as $item): ?>
                        <?php renderConsultationCard($item, $_SESSION["csrf"]); ?>
                    <?php endforeach; ?>
                </section>
            <?php endforeach; ?>

        <?php endif; ?>

    </main>

</div>

<script>
    function toggleMenu() {
        document.getElementById("sidebar").classList.toggle("collapsed");
    }

    function toggleCancelPanel(id) {
        var panel = document.getElementById("cancel-panel-" + id);
        if (!panel) return;
        panel.hidden = !panel.hidden;
        if (!panel.hidden) {
            var input = panel.querySelector("input[name='cancel_reason']");
            if (input) input.focus();
        }
    }
</script>

</body>
</html>