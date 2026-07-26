<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Pages\Page;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

class ManageApiTokens extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected string $view = 'filament.pages.manage-api-tokens';

    protected static ?string $title = 'API Token Management';

    protected static ?string $navigationLabel = 'API Tokens';

    protected static ?int $navigationSort = 10;

    public ?string $tokenName = '';
    public ?string $plainTextToken = null;

    /**
     * Generate a new personal access token for the active user.
     */
    public function generateToken()
    {
        $this->validate([
            'tokenName' => 'required|string|min:3|max:50',
        ]);

        $user = Auth::user();
        
        // Generate Sanctum token
        $token = $user->createToken($this->tokenName);

        $this->plainTextToken = $token->plainTextToken;
        $this->tokenName = '';

        Notification::make()
            ->title('Token Generated Successfully')
            ->body('Copy the token now. You will not be able to see it again.')
            ->success()
            ->send();
    }

    /**
     * Revoke (delete) an existing token by its ID.
     */
    public function revokeToken($tokenId)
    {
        $user = Auth::user();
        
        $user->tokens()->where('id', $tokenId)->delete();

        // If the revoked token matches the current plainTextToken display, clear it
        $this->plainTextToken = null;

        Notification::make()
            ->title('Token Revoked')
            ->body('The API token has been successfully revoked.')
            ->success()
            ->send();
    }

    /**
     * Fetch active tokens for listing in the view.
     */
    public function getTokensProperty()
    {
        return Auth::user()->tokens()->latest()->get();
    }
}
