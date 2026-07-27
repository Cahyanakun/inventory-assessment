# Section F: Troubleshooting Written Responses

## Q1 — Slow Dashboard

- **Root Cause**:
  - Missing indexes on `stock_movements` for columns `movement_type` and `created_at`.
  - N+1 eager loading query issue (related `product` and `warehouse` models are loaded per row, causing multiple queries).
- **Diagnostics**:
  - Run `EXPLAIN` to verify the presence of `type: ALL` and `Using filesort`.
  - Check Laravel Telescope or Debugbar to confirm query duplication count.
- **Fix**:
  - Apply eager loading: `StockMovement::with(['product', 'warehouse'])->latest()->get()`.
  - Add database composite index on `(movement_type, created_at)`.

---

## Q2 — Git Conflict Resolution

- **Resolution Process**:
  1. Open the file `app/Filament/Resources/ProductResource.php`.
  2. Locate standard conflict markers (`<<<<<<<`, `=======`, `>>>>>>>`).
  3. Select the preferred implementation (`money('IDR')` instead of `numeric()`).
  4. Remove the conflict markers and save.
  5. Stage, commit, and verify:
     ```bash
     git add app/Filament/Resources/ProductResource.php
     git commit -m "merge: resolve ProductResource formatting conflict"
     ```
- **Prevention**:
  - Establish styling guidelines early.
  - Extract complex forms/tables into standalone classes to minimize target file size.

---

## Q3 — 500 Error After Deployment

- **Immediate Fix**: Run migrations on the production server:
  ```bash
  php artisan migrate --force
  ```
- **Root Cause**: The application code references `products.moq`, but the database migrations were not executed, leading to an outdated schema.
- **Prevention**:
  - Automate `php artisan migrate --force` within the CI/CD pipeline script.
  - Implement the "Expand and Contract" pattern (add column first, deploy code next, drop old columns later).

---

## Bonus: Flutter + Laravel Offline Sync Architecture

1. **Authentication**: Use Laravel Sanctum. Secure token storage via `flutter_secure_storage` library. Passes the token in the `Authorization: Bearer <token>` header.
2. **API Communication**: REST JSON endpoints structured with standardized envelopes.
3. **Offline Sync & Caching Engine**:
   - **Local Cache**: Save fetched data client-side in Hive or SQLite/Drift.
   - **Outbox Pattern**: Queue offline actions locally in SQLite.
   - **Sync Worker**: Listen to connection status; trigger synchronization sequentially when online with backoff retry logic.
