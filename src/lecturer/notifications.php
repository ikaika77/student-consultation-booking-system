<?php
session_start();

// Only allow logged-in lecturers
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "lecturer") {
    header("Location: ../auth/login.php");
    exit;
}

// Get logged-in lecturer's information
$userName = $_SESSION["name"];
$userId = $_SESSION["university_id"];

$currentPage = "notifications";

// No notifications yet.
// Later: count unread notifications from the database here.
$unreadNotifications = 0;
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

    <!--------LEFT SIDEBAR--------------->
    <?php include __DIR__ . "/../includes/lecturer_sidebar.php"; ?>

    <!-- ==================================================
     RIGHT SIDE / MAIN CONTENT
    ================================================== -->

    <main class="main">

        <!-- ---------- PAGE HEADER ---------- -->

        <div class="page-header">

            <div>
                <h1 class="page-title">Notifications</h1>
                <p class="page-sub"><?= (int)$unreadNotifications ?> unread.</p>
            </div>

            <!-- Mark all notifications as read -->
            <button class="btn-outline" type="button">
                Mark all as read
            </button>

        </div>


        <!-- ---------- NOTIFICATION LIST ---------- -->

        <div class="notif-list">

            <!-- Empty state: no notifications yet -->
            <div class="notif-empty">
                No notifications yet.
            </div>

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