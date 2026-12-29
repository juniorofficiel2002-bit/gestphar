<?php

namespace App\Services;

use App\Models\ApplicationError;
use App\Models\BlockedMachine;
use App\Models\ClientInstallation;
use App\Models\ResetLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class CustomerService
{
    // ============================================
    // SECURITE ADMINISTRATIVE
    // ============================================

    private function authorize(): void
    {
        abort_unless(
            auth()->check()
            && (bool) auth()->user()->is_admin,
            403
        );
    }

    private function authorizeCustomer(
        User $customer
    ): void {

        $this->authorize();

        abort_unless(
            $customer->exists
            && User::query()
                ->customers()
                ->whereKey($customer->getKey())
                ->exists(),
            404
        );
    }

    // ============================================
    // ANNUAIRE DES CLIENTS
    // ============================================

    public function customersQuery(): Builder
    {
        $this->authorize();

        return User::query()
            ->customers()
            ->with([
                'loyaltyAccount',
                'latestLogin',
                'latestPaidOrder',
            ])
            ->withCount([

                'orders',

                'paidOrders',

                'pendingOrders',

                'licenses',

                'activeLicenses',

                'blockedLicenses',

                'activatedLicenses',

                'loginHistories',

                'unusualLoginHistories',

                'applicationErrors',

                'unresolvedApplicationErrors',

                'criticalApplicationErrors',

                'supportConversations',

                'openSupportConversations',

                'redeemedPromotions',

            ]);
    }

    // ============================================
    // STATISTIQUES GENERALES
    // ============================================

    public function globalStatistics(): array
    {
        $this->authorize();

        return [

            'total_customers' =>
                User::query()
                    ->customers()
                    ->count(),

            'purchasing_customers' =>
                User::query()
                    ->purchasingCustomers()
                    ->count(),

            'prospects' =>
                User::query()
                    ->prospects()
                    ->count(),

            'verified_customers' =>
                User::query()
                    ->customers()
                    ->verified()
                    ->count(),

            'unverified_customers' =>
                User::query()
                    ->customers()
                    ->unverified()
                    ->count(),

            'new_customers_today' =>
                User::query()
                    ->customers()
                    ->whereDate(
                        'created_at',
                        today()
                    )
                    ->count(),

            'new_customers_this_month' =>
                User::query()
                    ->customers()
                    ->whereBetween(
                        'created_at',
                        [
                            now()->startOfMonth(),
                            now(),
                        ]
                    )
                    ->count(),

            'marketing_consent_customers' =>
                User::query()
                    ->customers()
                    ->whereNotNull(
                        'marketing_consent_at'
                    )
                    ->count(),

            'customers_with_open_support' =>
                User::query()
                    ->customers()
                    ->whereHas(
                        'openSupportConversations'
                    )
                    ->count(),

            'customers_with_unresolved_errors' =>
                User::query()
                    ->customers()
                    ->whereHas(
                        'unresolvedApplicationErrors'
                    )
                    ->count(),

        ];
    }

    // ============================================
    // IDENTIFICATION DU CLIENT
    // ============================================

    public function findCustomer(
        int $customerId
    ): User {

        return $this->customersQuery()
            ->findOrFail($customerId);
    }

    // ============================================
    // REQUETE DES INSTALLATIONS
    // ============================================

    public function installationsQuery(
        User $customer
    ): Builder {

        $this->authorizeCustomer($customer);

        return ClientInstallation::query()

            ->whereHas(
                'license.order',
                fn (Builder $query) =>
                    $query->where(
                        'orders.user_id',
                        $customer->id
                    )
            );
    }

    // ============================================
    // REQUETE DES STATIONS BLOQUEES
    // ============================================

    public function blockedMachinesQuery(
        User $customer
    ): Builder {

        $this->authorizeCustomer($customer);

        return BlockedMachine::query()

            ->whereHas(
                'license.order',
                fn (Builder $query) =>
                    $query->where(
                        'orders.user_id',
                        $customer->id
                    )
            );
    }

    // ============================================
    // REQUETE DES REINITIALISATIONS
    // ============================================

    public function resetLogsQuery(
        User $customer
    ): Builder {

        $this->authorizeCustomer($customer);

        return ResetLog::query()

            ->whereHas(
                'license.order',
                fn (Builder $query) =>
                    $query->where(
                        'orders.user_id',
                        $customer->id
                    )
            );
    }

    // ============================================
    // DEPENSES PAR DEVISE
    // ============================================

    public function spendingByCurrency(
        User $customer
    ): Collection {

        $this->authorizeCustomer($customer);

        return $customer->paidOrders()

            ->select('currency')

            ->selectRaw(
                'COUNT(*) as orders_count'
            )

            ->selectRaw(
                'SUM(amount) as total_amount'
            )

            ->groupBy('currency')

            ->orderBy('currency')

            ->get()

            ->map(fn ($row) => [

                'currency' =>
                    (string) $row->currency,

                'orders_count' =>
                    (int) $row->orders_count,

                'total_amount' =>
                    (string) $row->total_amount,

            ]);
    }

    // ============================================
    // REDUCTIONS PAR DEVISE
    // ============================================

    public function discountsByCurrency(
        User $customer
    ): Collection {

        $this->authorizeCustomer($customer);

        return $customer->paidOrders()

            ->select('currency')

            ->selectRaw(
                'SUM(COALESCE(discount_amount, 0)) as total_discount'
            )

            ->groupBy('currency')

            ->orderBy('currency')

            ->get()

            ->map(fn ($row) => [

                'currency' =>
                    (string) $row->currency,

                'total_discount' =>
                    (string) $row->total_discount,

            ]);
    }

    // ============================================
    // STATISTIQUES COMMERCIALES
    // ============================================

    public function commercialStatistics(
        User $customer
    ): array {

        $this->authorizeCustomer($customer);

        return [

            'customer_type' =>
                $customer->customerType(),

            'total_orders' =>
                $customer->orders()->count(),

            'paid_orders' =>
                $customer->paidOrders()->count(),

            'pending_orders' =>
                $customer->pendingOrders()->count(),

            'failed_orders' =>
                $customer->failedOrders()->count(),

            'blocked_orders' =>
                $customer->blockedOrders()->count(),

            'spending_by_currency' =>
                $this->spendingByCurrency($customer)
                    ->all(),

            'discounts_by_currency' =>
                $this->discountsByCurrency($customer)
                    ->all(),

            'redeemed_promotions' =>
                $customer->redeemedPromotions()
                    ->count(),

            'last_paid_order_at' =>
                $customer->latestPaidOrder()
                    ->first()
                    ?->created_at
                    ?->toIso8601String(),

        ];
    }

    // ============================================
    // STATISTIQUES DES LICENCES
    // ============================================

    public function licenseStatistics(
        User $customer
    ): array {

        $this->authorizeCustomer($customer);

        return [

            'total_licenses' =>
                $customer->licenses()->count(),

            'active_licenses' =>
                $customer->activeLicenses()->count(),

            'blocked_licenses' =>
                $customer->blockedLicenses()->count(),

            'activated_licenses' =>
                $customer->activatedLicenses()
                    ->count(),

            'unactivated_licenses' =>
                $customer->unactivatedLicenses()
                    ->count(),

            'total_resets' =>
                $this->resetLogsQuery($customer)
                    ->count(),

            'total_blocked_machine_records' =>
                $this->blockedMachinesQuery($customer)
                    ->count(),

            'currently_blocked_machines' =>
                $this->blockedMachinesQuery($customer)
                    ->whereNull('unlocked_at')
                    ->count(),

            'unlocked_machine_records' =>
                $this->blockedMachinesQuery($customer)
                    ->whereNotNull('unlocked_at')
                    ->count(),

        ];
    }

    // ============================================
    // STATISTIQUES DES INSTALLATIONS
    // ============================================

    public function installationStatistics(
        User $customer
    ): array {

        $this->authorizeCustomer($customer);

        $query = $this->installationsQuery(
            $customer
        );

        $lastSeen = (clone $query)
            ->max('last_seen_at');

        return [

            'total_installations' =>
                (clone $query)->count(),

            'enabled_installations' =>
                (clone $query)->enabled()->count(),

            'disabled_installations' =>
                (clone $query)->disabled()->count(),

            'online_installations' =>
                (clone $query)->online()->count(),

            'offline_installations' =>
                (clone $query)->offline()->count(),

            'never_connected_installations' =>
                (clone $query)
                    ->enabled()
                    ->whereNull('last_seen_at')
                    ->count(),

            'healthy_installations' =>
                (clone $query)->healthy()->count(),

            'degraded_installations' =>
                (clone $query)->degraded()->count(),

            'critical_installations' =>
                (clone $query)->critical()->count(),

            'installations_with_consent' =>
                (clone $query)
                    ->whereNotNull(
                        'monitoring_consent_at'
                    )
                    ->whereNull(
                        'monitoring_consent_revoked_at'
                    )
                    ->count(),

            'installations_without_consent' =>
                (clone $query)
                    ->where(function (Builder $query) {

                        $query
                            ->whereNull(
                                'monitoring_consent_at'
                            )
                            ->orWhereNotNull(
                                'monitoring_consent_revoked_at'
                            );

                    })
                    ->count(),

            'last_seen_at' => $lastSeen,

        ];
    }

    // ============================================
    // STATISTIQUES DES INCIDENTS
    // ============================================

    public function errorStatistics(
        User $customer
    ): array {

        $this->authorizeCustomer($customer);

        $query = $customer->applicationErrors();

        return [

            'total_errors' =>
                (clone $query)->count(),

            'total_occurrences' =>
                (int) (clone $query)
                    ->sum('occurrences'),

            'unresolved_errors' =>
                (clone $query)
                    ->unresolved()
                    ->count(),

            'critical_unresolved_errors' =>
                (clone $query)
                    ->critical()
                    ->unresolved()
                    ->count(),

            'open_errors' =>
                (clone $query)
                    ->where(
                        'status',
                        ApplicationError::STATUS_OPEN
                    )
                    ->count(),

            'investigating_errors' =>
                (clone $query)
                    ->where(
                        'status',
                        ApplicationError::STATUS_INVESTIGATING
                    )
                    ->count(),

            'resolved_errors' =>
                (clone $query)
                    ->where(
                        'status',
                        ApplicationError::STATUS_RESOLVED
                    )
                    ->count(),

            'ignored_errors' =>
                (clone $query)
                    ->where(
                        'status',
                        ApplicationError::STATUS_IGNORED
                    )
                    ->count(),

            'last_error_at' =>
                (clone $query)
                    ->max('last_seen_at'),

        ];
    }

    // ============================================
    // STATISTIQUES DE SECURITE
    // ============================================

    public function securityStatistics(
        User $customer
    ): array {

        $this->authorizeCustomer($customer);

        return [

            'email_verified' =>
                $customer->email_verified_at !== null,

            'email_verified_at' =>
                $customer->email_verified_at
                    ?->toIso8601String(),

            'two_factor_enabled' =>
                $customer->hasTwoFactorEnabled(),

            'total_logins' =>
                $customer->loginHistories()
                    ->count(),

            'unusual_logins' =>
                $customer->unusualLoginHistories()
                    ->count(),

            'last_login_at' =>
                $customer->latestLogin()
                    ->first()
                    ?->logged_in_at
                    ?->toIso8601String(),

        ];
    }

    // ============================================
    // STATISTIQUES DU SUPPORT
    // ============================================

    public function supportStatistics(
        User $customer
    ): array {

        $this->authorizeCustomer($customer);

        return [

            'total_conversations' =>
                $customer->supportConversations()
                    ->count(),

            'open_conversations' =>
                $customer->openSupportConversations()
                    ->count(),

            'resolved_conversations' =>
                $customer->resolvedSupportConversations()
                    ->count(),

            'closed_conversations' =>
                $customer->closedSupportConversations()
                    ->count(),

            'last_message_at' =>
                $customer->supportConversations()
                    ->max('last_message_at'),

        ];
    }

    // ============================================
    // STATISTIQUES DE FIDELITE
    // ============================================

    public function loyaltyStatistics(
        User $customer
    ): array {

        $this->authorizeCustomer($customer);

        $account = $customer->loyaltyAccount()
            ->first();

        return [

            'has_loyalty_account' =>
                $account !== null,

            'is_active' =>
                (bool) ($account?->is_active ?? false),

            'points' =>
                (int) ($account?->points ?? 0),

            'lifetime_points' =>
                (int) ($account?->lifetime_points ?? 0),

            'level' =>
                $account?->level() ?? 'bronze',

            'total_transactions' =>
                $customer->loyaltyTransactions()
                    ->count(),

            'last_transaction_at' =>
                $customer->loyaltyTransactions()
                    ->max('loyalty_transactions.created_at'),

        ];
    }

    // ============================================
    // COMMUNICATION COMMERCIALE
    // ============================================

    public function communicationStatistics(
        User $customer
    ): array {

        $this->authorizeCustomer($customer);

        return [

            'marketing_consent' =>
                $customer->hasMarketingConsent(),

            'marketing_consent_at' =>
                $customer->marketing_consent_at
                    ?->toIso8601String(),

            'can_receive_marketing' =>
                $customer->canReceiveMarketing(),

            'notifications_updates' =>
                (bool) $customer->notifications_updates,

            'campaign_recipients' =>
                $customer->campaignRecipients()
                    ->count(),

            'locale' =>
                $customer->locale,

        ];
    }

    // ============================================
    // FICHE CLIENT COMPLETE
    // ============================================

    public function customerOverview(
        User $customer
    ): array {

        $this->authorizeCustomer($customer);

        return [

            'identity' => [

                'id' => $customer->id,

                'name' => $customer->name,

                'email' => $customer->email,

                'phone' => $customer->phone,

                'locale' => $customer->locale,

                'theme' => $customer->theme,

                'customer_type' =>
                    $customer->customerType(),

                'registered_at' =>
                    $customer->created_at
                        ?->toIso8601String(),

            ],

            'commercial' =>
                $this->commercialStatistics($customer),

            'licenses' =>
                $this->licenseStatistics($customer),

            'installations' =>
                $this->installationStatistics($customer),

            'errors' =>
                $this->errorStatistics($customer),

            'security' =>
                $this->securityStatistics($customer),

            'support' =>
                $this->supportStatistics($customer),

            'loyalty' =>
                $this->loyaltyStatistics($customer),

            'communication' =>
                $this->communicationStatistics($customer),

        ];
    }
}