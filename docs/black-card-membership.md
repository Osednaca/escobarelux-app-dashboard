# Black Card allocations

The customer API and admin dashboard use the existing Core connection. An assignment snapshots the plan name and trip allowance. Changes to a plan affect the next assignment. Only one assignment per customer may be active. A replacement receives a new card number and retains the customer's original Los Angeles membership date.

An administrator records a canonical completed trip by its ID. One trip consumes at most one unit across all assignments. Both completion statuses (`trip_complete` and `document_uploaded`) qualify. Cancellation closes the remaining allowance while preserving recorded trips. Removing a settled trip in Dispatch preserves the original trip ID in the usage history. This history is separate from the trip fare, settlement and payment status.

`GET /api/v1/black-card` uses the customer's mobile token and returns the latest assignment, including exhausted and cancelled cards. It returns HTTP 200 with `data: null` for a customer without an assignment. A schema or database outage returns 503. Older mobile operations retain their existing responses and configuration versions.

## Shared Core rollout

The source and Dispatch distribution contain the same additive migration, `2026_11_27_000008_create_black_card_tables.php`. Dispatch is the sole shared-schema executor. Before deployment, verify the installed Core copy matches the reviewed source and target the existing Core connection. Apply only this exact file through Dispatch's existing Core migrator procedure after checking the migration ledger, backup and absence of conflicting table names. Check the three new tables and the single new ledger entry before enabling the UI. The migration starts empty and performs no customer import. A partial DDL application requires inspecting the ledger and tables before a forward correction; the migration rejects destructive rollback.

## Observed local activation

On November 30, 2026, Dispatch applied the exact Black Card migration to the shared local MariaDB 10.4.32 Core. A private backup and a dry run passed before application. Batch 29 contains the only new ledger entry. The three new tables were empty, and all 51 original table structures and row fingerprints matched the pre-migration snapshot.

MariaDB closed the connection during the initial foreign-key metadata check. The local service returned after restart with the same configuration. A separate read-only check confirmed the recorded migration, all three tables, their three unique keys and six foreign keys. The local Dashboard responded successfully to its health check, and the Black Card route required authentication. Earlier InnoDB log sequence warnings recurred at startup and remain a separate database integrity issue.
