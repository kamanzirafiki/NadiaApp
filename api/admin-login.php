<?php
// admin-login.php – Login with session management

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

// -----------------------------------------------------------
// LOGOUT HANDLER – Process before login check
// -----------------------------------------------------------
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    header('Location: admin-login.php');
    exit;
}

// If already logged in, validate and go to dashboard
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    checkSessionTimeout();
    header('Location: admin-dashboard.php');
    exit;
}

// -----------------------------------------------------------
// LOGIN FORM PROCESSING
// -----------------------------------------------------------
ini_set('display_errors', 1);
error_reporting(E_ALL);
require_once __DIR__ . '/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Please fill in both fields.';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id, username, password_hash FROM admin_users WHERE username = :username");
            $stmt->execute([':username' => $username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_user_id'] = $user['id'];
                $_SESSION['admin_username'] = $user['username'];
                $_SESSION['last_activity'] = time();
                header('Location: admin-dashboard.php');
                exit;
            } else {
                $error = 'Invalid username or password.';
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Admin Login · RSVP Manager</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,300;9..144,400;9..144,500;9..144,600&family=Inter:wght@300;400;500;600&family=Great+Vibes&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        /* (same styles – unchanged) */
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #EDE7DA;
            font-family: 'Inter', 'Poppins', system-ui, sans-serif;
            padding: 20px;
        }
        .login-card {
            max-width: 400px;
            width: 100%;
            background: #FBF7F0;
            border-radius: 28px;
            padding: 48px 36px 42px;
            border: 1px solid #e2dcd0;
            box-shadow: 0 24px 50px -16px rgba(54,47,39,0.2);
            text-align: center;
            position: relative;
        }
        .login-card::before {
            content: '';
            position: absolute;
            top: -4px; left: 30px; right: 30px;
            height: 4px;
            background: linear-gradient(90deg, #7C8967, #B08D57);
            border-radius: 4px;
        }
        .login-icon { font-family: 'Great Vibes', cursive; font-size: 42px; color: #7C8967; margin-bottom: 8px; display: block; }
        .login-title { font-family: 'Fraunces', serif; font-weight: 500; font-size: 24px; color: #4B5738; margin-bottom: 6px; }
        .login-sub { font-size: 13px; color: #6E6355; margin-bottom: 32px; letter-spacing: 0.04em; }
        .form-group { margin-bottom: 20px; text-align: left; }
        .form-group label { display: block; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.08em; color: #6E6355; margin-bottom: 6px; }
        .form-group input { width: 100%; padding: 12px 16px; border: 1px solid #e2dcd0; border-radius: 12px; background: #FFFCF7; font-family: 'Inter', sans-serif; font-size: 14px; color: #362F27; transition: border-color 0.25s, box-shadow 0.25s; }
        .form-group input:focus { outline: none; border-color: #7C8967; box-shadow: 0 0 0 3px rgba(124,137,103,0.15); }
        .btn-login { width: 100%; padding: 14px; background: #4B5738; border: none; border-radius: 40px; color: #FBF7F0; font-weight: 600; font-size: 14px; letter-spacing: 0.06em; text-transform: uppercase; cursor: pointer; transition: background 0.25s, transform 0.15s; }
        .btn-login:hover { background: #5B6A49; transform: translateY(-1px); }
        .error-msg { color: #b91c1c; background: #fee2e2; padding: 10px 16px; border-radius: 10px; font-size: 13px; margin-bottom: 20px; }
        .info-msg { background: #dbeafe; color: #1e40af; padding: 10px 16px; border-radius: 10px; font-size: 13px; margin-bottom: 20px; border-left: 3px solid #2563eb; }
        .back-link { display: inline-block; margin-top: 18px; font-size: 12px; color: #7C8967; text-decoration: none; border-bottom: 1px solid transparent; transition: border-color 0.2s; }
        .back-link:hover { border-bottom-color: #7C8967; }
        .footer-note { margin-top: 24px; font-size: 11px; color: #9A8F7E; }
    </style>
</head>
<body>
    <div class="login-card">
        <span class="login-icon">N &amp; A</span>
        <h1 class="login-title">Admin Access</h1>
        <p class="login-sub">Manage your guest list</p>

        <?php if (isset($_GET['expired'])): ?>
            <div class="info-msg">⏳ Your session has expired. Please log in again.</div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="error-msg"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post" action="">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" placeholder="admin" required autofocus>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn-login">Sign In</button>
        </form>
    </div>
</body>
</html>