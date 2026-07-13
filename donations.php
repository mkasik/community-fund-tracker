<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
requireLogin();
$pageTitle = 'Donations';
$pdo = db();

$funds = $pdo->query("SELECT id, name FROM funds ORDER BY name")->fetchAll();
$selectedFund = isset($_GET['fund_id']) ? (int) $_GET['fund_id'] : 0;

if ($selectedFund > 0) {
    $stmt = $pdo->prepare("SELECT d.*, f.name AS fund_name FROM donations d JOIN funds f ON d.fund_id = f.id WHERE d.fund_id = ? ORDER BY d.donation_date DESC, d.id DESC");
    $stmt->execute([$selectedFund]);
    $donations = $stmt->fetchAll();
} else {
    $donations = $pdo->query("SELECT d.*, f.name AS fund_name FROM donations d JOIN funds f ON d.fund_id = f.id ORDER BY d.donation_date DESC, d.id DESC")->fetchAll();
}
$totalDonated = array_sum(array_column($donations, 'amount'));

include __DIR__ . '/includes/layout_header.php';
?>

<div class="page-actions">
    <div>
        <h2>Donations</h2>
        <div class="sub">Total: <strong class="text-success"><?= formatMoney($totalDonated) ?></strong></div>
    </div>
    <?php if (isAdmin()): ?>
    <button class="btn btn-primary btn-sm" onclick="openDonationModal()">
        <i class="fas fa-plus me-1"></i> Add Donation
    </button>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-header flex-wrap gap-2">
        <h5>All Donations</h5>
        <form method="get" class="d-flex gap-2 flex-wrap align-items-center ms-auto">
            <select name="fund_id" class="form-select form-select-sm" style="width:auto;min-width:190px" onchange="this.form.submit()">
                <option value="0">All Funds</option>
                <?php foreach ($funds as $f): ?>
                <option value="<?= $f['id'] ?>" <?= (int) $f['id'] === $selectedFund ? 'selected' : '' ?>><?= sanitize($f['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($selectedFund > 0): ?>
            <a href="donations.php" class="btn btn-sm btn-outline-secondary">Clear</a>
            <?php endif; ?>
        </form>
    </div>
    <?php if ($donations): ?>
    <div class="table-responsive">
        <table class="table">
            <thead><tr>
                <th>#</th><th>Fund</th><th>Donor</th><th>Phone</th><th>Amount</th><th>Date</th><th>Note</th>
                <?php if (isAdmin()): ?><th>Actions</th><?php endif; ?>
            </tr></thead>
            <tbody>
            <?php foreach ($donations as $idx => $d): ?>
            <tr>
                <td class="text-muted fs-13"><?= $idx + 1 ?></td>
                <td class="fs-13"><?= sanitize($d['fund_name']) ?></td>
                <td class="fw-600"><?= sanitize($d['donor_name']) ?></td>
                <td class="text-muted fs-13"><?= sanitize($d['donor_phone'] ?? '') ?></td>
                <td class="amount-pos"><?= formatMoney($d['amount']) ?></td>
                <td class="text-muted fs-13"><?= formatDate($d['donation_date']) ?></td>
                <td class="text-muted fs-13"><?= sanitize($d['note'] ?? '') ?></td>
                <?php if (isAdmin()): ?>
                <td>
                    <div class="d-flex gap-1">
                        <button class="btn-act btn-edit" onclick='openDonationModal(<?= $d["id"] ?>)' title="Edit"><i class="fas fa-edit"></i></button>
                        <button class="btn-act btn-delete" onclick="deleteDonation(<?= $d['id'] ?>)" title="Delete"><i class="fas fa-trash"></i></button>
                    </div>
                </td>
                <?php endif; ?>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="empty-state"><div class="es-icon"><i class="fas fa-hand-holding-usd"></i></div><p>No donations recorded yet</p></div>
    <?php endif; ?>
</div>

<!-- ══ Donation Modal ══ -->
<div class="modal fade" id="donationModal" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
        <div class="modal-header">
            <h5 class="modal-title" id="donationModalTitle">Add Donation</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form id="donationForm" onsubmit="submitDonationForm(event)">
            <div class="modal-body">
                <input type="hidden" name="id" id="donId">
                <div class="mb-3">
                    <label class="form-label">Fund <span class="text-danger">*</span></label>
                    <select name="fund_id" id="donFund" class="form-select" required>
                        <?php foreach ($funds as $f): ?>
                        <option value="<?= $f['id'] ?>"><?= sanitize($f['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Donor Name <span class="text-danger">*</span></label>
                    <input type="text" name="donor_name" id="donName" class="form-control" placeholder="Donor's name" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Phone (optional)</label>
                    <input type="text" name="donor_phone" id="donPhone" class="form-control" placeholder="01XXXXXXXXX">
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Amount <span class="text-danger">*</span></label>
                        <input type="number" name="amount" id="donAmount" class="form-control" placeholder="0.00" min="0.01" step="0.01" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Date <span class="text-danger">*</span></label>
                        <input type="date" name="donation_date" id="donDate" class="form-control" required>
                    </div>
                </div>
                <div class="mb-3 mt-3">
                    <label class="form-label">Note</label>
                    <textarea name="note" id="donNote" class="form-control" rows="2" placeholder="Optional notes"></textarea>
                </div>
                <div id="donAlert"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm" id="donSubmitBtn">Save Donation</button>
            </div>
        </form>
    </div></div>
</div>

<?php
$donationsJson = json_encode($donations);
$extraJs = <<<JS
<script>
const DONATIONS_DATA = $donationsJson;

function openDonationModal(id = null) {
    const modal = new bootstrap.Modal('#donationModal');
    const form  = document.getElementById('donationForm');
    form.reset();
    document.getElementById('donAlert').innerHTML = '';
    document.getElementById('donId').value = '';
    document.getElementById('donDate').value = new Date().toISOString().slice(0,10);

    if (id) {
        const d = DONATIONS_DATA.find(x => x.id == id);
        if (!d) return;
        document.getElementById('donationModalTitle').textContent = 'Edit Donation';
        document.getElementById('donSubmitBtn').textContent      = 'Update Donation';
        document.getElementById('donId').value     = d.id;
        document.getElementById('donFund').value   = d.fund_id;
        document.getElementById('donName').value   = d.donor_name;
        document.getElementById('donPhone').value  = d.donor_phone || '';
        document.getElementById('donAmount').value = d.amount;
        document.getElementById('donDate').value   = d.donation_date;
        document.getElementById('donNote').value   = d.note || '';
    } else {
        document.getElementById('donationModalTitle').textContent = 'Add Donation';
        document.getElementById('donSubmitBtn').textContent      = 'Save Donation';
    }
    modal.show();
}

async function submitDonationForm(e) {
    e.preventDefault();
    const data = formData(e.target);
    const url  = data.id ? '/ajax/donations.php?action=edit' : '/ajax/donations.php?action=add';
    const btn  = e.target.querySelector('[type=submit]');
    btn.disabled = true;
    const res = await apiPost(url, data);
    btn.disabled = false;
    if (res.success) {
        bootstrap.Modal.getInstance('#donationModal').hide();
        showToast(res.message, 'success');
        setTimeout(reloadPage, 500);
    } else {
        document.getElementById('donAlert').innerHTML = '<div class="alert alert-danger py-2 mt-2">' + res.message + '</div>';
    }
}

async function deleteDonation(id) {
    if (!confirmAction('Delete this donation record?')) return;
    const res = await apiPost('/ajax/donations.php?action=delete', { id });
    if (res.success) { showToast(res.message, 'success'); setTimeout(reloadPage, 500); }
    else showToast(res.message, 'danger');
}
</script>
JS;
include __DIR__ . '/includes/layout_footer.php';
