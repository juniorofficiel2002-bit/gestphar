<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Release;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class DownloadController extends Controller
{
    private function tr(string $fr, string $en): string
    {
        return app()->getLocale() === 'en'
            ? $en
            : $fr;
    }

    public function show(Request $request, string $reference)
    {
        // Utiliser uniquement la commande autorisée
        // par le middleware EnsureOrderAccess.

        $authorizedOrder = $request->attributes->get(
            'authorizedOrder'
        );

        abort_unless(
            $authorizedOrder instanceof Order
            && $authorizedOrder->reference === $reference,
            403
        );

        $order = $authorizedOrder->fresh('license');

        abort_unless($order instanceof Order, 404);

        abort_unless(
            $order->isPaid(),
            403,
            $this->tr(
                'Cette commande ne permet pas le téléchargement.',
                'This order does not allow downloads.'
            )
        );

        abort_unless(
            $order->license !== null,
            403,
            $this->tr(
                'Aucune licence disponible pour cette commande.',
                'No license available for this order.'
            )
        );

        $releases = Release::available()
            ->orderByDesc('published_at')
            ->orderByDesc('created_at')
            ->get();

        $downloadUrls = [];

        foreach ($releases as $release) {

            $downloadUrls[$release->id] = '#';

            try {

                $path = $release->r2_file_path;

                if (
                    !str_starts_with($path, 'releases/')
                    || str_contains($path, '..')
                    || strtolower(pathinfo(
                        $path,
                        PATHINFO_EXTENSION
                    )) !== 'exe'
                ) {
                    continue;
                }

                $disk = Storage::disk('r2');

                if (!$disk->exists($path)) {

                    Log::warning(
                        'GESTPHAR release file unavailable',
                        [
                            'release_id' => $release->id,
                        ]
                    );

                    continue;
                }

                // Validité maximale du lien : 10 minutes.

                $expiresAt = now()->addMinutes(10);

                if (
                    $release->available_until
                    && $release->available_until->lessThan($expiresAt)
                ) {
                    $expiresAt = $release->available_until;
                }

                if (!$expiresAt->isFuture()) {
                    continue;
                }

                $downloadUrls[$release->id] =
                    $disk->temporaryUrl(
                        $path,
                        $expiresAt,
                        [
                            'ResponseContentDisposition' =>
                                'attachment',
                        ]
                    );

            } catch (\Exception $e) {

                Log::warning(
                    'GESTPHAR download URL generation failed',
                    [
                        'release_id' => $release->id,
                        'exception' => get_class($e),
                    ]
                );
            }
        }

        return response()
            ->view('download.show', [
                'order' => $order,
                'releases' => $releases,
                'downloadUrls' => $downloadUrls,
            ])
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}