<?php
// Default notification count
$unreadNotifications = $unreadNotifications ?? 0;
?>

<aside class="sidebar" id="sidebar">


        <!-- ---------- BRAND AND MENU TOGGLE ---------- -->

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


        <!-- ---------- NAVIGATION LINKS ---------- -->

        <nav class="nav" aria-label="Lecturer navigation">

            <!-- Dashboard page -->
            <a href="dashboard.php"
               class="<?= $currentPage === 'dashboard' ? 'active' : '' ?>">
                Dashboard
            </a>

            <!-- Available consultation slots -->
            <a href="create_slots.php"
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


        <!-- ---------- USER PROFILE INFORMATION ---------- -->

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


        <!-- ---------- LOGOUT ---------- -->

        <a href="../auth/logout.php" class="logout">
            Log out
        </a>

    </aside>
