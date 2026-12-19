<?php
// Shared helper functions used by both student and lecturer pages.
// (formatting, CSRF, flash messages, notifications)

// ---------- HELPER FUNCTIONS ----------

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

function fmtDate(string $date): string
{
    return date("D, j M Y", strtotime($date));
}

function fmtTime(string $time): string
{
    return date("g:i A", strtotime($time));
}

function fmtRange(string $start, string $end): string
{
    return fmtTime($start) . " - " . fmtTime($end);
}

function initials(string $name): string
{
    $out = "";
    foreach (array_slice(preg_split("/\s+/", trim($name)), 0, 2) as $part) {
        $out .= mb_strtoupper(mb_substr($part, 0, 1));
    }
    return $out !== "" ? $out : "?";
}

function timeAgo(string $datetime): string
{
    $diff = time() - strtotime($datetime);
    if ($diff < 60)     return "Just now";
    if ($diff < 3600)   return floor($diff / 60) . " min ago";
    if ($diff < 86400)  return floor($diff / 3600) . " hour" . (floor($diff / 3600) > 1 ? "s" : "") . " ago";
    if ($diff < 172800) return "Yesterday, " . date("g:i A", strtotime($datetime));
    return date("j M Y, g:i A", strtotime($datetime));
}

// Physical location for Face-to-Face, meeting link for Online
function locationHtml(string $type, string $location): string
{
    if ($type === "Online") {
        if (preg_match('#^https?://#i', $location)) {
            return 'Meeting link: <a href="' . h($location) . '" target="_blank" rel="noopener">' . h($location) . '</a>';
        }
        return "Meeting link: " . h($location);
    }
    return h($location);
}

// ----- CSRF protection for forms -----
function csrfToken(): string
{
    if (empty($_SESSION["csrf"])) {
        $_SESSION["csrf"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf"];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrfToken()) . '">';
}

function csrfCheck(): bool
{
    return isset($_POST["csrf"], $_SESSION["csrf"]) && hash_equals($_SESSION["csrf"], $_POST["csrf"]);
}

// ----- One-time messages shown after a redirect -----
function setFlash(string $type, string $message): void
{
    $_SESSION["flash"] = ["type" => $type, "msg" => $message];
}

function getFlash(): ?array
{
    $flash = $_SESSION["flash"] ?? null;
    unset($_SESSION["flash"]);
    return $flash;
}

function renderFlash(?array $flash): void
{
    if ($flash) {
        echo '<p class="flash ' . h($flash["type"]) . '" role="alert">' . h($flash["msg"]) . '</p>';
    }
}

// ----- In-system notification -----
// The Notifications table has no title column, so only the message is stored.
function addNotification(PDO $conn, int $toUserId, string $message, ?int $requestId, string $now): void
{
    $stmt = $conn->prepare(
        "INSERT INTO Notifications (user_id, request_id, message, is_read, created_at)
         VALUES (:u, :r, :m, 0, :c)"
    );
    $stmt->execute([
        ":u" => $toUserId,
        ":r" => $requestId,
        ":m" => mb_substr($message, 0, 255),
        ":c" => $now,
    ]);
}

// Work out what kind of notification a message is (used for the icon and heading).
// Only the text before "Topic:" is checked, so a topic like "Cancel policy" cannot confuse it.
function notifKind(string $message): string
{
    $head = strtolower(preg_split('/topic:/i', $message)[0]);
    if (strpos($head, "approv") !== false) return "approved";
    if (strpos($head, "reject") !== false) return "rejected";
    if (strpos($head, "cancel") !== false) return "cancelled";
    return "submitted";
}

function notifTitle(string $message): string
{
    switch (notifKind($message)) {
        case "approved":  return "Request approved";
        case "rejected":  return "Request rejected";
        case "cancelled": return "Request cancelled";
    }
    return stripos($message, "new request") === 0 ? "New request" : "Request submitted";
}
