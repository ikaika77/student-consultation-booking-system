<?php
session_start();

// Connect to consultsync_db
require_once __DIR__ . "/../config/db.php";
// LOGIN FORM VARIABLES
$message = "";
$isError = false;
$idError = false;
$pwError = false;

$role = "student";
$userId = "";
// PROCESS LOGIN FORM
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Get selected role, ID and password
    $role = $_POST["role"] ?? "student";

    // Only allow student or lecturer
    if (!in_array($role, ["student", "lecturer"], true)) {
        $role = "student";
    }

    $userId = trim($_POST["user_id"] ?? "");
    $password = $_POST["password"] ?? "";


    // CHECK EMPTY FIELDS

    if ($userId === "" || $password === "") {

        $message = "Please enter your ID and password.";
        $isError = true;

        $idError = ($userId === "");
        $pwError = ($password === "");

    } else {

        // FIND USER IN DATABASE

        $sql = "SELECT user_id, university_id, full_name, password, role
                FROM users
                WHERE university_id = :university_id
                LIMIT 1";

        $stmt = $conn->prepare($sql);

        $stmt->execute([
            ":university_id" => $userId
        ]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);


        // VERIFY PASSWORD AND ROLE

        if (
            $user &&
            password_verify($password, $user["password"]) &&
            $user["role"] === $role
        ) {

            // Create a new session ID after successful login
            session_regenerate_id(true);

            // Save logged-in user's information in the session
            $_SESSION["user_id"] = $user["user_id"];
            $_SESSION["university_id"] = $user["university_id"];
            $_SESSION["name"] = $user["full_name"];
            $_SESSION["role"] = $user["role"];


            // REDIRECT BASED ON USER ROLE

            if ($user["role"] === "student") {

                header("Location: ../student/dashboard.php");
                exit;

            } else {

                header("Location: ../lecturer/dashboard.php");
                exit;

            }

        } else {

            // Incorrect ID, password or selected role
            $message = "Invalid ID or password, or incorrect account role.";
            $isError = true;

        }
    }
}
// RESTORE SELECTED ROLE AFTER FORM SUBMISSION
$isLecturer = ($role === "lecturer");

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ConsultSync - Login</title>
    <link rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: 'Calibri';
            font-size: 15px;
            line-height: 1.45;
            color: #1E1B4B;
            background:
                radial-gradient(#E6DBC2 1.3px, transparent 1.3px) 0 0 / 24px 24px,
                #FFF8EC;
        }

        h1, h2 {
            margin: 0;
            font-family: 'Calibri';
        }

        .container {
            display: flex;
            flex-wrap: wrap;
            min-height: 100vh;
        }

        /* ---------- LEFT BANNER ---------- */
        .banner {
            position: relative;
            overflow: hidden;
            flex: 1 1 480px;
            background: linear-gradient(150deg, #2c2a5f 0%, #2a2cc7 100%);
            color: #fff;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 32px;
            padding: 56px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .logo {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            background: #FFC83D;
            color: #1E1B4B;
            border: 2px solid #1E1B4B;
            box-shadow: 2px 2px 0 #1E1B4B;
            font-family: 'Fredoka', sans-serif;
            font-size: 20px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .brand-name { font-family: 'Fredoka', sans-serif; font-weight: 700; font-size: 20px; }
        .brand-sub  { font-size: 13px; color: #fff; }

        .banner-text {
            display: flex;
            flex-direction: column;
            gap: 16px;
            max-width: 460px;
        }

        .banner-text h2 {
            font-size: 44px;
            line-height: 1.1;
            font-weight: 700;
        }

        .banner-text p {
            margin: 0;
            font-size: 16px;
            color: #fff;
        }

        .banner-note { margin: 0; font-size: 13px; color: #fff; }

        /* ---------- RIGHT LOGIN ---------- */
        .login-section {
            flex: 1 1 480px;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px 24px;
        }

        .login-form {
            width: 100%;
            max-width: 420px;
            background: #fff;
            border: 2px solid #1E1B4B;
            border-radius: 18px;
            box-shadow: 7px 7px 0 #6b6eff;
            padding: 32px;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .login-form h2 { font-size: 28px; font-weight: 700; }
        .login-form .lead { margin: 4px 0 0; color: #5A5780; font-weight: 600; }

        .toggle {
            display: flex;
            gap: 4px;
            padding: 4px;
            background: #EFE9FF;
            border: 2px solid #1E1B4B;
            border-radius: 14px;
        }

        .toggle button {
            flex: 1;
            min-height: 44px;
            border: 2px solid transparent;
            border-radius: 10px;
            background: transparent;
            color: #1E1B4B;
            font: 800 14px 'Nunito', system-ui, sans-serif;
            cursor: pointer;
        }

        .toggle button.active {
            background: #FFC83D;
            border-color: #1E1B4B;
            color: #1E1B4B;
        }

        .field { display: flex; flex-direction: column; gap: 6px; }

        label { font-weight: 800; font-size: 14px; }
        .req  { color: #D6264F; }

        input[type="text"],
        input[type="password"] {
            width: 100%;
            min-height: 44px;
            padding: 0 12px;
            font: inherit;
            color: #1E1B4B;
            background: #fff;
            border: 2px solid #1E1B4B;
            border-radius: 12px;
        }

        input:focus {
            outline: 3px solid #FFC83D;
            outline-offset: 1px;
        }

        /* Eye toggle */
        .password-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .password-wrapper input {
            padding-right: 45px;
        }

        .toggle-password {
            position: absolute;
            right: 12px;
            background: none;
            border: none;
            cursor: pointer;
            color: #5A5780;
            font-size: 18px;
            padding: 4px;
        }

        input.bad { border-color: #D6264F; }

        .field-error { color: #B0143D; font-size: 13px; font-weight: 700; }

        .login-button {
            width: 100%;
            min-height: 44px;
            padding: 0 18px;
            font: 800 15px 'Nunito', system-ui, sans-serif;
            color: #fff;
            background: #5B3DF5;
            border: 2px solid #1E1B4B;
            border-radius: 14px;
            box-shadow: 3px 3px 0 #1E1B4B;
            cursor: pointer;
            transition: transform .08s, box-shadow .08s;
        }

        .login-button:hover {
            background: #4A2DE0;
            transform: translate(-1px, -1px);
            box-shadow: 5px 5px 0 #1E1B4B;
        }

        .forgot {
            margin: 0;
            font-size: 13px;
            text-align: center;
            color: #5A5780;
        }

        .forgot a { color: #5B3DF5; font-weight: 800; }

        /* ---------- MESSAGES ---------- */
        .message {
            margin: 0;
            padding: 12px 14px;
            font-size: 14px;
            font-weight: 700;
            background: #bfffd8;
            color: #1E1B4B;
        }

        .message.error {
            background: #FFE3EA;
            color: #7D1C1C;
        }
    </style>
</head>

<body>

<div class="container">

    <!-- LEFT SIDE BANNER -->
    <div class="banner">
        <div class="brand">
            <span class="logo">C</span>
            <div>
                <div class="brand-name">ConsultSync</div>
                <div class="brand-sub">Student Consultation Booking System</div>
            </div>
        </div>

        <div class="banner-text">
            <h2>One place to book, approve and track consultations.</h2>
            <p>Students see which slots are available and choose one. Lecturers publish slots and respond to requests. No more chasing WhatsApp messages.</p>
        </div>

        <p class="banner-note">Works in Google Chrome, Microsoft Edge and Mozilla Firefox.</p>
    </div>

    <!-- RIGHT SIDE LOGIN FORM -->
    <div class="login-section">

        <form class="login-form" method="POST" action="" novalidate>

            <div>
                <h2>Login</h2>
                <p class="lead">Choose your role and sign in with your university account.</p>
            </div>

            <?php if ($message !== ""): ?>
                <p class="message<?= $isError ? ' error' : '' ?>" role="alert">
                    <?= htmlspecialchars($message) ?>
                </p>
            <?php endif; ?>

            <!-- Student / Lecturer Toggle -->
            <div class="toggle" role="group" aria-label="Role">
                <button type="button" id="studentBtn"
                        class="<?= $isLecturer ? '' : 'active' ?>"
                        onclick="selectRole('student')">
                    Student
                </button>

                <button type="button" id="lecturerBtn"
                        class="<?= $isLecturer ? 'active' : '' ?>"
                        onclick="selectRole('lecturer')">
                    Lecturer
                </button>
            </div>

            <input type="hidden" name="role" id="role" value="<?= $isLecturer ? 'lecturer' : 'student' ?>">

            <!-- ID Field -->
            <div class="field">
                <label for="user_id" id="idLabel"><?= $isLecturer ? 'Staff ID' : 'Student ID' ?> <span class="req">*</span></label>
                <input type="text" name="user_id" id="user_id"
                       value="<?= htmlspecialchars($userId) ?>"
                       placeholder="<?= $isLecturer ? 'Enter your Staff ID' : 'Enter your Student ID' ?>"
                       autocomplete="username"
                       class="<?= $idError ? 'bad' : '' ?>"
                       <?= $idError ? 'aria-invalid="true" aria-describedby="idError"' : '' ?>>
                <?php if ($idError): ?>
                    <span class="field-error" id="idError">ID is required.</span>
                <?php endif; ?>
            </div>

            <!-- Password Field -->
            <div class="field">
                <label for="password">Password <span class="req">*</span></label>
                <div class="password-wrapper">
                    <input type="password" name="password" id="password"
                           placeholder="Enter your password"
                           autocomplete="current-password"
                           class="<?= $pwError ? 'bad' : '' ?>"
                           <?= $pwError ? 'aria-invalid="true" aria-describedby="pwError"' : '' ?>>
                    <!-- Password visibility toggle -->
                    <button type="button"
                            class="toggle-password"
                            id="togglePassword"
                            onclick="togglePasswordVisibility('password')">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
                <?php if ($pwError): ?>
                    <span class="field-error" id="pwError">Password is required.</span>
                <?php endif; ?>
            </div>

            <!-- Login Button -->
            <button type="submit" class="login-button" id="loginBtn">
                <?= $isLecturer ? 'Login as Lecturer' : 'Login as Student' ?>
            </button>

            <!-- Forgot your password? -->
            <p class="forgot">
                Forgot your password? Contact the faculty office
                <a href="tel:+60123456789">here</a>.
            </p>

        </form>

    </div>

</div>

<script>
    function selectRole(role) {

        document.getElementById("role").value = role;

        const studentBtn  = document.getElementById("studentBtn");
        const lecturerBtn = document.getElementById("lecturerBtn");

        const idLabel  = document.getElementById("idLabel");
        const idInput  = document.getElementById("user_id");
        const loginBtn = document.getElementById("loginBtn");

        const star = ' <span class="req">*</span>';

        if (role === "student") {

            studentBtn.classList.add("active");
            lecturerBtn.classList.remove("active");

            idLabel.innerHTML = "Student ID" + star;
            idInput.placeholder = "Enter your Student ID";
            loginBtn.textContent = "Login as Student";

        } else {

            lecturerBtn.classList.add("active");
            studentBtn.classList.remove("active");

            idLabel.innerHTML = "Staff ID" + star;
            idInput.placeholder = "Enter your Staff ID";
            loginBtn.textContent = "Login as Lecturer";
        }
    }

    function togglePasswordVisibility(inputId) {
        const passwordInput = document.getElementById(inputId);
        const toggleButton = document.getElementById("togglePassword");
        const eyeIcon = toggleButton.querySelector("i");

        if (passwordInput.type === "password") {
            passwordInput.type = "text";
            eyeIcon.classList.replace("fa-eye", "fa-eye-slash");//Password visible →  Crossed-out eye
        } else {
            passwordInput.type = "password";
            eyeIcon.classList.replace("fa-eye-slash", "fa-eye"); //Password hidden →  Open eye.
        }
    }
</script>

</body>
</html>