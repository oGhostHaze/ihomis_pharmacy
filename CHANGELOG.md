# Changelog

## 2026-12-21

### Errors and fixes

- Dispensing groups available stock before looking up prices and skips the name filter when the search box is empty.
- Dispensing narrows order checks and charge slip lookups and skips filling remarks when the order already has them.

## 2026-12-19

### Errors and fixes

- Dashboard alerts count each stock lot once and show zero for empty alert categories. Charging skips duplicate order keys and checks the patient on each update.

## 2026-12-14

### Errors and fixes

- Dispensing now locks the planned stock IDs in a consistent order and applies summary/card changes together before commit. Multi-batch returns credit only the quantity allocated to each batch.

- Pending orders now load in pages with location filters applied to every status; patient search in the pharmacy copy searches all matching pages.
- Removed medicine-wide issuance blocking: stock deductions use their stock IDs, and summaries/cards are protected by their own row IDs with coordinated creation of missing records. Order, rollback and duplicate-job safeguards remain.
- Combined prescription-item counts into one lookup.

## 2026-12-10

### Errors and fixes

- All authorized users can dispense for the same patient without exclusive patient ownership, access recovery or Finish dispensing. Patient/encounter validation, order checks and stock safeguards remain enforced.

- Fixed adding ordinary or prescribed items resetting dispensing ownership to blocked. All broad dispensing form resets now retain patient/encounter, ownership and linked-queue context while clearing form inputs. Ownership initialization stays quiet until access checks finish.

- Removed explicit order-row locks from ownership-protected dispensing issuance, returns and UDDDS processing. Stock safeguards remain. Unchanged ownership heartbeat and automatic recovery checks do not redraw the dispensing page.

- Replaced placeholder mobile navigation with the real permission-controlled pharmacy menus, active links and account actions. Added a scrollable touch-friendly drawer with keyboard closing and focus handling.

- Dispensing now resolves same-login stale access quietly instead of immediately showing a blocking modal. Detached pages no longer count as live tabs; automatic recovery checks server-known ownership when browser IDs are stale. Unchanged heartbeats no longer redraw the dispensing page.

- Dispensing now automatically recovers an older same-login claim when no owning browser tab responds, including after a tab closes. Live owner tabs remain protected; unsupported browsers and other sessions use the existing expiry fallback.

- Added Recover my access for dispensing claims left by an older tab in the same login session. Recovery invalidates the old page, cannot override another user's claim, and refuses to interrupt a running request.

- Fixed refreshed dispensing tabs losing their prior ownership identity. Blocked tabs now automatically recover abandoned claims after expiry without repeating a charge or issuance.

- Charge slips now open after successful charging without depending on a popup launched from an asynchronous response. A manual opening link is available when the browser blocks the reserved window. Charging success counts all changed items.

- Fixed Leave dispensing opening a nonexistent dashboard URL by using the application's named dashboard route.

- Fixed the competing-tab dispensing warning disappearing on refresh. A single soft backdrop and compact dialog now render directly from the blocked state, without legacy modal styles or JavaScript opening logic.

- Dispensing now claims patient access per tab, blocks competing tabs/users with a retry dialog, and offers Finish dispensing with recovery after idle expiry. Normal charging no longer takes the global inventory lock; stock safeguards remain in place. UDDDS charge/issue batches honor active patient claims.

## 2026-12-09

### Errors and fixes

- Normal dispensing and standard UDDDS issuance now coordinate selected orders and medicines instead of excluding every other issuer. Stock deductions reject insufficient balances, and failed attempts roll back. Legacy inventory operations retain exclusive access for summary safety.

## 2026-12-04

### Improvements

- Consumption Summary now supports From/To date and time filters, validates the range, and includes it in print and Excel output.

## 2026-12-03

### Errors and fixes

- ER encounters now support Take Home / MGH dispensing with billing status 02 or 03, recording medicines under Walk-In while retaining the original ER encounter link.

- IO Trans Updated At now shows the actual date and time, including seconds, instead of relative elapsed time.

## 2026-10-21

### Improvements

- Issued UDDDS orders can now be printed by ward and service date, showing patient names, medicines and issued quantities, with each ward starting on a separate page.

### Errors and fixes

- Replacement stock search now runs when leaving the search input instead of while typing.

- UDDDS replacement selection stays hidden until matching stock is found and displays "No record found" for searches without matches.

- Corrected replacement stock labels that caused a malformed UTF-8 error when updating the UDDDS queue.

- UDDDS shortages without an alternate fund now allow selecting replacement medicine stock, with explicit confirmation of original and replacement items, quantities and prices before charging and issuing.

## 2026-10-15

### Errors and fixes

- Encounter dispensing no longer fails when an order or stock drug description has no secondary details.

## 2026-10-12

### Improvements

- Delivery reversal opens in a warning modal with a required reason and explicit confirmation before inventory changes.

- Locked deliveries can be reverted when all original batches have sufficient balance, with a required reason and a visible audit trail. Reversal corrects purchase receipts without recording consumption.

## 2026-08-27

### Improvements

- UDDDS is optional and only available on inpatient (ADM) encounters. Add Item no longer requires unit-dose dates. OPD, ER, and other encounter types do not show UDDDS.
- UDDDS start and end dates appear only when the order type is Basic (standing). G24 and OR Use hide those dates.

### Errors and fixes

- Issuing ward items no longer fails with `udddsStart is not defined`.

## 2026-08-26

### Improvements

- UDDDS (Wards) lists today's Basic (standing) unit-dose orders. Pharmacy can Ready to Bill a patient, selected items, or a whole ward; that charges, issues, and prints the charge slips together.
- Issuing a Basic ward item that already has UDDDS start and end dates (set when the item was added) turns UDDDS on so later daily unit-dose rows can be generated. A scheduled `uddds:generate-daily` command creates those pending orders at 7:00 AM Asia/Manila.
- Adding a stock item on an encounter now includes UDDDS order type and start/end dates on the same popup, instead of only asking at Issue.
- Issued ward items show a UDDDS switch. Turning it on later asks for order type and start/end dates again; turning it off stops future daily unit-dose orders.
- Encounter item rows have a UDDDS column next to the checkbox.
- When an item is tied to a prescription, issue remarks fill with quantity, frequency, and days from that Rx (for example `6 Every 8 hours for 2 days`). Enabling UDDDS still shows the drug name in the popup, but does not write it into remarks. Typed remarks are kept when adding an item.
- Rx/Orders includes a UDDDS tab next to Wards, OPD, and ER.

### Errors and fixes

- UDDDS (Wards) no longer crashes when `hrxo` is missing unit-dose columns. A migration adds those columns; until it is applied the page explains that UDDDS is not ready.

## 2026-07-28

### Improvements

- Enhanced User Management with collapsible combined filters, sortable columns, configurable page sizes, and clearer account details.
- Added a consolidated access editor for changing a user's role and pharmacy location.

### Errors and fixes

- Protected administrators from deactivating their own account or modifying protected Super Admin accounts.
- Corrected user searching so name, email, and employee ID conditions remain properly grouped with status, role, and location filters.
- Fixed the Filters accordion so its toggle remains visible and expands correctly with the application's DaisyUI version.
