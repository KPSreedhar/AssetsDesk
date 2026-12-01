<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/Core/bootstrap.php';
require_permission($pdo, 'assets.manage');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$isEdit = $id > 0;
$pageTitle = $isEdit ? 'Edit asset' : 'Add asset';
$asset = ['asset_tag'=>'','category_id'=>'','vendor_id'=>'','location_id'=>'','manufacturer'=>'','model'=>'','serial_number'=>'','hostname'=>'','status'=>'InStock','condition_status'=>'Good','purchase_date'=>'','purchase_cost'=>'0.00','salvage_value'=>'0.00','useful_life_months'=>'48','warranty_start'=>'','warranty_end'=>'','invoice_number'=>'','invoice_date'=>'','po_number'=>'','is_insured'=>0,'notes'=>''];
if ($isEdit) {
    $find=$pdo->prepare('SELECT * FROM assets WHERE id=?');$find->execute([$id]);$asset=$find->fetch();
    if(!$asset){http_response_code(404);exit('Asset not found.');}
}
$categories=$pdo->query('SELECT id,name,useful_life_months FROM asset_categories ORDER BY name')->fetchAll();
$vendorSql='SELECT id,name FROM vendors WHERE is_active=1'.($isEdit?' OR id='.(int)($asset['vendor_id']??0):'').' ORDER BY name';
$vendors=$pdo->query($vendorSql)->fetchAll();
$locations=$pdo->query('SELECT id,name FROM locations WHERE is_active=1 ORDER BY name')->fetchAll();
$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();
    $fields=['category_id','vendor_id','location_id','manufacturer','model','serial_number','hostname','status','condition_status','purchase_date','purchase_cost','salvage_value','useful_life_months','warranty_start','warranty_end','invoice_number','invoice_date','po_number','notes'];
    foreach($fields as $f)$asset[$f]=trim((string)($_POST[$f]??''));
    $asset['is_insured']=isset($_POST['is_insured'])?1:0;
    if(!ctype_digit((string)$asset['category_id']) || (int)$asset['category_id']<1)$errors[]='Select an asset category.';
    $categoryCheck=$pdo->prepare('SELECT useful_life_months FROM asset_categories WHERE id=?');$categoryCheck->execute([(int)$asset['category_id']]);$categoryLife=$categoryCheck->fetchColumn();
    if($categoryLife===false)$errors[]='The selected category is not valid.';
    $validStatus=['InStock','Assigned','UnderMaintenance','Damaged','Retired','Lost'];
    $validCondition=['New','Good','Fair','Poor'];
    if(!in_array($asset['status'],$validStatus,true))$errors[]='Select a valid asset status.';
    if(!in_array($asset['condition_status'],$validCondition,true))$errors[]='Select a valid condition.';
    foreach(['purchase_cost','salvage_value'] as $moneyField){if($asset[$moneyField]===''||!is_numeric($asset[$moneyField])||(float)$asset[$moneyField]<0)$errors[]='Purchase cost and salvage value must be zero or a positive number.';}
    if((float)$asset['salvage_value']>(float)$asset['purchase_cost'])$errors[]='Salvage value cannot exceed purchase cost.';
    $life=(int)$asset['useful_life_months'];if($life<1||$life>1200)$errors[]='Useful life must be between 1 and 1200 months.';
    foreach(['purchase_date','warranty_start','warranty_end','invoice_date'] as $dateField){if($asset[$dateField]!==''&&!preg_match('/^\d{4}-\d{2}-\d{2}$/',$asset[$dateField]))$errors[]='Enter valid dates.';}
    if($asset['warranty_start']!==''&&$asset['warranty_end']!==''&&$asset['warranty_end']<$asset['warranty_start'])$errors[]='Warranty end cannot be earlier than warranty start.';
    foreach(['vendor_id','location_id'] as $optionalId){if($asset[$optionalId]!==''&&!ctype_digit($asset[$optionalId]))$errors[]='Invalid vendor or location selection.';}
    if(!$errors){
        $before=null;
        if($isEdit){$s=$pdo->prepare('SELECT * FROM assets WHERE id=? FOR UPDATE');$s->execute([$id]);$before=$s->fetch();}
        try{
            $pdo->beginTransaction();
            if($isEdit){
                $sql='UPDATE assets SET category_id=:category_id,vendor_id=:vendor_id,location_id=:location_id,manufacturer=:manufacturer,model=:model,serial_number=:serial_number,hostname=:hostname,status=:status,condition_status=:condition_status,purchase_date=:purchase_date,purchase_cost=:purchase_cost,salvage_value=:salvage_value,useful_life_months=:useful_life_months,warranty_start=:warranty_start,warranty_end=:warranty_end,invoice_number=:invoice_number,invoice_date=:invoice_date,po_number=:po_number,is_insured=:is_insured,notes=:notes WHERE id=:id';
                $values=asset_values($asset);$values['id']=$id;$save=$pdo->prepare($sql);$save->execute($values);
                $after=$pdo->prepare('SELECT * FROM assets WHERE id=?');$after->execute([$id]);$afterData=$after->fetch();
                audit($pdo,'ASSET_UPDATED','asset',$id,'Updated asset '.$before['asset_tag'],$before,$afterData,$before['asset_tag']);
            }else{
                $tag=generate_asset_tag($pdo);
                $qrPayload='ITAM:'.$tag;
                $sql='INSERT INTO assets(asset_tag,qr_payload,category_id,vendor_id,location_id,manufacturer,model,serial_number,hostname,status,condition_status,purchase_date,purchase_cost,salvage_value,useful_life_months,warranty_start,warranty_end,invoice_number,invoice_date,po_number,is_insured,notes,created_by) VALUES(:asset_tag,:qr_payload,:category_id,:vendor_id,:location_id,:manufacturer,:model,:serial_number,:hostname,:status,:condition_status,:purchase_date,:purchase_cost,:salvage_value,:useful_life_months,:warranty_start,:warranty_end,:invoice_number,:invoice_date,:po_number,:is_insured,:notes,:created_by)';
                $values=asset_values($asset);$values['asset_tag']=$tag;$values['qr_payload']=$qrPayload;$values['created_by']=current_user()['id'];$save=$pdo->prepare($sql);$save->execute($values);$newId=(int)$pdo->lastInsertId();
                $after=$pdo->prepare('SELECT * FROM assets WHERE id=?');$after->execute([$newId]);$afterData=$after->fetch();
                audit($pdo,'ASSET_CREATED','asset',$newId,'Created asset '.$tag,null,$afterData,$tag);
                $id=$newId;
            }
            $pdo->commit();
            flash('success',$isEdit?'Asset details updated successfully.':'Asset registered successfully.');
            redirect('asset-view.php?id='.$id);
        }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();error_log('[ITAM] Asset save failed: '.$ex->getMessage());$errors[]='The asset could not be saved. Check the entered values and database connection.';}
    }
}
function asset_values(array $a): array {
    $nullable=['vendor_id','location_id','manufacturer','model','serial_number','hostname','purchase_date','warranty_start','warranty_end','invoice_number','invoice_date','po_number','notes'];
    $v=[];foreach(['category_id','vendor_id','location_id','manufacturer','model','serial_number','hostname','status','condition_status','purchase_date','purchase_cost','salvage_value','useful_life_months','warranty_start','warranty_end','invoice_number','invoice_date','po_number','is_insured','notes'] as $k){$value=$a[$k]??null;if(in_array($k,$nullable,true)&&$value==='')$value=null;$v[$k]=$value;}
    return $v;
}
function generate_asset_tag(PDO $pdo): string {
    for($i=0;$i<8;$i++){$tag='ITAM-'.date('Y').'-'.strtoupper(bin2hex(random_bytes(3)));$s=$pdo->prepare('SELECT 1 FROM assets WHERE asset_tag=?');$s->execute([$tag]);if(!$s->fetchColumn())return $tag;}
    throw new RuntimeException('Unable to generate a unique asset tag.');
}
require __DIR__ . '/../resources/views/layouts/header.php';
?>
<div class="page-heading"><div><p class="eyebrow">INVENTORY MANAGEMENT</p><h1><?=e($pageTitle)?></h1><p class="text-secondary mb-0"><?=$isEdit?'Update the asset record. Changes are captured in the activity log.':'Register a new hardware asset in your inventory.'?></p></div><a class="btn btn-outline-secondary" href="assets.php"><i class="bi bi-arrow-left me-1"></i> Back to assets</a></div>
<?php if($errors):?><div class="alert alert-danger"><strong>Please correct the following:</strong><ul class="mb-0 mt-1"><?php foreach(array_unique($errors) as $err):?><li><?=e($err)?></li><?php endforeach?></ul></div><?php endif?>
<form method="post" class="asset-form"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>">
<section class="panel mb-3"><div class="panel-heading"><div><h2>Asset identification</h2><p>Basic details used to identify and track this device.</p></div><span class="badge text-bg-light"><?=$isEdit?'EDIT RECORD':'NEW RECORD'?></span></div>
<div class="row g-3">
<div class="col-md-4"><label class="form-label">Asset tag</label><input class="form-control" value="<?=$isEdit?e($asset['asset_tag']):'Generated automatically on save'?>" readonly><div class="form-text">Unique tag is generated automatically.</div></div>
<div class="col-md-4"><label class="form-label" for="category_id">Category <span class="text-danger">*</span></label><select class="form-select" id="category_id" name="category_id" required><option value="">Select category</option><?php foreach($categories as $c):?><option value="<?=$c['id']?>" <?=((string)$asset['category_id']===(string)$c['id'])?'selected':''?>><?=e($c['name'])?></option><?php endforeach?></select></div>
<div class="col-md-4"><label class="form-label" for="status">Status</label><select class="form-select" id="status" name="status"><?php foreach(['InStock','Assigned','UnderMaintenance','Damaged','Retired','Lost'] as $s):?><option value="<?=e($s)?>" <?=$asset['status']===$s?'selected':''?>><?=e(preg_replace('/([a-z])([A-Z])/','$1 $2',$s))?></option><?php endforeach?></select><div class="form-text">Assignment workflows will synchronize this status in a later step.</div></div>
<div class="col-md-4"><label class="form-label" for="manufacturer">Manufacturer</label><input class="form-control" id="manufacturer" name="manufacturer" maxlength="120" value="<?=e($asset['manufacturer'])?>" placeholder="Lenovo, HP, Dell..."></div>
<div class="col-md-4"><label class="form-label" for="model">Model</label><input class="form-control" id="model" name="model" maxlength="150" value="<?=e($asset['model'])?>" placeholder="ThinkPad L14 Gen 6"></div>
<div class="col-md-4"><label class="form-label" for="serial_number">Serial number</label><input class="form-control" id="serial_number" name="serial_number" maxlength="150" value="<?=e($asset['serial_number'])?>"></div>
<div class="col-md-4"><label class="form-label" for="hostname">Hostname</label><input class="form-control" id="hostname" name="hostname" maxlength="150" value="<?=e($asset['hostname'])?>" placeholder="NBKIN000"></div>
<div class="col-md-4"><label class="form-label" for="condition_status">Physical condition</label><select class="form-select" id="condition_status" name="condition_status"><?php foreach(['New','Good','Fair','Poor'] as $s):?><option value="<?=$s?>" <?=$asset['condition_status']===$s?'selected':''?>><?=$s?></option><?php endforeach?></select></div>
</div></section>
<section class="panel mb-3"><div class="panel-heading"><div><h2>Purchase & warranty</h2><p>Procurement details and warranty coverage.</p></div></div><div class="row g-3">
<div class="col-md-4"><label class="form-label" for="vendor_id">Vendor</label><select class="form-select" id="vendor_id" name="vendor_id"><option value="">Not specified</option><?php foreach($vendors as $v):?><option value="<?=$v['id']?>" <?=(string)$asset['vendor_id']===(string)$v['id']?'selected':''?>><?=e($v['name'])?></option><?php endforeach?></select></div>
<div class="col-md-4"><label class="form-label" for="location_id">Location</label><select class="form-select" id="location_id" name="location_id"><option value="">Not specified</option><?php foreach($locations as $l):?><option value="<?=$l['id']?>" <?=(string)$asset['location_id']===(string)$l['id']?'selected':''?>><?=e($l['name'])?></option><?php endforeach?></select></div>
<div class="col-md-4"><label class="form-label" for="po_number">PO number</label><input class="form-control" id="po_number" name="po_number" maxlength="80" value="<?=e($asset['po_number'])?>"></div>
<div class="col-md-3"><label class="form-label" for="purchase_date">Purchase date</label><input class="form-control" type="date" id="purchase_date" name="purchase_date" value="<?=e($asset['purchase_date'])?>"></div>
<div class="col-md-3"><label class="form-label" for="purchase_cost">Purchase cost (₹)</label><input class="form-control" type="number" min="0" step="0.01" id="purchase_cost" name="purchase_cost" value="<?=e((string)$asset['purchase_cost'])?>"></div>
<div class="col-md-3"><label class="form-label" for="salvage_value">Salvage value (₹)</label><input class="form-control" type="number" min="0" step="0.01" id="salvage_value" name="salvage_value" value="<?=e((string)$asset['salvage_value'])?>"></div>
<div class="col-md-3"><label class="form-label" for="useful_life_months">Useful life (months)</label><input class="form-control" type="number" min="1" max="1200" id="useful_life_months" name="useful_life_months" value="<?=e((string)$asset['useful_life_months'])?>"></div>
<div class="col-md-3"><label class="form-label" for="warranty_start">Warranty start</label><input class="form-control" type="date" id="warranty_start" name="warranty_start" value="<?=e($asset['warranty_start'])?>"></div>
<div class="col-md-3"><label class="form-label" for="warranty_end">Warranty end</label><input class="form-control" type="date" id="warranty_end" name="warranty_end" value="<?=e($asset['warranty_end'])?>"></div>
<div class="col-md-3"><label class="form-label" for="invoice_number">Invoice number</label><input class="form-control" id="invoice_number" name="invoice_number" maxlength="100" value="<?=e($asset['invoice_number'])?>"></div>
<div class="col-md-3"><label class="form-label" for="invoice_date">Invoice date</label><input class="form-control" type="date" id="invoice_date" name="invoice_date" value="<?=e($asset['invoice_date'])?>"></div>
<div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" id="is_insured" name="is_insured" value="1" <?=$asset['is_insured']?'checked':''?>><label class="form-check-label" for="is_insured">This asset is insured</label></div></div>
</div></section>
<section class="panel mb-3"><div class="panel-heading"><div><h2>Additional notes</h2><p>Optional information for the IT team.</p></div></div><textarea class="form-control" name="notes" rows="3" maxlength="5000" placeholder="Configuration, accessories, remarks..."><?=e($asset['notes'])?></textarea></section>
<div class="d-flex justify-content-end gap-2 mb-4"><a class="btn btn-outline-secondary" href="assets.php">Cancel</a><button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle me-1"></i><?=$isEdit?'Save changes':'Register asset'?></button></div>
</form>
<?php require __DIR__ . '/../resources/views/layouts/footer.php'; ?>
