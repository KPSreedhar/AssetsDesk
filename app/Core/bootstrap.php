<?php
declare(strict_types=1);
date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'Asia/Kolkata');
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_name('itam_session');
session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$isHttps,'httponly'=>true,'samesite'=>'Lax']);
ini_set('session.use_strict_mode', '1');
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once dirname(__DIR__,2).'/config/database.php';
require_once __DIR__.'/helpers.php';

// Enforce a 30-minute idle timeout for authenticated sessions.
if (isset($_SESSION['user'], $_SESSION['last_activity'])) {
    if (time() - (int)$_SESSION['last_activity'] > 1800) {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time()-42000, $p['path'], '', (bool)$p['secure'], (bool)$p['httponly']);
        }
        session_destroy();
        session_start();
        flash('warning', 'Your session expired after 30 minutes of inactivity. Please sign in again.');
    } else {
        $_SESSION['last_activity'] = time();
    }
}

// Refresh the authenticated account from the database on every request.
// This makes deactivation and role changes take effect without waiting for session expiry.
if (isset($_SESSION['user']['id'])) {
    $account = $pdo->prepare('SELECT u.id,u.full_name,u.username,u.email,u.role_id,u.is_active,r.name role_name FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=? LIMIT 1');
    $account->execute([(int)$_SESSION['user']['id']]);
    $freshUser = $account->fetch(PDO::FETCH_ASSOC);
    if (!$freshUser || (int)$freshUser['is_active'] !== 1) {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time()-42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        session_start();
        flash('warning', 'Your account is inactive or no longer available. Please contact a Super Admin.');
    } else {
        unset($freshUser['is_active']);
        $_SESSION['user'] = $freshUser;
    }
}
