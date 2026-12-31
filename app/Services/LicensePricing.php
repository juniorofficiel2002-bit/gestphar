<?php
namespace App\Services;
use App\Models\Setting;
class LicensePricing {
    public static function plans(): array {
        $plans = [];
        foreach (['week'=>7,'month'=>30,'year'=>365] as $key=>$days) {
            $days = filter_var(Setting::get('license_'.$key.'_days', (string)$days), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>3650]]);
            if ($days === false) continue;
            $prefix = $key === 'year' ? 'price_' : 'price_'.$key.'_';
            $usd = Setting::get($prefix.'usd', null);
            $cdf = Setting::get($prefix.'cdf', null);
            $rate = filter_var(Setting::get('pricing_exchange_rate', '0'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>0,'max_range'=>100000]]);
            $step = filter_var(Setting::get('pricing_cdf_rounding', '1'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>100000]]);
            if ($rate === false || $step === false) continue;
            if ($rate > 0 && is_numeric($usd) && (float)$usd >= 1 && (float)$usd <= 99999999 && floor((float)$usd)==(float)$usd) {
                $cdf = intdiv((int)$usd * $rate + intdiv($step, 2), $step) * $step;
            }
            $valid = static fn ($price) => is_numeric($price) && (float)$price >= 1 && (float)$price <= 99999999 && floor((float)$price) == (float)$price;
            $usd = $valid($usd) ? (int)$usd : null;
            $cdf = $valid($cdf) ? (int)$cdf : null;
            if ($usd === null && $cdf === null) continue;
            $plans[$key] = ['USD'=>$usd,'CDF'=>$cdf,'days'=>$days];
        }
        return $plans;
    }
    public static function get(string $key): array {
        $plan = self::plans()[$key] ?? null;
        abort_if($plan === null, 422, 'Tarif indisponible / Plan unavailable');
        return $plan;
    }
}
