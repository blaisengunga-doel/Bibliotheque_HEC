<?php
// Usage: set $activeMenu = 'dashboard'|'salles'|'reservations'|'stats' before including
$user = $user ?? ($_SESSION['user'] ?? null);
?>
<aside class="sidebar">
    <div class="sidebar-top">
        <div class="brand">
            <div class="logo">
                <svg viewBox="0 0 24 24" width="24" height="24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M6 4.5h5.5l3 2.5 3-2.5H18a2 2 0 0 1 2 2v12a.75.75 0 0 1-1.16.63L12 15.5l-6.84 3.63A.75.75 0 0 1 4 17.5v-11a2 2 0 0 1 2-2ZM6 6.5v10.5l5.5-2.92V6.5H6Zm6.5 7.08L18 17V6.5h-5.5v7.08Zm-1-7.08V14.08" fill="#0d2e74" stroke="#0d2e74" stroke-width="0.5"/>
                </svg>
            </div>
            <div class="brand-text">HEC - RESERVATIONS 2026</div>
        </div>
        <div class="sidebar-menu">
            <div class="menu-title text-xs font-semibold text-sidebar-foreground/50 uppercase tracking-wider mb-4">Menu principal</div>
            <ul class="menu-list">
        <li class="menu-item"><a href="Index.php" class="<?= ($activeMenu==='dashboard') ? 'active' : '' ?>">
                <span class="menu-icon menu-home">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M4 11.5L12 4l8 7.5V19a1 1 0 0 1-1 1h-4v-4H9v4H5a1 1 0 0 1-1-1v-7.5Z" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
                Tableau de bord
            </a></li>
        <li class="menu-item"><a href="salles.php" class="<?= ($activeMenu==='salles') ? 'active' : '' ?>">
                <span class="menu-icon menu-library">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M6 4h4v16H6V4Zm8 0h4v16h-4V4Z" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M6 4h4m-4 16h4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                        <path d="M14 4h4m-4 16h4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                    </svg>
                </span>
                Salles de lecture
            </a></li>
        <li class="menu-item"><a href="reservations.php" class="<?= ($activeMenu==='reservations') ? 'active' : '' ?>">
                <span class="menu-icon menu-calendar">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect x="4" y="5" width="16" height="15" rx="2" stroke="currentColor" stroke-width="1.6"/>
                        <path d="M16 3v4M8 3v4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                        <path d="M4 9h16" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                    </svg>
                </span>
                Mes réservations
            </a></li>
        <li class="menu-item"><a href="stats.php" class="<?= ($activeMenu==='stats') ? 'active' : '' ?>">
                <span class="menu-icon menu-stats">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M7 16v-6m5 6V8m5 8v-4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                        <path d="M5 20h14" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                    </svg>
                </span>
                Statistiques
            </a></li>
        </ul>
        </div>
    </div>
    <div class="profile-root" id="profileRoot">
        <button id="profileButton" type="button" class="profile-box" aria-haspopup="true" aria-expanded="false">
            <div class="profile-avatar"><?= $user ? strtoupper($user['nom'][0] ?? 'U') : 'U' ?></div>
            <div class="profile-info">
                <strong><?= $user ? htmlspecialchars($user['prenom'] . ' ' . $user['nom']) : 'Invité' ?></strong>
                <span><?= $user ? htmlspecialchars($user['email']) : 'Non connecté' ?></span>
            </div>
        </button>
        <div id="profileMenu" class="profile-menu" role="menu" aria-hidden="true">
            <div class="profile-menu-inner">
                <div class="profile-menu-header">
                    <div class="menu-avatar"><?= $user ? strtoupper($user['nom'][0] ?? 'U') : 'U' ?></div>
                    <div>
                        <div class="profile-menu-name"><?= $user ? htmlspecialchars($user['prenom'] . ' ' . $user['nom']) : 'Invité' ?></div>
                        <div class="profile-menu-email"><?= $user ? htmlspecialchars($user['email']) : 'Non connecté' ?></div>
                    </div>
                </div>
                <a href="account.php" class="profile-menu-link">
                    <span class="profile-menu-icon">
                        <svg viewBox="0 0 24 24" fill="currentColor" width="16" height="16" xmlns="http://www.w3.org/2000/svg">
                            <path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm0 2c-3.314 0-6 1.79-6 4v1h12v-1c0-2.21-2.686-4-6-4z"/>
                        </svg>
                    </span>
                    Gérer le compte
                </a>
                <a href="logout.php" class="profile-menu-link">
                    <span class="profile-menu-icon">
                        <svg viewBox="0 0 24 24" fill="currentColor" width="16" height="16" xmlns="http://www.w3.org/2000/svg">
                            <path d="M16 13v-2H9V8l-5 4 5 4v-3h7zm4-8H12a2 2 0 0 0-2 2v3h2V7h8v10h-8v-3H10v3a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2z"/>
                        </svg>
                    </span>
                    Se déconnecter
                </a>
                <div class="profile-menu-note">Development mode</div>
            </div>
        </div>
    </div>

    <style>
        .sidebar{width:260px;background:#0d2e74;color:#fff;padding:24px 20px;min-height:100vh;box-sizing:border-box;display:flex;flex-direction:column;justify-content:space-between}
        .sidebar-top{display:flex;flex-direction:column;gap:18px}
        .brand{display:flex;align-items:center;gap:14px}
        .logo{width:44px;height:44px;background:#fff;border-radius:14px;display:grid;place-items:center;color:#0d2e74}
        .brand-text{font-size:18px;font-weight:700;letter-spacing:-.02em}
        .menu-title{font-size:11px;letter-spacing:.18em;text-transform:uppercase;color:rgba(255,255,255,0.65);margin:18px 0 14px}
        .menu-list{list-style:none;padding:0;margin:0}
        .menu-item{margin-bottom:10px}
        .menu-item a{display:flex;align-items:center;gap:14px;color:#cbd7ff;text-decoration:none;padding:12px 16px;border-radius:14px;transition:background .2s ease,color .2s ease}
        .menu-item a:hover{background:rgba(255,255,255,0.08);color:#fff}
        .menu-item a .menu-icon{width:34px;height:34px;display:grid;place-items:center;border-radius:12px;background:rgba(255,255,255,0.08);color:#fff}
        .menu-item a .menu-icon svg{width:18px;height:18px}
        .menu-item a.active{background:rgba(255,255,255,0.16);color:#fff}
        .menu-item a.active .menu-icon{background:rgba(255,255,255,0.18)}
        .profile-box{margin-top:auto;padding:14px;border-radius:16px;background:rgba(255,255,255,0.06);display:flex;gap:12px;align-items:center;border:none;cursor:pointer;color:inherit;text-align:left}
        .profile-box:focus{outline:2px solid rgba(255,255,255,0.32);outline-offset:2px}
        .profile-avatar{width:44px;height:44px;border-radius:50%;background:#fff;color:#0a276d;display:grid;place-items:center;font-weight:700}
        .profile-info strong{display:block;font-size:14px}
        .profile-info span{font-size:12px;opacity:0.85}
        .profile-root{position:relative}
        .profile-menu{display:none;position:absolute;right:0;bottom:82px;width:240px;z-index:999;pointer-events:none;opacity:0;transform:translateY(6px);transition:opacity .18s ease,transform .18s ease}
        .profile-menu.open{display:block;pointer-events:auto;opacity:1;transform:translateY(0)}
        .profile-menu-inner{background:#fff;color:#0f172a;border-radius:14px;box-shadow:0 18px 40px rgba(2,6,23,0.14);overflow:hidden}
        .profile-menu-header{padding:14px;display:flex;gap:12px;align-items:center;border-bottom:1px solid #eef2f7}
        .menu-avatar{width:44px;height:44px;border-radius:50%;background:#f3f4f6;display:grid;place-items:center;font-weight:700;color:#0a276d}
        .profile-menu-name{font-weight:700}
        .profile-menu-email{font-size:12px;color:#64748b}
        .profile-menu-link{display:flex;align-items:center;gap:10px;padding:12px 14px;color:#0f172a;text-decoration:none;border-bottom:1px solid #eef2f7}
        .profile-menu-link:last-of-type{border-bottom:none}
        .profile-menu-link:hover{background:#f8fafc}
        .profile-menu-icon{width:32px;height:32px;display:grid;place-items:center;border-radius:10px;background:#f8fafc;color:#0f172a}
        .profile-menu-icon svg{width:16px;height:16px}
        .profile-menu-note{padding:12px 14px;font-size:12px;color:#ea580c;background:linear-gradient(180deg,rgba(234,88,12,0.05),transparent)}
    </style>
    <script>
        (function(){
            var btn = document.getElementById('profileButton');
            var menu = document.getElementById('profileMenu');
            var root = document.getElementById('profileRoot');
            if (!btn || !menu || !root) return;

            function closeMenu() {
                btn.setAttribute('aria-expanded', 'false');
                menu.setAttribute('aria-hidden', 'true');
                menu.classList.remove('open');
            }

            function toggleMenu() {
                var open = btn.getAttribute('aria-expanded') === 'true';
                if (open) {
                    closeMenu();
                } else {
                    btn.setAttribute('aria-expanded', 'true');
                    menu.setAttribute('aria-hidden', 'false');
                    menu.classList.add('open');
                }
            }

            btn.addEventListener('click', function(event) {
                event.stopPropagation();
                toggleMenu();
            });

            document.addEventListener('click', function(event) {
                if (!root.contains(event.target)) {
                    closeMenu();
                }
            });

            document.addEventListener('keydown', function(event) {
                if (event.key === 'Escape') {
                    closeMenu();
                }
            });
        })();
    </script>
</aside>
