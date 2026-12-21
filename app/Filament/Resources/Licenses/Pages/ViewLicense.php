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
use App\Services\LicenseGeneratorService;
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

class ViewLicense extends ViewRecord
{
    protected static string $resource = LicenseResource::class;

    private function tr(string $fr, string $en): string
    {
        return app()->getLocale() === 'en' ? $en : $fr;
    }

    private function ensureAdmin(): void
    {
        abort_unless(
            auth()->check() && auth()->user()->is_admin,
            403
        );
    }

    private function success(string $fr, string $en): void
    {
        Notification::make()
            ->title($this->tr($fr, $en))
            ->success()
            ->send();
    }

    private function reject(string $fr, string $en): never
    {
        throw ValidationException::withMessages([
            'license' => $this->tr($fr, $en),
        ]);
    }

    /**
     * Verrouiller la commande puis la licence.
     */
    private function operate(
        License $record,
        callable $callback
    ): License {
        $this->ensureAdmin();

        return DB::transaction(function () use (
            $record,
            $callback
        ) {
            $order = Order::whereKey($record->order_id)
                ->lockForUpdate()
                ->firstOrFail();

            $license = License::whereKey($record->id)
                ->where('order_id', $order->id)
                ->lockForUpdate()
                ->firstOrFail();

            $callback($license, $order);

            return $license->fresh('order');

        }, 3);
    }

    /**
     * Enregistrer une intervention administrative.
     */
    private function logReset(License $license): void
    {
        ResetLog::create([
            'license_id' => $license->id,
            'reset_by' => 'admin',
            'ip_address' => request()->ip(),
        ]);
    }

    /**
     * Envoyer une notification selon les paramètres.
     */
    private function sendMail(
        License $license,
        string $setting,
        callable $mail
    ): void {
        try {
            if (Setting::get($setting, 'true') !== 'true') {
                return;
            }

            Mail::to($license->order->email)
                ->send($mail());

        } catch (\Exception $e) {

            Log::warning(
                'GESTPHAR license notification failed',
                [
                    'license_id' => $license->id,
                    'notification' => $setting,
                    'exception' => get_class($e),
                ]
            );

            Notification::make()
                ->title($this->tr(
                    'Opération enregistrée, mais e-mail non envoyé.',
                    'Operation saved, but email could not be sent.'
                ))
                ->warning()
                ->send();
        }
    }

    protected function getHeaderActions(): array
    {
        return [

            // ============================================
            // RÉINITIALISATION DE LA STATION
            // ============================================

            Action::make('reinitialiserMachine')

                ->label($this->tr(
                    'Réinitialiser la station',
                    'Reset workstation'
                ))

                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->requiresConfirmation()

                ->modalDescription($this->tr(
                    'Le client conservera sa clé et pourra activer GESTPHAR sur un autre ordinateur sans nouveau paiement.',
                    'The customer will keep the license key and can activate GESTPHAR on another computer without additional payment.'
                ))

                ->visible(fn ($record) =>
                    $record->order?->isPaid()
                    && filled($record->machine_id)
                )

                ->action(function ($record) {

                    $license = $this->operate(
                        $record,
                        function ($license, $order) {

                            if (!$order->isPaid()) {
                                $this->reject(
                                    'Cette licence ne peut pas être réinitialisée.',
                                    'This license cannot be reset.'
                                );
                            }

                            if (blank($license->machine_id)) {
                                $this->reject(
                                    'Aucune station associée.',
                                    'No associated workstation.'
                                );
                            }

                            $license->update([
                                'machine_id' => null,
                                'activated_at' => null,
                            ]);

                            $this->logReset($license);
                        }
                    );

                    $this->sendMail(
                        $license,
                        'notify_reset',
                        fn () => new LicenseReset($license)
                    );

                    $this->success(
                        'Station réinitialisée.',
                        'Workstation reset.'
                    );

                    $record->refresh();
                }),

            // ============================================
            // RÉGÉNÉRATION DE LA CLÉ
            // ============================================

            Action::make('regenererLicence')

                ->label($this->tr(
                    'Régénérer la clé',
                    'Regenerate license key'
                ))

                ->icon('heroicon-o-key')
                ->color('warning')
                ->requiresConfirmation()

                ->modalDescription($this->tr(
                    'Une nouvelle clé sera générée. L’ancienne clé ne sera plus acceptée par le serveur. Aucun nouveau paiement ne sera demandé.',
                    'A new key will be generated. The old key will no longer be accepted by the server. No additional payment is required.'
                ))

                ->visible(fn ($record) =>
                    $record->order?->isPaid()
                )

                ->action(function ($record) {

                    $license = $this->operate(
                        $record,
                        function ($license, $order) {

                            if (!$order->isPaid()) {
                                $this->reject(
                                    'La commande doit être payée.',
                                    'The order must be paid.'
                                );
                            }

                            $newKey = app(
                                LicenseGeneratorService::class
                            )->generate();

                            $license->update([
                                'license_key' => $newKey,
                                'machine_id' => null,
                                'activated_at' => null,
                            ]);

                            $this->logReset($license);
                        }
                    );

                    $this->sendMail(
                        $license,
                        'notify_reset',
                        fn () => new LicenseReset($license)
                    );

                    $this->success(
                        'Nouvelle clé générée.',
                        'New license key generated.'
                    );

                    $record->refresh();
                }),

            // ============================================
            // BLOCAGE GLOBAL DE LA LICENCE
            // ============================================

            Action::make('bloquerLicence')

                ->label($this->tr(
                    'Bloquer la licence',
                    'Block license'
                ))

                ->icon('heroicon-o-lock-closed')
                ->color('danger')
                ->requiresConfirmation()

                ->schema([
                    Textarea::make('reason')
                        ->label($this->tr(
                            'Motif du blocage',
                            'Reason for blocking'
                        ))
                        ->required()
                        ->maxLength(255),
                ])

                ->visible(fn ($record) =>
                    $record->order?->isPaid()
                )

                ->action(function ($record, array $data) {

                    $license = $this->operate(
                        $record,
                        function ($license, $order) {

                            if (!$order->isPaid()) {
                                $this->reject(
                                    'Cette licence ne peut pas être bloquée.',
                                    'This license cannot be blocked.'
                                );
                            }

                            $order->update([
                                'status' => 'blocked',
                            ]);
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

                    $this->success(
                        'Licence bloquée.',
                        'License blocked.'
                    );

                    $record->refresh();
                }),

            // ============================================
            // DÉBLOCAGE GLOBAL DE LA LICENCE
            // ============================================

            Action::make('debloquerLicence')

                ->label($this->tr(
                    'Débloquer la licence',
                    'Unblock license'
                ))

                ->icon('heroicon-o-lock-open')
                ->color('success')
                ->requiresConfirmation()

                ->modalDescription($this->tr(
                    'Vérifiez que le paiement initial a bien été confirmé avant de rétablir cette licence.',
                    'Verify that the original payment was confirmed before restoring this license.'
                ))

                ->visible(fn ($record) =>
                    $record->order?->status === 'blocked'
                )

                ->action(function ($record) {

                    $license = $this->operate(
                        $record,
                        function ($license, $order) {

                            if ($order->status !== 'blocked') {
                                $this->reject(
                                    'Cette licence n’est pas bloquée.',
                                    'This license is not blocked.'
                                );
                            }

                            $order->update([
                                'status' => 'paid',
                            ]);
                        }
                    );

                    $this->sendMail(
                        $license,
                        'notify_unblock',
                        fn () => new LicenseUnblocked($license)
                    );

                    $this->success(
                        'Licence débloquée.',
                        'License unblocked.'
                    );

                    $record->refresh();
                }),

            // ============================================
            // BLOCAGE INDIVIDUEL DE LA STATION
            // ============================================

            Action::make('bloquerStation')

                ->label($this->tr(
                    'Bloquer la station',
                    'Block workstation'
                ))

                ->icon('heroicon-o-computer-desktop')
                ->color('danger')
                ->requiresConfirmation()

                ->schema([
                    Textarea::make('reason')
                        ->label($this->tr(
                            'Motif du blocage',
                            'Reason for blocking'
                        ))
                        ->required()
                        ->maxLength(255),
                ])

                ->visible(fn ($record) =>
                    filled($record->machine_id)
                    && !BlockedMachine::where(
                        'license_id',
                        $record->id
                    )
                        ->where('machine_id', $record->machine_id)
                        ->whereNull('unlocked_at')
                        ->exists()
                )

                ->action(function ($record, array $data) {

                    $this->operate(
                        $record,
                        function ($license, $order) use ($data) {

                            if (blank($license->machine_id)) {
                                $this->reject(
                                    'Aucune station associée.',
                                    'No associated workstation.'
                                );
                            }

                            $alreadyBlocked = BlockedMachine::where(
                                'license_id',
                                $license->id
                            )
                                ->where(
                                    'machine_id',
                                    $license->machine_id
                                )
                                ->whereNull('unlocked_at')
                                ->exists();

                            if ($alreadyBlocked) {
                                $this->reject(
                                    'Cette station est déjà bloquée.',
                                    'This workstation is already blocked.'
                                );
                            }

                            BlockedMachine::create([
                                'license_id' => $license->id,
                                'machine_id' => $license->machine_id,
                                'reason' => $data['reason'],
                                'unlock_code' => 'UNLOCK-' .
                                    Str::random(48),
                                'blocked_at' => now(),
                                'unlocked_at' => null,
                            ]);
                        }
                    );

                    $this->success(
                        'Station bloquée.',
                        'Workstation blocked.'
                    );

                    $record->refresh();
                }),

            // ============================================
            // DÉBLOCAGE INDIVIDUEL D'UNE STATION
            // ============================================

            Action::make('debloquerStation')

                ->label($this->tr(
                    'Débloquer une station',
                    'Unblock workstation'
                ))

                ->icon('heroicon-o-lock-open')
                ->color('success')
                ->requiresConfirmation()

                ->schema([
                    Select::make('blocked_machine_id')

                        ->label($this->tr(
                            'Station bloquée',
                            'Blocked workstation'
                        ))

                        ->options(fn ($record) =>
                            BlockedMachine::where(
                                'license_id',
                                $record->id
                            )
                                ->whereNull('unlocked_at')
                                ->pluck('machine_id', 'id')
                                ->all()
                        )

                        ->required()
                        ->searchable(),
                ])

                ->visible(fn ($record) =>
                    BlockedMachine::where(
                        'license_id',
                        $record->id
                    )
                        ->whereNull('unlocked_at')
                        ->exists()
                )

                ->action(function ($record, array $data) {

                    $this->operate(
                        $record,
                        function ($license, $order) use ($data) {

                            $blockedMachine = BlockedMachine::whereKey(
                                $data['blocked_machine_id']
                            )
                                ->where('license_id', $license->id)
                                ->whereNull('unlocked_at')
                                ->lockForUpdate()
                                ->first();

                            if (!$blockedMachine) {
                                $this->reject(
                                    'Station bloquée introuvable.',
                                    'Blocked workstation not found.'
                                );
                            }

                            BlockedMachine::where(
                                'license_id',
                                $license->id
                            )
                                ->where(
                                    'machine_id',
                                    $blockedMachine->machine_id
                                )
                                ->whereNull('unlocked_at')
                                ->update([
                                    'unlocked_at' => now(),
                                ]);
                        }
                    );

                    $this->success(
                        'Station débloquée.',
                        'Workstation unblocked.'
                    );

                    $record->refresh();
                }),

        ];
    }
}