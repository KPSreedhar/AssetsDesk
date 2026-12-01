<?php
// Run from project root: php bin/create-admin.php
require_once __DIR__.'/../config/database.php';
if(PHP_SAPI!=='cli'){http_response_code(403);exit("CLI only\n");}
$name=trim(readline('Full name: '));$username=trim(readline('Username: '));$email=trim(readline('Email (optional): '));$password=readline('Password (min 12 characters): ');
if(!$name||!preg_match('/^[A-Za-z0-9_.-]{3,80}$/',$username)||strlen($password)<12){fwrite(STDERR,"Invalid input. Username must be 3-80 safe characters and password at least 12 characters.\n");exit(1);}
$role=$pdo->query("SELECT id FROM roles WHERE name='Super Admin'")->fetchColumn();$s=$pdo->prepare('INSERT INTO users(role_id,full_name,username,email,password_hash) VALUES(?,?,?,?,?)');$s->execute([$role,$name,$username,$email?:null,password_hash($password,PASSWORD_DEFAULT)]);echo "Administrator created. Sign in through the web app.\n";
