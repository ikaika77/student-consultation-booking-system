
<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "lecturer") {
    header("Location: ../auth/login.php");
    exit;
}

$userName = $_SESSION["name"];
$userId = $_SESSION["university_id"];

$currentPage = "slots";
$unreadNotifications = 0;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>ConsultSync - Create Slots</title>
    <link rel="stylesheet" href="../assets/css/lecturer.css"> <!-- link to the CSS file for styling the lecturer dashboard -->
</head>

<body>

<div class="app">

    <!-- LEFT SIDEBAR -->
    <?php include __DIR__ . "/../includes/lecturer_sidebar.php"; ?>

    <!-- MAIN CONTENT -->
    <main class="main">

        <h1>Create Consultation Slots</h1>

        <!-- We will build the form here -->

    </main>

</div>

<script>
function toggleMenu() {
    document.getElementById("sidebar").classList.toggle("collapsed");
}
</script>

</body>
</html>
