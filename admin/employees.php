<?php
$pageTitle = 'Employees';
$extraScript = 'tables.js';
require_once __DIR__ . '/includes/header.php';

// Only registered users - from database
$stmt = $pdo->prepare("
    SELECT u.id, u.full_name, u.email, u.department_id, u.role, u.position, u.employee_id, u.avatar, u.created_at, d.name as department_name
    FROM users u
    LEFT JOIN departments d ON d.id = u.department_id
    WHERE u.role = 'employee'
    ORDER BY u.full_name
");
$stmt->execute();
$employees = $stmt->fetchAll();

$departments = $pdo->query("SELECT id, name FROM departments ORDER BY name")->fetchAll();
?>

<div class="employees-container">
    <div class="section-header">
        <div class="header-content">
            <h2 class="section-title">Team Directory</h2>
            <p class="section-subtitle">Manage and view all registered employees</p>
        </div>
        <div class="header-actions">
            <div class="search-box">
                <i class="fas fa-search search-icon"></i>
                <input type="text" id="searchEmployees" class="search-input" placeholder="Search by name or email...">
            </div>
            <button type="button" class="btn btn-primary add-btn" id="addEmployeeBtn" data-modal="modalEmployee">
                <i class="fas fa-plus"></i> Add Employee
            </button>
        </div>
    </div>

    <div class="employees-grid" id="employeesGrid">
        <?php foreach ($employees as $e): 
            $avatarUrl = getAvatarUrl($e['avatar']);
            $initials = strtoupper(substr($e['full_name'], 0, 1));
        ?>
        <div class="employee-card glass" data-id="<?= (int)$e['id'] ?>" data-search="<?= strtolower(htmlspecialchars($e['full_name'] . ' ' . $e['email'])) ?>">
            <div class="card-options">
                <button class="btn-icon edit-employee" 
                    data-id="<?= (int)$e['id'] ?>" 
                    data-name="<?= htmlspecialchars($e['full_name']) ?>" 
                    data-email="<?= htmlspecialchars($e['email']) ?>" 
                    data-department="<?= htmlspecialchars($e['department_id'] ?? '') ?>" 
                    data-position="<?= htmlspecialchars($e['position'] ?? '') ?>"
                    data-empid="<?= htmlspecialchars($e['employee_id'] ?? '') ?>"
                    title="Edit"><i class="fas fa-edit"></i></button>
                <button class="btn-icon delete-employee" data-id="<?= (int)$e['id'] ?>" title="Delete"><i class="fas fa-trash-alt"></i></button>
            </div>
            <div class="card-body">
                <div class="avatar-container">
                    <?php if ($avatarUrl): ?>
                        <img src="<?= htmlspecialchars($avatarUrl) ?>" alt="<?= htmlspecialchars($e['full_name']) ?>" class="employee-avatar">
                    <?php else: ?>
                        <div class="employee-avatar initials"><?= $initials ?></div>
                    <?php endif; ?>
                    <div class="status-indicator active"></div>
                </div>
                <div class="employee-info">
                    <h3 class="employee-name"><?= htmlspecialchars($e['full_name']) ?></h3>
                    <p class="employee-position"><?= htmlspecialchars($e['position'] ?? 'Member') ?><?= !empty($e['employee_id']) ? ' | ' . htmlspecialchars($e['employee_id']) : '' ?></p>
                    <div class="employee-tag">
                        <i class="fas fa-building"></i> <?= htmlspecialchars($e['department_name'] ?? 'General') ?>
                    </div>
                    <div class="employee-contact">
                        <a href="mailto:<?= htmlspecialchars($e['email']) ?>" class="contact-link">
                            <i class="fas fa-envelope"></i> <?= htmlspecialchars($e['email']) ?>
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <span class="joined-date">Joined <?= date('M Y', strtotime($e['created_at'])) ?></span>
            </div>
        </div>
        <?php endforeach; ?>
        
        <?php if (empty($employees)): ?>
        <div class="empty-state">
            <i class="fas fa-users-slash"></i>
            <p>No employees found. Start by adding your first team member.</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="modal glass" id="modalEmployee">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalEmployeeTitle">Add Employee</h3>
            <button type="button" class="modal-close" aria-label="Close">&times;</button>
        </div>
        <form id="formEmployee" method="post" action="<?= BASE_URL ?>/admin/employee_save.php">
            <input type="hidden" name="id" id="employeeId" value="">
            <div class="modal-body">
                <div class="form-group">
                    <label for="emp_full_name">Full Name</label>
                    <input type="text" id="emp_full_name" name="full_name" required>
                </div>
                <div class="form-group">
                    <label for="emp_employee_id">Employee ID</label>
                    <input type="text" id="emp_employee_id" name="employee_id" placeholder="e.g. EMP001" pattern="EMP\d{3,}" title="Must follow format EMP001">
                </div>
                <div class="form-group">
                    <label for="emp_email">Email</label>
                    <input type="email" id="emp_email" name="email" required>
                </div>
                <div class="form-group" id="empPasswordGroup">
                    <label for="emp_password">Password</label>
                    <input type="password" id="emp_password" name="password" minlength="6" placeholder="Leave blank to keep current">
                </div>
                <div class="form-group">
                    <label for="emp_department_id">Department</label>
                    <select id="emp_department_id" name="department_id">
                        <option value="">— Select —</option>
                        <?php foreach ($departments as $d): ?>
                            <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="emp_position">Position</label>
                    <input type="text" id="emp_position" name="position" placeholder="e.g. Developer">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline modal-cancel">Cancel</button>
                <button type="submit" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
