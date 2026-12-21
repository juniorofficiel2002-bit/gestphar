<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Mail\LicenseBlocked;
use App\Mail\LicenseUnblocked;
use App\Mail\LicenseReset;
use App\Mail\OrderConfirmation;
use App\Models\Order;
use App\Models\License;
use App\Models\ResetLog;
use App\Models\Setting;
use App\Services\LicenseGeneratorService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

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

    private function notifySuccess(string $fr, string $en): void
    {
        Notification::make()
            ->title($this->tr($fr, $en))
            ->success()
            ->send();
    }

    private function reject(string $fr, string $en): never
    {
        throw ValidationException::withMessages([
            'order' => $this->tr($fr, $en),
        ]);
    }

    private function sendNotification(
        Order $order,
        string $setting,
        callable $mail
    ): void {
        try {
            if (Setting::get($setting, 'true') !== 'true') {
                return;
            }

            Mail::to($order->email)->send($mail());

        } catch (\Exception $e) {

            Log::warning('GESTPHAR administrative email failed', [
                'order_id' => $order->id,
                'notification' => $setting,
                'exception' => get_class($e),
            ]);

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

            EditAction::make(),

            // ============================================
            // VALIDATION MANUELLE DU PAIEMENT
            // ============================================

            Action::make('marquerPayee')

                ->label($this->tr(
                    'Confirmer le paiement',
                    'Confirm payment'
                ))

                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->requiresConfirmation()

                ->modalHeading($this->tr(
                    'Confirmer manuellement le paiement',
                    'Manually confirm payment'
                ))

                ->modalDescription($this->tr(
                    'Vérifiez impérativement le paiement dans votre compte marchand avant de confirmer cette commande.',
                    'You must verify the payment in your merchant account before confirming this order.'
                ))

                ->visible(fn ($record) =>
                    in_array(
                        $record->status,
                        ['pending', 'failed'],
                        true
                    )
                )

                ->action(function ($record) {

                    $this->ensureAdmin();

                    $order = DB::transaction(function () use ($record) {

                        $order = Order::whereKey($record->id)
                            ->lockForUpdate()
                            ->firstOrFail();

                        if (!in_array(
                            $order->status,
                            ['pending', 'failed'],
                            true
                        )) {
                            $this->reject(
                                'Cette commande ne peut pas être validée.',
                                'This order cannot be confirmed.'
                            );
                        }

                        $order->update([
                            'status' => 'paid',
                        ]);

                        app(LicenseGeneratorService::class)
                            ->createForOrder($order);

                        return $order->fresh('license');

                    }, 3);

                    $this->sendNotification(
                        $order,
                        'notify_activation',
                        fn () => new OrderConfirmation($order)
                    );

                    $this->notifySuccess(
                        'Paiement confirmé et licence disponible.',
                        'Payment confirmed and license available.'
                    );

                    $record->refresh();
                }),

            // ============================================
            // RÉGULARISER UNE LICENCE MANQUANTE
            // ============================================

            Action::make('genererLicenceManquante')

                ->label($this->tr(
                    'Générer la licence manquante',
                    'Generate missing license'
                ))

                ->icon('heroicon-o-key')
                ->color('warning')
                ->requiresConfirmation()

                ->modalDescription($this->tr(
                    'Confirmez que le paiement a réellement été reçu avant de générer cette licence.',
                    'Confirm that payment was actually received before generating this license.'
                ))

                ->visible(fn ($record) =>
                    $record->isPaid() && !$record->license
                )

                ->action(function ($record) {

                    $this->ensureAdmin();

                    app(LicenseGeneratorService::class)
                        ->createForOrder($record);

                    $record->refresh();

                    $this->notifySuccess(
                        'Licence disponible.',
                        'License available.'
                    );
                }),

            // ============================================
            // BLOQUER LA LICENCE
            // ============================================

            Action::make('bloquerLicence')

                ->label($this->tr(
                    'Bloquer la licence',
                    'Block license'
                ))

                ->icon('heroicon-o-lock-closed')
                ->color('danger')
                ->requiresConfirmation()

                ->visible(fn ($record) =>
                    $record->isPaid() && $record->license !== null
                )

                ->action(function ($record) {

                    $this->ensureAdmin();

                    $order = DB::transaction(function () use ($record) {

                        $order = Order::whereKey($record->id)
                            ->lockForUpdate()
                            ->firstOrFail();

                        if (!$order->isPaid() || !$order->license) {
                            $this->reject(
                                'Cette licence ne peut pas être bloquée.',
                                'This license cannot be blocked.'
                            );
                        }

                        $order->update([
                            'status' => 'blocked',
                        ]);

                        return $order->fresh('license');

                    }, 3);

                    $this->sendNotification(
                        $order,
                        'notify_block',
                        fn () => new LicenseBlocked(
                            $order->license,
                            $this->tr(
                                'Bloquée par l’administrateur',
                                'Blocked by the administrator'
                            )
                        )
                    );

                    $this->notifySuccess(
                        'Licence bloquée.',
                        'License blocked.'
                    );

                    $record->refresh();
                }),

            // ============================================
            // DÉBLOQUER LA LICENCE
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
                    'Vérifiez que cette licence correspond à un paiement précédemment confirmé.',
                    'Verify that this license belongs to a previously confirmed payment.'
                ))

                ->visible(fn ($record) =>
                    $record->status === 'blocked'
                    && $record->license !== null
                )

                ->action(function ($record) {

                    $this->ensureAdmin();

                    $order = DB::transaction(function () use ($record) {

                        $order = Order::whereKey($record->id)
                            ->lockForUpdate()
                            ->firstOrFail();

                        if (
                            $order->status !== 'blocked'
                            || !$order->license
                        ) {
                            $this->reject(
                                'Cette licence ne peut pas être débloquée.',
                                'This license cannot be unblocked.'
                            );
                        }

                        $order->update([
                            'status' => 'paid',
                        ]);

                        return $order->fresh('license');

                    }, 3);

                    $this->sendNotification(
                        $order,
                        'notify_unblock',
                        fn () => new LicenseUnblocked(
                            $order->license
                        )
                    );

                    $this->notifySuccess(
                        'Licence débloquée.',
                        'License unblocked.'
                    );

                    $record->refresh();
                }),

            // ============================================
            // CHANGEMENT DE STATION ADMINISTRATIF
            // ============================================

            Action::make('reinitialiserLicence')

                ->label($this->tr(
                    'Réinitialiser la station',
                    'Reset workstation'
                ))

                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->requiresConfirmation()

                ->modalHeading($this->tr(
                    'Autoriser un changement de station',
                    'Authorize workstation transfer'
                ))

                ->modalDescription($this->tr(
                    'La licence sera dissociée de son ordinateur actuel. Le client conservera sa clé et ne devra effectuer aucun nouveau paiement.',
                    'The license will be detached from its current computer. The customer will keep the key without making another payment.'
                ))

                ->visible(fn ($record) =>
                    $record->isPaid()
                    && $record->license !== null
                    && filled($record->license->machine_id)
                )

                ->action(function ($record) {

                    $this->ensureAdmin();

                    $order = DB::transaction(function () use ($record) {

                        $order = Order::whereKey($record->id)
                            ->lockForUpdate()
                            ->firstOrFail();

                        if (!$order->isPaid()) {
                            $this->reject(
                                'Cette commande ne permet pas un changement de station.',
                                'This order does not allow a workstation transfer.'
                            );
                        }

                        $license = License::where(
                            'order_id',
                            $order->id
                        )
                            ->lockForUpdate()
                            ->firstOrFail();

                        if (blank($license->machine_id)) {
                            $this->reject(
                                'Aucune station n’est actuellement associée.',
                                'No workstation is currently associated.'
                            );
                        }

                        $license->update([
                            'machine_id' => null,
                            'activated_at' => null,
                        ]);

                        ResetLog::create([
                            'license_id' => $license->id,
                            'reset_by' => 'admin',
                            'ip_address' => request()->ip(),
                        ]);

                        return $order->fresh('license');

                    }, 3);

                    $this->sendNotification(
                        $order,
                        'notify_reset',
                        fn () => new LicenseReset(
                            $order->license
                        )
                    );

                    $this->notifySuccess(
                        'Changement de station autorisé sans nouveau paiement.',
                        'Workstation transfer authorized without additional payment.'
                    );

                    $record->refresh();
                }),

        ];
    }
}