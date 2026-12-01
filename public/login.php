<?php
require_once __DIR__ . '/../includes/auth.php';

// Already logged in? Skip the form.
if (current_user() !== null) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Please enter your username and password.';
    } else {
        $stmt = db()->prepare('SELECT user_id, username, password_hash, role FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $row = $stmt->fetch();

        if ($row && password_verify($password, $row['password_hash'])) {
            // New session ID after login, so an old (possibly stolen) ID can't be reused.
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'user_id'  => (int) $row['user_id'],
                'username' => $row['username'],
                'role'     => $row['role'],
            ];
            header('Location: dashboard.php');
            exit;
        }

        // Same message whether the username or the password was wrong.
        $error = 'Invalid username or password.';
    }
}

$pageTitle = 'Log in';
require __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-sm-8 col-md-6 col-lg-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <h1 class="h4 mb-3">Log in</h1>

                <?php if (isset($_GET['logged_out'])): ?>
                    <div class="alert alert-success">You have been logged out.</div>
                <?php endif; ?>
                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="post" action="login.php">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" class="form-control" id="username" name="username"
                               value="<?= e($username) ?>" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Log in</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
