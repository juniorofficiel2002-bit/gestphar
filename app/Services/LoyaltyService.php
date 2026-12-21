<?php

namespace App\Services;

use App\Models\LoyaltyAccount;
use App\Models\LoyaltyTransaction;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class LoyaltyService
{
    public function rewardOrder(Order $order): ?LoyaltyTransaction
    {
        if (Setting::get('loyalty_enabled', 'false') !== 'true') {
            return null;
        }

        return DB::transaction(function () use ($order) {

            $order = Order::whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                !$order->isPaid()
                || !$order->user_id
                || !$order->license()->exists()
            ) {
                return null;
            }

            $user = User::whereKey($order->user_id)
                ->lockForUpdate()
                ->first();

            if (!$user || $user->is_admin) {
                return null;
            }

            $existing = LoyaltyTransaction::where(
                'order_id',
                $order->id
            )
                ->where('type', 'purchase')
                ->first();

            if ($existing) {
                return $existing;
            }

            $points = filter_var(
                Setting::get('loyalty_purchase_points', '100'),
                FILTER_VALIDATE_INT
            );

            if ($points === false || $points < 1 || $points > 10000) {
                return null;
            }

            $account = LoyaltyAccount::firstOrCreate([
                'user_id' => $user->id,
            ], [
                'points' => 0,
                'lifetime_points' => 0,
                'is_active' => true,
            ]);

            $account = LoyaltyAccount::whereKey($account->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$account->is_active) {
                return null;
            }

            $account->increment('points', $points);

            $account->increment('lifetime_points', $points);

            $account->refresh();

            return LoyaltyTransaction::create([
                'loyalty_account_id' => $account->id,
                'order_id' => $order->id,
                'reference' => 'LOY-PURCHASE-' . $order->id,
                'type' => 'purchase',
                'points' => $points,
                'balance_after' => $account->points,
                'description' => 'Achat GESTPHAR confirmé',
            ]);

        }, 3);
    }
}