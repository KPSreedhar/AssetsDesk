# Step 3.3.2 — QR codes, barcodes and printable labels

## Features
- QR code generated from the asset's existing unique `qr_payload` (fallback: asset tag).
- Code 128 barcode generated from the asset tag.
- QR and barcode are rendered as SVG on demand, not stored as image files.
- Download QR/barcode SVG files.
- Print-friendly asset label with tag, model/serial, QR and barcode.
- Endpoints require the existing `assets.view` permission.

## Requirements
- PHP 8.2 or later.
- Composer installed on the XAMPP machine.
- Internet access during dependency installation only. After Composer has installed dependencies, QR/barcode generation runs locally.

## Installation
1. Back up your project folder. Keep your current `config/database.php` unchanged.
2. Extract this ZIP and merge the `IT-Asset-Manager-2.0` folder into `C:\xampp\htdocs\IT-Asset-Manager-2.0`.
3. Open Command Prompt and run:

   ```bat
   cd C:\xampp\htdocs\IT-Asset-Manager-2.0
   composer install
   ```

   This installs `endroid/qr-code` 5.x and `picqer/php-barcode-generator` 2.x, both compatible with PHP 8.2. Do not install Endroid 6.x because it requires a newer PHP version.
4. If Composer reports missing PHP extensions, enable the reported extensions in XAMPP's `php.ini`, restart Apache, and run `composer install` again.
5. Sign in and open any asset details page. The QR/barcode section appears near the top.

## Test
- [ ] QR image appears and can be scanned to read the asset payload (`ITAM:<tag>` for existing assets).
- [ ] Barcode image appears and a Code 128 scanner reads the asset tag.
- [ ] Download QR creates an SVG file.
- [ ] Download barcode creates an SVG file.
- [ ] Print label opens with QR and barcode visible; print preview contains the label without app navigation.
- [ ] IT Auditor can view codes; unauthenticated users and users without `assets.view` cannot access code endpoints.

## Notes
- No SQL migration is needed. The project already has a unique `qr_payload` column and current assets have a payload.
- This step does not yet make a phone scan navigate to the asset page. QR codes encode the existing stable payload. Scan-to-open lookup is Step 3.3.3.
- SVG is used for sharp printing and does not require PHP GD.
- QR and barcode images are generated dynamically and are not saved as files in the web root.
