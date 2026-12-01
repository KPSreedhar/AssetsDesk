# Step 3.12.2–3.12.6: Software Licence Management

This combined delivery adds secure licence-key storage, employee/device allocation, release history, renewal history, expiry watch and licence dashboard summaries.

## Existing database upgrade

For an existing Step 3.12.1 installation, take a database backup and run once:

`database/migrations/012_step3_12_2_3_4_5_6_software_license_management.sql`

The migration adds software version/edition fields, allocation device/release metadata, and the `software_license_renewals` history table. Fresh installations should use the updated `database/schema.sql` instead of running this migration separately.

## Secure key storage

- Licence secrets are encrypted with AES-256-GCM before being written to `software_licenses.license_key_encrypted`.
- The encryption key is generated locally at `storage/secure/software-license.key`, outside `public/`.
- The application never displays the decrypted key. Users can replace or remove it.
- Back up `storage/secure/software-license.key` separately and restrict filesystem access. If this key is lost, previously stored licence secrets cannot be decrypted.
- An optional `SOFTWARE_LICENSE_ENCRYPTION_KEY` environment variable can override the local key file. It must be a base64-encoded 32-byte key. Keep it outside source control.
- PHP OpenSSL must be enabled.

## Features

1. Licence details include version and edition.
2. Secure encrypted licence-key storage, replacement and removal.
3. Allocation to active employees, optionally linked to a device.
4. Seat-capacity enforcement and duplicate active-allocation prevention.
5. Release with mandatory reason, releaser and timestamp.
6. Complete allocation history, including current and released assignments.
7. Renewal history with old/new expiry, date, cost, vendor, reference and notes.
8. Renewal updates the current expiry and reactivates a non-cancelled licence.
9. Dashboard summaries for purchased, allocated and available seats, expired records and records expiring within 30 days.
10. Expiry watch lists overdue and next-60-day licences.
11. Activity-log events for key actions, allocations, releases and renewals. Secret values are never included in audit data.

## Test checklist

- Open Software Licences and confirm summary cards and expiry watch load.
- Open a licence, save a key, reload and confirm only a stored/not-stored indicator is shown.
- Allocate a seat to an active employee, optionally selecting a device.
- Attempt to exceed purchased seats and allocate the same licence twice to one employee; both should be blocked.
- Release an allocation with a reason and confirm the seat becomes available and history remains visible.
- Record a renewal and confirm old/new expiry dates appear in renewal history and the register reflects the new expiry.
- Confirm cancelled/expired licences cannot receive new allocations.
- Confirm existing asset, employee, vendor, procurement and maintenance modules continue to work.
