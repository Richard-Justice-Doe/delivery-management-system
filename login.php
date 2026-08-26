<?php
require_once __DIR__ . '/includes/functions.php';

if (current_user()) {
    redirect('dashboard.php');
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = post_string('username', 50);
    $password = (string) ($_POST['password'] ?? '');

    $stmt = db()->prepare('SELECT id, username, password_hash, full_name, role FROM users WHERE username = :u LIMIT 1');
    $stmt->execute([':u' => $username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $next = $_SESSION['return_to'] ?? app_url('dashboard.php');
        unset($_SESSION['return_to']);
        header('Location: ' . $next);
        exit;
    }

    $error = 'Those credentials do not match a dispatcher account.';
}

$pageTitle = 'Staff login';
$nav = '';
require __DIR__ . '/includes/header.php';
?>

<div class="container auth-wrap">
    <form class="card auth-card" method="post" action="">
        <?= csrf_field() ?>
        <p class="eyebrow">Staff only</p>
        <h1>Dispatcher login</h1>
        <p class="muted">Drivers and customers do not need an account. Use the tracking page or a driver update link instead.</p>

        <?php if ($error): ?>
            <div class="flash flash-error"><?= e($error) ?></div>
        <?php endif; ?>

        <div class="field">
            <label for="username">Username</label>
            <input id="username" name="username" type="text" required autocomplete="username" value="<?= e($username) ?>">
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password">
        </div>
        <button class="btn btn-gold btn-block" type="submit">Sign in</button>
        <p class="muted" style="margin-top:14px">Default first-run account: <code>admin</code> / <code>admin123</code></p>
    </form>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
