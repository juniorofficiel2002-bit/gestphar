<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Mail\LicenseBlocked;
use App\Mail\LicenseUnblocked;
use App\Mail\LicenseReset;
use App\Models\Order;
use App\Models\License;
use App\Models\ResetLog;
use App\Models\Setting;
use App\Models\User;
use App\Services\LicenseGeneratorService;
use App\Services\PaymentConfirmationService;
use App\Services\OrderNotificationService;
use App\Services\OrderNotificationSecurityService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class ViewOrder extends ViewRecord
{
    protected static string $resource =
        OrderResource::class;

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
    // VERIFICATION ADMINISTRATIVE
    // ============================================

    private function ensureAdmin(): void
    {
        $user = auth()->user();

        abort_unless(

            $user instanceof User

            && User::query()

                ->whereKey($user->getKey())

                ->where('is_admin', true)

                ->exists(),

            403

        );
    }

    // ============================================
    // NOTIFICATION DE REUSSITE
    // ============================================

    private function notifySuccess(
        string $fr,
        string $en
    ): void {

        Notification::make()

            ->title(
                $this->tr($fr, $en)
            )

            ->success()

            ->send();
    }

    // ============================================
    // REFUS D'UNE OPERATION
    // ============================================

    private function reject(
        string $fr,
        string $en
    ): never {

        throw ValidationException::withMessages([

            'order' =>
                $this->tr($fr, $en),

        ]);
    }

    // ============================================
    // NOTIFICATIONS DE GESTION DES LICENCES
    // ============================================

    private function sendNotification(
        Order $order,
        string $setting,
        callable $mail
    ): void {
        if (config('gestphar-mail.enabled', false) !== true) return;


        try {

            $security = app(
                OrderNotificationSecurityService::class
            );

            if (!$security->sendingAllowed()) {

                return;
            }

            if (

                Setting::get(
                    $setting,
                    'true'
                ) !== 'true'

            ) {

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
                    $mail()
                );

        } catch (Throwable $exception) {

            Log::warning(

                'GESTPHAR : notification administrative non envoyée.',

                [

                    'order_id' =>
                        $order->getKey(),

                    'notification' =>
                        $setting,

                    'exception' =>
                        get_class($exception),

                ]

            );

            Notification::make()

                ->title(
                    $this->tr(

                        'Opération enregistrée, mais e-mail non envoyé.',

                        'Operation saved, but email could not be sent.'

                    )
                )

                ->warning()

                ->send();
        }
    }

    // ============================================
    // ACTIONS ADMINISTRATIVES
    // ============================================

    protected function getHeaderActions(): array
    {
        return [

            // ====================================
            // 1. CONFIRMATION MANUELLE
            // ====================================

            Action::make('marquerPayee')

                ->label(
                    $this->tr(
                        'Confirmer le paiement',
                        'Confirm payment'
                    )
                )

                ->icon('heroicon-o-check-circle')

                ->color('success')

                ->modalHeading(
                    $this->tr(

                        'Confirmer manuellement le paiement',

                        'Manually confirm payment'

                    )
                )

                ->modalDescription(
                    $this->tr(

                        'Vérifiez impérativement que le paiement a été reçu avant de confirmer cette commande. Cette action ne déclenche aucun prélèvement SimplyPaye.',

                        'Verify that payment has been received before confirming this order. This action does not initiate a SimplyPaye charge.'

                    )
                )

                ->schema([

                    \Filament\Forms\Components\TextInput::make('received_amount')
                        ->label($this->tr('Montant recu', 'Received amount'))
                        ->required()->numeric()->minValue(0),

                    \Filament\Forms\Components\TextInput::make('received_currency')
                        ->label($this->tr('Devise recue (USD ou CDF)', 'Received currency (USD or CDF)'))
                        ->required()->maxLength(3),

                    Textarea::make('reason')

                        ->label(
                            $this->tr(
                                'Motif de confirmation',
                                'Confirmation reason'
                            )
                        )

                        ->required()

                        ->minLength(10)

                        ->maxLength(500)

                        ->rows(4),

                ])

                ->requiresConfirmation()

                ->visible(

                    fn (Order $record): bool =>

                        in_array(

                            $record->status,

                            [
                                Order::STATUS_PENDING,
                                Order::STATUS_FAILED,
                            ],

                            true

                        )

                )

                ->action(function (
                    Order $record,
                    array $data
                ): void {

                    $this->ensureAdmin();

                    try {
                        DB::transaction(function () use ($record, $data): void {
                            $locked = Order::query()->whereKey($record->getKey())->lockForUpdate()->firstOrFail();
                            $received = trim((string) $data['received_amount']);
                            $expected = (string) $locked->amount;
                            $normalize = static function (string $value): ?string {
                                if (!preg_match('/^([0-9]+)(?:\.([0-9]{1,2}))?$/D', $value, $parts)) {
                                    return null;
                                }
                                return (ltrim($parts[1], '0') ?: '0') . '.' . str_pad($parts[2] ?? '', 2, '0');
                            };
                            if ($normalize($received) === null || $normalize($received) !== $normalize($expected)
                                || strtoupper(trim((string) $data['received_currency'])) !== strtoupper((string) $locked->currency)) {
                                throw ValidationException::withMessages(['received_amount' => $this->tr('Montant ou devise incorrects.', 'Incorrect amount or currency.')]);
                            }
                            app(PaymentConfirmationService::class)->confirmManually($locked, $data['reason']);
                        });
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title($this->tr('Confirmation refusee', 'Confirmation refused'))
                            ->body(implode(' ', $exception->validator->errors()->all()))->send();
                        return;
                    }

                    $record->refresh();

                    $this->notifySuccess(

                        'Confirmation enregistrée. Licence disponible.',

                        'Confirmation recorded. License available.'

                    );

                }),

            // ====================================
            // 2. RENVOI SECURISE DE LA LICENCE
            // ====================================

            Action::make('renvoyerLicence')

                ->label(
                    $this->tr(
                        'Renvoyer la licence',
                        'Resend license'
                    )
                )

                ->icon('heroicon-o-envelope')

                ->color('info')

                ->modalHeading(
                    $this->tr(

                        'Renvoyer la licence au client',

                        'Resend the license to the customer'

                    )
                )

                ->modalDescription(
                    $this->tr(

                        'La même clé sera renvoyée au destinataire enregistré. Aucun nouveau paiement ni point de fidélité ne sera généré.',

                        'The same license key will be sent to the registered recipient. No new payment or loyalty points will be generated.'

                    )
                )

                ->schema([

                    Textarea::make('reason')

                        ->label(
                            $this->tr(
                                'Motif du renvoi',
                                'Resend reason'
                            )
                        )

                        ->required()

                        ->minLength(10)

                        ->maxLength(500)

                        ->rows(4),

                ])

                ->requiresConfirmation()

                ->visible(

                    fn (Order $record): bool =>

                        $record->hasRecordedConfirmation()

                        && $record->hasLicense()

                )

                ->action(function (
                    Order $record,
                    array $data
                ): void {

                    $this->ensureAdmin();

                    app(OrderNotificationService::class)

                        ->registerManualResend(

                            $record,

                            $data['reason']

                        );

                    $record->refresh();

                    $this->notifySuccess(

                        'Demande de renvoi enregistrée.',

                        'Resend request registered.'

                    );

                }),

            // ====================================
            // 3. GENERER UNE LICENCE MANQUANTE
            // ====================================

            Action::make('genererLicenceManquante')

                ->label(
                    $this->tr(

                        'Générer la licence manquante',

                        'Generate missing license'

                    )
                )

                ->icon('heroicon-o-key')

                ->color('warning')

                ->requiresConfirmation()

                ->modalDescription(
                    $this->tr(

                        'La commande doit disposer d’une confirmation financière valide.',

                        'The order must have a valid payment confirmation.'

                    )
                )

                ->visible(

                    fn (Order $record): bool =>

                        $record->isPaid()

                        && $record->hasRecordedConfirmation()

                        && !$record->hasLicense()

                )

                ->action(function (
                    Order $record
                ): void {

                    $this->ensureAdmin();

                    app(LicenseGeneratorService::class)

                        ->createForOrder(
                            $record
                        );

                    $record->refresh();

                    $this->notifySuccess(

                        'Licence disponible.',

                        'License available.'

                    );

                }),

            // ====================================
            // 4. BLOQUER LA LICENCE
            // ====================================

            Action::make('bloquerLicence')

                ->label(
                    $this->tr(

                        'Bloquer la licence',

                        'Block license'

                    )
                )

                ->icon('heroicon-o-lock-closed')

                ->color('danger')

                ->requiresConfirmation()

                ->visible(

                    fn (Order $record): bool =>

                        $record->isPaid()

                        && $record->hasLicense()

                )

                ->action(function (
                    Order $record
                ): void {

                    $this->ensureAdmin();

                    $order = DB::transaction(

                        function () use (
                            $record
                        ): Order {

                            $order = Order::query()

                                ->whereKey(
                                    $record->getKey()
                                )

                                ->lockForUpdate()

                                ->firstOrFail();

                            if (

                                !$order->isPaid()

                                || !$order->hasLicense()

                            ) {

                                $this->reject(

                                    'Cette licence ne peut pas être blosMC�e.',

                                    'This license cannot be blocked.'

                                );
                            }

                            $order->forceFill([

                                'status' =>
                                    Order::STATUS_BLOCKED,

                            ])->saveOrFail();

                            return $order->fresh(
                                'license'
                            );

                        },

                        3

                    );

                    $this->sendNotification(

                        $order,

                        'notify_block',

                        fn () => new LicenseBlocked(

                            $order->license,

                            $this->tr(

                                'BlosMC�e par l’administrateur',

                                'Blocked by the administrator'

                            )

                        )

                    );

                    $record->refresh();

                    $this->notifySuccess(

                        'Licence bloquée.',

                        'License blocked.'

                    );

                }),

            // ====================================
            // 5. DEBLOQUER LA LICENCE
            // ====================================

            Action::make('debloquerLicence')

                ->label(
                    $this->tr(

                        'Débloquer la licence',

                        'Unblock license'

                    )
                )

                ->icon('heroicon-o-lock-open')

                ->color('success')

                ->requiresConfirmation()

                ->modalDescription(
                    $this->tr(

                        'La licence doit correspondre à une commande précédemment confirmée.',

                        'The license must belong to a previously confirmed order.'

                    )
                )

                ->visible(

                    fn (Order $record): bool =>

                        $record->isBlocked()

                        && $record->hasLicense()

                )

                ->action(function (
                    Order $record
                ): void {

                    $this->ensureAdmin();

                    $order = DB::transaction(

                        function () use (
                            $record
                        ): Order {

                            $order = Order::query()

                                ->whereKey(
                                    $record->getKey()
                                )

                                ->lockForUpdate()

                                ->firstOrFail();

                            if (

                                !$order->isBlocked()

                                || !$order->hasLicense()

                            ) {

                                $this->reject(

                                    'Cette licence ne peut pas être débloquée.',

                                    'This license cannot be unblocked.'

                                );
                            }

                            // Ne pas modifier les preuves
                            // de confirmation existantes.

                            $order->forceFill([

                                'status' =>
                                    Order::STATUS_PAID,

                            ]);

                            if (
                                !$order->hasRecordedConfirmation()
                            ) {

                                $this->reject(

                                    'La confirmation financière doit être régularisée.',

                                    'The payment confirmation must be reconciled.'

                                );
                            }

                            $order->saveOrFail();

                            return $order->fresh(
                                'license'
                            );

                        },

                        3

                    );

                    $this->sendNotification(

                        $order,

                        'notify_unblock',

                        fn () => new LicenseUnblocked(
                            $order->license
                        )

                    );

                    $record->refresh();

                    $this->notifySuccess(

                        'Licence déblosMC�e.',

                        'License unblocked.'

                    );

                }),

            // ====================================
            // 6. CHANGEMENT DE STATION
            // ====================================

            Action::make('reinitialiserLicence')

                ->label(
                    $this->tr(

                        'Réinitialiser la station',

                        'Reset workstation'

                    )
                )

                ->icon('heroicon-o-arrow-path')

                ->color('warning')

                ->requiresConfirmation()

                ->modalHeading(
                    $this->tr(

                        'Autoriser un changement de station',

                        'Authorize workstation transfer'

                    )
                )

                ->modalDescription(
                    $this->tr(

                        'La licence sera dissociée de son ordinateur actuel. Le client conservera sa clé sans effectuer un nouveau paiement.',

                        'The license will be detached from its current computer. The customer will keep the key without making another payment.'

                    )
                )

                ->visible(

                    fn (Order $record): bool =>

                        $record->isPaid()

                        && $record->license !== null

                        && filled(
                            $record->license->machine_id
                        )

                )

                ->action(function (
                    Order $record
                ): void {

                    $this->ensureAdmin();

                    $order = DB::transaction(

                        function () use (
                            $record
                        ): Order {

                            $order = Order::query()

                                ->whereKey(
                                    $record->getKey()
                                )

                                ->lockForUpdate()

                                ->firstOrFail();

                            if (!$order->isPaid()) {

                                $this->reject(

                                    'Cette commande ne permet pas un changement de station.',

                                    'This order does not allow a workstation transfer.'

                                );
                            }

                            $license = License::query()

                                ->where(
                                    'order_id',
                                    $order->getKey()
                                )

                                ->lockForUpdate()

                                ->firstOrFail();

                            if (
                                blank($license->machine_id)
                            ) {

                                $this->reject(

                                    'Aucune station n’est actuellement associée.',

                                    'No workstation is currently associated.'

                                );
                            }

                            // Conserver la meme cle.

                            $license->forceFill([

                                'machine_id' =>
                                    null,

                                'activated_at' =>
                                    null,

                            ])->saveOrFail();

                            // Enregistrer l'intervention.

                            ResetLog::create([

                                'license_id' =>
                                    $license->getKey(),

                                'reset_by' =>
                                    'admin',

                                'ip_address' =>
                                    request()->ip(),

                            ]);

                            return $order->fresh(
                                'license'
                            );

                        },

                        3

                    );

                    $this->sendNotification(

                        $order,

                        'notify_reset',

                        fn () => new LicenseReset(
                            $order->license
                        )

                    );

                    $record->refresh();

                    $this->notifySuccess(

                        'Changement de station autorisé sans nouveau paiement.',

                        'Workstation transfer authorized without additional payment.'

                    );

                }),

        ];
    }
}