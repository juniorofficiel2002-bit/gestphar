<?php

namespace App\Http\Controllers;

use App\Mail\OrderConfirmation;
use App\Models\Order;
use App\Models\Setting;
use App\Services\LicenseGeneratorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class WebhookController extends Controller
{
    public function handle(Request $request, LicenseGeneratorService $licenseService)
    {
        $secret = config('services.simplypaye.webhook_secret');
        if ($secret) {
            $signature = $request->header('X-SimplyPaye-Signature');
            $expected = 'sha256=' . hash_hmac('sha256', $request->getContent(), $secret);

            if (!$signature || !hash_equals($expected, $signature)) {
                Log::warning('Webhook SimplyPaye : signature invalide');
                return response()->json(['message' => 'Signature invalide'], 401);
            }
        }

        $payload = $request->all();
        $event = $payload['event'] ?? null;
        $data = $payload['data'] ?? [];
        $reference = $data['reference'] ?? null;
        $status = $data['status'] ?? null;

        if (!$reference) {
            return response()->json(['error' => 'Référence manquante'], 400);
        }

        $order = Order::where('reference', $reference)->first();
        if (!$order) {
            return response()->json(['error' => 'Commande introuvable'], 404);
        }

        if ($order->isPaid()) {
            return response()->json(['status' => 'already_processed'], 200);
        }

        if ($event === 'payment.success' || $status === 'success' || $status === 'paid') {
            $order->update(['status' => 'paid']);
            // L'observateur génère la licence automatiquement

            if (Setting::get('notify_activation', 'true') === 'true') {
                try {
                    Mail::to($order->email)->send(new OrderConfirmation($order->fresh()));
                } catch (\Exception $e) {
                    Log::error('Erreur envoi email : ' . $e->getMessage());
                }
            }
        } elseif ($event === 'payment.failed' || $status === 'failed') {
            $order->update(['status' => 'failed']);
        }

        return response()->json(['received' => true], 200);
    }
}