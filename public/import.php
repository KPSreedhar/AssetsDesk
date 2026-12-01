<?php
declare(strict_types=1);
require_once __DIR__.'/../app/Core/bootstrap.php';
require_once __DIR__.'/../app/Core/import_helpers.php';
$pageTitle='Import data';
$kind=(string)($_GET['type']??$_POST['type']??'assets');if(!in_array($kind,['assets','employees'],true))$kind='assets';
require_permission($pdo,$kind==='assets'?'assets.manage':'employees.manage');
$errors=[];$preview=$_SESSION['itam_import_preview']??null;
$assetHeaders=['asset_tag','category','serial_number','manufacturer','model','hostname','vendor','location','purchase_date','purchase_cost','salvage_value','useful_life_months','warranty_start','warranty_end','invoice_number','invoice_date','po_number','condition','notes'];
$employeeHeaders=['employee_id','full_name','email','microsoft_365_account','department','location','employment_type','employment_status','joining_date','exit_date','phone','notes'];
$headers=$kind==='assets'?$assetHeaders:$employeeHeaders;
if($_SERVER['REQUEST_METHOD']==='POST'&&($_POST['mode']??'')==='preview'){
 verify_csrf();
 try{
  if(empty($_FILES['spreadsheet']['tmp_name'])||($_FILES['spreadsheet']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)throw new RuntimeException('Choose an Excel (.xlsx) or CSV file to upload.');
  if(($_FILES['spreadsheet']['size']??0)>10*1024*1024)throw new RuntimeException('Maximum upload size is 10 MB.');
  $ext=strtolower(pathinfo($_FILES['spreadsheet']['name'],PATHINFO_EXTENSION));$grid=itam_read_spreadsheet($_FILES['spreadsheet']['tmp_name'],$ext);
  if(count($grid)<2)throw new RuntimeException('The spreadsheet must contain a header row and at least one data row.');
  $map=[];foreach($grid[0] as $i=>$h)$map[itam_header_key((string)$h)]=$i;
  $aliases=$kind==='assets'?['asset_tag'=>['asset_tag','asset_tag_number','tag'],'category'=>['category','asset_category'],'serial_number'=>['serial_number','serial','sn'],'manufacturer'=>['manufacturer','brand'],'model'=>['model'],'hostname'=>['hostname','computer_name'],'vendor'=>['vendor','supplier'],'location'=>['location','office'],'purchase_date'=>['purchase_date','date_of_purchase'],'purchase_cost'=>['purchase_cost','cost','purchase_price'],'salvage_value'=>['salvage_value'],'useful_life_months'=>['useful_life_months'],'warranty_start'=>['warranty_start'],'warranty_end'=>['warranty_end','warranty_expiry'],'invoice_number'=>['invoice_number','invoice'],'invoice_date'=>['invoice_date'],'po_number'=>['po_number','purchase_order'],'condition'=>['condition','condition_status'],'notes'=>['notes','remarks']]:['employee_id'=>['employee_id','employee_code','employeeid'],'full_name'=>['full_name','employee_name','name'],'email'=>['email','work_email'],'microsoft_365_account'=>['microsoft_365_account','office365_account_id','m365_account'],'department'=>['department'],'location'=>['location','office_location'],'employment_type'=>['employment_type','type'],'employment_status'=>['employment_status','status'],'joining_date'=>['joining_date','date_of_joining'],'exit_date'=>['exit_date','last_working_date'],'phone'=>['phone','mobile'],'notes'=>['notes','remarks']];
  $col=[];foreach($aliases as $field=>$names){foreach($names as $n)if(isset($map[$n])){$col[$field]=$map[$n];break;}}
  $required=$kind==='assets'?['asset_tag','category']:['employee_id','full_name'];
  foreach($required as $r)if(!isset($col[$r]))throw new RuntimeException('Missing required column: '.str_replace('_',' ',$r).'. Download the template to see the expected headers.');
  $rows=[];$seen=[];$dupes=[];$max=min(count($grid)-1,5000);
  for($i=1;$i<=$max;$i++){
   $line=$grid[$i];$row=[];foreach(array_keys($aliases) as $field)$row[$field]='';foreach($col as $field=>$idx)$row[$field]=trim((string)($line[$idx]??''));
   if(!array_filter($row,fn($v)=>$v!==''))continue;
   $row['_excel_row']=$i+1;$row['_errors']=[];
   if($kind==='assets'){
    if($row['asset_tag']==='')$row['_errors'][]='Asset tag is required.';
    if($row['category']==='')$row['_errors'][]='Category is required.';
    foreach(['purchase_date','warranty_start','warranty_end','invoice_date'] as $f){if(($row[$f]??'')!==''){$d=itam_date_value($row[$f]);if(!$d)$row['_errors'][]="Invalid {$f} date.";$row[$f]=$d??$row[$f];}}
    foreach(['purchase_cost','salvage_value'] as $f){$v=$row[$f]??'';if($v!==''&&(!is_numeric($v)||(float)$v<0))$row['_errors'][]="{$f} must be zero or a positive number.";$row[$f]=$v===''?'0':$v;}
    if((float)$row['salvage_value']>(float)$row['purchase_cost'])$row['_errors'][]='Salvage value cannot exceed purchase cost.';
    $key=strtolower($row['asset_tag']);if(isset($seen[$key]))$row['_errors'][]='Duplicate asset tag within this file.';$seen[$key]=true;
    if($row['serial_number']??''){ $sk=strtolower($row['serial_number']);if(isset($dupes[$sk]))$row['_errors'][]='Duplicate serial number within this file.';$dupes[$sk]=true;}
    $q=$pdo->prepare('SELECT id FROM assets WHERE asset_tag=?');$q->execute([$row['asset_tag']]);if($q->fetch())$row['_errors'][]='Asset tag already exists in the database.';
    if($row['serial_number']??''){$q=$pdo->prepare('SELECT id FROM assets WHERE serial_number=?');$q->execute([$row['serial_number']]);if($q->fetch())$row['_errors'][]='Serial number already exists in the database.';}
    $row['condition']=$row['condition']?:'Good';if(!in_array($row['condition'],['New','Good','Fair','Poor'],true))$row['_errors'][]='Condition must be New, Good, Fair or Poor.';
    $row['useful_life_months']=($row['useful_life_months']??'')!==''?(int)$row['useful_life_months']:48;if($row['useful_life_months']<1||$row['useful_life_months']>1200)$row['_errors'][]='Useful life must be between 1 and 1200 months.';
   }else{
    if($row['employee_id']==='')$row['_errors'][]='Employee ID is required.';if($row['full_name']==='')$row['_errors'][]='Full name is required.';
    foreach(['email','microsoft_365_account'] as $f)if(($row[$f]??'')!==''&&!filter_var($row[$f],FILTER_VALIDATE_EMAIL))$row['_errors'][]="Invalid {$f} email.";
    foreach(['joining_date','exit_date'] as $f)if(($row[$f]??'')!==''){$d=itam_date_value($row[$f]);if(!$d)$row['_errors'][]="Invalid {$f} date.";$row[$f]=$d??$row[$f];}
    $row['employment_type']=$row['employment_type']?:'FullTime';if(!in_array($row['employment_type'],['FullTime','PartTime','Intern','Contract'],true))$row['_errors'][]='Employment type must be FullTime, PartTime, Intern or Contract.';
    $row['employment_status']=$row['employment_status']?:'Active';if(!in_array($row['employment_status'],['Preboarding','Active','NoticePeriod','Exited'],true))$row['_errors'][]='Invalid employment status.';
    if($row['employment_status']==='Exited'&&empty($row['exit_date']))$row['_errors'][]='Exit date is required for Exited employees.';
    $key=strtolower($row['employee_id']);if(isset($seen[$key]))$row['_errors'][]='Duplicate employee ID within this file.';$seen[$key]=true;
    foreach(['email','microsoft_365_account'] as $uniqueField){if(($row[$uniqueField]??'')!==''){$uniqueKey=$uniqueField.':'.strtolower($row[$uniqueField]);if(isset($seen[$uniqueKey]))$row['_errors'][]='Duplicate '.$uniqueField.' within this file.';$seen[$uniqueKey]=true;}}
    $q=$pdo->prepare('SELECT id FROM employees WHERE employee_code=?');$q->execute([$row['employee_id']]);if($q->fetch())$row['_errors'][]='Employee ID already exists.';
    foreach(['email','microsoft_365_account'] as $f)if(($row[$f]??'')!==''){$dbf=$f==='microsoft_365_account'?'office365_account_id':'email';$q=$pdo->prepare("SELECT id FROM employees WHERE {$dbf}=?");$q->execute([$row[$f]]);if($q->fetch())$row['_errors'][]=ucfirst(str_replace('_',' ',$f)).' already exists.';}
   }
   $rows[]=$row;
  }
  if(!$rows)throw new RuntimeException('No data rows were found.');
  $_SESSION['itam_import_preview']=['type'=>$kind,'filename'=>basename($_FILES['spreadsheet']['name']),'rows'=>$rows,'created'=>time()];
  $preview=$_SESSION['itam_import_preview'];
 }catch(Throwable $ex){$errors[]=$ex->getMessage();}
}
if($_SERVER['REQUEST_METHOD']==='POST'&&($_POST['mode']??'')==='commit'){
 verify_csrf();$p=$_SESSION['itam_import_preview']??null;
 try{
  if(!$p||$p['type']!==$kind||time()-$p['created']>1800)throw new RuntimeException('Import preview expired. Upload the file again.');
  $valid=array_values(array_filter($p['rows'],fn($r)=>!$r['_errors']));if(!$valid)throw new RuntimeException('There are no valid rows to import.');
  $pdo->beginTransaction();$ok=0;$fail=0;$batch=$pdo->prepare("INSERT INTO import_batches(user_id,entity_type,original_filename,total_rows) VALUES(?,?,?,?)");$batch->execute([current_user()['id'],$kind,$p['filename'],count($p['rows'])]);$batchId=(int)$pdo->lastInsertId();
  foreach($valid as $r){try{
   if($kind==='assets'){
    $cat=itam_lookup_id($pdo,'asset_categories',$r['category']);$vendor=itam_lookup_id($pdo,'vendors',$r['vendor']??'');$loc=itam_lookup_id($pdo,'locations',$r['location']??'');
    $tag=$r['asset_tag'];$qr='ITAM:'.$tag;
    $sql='INSERT INTO assets(asset_tag,qr_payload,category_id,vendor_id,location_id,manufacturer,model,serial_number,hostname,status,condition_status,purchase_date,purchase_cost,salvage_value,useful_life_months,warranty_start,warranty_end,invoice_number,invoice_date,po_number,is_insured,notes,created_by,is_active) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,1)';
    $vals=[$tag,$qr,$cat,$vendor,$loc,$r['manufacturer']?:null,$r['model']?:null,$r['serial_number']?:null,$r['hostname']?:null,'InStock',$r['condition'], $r['purchase_date']?:null,(float)$r['purchase_cost'],(float)$r['salvage_value'],(int)$r['useful_life_months'],$r['warranty_start']?:null,$r['warranty_end']?:null,$r['invoice_number']??null,$r['invoice_date']?:null,$r['po_number']??null,0,$r['notes']??null,current_user()['id']];
    $pdo->prepare($sql)->execute($vals);$id=(int)$pdo->lastInsertId();audit($pdo,'ASSET_IMPORTED','asset',$id,'Imported asset '.$tag,null,['asset_tag'=>$tag,'serial_number'=>$r['serial_number']??null,'category'=>$r['category'],'status'=>'InStock'],$tag);
   }else{
    $dept=itam_lookup_id($pdo,'departments',$r['department']??'');$loc=itam_lookup_id($pdo,'locations',$r['location']??'');
    $sql='INSERT INTO employees(employee_code,full_name,email,office365_account_id,department_id,location_id,employment_type,employment_status,joining_date,exit_date,phone,notes) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)';
    $vals=[$r['employee_id'],$r['full_name'],$r['email']?:null,$r['microsoft_365_account']?:null,$dept,$loc,$r['employment_type'],$r['employment_status'],$r['joining_date']?:null,$r['exit_date']?:null,$r['phone']??null,$r['notes']??null];
    $pdo->prepare($sql)->execute($vals);$id=(int)$pdo->lastInsertId();audit($pdo,'EMPLOYEE_IMPORTED','employee',$id,'Imported employee '.$r['full_name'],null,['employee_id'=>$r['employee_id'],'full_name'=>$r['full_name'],'email'=>$r['email']??null,'employment_status'=>$r['employment_status']],$r['employee_id']);
   }$ok++;
  }catch(Throwable $ex){$fail++;error_log('[ITAM] Import row '.$r['_excel_row'].' failed: '.$ex->getMessage());}
  }
  $pdo->prepare('UPDATE import_batches SET successful_rows=?,failed_rows=? WHERE id=?')->execute([$ok,count($p['rows'])-$ok,$batchId]);
  audit($pdo,'DATA_IMPORT_COMPLETED','import_batch',$batchId,"Imported {$ok} {$kind}; skipped ".(count($p['rows'])-$ok),null,['type'=>$kind,'successful'=>$ok,'failed'=>count($p['rows'])-$ok,'filename'=>$p['filename']]);
  $pdo->commit();unset($_SESSION['itam_import_preview']);flash('success',"Import complete: {$ok} imported, ".(count($p['rows'])-$ok)." skipped. Review the Activity Log for details.");redirect($kind==='assets'?'assets.php':'employees.php');
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();$errors[]=$ex->getMessage();}
}
require __DIR__.'/../resources/views/layouts/header.php';
?>
<div class="page-heading"><div><p class="eyebrow">DATA MANAGEMENT</p><h1>Import <?=e(ucfirst($kind))?></h1><p class="text-secondary mb-0">Upload your spreadsheet, review validation results, then import valid rows.</p></div><a class="btn btn-outline-secondary" href="<?=$kind==='assets'?'assets.php':'employees.php'?>">Back</a></div>
<div class="d-flex gap-2 mb-3"><a class="btn <?=$kind==='assets'?'btn-primary':'btn-outline-primary'?>" href="import.php?type=assets">Asset import</a><a class="btn <?=$kind==='employees'?'btn-primary':'btn-outline-primary'?>" href="import.php?type=employees">Employee import</a></div>
<section class="panel mb-3"><div class="panel-heading"><div><h2>1. Download template</h2><p>Use these column names in the first row of your spreadsheet.</p></div></div><div class="d-flex flex-wrap gap-2"><a class="btn btn-outline-primary" href="import-template.php?type=<?=e($kind)?>"><i class="bi bi-download me-1"></i> Download <?=e($kind)?> CSV template</a><span class="small text-secondary align-self-center">Open in Excel, fill the rows, then save as .xlsx or .csv.</span></div><div class="small text-secondary mt-3">Expected columns: <?=e(implode(', ',$headers))?></div></section>
<section class="panel mb-3"><div class="panel-heading"><div><h2>2. Upload spreadsheet</h2><p>Supported formats: Excel .xlsx and .csv. Maximum 10 MB and 5,000 data rows per import.</p></div></div>
<?php if($errors):?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $er):?><li><?=e($er)?></li><?php endforeach?></ul></div><?php endif?>
<form method="post" enctype="multipart/form-data" class="d-flex flex-wrap gap-3 align-items-end"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="type" value="<?=e($kind)?>"><input type="hidden" name="mode" value="preview"><div><label class="form-label" for="spreadsheet">Choose Excel / CSV file</label><input class="form-control" type="file" name="spreadsheet" id="spreadsheet" accept=".xlsx,.csv" required></div><button class="btn btn-primary"><i class="bi bi-eye me-1"></i> Preview & validate</button></form></section>
<?php if($preview&&$preview['type']===$kind):$good=count(array_filter($preview['rows'],fn($r)=>!$r['_errors']));$bad=count($preview['rows'])-$good;?>
<section class="panel"><div class="panel-heading"><div><h2>3. Import preview</h2><p><?=e($preview['filename'])?> · <?=count($preview['rows'])?> data rows</p></div><div class="d-flex gap-2"><span class="badge text-bg-success"><?=$good?> valid</span><span class="badge text-bg-danger"><?=$bad?> with errors</span></div></div>
<div class="alert alert-info">Only valid rows will be imported. Existing records and duplicates are skipped. Imported assets are created as <strong>In Stock</strong> and are not assigned to employees.</div>
<div class="table-responsive" style="max-height:480px"><table class="table table-sm table-hover align-middle"><thead><tr><th>Excel row</th><th>Primary details</th><th>Validation</th></tr></thead><tbody><?php foreach($preview['rows'] as $r):?><tr><td><?=$r['_excel_row']?></td><td><?php if($kind==='assets'):?><strong><?=e($r['asset_tag'])?></strong><div class="small text-secondary"><?=e(($r['manufacturer']??'').' '.($r['model']??''))?> · S/N <?=e($r['serial_number']??'—')?></div><?php else:?><strong><?=e($r['full_name'])?></strong><div class="small text-secondary"><?=e($r['employee_id'])?> · <?=e($r['email']??'')?></div><?php endif?></td><td><?php if($r['_errors']):?><span class="text-danger"><?=e(implode(' ',$r['_errors']))?></span><?php else:?><span class="text-success"><i class="bi bi-check-circle me-1"></i>Ready to import</span><?php endif?></td></tr><?php endforeach?></tbody></table></div>
<?php if($good):?><form method="post" class="mt-3" onsubmit="return confirm('Import <?=$good?> valid rows? Existing records will not be overwritten.');"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="type" value="<?=e($kind)?>"><input type="hidden" name="mode" value="commit"><button class="btn btn-success"><i class="bi bi-database-check me-1"></i> Import <?=$good?> valid records</button></form><?php else:?><div class="alert alert-warning mb-0">Nothing is ready to import. Correct the spreadsheet and upload it again.</div><?php endif?></section><?php endif?>
<?php require __DIR__.'/../resources/views/layouts/footer.php';?>
