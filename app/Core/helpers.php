<?php
declare(strict_types=1);
function e(mixed $value): string { return htmlspecialchars((string)($value ?? ''),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function redirect(string $path): never { header('Location: '.$path); exit; }
function csrf_token(): string { if(empty($_SESSION['_csrf'])) $_SESSION['_csrf']=bin2hex(random_bytes(32)); return $_SESSION['_csrf']; }
function verify_csrf(): void { $token=$_POST['_csrf']??''; if(!is_string($token)||!hash_equals($_SESSION['_csrf']??'', $token)){http_response_code(419);exit('Your session expired. Refresh and try again.');} }
function current_user(): ?array { return $_SESSION['user']??null; }
function require_auth(): void { if(!current_user()) { flash('warning','Please sign in to continue.'); redirect('login.php'); } }
function can(PDO $pdo,string $permission): bool {
 $u=current_user(); if(!$u)return false;
 $s=$pdo->prepare('SELECT 1 FROM role_permissions rp JOIN permissions p ON p.id=rp.permission_id WHERE rp.role_id=? AND p.permission_key=? LIMIT 1');
 $s->execute([$u['role_id'],$permission]); return (bool)$s->fetchColumn();
}
function require_permission(PDO $pdo,string $permission): void { require_auth(); if(!can($pdo,$permission)){http_response_code(403); $pageTitle='Access denied'; require dirname(__DIR__,2).'/resources/views/403.php'; exit;} }
function flash(string $type,string $message): void { $_SESSION['_flash']=['type'=>$type,'message'=>$message]; }
function consume_flash(): ?array { $f=$_SESSION['_flash']??null; unset($_SESSION['_flash']); return $f; }
function audit(PDO $pdo,string $event,string $entity,?int $entityId,string $summary,?array $before=null,?array $after=null,?string $label=null): void {
 $changed=[]; if($before!==null && $after!==null){foreach(array_unique(array_merge(array_keys($before),array_keys($after))) as $k){if(($before[$k]??null)!==($after[$k]??null))$changed[]=$k;}}
 $s=$pdo->prepare('INSERT INTO activity_logs(user_id,event_type,entity_type,entity_id,entity_label,action_summary,before_data,after_data,changed_fields,ip_address,user_agent) VALUES(?,?,?,?,?,?,?,?,?,?,?)');
 $s->execute([current_user()['id']??null,$event,$entity,$entityId,$label,$summary,$before?json_encode($before,JSON_THROW_ON_ERROR):null,$after?json_encode($after,JSON_THROW_ON_ERROR):null,$changed?json_encode($changed):null,substr($_SERVER['REMOTE_ADDR']??'',0,45),substr($_SERVER['HTTP_USER_AGENT']??'',0,500)]);
}
function money(mixed $n): string { return '₹'.number_format((float)$n,2); }
function depreciation(array $a,?DateTimeImmutable $asOf=null): array {
 $cost=(float)($a['purchase_cost']??0);$salvage=(float)($a['salvage_value']??0);$life=max(1,(int)($a['useful_life_months']??48));
 if(empty($a['purchase_date'])||$cost<=0)return ['depreciation'=>0.0,'book_value'=>$cost,'percent'=>0.0];
 $start=new DateTimeImmutable($a['purchase_date']);$end=$asOf??new DateTimeImmutable('today');$months=max(0,((int)$start->diff($end)->y*12)+(int)$start->diff($end)->m);
 $dep=min(max(0,$cost-$salvage),($cost-$salvage)*min($months,$life)/$life);$book=max($salvage,$cost-$dep);
 return ['depreciation'=>$dep,'book_value'=>$book,'percent'=>$cost>0?($dep/$cost)*100:0.0];
}
