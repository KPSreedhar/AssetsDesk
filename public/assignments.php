<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/Core/bootstrap.php';
require_permission($pdo, 'assignments.manage');

$pageTitle = 'Asset assignments';
$activeOnly = (string)($_GET['view'] ?? 'current') !== 'history';
$sql = 'SELECT aa.*, a.asset_tag, a.serial_number, a.manufacturer, a.model,
               COALESCE(aa.employee_name_snapshot,e.full_name) employee_name,
               COALESCE(aa.employee_code_snapshot,e.employee_code) employee_code,
               COALESCE(aa.employee_email_snapshot,e.email) employee_email,
               u.full_name assigned_by_name, ru.full_name returned_by_name
        FROM asset_assignments aa
        JOIN assets a ON a.id=aa.asset_id
        JOIN employees e ON e.id=aa.employee_id
        LEFT JOIN users u ON u.id=aa.assigned_by
        LEFT JOIN users ru ON ru.id=aa.returned_to';
$sql .= $activeOnly ? ' WHERE aa.returned_at IS NULL' : ' WHERE aa.returned_at IS NOT NULL';
$sql .= ' ORDER BY COALESCE(aa.returned_at,aa.assigned_at) DESC, aa.id DESC LIMIT 250';
$rows = $pdo->query($sql)->fetchAll();

$availableAssets = $pdo->query("SELECT id,asset_tag,serial_number,manufacturer,model FROM assets
    WHERE is_active=1 AND status='InStock'
    AND NOT EXISTS (SELECT 1 FROM asset_assignments aa WHERE aa.asset_id=assets.id AND aa.returned_at IS NULL)
    ORDER BY asset_tag")->fetchAll();
$employees = $pdo->query("SELECT id,employee_code,full_name,email FROM employees
    WHERE employment_status='Active' ORDER BY full_name,employee_code")->fetchAll();

require __DIR__ . '/../resources/views/layouts/header.php';
?>
<div class="page-heading">
 <div><p class="eyebrow">HARDWARE ALLOCATION</p><h1>Asset assignments</h1><p class="text-secondary mb-0">Assign available devices, process returns and preserve every transaction.</p></div>
 <div class="d-flex gap-2 flex-wrap"><span class="badge text-bg-light align-self-center"><?=count($availableAssets)?> available asset(s)</span><a class="btn btn-outline-primary" href="bulk-assignments.php"><i class="bi bi-layers me-1"></i> Bulk operations</a></div>
</div>
<section class="panel mb-3">
 <div class="panel-heading"><div><h2>Assign an asset</h2><p>Confirm the employee identity and device serial number before handover.</p></div></div>
 <?php if(!$availableAssets): ?><div class="alert alert-info mb-0">There are no active assets currently marked In Stock.</div>
 <?php elseif(!$employees): ?><div class="alert alert-warning mb-0">No Active employees are available. Add or update an employee record first.</div>
 <?php else: ?>
 <form method="post" action="assignment-action.php" class="row g-3">
  <input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="assign">
  <div class="col-lg-6"><label class="form-label" for="employee_id">Employee <span class="text-danger">*</span></label>
   <select class="form-select" id="employee_id" name="employee_id" required><option value="">Select employee</option>
   <?php foreach($employees as $emp): ?><option value="<?=(int)$emp['id']?>"><?=e($emp['employee_code'].' | '.$emp['full_name'].' | '.($emp['email']?:'Email not set'))?></option><?php endforeach; ?></select>
   <div class="form-text">Employee ID and email distinguish employees with identical names.</div>
  </div>
  <div class="col-lg-6"><label class="form-label" for="asset_id">Asset <span class="text-danger">*</span></label>
   <select class="form-select" id="asset_id" name="asset_id" required><option value="">Select asset</option>
   <?php foreach($availableAssets as $asset): ?><option value="<?=(int)$asset['id']?>" data-serial="<?=e($asset['serial_number'])?>"><?=e($asset['asset_tag'].' | Serial: '.($asset['serial_number']?:'Not recorded').' | '.trim(($asset['manufacturer']??'').' '.($asset['model']??'')))?></option><?php endforeach; ?></select>
  </div>
  <div class="col-md-4"><label class="form-label" for="serial_confirmation">Confirm serial number</label><input class="form-control" id="serial_confirmation" name="serial_confirmation" maxlength="150" placeholder="Enter the device serial number"><div class="form-text">Required when a serial number is recorded for the asset.</div></div>
  <div class="col-md-4"><label class="form-label" for="assigned_at">Handover date & time</label><input class="form-control" type="datetime-local" id="assigned_at" name="assigned_at" value="<?=e(date('Y-m-d\TH:i'))?>" required></div>
  <div class="col-md-4"><label class="form-label" for="condition_out">Condition at handover</label><select class="form-select" id="condition_out" name="condition_out"><?php foreach(['New','Good','Fair','Poor'] as $c):?><option value="<?=$c?>" <?=$c==='Good'?'selected':''?>><?=$c?></option><?php endforeach?></select></div>
  <div class="col-12"><label class="form-label" for="assignment_notes">Remarks</label><textarea class="form-control" id="assignment_notes" name="assignment_notes" rows="2" maxlength="5000" placeholder="Accessories handed over, charger, bag, visible marks..."></textarea></div>
  <div class="col-12"><button class="btn btn-primary"><i class="bi bi-box-arrow-up-right me-1"></i> Confirm assignment</button></div>
 </form><?php endif; ?>
</section>
<section class="panel">
 <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3"><div><h2 class="mb-1"><?=$activeOnly?'Currently assigned assets':'Returned asset history'?></h2><p class="text-secondary mb-0"><?=$activeOnly?'Open allocations that still need to be returned.':'Completed transactions. Previous records are never overwritten.'?></p></div>
 <div class="btn-group btn-group-sm"><a class="btn <?=$activeOnly?'btn-primary':'btn-outline-primary'?>" href="assignments.php">Current</a><a class="btn <?=!$activeOnly?'btn-primary':'btn-outline-primary'?>" href="assignments.php?view=history">History</a></div></div>
 <div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Employee</th><th>Asset</th><th>Assigned</th><?php if(!$activeOnly):?><th>Returned</th><?php endif?><th>Condition</th><th>Processed by</th><th class="text-end">Action</th></tr></thead><tbody>
 <?php if(!$rows):?><tr><td colspan="<?=$activeOnly?7:7?>" class="text-center text-secondary py-4">No <?=$activeOnly?'current assignments':'returned transactions'?> found.</td></tr><?php else:foreach($rows as $r):?><tr>
 <td><strong><?=e($r['employee_name'])?></strong><div class="small text-secondary"><?=e($r['employee_code'])?> · <?=e($r['employee_email']?:'Email not recorded')?></div></td>
 <td><a href="asset-view.php?id=<?=(int)$r['asset_id']?>" class="text-decoration-none fw-semibold"><?=e($r['asset_tag'])?></a><div class="small text-secondary">S/N: <?=e($r['serial_number_snapshot']??$r['serial_number']??'—')?></div></td>
 <td><?=e(date('d M Y, h:i A',strtotime($r['assigned_at'])))?></td>
 <?php if(!$activeOnly):?><td><?=e($r['returned_at']?date('d M Y, h:i A',strtotime($r['returned_at'])):'—')?></td><?php endif?>
 <td>Out: <?=e($r['condition_out'])?><?php if($r['condition_in']):?><div class="small text-secondary">In: <?=e($r['condition_in'])?></div><?php endif?></td>
 <td><?=e($r['assigned_by_name']??'Former user')?></td>
 <td class="text-end"><?php if($activeOnly):?><a class="btn btn-sm btn-outline-primary" href="assignment-return.php?id=<?=(int)$r['id']?>"><i class="bi bi-box-arrow-in-down me-1"></i> Return</a><?php else:?><span class="small text-secondary">Completed</span><?php endif?></td>
 </tr><?php endforeach;endif?></tbody></table></div>
</section>
<script>
document.getElementById('asset_id')?.addEventListener('change', function(){
 const opt=this.options[this.selectedIndex], field=document.getElementById('serial_confirmation');
 field.value=''; field.required=!!opt?.dataset.serial; field.placeholder=opt?.dataset.serial ? 'Confirm: '+opt.dataset.serial : 'No serial number recorded';
});
</script>
<?php require __DIR__ . '/../resources/views/layouts/footer.php'; ?>
