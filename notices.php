<?php
require_once 'includes/functions.php';
require_login();

$isAdmin = (($_SESSION['role'] ?? '') === 'admin');
$employeeId = $isAdmin ? null : require_employee();

$pdo->exec("
    CREATE TABLE IF NOT EXISTS notices (
        notice_id INT AUTO_INCREMENT PRIMARY KEY,
        notice_title VARCHAR(180) NOT NULL,
        notice_message TEXT NOT NULL,
        notice_type ENUM('General','Important','Urgent') NOT NULL DEFAULT 'General',
        target_department_id INT NULL,
        expiry_date DATE NULL,
        system_key VARCHAR(50) NULL UNIQUE,
        created_by INT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_notice_department FOREIGN KEY (target_department_id)
            REFERENCES departments(department_id) ON DELETE SET NULL ON UPDATE CASCADE,
        CONSTRAINT fk_notice_creator FOREIGN KEY (created_by)
            REFERENCES users(user_id) ON DELETE SET NULL ON UPDATE CASCADE,
        INDEX idx_notice_created (created_at),
        INDEX idx_notice_target (target_department_id),
        INDEX idx_notice_expiry (expiry_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

$welcomeCheck = $pdo->prepare("SELECT notice_id FROM notices WHERE system_key = 'welcome' LIMIT 1");
$welcomeCheck->execute();
if (!$welcomeCheck->fetchColumn()) {
    $welcome = $pdo->prepare("
        INSERT INTO notices
            (notice_title, notice_message, notice_type, target_department_id, expiry_date, system_key, created_by)
        VALUES
            ('Welcome to StafZen',
             'Welcome to our employee management platform. Stay connected and updated with all company announcements.',
             'General', NULL, NULL, 'welcome', NULL)
    ");
    $welcome->execute();
}

$error = '';
$success = '';

if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'publish') {
        $title = trim($_POST['notice_title'] ?? '');
        $message = trim($_POST['notice_message'] ?? '');
        $type = $_POST['notice_type'] ?? 'General';
        $departmentValue = $_POST['target_department'] ?? 'all';
        $expiry = trim($_POST['expiry_date'] ?? '');

        try {
            if ($title === '' || $message === '') {
                throw new RuntimeException('Please enter both a notice title and description.');
            }
            if (!in_array($type, ['General', 'Important', 'Urgent'], true)) {
                throw new RuntimeException('Please select a valid notice category.');
            }

            $departmentId = null;
            if ($departmentValue !== 'all') {
                if (!ctype_digit((string)$departmentValue)) {
                    throw new RuntimeException('Please select a valid department.');
                }
                $departmentId = (int)$departmentValue;
                $checkDepartment = $pdo->prepare("SELECT COUNT(*) FROM departments WHERE department_id = ?");
                $checkDepartment->execute([$departmentId]);
                if (!$checkDepartment->fetchColumn()) {
                    throw new RuntimeException('The selected department could not be found.');
                }
            }

            if ($expiry !== '') {
                $date = DateTime::createFromFormat('Y-m-d', $expiry);
                if (!$date || $date->format('Y-m-d') !== $expiry) {
                    throw new RuntimeException('Please select a valid expiry date.');
                }
                if ($expiry < date('Y-m-d')) {
                    throw new RuntimeException('Expiry date cannot be in the past.');
                }
            } else {
                $expiry = null;
            }

            $insert = $pdo->prepare("
                INSERT INTO notices
                    (notice_title, notice_message, notice_type, target_department_id, expiry_date, created_by)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $insert->execute([
                $title, $message, $type, $departmentId, $expiry,
                (int)($_SESSION['user_id'] ?? 0)
            ]);
            flash('Notice published successfully.');
            redirect('notices.php');
        } catch (RuntimeException $ex) {
            $error = $ex->getMessage();
        } catch (PDOException $ex) {
            error_log('STAFZEN notice publish failed: '.$ex->getMessage());
            $error = 'Could not publish this notice. Please try again.';
        }
    } elseif ($action === 'delete') {
        $noticeId = filter_input(INPUT_POST, 'notice_id', FILTER_VALIDATE_INT);
        if ($noticeId) {
            $delete = $pdo->prepare("DELETE FROM notices WHERE notice_id = ? AND system_key IS NULL");
            $delete->execute([$noticeId]);
            flash($delete->rowCount() ? 'Notice deleted successfully.' : 'This notice cannot be deleted.');
        }
        redirect('notices.php');
    }
}

$departments = $pdo->query("SELECT department_id, department_name FROM departments ORDER BY department_name")->fetchAll();

$where = " (n.expiry_date IS NULL OR n.expiry_date >= CURDATE()) ";
$params = [];
if (!$isAdmin) {
    $where .= " AND (n.target_department_id IS NULL OR n.target_department_id = (
        SELECT e.department_id FROM employees e WHERE e.employee_id = ?
    ))";
    $params[] = $employeeId;
}

$list = $pdo->prepare("
    SELECT n.*, d.department_name,
           COALESCE(NULLIF(TRIM(CONCAT(e.first_name, ' ', e.last_name)), ''), 'Admin') AS posted_by
    FROM notices n
    LEFT JOIN departments d ON d.department_id = n.target_department_id
    LEFT JOIN users u ON u.user_id = n.created_by
    LEFT JOIN employees e ON e.employee_id = u.employee_id
    WHERE $where
    ORDER BY (n.system_key = 'welcome') DESC,
             FIELD(n.notice_type, 'Urgent', 'Important', 'General'),
             n.created_at DESC
");
$list->execute($params);
$notices = $list->fetchAll();

$totalNotices = count($notices);
$importantCount = count(array_filter($notices, fn($n) => in_array($n['notice_type'], ['Important', 'Urgent'], true)));
$recentCount = count(array_filter($notices, fn($n) => $n['system_key'] !== 'welcome'));

page_header('Notice Board');
?>
<section class="notice-page">
    <header class="notice-header">
        <div class="tagline">COMMUNICATION CENTER</div>
        <h2>Notice <span>Board.</span></h2>
        <p>Stay updated with company announcements, important information and employee notifications.</p>
    </header>

    <section class="notice-stats">
        <div class="notice-stat"><p><?= $isAdmin ? 'Total Active Notices' : 'Your Notices' ?></p><h2><?= $totalNotices ?></h2></div>
        <div class="notice-stat"><p>Important Notices</p><h2><?= $importantCount ?></h2></div>
        <div class="notice-stat"><p>Company Announcements</p><h2><?= $recentCount ?></h2></div>
    </section>

    <section class="notice-layout <?= $isAdmin ? '' : 'employee-notice-layout' ?>">
        <?php if ($isAdmin): ?>
        <div class="notice-box">
            <h2>+ Create New Notice</h2>
            <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
            <form class="notice-form" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="publish">
                <label>Notice Title</label>
                <input type="text" name="notice_title" maxlength="180" placeholder="Enter notice title" required>
                <label>Notice Description</label>
                <textarea name="notice_message" placeholder="Write your announcement..." required></textarea>
                <label>Notice Category</label>
                <select name="notice_type" required>
                    <option value="General">General</option>
                    <option value="Important">Important</option>
                    <option value="Urgent">Urgent</option>
                </select>
                <label>Publish To</label>
                <select name="target_department">
                    <option value="all">All Employees</option>
                    <?php foreach ($departments as $department): ?>
                        <option value="<?= (int)$department['department_id'] ?>"><?= e($department['department_name']) ?> Department</option>
                    <?php endforeach; ?>
                </select>
                <label>Expiry Date <span class="notice-optional">(optional)</span></label>
                <input type="date" name="expiry_date" min="<?= e(date('Y-m-d')) ?>">
                <button type="submit">Publish Notice →</button>
            </form>
            <p class="notice-form-hint">Leave the expiry date empty to keep the notice active until an admin deletes it.</p>
        </div>
        <?php endif; ?>

        <div class="notice-box">
            <h2><?= $isAdmin ? 'Recent Announcements' : 'Latest Announcements' ?></h2>
            <div class="notice-list">
                <?php if (!$notices): ?>
                    <div class="notice-empty">There are no active notices at the moment.</div>
                <?php else: foreach ($notices as $notice):
                    $typeClass = strtolower($notice['notice_type']);
                    $isWelcome = $notice['system_key'] === 'welcome';
                ?>
                    <article class="notice-card <?= e($typeClass) ?> <?= $isWelcome ? 'welcome-notice' : '' ?>">
                        <div class="notice-top">
                            <h3><?= e($notice['notice_title']) ?><?= $isWelcome ? ' <span class="notice-permanent">PERMANENT</span>' : '' ?></h3>
                            <span class="notice-tag"><?= e(strtoupper($notice['notice_type'])) ?></span>
                        </div>
                        <p><?= nl2br(e($notice['notice_message'])) ?></p>
                        <div class="notice-footer">
                            <span>Posted by <?= e($isWelcome ? 'STAFZEN' : $notice['posted_by']) ?> · <?= e($notice['department_name'] ? $notice['department_name'].' Department' : 'All Employees') ?></span>
                            <span><?= e(date('d M Y', strtotime($notice['created_at']))) ?><?= $notice['expiry_date'] ? ' · Expires '.e(date('d M Y', strtotime($notice['expiry_date']))) : '' ?></span>
                        </div>
                        <?php if ($isAdmin && !$isWelcome): ?>
                            <form method="post" class="notice-delete-form" onsubmit="return confirm('Delete this notice?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="notice_id" value="<?= (int)$notice['notice_id'] ?>">
                                <button type="submit" class="notice-delete">Delete notice</button>
                            </form>
                        <?php endif; ?>
                    </article>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </section>

    <?php if ($isAdmin): ?>
    <section class="notice-box notice-table-section">
        <h2>Notice History</h2>
        <div class="notice-table-wrapper">
            <table class="notice-table">
                <thead><tr><th>Notice ID</th><th>Notice Title</th><th>Category</th><th>Publish To</th><th>Posted By</th><th>Publish Date</th><th>Expiry</th></tr></thead>
                <tbody>
                <?php
                $history = $pdo->query("
                    SELECT n.*, d.department_name,
                           COALESCE(NULLIF(TRIM(CONCAT(e.first_name, ' ', e.last_name)), ''), 'Admin') AS posted_by
                    FROM notices n
                    LEFT JOIN departments d ON d.department_id = n.target_department_id
                    LEFT JOIN users u ON u.user_id = n.created_by
                    LEFT JOIN employees e ON e.employee_id = u.employee_id
                    ORDER BY n.created_at DESC
                ")->fetchAll();
                foreach ($history as $item):
                ?>
                    <tr>
                        <td><?= $item['system_key'] === 'welcome' ? 'WELCOME' : 'NT'.str_pad((string)$item['notice_id'], 3, '0', STR_PAD_LEFT) ?></td>
                        <td><?= e($item['notice_title']) ?><?= $item['system_key'] === 'welcome' ? ' (Permanent)' : '' ?></td>
                        <td><?= e($item['notice_type']) ?></td>
                        <td><?= e($item['department_name'] ? $item['department_name'].' Department' : 'All Employees') ?></td>
                        <td><?= e($item['system_key'] === 'welcome' ? 'STAFZEN' : $item['posted_by']) ?></td>
                        <td><?= e(date('d-m-Y', strtotime($item['created_at']))) ?></td>
                        <td><?= e($item['expiry_date'] ? date('d-m-Y', strtotime($item['expiry_date'])) : 'Never') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
    <?php endif; ?>
</section>
<?php page_footer(); ?>
