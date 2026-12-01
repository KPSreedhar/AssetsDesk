<?php
declare(strict_types=1);
require_once __DIR__.'/../app/Core/bootstrap.php';
$type=(string)($_GET['type']??'assets');if(!in_array($type,['assets','employees'],true))$type='assets';
require_permission($pdo,$type==='assets'?'assets.manage':'employees.manage');
$headers=$type==='assets'?['asset_tag','category','serial_number','manufacturer','model','hostname','vendor','location','purchase_date','purchase_cost','salvage_value','useful_life_months','warranty_start','warranty_end','invoice_number','invoice_date','po_number','condition','notes']:['employee_id','full_name','email','microsoft_365_account','department','location','employment_type','employment_status','joining_date','exit_date','phone','notes'];
$examples=$type==='assets'?['DQS-LAP-001','Laptop','PF123ABC','Lenovo','ThinkPad L14 Gen 6','NBKIN001','Lenovo','Bangalore','2026-01-15','75000','0','48','2026-01-15','2029-01-14','INV-001','2026-01-15','PO-001','Good','Company laptop']:['DQS001','John Smith','john@example.com','john@example.com','IT','Bangalore','FullTime','Active','2026-01-15','','9876543210',''];
header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="itam-'.$type.'-import-template.csv"');
$out=fopen('php://output','w');fwrite($out,"\xEF\xBB\xBF");fputcsv($out,$headers);fputcsv($out,$examples);fclose($out);exit;
