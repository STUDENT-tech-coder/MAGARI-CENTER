(function () {
    // Stop if this script somehow runs twice
    if (window.__navAuthLoaded) return;
    window.__navAuthLoaded = true;

    const nav = document.querySelector('nav');
    const navLinks = document.getElementById('nav-links');
    if (!nav || !navLinks) return;

    fetch('api/user-status.php')
        .then(r => r.json())
        .then(data => {
            // Remove ANY old auth blocks (including old <li> versions)
            document.querySelectorAll('.nav-auth').forEach(el => el.remove());

            const box = document.createElement('div');
            box.className = 'nav-auth';

            if (data.loggedIn) {
                const first = String(data.name || 'User').split(' ')[0];
                box.innerHTML =
                    '<a href="user/profile.php" class="nav-user-link">👤 ' + first + '</a>' +
                    '<a href="auth/logout.php" class="nav-signup-btn nav-logout">Logout</a>';
            } else {
                box.innerHTML =
                    '<a href="auth/login.php" class="nav-user-link">Sign In</a>' +
                    '<a href="auth/signup.php" class="nav-signup-btn">Sign Up</a>';
            }

            // Place it right after the links list (a direct child of <nav>)
            navLinks.insertAdjacentElement('afterend', box);
        })
        .catch(() => {});
})();