<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;

class PdfController extends Controller
{
    public function generateReceipt($reference)
    {
        $order = Order::where('reference', $reference)->firstOrFail();

        $data = [
            'order' => $order,
            'license' => $order->license,
            'date' => now()->format('d/m/Y H:i'),
        ];

        $pdf = Pdf::loadView('pdf.receipt', $data);
        
        return $pdf->download('recu-' . $order->reference . '.pdf');
    }
}