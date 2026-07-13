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
        $fundId   = (int) ($input['fund_id'] ?? 0);
        $category = trim($input['category'] ?? '');
        $amount   = (float) ($input['amount'] ?? 0);
        $date     = trim($input['expense_date'] ?? '');
        $note     = trim($input['note'] ?? '');

        if (!$fundId || !$category || $amount <= 0 || !$date) jsonResponse(false, 'Fund, category, amount and date are required.');

        $pdo->prepare("INSERT INTO expenses (fund_id, category, amount, note, expense_date, created_by) VALUES (?,?,?,?,?,?)")
            ->execute([$fundId, $category, $amount, $note ?: null, $date, currentUser()['id']]);
        jsonResponse(true, 'Expense recorded.');

    case 'edit':
        requireAdmin();
        $id       = (int) ($input['id'] ?? 0);
        $fundId   = (int) ($input['fund_id'] ?? 0);
        $category = trim($input['category'] ?? '');
        $amount   = (float) ($input['amount'] ?? 0);
        $date     = trim($input['expense_date'] ?? '');
        $note     = trim($input['note'] ?? '');

        if (!$id || !$fundId || !$category || $amount <= 0 || !$date) jsonResponse(false, 'Missing required fields.');

        $pdo->prepare("UPDATE expenses SET fund_id=?, category=?, amount=?, note=?, expense_date=? WHERE id=?")
            ->execute([$fundId, $category, $amount, $note ?: null, $date, $id]);
        jsonResponse(true, 'Expense updated.');

    case 'delete':
        requireAdmin();
        $id = (int) ($input['id'] ?? 0);
        if (!$id) jsonResponse(false, 'Invalid ID.');
        $pdo->prepare("DELETE FROM expenses WHERE id=?")->execute([$id]);
        jsonResponse(true, 'Expense deleted.');

    default:
        jsonResponse(false, 'Unknown action.');
}
