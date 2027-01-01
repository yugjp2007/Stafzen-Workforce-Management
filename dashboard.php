
<?php

require_once 'includes/functions.php';
require_login();


$isAdmin = $_SESSION['role'] === 'admin';
$today = date('Y-m-d');


$present = 0;
$pending = 0;
$total = 0;
$recent = [];


// Admin Dashboard
if ($isAdmin) {


    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM attendance
        WHERE attendance_date = ?
        AND status IN ('present', 'late')
    ");

    $stmt->execute([$today]);

    $present = (int) $stmt->fetchColumn();


    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM leave_requests
        WHERE status = 'pending'
    ");

    $stmt->execute();

    $pending = (int) $stmt->fetchColumn();


    $total = (int) $pdo->query("
        SELECT COUNT(*)
        FROM employees
        WHERE employment_status = 'active'
    ")->fetchColumn();


    $recent = $pdo->query("
        SELECT
            a.attendance_date,
            a.status,
            a.check_in,
            a.check_out,
            e.first_name,
            e.last_name,
            e.employee_code
        FROM attendance a
        JOIN employees e
            ON e.employee_id = a.employee_id
        ORDER BY
            a.attendance_date DESC,
            a.attendance_id DESC
        LIMIT 6
    ")->fetchAll();


} else {


    // Employee Dashboard 
    $empId = current_employee_id($pdo);


    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM attendance
        WHERE employee_id = ?
        AND attendance_date = ?
        AND status IN ('present', 'late')
    ");

    $stmt->execute([
        $empId,
        $today
    ]);

    $present = (int) $stmt->fetchColumn();


    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM leave_requests
        WHERE employee_id = ?
        AND status = 'pending'
    ");

    $stmt->execute([$empId]);

    $pending = (int) $stmt->fetchColumn();


    $total = 1;

    $recent = [];

}


page_header('Overview');

?>


<div class="welcome-panel">


    <div>

        <div class="eyebrow">
            YOUR WORKSPACE
        </div>


        <h2>
            Hello, <?= e($_SESSION['username']) ?>.
        </h2>


        <p>
            Here’s what is happening with your workforce today.
        </p>

    </div>


    <div class="welcome-date">

        <?= date('l') ?>

        <strong>
            <?= date('d M') ?>
        </strong>

    </div>


</div>


<div class="stats-grid">


    <div class="stat-card">

        <span class="stat-label">

            <?= $isAdmin
                ? 'ACTIVE EMPLOYEES'
                : 'YOUR ACCOUNT'
            ?>

        </span>


        <strong>
            <?= $total ?>
        </strong>


        <span class="stat-foot">

            <?= $isAdmin
                ? 'Currently active'
                : 'Signed-in employee'
            ?>

        </span>

    </div>


    <div class="stat-card">

        <span class="stat-label">
            ATTENDANCE RECORDS
        </span>


        <strong>
            <?= $present ?>
        </strong>


        <span class="stat-foot">

            <?= $isAdmin
                ? 'Present or late'
                : 'Your attendance recorded'
            ?>

        </span>

    </div>


    <div class="stat-card">

        <span class="stat-label">
            PENDING APPROVALS
        </span>


        <strong>
            <?= $pending ?>
        </strong>


        <span class="stat-foot">

            <?= $isAdmin
                ? 'Awaiting review'
                : 'Pending leave approvals'
            ?>

        </span>

    </div>


</div>


<?php if ($isAdmin): ?>


    <section class="panel">


        <div class="panel-heading">

            <div>

                <div class="eyebrow">
                    LATEST RECORDS
                </div>

                <h2>
                    Recent attendance
                </h2>

            </div>


            <a
                class="text-link"
                href="attendance.php"
            >
                View all →
            </a>

        </div>


        <?php if ($recent): ?>

            <div class="table-wrap">

                <table>


                    <thead>

                        <tr>

                            <th>Employee</th>
                            <th>Date</th>
                            <th>Check in</th>
                            <th>Check out</th>
                            <th>Status</th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php foreach ($recent as $r): ?>

                            <tr>


                                <td>

                                    <strong>

                                        <?= e(
                                            $r['first_name'] . ' ' .
                                            $r['last_name']
                                        ) ?>

                                    </strong>

                                    <small>
                                        <?= e($r['employee_code']) ?>
                                    </small>

                                </td>


                                <td>
                                    <?= e($r['attendance_date']) ?>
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

                No attendance records yet.
                Add today's records from Attendance.

            </div>


        <?php endif; ?>


    </section>


<?php else: ?>


    <section class="panel">


        <div class="panel-heading">

            <div>

                <div class="eyebrow">
                    QUICK ACTIONS
                </div>

                <h2>
                    Manage your workday
                </h2>

            </div>

        </div>


        <div class="quick-links">


            <a href="attendance.php">

                View my attendance

                <span>→</span>

            </a>


            <a href="leaves.php">

                Submit or track a leave request

                <span>→</span>

            </a>


        </div>


    </section>


<?php endif; ?>


<!-- Page Footer -->
<?php page_footer(); ?>
