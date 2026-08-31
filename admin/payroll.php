<?php
$pageTitle = 'Payroll Management';
$extraScript = 'tables.js';
require_once __DIR__ . '/includes/header.php';

$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('n');
$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

$stmt = $pdo->prepare("
    SELECT p.id, p.user_id, p.month, p.year, p.base_salary, p.bonus, p.deductions, p.net_salary, p.payment_status, p.payment_date, u.full_name, u.avatar
    FROM payroll p
    JOIN users u ON u.id = p.user_id
    WHERE p.month = ? AND p.year = ?
    ORDER BY u.full_name
");
$stmt->execute([$month, $year]);
$payrolls = $stmt->fetchAll();

$employees = $pdo->query("SELECT id, full_name FROM users WHERE role = 'employee' ORDER BY full_name")->fetchAll();

$months = [];
for ($m = 1; $m <= 12; $m++) $months[$m] = date('F', mktime(0,0,0,$m,1));
$years = range(date('Y'), date('Y') - 5);
?>
<div class="card glass table-card">
    <div class="card-header">
        <h3>Payroll</h3>
        <style>
            .emp-avatar-td { width: 50px; text-align: center; }
            .emp-avatar-small { width: 32px; height: 32px; border-radius: 50%; object-fit: cover; border: 2px solid rgba(255,255,255,0.1); }
            .emp-avatar-initials { width: 32px; height: 32px; border-radius: 50%; background: #334155; display: flex; align-items: center; justify-content: center; font-size: 11px; color: white; border: 2px solid rgba(255,255,255,0.1); }
            
            @media print {
                .sidebar, .topbar, .card-actions, .particles-bg, .btn-icon, .sidebar-toggle { display: none !important; }
                .main-content { margin: 0 !important; padding: 0 !important; width: 100% !important; left: 0 !important; position: absolute !important; top: 0 !important; }
                .app-wrapper { display: block !important; }
                .card.glass { background: white !important; border: 1px solid #ddd !important; box-shadow: none !important; color: black !important; padding: 0 !important; }
                .data-table { width: 100% !important; color: black !important; border-collapse: collapse !important; }
                .data-table th, .data-table td { color: black !important; border: 1px solid #ccc !important; padding: 8px !important; text-align: left; }
                .data-table th { background-color: #f8f9fa !important; -webkit-print-color-adjust: exact; }
                .emp-avatar-small, .emp-avatar-initials { border: 1px solid #ccc !important; color: black !important; background: #eee !important; -webkit-print-color-adjust: exact; }
                h3 { color: black !important; margin-bottom: 25px; font-size: 22px !important; text-align: center; }
                body { background: white !important; color: black !important; }
                .status-paid { color: #10b981 !important; font-weight: bold !important; }
                tr.empty-row td { color: #666 !important; }
                .edit-payroll { display: none !important; }
            }
        </style>
        <div class="card-actions">
            <select id="payMonth" class="filter-select">
                <?php foreach ($months as $m => $name): ?>
                    <option value="<?= $m ?>" <?= $month === $m ? 'selected' : '' ?>><?= $name ?></option>
                <?php endforeach; ?>
            </select>
            <select id="payYear" class="filter-select">
                <?php foreach ($years as $y): ?>
                    <option value="<?= $y ?>" <?= $year === $y ? 'selected' : '' ?>><?= $y ?></option>
                <?php endforeach; ?>
            </select>
            <button onclick="window.print()" class="btn btn-outline" style="padding: 8px 16px;"><i class="fas fa-print"></i> Print</button>
            <button type="button" class="btn btn-primary" id="addPayrollBtn" data-modal="modalPayroll">+ Add Payroll</button>
            <a href="<?= BASE_URL ?>/admin/payroll_export.php?month=<?= $month ?>&year=<?= $year ?>" class="btn btn-outline">Export CSV</a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table" id="payrollTable">
            <thead>
                <tr>
                    <th class="emp-avatar-td">Pic</th>
                    <th>Employee</th>
                    <th>Month</th>
                    <th>Base Salary</th>
                    <th>Bonus</th>
                    <th>Deductions</th>
                    <th>Net Salary</th>
                    <th>Status</th>
                    <th>Payment Date</th>
                    <th class="edit-payroll">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($payrolls as $p): 
                    $avatarUrl = getAvatarUrl($p['avatar']);
                ?>
                <tr data-id="<?= (int)$p['id'] ?>">
                    <td class="emp-avatar-td">
                        <?php if ($avatarUrl): ?>
                            <img src="<?= htmlspecialchars($avatarUrl) ?>" alt="Avatar" class="emp-avatar-small">
                        <?php else: ?>
                            <div class="emp-avatar-initials"><?= strtoupper(substr($p['full_name'], 0, 2)) ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?= htmlspecialchars($p['full_name']) ?>
                    </td>
                    <td><?= $months[$p['month']] ?? $p['month'] ?> <?= $p['year'] ?></td>
                    <td><?= number_format($p['base_salary'], 2) ?></td>
                    <td><?= number_format($p['bonus'], 2) ?></td>
                    <td><?= number_format($p['deductions'], 2) ?></td>
                    <td><?= number_format($p['net_salary'], 2) ?></td>

                    <td>
                        <?php if ($p['payment_status'] === 'paid'): ?>
                            <span class="badge status-paid">Paid</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?= $p['payment_date'] ? date('M d, Y', strtotime($p['payment_date'])) : '—' ?>
                    </td>
                    <td class="edit-payroll">
                        <button class="btn-icon" 
                            data-id="<?= (int)$p['id'] ?>" 
                            data-user="<?= (int)$p['user_id'] ?>" 
                            data-month="<?= $p['month'] ?>" 
                            data-year="<?= $p['year'] ?>" 
                            data-base="<?= $p['base_salary'] ?>" 
                            data-bonus="<?= $p['bonus'] ?>" 
                            data-deductions="<?= $p['deductions'] ?>"
                            data-status="<?= $p['payment_status'] ?>"
                            title="Edit">
                            <i class="fas fa-edit"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($payrolls)): ?>
                <tr><td colspan="10" class="empty-row">No payroll records for this month.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal glass" id="modalPayroll">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Add / Edit Payroll</h3>
            <button type="button" class="modal-close" aria-label="Close">&times;</button>
        </div>
        <form id="formPayroll" method="post" action="<?= BASE_URL ?>/admin/payroll_save.php">
            <input type="hidden" name="id" id="payrollId" value="">
            <div class="modal-body">
                <div class="form-group">
                    <label for="pay_user_id">Employee</label>
                    <select id="pay_user_id" name="user_id" required>
                        <option value="">— Select Employee —</option>
                        <?php foreach ($employees as $e): ?>
                            <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="pay_month">Month</label>
                        <select id="pay_month" name="month" required>
                            <?php foreach ($months as $m => $name): ?>
                                <option value="<?= $m ?>"><?= $name ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="pay_year">Year</label>
                        <select id="pay_year" name="year" required>
                            <?php foreach ($years as $y): ?>
                                <option value="<?= $y ?>"><?= $y ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="pay_base_salary">Base Salary</label>
                    <input type="number" id="pay_base_salary" name="base_salary" step="0.01" min="0" value="0" required>
                </div>
                <div class="form-group">
                    <label for="pay_bonus">Bonus</label>
                    <input type="number" id="pay_bonus" name="bonus" step="0.01" min="0" value="0">
                </div>
                <div class="form-group">
                    <label for="pay_deductions">Deductions</label>
                    <input type="number" id="pay_deductions" name="deductions" step="0.01" min="0" value="0">
                </div>
                <div class="form-group">
                    <label>Net Salary (auto)</label>
                    <input type="text" id="pay_net_display" readonly class="readonly" value="0.00">
                </div>
                <div class="form-group" style="flex-direction: row; align-items: center; gap: 10px; margin-top: 10px;">
                    <input type="checkbox" id="pay_status_paid" name="is_paid" value="1" style="width: 20px; height: 20px; cursor: pointer;">
                    <label for="pay_status_paid" style="margin-bottom: 0; cursor: pointer; font-weight: 600;">Mark as Paid</label>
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
