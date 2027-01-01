
<?php

require_once 'includes/functions.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$role = $_GET['role'] ?? $_POST['role'] ?? 'employee';

if (!in_array($role, ['admin', 'employee'], true)) {
    $role = 'employee';
}

$error = '';

$departments = $pdo->query(
    "SELECT department_id, department_name
     FROM departments
     ORDER BY department_name"
)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (strlen($username) < 4) {

        $error = 'Username must contain at least 4 characters.';

    } elseif (strlen($password) < 8) {

        $error = 'Password must contain at least 8 characters.';

    } elseif ($password !== $confirm) {

        $error = 'Passwords do not match.';

    } else {

        try {

            if ($role === 'admin') {

                $invite = trim($_POST['admin_code'] ?? '');

                if (
                    ADMIN_SIGNUP_CODE === 'CHANGE-THIS-ADMIN-INVITE-CODE' ||
                    !hash_equals(ADMIN_SIGNUP_CODE, $invite)
                ) {
                    throw new RuntimeException(
                        'Administrator registration code is incorrect. Ask your system owner for the current code.'
                    );
                }

                $stmt = $pdo->prepare(
                    "INSERT INTO users (
                        username,
                        password_hash,
                        role,
                        account_status
                    ) VALUES (?, ?, 'admin', 'active')"
                );

                $stmt->execute([
                    $username,
                    password_hash($password, PASSWORD_DEFAULT)
                ]);

            } else {

                $employeeCode = strtoupper(
                    trim($_POST['employee_code'] ?? '')
                );

                $first = trim($_POST['first_name'] ?? '');
                $last = trim($_POST['last_name'] ?? '');
                $email = trim($_POST['email'] ?? '');
                $phone = trim($_POST['phone'] ?? '');
                $designation = trim($_POST['designation'] ?? '');

                $departmentId = ($_POST['department_id'] ?? '') !== ''
                    ? (int) $_POST['department_id']
                    : null;

                if (
                    $employeeCode === '' ||
                    $first === '' ||
                    $last === '' ||
                    !filter_var($email, FILTER_VALIDATE_EMAIL)
                ) {
                    throw new RuntimeException(
                        'Please complete all required employee details with a valid email address.'
                    );
                }

                $pdo->beginTransaction();

                $stmt = $pdo->prepare(
                    "INSERT INTO employees (
                        department_id,
                        employee_code,
                        first_name,
                        last_name,
                        email,
                        phone,
                        designation,
                        joining_date,
                        employment_status
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active')"
                );

                $stmt->execute([
                    $departmentId,
                    $employeeCode,
                    $first,
                    $last,
                    $email,
                    $phone,
                    $designation,
                    date('Y-m-d')
                ]);

                $employeeId = (int) $pdo->lastInsertId();

                $stmt = $pdo->prepare(
                    "INSERT INTO users (
                        employee_id,
                        username,
                        password_hash,
                        role,
                        account_status
                    ) VALUES (?, ?, ?, 'employee', 'active')"
                );

                $stmt->execute([
                    $employeeId,
                    $username,
                    password_hash($password, PASSWORD_DEFAULT)
                ]);

                $pdo->commit();

            }

            flash(
                ucfirst($role) .
                ' account created successfully. Please sign in.'
            );

            redirect('login.php?role=' . $role);

        } catch (RuntimeException $ex) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = $ex->getMessage();

        } catch (PDOException $ex) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = 'Could not create the account. Username, employee code or email may already be registered.';

        }

    }

}

?>

<!doctype html>
<html lang="en">

<head>

    <meta charset="utf-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Create <?= e($role) ?> account | STAFZEN</title>

    <link rel="stylesheet" href="css/style.css">

</head>

<body class="auth-page">

    <div class="auth-card register-card">

        <a class="brand auth-brand" href="index.php">

            <span class="brand-mark">S</span>
            <span>STAFZEN</span>

        </a>

        <div class="eyebrow">NEW WORKSPACE ACCOUNT</div>

        <h1>Create account</h1>

        <p class="muted">
            Choose the account type you need.
        </p>

        <div class="role-switch">

            <a
                class="<?= $role === 'employee' ? 'selected' : '' ?>"
                href="register.php?role=employee"
            >
                Employee
            </a>

            <a
                class="<?= $role === 'admin' ? 'selected' : '' ?>"
                href="register.php?role=admin"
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
                value="<?= e($role) ?>"
            >

            <?php if ($role === 'employee'): ?>

                <div class="form-grid">

                    <label>
                        Employee code *

                        <input
                            name="employee_code"
                            required
                            placeholder="e.g. STZ-001"
                            value="<?= e($_POST['employee_code'] ?? '') ?>"
                        >
                    </label>

                    <label>
                        Department

                        <select name="department_id">

                            <option value="">Not selected</option>

                            <?php foreach ($departments as $d): ?>

                                <option
                                    value="<?= (int) $d['department_id'] ?>"
                                    <?= (string) ($_POST['department_id'] ?? '') === (string) $d['department_id'] ? 'selected' : '' ?>
                                >
                                    <?= e($d['department_name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>
                    </label>

                    <label>
                        First name *

                        <input
                            name="first_name"
                            required
                            value="<?= e($_POST['first_name'] ?? '') ?>"
                        >
                    </label>

                    <label>
                        Last name *

                        <input
                            name="last_name"
                            required
                            value="<?= e($_POST['last_name'] ?? '') ?>"
                        >
                    </label>

                    <label>
                        Email *

                        <input
                            type="email"
                            name="email"
                            required
                            value="<?= e($_POST['email'] ?? '') ?>"
                        >
                    </label>

                    <label>
                        Phone

                        <input
                            name="phone"
                            value="<?= e($_POST['phone'] ?? '') ?>"
                        >
                    </label>

                    <label class="span-two">
                        Designation

                        <input
                            name="designation"
                            value="<?= e($_POST['designation'] ?? '') ?>"
                            placeholder="e.g. Sales Executive"
                        >
                    </label>

                </div>

                <p class="form-hint">
                    Enter the employee code provided by your company.
                    Your employee profile and login will be created together.
                </p>

            <?php else: ?>

                <label>
                    Administrator invitation code *

                    <input
                        type="password"
                        name="admin_code"
                        required
                        autocomplete="off"
                    >
                </label>

                <p class="form-hint">
                    Only people with the private administrator invitation
                    code can create administrator accounts.
                </p>

            <?php endif; ?>

            <label>
                Username *

                <input
                    name="username"
                    required
                    minlength="4"
                    autocomplete="username"
                    value="<?= e($_POST['username'] ?? '') ?>"
                >
            </label>

            <label>
                Password *

                <input
                    type="password"
                    name="password"
                    required
                    minlength="8"
                    autocomplete="new-password"
                >
            </label>

            <label>
                Confirm password *

                <input
                    type="password"
                    name="confirm_password"
                    required
                    minlength="8"
                    autocomplete="new-password"
                >
            </label>

            <button class="btn-primary full" type="submit">
                Create <?= e($role) ?> account →
            </button>

        </form>

        <p class="auth-note">
            Already registered?
            <a href="login.php?role=<?= e($role) ?>">
                Sign in here
            </a>.
        </p>

        <a class="back-link" href="index.php">
            ← Back to home
        </a>

    </div>

</body>

</html>
