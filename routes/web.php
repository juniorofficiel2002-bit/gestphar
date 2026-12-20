<?php

use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\PdfController;
use App\Http\Controllers\ResetController;
use App\Http\Controllers\DownloadController;
use App\Models\Order;
use App\Models\Review;
use App\Models\Media;
use App\Models\Setting;
use App\Models\Testimonial;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

// ============================================
// ROUTES PUBLIQUES
// ============================================

Route::get('/', function () {
    return view('welcome', [
        'homeTitle' => Setting::get('home_title', 'Gérez votre pharmacie'),
        'homeSubtitle' => Setting::get('home_subtitle', 'en toute simplicité.'),
        'homeDescription' => Setting::get('home_description', 'GESTPHAR est la solution complète et 100% hors-ligne pour gérer vos ventes, stocks, alertes et factures en RDC.'),
    ]);
})->name('home');

Route::get('/logiciel/gestphar', function () {
    $reviews = Review::where('status', 'approved')->latest()->take(10)->get();
    $media = Media::where('is_published', true)->orderBy('sort_order')->get();
    $testimonials = Testimonial::where('is_published', true)->latest()->take(6)->get();

    return view('product.show', [
        'reviews' => $reviews,
        'media' => $media,
        'testimonials' => $testimonials,
        'priceCdf' => Setting::get('price_cdf', '500000'),
        'priceUsd' => Setting::get('price_usd', '180'),
        'productTitle' => Setting::get('product_title', 'GESTPHAR - Édition Officielle'),
        'productDescription' => Setting::get('product_description', ''),
        'productVersion' => Setting::get('product_version', '5.0.1'),
    ]);
})->name('product.show');

Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
Route::post('/checkout', [CheckoutController::class, 'process'])->name('checkout.process');

Route::get('/checkout/success/{reference}', function ($reference) {
    $order = Order::where('reference', $reference)->firstOrFail();
    return view('checkout.success', ['order' => $order]);
})->name('checkout.success');

Route::get('/checkout/receipt/{reference}', [PdfController::class, 'generateReceipt'])->name('checkout.receipt');
Route::get('/download/{reference}', [DownloadController::class, 'show'])->name('download.show');

Route::get('/reinitialiser', [ResetController::class, 'index'])->name('reset.index');
Route::post('/reinitialiser', [ResetController::class, 'process'])->name('reset.process');

Route::get('/langue/{locale}', function ($locale) {
    if (in_array($locale, ['fr', 'en'])) {
        session(['locale' => $locale]);
    }
    return back();
})->name('locale.switch');

// ============================================
// ROUTES AUTHENTIFIÉES (CLIENTS)
// ============================================

Route::middleware(['auth'])->group(function () {
    
    Route::get('/dashboard', function () {
        $orders = Order::where('email', auth()->user()->email)->latest()->get();
        return view('dashboard', compact('orders'));
    })->name('dashboard');

    Route::get('/parametres', fn() => view('settings'))->name('settings');

    Route::post('/parametres/preferences', function (Request $request) {
        session(['locale' => $request->locale]);
        
        if (auth()->check()) {
            auth()->user()->update([
                'locale' => $request->locale,
                'theme' => $request->theme,
            ]);
        }
        return back()->with('status', 'preferences-updated');
    })->name('settings.preferences');

    Route::put('/user/profile-information', function (Request $request) {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . auth()->id(),
            'phone' => 'nullable|string|max:20',
        ]);
        auth()->user()->update($validated);
        return back()->with('status', 'profile-updated');
    })->name('user-profile-information.update');

    Route::post('/user/profile-photo', function (Request $request) {
        $request->validate([
            'profile_photo' => 'required|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        if ($request->hasFile('profile_photo')) {
            $path = $request->file('profile_photo')->store('profile-photos', 'public');
            auth()->user()->update(['profile_photo_path' => $path]);
        }

        return back()->with('status', 'profile-updated');
    })->name('user-profile-photo.update');
});