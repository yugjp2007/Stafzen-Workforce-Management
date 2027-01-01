
<?php

require_once 'includes/functions.php';

require_login();

$isAdmin = ($_SESSION['role'] ?? '') === 'admin';
$today = date('Y-m-d');
$error = '';

if (!$isAdmin) {

    $empId = require_employee();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        verify_csrf();

        $action = $_POST['attendance_action'] ?? '';

        try {

            $q = $pdo->prepare(
                'SELECT * FROM attendance
                 WHERE employee_id = ? AND attendance_date = ?
                 LIMIT 1'
            );

            $q->execute([$empId, $today]);
            $record = $q->fetch();

            if ($action === 'check_in') {

                if ($record) {
                    throw new RuntimeException(
                        'Your attendance has already been started for today.'
                    );
                }

                $settings = $pdo->query(
                    'SELECT work_start_time
                     FROM company_settings
                     WHERE setting_id = 1'
                )->fetch();

                $start = $settings['work_start_time'] ?? '09:00:00';

                $status = date('H:i:s') > $start
                    ? 'late'
                    : 'present';

                $pdo->prepare(
                    'INSERT INTO attendance
                     (employee_id, attendance_date, check_in, status)
                     VALUES (?, ?, ?, ?)'
                )->execute([
                    $empId,
                    $today,
                    date('H:i:s'),
                    $status
                ]);

                flash(
                    'Check-in recorded successfully. Have a productive day!'
                );

            } elseif ($action === 'check_out') {

                if (!$record || empty($record['check_in'])) {
                    throw new RuntimeException(
                        'Please check in before checking out.'
                    );
                }

                if (!empty($record['check_out'])) {
                    throw new RuntimeException(
                        'You have already checked out today.'
                    );
                }

                $pdo->prepare(
                    'UPDATE attendance
                     SET check_out = ?
                     WHERE attendance_id = ? AND employee_id = ?'
                )->execute([
                    date('H:i:s'),
                    $record['attendance_id'],
                    $empId
                ]);

                flash('Check-out recorded successfully.');

            } else {

                throw new RuntimeException(
                    'Invalid attendance action.'
                );
            }

            redirect('attendance.php');

        } catch (RuntimeException $ex) {

            $error = $ex->getMessage();

        } catch (PDOException $ex) {

            $error = 'Could not save attendance. Please refresh and try again.';
        }
    }

    // Fetch today's attendance record.

    $q = $pdo->prepare(
        'SELECT *
         FROM attendance
         WHERE employee_id = ? AND attendance_date = ?'
    );

    $q->execute([$empId, $today]);
    $todayRecord = $q->fetch();

    // Fetch employee attendance history.

    $q = $pdo->prepare(
        'SELECT
            a.*,
            e.first_name,
            e.last_name,
            e.employee_code
         FROM attendance a
         JOIN employees e
            ON e.employee_id = a.employee_id
         WHERE a.employee_id = ?
         ORDER BY a.attendance_date DESC
         LIMIT 100'
    );

    $q->execute([$empId]);
    $rows = $q->fetchAll();

} else {

    // Admins can search reports but cannot impersonate an employee
    // to mark attendance.

    $search = trim($_GET['search'] ?? '');
    $from = $_GET['from'] ?? '';
    $to = $_GET['to'] ?? '';
    $status = $_GET['status'] ?? '';

    $where = [];
    $params = [];

    if ($search !== '') {

        $where[] = '(
            e.first_name LIKE ?
            OR e.last_name LIKE ?
            OR e.employee_code LIKE ?
            OR e.email LIKE ?
        )';

        $like = '%' . $search . '%';

        array_push(
            $params,
            $like,
            $like,
            $like,
            $like
        );
    }

    if (
        $from !== ''
        && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)
    ) {

        $where[] = 'a.attendance_date >= ?';
        $params[] = $from;
    }

    if (
        $to !== ''
        && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)
    ) {

        $where[] = 'a.attendance_date <= ?';
        $params[] = $to;
    }

    if (
        in_array(
            $status,
            ['present', 'late', 'absent', 'half_day'],
            true
        )
    ) {

        $where[] = 'a.status = ?';
        $params[] = $status;
    }

    $sql = '
        SELECT
            a.*,
            e.first_name,
            e.last_name,
            e.employee_code,
            e.email,
            e.designation,
            d.department_name
        FROM attendance a
        JOIN employees e
            ON e.employee_id = a.employee_id
        LEFT JOIN departments d
            ON d.department_id = e.department_id
    ';

    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }

    $sql .= '
        ORDER BY
            a.attendance_date DESC,
            a.attendance_id DESC
        LIMIT 500
    ';

    $q = $pdo->prepare($sql);
    $q->execute($params);
    $rows = $q->fetchAll();
}

page_header(
    $isAdmin ? 'Attendance reports' : 'My attendance'
);

?>

<?php if (!$isAdmin): ?>

    <section class="panel attendance-action-panel">

        <div class="panel-heading">

            <div>

                <div class="eyebrow">
                    TODAY · <?= e(date('d M Y')) ?>
                </div>

                <h2>Your daily attendance</h2>

                <p class="muted">
                    You must mark your own check-in and check-out.
                </p>

            </div>

            <span class="status <?= $todayRecord ? 'present' : 'pending' ?>">
                <?= $todayRecord ? 'Attendance started' : 'Not checked in' ?>
            </span>

        </div>

        <?php if ($error): ?>

            <div class="alert error">
                <?= e($error) ?>
            </div>

        <?php endif; ?>

        <div class="attendance-actions">

            <div>

                <span class="stat-label">CHECK IN</span>

                <strong>
                    <?= e($todayRecord['check_in'] ?? '—') ?>
                </strong>

            </div>

            <div>

                <span class="stat-label">CHECK OUT</span>

                <strong>
                    <?= e($todayRecord['check_out'] ?? '—') ?>
                </strong>

            </div>

            <form method="post">

                <?= csrf_field() ?>

                <?php if (!$todayRecord): ?>

                    <input
                        type="hidden"
                        name="attendance_action"
                        value="check_in"
                    >

                    <button class="btn-primary" type="submit">
                        Check in now →
                    </button>

                <?php elseif (empty($todayRecord['check_out'])): ?>

                    <input
                        type="hidden"
                        name="attendance_action"
                        value="check_out"
                    >

                    <button class="btn-primary" type="submit">
                        Check out now →
                    </button>

                <?php else: ?>

                    <button
                        class="btn-secondary"
                        type="button"
                        disabled
                    >
                        Day completed
                    </button>

                <?php endif; ?>

            </form>

        </div>

    </section>

<?php else: ?>

    <section class="panel">

        <div class="eyebrow">REPORT FILTERS</div>

        <h2>Find employee attendance</h2>

        <form method="get" class="report-filters">

            <input
                type="search"
                name="search"
                placeholder="Employee name, code or email"
                value="<?= e($search) ?>"
            >

            <label>
                From

                <input
                    type="date"
                    name="from"
                    value="<?= e($from) ?>"
                >
            </label>

            <label>
                To

                <input
                    type="date"
                    name="to"
                    value="<?= e($to) ?>"
                >
            </label>

            <select name="status">

                <option value="">All statuses</option>

                <?php foreach (
                    [
                        'present' => 'Present',
                        'late' => 'Late',
                        'absent' => 'Absent',
                        'half_day' => 'Half day'
                    ] as $k => $v
                ): ?>

                    <option
                        value="<?= e($k) ?>"
                        <?= $status === $k ? 'selected' : '' ?>
                    >
                        <?= e($v) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <button class="btn-primary" type="submit">
                Search reports
            </button>

            <a class="btn-secondary" href="attendance.php">
                Reset
            </a>

        </form>

        <p class="form-hint">
            Showing up to 500 matching records.
            Admins can view reports but cannot mark attendance
            on behalf of employees.
        </p>

    </section>

<?php endif; ?>

<section class="panel">

    <div class="panel-heading">

        <div>

            <div class="eyebrow">RECORD HISTORY</div>

            <h2>
                <?= $isAdmin
                    ? 'Employee attendance records'
                    : 'Your attendance history'
                ?>
            </h2>

        </div>

        <span class="count-pill">
            <?= count($rows) ?> records
        </span>

    </div>

    <?php if ($rows): ?>

        <div class="table-wrap">

            <table>

                <thead>

                    <tr>

                        <?php if ($isAdmin): ?>

                            <th>Employee</th>
                            <th>Department</th>

                        <?php endif; ?>

                        <th>Date</th>
                        <th>Check in</th>
                        <th>Check out</th>
                        <th>Status</th>

                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($rows as $r): ?>

                        <tr>

                            <?php if ($isAdmin): ?>

                                <td>

                                    <strong>
                                        <?= e(
                                            $r['first_name'] . ' ' . $r['last_name']
                                        ) ?>
                                    </strong>

                                    <small>
                                        <?= e($r['employee_code']) ?>
                                        ·
                                        <?= e($r['email']) ?>
                                    </small>

                                </td>

                                <td>
                                    <?= e($r['department_name'] ?? '—') ?>
                                </td>

                            <?php endif; ?>

                            <td>
                                <?= e(
                                    date(
                                        'd M Y',
                                        strtotime($r['attendance_date'])
                                    )
                                ) ?>
                            </td>

                            <td>
                                <?= e($r['check_in'] ?: '—') ?>
                            </td>

                            <td>
                                <?= e($r['check_out'] ?: '—') ?>
                            </td>

                            <td>

                                <span class="status <?= e($r['status']) ?>">

                                    <?= e(
                                        ucwords(
                                            str_replace(
                                                '_',
                                                ' ',
                                                $r['status']
                                            )
                                        )
                                    ) ?>

                                </span>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php else: ?>

        <div class="empty-state">
            No attendance records match your search.
        </div>

    <?php endif; ?>

</section>

<?php page_footer(); ?>
