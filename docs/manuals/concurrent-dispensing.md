# Concurrent dispensing

## Dispensing ownership

The dispensing page no longer displays an access-blocking modal, an inline access warning or a Check access button. Server-side ownership checks still prevent conflicting order changes. Access is checked when opening the encounter, during background polling and before an order change. Background checks never repeat a charge, issuance or return.

Use **Finish dispensing** when done to release ownership. To continue after finishing, reopen the encounter. Another user can continue once ownership is released or expires; an active request cannot be interrupted.

Adding ordinary stock items or prescription items preserves the patient/encounter, ownership and linked queue while clearing form inputs. Unchanged background ownership checks do not redraw the page.

After charging, use the charge slip that opens on success. If the satellite print window is blocked or closed, use **Open charge slip** in the success message. Main PDIMS opens its in-page charge-slip preview. Verify order status before retrying an unconfirmed charge.

## Shared claim storage

Both applications must use the **same physical directory**, accessible to their PHP processes. Configure `DISPENSING_CLAIM_PATH` to the same absolute path in both deployments. In this repository layout, both defaults resolve to main PDIMS `storage/framework/dispensing-claims`. Claims contain hashed patient/owner identities and expiry times, not patient names.

This implementation supports the shared-host deployment. Multiple servers require a shared filesystem with verified cross-host `flock` behavior; separate local directories are not safe. Storage failures block dispensing rather than bypass ownership. Do not delete claim files while requests may be using them. No database table or migration is required.

Other modules, older deployed versions, external HOMIS writers and background maintenance do not all enforce this ownership protocol. Existing database safeguards remain necessary. Ownership is not a promise of zero SQL Server deadlocks.

Use the usual Charge and Issue steps. Normal issuance and standard UDDDS batches can process different medicines at the same time. Requests for the same order or medicine wait for one another. The same medicine remains coordinated across locations because older summary records can lack a location.

If a selected order has already been issued or available stock changes, the attempt is rejected and its inventory changes are rolled back. Refresh the order list and confirm the current status before submitting again. For an unconfirmed result or connection failure, verify the order and stock movements with support before retrying.

Deliveries, transfers, adjustments, background inventory jobs, and UDDDS alternate-fund/replacement processing still use exclusive inventory access to protect legacy summaries. They can temporarily delay normal issuance.

## Deployment and operator verification

Deploy both applications together and restart their long-running PHP/queue processes through the normal deployment procedure. An older process remains safe because it uses the same exclusive gate, but it will still block concurrent issuance. No schema change or migration is required by this change.

The automated standalone check uses PHP doubles only; it does not establish SQL Server runtime behavior. A human operator must verify the following in a disposable staging database with synthetic records before production deployment:

1. Issue different medicines simultaneously from both applications. Confirm each order, balance, movement, summary and stock card agrees.
2. Submit the same order twice and issue the same medicine from two encounters simultaneously, including across locations. Confirm no duplicate issuance, lost summary increments or negative balances.
3. Exhaust stock during a multi-item attempt. Confirm the entire attempt rolls back, including earlier deductions and audit entries.
4. Exercise deliveries, returns, transfers, background jobs and alternate-fund/replacement batches alongside normal issuance. Confirm their exclusive gate excludes concurrent issuers.
5. Check FEFO batch allocation, RIS issuance, prescription links and post-commit queue updates. Check SQL Server lock waits and deadlocks under representative load; physical row/page/index locks may still cause contention.
6. Open the same patient in two tabs, two user sessions and both applications. Verify only one can mutate orders, including direct Livewire requests. Finish and retry access, simulate disconnect/expiry, and attempt a UDDDS batch containing a claimed patient. Confirm the shared directory is the same physical storage for every participating process.

Only deadlocks encountered before the issuance callback starts are retried automatically, up to three attempts. Work that has started is never replayed automatically because callbacks may have effects outside the database transaction.
