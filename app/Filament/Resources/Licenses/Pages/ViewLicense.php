<?php

namespace App\Filament\Resources\Licenses\Pages;

use App\Filament\Resources\Licenses\LicenseResource;

use App\Mail\LicenseBlocked;
use App\Mail\LicenseUnblocked;
use App\Mail\LicenseReset;

use App\Models\BlockedMachine;
use App\Models\License;
use App\Models\Order;
use App\Models\ResetLog;
use App\Models\Setting;
use App\Models\User;

use App\Services\LicenseGeneratorService;
use App\Services\OrderNotificationSecurityService;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

use Throwable;

class ViewLicense extends ViewRecord
{
    protected static string $resource =
        LicenseResource::class;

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
    // AUTORISATION ADMINISTRATIVE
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

    private function success(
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

            'license' => $this->tr(
                $fr,
                $en
            ),

        ]);
    }

    // ============================================
    // OPERATION TRANSACTIONNELLE
    // ============================================

    private function operate(
        License $record,
        callable $callback
    ): License {

        $this->ensureAdmin();

        return DB::transaction(

            function () use (
                $record,
                $callback
            ): License {

                // Verrouiller la commande avant
                // la licence.

                $order = Order::query()

                    ->whereKey(
                        $record->order_id
                    )

                    ->lockForUpdate()

                    ->firstOrFail();

                $license = License::query()

                    ->whereKey(
                        $record->getKey()
                    )

                    ->where(
                        'order_id',
                        $order->getKey()
                    )

                    ->lockForUpdate()

                    ->firstOrFail();

                $license->setRelation(
                    'order',
                    $order
                );

                $callback(
                    $license,
                    $order
                );

                return $license->fresh(
                    'order'
                );

            },

            3

        );
    }

    // ============================================
    // JOURNAL DES REINITIALISATIONS
    // ============================================

    private function logReset(
        License $license
    ): void {

        ResetLog::create([

            'license_id' =>
                $license->getKey(),

            'reset_by' =>
                'admin',

            'ip_address' =>
                request()->ip(),

        ]);
    }

    // ============================================
    // NOTIFICATIONS SECURISEES
    // ============================================

    private function sendMail(
        License $license,
        string $setting,
        callable $mail
    ): void {
        if (config('gestphar-mail.enabled', false) !== true) return;


        try {

            $security = app(
                OrderNotificationSecurityService::class
            );

            // Respecter les autorisations
            // globales d'envoi.

            if (!$security->sendingAllowed()) {

                return;
            }

            // Respecter les parametres
            // administratifs.

            if (!Setting::boolean(
                $setting,
                true
            )) {

                return;
            }

            $order = $license->order;

            if (!$order instanceof Order) {

                return;
            }

            // Valider le destinataire.

            $email = $security->normalizeRecipient(
                $order->email
            );

            if ($email === null) {

                return;
            }

            // Utiliser le transport SMTP securise
            // et la langue du destinataire.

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

                'GESTPHAR: license notification failed.',

                [

                    'license_id' =>
                        $license->getKey(),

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
            // 01. REINITIALISATION DE LA STATION
            // ====================================

            Action::make('reinitialiserMachine')

                ->label(

                    $this->tr(
                        'Réinitialiser la station',
                        'Reset workstation'
                    )

                )

                ->icon('heroicon-o-arrow-path')

                ->color('warning')

                ->requiresConfirmation()

                ->modalDescription(

                    $this->tr(

                        'Le client conservera sa clé et pourra activer GESTPHAR sur un autre ordinateur sans nouveau paiement.',

                        'The customer will keep the license key and can activate GESTPHAR on another computer without additional payment.'

                    )

                )

                ->visible(

                    fn (License $record): bool =>

                        $record->order?->isPaid()

                        && filled(
                            $record->machine_id
                        )

                )

                ->action(function (
                    License $record
                ): void {

                    $license = $this->operate(

                        $record,

                        function (
                            License $license,
                            Order $order
                        ): void {

                            if (!$order->isPaid()) {

                                $this->reject(

                                    'Cette licence ne peut pas être réinitialisée.',

                                    'This license cannot be reset.'

                                );
                            }

                            if (blank(
                                $license->machine_id
                            )) {

                                $this->reject(

                                    'Aucune station associée.',

                                    'No associated workstation.'

                                );
                            }

                            $license->forceFill([

                                'machine_id' =>
                                    null,

                                'activated_at' =>
                                    null,

                            ])->saveOrFail();

                            $this->logReset(
                                $license
                            );
                        }

                    );

                    $this->sendMail(

                        $license,

                        'notify_reset',

                        fn () => new LicenseReset(
                            $license
                        )

                    );

                    $record->refresh();

                    $this->success(

                        'Station réinitialisée.',

                        'Workstation reset.'

                    );

                }),

            // ====================================
            // 02. REGENERATION DE LA CLE
            // ====================================

            Action::make('regenererLicence')

                ->label(

                    $this->tr(

                        'Régénérer la clé',

                        'Regenerate license key'

                    )

                )

                ->icon('heroicon-o-key')

                ->color('warning')

                ->requiresConfirmation()

                ->modalDescription(

                    $this->tr(

                        'Une nouvelle clé sera générée. L’ancienne clé ne sera plus acceptée par le serveur. Aucun nouveau paiement ne sera demandé.',

                        'A new key will be generated. The old key will no longer be accepted by the server. No additional payment is required.'

                    )

                )

                ->visible(

                    fn (License $record): bool =>

                        $record->order?->isPaid()
                            ?? false

                )

                ->action(function (
                    License $record
                ): void {

                    $license = $this->operate(

                        $record,

                        function (
                            License $license,
                            Order $order
                        ): void {

                            if (!$order->isPaid()) {

                                $this->reject(

                                    'La commande doit être payée.',

                                    'The order must be paid.'

                                );
                            }

                            if (!$order->hasRecordedConfirmation()) {

                                $this->reject(

                                    'La confirmation financière doit être régularisée.',

                                    'The payment confirmation must be reconciled.'

                                );
                            }

                            $generator = app(
                                LicenseGeneratorService::class
                            );

                            $newKey =
                                $generator->generate();

                            if (!$generator->validFormat(
                                $newKey
                            )) {

                                $this->reject(

                                    'La clé générée est invalide.',

                                    'The generated key is invalid.'

                                );
                            }

                            $license->forceFill([

                                'license_key' =>
                                    $newKey,

                                'machine_id' =>
                                    null,

                                'activated_at' =>
                                    null,

                            ])->saveOrFail();

                            $this->logReset(
                                $license
                            );
                        }

                    );

                    $this->sendMail(

                        $license,

                        'notify_reset',

                        fn () => new LicenseReset(
                            $license
                        )

                    );

                    $record->refresh();

                    $this->success(

                        'Nouvelle clé générée.',

                        'New license key generated.'

                    );

                }),

            // ====================================
            // 03. BLOCAGE GLOBAL DE LA LICENCE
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

                ->schema([

                    Textarea::make('reason')

                        ->label(

                            $this->tr(

                                'Motif du blocage',

                                'Reason for blocking'

                            )

                        )

                        ->required()

                        ->maxLength(255),

                ])

                ->visible(

                    fn (License $record): bool =>

                        $record->order?->isPaid()
                            ?? false

                )

                ->action(function (
                    License $record,
                    array $data
                ): void {

                    $license = $this->operate(

                        $record,

                        function (
                            License $license,
                            Order $order
                        ): void {

                            if (!$order->isPaid()) {

                                $this->reject(

                                    'Cette licence ne peut pas être bloquée.',

                                    'This license cannot be blocked.'

                                );
                            }

                            $order->forceFill([

                                'status' =>
                                    Order::STATUS_BLOCKED,

                            ])->saveOrFail();
                        }

                    );

                    $this->sendMail(

                        $license,

                        'notify_block',

                        fn () => new LicenseBlocked(

                            $license,

                            $data['reason']

                        )

                    );

                    $record->refresh();

                    $this->success(

                        'Licence bloquée.',

                        'License blocked.'

                    );

                }),

            // ====================================
            // 04. DEBLOCAGE GLOBAL DE LA LICENCE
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

                    fn (License $record): bool =>

                        $record->order?->isBlocked()
                            ?? false

                )

                ->action(function (
                    License $record
                ): void {

                    $license = $this->operate(

                        $record,

                        function (
                            License $license,
                            Order $order
                        ): void {

                            if (!$order->isBlocked()) {

                                $this->reject(

                                    'Cette licence n’est pas bloquée.',

                                    'This license is not blocked.'

                                );
                            }

                            // Preparer le changement
                            // sans modifier les preuves
                            // financieres existantes.

                            $order->forceFill([

                                'status' =>
                                    Order::STATUS_PAID,

                            ]);

                            if (!$order->hasRecordedConfirmation()) {

                                $this->reject(

                                    'La confirmation financière doit être régularisée.',

                                    'The payment confirmation must be reconciled.'

                                );
                            }

                            // OrderObserver conserve
                            // son controle obligatoire.

                            $order->saveOrFail();
                        }

                    );

                    $this->sendMail(

                        $license,

                        'notify_unblock',

                        fn () => new LicenseUnblocked(
                            $license
                        )

                    );

                    $record->refresh();

                    $this->success(

                        'Licence débloquée.',

                        'License unblocked.'

                    );

                }),

            // ====================================
            // 05. BLOCAGE INDIVIDUEL DE LA STATION
            // ====================================

            Action::make('bloquerStation')

                ->label(

                    $this->tr(

                        'Bloquer la station',

                        'Block workstation'

                    )

                )

                ->icon('heroicon-o-computer-desktop')

                ->color('danger')

                ->requiresConfirmation()

                ->schema([

                    Textarea::make('reason')

                        ->label(

                            $this->tr(

                                'Motif du blocage',

                                'Reason for blocking'

                            )

                        )

                        ->required()

                        ->maxLength(255),

                ])

                ->visible(

                    fn (License $record): bool =>

                        $record->hasMachine()

                        && !$record->isMachineBlocked()

                )

                ->action(function (
                    License $record,
                    array $data
                ): void {

                    $this->operate(

                        $record,

                        function (
                            License $license,
                            Order $order
                        ) use ($data): void {

                            if (!$license->hasMachine()) {

                                $this->reject(

                                    'Aucune station associée.',

                                    'No associated workstation.'

                                );
                            }

                            if ($license->isMachineBlocked()) {

                                $this->reject(

                                    'Cette station est déjà bloquée.',

                                    'This workstation is already blocked.'

                                );
                            }

                            BlockedMachine::create([

                                'license_id' =>
                                    $license->getKey(),

                                'machine_id' =>
                                    $license->machine_id,

                                'reason' =>
                                    $data['reason'],

                                'unlock_code' =>
                                    'UNLOCK-' . Str::random(48),

                                'blocked_at' =>
                                    now(),

                                'unlocked_at' =>
                                    null,

                            ]);
                        }

                    );

                    $record->refresh();

                    $this->success(

                        'Station bloquée.',

                        'Workstation blocked.'

                    );

                }),

            // ====================================
            // 06. DEBLOCAGE INDIVIDUEL
            // ====================================

            Action::make('debloquerStation')

                ->label(

                    $this->tr(

                        'Débloquer une station',

                        'Unblock workstation'

                    )

                )

                ->icon('heroicon-o-lock-open')

                ->color('success')

                ->requiresConfirmation()

                ->schema([

                    Select::make('blocked_machine_id')

                        ->label(

                            $this->tr(

                                'Station bloquée',

                                'Blocked workstation'

                            )

                        )

                        ->options(

                            fn (License $record): array =>

                                $record->activeBlockedMachines()

                                    ->pluck(
                                        'machine_id',
                                        'id'
                                    )

                                    ->all()

                        )

                        ->required()

                        ->searchable(),

                ])

                ->visible(

                    fn (License $record): bool =>

                        $record->activeBlockedMachines()

                            ->exists()

                )

                ->action(function (
                    License $record,
                    array $data
                ): void {

                    $this->operate(

                        $record,

                        function (
                            License $license,
                            Order $order
                        ) use ($data): void {

                            $blockedMachine =
                                $license->activeBlockedMachines()

                                    ->whereKey(
                                        $data['blocked_machine_id']
                                    )

                                    ->lockForUpdate()

                                    ->first();

                            if (!$blockedMachine) {

                                $this->reject(

                                    'Station bloquée introuvable.',

                                    'Blocked workstation not found.'

                                );
                            }

                            $license->activeBlockedMachines()

                                ->where(

                                    'machine_id',

                                    $blockedMachine->machine_id

                                )

                                ->update([

                                    'unlocked_at' =>
                                        now(),

                                ]);
                        }

                    );

                    $record->refresh();

                    $this->success(

                        'Station débloquée.',

                        'Workstation unblocked.'

                    );

                }),

        ];
    }
}