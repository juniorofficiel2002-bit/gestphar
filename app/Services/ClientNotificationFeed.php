<?php
namespace App\Services;

use App\Models\User;
use App\Models\Release;
use App\Models\SupportMessage;
use Illuminate\Support\Facades\DB;

class ClientNotificationFeed
{
    public function items(User $user): array
    {
        $items = [];
        $add = function ($key, $fr, $en, $detail) use (&$items, $user) {
            $hash = substr(hash('sha256', 'gp-feed-v1:'.$user->id.':'.$key), 0, 32);
            $id = substr($hash,0,8).'-'.substr($hash,8,4).'-'.substr($hash,12,4).'-'.substr($hash,16,4).'-'.substr($hash,20);
            $items[$id] = compact('id','fr','en','detail');
        };
        foreach ($user->orders()->where('status','paid')->latest('updated_at')->limit(20)->get() as $order) {
            $add('payment:'.$order->id, 'Paiement confirmé', 'Payment confirmed', $order->reference);
            if ($order->license) $add('license:'.$order->license->id, 'Licence disponible', 'License available', $order->reference);
        }
        if ($user->notifications_updates) {
            foreach (Release::available()->latest('published_at')->limit(5)->get() as $release) {
                $add('release:'.$release->id, 'Version disponible', 'Available version', $release->version);
            }
        }
        foreach (SupportMessage::where('sender_type','admin')->whereHas('conversation', fn ($q) => $q->where('user_id',$user->id))->latest('id')->limit(20)->get() as $message) {
            $add('message:'.$message->id, 'Message administratif', 'Support message', $message->message);
        }
        $read = $user->notifications()->where('type',self::class)->whereIn('id',array_keys($items))->whereNotNull('read_at')->pluck('id')->all();
        foreach ($items as &$item) $item['read'] = in_array($item['id'],$read,true);
        return $items;
    }

    public function mark(User $user, ?string $id): void
    {
        $items = $this->items($user);
        abort_if($id !== null && !isset($items[$id]),404);
        foreach ($items as $item) {
            if ($item['read'] || ($id !== null && $id !== $item['id'])) continue;
            DB::table('notifications')->insertOrIgnore([
                'id'=>$item['id'], 'type'=>self::class, 'notifiable_type'=>$user->getMorphClass(),
                'notifiable_id'=>$user->getKey(), 'data'=>json_encode(['kind'=>'feed_receipt']),
                'read_at'=>now(), 'created_at'=>now(), 'updated_at'=>now(),
            ]);
        }
    }
}
