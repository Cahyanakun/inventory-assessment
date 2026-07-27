# Inventory Assessment

## Setup

1. Clone the repository and enter the directory:
    ```bash
    git clone <repository_url>
    cd inventory-assessment
    ```
2. Copy the environment template:
    ```bash
    cp .env.example .env
    ```
3. Configure `.env` variables (default settings are pre-tuned for the Docker container: `DB_HOST=mysql`, `REDIS_HOST=redis`).
4. Start Docker containers:
    ```bash
    docker compose up -d
    ```
5. Install dependencies inside the app container:
    - PHP: `docker compose exec app composer install`
    - Node: `docker compose exec app npm install`
6. Generate application key:
    ```bash
    docker compose exec app php artisan key:generate
    ```
7. Run migrations and seeders:
    ```bash
    docker compose exec app php artisan migrate:fresh --seed
    ```
8. Compile frontend assets:
    ```bash
    docker compose exec app npm run build
    ```
9. Access the admin dashboard at `http://localhost:8000/admin`
10. Access the custom Stock Adjustment page at `http://localhost:8000/stock-adjustment`

### Seeded User Accounts

- **Admin Account**: `admin@example.com` (password: `password`)
- **Test/API Account**: `test@example.com` (password: `password`)

## Running Tests

To run the automated PHPUnit test suite inside the Docker app container, execute:

```bash
docker compose exec app php artisan test
```

## Assumptions

- **Capacity Utilization**: Assumed inventory weight density of **1,000 kg per 1 cubic meter** (1 ton/m³) to convert capacity space to weight occupancy.
- **Stock Adjustment Auth**: Reuses Filament session state via default `web` guard `auth` middleware.
- **Redis Client**: Used `predis` as the default client.

## Time Spent

| Section | Time   |
| ------- | ------ |
| A       | 95 min |
| B       | 55 min |
| C       | 60 min |
| D       | 45 min |
| E       | 35 min |
| F       | 30 min |

## Known Limitations

- None.

## Bonus Completed

- **Bonus Question**: Flutter + Laravel Offline Sync Architecture (documented in `troubleshooting_answers.md`).

---

## Section A — Filament Admin Portal

### 1. Capacity Utilization

- **Formula**: `Utilization % = ((Sum(Weight * Qty) / (Capacity * 1,000)) * 100`.
- Displayed as a colored badge in dashboard widget (Green < 50%, Orange 50-79%, Red >= 80%).

### 2. CSV Export

- Implemented streamed response CSV export in a custom table header action on `StockMovementResource`.
- Uses database-level chunking (`chunk(100)`) and PHP output stream (`php://output`) for $O(1)$ memory consumption.
- Applies current table filters dynamically.

### 3. Business Rules Enforcement

- **BR1 (SKU unique & immutable)**: Validated on create, SKU field disabled on Edit form, and mutator checks SKU changes in the model.
- **BR2 (No deactivate with stock)**: Validation on toggle switch and model `updating` event hook.
- **BR3 (Transfer/Outbound qty <= available)**: Form validation and model-level `saving` check against pivot data.
- **BR4 (Unit price >= 0)**: Form validation `minValue(0)`.
- **BR5 (Movement qty != 0)**: Validation rules and model-level lifecycle `saving` hook exception.
- **Auto-Pivot Update**: Automatically adjusts pivot `quantity_on_hand` via `StockMovement` creation observer.
- **Product & Warehouse Deletion Guards**: Blocks deletion of products or warehouses with existing transaction history (`stock_movements` or pivot records) to preserve audit trails. Users are guided to deactivate them (`is_active = false`) instead.

---

## Section B — RESTful API & Integration

### 1. Pivot Semantics

- **`in`**: Increments target warehouse `quantity_on_hand` (positive qty).
- **`out`**: Decrements target warehouse `quantity_on_hand` (negative qty).
- **`transfer`**: Decrements source warehouse stock (negative qty).
- **`adjustment`**: Corrects target warehouse stock directly.

### 2. User-ID-Based Rate Limiting

- Keyed by user ID (`$request->user()?->id ?: $request->ip()`) instead of raw IP, avoiding quota sharing for clients behind a NAT.

### 3. Sanctum Token Page

- Built custom `ManageApiTokens` page in Filament sidebar to generate, view, and revoke personal access tokens.

### 4. Integration Client Script

- Run the zero-dependency PHP client script from root:
    ```bash
    php scripts/integration_client.php --token="TOKEN" --base-url="http://localhost:8000/api/v1"
    ```

---

## Section C — Livewire + Alpine.js Stock Adjustment Page

**URL:** `/stock-adjustment`

### Design Decisions

- **`@entangle('quantity')`**: Alpine.js qty stepper updates instantly client-side, syncing to Livewire on submit to eliminate button network latency.
- **`<select>` Dropdown**: Used standard select for product/warehouse as it supports the bounded inventory catalog size.

---

## Section D — Database Performance at Scale

### Question 1: Index Design

We created a migration `add_performance_indexes_to_stock_movements_table` adding indexes on the `stock_movements` table.

#### 1. Summary of Optimizations & Targets

| Query Pattern                 | Index Name                 | Columns Indexed                         | Target     | Before Time | After Time  | Status                   |
| :---------------------------- | :------------------------- | :-------------------------------------- | :--------- | :---------- | :---------- | :----------------------- |
| **1. Warehouse + Date Range** | `idx_sm_warehouse_created` | `(warehouse_id, created_at)`            | **≤ 50ms** | 427.00 ms   | **3.72 ms** | **PASSED** (114x faster) |
| **2. Product Aggregate**      | `idx_sm_product_type_qty`  | `(product_id, movement_type, quantity)` | **≤ 30ms** | 35.20 ms    | **0.31 ms** | **PASSED** (113x faster) |
| **3. Reference Lookup**       | `idx_sm_reference`         | `(reference_number)`                    | **≤ 20ms** | 872.00 ms   | **3.05 ms** | **PASSED** (285x faster) |

> [!NOTE]
> **Note on Pattern 2 baseline:** The "before" measurement of 35.2ms already benefited from an existing index (`stock_movements_product_id_warehouse_id_index`) auto-created by Laravel's foreign keys. The index `idx_sm_product_type_qty` improves performance to 0.31ms by acting as a fully covering composite index (index-only scan) avoiding data page lookups.

---

### Question 2: Complex Report Query

Fetches active warehouses, distinct products, total stock value, and last moved product in a single optimized query using **MySQL 8.0+ LATERAL JOIN**.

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

#### 2. EXPLAIN Plan Verification (No full table scan on large physical tables)

| table                         | type     | key                                | rows  | Extra                                     |
| :---------------------------- | :------- | :--------------------------------- | :---- | :---------------------------------------- |
| **`w`** (warehouses)          | `ALL`    | `NULL`                             | 50    | Using where; Rematerialize (`<derived3>`) |
| **`agg`** (derived2)          | `ref`    | `<auto_key0>`                      | 152   |                                           |
| **`lm`** (derived3)           | `ALL`    | `NULL`                             | 2     | Using where                               |
| **`sm`** (stock_movements)    | `index`  | `stock_movements_created_at_index` | 47    | Using where; Backward index scan          |
| **`p`** (products - lateral)  | `eq_ref` | `PRIMARY`                          | 1     |                                           |
| **`pw`** (product_warehouse)  | `index`  | `idx_pw_wh_prod_qty`               | 15288 | Using index                               |
| **`p`** (products - subquery) | `eq_ref` | `PRIMARY`                          | 1     |                                           |

_Note: EXPLAIN's `rows` column is an estimate from InnoDB statistics sampling and may differ slightly from the actual row count (verified via `COUNT(_)`: warehouses: 50, products: 5,000, product_warehouse: 15,000, stock_movements: 1,200,000).\*

**Overall interpretation:** The two large, scale-sensitive tables in this query — `stock_movements` (1,200,000 rows) and `product_warehouse` (15,000 rows) — both avoid `ALL` scans after indexing. The remaining `ALL` scans (`warehouses` at 50 rows and the 2-row lateral derived table) occur only on small tables where a full scan is expected and computationally cheap.

---

### Question 3: Reporting Optimization

Implemented **Option B: Cached Aggregation** using Laravel's Redis cache store.

- **Cached Controller**: Caches the report under tags (`Cache::tags(['stock-report'])`) as plain associative arrays for 15 minutes.
- **Cache Invalidation**: Registered model observer `StockMovementObserver` to flush cache tags whenever movements are created, updated, or deleted.

#### Timing Benchmark

- **Before Optimization (Cache-Miss)**: **`210ms`**
- **After Optimization (Cache-Hit)**: **`102ms`**

---

### Summary

- **Dataset Scale**: 1,200,000 movements, 50 warehouses, and 5,000 products.
- **Timing Targets Met**:
    - Warehouse + date query (Target: `≤ 50ms` | Achieved: **`3.72ms`**) - **MET**
    - Product aggregate query (Target: `≤ 30ms` | Achieved: **`0.31ms`**) - **MET**
    - Reference lookup query (Target: `≤ 20ms` | Achieved: **`3.05ms`**) - **MET**
    - Stock report API (Target: `≤ 200ms` on cache hit | Achieved: **`102ms`**) - **MET**

---

## Section E — DevOps & Deployment

Production configurations (Docker, Nginx, OPcache, queue workers, and deploy scripts) are located in the `deployment/` directory.

Details and setup guide: 👉 **[deployment/README.md](deployment/README.md)**

---

## Section F — Troubleshooting Written Responses

Detailed written responses for Section F (Q1-Q3) and the optional mobile architecture bonus question (Flutter + Laravel offline sync) have been saved to:
👉 **[troubleshooting_answers.md](troubleshooting_answers.md)**
