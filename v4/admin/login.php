<?php
/**
 * Admin login. On the very first login (users table empty), the owner account
 * defined in config.php (ADMIN_EMAIL / ADMIN_PASSWORD) is created automatically.
 */
require_once __DIR__ . '/../includes/functions.php';
$base = base_path();
$error = '';

if (is_logged_in()) { header('Location: ' . $base . '/admin/index.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $error = 'Your session expired. Please try again.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $pass  = $_POST['password'] ?? '';

        try {
            // Bootstrap the owner account on first-ever login.
            $count = (int) db()->query('SELECT COUNT(*) AS c FROM users')->fetch()['c'];
            if ($count === 0 && strcasecmp($email, ADMIN_EMAIL) === 0 && $pass === ADMIN_PASSWORD) {
                $ins = db()->prepare('INSERT INTO users (id, email, password, name, role) VALUES (?,?,?,?,?)');
                $ins->execute([uuidv4(), ADMIN_EMAIL, password_hash(ADMIN_PASSWORD, PASSWORD_DEFAULT), 'Owner', 'admin']);
            }

            $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($pass, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id']    = $user['id'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_name']  = $user['name'] ?: $user['email'];
                header('Location: ' . $base . '/admin/index.php');
                exit;
            }
            $error = 'Invalid email or password.';
        } catch (Throwable $ex) {
            error_log('login failed: ' . $ex->getMessage());
            $error = 'Something went wrong. Please check the database settings in config.php.';
        }
    }
}
?><!doctype html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Admin Sign In | DOable</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Inter+Tight:wght@500;600;700&display=swap" rel="stylesheet"><script src="https://cdn.tailwindcss.com"></script><?php include __DIR__ . '/../includes/tw-config.php'; ?><link rel="stylesheet" href="<?= $base ?>/assets/css/styles.css?v=3"></head>
<body><main class="login-layout"><aside class="login-aside"><a href="<?= $base ?>/index.php"><img src="<?= $base ?>/assets/images/doable-logo.png" alt="DOable home" width="120"></a><div><h2>Everything on doable.net,<br><span>in one place.</span></h2><p>Sign in to keep the public website current and follow up on walkthrough requests.</p><ul><li><strong>Website content</strong><br>Update the copy and sections visitors see.</li><li><strong>Blog</strong><br>Write, edit and publish posts for The DOable Blog.</li><li><strong>Leads</strong><br>Review walkthrough requests sent from the contact form.</li></ul></div><p>&copy; <?= date('Y') ?> Doable LLC. All rights reserved.</p></aside>
<section class="login-panel"><a href="<?= $base ?>/index.php">← Back to website</a><div class="login-inner"><h1>Admin Sign In</h1><p>Manage your website content, blog, and leads.</p>
<?php if ($error): ?><p class="form-error" role="alert"><?= e($error) ?></p><?php endif; ?>
<form method="POST"><?= csrf_field() ?><label for="admin-email">Email<input id="admin-email" name="email" type="email" autocomplete="username" required></label><label for="password">Password<div class="password-wrap"><input id="password" name="password" type="password" autocomplete="current-password" required><button id="toggle-password" type="button" aria-label="Show password">Show</button></div></label><button type="submit" class="btn-premium w-full">Sign In</button></form><p>For DOable website administrators only.</p></div></section></main><script src="<?= $base ?>/assets/js/main.js?v=3" defer></script></body></html>
