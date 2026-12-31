<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Order;
use App\Models\PaymentAttempt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class PaymentReconciliationService
{
    public function __construct(
        private readonly SimplyPayeService $provider,
        private readonly PaymentConfirmationService $confirmation
    ) {
    }

    public function enabled(): bool
    {
        return app()->environment('production')

            && config(
                'payment-security.verification.automatic_confirmation_enabled',
                false
            ) === true

            && config(
                'gestphar-security.scheduler_enabled',
                false
            ) === true

            && $this->provider->isProduction()

            && $this->provider->isConfigured()

            && $this->provider->mobileMoneyEnabled()

            && Schema::hasTable('orders')

            && Schema::hasTable('payment_attempts')

            && Schema::hasColumn(
                'payment_attempts',
                'next_check_at'
            );
    }

    public function reconcile(int $limit = 10): array
    {
        $result = [
            'enabled' => false,
            'selected' => 0,
            'confirmed' => 0,
            'deferred' => 0,
            'skipped' => 0,
        ];

        if (!$this->enabled()) {
            return $result;
        }

        $result['enabled'] = true;

        $limit = max(1, min($limit, 20));

        $attempts = PaymentAttempt::query()

            ->dueForVerification()

            ->where(
                'provider',
                PaymentAttempt::PROVIDER_SIMPLYPAYE
            )

            ->where(
                'mode',
                PaymentAttempt::MODE_PRODUCTION
            )

            ->where(function ($query) {
                $query->whereNull('is_simulation')
                    ->orWhere('is_simulation', false);
            })

            ->whereIn('status', [
                PaymentAttempt::STATUS_SUBMITTED,
                PaymentAttempt::STATUS_PENDING,
                PaymentAttempt::STATUS_REQUIRES_REVIEW,
            ])

            ->whereHas('order', function ($query): void {

                $query->whereIn('status', [
                    Order::STATUS_PENDING,
                    Order::STATUS_REQUIRES_REVIEW,
                ]);
            })

            ->orderBy('id')

            ->limit($limit)

            ->get();

        $result['selected'] = $attempts->count();

        foreach ($attempts as $attempt) {

            try {

                // Reserve a short verification interval.
                // This does not change the financial status.

                $claimed = PaymentAttempt::query()

                    ->whereKey($attempt->getKey())

                    ->whereIn('status', [
                        PaymentAttempt::STATUS_SUBMITTED,
                        PaymentAttempt::STATUS_PENDING,
                        PaymentAttempt::STATUS_REQUIRES_REVIEW,
                    ])

                    ->where(function ($query): void {

                        $query->whereNull('next_check_at')

                            ->orWhere(
                                'next_check_at',
                                '<=',
                                now()
                            );
                    })

                    ->update([
                        'next_check_at' => now()->addMinutes(5),
                    ]);

                if ($claimed !== 1) {

                    $result['skipped']++;

                    continue;
                }

                $attempt->refresh();

                $order = $attempt->order()->first();

                if (!$order instanceof Order) {

                    $result['skipped']++;

                    continue;
                }

                if (
                    $order->hasRecordedConfirmation()

                    || $attempt->isSimulated()

                    || !$attempt->hasProviderOrderNumber()
                ) {

                    $result['skipped']++;

                    continue;
                }

                // The existing confirmation service obtains
                // independent provider evidence and locks
                // the order and payment attempt.
                //
                // No payment submission occurs here.

                $confirmed = $this->confirmation
                    ->confirmAutomatically(
                        $order,
                        $attempt
                    );

                if (
                    $confirmed->isAutomaticallyConfirmed()

                    && $confirmed->isProviderVerified()
                ) {

                    $result['confirmed']++;

                } else {

                    $result['deferred']++;
                }

            } catch (Throwable $exception) {

                // An uncertain result must never authorize
                // a new payment or commercial delivery.

                $result['deferred']++;

                Log::warning(
                    'GESTPHAR payment reconciliation deferred',
                    [
                        'attempt_id' => $attempt->getKey(),
                        'exception' => get_class($exception),
                    ]
                );
            }
        }

        return $result;
    }
}