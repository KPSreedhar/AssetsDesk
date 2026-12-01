# Step 3.12.2–3.12.6 checks

- PHP syntax validation: all application PHP files pass `php -l`.
- AES-256-GCM encryption/decryption round-trip tested in PHP CLI.
- Encrypted payload uses a fresh 12-byte nonce and 16-byte authentication tag per write.
- Licence secret is not rendered in page HTML or included in activity-log payloads.
- Database-backed workflow checks (migration, seat-capacity locking, employee allocation/release, renewal persistence) must be completed in the user's XAMPP database after applying migration 012.
