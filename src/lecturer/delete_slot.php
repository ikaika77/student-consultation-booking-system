
<?php
session_start();

header('Content-Type: application/json');

if (
    !isset($_SESSION["user_id"]) ||
    $_SESSION["role"] !== "lecturer"
) {
    http_response_code(403);

    echo json_encode([
        "success" => false,
        "message" => "Unauthorised access."
    ]);
    exit;
}

require_once "../config/db.php";

$lecturerId = $_SESSION["user_id"];
$slotId = $_POST["slot_id"] ?? null;

if (!$slotId || !filter_var($slotId, FILTER_VALIDATE_INT)) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid consultation slot."
    ]);
    exit;
}

try {
    // Check whether the slot belongs to this lecturer
    // and whether it is safe to delete.
    $sql = "SELECT cs.slot_id
            FROM consultation_slots cs
            WHERE cs.slot_id = :slot_id
              AND cs.lecturer_id = :lecturer_id
              AND cs.status = 'available'
              AND NOT EXISTS (
                  SELECT 1
                  FROM ConsultationRequests cr
                  WHERE cr.slot_id = cs.slot_id
              )";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ':slot_id' => $slotId,
        ':lecturer_id' => $lecturerId
    ]);

    if (!$stmt->fetch()) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "This slot cannot be deleted because it has a booking or consultation history."
        ]);
        exit;
    }

    // Delete the slot.
    $deleteSql = "DELETE FROM consultation_slots
                  WHERE slot_id = :slot_id
                    AND lecturer_id = :lecturer_id
                    AND status = 'available'";

    $deleteStmt = $conn->prepare($deleteSql);

    $deleteStmt->execute([
        ':slot_id' => $slotId,
        ':lecturer_id' => $lecturerId
    ]);

    if ($deleteStmt->rowCount() > 0) {
        echo json_encode([
            "success" => true,
            "message" => "Consultation slot deleted successfully."
        ]);
    } else {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Unable to delete this consultation slot."
        ]);
    }

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "An error occurred while deleting the slot."
    ]);
}
