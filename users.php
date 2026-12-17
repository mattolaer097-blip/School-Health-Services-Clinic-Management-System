
<?php
require_once __DIR__ . '/app/config.php';

// Only Super Admin can access this page
require_role(['Super Admin']);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'Regular User';

    // Validate inputs
    if (mb_strlen($name) < 2) {
        $errors[] = 'Enter a valid full name.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }

    if (strlen($pass) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }

    if (!in_array($role, ['Admin', 'Regular User'], true)) {
        $errors[] = 'Choose a valid account role.';
    }

    // Create account
    if (!$errors) {

        try {

            $sql = 'INSERT INTO users
                    (full_name, email, password, role)
                    VALUES (?, ?, ?, ?)';

            $st = db()->prepare($sql);

            $st->execute([
                $name,
                $email,
                password_hash($pass, PASSWORD_DEFAULT),
                $role
            ]);

            log_activity(
                'Created user account',
                'Created ' . $role . ' account for ' . $email
            );

            flash('success', 'User account created successfully.');

            redirect('users.php');

        } catch (PDOException $ex) {

            if ($ex->getCode() === '23000') {
                $errors[] = 'That email address is already registered.';
            } else {
                throw $ex;
            }
        }
    }
}

// Retrieve registered users
$users = db()->query(
    'SELECT id, full_name, email, role, created_at
     FROM users
     ORDER BY created_at DESC'
)->fetchAll();

$pageTitle = 'User Accounts';

require __DIR__ . '/app/header.php';
?>

<section class="welcome">
    <div>
        <p class="eyebrow">SYSTEM ADMINISTRATION</p>
        <h1>User accounts</h1>
        <p class="muted">
            Create accounts and assign Admin or Regular User access.
        </p>
    </div>
</section>

<section class="panel form-panel">

    <div class="panel-head">
        <div>
            <h2>Create account</h2>
            <p class="muted">
                Only Super Admin can create user accounts.
            </p>
        </div>
    </div>

    <?php if ($errors): ?>
        <div class="alert error">
            <ul>
                <?php foreach ($errors as $er): ?>
                    <li><?= e($er) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post">

        <input
            type="hidden"
            name="csrf"
            value="<?= e(csrf_token()) ?>"
        >

        <div class="form-grid">

            <div>
                <label>Full name</label>
                <input
                    name="full_name"
                    required
                    value="<?= e($_POST['full_name'] ?? '') ?>"
                >
            </div>

            <div>
                <label>Email address</label>
                <input
                    type="email"
                    name="email"
                    required
                    value="<?= e($_POST['email'] ?? '') ?>"
                >
            </div>

            <div>
                <label>Temporary password</label>
                <input
                    type="password"
                    name="password"
                    minlength="8"
                    required
                >
            </div>

            <div>
                <label>Role</label>
                <select name="role">
                    <option value="Regular User">Regular User</option>
                    <option value="Admin">Admin</option>
                </select>
            </div>

        </div>

        <div class="form-actions">
            <button class="btn primary" type="submit">
                ＋ Create account
            </button>
        </div>

    </form>

</section>

<section class="panel">

    <div class="panel-head">
        <div>
            <h2>Registered accounts</h2>
            <p class="muted">
                <?= count($users) ?> account(s)
            </p>
        </div>
    </div>

    <div class="table-wrap">
        <table>

            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Created</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($users as $x): ?>

                    <tr>
                        <td>
                            <strong><?= e($x['full_name']) ?></strong>
                        </td>

                        <td><?= e($x['email']) ?></td>

                        <td>
                            <span class="role-pill">
                                <?= e($x['role']) ?>
                            </span>
                        </td>

                        <td><?= e($x['created_at']) ?></td>
                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>
    </div>

</section>

<?php require __DIR__ . '/app/footer.php'; ?>
