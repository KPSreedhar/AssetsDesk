# Step 3.9.2 – Purchase Order Management

Adds a dedicated Purchase Orders section beside Vendors in Operations.

## Included
- Purchase order register with search by PO number/vendor and status filters.
- Create, edit (Draft/Pending only), and view purchase orders.
- Unique PO numbers generated as `PO-YYYY-00001`.
- Active vendor selection, with an existing inactive vendor retained when editing its order.
- Multiple order lines with optional asset category, description, quantity, unit price, and item-level tax percentage.
- Server-side subtotal, tax, and total calculations; browser totals are only a preview.
- Statuses supported at this stage: Draft, Pending, Approved, Cancelled. PartiallyReceived and Received remain reserved for the receiving workflow.
- CSRF validation, permission enforcement, transaction handling, and activity audit entries.

## Database migration
Apply `database/migrations/008_step3_9_2_purchase_order_management.sql` once to add `tax_rate` to `purchase_order_items`. Do not re-import the full schema into an existing database.

## Scope boundary
Creating or approving a PO does not create or update assets. Goods receipt, received quantity updates, serial-number capture, and asset-register creation are Step 3.9.3.


## Approved PO cancellation enhancement

See [STEP-3.9.2-APPROVED-PO-CANCELLATION.md](STEP-3.9.2-APPROVED-PO-CANCELLATION.md) for the migration, workflow, safeguards and test checklist. Apply migration `009_step3_9_2_purchase_order_cancellation.sql` once to an existing database.
