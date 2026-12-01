<?php
require_once __DIR__.'/../app/Core/bootstrap.php';
if (current_user()) redirect('dashboard.php');
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $identity=trim((string)($_POST['identity']??''));
 $password=(string)($_POST['password']??'');
 $ip=substr($_SERVER['REMOTE_ADDR']??'unknown',0,45);
 $count=$pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE identity_value=? AND ip_address=? AND was_successful=0 AND attempted_at >= (NOW() - INTERVAL 15 MINUTE)");
 $count->execute([$identity,$ip]);
 if((int)$count->fetchColumn()>=5){
  $error='Too many unsuccessful attempts. Please wait 15 minutes before trying again.';
 } else {
  $s=$pdo->prepare('SELECT u.id,u.full_name,u.username,u.email,u.password_hash,u.role_id,u.is_active,r.name role_name FROM users u JOIN roles r ON r.id=u.role_id WHERE u.username=? OR u.email=? LIMIT 1');
  $s->execute([$identity,$identity]);$u=$s->fetch();
  $valid=$u && (int)$u['is_active']===1 && password_verify($password,$u['password_hash']);
  $attempt=$pdo->prepare('INSERT INTO login_attempts(identity_value,ip_address,was_successful) VALUES(?,?,?)');
  $attempt->execute([$identity,$ip,$valid?1:0]);
  if($valid){
   if(password_needs_rehash($u['password_hash'],PASSWORD_DEFAULT)){$pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($password,PASSWORD_DEFAULT),$u['id']]);}
   session_regenerate_id(true);unset($u['password_hash']);$_SESSION['user']=$u;$_SESSION['last_activity']=time();
   $pdo->prepare('UPDATE users SET last_login_at=NOW() WHERE id=?')->execute([$u['id']]);
   audit($pdo,'LOGIN','user',(int)$u['id'],'User signed in',null,['username'=>$u['username']],$u['full_name']);
   redirect('dashboard.php');
  } else {$error='Invalid username/email or password.';usleep(250000);}
 }
}
$flash=consume_flash();
?><!doctype html><html lang="en" data-theme="light"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sign in | IT Asset Manager 2.0</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link href="assets/css/app.css" rel="stylesheet"><script>(function(){const t=localStorage.getItem('itam-theme');const d=matchMedia('(prefers-color-scheme: dark)').matches;document.documentElement.dataset.theme=t||(d?'dark':'light')})()</script></head><body class="login-page"><header class="login-top"><a class="brand" href="login.php"><span class="brand-mark">IT</span><span>Asset<span class="brand-light">Desk</span><small>IT OPERATIONS</small></span></a><button class="theme-toggle" type="button" data-theme-toggle><span data-theme-icon>☾</span><span data-theme-label>Dark mode</span></button></header><main class="login-layout"><section class="login-intro"><span class="login-kicker"><i class="bi bi-shield-check"></i> IT OPERATIONS WORKSPACE</span><h1>Manage your IT assets.<br><em>Stay in control.</em></h1><p>A clearer workspace for hardware, assignments and everyday IT operations. Sign in to continue.</p><div class="login-benefits"><div><i class="bi bi-check-circle-fill"></i> Centralized asset visibility</div><div><i class="bi bi-check-circle-fill"></i> Accountable activity history</div><div><i class="bi bi-check-circle-fill"></i> Role-based administrator access</div></div></section><section class="login-card"><div class="card-kicker">WELCOME BACK</div><h2>Sign in to your account</h2><p class="login-subtitle">Use your administrator username or email.</p><?php if($flash):?><div class="alert alert-<?=e($flash['type'])?>"><?=e($flash['message'])?></div><?php endif?><?php if($error):?><div class="alert alert-danger"><?=e($error)?></div><?php endif?><form method="post" autocomplete="on"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><label for="identity">Username or email</label><input class="form-control" id="identity" name="identity" value="<?=e($_POST['identity']??'')?>" required autofocus autocomplete="username" maxlength="190" placeholder="Enter username or email"><label for="password">Password</label><input class="form-control" id="password" type="password" name="password" required autocomplete="current-password" placeholder="Enter your password"><button class="btn btn-primary w-100 sign-in-btn" type="submit">Sign in <i class="bi bi-arrow-right"></i></button></form><div class="login-secure"><i class="bi bi-shield-lock"></i> Secure administrator access</div></section></main><footer class="login-footer">IT Asset Manager 2.0 <span>·</span> Internal IT workspace</footer><script src="assets/js/theme.js"></script></body></html>
