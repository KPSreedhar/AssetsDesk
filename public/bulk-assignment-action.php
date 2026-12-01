<?php
declare(strict_types=1);
require_once __DIR__.'/../app/Core/bootstrap.php';
require_permission($pdo,'assignments.manage');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Method not allowed.');}
verify_csrf();
function bulkDate(string $value,string $label): DateTime {
 $d=DateTime::createFromFormat('Y-m-d\TH:i',$value);
 if(!$d||$d->format('Y-m-d\TH:i')!==$value||$d>new DateTime('+5 minutes'))throw new RuntimeException("Enter a valid {$label} date/time that is not in the future.");
 return $d;
}
try{
 $mode=(string)($_POST['action']??'assign');
 $remarks=trim((string)($_POST['remarks']??''));
 if(strlen($remarks)>5000)throw new RuntimeException('Remarks are too long.');
 $pdo->beginTransaction();
 if($mode==='assign' && isset($_POST['employee_identifiers'])){
  $employeeInputs=$_POST['employee_identifiers'];$assetInputs=$_POST['asset_identifiers']??[];
  if(!is_array($employeeInputs)||!is_array($assetInputs)||count($employeeInputs)!==count($assetInputs)||!count($employeeInputs)||count($employeeInputs)>100)throw new RuntimeException('Enter between 1 and 100 employee and asset pairs.');
  $condition=(string)($_POST['condition_out']??'Good');if(!in_array($condition,['New','Good','Fair','Poor'],true))throw new RuntimeException('Invalid handover condition.');
  $date=bulkDate((string)($_POST['assigned_at']??''),'handover');$ins=$pdo->prepare('INSERT INTO asset_assignments (asset_id,asset_tag_snapshot,serial_number_snapshot,employee_id,employee_code_snapshot,employee_name_snapshot,employee_email_snapshot,assigned_by,assigned_at,condition_out,assignment_notes) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
  $seenAssets=[];$done=[];
  foreach($employeeInputs as $i=>$employeeInput){
   $employeeKey=trim((string)$employeeInput);$assetKey=trim((string)$assetInputs[$i]);if($employeeKey===''||$assetKey==='')throw new RuntimeException('Every row must contain an employee identifier and an asset identifier.');
   $es=$pdo->prepare('SELECT * FROM employees WHERE LOWER(employee_code)=LOWER(?) OR LOWER(email)=LOWER(?) FOR UPDATE');$es->execute([$employeeKey,$employeeKey]);$employeeRows=$es->fetchAll();if(count($employeeRows)!==1)throw new RuntimeException("Employee identifier '{$employeeKey}' was not found or is ambiguous. Use Employee ID or email.");$employee=$employeeRows[0];if($employee['employment_status']!=='Active')throw new RuntimeException("{$employee['full_name']} is not Active and cannot receive an asset.");
   $as=$pdo->prepare('SELECT * FROM assets WHERE LOWER(asset_tag)=LOWER(?) OR LOWER(serial_number)=LOWER(?) FOR UPDATE');$as->execute([$assetKey,$assetKey]);$assetRows=$as->fetchAll();if(count($assetRows)!==1)throw new RuntimeException("Asset identifier '{$assetKey}' was not found or is ambiguous. Use Asset Tag or serial number.");$asset=$assetRows[0];$id=(int)$asset['id'];if(isset($seenAssets[$id]))throw new RuntimeException("{$asset['asset_tag']} appears more than once in this batch.");$seenAssets[$id]=true;
   if(!(int)$asset['is_active']||$asset['status']!=='InStock')throw new RuntimeException("{$asset['asset_tag']} is not an active In Stock asset.");
   $os=$pdo->prepare('SELECT id FROM asset_assignments WHERE asset_id=? AND returned_at IS NULL LIMIT 1 FOR UPDATE');$os->execute([$id]);if($os->fetch())throw new RuntimeException("{$asset['asset_tag']} already has an open assignment.");
   $ins->execute([$id,$asset['asset_tag'],$asset['serial_number'],$employee['id'],$employee['employee_code'],$employee['full_name'],$employee['email'],current_user()['id'],$date->format('Y-m-d H:i:s'),$condition,$remarks?:null]);$assignmentId=(int)$pdo->lastInsertId();
   $pdo->prepare("UPDATE assets SET status='Assigned',condition_status=? WHERE id=?")->execute([$condition,$id]);
   audit($pdo,'ASSET_ASSIGNED','asset',$id,'Bulk assigned '.$asset['asset_tag'].' to '.$employee['full_name'],['status'=>$asset['status']],['status'=>'Assigned','condition_status'=>$condition],$asset['asset_tag']);
   audit($pdo,'ASSET_ASSIGNMENT_CREATED','asset_assignment',$assignmentId,'Bulk assignment to '.$employee['full_name'].' | '.$employee['employee_code'].' | '.($employee['email']?:'No email'),null,['asset_tag'=>$asset['asset_tag'],'serial_number'=>$asset['serial_number'],'employee_code'=>$employee['employee_code'],'employee_name'=>$employee['full_name'],'employee_email'=>$employee['email'],'assigned_at'=>$date->format('Y-m-d H:i:s'),'processed_by'=>current_user()['full_name'],'condition_out'=>$condition,'remarks'=>$remarks],$asset['asset_tag']);$done[]=['asset_tag'=>$asset['asset_tag'],'employee_id'=>$employee['employee_code'],'employee_email'=>$employee['email']];
  }
  audit($pdo,'ASSET_BULK_ASSIGNED','assignment_batch',null,'Bulk assigned '.count($done).' employee/asset pairs',null,['assignments'=>$done,'processed_by'=>current_user()['full_name']]);$pdo->commit();flash('success',count($done).' asset assignment(s) completed successfully.');
 }elseif($mode==='assign'){
  $ids=$_POST['asset_ids']??[];$employeeId=filter_var($_POST['employee_id']??null,FILTER_VALIDATE_INT)?:0;
  if(!is_array($ids)||!$ids||count($ids)>100)throw new RuntimeException('Select between 1 and 100 assets.');
  $ids=array_values(array_unique(array_map('intval',$ids)));if(in_array(0,$ids,true))throw new RuntimeException('Invalid asset selection.');
  $condition=(string)($_POST['condition_out']??'Good');if(!in_array($condition,['New','Good','Fair','Poor'],true))throw new RuntimeException('Invalid handover condition.');
  $date=bulkDate((string)($_POST['assigned_at']??''),'handover');
  $es=$pdo->prepare('SELECT * FROM employees WHERE id=? FOR UPDATE');$es->execute([$employeeId]);$employee=$es->fetch();
  if(!$employee||$employee['employment_status']!=='Active')throw new RuntimeException('Select a valid Active employee.');
  $serials=is_array($_POST['serials']??null)?$_POST['serials']:[];
  $ins=$pdo->prepare('INSERT INTO asset_assignments (asset_id,asset_tag_snapshot,serial_number_snapshot,employee_id,employee_code_snapshot,employee_name_snapshot,employee_email_snapshot,assigned_by,assigned_at,condition_out,assignment_notes) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
  $updated=[];
  foreach($ids as $id){
   $as=$pdo->prepare('SELECT * FROM assets WHERE id=? FOR UPDATE');$as->execute([$id]);$asset=$as->fetch();
   if(!$asset)throw new RuntimeException("Asset ID {$id} was not found.");
   if(!(int)$asset['is_active']||$asset['status']!=='InStock')throw new RuntimeException("{$asset['asset_tag']} is no longer an active In Stock asset.");
   $os=$pdo->prepare('SELECT id FROM asset_assignments WHERE asset_id=? AND returned_at IS NULL LIMIT 1 FOR UPDATE');$os->execute([$id]);if($os->fetch())throw new RuntimeException("{$asset['asset_tag']} already has an open assignment.");
   $serial=trim((string)($serials[$id]??''));
   if($asset['serial_number']!==null&&trim($asset['serial_number'])!==''&&!hash_equals((string)$asset['serial_number'],$serial))throw new RuntimeException("Serial number confirmation failed for {$asset['asset_tag']}.");
   $ins->execute([$id,$asset['asset_tag'],$asset['serial_number'],$employeeId,$employee['employee_code'],$employee['full_name'],$employee['email'],current_user()['id'],$date->format('Y-m-d H:i:s'),$condition,$remarks?:null]);
   $assignmentId=(int)$pdo->lastInsertId();
   $pdo->prepare("UPDATE assets SET status='Assigned',condition_status=? WHERE id=?")->execute([$condition,$id]);
   audit($pdo,'ASSET_ASSIGNED','asset',$id,'Bulk assigned '.$asset['asset_tag'].' to '.$employee['full_name'],['status'=>$asset['status']],['status'=>'Assigned','condition_status'=>$condition],$asset['asset_tag']);
   audit($pdo,'ASSET_ASSIGNMENT_CREATED','asset_assignment',$assignmentId,'Bulk assignment to '.$employee['full_name'].' | '.$employee['employee_code'].' | '.($employee['email']?:'No email'),null,['asset_tag'=>$asset['asset_tag'],'serial_number'=>$asset['serial_number'],'employee_code'=>$employee['employee_code'],'employee_name'=>$employee['full_name'],'employee_email'=>$employee['email'],'assigned_at'=>$date->format('Y-m-d H:i:s'),'processed_by'=>current_user()['full_name'],'condition_out'=>$condition,'remarks'=>$remarks],$asset['asset_tag']);
   $updated[]=$asset['asset_tag'];
  }
  audit($pdo,'ASSET_BULK_ASSIGNED','assignment_batch',null,'Bulk assigned '.count($updated).' assets to '.$employee['full_name'],null,['asset_tags'=>$updated,'employee_code'=>$employee['employee_code'],'employee_email'=>$employee['email'],'processed_by'=>current_user()['full_name']]);
  $pdo->commit();flash('success',count($updated).' asset(s) assigned successfully to '.$employee['full_name'].'.');
 }elseif($mode==='return'){
  $ids=$_POST['assignment_ids']??[];if(!is_array($ids)||!$ids||count($ids)>100)throw new RuntimeException('Select between 1 and 100 assignments.');
  $ids=array_values(array_unique(array_map('intval',$ids)));if(in_array(0,$ids,true))throw new RuntimeException('Invalid assignment selection.');
  $condition=(string)($_POST['condition_in']??'');if(!in_array($condition,['New','Good','Fair','Poor'],true))throw new RuntimeException('Invalid return condition.');
  $date=bulkDate((string)($_POST['returned_at']??''),'return');
  $find=$pdo->prepare('SELECT aa.*,a.asset_tag,a.serial_number,a.status asset_status,a.is_active,e.full_name current_employee FROM asset_assignments aa JOIN assets a ON a.id=aa.asset_id JOIN employees e ON e.id=aa.employee_id WHERE aa.id=? FOR UPDATE');
  $updated=[];
  foreach($ids as $id){
   $find->execute([$id]);$row=$find->fetch();if(!$row||$row['returned_at']!==null)throw new RuntimeException("Assignment #{$id} is missing or has already been returned.");
   if($date->format('Y-m-d H:i:s')<$row['assigned_at'])throw new RuntimeException("Return date for {$row['asset_tag']} is earlier than its handover date.");
   $pdo->prepare('UPDATE asset_assignments SET returned_at=?,returned_to=?,condition_in=?,return_notes=? WHERE id=? AND returned_at IS NULL')->execute([$date->format('Y-m-d H:i:s'),current_user()['id'],$condition,$remarks?:null,$id]);
   $next=(int)$row['is_active']===1?'InStock':$row['asset_status'];
   $pdo->prepare('UPDATE assets SET status=?,condition_status=? WHERE id=?')->execute([$next,$condition,$row['asset_id']]);
   audit($pdo,'ASSET_RETURNED','asset',(int)$row['asset_id'],'Bulk returned '.$row['asset_tag'].' from '.$row['current_employee'],['status'=>$row['asset_status']],['status'=>$next,'condition_status'=>$condition],$row['asset_tag']);
   audit($pdo,'ASSET_ASSIGNMENT_RETURNED','asset_assignment',$id,'Bulk return from '.$row['current_employee'],null,['asset_tag'=>$row['asset_tag'],'serial_number'=>$row['serial_number_snapshot']??$row['serial_number'],'employee_code'=>$row['employee_code_snapshot'],'employee_name'=>$row['employee_name_snapshot'],'employee_email'=>$row['employee_email_snapshot'],'returned_at'=>$date->format('Y-m-d H:i:s'),'processed_by'=>current_user()['full_name'],'condition_in'=>$condition,'remarks'=>$remarks],$row['asset_tag']);
   $updated[]=$row['asset_tag'];
  }
  audit($pdo,'ASSET_BULK_RETURNED','assignment_batch',null,'Bulk returned '.count($updated).' assets',null,['asset_tags'=>$updated,'processed_by'=>current_user()['full_name']]);
  $pdo->commit();flash('success',count($updated).' asset(s) returned successfully.');
 }else{throw new RuntimeException('Unknown bulk operation.');}
 redirect('assignments.php');
}catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();flash('danger',$ex instanceof RuntimeException?$ex->getMessage():'Bulk operation failed. No changes were saved. Check the application log.');if(!$ex instanceof RuntimeException)error_log('[ITAM] Bulk assignment/return failed: '.$ex->getMessage());redirect('bulk-assignments.php');}
