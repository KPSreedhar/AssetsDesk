<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/Core/bootstrap.php';
require_permission($pdo, 'procurement.manage');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');
}
verify_csrf();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
$reason = trim((string)($_POST['cancellation_reason'] ?? ''));
$notes = trim((string)($_POST['cancellation_notes'] ?? ''));
$errors = [];

if ($id < 1) $errors[] = 'Invalid purchase order.';
if ($reason === '') $errors[] = 'A cancellation reason is required.';
if (mb_strlen($reason) > 500) $errors[] = 'Cancellation reason cannot exceed 500 characters.';
if (mb_strlen($notes) > 5000) $errors[] = 'Additional remarks cannot exceed 5,000 characters.';

if ($errors) {
    flash('danger', implode(' ', $errors));
    redirect('purchase-order-view.php?id=' . $id);
}

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT * FROM purchase_orders WHERE id = ? FOR UPDATE');
    $stmt->execute([$id]);
    $before = $stmt->fetch();
    if (!$before) throw new RuntimeException('Purchase order not found.');
    if ($before['status'] !== 'Approved') {
        throw new RuntimeException('Only an Approved purchase order can be cancelled. Refresh the page and check its current status.');
    }

    // Full cancellation is only permitted before any goods have been received.
    $received = $pdo->prepare('SELECT COALESCE(SUM(received_quantity), 0) FROM purchase_order_items WHERE purchase_order_id = ?');
    $received->execute([$id]);
    if ((int)$received->fetchColumn() > 0) {
        throw new RuntimeException('Goods have already been received against this PO. Full cancellation is blocked. Partial cancellation will be handled in Step 3.9.3.');
    }

    $cancelledAt = date('Y-m-d H:i:s');
    $cancelledBy = (int)current_user()['id'];
    $update = $pdo->prepare("UPDATE purchase_orders SET status = 'Cancelled', cancellation_reason = ?, cancellation_notes = ?, cancelled_at = ?, cancelled_by = ? WHERE id = ? AND status = 'Approved'");
    $update->execute([$reason, $notes !== '' ? $notes : null, $cancelledAt, $cancelledBy, $id]);
    if ($update->rowCount() !== 1) throw new RuntimeException('The purchase order status changed before cancellation. Refresh and try again.');

    $stmt = $pdo->prepare('SELECT * FROM purchase_orders WHERE id = ?');
    $stmt->execute([$id]);
    $after = $stmt->fetch();
    audit($pdo, 'purchase_order.cancelled', 'purchase_order', $id, 'Cancelled purchase order ' . $before['po_number'] . ': ' . $reason, $before, $after, $before['po_number']);
    $pdo->commit();
    flash('success', 'Purchase order ' . $before['po_number'] . ' was cancelled. Its original items and pricing have been preserved.');
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('danger', $ex instanceof RuntimeException ? $ex->getMessage() : 'Unable to cancel the purchase order. Check the application log.');
    if (!$ex instanceof RuntimeException) error_log('[ITAM] Purchase order cancellation failed: ' . $ex->getMessage());
}
redirect('purchase-order-view.php?id=' . $id);
