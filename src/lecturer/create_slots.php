<?php
// KEEP: Login session and lecturer access protection
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "lecturer") {
    header("Location: ../auth/login.php");
    exit;
}

// KEEP: Display the logged-in lecturer's information
$userName = $_SESSION["name"];
$userId = $_SESSION["university_id"];

// Page information
$currentPage = "slots";
$unreadNotifications = 0;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>ConsultSync - Create Slots</title>

    <link rel="stylesheet"
        href="/student-consultation-booking-system/src/assets/css/lecturer.css?v=1">
</head>

<body>

<div class="app">

    <!-- LEFT SIDEBAR -->
    <?php include __DIR__ . "/../includes/lecturer_sidebar.php"; ?>


    <!-- MAIN CONTENT -->
    <main class="main">

        <h1 class="page-title">Create a Consultation Slot</h1>

        <p class="sub">
            Publish a time slot for students to book a consultation with you.
        </p>


        <div class="columns">

            <!-- CREATE SLOT FORM -->
            <form class="card form-card">

                <h2>Create New Slot</h2>
                <!-- Start and End Time -->
                <div class="row">

                    <div class="field">
                        <label for="date">Date</label>
                        <input
                            type="date"
                            id="date"
                            name="date"
                        >
                    </div>

                    <div class="field">
                        <label for="start_time">Start Time</label>
                        <input
                            type="time"
                            id="start_time"
                            name="start_time"
                        >
                    </div>

                    <div class="field">
                        <label for="end_time">End Time</label>
                        <input
                            type="time"
                            id="end_time"
                            name="end_time"
                        >
                    </div>

                </div>


                <!-- Consultation Type -->
                <fieldset>

                    <legend>Consultation Type</legend>

                    <div class="radios">

                        <label class="radio">
                            <input
                                type="radio"
                                name="type"
                                value="face-to-face"
                                checked
                                onchange="updateType()"
                            >
                            Face-to-Face
                        </label>

                        <label class="radio">
                            <input
                                type="radio"
                                name="type"
                                value="online"
                                onchange="updateType()"
                            >
                            Online
                        </label>

                    </div>

                </fieldset>


                <!-- Location / Meeting Link -->
                <div class="field">

                    <label for="location" id="locationLabel">
                        Location
                    </label>

                    <input
                        type="text"
                        id="location"
                        name="location"
                        placeholder="e.g. Block C, Room C2-14"
                    >

                    <span class="hint" id="locationHint">
                        Students will see this venue on the slot.
                    </span>

                </div>


                <!-- Buttons -->
                <div class="actions">

                    <button type="button" class="btn">
                        Publish Slot
                    </button>

                    <button type="reset" class="btn2">
                        Clear Form
                    </button>

                </div>

            </form>



            <!-- PUBLISHED SLOTS -->
            <section class="card list-card">

                <h2>My Published Slots</h2>


                <!-- Slot 1 -->
                <div class="slot">

                    <div>

                        <div class="slot-when">
                            Monday, 21 December · 10:00 AM – 10:30 AM
                        </div>

                        <div class="slot-where">
                            <span class="tag">Face-to-Face</span>
                            Block C, Room C2-14
                        </div>

                    </div>

                    <span class="chip approved">
                        Booked
                    </span>

                </div>


                <!-- Slot 2 -->
                <div class="slot">

                    <div>

                        <div class="slot-when">
                            Monday, 21 December · 2:00 PM – 2:30 PM
                        </div>

                        <div class="slot-where">
                            <span class="tag">Face-to-Face</span>
                            Block C, Room C2-14
                        </div>

                    </div>

                    <span class="chip avail">
                        Available
                    </span>

                </div>


                <!-- Slot 3 -->
                <div class="slot">

                    <div>

                        <div class="slot-when">
                            Tuesday, 22 December · 9:00 AM – 9:30 AM
                        </div>

                        <div class="slot-where">
                            <span class="tag">Online</span>
                            Online Meeting
                        </div>

                    </div>

                    <span class="chip pending">
                        Request Pending
                    </span>

                </div>


            </section>

        </div>

    </main>

</div>


<!-- JAVASCRIPT -->
<script>

// Sidebar menu toggle
function toggleMenu() {

    document.getElementById("sidebar").classList.toggle("collapsed");

}


// Change location field based on consultation type
function updateType() {

    const selectedType = document.querySelector(
        'input[name="type"]:checked'
    ).value;

    const locationLabel = document.getElementById("locationLabel");
    const locationInput = document.getElementById("location");
    const locationHint = document.getElementById("locationHint");


    if (selectedType === "online") {

        locationLabel.textContent = "Meeting Link";

        locationInput.placeholder =
            "e.g. https://meet.example.edu/yourname";

        locationHint.textContent =
            "Students will receive this link after their request is approved.";

    } else {

        locationLabel.textContent = "Location";

        locationInput.placeholder =
            "e.g. Block C, Room C2-14";

        locationHint.textContent =
            "Students will see this venue on the slot.";

    }

}

</script>

</body>
</html>