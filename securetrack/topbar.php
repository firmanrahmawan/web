<header class="global-topbar">
    <div class="topbar-brand">
        <span class="teal">SECURETRACK</span>
        <span class="sub">— SECURITY REPORT & INVESTIGATION</span>
    </div>

    <div class="topbar-right">
        <div class="user-info">
            <div class="user-avatar">
                <?= strtoupper(substr($_SESSION['nama_lengkap'] ?? 'U', 0, 1)) ?>
            </div>
            <div>
                <small>Selamat datang,</small>
                <strong><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'User') ?></strong>
                <span class="text-muted">(<?= htmlspecialchars($_SESSION['role'] ?? '-') ?>)</span>
            </div>
        </div>

        <div class="theme-switch-wrap" onclick="toggleTheme()">
            <span id="themeLabel">Dark Mode</span>
            <div class="switch-pill"></div>
        </div>
    </div>
</header>

<script>
    function applyTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        localStorage.setItem('securetrack_theme', theme);
        const lbl = document.getElementById('themeLabel');
        if (lbl) lbl.textContent = theme === 'dark' ? 'Dark Mode' : 'Light Mode';
    }

    function toggleTheme() {
        const cur = document.documentElement.getAttribute('data-theme') || 'dark';
        applyTheme(cur === 'dark' ? 'light' : 'dark');
    }

    applyTheme(localStorage.getItem('securetrack_theme') || 'dark');
</script>