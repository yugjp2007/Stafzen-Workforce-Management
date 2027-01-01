
<?php

require_once 'includes/functions.php';

require_admin();



if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['delete_employee'])
) {

    verify_csrf();

    $id = (int) ($_POST['employee_id'] ?? 0);

    try {

        if ($id <= 0) {
            throw new RuntimeException('Invalid employee ID.');
        }

        $pdo->beginTransaction();

        // Lock and verify the employee before removing anything.
        $checkEmployee = $pdo->prepare(
            "SELECT employee_id
             FROM employees
             WHERE employee_id = ?
             FOR UPDATE"
        );
        $checkEmployee->execute([$id]);

        if (!$checkEmployee->fetch()) {
            throw new RuntimeException('Employee not found.');
        }

        // Find every table in this database that has a foreign key
        // directly referencing employees.employee_id. This includes
        // attendance, leave requests, user accounts and any additional
        // employee-linked allocation/history tables in the live database.
        $linkedTables = $pdo->query(
            "SELECT TABLE_NAME, COLUMN_NAME
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE()
               AND REFERENCED_TABLE_SCHEMA = DATABASE()
               AND REFERENCED_TABLE_NAME = 'employees'
               AND REFERENCED_COLUMN_NAME = 'employee_id'
             ORDER BY TABLE_NAME"
        )->fetchAll();

        foreach ($linkedTables as $linkedTable) {
            $tableName = str_replace('`', '``', $linkedTable['TABLE_NAME']);
            $columnName = str_replace('`', '``', $linkedTable['COLUMN_NAME']);

            // Identifiers come from MySQL's own schema metadata and are
            // escaped before being used in the DELETE statement.
            $deleteLinked = $pdo->prepare(
                "DELETE FROM `{$tableName}` WHERE `{$columnName}` = ?"
            );
            $deleteLinked->execute([$id]);
        }

        // Delete the employee only after all directly linked records
        // have been removed successfully.
        $deleteEmployee = $pdo->prepare(
            "DELETE FROM employees WHERE employee_id = ?"
        );
        $deleteEmployee->execute([$id]);

        if ($deleteEmployee->rowCount() !== 1) {
            throw new RuntimeException('Employee could not be deleted.');
        }

        $pdo->commit();

        flash('Employee and all related records deleted successfully.');

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log('STAFZEN employee deletion failed: ' . $e->getMessage());

        flash(
            'Could not delete this employee. No changes were saved. Check the database relationships and try again.',
            'error'
        );
    }

    redirect('employees.php');
}


// ============================================
// FETCH EMPLOYEE FOR EDITING
// ============================================

$edit = null;

if (isset($_GET['edit'])) {

    $s = $pdo->prepare(
        "SELECT *
         FROM employees
         WHERE employee_id = ?"
    );

    $s->execute([(int) $_GET['edit']]);

    $edit = $s->fetch();
}


// ============================================
// HANDLE EMPLOYEE FORM SUBMISSION
// ============================================

$error = '';

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && !isset($_POST['delete_employee'])
) {

    verify_csrf();

    $id = (int) ($_POST['employee_id'] ?? 0);

    $code = trim($_POST['employee_code'] ?? '');
    $first = trim($_POST['first_name'] ?? '');
    $last = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $designation = trim($_POST['designation'] ?? '');

    $dept = $_POST['department_id'] !== ''
        ? (int) $_POST['department_id']
        : null;

    $joining = $_POST['joining_date'] ?? date('Y-m-d');

    $status = $_POST['employment_status'] ?? 'active';

    try {

        // ====================================
        // UPDATE EXISTING EMPLOYEE
        // ====================================

        if ($id) {

            $pdo->prepare(
                "UPDATE employees
                 SET
                    department_id = ?,
                    employee_code = ?,
                    first_name = ?,
                    last_name = ?,
                    email = ?,
                    phone = ?,
                    designation = ?,
                    joining_date = ?,
                    employment_status = ?
                 WHERE employee_id = ?"
            )->execute([
                $dept,
                $code,
                $first,
                $last,
                $email,
                $phone,
                $designation,
                $joining,
                $status,
                $id
            ]);

            flash('Employee updated.');

        } else {

            // ====================================
            // ADD NEW EMPLOYEE
            // ====================================

            $pdo->prepare(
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
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            )->execute([
                $dept,
                $code,
                $first,
                $last,
                $email,
                $phone,
                $designation,
                $joining,
                $status
            ]);

            $newId = (int) $pdo->lastInsertId();


            // ====================================
            // CREATE OPTIONAL EMPLOYEE LOGIN
            // ====================================

            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';

            if ($username !== '' && $password !== '') {

                $pdo->prepare(
                    "INSERT INTO users (
                        employee_id,
                        username,
                        password_hash,
                        role
                    )
                    VALUES (?, ?, ?, 'employee')"
                )->execute([
                    $newId,
                    $username,
                    password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    )
                ]);
            }

            flash('Employee added successfully.');
        }

        redirect('employees.php');

    } catch (PDOException $ex) {

        $error = 'Could not save. Check that employee code, email and username are unique. '
            . (
                $ex->getCode() === '23000'
                    ? 'This value may already be in use.'
                    : ''
            );
    }
}


// ============================================
// FETCH DEPARTMENTS
// ============================================

$departments = $pdo->query(
    "SELECT
        department_id,
        department_name
     FROM departments
     ORDER BY department_name"
)->fetchAll();


// ============================================
// FETCH EMPLOYEE RECORDS
// ============================================

$rows = $pdo->query(
    "SELECT
        e.*,
        d.department_name
     FROM employees e
     LEFT JOIN departments d
        ON d.department_id = e.department_id
     ORDER BY e.employee_id DESC"
)->fetchAll();


// ============================================
// PAGE HEADER
// ============================================

page_header('Employees');

?>


<!-- ========================================
     EMPLOYEE MANAGEMENT LAYOUT
========================================= -->

<div class="two-column">


    <!-- ====================================
         ADD / EDIT EMPLOYEE FORM
    ===================================== -->

    <section class="panel">

        <div class="panel-heading">

            <div>

                <div class="eyebrow">
                    <?= $edit ? 'UPDATE RECORD' : 'EMPLOYEE DIRECTORY' ?>
                </div>

                <h2>
                    <?= $edit ? 'Edit employee' : 'Add employee' ?>
                </h2>

            </div>

        </div>


        <!-- Display Form Errors -->

        <?php if ($error): ?>

            <div class="alert error">
                <?= e($error) ?>
            </div>

        <?php endif; ?>


        <!-- Employee Form -->

        <form method="post" class="form-grid">

            <?= csrf_field() ?>

            <input
                type="hidden"
                name="employee_id"
                value="<?= e($edit['employee_id'] ?? '') ?>"
            >


            <!-- Employee Code -->

            <label>

                Employee code

                <input
                    name="employee_code"
                    required
                    value="<?= e($edit['employee_code'] ?? '') ?>"
                    placeholder="STZ-001"
                >

            </label>


            <!-- Department -->

            <label>

                Department

                <select name="department_id">

                    <option value="">
                        Unassigned
                    </option>

                    <?php foreach ($departments as $d): ?>

                        <option
                            value="<?= $d['department_id'] ?>"
                            <?= (string) ($edit['department_id'] ?? '') === (string) $d['department_id'] ? 'selected' : '' ?>
                        >
                            <?= e($d['department_name']) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </label>


            <!-- First Name -->

            <label>

                First name

                <input
                    name="first_name"
                    required
                    value="<?= e($edit['first_name'] ?? '') ?>"
                >

            </label>


            <!-- Last Name -->

            <label>

                Last name

                <input
                    name="last_name"
                    required
                    value="<?= e($edit['last_name'] ?? '') ?>"
                >

            </label>


            <!-- Email -->

            <label>

                Email

                <input
                    type="email"
                    name="email"
                    required
                    value="<?= e($edit['email'] ?? '') ?>"
                >

            </label>


            <!-- Phone -->

            <label>

                Phone

                <input
                    name="phone"
                    value="<?= e($edit['phone'] ?? '') ?>"
                >

            </label>


            <!-- Designation -->

            <label>

                Designation

                <input
                    name="designation"
                    value="<?= e($edit['designation'] ?? '') ?>"
                >

            </label>


            <!-- Joining Date -->

            <label>

                Joining date

                <input
                    type="date"
                    name="joining_date"
                    required
                    value="<?= e($edit['joining_date'] ?? date('Y-m-d')) ?>"
                >

            </label>


            <!-- Employment Status -->

            <label>

                Status

                <select name="employment_status">

                    <option value="active">
                        Active
                    </option>

                    <option
                        value="inactive"
                        <?= ($edit['employment_status'] ?? '') === 'inactive' ? 'selected' : '' ?>
                    >
                        Inactive
                    </option>

                    <option
                        value="terminated"
                        <?= ($edit['employment_status'] ?? '') === 'terminated' ? 'selected' : '' ?>
                    >
                        Terminated
                    </option>

                </select>

            </label>


            <!-- ====================================
                 OPTIONAL EMPLOYEE LOGIN
            ===================================== -->

            <?php if (!$edit): ?>

                <div class="form-divider">
                    Optional employee login (leave blank to create without login)
                </div>


                <!-- Username -->

                <label>

                    Username

                    <input
                        name="username"
                        placeholder="e.g. rahul"
                    >

                </label>


                <!-- Temporary Password -->

                <label>

                    Temporary password

                    <input
                        type="password"
                        name="password"
                        minlength="8"
                    >

                </label>

            <?php endif; ?>


            <!-- ====================================
                 FORM ACTIONS
            ===================================== -->

            <div class="form-actions">

                <button class="btn-primary" type="submit">

                    <?= $edit ? 'Save changes' : 'Add employee' ?>

                </button>

                <?php if ($edit): ?>

                    <a
                        class="btn-secondary"
                        href="employees.php"
                    >
                        Cancel
                    </a>

                <?php endif; ?>

            </div>

        </form>

    </section>



    <!-- ====================================
         EMPLOYEE DIRECTORY
    ===================================== -->

    <section class="panel">

        <div class="panel-heading">

            <div>

                <div class="eyebrow">
                    PEOPLE
                </div>

                <h2>
                    Employee records
                </h2>

            </div>

            <span class="count-pill">
                <?= count($rows) ?> total
            </span>

        </div>


        <!-- Employee Records Table -->

        <div class="table-wrap">

            <table>

                <thead>

                    <tr>

                        <th>Employee</th>
                        <th>Department</th>
                        <th>Status</th>
                        <th>Actions</th>

                    </tr>

                </thead>


                <tbody>

                    <?php foreach ($rows as $r): ?>

                        <tr>


                            <!-- Employee Details -->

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


                            <!-- Department -->

                            <td>
                                <?= e($r['department_name'] ?? '—') ?>
                            </td>


                            <!-- Employment Status -->

                            <td>

                                <span class="status <?= e($r['employment_status']) ?>">

                                    <?= e(
                                        ucfirst($r['employment_status'])
                                    ) ?>

                                </span>

                            </td>


                            <!-- Employee Actions -->

                            <td class="actions">

                                <a href="profile.php?id=<?= (int) $r['employee_id'] ?>">
                                    View profile
                                </a>

                                <a href="employees.php?edit=<?= $r['employee_id'] ?>">
                                    Edit
                                </a>


                                <!-- Delete Employee Form -->

                                <form
                                    method="post"
                                    class="inline-delete"
                                    onsubmit="return confirm('Delete this employee?')"
                                >

                                    <?= csrf_field() ?>

                                    <input
                                        type="hidden"
                                        name="employee_id"
                                        value="<?= (int) $r['employee_id'] ?>"
                                    >

                                    <button
                                        class="danger-link"
                                        type="submit"
                                        name="delete_employee"
                                        value="1"
                                    >
                                        Delete
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </section>

</div>


<!-- ========================================
     PAGE FOOTER
========================================= -->

<?php page_footer(); ?>
