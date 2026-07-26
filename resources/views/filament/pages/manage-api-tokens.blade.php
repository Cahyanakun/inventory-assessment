<x-filament-panels::page>
    <link rel="stylesheet" href="{{ asset('css/manage-api-tokens.css') }}">

    {{-- Custom Revoke Confirmation Modal --}}
    <div
        x-data="{ open: false, tokenId: null, tokenName: '' }"
        x-on:open-revoke-modal.window="open = true; tokenId = $event.detail.id; tokenName = $event.detail.name"
        x-on:keydown.escape.window="open = false"
    >
        <template x-if="open">
            <div class="revoke-modal-overlay" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
                <div class="revoke-modal-backdrop" x-on:click="open = false"></div>
                <div class="revoke-modal-container" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100">
                    <!-- Icon -->
                    <div class="revoke-modal-icon-wrap">
                        <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                        </svg>
                    </div>
                    <!-- Content -->
                    <div class="revoke-modal-content">
                        <h2 class="revoke-modal-title">Revoke API Token</h2>
                        <p class="revoke-modal-desc">
                            Are you sure you want to revoke
                            <span class="revoke-modal-token-name" x-text="'«' + tokenName + '»'"></span>?
                        </p>
                        <p class="revoke-modal-warning">
                            Any integrations using this token will <strong>immediately stop working</strong> and cannot be undone.
                        </p>
                    </div>
                    <!-- Buttons -->
                    <div class="revoke-modal-actions">
                        <button class="revoke-modal-btn-cancel" x-on:click="open = false">
                            Cancel
                        </button>
                        <button
                            class="revoke-modal-btn-confirm"
                            x-on:click="$wire.revokeToken(tokenId); open = false"
                        >
                            <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                            </svg>
                            Yes, Revoke Token
                        </button>
                    </div>
                </div>
            </div>
        </template>
    </div>

    @if ($plainTextToken)
        <div x-data="{ copied: false }" class="token-success-alert shadow-sm backdrop-blur-sm">
            <div class="alert-flex-container">
                <!-- Icon Symbol on the left -->
                <div class="alert-icon-container">
                    <svg width="24" height="24" style="width: 24px; height: 24px;" class="animate-pulse" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 01-1.043 3.296 3.745 3.745 0 01-3.296 1.043A3.745 3.745 0 0112 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 01-3.296-1.043 3.745 3.745 0 01-1.043-3.296A3.745 3.745 0 013 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 011.043-3.296 3.746 3.746 0 013.296-1.043A3.746 3.746 0 0112 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 013.296 1.043 3.746 3.746 0 011.043 3.296A3.745 3.745 0 0121 12z" />
                    </svg>
                </div>
                
                <!-- Content layout stacked vertically, positioned directly next to the icon -->
                <div class="alert-text-container">
                    <h3>
                        Personal Access Token Created
                    </h3>
                    <p>
                        This token grants full read and write access to the API. For security reasons, it is shown only **once** and cannot be retrieved later.
                    </p>
                    
                    <!-- Token field with integrated Copy button in one line -->
                    <div class="token-success-code-wrapper shadow-sm">
                        <div class="token-success-code-text select-all">
                            {{ $plainTextToken }}
                        </div>
                        <x-filament::button
                            x-on:click="
                                navigator.clipboard.writeText('{{ $plainTextToken }}');
                                copied = true;
                                setTimeout(() => copied = false, 2000);
                            "
                            x-bind:color="copied ? 'success' : 'gray'"
                            size="sm"
                            icon="heroicon-m-clipboard-document-check"
                            class="token-copy-btn"
                        >
                            <span x-text="copied ? 'Copied!' : 'Copy'"></span>
                        </x-filament::button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="token-card-grid">
        <!-- Generate Token Section -->
        <div>
            <x-filament::section icon="heroicon-m-key" class="shadow-sm border-gray-200 dark:border-gray-800 rounded-xl">
                <x-slot name="heading">
                    Generate New Token
                </x-slot>
                
                <p class="text-xs text-gray-500 dark:text-gray-400 mb-4 leading-relaxed">
                    Tokens are used to authenticate external integrations with the REST API.
                </p>

                <form wire:submit.prevent="generateToken" class="space-y-4">
                    <div class="token-form-group">
                        <label for="tokenName" class="block text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">
                            Token Name / Purpose
                        </label>
                        <input
                            type="text"
                            id="tokenName"
                            wire:model="tokenName"
                            placeholder="e.g., Handheld Scanner #4"
                            class="token-input-field"
                            required
                        />
                        @error('tokenName')
                            <p class="text-xs font-medium" style="color: #ef4444; margin-top: 6px;">{{ $message }}</p>
                        @enderror
                    </div>

                    <x-filament::button type="submit" size="lg" class="w-full token-submit-btn">
                        Generate Token
                    </x-filament::button>
                </form>
            </x-filament::section>
        </div>

        <!-- Token List Section -->
        <div>
            <x-filament::section icon="heroicon-m-shield-check" class="shadow-sm border-gray-200 dark:border-gray-800 rounded-xl">
                <x-slot name="heading">
                    Active API Tokens
                </x-slot>

                @php
                    $tokens = Auth::user()->tokens()->latest()->get();
                @endphp

                @if($tokens->isEmpty())
                    <div class="flex flex-col items-center justify-center text-center py-12 px-4 border border-dashed border-gray-300 dark:border-gray-700 rounded-2xl bg-gray-50/50 dark:bg-gray-900/30">
                        <div class="p-3 bg-gray-100 dark:bg-gray-800 rounded-xl text-gray-400 mb-3 shrink-0">
                            <svg width="32" height="32" style="width: 32px; height: 32px;" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z" />
                            </svg>
                        </div>
                        <h4 class="text-sm font-semibold text-gray-900 dark:text-white mb-1">
                            No Active Tokens
                        </h4>
                        <p class="text-xs text-gray-500 dark:text-gray-400 max-w-sm">
                            You haven't generated any API tokens yet. Enter a token name on the left to create your first credential.
                        </p>
                    </div>
                @else
                    <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-800">
                        <table class="token-table">
                            <thead>
                                <tr>
                                    <th>Token Name</th>
                                    <th>Last Used</th>
                                    <th>Created At</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($tokens as $token)
                                    <tr>
                                        <td class="token-name-cell">
                                            <div class="token-name-inner">
                                                <div class="token-dot"></div>
                                                <span>{{ $token->name }}</span>
                                            </div>
                                        </td>
                                        <td>
                                            @if($token->last_used_at)
                                                <div class="token-badge-wrap">
                                                    <span class="token-badge token-badge-active">Active</span>
                                                    <span class="token-badge-time">{{ $token->last_used_at->diffForHumans() }}</span>
                                                </div>
                                            @else
                                                <span class="token-badge token-badge-unused">Never Used</span>
                                            @endif
                                        </td>
                                        <td class="token-date-cell">
                                            {{ $token->created_at->format('Y-m-d H:i') }}
                                        </td>
                                        <td class="token-action-cell">
                                            <button
                                                class="token-revoke-btn"
                                                x-on:click="$dispatch('open-revoke-modal', { id: {{ $token->id }}, name: '{{ addslashes($token->name) }}' })"
                                            >
                                                <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                                </svg>
                                                Revoke
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-filament::section>
        </div>
    </div>
</x-filament-panels::page>
