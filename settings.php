<?php
require_once 'includes/functions.php';
require_login();

if (($_SESSION['role'] ?? '') !== 'employee') {
    http_response_code(403);
    exit('Employee profile settings are available only to employee accounts.');
}
$employeeId = require_employee();
$error = '';

$load = $pdo->prepare(
    "SELECT e.*, d.department_name, u.username
     FROM employees e
     LEFT JOIN departments d ON d.department_id = e.department_id
     LEFT JOIN users u ON u.employee_id = e.employee_id
     WHERE e.employee_id = ? LIMIT 1"
);
$load->execute([$employeeId]);
$employee = $load->fetch();

if (!$employee) {
    http_response_code(404);
    exit('Employee profile not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $code = strtoupper(trim($_POST['employee_code'] ?? ''));
    $businessId = trim($_POST['business_id'] ?? '');
    $first = trim($_POST['first_name'] ?? '');
    $last = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $qualification = trim($_POST['qualification'] ?? '');
    $bloodGroup = trim($_POST['blood_group'] ?? '');
    $address = trim($_POST['address'] ?? '');

    $allowedBloodGroups = ['', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    try {
        if ($code === '' || $first === '' || $last === '' ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Please enter a valid employee code, name and email address.');
        }
        if (!in_array($bloodGroup, $allowedBloodGroups, true)) {
            throw new RuntimeException('Please select a valid blood group.');
        }

        $update = $pdo->prepare(
            "UPDATE employees
             SET employee_code = ?, business_id = ?, first_name = ?, last_name = ?,
                 email = ?, phone = ?, qualification = ?, blood_group = ?, address = ?
             WHERE employee_id = ?"
        );
        $update->execute([
            $code, $businessId !== '' ? $businessId : null,
            $first, $last, $email, $phone !== '' ? $phone : null,
            $qualification !== '' ? $qualification : null,
            $bloodGroup !== '' ? $bloodGroup : null,
            $address !== '' ? $address : null, $employeeId
        ]);

        flash('Your profile has been updated successfully.');
        redirect('settings.php');
    } catch (PDOException $ex) {
        error_log('STAFZEN profile update failed: ' . $ex->getMessage());
        $error = $ex->getCode() === '23000'
            ? 'This employee code or email address is already in use.'
            : 'Could not update your profile. Please try again.';
    } catch (RuntimeException $ex) {
        $error = $ex->getMessage();
    }

    // Keep submitted values visible if validation/database update fails.
    $employee = array_merge($employee, [
        'employee_code' => $code, 'business_id' => $businessId,
        'first_name' => $first, 'last_name' => $last, 'email' => $email,
        'phone' => $phone, 'qualification' => $qualification,
        'blood_group' => $bloodGroup, 'address' => $address
    ]);
}

page_header('My profile & settings');
?>
<section class="panel profile-edit-panel">
    <div class="panel-heading">
        <div>
            <div class="eyebrow">PERSONAL INFORMATION</div>
            <h2>Manage your profile</h2>
            <p class="muted">Keep your employee details up to date. Changes are saved to your STAFZEN profile.</p>
        </div>
        <span class="count-pill">Employee</span>
    </div>

    <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

    <form method="post" class="form-grid profile-form">
        <?= csrf_field() ?>
        <div class="form-divider">Identity details</div>

        <label>Employee code
            <input name="employee_code" required maxlength="30" value="<?= e($employee['employee_code']) ?>">
        </label>
        <label>Business ID
            <input name="business_id" maxlength="60" value="<?= e($employee['business_id'] ?? '') ?>" placeholder="Enter business ID">
        </label>
        <label>First name
            <input name="first_name" required maxlength="100" value="<?= e($employee['first_name']) ?>">
        </label>
        <label>Last name
            <input name="last_name" required maxlength="100" value="<?= e($employee['last_name']) ?>">
        </label>
        <label>Email address
            <input type="email" name="email" required maxlength="150" value="<?= e($employee['email']) ?>">
        </label>
        <label>Phone number
            <input name="phone" maxlength="20" value="<?= e($employee['phone']) ?>">
        </label>

        <div class="form-divider">Personal information</div>
        <label>Qualification
            <input name="qualification" maxlength="180" value="<?= e($employee['qualification'] ?? '') ?>" placeholder="e.g. B.Com, MBA, B.Tech">
        </label>
        <label>Blood group
            <select name="blood_group">
                <option value="">Select blood group</option>
                <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $group): ?>
                    <option value="<?= e($group) ?>" <?= ($employee['blood_group'] ?? '') === $group ? 'selected' : '' ?>><?= e($group) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="profile-address-field">Address
            <textarea name="address" rows="3" maxlength="1000" placeholder="Enter your complete address"><?= e($employee['address'] ?? '') ?></textarea>
        </label>

        <div class="form-divider">Work information · managed by administrator</div>
        <div class="profile-readonly-grid">
            <div><span>Department</span><strong><?= e($employee['department_name'] ?? 'Not assigned') ?></strong></div>
            <div><span>Designation</span><strong><?= e($employee['designation'] ?? 'Not assigned') ?></strong></div>
            <div><span>Joining date</span><strong><?= e($employee['joining_date'] ?? '—') ?></strong></div>
            <div><span>Login username</span><strong><?= e($employee['username'] ?? '—') ?></strong></div>
        </div>
        <p class="profile-note">Department, designation and joining date are maintained by your administrator.</p>

        <div class="form-actions">
            <button class="btn-primary" type="submit">Save profile changes</button>
        </div>
    </form>
</section>
<?php page_footer(); ?>
