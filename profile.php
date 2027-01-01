<?php
require_once 'includes/functions.php';
require_admin();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('A valid employee ID is required.');
}

$stmt = $pdo->prepare(
    "SELECT e.*, d.department_name, u.username, u.account_status
     FROM employees e
     LEFT JOIN departments d ON d.department_id = e.department_id
     LEFT JOIN users u ON u.employee_id = e.employee_id
     WHERE e.employee_id = ? LIMIT 1"
);
$stmt->execute([$id]);
$employee = $stmt->fetch();

if (!$employee) {
    http_response_code(404);
    exit('Employee profile not found.');
}

page_header('Employee profile');
$fullName = trim($employee['first_name'] . ' ' . $employee['last_name']);
?>
<section class="panel employee-profile-panel">
    <div class="profile-top">
        <div class="profile-monogram"><?= e(strtoupper(substr($employee['first_name'], 0, 1) . substr($employee['last_name'], 0, 1))) ?></div>
        <div class="profile-title">
            <div class="eyebrow">EMPLOYEE PROFILE</div>
            <h2><?= e($fullName) ?></h2>
            <p><?= e($employee['designation'] ?: 'Designation not set') ?> · <?= e($employee['department_name'] ?? 'No department') ?></p>
            <span class="status <?= e($employee['employment_status']) ?>"><?= e(ucfirst($employee['employment_status'])) ?></span>
        </div>
        <a class="btn-secondary profile-back" href="employees.php">← Back to employees</a>
    </div>

    <div class="form-divider">Identity details</div>
    <div class="profile-details-grid">
        <div><span>Employee code</span><strong><?= e($employee['employee_code']) ?></strong></div>
        <div><span>Business ID</span><strong><?= e($employee['business_id'] ?: 'Not provided') ?></strong></div>
        <div><span>Database employee ID</span><strong>#<?= (int)$employee['employee_id'] ?></strong></div>
        <div><span>Full name</span><strong><?= e($fullName) ?></strong></div>
        <div><span>Email address</span><strong><?= e($employee['email']) ?></strong></div>
        <div><span>Phone number</span><strong><?= e($employee['phone'] ?: 'Not provided') ?></strong></div>
        <div><span>Qualification</span><strong><?= e($employee['qualification'] ?: 'Not provided') ?></strong></div>
        <div><span>Blood group</span><strong><?= e($employee['blood_group'] ?: 'Not provided') ?></strong></div>
        <div><span>Department</span><strong><?= e($employee['department_name'] ?? 'Not assigned') ?></strong></div>
        <div><span>Designation</span><strong><?= e($employee['designation'] ?: 'Not assigned') ?></strong></div>
        <div><span>Joining date</span><strong><?= e($employee['joining_date']) ?></strong></div>
        <div><span>Login username</span><strong><?= e($employee['username'] ?: 'No login account') ?></strong></div>
        <div><span>Account status</span><strong><?= e($employee['account_status'] ? ucfirst($employee['account_status']) : 'No login account') ?></strong></div>
        <div class="profile-address"><span>Complete address</span><strong><?= nl2br(e($employee['address'] ?: 'Not provided')) ?></strong></div>
    </div>
    <p class="profile-note">Employee personal details are maintained by the employee through Settings. Work assignment details are managed by administrators.</p>
</section>
<?php page_footer(); ?>
