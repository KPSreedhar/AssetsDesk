<?php

declare(strict_types=1);
require_once __DIR__ . '/../app/Core/bootstrap.php';
$autoload = __DIR__ . '/../vendor/autoload.php';

if (!is_file($autoload)) {
    http_response_code(503);
    exit('Composer dependencies are not installed.');
}

require_once $autoload;
require_once __DIR__ . '/../app/Core/bootstrap.php';

require_permission($pdo, 'assets.view');


$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$stmt = $pdo->prepare('SELECT a.asset_tag,a.manufacturer,a.model,a.serial_number,a.hostname,c.name category_name FROM assets a LEFT JOIN asset_categories c ON c.id=a.category_id WHERE a.id=?');
$stmt->execute([$id]); $asset=$stmt->fetch();
if(!$asset){http_response_code(404);exit('Asset not found.');}
$pageTitle='Print asset label';
require __DIR__ . '/../resources/views/layouts/header.php';
?>
<div class="page-heading"><div><p class="eyebrow">ASSET IDENTIFICATION</p><h1>Print asset label</h1><p class="text-secondary mb-0">Print using a label printer or a regular printer with adhesive label sheets.</p></div><div class="d-flex gap-2"><a class="btn btn-outline-secondary" href="asset-view.php?id=<?=$id?>">Back to asset</a><button class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i> Print label</button></div></div>
<div class="asset-label-sheet"><div class="asset-label-card"><div class="asset-label-brand">IT ASSET MANAGER</div><div class="asset-label-title"><?=e($asset['asset_tag'])?></div><div class="asset-label-meta"><?=e(trim(($asset['manufacturer']??'').' '.($asset['model']??'')))?></div><?php if($asset['serial_number']):?><div class="asset-label-meta">S/N: <?=e($asset['serial_number'])?></div><?php endif?><div class="asset-label-codes"><div><img src="asset-code.php?id=<?=$id?>&type=qr" alt="QR code for <?=e($asset['asset_tag'])?>"><small>Scan asset tag</small></div><div class="asset-label-barcode"><img src="asset-code.php?id=<?=$id?>&type=barcode" alt="Barcode for <?=e($asset['asset_tag'])?>"><small><?=e($asset['asset_tag'])?></small></div></div></div></div>
<style>
.asset-label-sheet{background:#f1f3f7;padding:30px;display:flex;justify-content:center}.asset-label-card{width:440px;min-height:230px;background:#fff;color:#172033;border:1px solid #d7dce5;border-radius:10px;padding:18px;box-shadow:0 5px 20px #17203318}.asset-label-brand{font-size:9px;letter-spacing:2px;font-weight:800;color:#6557e8}.asset-label-title{font-size:22px;font-weight:800;margin-top:5px}.asset-label-meta{font-size:10px;color:#596579}.asset-label-codes{display:flex;align-items:center;justify-content:space-between;gap:18px;margin-top:12px}.asset-label-codes>div{display:flex;flex-direction:column;align-items:center}.asset-label-codes img{display:block;max-width:145px;height:105px;object-fit:contain}.asset-label-codes small{font-size:9px;color:#344054;margin-top:4px}.asset-label-barcode img{width:220px;max-width:220px;height:65px}
@media print{@page{size:auto;margin:8mm}body{background:#fff!important}.sidebar,.topbar,.page-heading,.app-footer{display:none!important}.main-content,.content-area,.app-shell{display:block!important;margin:0!important;padding:0!important;width:100%!important}.asset-label-sheet{padding:0;background:#fff}.asset-label-card{box-shadow:none;border:1px solid #999;border-radius:0;break-inside:avoid}}
</style>
<?php require __DIR__ . '/../resources/views/layouts/footer.php'; ?>
