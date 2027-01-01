
<?php

require_once 'includes/functions.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$selectedRole = $_GET['role'] ?? $_POST['role'] ?? 'employee';

if (!in_array($selectedRole, ['admin', 'employee'], true)) {
    $selectedRole = 'employee';
}

$error = '';

if (($_GET['error'] ?? '') === 'terminated') {
    $error = 'Your employee account has been terminated. Please contact your administrator.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare(
        "SELECT
            u.*,
            e.first_name,
            e.last_name,
            e.employment_status
        FROM users u
        LEFT JOIN employees e
            ON e.employee_id = u.employee_id
        WHERE
            u.username = ?
            AND u.role = ?
            AND u.account_status = 'active'
            AND (
                u.role = 'admin'
                OR e.employment_status IN ('active', 'inactive')
            )
        LIMIT 1"
    );

    $stmt->execute([
        $username,
        $selectedRole
    ]);

    $user = $stmt->fetch();

    if (
        $user &&
        password_verify($password, $user['password_hash']) &&
        ($selectedRole !== 'employee' || !empty($user['employee_id']))
    ) {

        session_regenerate_id(true);

        $_SESSION['user_id'] = (int) $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];

        $_SESSION['employee_id'] = $user['employee_id']
            ? (int) $user['employee_id']
            : null;

        $pdo->prepare(
            "UPDATE users
             SET last_login = NOW()
             WHERE user_id = ?"
        )->execute([
            $user['user_id']
        ]);

        redirect('dashboard.php');

    }

    $error = 'The username or password is incorrect, your account is inactive, or your employment has been terminated.';

}

?>

<!doctype html>
<html lang="en">

<head>

    <meta charset="utf-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>
        <?= $selectedRole === 'admin' ? 'Administrator' : 'Employee' ?>
        sign in | STAFZEN
    </title>

    <link rel="stylesheet" href="css/style.css">

</head>

<body class="auth-page">

    <div class="auth-card">

        <a class="brand auth-brand" href="index.php">

            <span class="brand-mark">S</span>
            <span>STAFZEN</span>

        </a>

        <div class="eyebrow">
            SECURE WORKSPACE ACCESS
        </div>

        <h1>
            <?= $selectedRole === 'admin'
                ? 'Administrator sign in'
                : 'Employee sign in' ?>
        </h1>

        <p class="muted">
            Sign in using your <?= e($selectedRole) ?> account.
        </p>

        <div class="role-switch">

            <a
                class="<?= $selectedRole === 'employee' ? 'selected' : '' ?>"
                href="login.php?role=employee"
            >
                Employee
            </a>

            <a
                class="<?= $selectedRole === 'admin' ? 'selected' : '' ?>"
                href="login.php?role=admin"
            >
                Administrator
            </a>

        </div>

        <?php if ($error): ?>

            <div class="alert error">
                <?= e($error) ?>
            </div>

        <?php endif; ?>

        <form method="post">

            <input
                type="hidden"
                name="role"
                value="<?= e($selectedRole) ?>"
            >

            <label>
                Username
            </label>

            <input
                name="username"
                required
                autocomplete="username"
                autofocus
            >

            <label>
                Password
            </label>

            <input
                type="password"
                name="password"
                required
                autocomplete="current-password"
            >

            <button class="btn-primary full" type="submit">
                Sign in as <?= e(ucfirst($selectedRole)) ?> →
            </button>

        </form>

        <p class="auth-note">
            Don't have an account?

            <a href="register.php?role=<?= e($selectedRole) ?>">
                Create a <?= e($selectedRole) ?> account
            </a>.
        </p>

        <a class="back-link" href="index.php">
            ← Back to home
        </a>

    </div>

</body>

</html>
