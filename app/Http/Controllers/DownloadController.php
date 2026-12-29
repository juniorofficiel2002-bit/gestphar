<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Release;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class DownloadController extends Controller
{
    // ============================================
    // CONFIGURATION
    // ============================================

    private const DOWNLOAD_DISK = 'r2';

    private const DOWNLOAD_URL_MINUTES = 10;

    // ============================================
    // TRADUCTIONS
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
    // TELECHARGEMENTS AUTORISES
    // ============================================

    public function show(
        Request $request,
        string $reference
    ) {

        // ========================================
        // 01. AUTORISATION DE LA COMMANDE
        // ========================================

        $authorizedOrder = $request->attributes->get(
            'authorizedOrder'
        );

        abort_unless(

            $authorizedOrder instanceof Order

            && $authorizedOrder->reference === $reference,

            403

        );

        // ========================================
        // 02. ACTUALISATION DES DONNEES
        // ========================================

        $order = $authorizedOrder->fresh(
            'license'
        );

        abort_unless(

            $order instanceof Order,

            404

        );

        // ========================================
        // 03. VERIFICATION DU PAIEMENT
        // ========================================

        abort_unless(

            $order->isPaid(),

            403,

            $this->tr(

                'Cette commande ne permet pas le téléchargement.',

                'This order does not allow downloads.'

            )

        );

        // ========================================
        // 04. VERIFICATION DE LA LICENCE
        // ========================================

        $license = $order->license;

        abort_unless(

            $license !== null,

            403,

            $this->tr(

                'Aucune licence disponible pour cette commande.',

                'No license available for this order.'

            )

        );

        abort_unless(

            $license->isActive()

            && !$license->isBlocked(),

            403,

            $this->tr(

                'Cette licence ne permet pas le téléchargement.',

                'This license does not allow downloads.'

            )

        );

        // ========================================
        // 05. VERIFICATION DE LA STATION
        // ========================================

        abort_if(

            $license->isMachineBlocked(),

            403,

            $this->tr(

                'Votre station est bloquée. Contactez le support GESTPHAR.',

                'Your workstation is blocked. Contact GESTPHAR support.'

            )

        );

        // ========================================
        // 06. VERSIONS DISPONIBLES
        // ========================================

        $releases = Release::query()

            ->available()

            ->orderByDesc('published_at')

            ->orderByDesc('created_at')

            ->get();

        $downloadUrls = [];

        // ========================================
        // 07. GENERATION DES LIENS TEMPORAIRES
        // ========================================

        foreach ($releases as $release) {

            $downloadUrls[$release->id] =

                $this->generateDownloadUrl(
                    $release,
                    $license->expires_at
                ) ?? '#';
        }

        // ========================================
        // 08. REPONSE SECURISEE
        // ========================================

        return response()

            ->view('download.show', [

                'order' => $order,

                'releases' => $releases,

                'downloadUrls' => $downloadUrls,

            ])

            ->header(

                'Cache-Control',

                'private, no-store, max-age=0'

            )

            ->header(

                'Referrer-Policy',

                'no-referrer'

            )

            ->header(

                'X-Robots-Tag',

                'noindex, nofollow'

            );
    }

    // ============================================
    // GENERATION SECURISEE DU LIEN R2
    // ============================================

    private function generateDownloadUrl(
        Release $release,
        ?\DateTimeInterface $licenseExpiresAt
    ): ?string {

        try {

            // ====================================
            // DISPONIBILITE DE LA VERSION
            // ====================================

            if (!$release->isAvailable()) {

                return null;
            }

            // ====================================
            // VALIDATION CENTRALISEE DU CHEMIN
            // ====================================

            if (!$release->hasValidInstallerPath()) {

                Log::warning(

                    'GESTPHAR: invalid release file path.',

                    [

                        'release_id' => $release->id,

                    ]

                );

                return null;
            }

            $path = $release->r2_file_path;

            // ====================================
            // STOCKAGE PRIVE CLOUDFLARE R2
            // ====================================

            $disk = Storage::disk(
                self::DOWNLOAD_DISK
            );

            if (!$disk->exists($path)) {

                Log::warning(

                    'GESTPHAR: release file unavailable.',

                    [

                        'release_id' => $release->id,

                    ]

                );

                return null;
            }

            // ====================================
            // EXPIRATION DU LIEN
            // ====================================

            $expiresAt = now()->addMinutes(
                self::DOWNLOAD_URL_MINUTES
            );

            if (

                $release->available_until !== null

                && $release->available_until
                    ->lessThan($expiresAt)

            ) {

                $expiresAt =
                    $release->available_until;
            }

            // Never issue a URL beyond the licensed period.
            if ($licenseExpiresAt !== null && $licenseExpiresAt < $expiresAt) {
                $expiresAt = \Illuminate\Support\Carbon::instance($licenseExpiresAt);
            }

            if (!$expiresAt->isFuture()) {

                return null;
            }

            // ====================================
            // GENERATION DU LIEN TEMPORAIRE
            // ====================================

            return $disk->temporaryUrl(

                $path,

                $expiresAt,

                [

                    'ResponseContentDisposition' =>
                        'attachment',

                ]

            );

        } catch (Throwable $exception) {

            Log::warning(

                'GESTPHAR: download URL generation failed.',

                [

                    'release_id' => $release->id,

                    'exception' =>
                        get_class($exception),

                ]

            );

            return null;
        }
    }
}