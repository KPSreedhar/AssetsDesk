<?php require_once __DIR__.'/../app/Core/bootstrap.php'; if(current_user()) redirect('dashboard.php'); redirect('login.php');
