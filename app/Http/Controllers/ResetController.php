<?php

namespace App\Http\Controllers;

use App\Mail\LicenseReset;
use App\Models\License;
use App\Models\Order;
use App\Models\ResetLog;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class ResetController extends Controller
{
    private function tr(string $fr, string $en): string
    {
        return app()->getLocale() === 'en'
            ? $en
            : $fr;
    }

    /**
     * Afficher le formulaire de réinitialisation.
     */
    public function index()
    {
        return response()
            ->view('reset.index')
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }

    /**
     * Réinitialiser une licence client.
     */
    public function process(Request $request)
    {
        $validated = $request->validate([
            'email' => [
                'required',
                'email',
                'max:255',
            ],
            'code' => [
                'required',
                'string',
                'max:100',
            ],
        ]);

        $email = strtolower(trim($validated['email']));
        $code = strtoupper(trim($validated['code']));

        // Limiter les tentatives par adresse e-mail.
        $rateKey = 'license-reset:' . hash(
            'sha256',
            $email
        );

        if (RateLimiter::tooManyAttempts($rateKey, 5)) {

            return back()->withErrors([
                'code' => $this->tr(
                    'Trop de tentatives. Veuillez réessayer ultérieurement.',
                    'Too many attempts. Please try again later.'
                ),
            ]);
        }

        RateLimiter::hit($rateKey, 900);

        try {

            $license = DB::transaction(function () use (
                $email,
                $code,
                $request
            ) {

                $candidate = License::where(
                    'license_key',
                    $code
                )->first();

                if (!$candidate) {
                    $this->rejectInvalidLicense();
                }

                // Verrouiller la commande avant la licence.
                $order = Order::whereKey(
                    $candidate->order_id
                )
                    ->lockForUpdate()
                    ->first();

                $license = License::whereKey(
                    $candidate->id
                )
                    ->where('license_key', $code)
                    ->lockForUpdate()
                    ->first();

                if (
                    !$order ||
                    !$license ||
                    strtolower(trim($order->email)) !== $email
                ) {
                    $this->rejectInvalidLicense();
                }

                // Vérifier la possession du compte ou
                // l'autorisation obtenue par récupération.

                $user = $request->user();

                $ownsOrder = $user
                    && $order->user_id !== null
                    && (int) $order->user_id === (int) $user->id;

                $recovery = $request->session()->get(
                    'recovered_orders',
                    []
                );

                $recoveredIds = array_map(
                    'intval',
                    (array) ($recovery['ids'] ?? [])
                );

                $hasRecoveryAccess =
                    ($recovery['expires_at'] ?? 0) > now()->timestamp
                    && in_array(
                        (int) $order->id,
                        $recoveredIds,
                        true
                    )
                    && (int) $request->session()->get(
                        'authorized_orders.' . $order->id,
                        0
                    ) > now()->timestamp;

                if (!$ownsOrder && !$hasRecoveryAccess) {

                    throw ValidationException::withMessages([
                        'code' => $this->tr(
                            'Veuillez d’abord vérifier votre adresse e-mail depuis la page Récupérer mes achats.',
                            'Please verify your email address using the Recover my purchases page first.'
                        ),
                    ]);
                }

                $license->setRelation('order', $order);

                // Vérifier le paiement et le blocage.
                if (!$license->isActive()) {

                    throw ValidationException::withMessages([
                        'code' => $this->tr(
                            'Cette licence ne peut pas être réinitialisée. Contactez le support.',
                            'This license cannot be reset. Please contact support.'
                        ),
                    ]);
                }

                if (!$license->hasMachine()) {

                    throw ValidationException::withMessages([
                        'code' => $this->tr(
                            'Cette licence est déjà disponible pour une nouvelle activation.',
                            'This license is already available for a new activation.'
                        ),
                    ]);
                }

                if ($license->isMachineBlocked()) {

                    throw ValidationException::withMessages([
                        'code' => $this->tr(
                            'Cette station est bloquée. Contactez le support.',
                            'This workstation is blocked. Please contact support.'
                        ),
                    ]);
                }

                if (!$license->canReset()) {

                    throw ValidationException::withMessages([
                        'code' => $this->tr(
                            'Limite de réinitialisation atteinte ou délai de 24 heures non respecté.',
                            'Reset limit reached or the 24-hour waiting period has not elapsed.'
                        ),
                    ]);
                }

                // Réinitialisation conditionnelle pour
                // empêcher deux opérations concurrentes.

                $updated = License::whereKey($license->id)
                    ->where('license_key', $code)
                    ->where('machine_id', $license->machine_id)
                    ->where('reset_count', $license->reset_count)
                    ->whereColumn('reset_count', '<', 'max_resets')
                    ->update([
                        'machine_id' => null,
                        'activated_at' => null,
                        'reset_count' => $license->reset_count + 1,
                        'last_reset_at' => now(),
                    ]);

                if ($updated !== 1) {

                    throw ValidationException::withMessages([
                        'code' => $this->tr(
                            'La licence a été modifiée. Veuillez réessayer.',
                            'The license has changed. Please try again.'
                        ),
                    ]);
                }

                ResetLog::create([
                    'license_id' => $license->id,
                    'reset_by' => 'client',
                    'ip_address' => $request->ip(),
                ]);

                return $license->fresh('order');

            }, 3);

        } catch (ValidationException $e) {

            throw $e;

        } catch (\Exception $e) {

            Log::error('GESTPHAR license reset failed', [
                'exception' => get_class($e),
            ]);

            return back()->withErrors([
                'code' => $this->tr(
                    'Service temporairement indisponible. Veuillez réessayer.',
                    'Service temporarily unavailable. Please try again.'
                ),
            ]);
        }

        // Envoyer la notification après la transaction.
        try {

            if (Setting::get('notify_reset', 'true') === 'true') {

                Mail::to($license->order->email)
                    ->send(new LicenseReset($license));
            }

        } catch (\Exception $e) {

            Log::warning('GESTPHAR reset email failed', [
                'license_id' => $license->id,
                'exception' => get_class($e),
            ]);
        }

        return back()
            ->with('success', $this->tr(
                'Votre licence a été réinitialisée. Vous pouvez maintenant activer GESTPHAR sur votre nouvel ordinateur.',
                'Your license has been reset. You can now activate GESTPHAR on your new computer.'
            ))
            ->with(
                'remaining_resets',
                $license->remainingResets()
            );
    }

    /**
     * Réponse générique pour les identifiants invalides.
     */
    private function rejectInvalidLicense(): never
    {
        throw ValidationException::withMessages([
            'code' => $this->tr(
                'Les informations de licence fournies sont invalides.',
                'The provided license information is invalid.'
            ),
        ]);
    }
}