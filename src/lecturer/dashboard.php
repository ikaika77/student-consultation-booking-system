<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "lecturer") {
    header("Location: ../auth/login.php");
    exit;
}

$userName = $_SESSION["name"];
$userId = $_SESSION["university_id"];

$currentPage = "dashboard";
$unreadNotifications = 0;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <!-- ==================================================
         2. PAGE SETTINGS
    ================================================== -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ConsultSync - Lecturer Dashboard</title>
    <link rel="stylesheet" href="../assets/css/lecturer.css"> <!-- link to the CSS file for styling the lecturer dashboard -->
</head>


<body>

<!-- ==================================================
     6. MAIN APP CONTAINER
================================================== -->

<div class="app">


    <!-- ==================================================
         7. LEFT SIDEBAR
    ================================================== -->
    <?php include __DIR__ . "/../includes/lecturer_sidebar.php"; ?>
    <!-- ==================================================
         8. RIGHT SIDE / MAIN CONTENT
    ================================================== -->

    <main class="main">

        <!-- Dashboard content will be added -->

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
