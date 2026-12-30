<?php

namespace App\Models;

use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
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

    // GESTPHAR_PROFILE_PHOTO_C06D

    protected static function booted(): void
    {
        static::updating(
            static function (self $record): void {

                if (!$record->isDirty('profile_photo_path')) {
                    return;
                }

                $operation = 'profile_photo_replacement';

                $preservation = app(
                    \App\Services\TrashFilePreservationService::class
                );

                $preservation->assertPreservation(
                    $operation
                );

                $inspection = $preservation->inspectRecord(
                    $record,
                    $operation
                );

                if (
                    ($inspection['preserve_files'] ?? false)
                        !== true
                    || ($inspection['physical_deletion_authorized'] ?? true)
                        !== false
                ) {
                    throw new \RuntimeException(
                        'GESTPHAR_PROFILE_PHOTO_PRESERVATION_REQUIRED'
                    );
                }
            }
        );
    }


    // ============================================
    // PROTECTION DES ATTRIBUTS
    // ============================================

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'locale',
        'theme',
        'notifications_updates',
        'reduce_animations',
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
            'reduce_animations' => 'boolean',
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

    public function isAdministrator(): bool
    {
        return (bool) $this->is_admin;
    }

    public function isCustomer(): bool
    {
        return !$this->isAdministrator();
    }

    // ============================================
    // FILTRES DES UTILISATEURS
    // ============================================

    public function scopeCustomers(
        Builder $query
    ): Builder {

        return $query->where(
            'users.is_admin',
            false
        );
    }

    public function scopeAdministrators(
        Builder $query
    ): Builder {

        return $query->where(
            'users.is_admin',
            true
        );
    }

    public function scopeVerified(
        Builder $query
    ): Builder {

        return $query->whereNotNull(
            'users.email_verified_at'
        );
    }

    public function scopeUnverified(
        Builder $query
    ): Builder {

        return $query->whereNull(
            'users.email_verified_at'
        );
    }

    public function scopePurchasingCustomers(
        Builder $query
    ): Builder {

        return $query
            ->customers()
            ->whereHas('paidOrders');
    }

    public function scopeProspects(
        Builder $query
    ): Builder {

        return $query
            ->customers()
            ->whereDoesntHave('paidOrders');
    }

    // ============================================
    // AVATAR
    // ============================================

    public function getFilamentAvatarUrl(): ?string
    {
        $fallback = asset('images/gp-person.svg');

        if (blank($this->profile_photo_path)) {
            return $fallback;
        }

        if (blank(config('filesystems.disks.public.url'))) {
            return $fallback;
        }

        try {
            return Storage::disk('public')
                ->url($this->profile_photo_path);
        } catch (\Throwable $e) {
            return $fallback;
        }
    }


    // ============================================
    // COMMANDES
    // ============================================

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function paidOrders(): HasMany
    {
        return $this->orders()
            ->where('status', 'paid');
    }

    public function pendingOrders(): HasMany
    {
        return $this->orders()
            ->where('status', 'pending');
    }

    public function failedOrders(): HasMany
    {
        return $this->orders()
            ->where('status', 'failed');
    }

    public function blockedOrders(): HasMany
    {
        return $this->orders()
            ->where('status', 'blocked');
    }

    public function latestPaidOrder(): HasOne
    {
        return $this->hasOne(Order::class)
            ->ofMany(
                [
                    'created_at' => 'max',
                    'id' => 'max',
                ],
                fn (Builder $query) =>
                    $query->where('status', 'paid')
            );
    }

    // ============================================
    // LICENCES
    // ============================================

    public function licenses(): HasManyThrough
    {
        return $this->hasManyThrough(
            License::class,
            Order::class,
            'user_id',
            'order_id',
            'id',
            'id'
        );
    }

    public function activeLicenses(): HasManyThrough
    {
        return $this->licenses()
            ->where('orders.status', 'paid');
    }

    public function blockedLicenses(): HasManyThrough
    {
        return $this->licenses()
            ->where('orders.status', 'blocked');
    }

    public function activatedLicenses(): HasManyThrough
    {
        return $this->licenses()
            ->whereNotNull('licenses.activated_at');
    }

    public function unactivatedLicenses(): HasManyThrough
    {
        return $this->licenses()
            ->whereNull('licenses.activated_at');
    }

    // ============================================
    // HISTORIQUE DES CONNEXIONS
    // ============================================

    public function loginHistories(): HasMany
    {
        return $this->hasMany(
            LoginHistory::class
        );
    }

    public function unusualLoginHistories(): HasMany
    {
        return $this->loginHistories()
            ->where('is_unusual', true);
    }

    public function latestLogin(): HasOne
    {
        return $this->hasOne(LoginHistory::class)
            ->ofMany([
                'logged_in_at' => 'max',
                'id' => 'max',
            ]);
    }

    // ============================================
    // INCIDENTS TECHNIQUES
    // ============================================

    public function applicationErrors(): HasMany
    {
        return $this->hasMany(
            ApplicationError::class
        );
    }

    public function unresolvedApplicationErrors(): HasMany
    {
        return $this->applicationErrors()
            ->unresolved();
    }

    public function criticalApplicationErrors(): HasMany
    {
        return $this->applicationErrors()
            ->critical()
            ->unresolved();
    }

    // ============================================
    // JOURNAL D'AUDIT
    // ============================================

    public function auditLogs(): HasMany
    {
        return $this->hasMany(
            AuditLog::class
        );
    }

    // ============================================
    // MESSAGERIE ET ASSISTANCE
    // ============================================

    public function supportConversations(): HasMany
    {
        return $this->hasMany(
            SupportConversation::class
        );
    }

    public function openSupportConversations(): HasMany
    {
        return $this->supportConversations()
            ->whereIn('status', [
                'open',
                'in_progress',
            ]);
    }

    public function resolvedSupportConversations(): HasMany
    {
        return $this->supportConversations()
            ->where('status', 'resolved');
    }

    public function closedSupportConversations(): HasMany
    {
        return $this->supportConversations()
            ->where('status', 'closed');
    }

    // ============================================
    // FIDELITE
    // ============================================

    public function loyaltyAccount(): HasOne
    {
        return $this->hasOne(
            LoyaltyAccount::class
        );
    }

    public function loyaltyTransactions(): HasManyThrough
    {
        return $this->hasManyThrough(
            LoyaltyTransaction::class,
            LoyaltyAccount::class,
            'user_id',
            'loyalty_account_id',
            'id',
            'id'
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

    public function redeemedPromotions(): HasMany
    {
        return $this->promotionRedemptions()
            ->where(
                'status',
                PromotionRedemption::REDEEMED
            );
    }

    // ============================================
    // CLASSIFICATION COMMERCIALE
    // ============================================

    public function hasPurchased(): bool
    {
        return $this->paidOrders()->exists();
    }

    public function isProspect(): bool
    {
        return $this->isCustomer()
            && !$this->hasPurchased();
    }

    public function customerType(): string
    {
        if ($this->isAdministrator()) {
            return 'administrator';
        }

        return $this->hasPurchased()
            ? 'customer'
            : 'prospect';
    }

    public function customerTypeLabel(): string
    {
        $fr = app()->getLocale() !== 'en';

        return match ($this->customerType()) {

            'administrator' =>
                $fr ? 'Administrateur' : 'Administrator',

            'customer' =>
                $fr ? 'Client acheteur' : 'Purchasing customer',

            'prospect' =>
                $fr ? 'Prospect' : 'Prospect',

            default => '—',

        };
    }

    public function customerTypeColor(): string
    {
        return match ($this->customerType()) {

            'administrator' => 'warning',

            'customer' => 'success',

            'prospect' => 'info',

            default => 'gray',

        };
    }

    // ============================================
    // INITIALES UTILISATEUR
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