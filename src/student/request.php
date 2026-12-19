<?php
/* ==================================================
   request.php  (STUDENT)
   The student picks a slot (from slots.php), writes
   the topic and purpose, and submits the request.
   (SCBS_03_01, SCBS_03_02, SCBS_03_03)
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

$currentPage = "slots";   // this page belongs to "Available slots"

function e($text): string
{
    return htmlspecialchars((string)$text, ENT_QUOTES, "UTF-8");
}

// Security token (stops forged form submissions)
if (empty($_SESSION["csrf"])) {
    $_SESSION["csrf"] = bin2hex(random_bytes(16));
}

// Unread notification count for the sidebar badge
$stmt = $conn->prepare("SELECT COUNT(*) FROM Notifications WHERE user_id = :u AND is_read = 0");
$stmt->execute([":u" => $studentId]);
$unreadNotifications = (int)$stmt->fetchColumn();


/* ==================================================
   FIND THE SLOT THE STUDENT CHOSE
================================================== */

$slotId = (int)($_GET["slot_id"] ?? $_POST["slot_id"] ?? 0);

$stmt = $conn->prepare(
    "SELECT s.*, u.full_name AS lecturer_name
     FROM consultation_slots s
     JOIN users u ON u.user_id = s.lecturer_id
     WHERE s.slot_id = :id"
);
$stmt->execute([":id" => $slotId]);
$slot = $stmt->fetch(PDO::FETCH_ASSOC);

// Slot does not exist -> go back to the list
if (!$slot) {
    $_SESSION["flash"] = ["error", "That consultation slot could not be found."];
    header("Location: slots.php");
    exit;
}

$isOnline = ($slot["consultation_type"] === "Online");
$place    = $isOnline ? $slot["meeting_link"] : $slot["location"];

$error = "";
$topic = "";
$purpose = "";


/* ==================================================
   HANDLE THE FORM SUBMISSION
================================================== */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $topic   = trim($_POST["topic"] ?? "");
    $purpose = trim($_POST["purpose"] ?? "");

    // Slot start time as a number so we can compare with "now"
    $slotStart = strtotime($slot["slot_date"] . " " . $slot["start_time"]);

    if (!hash_equals($_SESSION["csrf"], $_POST["csrf"] ?? "")) {

        $error = "Invalid request. Please try again.";

    } elseif ($topic === "" || $purpose === "") {

        $error = "Please fill in both the topic and the purpose.";

    } elseif (mb_strlen($topic) > 100) {

        $error = "The topic must be 100 characters or fewer.";

    } elseif ($slotStart === false || $slotStart <= time()) {

        $error = "This slot has already started or passed.";

    } else {

        try {
            // A transaction makes the steps below happen all together or not at all.
            $conn->beginTransaction();

            // FOR UPDATE locks this slot row, so two students clicking at the
            // same moment cannot both book it (prevents double booking).
            $stmt = $conn->prepare("SELECT status FROM consultation_slots WHERE slot_id = :id FOR UPDATE");
            $stmt->execute([":id" => $slotId]);
            $slotStatus = $stmt->fetchColumn();

            // Is there already a Pending or Approved request on this slot?
            $stmt = $conn->prepare(
                "SELECT COUNT(*) FROM ConsultationRequests
                 WHERE slot_id = :id AND status IN ('Pending', 'Approved')"
            );
            $stmt->execute([":id" => $slotId]);
            $activeRequests = (int)$stmt->fetchColumn();

            if ($slotStatus !== "available" || $activeRequests > 0) {

                // Somebody else got it first -> show the "unavailable" message
                $conn->rollBack();
                $_SESSION["flash"] = ["error", "Sorry, this slot is no longer available. It has already been taken."];
                header("Location: slots.php");
                exit;
            }

            // Save the request
            $stmt = $conn->prepare(
                "INSERT INTO ConsultationRequests (student_id, slot_id, topic, purpose, status)
                 VALUES (:student, :slot, :topic, :purpose, 'Pending')"
            );
            $stmt->execute([
                ":student" => $studentId,
                ":slot"    => $slotId,
                ":topic"   => $topic,
                ":purpose" => $purpose,
            ]);
            $requestId = (int)$conn->lastInsertId();

            // Notify the lecturer (SCBS_03_03)
            $message = "New request \"" . $topic . "\" from " . $userName
                     . " on " . date("d M Y", strtotime($slot["slot_date"])) . ".";

            $stmt = $conn->prepare(
                "INSERT INTO Notifications (user_id, request_id, message, is_read, created_at)
                 VALUES (:lecturer, :request, :message, 0, NOW())"
            );
            $stmt->execute([
                ":lecturer" => $slot["lecturer_id"],
                ":request"  => $requestId,
                ":message"  => mb_substr($message, 0, 255),
            ]);

            $conn->commit();

            $_SESSION["flash"] = ["success", "Your request was sent. Please wait for the lecturer to respond."];
            header("Location: my_requests.php");
            exit;

        } catch (Throwable $ex) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            $error = "Something went wrong while saving your request. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ConsultSync - Request Consultation</title>
    <link rel="stylesheet" href="../assets/css/student.css">
    <link rel="stylesheet" href="../assets/css/student_pages.css">
</head>

<body>

<div class="app">

    <?php include __DIR__ . "/../includes/student_sidebar.php"; ?>

    <main class="main">

        <h1 class="sp-title">Request consultation</h1>
        <p class="sp-sub">Tell the lecturer what you would like to discuss.</p>

        <?php if ($error !== ""): ?>
            <div class="flash error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="request.php" class="form-box">

            <input type="hidden" name="csrf" value="<?= e($_SESSION["csrf"]) ?>">
            <input type="hidden" name="slot_id" value="<?= (int)$slotId ?>">

            <!-- Summary of the chosen slot -->
            <div class="slot-summary">
                <strong>Lecturer:</strong> <?= e($slot["lecturer_name"]) ?><br>
                <strong>Date:</strong> <?= e(date("D, j M Y", strtotime($slot["slot_date"]))) ?><br>
                <strong>Time:</strong>
                <?= e(date("g:i A", strtotime($slot["start_time"]))) ?> -
                <?= e(date("g:i A", strtotime($slot["end_time"]))) ?><br>
                <strong>Type:</strong> <?= e($slot["consultation_type"]) ?><br>
                <strong><?= $isOnline ? "Meeting link" : "Location" ?>:</strong> <?= e($place) ?>
            </div>

            <label for="topic">Topic <span class="req">*</span></label>
            <input type="text" id="topic" name="topic" maxlength="100"
                   value="<?= e($topic) ?>" placeholder="e.g. Final year project discussion" required>

            <label for="purpose">Purpose <span class="req">*</span></label>
            <textarea id="purpose" name="purpose" rows="4" maxlength="500"
                      placeholder="Explain what you need help with..." required><?= e($purpose) ?></textarea>
            <div class="hint">Maximum 500 characters.</div>

            <div class="form-buttons">
                <button type="submit" class="sp-btn">Submit request</button>
                <a href="slots.php" class="sp-btn white">Back to slots</a>
            </div>

        </form>

    </main>

</div>

<script>
    function toggleMenu() {
        document.getElementById("sidebar").classList.toggle("collapsed");
    }
</script>

</body>
</html>
