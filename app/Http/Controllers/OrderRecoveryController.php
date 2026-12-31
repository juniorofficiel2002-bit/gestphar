<?php

namespace App\Http\Controllers;

use App\Mail\OrderRecovery;
use App\Models\Order;
use App\Models\OrderRecoveryToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;

class OrderRecoveryController extends Controller
{
    /**
     * Afficher le formulaire de récupération.
     */
    public function index()
    {
        return view('recovery.index');
    }

    /**
     * Envoyer un lien sécurisé de récupération.
     */
    public function send(Request $request)
    {
        $isFrench = app()->getLocale() !== 'en';

        $validated = $request->validate([
            'email' => 'required|string|email|max:255',
        ]);

        $email = strtolower(trim($validated['email']));

        $locale = $isFrench ? 'fr' : 'en';

        // Réponse identique, que des achats existent ou non.
        $message = $isFrench
            ? 'Si des achats correspondent à cette adresse, un lien sécurisé vous sera envoyé.'
            : 'If purchases match this email address, a secure link will be sent to you.';

        // Limitation des tentatives par adresse e-mail.
        $emailKey = 'order-recovery-email:' . hash(
            'sha256',
            $email
        );

        // Limitation des tentatives par adresse IP.
        $ipKey = 'order-recovery-ip:' . hash(
            'sha256',
            (string) $request->ip()
        );

        if (
            RateLimiter::tooManyAttempts($emailKey, 3) ||
            RateLimiter::tooManyAttempts($ipKey, 10)
        ) {
            return back()->with('success', $message);
        }

        RateLimiter::hit($emailKey, 900);
        RateLimiter::hit($ipKey, 900);

        $lock = Cache::lock(
            'order-recovery-lock:' . hash('sha256', $email),
            60
        );

        if (!$lock->get()) {
            return back()->with('success', $message);
        }

        try {

            $hasOrders = Order::whereRaw(
                'LOWER(email) = ?',
                [$email]
            )->exists();

            if ($hasOrders) {

                // Générer un jeton cryptographiquement sécurisé.
                $token = bin2hex(random_bytes(32));

                $expiresAt = now()->addMinutes(15);

                DB::transaction(function () use (
                    $email,
                    $token,
                    $locale,
                    $expiresAt,
                    $request
                ) {

                    // Invalider les anciens jetons inutilisés.
                    OrderRecoveryToken::where('email', $email)
                        ->whereNull('used_at')
                        ->update([
                            'used_at' => now(),
                        ]);

                    OrderRecoveryToken::create([
                        'email' => $email,

                        'token_hash' =>
                            OrderRecoveryToken::hashToken($token),

                        'locale' => $locale,

                        'expires_at' => $expiresAt,

                        'ip_address' => $request->ip(),
                    ]);

                });

                // Créer le lien signé.
                $recoveryUrl = URL::temporarySignedRoute(
                    'recovery.confirm',
                    $expiresAt,
                    [
                        'token' => $token,
                    ]
                );

                Mail::to($email)->send(
                    new OrderRecovery(
                        $recoveryUrl,
                        $locale,
                        15
                    )
                );
            }

        } catch (\Exception $e) {

            // Ne jamais enregistrer le jeton ou l'adresse
            // e-mail du client dans les journaux.
            Log::warning('GESTPHAR order recovery failed', [
                'exception' => get_class($e),
            ]);

        } finally {

            $lock->release();

        }

        return back()->with('success', $message);
    }

    /**
     * Vérifier le lien et afficher la confirmation.
     *
     * Le jeton n'est pas consommé lors de cette requête GET.
     */
    public function confirm(Request $request)
    {
        $isFrench = app()->getLocale() !== 'en';

        abort_unless(
            $request->hasValidSignature(),
            403,
            $isFrench
                ? 'Ce lien est invalide ou a expiré.'
                : 'This link is invalid or has expired.'
        );

        $token = $request->query('token');

        abort_unless(
            is_string($token) &&
            preg_match('/^[a-f0-9]{64}$/', $token),
            403
        );

        $recoveryToken = OrderRecoveryToken::where(
            'token_hash',
            OrderRecoveryToken::hashToken($token)
        )
            ->active()
            ->first();

        abort_unless(
            $recoveryToken !== null,
            403,
            $isFrench
                ? 'Ce lien est invalide, expiré ou déjà utilisé.'
                : 'This link is invalid, expired or already used.'
        );

        // Conserver uniquement l'empreinte dans la session.
        $request->session()->put('order_recovery_pending', [
            'token_hash' => $recoveryToken->token_hash,
            'expires_at' => $recoveryToken->expires_at->timestamp,
        ]);

        return response()
            ->view('recovery.confirm')
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /**
     * Consommer le jeton et autoriser les achats.
     */
    public function recover(Request $request)
    {
        $isFrench = app()->getLocale() !== 'en';

        $pending = $request->session()->get(
            'order_recovery_pending'
        );

        if (
            !is_array($pending) ||
            empty($pending['token_hash']) ||
            ($pending['expires_at'] ?? 0) <= now()->timestamp
        ) {
            return redirect()
                ->route('recovery.index')
                ->withErrors([
                    'recovery' => $isFrench
                        ? 'Votre demande a expiré.'
                        : 'Your request has expired.',
                ]);
        }

        $result = DB::transaction(function () use ($pending, $request) {

            $recoveryToken = OrderRecoveryToken::where(
                'token_hash',
                $pending['token_hash']
            )
                ->lockForUpdate()
                ->first();

            if (
                !$recoveryToken ||
                !$recoveryToken->isValid()
            ) {
                return null;
            }

            if (!$recoveryToken->consume()) {
                return null;
            }

            // Récupérer les commandes associées à l'adresse
            // dont la possession vient d'être vérifiée.
            $orderIds = Order::whereRaw(
                'LOWER(email) = ?',
                [$recoveryToken->email]
            )->pluck('id')->all();

            $user = $request->user();
            if ($user && !$user->is_admin && strcasecmp($user->email, $recoveryToken->email) === 0) {
                Order::query()->whereIn('id', $orderIds)
                    ->whereNull('user_id')->where('status', 'paid')
                    ->update(['user_id' => $user->id]);
            }

            return [
                'order_ids' => $orderIds,
            ];

        });

        $request->session()->forget(
            'order_recovery_pending'
        );

        if ($result === null) {

            return redirect()
                ->route('recovery.index')
                ->withErrors([
                    'recovery' => $isFrench
                        ? 'Ce lien est invalide ou déjà utilisé.'
                        : 'This link is invalid or already used.',
                ]);
        }

        // Renouveler l'identifiant de session.
        $request->session()->regenerate(true);

        $expiresAt = now()->addMinutes(30)->timestamp;

        foreach ($result['order_ids'] as $orderId) {

            $request->session()->put(
                'authorized_orders.' . $orderId,
                $expiresAt
            );

        }

        $request->session()->put('recovered_orders', [
            'ids' => $result['order_ids'],
            'expires_at' => $expiresAt,
        ]);

        return redirect()
            ->route('recovery.orders');
    }

    /**
     * Afficher les commandes récupérées.
     */
    public function orders(Request $request)
    {
        $isFrench = app()->getLocale() !== 'en';

        $recovery = $request->session()->get(
            'recovered_orders'
        );

        if (
            !is_array($recovery) ||
            ($recovery['expires_at'] ?? 0) <= now()->timestamp
        ) {

            $request->session()->forget('recovered_orders');

            return redirect()
                ->route('recovery.index')
                ->withErrors([
                    'recovery' => $isFrench
                        ? 'Votre autorisation a expiré.'
                        : 'Your authorization has expired.',
                ]);
        }

        $authorizedIds = array_filter(
            $recovery['ids'] ?? [],
            function ($orderId) use ($request) {

                return (int) $request->session()->get(
                    'authorized_orders.' . $orderId,
                    0
                ) > now()->timestamp;

            }
        );

        $orders = Order::whereIn('id', $authorizedIds)
            ->with('license')
            ->latest()
            ->get();

        return response()
            ->view('recovery.orders', [
                'orders' => $orders,
            ])
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}