# Step 3.9.2 Enhancement: Approved Purchase Order Cancellation

## Installation

1. Back up the project files and database.
2. Merge the updated project files into the existing IT Asset Manager 2.0 folder. Preserve `config/database.php` and the existing `vendor/` directory.
3. In phpMyAdmin, select the existing IT Asset Manager database.
4. Run `database/migrations/009_step3_9_2_purchase_order_cancellation.sql` once.
5. Sign in with an account that has the `procurement.manage` permission.

Do not import the full `database/schema.sql` into an existing database. Do not run this migration more than once.

## Cancellation workflow

- Only a PO with status `Approved` can be cancelled from its detail page.
- Cancellation requires a reason (maximum 500 characters). Additional remarks are optional (maximum 5,000 characters).
- The system records cancellation timestamp and the logged-in user.
- The original PO, vendor, item descriptions, quantities and pricing are retained. The PO status becomes `Cancelled` and the existing edit workflow no longer permits changes.
- The cancellation is written to the Activity Log as `purchase_order.cancelled`.
- Full cancellation is blocked if any item has a received quantity greater than zero. Partial cancellation/closure of remaining quantities is planned for Step 3.9.3.
- Cancellation is not reversible through the current interface.

## Test checklist

1. Create and approve a PO with no received quantities.
2. Open its details and select **Cancel PO**.
3. Submit without a reason and confirm browser/server validation prevents cancellation.
4. Enter a reason and optional remarks, then confirm cancellation.
5. Confirm status is `Cancelled`, cancellation details are visible, and item/pricing data remains unchanged.
6. Confirm the PO no longer offers Edit or Cancel PO.
7. Confirm the Activity Log contains the cancellation event and actor.
8. Confirm Draft, Pending, and already Cancelled POs do not offer the cancellation action.
9. If test data contains a PO with a received quantity, confirm the action rejects full cancellation.
