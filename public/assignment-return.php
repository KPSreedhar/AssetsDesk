<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/Core/bootstrap.php';
require_permission($pdo, 'assignments.manage');
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT)?:0;
$stmt=$pdo->prepare('SELECT aa.*,a.asset_tag,a.serial_number,e.full_name employee_name,e.employee_code,e.email employee_email
 FROM asset_assignments aa JOIN assets a ON a.id=aa.asset_id JOIN employees e ON e.id=aa.employee_id WHERE aa.id=? AND aa.returned_at IS NULL');
$stmt->execute([$id]);$row=$stmt->fetch();if(!$row){http_response_code(404);exit('Open assignment not found.');}
$pageTitle='Return asset';require __DIR__.'/../resources/views/layouts/header.php';
?>
<div class="page-heading"><div><p class="eyebrow">ASSET RETURN</p><h1>Process asset return</h1><p class="text-secondary mb-0">Record the return condition and preserve the original handover details.</p></div><a class="btn btn-outline-secondary" href="assignments.php">Back to assignments</a></div>
<section class="panel mb-3"><div class="row g-3"><div class="col-md-6"><div class="small text-secondary">Employee</div><strong><?=e($row['employee_name'])?></strong><div class="small text-secondary"><?=e($row['employee_code'])?> · <?=e($row['employee_email']?:'Email not recorded')?></div></div><div class="col-md-6"><div class="small text-secondary">Asset</div><strong><?=e($row['asset_tag'])?></strong><div class="small text-secondary">Serial number: <?=e($row['serial_number_snapshot']??$row['serial_number']??'—')?></div></div><div class="col-md-6"><div class="small text-secondary">Assigned date</div><?=e(date('d M Y, h:i A',strtotime($row['assigned_at'])))?></div><div class="col-md-6"><div class="small text-secondary">Handover condition</div><?=e($row['condition_out'])?></div><div class="col-12"><div class="small text-secondary">Handover remarks</div><?=nl2br(e($row['assignment_notes']?:'—'))?></div></div></section>
<section class="panel"><div class="panel-heading"><div><h2>Return details</h2><p>Complete these details after physically receiving and checking the device.</p></div></div>
<form method="post" action="assignment-action.php" class="row g-3"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="return"><input type="hidden" name="assignment_id" value="<?=$id?>">
<div class="col-md-6"><label class="form-label" for="returned_at">Return date & time</label><input class="form-control" type="datetime-local" id="returned_at" name="returned_at" value="<?=e(date('Y-m-d\TH:i'))?>" required></div>
<div class="col-md-6"><label class="form-label" for="condition_in">Condition at return <span class="text-danger">*</span></label><select class="form-select" id="condition_in" name="condition_in" required><?php foreach(['New','Good','Fair','Poor'] as $c):?><option value="<?=$c?>" <?=$c==='Good'?'selected':''?>><?=$c?></option><?php endforeach?></select></div>
<div class="col-12"><label class="form-label" for="return_notes">Return remarks</label><textarea class="form-control" id="return_notes" name="return_notes" rows="3" maxlength="5000" placeholder="Device condition, accessories received, damage or missing items..."></textarea></div>
<div class="col-12 d-flex gap-2"><button class="btn btn-primary" onclick="return confirm('Confirm that this asset has physically been returned?')"><i class="bi bi-check2-circle me-1"></i> Confirm return</button><a class="btn btn-outline-secondary" href="assignments.php">Cancel</a></div>
</form></section>
<?php require __DIR__ . '/../resources/views/layouts/footer.php'; ?>
