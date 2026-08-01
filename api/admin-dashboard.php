<?php
// admin-dashboard.php – Protected dashboard with session management

// ===========================================================
// SET COOKIE PARAMETERS BEFORE STARTING SESSION
// ===========================================================
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'domain'   => $_SERVER['HTTP_HOST'],
    'secure'   => isset($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Strict'
]);

session_start();

define('SESSION_TIMEOUT', 1800);

function checkSessionTimeout() {
    if (isset($_SESSION['last_activity'])) {
        if (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
            session_unset();
            session_destroy();
            header('Location: admin-login.php?expired=1');
            exit;
        }
    }
    $_SESSION['last_activity'] = time();
}

// ===========================================================
// AUTHENTICATION CHECK
// ===========================================================
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin-login.php');
    exit;
}
checkSessionTimeout();

$username = $_SESSION['admin_username'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Admin Dashboard · RSVP Manager</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@1,500;1,600&family=Fraunces:opsz,wght@9..144,300;9..144,400;9..144,500;9..144,600&family=Inter:wght@300;400;500;600&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { background: #EDE7DA; font-family: 'Inter', 'Poppins', system-ui, sans-serif; color: #362F27; padding: 24px; }
        .dashboard-wrap { max-width: 1280px; margin: 0 auto; background: #FBF7F0; border-radius: 32px; padding: 32px 36px 48px; border: 1px solid #e2dcd0; box-shadow: 0 24px 50px -16px rgba(54,47,39,0.12); }

        /* ---------- Header ---------- */
        .header { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; margin-bottom: 32px; padding-bottom: 16px; border-bottom: 1px solid #e2dcd0; }
        .header-left h1 { font-family: 'Fraunces', serif; font-weight: 500; font-size: 28px; color: #4B5738; }
        .header-left h1 span { font-weight: 300; color: #6E6355; }
        .header-left p.tagline { font-family: 'Cormorant Garamond', 'Fraunces', serif; font-style: italic; font-weight: 600; font-size: 19px; color: #C9A093; margin-top: 2px; letter-spacing: 0.01em; }
        .header-right { display: flex; align-items: center; gap: 20px; }
        .notif-icon { position: relative; cursor: pointer; font-size: 22px; color: #6E6355; transition: color 0.2s; }
        .notif-icon:hover { color: #4B5738; }
        .notif-badge { position: absolute; top: -6px; right: -8px; background: #C9A093; color: #FBF7F0; font-size: 10px; font-weight: 600; width: 18px; height: 18px; border-radius: 50%; display: flex; align-items: center; justify-content: center; pointer-events: none; }
        .profile-dropdown { position: relative; cursor: pointer; }
        .profile-trigger { display: flex; align-items: center; gap: 8px; background: #FFFCF7; padding: 6px 14px 6px 10px; border-radius: 40px; border: 1px solid #e2dcd0; transition: border-color 0.2s, background 0.2s; }
        .profile-trigger:hover { border-color: #7C8967; background: #F5F2EA; }
        .profile-avatar { width: 32px; height: 32px; border-radius: 50%; background: #7C8967; color: #FBF7F0; display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 14px; text-transform: uppercase; }
        .profile-name { font-size: 13px; font-weight: 500; color: #362F27; }
        .profile-arrow { font-size: 10px; color: #6E6355; margin-left: 2px; }
        .dropdown-menu { position: absolute; right: 0; top: calc(100% + 8px); background: #FFFCF7; border: 1px solid #e2dcd0; border-radius: 16px; min-width: 160px; padding: 8px 0; box-shadow: 0 12px 28px rgba(54,47,39,0.12); opacity: 0; visibility: hidden; transform: translateY(-6px); transition: opacity 0.2s, transform 0.2s, visibility 0.2s; z-index: 10; }
        .dropdown-menu.open { opacity: 1; visibility: visible; transform: translateY(0); }
        .dropdown-menu a { display: block; padding: 10px 20px; font-size: 13px; color: #362F27; text-decoration: none; transition: background 0.15s; }
        .dropdown-menu a:hover { background: #F5F2EA; }
        .dropdown-menu .logout-item { color: #8a5a4e; border-top: 1px solid #f1ede6; margin-top: 6px; padding-top: 10px; }
        .dropdown-menu .logout-item:hover { background: #fee2e2; }

        /* ---------- Countdown card ---------- */
        .countdown-card { position: relative; background: linear-gradient(135deg, #4B5738 0%, #3a4429 100%); border-radius: 24px; padding: 28px 32px; margin-bottom: 28px; overflow: hidden; box-shadow: 0 20px 40px -18px rgba(75,87,56,0.5); }
        .countdown-card::before { content: ''; position: absolute; inset: 0; border: 1px solid rgba(251,247,240,0.18); border-radius: 24px; margin: 8px; pointer-events: none; }
        .countdown-top { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; margin-bottom: 20px; }
        .countdown-label { font-size: 12px; text-transform: uppercase; letter-spacing: 0.12em; color: #C9A093; font-weight: 600; }
        .countdown-date { font-family: 'Fraunces', serif; font-size: 20px; font-weight: 500; color: #FBF7F0; }
        .countdown-date span { font-family: 'Cormorant Garamond', serif; font-style: italic; color: #C9A093; }
        .countdown-timer { display: flex; align-items: center; justify-content: center; gap: 18px; flex-wrap: wrap; }
        .countdown-unit { display: flex; flex-direction: column; align-items: center; min-width: 64px; background: rgba(251,247,240,0.08); border: 1px solid rgba(251,247,240,0.15); border-radius: 16px; padding: 12px 8px 10px; }
        .countdown-unit span { font-family: 'Fraunces', serif; font-size: 32px; font-weight: 600; color: #FBF7F0; line-height: 1; font-variant-numeric: tabular-nums; }
        .countdown-unit small { font-size: 10px; text-transform: uppercase; letter-spacing: 0.1em; color: #C9A093; margin-top: 6px; }
        .countdown-divider { font-family: 'Fraunces', serif; font-size: 26px; color: rgba(251,247,240,0.35); }
        @media (max-width: 560px) { .countdown-timer { gap: 10px; } .countdown-unit { min-width: 52px; padding: 10px 6px 8px; } .countdown-unit span { font-size: 24px; } }

        /* ---------- Stats ---------- */
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 16px; margin-bottom: 32px; }
        .stat-card { background: #FFFCF7; padding: 18px 20px; border-radius: 18px; border: 1px solid #e2dcd0; box-shadow: 0 2px 6px rgba(0,0,0,0.02); transition: transform 0.2s, box-shadow 0.2s; }
        .stat-card:hover { transform: translateY(-2px); box-shadow: 0 10px 24px rgba(54,47,39,0.08); }
        .stat-card .label { font-size: 12px; font-weight: 500; text-transform: uppercase; letter-spacing: 0.06em; color: #6E6355; }
        .stat-card .value { font-family: 'Fraunces', serif; font-size: 30px; font-weight: 500; margin-top: 4px; }
        .stat-card.yes .value { color: #16a34a; }
        .stat-card.no .value { color: #dc2626; }
        .stat-card.total .value { color: #4B5738; }
        .stat-card.guests .value { color: #a1683f; }

        .row { margin-bottom: 28px; }
        .chart-card, .table-card { background: #FFFCF7; border-radius: 20px; padding: 24px; border: 1px solid #e2dcd0; width: 100%; }
        .chart-card h3, .table-card h3 { font-family: 'Fraunces', serif; font-weight: 500; font-size: 20px; color: #4B5738; margin-bottom: 4px; }
        .table-card .table-head { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 16px; flex-wrap: wrap; gap: 10px; }
        .subtext { font-size: 12px; color: #9A8F7E; }

        /* ---------- Donut chart with seal (vertical: chart on top, legend below) ---------- */
        .main-row { display: flex; gap: 28px; flex-wrap: wrap; margin-bottom: 28px; }
        .main-row > .countdown-card, .main-row > .chart-card { flex: 1 1 380px; margin-bottom: 0; }
        .table-row { margin-bottom: 12px; }
        .chart-horizontal { display: flex; flex-direction: row; align-items: center; justify-content: center; gap: 36px; flex-wrap: wrap; margin-top: 10px; }
        .chart-legend { display: flex; flex-direction: column; gap: 14px; justify-content: center; flex-wrap: wrap; }
        .chart-wrapper { position: relative; width: 200px; height: 200px; flex-shrink: 0; }
        .chart-center { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); text-align: center; pointer-events: none; }
        .chart-center .rate { font-family: 'Fraunces', serif; font-size: 28px; font-weight: 600; color: #4B5738; line-height: 1; }
        .chart-center .rate-label { font-size: 10px; text-transform: uppercase; letter-spacing: 0.08em; color: #9A8F7E; margin-top: 4px; }
        .legend-item { display: flex; align-items: center; gap: 8px; font-size: 13px; color: #362F27; }
        .legend-item .legend-count { font-family: 'Fraunces', serif; font-weight: 600; font-size: 16px; margin-left: 2px; }
        .legend-dot { width: 11px; height: 11px; border-radius: 50%; display: inline-block; flex-shrink: 0; }
        .legend-dot.yes { background: #16a34a; }
        .legend-dot.no { background: #dc2626; }

        /* ---------- Table ---------- */
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th { text-align: left; padding: 12px 8px 12px 0; border-bottom: 1px solid #e2dcd0; font-weight: 600; color: #4B5738; position: sticky; top: 0; background: #FFFCF7; white-space: nowrap; }
        td { padding: 12px 8px 12px 0; border-bottom: 1px solid #f1ede6; vertical-align: middle; }
        tbody tr { transition: background 0.15s; }
        tbody tr:hover { background: #F8F5EE; }
        .phone-cell { white-space: nowrap; font-variant-numeric: tabular-nums; letter-spacing: 0.02em; }
        .badge { display: inline-block; padding: 4px 12px; border-radius: 30px; font-size: 11px; font-weight: 500; }
        .badge-yes { background: #dcfce7; color: #166534; }
        .badge-no { background: #fee2e2; color: #991b1b; }
        .empty-state { text-align: center; padding: 40px 20px; color: #9A8F7E; font-size: 14px; }

        .view-more-btn { background: #4B5738; color: #FBF7F0; border: none; padding: 9px 20px; border-radius: 30px; font-size: 13px; font-weight: 500; cursor: pointer; white-space: nowrap; transition: background 0.2s, transform 0.15s; }
        .view-more-btn:hover { background: #3a4429; transform: translateY(-1px); }

        /* ---------- Modal ---------- */
        .modal-overlay { position: fixed; inset: 0; background: rgba(54,47,39,0.45); backdrop-filter: blur(2px); display: flex; align-items: center; justify-content: center; z-index: 100; opacity: 0; visibility: hidden; transition: opacity 0.22s ease; padding: 24px; }
        .modal-overlay.open { opacity: 1; visibility: visible; }
        .modal-box { background: #FBF7F0; border-radius: 24px; border: 1px solid #e2dcd0; width: 100%; max-width: 980px; max-height: 86vh; display: flex; flex-direction: column; transform: translateY(14px) scale(0.98); transition: transform 0.22s ease; box-shadow: 0 30px 70px -20px rgba(54,47,39,0.35); }
        .modal-overlay.open .modal-box { transform: translateY(0) scale(1); }
        .modal-header { display: flex; justify-content: space-between; align-items: center; gap: 16px; padding: 22px 26px; border-bottom: 1px solid #e2dcd0; flex-wrap: wrap; }
        .modal-header h2 { font-family: 'Fraunces', serif; font-weight: 500; font-size: 22px; color: #4B5738; }
        .modal-close { background: #F5F2EA; border: 1px solid #e2dcd0; width: 32px; height: 32px; border-radius: 50%; cursor: pointer; font-size: 15px; color: #6E6355; line-height: 1; transition: background 0.15s, color 0.15s; }
        .modal-close:hover { background: #eae4d6; color: #362F27; }
        .modal-search { flex: 1 1 220px; display: flex; align-items: center; gap: 8px; background: #FFFCF7; border: 1px solid #e2dcd0; border-radius: 30px; padding: 8px 16px; }
        .modal-search input { border: none; background: transparent; outline: none; font-size: 13px; width: 100%; color: #362F27; font-family: inherit; }
        .modal-search svg { flex-shrink: 0; color: #9A8F7E; }
        .modal-body { padding: 10px 26px 26px; overflow-y: auto; }
        .modal-count { font-size: 12px; color: #9A8F7E; padding: 14px 26px 0; }

        @media (max-width: 640px) {
            .dashboard-wrap { padding: 20px 16px; }
            .header-left h1 { font-size: 22px; }
            .header-right { gap: 12px; }
            .profile-name { display: none; }
            .modal-header { flex-direction: column; align-items: stretch; }
        }

        /* ---------- Footer ---------- */
        .site-footer { text-align: center; margin-top: 12px; padding-top: 28px; border-top: 1px solid #e2dcd0; }
        .footer-ornament { font-size: 15px; color: #C9A093; letter-spacing: 10px; margin-bottom: 14px; }
        .footer-quote { font-family: 'Cormorant Garamond', serif; font-style: italic; font-weight: 600; font-size: 24px; line-height: 1.4; max-width: 560px; margin: 0 auto; background: linear-gradient(100deg, #4B5738 0%, #a1683f 50%, #C9A093 100%); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .footer-sub { margin-top: 14px; font-size: 11px; letter-spacing: 0.12em; text-transform: uppercase; color: #9A8F7E; }
    </style>
</head>
<body>
<div class="dashboard-wrap">
    <div class="header">
        <div class="header-left">
            <h1>📋 <span>RSVP</span> Manager</h1>
        </div>
        <div class="header-right">
            <div class="notif-icon" title="Notifications">
                🔔
                <span class="notif-badge">0</span>
            </div>
            <div class="profile-dropdown" id="profileDropdown">
                <div class="profile-trigger" onclick="toggleDropdown()">
                    <div class="profile-avatar"><?= htmlspecialchars(substr($username, 0, 1)) ?></div>
                    <span class="profile-name"><?= htmlspecialchars($username) ?></span>
                    <span class="profile-arrow">▼</span>
                </div>
                <div class="dropdown-menu" id="dropdownMenu">
                    <a href="admin-login.php?logout=1" class="logout-item">🚪 Logout</a>
                </div>
            </div>
        </div>
    </div>

    <div class="stats" id="statsContainer">
        <div class="stat-card total"><div class="label">Total Invitees</div><div class="value" id="statTotal">—</div></div>
        <div class="stat-card yes"><div class="label">Attending (Yes)</div><div class="value" id="statYes">—</div></div>
        <div class="stat-card no"><div class="label">Not Attending (No)</div><div class="value" id="statNo">—</div></div>
        <div class="stat-card guests"><div class="label">Total Guests Coming</div><div class="value" id="statGuests">—</div></div>
    </div>


    <div class="main-row">
        <div class="countdown-card">
            <div class="countdown-top">
                <div class="countdown-label">💍 Counting down to</div>
                <div class="countdown-date">September 5, 2026 <span>Our big day</span></div>
            </div>
            <div class="countdown-timer" id="countdownTimer">
                <div class="countdown-unit"><span id="cdDays">00</span><small>Days</small></div>
                <div class="countdown-divider">:</div>
                <div class="countdown-unit"><span id="cdHours">00</span><small>Hours</small></div>
                <div class="countdown-divider">:</div>
                <div class="countdown-unit"><span id="cdMinutes">00</span><small>Minutes</small></div>
                <div class="countdown-divider">:</div>
                <div class="countdown-unit"><span id="cdSeconds">00</span><small>Seconds</small></div>
            </div>
        </div>

        <div class="chart-card">
            <h3>📈 Attendance Breakdown</h3>
            <div class="chart-horizontal">
                <div class="chart-wrapper">
                    <canvas id="attendanceChart" width="200" height="200"></canvas>
                    <div class="chart-center">
                        <div class="rate" id="chartRate">—</div>
                        <div class="rate-label">attending</div>
                    </div>
                </div>
                <div class="chart-legend">
                    <div class="legend-item"><span class="legend-dot yes"></span>Attending<span class="legend-count" id="legendYes">—</span></div>
                    <div class="legend-item"><span class="legend-dot no"></span>Not attending<span class="legend-count" id="legendNo">—</span></div>
                </div>
            </div>
        </div>
    </div>

    <div class="table-row">
        <div class="table-card">
            <div class="table-head">
                <div>
                    <h3>📋 Recent Invitees</h3>
                </div>
                <button class="view-more-btn" id="viewMoreBtn">View more →</button>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Name</th><th>Email</th><th>Phone</th><th>Guests</th><th>Attending</th><th>Message</th></tr>
                    </thead>
                    <tbody id="rsvpTableBody">
                        <tr><td colspan="6" class="empty-state">Loading data…</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <footer class="site-footer">
        <div class="footer-ornament">✦ ❧ ✦</div>
        <div class="footer-sub">Made with love for our wedding day · September 5, 2026</div>
    </footer>
</div>

<!-- ================= View-more modal ================= -->
<div class="modal-overlay" id="modalOverlay">
    <div class="modal-box">
        <div class="modal-header">
            <h2>👥 All Invitees</h2>
            <div class="modal-search">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" id="modalSearch" placeholder="Search by name or email…" />
            </div>
            <button class="modal-close" id="modalCloseBtn" aria-label="Close">✕</button>
        </div>
        <div class="modal-count" id="modalCount"></div>
        <div class="modal-body">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Name</th><th>Email</th><th>Phone</th><th>Guests</th><th>Attending</th><th>Message</th></tr>
                    </thead>
                    <tbody id="modalTableBody"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    function toggleDropdown() {
        document.getElementById('dropdownMenu').classList.toggle('open');
    }
    document.addEventListener('click', function(event) {
        const dropdown = document.getElementById('profileDropdown');
        if (!dropdown.contains(event.target)) {
            document.getElementById('dropdownMenu').classList.remove('open');
        }
    });

    let allInvitees = [];

    async function loadData() {
        try {
            const resp = await fetch('admin.php');
            const json = await resp.json();
            if (!json.success) throw new Error(json.message);
            const { data, stats } = json;
            allInvitees = Array.isArray(data) ? data : [];

            document.getElementById('statTotal').textContent = stats.total;
            document.getElementById('statYes').textContent = stats.yes;
            document.getElementById('statNo').textContent = stats.no;

            const totalGuests = allInvitees
                .filter(r => r.attend === 'yes')
                .reduce((sum, r) => sum + (parseInt(r.guests, 10) || 0), 0);
            document.getElementById('statGuests').textContent = totalGuests;

            const rate = stats.total > 0 ? Math.round((stats.yes / stats.total) * 100) : 0;
            document.getElementById('chartRate').textContent = rate + '%';
            document.getElementById('legendYes').textContent = stats.yes;
            document.getElementById('legendNo').textContent = stats.no;

            renderTable('rsvpTableBody', getRecent(allInvitees, 10));
            drawChart(stats.yes, stats.no);
        } catch (err) {
            console.error(err);
            document.getElementById('rsvpTableBody').innerHTML = `<tr><td colspan="6" class="empty-state">⚠️ Failed to load data: ${err.message}</td></tr>`;
        }
    }

    // Returns the most recent N invitees. Uses created_at/submitted_at/id if present,
    // otherwise falls back to assuming the API returns rows in chronological (oldest-first) order.
    function getRecent(list, n) {
        const dateKey = ['created_at', 'submitted_at', 'timestamp', 'date'].find(k => list.length && list[0][k] !== undefined);
        let sorted;
        if (dateKey) {
            sorted = [...list].sort((a, b) => new Date(b[dateKey]) - new Date(a[dateKey]));
        } else if (list.length && list[0].id !== undefined) {
            sorted = [...list].sort((a, b) => b.id - a.id);
        } else {
            sorted = [...list].reverse();
        }
        return sorted.slice(0, n);
    }

    function renderTable(bodyId, rows) {
        const tbody = document.getElementById(bodyId);
        if (rows.length === 0) {
            tbody.innerHTML = `<tr><td colspan="6" class="empty-state">No RSVPs yet.</td></tr>`;
            return;
        }
        tbody.innerHTML = rows.map(r => `
            <tr>
                <td><strong>${escapeHtml(r.full_name)}</strong></td>
                <td>${escapeHtml(r.email)}</td>
                <td class="phone-cell">${escapeHtml(r.country_code)}&nbsp;${escapeHtml(r.phone)}</td>
                <td>${r.guests}</td>
                <td><span class="badge badge-${r.attend === 'yes' ? 'yes' : 'no'}">${r.attend === 'yes' ? '✅ Yes' : '❌ No'}</span></td>
                <td style="max-width:180px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="${escapeHtml(r.message)}">${escapeHtml(r.message) || '—'}</td>
            </tr>
        `).join('');
    }

    // ---------------- View-more modal ----------------
    const modalOverlay = document.getElementById('modalOverlay');
    const modalSearch = document.getElementById('modalSearch');
    const modalCount = document.getElementById('modalCount');

    function openModal() {
        modalOverlay.classList.add('open');
        modalSearch.value = '';
        renderModalTable(allInvitees);
        document.body.style.overflow = 'hidden';
        setTimeout(() => modalSearch.focus(), 150);
    }
    function closeModal() {
        modalOverlay.classList.remove('open');
        document.body.style.overflow = '';
    }
    function renderModalTable(rows) {
        renderTable('modalTableBody', rows);
        modalCount.textContent = `${rows.length} invitee${rows.length === 1 ? '' : 's'}`;
    }

    document.getElementById('viewMoreBtn').addEventListener('click', openModal);
    document.getElementById('modalCloseBtn').addEventListener('click', closeModal);
    modalOverlay.addEventListener('click', (e) => { if (e.target === modalOverlay) closeModal(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeModal(); });
    modalSearch.addEventListener('input', () => {
        const q = modalSearch.value.trim().toLowerCase();
        const filtered = !q ? allInvitees : allInvitees.filter(r =>
            (r.full_name || '').toLowerCase().includes(q) ||
            (r.email || '').toLowerCase().includes(q)
        );
        renderModalTable(getRecent(filtered, filtered.length));
    });

    // ---------------- Donut chart with center seal ----------------
    let chartInstance = null;
    function drawChart(yes, no) {
        const ctx = document.getElementById('attendanceChart').getContext('2d');
        if (chartInstance) chartInstance.destroy();
        chartInstance = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Attending (Yes)', 'Not Attending (No)'],
                datasets: [{
                    data: [yes, no],
                    backgroundColor: ['#16a34a', '#dc2626'],
                    borderColor: '#FFFCF7',
                    borderWidth: 3,
                    hoverOffset: 6,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                cutout: '72%',
                plugins: { legend: { display: false } },
            }
        });
    }

    // ---------------- Countdown to the wedding ----------------
    const WEDDING_DATE = new Date('2026-09-05T00:00:00');
    function updateCountdown() {
        const now = new Date();
        const diff = WEDDING_DATE - now;
        const timerEl = document.getElementById('countdownTimer');
        if (diff <= 0) {
            timerEl.innerHTML = `<div class="countdown-date" style="font-size:20px;">🎉 They said “I do”!</div>`;
            clearInterval(countdownInterval);
            return;
        }
        const days = Math.floor(diff / (1000 * 60 * 60 * 24));
        const hours = Math.floor((diff / (1000 * 60 * 60)) % 24);
        const minutes = Math.floor((diff / (1000 * 60)) % 60);
        const seconds = Math.floor((diff / 1000) % 60);
        document.getElementById('cdDays').textContent = String(days).padStart(2, '0');
        document.getElementById('cdHours').textContent = String(hours).padStart(2, '0');
        document.getElementById('cdMinutes').textContent = String(minutes).padStart(2, '0');
        document.getElementById('cdSeconds').textContent = String(seconds).padStart(2, '0');
    }
    updateCountdown();
    const countdownInterval = setInterval(updateCountdown, 1000);

    function escapeHtml(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    loadData();
</script>
</body>
</html>