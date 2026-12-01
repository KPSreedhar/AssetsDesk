# Step 3.9.3: Goods Receiving Management

## Installation
1. Back up the application and database.
2. Merge the updated project files into the existing project. Preserve `config/database.php` and `vendor/`.
3. In phpMyAdmin, select the existing IT Asset Manager database.
4. Run `database/migrations/010_step3_9_3_goods_receiving.sql` once, after migrations 007, 008 and 009.
5. Sign in with a user that has `procurement.manage`.

Do not import the full `database/schema.sql` into an existing database. Do not run migration 010 more than once.

## Workflow
- Goods Receiving is a dedicated Operations menu item.
- Only Approved and Partially Received POs with outstanding quantities can receive goods.
- Each receipt has a generated GRN number, received date, delivery note, invoice details, remarks and receiving user.
- A receipt may cover selected PO lines and any quantity up to each line's outstanding balance.
- Lines can be received as non-asset goods or registered as assets.
- Asset-tracked receipts require a category and a unique serial number for every unit. Asset tags are generated automatically.
- Created assets are linked to the PO item and receipt item and populated with vendor, PO, purchase date/cost, invoice and optional location/warranty details. They enter the Asset Register as InStock / New.
- PO status becomes PartiallyReceived or Received as appropriate.
- If a PO has already been partially received and the vendor will not supply the balance, an administrator can close the remaining quantity with a mandatory reason. The status becomes PartiallyReceivedClosed; received goods and assets remain intact.
- Approved POs with zero receipts can still use the existing full-cancellation workflow.

## Test checklist
1. Open Goods Receiving and confirm only eligible POs appear.
2. Receive a partial quantity on one PO line.
3. Register tracked assets and enter a serial number for each unit.
4. Confirm generated asset tags, InStock status, vendor, PO and purchase cost in Asset Register.
5. Confirm receipt detail links to each created asset.
6. Receive the remaining quantities and confirm PO becomes Received.
7. Test a partially received PO and close its remaining balance with a reason.
8. Confirm PartiallyReceivedClosed prevents further receiving and preserves prior receipts/assets.
9. Try exceeding outstanding quantities and duplicate serial numbers; the server must reject the receipt.
10. Confirm receipt and asset creation events appear in Activity Log.
