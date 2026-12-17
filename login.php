
<?php
require_once __DIR__ . '/app/config.php';

if (current_user()) {
    redirect('index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter your email address and password.';
    } else {
        try {
            $stmt = db()->prepare(
                'SELECT id, full_name, email, password, role
                 FROM users
                 WHERE email = ?
                 LIMIT 1'
            );

            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {

                session_regenerate_id(true);

                unset($user['password']);

                $_SESSION['user'] = $user;

                log_activity('Login', 'Signed in to the system');

                redirect('index.php');

            } else {
                $error = 'Incorrect email address or password.';
            }

        } catch (PDOException $e) {
            error_log('Login error: ' . $e->getMessage());
            $error = 'Unable to process your login. Please try again.';
        }
    }
}

$pageTitle = 'Sign in';
require __DIR__ . '/app/header.php';
?>

<div class="auth-card">

    <a class="brand auth-brand" href="login.php">
        <span class="brand-mark">+</span>
        <span>
            School Clinic
            <small>Management System</small>
        </span>
    </a>

    <p class="eyebrow">WELCOME BACK</p>

    <h1>Sign in to your workspace</h1>

    <p class="muted">
        Use your assigned clinic account to continue.
    </p>

    <?php if ($error): ?>
        <div class="alert error">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <form method="post">

        <input
            type="hidden"
            name="csrf"
            value="<?= e(csrf_token()) ?>"
        >

        <label>Email address</label>

        <input
            type="email"
            name="email"
            required
            autocomplete="username"
            placeholder="name@school.edu"
            value="<?= e($_POST['email'] ?? '') ?>"
        >

        <label>Password</label>

        <input
            type="password"
            name="password"
            required
            autocomplete="current-password"
            placeholder="Enter your password"
        >

        <button class="btn primary full" type="submit">
            Sign in →
        </button>

    </form>

    <div class="demo-box">
        <strong>Demo accounts</strong>
        <small>Super Admin: superadmin@clinic.local</small>
        <small>Admin: admin@clinic.local</small>
        <small>Regular User: user@clinic.local</small>
        <small>Password for all: Clinic123!</small>
    </div>

    <p class="tiny muted">
        For classroom demonstration only. Use fictional student information.
    </p>

</div>

<?php require __DIR__ . '/app/footer.php'; ?>
