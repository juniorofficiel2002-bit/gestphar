<?php

namespace App\Providers;

use App\Models\Order;
use App\Models\License;
use App\Models\BlockedMachine;
use App\Models\Release;
use App\Models\Media;
use App\Models\Setting;
use App\Models\User;
use App\Observers\OrderObserver;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Order::observe(OrderObserver::class);

        $this->registerLoginMonitoring();

        $this->registerAuditMonitoring();
    }

    /**
     * Surveillance des connexions.
     */
    private function registerLoginMonitoring(): void
    {
        Event::listen(Login::class, function (Login $event) {

            if (app()->runningInConsole()) {
                return;
            }

            try {

                if (!Schema::hasTable('login_histories')) {
                    return;
                }

                $user = $event->user;

                if (!$user instanceof User) {
                    return;
                }

                $ip = request()->ip();

                $agent = mb_substr(
                    request()->userAgent() ?? 'Unknown',
                    0,
                    1000
                );

                $deviceHash = hash('sha256', $agent);

                $isUnusual = DB::transaction(
                    function () use ($user, $ip, $agent, $deviceHash, $event) {

                        User::whereKey($user->id)
                            ->lockForUpdate()
                            ->firstOrFail();

                        $history = DB::table('login_histories')
                            ->where('user_id', $user->id);

                        $hasHistory = (clone $history)->exists();

                        $knownDevice = (clone $history)
                            ->where('device_hash', $deviceHash)
                            ->exists();

                        $knownIp = (clone $history)
                            ->where('ip_address', $ip)
                            ->exists();

                        $isUnusual = $hasHistory
                            && (!$knownDevice || !$knownIp);

                        DB::table('login_histories')->insert([
                            'user_id' => $user->id,
                            'ip_address' => $ip,
                            'user_agent' => $agent,
                            'device_hash' => $deviceHash,
                            'guard' => $event->guard,
                            'is_unusual' => $isUnusual,
                            'logged_in_at' => now(),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        return $isUnusual;

                    }, 3
                );

                $this->writeAudit(
                    'auth.login',
                    $user,
                    $isUnusual
                        ? 'Connexion inhabituelle détectée.'
                        : 'Connexion réussie.',
                    [],
                    $user->id
                );

                if ($isUnusual) {
                    $this->sendSecurityAlert($user, $ip);
                }

            } catch (\Throwable $e) {

                Log::warning('GESTPHAR login monitoring failed', [
                    'exception' => get_class($e),
                ]);

            }
        });

        Event::listen(Logout::class, function (Logout $event) {

            if (
                !app()->runningInConsole()
                && $event->user instanceof User
            ) {

                $this->writeAudit(
                    'auth.logout',
                    $event->user,
                    'Déconnexion du compte.',
                    [],
                    $event->user->id
                );
            }
        });
    }

    /**
     * Alerte de connexion inhabituelle.
     */
    private function sendSecurityAlert(
        User $user,
        ?string $ip
    ): void {

        try {

            $allowed = cache()->add(
                'gestphar:login-alert:' . $user->id,
                true,
                now()->addMinutes(15)
            );

            if (!$allowed) {
                return;
            }

            $fr = $user->locale !== 'en';

            $subject = $fr
                ? 'Alerte de sécurité - GESTPHAR'
                : 'Security alert - GESTPHAR';

            $date = now()->format('d/m/Y H:i T');

            $message = $fr
                ? "Bonjour,\n\n"
                    . "Une connexion inhabituelle à votre compte "
                    . "GESTPHAR a été détectée.\n\n"
                    . "Date : {$date}\n"
                    . "Adresse IP : {$ip}\n\n"
                    . "Si vous êtes à l'origine de cette connexion, "
                    . "aucune action n'est nécessaire.\n\n"
                    . "Dans le cas contraire, modifiez votre mot "
                    . "de passe et contactez le support GESTPHAR.\n\n"
                    . "L'équipe GESTPHAR"
                : "Hello,\n\n"
                    . "An unusual sign-in to your GESTPHAR "
                    . "account was detected.\n\n"
                    . "Date: {$date}\n"
                    . "IP address: {$ip}\n\n"
                    . "If this was you, no action is required.\n\n"
                    . "Otherwise, change your password and "
                    . "contact GESTPHAR support.\n\n"
                    . "The GESTPHAR team";

            Mail::raw($message, function ($mail) use (
                $user,
                $subject
            ) {
                $mail->to($user->email)
                    ->subject($subject);
            });

        } catch (\Throwable $e) {

            Log::warning('GESTPHAR security alert failed', [
                'user_id' => $user->id,
                'exception' => get_class($e),
            ]);

        }
    }

    /**
     * Surveillance des modifications sensibles.
     */
    private function registerAuditMonitoring(): void
    {
        $models = [
            Order::class,
            License::class,
            BlockedMachine::class,
            Release::class,
            Media::class,
            Setting::class,
            User::class,
        ];

        foreach ($models as $model) {

            $model::created(function (Model $record) {

                $this->writeAudit(
                    'record.created',
                    $record,
                    'Enregistrement créé.'
                );

            });

            $model::updated(function (Model $record) {

                $allowedFields = match (get_class($record)) {

                    Order::class => [
                        'status',
                        'amount',
                        'currency',
                    ],

                    License::class => [
                        'machine_id',
                        'license_key',
                        'reset_count',
                        'max_resets',
                        'activated_at',
                    ],

                    BlockedMachine::class => [
                        'blocked_at',
                        'unlocked_at',
                    ],

                    Release::class => [
                        'version',
                        'is_published',
                        'available_until',
                        'r2_file_path',
                    ],

                    Media::class => [
                        'type',
                        'is_published',
                        'sort_order',
                        'file_path',
                    ],

                    User::class => [
                        'name',
                        'email',
                        'password',
                        'is_admin',
                        'app_authentication_secret',
                        'app_authentication_recovery_codes',
                    ],

                    Setting::class => [
                        'value',
                    ],

                    default => [],
                };

                $changedFields = array_values(
                    array_intersect(
                        array_keys($record->getChanges()),
                        $allowedFields
                    )
                );

                if (empty($changedFields)) {
                    return;
                }

                $this->writeAudit(
                    'record.updated',
                    $record,
                    'Enregistrement modifié.',
                    [
                        'changed_fields' => $changedFields,
                    ]
                );

            });

            $model::deleted(function (Model $record) {

                $this->writeAudit(
                    'record.deleted',
                    $record,
                    'Enregistrement supprimé.'
                );

            });
        }
    }

    /**
     * Enregistrer une opération dans le journal.
     */
    private function writeAudit(
        string $action,
        Model $record,
        string $description,
        array $metadata = [],
        ?int $actorId = null
    ): void {

        try {

            if (!Schema::hasTable('audit_logs')) {
                return;
            }

            DB::table('audit_logs')->insert([

                'user_id' => $actorId ?? auth()->id(),

                'action' => $action,

                'subject_type' => class_basename($record),

                'subject_id' => $record->getKey(),

                'description' => $description,

                'metadata' => json_encode(
                    $metadata,
                    JSON_THROW_ON_ERROR
                ),

                'ip_address' => app()->runningInConsole()
                    ? null
                    : request()->ip(),

                'created_at' => now(),

                'updated_at' => now(),

            ]);

        } catch (\Throwable $e) {

            Log::warning('GESTPHAR audit recording failed', [
                'action' => $action,
                'exception' => get_class($e),
            ]);

        }
    }
}