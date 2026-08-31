<?php
$pageTitle = 'My Payroll';
require_once __DIR__ . '/includes/header.php';

$uid = $currentUser['id'];

// Fetch employee full details including department
$userStmt = $pdo->prepare("
    SELECT u.*, d.name as dept_name 
    FROM users u 
    LEFT JOIN departments d ON u.department_id = d.id 
    WHERE u.id = ?
");
$userStmt->execute([$uid]);
$fullUserInfo = $userStmt->fetch();

$stmt = $pdo->prepare("
    SELECT month, year, base_salary, bonus, deductions, net_salary, payment_status, payment_date
    FROM payroll
    WHERE user_id = ?
    ORDER BY year DESC, month DESC
    LIMIT 12
");
$stmt->execute([$uid]);
$payrolls = $stmt->fetchAll();

$months = [];
for ($m = 1; $m <= 12; $m++) $months[$m] = date('F', mktime(0,0,0,$m,1));
?>
<div class="card glass table-card">
    <div class="card-header">
        <h3>Payroll History</h3>
        <style>
            @media print {
                .sidebar, .topbar, .card-actions, .particles-bg, .btn-primary, .btn-outline, .sidebar-toggle, .no-print { display: none !important; }
                .main-content { margin: 0 !important; padding: 0 !important; width: 100% !important; left: 0 !important; position: absolute !important; top: 0 !important; }
                .app-wrapper { display: block !important; }
                .card.glass { background: white !important; border: none !important; box-shadow: none !important; color: black !important; padding: 0 !important; }
                .data-table { width: 100% !important; border-collapse: collapse !important; margin-top: 20px !important; }
                .data-table th, .data-table td { border: 1px solid #ddd !important; padding: 10px !important; color: black !important; font-size: 12px; }
                .data-table th { background: #f8f9fa !important; border-bottom: 2px solid #333 !important; }
                .print-only { display: block !important; }
                body { background: white !important; color: black !important; }
                .payslip-header { border-bottom: 2px solid #333; padding-bottom: 15px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: flex-end; }
                .summary-box { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px; border: 1px solid #ddd; padding: 15px; border-radius: 8px; }
                .signature-section { margin-top: 50px; display: grid; grid-template-columns: 1fr 1fr; gap: 100px; text-align: center; }
                .sig-line { border-top: 1px solid #333; margin-top: 40px; padding-top: 5px; font-size: 12px; font-weight: 600; }
                .confidential-watermark { position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%) rotate(-45deg); font-size: 80px; color: rgba(0,0,0,0.03); z-index: -1; white-space: nowrap; pointer-events: none; }
            }
            .print-only { display: none; }
        </style>
        <div class="no-print">
            <button onclick="window.print()" class="btn btn-primary" style="padding: 8px 20px;"><i class="fas fa-file-invoice"></i> Generate Official Statement</button>
        </div>
    </div>

    <!-- Professional Print View -->
    <div class="print-only">
        <div class="confidential-watermark">CONFIDENTIAL</div>
        
        <div class="payslip-header">
            <div>
                <h1 style="font-size: 28px; font-weight: 800; letter-spacing: -1px; margin: 0; color: #333;">TaskFlow Solutions</h1>
                <p style="margin: 5px 0 0; font-size: 13px; color: #666;">Corporate Headquarters | Financial Department</p>
            </div>
            <div style="text-align: right;">
                <h2 style="font-size: 18px; margin: 0; text-transform: uppercase; color: #333;">Payroll Statement</h2>
                <p style="margin: 3px 0 0; font-size: 12px; font-weight: 600;">DATE: <?= date('d M Y') ?></p>
            </div>
        </div>

        <div class="summary-box">
            <div style="font-size: 13px; line-height: 1.6;">
                <p><strong>Employee Name:</strong> <?= htmlspecialchars($fullUserInfo['full_name']) ?></p>
                <p><strong>Employee ID:</strong> #EMP-<?= str_pad($uid, 4, '0', STR_PAD_LEFT) ?></p>
                <p><strong>Designation:</strong> <?= htmlspecialchars($fullUserInfo['position'] ?: 'Team Member') ?></p>
            </div>
            <div style="font-size: 13px; line-height: 1.6; text-align: right;">
                <p><strong>Department:</strong> <?= htmlspecialchars($fullUserInfo['dept_name'] ?: 'Management') ?></p>
                <p><strong>Portal Status:</strong> Active</p>
                <p><strong>Record Range:</strong> Last 12 Months</p>
            </div>
        </div>
        
        <p style="font-size: 11px; color: #666; font-style: italic; margin-bottom: 10px;">This following document serves as a verified record of professional earnings and remunerations.</p>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Pay Period</th>
                    <th>Base Salary</th>
                    <th>Bonus/Allowance</th>
                    <th>Deductions</th>
                    <th>Net Remuneration</th>
                    <th class="no-print">Status</th>
                    <th>Payment Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($payrolls as $p): ?>
                <tr>
                    <td style="font-weight: 600;"><?= $months[$p['month']] ?? $p['month'] ?> <?= $p['year'] ?></td>
                    <td><?= number_format($p['base_salary'], 2) ?></td>
                    <td style="color: #10b981;">+<?= number_format($p['bonus'], 2) ?></td>
                    <td style="color: #ef4444;">-<?= number_format($p['deductions'], 2) ?></td>
                    <td style="font-weight: 800; background: rgba(0,0,0,0.02);"><?= number_format($p['net_salary'], 2) ?></td>
                    <td class="no-print"><span class="badge status-<?= $p['payment_status'] ?>"><?= ucfirst($p['payment_status']) ?></span></td>
                    <td><?= $p['payment_date'] ? date('M d, Y', strtotime($p['payment_date'])) : '—' ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($payrolls)): ?>
                <tr><td colspan="7" class="empty-row">No verified records found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Print Only: Footer & Signatures -->
    <div class="print-only">
        <div class="signature-section">
            <div>
                <div class="sig-line">Authorized Signatory</div>
                <p style="font-size: 10px; color: #888; margin-top: 5px;">Head of Accounts</p>
            </div>
            <div>
                <div class="sig-line">Employee Signature</div>
                <p style="font-size: 10px; color: #888; margin-top: 5px;">Verified by Recipient</p>
            </div>
        </div>
        
        <div style="margin-top: 60px; text-align: center; border-top: 1px dotted #ccc; padding-top: 15px;">
            <p style="font-size: 10px; color: #999;">This statement is generated electronically by the TaskFlow Management System. 
            All values are subject to verification by the auditing department. 
            Company Confidential - External use strictly controlled.</p>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
