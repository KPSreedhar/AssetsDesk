# Step 3.3.1 hotfix: block deactivation of assigned assets

## What this fixes
The previous lifecycle action checked only for an open row in `asset_assignments`. The current asset form also allows an administrator to set an asset status to `Assigned` without creating an assignment row yet. Such an asset could therefore be deactivated accidentally.

The updated check blocks deactivation when either:
- `assets.status` is `Assigned` (case-insensitive), or
- an open assignment exists in `asset_assignments` (`returned_at IS NULL`).

No database migration is required. No database records or credentials are changed.

## Install
1. Back up `C:\xampp\htdocs\IT-Asset-Manager-2.0\public\asset-lifecycle-action.php`.
2. Extract this ZIP.
3. Copy the included `IT-Asset-Manager-2.0\public\asset-lifecycle-action.php` into the same folder in your project, replacing the existing file.
4. Keep your existing `config\database.php` unchanged.

## Test
1. Open an asset whose Status is `Assigned` but which has no open assignment row. Try to deactivate it. The action must be blocked with a message asking you to return it and update its status.
2. Open an asset with an open assignment row and a non-Assigned status. Deactivation must still be blocked.
3. Open an unassigned asset with a status such as `InStock`. Deactivation with a reason should work.
4. Confirm the activity log records successful deactivation only.

If a device has physically been returned, first change its status to the appropriate non-assigned status. The future assignment workflow should automate this synchronization.
