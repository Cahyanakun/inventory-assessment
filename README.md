<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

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
