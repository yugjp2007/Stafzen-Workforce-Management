
<?php

require_once __DIR__ . '/../config.php';

function e($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void {
    header('Location: '.$url);
    exit;
}

function is_logged_in(): bool {
    return isset($_SESSION['user_id']);
}

function require_login(): void {

    global $pdo;

    if (!is_logged_in()) {
        redirect('login.php');
    }

    // Check whether the logged-in employee is terminated.
    if (($_SESSION['role'] ?? '') === 'employee') {

        $stmt = $pdo->prepare(
            "SELECT employment_status
             FROM employees
             WHERE employee_id = ?
             LIMIT 1"
        );

        $stmt->execute([
            $_SESSION['employee_id'] ?? 0
        ]);

        $employee = $stmt->fetch();

        if (
            !$employee ||
            $employee['employment_status'] === 'terminated'
        ) {

            // Destroy the employee's current session.
            $_SESSION = [];

            if (ini_get('session.use_cookies')) {

                $params = session_get_cookie_params();

                setcookie(
                    session_name(),
                    '',
                    time() - 42000,
                    $params['path'],
                    $params['domain'],
                    $params['secure'],
                    $params['httponly']
                );
            }

            session_destroy();

            redirect('login.php?error=terminated');
        }
    }
}

function require_admin(): void {
    require_login();

    if (($_SESSION['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('Access denied. Administrator permission is required.');
    }
}

function require_employee(): int {
    require_login();

    if (
        ($_SESSION['role'] ?? '') !== 'employee' ||
        empty($_SESSION['employee_id'])
    ) {
        http_response_code(403);
        exit('An active employee account is required.');
    }

    return (int)$_SESSION['employee_id'];
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="'.e(csrf_token()).'">';
}

function verify_csrf(): void {
    if (!hash_equals(
        csrf_token(),
        (string)($_POST['csrf_token'] ?? '')
    )) {
        http_response_code(419);
        exit('Your session token expired. Please go back, refresh the page and try again.');
    }
}

function flash(string $message, string $type = 'success'): void {
    $_SESSION['flash'] = [
        'message' => $message,
        'type' => $type
    ];
}

function show_flash(): void {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];

        echo '<div class="alert '.e($f['type']).'">'
            .e($f['message']).
            '</div>';

        unset($_SESSION['flash']);
    }
}

function page_header(string $title): void {

    $name = $_SESSION['username'] ?? 'Guest';
    $role = $_SESSION['role'] ?? '';

    $currentPage = basename($_SERVER['PHP_SELF'] ?? '');

    echo '<!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>'.e($title).' | STAFZEN</title>
        <link rel="stylesheet" href="css/style.css?v=3">
    </head>
    <body>';

    echo '
    <header class="topbar">

        <a class="brand" href="dashboard.php">
            <span class="brand-mark">S</span>
            <span>STAFZEN</span>
        </a>

        <div class="top-right">

            <span class="user-chip">
                '.e($name).'
                <small>'.e(ucfirst($role)).'</small>
            </span>

            <a class="logout-link" href="logout.php">
                Sign out
            </a>

        </div>

    </header>

    <div class="app-shell">

        <aside class="sidebar">

            <div class="side-label">WORKSPACE</div>

            <a href="dashboard.php"
               class="'.($currentPage === 'dashboard.php' ? 'active' : '').'">
                ◫ &nbsp; Overview
            </a>

            <a href="notices.php"
               class="'.($currentPage === 'notices.php' ? 'active' : '').'">
                ▣ &nbsp; Notice Board
            </a>';

    if ($role === 'admin') {

        echo '
            <a href="employees.php"
               class="'.($currentPage === 'employees.php' ? 'active' : '').'">
                ♙ &nbsp; Employees
            </a>

            <a href="departments.php"
               class="'.($currentPage === 'departments.php' ? 'active' : '').'">
                ▦ &nbsp; Departments
            </a>

            <a href="attendance.php"
               class="'.($currentPage === 'attendance.php' ? 'active' : '').'">
                ◷ &nbsp; Attendance reports
            </a>

            <a href="leaves.php"
               class="'.($currentPage === 'leaves.php' ? 'active' : '').'">
                ▤ &nbsp; Leave management
            </a>';

    } else {

        echo '
            <a href="attendance.php"
               class="'.($currentPage === 'attendance.php' ? 'active' : '').'">
                ◷ &nbsp; My attendance
            </a>

            <a href="leaves.php"
               class="'.($currentPage === 'leaves.php' ? 'active' : '').'">
                ▤ &nbsp; My leaves
            </a>';

    }

    echo '

            <div class="side-label settings-label">
                SETTINGS
            </div>

            '.($role === 'employee' ? '
            <a href="settings.php"
               class="'.($currentPage === 'settings.php' ? 'active' : '').'">
                ⚙ &nbsp; My profile & settings
            </a>' : '').'

            <a href="developers.php"
               class="'.($currentPage === 'developers.php' ? 'active' : '').'">
                ⚙ &nbsp; Developers
            </a>

        </aside>

        <main class="main-content">

            <div class="page-heading">

                <div>
                    <div class="eyebrow">
                        STAFZEN WORKSPACE
                    </div>

                    <h1>'.e($title).'</h1>
                </div>

                <div class="today">
                    '.date('D, d M Y').'
                </div>

            </div>';

    show_flash();
}

function page_footer(): void {

    echo '
        </main>
    </div>

    <footer class="app-footer">
        STAFZEN · Workforce Management · '.date('Y').'
    </footer>

    </body>
    </html>';
}

function current_employee_id(PDO $pdo): ?int {

    return !empty($_SESSION['employee_id'])
        ? (int)$_SESSION['employee_id']
        : null;
}
