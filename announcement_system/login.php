<?php
require_once __DIR__ . '/functions.php';
if (is_admin_logged_in()) { header('Location: admin/index.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $stmt = $pdo->prepare('SELECT id, username, password_hash FROM admins WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $admin = $stmt->fetch();
    if ($admin && password_verify($password, $admin['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int)$admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        header('Location: admin/index.php'); exit;
    }
    $error = 'Invalid username or password.';
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin Login</title><link rel="stylesheet" href="assets/style.css"></head><body class="auth-page">
<div class="auth-card"><div class="brand-mark">A</div><h1>Admin Login</h1><p class="muted">Sign in to manage announcements</p>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label>Username</label><input name="username" required autocomplete="username" autofocus><label>Password</label><input type="password" name="password" required autocomplete="current-password"><button class="btn primary full" type="submit">Login</button></form>
<a class="subtle-link" href="user/index.php">View user announcements</a></div></body></html>
