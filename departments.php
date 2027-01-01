
<?php

require_once 'includes/functions.php';

require_admin();

$error = '';



if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $name = trim($_POST['department_name'] ?? '');
    $desc = trim($_POST['description'] ?? '');

    if ($name === '') {

        $error = 'Department name is required.';

    } else {

        try {

            $pdo->prepare(
                'INSERT INTO departments
                (department_name, description)
                VALUES (?, ?)'
            )->execute([
                $name,
                $desc ?: null
            ]);

            flash('Department added.');

            redirect('departments.php');

        } catch (PDOException $e) {

            $error = 'Could not add department. The name may already exist.';
        }
    }
}


// ============================================
// FETCH DEPARTMENT RECORDS
// ============================================

$rows = $pdo->query(
    'SELECT
        d.*,
        COUNT(e.employee_id) AS employee_count
     FROM departments d
     LEFT JOIN employees e
        ON e.department_id = d.department_id
     GROUP BY d.department_id
     ORDER BY d.department_name'
)->fetchAll();


// ============================================
// PAGE HEADER
// ============================================

page_header('Departments');

?>

<!-- ========================================
     DEPARTMENT MANAGEMENT
========================================= -->

<div class="two-column">

    <!-- ====================================
         ADD DEPARTMENT SECTION
    ===================================== -->

    <section class="panel">

        <div class="eyebrow">
            ORGANIZATION
        </div>

        <h2>Add department</h2>

        <?php if ($error): ?>

            <div class="alert error">
                <?= e($error) ?>
            </div>

        <?php endif; ?>

        <form method="post" class="form-grid">

            <?= csrf_field() ?>

            <!-- Department Name -->

            <label class="span-two">

                Department name

                <input
                    name="department_name"
                    required
                    maxlength="100"
                >

            </label>

            <!-- Department Description -->

            <label class="span-two">

                Description

                <textarea
                    name="description"
                    rows="4"
                ></textarea>

            </label>

            <!-- Form Actions -->

            <div class="form-actions">

                <button class="btn-primary">
                    Add department
                </button>

            </div>

        </form>

    </section>


    <!-- ====================================
         DEPARTMENT DIRECTORY SECTION
    ===================================== -->

    <section class="panel">

        <div class="panel-heading">

            <div>

                <div class="eyebrow">
                    DIRECTORY
                </div>

                <h2>Departments</h2>

            </div>

            <span class="count-pill">
                <?= count($rows) ?> total
            </span>

        </div>


        <!-- Department Table -->

        <div class="table-wrap">

            <table>

                <thead>

                    <tr>

                        <th>Department</th>
                        <th>Employees</th>

                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($rows as $r): ?>

                        <tr>

                            <td>

                                <strong>
                                    <?= e($r['department_name']) ?>
                                </strong>

                                <small>
                                    <?= e($r['description'] ?? '') ?>
                                </small>

                            </td>

                            <td>
                                <?= (int) $r['employee_count'] ?>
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
