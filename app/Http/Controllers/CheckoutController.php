<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class CheckoutController extends Controller
{
    public function index()
    {
        $features = array_filter(
            explode("\n", Setting::get('checkout_features', "100% hors-ligne\nGestion des stocks\nFactures PDF\nSauvegardes automatiques"))
        );

        return view('checkout.index', [
            'priceCdf' => Setting::get('price_cdf', '500000'),
            'priceUsd' => Setting::get('price_usd', '180'),
            'defaultCurrency' => Setting::get('default_currency') ?: 'CDF',
            'features' => $features,
        ]);
    }

    public function process(Request $request)
    {
        // Fournir une valeur par défaut si le champ currency est absent ou vide
        $request->merge([
            'currency' => $request->input('currency') ?: 'CDF',
        ]);

        $validated = $request->validate([
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:20',
            'currency' => 'required|in:CDF,USD',
        ]);

        $phoneNumber = preg_replace('/[^0-9]/', '', $validated['phone']);
        if (str_starts_with($phoneNumber, '0')) {
            $phoneNumber = substr($phoneNumber, 1);
        }
        if (!str_starts_with($phoneNumber, '243')) {
            $phoneNumber = '243' . $phoneNumber;
        }

        $currency = $validated['currency'];
        $amount = $currency === 'USD'
            ? (int) Setting::get('price_usd', 180)
            : (int) Setting::get('price_cdf', 500000);

        $reference = 'INV-' . strtoupper(Str::random(8));

        $order = Order::create([
            'reference' => $reference,
            'email' => $validated['email'],
            'phone' => $phoneNumber,
            'amount' => $amount,
            'currency' => $currency,
            'status' => 'pending',
        ]);

        try {
            $mode = config('services.simplypaye.mode', 'production');
            $endpoint = $mode === 'production' ? '/api/simply-production' : '/api/simply-sandbox';

            $response = Http::withHeaders([
                'X-API-Key' => config('services.simplypaye.api_key'),
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->post(config('services.simplypaye.base_url') . $endpoint, [
                'merchantCode' => config('services.simplypaye.merchant_code'),
                'phone' => $phoneNumber,
                'amount' => (string) $amount,
                'currency' => $currency,
                'reference' => $reference,
                'callback_url' => route('webhook.simplypaye'),
            ]);

            if ($response->failed()) {
                throw new \Exception('Erreur SimplyPaye (HTTP ' . $response->status() . ') : ' . $response->body());
            }

            $data = $response->json();
            $order->update(['simplypaye_order_number' => $data['orderNumber'] ?? null]);

            return redirect()->route('checkout.success', ['reference' => $order->reference])
                ->with('info', 'Une demande de paiement a été envoyée sur votre téléphone.');

        } catch (\Exception $e) {
            $order->update(['status' => 'failed']);
            return back()->withErrors(['payment' => 'Erreur de paiement : ' . $e->getMessage()]);
        }
    }
}