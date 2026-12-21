<?php

namespace App\Models;

use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable implements
    FilamentUser,
    HasAvatar,
    HasAppAuthentication,
    HasAppAuthenticationRecovery
{
    use HasFactory;
    use Notifiable;
    use InteractsWithAppAuthentication;
    use InteractsWithAppAuthenticationRecovery;

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'locale',
        'theme',
        'notifications_updates',
        'profile_photo_path',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'app_authentication_secret',
        'app_authentication_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'notifications_updates' => 'boolean',
            'marketing_consent_at' => 'datetime',
        ];
    }

    // ============================================
    // ADMINISTRATION
    // ============================================

    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'admin'
            && (bool) $this->is_admin;
    }

    // ============================================
    // AVATAR
    // ============================================

    public function getFilamentAvatarUrl(): ?string
    {
        if (blank($this->profile_photo_path)) {
            return null;
        }

        if (blank(config('filesystems.disks.public.url'))) {
            return null;
        }

        try {

            return Storage::disk('public')
                ->url($this->profile_photo_path);

        } catch (\Throwable $e) {

            return null;
        }
    }

    // ============================================
    // COMMANDES
    // ============================================

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    // ============================================
    // MESSAGERIE
    // ============================================

    public function supportConversations(): HasMany
    {
        return $this->hasMany(
            SupportConversation::class
        );
    }

    // ============================================
    // FIDÉLITÉ
    // ============================================

    public function loyaltyAccount(): HasOne
    {
        return $this->hasOne(
            LoyaltyAccount::class
        );
    }

    public function loyaltyPoints(): int
    {
        return (int) (
            $this->loyaltyAccount?->points ?? 0
        );
    }

    public function loyaltyLevel(): string
    {
        return $this->loyaltyAccount?->level()
            ?? 'bronze';
    }

    // ============================================
    // COMMUNICATION COMMERCIALE
    // ============================================

    public function campaignRecipients(): HasMany
    {
        return $this->hasMany(
            CampaignRecipient::class
        );
    }

    public function hasMarketingConsent(): bool
    {
        return $this->marketing_consent_at !== null;
    }

    public function canReceiveMarketing(): bool
    {
        return !$this->is_admin
            && $this->email_verified_at !== null
            && $this->hasMarketingConsent();
    }

    // ============================================
    // PROMOTIONS
    // ============================================

    public function promotionRedemptions(): HasMany
    {
        return $this->hasMany(
            PromotionRedemption::class
        );
    }

    // ============================================
    // INITIALes UTILISATEUR
    // ============================================

    public function initials(): string
    {
        $name = trim($this->name ?? '');

        if ($name === '') {
            return '?';
        }

        $parts = preg_split('/\s+/u', $name);

        $initials = '';

        foreach ($parts as $part) {

            if ($part !== '') {

                $initials .= mb_strtoupper(
                    mb_substr($part, 0, 1)
                );

            }
        }

        return mb_substr($initials, 0, 2);
    }

    // ============================================
    // DOUBLE AUTHENTIFICATION
    // ============================================

    public function hasTwoFactorEnabled(): bool
    {
        return filled(
            $this->getAppAuthenticationSecret()
        );
    }
}