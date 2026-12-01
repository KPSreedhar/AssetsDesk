<?php
require_once __DIR__.'/../app/Core/bootstrap.php';
require_auth();
if ((current_user()['role_name'] ?? '') !== 'Super Admin') { http_response_code(403); $pageTitle='Access denied'; require __DIR__.'/../resources/views/403.php'; exit; }
$pageTitle='Role & permission management';
$roles=$pdo->query("SELECT id,name,description FROM roles ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
$permissions=$pdo->query("SELECT id,permission_key,description FROM permissions ORDER BY permission_key")->fetchAll(PDO::FETCH_ASSOC);
$assigned=[];$rows=$pdo->query('SELECT role_id,permission_id FROM role_permissions')->fetchAll(PDO::FETCH_ASSOC);foreach($rows as $row)$assigned[(int)$row['role_id']][(int)$row['permission_id']]=true;
$groups=['Workspace'=>['dashboard.view'],'Hardware'=>['assets.view','assets.manage','assets.delete','assets.deactivate'],'People & assignments'=>['employees.view','employees.manage','assignments.manage'],'Procurement'=>['procurement.manage'],'Operations'=>['maintenance.manage','software.manage'],'Reporting & governance'=>['reports.view','activity.view'],'Administration'=>['users.manage','roles.manage']];
require __DIR__.'/../resources/views/layouts/header.php';
?>
<div class="page-heading"><div><p class="eyebrow">GOVERNANCE & ACCESS</p><h1>Role & permission management</h1><p class="text-secondary mb-0">Control which modules each role can access. Changes apply on the next request.</p></div></div>
<div class="alert alert-info"><strong>Protected role:</strong> Super Admin always retains every permission. Its permissions cannot be changed here. Only a Super Admin can access this page.</div>
<?php foreach($roles as $role): $rid=(int)$role['id']; $isSuper=$role['name']==='Super Admin'; ?>
<section class="panel mb-4"><div class="panel-heading"><div><h2><?=e($role['name'])?></h2><p><?=e($role['description']??'Role permissions')?></p></div><span class="badge <?=$isSuper?'text-bg-primary':'text-bg-light'?>"><?=$isSuper?'Full system access':'Configurable role'?></span></div>
<?php if($isSuper): ?><p class="mb-0 text-secondary">All permissions are granted to this role automatically and cannot be revoked.</p><?php else: ?>
<form method="post" action="role-permissions-save.php"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="role_id" value="<?=$rid?>">
<?php foreach($groups as $group=>$keys): $groupPerms=array_values(array_filter($permissions,fn($p)=>in_array($p['permission_key'],$keys,true))); if(!$groupPerms)continue; ?><div class="mb-3"><h3 class="h6 mb-2"><?=e($group)?></h3><div class="row g-2"><?php foreach($groupPerms as $perm): $pid=(int)$perm['id']; ?><div class="col-md-6 col-xl-4"><label class="border rounded-3 p-3 d-flex gap-2 align-items-start h-100"><input class="form-check-input mt-1" type="checkbox" name="permissions[]" value="<?=$pid?>" <?=isset($assigned[$rid][$pid])?'checked':''?>><span><strong><?=e($perm['permission_key'])?></strong><small class="d-block text-secondary"><?=e($perm['description']??'')?></small></span></label></div><?php endforeach?></div></div><?php endforeach?>
<div class="d-flex justify-content-end"><button class="btn btn-primary"><i class="bi bi-shield-check me-1"></i> Save permissions</button></div></form><?php endif?></section><?php endforeach?>
<?php require __DIR__.'/../resources/views/layouts/footer.php';
