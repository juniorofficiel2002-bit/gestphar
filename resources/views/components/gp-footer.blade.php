@php
    $fr = app()->getLocale() !== 'en';

    $read = fn ($key, $default = '') =>
        (string) \App\Models\Setting::get(
            'footer_' . $key,
            $default
        );

    $name = \App\Models\Setting::get(
        'site_name',
        'GESTPHAR'
    ) ?: 'GESTPHAR';

    $https = fn ($url) =>
        filter_var($url, FILTER_VALIDATE_URL)
        && parse_url($url, PHP_URL_SCHEME) === 'https';

    $legal = [
        'terms' => ['Conditions d’utilisation', 'Terms of use'],
        'sales' => ['Conditions de vente', 'Terms of sale'],
        'privacy' => ['Confidentialité', 'Privacy policy'],
        'refund' => ['Remboursement', 'Refund policy'],
        'legal' => ['Mentions légales', 'Legal notice'],
    ];

    $contacts = [
        [
            $fr ? 'E-mail' : 'Email',
            (string) \App\Models\Setting::get('support_email', ''),
            'M3 5h18v14H3z M3 6l9 7 9-7'
        ],
        [
            $fr ? 'Téléphone' : 'Phone',
            (string) \App\Models\Setting::get('support_phone', ''),
            'M5 3h4l2 5-3 2a13 13 0 0 0 6 6l2-3 5 2v4c0 2-2 3-4 2C9 19 5 15 3 7c-1-2 0-4 2-4z'
        ],
        [
            $fr ? 'Adresse' : 'Address',
            $read('address'),
            'M12 22s8-8 8-14a8 8 0 1 0-16 0c0 6 8 14 8 14z M12 5a3 3 0 1 0 0 6a3 3 0 0 0 0-6'
        ],
    ];

    $socials = [
        'whatsapp' => [
            'WhatsApp',
            'M4 20l1-5a9 9 0 1 1 4 4z M9 8l-1 2 3 4 3 1 2-2'
        ],
        'facebook' => [
            'Facebook',
            'M14 22V12h4l1-4h-5V6c0-2 2-2 5-2V1h-4c-4 0-5 3-5 5v2H7v4h3v10'
        ],
        'instagram' => [
            'Instagram',
            'M7 3h10a4 4 0 0 1 4 4v10a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V7a4 4 0 0 1 4-4z M12 8a4 4 0 1 0 0 8a4 4 0 0 0 0-8 M17 6h1'
        ],
        'linkedin' => [
            'LinkedIn',
            'M4 9v12 M4 3v3 M10 21V9 M10 14c0-7 10-7 10 0v7'
        ],
    ];

    $activeSocials = array_filter(
        $socials,
        fn ($key) => $https($read($key)),
        ARRAY_FILTER_USE_KEY
    );
@endphp

<style>
    /* GB10_UI_02_FOOTER */

    .gp-footer {
        width: 100%;
        min-width: 0;
        margin-top: auto;
        color: #475569;
        font-size: 12px;
        line-height: 1.7;
        background: #f1f3f5;
        border-top: 1px solid #e2e8f0;
    }

    .gp-footer-inner {
        width: 100%;
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 24px;
        box-sizing: border-box;
    }

    .gp-footer-top {
        background: #ffffff;
        border-bottom: 1px solid #e2e8f0;
    }

    .gp-footer-socials {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: center;
        gap: 20px;
        padding: 15px 0;
    }

    .gp-footer-social {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 44px;
        height: 44px;
        border-radius: 50%;
        color: #334155;
        transition: color .15s, background .15s;
    }

    .gp-footer-social:hover {
        background: #e2e8f0;
        color: #059669;
    }

    .gp-footer-columns {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 32px;
        padding: 28px 0;
    }

    .gp-footer-column {
        min-width: 0;
    }

    .gp-footer-heading {
        margin: 0 0 12px;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .07em;
        color: #334155;
    }

    .gp-footer-link {
        display: block;
        margin: 7px 0;
        color: inherit;
        text-decoration: none;
        overflow-wrap: anywhere;
    }

    .gp-footer-link:hover {
        text-decoration: underline;
    }

    .gp-footer-contact {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        margin-bottom: 10px;
        overflow-wrap: anywhere;
    }

    .gp-footer-contact svg {
        flex-shrink: 0;
        margin-top: 2px;
    }

    .gp-footer-legal {
        margin-bottom: 6px;
    }

    .gp-footer-legal summary {
        cursor: pointer;
    }

    .gp-footer-legal-text {
        white-space: pre-wrap;
        overflow-wrap: anywhere;
        padding: 10px 0;
    }

    .gp-footer-bottom {
        background: #e2e5e9;
        border-top: 1px solid #dce1e7;
    }

    .gp-footer-bottom-content {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px 24px;
        padding: 14px 0;
        font-size: 11px;
    }

    .gp-footer-bottom-links {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 12px;
    }

    .gp-footer-bottom-links button,
    .gp-footer-bottom-links a {
        background: transparent;
        color: inherit;
        border: 0;
        padding: 4px 0;
        font: inherit;
        cursor: pointer;
    }

    .gp-footer-bottom-links button:hover,
    .gp-footer-bottom-links a:hover {
        text-decoration: underline;
    }

    .gp-footer a:focus-visible,
    .gp-footer button:focus-visible,
    .gp-footer summary:focus-visible {
        outline: 2px solid #059669;
        outline-offset: 3px;
    }

    .dark .gp-footer {
        background: #1f2937;
        color: #cbd5e1;
        border-color: #374151;
    }

    .dark .gp-footer-top {
        background: #111827;
        border-color: #374151;
    }

    .dark .gp-footer-heading,
    .dark .gp-footer-social {
        color: #e2e8f0;
    }

    .dark .gp-footer-social:hover {
        background: #374151;
        color: #34d399;
    }

    .dark .gp-footer-bottom {
        background: #111827;
        border-color: #374151;
    }

    @media (max-width: 767px) {
        .gp-footer-inner {
            padding: 0 18px;
        }

        .gp-footer-columns {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 22px 16px;
            padding: 24px 0;
        }

        .gp-footer-column:last-child {
            grid-column: 1 / -1;
        }

        .gp-footer-bottom-content {
            flex-direction: column;
            align-items: center;
            text-align: center;
        }

        .gp-footer-bottom-links {
            justify-content: center;
        }

        .gp-footer-socials {
            gap: 12px;
            padding: 10px 0;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .gp-footer-social {
            transition: none;
        }
    }
</style>

<footer class="gp-footer">

    @if(count($activeSocials) > 0)

        <div class="gp-footer-top">
            <div class="gp-footer-inner">
                <div class="gp-footer-socials">

                    @foreach($activeSocials as $key => [$label, $icon])

                        <a href="{{ $read($key) }}"
                           class="gp-footer-social"
                           aria-label="{{ $label }}"
                           title="{{ $label }}"
                           rel="noopener noreferrer">

                            <svg width="23"
                                 height="23"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.7"
                                 aria-hidden="true">

                                <path d="{{ $icon }}"/>

                            </svg>

                        </a>

                    @endforeach

                </div>
            </div>
        </div>

    @endif

    <div class="gp-footer-inner">

        <div class="gp-footer-columns">

            <section class="gp-footer-column">

                <h2 class="gp-footer-heading">
                    {{ $fr ? 'Assistance' : 'Help & support' }}
                </h2>

                @auth('web')

                    <a href="{{ route('support.index') }}"
                       class="gp-footer-link">

                        {{ $fr ? 'Messagerie' : 'Messaging' }}

                    </a>

                @else

                    <a href="{{ route('login') }}"
                       class="gp-footer-link">

                        {{ $fr ? 'Contacter le support' : 'Contact support' }}

                    </a>

                @endauth

            </section>

            <section class="gp-footer-column">

                <h2 class="gp-footer-heading">
                    Contact
                </h2>

                @foreach($contacts as [$label, $value, $icon])

                    @if(trim($value) !== '')

                        <div class="gp-footer-contact"
                             title="{{ $label }}">

                            <svg width="16"
                                 height="16"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.6"
                                 aria-hidden="true">

                                <path d="{{ $icon }}"/>

                            </svg>

                            <span>{{ $value }}</span>

                        </div>

                    @endif

                @endforeach

            </section>

            <section class="gp-footer-column">

                <h2 class="gp-footer-heading">

                    {{ $fr
                        ? 'Informations légales'
                        : 'Legal information' }}

                </h2>

                @foreach($legal as $key => $labels)

                    @php
                        $text = $read(
                            $key . '_' . ($fr ? 'fr' : 'en')
                        );
                    @endphp

                    @if(trim($text) !== '')

                        <details class="gp-footer-legal">

                            <summary>
                                {{ $labels[$fr ? 0 : 1] }}
                            </summary>

                            <div class="gp-footer-legal-text">
                                {{ $text }}
                            </div>

                        </details>

                    @endif

                @endforeach

                <a href="{{ route('gp.legal.index') }}"
                   class="gp-footer-link">

                    {{ $fr
                        ? 'Toutes les informations légales'
                        : 'All legal information' }}

                </a>

            </section>

        </div>

    </div>

    <div class="gp-footer-bottom">

        <div class="gp-footer-inner">

            <div class="gp-footer-bottom-content">

                <span>
                    &copy; {{ date('Y') }} {{ $name }}.
                    {{ $fr
                        ? 'Tous droits réservés.'
                        : 'All rights reserved.' }}
                </span>

                <div class="gp-footer-bottom-links">

                    <a href="{{ route('gp.legal.index') }}">

                        {{ $fr
                            ? 'Informations légales'
                            : 'Legal information' }}

                    </a>

                    <button type="button"
                            data-cookie-action="customize">

                        {{ $fr
                            ? 'Confidentialité et cookies'
                            : 'Privacy and cookies' }}

                    </button>

                </div>

            </div>

        </div>

    </div>

</footer>