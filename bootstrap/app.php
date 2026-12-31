<?php

use App\Http\Middleware\CheckMaintenance;
use App\Http\Middleware\SetLocale;
use App\Services\ApplicationErrorService;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))

    // ============================================
    // ROUTES DE L'APPLICATION
    // ============================================

    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )

    // ============================================
    // MIDDLEWARES
    // ============================================

    ->withMiddleware(function (Middleware $middleware): void {

        $middleware->prepend(\App\Http\Middleware\GestpharSecurityHeaders::class);

        // Maintenance native Laravel.

        $middleware->preventRequestsDuringMaintenance(
            except: [
                'admin',
                'admin/*',
                'livewire-*/*',
            ]
        );

        // Middlewares personnalisés GESTPHAR.

        $middleware->web(append: [
            \App\Http\Middleware\GestpharIdle::class,
            SetLocale::class,
            CheckMaintenance::class,
        ]);

    })

    // ============================================
    // GESTION DES EXCEPTIONS
    // ============================================

    ->booted(function () {
        // GESTPHAR_MAINTENANCE_ROUTE_SCOPE_V3
        app('events')->listen(
            \Illuminate\Routing\Events\RouteMatched::class,
            function ($event): void {
                if ($event->route->named('default-livewire.update')) {
                    $event->route->withoutMiddleware([
                        \App\Http\Middleware\CheckMaintenance::class,
                    ]);
                }
            }
        );
    })

    ->withExceptions(function (Exceptions $exceptions): void {

        // GB11_FINAL_MAIL_EXCEPTION_HANDLER

        $exceptions->render(function (
            \Symfony\Component\Mailer\Exception\TransportExceptionInterface $exception,
            \Illuminate\Http\Request $request
        ) {
            return \App\Services\MailAvailabilityMessage::response(
                $request
            );
        });

        // /GB11_FINAL_MAIL_EXCEPTION_HANDLER


        // Éviter de signaler plusieurs fois
        // la même instance d'une exception.

        $exceptions->dontReportDuplicates();

        // GB03 V15: do not expose SMTP transport errors to the visitor.
        $exceptions->render(function (\Symfony\Component\Mailer\Exception\TransportExceptionInterface $exception, Request $request) {
            if (!$request->routeIs('password.email')) {
                return null;
            }

            return redirect()->route('password.request')->withErrors([
                'email' => app()->getLocale() === 'en'
                    ? 'The password recovery service is not yet operational. Please try again later.'
                    : 'Le service de récupération du mot de passe reste à implémenter. Veuillez réessayer ultérieurement.',
            ]);
        });

        // ========================================
        // CENTRE DE LOGS GESTPHAR
        // ========================================

        $exceptions->report(function (\Throwable $exception): void {

            static $collecting = false;

            // Empêcher une boucle récursive.

            if ($collecting) {
                return;
            }

            $collecting = true;

            try {

                app(ApplicationErrorService::class)
                    ->captureException($exception);

            } catch (\Throwable $collectorException) {

                // Ne jamais interrompre l'application
                // si le centre de logs est indisponible.

                error_log(
                    '[GESTPHAR] Error collector failed: '
                    . get_class($collectorException)
                );

            } finally {

                $collecting = false;

            }

        });

        // ========================================
        // RÉPONSES JSON POUR LES API
        // ========================================

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) =>
                $request->is('api/*')
                || $request->expectsJson(),
        );

    })

    ->create();
