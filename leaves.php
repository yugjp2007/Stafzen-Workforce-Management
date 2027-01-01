
<?php

require_once 'includes/functions.php';

require_login();

$isAdmin = ($_SESSION['role'] ?? '') === 'admin';
$error = '';



if (!$isAdmin) {

    $empId = require_employee();



    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        verify_csrf();

        try {

            $type = (int) ($_POST['leave_type_id'] ?? 0);
            $start = $_POST['start_date'] ?? '';
            $end = $_POST['end_date'] ?? '';
            $reason = trim($_POST['reason'] ?? '');


            // Validate required fields.

            if (!$type || !$start || !$end || $reason === '') {

                throw new RuntimeException(
                    'Complete all leave application fields.'
                );
            }


            // Validate leave dates.

            $sd = DateTime::createFromFormat('Y-m-d', $start);
            $ed = DateTime::createFromFormat('Y-m-d', $end);

            if (
                !$sd
                || !$ed
                || $sd->format('Y-m-d') !== $start
                || $ed->format('Y-m-d') !== $end
                || $end < $start
            ) {

                throw new RuntimeException(
                    'Please select valid leave dates. End date cannot be before start date.'
                );
            }


            // Prevent applications for past dates.

            if ($start < date('Y-m-d')) {

                throw new RuntimeException(
                    'Leave applications cannot start in the past.'
                );
            }


            // Validate leave type.

            $t = $pdo->prepare(
                'SELECT COUNT(*)
                 FROM leave_types
                 WHERE leave_type_id = ?'
            );

            $t->execute([$type]);

            if (!$t->fetchColumn()) {

                throw new RuntimeException(
                    'Select a valid leave type.'
                );
            }


            // Check overlapping leave requests.

            $over = $pdo->prepare(
                "SELECT COUNT(*)
                 FROM leave_requests
                 WHERE employee_id = ?
                 AND status IN ('pending', 'approved')
                 AND NOT (
                    end_date < ?
                    OR start_date > ?
                 )"
            );

            $over->execute([
                $empId,
                $start,
                $end
            ]);

            if ($over->fetchColumn()) {

                throw new RuntimeException(
                    'You already have a pending or approved leave request overlapping these dates.'
                );
            }


            // Insert leave application.

            $pdo->prepare(
                'INSERT INTO leave_requests (
                    employee_id,
                    leave_type_id,
                    start_date,
                    end_date,
                    reason
                )
                VALUES (?, ?, ?, ?, ?)'
            )->execute([
                $empId,
                $type,
                $start,
                $end,
                $reason
            ]);

            flash(
                'Your leave application has been submitted.'
            );

            redirect('leaves.php');


        } catch (RuntimeException $ex) {

            $error = $ex->getMessage();

        } catch (PDOException $ex) {

            $error = 'Could not submit your leave request. Please try again.';
        }
    }


    // ========================================
    // FETCH AVAILABLE LEAVE TYPES
    // ========================================

    $types = $pdo->query(
        'SELECT *
         FROM leave_types
         ORDER BY leave_name'
    )->fetchAll();


    // ========================================
    // FETCH EMPLOYEE LEAVE HISTORY
    // ========================================

    $q = $pdo->prepare(
        'SELECT
            l.*,
            t.leave_name
         FROM leave_requests l
         JOIN leave_types t
            ON t.leave_type_id = l.leave_type_id
         WHERE l.employee_id = ?
         ORDER BY l.created_at DESC'
    );

    $q->execute([$empId]);

    $rows = $q->fetchAll();


// ============================================
// ADMIN LEAVE MANAGEMENT
// ============================================

} else {


    // ========================================
    // HANDLE ADMIN LEAVE DECISION
    // ========================================

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        verify_csrf();

        $id = (int) ($_POST['leave_id'] ?? 0);

        $decision = $_POST['decision'] ?? '';

        $remarks = trim(
            $_POST['admin_remarks'] ?? ''
        );


        // Validate decision.

        if (
            !in_array(
                $decision,
                ['approved', 'rejected'],
                true
            )
        ) {

            $error = 'Invalid leave decision.';

        } else {

            // Update leave request status.

            $q = $pdo->prepare(
                "UPDATE leave_requests
                 SET
                    status = ?,
                    reviewed_by = ?,
                    reviewed_at = NOW(),
                    admin_remarks = ?
                 WHERE leave_id = ?
                 AND status = 'pending'"
            );

            $q->execute([
                $decision,
                (int) $_SESSION['user_id'],
                $remarks ?: null,
                $id
            ]);


            // Check whether the request was updated.

            if ($q->rowCount()) {

                flash(
                    'Leave request '
                    . (
                        $decision === 'approved'
                            ? 'approved'
                            : 'rejected'
                    )
                    . '.'
                );

                redirect('leaves.php');

            } else {

                $error = 'This request was already reviewed or does not exist.';
            }
        }
    }


    // ========================================
    // ADMIN SEARCH AND FILTERS
    // ========================================

    $filter = $_GET['status'] ?? '';

    $search = trim($_GET['search'] ?? '');

    $where = [];
    $params = [];


    // Filter by leave status.

    if (
        in_array(
            $filter,
            ['pending', 'approved', 'rejected', 'cancelled'],
            true
        )
    ) {

        $where[] = 'l.status = ?';

        $params[] = $filter;
    }


    // Search employee records.

    if ($search !== '') {

        $where[] = '(
            e.first_name LIKE ?
            OR e.last_name LIKE ?
            OR e.employee_code LIKE ?
        )';

        $v = '%' . $search . '%';

        array_push(
            $params,
            $v,
            $v,
            $v
        );
    }


    // ========================================
    // FETCH ADMIN LEAVE REPORTS
    // ========================================

    $sql = '
        SELECT
            l.*,
            t.leave_name,
            e.first_name,
            e.last_name,
            e.employee_code,
            d.department_name,
            u.username AS reviewer_name

        FROM leave_requests l

        JOIN leave_types t
            ON t.leave_type_id = l.leave_type_id

        JOIN employees e
            ON e.employee_id = l.employee_id

        LEFT JOIN departments d
            ON d.department_id = e.department_id

        LEFT JOIN users u
            ON u.user_id = l.reviewed_by
    ';


    // Apply filters dynamically.

    if ($where) {

        $sql .= ' WHERE ' . implode(' AND ', $where);
    }


    // Sort pending requests first.

    $sql .= '
        ORDER BY
            CASE
                WHEN l.status = "pending" THEN 0
                ELSE 1
            END,
            l.created_at DESC

        LIMIT 500
    ';


    $q = $pdo->prepare($sql);

    $q->execute($params);

    $rows = $q->fetchAll();
}


// ============================================
// PAGE HEADER
// ============================================

page_header(
    $isAdmin
        ? 'Leave management'
        : 'My leave requests'
);

?>


<!-- ========================================
     DISPLAY ERROR MESSAGES
========================================= -->

<?php if ($error): ?>

    <div class="alert error">
        <?= e($error) ?>
    </div>

<?php endif; ?>


<!-- ========================================
     EMPLOYEE LEAVE APPLICATION SECTION
========================================= -->

<?php if (!$isAdmin): ?>


    <div class="two-column">


        <!-- ====================================
             APPLY FOR LEAVE
        ===================================== -->

        <section class="panel">

            <div class="eyebrow">
                TIME OFF
            </div>

            <h2>Apply for leave</h2>

            <p class="muted">
                Submit your request for administrator review.
            </p>


            <!-- Leave Application Form -->

            <form method="post" class="form-grid">

                <?= csrf_field() ?>


                <!-- Leave Type -->

                <label class="span-two">

                    Leave type

                    <select
                        name="leave_type_id"
                        required
                    >

                        <option value="">
                            Choose leave type
                        </option>

                        <?php foreach ($types as $t): ?>

                            <option value="<?= (int) $t['leave_type_id'] ?>">

                                <?= e($t['leave_name']) ?>

                                <?= !$t['is_paid'] ? ' (Unpaid)' : '' ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </label>


                <!-- Start Date -->

                <label>

                    Start date

                    <input
                        type="date"
                        name="start_date"
                        min="<?= e(date('Y-m-d')) ?>"
                        required
                        value="<?= e($_POST['start_date'] ?? '') ?>"
                    >

                </label>


                <!-- End Date -->

                <label>

                    End date

                    <input
                        type="date"
                        name="end_date"
                        min="<?= e(date('Y-m-d')) ?>"
                        required
                        value="<?= e($_POST['end_date'] ?? '') ?>"
                    >

                </label>


                <!-- Leave Reason -->

                <label class="span-two">

                    Reason

                    <textarea
                        name="reason"
                        rows="4"
                        required
                        placeholder="Briefly explain why you need leave..."
                    ><?= e($_POST['reason'] ?? '') ?></textarea>

                </label>


                <!-- Form Actions -->

                <div class="form-actions">

                    <button
                        class="btn-primary"
                        type="submit"
                    >
                        Submit application →
                    </button>

                </div>

            </form>

        </section>



        <!-- ====================================
             LEAVE APPLICATION GUIDANCE
        ===================================== -->

        <section class="panel leave-guidance">

            <div class="eyebrow">
                REQUEST GUIDE
            </div>

            <h2>Before you apply</h2>

            <ul>

                <li>
                    Choose the correct leave category.
                </li>
<p>
                ㅤ
                        </p>
                <li>
                    Select accurate start and end dates.
                </li>
<p>
                ㅤ
                        </p>
                <li>
                    Provide a clear reason for your request.
                </li>
<p>
                ㅤ
                        </p>
                <li>
                    Track the decision in your leave history.
                </li>

            </ul>
             <p>
                ㅤ
                        </p>   
                            
            <p class="form-hint">
                Overlapping pending or approved requests are not allowed.
            </p>

        </section>

    </div>


<!-- ========================================
     ADMIN LEAVE FILTER SECTION
========================================= -->

<?php else: ?>


    <section class="panel">

        <div class="eyebrow">
            WORKFORCE TIME OFF
        </div>

        <h2>Review employee requests</h2>


        <!-- Search and Filter Form -->

        <form method="get" class="report-filters">


            <!-- Employee Search -->

            <input
                type="search"
                name="search"
                placeholder="Search employee or code"
                value="<?= e($search) ?>"
            >


            <!-- Status Filter -->

            <select name="status">

                <option value="">
                    All requests
                </option>

                <?php foreach (
                    [
                        'pending' => 'Pending',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
                        'cancelled' => 'Cancelled'
                    ] as $k => $v
                ): ?>

                    <option
                        value="<?= e($k) ?>"
                        <?= $filter === $k ? 'selected' : '' ?>
                    >
                        <?= e($v) ?>
                    </option>

                <?php endforeach; ?>

            </select>


            <!-- Filter Buttons -->

            <button class="btn-primary">
                Filter
            </button>

            <a
                class="btn-secondary"
                href="leaves.php"
            >
                Reset
            </a>

        </form>

    </section>


<?php endif; ?>


<!-- ========================================
     LEAVE REQUEST HISTORY
========================================= -->

<section class="panel">

    <div class="panel-heading">

        <div>

            <div class="eyebrow">
                REQUEST HISTORY
            </div>

            <h2>

                <?= $isAdmin
                    ? 'All employee leave requests'
                    : 'Your applications'
                ?>

            </h2>

        </div>


        <!-- Request Count -->

        <span class="count-pill">
            <?= count($rows) ?> requests
        </span>

    </div>


    <!-- ====================================
         DISPLAY LEAVE RECORDS
    ===================================== -->

    <?php if ($rows): ?>


        <div class="table-wrap">

            <table>


                <!-- Table Header -->

                <thead>

                    <tr>

                        <?php if ($isAdmin): ?>

                            <th>Employee</th>

                        <?php endif; ?>

                        <th>Leave type</th>

                        <th>Dates</th>

                        <th>Reason</th>

                        <th>Status</th>

                        <?php if ($isAdmin): ?>

                            <th>Review</th>

                        <?php else: ?>

                            <th>Admin remarks</th>

                        <?php endif; ?>

                    </tr>

                </thead>


                <!-- Table Body -->

                <tbody>

                    <?php foreach ($rows as $r): ?>

                        <tr>


                            <!-- Employee Details -->

                            <?php if ($isAdmin): ?>

                                <td>

                                    <strong>

                                        <?= e(
                                            $r['first_name']
                                            . ' '
                                            . $r['last_name']
                                        ) ?>

                                    </strong>

                                    <small>

                                        <?= e($r['employee_code']) ?>

                                        ·

                                        <?= e(
                                            $r['department_name']
                                            ?? 'No department'
                                        ) ?>

                                    </small>

                                </td>

                            <?php endif; ?>


                            <!-- Leave Type -->

                            <td>
                                <?= e($r['leave_name']) ?>
                            </td>


                            <!-- Leave Dates -->

                            <td>

                                <?= e(
                                    date(
                                        'd M Y',
                                        strtotime($r['start_date'])
                                    )
                                ) ?>

                                –

                                <?= e(
                                    date(
                                        'd M Y',
                                        strtotime($r['end_date'])
                                    )
                                ) ?>

                            </td>


                            <!-- Leave Reason -->

                            <td class="reason-cell">
                                <?= e($r['reason']) ?>
                            </td>


                            <!-- Leave Status -->

                            <td>

                                <span class="status <?= e($r['status']) ?>">

                                    <?= e(
                                        ucfirst($r['status'])
                                    ) ?>

                                </span>

                            </td>


                            <!-- ====================================
                                 ADMIN REVIEW SECTION
                            ===================================== -->

                            <td>


                                <?php if (
                                    $isAdmin
                                    && $r['status'] === 'pending'
                                ): ?>


                                    <!-- Approve / Reject Form -->

                                    <form
                                        method="post"
                                        class="review-form"
                                    >

                                        <?= csrf_field() ?>


                                        <input
                                            type="hidden"
                                            name="leave_id"
                                            value="<?= (int) $r['leave_id'] ?>"
                                        >


                                        <!-- Optional Remarks -->

                                        <input
                                            name="admin_remarks"
                                            placeholder="Optional remarks"
                                        >


                                        <!-- Approve Button -->

                                        <button
                                            class="btn-primary small-btn"
                                            name="decision"
                                            value="approved"
                                        >
                                            Approve
                                        </button>


                                        <!-- Reject Button -->

                                        <button
                                            class="btn-danger small-btn"
                                            name="decision"
                                            value="rejected"
                                        >
                                            Reject
                                        </button>

                                    </form>


                                <?php elseif ($isAdmin): ?>


                                    <!-- Previously Reviewed Requests -->

                                    <?= e(
                                        $r['admin_remarks']
                                        ?: 'Reviewed'
                                        . (
                                            $r['reviewer_name']
                                                ? ' by ' . $r['reviewer_name']
                                                : ''
                                        )
                                    ) ?>


                                <?php else: ?>


                                    <!-- Employee Admin Remarks -->

                                    <?= e(
                                        $r['admin_remarks'] ?: '—'
                                    ) ?>


                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>


    <?php else: ?>


        <!-- Empty State -->

        <div class="empty-state">
            No leave requests found.
        </div>


    <?php endif; ?>

</section>


<!-- ========================================
     PAGE FOOTER
========================================= -->

<?php page_footer(); ?>
