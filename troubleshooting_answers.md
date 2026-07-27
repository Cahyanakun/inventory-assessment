# Section F: Troubleshooting Written Responses

This document contains detailed troubleshooting answers for the problems described in Section F and the optional mobile architecture bonus question.

---

## Q1 — Slow Dashboard
**Scenario:** Dashboard widgets take 8+ seconds to load when the `stock_movements` table grows to 500K+ records.

### 1. Suspected Root Cause
* **Missing Indexes on Query Filters and Ordering Columns:** The query executed by the dashboard widgets filters on `movement_type` and orders the results by `created_at` DESC without indexing. With 500K+ records, MySQL is forced to execute a costly **Full Table Scan (FTS)** and perform a disk-based/memory-based **filesort** to order the results.
* **N+1 Eager Loading Issue:** The query pulls the stock movements but fails to eager load the related `product` and `warehouse` models. For each record displayed (e.g., 20 movements), Eloquent runs additional standalone queries to fetch related names, resulting in 41 database queries instead of a single eager-loaded join query.

### 2. Diagnostic Steps
1. **Query Profiling & Count Check (Laravel Telescope / Debugbar):** Install or activate `laravel/telescope` and examine the "Queries" log while hitting the dashboard. If you observe dozens of duplicate queries fetching products or warehouses sequentially, it confirms an active N+1 eager-loading issue.
2. **Execute EXPLAIN ANALYZE:** Run `EXPLAIN ANALYZE` on the slow query extracted from logs:
   Look for `type: ALL` on the `stock_movements` table (confirming a full table scan) and `Using filesort` in the `Extra` column (indicating inefficient sort behavior).
3. **Execution Time Benchmark Isolation:** Wrap the query execution block in a microtime timer to measure database execution time directly:
   ```php
   $start = microtime(true);
   // Widget query execution
   $movements = \App\Models\StockMovement::latest()->limit(10)->get();
   \Log::info("Execution time: " . (microtime(true) - $start) * 1000 . " ms");
   ```

### 3. Solution Code
1. **Implement Eager Loading** inside the Filament widget class:
   ```php
   // app/Filament/Widgets/RecentStockMovements.php
   $recentMovements = \App\Models\StockMovement::with(['product', 'warehouse'])
       ->latest()
       ->limit(10)
       ->get();
   ```
2. **Create Index Migration** to speed up filtering and sorting:
   ```php
   Schema::table('stock_movements', function (Blueprint $table) {
       // Optimize sorting by created_at and filtering by type
       $table->index('created_at');
       $table->index('movement_type');
   });
   ```

---

## Q2 — Git Conflict Resolution
**Scenario:** Two developers edited `ProductResource.php` simultaneously. Git shows a conflict between `numeric('unit_price')` and `money('unit_price')`.

### 1. Conflict Resolution Process
1. **Understand Intent & Align**: Check git blame or commit logs to understand why both changes were introduced. Since `unit_price` represents currency, formatting it using Filament's `money()` method provides a vastly superior UX compared to generic `numeric()`.
2. **Locate Conflict Markers**: Open `app/Filament/Resources/ProductResource.php` and search for standard Git conflict tags:
   ```text
   <<<<<<< HEAD
   TextInput::make('unit_price')->numeric()
   =======
   TextInput::make('unit_price')->money('IDR')
   >>>>>>> feature/price-formatting
   ```
3. **Edit and Resolve**: Manually select the preferred implementation (`money('IDR')` for currency formatting), delete the redundant `numeric()` line, and strip away the Git markers (`<<<<<<<`, `=======`, and `>>>>>>>`).
4. **Test and Commit**: Verify that the file compiles and compiles successfully, then stage and commit:
   ```bash
   git add app/Filament/Resources/ProductResource.php
   git commit -m "merge: resolve ProductResource unit_price column formatting conflict"
   ```

### 2. How to Prevent Future Conflicts
* **Code Styling Standards**: Agree on UI styling conventions beforehand (e.g., "All financial columns must use Filament's native `money()` instead of generic `numeric()`").
* **Component Deconstruction**: Extract complex forms and tables into standalone classes rather than keeping them inline in a single resource file.
* **Keep Branches Short & Merge Frequently**: Encourage small pull requests and daily merges to main branch to keep workspaces in sync.

---

## Q3 — 500 Error After Deployment
**Scenario:** All API endpoints return a `500 Internal Server Error` post-deployment. Logs reveal `Unknown column 'products.moq'`.

### 1. Immediate Fix
Run the pending database migrations on the production server immediately:
```bash
php artisan migrate --force
```

### 2. Root Cause
The newly deployed application code references a new database column `products.moq` (Minimum Order Quantity), but the database migrations were not executed on the production database, leaving the table schema outdated.

### 3. Prevention Measures
* **Automate Migrations in CI/CD**: Integrate `php artisan migrate --force` directly into the automated deployment script (e.g., GitHub Actions, Deployer, or Forge deploy script) so database upgrades always execute automatically before traffic is routed to the new code.
* **Zero-Downtime Migration Pattern**: Follow the "Expand and Contract" pattern:
  1. Deploy a migration adding the column (nullable/default value).
  2. Deploy code using the new column.
  3. Deploy cleanups/old column drops in a separate later release.

---

## Bonus Question (Optional)

### Flutter + Laravel Offline Sync Architecture
1. **Authentication**: Use **Laravel Sanctum**. The Flutter app issues a POST request to `/api/v1/login` with credentials, retrieves a plain text token, and persists it securely on the device using the `flutter_secure_storage` library. This token is passed in the `Authorization: Bearer <token>` header on all subsequent API calls.
2. **API Communication**: Define a structured JSON REST API under `/api/v1/` utilizing standard envelope structures (`success: true`, `data: [...]`, `errors: [...]`) and proper HTTP status codes.
3. **Offline Sync & Caching Engine**:
   * **Local Storage**: Cache fetched data on the device using a lightweight database such as **Hive** (key-value) or **SQLite/Drift** (relational).
   * **Outbox Pattern**: When the user performs actions offline (e.g., records a stock movement), save the action as a payload entry in a local `offline_queue` table in SQLite rather than attempting to send a raw HTTP request.
   * **Incremental Sync Worker**: Implement a background connectivity listener. When internet connection is restored, read pending tasks from the `offline_queue`, execute requests sequentially (retrying on temporary 429/500 errors with backoff), delete successful entries from the local queue, and fetch updated state from the server.
