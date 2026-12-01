<?php
declare(strict_types=1);
$autoload = __DIR__ . '/../vendor/autoload.php';

if (!is_file($autoload)) {
    http_response_code(503);
    exit('Composer dependencies are not installed.');
}

require_once $autoload;
require_once __DIR__ . '/../app/Core/bootstrap.php';

require_permission($pdo, 'assets.view');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$type = (string)($_GET['type'] ?? 'qr');
if ($id < 1 || !in_array($type, ['qr', 'barcode'], true)) {
    http_response_code(400); exit('Invalid code request.');
}
$stmt = $pdo->prepare('SELECT id, asset_tag, qr_payload FROM assets WHERE id=?');
$stmt->execute([$id]);
$asset = $stmt->fetch();
if (!$asset) { http_response_code(404); exit('Asset not found.'); }
$autoload = __DIR__ . '/../vendor/autoload.php';
if (!is_file($autoload)) { http_response_code(503); exit('QR/barcode libraries are not installed. Follow docs/STEP-3.3.2-INSTALLATION.md.'); }
require_once $autoload;

try {
    if ($type === 'qr') {
        $writer = new Endroid\QrCode\Writer\SvgWriter();
        $qr = Endroid\QrCode\Builder\Builder::create()
            ->writer($writer)
            ->data((string)($asset['qr_payload'] ?: $asset['asset_tag']))
            ->encoding(new Endroid\QrCode\Encoding\Encoding('UTF-8'))
            ->errorCorrectionLevel(Endroid\QrCode\ErrorCorrectionLevel::High)
            ->size(320)->margin(12)->build();
        $content = $qr->getString();
        $filename = preg_replace('/[^A-Za-z0-9_-]/', '_', $asset['asset_tag']) . '-QR.svg';
    } else {
        $generator = new Picqer\Barcode\BarcodeGeneratorSVG();
        $content = $generator->getBarcode((string)$asset['asset_tag'], $generator::TYPE_CODE_128, 2, 70);
        $filename = preg_replace('/[^A-Za-z0-9_-]/', '_', $asset['asset_tag']) . '-Barcode.svg';
    }
    header('Content-Type: image/svg+xml; charset=UTF-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, max-age=3600');
    if (($_GET['download'] ?? '') === '1') header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo $content;
} catch (Throwable $e) {
    error_log('[ITAM] Code generation failed: ' . $e->getMessage());
    http_response_code(500); exit('Unable to generate this code. Check the application log.');
}
