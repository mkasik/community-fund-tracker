<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
requireLogin();
$pageTitle = 'Dashboard';
$pdo = db();

$totalDonated = (float) $pdo->query("SELECT COALESCE(SUM(amount),0) FROM donations")->fetchColumn();
$totalSpent   = (float) $pdo->query("SELECT COALESCE(SUM(amount),0) FROM expenses")->fetchColumn();
$netBalance   = $totalDonated - $totalSpent;
$activeFunds  = (int) $pdo->query("SELECT COUNT(*) FROM funds WHERE status = 'active'")->fetchColumn();

$funds = $pdo->query("SELECT id, name, target_amount FROM funds WHERE status = 'active' ORDER BY created_at DESC")->fetchAll();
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

$recentDonations = $pdo->query("SELECT d.*, f.name AS fund_name FROM donations d JOIN funds f ON d.fund_id = f.id ORDER BY d.created_at DESC LIMIT 5")->fetchAll();
$recentExpenses   = $pdo->query("SELECT e.*, f.name AS fund_name FROM expenses e JOIN funds f ON e.fund_id = f.id ORDER BY e.created_at DESC LIMIT 5")->fetchAll();

include __DIR__ . '/includes/layout_header.php';
?>

<!-- ── Stat Cards ── -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="stat-card sc-green h-100">
            <div class="sc-label">Total Donated</div>
            <div class="sc-value"><?= formatMoney($totalDonated) ?></div>
            <div class="sc-sub">All-time</div>
            <i class="fas fa-hand-holding-usd sc-icon"></i>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card sc-amber h-100">
            <div class="sc-label">Total Spent</div>
            <div class="sc-value"><?= formatMoney($totalSpent) ?></div>
            <div class="sc-sub">All-time</div>
            <i class="fas fa-receipt sc-icon"></i>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card sc-blue h-100">
            <div class="sc-label">Net Balance</div>
            <div class="sc-value"><?= formatMoney($netBalance) ?></div>
            <div class="sc-sub">Donated − Spent</div>
            <i class="fas fa-wallet sc-icon"></i>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card sc-purple h-100">
            <div class="sc-label">Active Funds</div>
            <div class="sc-value"><?= $activeFunds ?></div>
            <div class="sc-sub">Currently running</div>
            <i class="fas fa-layer-group sc-icon"></i>
        </div>
    </div>
</div>

<!-- ── Fund Balances ── -->
<div class="card mb-4">
    <div class="card-header">
        <h5>Fund Balances</h5>
        <a href="<?= SITE_URL ?>/funds.php" class="btn btn-sm btn-outline-primary btn-card-action">View All</a>
    </div>
    <?php if ($funds): ?>
    <div class="card-body">
        <div class="row g-3">
        <?php foreach ($funds as $f):
            $pct = ($f['target_amount'] ?? 0) > 0 ? min(100, $f['donated'] / $f['target_amount'] * 100) : null;
        ?>
        <div class="col-md-4 col-sm-6">
            <div class="p-3 h-100" style="background:#f8fafc;border-radius:10px;border:1px solid #e2e8f0">
                <div class="fw-600 fs-13 mb-2"><?= sanitize($f['name']) ?></div>
                <div class="fw-700 mb-1"><?= formatMoney($f['balance']) ?></div>
                <?php if ($pct !== null): ?>
                <div class="progress mb-1" style="height:5px;border-radius:4px">
                    <div class="progress-bar bg-primary" style="width:<?= number_format($pct,1) ?>%"></div>
                </div>
                <div class="text-muted" style="font-size:11px"><?= number_format($pct,1) ?>% of <?= formatMoney($f['target_amount']) ?></div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
        </div>
    </div>
    <?php else: ?>
    <div class="empty-state"><div class="es-icon"><i class="fas fa-layer-group"></i></div><p>No active funds yet</p></div>
    <?php endif; ?>
</div>

<div class="row g-3">
    <!-- ── Recent Donations ── -->
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header">
                <h5>Recent Donations</h5>
                <a href="<?= SITE_URL ?>/donations.php" class="btn btn-sm btn-outline-primary btn-card-action">View All</a>
            </div>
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

    <!-- ── Recent Expenses ── -->
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header">
                <h5>Recent Expenses</h5>
                <a href="<?= SITE_URL ?>/expenses.php" class="btn btn-sm btn-outline-primary btn-card-action">View All</a>
            </div>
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

<?php include __DIR__ . '/includes/layout_footer.php'; ?>
