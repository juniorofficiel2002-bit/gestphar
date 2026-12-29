<?php

namespace App\Providers;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\License;
use App\Models\BlockedMachine;
use App\Models\Release;
use App\Models\Media;
use App\Models\Setting;
use App\Models\User;
use App\Models\Review;
use App\Models\Testimonial;
use App\Observers\OrderObserver;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    // ============================================
    // ENREGISTREMENT DES SERVICES
    // ============================================

    public function register(): void
    {
        $this->registerTrashSqlProtection();

        if (config('gestphar-mail.enabled', false) !== true) {
            $mailers = config('mail.mailers', []);
            foreach ($mailers as $name => $unused) {
                $mailers[$name] = ['transport' => 'gestphar-disabled'];
            }
            $mailers['smtp'] = ['transport' => 'gestphar-disabled'];
            config(['mail.mailers' => $mailers, 'mail.default' => 'smtp']);
        } else {
            $this->secureMailConfiguration();
        }
    }

    // ============================================
    // DEMARRAGE DES SERVICES
    // ============================================

    public function boot(): void
    {
        // GESTPHAR_MAINTENANCE_PERSISTENT_V3
        \Livewire\Livewire::addPersistentMiddleware([
            \App\Http\Middleware\CheckMaintenance::class,
        ]);

        config(['trash.resources.releases' => [
            'enabled' => true, 'model' => \App\Models\Release::class,
            'label' => ['fr' => 'Installateurs', 'en' => 'Installers'],
            'singular_label' => ['fr' => 'Installateur', 'en' => 'Installer'],
            'icon' => 'heroicon-o-arrow-down-tray', 'color' => 'gray',
        ]]);
        if (config('gestphar-mail.enabled', false) !== true) {
            Mail::extend('gestphar-disabled', static function () {
                throw new \Symfony\Component\Mailer\Exception\TransportException('GESTPHAR_MAIL_DISABLED');
            });
            $this->app['router']->pushMiddlewareToGroup('web', \App\Http\Middleware\GestpharMailAvailability::class);
        }
        Order::observe(OrderObserver::class);

        $this->registerLoginMonitoring();

        $this->registerAuditMonitoring();
    }

    // ============================================
    // SECURISATION DE LA MESSAGERIE
    // ============================================

    private function secureMailConfiguration(): void
    {
        $mailers = config('mail.mailers', []);

        if (!is_array($mailers)) {

            throw new \RuntimeException(
                'GESTPHAR_INVALID_MAIL_CONFIGURATION'
            );
        }

        // Supprimer le transport log natif.

        unset($mailers['log']);

        // Supprimer egalement les transports
        // utilisant directement le pilote log.

        foreach ($mailers as $name => $configuration) {

            if (!is_array($configuration)) {
                continue;
            }

            if (
                ($configuration['transport'] ?? null)
                    === 'log'
            ) {

                unset($mailers[$name]);
            }
        }

        // Nettoyer les transports composites.

        foreach ($mailers as $name => $configuration) {

            if (!is_array($configuration)) {
                continue;
            }

            $transport =
                $configuration['transport'] ?? null;

            if (!in_array(
                $transport,
                ['failover', 'roundrobin'],
                true
            )) {
                continue;
            }

            $members = $configuration['mailers'] ?? [];

            if (!is_array($members)) {
                $members = [];
            }

            $members = array_values(

                array_filter(

                    $members,

                    fn ($mailer) =>
                        is_string($mailer)
                        && $mailer !== 'log'
                        && isset($mailers[$mailer])

                )

            );

            $mailers[$name]['mailers'] = $members;
        }

        // Appliquer la configuration effective.

        config([

            'mail.mailers' => $mailers,

        ]);

        // Refuser un transport principal absent
        // ou explicitement interdit.

        $defaultMailer = config('mail.default');

        if (
            !is_string($defaultMailer)

            || $defaultMailer === 'log'

            || !isset($mailers[$defaultMailer])
        ) {

            throw new \RuntimeException(
                'GESTPHAR_UNSAFE_DEFAULT_MAILER'
            );
        }

        // En production, interdire les transports
        // de simulation comme transport principal.

        if (
            app()->environment('production')

            && (
                $defaultMailer === 'array'

                || (
                    $mailers[$defaultMailer]['transport']
                        ?? null
                ) === 'array'
            )
        ) {

            throw new \RuntimeException(
                'GESTPHAR_TEST_MAILER_IN_PRODUCTION'
            );
        }
    }

    // ============================================
    // SURVEILLANCE DES CONNEXIONS
    // ============================================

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

                    function () use (
                        $user,
                        $ip,
                        $agent,
                        $deviceHash,
                        $event
                    ) {

                        User::whereKey($user->id)

                            ->lockForUpdate()

                            ->firstOrFail();

                        $history = DB::table('login_histories')

                            ->where('user_id', $user->id);

                        $hasHistory = (clone $history)

                            ->exists();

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

                    },

                    3

                );

                // ====================================
                // JOURNALISATION DE LA CONNEXION
                // ====================================

                $this->writeAudit(

                    'auth.login',

                    $user,

                    $isUnusual

                        ? 'Connexion inhabituelle détectée.'

                        : 'Connexion réussie.',

                    [],

                    $user->id

                );

                // ====================================
                // ALERTE DE SECURITE
                // ====================================

                if ($isUnusual) {

                    $this->sendSecurityAlert(

                        $user,

                        $ip

                    );
                }

            } catch (\Throwable $e) {

                Log::warning(

                    'GESTPHAR login monitoring failed',

                    [

                        'exception' => get_class($e),

                    ]

                );
            }
        });

        // ========================================
        // SURVEILLANCE DES DECONNEXIONS
        // ========================================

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

    // ============================================
    // ALERTE DE CONNEXION INHABITUELLE
    // ============================================

    private function sendSecurityAlert(

        User $user,

        ?string $ip

    ): void {
        if (config('gestphar-mail.enabled', false) !== true) return;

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

            Mail::raw(

                $message,

                function ($mail) use (
                    $user,
                    $subject
                ) {

                    $mail->to($user->email)

                        ->subject($subject);

                }

            );

        } catch (\Throwable $e) {

            Log::warning(

                'GESTPHAR security alert failed',

                [

                    'user_id' => $user->id,

                    'exception' => get_class($e),

                ]

            );
        }
    }

    // ============================================
    // SURVEILLANCE DES MODIFICATIONS SENSIBLES
    // ============================================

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

            Review::class,

            Testimonial::class,

        ];

        foreach ($models as $model) {

            // ====================================
            // CREATION
            // ====================================

            $model::created(function (Model $record) {

                $this->writeAudit(

                    'record.created',

                    $record,

                    'Enregistrement créé.'

                );

            });

            // ====================================
            // MODIFICATION
            // ====================================

            $model::updated(function (Model $record) {

                // Liste des champs autorises.
                //
                // Seuls les noms des champs sont
                // enregistres dans le journal.

                $allowedFields = match (get_class($record)) {

                    // ============================
                    // COMMANDES
                    // ============================

                    Order::class => [

                        'status',

                        'amount',

                        'currency',

                        'user_id',

                        'email',

                        'phone',

                        'confirmation_source',

                        'confirmed_by',

                        'confirmed_at',

                        'confirmation_reason',

                        'provider_verified',

                        'provider_verified_at',

                        'loyalty_rewarded_at',

                        'confirmation_email_sent_at',

                    ],

                    // ============================
                    // LICENCES
                    // ============================

                    License::class => [

                        'machine_id',

                        'license_key',

                        'reset_count',

                        'max_resets',

                        'activated_at',

                    ],

                    // ============================
                    // MACHINES BLOQUEES
                    // ============================

                    BlockedMachine::class => [

                        'blocked_at',

                        'unlocked_at',

                    ],

                    // ============================
                    // VERSIONS DU LOGICIEL
                    // ============================

                    Release::class => [

                        'version',

                        'is_published',

                        'available_until',

                        'r2_file_path',

                    ],

                    // ============================
                    // MEDIAS
                    // ============================

                    Media::class => [

                        'type',

                        'is_published',

                        'sort_order',

                        'file_path',

                    ],

                    // ============================
                    // UTILISATEURS
                    // ============================

                    User::class => [

                        'name',

                        'email',

                        'password',

                        'is_admin',

                        'app_authentication_secret',

                        'app_authentication_recovery_codes',

                    ],

                    // ============================
                    // PARAMETRES
                    // ============================

                    Setting::class => [

                        'value',

                    ],

                    // ============================
                    // AVIS CLIENTS
                    // ============================

                    Review::class => [

                        'order_id',

                        'user_id',

                        'rating',

                        'comment',

                        'status',

                    ],

                    // ============================
                    // TEMOIGNAGES
                    // ============================

                    Testimonial::class => [

                        'client_name',

                        'content',

                        'photo_path',

                        'is_published',

                    ],

                    default => [],

                };

                // =================================
                // IDENTIFICATION DES MODIFICATIONS
                // =================================

                $changedFields = array_values(

                    array_intersect(

                        array_keys(
                            $record->getChanges()
                        ),

                        $allowedFields

                    )

                );

                if (empty($changedFields)) {
                    return;
                }

                // =================================
                // PROTECTION DES DONNEES SENSIBLES
                // =================================
                //
                // Enregistrer uniquement les noms
                // des champs modifies.
                //
                // Ne jamais enregistrer les anciennes
                // ou nouvelles valeurs confidentielles.
                // =================================

                $this->writeAudit(

                    'record.updated',

                    $record,

                    'Enregistrement modifié.',

                    [

                        'changed_fields' =>
                            $changedFields,

                    ]

                );

            });

            // ====================================
            // SUPPRESSION ET CORBEILLE
            // ====================================

            // ====================================
            // RESTAURATION DEPUIS LA CORBEILLE
            // ====================================

            if (
                in_array(
                    \Illuminate\Database\Eloquent\SoftDeletes::class,
                    class_uses_recursive($model),
                    true
                )
            ) {

                $model::restored(function (Model $record): void {

                    if (!config('trash.audit.enabled', true)) {
                        return;
                    }

                    if (!config('trash.audit.log_restore', true)) {
                        return;
                    }

                    $this->writeAudit(

                        'record.restored',

                        $record,

                        'Enregistrement restauré depuis la corbeille.',

                        [
                            'restored' => true,
                        ]

                    );

                });
            }

            $model::deleted(function (Model $record) {

                $usesSoftDeletes = in_array(

                    SoftDeletes::class,

                    class_uses_recursive($record),

                    true

                );

                $isSoftDeleted = $usesSoftDeletes

                    && !$record->isForceDeleting()

                    && $record->trashed();

                $this->writeAudit(

                    $isSoftDeleted

                        ? 'record.trashed'

                        : 'record.deleted',

                    $record,

                    $isSoftDeleted

                        ? 'Enregistrement placé dans la corbeille.'

                        : 'Enregistrement supprimé.'

                );

            });
        }
    }

    // ============================================
    // JOURNALISATION CENTRALISEE DES OPERATIONS
    // ============================================

    private function writeAudit(

        string $action,

        Model $record,

        string $description,

        array $metadata = [],

        ?int $actorId = null

    ): void {

        $strictRestoreAudit =
            $action === 'record.restored'
            && $record->getConnection()->transactionLevel() > 0;

        if (
            $strictRestoreAudit
            && (new AuditLog())->getConnection()
                !== $record->getConnection()
        ) {
            throw new \RuntimeException(
                'GESTPHAR_RESTORE_AUDIT_CONNECTION_MISMATCH'
            );
        }

        try {

            // ====================================
            // DISPONIBILITE DU JOURNAL
            // ====================================

            if (!Schema::hasTable('audit_logs')) {

                if ($strictRestoreAudit) {

                    throw new \RuntimeException(
                        'GESTPHAR_RESTORE_AUDIT_TABLE_UNAVAILABLE'
                    );
                }

                return;
            }

            // ====================================
            // ENREGISTREMENT VIA ELOQUENT
            // ====================================
            //
            // Toutes les nouvelles actions passent
            // par le modele AuditLog.
            //
            // Le modele declenche automatiquement
            // le service de conservation lorsque
            // celui-ci est active.
            //
            // Les metadonnees sont transmises sous
            // forme de tableau. Le cast Eloquent
            // effectue la conversion JSON.
            // ====================================

            AuditLog::query()->forceCreate([

                'user_id' =>

                    $actorId ?? auth()->id(),

                'action' =>

                    $action,

                'subject_type' =>

                    class_basename($record),

                'subject_id' =>

                    $record->getKey(),

                'description' =>

                    $description,

                'metadata' =>

                    $metadata,

                'ip_address' =>

                    app()->runningInConsole()

                        ? null

                        : request()->ip(),

                'created_at' =>

                    now(),

                'updated_at' =>

                    now(),

            ]);

        } catch (\Throwable $e) {

            if ($strictRestoreAudit) {
                throw $e;
            }


            // ====================================
            // PROTECTION CONTRE LES ERREURS
            // DE JOURNALISATION
            // ====================================

            Log::warning(

                'GESTPHAR audit recording failed',

                [

                    'action' => $action,

                    'exception' => get_class($e),

                ]

            );
        }
    }


    // ============================================
    // PROTECTION SQL DE LA CORBEILLE
    // ============================================

    private function registerTrashSqlProtection(): void
    {
        $register = static function (
            \Illuminate\Database\Connection $connection
        ): void {

            if (
                $connection->getDriverName() !== 'sqlite'
            ) {
                return;
            }

            app(
                \App\Services\TrashSqlProtectionService::class
            )->register($connection);
        };

        // Enregistrer les nouvelles connexions
        // et les reconnexions gerees par Laravel.

        $this->app['events']->listen(
            \Illuminate\Database\Events\ConnectionEstablished::class,
            static function (
                \Illuminate\Database\Events\ConnectionEstablished $event
            ) use ($register): void {

                $register($event->connection);
            }
        );

        // Prendre egalement en charge les connexions
        // deja etablies, sans ouvrir inutilement
        // une nouvelle connexion.

        if ($this->app->resolved('db')) {

            foreach (
                $this->app['db']->getConnections()
                as $connection
            ) {

                $register($connection);
            }
        }
    }

}
