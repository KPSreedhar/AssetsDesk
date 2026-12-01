<?php
require_once __DIR__.'/../app/Core/bootstrap.php';
require_auth();
if ((current_user()['role_name'] ?? '') !== 'Super Admin') { http_response_code(403); exit('Access denied.'); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed.'); }
verify_csrf();
$roleId=(int)($_POST['role_id']??0);
$roleStmt=$pdo->prepare('SELECT id,name FROM roles WHERE id=?');$roleStmt->execute([$roleId]);$role=$roleStmt->fetch(PDO::FETCH_ASSOC);
if(!$role){flash('danger','Role not found.');redirect('role-permissions.php');}
if($role['name']==='Super Admin'){flash('danger','Super Admin permissions are protected and cannot be changed.');redirect('role-permissions.php');}
$ids=$_POST['permissions']??[];if(!is_array($ids))$ids=[];$ids=array_values(array_unique(array_filter(array_map('intval',$ids),fn($v)=>$v>0)));
// Never allow a non-Super Admin role to manage users or roles, which would enable privilege escalation.
$protected=$pdo->query("SELECT id FROM permissions WHERE permission_key IN ('users.manage','roles.manage')")->fetchAll(PDO::FETCH_COLUMN);
$ids=array_values(array_diff($ids,array_map('intval',$protected)));
$valid=$pdo->query('SELECT id FROM permissions')->fetchAll(PDO::FETCH_COLUMN);$valid=array_map('intval',$valid);$ids=array_values(array_intersect($ids,$valid));
try{$pdo->beginTransaction();$beforeStmt=$pdo->prepare('SELECT p.permission_key FROM role_permissions rp JOIN permissions p ON p.id=rp.permission_id WHERE rp.role_id=? ORDER BY p.permission_key');$beforeStmt->execute([$roleId]);$before=$beforeStmt->fetchAll(PDO::FETCH_COLUMN);$pdo->prepare('DELETE FROM role_permissions WHERE role_id=?')->execute([$roleId]);$insert=$pdo->prepare('INSERT INTO role_permissions(role_id,permission_id) VALUES(?,?)');foreach($ids as $pid)$insert->execute([$roleId,$pid]);$afterStmt=$pdo->prepare('SELECT p.permission_key FROM role_permissions rp JOIN permissions p ON p.id=rp.permission_id WHERE rp.role_id=? ORDER BY p.permission_key');$afterStmt->execute([$roleId]);$after=$afterStmt->fetchAll(PDO::FETCH_COLUMN);$pdo->commit();audit($pdo,'PERMISSIONS_UPDATE','role',$roleId,'Updated permissions for role '.$role['name'],['permissions'=>$before],['permissions'=>$after],$role['name']);flash('success','Permissions updated for '.$role['name'].'. Changes take effect on the next request.');}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
redirect('role-permissions.php');
