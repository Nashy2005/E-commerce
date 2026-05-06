<?php
require_once 'includes/db.php';
startSession();

if (getCurrentUser()) redirect('account.php');

$page_title = 'Sign In – Wayfair';
$errors = [];
$next   = sanitize($_GET['next'] ?? 'index.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $errors[] = 'Please fill in all fields.';
    } else {
        $user = loginUser($email, $password);
        if ($user) {
            redirect($next);
        } else {
            $errors[] = 'Invalid email or password.';
        }
    }
}

include 'includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card">
        <h1>Welcome Back</h1>
        <p>Sign in to your Wayfair account</p>

        <?php if (!empty($errors)): ?>
        <div class="alert alert-error"><?= implode('<br>', array_map('sanitize', $errors)) ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="next" value="<?= $next ?>">
            <div class="form-group" style="margin-bottom:16px">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-input" required autofocus
                       value="<?= sanitize($_POST['email'] ?? '') ?>" placeholder="you@example.com">
            </div>
            <div class="form-group" style="margin-bottom:24px">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-input" required placeholder="••••••••">
            </div>
            <button type="submit" class="btn btn-primary btn-full">Sign In</button>
        </form>

        <div class="auth-divider"><span>or</span></div>

        <div class="auth-switch">
            Don't have an account? <a href="register.php?next=<?= urlencode($next) ?>">Create one</a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>