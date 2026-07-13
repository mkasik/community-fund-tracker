<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
requireLogin();
$pageTitle = 'Reports';
$pdo = db();

// ── Monthly donations vs expenses (last 12 months) ──
$monthly = $pdo->query("
    SELECT DATE_FORMAT(donation_date, '%Y-%m') AS ym, SUM(amount) AS total
    FROM donations
    WHERE donation_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    GROUP BY ym
")->fetchAll(PDO::FETCH_KEY_PAIR);

$monthlyExp = $pdo->query("
    SELECT DATE_FORMAT(expense_date, '%Y-%m') AS ym, SUM(amount) AS total
    FROM expenses
    WHERE expense_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    GROUP BY ym
")->fetchAll(PDO::FETCH_KEY_PAIR);

$months = [];
for ($i = 11; $i >= 0; $i--) {
    $ym = date('Y-m', strtotime("-$i months"));
    $months[$ym] = ['label' => date('M Y', strtotime("-$i months")), 'donated' => (float) ($monthly[$ym] ?? 0), 'spent' => (float) ($monthlyExp[$ym] ?? 0)];
}

// ── Fund-wise summary ──
$fundSummary = $pdo->query("
    SELECT f.id, f.name,
           COALESCE((SELECT SUM(amount) FROM donations WHERE fund_id = f.id), 0) AS donated,
           COALESCE((SELECT SUM(amount) FROM expenses WHERE fund_id = f.id), 0) AS spent
    FROM funds f
    ORDER BY f.name
")->fetchAll();

include __DIR__ . '/includes/layout_header.php';
?>

<div class="page-actions">
    <div><h2>Reports</h2><div class="sub">Monthly trends and fund-wise summary</div></div>
</div>

<div class="card mb-4">
    <div class="card-header"><h5>Donations vs Expenses — Last 12 Months</h5></div>
    <div class="card-body">
        <canvas id="monthlyChart" height="90"></canvas>
    </div>
</div>

<div class="card">
    <div class="card-header"><h5>Fund-wise Summary</h5></div>
    <?php if ($fundSummary): ?>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>#</th><th>Fund</th><th>Donated</th><th>Spent</th><th>Balance</th></tr></thead>
            <tbody>
            <?php foreach ($fundSummary as $idx => $f): ?>
            <tr>
                <td class="text-muted"><?= $idx + 1 ?></td>
                <td class="fw-600"><?= sanitize($f['name']) ?></td>
                <td class="amount-pos"><?= formatMoney($f['donated']) ?></td>
                <td class="amount-neg"><?= formatMoney($f['spent']) ?></td>
                <td class="fw-700"><?= formatMoney($f['donated'] - $f['spent']) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="empty-state"><div class="es-icon"><i class="fas fa-layer-group"></i></div><p>No funds yet</p></div>
    <?php endif; ?>
</div>

<?php
$labels    = json_encode(array_column($months, 'label'));
$donatedArr = json_encode(array_column($months, 'donated'));
$spentArr   = json_encode(array_column($months, 'spent'));

$extraJs = <<<JS
<script>
(function(){
    const ctx = document.getElementById('monthlyChart');
    if (!ctx) return;
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: $labels,
            datasets: [
                { label: 'Donated', data: $donatedArr, backgroundColor: '#10b981', borderRadius: 4 },
                { label: 'Spent',   data: $spentArr,   backgroundColor: '#ef4444', borderRadius: 4 }
            ]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'top' } },
            scales: { y: { beginAtZero: true } }
        }
    });
})();
</script>
JS;
include __DIR__ . '/includes/layout_footer.php';
