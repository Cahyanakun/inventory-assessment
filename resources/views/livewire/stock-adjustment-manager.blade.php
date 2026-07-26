<div
    x-data="{
        show: false,
        message: '',
        isError: false,
        showToast(msg, error = false) {
            this.message = msg;
            this.isError = error;
            this.show = true;
            setTimeout(() => this.show = false, 4000);
        }
    }"
    x-on:stock-adjusted.window="showToast('Stock adjusted successfully! The pivot and movement record have been updated.')"
    x-on:stock-adjustment-failed.window="showToast($event.detail.message, true)"
    class="space-y-6"
>
    {{-- ─── Page Header ─────────────────────────────────────────────────────── --}}
    <div class="flex items-start justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Stock Adjustment</h1>
            <p class="text-sm text-gray-500 mt-1">Decrease stock on hand by recording an adjustment movement.</p>
        </div>
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
            Adjustment Mode
        </span>
    </div>

    {{-- ─── Toast Notification ───────────────────────────────────────────────── --}}
    <div
        x-show="show"
        x-cloak
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        :class="isError
            ? 'bg-red-50 border-red-300 text-red-800'
            : 'bg-emerald-50 border-emerald-300 text-emerald-800'"
        class="fixed top-5 right-5 z-50 max-w-sm w-full p-4 rounded-xl border shadow-lg flex items-start gap-3"
    >
        <div :class="isError ? 'text-red-500' : 'text-emerald-500'" class="shrink-0 mt-0.5">
            <template x-if="!isError">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </template>
            <template x-if="isError">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
                </svg>
            </template>
        </div>
        <div class="flex-1 min-w-0">
            <p class="text-sm font-semibold" x-text="isError ? 'Adjustment Failed' : 'Adjustment Successful'"></p>
            <p class="text-xs mt-0.5 leading-relaxed" x-text="message"></p>
        </div>
        <button @click="show = false" class="shrink-0 opacity-60 hover:opacity-100 transition-opacity ml-1">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    {{-- ─── Main Card ────────────────────────────────────────────────────────── --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">

        {{-- Card Header --}}
        <div class="px-6 py-5 border-b border-gray-100 bg-gradient-to-r from-gray-50 to-white">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/>
                    </svg>
                </div>
                <div>
                    <h2 class="text-base font-semibold text-gray-900">New Stock Adjustment</h2>
                    <p class="text-xs text-gray-500">Select a product and warehouse, then enter the adjustment quantity.</p>
                </div>
            </div>
        </div>

        <div class="p-6 space-y-6">

            {{-- ─── Step 1: Product & Warehouse ─────────────────────────────── --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">

                {{-- Product Select --}}
                <div>
                    <label for="productId" class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1.5">
                        Product
                    </label>
                    <select
                        id="productId"
                        wire:model.live="productId"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 bg-white text-sm text-gray-900 shadow-sm focus:outline-none focus:ring-2 focus:ring-amber-400 focus:border-transparent transition"
                    >
                        <option value="">— Select a product —</option>
                        @foreach($this->products as $product)
                            <option value="{{ $product->id }}">{{ $product->name }} ({{ $product->sku }})</option>
                        @endforeach
                    </select>
                    @error('productId')
                        <p class="text-xs text-red-500 mt-1.5 flex items-center gap-1">
                            <svg class="w-3 h-3 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                {{-- Warehouse Select --}}
                <div>
                    <label for="warehouseId" class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1.5">
                        Warehouse
                    </label>
                    <select
                        id="warehouseId"
                        wire:model.live="warehouseId"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 bg-white text-sm text-gray-900 shadow-sm focus:outline-none focus:ring-2 focus:ring-amber-400 focus:border-transparent transition"
                    >
                        <option value="">— Select a warehouse —</option>
                        @foreach($this->warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}">{{ $warehouse->name }} — {{ $warehouse->location }}</option>
                        @endforeach
                    </select>
                    @error('warehouseId')
                        <p class="text-xs text-red-500 mt-1.5 flex items-center gap-1">
                            <svg class="w-3 h-3 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                            {{ $message }}
                        </p>
                    @enderror
                </div>
            </div>

            {{-- ─── Step 2: Available Stock Indicator ───────────────────────── --}}
            <div class="rounded-xl border {{ $availableStock > 0 ? 'border-emerald-200 bg-emerald-50' : 'border-gray-200 bg-gray-50' }} px-5 py-4 flex items-center justify-between transition-colors duration-300">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg {{ $availableStock > 0 ? 'bg-emerald-100 text-emerald-600' : 'bg-gray-100 text-gray-400' }} flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-xs font-semibold {{ $availableStock > 0 ? 'text-emerald-700' : 'text-gray-500' }} uppercase tracking-wider">
                            Current Stock on Hand
                        </p>
                        <p class="text-xs text-gray-500 mt-0.5">
                            @if($productId && $warehouseId)
                                Live value from the <code class="bg-gray-100 px-1 rounded text-gray-600">product_warehouse</code> pivot
                            @else
                                Select a product and warehouse above
                            @endif
                        </p>
                    </div>
                </div>
                <div class="text-right">
                    <span class="text-3xl font-bold {{ $availableStock > 0 ? 'text-emerald-700' : 'text-gray-400' }}">
                        {{ $availableStock }}
                    </span>
                    <p class="text-xs text-gray-400 mt-0.5">units</p>
                </div>
            </div>

            {{-- ─── Step 3: Quantity Stepper (Alpine.js + @entangle) ─────────── --}}
            {{--
                Why @entangle vs wire:model?
                - @entangle creates a two-way bridge: Alpine's `qty` variable and Livewire's
                  $quantity property are kept in sync. +/- clicks update only the Alpine `qty`
                  instantly (no network round-trip), then Livewire syncs on the next request.
                - wire:model directly on the input would trigger a Livewire request on every
                  change, causing latency on each +/- button click.
                - @entangle is the better choice here since fast +/- UX is the requirement.
            --}}
            <div>
                <label class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1.5">
                    Adjustment Quantity
                    <span class="text-gray-400 font-normal normal-case ml-1">(units to remove from stock)</span>
                </label>

                <div
                    x-data="{
                        qty: @entangle('quantity'),
                        get max() { return $wire.availableStock }
                    }"
                    class="space-y-2"
                >
                    <div class="flex items-center gap-3">
                        {{-- Decrease Button --}}
                        <button
                            type="button"
                            aria-label="Decrease quantity"
                            @click="qty = Math.max(1, (qty || 1) - 1)"
                            class="w-10 h-10 rounded-xl border border-gray-200 bg-white text-gray-600 font-bold text-lg flex items-center justify-center hover:bg-gray-50 hover:border-gray-300 focus:outline-none focus:ring-2 focus:ring-amber-400 transition disabled:opacity-40"
                            :disabled="!qty || qty <= 1"
                        >−</button>

                        {{-- Quantity Input --}}
                        <input
                            type="number"
                            x-model.number="qty"
                            min="1"
                            :max="max"
                            aria-label="Adjustment quantity"
                            class="w-24 text-center px-3 py-2.5 rounded-xl border border-gray-200 bg-white text-sm font-semibold text-gray-900 shadow-sm focus:outline-none focus:ring-2 focus:ring-amber-400 focus:border-transparent transition"
                        >

                        {{-- Increase Button --}}
                        <button
                            type="button"
                            aria-label="Increase quantity"
                            @click="qty = Math.min(max, (qty || 0) + 1)"
                            class="w-10 h-10 rounded-xl border border-gray-200 bg-white text-gray-600 font-bold text-lg flex items-center justify-center hover:bg-gray-50 hover:border-gray-300 focus:outline-none focus:ring-2 focus:ring-amber-400 transition disabled:opacity-40"
                            :disabled="qty >= max || max === 0"
                        >+</button>

                        {{-- Stock fraction indicator --}}
                        <div class="flex-1 hidden sm:block">
                            <div class="h-2 rounded-full bg-gray-100 overflow-hidden">
                                <div
                                    class="h-full rounded-full transition-all duration-300"
                                    :class="qty > max ? 'bg-red-400' : 'bg-amber-400'"
                                    :style="`width: ${max > 0 ? Math.min(100, (qty / max) * 100) : 0}%`"
                                ></div>
                            </div>
                            <p class="text-xs text-gray-400 mt-1">
                                <span x-text="qty || 0"></span> of <span x-text="max"></span> units
                            </p>
                        </div>
                    </div>

                    {{-- Client-side over-stock warning --}}
                    <p
                        x-show="qty > max && max > 0"
                        x-cloak
                        class="text-xs text-red-500 flex items-center gap-1"
                    >
                        <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                        </svg>
                        Quantity exceeds available stock — adjustment will be blocked.
                    </p>

                    <p
                        x-show="max === 0 && $wire.productId && $wire.warehouseId"
                        x-cloak
                        class="text-xs text-amber-600 flex items-center gap-1"
                    >
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
                        </svg>
                        No stock available for this product in the selected warehouse.
                    </p>
                </div>

                @error('quantity')
                    <p class="text-xs text-red-500 mt-1.5 flex items-center gap-1">
                        <svg class="w-3 h-3 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                        {{ $message }}
                    </p>
                @enderror
            </div>

            {{-- ─── Step 4: Reason / Notes ───────────────────────────────────── --}}
            <div>
                <label for="reason" class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1.5">
                    Reason for Adjustment
                    <span class="text-gray-400 font-normal normal-case ml-1">(min. 5 characters)</span>
                </label>
                <textarea
                    id="reason"
                    wire:model="reason"
                    rows="3"
                    placeholder="e.g., Damaged goods removed from inventory during warehouse audit…"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 bg-white text-sm text-gray-900 shadow-sm resize-none focus:outline-none focus:ring-2 focus:ring-amber-400 focus:border-transparent transition placeholder:text-gray-400"
                ></textarea>
                @error('reason')
                    <p class="text-xs text-red-500 mt-1.5 flex items-center gap-1">
                        <svg class="w-3 h-3 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                        {{ $message }}
                    </p>
                @enderror
            </div>

            {{-- ─── Step 5: Submit Button ───────────────────────────────────── --}}
            <div class="pt-2 flex items-center justify-between border-t border-gray-100">
                <p class="text-xs text-gray-400">
                    Adjustment will be logged under your name:
                    <span class="font-semibold text-gray-600">{{ auth()->user()->name }}</span>
                </p>

                <button
                    wire:click="submit"
                    wire:loading.attr="disabled"
                    wire:target="submit"
                    class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 active:bg-amber-700 text-white text-sm font-semibold shadow-sm focus:outline-none focus:ring-2 focus:ring-amber-400 focus:ring-offset-2 disabled:opacity-60 disabled:cursor-not-allowed transition-all"
                >
                    {{-- Normal state --}}
                    <span wire:loading.remove wire:target="submit" class="flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                        </svg>
                        Submit Adjustment
                    </span>
                    {{-- Loading state --}}
                    <span wire:loading wire:target="submit" class="flex items-center gap-2">
                        <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        Processing…
                    </span>
                </button>
            </div>

        </div>
    </div>

    {{-- ─── Recent Adjustments (last 5) ────────────────────────────────────── --}}
    @php
        $recent = \App\Models\StockMovement::with(['product', 'warehouse'])
            ->where('movement_type', 'adjustment')
            ->where('moved_by', auth()->user()->name)
            ->latest()
            ->limit(5)
            ->get();
    @endphp

    @if($recent->isNotEmpty())
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100">
                <h3 class="text-sm font-semibold text-gray-800">Your Recent Adjustments</h3>
                <p class="text-xs text-gray-500 mt-0.5">Last 5 adjustments recorded under your account.</p>
            </div>
            <div class="divide-y divide-gray-50">
                @foreach($recent as $mov)
                    <div class="px-6 py-3.5 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 01-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 011.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 00-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5"/>
                                </svg>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-900">{{ $mov->product->name }}</p>
                                <p class="text-xs text-gray-500">{{ $mov->warehouse->name }} · {{ $mov->notes }}</p>
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="text-sm font-bold text-red-500">{{ $mov->quantity }}</span>
                            <p class="text-xs text-gray-400">{{ $mov->created_at->diffForHumans() }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

</div>
