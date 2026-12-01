# Step 3.12.1 - Software Licence Register checks

- [ ] Software licence register opens for users with `software.manage`.
- [ ] Users without `software.manage` receive access denied.
- [ ] Create requires a software name and valid positive seat count.
- [ ] Vendor is optional; inactive vendors cannot be newly selected.
- [ ] Licence type and status accept only supported values.
- [ ] Purchase cost cannot be negative or non-numeric.
- [ ] Expiry date cannot precede purchase date.
- [ ] Create and edit persist all supported fields.
- [ ] Search and status filters work.
- [ ] Allocated seats count only non-revoked allocations.
- [ ] Available seats cannot display as a negative number.
- [ ] Seat count cannot be reduced below active allocation count.
- [ ] Past expiry date on an Active record is shown as expired in the list.
- [ ] Create/update actions are written to the activity log.
- [ ] CSRF validation rejects missing/invalid tokens.
