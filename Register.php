<?php
require_once 'includes/db.php';
startSession();

if (getCurrentUser()) redirect('account.php');

$page_title = 'Create Account – Wayfair';
$errors = [];
$next   = sanitize($_GET['next'] ?? 'index.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first    = trim($_POST['first_name'] ?? '');
    $last     = trim($_POST['last_name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (!$first || !$last || !$email || !$password)         $errors[] = 'All required fields must be filled.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL))      $errors[] = 'Enter a valid email address.';
    elseif (strlen($password) < 6)                           $errors[] = 'Password must be at least 6 characters.';
    elseif ($password !== $confirm)                          $errors[] = 'Passwords do not match.';
    else {
        $result = registerUser($first, $last, $email, $password, $phone);
        if (isset($result['success'])) redirect($next);
        else $errors[] = $result['error'];
    }
}

include 'includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card" style="max-width:500px">
        <h1>Create Account</h1>
        <p>Join Wayfair and start decorating your dream home</p>

        <?php if (!empty($errors)): ?>
        <div class="alert alert-error"><?= implode('<br>', array_map('sanitize', $errors)) ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="next" value="<?= $next ?>">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:14px">
                <div class="form-group">
                    <label class="form-label">First Name *</label>
                    <input type="text" name="first_name" class="form-input" required value="<?= sanitize($_POST['first_name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Last Name *</label>
                    <input type="text" name="last_name" class="form-input" required value="<?= sanitize($_POST['last_name'] ?? '') ?>">
                </div>
            </div>
            <div class="form-group" style="margin-bottom:14px">
                <label class="form-label">Email Address *</label>
                <input type="email" name="email" class="form-input" required value="<?= sanitize($_POST['email'] ?? '') ?>" placeholder="you@example.com">
            </div>
            <div class="form-group" style="margin-bottom:14px">
                <label class="form-label">Phone Number</label>
                <input type="tel" name="phone" class="form-input" value="<?= sanitize($_POST['phone'] ?? '') ?>">
            </div>
            <div class="form-group" style="margin-bottom:14px">
                <label class="form-label">Password * (min. 6 chars)</label>
                <input type="password" name="password" class="form-input" required placeholder="••••••••">
            </div>
            <div class="form-group" style="margin-bottom:24px">
                <label class="form-label">Confirm Password *</label>
                <input type="password" name="confirm_password" class="form-input" required placeholder="••••••••">
            </div>
            <button type="submit" class="btn btn-primary btn-full">Create Account</button>
        </form>

        <div class="auth-divider"><span>or</span></div>
        <div class="auth-switch">
            Already have an account? <a href="login.php?next=<?= urlencode($next) ?>">Sign in</a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>