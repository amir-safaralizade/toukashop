# Cart separation

The storefront now edits `carts`, `cart_items` and `cart_item_attribute_values`.
Checkout creates a new order and tracking number in the same transaction as the
shipment, stock reservation, cart closure and manual payment. Existing order IDs,
tracking numbers, payments and stock are never rewritten by the transfer.

The transfer copies eligible legacy rows. Original rows remain as an immutable
audit source. `carts.legacy_order_id` and `cart_items.legacy_order_item_id` are unique.
Both applications exclude mapped source rows from normal order queries. Use the
query builder or `withoutGlobalScope('exclude_migrated_carts')` for an audit.

Eligibility requires pending/expired status, an identified owner, matching item
and order totals, and no checkout details, discount, shipping, transaction of any
status, payment, coupon usage or reservation evidence. Any other table containing
an `order_id` link also blocks automatic transfer. A generated tracking number
alone is insufficient evidence of checkout because the old cart creator assigned
one to every empty cart. Stock reservation in the current code occurs at
`ready_to_pay`; approval/payment/shipping states are always preserved.
Uncertain records remain orders and appear with a reason in the audit report.

For each user the newest eligible pending cart becomes active. Other copied carts
remain archived separately, without merging, changing quantities or losing items.
Rerunning skips existing mappings, including carts subsequently edited or checked out.

## Windows execution

Stop queue workers/schedulers that write this database. Run `php artisan down`
in BOTH `toukashop` and `touka_panel`. Both projects must point to the same database.
Apply the identical schema migration from one project only (the shared migration
history prevents it running again in the other project):

```powershell
Set-Location C:\Users\Amirreza\Desktop\touka\toukashop
php artisan migrate --path=database/migrations/2026_11_30_230000_create_carts_tables.php --force
php artisan carts:migrate-legacy
php artisan carts:migrate-legacy --apply
php artisan carts:migrate-legacy
```

The preview writes a report and performs no data writes. Review `skipped` reasons.
Use `--panel-path=C:\path\to\panel` if the panel is not the adjacent `touka_panel`.
After successful reconciliation run `php artisan up` in both applications and
resume workers. Do not enable the old storefront code against the new active carts.

## Backup and reconciliation

Before copying, `--apply` creates a full logical table backup in the private
`storage/app/private/cart-migration/<timestamp>_<random>/database.jsonl`, plus SHA-256.
Each table header contains its CREATE TABLE statement, followed by every row as
JSON. It is not a SQL dump. Keep the entire directory privately; it contains customer
data. Unsupported data encoding or any short write aborts the operation.
For disaster recovery, restore the recorded table DDL into an empty database,
insert each recorded `row` into its `table` with foreign key checks temporarily
disabled, then validate the recorded counts and hashes before switching databases.
Views, stored routines and server configuration are outside this table backup.

MySQL backup and copy share a SERIALIZABLE transaction and a database advisory
lock. Counts, amounts, quantities and deterministic row hashes for source orders,
items, attributes, transactions, payments, shipments and inventory must remain
identical. Each target cart's item count, amount, quantity and attribute count are
also checked. A mismatch or insert error rolls back all copied carts. A successful
`report.json` contains before/after source and target totals. A second apply may
create a fresh backup/report, but adds no duplicate cart or item.

The schema rollback refuses to drop nonempty carts. There is deliberately no
automatic deletion of source orders or broad rollback that could destroy later
orders. Preserve backups and investigate any reconciliation failure while both
applications remain in maintenance mode.
