<?php
// Shared setup for every student page: session, role guard, database, helper functions.

date_default_timezone_set("Asia/Kuala_Lumpur");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/functions.php";   // h(), fmtDate(), timeAgo(), csrf, notifications ...

// Only logged-in students may open student pages
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "student") {
    header("Location: ../auth/login.php");
    exit;
}

$studentId = (int) $_SESSION["user_id"];        // users.user_id
$userName  = $_SESSION["name"];
$userId    = $_SESSION["university_id"];        // e.g. UUM001
$now       = date("Y-m-d H:i:s");               // PHP time, used for every time comparison

// Unread notification count for the sidebar badge
$stmt = $conn->prepare("SELECT COUNT(*) FROM Notifications WHERE user_id = :u AND is_read = 0");
$stmt->execute([":u" => $studentId]);
$unreadNotifications = (int) $stmt->fetchColumn();
