<?php

namespace App\Console\Commands;

use App\Models\Campaign;
use App\Models\CampaignRecipient;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;

class SendCampaigns extends Command
{
    protected $signature = 'gestphar:send-campaigns';

    protected $description =
        'Traiter les campagnes de communication GESTPHAR';

    private const BATCH_SIZE = 25;

    private const LOCK_DURATION = 3600;

    // ============================================
    // EXÉCUTION PRINCIPALE
    // ============================================

    public function handle(): int
    {
        if (config('gestphar-mail.enabled', false) !== true) { $this->warn('GESTPHAR: email service disabled.'); return self::SUCCESS; }

        if (!app()->environment('production')) {

            $this->warn(
                'Envoi commercial désactivé hors production.'
            );

            return self::SUCCESS;
        }

        if (!$this->isConfigured()) {

            $this->warn(
                'Le module de communication est incomplet.'
            );

            return self::FAILURE;
        }

        if (!$this->isMarketingEnabled()) {

            $this->info(
                'Les campagnes commerciales sont désactivées.'
            );

            return self::SUCCESS;
        }

        $lock = Cache::lock(
            'gestphar:campaign-worker',
            self::LOCK_DURATION
        );

        if (!$lock->get()) {

            $this->info(
                'Un traitement est déjà en cours.'
            );

            return self::SUCCESS;
        }

        try {

            $this->recoverInterruptedDeliveries();

            $this->prepareScheduledCampaigns();

            $this->processActiveCampaigns();

            $this->info(
                'Traitement des campagnes terminé.'
            );

            return self::SUCCESS;

        } catch (\Throwable $e) {

            Log::error(
                'GESTPHAR campaign worker failed',
                [
                    'exception' => get_class($e),
                ]
            );

            $this->error(
                'Une erreur est survenue pendant le traitement.'
            );

            return self::FAILURE;

        } finally {

            $lock->release();
        }
    }

    // ============================================
    // VÉRIFICATION DE LA CONFIGURATION
    // ============================================

    private function isConfigured(): bool
    {
        return Schema::hasTable('settings')

            && Schema::hasTable('campaigns')

            && Schema::hasTable('campaign_recipients')

            && Schema::hasColumn(
                'users',
                'marketing_consent_at'
            )

            && Route::has('marketing.unsubscribe')

            && filled(config('mail.from.address'))

            && filter_var(
                config('mail.from.address'),
                FILTER_VALIDATE_EMAIL
            ) !== false;
    }

    private function isMarketingEnabled(): bool
    {
        return Setting::get(
            'marketing_enabled',
            'false'
        ) === 'true';
    }

    // ============================================
    // RÉCUPÉRATION DES ENVOIS INTERROMPUS
    // ============================================

    private function recoverInterruptedDeliveries(): void
    {
        $interrupted = CampaignRecipient::where(
            'status',
            'sending'
        )
            ->where(
                'updated_at',
                '<',
                now()->subHours(2)
            )
            ->update([
                'status' => 'uncertain',
                'updated_at' => now(),
            ]);

        if ($interrupted > 0) {

            Log::warning(
                'GESTPHAR uncertain campaign deliveries',
                [
                    'count' => $interrupted,
                ]
            );

            $this->warn(
                "{$interrupted} envoi(s) nécessitent une vérification."
            );
        }
    }

    // ============================================
    // PRÉPARATION DES CAMPAGNES PROGRAMMÉES
    // ============================================

    private function prepareScheduledCampaigns(): void
    {
        Campaign::where('status', 'scheduled')

            ->whereNotNull('scheduled_at')

            ->where('scheduled_at', '<=', now())

            ->chunkById(10, function ($campaigns) {

                foreach ($campaigns as $campaign) {

                    if (!$this->isMarketingEnabled()) {
                        return false;
                    }

                    $this->prepareCampaign($campaign);
                }
            });
    }

    private function prepareCampaign(
        Campaign $campaign
    ): void {

        DB::transaction(function () use ($campaign) {

            $campaign = Campaign::whereKey(
                $campaign->id
            )
                ->lockForUpdate()
                ->firstOrFail();

            if ($campaign->status !== 'scheduled') {
                return;
            }

            if (
                !$campaign->scheduled_at
                || $campaign->scheduled_at->isFuture()
            ) {
                return;
            }

            if (!$this->isMarketingEnabled()) {
                return;
            }

            // ====================================
            // CLIENTS AUTORISÉS
            // ====================================

            $users = User::query()

                ->where('is_admin', false)

                ->whereNotNull('marketing_consent_at')

                ->whereNotNull('email_verified_at');

            // ====================================
            // CIBLAGE COMMERCIAL
            // ====================================

            if ($campaign->audience === 'buyers') {

                $users->whereHas(
                    'orders',
                    function ($query) {

                        $query->where(
                            'status',
                            'paid'
                        );
                    }
                );

            } elseif (
                $campaign->audience === 'non_buyers'
            ) {

                $users->whereDoesntHave(
                    'orders',
                    function ($query) {

                        $query->where(
                            'status',
                            'paid'
                        );
                    }
                );

            } elseif ($campaign->audience !== 'all') {

                throw new \RuntimeException(
                    'Invalid campaign audience.'
                );
            }

            // ====================================
            // CRÉATION DES DESTINATAIRES
            // ====================================

            $users->chunkById(
                100,
                function ($customers) use ($campaign) {

                    foreach ($customers as $customer) {

                        $email = strtolower(
                            trim($customer->email)
                        );

                        if (!filter_var(
                            $email,
                            FILTER_VALIDATE_EMAIL
                        )) {
                            continue;
                        }

                        CampaignRecipient::firstOrCreate([

                            'campaign_id' => $campaign->id,

                            'email' => $email,

                        ], [

                            'user_id' => $customer->id,

                            'locale' =>
                                $customer->locale === 'en'
                                    ? 'en'
                                    : 'fr',

                            'status' => 'pending',

                        ]);
                    }
                }
            );

            $campaign->update([

                'status' => 'sending',

                'started_at' => now(),

            ]);

            $this->info(
                "Campagne #{$campaign->id} préparée."
            );

        }, 3);
    }

    // ============================================
    // TRAITEMENT DES CAMPAGNES ACTIVES
    // ============================================

    private function processActiveCampaigns(): void
    {
        Campaign::where('status', 'sending')

            ->chunkById(10, function ($campaigns) {

                foreach ($campaigns as $campaign) {

                    if (!$this->isMarketingEnabled()) {
                        return false;
                    }

                    $this->sendCampaign($campaign);
                }
            });
    }

    private function sendCampaign(
        Campaign $campaign
    ): void {

        $recipients = $campaign->pendingRecipients()

            ->orderBy('id')

            ->limit(self::BATCH_SIZE)

            ->get();

        foreach ($recipients as $recipient) {

            // Arrêter immédiatement les nouveaux
            // envois si le module est désactivé.

            if (!$this->isMarketingEnabled()) {
                return;
            }

            $currentCampaign = Campaign::find(
                $campaign->id
            );

            if (
                !$currentCampaign
                || $currentCampaign->status !== 'sending'
            ) {
                return;
            }

            $this->sendToRecipient(
                $currentCampaign,
                $recipient
            );
        }

        $this->completeCampaign($campaign);
    }

    // ============================================
    // VÉRIFICATION DU DESTINATAIRE
    // ============================================

    private function canReceive(
        ?User $user,
        CampaignRecipient $recipient
    ): bool {

        if (!$user) {
            return false;
        }

        if ($user->is_admin) {
            return false;
        }

        if (!$user->marketing_consent_at) {
            return false;
        }

        if (!$user->email_verified_at) {
            return false;
        }

        $email = strtolower(
            trim($user->email)
        );

        if (!filter_var(
            $email,
            FILTER_VALIDATE_EMAIL
        )) {
            return false;
        }

        return hash_equals(
            $recipient->email,
            $email
        );
    }

    // ============================================
    // ENVOI INDIVIDUEL SÉCURISÉ
    // ============================================

    private function sendToRecipient(
        Campaign $campaign,
        CampaignRecipient $recipient
    ): void {

        $user = User::find(
            $recipient->user_id
        );

        if (!$this->canReceive(
            $user,
            $recipient
        )) {

            CampaignRecipient::whereKey(
                $recipient->id
            )
                ->where('status', 'pending')
                ->update([
                    'status' => 'skipped',
                ]);

            return;
        }

        // ========================================
        // RÉSERVATION ATOMIQUE DE L'ENVOI
        // ========================================

        $claimed = CampaignRecipient::whereKey(
            $recipient->id
        )
            ->where('status', 'pending')
            ->update([

                'status' => 'sending',

                'updated_at' => now(),

            ]);

        if ($claimed !== 1) {
            return;
        }

        // ========================================
        // PRÉPARATION DU MESSAGE
        // ========================================

        try {

            $locale = $user->locale === 'en'
                ? 'en'
                : 'fr';

            $subject = trim(
                $campaign->subjectFor($locale)
            );

            $message = trim(
                $campaign->messageFor($locale)
            );

            if (
                $subject === ''
                || $message === ''
                || preg_match('/[\r\n]/', $subject)
            ) {

                throw new \RuntimeException(
                    'Invalid campaign content.'
                );
            }

            // ====================================
            // LIEN SIGNÉ DE DÉSINSCRIPTION
            // ====================================

            $unsubscribeUrl = URL::signedRoute(

                'marketing.unsubscribe',

                [

                    'user' => $user->id,

                    'email_hash' => hash(
                        'sha256',
                        strtolower(
                            trim($user->email)
                        )
                    ),

                ]
            );

            $message .= $this->marketingFooter(
                $locale,
                $unsubscribeUrl
            );

        } catch (\Throwable $e) {

            $recipient->update([

                'status' => 'failed',

                'failed_at' => now(),

            ]);

            Log::warning(
                'GESTPHAR campaign preparation failed',
                [

                    'campaign_id' => $campaign->id,

                    'recipient_id' => $recipient->id,

                    'exception' => get_class($e),

                ]
            );

            return;
        }

        // ========================================
        // DERNIÈRE VÉRIFICATION AVANT ENVOI
        // ========================================

        $user = User::find(
            $recipient->user_id
        );

        if (!$this->canReceive(
            $user,
            $recipient
        )) {

            $recipient->update([
                'status' => 'skipped',
            ]);

            return;
        }

        if (
            !$this->isMarketingEnabled()
            || Campaign::whereKey($campaign->id)
                ->where('status', 'sending')
                ->doesntExist()
        ) {

            $recipient->update([
                'status' => 'pending',
            ]);

            return;
        }

        // ========================================
        // TRANSMISSION SMTP
        // ========================================

        try {

            Mail::raw(
                $message,
                function ($mail) use (
                    $recipient,
                    $subject,
                    $unsubscribeUrl
                ) {

                    $mail->to(
                        $recipient->email
                    );

                    $mail->subject(
                        $subject
                    );

                    $mail->getSymfonyMessage()
                        ->getHeaders()
                        ->addTextHeader(

                            'List-Unsubscribe',

                            '<' . $unsubscribeUrl . '>'

                        );
                }
            );

        } catch (\Throwable $e) {

            // Le serveur SMTP peut avoir accepté
            // le message avant une erreur réseau.
            // Ne jamais renvoyer automatiquement.

            $recipient->update([

                'status' => 'uncertain',

                'failed_at' => now(),

            ]);

            Log::warning(
                'GESTPHAR campaign delivery uncertain',
                [

                    'campaign_id' => $campaign->id,

                    'recipient_id' => $recipient->id,

                    'exception' => get_class($e),

                ]
            );

            return;
        }

        // ========================================
        // ENREGISTREMENT DE L'ENVOI
        // ========================================

        $recipient->update([

            'status' => 'sent',

            'sent_at' => now(),

            'failed_at' => null,

        ]);

        $this->info(
            "Destinataire #{$recipient->id} traité."
        );
    }

    // ============================================
    // PIED DE PAGE COMMERCIAL BILINGUE
    // ============================================

    private function marketingFooter(
        string $locale,
        string $unsubscribeUrl
    ): string {

        if ($locale === 'en') {

            return "\n\n"
                . "----------------------------------------\n"
                . "GESTPHAR - Kinshasa, DRC\n\n"
                . "You are receiving this message because "
                . "you agreed to receive marketing communications.\n\n"
                . "To stop receiving these messages:\n"
                . $unsubscribeUrl
                . "\n\n"
                . "Never share your password or license key.";
        }

        return "\n\n"
            . "----------------------------------------\n"
            . "GESTPHAR - Kinshasa, RDC\n\n"
            . "Vous recevez ce message parce que vous avez "
            . "accepté nos communications commerciales.\n\n"
            . "Pour ne plus recevoir ces messages :\n"
            . $unsubscribeUrl
            . "\n\n"
            . "Ne communiquez jamais votre mot de passe "
            . "ou votre clé de licence.";
    }

    // ============================================
    // FINALISATION DES CAMPAGNES
    // ============================================

    private function completeCampaign(
        Campaign $campaign
    ): void {

        $remaining = $campaign->recipients()

            ->whereIn('status', [
                'pending',
                'sending',
            ])

            ->exists();

        if ($remaining) {
            return;
        }

        $updated = Campaign::whereKey(
            $campaign->id
        )
            ->where('status', 'sending')
            ->update([

                'status' => 'completed',

                'completed_at' => now(),

            ]);

        if ($updated !== 1) {
            return;
        }

        $summary = [

            'campaign_id' => $campaign->id,

            'sent' => $campaign->recipients()
                ->where('status', 'sent')
                ->count(),

            'failed' => $campaign->recipients()
                ->where('status', 'failed')
                ->count(),

            'skipped' => $campaign->recipients()
                ->where('status', 'skipped')
                ->count(),

            'uncertain' => $campaign->recipients()
                ->where('status', 'uncertain')
                ->count(),

        ];

        Log::info(
            'GESTPHAR campaign processing completed',
            $summary
        );

        $this->info(
            "Campagne #{$campaign->id} terminée."
        );

        $this->table(

            ['Résultat', 'Nombre'],

            [

                ['Envoyés', $summary['sent']],

                ['Échecs', $summary['failed']],

                ['Ignorés', $summary['skipped']],

                ['À vérifier', $summary['uncertain']],

            ]
        );
    }
}