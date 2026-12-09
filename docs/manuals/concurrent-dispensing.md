# Concurrent dispensing

Use the usual Charge and Issue steps. Normal issuance and standard UDDDS batches can process different medicines at the same time. Requests for the same order or medicine wait for one another. The same medicine remains coordinated across locations because older summary records can lack a location.

If a selected order has already been issued or available stock changes, the attempt is rejected and its inventory changes are rolled back. Refresh the order list and confirm the current status before submitting again. For an unconfirmed result or connection failure, verify the order and stock movements with support before retrying.

Deliveries, transfers, adjustments, charging, background inventory jobs, and UDDDS alternate-fund/replacement processing still use exclusive inventory access to protect legacy summaries. They can temporarily delay normal issuance.

## Deployment and operator verification

Deploy both applications together and restart their long-running PHP/queue processes through the normal deployment procedure. An older process remains safe because it uses the same exclusive gate, but it will still block concurrent issuance. No schema change or migration is required by this change.

The automated standalone check uses PHP doubles only; it does not establish SQL Server runtime behavior. A human operator must verify the following in a disposable staging database with synthetic records before production deployment:

1. Issue different medicines simultaneously from both applications. Confirm each order, balance, movement, summary and stock card agrees.
2. Submit the same order twice and issue the same medicine from two encounters simultaneously, including across locations. Confirm no duplicate issuance, lost summary increments or negative balances.
3. Exhaust stock during a multi-item attempt. Confirm the entire attempt rolls back, including earlier deductions and audit entries.
4. Exercise deliveries, returns, transfers, background jobs and alternate-fund/replacement batches alongside normal issuance. Confirm their exclusive gate excludes concurrent issuers.
5. Check FEFO batch allocation, RIS issuance, prescription links and post-commit queue updates. Check SQL Server lock waits and deadlocks under representative load; physical row/page/index locks may still cause contention.

Only deadlocks encountered before the issuance callback starts are retried automatically, up to three attempts. Work that has started is never replayed automatically because callbacks may have effects outside the database transaction.
