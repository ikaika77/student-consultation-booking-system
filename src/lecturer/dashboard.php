<?php
// ==================================================
// 1. PAGE DATA
// ==================================================

// Temporary user information (replace with session data after login)
$userName = "Lecturer Name";
$userId = "L00000";

// Current page controls which navigation link is highlighted
// Options: dashboard | slots | requests | consultation | notifications
$currentPage = "dashboard";

// Number of unread notifications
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

    <!-- ==================================================
         3. CSS STYLING
    ================================================== -->
    <style>

        /* ---------- GENERAL PAGE STYLING ---------- */

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: 'Calibri';
            font-size: 15px;
            line-height: 1.45;
            color: #1E1B4B;

            /* Background colours and pattern */
            background:
                radial-gradient(circle at 100% 0, #FFD3E6 0, rgba(255,211,230,0) 340px),
                radial-gradient(circle at 0 100%, #CFF5E7 0, rgba(207,245,231,0) 360px),
                radial-gradient(#E6DBC2 1.3px, transparent 1.3px) 0 0 / 24px 24px,
                #FFF8EC;
        }

        a {
            color: inherit;
            text-decoration: none;
        }


        /* ---------- MAIN APP LAYOUT ---------- */

        .app {
            display: flex;
            flex-wrap: wrap;
            min-height: 100vh;
        }


        /* ==================================================
           4. SIDEBAR
        ================================================== */

        .sidebar {
            flex: 0 0 248px;
            display: flex;
            flex-direction: column;
            gap: 20px;
            padding: 24px 16px;
            color: #fff;

            background: linear-gradient(150deg, #2c2a5f 0%, #2a2cc7 100%);
            border-right: 3px solid #1E1B4B;
        }


        /* ---------- 4.1 BRAND / LOGO ---------- */

        .brand {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 0 8px;
        }

        .brand-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .logo {
            width: 36px;
            height: 36px;
            flex: none;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;

            background: #FFC83D;
            color: #1E1B4B;
            border: 2px solid #1E1B4B;
            box-shadow: 2px 2px 0 #1E1B4B;

            font-family: 'Fredoka', sans-serif;
            font-size: 20px;
            font-weight: 700;
        }

        .brand-name {
            font-family: 'Fredoka', sans-serif;
            font-weight: 700;
            font-size: 18px;
        }

        .brand-sub {
            font-size: 12px;
            color: #EDE7FF;
        }


        /* ---------- 4.2 SIDEBAR TOGGLE BUTTON ---------- */

        .menu-toggle {
            background: #fff;
            color: #6d6d6d;
            border: none;
            border-radius: 6px;
            padding: 5px 9px;
            font-size: 20px;
            cursor: pointer;
            flex-shrink: 0;
        }


        /* ---------- 4.3 NAVIGATION MENU ---------- */

        .nav {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .nav a {
            display: flex;
            justify-content: space-between;
            align-items: center;
            min-height: 44px;
            padding: 0 12px;

            border: 2px solid transparent;
            border-radius: 12px;

            color: #F4F0FF;
            font-weight: 700;
        }

        /* Navigation hover effect */
        .nav a:hover {
            background: rgba(255,255,255,.18);
        }

        /* Highlight the current page */
        .nav a.active {
            color: #FFC83D;
            font-weight: 800;
        }


        /* ---------- 4.4 NOTIFICATION BADGE ---------- */

        .badge {
            padding: 2px 8px;
            border: 2px solid #fff;
            border-radius: 999px;

            background: #1E1B4B;
            color: #fff;

            font-size: 12px;
            font-weight: 800;
        }


        /* ---------- 4.5 USER PROFILE ---------- */

        .user {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 8px;

            border-top: 2px dashed rgba(255,255,255,.35);
        }

        .avatar {
            width: 36px;
            height: 36px;
            flex: none;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;

            background: #2DD4A7;
            color: #1E1B4B;
            border: 2px solid #1E1B4B;

            font-size: 13px;
            font-weight: 800;
        }

        .user-name {
            font-weight: 700;
            font-size: 14px;
        }

        .user-role {
            font-size: 12px;
            color: #EDE7FF;
        }


        /* ---------- 4.6 LOGOUT BUTTON ---------- */

        .logout {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;

            border: 2px solid #fff;
            border-radius: 12px;

            color: #fff;
            font-weight: 800;
        }

        .logout:hover {
            background: rgba(255,255,255,.18);
        }


        /* ---------- 4.7 COLLAPSED SIDEBAR ---------- */

        .sidebar.collapsed {
            flex-basis: 75px;
            padding: 24px 10px;
        }

        /* Hide sidebar contents except the toggle button */
        .sidebar.collapsed .brand-info,
        .sidebar.collapsed .nav,
        .sidebar.collapsed .user,
        .sidebar.collapsed .logout {
            display: none;
        }


        /* ==================================================
           5. MAIN CONTENT AREA
        ================================================== */

        .main {
            flex: 999 1 560px;
            min-width: 0;
            padding: 32px 40px;
        }

    </style>
</head>


<body>

<!-- ==================================================
     6. MAIN APP CONTAINER
================================================== -->

<div class="app">


    <!-- ==================================================
         7. LEFT SIDEBAR
    ================================================== -->

    <aside class="sidebar" id="sidebar">


        <!-- ---------- 7.1 BRAND AND MENU TOGGLE ---------- -->

        <div class="brand">

            <!-- Logo and application name -->
            <div class="brand-info">
                <span class="logo">C</span>

                <div>
                    <div class="brand-name">ConsultSync</div>
                    <div class="brand-sub">Consultation Booking</div>
                </div>
            </div>

            <!-- Collapse / expand sidebar button -->
            <button
                class="menu-toggle"
                onclick="toggleMenu()"
                aria-label="Toggle navigation"
                aria-expanded="true"
                type="button">
                ☰
            </button>

        </div>


        <!-- ---------- 7.2 NAVIGATION LINKS ---------- -->

        <nav class="nav" aria-label="Lecturer navigation">

            <!-- Dashboard page -->
            <a href="dashboard.php"
               class="<?= $currentPage === 'dashboard' ? 'active' : '' ?>">
                Dashboard
            </a>

            <!-- Available consultation slots -->
            <a href="slots.php"
               class="<?= $currentPage === 'slots' ? 'active' : '' ?>">
                Create slots
            </a>

            <!-- Lecturer consultation requests -->
            <a href="requests.php"
               class="<?= $currentPage === 'requests' ? 'active' : '' ?>">
                Student requests
            </a>

            <!-- Upcoming consultation -->
            <a href="consultations.php"
               class="<?= $currentPage === 'consultations' ? 'active' : '' ?>">
                Upcoming consultations
            </a>

            <!-- Notifications and unread count -->
            <a href="notifications.php"
               class="<?= $currentPage === 'notifications' ? 'active' : '' ?>">

                Notifications

                <?php if ($unreadNotifications > 0): ?>
                    <span class="badge">
                        <?= (int)$unreadNotifications ?>
                    </span>
                <?php endif; ?>

            </a>

        </nav>


        <!-- ---------- 7.3 USER PROFILE INFORMATION ---------- -->

        <div class="user">

            <!-- First letter of lecturer's name -->
            <div class="avatar">
                <?= htmlspecialchars(strtoupper(substr($userName, 0, 1))) ?>
            </div>

            <!-- Lecturer name and ID -->
            <div>
                <div class="user-name">
                    <?= htmlspecialchars($userName) ?>
                </div>

                <div class="user-role">
                    Lecturer · <?= htmlspecialchars($userId) ?>
                </div>
            </div>

        </div>


        <!-- ---------- 7.4 LOGOUT ---------- -->

        <a href="login.php" class="logout">
            Log out
        </a>

    </aside>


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
