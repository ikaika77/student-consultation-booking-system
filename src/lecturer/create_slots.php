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

$lecturerId = $_SESSION["user_id"];
require_once __DIR__ . "/../config/db.php";
$message = "";
$success = false;

// Display success message after redirect
if (isset($_SESSION["success_message"])) {
    $message = $_SESSION["success_message"];
    $success = true;

    unset($_SESSION["success_message"]); //Removes the stored message so it doesn't appear again after another refresh.
}

// Check if form was submitted
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Retrieve submitted form data
    $date = trim($_POST["date"] ?? "");
    $startTime = trim($_POST["start_time"] ?? "");
    $endTime = trim($_POST["end_time"] ?? "");
    $type = $_POST["type"] ?? "";
    $location = trim($_POST["location"] ?? "");

    date_default_timezone_set("Asia/Kuala_Lumpur");

    // Get current date and time
    $today = date("Y-m-d");
    $currentTime = date("H:i");

    // Validate empty fields
    if (
        $date === "" ||
        $startTime === "" ||
        $endTime === "" ||
        $location === ""
    ) {
        $message = "Please fill in all required fields.";
        $success = false;
    }

    // 4. Added server-side consultation type validation
    elseif (!in_array($type, ["Face-to-Face", "Online"], true)) {
        $message = "Please select a valid consultation type.";
        $success = false;
    }

    // Validate consultation date
    elseif ($date < $today) {
        $message = "Consultation date cannot be in the past.";
        $success = false;
    }

    // Validate start time if consultation is today
    elseif ($date === $today && $startTime <= $currentTime) {
        $message = "Start time must be later than the current time.";
        $success = false;
    }

    // Validate end time
    elseif ($endTime <= $startTime) {
        $message = "End time must be later than start time.";
        $success = false;
    }

    // Insert into database if validation passes
   
// Check for overlapping consultation slots
else {

    $overlapSql = "SELECT slot_id
                   FROM consultation_slots
                   WHERE lecturer_id = :lecturer_id
                   AND slot_date = :slot_date
                   AND start_time < :end_time
                   AND end_time > :start_time
                   LIMIT 1";

    $overlapStmt = $conn->prepare($overlapSql);

    $overlapStmt->execute([
        ':lecturer_id' => $lecturerId,
        ':slot_date' => $date,
        ':start_time' => $startTime,
        ':end_time' => $endTime
    ]);

    if ($overlapStmt->fetch()) {

        $message = "This consultation slot overlaps with an existing slot.";
        $success = false;

    } else {

            // Insert new consultation slot
            $sql = "INSERT INTO consultation_slots
                    (lecturer_id, slot_date, start_time, end_time,
                    consultation_type, location, meeting_link)
                    VALUES
                    (:lecturer_id, :slot_date, :start_time, :end_time,
                    :consultation_type, :location, :meeting_link)";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ':lecturer_id' => $lecturerId,
                ':slot_date' => $date,
                ':start_time' => $startTime,
                ':end_time' => $endTime,
                ':consultation_type' => $type,
                ':location' => $type === "Face-to-Face" ? $location : null,
                ':meeting_link' => $type === "Online" ? $location : null
            ]);

            $_SESSION["success_message"] = "Consultation slot created successfully!";
            header("Location: create_slots.php");
            exit;
        }
    }
}

// --------FOR MY PUBLISHED SLOTS SECTION--------
// Retrieve slots and their latest consultation request
$sql = "SELECT
            consultation_slots.*,
            (
                SELECT ConsultationRequests.status
                FROM ConsultationRequests
                WHERE ConsultationRequests.slot_id = consultation_slots.slot_id
                ORDER BY ConsultationRequests.created_at DESC,
                         ConsultationRequests.request_id DESC
                LIMIT 1
            ) AS request_status
        FROM consultation_slots
        WHERE consultation_slots.lecturer_id = :lecturer_id
        ORDER BY consultation_slots.slot_date, consultation_slots.start_time";

$stmt = $conn->prepare($sql);
$stmt->execute([':lecturer_id' => $lecturerId]);
$slots = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>ConsultSync - Create Slots</title>

    <link rel="stylesheet"
        href="/student-consultation-booking-system/src/assets/css/lecturer.css?v=1">
    <link rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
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
            <form method="POST" class="card form-card">

                <h2>Create New Slot</h2>
                <!-- Display success message -->
                <?php if ($message !== ""):?>
                    <p class="alert <?= $success ? 'success' : 'error' ?>">
                        <?= htmlspecialchars($message) ?>
                    </p>
                    <?php endif; ?>
                <!-- Start and End Time -->
                <div class="row">

                    <div class="field">
                        <label for="date">Date</label>
                        <input
                            type="date"
                            id="date"
                            name="date"
                            min="<?= date('Y-m-d') ?>"
                            required
                        >
                    </div>

                    <div class="field">
                        <label for="start_time">Start Time</label>
                        <input
                            type="time"
                            id="start_time"
                            name="start_time"
                            required
                        >
                    </div>

                    <div class="field">
                        <label for="end_time">End Time</label>
                        <input
                            type="time"
                            id="end_time"
                            name="end_time"
                            required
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
                                value="Face-to-Face"
                                checked
                                onchange="updateType()"
                                required
                            >
                            Face-to-Face
                        </label>

                        <label class="radio">
                            <input
                                type="radio"
                                name="type"
                                value="Online"
                                onchange="updateType()"
                                required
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
                        required
                    >

                    <span class="hint" id="locationHint">
                        Students will see this venue on the slot.
                    </span>

                </div>


                <!-- Buttons -->
                <div class="actions">

                    <button type="submit" class="btn">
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

                <?php if (count($slots) === 0): ?>

                    <p class="empty">
                        You have not published any consultation slots yet.
                    </p>

                <?php else: ?>
                    <div class="published-slots-scroll">
                    <?php foreach ($slots as $slot): ?>

                        <div class="slot">

                            <div>

                                <div class="slot-when">
                                    <?= htmlspecialchars(date("l, d F Y", strtotime($slot['slot_date']))) ?>
                                    ·
                                    <?= htmlspecialchars(date("h:i A", strtotime($slot['start_time']))) ?>
                                    –
                                    <?= htmlspecialchars(date("h:i A", strtotime($slot['end_time']))) ?>
                                </div>

                                <div class="slot-where">

                                    <span class="tag">
                                        <?= htmlspecialchars($slot['consultation_type']) ?>
                                    </span>

                                    <?= htmlspecialchars(
                                        $slot['consultation_type'] === "Online"
                                            ? ($slot['meeting_link'] ?? "")
                                            : ($slot['location'] ?? "")
                                    ) ?>

                                </div>

                            </div>

                            <?php
                                $slotEndDateTime = strtotime(
                                    $slot['slot_date'] . ' ' . $slot['end_time']
                                );

                                $isPast = $slotEndDateTime < time();

                                if ($isPast) {
                                    $displayStatus = 'Passed';
                                } elseif ($slot['status'] === 'available') {
                                    $displayStatus = 'Available';
                                } else {
                                    $displayStatus = $slot['request_status'] ?? 'Booked';
                                }

                                $statusClass = strtolower($displayStatus);
                                // Determine the status displayed in Published Slots
                                if ($statusClass === "available") {
                                    $statusClass = "avail";
                                }

                                $canManage = (
                                    $displayStatus === 'Available' &&
                                    $slot['status'] === 'available'
                                );
                            ?>
                            <div class="slot-actions">
                            <span class="chip <?= htmlspecialchars($statusClass) ?>">
                                    <?= htmlspecialchars($displayStatus) ?>
                            </span>
                            <?php if ($canManage): ?>

                                <!-- DELETE BUTTON -->
                                <button type="button"
                                        class="icon-btn delete-btn"
                                        title="Delete slot"
                                        aria-label="Delete slot"
                                        onclick="deleteSlot(<?= (int)$slot['slot_id'] ?>)">
                                    <i class="fa-solid fa-trash"></i>
                                </button>

                            <?php else: ?>

                                <!-- LOCKED SLOT -->
                                <span class="icon-btn disabled-btn"
                                    title="This slot cannot be deleted">
                                    <i class="fa-solid fa-lock"></i>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    </div>
                <?php endif; ?>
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


    if (selectedType === "Online") {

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

// Confirm deletion of slot
function deleteSlot(slotId) {

    const confirmDelete = confirm(
        "Are you sure you want to delete this consultation slot?"
    );

    if (!confirmDelete) {
        return;
    }

    const formData = new FormData();
    formData.append("slot_id", slotId);

    fetch("delete_slot.php", {
        method: "POST",
        body: formData
    })
    .then(response => response.json())
    .then(data => {

        alert(data.message);

        if (data.success) {
            location.reload();
        }

    })
    .catch(error => {
        console.error("Error:", error);
        alert("Something went wrong. Please try again.");
    })
}
</script>

</body>
</html>