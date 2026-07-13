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
        $fundId = (int) ($input['fund_id'] ?? 0);
        $name   = trim($input['donor_name'] ?? '');
        $phone  = trim($input['donor_phone'] ?? '');
        $amount = (float) ($input['amount'] ?? 0);
        $date   = trim($input['donation_date'] ?? '');
        $note   = trim($input['note'] ?? '');

        if (!$fundId || !$name || $amount <= 0 || !$date) jsonResponse(false, 'Fund, donor name, amount and date are required.');

        $pdo->prepare("INSERT INTO donations (fund_id, donor_name, donor_phone, amount, note, donation_date, created_by) VALUES (?,?,?,?,?,?,?)")
            ->execute([$fundId, $name, $phone ?: null, $amount, $note ?: null, $date, currentUser()['id']]);
        jsonResponse(true, 'Donation recorded.');

    case 'edit':
        requireAdmin();
        $id     = (int) ($input['id'] ?? 0);
        $fundId = (int) ($input['fund_id'] ?? 0);
        $name   = trim($input['donor_name'] ?? '');
        $phone  = trim($input['donor_phone'] ?? '');
        $amount = (float) ($input['amount'] ?? 0);
        $date   = trim($input['donation_date'] ?? '');
        $note   = trim($input['note'] ?? '');

        if (!$id || !$fundId || !$name || $amount <= 0 || !$date) jsonResponse(false, 'Missing required fields.');

        $pdo->prepare("UPDATE donations SET fund_id=?, donor_name=?, donor_phone=?, amount=?, note=?, donation_date=? WHERE id=?")
            ->execute([$fundId, $name, $phone ?: null, $amount, $note ?: null, $date, $id]);
        jsonResponse(true, 'Donation updated.');

    case 'delete':
        requireAdmin();
        $id = (int) ($input['id'] ?? 0);
        if (!$id) jsonResponse(false, 'Invalid ID.');
        $pdo->prepare("DELETE FROM donations WHERE id=?")->execute([$id]);
        jsonResponse(true, 'Donation deleted.');

    default:
        jsonResponse(false, 'Unknown action.');
}
