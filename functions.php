<?php
function formatMoney(float $amount, string $symbol = '৳'): string {
    return $symbol . ' ' . number_format($amount, 2);
}

function formatDate(?string $date): string {
    if (!$date) return '-';
    return date('d M Y', strtotime($date));
}

function formatDateTime(?string $dt): string {
    if (!$dt) return '-';
    return date('d M Y, h:i A', strtotime($dt));
}

function sanitize(string $value): string {
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

function jsonResponse(bool $success, string $message = '', $data = null): void {
    header('Content-Type: application/json');
    echo json_encode(['success' => $success, 'message' => $message, 'data' => $data]);
    exit;
}

function fundBadgeClass(string $status): string {
    return match ($status) {
        'active' => 'bg-success-subtle text-success',
        'closed' => 'bg-secondary-subtle text-secondary',
        default  => 'bg-secondary-subtle text-secondary',
    };
}

/** Sum of donations minus expenses for a single fund, or all funds if $fundId is null. */
function fundBalance(PDO $pdo, ?int $fundId = null): float {
    $where = $fundId ? "WHERE fund_id = ?" : "";
    $params = $fundId ? [$fundId] : [];

    $donated = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM donations $where");
    $donated->execute($params);

    $spent = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM expenses $where");
    $spent->execute($params);

    return (float) $donated->fetchColumn() - (float) $spent->fetchColumn();
}
