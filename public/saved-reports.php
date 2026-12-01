<?php
declare(strict_types=1);
require_once __DIR__.'/../app/Core/bootstrap.php';
require_permission($pdo,'reports.view');
$userId=(int)current_user()['id'];
$targets=['assets'=>'asset-reports.php','employees'=>'employee-assignment-reports.php','assignments'=>'employee-assignment-reports.php','procurement'=>'procurement-reports.php','maintenance'=>'maintenance-reports.php','software'=>'software-license-reports.php','financial'=>'financial-reports.php'];
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$action=(string)($_POST['action']??'');
 if($action==='save'){
  $key=(string)($_POST['report_key']??'');$name=trim((string)($_POST['report_name']??''));$raw=(string)($_POST['filters_json']??'{}');$filters=json_decode($raw,true);
  if(!isset($targets[$key])||!is_array($filters)||strlen($raw)>8000){flash('danger','The report filters could not be saved. Please try again.');redirect('reports.php');}
  foreach($filters as $k=>$v){if(!is_string($k)||!is_scalar($v)){unset($filters[$k]);}}
  $name=mb_substr($name!==''?$name:ucfirst($key).' report',0,120);
  $stmt=$pdo->prepare('INSERT INTO saved_reports(user_id,report_key,report_name,filters_json) VALUES(?,?,?,?)');$stmt->execute([$userId,$key,$name,json_encode($filters,JSON_UNESCAPED_SLASHES)]);
  audit($pdo,'create','saved_report',(int)$pdo->lastInsertId(),'Saved report filters',null,['report_key'=>$key,'report_name'=>$name],$name);flash('success','Report filters saved.');redirect('saved-reports.php');
 }
 if($action==='delete'){$id=(int)($_POST['id']??0);$stmt=$pdo->prepare('DELETE FROM saved_reports WHERE id=? AND user_id=?');$stmt->execute([$id,$userId]);flash('success','Saved report deleted.');redirect('saved-reports.php');}
}
$pageTitle='Saved reports';$stmt=$pdo->prepare('SELECT id,report_key,report_name,filters_json,created_at FROM saved_reports WHERE user_id=? ORDER BY created_at DESC,id DESC');$stmt->execute([$userId]);$saved=$stmt->fetchAll();
require __DIR__.'/../resources/views/layouts/header.php';
?>
<div class="page-heading"><div><p class="eyebrow">REPORTING / PERSONAL WORKSPACE</p><h1>Saved reports & filters</h1><p class="text-secondary mb-0">Keep frequently used report filters and reopen them whenever needed.</p></div><a class="btn btn-outline-primary" href="reports.php"><i class="bi bi-bar-chart me-1"></i>Reports dashboard</a></div>
<section class="panel"><div class="panel-heading"><div><h2>My saved reports</h2><p>Saved configurations belong to your user account and are not shared with other users.</p></div><span class="badge text-bg-light"><?=count($saved)?> saved</span></div><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Report</th><th>Filters</th><th>Saved on</th><th class="text-end">Actions</th></tr></thead><tbody><?php if(!$saved):?><tr><td colspan="4"><div class="empty-state">No saved reports yet. Open a report, apply filters and choose “Save current filters”.</div></td></tr><?php else:foreach($saved as $r):$filters=json_decode((string)$r['filters_json'],true)?:[];$url=$targets[$r['report_key']]??'reports.php';?><tr><td><strong><?=e($r['report_name'])?></strong><div class="small text-secondary"><?=e(ucfirst($r['report_key']))?></div></td><td><span class="small text-secondary"><?=e(implode(' · ',array_map(static fn($k,$v)=>$k.': '.(string)$v,array_keys($filters),array_values($filters)))?:'No filters')?></span></td><td><?=e(date('d M Y H:i',strtotime($r['created_at'])))?></td><td class="text-end"><div class="d-inline-flex gap-2"><a class="btn btn-sm btn-primary" href="<?=e($url.'?'.http_build_query($filters))?>">Open</a><form method="post" onsubmit="return confirm('Delete this saved report?')"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form></div></td></tr><?php endforeach;endif?></tbody></table></div></section>
<?php require __DIR__.'/../resources/views/layouts/footer.php';?>
