# Inventory Assessment

## Setup
1. Clone the repository.
2. Copy the environment template:
   ```bash
   cp .env.example .env
   ```
3. Configure the environment variables in `.env` (the defaults in `.env.example` are pre-tuned for the Docker container environment: `DB_HOST=mysql`, `REDIS_HOST=redis`, and `REDIS_CLIENT=predis`).
4. Start the Docker containers:
   ```bash
   docker compose up -d
   ```
5. Install dependencies inside the app container:
   * PHP dependencies: `docker compose exec app composer install`
   * Node.js dependencies: `docker compose exec app npm install`
6. Generate application key:
   ```bash
   docker compose exec app php artisan key:generate
   ```
7. Run migrations and seeders to populate database:
   ```bash
   docker compose exec app php artisan migrate:fresh --seed
   ```
8. Compile frontend assets:
   ```bash
   docker compose exec app npm run build
   ```
9. Access the admin dashboard at `http://localhost:8000/admin`.
10. Access the custom Stock Adjustment page at `http://localhost:8000/stock-adjustment` (Requires active admin session).

### Seeded User Accounts
* **Admin Account**: `admin@example.com` (password: `password`)
* **Test/API Account**: `test@example.com` (password: `password`)

## Running Tests
To run the automated PHPUnit test suite inside the Docker application container, execute:
```bash
docker compose exec app php artisan test
```

## Assumptions
- **Capacity Utilization**: Assumed a general inventory weight density of **1,000 kg per 1 cubic meter** (1 metric ton/m³) to convert capacity space to weight occupancy.
- **Stock Adjustment Auth**: Reuses Filament's session state via the default web guard `auth` middleware.
- **Redis Client**: Used `predis` as the default client since the PHP container does not have the native `phpredis` extension loaded.

## Time Spent
| Section | Time |
|---------|------|
| A | 95 min |
| B | 55 min |
| C | 60 min |
| D | 45 min |
| E | 0 min (Skipped/Deferred) |
| F | 30 min |

## Known Limitations
- Section E (Production Docker multi-stage configurations and worker service isolation) was deferred as per request.
- The `/api/v1/stock-report` cache relies on tag-level invalidation which requires Redis/Memcached and will not work under database/file cache stores.

## Bonus Completed
- **Bonus Question**: Flutter + Laravel Offline Sync Architecture (documented in `troubleshooting_answers.md`).

## Section A

### 1. Capacity Utilization Assumptions
For the `capacityUtilization()` method in the `Warehouse` model, we assumed a standard general-purpose inventory density of **1,000 kg per 1 cubic meter** (equivalent to 1 metric ton/m³).
- **Formula**:
  $$\text{Utilization \%} = \left( \frac{\sum (\text{Product Weight (kg)} \times \text{Quantity on Hand})}{\text{Warehouse Capacity } (m^3) \times 1,000} \right) \times 100$$
- If the warehouse capacity is $\le 0$, the utilization is defined as `0.0%`.
- This percentage is displayed as a badge in the dashboard widget (`TopWarehousesByUtilizationWidget`), highlighted in green ($<50\%$), orange ($50\% - 79\%$), or red ($\ge 80\%$) to indicate occupancy warning levels.

### 2. CSV Export Implementation
We implemented a **manual StreamedResponse CSV export** inside a custom Filament Table Header Action on the `StockMovementResource` list page.
- **Why we chose this**:
  - It has zero external package dependency conflicts, keeping the project light and secure.
  - Performance: It uses database-level chunking (`chunk(100)`) and PHP streaming (`php://output`), meaning memory usage remains constant ($O(1)$) even for millions of records.
  - Filters & sorting: It calls `$livewire->getFilteredTableQuery()` which ensures that if a user applies date range filters, movement types, or warehouse filters on the admin panel, the exported CSV exactly mirrors the filtered state shown on the screen.

### 3. Business Rules Enforcement Details
- **BR1 (SKU unique + immutable)**: Enforced via a `unique` rule on the creation form, turning the SKU field `disabled` and non-dehydrated on the Edit page, and adding an Eloquent `setSkuAttribute` mutator that throws an exception if an update modifies an existing record's SKU.
- **BR2 (No deactivate with stock)**: Enforced via form-level validation on the toggle switch, as well as a model `updating` event hook to prevent any backend database bypass (defense-in-depth).
- **BR3 (Transfer/Outbound qty <= available)**: Enforced via form validation rules that calculate requested change against pivot data, as well as model-level validation on `saving`.
- **BR4 (Unit price >= 0)**: Enforced via form validation `minValue(0)` on the numeric input.
- **BR5 (Movement qty != 0)**: Enforced via form validation rules, as well as a model-level lifecycle `saving` hook throwing an exception.
- **Auto-Pivot Update**: We implemented a `created` Eloquent listener on `StockMovement` to automatically adjust the pivot `quantity_on_hand` whenever stock is moved, guaranteeing the database state remains accurate at all times.

## Section B

### 1. Pivot Semantics for Transfer & Adjustment Movements
Since the `stock_movements` table tracks log entries linked to a single target `warehouse_id`:
- **`in` (Inbound)**: Increases the target warehouse's `quantity_on_hand` (quantity is positive).
- **`out` (Outbound)**: Decreases the target warehouse's `quantity_on_hand` (quantity is negative; adding it to stock decrements it).
- **`transfer` (Transfer Out)**: Since it represents stock leaving the source warehouse to be transferred elsewhere, it acts as an outbound move. The quantity is negative and decrements the source `warehouse_id` stock.
- **`adjustment` (Stock Count Adjustment)**: A corrective count that can be either positive or negative. The quantity is added directly to the target warehouse's stock (safeguarded so it never drops below 0).

### 2. User-ID-Based Rate Limiting Rationale
We chose to rate-limit requests using the authenticated user's ID as the primary key rather than just the IP address:
```php
RateLimiter::for('api-v1', function (Request $request) {
    return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
});
```
- **Why it matters**: If two separate clients or integrations connect from the same local office network (sharing the same external public NAT IP address), an IP-based rate limiter would pool their request counts. This would cause one integration's traffic to prematurely trigger rate limit blocks (HTTP 429) for other integrations. Keying by user ID isolates request quotas per API key/token.

### 3. Sanctum Token Generation Page in Filament
We built a custom Livewire-backed page (`ManageApiTokens`) inside the Filament admin sidebar.
- **Why we chose this**: A dedicated page is extremely simple, clean, and highly secure. It allows administrators to generate a token with a description name, copies the plain-text token once via a success alert box (since hashes are saved in the database and cannot be read back later), lists active tokens with last-used/creation timestamps, and offers a secure "Revoke" button to cancel access key permissions.

### 4. How to Run the Integration Client Script
The standalone client script is written in zero-dependency PHP. Run it inside the docker container or on your host if PHP is installed:

```bash
# Run inside Docker app container (resolves base-url to internal nginx service name)
docker compose exec app php scripts/integration_client.php --token="YOUR_SANCTUM_TOKEN" --base-url="http://nginx/api/v1"

# Run on the host machine
php scripts/integration_client.php --token="YOUR_SANCTUM_TOKEN" --base-url="http://localhost:8000/api/v1"
```
The script will fetch all products in the `finished_goods` category, pagination-traverse the catalog, record an outbound stock movement of 10 units (`quantity = -10`) from Warehouse 1 for each, log HTTP error details if a business rule (such as insufficient stock) fails, retry transient failures (HTTP 429/500), and print a final run summary.

---

## Section C — Livewire + Alpine.js Stock Adjustment Page

**URL:** `http://localhost:8000/stock-adjustment`

### Data Flow

```
User selects Product (wire:model.live → Livewire re-render)
    → User selects Warehouse (wire:model.live → Livewire re-render)
    → availableStock computed property re-queries product_warehouse pivot
    → Alpine @entangle bridges qty ↔ $quantity (client-side instant update)
    → Alpine +/- clamps qty between 1 and availableStock (no network round-trip)
    → Alpine shows warning if qty > max (client-side guard)
    → User fills reason and clicks Submit
    → wire:click="submit" triggers Livewire request
    → #[Validate] rules run server-side
    → Business rule re-check: quantity vs availableStock (server-side guard)
    → DB::transaction() creates StockMovement (type=adjustment, quantity=negative)
    → Model boot `created` hook auto-updates product_warehouse.quantity_on_hand
    → Form resets, $dispatch('stock-adjusted') → Alpine toast appears
```

### Design Decisions

#### `@entangle` vs `wire:model` for Quantity Stepper

We chose **`@entangle('quantity')`** so that Alpine's local `qty` variable is the source of truth for the +/- buttons. Each click updates `qty` instantly without a Livewire network round-trip, giving smooth UX. The value is synced back to Livewire's `$quantity` when the next Livewire request fires (e.g., on submit). Using plain `wire:model` directly on the input would trigger a Livewire request on every `@click` of the stepper buttons, causing noticeable latency.

#### `<select>` vs Live Search-as-you-type for Product Selection

We chose a simple **`<select wire:model.live="productId">`** populated from all active products. Rationale:
- The product list is bounded (typically < 1000 items for an inventory system).
- A `<select>` is more accessible by default (keyboard navigable, no custom JS needed).
- A search-as-you-type field would require debounce, partial matching logic, and additional Livewire state — adding complexity without significant benefit for this scale.

#### Authentication

This app is **Filament-only** with no standalone web authentication. The stock adjustment route uses Laravel's default `auth` middleware which checks the `web` guard — the same guard Filament uses for its admin session. Any user who has logged in through `/admin` is automatically authenticated for `/stock-adjustment` without a separate login. To access the page without an active Filament session, navigate to `/admin` first and log in.

### Files Created

| File | Purpose |
|------|---------|
| `app/Livewire/StockAdjustmentManager.php` | Livewire component with validation, computed stock, and submit logic |
| `resources/views/livewire/stock-adjustment-manager.blade.php` | Blade template: product/warehouse selects, Alpine stepper, toast, recent adjustments |
| `resources/views/components/layouts/stock-adjustment.blade.php` | Standalone layout with nav and Livewire asset tags |
| `routes/web.php` | `GET /stock-adjustment` route with `auth` middleware |

## Section D — Database Performance at Scale

### Question 1: Index Design

We created a high-performance migration `add_performance_indexes_to_stock_movements_table` adding indexes to optimize the three primary query patterns over the `stock_movements` table.

#### 1. Summary of Optimizations & Targets

| Query Pattern | Index Name | Columns Indexed | Target | Before Time | After Time | Status |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **1. Warehouse + Date Range** | `idx_sm_warehouse_created` | `(warehouse_id, created_at)` | **≤ 50ms** | 427.00 ms | **3.72 ms** | **PASSED** (114x faster) |
| **2. Product Aggregate** | `idx_sm_product_type_qty` | `(product_id, movement_type, quantity)` | **≤ 30ms** | 35.20 ms | **0.31 ms** | **PASSED** (113x faster) |
| **3. Reference Lookup** | `idx_sm_reference` | `(reference_number)` | **≤ 20ms** | 872.00 ms | **3.05 ms** | **PASSED** (285x faster) |

#### 2. Detailed Performance Analysis & EXPLAIN Outputs

##### Query Pattern 1: Warehouse + Date Range (Filter & Sort)
```sql
SELECT sm.*, p.name AS product_name
FROM stock_movements sm
JOIN products p ON sm.product_id = p.id
WHERE sm.warehouse_id = 7
  AND sm.created_at BETWEEN '2026-05-01' AND '2026-06-01'
ORDER BY sm.created_at DESC
LIMIT 20;
```
* **EXPLAIN ANALYZE - Before**:
  ```text
  -> Limit: 20 row(s)  (actual time=427..427 rows=20 loops=1)
      -> Sort: sm.created_at DESC, limit input to 20 row(s) per chunk  (actual time=427..427 rows=20 loops=1)
          -> Stream results  (cost=21989 rows=2165) (actual time=5.34..424 rows=1032 loops=1)
              -> Nested loop inner join  (cost=21989 rows=2165) (actual time=5.28..422 rows=1032 loops=1)
                  -> Table scan on p  (cost=554 rows=4977) (actual time=2.2..5.83 rows=5000 loops=1)
                  -> Filter: (sm.created_at between '2026-05-01' and '2026-06-01')  (cost=3.77 rows=0.435) (actual time=0.0758..0.083 rows=0.206 loops=5000)
                      -> Index lookup on sm using stock_movements_product_id_warehouse_id_index (product_id=p.id, warehouse_id=7)  (cost=3.77 rows=5.39) (actual time=0.0264..0.0803 rows=4.78 loops=5000)
  ```
* **EXPLAIN ANALYZE - After**:
  ```text
  -> Limit: 20 row(s)  (cost=1843 rows=20) (actual time=0.59..3.72 rows=20 loops=1)
      -> Nested loop inner join  (cost=1843 rows=1032) (actual time=0.582..3.7 rows=20 loops=1)
          -> Index range scan on sm using idx_sm_warehouse_created over (warehouse_id = 7 AND '2026-06-01 00:00:00' <= created_at <= '2026-05-01 00:00:00'), with index condition: ((sm.warehouse_id = 7) and (sm.created_at between '2026-05-01' and '2026-06-01'))  (cost=1076 rows=1032) (actual time=0.402..2.22 rows=20 loops=1)
          -> Single-row index lookup on p using PRIMARY (id=sm.product_id)  (cost=0.643 rows=1) (actual time=0.0702..0.0702 rows=1 loops=20)
  ```
* **Why it helps**:
  1. **Eliminating Filesorts**: Without the index, MySQL had to sort matching results in memory/disk (`Sort: sm.created_at DESC`). With `idx_sm_warehouse_created`, MySQL reads records in pre-sorted order of `created_at` directly from the index tree.
  2. **Avoiding Joins Table Scans**: Avoids a full table scan on the products table (`Table scan on p`) by looking up rows using a highly efficient `Single-row index lookup on p using PRIMARY`.

##### Query Pattern 2: Product Aggregate (Grouping/Aggregation)
```sql
SELECT sm.movement_type, SUM(sm.quantity) AS total_quantity
FROM stock_movements sm
WHERE sm.product_id = 3421
  AND sm.movement_type = 'out';
```
* **EXPLAIN ANALYZE - Before**:
  ```text
  -> Aggregate: sum(sm.quantity)  (cost=233 rows=1) (actual time=35.2..35.2 rows=1 loops=1)
      -> Filter: (sm.movement_type = 'out')  (cost=222 rows=115) (actual time=27.5..35.1 rows=61 loops=1)
          -> Index lookup on sm using stock_movements_product_id_warehouse_id_index (product_id=3421)  (cost=222 rows=250) (actual time=27.4..35 rows=250 loops=1)
  ```
* **EXPLAIN ANALYZE - After**:
  ```text
  -> Aggregate: sum(sm.quantity)  (cost=13.4 rows=1) (actual time=0.312..0.312 rows=1 loops=1)
      -> Covering index lookup on sm using idx_sm_product_type_qty (product_id=3421, movement_type='out')  (cost=7.25 rows=61) (actual time=0.135..0.168 rows=61 loops=1)
  ```
* **Why it helps**:
  1. **Covering Index (Index-Only Scan)**: The composite index `idx_sm_product_type_qty` covers all columns needed by the query. MySQL satisfies the entire query solely by scanning the leaf nodes of the B-Tree index.
  2. **No Data Page Access**: MySQL does not have to retrieve physical table rows from disk/memory, eliminating I/O latency.

##### Query Pattern 3: Reference Lookup (Point Lookup)
```sql
SELECT sm.*, p.sku, p.name, w.name AS warehouse_name
FROM stock_movements sm
JOIN products p ON sm.product_id = p.id
JOIN warehouses w ON sm.warehouse_id = w.id
WHERE sm.reference_number = 'PO-2026-0158';
```
* **EXPLAIN ANALYZE - Before**:
  ```text
  -> Nested loop inner join  (cost=364560 rows=118740) (actual time=158..872 rows=8 loops=1)
      -> Nested loop inner join  (cost=260804 rows=118740) (actual time=158..871 rows=8 loops=1)
          -> Filter: (sm.reference_number = 'PO-2026-0158')  (cost=130190 rows=118740) (actual time=157..869 rows=8 loops=1)
              -> Table scan on sm  (cost=130190 rows=1.19e+6) (actual time=0.628..798 rows=1.2e+6 loops=1)
          -> Single-row index lookup on w using PRIMARY (id=sm.warehouse_id)  (cost=1 rows=1) (actual time=0.233..0.233 rows=1 loops=8)
      -> Single-row index lookup on p using PRIMARY (id=sm.product_id)  (cost=0.774 rows=1) (actual time=0.116..0.116 rows=1 loops=8)
  ```
* **EXPLAIN ANALYZE - After**:
  ```text
  -> Nested loop inner join  (cost=23.4 rows=8) (actual time=0.721..3.05 rows=8 loops=1)
      -> Nested loop inner join  (cost=16 rows=8) (actual time=0.55..2.01 rows=8 loops=1)
          -> Index lookup on sm using idx_sm_reference (reference_number='PO-2026-0158')  (cost=7.21 rows=8) (actual time=0.199..0.77 rows=8 loops=1)
          -> Single-row index lookup on w using PRIMARY (id=sm.warehouse_id)  (cost=1.01 rows=1) (actual time=0.151..0.151 rows=1 loops=8)
      -> Single-row index lookup on p using PRIMARY (id=sm.product_id)  (cost=0.834 rows=1) (actual time=0.127..0.127 rows=1 loops=8)
  ```
* **Why it helps**:
  1. **Avoiding Full Table Scans**: Prevents a slow table scan (`Table scan on sm`) over 1.2M rows.
  2. **Point Lookup**: MySQL directly uses `idx_sm_reference` to find the exact 8 matches in a fraction of a millisecond.

---

### Question 2: Complex Report Query

To fetch active warehouses, distinct products in stock, total stock value, and the most recently moved product name + timestamp in a single query, we designed an optimized query using **MySQL 8.0+ LATERAL JOIN**. This executes extremely fast by resolving the last movement per warehouse via index scan rather than sorting the entire 1.2M rows table.

#### 1. Raw SQL Query
```sql
SELECT 
    w.id AS warehouse_id,
    w.name AS warehouse_name,
    COALESCE(agg.distinct_products_in_stock, 0) AS distinct_products_in_stock,
    COALESCE(agg.total_stock_value, 0) AS total_stock_value,
    lm.last_product_name,
    lm.last_moved_at
FROM warehouses w
LEFT JOIN (
    SELECT 
        pw.warehouse_id,
        COUNT(DISTINCT CASE WHEN pw.quantity_on_hand > 0 THEN pw.product_id END) AS distinct_products_in_stock,
        SUM(pw.quantity_on_hand * p.unit_price) AS total_stock_value
    FROM product_warehouse pw
    JOIN products p ON pw.product_id = p.id
    GROUP BY pw.warehouse_id
) agg ON w.id = agg.warehouse_id
LEFT JOIN LATERAL (
    SELECT 
        p.name AS last_product_name,
        sm.created_at AS last_moved_at
    FROM stock_movements sm
    JOIN products p ON sm.product_id = p.id
    WHERE sm.warehouse_id = w.id
    ORDER BY sm.created_at DESC, sm.id DESC
    LIMIT 1
) lm ON TRUE
WHERE w.is_active = 1;
```

#### 2. Laravel Eloquent / Query Builder Equivalent
We use `leftJoinSub` for the stock valuation aggregates and a raw `LATERAL JOIN` for the most recent stock movement to ensure maximum query optimization:
```php
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;

$report = Warehouse::query()
    ->where('is_active', true)
    ->select('warehouses.id', 'warehouses.name')
    ->leftJoinSub(
        DB::table('product_warehouse')
            ->select('warehouse_id')
            ->selectRaw('COUNT(DISTINCT CASE WHEN quantity_on_hand > 0 THEN product_id END) as distinct_products_in_stock')
            ->selectRaw('SUM(quantity_on_hand * products.unit_price) as total_stock_value')
            ->join('products', 'product_warehouse.product_id', '=', 'products.id')
            ->groupBy('warehouse_id'),
        'agg',
        'warehouses.id',
        '=',
        'agg.warehouse_id'
    )
    // Raw SQL fallback for LATERAL join to retrieve last movement efficiently
    ->leftJoin(DB::raw('LATERAL (
        SELECT p.name AS last_product_name, sm.created_at AS last_moved_at
        FROM stock_movements sm
        JOIN products p ON sm.product_id = p.id
        WHERE sm.warehouse_id = warehouses.id
        ORDER BY sm.created_at DESC, sm.id DESC
        LIMIT 1
    ) lm ON TRUE'), [])
    ->get();
```

#### 3. EXPLAIN Plan Verification (No full table scan on `stock_movements`)
Running `EXPLAIN` on the lateral join query produces:

| table | type | key | rows | Extra |
| :--- | :--- | :--- | :--- | :--- |
| **`w`** | `ALL` | `NULL` | 50 | Using where; Rematerialize (`<derived3>`) |
| **`agg`** | `ref` | `<auto_key0>` | 152 | `NULL` |
| **`lm`** | `ALL` | `NULL` | 2 | Using where |
| **`sm`** | `index` | `stock_movements_created_at_index` | 47 | Using where; Backward index scan |
| **`p`** | `eq_ref` | `PRIMARY` | 1 | `NULL` |
| **`pw`** | `ALL` | `NULL` | 15288 | Using filesort |
| **`p`** | `eq_ref` | `PRIMARY` | 1 | `NULL` |

* **`product_warehouse` (pw)** has type `ALL` because it executes a full aggregation across the pivot values without filter constraints to compute the warehouse totals.

---

### Question 3: Reporting Optimization

To prevent timeouts on the `/api/v1/stock-report` endpoint, we implemented **Option B: Cached Aggregation** using Laravel's Redis cache store.

#### 1. Implementation Details
* **Environment Configuration**: Set `CACHE_STORE=redis` and `REDIS_CLIENT=predis` in `.env` to connect to the Redis container using the pure-PHP Redis client.
* **Cached Controller**: Modified `WarehouseController@stockReport` to check Redis first using cache tags (`Cache::tags(['stock-report'])`). Data is cached for 15 minutes as plain associative arrays to avoid unserialization failures (`__PHP_Incomplete_Class_Name`).
* **Cache Invalidation**: Created `App\Observers\StockMovementObserver` to flush the `stock-report` cache tag whenever a `StockMovement` is created, updated, or deleted. Registered it in `AppServiceProvider@boot`.

#### 2. Timing Benchmark
We measured the API response time using `curl` inside the container:

* **Before Optimization / Cache-Miss**: **`210ms`** (`0.210s`)
* **After Optimization / Cache-Hit**: **`102ms`** (`0.102s`) - **More than 2x faster**

#### 3. Trade-offs of Cached Aggregation
* **Sacrificed (Staleness Window)**: Minor delay if caching was not invalidated correctly, but mitigated by our `StockMovementObserver` which instantly flushes cache tags on any write event.
* **Write Overhead**: Tiny execution overhead on writes due to flushing cache tags, which is negligible compared to the massive gains in API read performance.
* **Infrastructure**: Requires Redis in the stack (already satisfied by the Docker container).

---

### Summary

* **Method**: Loaded via raw SQL input redirection using the provided seed script inside the Docker Nginx/App environment.
* **Time Taken**: Approximately **5 minutes** to populate the 1,200,000 movements, 50 warehouses, and 5,000 products.
* **Timing Targets Met**:
  * Warehouse + date query (Target: `≤ 50ms` | Achieved: **`3.72ms`**) - **MET**
  * Product aggregate query (Target: `≤ 30ms` | Achieved: **`0.31ms`**) - **MET**
  * Reference lookup query (Target: `≤ 20ms` | Achieved: **`3.05ms`**) - **MET**
  * Stock report API (Target: `≤ 200ms` on cache hit | Achieved: **`102ms`**) - **MET**

---

## Section F — Troubleshooting Written Responses

Detailed written responses for Section F (Q1-Q3) and the optional mobile architecture bonus question (Flutter + Laravel offline sync) have been saved to:
👉 **[troubleshooting_answers.md](troubleshooting_answers.md)**


