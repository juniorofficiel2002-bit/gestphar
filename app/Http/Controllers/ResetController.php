<?php

namespace App\Http\Controllers;

use App\Mail\LicenseReset;
use App\Models\License;
use App\Models\ResetLog;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ResetController extends Controller
{
    public function index()
    {
        return view('reset.index');
    }

    public function process(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'code' => 'required|string',
        ]);

        $email = strtolower(trim($validated['email']));
        $code = strtoupper(trim($validated['code']));

        $license = License::where('license_key', $code)->first();

        if (!$license) {
            return back()->withErrors(['code' => 'Code de licence introuvable.']);
        }

        if (strtolower($license->order->email) !== $email) {
            return back()->withErrors(['email' => 'L\'email ne correspond pas à cette licence.']);
        }

        if (!$license->canReset()) {
            return back()->withErrors(['code' => 'Limite de réinitialisation atteinte ou délai de 24h non respecté.']);
        }

        $license->update([
            'machine_id' => null,
            'activated_at' => null,
            'reset_count' => $license->reset_count + 1,
            'last_reset_at' => now(),
        ]);

        ResetLog::create([
            'license_id' => $license->id,
            'reset_by' => 'client',
            'ip_address' => $request->ip(),
        ]);

        if (Setting::get('notify_reset', 'true') === 'true') {
            try {
                Mail::to($email)->send(new LicenseReset($license));
            } catch (\Exception $e) {
                \Log::error('Erreur email reset : ' . $e->getMessage());
            }
        }

        return back()
            ->with('success', 'Votre licence a été réinitialisée avec succès.')
            ->with('license_key', $license->license_key);
    }
}