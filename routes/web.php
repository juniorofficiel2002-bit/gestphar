<?php

use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\PdfController;
use App\Http\Controllers\ResetController;
use App\Http\Controllers\DownloadController;
use App\Http\Controllers\OrderRecoveryController;
use App\Http\Middleware\EnsureOrderAccess;

use App\Models\Order;
use App\Models\Review;
use App\Models\Media;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\LoyaltyAccount;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;

// ============================================
// PAGE D'ACCUEIL
// ============================================

Route::get('/', function () {

    return view('welcome', [

        'homeTitle' => Setting::localized(
            'home_title',
            __('messages.hero_title')
        ),

        'homeSubtitle' => Setting::localized(
            'home_subtitle',
            __('messages.hero_subtitle')
        ),

        'homeDescription' => Setting::localized(
            'home_description',
            __('messages.hero_desc')
        ),

    ]);

})->name('home');

// ============================================
// PRÉSENTATION DU LOGICIEL
// ============================================

Route::get('/logiciel/gestphar', function () {

    $reviews = Review::where('status', 'approved')
        ->latest()
        ->take(10)
        ->get();

    $media = Media::where('is_published', true)
        ->orderBy('sort_order')
        ->get();

    $testimonials = Testimonial::where('is_published', true)
        ->latest()
        ->take(6)
        ->get();

    return view('product.show', [

        'reviews' => $reviews,

        'media' => $media,

        'testimonials' => $testimonials,

        'priceCdf' => Setting::get(
            'price_cdf',
            '500000'
        ),

        'priceUsd' => Setting::get(
            'price_usd',
            '180'
        ),

        'productTitle' => Setting::localized(
            'product_title',
            __('messages.product_title')
        ),

        'productDescription' => Setting::localized(
            'product_description',
            __('messages.product_desc')
        ),

        'productVersion' => Setting::get(
            'product_version',
            '5.0.1'
        ),

    ]);

})->name('product.show');

// ============================================
// ACHAT ET PAIEMENT
// ============================================

Route::get('/checkout', [
    CheckoutController::class,
    'index',
])->name('checkout.index');

Route::post('/checkout', [
    CheckoutController::class,
    'process',
])
    ->middleware('throttle:10,1,gp-web-1:')
    ->name('checkout.process');

// ============================================
// COMMANDES PROTÉGÉES
// ============================================

Route::middleware([
    EnsureOrderAccess::class,
    'throttle:60,1,gp-web-2:',
])->group(function () {

    // Confirmation et consultation de commande.

    Route::get(
        '/checkout/success/{reference}',
        function (Request $request, string $reference) {

            $order = $request->attributes->get(
                'authorizedOrder'
            );

            abort_unless($order instanceof Order, 404);

            $order->loadMissing('license');

            return view('checkout.success', [
                'order' => $order,
            ]);

        }
    )->name('checkout.success');

    // Téléchargement du reçu PDF.

    Route::get(
        '/checkout/receipt/{reference}',
        function (Request $request, string $reference) {

            $order = $request->attributes->get(
                'authorizedOrder'
            );

            abort_unless($order instanceof Order, 404);

            abort_unless(
                $order->isPaid(),
                403,
                app()->getLocale() === 'en'
                    ? 'Payment has not been confirmed.'
                    : 'Le paiement n’a pas été confirmé.'
            );

            return app(PdfController::class)
                ->generateReceipt($reference);

        }
    )->name('checkout.receipt');

    // Téléchargement sécurisé de GESTPHAR.

    Route::get('/download/{reference}', [
        DownloadController::class,
        'show',
    ])->name('download.show');

});

// ============================================
// RÉCUPÉRATION SÉCURISÉE DES ACHATS
// ============================================

Route::prefix('recuperer-achats')
    ->name('recovery.')
    ->controller(OrderRecoveryController::class)
    ->group(function () {

        // Afficher le formulaire.

        Route::get('/', 'index')
            ->middleware('throttle:30,1,gp-web-3:')
            ->name('index');

        // Envoyer un lien sécurisé par e-mail.

        Route::post('/', 'send')
            ->middleware('throttle:10,15,gp-web-4:')
            ->name('send');

        // Vérifier le lien sans consommer le jeton.

        Route::get('/confirmation', 'confirm')
            ->middleware('throttle:20,1,gp-web-5:')
            ->name('confirm');

        // Consommer le jeton à usage unique.

        Route::post('/confirmation', 'recover')
            ->middleware('throttle:5,10,gp-web-6:')
            ->name('recover');

        // Consulter les achats récupérés.

        Route::get('/commandes', 'orders')
            ->middleware('throttle:30,1,gp-web-7:')
            ->name('orders');

    });

// ============================================
// RÉINITIALISATION DE LICENCE
// ============================================

Route::get('/reinitialiser', [
    ResetController::class,
    'index',
])->name('reset.index');

Route::post('/reinitialiser', [
    ResetController::class,
    'process',
])
    ->middleware('throttle:5,10,gp-web-8:')
    ->name('reset.process');

// ============================================
// CHANGEMENT DE LANGUE
// ============================================

Route::get('/langue/{locale}', function (
    Request $request,
    string $locale
) {

    abort_unless(
        in_array($locale, ['fr', 'en'], true),
        404
    );

    $request->session()->put('locale', $locale);

    if ($request->user()) {

        $request->user()->update([
            'locale' => $locale,
        ]);

    }

    app()->setLocale($locale);

    return back();

})
    ->where('locale', 'fr|en')
    ->middleware('throttle:30,1,gp-web-9:')
    ->name('locale.switch');

// ============================================
// ESPACE CLIENT AUTHENTIFIÉ
// ============================================

Route::middleware(['auth'])->group(function () {

    // ========================================
    // TABLEAU DE BORD CLIENT
    // ========================================

    Route::get('/dashboard', function (
        Request $request
    ) {

        $user = $request->user();

        $orders = Order::where(
            'user_id',
            $user->id
        )
            ->with('license')
            ->latest()
            ->get();

        // ====================================
        // AVIS : ACHATS ADMISSIBLES UNIQUEMENT
        // ====================================

        $reviewEligibleOrders = !$user->is_admin
            ? Order::query()
                ->eligibleForReview()
                ->where('user_id', $user->id)
                ->latest()
                ->get()
            : collect();

        $reviewsByOrder = $reviewEligibleOrders->isNotEmpty()
            ? Review::withTrashed()
                ->whereIn('order_id', $reviewEligibleOrders->pluck('id'))
                ->get()
                ->keyBy('order_id')
            : collect();

        // ====================================
        // PROGRAMME DE FIDÉLITÉ
        // ====================================

        $loyaltyEnabled = Setting::get(
            'loyalty_enabled',
            'false'
        ) === 'true';

        $loyaltyAccount = LoyaltyAccount::where(
            'user_id',
            $user->id
        )->first();

        $loyaltyPoints = (int) (
            $loyaltyAccount?->points ?? 0
        );

        $lifetimePoints = (int) (
            $loyaltyAccount?->lifetime_points ?? 0
        );

        $loyaltyLevel = $loyaltyAccount?->level()
            ?? 'bronze';

        $loyaltyTransactions = $loyaltyAccount
            ? $loyaltyAccount->transactions()
                ->latest('id')
                ->take(10)
                ->get()
            : collect();

        return view('dashboard', [

            'orders' => $orders,

            'reviewEligibleOrders' => $reviewEligibleOrders,

            'reviewsByOrder' => $reviewsByOrder,

            'loyaltyEnabled' => $loyaltyEnabled,

            'loyaltyAccount' => $loyaltyAccount,

            'loyaltyPoints' => $loyaltyPoints,

            'lifetimePoints' => $lifetimePoints,

            'loyaltyLevel' => $loyaltyLevel,

            'loyaltyTransactions' => $loyaltyTransactions,

        ]);

    })->name('dashboard');

    // ========================================
    // AVIS CLIENT APRÈS ACHAT ADMISSIBLE
    // Aucun visiteur ni administrateur ne peut soumettre un avis.
    // La commande et le client sont déterminés côté serveur.
    // ========================================

    Route::post('/avis', function (Request $request) {

        $user = $request->user();

        abort_if(!$user || $user->is_admin, 403);

        $validated = $request->validate([
            'order_id' => ['required', 'integer'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        \Illuminate\Support\Facades\DB::transaction(function () use ($user, $validated) {

            $order = Order::query()
                ->eligibleForReview()
                ->where('user_id', $user->id)
                ->whereKey($validated['order_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if (Review::withTrashed()->where('order_id', $order->id)->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'order_id' => app()->getLocale() === 'en'
                        ? 'A review has already been submitted for this purchase.'
                        : 'Un avis a déjà été envoyé pour cet achat.',
                ]);
            }

            Review::create([
                'order_id' => $order->id,
                'rating' => (int) $validated['rating'],
                'comment' => $validated['comment'] ?? null,
                'status' => Review::STATUS_PENDING,
            ]);
        });

        return redirect()->route('dashboard')->with(
            'review_status',
            app()->getLocale() === 'en'
                ? 'Thank you. Your review has been submitted for moderation.'
                : 'Merci. Votre avis a été envoyé pour modération.'
        );

    })
        ->middleware('throttle:5,10,gp-client-reviews:')
        ->name('reviews.store');

    // ========================================
    // PARAMÈTRES UTILISATEUR
    // ========================================

    Route::get('/parametres', function (
        Request $request
    ) {

        $user = $request->user();

        return view('settings', [

            'marketingConsent' =>
                $user->marketing_consent_at !== null,

            'marketingConsentAt' =>
                $user->marketing_consent_at,

            'marketingEnabled' => Setting::get(
                'marketing_enabled',
                'false'
            ) === 'true',

        ]);

    })->name('settings');

    // ========================================
    // LANGUE, APPARENCE ET NOTIFICATIONS
    // ========================================

    Route::post(
        '/parametres/preferences',
        function (Request $request) {

            $user = $request->user();

            $validated = $request->validate([

                'locale' => [
                    'required',
                    Rule::in(['fr', 'en']),
                ],

                'theme' => [
                    'required',
                    Rule::in(['light', 'dark']),
                ],

                'reduce_animations' => ['sometimes', 'required', 'boolean'],

                'notifications_updates' => [
                    'sometimes',
                    'required',
                    'boolean',
                ],

            ]);

            $preferences = [

                'locale' => $validated['locale'],

                'theme' => $validated['theme'],

            ];

            // Conserver la préférence actuelle
            // si le champ est absent du formulaire.

            if (
                array_key_exists(
                    'notifications_updates',
                    $validated
                )
            ) {

                $preferences['notifications_updates'] =
                    (bool) $validated['notifications_updates'];
            }

            if (array_key_exists('reduce_animations', $validated)) {
                $preferences['reduce_animations'] = (bool) $validated['reduce_animations'];
            }
            $user->update($preferences);

            // Actualisation de la langue.

            $request->session()->put(
                'locale',
                $validated['locale']
            );

            app()->setLocale(
                $validated['locale']
            );

            return back()->with(
                'status',
                'preferences-updated'
            );

        }
    )
        ->middleware('throttle:20,1,gp-web-10:')
        ->name('settings.preferences');

    // ========================================
    // COMMUNICATIONS COMMERCIALES
    // ========================================

    Route::post(
        '/parametres/communication',
        function (Request $request) {

            $user = $request->user();

            abort_if($user->is_admin, 403);

            $validated = $request->validate([

                'marketing_consent' => [
                    'required',
                    'boolean',
                ],

            ]);

            $consent = (bool) (
                $validated['marketing_consent']
            );

            if ($consent) {

                // Une adresse e-mail vérifiée est
                // obligatoire pour recevoir les campagnes.

                if (!$user->email_verified_at) {

                    return back()->withErrors([

                        'marketing_consent' =>
                            app()->getLocale() === 'en'

                                ? 'Please verify your email address first.'

                                : 'Veuillez d’abord vérifier votre adresse e-mail.',

                    ]);

                }

                $user->marketing_consent_at =
                    $user->marketing_consent_at ?? now();

            } else {

                // La désinscription reste possible
                // même lorsque le marketing est désactivé.

                $user->marketing_consent_at = null;

            }

            $user->save();

            Log::info(
                'GESTPHAR marketing preference updated',
                [
                    'user_id' => $user->id,
                    'consent' => $consent,
                ]
            );

            return back()->with(
                'status',
                'marketing-updated'
            );

        }
    )
        ->middleware('throttle:10,1,gp-web-11:')
        ->name('settings.marketing');

    // ========================================
    // MODIFICATION DU PROFIL
    // ========================================

    Route::put(
        '/user/profile-information',
        function (Request $request) {

            $user = $request->user();

            $isFrench = app()->getLocale() !== 'en';

            $validated = $request->validate([

                'name' => [
                    'required',
                    'string',
                    'max:255',
                ],

                'email' => [
                    'required',
                    'email',
                    'max:255',
                ],

                'phone' => [
                    'nullable',
                    'string',
                    'max:20',
                ],

                'current_password' => [
                    'nullable',
                    'string',
                    'max:255',
                ],

            ]);

            $newEmail = strtolower(
                trim($validated['email'])
            );

            // Vérification de l'unicité après
            // normalisation de l'adresse e-mail.

            $emailExists = User::whereRaw(
                'LOWER(email) = ?',
                [$newEmail]
            )
                ->where('id', '!=', $user->id)
                ->exists();

            if ($emailExists) {

                return back()->withErrors([

                    'email' => $isFrench

                        ? 'Cette adresse e-mail est déjà utilisée.'

                        : 'This email address is already in use.',

                ])->withInput(
                    $request->only([
                        'name',
                        'email',
                        'phone',
                    ])
                );

            }

            $emailChanged = $newEmail !== strtolower(
                trim($user->email)
            );

            // Exiger le mot de passe actuel pour
            // modifier l'adresse e-mail.

            if ($emailChanged) {

                if (

                    empty($validated['current_password'])

                    || !Hash::check(
                        $validated['current_password'],
                        $user->password
                    )

                ) {

                    return back()->withErrors([

                        'current_password' => $isFrench

                            ? 'Confirmez votre mot de passe actuel pour modifier votre adresse e-mail.'

                            : 'Confirm your current password to change your email address.',

                    ])->withInput(
                        $request->only([
                            'name',
                            'email',
                            'phone',
                        ])
                    );

                }

            }

            $user->name = trim(
                $validated['name']
            );

            $user->email = $newEmail;

            $user->phone =
                $validated['phone'] ?? null;

            // ====================================
            // PROTECTION DU CHANGEMENT D'EMAIL
            // ====================================

            if ($emailChanged) {

                $user->email_verified_at = null;

                // Le consentement commercial doit
                // être renouvelé pour la nouvelle adresse.

                $user->marketing_consent_at = null;

            }

            $user->save();

            if ($emailChanged) {

                $request->session()->regenerate();

                $request->session()->forget(
                    'authorized_orders'
                );

            }

            return back()->with(
                'status',
                'profile-updated'
            );

        }
    )
        ->middleware('throttle:5,10,gp-web-12:')
        ->name('user-profile-information.update');

    // ========================================
    // PHOTO DE PROFIL — CLOUDFLARE R2
    // ========================================

    Route::post(
        '/user/profile-photo',
        function (Request $request) {

            $user = $request->user();

            $request->validate([

                'profile_photo' => [
                    'required',
                    'image',
                    'mimes:jpeg,png,jpg,webp',
                    'max:10240',
                    'dimensions:max_width=4096,max_height=4096',
                ],

            ]);

            try {

                // GESTPHAR_PROFILE_PHOTO_C06D

                $path = app(
                    \App\Services\TrashSafeUploadService::class
                )->store(
                    $request->file('profile_photo'),
                    'profile_photo',
                    (int) $user->getKey()
                );

                if (!$path) {

                    throw new \RuntimeException(
                        'Profile photo upload failed'
                    );

                }

            } catch (\Exception $e) {

                Log::warning(
                    'GESTPHAR profile photo upload failed',
                    [
                        'user_id' => $user->id,
                        'exception' => get_class($e),
                    ]
                );

                return back()->withErrors([

                    'profile_photo' => __(
                        'messages.upload_failed'
                    ),

                ]);

            }

            try {

                if (!$user->update([
                    'profile_photo_path' => $path,
                ])) {
                    throw new \RuntimeException(
                        'GESTPHAR_PROFILE_PHOTO_UPDATE_FAILED'
                    );
                }

            } catch (\Exception $e) {

                // Preserve the uploaded object if the database update fails.
                // Physical file deletion remains prohibited.

                Log::error(
                    'GESTPHAR profile photo update failed',
                    [
                        'user_id' => $user->id,
                        'exception' => get_class($e),
                    ]
                );

                return back()->withErrors([

                    'profile_photo' => __(
                        'messages.upload_failed'
                    ),

                ]);

            }

            return back()->with(
                'status',
                'profile-photo-updated'
            );

        }
    )
        ->middleware('throttle:5,10,gp-web-13:')
        ->name('user-profile-photo.update');

});

// ============================================
// MESSAGERIE CLIENT - ADMINISTRATION
// ============================================

Route::middleware(['auth'])
    ->prefix('messagerie')
    ->name('support.')
    ->controller(SupportController::class)
    ->group(function () {

        // ====================================
        // LISTE DES CONVERSATIONS
        // ====================================

        Route::get('/', 'index')
            ->middleware('throttle:60,1,gp-web-14:')
            ->name('index');

        // ====================================
        // CRÉATION D'UNE CONVERSATION
        // ====================================

        Route::post('/', 'store')
            ->middleware('throttle:5,10,gp-web-15:')
            ->name('store');

        // ====================================
        // CONSULTATION D'UNE CONVERSATION
        // ====================================

        Route::get('/{reference}', 'show')
            ->middleware('throttle:60,1,gp-web-16:')
            ->name('show');

        // ====================================
        // ENVOI D'UNE RÉPONSE
        // ====================================

        Route::post('/{reference}/repondre', 'reply')
            ->middleware('throttle:15,1,gp-web-17:')
            ->name('reply');

        // ====================================
        // FERMETURE D'UNE CONVERSATION
        // ====================================

        Route::post('/{reference}/fermer', 'close')
            ->middleware('throttle:10,1,gp-web-18:')
            ->name('close');

        // ====================================
        // RÉOUVERTURE D'UNE CONVERSATION
        // ====================================

        Route::post('/{reference}/rouvrir', 'reopen')
            ->middleware('throttle:10,1,gp-web-19:')
            ->name('reopen');

    });

// ============================================
// DÉSINSCRIPTION COMMERCIALE SÉCURISÉE
// ============================================

// Afficher une confirmation avant de désinscrire
// le destinataire des communications commerciales.

Route::get(
    '/communication/desinscription/{user}',
    function (Request $request, User $user) {

        $expectedHash = hash(
            'sha256',
            strtolower(trim($user->email))
        );

        $providedHash = $request->query(
            'email_hash'
        );

        abort_unless(

            is_string($providedHash)

            && hash_equals(
                $expectedHash,
                $providedHash
            ),

            403
        );

        $isFrench = $user->locale !== 'en';

        $language = $isFrench ? 'fr' : 'en';

        $title = $isFrench

            ? 'Désinscription commerciale'

            : 'Marketing unsubscribe';

        $description = $isFrench

            ? 'Vous pouvez arrêter de recevoir les offres, promotions et communications commerciales de GESTPHAR.'

            : 'You can stop receiving offers, promotions and marketing communications from GESTPHAR.';

        $information = $isFrench

            ? 'Vous continuerez à recevoir les messages indispensables concernant vos commandes, licences et la sécurité de votre compte.'

            : 'You will continue to receive essential messages about your orders, licenses and account security.';

        $button = $isFrench

            ? 'Confirmer ma désinscription'

            : 'Confirm unsubscribe';

        $homeLabel = $isFrench

            ? 'Retour à l’accueil'

            : 'Back to home';

        $action = e(
            $request->fullUrl()
        );

        $csrf = e(
            csrf_token()
        );

        $home = e(
            route('home')
        );

        $title = e($title);

        $description = e($description);

        $information = e($information);

        $button = e($button);

        $homeLabel = e($homeLabel);

        $html = <<<HTML
<!DOCTYPE html>
<html lang="{$language}">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <meta name="robots"
          content="noindex, nofollow">

    <title>{$title} - GESTPHAR</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 24px;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f1f5f9;
            color: #1e293b;
            font-family: Arial, sans-serif;
        }

        main {
            width: 100%;
            max-width: 540px;
            padding: 40px;
            border-radius: 24px;
            background: #ffffff;
            box-shadow: 0 15px 40px rgba(0,0,0,.08);
            text-align: center;
        }

        .brand {
            font-size: 30px;
            font-weight: 800;
            color: #059669;
            margin-bottom: 30px;
        }

        h1 {
            font-size: 24px;
            margin-bottom: 20px;
        }

        p {
            color: #64748b;
            line-height: 1.7;
            font-size: 15px;
        }

        .information {
            padding: 18px;
            margin: 24px 0;
            border-radius: 12px;
            background: #f0fdf4;
            color: #166534;
            font-size: 14px;
        }

        button {
            width: 100%;
            padding: 16px;
            border: 0;
            border-radius: 12px;
            background: #059669;
            color: white;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
        }

        button:hover {
            background: #047857;
        }

        a {
            display: inline-block;
            margin-top: 24px;
            color: #059669;
            text-decoration: none;
            font-size: 14px;
        }

        @media (prefers-color-scheme: dark) {

            body {
                background: #0f172a;
                color: #f8fafc;
            }

            main {
                background: #1e293b;
            }

            p {
                color: #cbd5e1;
            }

            .information {
                background: #064e3b;
                color: #d1fae5;
            }

        }

        @media (max-width: 480px) {

            main {
                padding: 25px;
            }

        }

    </style>

</head>

<body>

    <main>

        <div class="brand">GESTPHAR</div>

        <h1>{$title}</h1>

        <p>{$description}</p>

        <div class="information">
            {$information}
        </div>

        <form method="POST" action="{$action}">

            <input type="hidden"
                   name="_token"
                   value="{$csrf}">

            <button type="submit">
                {$button}
            </button>

        </form>

        <a href="{$home}">
            {$homeLabel}
        </a>

    </main>

</body>
</html>
HTML;

        return response($html, 200)

            ->header(
                'Content-Type',
                'text/html; charset=UTF-8'
            )

            ->header(
                'Cache-Control',
                'no-store'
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
)
    ->middleware([
        'signed',
        'throttle:20,1,gp-web-20:',
    ])
    ->name('marketing.unsubscribe');

// ============================================
// CONFIRMATION DE LA DÉSINSCRIPTION
// ============================================

Route::post(
    '/communication/desinscription/{user}',
    function (Request $request, User $user) {

        $expectedHash = hash(
            'sha256',
            strtolower(trim($user->email))
        );

        $providedHash = $request->query(
            'email_hash'
        );

        abort_unless(

            is_string($providedHash)

            && hash_equals(
                $expectedHash,
                $providedHash
            ),

            403
        );

        // La désinscription est idempotente :
        // plusieurs confirmations donnent
        // toujours le même résultat.

        if ($user->marketing_consent_at !== null) {

            $user->marketing_consent_at = null;

            $user->save();

            Log::info(
                'GESTPHAR marketing unsubscribe',
                [
                    'user_id' => $user->id,
                ]
            );

        }

        $isFrench = $user->locale !== 'en';

        $language = $isFrench ? 'fr' : 'en';

        $title = $isFrench

            ? 'Désinscription confirmée'

            : 'Unsubscribe confirmed';

        $message = $isFrench

            ? 'Vous ne recevrez plus les communications commerciales de GESTPHAR.'

            : 'You will no longer receive GESTPHAR marketing communications.';

        $information = $isFrench

            ? 'Vous pourrez modifier votre choix à tout moment depuis les paramètres de votre compte.'

            : 'You can change your preferences at any time from your account settings.';

        $homeLabel = $isFrench

            ? 'Retour à GESTPHAR'

            : 'Return to GESTPHAR';

        $home = e(
            route('home')
        );

        $title = e($title);

        $message = e($message);

        $information = e($information);

        $homeLabel = e($homeLabel);

        $html = <<<HTML
<!DOCTYPE html>
<html lang="{$language}">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <meta name="robots"
          content="noindex, nofollow">

    <title>{$title} - GESTPHAR</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            padding: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f1f5f9;
            color: #1e293b;
            font-family: Arial, sans-serif;
        }

        main {
            width: 100%;
            max-width: 540px;
            background: white;
            padding: 40px;
            border-radius: 24px;
            box-shadow: 0 15px 40px rgba(0,0,0,.08);
            text-align: center;
        }

        .brand {
            color: #059669;
            font-size: 28px;
            font-weight: 800;
            margin-bottom: 30px;
        }

        .success {
            width: 80px;
            height: 80px;
            margin: 0 auto 24px;
            border-radius: 50%;
            background: #dcfce7;
            color: #059669;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 42px;
        }

        h1 {
            font-size: 24px;
        }

        p {
            color: #64748b;
            line-height: 1.7;
            font-size: 15px;
        }

        a {
            display: block;
            margin-top: 30px;
            padding: 16px;
            border-radius: 12px;
            background: #059669;
            color: white;
            font-weight: 700;
            text-decoration: none;
        }

        a:hover {
            background: #047857;
        }

        @media (prefers-color-scheme: dark) {

            body {
                background: #0f172a;
                color: #f8fafc;
            }

            main {
                background: #1e293b;
            }

            p {
                color: #cbd5e1;
            }

        }

        @media (max-width: 480px) {

            main {
                padding: 25px;
            }

        }

    </style>

</head>

<body>

    <main>

        <div class="brand">GESTPHAR</div>

        <div class="success">&#10003;</div>

        <h1>{$title}</h1>

        <p>{$message}</p>

        <p>{$information}</p>

        <a href="{$home}">
            {$homeLabel}
        </a>

    </main>

</body>

</html>
HTML;

        return response($html, 200)

            ->header(
                'Content-Type',
                'text/html; charset=UTF-8'
            )

            ->header(
                'Cache-Control',
                'no-store'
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
)
    ->middleware([
        'signed',
        'throttle:10,1,gp-web-21:',
    ])
    ->name('marketing.unsubscribe.confirm');

Route::get('/mes-telechargements', function (Request $request) {
    $orders = Order::query()->where('user_id', $request->user()->id)
        ->where('status', 'paid')->with('license')->latest()->get()
        ->filter(fn ($order) => $order->license && $order->license->isActive()
            && !$order->license->isBlocked() && !$order->license->isMachineBlocked());
    return response()->view('download.index', ['orders' => $orders])
        ->header('Cache-Control', 'private, no-store');
})->middleware('auth:web')->name('client.downloads');


Route::get('/mes-notifications', function (Request $request) {
    $user = $request->user('web');
    abort_if(!$user || $user->is_admin, 403);
    $items = app(\App\Services\ClientNotificationFeed::class)->items($user);
    return response()->view('client.notifications', compact('items'))->header('Cache-Control', 'private, no-store');
})->middleware('auth:web')->name('client.notifications');

Route::post('/mes-notifications/lues/{id?}', function (Request $request, ?string $id = null) {
    $user = $request->user('web');
    abort_if(!$user || $user->is_admin, 403);
    app(\App\Services\ClientNotificationFeed::class)->mark($user, $id);
    return redirect()->route('client.notifications', $id ? ['detail' => $id] : []);
})->middleware(['auth:web','throttle:30,1,gp-web-22:'])->name('client.notifications.read');

Route::post('/gp-idle/{guard}', function (Request $request, string $guard) {
    $remaining = \App\Http\Middleware\GestpharIdle::remaining($request, $guard, $request->boolean('activity'));
    return response()->json(['remaining' => $remaining])->header('Cache-Control', 'no-store');
})->whereIn('guard', ['web', 'admin'])->middleware('throttle:60,1,gp-web-23:')->name('gp.idle');


// GB03 V14: explicit email verification for commercial consent.
Route::post('/compte/verification-email', function (Request $request) {
    $user = $request->user('web');
    abort_if(!$user || $user->is_admin, 403);
    if (!$user->hasVerifiedEmail()) $user->sendEmailVerificationNotification();
    return back()->with('status', 'verification-link-sent');
})->middleware(['auth:web', 'throttle:3,1,gp-web-24:'])->name('verification.send');
Route::get('/compte/verification-email/{id}/{hash}', function (Request $request, string $id, string $hash) {
    $user = $request->user('web');
    abort_if(!$user || $user->is_admin || (string)$user->getKey() !== $id || !hash_equals(sha1($user->getEmailForVerification()), $hash), 403);
    if (!$user->hasVerifiedEmail() && $user->markEmailAsVerified()) event(new \Illuminate\Auth\Events\Verified($user));
    return redirect()->route('settings');
})->middleware(['auth:web', 'signed', 'throttle:6,1,gp-web-25:'])->name('verification.verify');


// GB03 V20H3: read-only background refresh, never renew idle activity.
Route::get('/admin/gp-chat-refresh/{record}', function (Request $request, string $record) {
    $user = $request->user('admin');
    $panel = \Filament\Facades\Filament::getPanel('admin');
    abort_unless($user && $user->canAccessPanel($panel), 403);
    $resource = \App\Filament\Resources\SupportConversations\SupportConversationResource::class;
    $conversation = $resource::getEloquentQuery()->whereKey($record)->firstOrFail();
    abort_unless($resource::canViewAny() && $resource::canView($conversation), 403);
    return response()->view('filament.support.chat-history', [
        'messages' => $conversation->messages()->latest('id')->limit(100)->get()->reverse(),
        'conversationId' => $conversation->getKey(),
    ])->header('Cache-Control', 'private, no-store');
})->middleware(['auth:admin', 'throttle:30,1,gp-web-26:'])->name('gp.admin.chat.refresh');

Route::get('/gp-client-counts', function (Request $request) {
    $user = $request->user('web');
    abort_if(!$user || $user->is_admin, 403);
    return response()->json([
        'client.notifications' => collect(app(\App\Services\ClientNotificationFeed::class)->items($user))->where('read', false)->count(),
        'support.index' => \App\Models\SupportMessage::where('sender_type', 'admin')->whereNull('read_at')
            ->whereHas('conversation', fn ($q) => $q->where('user_id', $user->id))->count(),
    ])->header('Cache-Control', 'private, no-store');
})->middleware(['auth:web', 'throttle:30,1,gp-web-27:'])->name('gp.client.counts');


// Public branding only; never expose arbitrary private R2 objects.
Route::get('/gp-brand/{name}', function (string $name) {
    abort_unless(preg_match('/^[a-f0-9]{32}\.(png|jpg|webp)$/D', $name), 404);
    abort_unless(in_array('gp-brand:' . $name, [Setting::get('site_logo_url'), Setting::get('site_favicon_url')], true), 404);
    $disk = Storage::disk('r2');
    $path = 'branding/' . $name;
    abort_unless($disk->exists($path), 404);
    $mime = ['png'=>'image/png','jpg'=>'image/jpeg','webp'=>'image/webp'][pathinfo($name, PATHINFO_EXTENSION)];
    return $disk->response($path, null, ['Content-Type'=>$mime,'X-Content-Type-Options'=>'nosniff','Cache-Control'=>'public, max-age=300'], 'inline');
})->where('name', '[a-f0-9]{32}\.(png|jpg|webp)')->name('gp.brand.image');


// GB03 V20H6: global unread support message count, read only.
Route::get('/admin/gp-support-count', function (Request $request) {
    $user = $request->user('admin');
    $panel = \Filament\Facades\Filament::getPanel('admin');
    abort_unless($user && $user->canAccessPanel($panel), 403);
    $resource = \App\Filament\Resources\SupportConversations\SupportConversationResource::class;
    abort_unless($resource::canViewAny(), 403);
    $count = \App\Models\SupportMessage::query()->where('sender_type', 'client')->whereNull('read_at')
        ->whereIn('conversation_id', $resource::getEloquentQuery()->select('support_conversations.id'))->count();
    return response()->json(['count' => $count])->header('Cache-Control', 'private, no-store');
})->middleware(['auth:admin', 'throttle:30,1,gp-web-28:'])->name('gp.admin.support.count');


// GESTPHAR_REST05_B

Route::middleware(['auth:web', 'throttle:10,1,gp-web-29:'])
    ->post(
        '/messagerie/{reference}/piece-jointe',
        [\App\Http\Controllers\SupportAttachmentController::class, 'uploadClient']
    )->name('support.attachment.upload');

Route::middleware(['auth:web', 'throttle:60,1,gp-web-30:'])
    ->get(
        '/messagerie/pieces-jointes/{attachment}/download',
        [\App\Http\Controllers\SupportAttachmentController::class, 'downloadClient']
    )->name('support.attachment.download');

Route::middleware(['auth:admin', 'throttle:10,1,gp-web-31:'])
    ->post(
        '/admin/messagerie/{reference}/piece-jointe',
        [\App\Http\Controllers\SupportAttachmentController::class, 'uploadAdmin']
    )->name('gp.admin.attachment.upload');

Route::middleware(['auth:admin', 'throttle:60,1,gp-web-32:'])
    ->get(
        '/admin/messagerie/pieces-jointes/{attachment}/download',
        [\App\Http\Controllers\SupportAttachmentController::class, 'downloadAdmin']
    )->name('gp.admin.attachment.download');


// GESTPHAR_REST05_F1

Route::middleware(['auth:web', 'throttle:120,1,gp-web-33:'])
    ->get(
        '/messagerie/pieces-jointes/{attachment}/preview',
        [\App\Http\Controllers\SupportAttachmentController::class, 'previewClient']
    )->name('support.attachment.preview');

Route::middleware(['auth:admin', 'throttle:120,1,gp-web-34:'])
    ->get(
        '/admin/messagerie/pieces-jointes/{attachment}/preview',
        [\App\Http\Controllers\SupportAttachmentController::class, 'previewAdmin']
    )->name('gp.admin.attachment.preview');


// GESTPHAR_REST05_H_V2

Route::middleware(['auth:web', 'throttle:60,1,gp-web-35:'])
    ->get(
        '/messagerie/{reference}/historique',
        [\App\Http\Controllers\SupportHistoryController::class, 'client']
    )->name('support.history');

Route::middleware(['auth:admin', 'throttle:60,1,gp-web-36:'])
    ->get(
        '/admin/messagerie/{reference}/historique',
        [\App\Http\Controllers\SupportHistoryController::class, 'admin']
    )->name('gp.admin.history');


// GESTPHAR_REST07_FINAL

Route::get(
    '/informations-legales',
    [\App\Http\Controllers\LegalDocumentController::class, 'index']
)->name('gp.legal.index');

Route::get(
    '/informations-legales/{type}/{version?}',
    [\App\Http\Controllers\LegalDocumentController::class, 'show']
)->where('type', 'privacy|cookies|terms|sales|licenses|refunds|legal')
    ->whereNumber('version')
    ->name('gp.legal.show');



// GB10_UI_07_CURRENT_PASSWORD

Route::post(
    '/parametres/mot-de-passe/verifier',
    function (\Illuminate\Http\Request $request) {

        $user = $request->user('web');

        abort_unless($user, 403);

        $validated = $request->validate([
            'password' => ['required', 'string', 'max:1024'],
        ]);

        $key = 'gp-settings-password-failures:' . $user->getKey();

        $limiter = app(
            \Illuminate\Cache\RateLimiter::class
        );

        $french = app()->getLocale() !== 'en';

        if ($limiter->tooManyAttempts($key, 20)) {

            return response()->json([
                'message' => $french
                    ? 'Veuillez patienter avant de réessayer.'
                    : 'Please wait before trying again.',
            ], 429)->withHeaders([
                'Cache-Control' => 'no-store',
                'Retry-After' => $limiter->availableIn($key),
            ]);
        }

        if (!\Illuminate\Support\Facades\Hash::check(
            $validated['password'],
            $user->getAuthPassword()
        )) {

            $limiter->hit($key, 60);

            return response()->json([
                'message' => $french
                    ? 'Le mot de passe actuel est incorrect.'
                    : 'The current password is incorrect.',
                'errors' => [
                    'password' => [
                        $french
                            ? 'Le mot de passe actuel est incorrect.'
                            : 'The current password is incorrect.',
                    ],
                ],
            ], 422)->header('Cache-Control', 'no-store');
        }

        $limiter->clear($key);

        return response()->json([
            'verified' => true,
        ])->header('Cache-Control', 'no-store');

    }
)->middleware(['auth:web'])
    ->name('gp.settings.password.verify');

/*
|--------------------------------------------------------------------------
| GESTPHAR - Secure account recovery
|--------------------------------------------------------------------------
*/
