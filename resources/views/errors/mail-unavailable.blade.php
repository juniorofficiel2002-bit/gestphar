<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">

    <title>{{ \App\Services\MailAvailabilityMessage::title() }} - GESTPHAR</title>

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            background: #f1f5f9;
            color: #172033;
            font-family: Inter, system-ui, sans-serif;
        }

        main {
            width: 100%;
            max-width: 480px;
            padding: 32px;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            background: #fff;
            text-align: center;
        }

        .logo {
            width: 140px;
            max-height: 75px;
            object-fit: contain;
            margin-bottom: 24px;
        }

        .icon {
            display: grid;
            place-items: center;
            width: 64px;
            height: 64px;
            margin: 0 auto 20px;
            border-radius: 18px;
            background: #fef3c7;
            color: #b45309;
        }

        h1 {
            font-size: 21px;
            line-height: 1.4;
        }

        p {
            font-size: 14px;
            line-height: 1.8;
            color: #64748b;
        }

        .button {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            min-height: 44px;
            margin-top: 20px;
            padding: 12px 24px;
            border-radius: 12px;
            background: #059669;
            color: #fff;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
        }

        @media (prefers-color-scheme: dark) {
            body {
                background: #0f172a;
                color: #f1f5f9;
            }

            main {
                background: #1e293b;
                border-color: #334155;
            }

            p { color: #cbd5e1; }

            .icon {
                background: #422006;
                color: #fbbf24;
            }
        }
    </style>
</head>

<body>
    <main>

        <img class="logo"
             src="{{ asset('images/logo.png') }}"
             alt="GESTPHAR">

        <div class="icon" aria-hidden="true">
            <svg width="32"
                 height="32"
                 viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.7">

                <rect x="3" y="5" width="18" height="14" rx="2"></rect>
                <path stroke-linecap="round"
                      stroke-linejoin="round"
                      d="m3 7 9 6 9-6"></path>

            </svg>
        </div>

        <h1>
            {{ \App\Services\MailAvailabilityMessage::title() }}
        </h1>

        <p>
            {{ \App\Services\MailAvailabilityMessage::message() }}
        </p>

        <a class="button" href="{{ url('/') }}">
            {{ app()->getLocale() === 'en'
                ? 'Back to home'
                : 'Retour à l’accueil' }}
        </a>

    </main>
</body>
</html>
