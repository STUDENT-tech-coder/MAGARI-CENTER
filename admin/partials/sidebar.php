<div class="sidebar" id="admin-sidebar">
    <div class="sidebar-logo">
        <h2>MAGARI CENTER</h2>
        <p>Admin Panel</p>
    </div>

    <button class="admin-hamburger" id="admin-hamburger" onclick="toggleAdminMenu()">
        <span></span>
        <span></span>
        <span></span>
    </button>

    <nav class="sidebar-nav" id="sidebar-nav">
        <div class="nav-section">Main</div>
        <a href="index.php"
           class="<?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : '' ?>">
            Dashboard
        </a>

        <div class="nav-section">Inventory</div>
        <a href="cars.php"
           class="<?= basename($_SERVER['PHP_SELF']) === 'cars.php' ? 'active' : '' ?>">
            All Cars
        </a>
        <a href="add-car.php"
           class="<?= basename($_SERVER['PHP_SELF']) === 'add-car.php' ? 'active' : '' ?>">
           Add New Car
        </a>

        <div class="nav-section">Customers</div>
        <a href="test-drives.php"
   class="<?= basename($_SERVER['PHP_SELF']) === 'test-drives.php' ? 'active' : '' ?>">
    <span class="nav-icon"></span> Test Drives
</a>
        <a href="inquiries.php"
           class="<?= basename($_SERVER['PHP_SELF']) === 'inquiries.php' ? 'active' : '' ?>">
            Inquiries
            <?php
            if (file_exists('../includes/db.php')) {
                include_once '../includes/db.php';
                $unread = $pdo->query("SELECT COUNT(*) FROM inquiries WHERE is_read = 0")->fetchColumn();
                if ($unread > 0) echo "<span style='background:#d90429;color:white;border-radius:10px;padding:1px 7px;font-size:11px;margin-left:auto;'>$unread</span>";
            }
            ?>
        </a>

        <div class="nav-section">Account</div>
        <a href="change-password.php"
           class="<?= basename($_SERVER['PHP_SELF']) === 'change-password.php' ? 'active' : '' ?>">
           Change Password
        </a>

        <div class="nav-section">Website</div>
        <a href="../index.html" target="_blank">
            View Website
        </a>

        <a href="logout.php" style="color:#ff6b6b;margin-top:auto;">
            Logout
        </a>
    </nav>

    <div class="sidebar-bottom">
        <a href="logout.php">Logout — <?= htmlspecialchars($_SESSION['admin_user'] ?? '') ?></a>
    </div>
</div>

<!-- Dark overlay -->
<div class="admin-overlay" id="admin-overlay" onclick="toggleAdminMenu()"></div>

<script>
function toggleAdminMenu() {
    const sidebar  = document.getElementById('admin-sidebar');
    const nav      = document.getElementById('sidebar-nav');
    const btn      = document.getElementById('admin-hamburger');
    const overlay  = document.getElementById('admin-overlay');

    sidebar.classList.toggle('mobile-open');
    btn.classList.toggle('open');
    overlay.classList.toggle('show');
    document.body.style.overflow = sidebar.classList.contains('mobile-open') ? 'hidden' : '';
}

document.querySelectorAll('.sidebar-nav a').forEach(link => {
    link.addEventListener('click', function() {
        const sidebar = document.getElementById('admin-sidebar');
        const btn     = document.getElementById('admin-hamburger');
        const overlay = document.getElementById('admin-overlay');
        sidebar.classList.remove('mobile-open');
        btn.classList.remove('open');
        overlay.classList.remove('show');
        document.body.style.overflow = '';
    });
});
</script>