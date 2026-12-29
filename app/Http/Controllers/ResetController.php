<?php

namespace App\Http\Controllers;

use App\Mail\LicenseReset;

use App\Models\License;
use App\Models\Order;
use App\Models\ResetLog;
use App\Models\Setting;

use App\Services\OrderNotificationSecurityService;

use Illuminate\Http\Request;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

use Illuminate\Validation\ValidationException;

use Throwable;

class ResetController extends Controller
{
    // ============================================
    // TRADUCTION
    // ============================================

    private function tr(
        string $fr,
        string $en
    ): string {

        return app()->getLocale() === 'en'

            ? $en

            : $fr;
    }

    // ============================================
    // FORMULAIRE DE REINITIALISATION
    // ============================================

    public function index()
    {
        return response()

            ->view('reset.index')

            ->header(
                'Cache-Control',
                'private, no-store'
            )

            ->header(
                'Referrer-Policy',
                'no-referrer'
            );
    }

    // ============================================
    // REINITIALISATION CLIENT
    // ============================================

    public function process(
        Request $request
    ) {

        // ========================================
        // 01. VALIDATION
        // ========================================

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

        $email = strtolower(
            trim($validated['email'])
        );

        $code = strtoupper(
            trim($validated['code'])
        );

        // ========================================
        // 02. LIMITATION DES TENTATIVES
        // ========================================

        $rateKey = 'license-reset:' . hash(

            'sha256',

            $email

        );

        if (RateLimiter::tooManyAttempts(
            $rateKey,
            5
        )) {

            return back()->withErrors([

                'code' => $this->tr(

                    'Trop de tentatives. Veuillez réessayer ultérieurement.',

                    'Too many attempts. Please try again later.'

                ),

            ]);
        }

        RateLimiter::hit(
            $rateKey,
            900
        );

        // ========================================
        // 03. OPERATION TRANSACTIONNELLE
        // ========================================

        try {

            $license = DB::transaction(

                function () use (
                    $email,
                    $code,
                    $request
                ): License {

                    $candidate = License::query()

                        ->where(
                            'license_key',
                            $code
                        )

                        ->first();

                    if (!$candidate) {

                        $this->rejectInvalidLicense();
                    }

                    // ============================
                    // VERROUILLAGE
                    // ============================

                    $order = Order::query()

                        ->whereKey(
                            $candidate->order_id
                        )

                        ->lockForUpdate()

                        ->first();

                    $license = License::query()

                        ->whereKey(
                            $candidate->getKey()
                        )

                        ->where(
                            'order_id',
                            $candidate->order_id
                        )

                        ->where(
                            'license_key',
                            $code
                        )

                        ->lockForUpdate()

                        ->first();

                    if (

                        !$order

                        || !$license

                        || strtolower(
                            trim($order->email)
                        ) !== $email

                    ) {

                        $this->rejectInvalidLicense();
                    }

                    // ============================
                    // PROPRIETE DE LA COMMANDE
                    // ============================

                    $user = $request->user();

                    $ownsOrder =

                        $user !== null

                        && $order->user_id !== null

                        && (int) $order->user_id
                            === (int) $user->id;

                    // ============================
                    // RECUPERATION DES ACHATS
                    // ============================

                    $recovery = $request

                        ->session()

                        ->get(
                            'recovered_orders',
                            []
                        );

                    $recoveredIds = array_map(

                        'intval',

                        (array) (
                            $recovery['ids'] ?? []
                        )

                    );

                    $hasRecoveryAccess =

                        ($recovery['expires_at'] ?? 0)
                            > now()->timestamp

                        && in_array(

                            (int) $order->id,

                            $recoveredIds,

                            true

                        )

                        && (int) $request

                            ->session()

                            ->get(

                                'authorized_orders.'
                                    . $order->id,

                                0

                            ) > now()->timestamp;

                    if (

                        !$ownsOrder

                        && !$hasRecoveryAccess

                    ) {

                        throw ValidationException::withMessages([

                            'code' => $this->tr(

                                'Veuillez d’abord vérifier votre adresse e-mail depuis la page Récupérer mes achats.',

                                'Please verify your email address using the Recover my purchases page first.'

                            ),

                        ]);
                    }

                    $license->setRelation(

                        'order',

                        $order

                    );

                    // ============================
                    // VERIFICATION DU PAIEMENT
                    // ============================

                    if (!$license->isActive()) {

                        throw ValidationException::withMessages([

                            'code' => $this->tr(

                                'Cette licence ne peut pas être réinitialisée. Contactez le support.',

                                'This license cannot be reset. Please contact support.'

                            ),

                        ]);
                    }

                    // ============================
                    // VERIFICATION DE LA STATION
                    // ============================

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

                    // ============================
                    // QUOTA ET DELAI DE 24 HEURES
                    // ============================

                    if (!$license->canReset()) {

                        throw ValidationException::withMessages([

                            'code' => $this->tr(

                                'Limite de réinitialisation atteinte ou délai de 24 heures non respecté.',

                                'Reset limit reached or the 24-hour waiting period has not elapsed.'

                            ),

                        ]);
                    }

                    // ============================
                    // REINITIALISATION CONDITIONNELLE
                    // ============================

                    $updated = License::query()

                        ->whereKey(
                            $license->getKey()
                        )

                        ->where(
                            'order_id',
                            $order->getKey()
                        )

                        ->where(
                            'license_key',
                            $code
                        )

                        ->where(
                            'machine_id',
                            $license->machine_id
                        )

                        ->where(
                            'reset_count',
                            $license->reset_count
                        )

                        ->whereColumn(

                            'reset_count',

                            '<',

                            'max_resets'

                        )

                        ->update([

                            'machine_id' =>
                                null,

                            'activated_at' =>
                                null,

                            'reset_count' =>
                                $license->reset_count + 1,

                            'last_reset_at' =>
                                now(),

                        ]);

                    if ($updated !== 1) {

                        throw ValidationException::withMessages([

                            'code' => $this->tr(

                                'La licence a été modifiée. Veuillez réessayer.',

                                'The license has changed. Please try again.'

                            ),

                        ]);
                    }

                    // ============================
                    // JOURNALISATION
                    // ============================

                    ResetLog::create([

                        'license_id' =>
                            $license->getKey(),

                        'reset_by' =>
                            'client',

                        'ip_address' =>
                            $request->ip(),

                    ]);

                    return $license->fresh(
                        'order'
                    );

                },

                3

            );

        } catch (ValidationException $exception) {

            throw $exception;

        } catch (Throwable $exception) {

            Log::error(

                'GESTPHAR: license reset failed.',

                [

                    'exception' =>
                        get_class($exception),

                ]

            );

            return back()->withErrors([

                'code' => $this->tr(

                    'Service temporairement indisponible. Veuillez réessayer.',

                    'Service temporarily unavailable. Please try again later.'

                ),

            ]);
        }

        // ========================================
        // 04. NOTIFICATION APRES TRANSACTION
        // ========================================

        $this->sendResetNotification(
            $license
        );

        // ========================================
        // 05. CONFIRMATION
        // ========================================

        return back()

            ->with(

                'success',

                $this->tr(

                    'Votre licence a été réinitialisée. Vous pouvez maintenant activer GESTPHAR sur votre nouvel ordinateur.',

                    'Your license has been reset. You can now activate GESTPHAR on your new computer.'

                )

            )

            ->with(

                'remaining_resets',

                $license->remainingResets()

            );
    }

    // ============================================
    // NOTIFICATION SECURISEE
    // ============================================

    private function sendResetNotification(
        License $license
    ): void {
        if (config('gestphar-mail.enabled', false) !== true) return;


        try {

            $security = app(
                OrderNotificationSecurityService::class
            );

            if (!$security->sendingAllowed()) {

                return;
            }

            if (!Setting::boolean(
                'notify_reset',
                true
            )) {

                return;
            }

            $order = $license->order;

            if (!$order instanceof Order) {

                return;
            }

            $email = $security->normalizeRecipient(
                $order->email
            );

            if ($email === null) {

                return;
            }

            Mail::mailer('smtp')

                ->to($email)

                ->locale(
                    $order->notificationLocale()
                )

                ->send(
                    new LicenseReset($license)
                );

        } catch (Throwable $exception) {

            Log::warning(

                'GESTPHAR: reset notification failed.',

                [

                    'license_id' =>
                        $license->getKey(),

                    'exception' =>
                        get_class($exception),

                ]

            );
        }
    }

    // ============================================
    // REFUS GENERIQUE
    // ============================================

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