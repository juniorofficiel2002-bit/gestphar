<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(\Laravel\Fortify\Contracts\LogoutResponse::class, function () {
            return new class implements \Laravel\Fortify\Contracts\LogoutResponse {
                public function toResponse($request)
                {
                    return $request->wantsJson() ? response()->noContent() : redirect()->route('home');
                }
            };
        });
        $this->app->singleton(\Laravel\Fortify\Contracts\LoginResponse::class, function () {
            return new class implements \Laravel\Fortify\Contracts\LoginResponse {
                public function toResponse($request)
                {
                    $request->session()->forget('url.intended');
                    return $request->wantsJson()
                        ? response()->json(['two_factor' => false])
                        : redirect()->route('home')->with('gp_login_animation', true);
                }
            };
        });
    }

    public function boot(): void
    {
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Login::class, function ($event) {
            if (in_array($event->guard, ['web', 'admin'], true) && request()->hasSession()) {
                if (!\Illuminate\Support\Facades\Auth::guard($event->guard)->viaRemember()) request()->session()->put('gp_idle_'.$event->guard, ['id' => $event->user->getAuthIdentifier(), 'at' => time()]);
            }
        });
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Logout::class, function ($event) {
            if (request()->hasSession()) request()->session()->forget('gp_idle_'.$event->guard);
        });
        $this->configureActions();

        $this->configureViews();

        $this->configureRateLimiting();
    }

    // ============================================
    // ACTIONS D'AUTHENTIFICATION
    // ============================================

    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(
            ResetUserPassword::class
        );

        Fortify::updateUserPasswordsUsing(\App\Actions\Fortify\UpdateUserPassword::class);

        Fortify::createUsersUsing(
            CreateNewUser::class
        );
    }

    // ============================================
    // INTERFACES GESTPHAR
    // ============================================

    private function configureViews(): void
    {
        // CONNEXION CLIENT

        Fortify::loginView(
            fn () => view('auth.login')
        );

        // INSCRIPTION CLIENT

        Fortify::registerView(
            fn () => view('auth.register')
        );

        // MOT DE PASSE OUBLIE

        Fortify::requestPasswordResetLinkView(
            fn () => view('auth.forgot-password')
        );

        // REINITIALISATION DU MOT DE PASSE

        Fortify::resetPasswordView(
            fn () => view('auth.reset-password')
        );
    }

    // ============================================
    // LIMITATION DES TENTATIVES
    // ============================================

    private function configureRateLimiting(): void
    {
        RateLimiter::for(
            'two-factor',

            function (Request $request) {

                return Limit::perMinute(5)

                    ->by(
                        $request->session()->get('login.id')
                    );
            }
        );

        RateLimiter::for(
            'login',

            function (Request $request) {

                $username = $request->input(
                    Fortify::username()
                );

                $username = is_string($username)
                    ? $username
                    : '';

                $throttleKey = Str::transliterate(

                    Str::lower($username)

                    . '|'

                    . $request->ip()
                );

                return [
                    Limit::perMinute(5)->by('identity:' . hash('sha256', $throttleKey)),
                    Limit::perMinute(30)->by('ip:' . $request->ip()),
                ];
            }
        );
    }
}
