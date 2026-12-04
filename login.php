<?php
require_once __DIR__ . '/includes/init.php';

if ($me = current_user()) {
    redirect(home_for($me));
}

$email = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $email    = strtolower(post('email'));
    $password = (string)($_POST['password'] ?? '');

    // Simple brute-force protection: 5 failed attempts → 5-minute lock (per browser session)
    if (!empty($_SESSION['login_lock']) && $_SESSION['login_lock'] > time()) {
        $wait = (int)ceil(($_SESSION['login_lock'] - time()) / 60);
        $error = "Too many failed attempts. Please try again in {$wait} minute(s).";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Please enter a valid email and password.';
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                    ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
            }
            login_user($user);
            flash('success', 'Welcome back, ' . $user['full_name'] . '!');
            redirect(home_for($user));
        }

        $_SESSION['login_fail'] = ($_SESSION['login_fail'] ?? 0) + 1;
        if ($_SESSION['login_fail'] >= 5) {
            $_SESSION['login_lock'] = time() + 300;
            $_SESSION['login_fail'] = 0;
        }
        $error = 'Incorrect email or password.';
    }
}

$pageTitle = 'Log in';
require __DIR__ . '/includes/public_header.php';
?>
<div class="auth-wrap">
    <div class="auth-side">
        <span class="eyebrow mb-4 align-self-start"><i class="bi bi-shield-check"></i> Secure campus portal</span>
        <h2>Welcome back to<br>FindTag Campus.</h2>
        <p class="mb-4">Students track their tagged belongings. Staff manage drop-offs and handovers.</p>
        <ul class="list-unstyled">
            <li><i class="bi bi-check-circle-fill"></i> See found-item reports in real time</li>
            <li><i class="bi bi-check-circle-fill"></i> Get your private collection code</li>
            <li><i class="bi bi-check-circle-fill"></i> One login for students and staff</li>
        </ul>
    </div>
    <div class="auth-form">
        <div class="ft-card auth-card">
            <h1 class="mb-1">Log in</h1>
            <p class="text-muted mb-4">Use your registered university email.</p>

            <?= render_flashes() ?>
            <?php if ($error): ?>
                <div class="alert alert-danger ft-alert"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" class="needs-validation" novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input type="email" class="form-control" id="email" name="email" value="<?= e($email) ?>" required autocomplete="email" maxlength="150">
                    <div class="invalid-feedback">Enter your email address.</div>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" class="form-control" id="password" name="password" required autocomplete="current-password">
                    <div class="invalid-feedback">Enter your password.</div>
                </div>
                <button class="btn btn-navy w-100 btn-lg" type="submit">Log in <i class="bi bi-arrow-right ms-1"></i></button>
            </form>

            <p class="text-center text-muted small mt-4 mb-3">New student? <a href="<?= url('register.php') ?>" class="fw-semibold">Create an account</a></p>

            <div class="demo-creds">
                <strong><i class="bi bi-info-circle me-1"></i>Demo accounts</strong><br>
                Staff: <code>admin@findtag.edu</code> / <code>Admin@123</code><br>
                Student: <code>student@findtag.edu</code> / <code>Student@123</code>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/public_footer.php'; ?>
