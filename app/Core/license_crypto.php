<?php
declare(strict_types=1);
/** AES-256-GCM encryption for software licence secrets. The key is stored outside public/. */
function software_license_key(): string {
    $configured = getenv('SOFTWARE_LICENSE_ENCRYPTION_KEY');
    if (is_string($configured) && $configured !== '') {
        $decoded = base64_decode($configured, true);
        if ($decoded === false || strlen($decoded) !== 32) {
            throw new RuntimeException('SOFTWARE_LICENSE_ENCRYPTION_KEY must be a base64-encoded 32-byte key.');
        }
        return $decoded;
    }
    $dir = dirname(__DIR__, 2) . '/storage/secure';
    if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) throw new RuntimeException('Unable to create secure key directory.');
    $path = $dir . '/software-license.key';
    if (!is_file($path)) {
        $key = random_bytes(32);
        $tmp = $path . '.' . bin2hex(random_bytes(5)) . '.tmp';
        if (file_put_contents($tmp, $key, LOCK_EX) !== 32 || !rename($tmp, $path)) { @unlink($tmp); throw new RuntimeException('Unable to initialise the software licence encryption key.'); }
        @chmod($path, 0600);
    }
    $key = file_get_contents($path);
    if ($key === false || strlen($key) !== 32) throw new RuntimeException('Software licence encryption key is missing or invalid. Restore storage/secure/software-license.key from backup.');
    return $key;
}
function software_license_encrypt(string $plain): string {
    $nonce = random_bytes(12); $tag = '';
    $cipher = openssl_encrypt($plain, 'aes-256-gcm', software_license_key(), OPENSSL_RAW_DATA, $nonce, $tag, 'ITAM-SOFTWARE-LICENSE-V1');
    if ($cipher === false) throw new RuntimeException('Unable to encrypt the licence key.');
    return 'v1:' . base64_encode($nonce . $tag . $cipher);
}
function software_license_decrypt(?string $stored): string {
    if (!$stored) return '';
    if (!str_starts_with($stored, 'v1:')) throw new RuntimeException('Unsupported encrypted licence-key format.');
    $raw = base64_decode(substr($stored, 3), true);
    if ($raw === false || strlen($raw) < 29) throw new RuntimeException('Encrypted licence-key data is invalid.');
    $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', software_license_key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16), 'ITAM-SOFTWARE-LICENSE-V1');
    if ($plain === false) throw new RuntimeException('Unable to decrypt the licence key. Check that the original encryption key is available.');
    return $plain;
}
