<?php
namespace App\Services;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Auth\Access\AuthorizationException;
class ExternalOrderService
{
    public function create(array $input): Order
    {
        $actor = auth()->user();
        if (!$actor instanceof User || !$actor->is_admin) throw new AuthorizationException();
        $data = Validator::make($input, [
            'user_id'=>'required|integer',
            'license_plan'=>'required|in:week,month,year',
            'currency'=>'required|in:USD,CDF',
            'phone'=>['required','string','max:20','regex:/^\+?[0-9]{7,19}$/D'],
        ])->validate();
        return DB::transaction(function () use ($actor, $data) {
            if (!User::query()->lockForUpdate()->findOrFail($actor->id)->is_admin) throw new AuthorizationException();
            $client = User::query()->where('is_admin', false)->lockForUpdate()->findOrFail($data['user_id']);
            $plan = LicensePricing::get($data['license_plan']);
            abort_if(empty($plan[$data['currency']]), 422, 'Tarif indisponible / Price unavailable');
            return Order::query()->create([
                'reference'=>'EXT-'.Str::uuid(), 'user_id'=>$client->id,
                'email'=>$client->email, 'phone'=>$data['phone'],
                'license_plan'=>$data['license_plan'], 'license_days'=>$plan['days'],
                'currency'=>$data['currency'], 'amount'=>$plan[$data['currency']],
                'status'=>Order::STATUS_PENDING,
            ]);
        }, 3);
    }
}
