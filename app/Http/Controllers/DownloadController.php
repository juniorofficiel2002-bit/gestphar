<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Release;
use Illuminate\Support\Facades\Storage;

class DownloadController extends Controller
{
    public function show($reference)
    {
        $order = Order::where('reference', $reference)->firstOrFail();

        if (!$order->isPaid()) {
            abort(403, 'Cette commande n\'est pas encore payée.');
        }

        if (!$order->license) {
            abort(404, 'Aucune licence associée à cette commande.');
        }

        $releases = Release::where('is_published', true)->orderBy('created_at', 'desc')->get();

        $downloadUrls = [];
        foreach ($releases as $release) {
            try {
                $downloadUrls[$release->id] = Storage::disk('r2')->temporaryUrl(
                    $release->r2_file_path,
                    now()->addHour()
                );
            } catch (\Exception $e) {
                $downloadUrls[$release->id] = '#';
            }
        }

        return view('download.show', [
            'order' => $order,
            'releases' => $releases,
            'downloadUrls' => $downloadUrls,
        ]);
    }
}