<!DOCTYPE html>
<html lang="{{ $mailLocale ?? 'fr' }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    @php
        $isFrench = ($mailLocale ?? 'fr') === 'fr';

        $siteName = \App\Models\Setting::get(
            'site_name',
            'GESTPHAR'
        );

        $supportEmail = \App\Models\Setting::get(
            'support_email',
            'support@gestphar.com'
        );

        $supportPhone = \App\Models\Setting::get(
            'support_phone',
            ''
        );

        $logoPath = public_path('images/logo.png');
    @endphp

    <title>
        {{ $isFrench
            ? 'Récupération sécurisée de vos achats'
            : 'Secure purchase recovery' }}
    </title>
</head>

<body style="
    margin: 0;
    padding: 0;
    background-color: #f1f5f9;
    font-family: Arial, Helvetica, sans-serif;
    color: #334155;
    -webkit-text-size-adjust: 100%;
">

    <!-- Aperçu dans la boîte de réception -->
    <div style="
        display: none;
        max-height: 0;
        overflow: hidden;
        opacity: 0;
    ">
        {{ $isFrench
            ? 'Retrouvez vos achats GESTPHAR grâce à votre lien personnel sécurisé.'
            : 'Recover your GESTPHAR purchases using your personal secure link.' }}
    </div>

    <table role="presentation"
           width="100%"
           cellspacing="0"
           cellpadding="0"
           border="0"
           style="background-color: #f1f5f9;">

        <tr>
            <td align="center" style="padding: 30px 12px;">

                <table role="presentation"
                       width="100%"
                       cellspacing="0"
                       cellpadding="0"
                       border="0"
                       style="
                           max-width: 600px;
                           background-color: #ffffff;
                           border: 1px solid #e2e8f0;
                           border-radius: 16px;
                           overflow: hidden;
                       ">

                    <!-- Bordure supérieure -->
                    <tr>
                        <td style="
                            height: 6px;
                            background-color: #10b981;
                        "></td>
                    </tr>

                    <!-- Identité GESTPHAR -->
                    <tr>
                        <td align="center"
                            style="padding: 35px 25px 20px;">

                            @if(isset($message) && is_readable($logoPath))

                                <img
                                    src="{{ $message->embed($logoPath) }}"
                                    alt="GESTPHAR"
                                    width="65"
                                    style="
                                        display: block;
                                        width: 65px;
                                        height: auto;
                                        margin: 0 auto 12px;
                                    "
                                >

                            @endif

                            <div style="
                                font-size: 28px;
                                font-weight: bold;
                                color: #137752;
                                letter-spacing: -1px;
                            ">
                                {{ $siteName }}
                            </div>

                            <p style="
                                font-size: 12px;
                                color: #64748b;
                                margin: 8px 0 0;
                            ">
                                {{ $isFrench
                                    ? 'Logiciel de gestion de pharmacie'
                                    : 'Pharmacy management software' }}
                            </p>

                        </td>
                    </tr>

                    <!-- En-tête de sécurité -->
                    <tr>
                        <td align="center"
                            style="padding: 15px 30px 25px;">

                            <div style="
                                display: inline-block;
                                padding: 10px 18px;
                                background-color: #d1fae5;
                                color: #047857;
                                border-radius: 30px;
                                font-size: 12px;
                                font-weight: bold;
                            ">
                                {{ $isFrench
                                    ? 'Vérification de sécurité'
                                    : 'Security verification' }}
                            </div>

                            <h1 style="
                                font-size: 26px;
                                line-height: 1.3;
                                color: #0f172a;
                                margin: 20px 0 15px;
                            ">
                                {{ $isFrench
                                    ? 'Retrouvez vos achats'
                                    : 'Recover your purchases' }}
                            </h1>

                            <p style="
                                font-size: 14px;
                                line-height: 1.8;
                                color: #64748b;
                                margin: 0;
                            ">
                                {{ $isFrench
                                    ? 'Nous avons reçu une demande de récupération des achats GESTPHAR associés à votre adresse e-mail.'
                                    : 'We received a request to recover GESTPHAR purchases associated with your email address.' }}
                            </p>

                        </td>
                    </tr>

                    <!-- Bouton de récupération -->
                    <tr>
                        <td align="center"
                            style="padding: 10px 25px 30px;">

                            <table role="presentation"
                                   cellspacing="0"
                                   cellpadding="0"
                                   border="0">

                                <tr>
                                    <td align="center"
                                        bgcolor="#137752"
                                        style="border-radius: 10px;">

                                        <a href="{{ $recoveryUrl }}"
                                           style="
                                               display: inline-block;
                                               padding: 17px 28px;
                                               color: #ffffff;
                                               font-size: 15px;
                                               font-weight: bold;
                                               text-decoration: none;
                                           ">
                                            {{ $isFrench
                                                ? 'Récupérer mes achats'
                                                : 'Recover my purchases' }}
                                        </a>

                                    </td>
                                </tr>

                            </table>

                            <p style="
                                font-size: 12px;
                                line-height: 1.7;
                                color: #64748b;
                                margin: 18px 0 0;
                            ">
                                {{ $isFrench
                                    ? 'Ce lien personnel expire dans'
                                    : 'This personal link expires in' }}

                                <strong>
                                    {{ $expiresInMinutes }} minutes.
                                </strong>
                            </p>

                        </td>
                    </tr>

                    <!-- Fonctionnalités accessibles -->
                    <tr>
                        <td style="padding: 0 25px 25px;">

                            <div style="
                                background-color: #f8fafc;
                                border: 1px solid #e2e8f0;
                                border-radius: 12px;
                                padding: 22px;
                            ">

                                <h2 style="
                                    font-size: 17px;
                                    color: #0f172a;
                                    margin: 0 0 15px;
                                ">
                                    {{ $isFrench
                                        ? 'Retrouvez vos services'
                                        : 'Access your services' }}
                                </h2>

                                @php
                                    $services = $isFrench
                                        ? [
                                            'Vos commandes GESTPHAR',
                                            'Vos clés de licence disponibles',
                                            'Vos reçus de paiement PDF',
                                            'Vos téléchargements autorisés',
                                            'La gestion de votre changement de station',
                                        ]
                                        : [
                                            'Your GESTPHAR orders',
                                            'Your available license keys',
                                            'Your PDF payment receipts',
                                            'Your authorized downloads',
                                            'Workstation transfer management',
                                        ];
                                @endphp

                                @foreach($services as $service)

                                    <table role="presentation"
                                           width="100%"
                                           cellspacing="0"
                                           cellpadding="0">

                                        <tr>

                                            <td style="
                                                width: 25px;
                                                padding: 7px 0;
                                                color: #10b981;
                                                font-weight: bold;
                                            ">
                                                &#10003;
                                            </td>

                                            <td style="
                                                padding: 7px 0;
                                                font-size: 13px;
                                                color: #475569;
                                                line-height: 1.6;
                                            ">
                                                {{ $service }}
                                            </td>

                                        </tr>

                                    </table>

                                @endforeach

                            </div>

                        </td>
                    </tr>

                    <!-- Avertissement de sécurité -->
                    <tr>
                        <td style="padding: 0 25px 25px;">

                            <div style="
                                background-color: #fffbeb;
                                border: 1px solid #fde68a;
                                border-radius: 10px;
                                padding: 20px;
                            ">

                                <h3 style="
                                    font-size: 15px;
                                    color: #92400e;
                                    margin: 0 0 10px;
                                ">
                                    {{ $isFrench
                                        ? 'Important pour votre sécurité'
                                        : 'Important security information' }}
                                </h3>

                                <p style="
                                    font-size: 13px;
                                    line-height: 1.8;
                                    color: #92400e;
                                    margin: 0 0 12px;
                                ">
                                    {{ $isFrench
                                        ? 'Si vous n’êtes pas à l’origine de cette demande, ignorez cet e-mail. N’utilisez pas le lien et ne le transmettez à personne.'
                                        : 'If you did not request this recovery, ignore this email. Do not use or forward the link.' }}
                                </p>

                                <ul style="
                                    font-size: 12px;
                                    line-height: 1.9;
                                    color: #92400e;
                                    padding-left: 18px;
                                    margin: 0;
                                ">

                                    <li>
                                        {{ $isFrench
                                            ? 'Ce lien est personnel et confidentiel.'
                                            : 'This link is personal and confidential.' }}
                                    </li>

                                    <li>
                                        {{ $isFrench
                                            ? 'Ne communiquez jamais votre mot de passe.'
                                            : 'Never disclose your password.' }}
                                    </li>

                                    <li>
                                        {{ $isFrench
                                            ? 'Ne partagez jamais votre code PIN Mobile Money.'
                                            : 'Never share your Mobile Money PIN.' }}
                                    </li>

                                    <li>
                                        {{ $isFrench
                                            ? 'Vérifiez le domaine du site avant de saisir vos informations.'
                                            : 'Verify the website domain before entering your information.' }}
                                    </li>

                                </ul>

                            </div>

                        </td>
                    </tr>

                    <!-- Expiration du lien -->
                    <tr>
                        <td style="padding: 0 25px 25px;">

                            <div style="
                                border: 1px solid #e2e8f0;
                                border-radius: 10px;
                                padding: 20px;
                            ">

                                <h3 style="
                                    font-size: 15px;
                                    color: #0f172a;
                                    margin: 0 0 10px;
                                ">
                                    {{ $isFrench
                                        ? 'Votre lien a expiré ?'
                                        : 'Has your link expired?' }}
                                </h3>

                                <p style="
                                    font-size: 13px;
                                    line-height: 1.8;
                                    color: #64748b;
                                    margin: 0;
                                ">
                                    {{ $isFrench
                                        ? 'Vous pourrez demander un nouveau lien depuis notre site officiel. L’expiration du lien ne supprime ni vos achats ni vos droits de licence.'
                                        : 'You can request a new link from our official website. Link expiration does not remove your purchases or license rights.' }}
                                </p>

                            </div>

                        </td>
                    </tr>

                    <!-- Assistance -->
                    <tr>
                        <td align="center"
                            style="padding: 10px 25px 30px;">

                            <h2 style="
                                font-size: 18px;
                                color: #0f172a;
                                margin: 0 0 12px;
                            ">
                                {{ $isFrench
                                    ? 'Besoin d’assistance ?'
                                    : 'Need assistance?' }}
                            </h2>

                            <p style="
                                font-size: 13px;
                                line-height: 1.8;
                                color: #64748b;
                            ">
                                {{ $isFrench
                                    ? 'Contactez notre support pour toute difficulté concernant vos achats, vos licences ou votre changement de station.'
                                    : 'Contact our support team for assistance with purchases, licenses or workstation transfers.' }}
                            </p>

                            @if(filled($supportEmail))

                                <p style="margin: 10px 0;">

                                    <a href="mailto:{{ $supportEmail }}"
                                       style="
                                           color: #137752;
                                           font-size: 13px;
                                           font-weight: bold;
                                       ">
                                        {{ $supportEmail }}
                                    </a>

                                </p>

                            @endif

                            @if(filled($supportPhone))

                                <p style="
                                    font-size: 13px;
                                    color: #475569;
                                    margin: 8px 0;
                                ">
                                    {{ $supportPhone }}
                                </p>

                            @endif

                        </td>
                    </tr>

                    <!-- Pied de page -->
                    <tr>
                        <td align="center"
                            style="
                                padding: 25px;
                                background-color: #0f172a;
                                color: #94a3b8;
                            ">

                            <div style="
                                font-size: 20px;
                                font-weight: bold;
                                color: #ffffff;
                                margin-bottom: 10px;
                            ">
                                {{ $siteName }}
                            </div>

                            <p style="
                                font-size: 12px;
                                line-height: 1.8;
                                margin: 0 0 12px;
                            ">
                                {{ $isFrench
                                    ? 'Kinshasa, République démocratique du Congo'
                                    : 'Kinshasa, Democratic Republic of the Congo' }}
                            </p>

                            <a href="{{ route('home') }}"
                               style="
                                   color: #6ee7b7;
                                   font-size: 12px;
                               ">
                                {{ $isFrench
                                    ? 'Visiter notre site officiel'
                                    : 'Visit our official website' }}
                            </a>

                            <p style="
                                font-size: 11px;
                                line-height: 1.7;
                                margin: 20px 0 0;
                            ">
                                &copy; {{ date('Y') }} {{ $siteName }}.

                                {{ $isFrench
                                    ? 'Tous droits réservés.'
                                    : 'All rights reserved.' }}
                            </p>

                            <p style="
                                font-size: 10px;
                                line-height: 1.7;
                                margin: 10px 0 0;
                            ">
                                {{ $isFrench
                                    ? 'Cet e-mail est généré automatiquement à la suite d’une demande de récupération.'
                                    : 'This email was automatically generated following a recovery request.' }}
                            </p>

                        </td>
                    </tr>

                </table>

            </td>
        </tr>

    </table>

</body>

</html>