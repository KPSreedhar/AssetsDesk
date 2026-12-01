<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/Core/bootstrap.php';
require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
verify_csrf();

$assetId = filter_input(INPUT_POST, 'asset_id', FILTER_VALIDATE_INT) ?: 0;
$action = (string)($_POST['action'] ?? '');
$reason = trim((string)($_POST['reason'] ?? ''));
if ($assetId < 1 || !in_array($action, ['deactivate', 'reactivate', 'delete'], true)) {
    flash('danger', 'Invalid asset action.');
    redirect('assets.php');
}

$permission = $action === 'delete' ? 'assets.delete' : 'assets.deactivate';
if (!can($pdo, $permission)) {
    http_response_code(403);
    flash('danger', 'Your account is not permitted to perform this action.');
    redirect('asset-view.php?id=' . $assetId);
}

try {
    $pdo->beginTransaction();
    $find = $pdo->prepare('SELECT id, asset_tag, status, is_active, deactivation_reason FROM assets WHERE id = ? FOR UPDATE');
    $find->execute([$assetId]);
    $asset = $find->fetch();
    if (!$asset) {
        throw new RuntimeException('Asset not found.');
    }

    if ($action === 'deactivate') {
        if (!(int)$asset['is_active']) throw new RuntimeException('This asset is already deactivated.');
        if ($reason === '') throw new RuntimeException('Please provide a reason for deactivation.');
        // The asset form currently permits status='Assigned' before the assignment
        // workflow is implemented. Check both the status field and assignment history
        // so an assigned asset cannot bypass this safeguard.
        $isMarkedAssigned = strcasecmp(trim((string)$asset['status']), 'Assigned') === 0;
        $check = $pdo->prepare('SELECT COUNT(*) FROM asset_assignments WHERE asset_id = ? AND returned_at IS NULL');
        $check->execute([$assetId]);
        $hasOpenAssignment = (int)$check->fetchColumn() > 0;
        if ($isMarkedAssigned || $hasOpenAssignment) {
            throw new RuntimeException('This asset is currently assigned. Return it and update its status before deactivation.');
        }
        $before = ['is_active' => (int)$asset['is_active'], 'deactivation_reason' => $asset['deactivation_reason']];
        $update = $pdo->prepare('UPDATE assets SET is_active=0, deactivated_at=NOW(), deactivated_by=?, deactivation_reason=? WHERE id=?');
        $update->execute([current_user()['id'], mb_substr($reason, 0, 500), $assetId]);
        $after = ['is_active' => 0, 'deactivation_reason' => mb_substr($reason, 0, 500)];
        audit($pdo, 'ASSET_DEACTIVATED', 'asset', $assetId, 'Deactivated asset ' . $asset['asset_tag'] . ': ' . $reason, $before, $after, $asset['asset_tag']);
        $message = 'Asset deactivated. Its record and history have been preserved.';
    } elseif ($action === 'reactivate') {
        if ((int)$asset['is_active']) throw new RuntimeException('This asset is already active.');
        $before = ['is_active' => 0, 'deactivation_reason' => $asset['deactivation_reason']];
        $update = $pdo->prepare('UPDATE assets SET is_active=1, deactivated_at=NULL, deactivated_by=NULL, deactivation_reason=NULL WHERE id=?');
        $update->execute([$assetId]);
        $after = ['is_active' => 1, 'deactivation_reason' => null];
        audit($pdo, 'ASSET_REACTIVATED', 'asset', $assetId, 'Reactivated asset ' . $asset['asset_tag'], $before, $after, $asset['asset_tag']);
        $message = 'Asset reactivated successfully.';
    } else {
        if ((int)$asset['is_active']) throw new RuntimeException('Deactivate the asset before requesting deletion.');
        $checks = [
            'assignment history' => 'SELECT COUNT(*) FROM asset_assignments WHERE asset_id=?',
            'maintenance history' => 'SELECT COUNT(*) FROM asset_maintenance WHERE asset_id=?',
        ];
        foreach ($checks as $label => $sql) {
            $check = $pdo->prepare($sql); $check->execute([$assetId]);
            if ((int)$check->fetchColumn() > 0) throw new RuntimeException('Deletion blocked: this asset has ' . $label . '. Keep the record deactivated to preserve its audit trail.');
        }
        $logCheck = $pdo->prepare('SELECT COUNT(*) FROM activity_logs WHERE entity_type="asset" AND entity_id=?');
        $logCheck->execute([$assetId]);
        if ((int)$logCheck->fetchColumn() > 0) throw new RuntimeException('Deletion blocked: this asset has activity history. Keep it deactivated to preserve the audit trail.');
        // Record the deletion event before deleting. The event uses the tag as its label and a null entity_id afterward.
        audit($pdo, 'ASSET_DELETED', 'asset', $assetId, 'Permanently deleted asset ' . $asset['asset_tag'], ['asset_tag' => $asset['asset_tag'], 'is_active' => 0], null, $asset['asset_tag']);
        $delete = $pdo->prepare('DELETE FROM assets WHERE id=?');
        $delete->execute([$assetId]);
        $message = 'Asset permanently deleted.';
    }
    $pdo->commit();
    flash('success', $message);
    redirect($action === 'delete' ? 'assets.php' : 'asset-view.php?id=' . $assetId);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('danger', $exception instanceof RuntimeException ? $exception->getMessage() : 'The action could not be completed. Check the application log.');
    if (!$exception instanceof RuntimeException) error_log('[ITAM] Asset lifecycle action failed: ' . $exception->getMessage());
    redirect('asset-view.php?id=' . $assetId);
}
