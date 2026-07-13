<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

$pdo = db();

$totalDonated = (float) $pdo->query("SELECT COALESCE(SUM(amount),0) FROM donations")->fetchColumn();
$totalSpent   = (float) $pdo->query("SELECT COALESCE(SUM(amount),0) FROM expenses")->fetchColumn();
$netBalance   = $totalDonated - $totalSpent;

$funds = $pdo->query("SELECT id, name, target_amount, status FROM funds ORDER BY status = 'active' DESC, name")->fetchAll();
$donatedStmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM donations WHERE fund_id = ?");
$spentStmt   = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE fund_id = ?");
foreach ($funds as &$f) {
    $donatedStmt->execute([$f['id']]);
    $spentStmt->execute([$f['id']]);
    $f['donated'] = (float) $donatedStmt->fetchColumn();
    $f['spent']   = (float) $spentStmt->fetchColumn();
    $f['balance'] = $f['donated'] - $f['spent'];
}
unset($f);

$recentDonations = $pdo->query("SELECT d.donor_name, d.amount, d.donation_date, f.name AS fund_name FROM donations d JOIN funds f ON d.fund_id = f.id ORDER BY d.donation_date DESC, d.id DESC LIMIT 30")->fetchAll();
$recentExpenses   = $pdo->query("SELECT e.category, e.amount, e.expense_date, f.name AS fund_name FROM expenses e JOIN funds f ON e.fund_id = f.id ORDER BY e.expense_date DESC, e.id DESC LIMIT 30")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Public Transparency — <?= htmlspecialchars(SITE_NAME) ?></title>
<link rel="icon" type="image/svg+xml" href="<?= SITE_URL ?>/assets/images/favicon.svg">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="container py-4" style="max-width:960px">

    <div class="text-center mb-4">
        <div class="login-logo-icon mx-auto mb-2"><i class="fas fa-hand-holding-heart"></i></div>
        <h2 class="fw-700 mb-1"><?= htmlspecialchars(SITE_NAME) ?></h2>
        <p class="text-muted mb-0">Public transparency page — real-time donation and expense records</p>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-4">
            <div class="stat-card sc-green h-100">
                <div class="sc-label">Total Donated</div>
                <div class="sc-value"><?= formatMoney($totalDonated) ?></div>
                <i class="fas fa-hand-holding-usd sc-icon"></i>
            </div>
        </div>
        <div class="col-4">
            <div class="stat-card sc-amber h-100">
                <div class="sc-label">Total Spent</div>
                <div class="sc-value"><?= formatMoney($totalSpent) ?></div>
                <i class="fas fa-receipt sc-icon"></i>
            </div>
        </div>
        <div class="col-4">
            <div class="stat-card sc-blue h-100">
                <div class="sc-label">Current Balance</div>
                <div class="sc-value"><?= formatMoney($netBalance) ?></div>
                <i class="fas fa-wallet sc-icon"></i>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><h5>Funds</h5></div>
        <div class="card-body">
            <div class="row g-3">
            <?php foreach ($funds as $f):
                $pct = ($f['target_amount'] ?? 0) > 0 ? min(100, $f['donated'] / $f['target_amount'] * 100) : null;
            ?>
            <div class="col-md-4 col-sm-6">
                <div class="p-3 h-100" style="background:#f8fafc;border-radius:10px;border:1px solid #e2e8f0">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <div class="fw-600 fs-13"><?= sanitize($f['name']) ?></div>
                        <span class="badge <?= fundBadgeClass($f['status']) ?>"><?= ucfirst($f['status']) ?></span>
                    </div>
                    <div class="fw-700 mb-1"><?= formatMoney($f['balance']) ?> <span class="text-muted fw-normal" style="font-size:11px">balance</span></div>
                    <?php if ($pct !== null): ?>
                    <div class="progress mb-1" style="height:5px;border-radius:4px">
                        <div class="progress-bar bg-primary" style="width:<?= number_format($pct,1) ?>%"></div>
                    </div>
                    <div class="text-muted" style="font-size:11px"><?= number_format($pct,1) ?>% of <?= formatMoney($f['target_amount']) ?> target</div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header"><h5>Recent Donations</h5></div>
                <?php if ($recentDonations): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>Donor</th><th>Fund</th><th>Amount</th><th>Date</th></tr></thead>
                        <tbody>
                        <?php foreach ($recentDonations as $d): ?>
                        <tr>
                            <td class="fw-600 fs-13"><?= sanitize($d['donor_name']) ?></td>
                            <td class="text-muted fs-13"><?= sanitize($d['fund_name']) ?></td>
                            <td class="amount-pos"><?= formatMoney($d['amount']) ?></td>
                            <td class="text-muted fs-13"><?= formatDate($d['donation_date']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="empty-state"><div class="es-icon"><i class="fas fa-hand-holding-usd"></i></div><p>No donations yet</p></div>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header"><h5>Recent Expenses</h5></div>
                <?php if ($recentExpenses): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>Category</th><th>Fund</th><th>Amount</th><th>Date</th></tr></thead>
                        <tbody>
                        <?php foreach ($recentExpenses as $e): ?>
                        <tr>
                            <td class="fw-600 fs-13"><?= sanitize($e['category']) ?></td>
                            <td class="text-muted fs-13"><?= sanitize($e['fund_name']) ?></td>
                            <td class="amount-neg"><?= formatMoney($e['amount']) ?></td>
                            <td class="text-muted fs-13"><?= formatDate($e['expense_date']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="empty-state"><div class="es-icon"><i class="fas fa-receipt"></i></div><p>No expenses yet</p></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <p class="text-center text-muted mt-4" style="font-size:12px">&copy; <?= date('Y') ?> mkasik.com — Community Fund Tracker</p>
</div>
</body>
</html>
