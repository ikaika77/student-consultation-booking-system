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

$currentPage = "notifications";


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

function timeAgo(string $datetime): string
{
    $ts = strtotime($datetime);
    if ($ts === false) {
        return $datetime;
    }

    $diff = time() - $ts;
    if ($diff < 60) {
        return "Just now";
    }
    if ($diff < 3600) {
        $m = (int)floor($diff / 60);
        return $m . " minute" . ($m === 1 ? "" : "s") . " ago";
    }
    if ($diff < 86400) {
        $h = (int)floor($diff / 3600);
        return $h . " hour" . ($h === 1 ? "" : "s") . " ago";
    }
    if ($diff < 172800) {
        return "Yesterday, " . date("g:i A", $ts);
    }
    return date("d M Y, g:i A", $ts);
}


/* ==================================================
   SECURITY TOKEN
================================================== */

if (empty($_SESSION["csrf"])) {
    $_SESSION["csrf"] = bin2hex(random_bytes(16));
}

/* ==================================================
   HANDLE MARK ALL AS READ / VIEW SINGLE NOTIFICATION
================================================== */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (hash_equals($_SESSION["csrf"], $_POST["csrf"] ?? "")) {
        $action = $_POST["action"] ?? "";

        if ($action === "mark_all_read") {
            dbExec(
                "UPDATE Notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0",
                [$lecturerId]
            );
        }
    }

    header("Location: notifications.php");
    exit;
}

// Optional: mark a single notification as read when clicking "View"
if (isset($_GET["read"]) && (int)$_GET["read"] > 0) {
    $notifId = (int)$_GET["read"];
    dbExec(
        "UPDATE Notifications SET is_read = 1 WHERE notification_id = ? AND user_id = ?",
        [$notifId, $lecturerId]
    );
    header("Location: requests.php");
    exit;
}


/* ==================================================
   LOAD NOTIFICATIONS
================================================== */

$notifications = dbQuery(
    "SELECT notification_id, request_id, message, is_read, created_at
     FROM Notifications
     WHERE user_id = ?
     ORDER BY created_at DESC, notification_id DESC",
    [$lecturerId]
);

$unreadNotifications = 0;
foreach ($notifications as $n) {
    if ((int)$n["is_read"] === 0) {
        $unreadNotifications++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <!-- ==================================================
         PAGE SETTINGS
    ================================================== -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ConsultSync - Lecturer Notifications</title>
    <link rel="stylesheet" href="../assets/css/lecturer.css">
    <link rel="stylesheet" href="../assets/css/notifications.css">
</head>

<body>

<!-- ==================================================
     MAIN APP CONTAINER
================================================== -->

<div class="app">

    <!-- LEFT SIDEBAR -->
    <?php include __DIR__ . "/../includes/lecturer_sidebar.php"; ?>

    <!-- ==================================================
         RIGHT SIDE / MAIN CONTENT
    ================================================== -->

    <main class="main">

        <!-- PAGE HEADER -->
        <div class="page-header">

            <div>
                <h1 class="page-title">Notifications</h1>
                <p class="page-sub"><?= (int)$unreadNotifications ?> unread.</p>
            </div>

            <!-- Mark all notifications as read -->
            <form method="post" action="notifications.php" style="margin: 0;">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                <input type="hidden" name="action" value="mark_all_read">
                <button class="btn-outline" type="submit" <?= $unreadNotifications === 0 ? 'disabled' : '' ?>>
                    Mark all as read
                </button>
            </form>

        </div>


        <!-- NOTIFICATION LIST -->
        <div class="notif-list">

            <?php if (!$notifications): ?>

                <div class="notif-empty">
                    No notifications yet.
                </div>

            <?php else: ?>

                <?php foreach ($notifications as $item): ?>
                    <?php
                        $notifId  = (int)$item["notification_id"];
                        $isUnread = ((int)$item["is_read"] === 0);
                        $msg      = (string)$item["message"];
                        $msgLower = strtolower($msg);

                        // Match CSS classes in notifications.css (.approved, .rejected, .submitted)
                        if (strpos($msgLower, "cancel") !== false || strpos($msgLower, "reject") !== false) {
                            $iconClass = "rejected";
                            $iconChar  = "✕";
                        } elseif (strpos($msgLower, "new") !== false || strpos($msgLower, "request") !== false || strpos($msgLower, "submit") !== false) {
                            $iconClass = "approved";
                            $iconChar  = "+";
                        } else {
                            $iconClass = "submitted";
                            $iconChar  = "!";
                        }
                    ?>

                    <div class="notif <?= $isUnread ? 'unread' : '' ?>">

                        <div class="notif-icon <?= e($iconClass) ?>">
                            <?= e($iconChar) ?>
                        </div>

                        <div>
                            <div class="notif-title">
                                <?= e($msg) ?>
                                <?php if ($isUnread): ?>
                                    <span class="tag-new">New</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <a href="notifications.php?read=<?= $notifId ?>" class="notif-view">
                            View
                        </a>

                        <span class="notif-time">
                            <?= e(timeAgo($item["created_at"])) ?>
                        </span>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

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
