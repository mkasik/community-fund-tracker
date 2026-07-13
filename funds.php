<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
requireLogin();
$pageTitle = 'Funds';
$pdo = db();

$funds = $pdo->query("SELECT * FROM funds ORDER BY status = 'active' DESC, created_at DESC")->fetchAll();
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

include __DIR__ . '/includes/layout_header.php';
?>

<div class="page-actions">
    <div><h2>Funds</h2><div class="sub">Track each fund's donations, expenses, and balance</div></div>
    <?php if (isAdmin()): ?>
    <button class="btn btn-primary btn-sm" onclick="openFundModal()">
        <i class="fas fa-plus me-1"></i> Add Fund
    </button>
    <?php endif; ?>
</div>

<div class="row g-3">
<?php foreach ($funds as $f):
    $pct = ($f['target_amount'] ?? 0) > 0 ? min(100, $f['donated'] / $f['target_amount'] * 100) : null;
?>
<div class="col-md-4 col-sm-6">
    <div class="card h-100">
        <div class="card-body">
            <div class="d-flex align-items-start justify-content-between mb-2">
                <div>
                    <div class="fw-700"><?= sanitize($f['name']) ?></div>
                    <span class="badge <?= fundBadgeClass($f['status']) ?>"><?= ucfirst($f['status']) ?></span>
                </div>
                <?php if (isAdmin()): ?>
                <div class="d-flex gap-1">
                    <button class="btn-act btn-edit" onclick="openFundModal(<?= $f['id'] ?>)" title="Edit"><i class="fas fa-edit"></i></button>
                    <button class="btn-act btn-delete" onclick="deleteFund(<?= $f['id'] ?>)" title="Delete"><i class="fas fa-trash"></i></button>
                </div>
                <?php endif; ?>
            </div>
            <?php if ($f['description']): ?>
            <p class="text-muted mb-3" style="font-size:12px"><?= sanitize($f['description']) ?></p>
            <?php endif; ?>
            <div class="d-flex justify-content-between fs-13 mb-1">
                <span class="text-muted">Donated</span><span class="fw-600 amount-pos"><?= formatMoney($f['donated']) ?></span>
            </div>
            <div class="d-flex justify-content-between fs-13 mb-1">
                <span class="text-muted">Spent</span><span class="fw-600 amount-neg"><?= formatMoney($f['spent']) ?></span>
            </div>
            <div class="d-flex justify-content-between fs-13 mb-2 pt-2 border-top">
                <span class="text-muted">Balance</span><span class="fw-700"><?= formatMoney($f['balance']) ?></span>
            </div>
            <?php if ($pct !== null): ?>
            <div class="progress mb-1" style="height:6px;border-radius:4px">
                <div class="progress-bar bg-primary" style="width:<?= number_format($pct,1) ?>%"></div>
            </div>
            <div class="text-muted" style="font-size:11px"><?= number_format($pct,1) ?>% of <?= formatMoney($f['target_amount']) ?> target</div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endforeach; ?>
<?php if (!$funds): ?>
<div class="col-12"><div class="card"><div class="empty-state">
    <div class="es-icon"><i class="fas fa-layer-group"></i></div>
    <p>No funds yet. Add your first fund!</p>
</div></div></div>
<?php endif; ?>
</div>

<!-- ══ Fund Modal ══ -->
<div class="modal fade" id="fundModal" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
        <div class="modal-header">
            <h5 class="modal-title" id="fundModalTitle">Add Fund</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form id="fundForm" onsubmit="submitFundForm(event)">
            <div class="modal-body">
                <input type="hidden" name="id" id="fundId">
                <div class="mb-3">
                    <label class="form-label">Fund Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="fundName" class="form-control" placeholder="e.g. Mosque Fund, Eid Fund" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Target Amount (optional)</label>
                    <input type="number" name="target_amount" id="fundTarget" class="form-control" placeholder="0.00" min="0" step="0.01">
                </div>
                <div class="mb-3">
                    <label class="form-label">Status</label>
                    <select name="status" id="fundStatus" class="form-select">
                        <option value="active">Active</option>
                        <option value="closed">Closed</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="description" id="fundDesc" class="form-control" rows="2" placeholder="Optional notes"></textarea>
                </div>
                <div id="fundAlert"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm" id="fundSubmitBtn">Save Fund</button>
            </div>
        </form>
    </div></div>
</div>

<?php
$fundsJson = json_encode($funds);
$extraJs = <<<JS
<script>
const FUNDS_DATA = $fundsJson;

function openFundModal(id = null) {
    const modal = new bootstrap.Modal('#fundModal');
    const form  = document.getElementById('fundForm');
    form.reset();
    document.getElementById('fundAlert').innerHTML = '';
    document.getElementById('fundId').value = '';

    if (id) {
        const f = FUNDS_DATA.find(x => x.id == id);
        if (!f) return;
        document.getElementById('fundModalTitle').textContent = 'Edit Fund';
        document.getElementById('fundSubmitBtn').textContent  = 'Update Fund';
        document.getElementById('fundId').value     = f.id;
        document.getElementById('fundName').value   = f.name;
        document.getElementById('fundTarget').value = f.target_amount || '';
        document.getElementById('fundStatus').value = f.status;
        document.getElementById('fundDesc').value   = f.description || '';
    } else {
        document.getElementById('fundModalTitle').textContent = 'Add Fund';
        document.getElementById('fundSubmitBtn').textContent  = 'Save Fund';
    }
    modal.show();
}

async function submitFundForm(e) {
    e.preventDefault();
    const data = formData(e.target);
    const url  = data.id ? '/ajax/funds.php?action=edit' : '/ajax/funds.php?action=add';
    const btn  = e.target.querySelector('[type=submit]');
    btn.disabled = true;
    const res = await apiPost(url, data);
    btn.disabled = false;
    if (res.success) {
        bootstrap.Modal.getInstance('#fundModal').hide();
        showToast(res.message, 'success');
        setTimeout(reloadPage, 500);
    } else {
        document.getElementById('fundAlert').innerHTML = '<div class="alert alert-danger py-2 mt-2">' + res.message + '</div>';
    }
}

async function deleteFund(id) {
    if (!confirmAction('Delete this fund? Donations/expenses tied to it must be removed first.')) return;
    const res = await apiPost('/ajax/funds.php?action=delete', { id });
    if (res.success) { showToast(res.message, 'success'); setTimeout(reloadPage, 500); }
    else showToast(res.message, 'danger');
}
</script>
JS;
include __DIR__ . '/includes/layout_footer.php';
