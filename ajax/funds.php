<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../functions.php';
requireLogin();

$action = $_GET['action'] ?? '';
$input  = json_decode(file_get_contents('php://input'), true) ?? [];

if (!verifyCsrf()) jsonResponse(false, 'Invalid security token.');

$pdo = db();

switch ($action) {
    case 'add':
        requireAdmin();
        $name   = trim($input['name'] ?? '');
        $target = $input['target_amount'] !== '' ? (float) ($input['target_amount'] ?? 0) : null;
        $status = in_array($input['status'] ?? '', ['active', 'closed']) ? $input['status'] : 'active';
        $desc   = trim($input['description'] ?? '');
        if (!$name) jsonResponse(false, 'Fund name is required.');

        $pdo->prepare("INSERT INTO funds (name, description, target_amount, status) VALUES (?,?,?,?)")
            ->execute([$name, $desc, $target, $status]);
        jsonResponse(true, 'Fund created successfully.');

    case 'edit':
        requireAdmin();
        $id     = (int) ($input['id'] ?? 0);
        $name   = trim($input['name'] ?? '');
        $target = $input['target_amount'] !== '' ? (float) ($input['target_amount'] ?? 0) : null;
        $status = in_array($input['status'] ?? '', ['active', 'closed']) ? $input['status'] : 'active';
        $desc   = trim($input['description'] ?? '');
        if (!$id || !$name) jsonResponse(false, 'Missing required fields.');

        $pdo->prepare("UPDATE funds SET name=?, description=?, target_amount=?, status=?, updated_at=NOW() WHERE id=?")
            ->execute([$name, $desc, $target, $status, $id]);
        jsonResponse(true, 'Fund updated.');

    case 'delete':
        requireAdmin();
        $id = (int) ($input['id'] ?? 0);
        if (!$id) jsonResponse(false, 'Invalid ID.');

        $donCount = $pdo->prepare("SELECT COUNT(*) FROM donations WHERE fund_id = ?");
        $donCount->execute([$id]);
        $expCount = $pdo->prepare("SELECT COUNT(*) FROM expenses WHERE fund_id = ?");
        $expCount->execute([$id]);
        if ($donCount->fetchColumn() > 0 || $expCount->fetchColumn() > 0) {
            jsonResponse(false, 'Cannot delete: this fund has donations or expenses recorded.');
        }

        $pdo->prepare("DELETE FROM funds WHERE id=?")->execute([$id]);
        jsonResponse(true, 'Fund deleted.');

    default:
        jsonResponse(false, 'Unknown action.');
}
