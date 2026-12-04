<?php
require_once __DIR__ . '/includes/init.php';

if ($me = current_user()) {
    redirect(home_for($me));
}

$f = ['full_name' => '', 'student_id' => '', 'email' => '', 'phone' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $f['full_name']  = post('full_name');
    $f['student_id'] = strtoupper(post('student_id'));
    $f['email']      = strtolower(post('email'));
    $f['phone']      = post('phone');
    $password        = (string)($_POST['password'] ?? '');
    $confirm         = (string)($_POST['password_confirm'] ?? '');

    // ---- Validation ----
    if (str_len($f['full_name']) < 3 || str_len($f['full_name']) > 100 || !preg_match("~^[\p{L} .'@/\-]+$~u", $f['full_name'])) {
        $errors['full_name'] = 'Enter your full name (letters only, 3–100 characters).';
    }
    if (!preg_match('/^[A-Z0-9]{5,20}$/', $f['student_id'])) {
        $errors['student_id'] = 'Student ID must be 5–20 letters or numbers.';
    }
    if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL) || strlen($f['email']) > 150) {
        $errors['email'] = 'Enter a valid email address.';
    }
    if ($f['phone'] !== '' && !preg_match('/^\+?[0-9 \-]{7,20}$/', $f['phone'])) {
        $errors['phone'] = 'Enter a valid phone number or leave it blank.';
    }
    if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $errors['password'] = 'Password must be at least 8 characters with letters and numbers.';
    } elseif ($password !== $confirm) {
        $errors['password_confirm'] = 'Passwords do not match.';
    }

    if (!$errors) {
        $stmt = db()->prepare('SELECT email, student_id FROM users WHERE email = ? OR student_id = ?');
        $stmt->execute([$f['email'], $f['student_id']]);
        foreach ($stmt->fetchAll() as $row) {
            if ($row['email'] === $f['email'])           $errors['email'] = 'This email is already registered.';
            if ($row['student_id'] === $f['student_id']) $errors['student_id'] = 'This student ID is already registered.';
        }
    }

    if (!$errors) {
        $stmt = db()->prepare("INSERT INTO users (full_name, student_id, email, phone, password_hash, role) VALUES (?, ?, ?, ?, ?, 'student')");
        $stmt->execute([$f['full_name'], $f['student_id'], $f['email'], $f['phone'] ?: null, password_hash($password, PASSWORD_DEFAULT)]);
        $userId = (int)db()->lastInsertId();

        notify($userId, 'Welcome to FindTag Campus', 'Register your first item to get its QR tag. Stick it on and you are protected.', 'student/item_add.php');

        login_user(['id' => $userId, 'role' => 'student']);
        flash('success', 'Your account is ready. Let\'s tag your first item!');
        redirect('student/dashboard.php');
    }
}

function field_class(array $errors, string $key): string
{
    return isset($errors[$key]) ? 'form-control is-invalid' : 'form-control';
}

$pageTitle = 'Create account';
require __DIR__ . '/includes/public_header.php';
?>
<div class="auth-wrap">
    <div class="auth-side">
        <span class="eyebrow mb-4 align-self-start"><i class="bi bi-qr-code"></i> Free for all students</span>
        <h2>Protect your stuff<br>in under a minute.</h2>
        <p class="mb-4">Create an account, register an item and print its QR tag. That's it.</p>
        <ul class="list-unstyled">
            <li><i class="bi bi-check-circle-fill"></i> Unique QR tag for every item</li>
            <li><i class="bi bi-check-circle-fill"></i> Your details stay hidden from finders</li>
            <li><i class="bi bi-check-circle-fill"></i> Notifications the moment it's found</li>
        </ul>
    </div>
    <div class="auth-form">
        <div class="ft-card auth-card">
            <h1 class="mb-1">Create your account</h1>
            <p class="text-muted mb-4">For students of <?= e(UNIVERSITY_NAME) ?>.</p>

            <?php if ($errors): ?>
                <div class="alert alert-danger ft-alert"><i class="bi bi-exclamation-triangle-fill me-2"></i>Please fix the highlighted fields.</div>
            <?php endif; ?>

            <form method="post" class="needs-validation" novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="full_name">Full name</label>
                    <input type="text" class="<?= field_class($errors, 'full_name') ?>" id="full_name" name="full_name" value="<?= e($f['full_name']) ?>" required minlength="3" maxlength="100" autocomplete="name">
                    <div class="invalid-feedback"><?= e($errors['full_name'] ?? 'Enter your full name.') ?></div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <label class="form-label" for="student_id">Student ID</label>
                        <input type="text" class="<?= field_class($errors, 'student_id') ?>" id="student_id" name="student_id" value="<?= e($f['student_id']) ?>" required pattern="[A-Za-z0-9]{5,20}" maxlength="20">
                        <div class="invalid-feedback"><?= e($errors['student_id'] ?? '5–20 letters or numbers.') ?></div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="phone">Phone <span class="text-muted fw-normal">(optional)</span></label>
                        <input type="tel" class="<?= field_class($errors, 'phone') ?>" id="phone" name="phone" value="<?= e($f['phone']) ?>" maxlength="20" autocomplete="tel">
                        <div class="invalid-feedback"><?= e($errors['phone'] ?? 'Enter a valid phone number.') ?></div>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="email">University email</label>
                    <input type="email" class="<?= field_class($errors, 'email') ?>" id="email" name="email" value="<?= e($f['email']) ?>" required maxlength="150" autocomplete="email">
                    <div class="invalid-feedback"><?= e($errors['email'] ?? 'Enter a valid email address.') ?></div>
                </div>
                <div class="row g-3 mb-4">
                    <div class="col-sm-6">
                        <label class="form-label" for="password">Password</label>
                        <input type="password" class="<?= field_class($errors, 'password') ?>" id="password" name="password" required minlength="8" autocomplete="new-password">
                        <div class="invalid-feedback"><?= e($errors['password'] ?? 'At least 8 characters.') ?></div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="password_confirm">Confirm password</label>
                        <input type="password" class="<?= field_class($errors, 'password_confirm') ?>" id="password_confirm" name="password_confirm" required minlength="8" autocomplete="new-password">
                        <div class="invalid-feedback"><?= e($errors['password_confirm'] ?? 'Repeat your password.') ?></div>
                    </div>
                    <div class="col-12"><div class="form-text mt-0">At least 8 characters, including letters and numbers.</div></div>
                </div>
                <button class="btn btn-teal w-100 btn-lg" type="submit">Create account <i class="bi bi-arrow-right ms-1"></i></button>
            </form>
            <p class="text-center text-muted small mt-4 mb-0">Already registered? <a href="<?= url('login.php') ?>" class="fw-semibold">Log in</a></p>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/public_footer.php'; ?>
