<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/Core/bootstrap.php';
require_permission($pdo, 'assignments.manage');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed.'); }
verify_csrf();
$action = (string)($_POST['action'] ?? '');
try {
    if ($action === 'assign') {
        $assetId = filter_var($_POST['asset_id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
        $employeeId = filter_var($_POST['employee_id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
        $serialConfirmation = trim((string)($_POST['serial_confirmation'] ?? ''));
        $assignedAtInput = trim((string)($_POST['assigned_at'] ?? ''));
        $condition = (string)($_POST['condition_out'] ?? 'Good');
        $notes = trim((string)($_POST['assignment_notes'] ?? ''));
        if (!$assetId || !$employeeId) throw new RuntimeException('Select both an employee and an asset.');
        if (!in_array($condition, ['New','Good','Fair','Poor'], true)) throw new RuntimeException('Select a valid handover condition.');
        $assignedAt = DateTime::createFromFormat('Y-m-d\TH:i', $assignedAtInput);
        if (!$assignedAt || $assignedAt->format('Y-m-d\TH:i') !== $assignedAtInput) throw new RuntimeException('Enter a valid handover date and time.');
        if ($assignedAt > new DateTime('+5 minutes')) throw new RuntimeException('Handover date cannot be in the future.');

        $pdo->beginTransaction();
        $assetStmt = $pdo->prepare('SELECT * FROM assets WHERE id=? FOR UPDATE');
        $assetStmt->execute([$assetId]); $asset = $assetStmt->fetch();
        if (!$asset) throw new RuntimeException('Asset not found.');
        if (!(int)$asset['is_active']) throw new RuntimeException('This asset is deactivated and cannot be assigned.');
        if ($asset['status'] !== 'InStock') throw new RuntimeException('Only assets marked In Stock can be assigned.');
        $open = $pdo->prepare('SELECT id FROM asset_assignments WHERE asset_id=? AND returned_at IS NULL LIMIT 1 FOR UPDATE');
        $open->execute([$assetId]); if ($open->fetch()) throw new RuntimeException('This asset already has an open assignment. Return it first.');
        if ($asset['serial_number'] !== null && trim($asset['serial_number']) !== '' && !hash_equals((string)$asset['serial_number'], $serialConfirmation)) {
            throw new RuntimeException('Serial number does not match the selected asset. Check the physical device and try again.');
        }

        $employeeStmt = $pdo->prepare('SELECT * FROM employees WHERE id=? FOR UPDATE');
        $employeeStmt->execute([$employeeId]); $employee = $employeeStmt->fetch();
        if (!$employee) throw new RuntimeException('Employee not found.');
        if ($employee['employment_status'] !== 'Active') throw new RuntimeException('Only employees with Active employment status can receive an asset.');

        $insert = $pdo->prepare('INSERT INTO asset_assignments
            (asset_id,asset_tag_snapshot,serial_number_snapshot,employee_id,employee_code_snapshot,employee_name_snapshot,employee_email_snapshot,
             assigned_by,assigned_at,condition_out,assignment_notes)
            VALUES (?,?,?,?,?,?,?,?,?,?,?)');
        $insert->execute([$assetId,$asset['asset_tag'],$asset['serial_number'],$employeeId,$employee['employee_code'],$employee['full_name'],$employee['email'],current_user()['id'],$assignedAt->format('Y-m-d H:i:s'),$condition,$notes ?: null]);
        $assignmentId = (int)$pdo->lastInsertId();
        $beforeAsset = ['status'=>$asset['status'],'condition_status'=>$asset['condition_status']];
        $pdo->prepare("UPDATE assets SET status='Assigned',condition_status=? WHERE id=?")->execute([$condition,$assetId]);
        $afterAsset = ['status'=>'Assigned','condition_status'=>$condition];
        audit($pdo,'ASSET_ASSIGNED','asset',$assetId,'Assigned '.$asset['asset_tag'].' to '.$employee['full_name'].' ('.$employee['employee_code'].')', $beforeAsset,$afterAsset,$asset['asset_tag']);
        audit($pdo,'ASSET_ASSIGNMENT_CREATED','asset_assignment',$assignmentId,'Assigned '.$asset['asset_tag'].' to '.$employee['full_name'].' | '.$employee['employee_code'].' | '.($employee['email']?:'No email'),null,
            ['asset_tag'=>$asset['asset_tag'],'serial_number'=>$asset['serial_number'],'employee_code'=>$employee['employee_code'],'employee_name'=>$employee['full_name'],'employee_email'=>$employee['email'],'assigned_at'=>$assignedAt->format('Y-m-d H:i:s'),'processed_by'=>current_user()['full_name'],'condition_out'=>$condition,'remarks'=>$notes],$asset['asset_tag']);
        $pdo->commit();
        flash('success','Asset '.$asset['asset_tag'].' assigned successfully to '.$employee['full_name'].'.');
        redirect('assignments.php');
    }

    if ($action === 'return') {
        $assignmentId = filter_var($_POST['assignment_id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
        $returnedAtInput = trim((string)($_POST['returned_at'] ?? ''));
        $condition = (string)($_POST['condition_in'] ?? '');
        $notes = trim((string)($_POST['return_notes'] ?? ''));
        if (!$assignmentId) throw new RuntimeException('Invalid assignment record.');
        if (!in_array($condition, ['New','Good','Fair','Poor'], true)) throw new RuntimeException('Select a valid return condition.');
        $returnedAt = DateTime::createFromFormat('Y-m-d\TH:i', $returnedAtInput);
        if (!$returnedAt || $returnedAt->format('Y-m-d\TH:i') !== $returnedAtInput) throw new RuntimeException('Enter a valid return date and time.');
        if ($returnedAt > new DateTime('+5 minutes')) throw new RuntimeException('Return date cannot be in the future.');

        $pdo->beginTransaction();
        $find = $pdo->prepare('SELECT aa.*,a.asset_tag,a.serial_number,a.status asset_status,a.is_active,e.full_name current_employee
            FROM asset_assignments aa JOIN assets a ON a.id=aa.asset_id JOIN employees e ON e.id=aa.employee_id
            WHERE aa.id=? FOR UPDATE');
        $find->execute([$assignmentId]); $row = $find->fetch();
        if (!$row) throw new RuntimeException('Assignment record not found.');
        if ($row['returned_at'] !== null) throw new RuntimeException('This assignment has already been returned.');
        if ($returnedAt->format('Y-m-d H:i:s') < $row['assigned_at']) throw new RuntimeException('Return date cannot be earlier than the assignment date.');
        $assetLock = $pdo->prepare('SELECT id,status,is_active FROM assets WHERE id=? FOR UPDATE');
        $assetLock->execute([$row['asset_id']]); $lockedAsset = $assetLock->fetch();
        if (!$lockedAsset) throw new RuntimeException('Asset record not found.');

        $pdo->prepare('UPDATE asset_assignments SET returned_at=?,returned_to=?,condition_in=?,return_notes=? WHERE id=? AND returned_at IS NULL')
            ->execute([$returnedAt->format('Y-m-d H:i:s'),current_user()['id'],$condition,$notes ?: null,$assignmentId]);
        // Do not reactivate a deactivated asset. Keep its record state untouched.
        $nextStatus = (int)$lockedAsset['is_active'] === 1 ? 'InStock' : $lockedAsset['status'];
        $pdo->prepare('UPDATE assets SET status=?,condition_status=? WHERE id=?')->execute([$nextStatus,$condition,$row['asset_id']]);
        audit($pdo,'ASSET_RETURNED','asset',(int)$row['asset_id'],'Returned '.$row['asset_tag'].' from '.$row['current_employee'],['status'=>$lockedAsset['status']],['status'=>$nextStatus,'condition_status'=>$condition],$row['asset_tag']);
        audit($pdo,'ASSET_ASSIGNMENT_RETURNED','asset_assignment',$assignmentId,'Returned '.$row['asset_tag'].' from '.$row['current_employee'],null,
            ['asset_tag'=>$row['asset_tag'],'serial_number'=>$row['serial_number_snapshot']??$row['serial_number'],'employee_code'=>$row['employee_code_snapshot'],'employee_name'=>$row['employee_name_snapshot'],'employee_email'=>$row['employee_email_snapshot'],'returned_at'=>$returnedAt->format('Y-m-d H:i:s'),'processed_by'=>current_user()['full_name'],'condition_in'=>$condition,'remarks'=>$notes],$row['asset_tag']);
        $pdo->commit();
        flash('success','Asset '.$row['asset_tag'].' returned successfully. The transaction history has been preserved.');
        redirect('assignments.php');
    }
    throw new RuntimeException('Unknown assignment action.');
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('danger',$ex instanceof RuntimeException ? $ex->getMessage() : 'The assignment action failed. Check the application log.');
    if (!$ex instanceof RuntimeException) error_log('[ITAM] Assignment action failed: '.$ex->getMessage());
    redirect('assignments.php');
}
