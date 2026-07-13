<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
requireLogin();
$pageTitle = 'Expenses';
$pdo = db();

$funds = $pdo->query("SELECT id, name FROM funds ORDER BY name")->fetchAll();
$selectedFund = isset($_GET['fund_id']) ? (int) $_GET['fund_id'] : 0;

if ($selectedFund > 0) {
    $stmt = $pdo->prepare("SELECT e.*, f.name AS fund_name FROM expenses e JOIN funds f ON e.fund_id = f.id WHERE e.fund_id = ? ORDER BY e.expense_date DESC, e.id DESC");
    $stmt->execute([$selectedFund]);
    $expenses = $stmt->fetchAll();
} else {
    $expenses = $pdo->query("SELECT e.*, f.name AS fund_name FROM expenses e JOIN funds f ON e.fund_id = f.id ORDER BY e.expense_date DESC, e.id DESC")->fetchAll();
}
$totalSpent = array_sum(array_column($expenses, 'amount'));

include __DIR__ . '/includes/layout_header.php';
?>

<div class="page-actions">
    <div>
        <h2>Expenses</h2>
        <div class="sub">Total: <strong class="text-danger"><?= formatMoney($totalSpent) ?></strong></div>
    </div>
    <?php if (isAdmin()): ?>
    <button class="btn btn-primary btn-sm" onclick="openExpenseModal()">
        <i class="fas fa-plus me-1"></i> Add Expense
    </button>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-header flex-wrap gap-2">
        <h5>All Expenses</h5>
        <form method="get" class="d-flex gap-2 flex-wrap align-items-center ms-auto">
            <select name="fund_id" class="form-select form-select-sm" style="width:auto;min-width:190px" onchange="this.form.submit()">
                <option value="0">All Funds</option>
                <?php foreach ($funds as $f): ?>
                <option value="<?= $f['id'] ?>" <?= (int) $f['id'] === $selectedFund ? 'selected' : '' ?>><?= sanitize($f['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($selectedFund > 0): ?>
            <a href="expenses.php" class="btn btn-sm btn-outline-secondary">Clear</a>
            <?php endif; ?>
        </form>
    </div>
    <?php if ($expenses): ?>
    <div class="table-responsive">
        <table class="table">
            <thead><tr>
                <th>#</th><th>Fund</th><th>Category</th><th>Amount</th><th>Date</th><th>Note</th>
                <?php if (isAdmin()): ?><th>Actions</th><?php endif; ?>
            </tr></thead>
            <tbody>
            <?php foreach ($expenses as $idx => $e): ?>
            <tr>
                <td class="text-muted fs-13"><?= $idx + 1 ?></td>
                <td class="fs-13"><?= sanitize($e['fund_name']) ?></td>
                <td class="fw-600"><?= sanitize($e['category']) ?></td>
                <td class="amount-neg"><?= formatMoney($e['amount']) ?></td>
                <td class="text-muted fs-13"><?= formatDate($e['expense_date']) ?></td>
                <td class="text-muted fs-13"><?= sanitize($e['note'] ?? '') ?></td>
                <?php if (isAdmin()): ?>
                <td>
                    <div class="d-flex gap-1">
                        <button class="btn-act btn-edit" onclick='openExpenseModal(<?= $e["id"] ?>)' title="Edit"><i class="fas fa-edit"></i></button>
                        <button class="btn-act btn-delete" onclick="deleteExpense(<?= $e['id'] ?>)" title="Delete"><i class="fas fa-trash"></i></button>
                    </div>
                </td>
                <?php endif; ?>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="empty-state"><div class="es-icon"><i class="fas fa-receipt"></i></div><p>No expenses recorded yet</p></div>
    <?php endif; ?>
</div>

<!-- ══ Expense Modal ══ -->
<div class="modal fade" id="expenseModal" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
        <div class="modal-header">
            <h5 class="modal-title" id="expenseModalTitle">Add Expense</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form id="expenseForm" onsubmit="submitExpenseForm(event)">
            <div class="modal-body">
                <input type="hidden" name="id" id="expId">
                <div class="mb-3">
                    <label class="form-label">Fund <span class="text-danger">*</span></label>
                    <select name="fund_id" id="expFund" class="form-select" required>
                        <?php foreach ($funds as $f): ?>
                        <option value="<?= $f['id'] ?>"><?= sanitize($f['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Category <span class="text-danger">*</span></label>
                    <input type="text" name="category" id="expCategory" class="form-control" placeholder="e.g. Electricity, Repairs, Iftar" required>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Amount <span class="text-danger">*</span></label>
                        <input type="number" name="amount" id="expAmount" class="form-control" placeholder="0.00" min="0.01" step="0.01" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Date <span class="text-danger">*</span></label>
                        <input type="date" name="expense_date" id="expDate" class="form-control" required>
                    </div>
                </div>
                <div class="mb-3 mt-3">
                    <label class="form-label">Note</label>
                    <textarea name="note" id="expNote" class="form-control" rows="2" placeholder="Optional notes"></textarea>
                </div>
                <div id="expAlert"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm" id="expSubmitBtn">Save Expense</button>
            </div>
        </form>
    </div></div>
</div>

<?php
$expensesJson = json_encode($expenses);
$extraJs = <<<JS
<script>
const EXPENSES_DATA = $expensesJson;

function openExpenseModal(id = null) {
    const modal = new bootstrap.Modal('#expenseModal');
    const form  = document.getElementById('expenseForm');
    form.reset();
    document.getElementById('expAlert').innerHTML = '';
    document.getElementById('expId').value = '';
    document.getElementById('expDate').value = new Date().toISOString().slice(0,10);

    if (id) {
        const x = EXPENSES_DATA.find(v => v.id == id);
        if (!x) return;
        document.getElementById('expenseModalTitle').textContent = 'Edit Expense';
        document.getElementById('expSubmitBtn').textContent     = 'Update Expense';
        document.getElementById('expId').value       = x.id;
        document.getElementById('expFund').value     = x.fund_id;
        document.getElementById('expCategory').value = x.category;
        document.getElementById('expAmount').value   = x.amount;
        document.getElementById('expDate').value     = x.expense_date;
        document.getElementById('expNote').value     = x.note || '';
    } else {
        document.getElementById('expenseModalTitle').textContent = 'Add Expense';
        document.getElementById('expSubmitBtn').textContent     = 'Save Expense';
    }
    modal.show();
}

async function submitExpenseForm(e) {
    e.preventDefault();
    const data = formData(e.target);
    const url  = data.id ? '/ajax/expenses.php?action=edit' : '/ajax/expenses.php?action=add';
    const btn  = e.target.querySelector('[type=submit]');
    btn.disabled = true;
    const res = await apiPost(url, data);
    btn.disabled = false;
    if (res.success) {
        bootstrap.Modal.getInstance('#expenseModal').hide();
        showToast(res.message, 'success');
        setTimeout(reloadPage, 500);
    } else {
        document.getElementById('expAlert').innerHTML = '<div class="alert alert-danger py-2 mt-2">' + res.message + '</div>';
    }
}

async function deleteExpense(id) {
    if (!confirmAction('Delete this expense record?')) return;
    const res = await apiPost('/ajax/expenses.php?action=delete', { id });
    if (res.success) { showToast(res.message, 'success'); setTimeout(reloadPage, 500); }
    else showToast(res.message, 'danger');
}
</script>
JS;
include __DIR__ . '/includes/layout_footer.php';
